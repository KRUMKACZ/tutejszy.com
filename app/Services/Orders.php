<?php
declare(strict_types=1);
function storageDir(): string {
    if (storageMisconfigured()) throw new RuntimeException('Check TUTEJSZY_STORAGE before writing production data.');
    $dir = env('TUTEJSZY_STORAGE') ?: ROOT . '/storage/runtime';
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) throw new RuntimeException('Storage unavailable');
    $resolved=realpath($dir);
    $public=realpath(ROOT.'/public');
    if (!$resolved || $resolved===$public || str_starts_with($resolved,$public.DIRECTORY_SEPARATOR)) throw new RuntimeException('Storage must be private');
    return $resolved;
}
function db(): PDO {
    static $db;
    if ($db) return $db;
    $dir = storageDir();
    $db = new PDO('sqlite:' . $dir . '/orders.sqlite', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec('PRAGMA busy_timeout=5000');
    $db->exec('PRAGMA foreign_keys=ON');
    $db->exec("CREATE TABLE IF NOT EXISTS orders (id TEXT PRIMARY KEY, created_at TEXT NOT NULL, product TEXT NOT NULL, configuration TEXT NOT NULL, name TEXT NOT NULL, email TEXT NOT NULL, notes TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'new')");
    $db->exec("CREATE TABLE IF NOT EXISTS order_internal_notes (order_id TEXT PRIMARY KEY REFERENCES orders(id) ON DELETE CASCADE, note TEXT NOT NULL)");
    $db->exec("CREATE TABLE IF NOT EXISTS order_followup (
        order_id TEXT PRIMARY KEY REFERENCES orders(id) ON DELETE CASCADE,
        phone TEXT NOT NULL DEFAULT '',
        adjustments TEXT NOT NULL DEFAULT '{}',
        review_comment TEXT NOT NULL DEFAULT '',
        revision INTEGER NOT NULL DEFAULT 0,
        sent_revision INTEGER,
        sent_status TEXT,
        sent_at TEXT
    )");
    $db->exec("CREATE TABLE IF NOT EXISTS materials (id INTEGER PRIMARY KEY, payload TEXT NOT NULL)");
    $db->exec("CREATE TABLE IF NOT EXISTS revisions (id INTEGER PRIMARY KEY, slug TEXT NOT NULL, stamp TEXT NOT NULL, payload TEXT NOT NULL)");
    $db->exec("CREATE INDEX IF NOT EXISTS revisions_slug ON revisions(slug,id)");
    $db->exec("CREATE TABLE IF NOT EXISTS deadlines (order_id TEXT PRIMARY KEY REFERENCES orders(id) ON DELETE CASCADE, due TEXT NOT NULL)");
    $db->exec("CREATE TABLE IF NOT EXISTS login_attempts (id INTEGER PRIMARY KEY CHECK(id=1), window_start INTEGER NOT NULL, attempts INTEGER NOT NULL)");
    $db->exec("CREATE TABLE IF NOT EXISTS catalog_overrides (slug TEXT PRIMARY KEY, payload TEXT NOT NULL, hidden INTEGER NOT NULL DEFAULT 0)");
    $db->exec("CREATE TABLE IF NOT EXISTS request_limits (id INTEGER PRIMARY KEY CHECK(id=1), window_start INTEGER NOT NULL, attempts INTEGER NOT NULL)");
    $db->exec("CREATE TABLE IF NOT EXISTS site_settings (name TEXT PRIMARY KEY, value TEXT NOT NULL)");
    $db->exec("CREATE TABLE IF NOT EXISTS login_history (id INTEGER PRIMARY KEY AUTOINCREMENT, created_at INTEGER NOT NULL, result TEXT NOT NULL, ip TEXT NOT NULL, user_agent TEXT NOT NULL, os TEXT NOT NULL, browser TEXT NOT NULL, device TEXT NOT NULL)");
    $db->exec("CREATE INDEX IF NOT EXISTS login_history_created ON login_history(created_at)");
    return $db;
}
function statuses(): array { return ['new'=>'Nowe','review'=>'Uzgodnienia','accepted'=>'Potwierdzone','production'=>'W realizacji','ready'=>'Gotowe','closed'=>'Zakończone','cancelled'=>'Anulowane']; }

// Keep the original ID for links and foreign keys. Only the reference is customer-facing.
const ORDER_PREFIXES = [
    'torby' => 'TORB',
    'paski' => 'PASK',
    'portfele' => 'PORTF',
    'akcesoria' => 'AKCES',
];

// Called inside the same write transaction as the order or the initial backfill.
function assignOrderNumber(PDO $pdo, string $id, string $category): string {
    $prefix = ORDER_PREFIXES[$category] ?? 'INNE';
    $pdo->prepare('INSERT INTO order_counters (prefix, last_number) VALUES (?, 1)
        ON CONFLICT(prefix) DO UPDATE SET last_number = last_number + 1')->execute([$prefix]);
    $counter = $pdo->prepare('SELECT last_number FROM order_counters WHERE prefix = ?');
    $counter->execute([$prefix]);
    $number = sprintf('%s-%04d', $prefix, $counter->fetchColumn());
    $pdo->prepare('INSERT INTO order_numbers (order_id, number) VALUES (?, ?)')->execute([$id, $number]);
    return $number;
}

function prepareOrderNumbers(PDO $pdo): void {
    if ($pdo->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='order_numbers'")->fetchColumn()) return;

    $pdo->beginTransaction();
    try {
        $pdo->exec('CREATE TABLE IF NOT EXISTS order_counters (prefix TEXT PRIMARY KEY, last_number INTEGER NOT NULL)');
        $pdo->exec('CREATE TABLE IF NOT EXISTS order_numbers (
            order_id TEXT PRIMARY KEY REFERENCES orders(id) ON DELETE CASCADE,
            number TEXT NOT NULL UNIQUE
        )');
        $legacy = $pdo->query('SELECT o.id, o.product FROM orders o
            LEFT JOIN order_numbers n ON n.order_id = o.id WHERE n.order_id IS NULL
            ORDER BY o.created_at, o.rowid')->fetchAll(PDO::FETCH_ASSOC);
        if ($legacy) {
            $categories = array_column(catalog(true), 'category', 'slug');
            foreach ($legacy as $row) {
                assignOrderNumber($pdo, $row['id'], $categories[$row['product']] ?? '');
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

const ORDER_PAGE_SIZE = 25;

function orderSearchText(string $text): string {
    return function_exists('mb_strtolower') ? mb_strtolower($text,'UTF-8')
        : strtolower(strtr($text,['Ą'=>'ą','Ć'=>'ć','Ę'=>'ę','Ł'=>'ł','Ń'=>'ń','Ó'=>'ó','Ś'=>'ś','Ź'=>'ź','Ż'=>'ż']));
}

function orderPage(string $query='',string $status='',int $page=1): array {
    $pdo=db();
    prepareOrderNumbers($pdo);
    $conditions=[];
    $params=[];
    if ($status!=='') {
        $conditions[]='o.status=?';
        $params[]=$status;
    }
    if ($query!=='') {
        $pdo->sqliteCreateFunction('order_fold','orderSearchText',1);
        $search="instr(order_fold('#'||coalesce(n.number,'')||' #'||o.id||' '||o.product||' '||o.name||' '||o.email||' '||coalesce(f.phone,'')),?)>0";
        $params[]=orderSearchText($query);
        if (preg_match('/^[+0-9 ()-]+$/D',$query) && preg_match('/[0-9]/',$query)) {
            $search.=" OR instr(replace(replace(replace(replace(f.phone,' ',''),'-',''),'(',''),')',''),?)>0";
            $params[]=preg_replace('/[^0-9]/','',$query);
        }
        $conditions[]='('.$search.')';
    }
    $where=$conditions?' WHERE '.implode(' AND ',$conditions):'';
    $count=$pdo->prepare('SELECT count(*) FROM orders o LEFT JOIN order_numbers n ON n.order_id=o.id
        LEFT JOIN order_followup f ON f.order_id=o.id'.$where);
    $count->execute($params);
    $matches=(int)$count->fetchColumn();
    $pages=max(1,(int)ceil($matches/ORDER_PAGE_SIZE));
    $page=max(1,min($page,$pages));
    $rows=orderRows($pdo,$where,$params,($page-1)*ORDER_PAGE_SIZE);
    return compact('rows','matches','pages','page','query','status');
}

function adminOrders(?string $id = null): array {
    $pdo = db();
    prepareOrderNumbers($pdo);
    return orderRows($pdo,$id===null?'':' WHERE o.id=?',$id===null?[]:[$id],0);
}

function orderRows(PDO $pdo,string $where,array $params,int $offset): array {
    $sql = "SELECT o.*, COALESCE(n.number, o.id) AS number,
            COALESCE(d.due, '') AS due, COALESCE(i.note, '') AS internal_note,
            COALESCE(f.phone, '') AS phone, COALESCE(f.adjustments, '{}') AS adjustments,
            COALESCE(f.review_comment, '') AS review_comment, COALESCE(f.revision, 0) AS revision,
            f.sent_revision, f.sent_status, f.sent_at
        FROM orders o
        LEFT JOIN order_numbers n ON n.order_id = o.id
        LEFT JOIN deadlines d ON d.order_id = o.id
        LEFT JOIN order_internal_notes i ON i.order_id = o.id
        LEFT JOIN order_followup f ON f.order_id = o.id";
    $stmt=$pdo->prepare($sql.$where.' ORDER BY o.created_at DESC, o.rowid DESC LIMIT '.ORDER_PAGE_SIZE.' OFFSET '.$offset);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function orderPhone(): string {
    $phone = input('phone');
    if (!is_string($_POST['phone'] ?? '') || ($phone !== '' && (
        !preg_match('/^\+?[0-9 ()-]{7,35}$/D', $phone) ||
        !preg_match('/^[0-9]{7,15}$/D', preg_replace('/\D/', '', $phone))
    ))) {
        throw new InvalidArgumentException('Sprawdź numer telefonu. Podaj od 7 do 15 cyfr lub pozostaw pole puste.');
    }
    return $phone;
}

function submitOrder(array $product, array $configuration): string {
    if (!modelOrderable($product)) throw new InvalidArgumentException('Model jest chwilowo niedostępny.');
    $phone = orderPhone();
    $name=input('name'); $email=input('email'); $notes=input('notes');
    if ($name === '' || !textFits($name,80) || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>254 || !textFits($notes,1000) || input('privacy') !== '1') throw new InvalidArgumentException('Sprawdź dane kontaktowe, długość uwag i potwierdzenie informacji o prywatności.');
    if (input('website') !== '') throw new InvalidArgumentException('Nie udało się wysłać zapytania.');
    if (time() - (int)($_SESSION['last_request'] ?? 0)<60) throw new InvalidArgumentException('Odczekaj minutę przed wysłaniem kolejnego zapytania.');
    $now=time();
    $pdo=db();
    $pdo->prepare('INSERT INTO request_limits VALUES (1,?,1) ON CONFLICT(id) DO UPDATE SET attempts=CASE WHEN window_start<? THEN 1 ELSE attempts+1 END,window_start=CASE WHEN window_start<? THEN excluded.window_start ELSE window_start END')->execute([$now,$now-300,$now-300]);
    if ((int)$pdo->query('SELECT attempts FROM request_limits WHERE id=1')->fetchColumn()>30) throw new InvalidArgumentException('Zbyt wiele zapytań. Spróbuj później.');
    prepareOrderNumbers($pdo);
    $id = bin2hex(random_bytes(8));
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('INSERT INTO orders (id,created_at,product,configuration,name,email,notes) VALUES (?,?,?,?,?,?,?)');
        $stmt->execute([$id, gmdate('c'), $product['slug'], json_encode($configuration, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $name, $email, $notes]);
        $number = assignOrderNumber($pdo, $id, $product['category']);
        if ($phone !== '') {
            $pdo->prepare('INSERT INTO order_followup (order_id, phone) VALUES (?, ?)')->execute([$id, $phone]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    $_SESSION['last_request']=time();
    // Optional notification: no customer data or configuration in email.
    if (env('TUTEJSZY_NOTIFY_EMAIL') === '1') {
        try { if (!mail(workshopSettings()['email'],'Tutejszy: nowe zapytanie','Numer zapytania: '.$number)) error_log('Order notification failed: '.$id); }
        catch (Throwable $exception) { error_log('Order notification failed: '.$id); }
    }
    return $number;
}

function saveInternalNote(string $id,string $note): void {
    if (!preg_match('/^[a-f0-9]{16}$/D',$id) || !textFits($note,2000)) throw new InvalidArgumentException('Nieprawidłowa notatka.');
    $stmt=db()->prepare('SELECT 1 FROM orders WHERE id=?'); $stmt->execute([$id]);
    if (!$stmt->fetchColumn()) throw new InvalidArgumentException('Nie znaleziono zapytania.');
    db()->prepare('INSERT INTO order_internal_notes (order_id,note) VALUES (?,?) ON CONFLICT(order_id) DO UPDATE SET note=excluded.note')->execute([$id,$note]);
}

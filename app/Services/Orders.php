<?php
declare(strict_types=1);
function storageDir(): string {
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
function submitOrder(array $product, array $configuration): string {
    if (!modelOrderable($product)) throw new InvalidArgumentException('Model jest chwilowo niedostępny.');
    $name=input('name'); $email=input('email'); $notes=input('notes');
    if ($name === '' || strlen($name)>160 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>254 || strlen($notes)>3000 || input('privacy') !== '1') throw new InvalidArgumentException('Sprawdź dane kontaktowe, długość uwag i potwierdzenie informacji o prywatności.');
    if (input('website') !== '') throw new InvalidArgumentException('Nie udało się wysłać zapytania.');
    if (time() - (int)($_SESSION['last_request'] ?? 0)<60) throw new InvalidArgumentException('Odczekaj minutę przed wysłaniem kolejnego zapytania.');
    $now=time();
    $pdo=db();
    $pdo->prepare('INSERT INTO request_limits VALUES (1,?,1) ON CONFLICT(id) DO UPDATE SET attempts=CASE WHEN window_start<? THEN 1 ELSE attempts+1 END,window_start=CASE WHEN window_start<? THEN excluded.window_start ELSE window_start END')->execute([$now,$now-300,$now-300]);
    if ((int)$pdo->query('SELECT attempts FROM request_limits WHERE id=1')->fetchColumn()>30) throw new InvalidArgumentException('Zbyt wiele zapytań. Spróbuj później.');
    $id=bin2hex(random_bytes(8));
    $stmt=db()->prepare('INSERT INTO orders (id,created_at,product,configuration,name,email,notes) VALUES (?,?,?,?,?,?,?)');
    $stmt->execute([$id,gmdate('c'),$product['slug'],json_encode($configuration,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$name,$email,$notes]);
    $_SESSION['last_request']=time();
    // Optional notification: no customer data or configuration in email.
    if (env('TUTEJSZY_NOTIFY_EMAIL') === '1') {
        try { if (!mail(workshopSettings()['email'],'Tutejszy: nowe zapytanie','Numer zapytania: '.$id)) error_log('Order notification failed: '.$id); }
        catch (Throwable $exception) { error_log('Order notification failed: '.$id); }
    }
    return $id;
}

function saveInternalNote(string $id,string $note): void {
    if (!preg_match('/^[a-f0-9]{16}$/D',$id) || strlen($note)>6000 || preg_match('//u',$note)!==1) throw new InvalidArgumentException('Nieprawidłowa notatka.');
    $stmt=db()->prepare('SELECT 1 FROM orders WHERE id=?'); $stmt->execute([$id]);
    if (!$stmt->fetchColumn()) throw new InvalidArgumentException('Nie znaleziono zapytania.');
    db()->prepare('INSERT INTO order_internal_notes (order_id,note) VALUES (?,?) ON CONFLICT(order_id) DO UPDATE SET note=excluded.note')->execute([$id,$note]);
}

<?php
declare(strict_types=1);
function db(): PDO {
    static $db;
    if ($db) return $db;
    $dir = env('TUTEJSZY_STORAGE') ?: ROOT . '/storage/runtime';
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) throw new RuntimeException('Storage unavailable');
    $db = new PDO('sqlite:' . $dir . '/orders.sqlite', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec('PRAGMA busy_timeout=5000');
    $db->exec("CREATE TABLE IF NOT EXISTS orders (id TEXT PRIMARY KEY, created_at TEXT NOT NULL, product TEXT NOT NULL, configuration TEXT NOT NULL, name TEXT NOT NULL, email TEXT NOT NULL, notes TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'new')");
    $db->exec("CREATE TABLE IF NOT EXISTS login_attempts (id INTEGER PRIMARY KEY CHECK(id=1), window_start INTEGER NOT NULL, attempts INTEGER NOT NULL)");
    return $db;
}
function statuses(): array { return ['new'=>'Nowe','review'=>'Uzgodnienia','accepted'=>'Potwierdzone','production'=>'W realizacji','ready'=>'Gotowe','closed'=>'Zakończone','cancelled'=>'Anulowane']; }
function submitOrder(array $product, array $configuration): string {
    $name=input('name'); $email=input('email'); $notes=input('notes');
    if ($name === '' || strlen($name)>160 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>254 || strlen($notes)>3000 || input('privacy') !== '1') throw new InvalidArgumentException('Sprawdź dane kontaktowe, długość uwag i potwierdzenie informacji o prywatności.');
    if (input('website') !== '') throw new InvalidArgumentException('Nie udało się wysłać zapytania.');
    if (time() - (int)($_SESSION['last_request'] ?? 0)<60) throw new InvalidArgumentException('Odczekaj minutę przed wysłaniem kolejnego zapytania.');
    $id=bin2hex(random_bytes(8));
    $stmt=db()->prepare('INSERT INTO orders (id,created_at,product,configuration,name,email,notes) VALUES (?,?,?,?,?,?,?)');
    $stmt->execute([$id,gmdate('c'),$product['slug'],json_encode($configuration,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$name,$email,$notes]);
    $_SESSION['last_request']=time();
    // Optional notification: no customer data or configuration in email.
    if (env('TUTEJSZY_NOTIFY_EMAIL') === '1') {
        try { if (!mail('tutejszy.md@gmail.com','Tutejszy: nowe zapytanie','Numer zapytania: '.$id)) error_log('Order notification failed: '.$id); }
        catch (Throwable $exception) { error_log('Order notification failed: '.$id); }
    }
    return $id;
}

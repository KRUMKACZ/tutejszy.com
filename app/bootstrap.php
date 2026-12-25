<?php
declare(strict_types=1);
const ROOT = __DIR__ . '/..';
const APP_VERSION = '1.3.0';
const SITE_URL = 'https://tutejszy.com';
const NAV = ['/' => 'STRONA GŁÓWNA', '/katalog/' => 'KATALOG', '/zamowienia/' => 'ZAMÓWIENIA', '/o-pracowni/' => 'O PRACOWNI', '/dziennik/' => 'DZIENNIK', '/kontakt/' => 'KONTAKT'];
require ROOT . '/app/Services/Studio.php';
require ROOT . '/app/Services/Journal.php';
require ROOT . '/app/Models/Leather.php';
require ROOT . '/app/Models/Catalog.php';
require ROOT . '/app/Services/Orders.php';
require ROOT . '/app/Services/OrderFollowup.php';
require ROOT . '/app/Services/Maintenance.php';
require ROOT . '/app/Services/SiteSettings.php';
require ROOT . '/app/Services/LoginHistory.php';
require ROOT . '/app/Controllers/Admin.php';
function e(string|int $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function env(string $key): string { $value = getenv($key); return $value === false ? '' : $value; }
function input(string $key): string { return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : ''; }
function studioProduction(): bool {
    return env('TUTEJSZY_ENV')==='production' || realpath(ROOT)==='/www/wwwroot/tutejszy.com';
}
function storageMisconfigured(): bool {
    if (!studioProduction()) return false;
    $dir=trim(env('TUTEJSZY_STORAGE'));
    return $dir==='' || !is_dir($dir) || realpath($dir)===realpath(ROOT.'/storage/runtime')
        || !is_file($dir.'/orders.sqlite') || !is_writable($dir) || !is_writable($dir.'/orders.sqlite');
}
function session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode', '1');
    session_name('tutejszy_session');
    session_set_cookie_params(['path'=>'/', 'httponly'=>true, 'samesite'=>'Lax', 'secure'=>(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')]);
    session_start();
    header('Cache-Control: no-store');
}
function csrf(): string { session(); return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function checkCsrf(): bool { session(); return isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], input('csrf')); }
// Match HTML maxlength, including textarea line breaks and supplementary characters.
function textFits(string $value,int $limit): bool {
    if (strlen($value)>4*$limit) return false;
    $value=str_replace("\r\n","\n",$value);
    $units=preg_match_all('/./us',$value);
    return $units!==false && $units+preg_match_all('/[\x{10000}-\x{10ffff}]/u',$value)<=$limit;
}

function indexableItem(array $item): bool {
    return empty($item['demo']) && empty($item['noindex']);
}

function enabled(): bool { $settings=requestSettings(); return $settings['mode'] && requestSettingsReady($settings); }
function render(string $page, string $title, array $data = [], int $status = 200, bool $noindex = false): void {
    global $path;
    http_response_code($status);
    $description = 'Tutejszy — pracownia rzemieślnicza z Iławy, ręcznie wykonywane wyroby skórzane.';
    $title .= ' | Tutejszy';
    $view = ROOT . '/resources/views/pages/' . $page . '.php';
    extract($data, EXTR_SKIP);
    require ROOT . '/resources/views/layouts/' . ($page === 'admin' ? 'admin' : 'main') . '.php';
}
function redirect(string $url): never { header('Location: ' . $url, true, 303); exit; }
function categories(): array { return ['torby'=>'Torby', 'paski'=>'Paski', 'portfele'=>'Portfele', 'akcesoria'=>'Akcesoria']; }

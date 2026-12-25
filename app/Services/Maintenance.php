<?php
declare(strict_types=1);

/** The switch persists outside the deployment checkout, alongside existing data. */
function maintenanceEnabled(): bool {
    $dir = env('TUTEJSZY_STORAGE') ?: ROOT . '/storage/runtime';
    if (!is_file($dir . '/orders.sqlite')) return false;
    $value = db()->query("SELECT value FROM site_settings WHERE name='maintenance_mode'")->fetchColumn();
    return $value === '1';
}

function setMaintenance(bool $enabled): void {
    db()->prepare("INSERT INTO site_settings (name,value) VALUES ('maintenance_mode',?) ON CONFLICT(name) DO UPDATE SET value=excluded.value")
        ->execute([$enabled ? '1' : '0']);
}

function adminSecondsLeft(): int {
    return max(0,(int)($_SESSION['admin_time']??0)+1800-time());
}

/** Same authentication and absolute session expiry for admin routes and bypass. */
function adminAuthenticated(): bool {
    if (env('TUTEJSZY_ADMIN_PASSWORD_HASH') === '') return false;
    if (session_status() !== PHP_SESSION_ACTIVE && !isset($_COOKIE['tutejszy_session'])) return false;
    session();
    if (empty($_SESSION['admin']) || !isset($_SESSION['admin_time']) ||
        adminSecondsLeft()===0) {
        unset($_SESSION['admin'], $_SESSION['admin_time']);
        return false;
    }
    return true;
}

function maintenancePage(bool $preview = false): never {
    http_response_code($preview ? 200 : 503);
    header('Cache-Control: no-store, max-age=0');
    header('Vary: Cookie', false);
    if ($preview) header('X-Robots-Tag: noindex, nofollow');
    else header('Retry-After: 3600');
    require ROOT . '/resources/views/pages/maintenance.php';
    exit;
}

<?php
declare(strict_types=1);
function siteSetting(string $name,string $fallback=''): string {
    $dir=env('TUTEJSZY_STORAGE') ?: ROOT.'/storage/runtime';
    if (!is_file($dir.'/orders.sqlite')) return $fallback;
    $stmt=db()->prepare('SELECT value FROM site_settings WHERE name=?');
    $stmt->execute([$name]);
    $value=$stmt->fetchColumn();
    return $value===false?$fallback:(string)$value;
}
function requestSettings(): array {
    return ['mode'=>siteSetting('requests_enabled',env('TUTEJSZY_REQUESTS_ENABLED'))==='1','controller'=>siteSetting('requests_controller',env('TUTEJSZY_CONTROLLER')),'retention'=>siteSetting('requests_retention',env('TUTEJSZY_RETENTION'))];
}
function requestSettingsReady(array $settings): bool {
    return trim($settings['controller'])!=='' && trim($settings['retention'])!=='' && env('TUTEJSZY_ADMIN_PASSWORD_HASH')!=='' && in_array('sqlite',PDO::getAvailableDrivers(),true);
}
function saveRequestSettings(): void {
    $mode=input('mode'); $controller=input('controller'); $retention=input('retention');
    if (!in_array($mode,['0','1'],true) || strlen($controller)>1000 || strlen($retention)>500) throw new InvalidArgumentException('Sprawdź ustawienia formularza.');
    if ($mode==='1' && !requestSettingsReady(compact('controller','retention'))) throw new InvalidArgumentException('Przed włączeniem podaj dane administratora danych i okres przechowywania.');
    $pdo=db();
    $pdo->beginTransaction();
    try {
        $stmt=$pdo->prepare('INSERT INTO site_settings (name,value) VALUES (?,?) ON CONFLICT(name) DO UPDATE SET value=excluded.value');
        foreach (['requests_enabled'=>$mode,'requests_controller'=>$controller,'requests_retention'=>$retention] as $key=>$value) $stmt->execute([$key,$value]);
        $pdo->commit();
    } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
}

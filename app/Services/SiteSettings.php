<?php
declare(strict_types=1);
function siteSetting(string $name,string $fallback=''): string {
    if (storageMisconfigured()) return $fallback;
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

function workshopSettings(): array {
    static $settings;
    if (isset($settings)) return $settings;
    $defaults=['email'=>'tutejszy.md@gmail.com','lead_time'=>'4–6 tygodni','phone'=>'','street'=>'','hours'=>'','message'=>''];
    $dir=env('TUTEJSZY_STORAGE') ?: ROOT.'/storage/runtime';
    if (storageMisconfigured() || !is_file($dir.'/orders.sqlite')) return $settings=$defaults;
    try {
        $rows=db()->query("SELECT name,value FROM site_settings WHERE name GLOB 'workshop_*'")->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach ($defaults as $key=>$value) if (isset($rows['workshop_'.$key])) $defaults[$key]=$rows['workshop_'.$key];
    } catch (Throwable $e) { error_log('Workshop settings unavailable'); }
    return $settings=$defaults;
}
function saveWorkshopSettings(): void {
    $values=['email'=>input('email'),'lead_time'=>input('lead_time'),'phone'=>input('phone'),'street'=>input('street'),'hours'=>input('hours'),'message'=>input('message')];
    if (!preg_match('/^.{0,100}$/uD',$values['street']) || !preg_match('/^.{0,160}$/uD',$values['hours'])) throw new InvalidArgumentException('Sprawdź adres i godziny odwiedzin.');
    if (!filter_var($values['email'],FILTER_VALIDATE_EMAIL) || strlen($values['email'])>254 ||
        $values['lead_time']==='' || strlen($values['lead_time'])>120 ||
        ($values['phone']!=='' && !preg_match('/^\+?[0-9 ()-]{5,35}$/D',$values['phone'])) || strlen($values['message'])>1500) throw new InvalidArgumentException('Sprawdź e-mail, telefon, czas realizacji i komunikat.');
    foreach ($values as $value) if (preg_match('//u',$value)!==1) throw new InvalidArgumentException('Nieprawidłowy tekst.');
    $pdo=db(); $pdo->beginTransaction();
    try {
        $stmt=$pdo->prepare('INSERT INTO site_settings (name,value) VALUES (?,?) ON CONFLICT(name) DO UPDATE SET value=excluded.value');
        foreach($values as $key=>$value) $stmt->execute(['workshop_'.$key,$value]);
        $pdo->commit();
    } catch(Throwable $e) { $pdo->rollBack(); throw $e; }
}

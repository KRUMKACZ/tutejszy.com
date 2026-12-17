<?php
declare(strict_types=1);
// Run as the PHP application user with the same private TUTEJSZY_STORAGE.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../app/bootstrap.php';
umask(0077);
$temporary=null;
try {
    $storage=storageDir();
    if (!is_file($storage.'/orders.sqlite')) throw new RuntimeException('No existing SQLite database.');
    $dir=$storage.'/backups';
    if (!is_dir($dir) && !mkdir($dir,0700) && !is_dir($dir)) throw new RuntimeException('Cannot create backup directory.');
    if (is_link($dir) || realpath($dir)!==$dir || !chmod($dir,0700)) throw new RuntimeException('Backup directory must be private.');
    $lock=fopen($dir.'/.backup.lock','c');
    if (!$lock || !flock($lock,LOCK_EX|LOCK_NB)) throw new RuntimeException('Another backup is running.');
    $name='db-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4)).'.sqlite';
    $temporary=$dir.'/'.$name.'.tmp';
    db()->exec('VACUUM INTO '.db()->quote($temporary));
    $check=new PDO('sqlite:'.$temporary,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    if ($check->query('PRAGMA integrity_check')->fetchColumn()!=='ok') throw new RuntimeException('SQLite integrity check failed.');
    $check=null;
    if (!chmod($temporary,0600) || !rename($temporary,$dir.'/'.$name)) throw new RuntimeException('Cannot finalize backup.');
    $temporary=null;
    echo "Created $name\n";
    // Retention is deliberately manual: backups may contain personal data.
    flock($lock,LOCK_UN);
    fclose($lock);
} catch (Throwable $e) {
    if ($temporary!==null && is_file($temporary)) @unlink($temporary);
    fwrite(STDERR,"Backup failed: ".$e->getMessage()."\n");
    exit(1);
}

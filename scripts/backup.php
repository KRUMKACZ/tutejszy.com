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
    $dir=$storage.DIRECTORY_SEPARATOR.'backups';
    if (!is_dir($dir) && !mkdir($dir,0700) && !is_dir($dir)) throw new RuntimeException('Cannot create backup directory.');
    if (is_link($dir) || realpath($dir)!==$dir || !chmod($dir,0700)) throw new RuntimeException('Backup directory must be private.');
    $lock=fopen($dir.'/.backup.lock','c');
    if (!$lock || !flock($lock,LOCK_EX|LOCK_NB)) throw new RuntimeException('Another backup is running.');
    $studioLock=studioLock();
    $name='db-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4)).'.sqlite';
    $temporary=$dir.'/'.$name.'.tmp';
    db()->exec('VACUUM INTO '.db()->quote($temporary));
    $check=new PDO('sqlite:'.$temporary,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    if ($check->query('PRAGMA integrity_check')->fetchColumn()!=='ok') throw new RuntimeException('SQLite integrity check failed.');
    $check=null;
    // Publish the database last so diagnostics never announce a partial set.
    $bundle=$dir.'/'.$name.'.media';
    if (!mkdir($bundle,0700)) throw new RuntimeException('Cannot create media snapshot.');
    $manifest=['orders.sqlite'=>hash_file('sha256',$temporary)];
    foreach(['images','trash'] as $folder) {
        if (!mkdir($bundle.'/'.$folder,0700)) throw new RuntimeException('Cannot create media directory.');
        $sourceDir=$storage.'/'.$folder;
        if (!is_dir($sourceDir)) continue;
        if (is_link($sourceDir)) throw new RuntimeException('Invalid media directory.');
        foreach(new DirectoryIterator($sourceDir) as $entry) {
            if ($entry->isDot()) continue;
            if ($entry->isLink() || !$entry->isFile()) throw new RuntimeException('Unexpected media entry.');
            $src=$entry->getPathname();
            $rel=$folder.'/'.$entry->getFilename();
            $dst=$bundle.'/'.$rel;
            $digest=hash_file('sha256',$src);
            if (!$digest || !copy($src,$dst) || hash_file('sha256',$dst)!==$digest) throw new RuntimeException('Media verification failed.');
            $manifest[$rel]=$digest;
        }
    }
    if (!$manifest['orders.sqlite'] || !file_put_contents($bundle.'/manifest.json',json_encode($manifest,JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT))) throw new RuntimeException('Manifest failed.');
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

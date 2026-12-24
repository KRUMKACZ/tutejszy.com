<?php $dir=storageDir(); $disk=@disk_free_space($dir); $backups=glob($dir.'/backups/db-*.sqlite')?:[]; rsort($backups); ?>
<div class="maintenance-setting"><dl class="diagnostic-list">
    <dt>Wersja aplikacji</dt><dd><?= e(APP_VERSION) ?></dd>
    <dt>Magazyn danych</dt><dd><?= env('TUTEJSZY_STORAGE')?'TUTEJSZY_STORAGE':'Domyślny · storage/runtime' ?></dd>
    <dt>PHP</dt><dd><?= e(PHP_VERSION) ?></dd>
    <dt>SQLite</dt><dd><?= e((string)db()->query('SELECT sqlite_version()')->fetchColumn()) ?></dd>
    <dt>GD / WebP</dt><dd><?= function_exists('imagewebp')?'Dostępne':'Niedostępne' ?></dd>
    <dt>Zapis danych</dt><dd><?= is_writable($dir)?'Dostępny':'Brak uprawnień' ?></dd>
    <dt>Wolne miejsce</dt><dd><?= $disk===false?'Brak informacji':e(number_format($disk/1073741824,2,',',' ').' GB') ?></dd>
    <dt>Ostatnia kopia SQLite i zdjęć</dt><dd><?= $backups && is_file($backups[0].'.media/manifest.json')?e(gmdate('Y-m-d H:i:s',filemtime($backups[0])?:0).' UTC'):'Brak kopii z narzędzia backup' ?></dd>
</dl></div>

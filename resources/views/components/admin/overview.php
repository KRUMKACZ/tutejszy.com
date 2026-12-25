<div class="metric-grid">
    <a class="metric-card" href="#catalog"><span>Widoczne modele</span><strong><?= $visibleCount ?></strong><small>Otwórz katalog →</small></a>
    <a class="metric-card" href="/admin/?stage=new#orders"><span>Nowe zapytania</span><strong><?= $counts['new'] ?></strong><small>Do przejrzenia →</small></a>
    <a class="metric-card" href="/admin/?stage=production#orders"><span>W realizacji</span><strong><?= $counts['production'] ?></strong><small>W trakcie produkcji</small></a>
    <a class="metric-card" href="/admin/#orders"><span>Wszystkie zapytania</span><strong><?= $total ?></strong><small>Łącznie w bazie</small></a>
</div>
<div class="system-banner"><span class="status-dot <?= $requestsEnabled?'on':'off' ?>"></span><div><strong>Formularz zapytań: <?= $requestsEnabled?'aktywny':'wyłączony' ?></strong><p><?= $maintenance?'Dostęp publiczny jest wstrzymany.':($requestsEnabled?'Klienci mogą wysyłać zapytania online.':'Klienci mogą przygotować konfigurację i wysłać ją e-mailem.') ?></p></div><a class="admin-button secondary" href="#requests-settings">Ustawienia</a></div>

<div class="studio-tools">
    <button class="admin-button primary" type="button" id="quick-entry">+ Dodaj wpis</button>
    <a class="admin-button secondary" href="#journal">Szkice · <?= $jCounts['draft'] ?> / Zaplanowane · <?= $jCounts['scheduled'] ?></a>
    <a class="admin-button secondary" href="#materials">Materiały</a>
    <a class="admin-button secondary" href="#media">Zdjęcia · <?= count($library) ?></a>
    <a class="admin-button secondary" href="/" target="_blank" rel="noopener">Zobacz stronę ↗</a>
</div>
<?php
$recent=[];
foreach (db()->query('SELECT slug,stamp FROM revisions ORDER BY id DESC LIMIT 8') as $change) {
    $recent[]=[strtotime($change['stamp']),'Model · '.$change['slug'],'#model-'.$change['slug']];
}
foreach (jQuery('SELECT post,stamp FROM journal_revisions ORDER BY id DESC LIMIT 8') as $change) {
    if (isset($entries[$change['post']])) $recent[]=[(int)$change['stamp'],'Dziennik · '.$entries[$change['post']]['title'],'#journal'];
}
usort($recent,fn($a,$b)=>$b[0]<=>$a[0]);
$copies=glob(storageDir().'/backups/db-*.sqlite')?:[];
rsort($copies);
?>
<div class="studio-summary">
<details><summary>Ostatnie zmiany w modelach i wpisach</summary>
<?php foreach(array_slice($recent,0,8) as [$ts,$text,$link]): ?>
<a href="<?= e($link) ?>"><time><?= jDate($ts,'d.m.Y H:i') ?></time> <?= e($text) ?></a>
<?php endforeach; if(!$recent): ?>Brak wcześniejszych wersji.<?php endif; ?>
</details>
<a href="#diagnostics"><?= $copies && is_file($copies[0].'.media/manifest.json')?'Ostatnia kopia · '.jDate(filemtime($copies[0]),'d.m.Y H:i'):'Brak kopii z narzędzia backup' ?> ↗</a>
</div>
<dialog id="device-view" aria-label="Podgląd zapisanej wersji">
<div class="studio-tools"><strong>Zapisaną wersję oglądasz jako administrator</strong>
<button data-size="fit">Dopasuj</button><button data-size="390">Telefon</button><button data-size="768">Tablet</button><button data-size="1280">Komputer</button>
<a data-preview-open target="_blank" rel="noopener">Otwórz w nowej karcie ↗</a>
<form method="dialog"><button>Zamknij</button></form></div>
<div class="preview-scroll"><iframe title="Podgląd zapisanej wersji"></iframe></div>
</dialog>

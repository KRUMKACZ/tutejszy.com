<?php
$rubrics=jCategories();
$journalData=['posts'=>$entries,'images'=>jImages(),'products'=>array_column($models,'name','slug'),'types'=>J_TYPES,'csrf'=>csrf(),'remaining'=>adminSecondsLeft()];
?>
<script type="application/json" id="journal-data"><?= json_encode($journalData,JSON_HEX_TAG|JSON_HEX_AMP|JSON_THROW_ON_ERROR) ?></script>
<div class="filter-bar j-filters">
<button class="admin-button primary" type="button" id="j-new">+ Nowy wpis</button>
<label>Szukaj<input type="search" id="j-search" placeholder="Tytuł wpisu"></label>

<label>Kategoria<select id="j-cat"><option value="">Wszystkie</option><?php foreach($rubrics as $v=>$label): ?><option value="<?= e($v) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label>
</div>
<details class="maintenance-setting admin-form"><summary>Kategorie i strona główna</summary>
<form class="filter-bar admin-form" id="j-rubric"><label>Kategoria<select name="category"><option value="">+ Nowa kategoria</option><?php foreach($rubrics as $key=>$name): ?><option value="<?= e($key) ?>"><?= e($name) ?></option><?php endforeach; ?></select></label><label>Nazwa<input name="label" required></label><button class="admin-button secondary">Zapisz kategorię</button></form>
<label class="inline-check"><input id="j-home" type="checkbox" <?= siteSetting('journal_home','1')==='1'?'checked':'' ?>> Pokaż trzy wpisy na stronie głównej</label>
</details>
<div class="studio-tabs" id="j-tabs" role="group" aria-label="Status wpisu">
<?php foreach([''=>'Wszystkie',...J_STATES,'trash'=>'Kosz'] as $value=>$label): ?>
<button type="button" data-state="<?= e($value) ?>" aria-pressed="<?= $value===''?'true':'false' ?>"><?= e($label) ?> <b><?= $jCounts[$value]??count($entries)-$jCounts['trash'] ?></b></button>
<?php endforeach; ?>
</div>
<div class="studio-tools">
<label><input type="checkbox" id="j-all"> Zaznacz widoczne</label>
<select id="j-op" aria-label="Działanie na zaznaczonych wpisach">
<option value="archive">Archiwizuj</option><option value="publish">Opublikuj teraz</option>
<option value="category">Zmień kategorię</option><option value="trash">Do kosza</option>
<option value="restore">Przywróć jako szkic</option><option value="purge">Usuń trwale</option>
</select>
<select id="j-target" aria-label="Nowa kategoria" hidden><?php foreach($rubrics as $key=>$name): ?><option value="<?= e($key) ?>"><?= e($name) ?></option><?php endforeach; ?></select>
<button type="button" class="admin-button secondary" id="j-apply" disabled>Zastosuj</button>
<button type="button" class="admin-button danger" id="j-empty" hidden>Opróżnij kosz</button>
</div>
<p id="j-status" role="status"></p>
<?php foreach($entries as $jp): ?>
<div class="j-row" data-id="<?= $jp['id'] ?>" <?= !empty($jp['trashedAt'])?'hidden':'' ?>>
<label class="studio-choice"><input type="checkbox" aria-label="<?= e('Zaznacz '.$jp['title']) ?>">
<img src="<?= e($jp['cover']) ?>" loading="lazy" alt=""></label>
<div>
    <strong><?= e($jp['title']) ?></strong>
    <small class="j-meta">
        <span><?= e($rubrics[$jp['category']]) ?></span>
        <?php if(!empty($jp['trashedAt'])): ?><span class="status-badge">Usunięto <?= jDate($jp['trashedAt'],'d.m.Y H:i') ?></span><?php else: ?>
        <span class="status-badge" data-state="<?= e($jp['state']) ?>"><?= e(J_STATES[$jp['state']]) ?></span>
        <?php endif; ?>
        <span>
            <?php if ($jp['date']): ?><time datetime="<?= jDate($jp['date'],'c') ?>"><?= jDate($jp['date'],'d.m.Y H:i') ?></time> · <?php endif; ?>
            Odsłony: <?= $jp['views'] ?>
        </span>
    </small>
</div>
<div class="j-row-actions">
    <?php if(!empty($jp['trashedAt'])): ?>
    <button class="admin-button secondary" data-op="restore">Przywróć szkic</button>
    <button class="admin-button danger" data-op="purge">Usuń trwale</button>
    <?php else: ?>
    <a data-device-preview target="_blank" rel="noopener" href="/admin/?preview=journal&amp;id=<?= $jp['id'] ?>">Podgląd</a>
    <button class="admin-button secondary" data-copy>Kopiuj</button>
    <button class="admin-button primary" data-edit>Edytuj</button>
    <button class="admin-button danger" data-op="trash">Do kosza</button>
    <?php endif; ?>
</div>
</div>
<?php endforeach; ?>
<div id="j-drafts" class="j-recovery"></div>
<dialog id="j-dialog" aria-labelledby="j-heading">
<form id="j-form" class="admin-form">
<div class="j-actions"><strong id="j-heading">Edytor wpisu</strong><span role="status" id="j-message"></span><button class="admin-button primary" aria-keyshortcuts="Control+s Meta+s">Zapisz</button><button type="button" id="j-close" class="admin-button secondary">Zamknij</button></div>
<div class="j-recovery" id="j-session" role="status" hidden>
    <span id="j-warning"></span>
    <a target="_blank" rel="noopener" href="/admin/">Otwórz panel ↗</a>
    <button type="button" class="admin-button secondary" id="j-retry">Sprawdź sesję i ponów zapis</button>
</div>
<div class="form-grid">
<label class="full-field">Tytuł<input name="title" required maxlength="120"></label>
<label>Adres URL<input name="slug" placeholder="Automatycznie z tytułu"></label>
<label>Kategoria<select name="category"><?php foreach($rubrics as $key=>$name): ?><option value="<?= e($key) ?>"><?= e($name) ?></option><?php endforeach; ?></select></label>
<label>Status<select name="state"><?php foreach(J_STATES as $key=>$name): ?><option value="<?= $key ?>"><?= $name ?></option><?php endforeach; ?></select></label>
<div class="date-field"><label for="j-when">Data publikacji (Warszawa)</label>
<input id="j-when" type="datetime-local" name="when"></div>
<label class="full-field">Zajawka<textarea rows="3" name="excerpt"></textarea></label>
<label>Okładka<select name="cover"></select><img id="j-cover" alt=""></label>
<label>Opis okładki<input name="alt"></label>
<label class="inline-check"><input name="featured" type="checkbox">Wyróżnij w dzienniku</label>
<label class="inline-check"><input name="home" type="checkbox">Priorytet na stronie głównej</label>
</div>
<details><summary>Powiązane produkty i artykuły</summary>
<div class="form-grid"><label>Produkty<select name="products" multiple size="7"></select></label><label>Artykuły<select name="related" multiple size="7"></select></label></div></details>
<label>Dodaj do biblioteki (WebP, JPG lub PNG, do 5 MB)<input type="file" id="j-file" accept="image/jpeg,image/png,image/webp"></label>
<details class="studio-seo"><summary>Widoczność w wyszukiwarkach</summary>
<label>Tytuł strony<input name="seoTitle" maxlength="90"></label>
<label>Opis w wyszukiwarce<textarea name="seoDescription" maxlength="220"></textarea></label>
<label>Zdjęcie do udostępniania<select name="seoImage"></select></label>
<label class="inline-check"><input name="noindex" type="checkbox"> Wyłącz indeksowanie</label>
<output></output></details>
<details><summary>Historia i odzyskiwanie zmian</summary><div id="j-history"></div></details>
<div id="j-blocks"></div>
<div class="filter-bar"><label>Rodzaj bloku<select id="j-type"></select></label><button type="button" class="admin-button secondary" id="j-add">+ Dodaj blok</button></div>
</form></dialog>

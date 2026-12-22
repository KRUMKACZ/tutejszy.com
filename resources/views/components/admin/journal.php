<?php
$entries=jPosts(true);
$rubrics=jCategories();
$journalData=['posts'=>$entries,'images'=>jImages(),'products'=>array_column($models,'name','slug'),'types'=>J_TYPES,'csrf'=>csrf()];
?>
<script type="application/json" id="journal-data"><?= json_encode($journalData,JSON_HEX_TAG|JSON_HEX_AMP|JSON_THROW_ON_ERROR) ?></script>
<div class="filter-bar j-filters">
<button class="admin-button primary" type="button" id="j-new">+ Nowy wpis</button>
<label>Szukaj<input type="search" id="j-search" placeholder="Tytuł wpisu"></label>
<label>Status<select id="j-state"><option value="">Wszystkie</option><?php foreach(J_STATES as $v=>$label): ?><option value="<?= e($v) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label>
<label>Kategoria<select id="j-cat"><option value="">Wszystkie</option><?php foreach($rubrics as $v=>$label): ?><option value="<?= e($v) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label>
</div>
<details class="maintenance-setting admin-form"><summary>Kategorie i strona główna</summary>
<form class="filter-bar admin-form" id="j-rubric"><label>Kategoria<select name="category"><option value="">+ Nowa kategoria</option><?php foreach($rubrics as $key=>$name): ?><option value="<?= e($key) ?>"><?= e($name) ?></option><?php endforeach; ?></select></label><label>Nazwa<input name="label" required></label><button class="admin-button secondary">Zapisz kategorię</button></form>
<label class="inline-check"><input id="j-home" type="checkbox" <?= siteSetting('journal_home','1')==='1'?'checked':'' ?>> Pokaż trzy wpisy na stronie głównej</label>
</details>
<p id="j-status" role="status"></p>
<?php foreach($entries as $jp): ?>
<div class="j-row" data-id="<?= $jp['id'] ?>">
<img src="<?= e($jp['cover']) ?>" loading="lazy" alt="">
<div>
    <strong><?= e($jp['title']) ?></strong>
    <small class="j-meta">
        <span><?= e($rubrics[$jp['category']]) ?></span>
        <span class="status-badge" data-state="<?= e($jp['state']) ?>"><?= e(J_STATES[$jp['state']]) ?></span>
        <span>
            <?php if ($jp['date']): ?><time datetime="<?= jDate($jp['date'],'c') ?>"><?= jDate($jp['date'],'d.m.Y H:i') ?></time> · <?php endif; ?>
            Odsłony: <?= $jp['views'] ?>
        </span>
    </small>
</div>
<div class="j-row-actions">
    <a target="_blank" rel="noopener" href="/admin/?preview=journal&amp;id=<?= $jp['id'] ?>">Podgląd</a>
    <button class="admin-button secondary" data-copy>Kopiuj</button>
    <button class="admin-button primary" data-edit>Edytuj</button>
</div>
</div>
<?php endforeach; ?>
<dialog id="j-dialog" aria-labelledby="j-heading">
<form id="j-form" class="admin-form">
<div class="j-actions"><strong id="j-heading">Edytor wpisu</strong><span role="status" id="j-message"></span><button class="admin-button primary">Zapisz</button><button type="button" id="j-close" class="admin-button secondary">Zamknij</button></div>
<div class="form-grid">
<label class="full-field">Tytuł<input name="title" required maxlength="120"></label>
<label>Adres URL<input name="slug" placeholder="Automatycznie z tytułu"></label>
<label>Kategoria<select name="category"><?php foreach($rubrics as $key=>$name): ?><option value="<?= e($key) ?>"><?= e($name) ?></option><?php endforeach; ?></select></label>
<label>Status<select name="state"><?php foreach(J_STATES as $key=>$name): ?><option value="<?= $key ?>"><?= $name ?></option><?php endforeach; ?></select></label>
<label>Data publikacji (Warszawa)<input type="datetime-local" name="when"></label>
<label class="full-field">Zajawka<textarea rows="3" name="excerpt"></textarea></label>
<label>Okładka<select name="cover"></select><img id="j-cover" alt=""></label>
<label>Opis okładki<input name="alt"></label>
<label class="inline-check"><input name="featured" type="checkbox">Wyróżnij w dzienniku</label>
<label class="inline-check"><input name="home" type="checkbox">Priorytet na stronie głównej</label>
</div>
<details><summary>Powiązane produkty i artykuły</summary>
<div class="form-grid"><label>Produkty<select name="products" multiple size="7"></select></label><label>Artykuły<select name="related" multiple size="7"></select></label></div></details>
<label>Dodaj do biblioteki (WebP, JPG lub PNG, do 5 MB)<input type="file" id="j-file" accept="image/jpeg,image/png,image/webp"></label>
<details><summary>Historia i odzyskiwanie zmian</summary><div id="j-history"></div></details>
<div id="j-blocks"></div>
<div class="filter-bar"><label>Rodzaj bloku<select id="j-type"></select></label><button type="button" class="admin-button secondary" id="j-add">+ Dodaj blok</button></div>
</form></dialog>

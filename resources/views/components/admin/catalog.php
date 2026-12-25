<div class="filter-bar" data-filter-bar hidden><label>Wyszukaj model<input type="search" data-search="catalog" placeholder="Nazwa lub identyfikator" /></label><label>Kategoria<select data-select="catalog"><option value="">Wszystkie kategorie</option><?php foreach(categories() as $key=>$label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label></div>
<form id="catalog-actions" class="studio-tools" method="post" action="/admin/#catalog">
<input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="action" value="batch-models">
<label><input type="checkbox" id="model-all"> Zaznacz widoczne</label>
<select name="operation" aria-label="Działanie na modelach">
<option value="hide">Ukryj</option><option value="show">Pokaż</option>
<?php foreach (availabilityLabels() as $code=>$name): ?><option value="<?= e($code) ?>">Dostępność · <?= e($name) ?></option><?php endforeach; ?>
<option value="trash">Przenieś do kosza</option></select>
<button class="admin-button secondary" disabled>Zastosuj</button>
</form>
<?php $trashedModels=array_filter($models,fn($p)=>!empty($p['trashedAt'])); ?>
<?php if($trashedModels): ?><details class="studio-seo"><summary>Kosz · <?= count($trashedModels) ?></summary>
<?php foreach($trashedModels as $removed): ?>
<form class="studio-tools" method="post" action="/admin/#catalog">
<input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="action" value="batch-models">
<input type="hidden" name="operation" value="recover"><input type="hidden" name="selected[]" value="<?= e($removed['slug']) ?>">
<?= e($removed['name']) ?> · <?= jDate($removed['trashedAt']) ?>
<button class="admin-button secondary">Przywróć jako ukryty</button></form>
<?php endforeach; ?></details><?php endif; ?>
<div class="catalog-list" data-list="catalog">
    <?php foreach ($models as $model):
        if (!empty($model['trashedAt'])) continue;
        $missing=[];
        foreach(['description'=>'opis','lead_time'=>'czas realizacji','imageAlt'=>'opis zdjęcia','features'=>'parametry'] as $key=>$name) if(empty($model[$key])) $missing[]=$name;
        if(in_array($model['image'],STOCK,true)) $missing[]='własne zdjęcie';
        $availabilityClass = !empty($model['hidden']) ? 'neutral'
            : (($model['availability'] ?? '') === 'unavailable' ? 'status-review' : 'status-ready');
    ?>
        <details id="model-<?= e($model['slug']) ?>" class="model-card" data-filter-item data-category="<?= e($model['category']) ?>" data-search-text="<?= e($model['name'].' '.$model['slug']) ?>" <?= $noticeTarget === 'model-'.$model['slug'] ? 'open':'' ?>>
            <summary class="model-summary">
                <span class="studio-choice"><input type="checkbox" form="catalog-actions" name="selected[]" value="<?= e($model['slug']) ?>" aria-label="<?= e('Zaznacz '.$model['name']) ?>">
                <img src="<?= e($model['image']) ?>" alt="" width="76" height="76" loading="lazy" decoding="async" /></span>
                <span class="model-name"><strong><?= e($model['name']) ?></strong><small><?= e($model['slug']) ?> · <?= e(categories()[$model['category']]) ?></small></span>
                <span class="model-price"><?= e(modelPrice($model)) ?><small class="model-meta">Kolejność: <?= e((int)($model['sort_order']??100)) ?><?= !empty($model['updated_at'])?' · Zmieniono: '.e(substr($model['updated_at'],0,10)):'' ?></small></span>
                <span class="status-badge <?= $availabilityClass ?>"><?= !empty($model['hidden'])?'Ukryty':e(modelAvailability($model)) ?></span>
                <span class="edit-label">Edytuj <span class="chevron" aria-hidden="true">⌄</span></span>
            </summary>
            <div class="model-body">
                <?php if($missing): ?><p class="studio-hint">Warto uzupełnić · <?= e(implode(', ',$missing)) ?></p><?php endif; ?>
                <?php require ROOT.'/resources/views/components/admin/model-form.php'; ?>
                <div class="model-footer">
                    <a data-device-preview href="/admin/?preview=model&amp;slug=<?= e($model['slug']) ?>" target="_blank" rel="noopener">Podgląd modelu ↗</a>
                    <?php if(empty($model['hidden'])): ?><a href="/produkt/<?= e($model['slug']) ?>/">Strona publiczna ↗</a><?php endif; ?>
                    <form method="post" action="/admin/#catalog"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>" /><input type="hidden" name="slug" value="<?= e($model['slug']) ?>" /><button class="admin-button secondary" name="action" value="duplicate-model">Kopiuj jako ukryty</button></form>
                    <form method="post" action="/admin/#catalog"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>" /><input type="hidden" name="slug" value="<?= e($model['slug']) ?>" /><button class="admin-button secondary" name="action" value="<?= !empty($model['hidden'])?'restore-model':'hide-model' ?>"><?= !empty($model['hidden'])?'Przywróć model':'Ukryj model' ?></button></form>
                </div>
            </div>
        </details>
    <?php endforeach; ?>
    <?php if (!$models): ?><div class="empty-state"><h3>Brak modeli</h3><p>Dodaj pierwszy model do katalogu.</p></div><?php endif; ?>
    <p class="empty-state" data-empty="catalog" hidden>Nie znaleziono pasujących modeli.</p>
</div>
<?php $model=['slug'=>'','name'=>'','category'=>'torby','description'=>'','image'=>stock(0),'price'=>null]; ?>
<details id="new-model" class="new-model-card" <?= $noticeTarget === 'new-model' ? 'open':'' ?>>
    <summary><span class="add-icon" aria-hidden="true">+</span><span><strong>Dodaj model</strong><small>Utwórz nową pozycję w katalogu</small></span><span class="chevron" aria-hidden="true">⌄</span></summary>
    <div class="model-body"><?php require ROOT.'/resources/views/components/admin/model-form.php'; ?></div>
</details>

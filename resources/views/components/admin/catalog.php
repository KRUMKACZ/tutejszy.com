<div class="filter-bar" data-filter-bar hidden><label>Wyszukaj model<input type="search" data-search="catalog" placeholder="Nazwa lub identyfikator" /></label><label>Kategoria<select data-select="catalog"><option value="">Wszystkie kategorie</option><?php foreach(categories() as $key=>$label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label></div>
<div class="catalog-list" data-list="catalog">
    <?php foreach ($models as $model):
        $availabilityClass = !empty($model['hidden']) ? 'neutral'
            : (($model['availability'] ?? '') === 'unavailable' ? 'status-review' : 'status-ready');
    ?>
        <details id="model-<?= e($model['slug']) ?>" class="model-card" data-filter-item data-category="<?= e($model['category']) ?>" data-search-text="<?= e($model['name'].' '.$model['slug']) ?>" <?= $noticeTarget === 'model-'.$model['slug'] ? 'open':'' ?>>
            <summary class="model-summary">
                <img src="<?= e($model['image']) ?>" alt="" width="76" height="76" loading="lazy" decoding="async" />
                <span class="model-name"><strong><?= e($model['name']) ?></strong><small><?= e($model['slug']) ?> · <?= e(categories()[$model['category']]) ?></small></span>
                <span class="model-price"><?= e(modelPrice($model)) ?><small class="model-meta">Kolejność: <?= e((int)($model['sort_order']??100)) ?><?= !empty($model['updated_at'])?' · Zmieniono: '.e(substr($model['updated_at'],0,10)):'' ?></small></span>
                <span class="status-badge <?= $availabilityClass ?>"><?= !empty($model['hidden'])?'Ukryty':e(modelAvailability($model)) ?></span>
                <span class="edit-label">Edytuj <span class="chevron" aria-hidden="true">⌄</span></span>
            </summary>
            <div class="model-body">
                <?php require ROOT.'/resources/views/components/admin/model-form.php'; ?>
                <div class="model-footer">
                    <a href="/admin/?preview=model&amp;slug=<?= e($model['slug']) ?>" target="_blank" rel="noopener">Podgląd modelu ↗</a>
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

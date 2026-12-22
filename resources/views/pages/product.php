<main id="main-content" class="page-shell container">
    <a href="/katalog/">← Katalog</a>
    <?php if(!empty($modelPreview)): ?><p class="form-error">Podgląd administratora — <?= !empty($product['hidden'])?'model ukryty':'model widoczny' ?>.</p><?php endif; ?>
    <?php if(!empty($modelPreview) || !empty($canEdit)): ?><p><a href="/admin/#model-<?= e($product['slug']) ?>">Edytuj model w panelu ↗</a></p><?php endif; ?>
    <div class="product-detail">
        <div><?php require ROOT.'/resources/views/components/model-gallery.php'; ?>
            <?php if(!empty($product['demo'])): ?><p class="muted-copy">Zdjęcie poglądowe, nie przedstawia gwarantowanego wariantu.</p><?php endif; ?>
        </div>
        <div>
            <p class="section-kicker"><?= e(categories()[$product['category']]) ?></p>
            <h1><?= e($product['name']) ?></h1>
            <p class="availability"><?= e(modelAvailability($product)) ?><?php if(!empty($product['new_arrival'])): ?> · Nowość<?php endif; ?></p>
            <p><?= e($product['description']) ?></p>
            <p><strong><?= e(modelPrice($product)) ?></strong></p>
            <?php if(!empty($product['extras'])): ?><p>Wybrane opcje mogą zmienić cenę. Dopłaty zobaczysz w podsumowaniu konfiguracji.</p><?php endif; ?>
            <?php require ROOT.'/resources/views/components/model-specifications.php'; ?>
            <?php require ROOT.'/resources/views/components/leather-colors.php'; ?>
            <p>Czas realizacji: orientacyjnie <?= e(modelLeadTime($product)) ?>.</p>
            <?php if(empty($modelPreview) && modelOrderable($product)): ?><a class="order-link" href="/konfigurator/<?= e($product['slug']) ?>/">Skonfiguruj zapytanie</a>
            <?php elseif(empty($modelPreview)): ?><p>Model jest chwilowo niedostępny.</p><?php endif; ?>
        </div>
    </div>
<?php journalStrip($product['slug']); ?>
</main>

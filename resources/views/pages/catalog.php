<main id="main-content" class="page-shell container">
<p class="section-kicker">RĘCZNE RZEMIOSŁO</p><h1>Katalog</h1>
<p>Modele demonstracyjne. Zdjęcia poglądowe; szczegóły i cena do uzgodnienia.</p>
<nav class="category-nav" aria-label="Kategorie"><a href="/katalog/"<?= $category===''?' aria-current="page"':'' ?>>Wszystkie</a><?php foreach(categories() as $slug=>$label): ?><a href="/katalog/<?= e($slug) ?>/"<?= $slug===$category?' aria-current="page"':'' ?>><?= e($label) ?></a><?php endforeach; ?></nav>
<div class="product-grid"><?php foreach($products as $product): ?><article class="product-card"><a href="/produkt/<?= e($product['slug']) ?>/"><img src="<?= e($product['image']) ?>" alt="Zdjęcie poglądowe — <?= e($product['name']) ?>" loading="lazy" decoding="async" /><h2><?= e($product['name']) ?></h2></a><p><?= e(categories()[$product['category']]) ?> · <?= e(modelPrice($product)) ?></p><?php require ROOT.'/resources/views/components/leather-colors.php'; ?><a class="order-link" href="/konfigurator/<?= e($product['slug']) ?>/">Skonfiguruj</a></article><?php endforeach; ?></div>
<?php if (!$products): ?><p>Ta kategoria jest w przygotowaniu.</p><?php endif; ?>
</main>
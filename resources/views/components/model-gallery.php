<?php $photos=modelImages($product); ?>
<div data-gallery>
<a href="<?= e($photos[0]) ?>"><img class="product-image" src="<?= e($photos[0]) ?>" alt="<?= e(($product['imageAlt']??'')?:$product['name']) ?>" fetchpriority="high"></a>
<?php if(count($photos)>1): ?><div class="product-thumbnails">
<?php foreach(array_slice($photos,1) as $index=>$photo): ?>
<a href="<?= e($photo) ?>"><img src="<?= e($photo) ?>" alt="<?= e($product['name'].' — zdjęcie '.($index+2)) ?>" loading="lazy" decoding="async"></a>
<?php endforeach; ?></div><?php endif; ?>
</div>
<dialog id="viewer" aria-label="Galeria produktu">
<div class="viewer-tools"><button type="button" data-prev aria-label="Poprzednie zdjęcie">←</button><output aria-live="polite"></output><button type="button" data-next aria-label="Następne zdjęcie">→</button><button type="button" data-zoom>Powiększ</button><button type="button" data-close autofocus>Zamknij</button></div>
<div class="viewer-photo"><img alt=""></div>
</dialog>

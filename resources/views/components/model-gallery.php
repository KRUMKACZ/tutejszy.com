<?php $photos=modelImages($product); ?>
<img class="product-image" src="<?= e($photos[0]) ?>" alt="<?= e($product['name']) ?>" />
<?php if(count($photos)>1): ?><div class="product-thumbnails" aria-label="Dodatkowe zdjęcia produktu"><?php foreach(array_slice($photos,1) as $index=>$photo): ?><a href="<?= e($photo) ?>" target="_blank" rel="noopener"><img src="<?= e($photo) ?>" alt="<?= e($product['name'].' — zdjęcie '.($index+2)) ?>" loading="lazy" decoding="async" /></a><?php endforeach; ?></div><?php endif; ?>

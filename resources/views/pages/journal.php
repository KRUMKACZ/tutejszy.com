<main id="main-content" class="page-shell container journal">
<p class="section-kicker">TUTEJSZY · IŁAWA</p>
<h1><?= $filter?e(jCategories()[$filter]):'Dziennik pracowni' ?></h1>
<p>O skórze, narzędziach i detalach, które widać dopiero z bliska.</p>
<nav class="category-nav" aria-label="Kategorie dziennika">
<?php foreach([''=>'Wszystkie']+jCategories() as $key=>$name): ?>
<a href="/dziennik/<?= $key!==''?'kategoria/'.e($key).'/':'' ?>" <?= $filter===(string)$key?'aria-current="page"':'' ?>><?= e($name) ?></a>
<?php endforeach; ?></nav>
<?php if (!$posts): ?><p>Przygotowujemy pierwsze wpisy. Zapraszamy wkrótce.</p>
<?php else:
$featured=array_filter($posts,fn($p)=>$p['featured']);
$first=array_key_first($featured)??array_key_first($posts);
jCard($posts[$first],true);
unset($posts[$first]);
$limit=max(6,min(max(6,count($posts)),(int)($_GET['ile']??6))); ?>
<div class="j-grid"><?php foreach(array_slice($posts,0,$limit) as $i=>$p): ?><div id="wpis-<?= $i ?>"><?php jCard($p); ?></div><?php endforeach; ?></div>
<?php if(count($posts)>$limit): ?><a class="order-link" href="?ile=<?= $limit+6 ?>#wpis-<?= $limit ?>">Pokaż kolejne wpisy</a><?php endif; endif; ?>
</main>
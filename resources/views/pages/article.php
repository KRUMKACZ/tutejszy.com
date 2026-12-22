<main id="main-content" class="page-shell container journal">
<article class="j-article">
<?php if(!empty($preview)): ?><p class="form-error">Podgląd administratora · <a href="/admin/#journal">Wróć do panelu</a></p><?php endif; ?>
<nav aria-label="Ścieżka"><a href="/">Start</a> / <a href="/dziennik/">Dziennik</a> / <a href="/dziennik/kategoria/<?= e($entry['category']) ?>/"><?= e(jCategories()[$entry['category']]) ?></a></nav>
<h1><?= e($entry['title']) ?></h1>
<p class="j-intro"><?= e($entry['excerpt']) ?></p>
<p class="muted-copy"><?= $entry['date']?jDate($entry['date']):'Szkic' ?> · <?= jMinutes($entry) ?> min czytania</p>
<img class="j-cover" src="<?= e($entry['cover']) ?>" alt="<?= e($entry['alt']) ?>">
<?php $inline=[]; foreach($entry['blocks'] as $b):
$t=$b['type']; $v=$b['text'];
if ($t==='text'): ?><p><?= jInline($v) ?></p>
<?php elseif ($t==='h2'): ?><h2><?= e($v) ?></h2>
<?php elseif ($t==='h3'): ?><h3><?= e($v) ?></h3>
<?php elseif ($t==='quote'): ?><blockquote><?= jInline($v) ?></blockquote>
<?php elseif ($t==='tip'||$t==='warning'): ?><aside class="j-<?= $t ?>"><strong><?= $t==='tip'?'Wskazówka':'Uwaga' ?></strong><p><?= jInline($v) ?></p></aside>
<?php elseif ($t==='list'||$t==='ordered'): $tag=$t==='list'?'ul':'ol'; ?>
<<?= $tag ?>><?php foreach(explode("\n",$v) as $line) if(trim($line)!==''): ?><li><?= jInline($line) ?></li><?php endif; ?></<?= $tag ?>>
<?php elseif ($t==='video'): ?><video controls preload="metadata" src="<?= e($v) ?>"></video>
<?php elseif ($t==='product'): $inline[]=$v; jProduct($v);
elseif (in_array($t,['image','gallery','compare'],true)): ?>
<figure><div class="j-<?= $t ?>"><?php foreach($b['files'] as $i=>$src): ?><a href="<?= e($src) ?>"><img src="<?= e($src) ?>" alt="<?= e(($v?:$entry['title']).' · '.($i+1)) ?>" loading="lazy"></a><?php endforeach; ?></div><figcaption><?= e($v) ?></figcaption></figure>
<?php endif; endforeach;
$linked=array_filter(array_diff($entry['products'],$inline),fn($slug)=>product($slug));
if($linked): ?><h2>W pracowni</h2><?php foreach($linked as $slug) jProduct($slug); endif; ?>
</article>
<?php journalStrip('',$entry); ?>
</main>
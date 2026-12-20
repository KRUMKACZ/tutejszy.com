<main id="main-content" class="content">
            <div id="home" class="banner-full" style="background-image:url('<?= e(coverUrl()) ?>'),url('/assets/images/header.webp')">
                <div class="welcome">
                    <div class="hero-copy">
                        <img class="hero-mark" src="/assets/images/tutejszy-logo-v2-40.png" alt="" width="40" height="40" />
                        <p class="hero-eyebrow">PRACOWNIA RZEMIEŚLNICZA · IŁAWA</p>
                        <h1>TUTEJSZY<span>.COM</span></h1>
                        <p class="hero-tagline"><?= e(siteSetting('headline','Ręcznie wykonane. Z pasją. Na lata.')) ?></p>
                        <a class="hero-link" href="/katalog/">Zobacz kolekcję</a>
                    </div>
                </div>

                <div class="mouse-position">
                    <a class="scroll" href="#oders" aria-label="Przejdź do zamówień">
                        <div class="mouse">
                            <div class="mouse-buttom"></div>
                        </div>
                    </a>
                </div>
            </div>

            <section id="oders" class="info">
                <div class="order-copy">
                    <p class="section-kicker">NA INDYWIDUALNE ZAMÓWIENIE</p>
                    <h2>Tworzymy z myślą o Tobie.</h2>
                    <p>Aktualny czas realizacji nowych zamówień: <?= e(workshopSettings()['lead_time']) ?>.</p>
                    <?php if(workshopSettings()['message']!==''): ?><p><?= e(workshopSettings()['message']) ?></p><?php endif; ?>
                    <a class="order-link" href="/zamowienia/">Skontaktuj się z pracownią</a>
                </div>
            </section>


<section id="featured-collection" class="featured-collection container">
<?php
$chosen=array_filter(catalog(),static fn($p)=>!empty($p['featured']));
usort($chosen,static fn($a,$b)=>($a['rank']??100)<=>($b['rank']??100));
?>
<p class="section-kicker">RĘCZNE RZEMIOSŁO</p>
<h2><?= e(siteSetting('collection_title','Wybrana kolekcja')) ?></h2>
<?php if ($intro=siteSetting('intro')): ?><p><?= e($intro) ?></p><?php endif; ?>
<?php if ($chosen): ?>
<div class="studio-grid">
<?php foreach($chosen as $item): ?>
<a href="/produkt/<?= e($item['slug']) ?>/"><img src="<?= e($item['image']) ?>" alt="" loading="lazy" decoding="async">
<strong><?= e($item['name']) ?></strong><span><?= e(modelPrice($item)) ?><?= !empty($item['demo'])?' · Demo':'' ?></span></a>
<?php endforeach; ?></div>
<?php else: ?>
<p class="muted-copy">Zdjęcia poglądowe · inspiracje</p>
<div class="archive-grid">
<?php foreach(['Torba skórzana','Pasek skórzany','Portfel','Torba w użyciu','Skórzane etui','Portfel ze skóry','Pasek','Detal paska'] as $i=>$caption): ?>
<a href="/katalog/"><img src="<?= e(stock($i,720)) ?>" alt="<?= e($caption) ?>" loading="lazy" decoding="async"></a>
<?php endforeach; ?></div>
<?php endif; ?>
<a class="order-link" href="/katalog/">Przejdź do katalogu</a></section>
<?php if(siteSetting('video','1')==='1'): ?>
<section class="video">
                <h2 class="visually-hidden">Wideo</h2>
                <div class="video-conteiner">
                    <video data-src="<?= e(siteSetting('movie','/assets/video/demo.mp4')) ?>" muted loop playsinline preload="none" controls></video>
                </div>
            </section>

<?php endif; ?>
</main>

<main id="main-content" class="content">
            <div id="home" class="banner-full">
                <div class="welcome">
                    <div class="hero-copy">
                        <img class="hero-mark" src="/assets/images/tutejszy-logo-v2-40.png" alt="" width="40" height="40" />
                        <p class="hero-eyebrow">PRACOWNIA RZEMIEŚLNICZA · IŁAWA</p>
                        <h1>TUTEJSZY<span>.COM</span></h1>
                        <p class="hero-tagline">Ręcznie wykonane. Z pasją. Na lata.</p>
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
<p class="section-kicker">RĘCZNE RZEMIOSŁO</p><h2>Wybrana kolekcja</h2>
<p class="muted-copy">Zdjęcia archiwalne — inspiracje przed aktualizacją katalogu.</p>
<div class="archive-grid"><?php for ($i=1;$i<=8;$i++): ?><a href="/katalog/" aria-label="Przejdź do katalogu"><img src="/assets/images/gallery/<?= $i ?>.webp" alt="Archiwalne zdjęcie wyrobu skórzanego <?= $i ?>" loading="lazy" decoding="async" /></a><?php endfor; ?></div>
<a class="order-link" href="/katalog/">Przejdź do katalogu</a></section>
            <section class="video">
                <h2 class="visually-hidden">Wideo</h2>
                <div class="video-conteiner">
                    <video data-src="/assets/video/demo.mp4" muted loop playsinline preload="none" controls></video>
                </div>
            </section>

</main>

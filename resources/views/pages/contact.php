<main id="main-content" class="page-shell container workshop-page">
    <div class="workshop-intro">
        <div class="workshop-copy">
            <p class="section-kicker">Pracownia Tutejszy</p>
            <h1>Kontakt</h1>
            <p class="workshop-lead">Zastanawiasz się nad wyborem skóry, rozmiarem paska albo terminem realizacji? Chętnie pomożemy.</p>

            <address class="contact-channels">
                <div>
                    <svg class="contact-icon" viewBox="0 0 24 24" aria-hidden="true">
                        <rect x="2" y="5" width="20" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>
                    </svg>
                    <div>
                        <span class="section-kicker">E-mail</span>
                        <a href="mailto:<?= e($workshop['email']) ?>"><?= e($workshop['email']) ?><span aria-hidden="true"> ↗</span></a>
                    </div>
                </div>
                <div>
                    <svg class="contact-icon" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M5 3h3l2 5-2.5 2.5a15 15 0 0 0 6 6L16 14l5 2v3a2 2 0 0 1-2 2C11 21 3 13 3 5a2 2 0 0 1 2-2Z"/>
                    </svg>
                    <div>
                        <span class="section-kicker">Telefon</span>
                        <?php if ($workshop['phone'] !== ''): ?>
                            <a href="tel:<?= e(preg_replace('/[^+0-9]/','',$workshop['phone'])) ?>"><?= e($workshop['phone']) ?><span aria-hidden="true"> ↗</span></a>
                        <?php else: ?>
                            <p>Wolisz porozmawiać? Zostaw swój numer w wiadomości e-mail.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </address>
        </div>
        <section class="workshop-photo contact-visit" aria-labelledby="visit-heading">
            <img src="/assets/images/journal/4.webp" alt="" width="436" height="346">
            <div>
                <div class="section-kicker">
                    <svg class="contact-icon" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.7"/>
                    </svg>
                    Wizyta w pracowni
                </div>
                <h2 id="visit-heading">14-200 Iława, Polska</h2>
                <?php if ($workshop['street'] !== ''): ?><p><?= e($workshop['street']) ?></p><?php endif; ?>
                <?php if ($workshop['hours'] !== ''): ?><p><?= e($workshop['hours']) ?></p><?php endif; ?>
                <?php if ($workshop['street'] === '' || $workshop['hours'] === ''): ?>
                    <p>Przed wizytą <a href="mailto:<?= e($workshop['email']) ?>?subject=<?= rawurlencode('Wizyta w pracowni') ?>">napisz do nas</a>, żeby ustalić szczegóły spotkania.</p>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <section class="contact-faq" aria-labelledby="questions-heading">
        <h2 id="questions-heading">Przed zamówieniem</h2>
        <div>
            <details>
                <summary>Co warto podać w wiadomości?</summary>
                <p>Podaj nazwę modelu lub wklej link z <a href="/katalog/">katalogu</a>. Dopisz, jaki kolor i rozmiar Cię interesują. Jeśli to prezent, daj znać, na kiedy go potrzebujesz.</p>
            </details>
            <details>
                <summary>Ile czasu zajmuje wykonanie zamówienia?</summary>
                <p>Orientacyjny czas realizacji to <strong><?= e($workshop['lead_time']) ?></strong>. Przy każdym modelu znajdziesz aktualny szacunek. Dokładny termin ustalimy z Tobą indywidualnie.</p>
            </details>
            <details>
                <summary>Czy mogę dodać inicjały lub zmienić kolor nici?</summary>
                <p>W konfiguratorze wybranego modelu sprawdzisz dostępne opcje. Jeśli masz inny pomysł, opisz go w wiadomości. Sprawdzimy, co możemy zmienić.</p>
            </details>
        </div>
    </section>
</main>

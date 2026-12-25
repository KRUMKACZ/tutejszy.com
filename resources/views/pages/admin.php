<?php if (!$authenticated): ?>
<main id="main-content" class="login-layout">
    <aside class="login-cover" aria-label="Tutejszy — pracownia rzemieślnicza">
        <a href="/" class="admin-brand"><img src="/assets/images/tutejszy-logo-v2.svg" alt="" width="34" height="34" /><span>TUTEJSZY<small>.COM</small></span></a>
        <div class="login-cover-copy">
            <p class="admin-eyebrow">PRACOWNIA RZEMIEŚLNICZA · IŁAWA</p>
            <p class="login-motto">Ręcznie wykonane.<br />Z pasją. Na lata.</p>
            <p>Przestrzeń do zarządzania Twoim rzemiosłem.</p>
        </div>
        <span class="login-cover-footer">TUTEJSZY / PANEL PRACOWNI</span>
    </aside>
    <section class="login-content">
        <a class="back-link" href="/">← Wróć do strony</a>
        <div class="login-card">
            <span class="login-mark"><img src="/assets/images/tutejszy-logo-v2.svg" alt="" width="32" height="32" /></span>
            <p class="admin-eyebrow">STREFA ADMINISTRATORA</p>
            <h1>Witaj w pracowni.</h1>
            <p class="admin-muted">Zaloguj się, aby zarządzać katalogiem i zapytaniami klientów.</p>
            <form method="post" action="/admin/" class="admin-form login-form">
                <input type="hidden" name="csrf" value="<?= e(csrf()) ?>" />
                <input type="hidden" name="action" value="login" />
                <label for="password">Hasło administratora</label>
                <div class="password-field">
                    <input id="password" name="password" type="password" autocomplete="current-password" required placeholder="Wprowadź hasło" <?= $error!==''?'aria-invalid="true" aria-describedby="login-error"':'' ?> />
                    <button type="button" class="password-toggle" data-password-toggle aria-controls="password" aria-pressed="false" hidden>Pokaż</button>
                </div>
                <?php if ($error!==''): ?><p id="login-error" class="notice notice-error" role="alert"><?= e($error) ?></p><?php endif; ?>
                <button class="admin-button primary login-submit" type="submit">Zaloguj <span aria-hidden="true">→</span></button>
            </form>
            <p class="login-note">Dostęp wyłącznie dla administratora pracowni.</p>
        </div>
        <p class="login-bottom">© TUTEJSZY <?= date('Y') ?> · Panel pracowni</p>
    </section>
</main>
<?php else: ?>
<?php
$visibleCount = count(array_filter($models, static fn($model) => empty($model['hidden'])));
$library = mediaLibrary();
$entries = jPosts(true,true);
$jCounts = array_fill_keys([...array_keys(J_STATES),'trash'],0);
foreach ($entries as $jp) $jCounts[empty($jp['trashedAt'])?$jp['state']:'trash']++;
$requestsEnabled = enabled();

// The sidebar and the page use the same ordered list of section IDs.
$sections = [
    'overview' => [
        'label' => 'Przegląd', 'group' => 'Twoja pracownia',
        'description' => 'Zarządzaj kolekcją i obsługą zapytań w jednym miejscu.',
    ],
    'orders' => [
        'label' => 'Zapytania', 'group' => 'Obsługa klientów', 'count' => $counts['new'],
        'description' => 'Wyniki: '.$listing['matches'].' z '.$total.' · Strona '.$listing['page'].' z '.$listing['pages'],
    ],
    'catalog' => [
        'label' => 'Katalog', 'group' => 'Produkty', 'count' => $visibleCount,
        'description' => 'Edytuj modele, dostępność, kolejność i zdjęcia. Ukryte modele pozostają w panelu.',
    ],
    'materials' => [
        'label' => 'Materiały', 'group' => 'Pracownia',
        'description' => 'Zarządzaj skórami i ich dostępnością dla powiązanych modeli.',
    ],
    'costs' => [
        'label' => 'Kalkulator', 'title' => 'Kalkulator kosztów', 'group' => 'Pracownia',
        'description' => 'Obliczenia robocze, bez zapisu i bez zmiany cen katalogowych.',
    ],
    'journal' => [
        'label'=>'Dziennik', 'group'=>'Treści',
        'description'=>'Pisz i publikuj artykuły z pracowni.',
    ],
    'media' => [
        'label' => 'Zdjęcia', 'group' => 'Biblioteka',
        'description' => 'Zdjęcia możesz wykorzystać ponownie w edytorze modelu. Historia zmian również chroni je przed usunięciem.',
    ],
    'homepage' => [
        'label' => 'Strona główna', 'group' => 'Treści',
        'description' => 'Edytuj hasło, opis kolekcji i film na stronie głównej.',
    ],
    'site-settings' => [
        'label' => 'Ustawienia strony', 'group' => 'Pracownia',
        'description' => 'Dane kontaktowe i informacje wyświetlane klientom.',
    ],
    'requests-settings' => [
        'label' => 'Formularz zapytań', 'group' => 'Ustawienia strony',
        'description' => 'Włącz lub wyłącz przyjmowanie zapytań online niezależnie od trybu serwisowego.',
    ],
    'maintenance' => [
        'label' => 'Tryb serwisowy', 'group' => 'Ustawienia strony',
        'description' => 'Zarządzaj dostępnością strony dla odwiedzających.',
    ],
    'diagnostics' => [
        'label' => 'Diagnostyka', 'group' => 'System',
        'description' => 'Stan środowiska aplikacji (dostęp tylko dla administratora).',
    ],
    'login-history' => [
        'label' => 'Historia logowania', 'group' => 'Bezpieczeństwo',
        'description' => 'Ostatnie 200 zdarzeń w czasie lokalnym (Europe/Warsaw). Przechowujemy do 5000 wpisów przez maksymalnie 90 dni.',
    ],
];
?>
<div class="admin-shell">
    <?php require ROOT.'/resources/views/components/admin/sidebar.php'; ?>
    <main id="main-content" class="admin-main">
        <header class="admin-topbar"><span>Pracownia / Zarządzanie<?php if($maintenance): ?> · <a href="#maintenance" class="maintenance-top-label">Tryb serwisowy</a><?php endif; ?></span><span class="studio-env <?= studioProduction()?'prod':'local' ?>"><?= studioProduction()?'Produkcja':(env('TUTEJSZY_ENV')==='local' || in_array(strtolower(explode(':',$_SERVER['HTTP_HOST']??'')[0]),['localhost','127.0.0.1','tutejszy.local'],true)?'Local':'Inne środowisko') ?></span><span class="admin-user"><span class="user-avatar" aria-hidden="true">T</span> Administrator</span></header>
        <div class="admin-content">
            <?php foreach ($sections as $sectionId => $section): ?>
                <section id="<?= e($sectionId) ?>" class="admin-section" aria-labelledby="<?= e($sectionId) ?>-title">
                    <div class="section-heading">
                        <div>
                            <p class="admin-eyebrow"><?= e($section['group']) ?></p>
                            <?php if ($sectionId === 'overview'): ?>
                                <h1 id="overview-title"><?= e($section['label']) ?></h1>
                            <?php else: ?>
                                <h2 id="<?= e($sectionId) ?>-title"><?= e($section['title'] ?? $section['label']) ?></h2>
                            <?php endif; ?>
                            <p class="admin-muted"><?= e($section['description']) ?></p>
                        </div>
                        <?php if ($sectionId === 'overview' || $sectionId === 'catalog'): ?>
                            <a class="admin-button <?= $sectionId === 'overview' ? 'primary' : 'secondary' ?>" href="#new-model">+ Dodaj model</a>
                        <?php endif; ?>
                    </div>
                    <?php if ($noticeTarget === $sectionId) require ROOT.'/resources/views/components/admin/notice.php'; ?>
                    <?php require ROOT.'/resources/views/components/admin/'.$sectionId.'.php'; ?>
                </section>
            <?php endforeach; ?>
            <footer class="admin-footer">TUTEJSZY · Panel pracowni · <?= e(APP_VERSION) ?> <span>© <?= date('Y') ?></span></footer>
        </div>
    </main>
</div>
<?php endif; ?>

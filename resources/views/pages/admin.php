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
<div class="admin-shell">
    <aside class="admin-sidebar">
        <a href="/admin/" class="admin-brand"><img src="/assets/images/tutejszy-logo-v2.svg" alt="" width="32" height="32" /><span>TUTEJSZY<small>.COM</small><span class="brand-caption">PANEL PRACOWNI</span></span></a>
        <nav class="admin-nav" aria-label="Panel pracowni">
            <p class="nav-caption">ZARZĄDZANIE</p>
            <a href="#overview" aria-current="location"><span class="nav-icon" aria-hidden="true">▦</span> Przegląd</a>
            <a href="#requests-settings"><span class="nav-icon" aria-hidden="true">✉</span> Formularz zapytań</a>
            <a href="#login-history"><span class="nav-icon" aria-hidden="true">◷</span> Historia logowania</a>
            <a href="#homepage">Strona główna</a>
            <a href="#materials">Materiały</a>
            <a href="#media">Zdjęcia</a>
            <a href="#costs">Kalkulator</a>
            <a href="#site-settings"><span class="nav-icon" aria-hidden="true">⚙</span> Ustawienia strony</a>
            <a href="#diagnostics"><span class="nav-icon" aria-hidden="true">▤</span> Diagnostyka</a>
            <a href="#maintenance"><span class="nav-icon" aria-hidden="true">⚙</span> Tryb serwisowy</a>
            <a href="#catalog"><span class="nav-icon" aria-hidden="true">◇</span> Katalog <span class="nav-count"><?= count(array_filter($models,static fn($m)=>empty($m['hidden']))) ?></span></a>
            <a href="#orders"><span class="nav-icon" aria-hidden="true">≡</span> Zapytania <span class="nav-count"><?= $counts['new'] ?></span></a>
        </nav>
        <div class="sidebar-bottom">
            <a class="external-link" href="/">↗ Otwórz stronę</a>
            <form method="post" action="/admin/"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>" /><button class="logout-button" name="action" value="logout">Wyloguj <span aria-hidden="true">→</span></button></form>
        </div>
    </aside>
    <main id="main-content" class="admin-main">
        <header class="admin-topbar"><span>Pracownia / Zarządzanie<?php if($maintenance): ?> · <a href="#maintenance" class="maintenance-top-label">Tryb serwisowy</a><?php endif; ?></span><span class="admin-user"><span class="user-avatar" aria-hidden="true">T</span> Administrator</span></header>
        <div class="admin-content">
            <section id="overview" class="admin-section">
                <p class="admin-eyebrow">TWOJA PRACOWNIA</p>
                <div class="section-heading"><div><h1>Przegląd</h1><p class="admin-muted">Zarządzaj kolekcją i obsługą zapytań w jednym miejscu.</p></div><a class="admin-button primary" href="#new-model">+ Dodaj model</a></div>
                <?php if ($error!==''): ?><div class="notice notice-error" role="alert"><?= e($error) ?></div><?php endif; ?>
                <div class="metric-grid">
                    <a class="metric-card" href="#catalog"><span>Widoczne modele</span><strong><?= count(array_filter($models,static fn($m)=>empty($m['hidden']))) ?></strong><small>Otwórz katalog →</small></a>
                    <a class="metric-card" href="#orders"><span>Nowe zapytania</span><strong><?= $counts['new'] ?></strong><small>Do przejrzenia →</small></a>
                    <a class="metric-card" href="#orders"><span>W realizacji</span><strong><?= $counts['production'] ?></strong><small>W trakcie produkcji</small></a>
                    <a class="metric-card" href="#orders"><span>Wszystkie zapytania</span><strong><?= $total ?></strong><small>Łącznie w bazie</small></a>
                </div>
                <div class="system-banner"><span class="status-dot <?= enabled()?'on':'off' ?>"></span><div><strong>Formularz zapytań: <?= enabled()?'aktywny':'wyłączony' ?></strong><p><?= $maintenance?'Dostęp publiczny jest wstrzymany.':(enabled()?'Klienci mogą wysyłać zapytania online.':'Klienci mogą przygotować konfigurację i wysłać ją e-mailem.') ?></p></div><a class="admin-button secondary" href="#requests-settings">Ustawienia</a></div>
            </section>
            <?php require ROOT."/resources/views/components/admin/request-settings.php"; ?>
            <section id="maintenance" class="admin-section">
                <?php if (str_starts_with($flash,'Tryb serwisowy')): ?><div class="notice notice-success" role="status"><?= e($flash) ?></div><?php endif; ?>
                <div class="section-heading"><div><p class="admin-eyebrow">USTAWIENIA STRONY</p><h2>Tryb serwisowy</h2><p class="admin-muted">Zarządzaj dostępnością strony dla odwiedzających.</p></div></div>
                <div class="maintenance-setting <?= $maintenance?'maintenance-active':'' ?>">
                    <div class="maintenance-setting-top"><span class="status-dot <?= $maintenance?'off':'on' ?>" aria-hidden="true"></span><strong><?= $maintenance?'Strona w trybie serwisowym':'Strona dostępna publicznie' ?></strong><span class="status-badge <?= $maintenance?'status-review':'status-ready' ?>"><?= $maintenance?'Włączony':'Wyłączony' ?></span></div>
                    <p><?= $maintenance?'Odwiedzający widzą komunikat o pracach technicznych. Jako zalogowany administrator nadal masz dostęp do całej strony.':'Odwiedzający mają dostęp do strony. Włącz tryb serwisowy na czas zmian i aktualizacji.' ?></p>
                    <div class="maintenance-actions">
                        <?php if($maintenance): ?>
                        <form method="post" action="/admin/"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>" /><input type="hidden" name="mode" value="0" /><button class="admin-button primary" name="action" value="maintenance">Wyłącz tryb serwisowy</button></form>
                        <?php else: ?>
                        <details class="maintenance-confirm"><summary class="admin-button secondary">Włącz tryb serwisowy</summary><p>Strona stanie się niedostępna dla odwiedzających. Panel pozostanie dostępny.</p><form method="post" action="/admin/"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>" /><input type="hidden" name="mode" value="1" /><button class="admin-button primary" name="action" value="maintenance">Potwierdź włączenie</button></form></details>
                        <?php endif; ?>
                        <a class="admin-button secondary" href="/admin/?preview=maintenance" target="_blank" rel="noopener">Podgląd komunikatu ↗</a>
                        <a class="admin-button secondary" href="/" target="_blank" rel="noopener">Otwórz stronę ↗</a>
                    </div>
                </div>
            </section>
            <?php require ROOT."/resources/views/components/admin/studio.php"; ?>
            <?php require ROOT."/resources/views/components/admin/site-settings.php"; ?>
            <section id="catalog" class="admin-section">
                <?php if (str_starts_with($flash, "Model")): ?><div class="notice notice-success" role="status"><?= e($flash) ?></div><?php endif; ?>
                <div class="section-heading"><div><p class="admin-eyebrow">PRODUKTY</p><h2>Katalog</h2><p class="admin-muted">Edytuj modele, dostępność, kolejność i zdjęcia. Ukryte modele pozostają w panelu.</p></div><a href="#new-model" class="admin-button secondary">+ Dodaj model</a></div>
                <div class="filter-bar" data-filter-bar hidden><label>Wyszukaj model<input type="search" data-search="catalog" placeholder="Nazwa lub identyfikator" /></label><label>Kategoria<select data-select="catalog"><option value="">Wszystkie kategorie</option><?php foreach(categories() as $key=>$label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label></div>
                <div class="catalog-list" data-list="catalog">
                    <?php foreach ($models as $model): ?>
                        <details id="model-<?= e($model['slug']) ?>" class="model-card" data-filter-item data-category="<?= e($model['category']) ?>" data-search-text="<?= e($model['name'].' '.$model['slug']) ?>" <?= $error!=='' && input('action')==='save-model' && input('new_model')!=='1' && input('slug')===$model['slug']?'open':'' ?>>
                            <summary class="model-summary">
                                <img src="<?= e($model['image']) ?>" alt="" width="76" height="76" loading="lazy" decoding="async" />
                                <span class="model-name"><strong><?= e($model['name']) ?></strong><small><?= e($model['slug']) ?> · <?= e(categories()[$model['category']]) ?></small></span>
                                <span class="model-price"><?= e(modelPrice($model)) ?><small class="model-meta">Kolejność: <?= e((int)($model['sort_order']??100)) ?><?= !empty($model['updated_at'])?' · Zmieniono: '.e(substr($model['updated_at'],0,10)):'' ?></small></span>
                                <span class="status-badge <?= !empty($model['hidden'])?'neutral':'status-ready' ?>"><?= !empty($model['hidden'])?'Ukryty':e(modelAvailability($model)) ?></span>
                                <span class="edit-label">Edytuj <span class="chevron" aria-hidden="true">⌄</span></span>
                            </summary>
                            <div class="model-body">
                                <?php require ROOT.'/resources/views/components/admin/model-form.php'; ?>
                                <div class="model-footer">
                                    <a href="/admin/?preview=model&amp;slug=<?= e($model['slug']) ?>" target="_blank" rel="noopener">Podgląd modelu ↗</a>
                                    <?php if(empty($model['hidden'])): ?><a href="/produkt/<?= e($model['slug']) ?>/">Strona publiczna ↗</a><?php endif; ?>
                                    <form method="post" action="/admin/"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>" /><input type="hidden" name="slug" value="<?= e($model['slug']) ?>" /><button class="admin-button secondary" name="action" value="duplicate-model">Kopiuj jako ukryty</button></form>
                                    <form method="post" action="/admin/"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>" /><input type="hidden" name="slug" value="<?= e($model['slug']) ?>" /><button class="admin-button secondary" name="action" value="<?= !empty($model['hidden'])?'restore-model':'hide-model' ?>"><?= !empty($model['hidden'])?'Przywróć model':'Ukryj model' ?></button></form>
                                </div>
                            </div>
                        </details>
                    <?php endforeach; ?>
                    <?php if (!$models): ?><div class="empty-state"><h3>Brak widocznych modeli</h3><p>Dodaj pierwszy model do katalogu.</p></div><?php endif; ?>
                    <p class="empty-state" data-empty="catalog" hidden>Nie znaleziono pasujących modeli.</p>
                </div>
                <?php $model=['slug'=>'','name'=>'','category'=>'torby','description'=>'','image'=>stock(0),'price'=>null]; ?>
                <details id="new-model" class="new-model-card" <?= $error!=='' && input('action')==='save-model' && (input('new_model')==='1' || !in_array(input('slug'),array_column($models,'slug'),true))?'open':'' ?>>
                    <summary><span class="add-icon" aria-hidden="true">+</span><span><strong>Dodaj model</strong><small>Utwórz nową pozycję w katalogu</small></span><span class="chevron" aria-hidden="true">⌄</span></summary>
                    <div class="model-body"><?php require ROOT.'/resources/views/components/admin/model-form.php'; ?></div>
                </details>
            </section>
            <section id="orders" class="admin-section">
                <?php if ($flash!=="" && !str_starts_with($flash, "Model") && !str_starts_with($flash, "Tryb serwisowy") && !str_starts_with($flash, "Formularz zapytań:") && !str_starts_with($flash,'Ustawienia strony')): ?><div class="notice notice-success" role="status"><?= e($flash) ?></div><?php endif; ?>
                <div class="section-heading"><div><p class="admin-eyebrow">OBSŁUGA KLIENTÓW</p><h2>Zapytania</h2><p class="admin-muted">Najnowsze <?= count($orders) ?> z <?= $total ?> zapytań (maksymalnie 200).</p></div></div>
                <div class="filter-bar" data-filter-bar hidden><label>Wyszukaj zapytanie<input type="search" data-search="orders" placeholder="Numer, klient, e-mail lub model" /></label><label>Status<select data-select="orders"><option value="">Wszystkie statusy</option><?php foreach(statuses() as $key=>$label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label></div>
                <div class="orders-list" data-list="orders">
                    <?php foreach ($orders as $order): require ROOT.'/resources/views/components/admin/order-card.php'; endforeach; ?>
                    <?php if (!$orders): ?><div class="empty-state"><span class="empty-icon" aria-hidden="true">≡</span><h3>Brak zapytań.</h3><p>Nowe zapytania klientów pojawią się w tym miejscu po ich przesłaniu.</p><a href="/katalog/" class="admin-button secondary">Otwórz katalog</a></div><?php endif; ?>
                    <p class="empty-state" data-empty="orders" hidden>Nie znaleziono pasujących zapytań.</p>
                </div>
            </section>
            <?php require ROOT."/resources/views/components/admin/login-history.php"; ?>
            <footer class="admin-footer">TUTEJSZY · Panel pracowni · <?= e(APP_VERSION) ?> <span>© <?= date('Y') ?></span></footer>
        </div>
    </main>
</div>
<?php endif; ?>

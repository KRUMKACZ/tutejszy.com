<div class="metric-grid">
    <a class="metric-card" href="#catalog"><span>Widoczne modele</span><strong><?= $visibleCount ?></strong><small>Otwórz katalog →</small></a>
    <a class="metric-card" href="#orders"><span>Nowe zapytania</span><strong><?= $counts['new'] ?></strong><small>Do przejrzenia →</small></a>
    <a class="metric-card" href="#orders"><span>W realizacji</span><strong><?= $counts['production'] ?></strong><small>W trakcie produkcji</small></a>
    <a class="metric-card" href="#orders"><span>Wszystkie zapytania</span><strong><?= $total ?></strong><small>Łącznie w bazie</small></a>
</div>
<div class="system-banner"><span class="status-dot <?= $requestsEnabled?'on':'off' ?>"></span><div><strong>Formularz zapytań: <?= $requestsEnabled?'aktywny':'wyłączony' ?></strong><p><?= $maintenance?'Dostęp publiczny jest wstrzymany.':($requestsEnabled?'Klienci mogą wysyłać zapytania online.':'Klienci mogą przygotować konfigurację i wysłać ją e-mailem.') ?></p></div><a class="admin-button secondary" href="#requests-settings">Ustawienia</a></div>

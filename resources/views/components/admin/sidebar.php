<?php
$icons = [
    'journal' => 'M3 4h7l2 2 2-2h7v16h-7l-2 2-2-2H3z M12 6v16',
    'overview' => 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
    'requests-settings' => 'M4 5h16q2 0 2 2v10q0 2-2 2H4q-2 0-2-2V7q0-2 2-2z M3 6l9 7 9-7',
    'login-history' => 'M3 11a9 9 0 1 1 2.5 7 M3 5v6h6 M12 7v5l3 2',
    'homepage' => 'M2 11l10-8 10 8 M5 9v12h5v-7h4v7h5V9',
    'materials' => 'M2 7l10-5 10 5-10 5z M2 12l10 5 10-5 M2 17l10 5 10-5',
    'media' => 'M5 3h14q2 0 2 2v14q0 2-2 2H5q-2 0-2-2V5q0-2 2-2z M3 17l5-5 3 3 5-6 5 6 M8 8h.1',
    'costs' => 'M6 2h12q2 0 2 2v16q0 2-2 2H6q-2 0-2-2V4q0-2 2-2z M8 7h8 M8 11h.2 M12 11h.2 M16 11h.2 M8 15h.2 M12 15h.2 M16 15v3 M8 18h.2 M12 18h.2',
    'site-settings' => 'M3 6h4m4 0h10 M3 12h10m4 0h4 M3 18h4m4 0h10 M7 6a2 2 0 1 0 4 0 2 2 0 1 0-4 0 M13 12a2 2 0 1 0 4 0 2 2 0 1 0-4 0 M7 18a2 2 0 1 0 4 0 2 2 0 1 0-4 0',
    'diagnostics' => 'M2 12h5l3-9 4 18 3-9h5',
    'maintenance' => 'M21 6l-4 4-3-3 4-4a6 6 0 0 0-8 7L3 17a2.8 2.8 0 0 0 4 4l7-7a6 6 0 0 0 7-8z',
    'catalog' => 'M3 7l9-5 9 5v10l-9 5-9-5z M3 7l9 5 9-5 M12 12v10 M7.5 4.5l9 5',
    'orders' => 'M5 4h14q2 0 2 2v10q0 2-2 2H9l-6 4V6q0-2 2-2z M7 9h10 M7 13h6',
];
?>
<aside class="admin-sidebar">
    <div class="sidebar-head">
        <a href="/admin/" class="admin-brand"><img src="/assets/images/tutejszy-logo-v2.svg" alt="" width="32" height="32" /><span>TUTEJSZY<small>.COM</small><span class="brand-caption">PANEL PRACOWNI</span></span></a>
        <button type="button" class="menu-toggle" aria-controls="admin-menu" aria-expanded="false" hidden>
            <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18 M3 12h18 M3 18h18" /></svg>
            Menu
        </button>
    </div>
    <div id="admin-menu" class="sidebar-menu">
        <nav class="admin-nav" aria-label="Panel pracowni">
            <p class="nav-caption">Zarządzanie</p>
            <?php foreach ($sections as $sectionId => $section): ?>
                <a href="#<?= e($sectionId) ?>"<?= $sectionId === 'overview' ? ' aria-current="location"' : '' ?>>
                    <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="<?= e($icons[$sectionId]) ?>" /></svg>
                    <?= e($section['label']) ?>
                    <?php if (isset($section['count'])): ?><span class="nav-count"><?= $section['count'] ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-bottom">
            <a class="external-link" href="/">↗ Otwórz stronę</a>
            <form method="post" action="/admin/"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>" /><button class="logout-button" name="action" value="logout">Wyloguj <span aria-hidden="true">→</span></button></form>
        </div>
    </div>
</aside>

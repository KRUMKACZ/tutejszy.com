<?php
if ($error !== '' && $noticeTarget === 'requests-settings') {
    $requestSettings = ['mode' => input('mode') === '1', 'controller' => input('controller'), 'retention' => input('retention')];
}
?>
<div class="maintenance-setting">
    <div class="maintenance-setting-top"><span class="status-dot <?= $requestsEnabled?'on':'off' ?>" aria-hidden="true"></span><strong>Formularz zapytań: <?= $requestsEnabled?'aktywny':'wyłączony' ?></strong><span class="status-badge <?= $requestsEnabled?'status-ready':'neutral' ?>"><?= $requestsEnabled?'Włączony':'Wyłączony' ?></span></div>
    <p>Wyłączenie blokuje nowe zgłoszenia online. Katalog, konfigurator, wysyłka przez e-mail i zapisane zapytania pozostają dostępne. W trybie serwisowym odwiedzający nie mają dostępu do formularza.</p>
    <form method="post" action="/admin/#requests-settings" class="admin-form request-settings-form">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>" />
        <label>Przyjmowanie zapytań<select name="mode"><option value="0" <?= !$requestSettings['mode']?'selected':'' ?>>Wyłączone</option><option value="1" <?= $requestSettings['mode']?'selected':'' ?>>Włączone</option></select></label>
        <label>Administrator danych (do informacji o prywatności)<input name="controller" maxlength="500" value="<?= e($requestSettings['controller']) ?>" placeholder="Nazwa / imię i nazwisko, dane kontaktowe" /></label>
        <label>Okres przechowywania danych<input name="retention" maxlength="250" value="<?= e($requestSettings['retention']) ?>" placeholder="Ustalony okres lub kryteria przechowywania" /></label>
        <p class="admin-muted">Przed włączeniem zweryfikuj dane i informację o prywatności. Ustawienia są zapisywane w bazie, wartości z konfiguracji serwera służą jako domyślne.</p>
        <div class="maintenance-actions"><button class="admin-button primary" name="action" value="request-settings">Zapisz ustawienia</button><a class="admin-button secondary" href="/prywatnosc/" target="_blank" rel="noopener">Informacja o prywatności ↗</a></div>
    </form>
</div>

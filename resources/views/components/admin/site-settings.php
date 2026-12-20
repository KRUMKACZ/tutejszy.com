<?php $workshop=workshopSettings(); ?>
<section id="site-settings" class="admin-section">
    <?php if(str_starts_with($flash,'Ustawienia strony')): ?><div class="notice notice-success"><?= e($flash) ?></div><?php endif; ?>
    <div class="section-heading"><div><h2>Ustawienia strony</h2><p class="admin-muted">Dane kontaktowe i informacje wyświetlane klientom.</p></div></div>
    <form method="post" action="/admin/#site-settings" class="admin-form maintenance-setting">
        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>" />
        <div class="form-grid">
            <label>E-mail<input type="email" name="email" required maxlength="254" value="<?= e($workshop['email']) ?>" /><small>Kontakt, konfigurator i powiadomienia o zapytaniach.</small></label>
            <label>Orientacyjny czas realizacji<input name="lead_time" required maxlength="60" value="<?= e($workshop['lead_time']) ?>" /></label>
            <label>Telefon (opcjonalnie)<input name="phone" type="tel" maxlength="35" value="<?= e($workshop['phone']) ?>" /></label>
            <label class="full-field">Komunikat na stronie głównej (opcjonalnie)<textarea name="message" rows="3" maxlength="500"><?= e($workshop['message']) ?></textarea></label>
        </div>
        <button class="admin-button primary" name="action" value="site-settings">Zapisz ustawienia</button>
    </form>
</section>
<section id="diagnostics" class="admin-section">
    <div class="section-heading"><div><h2>Diagnostyka</h2><p class="admin-muted">Stan środowiska aplikacji (dostęp tylko dla administratora).</p></div></div>
    <?php $dir=storageDir(); $disk=@disk_free_space($dir); $backups=glob($dir.'/backups/db-*.sqlite')?:[]; rsort($backups); ?>
    <div class="maintenance-setting"><dl class="diagnostic-list">
        <dt>Wersja aplikacji</dt><dd><?= e(APP_VERSION) ?></dd>
        <dt>PHP</dt><dd><?= e(PHP_VERSION) ?></dd>
        <dt>SQLite</dt><dd><?= e((string)db()->query('SELECT sqlite_version()')->fetchColumn()) ?></dd>
        <dt>GD / WebP</dt><dd><?= function_exists('imagewebp')?'Dostępne':'Niedostępne' ?></dd>
        <dt>Zapis danych</dt><dd><?= is_writable($dir)?'Dostępny':'Brak uprawnień' ?></dd>
        <dt>Wolne miejsce</dt><dd><?= $disk===false?'Brak informacji':e(number_format($disk/1073741824,2,',',' ').' GB') ?></dd>
        <dt>Ostatnia kopia SQLite i zdjęć</dt><dd><?= $backups && is_file($backups[0].'.media/manifest.json')?e(gmdate('Y-m-d H:i:s',filemtime($backups[0])?:0).' UTC'):'Brak kopii z narzędzia backup' ?></dd>
    </dl></div>
</section>

<?php $workshop=workshopSettings();
if ($error !== '' && $noticeTarget === 'site-settings') {
    foreach (array_keys($workshop) as $name) $workshop[$name] = input($name);
}
?>
<form method="post" action="/admin/#site-settings" class="admin-form maintenance-setting">
    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>" />
    <div class="form-grid">
        <label>E-mail<input type="email" name="email" required maxlength="254" value="<?= e($workshop['email']) ?>" /><small>Kontakt, konfigurator i powiadomienia o zapytaniach.</small></label>
        <label>Orientacyjny czas realizacji<input name="lead_time" required maxlength="60" value="<?= e($workshop['lead_time']) ?>" /></label>
        <label>Telefon (opcjonalnie)<input name="phone" type="tel" maxlength="35" value="<?= e($workshop['phone']) ?>" /></label>
        <label>Ulica i numer w Iławie (opcjonalnie)<input name="street" maxlength="100" value="<?= e($workshop['street']) ?>" /><small>Adres publiczny na stronie Kontakt.</small></label>
        <label class="full-field">Godziny odwiedzin (opcjonalnie)<input name="hours" maxlength="160" value="<?= e($workshop['hours']) ?>" /><small>Jeśli zostawisz to pole puste, na stronie Kontakt poprosimy o wiadomość przed wizytą.</small></label>
        <label class="full-field">Komunikat na stronie głównej (opcjonalnie)<textarea name="message" rows="3" maxlength="500"><?= e($workshop['message']) ?></textarea></label>
    </div>
    <button class="admin-button primary" name="action" value="site-settings">Zapisz ustawienia</button>
</form>

<?php
$homeFailed = $error !== '' && $noticeTarget === 'homepage';
$homeValue = static fn(string $name, string $default = ''): string => $homeFailed ? input($name) : siteSetting($name, $default);
?>
<form class="maintenance-setting admin-form form-grid" method="post" action="/admin/#homepage">
    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>" />
    <label>Hasło<input name="headline" value="<?= e($homeValue('headline', 'Ręcznie wykonane. Z pasją. Na lata.')) ?>" /></label>
    <label>Tytuł kolekcji<input name="collection_title" value="<?= e($homeValue('collection_title', 'Wybrana kolekcja')) ?>" /></label>
    <label class="full-field">Opis kolekcji<textarea name="intro" rows="3"><?= e($homeValue('intro')) ?></textarea></label>
    <label>Film MP4 w katalogu publicznym<input name="movie" value="<?= e($homeValue('movie', '/assets/video/demo.mp4')) ?>" /></label>
    <label class="inline-check"><input type="checkbox" name="video" value="1" <?= $homeValue('video', '1') === '1' ? 'checked' : '' ?> />Pokaż film</label>
    <small class="full-field">Wybierz modele i ich kolejność w <a href="#catalog">katalogu</a>. Bez wyróżnionych modeli pokażemy do ośmiu widocznych produktów.</small>
    <div class="full-field"><button class="admin-button primary" name="action" value="homepage">Zapisz stronę główną</button></div>
</form>

<main id="main-content" class="page-shell container"><a href="/produkt/<?= e($product['slug']) ?>/">← <?= e($product['name']) ?></a><h1>Skonfiguruj <?= e($product['name']) ?></h1><p class="model-time">Czas realizacji: <?= e(modelLeadTime($product)) ?></p><p>Proponowane opcje wymagają potwierdzenia przez pracownię. To nie jest zakup ani wiążące zamówienie.</p>
<div class="product-detail"><div><?php require ROOT.'/resources/views/components/model-gallery.php'; ?><?php require ROOT.'/resources/views/components/model-specifications.php'; ?><p class="muted-copy">Zdjęcie poglądowe. Próbki kolorów nie odwzorowują dokładnie skóry.</p><div class="swatch-preview" id="swatch-preview" aria-hidden="true"></div><div class="live-summary" id="live-summary" aria-live="polite"></div></div>
<form method="post" class="config-form" id="config-form"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>" />
<?php if($error!==''): ?><p role="alert" class="form-error"><?= e($error) ?></p><?php endif; ?>
<?php
$choices=options($product);
$feeHint=static fn($amount): string=>$amount>0 ? ' (+'.number_format($amount,2,',',' ').' zł)' : '';
$colors=leatherColors($product);
foreach($choices as $key=>$option): ?>
<label for="<?= e($key) ?>"><?= e($option['label']) ?></label>
<select name="<?= e($key) ?>" id="<?= e($key) ?>" required>
    <?php foreach($option['values'] as $value=>$label): ?>
    <option value="<?= e((string)$value) ?>"<?php if($key==='leather'): ?> data-color="<?= e($colors[$value]['hex']) ?>"<?php endif; ?><?= input($key)===(string)$value?' selected':'' ?>><?= e($label.$feeHint($product['extras'][$key][$value]??0)) ?></option>
    <?php endforeach; ?>
</select>
<?php endforeach; ?>
<?php if(isset($choices['size']['values']['custom'])): ?>
<label id="custom-length-field" for="custom_length">Długość w cm dla opcji „Inna długość” (30–250)
    <input id="custom_length" name="custom_length" type="number" inputmode="numeric" min="30" max="250" step="1" value="<?= e(input('custom_length')) ?>">
</label>
<?php endif; ?>
<?php if($product['category']==='paski'): ?><p class="muted-copy">Długość paska mierzymy od trzpienia klamry do środkowego otworu.</p><?php endif; ?>
<label for="personalization">Personalizacja (opcjonalnie)<?= e($feeHint($product['extras']['personal']??0)) ?></label><input id="personalization" name="personalization" maxlength="24" value="<?= e(input('personalization')) ?>" placeholder="Inicjały lub krótki napis" />
<button class="order-link" name="action" value="preview">Sprawdź konfigurację</button>
<p id="preview-status" role="status" hidden>Opcje zmienione. Sprawdź konfigurację ponownie, aby zaktualizować cenę i treść wiadomości.</p>
<?php if($summary!==null): ?><section class="summary-panel"><h2>Podsumowanie</h2><dl><?php foreach($summary as $key=>$value): ?><dt><?= e($key) ?></dt><dd><?= e($value) ?></dd><?php endforeach; ?></dl><p>Ostateczna cena po uzgodnieniu.</p>
<noscript>Po zmianie opcji ponownie sprawdź konfigurację przed wysłaniem wiadomości.</noscript><a href="mailto:<?= e(workshopSettings()['email']) ?>?subject=<?= e(rawurlencode('Zapytanie: '.$product['name'])) ?>&amp;body=<?= e(rawurlencode($product['name']."\n".implode("\n",array_map(fn($k,$v)=>$k.': '.$v,array_keys($summary),$summary)))) ?>">Wyślij konfigurację przez e-mail</a></section><?php endif; ?>
<?php if(enabled()): ?><h2>Dane kontaktowe</h2><label for="name">Imię</label><input id="name" name="name" maxlength="80" autocomplete="given-name" value="<?= e(input('name')) ?>" /><label for="email">E-mail</label><input id="email" name="email" type="email" maxlength="254" autocomplete="email" value="<?= e(input('email')) ?>" />
<label for="phone">Telefon (opcjonalnie)</label>
<input id="phone" name="phone" type="tel" maxlength="35" autocomplete="tel" placeholder="+48 123 456 789" value="<?= e(input('phone')) ?>" />
<label for="notes">Uwagi</label><textarea id="notes" name="notes" maxlength="1000" rows="4"><?= e(input('notes')) ?></textarea><div hidden><label>Nie wypełniaj<input name="website" tabindex="-1" autocomplete="off" /></label></div><label class="check-line"><input type="checkbox" name="privacy" value="1" <?= input('privacy')==='1'?'checked':'' ?> /> Zapoznałem się z <a href="/prywatnosc/">informacją o prywatności</a>.</label><button class="order-link" name="action" value="send">Wyślij niezobowiązujące zapytanie</button><?php else: ?><p class="muted-copy">Formularz online jest wyłączony. Możesz wysłać podsumowanie przez e-mail.</p><?php endif; ?></form></div></main>

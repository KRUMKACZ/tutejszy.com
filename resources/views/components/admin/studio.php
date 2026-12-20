<?php
$library=mediaLibrary();
$token='<input type="hidden" name="csrf" value="'.e(csrf()).'">';
$picker=static function(string $key,string $current) use ($library): void { ?>
<label>Zdjęcie<select name="<?= $key ?>"><option value="">Domyślne</option>
<?php foreach($library as $url): ?><option value="<?= e($url) ?>" <?= $current===$url?'selected':'' ?>><?= e(basename($url)) ?></option><?php endforeach; ?>
</select></label><label>Lub wgraj zdjęcie<input type="file" name="<?= $key ?>_upload" accept="image/png,image/jpeg,image/webp"></label>
<?php }; ?>
<section id="homepage" class="admin-section"><h2>Strona główna</h2>
<form class="maintenance-setting admin-form form-grid" method="post" enctype="multipart/form-data">
<?= $token ?>
<?php foreach(['headline'=>['Hasło','Ręcznie wykonane. Z pasją. Na lata.'],'collection_title'=>['Tytuł kolekcji','Wybrana kolekcja'],'intro'=>['Opis kolekcji','']] as $k=>[$label,$default]): ?>
<label><?= $label ?><input name="<?= $k ?>" value="<?= e(siteSetting($k,$default)) ?>"></label>
<?php endforeach; ?>
<label>Film MP4 w katalogu publicznym<input name="movie" value="<?= e(siteSetting('movie','/assets/video/demo.mp4')) ?>"></label>
<?php $picker('cover',siteSetting('cover')); ?>
<label class="inline-check"><input type="checkbox" name="video" value="1" <?= siteSetting('video','1')==='1'?'checked':'' ?>>Pokaż film</label>
<button class="admin-button primary" name="action" value="homepage">Zapisz stronę główną</button>
<small class="full-field">Wybierz modele i ich kolejność w katalogu. Bez wyróżnionych modeli wyświetlimy zdjęcia poglądowe.</small>
</form></section>
<section class="admin-section" id="materials"><h2>Materiały</h2>
<?php foreach([0=>['label'=>'','active'=>true,'hex'=>'#99603a']]+materials() as $mid=>$mat): ?>
<details class="maintenance-setting"><summary><span class="leather-dot" style="background:<?= e($mat['hex']) ?>"></span> <?= $mid?e($mat['label'].' · '.$mat['thickness'].' · '.($mat['active']?'Dostępna':'Brak')):'+ Dodaj skórę' ?></summary>
<form method="post" enctype="multipart/form-data" class="admin-form form-grid">
<?= $token ?><input type="hidden" name="id" value="<?= $mid?:'' ?>">
<?php foreach(['label'=>'Nazwa koloru','type'=>'Rodzaj skóry','article'=>'Artykuł','thickness'=>'Grubość (np. 1,4 mm)','hex'=>'Kolor','note'=>'Notatka prywatna'] as $k=>$caption): ?>
<label><?= $caption ?><input type="<?= $k==='hex'?'color':'text' ?>" name="<?= $k ?>" <?= $k==='label'?'required':'' ?> value="<?= e($mat[$k]??'') ?>"></label>
<?php endforeach; $picker('texture',$mat['photo']??''); ?>
<label class="inline-check"><input type="checkbox" name="active" value="1" <?= $mat['active']?'checked':'' ?>>Dostępna</label>
<button class="admin-button primary" name="action" value="material">Zapisz materiał</button></form></details>
<?php endforeach; ?></section>
<section id="media" class="admin-section"><h2>Zdjęcia</h2>
<p class="admin-muted">Zdjęcia można wykorzystać ponownie w edytorze modelu. Historia zmian również chroni zdjęcia przed usunięciem.</p>
<?php $used=usedMedia(); if (!$library): ?><p>Brak wgranych zdjęć.</p><?php endif; ?>
<div class="media-grid"><?php foreach($library as $url): ?>
<div class="maintenance-setting"><img src="<?= e($url) ?>" loading="lazy" alt=""><small><?= e(basename($url)) ?></small>
<?php if(in_array($url,$used,true)): ?>W użyciu<?php else: ?>
<form method="post"><?= $token ?><input type="hidden" name="media" value="<?= e($url) ?>"><label><input type="checkbox" name="confirm" required value="1"> Nieużywane</label><button name="action" value="retire" class="admin-button danger">Do kosza</button></form>
<?php endif; ?></div><?php endforeach; ?></div></section>
<section id="costs" class="admin-section"><h2>Kalkulator kosztów</h2>
<div class="maintenance-setting admin-form form-grid" data-calculator>
<?php foreach(['Skóra (zł)','Okucia (zł)','Pozostałe koszty (zł)','Czas (h)','Stawka (zł/h)','Narzut (%)'] as $caption): ?>
<label><?= $caption ?><input type="number" min="0" step="0.01" value="0"></label>
<?php endforeach; ?>
<output class="full-field" aria-live="polite"></output><small class="full-field">Obliczenia robocze, bez zapisu i bez zmiany cen katalogowych.</small>
</div></section>

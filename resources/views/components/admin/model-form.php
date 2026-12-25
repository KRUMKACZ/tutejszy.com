<?php
$isNew=$model['slug']==='';
$modelTarget = $isNew ? 'new-model' : 'model-'.$model['slug'];
$failed = $error !== '' && $noticeTarget === $modelTarget;
$field=static fn(string $name,string $fallback): string=>$failed?input($name):$fallback;
$fingerprint=$isNew?'':modelFingerprint($model);
$stale=$failed && !$isNew && !hash_equals($fingerprint,input('model_version'));
$photoOptions=array_unique(array_merge(modelImages($model),archiveImages()));
$extraImages=array_values(array_diff(modelImages($model),[$model['image']]));
$storedColors=$model['leather_colors']??[];
$standardSelection=$failed?(is_array($_POST['leather_standard']??null)?$_POST['leather_standard']:[]):array_keys(array_intersect_key($storedColors,defaultLeatherColors()));
$customLines=[];
foreach(array_diff_key($storedColors,defaultLeatherColors()) as $color) $customLines[]=$color['label'].' | '.$color['hex'];
$customText=$failed?input('leather_custom'):implode("\n",$customLines);
if (!$failed && $noticeTarget === $modelTarget) require ROOT.'/resources/views/components/admin/notice.php';
?>
<form method="post" action="/admin/#<?= e($modelTarget) ?>" enctype="multipart/form-data" class="admin-form model-form">
    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>" />
    <input type="hidden" name="model_version" value="<?= e($failed?input('model_version'):$fingerprint) ?>">
    <?php if($failed): ?>
        <p data-model-error role="alert" class="notice notice-error"><?= e($error) ?>
        <?php if($stale): ?><a href="/admin/#<?= e($modelTarget) ?>" target="_blank" rel="noopener">Otwórz aktualną wersję ↗</a><?php endif; ?>
        <?php foreach($_FILES as $upload) if(($upload['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE) { echo ' Wybierz pliki ponownie.'; break; } ?>
        </p>
    <?php endif; ?>
    <input type="hidden" name="model_details" value="1" /><input type="hidden" name="new_model" value="<?= $isNew?'1':'0' ?>" />
    <div class="form-grid">
        <label>Nazwa modelu<input name="model_name" required maxlength="80" value="<?= e($field('model_name',$model['name'])) ?>" placeholder="np. Classic 01" /></label>
        <label>Identyfikator (slug)<input name="slug" required pattern="[a-z0-9][a-z0-9\-]{0,59}" maxlength="60" value="<?= e($field('slug',$model['slug'])) ?>" <?= !$isNew?'readonly':'' ?> placeholder="classic-001" /><small>Małe litery, cyfry i myślniki. Adres modelu.</small></label>
        <label>Kategoria<select name="category"><?php foreach(categories() as $key=>$label): ?><option value="<?= e($key) ?>" <?= $key===$field('category',$model['category'])?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
        <label>Cena (PLN)<input name="price" inputmode="decimal" value="<?= e($field('price',(string)($model['price']??''))) ?>" placeholder="Wycena indywidualna" /><small>Wypełnij dla ceny stałej lub minimalnej.</small></label>
        <label>Dostępność<select name="availability"><?php foreach(availabilityLabels() as $key=>$label): ?><option value="<?= e($key) ?>" <?= $key===$field('availability',$model['availability']??'made_to_order')?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
        <label>Widoczność<select name="visibility"><option value="visible" <?= $field('visibility',!empty($model['hidden'])?'hidden':'visible')==='visible'?'selected':'' ?>>Widoczny</option><option value="hidden" <?= $field('visibility',!empty($model['hidden'])?'hidden':'visible')==='hidden'?'selected':'' ?>>Ukryty</option></select></label>
        <label>Kolejność<input type="number" min="0" max="9999" name="sort_order" required value="<?= e($field('sort_order',(string)($model['sort_order']??100))) ?>" /><small>Mniejsza liczba = wyżej w katalogu.</small></label>
        <label>Rodzaj skóry (opcjonalnie)<input name="leather_type" maxlength="80" value="<?= e($field('leather_type',$model['leather_type']??'')) ?>" placeholder="np. gładka skóra bydlęca" /></label>
        <label>Artykuł skóry (opcjonalnie)<input name="leather_article" maxlength="60" value="<?= e($field('leather_article',$model['leather_article']??'')) ?>" placeholder="Oznaczenie producenta, jeśli znane" /></label>
        <label class="inline-check"><input type="checkbox" name="new_arrival" value="1" <?= $field('new_arrival',!empty($model['new_arrival'])?'1':'')==='1'?'checked':'' ?> /> Oznacz jako nowość</label>
        <label class="inline-check"><input type="checkbox" name="demo" value="1" <?= $field('demo',!empty($model['demo']) || $isNew?'1':'')==='1'?'checked':'' ?> /> Model demonstracyjny</label>
        <div class="form-grid full-field belt-fields" data-belt-fields>
            <label>Grubość skóry (mm)<input name="belt_thickness" inputmode="decimal" value="<?= e($field('belt_thickness',(string)($model['belt_thickness']??''))) ?>" placeholder="np. 3,5" /></label>
            <label>Dostępne długości paska (cm)<input name="belt_lengths" value="<?= e($field('belt_lengths',implode(', ',$model['belt_lengths']??[]))) ?>" placeholder="80, 90, 100" /><small>Podaj długości do środkowego otworu, od trzpienia klamry. Puste = standardowe opcje i długość do uzgodnienia.</small></label>
        </div>
        <label class="full-field">Opis<textarea name="description" rows="4" required maxlength="1000" placeholder="Materiały, wykonanie, charakter modelu"><?= e($field('description',$model['description'])) ?></textarea></label>
    </div>
    <fieldset class="leather-editor">
        <legend>Dostępne kolory skóry</legend>
        <input type="hidden" name="leather_palette" value="1" />
        <p class="admin-muted">Zaznacz tylko skóry odpowiednie dla tego modelu. Jeśli nie wybierzesz żadnego koloru i nie dodasz własnych, model korzysta z całej standardowej palety.</p>
        <div class="leather-choices"><?php foreach(defaultLeatherColors() as $key=>$color): ?><label class="leather-choice"><input type="checkbox" name="leather_standard[]" value="<?= e($key) ?>" <?= in_array($key,$standardSelection,true)?'checked':'' ?> /><span class="leather-dot" style="background-color:<?= e($color['hex']) ?>" aria-hidden="true"></span><?= e($color['label']) ?></label><?php endforeach; ?></div>
        <label>Własne kolory (opcjonalnie)<textarea name="leather_custom" rows="3" maxlength="3000" placeholder="Bordowy | #702C3C"><?= e($customText) ?></textarea><small>Jeden kolor na wiersz: nazwa | #RRGGBB. Wybór własnych kolorów bez standardowych ogranicza paletę tylko do własnych. Maks. 20 kolorów.</small></label>
    </fieldset>
    <?php require ROOT.'/resources/views/components/admin/options.php'; ?>
    <div class="photo-editor">
        <img class="photo-preview" src="<?= e($failed && in_array(input('image'),$photoOptions,true)?input('image'):$model['image']) ?>" alt="Podgląd zdjęcia modelu" width="120" height="150" data-photo-preview />
        <div class="photo-fields">
            <label>Zdjęcie główne<select name="image" data-photo-select><?php foreach($photoOptions as $img): ?><option value="<?= e($img) ?>" <?= $img===$field('image',$model['image'])?'selected':'' ?>><?= e(basename($img)) ?></option><?php endforeach; ?></select></label>
            <label>Lub wgraj własne zdjęcie<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-photo-input /><small>JPEG, PNG lub WebP · do 5 MB i 10 MP. Po błędzie wybierz plik ponownie.</small></label>
        </div>
    </div>
    <details class="gallery-editor" <?= $extraImages?'open':'' ?>><summary>Zdjęcia dodatkowe (maks. 7)</summary>
        <input type="hidden" name="gallery_editor" value="1" />
        <p class="admin-muted">Kolejność pól określa kolejność zdjęć. Wybierz z galerii lub wgraj nowe. Puste pole usuwa zdjęcie z modelu.</p>
        <?php for($i=1;$i<=7;$i++): $selected=$field('gallery_'.$i,$extraImages[$i-1]??''); ?>
        <div class="gallery-row"><label>Zdjęcie <?= $i+1 ?><select name="gallery_<?= $i ?>"><option value="">Brak</option><?php foreach($photoOptions as $img): ?><option value="<?= e($img) ?>" <?= $selected===$img?'selected':'' ?>><?= e(basename($img)) ?></option><?php endforeach; ?></select></label>
        <label>Wgraj zdjęcie <?= $i+1 ?><input type="file" name="gallery_photo_<?= $i ?>" accept="image/jpeg,image/png,image/webp" /></label></div>
        <?php endfor; ?>
    </details>
    <label>Opis zdjęcia głównego (ALT)<input name="imageAlt" maxlength="180" value="<?= e($field('imageAlt',$model['imageAlt']??'')) ?>" placeholder="Domyślnie nazwa modelu"></label>
    <details class="studio-seo"><summary>Widoczność w wyszukiwarkach</summary>
    <label>Tytuł strony<input name="seoTitle" maxlength="90" value="<?= e($field('seoTitle',$model['seoTitle']??'')) ?>"></label>
    <label>Opis w wyszukiwarce<textarea name="seoDescription" maxlength="220"><?= e($field('seoDescription',$model['seoDescription']??'')) ?></textarea></label>
    <label>Zdjęcie do udostępniania<select name="seoImage"><option value="">Zdjęcie główne</option><?php foreach($photoOptions as $img): ?><option value="<?= e($img) ?>" <?= $field('seoImage',$model['seoImage']??'')===$img?'selected':'' ?>><?= e(basename($img)) ?></option><?php endforeach; ?></select></label>
    <label class="inline-check"><input name="noindex" value="1" type="checkbox" <?= $field('noindex',!empty($model['noindex'])?'1':'')==='1'?'checked':'' ?>> Wyłącz indeksowanie</label>
    <output></output></details>
    <div class="form-actions"><span role="status" data-model-status></span><button <?= $stale?'disabled':'' ?> class="admin-button primary" name="action" value="save-model" aria-keyshortcuts="Control+s Meta+s">Zapisz model</button></div>
</form>
<?php if (!$isNew && ($versions=studioHistory($model['slug']))): ?>
<details class="gallery-editor"><summary>Historia zmian (<?= count($versions) ?>)</summary>
<?php foreach($versions as $version): $old=json_decode($version['payload'],true); ?>
<details class="version"><summary><?= e($version['stamp']) ?> · <?= e($old['name']) ?> · <?= e(modelPrice($old)) ?> · <?= empty($old['hidden'])?'Widoczny':'Ukryty' ?></summary>
<pre><?= e(json_encode($old,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)) ?></pre>
<form method="post" action="/admin/#catalog"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="slug" value="<?= e($model['slug']) ?>"><input type="hidden" name="revision" value="<?= e($version['id']) ?>"><button class="admin-button secondary" name="action" value="revision">Przywróć wraz z widocznością</button></form>
</details>
<?php endforeach; ?></details>
<?php endif; ?>

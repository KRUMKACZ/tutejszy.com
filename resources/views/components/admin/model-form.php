<?php
$isNew=$model['slug']==='';
$failed=$error!=='' && input('action')==='save-model' && ($isNew ? !in_array(input('slug'),array_column($models,'slug'),true) : input('slug')===$model['slug']);
$field=static fn(string $name,string $fallback): string=>$failed?input($name):$fallback;
$photoOptions=array_unique(array_merge([$model['image']],archiveImages()));
$storedColors=$model['leather_colors']??[];
$standardSelection=$failed?(is_array($_POST['leather_standard']??null)?$_POST['leather_standard']:[]):array_keys(array_intersect_key($storedColors,defaultLeatherColors()));
$customLines=[];
foreach(array_diff_key($storedColors,defaultLeatherColors()) as $color) $customLines[]=$color['label'].' | '.$color['hex'];
$customText=$failed?input('leather_custom'):implode("\n",$customLines);
?>
<form method="post" action="/admin/" enctype="multipart/form-data" class="admin-form model-form">
    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>" />
    <div class="form-grid">
        <label>Nazwa modelu<input name="model_name" required maxlength="80" value="<?= e($field('model_name',$model['name'])) ?>" placeholder="np. Classic 01" /></label>
        <label>Identyfikator (slug)<input name="slug" required pattern="[a-z0-9][a-z0-9\-]{0,59}" maxlength="60" value="<?= e($field('slug',$model['slug'])) ?>" <?= !$isNew?'readonly':'' ?> placeholder="classic-001" /><small>Małe litery, cyfry i myślniki. Adres modelu.</small></label>
        <label>Kategoria<select name="category"><?php foreach(categories() as $key=>$label): ?><option value="<?= e($key) ?>" <?= $key===$field('category',$model['category'])?'selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
        <label>Cena orientacyjna od (PLN)<input name="price" inputmode="decimal" value="<?= e($field('price',(string)($model['price']??''))) ?>" placeholder="Wycena indywidualna" /><small>Opcjonalna. Puste pole = wycena indywidualna.</small></label>
        <label class="full-field">Opis<textarea name="description" rows="4" required maxlength="1000" placeholder="Materiały, wykonanie, charakter modelu"><?= e($field('description',$model['description'])) ?></textarea></label>
    </div>
    <fieldset class="leather-editor">
        <legend>Dostępne kolory skóry</legend>
        <input type="hidden" name="leather_palette" value="1" />
        <p class="admin-muted">Zaznacz tylko skóry odpowiednie dla tego modelu. Jeśli nie wybierzesz żadnego koloru i nie dodasz własnych, model korzysta z całej standardowej palety.</p>
        <div class="leather-choices"><?php foreach(defaultLeatherColors() as $key=>$color): ?><label class="leather-choice"><input type="checkbox" name="leather_standard[]" value="<?= e($key) ?>" <?= in_array($key,$standardSelection,true)?'checked':'' ?> /><span class="leather-dot" style="background-color:<?= e($color['hex']) ?>" aria-hidden="true"></span><?= e($color['label']) ?></label><?php endforeach; ?></div>
        <label>Własne kolory (opcjonalnie)<textarea name="leather_custom" rows="3" maxlength="3000" placeholder="Bordowy | #702C3C"><?= e($customText) ?></textarea><small>Jeden kolor na wiersz: nazwa | #RRGGBB. Wybór własnych kolorów bez standardowych ogranicza paletę tylko do własnych. Maks. 20 kolorów.</small></label>
    </fieldset>
    <div class="photo-editor">
        <img class="photo-preview" src="<?= e($model['image']) ?>" alt="Podgląd zdjęcia modelu" width="120" height="150" data-photo-preview />
        <div class="photo-fields">
            <label>Zdjęcie z galerii<select name="image" data-photo-select><?php foreach($photoOptions as $img): ?><option value="<?= e($img) ?>" <?= $img===$field('image',$model['image'])?'selected':'' ?>><?= e(basename($img)) ?></option><?php endforeach; ?></select></label>
            <label>Lub wgraj własne zdjęcie<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-photo-input /><small>JPEG, PNG lub WebP · do 5 MB i 10 MP. Po błędzie wybierz plik ponownie.</small></label>
        </div>
    </div>
    <div class="form-actions"><button class="admin-button primary" name="action" value="save-model">Zapisz model</button></div>
</form>

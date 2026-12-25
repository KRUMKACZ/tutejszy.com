<fieldset class="leather-editor">
<legend>Prezentacja i cena</legend>
<input type="hidden" name="studio" value="1">
<div class="form-grid">
<label>Wycena<select name="pricing">
<?php foreach(['quote'=>'Indywidualna','fixed'=>'Cena stała','from'=>'Cena od'] as $value=>$caption): ?>
<option value="<?= $value ?>" <?= $field('pricing',$model['pricing']??(isset($model['price'])?'from':'quote'))===$value?'selected':'' ?>><?= $caption ?></option>
<?php endforeach; ?></select></label>
<label>Czas realizacji<input name="model_lead_time" maxlength="80" placeholder="np. 3–5 dni roboczych lub do 2 miesięcy" value="<?= e($field('model_lead_time',$model['lead_time']??'')) ?>"><small>Puste pole oznacza termin pracowni (<?= e(workshopSettings()['lead_time']) ?>).</small></label>
<label>Pozycja na stronie głównej<input type="number" name="rank" min="0" max="9999" required value="<?= e($field('rank',(string)($model['rank']??100))) ?>"></label>
<label class="inline-check full-field"><input type="checkbox" name="featured" value="1" <?= ($failed?input('featured')==='1':!empty($model['featured']))?'checked':'' ?>>Pokaż na stronie głównej</label>
</div>
<?php foreach(FEATURES as $group=>$specs): ?>
<div data-spec="<?= $group ?>"><h3><?= e(categories()[$group]) ?></h3><div class="form-grid">
<?php foreach ($specs as $key => $caption):
    $name = 'spec_'.$group.'_'.$key;
    $value = $model['category'] === $group ? ($model['features'][$key] ?? '') : '';
?>
    <label><?= e($caption) ?><input name="<?= e($name) ?>" value="<?= e($field($name, $value)) ?>"></label>
<?php endforeach; ?></div></div>
<?php endforeach; ?>
<h3>Skóry z pracowni</h3>
<p class="admin-muted">Wybrane materiały zastępują paletę powyżej. Jeśli zabraknie wszystkich wybranych skór, konfigurator zostanie wyłączony dla tego modelu.</p>
<div class="leather-choices">
<?php $picked=$failed?(array)($_POST['materials']??[]):($model['materials']??[]); foreach(materials() as $mid=>$mat): ?>
<label class="leather-choice"><input type="checkbox" name="materials[]" value="<?= $mid ?>" <?= in_array($mid,$picked)?'checked':'' ?>><span class="leather-dot" style="background:<?= e($mat['hex']) ?>"></span><?= e(implode(' · ',array_filter([$mat['label'],$mat['thickness'],$mat['article']]))) ?><?= !$mat['active']?' (brak)':'' ?></label>
<?php endforeach; ?></div><a href="#materials">Zarządzaj materiałami</a>
<?php
$feeValue=static function(string $key,mixed $fallback) use ($failed): string {
    $values=$_POST['extras']??[];
    return $failed && is_array($values) && is_string($values[$key]??null) ? $values[$key] : (string)$fallback;
};
?>
<details class="gallery-editor"><summary>Dopłaty (PLN)</summary>
<p>Po zmianie palety zapisz model, aby odświeżyć listę kolorów.</p>
<div class="form-grid">
<label>Personalizacja<input name="extras[personal]" inputmode="decimal" value="<?= e($feeValue('personal',$model['extras']['personal']??'')) ?>"></label>
<?php foreach(['hardware','leather'] as $group): foreach(options($model)[$group]['values'] as $id=>$option): ?>
<label><?= e($option) ?><input name="extras[<?= e($group.':'.$id) ?>]" inputmode="decimal" value="<?= e($feeValue($group.':'.$id,$model['extras'][$group][$id]??'')) ?>"></label>
<?php endforeach; endforeach; ?>
</div></details>
</fieldset>

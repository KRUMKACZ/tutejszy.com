<?php $specifications=modelSpecifications($product); ?>
<?php if($specifications): ?><dl class="model-specifications"><?php foreach($specifications as $label=>$value): ?><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd><?php endforeach; ?></dl><?php endif; ?>

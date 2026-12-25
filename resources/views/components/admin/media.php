<form class="studio-tools" enctype="multipart/form-data" method="post" action="/admin/#media">
<input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
<label>Do 12 zdjęć · JPG, PNG, WebP · do 5 MB i 10 MP każde
<input type="file" name="photos[]" multiple required accept="image/jpeg,image/png,image/webp"></label>
<button name="action" value="media-upload" class="admin-button primary">Dodaj zdjęcia</button>
</form>
<?php if (!$library): ?>
    <div class="empty-state">Brak wgranych zdjęć.</div>
<?php else: ?>
    <?php $photos=studioMediaDetails($library,$models,$entries); ?>
    <div class="studio-tools">
    <input type="search" id="photo-search" aria-label="Szukaj zdjęcia" placeholder="Plik, model lub wpis">
    <select id="photo-filter" aria-label="Wykorzystanie zdjęcia"><option value="">Wszystkie</option><option value="used">W użyciu</option><option value="free">Nieużywane</option><option value="copy">Duplikaty</option></select>
    <output id="photo-count"></output>
    </div>
    <div class="media-grid">
        <?php foreach ($photos as $url=>$meta): ?>
            <div class="maintenance-setting" data-photo="<?= $meta['uses']?'used':'free' ?><?= isset($meta['copies'])?' copy':'' ?>">
                <a target="_blank" rel="noopener" href="<?= e($url) ?>"><img src="<?= e($url) ?>" loading="lazy" alt="Otwórz pełne zdjęcie" /></a>
                <strong><?= e($meta['dimensions']) ?> · <?= $meta['size'] ?> KB</strong>
                <?php if(isset($meta['copies'])): ?><small>Identyczne pliki · <?= $meta['copies'] ?></small><?php endif; ?>
                <small><?= e(basename($url)) ?></small>
                <details><summary>Zastąp zdjęcie</summary>
                    <form method="post" action="/admin/#media" enctype="multipart/form-data" class="admin-form">
                    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                    <input type="hidden" name="media" value="<?= e($url) ?>">
                    <input type="file" aria-label="Nowe zdjęcie" name="photos[]" required accept="image/jpeg,image/png,image/webp">
                    <label class="inline-check"><input type="checkbox" required name="confirm" value="1">Zastąp wszędzie, również w historii</label>
                    <button class="admin-button secondary" name="action" value="media-replace">Zastąp</button></form>
                </details>
                <?php if ($meta['uses']): ?>
                    <details><summary>W użyciu · <?= count($meta['uses']) ?></summary>
                    <?php foreach(array_keys($meta['uses']) as $use): ?><small><?= e($use) ?></small><?php endforeach; ?></details>
                <?php else: ?>
                    <form method="post" action="/admin/#media" class="admin-form">
                        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>" />
                        <input type="hidden" name="media" value="<?= e($url) ?>" />
                        <label class="inline-check"><input type="checkbox" name="confirm" required value="1" />Potwierdzam przeniesienie do kosza</label>
                        <button name="action" value="retire" class="admin-button danger">Do kosza</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if (!$library): ?>
    <div class="empty-state">Brak wgranych zdjęć.</div>
<?php else: ?>
    <?php $used = usedMedia(); ?>
    <div class="media-grid">
        <?php foreach ($library as $url): ?>
            <div class="maintenance-setting">
                <img src="<?= e($url) ?>" loading="lazy" alt="" />
                <small><?= e(basename($url)) ?></small>
                <?php if (in_array($url, $used, true)): ?>
                    <span class="status-badge status-ready">W użyciu</span>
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

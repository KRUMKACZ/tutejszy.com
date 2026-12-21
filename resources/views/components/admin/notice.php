<?php if ($error !== ''): ?>
    <div class="notice notice-error" role="alert"><?= e($error) ?></div>
<?php else: ?>
    <div class="notice notice-success" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>

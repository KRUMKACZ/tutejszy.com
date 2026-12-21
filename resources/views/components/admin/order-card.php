<?php
$orderTarget = 'order-'.$order['id'];
$statusLabel=statuses()[$order['status']]??$order['status'];
$configuration=json_decode($order['configuration'],true);
?>
<details id="<?= e($orderTarget) ?>" <?= $noticeTarget === $orderTarget ? 'open' : '' ?> class="order-card" data-filter-item data-category="<?= e($order['status']) ?>" data-search-text="<?= e($order['id'].' '.$order['product'].' '.$order['name'].' '.$order['email']) ?>">
    <summary class="order-summary">
        <span class="order-identity"><strong><?= e($order['name']) ?></strong><small><?= e($order['product']) ?> · #<?= e($order['id']) ?></small></span>
        <span class="order-date"><?= e(substr($order['created_at'],0,10)) ?></span>
        <span class="status-badge status-<?= e($order['status']) ?>"><?= e($statusLabel) ?></span>
        <span class="edit-label">Szczegóły <span class="chevron" aria-hidden="true">⌄</span></span>
    </summary>
    <?php if ($order['due']!==''): ?><p class="due">Termin realizacji · <?= e($order['due']) ?></p><?php endif; ?>
    <div class="order-body">
        <?php if ($noticeTarget === $orderTarget) require ROOT.'/resources/views/components/admin/notice.php'; ?>
        <div class="order-info"><div><h3>Kontakt</h3><p><?= e($order['name']) ?><br /><a href="mailto:<?= e(rawurlencode($order['email'])) ?>"><?= e($order['email']) ?></a></p><p class="admin-muted">Otrzymano: <?= e($order['created_at']) ?></p></div><div><h3>Konfiguracja</h3><dl class="config-details"><?php if (is_array($configuration)): foreach($configuration as $key=>$value): if(is_scalar($value)): ?><dt><?= e((string)$key) ?></dt><dd><?= e((string)$value) ?></dd><?php endif; endforeach; endif; ?></dl></div></div>
        <?php if ($order['notes']!==''): ?><h3>Uwagi klienta</h3><p class="order-notes"><?= e($order['notes']) ?></p><?php endif; ?>
        <form method="post" action="/admin/" class="order-status-form admin-form"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>" /><input type="hidden" name="id" value="<?= e($order['id']) ?>" /><label for="status-<?= e($order['id']) ?>">Zmień status</label><div class="status-controls"><select id="status-<?= e($order['id']) ?>" name="status"><?php foreach(statuses() as $key=>$label): ?><option value="<?= e($key) ?>"<?= $key===$order['status']?' selected':'' ?>><?= e($label) ?></option><?php endforeach; ?></select><button class="admin-button primary" name="action" value="status">Zapisz</button></div></form>
        <form method="post" action="/admin/#<?= e($orderTarget) ?>" class="admin-form filter-bar">
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="id" value="<?= e($order['id']) ?>">
            <label>Termin realizacji<input type="date" name="due" value="<?= e($order['due']) ?>"></label>
            <button class="admin-button secondary" name="action" value="deadline">Zapisz termin</button>
        </form>
        <form method="post" action="/admin/#<?= e($orderTarget) ?>" class="admin-form internal-note"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>" /><input type="hidden" name="id" value="<?= e($order['id']) ?>" /><label>Notatka wewnętrzna (tylko dla administratora)<textarea name="internal_note" rows="3" maxlength="2000"><?= e($error !== '' && $noticeTarget === $orderTarget && input('action') === 'order-note' ? input('internal_note') : ($order['internal_note'] ?? '')) ?></textarea></label><button class="admin-button secondary" name="action" value="order-note">Zapisz notatkę</button></form>
        <details class="danger-details"><summary>Usuwanie danych</summary><p>Usunięcie zapytania jest nieodwracalne.</p><form method="post" action="/admin/"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>" /><input type="hidden" name="id" value="<?= e($order['id']) ?>" /><button class="admin-button danger" name="action" value="delete">Usuń zapytanie bezpowrotnie</button></form></details>
    </div>
</details>

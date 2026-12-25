<?php
$orderTarget = 'order-'.$order['id'];
$statusLabel = statuses()[$order['status']] ?? $order['status'];
$original = json_decode($order['configuration'], true);
$configuration = orderConfiguration($order);
$canNotify = orderNotificationAvailable($order);
$notified = orderNotificationSent($order);
$failedAction = $error !== '' && $noticeTarget === $orderTarget ? input('action') : '';
$phoneLink = preg_replace('/[^+0-9]/', '', $order['phone']);
$received = (new DateTimeImmutable($order['created_at']))->setTimezone(new DateTimeZone('Europe/Warsaw'));
$searchText = implode(' ', ['#'.$order['number'], '#'.$order['id'], $order['product'], $order['name'], $order['email'], $order['phone'], $phoneLink]);
$internalNote = $error !== '' && $noticeTarget === $orderTarget && input('action') === 'order-note'
    ? input('internal_note') : $order['internal_note'];
?>
<details id="<?= e($orderTarget) ?>" <?= $noticeTarget === $orderTarget || ($openOrder??'')===$order['id'] ? 'open' : '' ?>
         class="order-card inquiry" data-filter-item data-category="<?= e($order['status']) ?>" data-search-text="<?= e($searchText) ?>">
    <summary class="inquiry-summary">
        <span class="inquiry-ids">
            <span><small>Model</small><strong><?= e($order['product']) ?></strong></span>
            <span><small>Nr zapytania</small><strong>#<?= e($order['number']) ?></strong></span>
        </span>
        <?php if ($canNotify): ?>
            <span class="inquiry-mail-state <?= $notified ? 'sent' : 'pending' ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <rect x="2" y="5" width="20" height="14" rx="2" /><path d="m3 6 9 7 9-7" />
                </svg>
                <?= $notified ? 'Wysłano' : 'Do wysłania' ?>
            </span>
        <?php endif; ?>
        <span class="inquiry-meta">
            <time datetime="<?= $received->format('Y-m-d') ?>"><?= $received->format('d.m.Y') ?></time>
            <span class="status-badge status-<?= e($order['status']) ?>"><?= e($statusLabel) ?></span>
            <span class="inquiry-toggle">Szczegóły
                <svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true">
                    <path d="m3 6 5 5 5-5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </span>
        </span>
    </summary>
    <div class="inquiry-body">
        <?php if ($noticeTarget === $orderTarget) require ROOT.'/resources/views/components/admin/notice.php'; ?>
        <div class="order-info">
            <div class="inquiry-contact">
                <h3>Kontakt</h3>
                <p><strong><?= e($order['name']) ?></strong></p>
                <a href="mailto:<?= e(rawurlencode($order['email'])) ?>"><?= e($order['email']) ?></a>
                <div class="inquiry-phone">
                    <?php if ($order['phone'] !== ''): ?>
                        <a href="tel:<?= e($phoneLink) ?>"><?= e($order['phone']) ?></a>
                    <?php endif; ?>
                    <details <?= $failedAction === 'order-phone' ? 'open' : '' ?>>
                        <summary><?= $order['phone'] === '' ? 'Dodaj numer telefonu' : 'Edytuj telefon' ?></summary>
                        <form method="post" action="<?= e($orderUrl??'/admin/') ?>#<?= e($orderTarget) ?>" class="admin-form">
                            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>" />
                            <input type="hidden" name="id" value="<?= e($order['id']) ?>" />
                            <label>Telefon klienta
                                <input name="phone" type="tel" autocomplete="off" maxlength="35" placeholder="+48 123 456 789"
                                       value="<?= e($failedAction === 'order-phone' ? input('phone') : $order['phone']) ?>" />
                            </label>
                            <button class="admin-button secondary" name="action" value="order-phone">Zapisz telefon</button>
                        </form>
                    </details>
                </div>
                <p class="inquiry-received">Otrzymano <time datetime="<?= $received->format(DATE_ATOM) ?>"><?= $received->format('d.m.Y, H:i') ?></time></p>
                <?php if ($order['due'] !== ''): ?>
                    <p class="inquiry-due">Termin realizacji <time datetime="<?= e($order['due']) ?>"><?= (new DateTimeImmutable($order['due']))->format('d.m.Y') ?></time></p>
                <?php endif; ?>
                <?php if ($order['notes'] !== ''): ?>
                    <div class="customer-message">
                        <h3>Uwagi klienta</h3>
                        <p><?= e($order['notes']) ?></p>
                    </div>
                <?php endif; ?>
            </div>
            <div>
                <h3>Konfiguracja</h3>
                <dl class="config-details">
                    <?php foreach ($configuration as $key => $value): ?>
                        <div>
                            <dt><?= e((string)$key) ?></dt>
                            <dd>
                                <?php if ((string)$original[$key] !== (string)$value): ?>
                                    <del><?= e((string)$original[$key]) ?></del>
                                <?php endif; ?>
                                <?= e((string)$value) ?>
                            </dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
                <?php if ($order['review_comment'] !== ''): ?>
                    <div class="review-comment">
                        <h3>Komentarz do uzgodnień</h3>
                        <p><?= e($order['review_comment']) ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="inquiry-actions">
        <form method="post" action="<?= e($orderUrl??'/admin/') ?>#<?= e($orderTarget) ?>" class="admin-form inquiry-control" data-order-status>
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>" />
            <input type="hidden" name="id" value="<?= e($order['id']) ?>" />
            <input type="hidden" name="revision" value="<?= e($order['revision']) ?>" />
            <label>Zmień status
                <select name="status" data-saved-status="<?= e($order['status']) ?>">
                    <?php foreach (statuses() as $key => $label): ?>
                        <option value="<?= e($key) ?>"<?= $key === $order['status'] ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="admin-button primary" name="action" value="status">Zapisz</button>
        </form>
        <form method="post" action="<?= e($orderUrl??'/admin/') ?>#<?= e($orderTarget) ?>" class="admin-form inquiry-control">
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>" />
            <input type="hidden" name="id" value="<?= e($order['id']) ?>" />
            <div class="date-field"><label for="due-<?= e($order['id']) ?>">Termin wewnętrzny</label>
                <input id="due-<?= e($order['id']) ?>" type="date" name="due" value="<?= e($order['due']) ?>" />
            </div>
            <button class="admin-button secondary" name="action" value="deadline">Zapisz termin</button>
        </form>
        <?php require ROOT.'/resources/views/components/admin/order-followup.php'; ?>
        <form method="post" action="<?= e($orderUrl??'/admin/') ?>#<?= e($orderTarget) ?>" class="admin-form internal-note">
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>" />
            <input type="hidden" name="id" value="<?= e($order['id']) ?>" />
            <label>Notatka wewnętrzna (tylko dla administratora)
                <textarea name="internal_note" rows="3" maxlength="2000"><?= e($internalNote) ?></textarea>
            </label>
            <button class="admin-button secondary" name="action" value="order-note">Zapisz notatkę</button>
        </form>
        <details class="danger-details" <?= $failedAction==='delete'?'open':'' ?>>
            <summary>Usuwanie danych</summary>
            <p>Usunięcie zapytania jest nieodwracalne.</p>
            <form method="post" action="<?= e($orderUrl??'/admin/') ?>" class="admin-form delete-inquiry">
                <input type="hidden" name="csrf" value="<?= e(csrf()) ?>" />
                <input type="hidden" name="id" value="<?= e($order['id']) ?>" />
                <label>Wpisz numer <?= e($order['number']) ?>, aby potwierdzić usunięcie
                    <input type="text" name="confirm_number" autocomplete="off" required maxlength="40" spellcheck="false">
                </label>
                <button class="admin-button danger" name="action" value="delete">Usuń zapytanie bezpowrotnie</button>
            </form>
        </details>
    </div>
</details>

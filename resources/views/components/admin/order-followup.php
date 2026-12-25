<?php if ($order['status'] === 'review'): ?>
    <?php $reviewFailed = $failedAction === 'order-review' && input('revision') === (string)$order['revision']; ?>
    <details class="review-editor" <?= $reviewFailed ? 'open' : '' ?>>
        <summary>Edytuj parametry i komentarz dla klienta</summary>
        <form method="post" action="<?= e($orderUrl??'/admin/') ?>#<?= e($orderTarget) ?>" class="admin-form form-grid" data-order-review <?= $reviewFailed ? 'data-unsaved' : '' ?>>
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>" />
            <input type="hidden" name="id" value="<?= e($order['id']) ?>" />
            <input type="hidden" name="revision" value="<?= e($order['revision']) ?>" />
            <p class="admin-muted full-field">Zmiany dotyczą tylko tego zapytania. Po zmianie materiału sprawdź też cenę i czas realizacji. Kwoty nie przeliczają się automatycznie.</p>
            <?php foreach (array_keys($configuration) as $index => $key):
                $entered = $reviewFailed ? ($_POST['parameters'][$index] ?? null) : null;
                $value = is_string($entered) ? $entered : (string)$configuration[$key];
            ?>
                <label><?= e((string)$key) ?>
                    <input name="parameters[]" value="<?= e($value) ?>" maxlength="250" required />
                </label>
            <?php endforeach; ?>
            <label class="full-field">Komentarz dla klienta
                <textarea name="review_comment" rows="3" maxlength="1000" placeholder="Wyjaśnij, co się zmieniło i dlaczego."><?= e($reviewFailed ? input('review_comment') : $order['review_comment']) ?></textarea>
                <small>Komentarz trafi do wiadomości tylko na etapie uzgodnień.</small>
            </label>
            <div class="full-field">
                <button class="admin-button primary" name="action" value="order-review">Zapisz uzgodnienia</button>
            </div>
        </form>
    </details>
<?php endif; ?>
<?php if ($canNotify): ?>
    <div class="customer-notification <?= $notified ? 'sent' : 'pending' ?>">
        <div class="notification-info">
            <strong><?= $notified ? 'Wysłano powiadomienie' : 'Powiadomienie do wysłania' ?> · <?= e($statusLabel) ?></strong>
            <span><?= e($order['email']) ?></span>
            <?php if ($order['sent_at'] !== null):
                $sentAt = (new DateTimeImmutable($order['sent_at']))->setTimezone(new DateTimeZone('Europe/Warsaw'));
            ?>
                <small><?= $notified ? 'Przekazano do wysyłki' : 'Ostatnio wysłano · '.e(statuses()[$order['sent_status']]) ?>
                    <time datetime="<?= $sentAt->format(DATE_ATOM) ?>"><?= $sentAt->format('d.m.Y, H:i') ?></time>
                </small>
            <?php endif; ?>
        </div>
        <?php if (!$notified): ?>
            <?php $preview = orderEmail($order); ?>
            <details class="notification-preview" <?= $failedAction === 'order-notify' ? 'open' : '' ?>>
                <summary class="admin-button primary">Powiadom klienta</summary>
                <form method="post" action="<?= e($orderUrl??'/admin/') ?>#<?= e($orderTarget) ?>" class="admin-form" data-order-notify>
                    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>" />
                    <input type="hidden" name="id" value="<?= e($order['id']) ?>" />
                    <input type="hidden" name="revision" value="<?= e($order['revision']) ?>" />
                    <div class="email-preview">
                        <strong><?= e($preview['subject']) ?></strong>
                        <p><?= e($preview['body']) ?><span data-preview-message></span><?= e("\n\n".$preview['signature']) ?></p>
                    </div>
                    <label>Dodatkowa wiadomość dla klienta (opcjonalnie)
                        <textarea name="customer_message" rows="2" maxlength="1000" placeholder="Tekst pojawi się przed podpisem."><?= e($failedAction === 'order-notify' && input('revision') === (string)$order['revision'] ? input('customer_message') : '') ?></textarea>
                    </label>
                    <p class="admin-muted">Wysyłasz zapisane dane na adres <?= e($order['email']) ?>. Termin wewnętrzny i prywatna notatka pozostają w panelu.</p>
                    <p data-save-reminder class="notice notice-error" role="status" hidden>Zapisz zmiany przed wysłaniem wiadomości.</p>
                    <button class="admin-button primary" name="action" value="order-notify">Wyślij e-mail</button>
                </form>
            </details>
        <?php endif; ?>
    </div>
<?php endif; ?>

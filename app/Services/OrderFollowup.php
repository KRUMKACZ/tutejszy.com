<?php
declare(strict_types=1);

// Admin writes are serialized by studioLock() in the controller. Reload the order
// under that lock so an old tab cannot mail or overwrite a newer proposal.
function followupOrder(string $id, ?string $revision = null): array {
    $order = adminOrders($id)[0] ?? null;
    if (!$order) throw new InvalidArgumentException('Nie znaleziono zapytania.');
    if ($revision !== null && $revision !== (string)$order['revision']) {
        throw new InvalidArgumentException('Zapytanie zmieniło się od otwarcia karty. Sprawdź aktualne dane przed ponownym zapisem lub wysłaniem.');
    }
    return $order;
}

function changeOrderStatus(array $order, string $status): void {
    if (!isset(statuses()[$status])) throw new InvalidArgumentException('Nieprawidłowy status zapytania.');
    if ($order['status'] === $status) return;
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $order['id']]);
        $pdo->prepare('INSERT INTO order_followup (order_id, revision) VALUES (?, 1)
            ON CONFLICT(order_id) DO UPDATE SET revision = revision + 1')->execute([$order['id']]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function orderConfiguration(array $order): array {
    $original = json_decode($order['configuration'], true, 512, JSON_THROW_ON_ERROR);
    $adjustments = json_decode($order['adjustments'], true, 512, JSON_THROW_ON_ERROR);
    return array_replace(array_filter($original, 'is_scalar'), $adjustments);
}

function customerText(string $key): string {
    $value = input($key);
    if (!is_string($_POST[$key] ?? '') || strlen($value) > 4000 ||
        !preg_match('//u', $value) || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value)) {
        throw new InvalidArgumentException('Sprawdź treść wiadomości dla klienta.');
    }
    return str_replace(["\r\n", "\r"], "\n", $value);
}

function saveOrderReview(array $order): void {
    if ($order['status'] !== 'review') {
        throw new InvalidArgumentException('Zmiany konfiguracji są dostępne tylko w statusie Uzgodnienia.');
    }
    // Only accept values for the original fields. Never take labels or prices from the current catalog.
    $original = array_filter(json_decode($order['configuration'], true, 512, JSON_THROW_ON_ERROR), 'is_scalar');
    $values = $_POST['parameters'] ?? [];
    if (!is_array($values) || !array_is_list($values) || count($values) !== count($original)) {
        throw new InvalidArgumentException('Sprawdź kompletność parametrów zapytania.');
    }
    $adjustments = [];
    foreach (array_keys($original) as $index => $key) {
        $value = $values[$index];
        if (!is_string($value) || trim($value) === '' || strlen($value) > 1000 ||
            !preg_match('//u', $value) || preg_match('/[\x00-\x1F\x7F]/', $value)) {
            throw new InvalidArgumentException('Sprawdź wartość pola „'.$key.'”.');
        }
        if (trim($value) !== (string)$original[$key]) $adjustments[$key] = trim($value);
    }
    $comment = customerText('review_comment');
    if ($adjustments === json_decode($order['adjustments'], true) && $comment === $order['review_comment']) return;
    db()->prepare('INSERT INTO order_followup (order_id, adjustments, review_comment, revision) VALUES (?, ?, ?, 1)
        ON CONFLICT(order_id) DO UPDATE SET adjustments = excluded.adjustments,
        review_comment = excluded.review_comment, revision = revision + 1')
        ->execute([$order['id'], json_encode($adjustments, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $comment]);
}

function orderNotificationAvailable(array $order): bool {
    return $order['status'] !== 'new' || $order['revision'] > 0;
}

function orderNotificationSent(array $order): bool {
    return $order['sent_at'] !== null && $order['sent_revision'] === $order['revision']
        && $order['sent_status'] === $order['status'];
}

function orderEmail(array $order): array {
    $label = statuses()[$order['status']];
    $intro = match ($order['status']) {
        'new' => 'Otrzymaliśmy zapytanie. Wkrótce się z Tobą skontaktujemy.',
        'review' => 'Prosimy o sprawdzenie propozycji i odpowiedź na ten e-mail. Czy wszystko się zgadza?',
        'accepted' => 'Potwierdzamy przyjęcie zamówienia do realizacji.',
        'production' => 'Pracujemy nad Twoim zamówieniem.',
        'ready' => 'Twoje zamówienie jest gotowe.',
        'closed' => 'Zakończyliśmy realizację zamówienia. Dziękujemy za zaufanie!',
        'cancelled' => 'Zapytanie zostało anulowane.',
    };
    $lines = ['Dzień dobry,', '', $intro, '', 'Numer zapytania: '.$order['number'],
        'Model: '.$order['product'], 'Status: '.$label];
    if ($order['status'] === 'review' && $order['review_comment'] !== '') {
        array_push($lines, '', 'Komentarz pracowni', $order['review_comment']);
    }
    $configuration = orderConfiguration($order);
    if ($configuration) {
        array_push($lines, '', 'Konfiguracja');
        foreach ($configuration as $key => $value) $lines[] = $key.': '.$value;
    }
    return [
        'subject' => 'Tutejszy · '.$order['number'].' · '.$label,
        'body' => implode("\n", $lines),
        'signature' => "Pozdrawiamy,\nPracownia Tutejszy",
    ];
}

function sendOrderNotification(string $id, string $revision, ?callable $transport = null): void {
    $order = followupOrder($id, $revision);
    if (!orderNotificationAvailable($order)) throw new InvalidArgumentException('Najpierw zmień i zapisz status.');
    if (orderNotificationSent($order)) throw new InvalidArgumentException('Powiadomienie o tej wersji zapytania zostało już wysłane.');
    $to = $order['email'];
    $from = workshopSettings()['email'];
    foreach ([$to, $from] as $address) {
        if (!filter_var($address, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $address)) {
            throw new InvalidArgumentException('Sprawdź adresy e-mail pracowni i klienta.');
        }
    }
    $email = orderEmail($order);
    $message = customerText('customer_message');
    $body = $email['body'].($message === '' ? '' : "\n\n".$message)."\n\n".$email['signature'];
    $headers = [
        'From' => 'Tutejszy <'.$from.'>',
        'Reply-To' => $from,
        'MIME-Version' => '1.0',
        'Content-Type' => 'text/plain; charset=UTF-8',
        'Content-Transfer-Encoding' => 'base64',
    ];
    $transport ??= 'mail';
    try {
        $sent = @$transport($to, '=?UTF-8?B?'.base64_encode($email['subject']).'?=',
            chunk_split(base64_encode(str_replace("\n", "\r\n", $body))), $headers);
    } catch (Throwable $e) {
        $sent = false;
    }
    if (!$sent) throw new InvalidArgumentException('Nie wysłano wiadomości. Sprawdź konfigurację poczty na serwerze i spróbuj ponownie.');
    db()->prepare('INSERT INTO order_followup (order_id, sent_revision, sent_status, sent_at) VALUES (?, ?, ?, ?)
        ON CONFLICT(order_id) DO UPDATE SET sent_revision = excluded.sent_revision,
        sent_status = excluded.sent_status, sent_at = excluded.sent_at')
        ->execute([$id, $order['revision'], $order['status'], gmdate('c')]);
}

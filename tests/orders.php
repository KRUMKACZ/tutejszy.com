<?php
declare(strict_types=1);
require __DIR__.'/../app/bootstrap.php';
if (env('TUTEJSZY_STORAGE') === '' || is_file(storageDir().'/orders.sqlite')) {
    throw new RuntimeException('Run with an empty test storage directory.');
}
putenv('TUTEJSZY_NOTIFY_EMAIL=0');
function checkOrder(bool $ok, string $message): void {
    if (!$ok) throw new RuntimeException($message);
}

$pdo = db();
$insert = $pdo->prepare("INSERT INTO orders (id,created_at,product,configuration,name,email,notes)
    VALUES (?,?,?,'{}','Test customer','test@example.invalid','Question <test>')");
$insert->execute(['aaaaaaaaaaaaaaaa','2026-12-21T15:43:26+00:00','elegant-002']);
$insert->execute(['bbbbbbbbbbbbbbbb','2026-06-01T22:15:00+00:00','denim-001']);
$insert->execute(['cccccccccccccccc','2026-01-01T11:00:00+00:00','missing-model']);
saveInternalNote('aaaaaaaaaaaaaaaa', 'Private');
$pdo->exec("INSERT INTO deadlines VALUES ('aaaaaaaaaaaaaaaa','2027-01-01')");

$_POST = ['name'=>'Test customer', 'email'=>'test@example.invalid', 'privacy'=>'1'];
$belt=product('denim-001');
$belt['price']=300;
$belt['pricing']='fixed';
$belt['leather_colors']=parseLeatherColors(['black','cognac'],'');
$belt['extras']=['hardware'=>['nickel'=>10.10],'leather'=>['black'=>20.20],'personal'=>9.70];
$selection=['leather'=>'black','hardware'=>'nickel','thread'=>'black','size'=>'100','personalization'=>'AB'];
$belt['belt_lengths']=[100];
$summary=configuration($belt,$selection);
checkOrder($summary['Cena bazowa']==='300,00 zł' && $summary['Dopłaty']==='40,00 zł' && $summary['Razem']==='340,00 zł','Sum in grosze');
$plain=configuration($belt,array_replace($selection,['hardware'=>'brass','leather'=>'cognac','personalization'=>' ']));
checkOrder(!isset($plain['Dopłaty']) && $plain['Cena bazowa']==='300,00 zł','No extras');
$from=configuration(array_replace($belt,['pricing'=>'from']),$selection);
checkOrder($from['Razem']==='Od 340,00 zł','Preserve lower bound');
$quote=configuration(array_replace($belt,['pricing'=>'quote','price'=>null]),$selection);
checkOrder(!isset($quote['Razem']) && $quote['Cena bazowa']==='Wycena indywidualna','No invented total');
checkOrder(submitOrder($belt, $summary) === 'PASK-0003', 'Number old inquiries before the first new one');
$byId = array_column(adminOrders(), null, 'id');
checkOrder($byId['bbbbbbbbbbbbbbbb']['number'] === 'PASK-0001', 'Number in chronological order');
checkOrder($byId['cccccccccccccccc']['number'] === 'INNE-0001', 'Missing model fallback');
$order=array_column($byId,null,'number')['PASK-0003'];
checkOrder(orderConfiguration($order)===$summary,'Stored configuration snapshot');
$noticeTarget=$error='';
ob_start();
require ROOT.'/resources/views/components/admin/order-card.php';
$card=ob_get_clean();
$message=orderEmail($order)['body'];
foreach ($summary as $key=>$value) {
    checkOrder(str_contains($message,$key.': '.$value) && str_contains($card,e($value)), 'Order card and message agree on '.$key);
}
$order = $byId['aaaaaaaaaaaaaaaa'];
checkOrder($order['number'] === 'PASK-0002' && $order['internal_note'] === 'Private' && $order['due'] === '2027-01-01', 'Preserve linked data');

$noticeTarget = $error = '';
foreach (['aaaaaaaaaaaaaaaa'=>'21.12.2026, 16:43', 'bbbbbbbbbbbbbbbb'=>'02.06.2026, 00:15'] as $id=>$localTime) {
    $order = $byId[$id];
    ob_start();
    require ROOT.'/resources/views/components/admin/order-card.php';
    $html = ob_get_clean();
    preg_match('~<summary[^>]*>(.*?)</summary>~s', $html, $summary);
    $header = $summary[1] ?? '';
    checkOrder(str_contains($header, $order['product']) && str_contains($header, '#'.$order['number']), 'Model and reference in header');
    checkOrder(!str_contains($header, 'Test customer') && !str_contains($header, $id), 'Contact and old ID outside header');
    checkOrder(str_contains($html, '#'.$id) && str_contains($html, 'Question &lt;test&gt;'), 'Old ID searchable and message escaped');
    checkOrder(str_contains($html, $localTime) && !str_contains(strip_tags($html), '+00:00'), 'Polish local time');
}

$pdo->exec("DELETE FROM orders WHERE id = (SELECT order_id FROM order_numbers WHERE number = 'PASK-0003')");
checkOrder(!(bool)$pdo->query("SELECT 1 FROM order_numbers WHERE number='PASK-0003'")->fetchColumn(), 'Delete reference with inquiry');
foreach (['elegant-002'=>'PASK-0004', 'bifold-001'=>'PORTF-0001', 'brelok-001'=>'AKCES-0001', 'classic-001'=>'TORB-0001'] as $slug=>$expected) {
    unset($_SESSION['last_request']);
    checkOrder(submitOrder(product($slug), []) === $expected, 'Independent counters without reuse: '.$slug);
}

function expectOrderError(callable $action): void {
    try { $action(); }
    catch (InvalidArgumentException $e) { return; }
    throw new RuntimeException('Expected an invalid order action');
}

$id = 'aaaaaaaaaaaaaaaa';
$pdo->prepare('UPDATE orders SET configuration = ? WHERE id = ?')
    ->execute([json_encode(['Kolor skóry'=>'Czarny', 'Czas realizacji'=>'2 dni']), $id]);
$initial = followupOrder($id);
checkOrder(!orderNotificationAvailable($initial) && $initial['phone'] === '', 'Legacy order defaults');
expectOrderError(fn() => saveOrderReview($initial));
$captured = [];
$transport = static function ($to, $subject, $body, $headers) use (&$captured): bool {
    $captured[] = [$to, $subject, base64_decode($body, true), $headers];
    return true;
};
expectOrderError(fn() => sendOrderNotification($id, '0', $transport));
changeOrderStatus($initial, 'review');
$review = followupOrder($id, '1');
$_POST = ['parameters'=>['Brązowy'], 'review_comment'=>'Nowa skóra'];
expectOrderError(fn() => saveOrderReview($review));
$_POST['parameters'][] = '7 dni';
saveOrderReview($review);
$proposal = followupOrder($id, '2');
checkOrder(!orderNotificationSent($proposal) && orderConfiguration($proposal)['Kolor skóry'] === 'Brązowy', 'Review changes saved');
checkOrder(json_decode($proposal['configuration'], true)['Kolor skóry'] === 'Czarny', 'Original preserved');
expectOrderError(fn() => sendOrderNotification($id, '1', $transport));
expectOrderError(fn() => sendOrderNotification($id, '2', static fn() => false));
checkOrder(followupOrder($id)['sent_at'] === null, 'Failed transport must not set sent flag');
$_POST = ['customer_message'=>'Dziękujemy!', 'email'=>'other@example.invalid'];
sendOrderNotification($id, '2', $transport);
$sent = followupOrder($id);
checkOrder(orderNotificationSent($sent) && $sent['sent_at'] !== null && count($captured) === 1, 'Notice sent once');
[$to, $subject, $body, $headers] = $captured[0];
checkOrder($to === 'test@example.invalid' && $headers['Reply-To'] === workshopSettings()['email'], 'Use stored recipient and workshop reply address');
foreach (['PASK-0002', 'Uzgodnienia', 'Brązowy', '7 dni', 'Nowa skóra', 'Dziękujemy!'] as $value) {
    checkOrder(str_contains($body, $value), 'Missing public email field '.$value);
}
foreach (['Private', '2027-01-01', 'Question <test>', 'Czarny', $id] as $private) {
    checkOrder(!str_contains($body, $private), 'Unexpected data in email');
}
expectOrderError(fn() => sendOrderNotification($id, '2', $transport));
changeOrderStatus($sent, 'review');
checkOrder(orderNotificationSent(followupOrder($id)), 'Resaving the same status keeps the notification');
$_POST = ['parameters'=>['Brązowy','8 dni'], 'review_comment'=>'Zmiana terminu'];
saveOrderReview(followupOrder($id));
checkOrder(!orderNotificationSent(followupOrder($id, '3')), 'Updated proposal needs a new notice');
changeOrderStatus(followupOrder($id), 'production');
$production = followupOrder($id, '4');
expectOrderError(fn() => saveOrderReview($production));
checkOrder(!orderNotificationSent($production) && $production['sent_status'] === 'review', 'Next stage reminder');
sendOrderNotification($id, '4', $transport);
checkOrder(count($captured) === 2 && str_contains($captured[1][2], 'W realizacji')
    && str_contains($captured[1][2], '8 dni') && !str_contains($captured[1][2], 'Zmiana terminu'), 'Use agreed configuration in later stages');
$pdo->prepare('DELETE FROM orders WHERE id = ?')->execute([$id]);
checkOrder(!$pdo->query("SELECT 1 FROM order_followup WHERE order_id='aaaaaaaaaaaaaaaa'")->fetchColumn(), 'Cascade follow-up data');
// A matching order can be older than the former 200-row cutoff.
$pdo->beginTransaction();
$pdo->exec("DELETE FROM orders");
for ($n=1;$n<=201;$n++) $insert->execute([sprintf('%016x',$n),'2026-01-01T00:00:00+00:00','classic-001']);
$old=sprintf('%016x',1);
$pdo->prepare("UPDATE orders SET status='production',name='Łucja Żółć' WHERE id=?")->execute([$old]);
$pdo->prepare("INSERT INTO order_followup(order_id,phone) VALUES(?,?)")->execute([$old,'+48 (123) 456-789']);
$pdo->prepare("INSERT INTO order_numbers(order_id,number) VALUES(?,?)")->execute([$old,'TORB-0920']);
$front=orderPage();
checkOrder($front['matches']===201 && count($front['rows'])===25 && $front['pages']===9,'Full result count');
checkOrder(orderPage('','',999)['rows'][0]['id']===$old,'Stable last page');
foreach (['łucja żółć','torb-0920','#TORB-0920',$old,'48123456789','123 456 789'] as $term) {
    $result=orderPage($term);
    checkOrder($result['matches']===1 && $result['rows'][0]['id']===$old,'Search '.$term);
}
checkOrder(orderPage('test@example.invalid','production')['matches']===1,'Email and status');
checkOrder(orderPage('classic-001','new')['matches']===200,'Product and status');
checkOrder(orderPage('%')['matches']===0,'Literal wildcard');
$pdo->rollBack();
echo "Order checks passed\n";

<?php
declare(strict_types=1);
function adminSaved(string $target, string $message): never {
    $_SESSION['admin_flash'] = ['target' => $target, 'message' => $message];
    redirect('/admin/#'.$target);
}

function admin(): void {
    session();
    $hash=env('TUTEJSZY_ADMIN_PASSWORD_HASH');
    if ($hash === '') { render('message','Nie znaleziono strony',['message'=>'Nie znaleziono strony.'],404,true); return; }
    $authenticated = adminAuthenticated();
    if (($_SERVER['REQUEST_METHOD']??'GET')==='GET' && isset($_GET['editor-session'])) {
        header('Cache-Control: no-store');
        header('Content-Type: application/json');
        if (!$authenticated) { http_response_code(403); echo '{}'; return; }
        echo json_encode(['csrf'=>csrf(),'remaining'=>adminSecondsLeft()]);
        return;
    }
    if ($authenticated && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && ($_GET['preview'] ?? '') === 'maintenance') maintenancePage(true);
    if (($_SERVER['REQUEST_METHOD']??'GET')==='GET' && ($_GET['preview']??'')==='model') {
        if (!$authenticated) { render('message','Brak dostępu',['message'=>'Zaloguj się do panelu.'],403,true); return; }
        $product=is_string($_GET['slug']??null)?product($_GET['slug'],true):null;
        if (!$product) { render('message','Nie znaleziono modelu',['message'=>'Nie znaleziono modelu.'],404,true); return; }
        header('X-Frame-Options: SAMEORIGIN');
        header('Cache-Control: no-store');
        render('product',$product['name'],['product'=>$product,'modelPreview'=>true],200,true); return;
    }
    if ($authenticated && ($_GET['preview']??'')==='journal' && $_SERVER['REQUEST_METHOD']==='GET') {
        $entry=jPosts(true)[(int)($_GET['id']??0)]??null;
        if (!$entry) { render('message','Brak wpisu',['message'=>'Nie znaleziono wpisu.'],404,true); return; }
        header('X-Frame-Options: SAMEORIGIN');
        header('Cache-Control: no-store');
        render('article',$entry['title'],['entry'=>$entry,'preview'=>true],200,true); return;
    }
    $error='';
    $flash = $_SESSION['admin_flash'] ?? [];
    $noticeTarget = $flash['target'] ?? '';
    unset($_SESSION['admin_flash']);
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        $action=input('action');
        if (!checkCsrf()) {
            if ($action==='login') logLogin('csrf');
            render('message','Błąd',['message'=>'Sesja wygasła. Odśwież stronę.'],403,true); return;
        }
        if ($action!=='login' && !$authenticated) { render('message','Brak dostępu',['message'=>'Zaloguj się do panelu.'],403,true); return; }
        if ($action==='login' && !$authenticated) {
            // Global fixed-window throttle prevents bypass by clearing cookies.
            $pdo=db(); $now=time();
            $pdo->prepare('INSERT INTO login_attempts VALUES (1,?,1) ON CONFLICT(id) DO UPDATE SET attempts=CASE WHEN window_start<? THEN 1 ELSE attempts+1 END,window_start=CASE WHEN window_start<? THEN excluded.window_start ELSE window_start END')->execute([$now,$now-300,$now-300]);
            $attempts=(int)$pdo->query('SELECT attempts FROM login_attempts WHERE id=1')->fetchColumn();
            if ($attempts<=10 && strlen(input('password'))<=1024 && password_verify(input('password'),$hash)) {
                logLogin('success');
                session_regenerate_id(true); $_SESSION['admin']=true; $_SESSION['admin_time']=time(); unset($_SESSION['csrf']); $pdo->exec('DELETE FROM login_attempts'); redirect('/admin/');
            }
            logLogin($attempts>10?'limited':'invalid');
            $error='Nieprawidłowe dane lub zbyt wiele prób. Spróbuj później.';
        } elseif ($authenticated) {
            if ($action==='logout') { logLogin('logout'); $_SESSION=[]; session_destroy(); redirect('/admin/'); }
            $storageLock=studioLock();
            if (str_starts_with($action,'journal-')) jAdmin($action);
            if (in_array($action,['homepage','material','deadline','revision','retire'],true)) {
                try {
                    adminSaved(studioAction($action), 'Zapisano zmiany.');
                } catch(InvalidArgumentException $exception) { $error=$exception->getMessage(); }
            }
            if ($action==='request-settings') {
                try { saveRequestSettings(); adminSaved('requests-settings', 'Formularz zapytań: ustawienia zapisane.'); }
                catch (InvalidArgumentException $exception) { $error=$exception->getMessage(); }
            }
            if ($action==='maintenance') {
                $mode=input('mode');
                if (!in_array($mode,['0','1'],true)) {
                    $error='Nieprawidłowy tryb strony.';
                } else {
                    setMaintenance($mode==='1');
                    adminSaved('maintenance', $mode === '1' ? 'Tryb serwisowy został włączony.' : 'Tryb serwisowy został wyłączony.');
                }
            }
            if ($action==='media-upload' || $action==='media-replace') {
                try { adminSaved('media',studioUpload($action==='media-replace')); }
                catch (InvalidArgumentException $exception) { $error=$exception->getMessage(); }
            }
            if ($action==='batch-models') {
                try { updateSelectedModels(); adminSaved('catalog','Zapisano zmiany zaznaczonych modeli.'); }
                catch (InvalidArgumentException $exception) { $error=$exception->getMessage(); }
            }
            if ($action==='save-model') {
                try { saveModel(); adminSaved('catalog', 'Model został zapisany.'); }
                catch (InvalidArgumentException $exception) { $error=$exception->getMessage(); }
            }
            if (in_array($action,['hide-model','restore-model','duplicate-model'],true)) {
                try {
                    if ($action==='duplicate-model') {
                        $target=duplicateModel(input('slug')); adminSaved('model-'.$target, 'Model został skopiowany jako ukryty.');
                    }
                    changeModelVisibility(input('slug'),$action==='hide-model');
                    adminSaved('catalog', $action==='hide-model'?'Model został ukryty w katalogu.':'Model został przywrócony.');
                } catch (InvalidArgumentException $exception) { $error=$exception->getMessage(); }
            }
            if ($action==='site-settings') {
                try { saveWorkshopSettings(); adminSaved('site-settings', 'Ustawienia strony zapisane.'); }
                catch (InvalidArgumentException $exception) { $error=$exception->getMessage(); }
            }
            if ($action==='order-note') {
                try { saveInternalNote(input('id'),input('internal_note')); adminSaved('order-'.input('id'), 'Notatka wewnętrzna zapisana.'); }
                catch (InvalidArgumentException $exception) { $error=$exception->getMessage(); }
            }
            if (in_array($action, ['status', 'order-phone', 'order-review', 'order-notify'], true)) {
                $id = input('id');
                try {
                    if ($action === 'order-notify') {
                        sendOrderNotification($id, input('revision'));
                        adminSaved('order-'.$id, 'Wysłano powiadomienie o statusie. Serwer pocztowy przyjął wiadomość.');
                    }
                    if ($action === 'order-phone') {
                        followupOrder($id);
                        db()->prepare('INSERT INTO order_followup (order_id, phone) VALUES (?, ?)
                            ON CONFLICT(order_id) DO UPDATE SET phone = excluded.phone')->execute([$id, orderPhone()]);
                        adminSaved('order-'.$id, 'Zapisano numer telefonu.');
                    }
                    if ($action === 'order-review') {
                        saveOrderReview(followupOrder($id, input('revision')));
                        adminSaved('order-'.$id, 'Zapisano uzgodnienia. Sprawdź podgląd wiadomości przed wysłaniem.');
                    }
                    $order = followupOrder($id, isset($_POST['revision']) ? input('revision') : null);
                    changeOrderStatus($order, input('status'));
                    adminSaved('order-'.$id, 'Status zapytania został zapisany.');
                } catch (InvalidArgumentException $exception) { $error = $exception->getMessage(); }
            }
            if ($action==='delete') {
                $number=input('confirm_number');
                $delete=db()->prepare('DELETE FROM orders WHERE id=? AND COALESCE((SELECT number FROM order_numbers WHERE order_id=orders.id),id)=?');
                if ($number!=='') {
                    $delete->execute([input('id'),$number]);
                    if ($delete->rowCount()===1) adminSaved('orders', 'Usunięto zapytanie '.$number.'.');
                }
                $error='Nie usunięto zapytania. Sprawdź numer i upewnij się, że zapytanie nadal istnieje.';
            }
        }
    }
    $authenticated=adminAuthenticated();
    $maintenance=$authenticated ? maintenanceEnabled() : false;
    $requestSettings=$authenticated ? requestSettings() : [];
    $loginHistory=$authenticated ? loginHistory() : [];
    $orders = $authenticated ? adminOrders() : [];
    $models = $authenticated ? catalog(true) : [];
    if ($error !== '' && $authenticated) {
        $noticeTarget = match (input('action')) {
            'request-settings' => 'requests-settings',
            'material' => 'materials',
            'retire','media-upload','media-replace' => 'media',
            'homepage', 'maintenance', 'site-settings' => input('action'),
            'save-model' => input('new_model') === '1' || !in_array(input('slug'), array_column($models, 'slug'), true)
                ? 'new-model' : 'model-'.input('slug'),
            'batch-models','hide-model', 'restore-model', 'duplicate-model', 'revision' => 'catalog',
            'delete', 'deadline', 'order-note', 'status', 'order-phone', 'order-review', 'order-notify' => in_array(input('id'), array_column($orders, 'id'), true)
                ? 'order-'.input('id') : 'orders',
            default => 'overview',
        };
    }
    $counts = array_fill_keys(array_keys(statuses()), 0);
    $total = 0;
    if ($authenticated) {
        foreach (db()->query('SELECT status, COUNT(*) AS quantity FROM orders GROUP BY status')->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $quantity = (int)$row['quantity'];
            $total += $quantity;
            if (isset($counts[$row['status']])) $counts[$row['status']] = $quantity;
        }
    }
    render('admin','Panel pracowni',compact('authenticated','orders','error','flash','noticeTarget','models','counts','total','maintenance','requestSettings','loginHistory'),200,true);
}

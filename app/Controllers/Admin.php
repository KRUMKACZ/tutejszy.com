<?php
declare(strict_types=1);
function admin(): void {
    session();
    $hash=env('TUTEJSZY_ADMIN_PASSWORD_HASH');
    if ($hash === '') { render('message','Nie znaleziono strony',['message'=>'Nie znaleziono strony.'],404,true); return; }
    $authenticated = adminAuthenticated();
    if ($authenticated && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && ($_GET['preview'] ?? '') === 'maintenance') maintenancePage(true);
    if (($_SERVER['REQUEST_METHOD']??'GET')==='GET' && ($_GET['preview']??'')==='model') {
        if (!$authenticated) { render('message','Brak dostępu',['message'=>'Zaloguj się do panelu.'],403,true); return; }
        $product=is_string($_GET['slug']??null)?product($_GET['slug'],true):null;
        if (!$product) { render('message','Nie znaleziono modelu',['message'=>'Nie znaleziono modelu.'],404,true); return; }
        header('Cache-Control: no-store');
        render('product',$product['name'],['product'=>$product,'modelPreview'=>true],200,true); return;
    }
    $error='';
    $flash = $_SESSION['admin_flash'] ?? '';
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
            if (in_array($action,['homepage','material','deadline','revision','retire'],true)) {
                try {
                    $anchor=studioAction($action);
                    $_SESSION['admin_flash']='Zapisano zmiany.';
                    redirect('/admin/#'.$anchor);
                } catch(InvalidArgumentException $exception) { $error=$exception->getMessage(); }
            }
            if ($action==='request-settings') {
                try { saveRequestSettings(); $_SESSION['admin_flash']='Formularz zapytań: ustawienia zapisane.'; redirect('/admin/#requests-settings'); }
                catch (InvalidArgumentException $exception) { $error=$exception->getMessage(); }
            }
            if ($action==='maintenance') {
                $mode=input('mode');
                if (!in_array($mode,['0','1'],true)) {
                    $error='Nieprawidłowy tryb strony.';
                } else {
                    setMaintenance($mode==='1');
                    $_SESSION['admin_flash']=$mode==='1'?'Tryb serwisowy został włączony.':'Tryb serwisowy został wyłączony.';
                    redirect('/admin/#maintenance');
                }
            }
            if ($action==='save-model') {
                try { saveModel(); $_SESSION['admin_flash']='Model został zapisany.'; redirect('/admin/#catalog'); }
                catch (InvalidArgumentException $exception) { $error=$exception->getMessage(); }
            }
            if (in_array($action,['hide-model','restore-model','duplicate-model'],true)) {
                try {
                    if ($action==='duplicate-model') {
                        $target=duplicateModel(input('slug')); $_SESSION['admin_flash']='Model został skopiowany jako ukryty.'; redirect('/admin/#model-'.$target);
                    }
                    changeModelVisibility(input('slug'),$action==='hide-model');
                    $_SESSION['admin_flash']=$action==='hide-model'?'Model został ukryty w katalogu.':'Model został przywrócony.'; redirect('/admin/#catalog');
                } catch (InvalidArgumentException $exception) { $error=$exception->getMessage(); }
            }
            if ($action==='site-settings') {
                try { saveWorkshopSettings(); $_SESSION['admin_flash']='Ustawienia strony zapisane.'; redirect('/admin/#site-settings'); }
                catch (InvalidArgumentException $exception) { $error=$exception->getMessage(); }
            }
            if ($action==='order-note') {
                try { saveInternalNote(input('id'),input('internal_note')); $_SESSION['admin_flash']='Notatka wewnętrzna zapisana.'; redirect('/admin/#order-'.input('id')); }
                catch (InvalidArgumentException $exception) { $error=$exception->getMessage(); }
            }
            if ($action==='status' && isset(statuses()[input('status')])) {
                db()->prepare('UPDATE orders SET status=? WHERE id=?')->execute([input('status'),input('id')]); $_SESSION['admin_flash']='Status zapytania został zapisany.'; redirect('/admin/#orders');
            }
            if ($action==='delete') {
                db()->prepare('DELETE FROM orders WHERE id=?')->execute([input('id')]); $_SESSION['admin_flash']='Zapytanie zostało usunięte.'; redirect('/admin/#orders');
            }
        }
    }
    $authenticated=adminAuthenticated();
    $maintenance=$authenticated ? maintenanceEnabled() : false;
    $requestSettings=$authenticated ? requestSettings() : [];
    $loginHistory=$authenticated ? loginHistory() : [];
    $orders=$authenticated ? db()->query("SELECT orders.*, COALESCE(deadlines.due,'') AS due, COALESCE(order_internal_notes.note,'') AS internal_note FROM orders LEFT JOIN deadlines ON orders.id=deadlines.order_id LEFT JOIN order_internal_notes ON orders.id=order_internal_notes.order_id ORDER BY created_at DESC LIMIT 200")->fetchAll(PDO::FETCH_ASSOC) : [];
    $models = $authenticated ? catalog(true) : [];
    $counts = array_fill_keys(array_keys(statuses()), 0);
    $total = 0;
    if ($authenticated) {
        foreach (db()->query('SELECT status, COUNT(*) AS quantity FROM orders GROUP BY status')->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $quantity = (int)$row['quantity'];
            $total += $quantity;
            if (isset($counts[$row['status']])) $counts[$row['status']] = $quantity;
        }
    }
    render('admin','Panel pracowni',compact('authenticated','orders','error','flash','models','counts','total','maintenance','requestSettings','loginHistory'),200,true);
}

<?php
declare(strict_types=1);
function admin(): void {
    session();
    $hash=env('TUTEJSZY_ADMIN_PASSWORD_HASH');
    if ($hash === '') { render('message','Nie znaleziono strony',['message'=>'Nie znaleziono strony.'],404,true); return; }
    $error='';
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        if (!checkCsrf()) { render('message','Błąd',['message'=>'Sesja wygasła. Odśwież stronę.'],403,true); return; }
        $action=input('action');
        if ($action==='login' && empty($_SESSION['admin'])) {
            // Global fixed-window throttle prevents bypass by clearing cookies.
            $pdo=db(); $now=time();
            $pdo->prepare('INSERT INTO login_attempts VALUES (1,?,1) ON CONFLICT(id) DO UPDATE SET attempts=CASE WHEN window_start<? THEN 1 ELSE attempts+1 END,window_start=CASE WHEN window_start<? THEN excluded.window_start ELSE window_start END')->execute([$now,$now-300,$now-300]);
            $attempts=(int)$pdo->query('SELECT attempts FROM login_attempts WHERE id=1')->fetchColumn();
            if ($attempts<=10 && strlen(input('password'))<=1024 && password_verify(input('password'),$hash)) {
                session_regenerate_id(true); $_SESSION['admin']=true; $_SESSION['admin_time']=time(); unset($_SESSION['csrf']); $pdo->exec('DELETE FROM login_attempts'); redirect('/admin/');
            }
            $error='Nieprawidłowe dane lub zbyt wiele prób. Spróbuj później.';
        } elseif (!empty($_SESSION['admin'])) {
            if ($action==='logout') { $_SESSION=[]; session_destroy(); redirect('/admin/'); }
            if ($action==='save-model') {
                try { saveModel(); redirect('/admin/'); }
                catch (InvalidArgumentException $exception) { $error=$exception->getMessage(); }
            }
            if ($action==='hide-model' && product(input('slug'))) {
                db()->prepare("INSERT INTO catalog_overrides(slug,payload,hidden) VALUES (?,'{}',1) ON CONFLICT(slug) DO UPDATE SET hidden=1")->execute([input('slug')]); redirect('/admin/');
            }
            if ($action==='status' && isset(statuses()[input('status')])) {
                db()->prepare('UPDATE orders SET status=? WHERE id=?')->execute([input('status'),input('id')]); redirect('/admin/');
            }
            if ($action==='delete') {
                db()->prepare('DELETE FROM orders WHERE id=?')->execute([input('id')]); redirect('/admin/');
            }
        }
    }
    $authenticated=!empty($_SESSION['admin']);
    $orders=$authenticated ? db()->query('SELECT * FROM orders ORDER BY created_at DESC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC) : [];
    render('admin','Panel pracowni',compact('authenticated','orders','error'),200,true);
}

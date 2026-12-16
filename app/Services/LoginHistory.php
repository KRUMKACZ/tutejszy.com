<?php
declare(strict_types=1);
function clientDescription(string $ua): array {
    $os=match(true) {
        preg_match('/iPhone|iPad|iPod/i',$ua)===1=>'iOS / iPadOS',
        stripos($ua,'Android')!==false=>'Android',
        stripos($ua,'Windows')!==false=>'Windows',
        stripos($ua,'Macintosh')!==false=>'macOS',
        stripos($ua,'Linux')!==false=>'Linux',
        default=>'Nieznany'
    };
    $browser=match(true) {
        preg_match('~Edg(?:A|iOS)?/~i',$ua)===1=>'Edge',
        preg_match('~OPR/|Opera~i',$ua)===1=>'Opera',
        stripos($ua,'SamsungBrowser/')!==false=>'Samsung Internet',
        preg_match('~Firefox/|FxiOS/~i',$ua)===1=>'Firefox',
        preg_match('~Chrome/|CriOS/~i',$ua)===1=>'Chrome',
        stripos($ua,'Safari/')!==false=>'Safari',
        default=>'Nieznana / automat'
    };
    $device=match(true) {
        preg_match('/iPad|Tablet/i',$ua)===1 || ($os==='Android' && stripos($ua,'Mobile')===false)=>'Tablet (szac.)',
        preg_match('/Mobile|iPhone|iPod|Android/i',$ua)===1=>'Telefon (szac.)',
        in_array($os,['Windows','macOS','Linux'],true)=>'Komputer (szac.)',
        default=>'Nieznane'
    };
    return compact('os','browser','device');
}
function logLogin(string $result): void {
    $ip=$_SERVER['REMOTE_ADDR']??'';
    $ip=is_string($ip) && filter_var($ip,FILTER_VALIDATE_IP) ? $ip : '';
    $ua=substr(preg_replace('/[\x00-\x1F\x7F]/',' ',(string)($_SERVER['HTTP_USER_AGENT']??''))??'',0,512);
    $client=clientDescription($ua);
    $pdo=db();
    $pdo->prepare('INSERT INTO login_history (created_at,result,ip,user_agent,os,browser,device) VALUES (?,?,?,?,?,?,?)')->execute([time(),$result,$ip,$ua,$client['os'],$client['browser'],$client['device']]);
    $pdo->prepare('DELETE FROM login_history WHERE created_at<?')->execute([time()-90*86400]);
    $pdo->exec('DELETE FROM login_history WHERE id <= (SELECT id FROM login_history ORDER BY id DESC LIMIT 1 OFFSET 5000)');
}
function loginHistory(): array {
    $pdo=db();
    $pdo->prepare('DELETE FROM login_history WHERE created_at<?')->execute([time()-90*86400]);
    return $pdo->query('SELECT * FROM login_history ORDER BY id DESC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);
}
function loginResultLabels(): array {
    return ['success'=>'Udane logowanie','invalid'=>'Nieprawidłowe hasło','limited'=>'Limit prób','csrf'=>'Odrzucony token CSRF','logout'=>'Wylogowanie'];
}

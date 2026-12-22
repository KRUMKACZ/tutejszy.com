<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: DENY');
header('Content-Type: text/html; charset=UTF-8');
$raw=parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path='/' . trim(is_string($raw)?$raw:'/', '/');
if ($path!=='/') $path.='/';
$method=$_SERVER['REQUEST_METHOD'] ?? 'GET';
$maintenancePreview = false;
// Keep the login route available, even if the maintenance setting cannot be read.
if ($path !== '/admin/') {
    try {
        if (maintenanceEnabled()) {
            if (!adminAuthenticated()) maintenancePage();
            $maintenancePreview = true;
            header('Cache-Control: no-store, max-age=0');
            header('Vary: Cookie', false);
        }
    } catch (Throwable $exception) {
        error_log('Tutejszy maintenance check failed: '.get_class($exception));
        maintenancePage();
    }
}
if (is_string($raw) && preg_match('~^/media/([a-f0-9]{32}\\.webp)$~D',$raw,$imageMatch) && in_array($_SERVER['REQUEST_METHOD'] ?? 'GET',['GET','HEAD'],true)) {
    $dir=env('TUTEJSZY_STORAGE') ?: ROOT.'/storage/runtime';
    $file=$dir.'/images/'.$imageMatch[1];
    if (is_file($file)) {
        header('Content-Type: image/webp');
        header('Content-Length: '.filesize($file));
        header('Cache-Control: '.($maintenancePreview?'no-store, max-age=0':'public, max-age=86400'));
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET')!=='HEAD') readfile($file);
        exit;
    }
}
if (!$maintenancePreview) header('Cache-Control: no-cache');
if (!in_array($method,['GET','HEAD','POST'],true) || ($method==='POST' && !str_starts_with($path,'/konfigurator/') && $path!=='/admin/')) { header('Allow: GET, HEAD'); render('message','Niedozwolona metoda',['message'=>'Niedozwolona metoda.'],405,true); exit; }
try {
    if ($path==='/sitemap.xml/') {
        header('Content-Type: application/xml; charset=utf-8');
        $urls=['/','/zamowienia/','/o-pracowni/','/kontakt/'];
        $urls[]='/dziennik/';
        foreach(jPosts() as $article) {
            $urls[]='/dziennik/'.$article['slug'].'/';
            $urls[]='/dziennik/kategoria/'.$article['category'].'/';
        }
        foreach(catalog() as $item) if(empty($item['demo'])) {
            $urls[]='/katalog/';
            $urls[]='/katalog/'.$item['category'].'/';
            $urls[]='/produkt/'.$item['slug'].'/';
        }
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach(array_unique($urls) as $url) echo '<url><loc>'.e(SITE_URL.$url).'</loc></url>';
        echo '</urlset>';
        exit;
    }
    if ($path==='/') render('home','Ręcznie wykonane wyroby skórzane');
    elseif (str_starts_with($path,'/dziennik/')) journalRoute($path);
    elseif ($path==='/katalog/' || preg_match('~^/katalog/([a-z-]+)/$~D',$path,$match)) {
        $category=$match[1]??'';
        if ($category!=='' && !isset(categories()[$category])) render('message','Nie znaleziono strony',['message'=>'Nie znaleziono kategorii.'],404,true);
        else { $products=array_filter(catalog(),fn($p)=>$category===''||$p['category']===$category); render('catalog','Katalog',compact('products','category'),200,$maintenancePreview || !array_filter($products,static fn($p)=>empty($p['demo']))); }
    } elseif (preg_match('~^/(produkt|konfigurator)/([a-z0-9-]+)/$~D',$path,$match) && ($product=product($match[2]))) {
        if ($match[1]==='produkt') { $canEdit=adminAuthenticated(); render('product',$product['name'],compact('product','canEdit'),200,!empty($product['demo']) || $maintenancePreview); }
        elseif (!modelOrderable($product)) render('message','Model niedostępny',['message'=>'Model jest chwilowo niedostępny.'],409,true);
        else {
            session(); $error=''; $summary=null; $submitted=false;
            if ($method==='POST') {
                try {
                    if (!checkCsrf()) throw new InvalidArgumentException('Sesja wygasła. Odśwież stronę.');
                    $summary=configuration($product,$_POST);
                    if (input('action')==='send') {
                        if (!enabled()) throw new InvalidArgumentException('Formularz zapytań nie jest jeszcze aktywny.');
                        $id=submitOrder($product,$summary); $_SESSION['confirmation']=$id; redirect('/potwierdzenie/');
                    }
                } catch (InvalidArgumentException $exception) { $error=$exception->getMessage(); }
            }
            render('configurator','Konfigurator — '.$product['name'],compact('product','error','summary'),$error!==''?422:200,true);
        }
    } elseif ($path==='/potwierdzenie/') {
        session(); $id=$_SESSION['confirmation']??''; unset($_SESSION['confirmation']);
        render('message','Potwierdzenie',['message'=>$id!==''?'Dziękujemy. Numer zapytania: '.$id.'. Skontaktujemy się po uzgodnieniu szczegółów.':'Brak nowego zapytania.'],200,true);
    } elseif ($path==='/admin/') { admin(); }
    elseif ($path==='/prywatnosc/') render('privacy','Prywatność',[],200,true);
    elseif (isset(['/zamowienia/'=>1,'/o-pracowni/'=>1,'/kontakt/'=>1][$path])) {
        $pages=['/zamowienia/'=>['Zamówienia','Wybierz model i skonfiguruj szczegóły. Cena i termin zostaną ustalone indywidualnie. Orientacyjny czas realizacji znajdziesz na stronie każdego modelu.','/katalog/','Zobacz katalog'], '/o-pracowni/'=>['O pracowni','Niewielka pracownia rzemieślnicza z Iławy, w której tradycja spotyka się z pasją do ręcznego tworzenia wyjątkowych wyrobów skórzanych.','/kontakt/','Kontakt'], '/kontakt/'=>['Kontakt','Iława, 14-200, Polska. Napisz do nas: '.workshopSettings()['email'].'.'.(workshopSettings()['phone']!==''?' Telefon: '.workshopSettings()['phone'].'.':''),'mailto:'.workshopSettings()['email'],'Napisz do pracowni']];
        [$heading,$copy,$link,$label]=$pages[$path]; render('text',$heading,compact('heading','copy','link','label'),200,false);
    } else render('message','Nie znaleziono strony',['message'=>'Nie znaleziono strony.'],404,true);
} catch (Throwable $exception) { error_log('Tutejszy request failed: '.get_class($exception)); render('message','Błąd serwera',['message'=>'Nie udało się wykonać operacji. Spróbuj później.'],500,true); }

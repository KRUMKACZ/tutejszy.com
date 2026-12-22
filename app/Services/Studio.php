<?php
declare(strict_types=1);

const STOCK = [
    '/assets/images/demo/classic-001.webp',
    '/assets/images/demo/listonoszka-002.webp',
    '/assets/images/demo/shopper-003.webp',
    '/assets/images/demo/denim-001.webp',
    '/assets/images/demo/elegant-002.webp',
    '/assets/images/demo/natural-003.webp',
    '/assets/images/demo/bifold-001.webp',
    '/assets/images/demo/karty-002.webp',
    '/assets/images/demo/zip-003.webp',
    '/assets/images/demo/brelok-001.webp',
    '/assets/images/demo/okulary-002.webp',
    '/assets/images/demo/piornik-003.webp',
];
const FEATURES = [
    'portfele'=>['dimensions'=>'Wymiary w cm','cards'=>'Miejsca na karty','cash'=>'Przegrody na banknoty','closure'=>'Zapięcie'],
    'akcesoria'=>['dimensions'=>'Wymiary w cm','use'=>'Przeznaczenie','closure'=>'Zapięcie','fittings'=>'Okucia'],
    'torby'=>['dimensions'=>'Wymiary (szer. × wys. × gł.) w cm','lining'=>'Podszewka','closure'=>'Zapięcie','pockets'=>'Kieszenie','strap'=>'Długość paska w cm','fittings'=>'Okucia'],
    'paski'=>['width'=>'Szerokość w mm','buckle'=>'Materiał klamry','finish'=>'Kolor okuć','holes'=>'Liczba otworów']
];
function stock(int $i): string { return STOCK[$i]; }
function mediaLibrary(): array {
    $out=[];
    foreach (glob(storageDir().'/images/*')?:[] as $file) {
        if (is_file($file) && !is_link($file) && preg_match('/^[a-f0-9]{32}\.webp$/D',basename($file))) $out[]='/media/'.basename($file);
    }
    return $out;
}
function materials(): array {
    $rows=[];
    foreach(db()->query('SELECT * FROM materials ORDER BY id') as $row) $rows[$row['id']]=json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);
    return $rows;
}
function studioText(string $key,int $limit=120): string {
    $v=input($key);
    if (!preg_match('//u',$v) || strlen($v)>$limit) throw new InvalidArgumentException('Sprawdź długość i kodowanie pól.');
    return $v;
}
function studioOptions(array $p): array {
    $mode=input('pricing');
    if (!in_array($mode,['fixed','from','quote'],true) || ($mode!=='quote' && !isset($p['price']))) throw new InvalidArgumentException('Wybierz sposób wyceny i podaj cenę.');
    $extras=$_POST['extras']??[];
    if (!is_array($extras)) throw new InvalidArgumentException('Sprawdź dopłaty.');
    $p['extras']=[];
    foreach($extras as $key=>$amount) {
        if ($amount==='') continue;
        if (!is_string($amount) || !preg_match('/^[0-9]{1,5}([.,][0-9]{1,2})?$/D',$amount)) throw new InvalidArgumentException('Sprawdź dopłaty.');
        $fee=(float)str_replace(',','.',$amount);
        if ($key==='personal') $p['extras']['personal']=$fee;
        elseif (preg_match('/^(hardware|leather):([a-z0-9-]{1,40})$/D',(string)$key,$match)) $p['extras'][$match[1]][$match[2]]=$fee;
    }
    $p['pricing']=$mode;
    if ($mode==='quote' && isset($p['price'])) throw new InvalidArgumentException('Dla wyceny indywidualnej usuń kwotę lub wybierz cenę stałą albo cenę od.');
    $p['featured']=input('featured')==='1';
    $rank=input('rank');
    if (!preg_match('/^\d{1,4}$/D',$rank)) throw new InvalidArgumentException('Kolejność na stronie głównej: 0–9999.');
    $p['rank']=(int)$rank;
    $p['features']=[];
    foreach(FEATURES[$p['category']]??[] as $key=>$label) {
        // Distinguish shared fields even without JS. Older forms use unqualified names.
        $name = 'spec_'.$p['category'].'_'.$key;
        $v = studioText(isset($_POST[$name]) ? $name : 'spec_'.$key);
        if ($v!=='') $p['features'][$key]=$v;
    }
    $ids=$_POST['materials']??[];
    $available=materials();
    if (!is_array($ids)) throw new InvalidArgumentException('Sprawdź materiały.');
    foreach($ids as $id) if (!is_string($id) || !isset($available[$id])) throw new InvalidArgumentException('Nieznany materiał.');
    $p['materials']=array_values(array_unique(array_map('intval',$ids)));
    return $p;
}
function studioHistory(string $slug): array {
    $q=db()->prepare('SELECT * FROM revisions WHERE slug=? ORDER BY id DESC');
    $q->execute([$slug]);
    return $q->fetchAll(PDO::FETCH_ASSOC);
}
function usedMedia(): array {
    $used=[siteSetting('cover'),...jUsed()];
    foreach(catalog(true) as $p) array_push($used,...modelImages($p));
    foreach(materials() as $m) $used[]=$m['photo'];
    foreach(db()->query('SELECT payload FROM revisions') as $r) array_push($used,...modelImages(json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR)));
    return $used;
}
function studioAction(string $action): string {
    $db=db();
    if ($action==='deadline') {
        $v=input('due');
        $q=$db->prepare('SELECT id FROM orders WHERE id=?');
        $q->execute([input('id')]);
        if (!$q->fetchColumn() || ($v!=='' && (!preg_match('/^\d{4}-\d\d-\d\d$/D',$v) || DateTimeImmutable::createFromFormat('!Y-m-d',$v)?->format('Y-m-d')!==$v))) throw new InvalidArgumentException('Sprawdź termin.');
        $db->prepare('INSERT OR REPLACE INTO deadlines VALUES(?,?)')->execute([input('id'),$v]);
        return 'order-'.input('id');
    }
    if ($action==='revision') {
        $q=$db->prepare('SELECT payload FROM revisions WHERE id=? AND slug=?');
        $q->execute([input('revision'),input('slug')]);
        if (!$raw=$q->fetchColumn()) throw new InvalidArgumentException('Wersja niedostępna.');
        $p=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
        $p['updated_at']=gmdate('c');
        persistModel($p,!empty($p['hidden']));
        return 'model-'.$p['slug'];
    }
    if ($action==='retire') {
        $url=input('media');
        if (input('confirm')!=='1' || !in_array($url,mediaLibrary(),true) || in_array($url,usedMedia(),true)) throw new InvalidArgumentException('Zdjęcie jest używane lub brak potwierdzenia.');
        $dir=storageDir().'/trash';
        if (!is_dir($dir) && !mkdir($dir,0700)) throw new RuntimeException('Trash unavailable');
        if (!rename(storageDir().'/images/'.basename($url),$dir.'/'.basename($url))) throw new RuntimeException('Move failed');
        return 'media';
    }
    if ($action==='material') {
        $id=input('id');
        $m=[];
        foreach(['label','type','article','thickness','hex','note'] as $k) $m[$k]=studioText($k,$k==='note'?1500:120);
        if (($id!=='' && !isset(materials()[$id])) || !$m['label'] || !preg_match('/^#[0-9a-f]{6}$/iD',$m['hex'])) throw new InvalidArgumentException('Sprawdź nazwę i kolor materiału.');
        $m['active']=input('active')==='1';
        $m['photo']=libraryChoice('texture');
        $db->prepare('INSERT OR REPLACE INTO materials VALUES(?,?)')->execute([$id===''?null:$id,json_encode($m,JSON_THROW_ON_ERROR)]);
        return 'materials';
    }
    $data=['headline'=>studioText('headline',250),'collection_title'=>studioText('collection_title',180),'intro'=>studioText('intro',400),'video'=>input('video')==='1'?'1':'0'];
    $video=input('movie');
    if ($video!=='' && !preg_match('~^/assets/video/[a-zA-Z0-9_-]+\.mp4$~D',$video)) throw new InvalidArgumentException('Podaj ścieżkę /assets/video/nazwa.mp4.');
    if ($video!=='' && !is_file(ROOT.'/public'.$video)) throw new InvalidArgumentException('Nie znaleziono pliku MP4.');
    $data['movie']=$video?:'/assets/video/demo.mp4';

    $db->beginTransaction();
    try {
        $stmt=$db->prepare('INSERT OR REPLACE INTO site_settings VALUES (?,?)');
        foreach($data as $key=>$value) $stmt->execute([$key,$value]);
        $db->commit();
    } catch(Throwable $e) { $db->rollBack(); throw $e; }
    return 'homepage';
}
function libraryChoice(string $key): string {
    $v=input($key);
    if ($v!=='' && !in_array($v,mediaLibrary(),true)) throw new InvalidArgumentException('Wybierz dostępne zdjęcie.');
    return uploadImage($key.'_upload')??$v;
}
function coverUrl(): string { return '/assets/images/header.webp'; }
function studioLock() {
    $lock=fopen(storageDir().'/.studio.lock','c');
    if (!$lock || !flock($lock,LOCK_EX)) throw new RuntimeException('Storage lock unavailable');
    return $lock;
}

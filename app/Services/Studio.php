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
    $previousLeather=$p['extras']['leather']??[];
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
    // Temporarily unavailable materials have no price input in the editor.
    foreach ($p['materials'] as $id) {
        $key='material-'.$id;
        if (!$available[$id]['active'] && !array_key_exists('leather:'.$key,$extras) && isset($previousLeather[$key])) {
            $p['extras']['leather'][$key]=$previousLeather[$key];
        }
    }
    foreach (array_keys($p['extras']['leather']??[]) as $key) {
        if (preg_match('/^material-(\d+)$/D',$key,$match) && !in_array((int)$match[1],$p['materials'],true)) {
            unset($p['extras']['leather'][$key]);
        }
    }
    return $p;
}
function studioHistory(string $slug): array {
    $q=db()->prepare('SELECT * FROM revisions WHERE slug=? ORDER BY id DESC');
    $q->execute([$slug]);
    return $q->fetchAll(PDO::FETCH_ASSOC);
}
function usedMedia(): array {
    $used=[siteSetting('cover'),...jUsed()];
    foreach(catalog(true) as $p) array_push($used,$p['seoImage']??'',...modelImages($p));
    foreach(materials() as $m) $used[]=$m['photo'];
    foreach(db()->query('SELECT payload FROM revisions') as $r) {
        $p=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);
        array_push($used,$p['seoImage']??'',...modelImages($p));
    }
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
        if (!empty(product(input('slug'),true)['trashedAt'])) throw new InvalidArgumentException('Przywróć model z kosza.');
        unset($p['trashedAt']);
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

function studioUpload(bool $replace): string {
    $items=$_FILES['photos']??[];
    $count=is_array($items['name']??null)?count($items['name']):0;
    if (!$count || $count>12) throw new InvalidArgumentException('Wybierz od 1 do 12 zdjęć.');
    $original=input('media');
    if ($replace && ($count!==1 || input('confirm')!=='1' || !in_array($original,mediaLibrary(),true))) {
        throw new InvalidArgumentException('Sprawdź zdjęcie i potwierdź zamianę.');
    }
    $folder=storageDir().'/images/';
    $created=[];
    try {
        for ($i=0;$i<$count;$i++) {
            foreach (['name','type','tmp_name','error','size'] as $key) $_FILES['studio_photo'][$key]=$items[$key][$i]??null;
            $photo=uploadImage('studio_photo');
            if (!$photo) throw new InvalidArgumentException('Wybierz zdjęcie.');
            $created[]=$folder.basename($photo);
        }
        if (!$replace) return 'Dodano zdjęcia. Liczba plików: '.$count;
        $file=$folder.basename($original);
        $trash=storageDir().'/trash';
        if (!is_dir($trash) && !mkdir($trash,0700)) throw new RuntimeException('Trash unavailable');
        $backup=$trash.'/'.bin2hex(random_bytes(16)).'.webp';
        if (!copy($file,$backup) || !rename($created[0],$file)) throw new RuntimeException('Replacement failed');
        return 'Zdjęcie zastąpione we wszystkich miejscach. Poprzedni plik zachowano w koszu.';
    } catch (Throwable $e) {
        foreach ($created as $file) @unlink($file);
        throw $e;
    }
}

function studioMediaDetails(array $library,array $models,array $entries): array {
    $results=[]; $groups=[];
    foreach ($library as $url) {
        $path=storageDir().'/images/'.basename($url);
        $info=@getimagesize($path);
        $results[$url]=['dimensions'=>$info?($info[0].' × '.$info[1]):'—','size'=>ceil(filesize($path)/1024),'uses'=>[]];
        $groups[filesize($path)][]=$url;
    }
    foreach ($groups as $urls) {
        if (count($urls)<2) continue;
        $byHash=[];
        foreach ($urls as $url) $byHash[hash_file('sha256',storageDir().'/images/'.basename($url))][]=$url;
        foreach ($byHash as $same) if (count($same)>1) foreach ($same as $url) $results[$url]['copies']=count($same);
    }
    $record=static function(array $fields,string $name) use (&$results) {
        array_walk_recursive($fields,static function($url) use (&$results,$name) {
            if (is_string($url) && isset($results[$url])) $results[$url]['uses'][$name]=true;
        });
    };
    foreach ($models as $model) $record([$model['seoImage']??'',...modelImages($model)],'Model · '.$model['name']);
    foreach (materials() as $m) $record([$m['photo']],'Materiał · '.$m['label']);
    foreach ($entries as $post) $record($post,(!empty($post['trashedAt'])?'Kosz · ':'Dziennik · ').$post['title']);
    $record([siteSetting('cover')],'Strona główna');
    foreach (['revisions','journal_revisions','journal_recovery'] as $table) {
        foreach(db()->query("SELECT payload FROM $table") as $row) {
            $record(json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR),'Historia lub kopia robocza');
        }
    }
    return $results;
}

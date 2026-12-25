<?php
declare(strict_types=1);
function catalog(bool $includeHidden = false): array {
    $data = json_decode(file_get_contents(ROOT . '/storage/data/products.json'), true, 512, JSON_THROW_ON_ERROR);
    $items=array_column($data,null,'slug');
    $dir=env('TUTEJSZY_STORAGE') ?: ROOT.'/storage/runtime';
    if (is_file($dir.'/orders.sqlite')) {
        foreach (db()->query('SELECT slug,payload,hidden FROM catalog_overrides')->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $payload=json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);
            // Old hide-only overrides used {} for seed models: preserve their seed data.
            $item=isset($payload['slug']) ? $payload : ($items[$row['slug']]??null);
            if (!$item) continue;
            $item['hidden']=(bool)$row['hidden'];
            $items[$row['slug']]=$item;
        }
    }
    // Only upgrade known seed photos. Preserve custom images and hidden flags.
    foreach(['classic-001'=>[0,1,'1575032617751-6ddec2089882'],'denim-001'=>[3,7,'1603636489554-1349abc8287c']] as $slug=>[$index,$archive,$photo]) {
        if (empty($items[$slug]['demo'])) continue;
        $old=$items[$slug]['image'];
        if ($old==='/assets/images/gallery/'.$archive.'.webp' || str_starts_with($old,'https://images.unsplash.com/photo-'.$photo.'?')) {
            $items[$slug]['image']=stock($index);
            $items[$slug]['images']=array_values(array_diff($items[$slug]['images']??[],[$old]));
        }
    }
    $items=array_values(array_filter($items,static fn(array $p): bool=>$includeHidden || empty($p['hidden'])));
    // Equal priorities retain the original catalogue order.
    usort($items,static fn(array $a,array $b): int=>($a['sort_order']??100)<=>($b['sort_order']??100));
    return $items;
}
function product(string $slug,bool $includeHidden=false): ?array {
    foreach (catalog($includeHidden) as $item) if ($item['slug'] === $slug) return $item;
    return null;
}
function availabilityLabels(): array {
    return ['made_to_order'=>'Na zamówienie','in_stock'=>'Dostępny','unavailable'=>'Chwilowo niedostępny'];
}
function modelAvailability(array $product): string {
    if (!empty($product['materials']) && !leatherColors($product)) return 'Brak dostępnej skóry';
    return availabilityLabels()[$product['availability']??'made_to_order']??availabilityLabels()['made_to_order'];
}
function modelOrderable(array $product): bool {
    return (empty($product['materials']) || leatherColors($product)) && empty($product['hidden']) && ($product['availability']??'made_to_order')!=='unavailable';
}
function modelImages(array $p): array {
    return array_values(array_unique(array_filter(array_merge([$p['image']],$p['images']??[]),static fn($image): bool=>is_string($image) && $image!=='')));
}
function beltLengthOptions(array $p): array {
    if (empty($p['belt_lengths'])) return ['80'=>'80 cm','90'=>'90 cm','100'=>'100 cm','110'=>'110 cm','custom'=>'Inna długość'];
    $options=[];
    foreach ($p['belt_lengths'] as $length) $options[(string)$length]=$length.' cm';
    return $options;
}
function parseBeltLengths(string $text): array {
    if ($text==='') return [];
    $parts=preg_split('/[\s,;]+/',$text,-1,PREG_SPLIT_NO_EMPTY);
    if (!$parts || count($parts)>30) throw new InvalidArgumentException('Podaj do 30 długości w cm.');
    $lengths=[];
    foreach ($parts as $part) {
        if (!preg_match('/^[0-9]{2,3}$/D',$part) || (int)$part<30 || (int)$part>250) throw new InvalidArgumentException('Długość paska: 30–250 cm, liczby całkowite.');
        $lengths[]=(int)$part;
    }
    $lengths=array_values(array_unique($lengths)); sort($lengths);
    return $lengths;
}
function modelLeadTime(array $p): string {
    $time=trim($p['lead_time']??'');
    return $time!=='' ? $time : workshopSettings()['lead_time'];
}
function modelSpecifications(array $p): array {
    $specs=[];
    if (!empty($p['leather_type'])) $specs['Rodzaj skóry']=$p['leather_type'];
    if (!empty($p['leather_article'])) $specs['Artykuł skóry']=$p['leather_article'];
    if ($p['category']==='paski') {
        if (isset($p['belt_thickness'])) $specs['Grubość skóry']=str_replace('.',',',(string)$p['belt_thickness']).' mm';
        if (!empty($p['belt_lengths'])) $specs['Dostępne długości']=implode(', ',$p['belt_lengths']).' cm';
    }
    foreach(FEATURES[$p['category']]??[] as $key=>$label) if (isset($p['features'][$key])) $specs[$label]=$p['features'][$key];
    return $specs;
}
function persistModel(array $p,bool $hidden): void {
    $previous=product($p['slug'],true);
    $pdo=db();
    $own=!$pdo->inTransaction();
    if ($own) $pdo->beginTransaction();
    try {
    if ($previous) {
        $pdo->prepare('INSERT INTO revisions(slug,stamp,payload) VALUES(?,?,?)')->execute([$p['slug'],gmdate('c'),json_encode($previous,JSON_THROW_ON_ERROR)]);
        $pdo->prepare('DELETE FROM revisions WHERE slug=? AND id NOT IN (SELECT id FROM revisions WHERE slug=? ORDER BY id DESC LIMIT 20)')->execute([$p['slug'],$p['slug']]);
    }
    unset($p['hidden']);
    db()->prepare('INSERT INTO catalog_overrides(slug,payload,hidden) VALUES (?,?,?) ON CONFLICT(slug) DO UPDATE SET payload=excluded.payload,hidden=excluded.hidden')
        ->execute([$p['slug'],json_encode($p,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$hidden?1:0]);
    if ($own) $pdo->commit();
    } catch(Throwable $e) { if ($own) $pdo->rollBack(); throw $e; }
}
function changeModelVisibility(string $slug,bool $hidden): void {
    $p=product($slug,true);
    if (!$p || !empty($p['trashedAt'])) throw new InvalidArgumentException('Nie znaleziono modelu.');
    $p['updated_at']=gmdate('c');
    persistModel($p,$hidden);
}
function duplicateModel(string $slug): string {
    $p=product($slug,true);
    if (!$p) throw new InvalidArgumentException('Nie znaleziono modelu.');
    $base=substr($slug,0,45).'-kopia'; $target=$base; $n=2;
    while(product($target,true)) $target=$base.'-'.$n++;
    $p['slug']=$target; $p['name']=preg_replace('/^(.{1,38}).*$/us','$1',$p['name']).' (kopia)';
    $p['updated_at']=gmdate('c');
    $p['new_arrival']=false; $p['featured']=false;
    persistModel($p,true);
    return $target;
}
function options(array $product): array {
    $common = [
        'leather'=>['label'=>'Kolor skóry','values'=>array_map(static fn(array $color): string=>$color['label'],leatherColors($product))],
        'thread'=>['label'=>'Kolor nici','values'=>['beige'=>'Beżowy','brown'=>'Brązowy','black'=>'Czarny','matching'=>'W kolorze skóry']],
        'hardware'=>['label'=>'Okucia','values'=>['brass'=>'Mosiądz','nickel'=>'Nikiel','black'=>'Czarne']]
    ];
    $common['size'] = $product['category'] === 'paski'
        ? ['label'=>'Długość paska','values'=>beltLengthOptions($product)]
        : ['label'=>'Rozmiar','values'=>['small'=>'Mały','standard'=>'Standardowy','large'=>'Duży']];
    return $common;
}
function configuration(array $product, array $values): array {
    $result = [];
    foreach (options($product) as $key=>$option) {
        $value = $values[$key] ?? null;
        if (!is_string($value) || !array_key_exists($value, $option['values'])) throw new InvalidArgumentException('Wybierz wszystkie dostępne opcje.');
        $result[$option['label']] = $option['values'][$value];
    }
    if ($product['category']==='paski' && $values['size']==='custom') {
        $length=$values['custom_length']??'';
        if (!is_string($length) || !preg_match('/^[0-9]{2,3}$/D',$length) || (int)$length<30 || (int)$length>250) {
            throw new InvalidArgumentException('Podaj długość paska w pełnych centymetrach od 30 do 250.');
        }
        $result['Długość paska']=(int)$length.' cm';
    }
    $personal = $values['personalization'] ?? '';
    if (!is_string($personal) || !textFits($personal,24) || preg_match('/[\x00-\x1F\x7F]/', $personal)) throw new InvalidArgumentException('Nieprawidłowa personalizacja (maks. 24 znaki).');
    $result['Personalizacja'] = trim($personal) !== '' ? trim($personal) : 'Brak';
    foreach(modelSpecifications($product) as $label=>$value) {
        if ($label==='Dostępne długości') continue;
        $result[$label==='Okucia' ? 'Okucia modelu' : $label]=$value;
    }

    $fees=0;
    foreach (['hardware','leather'] as $group) {
        $fees+=(int)round(100*($product['extras'][$group][$values[$group]]??0));
    }
    if (trim($personal)!=='') $fees+=(int)round(100*($product['extras']['personal']??0));
    $result['Cena bazowa']=modelPrice($product);
    if ($fees>0) {
        $result['Dopłaty']=number_format($fees/100,2,',',' ').' zł';
        if (isset($product['price']) && ($product['pricing']??'')!=='quote') {
            $total=(int)round(100*$product['price'])+$fees;
            $result['Razem']=modelPrice(array_replace($product,['price'=>$total/100]));
        }
    }
    $result['Czas realizacji']=modelLeadTime($product);
    return $result;
}

function archiveImages(): array {
    $images=[];
    for ($i=1;$i<=8;$i++) $images[]='/assets/images/gallery/'.$i.'.webp';
    foreach(array_keys(STOCK) as $i) $images[]=stock($i);
    return array_merge($images,mediaLibrary());
}
function uploadImage(string $field='photo'): ?string {
    $file=$_FILES[$field] ?? null;
    if (!$file || ($file['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE) return null;
    if (($file['error']??null)!==UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) || $file['size']>5*1024*1024) throw new InvalidArgumentException('Zdjęcie: maksymalnie 5 MB.');
    if (!function_exists('imagewebp') || !function_exists('imagecreatefromstring')) throw new InvalidArgumentException('Wymagane rozszerzenie GD z WebP.');
    $info=@getimagesize($file['tmp_name']);
    if (!$info || !in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true) || $info[0]*$info[1]>10000000) throw new InvalidArgumentException('Dozwolone: JPEG, PNG, WebP, maks. 10 megapikseli.');
    $source=@imagecreatefromstring(file_get_contents($file['tmp_name']));
    if (!$source) throw new InvalidArgumentException('Nie udało się odczytać obrazu.');
    $dir=storageDir().'/images';
    if (!is_dir($dir) && !mkdir($dir,0700,true) && !is_dir($dir)) throw new RuntimeException('Image storage unavailable');
    $name=bin2hex(random_bytes(16)).'.webp';
    $target=$dir.'/'.$name;
    if (!imagewebp($source,$target,85) || !is_file($target) || filesize($target)===0) { @unlink($target); throw new RuntimeException('Image conversion failed'); }
    chmod($target,0600);
    return '/media/'.$name;
}
function modelFingerprint(array $model): string {
    return hash('sha256',json_encode($model,JSON_THROW_ON_ERROR));
}
function saveModel(): void {
    $slug=input('slug'); $name=input('model_name'); $category=input('category'); $description=input('description');
    if (!preg_match('/^[a-z0-9][a-z0-9-]{0,59}$/D',$slug) || $name==='' || !textFits($name,80) || !isset(categories()[$category]) || $description==='' || !textFits($description,1000)) throw new InvalidArgumentException('Sprawdź identyfikator, nazwę, kategorię i opis.');
    $existing=product($slug,true);
    if (!empty($existing['trashedAt'])) throw new InvalidArgumentException('Przywróć model z kosza.');
    if (isset($_POST['new_model']) && input('new_model')==='1' && $existing) throw new InvalidArgumentException('Identyfikator modelu jest już zajęty.');
    // The controller holds studioLock through this check and persistModel.
    if (($existing && !hash_equals(modelFingerprint($existing),input('model_version'))) ||
        (!$existing && input('model_version')!=='')) {
        throw new InvalidArgumentException('Model zmieniono w innej karcie. Skopiuj poprawki i otwórz aktualną wersję.');
    }
    $image=input('image');
    $allowed=array_unique(array_merge(archiveImages(),$existing?modelImages($existing):[]));
    if (!in_array($image,$allowed,true)) throw new InvalidArgumentException('Wybierz zdjęcie.');
    $price=input('price');
    if ($price!=='' && (!preg_match('/^[0-9]{1,6}(?:[.,][0-9]{1,2})?$/D',$price) || (float)str_replace(',','.',$price)<=0)) throw new InvalidArgumentException('Nieprawidłowa cena.');
    $leather=isset($_POST['leather_palette']) ? parseLeatherColors($_POST['leather_standard']??[],input('leather_custom')) : ($existing['leather_colors']??[]);
    $payload=$existing??[];
    $payload=array_replace($payload,['leather_colors'=>$leather,'slug'=>$slug,'name'=>$name,'category'=>$category,'description'=>$description,'image'=>$image,'demo'=>$existing['demo']??true,'price'=>$price===''?null:(float)str_replace(',','.',$price),'updated_at'=>gmdate('c')]);
    if (isset($_POST['model_details'])) {
        $availability=input('availability'); $sort=input('sort_order'); $type=input('leather_type'); $article=input('leather_article');
        if (!in_array(input('visibility'),['visible','hidden'],true) || !isset(availabilityLabels()[$availability]) || !preg_match('/^[0-9]{1,4}$/D',$sort) || !textFits($type,80) || !textFits($article,60)) throw new InvalidArgumentException('Sprawdź dostępność, kolejność i dane skóry.');
        $payload=array_replace($payload,['availability'=>$availability,'sort_order'=>(int)$sort,'leather_type'=>$type,'leather_article'=>$article,'new_arrival'=>input('new_arrival')==='1','demo'=>input('demo')==='1']);
        if ($category==='paski') {
            $thickness=str_replace(',','.',input('belt_thickness'));
            if ($thickness!=='' && (!preg_match('/^[0-9]{1,2}(?:\.[0-9]{1,2})?$/D',$thickness) || (float)$thickness<0.5 || (float)$thickness>20)) throw new InvalidArgumentException('Grubość skóry: 0,5–20 mm.');
            $payload['belt_thickness']=$thickness===''?null:(float)$thickness;
            $payload['belt_lengths']=parseBeltLengths(input('belt_lengths'));
        } else { unset($payload['belt_thickness'],$payload['belt_lengths']); }
    }
    if (array_key_exists('model_lead_time',$_POST)) {
        $time=input('model_lead_time');
        if (!is_string($_POST['model_lead_time']) || !preg_match('/^[^\x00-\x1F\x7F]{0,80}$/uD',$time)) {
            throw new InvalidArgumentException('Czas realizacji: maksymalnie 80 znaków w jednym wierszu.');
        }
        $payload['lead_time']=$time;
    }
    if (isset($_POST['studio'])) $payload=studioOptions($payload);
    if (isset($_POST['seoTitle'])) {
        foreach (['seoTitle'=>90,'seoDescription'=>220,'imageAlt'=>180,'seoImage'=>250] as $key=>$limit) {
            $payload[$key]=input($key);
            if (!textFits($payload[$key],$limit)) throw new InvalidArgumentException('Sprawdź długość opisu zdjęcia i pól SEO.');
        }
        if ($payload['seoImage']!=='' && !in_array($payload['seoImage'],$allowed,true)) throw new InvalidArgumentException('Sprawdź zdjęcie do udostępniania.');
        $payload['noindex']=input('noindex')==='1';
    }
    $extra=[];
    if (isset($_POST['gallery_editor'])) {
        for ($i=1;$i<=7;$i++) {
            $selected=input('gallery_'.$i);
            if ($selected!=='' && !in_array($selected,$allowed,true)) throw new InvalidArgumentException('Nieprawidłowe zdjęcie w galerii.');
            $extra[$i]=$selected;
        }
    } else $extra=array_slice(array_values(array_diff($existing?modelImages($existing):[],[$existing['image']??''])),0,7);
    $created=[];
    try {
        $uploaded=uploadImage();
        if ($uploaded) { $created[]=$uploaded; $image=$uploaded; }
        if (isset($_POST['gallery_editor'])) {
            for ($i=1;$i<=7;$i++) {
                $uploaded=uploadImage('gallery_photo_'.$i);
                if ($uploaded) { $created[]=$uploaded; $extra[$i]=$uploaded; }
            }
        }
        $payload['image']=$image;
        $payload['images']=array_values(array_unique(array_filter(array_merge([$image],$extra))));
        // Keep hidden items hidden until the administrator explicitly publishes them.
        $hidden=isset($_POST['model_details'])?input('visibility')==='hidden':!empty($existing['hidden']);
        persistModel($payload,$hidden);
    } catch (Throwable $e) {
        foreach ($created as $url) @unlink(storageDir().'/images/'.basename($url));
        throw $e;
    }
}
function modelPrice(array $product): string {
    if (($product['pricing']??'')==='quote') return 'Wycena indywidualna';
    return isset($product['price']) ? (match($product['pricing']??'legacy'){'fixed'=>'','from'=>'Od ',default=>'Orientacyjnie od '}).number_format((float)$product['price'],2,',',' ').' zł' : 'Wycena indywidualna';
}

function updateSelectedModels(): void {
    $slugs=$_POST['selected']??[];
    $op=input('operation');
    if (!is_array($slugs) || !$slugs || !in_array($op,['show','hide','trash','recover',...array_keys(availabilityLabels())],true))
        throw new InvalidArgumentException('Zaznacz modele i wybierz działanie.');
    db()->beginTransaction();
    try {
        foreach ($slugs as $slug) {
            $p=is_string($slug)?product($slug,true):null;
            if (!$p || !empty($p['trashedAt'])!==($op==='recover')) throw new InvalidArgumentException('Odśwież listę modeli.');
            $hidden=!empty($p['hidden']);
            if ($op==='trash') $p['trashedAt']=time();
            if ($op==='recover') unset($p['trashedAt']);
            if (isset(availabilityLabels()[$op])) $p['availability']=$op;
            else $hidden=$op!=='show';
            $p['updated_at']=gmdate('c');
            persistModel($p,$hidden);
        }
        db()->commit();
    } catch (Throwable $ex) { db()->rollBack(); throw $ex; }
}

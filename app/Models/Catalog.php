<?php
declare(strict_types=1);
function catalog(): array {
    $data = json_decode(file_get_contents(ROOT . '/storage/data/products.json'), true, 512, JSON_THROW_ON_ERROR);
    $dir=env('TUTEJSZY_STORAGE') ?: ROOT.'/storage/runtime';
    if (!is_file($dir.'/orders.sqlite')) return $data;
    $items=array_column($data,null,'slug');
    foreach (db()->query('SELECT slug,payload,hidden FROM catalog_overrides')->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if ((int)$row['hidden']===1) unset($items[$row['slug']]);
        else $items[$row['slug']]=json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);
    }
    return array_values($items);
}
function product(string $slug): ?array {
    foreach (catalog() as $item) if ($item['slug'] === $slug) return $item;
    return null;
}
function options(array $product): array {
    $common = [
        'leather'=>['label'=>'Kolor skóry','values'=>array_map(static fn(array $color): string=>$color['label'],leatherColors($product))],
        'thread'=>['label'=>'Kolor nici','values'=>['beige'=>'Beżowy','brown'=>'Brązowy','black'=>'Czarny','matching'=>'W kolorze skóry']],
        'hardware'=>['label'=>'Okucia','values'=>['brass'=>'Mosiądz','nickel'=>'Nikiel','black'=>'Czarne']]
    ];
    $common['size'] = $product['category'] === 'paski'
        ? ['label'=>'Długość do uzgodnienia','values'=>['80'=>'80 cm','90'=>'90 cm','100'=>'100 cm','110'=>'110 cm','custom'=>'Inna (w uwagach)']]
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
    $personal = $values['personalization'] ?? '';
    if (!is_string($personal) || strlen($personal)>100 || preg_match('/[\x00-\x1F\x7F]/', $personal)) throw new InvalidArgumentException('Nieprawidłowa personalizacja (maks. 100 bajtów).');
    $result['Personalizacja'] = trim($personal) !== '' ? trim($personal) : 'Brak';
    return $result;
}

function archiveImages(): array {
    $images=[];
    for ($i=1;$i<=8;$i++) $images[]='/assets/images/gallery/'.$i.'.webp';
    return $images;
}
function uploadImage(): ?string {
    $file=$_FILES['photo'] ?? null;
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
function saveModel(): void {
    $slug=input('slug'); $name=input('model_name'); $category=input('category'); $description=input('description');
    if (!preg_match('/^[a-z0-9][a-z0-9-]{0,59}$/D',$slug) || $name==='' || strlen($name)>160 || !isset(categories()[$category]) || $description==='' || strlen($description)>3000) throw new InvalidArgumentException('Sprawdź identyfikator, nazwę, kategorię i opis.');
    $existing=product($slug);
    $image=input('image');
    $allowed=archiveImages();
    if ($existing) $allowed[]=$existing['image'];
    if (!in_array($image,$allowed,true)) throw new InvalidArgumentException('Wybierz zdjęcie.');
    $price=input('price');
    if ($price!=='' && (!preg_match('/^[0-9]{1,6}(?:[.,][0-9]{1,2})?$/D',$price) || (float)str_replace(',','.',$price)<=0)) throw new InvalidArgumentException('Nieprawidłowa cena.');
    $leather=isset($_POST['leather_palette']) ? parseLeatherColors($_POST['leather_standard']??[],input('leather_custom')) : ($existing['leather_colors']??[]);
    $uploaded=uploadImage();
    if ($uploaded) $image=$uploaded;
    $payload=['leather_colors'=>$leather,'slug'=>$slug,'name'=>$name,'category'=>$category,'description'=>$description,'image'=>$image,'demo'=>true,'price'=>$price===''?null:(float)str_replace(',','.',$price)];
    db()->prepare('INSERT INTO catalog_overrides(slug,payload,hidden) VALUES (?,?,0) ON CONFLICT(slug) DO UPDATE SET payload=excluded.payload,hidden=0')->execute([$slug,json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
}
function modelPrice(array $product): string {
    return isset($product['price']) ? 'Orientacyjnie od '.number_format((float)$product['price'],2,',',' ').' zł' : 'Wycena indywidualna';
}

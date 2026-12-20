<?php
declare(strict_types=1);
require __DIR__.'/../app/bootstrap.php';
function verify(bool $condition,string $message): void { if (!$condition) throw new RuntimeException($message); }
$seed=catalog();
verify(count($seed)===12,'catalog');
foreach(array_keys(categories()) as $category) {
    verify(count(array_filter($seed,fn($item)=>$item['category']===$category))===3,'demo count '.$category);
}
verify(count(array_unique(array_column($seed,'image')))===12,'distinct images');
foreach($seed as $item) {
    verify(!empty($item['demo']) && !empty($item['lead_time']) && !empty($item['features']),'demo fields');
    $info=getimagesize(ROOT.'/public'.$item['image']);
    verify($info && $info[2]===IMAGETYPE_WEBP && $info[0]===$info[1],'demo WebP '.$item['slug']);
}
verify(coverUrl()==='/assets/images/header.webp','original cover');
verify(product('unknown')===null,'unknown product');
$p=product('classic-001');
$values=['leather'=>'cognac','thread'=>'beige','hardware'=>'brass','size'=>'standard','personalization'=>'AB'];
verify(configuration($p,$values)['Personalizacja']==='AB','configuration');
try { configuration($p,array_replace($values,['size'=>'invalid'])); throw new RuntimeException('invalid value accepted'); } catch (InvalidArgumentException) {}
verify(isset(options(product('denim-001'))['size']['values']['100']),'belt size');
verify(e('<script>')==='&lt;script&gt;','escaping');
verify(modelPrice(['price'=>null])==='Wycena indywidualna','quote');
verify(str_contains(modelPrice(['price'=>690]),'690'),'indicative price');

verify(leatherColors($p)===defaultLeatherColors(),'legacy palette');
verify(leatherColors(['leather_colors'=>[]])===defaultLeatherColors(),'empty palette fallback');
$palette=parseLeatherColors(['black'],"Bordowy | #702C3C\nZielony | #123456");
verify(count($palette)===3 && isset($palette['black']) && !isset($palette['cognac']),'restricted palette');
$custom=array_diff_key($palette,defaultLeatherColors());
$key=array_key_first($custom);
verify($palette[$key]===['label'=>'Bordowy','hex'=>'#702c3c'],'custom color');
verify(parseLeatherColors([], '')===[],'reset palette');
$restricted=array_replace($p,['leather_colors'=>$palette]);
verify(configuration($restricted,array_replace($values,['leather'=>$key]))['Kolor skóry']==='Bordowy','custom configuration');
try { configuration($restricted,$values); throw new RuntimeException('unavailable leather accepted'); } catch (InvalidArgumentException) {}
foreach ([[['missing'],''],['black',''],[[], 'Bordowy | red'],[[], 'Bordowy | #123456 | extra'],[[], "\xff"]] as [$selection,$customText]) {
    try { parseLeatherColors($selection,$customText); throw new RuntimeException('invalid palette accepted'); } catch (InvalidArgumentException) {}
}
$client=clientDescription('Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/130.0 Mobile Safari/537.36');
verify($client['os']==='Android' && $client['browser']==='Chrome' && $client['device']==='Telefon (szac.)','login client detection');
verify(clientDescription('')['os']==='Nieznany','unknown client');

verify(parseBeltLengths('95, 85; 95 105')===[85,95,105],'length parsing');
verify(beltLengthOptions(['belt_lengths'=>[85,95]])===[85=>'85 cm',95=>'95 cm'],'explicit lengths');
foreach(['29','251','100.5','abc'] as $invalid) {
    try { parseBeltLengths($invalid); throw new RuntimeException('invalid length accepted'); } catch (InvalidArgumentException) {}
}
if (in_array('sqlite', PDO::getAvailableDrivers(), true)) {
    db()->prepare("INSERT INTO catalog_overrides (slug,payload,hidden) VALUES (?,?,1)")->execute(['classic-001','{}']);
    verify(product('classic-001')===null && product('classic-001',true)['name']===$p['name'],'legacy hidden seed');
    changeModelVisibility('classic-001',false);
    verify(product('classic-001')['name']===$p['name'],'restore seed model');
    db()->exec("DELETE FROM catalog_overrides");
}
echo "Smoke tests passed\n";

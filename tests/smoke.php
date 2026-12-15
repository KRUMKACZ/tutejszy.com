<?php
declare(strict_types=1);
require __DIR__.'/../app/bootstrap.php';
function verify(bool $condition,string $message): void { if (!$condition) throw new RuntimeException($message); }
verify(count(catalog())===2,'catalog');
verify(product('unknown')===null,'unknown product');
$p=product('classic-001');
$values=['leather'=>'cognac','thread'=>'beige','hardware'=>'brass','size'=>'standard','personalization'=>'AB'];
verify(configuration($p,$values)['Personalizacja']==='AB','configuration');
try { configuration($p,array_replace($values,['size'=>'invalid'])); throw new RuntimeException('invalid value accepted'); } catch (InvalidArgumentException) {}
verify(isset(options(product('denim-001'))['size']['values']['100']),'belt size');
verify(e('<script>')==='&lt;script&gt;','escaping');
verify(modelPrice(['price'=>null])==='Wycena indywidualna','quote');
verify(str_contains(modelPrice(['price'=>690]),'690'),'indicative price');
echo "Smoke tests passed\n";

<?php
declare(strict_types=1);
// Run against a local test server with temporary storage and fictional credentials only.
$base='http://127.0.0.1:8080';
$cookie='';
function req(string $path,int $expected,array $post=[]): string {
    global $base,$cookie;
    $headers=['Cookie: '.$cookie];
    if($post) $headers[]='Content-Type: application/x-www-form-urlencoded';
    $body=file_get_contents($base.$path,false,stream_context_create(['http'=>['method'=>$post?'POST':'GET','header'=>implode("\r\n",$headers),'content'=>http_build_query($post),'ignore_errors'=>true,'follow_location'=>0,'timeout'=>5]]));
    $status=(int)explode(' ',$http_response_header[0]??'')[1];
    if($status!==$expected) throw new RuntimeException("$path expected $expected got $status");
    foreach($http_response_header as $line) if(str_starts_with(strtolower($line),'set-cookie:')) $cookie=explode(';',trim(substr($line,11)))[0];
    return $body;
}
function has(string $body,string $needle): void { if(!str_contains($body,$needle)) throw new RuntimeException('Missing: '.$needle); }
function token(string $body): string { if(!preg_match('/name="csrf" value="([a-f0-9]{64})"/',$body,$m)) throw new RuntimeException('Missing CSRF'); return $m[1]; }
has(req('/',200),'TUTEJSZY');
has(req('/katalog/',200),'Classic 01');
has(req('/katalog/paski/',200),'Denim 01');
has(req('/katalog/portfele/',200),'w przygotowaniu');
req('/produkt/unknown/',404);
req('/storage/data/products.json',404);
req('/app/bootstrap.php',404);
req('/assets/images/gallery/1.webp',200);
$csrf=token(req('/konfigurator/classic-001/',200));
$values=['csrf'=>$csrf,'action'=>'preview','leather'=>'cognac','thread'=>'beige','hardware'=>'brass','size'=>'standard','personalization'=>'AB'];
has(req('/konfigurator/classic-001/',200,$values),'Podsumowanie');
req('/konfigurator/classic-001/',422,array_replace($values,['size'=>'invalid']));
req('/konfigurator/classic-001/',422,array_replace($values,['csrf'=>'invalid']));
$send=array_replace($values,['action'=>'send','name'=>'Test user','email'=>'test@example.invalid','privacy'=>'1']);
req('/konfigurator/classic-001/',303,$send);
has(req('/potwierdzenie/',200),'Numer zapytania');
req('/konfigurator/classic-001/',422,$send);
$login=req('/admin/',200);
has($login,'Witaj w pracowni.');
has($login,'/assets/css/admin.css');
$csrf=token($login);
req('/admin/',303,['action'=>'login','csrf'=>$csrf,'password'=>'local-test-only']);
$page=req('/admin/',200);
has($page,'test@example.invalid');
has($page,'Widoczne modele');
has($page,'data-filter-item');
if(!preg_match('/name="id" value="([a-f0-9]{16})"/',$page,$m)) throw new RuntimeException('Order id missing');
$id=$m[1]; $csrf=token($page);
req('/admin/',303,['csrf'=>$csrf,'action'=>'status','id'=>$id,'status'=>'ready']);
$updated=req('/admin/',200);
has($updated,'value="ready" selected');
has($updated,'Status zapytania został zapisany.');
req('/admin/',303,['csrf'=>$csrf,'action'=>'save-model','slug'=>'test-model','model_name'=>'Test model','category'=>'paski','description'=>'Test only','image'=>'/assets/images/gallery/7.webp','price'=>'100']);
has(req('/produkt/test-model/',200),'Test model');
req('/admin/',303,['csrf'=>$csrf,'action'=>'hide-model','slug'=>'test-model']);
req('/produkt/test-model/',404);
req('/admin/',303,['csrf'=>$csrf,'action'=>'delete','id'=>$id]);
has(req('/admin/',200),'Brak zapytań.');
req('/admin/',303,['csrf'=>$csrf,'action'=>'logout']);
has(req('/admin/',200),'Zaloguj');
echo "HTTP tests passed\n";

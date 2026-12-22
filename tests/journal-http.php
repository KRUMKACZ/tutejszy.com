<?php
declare(strict_types=1);
// Included only by the isolated HTTP suite.
$journalTest=static function(string $token): void {
    global $cookie;
    $authCookie=$cookie;
    $cookie='';
    $guestToken=token(req('/admin/',200));
    req('/admin/',403,['csrf'=>$guestToken,'action'=>'journal-save']);
    req('/dziennik/jak-dbac-o-skore-naturalna/',404);
    $cookie=$authCookie;
    has(req('/admin/?preview=journal&id=1',200),'Podgląd administratora');
    $entry=json_decode(file_get_contents(__DIR__.'/../storage/data/journal.json'),true)[0];
    $entry['title']='Wpis testowy';
    $entry['slug']='wpis-testowy';
    $entry['state']='published';
    $entry['blocks'][]=['type'=>'text','text'=>'<script>bad()</script> **test**'];
    $submit=static function(array $entry,int $id,int $version,int $code=200,string $action='journal-save') use ($token): array {
        return json_decode(req('/admin/',$code,['action'=>$action,'csrf'=>$token,'id'=>$id,'version'=>$version,'data'=>json_encode($entry)]),true,512,JSON_THROW_ON_ERROR);
    };
    $id=$submit($entry,0,0)['id'];
    has(req('/dziennik/',200),'Wpis testowy');
    has(req('/dziennik/kategoria/pielegnacja-skory/',200),'Wpis testowy');
    has(req('/',200),'Wpis testowy');
    has(req('/produkt/classic-001/',200),'Wpis testowy');
    has(req('/sitemap.xml',200),'/dziennik/wpis-testowy/');
    $html=req('/dziennik/wpis-testowy/',200);
    has($html,'&lt;script&gt;bad()&lt;/script&gt;');
    has($html,'<strong>test</strong>');
    $entry['title']='Kopia robocza';
    $submit($entry,$id,1,200,'journal-auto');
    has(req('/dziennik/wpis-testowy/',200),'Wpis testowy');
    $entry['slug']='nowy-adres';
    $submit($entry,$id,1);
    req('/dziennik/wpis-testowy/',301);
    $submit($entry,$id,1,422);
    $history=json_decode(req('/admin/',200,['csrf'=>$token,'action'=>'journal-history','id'=>$id]),true);
    if(count($history['history'])!==1) throw new RuntimeException('Journal revision count');
    $entry['when']='2099-12-01T10:00';
    $entry['state']='scheduled';
    $submit($entry,$id,2);
    req('/dziennik/nowy-adres/',404);
    $entry['state']='archive';
    $submit($entry,$id,3);
    req('/dziennik/nowy-adres/',404);
};
$journalTest($journalToken);

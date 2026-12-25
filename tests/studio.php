<?php
declare(strict_types=1);
require __DIR__.'/../app/bootstrap.php';
function expectStudio(bool $ok): void {
    if (!$ok) throw new RuntimeException('Studio test failed at '.debug_backtrace()[0]['line']);
}
$_POST=['label'=>'Mahoniowa','active'=>'1','hex'=>'#753101','thickness'=>'3 mm','note'=>'private'];
studioAction('material');
$id=array_key_first(materials());
$_POST=['studio'=>'1','slug'=>'studio-check','model_name'=>'Studio','description'=>'Studio','category'=>'paski','price'=>'300','image'=>stock(0),'pricing'=>'fixed','rank'=>'2','featured'=>'1','materials'=>[(string)$id],'spec_width'=>'35','model_lead_time'=>'7 dni','extras'=>['leather:material-'.$id=>'12,50']];
$editModel=$_POST;
saveModel();
$p=product('studio-check');
expectStudio(modelPrice($p)==='300,00 zł' && $p['featured'] && in_array('35',modelSpecifications($p),true));
$saved=configuration($p,['leather'=>'material-'.$id,'hardware'=>'brass','thread'=>'black','size'=>'100']);
expectStudio($saved['Czas realizacji']==='7 dni');
expectStudio(count(leatherColors($p))===1 && !str_contains(json_encode(leatherColors($p)),'private'));
$_POST=['id'=>(string)$id,'label'=>'Mahoniowa','hex'=>'#753101'];
studioAction('material');
expectStudio(!modelOrderable($p) && !leatherColors($p));
$_POST=$editModel;
unset($_POST['extras']);
saveModel();
$p=product('studio-check');
expectStudio($p['extras']['leather']['material-'.$id]===12.5);
$_POST['extras']=['leather:material-'.$id=>''];
expectStudio(empty(studioOptions($p)['extras']['leather']));
$_POST['materials']=[];
$_POST['extras']=['leather:material-'.$id=>'12.50'];
expectStudio(empty(studioOptions($p)['extras']['leather']));
changeModelVisibility('studio-check',true);
$_POST=['slug'=>'studio-check','revision'=>(string)studioHistory('studio-check')[0]['id']];
studioAction('revision');
expectStudio(product('studio-check')!==null);
changeModelVisibility('studio-check',true);
$_POST = ['pricing'=>'quote', 'rank'=>'0', 'spec_portfele_dimensions'=>'12 x 9', 'spec_torby_dimensions'=>'40 x 30'];
$wallet = studioOptions(['category'=>'portfele']);
expectStudio($wallet['features']['dimensions'] === '12 x 9');
echo "Studio checks passed\n";

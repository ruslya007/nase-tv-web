<?php
/* Naše TV – počítadlo svědomí: kolik zpráv za den patřilo k „vysokým cílům“ a kolik ostatním skupinám.
   Třídění je ORIENTAČNÍ (klíčová slova v titulku a textu), ne redakční hodnocení. Počítá jen vysílané příspěvky. Nic o divácích.
   ?a=dnes (výchozí) veřejné: dnešní součty, posledních 14 dní, skupiny. */
date_default_timezone_set('Europe/Prague');
const GUARD="<?php http_response_code(404);exit;?>\n";
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: public, max-age=60');
$D=__DIR__.'/../data/svedomi'; if(!is_dir($D))@mkdir($D,0755,true);
$IDX=__DIR__.'/../data/vysilani/index.json.php';
/* vysoké cíle: skupina => [název, klíčová slova] */
$GOALS=[
 'demokracie'=>['Obrana demokracie a svobod',['demokrac','svobod','lidská práva','lidských práv','právní stát','ústavní soud','volby','volební','korupc','nezávislost soud','svoboda slova','cenzur','disident','občanská společnost','transparent']],
 'bezpecnost'=>['Obrana a bezpečnost lidí',['obran','armád','nato','bezpečnost','agres','válk','okupac','mír','varován','krizov','záchran','hasič','policie']],
 'zdravi'=>['Zdraví a pomoc lidem',['zdrav','nemocnic','očkován','prevenc','léčb','charit','pomoc','sbírka','dobrovol','senior','péče']],
 'priroda'=>['Příroda a udržitelnost',['klima','životní prostřed','ekolog','příroda','ochrana přírod','odpad','obnoviteln','sucho','povodn']],
 'veda'=>['Věda a vzdělání',['věd','výzkum','univerzit','škol','vzděláv','objev','technolog']],
];
$OTHER=['kultura'=>'Kultura','film'=>'Film a kino','show'=>'Show-byznys','sport'=>'Sport','ekonomika'=>'Ekonomika','pocasi'=>'Počasí','domaci'=>'Domácí (ostatní)','zahranici'=>'Zahraničí (ostatní)','region'=>'Region (ostatní)','zdravi'=>'Zdraví (ostatní)','ostatni'=>'Ostatní'];
function rdj($f){if(!is_file($f))return [];$j=json_decode(substr((string)file_get_contents($f),strlen(GUARD)),true);return is_array($j)?$j:[];}
function low($s){return function_exists('mb_strtolower')?mb_strtolower($s,'UTF-8'):strtolower($s);}
function classify($it){global $GOALS;$s=low(($it['title']??'').' '.($it['text']??''));
  foreach($GOALS as $k=>$g)foreach($g[1] as $w)if(strpos($s,$w)!==false)return $k;return null;}
$idx=rdj($IDX);$days=[];
foreach(($idx['items']??[]) as $it){$d=date('Y-m-d',(int)($it['ts']??0));$g=classify($it);
  $k=$g?:('o_'.($it['c']??'ostatni'));$days[$d][$k]=($days[$d][$k]??0)+1;}
/* uložená historie přežije vypršení starých příspěvků (zachová větší hodnotu) */
$f="$D/historie.json.php";$H=rdj($f);$ch=false;
foreach($days as $d=>$c){foreach($c as $k=>$n){if(($H[$d][$k]??0)<$n){$H[$d][$k]=$n;$ch=true;}}}
$cut=date('Y-m-d',time()-400*86400);foreach(array_keys($H) as $d)if($d<$cut){unset($H[$d]);$ch=true;}
if($ch){$t=$f.'.t'.getmypid();file_put_contents($t,GUARD.json_encode($H,JSON_UNESCAPED_UNICODE),LOCK_EX);rename($t,$f);}
krsort($H);$today=date('Y-m-d');
function sumDay($c){global $GOALS;$g=0;$o=0;foreach($c as $k=>$n){if(isset($GOALS[$k]))$g+=$n;else $o+=$n;}return ['cile'=>$g,'ostatni'=>$o,'celkem'=>$g+$o];}
$hist=[];foreach(array_slice($H,0,14,true) as $d=>$c){$hist[]=['d'=>$d]+sumDay($c)+['skupiny'=>$c];}
echo json_encode(['ok'=>true,'dnes'=>['d'=>$today]+sumDay($H[$today]??[])+['skupiny'=>$H[$today]??new stdClass],
 'historie'=>$hist,'cile'=>array_map(function($g){return $g[0];},$GOALS),'ostatni'=>$OTHER,
 'pozn'=>'Orientační třídění podle klíčových slov. Zpráva se počítá do první odpovídající skupiny „vysokých cílů“, jinak podle rubriky.'],JSON_UNESCAPED_UNICODE);

<?php
/* Naše TV – skutečný rozpočet: náklady a došlé příspěvky (zadává studio, veřejnost jen čte)
   ?a=cti            veřejné
   ?a=uloz  POST     studio – {akce: cil|naklad|dar|smaz, ...}  */
date_default_timezone_set('Europe/Prague');
const GUARD="<?php http_response_code(404);exit;?>\n";
$D=__DIR__.'/../data/rozpocet';if(!is_dir($D))@mkdir($D,0755,true);$F="$D/rozpocet.json.php";
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Robots-Tag: noindex');
function out($a){echo json_encode($a,JSON_UNESCAPED_UNICODE);exit;}
function rd($F){if(!is_file($F))return null;$j=json_decode(substr((string)file_get_contents($F),strlen(GUARD)),true);return is_array($j)?$j:null;}
function wr($F,$a){$t=$F.'.t'.getmypid();file_put_contents($t,GUARD.json_encode($a,JSON_UNESCAPED_UNICODE),LOCK_EX);rename($t,$F);}
function clean($s,$m){return mb_substr(trim(preg_replace('/\s+/u',' ',strip_tags((string)$s))),0,$m,'UTF-8');}
function load($F){$r=rd($F);if($r)return $r;$d=date('Y-m-d');return ['cil'=>0,'naklady'=>[['id'=>'n1','d'=>$d,'l'=>'Doména a hosting','a'=>10],['id'=>'n2','d'=>$d,'l'=>'Claude AI (vývoj a provoz)','a'=>500]],'dary'=>[]];}
function view($r){$nk=array_sum(array_column($r['naklady'],'a'));$have=array_sum(array_column($r['dary'],'a'));$need=max((int)$r['cil'],$nk);
  $dd=$r['dary'];usort($dd,function($a,$b){return strcmp($b['d'],$a['d']);});
  return ['ok'=>true,'need'=>$need,'costs'=>$nk,'have'=>$have,'donors'=>count($dd),'cil'=>(int)$r['cil'],'naklady'=>array_values($r['naklady']),'dary'=>array_slice($dd,0,30)];}
$a=(string)($_GET['a']??'cti');
if($a==='cti')out(view(load($F)));
if($a==='uloz'){
  session_start();$ok=!empty($_SESSION['ntv_ok']);session_write_close();if(!$ok)out(['ok'=>false,'error'=>'Jen pro studio.']);
  $b=json_decode((string)file_get_contents('php://input'),true);if(!is_array($b))out(['ok'=>false,'error'=>'Chybná data.']);
  $lk=fopen("$D/lock",'c');flock($lk,LOCK_EX);$r=load($F);$ak=(string)($b['akce']??'');$id=substr(sha1(uniqid('',true)),0,8);
  if($ak==='cil')$r['cil']=max(0,min(10000000,(int)($b['castka']??0)));
  elseif($ak==='naklad'){$l=clean($b['popis']??'',80);$c=(int)round((float)($b['castka']??0));if($l===''||$c<=0||$c>10000000)out(['ok'=>false,'error'=>'Doplňte popis a kladnou částku.']);
    $r['naklady'][]=['id'=>$id,'d'=>preg_match('/^\d{4}-\d{2}-\d{2}$/',(string)($b['datum']??''))?$b['datum']:date('Y-m-d'),'l'=>$l,'a'=>$c];}
  elseif($ak==='dar'){$c=(int)round((float)($b['castka']??0));if($c<=0||$c>10000000)out(['ok'=>false,'error'=>'Doplňte kladnou částku.']);
    $w=clean($b['kdo']??'',40);$r['dary'][]=['id'=>$id,'d'=>preg_match('/^\d{4}-\d{2}-\d{2}$/',(string)($b['datum']??''))?$b['datum']:date('Y-m-d'),'w'=>$w!==''?$w:'Anonymní dárce','a'=>$c];}
  elseif($ak==='smaz'){$x=(string)($b['id']??'');$r['naklady']=array_values(array_filter($r['naklady'],function($i)use($x){return $i['id']!==$x;}));$r['dary']=array_values(array_filter($r['dary'],function($i)use($x){return $i['id']!==$x;}));}
  else{flock($lk,LOCK_UN);out(['ok'=>false,'error'=>'Neznámá akce.']);}
  wr($F,$r);flock($lk,LOCK_UN);fclose($lk);out(view($r));
}
out(['ok'=>false,'error'=>'Neznámá akce.']);

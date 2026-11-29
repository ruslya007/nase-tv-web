<?php
/* Naše TV – vlastní počítadlo diváků (bez cookies, bez IP adres, bez cizích služeb)
   ?a=hb     veřejné – "tep" z přehrávače každých 30 s: s=náhodný token jen v paměti stránky, w=1 když diváka vysílání právě běží,
             r=kraj (jen po souhlasu), d=m|t|d typ zařízení, h=1 první tep po načtení stránky (započítá návštěvu)
             odpověď: kolik lidí je právě na webu / sleduje vysílání, návštěv dnes a celkem
   ?a=bye    veřejné – odchod (sendBeacon)
   ?a=prehled  studio – statistika sledovanosti
   Co se ukládá: náhodný token na 90 s (pak zmizí), souhrnné denní součty. Nic, co by identifikovalo člověka.
   Bez uložení čehokoli v zařízení diváka se nevyžaduje souhlas s cookies. Návštěva = jedno načtení stránky.  */
date_default_timezone_set('Europe/Prague');
const GUARD="<?php http_response_code(404);exit;?>\n";
const LIVE_SEC=90, SHARDS=16, SHARD_MAX=4000, REFRESH=12;
$D=__DIR__.'/../data/pocet'; if(!is_dir($D))@mkdir($D,0755,true);
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Robots-Tag: noindex');
function out($a){echo json_encode($a,JSON_UNESCAPED_UNICODE);exit;}
function rdj($f){if(!is_file($f))return [];$j=json_decode(substr((string)file_get_contents($f),strlen(GUARD)),true);return is_array($j)?$j:[];}
function wrj($f,$a){$t=$f.'.t'.getmypid();file_put_contents($t,GUARD.json_encode($a,JSON_UNESCAPED_UNICODE),LOCK_EX);rename($t,$f);}
function locked($f,$fn,$nb=false){$h=fopen($f,'c');if(!$h)return null;if(!flock($h,$nb?LOCK_EX|LOCK_NB:LOCK_EX)){fclose($h);return null;}$r=$fn();flock($h,LOCK_UN);fclose($h);return $r;}
function sfile($i){global $D;return "$D/live-".dechex($i).'.json.php';}
function mfile($ym){global $D;return "$D/stat-$ym.json.php";}
function addStat($fn){global $D;locked("$D/stat.lock",function()use($fn){$ym=date('Y-m');$f=mfile($ym);$s=rdj($f);$d=date('Y-m-d');if(!isset($s['d'][$d]))$s['d'][$d]=['v'=>0,'sec'=>0,'peak'=>0,'pt'=>'','h'=>[],'reg'=>[],'dev'=>[]];$fn($s['d'][$d],$s);wrj($f,$s);});}
function totals(){global $D;return rdj("$D/total.json.php");}

/* přepočet: sečte shardy, uloží špičku, přičte sledovací vteřiny do denní statistiky (volá se nejvýš jednou za REFRESH s) */
function refresh(){global $D;$now=time();$on=0;$wa=0;$regs=[];$acc=['sec'=>0,'reg'=>[],'dev'=>[]];
  for($i=0;$i<SHARDS;$i++){locked(sfile($i),function()use($i,$now,&$on,&$wa,&$regs,&$acc){$f=sfile($i);$s=rdj($f);if(!$s)return;$T=$s['t']??[];
    foreach($T as $k=>$v){if($v[0]<$now-LIVE_SEC){unset($T[$k]);continue;}$on++;if($v[1]){$wa++;if($v[2])$regs[$v[2]]=($regs[$v[2]]??0)+1;}}
    $a=$s['a']??[];$acc['sec']+=$a['sec']??0;foreach(($a['reg']??[])as$r=>$x)$acc['reg'][$r]=($acc['reg'][$r]??0)+$x;foreach(($a['dev']??[])as$r=>$x)$acc['dev'][$r]=($acc['dev'][$r]??0)+$x;
    $s['t']=$T;$s['a']=[];wrj($f,$s);});}
  addStat(function(&$d)use($on,$wa,$acc){$d['sec']+=$acc['sec'];foreach($acc['reg']as$r=>$x)$d['reg'][$r]=($d['reg'][$r]??0)+$x;foreach($acc['dev']as$r=>$x)$d['dev'][$r]=($d['dev'][$r]??0)+$x;
    if($wa>$d['peak']){$d['peak']=$wa;$d['pt']=date('H:i');}$h=date('H');if($wa>($d['h'][$h]??0))$d['h'][$h]=$wa;});
  $c=['t'=>time(),'online'=>$on,'watching'=>$wa];wrj("$D/count.json.php",$c);return $c;}
function counts(){global $D;$c=rdj("$D/count.json.php");
  if(!$c||($c['t']??0)<time()-REFRESH){$r=locked("$D/refresh.lock",function(){return refresh();},true);if($r)$c=$r;}
  $s=rdj(mfile(date('Y-m')));$today=$s['d'][date('Y-m-d')]['v']??0;$tot=totals();
  return ['ok'=>true,'online'=>(int)($c['online']??0),'watching'=>(int)($c['watching']??0),'today'=>(int)$today,'total'=>(int)($tot['v']??0)+0,'since'=>$tot['od']??null];}

$a=(string)($_GET['a']??'hb');
if($a==='hb'||$a==='bye'){
  $ua=(string)($_SERVER['HTTP_USER_AGENT']??'');
  $bot=($ua===''||preg_match('/bot|crawl|spider|slurp|headless|lighthouse|pagespeed|curl|wget|python|monitor|preview|fetch|scan|check/i',$ua));
  $tok=(string)($_GET['s']??'');
  if(!$bot&&preg_match('/^[A-Za-z0-9]{10,24}$/',$tok)){
    $i=hexdec(substr(md5($tok),0,1))%SHARDS;$now=time();$w=!empty($_GET['w'])&&$a==='hb'?1:0;
    $r=strtoupper(preg_replace('/[^A-Za-z]/','',(string)($_GET['r']??'')));$r=strlen($r)<=4?$r:'';
    $dv=in_array($_GET['d']??'',['m','t','d'],true)?$_GET['d']:'d';$first=!empty($_GET['h'])&&$a==='hb';$isNew=false;
    locked(sfile($i),function()use($i,$tok,$now,$w,$r,$dv,$a,&$isNew){$f=sfile($i);$s=rdj($f);$T=$s['t']??[];
      foreach($T as $k=>$v)if($v[0]<$now-LIVE_SEC)unset($T[$k]);
      if($a==='bye'){unset($T[$tok]);}
      else{$old=$T[$tok]??null;$isNew=!$old;if(!$old&&count($T)>=SHARD_MAX){$s['t']=$T;return;}
        if($old&&$w){$dt=min(45,max(0,$now-$old[0]));$s['a']['sec']=($s['a']['sec']??0)+$dt;if($r)$s['a']['reg'][$r]=($s['a']['reg'][$r]??0)+$dt;$s['a']['dev'][$dv]=($s['a']['dev'][$dv]??0)+$dt;}
        $T[$tok]=[$now,$w,$r,$dv];}
      $s['t']=$T;wrj($f,$s);});
    if($first&&$isNew){locked("$D/total.lock",function()use($D){$t=totals();$t['v']=($t['v']??0)+1;if(empty($t['od']))$t['od']=date('Y-m-d');wrj("$D/total.json.php",$t);});
      addStat(function(&$d){$d['v']++;});}
  }
  out(counts());
}
if($a==='prehled'){
  session_start();$ok=!empty($_SESSION['ntv_ok']);session_write_close();if(!$ok)out(['ok'=>false,'error'=>'Jen pro studio.']);
  $c=counts();$days=[];foreach(glob("$D/stat-*.json.php")as$f){foreach((rdj($f)['d']??[])as$k=>$v)$days[$k]=$v;}krsort($days);
  $L=array_slice($days,0,30,true);$sum=function($n)use($days){$r=['v'=>0,'min'=>0,'peak'=>0];foreach(array_slice($days,0,$n,true)as$v){$r['v']+=$v['v'];$r['min']+=round($v['sec']/60);$r['peak']=max($r['peak'],$v['peak']);}return $r;};
  $reg=[];$dev=[];foreach($L as$v){foreach($v['reg']as$k=>$x)$reg[$k]=($reg[$k]??0)+round($x/60);foreach($v['dev']as$k=>$x)$dev[$k]=($dev[$k]??0)+round($x/60);}arsort($reg);
  $td=$days[date('Y-m-d')]??null;
  out(['ok'=>true,'now'=>$c,'den'=>$sum(1),'tyden'=>$sum(7),'mesic'=>$sum(30),'hodiny'=>$td['h']??new stdClass(),'regiony'=>array_slice($reg,0,16,true),'zarizeni'=>$dev,
       'dny'=>array_map(function($v){return ['v'=>$v['v'],'min'=>round($v['sec']/60),'peak'=>$v['peak']];},array_slice($L,0,30,true))]);
}
out(['ok'=>false,'error'=>'Neznámá akce.']);

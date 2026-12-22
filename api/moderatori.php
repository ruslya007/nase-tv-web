<?php
/* Naše TV – jediný seznam moderátorů (assets/moderatori.json).
   Jako skript na stránce vrátí window.NTV_MODERATORI; ostatní PHP si odtud berou funkce. */
function moderatori(){static $m=null;
  if($m===null){$j=json_decode((string)@file_get_contents(__DIR__.'/../assets/moderatori.json'),true);
    $m=array_values(array_filter((array)($j['moderatori']??[]),function($x){return is_array($x)&&preg_match('/^[a-z][a-z0-9]{1,19}$/',(string)($x['id']??''))&&!empty($x['name']);}));
    /* neaktivní: stav určuje složka, ve které soubor leží */
    foreach(['specialni-projekty','dovolena','propusteni'] as $s)foreach(glob(__DIR__."/../assets/moderatori/neaktivni/$s/*.json")?:[] as $f){
      $x=json_decode((string)@file_get_contents($f),true);
      if(!is_array($x)||!preg_match('/^[a-z][a-z0-9]{1,19}$/',(string)($x['id']??''))||empty($x['name'])||in_array($x['id'],array_column($m,'id'),true))continue;
      $x['stav']=$s;$m[]=$x;}}
  return $m;}
function moderator_mimo($x){return in_array($x['stav']??'',['dovolena','propusteni'],true);}
function video_hosts(){return array_column(array_filter(moderatori(),function($x){return !empty($x['vyroba'])&&!moderator_mimo($x);}),'id');}
/* 2.75: téma zprávy rozhoduje o moderátorovi (např. biatlon → Sindre, tenis → Zuzana); platí nejdelší nalezené slovo */
function moderator_tema($it){$t=' '.mb_strtolower((string)($it['title']??''),'UTF-8').' ';$n='';$d=0;
  foreach(moderatori() as $x){if(!empty($x['stav']))continue;foreach((array)($x['temata'][$it['c']??'']??[]) as $w)
    if(mb_strlen($w)>$d&&preg_match('/(?<![\p{L}\p{N}])'.preg_quote(mb_strtolower($w,'UTF-8'),'/').'/u',$t)){$n=$x['id'];$d=mb_strlen($w);}}
  return $n;}
/* téma mění jen obvyklého moderátora rubriky (a toho, koho nahrazuje); koho vybral majitel, ten zůstává */
function moderator_rubriky($h,$c){foreach(moderatori() as $x){$p=(array)($x['prebira'][$c]??[]);if($p&&($x['id']===$h||in_array($h,$p,true)))return true;}return false;}
/* Kdo zprávu uvádí: volba majitele nebo hotový hlas/video mají přednost, jinak může rubriku převzít jiná postava. */
function moderator_zpravy($it){$h=(string)$it['host'];
  if(!empty($it['video'])||!empty($it['audio']))return $h;
  $ja=null;foreach(moderatori() as $x)if($x['id']===$h)$ja=$x;
  if(!empty($it['vyroba'])&&!($ja&&moderator_mimo($ja)))return $h;
  if(($t=moderator_tema($it))!==''&&moderator_rubriky($h,(string)$it['c']))return $t;
  foreach(moderatori() as $x)if(in_array($h,(array)($x['prebira'][$it['c']]??[]),true))return $x['id'];
  if($ja&&!empty($ja['stav'])&&(moderator_mimo($ja)||!in_array($it['c'],(array)($ja['vlastni']??[]),true)))return (string)($ja['zastup']??$h);
  return $h;}
if(realpath((string)($_SERVER['SCRIPT_FILENAME']??''))===__FILE__){
  header('Content-Type: application/javascript; charset=utf-8');header('Cache-Control: public, max-age=60');header('X-Content-Type-Options: nosniff');
  $m=moderatori();if($m)echo 'window.NTV_MODERATORI='.json_encode($m,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG).';';
}

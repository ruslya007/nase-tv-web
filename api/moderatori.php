<?php
/* Naše TV – jediný seznam moderátorů (assets/moderatori.json).
   Jako skript na stránce vrátí window.NTV_MODERATORI; ostatní PHP si odtud berou funkce. */
function moderatori(){static $m=null;
  if($m===null){$j=json_decode((string)@file_get_contents(__DIR__.'/../assets/moderatori.json'),true);
    $m=array_values(array_filter((array)($j['moderatori']??[]),function($x){return is_array($x)&&preg_match('/^[a-z][a-z0-9]{1,19}$/',(string)($x['id']??''))&&!empty($x['name']);}));}
  return $m;}
function video_hosts(){return array_column(array_filter(moderatori(),function($x){return !empty($x['vyroba']);}),'id');}
/* Kdo zprávu uvádí: volba majitele nebo hotový hlas/video mají přednost, jinak může rubriku převzít jiná postava. */
function moderator_zpravy($it){$h=(string)$it['host'];
  if(!empty($it['vyroba'])||!empty($it['video'])||!empty($it['audio']))return $h;
  foreach(moderatori() as $x)if(in_array($h,(array)($x['prebira'][$it['c']]??[]),true))return $x['id'];
  return $h;}
if(realpath((string)($_SERVER['SCRIPT_FILENAME']??''))===__FILE__){
  header('Content-Type: application/javascript; charset=utf-8');header('Cache-Control: public, max-age=60');header('X-Content-Type-Options: nosniff');
  $m=moderatori();if($m)echo 'window.NTV_MODERATORI='.json_encode($m,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG).';';
}

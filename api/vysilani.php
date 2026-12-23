<?php
/* Naše TV – vysílací API
   Studio zveřejní schválené scénáře (text), domácí výrobna k nim doplní hlas (MP3 s časy slov) a překlady,
   divácká stránka je přehraje. Chyby vracíme se stavem 200 a ok:false (ochrana hostingu by jinak odpověď nahradila).

   ?a=seznam            veřejné – zveřejněné položky posledních 48 h
   ?a=zvuk&id=          veřejné – MP3 hlasu
   ?a=publikuj   POST   studio (přihlášená relace) – {items:[{title,text,c,p,t,src,host,brk,mt}]}
   ?a=smaz       POST   studio – {id}
   ?a=stav              studio – přehled pro pult
   ?a=ukoly             výrobna (hlavička X-NTV-Key) – co chybí: &hlasy=marek,ondrej&jazyky=en,de
   ?a=hlas       POST   výrobna – {id, mp3 (base64), dur, words:[[slovo,čas],…], voice}
   ?a=preklad    POST   výrobna – {id, lang, title, text, engine}
   ?a=video&id=         veřejné – MP4 „čistý obraz“ pořadu (jen když existuje data/vysilani/video_verejne)
   ?a=video_nahraj&id=&dur=  POST výrobna – tělo = MP4 (H.264 + AAC), nejvýš 40 MiB
   Videa se zveřejní až souborem data/vysilani/video_verejne (vytváří jen majitel); do té doby je seznam neukazuje.
   2.51 výroba videí na přání majitele:
   ?a=vyroba_seznam     studio – položky posledních 7 dní se stavem videa a fronty
   ?a=k_vyrobe   POST   studio + X-NTV-Token – {id, host: kdo má v assets/moderatori.json vyroba:true} → fronta výroby (moderátorka se nastaví i na webu)
   ?a=k_vyrobe_zrusit POST studio + X-NTV-Token – {id}
   ?a=prepis_ukoly      výrobna – zprávy k přepsání vlastními slovy; ?a=prepis POST {id,title,text,model} nebo {id,nejde,duvod}
   ?a=vyroba_fronta     výrobna (X-NTV-Key) – položky čekající ve frontě (celý text, i starší než 48 h)
*/
header('X-Robots-Tag: noindex');
require __DIR__.'/../lib/vstore.php';
const VYR_KEY_HASH='7bfed8ed4904e48b1cf876e4542b71701306b3bf3d51e04508550a14449c5fd6';
const GUARD="<?php http_response_code(404);exit;?>\n";
const KEEP_DAYS=30, AUDIO_DAYS=7, PUBLIC_HOURS=48, MAX_ITEMS=2500, MAX_MP3=4194304, MAX_MP4=41943040, VIDEO_DAYS=7;
$D=__DIR__.'/../data/vysilani';
if(!is_dir("$D/hlas"))@mkdir("$D/hlas",0755,true);
if(!is_dir("$D/video"))@mkdir("$D/video",0755,true);
function video_verejne(){global $D;return is_file("$D/video_verejne");}

function out($a,$cache='no-store'){header('Content-Type: application/json; charset=utf-8');header('Cache-Control: '.$cache);echo json_encode($a,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function fail($msg){out(['ok'=>false,'error'=>$msg]);}
function rd($f){if(!is_file($f))return null;return substr(file_get_contents($f),strlen(GUARD));}
function wr($f,$s){$t=$f.'.tmp'.getmypid();file_put_contents($t,GUARD.$s,LOCK_EX);rename($t,$f);}
function body(){$j=json_decode((string)file_get_contents('php://input'),true);return is_array($j)?$j:[];}
function clean($s,$max){$s=trim(preg_replace('/\s+/u',' ',strip_tags((string)$s)));return mb_substr($s,0,$max,'UTF-8');}
function slug($s,$max=24){return substr(preg_replace('/[^a-z0-9_-]/i','',(string)$s),0,$max);}

/* index: celé pole položek v jednom souboru; zápis pod zámkem */
function with_index($fn){global $D;$lock=fopen("$D/index.lock",'c');flock($lock,LOCK_EX);
  $idx=json_decode((string)rd("$D/index.json.php"),true);if(!is_array($idx))$idx=['items'=>[],'vyrobna'=>null];
  $r=$fn($idx);if($r!==false){$cut=time()-KEEP_DAYS*86400;$acut=time()-AUDIO_DAYS*86400;
    foreach($idx['items'] as $id=>$it){if($it['ts']<$cut){unset($idx['items'][$id]);@unlink("$D/hlas/$id.mp3.php");@unlink("$D/video/$id.mp4.php");}
      else{if($it['ts']<$acut&&!empty($it['audio'])){$idx['items'][$id]['audio']=null;@unlink("$D/hlas/$id.mp3.php");}
        if($it['ts']<time()-VIDEO_DAYS*86400&&!empty($it['video'])){$idx['items'][$id]['video']=null;@unlink("$D/video/$id.mp4.php");}}}
    if(count($idx['items'])>MAX_ITEMS){uasort($idx['items'],function($a,$b){return $b['ts']<=>$a['ts'];});
      foreach(array_slice(array_keys($idx['items']),MAX_ITEMS) as $id){unset($idx['items'][$id]);@unlink("$D/hlas/$id.mp3.php");@unlink("$D/video/$id.mp4.php");}}
    wr("$D/index.json.php",json_encode($idx,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));}
  flock($lock,LOCK_UN);fclose($lock);return $r;}
function read_index(){global $D;$idx=json_decode((string)rd("$D/index.json.php"),true);return is_array($idx)?$idx:['items'=>[],'vyrobna'=>null];}

require_once __DIR__.'/moderatori.php';
require_once __DIR__.'/../lib/prepis.php';
require_once __DIR__.'/../lib/pravidla.php';
$a=(string)($_GET['a']??'seznam');

/* ---------- veřejné ---------- */
if($a==='seznam'){
  vs_kick_if_due();
  $idx=read_index();$cut=time()-PUBLIC_HOURS*3600;$L=[];$RZ=px_rezim();
  foreach($idx['items'] as $it){if($it['ts']<$cut||trim((string)$it['title'])===''||!px_ven($it,$idx,$RZ)||!px_cap_plati($it))continue;$it=px_vydej($it);
    if(!empty($it['auto'])&&$it['p']==='varovani'&&!pr_varovani_smi((string)($it['prepis']['puv']['title']??$it['title']),(string)($it['prepis']['puv']['text']??'')))$it['p']='info';   /* starší zprávy s omylem přiděleným štítkem */
    $o=['id'=>$it['id'],'ts'=>$it['ts'],'c'=>$it['c'],'p'=>$it['p'],'t'=>$it['t'],'title'=>$it['title'],'text'=>$it['text'],'src'=>$it['src'],'host'=>moderator_zpravy($it),'druh'=>px_druh($it),'vyd'=>(int)($it['vyd']??$it['ts'])];
    if(!empty($it['url']))$o['url']=$it['url'];
    if(!empty($it['reg']))$o['reg']=$it['reg'];
    if(($it['prepis']['stav']??'')==='hotovo')$o['ai']=1;if(!empty($it['jen_odkaz']))$o['odkaz']=1;
    if(!empty($it['brk']))$o['brk']=1;if(!empty($it['mt']))$o['mt']=$it['mt'];
    if(!empty($it['audio']))$o['audio']=['url'=>'api/vysilani.php?a=zvuk&id='.$it['id'].'&v='.$it['audio']['v'],'dur'=>$it['audio']['dur'],'words'=>$it['audio']['words'],'voice'=>(string)($it['audio']['voice']??'')];
    /* jen překlady, které prošly kontrolou jmen ve výrobně (engine argos2); vynechané a staré neukazujeme */
    if(!empty($it['video'])&&video_verejne())$o['video']=['url'=>'api/vysilani.php?a=video&id='.$it['id'].'&v='.$it['video']['v'],'dur'=>$it['video']['dur']];
    $tr=[];foreach((array)$it['tr'] as $l=>$t){if(empty($t['skip'])&&($t['engine']??'')!=='argos')$tr[$l]=$t;}if($tr)$o['tr']=$tr;
    $L[]=$o;}
  usort($L,function($x,$y){return $y['ts']<=>$x['ts'];});
  out(['ok'=>true,'now'=>time(),'items'=>array_slice($L,0,160)],'public, max-age=60');
}
if($a==='video'){
  $id=slug($_GET['id']??'');$f="$D/video/$id.mp4.php";
  if($id===''||!video_verejne()||!is_file($f)){http_response_code(404);exit;}
  $off=strlen(GUARD);$len=filesize($f)-$off;$start=0;$end=$len-1;
  header('Content-Type: video/mp4');header('Accept-Ranges: bytes');header('Cache-Control: public, max-age=604800, immutable');
  if(preg_match('/bytes=(\d*)-(\d*)/',(string)($_SERVER['HTTP_RANGE']??''),$m)){
    if($m[1]!==''){$start=(int)$m[1];if($m[2]!=='')$end=min($end,(int)$m[2]);}elseif($m[2]!==''){$start=max(0,$len-(int)$m[2]);}
    if($start>$end){http_response_code(416);header("Content-Range: bytes */$len");exit;}
    http_response_code(206);header("Content-Range: bytes $start-$end/$len");}
  header('Content-Length: '.($end-$start+1));
  $h=fopen($f,'rb');fseek($h,$off+$start);$left=$end-$start+1;while($left>0&&!feof($h)){$c=fread($h,min(65536,$left));echo $c;$left-=strlen($c);}fclose($h);exit;
}
if($a==='zvuk'){
  $id=slug($_GET['id']??'');$f="$D/hlas/$id.mp3.php";
  if($id===''||!is_file($f)){http_response_code(404);exit;}
  $off=strlen(GUARD);$len=filesize($f)-$off;$start=0;$end=$len-1;
  header('Content-Type: audio/mpeg');header('Accept-Ranges: bytes');header('Cache-Control: public, max-age=604800, immutable');header('Access-Control-Allow-Origin: *');
  if(preg_match('/bytes=(\d*)-(\d*)/',(string)($_SERVER['HTTP_RANGE']??''),$m)){
    if($m[1]!==''){$start=(int)$m[1];if($m[2]!=='')$end=min($end,(int)$m[2]);}elseif($m[2]!==''){$start=max(0,$len-(int)$m[2]);}
    if($start>$end){http_response_code(416);header("Content-Range: bytes */$len");exit;}
    http_response_code(206);header("Content-Range: bytes $start-$end/$len");}
  header('Content-Length: '.($end-$start+1));
  $h=fopen($f,'rb');fseek($h,$off+$start);$left=$end-$start+1;while($left>0&&!feof($h)){$c=fread($h,min(65536,$left));echo $c;$left-=strlen($c);}fclose($h);exit;
}

/* ---------- schválení citlivé zprávy z e-mailu (podepsaný odkaz, potvrzení jedním klikem) ---------- */
function page($title,$body){header('Content-Type: text/html; charset=utf-8');header('Cache-Control: no-store');
  echo '<!doctype html><html lang="cs"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>'.htmlspecialchars($title).'</title>'
  .'<body style="font:17px/1.5 system-ui,sans-serif;max-width:640px;margin:40px auto;padding:0 18px;color:#1f2937"><p style="color:#6b7280;margin:0">Naše TV · autopilot vysílání</p>'.$body.'</body></html>';exit;}
function decide($id,$ok){$res=null;vs_locked(function(&$idx,&$pend)use($id,$ok,&$res){$p=$pend['items'][$id]??null;if(!$p){$res=isset($idx['items'][$id])?'uz':'nic';return false;}
    unset($pend['items'][$id]);require_once __DIR__.'/../lib/schvaleni.php';sc_zapamatuj($pend,$p,$ok,time());if($ok){[$nid,$item]=vs_item($p['x'],null);$item['ts']=time();$item['schvaleno']=1;$idx['items'][$nid]=$item;}$res=$ok?'ok':'ne';});return $res;}
if($a==='schvalit'){
  $id=slug($_GET['id']??'');$no=!empty($_GET['ne']);$sig=(string)($_GET['s']??'');
  if($id===''||!hash_equals(vs_sig($id,$no?'no':'ok'),$sig))page('Neplatný odkaz','<h1>Odkaz neplatí</h1><p>Odkaz je poškozený nebo neúplný. Zprávu můžete schválit ve studiu na Pultu.</p>');
  $pend=vs_json($VS.'/pending.json.php',['items'=>[]]);$p=$pend['items'][$id]??null;
  $ua=(string)($_SERVER['HTTP_USER_AGENT']??'');$bot=$ua===''||preg_match('/bot|crawl|spider|preview|scan|safelinks|proofpoint|barracuda|mimecast|python|curl|wget|java|go-http|headless|slurp|facebookexternal|whatsapp|telegram|slack/i',$ua);
  if($_SERVER['REQUEST_METHOD']==='POST'||($_SERVER['REQUEST_METHOD']==='GET'&&!$bot&&$p)){$r=decide($id,!$no);
    if($r==='ok'||$r==='ne'){$cf=vs_config();if(!empty($cf['email'])&&filter_var($cf['email'],FILTER_VALIDATE_EMAIL)){$tt=$p['x']['title']??'zpráva';
      @mail($cf['email'],'=?UTF-8?B?'.base64_encode(($r==='ok'?'Schváleno: ':'Nebude se vysílat: ').mb_substr($tt,0,80)).'?=',
        '<div style="font:15px/1.5 Arial,sans-serif"><b>'.($r==='ok'?'Schváleno do vysílání':'Vyřazeno, nebude se vysílat').'</b><p>'.htmlspecialchars($tt).'</p></div>',
        "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nFrom: =?UTF-8?B?".base64_encode('Naše TV – autopilot')."?= <noreply@".preg_replace('/^www\./','',$_SERVER['HTTP_HOST']??'freecztv.online').'>');}}
    page('Hotovo',$r==='ok'?'<h1 style="color:#15803d">Schváleno</h1><p>Zpráva je ve vysílání. Domácí výrobna ji namluví při dalším průchodu.</p>':($r==='ne'?'<h1>Nebude se vysílat</h1><p>Zprávu jsem vyřadil.</p>':'<h1>Už vyřízeno</h1><p>O této zprávě už bylo rozhodnuto.</p>'));}
  if(!$p)page('Už vyřízeno','<h1>Už vyřízeno</h1><p>O této zprávě už bylo rozhodnuto, nebo vypršela (po 7 dnech).</p>');
  $x=px_vydej($p['x']); if (!empty($x['jen_odkaz'])) $x['text'] = '(Ve vysílání zazní jen titulek, zdroj bude napsaný na obrazovce.)';
  page($no?'Nevysílat zprávu':'Schválit zprávu','<h1 style="font-size:24px">'.htmlspecialchars($x['title']).'</h1><p>'.htmlspecialchars($x['text']).'</p><p style="color:#6b7280;font-size:14px">Zdroj: '.htmlspecialchars($x['src']).' · citlivé téma: „'.htmlspecialchars($p['why']).'“</p>'
    .'<form method="post"><button style="font:inherit;font-weight:700;border:0;border-radius:10px;padding:14px 26px;cursor:pointer;color:#fff;background:'.($no?'#6b7280':'#16a34a').'">'.($no?'Ano, nevysílat':'Schválit do vysílání').'</button></form>');
}

/* ---------- přihlášení: relace studia nebo klíč výrobny ---------- */
$key=(string)($_SERVER['HTTP_X_NTV_KEY']??'');
$vyr=$key!==''&&hash_equals(VYR_KEY_HASH,hash('sha256',$key));
$studio=false;$stoken='';if(!$vyr){session_start();$studio=!empty($_SESSION['ntv_ok']);$stoken=(string)($_SESSION['il_token']??'');session_write_close();}
function studio_post($studio,$stoken){
  if(!$studio)fail('Jen pro přihlášené studio.');
  if($_SERVER['REQUEST_METHOD']!=='POST')fail('Jen POST.');
  if($stoken===''||!hash_equals($stoken,(string)($_SERVER['HTTP_X_NTV_TOKEN']??'')))fail('Neplatný token (obnovte Studio).');}

/* ---------- studio ---------- */
if($a==='publikuj'){
  if(!$studio)fail('Publikovat může jen přihlášené studio.');
  $in=body();$items=array_slice((array)($in['items']??[]),0,80);if(!$items)fail('Žádné položky.');
  $C=['domaci','zahranici','region','zdravi','ekonomika','kultura','film','show','sport','pocasi','ostatni'];
  $n=0;$new=0;$ids=[];
  with_index(function(&$idx)use($items,$C,&$n,&$new,&$ids){
    foreach($items as $x){$title=clean($x['title']??'',300);$text=clean($x['text']??'',3000);if($title==='')continue;
      $host=slug($x['host']??'tereza',20)?:'tereza';$id=substr(sha1($title."\n".$text."\n".$host),0,16);
      $c=in_array($x['c']??'',$C,true)?$x['c']:'ostatni';
      $old=$idx['items'][$id]??null;if(!$old)$new++;$ids[]=$id;
      $idx['items'][$id]=['id'=>$id,'ts'=>$old['ts']??time(),'c'=>$c,'p'=>slug($x['p']??'info',16)?:'info','t'=>slug($x['t']??'neutral',16)?:'neutral',
        'title'=>$title,'text'=>$text,'src'=>clean($x['src']??'',300),'url'=>(preg_match('~^https?://[^\s"<>]+$~i',(string)($x['url']??''))?mb_substr((string)$x['url'],0,500):''),'host'=>$host,'brk'=>!empty($x['brk']),'mt'=>clean($x['mt']??'',40),
        'audio'=>$old['audio']??null,'tr'=>$old['tr']??new stdClass()];
      /* 2.51: opakované zveřejnění nesmí zahodit hotové video ani volbu majitele (moderátorka pro video) */
      if(!empty($old['video']))$idx['items'][$id]['video']=$old['video'];
      /* 2.71: zpráva ze zdroje čeká na přepis; hotový přepis opakované zveřejnění nevrátí na původní znění */
      if(!empty($old['prepis'])){$idx['items'][$id]['prepis']=$old['prepis'];if(($old['prepis']['stav']??'')==='hotovo'){$idx['items'][$id]['title']=$old['title'];$idx['items'][$id]['text']=$old['text'];}}
      elseif(!$old&&($pz=px_ze_studia($idx['items'][$id]['url'],$title,$text)))$idx['items'][$id]['prepis']=$pz;
      if(!empty($old['vyroba'])){$idx['items'][$id]['vyroba']=$old['vyroba'];$idx['items'][$id]['host']=$old['vyroba']['host'];if($old['host']===$old['vyroba']['host'])$idx['items'][$id]['audio']=$old['audio']??null;}
      $n++;}
  });
  out(['ok'=>true,'n'=>$n,'new'=>$new,'ids'=>$ids]);
}
/* 2.51: výroba videí na přání majitele */
if($a==='vyroba_seznam'){
  if(!$studio)fail('Jen pro studio.');
  $idx=read_index();$cut=time()-7*86400;$L=[];
  foreach($idx['items'] as $it){if($it['ts']<$cut)continue;
    $L[]=['id'=>$it['id'],'ts'=>$it['ts'],'c'=>$it['c'],'title'=>$it['title'],'text'=>mb_substr($it['text'],0,240,'UTF-8'),'znaky'=>mb_strlen($it['title'].$it['text'],'UTF-8'),
      'host'=>moderator_zpravy($it),'video'=>!empty($it['video']),'vyroba'=>$it['vyroba']??null,'umi'=>in_array(moderator_zpravy($it),video_hosts(),true)];}
  usort($L,function($x,$y){return $y['ts']<=>$x['ts'];});
  out(['ok'=>true,'verejne'=>video_verejne(),'moderatorky'=>video_hosts(),'items'=>array_slice($L,0,300)]);
}
if($a==='k_vyrobe'){
  studio_post($studio,$stoken);$in=body();$id=slug($in['id']??'');$host=(string)($in['host']??'');
  if(!in_array($host,video_hosts(),true))fail('Moderátorka musí být jedna z: '.implode(', ',video_hosts()).'.');
  $res=null;
  with_index(function(&$idx)use($id,$host,&$res){global $D;$it=$idx['items'][$id]??null;if(!$it){$res='nic';return false;}
    if($it['host']!==$host){   /* jiná moderátorka: starý hlas i video patří původní, smazat (výrobna namluví znovu) */
      $idx['items'][$id]['host']=$host;$idx['items'][$id]['audio']=null;$idx['items'][$id]['video']=null;
      @unlink("$D/hlas/$id.mp3.php");@unlink("$D/video/$id.mp4.php");}
    $idx['items'][$id]['vyroba']=['host'=>$host,'ts'=>time(),'stav'=>'ceka'];$res='ok';return true;});
  if($res!=='ok')fail('Zpráva už ve vysílání není.');
  out(['ok'=>true,'id'=>$id,'host'=>$host]);
}
if($a==='k_vyrobe_zrusit'){
  studio_post($studio,$stoken);$id=slug(body()['id']??'');
  with_index(function(&$idx)use($id){if(!isset($idx['items'][$id]['vyroba']))return false;unset($idx['items'][$id]['vyroba']);return true;});
  out(['ok'=>true,'id'=>$id]);
}
if($a==='smaz'){
  if(!$studio)fail('Jen pro studio.');$id=slug(body()['id']??'');
  with_index(function(&$idx)use($id,$D){unset($idx['items'][$id]);@unlink("$D/hlas/$id.mp3.php");});out(['ok'=>true]);
}
if($a==='stav'){
  if(!$studio&&!$vyr)fail('Jen pro studio.');
  $idx=read_index();$n=count($idx['items']);$au=0;$tr=[];
  foreach($idx['items'] as $it){if(!empty($it['audio']))$au++;foreach((array)$it['tr'] as $l=>$t)if(empty($t['skip'])&&($t['engine']??'')!=='argos')$tr[$l]=($tr[$l]??0)+1;}
  $st=null;if(isset($_GET['ids'])){$st=[];$vh=(array)($idx['vyrobna']['hlasy']??[]);
    foreach(array_slice(explode(',',(string)$_GET['ids']),0,100) as $id){$id=slug($id);$it=$idx['items'][$id]??null;if(!$it)continue;
      $st[$id]=['hlas'=>!empty($it['audio']),'umi'=>in_array($it['host'],$vh,true),'tr'=>array_keys(array_filter((array)$it['tr'],function($t){return empty($t['skip'])&&($t['engine']??'')!=='argos';}))];}}
  out(['ok'=>true,'polozek'=>$n,'s_hlasem'=>$au,'preklady'=>$tr,'vyrobna'=>$idx['vyrobna'],'stav'=>$st]);
}

if($a==='prehled'){
  if(!$studio)fail('Jen pro studio.');require __DIR__.'/../lib/zdravi.php';
  $idx=read_index();$n=0;$nej=0;$dnes=0;$pul=(new DateTime('today',new DateTimeZone('Europe/Prague')))->getTimestamp();
  foreach($idx['items'] as $it){if($it['ts']<time()-PUBLIC_HOURS*3600||!px_ven($it,$idx))continue;$n++;$nej=max($nej,(int)($it['vyd']??$it['ts']));if((int)$it['ts']>=$pul)$dnes++;}
  $F=json_decode((string)rd(__DIR__.'/../data/fronta/fronta.json.php'),true)?:[];$P=vs_json($VS.'/pending.json.php',['items'=>[]]);
  out(['ok'=>true,'now'=>time(),'kanaly'=>zd_stav(vs_config(),min($nej,time()),$n,$F,time()),'ceka'=>count(array_filter($P['items'],function($p){return time()-(int)$p['ts']<PUBLIC_HOURS*3600;})),'dnes'=>$dnes]);
}

/* 2.83: Studio → Ke schválení */
if($a==='ke_schvaleni'){
  if(!$studio)fail('Jen pro studio.');require_once __DIR__.'/../lib/schvaleni.php';$o=[];
  if($_SERVER['REQUEST_METHOD']==='POST'){$in=body();
    if(!empty($in['id'])){$r=decide(slug($in['id']),!empty($in['ok']));if($r==='nic'||$r==='uz')$o['zprava']='O této zprávě už bylo rozhodnuto jinde.';}
    elseif(!empty($in['zpet']))vs_locked(function(&$idx,&$pend)use(&$o){$o['vraceno']=sc_vrat($idx,$pend,time());});
    elseif(!empty($in['vyradit_stare']))vs_locked(function(&$idx,&$pend)use(&$o){$o['vyrazeno']=sc_vyrad_stare($pend,time());});}
  out(['ok'=>true]+$o+sc_seznam(vs_json($VS.'/pending.json.php',['items'=>[]]),time()));
}

if($a==='autopilot'){
  if(!$studio)fail('Jen pro studio.');
  $c=vs_config();
  if($_SERVER['REQUEST_METHOD']==='POST'){$in=body();
    if(isset($in['email'])){$e=trim((string)$in['email']);if($e!==''&&!filter_var($e,FILTER_VALIDATE_EMAIL))fail('E-mail nemá správný tvar.');$c['email']=$e;}
    if(isset($in['enabled']))$c['enabled']=!empty($in['enabled']);
    if(isset($in['every_h']))$c['every_h']=max(1,min(24,(float)$in['every_h']));
    if(isset($in['per_run']))$c['per_run']=max(1,min(40,(int)$in['per_run']));
    if(isset($in['prepis'])&&in_array($in['prepis'],['auto','prisne'],true))$c['prepis']=$in['prepis'];
    vs_config_save($c);
    if(!empty($in['run'])){$t0=time();   /* 1. běh může jen stáhnout zdroje, zařazení pak udělá druhý */
      $bez=function($s){$ch=curl_init(vs_base().'/api/auto.php?force=1&k='.vs_sig('cron','run'));curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>$s]);$r=json_decode((string)curl_exec($ch),true);curl_close($ch);return $r;};
      $r=$bez(35);if(($r['krok']??'')==='zdroje')$r=$bez(max(10,52-(time()-$t0)));elseif(!$r)fail('Zdroje se ještě stahují. Zkuste to znovu za minutu.');elseif(!empty($r['skip']))fail('Autopilot: '.$r['skip'].'.');
      $c=vs_config();if(!$r||empty($r['ok']))fail('Autopilot neproběhl: '.($r['error']??'žádná odpověď'));}
    if(!empty($in['decide'])){$r=decide(slug($in['decide']),!empty($in['ok']));if($r==='nic')fail('Zpráva už není ve frontě.');}
  }
  $pend=vs_json($VS.'/pending.json.php',['items'=>[]]);$L=array_values(array_map(function($p){$p['x']=px_vydej($p['x']);if(!empty($p['x']['jen_odkaz']))$p['x']['text']='(Ve vysílání zazní jen titulek, zdroj bude napsaný na obrazovce.)';return ['id'=>$p['id'],'ts'=>$p['ts'],'why'=>$p['why'],'title'=>$p['x']['title'],'text'=>$p['x']['text'],'src'=>$p['x']['src']];},$pend['items']));
  usort($L,function($x,$y){return $y['ts']<=>$x['ts'];});
  out(['ok'=>true,'nastaveni'=>['enabled'=>$c['enabled'],'every_h'=>$c['every_h'],'email'=>$c['email'],'per_run'=>$c['per_run'],'last_run'=>$c['last_run'],'last'=>$c['last']],'prepis'=>px_prehled(read_index()),
    'cron'=>vs_base().'/api/auto.php?k='.vs_sig('cron','run'),'cekajici'=>$L]);
}

/* ---------- výrobna ---------- */
if(!$vyr)fail('Neplatný klíč výrobny.');
if($a==='vyroba_fronta'){
  $idx=read_index();$L=[];
  foreach($idx['items'] as $it){$v=$it['vyroba']??null;if(!$v||($v['stav']??'')!=='ceka'||!px_ven($it,$idx))continue;$it=px_vydej($it);
    $L[]=['id'=>$it['id'],'ts'=>$it['ts'],'c'=>$it['c'],'p'=>$it['p'],'t'=>$it['t'],'title'=>$it['title'],'text'=>$it['text'],'src'=>$it['src'],
      'host'=>$v['host'],'zadano'=>$v['ts']]+(!empty($it['reg'])?['reg'=>$it['reg']]:[])+(!empty($it['url'])?['url'=>$it['url']]:[]);}
  usort($L,function($x,$y){return $x['zadano']<=>$y['zadano'];});
  out(['ok'=>true,'items'=>$L]);
}
if($a==='ukoly'){
  vs_kick_if_due();
  $hl=array_filter(array_map('trim',explode(',',(string)($_GET['hlasy']??''))));
  $jz=array_filter(array_map(function($x){return preg_replace('/[^a-z]/','',$x);},explode(',',(string)($_GET['jazyky']??''))));
  $L=[];
  with_index(function(&$idx)use($hl,$jz,&$L){
    /* víc výroben naráz (hlasy moderátorů, hlasy moderátorek): stav = sjednocení těch, které se ozvaly v poslední hodině */
    $ver=substr((string)($_SERVER['HTTP_X_NTV_VERZE']??''),0,40);$V=(array)($idx['vyrobny']??[]);
    $V[$ver]=['kdy'=>time(),'hlasy'=>array_values($hl),'jazyky'=>array_values($jz)];
    $V=array_filter($V,function($v){return ($v['kdy']??0)>time()-3600;});$idx['vyrobny']=$V;
    $uh=[];$uj=[];foreach($V as $v){$uh=array_merge($uh,(array)$v['hlasy']);$uj=array_merge($uj,(array)$v['jazyky']);}
    $idx['vyrobna']=['kdy'=>time(),'verze'=>implode(' + ',array_keys($V)),'hlasy'=>array_values(array_unique($uh)),'jazyky'=>array_values(array_unique($uj))];
    foreach($idx['items'] as $it){if(!px_ven($it,$idx)||(($it['prepis']['uziti']??'')==='prepis'&&$it['prepis']['stav']==='ceka'&&$it['ts']>time()-21600))continue;$it=px_vydej($it);$needA=empty($it['audio'])&&in_array($it['host'],$hl,true)&&!px_jmenuje_web($it);$needT=array_values(array_filter($jz,function($l)use($it){$t=((array)$it['tr'])[$l]??null;return !$t||(($t['engine']??'')==='argos');}));
      if($needA||$needT)$L[]=['id'=>$it['id'],'ts'=>$it['ts'],'title'=>$it['title'],'text'=>$it['text'],'host'=>$it['host'],'hlas'=>$needA,'jazyky'=>$needT];}});
  usort($L,function($x,$y){return $y['ts']<=>$x['ts'];});
  out(['ok'=>true,'ukoly'=>array_slice($L,0,40)]);
}
/* 2.71: přepis zpráv vlastními slovy – úkoly pro místní AI a příjem výsledku (kontrola v lib/prepis.php) */
if($a==='prepis_ukoly'){
  $L=[];with_index(function(&$idx)use(&$L){$idx['prepis']=['kdy'=>time(),'model'=>clean($_GET['model']??'',60)];$L=px_ukoly($idx);});
  out(['ok'=>true,'rezim'=>px_rezim(),'ukoly'=>$L]);
}
if($a==='prepis'){$in=body();out(px_uloz(slug($in['id']??''),$in));}
if($a==='hlas'){
  $in=body();$id=slug($in['id']??'');$mp3=base64_decode((string)($in['mp3']??''),true);
  if($mp3===false||strlen($mp3)<200||strlen($mp3)>MAX_MP3)fail('Zvuk chybí nebo je moc velký.');
  if(substr($mp3,0,3)!=='ID3'&&!(ord($mp3[0])===0xFF&&(ord($mp3[1])&0xE0)===0xE0))fail('Zvuk není MP3.');
  $words=[];foreach(array_slice((array)($in['words']??[]),0,1500) as $w){if(is_array($w)&&count($w)>=2)$words[]=[clean($w[0],60),round((float)$w[1],3)];}
  $dur=round((float)($in['dur']??0),2);if($dur<=0||$dur>900)fail('Neplatná délka.');
  $ok=with_index(function(&$idx)use($id,$mp3,$words,$dur,$in){global $D;if(!isset($idx['items'][$id]))return false;
    wr("$D/hlas/$id.mp3.php",$mp3);$idx['items'][$id]['audio']=['v'=>substr(md5($mp3),0,8),'dur'=>$dur,'words'=>$words,'voice'=>clean($in['voice']??'',60)];return true;});
  $ok?out(['ok'=>true]):fail('Položka už neexistuje.');
}
if($a==='video_nahraj'){
  if(!$vyr)fail('Jen výrobna.');
  $id=slug($_GET['id']??'');$dur=round((float)($_GET['dur']??0),2);
  if($id===''||$dur<=0||$dur>900)fail('Chybí id nebo délka.');
  $n=(int)($_SERVER['CONTENT_LENGTH']??0);if($n<1000||$n>MAX_MP4)fail('Video chybí nebo je moc velké.');
  /* průběžný zápis do dočasného souboru (bez načtení celého videa do paměti) */
  $tmp="$D/video/$id.up".getmypid();$in=fopen('php://input','rb');$o=fopen($tmp,'wb');fwrite($o,GUARD);
  $got=stream_copy_to_stream($in,$o,MAX_MP4+1);fclose($o);fclose($in);
  $h=fopen($tmp,'rb');fseek($h,strlen(GUARD)+4);$sig=fread($h,4);fclose($h);
  if($got<1000||$got>MAX_MP4||$sig!=='ftyp'){@unlink($tmp);fail('Není to MP4.');}
  $v=substr(md5_file($tmp),0,8);
  $ok=with_index(function(&$idx)use($id,$tmp,$dur,$v){global $D;if(!isset($idx['items'][$id]))return false;
    rename($tmp,"$D/video/$id.mp4.php");$idx['items'][$id]['host']=moderator_zpravy($idx['items'][$id]);   /* podepsat toho, kdo ve videu mluví */
    $idx['items'][$id]['video']=['v'=>$v,'dur'=>$dur];
    if(!empty($idx['items'][$id]['vyroba'])){$idx['items'][$id]['vyroba']['stav']='hotovo';$idx['items'][$id]['vyroba']['hotovo']=time();}
    return true;});
  if(!$ok)@unlink($tmp);
  $ok?out(['ok'=>true,'id'=>$id,'verejne'=>video_verejne()]):fail('Položka už neexistuje.');
}
if($a==='preklad'){
  $in=body();$id=slug($in['id']??'');$l=preg_replace('/[^a-z]/','',(string)($in['lang']??''));
  if(strlen($l)!==2)fail('Neplatný jazyk.');
  if(!empty($in['skip']))$t=['skip'=>1,'engine'=>clean($in['engine']??'',30),'why'=>clean($in['why']??'',200)];
  else{$t=['title'=>clean($in['title']??'',400),'text'=>clean($in['text']??'',4000),'engine'=>clean($in['engine']??'',30)];
    if($t['title']==='')fail('Prázdný překlad.');}
  $ok=with_index(function(&$idx)use($id,$l,$t){if(!isset($idx['items'][$id]))return false;$tr=(array)$idx['items'][$id]['tr'];$tr[$l]=$t;$idx['items'][$id]['tr']=$tr;return true;});
  $ok?out(['ok'=>true]):fail('Položka už neexistuje.');
}
fail('Neznámá akce.');

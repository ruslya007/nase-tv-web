<?php
/* Naše TV – Agregátor zdrojů: stahování kanálů z registru, mezipaměť, rozbor RSS/Atom/RDF, slučování duplicit a výstup našich kanálů.
   Používají ho: studio/feed.php (načítač pro studio), zdroje/rss.php (naše RSS kanály), zdroje/index.php (přehled). */
if(basename($_SERVER['SCRIPT_FILENAME']??'')===basename(__FILE__)){http_response_code(404);exit;}
const NTV_NS='https://freecztv.online/ns/ntv';
const MAX_BYTES=3145728;
const GUARD="<?php http_response_code(404);exit;?>\n";
const CHANNEL_TTL=600;     /* jak často se kanály přestavují (s) */
const KEEP_HOURS=48;       /* jak staré zprávy kanály obsahují */
$BLOCKED=['rt.com','sputniknews','sputnikglobe','ria.ru','iz.ru','rg.ru','voice-of-europe','voiceofeurope'];
$REG=is_file(__DIR__.'/registry.local.php')?require __DIR__.'/registry.local.php':require __DIR__.'/registry.php';
/* 2.71: úřady, kraje, obce a firmy jako data (lib/zdroje-uredni.json, lib/zdroje-kraje.json) */
foreach(['zdroje-uredni','zdroje-kraje'] as $zf)foreach((json_decode((string)@file_get_contents(__DIR__."/$zf.json"),true)['zdroje']??[]) as $z){
  if(isset($z['on'])&&!$z['on']||isset($REG[$z['id']??''])||!preg_match('/^[a-z0-9-]{2,30}$/',(string)($z['id']??''))||!preg_match('~^https://~',(string)($z['url']??'')))continue;
  $REG[$z['id']]=$z+['pub'=>$z['name'],'region'=>'ČR','trust'=>$z['cat']==='firmy'?1:3,'owner'=>$z['cat']==='firmy'?'firma – vlastní sdělení':'úřad / instituce','every'=>60,'typ'=>'rss'];}
$DATA=__DIR__.'/../data';
@mkdir("$DATA/feedcache",0750,true);@mkdir("$DATA/channels",0750,true);

/* ---------- naše kanály ---------- */
$KW=[
 'region'=>['liberec','jablon','česká lípa','české lípě','semil','turnov','frýdlant','ještěd','jizer','tanvald','nový bor','hrádek nad nisou','chrastav','raspenav','liberecký kraj','libereckém kraji'],
 'sport'=>['hokej','fotbal','extralig','nhl','tipsport','utkání','zápas','olympi','tenis','biatlon','mistrovství světa','reprezent','bílí tygři','slovan liberec','gól','trenér','hockey','football','soccer','match','championship','tournament','league'],
 'zdravi'=>['nemocnic','lékař','zdravot','očkov','súkl','pacient','chřipk','epidemi','léky','léčiv','hospital','health','vaccine','virus','ambulanc','záchrank','zzs'],
 'pocasi'=>['výstrah','počasí','sníh','vichřic','povod','čhmú','mráz','náledí','bouř','vítr','teplot','smog','weather','storm','flood'],
 'ekonomika'=>['inflac','hdp','koruna','ekonomik','rozpočet','daň','daně','ceny','mzd','úrok','čnb','burz','akci','firm','market','stocks','economy','inflation','gdp','shares','earnings'],
 'sachy'=>['šach','chess','fide','grandmaster','velmistr'],
 'kultura'=>['výstav','koncert','divadl','festival','galeri','muze','knih','opera','balet','umělec','umění','malíř','sochař','exhibition','theatre','museum'],
 'film'=>['film','kino','režisér','herec','herečk','oscar','premiér','seriál','netflix','cinema','movie','box office','hollywood','cannes','berlinale','karlovy vary','trailer'],
 'show'=>['hudb','zpěv','album','turné','celebrit','showbyznys','show-byznys','hvězd','dj ','klub','noční život','music','singer','pop ','rock','rapper','koncert'],
 'hokej'=>['hokej','hockey','nhl','extralig','khl','bílí tygři','ledn'],
 'fotbal'=>['fotbal','football','soccer','premier league','liga mistrů','champions league','fortuna liga','ligy mistrů','bundesliga','la liga','serie a'],
 'tenis'=>['tenis','tennis','wimbledon','roland garros','australian open','us open','atp','wta','grand slam','davis cup'],
 'zimni'=>['lyž','lyží','ski ','skiing','biatlon','biathlon','snowboard','skoky na lyžích','sáňk','bob ','krasobrus','figure skating','curling','rychlobruslen','zimní olympi','winter olympic','sjezd','slalom','alpine'],
 'letni'=>['atletik','athletics','plavání','swimming','cyklist','cycling','tour de france','veslov','rowing','triatlon','gymnastik','volejbal','basketbal','házen','box ','formul','motogp','letní olympi','olympijsk','maraton'],
];
$CHANNELS=[
 'hlavni'=>['g'=>'Zprávy','n'=>'Hlavní zprávy','d'=>'Nejdůležitější zprávy z Česka – řazené podle toho, kolik nezávislých zdrojů je potvrzuje.','rule'=>'top'],
 'domov'=>['g'=>'Zprávy','n'=>'Z domova','d'=>'Zprávy z Česka z nezávislých a soukromých médií.','cats'=>['zpravy-cr'],'langs'=>['cs']],
 'liberecko'=>['g'=>'Zprávy','n'=>'Liberecký kraj','d'=>'Liberec, Jablonec, Českolipsko, Semilsko a Jizerské hory.','regions'=>['Liberecký kraj','Liberec'],'kw'=>'region','langs'=>['cs']],
 'svet'=>['g'=>'Zprávy','n'=>'Ze světa','d'=>'Zahraniční zpravodajství v původním jazyce zdroje.','cats'=>['svet']],
 'kraj-pha'=>['g'=>'Kraje','n'=>'Hlavní město Praha','d'=>'Zprávy z kraje.','regions'=>['Hlavní město Praha'],'langs'=>['cs']],
 'kraj-stc'=>['g'=>'Kraje','n'=>'Středočeský kraj','d'=>'Zprávy z kraje.','regions'=>['Středočeský kraj'],'langs'=>['cs']],
 'kraj-jhc'=>['g'=>'Kraje','n'=>'Jihočeský kraj','d'=>'Zprávy z kraje.','regions'=>['Jihočeský kraj'],'langs'=>['cs']],
 'kraj-plk'=>['g'=>'Kraje','n'=>'Plzeňský kraj','d'=>'Zprávy z kraje.','regions'=>['Plzeňský kraj'],'langs'=>['cs']],
 'kraj-kvk'=>['g'=>'Kraje','n'=>'Karlovarský kraj','d'=>'Zprávy z kraje.','regions'=>['Karlovarský kraj'],'langs'=>['cs']],
 'kraj-ulk'=>['g'=>'Kraje','n'=>'Ústecký kraj','d'=>'Zprávy z kraje.','regions'=>['Ústecký kraj'],'langs'=>['cs']],
 'kraj-hkk'=>['g'=>'Kraje','n'=>'Královéhradecký kraj','d'=>'Zprávy z kraje.','regions'=>['Královéhradecký kraj'],'langs'=>['cs']],
 'kraj-pak'=>['g'=>'Kraje','n'=>'Pardubický kraj','d'=>'Zprávy z kraje.','regions'=>['Pardubický kraj'],'langs'=>['cs']],
 'kraj-vys'=>['g'=>'Kraje','n'=>'Kraj Vysočina','d'=>'Zprávy z kraje.','regions'=>['Kraj Vysočina'],'langs'=>['cs']],
 'kraj-jhm'=>['g'=>'Kraje','n'=>'Jihomoravský kraj','d'=>'Zprávy z kraje.','regions'=>['Jihomoravský kraj'],'langs'=>['cs']],
 'kraj-olk'=>['g'=>'Kraje','n'=>'Olomoucký kraj','d'=>'Zprávy z kraje.','regions'=>['Olomoucký kraj'],'langs'=>['cs']],
 'kraj-msk'=>['g'=>'Kraje','n'=>'Moravskoslezský kraj','d'=>'Zprávy z kraje.','regions'=>['Moravskoslezský kraj'],'langs'=>['cs']],
 'kraj-zlk'=>['g'=>'Kraje','n'=>'Zlínský kraj','d'=>'Zprávy z kraje.','regions'=>['Zlínský kraj'],'langs'=>['cs']],
 'britanie'=>['g'=>'Evropa','n'=>'Velká Británie','d'=>'Britská média včetně veřejnoprávní BBC.','regions'=>['Velká Británie']],
 'nemecko'=>['g'=>'Evropa','n'=>'Německo','d'=>'Německá média (Deutsche Welle, Der Spiegel).','regions'=>['Německo']],
 'francie'=>['g'=>'Evropa','n'=>'Francie','d'=>'Francouzská média (France 24).','regions'=>['Francie']],
 'eu'=>['g'=>'Evropa','n'=>'Evropská unie a instituce','d'=>'Euronews a tiskové zprávy evropských institucí.','regions'=>['Evropa']],
 'usa'=>['g'=>'Amerika','n'=>'USA','d'=>'Americké agentury, deníky a rozhlas.','regions'=>['USA']],
 'ukrajina'=>['g'=>'Východní Evropa','n'=>'Ukrajina','d'=>'Ukrajinská média. Informace z válečné zóny jsou vždy z jedné strany konfliktu.','regions'=>['Ukrajina']],
 'rusko'=>['g'=>'Východní Evropa','n'=>'Rusko','d'=>'Ruská média – státem řízená jsou vždy označená a doplňujeme je druhou stranou.','regions'=>['Rusko']],
 'japonsko'=>['g'=>'Asie','n'=>'Japonsko','d'=>'Japonská média včetně veřejnoprávní NHK.','regions'=>['Japonsko']],
 'korea'=>['g'=>'Asie','n'=>'Jižní Korea','d'=>'Jihokorejská média.','regions'=>['Jižní Korea']],
 'cina'=>['g'=>'Asie','n'=>'Čína','d'=>'Čínská a hongkongská média – státní agentury jsou označené.','regions'=>['Čína']],
 'jvasie'=>['g'=>'Asie','n'=>'Jihovýchodní Asie','d'=>'Singapur, Vietnam a okolí.','regions'=>['Jihovýchodní Asie']],
 'blizky-vychod'=>['g'=>'Blízký východ','n'=>'Blízký východ','d'=>'Arabská média a izraelská média vedle sebe, aby bylo vidět víc stran.','regions'=>['Arabský svět','Izrael']],
 'ekonomika'=>['g'=>'Témata','n'=>'Ekonomika a trhy','d'=>'Ekonomika, trhy, ceny a firmy.','cats'=>['ekonomika'],'kw'=>'ekonomika'],
 'zdravi'=>['g'=>'Témata','n'=>'Zdraví','d'=>'Zdravotnictví, léky a prevence.','cats'=>['zdravi'],'kw'=>'zdravi'],
 'pocasi'=>['g'=>'Témata','n'=>'Počasí a varování','d'=>'Výstrahy, počasí a doprava v zimě.','cats'=>['pocasi'],'kw'=>'pocasi','langs'=>['cs']],
 'urady'=>['g'=>'Témata','n'=>'Úřady a ministerstva','d'=>'Zprávy přímo z webů ministerstev a celostátních úřadů. Kraje a obce mají své krajské kanály.','cats'=>['urady'],'jen_cr'=>1,'langs'=>['cs']],
 'firmy'=>['g'=>'Témata','n'=>'Firmy a technologie','d'=>'Tiskové zprávy firem – vlastní sdělení firem, ne nezávislé zpravodajství.','cats'=>['firmy']],
 'sport'=>['g'=>'Sport','n'=>'Sport – vše','d'=>'Všechny sporty, doma i ve světě.','cats'=>['sport'],'kw'=>'sport'],
 'hokej'=>['g'=>'Sport','n'=>'Hokej','d'=>'Extraliga, NHL, reprezentace.','srcs'=>['hokej-cz','ceskenoviny-hokej','nhl'],'kw'=>'hokej'],
 'fotbal'=>['g'=>'Sport','n'=>'Fotbal','d'=>'Česká liga, evropské soutěže, reprezentace.','srcs'=>['bbc-sport-football'],'kw'=>'fotbal'],
 'tenis'=>['g'=>'Sport','n'=>'Tenis','d'=>'Grand Slamy, ATP a WTA, čeští hráči.','srcs'=>['bbc-sport-tennis'],'kw'=>'tenis'],
 'zimni'=>['g'=>'Sport','n'=>'Zimní sporty','d'=>'Lyžování, biatlon, skoky, krasobruslení, curling a zimní olympijské sporty.','srcs'=>['bbc-sport-winter'],'kw'=>'zimni'],
 'letni'=>['g'=>'Sport','n'=>'Letní sporty','d'=>'Atletika, plavání, cyklistika, míčové a motoristické sporty, letní olympijské sporty.','srcs'=>['bbc-sport-athletics','bbc-sport-cycling'],'kw'=>'letni'],
 'kultura'=>['g'=>'Kultura a noc','n'=>'Kultura a umění','d'=>'Výstavy, divadlo, hudba, knihy a festivaly.','cats'=>['kultura'],'kw'=>'kultura','langs'=>['cs']],
 'film'=>['g'=>'Kultura a noc','n'=>'Film a kino','d'=>'Premiéry, festivaly, seriály a dění kolem filmu.','srcs'=>['idnes-kultura'],'kw'=>'film','langs'=>['cs']],
 'show'=>['g'=>'Kultura a noc','n'=>'Show-byznys a hudba','d'=>'Hudba, osobnosti, koncerty a noční život.','srcs'=>['idnes-lide'],'kw'=>'show','langs'=>['cs']],
 'sachy'=>['g'=>'Sport','n'=>'Šachy','d'=>'Turnaje, partie a šachový svět.','cats'=>['sachy'],'kw'=>'sachy'],
 /* staré adresy kanálů zůstávají funkční pro dřívější odběratele, v přehledu se neukazují */
 'evropa'=>['hide'=>1,'g'=>'Evropa','n'=>'Evropa (sloučeno)','d'=>'','regions'=>['Evropa','Německo','Francie','Velká Británie']],
 'vychod'=>['hide'=>1,'g'=>'Východní Evropa','n'=>'Ukrajina a Rusko (sloučeno)','d'=>'','regions'=>['Ukrajina','Rusko']],
 'asie'=>['hide'=>1,'g'=>'Asie','n'=>'Asie a Blízký východ (sloučeno)','d'=>'','regions'=>['Japonsko','Čína','Jižní Korea','Jihovýchodní Asie','Arabský svět','Izrael']],
];

/* ---------- pomocné ---------- */
function rd($f){if(!is_file($f))return null;$s=file_get_contents($f);return substr($s,strlen(GUARD));}
function wr($f,$s){$t=$f.'.tmp'.getmypid();file_put_contents($t,GUARD.$s,LOCK_EX);rename($t,$f);}
function blocked($u,$B){$h=strtolower(preg_replace('/^www\./','',(string)parse_url($u,PHP_URL_HOST)));foreach($B as $d){if($h===$d||str_ends_with($h,'.'.$d)||(strpos($d,'.')===false&&strpos($h,$d)!==false))return true;}return false;}
function x($s){return htmlspecialchars((string)$s,ENT_XML1|ENT_QUOTES,'UTF-8');}
function base_url(){$s=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')||($_SERVER['HTTP_X_FORWARDED_PROTO']??'')==='https'?'https':'http';
  $h=preg_replace('/[^a-z0-9.:-]/i','',$_SERVER['HTTP_HOST']??'localhost');return $s.'://'.$h;}

/* ---------- stažení jednoho zdroje (podmíněný dotaz, mezipaměť, útlum při chybě) ---------- */
function fetch_one($id,$force=false){
  global $REG,$BLOCKED,$DATA;$dir="$DATA/feedcache";
  if(!isset($REG[$id]))return ['ok'=>false,'id'=>$id,'error'=>'zdroj není v registru povolených kanálů'];
  $url=$REG[$id]['url'];$every=$REG[$id]['every'];
  if(blocked($url,$BLOCKED))return ['ok'=>false,'id'=>$id,'error'=>'zakázané médium'];
  $mf="$dir/$id.meta.php"; $xf="$dir/$id.xml.php";
  $meta=json_decode((string)rd($mf),true)?:[];
  $age=isset($meta['fetched'])?time()-$meta['fetched']:PHP_INT_MAX;$typ=$REG[$id]['typ']??'rss';
  if($typ==='auto'&&!empty($meta['err'])&&empty($meta['nalezeno']))$every=max($every,720);   /* nefunkční web zkoušíme dvakrát denně, ne každou hodinu */
  if(!$force&&is_file($xf)&&$age<$every*60)
    return ['ok'=>true,'id'=>$id,'status'=>'cache','http'=>$meta['http']??200,'fetched'=>gmdate('c',$meta['fetched']),'lastModified'=>$meta['lastmod']??null,'xml'=>rd($xf)];
  if(!$force&&!is_file($xf)&&!empty($meta['err'])&&$age<max(10,$every)*60)
    return ['ok'=>false,'id'=>$id,'http'=>$meta['http']??0,'error'=>$meta['err'].' (další pokus za '.ceil((max(10,$every)*60-$age)/60).' min)'];
  if($typ!=='rss'){$chyba='';
    if($typ==='auto'){$N=$meta['nalezeno']??null;
      if(!$N||(!empty($meta['err'])&&time()-$N['kdy']>86400)){$N=najdi_aktuality($url,(string)($REG[$id]['klic']??''),$chyba);if($N){if(($meta['nalezeno']['url']??'')!==$N['url'])unset($meta['videno'],$meta['etag'],$meta['lastmod']);$meta['nalezeno']=$N;}}
      if($N){$url=$N['url'];$typ=$N['typ'];}}
    if($chyba===''&&!robots_ok($url))$chyba='web automatické čtení zakazuje (robots.txt)';
    if($chyba===''&&blocked($url,$BLOCKED))$chyba='zakázané médium';
    if($chyba!==''){$meta['fetched']=time();$meta['http']=0;$meta['err']=$chyba;wr($mf,json_encode($meta));return ['ok'=>false,'id'=>$id,'http'=>0,'error'=>$chyba];}}
  $h=['User-Agent: NaseTV-FeedBot/1.0 (nezavisly verejny portal; kontakt pres web)','Accept: application/rss+xml, application/atom+xml, application/xml;q=0.9, text/xml;q=0.8, */*;q=0.5'];
  if(is_file($xf)){if(!empty($meta['etag']))$h[]='If-None-Match: '.$meta['etag'];if(!empty($meta['lastmod']))$h[]='If-Modified-Since: '.$meta['lastmod'];}
  $resp=[];$c=curl_init($url);
  curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_MAXREDIRS=>3,CURLOPT_TIMEOUT=>10,CURLOPT_CONNECTTIMEOUT=>5,
    CURLOPT_HTTPHEADER=>$h,CURLOPT_ENCODING=>'',CURLOPT_HTTP_VERSION=>CURL_HTTP_VERSION_1_1,CURLOPT_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS,CURLOPT_REDIR_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS,
    CURLOPT_NOPROGRESS=>false,CURLOPT_PROGRESSFUNCTION=>function($r,$dt,$d){return $d>MAX_BYTES?1:0;},
    CURLOPT_HEADERFUNCTION=>function($ch,$line)use(&$resp){$p=explode(':',$line,2);if(count($p)==2)$resp[strtolower(trim($p[0]))]=trim($p[1]);return strlen($line);}]);
  $body=curl_exec($c);$code=curl_getinfo($c,CURLINFO_RESPONSE_CODE);$err=curl_error($c);$final=curl_getinfo($c,CURLINFO_EFFECTIVE_URL);curl_close($c);
  if($final&&blocked($final,$BLOCKED))return ['ok'=>false,'id'=>$id,'error'=>'přesměrování na zakázané médium'];
  $meta['fetched']=time();$meta['http']=$code;
  if($code==304&&is_file($xf)){wr($mf,json_encode($meta));
    return ['ok'=>true,'id'=>$id,'status'=>'unchanged','http'=>304,'fetched'=>gmdate('c'),'lastModified'=>$meta['lastmod']??null,'xml'=>rd($xf)];}
  if($body===false||$code<200||$code>=300){$meta['err']=$err?:('HTTP '.$code);wr($mf,json_encode($meta));
    $o=['ok'=>false,'id'=>$id,'http'=>$code,'error'=>$meta['err']];
    if(is_file($xf)){$o['ok']=true;$o['status']='cache';$o['stale']=true;$o['xml']=rd($xf);$o['lastModified']=$meta['lastmod']??null;}
    return $o;}
  if($typ==='web'){$body=web_na_rss($body,$final?:$url,$meta);if($body===''){$meta['err']='na stránce není seznam aktualit';wr($mf,json_encode($meta));return ['ok'=>false,'id'=>$id,'http'=>$code,'error'=>$meta['err']];}}
  if(!preg_match('/<([a-z0-9]+:)?(rss|feed|RDF|alert)[\s>]/i',substr($body,0,4000))){$meta['err']='odpověď není RSS/Atom';wr($mf,json_encode($meta));return ['ok'=>false,'id'=>$id,'http'=>$code,'error'=>$meta['err']];}
  unset($meta['err']);$meta['etag']=$resp['etag']??null;$meta['lastmod']=$resp['last-modified']??null;
  wr($xf,$body);wr($mf,json_encode($meta));
  return ['ok'=>true,'id'=>$id,'status'=>'new','http'=>$code,'fetched'=>gmdate('c'),'lastModified'=>$meta['lastmod'],'xml'=>$body];
}
/* stránka se seznamem aktualit bez RSS → RSS. Nové = odkaz, který tu minule nebyl; první načtení jen zapamatuje, co už tu visí. */
function web_get($u,&$k=0,&$kam=''){$c=curl_init($u);curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_MAXREDIRS=>2,CURLOPT_TIMEOUT=>6,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_ENCODING=>'',
    CURLOPT_USERAGENT=>'NaseTV-FeedBot/1.0 (nezavisly verejny portal; kontakt pres web)',CURLOPT_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS,CURLOPT_REDIR_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS,
    CURLOPT_NOPROGRESS=>false,CURLOPT_PROGRESSFUNCTION=>function($r,$dt,$d){return $d>MAX_BYTES?1:0;}]);
  $b=curl_exec($c);$k=curl_getinfo($c,CURLINFO_RESPONSE_CODE);$kam=(string)curl_getinfo($c,CURLINFO_EFFECTIVE_URL);curl_close($c);return $k===200?(string)$b:'';}
function web_host($u){return preg_replace('/^www\./','',strtolower((string)parse_url($u,PHP_URL_HOST)));}
/* robots.txt: pravidla pro našeho robota, jinak pro všechny (*); vyhrává nejdelší shoda. Bez souboru je čtení dovolené, při chybě serveru ne. */
function robots_pravidla($txt){$sk=[];$ua=[];$psal=false;foreach(preg_split('/\r\n|\r|\n/',(string)$txt) as $r){$r=trim(preg_replace('/#.*/','',$r));if(!preg_match('/^([a-z-]+)\s*:\s*(.*)$/i',$r,$m))continue;$k=strtolower($m[1]);
    if($k==='user-agent'){if($psal){$ua=[];$psal=false;}$ua[]=strtolower($m[2]);}elseif($k==='allow'||$k==='disallow'){$psal=true;foreach($ua as $a){$sk[$a]=$sk[$a]??[];if($m[2]!=='')$sk[$a][]=[$k==='allow',$m[2]];}}}
  foreach($sk as $a=>$p)if($a!=='*'&&strpos('nasetv-feedbot',$a)!==false)return $p;return $sk['*']??[];}
function robots_smi($P,$cesta){$n=-1;$ok=true;foreach($P as [$smi,$vz]){$re='~^'.str_replace(['\\*','\\$'],['.*','$'],preg_quote($vz,'~')).'~';if(preg_match($re,$cesta)&&(strlen($vz)>$n||(strlen($vz)===$n&&$smi))){$n=strlen($vz);$ok=$smi;}}return $ok;}
function robots_ok($u){global $DATA;static $R=[];$p=parse_url($u);$h=($p['scheme']??'https').'://'.($p['host']??'').(isset($p['port'])?':'.$p['port']:'');$f="$DATA/feedcache/robots-".md5($h).'.json.php';
  if(!isset($R[$h])){$j=json_decode((string)rd($f),true);if(!$j||time()-$j['kdy']>86400){$t=web_get($h.'/robots.txt',$kod);$j=['kdy'=>time(),'web'=>$h,'p'=>$kod===200&&!preg_match('/<html/i',substr($t,0,500))?robots_pravidla($t):($kod>=500||$kod===429?[[false,'/']]:[])];wr($f,json_encode($j));}$R[$h]=$j['p'];}
  return robots_smi($R[$h],($p['path']??'/').(isset($p['query'])?'?'.$p['query']:''));}
/* z úvodní stránky najde RSS, nebo stránku s tiskovými zprávami či aktualitami */
function web_kam($h,$base){$p=parse_url($base);$root=($p['scheme']??'https').'://'.($p['host']??'').(isset($p['port'])?':'.$p['port']:'');$h=trim(html_entity_decode($h,ENT_QUOTES|ENT_HTML5,'UTF-8'));
  if($h===''||$h[0]==='#'||preg_match('~^(mailto|tel|javascript|data):~i',$h))return '';if(strpos($h,'//')===0)$h='https:'.$h;elseif($h[0]==='/')$h=$root.$h;elseif($h[0]==='?')$h=$root.($p['path']??'/').$h;elseif(!preg_match('~^https?://~i',$h))$h=$root.preg_replace('~/[^/]*$~','/',$p['path']??'/').$h;
  return preg_replace('/#.*$/','',$h);}
function web_rss($d,$base){if(!$d)return '';$K=[];
  foreach($d->getElementsByTagName('link') as $l)if(stripos($l->getAttribute('rel'),'alternate')!==false&&preg_match('~(rss|atom)\+xml~i',$l->getAttribute('type')))$K[]=[$l->getAttribute('href'),$l->getAttribute('title')];
  foreach($d->getElementsByTagName('a') as $a)if(preg_match('~\brss\b~i',$a->textContent.' '.$a->getAttribute('title')))$K[]=[$a->getAttribute('href'),$a->textContent];
  $n=0;foreach($K as [$h,$t]){$u=web_kam($h,$base);if($u===''||web_host($u)!==web_host($base)||preg_match('~koment|comment|desk[ay]|kalend|akce|zakázk|volná~iu',$t.' '.$u))continue;if(++$n>2)break;if(!robots_ok($u))continue;
    $I=parse_items(web_get($u));$max=0;foreach($I as $i)$max=max($max,(int)$i['ts']);if(count($I)>=2&&$max>time()-90*86400)return $u;}
  return '';}
function najdi_aktuality($home,$klic,&$chyba){$chyba='';if(!robots_ok($home)){$chyba='web automatické čtení zakazuje (robots.txt)';return null;}
  $html=web_get($home,$kod,$kam);if($html===''){$chyba='úvodní stránka neodpovídá'.($kod?" (HTTP $kod)":'');return null;}$home=$kam?:$home;$d=web_dom($html);
  $bez=function($s){return strtr(mb_strtolower($s,'UTF-8'),['á'=>'a','č'=>'c','ď'=>'d','é'=>'e','ě'=>'e','í'=>'i','ň'=>'n','ó'=>'o','ř'=>'r','š'=>'s','ť'=>'t','ú'=>'u','ů'=>'u','ý'=>'y','ž'=>'z']);};
  if($klic!==''&&strpos($bez(clean_text($html,200000)),$klic)===false){$chyba='na adrese je jiný web (chybí „'.$klic.'“)';return null;}
  if($u=web_rss($d,$home))return ['typ'=>'rss','url'=>$u,'kdy'=>time()];
  $K=[];if($d)foreach($d->getElementsByTagName('a') as $a){$t=$bez(clean_text($a->textContent.' '.$a->getAttribute('title'),120));$u=web_kam($a->getAttribute('href'),$home);if($u===''||mb_strlen($t)>70||web_host($u)!==web_host($home)||preg_match('~\.(pdf|docx?)$~i',$u))continue;
    $b=preg_match('~tiskov[ey] (zprav|servis|centr)~',$t)?6:(preg_match('~aktualit|aktualne~',$t)?5:(preg_match('~novink~',$t)?4:(preg_match('~pro media|media~',$t)?3:(preg_match('~zpravy~',$t)?2:0))));if($b&&$b>($K[$u]??0))$K[$u]=$b;}
  arsort($K);$nej=['n'=>count(web_odkazy($html,$home)),'url'=>$home];$i=0;
  foreach($K as $u=>$b){if(++$i>3)break;if(!robots_ok($u))continue;$h2=web_get($u,$k2,$kam2);if($h2==='')continue;$u=$kam2?:$u;if(web_host($u)!==web_host($home))continue;if($r=web_rss(web_dom($h2),$u))return ['typ'=>'rss','url'=>$r,'kdy'=>time()];
    if(count(web_odkazy($h2,$u))>=4)return ['typ'=>'web','url'=>$u,'kdy'=>time()];}
  if($nej['n']>=5)return ['typ'=>'web','url'=>$nej['url'],'kdy'=>time()];$chyba='na webu se nenašly aktuality';return null;}
function web_dom($html){$d=new DOMDocument();return @$d->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING|LIBXML_COMPACT)?$d:null;}
function web_odkazy($html,$base){$d=web_dom($html);$o=[];if(!$d)return $o;$p=parse_url($base);$cesta=rtrim($p['path']??'/','/');
  foreach($d->getElementsByTagName('a') as $a){$h=web_kam($a->getAttribute('href'),$base);if($h==='')continue;$n=null;foreach(['h1','h2','h3','h4','h5'] as $hh)if($n=$a->getElementsByTagName($hh)->item(0))break;
    $t=clean_text($n?$n->textContent:$a->textContent,240);   /* titulek bez data na začátku a bez „číst více“ na konci */
    $t=trim(preg_replace(['~^\d{1,2}\.\s*\d{1,2}\.\s*\d{4}(\s+\d{1,2}[:.]\d{2})?\s*[-–|]?\s*~u','~\s*(číst (více|dál|celé)|více( informací)?|celý článek|zobrazit( více)?|přečíst)\s*[»›→]?$~iu'],'',$t));
    if(preg_match('~úřední desk|cookie|přístupnost|osobních údajů|mapa stránek|přeskočit|přejít na|úřední hodiny|povinně zveřej|svobodný přístup|kontakty~iu',$t))continue;
    $q=parse_url($h);if(web_host($h)!==web_host($base)||preg_match('/\.(pdf|docx?|xlsx?|zip|jpe?g|png)$/i',$q['path']??''))continue;
    /* zpráva = delší titulek a adresa hlubší než seznam nebo s číslem */
    if(mb_strlen($t)<25||count(preg_split('/\s+/u',$t))<4)continue;$c=rtrim($q['path']??'','/');
    if($c===$cesta||(strlen($c)<=strlen($cesta)&&!preg_match('/\d/',$c)))continue;
    $h=preg_replace('/#.*$/','',$h);if(!isset($o[$h]))$o[$h]=$t;if(count($o)>=60)break;}
  return $o;}
function web_popis($html){$d=web_dom($html);if(!$d)return '';$og='';foreach($d->getElementsByTagName('meta') as $m){$n=strtolower($m->getAttribute('name')?:$m->getAttribute('property'));if($n==='description'||$n==='og:description')if(mb_strlen($m->getAttribute('content'))>mb_strlen($og))$og=$m->getAttribute('content');}
  $og=clean_text($og,600);if(mb_strlen($og)>=80)return $og;
  foreach($d->getElementsByTagName('p') as $x){$t=clean_text($x->textContent,600);if(mb_strlen($t)>=80&&!preg_match('/cookie|souhlas/iu',$t))return $t;}return $og;}
function web_na_rss($html,$base,&$meta){$L=web_odkazy($html,$base);if(count($L)<3)return '';$V=$meta['videno']??null;$prvni=!is_array($V);$V=$V?:[];$now=time();$st=0;
  foreach($L as $h=>$t){if(isset($V[$h]))continue;$V[$h]=['ts'=>$prvni?0:$now,'t'=>$t,'d'=>''];if(!$prvni&&$st<4){if(robots_ok($h))$V[$h]['d']=web_popis(web_get($h));$st++;}}
  uasort($V,function($a,$b){return $b['ts']<=>$a['ts'];});$V=array_slice($V,0,300,true);$meta['videno']=$V;
  $s='<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"><channel><title>web</title>';
  foreach($V as $h=>$v)if($v['ts']>$now-KEEP_HOURS*3600)$s.='<item><title>'.x($v['t']).'</title><link>'.x($h).'</link><description>'.x($v['d']).'</description><pubDate>'.gmdate(DATE_RSS,$v['ts']).'</pubDate></item>';
  return $s.'</channel></rss>';}
/* obnoví zdroje, kterým uplynul interval – nejvýš $budget sekund (pomalé zdroje dojdou příště) */
function refresh_stale($budget=15){global $REG,$DATA;$t0=microtime(true);$n=0;
  /* nejdřív ty, které jsou nejdéle nenačtené – ať se na pomalé konce seznamu dostane řada */
  $age=[];foreach($REG as $id=>$r){$m=json_decode((string)rd("$DATA/feedcache/$id.meta.php"),true)?:[];$age[$id]=$m['fetched']??0;}asort($age);
  foreach(array_keys($age) as $id){if(microtime(true)-$t0>$budget)break;$o=fetch_one($id);if(($o['status']??'')==='new'||($o['status']??'')==='unchanged')$n++;}return $n;}

/* ---------- rozbor RSS / Atom / RDF ---------- */
function clean_text($s,$max=320){$s=html_entity_decode(strip_tags(html_entity_decode((string)$s,ENT_QUOTES|ENT_HTML5,'UTF-8')),ENT_QUOTES|ENT_HTML5,'UTF-8'); /* některé zdroje kódují entity dvakrát */$s=trim(preg_replace('/\s+/u',' ',$s));
  if(mb_strlen($s)>$max){$s=mb_substr($s,0,$max);$s=preg_replace('/\s+\S*$/u','',$s).'…';}return $s;}
function child($n,$names){foreach($n->childNodes as $c){if($c->nodeType===1&&in_array($c->localName,$names,true))return $c;}return null;}
function parse_items($xml){
  $out=[];if(!$xml)return $out;$d=new DOMDocument();
  if(!@$d->loadXML($xml,LIBXML_NONET|LIBXML_NOCDATA|LIBXML_NOERROR|LIBXML_NOWARNING|LIBXML_COMPACT))return $out;
  $nodes=[];foreach(['item','entry'] as $t)foreach($d->getElementsByTagNameNS('*',$t) as $n)$nodes[]=$n;
  if(!$nodes)foreach(['item','entry'] as $t)foreach($d->getElementsByTagName($t) as $n)$nodes[]=$n;
  foreach(array_slice($nodes,0,80) as $n){
    $t=child($n,['title']);$title=$t?clean_text($t->textContent,240):'';if($title==='')continue;
    $link='';foreach($n->childNodes as $c){if($c->nodeType===1&&$c->localName==='link'){$href=$c->getAttribute('href');$rel=$c->getAttribute('rel');
        if($href&&($rel===''||$rel==='alternate')){$link=$href;break;}if(!$href&&trim($c->textContent)){$link=trim($c->textContent);break;}}}
    if(!$link&&($g=child($n,['guid']))&&preg_match('#^https?://#',trim($g->textContent)))$link=trim($g->textContent);
    $ds=child($n,['pubDate','published','updated','date']);$ts=$ds?strtotime(trim($ds->textContent)):false;
    $de=child($n,['description','summary','encoded','content']);
    $out[]=['title'=>$title,'link'=>$link,'desc'=>$de?clean_text($de->textContent):'','ts'=>$ts?:null];
  }
  return $out;
}

/* ---------- slučování stejných zpráv z různých zdrojů ---------- */
function norm_tokens($s){$s=mb_strtolower($s,'UTF-8');
  $s=strtr($s,['á'=>'a','č'=>'c','ď'=>'d','é'=>'e','ě'=>'e','í'=>'i','ň'=>'n','ó'=>'o','ř'=>'r','š'=>'s','ť'=>'t','ú'=>'u','ů'=>'u','ý'=>'y','ž'=>'z','ä'=>'a','ö'=>'o','ü'=>'u','ľ'=>'l','ĺ'=>'l','ô'=>'o']);
  $w=preg_split('/[^\p{L}\p{N}]+/u',$s,-1,PREG_SPLIT_NO_EMPTY);$t=[];
  foreach($w as $x){if(mb_strlen($x)<4)continue;$t[mb_substr($x,0,6)]=1;} /* kmen ~ prvních 6 znaků (pády, časy) */
  return array_keys($t);}
function kw_hit($text,$list){$t=mb_strtolower($text,'UTF-8');foreach($list as $k)if(mb_strpos($t,$k)!==false)return true;return false;}

/* ---------- sestavení všech našich kanálů ---------- */
function build_channels($refreshBudget=15){
  global $REG,$CHANNELS,$KW,$DATA;
  $lock=fopen("$DATA/channels/.lock",'c');if(!flock($lock,LOCK_EX|LOCK_NB)){return false;} /* právě staví jiný požadavek */
  @set_time_limit(60);ignore_user_abort(true);
  $refreshed=$refreshBudget>0?refresh_stale($refreshBudget):0;
  $now=time();$min=$now-KEEP_HOURS*3600;$items=[];$srcStat=[];
  foreach($REG as $id=>$r){$xml=rd("$DATA/feedcache/$id.xml.php");$meta=json_decode((string)rd("$DATA/feedcache/$id.meta.php"),true)?:[];
    $L=parse_items($xml);$cnt=0;
    foreach($L as $it){$ts=$it['ts']??$meta['fetched']??$now;if($ts<$min||$ts>$now+3600)continue;$it['ts']=min($ts,$now);$it['src']=$id;$it['tok']=norm_tokens($it['title']);$items[]=$it;$cnt++;}
    $srcStat[$id]=['items'=>$cnt,'fetched'=>$meta['fetched']??null,'err'=>$meta['err']??null];}
  usort($items,function($a,$b){return $b['ts']<=>$a['ts'];});
  /* shluky: stejný jazyk, sdílí ≥3 kmeny a Jaccard ≥ 0,45 */
  $cl=[];$idx=[];
  foreach($items as $it){$lang=$REG[$it['src']]['lang'];$cand=[];
    foreach($it['tok'] as $k)foreach($idx[$lang.'|'.$k]??[] as $ci)$cand[$ci]=($cand[$ci]??0)+1;
    $best=-1;$bs=0;foreach($cand as $ci=>$sh){if($sh<3)continue;$u=count($it['tok'])+count($cl[$ci]['tok'])-$sh;$j=$u?$sh/$u:0;if($j>=0.45&&$j>$bs){$bs=$j;$best=$ci;}}
    if($best>=0){$c=&$cl[$best];if(!in_array($it['src'],$c['srcs'],true)){$c['srcs'][]=$it['src'];$c['links'][$it['src']]=$it['link'];}
      if($REG[$it['src']]['trust']>$REG[$c['main']]['trust']){$c['main']=$it['src'];$c['title']=$it['title'];$c['link']=$it['link'];if($it['desc'])$c['desc']=$it['desc'];}
      $c['first']=min($c['first'],$it['ts']);$c['last']=max($c['last'],$it['ts']);unset($c);continue;}
    $ci=count($cl);$cl[]=['title'=>$it['title'],'link'=>$it['link'],'desc'=>$it['desc'],'main'=>$it['src'],'srcs'=>[$it['src']],'links'=>[$it['src']=>$it['link']],'first'=>$it['ts'],'last'=>$it['ts'],'tok'=>$it['tok'],'lang'=>$lang];
    foreach($it['tok'] as $k)$idx[$lang.'|'.$k][]=$ci;}
  /* zařazení do kanálů */
  $urad=function($c)use($REG){foreach($c['srcs'] as $s)if(mb_stripos((string)$REG[$s]['owner'],'úřad')!==false)return 1;return 0;};
  $pubs=function($c)use($REG){$p=[];foreach($c['srcs'] as $s)$p[$REG[$s]['pub']?:$REG[$s]['name']]=1;return count($p);};
  $out=[];
  foreach($CHANNELS as $k=>$ch){$sel=[];
    foreach($cl as $c){$m=$REG[$c['main']];$text=$c['title'].' '.$c['desc'];$hit=false;
      if(($ch['rule']??'')==='top'){ if($c['lang']==='cs'&&$m['cat']==='zpravy-cr'&&$now-$c['last']<18*3600)$hit=true; }
      else{ foreach($c['srcs'] as $s){$r=$REG[$s];if(!empty($ch['jen_cr'])&&$r['region']!=='ČR')continue;if(in_array($r['cat'],$ch['cats']??[],true)||($r['cat']!=='firmy'&&in_array($r['region'],$ch['regions']??[],true))||in_array($s,$ch['srcs']??[],true)){$hit=true;break;}}
        if(!$hit&&!empty($ch['kw'])&&kw_hit($text,$KW[$ch['kw']]))$hit=true;
        if($hit&&!empty($ch['langs'])&&!in_array($c['lang'],$ch['langs'],true))$hit=false;
        if($hit&&$k==='liberecko'&&$m['cat']!=='region'&&!kw_hit($text,$KW['region']))$hit=false;}
      if($hit)$sel[]=$c;}
    if(($ch['rule']??'')==='top')usort($sel,function($a,$b)use($pubs,$REG,$now){$sa=$pubs($a)*3+$REG[$a['main']]['trust']-($now-$a['last'])/10800;$sb=$pubs($b)*3+$REG[$b['main']]['trust']-($now-$b['last'])/10800;return $sb<=>$sa;});
    else usort($sel,function($a,$b){return $b['last']<=>$a['last'];});
    $sel=array_slice($sel,0,($ch['rule']??'')==='top'?30:60);
    $out[$k]=['n'=>count($sel),'top'=>array_map(function($c){return $c['title'];},array_slice($sel,0,3)),'srcs'=>[]];
    foreach($sel as $c)foreach($c['srcs'] as $s)$out[$k]['srcs'][$s]=1;$out[$k]['srcs']=array_keys($out[$k]['srcs']);
    wr("$DATA/channels/$k.xml.php",channel_xml($k,$ch,$sel,$pubs,$urad));}
  wr("$DATA/channels/index.json.php",json_encode(['built'=>$now,'refreshed'=>$refreshed,'items'=>count($items),'clusters'=>count($cl),'channels'=>$out,'sources'=>$srcStat],JSON_UNESCAPED_UNICODE));
  flock($lock,LOCK_UN);return true;
}
function channel_xml($k,$ch,$sel,$pubs,$urad){global $REG;$b=base_url();
  $s='<?xml version="1.0" encoding="UTF-8"?>'."\n".'<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:ntv="'.NTV_NS.'"><channel>';
  $s.='<title>'.x('Naše TV – '.$ch['n']).'</title><link>'.x($b.'/zdroje/').'</link><description>'.x($ch['d']).'</description><language>cs</language>';
  $s.='<atom:link href="'.x($b.'/zdroje/rss.php?k='.$k).'" rel="self" type="application/rss+xml"/><lastBuildDate>'.gmdate(DATE_RSS).'</lastBuildDate><ttl>10</ttl>';
  $s.='<generator>Agregátor zdrojů Naše TV</generator>';
  foreach($sel as $c){$m=$REG[$c['main']];$also=[];foreach($c['srcs'] as $sid)if($sid!==$c['main'])$also[]=$REG[$sid]['name'];
    $state=(mb_stripos($m['owner'],'stát')!==false)?1:0;
    $s.='<item><title>'.x($c['title']).'</title><link>'.x($c['link']).'</link>';
    if($c['desc'])$s.='<description>'.x($c['desc']).'</description>';
    $s.='<pubDate>'.gmdate(DATE_RSS,$c['last']).'</pubDate><guid isPermaLink="false">ntv-'.substr(md5($c['main'].'|'.$c['title']),0,16).'</guid>';
    $s.='<category>'.x($ch['n']).'</category><source url="'.x($m['url']).'">'.x($m['name']).'</source>';
    $s.='<ntv:source id="'.x($c['main']).'" trust="'.$m['trust'].'" owner="'.x($m['owner']).'" lang="'.x($c['lang']).'" region="'.x($m['region']).'" state="'.$state.'"/>';
    $s.='<ntv:confirmed>'.$pubs($c).'</ntv:confirmed>';if($urad($c))$s.='<ntv:official>1</ntv:official>';
    if($also)$s.='<ntv:also>'.x(implode(', ',$also)).'</ntv:also>';
    $s.='</item>';}
  return $s.'</channel></rss>';
}
function channels_index($maxAge=CHANNEL_TTL,$budget=15){global $DATA;$f="$DATA/channels/index.json.php";$j=json_decode((string)rd($f),true);
  if(!$j||time()-($j['built']??0)>$maxAge){build_channels($budget);$j=json_decode((string)rd($f),true);}return $j?:[];}
/* veřejné stránky: hned vrátí poslední stav a kanály přestaví až po odeslání odpovědi (návštěvník nečeká) */
$NTV_LATE=false;
function channels_index_fast(){global $DATA,$NTV_LATE;$j=json_decode((string)rd("$DATA/channels/index.json.php"),true);
  if(!$j)return channels_index(CHANNEL_TTL,8);
  if(time()-($j['built']??0)>CHANNEL_TTL)$NTV_LATE=true;return $j;}
function finish_and_rebuild(){global $NTV_LATE;if(!$NTV_LATE)return;
  if(function_exists('fastcgi_finish_request'))fastcgi_finish_request();elseif(function_exists('litespeed_finish_request'))litespeed_finish_request();else{@ob_end_flush();flush();}
  ignore_user_abort(true);build_channels(25);}

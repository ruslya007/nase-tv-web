<?php
/* Naše TV – Agregátor zdrojů: stahování kanálů z registru, mezipaměť, rozbor RSS/Atom/RDF, slučování duplicit a výstup našich kanálů.
   Používají ho: studio/feed.php (načítač pro studio), zdroje/rss.php (naše RSS kanály), zdroje/index.php (přehled). */
if(basename($_SERVER['SCRIPT_FILENAME']??'')===basename(__FILE__)){http_response_code(404);exit;}
const NTV_NS='https://freecztv.online/ns/ntv';
const MAX_BYTES=3145728;
const GUARD="<?php http_response_code(404);exit;?>\n";
const CHANNEL_TTL=600;     /* jak často se kanály přestavují (s) */
const HLEDANI_VERZE=2;     /* změna způsobu hledání aktualit: weby typu auto se načtou znovu od začátku */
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
 'sachy'=>['šach','chess',' fide ',' fide,','grandmaster','velmistr'],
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
 'kraj-pha'=>['g'=>'Kraje','n'=>'Hlavní město Praha','d'=>'Krajský úřad, města, regionální média a místní výrobci.','regions'=>['Hlavní město Praha'],'langs'=>['cs']],
 'kraj-stc'=>['g'=>'Kraje','n'=>'Středočeský kraj','d'=>'Krajský úřad, města, regionální média a místní výrobci.','regions'=>['Středočeský kraj'],'langs'=>['cs']],
 'kraj-jhc'=>['g'=>'Kraje','n'=>'Jihočeský kraj','d'=>'Krajský úřad, města, regionální média a místní výrobci.','regions'=>['Jihočeský kraj'],'langs'=>['cs']],
 'kraj-plk'=>['g'=>'Kraje','n'=>'Plzeňský kraj','d'=>'Krajský úřad, města, regionální média a místní výrobci.','regions'=>['Plzeňský kraj'],'langs'=>['cs']],
 'kraj-kvk'=>['g'=>'Kraje','n'=>'Karlovarský kraj','d'=>'Krajský úřad, města, regionální média a místní výrobci.','regions'=>['Karlovarský kraj'],'langs'=>['cs']],
 'kraj-ulk'=>['g'=>'Kraje','n'=>'Ústecký kraj','d'=>'Krajský úřad, města, regionální média a místní výrobci.','regions'=>['Ústecký kraj'],'langs'=>['cs']],
 'kraj-hkk'=>['g'=>'Kraje','n'=>'Královéhradecký kraj','d'=>'Krajský úřad, města, regionální média a místní výrobci.','regions'=>['Královéhradecký kraj'],'langs'=>['cs']],
 'kraj-pak'=>['g'=>'Kraje','n'=>'Pardubický kraj','d'=>'Krajský úřad, města, regionální média a místní výrobci.','regions'=>['Pardubický kraj'],'langs'=>['cs']],
 'kraj-vys'=>['g'=>'Kraje','n'=>'Kraj Vysočina','d'=>'Krajský úřad, města, regionální média a místní výrobci.','regions'=>['Kraj Vysočina'],'langs'=>['cs']],
 'kraj-jhm'=>['g'=>'Kraje','n'=>'Jihomoravský kraj','d'=>'Krajský úřad, města, regionální média a místní výrobci.','regions'=>['Jihomoravský kraj'],'langs'=>['cs']],
 'kraj-olk'=>['g'=>'Kraje','n'=>'Olomoucký kraj','d'=>'Krajský úřad, města, regionální média a místní výrobci.','regions'=>['Olomoucký kraj'],'langs'=>['cs']],
 'kraj-msk'=>['g'=>'Kraje','n'=>'Moravskoslezský kraj','d'=>'Krajský úřad, města, regionální média a místní výrobci.','regions'=>['Moravskoslezský kraj'],'langs'=>['cs']],
 'kraj-zlk'=>['g'=>'Kraje','n'=>'Zlínský kraj','d'=>'Krajský úřad, města, regionální média a místní výrobci.','regions'=>['Zlínský kraj'],'langs'=>['cs']],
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
 'samosprava'=>['g'=>'Témata','n'=>'Kraje, města a obce','d'=>'Zprávy přímo z webů krajských úřadů a radnic z celého Česka.','cats'=>['urady'],'jen_kraje'=>1,'langs'=>['cs']],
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
  $url=$REG[$id]['url'];
  if(blocked($url,$BLOCKED))return ['ok'=>false,'id'=>$id,'error'=>'zakázané médium'];
  $mf="$dir/$id.meta.php"; $xf="$dir/$id.xml.php";
  $meta=json_decode((string)rd($mf),true)?:[];
  $age=isset($meta['fetched'])?time()-$meta['fetched']:PHP_INT_MAX;$typ=$REG[$id]['typ']??'rss';if($typ==='auto'&&($meta['hv']??0)!==HLEDANI_VERZE){$meta=['hv'=>HLEDANI_VERZE];$age=PHP_INT_MAX;}$every=zdroj_every($id,$meta);
  if(!$force&&is_file($xf)&&$age<$every*60)
    return ['ok'=>true,'id'=>$id,'status'=>'cache','http'=>$meta['http']??200,'fetched'=>gmdate('c',$meta['fetched']),'lastModified'=>$meta['lastmod']??null,'xml'=>rd($xf)];
  if(!$force&&!is_file($xf)&&!empty($meta['err'])&&$age<max(10,$every)*60)
    return ['ok'=>false,'id'=>$id,'http'=>$meta['http']??0,'error'=>$meta['err'].' (další pokus za '.ceil((max(10,$every)*60-$age)/60).' min)'];
  if($typ==='cap'){$chyba='';$body=cap_nacti($url,$meta,$chyba);$meta['fetched']=time();$meta['http']=$chyba===''?200:0;
    if($chyba!==''){$meta['err']=$chyba;$meta['chyb']=min(9,($meta['chyb']??0)+1);}else unset($meta['err'],$meta['chyb']);
    if($body!=='')wr($xf,$body);wr($mf,json_encode($meta));return $chyba===''?['ok'=>true,'id'=>$id,'status'=>'new','http'=>200,'fetched'=>gmdate('c'),'lastModified'=>null,'xml'=>$body]:['ok'=>false,'id'=>$id,'http'=>0,'error'=>$chyba];}
  if($typ!=='rss'){$chyba='';
    if($typ==='auto'){$N=$meta['nalezeno']??null;
      if(!$N||(!empty($meta['err'])&&time()-$N['kdy']>86400)){$N=najdi_aktuality($url,(string)($REG[$id]['klic']??''),$chyba);if($N){if(($meta['nalezeno']['url']??'')!==$N['url'])unset($meta['videno'],$meta['etag'],$meta['lastmod']);$meta['nalezeno']=$N;}}
      if($N){$url=$N['url'];$typ=$N['typ'];}}
    if($chyba===''&&!robots_ok($url))$chyba='web automatické čtení zakazuje (robots.txt)';
    if($chyba===''&&blocked($url,$BLOCKED))$chyba='zakázané médium';
    if($chyba!==''){$meta['fetched']=time();$meta['http']=0;$meta['err']=$chyba;wr($mf,json_encode($meta));return ['ok'=>false,'id'=>$id,'http'=>0,'error'=>$chyba];}}
  $h=['User-Agent: NaseTV-FeedBot/1.0 (nezavisly verejny portal; kontakt pres web)',$typ==='web'?'Accept: text/html,application/xhtml+xml;q=0.9,*/*;q=0.5':'Accept: application/rss+xml, application/atom+xml, application/xml;q=0.9, text/xml;q=0.8, */*;q=0.5'];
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
  if($body===false||$code<200||$code>=300){$meta['err']=$err?:('HTTP '.$code);$meta['chyb']=min(9,($meta['chyb']??0)+1);wr($mf,json_encode($meta));
    $o=['ok'=>false,'id'=>$id,'http'=>$code,'error'=>$meta['err']];
    if(is_file($xf)){$o['ok']=true;$o['status']='cache';$o['stale']=true;$o['xml']=rd($xf);$o['lastModified']=$meta['lastmod']??null;}
    return $o;}
  $auto=($REG[$id]['typ']??'')==='auto';$html=$body;
  if($typ==='web'){$body=web_na_rss($body,$final?:$url,$meta);if($body===''){$meta['err']='na stránce není seznam aktualit';wr($mf,json_encode($meta));return ['ok'=>false,'id'=>$id,'http'=>$code,'error'=>$meta['err']];}}
  if(!preg_match('/<([a-z0-9]+:)?(rss|feed|RDF|alert)[\s>]/i',substr($body,0,4000))){$meta['err']='odpověď není RSS/Atom';wr($mf,json_encode($meta));return ['ok'=>false,'id'=>$id,'http'=>$code,'error'=>$meta['err']];}
  /* zdroj, který u zpráv neuvádí datum: za novou bereme jen tu, která tu při minulém čtení nebyla */
  if($typ!=='web'){$P0=$meta['prvne']??null;$PN=[];foreach(parse_items($body) as $i)if(!$i['ts']){$k=md5($i['title'].$i['link']);$PN[$k]=is_array($P0)?($P0[$k]??time()):0;}if($PN)$meta['prvne']=$PN;else unset($meta['prvne']);}
  if($auto)aktivita_zmer($meta,$typ,$html,$body,$final?:$url);
  unset($meta['err'],$meta['chyb']);$meta['etag']=$resp['etag']??null;$meta['lastmod']=$resp['last-modified']??null;
  wr($xf,$body);wr($mf,json_encode($meta));
  return ['ok'=>true,'id'=>$id,'status'=>'new','http'=>$code,'fetched'=>gmdate('c'),'lastModified'=>$meta['lastmod'],'xml'=>$body];
}
/* 2.76 VÝSTRAHY ČHMÚ (otevřená data, formát CAP 1.2): složka s XML soubory, nejnovější platí celý. Jednu výstrahu tvoří všechny české bloky info téhož jevu.
   Vysíláme jen stupně nízký a vyšší (severity Moderate, Severe, Extreme), „Žádná výstraha“ (Minor) ne. */
const CAP_KRAJE=['11'=>'Praha','21'=>'Středočeský','31'=>'Jihočeský','32'=>'Plzeňský','41'=>'Karlovarský','42'=>'Ústecký','51'=>'Liberecký','52'=>'Královéhradecký','53'=>'Pardubický','61'=>'Vysočina','62'=>'Jihomoravský','71'=>'Olomoucký','72'=>'Zlínský','81'=>'Moravskoslezský'];
function cap_nejnovejsi($html){$best='';$bt=0;if(preg_match_all('~href="(alert_cap_50_\d{6}\.xml)"[^<]*</a>\s*(\d{2}-[A-Z][a-z]{2}-\d{4} \d{2}:\d{2})~',(string)$html,$M,PREG_SET_ORDER))foreach($M as $m){$t=(int)strtotime($m[2].' UTC');if($t>=$bt){$bt=$t;$best=$m[1];}}return $best;}
function cap_cas($t){$d=(new DateTime('@'.(int)$t))->setTimezone(new DateTimeZone('Europe/Prague'));return $d->format('j. n.').' '.$d->format('G:i');}
function cap_rozbor($xml,&$chyba){$chyba='';$d=new DOMDocument();if(!@$d->loadXML((string)$xml,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING|LIBXML_COMPACT|LIBXML_PARSEHUGE)||$d->documentElement->localName!=='alert'){$chyba='výstrahy nejsou ve formátu CAP';return [];}
  $a=$d->documentElement;$h=function($n,$j){$c=child($n,[$j]);return $c?trim($c->textContent):'';};
  if($h($a,'status')!=='Actual'||$h($a,'msgType')==='Cancel')return [];$ST=['Moderate'=>1,'Severe'=>2,'Extreme'=>3];$V=[];$now=time();
  foreach($a->childNodes as $i){if($i->nodeType!==1||$i->localName!=='info')continue;$s=$ST[$h($i,'severity')]??0;$e=$h($i,'event');if(!$s||stripos($h($i,'language'),'cs')!==0||$e===''||mb_stripos($e,'Žádn')===0||$h($i,'responseType')==='None')continue;
    $do=strtotime($h($i,'expires'))?:0;if($do&&$do<=$now)continue;$od=strtotime($h($i,'onset'))?:(strtotime($h($i,'effective'))?:$now);
    $v=&$V[$e];if(!$v)$v=['jev'=>$e,'st'=>0,'od'=>$od,'do'=>$do,'nk'=>0,'kr'=>[],'popis'=>''];$v['od']=min($v['od'],$od);if(!$do)$v['nk']=1;$v['do']=max($v['do'],$do);
    $p=clean_text($h($i,'description'),400);if($p!==''&&($s>$v['st']||$v['popis']===''))$v['popis']=$p;$v['st']=max($v['st'],$s);
    foreach($i->childNodes as $o){if($o->nodeType!==1||$o->localName!=='area')continue;foreach($o->childNodes as $g)if($g->nodeType===1&&$g->localName==='geocode'&&$h($g,'valueName')==='CISORP'&&isset(CAP_KRAJE[$k=substr($h($g,'value'),0,2)]))$v['kr'][$k]=1;}
    unset($v);}
  uasort($V,function($x,$y){return $y['st']<=>$x['st']?:$x['od']<=>$y['od'];});return array_values($V);}
/* titulek nese jev, místo i konec platnosti: po každé změně je to nová zpráva a stará přestane platit (cap_plati) */
function cap_zprava($v){ksort($v['kr']);$k=[];foreach(CAP_KRAJE as $c=>$n)if(isset($v['kr'][$c]))$k[]=$n;$n=count($k);$c=$n?$k[$n-1]:'';$jm=$n>1?implode(', ',array_slice($k,0,-1)).' a '.$c:$c;
  $kde=$n===0||$n===14?'celé Česko':($n>7?'většina krajů':($n>5?'část Česka':($n===1?($c==='Praha'||$c==='Vysočina'?$c:$c.' kraj'):$jm)));$do=$v['nk']||!$v['do']?'do odvolání':'do '.cap_cas($v['do']);
  $t='Výstraha ČHMÚ: '.mb_strtolower(mb_substr($v['jev'],0,1)).mb_substr($v['jev'],1).' – '.$kde.', '.$do;
  $x='Stupeň nebezpečí je '.[1=>'nízký',2=>'vysoký',3=>'extrémní'][$v['st']].'. Výstraha platí od '.cap_cas($v['od']).' '.$do.($n>5&&$n<14?' v těchto krajích: '.$jm:'').'.';
  foreach(preg_split('/(?<=[.!?])\s+(?=\p{Lu})/u',$v['popis'])?:[] as $veta){if($veta===''||!preg_match('/[.!?]$/u',$veta)||mb_strlen($x.' '.$veta)>310)break;$x.=' '.$veta;}return [$t,$x];}   /* jen celé věty, znění ústavu se nemění */
function cap_nacti($url,&$meta,&$chyba){$chyba='';if(!robots_ok($url)){$chyba='web automatické čtení zakazuje (robots.txt)';return '';}
  $f=cap_nejnovejsi(web_get($url,$kod));if($f===''){$chyba='seznam výstrah neodpovídá'.($kod?" (HTTP $kod)":'');return '';}
  if(($meta['cap']['soubor']??'')!==$f||($meta['cap']['v']??0)!==2){$V=cap_rozbor(web_get($url.$f,$kod),$chyba);if($chyba!=='')return '';
    $st=$meta['cap']['platne']??[];$P=[];foreach($V as $v){[$t,$x]=cap_zprava($v);$P[$t]=['do'=>$v['nk']?0:$v['do'],'od'=>$st[$t]['od']??time(),'x'=>$x,'st'=>$v['st'],'jev'=>$v['jev'],'zac'=>$v['od'],'kr'=>array_map('strval',array_keys($v['kr']))];}$meta['cap']=['v'=>2,'soubor'=>$f,'platne'=>$P];}
  $meta['cap']['kdy']=time();
  $s='<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"><channel><title>ČHMÚ</title>';
  foreach($meta['cap']['platne'] as $t=>$p)if(!$p['do']||$p['do']>time())$s.='<item><title>'.x($t).'</title><link>https://www.chmi.cz/</link><description>'.x($p['x']).'</description><pubDate>'.gmdate(DATE_RSS,$p['od']).'</pubDate></item>';
  return $s.'</channel></rss>';}
/* 2.72 AKTIVITA WEBU: datum poslední novinky z RSS, ze stránky, nebo z nejnovějších článků. Kdo se neobnovuje, spí. */
function aktivita_pravidla(){static $P;return $P??($P=(json_decode((string)@file_get_contents(__DIR__.'/prevzeti.json'),true)['aktivita']??[])+['firma'=>['max_dni'=>90,'min_za_rok'=>3],'urad'=>['max_dni'=>60,'min_za_rok'=>3],'spici_za_dni'=>7]);}
/* všechna data uvedená na stránce (den = nejvýš dnešek; budoucí akce, „dnes je…“ a „aktualizováno“ se nepočítají), od nejnovějšího */
function web_data($html,$jenClanek=false){$h=(string)$html;$D=[];$now=time();$d=function($r,$m,$dd)use(&$D,$now){$r=(int)$r;$m=(int)$m;$dd=(int)$dd;if($m>12&&$dd<=12)[$m,$dd]=[$dd,$m];if(!checkdate($m,$dd,$r))return;$t=gmmktime(12,0,0,$m,$dd,$r);if($t<=$now+43200&&$t>$now-6*365*86400)$D[$t]=1;};
  if(preg_match_all('~(?:"datePublished"\s*:\s*"|article:published_time"\s+content="|datetime=["\'])(20\d\d)-(\d\d)-(\d\d)~i',$h,$M,PREG_SET_ORDER))foreach($M as $m)$d($m[1],$m[2],$m[3]);
  if($jenClanek&&$D){krsort($D);return array_keys($D);}
  $t=preg_replace('~<(script|style|noscript)\b.*?</\1>~is',' ',$h);$t=html_entity_decode(preg_replace('~<[^>]+>~',' ',$t),ENT_QUOTES|ENT_HTML5,'UTF-8');if(!preg_match('//u',$t))$t=mb_convert_encoding($t,'UTF-8','Windows-1250');$t=preg_replace('/[\s\x{00a0}]+/u',' ',mb_strtolower($t,'UTF-8'));
  $t=preg_replace('/(dnes je|dnes|aktualizováno|aktualizace|poslední změna|platn\S* od|ke dni|today is|last updated?)[^0-9]{0,25}\d{1,2}[.\/ ]+ ?(\d{1,2}|\p{L}+)[.\/ ]+ ?20\d\d/u',' ',$t);$t=preg_replace('/\d{1,2}\. ?(\d{1,2}\.|\p{L}+) ?20\d\d(?=.{0,20}(svátek|jmeniny))/u',' ',$t);
  if(preg_match_all('~(?<![\d.])(\d{1,2})\s?[./]\s?(\d{1,2})\s?[./]\s?(20\d\d)(?!\d)~u',$t,$M,PREG_SET_ORDER))foreach($M as $m)$d($m[3],$m[2],$m[1]);
  if(preg_match_all('~(?<!\d)(20\d\d)[/-](\d{1,2})[/-](\d{1,2})(?!\d)~u',$t,$M,PREG_SET_ORDER))foreach($M as $m)$d($m[1],$m[2],$m[3]);
  $K=['led'=>1,'úno'=>2,'bře'=>3,'dub'=>4,'kvě'=>5,'čer'=>6,'čvn'=>6,'čvc'=>7,'srp'=>8,'zář'=>9,'říj'=>10,'lis'=>11,'pro'=>12,'jan'=>1,'feb'=>2,'mar'=>3,'apr'=>4,'may'=>5,'jun'=>6,'jul'=>7,'aug'=>8,'sep'=>9,'oct'=>10,'nov'=>11,'dec'=>12];
  $J='(led(?:en|na)?|únor[a]?|úno|březen|března|bře|duben|dubna|dub|květen|května|kvě|červen(?:ec|ce)?|června|července|čvn|čvc|srpen|srpna|srp|září|zář|říjen|října|říj|listopadu?|lis|prosinec|prosince|pro|jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|june?|july?|aug(?:ust)?|sept?(?:ember)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?)';
  $mes=function($s)use($K){return strpos($s,'červen')===0&&strpos($s,'červenc')!==0&&$s!=='červenec'?6:(strpos($s,'červenc')===0||$s==='červenec'?7:($K[mb_substr($s,0,3)]??0));};
  if(preg_match_all("~(?<!\\d)(\\d{1,2})\\.? $J\\.?,? (20\\d\\d)~u",$t,$M,PREG_SET_ORDER))foreach($M as $m)$d($m[3],$mes($m[2]),$m[1]);
  if(preg_match_all("~(?<!\\p{L})$J\\.? (\\d{1,2}),? (20\\d\\d)~u",$t,$M,PREG_SET_ORDER))foreach($M as $m)$d($m[3],$mes($m[1]),$m[2]);
  krsort($D);return array_keys($D);}
function aktivita_zmer(&$meta,$typ,$html,$rss,$base){$now=time();$A=$meta['akt']??[];$A['od']=$A['od']??$now;$D=[];
  if($typ==='rss'){foreach(parse_items($rss) as $i)if($i['ts']&&$i['ts']<=$now+3600)$D[(int)$i['ts']]=1;krsort($D);$D=array_keys($D);}
  else{$D=web_data($html);
    /* seznam bez dat: datum si jednou týdně přečteme ve třech nejnovějších článcích */
    if(!$D&&$now-($A['cl']??0)>7*86400){$A['cl']=$now;$n=0;foreach(web_odkazy($html,$base) as $h=>$t){if(++$n>3)break;if(!robots_ok($h))continue;$x=web_data(web_get($h),true);if($x)$D[]=$x[0];}rsort($D);if($D)$A['clanky']=1;}
    elseif($D)unset($A['clanky']);}
  if($D){$A['n']=max((int)$D[0],!empty($A['clanky'])?(int)($A['n']??0):0);$A['r']=count(array_filter($D,function($t)use($now){return $t>$now-365*86400;}));}elseif(empty($A['clanky']))unset($A['n'],$A['r']);
  $meta['akt']=$A;}
/* zivy | sleduje (web data neuvádí, čekáme na první novinku) | spi */
function zdroj_stav($id,$meta){global $REG;$A=$meta['akt']??null;if(($REG[$id]['typ']??'')!=='auto'||!$A)return ['zivy',0];$P=aktivita_pravidla()[($REG[$id]['cat']??'')==='firmy'?'firma':'urad'];$now=time();$lim=(int)$P['max_dni']*86400;
  $n=max((int)($A['n']??0),(int)($A['nov']??0));if(!$n)return [$now-(int)$A['od']>$lim?'spi':'sleduje',0];
  if($now-$n>$lim)return ['spi',$n];if(isset($A['r'])&&empty($A['clanky'])&&empty($A['nov'])&&$A['r']<(int)$P['min_za_rok'])return ['spi',$n];return ['zivy',$n];}
/* jak často zdroj číst: spící jednou týdně, nefunkční dvakrát denně */
function zdroj_every($id,$meta){global $REG;$e=(int)$REG[$id]['every'];if(($meta['chyb']??0)>2)$e=max($e,min(360,15*2**min(5,$meta['chyb']-2)));   /* kdo opakovaně neodpovídá, čeká 30 minut až 6 hodin, ať nezdržuje ostatní */
  if(($REG[$id]['typ']??'')!=='auto')return $e;if(!empty($meta['err'])&&empty($meta['nalezeno']))return max($e,720);
  return zdroj_stav($id,$meta)[0]==='spi'?max($e,1440*(int)(aktivita_pravidla()['spici_za_dni']??7)):$e;}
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
  if($klic!==''&&strpos($bez(clean_text(preg_replace('~<(script|style|noscript)\b.*?</\1>|<!--.*?-->~is',' ',$html)??$html,200000)),$klic)===false){$chyba='na adrese je jiný web (chybí „'.$klic.'“)';return null;}
  if($u=web_rss($d,$home))return ['typ'=>'rss','url'=>$u,'kdy'=>time()];
  $K=[];if($d)foreach($d->getElementsByTagName('a') as $a){$t=$bez(clean_text($a->textContent.' '.$a->getAttribute('title'),120));$u=web_kam($a->getAttribute('href'),$home);if($u===''||mb_strlen($t)>70||web_host($u)!==web_host($home)||preg_match('~\.(pdf|docx?)$~i',$u))continue;
    $b=preg_match('~tiskov[ey] (zprav|servis|centr)~',$t)?6:(preg_match('~aktualit|aktualne~',$t)?5:(preg_match('~novink~',$t)?4:(preg_match('~pro media|media~',$t)?3:(preg_match('~zpravy~',$t)?2:0))));if($b&&$b>($K[$u]??0))$K[$u]=$b;}
  uksort($K,function($a,$b)use($K){return $K[$b]<=>$K[$a]?:substr_count(rtrim($a,'/'),'/')<=>substr_count(rtrim($b,'/'),'/')?:strlen($a)<=>strlen($b);});   /* při stejné shodě má přednost kratší adresa: hlavní aktuality, ne aktuality jednoho odboru */
  $nej=['n'=>count(web_odkazy($html,$home)),'url'=>$home];$i=0;
  foreach($K as $u=>$b){if(++$i>3)break;if(!robots_ok($u))continue;$h2=web_get($u,$k2,$kam2);if($h2==='')continue;$u=$kam2?:$u;if(web_host($u)!==web_host($home))continue;if($r=web_rss(web_dom($h2),$u))return ['typ'=>'rss','url'=>$r,'kdy'=>time()];
    if(count(web_odkazy($h2,$u))>=4||web_zpravy_n($h2,$u)>=3)return ['typ'=>'web','url'=>$u,'kdy'=>time()];}
  if($nej['n']>=5||web_zpravy_n($html,$home)>=3)return ['typ'=>'web','url'=>$nej['url'],'kdy'=>time()];$chyba='na webu se nenašly aktuality';return null;}
function web_dom($html){$d=new DOMDocument();return @$d->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING|LIBXML_COMPACT)?$d:null;}
/* titulek zapsaný dvakrát za sebou (pro počítač a pro mobil), i když je druhý zkrácený */
function web_jednou($t){if(preg_match('~^(.{12,}?)\s+\1$~u',$t,$m))return $m[1];
  if(preg_match('~^(.*?)\s*(\.\.\.|…)$~u',$t,$m)){$x=$m[1];$z=mb_substr($x,0,15);$p=mb_strpos($x,$z,15);if($p!==false&&mb_strlen($z)===15){$a=trim(mb_substr($x,0,$p));if(mb_strpos($a,trim(mb_substr($x,$p)))===0)return $a;}}
  return $t;}
/* leží odkaz v menu, hlavičce nebo patičce? */
function web_v_menu($a){for($n=$a->parentNode,$i=0;$n&&$n->nodeType===1&&$i<14;$n=$n->parentNode,$i++){$g=strtolower($n->nodeName);if($g==='nav'||$g==='footer')return true;if($g==='body'||$g==='main'||$g==='article')return false;
    if(preg_match('~(^|[\s_-])(menu|submenu|navbar|navigation|nav|footer|breadcrumbs?|drobeck\w*)([\s_-]|$)~i',$n->getAttribute('class').' '.$n->getAttribute('id').' '.$n->getAttribute('role')))return true;}return false;}
const WEB_ZPRAVA='~/(w|blog|[^/]*(aktualit|novink|zprav|clan(ek|k)|news|press|tiskov|magazin|udalost)[^/]*)/(?!$).+~i';
/* kolik odkazů vede do složky zpráv (/aktuality/…): malá firma mívá na webu jen tři nebo čtyři */
function web_zpravy_n($html,$base){return count(array_filter(web_seznam($html,$base),function($h){return (bool)preg_match(WEB_ZPRAVA,(string)parse_url($h,PHP_URL_PATH));},ARRAY_FILTER_USE_KEY));}
/* když přísný výběr nenajde ani tři zprávy, stačí ve složce zpráv i kratší titulek */
function web_seznam($html,$base){$L=web_odkazy($html,$base);return count($L)>=3?$L:web_odkazy($html,$base,true);}
function web_odkazy($html,$base,$volne=false){$d=web_dom($html);$o=[];$menu=[];if(!$d)return $o;$p=parse_url($base);$cesta=rtrim($p['path']??'/','/');
  foreach($d->getElementsByTagName('a') as $a){$h=web_kam($a->getAttribute('href'),$base);if($h==='')continue;$n=null;foreach(['h1','h2','h3','h4','h5'] as $hh)if($n=$a->getElementsByTagName($hh)->item(0))break;
    $t=web_jednou(clean_text($n?$n->textContent:$a->textContent,240));   /* titulek bez data na začátku a bez „číst více“ na konci */
    $t=trim(preg_replace(['~^\d{1,2}\.\s*\d{1,2}\.\s*\d{4}(\s+\d{1,2}[:.]\d{2})?\s*[-–|]?\s*~u','~\s*(číst (více|dál|celé)|více( informací)?|celý článek|zobrazit( více)?|přečíst)\s*[»›→]?$~iu'],'',$t));
    if(preg_match('~úřední desk|cookie|přístupnost|osobních údajů|mapa stránek|přeskočit|přejít na|úřední hodiny|povinně zveřej|svobodný přístup|kontakty~iu',$t))continue;
    $q=parse_url($h);if(web_host($h)!==web_host($base)||preg_match('/\.(pdf|docx?|xlsx?|zip|jpe?g|png)$/i',$q['path']??''))continue;
    /* zpráva = delší titulek a adresa hlubší než seznam nebo s číslem */
    $kr=$volne&&preg_match(WEB_ZPRAVA,(string)($q['path']??''));if(mb_strlen($t)<($kr?15:25)||count(preg_split('/\s+/u',$t))<($kr?2:4))continue;$c=rtrim($q['path']??'','/');
    if($c===$cesta||(strlen($c)<=strlen($cesta)&&!preg_match('/\d/',$c)))continue;
    $h=preg_replace('/#.*$/','',$h);if(isset($o[$h])||isset($menu[$h]))continue;if(web_v_menu($a))$menu[$h]=$t;else $o[$h]=$t;if(count($o)>=200)break;}
  /* když je na stránce aspoň pět odkazů do složky zpráv (/aktuality/…, /novinky/…, /w/…), jsou zprávy jen tyto */
  $z=array_filter($o,function($h){return (bool)preg_match(WEB_ZPRAVA,(string)parse_url($h,PHP_URL_PATH));},ARRAY_FILTER_USE_KEY);
  if(count($z)>=5)$o=$z;elseif(count($o)<3)$o+=$menu;return array_slice($o,0,60,true);}
function web_popis($html){$d=web_dom($html);if(!$d)return '';$og='';foreach($d->getElementsByTagName('meta') as $m){$n=strtolower($m->getAttribute('name')?:$m->getAttribute('property'));if($n==='description'||$n==='og:description')if(mb_strlen($m->getAttribute('content'))>mb_strlen($og))$og=$m->getAttribute('content');}
  $og=clean_text($og,600);if(mb_strlen($og)>=80)return $og;
  foreach($d->getElementsByTagName('p') as $x){$t=clean_text($x->textContent,600);if(mb_strlen($t)>=80&&!preg_match('/cookie|souhlas/iu',$t))return $t;}return $og;}
function web_na_rss($html,$base,&$meta){$L=web_seznam($html,$base);if(count($L)<3)return '';if(($meta['vv']??0)!==2){unset($meta['videno']);$meta['vv']=2;}   /* jiný výběr odkazů = seznam si zapamatujeme znovu, ať se staré zprávy netváří jako nové */
  $V=$meta['videno']??null;$prvni=!is_array($V);$V=$V?:[];$now=time();$st=0;
  foreach($L as $h=>$t){if(isset($V[$h]))continue;$V[$h]=['ts'=>$prvni?0:$now,'t'=>$t,'d'=>''];if(!$prvni){$stary=0;if($st<4){if(robots_ok($h)){$cl=web_get($h);$V[$h]['d']=web_popis($cl);$dd=web_data($cl,true);if($dd&&$dd[0]<$now-7*86400)$stary=$dd[0];}$st++;}
      if($stary)$V[$h]['ts']=$stary;else $meta['akt']['nov']=$now;}}   /* starý článek, který se v seznamu jen objevil znovu, není novinka */
  uasort($V,function($a,$b){return $b['ts']<=>$a['ts'];});$V=array_slice($V,0,300,true);$meta['videno']=$V;
  $s='<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"><channel><title>web</title>';
  foreach($V as $h=>$v)if($v['ts']>$now-KEEP_HOURS*3600)$s.='<item><title>'.x($v['t']).'</title><link>'.x($h).'</link><description>'.x($v['d']).'</description><pubDate>'.gmdate(DATE_RSS,$v['ts']).'</pubDate></item>';
  return $s.'</channel></rss>';}
/* obnoví zdroje, kterým uplynul interval – nejvýš $budget sekund (pomalé zdroje dojdou příště) */
function refresh_stale($budget=15,$faze='vse'){global $REG,$DATA;$t0=microtime(true);$n=0;
  /* zavedené zdroje podle toho, jak moc jsou po termínu; ještě nenačtené (nové v seznamu) dostanou zbytek času, aby nebrzdily zprávy */
  $age=[];$nove=[];foreach($REG as $id=>$r){$m=json_decode((string)rd("$DATA/feedcache/$id.meta.php"),true)?:[];if(empty($m['fetched'])||($r['typ']??'')==='auto'&&($m['hv']??0)!==HLEDANI_VERZE){$nove[]=$id;continue;}
    $p=(time()-$m['fetched'])/max(1,zdroj_every($id,$m)*60);if($p>=1)$age[$id]=($r['typ']??'')==='cap'?-1e9:-$p;}asort($age);   /* výstrahy vždy první */shuffle($nove);
  $poradi=$faze==='zavedene'?[[array_keys($age),1]]:($faze==='nove'?[[$nove,1]]:[[array_keys($age),$nove?0.4:1],[$nove,1],[array_keys($age),1]]);
  foreach($poradi as [$ids,$dil])foreach($ids as $id){if(microtime(true)-$t0>$budget*$dil)break;$o=fetch_one($id);if(($o['status']??'')==='new'||($o['status']??'')==='unchanged')$n++;}return $n;}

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
    /* „16. 12. 2026 Indexy cen…“: datum vydání patří k času zprávy, ne do titulku */
    if(preg_match('/^(\d{1,2})\.\s*(\d{1,2})\.\s*(20\d\d)\s+(\S.{5,})$/u',$title,$m)&&checkdate((int)$m[2],(int)$m[1],(int)$m[3])){$title=$m[4];if(!$ts)$ts=mktime(9,0,0,(int)$m[2],(int)$m[1],(int)$m[3]);}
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
  $t0=microtime(true);$refreshed=$refreshBudget>0?refresh_stale(min($refreshBudget,18),'zavedene'):0;
  $now=time();$min=$now-KEEP_HOURS*3600;$items=[];$srcStat=[];
  foreach($REG as $id=>$r){$xml=rd("$DATA/feedcache/$id.xml.php");$meta=json_decode((string)rd("$DATA/feedcache/$id.meta.php"),true)?:[];
    $stav=zdroj_stav($id,$meta);$L=$stav[0]==='spi'?[]:parse_items($xml);$cnt=0;
    foreach($L as $it){$ts=$it['ts']??($meta['prvne'][md5($it['title'].$it['link'])]??$meta['fetched']??$now);if($ts<$min||$ts>$now+3600)continue;$it['ts']=min($ts,$now);$it['src']=$id;$it['tok']=($r['typ']??'')==='cap'?['cap'.md5($it['title'])]:norm_tokens($it['title']);$items[]=$it;$cnt++;}
    $srcStat[$id]=['items'=>$cnt,'fetched'=>$meta['fetched']??null,'err'=>$meta['err']??null]+(($r['typ']??'')==='auto'?['stav'=>$stav[0],'novinka'=>$stav[1]]:[]);}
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
      else{ foreach($c['srcs'] as $s){$r=$REG[$s];if(!empty($ch['jen_cr'])&&$r['region']!=='ČR'||!empty($ch['jen_kraje'])&&$r['region']==='ČR')continue;if(in_array($r['cat'],$ch['cats']??[],true)||in_array($r['region'],$ch['regions']??[],true)||in_array($s,$ch['srcs']??[],true)){$hit=true;break;}}
        if(!$hit&&!empty($ch['kw'])&&kw_hit(' '.$text.' ',$KW[$ch['kw']]))$hit=true;
        if($hit&&!empty($ch['langs'])&&$m['cat']!=='firmy'&&!in_array($c['lang'],$ch['langs'],true))$hit=false;
        if($hit&&$k==='liberecko'&&!in_array($m['cat'],['region','urady','firmy'],true)&&!kw_hit($text,$KW['region']))$hit=false;}
      if($hit)$sel[]=$c;}
    if(($ch['rule']??'')==='top')usort($sel,function($a,$b)use($pubs,$REG,$now){$sa=$pubs($a)*3+$REG[$a['main']]['trust']-($now-$a['last'])/10800;$sb=$pubs($b)*3+$REG[$b['main']]['trust']-($now-$b['last'])/10800;return $sb<=>$sa;});
    else usort($sel,function($a,$b){return $b['last']<=>$a['last'];});
    $sel=array_slice($sel,0,($ch['rule']??'')==='top'?30:60);
    $out[$k]=['n'=>count($sel),'top'=>array_map(function($c){return $c['title'];},array_slice($sel,0,3)),'srcs'=>[]];
    foreach($sel as $c)foreach($c['srcs'] as $s)$out[$k]['srcs'][$s]=1;$out[$k]['srcs']=array_keys($out[$k]['srcs']);
    wr("$DATA/channels/$k.xml.php",channel_xml($k,$ch,$sel,$pubs,$urad));}
  wr("$DATA/channels/index.json.php",json_encode(['built'=>$now,'refreshed'=>$refreshed,'items'=>count($items),'clusters'=>count($cl),'channels'=>$out,'sources'=>$srcStat],JSON_UNESCAPED_UNICODE));
  /* kanály jsou hotové; teprve teď dočítáme nové zdroje – kdyby hosting běh ukončil, nic se neztratí */
  if($refreshBudget>18)refresh_stale($refreshBudget-(microtime(true)-$t0),'nove');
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
  $ceka=0;foreach($j['sources']??[] as $q)if(empty($q['fetched']))$ceka++;   /* dokud čekají nové zdroje, přestavujeme častěji */
  if(time()-($j['built']??0)>($ceka?120:CHANNEL_TTL))$NTV_LATE=$ceka?40:18;return $j;}
function finish_and_rebuild(){global $NTV_LATE;if(!$NTV_LATE)return;
  if(function_exists('fastcgi_finish_request'))fastcgi_finish_request();elseif(function_exists('litespeed_finish_request'))litespeed_finish_request();else{@ob_end_flush();flush();}
  ignore_user_abort(true);build_channels((int)$NTV_LATE);}   /* návštěvník už odpověď má; dokud čekají nové zdroje, načítáme déle */

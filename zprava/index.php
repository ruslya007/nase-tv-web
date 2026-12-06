<?php
/* Naše TV – samostatná stránka jednoho příspěvku: /zprava/?id=<16 znaků> (stálá adresa pro sdílení a archiv) */
const GUARD="<?php http_response_code(404);exit;?>\n";
$id=substr(preg_replace('/[^a-f0-9]/','',(string)($_GET['id']??'')),0,16);
$f=__DIR__.'/../data/vysilani/index.json.php';$it=null;
if(strlen($id)===16&&is_file($f)){$j=json_decode(substr(file_get_contents($f),strlen(GUARD)),true);$it=$j['items'][$id]??null;}
function e($s){return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$CAT=['domaci'=>'Domov','zahranici'=>'Svět','region'=>'Region','zdravi'=>'Zdraví','ekonomika'=>'Ekonomika','kultura'=>'Kultura','sport'=>'Sport','pocasi'=>'Počasí','ostatni'=>'Ostatní'];
$PUR=['info'=>'Informace','varovani'=>'Varování','nazor'=>'Názor','reklama'=>'Propagační sdělení','radost'=>'Dobrá zpráva','senior'=>'Pro seniory','mladez'=>'Pro mládež'];
$TON=['neutral'=>'Bez sporu','sporne'=>'Sporné téma','smutne'=>'Smutná zpráva','radostne'=>'Radostná zpráva'];
header('Content-Type: text/html; charset=utf-8');
if(!$it){http_response_code(404);header('X-Robots-Tag: noindex');$title='Příspěvek nenalezen';$body='<p>Tento příspěvek už v archivu není, nebo adresa není správná.</p>';$desc='';}
else{$title=$it['title'];$desc=mb_substr((string)$it['text'],0,200,'UTF-8');
  $d=date('j. n. Y, H:i',(int)$it['ts']);
  $body='<p class="meta"><b>'.e($CAT[$it['c']]??'Zprávy').'</b> · '.e($d).'</p><p class="lab"><span>'.e($PUR[$it['p']]??'Informace').'</span><span>'.e($TON[$it['t']]??'').'</span>'.(!empty($it['mt'])?'<span>Strojový překlad</span>':'').'</p>'.
   '<p class="txt">'.e($it['text']).'</p>'.($it['t']==='sporne'?'<p class="warn">Téma je sporné: zpráva uvádí tvrzení více stran. Doporučujeme sledovat i další zdroje.</p>':'').
   '<p class="src">Zdroj: '.e($it['src']).'</p>';}
$self='https://'.($_SERVER['HTTP_HOST']??'freecztv.online').'/zprava/?id='.$id;
?><!doctype html><html lang="cs"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($title)?> – Naše TV</title><?php if($it){?><meta name="description" content="<?=e($desc)?>"><link rel="canonical" href="<?=e($self)?>"><meta property="og:title" content="<?=e($title)?>"><meta property="og:description" content="<?=e($desc)?>"><meta property="og:type" content="article"><meta property="og:site_name" content="Naše TV"><?php }?>
<style>body{margin:0;font:18px/1.65 Georgia,serif;color:#18202e;background:#f6f7fa}header{background:#0d2f57;padding:14px 20px}header a{color:#fff;text-decoration:none;font:700 16px system-ui}
main{max-width:720px;margin:0 auto;padding:26px 20px 50px;background:#fff}h1{font-size:1.9em;line-height:1.25;margin:.2em 0 .4em;color:#0d2f57}.meta{font:15px system-ui;color:#556;margin:0}
.lab span{display:inline-block;background:#eef2fb;color:#1f4fbf;border-radius:6px;padding:2px 9px;margin:0 6px 6px 0;font:600 13px system-ui}.txt{font-size:1.1em}.warn{background:#fff7e6;border-left:4px solid #d97706;padding:8px 12px;font:15px system-ui}
.src,.ai{font:14px system-ui;color:#556}.act{display:flex;gap:10px;flex-wrap:wrap;margin:20px 0}.act a,.act button{background:#1f4fbf;color:#fff;border:0;text-decoration:none;padding:10px 16px;border-radius:8px;font:700 15px system-ui;cursor:pointer}.act .s{background:#334155}</style><script>try{if(JSON.parse(localStorage.getItem("v_t70"))){document.documentElement.classList.add("t70");var l=document.createElement("link");l.rel="stylesheet";l.href="/assets/t70.css";document.head.appendChild(l);}}catch(e){}</script></head><body>
<header><a href="../?full">← Naše TV</a></header><main><h1><?=e($title)?></h1><?=$body?>
<?php if($it){?><div class="act"><a href="../#zive">▶ Sledovat živé vysílání</a><button type="button" class="s" onclick="var u=location.href;if(navigator.share){navigator.share({title:document.title,url:u});}else{navigator.clipboard&&navigator.clipboard.writeText(u);this.textContent='Odkaz zkopírován';}">Sdílet odkaz</button><a class="s" href="../charta/">Charta</a></div>
<p class="ai">Příspěvek čte virtuální moderátor se syntetickým hlasem. Označení a zásady najdete v <a href="../charta/">chartě Naší TV</a>.</p><?php }?></main></body></html>

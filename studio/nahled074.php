<?php
session_start();
header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; frame-ancestors 'self'; media-src 'self' blob:; style-src 'unsafe-inline'; script-src 'unsafe-inline'");
if(empty($_SESSION['ntv_ok'])){http_response_code(403);exit('<meta charset=utf-8><p>Soukromý náhled FreeCZTV. <a href="./" target="_blank">Přihlaste se do studia</a> a poté <a href="nahled074.php">obnovte náhled</a>.</p>');}
session_write_close();
$file='5c289926eb2b968c-746b1593333f.mp4';
if(isset($_GET['video'])){
 $path=__DIR__.'/nahled074/'.$file;
 if(!is_file($path)){http_response_code(404);exit;}
 $n=filesize($path);$a=0;$b=$n-1;
 if(isset($_SERVER['HTTP_RANGE'])){
  if(!preg_match('/^bytes=(\d+)-(\d*)$/D',$_SERVER['HTTP_RANGE'],$m)){http_response_code(416);exit;}
  $a=(int)$m[1];if($m[2]!=='')$b=min($b,(int)$m[2]);
  if($a>$b){http_response_code(416);exit;}
  http_response_code(206);header("Content-Range: bytes $a-$b/$n");
 }
 header('Content-Type: video/mp4');header('Accept-Ranges: bytes');header('Content-Length: '.($b-$a+1));
 $f=fopen($path,'rb');fseek($f,$a);$left=$b-$a+1;
 while($left>0&&!feof($f)){$part=fread($f,min(65536,$left));if(!$part)break;echo $part;$left-=strlen($part);}exit;
}
?>
<!doctype html><html lang="cs"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>FreeCZTV • Výrobna</title>
<style>body{background:#091a2b;color:#eff7fd;max-width:1024px;margin:4vh auto;padding:0 4%;font:16px/1.55 system-ui}video{width:100%;aspect-ratio:16/9;background:#071321}a,b{color:#69e3cb}li{padding:10px;border-bottom:1px solid #324861}button,input{font:inherit;margin:10px 0}button{padding:7px 14px;border:none;border-radius:6px;background:#69e3cb;color:#091a2b;cursor:pointer}p{color:#bccedf}input{max-width:100%}</style>
<a href="./">← Studio</a>　<b>FreeCZTV　/　0.7.4</b>
<h1>Tereza • soukromá zkouška</h1>
<p id="heading">Archivní test • Aleš Loprais a Dakar • 18. 12. 2026</p>
<video id="screen1" controls playsinline preload="metadata" src="?video=1"></video>
<p>Výběr videa z počítače nic nenahrává ani nezveřejňuje. Soubor se spáruje podle ID zprávy a verze textu.</p>
<input id="files" type="file" accept="video/mp4" multiple> <button id="refresh">Obnovit frontu</button>
<p id="state"></p><ol id="rows"></ol>
<script>
const el=id=>document.getElementById(id);let local=null;
async function show(){
 const rows=el('rows');rows.replaceChildren();el('state').textContent='Načítám…';
 try{
 let r=await fetch('../api/vysilani.php?a=seznam',{cache:'no-store'});let d=await r.json();if(!d.ok)throw Error();
 let all=d.items.filter(x=>x.host==='tereza'&&!x.audio&&x.text.trim()&&x.text.length<=550&&x.title.length<=155&&/^[a-z0-9]{16}$/.test(x.id));
 let count=0;
 for(let x of all){
 let h=await crypto.subtle.digest('SHA-256',new TextEncoder().encode(x.title+'\n'+x.text));
 let name=x.id+'-'+Array.from(new Uint8Array(h)).slice(0,6).map(n=>n.toString(16).padStart(2,'0')).join('')+'.mp4';
 let f=Array.from(el('files').files).find(y=>y.name===name);
 let li=document.createElement('li');li.textContent=x.title+'　';
 if(f||name==='5c289926eb2b968c-746b1593333f.mp4'){
 count++;let b=document.createElement('button');b.textContent='Přehrát';
 b.onclick=()=>{if(local)URL.revokeObjectURL(local);local=f?URL.createObjectURL(f):null;let v=el('screen1');v.src=local||'?video=1';el('heading').textContent=x.title;v.play();v.scrollIntoView({block:'center'})};li.append(b);
 }else li.append(' • čeká na místní MP4');
 rows.append(li)}
 el('state').textContent='Tereza • '+all.length+' zpráv bez hlasu ve výběru, '+count+' dostupných náhledů';
 }catch{el('state').textContent='Seznam se nepodařilo načíst. Zkuste obnovení.'}}
el('files').onchange=show;el('refresh').onclick=show;show()
</script></html>
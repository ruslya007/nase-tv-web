<?php /* Naše TV – stránka Počítadlo svědomí */ ?><!doctype html><html lang="cs"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Počítadlo svědomí – Naše TV</title><meta name="description" content="Kolik zpráv dnes patřilo k obraně demokracie, bezpečnosti, zdraví a dalším vysokým cílům a kolik ostatním rubrikám.">
<style>body{font:16px/1.5 system-ui,sans-serif;margin:0;background:#0f172a;color:#e2e8f0}main{max-width:820px;margin:0 auto;padding:20px}a{color:#7dd3fc}
h1{font-size:26px;margin:.2em 0}.big{display:flex;gap:12px;flex-wrap:wrap;margin:14px 0}.box{flex:1 1 220px;background:#1e293b;border-radius:12px;padding:14px}.box b{display:block;font-size:34px}
table{width:100%;border-collapse:collapse;margin:10px 0}td,th{padding:6px 8px;border-bottom:1px solid #334155;text-align:left}td.n{text-align:right;font-variant-numeric:tabular-nums}
.bar{height:10px;background:#334155;border-radius:5px;overflow:hidden}.bar i{display:block;height:100%;background:#38bdf8}small{color:#94a3b8}</style><script>try{if(JSON.parse(localStorage.getItem("v_t70"))){document.documentElement.classList.add("t70");var l=document.createElement("link");l.rel="stylesheet";l.href="/assets/t70.css";document.head.appendChild(l);}}catch(e){}</script></head><body><main>
<p><a href="/?full">← Naše TV</a></p><h1>⚖ Počítadlo svědomí</h1>
<p>Kolik odvysílaných příspěvků za den patřilo k vysokým cílům (obrana demokracie a svobod, bezpečnost, zdraví a pomoc, příroda, věda) a kolik ostatním rubrikám. <small>Třídění je orientační – podle klíčových slov, ne redakční hodnocení.</small></p>
<div class="big"><div class="box"><small>Dnes – vysoké cíle</small><b id="c1">–</b></div><div class="box"><small>Dnes – ostatní</small><b id="c2">–</b></div><div class="box"><small>Podíl cílů</small><b id="c3">–</b></div></div>
<h2>Dnes podle skupin</h2><table id="tg"></table><h2>Posledních 14 dní</h2><table id="th"></table>
<script>
fetch("/api/svedomi.php").then(r=>r.json()).then(j=>{var N=Object.assign({},j.cile,j.ostatni),d=j.dnes;
document.getElementById("c1").textContent=d.cile;document.getElementById("c2").textContent=d.ostatni;document.getElementById("c3").textContent=d.celkem?Math.round(100*d.cile/d.celkem)+" %":"–";
var sk=d.skupiny||{},rows="",mx=Math.max(1,...Object.values(sk).concat([0]));
Object.keys(sk).sort((a,b)=>sk[b]-sk[a]).forEach(function(k){var n=k.replace(/^o_/,"");rows+="<tr><td>"+(N[k]||N[n]||n)+(j.cile[k]?" ★":"")+"</td><td class=n>"+sk[k]+"</td><td style='width:35%'><div class=bar><i style='width:"+100*sk[k]/mx+"%'></i></div></td></tr>";});
document.getElementById("tg").innerHTML=rows||"<tr><td>Dnes zatím nic odvysíláno.</td></tr>";
document.getElementById("th").innerHTML="<tr><th>Den</th><th>Cíle</th><th>Ostatní</th><th>Podíl</th></tr>"+j.historie.map(h=>"<tr><td>"+h.d+"</td><td class=n>"+h.cile+"</td><td class=n>"+h.ostatni+"</td><td class=n>"+(h.celkem?Math.round(100*h.cile/h.celkem)+" %":"–")+"</td></tr>").join("");
});
</script></main></body></html>

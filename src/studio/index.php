<?php
/* Naše TV – Programové studio: přístup jen s heslem (dočasné, než bude v portálu přihlášení s rolemi) */
session_set_cookie_params(['httponly'=>true,'secure'=>true,'samesite'=>'Strict']);
session_start();
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: SAMEORIGIN');
const NTV_HASH='c794b4ae4136e310fcc953f8a5fc0ee3804536bc409dfe1079784c83585042c6';
if(isset($_GET['odhlasit'])){$_SESSION=[];session_destroy();header('Location: ./');exit;}
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  usleep(400000);
  if(hash_equals(NTV_HASH,hash('sha256',(string)($_POST['heslo']??'')))){session_regenerate_id(true);$_SESSION['ntv_ok']=1;header('Location: ./');exit;}
  $err='Nesprávné heslo.';
}
if(empty($_SESSION['ntv_ok'])){ ?><!doctype html><html lang="cs"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Naše TV – přihlášení do studia</title>
<style>body{font:16px system-ui,sans-serif;background:#f4f6fb;display:grid;place-items:center;min-height:100vh;margin:0}form{background:#fff;padding:28px;border-radius:14px;box-shadow:0 10px 30px rgba(0,0,0,.08);width:min(340px,90vw)}input,button{width:100%;box-sizing:border-box;font:inherit;padding:10px;margin-top:10px;border-radius:8px;border:1px solid #cbd5e1}button{background:#1f4fbf;color:#fff;border:0;font-weight:700;cursor:pointer}.e{color:#b91c1c}</style></head>
<body><form method="post"><h2 style="margin:0">Naše TV · Programové studio</h2><p style="color:#56627a">Administrace – jen pro redakci.</p><?php if($err) echo '<p class="e">'.$err.'</p>'; ?><input type="password" name="heslo" placeholder="Heslo" autofocus required><button>Přihlásit</button></form></body></html>
<?php exit; }
?>
<!DOCTYPE html><html lang="cs"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Programové studio – RSS → třídění → program → vysílání</title><style>:root{--bg:#f4f6fa;--ink:#1a2233;--mut:#5b6780;--card:#ffffff;--bd:#d5dbe7;--btn:#eef1f7;--line:#e3e8f0;--th:#f0f3f8;--inp:#ffffff;--blk:#fff6e0;--note:#fff8e6;--now:#ffe9ea;--okt:#137a4f;--redt:#c0262d;--acct:#9a6a0b;--sh:0 1px 3px rgba(20,30,60,.08)}body.dark{--bg:#0b1222;--ink:#eef2fa;--mut:#9fb0d0;--card:#15203a;--bd:#2a3a60;--btn:#1d2b4a;--line:#22314f;--th:#111b33;--inp:#0d1730;--blk:#0f1a32;--note:#101b33;--now:#2a1a24;--okt:#7be3b5;--redt:#ff9a9d;--acct:#f2b84b;--sh:none}.card{box-shadow:var(--sh)}*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:15px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}.wrap{max-width:1180px;margin:0 auto;padding:12px}h1{font-size:19px;margin:4px 0 2px}h2{font-size:16px;margin:0 0 8px}.mut{color:var(--mut);font-size:13px}.tabs{display:flex;gap:6px;flex-wrap:wrap;margin:12px 0}.tabs button{flex:1;min-width:100px}.showcat{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:8px}.shbtn{display:flex;flex-direction:column;align-items:flex-start;gap:3px;text-align:left;padding:10px;min-height:96px}.shbtn.on{border-color:#f2b84b;box-shadow:0 0 0 2px #f2b84b inset}.rgrow{display:flex;gap:10px;align-items:center;padding:6px 2px;border-bottom:1px solid var(--line)}.rgrow.sel{background:rgba(242,184,75,.12)}.rgrow.blk{opacity:.6}.persgrid{display:grid;grid-template-columns:1fr;gap:10px}.pers{display:grid;grid-template-columns:150px 1fr;gap:14px;align-items:start;margin:0}.pers .pimg{width:150px;height:172px;border-radius:12px;overflow:hidden}@media(max-width:600px){.pers{grid-template-columns:1fr}.pers .pimg{width:100%;height:220px}}#ilFiltr button.on,.tabs button.on{background:#f2b84b;color:#1b1405;border-color:#f2b84b;font-weight:700}.tab{display:none}.tab.on{display:block}.card{background:var(--card);border:1px solid var(--bd);border-radius:12px;padding:12px;margin-bottom:12px}button,input[type=number],input[type=time],select{background:var(--btn);color:var(--ink);border:1px solid var(--bd);border-radius:8px;padding:7px 11px;font:inherit;cursor:pointer}button:hover{border-color:#f2b84b}button.pri{background:#f2b84b;color:#1b1405;border-color:#f2b84b;font-weight:700}button.ok{background:#2fb67c;border-color:#2fb67c;color:#03190f;font-weight:700}button.sm{padding:3px 8px;font-size:13px}textarea{width:100%;min-height:110px;background:var(--inp);color:var(--ink);border:1px solid var(--bd);border-radius:8px;padding:8px;font:13px/1.4 ui-monospace,Menlo,Consolas,monospace}.row{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.sp{flex:1}table{width:100%;border-collapse:collapse;font-size:13.5px}td,th{padding:6px 7px;border-bottom:1px solid var(--line);text-align:left;vertical-align:top}th{color:var(--mut);font-weight:600;font-size:12px;background:var(--th);position:sticky;top:0}.tw{max-height:520px;overflow:auto;border-radius:8px;border:1px solid var(--line)}.tag{display:inline-block;padding:0 6px;border-radius:6px;font-size:11px;border:1px solid var(--bd);color:var(--mut);margin:1px 2px 1px 0;white-space:nowrap}.tag.red{border-color:#e5484d;color:var(--redt)}.tag.ok{border-color:#2fb67c;color:var(--okt)}.tag.acc{border-color:#f2b84b;color:var(--acct)}.score{font-weight:800;font-variant-numeric:tabular-nums}.bar{height:5px;background:var(--line);border-radius:3px;overflow:hidden;min-width:60px}.bar i{display:block;height:100%;background:#f2b84b}.grid2{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:10px}label.w{display:block;font-size:13px;color:var(--mut)}label.w input[type=range]{width:100%}.blk td{background:var(--blk);color:var(--acct);font-weight:700;font-size:12px;letter-spacing:.04em;text-transform:uppercase}tr.skip td{opacity:.45}tr.now td{background:var(--now)}#stage{width:100%;aspect-ratio:16/9;border-radius:12px;overflow:hidden;background:#000}.live{display:inline-block;background:#e5484d;color:#fff;font-weight:800;font-size:12px;border-radius:5px;padding:1px 7px}.flex2{display:grid;grid-template-columns:1.6fr 1fr;gap:12px}@media(max-width:900px){.flex2{grid-template-columns:1fr}}.note{background:var(--note);border-left:3px solid #f2b84b;padding:8px 12px;border-radius:6px;color:var(--mut);font-size:13px;margin:8px 0}label.file{display:inline-block;background:var(--btn);border:1px solid var(--bd);border-radius:8px;padding:7px 11px;cursor:pointer}label.file input{display:none}.chk{display:flex;gap:6px;align-items:center;font-size:13px}.hlogo svg{width:40px;height:40px;display:block}.big{font-size:24px;font-weight:800;white-space:nowrap}.kpis{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:10px;margin:10px 0}.kpi{background:var(--btn);border:1px solid var(--bd);border-radius:10px;padding:10px 12px}.kpi .mut{display:block}.pbar{height:12px;background:var(--line);border-radius:6px;overflow:hidden}.pbar i{display:block;height:100%;background:linear-gradient(90deg,#2fb67c,#1f9a62)}.modal{position:fixed;inset:0;background:rgba(0,0,0,.45);display:none;align-items:center;justify-content:center;z-index:50}.modal.on{display:flex}.modal .box{background:var(--card);color:var(--ink);border-radius:14px;padding:18px;max-width:440px;width:92%;box-shadow:0 10px 40px rgba(0,0,0,.3)}.amts{display:flex;gap:6px;flex-wrap:wrap;margin:8px 0}.amts button.on{background:#f2b84b;color:#1b1405;border-color:#f2b84b}.form label{display:block;font-size:13px;color:var(--mut);margin:8px 0 3px}.form label.chk{display:flex}.form input,.form select,.form textarea{background:var(--inp);color:var(--ink);border:1px solid var(--bd);border-radius:8px;padding:7px 9px;font:inherit}.form input:not([type=checkbox]):not([type=file]),.form select,.form textarea{width:100%}.form textarea{min-height:120px}.proto{display:inline-block;background:#f2b84b;color:#1b1405;font-weight:800;font-size:11px;border-radius:5px;padding:1px 7px;margin-left:6px;vertical-align:middle}.vstage{position:relative;width:100%;aspect-ratio:16/9;background:#000;border-radius:12px;overflow:hidden;container-type:inline-size;cursor:crosshair}.vstage.vmax{position:fixed;inset:0;width:100vw;height:100vh;aspect-ratio:auto;z-index:60;border-radius:0}.vstage:fullscreen{border-radius:0}.vstage video{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}.vstage>svg{position:absolute;inset:0;width:100%;height:100%;pointer-events:none}#vHtml{position:absolute;inset:0;pointer-events:none;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#fff}#vHtml>div{position:absolute;opacity:0;transition:none}.an-lower{left:3cqw;bottom:6cqw;max-width:62cqw}.an-lower .t{background:#0b3d91;padding:1cqw 1.8cqw;font-weight:800;font-size:2.6cqw;border-left:.8cqw solid #ff3b4e}.an-lower .s{background:rgba(255,255,255,.92);color:#1a2233;display:inline-block;padding:.5cqw 1.8cqw;font-weight:700;font-size:1.6cqw}.an-credit{right:2cqw;bottom:1.6cqw;font-size:1.3cqw;background:rgba(0,0,0,.55);padding:.4cqw .9cqw;border-radius:.5cqw}.an-labels{left:2cqw;top:2cqw}.an-labels .lab{font-size:1.25cqw}.an-facts{right:2.5cqw;top:14cqw;width:34cqw;background:rgba(8,12,26,.68);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);border-left:.6cqw solid #ffd84d;padding:1.4cqw 1.8cqw;border-radius:.8cqw;font-size:1.6cqw;line-height:1.35}.an-facts b{font-size:1.4cqw;color:#ffd84d;letter-spacing:.1cqw;text-transform:uppercase}.an-facts ul{margin:.6cqw 0 0;padding-left:2cqw}.an-facts li{margin:.4cqw 0}.an-map{right:2.5cqw;top:2cqw;width:22cqw;background:rgba(8,12,26,.6);border-radius:.8cqw;padding:.8cqw;text-align:center;font-weight:800;font-size:1.5cqw}.an-map svg{width:100%;display:block}.an-map .pulse{animation:pls 1.4s ease-out infinite;transform-box:fill-box;transform-origin:center}@keyframes pls{0%{transform:scale(1);opacity:.9}100%{transform:scale(4);opacity:0}}.an-comment{left:50%;top:6.5cqw;transform:translateX(-50%)!important;max-width:60cqw;background:#ffd84d;color:#1a1a1a;padding:1cqw 1.6cqw;border-radius:1cqw;font-weight:700;font-size:1.6cqw;box-shadow:0 .4cqw 1.2cqw rgba(0,0,0,.35)}.an-callout{background:#ffd84d;color:#1a1a1a;padding:.6cqw 1.1cqw;border-radius:.6cqw;font-weight:800;font-size:1.6cqw;max-width:26cqw;box-shadow:0 .3cqw .8cqw rgba(0,0,0,.35)}.an-blur{backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);background:rgba(128,128,128,.25);border:2px dashed rgba(255,255,255,.6);display:flex;align-items:flex-end;justify-content:center}.an-blur span{font-size:1cqw;background:rgba(0,0,0,.5);padding:.1cqw .5cqw;margin:.3cqw}.vhint{display:none;position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);background:rgba(0,0,0,.7);color:#fff;padding:8px 14px;border-radius:8px;pointer-events:none}.bmpgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:6px}.charter h3{font-size:14px;margin:14px 0 2px;color:#f2b84b}.charter p{margin:2px 0 6px;max-width:860px}.lab{display:inline-block;padding:1px 8px;border-radius:10px;font-size:12px;font-weight:700;margin:1px 3px 1px 0;white-space:nowrap}select.ls{padding:2px 4px;font-size:12px;max-width:170px}.legrow{display:flex;gap:10px;align-items:baseline;padding:4px 0;border-bottom:1px solid var(--line)}.legrow .lab{min-width:190px;text-align:center}.pult{display:grid;grid-template-columns:2fr 1.4fr 1fr 1fr 1fr 1fr;gap:8px;margin-bottom:8px}.pcell{background:var(--card);border:1px solid var(--bd);border-radius:12px;padding:9px 12px;min-width:0}.pcell.click{cursor:pointer}.pcell.click:hover{border-color:#f2b84b}.pcell.now{background:linear-gradient(135deg,rgba(208,20,44,.12),transparent)}.pcell.warn{border-color:#e5484d;background:rgba(229,72,77,.1)}.plab{font-size:10.5px;font-weight:800;letter-spacing:.08em;color:var(--mut)}.pval{font-weight:800;font-size:16px;line-height:1.25;margin-top:2px;overflow:hidden;text-overflow:ellipsis}.pbar{height:4px;background:var(--btn);border-radius:3px;margin-top:6px;overflow:hidden}.pbar i{display:block;height:100%;width:0;background:#d0142c}.pquick{margin:0 0 10px}.tabs .pultbtn{background:#d0142c;color:#fff;border-color:#d0142c;font-weight:800}.tabs .pultbtn.on{outline:2px solid #f2b84b}.rd{display:grid;grid-template-columns:44px 1fr auto;gap:8px;align-items:start;padding:6px 4px;border-bottom:1px solid var(--line)}.rd.cur{background:var(--now);border-radius:8px}.rd.past{opacity:.5}.rd.pend{background:rgba(229,72,77,.08)}.rdt{font-variant-numeric:tabular-nums;color:var(--mut);font-size:12px;padding-top:2px}.rda{display:flex;gap:3px}button.xs{padding:2px 7px;font-size:12px;border-radius:6px;min-width:0}button.xs.ok{background:#2fb67c;color:#fff;border-color:#2fb67c}@media(max-width:900px){.pult{grid-template-columns:1fr 1fr}}.adduser input{background:var(--inp);color:var(--ink);border:1px solid var(--bd);border-radius:8px;padding:7px 9px;font:inherit;width:220px}.userbar{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:10px 0 0;padding:8px 10px;background:var(--card);border:1px solid var(--bd);border-radius:10px}.userbar select{background:var(--inp);color:var(--ink);border:1px solid var(--bd);border-radius:8px;padding:5px 8px;font:inherit;font-weight:700}.tabs.grouped{display:flex;flex-wrap:wrap;gap:6px}.tgroup{display:flex;flex-wrap:wrap;gap:5px;align-content:flex-start;background:var(--card);border:1px solid var(--bd);border-radius:10px;padding:6px 7px 7px}.tgroup .tgl{width:100%;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:var(--mut)}.tabs.grouped button{flex:0 0 auto;min-width:0;padding:5px 9px;font-size:13px}.tgroup{flex:0 1 auto;align-items:center;padding:4px 6px}.tgroup .tgl{width:auto;margin:0 4px 0 2px;font-size:10px}.tabs button.rotab::after{content:" 👁";font-size:11px}.robar{display:none;margin:0 0 10px;padding:7px 12px;border-radius:8px;background:#fef3c7;color:#78350f;font-size:13px;font-weight:600}body.dark .robar{background:#3a2a08;color:#fde68a}.small{font-size:12px}ul.plain{list-style:none;padding:0;margin:0}ul.plain li{padding:4px 0;border-bottom:1px solid var(--line)}.todo{margin:0;padding-left:0;list-style:none}.todo li{padding:6px 0;border-bottom:1px solid var(--line);display:flex;gap:8px;align-items:baseline}.kpi.click{cursor:pointer}.kpi.click:hover{border-color:#f2b84b}.kpi .big{font-size:20px;white-space:normal}#hToday li.live{background:var(--now);border-radius:6px;padding-left:6px}#hToday li.past{opacity:.5}.rchip{display:inline-flex;align-items:center;gap:3px;margin:2px 4px 2px 0;padding:2px 7px;border-radius:12px;border:1px solid var(--bd);font-size:12px;cursor:pointer;white-space:nowrap}.rchip.on{background:var(--rc);border-color:var(--rc);color:#fff}.rchip input{margin:0}#uMatrix th.vth{height:110px;white-space:nowrap;vertical-align:bottom;padding:4px 2px}#uMatrix th.vth span{writing-mode:vertical-rl;transform:rotate(180deg);font-size:12px}#uMatrix td.mc{text-align:center;padding:3px}.mc-e{background:rgba(47,182,124,.16)}.mc-v{background:rgba(59,111,216,.12)}.daytabs button{display:flex;flex-direction:column;align-items:flex-start;min-width:96px}.daytabs button.on{background:#f2b84b;color:#1b1405;border-color:#f2b84b}.daytabs button.today b::after{content:" •";color:#d0142c}.daytabs button.on .mut{color:#3b2a05}tr.warnrow td{background:rgba(229,72,77,.13)}.board{display:grid;grid-template-columns:repeat(7,minmax(130px,1fr));gap:6px;overflow-x:auto}.bcol{background:var(--btn);border:1px solid var(--bd);border-radius:10px;padding:6px;display:flex;flex-direction:column;gap:4px}.bcol.today{border-color:#f2b84b;box-shadow:0 0 0 2px rgba(242,184,75,.4)}.bh{font-weight:800;display:flex;flex-direction:column}.bs{background:var(--card);border-left:4px solid var(--sc);border-radius:6px;padding:4px 6px;font-size:12px;line-height:1.3}.bs.live{background:var(--now)}.sgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(330px,1fr));gap:12px}.sgrid .card{margin:0}.sbar{display:grid;grid-template-columns:140px 1fr 62px;gap:8px;align-items:center;font-size:13px;padding:2px 0}.sbar .st{background:var(--btn);border-radius:6px;height:12px;overflow:hidden}.sbar .st i{display:block;height:100%;background:linear-gradient(90deg,#3b6fd8,#22a6a6);border-radius:6px}.sbar .sv{text-align:right;font-variant-numeric:tabular-nums}.donut{display:flex;gap:12px;align-items:center;flex-wrap:wrap}.dot{display:inline-block;width:10px;height:10px;border-radius:50%;margin-right:6px}.hours{display:grid;grid-template-columns:repeat(24,1fr);gap:2px;height:120px;align-items:end}.hours div{display:flex;flex-direction:column;justify-content:flex-end;height:100%;font-size:10px;text-align:center;color:var(--mut)}.hours i{display:block;background:#22a6a6;border-radius:3px 3px 0 0;min-height:2px}.pdot{display:inline-block;width:11px;height:11px;border-radius:50%;margin-right:6px;vertical-align:-1px;background:#9aa4b2}.pdot.g{background:#16a34a;box-shadow:0 0 0 3px rgba(22,163,74,.25)}.pdot.y{background:#f59e0b;animation:pdp 1.2s ease-in-out infinite}.pdot.o{background:0 0;border:2px solid #9aa4b2;width:7px;height:7px}@keyframes pdp{50%{opacity:.35}}@media (prefers-reduced-motion:reduce){.pdot.y{animation:none}}</style></head><body><div class="wrap"><div class="row"><span id="hLogo" class="hlogo"></span><h1 class="sp"><span id="hName">Naše TV</span> · Programové studio</h1><label class="chk">Stanice <input id="station" value="Naše TV" style="width:120px;background:var(--inp);color:var(--ink);border:1px solid var(--bd);border-radius:8px;padding:5px 8px;font:inherit"></label> <button id="bTheme" class="sm">🌙 Tmavý</button> <label class="chk"><span data-i="language">Jazyk</span> <select id="lang"></select></label></div><div class="mut">RSS zprávy → třídění a hodnocení → automatický program relace → vysílání s avatarem. Ukázková verze; logika se později přenese do portálu na hostingu.</div><div class="userbar" id="userbar"><span class="mut">👤 Přihlášen:</span> <select id="curUser" data-ro-ok></select> <span id="curRoles"></span> <span class="sp"></span><span class="mut small" id="authNote">Ukázka: přepínání uživatelů nahrazuje přihlášení. V portálu: heslo + dvoufázové ověření.</span></div><div class="tabs grouped"><div class="tgroup"><span class="tgl">Start</span> <button data-t="tT" class="on">Vysílání teď</button> <button data-t="tRZ">Řízení vysílání</button> <button data-t="tKS">Ke schválení <span id="ksPocet"></span></button> <button data-t="tH">🏠 Přehled</button> <button data-t="t4" class="pultbtn">🎛 <span data-i="tab_air">Pult vysílání</span></button> <button data-t="tW">🗓 Rozvrh</button></div><div class="tgroup"><span class="tgl">Redakce</span> <button data-t="t1">1 · <span data-i="tab_sources">Zdroje</span> <span id="nItems"></span></button> <button data-t="t2">2 · <span data-i="tab_sort">Třídění</span> <span id="nStories"></span></button> <button data-t="t3">3 · <span data-i="tab_program">Program</span> <span id="nProg"></span></button> <button data-t="tK">Korespondenti</button> <button data-t="tPR">📐 Pravidla zpráv</button><button data-t="tMD">🎙 Moderátoři a dialogy</button><button data-t="tSZ">🎄 Sezóny</button></div><div class="tgroup"><span class="tgl">Pořady a výroba</span> <button data-t="tP">📺 Pořady</button> <button data-t="tV">🎬 Video zprávy</button> <button data-t="tIL">🖼 Ilustrace <span id="ilPocet"></span></button> <button data-t="tVY">📤 Výroba videí <span id="vyPocet"></span></button> <button data-t="tM">🎙 Moderátoři</button></div><div class="tgroup"><span class="tgl">Finance a obchod</span> <button data-t="tB">💰 Rozpočet</button> <button data-t="tR">📢 Reklama</button> <button data-t="tI">🏪 Inzerenti</button></div><div class="tgroup"><span class="tgl">Správa</span> <button data-t="tS">📊 Statistika</button> <button data-t="tU">👥 Uživatelé a role</button> <button data-t="t0"><span data-i="tab_charter">Charta</span></button></div></div><div class="robar" id="robar">🔒 Tuto záložku máte jen pro čtení – změny může dělat jiná role.</div><div class="tab on" id="tT"><style>
#tT .tt{max-width:980px}#ttV{font-size:30px;line-height:1.2;font-weight:800;margin:6px 0 4px}#ttK{margin:18px 0}
.ttr{display:grid;grid-template-columns:118px 1fr auto;gap:4px 22px;align-items:center;padding:18px 0;border-top:1px solid var(--line)}.ttr h3{font-size:21px;margin:0}.ttr p{margin:0;font-size:16px}.ttr .c{color:var(--mut);font-size:14.5px}
.tts{font-weight:700;font-size:15px;text-align:center;padding:9px 4px;border-radius:8px;background:#5b6472;color:#fff}.tts.ok{background:#18794a}.tts.pozor{background:#f6c945;color:#1a2233}.tts.chyba{background:#c62839}
#tT .vel{font-size:17px;padding:12px 20px}#ttM{min-height:1.5em;font-size:16px;margin-top:10px}#tT a.ot{font-weight:700;font-size:16px;color:var(--acc,#1f4fbf);padding:10px 0}
@media(max-width:640px){.ttr{grid-template-columns:1fr}.tts{justify-self:start;padding:6px 16px}#ttV{font-size:25px}#tT .vel{width:100%}}
</style><div class="card tt"><div id="ttV" role="status">Zjišťuji stav…</div><div class="mut" id="ttC"></div><div id="ttK"></div>
<div class="row"><button class="pri vel" id="ttRun" data-ro-ok>Načíst nové zprávy</button><button class="vel" id="ttSch" data-ro-ok>Ke schválení</button></div><div id="ttM" role="status"></div></div></div><div class="tab" id="tRZ"><style>
#tRZ .rz{max-width:980px}#tRZ h2{margin:0 0 4px}#tRZ p{margin:0 0 12px;font-size:16px}#tRZ .vel{font-size:16px;padding:11px 18px;min-height:44px}#tRZ textarea,#tRZ .rzi{width:100%;font:inherit;font-size:17px;padding:10px 12px;box-sizing:border-box;border:1px solid var(--line);border-radius:8px;background:var(--card,#fff);color:inherit}
#tRZ .rzr{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-top:10px}#tRZ .rzr select{font:inherit;font-size:16px;padding:10px;min-height:44px}#rzMs,#rzVs{font-weight:700}#tRZ .cerv{background:#c62839;color:#fff;border:0}#rzM{position:sticky;bottom:8px;z-index:3;font-size:16px;font-weight:700;padding:10px 14px;background:#fff;border:1px solid var(--line);border-radius:8px}#rzM:empty{display:none}
#rzT{width:100%;border-collapse:collapse;font-size:16px}#rzT th{position:static;text-align:left;font-size:14px;color:var(--mut);font-weight:600;padding:6px 8px}#rzT td{border-top:1px solid var(--line);padding:9px 8px;vertical-align:middle}#rzT .sk td{font-weight:800;padding-top:18px;border-top:0}#rzT .h{font-variant-numeric:tabular-nums;font-weight:700;white-space:nowrap}#rzT .ch{color:#c62839;font-weight:700}#rzT .vyp{opacity:.55}#rzT input[type=checkbox]{width:22px;height:22px}#rzT button{min-width:40px;min-height:40px;font-size:15px}
#rzZ{list-style:none;padding:0;margin:0}#rzZ li{display:flex;gap:14px;align-items:center;border-top:1px solid var(--line);padding:10px 0;font-size:16px}#rzZ span{flex:1}#rzZ button{min-height:44px}#rzZ .s{opacity:.55;text-decoration:line-through}
@media(max-width:700px){#rzT thead{display:none}#rzT tr{display:grid;grid-template-columns:auto 1fr auto;border-top:1px solid var(--line);padding:8px 0}#rzT td{border:0;padding:4px 6px}#rzT .st{grid-column:2/4}#rzT .ov{grid-column:1/4}#rzT .sk{display:block}#rzZ li{flex-wrap:wrap}#rzZ span{flex-basis:100%}}
</style>
<div class="card rz"><h2>Mimořádné hlášení</h2><p class="mut">Červený pruh přes vysílání. Diváci ho uvidí nejpozději do dvou minut a po uplynutí doby zmizí sám.</p><label for="rzMt">Text hlášení</label><textarea id="rzMt" rows="2" maxlength="120"></textarea>
<div class="rzr"><label for="rzMd">Platí</label><select id="rzMd"><option value="15">15 minut</option><option value="30">30 minut</option><option value="60" selected>1 hodinu</option><option value="180">3 hodiny</option><option value="720">12 hodin</option></select><button class="vel cerv" id="rzMg" type="button">Spustit hlášení</button><button class="vel" id="rzMx" type="button" hidden>Stáhnout hlášení</button><span id="rzMs"></span></div></div>
<div class="card rz"><h2>Žlutá lišta</h2><div class="rzr"><label class="chk" style="font-size:17px"><input type="checkbox" id="rzL" style="width:22px;height:22px"> Lišta běží ve vysílání</label></div>
<div style="margin-top:14px"><label for="rzVt">Vlastní věta redakce (jde hned za hlavními zprávami)</label><input class="rzi" id="rzVt" maxlength="160"></div><div class="rzr"><label for="rzVd">Platí</label><select id="rzVd"><option value="180">3 hodiny</option><option value="720">12 hodin</option><option value="1440" selected>1 den</option><option value="4320">3 dny</option></select><button class="vel" id="rzVg" type="button">Zařadit větu</button><button class="vel" id="rzVx" type="button" hidden>Odebrat větu</button><span id="rzVs"></span></div>
<h3 style="margin:22px 0 6px">Zprávy, které v liště právě jsou</h3><ul id="rzZ"></ul></div>
<div class="card rz"><h2>Ukazatele</h2><p class="mut">Zaškrtnuté jdou do lišty v tomto pořadí. Hodnoty se stahují samy. Ručně zadaná hodnota má přednost, dokud nezastará nebo ji nevrátíte na automatickou.</p><table id="rzT"><thead><tr><th>V liště</th><th>Ukazatel</th><th>Hodnota</th><th>Trend, datum a zdroj</th><th>Úpravy</th></tr></thead><tbody></tbody></table></div>
<div class="rz" id="rzM" role="status"></div></div><div class="tab" id="tKS"><style>
#tKS .ks{max-width:860px}#ksT{font-size:30px;line-height:1.25;font-weight:800;margin:10px 0 12px;overflow-wrap:anywhere}#ksX{font-size:19px;line-height:1.5;margin:0 0 14px}#ksP{font-size:16px;line-height:1.5}#ksP summary{cursor:pointer;padding:8px 0;font-weight:600}
#ksD{display:grid;grid-template-columns:max-content 1fr;gap:6px 18px;margin:0 0 20px;font-size:16px}#ksD dt{color:var(--mut)}#ksD dd{margin:0}#ksD a{color:#1f4fbf;font-weight:600}
.ksb{display:grid;grid-template-columns:1fr 1fr;gap:14px}.ksb button{font-size:21px;font-weight:700;padding:20px 10px;border-radius:10px;border:0;color:#fff;cursor:pointer}#ksA{background:#18794a}#ksN{background:#5b6472}.ksb button:disabled{opacity:.55;cursor:default}
#tKS button:focus-visible{outline:3px solid #1f4fbf;outline-offset:3px}#ksM{min-height:1.5em;margin:14px 0 0;font-size:16px}#tKS .vel{font-size:16px;padding:11px 18px}.ksw{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}.ksw button{font-size:16px;padding:9px 14px}.ksw button[aria-pressed=true]{background:#1f4fbf;color:#fff;border-color:#1f4fbf}
@media(max-width:640px){#ksT{font-size:24px}#ksX{font-size:17px}#ksD{grid-template-columns:1fr;gap:0}#ksD dd{margin:0 0 8px}}
</style><div class="card ks"><div class="mut" id="ksC" role="status">Načítám zprávy…</div><div id="ksZ" hidden><h2 id="ksT" tabindex="-1"></h2><p id="ksX"></p><details id="ksP"><summary>Text ze zdroje (nevysílá se)</summary><p></p></details><dl id="ksD"></dl><div class="ksb"><button id="ksA">Ano, vysílat</button><button id="ksN">Ne, nevysílat</button></div></div>
<p id="ksM" role="status"></p><button class="vel" id="ksB" hidden></button></div>
<div class="card ks" id="ksW" hidden><h2>Co zprávy zadržuje</h2><p class="mut">Zpráva čeká, když obsahuje některé z těchto slov. Klepnutím projdete jen zprávy s tímto slovem.</p><div class="ksw" id="ksS"></div></div>
<div class="card ks" id="ksO" hidden><h2>Starší zprávy</h2><p id="ksOt"></p><button class="vel" id="ksOb"></button></div></div><div class="tab" id="tH"><div class="card"><div class="row"><h2 class="sp" id="hHello">Přehled</h2><span id="hRoles"></span></div><p class="mut" id="hIntro"></p><div class="kpis" id="hKpis"></div></div><div class="flex2"><div class="card"><h2>Moje úkoly</h2><ul class="todo" id="hTodo"></ul></div><div class="card"><h2>Dnes ve vysílání</h2><ul class="plain" id="hToday"></ul><button class="sm" data-go="tW" data-ro-ok>Celý rozvrh →</button></div></div><div class="card"><h2>Rychlé odkazy</h2><div class="row" id="hLinks"></div></div></div><div class="tab" id="tW"><div class="card"><div class="row"><h2 class="sp">Týdenní rozvrh vysílání</h2><label class="chk">Nástěnka je vidět: <select id="wVis"></select></label> <label class="chk" title="Zprávy ve všední dny běží každý den ve stejné hodiny – úprava jednoho dne se propíše do Po–Pá"><input type="checkbox" id="wLock"> Pevné časy zpráv Po–Pá</label></div><p class="mut">Rozvrh určuje, kdy co běží, kdo moderuje a z jakých kategorií zdrojů se pořad skládá. Každý den má <b>profil</b> – přednastavené volby výběru zpráv (např. víkend: víc pozitivních zpráv a kultury, méně sporných témat). Z rozvrhu se generuje nástěnka pro diváky.</p><div class="row daytabs" id="wDays"></div></div><div class="card"><div class="row"><h2 class="sp" id="wDayTitle"></h2><label class="chk">Profil dne <select id="wProfile"></select></label> <button class="sm" id="wAdd">+ Přidat pořad</button> <button class="sm" id="wCopy">Kopírovat tento den do Po–Pá</button> <button class="sm" id="wReset">Obnovit výchozí rozvrh</button> <button class="sm" id="wExport" data-ro-ok>Kopírovat rozvrh (JSON)</button></div><div class="mut" id="wProfDesc" style="margin:4px 0 8px"></div><div class="tw"><table id="wTable"><thead><tr><th>Čas</th><th>Konec</th><th>Typ</th><th>Název</th><th>Moderuje</th><th>Min</th><th>Kategorie zdrojů</th><th></th></tr></thead><tbody></tbody></table></div><div class="note" id="wWarn" style="display:none"></div></div><div class="card"><div class="row"><h2 class="sp">Nástěnka – náhled</h2><span class="mut" id="wVisNote"></span></div><div class="board" id="wBoard"></div></div></div><div class="tab" id="tS"><div class="card"><div class="row"><h2 class="sp">Statistika diváků <span class="proto">UKÁZKOVÁ DATA</span></h2><label class="chk">Období <select id="sPer" data-ro-ok><option value="7">7 dní</option><option value="30" selected="selected">30 dní</option><option value="90">90 dní</option></select></label></div><p class="mut">Čísla jsou ukázková. V portálu je bude plnit vestavěný měřicí skript (bez cookies) a volitelně Matomo nebo Plausible. Údaje o věku a pohlaví se neodhadují – pocházejí jen z dobrovolného dotazníku v profilu diváka, a proto u nich uvádíme počet odpovědí.</p><div class="kpis" id="sKpis"></div></div><div class="sgrid"><div class="card"><h2>Země původu diváků</h2><div id="sCountry"></div><div class="mut small">Země podle IP adresy (GeoIP na serveru); IP adresa se hned zahodí.</div></div><div class="card"><h2>Jazyk poslechu</h2><div id="sLang"></div><div class="mut small">Jazyk, ve kterém divák portál poslouchá nebo čte (vlastní volba, jinak jazyk prohlížeče).</div></div><div class="card"><h2>Dárci a diváci zdarma</h2><div class="donut" id="sDonors"></div><div id="sDonTxt" class="mut small"></div></div><div class="card"><h2>Kraje ČR</h2><div id="sRegion"></div></div><div class="card"><h2>Věk <span class="mut" id="sAgeN"></span></h2><div id="sAge"></div><div class="mut small">Z dobrovolného dotazníku – nemusí odpovídat všem divákům.</div></div><div class="card"><h2>Zařízení a způsob sledování</h2><div id="sDev"></div></div><div class="card"><h2>Nejsledovanější pořady</h2><div id="sShows"></div></div><div class="card"><h2>Kdy se díváme</h2><div id="sHours" class="hours"></div><div class="mut small">Průměrný počet diváků podle hodiny – pomáhá ladit rozvrh.</div></div></div><div class="card"><h2>Zdroje analytiky</h2><div class="tw"><table id="sSrc"><thead><tr><th>Zdroj</th><th>Co poskytne</th><th>Soukromí</th><th>Stav</th></tr></thead><tbody></tbody></table></div><details style="margin-top:8px"><summary>Vestavěný měřicí skript pro portál (návrh)</summary><textarea readonly="readonly" id="sSnippet" data-ro-ok></textarea></details></div></div><div class="tab" id="tU"><div class="card"><div class="row"><h2 class="sp">Uživatelé administrace</h2></div><p class="mut">Každý uživatel může mít více rolí; jeho práva jsou součtem rolí (vždy platí vyšší oprávnění). Roli „Hlavní“ může přidělit jen jiný hlavní uživatel a vždy musí zůstat aspoň jeden aktivní.</p><div class="tw"><table id="uTable"><thead><tr><th>Jméno</th><th>E-mail</th><th>Role</th><th>Aktivní</th><th>2FA</th><th></th></tr></thead><tbody></tbody></table></div><div class="row adduser" style="margin-top:10px"><input id="uName" placeholder="Jméno a příjmení"><input id="uMail" placeholder="e-mail" type="email"><button class="pri" id="uAdd">+ Přidat uživatele</button><span id="uMsg" class="mut"></span></div></div><div class="card"><div class="row"><h2 class="sp">Role a oprávnění</h2><button class="sm" id="uMatReset">Výchozí oprávnění</button></div><p class="mut">✏ = úpravy, 👁 = jen čtení, – = záložka se nezobrazí. Matici může měnit jen role Hlavní.</p><div class="tw"><table id="uMatrix"></table></div></div><div class="card"><h2>Záznam změn</h2><ul class="plain small" id="uAudit"></ul></div></div><div class="tab" id="tVY"><div class="card"><div class="row"><h2 class="sp">Výroba videí na přání</h2><button class="sm" id="vyObnov" data-ro-ok>↻ Obnovit</button></div><p class="mut">Vyberte zprávu a moderátorku a pošlete ji k výrobě. Domácí výroba ji při dalším cyklu vyrobí přednostně (Start29 → volba 7) a nahraje video na web. Moderátorka se změní i ve webovém vysílání; dosavadní hlas a video jiné moderátorky se smažou a vzniknou znovu.</p><div class="row" style="gap:8px;margin:6px 0"><label class="chk"><input type="checkbox" id="vyJenBez" checked="checked"> jen zprávy bez videa</label><span class="sp"></span><span id="vyInfo" class="mut small"></span></div><div id="vyMsg" class="mut"></div><div class="tw"><table><thead><tr><th>Kdy</th><th>Zpráva</th><th>Rubrika</th><th>Moderuje</th><th>Video</th><th>Výroba</th></tr></thead><tbody id="vyList"></tbody></table></div></div></div><div class="tab" id="tIL"><div class="card"><div class="row"><h2 class="sp">AI ilustrace ke zprávám</h2><button class="sm" id="ilObnov" data-ro-ok>↻ Obnovit</button></div><p class="mut">Ilustrace generuje lokální výroba (SDXL, FLUX) a jsou vždy označené <b>ILUSTRACE AI</b>. Schválené může výroba použít jako podklad ke zprávě; každou lze kdykoli stáhnout z vysílání. Modely s nekomerční licencí (např. FLUX dev) schválit nejdou.</p><div class="row" style="gap:12px;align-items:center;background:var(--btn);border:1px solid var(--bd);border-radius:10px;padding:8px 12px"><b>Automatické schvalování</b><span id="ilPravidlo" class="mut"></span><span class="sp"></span><input id="ilKdo" placeholder="Vaše jméno" style="width:180px;background:var(--inp);color:var(--ink);border:1px solid var(--bd);border-radius:8px;padding:5px 8px;font:inherit"><button class="sm" id="ilAuto"></button></div><p class="mut small" style="margin:6px 0 0">Pravidlo: schválí se sama ilustrace z modelu s licencí pro vysílání, označená ILUSTRACE AI, technicky v pořádku a mimo zakázané rubriky (počasí). Ostatní čekají zde.</p><div class="row" id="ilFiltr" style="margin:10px 0 6px;gap:6px"><button class="on" data-ilf="ceka">Čeká</button><button data-ilf="schvaleno">Schválené</button><button data-ilf="zamitnuto">Zamítnuté / stažené</button><button data-ilf="vse">Vše</button></div><div id="ilMsg" class="mut"></div><div id="ilGrid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:10px"></div></div></div><div class="tab" id="t0"><div class="card charter"><h2>Charta nezávislého vysílání a podpory demokracie</h2><div class="mut">Verze 0.1 – návrh k veřejné diskusi. Závazná pro redakci, přispěvatele i automatické nástroje portálu.</div><h3>Preambule</h3><p>Portál slouží veřejnosti. Je financován dobrovolnými příspěvky a nezávisí na žádné politické straně, státním orgánu ani jednotlivém dárci. Jeho posláním je pravdivě informovat, vzdělávat a posilovat demokratickou společnost, ve které si lidé mohou utvářet vlastní názor.</p><h3>Článek 1 – Pravdivost a ověřování</h3><p>Zveřejňujeme jen informace, které umíme doložit zdrojem. Každá zpráva uvádí, odkud pochází. Co nevíme jistě, výslovně označíme jako neověřené.</p><h3>Článek 2 – Oddělení zpráv, názorů a propagace</h3><p>Zpravodajství, komentář, propagační sdělení a reklama jsou vždy viditelně odlišeny. Každý příspěvek nese označení účelu a míry sporu (viz níže).</p><h3>Článek 3 – Nestrannost a pluralita</h3><p>Nepodporujeme žádnou stranu, hnutí ani kandidáta. U sporných témat dáváme prostor více stranám a jejich argumenty prezentujeme férově. Témata vybíráme podle důležitosti pro veřejnost, ne podle toho, komu prospějí.</p><h3>Článek 4 – Ochrana demokratických institucí</h3><p>Hájíme principy, na kterých stojí demokracie, bez ohledu na to, kdo je právě u moci: svobodné a férové volby, ústavu a právní stát, nezávislé soudy, svobodu projevu a médií, práva menšin a veřejnou kontrolu moci. Kritika konkrétních politiků a rozhodnutí je legitimní; útoky na samotné instituce a pravidla demokratické soutěže pojmenováváme.</p><h3>Článek 5 – Respekt a lidská důstojnost</h3><p>Nešíříme nenávist, nezesměšňujeme skupiny lidí a nezveřejňujeme soukromé údaje. U tragických událostí chráníme oběti a jejich blízké.</p><h3>Článek 6 – Mládež a senioři</h3><p>Pro mladé lidi připravujeme obsah, který rozvíjí kritické myšlení a mediální gramotnost. Pro starší lidi obsah srozumitelný, užitečný a potěšující, včetně ochrany před podvody a dezinformacemi.</p><h3>Článek 7 – Transparentnost umělé inteligence</h3><p>Avatar a hlas jsou syntetické a vždy tak označené. AI pomáhá třídit a připravovat texty, ale o zveřejnění rozhoduje člověk. Pravidla třídění jsou veřejná.</p><h3>Článek 8 – Nezávislé financování</h3><p>Žádný dárce nesmí financovat víc než stanovený podíl rozpočtu. Dárci nad určenou částku jsou zveřejněni. Dárci ani inzerenti nemají vliv na obsah.</p><h3>Článek 9 – Opravy a odpovědnost</h3><p>Chyby opravujeme rychle a viditelně, s uvedením, co bylo špatně. Každý může chybu nahlásit. Redakce zveřejňuje, kdo za obsah odpovídá.</p><h3>Článek 10 – Otevřenost</h3><p>Charta, pravidla třídění i hospodaření jsou veřejné. Změny charty se zveřejňují k připomínkám dopředu.</p><h3>Označení příspěvků</h3><p class="mut">Každá zpráva má <b>účel</b> a <b>míru sporu</b>. Automatika navrhne označení podle obsahu, redaktor ho potvrdí nebo změní. Diskutabilní a citlivé zprávy jdou do vysílání až po schválení.</p><div id="legend"></div></div></div><div class="tab" id="tB"><div class="card"><div class="row"><h2 class="sp">Veřejný rozpočet stanice – <span id="bMonth"></span> <span class="proto">PROTOTYP · UKÁZKOVÁ ČÍSLA</span></h2><button class="pri" id="bDonate">♥ Přispět</button></div><p class="mut">Stanice žije jen z dobrovolných příspěvků. Ukazujeme, kolik stojí měsíc provozu, kolik už se vybralo a co ještě chybí. Vybrané peníze pokrývají položky v pořadí podle priority (shora dolů). Pravidla podle charty, čl. 8: jeden dárce nejvýše <b>5 %</b> rozpočtu, dárci nad 10 000 Kč měsíčně jsou zveřejněni.</p><div class="kpis"><div class="kpi"><span class="mut">Potřebujeme / měsíc</span><span class="big" id="kNeed"></span></div><div class="kpi"><span class="mut">Vybráno</span><span class="big" id="kHave"></span></div><div class="kpi"><span class="mut">Ještě chybí</span><span class="big" id="kMiss"></span></div><div class="kpi"><span class="mut">Přispěvatelů</span><span class="big" id="kDon"></span><span class="mut" id="kAvg"></span></div></div><div class="pbar" style="height:18px"><i id="kBar"></i></div><div class="mut" id="kPct" style="margin-top:4px"></div></div><div class="card"><div class="row"><h2 class="sp">Položky rozpočtu</h2><label class="chk"><input type="checkbox" id="bEdit"> Upravit (redakce)</label></div><div class="tw"><table id="tBudget"><thead><tr><th>Položka</th><th>Kč / měsíc</th><th>Pokryto</th><th style="width:28%">Stav</th></tr></thead><tbody></tbody></table></div><div class="row" style="margin-top:8px;display:none" id="bEditRow"><span class="mut">Vybráno tento měsíc (Kč):</span><input type="number" id="bHave" style="width:130px"> <span class="mut">Přispěvatelů:</span><input type="number" id="bDonN" style="width:90px"> <span class="mut">Největší dárce (Kč):</span><input type="number" id="bTop" style="width:110px"></div><div id="bRule" class="note"></div></div><div class="card"><div class="row"><h2 class="sp">Poslední příspěvky (živě)</h2><label class="chk"><input type="checkbox" id="donSim" checked="checked"> Simulovat příchozí příspěvky (ukázka)</label></div><div id="donList" class="mut">Zatím žádné.</div></div></div><div class="modal" id="mDonate"><div class="box"><h2>Přispět na provoz <span class="proto">PROTOTYP</span></h2><p class="mut">Vyberte částku a frekvenci. Platební brána zatím není napojená – nic se neodešle ani nestrhne.</p><div class="amts" id="dAmts"><button>100 Kč</button><button class="on">200 Kč</button><button>500 Kč</button><button>1 000 Kč</button><input type="number" id="dOwn" placeholder="Jiná částka" style="width:120px;background:var(--inp);color:var(--ink);border:1px solid var(--bd);border-radius:8px;padding:6px 8px;font:inherit"></div><div class="row"><label class="chk"><input type="radio" name="dFreq" value="m" checked="checked"> Měsíčně</label><label class="chk"><input type="radio" name="dFreq" value="1"> Jednorázově</label></div><label class="chk" style="margin-top:8px"><input type="checkbox" id="dAnon"> Nechci být uveden(a) ve veřejném seznamu dárců</label><div id="dMsg" class="note" style="display:none"></div><div class="row" style="margin-top:12px"><button class="pri" id="dGo">Pokračovat k platbě</button><button id="dClose">Zavřít</button></div></div></div><div class="tab" id="tK"><div class="card"><div class="row"><h2 class="sp">Staň se naším korespondentem <span class="proto">PROTOTYP</span></h2><label class="chk">Pohled: <select id="kView"><option value="k">Korespondent</option><option value="m">Moderátor redakce</option></select></label></div><p class="mut">Dobrovolní korespondenti posílají zprávy, fotky a videa ze svého okolí. Každý příspěvek projde moderací a ověřením podle charty, než se dostane do vysílání. Prototyp: data zůstávají jen v tomto prohlížeči, nic se neodesílá.</p></div><div id="kReg" class="card form"><h2>1 · Registrace</h2><div class="grid2"><div><label>Jméno a příjmení *</label><input id="rName"></div><div><label>E-mail *</label><input id="rMail" type="email"></div><div><label>Telefon</label><input id="rTel"></div><div><label>Region / obec *</label><input id="rReg" placeholder="např. Liberec"></div><div><label>Oblast zájmu</label><select id="rTopic"><option>Region a obec</option><option>Zdraví</option><option>Školství</option><option>Kultura</option><option>Sport</option><option>Doprava</option><option>Životní prostředí</option></select></div><div><label>Profese (nepovinné)</label><input id="rJob"></div></div><label class="chk"><input type="checkbox" id="rCh"> Přečetl(a) jsem chartu a budu ji dodržovat *</label> <label class="chk"><input type="checkbox" id="rGdpr"> Souhlasím se zpracováním osobních údajů pro účely spolupráce *</label><p class="mut">Po registraci následuje ověření totožnosti (v ostré verzi např. bankovní identitou). Do té doby nesou příspěvky označení „neověřený přispěvatel“.</p><button class="pri" id="rGo">Zaregistrovat</button> <span id="rMsg" class="mut"></span></div><div id="kAcc" class="card form" style="display:none"><div class="row"><h2 class="sp">2 · Můj účet</h2><button class="sm" id="rOut">Smazat účet</button></div><div id="accInfo" class="mut"></div><h2 style="margin-top:14px">3 · Odeslat příspěvek k moderaci</h2><div class="grid2"><div><label>Titulek *</label><input id="pTitle"></div><div><label>Místo a čas události *</label><input id="pWhere" placeholder="Liberec, 19. 11. 2026 10:30"></div><div><label>Typ</label><select id="pType"><option>Zpráva</option><option>Fotoreportáž</option><option>Video</option><option>Pozvánka na akci</option><option>Názor / komentář</option></select></div><div><label>Zdroj informace</label><select id="pSrc"><option>Byl(a) jsem očitým svědkem</option><option>Oficiální zdroj (úřad, policie…)</option><option>Zprostředkovaně (od jiné osoby)</option></select></div></div><label>Text *</label><textarea id="pText" placeholder="Co, kdo, kde, kdy, proč. Jen ověřená fakta, bez osobních údajů třetích osob."></textarea> <label>Příloha (foto / video)</label><input type="file" id="pFile" accept="image/*,video/*"> <label class="chk"><input type="checkbox" id="pRights"> Přílohu jsem pořídil(a) sám/sama nebo mám souhlas autora a zobrazených osob</label> <button class="pri" id="pGo">Odeslat k moderaci</button> <span id="pMsg" class="mut"></span><h2 style="margin-top:14px">Moje příspěvky</h2><div id="myPosts" class="mut">Zatím žádné.</div></div><div id="kMod" class="card" style="display:none"><h2>Fronta moderace</h2><p class="mut">Moderátor zkontroluje fakta, zdroj a práva k přílohám. Schválený příspěvek se přidá jako zdroj „Dobrovolní korespondenti“ do třídění a programu.</p><div id="modList" class="mut">Fronta je prázdná.</div></div></div><div class="tab" id="t1"><div class="card"><h2>Načtení RSS</h2><div class="note">Tato ukázková stránka nesmí sama stahovat z jiných webů (bezpečnostní omezení). Proto: <b>ukázková data</b> (smyšlené zprávy pro test), nebo <b>nahrajte RSS soubor</b> (otevřete adresu RSS v prohlížeči, uložte jako .xml), nebo <b>vložte text RSS</b>. V portálu na hostingu bude RSS stahovat server sám, automaticky každých pár minut.</div><div class="row"><button class="pri" id="bSample">Načíst ukázková data</button> <label class="file">Nahrát RSS (.xml, i více)<input type="file" id="fRss" accept=".xml,.rss,.atom,application/rss+xml,application/xml,text/xml" multiple="multiple"></label> <button id="bClear">Vymazat vše</button></div><p class="mut" style="margin:10px 0 4px">Nebo vložte obsah RSS/Atom (XML):</p><textarea id="taRss" placeholder="&lt;rss&gt;…&lt;/rss&gt;"></textarea><div class="row" style="margin-top:6px"><input id="srcName" placeholder="Název zdroje" style="background:var(--inp);color:var(--ink);border:1px solid var(--bd);border-radius:8px;padding:7px 10px;font:inherit"><button id="bPaste">Přidat vložený zdroj</button></div></div><div class="card"><h2>Načtené zdroje</h2><div id="srcList" class="mut">Zatím nic.</div></div><div class="card"><div class="row"><h2 class="sp">Registr zdrojů Naše TV</h2><button class="sm" id="rgRec">Doporučený výběr (ověřené, důvěra ★★+)</button><button class="sm" id="rgNone">Zrušit výběr</button></div><p class="mut" style="margin:4px 0 8px">Zaškrtnuté zdroje stanice odebírá: načítač níže je stahuje sám podle intervalu každého zdroje a donačítá jen zprávy novější než poslední načtení. Kde serverový načítač není (tato ukázka), lze zdroj otevřít, uložit jako .xml a nahrát tlačítkem <b>Nahrát .xml</b>. Média zakázaná v EU vybrat nelze.</p><div class="row"><input id="rgQ" placeholder="Hledat" style="flex:1;min-width:140px;background:var(--inp);color:var(--ink);border:1px solid var(--bd);border-radius:8px;padding:6px 9px;font:inherit"> <select id="rgCat"></select><select id="rgReg"></select><select id="rgLang"></select><label class="chk"><input type="checkbox" id="rgOnly"> jen vybrané</label></div><div id="rgCnt" class="mut" style="margin:6px 0"></div><div id="rgList" style="max-height:420px;overflow:auto;border:1px solid var(--line);border-radius:10px;padding:4px 8px"></div><input type="file" id="rgFile" accept=".xml,.rss,.atom,application/rss+xml,application/xml,text/xml" style="display:none"></div><div class="card" id="autoCard"><div class="row"><h2 class="sp">Automatické načítání vybraných zdrojů</h2><label class="chk"><input type="checkbox" id="alOn"> obnovovat automaticky</label> <button class="pri" id="alNow">⟳ Načíst vybrané teď</button><button class="sm" id="alForce" title="Stáhnout znovu i zdroje, kterým ještě neuplynul interval">Vynutit vše</button></div><div class="row" style="margin:2px 0 6px"><span class="mut">Načítat:</span> <label class="chk"><input type="radio" name="alMode" value="ch"> kanály Naší TV (agregátor) – doporučeno</label> <label class="chk"><input type="radio" name="alMode" value="src"> jednotlivé zdroje z registru</label></div><div class="row" id="alChs" style="margin-bottom:6px"></div><p class="mut" style="margin:4px 0 8px" id="alMode">Zjišťuji, jestli je dostupný serverový načítač…</p><div class="tw"><table id="alTable"><thead><tr><th>Zdroj</th><th>Interval</th><th>Načteno</th><th>Zdroj aktualizován</th><th>Nejnovější zpráva</th><th>Nové</th><th>Další</th><th>Stav</th></tr></thead><tbody></tbody></table></div></div></div><div class="tab" id="t2"><div class="card"><h2>Pravidla hodnocení</h2><div class="grid2"><label class="w">Čerstvost – poločas (hodiny): <b id="vHalf"></b><input type="range" id="wHalf" min="1" max="24" value="6"></label> <label class="w">Váha čerstvosti: <b id="vFresh"></b><input type="range" id="wFresh" min="0" max="50" value="35"></label> <label class="w">Váha potvrzení více zdroji: <b id="vCorr"></b><input type="range" id="wCorr" min="0" max="50" value="25"></label> <label class="w">Váha důležitosti tématu: <b id="vImp"></b><input type="range" id="wImp" min="0" max="50" value="20"></label> <label class="w">Váha regionu (Liberecký kraj): <b id="vReg"></b><input type="range" id="wReg" min="0" max="50" value="15"></label> <label class="w">Starší než (h) vyřadit: <b id="vMax"></b><input type="range" id="wMax" min="6" max="96" value="48"></label></div><div class="row" style="margin-top:8px"><span class="mut">Kategorie ve vysílání:</span><span id="catChk" class="row"></span></div></div><div class="card"><div class="row"><h2 class="sp">Příběhy seřazené podle skóre</h2><span class="mut">Stejná zpráva z více zdrojů = jeden příběh.</span></div><div class="tw"><table id="tStories"><thead><tr><th>Skóre</th><th>Zpráva</th><th>Označení</th><th>Kategorie</th><th>Zdroje</th><th>Stáří</th></tr></thead><tbody></tbody></table></div></div></div><div class="tab" id="t3"><div class="card"><h2>Sestavení relace</h2><div class="row"><label class="chk">Začátek <input type="time" id="pStart"></label> <label class="chk">Délka (min) <input type="number" id="pLen" min="2" max="60" value="8" style="width:70px"></label> <label class="chk">Max. zpráv z 1 zdroje <input type="number" id="pPerSrc" min="1" max="20" value="4" style="width:60px"></label> <select id="pAud"><option value="">Relace: pro všechny</option><option value="mladez">Relace: pro mládež</option><option value="senior">Relace: pro seniory</option></select> <select id="pStyle"></select> <select id="pProfile"></select><input id="pCats" placeholder="kategorie: všechny" title="Omezit relaci na kategorie (oddělte čárkou)" style="width:150px"><select id="pSlot"></select> <button class="pri" id="bBuild">Sestavit program</button> <button id="bExport">Kopírovat program (JSON)</button></div><div style="margin:8px 0"><b>Zdroje v této relaci:</b> <span id="progSrc"></span></div><div class="mut" id="pProfNote"></div><div class="note">Šablona relace: úvod s titulky → hlavní zprávy (3 nejvýše hodnocené) → bloky podle kategorií s limity → závěr. Citlivé a diskutabilní zprávy se nevysílají, dokud je redaktor nezaškrtne ✔. Každá položka nese označení podle charty. Relace pro mládež / seniory zvýhodní zprávy s odpovídajícím účelem. Pořadí lze upravit šipkami.</div></div><div class="card"><div class="row"><h2 class="sp">Program</h2><span id="progSum" class="mut"></span></div><div class="tw"><table id="tProg"><thead><tr><th>Čas</th><th>✔</th><th>Položka</th><th>Zdroj</th><th>Délka</th><th></th></tr></thead><tbody></tbody></table></div></div></div><div class="tab" id="t4"><div class="pult"><div class="pcell now"><div class="plab">TEĎ V ROZVRHU</div><div id="pNow" class="pval">–</div><div id="pNowBar" class="pbar"><i></i></div></div><div class="pcell"><div class="plab">DALŠÍ</div><div id="pNext" class="pval">–</div><div id="pNextIn" class="mut small"></div></div><div class="pcell"><div class="plab">RELACE</div><div id="pRel" class="pval">–</div><div id="pRelSub" class="mut small"></div></div><div class="pcell click" data-go="t3"><div class="plab">ČEKÁ NA SCHVÁLENÍ</div><div id="pPend" class="pval">0</div><div class="mut small">sporné / citlivé zprávy</div></div><div class="pcell click" data-go="t1"><div class="plab">ZDROJE</div><div id="pSrc" class="pval">–</div><div id="pSrcSub" class="mut small"></div></div><div class="pcell"><div class="plab">DIVÁCI</div><div id="pView" class="pval">–</div><div class="mut small">ukázková simulace</div></div></div><div class="row pquick"><button class="pri" id="qNext">⚡ Sestavit relaci pro další pořad</button> <button id="qFetch">⟳ Načíst zdroje</button> <button id="qBrk">🔴 Mimořádná zpráva…</button> <button id="qPub" title="Pošle schválené zprávy relace na web. Domácí výrobna k nim doplní hlas a překlady.">📡 Zveřejnit na web</button></div><div class="row pquick" style="margin-top:0"><span id="pubDot" class="pdot" style="display:none"></span><span id="pubInfo" class="mut small">Web: zatím nezveřejněno.</span></div><div class="row pquick" style="margin-top:0"><span class="sp"></span><span class="mut small" title="Klávesové zkratky platí, když nepíšete do pole">⌨ mezerník = spustit/zastavit · N = další · M = zvuk · B = mimořádná zpráva</span></div><div class="card" id="apCard"><div class="row"><h2 class="sp">Autopilot vysílání 24/7</h2><span id="apDot" class="pdot"></span><span id="apState" class="mut small">načítám…</span></div><p class="mut small" style="margin:4px 0 8px">Každé zvolené období server sám stáhne nové zprávy. Běžné zprávy rovnou zařadí do vysílání a domácí výrobna je namluví. Citlivé a sporné zprávy (úmrtí, násilí, válka, politika, soudy…) pošle e-mailem ke schválení jedním kliknutím a po schválení je hned vysílá.</p><div class="row" style="gap:10px;flex-wrap:wrap"><label class="chk"><input type="checkbox" id="apOn"> zapnuto</label> <label>každé <select id="apEvery"><option value="1">1 h</option><option value="2">2 h</option><option value="3">3 h</option><option value="4">4 h</option><option value="6">6 h</option></select></label> <label>nejvýš <input id="apMax" type="number" min="1" max="40" style="width:4.5em"> zpráv za běh</label> <label>e-mail pro schvalování <input id="apMail" type="email" placeholder="vas@email.cz" style="width:16em"></label> <button id="apSave">Uložit</button><button class="pri" id="apRun">▶ Spustit teď</button></div><div class="row" style="gap:8px;margin-top:8px"><label>Přepis vlastními slovy <select id="apPrepis"><option value="auto">nepřepsané jen jako titulek s odkazem</option><option value="prisne">přísně – nepřepsané se nevysílá</option></select></label><span id="apPrepisInfo" class="mut small"></span></div><div id="apPend" style="margin-top:10px"></div><details style="margin-top:8px"><summary class="mut small">Adresa pro cron (WEDOS → Cron, každé 2 hodiny)</summary><code id="apCron" style="word-break:break-all;font-size:12px"></code><p class="mut small">Bez cronu se autopilot spouští sám, kdykoli někdo otevře web nebo se ozve výrobna. Cron zajistí pravidelnost i v noci.</p></details></div><div class="card" id="rzCard"><div class="row"><h2 class="sp">Rozpočet a příspěvky</h2><span id="rzState" class="mut small">načítám…</span></div><p class="mut small" style="margin:4px 0 8px">Skutečná čísla, která vidí diváci na webu. Platby zatím nejsou napojené, proto došlé příspěvky zapisujete ručně.</p><div id="rzSum" style="font-size:1.2em;font-weight:700;margin-bottom:6px"></div><div class="row" style="gap:8px;flex-wrap:wrap"><label>cíl (Kč) <input id="rzCil" type="number" min="0" style="width:6em"></label><button id="rzCilGo">Uložit cíl</button><span class="mut small">Pokud je nižší než náklady, platí náklady.</span></div><div class="row" style="gap:8px;flex-wrap:wrap;margin-top:8px"><input id="rzNP" placeholder="náklad – na co" style="flex:1;min-width:10em"><input id="rzNA" type="number" min="1" placeholder="Kč" style="width:6em"><button id="rzNGo">+ Přidat náklad</button></div><div class="row" style="gap:8px;flex-wrap:wrap;margin-top:8px"><input id="rzDK" placeholder="dárce (prázdné = anonymní)" style="flex:1;min-width:10em"><input id="rzDA" type="number" min="1" placeholder="Kč" style="width:6em"><button id="rzDGo" class="pri">+ Přidat příspěvek</button></div><div id="rzList" class="small" style="margin-top:8px"></div></div><div class="card" id="pcCard"><div class="row"><h2 class="sp">Sledovanost</h2><span id="pcState" class="mut small">načítám…</span></div><p class="mut small" style="margin:4px 0 8px">Skutečné údaje z vlastního anonymního počítadla (bez cookies a IP adres). „Sleduje“ = má spuštěné vysílání. Návštěva = načtení stránky.</p><div id="pcNow" style="font-size:1.4em;font-weight:700"></div><table class="small" style="width:100%;margin:8px 0;border-collapse:collapse" id="pcTab"></table><div id="pcHours" style="display:flex;gap:2px;align-items:flex-end;height:60px;margin:6px 0"></div><div class="mut small" id="pcExtra"></div></div><div class="card" id="adCard"><div class="row"><h2 class="sp">Reklama ve vysílání</h2><span id="adDot" class="pdot"></span><span id="adState" class="mut small">načítám…</span></div><p class="mut small" style="margin:4px 0 8px">Zájemce vyplní objednávku na <a href="../reklama/" target="_blank">stránce reklamy</a>. Vám přijde e-mail (na adresu z karty Autopilot) s tlačítkem „Schválit“. Schválená reklama jde do vysílání jako „REKLAMA“ jen v zadaných regionech a dnech. V testovacím provozu je zdarma, v ostrém jde do vysílání po zaplacení.</p><div class="row" style="gap:10px;flex-wrap:wrap"><label>režim <select id="adMode"><option value="test">testovací – zdarma</option><option value="live">ostrý – po zaplacení</option></select></label> <label>celé Česko <input id="adCr" type="number" min="0" style="width:5em"> Kč</label> <label>kraj <input id="adKr" type="number" min="0" style="width:5em"> Kč</label> <label>zahraničí <input id="adZa" type="number" min="0" style="width:5em"> Kč</label> <label>účet pro platbu <input id="adUc" placeholder="123456789/0800" style="width:11em"></label> <button id="adSave">Uložit</button></div><div class="mut small" style="margin-top:4px">Ceny jsou za den při 10 s a 2 vysíláních denně; delší spot a víc vysílání cenu úměrně zvyšují.</div><div id="adList" style="margin-top:10px"></div></div><div class="card" id="stCard"><div class="row"><h2 class="sp">Diváci podle regionů</h2><span id="stState" class="mut small">načítám…</span></div><div id="stBody" class="small"></div></div><div class="flex2"><div><div id="stage"></div><div class="row" style="margin-top:8px"><button class="pri" id="bOnAir">▶ <span data-i="start">Spustit vysílání</span></button> <button id="bStop">■ <span data-i="stop">Zastavit</span></button> <button id="bSkip">⏭ <span data-i="next">Další</span></button> <button id="bVoice">🔇 <span data-i="voice_off">Hlas: vypnutý</span></button> <label class="chk"><input type="checkbox" id="showLbl" checked="checked"> <span data-i="show_labels">Zobrazovat označení</span></label> <label class="chk"><input type="checkbox" id="lvTk" checked="checked"> Žlutá lišta</label><label class="chk"><input type="checkbox" id="lvBrk" checked="checked"> Červená lišta</label><label class="chk"><input type="checkbox" id="lvLive" checked="checked"> Diváci a rozpočet</label> <span class="sp"></span><span id="onAir" class="mut"></span></div><div class="row" style="margin-top:6px"><input id="brkTxt" placeholder="Mimořádná zpráva do červené lišty (jinak automaticky u čerstvé výstrahy)" style="flex:1;min-width:200px;background:var(--inp);color:var(--ink);border:1px solid var(--bd);border-radius:8px;padding:7px 10px;font:inherit"><button id="brkOn" class="sm">Zobrazit</button><button id="brkOff" class="sm">Skrýt</button></div><p class="mut" style="margin:4px 0 0">Počet diváků je v ukázce simulovaný (večerní špička); v portálu ho počítá server z aktivních přehrávačů. Příspěvky ve vysílání a v Rozpočtu přibývají simulovaně – v portálu z platební brány.</p><div class="note" id="vNote">Hlas: serverový hlas (Piper) s přesnými časy slov bude možný až s domácí výrobnou – webhosting WEDOS ho neumí. Tato stránka může použít jen hlas prohlížeče, pokud ho zařízení má; časování je odhad. Bez hlasu běží titulky a avatar podle hodin.<br><b>Označení:</b> když je vypnete, v obraze zůstane jen „Propagační sdělení“ a „Názor / komentář“ – charta (čl. 2) vyžaduje, aby propagace a názor byly vždy odlišené od zpráv.<br><b>Jazyk:</b> rozhraní vysílání je přeložené do 24 jazyků EU a ukrajinštiny. Obsah zpráv přeloží vestavěný překladač prohlížeče, pokud ho prohlížeč má (např. nový Chrome na počítači). Jinak zůstanou v původním znění s označením. Serverový překlad bude možný až s domácí výrobnou nebo přes DeepL.</div></div><div><div class="card"><div class="row"><h2 class="sp" data-i="rundown">Na programu</h2><span class="mut small">▶ přehrát odsud · ✓ schválit · ✕ vyřadit · ↑↓ pořadí</span></div><div id="trNote" class="mut"></div><div id="rundown" class="mut">Nejdřív sestavte program (krok 3).</div></div><details class="card"><summary><b>Znělky a odpočty</b> <span class="mut small">– pustit ručně</span></summary><p class="mut" style="margin:0 0 6px">Pustí se hned, potom vysílání pokračuje.</p><div class="bmpgrid" id="bmpBtns"></div><label class="chk" style="margin-top:8px"><input type="checkbox" id="autoBmp" checked="checked"> Automaticky vkládat znělky do programu</label><div class="row" style="margin-top:6px"><label class="chk"><input type="checkbox" id="bmpMusic" checked="checked"> 🎵 Hudba ve znělkách</label> <label class="chk">Hlasitost <input type="range" id="bmpVol" min="0" max="100" value="70" style="width:110px"></label></div><p class="mut" style="margin:4px 0 0">Krátké původní motivy, syntetizované přímo v prohlížeči – žádné cizí nahrávky. Na iPhonu hraje hudba i v tichém režimu, zkontrolujte ale hlasitost médií.</p></details></div></div></div><div class="tab" id="tSZ"><div class="card"><div class="row"><h2 class="sp">🎄 Sezóny a svátky</h2><span class="mut small" id="szInfo">načítám…</span></div><p class="mut small" style="margin:4px 0 8px">Autopilot v daném období lehce posune dopředu zprávy, které obsahují některé z klíčových slov (Vánoce, Silvestr, Velikonoce…). Nic nepřidává ani nezakazuje, jen změní pořadí kandidátů. Datum se píše MM-DD, u Velikonoc jako počet dní před a po neděli (−7 až 1). V slovech lze použít {rok}, {minuly}, {pristi}.</p><label class="row" style="gap:8px"><input type="checkbox" id="szOn"> <b>Sezónní výběr zapnutý</b></label><div class="row" style="gap:8px;flex-wrap:wrap;margin:8px 0"><button class="pri" id="szSave">💾 Uložit</button><button id="szAdd">＋ Přidat období</button><button id="szDef">↺ Výchozí nastavení</button></div><div id="szMsg" class="small"></div><div id="szList" style="display:grid;gap:8px;margin-top:8px"></div></div></div><div class="tab" id="tMD"><div class="card"><div class="row"><h2 class="sp">🎙 Moderátoři a dialogy</h2><span class="mut small" id="mdInfo">načítám…</span></div><p class="mut small" style="margin:4px 0 8px">Profily moderátorů a hostů, chování v relaci zpráv (pozdravy, přechody, varování) a pořady s více postavami: interview, kulatý stůl, pohovor. Všechny postavy jsou fiktivní a ve vysílání označené AI.</p><div class="row" style="gap:8px;flex-wrap:wrap"><button class="pri" id="mdSave">💾 Uložit</button><button id="mdReload">↺ Zahodit neuložené</button></div><div id="mdMsg" class="small" style="margin-top:6px"></div></div><div class="card"><h3>Chování v relaci zpráv</h3><div id="mdCh"></div></div><div class="card"><h3>Profily moderátorů</h3><div id="mdPf"></div></div><div class="card"><h3>Hosté (fiktivní)</h3><div id="mdHo"></div></div><div class="card"><div class="row"><h3 class="sp">Pořady s více postavami</h3><button id="mdAdd">＋ Nový pořad</button></div><div id="mdDl"></div></div></div><div class="tab" id="tPR"><div class="card"><div class="row"><h2 class="sp">📐 Pravidla zpráv</h2><span class="mut small" id="prInfo">načítám…</span></div><p class="mut small" style="margin:4px 0 8px">Tady je veškerá logika třídění: do které rubriky zpráva patří, které zprávy čekají na schválení, jak se čistí titulky, kdo čte jakou rubriku a jaké obrázky se u zpráv ukazují. Změna se projeví při dalším běhu autopilota a na webu do 5 minut. Každé uložení se zálohuje (poslední 20 verzí).</p><div class="row" style="gap:8px;flex-wrap:wrap"><button class="pri" id="prSave">💾 Uložit pravidla</button><button id="prReload">↺ Zahodit neuložené</button><button id="prDefault">Výchozí nastavení</button><button id="prHistBtn">🕘 Historie verzí</button></div><div id="prMsg" class="small" style="margin-top:6px"></div><div id="prHist" class="small" style="margin-top:6px"></div></div><div class="card"><h3>🔎 Vyzkoušet nadpis</h3><p class="mut small">Napište nebo vložte nadpis (a případně text) a uvidíte, kam by zpráva šla a proč. Test používá uložená pravidla.</p><input id="prTN" placeholder="Nadpis zprávy" style="width:100%;max-width:640px"> <textarea id="prTT" rows="2" placeholder="Text zprávy (nepovinné)" style="width:100%;max-width:640px;display:block;margin-top:6px"></textarea><div class="row" style="gap:8px;margin-top:6px"><label>Výchozí rubrika kanálu <select id="prTD"></select></label><label><input type="checkbox" id="prTV"> víkend</label><button id="prTest">Vyzkoušet</button></div><div id="prTR" class="small" style="margin-top:8px"></div></div><div class="card"><h3>Rubriky</h3><p class="mut small">Zpráva dostane body: za každé klíčové slovo v nadpisu a v textu (viz Body níže). Vyhrává rubrika s nejvíc body; při shodě rubrika kanálu. Slovo stačí zadat jako začátek („nemocnic“ najde „nemocnice, nemocnici…“). Slova do 3 písmen se hledají jen celá. Vestavěné rubriky lze vypnout, nelze je smazat.</p><div id="prRub"></div><div class="row" style="gap:8px;margin-top:8px"><input id="prNewN" placeholder="Název nové rubriky"><button id="prAdd">＋ Přidat rubriku</button></div></div><div class="card"><h3>Body</h3><div class="row" style="gap:14px;flex-wrap:wrap"><label>Slovo v nadpisu <input type="number" id="prBn" min="0" max="20" style="width:60px"></label> <label>Slovo v textu <input type="number" id="prBt" min="0" max="20" style="width:60px"></label> <label>Bonus rubriky kanálu <input type="number" id="prBv" min="0" max="20" style="width:60px"></label></div></div><div class="card"><h3>Slovníky autopilota</h3><label class="small"><b>Citlivá témata</b> – zpráva se nezveřejní sama, ale pošle se ke schválení e-mailem (jedno slovo nebo začátek slova na řádek nebo oddělené čárkou)</label><textarea id="prCit" rows="5" style="width:100%"></textarea> <label class="small"><b>Zkratky stran</b> – citlivé jen když jsou napsané přesně takto</label><textarea id="prStr" rows="1" style="width:100%"></textarea> <label class="small"><b>Pozitivní slova</b> – zpráva dostane účel „radost“</label><textarea id="prRad" rows="3" style="width:100%"></textarea> <label class="small"><b>Varovná slova</b> – zpráva dostane účel „varování“ (má přednost)</label><textarea id="prVar" rows="3" style="width:100%"></textarea> <label class="small">O víkendu čte kulturu a veselé zprávy <select id="prVik"></select></label></div><div class="card"><h3>Plán autopilota</h3><p class="mut small">Kolik zpráv z kterého kanálu autopilot bere (0 = kanál nepoužívat) a do které rubriky je řadí, když zpráva žádnou jinou nevyhraje.</p><div id="prPlan"></div></div><div class="card"><h3>Úprava titulků</h3><div class="row" style="gap:14px;flex-wrap:wrap"><label>Nejdelší titulek <input type="number" id="prTM" min="60" max="300" style="width:70px"> znaků</label> <label><input type="checkbox" id="prTV2"> opravit titulek psaný celý velkými písmeny</label> <label><input type="checkbox" id="prTZ"> odstranit název zdroje na konci titulku</label></div><label class="small"><b>Předpony k odstranění</b> (např. „VIDEO:“)</label><textarea id="prTP" rows="2" style="width:100%"></textarea> <label class="small"><b>Názvy zdrojů</b> k odstranění z konce titulku</label><textarea id="prTZD" rows="2" style="width:100%"></textarea></div><div class="card"><h3>Pozdrav na hlavní stránce</h3><p class="mut small">Od které hodiny platí které slovo. První řádek musí začínat od 0.</p><div id="prPoz"></div><button id="prPozAdd">＋ Přidat řádek</button></div><div class="card"><h3>Obrázky regionů</h3><p class="mut small">Pozadí hlavní stránky podle zvoleného regionu. Nahraná fotografie nahradí vestavěnou (na šířku, aspoň 800 × 400). Ohnisko určuje, která část fotky zůstane viditelná (vodorovně a svisle v procentech, 50 50 = střed).</p><div id="prReg" class="sgrid"></div></div></div><div class="tab" id="tR"><div class="card"><div class="row"><h2 class="sp">Kontextová reklama ve vysílání <span class="proto">PROTOTYP · FIKTIVNÍ ZADAVATELÉ</span></h2><button id="adExport" class="sm">Export nastavení (JSON)</button><button id="adImportBtn" class="sm">Import</button><button id="adReset" class="sm">Výchozí nastavení</button></div><p class="mut">Reklama se vkládá podle pravidel, ne pomocí AI: každé pravidlo říká, <b>v jakém kontextu</b> (blok, pozadí, kategorie, účel, klíčová slova), <b>kam</b> (před zprávu, za ni, za konec bloku, před závěr) a <b>které spoty</b> se střídají. Spot je vždy označen „REKLAMA“ a zadavatelem.</p><textarea id="adImport" style="display:none;min-height:120px" placeholder="Vložte JSON s nastavením a klikněte znovu na Import"></textarea></div><div class="card form"><h2>Obecná pravidla</h2><div class="row" style="gap:14px"><label class="chk"><input type="checkbox" id="asOn"> Reklama ve vysílání zapnutá</label> <label class="chk">Max. spotů za relaci <input type="number" id="asMax" min="0" max="20" style="width:60px"></label> <label class="chk">Max. podíl času (%) <input type="number" id="asShare" min="0" max="50" style="width:60px"></label> <label class="chk">Min. zpráv mezi spoty <input type="number" id="asGap" min="0" max="10" style="width:60px"></label></div><div class="row" style="gap:14px;margin-top:6px"><label class="chk"><input type="checkbox" id="asShift"> Nikdy hned po citlivé zprávě (posunout dál)</label> <label class="chk"><input type="checkbox" id="asCtrv"> Nikdy hned po sporné zprávě</label> <label class="chk"><input type="checkbox" id="asUntr"> Nikdy u nepřeložené zprávy</label></div><div class="row" style="margin-top:6px"><span class="mut">Bloky bez reklamy:</span><span id="asBan" class="row"></span></div><div class="row" style="margin-top:10px;gap:10px"><span class="mut">Neprodané místo (pravidlo bez aktivního spotu):</span> <select id="asFill" style="background:var(--inp);color:var(--ink);border:1px solid var(--bd);border-radius:6px;padding:4px;font:inherit"><option value="none">nechat prázdné (relace se zkrátí)</option><option value="promo">upoutávka stanice (výzva k příspěvku)</option><option value="vast">externí síť – VAST (jen web/online, simulace)</option></select></div><div id="asVastBox" style="margin-top:6px"><label>Adresa VAST dotazu (Google Ad Manager nebo jiná síť) – kontext se přidá jako <code>cust_params</code></label><input id="asVast"><div class="row" style="margin-top:4px"><span class="mut">Blokované kategorie v síti:</span><span id="asVBlock" class="row"></span></div><p class="mut" style="margin:4px 0 0">Externí síť jen jako doplněk: kontext posíláme bez osobních údajů (bez cookies), personalizovaná reklama by vyžadovala souhlas (CMP). Do lineárního TV/rádiového vysílání se externí spoty nevkládají.</p></div></div><div class="card"><div class="row"><h2 class="sp">Reklamní spoty</h2><button class="sm" id="adAdd">+ Přidat spot</button></div><div class="tw"><table id="tAds"><thead><tr><th>Aktivní</th><th>Spot / zadavatel</th><th>Titulek a text</th><th>Vzhled</th><th>Délka</th><th></th></tr></thead><tbody></tbody></table></div></div><div class="card"><div class="row"><h2 class="sp">Pravidla vkládání</h2><button class="sm" id="ruAdd">+ Přidat pravidlo</button></div><div class="tw"><table id="tRules"><thead><tr><th>Aktivní</th><th>Název</th><th>Kontext</th><th>Hodnota</th><th>Umístění</th><th>Spoty (střídají se)</th><th>Priorita</th><th>Max/relace</th><th></th></tr></thead><tbody></tbody></table></div></div><div class="flex2"><div class="card"><h2>Náhled spotu</h2><div id="adStage" style="width:100%;aspect-ratio:16/9;border-radius:10px;overflow:hidden;background:#000;color:#aaa;display:flex;align-items:center;justify-content:center">Klikněte na ▶ u spotu</div></div><div class="card"><div class="row"><h2 class="sp">Výsledek pro aktuální program</h2><button class="pri sm" id="adRebuild">Přestavět program</button></div><div id="adLog" class="mut">Sestavte program (krok 3).</div></div></div></div><div class="tab" id="tI"><div class="card"><h2>Inzertní portál <span class="proto">PROTOTYP · BEZ PLATEB · DATA JEN V TOMTO PROHLÍŽEČI</span></h2><p class="mut">Místní firma si sama objedná kontextový spot (např. „před předpovědí počasí“), redakce ho zkontroluje podle charty a po schválení se automaticky zařadí do pravidel vysílání. Ceny jsou ukázkové. V portálu na hostingu přibude ověření firmy, smlouva, platba (GoPay/Comgate) a faktura.</p></div><div class="flex2"><div><div class="card form" id="inzAccBox"></div><div class="card form" id="inzOrderBox"></div><div class="card"><h2>Moje objednávky a odvysílání</h2><div class="tw"><table id="tOrders"><thead><tr><th>Objednávka</th><th>Kontext</th><th>Období</th><th>Stav</th><th>Odvysíláno</th><th>Čerpáno</th></tr></thead><tbody></tbody></table></div></div></div><div><div class="card"><h2>Redakční schválení</h2><div id="inzQueue" class="mut"></div></div><div class="card"><h2>Náhled objednávky</h2><div id="inzStage" style="width:100%;aspect-ratio:16/9;border-radius:10px;overflow:hidden;background:#000;color:#aaa;display:flex;align-items:center;justify-content:center">Klikněte na ▶ Náhled</div></div><div class="card"><h2>Zakázané kategorie (charta)</h2><div class="mut" id="inzBan"></div></div></div></div></div><div class="tab" id="tM"><div class="card"><div class="row"><h2 class="sp">Virtuální moderátoři</h2><label class="chk">Relaci moderuje: <select id="persMode" style="background:var(--inp);color:var(--ink);border:1px solid var(--bd);border-radius:8px;padding:5px;font:inherit"></select></label></div><p class="mut">Všechny postavy jsou vymyšlené a kreslené počítačem – nejsou podobou žádné skutečné osoby. Ve vysílání mají vždy jmenovku s označením „virtuální moderátor/ka · AI“ (charta, čl. 3). Každá postava má svou specializaci, styl řeči (tempo a výšku hlasu) a profil. Šaty a saka se střídají podle dne a pořadí vstupu.</p></div><div class="flex2"><div id="persGrid" class="persgrid"></div><div><div class="card" style="position:sticky;top:8px"><h2>Ukázka moderátora</h2><div id="persStage" style="width:100%;aspect-ratio:16/9;background:#000;border-radius:10px;overflow:hidden"></div><p class="mut" style="margin:6px 0 0">Hlas zní, jen pokud je zapnutý „Hlas“ ve Vysílání a zařízení má hlas prohlížeče.</p></div></div></div></div><div class="tab" id="tP"><div class="card"><h2>Strukturované pořady <span class="proto">PROTOTYP</span></h2><p class="mut">Pořad je <b>předpřipravený scénář</b>: vygeneruje se z dat nebo zdrojů, redakce ho upraví a schválí, a teprve pak jde do vysílání – nic se negeneruje naživo. Každý pořad má svého virtuálního moderátora, vlastní znělku a uvedený zdroj dat.</p><div id="showCat" class="showcat"></div></div><div class="flex2"><div><div class="card form" id="showForm"><h2>Vyberte pořad nahoře</h2></div><div class="card" id="scriptBox" style="display:none"></div></div><div><div class="card" style="position:sticky;top:8px"><h2>Náhled pořadu</h2><div id="showStage" style="width:100%;aspect-ratio:16/9;background:#000;border-radius:10px;overflow:hidden"></div><div id="showNow" class="mut" style="margin-top:6px"></div><div class="row" style="margin-top:6px"><button class="sm" id="shStop">■ Zastavit náhled</button></div></div><div class="card"><h2>Knihovna scénářů</h2><div id="scriptLib" class="mut">Zatím nic.</div></div></div></div></div><div class="tab" id="tV"><div class="flex2"><div><div id="vStage" class="vstage"><video id="vVid" playsinline preload="auto"></video><svg id="vSvg" viewBox="0 0 1600 900" preserveAspectRatio="none"></svg><div id="vHtml"></div><div id="vHint" class="vhint"></div></div><div class="row" style="margin-top:8px"><button class="pri" id="vPlay">▶</button> <span id="vTime" class="mut" style="font-variant-numeric:tabular-nums">0:00 / 0:00</span> <input type="range" id="vSeek" min="0" max="1000" value="0" class="sp"> <button id="vMute">🔇</button><button id="vFs">⛶</button></div><div class="row" style="margin-top:6px"><button id="vSample">Ukázkové video</button> <label class="file">Nahrát vlastní video<input type="file" id="vFile" accept="video/*"></label> <label class="chk"><input type="checkbox" id="vShow" checked="checked"> Zobrazovat poznámky</label></div><p class="mut">Ukázkové video je kreslené (nemám tu přístup ke skutečným záběrům). Nahrajte vlastní záznam z telefonu – poznámky fungují nad jakýmkoli videem. Video zůstává jen v tomto prohlížeči.</p></div><div><div class="card"><h2>Poznámky podle kontextu zprávy</h2><div class="row"><select id="vStory" class="sp"></select><button class="pri" id="vAuto">Vygenerovat</button></div><p class="mut" style="margin:6px 0 0">Z textu zprávy vznikne: popisek (titulek, místo, datum), mapka s místem, fakta, označení podle charty, upozornění u sporných a citlivých témat a uvedení zdroje videa.</p></div><div class="card"><h2>Ruční poznámka</h2><div class="row"><select id="vType"><option value="callout">Popisek s ukazatelem</option><option value="arrow">Šipka (2 kliky)</option><option value="ring">Zvýraznění kruhem</option><option value="blur">Rozmazání – anonymizace (2 kliky)</option><option value="comment">Komentář redakce</option></select> <label class="chk">na <input type="number" id="vDur" value="4" min="1" max="60" style="width:56px"> s</label></div><input id="vText" placeholder="Text poznámky (např. Zde se tvoří kolona)" style="width:100%;margin-top:6px;background:var(--inp);color:var(--ink);border:1px solid var(--bd);border-radius:8px;padding:7px 9px;font:inherit"><div class="row" style="margin-top:6px"><button id="vPlace">➕ Umístit do videa</button><span class="mut" id="vPlaceMsg"></span></div></div><div class="card"><div class="row"><h2 class="sp">Poznámky na časové ose</h2><button class="sm" id="vClear">Smazat vše</button><button class="sm" id="vExport">JSON</button></div><div id="vList" class="mut">Zatím žádné.</div></div></div></div></div><p class="mut">Ukázková data jsou smyšlená a slouží jen k vyzkoušení třídění. U skutečných RSS se používá jen titulek a krátký úryvek, vždy se zdrojem.</p></div><script src="../api/moderatori.php"></script><script src="../assets/vyroci.js?v=0"></script><script src="../assets/svgplayer.js?v=af8d4971"></script><script>
(!(function () {
  "use strict";
  var e = {
    zpravy: {
      name: "zpravy",
      bg1: "rgb(11,22,48)",
      bg2: "rgb(20,38,77)",
      accent: "rgb(242,184,75)",
      alert: "rgb(229,56,59)",
      skin: "rgb(233,199,168)",
      hair: "rgb(58,42,34)",
      outfit: "rgb(42,63,120)",
      outline: null,
      eye: "normal",
      avatar: !0,
      ink: null,
      panel: null,
      head: 3.12,
      body: 2.66,
      label: "Zpravodajské studio",
      rate: 1,
    },
    svetly: {
      name: "svetly",
      bg1: "rgb(246,248,252)",
      bg2: "rgb(222,230,242)",
      accent: "rgb(0,102,204)",
      alert: "rgb(206,38,54)",
      skin: "rgb(236,200,172)",
      hair: "rgb(70,50,40)",
      outfit: "rgb(0,70,140)",
      outline: null,
      eye: "normal",
      avatar: !0,
      ink: "rgb(22,30,48)",
      panel: "rgba(255,255,255,0.55)",
      head: 3.12,
      body: 2.66,
      label: "Světlé studio",
      rate: 1,
    },
    anime: {
      name: "anime",
      bg1: "rgb(48,20,90)",
      bg2: "rgb(232,94,160)",
      accent: "rgb(255,236,120)",
      alert: "rgb(255,90,120)",
      skin: "rgb(255,224,205)",
      hair: "rgb(90,60,200)",
      outfit: "rgb(30,30,70)",
      outline: "rgb(40,20,60)",
      eye: "anime",
      avatar: !0,
      ink: null,
      panel: null,
      head: 3.12,
      body: 2.66,
      label: "Anime stylizace (původní postava)",
      rate: 1,
    },
    kreslena: {
      name: "kreslena",
      bg1: "rgb(24,120,120)",
      bg2: "rgb(250,200,80)",
      accent: "rgb(255,255,255)",
      alert: "rgb(230,70,50)",
      skin: "rgb(255,190,140)",
      hair: "rgb(200,80,40)",
      outfit: "rgb(60,140,220)",
      outline: "rgb(20,20,20)",
      eye: "cartoon",
      avatar: !0,
      ink: null,
      panel: null,
      head: 3.12,
      body: 2.66,
      label: "Kreslená stylizace (původní postava)",
      rate: 1,
    },
    senior: {
      name: "senior",
      bg1: "rgb(10,30,60)",
      bg2: "rgb(8,18,40)",
      accent: "rgb(255,214,0)",
      alert: "rgb(200,40,40)",
      skin: "rgb(236,204,176)",
      hair: "rgb(170,170,175)",
      outfit: "rgb(90,40,60)",
      outline: null,
      eye: "normal",
      avatar: !0,
      ink: null,
      panel: null,
      head: 3.91,
      body: 3.59,
      label: "Senior – velké písmo, pomalá řeč",
      rate: 1.25,
    },
    cekarna: {
      name: "cekarna",
      bg1: "rgb(0,92,110)",
      bg2: "rgb(0,60,80)",
      accent: "rgb(130,230,200)",
      alert: "rgb(0,140,110)",
      skin: "rgb(240,210,185)",
      hair: "rgb(80,55,40)",
      outfit: "rgb(255,255,255)",
      outline: null,
      eye: "normal",
      avatar: !0,
      ink: null,
      panel: null,
      head: 3.75,
      body: 3.44,
      label: "Čekárna – klidné barvy, čitelné z dálky",
      rate: 1.1,
    },
  };
  window.__STY = e;
  var t = function (e) {
      return document.getElementById(e);
    },
    n = [],
    a = [],
    r = [],
    o = {
      zdravi: "Zdraví",
      region: "Region",
      domaci: "Domácí",
      zahranici: "Zahraničí",
      ekonomika: "Ekonomika",
      pocasi: "Počasí",
      kultura: "Kultura",
      sport: "Sport",
      ostatni: "Ostatní",
    },
    i = [
      [
        "region",
        /liberec|jablonec|jablonc|turnov|frýdlant|frydlant|česká lípa|ceska lipa|semil|krkonoš|ještěd|jizersk|liberecký kraj|libereck/i,
      ],
      [
        "zdravi",
        /zdrav|nemoc|očkov|lékař|lekar|nemocnic|pacient|chřip|chrip|vir[uůy ]|epidemi|léčiv|lék[uůy ]|ambulan|záchrann/i,
      ],
      [
        "pocasi",
        /počasí|pocasi|teplot|sněž|sníh|snih|déšť|dešt|bouř|mráz|mraz|mrzn|náledí|vichřic|vítr|chmú|chmi|povodn|smog/i,
      ],
      ["sport", /fotbal|hokej|zápas|zapas|olympi|liga|turnaj|mistrovstv|tenis|atlet|reprezentac/i],
      ["kultura", /film|divadl|koncert|výstav[auěyo]|festival|knih|muze[uaío]|muzeum|galeri|hudb/i],
      [
        "ekonomika",
        /inflac|cen[ayuě ]|mzd|daň|dane|daní|korun|ekonom|firm|trh|energi|hypoté|rozpoč|nezaměstn|průmysl/i,
      ],
      [
        "zahranici",
        /usa|americk|rusk|ukrajin|čín|cin[ay]|evropsk|unie|nato|německ|izrael|írán|summit|polsk|slovensk|francouz|británi|osn/i,
      ],
      ["domaci", /vlád|vlad[ay]|sněmovn|senát|ministr|prezident|krajsk|obc[eí]|česk|praha|policie|soud/i],
    ],
    s =
      /mimořád|mimorad|varován|varovan|výstrah|vystrah|evakuac|uzavřen|uzavren|zákaz|zakaz|schválil|schvalil|rozhodl|krize|výpadek|vypadek|stávk|stavk/i,
    l =
      /zemřel|zemrel|úmrt|umrt|tragéd|traged|zahynul|obět|obet|vražd|vrazd|útok|utok|válk|valk|nehod|sebevra|zneužit|znasil|střelb|strelb/i,
    u = {
      domaci: 2,
      zahranici: 2,
      region: 2,
      zdravi: 2,
      ekonomika: 1,
      pocasi: 1,
      kultura: 1,
      sport: 1,
      ostatni: 1,
    },
    c = [
      "tab_charter",
      "tab_sources",
      "tab_sort",
      "tab_program",
      "tab_air",
      "start",
      "stop",
      "next",
      "show_labels",
      "language",
      "live",
      "rundown",
      "ai_avatar",
      "ai_voice",
      "source",
      "synthetic",
      "news",
      "hello",
      "bring",
      "outro",
      "end",
      "goodbye",
      "p_info",
      "p_varovani",
      "p_demokracie",
      "p_mladez",
      "p_senior",
      "p_radost",
      "p_propagace",
      "p_nazor",
      "t_neutral",
      "t_sporne",
      "untranslated",
      "voice_on",
      "voice_off",
    ],
    d = {
      cs: [
        "Čeština",
        "cs-CZ",
        [
          "Charta",
          "Zdroje",
          "Třídění",
          "Program",
          "Pult vysílání",
          "Spustit vysílání",
          "Zastavit",
          "Další",
          "Zobrazovat označení",
          "Jazyk",
          "ŽIVĚ",
          "Na programu",
          "AI AVATAR",
          "AI HLAS",
          "Zdroj",
          "syntetický hlas a ilustrovaný avatar",
          "Zprávy",
          "Dobrý den, vítejte u zpráv.",
          "Přinášíme:",
          "To byly zprávy. Děkujeme za pozornost a na shledanou.",
          "Konec relace",
          "Na shledanou",
          "Informační",
          "Varování a bezpečnost",
          "Ochrana demokratických institucí",
          "Poučení pro mládež",
          "Pro seniory – rady a potěšení",
          "Potěšení a kultura",
          "Propagační sdělení",
          "Názor / komentář",
          "Neutrální",
          "Kontroverzní – diskutabilní",
          "Původní znění (bez překladu)",
          "Hlas: zapnutý",
          "Hlas: vypnutý",
        ],
      ],
      bg: [
        "Български",
        "bg-BG",
        [
          "Харта",
          "Източници",
          "Сортиране",
          "Програма",
          "Излъчване",
          "Стартирай излъчването",
          "Спри",
          "Следващ",
          "Показвай етикети",
          "Език",
          "НА ЖИВО",
          "В програмата",
          "AI АВАТАР",
          "AI ГЛАС",
          "Източник",
          "синтетичен глас и илюстриран аватар",
          "Новини",
          "Добър ден и добре дошли в новините.",
          "Представяме ви:",
          "Това бяха новините. Благодарим ви за вниманието и довиждане.",
          "Край на излъчването",
          "Довиждане",
          "Информационно",
          "Предупреждение и безопасност",
          "Защита на демократичните институции",
          "Знания за младежта",
          "За възрастни хора – съвети и удоволствие",
          "Удоволствие и култура",
          "Рекламно съобщение",
          "Мнение / коментар",
          "Неутрално",
          "Спорно – дискусионно",
          "Оригинален текст (без превод)",
          "Глас: включен",
          "Глас: изключен",
        ],
      ],
      da: [
        "Dansk",
        "da-DK",
        [
          "Charter",
          "Kilder",
          "Sortering",
          "Program",
          "Udsendelse",
          "Start udsendelse",
          "Stop",
          "Næste",
          "Vis mærkning",
          "Sprog",
          "LIVE",
          "På programmet",
          "AI-AVATAR",
          "AI-STEMME",
          "Kilde",
          "syntetisk stemme og illustreret avatar",
          "Nyheder",
          "Goddag og velkommen til nyhederne.",
          "Vi bringer:",
          "Det var nyhederne. Tak fordi du så med, og farvel.",
          "Udsendelsen er slut",
          "Farvel",
          "Information",
          "Advarsel og sikkerhed",
          "Beskyttelse af demokratiske institutioner",
          "Læring for unge",
          "For seniorer – råd og glæde",
          "Glæde og kultur",
          "Reklamebudskab",
          "Holdning / kommentar",
          "Neutral",
          "Kontroversiel – omdiskuteret",
          "Originaltekst (ikke oversat)",
          "Stemme: til",
          "Stemme: fra",
        ],
      ],
      de: [
        "Deutsch",
        "de-DE",
        [
          "Charta",
          "Quellen",
          "Sortierung",
          "Programm",
          "Sendung",
          "Sendung starten",
          "Stopp",
          "Weiter",
          "Kennzeichnung anzeigen",
          "Sprache",
          "LIVE",
          "Im Programm",
          "KI-AVATAR",
          "KI-STIMME",
          "Quelle",
          "synthetische Stimme und illustrierter Avatar",
          "Nachrichten",
          "Guten Tag und willkommen zu den Nachrichten.",
          "Die Themen:",
          "Das waren die Nachrichten. Danke fürs Zuschauen und auf Wiedersehen.",
          "Ende der Sendung",
          "Auf Wiedersehen",
          "Information",
          "Warnung und Sicherheit",
          "Schutz demokratischer Institutionen",
          "Lernen für junge Menschen",
          "Für Senioren – Rat und Freude",
          "Freude und Kultur",
          "Werbliche Mitteilung",
          "Meinung / Kommentar",
          "Neutral",
          "Kontrovers – umstritten",
          "Originaltext (nicht übersetzt)",
          "Stimme: an",
          "Stimme: aus",
        ],
      ],
      el: [
        "Ελληνικά",
        "el-GR",
        [
          "Χάρτης",
          "Πηγές",
          "Ταξινόμηση",
          "Πρόγραμμα",
          "Μετάδοση",
          "Έναρξη μετάδοσης",
          "Διακοπή",
          "Επόμενο",
          "Εμφάνιση ετικετών",
          "Γλώσσα",
          "ΖΩΝΤΑΝΑ",
          "Στο πρόγραμμα",
          "AI AVATAR",
          "ΦΩΝΗ AI",
          "Πηγή",
          "συνθετική φωνή και εικονογραφημένο avatar",
          "Ειδήσεις",
          "Καλημέρα και καλώς ήρθατε στις ειδήσεις.",
          "Σήμερα:",
          "Αυτές ήταν οι ειδήσεις. Ευχαριστούμε για την προσοχή σας, γεια σας.",
          "Τέλος μετάδοσης",
          "Γεια σας",
          "Ενημερωτικό",
          "Προειδοποίηση και ασφάλεια",
          "Προστασία των δημοκρατικών θεσμών",
          "Γνώση για τους νέους",
          "Για ηλικιωμένους – συμβουλές και ψυχαγωγία",
          "Ψυχαγωγία και πολιτισμός",
          "Διαφημιστικό μήνυμα",
          "Γνώμη / σχόλιο",
          "Ουδέτερο",
          "Αμφιλεγόμενο",
          "Πρωτότυπο κείμενο (χωρίς μετάφραση)",
          "Φωνή: ενεργή",
          "Φωνή: ανενεργή",
        ],
      ],
      en: [
        "English",
        "en-GB",
        [
          "Charter",
          "Sources",
          "Sorting",
          "Programme",
          "Broadcast",
          "Start broadcast",
          "Stop",
          "Next",
          "Show labels",
          "Language",
          "LIVE",
          "Coming up",
          "AI AVATAR",
          "AI VOICE",
          "Source",
          "synthetic voice and illustrated avatar",
          "News",
          "Hello and welcome to the news.",
          "Today's headlines:",
          "That was the news. Thank you for watching and goodbye.",
          "End of broadcast",
          "Goodbye",
          "Information",
          "Warning and safety",
          "Protecting democratic institutions",
          "Learning for young people",
          "For seniors – advice and enjoyment",
          "Enjoyment and culture",
          "Promotional message",
          "Opinion / commentary",
          "Neutral",
          "Controversial – debatable",
          "Original text (not translated)",
          "Voice: on",
          "Voice: off",
        ],
      ],
      es: [
        "Español",
        "es-ES",
        [
          "Carta",
          "Fuentes",
          "Clasificación",
          "Programa",
          "Emisión",
          "Iniciar emisión",
          "Detener",
          "Siguiente",
          "Mostrar etiquetas",
          "Idioma",
          "EN DIRECTO",
          "A continuación",
          "AVATAR IA",
          "VOZ IA",
          "Fuente",
          "voz sintética y avatar ilustrado",
          "Noticias",
          "Buenos días y bienvenidos a las noticias.",
          "Les ofrecemos:",
          "Esto ha sido todo. Gracias por su atención y hasta pronto.",
          "Fin de la emisión",
          "Hasta pronto",
          "Informativo",
          "Alerta y seguridad",
          "Protección de las instituciones democráticas",
          "Aprendizaje para jóvenes",
          "Para mayores – consejos y entretenimiento",
          "Ocio y cultura",
          "Mensaje promocional",
          "Opinión / comentario",
          "Neutral",
          "Polémico – discutible",
          "Texto original (sin traducir)",
          "Voz: activada",
          "Voz: desactivada",
        ],
      ],
      et: [
        "Eesti",
        "et-EE",
        [
          "Harta",
          "Allikad",
          "Sorteerimine",
          "Kava",
          "Saade",
          "Alusta saadet",
          "Peata",
          "Järgmine",
          "Näita märgiseid",
          "Keel",
          "OTSE",
          "Kavas",
          "TI-AVATAR",
          "TI-HÄÄL",
          "Allikas",
          "sünteetiline hääl ja joonistatud avatar",
          "Uudised",
          "Tere päevast ja tere tulemast uudiste juurde.",
          "Täna:",
          "Need olid uudised. Täname vaatamast ja head aega.",
          "Saade on lõppenud",
          "Head aega",
          "Informatiivne",
          "Hoiatus ja ohutus",
          "Demokraatlike institutsioonide kaitse",
          "Õppimine noortele",
          "Eakatele – nõuanded ja rõõm",
          "Rõõm ja kultuur",
          "Reklaamsõnum",
          "Arvamus / kommentaar",
          "Neutraalne",
          "Vastuoluline – vaieldav",
          "Algtekst (tõlkimata)",
          "Hääl: sees",
          "Hääl: väljas",
        ],
      ],
      fi: [
        "Suomi",
        "fi-FI",
        [
          "Peruskirja",
          "Lähteet",
          "Lajittelu",
          "Ohjelma",
          "Lähetys",
          "Aloita lähetys",
          "Pysäytä",
          "Seuraava",
          "Näytä merkinnät",
          "Kieli",
          "SUORA",
          "Ohjelmassa",
          "TEKOÄLYAVATAR",
          "TEKOÄLYÄÄNI",
          "Lähde",
          "synteettinen ääni ja piirretty avatar",
          "Uutiset",
          "Hyvää päivää ja tervetuloa uutisten pariin.",
          "Tänään:",
          "Siinä olivat uutiset. Kiitos katselusta ja näkemiin.",
          "Lähetys päättyi",
          "Näkemiin",
          "Tiedottava",
          "Varoitus ja turvallisuus",
          "Demokraattisten instituutioiden suojelu",
          "Oppia nuorille",
          "Senioreille – neuvoja ja iloa",
          "Ilo ja kulttuuri",
          "Mainosviesti",
          "Mielipide / kommentti",
          "Neutraali",
          "Kiistanalainen",
          "Alkuperäinen teksti (kääntämätön)",
          "Ääni: päällä",
          "Ääni: pois",
        ],
      ],
      fr: [
        "Français",
        "fr-FR",
        [
          "Charte",
          "Sources",
          "Tri",
          "Programme",
          "Diffusion",
          "Lancer la diffusion",
          "Arrêter",
          "Suivant",
          "Afficher les étiquettes",
          "Langue",
          "EN DIRECT",
          "Au programme",
          "AVATAR IA",
          "VOIX IA",
          "Source",
          "voix de synthèse et avatar illustré",
          "Actualités",
          "Bonjour et bienvenue au journal.",
          "Au sommaire :",
          "C'était le journal. Merci de votre attention et au revoir.",
          "Fin de l'émission",
          "Au revoir",
          "Information",
          "Alerte et sécurité",
          "Protection des institutions démocratiques",
          "Apprendre pour les jeunes",
          "Pour les seniors – conseils et plaisir",
          "Plaisir et culture",
          "Message promotionnel",
          "Opinion / commentaire",
          "Neutre",
          "Controversé – discutable",
          "Texte original (non traduit)",
          "Voix : activée",
          "Voix : désactivée",
        ],
      ],
      ga: [
        "Gaeilge",
        "ga-IE",
        [
          "Cairt",
          "Foinsí",
          "Sórtáil",
          "Clár",
          "Craoladh",
          "Tosaigh an craoladh",
          "Stop",
          "Ar aghaidh",
          "Taispeáin lipéid",
          "Teanga",
          "BEO",
          "Ar an gclár",
          "AVATÁR IS",
          "GUTH IS",
          "Foinse",
          "guth sintéiseach agus avatár léaráidithe",
          "Nuacht",
          "Dia daoibh agus fáilte roimh an nuacht.",
          "Inniu:",
          "Sin an nuacht. Go raibh maith agaibh agus slán.",
          "Deireadh an chraolta",
          "Slán",
          "Faisnéiseach",
          "Rabhadh agus sábháilteacht",
          "Cosaint institiúidí daonlathacha",
          "Foghlaim don óige",
          "Do sheanóirí – comhairle agus pléisiúr",
          "Pléisiúr agus cultúr",
          "Teachtaireacht chur chun cinn",
          "Tuairim / tráchtaireacht",
          "Neodrach",
          "Conspóideach",
          "Buntéacs (gan aistriú)",
          "Guth: air",
          "Guth: as",
        ],
      ],
      hr: [
        "Hrvatski",
        "hr-HR",
        [
          "Povelja",
          "Izvori",
          "Razvrstavanje",
          "Program",
          "Emitiranje",
          "Pokreni emitiranje",
          "Zaustavi",
          "Sljedeće",
          "Prikaži oznake",
          "Jezik",
          "UŽIVO",
          "U programu",
          "AI AVATAR",
          "AI GLAS",
          "Izvor",
          "sintetički glas i ilustrirani avatar",
          "Vijesti",
          "Dobar dan i dobro došli u vijesti.",
          "Donosimo:",
          "To su bile vijesti. Hvala na pažnji i doviđenja.",
          "Kraj emisije",
          "Doviđenja",
          "Informativno",
          "Upozorenje i sigurnost",
          "Zaštita demokratskih institucija",
          "Pouka za mlade",
          "Za starije – savjeti i užitak",
          "Užitak i kultura",
          "Promidžbena poruka",
          "Mišljenje / komentar",
          "Neutralno",
          "Kontroverzno – sporno",
          "Izvorni tekst (bez prijevoda)",
          "Glas: uključen",
          "Glas: isključen",
        ],
      ],
      hu: [
        "Magyar",
        "hu-HU",
        [
          "Charta",
          "Források",
          "Rendezés",
          "Műsor",
          "Adás",
          "Adás indítása",
          "Leállítás",
          "Következő",
          "Címkék megjelenítése",
          "Nyelv",
          "ÉLŐ",
          "Műsoron",
          "MI-AVATÁR",
          "MI-HANG",
          "Forrás",
          "szintetikus hang és rajzolt avatár",
          "Hírek",
          "Jó napot, köszöntjük a híradóban.",
          "Mai témáink:",
          "Ennyi volt a híradó. Köszönjük a figyelmet, viszontlátásra.",
          "Az adás véget ért",
          "Viszontlátásra",
          "Tájékoztató",
          "Figyelmeztetés és biztonság",
          "A demokratikus intézmények védelme",
          "Tanulás fiataloknak",
          "Időseknek – tanácsok és öröm",
          "Öröm és kultúra",
          "Promóciós üzenet",
          "Vélemény / kommentár",
          "Semleges",
          "Vitatott – megosztó",
          "Eredeti szöveg (fordítás nélkül)",
          "Hang: be",
          "Hang: ki",
        ],
      ],
      it: [
        "Italiano",
        "it-IT",
        [
          "Carta",
          "Fonti",
          "Ordinamento",
          "Palinsesto",
          "Trasmissione",
          "Avvia trasmissione",
          "Ferma",
          "Avanti",
          "Mostra etichette",
          "Lingua",
          "IN DIRETTA",
          "In programma",
          "AVATAR IA",
          "VOCE IA",
          "Fonte",
          "voce sintetica e avatar illustrato",
          "Notizie",
          "Buongiorno e benvenuti al notiziario.",
          "In questa edizione:",
          "Era il notiziario. Grazie per l'attenzione e arrivederci.",
          "Fine della trasmissione",
          "Arrivederci",
          "Informativo",
          "Allerta e sicurezza",
          "Tutela delle istituzioni democratiche",
          "Formazione per i giovani",
          "Per gli anziani – consigli e svago",
          "Svago e cultura",
          "Messaggio promozionale",
          "Opinione / commento",
          "Neutrale",
          "Controverso – discutibile",
          "Testo originale (non tradotto)",
          "Voce: attiva",
          "Voce: disattivata",
        ],
      ],
      lt: [
        "Lietuvių",
        "lt-LT",
        [
          "Chartija",
          "Šaltiniai",
          "Rūšiavimas",
          "Programa",
          "Transliacija",
          "Pradėti transliaciją",
          "Sustabdyti",
          "Toliau",
          "Rodyti žymes",
          "Kalba",
          "TIESIOGIAI",
          "Programoje",
          "DI AVATARAS",
          "DI BALSAS",
          "Šaltinis",
          "sintetinis balsas ir pieštas avataras",
          "Žinios",
          "Laba diena, sveiki atvykę į žinias.",
          "Šiandien:",
          "Tai buvo žinios. Ačiū už dėmesį ir iki pasimatymo.",
          "Transliacijos pabaiga",
          "Iki pasimatymo",
          "Informacinis",
          "Įspėjimas ir saugumas",
          "Demokratinių institucijų apsauga",
          "Mokymasis jaunimui",
          "Senjorams – patarimai ir malonumas",
          "Malonumas ir kultūra",
          "Reklaminis pranešimas",
          "Nuomonė / komentaras",
          "Neutralus",
          "Prieštaringas – diskutuotinas",
          "Originalus tekstas (neišverstas)",
          "Balsas: įjungtas",
          "Balsas: išjungtas",
        ],
      ],
      lv: [
        "Latviešu",
        "lv-LV",
        [
          "Harta",
          "Avoti",
          "Kārtošana",
          "Programma",
          "Pārraide",
          "Sākt pārraidi",
          "Apturēt",
          "Nākamais",
          "Rādīt marķējumu",
          "Valoda",
          "TIEŠRAIDE",
          "Programmā",
          "MI AVATARS",
          "MI BALSS",
          "Avots",
          "sintētiska balss un zīmēts avatars",
          "Ziņas",
          "Labdien un laipni lūdzam ziņās.",
          "Šodien:",
          "Tās bija ziņas. Paldies par uzmanību un uz redzēšanos.",
          "Pārraides beigas",
          "Uz redzēšanos",
          "Informatīvs",
          "Brīdinājums un drošība",
          "Demokrātisko institūciju aizsardzība",
          "Mācības jauniešiem",
          "Senioriem – padomi un prieks",
          "Prieks un kultūra",
          "Reklāmas paziņojums",
          "Viedoklis / komentārs",
          "Neitrāls",
          "Pretrunīgs – apstrīdams",
          "Oriģinālteksts (netulkots)",
          "Balss: ieslēgta",
          "Balss: izslēgta",
        ],
      ],
      mt: [
        "Malti",
        "mt-MT",
        [
          "Karta",
          "Sorsi",
          "Għażla",
          "Programm",
          "Xandira",
          "Ibda x-xandira",
          "Waqqaf",
          "Li jmiss",
          "Uri t-tikketti",
          "Lingwa",
          "DIRETT",
          "Fil-programm",
          "AVATAR AI",
          "VUĊI AI",
          "Sors",
          "vuċi sintetika u avatar illustrat",
          "Aħbarijiet",
          "Bonġu u merħba għall-aħbarijiet.",
          "Illum:",
          "Dawn kienu l-aħbarijiet. Grazzi tal-attenzjoni u saħħa.",
          "Tmiem ix-xandira",
          "Saħħa",
          "Informattiv",
          "Twissija u sigurtà",
          "Ħarsien tal-istituzzjonijiet demokratiċi",
          "Tagħlim għaż-żgħażagħ",
          "Għall-anzjani – pariri u divertiment",
          "Divertiment u kultura",
          "Messaġġ promozzjonali",
          "Opinjoni / kumment",
          "Newtrali",
          "Kontroversjali",
          "Test oriġinali (mhux tradott)",
          "Vuċi: mixgħula",
          "Vuċi: mitfija",
        ],
      ],
      nl: [
        "Nederlands",
        "nl-NL",
        [
          "Handvest",
          "Bronnen",
          "Sorteren",
          "Programma",
          "Uitzending",
          "Uitzending starten",
          "Stoppen",
          "Volgende",
          "Labels tonen",
          "Taal",
          "LIVE",
          "Straks",
          "AI-AVATAR",
          "AI-STEM",
          "Bron",
          "synthetische stem en geïllustreerde avatar",
          "Nieuws",
          "Goedendag en welkom bij het nieuws.",
          "Vandaag in het nieuws:",
          "Dat was het nieuws. Bedankt voor het kijken en tot ziens.",
          "Einde van de uitzending",
          "Tot ziens",
          "Informatief",
          "Waarschuwing en veiligheid",
          "Bescherming van democratische instellingen",
          "Leren voor jongeren",
          "Voor senioren – advies en plezier",
          "Plezier en cultuur",
          "Promotionele boodschap",
          "Mening / commentaar",
          "Neutraal",
          "Controversieel – omstreden",
          "Originele tekst (niet vertaald)",
          "Stem: aan",
          "Stem: uit",
        ],
      ],
      pl: [
        "Polski",
        "pl-PL",
        [
          "Karta",
          "Źródła",
          "Sortowanie",
          "Program",
          "Emisja",
          "Rozpocznij emisję",
          "Zatrzymaj",
          "Dalej",
          "Pokazuj oznaczenia",
          "Język",
          "NA ŻYWO",
          "W programie",
          "AWATAR AI",
          "GŁOS AI",
          "Źródło",
          "syntetyczny głos i ilustrowany awatar",
          "Wiadomości",
          "Dzień dobry, witamy w wiadomościach.",
          "W programie:",
          "To były wiadomości. Dziękujemy za uwagę i do widzenia.",
          "Koniec audycji",
          "Do widzenia",
          "Informacyjne",
          "Ostrzeżenie i bezpieczeństwo",
          "Ochrona instytucji demokratycznych",
          "Nauka dla młodzieży",
          "Dla seniorów – porady i przyjemność",
          "Przyjemność i kultura",
          "Komunikat promocyjny",
          "Opinia / komentarz",
          "Neutralne",
          "Kontrowersyjne – dyskusyjne",
          "Tekst oryginalny (bez tłumaczenia)",
          "Głos: włączony",
          "Głos: wyłączony",
        ],
      ],
      pt: [
        "Português",
        "pt-PT",
        [
          "Carta",
          "Fontes",
          "Triagem",
          "Programa",
          "Emissão",
          "Iniciar emissão",
          "Parar",
          "Seguinte",
          "Mostrar etiquetas",
          "Idioma",
          "EM DIRETO",
          "A seguir",
          "AVATAR IA",
          "VOZ IA",
          "Fonte",
          "voz sintética e avatar ilustrado",
          "Notícias",
          "Bom dia e bem-vindos ao noticiário.",
          "Nesta edição:",
          "Foi o noticiário. Obrigado pela atenção e até breve.",
          "Fim da emissão",
          "Até breve",
          "Informativo",
          "Alerta e segurança",
          "Proteção das instituições democráticas",
          "Aprendizagem para jovens",
          "Para seniores – conselhos e lazer",
          "Lazer e cultura",
          "Mensagem promocional",
          "Opinião / comentário",
          "Neutro",
          "Controverso – discutível",
          "Texto original (sem tradução)",
          "Voz: ligada",
          "Voz: desligada",
        ],
      ],
      ro: [
        "Română",
        "ro-RO",
        [
          "Carta",
          "Surse",
          "Sortare",
          "Program",
          "Emisie",
          "Pornește emisia",
          "Oprește",
          "Următorul",
          "Afișează etichetele",
          "Limba",
          "ÎN DIRECT",
          "În program",
          "AVATAR IA",
          "VOCE IA",
          "Sursa",
          "voce sintetică și avatar ilustrat",
          "Știri",
          "Bună ziua și bine ați venit la știri.",
          "Vă prezentăm:",
          "Acestea au fost știrile. Vă mulțumim și la revedere.",
          "Sfârșitul emisiunii",
          "La revedere",
          "Informativ",
          "Avertizare și siguranță",
          "Protejarea instituțiilor democratice",
          "Învățare pentru tineri",
          "Pentru vârstnici – sfaturi și bucurie",
          "Bucurie și cultură",
          "Mesaj promoțional",
          "Opinie / comentariu",
          "Neutru",
          "Controversat – discutabil",
          "Text original (netradus)",
          "Voce: pornită",
          "Voce: oprită",
        ],
      ],
      sk: [
        "Slovenčina",
        "sk-SK",
        [
          "Charta",
          "Zdroje",
          "Triedenie",
          "Program",
          "Vysielanie",
          "Spustiť vysielanie",
          "Zastaviť",
          "Ďalej",
          "Zobrazovať označenie",
          "Jazyk",
          "NAŽIVO",
          "V programe",
          "AI AVATAR",
          "AI HLAS",
          "Zdroj",
          "syntetický hlas a ilustrovaný avatar",
          "Správy",
          "Dobrý deň, vitajte pri správach.",
          "Prinášame:",
          "To boli správy. Ďakujeme za pozornosť a dovidenia.",
          "Koniec relácie",
          "Dovidenia",
          "Informačné",
          "Varovanie a bezpečnosť",
          "Ochrana demokratických inštitúcií",
          "Poučenie pre mládež",
          "Pre seniorov – rady a potešenie",
          "Potešenie a kultúra",
          "Propagačné oznámenie",
          "Názor / komentár",
          "Neutrálne",
          "Kontroverzné – diskutabilné",
          "Pôvodné znenie (bez prekladu)",
          "Hlas: zapnutý",
          "Hlas: vypnutý",
        ],
      ],
      sl: [
        "Slovenščina",
        "sl-SI",
        [
          "Listina",
          "Viri",
          "Razvrščanje",
          "Program",
          "Oddajanje",
          "Začni oddajanje",
          "Ustavi",
          "Naprej",
          "Prikaži oznake",
          "Jezik",
          "V ŽIVO",
          "Na sporedu",
          "AI AVATAR",
          "AI GLAS",
          "Vir",
          "sintetični glas in ilustriran avatar",
          "Novice",
          "Dober dan in dobrodošli pri novicah.",
          "Prinašamo:",
          "To so bile novice. Hvala za pozornost in nasvidenje.",
          "Konec oddaje",
          "Nasvidenje",
          "Informativno",
          "Opozorilo in varnost",
          "Zaščita demokratičnih institucij",
          "Poučno za mlade",
          "Za starejše – nasveti in veselje",
          "Veselje in kultura",
          "Promocijsko sporočilo",
          "Mnenje / komentar",
          "Nevtralno",
          "Sporno – vprašljivo",
          "Izvirno besedilo (brez prevoda)",
          "Glas: vklopljen",
          "Glas: izklopljen",
        ],
      ],
      sv: [
        "Svenska",
        "sv-SE",
        [
          "Stadga",
          "Källor",
          "Sortering",
          "Program",
          "Sändning",
          "Starta sändning",
          "Stoppa",
          "Nästa",
          "Visa märkning",
          "Språk",
          "DIREKT",
          "På programmet",
          "AI-AVATAR",
          "AI-RÖST",
          "Källa",
          "syntetisk röst och illustrerad avatar",
          "Nyheter",
          "Hej och välkommen till nyheterna.",
          "I dag:",
          "Det var nyheterna. Tack för att du tittade och hej då.",
          "Sändningen är slut",
          "Hej då",
          "Information",
          "Varning och säkerhet",
          "Skydd av demokratiska institutioner",
          "Lärande för unga",
          "För seniorer – råd och glädje",
          "Glädje och kultur",
          "Reklambudskap",
          "Åsikt / kommentar",
          "Neutral",
          "Kontroversiell – omdiskuterad",
          "Originaltext (ej översatt)",
          "Röst: på",
          "Röst: av",
        ],
      ],
      uk: [
        "Українська (mimo EU)",
        "uk-UA",
        [
          "Хартія",
          "Джерела",
          "Сортування",
          "Програма",
          "Ефір",
          "Почати ефір",
          "Зупинити",
          "Далі",
          "Показувати позначки",
          "Мова",
          "НАЖИВО",
          "У програмі",
          "ШІ-АВАТАР",
          "ШІ-ГОЛОС",
          "Джерело",
          "синтетичний голос і намальований аватар",
          "Новини",
          "Добрий день, вітаємо вас у новинах.",
          "Сьогодні:",
          "Це були новини. Дякуємо за увагу і до побачення.",
          "Кінець ефіру",
          "До побачення",
          "Інформаційне",
          "Попередження і безпека",
          "Захист демократичних інституцій",
          "Навчання для молоді",
          "Для літніх людей – поради та розрада",
          "Розвага і культура",
          "Рекламне повідомлення",
          "Думка / коментар",
          "Нейтральне",
          "Контроверсійне – дискусійне",
          "Оригінальний текст (без перекладу)",
          "Голос: увімкнено",
          "Голос: вимкнено",
        ],
      ],
    };
  !(function () {
    for (var e in d)
      if (d[e][2].length !== c.length) throw new Error("i18n: " + e + " má " + d[e][2].length + " položek");
  })();
  var p = "cs";
  function v(e) {
    var t = d[p] || d.cs,
      n = c.indexOf(e);
    return n < 0 ? e : t[2][n];
  }
  function k() {
    (document.querySelectorAll("[data-i]").forEach(function (e) {
      e.textContent = v(e.getAttribute("data-i"));
    }),
      (document.documentElement.lang = p),
      (t("bVoice").innerHTML =
        (ne ? "🔊 " : "🔇 ") + "<span>" + E(v(ne ? "voice_on" : "voice_off")) + "</span>"));
  }
  var m = {
      info: { t: "Informační", c: "#3b6fd8", d: "Zpráva o události nebo stavu věcí, bez hodnocení." },
      varovani: {
        t: "Varování a bezpečnost",
        c: "#e5484d",
        d: "Výstrahy, rizika, ochrana zdraví a majetku, podvody.",
      },
      demokracie: {
        t: "Ochrana demokratických institucí",
        c: "#8b5cf6",
        d: "Volby, ústava, soudy, svoboda médií a projevu, právní stát, kontrola moci – bez stranické podpory.",
      },
      mladez: {
        t: "Poučení pro mládež",
        c: "#14b8a6",
        d: "Vzdělávání, kritické myšlení, mediální gramotnost, škola a budoucnost.",
      },
      senior: {
        t: "Pro seniory – rady a potěšení",
        c: "#f59e0b",
        d: "Užitečné rady, zdraví, ochrana před podvody, kultura a dobré zprávy pro starší lidi.",
        dark: 1,
      },
      radost: { t: "Potěšení a kultura", c: "#ec4899", d: "Pozitivní zprávy, kultura, sport, zajímavosti." },
      propagace: {
        t: "Propagační sdělení",
        c: "#64748b",
        d: "Oznámení instituce, firmy nebo organizace (PR, tisková zpráva, akce). Vždy s uvedením zadavatele.",
      },
      nazor: { t: "Názor / komentář", c: "#a16207", d: "Hodnocení autora. Nikdy se nevydává za zprávu." },
    },
    h = {
      neutral: { t: "Neutrální", c: "#2fb67c", d: "Fakta bez výrazného společenského sporu.", dark: 1 },
      sporne: {
        t: "Kontroverzní – diskutabilní",
        c: "#f97316",
        d: "Téma, na které existují rozdílné názory. Uvádíme více stran; vysílá se po schválení.",
        dark: 1,
      },
    },
    f = [
      [
        "propagace",
        /zve na|zveme|sleva|nabízí|nabizi|kampa[nň]|soutěž|soutez|tiskov|představuje nov|predstavuje nov|registrace|přihlásit|prihlasit/i,
      ],
      [
        "demokracie",
        /volb|voleb|ústav|ustav|nezávislost soud|demokrac|referend|svobod[auy] (tisku|projevu|médií|medii)|cenzur|ombudsm|právní stát|pravni stat|korupc|nezávisl[ýáé] (média|soud|instituc)/i,
      ],
      ["varovani", /výstrah|vystrah|varov|smog|podvod|evakuac|uzavřen|uzavren|nebezpe|ohrožen|ohrozen/i],
      [
        "mladez",
        /škol|skol|student|mládež|mladez|dět[ií]|deti|maturit|gymnázi|gymnazi|univerzit|kyberšikan|sociální sít|socialni sit|absolvent/i,
      ],
      ["senior", /senior|důchod|duchod|penz|starší lid|starsi lid|65 let|vnouč|vnouc/i],
      [
        "radost",
        /výstav[auěyo]|festival|koncert|vyhrál|vyhral|rekord|oslav|jubile|divadl|muze[uaío]|muzeum|galeri|zvítěz|zvitez/i,
      ],
      ["nazor", /komentář|komentar|názor|nazor|podle mě|podle me|úvaha|uvaha/i],
    ],
    y =
      /spor|nesouhlas|kritiz|protest|odmít|odmit|kontrovers|obvin|stávk|stavk|demonstr|referend|migrac|válk|valk|opozic|koalic|zdražen|zdrazen|reform|zákaz|zakaz/i,
    g = {},
    b = [
      ["EU", /evropsk[áéýou]+ uni|unie|brusel|eurokomis|europarlament/i],
      ["DE", /němec|německ|berlín/i],
      ["FR", /franci|francouz|paříž/i],
      ["IT", /itáli|italsk|řím/i],
      ["PL", /polsk|polsko|varšav/i],
      ["UA", /ukrajin|kyjev/i],
      ["AT", /rakous|vídeň|vídni/i],
      ["SK", /slovensk|slovák|bratislav/i],
      ["US", /usa|spojen[ýé]ch stát|americk|washington|bílý dům/i],
      ["GB", /británi|britsk|londýn|anglick/i],
      ["RU", /rusk|rusko|moskv|kreml/i],
      ["CN", /čín|číns|peking/i],
      ["HU", /maďar|budapešť/i],
      ["NL", /nizozem|holandsk|amsterdam/i],
      ["BE", /belgi/i],
      ["ES", /španěl|madrid/i],
      ["IL", /izrael/i],
      ["IR", /írán|teherán/i],
      ["JP", /japon|tokio/i],
      ["SE", /švéd|stockholm/i],
      ["FI", /finsk|helsink/i],
      ["DK", /dánsk|kodaň/i],
      ["NO", /norsk|oslo/i],
      ["IE", /irsk|dublin/i],
      ["RO", /rumun|bukurešť/i],
      ["BG", /bulhar|sofi[ie]/i],
      ["LT", /litev|vilni/i],
      ["EE", /eston|tallin/i],
    ],
    z = [
      ["silnice", /nehod|dálnic|silnic|kamion|doprav|kolon|řidič|srazil|uzavírk|nehoda/i],
      [
        "hory",
        /(?:^|[^a-záčďéěíňóřšťúůýž])hor(?:y|ách|ami|ám|ou|a)?(?![a-záčďéěíňóřšťúůýž])|krkono|jizersk|šumav|lavin|sjezdov|lyž|ještěd/i,
      ],
      ["soud", /soud|volb|voleb|ústav|referend|demokrac|ombudsm/i],
      ["vlajka", null],
      ["hrad", /vlád|premiér|prezident|ministr|sněmovn|senát|parlament/i],
      ["nemocnice", /nemocnic|lékař|zdrav|očkov|pacient|urgent|ambulan|chřip|smog|recept/i],
      ["ekonomika", /cen[ayuě ]|inflac|ekonom|mzd|daň|korun|burz|energi|rozpoč|potravin/i],
      ["kultura", /festival|divadl|koncert|výstav[auěyo]|muze[uaío]|muzeum|film|galeri/i],
      ["sport", /hokej|fotbal|zápas|liga|olymp|turnaj|mistrovst/i],
      ["skola", /škol|student|gymnázi|mládež|univerzit|maturit/i],
      ["park", /senior|důchod|park|knihovn|rybník/i],
      ["hory", /výstrah|vichřic|sněž|sníh|bouř|mráz|povodn/i],
    ],
    j = {};
  function w(e) {
    for (var t = 0; t < b.length; t++) if (b[t][1].test(e)) return b[t][0];
    return null;
  }
  function x(e) {
    return e.scene
      ? e.scene
      : "news" === e.kind && e.story
        ? j[e.story.id] ||
          (function (e) {
            for (var t = e.title + " " + e.summary, n = w(t), a = 0; a < z.length; a++) {
              var r = z[a];
              if ("vlajka" !== r[0]) {
                if (r[1].test(t))
                  return "hory" === r[0]
                    ? { id: "hory", storm: /výstrah|vítr|větr|bouř|vichřic/i.test(t) }
                    : { id: r[0] };
              } else if (n) return { id: "vlajka", country: n };
            }
            return { id: "ulice" };
          })(e.story)
        : { id: "ulice" };
  }
  function S(e) {
    var t = g[e.id] || {};
    return { p: t.p || e.autoP, t: t.t || e.autoT, manual: !(!t.p && !t.t) };
  }
  function C(e) {
    return (
      '<span class="lab" style="background:' +
      e.c +
      ";color:" +
      (e.dark ? "#1a1a1a" : "#fff") +
      '">' +
      E(e.t) +
      "</span>"
    );
  }
  function A(e, t) {
    var n = "p" === e ? m[t] : h[t];
    return { c: n.c, dark: n.dark, d: n.d, t: v(("p" === e ? "p_" : "t_") + t) };
  }
  b = b.map(function (e) {
    return [e[0], new RegExp("(?:^|[^a-záčďéěíňóřšťúůýž])(?:" + e[1].source + ")", "i")];
  });
  var M = !0;
  function T(e) {
    var t = S(e),
      n = [];
    return (
      (M || "propagace" === t.p || "nazor" === t.p) && n.push(A("p", t.p)),
      M && n.push(A("t", t.t)),
      n
    );
  }
  function P(e, t) {
    var n = S(t),
      a = "p" === e ? m : h,
      r = "p" === e ? n.p : n.t;
    return (
      '<select class="ls" data-lbl="' +
      e +
      '" data-id="' +
      E(t.id) +
      '">' +
      Object.keys(a)
        .map(function (t) {
          return (
            '<option value="' + t + '"' + (t === r ? " selected" : "") + ">" + E(A(e, t).t) + "</option>"
          );
        })
        .join("") +
      "</select>"
    );
  }
  var N = {};
  function E(e) {
    return String(null == e ? "" : e).replace(/[&<>"]/g, function (e) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[e];
    });
  }
  function L(e) {
    var t = document.createElement("div");
    return (
      (t.innerHTML = String(e || "").replace(/<[^>]+>/g, " ")),
      (t.textContent || "").replace(/\s+/g, " ").trim()
    );
  }
  function O(e) {
    return e.toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "");
  }
  function R(e) {
    return ("0" + e.getHours()).slice(-2) + ":" + ("0" + e.getMinutes()).slice(-2);
  }
  function D(e) {
    return ((e = Math.round(e)), Math.floor(e / 60) + ":" + ("0" + (e % 60)).slice(-2));
  }
  function _(e) {
    return (e.match(/[^.!?…]+[.!?…]+|[^.!?…]+$/g) || [])
      .map(function (e) {
        return e.trim();
      })
      .filter(Boolean);
  }
  function V(e, t) {
    var n = new DOMParser().parseFromString(e, "application/xml");
    if (n.querySelector("parsererror")) throw new Error("Soubor není platné RSS/XML.");
    var a =
        (n.querySelector("channel > title") || n.querySelector("feed > title") || {}).textContent ||
        t ||
        "Zdroj",
      r = n.querySelectorAll("item").length ? n.querySelectorAll("item") : n.querySelectorAll("entry"),
      o = [];
    r.forEach(function (e) {
      function t(t) {
        var n = e.querySelector(t);
        return n ? n.textContent : "";
      }
      var n =
          t("link") ||
          (
            e.querySelector("link") || {
              getAttribute: function () {
                return "";
              },
            }
          ).getAttribute("href") ||
          "",
        r = t("pubDate") || t("published") || t("updated") || t("date"),
        i = r ? new Date(r) : null,
        s = {
          title: L(t("title")),
          summary: L(t("description") || t("summary") || t("content")).slice(0, 700),
          link: n.trim(),
          date: i && !isNaN(i) ? i : null,
          src: a.trim(),
        },
        l = e.getElementsByTagName("ntv:source")[0];
      if (l) {
        s.sid = l.getAttribute("id");
        var u = e.getElementsByTagName("ntv:confirmed")[0];
        s.confirmed = u ? +u.textContent : 1;
      }
      var c = e.getElementsByTagName("ntv:also")[0];
      (c && (s.also = c.textContent.split(", ").filter(Boolean)), s.title && o.push(s));
    });
    var i = n.querySelector("channel > link") || n.querySelector("feed > link");
    return {
      name: a.trim(),
      items: o,
      link: i ? (i.textContent || i.getAttribute("href") || "").trim() : "",
    };
  }
  Object.keys(o).forEach(function (e) {
    N[e] = !0;
  });
  var I,
    H = {
      cs: "češtiny",
      sk: "slovenštiny",
      en: "angličtiny",
      de: "němčiny",
      pl: "polštiny",
      fr: "francouzštiny",
      es: "španělštiny",
      it: "italštiny",
      uk: "ukrajinštiny",
      ru: "ruštiny",
      nl: "nizozemštiny",
      hu: "maďarštiny",
      ja: "japonštiny",
      ko: "korejštiny",
      zh: "čínštiny",
      ar: "arabštiny",
      th: "thajštiny",
      vi: "vietnamštiny",
    },
    B = {
      cs: "a je se na v že to by jsou byl jak ale pro který které jeho při podle bude také než již",
      sk: "a je sa na v že to by sú bol ako ale pre ktorý ktoré jeho pri podľa bude tiež než už sme",
      en: "the and of to in is that for on with as was by are this from at be it has have will",
      de: "der die das und ist nicht mit den von zu im auf für sich dem des ein eine wird bei nach",
      pl: "i w na nie się że z do jest to jak ale przez który dla są od po także",
      fr: "le la les et des est une que dans pour pas sur par du au avec ce qui",
      es: "el la los las y de que en un una es por para con del se al como más",
      it: "il lo la gli le e di che in un una è per con del della non sono",
      nl: "de het een en van is dat op te in voor met niet zijn",
      hu: "a az és hogy nem egy is van meg már csak mint",
    };
  function K(e) {
    if (/[\u3040-\u30ff]/.test(e)) return "ja";
    if (/[\uac00-\ud7af]/.test(e)) return "ko";
    if (/[\u4e00-\u9fff]/.test(e)) return "zh";
    if (/[\u0600-\u06ff]/.test(e)) return "ar";
    if (/[\u0e00-\u0e7f]/.test(e)) return "th";
    if (/[ґєії]/i.test(e)) return "uk";
    if (/[а-яё]/i.test(e)) return /[ыэъё]/i.test(e) ? "ru" : "uk";
    var t = " " + e.toLowerCase().replace(/[^a-zá-žäöüßàâçèéêëîïôœùûÿñąćęłńóśźżőű ]/g, " ") + " ",
      n = "cs",
      a = -1;
    return (
      Object.keys(B).forEach(function (e) {
        var r = 0;
        (B[e].split(" ").forEach(function (e) {
          var n = t.split(" " + e + " ").length - 1;
          r += n;
        }),
          "cs" === e && /[ěůřč]/.test(t) && (r += 3),
          "sk" === e && /[ľĺŕôä]/.test(t) && (r += 3),
          "de" === e && /[äöüß]/.test(t) && (r += 2),
          "pl" === e && /[łąęśźżń]/.test(t) && (r += 3),
          r > a && ((a = r), (n = e)));
      }),
      n
    );
  }
  function U(e) {
    return lt(e.link) ||
      e.items.some(function (e) {
        return lt(e.link);
      })
      ? (q(e.name + ": zdroj patří k médiím zakázaným v EU (sankce) – nelze načíst."), Promise.resolve())
      : ((e.reg = (function (e) {
          if (e.reg) return e.reg;
          var t = st(e.link || "") || (e.items[0] ? st(e.items[0].link) : ""),
            n = Qe.sources.filter(function (e) {
              return "zakazano" !== e.status && t && st(e.url) === t;
            });
          n.length ||
            (n = Qe.sources.filter(function (t) {
              return t.name.toLowerCase() === e.name.toLowerCase();
            }));
          return n[0] || null;
        })(e)),
        e.items.some(function (e) {
          return "cs" !== K(e.title + " " + e.summary);
        }) &&
          t("srcList").insertAdjacentHTML(
            "afterbegin",
            '<div class="mut" data-trwait>Překládám zahraniční zdroj „' + E(e.name) + "“ do češtiny…</div>",
          ),
        (function (e) {
          var t = e.items.map(function (e) {
            var t = K(e.title + " " + e.summary);
            return (
              (e.lang = t),
              "cs" === t
                ? null
                : le(t, "cs")
                    .then(function (t) {
                      return Promise.all([t.translate(e.title), t.translate(e.summary)]);
                    })
                    .then(
                      function (n) {
                        ((e.orig = e.title),
                          (e.origSum = e.summary),
                          (e.title = n[0]),
                          (e.summary = n[1]),
                          (e.mt = t));
                      },
                      function () {
                        e.untr = t;
                      },
                    )
            );
          });
          return Promise.all(t).then(function () {
            return e;
          });
        })(e).then(function () {
          var a = t("srcList").querySelector("[data-trwait]");
          (a && a.remove(),
            (n = n.filter(function (t) {
              return t.name !== e.name;
            })).push(e),
            Z(),
            G(),
            Tt(),
            t("rgList") && vt());
        }));
  }
  function J(e) {
    return e.mt
      ? '<span class="tag acc" title="Originál: ' +
          E(e.orig || "") +
          '">strojový překlad z ' +
          E(H[e.mt] || e.mt) +
          "</span>"
      : '<span class="tag red" title="Originál bez překladu">nepřeloženo (' +
          E(e.untr) +
          ") – nutná ruční kontrola</span>";
  }
  function Z() {
    void 0 !== Mt && (Tt(), t("rgList") && void 0 !== ut && vt());
    var e = n.reduce(function (e, t) {
      return e + t.items.length;
    }, 0);
    ((t("nItems").textContent = e ? "(" + e + ")" : ""),
      (t("srcList").innerHTML = n.length
        ? n
            .map(function (e, t) {
              return (
                '<div class="row" style="padding:4px 0;border-bottom:1px solid var(--line)"><b class="sp">' +
                E(e.name) +
                "</b>" +
                (e.reg
                  ? '<span class="tag ok" title="Záznam v registru zdrojů">registr ' +
                    "★★★".slice(0, e.reg.trust) +
                    "</span>" +
                    (/státní/.test(e.reg.owner || "") ? '<span class="tag acc">státní médium</span>' : "")
                  : '<span class="tag">mimo registr</span>') +
                (function (e) {
                  var t = {},
                    n = 0,
                    a = 0;
                  e.items.forEach(function (e) {
                    ((t[e.lang || "cs"] = 1), e.mt && n++, e.untr && a++);
                  });
                  var r = Object.keys(t);
                  return 1 === r.length && "cs" === r[0]
                    ? ""
                    : '<span class="tag">' +
                        r.join(", ").toUpperCase() +
                        "</span>" +
                        (n ? '<span class="tag acc">přeloženo ' + n + "</span>" : "") +
                        (a ? '<span class="tag red">nepřeloženo ' + a + "</span>" : "");
                })(e) +
                "<span>" +
                e.items.length +
                ' zpráv</span> <button class="sm" data-del="' +
                t +
                '">Odebrat</button></div>'
              );
            })
            .join("")
        : "Zatím nic."));
  }
  function q(e) {
    t("srcList").insertAdjacentHTML(
      "afterbegin",
      '<div class="tag red" style="display:block;margin-bottom:6px">' + E(e) + "</div>",
    );
  }
  function F(e) {
    return +t(e).value;
  }
  function G() {
    ["Half", "Fresh", "Corr", "Imp", "Reg", "Max"].forEach(function (e) {
      t("v" + e).textContent = t("w" + e).value;
    });
    var e = Date.now(),
      r = [];
    n.forEach(function (e) {
      e.items.forEach(function (e) {
        r.push(e);
      });
    });
    var u = [];
    (r.forEach(function (e) {
      var t = O(e.title + " " + e.summary.split(".")[0])
          .replace(/[^a-z0-9 ]/g, " ")
          .split(/\s+/)
          .filter(function (e) {
            return e.length > 3;
          })
          .map(function (e) {
            return e.slice(0, 5);
          }),
        n = null,
        a = 0;
      (u.forEach(function (e) {
        var r =
          t.filter(function (t) {
            return e.st.indexOf(t) >= 0;
          }).length / Math.max(1, Math.min(t.length, e.st.length));
        r > a && ((a = r), (n = e));
      }),
        n && a >= 0.5 ? n.items.push(e) : u.push({ st: t, items: [e] }));
    }),
      (a = u
        .map(function (t) {
          var a = t.items.slice().sort(function (e, t) {
              return t.summary.length - e.summary.length;
            }),
            r = a[0],
            o = [];
          a.forEach(function (e) {
            o.indexOf(e.src) < 0 && o.push(e.src);
          });
          var u,
            c,
            d,
            p = a
              .map(function (e) {
                return e.date ? e.date.getTime() : null;
              })
              .filter(Boolean),
            v = p.length ? Math.max.apply(null, p) : e - 108e5,
            k = Math.max(0, (e - v) / 36e5),
            m = r.title + " " + r.summary,
            h =
              ((u = m),
              (c = "ostatni"),
              (d = 0),
              i.forEach(function (e) {
                var t = u.match(new RegExp(e[1].source, "gi")),
                  n = (t ? t.length : 0) * ("region" === e[0] ? 1.5 : 1);
                n > d && ((d = n), (c = e[0]));
              }),
              c),
            g = Math.pow(0.5, k / F("wHalf")),
            b = Math.min(1, (o.length - 1) / 2),
            z = s.test(m) ? 1 : 0.25,
            j = "region" === h ? 1 : 0,
            w = o
              .map(function (e) {
                var t = n.filter(function (t) {
                  return t.name === e;
                })[0];
                return t && t.reg;
              })
              .filter(Boolean),
            x = w.length
              ? Math.max.apply(
                  null,
                  w.map(function (e) {
                    return e.trust;
                  }),
                )
              : 2,
            S =
              ((F("wFresh") * g + F("wCorr") * b + F("wImp") * z + F("wReg") * j) /
                (F("wFresh") + F("wCorr") + F("wImp") + F("wReg") || 1)) *
              100;
          S = Math.max(0, Math.min(100, S + 8 * (x - 2)));
          var C = [];
          (g > 0.7 && C.push("čerstvé"),
            o.length > 1 && C.push(o.length + " zdroje"),
            1 === z && C.push("důležité"),
            j && C.push("region"));
          var A = (function (e, t) {
            for (var n = "info", a = 0; a < f.length; a++)
              if (f[a][1].test(e)) {
                n = f[a][0];
                break;
              }
            return (
              "info" === n && "kultura" === t && (n = "radost"),
              { p: n, t: y.test(e) ? "sporne" : "neutral" }
            );
          })(m, h);
          return {
            stateSrc:
              w.length &&
              w.every(function (e) {
                return pt(e);
              })
                ? pt(w[0])
                : null,
            trust: x,
            mt: r.mt || null,
            untr: r.untr || null,
            orig: r.orig || "",
            autoP: A.p,
            autoT: A.t,
            id: O(r.title).slice(0, 40) + "|" + o.length,
            title: r.title,
            summary: r.summary,
            link: r.link,
            sources: o,
            age: k,
            cat: h,
            score: Math.round(S),
            sensitive: l.test(m),
            reasons: C,
            expired: k > F("wMax"),
            off: !N[h],
          };
        })
        .sort(function (e, t) {
          return t.score - e.score;
        })),
      (t("nStories").textContent = a.length ? "(" + a.length + ")" : ""),
      (t("tStories").querySelector("tbody").innerHTML =
        a
          .map(function (e) {
            return (
              '<tr class="' +
              (e.expired || e.off ? "skip" : "") +
              '"><td><span class="score">' +
              e.score +
              '</span><div class="bar"><i style="width:' +
              e.score +
              '%"></i></div></td><td><b>' +
              E(e.title) +
              "</b>" +
              (e.stateSrc ? ' <span class="tag acc">' + E(e.stateSrc.text.toLowerCase()) + "</span>" : "") +
              (e.mt || e.untr ? " " + J(e) : "") +
              (e.sensitive ? ' <span class="tag red">citlivé</span>' : "") +
              (e.expired ? ' <span class="tag">staré</span>' : "") +
              '<div class="mut">' +
              E(e.summary.slice(0, 160)) +
              (e.summary.length > 160 ? "…" : "") +
              "</div><div>" +
              e.reasons
                .map(function (e) {
                  return '<span class="tag acc">' + e + "</span>";
                })
                .join("") +
              "</div></td><td>" +
              P("p", e) +
              "<br>" +
              P("t", e) +
              (S(e).manual ? '<div class="mut">upraveno redakcí</div>' : "") +
              '</td><td><span class="tag">' +
              o[e.cat] +
              "</span></td><td>" +
              e.sources
                .map(function (e) {
                  return '<span class="tag">' + E(e) + "</span>";
                })
                .join("") +
              "</td><td>" +
              (((t = e.age) < 1
                ? Math.round(60 * t) + " min"
                : t < 48
                  ? Math.round(t) + " h"
                  : Math.round(t / 24) + " d") +
                "</td></tr>")
            );
            var t;
          })
          .join("") || '<tr><td colspan="6" class="mut">Nejdřív načtěte zdroje.</td></tr>'));
  }
  function W(e) {
    return Math.max(4, e.length / 13.5 + 2);
  }
  function $(e, t, n, a, r) {
    var o = n + ". " + a,
      i = t && (t.sensitive || "sporne" === S(t).t || t.untr || t.stateSrc);
    return { kind: e, story: t, title: n, text: a, src: r || "", dur: W(o), ok: !i, block: null };
  }
  function Q() {
    var e = 60 * +t("pLen").value,
      n = +t("pPerSrc").value,
      i = {},
      s = {},
      l = 0,
      c = [],
      d = 0,
      p = t("pAud").value,
      v = wa(),
      k = In[v] || In.vsedni,
      m = Object.assign({}, u, k.quota),
      h = a.filter(function (e) {
        return (
          !e.expired &&
          !e.off &&
          (function (e) {
            return e.sources.some(function (e) {
              return !Mt[e];
            });
          })(e)
        );
      }),
      f = (t("pCats") ? t("pCats").value : "")
        .split(",")
        .map(function (e) {
          return e.trim();
        })
        .filter(Boolean);
    if (f.length) {
      var y = h.filter(function (e) {
        return f.indexOf(e.cat) >= 0;
      });
      y.length && (h = y);
    }
    function g(e) {
      var t = S(e).p;
      return e.score + (p && t === p ? 40 : 0) + (k.boost[t] || 0);
    }
    function b(e) {
      return (
        !i[e.id] &&
        ("sporne" !== S(e).t || d < k.sporneMax) &&
        e.sources.every(function (e) {
          return (s[e] || 0) < n;
        })
      );
    }
    h.sort(function (e, t) {
      return g(t) - g(e);
    });
    var z = h.filter(b).slice(0, 3);
    if (!z.length) return ((r = []), void Y());
    p &&
      (h
        .filter(function (e) {
          return S(e).p === p && b(e);
        })
        .slice(0, 4)
        .forEach(function (e) {
          z.indexOf(e) < 0 && z.push(e);
        }),
      (z = z.slice(0, 3)));
    var j = $(
      "intro",
      null,
      "Úvod",
      "Dobrý den, vítejte u zpráv. Přinášíme: " +
        z
          .map(function (e) {
            return e.title.replace(/[.!?]$/, "");
          })
          .join(". ") +
        ".",
      "",
    );
    ((j.block = "Úvod"), c.push(j), (l += j.dur));
    var w = $(
      "outro",
      null,
      "Závěr",
      "To byly zprávy. Všechny zdroje najdete na našem portálu. Děkujeme za pozornost a na shledanou.",
      "",
    );
    w.block = "Závěr";
    var x = w.dur;
    function C(t, n) {
      if (!b(t)) return !1;
      var a = $(
        "news",
        t,
        t.title,
        (function (e) {
          var t = _(e.summary)
              .filter(function (t) {
                return O(t).indexOf(O(e.title).slice(0, 30)) < 0 && !/(…|\.\.\.)\s*$/.test(t);
              })
              .slice(0, 3)
              .join(" "),
            n = t.split(/\s+/);
          return (n.length > 70 && (t = n.slice(0, 70).join(" ") + "…"), t);
        })(t),
        t.sources.join(", "),
      );
      return (
        (a.block = n),
        !(l + a.dur + x > e) &&
          (c.push(a),
          (l += a.dur),
          (function (e) {
            ((i[e.id] = 1),
              "sporne" === S(e).t && d++,
              e.sources.forEach(function (e) {
                s[e] = (s[e] || 0) + 1;
              }));
          })(t),
          !0)
      );
    }
    z.forEach(function (e) {
      C(e, "Hlavní zprávy");
    });
    var A =
      Math.round(6 * k.radost) -
      z.filter(function (e) {
        return "radost" === S(e).p;
      }).length;
    (A > 0 &&
      h.forEach(function (e) {
        A > 0 && "radost" === S(e).p && C(e, "Dobré zprávy") && A--;
      }),
      [
        "domaci",
        "zahranici",
        "region",
        "zdravi",
        "ekonomika",
        "kultura",
        "sport",
        "pocasi",
        "ostatni",
      ].forEach(function (e) {
        var t = 0;
        h.forEach(function (n) {
          n.cat === e && t < (m[e] || 0) && b(n) && C(n, o[e]) && t++;
        });
      }),
      c.push(w),
      t("pProfNote") &&
        (t("pProfNote").textContent =
          "Profil dne: " +
          k.n +
          " – sporných témat nejvýše " +
          k.sporneMax +
          ", cíl pozitivních zpráv " +
          Math.round(100 * k.radost) +
          " %" +
          (f.length ? " · kategorie: " + f.join(", ") : "") +
          "."),
      (r = (function (e) {
        tn = [];
        var t = Yt.settings;
        if (!t.on) return e;
        var n = e.slice(),
          a = {},
          r = 0,
          o = 0;
        function i() {
          return n.reduce(function (e, t) {
            return e + (t.ok ? t.dur : 0);
          }, 0);
        }
        function s() {
          var e = [];
          return (
            n.forEach(function (t, n) {
              "news" === t.kind && e.push(n);
            }),
            e
          );
        }
        function l(e) {
          var t = Cn(),
            n = e.ads.map(sn).filter(function (n) {
              return n && n.on && !(e.perDay && (xn[n.id + "|" + t] || 0) + (en[n.id] || 0) >= e.perDay);
            });
          return n.length
            ? (n.sort(function (e, t) {
                return (en[e.id] || 0) - (en[t.id] || 0);
              }),
              n[0])
            : null;
        }
        function u(e) {
          for (var a = 0, r = e - 1; r >= 0 && a <= t.gap; r--) {
            if ("ad" === n[r].kind) return !1;
            "news" === n[r].kind && a++;
          }
          for (a = 0, r = e; r < n.length && a <= t.gap; r++) {
            if ("ad" === n[r].kind) return !1;
            "news" === n[r].kind && a++;
          }
          return !0;
        }
        function c(e) {
          for (var t = e - 1; t >= 0; t--) {
            if ("news" === n[t].kind) return n[t];
            if ("ad" === n[t].kind) return null;
          }
          return null;
        }
        function d(e, s, l, d, p) {
          (s.promo && (p += " · neprodané místo → upoutávka stanice"),
            s.vast && (p += " · neprodané místo → externí síť, dotaz: " + s.url));
          var v = {
            kind: "ad",
            ad: s,
            title: (s.promo ? "Upoutávka: " : "Reklama: ") + s.name,
            text: s.head + " – " + s.text,
            src: s.sponsor,
            dur: +s.dur || 6,
            ok: !0,
            block: "Reklama",
            reason: p,
          };
          if (r >= t.max) return (tn.push(["skip", l, d, "překročen max. počet spotů za relaci"]), !1);
          if (((o + v.dur) / (i() + v.dur)) * 100 > t.share)
            return (tn.push(["skip", l, d, "překročen podíl reklamy na čase (" + t.share + " %)"]), !1);
          for (var k = 0; k++ < 20;) {
            var m = c(e);
            if (!m) break;
            if (!((t.shift && m.story.sensitive) || (t.ctrv && "sporne" === S(m.story).t))) break;
            for (var h = -1, f = e; f < n.length; f++)
              if ("news" === n[f].kind) {
                h = f;
                break;
              }
            if (h < 0) {
              (e = n.findIndex(function (e) {
                return "outro" === e.kind;
              })) < 0 && (e = n.length);
              break;
            }
            ((e = h + 1),
              p.indexOf("posunuto") < 0 &&
                (p += " · posunuto dál – nikdy hned po citlivé nebo sporné zprávě"));
          }
          return u(e)
            ? (n.splice(e, 0, v),
              (a[l.id] = (a[l.id] || 0) + 1),
              r++,
              (o += v.dur),
              (en[s.id] = (en[s.id] || 0) + 1),
              tn.push(["ok", l, d, "„" + s.name + "“ ← " + p]),
              !0)
            : (tn.push(["skip", l, d, "příliš blízko jiného spotu"]), !1);
        }
        var p = Cn(),
          v = Yt.rules
            .filter(function (e) {
              return e.on && !(e.from && p < e.from) && !(e.to && p > e.to);
            })
            .sort(function (e, t) {
              return t.prio - e.prio;
            });
        return (
          v.forEach(function (e) {
            if ("beforeOutro" !== e.pos)
              for (var r = s(), o = 0; o < r.length && !((a[e.id] || 0) >= e.max); o++) {
                var i = r[o],
                  u = n[i];
                if (
                  "news" === u.kind &&
                  !(t.ban.indexOf(u.block) >= 0) &&
                  (!t.untr || !u.story.untr) &&
                  ln(e, u)
                ) {
                  var c = l(e) || yn(e, u);
                  if (!c) break;
                  var p = i,
                    v =
                      "Pravidlo „" +
                      e.name +
                      "“: " +
                      an[e.ctx] +
                      (e.val ? " = " + e.val : "") +
                      " u zprávy „" +
                      u.title.slice(0, 50) +
                      "“";
                  if ("before" === e.pos)
                    i > 0 && "bumper" === n[i - 1].kind && n[i - 1].bblock === u.block && (p = i - 1);
                  else if ("after" === e.pos) p = i + 1;
                  else if ("afterBlock" === e.pos)
                    for (p = i + 1; p < n.length && "news" === n[p].kind && n[p].block === u.block;) p++;
                  d(p, c, e, u, v) && (r = s());
                }
              }
          }),
          v
            .filter(function (e) {
              return "beforeOutro" === e.pos;
            })
            .forEach(function (e) {
              if (!((a[e.id] || 0) >= e.max)) {
                var t = n.findIndex(function (e) {
                  return "outro" === e.kind;
                });
                if (!(t < 0)) {
                  var r = l(e) || yn(e, null);
                  r && d(t, r, e, null, "Pravidlo „" + e.name + "“: před závěrem relace");
                }
              }
            }),
          n
        );
      })(
        (function (e) {
          if (!t("autoBmp").checked) return e;
          var n = [De("zpravy")],
            a = null,
            r = !1;
          return (
            e.forEach(function (e) {
              ("news" === e.kind &&
                (e.block !== a && Oe[e.block] && n.push(De(Oe[e.block], e.block)),
                !r &&
                  e.story &&
                  "varovani" === S(e.story).p &&
                  "Hlavní zprávy" === e.block &&
                  (n.push(De("vystraha", e.block)), (r = !0)),
                (a = e.block)),
                n.push(e));
            }),
            n.push(De("timer")),
            n
          );
        })(c),
      )),
      Y(),
      vn());
  }
  function X() {
    var e = t("pStart").value.split(":"),
      n = new Date();
    n.setHours(+e[0] || 0, +e[1] || 0, 0, 0);
    var a = n.getTime();
    return r.map(function (e) {
      var t = new Date(a);
      return (e.ok && (a += 1e3 * e.dur), t);
    });
  }
  function Y() {
    !(function () {
      var e = r.filter(function (e) {
        return "intro" === e.kind;
      })[0];
      if (e) {
        var t = r
          .filter(function (e) {
            return "news" === e.kind && e.ok && !(e.story && e.story.sensitive);
          })
          .slice(0, 3);
        ((e.text =
          "Dobrý den, vítejte u zpráv." +
          (t.length
            ? " Přinášíme: " +
              t
                .map(function (e) {
                  return e.title.replace(/[.!?]$/, "");
                })
                .join(". ") +
              "."
            : "")),
          (e.dur = W(e.text)));
      }
    })();
    var e = X(),
      n = null,
      a = r.filter(function (e) {
        return e.ok;
      }).length,
      i = r.reduce(function (e, t) {
        return e + (t.ok ? t.dur : 0);
      }, 0);
    ((t("nProg").textContent = r.length ? "(" + a + ")" : ""),
      (t("progSum").textContent = r.length
        ? a +
          " položek · " +
          D(i) +
          " min" +
          (r.some(function (e) {
            return !e.ok;
          })
            ? " · čeká na kontrolu: " +
              r.filter(function (e) {
                return !e.ok;
              }).length
            : "")
        : ""));
    var s = "";
    (r.forEach(function (t, a) {
      var r, i;
      (t.block !== n &&
        ((s += '<tr class="blk"><td colspan="6">' + E(t.block) + "</td></tr>"), (n = t.block)),
        (s +=
          '<tr class="' +
          (t.ok ? "" : "skip") +
          (a === ee ? " now" : "") +
          '"><td>' +
          R(e[a]) +
          '</td><td><input type="checkbox" data-ok="' +
          a +
          '" ' +
          (t.ok ? "checked" : "") +
          "></td><td><b>" +
          ("ad" === t.kind ? "📢 " : "") +
          E(t.title) +
          "</b>" +
          ("ad" === t.kind
            ? ' <span class="tag acc">' +
              (t.ad.promo ? "UPOUTÁVKA" : t.ad.vast ? "REKLAMA · EXTERNÍ SÍŤ" : "REKLAMA") +
              " · " +
              E(t.ad.sponsor) +
              '</span><div class="mut" style="font-size:11px">' +
              E(t.reason || "") +
              "</div>"
            : "") +
          (t.story && (t.story.mt || t.story.untr) ? " " + J(t.story) : "") +
          (t.story ? "<div>" + ((r = t.story), C(A("p", (i = S(r)).p)) + C(A("t", i.t)) + "</div>") : "") +
          (t.story && t.story.sensitive ? ' <span class="tag red">citlivé – zkontrolujte</span>' : "") +
          (t.story && "sporne" === S(t.story).t
            ? ' <span class="tag red">diskutabilní – ověřte více stran</span>'
            : "") +
          (t.story
            ? ' <span class="tag">' +
              o[t.story.cat] +
              '</span> <span class="tag acc">' +
              t.story.score +
              "</span>"
            : "") +
          '<div class="mut">' +
          E(t.text.slice(0, 180)) +
          (t.text.length > 180 ? "…" : "") +
          "</div>" +
          ("news" === t.kind
            ? (function (e, t) {
                var n = x(t),
                  a =
                    '<div class="row" style="margin-top:4px;gap:4px"><span class="mut">Pozadí:</span><select class="ls" data-scene="' +
                    e +
                    '">';
                return (
                  Object.keys(SvgClip.SCENES).forEach(function (e) {
                    a +=
                      '<option value="' +
                      e +
                      '"' +
                      (e === n.id ? " selected" : "") +
                      ">" +
                      E(SvgClip.SCENES[e]) +
                      "</option>";
                  }),
                  (a += "</select>"),
                  "vlajka" === n.id &&
                    ((a += '<select class="ls" data-country="' + e + '">'),
                    SvgClip.FLAGS.slice()
                      .sort()
                      .forEach(function (e) {
                        a += "<option" + (e === n.country ? " selected" : "") + ">" + e + "</option>";
                      }),
                    (a += "</select>")),
                  a + "</div>"
                );
              })(a, t)
            : "") +
          '</td><td class="mut">' +
          E(t.src) +
          "</td><td>" +
          D(t.dur) +
          '</td><td style="white-space:nowrap">' +
          ("news" === t.kind
            ? '<button class="sm" data-up="' +
              a +
              '">↑</button><button class="sm" data-dn="' +
              a +
              '">↓</button><button class="sm" data-rm="' +
              a +
              '">✕</button>'
            : "bumper" === t.kind || "ad" === t.kind
              ? '<button class="sm" data-rm="' + a + '">✕</button>'
              : "") +
          "</td></tr>"));
    }),
      (t("tProg").querySelector("tbody").innerHTML =
        s || '<tr><td colspan="6" class="mut">Klikněte na „Sestavit program“.</td></tr>'),
      be());
  }
  (t("srcList").addEventListener("click", function (e) {
    var t = e.target.getAttribute("data-del");
    null != t && (n.splice(+t, 1), Z(), G());
  }),
    (t("fRss").onchange = function (e) {
      (Array.prototype.forEach.call(e.target.files, function (e) {
        var t = new FileReader();
        ((t.onload = function () {
          try {
            U(V(t.result, e.name));
          } catch (t) {
            q(e.name + ": " + t.message);
          }
        }),
          t.readAsText(e, "utf-8"));
      }),
        (e.target.value = ""));
    }),
    (t("bPaste").onclick = function () {
      try {
        (U(V(t("taRss").value, t("srcName").value || "Vložený zdroj")), (t("taRss").value = ""));
      } catch (e) {
        q(e.message);
      }
    }),
    (t("bClear").onclick = function () {
      ((n = []), Z(), G());
    }),
    ["wHalf", "wFresh", "wCorr", "wImp", "wReg", "wMax"].forEach(function (e) {
      t(e).oninput = G;
    }),
    t("tStories").addEventListener("change", function (e) {
      var t = e.target.getAttribute("data-lbl"),
        n = e.target.getAttribute("data-id");
      t && ((g[n] = g[n] || {}), (g[n][t] = e.target.value), G(), r.length && Y());
    }),
    (t("catChk").innerHTML = Object.keys(o)
      .map(function (e) {
        return '<label class="chk"><input type="checkbox" data-cat="' + e + '" checked>' + o[e] + "</label>";
      })
      .join("")),
    t("catChk").addEventListener("change", function (e) {
      var t = e.target.getAttribute("data-cat");
      t && ((N[t] = e.target.checked), G());
    }),
    t("tProg").addEventListener("click", function (e) {
      var t,
        n = e.target;
      if (null != (t = n.getAttribute("data-up"))) {
        if ((t = +t) > 1 && "news" === r[t - 1].kind) {
          var a = r[t];
          ((r[t] = r[t - 1]), (r[t - 1] = a), (a.block = r[t].block));
        }
      } else if (null != (t = n.getAttribute("data-dn"))) {
        if (r[(t = +t) + 1] && "news" === r[t + 1].kind) {
          var o = r[t];
          ((r[t] = r[t + 1]), (r[t + 1] = o), (o.block = r[t].block));
        }
      } else {
        if (null == (t = n.getAttribute("data-rm"))) return;
        r.splice(+t, 1);
      }
      Y();
    }),
    t("tProg").addEventListener("change", function (e) {
      var t = e.target,
        n = t.getAttribute("data-ok");
      if (null != n) return ((r[+n].ok = t.checked), void Y());
      var a = t.getAttribute("data-scene"),
        o = t.getAttribute("data-country");
      if (null != a) {
        var i = r[+a],
          s = t.value;
        ((j[i.story.id] =
          "vlajka" === s
            ? { id: "vlajka", country: w(i.title + " " + i.text) || "EU" }
            : "hory" === s
              ? { id: "hory", storm: !0 }
              : { id: s }),
          Y());
      }
      if (null != o) {
        var l = r[+o];
        ((j[l.story.id] = { id: "vlajka", country: t.value }), Y());
      }
    }),
    (t("bBuild").onclick = function () {
      Q();
    }),
    (t("bExport").onclick = function () {
      var e = X(),
        n = {
          vytvoreno: new Date().toISOString(),
          relace: r.map(function (t, n) {
            return {
              cas: R(e[n]),
              blok: t.block,
              typ: t.kind,
              schvaleno: t.ok,
              titulek: t.title,
              text: t.text,
              zdroj: t.src,
              ucel: t.story ? S(t.story).p : "",
              mira_sporu: t.story ? S(t.story).t : "",
              odkaz: t.story ? t.story.link : "",
              delka_s: Math.round(t.dur),
            };
          }),
        },
        a = JSON.stringify(n, null, 2);
      (navigator.clipboard ? navigator.clipboard.writeText(a) : Promise.reject()).then(
        function () {
          ((t("bExport").textContent = "✔ Zkopírováno"),
            setTimeout(function () {
              t("bExport").textContent = "Kopírovat program (JSON)";
            }, 2e3));
        },
        function () {
          t("taRss").value = a;
        },
      );
    }),
    Object.keys(e).forEach(function (n) {
      var a = document.createElement("option");
      ((a.value = n), (a.textContent = "Styl: " + e[n].label), t("pStyle").appendChild(a));
    }),
    (t("pStyle").value = "svetly"),
    (I = new Date()).setMinutes(I.getMinutes() + 1),
    (t("pStart").value = R(I)));
  var ee = -1,
    te = null,
    ne = !0,
    ae = null;
  function re(n) {
    var a = e[t("pStyle").value],
      o = 13.5 / a.rate,
      i = [],
      s = 0,
      l = [],
      u = se(n);
    (function (e, t) {
      if (e.split(/\s+/).filter(Boolean).length <= t) return [e];
      var n = [],
        a = [];
      return (
        _(e).forEach(function (e) {
          var r = e.split(/\s+/);
          (a.length && a.length + r.length > t && (n.push(a.join(" ")), (a = [])), (a = a.concat(r)));
        }),
        a.length && n.push(a.join(" ")),
        n
      );
    })(String(u.text || "").trim(), "senior" === a.name ? 28 : 40).forEach(function (e, t) {
      var a = 0 === t && "news" === n.kind ? u.title.replace(/[.!?:]$/, "").split(/\s+/) : [],
        r = a
          .map(function (e, t) {
            return [t === a.length - 1 ? e + "." : e, !1];
          })
          .concat(
            e
              .split(/\s+/)
              .filter(Boolean)
              .map(function (e) {
                return [e, !0];
              }),
          ),
        c = r.map(function (e) {
          return (function (e) {
            var t = NTV_USTA.vyslov(e).length + 1.5;
            return (/[.!?…]$/.test(e) ? (t += 5) : /[,;:–]$/.test(e) && (t += 2.5), t);
          })(e[0]);
        }),
        d = c.reduce(function (e, t) {
          return e + t;
        }, 0),
        p = Math.max(1.5, d / o),
        k = s + 0.05,
        m = s + p - 0.15,
        h = 0,
        f = [];
      (r.forEach(function (e, t) {
        var n = k + ((m - k) * h) / d;
        h += c[t];
        var a = k + ((m - k) * h) / d;
        e[1] && f.push([e[0], +n.toFixed(3)]);
        for (
          var r = Math.max(1, e[0].replace(/[^aeiouyáéěíóúůý]/gi, "").length), o = Math.floor(20 * n);
          o < Math.floor(20 * a);
          o++
        ) {
          var s = o / 20,
            l = a - (/[.!?,;:…–]$/.test(e[0]) ? 0.25 : 0);
          i[o] =
            s < l
              ? Math.round(3 + 6 * Math.abs(Math.sin((Math.PI * r * (s - n)) / Math.max(0.1, l - n))))
              : 0;
        }
      }),
        l.push({
          title:
            "news" === n.kind || "show" === n.kind || "ad" === n.kind
              ? u.title
              : "intro" === n.kind
                ? v("news")
                : v("goodbye"),
          text: e,
          start: +s.toFixed(3),
          end: +(s + p + 0.4).toFixed(3),
          words: f,
          speak: a.join(" "),
        }),
        (s += p + 0.4));
    });
    for (var c = "", d = 0; d < Math.ceil(20 * s); d++) c += String(Math.min(9, i[d] || 0));
    var k = [];
    ("show" === n.kind && n.showName && k.push({ text: n.showName.toUpperCase(), color: "#1f4fbf" }),
      "show" === n.kind &&
        /ukázková/.test(n.src || "") &&
        k.push({ text: "UKÁZKOVÁ DATA", color: "#b45309" }),
      n.story &&
        ((k = T(n.story).map(function (e) {
          return { text: e.t.toUpperCase(), color: e.c, dark: e.dark };
        })),
        n.story.stateSrc && k.push(n.story.stateSrc),
        n.story.mt && k.push({ text: "STROJOVÝ PŘEKLAD Z " + n.story.mt.toUpperCase(), color: "#334155" }),
        "cs" === p || u.translated || k.push({ text: v("untranslated").toUpperCase(), color: "#475569" })));
    for (
      var m = Math.floor(Date.now() / 864e5), h = r.indexOf(n), f = 0, y = n.title || "", g = 0;
      g < y.length;
      g++
    )
      f = (31 * f + y.charCodeAt(g)) >>> 0;
    var b = tt(n);
    return (
      (et[b.id] = (et[b.id] || 0) + ("show" === n.kind ? 0 : 1)),
      Ce("persona_stats", et),
      {
        board: n.board || null,
        persona: b,
        ticker: Ve.tk ? Je(n) : [],
        breaking: Ze(),
        live: qe(),
        station: ze,
        scene: x(n),
        dress: (f + 7919 * m + 104729 * h) >>> 0,
        labels: k,
        i18n: {
          voice: v("ai_voice"),
          source: v("source"),
          synthetic: v("synthetic"),
          host: "f" === b.g ? "virtuální moderátorka · AI" : "virtuální moderátor · AI",
        },
        title: u.title,
        brand: v("news"),
        badge: v("ai_avatar"),
        source: n.src || v("news"),
        is_ad: !1,
        duration: +s.toFixed(3),
        fps: 20,
        env: c,
        style: a,
        segments: l,
      }
    );
  }
  var oe = {},
    ie = {};
  function se(e) {
    if ("intro" === e.kind) {
      var t = r
        .filter(function (e) {
          return "news" === e.kind && e.ok && !(e.story && e.story.sensitive);
        })
        .slice(0, 3)
        .map(function (e) {
          return se(e).title.replace(/[.!?]$/, "");
        });
      return {
        title: v("news"),
        text: v("hello") + (t.length ? " " + v("bring") + " " + t.join(". ") + "." : ""),
        translated: !0,
      };
    }
    if ("outro" === e.kind) return { title: v("goodbye"), text: v("outro"), translated: !0 };
    if ("bumper" === e.kind) return { title: e.title, text: "", translated: !0 };
    if ("ad" === e.kind) return { title: e.title, text: e.text, translated: !0 };
    if ("show" === e.kind) return { title: e.title, text: e.text, translated: !0 };
    if ("cs" === p) return { title: e.title, text: e.text, translated: !0 };
    var n = oe[p + "|" + e.title];
    return n
      ? { title: n.title, text: n.text, translated: !0 }
      : { title: e.title, text: e.text, translated: !1 };
  }
  function le(e, t) {
    var n = e + ">" + t;
    if (ie[n]) return ie[n];
    if (!("Translator" in self)) return Promise.reject(new Error("none"));
    var a = Translator.availability({ sourceLanguage: e, targetLanguage: t }).then(function (n) {
        if ("unavailable" === n) throw new Error("unavailable");
        return Translator.create({ sourceLanguage: e, targetLanguage: t });
      }),
      r = new Promise(function (e, t) {
        setTimeout(function () {
          t(new Error("timeout"));
        }, 7e3);
      });
    return (
      (ie[n] = Promise.race([a, r]).catch(function (e) {
        throw (delete ie[n], e);
      })),
      ie[n]
    );
  }
  function ue() {
    if ("cs" === p) return ((t("trNote").textContent = ""), Promise.resolve());
    if (!("Translator" in self))
      return (
        (t("trNote").textContent = v("untranslated") + " – prohlížeč nemá vestavěný překladač."),
        Promise.resolve()
      );
    t("trNote").textContent = "Překládám…";
    var e = 0;
    return Promise.all(
      r
        .filter(function (e) {
          return "news" === e.kind;
        })
        .map(function (t) {
          var n = p + "|" + t.title;
          if (oe[n]) return null;
          var a = t.story && t.story.untr ? t.story.untr : "cs";
          return a === p
            ? ((oe[n] = { title: t.title, text: t.text }), null)
            : le(a, p)
                .then(function (e) {
                  return Promise.all([e.translate(t.title), e.translate(t.text)]);
                })
                .then(
                  function (e) {
                    oe[n] = { title: e[0], text: e[1] };
                  },
                  function () {
                    e++;
                  },
                );
        }),
    ).then(function () {
      t("trNote").textContent = e
        ? v("untranslated") +
          " – " +
          e +
          " zpráv se nepodařilo přeložit (prohlížeč nemá jazykový model nebo se stahuje)."
        : "Přeloženo vestavěným překladačem prohlížeče (strojový překlad).";
    });
  }
  var ce = null,
    de = {
      tereza: "airy",
      adela: "glassy",
      vera: "buttery",
      marek: "rounded",
      ondrej: "buttery",
      krystof: "rounded",
      simona: "glassy",
    };
  try {
    window.claude &&
      claude.use &&
      claude.use("tts").then(
        function (e) {
          ((ce = e), e && pe());
        },
        function () {},
      );
  } catch (e) {}
  function pe() {
    t("vNote") &&
      (t("vNote").textContent = ce
        ? "Hlas: moderátoři mluví hlasem Clauda (každý svým). Klip vždy počká, až moderátor domluví."
        : "speechSynthesis" in window
          ? "Hlas: používá se hlas zařízení. Serverový hlas (Piper) poběží až na domácí výrobně, webhosting WEDOS ho neumí."
          : "Toto zařízení nemá hlas – vysílání běží s titulky.");
  }
  function ve() {
    try {
      ce && ce.active() && ce.stop().catch(function () {});
    } catch (e) {}
    try {
      speechSynthesis.cancel();
    } catch (e) {}
  }
  function ke(e, klip) {
    if (ne && e && e.segments) {
      var t = e.persona,
        n = e.segments
          .map(function (e) {
            return ((e.speak ? e.speak + ". " : "") + (e.text || "")).trim();
          })
          .filter(Boolean);
      if (n.length)
        if (ce)
          ce.speak(
            n.map(function (e) {
              return { text: e.slice(0, 1900) };
            }),
            { language: p || "cs", voice: de[t && t.id] || "buttery", rate: (t && t.rate) || 1 },
          ).catch(function (t) {
            !t || ("not_granted" !== t.code && "unavailable" !== t.code) || ((ce = null), pe(), ke(e, klip));
          });
        else if ("speechSynthesis" in window)
          try {
            speechSynthesis.cancel();
            var a = d[p] ? d[p][1] : "cs-CZ",
              r = speechSynthesis.getVoices().filter(function (e) {
                return e.lang && 0 === e.lang.toLowerCase().indexOf(p);
              })[0];
            var vety = [];
            (n.join(" ").match(/[^.!?…]+[.!?…]*/g) || [n.join(" ")]).forEach(function (e) {
              var n = new SpeechSynthesisUtterance(e.trim());
              ((n.lang = a),
                t && ((n.pitch = t.pitch || 1), (n.rate = t.rate || 1)),
                r && (n.voice = r),
                vety.push(n));
            });
            try {
              NTV_USTA.hlas(klip, e.segments, vety);
            } catch (x) {}
            vety.forEach(function (v) {
              speechSynthesis.speak(v);
            });
          } catch (e) {}
    }
  }
  function me(e) {
    var t = Date.now();
    !(function n() {
      ne &&
      (function () {
        try {
          if (ce && ce.active()) return !0;
        } catch (e) {}
        try {
          return "speechSynthesis" in window && (speechSynthesis.speaking || speechSynthesis.pending);
        } catch (e) {
          return !1;
        }
      })() &&
      Date.now() - t < 3e4
        ? setTimeout(n, 250)
        : e();
    })();
  }
  function he() {
    if (!ce && "speechSynthesis" in window)
      try {
        speechSynthesis.speak(new SpeechSynthesisUtterance(" "));
      } catch (e) {}
  }
  function fe(e, t, n) {
    var a = new SvgClip(e, t, {
      onend: function () {
        me(function () {
          n && n();
        });
      },
    });
    return (a.start(0), ke(t, a), a);
  }
  function ye(e) {
    if (
      ((ne = e),
      (SvgClip.sound.on = e),
      k(),
      [].forEach.call(document.querySelectorAll(".svc .snd"), function (t) {
        t.textContent = e ? "🔊" : "🔇";
      }),
      e)
    ) {
      if ((he(), ae && te && te.time)) {
        for (var t = te.time(), n = 0; n < ae.segments.length - 1 && t >= ae.segments[n].end;) n++;
        (ve(), ke({ persona: ae.persona, segments: ae.segments.slice(n) }, te));
      }
    } else ve();
  }
  function ge(e) {
    for (te && (te.stop(), (te = null)), ae = null, ve(); e < r.length && !r[e].ok;) e++;
    if (e >= r.length)
      return (
        (ee = -1),
        (t("onAir").textContent = "Konec relace."),
        Y(),
        void (t("stage").innerHTML =
          '<div style="height:100%;display:flex;align-items:center;justify-content:center;color:var(--mut)">Konec relace</div>')
      );
    if (((ee = e), "bumper" === r[e].kind))
      return (
        _e(
          r[e].type,
          function () {
            ge(ee + 1);
          },
          r[e].bblock,
          r[e].btitle,
        ),
        (t("onAir").innerHTML =
          '<span class="live">' +
          E(v("live")) +
          "</span> " +
          (e + 1) +
          "/" +
          r.length +
          " · " +
          E(r[e].title)),
        void Y()
      );
    if ("ad" === r[e].kind)
      return (
        (function (e, n) {
          te && (te.stop(), (te = null));
          (ve(),
            (function (e) {
              if (!e || e.vast || e.promo) return;
              xn[e.id] = (xn[e.id] || 0) + 1;
              var n = Cn();
              ((xn[e.id + "|" + n] = (xn[e.id + "|" + n] || 0) + 1),
                Ce("ad_stats", xn),
                t("tOrders") && Pn());
            })(e));
          var a = {
            type: "reklama",
            title: e.head,
            sub: e.text,
            sponsor: e.sponsor,
            color: e.color,
            icon: e.icon,
            duration: +e.dur || 6,
            station: ze,
            ticker: "REKLAMA · " + e.sponsor,
          };
          e.promo &&
            ((a.badge = "UPOUTÁVKA"),
            (a.sponsorLabel = ""),
            (a.ticker = ze + " · nezávislé veřejné vysílání"));
          e.vast &&
            ((a.badge = "REKLAMA · EXTERNÍ"),
            (a.title = "Externí spot (simulace VAST)"),
            (a.sub =
              "Tady by přehrávač pustil spot vrácený sítí pro " +
              e.text +
              ". Ukázková stránka nesmí volat cizí servery."),
            (a.sponsorLabel = "Zdroj: "),
            (a.duration = 7),
            (a.ticker =
              "Blokované kategorie: " +
              Yt.settings.vastBlock
                .map(function (e) {
                  return mn[e];
                })
                .join(", ")));
          te = new SvgClip.Bumper(t("stage"), a, {
            onend: n,
            music: t("bmpMusic").checked,
            volume: (+t("bmpVol").value / 100) * 0.8,
          });
        })(r[e].ad, function () {
          ge(ee + 1);
        }),
        (t("onAir").innerHTML =
          '<span class="live">' +
          E(v("live")) +
          "</span> " +
          (e + 1) +
          "/" +
          r.length +
          " · REKLAMA · " +
          E(r[e].ad.sponsor)),
        void Y()
      );
    var n = re(r[e]);
    ((ae = n),
      (te = fe(t("stage"), n, function () {
        ge(ee + 1);
      })),
      (t("onAir").innerHTML =
        '<span class="live">' +
        E(v("live")) +
        "</span> " +
        (e + 1) +
        "/" +
        r.length +
        (te.dress ? " · šaty: " + E(te.dress) : "")),
      Y());
  }
  function be() {
    if (r.length) {
      var e = X();
      t("rundown").innerHTML = r
        .map(function (t, n) {
          var a = se(t),
            r = n === ee,
            o = !t.ok,
            i = ee >= 0 && n < ee,
            s =
              "ad" === t.kind
                ? '<span class="tag acc">REKLAMA</span> '
                : "bumper" === t.kind
                  ? '<span class="tag">znělka</span> '
                  : "";
          return (
            '<div class="rd' +
            (r ? " cur" : "") +
            (o ? " pend" : "") +
            (i ? " past" : "") +
            '"><div class="rdt">' +
            R(e[n]) +
            '</div><div class="rdm">' +
            (r ? "<b>▶ </b>" : "") +
            s +
            (function (e) {
              var t = e.pubId,
                n = t && Oa[t];
              return t
                ? n
                  ? n.hlas
                    ? '<span class="pdot g" title="Hlas z výrobny hotový' +
                      (n.tr.length ? " · překlady: " + n.tr.join(", ") : "") +
                      '"></span>'
                    : n.umi
                      ? '<span class="pdot y" title="Výrobna ještě nenamluvila"></span>'
                      : '<span class="pdot o" title="Moderátorka – na webu mluví hlasem prohlížeče (výrobna zatím nemá ženský hlas)"></span>'
                  : '<span class="pdot y" title="Zveřejněno, čeká na výrobnu"></span>'
                : "";
            })(t) +
            ("news" === t.kind && La(t)
              ? '<span class="tag red" title="Cizí jazyk bez překladu – na web se nezveřejní">nepřeloženo</span> '
              : "") +
            E(a.title) +
            ' <span class="mut">(' +
            D(t.dur) +
            ")</span>" +
            (o ? ' <span class="tag red">čeká na schválení</span>' : "") +
            (t.story ? "<div>" + T(t.story).map(C).join("") + "</div>" : "") +
            '</div><div class="rda"><button class="xs" data-rp="' +
            n +
            '" title="Přehrát odsud" data-ro-ok>▶</button>' +
            (o
              ? '<button class="xs ok" data-rok="' + n + '" title="Schválit">✓</button>'
              : '<button class="xs" data-rx="' + n + '" title="Vyřadit z vysílání">✕</button>') +
            '<button class="xs" data-ru="' +
            n +
            '" title="Výš">↑</button><button class="xs" data-rd="' +
            n +
            '" title="Níž">↓</button></div></div>'
          );
        })
        .join("");
    } else
      t("rundown").textContent =
        "Nejdřív sestavte program (krok 3) nebo použijte „⚡ Sestavit relaci pro další pořad“.";
  }
  ((SvgClip.sound.onToggle = ye),
    document.addEventListener(
      "click",
      function (e) {
        e.target.closest && e.target.closest("#bOnAir,#bmpBtns,#bSkip,#bmpMusic") && SvgClip.audioUnlock();
      },
      !0,
    ),
    (t("bOnAir").onclick = function () {
      (r.length || Q(),
        r.length &&
          (ne && he(),
          Promise.all([ue(), t("bmpMusic").checked ? SvgClip.prepareJingles() : null]).then(function () {
            (ge(0), be());
          })));
    }),
    (t("bStop").onclick = function () {
      (te && te.stop(),
        (te = null),
        (ae = null),
        (ee = -1),
        ve(),
        (t("onAir").textContent = "Zastaveno."),
        Y());
    }),
    (t("bSkip").onclick = function () {
      ee >= 0 && ge(ee + 1);
    }),
    (t("bVoice").onclick = function () {
      ye(!ne);
    }),
    document.querySelectorAll(".tabs button").forEach(function (e) {
      e.onclick = function () {
        (document.querySelectorAll(".tabs button").forEach(function (t) {
          t.classList.toggle("on", t === e);
        }),
          document.querySelectorAll(".tab").forEach(function (t) {
            t.classList.toggle("on", t.id === e.getAttribute("data-t"));
          }),
          "t4" === e.getAttribute("data-t") && !r.length && a.length && Q());
      };
    }));
  var ze = "Naše TV";
  function je() {
    ((t("hLogo").innerHTML = SvgClip.logoSVG()), (t("hName").textContent = ze));
  }
  ((t("station").oninput = function () {
    ((ze = this.value.trim() || "Naše TV"), je());
  }),
    (t("station").onchange = function () {
      ee >= 0 && ge(ee);
    }),
    je());
  var we = {
    have: 96400,
    donors: 412,
    top: 2e3,
    items: [
      { n: "Server, úložiště a vysílání (streaming)", a: 18e3 },
      { n: "Výpočetní výkon pro hlas, překlady a třídění", a: 25e3 },
      { n: "Redakce – 2 redaktoři na částečný úvazek", a: 9e4 },
      { n: "Odborní recenzenti (lékař, právník, ekonom)", a: 3e4 },
      { n: "Jazyková kontrola překladů", a: 2e4 },
      { n: "Licence zdrojů a zpravodajských služeb", a: 25e3 },
      { n: "Právní služby, účetnictví a audit", a: 15e3 },
      { n: "Propagace a komunita korespondentů", a: 12e3 },
    ],
  };
  function xe(e) {
    return Math.round(e).toLocaleString("cs-CZ") + " Kč";
  }
  function Se() {
    var e = new Date();
    t("bMonth").textContent =
      [
        "leden",
        "únor",
        "březen",
        "duben",
        "květen",
        "červen",
        "červenec",
        "srpen",
        "září",
        "říjen",
        "listopad",
        "prosinec",
      ][e.getMonth()] +
      " " +
      e.getFullYear();
    var n = we.items.reduce(function (e, t) {
        return e + (+t.a || 0);
      }, 0),
      a = Math.round(0.1 * n),
      r = n + a,
      o = we.have,
      i = t("bEdit").checked,
      s = we.items.concat([{ n: "Rezerva (10 % z ostatních položek)", a: a, fixed: 1 }]);
    t("tBudget").querySelector("tbody").innerHTML =
      s
        .map(function (e, t) {
          var n = Math.max(0, Math.min(e.a, o));
          o -= n;
          var a = e.a ? (n / e.a) * 100 : 0;
          return (
            "<tr><td>" +
            (i && !e.fixed
              ? '<input data-bn="' +
                t +
                '" value="' +
                E(e.n) +
                '" style="width:100%;background:var(--inp);color:var(--ink);border:1px solid var(--bd);border-radius:6px;padding:4px 6px;font:inherit">'
              : E(e.n)) +
            "</td><td>" +
            (i && !e.fixed
              ? '<input type="number" data-ba="' +
                t +
                '" value="' +
                e.a +
                '" style="width:110px;background:var(--inp);color:var(--ink);border:1px solid var(--bd);border-radius:6px;padding:4px 6px;font:inherit">'
              : xe(e.a)) +
            "</td><td>" +
            xe(n) +
            '</td><td><div class="pbar"><i style="width:' +
            a.toFixed(1) +
            "%;" +
            (a < 100 ? "background:linear-gradient(90deg,#f2b84b,#e09a1f)" : "") +
            '"></i></div><span class="mut">' +
            (a >= 100 ? "pokryto" : "chybí " + xe(e.a - n)) +
            "</span></td></tr>"
          );
        })
        .join("") +
      "<tr><td><b>Celkem</b></td><td><b>" +
      xe(r) +
      "</b></td><td><b>" +
      xe(Math.min(r, we.have)) +
      "</b></td><td></td></tr>";
    var l = Math.min(100, (we.have / r) * 100);
    ((t("kNeed").textContent = xe(r)),
      (t("kHave").textContent = xe(we.have)),
      (t("kMiss").textContent = xe(Math.max(0, r - we.have))),
      (t("kDon").textContent = we.donors),
      (t("kAvg").textContent = "průměr " + xe(we.donors ? we.have / we.donors : 0)),
      (t("kBar").style.width = l.toFixed(1) + "%"),
      (t("kPct").textContent = "Pokryto " + l.toFixed(0) + " % měsíčního provozu."));
    var u = (we.top / r) * 100;
    ((t("bRule").innerHTML =
      "Největší jednotlivý dárce: " +
      xe(we.top) +
      " = <b>" +
      u.toFixed(1) +
      " %</b> rozpočtu – " +
      (u <= 5
        ? "v souladu s chartou (limit 5 %)."
        : "<b style='color:var(--redt)'>překračuje limit 5 % – nutno odmítnout nebo vrátit přebytek.</b>")),
      (t("bEditRow").style.display = i ? "flex" : "none"),
      (t("bHave").value = we.have),
      (t("bDonN").value = we.donors),
      (t("bTop").value = we.top));
  }
  function Ce(e, t) {
    try {
      if (void 0 === t) {
        var n = localStorage.getItem(e);
        return n ? JSON.parse(n) : null;
      }
      null === t ? localStorage.removeItem(e) : localStorage.setItem(e, JSON.stringify(t));
    } catch (e) {
      return null;
    }
  }
  ((t("bEdit").onchange = Se),
    t("tBudget").addEventListener("change", function (e) {
      var t = e.target.getAttribute("data-bn"),
        n = e.target.getAttribute("data-ba");
      (null != t && (we.items[+t].n = e.target.value),
        null != n && (we.items[+n].a = Math.max(0, +e.target.value || 0)),
        Se());
    }),
    ["bHave", "bDonN", "bTop"].forEach(function (e) {
      t(e).onchange = function () {
        ((we.have = Math.max(0, +t("bHave").value || 0)),
          (we.donors = Math.max(0, +t("bDonN").value || 0)),
          (we.top = Math.max(0, +t("bTop").value || 0)),
          Se());
      };
    }),
    (t("bDonate").onclick = function () {
      ((t("dMsg").style.display = "none"), t("mDonate").classList.add("on"));
    }),
    (t("dClose").onclick = function () {
      t("mDonate").classList.remove("on");
    }),
    (t("mDonate").onclick = function (e) {
      e.target === this && this.classList.remove("on");
    }),
    t("dAmts").addEventListener("click", function (e) {
      "BUTTON" === e.target.tagName &&
        (this.querySelectorAll("button").forEach(function (t) {
          t.classList.toggle("on", t === e.target);
        }),
        (t("dOwn").value = ""));
    }),
    (t("dGo").onclick = function () {
      var e = +t("dOwn").value,
        n = t("dAmts").querySelector("button.on"),
        a = e > 0 ? e : n ? +n.textContent.replace(/\D/g, "") : 0,
        r = "m" === document.querySelector("input[name=dFreq]:checked").value ? "měsíčně" : "jednorázově";
      ((t("dMsg").style.display = "block"),
        (t("dMsg").innerHTML =
          a > 0
            ? "Děkujeme za zájem přispět <b>" +
              xe(a) +
              " " +
              r +
              "</b>. V ostré verzi by teď následovala platební brána (karta, bankovní převod, QR platba). <b>Prototyp nic neodesílá ani nestrhává.</b>"
            : "Zadejte částku."));
    }),
    Se());
  var Ae = Ce("kor_acc"),
    Me = Ce("kor_posts") || [];
  function Te() {
    (Ce("kor_acc", Ae), Ce("kor_posts", Me));
  }
  var Pe = {
    fronta: ["Ve frontě moderace", "#f2b84b"],
    schvaleno: ["Schváleno – předáno redakci", "#2fb67c"],
    doplnit: ["Vráceno k doplnění", "#3b6fd8"],
    zamitnuto: ["Zamítnuto", "#e5484d"],
  };
  function Ne(e) {
    var t = Pe[e] || Pe.fronta;
    return '<span class="lab" style="background:' + t[1] + ';color:#fff">' + t[0] + "</span>";
  }
  function Ee() {
    var e = "m" === t("kView").value;
    ((t("kReg").style.display = e || Ae ? "none" : "block"),
      (t("kAcc").style.display = !e && Ae ? "block" : "none"),
      (t("kMod").style.display = e ? "block" : "none"),
      Ae &&
        (t("accInfo").innerHTML =
          "<b>" +
          E(Ae.name) +
          "</b> · " +
          E(Ae.region) +
          " · " +
          E(Ae.topic) +
          " · ID " +
          E(Ae.id) +
          "<br>Stav účtu: <span class='lab' style='background:#f2b84b;color:#1b1405'>Čeká na ověření totožnosti</span> – příspěvky ponesou označení „neověřený přispěvatel“."));
    var n = Me.filter(function (e) {
      return Ae && e.author === Ae.id;
    });
    t("myPosts").innerHTML = n.length
      ? n
          .slice()
          .reverse()
          .map(function (e) {
            return (
              '<div style="padding:6px 0;border-bottom:1px solid var(--line)"><b>' +
              E(e.title) +
              "</b> " +
              Ne(e.status) +
              '<div class="mut">' +
              E(e.type) +
              " · " +
              E(e.where) +
              (e.file ? " · příloha: " + E(e.file.name) : "") +
              (e.note ? " · poznámka moderátora: " + E(e.note) : "") +
              "</div></div>"
            );
          })
          .join("")
      : "Zatím žádné.";
    var a = Me.slice().reverse();
    t("modList").innerHTML = a.length
      ? a
          .map(function (e) {
            var t = Me.indexOf(e);
            return (
              '<div class="card" style="margin:8px 0"><div class="row"><b class="sp">' +
              E(e.title) +
              "</b>" +
              Ne(e.status) +
              '</div><div class="mut">' +
              E(e.authorName) +
              " (" +
              E(e.authorRegion) +
              ", neověřený) · " +
              E(e.type) +
              " · " +
              E(e.where) +
              " · zdroj: " +
              E(e.src) +
              '</div><p style="margin:6px 0">' +
              E(e.text) +
              "</p>" +
              (e.file
                ? '<div class="mut">Příloha: ' +
                  E(e.file.name) +
                  " (" +
                  Math.round(e.file.size / 1024) +
                  " kB) · práva potvrzena: " +
                  (e.rights ? "ano" : '<b style="color:var(--redt)">ne</b>') +
                  "</div>"
                : "") +
              ("fronta" === e.status || "doplnit" === e.status
                ? '<div class="row" style="margin-top:6px"><button class="sm ok" data-mod="schvaleno" data-i="' +
                  t +
                  '">✔ Schválit pro redakci</button><button class="sm" data-mod="doplnit" data-i="' +
                  t +
                  '">Vrátit k doplnění</button><button class="sm" data-mod="zamitnuto" data-i="' +
                  t +
                  '">Zamítnout</button></div>'
                : "") +
              "</div>"
            );
          })
          .join("")
      : "Fronta je prázdná.";
  }
  ((t("kView").onchange = Ee),
    (t("rGo").onclick = function () {
      var e = t("rName").value.trim(),
        n = t("rMail").value.trim(),
        a = t("rReg").value.trim(),
        r = [];
      (e || r.push("jméno"),
        /^[^@\s]+@[^@\s]+\.[a-z]{2,}$/i.test(n) || r.push("platný e-mail"),
        a || r.push("region"),
        t("rCh").checked || r.push("souhlas s chartou"),
        t("rGdpr").checked || r.push("souhlas se zpracováním údajů"),
        r.length
          ? (t("rMsg").textContent = "Chybí: " + r.join(", ") + ".")
          : ((Ae = {
              id: "K-" + Math.random().toString(36).slice(2, 7).toUpperCase(),
              name: e,
              mail: n,
              tel: t("rTel").value.trim(),
              region: a,
              topic: t("rTopic").value,
              job: t("rJob").value.trim(),
              created: Date.now(),
            }),
            Te(),
            Ee()));
    }),
    (t("rOut").onclick = function () {
      ((Me = Me.filter(function (e) {
        return !Ae || e.author !== Ae.id;
      })),
        (Ae = null),
        Te(),
        Ee());
    }),
    (t("pGo").onclick = function () {
      var e = t("pTitle").value.trim(),
        n = t("pWhere").value.trim(),
        a = t("pText").value.trim(),
        r = t("pFile").files[0],
        o = [];
      (e || o.push("titulek"),
        n || o.push("místo a čas"),
        a.length < 40 && o.push("text (aspoň 40 znaků)"),
        r && !t("pRights").checked && o.push("potvrzení práv k příloze"),
        o.length
          ? (t("pMsg").textContent = "Chybí: " + o.join(", ") + ".")
          : (Me.push({
              id: Date.now(),
              author: Ae.id,
              authorName: Ae.name,
              authorRegion: Ae.region,
              title: e,
              where: n,
              type: t("pType").value,
              src: t("pSrc").value,
              text: a,
              file: r ? { name: r.name, size: r.size, type: r.type } : null,
              rights: t("pRights").checked,
              status: "fronta",
              created: Date.now(),
            }),
            Te(),
            ["pTitle", "pWhere", "pText"].forEach(function (e) {
              t(e).value = "";
            }),
            (t("pFile").value = ""),
            (t("pRights").checked = !1),
            (t("pMsg").textContent = "Odesláno k moderaci (prototyp – zůstává v tomto prohlížeči)."),
            Ee()));
    }),
    t("modList").addEventListener("click", function (e) {
      var t = e.target.getAttribute("data-mod");
      if (t) {
        var a = Me[+e.target.getAttribute("data-i")];
        if (
          ((a.status = t),
          "doplnit" === t && (a.note = "Doplňte prosím zdroj nebo kontakt na svědka."),
          "schvaleno" === t)
        ) {
          var r = n.filter(function (e) {
            return "Dobrovolní korespondenti" === e.name;
          })[0] || { name: "Dobrovolní korespondenti", items: [] };
          (r.items.push({
            title: a.title,
            summary: a.text + " (" + a.where + ", neověřený korespondent " + a.authorName + ".)",
            link: "",
            date: new Date(),
            src: "Dobrovolní korespondenti",
          }),
            U(r));
        }
        (Te(), Ee());
      }
    }),
    Ee());
  function Le() {
    var e = new Date();
    return (e.setMinutes(60, 0, 0), e.getTime());
  }
  var Oe = {
    Domácí: "domaci",
    Zahraničí: "zahranici",
    Region: "region",
    Zdraví: "zdravi",
    Ekonomika: "ekonomika",
    Kultura: "kultura",
    Sport: "sport",
    Počasí: "pocasi",
  };
  function Re(e, t) {
    var n = r.filter(function (e) {
      return "news" === e.kind && e.ok;
    });
    return t
      ? n
          .filter(function (e) {
            return e.block === t;
          })
          .slice(0, 4)
          .map(function (e) {
            return se(e).title;
          })
          .join("   •   ")
      : ("sport" === e &&
          (n = n.filter(function (e) {
            return "sport" === e.story.cat;
          })),
        "pocasi" === e &&
          (n = n.filter(function (e) {
            return "pocasi" === e.story.cat || "varovani" === S(e.story).p;
          })),
        "breaking" === e && (n = n.slice(0, 1)),
        n
          .slice(0, 4)
          .map(function (e) {
            return se(e).title;
          })
          .join("   •   "));
  }
  function De(e, t) {
    var n = SvgClip.BUMPERS[e];
    return {
      kind: "bumper",
      type: e,
      bblock: t || null,
      title: "Znělka: " + n.title,
      text: "",
      src: "",
      dur: n.short ? 3.6 : "timer" === e || "novyrok" === e || "vanoce" === e || "svatek" === e ? 8 : 6,
      ok: !0,
      block: t || "Znělky",
    };
  }
  function _e(e, n) {
    (te && (te.stop(), (te = null)),
      ve(),
      (te = new SvgClip.Bumper(
        t("stage"),
        {
          type: e,
          title: arguments[3] || void 0,
          station: ze,
          ticker: arguments[3] ? arguments[3] : Re(e, arguments[2]),
          target: Le(),
        },
        { onend: n, music: t("bmpMusic").checked, volume: +t("bmpVol").value / 100 },
      )));
  }
  ((t("bmpBtns").innerHTML = [
    ["zpravy", "📰 Zprávy"],
    ["breaking", "🔴 Mimořádné zprávy"],
    ["vystraha", "⚠️ Výstraha"],
    ["domaci", "🏠 Domácí"],
    ["zahranici", "🌍 Ze světa"],
    ["region", "📍 Z regionu"],
    ["zdravi", "❤️ Zdraví"],
    ["ekonomika", "📈 Ekonomika"],
    ["kultura", "🎭 Kultura"],
    ["sport", "⚽ Sport"],
    ["pocasi", "☀️ Počasí"],
    ["timer", "⏱ Odpočet do další relace"],
    ["novyrok", "🎆 Odpočet: Nový rok"],
    ["vanoce", "🎄 Odpočet: Vánoce"],
    ["svatek", "🇨🇿 Odpočet: státní svátek"],
  ]
    .map(function (e) {
      return '<button data-bmp="' + e[0] + '">' + e[1] + "</button>";
    })
    .join("")),
    t("bmpBtns").addEventListener("click", function (e) {
      var n = e.target.getAttribute("data-bmp");
      if (n) {
        var a = ee;
        ((ee = -1),
          be(),
          (t("onAir").innerHTML = '<span class="live">' + E(v("live")) + "</span> znělka"),
          _e(n, function () {
            a >= 0 ? ge(a) : ((te = null), (t("onAir").textContent = ""));
          }));
      }
    }),
    (function () {
      var e = t("vVid"),
        n = t("vSvg"),
        r = t("vHtml"),
        o = [],
        i = 0,
        s = null;
      function l(e, t, a) {
        var r = document.createElementNS("http://www.w3.org/2000/svg", e);
        for (var o in t) r.setAttribute(o, t[o]);
        return ((a || n).appendChild(r), r);
      }
      function u(e, t, n) {
        var a = document.createElement("div");
        return ((a.className = e), null != t && (a.innerHTML = t), (n || r).appendChild(a), a);
      }
      var c = {
          Liberec: [50.77, 15.06],
          Turnov: [50.59, 15.16],
          Jablonec: [50.72, 15.17],
          Frýdlant: [50.92, 15.08],
          Ještěd: [50.73, 14.98],
          Jizersk: [50.82, 15.25],
          Krkonoš: [50.73, 15.6],
          Praha: [50.08, 14.43],
          Praze: [50.08, 14.43],
          Brno: [49.19, 16.61],
          Brně: [49.19, 16.61],
          Ostrava: [49.82, 18.26],
          Plzeň: [49.74, 13.38],
          Olomouc: [49.59, 17.25],
          Hradec: [50.21, 15.83],
          Ústí: [50.66, 14.03],
          Budějovic: [48.97, 14.47],
          "Česká Lípa": [50.69, 14.54],
          Semil: [50.6, 15.33],
        },
        d = [
          [50.32, 12.2],
          [50.45, 12.95],
          [50.73, 13.55],
          [50.97, 14.3],
          [51.05, 14.5],
          [50.87, 14.82],
          [51.02, 15.2],
          [50.8, 15.8],
          [50.67, 16.3],
          [50.65, 16.45],
          [50.45, 16.35],
          [50.2, 16.7],
          [50.3, 17],
          [50.45, 17.7],
          [50.3, 17.85],
          [50.05, 18.4],
          [49.95, 18.6],
          [49.5, 18.85],
          [49.4, 18.3],
          [48.9, 17.7],
          [48.75, 17.2],
          [48.62, 16.95],
          [48.8, 16.4],
          [48.75, 15.9],
          [48.95, 15],
          [48.6, 14.7],
          [48.58, 14.3],
          [48.75, 13.85],
          [49.1, 13.3],
          [49.4, 12.8],
          [49.75, 12.45],
          [50.1, 12.2],
        ];
      function p(e, t) {
        return [(((t - 12) / 6.95) * 200).toFixed(1), (((51.15 - e) / 2.65) * 125).toFixed(1)];
      }
      function v(e) {
        return ((e = Math.max(0, e || 0)), Math.floor(e / 60) + ":" + ("0" + Math.floor(e % 60)).slice(-2));
      }
      function k() {
        return isFinite(e.duration) && e.duration > 0 ? e.duration : 14;
      }
      function m(e) {
        var t = e.e || {};
        ["h", "ring", "line"].forEach(function (e) {
          t[e] && t[e].parentNode && t[e].parentNode.removeChild(t[e]);
        });
      }
      function h(e) {
        return (
          (e.id = ++i),
          (function (e) {
            var t = {};
            if ("lower" === e.type)
              ((t.h = u("an-lower", '<div class="t"></div><div class="s"></div>')),
                (t.h.querySelector(".t").textContent = e.text),
                (t.h.querySelector(".s").textContent = e.sub || ""));
            else if ("credit" === e.type) ((t.h = u("an-credit")), (t.h.textContent = e.text));
            else if ("labels" === e.type) t.h = u("an-labels", e.html);
            else if ("facts" === e.type) {
              t.h = u("an-facts", "<b>Fakta</b><ul></ul>");
              var a = t.h.querySelector("ul");
              e.items.forEach(function (e) {
                var t = document.createElement("li");
                ((t.textContent = e), a.appendChild(t));
              });
            } else if ("map" === e.type) {
              var r = d
                  .map(function (e) {
                    return p(e[0], e[1]).join(",");
                  })
                  .join(" "),
                o = p(e.ll[0], e.ll[1]);
              ((t.h = u(
                "an-map",
                '<svg viewBox="-5 -5 210 135"><polygon points="' +
                  r +
                  '" fill="rgba(255,255,255,.18)" stroke="#fff" stroke-width="2"/><circle class="pulse" cx="' +
                  o[0] +
                  '" cy="' +
                  o[1] +
                  '" r="6" fill="#ff3b4e"/><circle cx="' +
                  o[0] +
                  '" cy="' +
                  o[1] +
                  '" r="4" fill="#ff3b4e" stroke="#fff" stroke-width="1.5"/></svg><div></div>',
              )),
                (t.h.querySelector("div").textContent = e.text));
            } else if ("comment" === e.type) ((t.h = u("an-comment")), (t.h.textContent = e.text));
            else if ("callout" === e.type) {
              var i = e.x > 0.6 ? e.x - 0.2 : e.x + 0.06,
                s = Math.max(0.06, e.y - 0.16);
              ((t.ring = l("circle", {
                cx: 1600 * e.x,
                cy: 900 * e.y,
                r: 26,
                fill: "none",
                stroke: "#ffd84d",
                "stroke-width": 6,
              })),
                (t.line = l("line", {
                  x1: 1600 * e.x,
                  y1: 900 * e.y,
                  x2: 1600 * (i + (e.x > 0.6 ? 0.19 : 0)),
                  y2: 900 * (s + 0.05),
                  stroke: "#ffd84d",
                  "stroke-width": 4,
                })),
                (t.h = u("an-callout")),
                (t.h.textContent = e.text),
                (t.h.style.left = 100 * i + "%"),
                (t.h.style.top = 100 * s + "%"));
            } else if ("arrow" === e.type) {
              var c = "ah" + e.id,
                v = n.querySelector("defs") || l("defs", {}),
                k = l(
                  "marker",
                  {
                    id: c,
                    viewBox: "0 0 10 10",
                    refX: 7,
                    refY: 5,
                    markerWidth: 4,
                    markerHeight: 4,
                    orient: "auto-start-reverse",
                  },
                  v,
                );
              (l("path", { d: "M0 0 L10 5 L0 10z", fill: "#ffd84d" }, k),
                (t.line = l("line", {
                  x1: 1600 * e.x,
                  y1: 900 * e.y,
                  x2: 1600 * e.x2,
                  y2: 900 * e.y2,
                  stroke: "#ffd84d",
                  "stroke-width": 10,
                  "stroke-linecap": "round",
                  "marker-end": "url(#" + c + ")",
                })));
              var m = Math.hypot(1600 * (e.x2 - e.x), 900 * (e.y2 - e.y));
              ((t.len = m),
                t.line.setAttribute("stroke-dasharray", m),
                e.text &&
                  ((t.h = u("an-callout")),
                  (t.h.textContent = e.text),
                  (t.h.style.left = 100 * Math.min(0.75, e.x) + "%"),
                  (t.h.style.top = 100 * Math.max(0.03, e.y - 0.1) + "%")));
            } else
              "ring" === e.type
                ? ((t.ring = l("circle", {
                    cx: 1600 * e.x,
                    cy: 900 * e.y,
                    r: 60,
                    fill: "none",
                    stroke: "#ff3b4e",
                    "stroke-width": 8,
                  })),
                  e.text &&
                    ((t.h = u("an-callout")),
                    (t.h.textContent = e.text),
                    (t.h.style.left = 100 * Math.min(0.75, e.x + 0.04) + "%"),
                    (t.h.style.top = 100 * Math.min(0.85, e.y + 0.08) + "%")))
                : "blur" === e.type &&
                  ((t.h = u("an-blur", "<span>anonymizováno</span>")),
                  (t.h.style.left = 100 * e.x + "%"),
                  (t.h.style.top = 100 * e.y + "%"),
                  (t.h.style.width = 100 * e.w + "%"),
                  (t.h.style.height = 100 * e.h + "%"));
            e.e = t;
          })(e),
          o.push(e),
          o.sort(function (e, t) {
            return e.t0 - t.t0;
          }),
          y(),
          f(),
          e
        );
      }
      function f() {
        var n = e.currentTime || 0,
          a = t("vShow").checked;
        (o.forEach(function (e) {
          var t = e.e,
            r = a && n >= e.t0 && n <= e.t1 ? Math.min(1, (n - e.t0) / 0.35, (e.t1 - n) / 0.35) : 0;
          "blur" !== e.type
            ? (t.h &&
                ((t.h.style.opacity = r),
                (t.h.style.transform =
                  "lower" === e.type
                    ? "translateX(" + -40 * (1 - Math.min(1, (n - e.t0) / 0.5)) + "px)"
                    : "facts" === e.type
                      ? "translateX(" + 40 * (1 - Math.min(1, (n - e.t0) / 0.5)) + "px)"
                      : "")),
              t.ring &&
                (t.ring.setAttribute("opacity", r),
                t.ring.setAttribute("r", ("ring" === e.type ? 60 : 26) * (1 + 0.15 * Math.sin(6 * n)))),
              t.line &&
                (t.line.setAttribute("opacity", r),
                "arrow" === e.type &&
                  t.line.setAttribute(
                    "stroke-dashoffset",
                    (t.len * (1 - Math.min(1, (n - e.t0) / 0.6))).toFixed(0),
                  )))
            : (t.h.style.opacity = a && n >= e.t0 && n <= e.t1 ? 1 : 0);
        }),
          (t("vTime").textContent = v(n) + " / " + v(k())),
          t("vSeek").__drag || (t("vSeek").value = Math.round((n / k()) * 1e3)));
      }
      function y() {
        t("vList").innerHTML = o.length
          ? o
              .map(function (e) {
                return (
                  '<div class="row" style="padding:4px 0;border-bottom:1px solid var(--line)"><button class="sm" data-go="' +
                  e.id +
                  '">' +
                  v(e.t0) +
                  "–" +
                  v(e.t1) +
                  '</button><span class="tag">' +
                  {
                    lower: "popisek",
                    credit: "zdroj videa",
                    labels: "označení",
                    facts: "fakta",
                    map: "mapka",
                    comment: "komentář",
                    callout: "ukazatel",
                    arrow: "šipka",
                    ring: "kruh",
                    blur: "rozmazání",
                  }[e.type] +
                  '</span><span class="sp">' +
                  E((e.text || "").slice(0, 60)) +
                  '</span><button class="sm" data-del="' +
                  e.id +
                  '">✕</button></div>'
                );
              })
              .join("")
          : "Zatím žádné.";
      }
      function g(t, n) {
        ((e.src = t), e.load(), (e.dataset.credit = n));
      }
      (!(function e() {
        (f(), requestAnimationFrame(e));
      })(),
        t("vList").addEventListener("click", function (t) {
          var n = t.target.getAttribute("data-go"),
            a = t.target.getAttribute("data-del");
          if (n) {
            var r = o.filter(function (e) {
              return e.id == n;
            })[0];
            e.currentTime = r.t0 + 0.01;
          }
          if (a) {
            var i = o.findIndex(function (e) {
              return e.id == a;
            });
            (m(o[i]), o.splice(i, 1), y());
          }
        }),
        (t("vClear").onclick = function () {
          (o.forEach(m), (o = []), y());
        }),
        (t("vExport").onclick = function () {
          var e = JSON.stringify(
            o.map(function (e) {
              var t = {};
              for (var n in e) "e" !== n && (t[n] = e[n]);
              return t;
            }),
            null,
            1,
          );
          (navigator.clipboard ? navigator.clipboard.writeText(e) : Promise.reject()).then(
            function () {
              ((t("vExport").textContent = "✔"),
                setTimeout(function () {
                  t("vExport").textContent = "JSON";
                }, 1500));
            },
            function () {},
          );
        }),
        (t("vSample").onclick = function () {
          g("ukazka-video.mp4", "Video: ukázkový kreslený záznam");
        }),
        (t("vFile").onchange = function (e) {
          var t = e.target.files[0];
          t && g(URL.createObjectURL(t), "Video: " + (Ae ? Ae.name + " (korespondent)" : "vlastní záznam"));
        }),
        (t("vPlay").onclick = function () {
          e.paused ? e.play().catch(function () {}) : e.pause();
        }),
        e.addEventListener("play", function () {
          t("vPlay").textContent = "⏸";
        }),
        e.addEventListener("pause", function () {
          t("vPlay").textContent = "▶";
        }),
        (t("vMute").onclick = function () {
          ((e.muted = !e.muted), (this.textContent = e.muted ? "🔇" : "🔊"));
        }),
        (e.muted = !0),
        (t("vSeek").oninput = function () {
          ((this.__drag = !0), (e.currentTime = (this.value / 1e3) * k()));
        }),
        (t("vSeek").onchange = function () {
          this.__drag = !1;
        }),
        (t("vFs").onclick = function () {
          var e = t("vStage");
          document.fullscreenElement
            ? document.exitFullscreen()
            : e.requestFullscreen
              ? e.requestFullscreen().catch(function () {
                  e.classList.toggle("vmax");
                })
              : e.classList.toggle("vmax");
        }),
        document.querySelector("[data-t=tV]").addEventListener("click", function () {
          var e = t("vStory").value;
          ((t("vStory").innerHTML = a.length
            ? a
                .map(function (e, t) {
                  return '<option value="' + t + '">' + E(e.title.slice(0, 70)) + "</option>";
                })
                .join("")
            : '<option value="">Nejdřív načtěte zprávy (Zdroje)</option>'),
            e && (t("vStory").value = e));
        }),
        (t("vAuto").onclick = function () {
          var n = a[+t("vStory").value];
          if (n) {
            (e.src || g("ukazka-video.mp4", "Video: ukázkový kreslený záznam"),
              o
                .filter(function (e) {
                  return e.auto;
                })
                .forEach(m),
              (o = o.filter(function (e) {
                return !e.auto;
              })));
            var r = k(),
              i = (function (e) {
                for (var t in c)
                  if (e.indexOf(t) >= 0)
                    return {
                      name:
                        "Praze" === t
                          ? "Praha"
                          : "Brně" === t
                            ? "Brno"
                            : "Jizersk" === t
                              ? "Jizerské hory"
                              : "Krkonoš" === t
                                ? "Krkonoše"
                                : "Budějovic" === t
                                  ? "České Budějovice"
                                  : "Semil" === t
                                    ? "Semily"
                                    : t,
                      ll: c[t],
                    };
                return null;
              })(n.title + " " + n.summary),
              s = S(n),
              l = new Date();
            (h({
              auto: 1,
              type: "labels",
              t0: 0,
              t1: r,
              html:
                C(A("p", s.p)) +
                C(A("t", s.t)) +
                (n.sources.indexOf("Dobrovolní korespondenti") >= 0
                  ? '<span class="lab" style="background:#e5484d;color:#fff">NEOVĚŘENÝ PŘISPĚVATEL</span>'
                  : ""),
            }),
              h({
                auto: 1,
                type: "credit",
                t0: 0,
                t1: r,
                text: (e.dataset.credit || "Video: redakce") + "  ·  Zpráva: " + n.sources.join(", "),
              }),
              h({
                auto: 1,
                type: "lower",
                t0: 0.4,
                t1: Math.min(r, 0.42 * r),
                text: n.title,
                sub:
                  (i ? i.name + " · " : "") +
                  l.getDate() +
                  ". " +
                  (l.getMonth() + 1) +
                  ". " +
                  l.getFullYear(),
              }),
              i && h({ auto: 1, type: "map", t0: 0.8, t1: Math.min(r, 0.45 * r), ll: i.ll, text: i.name }));
            var u = _(n.summary)
              .filter(function (e) {
                return e.length > 25;
              })
              .slice(0, 3);
            (u.length && h({ auto: 1, type: "facts", t0: 0.46 * r, t1: 0.9 * r, items: u }),
              "sporne" === s.t &&
                h({
                  auto: 1,
                  type: "comment",
                  t0: 0.55 * r,
                  t1: 0.95 * r,
                  text: "Komentář redakce: téma je diskutabilní – v reportáži uvádíme stanoviska více stran.",
                }),
              n.sensitive &&
                h({
                  auto: 1,
                  type: "comment",
                  t0: 0.4,
                  t1: Math.min(r, 4),
                  text: "Upozornění: reportáž se týká citlivé události. Chráníme soukromí zúčastněných.",
                }),
              (e.currentTime = 0),
              e.play().catch(function () {}));
          } else t("vPlaceMsg").textContent = "Vyberte zprávu.";
        }),
        (t("vPlace").onclick = function () {
          if ("comment" === (s = { type: t("vType").value, pts: [] }).type) {
            var n = e.currentTime || 0;
            return (
              h({
                type: "comment",
                t0: n,
                t1: Math.min(k(), n + (+t("vDur").value || 4)),
                text: "Komentář redakce: " + (t("vText").value || "…"),
              }),
              (s = null),
              void (t("vPlaceMsg").textContent = "Přidáno.")
            );
          }
          ((t("vPlaceMsg").textContent =
            "arrow" === s.type || "blur" === s.type
              ? "Klikněte do videa na začátek a pak na konec."
              : "Klikněte do videa na místo."),
            e.pause(),
            (t("vHint").style.display = "block"),
            (t("vHint").textContent = t("vPlaceMsg").textContent));
        }),
        t("vStage").addEventListener("click", function (n) {
          if (s && !n.target.closest("button")) {
            var a = this.getBoundingClientRect(),
              r = (n.clientX - a.left) / a.width,
              o = (n.clientY - a.top) / a.height;
            if ((s.pts.push([r, o]), ("arrow" === s.type || "blur" === s.type) && s.pts.length < 2))
              t("vHint").textContent = "A teď konec.";
            else {
              var i = e.currentTime || 0,
                l = Math.min(k(), i + (+t("vDur").value || 4)),
                u = s.pts,
                c = t("vText").value.trim();
              ("callout" === s.type &&
                h({ type: "callout", t0: i, t1: l, x: r, y: o, text: c || "Poznámka" }),
                "ring" === s.type && h({ type: "ring", t0: i, t1: l, x: r, y: o, text: c }),
                "arrow" === s.type &&
                  h({
                    type: "arrow",
                    t0: i,
                    t1: l,
                    x: u[0][0],
                    y: u[0][1],
                    x2: u[1][0],
                    y2: u[1][1],
                    text: c,
                  }),
                "blur" === s.type &&
                  h({
                    type: "blur",
                    t0: i,
                    t1: l,
                    x: Math.min(u[0][0], u[1][0]),
                    y: Math.min(u[0][1], u[1][1]),
                    w: Math.abs(u[1][0] - u[0][0]),
                    h: Math.abs(u[1][1] - u[0][1]),
                  }),
                (s = null),
                (t("vHint").style.display = "none"),
                (t("vPlaceMsg").textContent = "Přidáno v čase " + v(i) + "."));
            }
          }
        }));
    })());
  var Ve = { tk: !0, brk: !0, live: !0 },
    Ie = "",
    He = [],
    Be = 0,
    Ke = 0,
    Ue = 0;
  function Je(e) {
    var t = e && e.story ? e.story.id : null;
    return a
      .filter(function (e) {
        return (
          !e.expired && !e.off && !e.sensitive && !e.untr && e.id !== t && e.score >= 20 && e.score <= 80
        );
      })
      .slice(0, 8)
      .map(function (e) {
        return e.title.replace(/[.!?]$/, "");
      })
      .concat(He.slice(0, 2));
  }
  function Ze() {
    if (!Ve.brk) return null;
    if (Ie) return Ie;
    var e = a.filter(function (e) {
      return !e.expired && e.age < 3 && "varovani" === S(e).p && s.test(e.title + " " + e.summary);
    })[0];
    return e ? e.title : null;
  }
  function qe() {
    return Ve.live
      ? {
          viewers: Ue,
          have: we.have,
          need:
            ((e = we.items.reduce(function (e, t) {
              return e + (+t.a || 0);
            }, 0)),
            e + Math.round(0.1 * e)),
          delta: Date.now() - Ke < 6e3 ? Be : 0,
        }
      : null;
    var e;
  }
  function Fe() {
    te && te.setLive && te.setLive(qe());
  }
  function Ge() {
    var e = new Date().getHours() + new Date().getMinutes() / 60;
    return Math.round(
      450 + 1900 * Math.exp(-Math.pow((e - 19.5) / 2.6, 2)) + 500 * Math.exp(-Math.pow((e - 12.5) / 1.8, 2)),
    );
  }
  ((Ue = Ge()),
    setInterval(function () {
      var e = Ge();
      ((Ue = Math.max(50, Math.round(Ue + 0.08 * (e - Ue) + (Math.random() - 0.5) * e * 0.03))), Fe());
    }, 3e3));
  var We = !0,
    $e = [],
    Qe = [
      "z Liberecka",
      "z Jablonecka",
      "z Prahy",
      "ze Semil",
      "z Turnova",
      "z Brna",
      "z České Lípy",
      "z Frýdlantska",
      "ze zahraničí",
    ];
  function Xe() {
    var e = t("donList");
    e &&
      (e.innerHTML = $e.length
        ? $e
            .map(function (e) {
              return (
                '<div class="row" style="padding:3px 0;border-bottom:1px solid var(--line)"><span class="sp">' +
                E(e.who) +
                "</span><b>" +
                xe(e.a) +
                '</b><span class="mut">' +
                R(e.t) +
                "</span></div>"
              );
            })
            .join("")
        : "Zatím žádné.");
  }
  setTimeout(function e() {
    if (We) {
      var t = [50, 100, 100, 200, 200, 200, 300, 500, 500, 1e3],
        n = t[Math.floor(Math.random() * t.length)],
        a = "Anonymní dárce " + Qe[Math.floor(Math.random() * Qe.length)];
      ((we.have += n),
        (we.donors += 1),
        (Be = n),
        (Ke = Date.now()),
        $e.unshift({ a: n, who: a, t: new Date() }),
        ($e = $e.slice(0, 8)),
        He.unshift("Děkujeme za příspěvek " + n + " Kč – " + a.replace("Anonymní dárce ", "dárce ")),
        (He = He.slice(0, 2)),
        Se(),
        Xe(),
        Fe());
    }
    setTimeout(e, 7e3 + 11e3 * Math.random());
  }, 5e3);
  var Ye = Ce("persona_mode") || "auto",
    et = Ce("persona_stats") || {};
  function tt(e) {
    if (e.persona) return SvgClip.persona(e.persona);
    if ("auto" !== Ye) return SvgClip.persona(Ye);
    var t = e.block || "",
      n = SvgClip.PERSONAS.filter(function (e) {
        return e.blocks.indexOf(t) >= 0;
      })[0];
    if (!n && e.story) {
      var a = o[e.story.cat];
      n = SvgClip.PERSONAS.filter(function (e) {
        return e.blocks.indexOf(a) >= 0;
      })[0];
    }
    return n || SvgClip.PERSONAS[0];
  }
  var nt = null;
  !(function (e) {
    var t = "abcdefgh";
    function n(e, t) {
      return 8 * t + e;
    }
    function a(e) {
      return t[7 & e] + (1 + (e >> 3));
    }
    function r(e) {
      return n(t.indexOf(e[0]), +e[1] - 1);
    }
    var o = "rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1";
    function i(e) {
      for (
        var t = (e || o).trim().split(/\s+/), a = new Array(64).fill(null), i = t[0].split("/"), s = 0;
        s < 8;
        s++
      ) {
        var l = 0;
        for (var u of i[s]) /\d/.test(u) ? (l += +u) : ((a[n(l, 7 - s)] = u), l++);
      }
      ((this.b = a),
        (this.turn = t[1] || "w"),
        (this.castle = t[2] && "-" !== t[2] ? t[2] : ""),
        (this.ep = t[3] && "-" !== t[3] ? r(t[3]) : -1),
        (this.half = +(t[4] || 0)),
        (this.full = +(t[5] || 1)));
    }
    function s(e) {
      return e
        ? (function (e) {
            return e && e === e.toUpperCase();
          })(e)
          ? "w"
          : "b"
        : null;
    }
    ((i.prototype.clone = function () {
      var e = Object.create(i.prototype);
      return (
        (e.b = this.b.slice()),
        (e.turn = this.turn),
        (e.castle = this.castle),
        (e.ep = this.ep),
        (e.half = this.half),
        (e.full = this.full),
        e
      );
    }),
      (i.prototype.fen = function () {
        for (var e = "", t = 7; t >= 0; t--) {
          for (var r = 0, o = 0; o < 8; o++) {
            var i = this.b[n(o, t)];
            i ? (r && ((e += r), (r = 0)), (e += i)) : r++;
          }
          (r && (e += r), t && (e += "/"));
        }
        return (
          e +
          " " +
          this.turn +
          " " +
          (this.castle || "-") +
          " " +
          (this.ep >= 0 ? a(this.ep) : "-") +
          " " +
          this.half +
          " " +
          this.full
        );
      }));
    var l = {
      n: [
        [1, 2],
        [2, 1],
        [2, -1],
        [1, -2],
        [-1, -2],
        [-2, -1],
        [-2, 1],
        [-1, 2],
      ],
      b: [
        [1, 1],
        [1, -1],
        [-1, 1],
        [-1, -1],
      ],
      r: [
        [1, 0],
        [-1, 0],
        [0, 1],
        [0, -1],
      ],
    };
    ((l.q = l.b.concat(l.r)),
      (l.k = l.q),
      (i.prototype.attacked = function (e, t) {
        var a,
          r,
          o,
          i,
          u,
          c = 7 & e,
          d = e >> 3,
          p = this.b,
          v = "w" === t ? -1 : 1;
        for (a = -1; a <= 1; a += 2)
          if (
            ((i = d + v),
            (o = c + a) >= 0 &&
              o < 8 &&
              i >= 0 &&
              i < 8 &&
              (u = p[n(o, i)]) &&
              "p" === u.toLowerCase() &&
              s(u) === t)
          )
            return !0;
        for (r of l.n)
          if (
            ((o = c + r[0]),
            (i = d + r[1]),
            o >= 0 && o < 8 && i >= 0 && i < 8 && (u = p[n(o, i)]) && "n" === u.toLowerCase() && s(u) === t)
          )
            return !0;
        for (r of l.k)
          if (
            ((o = c + r[0]),
            (i = d + r[1]),
            o >= 0 && o < 8 && i >= 0 && i < 8 && (u = p[n(o, i)]) && "k" === u.toLowerCase() && s(u) === t)
          )
            return !0;
        for (r of l.q) {
          ((o = c + r[0]), (i = d + r[1]));
          for (var k = r[0] && r[1]; o >= 0 && o < 8 && i >= 0 && i < 8;) {
            if ((u = p[n(o, i)])) {
              if (s(u) === t) {
                var m = u.toLowerCase();
                if ("q" === m || (k ? "b" === m : "r" === m)) return !0;
              }
              break;
            }
            ((o += r[0]), (i += r[1]));
          }
        }
        return !1;
      }),
      (i.prototype.king = function (e) {
        var t = "w" === e ? "K" : "k";
        return this.b.indexOf(t);
      }),
      (i.prototype.inCheck = function (e) {
        return ((e = e || this.turn), this.attacked(this.king(e), "w" === e ? "b" : "w"));
      }),
      (i.prototype.pseudo = function () {
        var e,
          t,
          a,
          r,
          o,
          i,
          u,
          c,
          d,
          p = [],
          v = this.b,
          k = this.turn,
          m = "w" === k ? "b" : "w";
        for (e = 0; e < 64; e++)
          if ((t = v[e]) && s(t) === k)
            if (((r = 7 & e), (o = e >> 3), "p" !== (a = t.toLowerCase()))) {
              var h = "b" === a || "r" === a || "q" === a;
              for (i of l[a])
                for (u = r + i[0], c = o + i[1]; u >= 0 && u < 8 && c >= 0 && c < 8;) {
                  if (v[(d = n(u, c))]) {
                    s(v[d]) === m && p.push({ from: e, to: d, cap: !0 });
                    break;
                  }
                  if ((p.push({ from: e, to: d }), !h)) break;
                  ((u += i[0]), (c += i[1]));
                }
              if ("k" === a) {
                var f = "w" === k ? 0 : 7,
                  y = "w" === k ? "K" : "k",
                  g = "w" === k ? "Q" : "q";
                e !== n(4, f) ||
                  this.inCheck(k) ||
                  (!(this.castle.indexOf(y) >= 0) ||
                    v[n(5, f)] ||
                    v[n(6, f)] ||
                    this.attacked(n(5, f), m) ||
                    this.attacked(n(6, f), m) ||
                    p.push({ from: e, to: n(6, f), castle: "K" }),
                  !(this.castle.indexOf(g) >= 0) ||
                    v[n(3, f)] ||
                    v[n(2, f)] ||
                    v[n(1, f)] ||
                    this.attacked(n(3, f), m) ||
                    this.attacked(n(2, f), m) ||
                    p.push({ from: e, to: n(2, f), castle: "Q" }));
              }
            } else {
              var b = "w" === k ? 1 : -1,
                z = "w" === k ? 1 : 6,
                j = "w" === k ? 7 : 0,
                w = function (e, t, n) {
                  t >> 3 === j
                    ? "qrbn".split("").forEach(function (a) {
                        p.push({ from: e, to: t, promo: a, cap: n });
                      })
                    : p.push({ from: e, to: t, cap: n });
                };
              v[(d = n(r, o + b))] ||
                (w(e, d, !1),
                o !== z || v[n(r, o + 2 * b)] || p.push({ from: e, to: n(r, o + 2 * b), dbl: !0 }));
              for (var x = -1; x <= 1; x += 2)
                (u = r + x) < 0 ||
                  u > 7 ||
                  (v[(d = n(u, o + b))] && s(v[d]) === m
                    ? w(e, d, !0)
                    : d === this.ep && p.push({ from: e, to: d, cap: !0, ep: !0 }));
            }
        return p;
      }),
      (i.prototype.apply = function (e) {
        var t = this.clone(),
          a = t.b,
          r = a[e.from],
          o = this.turn,
          i = r.toLowerCase();
        if (
          ((a[e.to] = e.promo ? ("w" === o ? e.promo.toUpperCase() : e.promo) : r),
          (a[e.from] = null),
          e.ep && (a[e.to + ("w" === o ? -8 : 8)] = null),
          e.castle)
        ) {
          var s = "w" === o ? 0 : 7;
          "K" === e.castle
            ? ((a[n(5, s)] = a[n(7, s)]), (a[n(7, s)] = null))
            : ((a[n(3, s)] = a[n(0, s)]), (a[n(0, s)] = null));
        }
        var l = function (e) {
          t.castle = t.castle.replace(e, "");
        };
        return (
          "k" === i && ("w" === o ? (l("K"), l("Q")) : (l("k"), l("q"))),
          [
            [0, "Q"],
            [7, "K"],
            [56, "q"],
            [63, "k"],
          ].forEach(function (t) {
            (e.from !== t[0] && e.to !== t[0]) || l(t[1]);
          }),
          (t.ep = e.dbl ? (e.from + e.to) / 2 : -1),
          (t.half = "p" === i || e.cap ? 0 : this.half + 1),
          "b" === o && t.full++,
          (t.turn = "w" === o ? "b" : "w"),
          t
        );
      }),
      (i.prototype.legal = function () {
        var e = this;
        return this.pseudo().filter(function (t) {
          return !e.apply(t).inCheck(e.turn);
        });
      }),
      (i.prototype.san = function (e, n) {
        var r,
          o = this.b[e.from],
          i = o.toLowerCase();
        if (e.castle) r = "K" === e.castle ? "O-O" : "O-O-O";
        else {
          if (((r = "p" === i ? "" : i.toUpperCase()), "p" !== i)) {
            var s = (n || this.legal()).filter(function (t) {
              return t.to === e.to && t.from !== e.from && this.b[t.from] === o;
            }, this);
            if (s.length) {
              var l = s.some(function (t) {
                  return (7 & t.from) == (7 & e.from);
                }),
                u = s.some(function (t) {
                  return t.from >> 3 == e.from >> 3;
                });
              r += l ? (u ? a(e.from) : String(1 + (e.from >> 3))) : t[7 & e.from];
            }
          }
          (e.cap && (r += ("p" === i ? t[7 & e.from] : "") + "x"),
            (r += a(e.to)),
            e.promo && (r += "=" + e.promo.toUpperCase()));
        }
        var c = this.apply(e);
        return (c.inCheck() && (r += c.legal().length ? "+" : "#"), r);
      }),
      (i.prototype.move = function (e) {
        for (
          var t = String(e)
              .replace(/[!?]+$/, "")
              .replace(/0/g, "O")
              .replace(/[+#]$/, "")
              .replace(/e\.p\.$/, ""),
            n = this.legal(),
            r = 0;
          r < n.length;
          r++
        ) {
          var o = this.san(n[r], n).replace(/[+#]$/, "");
          if (o === t || o === t.replace("=", "") || o.replace("=", "") === t) return n[r];
        }
        var i = /^([a-h][1-8])([a-h][1-8])([qrbn])?$/.exec(t);
        return (
          (i &&
            n.filter(function (e) {
              return a(e.from) === i[1] && a(e.to) === i[2] && (!i[3] || e.promo === i[3]);
            })[0]) ||
          null
        );
      }));
    var u = { k: "K", q: "D", r: "V", b: "S", n: "J", p: "" },
      c = { k: "král", q: "dáma", r: "věž", b: "střelec", n: "jezdec", p: "pěšec" };
    e.MiniChess = {
      Pos: i,
      START: o,
      parsePGN: function (e) {
        for (
          var t,
            n = {},
            r = e.replace(/\[(\w+)\s+"([^"]*)"\]/g, function (e, t, a) {
              return ((n[t] = a), "");
            }),
            o = [],
            s = /\{([^}]*)\}|;([^\n]*)|(\$\d+)|(\d+\.(?:\.\.)?)|(1-0|0-1|1\/2-1\/2|\*)|([()])|([^\s{};()]+)/g,
            l = 0;
          (t = s.exec(r));
        )
          if (t[6]) l += "(" === t[6] ? 1 : -1;
          else if (!(l > 0))
            if (null == t[1] && null == t[2])
              t[3] || t[4] || (t[5] ? (n.Result = n.Result || t[5]) : t[7] && o.push({ san: t[7] }));
            else {
              var u = t[1] || t[2],
                c = [];
              (u.replace(/\[%cal ([^\]]*)\]/g, function (e, t) {
                return (
                  t.split(",").forEach(function (e) {
                    var t = { G: "#15803d", R: "#dc2626", B: "#1d4ed8", Y: "#ca8a04" }[(e = e.trim())[0]];
                    t && e.length >= 5 && c.push([e.slice(1, 3), e.slice(3, 5), t]);
                  }),
                  ""
                );
              }),
                c.length && o.length ? (o[o.length - 1].arrows = c) : c.length && (n._arrows = c));
              var d = u.replace(/\[%[^\]]*\]/g, "").trim();
              d && o.length
                ? (o[o.length - 1].comment = ((o[o.length - 1].comment || "") + " " + d).trim())
                : d && (n._intro = d);
            }
        for (var p = new i(n.FEN), v = [], k = 0; k < o.length; k++) {
          var m = p.move(o[k].san);
          if (!m)
            throw new Error(
              "Neplatný tah „" + o[k].san + "“ (" + ("w" === p.turn ? p.full + "." : p.full + "…") + ")",
            );
          var h = p.san(m),
            f = p.apply(m);
          (v.push({
            ply: k + 1,
            num: p.full,
            color: p.turn,
            san: h,
            from: a(m.from),
            to: a(m.to),
            cap: !!m.cap,
            castle: m.castle || null,
            promo: m.promo || null,
            piece: p.b[m.from].toLowerCase(),
            fenBefore: p.fen(),
            fen: f.fen(),
            comment: o[k].comment || "",
            arrows: o[k].arrows || null,
            check: /\+$/.test(h),
            mate: /#$/.test(h),
          }),
            (p = f));
        }
        return { tags: n, moves: v, final: p };
      },
      sanCz: function (e) {
        return e.replace(/[KQRBN]/g, function (e) {
          return u[e.toLowerCase()];
        });
      },
      speakMove: function (e) {
        if (e.castle)
          return (
            ("w" === e.color ? "Bílý" : "Černý") +
            " dělá " +
            ("K" === e.castle ? "malou rošádu" : "velkou rošádu") +
            (e.mate ? " a dává mat" : e.check ? " se šachem" : "") +
            "."
          );
        var t =
          ("w" === e.color ? "Bílý" : "Černý") +
          ": " +
          c[e.piece] +
          " " +
          (e.cap ? "bere na " : "na ") +
          e.to;
        return (
          e.promo &&
            (t += " a proměňuje se v " + { q: "dámu", r: "věž", b: "střelce", n: "jezdce" }[e.promo]),
          t + (e.mate ? " – mat!" : e.check ? " – šach." : ".")
        );
      },
      squareName: a,
      squareIdx: r,
    };
  })("undefined" != typeof window ? window : globalThis);
  var at = [
      {
        id: "italska",
        name: "Italská hra",
        eco: "C53",
        lvl: "začátečníky",
        pgn: "1.e4 {Bílý obsazuje střed a otevírá cestu dámě i střelci. [%cal Ge2e4]} e5 {Černý odpovídá symetricky a také bojuje o střed.} 2.Nf3 {Jezdec se vyvíjí a hned napadá pěšce e5. [%cal Gf3e5]} Nc6 {Černý pěšce kryje a zároveň vyvíjí figuru.} 3.Bc4 {Italská hra: střelec míří na pole f7 – nejslabší místo černé pozice, kryté jen králem. [%cal Gc4f7]} Bc5 {Černý staví střelce zrcadlově a míří na f2. [%cal Gc5f2]} 4.c3 {Bílý připravuje tah d4 a chce postavit silný pěšcový střed. [%cal Gd2d4]} Nf6 {Další vyvinutá figura a útok na pěšce e4.} 5.d4 {Úder do středu – hra se otevírá.} exd4 6.cxd4 {Bílý má teď dva pěšce vedle sebe ve středu.} Bb4+ {Šach střelcem – černý získává čas.} 7.Bd2 {Bílý se kryje a nabízí výměnu střelců.} Bxd2+ 8.Nbxd2 d5 {Černý okamžitě napadá střed. Pravidlo zahájení: bojuj o střed, vyvíjej figury a schovej krále. Pozice je vyrovnaná.}",
      },
      {
        id: "spanelska",
        name: "Španělská hra",
        eco: "C84",
        lvl: "pokročilé",
        pgn: "1.e4 e5 2.Nf3 Nc6 3.Bb5 {Španělská hra – jedno z nejstarších a nejhranějších zahájení. Střelec napadá jezdce, který kryje pěšce e5. [%cal Gb5c6]} a6 {Černý se střelce ptá, kam půjde.} 4.Ba4 {Bílý udržuje tlak na jezdce c6.} Nf6 {Vývin a útok na e4.} 5.O-O {Rošáda: král do bezpečí, věž blíž ke středu.} Be7 {Klidné postavení – zavřená španělská hra.} 6.Re1 {Věž kryje pěšce e4. [%cal Ge1e4]} b5 {Černý zahání střelce a získává prostor na dámském křídle.} 7.Bb3 d6 8.c3 {Bílý připravuje d4 a ústupové pole pro střelce na c2.} O-O {Oba králové jsou v bezpečí. Následuje dlouhý strategický boj, typický pro partie velmistrů.}",
      },
      {
        id: "najdorf",
        name: "Sicilská obrana – Najdorf",
        eco: "B90",
        lvl: "pokročilé",
        pgn: "1.e4 c5 {Sicilská obrana: černý bojuje o pole d4 ze strany a vytváří nesouměrnou pozici. [%cal Gc5d4]} 2.Nf3 d6 3.d4 {Bílý otevírá hru ve středu.} cxd4 4.Nxd4 {Bílý má náskok ve vývinu, černý zase dva středové pěšce proti jednomu.} Nf6 {Útok na e4 nutí bílého pěšce krýt.} 5.Nc3 a6 {Najdorfova varianta. Nenápadný tah: brání figurám bílého v přechodu na b5 a připravuje postup b5. [%cal Ga6b5]}",
      },
      {
        id: "damsky",
        name: "Dámský gambit odmítnutý",
        eco: "D53",
        lvl: "začátečníky",
        pgn: "1.d4 d5 2.c4 {Dámský gambit: bílý nabízí pěšce, aby odlákal černého pěšce ze středu. [%cal Gc4d5]} e6 {Černý gambit odmítá a pevně kryje d5.} 3.Nc3 Nf6 4.Bg5 {Vazba: jezdec f6 nemůže odejít, protože by bílý vzal dámu na d8. [%cal Gg5d8]} Be7 {Černý vazbu ruší.} 5.e3 O-O 6.Nf3 {Klasická pozice: bílý má víc prostoru, černý pevnou obranu. Hraje se od 19. století dodnes.}",
      },
      {
        id: "francouzska",
        name: "Francouzská obrana",
        eco: "C14",
        lvl: "pokročilé",
        pgn: "1.e4 e6 {Francouzská obrana: černý připravuje d5 a staví pevnou hráz.} 2.d4 d5 {Útok na pěšce e4.} 3.Nc3 Nf6 4.Bg5 Be7 5.e5 {Bílý zabírá prostor a zahání jezdce.} Nfd7 6.Bxe7 Qxe7 {Typický obraz: bílý bude útočit na královském křídle, černý podkopávat pěšcový řetěz tahy c5 a f6. [%cal Gc7c5,Gf7f6]}",
      },
      {
        id: "carokann",
        name: "Caro-Kannova obrana",
        eco: "B19",
        lvl: "začátečníky",
        pgn: "1.e4 c6 {Caro-Kannova obrana připravuje d5 a nezavírá dámského střelce. [%cal Gd7d5]} 2.d4 d5 3.Nc3 dxe4 4.Nxe4 Bf5 {Střelec vychází ven ještě před tahem e6 – hlavní myšlenka obrany.} 5.Ng3 {Bílý napadá střelce a získává čas.} Bg6 6.h4 {Hrozí h5 a chycení střelce.} h6 {Černý připravuje střelci ústup na h7.} 7.Nf3 Nd7 {Pevná pozice ceněná pro spolehlivost.}",
      },
      {
        id: "londyn",
        name: "Londýnský systém",
        eco: "D02",
        lvl: "začátečníky",
        pgn: "1.d4 d5 2.Bf4 {Londýnský systém: střelec vychází ještě před e3, aby nezůstal zavřený. [%cal Gc1f4]} Nf6 3.e3 e6 4.Nf3 c5 {Černý útočí na střed ze strany.} 5.c3 {Pevný trojúhelník pěšců c3–d4–e3.} Nc6 6.Nbd2 Bd6 {Černý nabízí výměnu střelců.} 7.Bg3 {Bílý ustupuje a úhlopříčku drží dál. Systém je oblíbený pro jednoduché a pevné plány.}",
      },
      {
        id: "past-f7",
        name: "Rychlý mat na f7 – a jak se mu bránit",
        eco: "C20",
        lvl: "úplné začátečníky",
        pgn: "1.e4 e5 2.Bc4 {Střelec míří na f7. [%cal Gc4f7]} Nc6 3.Qh5 {Dáma i střelec útočí na f7 – hrozí mat! [%cal Rh5f7,Rc4f7]} Nf6 {Chyba! Černý napadl dámu, ale přehlédl hrozbu. Správně bylo 3…g6 nebo 3…De7, které f7 kryjí.} 4.Qxf7# {Mat. Pole f7 kryl jen král. Ponaučení: v každém tahu se nejdřív podívej, co soupeř hrozí.}",
      },
    ],
    rt = [
      {
        id: "opera",
        name: "Operní partie – Paul Morphy, Paříž 1858",
        srcNote: "historická partie z roku 1858 (volné dílo), komentář redakce",
        pgn: '[Event "Paříž, opera"]\n[White "Paul Morphy"]\n[Black "vévoda Karel Brunšvický a hrabě Isouard"]\n[Date "1858"]\n[Result "1-0"]\n1.e4 e5 2.Nf3 d6 3.d4 Bg4 {Vazba jezdce na dámu.} 4.dxe5 Bxf3 5.Qxf3 dxe5 6.Bc4 {Morphy rychle vyvíjí figury a míří na f7.} Nf6 7.Qb3 {Dvojí útok na f7 a b7. [%cal Gb3f7,Gb3b7]} Qe7 8.Nc3 c6 9.Bg5 {Vazba jezdce f6 na dámu.} b5 10.Nxb5 {Oběť jezdce – Morphy otevírá linie proti nevyvinutému soupeři.} cxb5 11.Bxb5+ Nbd7 12.O-O-O {Velká rošáda, věž míří na sloupec d. [%cal Gd1d7]} Rd8 13.Rxd7 {Další oběť – věž za jezdce.} Rxd7 14.Rd1 {Druhá věž přidává tlak na vazbu.} Qe6 15.Bxd7+ Nxd7 16.Qb8+ {Ohromující oběť dámy!} Nxb8 17.Rd8# {Mat věží za podpory střelce g5. Nejslavnější ukázka rychlého vývinu a otevírání linií.}',
      },
    ],
    ot =
      ((Qe = {
        version: 1,
        updated: "2026-11-19",
        sources: [
          {
            id: "ct24-hlavni",
            name: "ČT24 – hlavní zprávy",
            publisher: "Česká televize",
            url: "https://ct24.ceskatelevize.cz/rss/hlavni-zpravy",
            type: "rss",
            category: "zpravy-cr",
            shows: ["zpravy", "den", "tyden"],
            lang: "cs",
            region: "ČR",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 3,
            note: "Veřejnoprávní médium. Adresu kanálu ověří server při importu (kontrola zdroje).",
            owner: "veřejnoprávní",
          },
          {
            id: "irozhlas",
            name: "iROZHLAS – zprávy",
            publisher: "Český rozhlas",
            url: "https://www.irozhlas.cz/rss/irozhlas",
            type: "rss",
            category: "zpravy-cr",
            shows: ["zpravy", "den", "tyden"],
            lang: "cs",
            region: "ČR",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 3,
            note: "",
            owner: "veřejnoprávní",
          },
          {
            id: "ceskenoviny",
            name: "České noviny – zprávy (ČTK)",
            publisher: "ČTK",
            url: "https://www.ceskenoviny.cz/sluzby/rss/zpravy.php",
            type: "rss",
            category: "zpravy-cr",
            shows: ["zpravy", "den"],
            lang: "cs",
            region: "ČR",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 3,
            note: "Agenturní zpravodajství ČTK; plný servis je placený (smlouva s ČTK).",
            owner: "soukromé / ostatní",
          },
          {
            id: "idnes-zpravy",
            name: "iDNES.cz – zprávy",
            publisher: "MAFRA",
            url: "http://servis.idnes.cz/rss.asp?c=zpravodaj",
            type: "rss",
            category: "zpravy-cr",
            shows: ["zpravy"],
            lang: "cs",
            region: "ČR",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 2,
            note: "Ověřeno v katalogu RSS (Feeder), kanál aktivní.",
            owner: "soukromé / ostatní",
          },
          {
            id: "lidovky",
            name: "Lidovky.cz – domov i svět",
            publisher: "MAFRA",
            url: "https://servis.lidovky.cz/rss.aspx",
            type: "rss",
            category: "zpravy-cr",
            shows: ["zpravy"],
            lang: "cs",
            region: "ČR",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 2,
            note: "Ověřeno v katalogu RSS (Feeder), kanál aktivní.",
            owner: "soukromé / ostatní",
          },
          {
            id: "novinky",
            name: "Novinky.cz",
            publisher: "Borgis / Seznam.cz",
            url: "https://www.novinky.cz/rss",
            type: "rss",
            category: "zpravy-cr",
            shows: ["zpravy"],
            lang: "cs",
            region: "ČR",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 2,
            note: "",
            owner: "soukromé / ostatní",
          },
          {
            id: "seznamzpravy",
            name: "Seznam Zprávy",
            publisher: "Seznam.cz",
            url: "https://www.seznamzpravy.cz/rss",
            type: "rss",
            category: "zpravy-cr",
            shows: ["zpravy"],
            lang: "cs",
            region: "ČR",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 2,
            note: "",
            owner: "soukromé / ostatní",
          },
          {
            id: "aktualne",
            name: "Aktuálně.cz – zprávy",
            publisher: "Economia",
            url: "https://zpravy.aktualne.cz/rss/",
            type: "rss",
            category: "zpravy-cr",
            shows: ["zpravy"],
            lang: "cs",
            region: "ČR",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 2,
            note: "Web uvádí odkaz RSS v patičce.",
            owner: "soukromé / ostatní",
          },
          {
            id: "denikn",
            name: "Deník N",
            publisher: "N media",
            url: "https://denikn.cz/feed/",
            type: "rss",
            category: "zpravy-cr",
            shows: ["zpravy", "tyden"],
            lang: "cs",
            region: "ČR",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 2,
            note: "Část obsahu za předplatným – používat jen titulek a perex.",
            owner: "soukromé / ostatní",
          },
          {
            id: "rpi-cz",
            name: "Radio Prague International – česky",
            publisher: "Český rozhlas",
            url: "https://english.radio.cz/rcz-rss/cz",
            type: "rss",
            category: "zpravy-cr",
            shows: ["zpravy", "zahranici"],
            lang: "cs",
            region: "ČR",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 3,
            note: "Mezinárodní vysílání ČRo; existují i verze en, de, fr, es, ru, uk.",
            owner: "veřejnoprávní",
          },
          {
            id: "rpi-en",
            name: "Radio Prague International – English",
            publisher: "Český rozhlas",
            url: "https://english.radio.cz/rcz-rss/en",
            type: "rss",
            category: "zpravy-cr",
            shows: ["zpravy"],
            lang: "en",
            region: "svět",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 3,
            note: "",
            owner: "veřejnoprávní",
          },
          {
            id: "liberecky-zpravy",
            name: "Liberecký deník – zprávy",
            publisher: "VLTAVA LABE MEDIA",
            url: "https://liberecky.denik.cz/rss/zpravy.xml",
            type: "rss",
            category: "region",
            shows: ["region", "den"],
            lang: "cs",
            region: "Liberecký kraj",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 2,
            note: "Adresy regionálních Deníků mají jednotný vzor /rss/zpravy.xml (ověřeno u jiných titulů).",
            owner: "soukromé / ostatní",
          },
          {
            id: "jablonecky-zpravy",
            name: "Jablonecký deník – zprávy",
            publisher: "VLTAVA LABE MEDIA",
            url: "https://jablonecky.denik.cz/rss/zpravy.xml",
            type: "rss",
            category: "region",
            shows: ["region", "den"],
            lang: "cs",
            region: "Liberecký kraj",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 2,
            note: "Adresy regionálních Deníků mají jednotný vzor /rss/zpravy.xml (ověřeno u jiných titulů).",
            owner: "soukromé / ostatní",
          },
          {
            id: "ceskolipsky-zpravy",
            name: "Českolipský deník – zprávy",
            publisher: "VLTAVA LABE MEDIA",
            url: "https://ceskolipsky.denik.cz/rss/zpravy.xml",
            type: "rss",
            category: "region",
            shows: ["region", "den"],
            lang: "cs",
            region: "Liberecký kraj",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 2,
            note: "Adresy regionálních Deníků mají jednotný vzor /rss/zpravy.xml (ověřeno u jiných titulů).",
            owner: "soukromé / ostatní",
          },
          {
            id: "semilsky-zpravy",
            name: "Semilský deník – zprávy",
            publisher: "VLTAVA LABE MEDIA",
            url: "https://semilsky.denik.cz/rss/zpravy.xml",
            type: "rss",
            category: "region",
            shows: ["region", "den"],
            lang: "cs",
            region: "Liberecký kraj",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 2,
            note: "Adresy regionálních Deníků mají jednotný vzor /rss/zpravy.xml (ověřeno u jiných titulů).",
            owner: "soukromé / ostatní",
          },
          {
            id: "liberecky-sport",
            name: "Liberecký deník – sport",
            publisher: "VLTAVA LABE MEDIA",
            url: "https://liberecky.denik.cz/rss/sport.xml",
            type: "rss",
            category: "sport",
            shows: ["sport", "extraliga"],
            lang: "cs",
            region: "Liberecký kraj",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 2,
            note: "",
            owner: "soukromé / ostatní",
          },
          {
            id: "idnes-liberec",
            name: "iDNES.cz – Liberec",
            publisher: "MAFRA",
            url: "http://servis.idnes.cz/rss.asp?c=liberec",
            type: "rss",
            category: "region",
            shows: ["region"],
            lang: "cs",
            region: "Liberecký kraj",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 2,
            note: "",
            owner: "soukromé / ostatní",
          },
          {
            id: "kraj-lbc",
            name: "Liberecký kraj – aktuality",
            publisher: "Krajský úřad Libereckého kraje",
            url: "https://www.kraj-lbc.cz/",
            type: "web",
            category: "region",
            shows: ["region", "charita"],
            lang: "cs",
            region: "Liberecký kraj",
            license: "Úřední informace; uvádět zdroj.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 3,
            note: "Najít RSS na webu kraje, jinak sledovat stránku aktualit.",
            owner: "úřad / instituce",
          },
          {
            id: "mesto-liberec",
            name: "Statutární město Liberec – zprávy",
            publisher: "Magistrát města Liberec",
            url: "https://www.liberec.cz/",
            type: "web",
            category: "region",
            shows: ["region"],
            lang: "cs",
            region: "Liberec",
            license: "Úřední informace; uvádět zdroj.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 3,
            note: "",
            owner: "úřad / instituce",
          },
          {
            id: "uv-gov",
            name: "Úřad vlády ČR – RSS kanály",
            publisher: "Úřad vlády ČR",
            url: "https://uv.gov.cz/en/urad-vlady/rss/the-rss-channel-of-the-office-of-the-government-of-the-czech-republic-22552/",
            type: "web",
            category: "instituce",
            shows: ["den", "tyden", "ombudsman"],
            lang: "cs",
            region: "ČR",
            license: "Úřední informace; uvádět zdroj.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 3,
            note: "Stránka se seznamem kanálů úřadu vlády.",
            owner: "úřad / instituce",
          },
          {
            id: "mfcr",
            name: "Ministerstvo financí – RSS",
            publisher: "Ministerstvo financí ČR",
            url: "https://www.mfcr.cz/en/rss",
            type: "web",
            category: "ekonomika",
            shows: ["ekonomika"],
            lang: "cs",
            region: "ČR",
            license: "Úřední informace; uvádět zdroj.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 3,
            note: "Stránka se seznamem kanálů ministerstva.",
            owner: "úřad / instituce",
          },
          {
            id: "sukl",
            name: "SÚKL – novinky",
            publisher: "Státní ústav pro kontrolu léčiv",
            url: "https://sukl.gov.cz/en/feed/",
            type: "rss",
            category: "zdravi",
            shows: ["zdravi"],
            lang: "en",
            region: "svět",
            license: "Úřední informace; uvádět zdroj.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 3,
            note: "Ověřena anglická verze; česká pravděpodobně https://sukl.gov.cz/feed/.",
            owner: "úřad / instituce",
          },
          {
            id: "ombudsman",
            name: "Veřejný ochránce práv – tiskové zprávy",
            publisher: "Kancelář veřejného ochránce práv",
            url: "https://www.ochrance.cz/",
            type: "web",
            category: "instituce",
            shows: ["ombudsman"],
            lang: "cs",
            region: "ČR",
            license: "Úřední informace; uvádět zdroj.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 3,
            note: "Stanoviska také v Evidenci stanovisek ochránce (eso.ochrance.cz). RSS ověřit na webu.",
            owner: "úřad / instituce",
          },
          {
            id: "ombudsman-eso",
            name: "Evidence stanovisek ochránce (ESO)",
            publisher: "Kancelář veřejného ochránce práv",
            url: "https://eso.ochrance.cz/",
            type: "web",
            category: "instituce",
            shows: ["ombudsman"],
            lang: "cs",
            region: "ČR",
            license: "Úřední informace; uvádět zdroj.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 3,
            note: "",
            owner: "úřad / instituce",
          },
          {
            id: "psp",
            name: "Poslanecká sněmovna – aktuality",
            publisher: "PSP ČR",
            url: "https://www.psp.cz/",
            type: "web",
            category: "instituce",
            shows: ["den", "tyden"],
            lang: "cs",
            region: "ČR",
            license: "Úřední informace; uvádět zdroj.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 3,
            note: "",
            owner: "úřad / instituce",
          },
          {
            id: "chmu-cap",
            name: "ČHMÚ – výstrahy (CAP XML)",
            publisher: "Český hydrometeorologický ústav",
            url: "http://portal.chmi.cz/files/portal/docs/meteo/om/bulletiny/XOCZ50_OKPR.xml",
            type: "cap",
            category: "pocasi",
            shows: ["pocasi", "breaking"],
            lang: "cs",
            region: "ČR",
            license:
              "Výstrahy ČHMÚ přebírat beze změny obsahu a s uvedením ČHMÚ (jediný oficiální vydavatel výstrah).",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 5,
            trust: 3,
            note: "Adresa z registru výstražných autorit WMO. Formát CAP 1.2, dokumentace na opendata.chmi.cz. Spouští červenou lištu MIMOŘÁDNĚ.",
            owner: "úřad / instituce",
          },
          {
            id: "chmu-opendata",
            name: "ČHMÚ – otevřená data (výstrahy, předpovědi)",
            publisher: "Český hydrometeorologický ústav",
            url: "https://opendata.chmi.cz/meteorology/weather/alerts/",
            type: "download",
            category: "pocasi",
            shows: ["pocasi"],
            lang: "cs",
            region: "ČR",
            license: "Otevřená data ČHMÚ; uvádět zdroj.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 10,
            trust: 3,
            note: "Adresář s výstrahami a dokumentací CAP.",
            owner: "úřad / instituce",
          },
          {
            id: "open-meteo",
            name: "Open-Meteo – předpověď (API)",
            publisher: "Open-Meteo.com",
            url: "https://api.open-meteo.com/v1/forecast",
            type: "api",
            category: "pocasi",
            shows: ["pocasi"],
            lang: "cs",
            region: "ČR",
            license:
              "CC BY 4.0 – uvádět „Data: Open-Meteo.com“. Bezplatně pro nekomerční užití, pro komerční provoz placený tarif.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 60,
            trust: 2,
            note: "Používá pořad Předpověď počasí (denní maxima/minima, srážky, vítr, kód počasí).",
            owner: "soukromé / ostatní",
          },
          {
            id: "bbc-world",
            name: "BBC News – World",
            publisher: "BBC",
            url: "https://feeds.bbci.co.uk/news/world/rss.xml",
            type: "rss",
            category: "svet",
            shows: ["zahranici", "tyden"],
            lang: "en",
            region: "Velká Británie",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 3,
            note: "Cizojazyčný – automatický překlad (Argos/LibreTranslate) a štítek „strojový překlad“.",
            owner: "veřejnoprávní",
          },
          {
            id: "dw-en",
            name: "DW – all news (EN)",
            publisher: "Deutsche Welle",
            url: "https://rss.dw.com/rdf/rss-en-all",
            type: "rss",
            category: "svet",
            shows: ["zahranici"],
            lang: "en",
            region: "Německo",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 3,
            note: "",
            owner: "veřejnoprávní",
          },
          {
            id: "guardian-world",
            name: "The Guardian – World",
            publisher: "Guardian News & Media",
            url: "https://www.theguardian.com/world/rss",
            type: "rss",
            category: "svet",
            shows: ["zahranici"],
            lang: "en",
            region: "Velká Británie",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 2,
            note: "",
            owner: "soukromé / ostatní",
          },
          {
            id: "reuters-gn",
            name: "Reuters (přes Google News)",
            publisher: "Reuters / Google News",
            url: "https://news.google.com/rss/search?q=when:24h+site:reuters.com&ceid=US:en&hl=en-US&gl=US",
            type: "rss",
            category: "svet",
            shows: ["zahranici"],
            lang: "en",
            region: "Velká Británie",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 2,
            note: "Agregátor Google News; ověřeno v seznamu funkčních kanálů (Feeder, září 2026).",
            owner: "soukromé / ostatní",
          },
          {
            id: "spiegel-int",
            name: "Der Spiegel International",
            publisher: "Der Spiegel",
            url: "https://www.spiegel.de/international/index.rss",
            type: "rss",
            category: "svet",
            shows: ["zahranici"],
            lang: "en",
            region: "Německo",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 2,
            note: "",
            owner: "soukromé / ostatní",
          },
          {
            id: "ec-press",
            name: "Evropská komise – tiskové zprávy",
            publisher: "Evropská komise",
            url: "https://ec.europa.eu/commission/presscorner/home/cs",
            type: "web",
            category: "svet",
            shows: ["zahranici", "tyden"],
            lang: "cs",
            region: "Evropa",
            license: "Obsah EU – opakované užití povoleno s uvedením zdroje.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 3,
            note: "",
            owner: "soukromé / ostatní",
          },
          {
            id: "cnb",
            name: "ČNB – tiskové zprávy",
            publisher: "Česká národní banka",
            url: "https://www.cnb.cz/",
            type: "web",
            category: "ekonomika",
            shows: ["ekonomika"],
            lang: "cs",
            region: "ČR",
            license: "Úřední informace; uvádět zdroj.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 3,
            note: "Kurzy devizového trhu jsou dostupné i jako denní textový soubor (ověřit adresu).",
            owner: "úřad / instituce",
          },
          {
            id: "csu",
            name: "ČSÚ – rychlé informace",
            publisher: "Český statistický úřad",
            url: "https://csu.gov.cz/",
            type: "web",
            category: "ekonomika",
            shows: ["ekonomika", "tyden"],
            lang: "cs",
            region: "ČR",
            license: "Statistická data; uvádět zdroj.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 3,
            note: "",
            owner: "úřad / instituce",
          },
          {
            id: "ct-art",
            name: "ČT art / kultura",
            publisher: "Česká televize",
            url: "https://ct24.ceskatelevize.cz/kultura",
            type: "web",
            category: "kultura",
            shows: ["kultura"],
            lang: "cs",
            region: "ČR",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 3,
            note: "",
            owner: "veřejnoprávní",
          },
          {
            id: "vltava",
            name: "ČRo Vltava",
            publisher: "Český rozhlas",
            url: "https://vltava.rozhlas.cz/",
            type: "web",
            category: "kultura",
            shows: ["kultura", "vtentoden"],
            lang: "cs",
            region: "ČR",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 3,
            note: "",
            owner: "veřejnoprávní",
          },
          {
            id: "ct-sport",
            name: "ČT sport – zprávy",
            publisher: "Česká televize",
            url: "https://sport.ceskatelevize.cz/",
            type: "web",
            category: "sport",
            shows: ["sport", "extraliga", "nhl"],
            lang: "cs",
            region: "ČR",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 3,
            note: "ČT sport má RSS kanál (dostupný i přes rss-parrot); adresu ověřit.",
            owner: "veřejnoprávní",
          },
          {
            id: "hokej-cz",
            name: "hokej.cz – Tipsport extraliga",
            publisher: "Český svaz ledního hokeje",
            url: "https://www.hokej.cz/",
            type: "web",
            category: "sport",
            shows: ["extraliga", "hrac"],
            lang: "cs",
            region: "ČR",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 3,
            note: "Oficiální web extraligy a reprezentace (soupisky pro pořad Hráč reprezentace).",
            owner: "soukromé / ostatní",
          },
          {
            id: "ceskenoviny-hokej",
            name: "České noviny – hokej",
            publisher: "ČTK",
            url: "https://www.ceskenoviny.cz/hokej/",
            type: "web",
            category: "sport",
            shows: ["extraliga", "nhl"],
            lang: "cs",
            region: "ČR",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 3,
            note: "Rubrika s extraligou i NHL (Češi v zámoří).",
            owner: "soukromé / ostatní",
          },
          {
            id: "nhl",
            name: "NHL.com – news",
            publisher: "NHL",
            url: "https://www.nhl.com/news",
            type: "web",
            category: "sport",
            shows: ["nhl"],
            lang: "en",
            region: "svět",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 2,
            note: "",
            owner: "soukromé / ostatní",
          },
          {
            id: "lichess-db",
            name: "Lichess Open Database – partie (PGN)",
            publisher: "Lichess.org",
            url: "https://database.lichess.org/",
            type: "download",
            category: "sachy",
            shows: ["sachskola", "turnaj"],
            lang: "en",
            region: "svět",
            license: "CC0 – volné užití bez omezení.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 43200,
            trust: 3,
            note: "Měsíční exporty všech hodnocených partií; zdroj pro Šachovou školu.",
            owner: "soukromé / ostatní",
          },
          {
            id: "lichess-puzzles",
            name: "Lichess – databáze úloh (CSV)",
            publisher: "Lichess.org",
            url: "https://database.lichess.org/lichess_db_puzzle.csv.zst",
            type: "download",
            category: "sachy",
            shows: ["sachskola"],
            lang: "en",
            region: "svět",
            license: "CC0 – volné užití bez omezení.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 43200,
            trust: 3,
            note: "Přes 6 milionů úloh s tématy; úloha dne do Šachového deníku.",
            owner: "soukromé / ostatní",
          },
          {
            id: "lichess-broadcast",
            name: "Lichess – přenosy turnajů (API)",
            publisher: "Lichess.org",
            url: "https://lichess.org/api#tag/Broadcasts",
            type: "api",
            category: "sachy",
            shows: ["sachy", "turnaj"],
            lang: "en",
            region: "svět",
            license: "Veřejné API; partie z turnajů jsou fakta (tahy), uvádět zdroj.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 5,
            trust: 3,
            note: "Živé partie světových turnajů – Souhrn turnaje, Šachový deník.",
            owner: "soukromé / ostatní",
          },
          {
            id: "lichess-blog",
            name: "Lichess – blog",
            publisher: "Lichess.org",
            url: "https://lichess.org/blog.atom",
            type: "atom",
            category: "sachy",
            shows: ["sachy"],
            lang: "en",
            region: "svět",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 2,
            note: "",
            owner: "soukromé / ostatní",
          },
          {
            id: "fide-ratings",
            name: "FIDE – ratingové listiny",
            publisher: "FIDE",
            url: "https://ratings.fide.com/download_lists.phtml",
            type: "download",
            category: "sachy",
            shows: ["sachy", "turnaj"],
            lang: "en",
            region: "svět",
            license: "Veřejné ratingové listiny FIDE; uvádět zdroj.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 43200,
            trust: 3,
            note: "",
            owner: "soukromé / ostatní",
          },
          {
            id: "fide-news",
            name: "FIDE – novinky",
            publisher: "FIDE",
            url: "https://www.fide.com/",
            type: "web",
            category: "sachy",
            shows: ["sachy"],
            lang: "en",
            region: "svět",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 3,
            note: "",
            owner: "soukromé / ostatní",
          },
          {
            id: "chess-cz",
            name: "Šachový svaz ČR",
            publisher: "Šachový svaz ČR",
            url: "https://www.chess.cz/",
            type: "web",
            category: "sachy",
            shows: ["sachy", "turnaj"],
            lang: "cs",
            region: "svět",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 3,
            note: "",
            owner: "soukromé / ostatní",
          },
          {
            id: "charita-cz",
            name: "Charita Česká republika",
            publisher: "Charita ČR",
            url: "https://www.charita.cz/",
            type: "web",
            category: "charita",
            shows: ["charita"],
            lang: "cs",
            region: "ČR",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 3,
            note: "",
            owner: "soukromé / ostatní",
          },
          {
            id: "clovekvtisni",
            name: "Člověk v tísni – zprávy",
            publisher: "Člověk v tísni",
            url: "https://www.clovekvtisni.cz/",
            type: "web",
            category: "charita",
            shows: ["charita"],
            lang: "cs",
            region: "ČR",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 3,
            note: "",
            owner: "soukromé / ostatní",
          },
          {
            id: "darujme",
            name: "Darujme.cz – sbírky",
            publisher: "Nadace VIA",
            url: "https://www.darujme.cz/",
            type: "web",
            category: "charita",
            shows: ["charita"],
            lang: "cs",
            region: "ČR",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 2,
            note: "Přehled veřejných sbírek; ověřit podmínky převzetí dat.",
            owner: "soukromé / ostatní",
          },
          {
            id: "wiki-dny",
            name: "Wikipedie – události dne (V tento den)",
            publisher: "Wikimedia",
            url: "https://cs.wikipedia.org/wiki/19._listopad",
            type: "web",
            category: "historie",
            shows: ["vtentoden"],
            lang: "cs",
            region: "ČR",
            license: "CC BY-SA 4.0 – uvádět Wikipedii a licenci; redakce každý záznam ověří.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 2,
            note: "Stránka každého dne (např. 19. listopad) má sekci Události.",
            owner: "soukromé / ostatní",
          },
          {
            id: "ap-gn",
            name: "AP – Associated Press (přes Google News)",
            publisher: "AP / Google News",
            url: "https://news.google.com/rss/search?q=when:24h+site:apnews.com&hl=en-US&gl=US&ceid=US:en",
            type: "rss",
            category: "svet",
            shows: ["zahranici", "tyden"],
            lang: "en",
            region: "USA",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 3,
            note: "AP nemá oficiální RSS; stejný vzor jako ověřený kanál Reuters přes Google News. Cizojazyčné – automatický překlad do češtiny a štítek „strojový překlad“.",
            owner: "soukromé",
          },
          {
            id: "npr-news",
            name: "NPR – News",
            publisher: "National Public Radio",
            url: "https://www.npr.org/rss/rss.php?id=1001",
            type: "rss",
            category: "svet",
            shows: ["zahranici"],
            lang: "en",
            region: "USA",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 3,
            note: "",
            owner: "veřejnoprávní",
          },
          {
            id: "wapo-world",
            name: "The Washington Post – World",
            publisher: "The Washington Post",
            url: "http://feeds.washingtonpost.com/rss/world",
            type: "rss",
            category: "svet",
            shows: ["zahranici"],
            lang: "en",
            region: "USA",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 2,
            note: "Část článků za předplatným – jen titulek a perex.",
            owner: "soukromé",
          },
          {
            id: "politico",
            name: "POLITICO – Top Stories",
            publisher: "POLITICO",
            url: "https://www.politico.com/rss/politicopicks.xml",
            type: "rss",
            category: "svet",
            shows: ["zahranici", "tyden"],
            lang: "en",
            region: "USA",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 2,
            note: "",
            owner: "soukromé",
          },
          {
            id: "bloomberg",
            name: "Bloomberg – vše",
            publisher: "Bloomberg L.P.",
            url: "https://www.bloomberg.com/feeds/news.rss",
            type: "rss",
            category: "ekonomika",
            shows: ["ekonomika", "tyden"],
            lang: "en",
            region: "USA",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 3,
            note: "Oficiální kanál; obsah za předplatným, přebíráme jen titulky.",
            owner: "soukromé",
          },
          {
            id: "bloomberg-markets",
            name: "Bloomberg – Markets",
            publisher: "Bloomberg L.P.",
            url: "https://www.bloomberg.com/feeds/markets/news.rss",
            type: "rss",
            category: "ekonomika",
            shows: ["ekonomika"],
            lang: "en",
            region: "USA",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 3,
            note: "",
            owner: "soukromé",
          },
          {
            id: "bloomberg-econ",
            name: "Bloomberg – Economics",
            publisher: "Bloomberg L.P.",
            url: "https://www.bloomberg.com/feeds/economics/news.rss",
            type: "rss",
            category: "ekonomika",
            shows: ["ekonomika"],
            lang: "en",
            region: "USA",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 3,
            note: "",
            owner: "soukromé",
          },
          {
            id: "nasdaq-markets",
            name: "Nasdaq – Markets",
            publisher: "Nasdaq",
            url: "https://www.nasdaq.com/feed/rssoutbound?category=Markets",
            type: "rss",
            category: "ekonomika",
            shows: ["ekonomika"],
            lang: "en",
            region: "USA",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 2,
            note: "",
            owner: "soukromé",
          },
          {
            id: "nasdaq-stocks",
            name: "Nasdaq – Stocks",
            publisher: "Nasdaq",
            url: "https://www.nasdaq.com/feed/rssoutbound?category=Stocks",
            type: "rss",
            category: "ekonomika",
            shows: ["ekonomika"],
            lang: "en",
            region: "USA",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 2,
            note: "",
            owner: "soukromé",
          },
          {
            id: "nasdaq-earnings",
            name: "Nasdaq – Earnings (hospodářské výsledky)",
            publisher: "Nasdaq",
            url: "https://www.nasdaq.com/feed/rssoutbound?category=Earnings",
            type: "rss",
            category: "ekonomika",
            shows: ["ekonomika"],
            lang: "en",
            region: "USA",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 2,
            note: "",
            owner: "soukromé",
          },
          {
            id: "nasdaq-commod",
            name: "Nasdaq – Commodities (komodity)",
            publisher: "Nasdaq",
            url: "https://www.nasdaq.com/feed/rssoutbound?category=Commodities",
            type: "rss",
            category: "ekonomika",
            shows: ["ekonomika"],
            lang: "en",
            region: "USA",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 2,
            note: "",
            owner: "soukromé",
          },
          {
            id: "cnbc-top",
            name: "CNBC – Top News",
            publisher: "CNBC",
            url: "https://www.cnbc.com/id/100003114/device/rss/rss.html",
            type: "rss",
            category: "ekonomika",
            shows: ["ekonomika"],
            lang: "en",
            region: "USA",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 2,
            note: "",
            owner: "soukromé",
          },
          {
            id: "cnbc-business",
            name: "CNBC – Business",
            publisher: "CNBC",
            url: "https://www.cnbc.com/id/10001147/device/rss/rss.html",
            type: "rss",
            category: "ekonomika",
            shows: ["ekonomika"],
            lang: "en",
            region: "USA",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 2,
            note: "",
            owner: "soukromé",
          },
          {
            id: "ft",
            name: "Financial Times – mezinárodní",
            publisher: "Financial Times",
            url: "https://www.ft.com/?format=rss",
            type: "rss",
            category: "ekonomika",
            shows: ["ekonomika", "tyden"],
            lang: "en",
            region: "Velká Británie",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 2,
            note: "Za předplatným – jen titulky.",
            owner: "soukromé",
          },
          {
            id: "economist-business",
            name: "The Economist – Business",
            publisher: "The Economist",
            url: "https://www.economist.com/business/rss.xml",
            type: "rss",
            category: "ekonomika",
            shows: ["ekonomika"],
            lang: "en",
            region: "Velká Británie",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 2,
            note: "",
            owner: "soukromé",
          },
          {
            id: "espn",
            name: "ESPN – Top",
            publisher: "ESPN",
            url: "http://www.espn.com/espn/rss/news",
            type: "rss",
            category: "sport",
            shows: ["sport", "nhl"],
            lang: "en",
            region: "USA",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 2,
            note: "",
            owner: "soukromé",
          },
          {
            id: "bbc-sport",
            name: "BBC Sport",
            publisher: "BBC",
            url: "https://feeds.bbci.co.uk/sport/rss.xml",
            type: "rss",
            category: "sport",
            shows: ["sport"],
            lang: "en",
            region: "Velká Británie",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 3,
            note: "",
            owner: "veřejnoprávní",
          },
          {
            id: "nhk-sport",
            name: "NHK – sport",
            publisher: "NHK",
            url: "https://www.nhk.or.jp/rss/news/cat7.xml",
            type: "rss",
            category: "sport",
            shows: ["sport"],
            lang: "ja",
            region: "Japonsko",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 3,
            note: "",
            owner: "veřejnoprávní",
          },
          {
            id: "euronews",
            name: "Euronews – nejnovější",
            publisher: "Euronews",
            url: "https://www.euronews.com/rss",
            type: "rss",
            category: "svet",
            shows: ["zahranici", "tyden"],
            lang: "en",
            region: "Evropa",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 2,
            note: "Existují i jazykové mutace (de, fr, ru…).",
            owner: "soukromé",
          },
          {
            id: "france24-en",
            name: "France 24 – hlavní zprávy (EN)",
            publisher: "France Médias Monde",
            url: "http://www.france24.com/en/top-stories/rss",
            type: "rss",
            category: "svet",
            shows: ["zahranici"],
            lang: "en",
            region: "Francie",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 3,
            note: "",
            owner: "veřejnoprávní",
          },
          {
            id: "france24-europe",
            name: "France 24 – Evropa",
            publisher: "France Médias Monde",
            url: "https://www.france24.com/en/europe/rss",
            type: "rss",
            category: "svet",
            shows: ["zahranici"],
            lang: "en",
            region: "Francie",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 3,
            note: "",
            owner: "veřejnoprávní",
          },
          {
            id: "dw-ru",
            name: "DW – rusky",
            publisher: "Deutsche Welle",
            url: "https://rss.dw.com/rdf/rss-ru-top",
            type: "rss",
            category: "svet",
            shows: ["zahranici"],
            lang: "ru",
            region: "Německo",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 3,
            note: "Nezávislé zpravodajství v ruštině pro diváky z postsovětského prostoru. Cizojazyčné – automatický překlad do češtiny a štítek „strojový překlad“.",
            owner: "veřejnoprávní",
          },
          {
            id: "kyivindependent",
            name: "The Kyiv Independent",
            publisher: "The Kyiv Independent",
            url: "https://kyivindependent.com/feed/rss/",
            type: "rss",
            category: "svet",
            shows: ["zahranici"],
            lang: "en",
            region: "Ukrajina",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 3,
            note: "",
            owner: "soukromé",
          },
          {
            id: "ukrinform-econ",
            name: "Ukrinform – ekonomika",
            publisher: "Ukrinform (státní agentura Ukrajiny)",
            url: "https://www.ukrinform.net/rss/rubric-economy",
            type: "rss",
            category: "svet",
            shows: ["zahranici", "ekonomika"],
            lang: "en",
            region: "Ukrajina",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 2,
            note: "Státní agentura – štítek zdroje vždy zobrazit; u válečných tvrzení uvádět i druhou stranu a nezávislé ověření.",
            owner: "státní / vládou řízené",
          },
          {
            id: "pravda-ua",
            name: "Ukrajinska pravda",
            publisher: "Ukrajinska pravda",
            url: "https://www.pravda.com.ua/rss",
            type: "rss",
            category: "svet",
            shows: ["zahranici"],
            lang: "uk",
            region: "Ukrajina",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 2,
            note: "",
            owner: "soukromé",
          },
          {
            id: "interfax-ua",
            name: "Interfax-Ukraine",
            publisher: "Interfax-Ukraine",
            url: "https://en.interfax.com.ua/news/last.rss",
            type: "rss",
            category: "svet",
            shows: ["zahranici"],
            lang: "en",
            region: "Ukrajina",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 2,
            note: "",
            owner: "soukromé",
          },
          {
            id: "meduza-ru",
            name: "Meduza – rusky",
            publisher: "Meduza (exilová redakce, Riga)",
            url: "https://meduza.io/rss/all",
            type: "rss",
            category: "svet",
            shows: ["zahranici"],
            lang: "ru",
            region: "Rusko",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 3,
            note: "Nezávislé ruské médium v exilu. Cizojazyčné – automatický překlad do češtiny a štítek „strojový překlad“.",
            owner: "soukromé",
          },
          {
            id: "meduza-en",
            name: "Meduza – English",
            publisher: "Meduza (exilová redakce, Riga)",
            url: "https://meduza.io/rss/en/all",
            type: "rss",
            category: "svet",
            shows: ["zahranici"],
            lang: "en",
            region: "Rusko",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 3,
            note: "",
            owner: "soukromé",
          },
          {
            id: "kommersant",
            name: "Kommersant – novinky",
            publisher: "Kommersant",
            url: "https://www.kommersant.ru/RSS/news.xml",
            type: "rss",
            category: "svet",
            shows: ["zahranici", "ekonomika"],
            lang: "ru",
            region: "Rusko",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 1,
            note: "Vychází v Rusku pod válečnou cenzurou – každou zprávu označit „zdroj podléhá cenzuře“ a nepřebírat bez ověření.",
            owner: "soukromé",
          },
          {
            id: "vedomosti",
            name: "Vedomosti – novinky",
            publisher: "Vedomosti",
            url: "https://vedomosti.ru/rss/news",
            type: "rss",
            category: "ekonomika",
            shows: ["ekonomika"],
            lang: "ru",
            region: "Rusko",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 1,
            note: "Vychází v Rusku pod válečnou cenzurou – vhodné hlavně pro ekonomická data.",
            owner: "soukromé",
          },
          {
            id: "tass",
            name: "TASS",
            publisher: "TASS (státní agentura Ruska)",
            url: "https://tass.ru/rss/v2.xml",
            type: "rss",
            category: "svet",
            shows: ["zahranici"],
            lang: "ru",
            region: "Rusko",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 1,
            note: "Státní agentura. Jen jako doklad „co tvrdí ruská vláda“, vždy se štítkem PROPAGACE/STÁTNÍ MÉDIUM a s protistranou. Před použitím ověřit aktuální sankční seznam EU. Nikdy se nezapíná automaticky.",
            owner: "státní / vládou řízené",
          },
          {
            id: "zakaz-rt",
            name: "RT (Russia Today) – ZAKÁZÁNO v EU",
            publisher: "—",
            url: "—",
            type: "blok",
            category: "blokovano",
            shows: [],
            lang: "ru",
            region: "Rusko",
            license:
              "Sankce EU: zákaz šíření obsahu v Unii. Nepřebírat, nevysílat, neodkazovat jako zdroj zpráv.",
            status: "zakazano",
            verified: "",
            refresh_min: 0,
            trust: 0,
            note: "Rada EU zakázala šíření v EU (RT a Sputnik 2022; RIA Novosti, Izvestija, Rossijskaja gazeta a Voice of Europe 2024). Portál tyto domény při importu odmítne.",
            owner: "státní / vládou řízené",
          },
          {
            id: "zakaz-sputnik",
            name: "Sputnik – ZAKÁZÁNO v EU",
            publisher: "—",
            url: "—",
            type: "blok",
            category: "blokovano",
            shows: [],
            lang: "ru",
            region: "Rusko",
            license:
              "Sankce EU: zákaz šíření obsahu v Unii. Nepřebírat, nevysílat, neodkazovat jako zdroj zpráv.",
            status: "zakazano",
            verified: "",
            refresh_min: 0,
            trust: 0,
            note: "Rada EU zakázala šíření v EU (RT a Sputnik 2022; RIA Novosti, Izvestija, Rossijskaja gazeta a Voice of Europe 2024). Portál tyto domény při importu odmítne.",
            owner: "státní / vládou řízené",
          },
          {
            id: "zakaz-ria",
            name: "RIA Novosti – ZAKÁZÁNO v EU",
            publisher: "—",
            url: "—",
            type: "blok",
            category: "blokovano",
            shows: [],
            lang: "ru",
            region: "Rusko",
            license:
              "Sankce EU: zákaz šíření obsahu v Unii. Nepřebírat, nevysílat, neodkazovat jako zdroj zpráv.",
            status: "zakazano",
            verified: "",
            refresh_min: 0,
            trust: 0,
            note: "Rada EU zakázala šíření v EU (RT a Sputnik 2022; RIA Novosti, Izvestija, Rossijskaja gazeta a Voice of Europe 2024). Portál tyto domény při importu odmítne.",
            owner: "státní / vládou řízené",
          },
          {
            id: "zakaz-izvestia",
            name: "Izvestija – ZAKÁZÁNO v EU",
            publisher: "—",
            url: "—",
            type: "blok",
            category: "blokovano",
            shows: [],
            lang: "ru",
            region: "Rusko",
            license:
              "Sankce EU: zákaz šíření obsahu v Unii. Nepřebírat, nevysílat, neodkazovat jako zdroj zpráv.",
            status: "zakazano",
            verified: "",
            refresh_min: 0,
            trust: 0,
            note: "Rada EU zakázala šíření v EU (RT a Sputnik 2022; RIA Novosti, Izvestija, Rossijskaja gazeta a Voice of Europe 2024). Portál tyto domény při importu odmítne.",
            owner: "státní / vládou řízené",
          },
          {
            id: "zakaz-rg",
            name: "Rossijskaja gazeta – ZAKÁZÁNO v EU",
            publisher: "—",
            url: "—",
            type: "blok",
            category: "blokovano",
            shows: [],
            lang: "ru",
            region: "Rusko",
            license:
              "Sankce EU: zákaz šíření obsahu v Unii. Nepřebírat, nevysílat, neodkazovat jako zdroj zpráv.",
            status: "zakazano",
            verified: "",
            refresh_min: 0,
            trust: 0,
            note: "Rada EU zakázala šíření v EU (RT a Sputnik 2022; RIA Novosti, Izvestija, Rossijskaja gazeta a Voice of Europe 2024). Portál tyto domény při importu odmítne.",
            owner: "státní / vládou řízené",
          },
          {
            id: "zakaz-voe",
            name: "Voice of Europe – ZAKÁZÁNO v EU",
            publisher: "—",
            url: "—",
            type: "blok",
            category: "blokovano",
            shows: [],
            lang: "en",
            region: "Rusko",
            license:
              "Sankce EU: zákaz šíření obsahu v Unii. Nepřebírat, nevysílat, neodkazovat jako zdroj zpráv.",
            status: "zakazano",
            verified: "",
            refresh_min: 0,
            trust: 0,
            note: "Rada EU zakázala šíření v EU (RT a Sputnik 2022; RIA Novosti, Izvestija, Rossijskaja gazeta a Voice of Europe 2024). Portál tyto domény při importu odmítne.",
            owner: "státní / vládou řízené",
          },
          {
            id: "aljazeera-en",
            name: "Al Jazeera English",
            publisher: "Al Jazeera Media Network (Katar)",
            url: "https://www.aljazeera.com/xml/rss/all.xml",
            type: "rss",
            category: "svet",
            shows: ["zahranici"],
            lang: "en",
            region: "Arabský svět",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 2,
            note: "Financováno státem Katar – u témat týkajících se Kataru a Perského zálivu doplnit další zdroje. Jediný oficiální kanál EN, bez rubrik.",
            owner: "státem financované",
          },
          {
            id: "aljazeera-ar",
            name: "Al Jazeera – arabsky",
            publisher: "Al Jazeera Media Network (Katar)",
            url: "https://www.aljazeera.net/",
            type: "web",
            category: "svet",
            shows: ["zahranici"],
            lang: "ar",
            region: "Arabský svět",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 2,
            note: "Arabský web má vlastní oficiální RSS – adresu doplní kontrola zdroje. Cizojazyčné – automatický překlad do češtiny a štítek „strojový překlad“.",
            owner: "státem financované",
          },
          {
            id: "alarabiya",
            name: "Al Arabiya English",
            publisher: "Al Arabiya (Saúdská Arábie)",
            url: "https://english.alarabiya.net/",
            type: "web",
            category: "svet",
            shows: ["zahranici"],
            lang: "en",
            region: "Arabský svět",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 2,
            note: "Saúdskoarabské vlastnictví – vyvažovat s Al Jazeerou a západními agenturami.",
            owner: "státem financované",
          },
          {
            id: "cna-asia",
            name: "CNA – Asie",
            publisher: "Mediacorp (Singapur)",
            url: "https://www.channelnewsasia.com/api/v1/rss-outbound-feed?_format=xml&category=6511",
            type: "rss",
            category: "svet",
            shows: ["zahranici"],
            lang: "en",
            region: "Jihovýchodní Asie",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 2,
            note: "Mediacorp je ve vlastnictví státního fondu Singapuru; existují kanály Latest, Business, Sport, World.",
            owner: "státní / vládou řízené",
          },
          {
            id: "vnexpress",
            name: "VnExpress International",
            publisher: "VnExpress (Vietnam)",
            url: "https://e.vnexpress.net/rss",
            type: "web",
            category: "svet",
            shows: ["zahranici"],
            lang: "en",
            region: "Jihovýchodní Asie",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 1,
            note: "Stránka se seznamem kanálů; vietnamská média podléhají státní kontrole – označit.",
            owner: "soukromé",
          },
          {
            id: "scmp-world",
            name: "South China Morning Post – World",
            publisher: "SCMP (Hongkong)",
            url: "https://www.scmp.com/rss/5/feed",
            type: "rss",
            category: "svet",
            shows: ["zahranici"],
            lang: "en",
            region: "Čína",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 2,
            note: "Vlastník Alibaba; hongkongské médium – u témat Číny doplnit další zdroje.",
            owner: "soukromé",
          },
          {
            id: "scmp-diplomacy",
            name: "SCMP – Diplomacie v Asii",
            publisher: "SCMP (Hongkong)",
            url: "https://www.scmp.com/rss/318213/feed",
            type: "rss",
            category: "svet",
            shows: ["zahranici"],
            lang: "en",
            region: "Čína",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 2,
            note: "",
            owner: "soukromé",
          },
          {
            id: "xinhua",
            name: "Xinhua (anglicky)",
            publisher: "Xinhua (státní agentura ČLR)",
            url: "https://english.news.cn/",
            type: "web",
            category: "svet",
            shows: ["zahranici"],
            lang: "en",
            region: "Čína",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 1,
            note: "Oficiální státní agentura ČLR – jen jako doklad stanoviska čínské vlády, vždy se štítkem a protistranou.",
            owner: "státní / vládou řízené",
          },
          {
            id: "cgtn",
            name: "CGTN",
            publisher: "China Media Group (stát ČLR)",
            url: "https://www.cgtn.com/",
            type: "web",
            category: "svet",
            shows: ["zahranici"],
            lang: "en",
            region: "Čína",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 1,
            note: "Státní televize ČLR – stejná pravidla jako u Xinhua.",
            owner: "státní / vládou řízené",
          },
          {
            id: "yonhap-en",
            name: "Yonhap News – English",
            publisher: "Yonhap News Agency",
            url: "https://en.yna.co.kr/RSS/news.xml",
            type: "rss",
            category: "svet",
            shows: ["zahranici"],
            lang: "en",
            region: "Jižní Korea",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 3,
            note: "Hlavní jihokorejská agentura (podporovaná ze zákona státem, redakčně nezávislá).",
            owner: "státem financované",
          },
          {
            id: "koreatimes",
            name: "The Korea Times (přes SCMP)",
            publisher: "The Korea Times / SCMP",
            url: "https://www.scmp.com/rss/323439/feed",
            type: "rss",
            category: "svet",
            shows: ["zahranici"],
            lang: "en",
            region: "Jižní Korea",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 2,
            note: "Články Korea Times publikované v rámci SCMP.",
            owner: "soukromé",
          },
          {
            id: "hankyoreh",
            name: "Hankyoreh – English",
            publisher: "Hankyoreh",
            url: "https://english.hani.co.kr/",
            type: "web",
            category: "svet",
            shows: ["zahranici"],
            lang: "en",
            region: "Jižní Korea",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 2,
            note: "Anglické RSS je na webu, adresu doplní kontrola zdroje.",
            owner: "soukromé",
          },
          {
            id: "nhk-main",
            name: "NHK – hlavní zprávy",
            publisher: "NHK",
            url: "https://www.nhk.or.jp/rss/news/cat0.xml",
            type: "rss",
            category: "svet",
            shows: ["zahranici"],
            lang: "ja",
            region: "Japonsko",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 3,
            note: "Cizojazyčné – automatický překlad do češtiny a štítek „strojový překlad“.",
            owner: "veřejnoprávní",
          },
          {
            id: "nhk-world",
            name: "NHK – mezinárodní",
            publisher: "NHK",
            url: "https://www.nhk.or.jp/rss/news/cat6.xml",
            type: "rss",
            category: "svet",
            shows: ["zahranici"],
            lang: "ja",
            region: "Japonsko",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 3,
            note: "",
            owner: "veřejnoprávní",
          },
          {
            id: "nhk-econ",
            name: "NHK – ekonomika",
            publisher: "NHK",
            url: "https://www.nhk.or.jp/rss/news/cat5.xml",
            type: "rss",
            category: "ekonomika",
            shows: ["ekonomika"],
            lang: "ja",
            region: "Japonsko",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 3,
            note: "",
            owner: "veřejnoprávní",
          },
          {
            id: "nhk-radio-en",
            name: "NHK World Radio Japan – English",
            publisher: "NHK",
            url: "https://www3.nhk.or.jp/rj/podcast/rss/english.xml",
            type: "rss",
            category: "svet",
            shows: ["zahranici"],
            lang: "en",
            region: "Japonsko",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "overeno",
            verified: "2026-11-19",
            refresh_min: 15,
            trust: 3,
            note: "Zvukové zprávy (podcast) v angličtině.",
            owner: "veřejnoprávní",
          },
          {
            id: "japantimes",
            name: "The Japan Times",
            publisher: "The Japan Times",
            url: "https://www.japantimes.co.jp/feed",
            type: "rss",
            category: "svet",
            shows: ["zahranici"],
            lang: "en",
            region: "Japonsko",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 2,
            note: "",
            owner: "soukromé",
          },
          {
            id: "japantoday",
            name: "Japan Today",
            publisher: "Japan Today",
            url: "https://japantoday.com/feed/atom",
            type: "atom",
            category: "svet",
            shows: ["zahranici"],
            lang: "en",
            region: "Japonsko",
            license:
              "Jen titulek, krátký úryvek a odkaz na originál. Celé texty jen na základě smlouvy/licence.",
            status: "k_overeni",
            verified: "",
            refresh_min: 15,
            trust: 2,
            note: "",
            owner: "soukromé",
          },
        ],
      }),
      {
        "zpravy-cr": "Zprávy ČR",
        region: "Region Liberecko",
        instituce: "Instituce a stát",
        pocasi: "Počasí a výstrahy",
        svet: "Svět",
        ekonomika: "Ekonomika",
        kultura: "Kultura",
        sport: "Sport a hokej",
        sachy: "Šachy",
        charita: "Charita",
        zdravi: "Zdraví",
        historie: "Historie",
        blokovano: "⛔ Zakázáno (sankce EU)",
      }),
    it = [
      "rt.com",
      "sputniknews",
      "sputnikglobe",
      "ria.ru",
      "iz.ru",
      "rg.ru",
      "voice-of-europe",
      "voiceofeurope",
    ];
  function st(e) {
    try {
      return new URL(e).hostname.toLowerCase().replace(/^www\./, "");
    } catch (e) {
      return "";
    }
  }
  function lt(e) {
    var t = st(e);
    return (
      !!t &&
      it.some(function (e) {
        return t === e || t.endsWith("." + e) || (e.indexOf(".") < 0 && t.indexOf(e) >= 0);
      })
    );
  }
  var ut = Ce("reg_sel") || [],
    ct = null;
  function dt(e) {
    return Qe.sources.filter(function (t) {
      return t.id === e;
    })[0];
  }
  function pt(e) {
    return e
      ? /státní/.test(e.owner || "")
        ? { text: "ZDROJ: STÁTNÍ MÉDIUM", color: "#b45309" }
        : /cenzur/.test(e.note || "")
          ? { text: "ZDROJ POD CENZUROU", color: "#7c2d12" }
          : null
      : null;
  }
  function vt() {
    var e = t("rgQ").value.toLowerCase(),
      a = t("rgCat").value,
      r = t("rgReg").value,
      o = t("rgLang").value,
      i = t("rgOnly").checked,
      s = Qe.sources.filter(function (t) {
        return !(
          (a && t.category !== a) ||
          (r && t.region !== r) ||
          (o && t.lang !== o) ||
          (i && !(ut.indexOf(t.id) >= 0)) ||
          (e && !((t.name + " " + t.publisher + " " + t.url).toLowerCase().indexOf(e) >= 0))
        );
      });
    ((t("rgCnt").textContent =
      "Vybráno do odběru: " + ut.length + " · zobrazeno " + s.length + " z " + Qe.sources.length),
      (t("rgList").innerHTML =
        s
          .map(function (e) {
            var t = "zakazano" === e.status,
              a = ut.indexOf(e.id) >= 0,
              r = ["rss", "atom", "cap"].indexOf(e.type) >= 0,
              o = n.some(function (t) {
                return t.reg && t.reg.id === e.id;
              });
            return (
              '<div class="rgrow' +
              (t ? " blk" : "") +
              (a ? " sel" : "") +
              '"><label class="chk" style="margin:0"><input type="checkbox" data-rgsel="' +
              e.id +
              '"' +
              (a ? " checked" : "") +
              (t ? " disabled" : "") +
              '></label><div class="sp"><b>' +
              E(e.name) +
              '</b> <span class="mut">' +
              E(e.region) +
              " · " +
              E(e.lang.toUpperCase()) +
              "</span><div>" +
              (t
                ? '<span class="tag red">⛔ zakázáno v EU – nelze odebírat</span>'
                : "overeno" === e.status
                  ? '<span class="tag ok">ověřeno</span>'
                  : '<span class="tag">k ověření</span>') +
              (e.owner
                ? '<span class="tag' + (/státní/.test(e.owner) ? " acc" : "") + '">' + E(e.owner) + "</span>"
                : "") +
              '<span class="tag">' +
              E(ot[e.category] || e.category) +
              '</span><span class="tag">' +
              E(e.type.toUpperCase()) +
              '</span><span class="tag">důvěra ' +
              "★★★".slice(0, e.trust) +
              "</span>" +
              (o ? '<span class="tag ok">načteno</span>' : "") +
              "</div></div>" +
              (t
                ? ""
                : '<div class="row" style="gap:4px;flex-wrap:nowrap">' +
                  (r
                    ? '<a href="' +
                      E(e.url) +
                      '" target="_blank" rel="noopener"><button class="sm" title="Otevře kanál – uložte ho jako .xml">Otevřít</button></a><button class="sm" data-rgup="' +
                      e.id +
                      '">Nahrát .xml</button>'
                    : '<a href="' +
                      E(e.url) +
                      '" target="_blank" rel="noopener"><button class="sm">Web</button></a>') +
                  "</div>") +
              "</div>"
            );
          })
          .join("") || '<p class="mut">Nic neodpovídá filtru.</p>'));
  }
  var kt = function () {
    (Ce("reg_sel", ut), vt(), Tt());
  };
  (t("rgList").addEventListener("change", function (e) {
    var t = e.target.getAttribute("data-rgsel");
    if (t) {
      var n = ut.indexOf(t);
      (e.target.checked && n < 0 && ut.push(t), !e.target.checked && n >= 0 && ut.splice(n, 1), kt());
    }
  }),
    t("rgList").addEventListener("click", function (e) {
      var n = e.target.getAttribute("data-rgup");
      n && ((ct = dt(n)), t("rgFile").click());
    }),
    (t("rgFile").onchange = function (e) {
      var t = e.target.files[0],
        n = ct;
      if (((e.target.value = ""), t && n)) {
        var a = new FileReader();
        ((a.onload = function () {
          try {
            var e = V(a.result, n.name);
            ((e.name = n.name),
              (e.reg = n),
              ut.indexOf(n.id) < 0 && ut.push(n.id),
              U(e).then(function () {
                kt();
              }));
          } catch (e) {
            q(n.name + ": " + e.message);
          }
        }),
          a.readAsText(t, "utf-8"));
      }
    }),
    ["rgQ", "rgCat", "rgReg", "rgLang", "rgOnly"].forEach(function (e) {
      t(e).oninput = vt;
    }),
    (t("rgRec").onclick = function () {
      (Qe.sources.forEach(function (e) {
        "overeno" === e.status &&
          ["rss", "atom", "cap"].indexOf(e.type) >= 0 &&
          e.trust >= 2 &&
          ut.indexOf(e.id) < 0 &&
          ut.push(e.id);
      }),
        kt());
    }),
    (t("rgNone").onclick = function () {
      ((ut = []), kt());
    }),
    (function () {
      function e(e, t, n) {
        e.innerHTML =
          '<option value="">' +
          n +
          "</option>" +
          Object.keys(t)
            .map(function (e) {
              return '<option value="' + E(e) + '">' + E(t[e]) + "</option>";
            })
            .join("");
      }
      var n = {},
        a = {};
      Qe.sources.forEach(function (e) {
        ((n[e.region] = e.region), (a[e.lang] = e.lang.toUpperCase()));
      });
      var r = {};
      (Object.keys(n)
        .sort(function (e, t) {
          return e.localeCompare(t, "cs");
        })
        .forEach(function (e) {
          r[e] = e;
        }),
        e(t("rgCat"), ot, "Všechny kategorie"),
        e(t("rgReg"), r, "Všechny země"),
        e(t("rgLang"), a, "Všechny jazyky"));
    })());
  var mt = { state: Ce("feed_state") || {}, proxy: null, busy: !1, timer: null, on: !1 !== Ce("al_on") };
  function ht() {
    Ce("feed_state", mt.state);
  }
  function ft(e) {
    return e && ["rss", "atom", "cap"].indexOf(e.type) >= 0 && "zakazano" !== e.status;
  }
  var yt,
    gt = [
      ["hlavni", "Hlavní zprávy"],
      ["domov", "Z domova"],
      ["liberecko", "Liberecký kraj"],
      ["svet", "Ze světa"],
      ["britanie", "Velká Británie"],
      ["nemecko", "Německo"],
      ["francie", "Francie"],
      ["eu", "EU a instituce"],
      ["usa", "USA"],
      ["ukrajina", "Ukrajina"],
      ["rusko", "Rusko"],
      ["japonsko", "Japonsko"],
      ["korea", "Jižní Korea"],
      ["cina", "Čína"],
      ["jvasie", "Jihovýchodní Asie"],
      ["blizky-vychod", "Blízký východ"],
      ["ekonomika", "Ekonomika a trhy"],
      ["sport", "Sport – vše"],
      ["hokej", "Hokej"],
      ["fotbal", "Fotbal"],
      ["tenis", "Tenis"],
      ["zimni", "Zimní sporty"],
      ["letni", "Letní sporty"],
      ["zdravi", "Zdraví"],
      ["pocasi", "Počasí a varování"],
      ["sachy", "Šachy"],
    ];
  function bt() {
    return "ch" === mt.mode
      ? gt
          .filter(function (e) {
            return mt.chs.indexOf(e[0]) >= 0;
          })
          .map(function (e) {
            return {
              id: "ntv-" + e[0],
              ch: e[0],
              name: "Naše TV – " + e[1],
              url: "../zdroje/rss.php?k=" + e[0],
              refresh_min: 10,
              type: "rss",
            };
          })
      : ut.map(dt).filter(ft);
  }
  function zt() {
    ([].forEach.call(document.querySelectorAll("input[name=alMode]"), function (e) {
      e.checked = e.value === mt.mode;
    }),
      (t("alChs").style.display = "ch" === mt.mode ? "" : "none"),
      (t("alChs").innerHTML =
        gt
          .map(function (e) {
            return (
              '<label class="chk"><input type="checkbox" data-alch="' +
              e[0] +
              '"' +
              (mt.chs.indexOf(e[0]) >= 0 ? " checked" : "") +
              "> " +
              e[1] +
              "</label>"
            );
          })
          .join("") +
        ' <a class="small" href="../zdroje/" target="_blank" rel="noopener">přehled kanálů ↗</a>'));
  }
  function jt(e) {
    if (!e) return "–";
    var t = new Date(e);
    if (isNaN(t)) return "–";
    var n = new Date();
    return (
      (t.toDateString() === n.toDateString() ? "" : t.getDate() + ". " + (t.getMonth() + 1) + ". ") + R(t)
    );
  }
  function wt(e) {
    return (e.link || "") + "|" + (e.title || "").slice(0, 80);
  }
  function xt(e, t) {
    var a = mt.state[e.id] || (mt.state[e.id] = {});
    return (
      mt.proxy
        ? fetch(
            "feed.php?" + (e.ch ? "ch=" + e.ch : "id=" + encodeURIComponent(e.id)) + (t ? "&force=1" : ""),
            { credentials: "same-origin", cache: "no-store" },
          )
            .then(function (e) {
              if (!e.ok) throw new Error("server " + e.status);
              return e.json();
            })
            .then(function (e) {
              if (!e.ok) throw new Error(e.error || "chyba načítače");
              return e;
            })
        : fetch(e.url, { cache: "no-store" }).then(function (e) {
            if (!e.ok) throw new Error("HTTP " + e.status);
            return e.text().then(function (t) {
              return { ok: !0, status: "new", xml: t, lastModified: e.headers.get("Last-Modified") };
            });
          })
    )
      .then(function (t) {
        if (
          ((a.fetched = new Date().toISOString()), (a.err = ""), (a.http = t.http || 200), t.lastModified)
        ) {
          var r = new Date(t.lastModified);
          isNaN(r) || (a.lastMod && !(r.toISOString() > a.lastMod)) || (a.lastMod = r.toISOString());
        }
        if (e.ch)
          return (function (e, t, a) {
            var r = V(e, a.name),
              o = {},
              i = {},
              s = 0;
            function l(e) {
              var t = e.sid ? dt(e.sid) : null,
                n = t ? t.id : "_" + e.src;
              (t && (e.src = t.name),
                (o[n] = o[n] || { R: t, name: t ? t.name : e.src, items: [] }).items.push(e));
            }
            ((t.seen || []).forEach(function (e) {
              i[e] = 1;
            }),
              r.items.forEach(function (e) {
                (l(e),
                  i[wt(e)] || s++,
                  (e.also || []).forEach(function (t) {
                    var n = (Qe.sources || []).filter(function (e) {
                      return e.name === t;
                    })[0];
                    n &&
                      l({
                        title: e.title,
                        summary: e.summary,
                        link: e.link,
                        date: e.date,
                        src: t,
                        sid: n.id,
                      });
                  }));
              }));
            var u = Promise.resolve();
            (Object.keys(o).forEach(function (e) {
              var t = o[e],
                r = n.filter(function (e) {
                  return e.name === t.name;
                })[0],
                i = t.items.concat(r ? r.items : []),
                s = {};
              i = i
                .filter(function (e) {
                  var t = wt(e);
                  return !s[t] && ((s[t] = 1), !0);
                })
                .sort(function (e, t) {
                  return (t.date || 0) - (e.date || 0);
                })
                .slice(0, 120);
              var l = {
                name: t.name,
                items: i,
                link: (t.items[0] || {}).link || "",
                reg: t.R || void 0,
                viaCh: a.ch,
              };
              u = u.then(function () {
                return U(l);
              });
            }),
              (t.seen = r.items
                .map(wt)
                .concat(t.seen || [])
                .slice(0, 600)),
              (t.newCount = s),
              (t.status = s ? "načteno" : "bez nových zpráv"));
            var c = r.items.reduce(function (e, t) {
              return t.date && (!e || t.date > e) ? t.date : e;
            }, null);
            return (c && (t.newest = c.toISOString()), (t.srcN = Object.keys(o).length), u);
          })(t.xml, a, e);
        if (
          "unchanged" === t.status &&
          n.some(function (t) {
            return t.reg && t.reg.id === e.id;
          })
        )
          return ((a.newCount = 0), void (a.status = "beze změny"));
        var o = V(t.xml, e.name);
        ((o.name = e.name), (o.reg = e));
        var i = (function (e) {
          var t = /<(lastBuildDate|updated|pubDate)>([^<]{6,60})<\/\1>/i.exec(e.slice(0, 6e3));
          if (!t) return null;
          var n = new Date(t[2].trim());
          return isNaN(n) ? null : n.toISOString();
        })(t.xml);
        i && (!a.lastMod || i > a.lastMod) && (a.lastMod = i);
        var s = {};
        (a.seen || []).forEach(function (e) {
          s[e] = 1;
        });
        var l = a.newest ? new Date(a.newest) : null,
          u = n.filter(function (t) {
            return t.reg && t.reg.id === e.id;
          })[0],
          c = (a.seen || []).length > 0,
          d = o.items.filter(function (e) {
            return !s[wt(e)] && (c || !l || !e.date || e.date > l);
          }),
          p = u ? d.concat(u.items) : o.items,
          v = {};
        p = p
          .filter(function (e) {
            var t = wt(e);
            return !v[t] && ((v[t] = 1), !0);
          })
          .sort(function (e, t) {
            return (t.date || 0) - (e.date || 0);
          })
          .slice(0, 120);
        var k = o.items.reduce(function (e, t) {
          return t.date && (!e || t.date > e) ? t.date : e;
        }, l);
        if (
          (k && (a.newest = k.toISOString()),
          (a.seen = p.map(wt).slice(0, 300)),
          (a.newCount = u || l ? d.length : o.items.length),
          (a.status =
            "cache" === t.status ? "z mezipaměti serveru" : a.newCount ? "načteno" : "bez nových zpráv"),
          u || d.length || o.items.length)
        )
          return ((o.items = p), U(o));
        a.status = "prázdný kanál";
      })
      .catch(function (e) {
        ((a.fetched = new Date().toISOString()),
          (a.err = e.message || String(e)),
          (a.status = mt.proxy ? "chyba" : "prohlížeč nesmí zdroj stáhnout přímo (CORS) – nahrajte .xml"));
      })
      .then(ht);
  }
  function St(e) {
    if (mt.busy) return Promise.resolve();
    var a = bt().filter(function (t) {
      return (
        e ||
        (function (e) {
          var t = mt.state[e.id];
          return (
            !t ||
            !t.fetched ||
            (e.ch
              ? !n.some(function (t) {
                  return t.viaCh === e.ch;
                }) || Date.now() - new Date(t.fetched).getTime() >= 6e4 * (e.refresh_min || 10)
              : !n.some(function (t) {
                  return t.reg && t.reg.id === e.id;
                }) || Date.now() - new Date(t.fetched).getTime() >= 6e4 * (e.refresh_min || 30))
          );
        })(t)
      );
    });
    if (!a.length) return (Ct(), Promise.resolve());
    ((mt.busy = !0), (t("alNow").disabled = !0));
    var r = 0;
    return Promise.resolve(
      (function n() {
        if (r >= a.length) return ((mt.busy = !1), (t("alNow").disabled = !1), Ct(), void G());
        var o = a[r++];
        return ((mt.cur = o.id), Ct(), xt(o, e).then(n));
      })(),
    );
  }
  function Ct() {
    var e = bt();
    t("alTable").querySelector("tbody").innerHTML = e.length
      ? e
          .map(function (e) {
            var t,
              n = mt.state[e.id] || {},
              a = n.fetched ? new Date(new Date(n.fetched).getTime() + 6e4 * (e.refresh_min || 30)) : null,
              r = mt.busy && mt.cur === e.id,
              o = n.err ? "red" : n.newCount ? "ok" : "";
            return (
              "<tr><td><b>" +
              E(e.name) +
              '</b><div class="mut small">' +
              (e.ch ? (n.srcN ? n.srcN + " zdrojů v kanálu" : "kanál agregátoru") : E(st(e.url))) +
              "</div></td><td>" +
              (e.refresh_min || 30) +
              " min</td><td>" +
              jt(n.fetched) +
              "</td><td>" +
              jt(n.lastMod) +
              "</td><td>" +
              jt(n.newest) +
              "</td><td>" +
              (null != n.newCount ? "<b>" + n.newCount + "</b>" : "–") +
              "</td><td>" +
              (mt.on && a ? jt(a) : "–") +
              "</td><td>" +
              (r
                ? '<span class="tag acc">načítám…</span>'
                : n.status
                  ? '<span class="tag ' + o + '" title="' + E(n.err || "") + '">' + E(n.status) + "</span>"
                  : '<span class="mut">čeká</span>') +
              (n.err && !r
                ? '<div class="mut small">' +
                  E(
                    ((t = n.err),
                    /timed out/i.test(t)
                      ? "zdroj neodpověděl (časový limit) – často blokuje servery/roboty"
                      : /HTTP 403/.test(t)
                        ? "zdroj odmítá automatické stahování (403)"
                        : /HTTP 404/.test(t)
                          ? "kanál na adrese už není (404) – opravit v registru"
                          : /není RSS/.test(t)
                            ? "na adrese není RSS/Atom – opravit v registru"
                            : t),
                  ) +
                  "</div>"
                : "") +
              "</td></tr>"
            );
          })
          .join("")
      : '<tr><td colspan="8" class="mut">V registru zatím nejsou zaškrtnuté žádné kanály RSS/Atom. Zaškrtněte je výše (nebo „Doporučený výběr“).</td></tr>';
  }
  function At() {
    (clearInterval(mt.timer),
      mt.on &&
        (mt.timer = setInterval(function () {
          St(!1);
        }, 6e4)),
      Ct());
  }
  ((mt.mode = Ce("al_mode") || "ch"),
    (mt.chs = Ce("al_chs") || ["hlavni", "domov", "liberecko", "sport", "pocasi"]),
    document.addEventListener("change", function (e) {
      var t = e.target;
      if ("alMode" === t.name) ((mt.mode = t.value), Ce("al_mode", mt.mode), zt(), Ct(), mt.on && St(!1));
      else if (t.hasAttribute && t.hasAttribute("data-alch")) {
        var n = t.getAttribute("data-alch");
        ((mt.chs = mt.chs.filter(function (e) {
          return e !== n;
        })),
          t.checked && mt.chs.push(n),
          Ce("al_chs", mt.chs),
          Ct(),
          mt.on && t.checked && St(!1));
      }
    }),
    zt(),
    (t("alNow").onclick = function () {
      St(!1);
    }),
    (t("alForce").onclick = function () {
      St(!0);
    }),
    (t("alOn").checked = mt.on),
    (t("alOn").onchange = function () {
      ((mt.on = this.checked), Ce("al_on", mt.on), At(), mt.on && St(!1));
    }),
    (yt = kt),
    (kt = function () {
      (yt(),
        Ct(),
        mt.on &&
          setTimeout(function () {
            St(!1);
          }, 300));
    }),
    fetch("feed.php?ping=1", { credentials: "same-origin", cache: "no-store" })
      .then(function (e) {
        return e.ok ? e.json() : null;
      })
      .catch(function () {
        return null;
      })
      .then(function (e) {
        ((mt.proxy = !(!e || !e.ok)),
          (t("alMode").innerHTML = mt.proxy
            ? "✅ Serverový načítač je aktivní (" +
              e.sources +
              " zdrojů v registru" +
              (e.channels ? ", " + Object.keys(e.channels).length + " kanálů Naší TV" : "") +
              "). Zdroje se stahují na serveru Naší TV s podmíněným dotazem – pokud se kanál nezměnil, nic se znovu nestahuje. Při otevření studia se donačte vše, co přibylo od posledního načtení."
            : "ℹ Serverový načítač tu není (ukázka mimo hosting). Studio zkusí kanály stáhnout přímo z prohlížeče – většina webů to ale nepovolí (CORS). Na hostingu Naší TV (studio/feed.php) poběží načítání plně automaticky."),
          At(),
          mt.on && St(!1));
      }));
  var Mt = Ce("src_off") || {};
  function Tt() {
    var e = t("progSrc");
    e &&
      (n.length
        ? (e.innerHTML = n
            .map(function (e) {
              var t = e.reg,
                n = pt(t);
              return (
                '<label class="chk" style="margin-right:12px"><input type="checkbox" data-psrc="' +
                E(e.name) +
                '"' +
                (Mt[e.name] ? "" : " checked") +
                "> " +
                E(e.name) +
                (t
                  ? ' <span class="tag">' + "★★★".slice(0, t.trust) + "</span>"
                  : ' <span class="tag">mimo registr</span>') +
                (n ? ' <span class="tag acc">' + E(n.text.replace("ZDROJ: ", "")) + "</span>" : "") +
                "</label>"
              );
            })
            .join(""))
        : (e.innerHTML = '<span class="mut">Zatím nejsou načtené žádné zdroje (krok 1).</span>'));
  }
  function Pt(e) {
    return e.num + ("w" === e.color ? ". " : "… ") + MiniChess.sanCz(e.san);
  }
  t("progSrc").addEventListener("change", function (e) {
    var t = e.target.getAttribute("data-psrc");
    null != t && (e.target.checked ? delete Mt[t] : (Mt[t] = 1), Ce("src_off", Mt));
  });
  var Nt = [
      {
        id: "pocasi",
        name: "Předpověď počasí",
        host: "adela",
        st: "ready",
        bmp: "pocasi",
        ico: "🌦",
        d: "Region a období (dnes, zítra, víkend, týden). Data Open-Meteo (CC BY 4.0) vložená ze schránky, nebo ukázková.",
      },
      {
        id: "vtentoden",
        name: "V tento den",
        host: "vera",
        st: "ready",
        bmp: "kultura",
        ico: "📜",
        d: "Události, které se staly v tento den v minulosti. Databáze pokrývá celý rok; server záznamy ověřuje podle české Wikipedie.",
      },
      {
        id: "den",
        name: "Souhrn dne",
        host: "tereza",
        st: "ready",
        bmp: "zpravy",
        ico: "🗞",
        d: "To nejdůležitější ze všech bloků.",
      },
      {
        id: "ekonomika",
        name: "Ekonomický souhrn dne",
        host: "ondrej",
        st: "ready",
        bmp: "ekonomika",
        ico: "📈",
        d: "Ceny, trhy, rozpočty, firmy.",
        cats: ["ekonomika"],
      },
      {
        id: "kultura",
        name: "Kulturní souhrn dne",
        host: "vera",
        st: "ready",
        bmp: "kultura",
        ico: "🎭",
        d: "Výstavy, divadlo, film, knihy, festivaly.",
        cats: ["kultura"],
      },
      {
        id: "sport",
        name: "Sportovní souhrn dne",
        host: "marek",
        st: "ready",
        bmp: "sport",
        ico: "⚽",
        d: "Výsledky a souvislosti.",
        cats: ["sport"],
        orRe: /hokej|fotbal|zápas|turnaj|ligy|olympi|tenis|lyžař|biatlon|atlet/i,
      },
      {
        id: "tyden",
        name: "Souhrn týdne",
        host: "tereza",
        st: "ready",
        bmp: "zpravy",
        ico: "🗓",
        d: "Rubriky: svět, Česko, politika, ekonomika, kultura, sport.",
      },
      {
        id: "nhl",
        name: "Hokejový souhrn – NHL",
        host: "marek",
        st: "src",
        bmp: "sport",
        ico: "🏒",
        d: "Ze zdrojů o NHL (RSS NHL.com, české sportovní weby).",
        re: /\bNHL\b|zámoří|Stanley/i,
      },
      {
        id: "extraliga",
        name: "Hokejový souhrn – Tipsport extraliga",
        host: "marek",
        st: "src",
        bmp: "sport",
        ico: "🏒",
        d: "Ze zdrojů o extralize (hokej.cz a další RSS).",
        re: /extralig|Tipsport|hokej/i,
      },
      {
        id: "charita",
        name: "Charitativní souhrn",
        host: "simona",
        st: "src",
        bmp: "region",
        ico: "🤝",
        d: "Sbírky, dobrovolníci, nadace – den, týden, měsíc.",
        re: /charit|sbírk|sbirk|dobrovoln|nadac|pomoc potřebným|dárc/i,
      },
      {
        id: "ombudsman",
        name: "Ombudsmanský souhrn týdne",
        host: "tereza",
        st: "src",
        bmp: "domaci",
        ico: "⚖",
        d: "Zjištění a doporučení veřejného ochránce práv (RSS ochrance.cz).",
        re: /ombudsman|ochránc[e|i] práv|ochrance prav/i,
      },
      {
        id: "sachy",
        name: "Šachový deník",
        host: "ondrej",
        st: "src",
        bmp: "kultura",
        ico: "♟",
        d: "Světové turnaje a výsledky (FIDE, Lichess/Chess.com zprávy).",
        re: /šach|sach|chess|FIDE|Schach/i,
      },
      {
        id: "sachskola",
        name: "Šachová škola – zahájení s komentářem",
        host: "ondrej",
        st: "ready",
        bmp: "kultura",
        ico: "♞",
        d: "Šachovnice v obraze, animované tahy, šipky plánů a komentář. Lekce zahájení, slavné partie nebo vlastní PGN (např. z otevřené databáze Lichess, CC0).",
      },
      {
        id: "turnaj",
        name: "Souhrn šachového turnaje",
        host: "ondrej",
        st: "plan",
        bmp: "kultura",
        ico: "🏆",
        d: "Tabulka, klíčové partie, rozhodující tahy. Další krok.",
      },
      {
        id: "hrac",
        name: "Hráč české hokejové reprezentace",
        host: "marek",
        st: "plan",
        bmp: "sport",
        ico: "🇨🇿",
        d: "Náhodně vybraný hráč nominace: kariéra a statistiky z ověřené soupisky. Další krok.",
      },
    ],
    Et = [
      ["Hlavní město Praha", 50.08, 14.42],
      ["Středočeský kraj", 50.15, 14.1],
      ["Jihočeský kraj", 48.97, 14.47],
      ["Plzeňský kraj", 49.75, 13.38],
      ["Karlovarský kraj", 50.23, 12.87],
      ["Ústecký kraj", 50.66, 14.03],
      ["Liberecký kraj", 50.77, 15.06],
      ["Královéhradecký kraj", 50.21, 15.83],
      ["Pardubický kraj", 50.04, 15.78],
      ["Kraj Vysočina", 49.4, 15.59],
      ["Jihomoravský kraj", 49.2, 16.61],
      ["Olomoucký kraj", 49.59, 17.25],
      ["Zlínský kraj", 49.22, 17.67],
      ["Moravskoslezský kraj", 49.82, 18.26],
      ["Jizerské hory", 50.82, 15.25, 1],
      ["Krkonoše", 50.7, 15.6, 1],
    ],
    Lt = {
      "Hlavní město Praha": "v Praze",
      "Kraj Vysočina": "na Vysočině",
      "Jizerské hory": "v Jizerských horách",
      Krkonoše: "v Krkonoších",
    };
  var Ot = ["neděle", "pondělí", "úterý", "středa", "čtvrtek", "pátek", "sobota"],
    Rt = ["V neděli", "V pondělí", "V úterý", "Ve středu", "Ve čtvrtek", "V pátek", "V sobotu"],
    Dt = [
      "ledna",
      "února",
      "března",
      "dubna",
      "května",
      "června",
      "července",
      "srpna",
      "září",
      "října",
      "listopadu",
      "prosince",
    ];
  function _t(e) {
    var t = Ot[e.getDay()];
    return t.charAt(0).toUpperCase() + t.slice(1) + " " + e.getDate() + ". " + Dt[e.getMonth()];
  }
  function Vt(e) {
    return ((e = Math.round(e)) < 0 ? "minus " + -e : String(e)) + " °C";
  }
  function It(e, t, n, a) {
    var r = n;
    if (
      !(r =
        "dnes" === t
          ? n.slice(0, 1)
          : "zitra" === t
            ? n.slice(1, 2)
            : "vikend" === t
              ? n
                  .filter(function (e) {
                    var t = e.d.getDay();
                    return 6 === t || 0 === t;
                  })
                  .slice(0, 2)
              : n.slice(0, 7)).length
    )
      throw new Error("Pro zvolené období nejsou data.");
    var o,
      i = { dnes: "dnešek", zitra: "zítřek", vikend: "víkend", tyden: "příští týden" }[t],
      s = [];
    s.push({
      title: "Počasí – " + e[0],
      text:
        "Dobrý den, přinášíme předpověď počasí " +
        ((o = e[0]),
        (Lt[o] || "v " + o.replace("ský kraj", "ském kraji").replace("cký kraj", "ckém kraji")) + " na ") +
        i +
        ".",
    });
    var l = [];
    (r.forEach(function (e) {
      var t,
        n =
          0 === (t = +(t = e.code))
            ? "jasno"
            : 1 === t
              ? "skoro jasno"
              : 2 === t
                ? "polojasno"
                : 3 === t
                  ? "zataženo"
                  : 45 === t || 48 === t
                    ? "mlhy"
                    : t >= 51 && t <= 55
                      ? "mrholení"
                      : 56 === t || 57 === t
                        ? "mrznoucí mrholení – hrozí náledí"
                        : 61 === t
                          ? "slabý déšť"
                          : 63 === t
                            ? "déšť"
                            : 65 === t
                              ? "silný déšť"
                              : 66 === t || 67 === t
                                ? "mrznoucí déšť – hrozí ledovka"
                                : 71 === t
                                  ? "slabé sněžení"
                                  : 73 === t
                                    ? "sněžení"
                                    : 75 === t
                                      ? "silné sněžení"
                                      : 77 === t
                                        ? "sněhová zrna"
                                        : t >= 80 && t <= 82
                                          ? "přeháňky"
                                          : 85 === t || 86 === t
                                            ? "sněhové přeháňky"
                                            : 95 === t
                                              ? "bouřky"
                                              : t >= 96
                                                ? "bouřky s krupobitím"
                                                : "proměnlivo",
        a =
          (function (e) {
            return Rt[e.getDay()] + " " + e.getDate() + ". " + Dt[e.getMonth()];
          })(e.d) +
          ": " +
          n.charAt(0).toUpperCase() +
          n.slice(1) +
          ". Nejvyšší teploty " +
          Vt(e.max) +
          ", v noci " +
          Vt(e.min) +
          ".";
      (e.prec >= 1 &&
        (a +=
          " Úhrn srážek kolem " +
          Math.round(e.prec) +
          " mm" +
          (e.max < 2 && [71, 73, 75, 77, 85, 86].indexOf(+e.code) >= 0
            ? ", sníh až " + Math.round(e.prec) + " cm"
            : "") +
          "."),
        e.wind >= 30 && (a += " Vítr v nárazech až " + Math.round(e.wind) + " km/h."),
        e.wind >= 60 && l.push("silný vítr (" + _t(e.d).toLowerCase() + ")"),
        e.min <= -10 && l.push("silný mráz"),
        [56, 57, 66, 67].indexOf(+e.code) >= 0 && l.push("ledovka nebo náledí"),
        75 === +e.code && l.push("silné sněžení"),
        s.push({ title: _t(e.d), text: a }));
    }),
      l.length &&
        s.push({
          title: "Upozornění",
          text:
            "Pozor na " +
            l
              .filter(function (e, t, n) {
                return n.indexOf(e) === t;
              })
              .join(", ") +
            ". Sledujte výstrahy ČHMÚ a přizpůsobte jízdu i pobyt venku.",
        }),
      s.push({ title: "Konec předpovědi", text: "To byla předpověď počasí. Hezký den." }));
    var u = r.some(function (e) {
      return [71, 73, 75, 77, 85, 86].indexOf(+e.code) >= 0 || e.wind >= 50;
    });
    return {
      segs: s,
      scene: u
        ? {
            id: "hory",
            storm: r.some(function (e) {
              return e.wind >= 50;
            }),
          }
        : { id: "park" },
      src: a ? "Open-Meteo.com (CC BY 4.0)" : "ukázková data",
    };
  }
  var Ht = window.VYROCI || {};   /* lib/vyroci.txt → assets/vyroci.js */
  function Bt(e) {
    var t = _(e.summary)[0] || "";
    return e.title.replace(/[.!?]$/, "") + ". " + t;
  }
  var Kt = Ce("show_scripts") || [],
    Ut = null,
    Jt = null,
    Zt = null;
  function qt() {
    Ce("show_scripts", Kt);
  }
  function Ft() {
    var e = { ready: ["hotovo", "ok"], src: ["ze zdrojů", "acc"], plan: ["další krok", ""] };
    t("showCat").innerHTML = Nt.map(function (t) {
      var n = SvgClip.persona(t.host);
      return (
        '<button class="shbtn' +
        (Ut === t.id ? " on" : "") +
        '" data-show="' +
        t.id +
        '"><span style="font-size:20px">' +
        t.ico +
        "</span><b>" +
        E(t.name) +
        '</b><span class="mut">' +
        E(n.name) +
        '</span><span class="tag ' +
        e[t.st][1] +
        '">' +
        e[t.st][0] +
        "</span></button>"
      );
    }).join("");
  }
  function Gt() {
    var e = Nt.filter(function (e) {
      return e.id === Ut;
    })[0];
    if (e) {
      SvgClip.persona(e.host);
      var r =
        "<h2>" +
        e.ico +
        " " +
        E(e.name) +
        '</h2><p class="mut">' +
        E(e.d) +
        '</p><label>Moderuje</label><select id="shHost">' +
        SvgClip.PERSONAS.map(function (t) {
          return (
            '<option value="' +
            t.id +
            '"' +
            (t.id === e.host ? " selected" : "") +
            ">" +
            E(t.name) +
            " – " +
            E(t.role) +
            "</option>"
          );
        }).join("") +
        "</select>";
      if (
        ("pocasi" === e.id &&
          (r +=
            '<label>Region</label><select id="wReg">' +
            Et.map(function (e, t) {
              return '<option value="' + t + '"' + (6 === t ? " selected" : "") + ">" + E(e[0]) + "</option>";
            }).join("") +
            '</select><label>Období</label><select id="wPer"><option value="dnes">dnes</option><option value="zitra" selected>zítra</option><option value="vikend">víkend</option><option value="tyden">týden (7 dní)</option></select><label>Data</label><div class="note" style="margin:0">Skutečná předpověď: otevřete <a id="wLink" target="_blank" rel="noopener">data Open-Meteo pro region</a>, zkopírujte celý text (JSON) a vložte sem. Bez vložení se použijí <b>ukázková data</b> (označená ve vysílání). V portálu je server stahuje sám každou hodinu.</div><textarea id="wJson" placeholder="{&quot;latitude&quot;:…,&quot;daily&quot;:{…}}" style="min-height:70px;margin-top:6px"></textarea>'),
        "sachskola" === e.id &&
          (r +=
            '<label>Lekce nebo partie</label><select id="csSel">' +
            at
              .map(function (e) {
                return (
                  '<option value="L:' +
                  e.id +
                  '">Zahájení: ' +
                  E(e.name) +
                  " (" +
                  e.eco +
                  ", pro " +
                  e.lvl +
                  ")</option>"
                );
              })
              .join("") +
            rt
              .map(function (e) {
                return '<option value="G:' + e.id + '">Partie: ' + E(e.name) + "</option>";
              })
              .join("") +
            '<option value="PGN">Vlastní partie (vložit PGN)</option></select><div id="csPgnBox" style="display:none"><label>PGN (z Lichess, ChessBase, turnajového přenosu…; komentáře ve {složených závorkách}, šipky [%cal Ge2e4])</label><textarea id="csPgn" style="min-height:90px"></textarea><label>Zdroj partie</label><input id="csSrc" placeholder="např. Lichess Open Database (CC0)"></div><label class="chk" style="margin-top:8px"><input type="checkbox" id="csFlip"> Šachovnice z pohledu černého</label>'),
        "vtentoden" === e.id &&
          (r += '<label>Datum</label><input type="date" id="odDate" value="' + Cn() + '">'),
        ["pocasi", "vtentoden", "sachskola"].indexOf(e.id) < 0 && "plan" !== e.st)
      ) {
        var o = Qe.sources.filter(function (t) {
          return "zakazano" !== t.status && t.shows.indexOf(e.id) >= 0;
        });
        r +=
          '<label>Zdroje pro pořad (načtené v kroku 1)</label><div id="shSrc">' +
          (n.length
            ? n
                .map(function (t) {
                  var n = !t.reg || t.reg.shows.indexOf(e.id) >= 0 || "den" === e.id || "tyden" === e.id;
                  return (
                    '<label class="chk"><input type="checkbox" data-shsrc="' +
                    E(t.name) +
                    '"' +
                    (n ? " checked" : "") +
                    "> " +
                    E(t.name) +
                    "</label>"
                  );
                })
                .join("")
            : '<span class="mut">Zatím nic nenačteno.</span>') +
          "</div>" +
          (o.length
            ? '<div class="mut" style="font-size:12.5px;margin-top:4px">Registr doporučuje: ' +
              o
                .slice(0, 8)
                .map(function (e) {
                  return E(e.name) + (ut.indexOf(e.id) >= 0 ? " ✔" : "");
                })
                .join(", ") +
              (o.length > 8 ? " a další" : "") +
              ". Vyberte je v kroku 1 → Registr zdrojů.</div>"
            : "");
      }
      if (
        ("plan" === e.st
          ? (r +=
              '<div class="note">Tento pořad je v plánu dalšího kroku. Potřebuje datový zdroj, který tato ukázka nemá: ' +
              E(e.d) +
              "</div>")
          : (r +=
              '<div class="row" style="margin-top:10px"><button class="pri" id="shGen">Připravit scénář</button><span id="shMsg" class="mut"></span></div>'),
        (t("showForm").innerHTML = r),
        "sachskola" === e.id &&
          (t("csSel").onchange = function () {
            t("csPgnBox").style.display = "PGN" === this.value ? "block" : "none";
          }),
        "pocasi" === e.id)
      ) {
        var i = function () {
          var e;
          t("wLink").href =
            "https://api.open-meteo.com/v1/forecast?latitude=" +
            (e = Et[+t("wReg").value])[1] +
            "&longitude=" +
            e[2] +
            "&daily=weather_code,temperature_2m_max,temperature_2m_min,precipitation_sum,wind_speed_10m_max&timezone=Europe%2FPrague&forecast_days=7";
        };
        ((t("wReg").onchange = i), i());
      }
      t("shGen") &&
        (t("shGen").onclick = function () {
          try {
            var n = (function (e) {
              if ("pocasi" === e.id) {
                var n = Et[+t("wReg").value],
                  r = t("wJson").value.trim(),
                  o = !!r,
                  i = o
                    ? (function (e) {
                        var t = JSON.parse(e).daily;
                        if (!t || !t.time) throw new Error("V datech chybí část „daily“.");
                        var n = t.weather_code || t.weathercode;
                        return t.time.map(function (e, a) {
                          return {
                            d: new Date(e + "T12:00:00"),
                            code: n ? n[a] : 3,
                            max: t.temperature_2m_max[a],
                            min: t.temperature_2m_min[a],
                            prec: (t.precipitation_sum || [])[a] || 0,
                            wind: (t.wind_speed_10m_max || t.windspeed_10m_max || [])[a] || 0,
                          };
                        });
                      })(r)
                    : (function (e, t) {
                        var n = [],
                          a = new Date();
                        a.setHours(12, 0, 0, 0);
                        for (var r = 0; r < t; r++) {
                          for (
                            var o = new Date(a.getTime() + 864e5 * r),
                              i = 0,
                              s = e[0] + o.toDateString(),
                              l = 0;
                            l < s.length;
                            l++
                          )
                            i = (31 * i + s.charCodeAt(l)) >>> 0;
                          var u = e[3] ? -5 : 0,
                            c = Math.round(2 + (i % 7) + u),
                            d = Math.round(c - 4 - ((i >>> 3) % 5)),
                            p = [3, 2, 61, 71, 3, 1, 73, 45, 80, 85],
                            v = p[(i >>> 5) % p.length];
                          (c < 1 && 61 === v && (v = 71),
                            c > 4 && (71 === v || 73 === v || 85 === v) && (v = 61),
                            n.push({
                              d: o,
                              code: v,
                              max: c,
                              min: d,
                              prec: [61, 71, 73, 80, 85].indexOf(v) >= 0 ? ((i >>> 7) % 8) + 0.5 : 0,
                              wind: 15 + ((i >>> 9) % 40) + (e[3] ? 20 : 0),
                            }));
                        }
                        return n;
                      })(n, 7),
                  s = It(n, t("wPer").value, i, o);
                return ((s.params = n[0] + " · " + t("wPer").selectedOptions[0].textContent), s);
              }
              if ("vtentoden" === e.id) {
                var l = new Date(t("odDate").value + "T12:00:00"),
                  u = (function (e) {
                    var t = ("0" + (e.getMonth() + 1)).slice(-2) + "-" + ("0" + e.getDate()).slice(-2),
                      n = (Ht[t] || []).filter(function (e) {
                        return e[1];
                      });
                    if (!n.length)
                      throw new Error(
                        "Pro " +
                          e.getDate() +
                          ". " +
                          Dt[e.getMonth()] +
                          " v databázi nic není. Události se přidávají do souboru lib/vyroci.txt.",
                      );
                    var a = [
                      {
                        title: "V tento den – " + e.getDate() + ". " + Dt[e.getMonth()],
                        text:
                          "Dobrý den, u pořadu V tento den. Podíváme se, co se stalo " +
                          e.getDate() +
                          ". " +
                          Dt[e.getMonth()] +
                          " v minulých letech.",
                      },
                    ];
                    return (
                      n
                        .sort(function (e, t) {
                          return e[0] - t[0];
                        })
                        .forEach(function (e) {
                          a.push({ title: "Rok " + e[0], text: "V roce " + e[0] + " " + e[1] });
                        }),
                      a.push({
                        title: "Konec pořadu",
                        text: "To bylo V tento den. Historie nám připomíná, že nic není samozřejmé. Na shledanou.",
                      }),
                      { segs: a, scene: { id: "kultura" }, src: "redakční databáze událostí" }
                    );
                  })(l);
                return ((u.params = l.getDate() + ". " + Dt[l.getMonth()]), u);
              }
              if ("tyden" === e.id)
                return (function () {
                  var e = [
                      [
                        "Svět",
                        function (e) {
                          return "zahranici" === e.cat;
                        },
                      ],
                      [
                        "Česko",
                        function (e) {
                          return "domaci" === e.cat || "region" === e.cat;
                        },
                      ],
                      [
                        "Politika a instituce",
                        function (e) {
                          return "demokracie" === S(e).p;
                        },
                      ],
                      [
                        "Ekonomika",
                        function (e) {
                          return "ekonomika" === e.cat;
                        },
                      ],
                      [
                        "Kultura",
                        function (e) {
                          return "kultura" === e.cat;
                        },
                      ],
                      [
                        "Sport",
                        function (e) {
                          return "sport" === e.cat;
                        },
                      ],
                    ],
                    t = a.filter(function (e) {
                      return !e.off && !e.untr;
                    }),
                    n = {},
                    r = [
                      {
                        title: "Souhrn týdne",
                        text: "Dobrý den, toto je souhrn týdne. Projdeme svět, Česko, politiku, ekonomiku, kulturu a sport.",
                      },
                    ];
                  if (
                    (e.forEach(function (e) {
                      var a = t
                        .filter(function (t) {
                          return !n[t.id] && e[1](t);
                        })
                        .slice(0, 2);
                      a.length &&
                        (a.forEach(function (e) {
                          n[e.id] = 1;
                        }),
                        r.push({ title: e[0], text: a.map(Bt).join(" ") }));
                    }),
                    r.length < 2)
                  )
                    throw new Error("Načtěte zdroje v kroku 1.");
                  return (
                    r.push({
                      title: "Konec souhrnu",
                      text: "To byl souhrn týdne. Pokud chcete stanici podpořit, přehled rozpočtu najdete na portálu. Na shledanou.",
                    }),
                    { segs: r, scene: null, src: "načtené zdroje RSS (v portálu archiv celého týdne)" }
                  );
                })();
              if ("sachskola" === e.id) {
                var c,
                  d = t("csSel").value;
                if ("PGN" === d) {
                  var p = t("csPgn").value.trim();
                  if (!p) throw new Error("Vložte PGN partie.");
                  c = {
                    name: "Partie",
                    pgn: p,
                    srcNote: t("csSrc").value.trim() || "partie vložená redakcí",
                  };
                  var v =
                    /\[White "([^"]*)"\][\s\S]*\[Black "([^"]*)"\]/.exec(p) ||
                    /\[Black "([^"]*)"\][\s\S]*\[White "([^"]*)"\]/.exec(p);
                  v &&
                    (c.name = /\[White/.test(v[0].slice(0, 7)) ? v[1] + " – " + v[2] : v[2] + " – " + v[1]);
                } else
                  c = ("L" === d[0] ? at : rt).filter(function (e) {
                    return e.id === d.slice(2);
                  })[0];
                return (function (e, t) {
                  var n = MiniChess.parsePGN(e.pgn),
                    a = n.tags,
                    r = [],
                    o = a.FEN || MiniChess.START,
                    i = [],
                    s = e.eco
                      ? "Vítejte u Šachové školy. Dnes si projdeme zahájení " +
                        e.name +
                        " – v katalogu " +
                        e.eco +
                        ", vhodné pro " +
                        e.lvl +
                        ". Sledujte šipky na šachovnici: ukazují plány a hrozby."
                      : "Vítejte u Šachové školy. Podíváme se na partii " +
                        (a.White && a.Black ? a.White + " proti " + a.Black : e.name) +
                        (a.Event ? ", " + a.Event : "") +
                        (a.Date ? ", " + a.Date.replace(/\.\?\?/g, "") : "") +
                        ".";
                  function l() {
                    if (i.length) {
                      var e = i[i.length - 1];
                      (r.push({
                        title: i.map(Pt).join("  "),
                        text: i
                          .map(function (e) {
                            return (
                              MiniChess.speakMove(e) +
                              (e.comment ? " " + e.comment.replace(/\s*\[%[^\]]*\]/g, "") : "")
                            );
                          })
                          .join(" "),
                        board: {
                          fenBefore: e.fenBefore,
                          fen: e.fen,
                          from: e.from,
                          to: e.to,
                          arrows: e.arrows,
                          flip: t,
                          caption: i.map(Pt).join("  "),
                        },
                      }),
                        (i = []));
                    }
                  }
                  (a._intro && (s += " " + a._intro),
                    r.push({
                      title: e.name,
                      text: s,
                      board: { fen: o, flip: t, caption: "Výchozí postavení" },
                    }),
                    n.moves.forEach(function (e) {
                      (i.push(e), (e.comment || i.length >= 4) && l());
                    }),
                    l());
                  var u =
                      a.Result && "*" !== a.Result
                        ? {
                            "1-0": "Vyhrál bílý.",
                            "0-1": "Vyhrál černý.",
                            "1/2-1/2": "Partie skončila remízou.",
                          }[a.Result]
                        : "",
                    c = n.moves[n.moves.length - 1];
                  return (
                    r.push({
                      title: "Shrnutí",
                      text:
                        (u ? u + " " : "") +
                        (e.eco
                          ? "To bylo zahájení " +
                            e.name +
                            ". Zkuste si tahy zahrát na vlastní šachovnici a hlídejte si střed, vývin figur a bezpečí krále."
                          : "Partie je hezkou ukázkou toho, jak rozhoduje rychlý vývin a otevřené linie.") +
                        " Na shledanou u Šachové školy.",
                      board: { fen: c ? c.fen : o, flip: t, caption: "Konečné postavení" },
                    }),
                    {
                      segs: r,
                      scene: { id: "skola" },
                      src: e.eco
                        ? "lekce redakce (standardní teorie zahájení)"
                        : e.srcNote || "partie ve formátu PGN",
                      params: e.name,
                    }
                  );
                })(c, t("csFlip").checked);
              }
              var k = a.filter(function (e) {
                  return !e.expired && !e.off && !e.untr;
                }),
                m = [].slice.call(document.querySelectorAll("[data-shsrc]"));
              if (m.length) {
                var h = m
                  .filter(function (e) {
                    return e.checked;
                  })
                  .map(function (e) {
                    return e.getAttribute("data-shsrc");
                  });
                k = k.filter(function (e) {
                  return e.sources.some(function (e) {
                    return h.indexOf(e) >= 0;
                  });
                });
              }
              e.cats &&
                (k = k.filter(function (t) {
                  return e.cats.indexOf(t.cat) >= 0 || (e.orRe && e.orRe.test(t.title + " " + t.summary));
                }));
              e.re &&
                (k = k.filter(function (t) {
                  return e.re.test(t.title + " " + t.summary + " " + (t.orig || ""));
                }));
              return (function (e, t, n) {
                if (!t.length)
                  throw new Error(
                    "V načtených zdrojích není nic pro tento pořad" +
                      (e.re
                        ? " – přidejte RSS zdroj, který se tématu věnuje (např. " +
                          e.d.replace(/^.*\(|\).*$/g, "") +
                          ")."
                        : ". Načtěte zdroje v kroku 1."),
                  );
                var a = new Date(),
                  r = [
                    {
                      title: e.name,
                      text: n || e.name + " – " + _t(a).toLowerCase() + ". Přinášíme to nejdůležitější.",
                    },
                  ];
                return (
                  t.slice(0, 5).forEach(function (e) {
                    r.push({ title: e.title, text: Bt(e) });
                  }),
                  r.push({
                    title: "Konec pořadu",
                    text:
                      "To byl " +
                      e.name.charAt(0).toLowerCase() +
                      e.name.slice(1) +
                      ". Odkazy na všechny zdroje najdete na portálu.",
                  }),
                  { segs: r, scene: null, src: "načtené zdroje RSS" }
                );
              })(e, k);
            })(e);
            ((Jt = {
              id: "s" + Date.now().toString(36),
              show: e.id,
              name: e.name,
              host: t("shHost").value,
              created: new Date().toISOString(),
              status: "draft",
              segs: n.segs,
              scene: n.scene,
              src: n.src,
              bmp: e.bmp,
              params: n.params || "",
            }),
              Wt(),
              (t("shMsg").textContent = ""));
          } catch (e) {
            ((Jt = null),
              Wt(),
              (t("shMsg").innerHTML = '<span style="color:var(--redt)">' + E(e.message) + "</span>"));
          }
        });
    }
  }
  function Wt() {
    var e = Jt,
      n = t("scriptBox");
    if (e) {
      n.style.display = "block";
      var a = { draft: '<span class="tag">koncept</span>', ok: '<span class="tag ok">schváleno</span>' }[
        e.status
      ];
      ((n.innerHTML =
        '<div class="row"><h2 class="sp">Scénář: ' +
        E(e.name) +
        "</h2>" +
        a +
        '</div><div class="mut">' +
        E(e.params || "") +
        " · moderuje " +
        E(SvgClip.persona(e.host).name) +
        " · zdroj: " +
        E(e.src) +
        " · " +
        e.segs.length +
        " vstupů</div>" +
        e.segs
          .map(function (t, n) {
            return (
              '<div style="margin-top:8px"><input data-sgt="' +
              n +
              '" value="' +
              E(t.title) +
              '" style="width:100%;font-weight:700;background:var(--inp);color:var(--ink);border:1px solid var(--bd);border-radius:6px;padding:5px 8px;font:inherit"' +
              ("ok" === e.status ? " disabled" : "") +
              '><textarea data-sgx="' +
              n +
              '" style="width:100%;min-height:58px;margin-top:3px;background:var(--inp);color:var(--ink);border:1px solid var(--bd);border-radius:6px;padding:6px 8px;font:inherit"' +
              ("ok" === e.status ? " disabled" : "") +
              ">" +
              E(t.text) +
              "</textarea></div>"
            );
          })
          .join("") +
        '<div class="row" style="margin-top:10px"><button id="scPlay">▶ Náhled</button>' +
        ("ok" === e.status
          ? '<button id="scEdit">Upravit (zruší schválení)</button><button class="pri" id="scAir">Zařadit do vysílání</button>'
          : '<button id="scSave">Uložit koncept</button><button class="pri" id="scOk">Schválit</button>') +
        '<button id="scDel">Smazat</button><span id="scMsg" class="mut"></span></div>'),
        n.querySelectorAll("[data-sgt]").forEach(function (t) {
          t.oninput = function () {
            e.segs[+t.getAttribute("data-sgt")].title = t.value;
          };
        }),
        n.querySelectorAll("[data-sgx]").forEach(function (t) {
          t.oninput = function () {
            e.segs[+t.getAttribute("data-sgx")].text = t.value;
          };
        }),
        (t("scPlay").onclick = function () {
          !(function (e, n) {
            var a = $t(e).filter(function (e) {
                return "show" === e.kind;
              }),
              r = 0;
            Zt && Zt.stop();
            function o() {
              if (r >= a.length) t("showNow").textContent = "Konec náhledu.";
              else {
                var e = a[r++];
                ((t("showNow").textContent = r + "/" + a.length + " · " + e.title),
                  ve(),
                  (Zt = fe(n, re(e), o)));
              }
            }
            (SvgClip.audioUnlock(), o());
          })(e, t("showStage"));
        }),
        t("scSave") &&
          (t("scSave").onclick = function () {
            (o(), (t("scMsg").textContent = "Uloženo."));
          }),
        t("scOk") &&
          (t("scOk").onclick = function () {
            ((e.status = "ok"), (e.approved = new Date().toISOString()), o(), Wt());
          }),
        t("scEdit") &&
          (t("scEdit").onclick = function () {
            ((e.status = "draft"), o(), Wt());
          }),
        t("scAir") &&
          (t("scAir").onclick = function () {
            (!(function (e) {
              if (!r.length) return ((r = $t(e)), void Y());
              var t = r.findIndex(function (e) {
                return "outro" === e.kind;
              });
              t < 0 && (t = r.length);
              (Array.prototype.splice.apply(r, [t, 0].concat($t(e))), Y());
            })(e),
              (t("scMsg").textContent = "Zařazeno před závěr relace (krok 3)."));
          }),
        (t("scDel").onclick = function () {
          ((Kt = Kt.filter(function (t) {
            return t.id !== e.id;
          })),
            qt(),
            (Jt = null),
            Wt(),
            Qt());
        }));
    } else n.style.display = "none";
    function o() {
      var t = Kt.findIndex(function (t) {
        return t.id === e.id;
      });
      (t < 0 ? Kt.unshift(e) : (Kt[t] = e), qt(), Qt());
    }
  }
  function $t(e) {
    var n = [];
    if (t("autoBmp").checked && SvgClip.BUMPERS[e.bmp]) {
      var a = De(e.bmp, e.name);
      ((a.btitle = e.name), (a.title = "Znělka: " + e.name), n.push(a));
    }
    return (
      e.segs.forEach(function (t) {
        var a = t.title + ". " + t.text;
        n.push({
          kind: "show",
          persona: e.host,
          title: t.title,
          text: t.text,
          src: e.src,
          dur: W(a) + (t.board ? 1.5 : 0),
          ok: !0,
          block: e.name,
          scene: e.scene,
          showName: e.name,
          board: t.board || null,
        });
      }),
      n
    );
  }
  function Qt() {
    t("scriptLib").innerHTML = Kt.length
      ? Kt.map(function (e) {
          return (
            '<div class="row" style="padding:5px 0;border-bottom:1px solid var(--line)"><span class="sp"><b>' +
            E(e.name) +
            '</b> <span class="mut">' +
            E(e.params || "") +
            " · " +
            new Date(e.created).toLocaleString("cs-CZ") +
            "</span></span>" +
            ("ok" === e.status
              ? '<span class="tag ok">schváleno</span>'
              : '<span class="tag">koncept</span>') +
            '<button class="sm" data-sopen="' +
            e.id +
            '">Otevřít</button></div>'
          );
        }).join("")
      : "Zatím nic.";
  }
  (t("scriptLib").addEventListener("click", function (e) {
    var t = e.target.getAttribute("data-sopen");
    t &&
      ((Jt = Kt.filter(function (e) {
        return e.id === t;
      })[0]),
      (Ut = Jt.show),
      Ft(),
      Gt(),
      Wt());
  }),
    t("showCat").addEventListener("click", function (e) {
      var t = e.target.closest("[data-show]");
      t && ((Ut = t.getAttribute("data-show")), Ft(), Gt());
    }),
    (t("shStop").onclick = function () {
      Zt && Zt.stop();
    }));
  var Xt = {
      settings: {
        on: !0,
        max: 4,
        share: 15,
        gap: 1,
        shift: !0,
        ctrv: !0,
        untr: !0,
        ban: ["Zdraví"],
        fill: "promo",
        vastUrl:
          "https://pubads.g.doubleclick.net/gampad/live/ads?iu=/NASE_SIT/zpravy&sz=640x480&output=vast&env=vp&gdfp_req=1&unviewed_position_start=1",
        vastBlock: ["hazard", "alkohol", "leky", "politika", "finance", "seznamky"],
      },
      ads: [
        {
          id: "a1",
          on: !0,
          name: "Outdoorové oblečení",
          sponsor: "Horský vítr s.r.o. (fiktivní)",
          head: "Na hory do každého počasí",
          text: "Bundy, vrstvy a obuv pro zimní turistiku. Sleva 15 % do konce měsíce.",
          icon: "jacket",
          color: "#1f6f8b",
          dur: 7,
        },
        {
          id: "a2",
          on: !0,
          name: "Zimní pneumatiky",
          sponsor: "PneuServis Sever (fiktivní)",
          head: "Zimní pneu včas, bez front",
          text: "Přezutí do 30 minut, uskladnění letních kol zdarma.",
          icon: "tire",
          color: "#2b2b2b",
          dur: 7,
        },
        {
          id: "a3",
          on: !0,
          name: "STK a emise",
          sponsor: "STK Ještědská (fiktivní)",
          head: "Technická kontrola bez čekání",
          text: "Objednejte se online, kontrola i emise na jednom místě.",
          icon: "car",
          color: "#0b5d2e",
          dur: 6,
        },
        {
          id: "a4",
          on: !0,
          name: "Vstupenky do divadla",
          sponsor: "Kulturní centrum (fiktivní)",
          head: "Večer v divadle",
          text: "Předprodej na prosinec spuštěn. Senioři a studenti se slevou.",
          icon: "ticket",
          color: "#5b2a6e",
          dur: 6,
        },
        {
          id: "a5",
          on: !0,
          name: "Sportovní potřeby",
          sponsor: "SportPark (fiktivní)",
          head: "Vybavení pro celou sezónu",
          text: "Brusle, lyže, hokejky – servis i půjčovna.",
          icon: "ball",
          color: "#b3182c",
          dur: 6,
        },
        {
          id: "a6",
          on: !0,
          name: "Lázeňské pobyty",
          sponsor: "Lázně Pohoda (fiktivní)",
          head: "Odpočinek pro tělo i duši",
          text: "Týdenní pobyty pro seniory s procedurami.",
          icon: "spa",
          color: "#2a7a8a",
          dur: 6,
        },
        {
          id: "a7",
          on: !0,
          name: "Regionální trh",
          sponsor: "Farmářský trh (fiktivní)",
          head: "Čerstvé z regionu",
          text: "Každou sobotu na náměstí. Místní zelenina, sýry a pečivo.",
          icon: "cart",
          color: "#7a5a00",
          dur: 6,
        },
      ],
      rules: [
        {
          id: "r1",
          on: !0,
          name: "Outdoor před předpovědí počasí",
          ctx: "block",
          val: "Počasí",
          pos: "before",
          ads: ["a1"],
          prio: 10,
          max: 1,
        },
        {
          id: "r1b",
          on: !0,
          name: "Outdoor po zprávách z hor",
          ctx: "scene",
          val: "hory",
          pos: "after",
          ads: ["a1", "a5"],
          prio: 7,
          max: 1,
        },
        {
          id: "r2",
          on: !0,
          name: "Pneu / STK po dopravních zprávách",
          ctx: "scene",
          val: "silnice",
          pos: "afterBlock",
          ads: ["a2", "a3"],
          prio: 9,
          max: 1,
        },
        {
          id: "r3",
          on: !0,
          name: "Pneu podle klíčových slov",
          ctx: "keywords",
          val: "pneu, náledí, sníh, Winterreifen, tyres",
          pos: "after",
          ads: ["a2"],
          prio: 6,
          max: 1,
        },
        {
          id: "r4",
          on: !0,
          name: "Kultura – vstupenky",
          ctx: "block",
          val: "Kultura",
          pos: "afterBlock",
          ads: ["a4"],
          prio: 5,
          max: 1,
        },
        {
          id: "r5",
          on: !0,
          name: "Sport – vybavení",
          ctx: "block",
          val: "Sport",
          pos: "before",
          ads: ["a5"],
          prio: 5,
          max: 1,
        },
        {
          id: "r6",
          on: !0,
          name: "Senioři – lázně",
          ctx: "purpose",
          val: "senior",
          pos: "after",
          ads: ["a6"],
          prio: 4,
          max: 1,
        },
        {
          id: "r7",
          on: !0,
          name: "Výplň před závěrem",
          ctx: "any",
          val: "",
          pos: "beforeOutro",
          ads: ["a7"],
          prio: 1,
          max: 1,
        },
        {
          id: "r8",
          on: !0,
          name: "Region – zatím neprodané místo",
          ctx: "block",
          val: "Region",
          pos: "afterBlock",
          ads: [],
          prio: 2,
          max: 1,
        },
      ],
    },
    Yt = Ce("ads_cfg") || JSON.parse(JSON.stringify(Xt)),
    en = {},
    tn = [];
  function nn() {
    Ce("ads_cfg", Yt);
  }
  Yt.settings = Object.assign({}, Xt.settings, Yt.settings);
  var an = {
      block: "Blok (kategorie)",
      scene: "Pozadí (scéna)",
      category: "Kategorie zprávy",
      purpose: "Účel (označení)",
      tone: "Míra sporu",
      keywords: "Klíčová slova",
      any: "Kdekoli",
    },
    rn = {
      before: "Před zprávu",
      after: "Za zprávu",
      afterBlock: "Za konec bloku",
      beforeOutro: "Před závěr relace",
    },
    on = {
      jacket: "bunda",
      tire: "pneumatika",
      car: "auto / STK",
      ticket: "vstupenka",
      ball: "sport",
      spa: "lázně",
      cart: "nákup",
      bank: "banka",
    };
  function sn(e) {
    return Yt.ads.filter(function (t) {
      return t.id === e;
    })[0];
  }
  function ln(e, t) {
    var n = t.story,
      a = S(n),
      r = (n.title + " " + n.summary + " " + (n.orig || "")).toLowerCase();
    return (
      "any" === e.ctx ||
      ("block" === e.ctx
        ? t.block === e.val
        : "scene" === e.ctx
          ? x(t).id === e.val
          : "category" === e.ctx
            ? n.cat === e.val
            : "purpose" === e.ctx
              ? a.p === e.val
              : "tone" === e.ctx
                ? a.t === e.val
                : "keywords" === e.ctx &&
                  e.val
                    .split(",")
                    .map(function (e) {
                      return e.trim().toLowerCase();
                    })
                    .filter(Boolean)
                    .some(function (e) {
                      return r.indexOf(e) >= 0;
                    }))
    );
  }
  var un = null;
  function cn(e, t, n, a) {
    return (
      "<input " +
      e +
      ' value="' +
      E(null == t ? "" : t) +
      '"' +
      (a ? ' type="' + a + '"' : "") +
      ' style="width:' +
      (n || "100%") +
      ';background:var(--inp);color:var(--ink);border:1px solid var(--bd);border-radius:6px;padding:4px 6px;font:inherit">'
    );
  }
  function dn(e, t) {
    return Object.keys(e)
      .map(function (n) {
        return '<option value="' + n + '"' + (n === t ? " selected" : "") + ">" + E(e[n]) + "</option>";
      })
      .join("");
  }
  function pn() {
    var e = Yt.settings;
    ((t("asFill").value = e.fill),
      (t("asVast").value = e.vastUrl),
      (t("asVastBox").style.display = "vast" === e.fill ? "block" : "none"),
      (t("asVBlock").innerHTML = Object.keys(mn)
        .map(function (t) {
          return (
            '<label class="chk"><input type="checkbox" data-vb="' +
            t +
            '"' +
            (e.vastBlock.indexOf(t) >= 0 ? " checked" : "") +
            ">" +
            E(mn[t]) +
            "</label>"
          );
        })
        .join("")),
      (t("asOn").checked = e.on),
      (t("asMax").value = e.max),
      (t("asShare").value = e.share),
      (t("asGap").value = e.gap),
      (t("asShift").checked = e.shift),
      (t("asCtrv").checked = e.ctrv),
      (t("asUntr").checked = e.untr),
      (t("asBan").innerHTML = Object.keys(o)
        .map(function (t) {
          var n = o[t];
          return (
            '<label class="chk"><input type="checkbox" data-ban="' +
            E(n) +
            '"' +
            (e.ban.indexOf(n) >= 0 ? " checked" : "") +
            ">" +
            E(n) +
            "</label>"
          );
        })
        .join("")),
      (t("tAds").querySelector("tbody").innerHTML = Yt.ads
        .map(function (e, t) {
          return (
            '<tr><td><input type="checkbox" data-aon="' +
            t +
            '"' +
            (e.on ? " checked" : "") +
            "></td><td>" +
            cn('data-af="name" data-ai="' + t + '"', e.name) +
            '<div style="margin-top:3px">' +
            cn('data-af="sponsor" data-ai="' + t + '"', e.sponsor) +
            "</div></td><td>" +
            cn('data-af="head" data-ai="' + t + '"', e.head) +
            '<div style="margin-top:3px">' +
            cn('data-af="text" data-ai="' + t + '"', e.text) +
            '</div></td><td><select data-af="icon" data-ai="' +
            t +
            '" style="background:var(--inp);color:var(--ink);border:1px solid var(--bd);border-radius:6px;padding:4px;font:inherit">' +
            dn(on, e.icon) +
            '</select> <input type="color" data-af="color" data-ai="' +
            t +
            '" value="' +
            E(e.color) +
            '"></td><td>' +
            cn('data-af="dur" data-ai="' + t + '"', e.dur, "56px", "number") +
            ' s</td><td style="white-space:nowrap"><button class="sm" data-aprev="' +
            t +
            '">▶</button><button class="sm" data-adel="' +
            t +
            '">✕</button></td></tr>'
          );
        })
        .join("")));
    var n =
      'style="background:var(--inp);color:var(--ink);border:1px solid var(--bd);border-radius:6px;padding:4px;font:inherit"';
    ((t("tRules").querySelector("tbody").innerHTML = Yt.rules
      .map(function (e, t) {
        return (
          '<tr><td><input type="checkbox" data-ron="' +
          t +
          '"' +
          (e.on ? " checked" : "") +
          "></td><td>" +
          cn('data-rf="name" data-ri="' + t + '"', e.name) +
          '</td><td><select data-rf="ctx" data-ri="' +
          t +
          '" ' +
          n +
          ">" +
          dn(an, e.ctx) +
          "</select></td><td>" +
          (function (e, t) {
            var n =
              'style="max-width:160px;background:var(--inp);color:var(--ink);border:1px solid var(--bd);border-radius:6px;padding:4px;font:inherit"';
            if ("block" === e.ctx) {
              var a = {};
              return (
                Object.keys(o).forEach(function (e) {
                  a[o[e]] = o[e];
                }),
                (a["Hlavní zprávy"] = "Hlavní zprávy"),
                '<select data-rv="' + t + '" ' + n + ">" + dn(a, e.val) + "</select>"
              );
            }
            if ("scene" === e.ctx)
              return '<select data-rv="' + t + '" ' + n + ">" + dn(SvgClip.SCENES, e.val) + "</select>";
            if ("category" === e.ctx)
              return '<select data-rv="' + t + '" ' + n + ">" + dn(o, e.val) + "</select>";
            if ("purpose" === e.ctx) {
              var r = {};
              return (
                Object.keys(m).forEach(function (e) {
                  r[e] = A("p", e).t;
                }),
                '<select data-rv="' + t + '" ' + n + ">" + dn(r, e.val) + "</select>"
              );
            }
            if ("tone" === e.ctx) {
              var i = {};
              return (
                Object.keys(h).forEach(function (e) {
                  i[e] = A("t", e).t;
                }),
                '<select data-rv="' + t + '" ' + n + ">" + dn(i, e.val) + "</select>"
              );
            }
            return "keywords" === e.ctx
              ? cn('data-rv="' + t + '" placeholder="slova oddělená čárkou"', e.val)
              : '<span class="mut">—</span>';
          })(e, t) +
          '</td><td><select data-rf="pos" data-ri="' +
          t +
          '" ' +
          n +
          ">" +
          dn(rn, e.pos) +
          '</select></td><td><div style="max-height:64px;overflow:auto;min-width:170px">' +
          Yt.ads
            .map(function (n) {
              return (
                '<label class="chk" style="font-size:12px;display:flex;white-space:nowrap"><input type="checkbox" data-rad="' +
                t +
                '" value="' +
                n.id +
                '"' +
                (e.ads.indexOf(n.id) >= 0 ? " checked" : "") +
                ">" +
                E(n.name) +
                "</label>"
              );
            })
            .join("") +
          "</div></td><td>" +
          cn('data-rf="prio" data-ri="' + t + '"', e.prio, "52px", "number") +
          "</td><td>" +
          cn('data-rf="max" data-ri="' + t + '"', e.max, "52px", "number") +
          '</td><td><button class="sm" data-rdel="' +
          t +
          '">✕</button></td></tr>'
        );
      })
      .join("")),
      vn());
  }
  function vn() {
    r.length
      ? (t("adLog").innerHTML = tn.length
          ? tn
              .map(function (e) {
                return (
                  '<div style="padding:4px 0;border-bottom:1px solid var(--line)">' +
                  ("ok" === e[0]
                    ? '<span class="tag ok">vloženo</span> '
                    : '<span class="tag">vynecháno</span> ') +
                  E(e[3]) +
                  "</div>"
                );
              })
              .join("")
          : "Žádné pravidlo se v tomto programu neuplatnilo.")
      : (t("adLog").textContent = "Sestavte program (krok 3).");
  }
  function kn() {
    (nn(), pn());
  }
  (["asOn", "asShift", "asCtrv", "asUntr"].forEach(function (e) {
    t(e).onchange = function () {
      var t = { asOn: "on", asShift: "shift", asCtrv: "ctrv", asUntr: "untr" }[e];
      ((Yt.settings[t] = this.checked), kn());
    };
  }),
    ["asMax", "asShare", "asGap"].forEach(function (e) {
      t(e).onchange = function () {
        var t = { asMax: "max", asShare: "share", asGap: "gap" }[e];
        ((Yt.settings[t] = Math.max(0, +this.value || 0)), kn());
      };
    }),
    (t("asFill").onchange = function () {
      ((Yt.settings.fill = this.value), kn());
    }),
    (t("asVast").onchange = function () {
      ((Yt.settings.vastUrl = this.value.trim()), nn());
    }),
    t("asVBlock").addEventListener("change", function (e) {
      var t = e.target.getAttribute("data-vb");
      if (t) {
        var n = Yt.settings.vastBlock;
        (e.target.checked ? n.indexOf(t) < 0 && n.push(t) : n.splice(n.indexOf(t), 1), nn());
      }
    }),
    t("asBan").addEventListener("change", function (e) {
      var t = e.target.getAttribute("data-ban");
      if (t) {
        var n = Yt.settings.ban;
        (e.target.checked ? n.indexOf(t) < 0 && n.push(t) : n.splice(n.indexOf(t), 1), kn());
      }
    }),
    t("tAds").addEventListener("change", function (e) {
      var t = e.target,
        n = t.getAttribute("data-ai"),
        a = t.getAttribute("data-af"),
        r = t.getAttribute("data-aon");
      if (null != r) return ((Yt.ads[+r].on = t.checked), void kn());
      null != n &&
        ((Yt.ads[+n][a] = "dur" === a ? Math.max(2, +t.value || 6) : t.value),
        nn(),
        "text" !== a && "head" !== a && "name" !== a && "sponsor" !== a && pn());
    }),
    t("tAds").addEventListener("click", function (e) {
      var n,
        a = e.target.getAttribute("data-aprev"),
        r = e.target.getAttribute("data-adel");
      if (
        (null != a &&
          ((n = Yt.ads[+a]),
          un && un.stop(),
          SvgClip.audioUnlock(),
          (un = new SvgClip.Bumper(
            t("adStage"),
            {
              type: "reklama",
              title: n.head,
              sub: n.text,
              sponsor: n.sponsor,
              color: n.color,
              icon: n.icon,
              duration: +n.dur || 6,
              ticker: "REKLAMA · " + n.sponsor,
            },
            { music: t("bmpMusic").checked, volume: (+t("bmpVol").value / 100) * 0.8 },
          ))),
        null != r)
      ) {
        var o = Yt.ads[+r].id;
        (Yt.ads.splice(+r, 1),
          Yt.rules.forEach(function (e) {
            e.ads = e.ads.filter(function (e) {
              return e !== o;
            });
          }),
          kn());
      }
    }),
    (t("adAdd").onclick = function () {
      (Yt.ads.push({
        id: "a" + Date.now().toString(36),
        on: !0,
        name: "Nový spot",
        sponsor: "Zadavatel",
        head: "Titulek reklamy",
        text: "Krátký text spotu.",
        icon: "cart",
        color: "#1f6feb",
        dur: 6,
      }),
        kn());
    }),
    t("tRules").addEventListener("change", function (e) {
      var t = e.target,
        n = t.getAttribute("data-ri"),
        a = t.getAttribute("data-rf"),
        r = t.getAttribute("data-ron"),
        o = t.getAttribute("data-rv"),
        i = t.getAttribute("data-rad");
      if (null != r) return ((Yt.rules[+r].on = t.checked), void kn());
      if (null != o) return ((Yt.rules[+o].val = t.value), void nn());
      if (null != i) {
        var s = Yt.rules[+i];
        return (
          t.checked
            ? s.ads.indexOf(t.value) < 0 && s.ads.push(t.value)
            : (s.ads = s.ads.filter(function (e) {
                return e !== t.value;
              })),
          void nn()
        );
      }
      if (null != n) {
        var l = Yt.rules[+n];
        ((l[a] = "prio" === a || "max" === a ? Math.max(0, +t.value || 0) : t.value),
          "ctx" === a
            ? ((l.val =
                "ctx" === a && "block" === t.value
                  ? "Domácí"
                  : "scene" === t.value
                    ? "ulice"
                    : "category" === t.value
                      ? "domaci"
                      : "purpose" === t.value
                        ? "info"
                        : "tone" === t.value
                          ? "neutral"
                          : ""),
              kn())
            : nn());
      }
    }),
    t("tRules").addEventListener("click", function (e) {
      var t = e.target.getAttribute("data-rdel");
      null != t && (Yt.rules.splice(+t, 1), kn());
    }),
    (t("ruAdd").onclick = function () {
      (Yt.rules.push({
        id: "r" + Date.now().toString(36),
        on: !0,
        name: "Nové pravidlo",
        ctx: "keywords",
        val: "",
        pos: "after",
        ads: [],
        prio: 3,
        max: 1,
      }),
        kn());
    }),
    (t("adRebuild").onclick = function () {
      (Q(), vn());
    }),
    (t("adReset").onclick = function () {
      ((Yt = JSON.parse(JSON.stringify(Xt))), kn());
    }),
    (t("adExport").onclick = function () {
      var e = JSON.stringify(Yt, null, 1);
      (navigator.clipboard ? navigator.clipboard.writeText(e) : Promise.reject()).then(
        function () {
          ((t("adExport").textContent = "✔ Zkopírováno"),
            setTimeout(function () {
              t("adExport").textContent = "Export nastavení (JSON)";
            }, 1500));
        },
        function () {
          ((t("adImport").style.display = "block"), (t("adImport").value = e));
        },
      );
    }),
    (t("adImportBtn").onclick = function () {
      var e = t("adImport");
      if ("block" === e.style.display)
        try {
          var n = JSON.parse(e.value);
          if (!n.ads || !n.rules || !n.settings) throw 0;
          ((Yt = n), kn(), (e.style.display = "none"));
        } catch (t) {
          e.value = "Neplatný JSON: " + e.value;
        }
      else e.style.display = "block";
    }));
  var mn = {
    hazard: "Hazard a sázky",
    alkohol: "Alkohol a tabák",
    leky: "Léky a zdravotní tvrzení",
    politika: "Politická reklama",
    finance: "Rizikové půjčky a krypto",
    seznamky: "Seznamky a obsah pro dospělé",
  };
  function hn(e) {
    if (!e || !e.story) return { kontext: "vypln", blok: "zaver" };
    var t = e.story;
    return {
      kontext: t.cat,
      blok: O(e.block || "").replace(/[^a-z]+/g, "_"),
      scena: x(e).id,
      ucel: S(t).p,
      jazyk: p,
    };
  }
  function fn(e) {
    var t = Yt.settings,
      n = hn(e),
      a = Object.keys(n)
        .map(function (e) {
          return e + "=" + n[e];
        })
        .join("&");
    return (
      t.vastUrl +
      (t.vastUrl.indexOf("?") >= 0 ? "&" : "?") +
      "cust_params=" +
      encodeURIComponent(a) +
      "&correlator=" +
      Date.now()
    );
  }
  function yn(e, t) {
    var n = Yt.settings;
    if ("promo" === n.fill)
      return {
        id: "promo",
        promo: !0,
        name: "Upoutávka stanice",
        sponsor: ze,
        head: "Podpořte nezávislé vysílání",
        text: "Fungujeme jen z dobrovolných příspěvků – přehled rozpočtu najdete na portálu.",
        icon: "bank",
        color: "#1f4fbf",
        dur: 6,
        on: !0,
      };
    if ("vast" === n.fill) {
      var a = hn(t);
      return {
        id: "vast",
        vast: !0,
        url: fn(t),
        name: "Externí síť (VAST)",
        sponsor: "externí reklamní síť",
        head: "Externí spot",
        text: "kontext=" + a.kontext + (a.scena ? ", scéna=" + a.scena : ""),
        icon: "cart",
        color: "#444",
        dur: 15,
        on: !0,
      };
    }
    return null;
  }
  var gn = [
      { k: "pocasi", n: "Před předpovědí počasí", ctx: "block", val: "Počasí", pos: "before", price: 250 },
      { k: "hory", n: "Po zprávách z hor", ctx: "scene", val: "hory", pos: "after", price: 200 },
      {
        k: "doprava",
        n: "Za blokem s dopravními zprávami",
        ctx: "scene",
        val: "silnice",
        pos: "afterBlock",
        price: 220,
      },
      {
        k: "region",
        n: "Za regionálními zprávami",
        ctx: "block",
        val: "Region",
        pos: "afterBlock",
        price: 180,
      },
      { k: "sport", n: "Před sportem", ctx: "block", val: "Sport", pos: "before", price: 180 },
      { k: "kultura", n: "Za kulturou", ctx: "block", val: "Kultura", pos: "afterBlock", price: 150 },
      { k: "senior", n: "Ke zprávám pro seniory", ctx: "purpose", val: "senior", pos: "after", price: 160 },
      { k: "vypln", n: "Kdekoli – před závěrem relace", ctx: "any", val: "", pos: "beforeOutro", price: 90 },
    ],
    bn = [
      ["hazard", /sázk|sazk|kasin|loteri|výherní automat|poker|bet\b/i],
      ["alkohol", /alkohol|pivo|piva|víno|vína|vodk|rum\b|cigaret|tabák|vape|e-cig|doutník/i],
      ["leky", /na předpis|antibiotik|vyléčí|zaručeně zhubnete|zázračn|léčí rakovin|bez lékaře/i],
      ["politika", /volte|volby|kandidát|stran[auěy]\b|hnutí|referend/i],
      ["finance", /půjčk|pujck|úvěr bez|bez registru|krypto|forex|rychlé peníze|zaručený výnos/i],
      ["seznamky", /seznamk|erotick|pro dospělé|18\+/i],
    ];
  function zn(e) {
    return bn
      .filter(function (t) {
        return t[1].test(e);
      })
      .map(function (e) {
        return mn[e[0]];
      });
  }
  var jn = Ce("inz_acc"),
    wn = Ce("inz_orders") || [],
    xn = Ce("ad_stats") || {};
  function Sn(e) {
    return (
      gn.filter(function (t) {
        return t.k === e;
      })[0] || gn[0]
    );
  }
  function Cn() {
    var e = new Date();
    return e.getFullYear() + "-" + ("0" + (e.getMonth() + 1)).slice(-2) + "-" + ("0" + e.getDate()).slice(-2);
  }
  function xe(e) {
    return Math.round(e).toLocaleString("cs-CZ") + " Kč";
  }
  function An() {
    (Ce("inz_acc", jn), Ce("inz_orders", wn));
  }
  function Mn() {
    if (!jn)
      return (
        (t("inzAccBox").innerHTML =
          '<h2>Registrace inzerenta</h2><label>Název firmy</label><input id="iaName" placeholder="např. Pneuservis Novák s.r.o."><label>IČO (kontroluje se kontrolní číslice)</label><input id="iaIco" inputmode="numeric" maxlength="8" placeholder="8 číslic"><label>Kontaktní e-mail</label><input id="iaMail" type="email"><label>Obor</label><select id="iaObor"><option>Služby a řemesla</option><option>Obchod</option><option>Kultura a volný čas</option><option>Doprava a auto</option><option>Cestovní ruch</option><option>Jiné</option></select><label class="chk" style="margin-top:10px"><input type="checkbox" id="iaOk"> Souhlasím s pravidly inzerce (charta: reklama vždy označená, bez zakázaných kategorií)</label><div class="row" style="margin-top:8px"><button class="pri" id="iaReg">Založit účet</button><span id="iaMsg" class="mut"></span></div>'),
        (t("iaReg").onclick = function () {
          var e = t("iaName").value.trim(),
            n = t("iaIco").value.trim(),
            a = t("iaMail").value.trim();
          e && /\S+@\S+\.\S+/.test(a)
            ? !(function (e) {
                if (((e = String(e).replace(/\s/g, "")), !/^\d{8}$/.test(e))) return !1;
                for (var t = 0, n = 0; n < 7; n++) t += +e[n] * (8 - n);
                return (11 - (t % 11)) % 10 === +e[7];
              })(n)
              ? (t("iaMsg").textContent = "IČO nemá platnou kontrolní číslici.")
              : t("iaOk").checked
                ? ((jn = {
                    id: "adv" + Date.now().toString(36),
                    name: e,
                    ico: n,
                    mail: a,
                    obor: t("iaObor").value,
                    since: Cn(),
                  }),
                  An(),
                  On())
                : (t("iaMsg").textContent = "Potvrďte pravidla inzerce.")
            : (t("iaMsg").textContent = "Vyplňte název a platný e-mail.");
        }),
        void (t("inzOrderBox").innerHTML =
          '<h2>Nová objednávka</h2><p class="mut">Nejdřív založte účet inzerenta.</p>')
      );
    ((t("inzAccBox").innerHTML =
      '<div class="row"><h2 class="sp">Účet: ' +
      E(jn.name) +
      '</h2><button class="sm" id="iaOut">Odhlásit / smazat účet</button></div><div class="mut">IČO ' +
      E(jn.ico) +
      " · " +
      E(jn.mail) +
      " · " +
      E(jn.obor) +
      " · ověření firmy v ARES proběhne v portálu na hostingu</div>"),
      (t("iaOut").onclick = function () {
        ((jn = null), An(), On());
      }),
      (function () {
        var e = Cn(),
          n = new Date(Date.now() + 11232e5).toISOString().slice(0, 10);
        function a() {
          var e,
            n,
            a = Sn(t("ioCtx").value),
            r =
              ((e = t("ioFrom").value),
              (n = t("ioTo").value),
              Math.max(1, Math.round((new Date(n) - new Date(e)) / 864e5) + 1)),
            o = r * Math.max(1, +t("ioPerDay").value || 1),
            i = o * a.price;
          t("ioCalc").innerHTML =
            "Maximálně <b>" +
            o +
            "</b> odvysílání (" +
            r +
            " dní × " +
            (+t("ioPerDay").value || 1) +
            ") × " +
            a.price +
            " Kč = <b>" +
            xe(i) +
            "</b> bez DPH, " +
            xe(1.21 * i) +
            " s DPH. Platí se jen skutečně odvysílané spoty (ukázkové ceny).";
          var s = zn(t("ioHead").value + " " + t("ioText").value);
          t("ioWarn").innerHTML = s.length
            ? '<div class="tag red" style="display:block;margin-top:6px;white-space:normal">Text odpovídá zakázané kategorii: ' +
              E(s.join(", ")) +
              " – redakce objednávku nejspíš zamítne.</div>"
            : "";
        }
        function r() {
          return {
            head: t("ioHead").value.trim(),
            text: t("ioText").value.trim(),
            icon: t("ioIcon").value,
            color: t("ioColor").value,
            dur: +t("ioDur").value,
          };
        }
        ((t("inzOrderBox").innerHTML =
          '<h2>Nová objednávka spotu</h2><label>Kdy se má spot vysílat (kontext)</label><select id="ioCtx">' +
          gn
            .map(function (e) {
              return '<option value="' + e.k + '">' + E(e.n) + " – " + e.price + " Kč / odvysílání</option>";
            })
            .join("") +
          '</select><label>Titulek spotu (max. 40 znaků)</label><input id="ioHead" maxlength="40" placeholder="např. Zimní pneu včas, bez front"><label>Text spotu (max. 110 znaků)</label><input id="ioText" maxlength="110" placeholder="Krátké sdělení, adresa nebo web"><div class="row" style="gap:10px"><div class="sp"><label>Ikona</label><select id="ioIcon">' +
          dn(on, "cart") +
          '</select></div><div><label>Barva</label><input type="color" id="ioColor" value="#1f6f8b" style="width:60px;height:34px"></div><div><label>Délka</label><select id="ioDur"><option value="6">6 s</option><option value="8">8 s</option><option value="10">10 s</option></select></div></div><div class="row" style="gap:10px"><div class="sp"><label>Od</label><input type="date" id="ioFrom" value="' +
          e +
          '"></div><div class="sp"><label>Do</label><input type="date" id="ioTo" value="' +
          n +
          '"></div><div><label>Max. za den</label><input type="number" id="ioPerDay" min="1" max="12" value="3" style="width:80px"></div></div><div id="ioCalc" class="note" style="margin-top:10px"></div><div id="ioWarn"></div><div class="row" style="margin-top:8px"><button id="ioPrev">▶ Náhled</button><button class="pri" id="ioSend">Odeslat ke schválení</button><span id="ioMsg" class="mut"></span></div>'),
          ["ioCtx", "ioFrom", "ioTo", "ioPerDay", "ioHead", "ioText"].forEach(function (e) {
            t(e).oninput = a;
          }),
          a(),
          (t("ioPrev").onclick = function () {
            var e = r();
            Ln("inzStage", {
              head: e.head || "Titulek spotu",
              text: e.text || "Text spotu",
              sponsor: jn.name,
              icon: e.icon,
              color: e.color,
              dur: e.dur,
            });
          }),
          (t("ioSend").onclick = function () {
            var e = r();
            if (e.head && e.text) {
              var n = Sn(t("ioCtx").value);
              (wn.unshift({
                id: "o" + Date.now().toString(36),
                adv: jn.id,
                advName: jn.name,
                ico: jn.ico,
                ctx: n.k,
                price: n.price,
                from: t("ioFrom").value,
                to: t("ioTo").value,
                perDay: +t("ioPerDay").value || 1,
                head: e.head,
                text: e.text,
                icon: e.icon,
                color: e.color,
                dur: e.dur,
                status: "pending",
                ban: zn(e.head + " " + e.text),
                created: new Date().toISOString(),
              }),
                An(),
                On(),
                t("ioMsg") && (t("ioMsg").textContent = ""));
            } else t("ioMsg").textContent = "Vyplňte titulek i text.";
          }));
      })());
  }
  var Tn = {
    pending: ["čeká na schválení", ""],
    ok: ["schváleno – ve vysílání", "ok"],
    rej: ["zamítnuto", "red"],
    end: ["ukončeno", ""],
  };
  function Pn() {
    var e = wn.filter(function (e) {
      return jn && e.adv === jn.id;
    });
    t("tOrders").querySelector("tbody").innerHTML =
      e
        .map(function (e) {
          var t = xn["o_" + e.id] || 0;
          return (
            "<tr><td><b>" +
            E(e.head) +
            '</b><div class="mut">' +
            E(e.text) +
            "</div></td><td>" +
            E(Sn(e.ctx).n) +
            "</td><td>" +
            e.from +
            " – " +
            e.to +
            '<div class="mut">max. ' +
            e.perDay +
            '/den</div></td><td><span class="tag ' +
            Tn[e.status][1] +
            '">' +
            Tn[e.status][0] +
            "</span>" +
            (e.reason ? '<div class="mut">' + E(e.reason) + "</div>" : "") +
            "</td><td>" +
            t +
            "×</td><td>" +
            xe(t * e.price) +
            "</td></tr>"
          );
        })
        .join("") || '<tr><td colspan="6" class="mut">Zatím žádné objednávky.</td></tr>';
  }
  t("inzQueue").addEventListener("click", function (e) {
    var t = e.target,
      n = t.getAttribute("data-qa"),
      a = t.getAttribute("data-qx"),
      r = t.getAttribute("data-qp");
    if (null != r) {
      var o = wn[+r];
      Ln("inzStage", {
        head: o.head,
        text: o.text,
        sponsor: o.advName,
        icon: o.icon,
        color: o.color,
        dur: o.dur,
      });
    }
    if (null != n) {
      if (
        ![].slice.call(document.querySelectorAll('[data-qc="' + n + '"]')).every(function (e) {
          return e.checked;
        })
      )
        return (
          (t.textContent = "Zaškrtněte kontrolu"),
          void setTimeout(function () {
            t.textContent = "Schválit";
          }, 1500)
        );
      var i = wn[+n],
        s = Sn(i.ctx),
        l = "o_" + i.id;
      ((i.status = "ok"),
        Yt.ads.push({
          id: l,
          on: !0,
          name: i.head,
          sponsor: i.advName,
          head: i.head,
          text: i.text,
          icon: i.icon,
          color: i.color,
          dur: i.dur,
          order: i.id,
        }),
        Yt.rules.push({
          id: "r_" + i.id,
          on: !0,
          name: "Objednávka: " + i.advName + " – " + s.n,
          ctx: s.ctx,
          val: s.val,
          pos: s.pos,
          ads: [l],
          prio: 20,
          max: 1,
          from: i.from,
          to: i.to,
          perDay: i.perDay,
        }),
        nn(),
        An(),
        pn(),
        On());
    }
    if (null != a) {
      var u = wn[+a];
      ((u.status = "rej"),
        (u.reason = (
          document.querySelector('[data-qr="' + a + '"]').value || "nesplňuje pravidla inzerce"
        ).trim()),
        An(),
        On());
    }
  });
  var Nn,
    En = null;
  function Ln(e, n) {
    (En && En.stop(),
      SvgClip.audioUnlock(),
      (En = new SvgClip.Bumper(
        t(e),
        {
          type: "reklama",
          title: n.head,
          sub: n.text,
          sponsor: n.sponsor,
          color: n.color,
          icon: n.icon,
          duration: +n.dur || 6,
          ticker: "REKLAMA · " + n.sponsor,
        },
        { music: t("bmpMusic").checked, volume: (+t("bmpVol").value / 100) * 0.8 },
      )));
  }
  function On() {
    var e;
    (Mn(),
      Pn(),
      (e = wn.filter(function (e) {
        return "pending" === e.status;
      })),
      (t("inzQueue").innerHTML = e.length
        ? e
            .map(function (e) {
              var t = wn.indexOf(e);
              return (
                '<div style="border:1px solid var(--bd);border-radius:10px;padding:10px;margin-bottom:10px;color:var(--ink)"><b>' +
                E(e.head) +
                '</b><div class="mut">' +
                E(e.text) +
                '</div><div class="mut" style="margin:4px 0">' +
                E(e.advName) +
                " (IČO " +
                E(e.ico) +
                ") · " +
                E(Sn(e.ctx).n) +
                " · " +
                e.from +
                " – " +
                e.to +
                "</div>" +
                (e.ban.length
                  ? '<div class="tag red" style="white-space:normal">Možná zakázaná kategorie: ' +
                    E(e.ban.join(", ")) +
                    "</div>"
                  : '<span class="tag ok">automatická kontrola bez nálezu</span>') +
                '<div style="margin-top:6px"><label class="chk"><input type="checkbox" data-qc="' +
                t +
                '"> Není v zakázané kategorii</label><label class="chk"><input type="checkbox" data-qc="' +
                t +
                '"> Tvrzení jsou pravdivá a ověřitelná</label><label class="chk"><input type="checkbox" data-qc="' +
                t +
                '"> Inzerent ověřen (IČO, smlouva)</label></div><div class="row" style="margin-top:6px"><button class="sm" data-qp="' +
                t +
                '">▶ Náhled</button><button class="sm pri" data-qa="' +
                t +
                '">Schválit</button><input data-qr="' +
                t +
                '" placeholder="důvod zamítnutí" style="flex:1;min-width:120px;background:var(--inp);color:var(--ink);border:1px solid var(--bd);border-radius:6px;padding:4px 6px;font:inherit"><button class="sm" data-qx="' +
                t +
                '">Zamítnout</button></div></div>'
              );
            })
            .join("")
        : "Žádné objednávky nečekají na schválení."),
      (t("inzBan").innerHTML =
        Object.keys(mn)
          .map(function (e) {
            return '<span class="tag red">' + E(mn[e]) + "</span>";
          })
          .join("") +
        '<p style="margin:6px 0 0">Platí pro vlastní spoty i pro externí síť. Reklama se nikdy nevkládá hned za citlivou zprávu a vždy je označena.</p>'));
  }
  function Rn() {
    t("legend").innerHTML =
      "<h3>Účel</h3>" +
      Object.keys(m)
        .map(function (e) {
          return '<div class="legrow">' + C(A("p", e)) + "<span>" + E(m[e].d) + "</span></div>";
        })
        .join("") +
      "<h3>Míra sporu</h3>" +
      Object.keys(h)
        .map(function (e) {
          return '<div class="legrow">' + C(A("t", e)) + "<span>" + E(h[e].d) + "</span></div>";
        })
        .join("");
  }
  (pn(),
    On(),
    (t("lvTk").onchange = function () {
      ((Ve.tk = this.checked), te && te.setTicker && te.setTicker(Ve.tk ? Je(r[ee]) : []));
    }),
    (t("lvBrk").onchange = function () {
      ((Ve.brk = this.checked), te && te.setBreaking && te.setBreaking(Ze()));
    }),
    (t("lvLive").onchange = function () {
      ((Ve.live = this.checked), Fe());
    }),
    (t("brkOn").onclick = function () {
      ((Ie = t("brkTxt").value.trim()),
        (Ve.brk = !0),
        (t("lvBrk").checked = !0),
        te && te.setBreaking && te.setBreaking(Ze()));
    }),
    (t("brkOff").onclick = function () {
      ((Ie = ""), (Ve.brk = !1), (t("lvBrk").checked = !1), te && te.setBreaking && te.setBreaking(null));
    }),
    (t("donSim").onchange = function () {
      We = this.checked;
    }),
    (t("persMode").onchange = function () {
      Ce("persona_mode", (Ye = this.value));
    }),
    t("persGrid").addEventListener("click", function (e) {
      var n,
        a,
        r,
        o = e.target.getAttribute("data-pdemo"),
        i = e.target.getAttribute("data-puse");
      (o &&
        ((n = o),
        (a = SvgClip.persona(n)),
        (r = {
          kind: "show",
          persona: n,
          title: a.name,
          text:
            "Dobrý den, jsem " +
            a.name +
            ", virtuální " +
            ("f" === a.g ? "moderátorka" : "moderátor") +
            " stanice " +
            ze +
            ". " +
            a.bio +
            " Nejsem skutečný člověk – jsem postava vytvořená počítačem a vždy to tak bude označeno.",
          src: "",
          block: a.blocks[0],
        }),
        nt && nt.stop(),
        SvgClip.audioUnlock(),
        ve(),
        (nt = fe(t("persStage"), re(r))),
        t("persStage").scrollIntoView({ behavior: "smooth", block: "center" })),
        i && ((Ye = i), Ce("persona_mode", i), (t("persMode").value = i)));
    }),
    (Nn = t("persGrid")) &&
      ((Nn.innerHTML = ""),
      SvgClip.PERSONAS.concat(SvgClip.NEAKTIVNI).forEach(function (t, n) {
        var a,
          r = document.createElement("div");
        ((r.className = "card pers"),
          (r.innerHTML =
            '<div class="pimg"></div><div><h2 style="margin:0">' +
            E(t.name) +
            ' <span class="tag acc">virtuální postava · AI</span>' +
            (SvgClip.STAVY[t.stav] ? ' <span class="tag">' + SvgClip.STAVY[t.stav] + "</span>" : "") +
            '</h2><div class="mut">' +
            E(t.role) +
            " · vzhled " +
            t.age +
            ' let</div><p style="margin:8px 0">' +
            E(t.bio) +
            '</p><p class="mut" style="margin:0 0 6px"><i>„' +
            E(t.motto) +
            "“</i></p><div>" +
            t.blocks
              .map(function (e) {
                return '<span class="tag">' + E(e) + "</span>";
              })
              .join("") +
            '</div><div class="mut" style="margin-top:6px">Pořady: ' +
            E(
              ((a = t.id),
              (void 0 !== Nt ? Nt : [])
                .filter(function (e) {
                  return e.host === a;
                })
                .map(function (e) {
                  return e.name;
                })).join(", ") || "zprávy",
            ) +
            '</div><div class="mut">Odvysíláno v tomto prohlížeči: <b>' +
            (et[t.id] || 0) +
            '</b> vstupů</div><div class="row" style="margin-top:8px' +
            (SvgClip.NEAKTIVNI.indexOf(t) >= 0 ? ";display:none" : "") +
            '"><button class="sm pri" data-pdemo="' +
            t.id +
            '">▶ Představení</button><button class="sm" data-puse="' +
            t.id +
            '">Moderuje celou relaci</button></div></div>'),
          Nn.appendChild(r),
          SvgClip.Portrait(r.querySelector(".pimg"), t, e.svetly, 977 * n + 13));
      }),
      (t("persMode").innerHTML =
        '<option value="auto">automaticky podle bloku</option>' +
        SvgClip.PERSONAS.map(function (e) {
          return '<option value="' + e.id + '">' + E(e.name) + "</option>";
        }).join("")),
      (t("persMode").value = Ye)),
    Xe(),
    Ft(),
    Qt(),
    Rn(),
    Object.keys(d)
      .sort(function (e, t) {
        return "cs" === e
          ? -1
          : "cs" === t || "uk" === e
            ? 1
            : "uk" === t
              ? -1
              : d[e][0].localeCompare(d[t][0]);
      })
      .forEach(function (e) {
        var n = document.createElement("option");
        ((n.value = e), (n.textContent = d[e][0]), t("lang").appendChild(n));
      }),
    (t("lang").onchange = function () {
      if (((p = this.value), k(), Rn(), G(), r.length && Y(), ee >= 0)) {
        var e = ee;
        ue().then(function () {
          ge(e);
        });
      } else ue().then(be);
    }),
    (t("showLbl").onchange = function () {
      ((M = this.checked), be(), ee >= 0 && ge(ee));
    }));
  try {
    "dark" === localStorage.getItem("studioTheme") && document.body.classList.add("dark");
  } catch (e) {}
  function Dn() {
    t("bTheme").textContent = document.body.classList.contains("dark") ? "☀️ Světlý" : "🌙 Tmavý";
  }
  ((t("bTheme").onclick = function () {
    document.body.classList.toggle("dark");
    try {
      localStorage.setItem("studioTheme", document.body.classList.contains("dark") ? "dark" : "light");
    } catch (e) {}
    Dn();
  }),
    Dn(),
    k(),
    (t("bSample").onclick = function () {
      ((n = n.filter(function (e) {
        return "Dobrovolní korespondenti" === e.name;
      })),
        [
          [
            "Ukázkový zdroj A – zpravodajství",
            [
              [
                0.5,
                "Kraj vyhlásil výstrahu před silným větrem na horách",
                "Meteorologové varují před nárazy větru až sto kilometrů za hodinu v Jizerských horách a Krkonoších. Výstraha platí do zítřejšího rána. Hasiči doporučují nevycházet do lesů.",
              ],
              [
                1.2,
                "Vláda schválila nová pravidla pro elektronické recepty",
                "Změna má zjednodušit předepisování opakovaných léků chronickým pacientům. Lékař bude moci vystavit recept až na rok. Pravidla začnou platit od ledna.",
              ],
              [
                2,
                "Ceny potravin v říjnu mírně klesly",
                "Podle statistiků zlevnilo hlavně ovoce a zelenina. Meziroční inflace zpomalila. Ekonomové čekají další pokles na začátku příštího roku.",
              ],
              [
                3.5,
                "Na Ještědu začala příprava sjezdovek",
                "Provozovatel areálu zahájil technické zasněžování. Pokud vydrží mrazy, sezona by mohla začít o víkendu. Cena permanentky zůstává stejná jako loni.",
              ],
              [
                5,
                "Evropská unie jedná o společném nákupu energie",
                "Ministři členských států se sešli v Bruselu. Cílem je snížit ceny plynu před zimou. Dohoda zatím nepadla, jednání bude pokračovat příští týden.",
              ],
              [
                9,
                "Liberecký hokejový tým vyhrál na ledě soupeře",
                "Domácí zvítězili po prodloužení. Rozhodující gól padl ve třetí minutě prodloužení. Tým se posunul na čtvrté místo tabulky.",
              ],
              [
                2.2,
                "Ústavní soud projedná stížnost na volební zákon",
                "Soud posoudí, zda pravidla pro přepočet hlasů odpovídají ústavě. Rozhodnutí se čeká na jaře. Navrhovatelé tvrdí, že zákon znevýhodňuje menší strany, ministerstvo s tím nesouhlasí.",
              ],
              [
                6,
                "Obce v kraji kritizují plánovanou reformu financování",
                "Starostové tvrdí, že reforma sníží příjmy malých obcí. Ministerstvo financí odpovídá, že celkové příjmy obcí porostou. Debata bude pokračovat ve Sněmovně.",
              ],
              [
                1.5,
                "Předpověď počasí: o víkendu přijde první sníh i na silnice",
                "Meteorologové čekají sněžení od 600 metrů, v noci mrazy až minus osm stupňů. Na silnicích se může tvořit náledí. Řidiči by měli mít zimní výbavu.",
              ],
              [
                20,
                "Muzeum otevřelo výstavu o historii sklářství",
                "Výstava představuje přes tři sta exponátů z regionálních skláren. Potrvá do konce března. Vstup pro seniory je zvýhodněný.",
              ],
            ],
          ],
          [
            "Ukázkový zdroj B – region",
            [
              [
                0.8,
                "Výstraha před větrem: na horách hrozí polámané stromy",
                "Silný vítr se čeká v Jizerských horách a Krkonoších. Platí výstraha meteorologů. Lidé by se měli vyhnout lesům a zajistit volné předměty.",
              ],
              [
                1.5,
                "E-recepty pro chroniky půjdou vystavit až na rok",
                "Vláda schválila úpravu elektronických receptů. Opakované recepty ušetří pacientům cesty k lékaři. Novinka platí od ledna.",
              ],
              [
                2.5,
                "Na silnici u Turnova se srazila tři auta",
                "Při nehodě se zranili dva lidé, záchranáři je převezli do nemocnice. Silnice byla na dvě hodiny uzavřená. Policie příčinu vyšetřuje.",
              ],
              [
                4,
                "Ministerstvo zdravotnictví připomíná očkování proti chřipce",
                "Očkování je hrazené seniorům nad 65 let a chronicky nemocným. Nejvhodnější doba je do konce prosince. Objednat se lze u praktického lékaře.",
              ],
              [
                7,
                "Summit ve Varšavě řešil bezpečnost ve střední Evropě",
                "Představitelé sousedních států se shodli na užší spolupráci. Konkrétní kroky představí na jaře. Česko zastupoval ministr zahraničí.",
              ],
              [
                3,
                "Gymnázium v Jablonci spouští kurz mediální gramotnosti",
                "Studenti se naučí rozpoznat dezinformace a ověřovat zdroje na sociálních sítích. Kurz povedou novináři a učitelé. Zapojit se mohou i další školy v kraji.",
              ],
              [
                30,
                "Festival dokumentárních filmů hlásí rekordní návštěvu",
                "Letošní ročník navštívilo přes čtyřicet tisíc diváků. Vítězný snímek se zabýval proměnami venkova. Příští ročník bude opět na podzim.",
              ],
            ],
          ],
          [
            "Ukázkový zdroj C – zdraví",
            [
              [
                1,
                "Praktičtí lékaři začínají s očkováním proti chřipce",
                "Očkování proti chřipce hradí pojišťovny seniorům nad 65 let a chronicky nemocným. Lékaři doporučují nečekat. Ochrana nastupuje asi za dva týdny.",
              ],
              [
                3,
                "Nemocnice v Liberci rozšiřuje urgentní příjem",
                "Nová část urgentu má zkrátit čekání pacientů. Stavba potrvá do léta. Provoz nemocnice zůstává bez omezení.",
              ],
              [
                2,
                "Městská knihovna zve seniory na kurz chytrých telefonů",
                "Kurz je zdarma a začíná příští týden. Senioři se naučí videohovory a jak poznat podvodné zprávy. Přihlásit se lze na pobočkách.",
              ],
              [
                6,
                "Lékaři varují před smogem, citliví lidé mají omezit pobyt venku",
                "Rozptylové podmínky jsou kvůli inverzi špatné. Astmatici a senioři by měli omezit pohyb venku. Situace by se měla zlepšit s příchodem větru.",
              ],
            ],
          ],
          [
            "Sample source D – Europe (EN)",
            [
              [
                1.4,
                "EU ministers agree on joint gas purchases before winter",
                "Energy ministers meeting in Brussels agreed to coordinate gas purchases. The plan aims to lower prices for households. Details will be published next week.",
              ],
              [
                4,
                "Alpine resorts open early after heavy snowfall",
                "Several ski areas in Austria and Italy opened their slopes ahead of schedule. Operators expect a strong season. Avalanche risk remains moderate.",
              ],
            ],
          ],
          [
            "Beispielquelle E – Sachsen (DE)",
            [
              [
                2.4,
                "Sachsen: Winterreifenpflicht bei Glätte – Polizei kontrolliert verstärkt",
                "Nach dem ersten Schnee kontrolliert die Polizei in Sachsen verstärkt die Bereifung. Wer bei Glätte mit Sommerreifen fährt, riskiert ein Bußgeld. Die Polizei rät, die Reifen jetzt zu wechseln.",
              ],
            ],
          ],
        ].reduce(function (e, t) {
          return e.then(function () {
            return U(
              V(
                ((e = t[0]),
                (n = t[1]),
                (a = Date.now()),
                '<rss version="2.0"><channel><title>' +
                  e +
                  "</title>" +
                  n
                    .map(function (e) {
                      return (
                        "<item><title>" +
                        E(e[1]) +
                        "</title><link>https://example.org/" +
                        encodeURIComponent(e[1].slice(0, 20)) +
                        "</link><description>" +
                        E(e[2]) +
                        "</description><pubDate>" +
                        new Date(a - 36e5 * e[0]).toUTCString() +
                        "</pubDate></item>"
                      );
                    })
                    .join("") +
                  "</channel></rss>"),
              ),
            );
            var e, n, a;
          });
        }, Promise.resolve()));
    }),
    Z(),
    G(),
    Y(),
    vt(),
    Tt());
  var _n = ["Pondělí", "Úterý", "Středa", "Čtvrtek", "Pátek", "Sobota", "Neděle"],
    Vn = ["Po", "Út", "St", "Čt", "Pá", "So", "Ne"],
    In = {
      vsedni: {
        n: "Všední den",
        d: "Standardní zpravodajství, pevné časy zpráv, důraz na informace a varování.",
        radost: 0.15,
        sporneMax: 2,
        boost: { info: 10, varovani: 15 },
        quota: {},
      },
      vikend: {
        n: "Víkend – pohodový",
        d: "Víc pozitivních zpráv, kultury, sportu a zajímavostí; méně sporných témat.",
        radost: 0.4,
        sporneMax: 1,
        boost: { radost: 40, senior: 15, mladez: 10 },
        quota: { kultura: 2, sport: 2, zahranici: 1 },
      },
      svatek: {
        n: "Svátek",
        d: "Slavnostní program, minimum sporných témat, víc kultury a historie.",
        radost: 0.5,
        sporneMax: 0,
        boost: { radost: 50, senior: 20 },
        quota: { kultura: 3, ekonomika: 0 },
      },
      krize: {
        n: "Mimořádná situace",
        d: "Varování a bezpečnost mají přednost, zábava se omezí.",
        radost: 0,
        sporneMax: 3,
        boost: { varovani: 60, info: 20 },
        quota: { region: 4, kultura: 0, sport: 0 },
      },
    },
    Hn = {
      zpravy: { n: "Zprávy", ico: "🗞", c: "#1f4fbf" },
      pocasi: { n: "Počasí", ico: "🌦", c: "#0ea5e9" },
      souhrn: { n: "Souhrn", ico: "📰", c: "#334155" },
      sport: { n: "Sport a hokej", ico: "🏒", c: "#b91c1c" },
      kultura: { n: "Kultura", ico: "🎭", c: "#8b3fbf" },
      ekonomika: { n: "Ekonomika", ico: "📈", c: "#a16207" },
      vtentoden: { n: "V tento den", ico: "📜", c: "#7c2d12" },
      sachy: { n: "Šachy", ico: "♞", c: "#0f172a" },
      senior: { n: "Pro seniory", ico: "☕", c: "#d97706" },
      mladez: { n: "Mládež a média", ico: "🎓", c: "#0d9488" },
      region: { n: "Region", ico: "📍", c: "#15803d" },
      politika: { n: "Politika", ico: "🏛", c: "#1e3a8a" },
      charita: { n: "Charita a dobré zprávy", ico: "🤝", c: "#db2777" },
      ombudsman: { n: "Ombudsman", ico: "⚖", c: "#6d28d9" },
      hrac: { n: "Hráč reprezentace", ico: "🇨🇿", c: "#b91c1c" },
    },
    Bn = {
      vsedni: [
        ["06:00", "zpravy", "Ranní zprávy", "tereza", 10, ""],
        ["07:30", "pocasi", "Počasí a doprava", "adela", 5, "pocasi,region"],
        ["09:00", "zpravy", "Zprávy", "tereza", 8, ""],
        ["10:00", "senior", "Pro seniory: zdraví a kultura", "vera", 15, "zdravi,kultura"],
        ["12:00", "zpravy", "Polední zprávy", "tereza", 10, ""],
        ["13:00", "vtentoden", "V tento den", "vera", 8, ""],
        ["15:00", "sachy", "Šachová škola", "ondrej", 15, ""],
        ["16:00", "mladez", "Mládež a média", "krystof", 12, ""],
        ["17:00", "politika", "Politika a veřejná správa", "ondrej", 10, "domaci,zahranici"],
        ["17:30", "region", "Region", "adela", 10, "region"],
        ["18:30", "ekonomika", "Ekonomický souhrn", "ondrej", 8, "ekonomika"],
        ["19:00", "zpravy", "Hlavní zprávy", "tereza", 20, ""],
        ["19:45", "pocasi", "Počasí", "adela", 5, "pocasi"],
        ["20:00", "sport", "Sport a hokej", "sindre", 12, "sport"],
        ["21:00", "kultura", "Kulturní souhrn", "vera", 10, "kultura"],
        ["22:00", "zpravy", "Noční zprávy", "tereza", 8, ""],
      ],
      vikend: [
        ["08:00", "zpravy", "Víkendové zprávy", "tereza", 10, ""],
        ["09:00", "pocasi", "Počasí na výlety", "adela", 6, "pocasi,region"],
        ["10:00", "charita", "Dobré zprávy týdne", "simona", 12, "kultura,region"],
        ["11:00", "sachy", "Šachový deník", "ondrej", 15, ""],
        ["13:00", "vtentoden", "V tento den", "vera", 8, ""],
        ["15:00", "hrac", "Hráč reprezentace", "marek", 10, "sport"],
        ["16:00", "sport", "Sportovní odpoledne", "zuzana", 20, "sport"],
        ["18:00", "kultura", "Kultura o víkendu", "simona", 15, "kultura"],
        ["19:00", "souhrn", "Souhrn týdne", "tereza", 20, ""],
        ["20:00", "pocasi", "Počasí na příští týden", "adela", 6, "pocasi"],
        ["21:00", "zpravy", "Noční zprávy", "tereza", 8, ""],
      ],
    };
  function Kn(e) {
    return { t: e[0], type: e[1], title: e[2], host: e[3], len: e[4], cats: e[5] || "" };
  }
  function Un() {
    for (
      var e = { days: [], lockNews: !0, visibility: "registrovani", updated: new Date().toISOString() },
        t = 0;
      t < 7;
      t++
    ) {
      var n = t < 5 ? "vsedni" : "vikend";
      e.days.push({ profile: n, slots: Bn[n].map(Kn) });
    }
    return (
      e.days[6].slots.splice(5, 0, Kn(["17:00", "ombudsman", "Ombudsman – týden", "vera", 10, "domaci"])),
      e
    );
  }
  function Jn(e) {
    return ((e || new Date()).getDay() + 6) % 7;
  }
  function Zn(e, t) {
    return (e.days[t] || { slots: [] }).slots.slice().sort(function (e, t) {
      return e.t < t.t ? -1 : 1;
    });
  }
  function qn(e) {
    var t = e.t.split(":"),
      n = 60 * +t[0] + +t[1] + (+e.len || 0);
    return ("0" + (Math.floor(n / 60) % 24)).slice(-2) + ":" + ("0" + (n % 60)).slice(-2);
  }
  var Fn = {
      interni: "Jen redakce (interní)",
      registrovani: "Registrovaní diváci",
      verejne: "Veřejně pro všechny",
    },
    Gn = [
      ["tH", "Přehled"],
      ["tW", "Rozvrh"],
      ["t1", "Zdroje"],
      ["t2", "Třídění"],
      ["t3", "Program"],
      ["t4", "Vysílání"],
      ["tK", "Korespondenti"],
      ["tPR", "Pravidla zpráv"],
      ["tMD", "Moderátoři a dialogy"],
      ["tSZ", "Sezóny"],
      ["tP", "Pořady"],
      ["tV", "Video zprávy"],
      ["tIL", "Ilustrace"],
      ["tVY", "Výroba videí"],
      ["tM", "Moderátoři"],
      ["tB", "Rozpočet"],
      ["tR", "Reklama"],
      ["tI", "Inzerenti"],
      ["tS", "Statistika"],
      ["tU", "Uživatelé a role"],
      ["t0", "Charta"],
    ],
    Wn = {
      hlavni: { n: "Hlavní", c: "#b91c1c", d: "vlastník stanice – přístup ke všemu, přiděluje role" },
      reditel: { n: "Ředitel", c: "#1f4fbf", d: "program, rozvrh, obsah, reklama a rozpočet" },
      ucetni: { n: "Účetní", c: "#15803d", d: "rozpočet, příspěvky, inzerenti a faktury" },
      moderator: { n: "Moderátor", c: "#a16207", d: "třídění zpráv, sestavení relace a vysílání" },
      administrator: {
        n: "Administrátor",
        c: "#6d28d9",
        d: "uživatelé, zdroje, statistika a technické nastavení webu",
      },
      technik: { n: "Technik", c: "#0f766e", d: "nahrávání videí, příprava pořadů, vzhled moderátorů" },
    };
  function $n() {
    var e = {},
      t = {};
    function n(e, t) {
      var n = {};
      return (
        (e || "").split(" ").forEach(function (e) {
          e && (n[e] = "e");
        }),
        (t || "").split(" ").forEach(function (e) {
          e && (n[e] = "v");
        }),
        n
      );
    }
    return (
      Gn.forEach(function (t) {
        e[t[0]] = "e";
      }),
      (t.hlavni = e),
      (t.reditel = Object.assign({}, e, { tU: "v" })),
      (t.ucetni = n("tH tB tI", "tW tR tS t0")),
      (t.moderator = n("tH t2 t3 t4 tP tPR", "tW t1 tK tV tM t0")),
      (t.administrator = n("tH t1 tK tS tU tPR", "tW t4 tR tI t0")),
      (t.technik = n("tH t4 tP tV tM", "tW t3 t0")),
      t
    );
  }
  var Qn =
      Ce("ntv_users") ||
      JSON.parse(
        JSON.stringify([
          {
            id: "u1",
            name: "Vlastník stanice",
            mail: "vlastnik@nasetv.example",
            roles: ["hlavni"],
            active: !0,
            tfa: !0,
          },
          {
            id: "u2",
            name: "Jana Nováková (ukázka)",
            mail: "reditelka@nasetv.example",
            roles: ["reditel"],
            active: !0,
            tfa: !0,
          },
          {
            id: "u3",
            name: "Petr Svoboda (ukázka)",
            mail: "ucetni@nasetv.example",
            roles: ["ucetni"],
            active: !0,
            tfa: !1,
          },
          {
            id: "u4",
            name: "Lucie Dvořáková (ukázka)",
            mail: "lucie@nasetv.example",
            roles: ["moderator", "technik"],
            active: !0,
            tfa: !0,
          },
          {
            id: "u5",
            name: "Tomáš Černý (ukázka)",
            mail: "admin@nasetv.example",
            roles: ["administrator"],
            active: !0,
            tfa: !0,
          },
        ]),
      ),
    Xn = Ce("ntv_matrix") || $n(),
    Yn = Ce("ntv_cur_user") || "u1",
    ea = Ce("ntv_audit") || [];
  function ta() {
    return (
      Qn.filter(function (e) {
        return e.id === Yn && e.active;
      })[0] ||
      Qn.filter(function (e) {
        return e.active && e.roles.indexOf("hlavni") >= 0;
      })[0] ||
      Qn[0]
    );
  }
  function na(e) {
    return ta().roles.indexOf(e) >= 0;
  }
  function aa(e, t) {
    if ("tT" === e) return "e";   /* stav vysílání vidí každý přihlášený */
    if ("tKS" === e || "tRZ" === e) e = "t4";   /* schvaluje ten, kdo smí na Pult */
    t = t || ta();
    var n = "";
    return (
      t.roles.forEach(function (t) {
        var a = (Xn[t] || {})[e] || "";
        ("e" === a || ("v" === a && "" === n)) && (n = a);
      }),
      n
    );
  }
  function ra(e) {
    return e
      .map(function (e) {
        var t = Wn[e];
        return t ? '<span class="lab" style="background:' + t.c + ';color:#fff">' + t.n + "</span>" : "";
      })
      .join("");
  }
  function oa(e) {
    (ea.unshift({ t: new Date().toISOString(), u: ta().name, x: e }),
      Ce("ntv_audit", (ea = ea.slice(0, 60))),
      t("uAudit") && ia());
  }
  function ia() {
    t("uAudit").innerHTML = ea.length
      ? ea
          .map(function (e) {
            return (
              '<li><span class="mut">' +
              new Date(e.t).toLocaleString("cs-CZ") +
              " · " +
              E(e.u) +
              ":</span> " +
              E(e.x) +
              "</li>"
            );
          })
          .join("")
      : '<li class="mut">Zatím žádné změny.</li>';
  }
  function sa() {
    Ce("ntv_users", Qn);
  }
  var la = !1;
  function ua() {
    la ||
      ((la = !0),
      requestAnimationFrame(function () {
        ((la = !1),
          Gn.forEach(function (e) {
            var n,
              a,
              r = t(e[0]);
            r &&
              ((n = r),
              (a = "v" === aa(e[0])),
              [].forEach.call(n.querySelectorAll("input,select,textarea,button"), function (e) {
                e.closest(".svc") ||
                  e.hasAttribute("data-ro-ok") ||
                  (a
                    ? e.disabled || ((e.disabled = !0), e.setAttribute("data-rolock", "1"))
                    : e.getAttribute("data-rolock") && ((e.disabled = !1), e.removeAttribute("data-rolock")));
              }));
          }));
      }));
  }
  try {
    new MutationObserver(function () {
      Gn.some(function (e) {
        return "v" === aa(e[0]);
      }) && ua();
    }).observe(document.body, { childList: !0, subtree: !0 });
  } catch (e) {}
  function ca() {
    var e = document.querySelector(".tabs button.on");
    return e ? e.getAttribute("data-t") : "tH";
  }
  function da(e) {
    var t = document.querySelector('.tabs button[data-t="' + e + '"]');
    t && "none" !== t.style.display && t.click();
  }
  function pa() {
    var e = ta();
    ([].forEach.call(document.querySelectorAll(".tabs button[data-t]"), function (e) {
      ((e.style.display = aa(e.getAttribute("data-t")) ? "" : "none"),
        e.classList.toggle("rotab", "v" === aa(e.getAttribute("data-t"))));
    }),
      [].forEach.call(document.querySelectorAll(".tgroup"), function (e) {
        e.style.display = [].some.call(e.querySelectorAll("button"), function (e) {
          return "none" !== e.style.display;
        })
          ? ""
          : "none";
      }),
      aa(ca()) || da("tH"),
      ua(),
      va());
    var n,
      o,
      i = na("hlavni") || na("reditel") || na("administrator");
    ((t("station").disabled = !i),
      (t("curRoles").innerHTML = ra(e.roles)),
      (t("curUser").innerHTML = Qn.filter(function (e) {
        return e.active;
      })
        .map(function (e) {
          return (
            '<option value="' +
            e.id +
            '"' +
            (e.id === ta().id ? " selected" : "") +
            ">" +
            E(e.name) +
            "</option>"
          );
        })
        .join("")),
      (function () {
        var e = ta();
        if (!t("hHello")) return;
        ((t("hHello").textContent = "Dobrý den, " + e.name.replace(/ \(ukázka\)/, "")),
          (t("hRoles").innerHTML = ra(e.roles)),
          (t("hIntro").textContent =
            "Vaše role: " +
            e.roles
              .map(function (e) {
                return Wn[e].n + " (" + Wn[e].d + ")";
              })
              .join("; ") +
            ". Vidíte jen záložky, které vaše role potřebují."));
        var n = Zn(ma, Jn()),
          o = new Date(),
          i = ("0" + o.getHours()).slice(-2) + ":" + ("0" + o.getMinutes()).slice(-2),
          s = n.filter(function (e) {
            return qn(e) > i;
          })[0],
          l = r.filter(function (e) {
            return !e.ok;
          }).length,
          u = (Qe.sources || []).filter(function (e) {
            return "k_overeni" === e.status;
          }).length,
          c = [
            xa("Dnes ve vysílání", n.length + " pořadů", "tW"),
            xa("Další v rozvrhu", s ? s.t + " " + E(s.title) : "–", "tW"),
          ];
        aa("tB") && c.push(xa("Vybráno / potřeba", Sa("kHave") + " / " + Sa("kNeed"), "tB"));
        aa("t3") && c.push(xa("Čeká na schválení", l + " položek", "t3"));
        aa("t2") && c.push(xa("Zpráv v třídění", a.length, "t2"));
        aa("t1") && c.push(xa("Zdroje k ověření", u, "t1"));
        aa("tS") && c.push(xa("Diváků za 30 dní*", Ca(30).uniq.toLocaleString("cs-CZ"), "tS"));
        aa("tU") &&
          c.push(
            xa(
              "Aktivní uživatelé",
              Qn.filter(function (e) {
                return e.active;
              }).length,
              "tU",
            ),
          );
        t("hKpis").innerHTML = c.join("");
        var d = [];
        function p(e, t, n) {
          d.push('<li><button class="sm" data-go="' + t + '" data-ro-ok>' + e + "</button> " + n + "</li>");
        }
        (na("hlavni") || na("reditel")) &&
          (p("Rozvrh", "tW", "Zkontrolovat týdenní rozvrh a profily dnů (víkend = pohodový)."),
          p("Program", "t3", "Schválit sporné a citlivé zprávy v relaci (" + l + ")."),
          p("Reklama", "tR", "Projít pravidla reklam a nové objednávky inzerentů."));
        na("ucetni") &&
          (p("Rozpočet", "tB", "Zaúčtovat příspěvky a zkontrolovat limit 5 % na dárce."),
          p("Inzerenti", "tI", "Vystavit faktury za odvysílané spoty."));
        na("moderator") &&
          (p("Třídění", "t2", "Projít nové zprávy a štítky podle charty."),
          p(
            "Program",
            "t3",
            s ? "Připravit relaci na " + s.t + " (" + E(s.title) + ")." : "Připravit další relaci.",
          ));
        if (na("technik")) {
          var v = n.filter(function (e) {
            return za[e.type] && qn(e) > i;
          });
          (p(
            "Pořady",
            "tP",
            v.length
              ? "Připravit dnešní pořady: " +
                  v
                    .map(function (e) {
                      return e.t + " " + E(e.title);
                    })
                    .join(", ") +
                  "."
              : "Dnes nejsou žádné další pořady k přípravě.",
          ),
            p("Video", "tV", "Nahrát a zkontrolovat video zprávy."));
        }
        na("administrator") &&
          (p("Zdroje", "t1", "Ověřit zdroje ve stavu „k ověření“ (" + u + ")."),
          p(
            "Uživatelé",
            "tU",
            "Zkontrolovat účty bez dvoufázového ověření (" +
              Qn.filter(function (e) {
                return e.active && !e.tfa;
              }).length +
              ").",
          ),
          p("Statistika", "tS", "Zkontrolovat měření návštěvnosti."));
        ((t("hTodo").innerHTML = d.join("")),
          (t("hToday").innerHTML = n
            .map(function (e) {
              var t = e.t <= i && i < qn(e);
              return (
                '<li class="' +
                (t ? "live" : "") +
                (qn(e) <= i ? " past" : "") +
                '"><b>' +
                e.t +
                "</b> " +
                (Hn[e.type] || {}).ico +
                " " +
                E(e.title) +
                ' <span class="mut">· ' +
                E(ya(e.host)) +
                "</span>" +
                (t ? ' <span class="lab" style="background:#d0142c;color:#fff">ŽIVĚ</span>' : "") +
                "</li>"
              );
            })
            .join("")),
          (t("hLinks").innerHTML = Gn.filter(function (e) {
            return "tH" !== e[0] && aa(e[0]);
          })
            .map(function (e) {
              return (
                '<button class="sm" data-go="' +
                e[0] +
                '" data-ro-ok>' +
                e[1] +
                ("v" === aa(e[0]) ? " 👁" : "") +
                "</button>"
              );
            })
            .join("")));
      })(),
      t("uTable") &&
        ((n = "e" === aa("tU")),
        (o = na("hlavni")),
        (t("uTable").querySelector("tbody").innerHTML = Qn.map(function (e, t) {
          return (
            "<tr" +
            (e.active ? "" : ' class="skip"') +
            "><td><b>" +
            E(e.name) +
            "</b>" +
            (e.id === ta().id ? ' <span class="mut">(vy)</span>' : "") +
            '</td><td class="mut">' +
            E(e.mail) +
            "</td><td>" +
            Object.keys(Wn)
              .map(function (a) {
                var r = e.roles.indexOf(a) >= 0,
                  i = !n || ("hlavni" === a && !o);
                return (
                  '<label class="rchip' +
                  (r ? " on" : "") +
                  '" style="--rc:' +
                  Wn[a].c +
                  '" title="' +
                  E(Wn[a].d) +
                  '"><input type="checkbox" data-ur="' +
                  t +
                  '" data-role="' +
                  a +
                  '"' +
                  (r ? " checked" : "") +
                  (i ? " disabled" : "") +
                  ">" +
                  Wn[a].n +
                  "</label>"
                );
              })
              .join("") +
            '</td><td><input type="checkbox" data-ua="' +
            t +
            '"' +
            (e.active ? " checked" : "") +
            (n ? "" : " disabled") +
            "></td><td>" +
            (e.tfa ? "✅" : '<span class="mut">ne</span>') +
            "</td><td>" +
            (n && e.id !== ta().id ? '<button class="sm" data-ud="' + t + '">Smazat</button>' : "") +
            "</td></tr>"
          );
        }).join("")),
        (function () {
          var e = na("hlavni"),
            n = { "": "–", v: "👁", e: "✏" },
            a =
              "<thead><tr><th>Role</th>" +
              Gn.map(function (e) {
                return '<th class="vth"><span>' + e[1] + "</span></th>";
              }).join("") +
              "</tr></thead><tbody>";
          (Object.keys(Wn).forEach(function (t) {
            a +=
              "<tr><td>" +
              ra([t]) +
              '<div class="mut small">' +
              Wn[t].d +
              "</div></td>" +
              Gn.map(function (a) {
                var r = (Xn[t] || {})[a[0]] || "";
                return e && "hlavni" !== t && "tH" !== a[0]
                  ? '<td class="mc mc-' +
                      (r || "n") +
                      '"><select class="ls" data-mr="' +
                      t +
                      '" data-mt="' +
                      a[0] +
                      '"><option value=""' +
                      ("" === r ? " selected" : "") +
                      '>–</option><option value="v"' +
                      ("v" === r ? " selected" : "") +
                      '>👁</option><option value="e"' +
                      ("e" === r ? " selected" : "") +
                      ">✏</option></select></td>"
                  : '<td class="mc mc-' + (r || "n") + '">' + n[r] + "</td>";
              }).join("") +
              "</tr>";
          }),
            (t("uMatrix").innerHTML = a + "</tbody>"),
            (t("uMatReset").disabled = !e));
        })(),
        ia()));
  }
  function va() {
    t("robar").style.display = "v" === aa(ca()) ? "block" : "none";
  }
  function ka(e) {
    return Qn.filter(function (t) {
      return t !== e && t.active && t.roles.indexOf("hlavni") >= 0;
    }).length;
  }
  ((t("curUser").onchange = function () {
    (Ce("ntv_cur_user", (Yn = this.value)), oa("přihlášení jako " + ta().name), pa());
  }),
    document.querySelector(".tabs").addEventListener("click", function (e) {
      e.target.closest("button[data-t]") && setTimeout(va, 0);
    }),
    document.addEventListener("click", function (e) {
      var t = e.target.closest && e.target.closest("[data-go]");
      t && da(t.getAttribute("data-go"));
    }),
    t("uTable").addEventListener("change", function (e) {
      var n,
        a = e.target;
      if (a.hasAttribute("data-ur")) {
        n = Qn[+a.getAttribute("data-ur")];
        var r = a.getAttribute("data-role");
        if (!a.checked && "hlavni" === r && !ka(n))
          return ((a.checked = !0), void (t("uMsg").textContent = "Musí zůstat aspoň jeden aktivní Hlavní."));
        if (
          (a.checked
            ? n.roles.push(r)
            : (n.roles = n.roles.filter(function (e) {
                return e !== r;
              })),
          !n.roles.length)
        )
          return (
            n.roles.push(r),
            (a.checked = !0),
            void (t("uMsg").textContent = "Uživatel musí mít aspoň jednu roli.")
          );
        oa((a.checked ? "přidána role " : "odebrána role ") + Wn[r].n + " – " + n.name);
      } else if (a.hasAttribute("data-ua")) {
        if ((n = Qn[+a.getAttribute("data-ua")]).id === ta().id)
          return ((a.checked = !0), void (t("uMsg").textContent = "Sami sebe nelze deaktivovat."));
        if (!a.checked && n.roles.indexOf("hlavni") >= 0 && !ka(n))
          return ((a.checked = !0), void (t("uMsg").textContent = "Musí zůstat aspoň jeden aktivní Hlavní."));
        ((n.active = a.checked), oa((n.active ? "aktivován " : "deaktivován ") + n.name));
      }
      (sa(), pa());
    }),
    t("uTable").addEventListener("click", function (e) {
      var n = e.target.getAttribute("data-ud");
      if (null != n) {
        var a = Qn[+n];
        a.roles.indexOf("hlavni") >= 0 && !ka(a)
          ? (t("uMsg").textContent = "Posledního hlavního uživatele nelze smazat.")
          : (Qn.splice(+n, 1), oa("smazán uživatel " + a.name), sa(), pa());
      }
    }),
    (t("uAdd").onclick = function () {
      var e = t("uName").value.trim(),
        n = t("uMail").value.trim();
      e && /^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(n)
        ? Qn.some(function (e) {
            return e.mail.toLowerCase() === n.toLowerCase();
          })
          ? (t("uMsg").textContent = "Tento e-mail už existuje.")
          : (Qn.push({
              id: "u" + Date.now().toString(36),
              name: e,
              mail: n,
              roles: ["moderator"],
              active: !0,
              tfa: !1,
            }),
            (t("uName").value = t("uMail").value = ""),
            (t("uMsg").textContent =
              "Přidáno s rolí Moderátor – role upravte v tabulce. V portálu dostane uživatel e-mail s pozvánkou."),
            oa("přidán uživatel " + e),
            sa(),
            pa())
        : (t("uMsg").textContent = "Vyplňte jméno a platný e-mail.");
    }),
    t("uMatrix").addEventListener("change", function (e) {
      var t = e.target.getAttribute("data-mr"),
        n = e.target.getAttribute("data-mt");
      t &&
        ((Xn[t] = Xn[t] || {}),
        e.target.value ? (Xn[t][n] = e.target.value) : delete Xn[t][n],
        Ce("ntv_matrix", Xn),
        oa(
          "oprávnění " +
            Wn[t].n +
            " / " +
            Gn.filter(function (e) {
              return e[0] === n;
            })[0][1] +
            " → " +
            { "": "skryto", v: "čtení", e: "úpravy" }[e.target.value],
        ),
        pa());
    }),
    (t("uMatReset").onclick = function () {
      na("hlavni") && (Ce("ntv_matrix", (Xn = $n())), oa("obnovena výchozí oprávnění"), pa());
    }));
  var ma = Ce("ntv_week") || Un(),
    ha = Jn();
  function fa() {
    ((ma.updated = new Date().toISOString()), Ce("ntv_week", ma));
  }
  function ya(e) {
    var t = SvgClip.persona(e);
    return t ? t.name : e;
  }
  function ga() {
    ((t("wVis").innerHTML = Object.keys(Fn)
      .map(function (e) {
        return (
          '<option value="' + e + '"' + (ma.visibility === e ? " selected" : "") + ">" + Fn[e] + "</option>"
        );
      })
      .join("")),
      (t("wLock").checked = !!ma.lockNews),
      (t("wDays").innerHTML = _n
        .map(function (e, t) {
          var n = In[ma.days[t].profile];
          return (
            '<button data-ro-ok class="' +
            (t === ha ? "on " : "") +
            (t === Jn() ? "today" : "") +
            '" data-wd="' +
            t +
            '"><b>' +
            e +
            '</b><span class="mut small">' +
            (n ? n.n : "") +
            "</span></button>"
          );
        })
        .join("")));
    var e = ma.days[ha];
    ((t("wDayTitle").textContent = _n[ha] + (ha === Jn() ? " (dnes)" : "")),
      (t("wProfile").innerHTML = Object.keys(In)
        .map(function (t) {
          return (
            '<option value="' + t + '"' + (e.profile === t ? " selected" : "") + ">" + In[t].n + "</option>"
          );
        })
        .join("")));
    var n = In[e.profile];
    t("wProfDesc").innerHTML =
      "<b>" +
      n.n +
      ":</b> " +
      n.d +
      " Podíl pozitivních zpráv min. " +
      Math.round(100 * n.radost) +
      " %, sporných témat nejvýše " +
      n.sporneMax +
      " na relaci.";
    var a = Zn(ma, ha),
      r = (function (e) {
        for (
          var t = e.slice().sort(function (e, t) {
              return e.t < t.t ? -1 : 1;
            }),
            n = {},
            a = 1;
          a < t.length;
          a++
        )
          qn(t[a - 1]) > t[a].t && ((n[t[a].t] = 1), (n[t[a - 1].t] = 1));
        return n;
      })(a),
      i = "e" === aa("t3"),
      s = SvgClip.PERSONAS.map(function (e) {
        return [e.id, e.name];
      });
    t("wTable").querySelector("tbody").innerHTML = a
      .map(function (t) {
        var n = e.slots.indexOf(t);
        return (
          "<tr" +
          (r[t.t] ? ' class="warnrow"' : "") +
          '><td><input type="time" data-wf="t" data-wi="' +
          n +
          '" value="' +
          t.t +
          '"></td><td class="mut">' +
          qn(t) +
          '</td><td><select class="ls" data-wf="type" data-wi="' +
          n +
          '">' +
          Object.keys(Hn)
            .map(function (e) {
              return (
                '<option value="' +
                e +
                '"' +
                (t.type === e ? " selected" : "") +
                ">" +
                Hn[e].ico +
                " " +
                Hn[e].n +
                "</option>"
              );
            })
            .join("") +
          '</select></td><td><input data-wf="title" data-wi="' +
          n +
          '" value="' +
          E(t.title) +
          '" style="width:190px"></td><td><select class="ls" data-wf="host" data-wi="' +
          n +
          '">' +
          s
            .map(function (e) {
              return (
                '<option value="' +
                e[0] +
                '"' +
                (t.host === e[0] ? " selected" : "") +
                ">" +
                E(e[1]) +
                "</option>"
              );
            })
            .join("") +
          '</select></td><td><input type="number" min="1" max="180" data-wf="len" data-wi="' +
          n +
          '" value="' +
          t.len +
          '" style="width:58px"></td><td><input data-wf="cats" data-wi="' +
          n +
          '" value="' +
          E(t.cats) +
          '" placeholder="všechny" title="Kategorie oddělené čárkou: ' +
          Object.keys(o).join(", ") +
          '" style="width:130px"></td><td style="white-space:nowrap">' +
          (i
            ? '<button class="sm" data-wuse="' +
              n +
              '" data-ro-ok title="Sestavit relaci pro tento pořad">▶ Sestavit</button> '
            : "") +
          '<button class="sm" data-wdel="' +
          n +
          '" title="Smazat">✕</button></td></tr>'
        );
      })
      .join("");
    var l = Object.keys(r).length;
    ((t("wWarn").style.display = l ? "block" : "none"),
      (t("wWarn").textContent = l
        ? "⚠ Některé pořady se časově překrývají (zvýrazněno). Upravte čas nebo délku."
        : ""),
      ba(),
      ua());
  }
  function ba() {
    var e = new Date(),
      n = ("0" + e.getHours()).slice(-2) + ":" + ("0" + e.getMinutes()).slice(-2),
      a = Jn();
    ((t("wVisNote").textContent =
      "Viditelnost: " +
      Fn[ma.visibility] +
      ("interni" === ma.visibility ? " – divákům se nástěnka nezobrazí." : "")),
      (t("wBoard").innerHTML = _n
        .map(function (e, t) {
          var r = Zn(ma, t);
          return (
            '<div class="bcol' +
            (t === a ? " today" : "") +
            '"><div class="bh">' +
            Vn[t] +
            ' <span class="mut small">' +
            In[ma.days[t].profile].n +
            "</span></div>" +
            r
              .map(function (e) {
                var r = Hn[e.type] || { ico: "•", c: "#555" };
                return (
                  '<div class="bs' +
                  (t === a && e.t <= n && n < qn(e) ? " live" : "") +
                  '" style="--sc:' +
                  r.c +
                  '"><b>' +
                  e.t +
                  "</b> " +
                  r.ico +
                  " " +
                  E(e.title) +
                  '<div class="mut small">' +
                  E(ya(e.host)) +
                  "</div></div>"
                );
              })
              .join("") +
            "</div>"
          );
        })
        .join("")));
  }
  (t("wDays").addEventListener("click", function (e) {
    var t = e.target.closest("[data-wd]");
    t && ((ha = +t.getAttribute("data-wd")), ga());
  }),
    t("wTable").addEventListener("change", function (e) {
      var n = e.target,
        a = n.getAttribute("data-wf");
      if (a) {
        var r = ma.days[ha].slots[+n.getAttribute("data-wi")],
          o = r.t,
          i = r.type,
          s = "len" === a ? Math.max(1, Math.min(180, +n.value || 1)) : n.value;
        if ("t" !== a || /^\d\d:\d\d$/.test(s)) {
          r[a] = s;
          var l = 0;
          if (ma.lockNews && ha < 5 && ("zpravy" === i || "zpravy" === r.type) && "cats" !== a)
            for (var u = 0; u < 5; u++)
              u !== ha &&
                ma.days[u].slots.forEach(function (e) {
                  "zpravy" === e.type && e.t === o && ((e[a] = s), l++);
                });
          (fa(),
            oa(
              "rozvrh " +
                Vn[ha] +
                " " +
                o +
                ": " +
                { t: "čas", type: "typ", title: "název", host: "moderátor", len: "délka", cats: "kategorie" }[
                  a
                ] +
                " → " +
                s +
                (l ? " (propsáno do " + l + " dalších všedních dnů)" : ""),
            ),
            ga(),
            l &&
              ((t("wWarn").style.display = "block"),
              (t("wWarn").textContent =
                "🔒 Pevné časy zpráv: změna propsána i do " + l + " dalších všedních dnů.")));
        }
      }
    }),
    t("wTable").addEventListener("click", function (e) {
      var t = e.target,
        n = ma.days[ha];
      if (t.hasAttribute("data-wdel")) {
        var a = n.slots[+t.getAttribute("data-wdel")],
          r = 0;
        if ((n.slots.splice(n.slots.indexOf(a), 1), ma.lockNews && ha < 5 && "zpravy" === a.type))
          for (var o = 0; o < 5; o++)
            if (o !== ha)
              for (var i = ma.days[o].slots, s = i.length - 1; s >= 0; s--)
                "zpravy" === i[s].type && i[s].t === a.t && (i.splice(s, 1), r++);
        (fa(),
          oa(
            "rozvrh " +
              Vn[ha] +
              ": smazán " +
              a.t +
              " " +
              a.title +
              (r ? " (i v " + r + " dalších dnech)" : ""),
          ),
          ga());
      } else t.hasAttribute("data-wuse") && ja(n.slots[+t.getAttribute("data-wuse")], ha);
    }),
    (t("wProfile").onchange = function () {
      ((ma.days[ha].profile = this.value), fa(), oa("profil " + _n[ha] + " → " + In[this.value].n), ga());
    }),
    (t("wVis").onchange = function () {
      ((ma.visibility = this.value), fa(), oa("nástěnka: " + Fn[this.value]), ba());
    }),
    (t("wLock").onchange = function () {
      ((ma.lockNews = this.checked),
        fa(),
        oa("pevné časy zpráv Po–Pá: " + (this.checked ? "zapnuto" : "vypnuto")));
    }),
    (t("wAdd").onclick = function () {
      var e = Zn(ma, ha),
        t = e[e.length - 1],
        n = t ? qn(t) : "08:00";
      (n < "05:00" && (n = "23:30"),
        ma.days[ha].slots.push({
          t: n,
          type: "kultura",
          title: "Nový pořad",
          host: "vera",
          len: 10,
          cats: "",
        }),
        fa(),
        oa("rozvrh " + Vn[ha] + ": přidán pořad " + n),
        ga());
    }),
    (t("wCopy").onclick = function () {
      for (var e = JSON.stringify(ma.days[ha]), t = 0; t < 5; t++) t !== ha && (ma.days[t] = JSON.parse(e));
      (fa(), oa("rozvrh " + _n[ha] + " zkopírován do Po–Pá"), ga());
    }),
    (t("wReset").onclick = function () {
      confirm("Obnovit výchozí týdenní rozvrh? Vaše úpravy se ztratí.") &&
        ((ma = Un()), fa(), oa("obnoven výchozí rozvrh"), ga());
    }),
    (t("wExport").onclick = function () {
      var e = JSON.stringify(ma, null, 1);
      try {
        navigator.clipboard.writeText(e).then(function () {
          ((t("wWarn").style.display = "block"),
            (t("wWarn").textContent =
              "Rozvrh zkopírován (JSON) – v portálu se nahraje do databáze a z ní se vykreslí nástěnka."));
        });
      } catch (e) {}
    }));
  var za = { pocasi: 1, vtentoden: 1, sachy: 1, hrac: 1 };
  function ja(e, n) {
    za[e.type]
      ? da("tP")
      : ((t("pStart").value = e.t),
        (t("pLen").value = Math.min(60, Math.max(2, e.len))),
        (t("pAud").value = "senior" === e.type ? "senior" : "mladez" === e.type ? "mladez" : ""),
        (t("pProfile").value = ma.days[n].profile),
        (t("pCats").value = e.cats || ""),
        da("t3"),
        Q());
  }
  function wa() {
    var e = t("pProfile") ? t("pProfile").value : "auto";
    return "auto" === e ? ma.days[Jn()].profile : e;
  }
  function xa(e, t, n) {
    return (
      '<div class="kpi' +
      (n ? " click" : "") +
      '"' +
      (n ? ' data-go="' + n + '"' : "") +
      '><span class="mut">' +
      e +
      '</span><span class="big">' +
      t +
      "</span></div>"
    );
  }
  function Sa(e) {
    var n = t(e);
    return n ? n.textContent : "–";
  }
  function Ca(e) {
    var t = e / 30,
      n = function (t, n) {
        return t * (1 + 0.12 * ((Math.sin(e * n) + 1) / 2 - 0.5));
      },
      a = Math.round(n(41800, 1.3) * Math.pow(t, 0.82)),
      r = Math.round(0.18 * a),
      o = Math.round(0.034 * a);
    return {
      uniq: a,
      reg: r,
      don: o,
      donReg: Math.round(0.62 * o),
      watch: Math.round(n(23, 2.1)),
      live: 62,
      gift: Math.round(n(340, 0.7)),
      resp: Math.round(0.09 * r),
      country: [
        ["🇨🇿 Česko", n(78, 1)],
        ["🇸🇰 Slovensko", n(9, 2)],
        ["🇩🇪 Německo", 3.1],
        ["🇬🇧 Velká Británie", 2.2],
        ["🇺🇦 Ukrajina", n(1.8, 3)],
        ["🇦🇹 Rakousko", 1.2],
        ["🇵🇱 Polsko", 1],
        ["🇺🇸 USA", 0.9],
        ["🇻🇳 Vietnam", 0.6],
        ["Ostatní", 2.2],
      ],
      lang: [
        ["čeština", n(86, 1)],
        ["slovenština", 7],
        ["ukrajinština", n(2.6, 2)],
        ["angličtina", 2.2],
        ["němčina", 1],
        ["vietnamština", 0.5],
        ["ruština", 0.4],
        ["ostatní", 0.3],
      ],
      region: [
        ["Liberecký", 31],
        ["Praha", 17],
        ["Středočeský", 9],
        ["Ústecký", 7],
        ["Jihomoravský", 7],
        ["Královéhradecký", 6],
        ["Moravskoslezský", 5],
        ["ostatní kraje", 18],
      ],
      age: [
        ["15–24", 6],
        ["25–34", 11],
        ["35–44", 17],
        ["45–54", 19],
        ["55–64", 21],
        ["65+", 26],
      ],
      dev: [
        ["📱 Mobil", 54],
        ["💻 Počítač", 31],
        ["Tablet", 9],
        ["📺 Smart TV", 6],
      ],
      shows: [
        ["Hlavní zprávy", n(9400, 1) * t, 412],
        ["Počasí", n(7100, 2) * t, 268],
        ["Sport a hokej", n(5200, 3) * t, 351],
        ["Šachová škola", n(2900, 4) * t, 309],
        ["V tento den", n(2600, 5) * t, 187],
        ["Souhrn týdne", n(2400, 6) * t, 143],
      ].map(function (e) {
        return [e[0], Math.round(e[1]), Math.round(e[2] * t)];
      }),
      hours: [2, 1, 1, 1, 1, 3, 9, 14, 10, 6, 7, 8, 11, 9, 7, 7, 8, 10, 14, 19, 18, 13, 8, 4],
    };
  }
  function Aa(e) {
    var t = e.reduce(function (e, t) {
      return e + t[1];
    }, 0);
    return e.map(function (e) {
      return [e[0], (e[1] / t) * 100];
    });
  }
  function Ma(e, n, a) {
    var r = Math.max.apply(
      null,
      n.map(function (e) {
        return e[1];
      }),
    );
    t(e).innerHTML = n
      .map(function (e) {
        return (
          '<div class="sbar"><span class="sl">' +
          e[0] +
          '</span><span class="st"><i style="width:' +
          ((e[1] / r) * 100).toFixed(1) +
          '%"></i></span><span class="sv">' +
          ("%" === a
            ? e[1].toFixed(e[1] < 10 ? 1 : 0).replace(".", ",") + " %"
            : e[1].toLocaleString("cs-CZ")) +
          "</span></div>"
        );
      })
      .join("");
  }
  function Ta() {
    var e = Ca(+t("sPer").value),
      n = e.reg - e.donReg,
      a = e.uniq - e.reg - (e.don - e.donReg);
    ((t("sKpis").innerHTML =
      xa("Unikátní diváci", e.uniq.toLocaleString("cs-CZ")) +
      xa("Průměrná doba sledování", e.watch + " min") +
      xa("Živě / na vyžádání", e.live + " % / " + (100 - e.live) + " %") +
      xa("Registrovaní", e.reg.toLocaleString("cs-CZ")) +
      xa(
        "Dárci",
        e.don.toLocaleString("cs-CZ") + " (" + ((e.don / e.uniq) * 100).toFixed(1).replace(".", ",") + " %)",
      ) +
      xa("Průměrný dar", e.gift + " Kč")),
      Ma("sCountry", Aa(e.country), "%"),
      Ma("sLang", Aa(e.lang), "%"),
      Ma("sRegion", Aa(e.region), "%"),
      Ma("sAge", Aa(e.age), "%"),
      (t("sAgeN").textContent = "(n = " + e.resp.toLocaleString("cs-CZ") + ")"),
      Ma(
        "sDev",
        Aa(e.dev).concat([
          ["🔴 Živé vysílání", e.live],
          ["▶ Na vyžádání", 100 - e.live],
        ]),
        "%",
      ),
      (t("sShows").innerHTML =
        "<table><thead><tr><th>Pořad</th><th>Zhlédnutí</th><th>♥</th></tr></thead><tbody>" +
        e.shows
          .map(function (e) {
            return (
              "<tr><td>" +
              e[0] +
              "</td><td>" +
              e[1].toLocaleString("cs-CZ") +
              "</td><td>" +
              e[2] +
              "</td></tr>"
            );
          })
          .join("") +
        "</tbody></table>"));
    var r = [
        ["Pravidelní dárci", Math.round(0.6 * e.don), "#d0142c"],
        ["Jednorázoví dárci", e.don - Math.round(0.6 * e.don), "#f59e0b"],
        ["Registrovaní bez příspěvku", n, "#3b6fd8"],
        ["Anonymní diváci", a, "#94a3b8"],
      ],
      o = r.reduce(function (e, t) {
        return e + t[1];
      }, 0),
      i = 0,
      s = 2 * Math.PI * 42;
    ((t("sDonors").innerHTML =
      '<svg viewBox="0 0 120 120" width="150" height="150">' +
      r
        .map(function (e) {
          var t = (e[1] / o) * s,
            n =
              '<circle cx="60" cy="60" r="42" fill="none" stroke="' +
              e[2] +
              '" stroke-width="18" stroke-dasharray="' +
              t.toFixed(2) +
              " " +
              (s - t).toFixed(2) +
              '" stroke-dashoffset="' +
              (-i).toFixed(2) +
              '" transform="rotate(-90 60 60)"/>';
          return ((i += t), n);
        })
        .join("") +
      '<text x="60" y="58" text-anchor="middle" font-size="15" font-weight="800" fill="currentColor">' +
      ((e.don / e.uniq) * 100).toFixed(1).replace(".", ",") +
      ' %</text><text x="60" y="73" text-anchor="middle" font-size="8" fill="currentColor">dárců</text></svg><ul class="plain small">' +
      r
        .map(function (e) {
          return (
            '<li><span class="dot" style="background:' +
            e[2] +
            '"></span>' +
            e[0] +
            ": <b>" +
            e[1].toLocaleString("cs-CZ") +
            "</b> (" +
            ((e[1] / o) * 100).toFixed(1).replace(".", ",") +
            " %)</li>"
          );
        })
        .join("") +
      "</ul>"),
      (t("sDonTxt").textContent =
        "Dárci tvoří malou část publika, ale vysílání je zdarma pro všechny. Z registrovaných přispívá " +
        ((e.donReg / e.reg) * 100).toFixed(0) +
        " %. Dárci sledují v průměru déle (podíl na čase sledování cca 11 %)."));
    var l = Math.max.apply(null, e.hours);
    t("sHours").innerHTML = e.hours
      .map(function (e, t) {
        return (
          '<div title="' +
          t +
          ":00 – " +
          e +
          ' %"><i style="height:' +
          (e / l) * 100 +
          '%"></i><span>' +
          (t % 3 ? "" : t) +
          "</span></div>"
        );
      })
      .join("");
  }
  t("pSlot").onchange = function () {
    "" !== this.value && (ja(Zn(ma, Jn())[+this.value], Jn()), (this.value = ""));
  };
  var Pa;
  function Na() {
    if (t("pNow")) {
      var e = Zn(ma, Jn()),
        n = new Date(),
        a = R(n),
        o = e.filter(function (e) {
          return e.t <= a && a < qn(e);
        })[0],
        i = e.filter(function (e) {
          return e.t > a;
        })[0];
      if (
        ((t("pNow").innerHTML = o
          ? E(o.t + " " + o.title) + ' <span class="mut small">' + E(ya(o.host)) + "</span>"
          : '<span class="mut">volno (smyčka relace)</span>'),
        o)
      ) {
        var s = o.t.split(":"),
          l = 60 * +s[0] + +s[1],
          u = 60 * n.getHours() + n.getMinutes();
        t("pNowBar").firstChild.style.width = Math.min(100, ((u - l) / o.len) * 100) + "%";
      } else t("pNowBar").firstChild.style.width = "0";
      if (((t("pNext").textContent = i ? i.t + " " + i.title : "zítra"), i)) {
        var c = i.t.split(":"),
          d = 60 * +c[0] + +c[1] - (60 * n.getHours() + n.getMinutes());
        t("pNextIn").textContent =
          "za " +
          (d >= 60 ? Math.floor(d / 60) + " h " + (d % 60) + " min" : d + " min") +
          " · " +
          ya(i.host);
      }
      var p = r.filter(function (e) {
          return e.ok;
        }).length,
        v = r.reduce(function (e, t) {
          return e + (t.ok ? t.dur : 0);
        }, 0);
      ((t("pRel").textContent = r.length
        ? ee >= 0
          ? "▶ " + (ee + 1) + "/" + r.length
          : p + " položek"
        : "nesestaveno"),
        (t("pRelSub").textContent = r.length ? D(v) + " min · " + (ne ? "🔊 zvuk" : "🔇 bez zvuku") : ""));
      var k = r.filter(function (e) {
        return !e.ok;
      }).length;
      ((t("pPend").textContent = k), t("pPend").parentNode.classList.toggle("warn", k > 0));
      var m = bt(),
        h = m.filter(function (e) {
          return (mt.state[e.id] || {}).err;
        }).length,
        f = m.reduce(function (e, t) {
          return e + ((mt.state[t.id] || {}).newCount || 0);
        }, 0);
      ((t("pSrc").textContent = m.length ? m.length + " kanálů" : "nevybráno"),
        (t("pSrcSub").textContent = m.length
          ? (f ? "+" + f + " nových" : "bez nových") +
            (h ? " · " + h + " s chybou" : "") +
            (mt.proxy ? "" : " · ruční režim")
          : "vyberte v registru"),
        (t("pView").textContent = ((qe() || {}).viewers || 0).toLocaleString("cs-CZ")));
    }
  }
  ((t("sSrc").querySelector("tbody").innerHTML = [
    [
      "Vestavěný měřicí skript Naší TV",
      "země, jazyk poslechu, zařízení, živě/na vyžádání, pořady, doba sledování, lajky",
      "bez cookies; IP adresa se nezapisuje, ukládají se jen denní souhrny",
      "připraven k přenosu do portálu",
    ],
    [
      "Databáze portálu (účty a dary)",
      "registrovaní, dárci vs. diváci zdarma, průměrný dar; věk a kraj z dobrovolného dotazníku",
      "jen souhrnné údaje; dotazník je dobrovolný a lze ho smazat",
      "v portálu",
    ],
    [
      "Matomo (vlastní server, open source)",
      "podrobné návštěvy, odkud diváci přišli, cesty po webu",
      "data zůstávají u nás, lze provozovat bez cookies",
      "volitelné – napojení URL + token",
    ],
    [
      "Plausible Analytics",
      "jednoduché přehledy: země, zařízení, zdroje návštěv",
      "bez cookies, hosting v EU",
      "volitelné",
    ],
    [
      "Google Analytics 4",
      "odhad věku, pohlaví a zájmů (Google Signals)",
      "vyžaduje cookies a souhlas, data u Googlu – podle charty nedoporučujeme",
      "nezapojeno",
    ],
  ]
    .map(function (e) {
      return (
        "<tr><td><b>" +
        e[0] +
        "</b></td><td>" +
        e[1] +
        '</td><td class="mut">' +
        e[2] +
        "</td><td>" +
        e[3] +
        "</td></tr>"
      );
    })
    .join("")),
    (t("sSnippet").value =
      '\x3c!-- vložit do šablony portálu --\x3e\n<script defer src="/static/ntv-stats.js"><\/script>\n\n/* ntv-stats.js – bez cookies, nic se neukládá do zařízení diváka */\n(function(){\n  var ua=navigator.userAgent;\n  var dev=/SMART-TV|SmartTV|Tizen|WebOS/i.test(ua)?"tv":/iPad|Tablet/i.test(ua)?"tablet":/Mobi|Android/i.test(ua)?"mobil":"pocitac";\n  function send(ev,extra){\n    var d=Object.assign({e:ev,p:location.pathname,l:(document.documentElement.lang||navigator.language||"").slice(0,2),dv:dev},extra||{});\n    if(navigator.sendBeacon)navigator.sendBeacon("/api/stat",JSON.stringify(d));\n  }\n  send("view");\n  window.ntvStat=send; // ntvStat("play",{show:"pocasi",live:0}), ntvStat("watch",{s:60}), ntvStat("like",{id:"s-pocasi"})\n})();\n\n/* Server: zemi určí z IP (GeoIP, offline databáze), IP hned zahodí a přičte\n   záznam do denního souhrnu (den, země, jazyk, zařízení, událost, pořad).\n   Dárce vs. zdarma se páruje s přihlášeným účtem jen jako příznak, ne jménem. */'),
    (t("sPer").onchange = Ta),
    t("rundown").addEventListener("click", function (e) {
      var t = e.target.closest("button");
      if (t) {
        var n,
          a = function (e) {
            return t.hasAttribute(e) ? +t.getAttribute(e) : null;
          };
        if (null != (n = a("data-rp"))) (r[n].ok || (r[n].ok = !0), SvgClip.audioUnlock(), ne && he(), ge(n));
        else if (null != (n = a("data-rok"))) r[n].ok = !0;
        else if (null != (n = a("data-rx"))) ((r[n].ok = !1), n === ee && ge(n + 1));
        else if (null != (n = a("data-ru")) || null != (n = a("data-rd"))) {
          var o = t.hasAttribute("data-ru") ? n - 1 : n + 1;
          if (o < 0 || o >= r.length) return;
          var i = r[n];
          ((r[n] = r[o]), (r[o] = i), ee === n ? (ee = o) : ee === o && (ee = n));
        }
        (Y(), be(), Na());
      }
    }),
    setInterval(Na, 5e3),
    (t("qNext").onclick = function () {
      var e = Zn(ma, Jn()),
        n = R(new Date()),
        r =
          e.filter(function (e) {
            return e.t > n && !za[e.type];
          })[0] ||
          e.filter(function (e) {
            return !za[e.type];
          })[0];
      r &&
        ((t("pStart").value = r.t),
        (t("pLen").value = Math.min(60, Math.max(2, r.len))),
        (t("pAud").value = "senior" === r.type ? "senior" : "mladez" === r.type ? "mladez" : ""),
        (t("pProfile").value = ma.days[Jn()].profile),
        (t("pCats").value = r.cats || ""),
        Q(),
        be(),
        Na(),
        (t("onAir").textContent =
          "Sestaveno pro " +
          r.t +
          " " +
          r.title +
          (a.length ? "" : " – zatím nejsou načtené zprávy (Zdroje)")));
    }),
    (t("qFetch").onclick = function () {
      St(!1).then(Na);
    }),
    (t("qBrk").onclick = function () {
      (t("brkTxt").focus(), t("brkTxt").scrollIntoView({ block: "center" }));
    }),
    document.addEventListener("keydown", function (e) {
      if (t("t4").classList.contains("on")) {
        var n = e.target.tagName;
        if (!(/INPUT|TEXTAREA|SELECT/.test(n) || e.ctrlKey || e.metaKey || e.altKey)) {
          var a = e.key.toLowerCase();
          if (" " === a) (e.preventDefault(), t(ee >= 0 ? "bStop" : "bOnAir").click());
          else if ("n" === a) t("bSkip").click();
          else if ("m" === a) ye(!ne);
          else {
            if ("b" !== a) return;
            (e.preventDefault(), t("qBrk").click());
          }
          Na();
        }
      }
    }),
    pe(),
    Na(),
    (Pa = Zn(ma, Jn())),
    (t("pProfile").innerHTML =
      '<option value="auto">Profil: podle rozvrhu</option>' +
      Object.keys(In)
        .map(function (e) {
          return '<option value="' + e + '">Profil: ' + In[e].n + "</option>";
        })
        .join("")),
    (t("pSlot").innerHTML =
      '<option value="">Dnešní rozvrh…</option>' +
      Pa.map(function (e, t) {
        return '<option value="' + t + '">' + e.t + " " + E(e.title) + "</option>";
      }).join("")),
    ga(),
    Ta(),
    pa());
  var Ea = "../api/vysilani.php";
  function La(e) {
    var t = e.story;
    return !(
      !t ||
      (!t.untr &&
        !(function (e) {
          if (((e = " " + String(e || "").toLowerCase() + " "), /[ěščřžůňťď]/.test(e))) return !1;
          var t = e.match(/ (the|and|of|to|is|with|for|in|on|der|die|und|ist|les|des|est|się)(?= )/g);
          return !!t && t.length >= 3;
        })(e.title + " " + e.text))
    );
  }
  var Oa = {},
    Ra = null;
  function Da(e) {
    var t = Math.round((Date.now() / 1e3 - e) / 60);
    return t < 1
      ? "právě teď"
      : t < 60
        ? "před " + t + " min"
        : t < 1440
          ? "před " + Math.round(t / 60) + " h"
          : "před " + Math.round(t / 1440) + " dny";
  }
  function _a() {
    if ("file:" !== location.protocol && /\/studio\//.test(location.pathname)) {
      var e = r
        .map(function (e) {
          return e.pubId;
        })
        .filter(Boolean);
      fetch(Ea + "?a=stav" + (e.length ? "&ids=" + e.join(",") : ""), { credentials: "same-origin" })
        .then(function (e) {
          return e.json();
        })
        .then(function (n) {
          if (n.ok) {
            var a = n.vyrobna,
              r = Object.keys(n.preklady || {})
                .map(function (e) {
                  return e + " " + n.preklady[e];
                })
                .join(", ");
            n.stav && (Oa = n.stav);
            var o = 0,
              i = 0,
              s = 0;
            e.forEach(function (e) {
              var t = Oa[e];
              !t || t.umi || t.hlas ? (o++, t && t.hlas && i++) : s++;
            });
            var l = t("pubDot");
            (e.length
              ? ((l.style.display = ""), (l.className = "pdot " + (o ? (i >= o ? "g" : "y") : "o")))
              : (l.style.display = "none"),
              e.length && be(),
              clearTimeout(Ra),
              e.length && i < o && (Ra = setTimeout(_a, 2e4)),
              (t("pubInfo").textContent =
                (e.length
                  ? (o
                      ? i >= o
                        ? "Hlas hotový (" + i + "/" + o + ")"
                        : "Výrobna pracuje: namluveno " + i + " z " + o
                      : "Bez hlasu výrobny") +
                    (s ? " · " + s + "× moderátorka (hlas prohlížeče)" : "") +
                    " · "
                  : "") +
                "Web: " +
                n.polozek +
                " zpráv ve vysílání · s hlasem výrobny " +
                n.s_hlasem +
                (r ? " · překlady " + r : "") +
                " · výrobna: " +
                (a
                  ? "naposledy " + Da(a.kdy) + (Date.now() / 1e3 - a.kdy > 1800 ? " ⚠ neběží?" : "")
                  : "zatím se nepřihlásila")));
          } else t("pubInfo").textContent = "Web: " + (n.error || "chyba");
        })
        .catch(function () {
          t("pubInfo").textContent = "Web: stav nelze načíst.";
        });
    } else t("pubInfo").textContent = "Web: zveřejnit lze jen ve studiu na hostingu (tady je ukázka).";
  }
  function Va() {
    return "file:" !== location.protocol && /\/studio\//.test(location.pathname);
  }
  function Ia(e) {
    return Va()
      ? fetch(
          Ea + "?a=autopilot",
          e
            ? {
                method: "POST",
                credentials: "same-origin",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify(e),
              }
            : { credentials: "same-origin" },
        )
          .then(function (e) {
            return e.json();
          })
          .then(function (e) {
            e.ok
              ? (function (e) {
                  var n = e.nastaveni,
                    a = n.last;
                  ((t("apOn").checked = !!n.enabled),
                    (t("apEvery").value = String(n.every_h)),
                    (t("apMax").value = n.per_run),
                    document.activeElement !== t("apMail") && (t("apMail").value = n.email || ""),
                    (t("apCron").textContent = e.cron));
                  var px = e.prepis || {};
                  t("apPrepis").value = px.rezim || "auto";
                  t("apPrepis").onchange = function () {
                    Ia({ prepis: this.value });
                  };
                  t("apPrepisInfo").textContent =
                    (px.ziva ? "přepis běží" + (px.model ? " (" + px.model + ")" : "") : "přepis na počítači neběží (Prepis.cmd)") +
                    " · za 48 h přepsáno " + (px.hotovo || 0) + ", jen odkaz " + (px.odkaz || 0) + ", doslova " + (px.doslova || 0) + ", čeká " + (px.ceka || 0) + ", neprošlo kontrolou " + (px.nejde || 0);
                  var r = n.last_run ? n.last_run + 3600 * n.every_h : 0,
                    o = Date.now() / 1e3;
                  ((t("apDot").className =
                    "pdot " +
                    (n.enabled ? (a && a.kdy >= n.last_run - 5 && o - a.kdy < 3600 * n.every_h + 1800 ? "g" : "y") : "o")),
                    (t("apState").textContent = n.enabled
                      ? a
                        ? "naposledy " +
                          Da(a.kdy) +
                          ": zveřejněno " +
                          a.zverejneno +
                          ", ke schválení " +
                          a.ke_schvaleni +
                          (a.ke_schvaleni
                            ? a.email
                              ? " (e-mail odeslán)"
                              : " (e-mail neodešel – zkontrolujte adresu)"
                            : "") +
                          " · další běh " +
                          (r > o
                            ? "za " + Math.max(1, Math.round((r - o) / 60)) + " min"
                            : "při nejbližší návštěvě webu")
                        : "zatím neběžel"
                      : "vypnuto"));
                  var i = e.cekajici || [];
                  t("apPend").innerHTML = i.length
                    ? "<b>Čeká na schválení: " +
                      i.length +
                      "</b>" +
                      i
                        .map(function (e) {
                          return (
                            '<div class="rdrow" style="display:flex;gap:8px;align-items:flex-start;padding:6px 0;border-top:1px solid var(--line)"><div style="flex:1"><b>' +
                            E(e.title) +
                            '</b><div class="small">' +
                            E(e.text) +
                            '</div><div class="mut small">' +
                            E(e.src) +
                            " · téma „" +
                            E(e.why) +
                            "“ · " +
                            Da(e.ts) +
                            '</div></div><button class="pri sm" data-apok="' +
                            e.id +
                            '">✓ Schválit</button><button class="sm" data-apno="' +
                            e.id +
                            '">✕</button></div>'
                          );
                        })
                        .join("")
                    : '<span class="mut small">Nic nečeká na schválení.</span>';
                })(e)
              : alert(e.error || "Chyba autopilota");
          })
          .catch(function () {
            t("apState").textContent = "stav nelze načíst";
          })
      : ((t("apState").textContent =
          "autopilot běží na serveru – ovládá se ve studiu na hostingu (tady je ukázka)"),
        (t("apDot").className = "pdot o"),
        Promise.resolve());
  }
  ((t("qPub").onclick = function () {
    var e = r
      .filter(function (e) {
        return e.ok && "news" === e.kind && e.story && e.text && !La(e);
      })
      .map(function (e) {
        var t = e.story,
          n = S(t);
        return {
          title: e.title,
          text: e.text,
          c: t.cat,
          p: n.p,
          t: n.t,
          src: e.src,
          host: tt(e).id,
          mt: t.mt || "",
        };
      });
    if (e.length)
      if (/\/studio\//.test(location.pathname) && "file:" !== location.protocol) {
        var n = r.filter(function (e) {
          return e.ok && "news" === e.kind && La(e);
        });
        if (
          !n.length ||
          confirm(
            n.length +
              "× zpráva v cizím jazyce bez překladu se nezveřejní:\n\n" +
              n
                .map(function (e) {
                  return "• " + e.title;
                })
                .join("\n") +
              "\n\nPokračovat se zbytkem (" +
              e.length +
              ")?",
          )
        ) {
          var a = this;
          ((a.disabled = !0),
            (a.textContent = "📡 Zveřejňuji…"),
            fetch(Ea + "?a=publikuj", {
              method: "POST",
              credentials: "same-origin",
              headers: { "Content-Type": "application/json" },
              body: JSON.stringify({ items: e }),
            })
              .then(function (e) {
                return e.json();
              })
              .then(function (e) {
                ((a.disabled = !1), (a.textContent = "📡 Zveřejnit na web"), e.ok)
                  ? (r
                      .filter(function (e) {
                        return e.ok && "news" === e.kind && e.story && e.text && !La(e);
                      })
                      .forEach(function (t, n) {
                        t.pubId = (e.ids || [])[n];
                      }),
                    oa("zveřejněno na web: " + e.n + " zpráv (" + e.new + " nových)"),
                    be(),
                    (t("pubInfo").textContent =
                      "Zveřejněno " +
                      e.n +
                      " zpráv (" +
                      e.new +
                      " nových). Výrobna je namluví při dalším průchodu (do 10 min) – tečka pak zezelená."),
                    (t("pubDot").style.display = ""),
                    (t("pubDot").className = "pdot y"),
                    setTimeout(_a, 4e3))
                  : alert("Nezveřejněno: " + (e.error || "chyba"));
              })
              .catch(function () {
                ((a.disabled = !1),
                  (a.textContent = "📡 Zveřejnit na web"),
                  alert("Spojení s webem selhalo."));
              }));
        }
      } else alert("Tohle je ukázka studia. Zveřejnit na web lze ve studiu na hostingu (/studio/).");
    else alert("V relaci nejsou žádné schválené zprávy. Nejdřív sestavte a schvalte relaci.");
  }),
    _a(),
    setInterval(_a, 6e4),
    (t("apSave").onclick = function () {
      Ia({
        enabled: t("apOn").checked ? 1 : 0,
        every_h: +t("apEvery").value,
        per_run: +t("apMax").value,
        email: t("apMail").value.trim(),
      });
    }),
    (t("apOn").onchange = function () {
      Ia({ enabled: this.checked ? 1 : 0 });
    }),
    (t("apRun").onclick = function () {
      var e = this;
      ((e.disabled = !0),
        (e.textContent = "▶ Běží… (až minutu)"),
        Ia({ run: 1 }).then(function () {
          ((e.disabled = !1), (e.textContent = "▶ Spustit teď"), _a());
        }));
    }),
    (t("apPend").onclick = function (e) {
      var t = e.target,
        n = t.getAttribute("data-apok"),
        a = t.getAttribute("data-apno");
      (n || a) && ((t.disabled = !0), Ia({ decide: n || a, ok: n ? 1 : 0 }).then(_a));
    }),
    Ia(),
    setInterval(function () {
      Ia();
    }, 12e4));
  var Ha = Ea.replace("vysilani.php", "reklama.php"),
    Ba = Ea.replace("vysilani.php", "divak.php"),
    Ka = {
      nova: "čeká na schválení",
      ceka_platba: "schváleno – čeká na platbu",
      vysila: "schváleno",
      zamitnuto: "zamítnuto",
    };
  function Ua(e) {
    return Va()
      ? fetch(
          Ha + "?a=studio",
          e
            ? {
                method: "POST",
                credentials: "same-origin",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify(e),
              }
            : { credentials: "same-origin" },
        )
          .then(function (e) {
            return e.json();
          })
          .then(function (e) {
            e.ok
              ? e.ads
                ? (function (e) {
                    var n = e.cfg,
                      a = e.ads,
                      r = a.filter(function (e) {
                        return "nova" === e.stav;
                      }).length;
                    ((t("adMode").value = n.mode),
                      (t("adCr").value = n.cena.cr),
                      (t("adKr").value = n.cena.kraj),
                      (t("adZa").value = n.cena.zahr),
                      document.activeElement !== t("adUc") && (t("adUc").value = n.ucet || ""));
                    ((t("adDot").className = "pdot " + (r ? "y" : "g")),
                      (t("adState").textContent = a.length
                        ? a.length +
                          " objednávek, ke schválení " +
                          r +
                          " · " +
                          ("test" === n.mode ? "testovací provoz" : "ostrý provoz")
                        : "zatím žádná objednávka"),
                      (t("adList").innerHTML = a
                        .map(function (e) {
                          var t =
                            "nova" === e.stav
                              ? '<button class="pri" data-adok="' +
                                e.id +
                                '">✓ Schválit</button><button data-adno="' +
                                e.id +
                                '">✕ Zamítnout</button>'
                              : "ceka_platba" === e.stav
                                ? '<button class="pri" data-adpaid="' +
                                  e.id +
                                  '">💰 Zaplaceno</button><button data-adno="' +
                                  e.id +
                                  '">✕</button>'
                                : "vysila" === e.stav
                                  ? '<button data-adno="' + e.id + '">Zastavit</button>'
                                  : "";
                          return (
                            '<div style="display:flex;gap:8px;align-items:flex-start;padding:7px 0;border-top:1px solid var(--line)"><div style="flex:1"><b>' +
                            E(e.nazev) +
                            "</b>" +
                            (e.riziko
                              ? ' <span style="background:#fef3c7;color:#92400e;padding:1px 6px;border-radius:4px;font-size:12px">citlivé téma</span>'
                              : "") +
                            '<div class="small">' +
                            E(e.text) +
                            '</div><div class="mut small">' +
                            E(e.firma) +
                            " · " +
                            E(e.email) +
                            " · " +
                            E(e.reg.join(", ")) +
                            " · " +
                            E(e.od) +
                            " – " +
                            E(e.do) +
                            " · " +
                            e.delka +
                            " s · " +
                            e.denne +
                            "×/den · " +
                            e.cena +
                            " Kč · <b>" +
                            (Ka[e.stav] || e.stav) +
                            (e.aktivni ? " · právě vysílá" : "") +
                            '</b></div></div><div style="display:flex;gap:6px;flex-wrap:wrap">' +
                            t +
                            '<button data-addel="' +
                            e.id +
                            '" title="Smazat">🗑</button></div></div>'
                          );
                        })
                        .join("")));
                  })(e)
                : Ua()
              : alert(e.error || "Chyba reklamy");
          })
          .catch(function () {
            t("adState").textContent = "stav nelze načíst";
          })
      : ((t("adState").textContent = "ovládá se ve studiu na hostingu"),
        (t("adDot").className = "pdot o"),
        Promise.resolve());
  }
  ((t("adSave").onclick = function () {
    Ua({
      akce: "nastaveni",
      nastaveni: {
        mode: t("adMode").value,
        cena: { cr: +t("adCr").value, kraj: +t("adKr").value, zahr: +t("adZa").value },
        ucet: t("adUc").value.trim(),
      },
    });
  }),
    (t("adList").onclick = function (e) {
      var t,
        n = e.target;
      (t = n.getAttribute("data-adok"))
        ? Ua({ akce: "rozhodni", id: t, ano: 1 })
        : (t = n.getAttribute("data-adno"))
          ? Ua({ akce: "rozhodni", id: t, ano: 0 })
          : (t = n.getAttribute("data-adpaid"))
            ? Ua({ akce: "zaplaceno", id: t })
            : (t = n.getAttribute("data-addel")) &&
              confirm("Smazat objednávku?") &&
              Ua({ akce: "smaz", id: t });
    }));
  var Ja = {
    CZ: "Celé Česko",
    PHA: "Praha",
    STC: "Středočeský",
    JHC: "Jihočeský",
    PLK: "Plzeňský",
    KVK: "Karlovarský",
    ULK: "Ústecký",
    LBK: "Liberecký",
    HKK: "Královéhradecký",
    PAK: "Pardubický",
    VYS: "Vysočina",
    JHM: "Jihomoravský",
    OLK: "Olomoucký",
    MSK: "Moravskoslezský",
    ZLK: "Zlínský",
    FR: "Čech ve Francii",
    IT: "Čech v Itálii",
    DE: "Čech v Německu",
    AT: "Čech v Rakousku",
    ES: "Čech ve Španělsku",
    HR: "Čech v Chorvatsku",
    GR: "Čech v Řecku",
    SK: "Čech na Slovensku",
    PL: "Čech v Polsku",
    EU: "Čech v jiné zemi EU",
    XX: "Čech mimo EU",
  };
  function Za() {
    Va()
      ? fetch(Ba + "?a=prehled", { credentials: "same-origin" })
          .then(function (e) {
            return e.json();
          })
          .then(function (e) {
            if (e.ok) {
              var n = e.regiony,
                a = Object.keys(n),
                r = a.reduce(function (e, t) {
                  return e + n[t];
                }, 0);
              ((t("stState").textContent = r
                ? "měsíc " + e.mesic + ": " + r + " započítaných voleb (jen diváci se souhlasem)"
                : "zatím žádná data (počítají se jen diváci, kteří souhlasili s cookies)"),
                (t("stBody").innerHTML = a
                  .map(function (e) {
                    var t = Math.round((n[e] / r) * 100);
                    return (
                      '<div style="display:flex;gap:8px;align-items:center;margin:2px 0"><span style="width:11em">' +
                      E(Ja[e] || e) +
                      '</span><span style="flex:1;background:var(--line);border-radius:4px;height:10px"><span style="display:block;height:10px;border-radius:4px;background:var(--brand2);width:' +
                      t +
                      '%"></span></span><b style="width:3em;text-align:right">' +
                      n[e] +
                      "</b></div>"
                    );
                  })
                  .join("")));
            }
          })
          .catch(function () {})
      : (t("stState").textContent = "ukázka");
  }
  function qa(e) {
    return Va()
      ? fetch(
          Ha.replace("reklama.php", "rozpocet.php") + (e ? "?a=uloz" : "?a=cti"),
          e
            ? {
                method: "POST",
                credentials: "same-origin",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify(e),
              }
            : { credentials: "same-origin" },
        )
          .then(function (e) {
            return e.json();
          })
          .then(function (e) {
            e.ok
              ? (function (e) {
                  var n = function (e) {
                    return Math.round(e).toLocaleString("cs-CZ") + " Kč";
                  };
                  ((t("rzState").textContent = "aktualizováno"),
                    (t("rzSum").textContent =
                      "Náklady " +
                      n(e.costs) +
                      " · cíl " +
                      n(e.need) +
                      " · vybráno " +
                      n(e.have) +
                      " (" +
                      e.donors +
                      " příspěvků)"),
                    document.activeElement !== t("rzCil") && (t("rzCil").value = e.cil || ""));
                  var a = function (e, t, a) {
                    return (
                      '<div style="display:flex;gap:8px;padding:3px 0;border-top:1px solid var(--line)"><span style="flex:1">' +
                      E(t) +
                      ' <span class="mut">' +
                      E(e.d) +
                      "</span></span><b>" +
                      n(a) +
                      '</b><button data-rzdel="' +
                      e.id +
                      '" title="Smazat">✕</button></div>'
                    );
                  };
                  t("rzList").innerHTML =
                    "<b>Náklady</b>" +
                    e.naklady
                      .map(function (e) {
                        return a(e, e.l, e.a);
                      })
                      .join("") +
                    '<div style="margin-top:6px"><b>Příspěvky</b></div>' +
                    (e.dary.length
                      ? e.dary
                          .map(function (e) {
                            return a(e, e.w, e.a);
                          })
                          .join("")
                      : '<div class="mut">zatím žádné</div>');
                })(e)
              : alert(e.error || "Chyba rozpočtu");
          })
          .catch(function () {
            t("rzState").textContent = "nelze načíst";
          })
      : ((t("rzState").textContent = "ukázka"), Promise.resolve());
  }
  function Fa() {
    Va()
      ? fetch(Ha.replace("reklama.php", "pocet.php") + "?a=prehled", { credentials: "same-origin" })
          .then(function (e) {
            return e.json();
          })
          .then(function (e) {
            if (e.ok) {
              ((t("pcState").textContent =
                "aktualizováno " +
                new Date().toLocaleTimeString("cs-CZ", { hour: "2-digit", minute: "2-digit" })),
                (t("pcNow").textContent =
                  "Právě sleduje " +
                  e.now.watching +
                  " · na webu " +
                  e.now.online +
                  " · celkem návštěv " +
                  e.now.total));
              var n = function (e, t) {
                return (
                  "<tr><td>" +
                  e +
                  '</td><td style="text-align:right">' +
                  t.v +
                  '</td><td style="text-align:right">' +
                  t.min +
                  '</td><td style="text-align:right">' +
                  t.peak +
                  "</td></tr>"
                );
              };
              t("pcTab").innerHTML =
                '<tr class="mut"><th style="text-align:left">období</th><th style="text-align:right">návštěvy</th><th style="text-align:right">minut sledování</th><th style="text-align:right">špička sledujících</th></tr>' +
                n("dnes", e.den) +
                n("7 dní", e.tyden) +
                n("30 dní", e.mesic);
              var a,
                r,
                o = e.hodiny || {},
                i = 1;
              for (a = 0; a < 24; a++) i = Math.max(i, o[("0" + a).slice(-2)] || 0);
              var s = "";
              for (a = 0; a < 24; a++)
                s +=
                  '<i title="' +
                  a +
                  ":00 – " +
                  (r = o[("0" + a).slice(-2)] || 0) +
                  ' sleduje" style="flex:1;background:#1f4fbf;height:' +
                  Math.max(2, Math.round((r / i) * 60)) +
                  'px;border-radius:2px 2px 0 0"></i>';
              t("pcHours").innerHTML = s;
              var l = Object.keys(e.regiony || {})
                  .map(function (t) {
                    return t + " " + e.regiony[t] + " min";
                  })
                  .join(" · "),
                u = e.zarizeni || {};
              t("pcExtra").textContent =
                "Dnes po hodinách (špička sledujících). Regiony (30 dní, jen se souhlasem): " +
                (l || "zatím nic") +
                ". Zařízení (minuty): mobil " +
                (u.m || 0) +
                ", tablet " +
                (u.t || 0) +
                ", počítač " +
                (u.d || 0) +
                ".";
            } else t("pcState").textContent = e.error || "chyba";
          })
          .catch(function () {
            t("pcState").textContent = "nelze načíst";
          })
      : (t("pcState").textContent = "ukázka");
  }
  ((t("rzCilGo").onclick = function () {
    qa({ akce: "cil", castka: +t("rzCil").value || 0 });
  }),
    (t("rzNGo").onclick = function () {
      (qa({ akce: "naklad", popis: t("rzNP").value, castka: +t("rzNA").value }),
        (t("rzNP").value = ""),
        (t("rzNA").value = ""));
    }),
    (t("rzDGo").onclick = function () {
      (qa({ akce: "dar", kdo: t("rzDK").value, castka: +t("rzDA").value }),
        (t("rzDK").value = ""),
        (t("rzDA").value = ""));
    }),
    t("rzList").addEventListener("click", function (e) {
      var t = e.target.getAttribute("data-rzdel");
      t && confirm("Opravdu smazat tuto položku?") && qa({ akce: "smaz", id: t });
    }),
    Ua(),
    Za(),
    Fa(),
    qa(),
    setInterval(function () {
      (Ua(), Za(), Fa());
    }, 12e4));
})(),
  (function () {
    var e = null,
      t = {},
      n = function (e) {
        return document.getElementById(e);
      };
    function a(e) {
      return String(null == e ? "" : e).replace(/[&<>"]/g, function (e) {
        return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[e];
      });
    }
    function r(e, t) {
      var a = n("mdMsg");
      ((a.textContent = e), (a.style.color = t ? "#b91c1c" : "#15803d"));
    }
    function o(e, t) {
      var n = { credentials: "same-origin" };
      return (
        t &&
          ((n.method = "POST"),
          (n.headers = { "Content-Type": "application/json", "X-NTV": "1" }),
          (n.body = JSON.stringify(t))),
        fetch("../api/pravidla.php?a=" + e, n).then(function (e) {
          return e.json();
        })
      );
    }
    function i() {
      /\/studio\//.test(location.pathname)
        ? o("nacti")
            .then(function (r) {
              var o, i, u, c, d;
              r.ok
                ? ((e = r.pravidla),
                  (t = r.moderatori || {}),
                  e.chovani || (e.chovani = {}),
                  (e.profily && !Array.isArray(e.profily)) || (e.profily = {}),
                  (e.hoste = e.hoste || []),
                  (e.dialogy = e.dialogy || []),
                  (o = e.chovani || {}),
                  (i = o.rozlouceni || []),
                  (u = o.prechody || {}),
                  (c = o.varovani || {}),
                  (d = o.radost || {}),
                  (n("mdCh").innerHTML =
                    '<div class="small mut">Rozloučení podle denní doby (od hodiny → slovo)</div><div id="mdRo">' +
                    i
                      .map(function (e, t) {
                        return (
                          '<span style="margin-right:10px">od <input data-ro="' +
                          t +
                          '" data-f="od" type="number" min="0" max="23" value="' +
                          a(e.od) +
                          '" style="width:52px"> <input data-ro="' +
                          t +
                          '" data-f="slovo" value="' +
                          a(e.slovo) +
                          '" style="width:140px"></span>'
                        );
                      })
                      .join("") +
                    '</div><p><label>Úvodní zprávy v přehledu <input id="mdUv" type="number" min="1" max="6" value="' +
                    a(o.uvod_pocet || 3) +
                    '" style="width:52px"></label></p><p><label><input type="checkbox" id="mdVaO"' +
                    (c.on ? " checked" : "") +
                    '> Před varováním říct</label> <input id="mdVaT" value="' +
                    a(c.text || "") +
                    '" style="width:260px"></p><p><label><input type="checkbox" id="mdRaO"' +
                    (d.on ? " checked" : "") +
                    '> Před dobrou zprávou říct</label> <input id="mdRaT" value="' +
                    a(d.text || "") +
                    '" style="width:260px"></p><p><label><input type="checkbox" id="mdPrO"' +
                    (u.on ? " checked" : "") +
                    '> Přechodové fráze mezi zprávami (jedna na řádek)</label><br><textarea id="mdPrF" rows="4" style="width:100%">' +
                    a((u.fraze || []).join("\n")) +
                    '</textarea></p><p>Závěrečná věta<br><input id="mdZa" value="' +
                    a(o.zaver || "") +
                    '" style="width:100%"></p>'),
                  (n("mdPf").innerHTML = Object.keys(t)
                    .map(function (n) {
                      var r = (function (e) {
                          for (var t = (window.SvgClip && SvgClip.PERSONAS) || [], n = 0; n < t.length; n++)
                            if (t[n].id === e) return t[n];
                          return {};
                        })(n),
                        o = e.profily[n] || {};
                      function i(e, t) {
                        return s(e, null != o[e] ? o[e] : null != r[e] ? r[e] : "", t);
                      }
                      return (
                        '<div class="card" data-id="' +
                        n +
                        '" style="margin-bottom:8px"><b>' +
                        a(t[n]) +
                        '</b> <span class="mut small">(' +
                        n +
                        ')</span><div class="row" style="gap:8px;flex-wrap:wrap;margin-top:6px"><label class="small">jméno ' +
                        i("name", 190) +
                        '</label><label class="small">role ' +
                        i("role", 260) +
                        '</label></div><div style="margin-top:6px"><textarea data-k="bio" rows="2" style="width:100%" placeholder="představení">' +
                        a(null != o.bio ? o.bio : r.bio || "") +
                        '</textarea></div><div class="row" style="gap:8px;flex-wrap:wrap;margin-top:6px"><label class="small">motto ' +
                        i("motto", 300) +
                        '</label><label class="small">výška hlasu ' +
                        s("pitch", null != o.pitch ? o.pitch : r.pitch || 1, 60) +
                        '</label><label class="small">tempo ' +
                        s("rate", null != o.rate ? o.rate : r.rate || 1, 60) +
                        "</label></div></div>"
                      );
                    })
                    .join("")),
                  (n("mdHo").innerHTML = e.hoste
                    .map(function (e, t) {
                      return (
                        '<div class="row" data-i="' +
                        t +
                        '" style="gap:8px;flex-wrap:wrap;margin-bottom:6px"><span class="mut small">' +
                        a(e.id) +
                        '</span><input data-k="name" value="' +
                        a(e.name) +
                        '" style="width:210px"><input data-k="role" value="' +
                        a(e.role) +
                        '" style="width:300px"></div>'
                      );
                    })
                    .join("")),
                  l(),
                  (n("mdInfo").textContent = "verze " + (e.verze || 1)))
                : (n("mdInfo").textContent = r.error || "chyba");
            })
            .catch(function () {
              n("mdInfo").textContent = "nelze načíst";
            })
        : (n("mdInfo").textContent = "ukázka – načítá se jen ve studiu na hostingu");
    }
    function s(e, t, n, r) {
      return (
        '<input data-k="' +
        e +
        '" value="' +
        a(t) +
        '" style="width:' +
        n +
        'px" placeholder="' +
        a(r || "") +
        '">'
      );
    }
    function l() {
      n("mdDl").innerHTML =
        e.dialogy
          .map(function (n, r) {
            var o = n.radky || [];
            return (
              '<div class="card" data-d="' +
              r +
              '" style="margin-bottom:10px"><div class="row" style="gap:8px;flex-wrap:wrap;align-items:center"><label><input type="checkbox" data-k="on"' +
              (n.on ? " checked" : "") +
              '> zapnuto</label><input data-k="n" value="' +
              a(n.n) +
              '" style="width:280px" maxlength="80"><select data-k="typ">' +
              [
                ["interview", "Interview"],
                ["stul", "Kulatý stůl"],
                ["pohovor", "Pohovor s hosty"],
              ]
                .map(function (e) {
                  return (
                    '<option value="' +
                    e[0] +
                    '"' +
                    (e[0] === n.typ ? " selected" : "") +
                    ">" +
                    e[1] +
                    "</option>"
                  );
                })
                .join("") +
              '</select><span class="mut small">(' +
              a(n.id) +
              ')</span><button data-act="del">Smazat</button></div><input data-k="popis" value="' +
              a(n.popis || "") +
              '" style="width:100%;margin-top:6px" placeholder="popis pořadu"><div class="small mut" style="margin-top:6px">Obsazení (2–5 postav, aspoň jeden moderátor/ka). První je ten, kdo pořad vede.</div><div class="row" style="gap:6px;flex-wrap:wrap">' +
              (n.cast || [])
                .map(function (r, o) {
                  return (
                    '<span><select data-cast="' +
                    o +
                    '">' +
                    ((i = r),
                    Object.keys(t)
                      .map(function (e) {
                        return [e, t[e]];
                      })
                      .concat(
                        e.hoste.map(function (e) {
                          return [e.id, e.name + " (host)"];
                        }),
                      )
                      .map(function (e) {
                        return (
                          '<option value="' +
                          e[0] +
                          '"' +
                          (e[0] === i ? " selected" : "") +
                          ">" +
                          a(e[1]) +
                          "</option>"
                        );
                      })
                      .join("") + "</select>") +
                    ((n.cast || []).length > 2
                      ? '<a href="#" data-act="rmc" data-j="' + o + '" title="Odebrat">✕</a>'
                      : "") +
                    "</span>"
                  );
                  var i;
                })
                .join("") +
              ((n.cast || []).length < 5 ? '<button data-act="addc">＋ postava</button>' : "") +
              '</div><div class="small mut" style="margin-top:6px">Dialog – řádek po řádku</div>' +
              o
                .map(function (r, o) {
                  return (
                    '<div class="row" style="gap:6px;margin-bottom:4px;align-items:flex-start"><select data-who="' +
                    o +
                    '">' +
                    (n.cast || [])
                      .map(function (n, o) {
                        return (
                          '<option value="' +
                          o +
                          '"' +
                          (o === r.who ? " selected" : "") +
                          ">" +
                          a(
                            t[n] ||
                              (
                                e.hoste.filter(function (e) {
                                  return e.id === n;
                                })[0] || {}
                              ).name ||
                              n,
                          ) +
                          "</option>"
                        );
                      })
                      .join("") +
                    '</select><textarea data-tx="' +
                    o +
                    '" rows="2" style="flex:1">' +
                    a(r.text) +
                    '</textarea><a href="#" data-act="rml" data-j="' +
                    o +
                    '" title="Smazat řádek">✕</a></div>'
                  );
                })
                .join("") +
              '<button data-act="addl">＋ řádek</button></div>'
            );
          })
          .join("") || '<p class="mut small">Zatím žádný pořad.</p>';
    }
    function u() {
      var t = n("mdDl").querySelectorAll("[data-d]");
      [].forEach.call(t, function (t) {
        var n = e.dialogy[+t.dataset.d];
        ((n.on = t.querySelector('[data-k="on"]').checked),
          (n.n = t.querySelector('[data-k="n"]').value),
          (n.typ = t.querySelector('[data-k="typ"]').value),
          (n.popis = t.querySelector('[data-k="popis"]').value),
          (n.cast = [].map.call(t.querySelectorAll("[data-cast]"), function (e) {
            return e.value;
          })),
          (n.radky = [].map.call(t.querySelectorAll("[data-tx]"), function (e) {
            var n = e.dataset.tx;
            return { who: +t.querySelector('[data-who="' + n + '"]').value, text: e.value };
          })));
      });
    }
    (n("mdDl").addEventListener("click", function (n) {
      var a = n.target.dataset && n.target.dataset.act;
      if (a) {
        n.preventDefault();
        var r = n.target.closest("[data-d]");
        u();
        var o = e.dialogy[+r.dataset.d];
        if ("del" === a) {
          if (!confirm("Smazat pořad „" + o.n + "“?")) return;
          e.dialogy.splice(+r.dataset.d, 1);
        } else if ("addc" === a) {
          var i = o.cast,
            s = Object.keys(t)
              .concat(
                e.hoste.map(function (e) {
                  return e.id;
                }),
              )
              .filter(function (e) {
                return i.indexOf(e) < 0;
              })[0];
          s && o.cast.push(s);
        } else if ("rmc" === a) {
          var c = +n.target.dataset.j;
          (o.cast.splice(c, 1),
            (o.radky = o.radky
              .filter(function (e) {
                return e.who !== c;
              })
              .map(function (e) {
                return { who: e.who > c ? e.who - 1 : e.who, text: e.text };
              })));
        } else
          "addl" === a
            ? o.radky.push({
                who: o.radky.length ? (o.radky[o.radky.length - 1].who + 1) % o.cast.length : 0,
                text: "",
              })
            : "rml" === a && o.radky.splice(+n.target.dataset.j, 1);
        l();
      }
    }),
      (n("mdAdd").onclick = function () {
        if (e) {
          u();
          for (
            var n = 1;
            e.dialogy.some(function (e) {
              return e.id === "novy" + n;
            });
          )
            n++;
          var a = Object.keys(t)[0],
            r = e.hoste[0] ? e.hoste[0].id : Object.keys(t)[1];
          (e.dialogy.push({
            id: "novy" + n,
            n: "Nový pořad",
            typ: "interview",
            on: !1,
            popis: "",
            cast: [a, r],
            radky: [
              { who: 0, text: "Dobrý den, vítejte." },
              { who: 1, text: "Děkuji za pozvání." },
            ],
          }),
            l());
        }
      }),
      n("mdRo"),
      (n("mdSave").onclick = function () {
        var t, a;
        e &&
          (u(),
          o("uloz", {
            pravidla: {
              chovani:
                ((a = e.chovani || {}),
                (a.rozlouceni = [].map.call(n("mdRo").querySelectorAll("span"), function (e) {
                  var t = e.querySelectorAll("input");
                  return { od: +t[0].value || 0, slovo: t[1].value };
                })),
                (a.uvod_pocet = +n("mdUv").value || 3),
                (a.varovani = { on: n("mdVaO").checked, text: n("mdVaT").value }),
                (a.radost = { on: n("mdRaO").checked, text: n("mdRaT").value }),
                (a.prechody = {
                  on: n("mdPrO").checked,
                  fraze: n("mdPrF")
                    .value.split("\n")
                    .map(function (e) {
                      return e.trim();
                    })
                    .filter(Boolean),
                }),
                (a.zaver = n("mdZa").value),
                a),
              profily:
                ((t = {}),
                [].forEach.call(n("mdPf").querySelectorAll("[data-id]"), function (e) {
                  var n = {};
                  ([].forEach.call(e.querySelectorAll("[data-k]"), function (e) {
                    n[e.dataset.k] = e.value;
                  }),
                    (t[e.dataset.id] = n));
                }),
                t),
              hoste: e.hoste.map(function (t) {
                var a = n("mdHo").querySelector('[data-i="' + e.hoste.indexOf(t) + '"]');
                return {
                  id: t.id,
                  name: a.querySelector('[data-k="name"]').value,
                  role: a.querySelector('[data-k="role"]').value,
                };
              }),
              dialogy: e.dialogy,
            },
          }).then(function (e) {
            e.ok
              ? (r("Uloženo. Změny se ve vysílání projeví do několika minut."), i())
              : r("Neuloženo: " + (e.chyby || [e.error]).join(" "), !0);
          }));
      }),
      (n("mdReload").onclick = function () {
        i();
      }));
    var c = document.querySelector('.tabs [data-t="tMD"]');
    c &&
      c.addEventListener("click", function () {
        e || i();
      });
  })(),
  (function () {
    var e = "../api/pravidla.php",
      t = null,
      n = {},
      a = {},
      r = function (e) {
        return document.getElementById(e);
      };
    function o(e) {
      return String(null == e ? "" : e).replace(/[&<>"]/g, function (e) {
        return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[e];
      });
    }
    function i(e, t) {
      var n = r("prMsg");
      ((n.textContent = e), (n.style.color = t ? "#b91c1c" : "#15803d"));
    }
    function s(t, n) {
      var a = { credentials: "same-origin" };
      return (
        n &&
          ((a.method = "POST"),
          (a.headers = { "Content-Type": "application/json", "X-NTV": "1" }),
          (a.body = JSON.stringify(n))),
        fetch(e + "?a=" + t, a).then(function (e) {
          return e.json();
        })
      );
    }
    function l(e) {
      return (e || []).join("\n");
    }
    function u() {
      /\/studio\//.test(location.pathname)
        ? s("nacti")
            .then(function (e) {
              var o;
              e.ok
                ? ((t = e.pravidla),
                  (n = e.moderatori),
                  (a = e.obrazky),
                  e.vychozi,
                  c(),
                  (o = e.varovani) && o.length && i("Upozornění: " + o.join(" · "), !1),
                  (r("prInfo").textContent =
                    "verze " +
                    (t.verze || 1) +
                    (t.ulozeno
                      ? " · uloženo " + new Date(1e3 * t.ulozeno).toLocaleString("cs-CZ")
                      : " · výchozí nastavení")))
                : (r("prInfo").textContent = e.error || "chyba");
            })
            .catch(function () {
              r("prInfo").textContent = "nelze načíst";
            })
        : (r("prInfo").textContent = "ukázka – pravidla se načítají jen ve studiu na hostingu");
    }
    function c() {
      r("prRub").innerHTML = t.rubriky
        .map(function (e, t) {
          var r,
            i,
            s = a.rubriky[e.id] || [];
          return (
            '<div class="card" data-i="' +
            t +
            '" style="margin-bottom:8px"><div class="row" style="gap:8px;flex-wrap:wrap;align-items:center"><label><input type="checkbox" data-k="on"' +
            (e.on ? " checked" : "") +
            '> zapnuto</label><input data-k="ico" value="' +
            o(e.ico) +
            '" style="width:44px;text-align:center" maxlength="4"><input data-k="n" value="' +
            o(e.n) +
            '" maxlength="40" style="width:170px"><span class="mut small">(' +
            o(e.id) +
            ')</span><label class="small">čte ' +
            ((r = e.host),
            "<select " +
              (i ? 'id="' + i + '"' : "") +
              ' data-k="host">' +
              Object.keys(n)
                .map(function (e) {
                  return (
                    '<option value="' + e + '"' + (e === r ? " selected" : "") + ">" + o(n[e]) + "</option>"
                  );
                })
                .join("") +
              '</select></label><button data-act="up" title="Výš">▲</button><button data-act="dn" title="Níž">▼</button>') +
            (e.vlastni ? '<button data-act="del">Smazat</button>' : "") +
            '</div><textarea data-k="kw" rows="2" style="width:100%;margin-top:6px" placeholder="klíčová slova – jedno na řádek nebo čárkou">' +
            o(l(e.kw)) +
            '</textarea><div class="small mut" style="margin-top:4px">Obrázky (' +
            s.length +
            '): </div><div class="row" style="gap:6px;flex-wrap:wrap">' +
            s
              .map(function (e) {
                return (
                  '<span style="position:relative;display:inline-block;opacity:' +
                  (e.skryt ? 0.35 : 1) +
                  '"><img src="../' +
                  o(e.u) +
                  '" loading="lazy" style="width:84px;height:48px;object-fit:cover;border-radius:6px;display:block"><span style="position:absolute;left:0;right:0;bottom:0;display:flex;justify-content:space-between;background:#000a;border-radius:0 0 6px 6px"><a href="#" data-act="hide" data-f="' +
                  o(e.f) +
                  '" style="color:#fff;padding:2px 5px" title="' +
                  (e.skryt ? "Zobrazit" : "Skrýt") +
                  '">' +
                  (e.skryt ? "👁" : "🚫") +
                  "</a>" +
                  (e.up
                    ? '<a href="#" data-act="rm" data-f="' +
                      o(e.f) +
                      '" style="color:#fff;padding:2px 5px" title="Smazat">🗑</a>'
                    : "") +
                  "</span></span>"
                );
              })
              .join("") +
            '<label class="pri" style="cursor:pointer;padding:10px 12px;border:1px dashed #888;border-radius:6px">＋ Nahrát<input type="file" accept="image/*" data-act="up" data-cil="' +
            o(e.id) +
            '" hidden></label></div></div>'
          );
        })
        .join("");
      var e = t.rubriky.filter(function (e) {
        return e.on;
      });
      ((r("prTD").innerHTML = e
        .map(function (e) {
          return '<option value="' + e.id + '">' + o(e.n) + "</option>";
        })
        .join("")),
        (r("prBn").value = t.body.nadpis),
        (r("prBt").value = t.body.text),
        (r("prBv").value = t.body.vychozi),
        (r("prCit").value = l(t.citliva)),
        (r("prStr").value = (t.zkratky_stran || []).join(", ")),
        (r("prRad").value = (t.radost || []).join(", ")),
        (r("prVar").value = (t.varovani || []).join(", ")),
        (r("prVik").innerHTML =
          '<option value="">nikdo</option>' +
          Object.keys(n)
            .map(function (e) {
              return (
                '<option value="' +
                e +
                '"' +
                (e === t.vikend_host ? " selected" : "") +
                ">" +
                o(n[e]) +
                "</option>"
              );
            })
            .join("")),
        (r("prPlan").innerHTML =
          '<table style="width:100%;border-collapse:collapse">' +
          Object.keys(t.plan)
            .map(function (e) {
              var n = t.plan[e];
              return (
                '<tr data-c="' +
                e +
                '"><td>' +
                o(n.n) +
                (n.reg ? ' <span class="mut small">' + n.reg + "</span>" : "") +
                '</td><td><input type="number" min="0" max="20" data-k="pocet" value="' +
                n.pocet +
                '" style="width:56px"></td><td><select data-k="rub">' +
                t.rubriky
                  .map(function (e) {
                    return (
                      '<option value="' +
                      e.id +
                      '"' +
                      (e.id === n.rub ? " selected" : "") +
                      ">" +
                      o(e.n) +
                      "</option>"
                    );
                  })
                  .join("") +
                "</select></td></tr>"
              );
            })
            .join("") +
          "</table>"));
      var i = t.titulek;
      ((r("prTM").value = i.max),
        (r("prTV2").checked = !!i.opravit_velka),
        (r("prTZ").checked = !!i.odstranit_zdroj),
        (r("prTP").value = (i.predpony || []).join(", ")),
        (r("prTZD").value = (i.zdroje || []).join(", ")),
        d(),
        (r("prReg").innerHTML = Object.keys(t.ohniska)
          .sort()
          .map(function (e) {
            var n = a.regiony[e];
            return (
              '<div class="card" data-reg="' +
              e +
              '" style="margin:0"><b>' +
              e +
              "</b>" +
              (n && n.up ? ' <span class="mut small">nahráno</span>' : "") +
              (n
                ? '<img src="../' +
                  o(n.u) +
                  '" loading="lazy" style="width:100%;height:80px;object-fit:cover;object-position:' +
                  o(t.ohniska[e]) +
                  ';border-radius:6px;margin:4px 0">'
                : '<div class="mut small">bez obrázku</div>') +
              '<label class="small">ohnisko <input data-k="foc" value="' +
              o(t.ohniska[e].replace(/%/g, "")) +
              '" style="width:70px"></label> <label class="pri" style="cursor:pointer;padding:6px 10px;border:1px dashed #888;border-radius:6px">Nahrát<input type="file" accept="image/*" data-act="upr" data-cil="' +
              e +
              '" hidden></label>' +
              (n && n.up ? ' <a href="#" data-act="rmr" data-f="' + o(n.u.split("f=")[1]) + '">🗑</a>' : "") +
              "</div>"
            );
          })
          .join("")));
    }
    function d() {
      r("prPoz").innerHTML = t.pozdrav
        .map(function (e, t) {
          return (
            '<div class="row" style="gap:8px;margin-bottom:4px" data-p="' +
            t +
            '"><label>od <input type="number" min="0" max="23" data-k="od" value="' +
            e.od +
            '" style="width:56px"> h</label><input data-k="slovo" value="' +
            o(e.slovo) +
            '" maxlength="30">' +
            (t ? '<button data-act="pdel">✕</button>' : "") +
            "</div>"
          );
        })
        .join("");
    }
    function p(e) {
      return String(e)
        .split(/[\n,;]+/)
        .map(function (e) {
          return e.trim();
        })
        .filter(Boolean);
    }
    function v() {
      var e = [];
      document.querySelectorAll("#prRub > .card").forEach(function (n) {
        var a = t.rubriky[+n.dataset.i];
        e.push({
          id: a.id,
          n: n.querySelector("[data-k=n]").value,
          on: n.querySelector("[data-k=on]").checked,
          ico: n.querySelector("[data-k=ico]").value,
          host: n.querySelector("[data-k=host]").value,
          kw: p(n.querySelector("[data-k=kw]").value),
          vlastni: a.vlastni,
        });
      });
      var n = {};
      document.querySelectorAll("#prPlan tr").forEach(function (e) {
        n[e.dataset.c] = {
          pocet: +e.querySelector("[data-k=pocet]").value,
          rub: e.querySelector("[data-k=rub]").value,
        };
      });
      var a = [];
      document.querySelectorAll("#prPoz > div").forEach(function (e) {
        a.push({ od: +e.querySelector("[data-k=od]").value, slovo: e.querySelector("[data-k=slovo]").value });
      });
      var o = {};
      return (
        document.querySelectorAll("#prReg [data-reg]").forEach(function (e) {
          o[e.dataset.reg] = e.querySelector("[data-k=foc]").value;
        }),
        {
          rubriky: e,
          body: { nadpis: +r("prBn").value, text: +r("prBt").value, vychozi: +r("prBv").value },
          citliva: p(r("prCit").value),
          zkratky_stran: p(r("prStr").value),
          radost: p(r("prRad").value),
          varovani: p(r("prVar").value),
          vikend_host: r("prVik").value,
          plan: n,
          pozdrav: a,
          ohniska: o,
          skryte: t.skryte,
          titulek: {
            max: +r("prTM").value,
            opravit_velka: r("prTV2").checked,
            odstranit_zdroj: r("prTZ").checked,
            predpony: p(r("prTP").value),
            zdroje: p(r("prTZD").value),
          },
        }
      );
    }
    function k(n, a) {
      var r = n.files[0];
      if (r) {
        var o = new FormData();
        (o.append("f", r),
          o.append("k", a),
          o.append("cil", n.dataset.cil),
          i("Nahrávám…"),
          fetch(e + "?a=nahraj", {
            method: "POST",
            credentials: "same-origin",
            headers: { "X-NTV": "1" },
            body: o,
          })
            .then(function (e) {
              return e.json();
            })
            .then(function (e) {
              e.ok
                ? (i("Obrázek nahrán."),
                  (function (e) {
                    v();
                    (t.rubriky.forEach(function (e) {}), e());
                  })(function () {
                    u();
                  }))
                : i(e.error || "Nahrání selhalo", !0);
            })
            .catch(function () {
              i("Nahrání selhalo", !0);
            }));
      }
    }
    (document.addEventListener("click", function (e) {
      var n = e.target.closest && e.target.closest("#tPR [data-act]");
      if (n && t) {
        var r = n.dataset.act;
        if ("up" !== r && "upr" !== r) {
          e.preventDefault();
          var o = n.closest("[data-i]");
          if ("up" === r || "dn" === r) {
            var l = v();
            t.rubriky = l.rubriky.map(function (e, n) {
              return Object.assign({}, t.rubriky[n], e);
            });
            var p = +o.dataset.i,
              k = "up" === r ? p - 1 : p + 1;
            if (k < 0 || k >= t.rubriky.length) return;
            var m = t.rubriky[p];
            return ((t.rubriky[p] = t.rubriky[k]), (t.rubriky[k] = m), void c());
          }
          if ("del" === r) {
            if (!confirm("Smazat rubriku?")) return;
            l = v();
            return (
              (t.rubriky = l.rubriky.map(function (e, n) {
                return Object.assign({}, t.rubriky[n], e);
              })),
              t.rubriky.splice(+o.dataset.i, 1),
              void c()
            );
          }
          if ("hide" === r) {
            var h = n.dataset.f;
            ((p = t.skryte.indexOf(h)) < 0 ? t.skryte.push(h) : t.skryte.splice(p, 1),
              i("Změna obrázku se projeví po uložení."));
            l = v();
            return (
              (t.rubriky = l.rubriky.map(function (e, n) {
                return Object.assign({}, t.rubriky[n], e);
              })),
              a.rubriky[o.dataset.i && t.rubriky[+o.dataset.i].id].forEach(function (e) {
                e.f === h && (e.skryt = p < 0);
              }),
              void c()
            );
          }
          if ("rm" !== r && "rmr" !== r) {
            if ("pdel" === r) {
              l = v();
              return (
                (t.pozdrav = l.pozdrav),
                t.pozdrav.splice(+n.closest("[data-p]").dataset.p, 1),
                void d()
              );
            }
          } else {
            if (!confirm("Smazat nahraný obrázek?")) return;
            s("smaz", { k: "rm" === r ? "rubriky" : "regiony", f: n.dataset.f }).then(function (e) {
              (i(e.ok ? "Smazáno." : e.error || "Chyba", !e.ok), u());
            });
          }
        }
      }
    }),
      document.addEventListener("change", function (e) {
        var t = e.target;
        (t.dataset && "up" === t.dataset.act && k(t, "rubriky"),
          t.dataset && "upr" === t.dataset.act && k(t, "regiony"));
      }),
      (r("prSave").onclick = function () {
        s("uloz", { pravidla: v() }).then(function (e) {
          e.ok
            ? (i(
                "Uloženo." +
                  (e.varovani && e.varovani.length ? " Upozornění: " + e.varovani.join(" · ") : ""),
              ),
              u())
            : i("Neuloženo: " + (e.chyby || [e.error]).join(" "), !0);
        });
      }),
      (r("prReload").onclick = u),
      (r("prAdd").onclick = function () {
        var e = r("prNewN").value.trim();
        if (e && t) {
          var n =
              e
                .toLowerCase()
                .normalize("NFD")
                .replace(/[̀-ͯ]/g, "")
                .replace(/[^a-z0-9]/g, "")
                .slice(0, 12) || "rub",
            o = v();
          ((t.rubriky = o.rubriky.map(function (e, n) {
            return Object.assign({}, t.rubriky[n], e);
          })),
            t.rubriky.some(function (e) {
              return e.id === n;
            }) && (n += Math.floor(90 * Math.random() + 10)),
            t.rubriky.push({ id: n, n: e, on: !0, host: "tereza", ico: "", kw: [], vlastni: !0 }),
            (a.rubriky[n] = []),
            (r("prNewN").value = ""),
            c(),
            i("Rubrika přidána – po uložení se objeví v plánu autopilota i na webu."));
        }
      }),
      (r("prPozAdd").onclick = function () {
        if (t) {
          var e = v();
          ((t.pozdrav = e.pozdrav), t.pozdrav.push({ od: 12, slovo: "Dobrý den" }), d());
        }
      }),
      (r("prDefault").onclick = function () {
        confirm("Vrátit všechna pravidla do výchozího stavu? Současná verze zůstane v historii.") &&
          s("vychozi", {}).then(function (e) {
            (i(e.ok ? "Obnoveno výchozí nastavení." : "Chyba", !e.ok), u());
          });
      }),
      (r("prHistBtn").onclick = function () {
        s("historie").then(function (e) {
          var t = r("prHist");
          e.verze && e.verze.length
            ? ((t.innerHTML = e.verze
                .map(function (e) {
                  return (
                    "<div>" +
                    (e.kdy ? new Date(1e3 * e.kdy).toLocaleString("cs-CZ") : e.id) +
                    " · verze " +
                    (e.verze || "?") +
                    " · " +
                    o(e.kdo) +
                    ' <a href="#" data-hid="' +
                    o(e.id) +
                    '">obnovit</a></div>'
                  );
                })
                .join("")),
              t.querySelectorAll("[data-hid]").forEach(function (e) {
                e.onclick = function (t) {
                  (t.preventDefault(),
                    confirm("Obnovit tuto verzi?") &&
                      s("obnov", { id: e.dataset.hid }).then(function (e) {
                        (i(e.ok ? "Verze obnovena." : (e.chyby || ["Chyba"]).join(" "), !e.ok), u());
                      }));
                };
              }))
            : (t.textContent = "Historie je prázdná.");
        });
      }),
      (r("prTest").onclick = function () {
        s("test", {
          nadpis: r("prTN").value,
          text: r("prTT").value,
          vychozi: r("prTD").value,
          vikend: r("prTV").checked,
        }).then(function (e) {
          if (e.ok) {
            var t = e.vysledek;
            r("prTR").innerHTML =
              "<b>Rubrika: " +
              o(t.n) +
              "</b> – " +
              o(t.duvod) +
              "<br>Účel: " +
              o(t.p) +
              (t.p_slova && t.p_slova.length ? " (" + o(t.p_slova.join(", ")) + ")" : "") +
              " · " +
              (t.citliva
                ? '<b style="color:#b91c1c">citlivé – čekalo by na schválení</b> (' +
                  o(t.citliva_slova.join(", ")) +
                  ")"
                : "běžné – šlo by rovnou do vysílání") +
              " · čte " +
              o(n[t.host] || t.host) +
              "<br>Titulek po úpravě: <i>" +
              o(t.titulek) +
              "</i>";
          } else r("prTR").textContent = e.error;
        });
      }));
    var m = document.querySelector('.tabs [data-t="tPR"]');
    m &&
      m.addEventListener("click", function () {
        t || u();
      });
  })(),
  (function () {
    var e = null,
      t = function (e) {
        return document.getElementById(e);
      },
      n = function (e) {
        return String(null == e ? "" : e).replace(/[&<>"]/g, function (e) {
          return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[e];
        });
      };
    function a(e, t) {
      var n = { credentials: "same-origin" };
      return (
        t &&
          ((n.method = "POST"),
          (n.headers = { "Content-Type": "application/json", "X-NTV": "1" }),
          (n.body = JSON.stringify(t))),
        fetch("../api/sezony.php?a=" + e, n)
          .then(function (e) {
            return e.json();
          })
          .catch(function () {
            return { ok: !1, error: "Spojení se serverem selhalo." };
          })
      );
    }
    function r(n) {
      ((e = n.sezony),
        (t("szOn").checked = !!e.zapnuto),
        (t("szInfo").textContent =
          "Teď platí: " + (n.nyni && n.nyni.length ? n.nyni.join(", ") : "žádné období")),
        o());
    }
    function o() {
      var a = "";
      (e.obdobi.forEach(function (e, t) {
        var r = "velikonoce" === e.typ;
        a +=
          '<div class="card" style="padding:10px;border:1px solid var(--line,#d5dbe3)"><div class="row" style="gap:8px;flex-wrap:wrap;align-items:center"><label><input type="checkbox" data-f="on" data-i="' +
          t +
          '"' +
          (e.on ? " checked" : "") +
          '> </label><input data-f="n" data-i="' +
          t +
          '" value="' +
          n(e.n) +
          '" style="width:170px;font-weight:700"> <span class="mut small">od</span><input data-f="od" data-i="' +
          t +
          '" value="' +
          n(e.od) +
          '" style="width:64px" title="' +
          (r ? "dní před nedělí" : "MM-DD") +
          '"> <span class="mut small">do</span><input data-f="do" data-i="' +
          t +
          '" value="' +
          n(e.do) +
          '" style="width:64px"> <span class="mut small">síla</span><select data-f="w" data-i="' +
          t +
          '">' +
          [1, 2, 3, 4, 5]
            .map(function (t) {
              return "<option" + (t == e.w ? " selected" : "") + ">" + t + "</option>";
            })
            .join("") +
          '</select><span style="flex:1"></span><button data-del="' +
          t +
          '" title="Smazat období">🗑</button></div><textarea data-f="kw" data-i="' +
          t +
          '" rows="2" style="width:100%;margin-top:6px" placeholder="klíčová slova oddělená čárkou">' +
          n(e.kw) +
          "</textarea></div>";
      }),
        (t("szList").innerHTML = a || '<p class="mut">Žádná období.</p>'));
    }
    function i() {
      ((e.zapnuto = t("szOn").checked),
        t("szList")
          .querySelectorAll("[data-f]")
          .forEach(function (t) {
            var n = e.obdobi[+t.dataset.i];
            if (n) {
              var a = t.dataset.f;
              n[a] = "on" === a ? t.checked : "w" === a ? +t.value : t.value;
            }
          }));
    }
    function s(e, n) {
      var a = t("szMsg");
      ((a.style.color = n ? "#b91c1c" : "#15803d"), (a.textContent = e));
    }
    ((t("szSave").onclick = function () {
      e &&
        (i(),
        a("uloz", { sezony: e }).then(function (e) {
          e.ok
            ? (r(e), s("Uloženo. Autopilot to použije při dalším průchodu."))
            : s(e.error || "Uložení selhalo.", 1);
        }));
    }),
      (t("szAdd").onclick = function () {
        e &&
          (i(),
          e.obdobi.push({
            id: "vlastni" + Date.now().toString(36),
            n: "Nové období",
            typ: "datum",
            od: "01-01",
            do: "01-07",
            w: 2,
            on: !0,
            kw: "",
          }),
          o());
      }),
      (t("szDef").onclick = function () {
        confirm("Vrátit výchozí nastavení sezón?") &&
          a("vychozi", {}).then(function (e) {
            e.ok && (r(e), s("Vráceno výchozí nastavení."));
          });
      }),
      t("szList").addEventListener("click", function (t) {
        var n = t.target.closest("[data-del]");
        n && (i(), e.obdobi.splice(+n.dataset.del, 1), o());
      }));
    var l = document.querySelector('.tabs [data-t="tSZ"]');
    l &&
      l.addEventListener("click", function () {
        e ||
          a("nacti").then(function (e) {
            e.ok ? r(e) : s(e.error || "Nelze načíst.", 1);
          });
      });
  })());
</script><script>
/* 2.12 / Visual AI 0.4.12 – schvalování AI ilustrací (api/ilustrace.php) */
(function(){
  var API="../api/ilustrace.php",tok="",filtr="ceka",$=function(i){return document.getElementById(i)};
  if(!$("tIL"))return;
  try{$("ilKdo").value=localStorage.getItem("ilKdo")||""}catch(e){}
  function esc(s){return String(s==null?"":s).replace(/[&<>"]/g,function(c){return{"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;"}[c]})}
  function kdo(){var k=$("ilKdo").value.trim();if(!k){$("ilMsg").textContent="Vyplňte své jméno (zapisuje se do auditu).";$("ilKdo").focus();return""}try{localStorage.setItem("ilKdo",k)}catch(e){}return k}
  function api(a,body){var o={credentials:"same-origin",headers:{}};if(body){o.method="POST";o.headers["Content-Type"]="application/json";o.headers["X-NTV-Token"]=tok;o.body=JSON.stringify(body)}
    return fetch(API+"?a="+a,o).then(function(r){return r.json()})}
  var STAV={ceka:["čeká","acc"],schvaleno:["schváleno","ok"],zamitnuto:["zamítnuto","red"],stazeno:["staženo z vysílání","red"]};
  function karta(p){var st=STAV[p.stav]||[p.stav,""],b="";
    if(p.stav==="ceka")b='<button class="xs ok" data-il="schvalit">Schválit</button> <button class="xs" data-il="zamitnout">Zamítnout</button>';
    else if(p.stav==="schvaleno")b='<button class="xs" data-il="stahnout">Stáhnout z vysílání</button>';
    else b=p.vysilani?'<button class="xs" data-il="obnovit">Znovu schválit</button>':'';
    return '<div class="card" style="margin:0;padding:0;overflow:hidden" data-id="'+esc(p.id)+'"><img loading="lazy" src="'+API+'?a=nahled&id='+esc(p.id)+'" style="width:100%;display:block;aspect-ratio:16/9;object-fit:cover;background:var(--btn)">'+
      '<div style="padding:8px 10px"><div class="row"><span class="tag '+st[1]+'">'+esc(st[0])+(p.auto?" · automaticky":"")+'</span><span class="tag">'+esc(p.rubrika)+(p.tema?" / "+esc(p.tema):"")+'</span><span class="tag">'+esc(p.oznaceni)+'</span></div>'+
      '<div class="small" style="margin:4px 0">'+esc(p.popis)+'</div><div class="mut small">'+esc(p.model)+' · '+esc(p.licence)+(p.vysilani?"":" · <b>jen test, nelze do vysílání</b>")+(p.rozhodl?'<br>Rozhodl: '+esc(p.rozhodl)+(p.duvod?" – "+esc(p.duvod):""):"")+'</div>'+
      '<div class="row" style="margin-top:6px">'+b+'</div></div></div>'}
  function nacti(){$("ilMsg").textContent="Načítám…";
    api("seznam&filtr="+filtr).then(function(d){if(!d.ok){$("ilMsg").textContent=d.error||"Chyba";return}
      $("ilMsg").textContent=d.polozky.length?"":"Žádné ilustrace v tomto výběru.";
      $("ilPocet").textContent=d.pocty.ceka?"("+d.pocty.ceka+")":"";
      var pr=d.pravidlo||{};$("ilPravidlo").textContent=pr.auto?"zapnuto – "+(pr.kdo||"")+", od "+(pr.od||""):"vypnuto – vše čeká na ruční schválení";
      $("ilAuto").textContent=pr.auto?"Vypnout":"Zapnout";$("ilAuto").dataset.auto=pr.auto?"1":"";
      $("ilGrid").innerHTML=d.polozky.map(karta).join("")}).catch(function(){$("ilMsg").textContent="Server nedostupný."})}
  function start(){return api("token").then(function(d){tok=d.token||"";nacti()})}
  document.querySelector('.tabs [data-t="tIL"]').addEventListener("click",function(){tok?nacti():start()});
  $("ilObnov").addEventListener("click",nacti);
  [].forEach.call(document.querySelectorAll("[data-ilf]"),function(b){b.addEventListener("click",function(){
    [].forEach.call(document.querySelectorAll("[data-ilf]"),function(x){x.classList.toggle("on",x===b)});filtr=b.dataset.ilf;nacti()})});
  $("ilAuto").addEventListener("click",function(){var k=kdo();if(!k)return;var zap=!this.dataset.auto;
    if(zap&&!confirm("Zapnout automatické schvalování ilustrací?\n\nIlustrace z modelů s licencí pro vysílání se schválí bez ruční kontroly. V auditu bude uvedeno vaše jméno a datum."))return;
    api("pravidlo_nastav",{auto:zap,kdo:k}).then(function(d){d.ok?nacti():$("ilMsg").textContent=d.error})});
  $("ilGrid").addEventListener("click",function(e){var b=e.target.closest("[data-il]");if(!b)return;var k=kdo();if(!k)return;
    var akce=b.dataset.il,id=b.closest("[data-id]").dataset.id,duvod="";
    if(akce==="zamitnout"||akce==="stahnout"){duvod=prompt(akce==="stahnout"?"Proč stáhnout z vysílání?":"Důvod zamítnutí:","");if(!duvod)return}
    b.disabled=true;api("rozhodni",{id:id,akce:akce,kdo:k,duvod:duvod}).then(function(d){d.ok?nacti():($("ilMsg").textContent=d.error,b.disabled=false)})});
  if(document.querySelector('.tabs [data-t="tIL"]').classList.contains("on"))start();
  api("token").then(function(d){tok=d.token||"";return api("seznam&filtr=ceka")}).then(function(d){if(d&&d.ok&&d.pocty.ceka)$("ilPocet").textContent="("+d.pocty.ceka+")"}).catch(function(){});
})();
</script><script>
/* 2.51 – výroba videí na přání majitele (api/vysilani.php: vyroba_seznam, k_vyrobe, k_vyrobe_zrusit) */
(function(){
  var API="../api/vysilani.php",tok="",HOSTY=SvgClip.PERSONAS.reduce(function(o,p){if(p.vyroba)o[p.id]=p.name.split(" ")[0];return o},{}),$=function(i){return document.getElementById(i)};
  if(!$("tVY"))return;
  function esc(s){return String(s==null?"":s).replace(/[&<>"]/g,function(c){return{"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;"}[c]})}
  function kdy(t){var m=Math.round((Date.now()/1e3-t)/60);return m<60?m+" min":m<1440?Math.round(m/60)+" h":Math.round(m/1440)+" d"}
  function token(){return tok?Promise.resolve(tok):fetch("../api/ilustrace.php?a=token",{credentials:"same-origin"}).then(function(r){return r.json()}).then(function(d){tok=d.token||"";return tok})}
  function post(a,body){return token().then(function(t){return fetch(API+"?a="+a,{method:"POST",credentials:"same-origin",headers:{"Content-Type":"application/json","X-NTV-Token":t},body:JSON.stringify(body)}).then(function(r){return r.json()})})}
  function vyber(it){var h=it.vyroba?it.vyroba.host:(HOSTY[it.host]?it.host:"tereza");
    return '<select data-vyh>'+Object.keys(HOSTY).map(function(k){return '<option value="'+k+'"'+(k===h?" selected":"")+'>'+HOSTY[k]+'</option>'}).join("")+'</select>'}
  function radek(it){var v=it.vyroba,stav;
    if(v&&v.stav==="ceka")stav='<span class="tag acc">ve frontě · '+esc(HOSTY[v.host]||v.host)+'</span> <button class="xs" data-vya="zrusit">Zrušit</button>';
    else stav=(v&&v.stav==="hotovo"?'<span class="tag ok">vyrobeno</span> ':'')+vyber(it)+' <button class="xs ok" data-vya="poslat">'+(it.video?"Vyrobit znovu":"Poslat k výrobě")+'</button>';
    return '<tr data-id="'+esc(it.id)+'"><td class="mut small">'+kdy(it.ts)+'</td><td><b>'+esc(it.title||"(bez titulku)")+'</b><div class="mut small">'+esc(it.text)+'</div></td><td>'+esc(it.c)+'</td><td>'+esc(HOSTY[it.host]||it.host)+(it.umi?"":' <span class="tag red" title="Pro tohoto moderátora výroba nemá hlas – vyberte moderátorku">bez hlasu výroby</span>')+(it.znaky>705?' <span class="tag red" title="Výroba vyrobí jen zprávy do 155 znaků titulku a 550 znaků textu">dlouhý text – výroba přeskočí</span>':'')+'</td><td>'+(it.video?'<span class="tag ok">má video</span>':'–')+'</td><td>'+stav+'</td></tr>'}
  var data=null;
  function kresli(){if(!data)return;var L=data.items.filter(function(it){return !$("vyJenBez").checked||!it.video||(it.vyroba&&it.vyroba.stav==="ceka")});
    var f=data.items.filter(function(it){return it.vyroba&&it.vyroba.stav==="ceka"}).length;
    $("vyPocet").textContent=f?"("+f+")":"";
    $("vyInfo").textContent=data.items.filter(function(it){return it.video}).length+" z "+data.items.length+" zpráv má video · ve frontě "+f+(data.verejne?"":" · ⚠ videa na webu nejsou zveřejněná");
    $("vyList").innerHTML=L.map(radek).join("")||'<tr><td colspan="6" class="mut">Nic k zobrazení.</td></tr>'}
  function nacti(){$("vyMsg").textContent="Načítám…";
    fetch(API+"?a=vyroba_seznam",{credentials:"same-origin"}).then(function(r){return r.json()}).then(function(d){
      if(!d.ok){$("vyMsg").textContent=d.error||"Chyba";return}$("vyMsg").textContent="";data=d;kresli()}).catch(function(){$("vyMsg").textContent="Server nedostupný."})}
  document.querySelector('.tabs [data-t="tVY"]').addEventListener("click",nacti);
  $("vyObnov").addEventListener("click",nacti);$("vyJenBez").addEventListener("change",kresli);
  $("vyList").addEventListener("click",function(e){var b=e.target.closest("[data-vya]");if(!b)return;var tr=b.closest("[data-id]"),id=tr.dataset.id;b.disabled=true;
    var p=b.dataset.vya==="zrusit"?post("k_vyrobe_zrusit",{id:id}):post("k_vyrobe",{id:id,host:tr.querySelector("[data-vyh]").value});
    p.then(function(d){d.ok?nacti():($("vyMsg").textContent=d.error||"Chyba",b.disabled=false)}).catch(function(){$("vyMsg").textContent="Server nedostupný.";b.disabled=false})});
  if(document.querySelector('.tabs [data-t="tVY"]').classList.contains("on"))nacti();
})();
</script><script>
/* 2.81 Vysílání teď: stav tří kanálů (api/vysilani.php?a=prehled, pravidla v lib/zdravi.php) */
(function () {
  var $ = function (i) { return document.getElementById(i); }, API = "../api/", SLOVO = { ok: "V pořádku", pozor: "Pozor", chyba: "Nefunguje", vypnuto: "Vypnuto" }, bezi = false;
  function get(u, o) { return fetch(API + u, Object.assign({ credentials: "same-origin", cache: "no-store" }, o || {})).then(function (r) { return r.json(); }); }
  function el(t, c, x) { var e = document.createElement(t); if (c) e.className = c; if (x) e.textContent = x; return e; }
  function kresli(d) {
    var K = d.kanaly, sp = K.filter(function (k) { return k.stav === "chyba" || k.stav === "vypnuto"; }), po = K.filter(function (k) { return k.stav === "pozor"; }), nz = function (L) { return L.map(function (k) { return k.nazev; }).join(", "); };
    $("ttV").textContent = sp.length ? "Potřebuje zásah: " + nz(sp) : po.length ? "Vysílá se, zkontrolujte: " + nz(po) : "Všechno běží v pořádku";
    $("ttC").textContent = "Ověřeno v " + new Date(d.now * 1000).toLocaleTimeString("cs-CZ", { hour: "numeric", minute: "2-digit", timeZone: "Europe/Prague" }) + ". Dnes přibylo zpráv: " + d.dnes + ".";
    $("ttSch").textContent = d.ceka ? "Ke schválení za 2 dny: " + d.ceka : "Nic nečeká na schválení"; $("ttSch").disabled = !d.ceka; var box = $("ttK"); box.textContent = "";
    K.forEach(function (k) { var r = el("div", "ttr"), s = el("div"), a = el("a", "ot", "Otevřít kanál"); s.append(el("h3", "", k.nazev), el("p", "", k.veta), el("p", "c", k.cas)); a.href = ".." + k.adresa; a.target = "_blank"; a.rel = "noopener"; r.append(el("div", "tts " + k.stav, SLOVO[k.stav]), s, a); box.append(r); });
  }
  function chyba(t) { $("ttV").textContent = "Stav se nepodařilo zjistit"; $("ttC").textContent = t; $("ttK").textContent = ""; }
  function nacti() { return get("vysilani.php?a=prehled").then(function (d) { d.ok ? kresli(d) : chyba(d.error || ""); return d; }).catch(function () { chyba("Server neodpovídá. Zkontrolujte připojení k internetu."); }); }
  /* otevření záložky obnoví i výstrahy; server je načítá až po odpovědi, proto druhé čtení */
  function start() { nacti(); get("fronta.php").catch(function () {}).then(function () { setTimeout(nacti, 9000); }); }
  $("ttRun").onclick = function () {
    if (bezi) return; bezi = true; var b = this, t0 = Date.now(), t = setInterval(function () { b.textContent = "Načítám… " + Math.round((Date.now() - t0) / 1000) + " s"; }, 1000); b.disabled = true; b.textContent = "Načítám…"; $("ttM").textContent = "Může to trvat až minutu.";
    get("vysilani.php?a=autopilot", { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ run: 1 }) }).then(function (d) { var l = d.ok && d.nastaveni.last; $("ttM").textContent = l ? "Hotovo. Do vysílání přibylo " + l.zverejneno + ", ke schválení " + l.ke_schvaleni + "." : d.error || "Nepodařilo se."; })
      .catch(function () { $("ttM").textContent = "Server neodpověděl včas. Zkuste to znovu za minutu."; }).then(function () { clearInterval(t); bezi = false; b.disabled = false; b.textContent = "Načíst nové zprávy"; nacti(); });
  };
  $("ttSch").onclick = function () { var b = document.querySelector('.tabs [data-t="tKS"]'); b && b.click(); };
  document.querySelector('.tabs [data-t="tT"]').addEventListener("click", nacti);
  start(); setInterval(function () { document.hidden || !$("tT").classList.contains("on") || nacti(); }, 60000);
})();
</script><script>
/* 2.83 Ke schválení: jedna zpráva na obrazovku (api/vysilani.php?a=ke_schvaleni, pravidla v lib/schvaleni.php) */
(function () {
  var $ = function (i) { return document.getElementById(i); }, URL_ = "../api/vysilani.php?a=ke_schvaleni", D = null, slovo = "", pracuje = false, tab = document.querySelector('.tabs [data-t="tKS"]');
  function el(t, x) { var e = document.createElement(t); e.textContent = x; return e; }
  function cz(n, a, b, c) { return n + " " + (n === 1 ? a : n > 1 && n < 5 ? b : c); }
  function vyber() { return slovo ? D.zpravy.filter(function (z) { return z.why.indexOf(slovo) >= 0; }) : D.zpravy; }
  function bez(t) { return Array.from(t.toLowerCase(), function (c) { return c.length > 1 ? c : c.normalize("NFD")[0]; }).join(""); }   /* bez háčků a čárek, stejná délka */
  /* pravidla hledají začátky slov („zemř“); člověku ukážeme celé slovo ze zprávy */
  function cela(z) { var t = z.title + " " + (z.text || z.puvodni), o = [];
    z.why.forEach(function (w) { var i = bez(t).indexOf(bez(w)), a = i, b = i + w.length, s = w; if (i >= 0) { while (a > 0 && /\p{L}/u.test(t[a - 1])) a--; while (b < t.length && /\p{L}/u.test(t[b])) b++; s = t.slice(a, b); } o.indexOf(s) < 0 && o.push(s); }); return o.join(", "); }
  function pred(ts) { var m = Math.max(1, Math.round((Date.now() / 1e3 - ts) / 60)); return m < 60 ? "před " + m + " min" : m < 1440 ? "před " + Math.round(m / 60) + " h" : m < 2160 ? "včera" : "před " + Math.round(m / 1440) + " dny"; }
  function kresli(fokus) {
    if (slovo && !vyber().length) slovo = "";
    var L = vyber(), z = L[0]; $("ksPocet").textContent = D.zpravy.length || "";
    $("ksC").textContent = !z ? "Hotovo. Nic nečeká na schválení." : (slovo ? "Jen zprávy se slovem „" + slovo + "“: " : "Čeká ") + cz(L.length, "zpráva", "zprávy", "zpráv") + (slovo ? "" : ", nejdůležitější první");
    $("ksZ").hidden = !z; $("ksA").disabled = $("ksN").disabled = pracuje;
    if (z) {
      $("ksT").textContent = z.title; $("ksX").textContent = z.text || "Ve vysílání zazní jen tento titulek."; $("ksP").hidden = !z.puvodni; $("ksP").open = false; $("ksP").lastElementChild.textContent = z.puvodni;
      var d = $("ksD"), src = el("dd", z.src + " "); d.textContent = ""; if (z.url) { var a = el("a", "Otevřít článek"); a.href = z.url; a.target = "_blank"; a.rel = "noopener noreferrer"; src.append(a); }
      d.append(el("dt", "Zadržují ji slova"), el("dd", cela(z)), el("dt", "Důležitost"), el("dd", z.proc), el("dt", "Vyšla"), el("dd", pred(z.vyd)), el("dt", "Zdroj"), src);
      fokus && $("ksT").focus({ preventScroll: true });
    }
    var b = $("ksB"); b.hidden = !D.zpet; b.disabled = pracuje; if (D.zpet) b.textContent = "Vrátit: " + (D.zpet.ok ? "schváleno" : "odmítnuto") + " „" + (D.zpet.title.length > 50 ? D.zpet.title.slice(0, 48).trim() + "…" : D.zpet.title) + "“";
    var P = {}; D.zpravy.forEach(function (x) { x.why.forEach(function (w) { P[w] = (P[w] || 0) + 1; }); });
    var S = Object.keys(P).sort(function (x, y) { return P[y] - P[x]; }).slice(0, 14), box = $("ksS"); box.textContent = ""; $("ksW").hidden = !S.length; if (slovo && S.indexOf(slovo) < 0) S.push(slovo);
    S.forEach(function (w) { var c = el("button", w + "… " + P[w]); c.setAttribute("aria-pressed", w === slovo ? "true" : "false"); c.onclick = function () { slovo = slovo === w ? "" : w; kresli(true); $("ksC").scrollIntoView({ block: "center" }); }; box.append(c); });
    $("ksO").hidden = !D.stare; $("ksOt").textContent = "Čeká ještě " + cz(D.stare, "zpráva starší", "zprávy starší", "zpráv starších") + " než 2 dny. Do zpráv už nepatří a po 7 dnech zmizí samy."; $("ksOb").textContent = "Vyřadit starší (" + D.stare + ")"; $("ksOb").disabled = pracuje;
  }
  function posli(telo, hotovo) {
    if (pracuje) return; pracuje = true; D && kresli();
    fetch(URL_, telo ? { method: "POST", credentials: "same-origin", cache: "no-store", headers: { "Content-Type": "application/json" }, body: JSON.stringify(telo) } : { credentials: "same-origin", cache: "no-store" }).then(function (r) { return r.json(); }).then(function (d) {
      pracuje = false; if (!d.ok) throw Error(d.error || "Nepodařilo se."); D = d; if (telo && telo.zpet) slovo = ""; $("ksM").textContent = d.zprava || hotovo || "";
      if (d.vraceno) { var i = D.zpravy.findIndex(function (z) { return z.id === d.vraceno; }); i > 0 && D.zpravy.unshift(D.zpravy.splice(i, 1)[0]); }
      kresli(!!telo);
    }).catch(function (e) { pracuje = false; $("ksM").textContent = e instanceof SyntaxError || e instanceof TypeError ? "Server neodpověděl. Zkuste to znovu, rozhodnutí se možná neuložilo." : e.message; D ? kresli() : ($("ksC").textContent = "Zprávy se nepodařilo načíst."); });
  }
  function rozhodni(ok) { var z = D && vyber()[0]; z && posli({ id: z.id, ok: ok }, ok ? "Schváleno, zpráva jde do vysílání." : "Odmítnuto, zpráva se nebude vysílat."); }
  $("ksA").onclick = function () { rozhodni(true); }; $("ksN").onclick = function () { rozhodni(false); };
  $("ksB").onclick = function () { posli({ zpet: true }, "Vráceno, rozhodněte znovu."); };
  $("ksOb").onclick = function () { confirm("Vyřadit všechny zprávy starší než 2 dny (" + D.stare + ")?\n\nTohle nejde vrátit.") && posli({ vyradit_stare: true }, "Starší zprávy jsou vyřazené."); };
  tab.addEventListener("click", function () { posli(null); }); posli(null);
})();
</script><script src="../assets/pas.js?v=0"></script><script>
/* 2.92 Řízení vysílání (api/rizeni.php): mimořádné hlášení, žlutá lišta a tabulka ukazatelů */
(function () {
  var $ = function (i) { return document.getElementById(i); }, D = null, Z = [], tok = "", pracuje = false, SK = { sur: "Suroviny a paliva", men: "Měny", cr: "Česko v číslech" };
  function el(t, x, c) { var e = document.createElement(t); x && (e.textContent = x); c && (e.className = c); return e; }
  function tl(t, popis, f) { var b = el("button", t); b.type = "button"; popis && (b.title = popis, b.setAttribute("aria-label", popis)); b.disabled = pracuje; b.onclick = f; return b; }
  function get(u) { return fetch("../api/" + u, { credentials: "same-origin", cache: "no-store" }).then(function (r) { return r.json(); }); }
  function hod(ts) { return new Date(ts * 1e3).toLocaleString("cs-CZ", { day: "numeric", month: "numeric", hour: "numeric", minute: "2-digit" }); }
  function rekni(t, zle) { $("rzM").textContent = t; $("rzM").style.color = zle ? "#c62839" : "#18794a"; }
  function zmen(z, hotovo) {
    if (pracuje) return; pracuje = true; kresli();
    (tok ? Promise.resolve() : get("ilustrace.php?a=token").then(function (j) { tok = j.token || ""; })).then(function () {
      return fetch("../api/rizeni.php?a=zmena", { method: "POST", credentials: "same-origin", headers: { "Content-Type": "application/json", "X-NTV-Token": tok }, body: JSON.stringify(z) });
    }).then(function (r) { return r.json(); }).then(function (d) { pracuje = false; if (!d.ok) throw Error(d.error); D = d; if (z.co === "mim") $("rzMt").value = ""; if (z.co === "veta") $("rzVt").value = ""; kresli(); rekni(hotovo); })
      .catch(function (e) { pracuje = false; if (z.co === "lista") D.lista = !z.on; kresli(); rekni(e instanceof SyntaxError || e instanceof TypeError ? "Server neodpověděl. Zkuste to znovu, změna se možná neuložila." : e.message, 1); });
  }
  function kresli() {
    if (!D) return;
    $("rzMs").textContent = D.mim ? "Běží do " + hod(D.mim.do) + ": „" + D.mim.t + "“" : "Žádné hlášení neběží."; $("rzMx").hidden = !D.mim; $("rzMg").textContent = D.mim ? "Nahradit hlášení" : "Spustit hlášení";
    $("rzVs").textContent = D.veta ? "V liště do " + hod(D.veta.do) + ": „" + D.veta.t + "“" : ""; $("rzVx").hidden = !D.veta; $("rzL").checked = D.lista;
    ["rzMg", "rzMx", "rzVg", "rzVx", "rzL"].forEach(function (i) { $(i).disabled = pracuje; });
    var P = window.NTV_PAS, ted = Date.now(), vid = Z.filter(function (t) { return D.skryt.indexOf(t.uid) < 0; }), H = P.vyber(vid, ted), T = P.technika(vid, ted, H), u = $("rzZ"); u.textContent = "";
    H.concat(T || []).forEach(function (x) { var l = el("li"); l.append(el("span", x.v + " (" + x.z + ")"), tl("Stáhnout z lišty", "", function () { zmen({ co: "skryt", uid: x.uid }, "Zpráva je stažená z lišty, nahradí ji další."); })); u.append(l); });
    Z.filter(function (t) { return D.skryt.indexOf(t.uid) >= 0; }).forEach(function (t) { var l = el("li"); l.append(el("span", t.title, "s"), tl("Vrátit", "", function () { zmen({ co: "vratit", uid: t.uid }, "Zpráva se do lišty může vrátit."); })); u.append(l); });
    if (!u.children.length) u.append(el("li", "Teď tu žádná vhodná zpráva není."));
    var b = document.querySelector("#rzT tbody"), sk = ""; b.textContent = "";
    ["sur", "men", "cr"].forEach(function (g) { var L = D.tabulka.filter(function (x) { return x.sk === g; }), h = el("tr", "", "sk"), hd = el("td", SK[g]); hd.colSpan = 5; h.append(hd); b.append(h);
      L.forEach(function (x, i) {
        var r = el("tr", "", x.on ? "" : "vyp"), c = el("input"), a = el("td"), o = {}, C, s = "", ov = el("td", "", "ov"); c.type = "checkbox"; c.checked = x.on; c.disabled = pracuje; c.setAttribute("aria-label", x.n + " v liště"); a.append(c);
        c.onchange = function () { zmen({ co: "ukazatel", k: x.k, on: c.checked }, x.n + (c.checked ? " půjde do lišty." : " v liště nebude.")); };
        if (x.p) { o[x.k] = x.p; C = P.ceny(o)[g][0]; s = [C.t, C.d, x.rucne && x.p.rucne ? "zadáno ručně" : C.z].filter(Boolean).join(" · "); }
        var st = el("td", s || (x.jen_rucne ? "Jen ručně, hodnota platí 1 den" : "Údaj zatím není"), "st"); if (x.chyba) st.append(el("div", "Zdroj neodpověděl (" + x.chyba + ")" + (x.p ? ", platí poslední hodnota" : ""), "ch"));
        ov.append(tl("↑", x.n + ": výš", function () { zmen({ co: "posun", k: x.k, o: -1 }, "Pořadí změněno."); }), " ", tl("↓", x.n + ": níž", function () { zmen({ co: "posun", k: x.k, o: 1 }, "Pořadí změněno."); }), " ",
          tl("Zadat ručně", "", function () { var v = prompt(x.n + " – nová hodnota (jen číslo):", x.p ? String(x.p.h).replace(".", ",") : ""); v && zmen({ co: "rucne", k: x.k, h: v }, x.n + ": ruční hodnota uložena."); }));
        if (x.rucne) ov.append(" ", tl(x.jen_rucne ? "Smazat hodnotu" : "Vrátit automatickou", "", function () { zmen({ co: "auto", k: x.k }, x.n + ": ruční hodnota zrušena."); }));
        ov.children[0].disabled = pracuje || !i; ov.children[1].disabled = pracuje || i === L.length - 1;
        r.append(a, el("td", x.n), el("td", C ? C.h : "–", "h"), st, ov); b.append(r);
      }); });
  }
  function nacti() {
    get("trhy.php").catch(function () {}).then(function () { return Promise.all([get("rizeni.php?a=stav"), get("vysilani.php?a=seznam")]); }).then(function (v) {
      if (!v[0].ok) throw Error(v[0].error); D = v[0];
      Z = (v[1].items || []).map(function (n) { return { uid: n.id, title: n.title, text: n.text, c: n.c, p: n.p, brk: n.brk, druh: n.druh, url: n.url, src: n.src + (n.ai ? " · text přepsala AI podle zdroje" : ""), vyd: new Date(Date.now() - 1e3 * (v[1].now - n.vyd)) }; }); kresli();
    }).catch(function (e) { rekni(e instanceof SyntaxError || e instanceof TypeError ? "Server neodpověděl. Zkuste záložku otevřít znovu." : e.message, 1); });
  }
  $("rzMg").onclick = function () { var t = $("rzMt").value.trim(); if (!t) { rekni("Napište text hlášení.", 1); $("rzMt").focus(); return; } confirm("Spustit všem divákům toto hlášení?\n\n" + t) && zmen({ co: "mim", t: t, min: +$("rzMd").value }, "Hlášení běží."); };
  $("rzMx").onclick = function () { zmen({ co: "mim", t: "" }, "Hlášení je stažené."); };
  $("rzVg").onclick = function () { var t = $("rzVt").value.trim(); t ? zmen({ co: "veta", t: t, min: +$("rzVd").value }, "Věta je zařazená do lišty.") : (rekni("Napište větu.", 1), $("rzVt").focus()); };
  $("rzVx").onclick = function () { zmen({ co: "veta", t: "" }, "Věta je odebraná."); };
  $("rzL").onchange = function () { D && (D.lista = this.checked); zmen({ co: "lista", on: this.checked }, this.checked ? "Lišta běží." : "Lišta je vypnutá."); };
  document.querySelector('.tabs [data-t="tRZ"]').addEventListener("click", nacti);
})();
</script></body></html>

/* Naše TV 2.91 – žlutá lišta. Samostatný prvek nad obrazem: nezná pořady, neresetuje se při jejich střídání a sama si bere data.
   Koluje v blocích: hlavní zprávy (nejvýš 5 celých vět) → suroviny a paliva → euro a dolar → jedna zpráva z technologií. */
(function (w) {
  "use strict";
  var RYCHLOST = 6.4, MEZERA = 5;   /* cqw za sekundu, cqw mezi bloky */

  /* ---------- výběr zpráv ---------- */
  var VAHA = { domaci: 3, zahranici: 3, ekonomika: 3, bezpecnost: 2, politika: 3, zdravi: 2, veda: 1, region: 0, pocasi: 1 };
  var SPORT = /\/sport|sport\.|hokej|fotbal|tenis|extralig|\blig[auy]\b|(^|[^\p{L}])(gól|trenér|brankář|obránce |nájezd|zápas|výhr|vyhrál|prohrál|přetlačil|chytal|hostova|na led[, ]|tabulk|mistrovství|turnaj|sezon[uy]|olympi|lezec|lyžař|basketbal|biatlon)/iu;
  var TECH = /(^|[^\p{L}])(uměl[áéou]+ inteligenc|AI(?![\p{L}])|robot|čip[ůy]?(?![\p{L}])|Nvidi|Apple|Microsoft|Google|OpenAI|Anthropic|SpaceX|Starlink|Tesl[ay](?![\p{L}])|Samsung|Intel(?![\p{L}])|družic|satelit|raket[aouy]|kyber|hacker|softwar|aplikac|smartphon|chytr[éýá] telefon|internetov|datov[áéý]|kvantov|počítač|technologi|dron)/iu;
  /* výrok, otázka, rozcestník nebo návnada nejsou zpráva */
  var NE = /[?!„“"…]|\.\.\.|^(jak|proč|kde|kdy|kam|co|kdo|kolik|které?|který|tipy|mapa|přehled|program|milníky|obrazem|video|foto|glosa|komentář|rozhovor|recenze|anketa|kvíz|test|online|živě|sledujte|podívejte|psycholo)(?![\p{L}])|(^|[^\p{L}])(říká|řekla?|říkají|tvrdí|míní|přiznala?|vzpomíná|kvíz|horoskop|soutěž|jsem|jste|jsme|mě|můj|naše|váš)(?![\p{L}])|\d{4}:|živá hudba|, (co|proč|jak|kdo|kde|kdy|kolik) |blázn|kráv[ya]|trenek|kuriózn|šokuj|neuvěřiteln|tohle|děckař/iu;
  var NESLOVESA = /^(hotel|kostel|cíl|cíle|díl|díly|podíl|podíly|škola|školy|skála|síla|síly|úkol|stůl|materiál|festival|areál|signál|kapitál|původní|lidé|dne|není|ceny|zóny|jednotlivé|celé|město|místo|dílo|číslo|hlava|auta|mimo|nemocnice|ulice|pondělí|sněhu|dál|plné|silné|bíle|metropole|tabule|kanál|speciál|portál|okolí|úřadu)$/iu;
  var JISTA = /^(je|jsou|byl[aoiy]?|bude|budou|má|mají|měl[aoiy]?|může|mohou|musí|chce|chtějí|smí|jde|jdou|platí|hrozí|začne|začnou|skončí|čeká|čekají|roste|rostou|klesá|klesl[aoiy]?|stojí|zasype|dostane|dostanou|přivítají?|vyrazí|letí|vystoupí|láká|ukázal[aoiy]?|ví|neví|vznikne|vzniknou|zdraží|zlevní|přijde|získá|otevře|zavře|podpoří|spojí|promění|přinese|nabídne|potvrdil[aoiy]?|zůstane|končí|chystá|chystají|eskaluje|zemřel[aoiy]?|apelují|vydá|zruší|změní|táhnou|udělí|odmítá|odmítl[aoiy]?)$/iu;
  function sloveso(v) {
    return v.split(/[^\p{L}]+/u).some(function (s, i) {
      if (s.length < 2 || NESLOVESA.test(s) || (i > 0 && /^\p{Lu}/u.test(s))) return false;
      return JISTA.test(s) || /\p{L}{2}(al|el|il|yl|ul|nul|edl|esl|ekl|ohl|adl|stl)[aoiy]?$/iu.test(s) || /\p{L}{2}(uje|ují|ají|ejí|ějí)$/iu.test(s);
    });
  }
  function prvniVeta(t) {
    var m = String(t || "").replace(/\s+/g, " ").trim().match(/^.{25,}?[.!?](?=\s+[\p{Lu}„"]|$)(?<!(?:\d|(?:^|\s)\p{L}{1,3}|např|resp|tzv)\.)/u);
    return m ? m[0] : "";
  }
  /* zpráva → jedna celá věta; přepsaný text má přednost před titulkem zdroje */
  function veta(t) {
    var v = prvniVeta(t.text), n = String(t.title || "").replace(/\s+/g, " ").trim();
    if (v && v.length <= 170 && !/[?!]$/.test(v) && !NE.test(v)) return v;
    if (n.length > 170 || NE.test(n)) return "";
    /* dvojitý titulek: krátké zvolání („Obdivuhodné.“) vypadne, delší část bez slovesa vyřadí celý titulek, aby zbytek nezůstal bez souvislosti */
    var c = n.split(/(?<=\p{L}{3}\.)\s+(?=\p{Lu})/u).filter(function (x) { return sloveso(x) || x.split(" ").length > 2; });
    n = c.join(" ");
    if (!c.length || !c.every(sloveso) || n.length < 28 || n.length > 150) return "";
    return /\.$/.test(n) ? n : n + ".";
  }
  function zdroj(t) { return String(t.src || "").split(/,| · /)[0].split(" – ")[0].trim(); }
  function zdroju(t) { return Math.min(5, String(t.src || "").split(" · ")[0].split(", ").length); }
  function kmeny(s) { return s.toLowerCase().split(/[^\p{L}\p{N}]+/u).filter(function (x) { return x.length > 4; }).map(function (x) { return x.slice(0, 5); }); }
  function podobne(a, b) { var B = kmeny(b); return kmeny(a).filter(function (x) { return B.indexOf(x) >= 0; }).length >= 3; }
  function stari(t, ted) { return (ted - +(t.vyd || t.date || ted)) / 36e5; }
  function kandidati(Z, ted, max) {
    return (Z || []).filter(function (t) { return t && t.uid && ("media" === (t.druh || "media") || "redakce" === t.druh) && !SPORT.test(t.title + " " + (t.url || "")) && stari(t, ted) <= max; });
  }
  function vyber(Z, ted) {
    var o = [];
    /* Zprávy dne: vydané dnes nebo včera */
    var p = new Date(ted); p.setHours(0, 0, 0, 0); p.setDate(p.getDate() - 1);
    kandidati(Z, ted, 48).filter(function (t) { return +(t.vyd || t.date) >= +p && VAHA[t.c] !== undefined; })
      .map(function (t) { return { t: t, v: veta(t), b: VAHA[t.c] + 2 * zdroju(t) + ("varovani" === t.p ? 3 : 0) + (t.brk ? 8 : 0) + (/přepsala AI/.test(t.src) ? 2 : 0) - stari(t, ted) / 5 }; })
      .filter(function (x) { return x.v; }).sort(function (a, b) { return b.b - a.b; })
      .forEach(function (x) { if (o.length < 5 && !o.some(function (y) { return podobne(x.v, y.v); })) o.push({ v: x.v, z: zdroj(x.t), uid: x.t.uid }); });
    return o;
  }
  function technika(Z, ted, krome) {
    var n = kandidati(Z, ted, 48).filter(function (t) { return TECH.test(t.title) && !(krome || []).some(function (k) { return k.uid === t.uid; }); })
      .map(function (t) { return { v: veta(t), z: zdroj(t), uid: t.uid, b: 2 * zdroju(t) - stari(t, ted) / 8 }; }).filter(function (x) { return x.v; }).sort(function (a, b) { return b.b - a.b; });
    return n[0] || null;
  }

  /* ---------- ceny ---------- */
  function cislo(n, m) { return Number(n).toLocaleString("cs-CZ", { minimumFractionDigits: m, maximumFractionDigits: m }); }
  function den(d) { var p = d.split("-"); return +p[2] + ". " + +p[1] + "."; }
  function trend(c, vKc) {
    if (c.proc === undefined) return { t: "", s: 0 };
    var s = vKc ? Math.round(c.rozdil * 100) : Math.round(c.proc * 10), k = s > 0 ? "▲ +" : s < 0 ? "▼ −" : "► ";
    return { t: (s ? k + (vKc ? cislo(Math.abs(c.rozdil), 2) + " Kč" : cislo(Math.abs(c.proc), 1) + " %") : "► beze změny") + " za týden", s: s > 0 ? 1 : s < 0 ? -1 : 0 };
  }
  function ceny(C) {
    var S = [], K = [];
    function p(kam, k, n, h, vKc) { var c = C && C[k]; if (c) { var t = trend(c, vKc); kam.push({ n: n, h: h(c), t: t.t, s: t.s, d: den(c.d) }); } }
    p(S, "ropa", "Ropa Brent", function (c) { return cislo(c.h, 2) + " USD za barel"; });
    p(S, "plyn", "Zemní plyn (USA)", function (c) { return cislo(c.h, 2) + " USD za MMBtu"; });
    p(S, "benzin", "Benzin Natural 95", function (c) { return cislo(c.h, 2) + " Kč/l"; }, 1);
    p(S, "nafta", "Nafta", function (c) { return cislo(c.h, 2) + " Kč/l"; }, 1);
    p(K, "eurusd", "1 euro", function (c) { return cislo(c.h, 4) + " USD"; });
    return { suroviny: S, kurz: K };
  }
  /* celé kolo: seznam bloků; prázdný blok se vynechá */
  function bloky(Z, C, ted) {
    var B = [], H = vyber(Z, ted), T = technika(Z, ted, H), c = ceny(C);
    H.length && B.push({ n: "HLAVNÍ ZPRÁVY", zpravy: H });
    c.suroviny.length && B.push({ n: "SUROVINY A PALIVA", ceny: c.suroviny, z: "EIA, ČSÚ" });
    c.kurz.length && B.push({ n: "EURO A DOLAR", ceny: c.kurz, z: "ECB" });
    T && B.push({ n: "TECHNOLOGIE", zpravy: [T] });
    return B;
  }

  /* ---------- pás ---------- */
  /* .99: plně neprůhledný pás přes WebGL plátno vyřízne v Chromu stejně vysoký kus plátna nahoře */
  var CSS = "#pas{position:absolute;z-index:6;overflow:hidden;container-type:inline-size;pointer-events:none;font-family:system-ui,-apple-system,'Segoe UI',Roboto,sans-serif}#pas[hidden]{display:none}#pas .pr{position:absolute;left:0;right:0;bottom:3.4cqw;height:3.4cqw;background:rgba(255,210,31,.99);color:#111;overflow:hidden;box-shadow:0 -.15cqw .5cqw rgba(0,0,0,.25)}" +
    "#pas .pn{position:absolute;left:0;top:0;bottom:0;z-index:2;display:flex;align-items:center;padding:0 1.3cqw;background:#2457b8;color:#fff;font-weight:800;font-size:1.65cqw;letter-spacing:.12cqw}#pas .bl{position:absolute;left:0;top:0;height:100%;display:flex;align-items:center;white-space:nowrap;font-weight:700;font-size:1.7cqw;will-change:transform}" +
    "#pas .bl>b{background:#12305c;color:#fff;border-radius:.4cqw;padding:.35cqw .9cqw;font-size:1.35cqw;letter-spacing:.08cqw;margin-right:1.4cqw}#pas .bl small{font-size:1.25cqw;font-weight:600;color:#4a3d00;margin-left:.7cqw}#pas .bl i{font-style:normal;margin:0 1.5cqw;color:#2457b8}#pas .up{color:#0b5d2a}#pas .dn{color:#a3121f}#pas .bl em{font-style:normal;margin-left:.7cqw}" +
    "#pas .zk{position:absolute;left:0;right:0;bottom:0;height:3.4cqw;background:rgba(13,95,196,.99);color:#fff;display:flex;align-items:center;padding:0 3cqw;font-weight:700;font-size:1.4cqw}#pas .zk[hidden]{display:none}" +
    "@container (max-width:560px){#pas .pr{height:5cqw;bottom:2.4cqw}#pas .bl{font-size:2.9cqw}#pas .bl>b{font-size:2.2cqw}#pas .bl small{font-size:2cqw}#pas .pn{font-size:2.3cqw}}" +
    "#stage .svc .tk>*{visibility:hidden}#stage .svc .bmp-tick{visibility:hidden}";
  var el, pr, zk, scena, data = {}, C = null, fronta = [], jede = [], stoji = false, klid = w.matchMedia && matchMedia("(prefers-reduced-motion: reduce)"), cas = 0, posl = null;
  function e(z, t, c) { var x = document.createElement(z); t && (x.textContent = t); c && (x.className = c); return x; }
  function uzel(b) {
    var u = e("div", "", "bl"); u.appendChild(e("b", b.n));
    (b.zpravy || []).forEach(function (x, i) { i && u.appendChild(e("i", "●")); u.appendChild(e("span", x.v)); x.z && u.appendChild(e("small", x.z)); });
    (b.ceny || []).forEach(function (x, i) { i && u.appendChild(e("i", "●")); u.appendChild(e("span", x.n + " " + x.h)); x.t && u.appendChild(e("em", x.t, x.s > 0 ? "up" : x.s < 0 ? "dn" : "")); u.appendChild(e("small", x.d)); });
    b.ceny && b.z && u.appendChild(e("small", "Zdroj: " + b.z));
    return u;
  }
  function dalsi() {
    if (!fronta.length) fronta = bloky(data.zpravy ? data.zpravy() : [], C, Date.now());
    return fronta.shift();
  }
  /* každý blok jede sám stálou rychlostí; další navazuje přesně na konec předchozího, takže výměna dat není vidět */
  function vypust() {
    var W = el.clientWidth; if (!W) return;
    var p = jede[jede.length - 1], zbyva = p ? p.konec - (p.a.currentTime || 0) : 0;
    if (p && (zbyva > 1500 || p.a.startTime === null)) return;
    var b = dalsi(); if (!b) return;
    var u = uzel(b); pr.appendChild(u);
    var s = u.scrollWidth / W * 100, T = (100 + s) / RYCHLOST * 1e3;
    var a = u.animate([{ transform: "translateX(100cqw)" }, { transform: "translateX(" + -s + "cqw)" }], { duration: T, fill: "both", easing: "linear" });
    var N = document.timeline.currentTime || 0; a.startTime = p ? Math.max(N, p.a.startTime + p.konec) : N;   /* pevný čas startu: mezera je stejná i na pomalém zařízení */
    var z = { u: u, a: a, konec: (s + MEZERA) / RYCHLOST * 1e3 }; jede.push(z);
    a.onfinish = function () { u.remove(); jede.splice(jede.indexOf(z), 1); };
    stoji && a.pause();
  }
  /* omezený pohyb: položky se jen vymění, neposouvají se */
  function klidne() {
    if (Date.now() - cas < 9e3) return; cas = Date.now();
    if (!klidne.f || !klidne.f.length) { var b = dalsi(); if (!b) return; klidne.f = (b.zpravy ? b.zpravy.map(function (x) { return { n: b.n, zpravy: [x] }; }) : b.ceny.map(function (x) { return { n: b.n, ceny: [x], z: b.z }; })); }
    pr.querySelectorAll(".bl").forEach(function (x) { x.remove(); });
    var u = uzel(klidne.f.shift()); u.style.left = pr.querySelector(".pn").offsetWidth + 10 + "px"; pr.appendChild(u);
  }
  function mira() {
    if (el.previousSibling !== scena) scena.parentNode.insertBefore(el, scena.nextSibling);   /* režim čtyř oken scénu přesouvá */
    var S = scena.clientWidth, H = scena.clientHeight, s = Math.min(S, H * 16 / 9);
    if (!s) return;
    el.style.width = s + "px"; el.style.height = s * 0.095 + "px"; el.style.left = scena.offsetLeft + (S - s) / 2 + "px"; el.style.top = scena.offsetTop + (H + s * 0.5625) / 2 - s * 0.095 + "px";
  }
  function tik() {
    var k = scena.querySelector(".svc"), ma = !!k && data.bezi();
    if (ma && !vypust.mame) { if (!fronta.length) fronta = bloky(data.zpravy(), C, Date.now()); vypust.mame = !!fronta.length; }
    el.hidden = !(ma && vypust.mame);
    if (el.hidden) return;
    /* pod lištou bývá řádek se zdrojem; kde ho obraz nemá, doplní se – u reklamy s jejím označením */
    if (el.previousSibling !== scena) mira();
    if (k !== posl) { posl = k; mira(); var r = k.querySelector(".bmp-tick span"), t = r ? r.textContent.split("   •   ")[0] : ""; zk.hidden = !!k.querySelector(".foot"); zk.textContent = /^REKLAMA/.test(t) ? t : "Naše TV · freecztv.online"; }
    var st = !!data.stoji(); if (st !== stoji) { stoji = st; jede.forEach(function (x) { var c = x.a.currentTime; st ? x.a.pause() : (x.a.startTime = (document.timeline.currentTime || 0) - c); }); }
    if (!stoji) klid && klid.matches ? klidne() : vypust();
  }
  function trhy() { fetch("api/trhy.php").then(function (r) { return r.json(); }).then(function (j) { if (j && j.ok) C = j.ceny; }).catch(function () {}); }
  /* d = { zpravy(), bezi(), stoji() } */
  function start(s, d) {
    if (el || !s.animate) return;
    scena = s; data = d;
    var y = e("style"); y.textContent = CSS; document.head.appendChild(y);
    el = e("div"); el.id = "pas"; el.hidden = true; el.setAttribute("aria-hidden", "true");
    pr = e("div", "", "pr"); pr.appendChild(e("div", "PŘEHLED", "pn")); zk = e("div", "", "zk"); el.append(pr, zk); s.parentNode.insertBefore(el, s.nextSibling);
    w.ResizeObserver && new ResizeObserver(mira).observe(s); w.addEventListener("resize", mira);
    trhy(); setInterval(trhy, 18e5); setInterval(tik, 250);
  }
  w.NTV_PAS = { start: start, vyber: vyber, technika: technika, veta: veta, ceny: ceny, bloky: bloky, stav: function () { return { jede: jede.length, blok: jede.map(function (x) { return [x.u.textContent.slice(0, 40), Math.round(x.a.currentTime)]; }) }; } };
})("undefined" !== typeof window ? window : globalThis);

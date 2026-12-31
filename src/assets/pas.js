/* Naše TV 2.91 – žlutá lišta. Samostatný prvek nad obrazem: nezná pořady, neresetuje se při jejich střídání a sama si bere data.
   Koluje v blocích: hlavní zprávy (nejvýš 5 celých vět) → suroviny a paliva → euro a dolar → jedna zpráva z technologií. Co v ní je, řídí Studio → Řízení vysílání (api/rizeni.php). */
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
  var MES = ["leden", "únor", "březen", "duben", "květen", "červen", "červenec", "srpen", "září", "říjen", "listopad", "prosinec"];
  function den(d, per) { var p = d.split("-"); return "m" === per ? MES[p[1] - 1] + " " + p[0] : "q" === per ? Math.ceil(p[1] / 3) + ". čtvrtletí " + p[0] : +p[2] + ". " + +p[1] + "."; }
  /* název v liště, zápis hodnoty, jednotka změny: % relativně, Kč nebo procentní body; b = barva šipky má smysl jen u cen */
  var UK = {
    ropa: ["sur", "Ropa Brent", function (h) { return cislo(h, 2) + " USD za barel"; }, "%", 1],
    plyn: ["sur", "Zemní plyn (USA)", function (h) { return cislo(h, 2) + " USD za MMBtu"; }, "%", 1],
    benzin: ["sur", "Benzin Natural 95", function (h) { return cislo(h, 2) + " Kč/l"; }, "Kč", 1],
    nafta: ["sur", "Nafta", function (h) { return cislo(h, 2) + " Kč/l"; }, "Kč", 1],
    eurczk: ["men", "1 euro", function (h) { return cislo(h, 2) + " Kč"; }, "%", 1],
    usdczk: ["men", "1 dolar", function (h) { return cislo(h, 2) + " Kč"; }, "%", 1],
    eurusd: ["men", "1 euro", function (h) { return cislo(h, 4) + " USD"; }, "%", 1],
    btc: ["men", "Bitcoin", function (h) { return cislo(h, 0) + " USD"; }, "%", 1],
    inflace: ["cr", "Meziroční inflace", function (h) { return cislo(h, 1) + " %"; }, "b", 0],
    hdp: ["cr", "HDP meziročně", function (h) { return (h > 0 ? "růst " : h < 0 ? "pokles " : "") + cislo(Math.abs(h), 1) + " %"; }, "b", 0],
    dluh: ["cr", "Veřejný dluh na obyvatele", function (h) { return cislo(h, 0) + " Kč"; }, "Kč0", 0]
  }, ZA = { t: " za týden", m: " za měsíc", q: " za čtvrtletí" };
  function trend(c, j) {
    if (c.proc === undefined) return { t: "", s: 0 };
    var m = "Kč" === j ? 2 : "Kč0" === j ? 0 : 1, x = "%" === j ? c.proc : c.rozdil, s = Math.round(x * Math.pow(10, m)), a = cislo(Math.abs(x), m) + ("%" === j ? " %" : "b" === j ? " bodu" : " Kč");
    return { t: (s ? (s > 0 ? "▲ +" : "▼ −") + a : "► beze změny") + (ZA[c.per] || ZA.t), s: s > 0 ? 1 : s < 0 ? -1 : 0 };
  }
  /* pořadí určuje Studio: server posílá jen zapnuté ukazatele v jejich pořadí */
  function ceny(C) {
    var o = { sur: [], men: [], cr: [] };
    Object.keys(C || {}).forEach(function (k) { var u = UK[k], c = C[k]; if (!u || !c) return; var t = trend(c, u[3]); o[u[0]].push({ k: k, n: u[1], h: u[2](c.h), t: t.t, s: u[4] ? t.s : 0, d: den(c.d, c.per), z: c.z || "" }); });
    return o;
  }
  /* celé kolo: seznam bloků; prázdný blok se vynechá. r = nastavení ze Studia */
  function bloky(Z, C, ted, r) {
    r = r || {}; var skryt = r.skryt || []; Z = (Z || []).filter(function (t) { return skryt.indexOf(t.uid) < 0; });
    var B = [], H = vyber(Z, ted), T = technika(Z, ted, H), c = ceny(C);
    H.length && B.push({ n: "HLAVNÍ ZPRÁVY", zpravy: H });
    r.veta && r.veta.do * 1e3 > ted && B.push({ n: "NAŠE TV", zpravy: [{ v: r.veta.t, z: "" }] });
    [["sur", "SUROVINY A PALIVA"], ["men", "MĚNY"], ["cr", "ČESKO V ČÍSLECH"]].forEach(function (s) { var L = c[s[0]]; L.length && B.push({ n: s[1], ceny: L, z: L.map(function (x) { return x.z; }).filter(function (x, i, A) { return x && A.indexOf(x) === i; }).join(", ") }); });
    T && B.push({ n: "TECHNOLOGIE", zpravy: [T] });
    return B;
  }

  /* ---------- pás ---------- */
  /* při výpadku zpráv to lišta řekne sama, místo věty redakce */
  function nast() {
    if (!data.vypadek || !data.vypadek()) return R;
    return Object.assign({}, R, { veta: { t: "Dočasný výpadek obnovování zpráv, vysíláme náhradní pořady.", do: 4102444800 } });
  }
  /* .99: plně neprůhledný pás přes WebGL plátno vyřízne v Chromu stejně vysoký kus plátna nahoře */
  var CSS = "#pas{position:absolute;z-index:6;overflow:hidden;container-type:inline-size;pointer-events:none;font-family:system-ui,-apple-system,'Segoe UI',Roboto,sans-serif}#pas[hidden]{display:none}#pas .pr{position:absolute;left:0;right:0;bottom:3.4cqw;height:3.4cqw;background:rgba(255,210,31,.99);color:#111;overflow:hidden;box-shadow:0 -.15cqw .5cqw rgba(0,0,0,.25)}" +
    "#pas .pn{position:absolute;left:0;top:0;bottom:0;z-index:2;display:flex;align-items:center;padding:0 1.3cqw;background:#2457b8;color:#fff;font-weight:800;font-size:1.65cqw;letter-spacing:.12cqw}#pas .bl{position:absolute;left:0;top:0;height:100%;display:flex;align-items:center;white-space:nowrap;font-weight:700;font-size:1.7cqw;will-change:transform}" +
    "#pas .bl>b{background:#12305c;color:#fff;border-radius:.4cqw;padding:.35cqw .9cqw;font-size:1.35cqw;letter-spacing:.08cqw;margin-right:1.4cqw}#pas .bl small{font-size:1.25cqw;font-weight:600;color:#4a3d00;margin-left:.7cqw}#pas .bl i{font-style:normal;margin:0 1.5cqw;color:#2457b8}#pas .up{color:#0b5d2a}#pas .dn{color:#a3121f}#pas .bl em{font-style:normal;margin-left:.7cqw}" +
    "#pas .mi{position:absolute;left:0;right:0;bottom:6.8cqw;min-height:5cqw;background:rgba(200,20,45,.99);color:#fff;display:flex;align-items:stretch;font-weight:800;font-size:2.2cqw;line-height:1.2}#pas .mi[hidden]{display:none}#pas .mi b{flex:none;display:flex;align-items:center;padding:0 1.3cqw;background:rgba(110,6,20,.99);font-size:1.7cqw;letter-spacing:.12cqw}#pas .mi span{padding:.6cqw 1.6cqw;align-self:center}" +
    "#pas .zk{position:absolute;left:0;right:0;bottom:0;height:3.4cqw;background:rgba(13,95,196,.99);color:#fff;display:flex;align-items:center;padding:0 3cqw;font-weight:700;font-size:1.4cqw}#pas .zk[hidden]{display:none}" +
    "@container (max-width:560px){#pas .pr{height:5cqw;bottom:2.4cqw}#pas .bl{font-size:2.9cqw}#pas .bl>b{font-size:2.2cqw}#pas .bl small{font-size:2cqw}#pas .pn{font-size:2.3cqw}}" +
    "#stage .svc .tk>*,#stage.bezlisty .svc .tk{visibility:hidden}#stage .svc .bmp-tick{visibility:hidden}";
  var el, pr, zk, mi, scena, data = {}, C = null, R = {}, fronta = [], jede = [], stoji = false, klid = w.matchMedia && matchMedia("(prefers-reduced-motion: reduce)"), cas = 0, posl = null;
  function e(z, t, c) { var x = document.createElement(z); t && (x.textContent = t); c && (x.className = c); return x; }
  function uzel(b) {
    var u = e("div", "", "bl"); u.appendChild(e("b", b.n));
    (b.zpravy || []).forEach(function (x, i) { i && u.appendChild(e("i", "●")); var v = e("span", x.v); x.uid && (v.dataset.uid = x.uid); u.appendChild(v); x.z && u.appendChild(e("small", x.z)); });
    (b.ceny || []).forEach(function (x, i) { i && u.appendChild(e("i", "●")); u.appendChild(e("span", x.n + " " + x.h)); x.t && u.appendChild(e("em", x.t, x.s > 0 ? "up" : x.s < 0 ? "dn" : "")); u.appendChild(e("small", x.d)); });
    b.ceny && b.z && u.appendChild(e("small", "Zdroj: " + b.z));
    return u;
  }
  function dalsi() {
    if (!fronta.length) fronta = bloky(data.zpravy ? data.zpravy() : [], C, Date.now(), nast());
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
    el.style.width = s + "px"; el.style.height = s * 0.2 + "px"; el.style.left = scena.offsetLeft + (S - s) / 2 + "px"; el.style.top = scena.offsetTop + (H + s * 0.5625) / 2 - s * 0.2 + "px";
  }
  function tik() {
    var k = scena.querySelector(".svc"), ma = !!k && data.bezi();
    if (ma && !vypust.mame) { if (!fronta.length) fronta = bloky(data.zpravy(), C, Date.now(), nast()); vypust.mame = !!fronta.length; }
    var h = R.mim && R.mim.do * 1e3 > Date.now() ? R.mim.t : "", jdeLista = R.lista !== false && vypust.mame;
    if (mi.lastChild.textContent !== h) mi.lastChild.textContent = h; mi.hidden = !h;
    pr.style.visibility = jdeLista ? "" : "hidden"; scena.classList.toggle("bezlisty", !jdeLista);
    el.hidden = !ma;
    if (el.hidden) return;
    /* pod lištou bývá řádek se zdrojem; kde ho obraz nemá, doplní se – u reklamy s jejím označením */
    if (el.previousSibling !== scena) mira();
    if (k !== posl) { posl = k; mira(); var r = k.querySelector(".bmp-tick span"), t = r ? r.textContent.split("   •   ")[0] : ""; zk.r = /^REKLAMA/.test(t); zk.foot = !!k.querySelector(".foot"); zk.textContent = zk.r ? t : "Naše TV · freecztv.online"; }
    zk.hidden = zk.foot || (!jdeLista && !zk.r);
    var st = !!data.stoji(); if (st !== stoji) { stoji = st; jede.forEach(function (x) { var c = x.a.currentTime; st ? x.a.pause() : (x.a.startTime = (document.timeline.currentTime || 0) - c); }); }
    if (!stoji) klid && klid.matches ? klidne() : vypust();
  }
  function trhy() { fetch("api/trhy.php").then(function (r) { return r.json(); }).then(function (j) { if (j && j.ok) C = j.ceny; }).catch(function () {}); }
  function rizeni() {
    fetch("api/rizeni.php?a=verejne").then(function (r) { return r.json(); }).then(function (j) {
      if (!j || !j.ok) return;
      var posun = Date.now() / 1e3 - j.now;   /* hodiny diváka nemusí jít přesně */
      [j.veta, j.mim].forEach(function (x) { x && (x.do += posun); });
      if (JSON.stringify([j.skryt, j.veta && j.veta.t]) !== JSON.stringify([R.skryt, R.veta && R.veta.t])) fronta = [];   /* stažená zpráva už do dalšího bloku nepůjde */
      R = j;
      pr.querySelectorAll("[data-uid]").forEach(function (x) { if (j.skryt.indexOf(x.dataset.uid) >= 0) x.style.visibility = "hidden"; });   /* i ta, která právě jede */
    }).catch(function () {});
  }
  /* d = { zpravy(), bezi(), stoji() } */
  function start(s, d) {
    if (el || !s.animate) return;
    scena = s; data = d;
    var y = e("style"); y.textContent = CSS; document.head.appendChild(y);
    el = e("div"); el.id = "pas"; el.hidden = true; el.setAttribute("aria-hidden", "true");
    pr = e("div", "", "pr"); pr.appendChild(e("div", "PŘEHLED", "pn")); zk = e("div", "", "zk"); mi = e("div", "", "mi"); mi.hidden = true; mi.append(e("b", "MIMOŘÁDNĚ"), e("span")); el.append(pr, zk, mi); s.parentNode.insertBefore(el, s.nextSibling);
    w.ResizeObserver && new ResizeObserver(mira).observe(s); w.addEventListener("resize", mira);
    trhy(); rizeni(); setInterval(trhy, 6e5); setInterval(rizeni, 6e4); setInterval(tik, 250);
  }
  w.NTV_PAS = { start: start, vyber: vyber, technika: technika, veta: veta, ceny: ceny, bloky: bloky, stav: function () { return { jede: jede.length, blok: jede.map(function (x) { return [x.u.textContent.slice(0, 40), Math.round(x.a.currentTime)]; }) }; } };
})("undefined" !== typeof window ? window : globalThis);

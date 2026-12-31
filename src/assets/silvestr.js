/* Silvestr a Nový rok: texty (src/silvestr.txt), pořady, zastávky a odpočet do půlnoci.
   Všechno se řídí pražským časem; mimo 31. 12. 6:00 – 1. 1. 24:00 modul nic nedělá.
   Zkouška jiného času: ?silvestr=2026-12-31T23:58 (platí jen v tom jednom okně). */
(function (w) {
  "use strict";
  var P = __SILVESTR__, H = 36e5, posun = 0, Q = /[?&]silvestr=(\d{4}-\d\d-\d\dT\d\d:\d\d)/.exec(w.location ? location.search : "");
  if (Q) posun = Date.parse(Q[1] + ":00+01:00") - Date.now();
  function ted() { return Date.now() + posun; }
  function praha() { return new Date(ted() + H); }   /* v prosinci a v lednu je v Praze vždy UTC+1; čte se přes getUTC… */
  function faze() {
    var d = praha(), m = d.getUTCMonth(), n = d.getUTCDate();
    return 11 === m && 31 === n && d.getUTCHours() >= 6 ? "silvestr" : 0 === m && 1 === n ? "novyrok" : "";
  }
  function rok() { var d = praha(); return d.getUTCFullYear() + (d.getUTCMonth() > 5 ? 1 : 0); }   /* rok, který začíná nebo právě začal */
  function cil() { return Date.UTC(rok(), 0, 1) - H; }
  function nz(t) { return String(t || "").replace(/(^|[\s(„])([aikosuvzAIKOSUVZ]) /g, "$1$2\u00a0").replace(/Naš(e|í) TV/g, "Naš$1\u00a0TV"); }   /* předložka ani „Naše TV“ se na konci řádku nerozdělí */
  function vCesku() { return -60 === new Date(cil()).getTimezoneOffset() ? "" : " v Česku"; }   /* divák v jiném časovém pásmu */
  /* letopočet, pozdrav podle hodiny a po půlnoci „novoroční“ místo „silvestrovský“ */
  function dopln(t) {
    var h = praha().getUTCHours();
    t = t.replace(/\{rok\}/g, rok()).replace(/\{minuly\}/g, rok() - 1).replace(/^Dobrý den/, h >= 18 || h < 4 ? "Dobrý večer" : h < 9 ? "Dobré ráno" : "Dobrý den");
    return "novyrok" === faze() ? t.replace(/Silvestrovsk[ýé](?!\p{L})/gu, "Novoroční").replace(/silvestrovského/g, "novoročního").replace(/silvestrovsk[ýé](?!\p{L})/gu, "novoroční") : t;
  }
  function cz(n, a, b, c) { return n + " " + (1 === n ? a : n > 1 && n < 5 ? b : c); }
  function doba(ms) {   /* „2 hodiny a 10 minut“ – 4. pád, za jak dlouho */
    var m = Math.max(1, Math.round(ms / 6e4)), h = Math.floor(m / 60); m %= 60;
    return (h ? cz(h, "hodinu", "hodiny", "hodin") : "") + (h && m ? " a " : "") + (m || !h ? cz(m, "minutu", "minuty", "minut") : "");
  }

  /* kde a kdy začíná nový rok: posun místa proti UTC 1. ledna (hlídá tools/test_silvestr.js podle databáze časových pásem) */
  var MISTA = [
    [14, "na ostrově Kiritimati v Tichomoří", "Pacific/Kiritimati"], [13, "na Novém Zélandu", "Pacific/Auckland"], [11, "v australské Sydney", "Australia/Sydney"],
    [9, "v Japonsku a v Jižní Koreji", "Asia/Tokyo"], [8, "v Číně a v Singapuru", "Asia/Shanghai"], [7, "v Thajsku a ve Vietnamu", "Asia/Bangkok"], [5.5, "v Indii", "Asia/Kolkata"],
    [4, "v Dubaji", "Asia/Dubai"], [3, "v Turecku a v Keni", "Europe/Istanbul"], [2, "na Ukrajině, v Řecku a ve Finsku", "Europe/Kyiv"], [1, "u nás a ve většině Evropy", "Europe/Prague"],
    [0, "ve Velké Británii a v Portugalsku", "Europe/London"], [-3, "v Brazílii a v Argentině", "America/Sao_Paulo"], [-5, "v New Yorku", "America/New_York"], [-6, "v Mexiku a v Chicagu", "America/Mexico_City"],
    [-8, "v Kalifornii", "America/Los_Angeles"], [-10, "na Havaji", "Pacific/Honolulu"], [-11, "na Americké Samoi", "Pacific/Pago_Pago"]
  ];
  function svet() {
    var t = ted(), r = rok(), L = MISTA.map(function (x) { return { t: Date.UTC(r, 0, 1) - x[0] * H, m: x[1], cesko: 1 === x[0] }; }), uz = L.filter(function (x) { return x.t <= t; }), jeste = L.filter(function (x) { return x.t > t; }),
      zbyva = cil() - t, V = function (s) { return s.charAt(0).toUpperCase() + s.slice(1); },
      S = [["krystof", "Nový rok kolem světa", "Dobrý den, tady Kryštof Oblak. Nový rok nepřijde všude najednou. Od prvního ostrova v Tichomoří až k poslednímu putuje kolem světa celých dvacet pět hodin. Podíváme se, kde je právě teď.", "svet"]];
    S.push(["krystof", "Kde už slaví", !uz.length ? "Zatím na celém světě pokračuje starý rok. První ho vymění na ostrově Kiritimati v Tichomoří, a to za " + doba(L[0].t - t) + ". U nás tou dobou bude teprve jedenáct hodin dopoledne."
      : 1 === uz.length ? "Jako první vstoupili do roku " + r + " " + uz[0].m + ". Leží skoro přesně na druhé straně zeměkoule a mají proti nám třináct hodin náskok. Zatímco se u nás vaří oběd, oni právě slaví."
      : 2 === uz.length ? "Rok " + r + " už mají na dvou místech, " + uz[0].m + " a " + uz[1].m + ". U nás je pořád ještě starý rok a v Americe se teprve probouzejí do posledního rána."
      : "Rok " + r + " už mají " + uz.slice(-3).map(function (x) { return x.m; }).join(", ") + ". Úplně první ho přivítali " + L[0].m + ". Je to skoro na druhé straně zeměkoule a proti nám mají třináct hodin náskok.", "svet"]);
    if (jeste.length) S.push(["krystof", "Kdo je na řadě", V(jeste[0].m) + " odbije půlnoc za " + doba(jeste[0].t - t) + "." + (jeste[1] ? " Potom přijde nový rok " + jeste[1].m + ", to bude za " + doba(jeste[1].t - t) + "." : "") + (1 === jeste.length ? " Bude to poslední obydlené místo na světě. Potom už bude rok " + r + " úplně všude." : jeste.length > 2 ? " Úplně poslední budou slavit " + L[L.length - 1].m + ". Tam si počkají ještě " + doba(L[L.length - 1].t - t) + "." : ""), jeste[0].cesko ? "oslava" : "svet"]);
    else S.push(["krystof", "Nový rok je všude", "Nový rok už dorazil na celou zeměkouli. Jako poslední se dočkali " + L[L.length - 1].m + ". Od téhle chvíle máme všichni na světě stejný letopočet, tedy aspoň v občanském kalendáři.", "svet"]);
    S.push(["krystof", zbyva > 0 ? "Kolik zbývá nám" : "Rok " + r + " u nás", zbyva > 0 ? "A co my? Půlnoc v Česku přijde za " + doba(zbyva) + ". Odpočítáme ji společně tady na Naší TV. Zůstaňte s námi, nebo se k nám těsně před půlnocí vraťte." : "U nás už rok " + r + " běží, a to přesně " + doba(-zbyva) + ". Přejeme vám, ať se vám v něm daří, ať už ho začínáte kdekoli na světě.", "oslava"]);
    return S;
  }

  /* kdy = „oba“, „silvestr“, „novyrok“, rok nebo obojí („silvestr 2027“) */
  function plati(p, f, r) { return p.kdy.split(" ").every(function (k) { return "oba" === k || k === f || k === String(r); }); }
  function seznam() {
    var f = faze(), r = rok();
    if (!f) return [];
    var L = P.filter(function (p) { return "_" !== p.k.charAt(0) && plati(p, f, r); });
    if ("novyrok" === f) L = L.map(function (p) { return Object.assign({}, p, { n: dopln(p.n), d: dopln(p.d) }); });
    if ("silvestr" === f || praha().getUTCHours() < 12) L.splice(2, 0, { k: "svet", n: "Nový rok kolem světa", host: "krystof", pod: "svet", d: "Kde už slaví a kdo je na řadě. Počítá se podle hodin.", radky: null });
    return L;
  }
  /* obrázky do nabídky pořadů, ať nejsou dva stejné vedle sebe */
  var OBRAZ = { pozdravy: "oslava-1", novorok: "oslava-1", bezpecne: "nemocnice-1", svet: "svet-1", zvyky: "historie-1", usmev: "divadlo-1", obloha: "hvezdy-1", kuchyne: "jidlo-1", kviz: "veda-1", rok: "slunce-1", predsevzeti: "priroda-1" };
  function najdi(k) { return seznam().filter(function (p) { return p.k === k; })[0]; }
  var ZDROJ = "redakce Naší TV, text připravila AI", BARVA = "#1f4fbf";
  /* tt = skládání řeči z index.html */
  function radek(p, x, tt) {
    var o = SvgClip.persona(x[0]);
    return { kind: "show", silv: 1, title: x[1], host: o, m: function () {
      var L = [{ text: "silvestr" === faze() ? "SILVESTR NA NAŠÍ TV" : "NOVÝ ROK NA NAŠÍ TV", color: BARVA }];
      if ("usmev" === p.k) L.push({ text: "HUMOR · VIRTUÁLNÍ POSTAVY", color: "#0e7490" });
      var z = { title: x[1], text: x[2], src: ZDROJ, persona: o, scene: { id: "studio", pod: x[3] || p.pod }, labels: L, brand: p.n, mood: "bezpecne" === p.k ? "neutral" : "joy" };
      return x[4] && (z.dur = (tt(z).duration || 0) + x[4]), tt(z);   /* kvíz: po dořečení otázky ticho na rozmyšlenou */
    }, cekat: x[4] || 0 };
  }
  function radky(p) { return (p.radky || svet()).map(function (x) { return [x[0], dopln(x[1]), dopln(x[2]), x[3], x[4]]; }); }
  function porad(k, tt) {
    var p = najdi(k);
    p && ((hrane[k] = ted()), /^(pozdravy|novorok)$/.test(k) && (pozdr = 0));   /* aby hned potom nepřišel totéž znovu, ani když ho divák chytil podle programu */
    return p ? { name: p.n, items: [{ kind: "silv", typ: "porad", obr: /^(pozdravy|novorok)$/.test(k) ? "parta" : "svet" === k ? "nic" : "cislice", title: p.n, podtitul: p.d, dur: 7 }].concat(radky(p).map(function (x) { return radek(p, x, tt); })) } : null;
  }

  /* ---------- zpestření běžného kola zpráv ---------- */
  var krok = 0, pozdr = Math.floor(ted() / 9e5), hrane = {};   /* kdo přijde později, začne jiným pozdravem i pořadem */
  function zastavka() {
    var h = praha().getUTCHours(), S = "silvestr" === faze() ? [["hodiny", "Do Nového roku" + vCesku() + " zbývá", h >= 18 ? "Ve 23:58 začneme společně odpočítávat" : ""], ["parta", "Krásný Silvestr", "přeje celá redakce Naší TV"], ["cislice", "Vítáme rok " + rok(), "Silvestr na Naší TV"]]
      : [["cislice", "Šťastný nový rok " + rok(), "přeje Naše TV"], ["parta", "Hodně zdraví a radosti", "přeje celá redakce Naší TV"]], x = S[krok++ % S.length];
    return { kind: "silv", typ: x[0], title: x[1], podtitul: x[2], dur: 8 };
  }
  /* pozdravy a vzkazy se střídají: pozdrav jednoho moderátora, vzkaz jiného */
  function pozdrav(n, tt) {
    var f = faze(), A = najdi("silvestr" === f ? "pozdravy" : "novorok"), V = P.filter(function (p) { return "_" === p.k.charAt(0) && plati(p, f, rok()); })[0], L = [], o = [];
    if (!A) return o;
    radky(A).forEach(function (x, i, X) { L.push([A, x]); V && L.push([V, radky(V)[(i + (X.length >> 1)) % V.radky.length]]); });
    for (; n-- > 0;) { var x = L[pozdr++ % L.length]; o.push(radek(x[0], x[1], tt)); }
    return o;
  }
  function dalsiPorad(tt) {   /* ten, který běžel nejdávněji; dokola nejdřív po 45 minutách, začíná se podle hodiny jiným */
    var V = seznam().filter(function (p) { return !/^(pozdravy|novorok)$/.test(p.k); }), z = praha().getUTCHours(), L = V.map(function (_, i) { return V[(i + z) % V.length]; })
      .filter(function (p) { return ted() - (hrane[p.k] || 0) > 27e5; }).sort(function (a, b) { return (hrane[a.k] || 0) - (hrane[b.k] || 0); });
    if (!L.length) return [];
    return (hrane[L[0].k] = ted()), porad(L[0].k, tt).items;
  }
  /* Kolo zpráv se dělí podle znělek; mezi rubriky přijdou zastávky, pozdravy a pořady. Večer a po půlnoci je jich víc a zpráv méně.
     Od 20 hodin do 3 hodin se navíc nehrají smutné zprávy; varování a mimořádné zprávy zůstávají vždy. */
  function zpestri(kolo, tt) {
    if (!faze()) return kolo;
    var h = praha().getUTCHours(), vecer = h >= 18 || h < 3, klid = h >= 20 || h < 3, B = [], o = [], i = 0;
    kolo.forEach(function (t) { "bumper" === t.kind || !B.length ? B.push([t]) : B[B.length - 1].push(t); });
    if (vecer) B = B.map(function (b, x) { var n = 0; return b.filter(function (t) { return "news" !== t.kind || "Závěr" === t.title || "Úvod" === t.title || (!(klid && "sad" === t.nalada && !t.dulezite) && (!x || ++n <= 2)); }); })
      .filter(function (b) { return b.length > 1 || "timer" === b[0].type; });   /* rubrika, ve které nic nezbylo, nemá ani znělku */
    B.forEach(function (b) {
      if (i > 0 && "timer" !== b[0].type && (vecer || i % 3 === 1)) {
        var p = i % 2 ? [] : dalsiPorad(tt);   /* pořad má vlastní úvod, zastávka patří jen před pozdravy nebo když žádný pořad není na řadě */
        o = o.concat(p.length ? p : [zastavka()].concat(i % 2 ? pozdrav(vecer && h >= 18 ? 2 : 1, tt) : []));
      }
      o = o.concat(b); i++;
    });
    /* v noci přibývá málo zpráv: chudé kolo doplní sváteční pořad (ten, který běžel nejdávněji), ať se neopakuje jen úvod a závěr */
    var zaver = o.map(function (t) { return t.title; }).lastIndexOf("Závěr"), obsah = o.filter(function (t) { return "news" === t.kind || t.silv || "show" === t.kind; }).length;
    if (vecer && obsah < 14 && zaver > 0) { var L = seznam().filter(function (p) { return !/^(pozdravy|novorok)$/.test(p.k); }).sort(function (a, b) { return (hrane[a.k] || 0) - (hrane[b.k] || 0); })[0]; if (L) o.splice.apply(o, [zaver, 0].concat(porad(L.k, tt).items)); }
    return o;
  }
  function zdravi() { return { silvestr: "Krásný Silvestr", novyrok: "Šťastný nový rok" }[faze()] || ""; }   /* místo „Dobré ráno“ na úvodní stránce */
  function vitani() { return { silvestr: " Dnes je Silvestr, tak ať se vám poslední den roku vydaří.", novyrok: " Přejeme vám šťastný nový rok " + rok() + "." }[faze()] || ""; }
  function lista() { var f = faze(); return f ? ["silvestr" === f ? "Silvestr na Naší TV: ve 23:58 společný odpočet do půlnoci" : "Šťastný nový rok " + rok() + " přeje Naše TV"] : []; }

  /* ---------- program dne: [čas, typ, název, moderátor, minut, rubriky] ---------- */
  function program() {   /* na Silvestra oba dny (je vidět i zítřek), na Nový rok jen ten */
    var f = faze(); if (!f) return [];
    var r = rok(), den = (new Date(Date.UTC(r, 0, 1)).getUTCDay() + 6) % 7, R = {
      silvestr: { den: (den + 6) % 7, bez: /^(1[4-9]|2\d)/, sloty: [
        ["14:00", "s-bezpecne", "Silvestr ve zdraví", "lucie", 5, ""], ["15:00", "s-kviz", "Silvestrovský kvíz", "ondrej", 6, ""], ["16:00", "s-svet", "Nový rok kolem světa", "krystof", 3, ""], ["17:00", "s-obloha", "Silvestrovská obloha", "krystof", 4, ""], ["17:30", "s-zvyky", "Silvestrovské zvyky", "simona", 6, ""],
        ["18:00", "s-kuchyne", "Kuchyně na poslední chvíli", "vera", 4, ""], ["18:30", "region", "Region", "adela", 10, "region"], ["19:00", "zpravy", "Hlavní zprávy", "tereza", 20, ""], ["19:45", "pocasi", "Počasí na silvestrovskou noc", "adela", 5, "pocasi"],
        ["20:00", "s-pozdravy", "Pozdravy moderátorů", "tereza", 5, ""], ["20:15", "s-usmev", "Silvestr s úsměvem", "daniel", 5, ""], ["20:30", "sport", "Sport", "sindre", 12, "sport"], ["21:00", "s-svet", "Nový rok kolem světa", "krystof", 3, ""], ["21:15", "s-kviz", "Silvestrovský kvíz", "ondrej", 6, ""],
        ["22:00", "zpravy", "Noční zprávy", "tereza", 8, ""], ["22:30", "s-zvyky", "Silvestrovské zvyky", "simona", 6, ""], ["22:45", "s-bezpecne", "Silvestr ve zdraví", "lucie", 5, ""], ["23:00", "s-rok", "Co přinese rok " + r, "adela", 5, ""], ["23:15", "s-obloha", "Silvestrovská obloha", "krystof", 4, ""],
        ["23:30", "s-usmev", "Silvestr s úsměvem", "daniel", 5, ""], ["23:45", "s-pozdravy", "Pozdravy moderátorů", "tereza", 5, ""], ["23:58", "s-pulnoc", "Odpočet do půlnoci", "tereza", 2, ""]] },
      novyrok: { den: den, bez: /^(00|01|10|14|18|21)/, sloty: [
        ["00:00", "s-novorok", "Novoroční přání redakce", "tereza", 4, ""], ["00:30", "s-svet", "Nový rok kolem světa", "krystof", 3, ""], ["01:00", "s-zvyky", "Novoroční zvyky", "simona", 6, ""], ["01:30", "s-kviz", "Novoroční kvíz", "ondrej", 6, ""],
        ["10:00", "s-rok", "Co přinese rok " + r, "adela", 5, ""], ["11:00", "s-svet", "Nový rok kolem světa", "krystof", 3, ""],
        ["14:00", "s-predsevzeti", "Předsevzetí, která vydrží", "lucie", 4, ""], ["18:00", "s-novorok", "Novoroční přání redakce", "tereza", 4, ""], ["18:30", "region", "Region", "adela", 10, "region"], ["21:00", "s-kviz", "Novoroční kvíz", "ondrej", 6, ""]] }
    };
    /* pořad, který pro tenhle rok není napsaný, se v programu vynechá */
    ["silvestr", "novyrok"].forEach(function (z) { R[z].sloty = R[z].sloty.filter(function (x) { return !/^s-(?!svet|pulnoc)/.test(x[1]) || P.some(function (p) { return "s-" + p.k === x[1] && plati(p, z, r); }); }); });
    return "silvestr" === f ? [R.silvestr, R.novyrok] : [R.novyrok];
  }
  /* sloučí sváteční sloty s běžným dnem [{t,type,title,host,len,cats}] */
  function slouci(sloty, p) {
    return sloty.filter(function (x) { return !p.bez.test(x.t); }).concat(p.sloty.map(function (x) { return { t: x[0], type: x[1], title: x[2], host: x[3], len: x[4], cats: x[5] }; }));
  }

  /* ---------- obraz zastávky ---------- */
  var CSS = ".silv{position:absolute;inset:0;overflow:hidden;background:linear-gradient(#5f9fe6,#eaf3fd);color:#fff;font-family:system-ui,-apple-system,'Segoe UI',Roboto,sans-serif}.silv>.po{position:absolute;inset:0;background-size:cover;background-position:center}" +
    ".silv:before{content:'';position:absolute;inset:0;z-index:2;background:linear-gradient(100deg,rgba(24,74,172,.86) 0%,rgba(36,98,201,.62) 40%,rgba(60,130,235,0) 68%)}.silv.parta:before{background:linear-gradient(rgba(36,98,201,.62),rgba(60,130,235,0) 78%)}.silv .tx{position:absolute;left:5cqw;top:50%;transform:translateY(-50%);width:50cqw;z-index:4}.silv .st{display:inline-block;background:#fff;color:#1f4fbf;font-weight:800;font-size:1.9cqw;padding:.5cqw 1.4cqw;border-radius:99px}" +
    ".silv h2{margin:1.8cqw 0 0;font-size:6.2cqw;line-height:1.05;font-weight:850;color:#fff;text-wrap:balance;text-shadow:0 .25cqw 0 #1f4fbf,0 .5cqw 1.6cqw rgba(20,62,150,.55)}.silv .pt{margin-top:1.6cqw;font-size:2.5cqw;font-weight:650;line-height:1.3;color:#12305c}.silv .pt:empty,.silv .od:empty{display:none}.silv .pt,.silv h2{text-wrap:balance}.silv .pt span{background:rgba(255,255,255,.88);border-radius:.8cqw;padding:.25cqw .9cqw;-webkit-box-decoration-break:clone;box-decoration-break:clone}" +
    ".silv .od{margin-top:1.4cqw;font-size:8.4cqw;font-weight:850;font-variant-numeric:tabular-nums;letter-spacing:-.02em;color:#fff;text-shadow:0 .3cqw 0 #1f4fbf,0 .6cqw 2cqw rgba(20,62,150,.55)}.silv .od:empty{display:none}" +
    ".silv.velke .tx{left:3cqw;width:50cqw;text-align:center}.silv.velke .od{font-size:27cqw;line-height:1;margin:0}.silv.velke h2{font-size:4.2cqw}.silv.parta .tx{top:19%;left:0;width:100%;text-align:center}.silv.parta h2{margin-top:1cqw}.silv.parta .pt{margin-top:1cqw}" +
    ".silv .li{position:absolute;left:0;right:0;bottom:0;height:50%;display:flex;justify-content:center;align-items:flex-end;z-index:3}.silv .li img{height:100%;width:auto;margin:0 -6.1cqw;animation:silvp 3.2s ease-in-out infinite alternate}.silv .li img:nth-child(even){animation-delay:-1.6s;height:92%}@keyframes silvp{to{transform:translateY(1.2%)}}" +
    ".svc.kviz .panel.nizky .body{height:auto!important;max-height:17.6cqw}.svc.kviz .panel.nizky .body:after{display:none!important}.silv .ai{position:absolute;right:1.6cqw;top:1.6cqw;z-index:6;background:rgba(18,48,92,.8);color:#fff;font-size:1.5cqw;font-weight:700;padding:.35cqw .9cqw;border-radius:.5cqw}@media(prefers-reduced-motion:reduce){.silv .li img{animation:none}}";
  function el(c, r, t) { var e = document.createElement("div"); e.className = c; t && (e.textContent = t); r.appendChild(e); return e; }
  function styl() { if (!document.getElementById("silvcss")) { var y = document.createElement("style"); y.id = "silvcss"; y.textContent = CSS; document.head.appendChild(y); } }
  function dve(n) { return ("0" + n).slice(-2); }
  function zbyvaText(ms) { var s = Math.max(0, Math.ceil(ms / 1e3)), h = Math.floor(s / 3600); return (h ? h + ":" + dve(Math.floor(s / 60) % 60) : Math.floor(s / 60)) + ":" + dve(s % 60); }
  var PARTA = ["zuzana", "daniel", "simona", "tereza", "ondrej", "adela", "krystof", "lucie", "sindre"];
  /* t = { typ: hodiny|cislice|parta|porad|pulnoc, title, podtitul, dur }, c = { onend, hudba } ; vrací stejné ovládání jako přehrávač */
  function hraj(kam, t, c) {
    styl();
    kam.textContent = ""; kam.classList.add("svc-root");
    var obr = t.obr || t.typ, hst = el("svc-host", kam), b = el("svc silv" + ("parta" === obr ? " parta" : ""), hst), koren = ((document.querySelector('script[src*="silvestr.js"]') || {}).src || "assets/").replace(/[^\/]*$/, ""), pul = "pulnoc" === t.typ, konec = cil(), po = ted() >= konec;
    function vel() { var s = Math.min(hst.clientWidth, (16 * (hst.clientHeight || hst.clientWidth * 0.5625)) / 9); b.style.width = s + "px"; b.style.height = 0.5625 * s + "px"; }
    vel(); b.style.position = "relative"; b.style.inset = "auto"; var ro = w.ResizeObserver ? new ResizeObserver(vel) : null; ro && ro.observe(hst);
    b.setAttribute("role", "img"); b.setAttribute("aria-label", t.title || "Silvestr na Naší TV");
    var tx = el("tx", b), st = el("st", tx, "Naše TV"), h = document.createElement("h2"), od, pt;
    h.textContent = nz(t.title); tx.appendChild(h); od = el("od", tx); pt = el("pt", tx);
    function napis(s) { pt.textContent = ""; if (s) { var e = document.createElement("span"); e.textContent = nz(s); pt.appendChild(e); } }
    napis(t.podtitul);
    if ("parta" === obr) { var li = el("li", b); PARTA.forEach(function (id) { var i = new Image(); i.alt = ""; i.onerror = function () { i.remove(); }; i.src = koren + "foto/" + id + "-cut.webp"; li.appendChild(i); }); el("ai", b, "Virtuální moderátoři · AI"); }
    var A3 = null;
    try { A3 = w.NTV3D && NTV3D.slavnost ? NTV3D.slavnost(b, { typ: pul ? (po ? "cislice" : "hodiny") : obr, rok: rok(), cas: function () { return ted() + H; } }) : null; } catch (e) {}
    if (!A3) { var pz = el("po", b); pz.style.backgroundImage = "url(" + koren + "podklady/oslava-1.webp)"; b.insertBefore(pz, tx); }
    var hraje = function () { return "function" === typeof c.hudba ? c.hudba() : !!c.hudba; }, hud = hraje() && !pul ? SvgClip.playJingle("silvestr", { volume: 0.55 }) : null, od0 = Date.now(), pauza = 0, bezi = true, stav = "", posl = -1, dl = 1e3 * (t.dur || 8);
    function tik() {
      if (!bezi || pauza) return;
      var ms = konec - ted();
      if ("hodiny" === t.typ) od.textContent = ms > 0 ? zbyvaText(ms) : "";
      if (pul) {
        var s = Math.ceil(ms / 1e3), n = ms <= 0 ? "slavi" : s <= 10 ? "deset" : "ceka";
        if (n !== stav) {
          stav = n; b.classList.toggle("velke", "deset" === n);
          if ("slavi" === n) { h.textContent = "Šťastný nový rok " + rok(); od.textContent = ""; napis("Hodně zdraví, klidu a radosti přeje Naše TV"); A3 && A3.typ && A3.typ("cislice"); dl = Date.now() - od0 + 38e3; hraje() && (hud = SvgClip.playJingle("zvony", { volume: 0.6 })); }
          else { h.textContent = nz("deset" === n ? "Odpočítávejte s námi" : "Do Nového roku" + vCesku() + " zbývá"); napis("ceka" === n ? "Připravte si skleničku, třeba s limonádou" : ""); }
        }
        if ("slavi" !== n) { od.textContent = "deset" === n ? s : zbyvaText(ms); if ("deset" === n && s !== posl) { posl = s; hraje() && SvgClip.playJingle("tuk", { volume: 0.5 }); } }
      }
      if (("slavi" === stav || !pul) && Date.now() - od0 >= dl) { api.stop(); c.onend && c.onend(); }
    }
    var iv = setInterval(tik, 100), api = {
      silv: pul ? "pulnoc" : 1,
      stop: function () { if (!bezi) return; bezi = false; clearInterval(iv); ro && ro.disconnect(); hud && hud.stop(); A3 && A3.bezi(false); },
      time: function () { return (Date.now() - od0) / 1e3; },
      pause: function () { pauza = pauza || Date.now(); A3 && A3.bezi(false); hud && hud.stop(); },
      resume: function () { if (pauza) { od0 += Date.now() - pauza; pauza = 0; A3 && A3.bezi(true); } }
    };
    tik(); return api;
  }
  /* kvíz: po otázce ubývá pruh „čas na rozmyšlenou“ až do konce klipu; konec řeči je odhad přehrávače */
  function casomira(kam, r, klip) {
    var b = kam.querySelector(".svc"), S = r.segments || [], od = S.length ? S[S.length - 1].end : 0, d = r.duration - od, e, iv;
    if (!b || d < 2) return;
    styl(); b.classList.add("kviz");   /* celá otázka zůstane na očích, nic neodroluje */
    iv = setInterval(function () {
      var t = klip.time ? klip.time() : 0;
      if (!b.isConnected || t >= r.duration) return clearInterval(iv), e && e.remove();
      if (t < od) return;
      if (!e) { e = el("silvcas", b); e.style.cssText = "position:absolute;right:4cqw;top:8.6cqw;width:24cqw;padding:.8cqw 1.2cqw 1cqw;border-radius:1cqw;background:#fff;color:#12305c;font-weight:800;font-size:1.6cqw;z-index:4;box-shadow:0 .6cqw 1.8cqw rgba(18,48,92,.28)"; el("", e, "Čas na rozmyšlenou"); var p = el("", e); p.style.cssText = "height:.9cqw;margin-top:.6cqw;border-radius:1cqw;background:#d6e6fb;overflow:hidden"; e.p = el("", p); e.p.style.cssText = "height:100%;border-radius:1cqw;background:#1f4fbf;transform-origin:0 50%"; }
      e.p.style.transform = "scaleX(" + Math.max(0, 1 - (t - od) / d).toFixed(3) + ")";
    }, 100);
  }
  /* půlnoc: od 90 s před ní do 20 s po ní */
  function pulnoc() { var ms = cil() - ted(); return !!faze() && ms <= 9e4 && ms > -2e4; }

  w.NTV_SILV = { ted: ted, faze: faze, rok: rok, cil: cil, seznam: seznam, porad: porad, svet: svet, zpestri: zpestri, zastavka: zastavka, program: program, slouci: slouci, hraj: hraj, pulnoc: pulnoc, zbyvaText: zbyvaText, vitani: vitani, zdravi: zdravi, lista: lista, casomira: casomira, je: function (k) { return !!najdi(k); }, obsah: function (k, titul) { var p = najdi(k); return !!p && p.radky !== null ? radky(p).some(function (x) { return x[1] === titul; }) : !!p && svet().some(function (x) { return x[1] === titul; }); }, obraz: function (k) { return OBRAZ[k] || "oslava-1"; }, MISTA: MISTA,
    vyzdoba: function (nalada) { return !!faze() && !/^(sad|concern)$/.test(nalada || ""); } };
})(window);

/* ===== NTV_USTA 2.69 – ústa podle hlásek a mrkání, společné pro všechny moderátory =====
   Text zprávy → hlásky → tvar úst v čase. Postava jen kreslí hodnoty (každá po svém):
   o otevření 0–1 · w šířka −1 (kulaté „u“) až +1 (roztažené „i“) · p sevřené rty (m, b, p)
   f spodní ret pod horními zuby (f, v) · z viditelné zuby · j jazyk */
(function (t) {
  "use strict";
  var K = ["o", "w", "p", "f", "z", "j"],
    KLID = [0, 0, 0, 0, 0, 0],
    /* [o, w, p, f, z, j, váha trvání, vlastní šířka? (0 = přebírá od samohlásky)] */
    TVAR = {
      A: [1, 0.12, 0, 0, 0.55, 0.25, 1, 1],
      E: [0.62, 0.55, 0, 0, 0.75, 0.3, 1, 1],
      I: [0.32, 0.95, 0, 0, 0.95, 0.2, 1, 1],
      O: [0.64, -0.68, 0, 0, 0.15, 0.1, 1, 1],
      U: [0.3, -1, 0, 0, 0, 0, 1, 1],
      M: [0, 0, 1, 0, 0, 0, 0.8, 0],
      F: [0.14, 0.12, 0, 1, 1, 0, 0.75, 1],
      S: [0.13, 0.5, 0, 0, 1, 0, 0.85, 1],
      Z: [0.24, -0.55, 0, 0, 1, 0, 0.85, 1],
      T: [0.24, 0.1, 0, 0, 0.7, 0.55, 0.6, 0],
      L: [0.36, 0.1, 0, 0, 0.6, 1, 0.6, 0],
      R: [0.28, 0.05, 0, 0, 0.6, 0.6, 0.55, 0],
      J: [0.22, 0.7, 0, 0, 0.8, 0.2, 0.5, 1],
      K: [0.32, 0, 0, 0, 0.35, 0.1, 0.6, 0],
    },
    PISMENA = {
      a: "A", á: "Aa", ä: "E", à: "A", â: "A", ą: "O", e: "E", é: "Ee", è: "E", ê: "E", ë: "E", ę: "E", ě: "E",
      i: "I", í: "Ii", y: "I", ý: "Ii", î: "I", ï: "I", o: "O", ó: "Oo", ö: "O", ő: "Oo", ô: "O", u: "U", ú: "Uu",
      ů: "Uu", ü: "U", ű: "Uu", ù: "U", m: "M", b: "M", p: "M", f: "F", v: "F", w: "F", s: "S", z: "S", c: "S",
      ß: "S", ś: "Z", ź: "Z", ż: "Z", ć: "Z", š: "Z", ž: "Z", č: "Z", ř: "Z", t: "T", d: "T", n: "T", ť: "T",
      ď: "T", ň: "T", ñ: "T", ń: "T", l: "L", ľ: "L", ĺ: "L", ł: "L", r: "R", ŕ: "R", j: "J", k: "K", g: "K",
      h: "K", q: "K", x: "KS",
      а: "A", е: "E", є: "JE", э: "E", и: "I", і: "I", ї: "JI", ы: "I", о: "O", у: "U", ю: "JU", я: "JA", ё: "JO",
      м: "M", б: "M", п: "M", ф: "F", в: "F", с: "S", з: "S", ц: "S", ш: "Z", щ: "ZT", ж: "Z", ч: "Z", т: "T",
      д: "T", н: "T", л: "L", р: "R", й: "J", к: "K", г: "K", ґ: "K", х: "K",
    },
    HLASKUJ = {
      B: "bé", C: "cé", Č: "čé", D: "dé", F: "ef", G: "gé", H: "há", J: "jé", K: "ká", L: "el", M: "em", N: "en",
      P: "pé", Q: "kvé", R: "er", Ř: "eř", S: "es", Š: "eš", T: "té", V: "vé", W: "dvojité vé", X: "iks", Z: "zet",
      Ž: "žet", A: "á", E: "é", I: "í", O: "ó", U: "ú", Y: "ypsilon",
    },
    ZKRATKY = { EU: 1, USA: 1, OSN: 1, ODS: 1, UK: 1, AI: 1, OECD: 1, EKG: 1, IOC: 1, EHK: 1, UVN: 1 },
    J1 = "nula jedna dva tři čtyři pět šest sedm osm devět deset jedenáct dvanáct třináct čtrnáct patnáct šestnáct sedmnáct osmnáct devatenáct".split(" "),
    J10 = "  dvacet třicet čtyřicet padesát šedesát sedmdesát osmdesát devadesát".split(" "),
    J100 = " sto dvěstě třista čtyřista pětset šestset sedmset osmset devětset".split(" ");
  function cislo(n) {
    if (n < 20) return J1[n];
    if (n < 100) return J10[Math.floor(n / 10)] + (n % 10 ? " " + J1[n % 10] : "");
    if (n < 1e3) return J100[Math.floor(n / 100)] + (n % 100 ? " " + cislo(n % 100) : "");
    if (n < 1e6) {
      var k = Math.floor(n / 1e3);
      return (k > 1 ? cislo(k) + " " : "") + (k > 1 && k < 5 ? "tisíce" : "tisíc") + (n % 1e3 ? " " + cislo(n % 1e3) : "");
    }
    if (n < 1e9) return cislo(Math.floor(n / 1e6)) + " milionů" + (n % 1e6 ? " " + cislo(n % 1e6) : "");
    return String(n).split("").map(function (c) { return J1[+c]; }).join(" ");
  }
  /* jak se slovo opravdu vysloví: čísla, zkratky a značky rozepsané slovy */
  function vyslov(slovo) {
    var s = String(slovo),
      jadro = s.replace(/[^A-Za-zÀ-ž]/g, "");
    if (!/\d/.test(s) && /^[A-ZÀ-Ž]{2,5}$/.test(jadro) && jadro === jadro.toUpperCase() && (ZKRATKY[jadro] || !/[AEIOUYÁÉÍÓÚŮÝĚ]/.test(jadro)))
      return jadro.split("").map(function (c) { return HLASKUJ[c] || c; }).join(" ");
    return s
      .replace(/(\d)[\u00a0 ](?=\d{3})/g, "$1")
      .replace(/(\d),(?=\d)/g, "$1 celá ")
      .replace(/\d+/g, function (c) { return " " + cislo(parseInt(c, 10)) + " "; })
      .replace(/%/g, " procent ").replace(/°C?/g, " stupňů ").replace(/&/g, " a ").replace(/\+/g, " plus ")
      .replace(/€/g, " eur ").replace(/\$/g, " dolarů ").replace(/Kč/g, " korun ")
      .toLowerCase().replace(/\s+/g, " ").trim();
  }
  function hlasky(slovo) {
    var s = vyslov(slovo), out = [];
    for (var i = 0; i < s.length; i++) {
      var c = s[i], d = s[i + 1] || "";
      if (c === "c" && d === "h") { out.push(["K", 0.65]); i++; continue; }
      if ((c === "o" || c === "a" || c === "e") && d === "u") {
        out.push([c === "o" ? "O" : c === "a" ? "A" : "E", 0.95], ["U", 0.75]); i++; continue;
      }
      if (c === "ě" && /[bpvfm]/.test(s[i - 1] || "")) out.push(["J", 0.4]);
      var p = PISMENA[c];
      if (!p) continue;
      if (p.length === 2 && p[1] === p[0].toLowerCase()) { out.push([p[0], 1.7]); continue; }
      for (var q = 0; q < p.length; q++) out.push([p[q], TVAR[p[q]][6] * (p.length > 1 ? 0.8 : 1)]);
    }
    return out;
  }
  function vaha(slovo) {
    return hlasky(slovo).reduce(function (a, h) { return a + h[1]; }, 0);
  }
  /* slova celého klipu s časem začátku, konce a mluvčím – včetně čteného titulku, který není v titulcích */
  function slova(n) {
    var out = [], i, j;
    if (n.audio && n.audio.words && n.audio.words.length) {
      var w = n.audio.words;
      for (i = 0; i < w.length; i++) out.push([w[i][0], w[i][1], i + 1 < w.length ? w[i + 1][1] : n.audio.dur || n.duration, 0]);
      return out;
    }
    for (i = 0; i < n.segments.length; i++) {
      var g = n.segments[i],
        v = g.words || [],
        kdo = 0 | g.who,
        uvod = String(g.speak || "").split(/\s+/).filter(Boolean),
        od = g.start + 0.05,
        po = v.length ? v[0][1] : g.end - 0.5;
      if (uvod.length && po - od > 0.2) {
        var vah = uvod.map(function (x) { return vaha(x) + 0.6; }),
          sum = vah.reduce(function (a, b) { return a + b; }, 0) + 2, cas = od;
        for (j = 0; j < uvod.length; j++) {
          var dal = cas + ((po - od) * vah[j]) / sum;
          out.push([uvod[j] + (j === uvod.length - 1 ? "." : ""), cas, dal, kdo]);
          cas = dal;
        }
      }
      for (j = 0; j < v.length; j++) out.push([v[j][0], v[j][1], j + 1 < v.length ? v[j + 1][1] : g.end - 0.45, kdo]);
    }
    return out;
  }
  function planuj(n) {
    var W = slova(n), T = [], H = [], pauzy = [], konec = -1;
    function klic(cas, hod) {
      if (T.length && cas <= T[T.length - 1]) cas = T[T.length - 1] + 0.004;
      (T.push(cas), H.push(hod));
    }
    klic(-1, KLID);
    W.forEach(function (s, idx) {
      var hl = hlasky(s[0]);
      if (!hl.length) return;
      var sum = hl.reduce(function (a, h) { return a + h[1]; }, 0),
        tecka = /[.!?,;:…–]["“”']?$/.test(s[0]),
        od = s[1],
        dl = Math.min(Math.max(0.06, s[2] - od), sum * (tecka ? 0.1 : 0.17) + 0.07),
        c = od, prizvuk = !0;
      if (od - konec > 0.13) {
        if (konec >= 0) (klic(konec + 0.07, KLID), pauzy.push([konec + 0.05, /[.!?…]/.test((W[idx - 1] || [""])[0].slice(-2))]));
        klic(Math.max(konec + 0.075, od - 0.09), KLID);
      }
      hl.forEach(function (h, k) {
        var z = TVAR[h[0]], d = (dl * h[1]) / sum, sam = "AEIOU".indexOf(h[0]) >= 0, x = z.slice(0, 6), m;
        if (!z[7]) {
          /* souhláska bez vlastní šířky rtů se připraví na sousední samohlásku (tu – ti – ta) */
          for (m = k + 1; m < hl.length && !TVAR[hl[m][0]][7]; m++);
          if (m >= hl.length) for (m = k - 1; m > 0 && !TVAR[hl[m][0]][7]; m--);
          var so = hl[m] && TVAR[hl[m][0]];
          so && (x[1] = 0.7 * so[1] + 0.3 * x[1]);
        }
        if (sam) {
          x[0] *= Math.max(0.72, Math.min(1, d / 0.085)) * (prizvuk ? 1.08 : 0.9);
          x[0] = Math.min(1, x[0]);
          prizvuk = !1;
          d > 0.09 ? (klic(c + 0.35 * d, x), klic(c + 0.72 * d, x)) : klic(c + 0.5 * d, x);
        } else if (h[0] === "M" || h[0] === "F") (klic(c + 0.12 * d, x), klic(c + 0.82 * d, x));
        else klic(c + 0.5 * d, x);
        c += d;
      });
      konec = od + dl;
    });
    (konec >= 0 && (klic(konec + 0.08, KLID), pauzy.push([konec + 0.06, !0])), klic(1e9, KLID));
    return { t: T, h: H, slova: W, pauzy: pauzy, i: 0 };
  }
  /* tvar úst v čase e; ústa předbíhají zvuk o 40 ms jako u skutečné řeči */
  function tvar(P, e) {
    e += 0.04;
    var T = P.t, lo = 0, hi = T.length - 1, m;
    if (P.i + 1 < T.length && T[P.i] <= e && e < T[P.i + 1]) lo = P.i;
    else for (; hi - lo > 1;) ((m = (lo + hi) >> 1), T[m] <= e ? (lo = m) : (hi = m));
    P.i = lo;
    var a = P.h[lo], b = P.h[lo + 1] || KLID, u = Math.max(0, Math.min(1, (e - T[lo]) / ((T[lo + 1] || 1e9) - T[lo])));
    u = u * u * (3 - 2 * u);
    var v = {};
    for (m = 0; m < 6; m++) v[K[m]] = a[m] + (b[m] - a[m]) * u;
    return v;
  }
  /* index slova, které zní v čase e (pro ladění a testy) */
  function slovoV(P, e) {
    for (var i = P.slova.length - 1; i >= 0; i--) if (P.slova[i][1] <= e) return i;
    return -1;
  }
  /* Mrkání: rychlé zavření, krátká výdrž, pomalejší otevření; nepravidelné mezery, občas dvojité nebo jen
     přivření, častěji na konci věty. Vrací zavření víček 0–1. Každá postava má vlastní rytmus. */
  function mrkani() {
    var od = -9, dalsi = null, sila = 1, dvoj = !1, tempo = 1, posl = 0, pi = 0;
    function mezera() {
      var r = Math.random();
      return r < 0.18 ? 1.3 + 0.8 * Math.random() : r < 0.85 ? 2.2 + 2.4 * Math.random() : 4.6 + 1.6 * Math.random();
    }
    function start(e) {
      ((od = e), (tempo = 0.88 + 0.3 * Math.random()), (sila = Math.random() < 0.14 ? 0.55 + 0.2 * Math.random() : 1), (dvoj = Math.random() < 0.13));
      dalsi = null;
    }
    return function (e, pauzy) {
      if (null === dalsi && od < -8) dalsi = e + 0.7 + 1.8 * Math.random();
      if (e < posl - 0.8 || e > posl + 3) ((od = -8), (dalsi = e + 0.5 + 1.5 * Math.random()), (pi = 0));
      if (pauzy) {
        for (; pi < pauzy.length && pauzy[pi][0] < e - 0.1;) pi++;
        /* konec věty nebo čárka přitáhne mrknutí, pokud poslední není čerstvé */
        if (pi < pauzy.length && pauzy[pi][0] <= e && e - od > 1.5) {
          if (Math.random() < (pauzy[pi][1] ? 0.7 : 0.3)) start(e);
          pi++;
        }
      }
      posl = e;
      if (null !== dalsi && e >= dalsi) start(e);
      var x = (e - od) / tempo;
      if (x < 0) return 0;
      if (x < 0.07) return sila * Math.sin((x / 0.07) * Math.PI * 0.5);
      if (x < 0.105) return sila;
      if (x < 0.29) {
        var y = 1 - (x - 0.105) / 0.185;
        return sila * y * y * (3 - 2 * y);
      }
      if (null === dalsi) (dvoj ? ((dalsi = e + 0.07), (dvoj = !1)) : (dalsi = e + mezera()));
      return 0;
    };
  }
  /* Jednotný pohon tváře: libovolná postava s RIG rozhraním + čas = ústa a oči. */
  function tvarPostavy(n) {
    var P = planuj(n), M = {};
    return {
      plan: P,
      hraj: function (rig, kdo, e, mluvi, usta) {
        var v = tvar(P, e), w;
        if (usta && mluvi && "0" !== usta && P.slova.length === 0) v = { o: 0.09 * +usta, w: 0.1, p: 0, f: 0, z: 0.5, j: 0.2 };
        if (!mluvi) v = { o: 0, w: 0, p: 0, f: 0, z: 0, j: 0 };
        (rig.setViseme(v), (w = M[kdo] || (M[kdo] = mrkani())), rig.setBlink(w(e, mluvi ? P.pauzy : null)));
        return v;
      },
    };
  }
  /* Hlas prohlížeče neběží přesně podle odhadu: začátky vět a slov (onstart, onboundary) dolaďují hodiny klipu.
     klip = SvgClip, segmenty = právě čtené části, vety = SpeechSynthesisUtterance v pořadí čtení. */
  var TEMPA = {};
  function delka(s) { return String(s).replace(/\s+/g, "").length; }
  function hlas(klip, segmenty, vety) {
    if (!klip || !klip.sladit || !vety.length) return;
    var W = slova({ segments: segmenty, duration: 0 }), kde = [], n = 0, celkem = 0, hlidka = 0;
    W.forEach(function (w) { (kde.push(n), (n += delka(w[0]))); });
    var zac = vety.map(function (v) { var z = celkem; celkem += delka(v.text); return z; }), mer = celkem ? n / celkem : 1;
    if (!n) return;
    function cas(poz) {
      poz *= mer;
      if (poz >= n - 0.5) return W[W.length - 1][2];
      for (var i = W.length - 1; i > 0 && kde[i] > poz + 0.5; i--);
      var d = delka(W[i][0]) || 1;
      return W[i][1] + (W[i][2] - W[i][1]) * Math.max(0, Math.min(1, (poz - kde[i]) / d));
    }
    function hlidej(ms) {
      (clearTimeout(hlidka), (hlidka = setTimeout(function () { klip.uvolni(); }, ms)));
    }
    vety.forEach(function (v, i) {
      var a = cas(zac[i]), b = cas(zac[i] + delka(v.text)), t0 = 0, jm = (v.voice && v.voice.name) || "-";
      function tempo() { return TEMPA[jm] || 1; }
      function zmer(do_) {
        var skut = (performance.now() - t0) / 1e3;
        if (t0 && skut > 0.7 && do_ > a) TEMPA[jm] = Math.max(0.5, Math.min(2, 0.5 * tempo() + (0.5 * (do_ - a)) / skut));
      }
      v.addEventListener("start", function () {
        ((t0 = performance.now()), klip.sladit(a, b, tempo()), hlidej(((b - a) / tempo()) * 2200 + 4e3));
      });
      v.addEventListener("boundary", function (e) {
        if (e.name && "word" !== e.name) return;
        var c = cas(zac[i] + delka(v.text.slice(0, e.charIndex)));
        (zmer(c), klip.sladit(c, b, tempo()));
      });
      v.addEventListener("end", function () {
        (zmer(b), i === vety.length - 1 ? (clearTimeout(hlidka), klip.sladit(b, null, 1)) : hlidej(1500));
      });
      v.addEventListener("error", function () { (clearTimeout(hlidka), klip.uvolni()); });
    });
  }
  t.NTV_USTA = { hlas: hlas, vyslov: vyslov, hlasky: hlasky, vaha: vaha, planuj: planuj, tvar: tvar, slovoV: slovoV, mrkani: mrkani, tvarPostavy: tvarPostavy };
})(window);
(!(function (t) {
  "use strict";
  function e() {
    if (!document.getElementById("svc-css")) {
      var t = document.createElement("style");
      ((t.id = "svc-css"),
        (t.textContent =
          ".bmp3{position:absolute;inset:0;background-size:cover;background-position:center;overflow:hidden}.svc-host{position:relative;width:100%;height:100%;display:flex;align-items:center;justify-content:center;overflow:hidden}.svc{position:relative;overflow:hidden;container-type:inline-size;font-family:system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;color:#fff;background:#000;flex:none}.svc > svg{position:absolute;inset:0;width:100%;height:100%}.svc .top{position:absolute;top:2.2cqw;left:3cqw;right:3cqw;display:flex;justify-content:space-between;align-items:center;font-weight:800;font-size:1.9cqw;letter-spacing:.12cqw}.svc .badge{font-size:1.6cqw;padding:.45cqw 1.1cqw;border-radius:.6cqw}.svc .right{display:flex;gap:.8cqw;align-items:center}.svc .lbl{font-size:1.35cqw;letter-spacing:.05cqw;color:#fff;text-shadow:none}.svc .panel{position:absolute;top:8.5cqw;right:4cqw;bottom:9cqw;background:linear-gradient(135deg,rgba(10,16,36,.66),rgba(10,16,36,.34));border:1px solid rgba(255,255,255,.14);box-shadow:0 1cqw 3cqw rgba(0,0,0,.35),inset 0 1px 0 rgba(255,255,255,.12);-webkit-backdrop-filter:blur(.6cqw) saturate(1.2);backdrop-filter:blur(.6cqw) saturate(1.2);text-shadow:0 .1cqw .3cqw rgba(0,0,0,.45);border-radius:1.4cqw;padding:2.4cqw 2.8cqw;display:flex;flex-direction:column;gap:1.6cqw;overflow:hidden}.svc .panel::before{content:'';position:absolute;left:0;top:0;bottom:0;width:.8cqw;background:linear-gradient(180deg,var(--acc),color-mix(in srgb,var(--acc) 55%,#000));box-shadow:0 0 1.2cqw var(--acc)}.svc .head{font-weight:800;line-height:1.15;letter-spacing:-.02cqw;text-wrap:balance}.svc .vig{position:absolute;inset:0;pointer-events:none;background:radial-gradient(ellipse at 50% 48%,transparent 58%,rgba(0,0,0,.34) 100%)}.svc .body{flex:1;overflow:hidden;line-height:1.38;font-weight:600;scroll-behavior:smooth}.svc .body span{opacity:.5;transition:opacity .15s,color .15s}.svc .body span.said{opacity:1}.svc .body span.now{opacity:1;color:var(--acc)}.svc .fade{animation:svcIn .6s cubic-bezier(.2,.8,.2,1)}@keyframes svcIn{from{opacity:0;transform:translateY(1.2cqw)}to{opacity:1;transform:none}}.svc .foot{position:absolute;left:0;right:0;bottom:0;height:3.4cqw;display:flex;align-items:center;gap:1.4cqw;padding:0 3cqw;font-size:1.45cqw;font-weight:700;color:#1a1a1a;box-shadow:0 -.4cqw 1.4cqw rgba(0,0,0,.28)}.svc.s3d>svg{border-radius:1cqw;overflow:hidden;will-change:transform}.svc.s3d>.vig{display:none}.s3d .panel.nizky{top:auto;max-height:27cqw;padding:1.5cqw 2.2cqw 1.6cqw 2.6cqw;gap:.9cqw}.s3d .panel.nizky .head{font-size:2.45cqw;line-height:1.2}.s3d .panel.nizky .body{font-size:2.05cqw;line-height:1.42;flex:none;height:10.35cqw}.s3d .panel.nizky .body:empty{display:none}.svc .panel:has(.head:empty){visibility:hidden}.svc .panel .body span{display:inline!important;padding:0;margin:0}.s3d .panel.nizky .body::after{content:'';display:block;height:6.9cqw}.s3d .panel.nizky .body:empty::after{display:none}.svc.s3d .panel{background:rgba(255,255,255,.93)!important;-webkit-backdrop-filter:none;backdrop-filter:none;box-shadow:0 .8cqw 2.4cqw rgba(18,48,92,.28)}.svc .stul{position:absolute;left:-4cqw;width:42cqw;top:71.5%;bottom:0;border-radius:50%/0 0 0 0;border-top:1.1cqw solid #fff;border-top-right-radius:9cqw 5cqw;background:linear-gradient(#3f74cf,#2457b8 40%,#1c469a);box-shadow:0 -.3cqw 1.2cqw rgba(18,48,92,.25)}.svc .foot .lab{background:#1a1a1a;color:var(--acc);padding:.2cqw .8cqw;border-radius:.4cqw}.svc .foot .src{flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.svc .dots{display:flex;gap:.5cqw}.svc .dots i{width:.9cqw;height:.9cqw;border-radius:50%;background:rgba(0,0,0,.25)}.svc .dots i.on{background:#1a1a1a}.svc-root:fullscreen{width:100%!important;height:100%!important;aspect-ratio:auto!important;border-radius:0!important;background:#000}.svc-root.svc-max{position:fixed!important;inset:0!important;width:100vw!important;height:100vh!important;aspect-ratio:auto!important;z-index:2147483000;background:#000;border-radius:0!important}.svc .fs{position:absolute;right:1.2cqw;bottom:4.4cqw;width:4cqw;height:4cqw;min-width:32px;min-height:32px;border:0;border-radius:.7cqw;background:rgba(0,0,0,.5);color:#fff;font-size:max(15px,2cqw);line-height:1;cursor:pointer;z-index:5;display:flex;align-items:center;justify-content:center;padding:0}.svc .fs:hover{background:rgba(0,0,0,.75)}.svc .fs.snd{right:6.2cqw}.svc .badge.ai{font-size:1.05cqw;padding:.2cqw .65cqw;background:rgba(0,0,0,.32);color:#fff;font-weight:700;letter-spacing:.08cqw;opacity:.8}.svc .logo{display:flex;align-items:center;gap:.6cqw;font-weight:900;font-size:1.75cqw;letter-spacing:.05cqw;opacity:.95;text-shadow:0 .1cqw .4cqw rgba(0,0,0,.5);white-space:nowrap}.svc .logo svg{width:3.6cqw;height:3.6cqw;filter:drop-shadow(0 .1cqw .3cqw rgba(0,0,0,.4))}.svc .bmp{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1.4cqw;text-align:center;color:#fff;padding-bottom:4cqw}.svc .bmp-logo{display:flex;align-items:center;gap:1.4cqw;font-weight:900;font-size:4.2cqw;animation:bIn .9s cubic-bezier(.2,1.4,.4,1) both;text-shadow:0 .2cqw .8cqw rgba(0,0,0,.4)}.svc .bmp-logo svg{width:9cqw;height:9cqw;filter:drop-shadow(0 .3cqw .8cqw rgba(0,0,0,.4))}.svc .bmp-title{font-weight:900;font-size:6.2cqw;letter-spacing:.35cqw;text-transform:uppercase;animation:bSlide .8s .25s both;text-shadow:0 .3cqw 1cqw rgba(0,0,0,.35)}.svc .bmp-title.flash{animation:bSlide .8s .25s both,bFlash .7s 1s steps(2) infinite}.svc .bmp-sub{font-size:2.3cqw;font-weight:600;opacity:.92;animation:bSlide .8s .45s both;max-width:80cqw}.svc .bmp-timer{font-size:7cqw;font-weight:900;font-variant-numeric:tabular-nums;letter-spacing:.2cqw;animation:bSlide .8s .55s both;text-shadow:0 .3cqw 1cqw rgba(0,0,0,.35)}.svc .bmp-tick{position:absolute;left:0;right:0;bottom:0;height:5cqw;background:rgba(0,0,0,.38);overflow:hidden;white-space:nowrap;display:flex;align-items:center;font-weight:800;font-size:1.9cqw;color:#fff}.svc .bmp-tick span{display:inline-block;padding-left:100%;animation:bTick 14s linear infinite}@keyframes bIn{from{transform:scale(.3) rotate(-14deg);opacity:0}to{transform:none;opacity:1}}@keyframes bSlide{from{transform:translateX(-8cqw);opacity:0}to{transform:none;opacity:1}}@keyframes bTick{from{transform:translateX(0)}to{transform:translateX(-100%)}}@keyframes bFlash{50%{opacity:.25}}.svc .prog{position:absolute;left:0;bottom:3.4cqw;height:.35cqw;background:var(--acc);width:0;z-index:4}.svc .tk{position:absolute;left:0;right:0;bottom:3.4cqw;height:3.4cqw;background:#ffd21f;color:#111;display:flex;align-items:center;overflow:hidden;font-weight:800;font-size:1.65cqw;z-index:3;box-shadow:0 -.15cqw .5cqw rgba(0,0,0,.25)}.svc .tk b,.svc .brk b{flex:none;height:100%;display:flex;align-items:center;padding:0 1.3cqw;letter-spacing:.12cqw}.svc .tk b{background:#111;color:#ffd21f}.svc .run{flex:1;overflow:hidden;white-space:nowrap}.svc .run span{display:inline-block;padding-left:100%;animation:bTick 30s linear infinite}.svc .brk{position:absolute;left:0;right:0;height:5cqw;background:linear-gradient(#d4152f,#a70d22);color:#fff;display:flex;align-items:center;overflow:hidden;font-weight:900;font-size:2.35cqw;z-index:3;box-shadow:0 -.2cqw .9cqw rgba(0,0,0,.35);animation:brkIn .5s ease both}.svc .brk b{background:#fff;color:#c8102e;font-size:2cqw;animation:bFlash 1.1s steps(2) infinite}.svc .brk .txt{padding:0 1.6cqw;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;flex:1}@keyframes brkIn{from{transform:translateY(100%)}to{transform:none}}.svc .live{position:absolute;left:3cqw;top:5.3cqw;display:flex;gap:.7cqw;font-size:1.2cqw;font-weight:800;z-index:3}.svc .live span{background:rgba(0,0,0,.58);color:#fff;padding:.3cqw .8cqw;border-radius:2cqw;white-space:nowrap;font-variant-numeric:tabular-nums}.svc .live .dot{color:#ff4d4d}.svc .live .bud i{display:inline-block;width:6cqw;height:.7cqw;border-radius:.4cqw;background:rgba(255,255,255,.25);margin:0 .4cqw;vertical-align:middle;overflow:hidden}.svc .live .bud i u{display:block;height:100%;background:#4ade80;transition:width 1s}.svc .live .up{color:#4ade80}.svc .host{position:absolute;left:3cqw;background:rgba(255,255,255,.93);color:#111;border-left:.6cqw solid var(--acc);padding:.45cqw 1.2cqw;font-weight:800;font-size:1.55cqw;z-index:2;border-radius:0 .5cqw .5cqw 0;animation:bSlide .6s .3s both}.svc .host.gone{animation:none;opacity:0;transform:translateX(-2cqw);transition:opacity .6s,transform .6s}.svc .aitag{position:absolute;left:3cqw;z-index:2;background:rgba(15,23,42,.78);color:#fff;font-weight:800;font-size:1.25cqw;letter-spacing:.08cqw;padding:.35cqw .8cqw;border-radius:.45cqw;transition:opacity .6s}.svc .aitag.hid{opacity:0}.svc .host i{display:block;font-style:normal;font-weight:600;font-size:1.1cqw;color:#555}.svc .cb{position:absolute;left:36.5cqw;top:8cqw;width:31cqw;height:31cqw;border-radius:.6cqw;overflow:hidden;box-shadow:0 .5cqw 2cqw rgba(0,0,0,.35);z-index:2;border:.35cqw solid #3a2a1a;box-sizing:content-box}.svc .cb .sqs{position:absolute;inset:0;display:grid;grid-template-columns:repeat(8,1fr);grid-template-rows:repeat(8,1fr)}.svc .cb .sqs i{position:relative;font-style:normal}.svc .cb .sqs i b{position:absolute;left:.25cqw;bottom:.05cqw;font-size:.9cqw;font-weight:700;opacity:.65}.svc .cb .pc{position:absolute;width:12.5%;height:12.5%;display:flex;align-items:center;justify-content:center;font-size:3.3cqw;line-height:1;transition:left .75s cubic-bezier(.4,.1,.2,1),top .75s cubic-bezier(.4,.1,.2,1),opacity .3s;font-family:'DejaVu Sans','Segoe UI Symbol','Noto Sans Symbols2','Apple Symbols',serif;z-index:2}.svc .cb .pc.w{color:#fbfbf7;-webkit-text-stroke:.14cqw #1a1a1a;text-shadow:0 .15cqw .3cqw rgba(0,0,0,.4)}.svc .cb .pc.b{color:#161616;-webkit-text-stroke:.05cqw #000;text-shadow:0 0 .25cqw rgba(255,255,255,.55)}.svc .cb .pc.mv{z-index:3}.svc .cb svg.arr{position:absolute;inset:0;width:100%;height:100%;z-index:4;pointer-events:none}.svc .rk{position:absolute;left:36.5cqw;top:8cqw;width:31cqw;border-radius:.8cqw;overflow:hidden;box-shadow:0 .5cqw 2cqw rgba(0,0,0,.35);z-index:2;background:#0b1730;color:#fff}.svc .rk .sb{display:grid;grid-template-columns:1fr auto 1fr;align-items:center;gap:.8cqw;padding:.7cqw 1cqw;font-weight:900}.svc .rk .sb .t{font-size:1.5cqw;line-height:1.15}.svc .rk .sb .t.a{text-align:right}.svc .rk .sb .sc{font-size:3.2cqw;line-height:1;background:#fff;color:#0b1730;border-radius:.5cqw;padding:.2cqw 1cqw;letter-spacing:.1cqw}.svc .rk .pr{text-align:center;font-size:1.25cqw;font-weight:700;opacity:.85;padding:0 0 .4cqw}.svc .rk svg{display:block;width:100%;height:auto}.svc .rk .gl{position:absolute;left:0;right:0;top:46%;text-align:center;font-size:4.2cqw;font-weight:900;color:#fff;text-shadow:0 .2cqw .8cqw #000;opacity:0;transition:opacity .25s;letter-spacing:.3cqw}.svc .rk .pk{transition:cx 1.1s cubic-bezier(.3,.1,.2,1),cy 1.1s cubic-bezier(.3,.1,.2,1)}.svc .rkcap{position:absolute;left:36.5cqw;top:30.6cqw;width:31.7cqw;text-align:center;font-weight:900;font-size:1.7cqw;z-index:2;background:rgba(15,20,35,.82);color:#fff;border-radius:.6cqw;padding:.35cqw .6cqw;box-sizing:border-box}.svc .cbop{position:absolute;left:36.5cqw;top:4.4cqw;width:31.7cqw;min-height:3cqw;box-sizing:border-box;display:flex;align-items:center;justify-content:center;text-align:center;font-weight:800;font-size:1.22cqw;line-height:1.15;z-index:2;background:linear-gradient(90deg,#7a5230,#a8793f);color:#fff7e0;border-radius:.6cqw .6cqw 0 0;padding:.3cqw 1cqw;box-shadow:0 .3cqw 1cqw rgba(0,0,0,.3);border:.2cqw solid #4a2f17;text-shadow:0 .1cqw .2cqw rgba(0,0,0,.5)}.svc .cbcap{position:absolute;left:36.5cqw;top:39.9cqw;width:31.7cqw;text-align:center;font-weight:900;font-size:1.9cqw;z-index:2;background:rgba(15,20,35,.82);color:#fff;border-radius:.6cqw;padding:.35cqw 0;letter-spacing:.05cqw}"),
        document.head.appendChild(t));
    }
  }
  function i(t, e, i) {
    var a = document.createElementNS("http://www.w3.org/2000/svg", t);
    for (var r in e) a.setAttribute(r, e[r]);
    return (i && i.appendChild(a), a);
  }
  function a(t, e, i) {
    var a = document.createElement("div");
    return (t && (a.className = t), null != i && (a.textContent = i), e && e.appendChild(a), a);
  }
  function r(t) {
    var e = 2166136261;
    t = String(t || "");
    for (var i = 0; i < t.length; i++) ((e ^= t.charCodeAt(i)), (e = Math.imul(e, 16777619)));
    return e >>> 0;
  }
  function o(t) {
    var e = t >>> 0 || 1;
    return function () {
      return ((e ^= e << 13), (e >>>= 0), (e ^= e >>> 17), (e ^= e << 5), ((e >>>= 0) % 1e5) / 1e5);
    };
  }
  function n(t, e, a, r) {
    var o = i("linearGradient", { id: a + "sky", x1: 0, y1: 0, x2: 0, y2: 1 }, e);
    (r.forEach(function (t, e) {
      i("stop", { offset: e / (r.length - 1), "stop-color": t }, o);
    }),
      i("rect", { width: 1600, height: 900, fill: "url(#" + a + "sky)" }, t));
  }
  function l(t, e) {
    return "storm" === e
      ? t
        ? ["#5b6b80", "#9aa8b8", "#dfe3e8"]
        : ["#10141f", "#2a3140", "#4a4f5e"]
      : t
        ? ["#8fbfe8", "#d6e8f6", "#f3efe6"]
        : ["#141b38", "#3b3a63", "#a4627a"];
  }
  function c(t, e, a, r, o, n) {
    for (var l = i("g", { opacity: n ? 0.9 : e ? 0.85 : 0.22 }, t), c = [], s = 0; s < a; s++) {
      var f = i("g", {}, l),
        d = 0.6 + 1 * o(),
        h = n ? "#6b7383" : "#fff";
      ([
        [0, 0, 70],
        [60, -22, 55],
        [125, 0, 62],
        [62, 16, 68],
      ].forEach(function (t) {
        i("ellipse", { cx: t[0] * d, cy: t[1] * d, rx: t[2] * d, ry: t[2] * d * 0.55, fill: h }, f);
      }),
        c.push({ g: f, x: 1800 * o() - 100, y: r + 120 * o(), v: 5 + 12 * o() }));
    }
    return function (t) {
      c.forEach(function (e) {
        var i = ((e.x + e.v * t) % 1950) - 200;
        e.g.setAttribute("transform", "translate(" + i.toFixed(1) + " " + e.y.toFixed(1) + ")");
      });
    };
  }
  function s(t, e, a, r, o, n) {
    for (var l = [], c = 0; c < 10; c++) {
      var s = (n || -Math.PI / 2) + (c * Math.PI) / 5,
        f = c % 2 ? 0.4 * r : r;
      l.push((e + f * Math.cos(s)).toFixed(1) + "," + (a + f * Math.sin(s)).toFixed(1));
    }
    return i("polygon", { points: l.join(" "), fill: o }, t);
  }
  var f = {
    DE: ["h", ["#000", "#dd0000", "#ffce00"]],
    RU: ["h", ["#fff", "#0039a6", "#d52b1e"]],
    AT: ["h", ["#c8102e", "#fff", "#c8102e"]],
    HU: ["h", ["#ce2939", "#fff", "#477050"]],
    NL: ["h", ["#ae1c28", "#fff", "#21468b"]],
    SK: ["sk", ["#fff", "#0b4ea2", "#ee1c25"]],
    UA: ["h", ["#0057b7", "#ffd700"]],
    PL: ["h", ["#fff", "#dc143c"]],
    ES: ["es", ["#aa151b", "#f1bf00", "#aa151b"]],
    FR: ["v", ["#0055a4", "#fff", "#ef4135"]],
    IT: ["v", ["#009246", "#fff", "#ce2b37"]],
    BE: ["v", ["#000", "#fdda24", "#ef3340"]],
    IE: ["v", ["#169b62", "#fff", "#ff883e"]],
    IR: ["h", ["#239f40", "#fff", "#da0000"]],
    LT: ["h", ["#fdb913", "#006a44", "#c1272d"]],
    EE: ["h", ["#0072ce", "#000", "#fff"]],
    BG: ["h", ["#fff", "#00966e", "#d62612"]],
    RO: ["v", ["#002b7f", "#fcd116", "#ce1126"]],
    JP: ["jp"],
    CN: ["cn"],
    EU: ["eu"],
    US: ["us"],
    GB: ["gb"],
    IL: ["il"],
    CZ: ["cz"],
    SE: ["nordic", ["#006aa7", "#fecc00"]],
    FI: ["nordic", ["#fff", "#002f6c"]],
    DK: ["nordic", ["#c8102e", "#fff"]],
    NO: ["nordic2", ["#ba0c2f", "#fff", "#00205b"]],
  };
  function d(t, e, a, r) {
    var o = f[e] || f.EU,
      n = o[0],
      l = o[1];
    function c(e, a, r, o, n) {
      return i("rect", { x: e, y: a, width: r, height: o, fill: n }, t);
    }
    if ("h" === n || "sk" === n)
      l.forEach(function (t, e) {
        c(0, (e * r) / l.length, a, r / l.length + 1, t);
      });
    else if ("v" === n)
      l.forEach(function (t, e) {
        c((e * a) / l.length, 0, a / l.length + 1, r, t);
      });
    else if ("es" === n) (c(0, 0, a, r, l[0]), c(0, r / 4, a, r / 2, l[1]));
    else if ("jp" === n)
      (c(0, 0, a, r, "#fff"), i("circle", { cx: a / 2, cy: r / 2, r: 0.3 * r, fill: "#bc002d" }, t));
    else if ("cn" === n)
      (c(0, 0, a, r, "#de2910"),
        s(t, 0.167 * a, 0.25 * r, 0.15 * r, "#ffde00"),
        [
          [0.333, 0.1],
          [0.4, 0.2],
          [0.4, 0.35],
          [0.333, 0.45],
        ].forEach(function (e) {
          s(t, a * e[0], r * e[1], 0.05 * r, "#ffde00");
        }));
    else if ("eu" === n) {
      c(0, 0, a, r, "#003399");
      for (var d = 0; d < 12; d++) {
        var h = (d * Math.PI) / 6;
        s(t, a / 2 + (Math.cos(h) * r) / 3, r / 2 + (Math.sin(h) * r) / 3, r / 18, "#ffcc00");
      }
    } else if ("us" === n) {
      for (var p = 0; p < 13; p++) c(0, (p * r) / 13, a, r / 13 + 1, p % 2 ? "#fff" : "#b22234");
      var u = 0.4 * a,
        v = (7 * r) / 13;
      c(0, 0, u, v, "#3c3b6e");
      for (var y = 0; y < 9; y++)
        for (var b = y % 2 ? 5 : 6, m = 0; m < b; m++)
          s(t, (u * ((y % 2 ? 2 : 1) + 2 * m)) / 12, (v * (y + 1)) / 10, 0.022 * r, "#fff");
    } else if ("gb" === n)
      (c(0, 0, a, r, "#012169"),
        i(
          "path",
          { d: "M0 0 L" + a + " " + r + " M" + a + " 0 L0 " + r, stroke: "#fff", "stroke-width": 0.2 * r },
          t,
        ),
        i(
          "path",
          {
            d: "M0 0 L" + a + " " + r + " M" + a + " 0 L0 " + r,
            stroke: "#c8102e",
            "stroke-width": 0.066 * r,
          },
          t,
        ),
        c(0, r / 3, a, r / 3, "#fff"),
        c(a / 2 - r / 6, 0, r / 3, r, "#fff"),
        c(0, 0.4 * r, a, 0.2 * r, "#c8102e"),
        c(a / 2 - 0.1 * r, 0, 0.2 * r, r, "#c8102e"));
    else if ("il" === n) {
      (c(0, 0, a, r, "#fff"), c(0, 0.1 * r, a, 0.15 * r, "#0038b8"), c(0, 0.75 * r, a, 0.15 * r, "#0038b8"));
      var g = 0.2 * r,
        k = a / 2,
        x = r / 2,
        w = function (t) {
          for (var e = [], i = 0; i < 3; i++) {
            var a = t + (2 * i * Math.PI) / 3;
            e.push((k + g * Math.cos(a)).toFixed(1) + "," + (x + g * Math.sin(a)).toFixed(1));
          }
          return e.join(" ");
        };
      (i(
        "polygon",
        { points: w(-Math.PI / 2), fill: "none", stroke: "#0038b8", "stroke-width": 0.03 * r },
        t,
      ),
        i(
          "polygon",
          { points: w(Math.PI / 2), fill: "none", stroke: "#0038b8", "stroke-width": 0.03 * r },
          t,
        ));
    } else
      "cz" === n
        ? (c(0, 0, a, r / 2, "#fff"),
          c(0, r / 2, a, r / 2, "#d7141a"),
          i("polygon", { points: "0,0 " + a / 2 + "," + r / 2 + " 0," + r, fill: "#11457e" }, t))
        : ("nordic" !== n && "nordic2" !== n) ||
          (c(0, 0, a, r, l[0]),
          c(0.3 * a, 0, 0.2 * r, r, l[1]),
          c(0, 0.4 * r, a, 0.2 * r, l[1]),
          "nordic2" === n && (c(0.3 * a + 0.05 * r, 0, 0.1 * r, r, l[2]), c(0, 0.45 * r, a, 0.1 * r, l[2])));
    if ("sk" === n) {
      var M = 0.27 * a,
        L = 0.5 * r,
        q = 0.42 * r;
      (i(
        "path",
        {
          d:
            "M" +
            (M - q / 2) +
            " " +
            (L - q / 2) +
            " L" +
            (M + q / 2) +
            " " +
            (L - q / 2) +
            " L" +
            (M + q / 2) +
            " " +
            (L + 0.1 * q) +
            " Q" +
            (M + q / 2) +
            " " +
            (L + 0.55 * q) +
            " " +
            M +
            " " +
            (L + 0.62 * q) +
            " Q" +
            (M - q / 2) +
            " " +
            (L + 0.55 * q) +
            " " +
            (M - q / 2) +
            " " +
            (L + 0.1 * q) +
            "Z",
          fill: "#ee1c25",
          stroke: "#fff",
          "stroke-width": 0.015 * r,
        },
        t,
      ),
        i("rect", { x: M - 0.05 * q, y: L - 0.38 * q, width: 0.1 * q, height: 0.62 * q, fill: "#fff" }, t),
        i("rect", { x: M - 0.22 * q, y: L - 0.24 * q, width: 0.44 * q, height: 0.08 * q, fill: "#fff" }, t),
        i("rect", { x: M - 0.3 * q, y: L - 0.06 * q, width: 0.6 * q, height: 0.09 * q, fill: "#fff" }, t),
        i(
          "path",
          {
            d:
              "M" +
              (M - 0.42 * q) +
              " " +
              (L + 0.4 * q) +
              " Q" +
              (M - 0.2 * q) +
              " " +
              (L + 0.15 * q) +
              " " +
              M +
              " " +
              (L + 0.3 * q) +
              " Q" +
              (M + 0.2 * q) +
              " " +
              (L + 0.15 * q) +
              " " +
              (M + 0.42 * q) +
              " " +
              (L + 0.4 * q) +
              " L" +
              M +
              " " +
              (L + 0.6 * q) +
              "Z",
            fill: "#0b4ea2",
          },
          t,
        ));
    }
  }
  /* 2.87: podklady k tématům = 3D miniatury z Blenderu (assets/podklady, vyroba/podklady/sada.py), dva záběry na téma.
     Téma určuje scene.pod (NTV_SOUV), jinak starší název scény. Když se obraz nenačte, zůstane kreslená scéna. */
  var ZN3 = {};
  var PODKLADY = { nemocnice: "nemocnice", ekonomika: "ekonomika", kultura: "divadlo", sport: "sport", skola: "skola", park: "priroda", soud: "soud", silnice: "doprava", ulice: "mesto", hrad: "politika", vlajka: "svet", studio: "svet" },
    podPoradi = 0;
  /* 2.87: podoba 3D studia podle názvu pořadu */
  function stylStudia(n) {
    n = String(n || "");
    return /sport|hokej|liga|fotbal/i.test(n) ? "sport" : /počas|výstrah/i.test(n) ? "pocasi" : /region|kraj|příroda|obc/i.test(n) ? "region" : /kultur|film|knih|v tento den|histor|show|hudb|partie|šach/i.test(n) ? "kultura" : "zpravy";
  }
  function podNazev(n) {
    var u = n.scene || {}, m = new Date().getMonth();
    if (n.board || n.rink || n.klip) return "";
    return u.pod || ("hory" === u.id ? (u.storm ? "bourka" : m < 2 || m > 10 ? "zima" : "slunce") : PODKLADY[u.id] || "");
  }
  function h(t, e, a) {
    var pod = podNazev(a), v = { update: function () {} };
    if (!pod) return h0(t, e, a);
    var koren = ((document.querySelector('script[src*="svgplayer"]') || {}).src || "assets/").replace(/[^\/]*$/, "") + "podklady/" + pod + "-",
      b = i("g", {}, t),
      prvni = podPoradi++ % 2,
      nac = [0, 0],
      O = [0, 1].map(function (k) {
        var z = i("image", { x: 0, y: 0, width: 1600, height: 900, preserveAspectRatio: "xMidYMid slice", opacity: k ? 0 : 1 }, b);
        (z.addEventListener("load", function () { nac[k] = 1; }),
          z.addEventListener("error", function () {
            nac[k] = -1;
            if (k || !b.parentNode) return;
            var d = h0(t, e, a);
            (t.insertBefore(t.lastChild, b), b.remove());
            v.update = d.update;
          }),
          z.setAttribute("href", koren + ((prvni + k) % 2 ? 2 : 1) + ".webp"));
        return z;
      });
    var DELKA = 11, PROLNUTI = 1.2;
    v.update = function (c) {
      if (nac[0] < 0) return;
      var kolo = Math.floor(c / DELKA), f = c - kolo * DELKA, ted = nac[1] > 0 ? kolo % 2 : 0, pl = nac[1] > 0 && kolo ? Math.min(1, f / PROLNUTI) : 1;
      pl = pl * pl * (3 - 2 * pl);
      (O[1].setAttribute("opacity", (ted ? pl : 1 - pl).toFixed(3)),
        O.forEach(function (z, k) {
          var q = (k === ted ? f : f + DELKA) / (2 * DELKA), m = 1.03 + 0.07 * q, sm = k ? 1 : -1;
          z.setAttribute("transform", "translate(" + (800 - 800 * m + sm * 24 * (q - 0.5)).toFixed(2) + " " + (450 - 450 * m - 8 * q).toFixed(2) + ") scale(" + m.toFixed(4) + ")");
        }));
    };
    return { update: function (c) { v.update(c); } };
  }
  function h0(t, e, a) {
    var s,
      f = t.querySelector("defs"),
      h = "b" + Math.random().toString(36).slice(2),
      p = !!e.ink,
      u = a.scene || {},
      v = u.id || "ulice",
      y = o(r((a.brand || "") + v + (u.country || ""))),
      b = i("g", {}, t);
    if ("hrad" === v)
      s = (function (t, e, a, r, o) {
        n(t, e, a, l(r));
        var s = c(t, r, 5, 50, o);
        (i(
          "path",
          {
            d: "M0 520 C300 470 600 430 900 440 C1200 450 1400 420 1600 430 L1600 900 L0 900Z",
            fill: r ? "#9cb592" : "#2c3a3a",
          },
          t,
        ),
          i(
            "path",
            {
              d: "M300 610 C560 470 880 425 1180 428 C1400 430 1520 465 1600 495 L1600 900 L300 900Z",
              fill: r ? "#6f8f62" : "#223029",
            },
            t,
          ));
        var f = r ? "#ece4d2" : "#5a5468",
          d = r ? "#5f7f6f" : "#2e3b44",
          h = r ? "#4a5466" : "#ffd98a";
        (i("rect", { x: 600, y: 352, width: 900, height: 92, fill: f }, t),
          i("rect", { x: 600, y: 338, width: 900, height: 16, fill: d }, t));
        for (var p = 615; p < 1490; p += 26)
          for (var u = 366; u < 432; u += 24)
            i(
              "rect",
              {
                x: p,
                y: u,
                width: 10,
                height: 14,
                fill: !r && o() < 0.5 ? "#ffd98a" : r ? "#4a5466" : "#2a2a3a",
              },
              t,
            );
        (i("rect", { x: 920, y: 250, width: 280, height: 112, fill: f }, t),
          i("path", { d: "M908 252 L1060 200 L1212 252Z", fill: d }, t),
          i("rect", { x: 1210, y: 150, width: 72, height: 205, fill: f }, t),
          i("path", { d: "M1204 152 L1246 66 L1288 152Z", fill: d }, t),
          [888, 940].forEach(function (e) {
            (i("rect", { x: e, y: 150, width: 34, height: 212, fill: f }, t),
              i(
                "path",
                { d: "M" + (e - 4) + " 152 L" + (e + 17) + " 36 L" + (e + 38) + " 152Z", fill: d },
                t,
              ));
          }));
        for (var v = 0; v < 6; v++)
          i(
            "path",
            { d: "M" + (942 + 45 * v) + " 340 l0 -50 q12 -18 24 0 l0 50z", fill: h, opacity: 0.8 },
            t,
          );
        i("rect", { x: 0, y: 700, width: 1600, height: 200, fill: r ? "#6c9fc4" : "#1d2a48" }, t);
        for (var y = i("g", { opacity: 0.35 }, t), b = [], m = 0; m < 26; m++)
          b.push({
            e: i(
              "rect",
              { x: 0, y: 768 + 120 * o(), width: 40 + 80 * o(), height: 3, rx: 1.5, fill: "#fff" },
              y,
            ),
            x: 1600 * o(),
            v: 10 + 20 * o(),
          });
        var g = r ? "#a89a84" : "#4b4452";
        i("rect", { x: 0, y: 650, width: 1600, height: 26, fill: g }, t);
        for (var k = -100; k < 1700; k += 200)
          i(
            "path",
            {
              d:
                "M" +
                k +
                " 676 L" +
                k +
                " 770 Q" +
                (k + 100) +
                " 690 " +
                (k + 200) +
                " 770 L" +
                (k + 200) +
                " 676Z",
              fill: g,
            },
            t,
          );
        for (var x = 60; x < 1600; x += 200)
          (i("rect", { x: x - 5, y: 614, width: 10, height: 38, fill: r ? "#3d3a37" : "#15131c" }, t),
            i("circle", { cx: x, cy: 608, r: 8, fill: r ? "#3d3a37" : "#15131c" }, t));
        if (!r)
          for (var w = 160; w < 1600; w += 200)
            (i("circle", { cx: w, cy: 628, r: 16, fill: "#ffd98a", opacity: 0.35 }, t),
              i("circle", { cx: w, cy: 628, r: 4, fill: "#fff3c4" }, t));
        return function (t) {
          (s(t),
            b.forEach(function (e) {
              e.e.setAttribute("x", (((e.x + e.v * t) % 1700) - 100).toFixed(1));
            }));
        };
      })(b, f, h, p, y);
    else if ("vlajka" === v)
      s = (function (t, e, a, r, o, l) {
        n(t, e, a, r ? ["#bcd6ee", "#e3eef8", "#f4f1ea"] : ["#141b38", "#2d3358", "#5a4a6a"]);
        var s = c(t, r, 4, 40, o);
        i("rect", { x: 0, y: 760, width: 1600, height: 140, fill: r ? "#cfd6df" : "#262b3d" }, t);
        var f = 600,
          h = 110,
          p = 900;
        (i("rect", { x: 586, y: 60, width: 12, height: 840, fill: "#8a8f98" }, t),
          i("circle", { cx: 592, cy: 56, r: 12, fill: "#d4af37" }, t));
        var u = a + "fc",
          v = i("clipPath", { id: u }, e),
          y = function (t) {
            for (var e = [], i = [], a = 0; a <= 20; a++) {
              var r = a / 20,
                o = 16 * Math.sin(6 * r + t) * r;
              (e.push((f + r * p).toFixed(1) + "," + (h + o).toFixed(1)),
                i.unshift((f + r * p).toFixed(1) + "," + (710 + o).toFixed(1)));
            }
            return e.concat(i).join(" ");
          },
          b = i("polygon", { points: y(0) }, v),
          m = i("g", { "clip-path": "url(#" + u + ")" }, t),
          g = i("g", {}, m),
          k = i("g", { transform: "translate(600 110)" }, g);
        d(k, l, p, 600);
        var x = [],
          w = i("linearGradient", { id: a + "fb", x1: 0, y1: 0, x2: 1, y2: 0 }, e);
        [
          ["0", "#000", 0],
          ["0.3", "#000", 0.22],
          ["0.55", "#fff", 0.16],
          ["1", "#000", 0],
        ].forEach(function (t) {
          i("stop", { offset: t[0], "stop-color": t[1], "stop-opacity": t[2] }, w);
        });
        for (var M = 0; M < 6; M++)
          x.push(i("rect", { x: 0, y: 70, width: 300, height: 680, fill: "url(#" + a + "fb)" }, m));
        return function (t) {
          s(t);
          var e = 2.4 * -t;
          (b.setAttribute("points", y(e)),
            k.setAttribute("transform", "translate(600 " + (h + 5 * Math.sin(e + 3)).toFixed(1) + ")"),
            x.forEach(function (e, i) {
              e.setAttribute("x", (300 + (((i * p) / 3 + 140 * t) % (2 * p))).toFixed(1));
            }));
        };
      })(b, f, h, p, y, u.country || "EU");
    else if ("hory" === v)
      s = (function (t, e, a, r, o, s) {
        n(t, e, a, l(r, s ? "storm" : ""));
        var f = c(t, r, s ? 8 : 4, 30, o, s);
        function d(e, a, n, l, c, s) {
          for (var f = "M0 900 L0 " + e, d = [], h = 1600 / n, p = 0; p <= n; p++) {
            var u = p * h + (h / 2) * (o() - 0.5),
              v = e - a * (0.45 + 0.55 * o());
            ((f += " L" + u.toFixed(0) + " " + v.toFixed(0)),
              d.push([u, v]),
              s && (f += " L" + (u + 0.5 * h).toFixed(0) + " " + (e - 0.15 * a * o()).toFixed(0)));
          }
          (i("path", { d: (f += " L1600 900Z"), fill: l }, t),
            c &&
              d.forEach(function (e) {
                i(
                  "path",
                  {
                    d:
                      "M" +
                      (e[0] - 42) +
                      " " +
                      (e[1] + 58) +
                      " L" +
                      e[0] +
                      " " +
                      e[1] +
                      " L" +
                      (e[0] + 44) +
                      " " +
                      (e[1] + 60) +
                      " L" +
                      (e[0] + 18) +
                      " " +
                      (e[1] + 46) +
                      " L" +
                      (e[0] - 2) +
                      " " +
                      (e[1] + 64) +
                      " L" +
                      (e[0] - 20) +
                      " " +
                      (e[1] + 48) +
                      "Z",
                    fill: r ? "#fbfdff" : "#c9cfe0",
                  },
                  t,
                );
              }));
        }
        (d(470, 230, 6, r ? "#93a7c2" : "#2b3150", !0, !0),
          d(560, 190, 7, r ? "#6f8aa3" : "#22283f", !0, !0),
          d(690, 140, 9, r ? "#4f6b4d" : "#18221d", !0, !1));
        for (var h = i("g", {}, t), p = 0; p < 46; p++) {
          var u = 1600 * o(),
            v = 700 + 190 * o(),
            y = 60 + 70 * o();
          i(
            "path",
            {
              d:
                "M" +
                u +
                " " +
                (v - y) +
                " L" +
                (u - 0.28 * y) +
                " " +
                (v - 0.45 * y) +
                " L" +
                (u - 0.12 * y) +
                " " +
                (v - 0.45 * y) +
                " L" +
                (u - 0.34 * y) +
                " " +
                v +
                " L" +
                (u + 0.34 * y) +
                " " +
                v +
                " L" +
                (u + 0.12 * y) +
                " " +
                (v - 0.45 * y) +
                " L" +
                (u + 0.28 * y) +
                " " +
                (v - 0.45 * y) +
                "Z",
              fill: r ? (o() < 0.5 ? "#2f4f35" : "#3b5e3f") : "#0f1813",
            },
            h,
          );
        }
        for (var b = i("g", {}, t), m = [], g = 0; g < (s ? 70 : 40); g++)
          m.push({
            e: s
              ? i(
                  "line",
                  { x1: 0, y1: 0, x2: 70, y2: 6, stroke: "#fff", "stroke-opacity": 0.5, "stroke-width": 2 },
                  b,
                )
              : i("circle", { r: 2 + 2.5 * o(), fill: "#fff", opacity: 0.85 }, b),
            x: 1600 * o(),
            y: 900 * o(),
            v: s ? 500 + 400 * o() : 30 + 30 * o(),
            w: 6 * o(),
          });
        return function (t) {
          (f(t),
            m.forEach(function (e) {
              if (s) {
                var i = ((e.x + e.v * t) % 1800) - 100,
                  a = e.y + 20 * Math.sin(t + e.w);
                e.e.setAttribute("transform", "translate(" + i.toFixed(0) + " " + a.toFixed(0) + ")");
              } else {
                var r = ((e.y + e.v * t) % 920) - 10,
                  o = e.x + 25 * Math.sin(0.8 * t + e.w);
                (e.e.setAttribute("cx", o.toFixed(1)), e.e.setAttribute("cy", r.toFixed(1)));
              }
            }));
        };
      })(b, f, h, p, y, !!u.storm);
    else if ("silnice" === v)
      s = (function (t, e, a, r, o) {
        n(t, e, a, l(r));
        var s = c(t, r, 4, 40, o);
        i(
          "path",
          {
            d: "M0 470 C300 440 600 455 900 445 C1200 435 1400 455 1600 448 L1600 900 L0 900Z",
            fill: r ? "#8fb06f" : "#1f2a1c",
          },
          t,
        );
        for (var f = 0; f < 5; f++)
          i(
            "path",
            {
              d:
                "M" +
                (380 * f - 100) +
                " 900 L" +
                (870 + 15 * f) +
                " 470 L" +
                (900 + 15 * f) +
                " 470 L" +
                (380 * f + 200) +
                " 900Z",
              fill: f % 2 ? (r ? "#c9b45e" : "#2d2a17") : r ? "#7da35d" : "#1b2617",
              opacity: 0.7,
            },
            t,
          );
        for (var d = 0; d < 30; d++)
          i(
            "ellipse",
            {
              cx: 1600 * o(),
              cy: 440 + 20 * o(),
              rx: 14 + 18 * o(),
              ry: 12 + 10 * o(),
              fill: r ? "#4c6b3d" : "#121a10",
            },
            t,
          );
        (i("path", { d: "M180 900 L860 468 L940 468 L1520 900Z", fill: r ? "#5d6066" : "#24252c" }, t),
          i("path", { d: "M180 900 L860 468 M1520 900 L940 468", stroke: "#f2f2f2", "stroke-width": 5 }, t));
        for (var h = i("g", {}, t), p = [], u = 0; u < 9; u++)
          p.push({ e: i("polygon", { fill: "#f6f6f6" }, h), z: u / 9 });
        var v = i("g", { transform: "translate(1060 520) scale(1.05)" }, t);
        (i("ellipse", { cx: 110, cy: 178, rx: 300, ry: 22, fill: "#000", opacity: 0.25 }, v),
          i(
            "polygon",
            { points: "0,0 390,46 390,142 0,166", fill: "#e8eaee", stroke: "#9aa1ab", "stroke-width": 2 },
            v,
          ),
          i("polygon", { points: "20,108 370,124 370,134 20,124", fill: "#c0392b" }, v),
          i("polygon", { points: "-128,42 0,32 0,166 -128,172", fill: "#2f5d9a" }, v),
          i("polygon", { points: "-178,58 -128,42 -128,172 -178,176", fill: "#264d80" }, v),
          i("polygon", { points: "-172,66 -134,54 -134,104 -172,112", fill: r ? "#a9c4dc" : "#2a3a50" }, v),
          i("polygon", { points: "-110,52 -40,48 -40,92 -110,96", fill: r ? "#a9c4dc" : "#2a3a50" }, v),
          [
            [-70, 172, 26],
            [70, 166, 25],
            [300, 146, 21],
            [345, 144, 20],
          ].forEach(function (t) {
            (i("ellipse", { cx: t[0], cy: t[1], rx: 0.85 * t[2], ry: t[2], fill: "#111" }, v),
              i("ellipse", { cx: t[0], cy: t[1], rx: 0.35 * t[2], ry: 0.4 * t[2], fill: "#777" }, v));
          }));
        var y = [
            i("circle", { cx: -176, cy: 150, r: 9, fill: "#ffa21a" }, v),
            i("circle", { cx: 388, cy: 128, r: 8, fill: "#ffa21a" }, v),
          ],
          b = i("g", { transform: "translate(700 640)" }, t);
        (i("rect", { x: -70, y: -40, width: 140, height: 48, rx: 10, fill: "#f4f4f4" }, b),
          i("rect", { x: -70, y: -10, width: 140, height: 10, fill: "#1f6feb" }, b),
          i("path", { d: "M-48 -40 L-34 -68 L34 -68 L48 -40Z", fill: "#f4f4f4" }, b),
          i("path", { d: "M-40 -42 L-30 -62 L30 -62 L40 -42Z", fill: r ? "#a9c4dc" : "#2a3a50" }, b));
        var m = i("rect", { x: -26, y: -78, width: 22, height: 10, rx: 3, fill: "#2f7bff" }, b),
          g = i("rect", { x: 4, y: -78, width: 22, height: 10, rx: 3, fill: "#ff3344" }, b);
        [-46, 46].forEach(function (t) {
          i("ellipse", { cx: t, cy: 10, rx: 14, ry: 15, fill: "#111" }, b);
        });
        var k = i("circle", { cx: 700, cy: 565, r: 60, fill: "#2f7bff", opacity: 0.2 }, t);
        return (
          i(
            "polygon",
            {
              points: "900,700 940,770 860,770",
              fill: "#fff",
              stroke: "#e11",
              "stroke-width": 8,
              "stroke-linejoin": "round",
            },
            t,
          ),
          [
            [830, 735],
            [985, 745],
            [1040, 705],
          ].forEach(function (e) {
            (i(
              "path",
              {
                d:
                  "M" +
                  (e[0] - 14) +
                  " " +
                  e[1] +
                  " L" +
                  e[0] +
                  " " +
                  (e[1] - 46) +
                  " L" +
                  (e[0] + 14) +
                  " " +
                  e[1] +
                  "Z",
                fill: "#ff7a00",
              },
              t,
            ),
              i("rect", { x: e[0] - 8, y: e[1] - 28, width: 16, height: 7, fill: "#fff" }, t));
          }),
          function (t) {
            (s(t),
              p.forEach(function (e) {
                var i = (e.z + 0.25 * t) % 1,
                  a = i * i,
                  r = 470 + 430 * a,
                  o = 470 + 430 * Math.min(1, (i + 0.05) * (i + 0.05)),
                  n = 2 + 16 * a,
                  l = 2 + 16 * Math.min(1, (i + 0.05) * (i + 0.05)),
                  c = 900 + 0 * a;
                e.e.setAttribute(
                  "points",
                  c -
                    n / 2 +
                    "," +
                    r +
                    " " +
                    (c + n / 2) +
                    "," +
                    r +
                    " " +
                    (c + l / 2) +
                    "," +
                    o +
                    " " +
                    (c - l / 2) +
                    "," +
                    o,
                );
              }));
            var e = t % 0.8 < 0.4;
            y.forEach(function (t) {
              t.setAttribute("opacity", e ? 1 : 0.2);
            });
            var i = t % 0.5 < 0.25;
            (m.setAttribute("opacity", i ? 1 : 0.25),
              g.setAttribute("opacity", i ? 0.25 : 1),
              k.setAttribute("fill", i ? "#2f7bff" : "#ff3344"));
          }
        );
      })(b, f, h, p, y);
    else if ("nemocnice" === v)
      s = (function (t, e, a, r, o) {
        n(t, e, a, l(r));
        var s = c(t, r, 4, 40, o);
        (i("rect", { x: 0, y: 690, width: 1600, height: 210, fill: r ? "#c9ccd2" : "#2b2d36" }, t),
          i("rect", { x: 0, y: 690, width: 1600, height: 18, fill: r ? "#9ea3ab" : "#1e2028" }, t),
          i("rect", { x: 560, y: 170, width: 1e3, height: 530, fill: r ? "#f2f4f7" : "#3b4052" }, t),
          i("rect", { x: 380, y: 300, width: 220, height: 400, fill: r ? "#e3e7ec" : "#33384a" }, t));
        for (var f = 200; f < 640; f += 62)
          if ((i("rect", { x: 580, y: f, width: 960, height: 36, fill: r ? "#7fa7c9" : "#1e2a40" }, t), !r))
            for (var d = 590; d < 1530; d += 48)
              o() < 0.5 &&
                i("rect", { x: d, y: f + 4, width: 40, height: 28, fill: "#ffe7a8", opacity: 0.8 }, t);
        for (var h = 320; h < 680; h += 62)
          i("rect", { x: 395, y: h, width: 190, height: 34, fill: r ? "#7fa7c9" : "#1e2a40" }, t);
        (i("rect", { x: 900, y: 600, width: 300, height: 100, fill: r ? "#4a6a8a" : "#202c40" }, t),
          i("rect", { x: 870, y: 586, width: 360, height: 18, fill: r ? "#2d6aa8" : "#173a60" }, t),
          i("rect", { x: 610, y: 110, width: 90, height: 90, rx: 10, fill: "#1f5fbf" }, t),
          i(
            "path",
            {
              d: "M632 128 L632 182 M678 128 L678 182 M632 155 L678 155",
              stroke: "#fff",
              "stroke-width": 11,
            },
            t,
          ));
        var p = i("g", { transform: "translate(1080 700)" }, t);
        (i("ellipse", { cx: 0, cy: 6, rx: 230, ry: 14, fill: "#000", opacity: 0.25 }, p),
          i(
            "path",
            {
              d: "M-210 0 L-210 -150 Q-210 -165 -195 -165 L120 -165 L190 -95 L210 -80 L210 0Z",
              fill: "#fbfbfb",
              stroke: "#aaa",
              "stroke-width": 2,
            },
            p,
          ));
        for (var u = 0; u < 10; u++)
          i(
            "rect",
            { x: 42 * u - 210, y: -62, width: 42, height: 26, fill: u % 2 ? "#ffd200" : "#1f9a4a" },
            p,
          );
        (i("path", { d: "M128 -152 L180 -98 L128 -98Z", fill: r ? "#9fb9d3" : "#2a3a50" }, p),
          i("rect", { x: -150, y: -140, width: 70, height: 50, fill: r ? "#9fb9d3" : "#2a3a50" }, p),
          [-140, 140].forEach(function (t) {
            (i("circle", { cx: t, cy: 0, r: 30, fill: "#111" }, p),
              i("circle", { cx: t, cy: 0, r: 12, fill: "#888" }, p));
          }));
        var v = i("rect", { x: -40, y: -182, width: 34, height: 16, rx: 4, fill: "#2f7bff" }, p),
          y = i("rect", { x: 10, y: -182, width: 34, height: 16, rx: 4, fill: "#2f7bff" }, p);
        return (
          [
            [480, 700],
            [1560, 700],
          ].forEach(function (e) {
            (i("rect", { x: e[0] - 8, y: e[1] - 90, width: 16, height: 90, fill: "#6b4b33" }, t),
              i("circle", { cx: e[0], cy: e[1] - 120, r: 60, fill: r ? "#4f7f4a" : "#18261a" }, t));
          }),
          function (t) {
            s(t);
            var e = t % 0.6 < 0.3;
            (v.setAttribute("opacity", e ? 1 : 0.2), y.setAttribute("opacity", e ? 0.2 : 1));
          }
        );
      })(b, f, h, p, y);
    else if ("ekonomika" === v)
      s = (function (t, e, a, r, o) {
        n(t, e, a, r ? ["#9cc3e6", "#dbe9f5", "#eef2f6"] : ["#0d1530", "#1d2a55", "#3a3f6e"]);
        var l = c(t, r, 3, 40, o),
          s = i("linearGradient", { id: a + "gl", x1: 0, y1: 0, x2: 1, y2: 0 }, e);
        (i("stop", { offset: 0, "stop-color": r ? "#5d87b0" : "#1b2a4a" }, s),
          i("stop", { offset: 1, "stop-color": r ? "#a8c5e0" : "#2f4470" }, s));
        for (var f = 0; f < 1600;) {
          var d = 70 + 110 * o(),
            h = 220 + 420 * o();
          i(
            "rect",
            {
              x: f,
              y: 760 - h,
              width: d,
              height: h,
              fill: "url(#" + a + "gl)",
              stroke: r ? "#e8f0f8" : "#0b1225",
              "stroke-width": 2,
            },
            t,
          );
          for (var p = 780 - h; p < 750; p += 22)
            i(
              "line",
              {
                x1: f + 6,
                y1: p,
                x2: f + d - 6,
                y2: p,
                stroke: r ? "#fff" : "#ffe7a8",
                "stroke-opacity": r ? 0.35 : o() < 0.4 ? 0.6 : 0.1,
                "stroke-width": 3,
              },
              t,
            );
          f += d + 4;
        }
        i("rect", { x: 0, y: 760, width: 1600, height: 140, fill: r ? "#8c95a3" : "#141a2c" }, t);
        for (var u = i("g", { opacity: 0.9 }, t), v = [], y = 520, b = 0; b <= 24; b++)
          ((y += 60 * (o() - 0.42)), (y = Math.max(180, Math.min(620, y))), v.push([90 + 60 * b, y]));
        var m = v
          .map(function (t, e) {
            return (e ? "L" : "M") + t[0] + " " + t[1].toFixed(0);
          })
          .join(" ");
        i("path", { d: m + " L" + v[v.length - 1][0] + " 760 L90 760Z", fill: "#2fb67c", opacity: 0.12 }, u);
        var g = i(
          "path",
          {
            d: m,
            fill: "none",
            stroke: "#2fb67c",
            "stroke-width": 8,
            "stroke-linejoin": "round",
            "stroke-linecap": "round",
          },
          u,
        );
        g.setAttribute("stroke-dasharray", 3e3);
        var k = i("circle", { r: 12, fill: "#2fb67c", stroke: "#fff", "stroke-width": 4 }, u);
        return function (t) {
          l(t);
          var e = Math.min(1, (t % 14) / 9);
          g.setAttribute("stroke-dashoffset", (3e3 * (1 - e)).toFixed(0));
          var i = Math.min(v.length - 1, Math.floor(e * (v.length - 1)));
          (k.setAttribute("cx", v[i][0]), k.setAttribute("cy", v[i][1]));
        };
      })(b, f, h, p, y);
    else if ("kultura" === v)
      s = (function (t, e, a) {
        (i("rect", { width: 1600, height: 900, fill: "#120a12" }, t),
          i("path", { d: "M0 640 L1600 640 L1600 900 L0 900Z", fill: "#5a3a22" }, t));
        for (var r = 0; r < 16; r++)
          i(
            "line",
            {
              x1: 800 + 60 * (r - 8),
              y1: 640,
              x2: 800 + 160 * (r - 8),
              y2: 900,
              stroke: "#000",
              "stroke-opacity": 0.25,
              "stroke-width": 2,
            },
            t,
          );
        var o = i("linearGradient", { id: a + "cu", x1: 0, y1: 0, x2: 1, y2: 0, spreadMethod: "repeat" }, e);
        [
          ["0", "#5e0b17"],
          ["0.5", "#b3182c"],
          ["1", "#5e0b17"],
        ].forEach(function (t) {
          i("stop", { offset: t[0], "stop-color": t[1] }, o);
        });
        var n = i("pattern", { id: a + "cp", width: 70, height: 900, patternUnits: "userSpaceOnUse" }, e);
        (i("rect", { width: 70, height: 900, fill: "url(#" + a + "cu)" }, n),
          i("path", { d: "M0 0 L520 0 Q470 380 300 760 L0 760Z", fill: "url(#" + a + "cp)" }, t),
          i("path", { d: "M1600 0 L1080 0 Q1130 380 1300 760 L1600 760Z", fill: "url(#" + a + "cp)" }, t),
          i(
            "path",
            { d: "M0 0 L1600 0 L1600 110 Q1200 160 800 120 Q400 160 0 110Z", fill: "url(#" + a + "cp)" },
            t,
          ),
          i("rect", { x: 0, y: 0, width: 1600, height: 22, fill: "#c9a24a" }, t));
        var l = i("g", {}, t),
          c = [];
        [400, 800, 1200].forEach(function (t, e) {
          c.push({
            e: i("polygon", { points: "", fill: 1 === e ? "#fff6d0" : "#ffd8f0", opacity: 0.16 }, l),
            x: t,
            ph: 2 * e,
          });
        });
        for (var s = i("g", {}, t), f = 0; f < 3; f++)
          for (var d = -20; d < 1640; d += 46 + 6 * f) {
            var h = 840 + 30 * f;
            (i("circle", { cx: d + (f % 2) * 20, cy: h - 26, r: 15 + 2 * f, fill: "#05040a" }, s),
              i(
                "rect",
                {
                  x: d + (f % 2) * 20 - 20 - 2 * f,
                  y: h - 12,
                  width: 40 + 4 * f,
                  height: 60,
                  rx: 14,
                  fill: "#05040a",
                },
                s,
              ));
          }
        return function (t) {
          c.forEach(function (e) {
            var i = e.x + 120 * Math.sin(0.6 * t + e.ph);
            e.e.setAttribute(
              "points",
              e.x -
                20 +
                ",30 " +
                (e.x + 20) +
                ",30 " +
                (i + 170).toFixed(0) +
                ",700 " +
                (i - 170).toFixed(0) +
                ",700",
            );
          });
        };
      })(b, f, h);
    else if ("klip" === v) {
      var m = i("foreignObject", { x: 0, y: 0, width: 1600, height: 900 }, b),
        g = document.createElement("canvas");
      if (
        ((g.width = 960),
        (g.height = 540),
        (g.style.cssText = "width:100%;height:100%;display:block;background:#000"),
        m.appendChild(g),
        u.mount)
      )
        try {
          a.__klipH = u.mount(g);
        } catch (t) {}
      s = function () {};
    } else if ("sport" === v)
      s = (function (t, e, a, r, o) {
        n(t, e, a, r ? ["#7fb0e0", "#c9def2", "#e6eef6"] : ["#060a18", "#121a36", "#26305a"]);
        var l = i("g", {}, t);
        i("path", { d: "M0 250 L1600 250 L1600 560 L0 560Z", fill: r ? "#5a6170" : "#1a1e2c" }, l);
        for (
          var c = ["#e74c3c", "#3498db", "#f1c40f", "#ecf0f1", "#2ecc71", "#9b59b6", "#e67e22"],
            s = [],
            f = 270;
          f < 550;
          f += 18
        )
          for (var d = 6 + (f % 36 ? 9 : 0); d < 1600; d += 18)
            s.push(
              i("circle", { cx: d, cy: f, r: 6, fill: c[Math.floor(o() * c.length)], opacity: 0.85 }, l),
            );
        (i("rect", { x: 0, y: 238, width: 1600, height: 14, fill: r ? "#e6e8ec" : "#3a3f52" }, t),
          [
            [150, 60],
            [1450, 60],
          ].forEach(function (e) {
            (i("rect", { x: e[0] - 6, y: e[1], width: 12, height: 190, fill: "#999" }, t),
              i("rect", { x: e[0] - 60, y: e[1] - 30, width: 120, height: 40, rx: 4, fill: "#ddd" }, t));
            for (var a = 0; a < 6; a++)
              i("circle", { cx: e[0] - 48 + 19 * a, cy: e[1] - 10, r: 7, fill: "#fffbe0" }, t);
            r || i("circle", { cx: e[0], cy: e[1] - 10, r: 120, fill: "#fffbe0", opacity: 0.18 }, t);
          }),
          i("path", { d: "M-100 900 L260 560 L1340 560 L1700 900Z", fill: "#2e8b3e" }, t));
        for (var h = 0; h < 8; h++) {
          var p = 560 + 42.5 * h,
            u = p + 42.5,
            v = (p - 560) / 340,
            y = (u - 560) / 340;
          h % 2 &&
            i(
              "polygon",
              {
                points:
                  260 -
                  360 * v +
                  "," +
                  p +
                  " " +
                  (1340 + 360 * v) +
                  "," +
                  p +
                  " " +
                  (1340 + 360 * y) +
                  "," +
                  u +
                  " " +
                  (260 - 360 * y) +
                  "," +
                  u,
                fill: "#000",
                opacity: 0.08,
              },
              t,
            );
        }
        (i(
          "path",
          {
            d: "M260 560 L1340 560 L1700 900 M-100 900 L260 560 M800 560 L800 900",
            stroke: "#fff",
            "stroke-width": 5,
            fill: "none",
            opacity: 0.85,
          },
          t,
        ),
          i(
            "ellipse",
            {
              cx: 800,
              cy: 700,
              rx: 200,
              ry: 60,
              stroke: "#fff",
              "stroke-width": 5,
              fill: "none",
              opacity: 0.85,
            },
            t,
          ));
        for (var b = [], m = 0; m < 10; m++)
          b.push({
            e: i("circle", { r: 10, fill: "#fff", opacity: 0 }, t),
            x: 1600 * o(),
            y: 270 + 270 * o(),
            p: 1 + 3 * o(),
            o: 3 * o(),
          });
        return function (t) {
          b.forEach(function (e) {
            var i = (t + e.o) % e.p < 0.08;
            (e.e.setAttribute("cx", e.x),
              e.e.setAttribute("cy", e.y),
              e.e.setAttribute("opacity", i ? 0.95 : 0));
          });
        };
      })(b, f, h, p, y);
    else if ("skola" === v)
      s = (function (t, e, a, r, o, n) {
        (i("rect", { width: 1600, height: 900, fill: "#e9e0cf" }, t),
          i("rect", { x: 0, y: 640, width: 1600, height: 260, fill: "#b48a5a" }, t));
        for (var l = 0; l < 12; l++)
          i(
            "line",
            { x1: 140 * l, y1: 640, x2: 140 * l - 60, y2: 900, stroke: "#8d6a43", "stroke-width": 3 },
            t,
          );
        (i("rect", { x: 0, y: 600, width: 1600, height: 40, fill: "#d8ccb6" }, t),
          [
            [60, 170],
            [1380, 170],
          ].forEach(function (e) {
            (i(
              "rect",
              {
                x: e[0],
                y: e[1],
                width: 180,
                height: 260,
                fill: r ? "#bfe0f7" : "#1d2a48",
                stroke: "#fff",
                "stroke-width": 10,
              },
              t,
            ),
              i(
                "line",
                { x1: e[0] + 90, y1: e[1], x2: e[0] + 90, y2: e[1] + 260, stroke: "#fff", "stroke-width": 6 },
                t,
              ));
          }),
          i(
            "rect",
            {
              x: 480,
              y: 120,
              width: 820,
              height: 420,
              fill: "#2f5d46",
              stroke: "#7a5230",
              "stroke-width": 18,
            },
            t,
          ),
          i("rect", { x: 520, y: 540, width: 740, height: 12, fill: "#7a5230" }, t));
        var c = i(
          "g",
          { stroke: "#f4f4ec", fill: "none", "stroke-width": 4, "stroke-linecap": "round", opacity: 0.88 },
          t,
        );
        if (
          ((i(
            "text",
            {
              x: 540,
              y: 200,
              fill: "#f4f4ec",
              "font-size": 46,
              "font-family": "Comic Sans MS, Chalkboard, cursive",
            },
            t,
          ).textContent = "a² + b² = c²"),
          (i(
            "text",
            {
              x: 540,
              y: 280,
              fill: "#f4f4ec",
              "font-size": 40,
              "font-family": "Comic Sans MS, Chalkboard, cursive",
            },
            t,
          ).textContent = "E = m·c²"),
          i("polygon", { points: "1000,470 1180,470 1000,320" }, c),
          i("path", { d: "M1000 445 L1025 445 L1025 470" }, c),
          i("circle", { cx: 680, cy: 420, r: 70 }, c),
          i("path", { d: "M610 420 L750 420 M680 350 Q640 420 680 490 Q720 420 680 350" }, c),
          n)
        ) {
          (i(
            "rect",
            {
              x: 610,
              y: 40,
              width: 520,
              height: 68,
              rx: 10,
              fill: "#7a5230",
              stroke: "#4a2f17",
              "stroke-width": 8,
            },
            t,
          ),
            i("rect", { x: 622, y: 52, width: 496, height: 44, rx: 6, fill: "#2f5d46" }, t));
          var s = String(n),
            f = Math.max(18, Math.min(32, Math.floor(480 / (0.52 * s.length)))),
            d = i(
              "text",
              {
                x: 870,
                y: 82,
                "text-anchor": "middle",
                fill: "#f4f4ec",
                "font-size": f,
                "font-weight": 700,
                "font-family": "Comic Sans MS, Chalkboard, cursive",
              },
              t,
            );
          (0.52 * s.length * f > 480 &&
            (d.setAttribute("textLength", 480), d.setAttribute("lengthAdjust", "spacingAndGlyphs")),
            (d.textContent = s));
        }
        i("circle", { cx: 1420, cy: 100, r: 48, fill: "#fff", stroke: "#333", "stroke-width": 6 }, t);
        for (
          var h = i(
              "line",
              {
                x1: 1420,
                y1: 100,
                x2: 1420,
                y2: 74,
                stroke: "#222",
                "stroke-width": 6,
                "stroke-linecap": "round",
              },
              t,
            ),
            p = i(
              "line",
              {
                x1: 1420,
                y1: 100,
                x2: 1420,
                y2: 62,
                stroke: "#222",
                "stroke-width": 4,
                "stroke-linecap": "round",
              },
              t,
            ),
            u = 0;
          u < 2;
          u++
        )
          for (var v = 120 * u - 40; v < 1700; v += 300) {
            var y = 760 + 90 * u;
            (i("rect", { x: v, y: y - 40, width: 230, height: 22, fill: "#c79a63" }, t),
              i("rect", { x: v + 10, y: y - 18, width: 12, height: 80, fill: "#555" }, t),
              i("rect", { x: v + 208, y: y - 18, width: 12, height: 80, fill: "#555" }, t));
          }
        return function () {
          var t = new Date(),
            e = t.getMinutes() + t.getSeconds() / 60,
            i = (t.getHours() % 12) + e / 60;
          (h.setAttribute("transform", "rotate(" + (30 * i).toFixed(1) + " 1420 100)"),
            p.setAttribute("transform", "rotate(" + (6 * e).toFixed(1) + " 1420 100)"));
        };
      })(b, 0, 0, p, 0, u.plaque);
    else if ("park" === v)
      s = (function (t, e, a, r, o) {
        n(t, e, a, l(r));
        var s = c(t, r, 5, 40, o);
        (i(
          "path",
          {
            d: "M0 500 C400 470 800 520 1200 480 C1400 460 1500 480 1600 470 L1600 900 L0 900Z",
            fill: r ? "#86b56a" : "#1d2b1a",
          },
          t,
        ),
          i("ellipse", { cx: 1100, cy: 640, rx: 380, ry: 90, fill: r ? "#78aacc" : "#1e2c48" }, t),
          i(
            "path",
            {
              d: "M300 900 C500 760 700 700 900 690 C1100 680 1200 640 1300 600",
              stroke: r ? "#d9c7a0" : "#4a4235",
              "stroke-width": 70,
              fill: "none",
              "stroke-linecap": "round",
            },
            t,
          ));
        for (var f = 0; f < 12; f++) {
          var d = 1600 * o(),
            h = 480 + 120 * o(),
            p = 0.6 + 0.8 * o();
          (i("rect", { x: d - 8 * p, y: h - 120 * p, width: 16 * p, height: 120 * p, fill: "#6b4b33" }, t),
            [
              [0, -170, 70],
              [-40, -140, 55],
              [40, -140, 55],
            ].forEach(function (e) {
              i(
                "circle",
                {
                  cx: d + e[0] * p,
                  cy: h + e[1] * p,
                  r: e[2] * p,
                  fill: r ? (o() < 0.5 ? "#4f8a45" : "#5f9a52") : "#14200f",
                },
                t,
              );
            }));
        }
        ([
          [620, 720],
          [1450, 740],
        ].forEach(function (e) {
          (i("rect", { x: e[0] - 80, y: e[1] - 40, width: 160, height: 12, fill: "#8a5a32" }, t),
            i("rect", { x: e[0] - 80, y: e[1] - 70, width: 160, height: 10, fill: "#8a5a32" }, t),
            i("rect", { x: e[0] - 70, y: e[1] - 30, width: 8, height: 34, fill: "#333" }, t),
            i("rect", { x: e[0] + 62, y: e[1] - 30, width: 8, height: 34, fill: "#333" }, t));
        }),
          i("rect", { x: 996, y: 470, width: 8, height: 180, fill: "#222" }, t),
          i("rect", { x: 984, y: 452, width: 32, height: 26, fill: r ? "#333" : "#ffe7a8" }, t));
        for (var u = [], v = 0; v < 3; v++) {
          var y = i("g", {}, t);
          (i("ellipse", { cx: 0, cy: 0, rx: 18, ry: 10, fill: "#fff" }, y),
            i("circle", { cx: 14, cy: -10, r: 7, fill: "#2e7d4f" }, y),
            i("path", { d: "M20 -10 l8 2 l-8 2z", fill: "#f39c12" }, y),
            u.push({ g: y, ph: 6 * o(), r: 120 + 180 * o() }));
        }
        for (var b = [], m = 0; m < 5; m++)
          b.push({
            e: i("path", { d: "", stroke: r ? "#333" : "#aaa", "stroke-width": 3, fill: "none" }, t),
            x: 1600 * o(),
            y: 120 + 150 * o(),
            v: 40 + 30 * o(),
            ph: 6 * o(),
          });
        return function (t) {
          (s(t),
            u.forEach(function (e) {
              var i = 0.15 * t + e.ph;
              e.g.setAttribute(
                "transform",
                "translate(" +
                  (1100 + Math.cos(i) * e.r).toFixed(0) +
                  " " +
                  (640 + 40 * Math.sin(i)).toFixed(0) +
                  ") scale(" +
                  (Math.sin(i) > 0 ? -1 : 1) +
                  " 1)",
              );
            }),
            b.forEach(function (e) {
              var i = ((e.x + e.v * t) % 1800) - 100,
                a = 8 * Math.sin(6 * t + e.ph);
              e.e.setAttribute(
                "d",
                "M" +
                  (i - 16) +
                  " " +
                  (e.y + a) +
                  " Q" +
                  (i - 8) +
                  " " +
                  (e.y - 6) +
                  " " +
                  i +
                  " " +
                  e.y +
                  " Q" +
                  (i + 8) +
                  " " +
                  (e.y - 6) +
                  " " +
                  (i + 16) +
                  " " +
                  (e.y + a),
              );
            }));
        };
      })(b, f, h, p, y);
    else if ("soud" === v)
      s = (function (t, e, a, r, o) {
        n(t, e, a, l(r));
        var s = c(t, r, 4, 40, o),
          f = r ? "#efe9dc" : "#4a4658",
          h = r ? "#d6cdb8" : "#3a3647";
        i("rect", { x: 0, y: 720, width: 1600, height: 180, fill: r ? "#bdb6a6" : "#25232e" }, t);
        for (var p = 0; p < 5; p++)
          i(
            "rect",
            { x: 520 - 30 * p, y: 640 + 18 * p, width: 1e3 + 60 * p, height: 18, fill: p % 2 ? h : f },
            t,
          );
        i("rect", { x: 560, y: 300, width: 920, height: 340, fill: h }, t);
        for (var u = 0; u < 8; u++) {
          var v = 590 + 122 * u;
          i("rect", { x: v, y: 300, width: 56, height: 340, fill: f }, t);
          for (var y = 1; y < 4; y++)
            i("line", { x1: v + 14 * y, y1: 310, x2: v + 14 * y, y2: 630, stroke: h, "stroke-width": 3 }, t);
          (i("rect", { x: v - 8, y: 288, width: 72, height: 16, fill: f }, t),
            i("rect", { x: v - 8, y: 624, width: 72, height: 16, fill: f }, t));
        }
        (i("rect", { x: 540, y: 255, width: 960, height: 36, fill: f }, t),
          i("path", { d: "M530 258 L1020 120 L1510 258Z", fill: f, stroke: h, "stroke-width": 6 }, t));
        var b = i(
          "g",
          { stroke: r ? "#8a7a55" : "#c9b98a", "stroke-width": 5, fill: "none", "stroke-linecap": "round" },
          t,
        );
        (i(
          "path",
          {
            d: "M1020 150 L1020 230 M960 168 L1080 168 M960 168 L940 205 M960 168 L980 205 M1080 168 L1060 205 M1080 168 L1100 205",
          },
          b,
        ),
          i("path", { d: "M935 205 Q960 222 985 205 M1055 205 Q1080 222 1105 205 M995 232 L1045 232" }, b));
        var m = [];
        return (
          [
            [430, "CZ"],
            [1590, "EU"],
          ].forEach(function (e, a) {
            i("rect", { x: e[0] - 4, y: 260, width: 8, height: 470, fill: "#888" }, t);
            var r = i("g", {}, t),
              o = i("g", {}, r);
            (d(o, e[1], 150, 100), m.push({ g: o, x: a ? e[0] - 154 : e[0] + 4, ph: 1.3 * a }));
          }),
          function (t) {
            (s(t),
              m.forEach(function (e) {
                var i = 4 * Math.sin(2.2 * t + e.ph);
                e.g.setAttribute("transform", "translate(" + e.x + " 268) skewY(" + i.toFixed(2) + ")");
              }));
          }
        );
      })(b, f, h, p, y);
    else if ("studio" === v)
      s = (function (t, e, a, r, o) {
        var n = Math.floor(360 * o()),
          l = [n, (n + 28) % 360],
          c = function (t, e, i) {
            return "hsl(" + t + "," + e + "%," + i + "%)";
          },
          s = i("linearGradient", { id: a + "sw", x1: 0, y1: 0, x2: 0, y2: 1 }, e);
        ([
          [0, c(l[0], 45, r ? 30 : 10)],
          [0.6, c(l[0], 40, r ? 22 : 7)],
          [1, c(l[1], 35, r ? 14 : 4)],
        ].forEach(function (t) {
          i("stop", { offset: t[0], "stop-color": t[1] }, s);
        }),
          i("rect", { width: 1600, height: 900, fill: "url(#" + a + "sw)" }, t));
        var f = i("pattern", { id: a + "dt", width: 14, height: 14, patternUnits: "userSpaceOnUse" }, e);
        i("circle", { cx: 7, cy: 7, r: 2.1, fill: "#fff" }, f);
        for (var d = i("g", {}, t), h = 190, p = [], u = 0; u < 7; u++) {
          var v = l[u % 2],
            y = 150 + 202 * u - 30,
            b = i("linearGradient", { id: a + "pn" + u, x1: 0, y1: 0, x2: 0, y2: 1 }, e);
          (i("stop", { offset: 0, "stop-color": c(v, 70, 42), "stop-opacity": 0.9 }, b),
            i("stop", { offset: 1, "stop-color": c(v, 60, 18), "stop-opacity": 0.95 }, b));
          var m = i("clipPath", { id: a + "cp" + u }, e);
          (i("rect", { x: y, y: 110, width: h, height: 470, rx: 10 }, m),
            i("rect", { x: y - 6, y: 104, width: 202, height: 482, rx: 14, fill: "#05070f" }, d),
            i(
              "rect",
              { x: y, y: 110, width: h, height: 470, rx: 10, fill: "url(#" + a + "pn" + u + ")" },
              d,
            ));
          var g = i("g", { "clip-path": "url(#" + a + "cp" + u + ")" }, d);
          i("rect", { x: y, y: 110, width: h, height: 470, fill: "url(#" + a + "dt)", opacity: 0.16 }, g);
          var k = i("rect", { x: y, y: 0, width: h, height: 90, fill: "#fff", opacity: 0.16 }, g),
            x = i(
              "rect",
              { x: y + 38, y: 560, width: 114, height: 0, rx: 4, fill: c(v, 90, 70), opacity: 0.55 },
              g,
            );
          p.push({ sw: k, bar: x, ph: 6 * o(), sp: 40 + 50 * o(), bh: 60 + 250 * o() });
        }
        var w = i("g", { transform: "translate(800 345)", opacity: 0.55 }, t),
          M = [];
        ([150, 112, 74].forEach(function (t, e) {
          M.push(
            i(
              "circle",
              {
                r: t,
                fill: "none",
                stroke: "#fff",
                "stroke-width": 3 - 0.5 * e,
                "stroke-dasharray": 14 + 10 * e + " " + (22 + 8 * e),
                opacity: 0.8 - 0.15 * e,
              },
              w,
            ),
          );
        }),
          i("circle", { r: 14, fill: "#fff", opacity: 0.7 }, w),
          i("rect", { x: 0, y: 0, width: 1600, height: 66, fill: "#04060d" }, t),
          i("rect", { x: 0, y: 62, width: 1600, height: 6, fill: c(l[0], 70, 45) }, t));
        for (var L = i("g", {}, t), q = [], A = 0; A < 6; A++) {
          var E = 160 + 256 * A,
            T = i("linearGradient", { id: a + "lc" + A, x1: 0, y1: 0, x2: 0, y2: 1 }, e);
          (i("stop", { offset: 0, "stop-color": "#fff", "stop-opacity": r ? 0.22 : 0.3 }, T),
            i("stop", { offset: 1, "stop-color": "#fff", "stop-opacity": 0 }, T),
            i("circle", { cx: E, cy: 48, r: 13, fill: "#1b2133", stroke: "#fff6c8", "stroke-width": 3 }, t),
            q.push({ e: i("polygon", { fill: "url(#" + a + "lc" + A + ")" }, L), x: E, ph: 6 * o() }));
        }
        var C = i("linearGradient", { id: a + "fl", x1: 0, y1: 0, x2: 0, y2: 1 }, e);
        (i("stop", { offset: 0, "stop-color": c(l[0], 30, r ? 24 : 9) }, C),
          i("stop", { offset: 1, "stop-color": "#020308" }, C),
          i("rect", { x: 0, y: 610, width: 1600, height: 290, fill: "url(#" + a + "fl)" }, t));
        for (
          var z = i("g", { opacity: 0.2, transform: "translate(0 1190) scale(1 -0.5)" }, t), F = 0;
          F < 7;
          F++
        )
          i("rect", { x: 150 + 202 * F - 30, y: 450, width: h, height: 120, fill: c(l[F % 2], 70, 38) }, z);
        for (var R = -8; R <= 8; R++)
          i(
            "line",
            {
              x1: 800 + 60 * R,
              y1: 610,
              x2: 800 + 230 * R,
              y2: 900,
              stroke: "#fff",
              "stroke-opacity": 0.06,
              "stroke-width": 2,
            },
            t,
          );
        (i("rect", { x: 0, y: 606, width: 1600, height: 5, fill: c(l[1], 80, 55), opacity: 0.8 }, t),
          i("path", { d: "M260 800 Q800 740 1340 800 L1380 860 Q800 820 220 860Z", fill: "#0c101c" }, t),
          i(
            "path",
            {
              d: "M260 800 Q800 740 1340 800",
              fill: "none",
              stroke: c(l[1], 90, 65),
              "stroke-width": 5,
              opacity: 0.9,
            },
            t,
          ));
        var S = [];
        return (
          [
            [110, 1],
            [1490, -1],
          ].forEach(function (e) {
            var a = i("g", { transform: "translate(" + e[0] + " 770) scale(" + e[1] + " 1)" }, t);
            (i("rect", { x: -8, y: -10, width: 16, height: 120, fill: "#12151f" }, a),
              i(
                "rect",
                {
                  x: -60,
                  y: -80,
                  width: 120,
                  height: 72,
                  rx: 10,
                  fill: "#181c29",
                  stroke: "#2a3044",
                  "stroke-width": 3,
                },
                a,
              ),
              i(
                "circle",
                { cx: 52, cy: -44, r: 22, fill: "#07090f", stroke: "#2a3044", "stroke-width": 4 },
                a,
              ),
              S.push(i("circle", { cx: -42, cy: -66, r: 5, fill: "#ff3b30" }, a)));
          }),
          function (t) {
            (p.forEach(function (e) {
              e.sw.setAttribute("y", (((t * e.sp + 60 * e.ph) % 700) - 90).toFixed(1));
              var i = e.bh * (0.55 + 0.45 * Math.sin(0.7 * t + e.ph));
              (e.bar.setAttribute("height", i.toFixed(1)), e.bar.setAttribute("y", (580 - i).toFixed(1)));
            }),
              M.forEach(function (e, i) {
                e.setAttribute("stroke-dashoffset", (t * (24 + 14 * i) * (i % 2 ? -1 : 1)).toFixed(1));
              }),
              w.setAttribute(
                "transform",
                "translate(800 345) scale(" + (1 + 0.03 * Math.sin(0.8 * t)).toFixed(3) + ")",
              ),
              q.forEach(function (e) {
                var i = e.x + 90 * Math.sin(0.35 * t + e.ph);
                e.e.setAttribute(
                  "points",
                  e.x -
                    14 +
                    ",56 " +
                    (e.x + 14) +
                    ",56 " +
                    (i + 150).toFixed(0) +
                    ",640 " +
                    (i - 150).toFixed(0) +
                    ",640",
                );
              }));
            var e = t % 1.6 < 0.9;
            S.forEach(function (t) {
              t.setAttribute("opacity", e ? 1 : 0.25);
            });
          }
        );
      })(b, f, h, p, y);
    else {
      var k = (function (t, e, a) {
        var r = t.querySelector("defs"),
          n = "u" + Math.random().toString(36).slice(2),
          l = !!e.ink,
          c = o(a || 7);
        function s(t, e, i) {
          return [930 + (700 * t) / e, 395 + (700 * (1.6 - (i || 0))) / e];
        }
        function f(t) {
          return t
            .map(function (t) {
              return t[0].toFixed(1) + "," + t[1].toFixed(1);
            })
            .join(" ");
        }
        var d = i("g", {}, t),
          h = i("linearGradient", { id: n + "s", x1: 0, y1: 0, x2: 0, y2: 1 }, r);
        ((l
          ? [
              ["0", "#8fbfe8"],
              ["0.55", "#d6e8f6"],
              ["1", "#f3efe6"],
            ]
          : [
              ["0", "#141b38"],
              ["0.6", "#3b3a63"],
              ["1", "#a4627a"],
            ]
        ).forEach(function (t) {
          i("stop", { offset: t[0], "stop-color": t[1] }, h);
        }),
          i("rect", { width: 1600, height: 900, fill: "url(#" + n + "s)" }, d));
        var p = i("g", { opacity: l ? 0.55 : 0.85 }, d),
          u = 380;
        function v(t, e, a) {
          var r = s(t - a / 2, u, 0),
            o = s(t + a / 2, u, 0),
            n = s(t, u, e),
            c = s(t, u, 0.62 * e);
          (i(
            "polygon",
            { points: f([r, [r[0], c[1]], n, [o[0], c[1]], o]), fill: l ? "#7f8ba3" : "#22263f" },
            p,
          ),
            [-1, 1].forEach(function (r) {
              var o = s(t + r * a * 0.45, u, 0.62 * e),
                n = s(t + r * a * 0.45, u, 0.74 * e);
              i(
                "polygon",
                {
                  points: f([
                    [o[0] - 3, o[1]],
                    [n[0], n[1]],
                    [o[0] + 3, o[1]],
                  ]),
                  fill: l ? "#7f8ba3" : "#22263f",
                },
                p,
              );
            }));
        }
        (s(0, u, 0),
          i(
            "polygon",
            {
              points: f([s(-16, u, 0), s(-16, u, 34), s(16, u, 34), s(16, u, 0)]),
              fill: l ? "#8c97ad" : "#262a44",
            },
            p,
          ),
          v(-7, 82, 9),
          v(7, 80, 9));
        var y = 2.6,
          b = 420;
        (i(
          "polygon",
          { points: f([s(-12, y), s(-12, b), s(12, b), s(12, y)]), fill: l ? "#b9b2a6" : "#4a4552" },
          d,
        ),
          i(
            "polygon",
            { points: f([s(-6, y), s(-6, b), s(6, b), s(6, y)]), fill: l ? "#6f7176" : "#2a2a33" },
            d,
          ));
        for (var m = 3; m < 160; m += 2.2)
          (i(
            "polygon",
            {
              points: f([s(-11.4, m), s(-11.4, m + 1.1), s(-6, m + 1.1), s(-6, m)]),
              fill: "#000",
              opacity: 0.04,
            },
            d,
          ),
            i(
              "polygon",
              {
                points: f([s(6, m), s(6, m + 1.1), s(11.4, m + 1.1), s(11.4, m)]),
                fill: "#000",
                opacity: 0.04,
              },
              d,
            ));
        for (
          [-6, 6].forEach(function (t) {
            var e = s(t, y),
              a = s(t, b);
            i(
              "line",
              {
                x1: e[0],
                y1: e[1],
                x2: a[0],
                y2: a[1],
                stroke: l ? "#e7e1d6" : "#77707f",
                "stroke-width": 4,
              },
              d,
            );
          }),
            [-2.2, -0.8, 0.8, 2.2].forEach(function (t) {
              var e = s(t, y),
                a = s(t, b);
              i(
                "line",
                {
                  x1: e[0],
                  y1: e[1],
                  x2: a[0],
                  y2: a[1],
                  stroke: l ? "#9da1a8" : "#6b6b7a",
                  "stroke-width": 2.2,
                },
                d,
              );
            }),
            m = 4;
          m < 200;
          m += 9
        )
          i(
            "polygon",
            {
              points: f([s(-3.05, m), s(-3.05, m + 4), s(-2.95, m + 4), s(-2.95, m)]),
              fill: "#f2f2f2",
              opacity: 0.55,
            },
            d,
          );
        for (m = 4; m < 200; m += 9)
          i(
            "polygon",
            {
              points: f([s(2.95, m), s(2.95, m + 4), s(3.05, m + 4), s(3.05, m)]),
              fill: "#f2f2f2",
              opacity: 0.55,
            },
            d,
          );
        var g = [
          "#e8c9a0",
          "#f0d9b5",
          "#d9a7a0",
          "#c7d6c2",
          "#e6d3a3",
          "#d8c3a5",
          "#bfcfd9",
          "#ecd9c6",
          "#e3b98f",
          "#cdbfa3",
          "#e9b8b0",
          "#d4dcc0",
        ];
        function k(t) {
          for (var e = 11.4 * t, a = 5 + 3 * c(); a < 300;) {
            var r = 9 + 8 * c(),
              o = a + r,
              n = 13 + 8 * c(),
              h = g[Math.floor(c() * g.length)],
              p = i("g", {}, d);
            if (
              (i(
                "polygon",
                {
                  points: f([s(e + 6 * t, a, n + 4), s(e + 6 * t, o, n + 4), s(e, o, n), s(e, a, n)]),
                  fill: l ? "#a8482f" : "#5a2a2a",
                },
                p,
              ),
              i(
                "polygon",
                {
                  points: f([s(e, a, 0), s(e, o, 0), s(e, o, n), s(e, a, n)]),
                  fill: h,
                  stroke: "#000",
                  "stroke-opacity": 0.12,
                  "stroke-width": 1,
                },
                p,
              ),
              c() < 0.55)
            ) {
              for (var u = a + 0.22 * r, v = a + 0.78 * r, y = [], b = 0; b <= 14; b++) {
                var m = b / 14,
                  k =
                    5.5 * (1 - Math.pow(Math.abs(2 * m - 1), 1.7)) +
                    0.9 * Math.sin(m * Math.PI * 3) * (1 - Math.abs(2 * m - 1));
                y.push(s(e, 1 / (1 / u + (1 / v - 1 / u) * m), n + Math.max(0, k)));
              }
              i(
                "polygon",
                {
                  points: f([s(e, u, n)].concat(y).concat([s(e, v, n)])),
                  fill: h,
                  stroke: "#000",
                  "stroke-opacity": 0.15,
                  "stroke-width": 1,
                },
                p,
              );
            }
            var x = s(e, a, n),
              w = s(e, o, n);
            i(
              "line",
              {
                x1: x[0],
                y1: x[1],
                x2: w[0],
                y2: w[1],
                stroke: "#fff",
                "stroke-opacity": 0.55,
                "stroke-width": 2,
              },
              p,
            );
            var M = s(e, a, 3.4),
              L = s(e, o, 3.4);
            i(
              "line",
              {
                x1: M[0],
                y1: M[1],
                x2: L[0],
                y2: L[1],
                stroke: "#000",
                "stroke-opacity": 0.18,
                "stroke-width": 2,
              },
              p,
            );
            var q = Math.abs(s(e, a, 0)[0] - s(e, a + 1.2, 0)[0]);
            if (q > 1.6)
              for (var A = Math.max(2, Math.floor(r / 2.7)), E = 0; E < A; E++) {
                for (
                  var T = a + ((E + 0.3) * r) / A, C = T + (r / A) * 0.42, z = 4.6;
                  z + 1.8 < n - 0.6;
                  z += 3.3
                ) {
                  var F = !l && c() < 0.45;
                  i(
                    "polygon",
                    {
                      points: f([s(e, T, z), s(e, C, z), s(e, C, z + 1.8), s(e, T, z + 1.8)]),
                      fill: F ? "#ffd98a" : l ? "#3c4a5e" : "#1d2033",
                      stroke: "#fff",
                      "stroke-opacity": l ? 0.8 : 0.3,
                      "stroke-width": q > 6 ? 1.6 : 0.8,
                    },
                    p,
                  );
                }
                var R = a + ((E + 0.15) * r) / A,
                  S = R + (r / A) * 0.7;
                if (
                  (i(
                    "polygon",
                    {
                      points: f([s(e, R, 0), s(e, S, 0), s(e, S, 2.8), s(e, R, 2.8)]),
                      fill: !l && c() < 0.5 ? "#f6c76a" : l ? "#4b4f57" : "#22222c",
                      opacity: 0.9,
                    },
                    p,
                  ),
                  c() < 0.3)
                ) {
                  var Z = ["#b23a48", "#2f6f5e", "#c08a2e", "#34507a"][Math.floor(4 * c())];
                  i(
                    "polygon",
                    {
                      points: f([s(e, R, 2.9), s(e, S, 2.9), s(e - 1.1 * t, S, 2.4), s(e - 1.1 * t, R, 2.4)]),
                      fill: Z,
                    },
                    p,
                  );
                }
              }
            a = o + 0.05;
          }
        }
        (k(-1), k(1));
        var x = i("g", {}, d),
          w = [];
        function M(t, e, i, a, r, o, n) {
          var l = { kind: t, X: e, D: i, dir: a, speed: r, g: o, ph: 6 * c() };
          for (var s in n) l[s] = n[s];
          return (w.push(l), l);
        }
        function L(t, e) {
          var a = i("g", {}, x);
          (i("rect", { x: -0.06, y: -4.6, width: 0.12, height: 4.6, fill: "#1f2328" }, a),
            i(
              "path",
              { d: "M-0.22 -4.6 L0.22 -4.6 L0.16 -5.15 L-0.16 -5.15Z", fill: l ? "#3a3f46" : "#ffe4a3" },
              a,
            ),
            i("path", { d: "M-0.24 -5.15 L0 -5.4 L0.24 -5.15Z", fill: "#1f2328" }, a),
            l || i("circle", { cx: 0, cy: -4.88, r: 1.1, fill: "#ffd98a", opacity: 0.28 }, a),
            M("lamp", t, e, 0, 0, a));
        }
        [9, 18, 30, 48, 78, 130].forEach(function (t) {
          (L(-7.2, t), L(7.2, t + 5));
        });
        var q = ["#c0392b", "#2c3e50", "#ecf0f1", "#1f6feb", "#7f8c8d", "#f1c40f", "#16a085", "#111"];
        function A(t, e, a) {
          var r = i("g", {}, x),
            o = q[Math.floor(c() * q.length)];
          (i("ellipse", { cx: 0, cy: 0, rx: 1.05, ry: 0.12, fill: "#000", opacity: 0.35 }, r),
            i("rect", { x: -0.92, y: -1.02, width: 1.84, height: 0.7, rx: 0.22, fill: o }, r),
            i("path", { d: "M-0.74 -1.02 L-0.58 -1.48 L0.58 -1.48 L0.74 -1.02Z", fill: o }, r),
            i(
              "path",
              { d: "M-0.64 -1.05 L-0.52 -1.4 L0.52 -1.4 L0.64 -1.05Z", fill: l ? "#9fb4c8" : "#2a3446" },
              r,
            ),
            [-0.72, 0.52].forEach(function (t) {
              i("rect", { x: t, y: -0.38, width: 0.2, height: 0.38, rx: 0.05, fill: "#111" }, r);
            }));
          var n = a < 0 ? (l ? "#f7f3d7" : "#fff6c4") : "#e3263b";
          ([-0.7, 0.5].forEach(function (t) {
            i("rect", { x: t, y: -0.86, width: 0.2, height: 0.12, rx: 0.04, fill: n }, r);
          }),
            !l &&
              a < 0 &&
              i("ellipse", { cx: 0, cy: -0.8, rx: 1.4, ry: 0.4, fill: "#fff6c4", opacity: 0.2 }, r),
            i("rect", { x: -0.35, y: -0.6, width: 0.7, height: 0.16, rx: 0.03, fill: "#f4f4f4" }, r),
            M("car", t, e, a, 8 + 4 * c(), r));
        }
        for (var E = 0; E < 3; E++) (A(-4.4, 10 + 50 * E + 20 * c(), -1), A(4.4, 12 + 52 * E + 20 * c(), 1));
        var T = i("g", {}, x);
        (i("ellipse", { cx: 0, cy: 0, rx: 1.5, ry: 0.15, fill: "#000", opacity: 0.35 }, T),
          i("rect", { x: -1.25, y: -3.3, width: 2.5, height: 3, rx: 0.25, fill: "#c8102e" }, T),
          i("rect", { x: -1.25, y: -3.3, width: 2.5, height: 1.25, rx: 0.25, fill: "#f2ead3" }, T),
          i(
            "rect",
            {
              x: -1,
              y: -3.1,
              width: 2,
              height: 0.95,
              rx: 0.12,
              fill: l ? "#7d93ab" : "#ffe7a8",
              opacity: l ? 1 : 0.85,
            },
            T,
          ),
          i("rect", { x: -0.5, y: -3.55, width: 1, height: 0.25, fill: "#9a9a9a" }, T),
          i(
            "path",
            { d: "M-0.4 -3.55 L0.2 -4.3 L-0.2 -4.6", stroke: "#444", "stroke-width": 0.05, fill: "none" },
            T,
          ),
          i("rect", { x: -1.25, y: -0.45, width: 2.5, height: 0.15, fill: "#333" }, T),
          M("tram", 1.5, 60, 1, 7, T));
        var C = [
          "#2f3e5c",
          "#8a2f3b",
          "#4b6b3c",
          "#c08a2e",
          "#5b2a6e",
          "#333",
          "#7a8ea6",
          "#a0522d",
          "#2d6a6a",
        ];
        function z(t, e, a) {
          var r = i("g", {}, x),
            o = C[Math.floor(c() * C.length)],
            n = ["#2b1b17", "#5a3b22", "#c9a26b", "#888"][Math.floor(4 * c())];
          i("ellipse", { cx: 0, cy: 0, rx: 0.3, ry: 0.05, fill: "#000", opacity: 0.3 }, r);
          var l = i("rect", { x: -0.15, y: -0.85, width: 0.11, height: 0.85, rx: 0.05, fill: "#222b38" }, r),
            s = i("rect", { x: 0.04, y: -0.85, width: 0.11, height: 0.85, rx: 0.05, fill: "#222b38" }, r);
          (i("path", { d: "M-0.24 -1.42 Q0 -1.5 0.24 -1.42 L0.27 -0.75 L-0.27 -0.75Z", fill: o }, r),
            i("circle", { cx: 0, cy: -1.6, r: 0.12, fill: "#e6bf9e" }, r),
            i(
              "path",
              { d: "M-0.13 -1.6 A0.13 0.13 0 0 1 0.13 -1.6 L0.13 -1.66 Q0 -1.78 -0.13 -1.66Z", fill: n },
              r,
            ),
            c() < 0.3 &&
              i("rect", { x: 0.22, y: -1.05, width: 0.16, height: 0.22, rx: 0.03, fill: "#6b4f3a" }, r),
            M("person", t, e, a, 1.1 + 0.5 * c(), r, { l1: l, l2: s }));
        }
        for (E = 0; E < 6; E++)
          (z(-8.4 - 2 * c(), 8 + 60 * c(), c() < 0.5 ? 1 : -1),
            z(8.4 + 2 * c(), 8 + 60 * c(), c() < 0.5 ? 1 : -1));
        var F = "";
        function R(t) {
          w.forEach(function (e) {
            var i = e.D;
            if (e.speed) {
              var a = "person" === e.kind ? 70 : 166,
                r = (e.D - 4 + e.dir * e.speed * t) % a;
              (r < 0 && (r += a), (i = 4 + r));
            }
            ("tram" === e.kind && i < 8 && (i = 8 - i + 8), (e.cur = i));
            var o = s(e.X, i, 0),
              n = 700 / i,
              l = "person" === e.kind ? 0.04 * Math.abs(Math.sin(5 * t + e.ph)) : 0;
            if (
              (e.g.setAttribute(
                "transform",
                "translate(" +
                  o[0].toFixed(1) +
                  " " +
                  o[1].toFixed(1) +
                  ") scale(" +
                  n.toFixed(2) +
                  ") translate(0 " +
                  (-l).toFixed(3) +
                  ")",
              ),
              e.l1)
            ) {
              var c = 0.12 * Math.sin(5 * t + e.ph);
              (e.l1.setAttribute("height", (0.85 - Math.max(0, c)).toFixed(3)),
                e.l2.setAttribute("height", (0.85 - Math.max(0, -c)).toFixed(3)));
            }
          });
          var e = w.slice().sort(function (t, e) {
              return e.cur - t.cur;
            }),
            i = e
              .map(function (t) {
                return w.indexOf(t);
              })
              .join(",");
          i !== F &&
            (e.forEach(function (t) {
              x.appendChild(t.g);
            }),
            (F = i));
        }
        return (
          R(0),
          i(
            "rect",
            { width: 1600, height: 900, fill: l ? "#ffffff" : "#0b1020", opacity: l ? 0.12 : 0.18 },
            t,
          ),
          { update: R }
        );
      })(b, e, r(a.brand || "ulice"));
      s = k.update;
    }
    if (
      ("ulice" !== v &&
        "studio" !== v &&
        i("rect", { width: 1600, height: 900, fill: p ? "#ffffff" : "#0b1020", opacity: p ? 0.1 : 0.15 }, b),
      "ulice" !== v)
    ) {
      var x = i("radialGradient", { id: h + "vg", cx: 0.5, cy: 0.45, r: 0.75 }, f);
      (i("stop", { offset: 0.55, "stop-color": "#000", "stop-opacity": 0 }, x),
        i("stop", { offset: 1, "stop-color": "#000", "stop-opacity": 0.38 }, x),
        i("rect", { width: 1600, height: 900, fill: "url(#" + h + "vg)" }, b));
      var w = i("linearGradient", { id: h + "bt", x1: 0, y1: 0, x2: 0, y2: 1 }, f);
      (i("stop", { offset: 0, "stop-color": "#000", "stop-opacity": 0 }, w),
        i("stop", { offset: 1, "stop-color": "#000", "stop-opacity": 0.35 }, w),
        i("rect", { y: 560, width: 1600, height: 340, fill: "url(#" + h + "bt)" }, b));
    }
    return { update: s };
  }
  var p = [
      ["bordó", "#7a1f3d"],
      ["smaragdová", "#0f6e5a"],
      ["královská modř", "#1f4fa8"],
      ["černá", "#1d1d24"],
      ["korálová", "#d9604f"],
      ["hořčicová", "#c08b25"],
      ["lahvově zelená", "#234d3a"],
      ["švestková", "#5b2a6e"],
      ["pudrově růžová", "#d58f9c"],
      ["šedomodrá", "#4f6d8a"],
      ["tyrkysová", "#178a96"],
      ["krémová", "#e9dcc4"],
    ],
    u = ["kulatý výstřih", "výstřih do V", "lodičkový výstřih", "hranatý výstřih", "stojáček"],
    v = ["bez rukávů", "krátký rukáv", "dlouhý rukáv"];
  function y(t) {
    var e = p.length;
    return {
      col: t % e,
      neck: Math.floor(t / e) % 5,
      sleeve: Math.floor(t / (5 * e)) % 3,
      belt: Math.floor(t / (15 * e)) % 2,
      necklace: Math.floor(t / (30 * e)) % 2,
    };
  }
  var b = [
      ["tmavě modré sako", "#1f2a44"],
      ["antracitové sako", "#33363d"],
      ["šedé sako", "#6b6f78"],
      ["hnědé sako", "#5a4130"],
      ["lahvově zelené sako", "#22402f"],
      ["vínové sako", "#5c1f2c"],
    ],
    m = [
      ["bílá košile", "#f6f6f4"],
      ["světle modrá košile", "#cfe0f3"],
      ["krémová košile", "#efe6d2"],
    ],
    g = [
      ["bez kravaty", null],
      ["kravata bordó", "#7a1f3d"],
      ["kravata modrá", "#1f4fa8"],
      ["kravata hořčicová", "#c08b25"],
      ["kravata zelená", "#2f6b4f"],
    ],
    /* 2.68: moderátoři jsou data (assets/moderatori.json). Stránka je dostane čerstvé z api/moderatori.php,
       bez PHP platí kopie vložená při sestavení. Přidání postavy nevyžaduje zásah do přehrávače. */
    k = (Array.isArray(window.NTV_MODERATORI) && window.NTV_MODERATORI.length && window.NTV_MODERATORI) || __MODERATORI__,
    mimo = k.filter(function (m) {
      return "dovolena" === m.stav || "propusteni" === m.stav;
    }),
    x = [];
  k = k.filter(function (m) {
    return mimo.indexOf(m) < 0;
  });
  function w(t, e, a, r, o) {
    r = r || k[0];
    var n = t.querySelector("defs"),
      l = "a" + Math.random().toString(36).slice(2),
      c = e.outline,
      s = 310,
      f = 400,
      d = 512,
      h = "m" === r.g,
      x = "normal" !== e.eye && e.skin ? e.skin : r.skin,
      w = "normal" !== e.eye && e.hair ? e.hair : r.hair;
    (r.skin && "normal" !== e.eye && (x = r.skin), r.hair && "normal" !== e.eye && (w = r.hair));
    var M = "#6b3d28";
    function L(t, e) {
      return (c && ((t.stroke = c), (t["stroke-width"] = e || 6), (t["stroke-linejoin"] = "round")), t);
    }
    var q = i("radialGradient", { id: l + "f", cx: "46%", cy: "38%", r: "66%" }, n);
    (i("stop", { offset: 0, "stop-color": "#fff", "stop-opacity": 0.24 }, q),
      i("stop", { offset: 0.65, "stop-color": "#fff", "stop-opacity": 0 }, q),
      i("stop", { offset: 1, "stop-color": M, "stop-opacity": 0.22 }, q));
    var A = i("linearGradient", { id: l + "h", x1: 0, y1: 0, x2: 1, y2: 1 }, n);
    (i("stop", { offset: 0, "stop-color": "#fff", "stop-opacity": 0.2 }, A),
      i("stop", { offset: 0.6, "stop-color": "#fff", "stop-opacity": 0 }, A));
    var E = i(
        "g",
        {
          transform: o
            ? "translate(" + o.x + " " + o.y + ") scale(" + o.s + ")"
            : "translate(78 -18) scale(0.72)",
        },
        t,
      ),
      T = a >>> 0,
      C = "";
    h ||
      ("long" === r.hs &&
        i(
          "path",
          L({
            d: "M160 340 C132 175 488 175 460 340 C492 470 515 630 475 710 L145 710 C105 630 128 470 160 340Z",
            fill: w,
          }),
          E,
        ),
      "bob" === r.hs &&
        i(
          "path",
          L({
            d: "M160 340 C132 175 488 175 460 340 C480 440 478 550 450 585 Q414 600 402 560 L218 560 Q206 600 170 585 C142 550 140 440 160 340Z",
            fill: w,
          }),
          E,
        ),
      "ponytail" === r.hs &&
        (i(
          "path",
          L({
            d: "M370 195 C500 185 515 340 480 460 C460 550 485 630 460 700 C438 640 420 550 438 450 C458 340 430 250 350 225Z",
            fill: w,
          }),
          E,
        ),
        i(
          "path",
          {
            d: "M460 280 C488 380 460 520 468 630",
            stroke: "#fff",
            "stroke-opacity": 0.16,
            "stroke-width": 8,
            fill: "none",
            "stroke-linecap": "round",
          },
          E,
        )),
      "updo" === r.hs &&
        (i("circle", L({ cx: 328, cy: 204, r: 62, fill: w }), E),
        i(
          "path",
          {
            d: "M280 170 Q328 140 376 178",
            stroke: "#fff",
            "stroke-opacity": 0.2,
            "stroke-width": 8,
            fill: "none",
          },
          E,
        )));
    var z = h ? 48 : 36;
    function F(t, e, a) {
      (c && i("path", { d: t, stroke: c, "stroke-width": a + 9, fill: "none", "stroke-linecap": "round" }, E),
        i("path", { d: t, stroke: e, "stroke-width": a, fill: "none", "stroke-linecap": "round" }, E));
    }
    (i(
      "path",
      L(
        {
          d:
            "M" +
            (s - z) +
            " 520 L" +
            (s - z - 4) +
            " 650 Q" +
            s +
            " 690 " +
            (s + z + 4) +
            " 650 L" +
            (s + z) +
            " 520Z",
          fill: x,
        },
        4,
      ),
      E,
    ),
      i(
        "path",
        {
          d: "M" + (s - z) + " 550 Q" + s + " 590 " + (s + z) + " 550",
          fill: "none",
          stroke: "#000",
          "stroke-opacity": 0.14,
          "stroke-width": 12,
        },
        E,
      ));
    var R = i("linearGradient", { id: l + "d", x1: 0, y1: 0, x2: 1, y2: 0 }, n);
    if (
      (i("stop", { offset: 0, "stop-color": "#000", "stop-opacity": 0.24 }, R),
      i("stop", { offset: 0.45, "stop-color": "#000", "stop-opacity": 0 }, R),
      i("stop", { offset: 0.7, "stop-color": "#fff", "stop-opacity": 0.1 }, R),
      i("stop", { offset: 1, "stop-color": "#000", "stop-opacity": 0.2 }, R),
      h && "tee" === r.outfit)
    ) {
      var S = [
          ["bílo-modré fanouškovské tričko s tygřími pruhy", "#f4f6fb", "#1d4ed8", "#0f2a6b", "tiger", "56"],
          ["černo-zlaté fanouškovské tričko", "#161616", "#f5b301", "#f5b301", "band", "77"],
        ],
        Z = S[(T + Math.floor(Date.now() / 864e5)) % S.length];
      C = Z[0];
      var Q =
        "M126 730 Q142 672 248 648 Q310 680 372 648 Q478 672 494 730 C486 900 462 1100 462 1420 L158 1420 C158 1100 134 900 126 730Z";
      (i("path", L({ d: Q, fill: Z[1] }), E), i("path", { d: Q, fill: "url(#" + l + "d)" }, E));
      var _ = i("clipPath", { id: l + "tee" }, n);
      i("path", { d: Q }, _);
      var P = i("g", { "clip-path": "url(#" + l + "tee)" }, E);
      ("tiger" === Z[4]
        ? ([-1, 1].forEach(function (t) {
            for (var e = 0; e < 6; e++) {
              var a = 760 + 95 * e;
              i(
                "path",
                {
                  d:
                    "M" +
                    (s + 200 * t) +
                    " " +
                    a +
                    " C" +
                    (s + 150 * t) +
                    " " +
                    (a + 4) +
                    " " +
                    (s + 130 * t) +
                    " " +
                    (a + 34) +
                    " " +
                    (s + t * (95 - (e % 2) * 18)) +
                    " " +
                    (a + 22),
                  stroke: Z[3],
                  "stroke-width": 15,
                  "stroke-linecap": "round",
                  fill: "none",
                  opacity: 0.9,
                },
                P,
              );
            }
          }),
          i("path", { d: "M110 1000 L510 1000 L510 1030 L110 1030Z", fill: Z[2], opacity: 0.9 }, P))
        : (i("path", { d: "M110 820 L510 820 L510 880 L110 880Z", fill: Z[2] }, P),
          i("path", { d: "M110 895 L510 895 L510 905 L110 905Z", fill: Z[2] }, P)),
        (i(
          "text",
          {
            x: s,
            y: "tiger" === Z[4] ? 960 : 1040,
            "text-anchor": "middle",
            "font-size": 120,
            "font-weight": 900,
            "font-family": "Arial Black, Arial, sans-serif",
            fill: "tiger" === Z[4] ? Z[2] : Z[1],
            stroke: "tiger" === Z[4] ? "#fff" : Z[2],
            "stroke-width": 6,
            "paint-order": "stroke",
          },
          P,
        ).textContent = Z[5]),
        i(
          "path",
          {
            d: "M248 648 Q310 688 372 648",
            stroke: Z[2],
            "stroke-width": 14,
            fill: "none",
            "stroke-linecap": "round",
          },
          E,
        ),
        [-1, 1].forEach(function (t) {
          (F("M" + (s + 152 * t) + " 716 Q" + (s + 186 * t) + " 850 " + (s + 170 * t) + " 975", x, 66),
            F("M" + (s + 150 * t) + " 714 Q" + (s + 172 * t) + " 770 " + (s + 178 * t) + " 830", Z[1], 88),
            i(
              "path",
              {
                d: "M" + (s + 136 * t) + " 828 L" + (s + 220 * t) + " 832",
                stroke: Z[2],
                "stroke-width": 10,
                "stroke-linecap": "round",
                transform: "rotate(" + -8 * t + " " + (s + 178 * t) + " 830)",
              },
              E,
            ));
        }),
        [-1, 1].forEach(function (t) {
          F("M" + (s + 170 * t) + " 975 Q" + (s + 132 * t) + " 1085 " + (s + 42 * t) + " 1112", x, 58);
        }),
        i("ellipse", L({ cx: 292, cy: 1118, rx: 44, ry: 29, fill: x }, 4), E),
        i("ellipse", L({ cx: 330, cy: 1108, rx: 44, ry: 28, fill: x }, 4), E));
    } else if (h) {
      var D = b[T % b.length],
        I = m[Math.floor(T / 6) % m.length],
        U = g[Math.floor(T / 18) % g.length];
      C = D[0] + ", " + I[0] + ", " + U[0];
      var j =
        "M122 728 Q138 668 246 640 L374 640 Q482 668 498 728 C490 900 462 1100 462 1420 L158 1420 C158 1100 130 900 122 728Z";
      (i("path", L({ d: j, fill: D[1] }), E),
        i("path", { d: j, fill: "url(#" + l + "d)" }, E),
        i("path", { d: "M246 640 L310 " + (U[1] ? 905 : 820) + " L374 640Z", fill: I[1] }, E),
        U[1] || i("path", { d: "M280 645 L310 700 L340 645 Q310 690 280 645Z", fill: x }, E),
        U[1] &&
          (i("path", { d: "M295 652 L325 652 L321 684 L299 684Z", fill: U[1] }, E),
          i("path", L({ d: "M299 684 L321 684 L332 880 L310 910 L288 880Z", fill: U[1] }, 3), E),
          i(
            "path",
            {
              d: "M302 700 L324 720 M296 760 L328 790 M292 830 L330 858",
              stroke: "#fff",
              "stroke-opacity": 0.16,
              "stroke-width": 5,
            },
            E,
          )),
        [-1, 1].forEach(function (t) {
          (i(
            "path",
            {
              d: "M" + (s + 48 * t) + " 628 L" + (s + 62 * t) + " 690 L" + (s + 12 * t) + " 664Z",
              fill: I[1],
              stroke: "#000",
              "stroke-opacity": 0.12,
              "stroke-width": 2,
            },
            E,
          ),
            i(
              "path",
              L(
                {
                  d:
                    "M" +
                    (s + 64 * t) +
                    " 640 L" +
                    (s + 96 * t) +
                    " 712 L" +
                    (s + 66 * t) +
                    " 748 L" +
                    (s + 6 * t) +
                    " 910 L" +
                    (s + 2 * t) +
                    " 905Z",
                  fill: D[1],
                },
                3,
              ),
              E,
            ),
            i(
              "path",
              {
                d:
                  "M" +
                  (s + 64 * t) +
                  " 640 L" +
                  (s + 96 * t) +
                  " 712 L" +
                  (s + 66 * t) +
                  " 748 L" +
                  (s + 6 * t) +
                  " 910",
                stroke: "#000",
                "stroke-opacity": 0.35,
                "stroke-width": 3,
                fill: "none",
              },
              E,
            ));
        }),
        [960, 1050].forEach(function (t) {
          i("circle", { cx: 314, cy: t, r: 7, fill: "#000", opacity: 0.45 }, E);
        }),
        i("path", { d: "M380 800 l44 -6", stroke: "#fff", "stroke-opacity": 0.5, "stroke-width": 4 }, E),
        [-1, 1].forEach(function (t) {
          F("M" + (s + 165 * t) + " 724 Q" + (s + 196 * t) + " 860 " + (s + 180 * t) + " 985", D[1], 78);
        }),
        [-1, 1].forEach(function (t) {
          (F("M" + (s + 180 * t) + " 985 Q" + (s + 140 * t) + " 1090 " + (s + 64 * t) + " 1108", D[1], 70),
            i(
              "path",
              {
                d: "M" + (s + 72 * t) + " 1104 l" + 14 * -t + " 4",
                stroke: I[1],
                "stroke-width": 16,
                "stroke-linecap": "round",
              },
              E,
            ));
        }),
        i("ellipse", L({ cx: 292, cy: 1118, rx: 44, ry: 29, fill: x }, 4), E),
        i("ellipse", L({ cx: 330, cy: 1108, rx: 44, ry: 28, fill: x }, 4), E));
    } else {
      var O = r.dress ? Object.assign(y(T), r.dress) : y(T),
        B = p[O.col][1];
      ((C =
        p[O.col][0] +
        ", " +
        u[O.neck] +
        ", " +
        v[O.sleeve] +
        (O.belt ? ", pásek" : "") +
        (O.necklace && 4 !== O.neck ? ", přívěsek" : "")),
        i(
          "path",
          L({ d: "M152 705 Q185 645 270 632 L350 632 Q435 645 468 705 L450 830 L170 830Z", fill: x }, 4),
          E,
        ),
        i(
          "path",
          {
            d: "M250 700 Q280 690 298 705 M370 700 Q340 690 322 705",
            stroke: M,
            "stroke-opacity": 0.22,
            "stroke-width": 3,
            fill: "none",
          },
          E,
        ));
      var N = [
          "L242 642 Q310 735 378 642",
          "L248 640 L310 790 L372 640",
          "L180 668 Q310 702 440 668",
          "L236 646 L236 738 L384 738 L384 646",
          "L264 598 Q310 612 356 598",
        ][O.neck],
        V =
          "M150 712 Q165 668 " +
          (s - (2 === O.neck ? 132 : 90)) +
          " " +
          (2 === O.neck ? 668 : 650) +
          " " +
          N +
          " Q455 668 470 712 C462 860 412 1010 406 1175 C412 1235 436 1310 448 1420 L172 1420 C184 1310 208 1235 214 1175 C208 1010 158 860 150 712Z";
      (i("path", L({ d: V, fill: B }), E),
        i("path", { d: V, fill: "url(#" + l + "d)" }, E),
        i(
          "path",
          {
            d: "M240 900 Q270 960 250 1060 M380 900 Q350 960 370 1060",
            stroke: "#000",
            "stroke-opacity": 0.1,
            "stroke-width": 6,
            fill: "none",
          },
          E,
        ),
        O.belt &&
          i(
            "path",
            { d: "M212 1160 Q310 1172 408 1160 L407 1188 Q310 1200 213 1188Z", fill: "#000", opacity: 0.32 },
            E,
          ),
        O.necklace &&
          4 !== O.neck &&
          (i(
            "path",
            { d: "M262 640 Q310 700 358 640", stroke: "#e9c46a", "stroke-width": 3, fill: "none" },
            E,
          ),
          i("circle", { cx: s, cy: 671, r: 6, fill: "#e9c46a", stroke: "#b8902f", "stroke-width": 1.5 }, E)),
        [-1, 1].forEach(function (t) {
          var e = "M" + (s + 150 * t) + " 712 Q" + (s + 182 * t) + " 850 " + (s + 168 * t) + " 975";
          (F(e, x, 62),
            1 === O.sleeve &&
              F("M" + (s + 150 * t) + " 712 Q" + (s + 165 * t) + " 760 " + (s + 170 * t) + " 800", B, 70),
            2 === O.sleeve && F(e, B, 68));
        }),
        [-1, 1].forEach(function (t) {
          (F("M" + (s + 168 * t) + " 975 Q" + (s + 130 * t) + " 1085 " + (s + 40 * t) + " 1112", x, 54),
            2 === O.sleeve &&
              F("M" + (s + 168 * t) + " 975 Q" + (s + 140 * t) + " 1060 " + (s + 78 * t) + " 1100", B, 60));
        }),
        i("ellipse", L({ cx: 294, cy: 1114, rx: 40, ry: 27, fill: x }, 4), E),
        i("ellipse", L({ cx: 328, cy: 1104, rx: 40, ry: 26, fill: x }, 4), E));
    }
    [-6, 8, 22].forEach(function (t) {
      i(
        "path",
        {
          d: "M" + (s + t) + " 1092 q6 12 2 26",
          stroke: M,
          "stroke-opacity": 0.3,
          "stroke-width": 2,
          fill: "none",
        },
        E,
      );
    });
    var G = i("g", {}, E);
    [-1, 1].forEach(function (t) {
      (i("ellipse", L({ cx: s + 112 * t, cy: 428, rx: 19, ry: 34, fill: x }, 4), G),
        i(
          "path",
          {
            d: "M" + (s + 108 * t) + " 410 q" + 10 * t + " 16 0 34",
            stroke: M,
            "stroke-opacity": 0.3,
            "stroke-width": 3,
            fill: "none",
          },
          G,
        ));
    });
    var H = h
      ? "M196 340 C192 472 212 540 268 566 Q310 580 352 566 C408 540 428 472 424 340 C420 228 200 228 196 340Z"
      : "M198 340 C194 460 238 550 310 568 C382 550 426 460 422 340 C418 228 202 228 198 340Z";
    if (
      (i("path", L({ d: H, fill: x }), G),
      i("path", { d: H, fill: "url(#" + l + "f)" }, G),
      [-1, 1].forEach(function (t) {
        i(
          "path",
          {
            d: "M" + (s + 104 * t) + " 420 Q" + (s + 92 * t) + " 500 " + (s + 52 * t) + " 540",
            stroke: M,
            "stroke-opacity": 0.1,
            "stroke-width": 16,
            fill: "none",
            "stroke-linecap": "round",
          },
          G,
        );
      }),
      i("ellipse", { cx: s, cy: 550, rx: 26, ry: 9, fill: "#fff", opacity: 0.12 }, G),
      h ||
        ([-1, 1].forEach(function (t) {
          i("ellipse", { cx: s + 64 * t, cy: 474, rx: 27, ry: 14, fill: "#e46a7a", opacity: 0.18 }, G);
        }),
        [-1, 1].forEach(function (t) {
          i(
            "circle",
            { cx: s + 114 * t, cy: 458, r: 6, fill: "#e9c46a", stroke: "#b8902f", "stroke-width": 2 },
            G,
          );
        })),
      h && r.beard)
    ) {
      (i(
        "path",
        {
          d: "M202 460 C212 540 264 572 310 578 C356 572 408 540 418 460 C390 504 354 492 310 496 C266 492 230 504 202 460Z",
          fill: w,
          opacity: "short" === r.beard ? 0.6 : 0.2,
        },
        G,
      ),
        i(
          "path",
          {
            d: "M276 502 Q310 488 344 502",
            stroke: w,
            "stroke-opacity": "short" === r.beard ? 0.7 : 0.25,
            "stroke-width": 10,
            fill: "none",
            "stroke-linecap": "round",
          },
          G,
        ));
    }
    var X = G.childNodes.length,
      Y = i("g", {}, G),
      VICKA = [],
      K = r.eye || "#5b3a29";
    ([-1, 1].forEach(function (t) {
      var a = s + 48 * t,
        o = 406,
        c = i("g", {}, Y);
      if ("anime" === e.eye)
        (c.setAttribute(
          "transform",
          "translate(" + a + " " + o + ") scale(1.15) translate(" + -a + " " + -o + ")",
        ),
          i("ellipse", L({ cx: a, cy: o, rx: 30, ry: 40, fill: "#fff" }, 3), c),
          i("ellipse", { cx: a, cy: 410, rx: 21, ry: 30, fill: K }, c),
          i("ellipse", { cx: a, cy: 408, rx: 10, ry: 13, fill: "#140a28" }, c),
          i("circle", { cx: a + 8, cy: 392, r: 7, fill: "#fff" }, c),
          i(
            "path",
            {
              d: "M" + (a - 32) + " 380 Q" + a + " 356 " + (a + 34) + " 378",
              stroke: "#2b1b17",
              "stroke-width": 6,
              fill: "none",
              "stroke-linecap": "round",
            },
            c,
          ));
      else if ("cartoon" === e.eye)
        (c.setAttribute(
          "transform",
          "translate(" + a + " " + o + ") scale(1.2) translate(" + -a + " " + -o + ")",
        ),
          i("ellipse", L({ cx: a, cy: o, rx: 24, ry: 28, fill: "#fff" }, 4), c),
          i("circle", { cx: a, cy: 408, r: 8, fill: "#141414" }, c),
          i(
            "path",
            {
              d: "M" + (a - 22) + " 368 Q" + a + " 358 " + (a + 22) + " 368",
              stroke: "#141414",
              "stroke-width": 4,
              fill: "none",
              "stroke-linecap": "round",
            },
            c,
          ));
      if ("anime" === e.eye || "cartoon" === e.eye) {
        var zaklad = c.getAttribute("transform");
        VICKA.push(function (b) {
          c.setAttribute("transform", zaklad + " translate(0 " + (o + 8) * 0.94 * b + ") scale(1 " + (1 - 0.94 * b).toFixed(3) + ")");
        });
      } else {
        var f = h ? 1.18 : 1.32;
        c.setAttribute(
          "transform",
          "translate(" + a + " " + o + ") scale(" + f + ") translate(" + -a + " " + -o + ")",
        );
        var d =
            "M" +
            (a - 27) +
            " " +
            o +
            " C" +
            (a - 14) +
            " 389 " +
            (a + 14) +
            " 389 " +
            (a + 27) +
            " " +
            o +
            " C" +
            (a + 14) +
            " 418 " +
            (a - 14) +
            " 418 " +
            (a - 27) +
            " " +
            o +
            "Z",
          p = l + "e" + t,
          u = i("clipPath", { id: p }, n);
        (i("path", { d: d }, u),
          i(
            "path",
            {
              d: "M" + (a - 30) + " 402 C" + (a - 14) + " 376 " + (a + 14) + " 376 " + (a + 30) + " 402Z",
              fill: h ? M : "#a0607a",
              opacity: h ? 0.12 : 0.18,
            },
            c,
          ),
          i("path", { d: d, fill: "#fbfbfb" }, c));
        var VK, VR, VL = null, v = i("g", { "clip-path": "url(#" + p + ")" }, c),
          y = i("radialGradient", { id: p + "i" }, n);
        if (
          (i("stop", { offset: 0.35, "stop-color": K }, y),
          i("stop", { offset: 1, "stop-color": "#111", "stop-opacity": 0.9 }, y),
          i("circle", { cx: a, cy: 405, r: 11.5, fill: "url(#" + p + "i)" }, v),
          i("circle", { cx: a, cy: 405, r: 5, fill: "#111" }, v),
          i("circle", { cx: a + 4, cy: 401, r: 2.8, fill: "#fff" }, v),
          i("ellipse", { cx: a, cy: 393, rx: 30, ry: 9, fill: "#3a2a30", opacity: 0.16 }, v),
          i("circle", { cx: a - 4, cy: 409, r: 1.7, fill: "#fff", opacity: 0.6 }, v),
          i(
            "path",
            {
              d:
                "M" +
                (a - 27) +
                " 397 C" +
                (a - 14) +
                " 391 " +
                (a + 14) +
                " 391 " +
                (a + 27) +
                " 397 L" +
                (a + 27) +
                " 386 L" +
                (a - 27) +
                " 386Z",
              fill: "#000",
              opacity: 0.08,
              "clip-path": "url(#" + p + ")",
            },
            c,
          ),
          (VK = i("path", { d: "", fill: x, "clip-path": "url(#" + p + ")" }, c)),
          (VR = i(
            "path",
            {
              d:
                "M" +
                (a - 27) +
                " " +
                o +
                " C" +
                (a - 14) +
                " 389 " +
                (a + 14) +
                " 389 " +
                (a + 27) +
                " " +
                o,
              stroke: "#24150f",
              "stroke-width": h ? 3.5 : 4.5,
              fill: "none",
              "stroke-linecap": "round",
            },
            c,
          )),
          i(
            "path",
            {
              d: "M" + (a - 22) + " 386 C" + (a - 8) + " 378 " + (a + 10) + " 378 " + (a + 24) + " 387",
              stroke: M,
              "stroke-opacity": 0.35,
              "stroke-width": 2,
              fill: "none",
            },
            c,
          ),
          !h)
        ) {
          var b = a + 26 * t;
          VL = i("g", {}, c);
          [0, 1, 2].forEach(function (e) {
            i(
              "path",
              {
                d: "M" + (b - t * e * 7) + " " + (404 - 4 * e) + " l" + 7 * t + " -6",
                stroke: "#24150f",
                "stroke-width": 2.5,
                "stroke-linecap": "round",
              },
              VL,
            );
          });
        }
        i(
          "path",
          {
            d: "M" + (a - 20) + " 415 Q" + a + " 420 " + (a + 20) + " 415",
            stroke: M,
            "stroke-opacity": 0.35,
            "stroke-width": 1.5,
            fill: "none",
          },
          c,
        );
        VICKA.push(function (b) {
          /* víčko sjíždí po oku, řasy s ním; dole se potká se spodním víčkem */
          var y = (389 + 31 * b).toFixed(1),
            hr = "C" + (a - 14) + " " + y + " " + (a + 14) + " " + y + " " + (a + 27) + " " + o;
          (VL && VL.setAttribute("transform", b ? "translate(0 " + (11 * b).toFixed(1) + ") rotate(" + (24 * b * t).toFixed(1) + " " + (a + 26 * t) + " " + o + ")" : ""),
            VK.setAttribute("d", b < 0.02 ? "" : "M" + (a - 27) + " " + o + " " + hr + " L" + (a + 30) + " 376 L" + (a - 30) + " 376Z"),
            VR.setAttribute("d", "M" + (a - 27) + " " + o + " " + hr));
        });
      }
      var m = r.gray && !h ? "#8f8a85" : h ? w : "#3a2620";
      i(
        "path",
        {
          d: h
            ? "M" + (a - 38 * t) + " 366 Q" + (a - 4 * t) + " 354 " + (a + 34 * t) + " 362"
            : "M" + (a - 34 * t) + " 368 Q" + (a - 2 * t) + " 350 " + (a + 34 * t) + " 365",
          stroke: m,
          "stroke-width": h ? 9 : 5,
          fill: "none",
          "stroke-linecap": "round",
        },
        G,
      );
    }),
      i(
        "path",
        {
          d: "M306 430 Q301 458 296 472 Q310 482 324 472",
          stroke: M,
          "stroke-opacity": 0.4,
          "stroke-width": 2.5,
          fill: "none",
          "stroke-linecap": "round",
        },
        G,
      ),
      [-1, 1].forEach(function (t) {
        i("ellipse", { cx: s + 8 * t, cy: 474, rx: 4.5, ry: 2.6, fill: M, opacity: 0.35 }, G);
      }),
      i(
        "path",
        {
          d: "M316 420 Q322 448 320 464",
          stroke: M,
          "stroke-opacity": 0.12,
          "stroke-width": 8,
          fill: "none",
        },
        G,
      ),
      i("ellipse", { cx: 308, cy: 448, rx: 5, ry: 20, fill: "#fff", opacity: 0.14 }, G),
      i(
        "path",
        { d: "M304 486 L305 502 M316 486 L315 502", stroke: M, "stroke-opacity": 0.12, "stroke-width": 2 },
        G,
      ));
    var W = h ? "#b5726b" : "normal" === e.eye ? "#c25268" : "#d0566e",
      J = i("g", r.smile ? { display: "none" } : {}, G),
      $ = null,
      tt = null;
    if (r.smile) {
      var et = i("g", {}, G);
      $ = i("path", { fill: "#4a1820" }, et);
      var it = i("clipPath", { id: l + "sm" }, n),
        at = i("path", {}, it),
        rt = i("g", { "clip-path": "url(#" + l + "sm)" }, et),
        ot = i("linearGradient", { id: l + "tg", x1: 0, y1: 0, x2: 0, y2: 1 }, n);
      (i("stop", { offset: 0, "stop-color": "#f4efe6" }, ot),
        i("stop", { offset: 1, "stop-color": "#ffffff" }, ot),
        i("path", { d: "M270 498 L350 498 L346 519 Q310 524 274 519Z", fill: "url(#" + l + "tg)" }, rt),
        i(
          "path",
          { d: "M310 502 L310 520", stroke: "#d9d3c8", "stroke-width": 1, "stroke-opacity": 0.7 },
          rt,
        ),
        i("ellipse", { cx: 272, cy: d, rx: 9, ry: 12, fill: "#4a1820", opacity: 0.18 }, rt),
        i("ellipse", { cx: 348, cy: d, rx: 9, ry: 12, fill: "#4a1820", opacity: 0.18 }, rt));
      var nt = i(
        "path",
        {
          fill: "none",
          stroke: W,
          "stroke-width": 5,
          "stroke-linecap": "round",
          "stroke-linejoin": "round",
          opacity: 0.95,
        },
        et,
      );
      tt = i("path", { fill: W, stroke: "none" }, et);
      var lt = function (t) {
        var e =
          "M271 505 Q291 497 310 501 Q329 497 349 505 Q338 " +
          (d + 0.95 * t) +
          " " +
          s +
          " " +
          (d + t) +
          " Q282 " +
          (d + 0.95 * t) +
          " 271 505Z";
        ($.setAttribute("d", e),
          at.setAttribute("d", e),
          nt.setAttribute("d", "M268 504 Q291 496 310 500 Q329 496 352 504"),
          tt.setAttribute(
            "d",
            "M272 506 Q282 " +
              (d + 0.98 * t) +
              " " +
              s +
              " " +
              (d + t + 1) +
              " Q338 " +
              (d + 0.98 * t) +
              " 348 506 Q340 " +
              (d + t + 11) +
              " " +
              s +
              " " +
              (d + t + 12) +
              " Q280 " +
              (d + t + 11) +
              " 272 506Z",
          ));
      };
      (lt(13), (et.smileShape = lt), (J.smile = et));
    }
    var ct = i("ellipse", { cx: s, cy: 514, rx: 22, ry: 1, fill: "#5a1e26" }, J),
      st = i("ellipse", { cx: s, cy: 511, rx: r.smile ? 21 : 17, ry: 0, fill: "#fff" }, J),
      ft = h ? 8 : 13;
    i(
      "path",
      L(
        {
          d:
            "M279 512 C294 " +
            (d - ft) +
            " 305 " +
            (d - ft + 4) +
            " " +
            s +
            " 507 C315 " +
            (d - ft + 4) +
            " 326 " +
            (d - ft) +
            " 341 " +
            d +
            " C325 514 295 514 279 " +
            d +
            "Z",
          fill: W,
        },
        3,
      ),
      J,
    );
    var dt = h ? 13 : 18,
      ht = i(
        "path",
        L(
          {
            d: "M282 514 C295 " + (d + dt) + " 325 " + (d + dt) + " 338 514 C325 518 295 518 282 514Z",
            fill: W,
          },
          3,
        ),
        J,
      );
    (i("ellipse", { cx: 316, cy: 522, rx: 9, ry: 2.5, fill: "#fff", opacity: 0.25 }, ht),
      r.smile &&
        [-1, 1].forEach(function (t) {
          (i(
            "path",
            {
              d: "M" + (s + 40 * t) + " 510 q" + 8 * t + " -4 " + 10 * t + " -12",
              stroke: M,
              "stroke-opacity": 0.5,
              "stroke-width": 3,
              fill: "none",
              "stroke-linecap": "round",
            },
            G,
          ),
            i(
              "path",
              {
                d: "M" + (s + 30 * t) + " 470 Q" + (s + 52 * t) + " 492 " + (s + 50 * t) + " 518",
                stroke: M,
                "stroke-opacity": 0.25,
                "stroke-width": 3,
                fill: "none",
              },
              G,
            ),
            i("ellipse", { cx: s + 66 * t, cy: 466, rx: 24, ry: 13, fill: "#e46a7a", opacity: 0.16 }, G));
        }),
      i(
        "path",
        {
          d: "M292 538 Q310 544 328 538",
          stroke: M,
          "stroke-opacity": 0.15,
          "stroke-width": 4,
          fill: "none",
        },
        G,
      ));
    var pt = G.childNodes.length;
    if (h) {
      if ("broccoli" === r.hs) {
        i(
          "path",
          {
            d: "M194 390 C184 250 250 210 310 210 C370 210 436 250 426 390 C414 320 390 290 310 288 C230 290 206 320 194 390Z",
            fill: w,
            opacity: 0.45,
          },
          G,
        );
        var ut = [
          [-92, -150, 34],
          [-62, -176, 38],
          [-26, -190, 40],
          [12, -194, 40],
          [50, -184, 38],
          [84, -162, 34],
          [-74, -128, 30],
          [-40, -150, 34],
          [0, -158, 36],
          [40, -152, 34],
          [76, -132, 30],
          [-44, -214, 32],
          [-6, -226, 34],
          [32, -218, 32],
          [64, -200, 28],
          [-80, -192, 26],
        ];
        (ut.forEach(function (t) {
          i("circle", L({ cx: s + t[0], cy: f + t[1], r: t[2], fill: w }, 3), G);
        }),
          ut.forEach(function (t, e) {
            e % 2 == 0 &&
              i(
                "circle",
                {
                  cx: s + t[0] - 0.25 * t[2],
                  cy: f + t[1] - 0.3 * t[2],
                  r: 0.35 * t[2],
                  fill: "#fff",
                  opacity: 0.12,
                },
                G,
              );
          }),
          i(
            "path",
            {
              d: "M210 282 Q310 304 410 282",
              stroke: w,
              "stroke-width": 14,
              fill: "none",
              "stroke-linecap": "round",
            },
            G,
          ));
      } else {
        var vt =
          "curly" === r.hs
            ? null
            : "M194 390 C184 250 250 204 310 206 C382 204 436 250 426 390 C418 330 406 296 372 284" +
              ("side" === r.hs ? " C320 272 270 300 240 282" : " C320 292 260 288 220 292") +
              " C206 312 200 350 194 390Z";
        if (vt)
          (i("path", L({ d: vt, fill: w }), G),
            "side" === r.hs &&
              i(
                "path",
                {
                  d: "M264 214 Q254 250 240 282",
                  stroke: "#000",
                  "stroke-opacity": 0.3,
                  "stroke-width": 4,
                  fill: "none",
                },
                G,
              ),
            i(
              "path",
              {
                d: "M250 232 C300 214 360 222 400 260",
                stroke: "url(#" + l + "h)",
                "stroke-width": 12,
                fill: "none",
                "stroke-linecap": "round",
              },
              G,
            ));
        else {
          i("path", L({ d: "M196 380 C186 250 434 250 424 380 L410 320 L210 320Z", fill: w }), G);
          for (var yt = 0; yt < 13; yt++) {
            var bt = Math.PI * (1.05 + (0.9 * yt) / 12);
            i(
              "circle",
              L(
                {
                  cx: s + 118 * Math.cos(bt) * 0.98,
                  cy: 338 + 118 * Math.sin(bt) * 1.08,
                  r: 30 + (yt % 3) * 4,
                  fill: w,
                },
                3,
              ),
              G,
            );
          }
        }
      }
      ([-1, 1].forEach(function (t) {
        i(
          "path",
          {
            d:
              "M" +
              (s + 108 * t) +
              " 356 Q" +
              (s + 114 * t) +
              " 392 " +
              (s + 107 * t) +
              " 412 Q" +
              (s + 101 * t) +
              " 402 " +
              (s + 100 * t) +
              " 360Z",
            fill: w,
          },
          G,
        );
      }),
        r.gray &&
          [-1, 1].forEach(function (t) {
            i(
              "path",
              {
                d:
                  "M" +
                  (s + 112 * t) +
                  " 330 L" +
                  (s + 112 * t) +
                  " 422 L" +
                  (s + 100 * t) +
                  " 422 L" +
                  (s + 98 * t) +
                  " 330Z",
                fill: "#c9c4be",
                opacity: 0.85,
              },
              G,
            );
          }));
    } else
      (i(
        "path",
        L({
          d:
            "M190 365 C182 235 355 195 434 295 C442 345 436 425 430 " +
            (f + ("updo" === r.hs || "ponytail" === r.hs ? 10 : 70)) +
            " C416 385 390 322 332 304 C282 338 228 348 190 365Z",
          fill: w,
        }),
        G,
      ),
        "ponytail" === r.hs &&
          (i(
            "path",
            {
              d: "M206 370 C192 430 198 480 214 512",
              stroke: w,
              "stroke-width": 9,
              fill: "none",
              "stroke-linecap": "round",
            },
            G,
          ),
          i(
            "ellipse",
            L({ cx: 384, cy: 208, rx: 20, ry: 26, fill: "#2f7d5b", transform: "rotate(35 384 208)" }, 3),
            G,
          )),
        "updo" !== r.hs &&
          "ponytail" !== r.hs &&
          i(
            "path",
            L({
              d:
                "M190 360 C170 440 178 535 198 " +
                (f + ("bob" === r.hs ? 165 : 200)) +
                " C209 525 211 440 210 382Z",
              fill: w,
            }),
            G,
          ),
        "bob" === r.hs &&
          i("path", L({ d: "M428 380 C448 450 444 530 422 565 C414 510 414 440 412 390Z", fill: w }), G),
        i(
          "path",
          {
            d: "M240 270 C300 235 370 250 410 295",
            stroke: "url(#" + l + "h)",
            "stroke-width": 14,
            fill: "none",
            "stroke-linecap": "round",
          },
          G,
        ));
    if ("curly" !== r.hs && "broccoli" !== r.hs) {
      for (
        var mt = i("g", { fill: "none", "stroke-linecap": "round" }, G),
          gt = "ponytail" === r.hs || "updo" === r.hs,
          kt = 0;
        kt < (h ? 3 : gt ? 4 : 6);
        kt++
      ) {
        var xt = (gt ? 100 : 112) - 8 * kt,
          wt = (gt ? 104 : 130) - 9 * kt,
          Mt = [s - 0.93 * xt, 338 - 0.28 * wt],
          Lt = [s + 0.93 * xt, 338 - 0.28 * wt];
        i(
          "path",
          {
            d:
              "M" +
              Mt[0].toFixed(1) +
              " " +
              Mt[1].toFixed(1) +
              " A" +
              xt +
              " " +
              wt +
              " 0 0 1 " +
              Lt[0].toFixed(1) +
              " " +
              Lt[1].toFixed(1),
            stroke: kt % 2 ? "#000" : "#fff",
            "stroke-opacity": kt % 2 ? 0.1 : 0.09,
            "stroke-width": 2.4,
          },
          mt,
        );
      }
      h ||
        "updo" === r.hs ||
        "ponytail" === r.hs ||
        [-1, 1].forEach(function (t) {
          [0, 1, 2].forEach(function (e) {
            i(
              "path",
              {
                d:
                  "M" +
                  (s + t * (116 + 6 * e)) +
                  " 390 Q" +
                  (s + t * (126 + 5 * e)) +
                  " 460 " +
                  (s + t * (118 + 4 * e)) +
                  " 512",
                stroke: e % 2 ? "#000" : "#fff",
                "stroke-opacity": 0.1,
                "stroke-width": 2.2,
              },
              mt,
            );
          });
        });
    }
    if (
      (r.gray &&
        !h &&
        i(
          "path",
          {
            d: "M240 250 C290 222 350 230 390 260",
            stroke: "#fff",
            "stroke-opacity": 0.25,
            "stroke-width": 10,
            fill: "none",
          },
          G,
        ),
      r.glasses)
    ) {
      var qt = i("g", { opacity: 0.95 }, G);
      ([-1, 1].forEach(function (t) {
        (i(
          "rect",
          {
            x: s + 48 * t - 38,
            y: 378,
            width: 76,
            height: 50,
            rx: 16,
            fill: "#fff",
            "fill-opacity": 0.08,
            stroke: "#2a2a2e",
            "stroke-width": 5,
          },
          qt,
        ),
          i(
            "path",
            {
              d: "M" + (s + 86 * t) + " 392 L" + (s + 110 * t) + " 406",
              stroke: "#2a2a2e",
              "stroke-width": 5,
            },
            qt,
          ));
      }),
        i(
          "path",
          { d: "M300 398 Q310 390 320 398", stroke: "#2a2a2e", "stroke-width": 5, fill: "none" },
          qt,
        ));
    }
    if (r.faceW && 1 !== r.faceW)
      for (
        var At = i(
          "g",
          { transform: "translate(310 0) scale(" + r.faceW + " 1) translate(" + -s + " 0)" },
          G,
        );
        G.firstChild !== At;
      )
        At.appendChild(G.firstChild);
    var Et = i("g", {}, G);
    ([].slice.call(G.childNodes, X, pt).forEach(function (t) {
      Et.appendChild(t);
    }),
      G.insertBefore(Et, G.childNodes[X] || null));
    var Tt = { y: 0, p: 0, b: 0 },
      USTA = null;
    /* Ústa podle hlásek: horní a dolní ret, dutina, zuby a jazyk se přepočítají z hodnot tvaru (viz NTV_USTA). */
    function novaUsta() {
      (J.setAttribute("display", "none"), J.smile && J.smile.setAttribute("display", "none"));
      var q = i("g", {}, J.parentNode);
      J.parentNode.insertBefore(q, J.nextSibling);
      var id = l + "ust",
        cp = i("path", {}, i("clipPath", { id: id }, n)),
        dut = i("path", { fill: "#4a1820" }, q),
        vn = i("g", { "clip-path": "url(#" + id + ")" }, q),
        jaz = i("ellipse", { cx: s, cy: 530, rx: 16, ry: 8, fill: "#c4606c" }, vn),
        zub = i("path", { fill: "#fbf8f3" }, vn),
        zub2 = i("path", { fill: "#efe9e0" }, vn),
        dol = i("path", L({ fill: W }, 2.5), q),
        lesk = i("ellipse", { cx: s + 5, cy: 522, rx: 8, ry: 1.8, fill: "#fff", opacity: 0.25 }, q),
        hor = i("path", L({ fill: W }, 2.5), q),
        tlH = h ? 5.5 : 8,
        tlD = h ? 8 : 11.5,
        us = r.smile ? 1 : 0.35;
      function N(t) {
        return t.toFixed(1);
      }
      return function (V) {
        var kul = Math.max(0, -V.w),
          sir = Math.max(0, V.w),
          w = (r.smile ? 34 : 31) * (1 + 0.16 * sir - 0.44 * kul - 0.05 * V.o),
          y = 511,
          ry = y - 3.5 * us * (1 - kul) - 1.5 * sir,
          k = 0.55 + 0.3 * kul,
          nah = 1.5 * V.z * (1 - V.p) + 3 * V.o + 2.2 * V.f,
          dolu = 23 * V.o * (1 - 0.8 * V.f) + (V.f ? 1.5 * V.f : 0),
          st = 1 - 0.42 * V.p,
          tH = tlH * st * (1 + 0.25 * kul),
          tD = tlD * st * (1 + 0.2 * kul) * (1 - 0.5 * V.f),
          iw = w - 3,
          a = y - 1.33 * nah,
          b = y + 1.33 * dolu + (1 - V.o) * 2.2 * us;
        nah + dolu < 0.8 && (a = b);
        var vnitrH = "C" + N(s - iw * k) + " " + N(a) + " " + N(s + iw * k) + " " + N(a) + " " + N(s + iw) + " " + N(ry),
          otvor = "M" + N(s - iw) + " " + N(ry) + " " + vnitrH + " C" + N(s + iw * k) + " " + N(b) + " " + N(s - iw * k) + " " + N(b) + " " + N(s - iw) + " " + N(ry) + "Z",
          hr = y - nah,
          dr = y + dolu;
        (dut.setAttribute("d", otvor),
          cp.setAttribute("d", otvor),
          zub.setAttribute(
            "d",
            V.z > 0.05
              ? "M" + N(s - w) + " 480 L" + N(s + w) + " 480 L" + N(s + w * 0.8) + " " + N(hr + 2 + 6.5 * V.z) + " Q" + s + " " + N(hr + 4 + 7 * V.z) + " " + N(s - w * 0.8) + " " + N(hr + 2 + 6.5 * V.z) + "Z"
              : "",
          ),
          /* dolní zuby jen u roztažených hlásek (i, s, e) */
          zub2.setAttribute("d", V.z > 0.8 && !V.f && V.o > 0.05 ? "M" + N(s - w * 0.62) + " " + N(dr - 3) + " Q" + s + " " + N(dr - 1) + " " + N(s + w * 0.62) + " " + N(dr - 3) + " L" + N(s + w * 0.62) + " 560 L" + N(s - w * 0.62) + " 560Z" : ""),
          jaz.setAttribute("rx", N(w * 0.6)),
          jaz.setAttribute("cy", N(dr + 5 - 9 * V.j * V.o)),
          jaz.setAttribute("ry", N(4 + 5 * V.o + 3 * V.j)),
          hor.setAttribute(
            "d",
            "M" + N(s - w) + " " + N(ry) +
              " C" + N(s - w * 0.62) + " " + N(a - tH * 0.9) + " " + N(s - w * 0.32) + " " + N(hr - tH * 1.35) + " " + s + " " + N(hr - tH * 0.85) +
              " C" + N(s + w * 0.32) + " " + N(hr - tH * 1.35) + " " + N(s + w * 0.62) + " " + N(a - tH * 0.9) + " " + N(s + w) + " " + N(ry) +
              " L" + N(s + iw) + " " + N(ry) +
              " C" + N(s + iw * k) + " " + N(a) + " " + N(s - iw * k) + " " + N(a) + " " + N(s - iw) + " " + N(ry) + "Z",
          ),
          dol.setAttribute(
            "d",
            "M" + N(s - w + 1) + " " + N(ry) +
              " C" + N(s - w * 0.66) + " " + N(b + tD * 1.33) + " " + N(s + w * 0.66) + " " + N(b + tD * 1.33) + " " + N(s + w - 1) + " " + N(ry) +
              " L" + N(s + iw) + " " + N(ry) +
              " C" + N(s + iw * k) + " " + N(b) + " " + N(s - iw * k) + " " + N(b) + " " + N(s - iw) + " " + N(ry) + "Z",
          ),
          lesk.setAttribute("cy", N(dr + tD * 0.55)),
          lesk.setAttribute("rx", N(w * 0.26)));
      };
    }
    return {
      head: G,
      eyes: Y,
      look: function (t, e) {
        ((t = Math.max(-1, Math.min(1, t))),
          (e = Math.max(-1, Math.min(1, e || 0))),
          (Math.abs(t - Tt.y) < 0.004 && Math.abs(e - Tt.p) < 0.004) ||
            ((Tt.y = t),
            (Tt.p = e),
            Et.setAttribute(
              "transform",
              "translate(" +
                (s + 12 * t).toFixed(2) +
                " " +
                (6 * e).toFixed(2) +
                ") scale(" +
                (1 - 0.05 * Math.abs(t)).toFixed(3) +
                " 1) translate(" +
                -s +
                " 0)",
            )));
      },
      setBlink: function (b) {
        ((b = b < 0.01 ? 0 : b),
          b !== Tt.b &&
            ((Tt.b = b),
            VICKA.forEach(function (f) {
              f(b);
            })));
      },
      setViseme: function (V) {
        USTA || (USTA = novaUsta());
        USTA(V);
      },
      setMouth: function (t) {
        var e = 15 * t;
        (ct.setAttribute("ry", (1 + 0.75 * e).toFixed(1)),
          ct.setAttribute("cy", (514 + 0.45 * e).toFixed(1)),
          ct.setAttribute("rx", (21 + 5 * t).toFixed(1)),
          st.setAttribute(
            "ry",
            r.smile
              ? Math.max(5.5, Math.min(7, 5 + 0.2 * e)).toFixed(1)
              : e > 3
                ? Math.min(5, 0.3 * e).toFixed(1)
                : 0,
          ),
          r.smile && J.smile && J.smile.smileShape(13 + 16 * t),
          ht.setAttribute("transform", "translate(0 " + e.toFixed(1) + ")"));
      },
      cx: s,
      cy: f,
      dress: C,
      persona: r,
      root: E,
    };
  }
  var M,
    L = (M = document.currentScript) && M.src ? M.src.replace(/[^\/]*$/, "") : "assets/";
  function q(e, i) {
    if (!e || !e.photo || !t.PresenterRig) return null;
    var a,
      r = {};
    for (a in e.photo) r[a] = e.photo[a];
    for (a in ((r.atlas = L + e.photo.rig),
    (r.rest = L + e.photo.rest),
    (r.alt = e.name + " – postava vytvořená umělou inteligencí"),
    i || {}))
      r[a] = i[a];
    return r;
  }
  function A(t) {
    var e = "lg" + Math.random().toString(36).slice(2);
    return (
      '<svg class="' +
      (t || "") +
      '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" aria-hidden="true"><defs><linearGradient id="' +
      e +
      '" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#2b7bf0"/><stop offset="1" stop-color="#0b3d91"/></linearGradient></defs><rect x="3" y="3" width="94" height="94" rx="26" fill="url(#' +
      e +
      ')"/><path d="M42 80 C18 66 12 47 20 34 C28 21 43 25 45 36 C49 23 66 21 72 34 C80 49 65 68 42 80Z" fill="#fff"/><path d="M42 80 L37 91" stroke="#fff" stroke-width="5" stroke-linecap="round"/><path d="M43 73 C44 59 49 46 58 36 M47 58 L36 50 M51 49 L62 46" stroke="#2b7bf0" stroke-width="3.2" fill="none" stroke-linecap="round"/><path d="M70 22 A14 14 0 0 1 84 36" stroke="#fff" stroke-width="5" fill="none" stroke-linecap="round"/><path d="M70 11 A25 25 0 0 1 93 34" stroke="#fff" stroke-width="5" fill="none" stroke-linecap="round" opacity=".75"/><circle cx="70" cy="36" r="5.5" fill="#ff3b4e"/></svg>'
    );
  }
  var E = [
    [1, 1, "Den obnovy samostatného českého státu"],
    [5, 8, "Den vítězství"],
    [7, 5, "Den slovanských věrozvěstů Cyrila a Metoděje"],
    [7, 6, "Den upálení mistra Jana Husa"],
    [9, 28, "Den české státnosti"],
    [10, 28, "Den vzniku samostatného československého státu"],
    [11, 17, "Den boje za svobodu a demokracii a Mezinárodní den studentstva"],
  ];
  function T(t, e, i) {
    var a = i.getFullYear(),
      r = new Date(a, t - 1, e, 0, 0, 0);
    return (r <= i && (r = new Date(a + 1, t - 1, e, 0, 0, 0)), r);
  }
  function C(t) {
    var e = null;
    return (
      E.forEach(function (i) {
        var a = T(i[0], i[1], t);
        (!e || a < e.d) && (e = { d: a, name: i[2] });
      }),
      e
    );
  }
  var z = null;
  var F = null,
    R = {},
    S = null,
    Z = "data:audio/wav;base64,UklGRiQAAABXQVZFZm10IBAAAAABAAEAESsAACJWAAACABAAZGF0YQAAAAA=";
  function Q() {
    return (F || (((F = new Audio()).preload = "auto"), F.setAttribute("playsinline", "")), F);
  }
  function _(t) {
    var e = t.getChannelData(0),
      i = t.sampleRate,
      a = new DataView(new ArrayBuffer(44 + 2 * e.length));
    function r(t, e) {
      for (var i = 0; i < e.length; i++) a.setUint8(t + i, e.charCodeAt(i));
    }
    (r(0, "RIFF"),
      a.setUint32(4, 36 + 2 * e.length, !0),
      r(8, "WAVE"),
      r(12, "fmt "),
      a.setUint32(16, 16, !0),
      a.setUint16(20, 1, !0),
      a.setUint16(22, 1, !0),
      a.setUint32(24, i, !0),
      a.setUint32(28, 2 * i, !0),
      a.setUint16(32, 2, !0),
      a.setUint16(34, 16, !0),
      r(36, "data"),
      a.setUint32(40, 2 * e.length, !0));
    for (var o = 0; o < e.length; o++) a.setInt16(44 + 2 * o, 32767 * Math.max(-1, Math.min(1, e[o])), !0);
    return URL.createObjectURL(new Blob([a.buffer], { type: "audio/wav" }));
  }
  function P() {
    if (S) return S;
    /* sváteční znělky se připravují jen o Silvestru a na Nový rok, a to až po ostatních – start vysílání na ně nečeká */
    var sv = ["silvestr", "tuk", "zvony"],
      t = Object.keys(O).filter(function (n) {
        return sv.indexOf(n) < 0;
      }),
      z = t.length,
      e = 0;
    window.NTV_SILV && NTV_SILV.faze() && (t = t.concat(sv));
    return (S = new Promise(function (i) {
      !(function a() {
        e === z && i(R);
        if (e >= t.length) return;
        var r = t[e++];
        try {
          V(r, 22050).then(function (t) {
            ((R[r] = _(t)), a());
          }, a);
        } catch (t) {
          a();
        }
      })();
    }));
  }
  function D() {
    var e = (function () {
      if (!z) {
        var e = t.AudioContext || t.webkitAudioContext;
        if (!e) return null;
        z = new e();
      }
      return z;
    })();
    e && "suspended" === e.state && e.resume();
    var i = Q();
    if (!i.__unlocked) {
      i.__unlocked = !0;
      try {
        i.src = e ? _(e.createBuffer(1, 2205, 22050)) : Z;
      } catch (t) {
        i.src = Z;
      }
      var a = i.play();
      a &&
        a.catch &&
        a.catch(function () {
          i.__unlocked = !1;
        });
    }
    return (P(), e);
  }
  function I(t, e, i, a, r, o, n) {
    var l,
      c = t.createGain(),
      s = ((l = a), 440 * Math.pow(2, (l - 69) / 12));
    c.connect(e);
    var f = 0.01,
      d = r,
      h = 0.22 * (o || 1);
    if ("bell" === n)
      ([1, 2.76, 5.4].forEach(function (e, a) {
        var r = t.createOscillator();
        ((r.type = "sine"), (r.frequency.value = s * e));
        var o = t.createGain();
        ((o.gain.value = [1, 0.35, 0.12][a]), r.connect(o), o.connect(c), r.start(i), r.stop(i + d + 0.8));
      }),
        c.gain.setValueAtTime(0, i),
        c.gain.linearRampToValueAtTime(h, i + 0.005),
        c.gain.exponentialRampToValueAtTime(8e-4, i + d + 0.7));
    else if ("brass" === n || "pad" === n || "lead" === n) {
      var p = t.createOscillator(),
        u = t.createOscillator(),
        v = t.createBiquadFilter();
      ((p.type = "pad" === n ? "triangle" : "sawtooth"),
        (u.type = "lead" === n ? "square" : "sawtooth"),
        (p.frequency.value = s),
        (u.frequency.value = 1.004 * s),
        (v.type = "lowpass"),
        (v.Q.value = 2),
        v.frequency.setValueAtTime("pad" === n ? 900 : 600, i),
        v.frequency.linearRampToValueAtTime("pad" === n ? 1400 : 2600, i + 0.08),
        v.frequency.linearRampToValueAtTime("pad" === n ? 1e3 : 1500, i + d),
        p.connect(v),
        u.connect(v),
        v.connect(c),
        (f = "pad" === n ? 0.25 : 0.02),
        (h *= "pad" === n ? 0.55 : "lead" === n ? 0.45 : 0.6),
        c.gain.setValueAtTime(0, i),
        c.gain.linearRampToValueAtTime(h, i + f),
        c.gain.setValueAtTime(0.85 * h, i + Math.max(f, d - 0.05)),
        c.gain.linearRampToValueAtTime(0, i + d + ("pad" === n ? 0.5 : 0.12)),
        p.start(i),
        u.start(i),
        p.stop(i + d + 0.6),
        u.stop(i + d + 0.6));
    } else if ("pluck" === n) {
      var y = t.createOscillator();
      ((y.type = "triangle"),
        (y.frequency.value = s),
        y.connect(c),
        c.gain.setValueAtTime(0, i),
        c.gain.linearRampToValueAtTime(0.9 * h, i + 0.004),
        c.gain.exponentialRampToValueAtTime(0.001, i + Math.max(0.15, d)),
        y.start(i),
        y.stop(i + d + 0.2));
    }
  }
  var U = null;
  function j(t, e, i, a, r) {
    var o = t.createGain();
    if ((o.connect(e), (r = r || 1), "kick" === a || "timp" === a)) {
      var n = t.createOscillator();
      n.type = "sine";
      var l = "timp" === a ? 140 : 120,
        c = "timp" === a ? 70 : 45;
      (n.frequency.setValueAtTime(l, i),
        n.frequency.exponentialRampToValueAtTime(c, i + ("timp" === a ? 0.5 : 0.12)),
        n.connect(o),
        o.gain.setValueAtTime(0.7 * r, i),
        o.gain.exponentialRampToValueAtTime(0.001, i + ("timp" === a ? 0.9 : 0.35)),
        n.start(i),
        n.stop(i + 1));
    } else {
      var s = t.createBufferSource(),
        f = t.createBiquadFilter();
      ((s.buffer = (function (t) {
        if (U && U.sampleRate === t.sampleRate) return U;
        for (
          var e = t.createBuffer(1, t.sampleRate, t.sampleRate), i = e.getChannelData(0), a = 0;
          a < i.length;
          a++
        )
          i[a] = 2 * Math.random() - 1;
        return ((U = e), e);
      })(t)),
        (f.type = "hat" === a || "tick" === a ? "highpass" : "bandpass"),
        (f.frequency.value = "hat" === a ? 7e3 : "tick" === a ? 3e3 : "shaker" === a ? 6e3 : 1800),
        s.connect(f),
        f.connect(o));
      var d = "hat" === a ? 0.05 : "tick" === a ? 0.02 : "shaker" === a ? 0.09 : 0.18;
      (o.gain.setValueAtTime(("tick" === a ? 0.35 : "hat" === a || "shaker" === a ? 0.18 : 0.45) * r, i),
        o.gain.exponentialRampToValueAtTime(0.001, i + d),
        s.start(i),
        s.stop(i + d + 0.05));
    }
  }
  var O = {
    zpravy: {
      bpm: 112,
      ev: [
        [0, "timp", 0, 0, 1],
        [0, "brass", [60, 64, 67], 0.5],
        [0.5, "brass", [62, 65, 69], 0.5],
        [1, "brass", [64, 67, 72], 1],
        [1, "timp", 0, 0, 0.8],
        [2, "lead", 76, 0.5],
        [2.5, "lead", 79, 0.5],
        [3, "lead", 84, 1.5],
        [3, "brass", [60, 65, 69], 1.5],
        [3, "timp", 0, 0, 1],
        [4.5, "brass", [60, 64, 67, 72], 2.5],
        [4.5, "timp", 0, 0, 1.1],
        [4.5, "bell", 84, 1.5, 0.6],
      ],
    },
    breaking: {
      bpm: 136,
      ev: [
        [0, "brass", [57, 60, 64], 0.25, 1.1],
        [0.5, "brass", [57, 60, 64], 0.25, 1.1],
        [1, "brass", [58, 62, 65], 0.75, 1.1],
        [0, "kick", 0, 0],
        [0.5, "kick", 0, 0],
        [1, "kick", 0, 0],
        [2, "brass", [57, 60, 64], 0.25, 1.1],
        [2.5, "brass", [57, 60, 64], 0.25, 1.1],
        [3, "brass", [55, 59, 62], 0.75, 1.1],
        [2, "kick", 0, 0],
        [2.5, "kick", 0, 0],
        [3, "kick", 0, 0],
        [4, "lead", 81, 0.25],
        [4.25, "lead", 79, 0.25],
        [4.5, "lead", 76, 0.25],
        [4.75, "lead", 72, 0.25],
        [5, "brass", [57, 64, 69], 2, 1.2],
        [5, "timp", 0, 0, 1.2],
        [0, "hat", 0, 0],
        [0.25, "hat", 0, 0],
        [0.75, "hat", 0, 0],
        [1.25, "hat", 0, 0],
        [1.75, "hat", 0, 0],
        [2.25, "hat", 0, 0],
        [2.75, "hat", 0, 0],
        [3.25, "hat", 0, 0],
        [3.75, "hat", 0, 0],
      ],
    },
    sport: {
      bpm: 140,
      ev: [
        [0, "kick", 0, 0],
        [1, "snare", 0, 0],
        [2, "kick", 0, 0],
        [2.5, "kick", 0, 0],
        [3, "snare", 0, 0],
        [4, "kick", 0, 0],
        [5, "snare", 0, 0],
        [6, "kick", 0, 0],
        [6.5, "snare", 0, 0],
        [7, "snare", 0, 0],
        [0, "lead", 67, 0.5],
        [0.5, "lead", 69, 0.5],
        [1, "lead", 71, 0.5],
        [1.5, "lead", 74, 1],
        [2.5, "lead", 71, 0.5],
        [3, "lead", 74, 1],
        [4, "lead", 76, 0.5],
        [4.5, "lead", 78, 0.5],
        [5, "lead", 79, 1.5],
        [0, "brass", [55, 59, 62], 2],
        [2, "brass", [57, 60, 64], 2],
        [4, "brass", [59, 62, 67], 2],
        [6, "brass", [55, 59, 62, 67], 2, 1.1],
        [6, "timp", 0, 0, 1],
      ],
    },
    pocasi: {
      bpm: 96,
      ev: [
        [0, "pad", [60, 64, 67], 3],
        [0, "bell", 72, 0.5, 0.7],
        [0.5, "bell", 74, 0.5, 0.6],
        [1, "bell", 76, 0.5, 0.7],
        [1.5, "bell", 79, 1, 0.7],
        [2.5, "bell", 81, 0.5, 0.6],
        [3, "pad", [57, 62, 65], 3],
        [3, "bell", 79, 0.5, 0.6],
        [3.5, "bell", 76, 0.5, 0.6],
        [4, "bell", 74, 1, 0.6],
        [5, "bell", 72, 2, 0.8],
        [5, "pad", [60, 64, 67, 72], 2.5],
      ],
    },
    timer: {
      bpm: 120,
      ev: (function () {
        for (var t = [], e = 0; e < 14; e++) t.push([0.5 * e, "tick", 0, 0, e % 2 ? 0.6 : 1]);
        return (
          t.push([0, "pad", [57, 60, 64], 3.5]),
          t.push([3.5, "pad", [55, 59, 62], 3.5]),
          t.push([0, "pluck", 69, 0.5]),
          t.push([1, "pluck", 72, 0.5]),
          t.push([2, "pluck", 76, 0.5]),
          t.push([3, "pluck", 74, 0.5]),
          t.push([4, "pluck", 71, 0.5]),
          t.push([5, "pluck", 67, 0.5]),
          t.push([6, "bell", 69, 1, 0.6]),
          t
        );
      })(),
    },
    novyrok: {
      bpm: 132,
      ev: [
        [0, "lead", 72, 0.5],
        [0.5, "lead", 76, 0.5],
        [1, "lead", 79, 0.5],
        [1.5, "lead", 84, 1],
        [2.5, "lead", 83, 0.5],
        [3, "lead", 81, 0.5],
        [3.5, "lead", 79, 1],
        [4.5, "lead", 84, 1.5],
        [0, "brass", [60, 64, 67], 2],
        [2, "brass", [65, 69, 72], 2],
        [4, "brass", [67, 71, 74], 1],
        [4.5, "brass", [60, 64, 67, 72], 2.5, 1.1],
        [4.5, "timp", 0, 0, 1.2],
        [1, "bell", 96, 0.3, 0.4],
        [2, "bell", 91, 0.3, 0.4],
        [3, "bell", 98, 0.3, 0.4],
        [4.5, "bell", 96, 1, 0.5],
        [5, "bell", 100, 1, 0.4],
        [0, "kick", 0, 0],
        [1, "kick", 0, 0],
        [2, "kick", 0, 0],
        [3, "kick", 0, 0],
        [4, "kick", 0, 0],
        [0.5, "hat", 0, 0],
        [1.5, "hat", 0, 0],
        [2.5, "hat", 0, 0],
        [3.5, "hat", 0, 0],
      ],
    },
    /* 2.90: Silvestr – vlastní krátký valčík, dvanáct úderů zvonu s fanfárou a tiknutí posledních vteřin */
    silvestr: {
      bpm: 168,
      ev: (function () {
        var t = [];
        [[60, 64, 67], [57, 60, 64], [53, 57, 60], [55, 59, 62], [60, 64, 67], [53, 57, 60], [55, 59, 62]].forEach(function (a, e) {
          (t.push([3 * e, "pad", a, 3]), t.push([3 * e, "kick", 0, 0, 0.6]), t.push([3 * e + 1, "shaker", 0, 0, 0.8]), t.push([3 * e + 2, "shaker", 0, 0, 0.6]));
        });
        [[0, 79, 1], [1, 76, 1], [2, 79, 1], [3, 81, 2], [5, 76, 1], [6, 77, 1], [7, 81, 1], [8, 84, 1], [9, 83, 2], [11, 79, 1], [12, 84, 1], [13, 79, 1], [14, 76, 1], [15, 77, 1], [16, 81, 1], [17, 77, 1], [18, 79, 2]].forEach(function (a) {
          t.push([a[0], "bell", a[1], a[2], 0.75]);
        });
        return (t.push([21, "brass", [60, 64, 67, 72], 2, 0.9]), t.push([21, "bell", 84, 2, 0.8]), t.push([21, "timp", 0, 0, 0.9]), t);
      })(),
    },
    zvony: {
      bpm: 60,
      ev: (function () {
        for (var t = [], e = 0; e < 12; e++) (t.push([2.1 * e, "bell", 60, 2, 1.1]), t.push([2.1 * e, "bell", 48, 2, 0.8]));
        [[60, 64, 67], [65, 69, 72], [67, 71, 74], [60, 64, 67, 72]].forEach(function (a, e) {
          (t.push([25.6 + 1.2 * e, "brass", a, 3 === e ? 3 : 1.1, 1]), t.push([25.6 + 1.2 * e, "timp", 0, 0, 1]), t.push([25.6 + 1.2 * e, "bell", 84 + 2 * e, 1, 0.5]));
        });
        return t;
      })(),
    },
    tuk: { bpm: 60, ev: [[0, "pluck", 72, 0.4, 2.4], [0, "tick", 0, 0, 2], [0, "bell", 84, 0.3, 0.6]] },
    vanoce: {
      bpm: 104,
      ev: (function () {
        for (
          var t = [
              [0, "bell", 79, 0.5],
              [0.5, "bell", 76, 0.5],
              [1, "bell", 77, 0.5],
              [1.5, "bell", 81, 1],
              [2.5, "bell", 79, 0.5],
              [3, "bell", 84, 1],
              [4, "bell", 83, 0.5],
              [4.5, "bell", 79, 0.5],
              [5, "bell", 81, 2],
              [0, "pad", [60, 64, 67], 2],
              [2, "pad", [65, 69, 72], 2],
              [4, "pad", [67, 71, 74], 1],
              [5, "pad", [60, 64, 67, 72], 2.5],
            ],
            e = 0;
          e < 28;
          e++
        )
          t.push([0.25 * e, "shaker", 0, 0, e % 2 ? 0.5 : 1]);
        return t;
      })(),
    },
    domaci: {
      bpm: 120,
      ev: [
        [0, "timp", 0, 0, 0.9],
        [0, "brass", [60, 64, 67], 0.5],
        [0.5, "brass", [65, 69, 72], 0.5],
        [1, "brass", [67, 72, 76], 2],
        [1, "bell", 84, 1, 0.5],
      ],
    },
    zahranici: {
      bpm: 116,
      ev: [
        [0, "pluck", 62, 0.5],
        [0.5, "pluck", 66, 0.5],
        [1, "pluck", 69, 0.5],
        [1.5, "pluck", 74, 1],
        [0, "pad", [50, 57, 62, 66], 3],
        [1.5, "bell", 81, 1.5, 0.5],
      ],
    },
    region: {
      bpm: 108,
      ev: [
        [0, "pluck", 67, 0.5],
        [0.5, "pluck", 71, 0.5],
        [1, "pluck", 74, 1],
        [0, "pad", [55, 59, 62], 2.5],
        [1.5, "bell", 79, 1.5, 0.6],
        [0, "shaker", 0, 0],
        [0.5, "shaker", 0, 0],
        [1, "shaker", 0, 0],
        [1.5, "shaker", 0, 0],
      ],
    },
    zdravi: {
      bpm: 92,
      ev: [
        [0, "bell", 76, 0.5, 0.6],
        [0.5, "bell", 79, 0.5, 0.6],
        [1, "bell", 84, 1.5, 0.7],
        [0, "pad", [60, 64, 67, 71], 3],
      ],
    },
    ekonomika: {
      bpm: 124,
      ev: [
        [0, "pluck", 57, 0.25],
        [0.25, "pluck", 60, 0.25],
        [0.5, "pluck", 64, 0.25],
        [0.75, "pluck", 69, 0.5],
        [1.25, "lead", 72, 1],
        [0, "kick", 0, 0],
        [1, "kick", 0, 0],
        [0.5, "hat", 0, 0],
        [1.5, "hat", 0, 0],
        [0, "pad", [45, 57, 60, 64], 2.5],
      ],
    },
    kultura: {
      bpm: 100,
      ev: [
        [0, "bell", 72, 0.5, 0.6],
        [0.5, "pluck", 76, 0.5],
        [1, "pluck", 79, 0.5],
        [1.5, "bell", 83, 1.5, 0.6],
        [0, "pad", [60, 64, 67, 71], 3],
      ],
    },
    reklama: {
      bpm: 118,
      ev: [
        [0, "pluck", 72, 0.5],
        [0.5, "pluck", 76, 0.5],
        [1, "pluck", 79, 0.5],
        [1.5, "bell", 84, 1, 0.6],
        [0, "pad", [60, 64, 67], 2.5],
        [0, "kick", 0, 0],
        [1, "kick", 0, 0],
        [0.5, "hat", 0, 0],
        [1.5, "hat", 0, 0],
      ],
    },
    vystraha: {
      bpm: 140,
      ev: [
        [0, "brass", [57, 60, 63], 0.5, 1.1],
        [0.75, "brass", [57, 60, 63], 0.5, 1.1],
        [1.5, "brass", [56, 59, 62], 1.5, 1.1],
        [0, "timp", 0, 0, 1],
        [1.5, "timp", 0, 0, 1.1],
      ],
    },
    svatek: {
      bpm: 76,
      ev: [
        [0, "timp", 0, 0, 1],
        [0, "brass", [55, 59, 62], 1.5],
        [1.5, "brass", [57, 60, 65], 0.5],
        [2, "brass", [59, 62, 67], 1.5],
        [2, "timp", 0, 0, 0.8],
        [3.5, "brass", [60, 64, 67], 0.5],
        [4, "brass", [55, 62, 67, 71], 3, 1.1],
        [4, "timp", 0, 0, 1.2],
        [4, "bell", 79, 2, 0.5],
      ],
    },
  };
  function B(t, e, i, a) {
    var r = O[i] || O.zpravy,
      o = 60 / r.bpm,
      n = 0;
    return (
      r.ev.forEach(function (i) {
        var r = a + i[0] * o,
          l = i[1];
        ("kick" === l || "snare" === l || "hat" === l || "tick" === l || "timp" === l || "shaker" === l
          ? j(t, e, r, l, i[4])
          : (Array.isArray(i[2]) ? i[2] : [i[2]]).forEach(function (a) {
              I(t, e, r, a, i[3] * o, (i[4] || 1) / (Array.isArray(i[2]) ? Math.sqrt(i[2].length) : 1), l);
            }),
          (n = Math.max(n, i[0] * o + (i[3] || 0) * o)));
      }),
      n + 1
    );
  }
  function N(t, e) {
    if (((e = e || {}), R[t])) {
      var i = Q();
      (i.pause(), (i.src = R[t]), (i.volume = Math.max(0, Math.min(1, null == e.volume ? 0.8 : e.volume))));
      try {
        i.currentTime = 0;
      } catch (t) {}
      var a = i.play();
      return (
        a && a.catch && a.catch(function () {}),
        {
          length: 0,
          stop: function () {
            var t = i.volume,
              e = 0,
              a = setInterval(function () {
                (e++, (i.volume = Math.max(0, t * (1 - e / 6))), e >= 6 && (clearInterval(a), i.pause()));
              }, 40);
          },
        }
      );
    }
    var r = D();
    if (!r) return null;
    var o = r.createGain(),
      n = r.createDynamicsCompressor();
    ((o.gain.value = null == e.volume ? 0.8 : e.volume), o.connect(n), n.connect(r.destination));
    var l = r.currentTime + 0.05;
    return {
      length: B(r, o, t, l),
      stop: function () {
        try {
          (o.gain.cancelScheduledValues(r.currentTime),
            o.gain.setValueAtTime(o.gain.value, r.currentTime),
            o.gain.linearRampToValueAtTime(0, r.currentTime + 0.25),
            setTimeout(function () {
              o.disconnect();
            }, 400));
        } catch (t) {}
      },
    };
  }
  function V(e, i) {
    var a = t.OfflineAudioContext || t.webkitOfflineAudioContext,
      r = O[e] || O.zpravy,
      o = 0;
    r.ev.forEach(function (t) {
      o = Math.max(o, (60 * (t[0] + (t[3] || 0))) / r.bpm);
    });
    var n = new a(1, Math.ceil((o + 1.5) * (i || 44100)), i || 44100),
      l = n.createGain(),
      c = n.createDynamicsCompressor();
    return (
      (l.gain.value = 0.8),
      l.connect(c),
      c.connect(n.destination),
      B(n, l, e, 0.02),
      n.startRendering()
    );
  }
  var G = {
    zpravy: { bg: ["#0b3d91", "#1f6feb"], title: "Zprávy", tick: "ZPRÁVY" },
    breaking: { bg: ["#5a0010", "#d0142c"], title: "Mimořádné zprávy", tick: "MIMOŘÁDNÉ ZPRÁVY", flash: 1 },
    sport: { bg: ["#0b5d2e", "#20a050"], title: "Sport", tick: "SPORT" },
    pocasi: { bg: ["#1d6fb8", "#69b7e8"], title: "Počasí", tick: "POČASÍ" },
    timer: { bg: ["#0b1430", "#26326a"], title: "Za chvíli pokračujeme", tick: "VYSÍLÁNÍ POKRAČUJE" },
    novyrok: { bg: ["#140a33", "#3a1f6e"], title: "Nový rok", tick: "ŠŤASTNÝ NOVÝ ROK" },
    vanoce: { bg: ["#0b3b25", "#14633d"], title: "Vánoce", tick: "KRÁSNÉ SVÁTKY" },
    svatek: { bg: ["#11457e", "#2a6fbf"], title: "Státní svátek", tick: "STÁTNÍ SVÁTEK" },
    domaci: { bg: ["#11457e", "#b3182c"], title: "Domácí zprávy", tick: "DOMÁCÍ", short: 1, icon: "home" },
    zahranici: { bg: ["#0f4e6e", "#1fa3b8"], title: "Ze světa", tick: "ZE SVĚTA", short: 1, icon: "globe" },
    region: { bg: ["#1f5e2e", "#3fa35a"], title: "Z regionu", tick: "Z REGIONU", short: 1, icon: "pin" },
    zdravi: { bg: ["#0b5e5e", "#22a6a6"], title: "Zdraví", tick: "ZDRAVÍ", short: 1, icon: "heart" },
    ekonomika: { bg: ["#5e4100", "#c08b25"], title: "Ekonomika", tick: "EKONOMIKA", short: 1, icon: "chart" },
    kultura: { bg: ["#3e1a5e", "#8b3fbf"], title: "Kultura", tick: "KULTURA", short: 1, icon: "masks" },
    vystraha: {
      bg: ["#6e2600", "#e06a00"],
      title: "Výstraha",
      tick: "VÝSTRAHA",
      short: 1,
      flash: 1,
      icon: "warn",
    },
    reklama: { bg: ["#333", "#666"], title: "Reklama", tick: "REKLAMA", ad: 1 },
  };
  function H(t, e) {
    var a = "#fff";
    if ("tire" !== e)
      return "jacket" === e
        ? (i(
            "path",
            {
              d: "M-40 -100 L-110 -60 L-130 60 L-90 70 L-80 -10 L-75 110 L75 110 L80 -10 L90 70 L130 60 L110 -60 L40 -100 Q0 -60 -40 -100Z",
              fill: a,
            },
            t,
          ),
          i("path", { d: "M0 -70 L0 110", stroke: "#999", "stroke-width": 5 }, t),
          void i("path", { d: "M-60 -10 L60 -10", stroke: "#ff3b4e", "stroke-width": 10 }, t))
        : "car" === e
          ? (i(
              "path",
              { d: "M-130 40 L-130 0 L-90 -10 L-60 -60 L60 -60 L95 -10 L130 0 L130 40Z", fill: a },
              t,
            ),
            i("path", { d: "M-50 -50 L-30 -12 L30 -12 L50 -50Z", fill: "#9fb4c8" }, t),
            [-75, 75].forEach(function (e) {
              i("circle", { cx: e, cy: 45, r: 26, fill: "#222", stroke: a, "stroke-width": 6 }, t);
            }),
            void i(
              "path",
              {
                d: "M-40 -110 l20 20 l45 -45",
                stroke: "#2fb67c",
                "stroke-width": 14,
                fill: "none",
                "stroke-linecap": "round",
              },
              t,
            ))
          : "ticket" === e
            ? (i(
                "path",
                {
                  d: "M-130 -60 L130 -60 L130 -20 A20 20 0 0 0 130 20 L130 60 L-130 60 L-130 20 A20 20 0 0 0 -130 -20Z",
                  fill: a,
                },
                t,
              ),
              i(
                "path",
                { d: "M40 -60 L40 60", stroke: "#999", "stroke-width": 4, "stroke-dasharray": "10 8" },
                t,
              ),
              void s(t, -40, 0, 34, "#ffb703"))
            : "bank" === e
              ? (i("path", { d: "M-120 -40 L0 -110 L120 -40Z", fill: a }, t),
                [-90, -45, 0, 45, 90].forEach(function (e) {
                  i("rect", { x: e - 10, y: -30, width: 20, height: 100, fill: a }, t);
                }),
                void i("rect", { x: -130, y: 75, width: 260, height: 18, fill: a }, t))
              : "ball" === e
                ? (i("circle", { r: 105, fill: a, stroke: "#222", "stroke-width": 6 }, t),
                  void s(t, 0, 0, 44, "#222"))
                : "spa" === e
                  ? (i(
                      "path",
                      { d: "M-110 60 Q0 120 110 60", stroke: a, "stroke-width": 12, fill: "none" },
                      t,
                    ),
                    void [-50, 0, 50].forEach(function (e) {
                      i(
                        "path",
                        {
                          d: "M" + e + " 30 q-20 -40 0 -70 q20 -30 0 -70",
                          stroke: a,
                          "stroke-width": 9,
                          fill: "none",
                          "stroke-linecap": "round",
                        },
                        t,
                      );
                    }))
                  : "cart" === e
                    ? (i(
                        "path",
                        {
                          d: "M-130 -80 L-90 -80 L-60 50 L90 50 L115 -40 L-75 -40",
                          stroke: a,
                          "stroke-width": 14,
                          fill: "none",
                          "stroke-linejoin": "round",
                        },
                        t,
                      ),
                      void [-40, 70].forEach(function (e) {
                        i("circle", { cx: e, cy: 85, r: 18, fill: a }, t);
                      }))
                    : void ("globe" === e
                        ? (i(
                            "circle",
                            { cx: 0, cy: 0, r: 110, fill: "none", stroke: a, "stroke-width": 10 },
                            t,
                          ),
                          i(
                            "ellipse",
                            { cx: 0, cy: 0, rx: 50, ry: 110, fill: "none", stroke: a, "stroke-width": 8 },
                            t,
                          ),
                          i(
                            "path",
                            {
                              d: "M-110 0 L110 0 M-95 -55 L95 -55 M-95 55 L95 55",
                              stroke: a,
                              "stroke-width": 7,
                            },
                            t,
                          ))
                        : "pin" === e
                          ? (i(
                              "path",
                              {
                                d: "M0 120 C-40 60 -90 20 -90 -30 A90 90 0 0 1 90 -30 C90 20 40 60 0 120Z",
                                fill: a,
                              },
                              t,
                            ),
                            i("circle", { cx: 0, cy: -30, r: 34, fill: "#3fa35a" }, t))
                          : "heart" === e
                            ? (i(
                                "path",
                                {
                                  d: "M0 100 C-120 20 -120 -80 -50 -90 C-20 -94 0 -70 0 -50 C0 -70 20 -94 50 -90 C120 -80 120 20 0 100Z",
                                  fill: a,
                                },
                                t,
                              ),
                              i(
                                "path",
                                {
                                  d: "M-90 -5 L-35 -5 L-15 -45 L10 40 L30 -5 L90 -5",
                                  stroke: "#22a6a6",
                                  "stroke-width": 12,
                                  fill: "none",
                                  "stroke-linejoin": "round",
                                },
                                t,
                              ))
                            : "chart" === e
                              ? ([
                                  [-90, 40],
                                  [-40, 0],
                                  [10, -30],
                                  [60, -80],
                                ].forEach(function (e) {
                                  i(
                                    "rect",
                                    {
                                      x: e[0],
                                      y: e[1],
                                      width: 36,
                                      height: 100 - e[1],
                                      fill: a,
                                      opacity: 0.85,
                                    },
                                    t,
                                  );
                                }),
                                i(
                                  "path",
                                  {
                                    d: "M-100 30 L-30 -20 L20 0 L100 -90",
                                    stroke: a,
                                    "stroke-width": 10,
                                    fill: "none",
                                  },
                                  t,
                                ))
                              : "masks" === e
                                ? (i(
                                    "path",
                                    { d: "M-110 -70 Q-60 -90 -10 -70 L-20 20 Q-60 60 -100 20Z", fill: a },
                                    t,
                                  ),
                                  i(
                                    "path",
                                    {
                                      d: "M10 -50 Q60 -70 110 -50 L100 40 Q60 80 20 40Z",
                                      fill: a,
                                      opacity: 0.8,
                                    },
                                    t,
                                  ),
                                  i(
                                    "path",
                                    {
                                      d: "M-80 -10 Q-60 10 -40 -10 M40 30 Q60 10 80 30",
                                      stroke: "#8b3fbf",
                                      "stroke-width": 7,
                                      fill: "none",
                                    },
                                    t,
                                  ))
                                : "warn" === e
                                  ? (i(
                                      "path",
                                      {
                                        d: "M0 -110 L120 100 L-120 100Z",
                                        fill: a,
                                        "stroke-linejoin": "round",
                                      },
                                      t,
                                    ),
                                    i(
                                      "rect",
                                      { x: -10, y: -40, width: 20, height: 80, rx: 6, fill: "#e06a00" },
                                      t,
                                    ),
                                    i("circle", { cx: 0, cy: 70, r: 12, fill: "#e06a00" }, t))
                                  : "home" === e &&
                                    (i(
                                      "path",
                                      { d: "M-110 0 L0 -100 L110 0 L80 0 L80 100 L-80 100 L-80 0Z", fill: a },
                                      t,
                                    ),
                                    i("rect", { x: -25, y: 40, width: 50, height: 60, fill: "#b3182c" }, t)));
    (i("circle", { r: 110, fill: "#1a1a1a", stroke: a, "stroke-width": 8 }, t),
      i("circle", { r: 55, fill: "#888", stroke: a, "stroke-width": 6 }, t));
    for (var r = 0; r < 16; r++)
      i(
        "rect",
        { x: -6, y: -112, width: 12, height: 26, fill: "#555", transform: "rotate(" + 22.5 * r + ")" },
        t,
      );
    i("circle", { r: 14, fill: a }, t);
  }
  var X = { on: !0, onToggle: null };
  function Y(t, e, i) {
    if (X.onToggle) {
      var a = document.createElement("button");
      ((a.className = "fs snd"), (a.type = "button"), e.appendChild(a));
      var r = function () {
        ((a.textContent = X.on ? "🔊" : "🔇"), (a.title = X.on ? "Vypnout zvuk" : "Zapnout zvuk"));
      };
      ((a.onclick = function (t) {
        (t.stopPropagation(), (X.on = !X.on), r(), X.onToggle(X.on));
      }),
        r());
    }
    var o = document.createElement("button");
    ((o.className = "fs"), (o.type = "button"), e.appendChild(o));
    var n = function () {
        return (
          document.fullscreenElement === t ||
          document.webkitFullscreenElement === t ||
          t.classList.contains("svc-max")
        );
      },
      l = function () {
        ((o.textContent = n() ? "✕" : "⛶"), (o.title = n() ? "Zmenšit" : "Celá obrazovka"));
      };
    ((o.onclick = function (e) {
      if ((e.stopPropagation(), n()))
        t.classList.contains("svc-max")
          ? t.classList.remove("svc-max")
          : (document.exitFullscreen || document.webkitExitFullscreen || function () {}).call(document);
      else {
        var a = t.requestFullscreen || t.webkitRequestFullscreen,
          r = null;
        try {
          r = a ? a.call(t) : null;
        } catch (t) {
          r = null;
        }
        a
          ? r &&
            r.catch &&
            r.catch(function () {
              (t.classList.add("svc-max"), l(), i());
            })
          : t.classList.add("svc-max");
      }
      setTimeout(function () {
        (l(), i());
      }, 60);
    }),
      document.addEventListener("fullscreenchange", function () {
        (l(), i());
      }),
      document.addEventListener("keydown", function (e) {
        "Escape" === e.key && t.classList.contains("svc-max") && (t.classList.remove("svc-max"), l(), i());
      }),
      l());
  }
  var K = { k: "♚", q: "♛", r: "♜", b: "♝", n: "♞", p: "♟" };
  function W(t) {
    for (var e = {}, i = (t || "").split(" ")[0].split("/"), a = 0; a < 8; a++)
      for (var r = 0, o = 0; o < i[a].length; o++) {
        var n = i[a][o];
        /\d/.test(n) ? (r += +n) : ((e["abcdefgh"[r] + (8 - a)] = n), r++);
      }
    return e;
  }
  var J = { id: null, t: 0 };
  /* Jednotné ovládání každé postavy (kreslené i fotografické): přehrávač volá vždy totéž, chybějící pohyb je prázdný. */
  function RIG(o, persona) {
    var nic = function () {},
      uzel = { setAttribute: nic };
    return {
      head: o.head || uzel,
      eyes: o.eyes || uzel,
      look: o.look || nic,
      setMouth: o.setMouth || nic,
      setViseme: o.setViseme || function (v) { (o.setMouth || nic)(v.o); },
      setBlink: o.setBlink || nic,
      setMood: o.setMood || nic,
      cx: o.cx || 0,
      cy: o.cy || 0,
      persona: persona,
    };
  }
  function $(o, n, l) {
    (e(), (l = l || {}));
    var c = n.style,
      s = this;
    o.innerHTML = "";
    var f = a("svc-host", o),
      d = a("svc", f);
    function p() {
      var t = f.clientWidth,
        e = f.clientHeight || (9 * t) / 16,
        i = Math.min(t, (16 * e) / 9);
      ((d.style.width = i + "px"), (d.style.height = (9 * i) / 16 + "px"));
    }
    (d.style.setProperty("--acc", c.accent),
      c.ink && !n.klip && (d.style.color = c.ink),
      p(),
      t.ResizeObserver ? new ResizeObserver(p).observe(f) : t.addEventListener("resize", p));
    var u = i("svg", { viewBox: "0 0 1600 900", preserveAspectRatio: "xMidYMid slice" }, d);
    ((u.style.transformOrigin = "50% 55%"), (u.style.willChange = "transform"));
    a("vig", d);
    var v = i("defs", {}, u),
      y = "g" + Math.random().toString(36).slice(2),
      b = i("linearGradient", { id: y, x1: 0, y1: 0, x2: 0, y2: 1 }, v);
    (i("stop", { offset: 0, "stop-color": c.bg1 }, b), i("stop", { offset: 1, "stop-color": c.bg2 }, b));
    var m = y + "p",
      g = i("pattern", { id: m, width: 80, height: 80, patternUnits: "userSpaceOnUse" }, v);
    (i("path", { d: "M80 0H0V80", fill: "none", stroke: "rgba(255,255,255,.06)", "stroke-width": 2 }, g),
      i("rect", { width: 1600, height: 900, fill: "url(#" + y + ")" }, u));
    var k = null != n.dress ? n.dress >>> 0 : r(n.title),
      x = n.okno && t.NTV_OKNO ? t.NTV_OKNO(u, n) : c.avatar || n.klip ? h(u, c, n) : null;
    x || i("rect", { width: 1600, height: 900, fill: "url(#" + m + ")" }, u);
    var M = null,
      L = null,
      E = null,
      T =
        !c.avatar || n.klip || n.okno || l.sceneOnly
          ? null
          : q(n.persona, { mode: "live", badge: !1, view: [0.12, 0, 0.9, 1.22], mood: n.mood || "neutral" });
    // 2.65: postava s fotkou (persona.foto) – Portrait3D: výřez postavy, mrkání, ústa podle hlasu, dýchání
    var FO = c.avatar && !n.klip && !n.okno && !l.sceneOnly && n.persona && n.persona.foto && t.Portrait3D ? n.persona.foto : null;
    var STRIH = null;
    if (FO) {
      T = null;
      var L0 = ((document.querySelector('script[src*="svgplayer"]') || {}).src || "assets/").replace(/[^\/]*$/, "");
      /* 2.86: moderátor sedí za stolem. Velikost podle vzdálenosti očí a úst, aby měli všichni stejně velkou hlavu; oči ve stejné výšce. */
      var foto = function (kdo, kam) {
        var FO = kdo.foto;
      var E, pom = (FO.pomer || "700/1024").split("/"),
        oy = (FO.eyes[0][1] + FO.eyes[1][1]) / 2,
        vy = Math.max(8.6 / (FO.mouth[1] - oy), 39 / (1 - oy)),
        si = (vy * 0.5625 * pom[0]) / pom[1];
      (E = a("", kam)).style.cssText =
        "position:absolute;left:" + (18.5 - FO.mouth[0] * si).toFixed(2) + "cqw;top:" + (35 - oy * vy).toFixed(2) + "%;height:" + vy.toFixed(2) + "%;width:" + si.toFixed(2) + "cqw;pointer-events:none";
      var FR = t.Portrait3D(E, {
          cut: L0 + FO.cut,
          depth: L0 + FO.depth,
          eyes: FO.eyes,
          mouth: FO.mouth,
          focus: FO.focus || [0.5, 0.2],
          zoom: FO.zoom || 1,
          live: !0,
          blink: !0,
          badge: !1,
          alt: kdo.name + " – postava vytvořená umělou inteligencí",
        });
      return { el: E, rig: RIG(FR, kdo) };
      };
      /* rozhovor: každý moderátor má vlastní fotku a obraz se stříhá na toho, kdo právě mluví */
      if (n.cast && n.cast.length > 1 && n.cast.every(function (k) { return k.foto; })) {
        var obal = a("", d);
        obal.style.cssText = "position:absolute;left:0;top:0;width:100%;height:100%;pointer-events:none";
        STRIH = n.cast.map(function (k, i) {
          var x = foto(k, obal);
          if (i) x.el.style.visibility = "hidden";
          return x;
        });
        E = obal;
        L = STRIH[0].rig;
      } else {
        var jeden = foto(n.persona, d);
        E = jeden.el;
        L = jeden.rig;
      }
    } else if (T) {
      (E = a("", d)).style.cssText =
        "position:absolute;left:-2cqw;top:-2cqw;bottom:0;width:" +
        (68.1525 / 1.22).toFixed(2) +
        "cqw;pointer-events:none";
      var C = t.PresenterRig(E, T);
      L = RIG(C, n.persona);
    } else if (c.avatar && !n.klip && !n.okno && !l.sceneOnly && n.cast && n.cast.length > 1) {
      var F = n.cast.length,
        R = 960,
        S = F <= 2 ? 0.74 : 3 === F ? 0.62 : 0.5;
      ((M = []),
        n.cast.forEach(function (t, e) {
          var i = (R * (e + 0.5)) / F,
            a = w(u, c, (k + 7919 * e) >>> 0, t, {
              x: Math.round(i - 310 * S),
              y: Math.round(230 - 400 * S),
              s: S,
            });
          ((a.px = i), M.push(a));
        }));
      var Z = i("g", {}, u);
      (i(
        "ellipse",
        { cx: 480, cy: 700, rx: 520, ry: 96, fill: "#7a5230", stroke: "#4d3219", "stroke-width": 6 },
        Z,
      ),
        i("ellipse", { cx: 480, cy: 690, rx: 500, ry: 80, fill: "#9a6c3e", opacity: 0.9 }, Z),
        M.forEach(function (t, e) {
          var a = t.persona,
            r = i("g", {}, u);
          (i(
            "rect",
            { x: t.px - 150, y: 655, width: 300, height: 52, rx: 10, fill: "#fff", opacity: 0.94 },
            r,
          ),
            (i(
              "text",
              {
                x: t.px,
                y: 678,
                "text-anchor": "middle",
                "font-size": 24,
                "font-weight": 800,
                fill: "#111",
                "font-family": "system-ui,sans-serif",
              },
              r,
            ).textContent = a.name),
            (i(
              "text",
              {
                x: t.px,
                y: 700,
                "text-anchor": "middle",
                "font-size": 16,
                fill: "#555",
                "font-family": "system-ui,sans-serif",
              },
              r,
            ).textContent = a.guest
              ? "host · fiktivní postava · AI"
              : "f" === a.g
                ? "moderátorka · AI"
                : "moderátor · AI"));
        }),
        (L = M[0]));
    } else !c.avatar || n.klip || n.okno || l.sceneOnly || (L = w(u, c, k, n.persona || null));
    /* 2.86: 3D studio (assets/studio3d.js), jinak stejná sestava se stolem nakresleným stylem */
    var D3 = null, KRATCE = FO && !n.segments.some(function (z) { return z.words.length > 1; });
    if (FO) {
      if (c.ink && !n.board && !n.rink && t.NTV3D && x) D3 = t.NTV3D.pripoj(d, { obraz: u, postava: E, kx: 0.185, ky: 0.35, styl: stylStudia(n.brand), mapa: (n.scene || {}).mapa, slavnost: t.NTV_SILV && NTV_SILV.vyzdoba(n.mood) });
      if (D3) (d.classList.add("s3d"), x.update(0));
      else a("stul", d);
    }
    var Q = a("top", d);
    a("", Q, (n.brand || "").toUpperCase());
    var _ = a("right", Q);
    (n.labels || []).forEach(function (t) {
      var e = a("badge lbl", _, t.text);
      ((e.style.background = t.color || "#334"), t.dark && (e.style.color = "#1a1a1a"));
    });
    var P = a(
      n.is_ad ? "badge" : "badge ai",
      _,
      n.is_ad ? (n.i18n && n.i18n.ad) || "REKLAMA" : n.badge || "AI",
    );
    n.is_ad && (P.style.background = c.alert);
    var D = a("logo", _);
    ((D.innerHTML = A() + "<span></span>"), (D.querySelector("span").textContent = n.station || "Naše TV"));
    var I = a("panel", d);
    ((n.klip || n.okno) && (I.style.cssText += ";display:none!important"),
      (I.style.left = (T ? 41 : n.cast && n.cast.length > 1 ? 63 : c.avatar ? (FO ? 38.5 : 37) : 5) + "cqw"));
    FO && !n.board && !n.rink && (D3 ? I.classList.add("nizky") : (I.style.top = KRATCE ? "33cqw" : "18cqw"));
    var U =
      n.board && !l.sceneOnly
        ? (function (t, e) {
            var r = a("cb", t),
              o = a("sqs", r),
              n = !!e.flip,
              l = {};
            function c(t) {
              var e = "abcdefgh".indexOf(t[0]),
                i = +t[1] - 1;
              return (n && ((e = 7 - e), (i = 7 - i)), [12.5 * e, 12.5 * (7 - i)]);
            }
            for (var s = 7; s >= 0; s--)
              for (var f = 0; f < 8; f++) {
                var d = n ? 7 - s : s,
                  h = n ? 7 - f : f,
                  p = "abcdefgh"[h] + (d + 1),
                  u = document.createElement("i"),
                  v = (h + d) % 2 == 1;
                if (
                  ((u.style.background = v ? "#f0d9b5" : "#b58863"),
                  (u.dataset.sq = p),
                  (p !== e.from && p !== e.to) ||
                    (u.style.boxShadow = "inset 0 0 0 100cqw rgba(246,214,60,.5)"),
                  (n ? 7 === h : 0 === h) || (n ? 7 === d : 0 === d))
                ) {
                  var y = document.createElement("b");
                  ((y.textContent =
                    ((n ? 7 === d : 0 === d) ? "abcdefgh"[h] : "") + ((n ? 7 === h : 0 === h) ? d + 1 : "")),
                    (y.style.color = v ? "#b58863" : "#f0d9b5"),
                    u.appendChild(y));
                }
                o.appendChild(u);
              }
            function b(t, e) {
              var i = a("pc " + (e === e.toUpperCase() ? "w" : "b"), r, K[e.toLowerCase()] + "︎"),
                o = c(t);
              return ((i.style.left = o[0] + "%"), (i.style.top = o[1] + "%"), (l[t] = i), i);
            }
            var m = W(e.fenBefore || e.fen),
              g = W(e.fen);
            if (
              (Object.keys(m).forEach(function (t) {
                b(t, m[t]);
              }),
              e.arrows && e.arrows.length)
            ) {
              var k = i("svg", { class: "arr", viewBox: "0 0 800 800" }, r),
                x = "ah" + Math.random().toString(36).slice(2),
                w = i(
                  "marker",
                  { id: x, markerWidth: 4, markerHeight: 4, refX: 2, refY: 2, orient: "auto" },
                  i("defs", {}, k),
                );
              (i("path", { d: "M0 0 L4 2 L0 4Z", fill: "#15803d" }, w),
                (k.style.opacity = 0),
                (k.style.transition = "opacity .5s .9s"),
                e.arrows.forEach(function (t) {
                  var e = c(t[0]),
                    a = c(t[1]);
                  i(
                    "line",
                    {
                      x1: 8 * e[0] + 50,
                      y1: 8 * e[1] + 50,
                      x2: 8 * a[0] + 50,
                      y2: 8 * a[1] + 50,
                      stroke: t[2] || "#15803d",
                      "stroke-width": 18,
                      "stroke-linecap": "round",
                      opacity: 0.82,
                      "marker-end": "url(#" + x + ")",
                    },
                    k,
                  );
                }),
                setTimeout(function () {
                  k.style.opacity = 1;
                }, 30));
            }
            function M() {
              (Object.keys(l).forEach(function (t) {
                l[t].remove();
              }),
                (l = {}),
                Object.keys(g).forEach(function (t) {
                  b(t, g[t]);
                }));
            }
            if (e.fenBefore && e.from && e.to) {
              var L = [[e.from, e.to]],
                q = m[e.from];
              if (
                q &&
                "k" === q.toLowerCase() &&
                2 === Math.abs("abcdefgh".indexOf(e.from[0]) - "abcdefgh".indexOf(e.to[0]))
              ) {
                var A = e.from[1],
                  E = "g" === e.to[0];
                L.push([(E ? "h" : "a") + A, (E ? "f" : "d") + A]);
              }
              setTimeout(function () {
                (L.forEach(function (t) {
                  var e = l[t[0]];
                  if (e) {
                    if (l[t[1]]) {
                      var i = l[t[1]];
                      ((i.style.opacity = 0),
                        setTimeout(function () {
                          i.remove();
                        }, 600));
                    }
                    e.classList.add("mv");
                    var a = c(t[1]);
                    ((e.style.left = a[0] + "%"), (e.style.top = a[1] + "%"), delete l[t[0]], (l[t[1]] = e));
                  }
                }),
                  setTimeout(M, 900));
              }, 450);
            }
            var T = null;
            return (
              e.caption && (T = a("cbcap", t, e.caption)),
              e.opening && a("cbop", t, e.opening),
              { box: r, cap: T }
            );
          })(d, n.board)
        : n.rink && !l.sceneOnly
          ? (function (t, e) {
              var i = a("rk", t),
                r = a("sb", i),
                o = a("t h", r, e.homeName || e.home || ""),
                n = (a("sc", r, (0 | e.hs) + " : " + (0 | e.as)), a("t a", r, e.awayName || e.away || ""));
              (e.hc && ((o.style.boxShadow = "inset .6cqw 0 0 " + e.hc), (o.style.paddingLeft = ".9cqw")),
                e.ac && ((n.style.boxShadow = "inset -.6cqw 0 0 " + e.ac), (n.style.paddingRight = ".9cqw")));
              var l = a("pr", i),
                c = e.left,
                s = e.per || "";
              function f() {
                if (null == c) return s + (e.clock ? " · " + e.clock : "");
                var t = Math.max(0, 0 | c);
                return s + " · " + ("0" + Math.floor(t / 60)).slice(-2) + ":" + ("0" + (t % 60)).slice(-2);
              }
              if (((l.textContent = f()), e.run && null != c))
                var d = setInterval(function () {
                  i.isConnected ? ((c -= 1 / (e.ks || 1.8)), (l.textContent = f())) : clearInterval(d);
                }, 1e3);
              var h = a("", i);
              h.style.position = "relative";
              var p = e.puck ? e.puck[0] : 100,
                u = e.puck ? e.puck[1] : 42.5;
              h.innerHTML =
                '<svg viewBox="0 0 200 85"><rect x="1" y="1" width="198" height="83" rx="26" fill="#eef6fb" stroke="#1d4f91" stroke-width="1.6"/><line x1="100" y1="1" x2="100" y2="84" stroke="#c0392b" stroke-width="1.6"/><line x1="70" y1="1" x2="70" y2="84" stroke="#1d4f91" stroke-width="1.2"/><line x1="130" y1="1" x2="130" y2="84" stroke="#1d4f91" stroke-width="1.2"/><circle cx="100" cy="42.5" r="12" fill="none" stroke="#1d4f91" stroke-width="1"/><circle cx="36" cy="42.5" r="10" fill="none" stroke="#c0392b" stroke-width=".9"/><circle cx="164" cy="42.5" r="10" fill="none" stroke="#c0392b" stroke-width=".9"/><rect x="8" y="36" width="6" height="13" fill="none" stroke="#c0392b" stroke-width="1.2"/><rect x="186" y="36" width="6" height="13" fill="none" stroke="#c0392b" stroke-width="1.2"/><circle class="pk" cx="' +
                p +
                '" cy="' +
                u +
                '" r="2.6" fill="#111"/></svg>';
              var v = a("gl", h, "GÓL!"),
                y = h.querySelector(".pk");
              function b(t, e, i) {
                var a = "h" === t.side,
                  r = 42.5 + ((0 | t.y) % 13) - 6,
                  o = a ? 190 : 10;
                (t.miss && ((o = a ? 195 : 5), (r += (0 | t.y) % 2 ? 20 : -20)),
                  setTimeout(function () {
                    (y.setAttribute("cx", o), y.setAttribute("cy", r));
                  }, e),
                  i &&
                    setTimeout(function () {
                      (y.setAttribute("cx", 100), y.setAttribute("cy", 42.5));
                    }, e + 2200));
              }
              e.goal
                ? (b(e.goal, 500, !1),
                  setTimeout(function () {
                    v.style.opacity = 1;
                  }, 1500),
                  setTimeout(function () {
                    v.style.opacity = 0;
                  }, 3600))
                : e.shot && b(e.shot, 400, !0);
              var m = e.caption ? a("rkcap", t, e.caption) : null;
              return { box: i, cap: m };
            })(d, n.rink)
          : null;
    (U && ((I.style.left = "69.5cqw"), (I.style.right = "2.5cqw"), (I.style.padding = "2cqw 2cqw")),
      c.panel && ((I.style.background = c.panel), (I.style.textShadow = "0 0 .4cqw rgba(255,255,255,.7)")));
    var j = a("head", I);
    j.style.fontSize = (U ? 0.72 * c.head : D3 && !KRATCE ? 0.86 * c.head : c.head) + "cqw";
    var O = a("body", I);
    O.style.fontSize = (U ? 0.8 * c.body : D3 ? 0.92 * c.body : c.body) + "cqw";
    var B = a("prog", d),
      N = a("foot", d);
    ((N.style.background = c.accent), c.ink && (N.style.color = "#fff"));
    var V = n.i18n || {};
    (a("lab", N, n.is_ad ? V.ad || "REKLAMA" : V.voice || "AI HLAS"),
      a(
        "src",
        N,
        n.is_ad
          ? (V.sponsor || "Zadavatel") + ": " + (n.sponsor || "")
          : (V.source || "Zdroj") +
              ": " +
              (n.source || "redakce") +
              "  ·  " +
              (T
                ? "syntetický hlas, postava a obraz vytvořené AI"
                : V.synthetic || "syntetický hlas a ilustrovaný avatar"),
      ));
    var G,
      H = a("dots", N),
      X = n.segments.map(function () {
        return a("", H);
      }),
      $ = a("tk", d),
      tt = a("brk", d),
      et = a("live", d),
      it = null;
    if (
      (($.innerHTML = "<b></b><div class='run'><span></span></div>"),
      (G = $.querySelector(".run span")),
      (tt.innerHTML = "<b></b><div class='txt'></div>"),
      L && L.persona && !1 !== n.hostTag)
    ) {
      var at = Date.now(),
        rt = !(J.id === L.persona.id && at - J.t < 12e4);
      ((J.id = L.persona.id), (J.t = at), ((it = a("host", d)).textContent = L.persona.name));
      var ot = document.createElement("i");
      ((ot.textContent = (V.host || "virtuální moderátor/ka · AI") + " · " + L.persona.role),
        it.appendChild(ot));
      var nt = a("aitag", d, "AI");
      ((nt.title = (V.host || "virtuální moderátor/ka · AI") + " – " + L.persona.name),
        rt
          ? (nt.classList.add("hid"),
            setTimeout(function () {
              (it.classList.add("gone"), nt.classList.remove("hid"));
            }, 5e3))
          : it.classList.add("gone"),
        n.is_ad || (P.style.display = "none"));
      var lt = J;
      J.touch = function () {
        lt.t = Date.now();
      };
    }
    function ct() {
      var t = 3.4;
      if (
        ("none" !== $.style.display && (($.style.bottom = t + "cqw"), (t += 3.4)),
        "none" !== tt.style.display && ((tt.style.bottom = t + "cqw"), (t += 5)),
        (B.style.bottom = ($.style.display, "3.4cqw")),
        (I.style.bottom = t + 2 + "cqw"),
        it)
      ) {
        it.style.bottom = t + 1.2 + "cqw";
        var e = d.querySelector(".aitag");
        e && (e.style.bottom = t + 1.2 + "cqw");
      }
      [].forEach.call(o.querySelectorAll(".fs"), function (e) {
        e.style.bottom = t + 1 + "cqw";
      });
    }
    function st(t, e) {
      if (!(t = (t || []).filter(Boolean)).length) return (($.style.display = "none"), void ct());
      (($.style.display = ""), ($.querySelector("b").textContent = e || V.ticker || "ZPRÁVY"));
      var i = t.join("   ●   ");
      (G.textContent !== i &&
        ((G.textContent = i), (G.style.animationDuration = Math.max(20, 0.16 * i.length) + "s")),
        ct());
    }
    function ft(t, e) {
      if (!t) return ((tt.style.display = "none"), void ct());
      ((tt.style.display = ""),
        (tt.querySelector("b").textContent = e || V.breaking || "MIMOŘÁDNĚ"),
        (tt.querySelector(".txt").textContent = t),
        ct());
    }
    function dt(t) {
      if (t) {
        et.style.display = "";
        var e = "";
        if (
          (null != t.viewers &&
            (e +=
              "<span><b class='dot'>●</b> " +
              Number(t.viewers).toLocaleString("cs-CZ") +
              " " +
              (V.watching || "sleduje") +
              "</span>"),
          null != t.have && t.need)
        ) {
          var i = Math.min(100, (t.have / t.need) * 100);
          e +=
            "<span class='bud'>" +
            (V.budget || "Pokryto nákladů") +
            "<i><u style='width:" +
            i.toFixed(1) +
            "%'></u></i>" +
            i.toFixed(1) +
            " %" +
            (t.delta ? " <b class='up'>+" + Number(t.delta).toLocaleString("cs-CZ") + " Kč</b>" : "") +
            "</span>";
        }
        et.innerHTML !== e && (et.innerHTML = e);
      } else et.style.display = "none";
    }
    (o.classList.add("svc-root"),
      l.sceneOnly
        ? [Q, I, N, B, $, tt, et].concat(it ? [it] : []).forEach(function (t) {
            t.style.display = "none";
          })
        : !1 !== l.fullscreenButton && Y(o, d, p),
      l.sceneOnly || (st(n.ticker), ft(n.breaking), dt(n.live)),
      (this.setTicker = st),
      (this.setBreaking = ft),
      (this.setLive = dt));
    var ht = null;
    l.audioUrl && (((ht = new Audio()).preload = "auto"), (ht.src = l.audioUrl));
    var pt = !!l.muted || !ht,
      ut = 0,
      vt = 0,
      yt = 0,
      bt = !1,
      mt = !1,
      gt = -1,
      kt = [],
      xt = -1,
      U69 = t.NTV_USTA.tvarPostavy(n),
      TEMPO = 1,
      MEZ = 1e9;
    /* Hodiny klipu: 1) vlastní zvuk, 2) zvuk stránky (l.hodiny), 3) hlas prohlížeče přes sladit() – tempo a mez podle řeči */
    function Mt() {
      if (mt && ht && !ht.paused) return ht.currentTime;
      if (bt && l.hodiny) {
        var z = l.hodiny();
        if (null !== z && z >= 0) return ((yt = z), (vt = performance.now()), z);
      }
      return Math.min(MEZ, yt + (TEMPO * (performance.now() - vt)) / 1e3);
    }
    function Lt(e) {
      var i = Math.min(1, e / Math.max(1, n.duration));
      D3 || (t.matchMedia && t.matchMedia("(prefers-reduced-motion: reduce)").matches) ||
        (u.style.transform =
          "scale(" +
          (1.012 + 0.032 * i).toFixed(4) +
          ") translate(" +
          (-0.5 * i).toFixed(3) +
          "%," +
          (-0.25 * i).toFixed(3) +
          "%)");
      for (var a = 0; a < n.segments.length - 1 && e >= n.segments[a].end;) a++;
      a !== gt &&
        (function (t) {
          ((gt = t), (xt = -1));
          var e = n.segments[t];
          ((j.textContent = e.title || n.title),
            (O.innerHTML = ""),
            (O.scrollTop = 0),
            (kt = e.words.map(function (t) {
              var e = document.createElement("span");
              return ((e.textContent = t[0] + " "), O.appendChild(e), e);
            })),
            I.classList.remove("fade"),
            I.offsetWidth,
            I.classList.add("fade"),
            X.forEach(function (e, i) {
              e.className = i <= t ? "on" : "";
            }),
            l.onsegment && bt && l.onsegment(t, e));
        })(a);
      for (var r = n.segments[a].words, o = -1; o + 1 < r.length && r[o + 1][1] <= e;) o++;
      if (o !== xt) {
        for (var c = 0; c < kt.length; c++) kt[c].className = c < o ? "said" : c === o ? "now" : "";
        if (((xt = o), o >= 0)) {
          var s = kt[o];
          s.offsetTop + s.offsetHeight > O.scrollTop + O.clientHeight &&
            (O.scrollTop = s.offsetTop - kt[0].offsetTop);   /* celé řádky, čtený řádek nahoře */
        }
      }
      if ((n.okno && x && x.rec && x.rec(e, 0 | n.segments[a].who, n.env.charAt(Math.floor(e * n.fps)) || "0", a), (B.style.width = Math.min(100, (e / n.duration) * 100) + "%"), x && x.update(e), M)) {
        var f = n.env.charAt(Math.floor(e * n.fps)) || "0",
          d = 0 | n.segments[a].who;
        (M.forEach(function (t, i) {
          var a = i === d;
          (U69.hraj(t, i, e, a && bt, f),
            t.head.setAttribute(
              "transform",
              "translate(0 " +
                (Math.sin(e * (a ? 2.1 : 1.1) + i) * (a ? 5 : 2)).toFixed(1) +
                ") rotate(" +
                (Math.sin(0.9 * e + i) * (a ? 1.6 : 0.8)).toFixed(2) +
                " " +
                t.cx +
                " " +
                (t.cy + 150) +
                ")",
            ),
            t.root.setAttribute("opacity", a ? 1 : 0.82));
          var r = M.length,
            o = a ? 0.35 * Math.sign((r - 1) / 2 - i) : 0.7 * Math.sign(d - i);
          ((t.ly = (t.ly || 0) + 0.08 * (o - (t.ly || 0))),
            t.look(t.ly + 0.08 * Math.sin(0.5 * e + i), a ? 0 : 0.1));
        }));
      } else if (L) {
        if (STRIH) {
          var mluvi = 0 | n.segments[a].who;
          STRIH.forEach(function (x, i) {
            x.el.style.visibility = i === mluvi ? "visible" : "hidden";
          });
          L = (STRIH[mluvi] || STRIH[0]).rig;
        }
        (U69.hraj(L, 0, e, bt, n.env.charAt(Math.floor(e * n.fps)) || "0"),
          L.look(0.4 * Math.sin(0.45 * e) + 0.1 * Math.sin(1.3 * e), 0.25 * Math.sin(0.6 * e)),
          L.head.setAttribute(
            "transform",
            "translate(0 " +
              (5 * Math.sin(2.1 * e)).toFixed(1) +
              ") rotate(" +
              (1.6 * Math.sin(0.9 * e)).toFixed(2) +
              " " +
              L.cx +
              " " +
              (L.cy + 150) +
              ")",
          ));
      }
    }
    function qt() {
      if (bt) {
        var t = Mt();
        if (t >= n.duration) return (s.stop(), Lt(n.duration - 0.01), void (l.onend && l.onend()));
        (Lt(t), (ut = requestAnimationFrame(qt)));
      }
    }
    function At(t) {
      if (!pt && ht) {
        var e = function () {
          try {
            ht.currentTime = Math.max(0, t());
          } catch (t) {}
        };
        ht.readyState >= 1 ? e() : ht.addEventListener("loadedmetadata", e, { once: !0 });
        var i = ht.play();
        i && i.then
          ? i
              .then(function () {
                bt
                  ? ((mt = !0), ht.readyState >= 1 && Math.abs(ht.currentTime - t()) > 0.4 && e())
                  : ht.pause();
              })
              .catch(function () {
                ((mt = !1), l.onblocked && l.onblocked());
              })
          : (mt = !0);
      }
    }
    ((this.duration = n.duration),
      (this.usta = U69.plan),
      /* hlas právě vyslovuje místo s časem cas; mez = kam nejdál smí ústa a titulky, než se hlas ozve znovu */
      (this.sladit = function (cas, mez, tempo) {
        if (!bt) return;
        var ted = Mt(), rozdil = cas - ted;
        ((MEZ = 1e9), (vt = performance.now()));
        if (Math.abs(rozdil) > 0.35) ((yt = Math.max(0, cas)), (TEMPO = tempo || 1));
        else ((yt = ted), (TEMPO = Math.max(0.4, Math.min(2.2, (tempo || 1) * (1 + 1.6 * rozdil)))));
        MEZ = null == mez ? 1e9 : Math.max(mez, yt);
      }),
      (this.uvolni = function () {
        if (bt) ((yt = Mt()), (vt = performance.now()), (MEZ = 1e9), (TEMPO = 1));
      }),
      (this.dress = L ? L.dress : ""),
      (this.time = Mt),
      (this.start = function (t) {
        ((yt = Math.max(0, t || 0)),
          (vt = performance.now()),
          (TEMPO = 1),
          (MEZ = 1e9),
          (bt = !0),
          D3 && D3.bezi(!0),
          (gt = -1),
          cancelAnimationFrame(ut),
          (ut = requestAnimationFrame(qt)),
          At(function () {
            return yt + (performance.now() - vt) / 1e3;
          }));
      }),
      (this.pause = function () {
        try {
          n.__klipH && n.__klipH.pause && n.__klipH.pause();
        } catch (t) {}
        bt && ((yt = Mt()), (bt = !1), (mt = !1), cancelAnimationFrame(ut), ht && ht.pause(), D3 && D3.bezi(!1));
      }),
      (this.resume = function () {
        try {
          n.__klipH && n.__klipH.resume && n.__klipH.resume();
        } catch (t) {}
        bt || s.start(yt);
      }),
      (this.unmute = function () {
        if (((pt = !1), bt)) {
          var t = Mt();
          ((yt = t),
            (vt = performance.now()),
            At(function () {
              return t;
            }));
        }
      }),
      (this.stop = function () {
        ((bt = !1), (mt = !1), cancelAnimationFrame(ut), ht && ht.pause());
        try {
          n.__klipH && n.__klipH.stop && n.__klipH.stop();
        } catch (t) {}
      }),
      (this.isRunning = function () {
        return bt;
      }),
      (this.seek = function (t) {
        var e = bt;
        (s.stop(), (yt = Math.max(0, Math.min(t, n.duration - 0.01))), (gt = -1), Lt(yt), e && s.start(yt));
      }));
  }
  (($.SCENES = {
    ulice: "Pražská ulice",
    hrad: "Pražský hrad (vláda)",
    vlajka: "Vlajka státu (zahraničí)",
    hory: "Hory (výstraha, počasí)",
    silnice: "Silnice s kamionem (doprava)",
    nemocnice: "Nemocnice (zdraví)",
    ekonomika: "Město a graf (ekonomika)",
    kultura: "Divadlo (kultura)",
    sport: "Stadion (sport)",
    skola: "Třída (škola, mládež)",
    park: "Park (senioři, volný čas)",
    soud: "Soud a instituce (demokracie)",
    studio: "Televizní studio (pořady, úvod a závěr)",
  }),
    ($.PERSONAS = k),
    /* na dovolené a propuštění: ve vysílání je nahradí zástup, karta zůstává */
    ($.NEAKTIVNI = mimo),
    ($.STAVY = { "specialni-projekty": "na speciálních projektech", dovolena: "na dovolené", propusteni: "už u nás nepracuje" }),
    ($.karta = function (id) {
      return (
        mimo.filter(function (m) {
          return m.id === id;
        })[0] || $.persona(id)
      );
    }),
    ($.sound = X),
    ($.persona = function (t) {
      var e;
      for (e = 0; e < k.length; e++) if (k[e].id === t) return k[e];
      for (e = 0; e < x.length; e++) if (x[e].id === t) return x[e];
      for (e = 0; e < mimo.length; e++)
        if (mimo[e].id === t && mimo[e].zastup)
          for (var z = 0; z < k.length; z++) if (k[z].id === mimo[e].zastup) return k[z];
      return k[0];
    }),
    ($.setGuests = function (t) {
      x = (t || []).map(function (t) {
        var e = {};
        for (var i in t) e[i] = t[i];
        return (
          (e.guest = !0),
          (e.blocks = []),
          (e.pitch = e.pitch || ("f" === e.g ? 1.08 : 0.94)),
          (e.rate = e.rate || 1),
          (e.bio = e.bio || ""),
          (e.motto = e.motto || ""),
          e
        );
      });
    }),
    ($.Portrait = function (a, o, n, l) {
      var c = q(o, { mode: "hover", view: [0.24, 0, 0.8, 0.84] });
      if (c) return t.PresenterRig(a, c);
      if (o && o.foto) {
        var fb = ((document.querySelector('script[src*="svgplayer"]') || {}).src || "assets/").replace(/[^\/]*$/, ""),
          fi = document.createElement("img");
        ((a.innerHTML = ""),
          (fi.src = fb + o.foto.cut),
          (fi.alt = o.name + " – postava vytvořená umělou inteligencí"),
          (fi.style.cssText = "width:100%;height:100%;display:block;object-fit:cover;object-position:50% 0;background:linear-gradient(#dfe7f3,#b9c7dc)"),
          a.appendChild(fi));
        return { stop: function () {}, setMouth: function () {}, setMood: function () {}, setViseme: function () {}, setBlink: function () {} };
      }
      (e(), (a.innerHTML = ""), (n = n || { eye: "normal", bg1: "#dfe7f3", bg2: "#b9c7dc" }));
      var s = i(
          "svg",
          {
            viewBox: "100 72 400 460",
            preserveAspectRatio: "xMidYMid slice",
            style: "width:100%;height:100%;display:block",
          },
          a,
        ),
        f = i("defs", {}, s),
        d = "pg" + Math.random().toString(36).slice(2),
        h = i("linearGradient", { id: d, x1: 0, y1: 0, x2: 0, y2: 1 }, f);
      (i("stop", { offset: 0, "stop-color": n.bg1 || "#dfe7f3" }, h),
        i("stop", { offset: 1, "stop-color": n.bg2 || "#b9c7dc" }, h),
        i("rect", { x: 0, y: 0, width: 1600, height: 900, fill: "url(#" + d + ")" }, s),
        i("circle", { cx: 300, cy: 300, r: 190, fill: "#fff", opacity: 0.25 }, s));
      var p = w(s, n, null == l ? r(o.id) : l, o),
        u = performance.now(),
        v = t.NTV_USTA.mrkani(),
        VEN = !1,
        y = !0;
      return (
        requestAnimationFrame(function t() {
          if (y && s.isConnected) {
            var e = (performance.now() - u) / 1e3;
            p.head.setAttribute(
              "transform",
              "translate(0 " +
                (3 * Math.sin(1.6 * e)).toFixed(1) +
                ") rotate(" +
                (1.2 * Math.sin(0.7 * e)).toFixed(2) +
                " " +
                p.cx +
                " " +
                (p.cy + 150) +
                ")",
            );
            (VEN || p.setBlink(v(e)), requestAnimationFrame(t));
          }
        }),
        {
          avatar: p,
          setMouth: p.setMouth,
          setViseme: p.setViseme,
          setBlink: function (b) {
            ((VEN = !0), p.setBlink(b));
          },
          stop: function () {
            y = !1;
          },
        }
      );
    }),
    (ZN3 = { zpravy: "svet", sport: "sport", pocasi: "slunce", domaci: "politika", zahranici: "svet", region: "mesto", zdravi: "nemocnice", ekonomika: "ekonomika", kultura: "divadlo" }),
    ($.Bumper = function (n, l, c) {
      (e(), (c = c || {}));
      var f = G[(l = l || {}).type] || G.zpravy,
        h = this,
        p = new Date();
      ((n.innerHTML = ""), n.classList.add("svc-root"));
      var u = a("svc-host", n),
        v = a("svc", u);
      function y() {
        var t = u.clientWidth,
          e = u.clientHeight || (9 * t) / 16,
          i = Math.min(t, (16 * e) / 9);
        ((v.style.width = i + "px"), (v.style.height = (9 * i) / 16 + "px"));
      }
      (y(),
        t.ResizeObserver && new ResizeObserver(y).observe(u),
        (v.style.background = "linear-gradient(135deg," + f.bg[0] + "," + f.bg[1] + ")"));
      for (
        var b = i("svg", { viewBox: "0 0 1600 900", preserveAspectRatio: "xMidYMid slice" }, v),
          m = (i("defs", {}, b), []),
          g = 0;
        g < 7;
        g++
      )
        m.push({
          e: i(
            "rect",
            {
              x: 0,
              y: -300,
              width: 90 + 20 * g,
              height: 1600,
              fill: "#fff",
              opacity: 0.05 + (g % 3) * 0.02,
              transform: "",
            },
            b,
          ),
          o: 260 * g,
          v: 160 + 25 * g,
        });
      var k = i("g", {}, b),
        x = [],
        w = o(r(l.type + (l.title || "")));
      if ("vanoce" === l.type || (l.type, 0))
        for (g = 0; g < 90; g++)
          x.push({
            e: i("circle", { r: 2 + 4 * w(), fill: "#fff", opacity: 0.85 }, k),
            x: 1600 * w(),
            y: 900 * w(),
            v: 40 + 60 * w(),
            w: 6 * w(),
          });
      if ("novyrok" === l.type)
        for (g = 0; g < 5; g++) {
          for (var M = i("g", {}, k), L = [], q = 0; q < 18; q++)
            L.push(
              i("circle", { r: 5, fill: ["#ffd166", "#ef476f", "#06d6a0", "#8ecae6", "#fff"][q % 5] }, M),
            );
          x.push({ g: M, sp: L, x: 200 + 1200 * w(), y: 120 + 380 * w(), ph: 2.4 * w() });
        }
      if ("pocasi" === l.type) {
        var E = i("g", { transform: "translate(1300 220)" }, k);
        for (i("circle", { r: 90, fill: "#ffd84d" }, E), g = 0; g < 12; g++)
          i(
            "rect",
            {
              x: -6,
              y: -170,
              width: 12,
              height: 50,
              rx: 6,
              fill: "#ffd84d",
              transform: "rotate(" + 30 * g + ")",
            },
            E,
          );
        var z = i("g", {}, k);
        ([
          [0, 0, 80],
          [70, -30, 70],
          [140, 0, 75],
          [70, 25, 85],
        ].forEach(function (t) {
          i("ellipse", { cx: t[0], cy: t[1], rx: t[2], ry: 0.6 * t[2], fill: "#fff" }, z);
        }),
          x.push({ sun: E, cl: z }));
      }
      if ("sport" === l.type) {
        var F = i("g", {}, k);
        (i("circle", { r: 70, fill: "#fff", stroke: "#222", "stroke-width": 5 }, F),
          s(F, 0, 0, 30, "#222", -Math.PI / 2),
          x.push({ ball: F }));
      }
      if ("timer" === l.type || "svatek" === l.type) {
        var R = i("g", { transform: "translate(800 450)" }, k);
        i("circle", { r: 330, fill: "none", stroke: "#fff", "stroke-opacity": 0.1, "stroke-width": 22 }, R);
        var S = i(
          "circle",
          {
            r: 330,
            fill: "none",
            stroke: "#fff",
            "stroke-opacity": 0.35,
            "stroke-width": 22,
            "stroke-dasharray": "420 1650",
            "stroke-linecap": "round",
          },
          R,
        );
        x.push({ arc: S });
      }
      if (
        ("svatek" === l.type && d(i("g", { transform: "translate(1330 90)" }, k), "CZ", 180, 120),
        "breaking" === l.type || "vystraha" === l.type)
      ) {
        var Z = i("rect", { x: 0, y: 0, width: 1600, height: 900, fill: "#fff", opacity: 0 }, k);
        x.push({ flashbar: Z });
      }
      if (f.icon) {
        var Q = i("g", { transform: "translate(1390 230)", opacity: 0.9 }, k);
        (H(Q, f.icon), x.push({ icon: Q }));
      }
      var _ = a("bmp", v),
        P = a("bmp-logo", _);
      if (
        ((P.innerHTML = A() + "<span></span>"),
        (P.querySelector("span").textContent = l.station || "Naše TV"),
        f.ad)
      ) {
        if (
          ((v.style.background = "linear-gradient(135deg," + (l.color || "#333") + ",#111)"),
          (a("", v, l.badge || "REKLAMA").style.cssText =
            "position:absolute;left:2.2cqw;top:2.2cqw;background:#fff;color:#111;font-weight:900;font-size:1.6cqw;padding:.4cqw 1.1cqw;border-radius:.5cqw;letter-spacing:.15cqw;z-index:3"),
          l.icon)
        ) {
          var D = i("g", { transform: "translate(1330 300)", opacity: 0.95 }, k);
          (H(D, l.icon), x.push({ adicon: D }));
        }
        P.style.display = "none";
      }
      var I = a("bmp-title" + (f.flash ? " flash" : ""), _, l.title || f.title);
      f.ad &&
        ((I.style.textTransform = "none"),
        (I.style.fontSize = "5.2cqw"),
        (I.style.maxWidth = "62cqw"),
        (_.style.alignItems = "flex-start"),
        (_.style.textAlign = "left"),
        (_.style.paddingLeft = "7cqw"));
      var U = null,
        j = l.sub || "";
      if ("novyrok" === l.type) ((U = T(1, 1, p)), (j = j || "Do Nového roku " + U.getFullYear() + " zbývá"));
      else if ("vanoce" === l.type) ((U = T(12, 24, p)), (j = j || "Do Štědrého dne zbývá"));
      else if ("svatek" === l.type) {
        var O = C(p);
        ((U = O.d), (j = j || O.name + " (" + O.d.getDate() + ". " + (O.d.getMonth() + 1) + ".) – zbývá"));
      } else
        "timer" === l.type &&
          ((U = new Date(l.target || Date.now() + 6e4)), (j = j || "Další relace začne za"));
      j && a("bmp-sub", _, j);
      var B = U ? a("bmp-timer", _, "") : null;
      if (f.ad && l.sponsor) {
        var V = a("bmp-sub", _, (l.sponsorLabel || "Zadavatel: ") + l.sponsor);
        ((V.style.opacity = ".75"), (V.style.fontSize = "1.7cqw"));
      }
      var X = a("bmp-tick", v),
        K = document.createElement("span"),
        W = l.ticker || "";
      ((K.textContent = (W ? W + "   •   " : "") + Array(6).join(f.tick + "   •   ")),
        X.appendChild(K),
        Y(n, v, y));
      /* 2.87: znělka ve 3D studiu – titulek na velké obrazovce, kamera od ní odjede do studia, kde naváže první zpráva */
      if (t.NTV3D && !f.ad && !U && ZN3[l.type]) {
        var zb = a("bmp3"), dum = a("", v), sty = stylStudia((l.title || "") + " " + (f.title || ""));
        zb.style.backgroundImage = "linear-gradient(100deg,rgba(18,58,140,.93) 0%,rgba(36,98,201,.82) 48%,rgba(60,130,235,.18) 100%),url(" + (((document.querySelector('script[src*="svgplayer"]') || {}).src || "assets/").replace(/[^\/]*$/, "") + "podklady/" + ZN3[l.type] + "-1.webp") + ")";
        (v.insertBefore(zb, dum), zb.appendChild(_), (_.style.color = "#fff"));
        if (t.NTV3D.pripoj(v, { obraz: zb, postava: dum, kx: 0.185, ky: 0.35, styl: sty, znelka: l.duration || (f.short ? 3.6 : 6), slavnost: t.NTV_SILV && NTV_SILV.vyzdoba() })) (b.remove(), v.classList.add("s3d"), (v.style.background = "#e9f1fb"));
        else (v.appendChild(_), zb.remove(), dum.remove());
      }
      var J = l.duration || (U ? 8 : f.short ? 3.6 : 6),
        $ = performance.now(),
        tt = 0,
        et = !0,
        it = c.music ? N(l.type, { volume: c.volume }) : null;
      ((tt = requestAnimationFrame(function t() {
        if (et) {
          var e = (performance.now() - $) / 1e3;
          if (
            (m.forEach(function (t) {
              var i = ((t.o + t.v * e) % 2200) - 400;
              t.e.setAttribute("transform", "translate(" + i.toFixed(0) + " 0) rotate(22)");
            }),
            x.forEach(function (t) {
              if (t.v) {
                var i = ((t.y + t.v * e) % 920) - 10;
                (t.e.setAttribute("cx", (t.x + 20 * Math.sin(e + t.w)).toFixed(1)),
                  t.e.setAttribute("cy", i.toFixed(1)));
              }
              if (t.sp) {
                var a = ((e + t.ph) % 2.4) / 2.4,
                  r = 160 * a;
                t.sp.forEach(function (e, i) {
                  var o = (i / t.sp.length) * Math.PI * 2;
                  (e.setAttribute("cx", (t.x + Math.cos(o) * r).toFixed(1)),
                    e.setAttribute("cy", (t.y + Math.sin(o) * r + a * a * 60).toFixed(1)),
                    e.setAttribute("opacity", (1 - a).toFixed(2)));
                });
              }
              if (
                (t.sun &&
                  (t.sun.setAttribute("transform", "translate(1300 220) rotate(" + (20 * e).toFixed(1) + ")"),
                  t.cl.setAttribute(
                    "transform",
                    "translate(" + (1100 + 60 * Math.sin(0.7 * e)).toFixed(0) + " 320)",
                  )),
                t.ball)
              ) {
                var o = 640 - 260 * Math.abs(Math.sin(3 * e));
                t.ball.setAttribute(
                  "transform",
                  "translate(1350 " + o.toFixed(0) + ") rotate(" + (200 * e).toFixed(0) + ")",
                );
              }
              if (
                (t.arc && t.arc.setAttribute("transform", "rotate(" + (90 * e).toFixed(0) + ")"), t.adicon)
              ) {
                var n = Math.min(1, 2 * e) * (1 + 0.04 * Math.sin(3 * e));
                t.adicon.setAttribute("transform", "translate(1330 300) scale(" + n.toFixed(3) + ")");
              }
              if (t.icon) {
                var l = Math.min(1, 2.5 * e) * (1 + 0.03 * Math.sin(4 * e));
                t.icon.setAttribute("transform", "translate(1390 230) scale(" + (0.8 * l).toFixed(3) + ")");
              }
              t.flashbar && t.flashbar.setAttribute("opacity", e % 0.7 < 0.12 ? 0.12 : 0);
            }),
            B &&
              (B.textContent = (function (t) {
                t < 0 && (t = 0);
                var e = Math.floor(t / 1e3),
                  i = Math.floor(e / 86400);
                e -= 86400 * i;
                var a = Math.floor(e / 3600);
                e -= 3600 * a;
                var r = Math.floor(e / 60);
                function o(t) {
                  return ("0" + t).slice(-2);
                }
                return ((e -= 60 * r), (i ? i + " d  " : "") + o(a) + ":" + o(r) + ":" + o(e));
              })(U.getTime() - Date.now())),
            e >= J)
          )
            return (h.stop(), void (c.onend && c.onend()));
          tt = requestAnimationFrame(t);
        }
      })),
        (this.stop = function () {
          ((et = !1), cancelAnimationFrame(tt), it && (it.stop(), (it = null)));
        }),
        (this.isRunning = function () {
          return et;
        }),
        (this.time = function () {
          return (performance.now() - $) / 1e3;
        }),
        (this.duration = J));
    }),
    ($.playJingle = N),
    ($.renderJingle = V),
    ($.audioUnlock = D),
    ($.prepareJingles = P),
    ($.BUMPERS = G),
    ($.logoSVG = A),
    ($.nextHoliday = C),
    ($.FLAGS = Object.keys(f)),
    (t.SvgClip = $));
})(window),
  (function (t) {
    "use strict";
    function e(t) {
      return new Promise(function (e, i) {
        var a = new Image();
        ((a.onload = function () {
          e(a);
        }),
          (a.onerror = i),
          (a.src = t));
      });
    }
    t.Portrait3D = function (i, a) {
      var r = !!a.cut;
      ((i.innerHTML = ""),
        i.style.position || (i.style.position = "relative"),
        (i.style.overflow = "hidden"),
        (i.style.background = r ? "transparent" : "#2a0d12"),
        r && (a.img = a.cut));
      var o = (a.focus || [0.5, 0.3])[0],
        n = (a.focus || [0.5, 0.3])[1],
        l = a.zoom || 1,
        c = document.createElement("img");
      ((c.src = a.img),
        (c.alt = a.alt || ""),
        (c.loading = "lazy"),
        (c.style.cssText =
          "position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:" +
          100 * o +
          "% " +
          100 * n +
          "%"),
        i.appendChild(c));
      var s = document.createElement("span");
      (!1 === a.badge && (s.style.display = "none"),
        (s.textContent = "AI"),
        (s.title = "Postava i obraz jsou vytvořené umělou inteligencí"),
        (s.style.cssText =
          (!1 === a.badge ? "display:none;" : "") +
          "position:absolute;right:6px;top:6px;z-index:2;font:700 10px/1 system-ui,sans-serif;letter-spacing:.06em;color:#fff;background:rgba(15,23,42,.72);padding:4px 6px;border-radius:5px"),
        i.appendChild(s));
      var f = document.createElement("canvas"),
        d = null;
      try {
        d = f.getContext("webgl", { antialias: !1, premultipliedAlpha: !1, alpha: r });
      } catch (t) {}
      if (!d) return { setMouth: function () {}, stop: function () {} };
      var h = t.matchMedia && t.matchMedia("(prefers-reduced-motion: reduce)").matches,
        p = 0,
        u = 0,
        v = !!a.live,
        y = !0,
        b = 0,
        m = !1,
        g = 0,
        k = 0,
        x = 0,
        w = 0,
        M = 0,
        L = 0,
        q = performance.now(),
        VIS = !1,
        BL = null,
        MR = t.NTV_USTA.mrkani(),
        V0 = { o: 0, w: 0, p: 0, f: 0, z: 0, j: 0 },
        T = 3,
        C = 4,
        z = {};
      function F(t, e) {
        var i = d.createShader(t);
        return (d.shaderSource(i, e), d.compileShader(i), i);
      }
      function R(t, e) {
        var i = d.createTexture();
        (d.activeTexture(d.TEXTURE0 + t),
          d.bindTexture(d.TEXTURE_2D, i),
          d.texImage2D(d.TEXTURE_2D, 0, d.RGBA, d.RGBA, d.UNSIGNED_BYTE, e),
          d.texParameteri(d.TEXTURE_2D, d.TEXTURE_MIN_FILTER, d.LINEAR),
          d.texParameteri(d.TEXTURE_2D, d.TEXTURE_MAG_FILTER, d.LINEAR),
          d.texParameteri(d.TEXTURE_2D, d.TEXTURE_WRAP_S, d.CLAMP_TO_EDGE),
          d.texParameteri(d.TEXTURE_2D, d.TEXTURE_WRAP_T, d.CLAMP_TO_EDGE));
      }
      function S(e) {
        if (((b = 0), y && f.isConnected)) {
          var r = (e - q) / 1e3,
            c = v || m || e < g;
          L += 0.06 * ((c ? 1 : 0) - L);
          var s = c ? k + Math.sin(0.9 * r) * (v ? 0.3 : 0.1) + (v ? 0.22 * Math.sin(0.37 * r + 2) : 0) : 0,
            h = c ? x + Math.sin(0.7 * r + 1) * (v ? 0.16 : 0.06) + 0.25 * u : 0;
          ((u += 0.38 * (p - u)),
            VIS || (V0.o = u),
            d.uniform4f(z.mv, V0.o, V0.w, V0.p, V0.z),
            d.uniform3f(z.mw, V0.f, V0.j, 0),
            (w += 0.085 * (s - w)),
            (M += 0.085 * (h - M)));
          var F = 0;
          null !== BL ? (F = BL) : c && a.blink && (F = MR(r));
          (!(function () {
            var e = i.getBoundingClientRect(),
              a = Math.min(2, t.devicePixelRatio || 1),
              r = Math.max(2, Math.round(e.width * a)),
              c = Math.max(2, Math.round(e.height * a));
            (f.width === r && f.height === c) || ((f.width = r), (f.height = c), d.viewport(0, 0, r, c));
            var s,
              h,
              p = r / c,
              u = T / C;
            (p > u ? ((s = 1), (h = u / p)) : ((h = 1), (s = p / u)),
              (s /= l),
              (h /= l),
              d.uniform4f(z.crop, (1 - s) * o, (1 - h) * n, s, h));
          })(),
            d.uniform2f(z.off, 0.042 * w, 0.026 * M),
            d.uniform1f(z.blink, F),
            d.uniform1f(z.breath, Math.sin(1.5 * r) * L),
            d.drawArrays(d.TRIANGLE_STRIP, 0, 4),
            (c || L > 0.01 || Math.abs(w) + Math.abs(M) > 0.002) && (b = requestAnimationFrame(S)));
        }
      }
      function Z() {
        !b && y && (b = requestAnimationFrame(S));
      }
      return (
        Promise.all([e(a.img), e(a.depth)]).then(
          function (e) {
            if (y) {
              ((T = e[0].naturalWidth), (C = e[0].naturalHeight));
              var r = d.createProgram();
              if (
                (d.attachShader(
                  r,
                  F(
                    d.VERTEX_SHADER,
                    "attribute vec2 a;varying vec2 v;void main(){v=a*0.5+0.5;v.y=1.0-v.y;gl_Position=vec4(a,0.0,1.0);}",
                  ),
                ),
                d.attachShader(
                  r,
                  F(
                    d.FRAGMENT_SHADER,
                    "#ifdef GL_FRAGMENT_PRECISION_HIGH\nprecision highp float;\n#else\nprecision mediump float;\n#endif\nvarying vec2 v;uniform sampler2D img,dep;uniform vec2 off;uniform vec4 crop;uniform float blink,breath;\nuniform vec4 e1,e2,mth,mv;uniform vec3 mw;uniform vec2 mk;\n/* víčko: hrana sjede z horního okraje oka T k dolnímu B; pod ní je kůže odebraná zpod oka a linka řas */\nvec3 vicko(vec3 k,vec2 p,vec4 e){\n float n=(p.x-e.x)/(e.z*0.94);if(abs(n)>=1.0||blink<0.005)return k;\n float c=pow(1.0-n*n,0.75),T=e.y+e.w*(0.12-1.07*c),B=e.y+e.w*(0.14+0.64*c),h=mix(T,B,blink),y=(h-p.y)/e.w;\n if(y<-0.12||p.y<T-0.35*e.w)return k;\n vec3 ku=texture2D(img,vec2(p.x,B+e.w*(0.5+0.65*max(y,0.0)))).rgb*(0.97-0.10*smoothstep(0.7,1.7,y));\n float u=smoothstep(T-0.3*e.w,T+0.1*e.w,p.y)*smoothstep(-0.03,0.05,y)*smoothstep(0.0,0.12,blink);\n k=mix(k,ku,u);\n float r=(0.10+0.12*c);\n return mix(k,vec3(0.11,0.065,0.055),0.85*smoothstep(0.0,0.15,blink)*smoothstep(-0.10,-0.02,y)*(1.0-smoothstep(r*0.5,r,y))*smoothstep(0.0,0.25,c));}\nvoid main(){\n vec2 uv=crop.xy+v*crop.zw;vec2 p=uv;\n for(int i=0;i<4;i++){float d=texture2D(dep,p).r;p=uv-off*(d-0.34);}\n float d=texture2D(dep,p).r;p.y+=breath*0.0035*smoothstep(0.42,0.95,uv.y)*smoothstep(0.2,0.6,d);\n vec2 po=p;\n /* ústa: mv = otevření, šířka, sevření, zuby; mw = f/v, jazyk, –; mk = prohnutí rtů, poměr stran */\n float hw=mth.z,s=mk.y/hw;\n float kul=max(0.0,-mv.y),sir=max(0.0,mv.y);\n vec2 r=vec2((p.x-mth.x)/hw,(p.y-mth.y)*s);\n /* šířka: koutky se posunou na k·půlšířky, od nich se posun rozplyne do R – líce zůstanou na místě */\n float k=1.0+(0.10*sir-0.40*kul)*exp(-1.5*r.y*r.y),R=2.0,ax=abs(r.x);\n float bx=ax<k?ax/k:ax<R?1.0+(ax-k)*(R-1.0)/(R-k):ax;\n bx=mix(bx,ax,smoothstep(k,R,ax)*0.5);\n p.x=mth.x+sign(r.x)*bx*hw;\n float q=(p.x-mth.x)/hw,q2=min(q*q,1.6);\n float lx=mth.y+mth.w*(p.x-mth.x)-mk.x*q2,ly=lx+mk.x*q2*min(0.8,0.75*kul+0.45*mv.x);\n float dy=(p.y-ly)*s;\n float pr=pow(max(0.0,1.0-q2/0.92),0.75+0.35*(1.0-kul));\n float gu=pr*(0.10*mv.x+0.035*mv.w*(1.0-mv.z)+0.07*mw.x),gd=pr*(0.50*mv.x*(1.0-0.8*mw.x)+0.02*mw.x);\n float vn=0.0;vec3 uv3=vec3(0.0);\n if(gu+gd>0.012&&dy>-gu&&dy<gd){\n  float m=0.018;vn=smoothstep(-gu,-gu+m,dy)*(1.0-smoothstep(gd-m,gd,dy));\n  float h=dy+gu;uv3=vec3(0.16,0.045,0.055);\n  float ja=smoothstep(gd-(0.10+0.16*mw.y)*(0.4+mv.x),gd,dy)*(1.0-0.5*q2);\n  uv3=mix(uv3,vec3(0.62,0.27,0.28),ja*0.85*step(0.08,mv.x));\n  float vz=(0.10+0.13*mv.w)*(1.0-0.35*q2);\n  float zu=(1.0-smoothstep(vz-0.03,vz,h))*smoothstep(0.03,0.3,mv.w)*(1.0-smoothstep(0.62,0.86,abs(q)));\n  float mez=0.84+0.16*smoothstep(0.0,0.12,abs(fract(q*4.2+0.5)-0.5)*1.0);\n  uv3=mix(uv3,vec3(0.84,0.80,0.76)*(1.0-0.55*q2)*mez*(0.74+0.26*smoothstep(0.0,0.07,h)),zu);\n }\n float sy;\n if(dy<0.0){sy=min(0.0,dy+gu*(1.0-smoothstep(0.0,0.75,-dy-gu)));}\n else{sy=max(0.0,dy-gd*(1.0-smoothstep(0.0,1.9,dy-gd)));}\n float okoli=(1.0-smoothstep(0.85,1.25,abs(q)));\n sy*=1.0+okoli*(0.55*mv.z*exp(-9.0*sy*sy)-0.16*kul*exp(-7.0*sy*sy)+0.6*mw.x*step(0.0,sy)*exp(-9.0*sy*sy));\n p.y=mix(ly,lx,exp(-1.2*sy*sy))+sy/s;\n vec4 c=texture2D(img,clamp(p,0.001,0.999));\n c.rgb*=1.0-0.22*mv.z*okoli*exp(-900.0*sy*sy);\n c.rgb=vicko(vicko(c.rgb,po,e1),po,e2);\n gl_FragColor=vec4(mix(c.rgb,uv3,vn),c.a);}",
                  ),
                ),
                d.linkProgram(r),
                d.getProgramParameter(r, d.LINK_STATUS))
              ) {
                d.useProgram(r);
                var o = d.createBuffer();
                (d.bindBuffer(d.ARRAY_BUFFER, o),
                  d.bufferData(
                    d.ARRAY_BUFFER,
                    new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]),
                    d.STATIC_DRAW,
                  ));
                var n = d.getAttribLocation(r, "a");
                (d.enableVertexAttribArray(n),
                  d.vertexAttribPointer(n, 2, d.FLOAT, !1, 0, 0),
                  ["off", "crop", "blink", "breath", "e1", "e2", "img", "dep", "mth", "mv", "mw", "mk"].forEach(
                    function (t) {
                      z[t] = d.getUniformLocation(r, t);
                    },
                  ),
                  R(0, e[0]),
                  R(1, e[1]),
                  d.uniform1i(z.img, 0),
                  d.uniform1i(z.dep, 1));
                var l = a.eyes || [
                  [0, 0, 0.001, 0.001],
                  [0, 0, 0.001, 0.001],
                ];
                (d.uniform4f(z.e1, l[0][0], l[0][1], l[0][2], l[0][3]),
                  d.uniform4f(z.e2, l[1][0], l[1][1], l[1][2], l[1][3]));
                var c = a.mouth || [0, 0, 0.001, 0];
                if (
                  (d.uniform4f(z.mth, c[0], c[1], c[2], c[3]),
                  d.uniform2f(z.mk, c[4] || 0, C / T),
                  (f.style.cssText = "position:absolute;inset:0;width:100%;height:100%;display:block"),
                  i.insertBefore(f, s),
                  Z(),
                  !h && !v)
                ) {
                  var p = a.zone || i.parentNode || i;
                  (p.addEventListener("pointerenter", function () {
                    ((m = !0), Z());
                  }),
                    p.addEventListener("pointermove", function (t) {
                      var e = i.getBoundingClientRect();
                      ((k = Math.max(-1, Math.min(1, 2 * ((t.clientX - e.left) / e.width - 0.5)))),
                        (x = Math.max(-1, Math.min(1, 1.6 * ((t.clientY - e.top) / e.height - 0.4)))),
                        (m = "touch" !== t.pointerType) || (g = performance.now() + 3500),
                        Z());
                    }),
                    p.addEventListener("pointerleave", function () {
                      ((m = !1), (k = x = 0), Z());
                    }),
                    p.addEventListener("pointerdown", function (t) {
                      "touch" === t.pointerType && ((g = performance.now() + 3500), Z());
                    }),
                    t.ResizeObserver && new ResizeObserver(Z).observe(i));
                }
              }
            }
          },
          function () {
            a.live && (i.style.display = "none");
          },
        ),
        {
          setMouth: function (t) {
            p = Math.max(0, Math.min(1, t));
          },
          setViseme: function (v) {
            ((VIS = !0), (V0 = v), (p = v.o));
          },
          setBlink: function (b) {
            BL = b;
          },
          stop: function () {
            ((y = !1), b && cancelAnimationFrame(b));
          },
        }
      );
    };
  })(window),
  (function (t) {
    "use strict";
    var e = 2,
      i = 3,
      a = 4,
      r = 5,
      o = 6,
      n = 9,
      l = 10,
      c = 11,
      s = 12,
      f = 13;
    function d(t) {
      return document.createElementNS("http://www.w3.org/1999/xhtml", t);
    }
    function h(t) {
      return (t = Math.max(0, Math.min(1, t))) * t * (3 - 2 * t);
    }
    t.PresenterRig = function (p, u) {
      var v = u.view || [0, 0, 1, 1],
        y = u.mode || "hover";
      ((p.innerHTML = ""),
        "static" === getComputedStyle(p).position && (p.style.position = "relative"),
        (p.style.overflow = "hidden"));
      var b = d("div");
      if (
        (b.setAttribute("role", "img"),
        b.setAttribute("aria-label", u.alt || ""),
        (b.style.cssText =
          "position:absolute;inset:0;background:url(" +
          JSON.stringify(u.rest) +
          ") no-repeat;background-size:" +
          100 / v[2] +
          "% " +
          100 / v[3] +
          "%;background-position:" +
          (v[2] < 1 ? (v[0] / (1 - v[2])) * 100 : 50) +
          "% " +
          (v[3] < 1 ? (v[1] / (1 - v[3])) * 100 : 0) +
          "%"),
        p.appendChild(b),
        !1 !== u.badge)
      ) {
        var m = d("span");
        ((m.textContent = "AI"),
          (m.title = "Postava i obraz jsou vytvořené umělou inteligencí"),
          (m.style.cssText =
            "position:absolute;right:6px;top:6px;z-index:2;font:700 10px/1 system-ui,sans-serif;letter-spacing:.06em;color:#fff;background:rgba(15,23,42,.72);padding:4px 6px;border-radius:5px"),
          p.appendChild(m));
      }
      var g = { setMouth: function () {}, setMood: function () {}, stop: function () {} },
        k = d("canvas"),
        x = null;
      try {
        x = k.getContext("webgl", { antialias: !1, premultipliedAlpha: !1, alpha: !0 });
      } catch (t) {}
      if (!x) return g;
      var w,
        M = t.matchMedia && t.matchMedia("(prefers-reduced-motion: reduce)").matches,
        L = u.frames,
        q = u.cols || 4,
        A = u.rows || 4,
        E = {},
        T = !0,
        C = 0,
        z = performance.now(),
        F = "live" === y ? n : a,
        R = F,
        S = 0,
        Z = 0.3,
        Q = u.mood || "neutral",
        _ = n,
        P = 0,
        D = 0,
        I = -9,
        U = 2.5,
        j = -1,
        O = 1.5,
        B = -1,
        N = !1,
        V = 0,
        G = a,
        H = 0,
        X = !1;
      function Y(t) {
        return [(t % q) / q, Math.floor(t / q) / A, 1 / q, 1 / A];
      }
      function K(t, e, i) {
        (t === R && t === F) || (R !== F && (F = R), (R = t), (S = i), (Z = e));
      }
      function W(d) {
        if (((C = 0), T && k.isConnected)) {
          var u = (d - z) / 1e3,
            v = "live" === y,
            b = v || N || d < V;
          (R === F || u - S > Z) && (F = R);
          var m = F === R;
          if (v) {
            var g = u - I < 0.7;
            if (m && j > 0 && u > j) ((j = -1), K(_, 0.32, u));
            else if (m && j < 0 && g && u > U && "sad" !== Q) {
              var w = [i, a, r, a, e, r, i, o][Math.floor(8 * Math.random())];
              ("concern" === Q && (w = Math.random() < 0.5 ? i : r),
                K(w, 0.3 + 0.1 * Math.random(), u),
                (j = u + 1.2 + 1.6 * Math.random()),
                (U = j + 2.2 + 3.2 * Math.random()));
            } else
              m && !g && u - I > 1.4 && I > 0 && !X && ((X = !0), (j = -1), K("joy" === Q ? l : _, 0.4, u));
            g && (X = !1);
          } else {
            var q = N || d < V ? G : a;
            if (m && q !== F && u - H > 0.05) {
              var A = F === n ? a : F;
              (K((A += q > A ? 1 : -1), 0.16, u), (H = u));
            }
          }
          var J,
            $ = 0;
          if (
            b &&
            !M &&
            (B < 0 &&
              u > O &&
              F === R &&
              ((J = F) === n || J === a || J === c || J === i || J === r) &&
              (B = u),
            B >= 0)
          ) {
            var tt = (u - B) / 0.24;
            tt >= 1 || F !== R
              ? ((B = -1), (O = u + 2.4 + 3 * Math.random()))
              : ($ = tt < 0.3 ? tt / 0.3 : tt < 0.5 ? 1 : 1 - (tt - 0.5) / 0.5);
          }
          D += 0.45 * (P - D);
          var et,
            it,
            at,
            rt,
            ot = F,
            nt = R,
            lt = F === R ? 0 : h((u - S) / Z);
          (F === R && $ > 0 && ((nt = f), (lt = h($))),
            (et = p.getBoundingClientRect()),
            (it = Math.min(2, t.devicePixelRatio || 1)),
            (at = Math.max(2, Math.round(et.width * it))),
            (rt = Math.max(2, Math.round(et.height * it))),
            (k.width === at && k.height === rt) ||
              ((k.width = at), (k.height = rt), x.viewport(0, 0, at, rt)));
          var ct = Y(ot),
            st = Y(nt),
            ft = L[ot],
            dt = L[nt];
          (x.uniform4f(E.ra, ct[0], ct[1], ct[2], ct[3]),
            x.uniform4f(E.rb, st[0], st[1], st[2], st[3]),
            x.uniform4f(E.ma, ft[0], ft[1], ft[2], ft[3]),
            x.uniform4f(E.mb, dt[0], dt[1], dt[2], dt[3]),
            x.uniform1f(E.oa, ot === l || ot === s ? 0 : ft[4]),
            x.uniform1f(E.ob, nt === l || nt === s ? 0 : dt[4]),
            x.uniform1f(E.mixv, lt),
            x.uniform1f(E.mopen, D));
          var ht = b && !M ? 1 : 0;
          (x.uniform2f(
            E.sway,
            ht * (0.0025 * Math.sin(0.8 * u) + 8e-4 * Math.sin(1.9 * u)),
            ht * (0.0018 * Math.sin(1.3 * u) + 0.0025 * D),
          ),
            x.clearColor(0, 0, 0, 0),
            x.clear(x.COLOR_BUFFER_BIT),
            x.drawArrays(x.TRIANGLE_STRIP, 0, 4),
            (b || F !== R || $ > 0 || D > 0.01) && (C = requestAnimationFrame(W)));
        }
      }
      function J() {
        !C && T && E.ra && (C = requestAnimationFrame(W));
      }
      return (
        (g.setMouth = function (t) {
          ((P = Math.max(0, Math.min(1, t))), t > 0.12 && (I = (performance.now() - z) / 1e3), J());
        }),
        (g.setMood = function (t) {
          _ = (function (t) {
            return "concern" === t || "sad" === t ? c : n;
          })((Q = t || "neutral"));
          var e = (performance.now() - z) / 1e3;
          ("joy" === Q
            ? (K(l, 0.25, e), (j = e + 0.9))
            : "sad" === Q
              ? (K(s, 0.3, e), (j = e + 1.3))
              : K(_, 0.3, e),
            (U = e + 2.5 + 2 * Math.random()),
            J());
        }),
        ((w = u.atlas),
        new Promise(function (t, e) {
          var i = new Image();
          ((i.onload = function () {
            t(i);
          }),
            (i.onerror = e),
            (i.src = w));
        })).then(
          function (e) {
            if (T) {
              var i = x.createProgram();
              if (
                (x.attachShader(
                  i,
                  c(
                    x.VERTEX_SHADER,
                    "attribute vec2 a;varying vec2 v;void main(){v=a*0.5+0.5;v.y=1.0-v.y;gl_Position=vec4(a,0.0,1.0);}",
                  ),
                ),
                x.attachShader(
                  i,
                  c(
                    x.FRAGMENT_SHADER,
                    "precision mediump float;varying vec2 v;uniform sampler2D atl;uniform vec4 view,ra,rb,ma,mb;uniform float oa,ob,mixv,mopen,asp;uniform vec2 sway;uniform float topfade;vec2 morph(vec2 uv,vec4 me,vec2 c,float ang){vec2 d=uv-c;d.x*=asp;float a=atan(me.w/asp)-ang;float cs=cos(a),sn=sin(a);d=vec2(cs*d.x-sn*d.y,sn*d.x+cs*d.y);d.x/=asp;return me.xy+d;}vec4 samp(vec4 r,vec4 m,float om,vec2 uv){vec2 p=uv;float q=(p.x-m.x)/m.z;float g=mopen*om*pow(max(0.0,1.0-q*q),1.5);float dy=p.y-(m.y+m.w*(p.x-m.x));float ins=0.0;float hz=m.z*asp;if(g>0.0002&&dy>0.0){ins=(1.0-smoothstep(g*0.7,g,dy))*smoothstep(0.0,g*0.25,dy);p.y-=g*(1.0-smoothstep(hz*0.9,hz*3.2,dy))*(1.0-smoothstep(0.9,1.35,abs(q)));}vec4 c=texture2D(atl,r.xy+clamp(p,0.002,0.998)*r.zw);c.rgb=mix(c.rgb,vec3(0.16,0.04,0.05),ins*0.92);return c;}void main(){vec2 uv=view.xy+v*view.zw+sway*smoothstep(0.15,0.55,v.y);vec2 cc=mix(ma.xy,mb.xy,mixv);float an=mix(atan(ma.w/asp),atan(mb.w/asp),mixv);vec4 a=samp(ra,ma,oa,morph(uv,ma,cc,an));vec4 b=samp(rb,mb,ob,morph(uv,mb,cc,an));vec4 c=mix(a,b,mixv);c.a*=smoothstep(0.0,topfade,uv.y)*(1.0-smoothstep(0.93,1.0,uv.y));gl_FragColor=c;}",
                  ),
                ),
                x.linkProgram(i),
                x.getProgramParameter(i, x.LINK_STATUS))
              ) {
                x.useProgram(i);
                var r = x.createBuffer();
                (x.bindBuffer(x.ARRAY_BUFFER, r),
                  x.bufferData(
                    x.ARRAY_BUFFER,
                    new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]),
                    x.STATIC_DRAW,
                  ));
                var o = x.getAttribLocation(i, "a");
                (x.enableVertexAttribArray(o),
                  x.vertexAttribPointer(o, 2, x.FLOAT, !1, 0, 0),
                  [
                    "atl",
                    "view",
                    "ra",
                    "rb",
                    "ma",
                    "mb",
                    "oa",
                    "ob",
                    "mixv",
                    "mopen",
                    "asp",
                    "sway",
                    "topfade",
                  ].forEach(function (t) {
                    E[t] = x.getUniformLocation(i, t);
                  }));
                var n = x.createTexture();
                if (
                  (x.activeTexture(x.TEXTURE0),
                  x.bindTexture(x.TEXTURE_2D, n),
                  x.texImage2D(x.TEXTURE_2D, 0, x.RGBA, x.RGBA, x.UNSIGNED_BYTE, e),
                  x.texParameteri(x.TEXTURE_2D, x.TEXTURE_MIN_FILTER, x.LINEAR),
                  x.texParameteri(x.TEXTURE_2D, x.TEXTURE_MAG_FILTER, x.LINEAR),
                  x.texParameteri(x.TEXTURE_2D, x.TEXTURE_WRAP_S, x.CLAMP_TO_EDGE),
                  x.texParameteri(x.TEXTURE_2D, x.TEXTURE_WRAP_T, x.CLAMP_TO_EDGE),
                  x.uniform1i(E.atl, 0),
                  x.uniform4f(E.view, v[0], v[1], v[2] - v[0], v[3] - v[1]),
                  x.uniform1f(E.topfade, u.topfade || 1e-4),
                  x.uniform1f(E.asp, e.naturalWidth / q / (e.naturalHeight / A)),
                  x.enable(x.BLEND),
                  x.blendFunc(x.ONE, x.ZERO),
                  (k.style.cssText = "position:absolute;inset:0;width:100%;height:100%;display:block"),
                  p.insertBefore(k, b.nextSibling),
                  (b.style.visibility = "hidden"),
                  "live" === y ? g.setMood(Q) : J(),
                  "live" !== y && !M)
                ) {
                  var l = u.zone || p.parentNode || p;
                  (l.addEventListener("pointerenter", function (t) {
                    ((N = "touch" !== t.pointerType), s(t), J());
                  }),
                    l.addEventListener("pointermove", function (t) {
                      (s(t), "touch" === t.pointerType ? (V = performance.now() + 3e3) : (N = !0), J());
                    }),
                    l.addEventListener("pointerleave", function () {
                      ((N = !1), (G = a), J());
                    }),
                    l.addEventListener("pointerdown", function (t) {
                      "touch" === t.pointerType && (s(t), (V = performance.now() + 3e3), J());
                    }),
                    t.ResizeObserver && new ResizeObserver(J).observe(p));
                }
              }
            }
            function c(t, e) {
              var i = x.createShader(t);
              return (x.shaderSource(i, e), x.compileShader(i), i);
            }
            function s(t) {
              var e = p.getBoundingClientRect(),
                i = (t.clientX - e.left) / e.width;
              G = Math.max(0, Math.min(8, Math.round(4 + 2 * (i - 0.5) * 5)));
            }
          },
          function () {},
        ),
        (g.stop = function () {
          ((T = !1), C && cancelAnimationFrame(C));
        }),
        g
      );
    };
  })(window));

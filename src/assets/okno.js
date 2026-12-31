/* Naše TV – studio „U okna“: moderátorka a host sedí z profilu proti sobě, za oknem vymyšlený Manhattan. Vše kreslené, bez obrázků. */
(function (w) {
  "use strict";
  var NS = "http://www.w3.org/2000/svg";
  function el(tag, a, p) { var e = document.createElementNS(NS, tag); for (var k in a) e.setAttribute(k, a[k]); p && p.appendChild(e); return e; }
  function text(p, x, y, s, o) { var e = el("text", Object.assign({ x: x, y: y, "font-family": "Segoe UI, Arial, sans-serif", "font-size": 30, fill: "#0d2f66" }, o || {}), p); e.textContent = s; return e; }
  function nahoda(s) { return function () { return (s = (s * 16807) % 2147483647) / 2147483647; }; }
  /* poznámka o prvním vysílání, ať divák pozná opakování; dnes = RRRR-MM-DD v Praze */
  function eter(premiera, udaje, dnes) {
    if (!premiera) return udaje ? "Údaje k " + udaje : "";
    var p = premiera.split("-"), den = +p[2] + ". " + +p[1] + ". " + p[0];
    var s = dnes === premiera ? "PREMIÉRA " + den : dnes < premiera ? "PŘEDPREMIÉRA · premiéra " + den : "ARCHIV · poprvé vysíláno " + den;
    return s + (udaje ? " · údaje k " + udaje : "");
  }
  w.NTV_OKNO_ETER = eter;
  w.NTV_OKNO = function (svg, klip) {
    var id = "okno" + Math.random().toString(36).slice(2, 8), g = el("g", {}, svg), d = el("defs", {}, g), r = nahoda(1977);
    var grad = function (n, a, b) { var l = el("linearGradient", { id: id + n, x1: 0, y1: 0, x2: 0, y2: 1 }, d); el("stop", { offset: 0, "stop-color": a }, l); el("stop", { offset: 1, "stop-color": b }, l); return "url(#" + id + n + ")"; };
    el("rect", { width: 1600, height: 900, fill: grad("stena", "#eef5ff", "#cfe0f7") }, g);
    el("rect", { x: 250, y: 90, width: 1100, height: 560, fill: grad("nebe", "#8fbdf2", "#e8f3ff") }, g);
    var clip = el("clipPath", { id: id + "c" }, d); el("rect", { x: 250, y: 90, width: 1100, height: 560 }, clip);
    var mesto = el("g", { "clip-path": "url(#" + id + "c)" }, g);
    [["#a9c8ee", 260, 130, 46], ["#7fa6db", 190, 220, 60], ["#5a84c0", 100, 210, 80]].forEach(function (v, k) {
      for (var x = 240; x < 1370; ) { var s = v[3] + r() * v[3] * 0.8, h = v[1] + r() * v[2], y = 650 - h;
        el("rect", { x: x, y: y, width: s - 6, height: h, fill: v[0] }, mesto);
        if (r() < 0.3) el("path", { d: "M" + (x + s * 0.2) + " " + y + "h" + s * 0.5 + "l" + -s * 0.2 + " -34v-46h-6v46z", fill: v[0] }, mesto);
        if (k) for (var oy = y + 14; oy < 630; oy += 26) for (var ox = x + 10; ox < x + s - 22; ox += 20) if (r() < 0.45) el("rect", { x: ox, y: oy, width: 8, height: 12, fill: "#eaf4ff", opacity: 0.8 }, mesto);
        x += s; } });
    var mraky = el("g", { "clip-path": "url(#" + id + "c)" }, g), mr = el("g", { fill: "#fff", opacity: 0.75 }, mraky);
    [[420, 180], [900, 140], [1220, 230]].forEach(function (p) { el("ellipse", { cx: p[0], cy: p[1], rx: 90, ry: 22 }, mr); el("ellipse", { cx: p[0] + 40, cy: p[1] - 14, rx: 50, ry: 22 }, mr); });
    el("path", { d: "M250 90H1350V650H250z M616 90V650 M983 90V650 M250 250H1350", fill: "none", stroke: "#fff", "stroke-width": 16 }, g);
    el("rect", { x: 230, y: 650, width: 1140, height: 24, fill: "#fff" }, g);
    el("rect", { y: 790, width: 1600, height: 110, fill: "#b9cfee" }, g);
    /* postava nakreslená čelem doprava; hosta zrcadlíme */
    function postava(x, z, o) {
      var p = el("g", { transform: "translate(" + x + " 0) scale(" + z + " 1)" }, g);
      el("path", { d: "M-150 420q-30 0-30 40v290h50V560h150v-40h-130v-70q0-30-40-30z", fill: "#3f6fb5" }, p); /* křeslo */
      el("path", { d: "M-60 660H140q34 4 34 40v110h50v22h-96V716H-60z", fill: o.nohy }, p);
      var trup = el("g", {}, p);
      el("path", { d: "M-108 680q-16-190 40-232 40-24 88-4 52 30 46 110l-6 126z", fill: o.sako }, trup);
      var ruka = el("g", {}, trup);
      el("path", { d: "M-40 488q-22 90 14 120l110 6 4-34-84-12-2-80z", fill: o.rukav }, ruka);
      el("ellipse", { cx: 102, cy: 598, rx: 24, ry: 15, fill: o.plet }, ruka);
      var hlava = el("g", {}, trup);
      el("path", { d: "M-22 412h34v44h-34z", fill: o.plet }, hlava);
      if (o.z) el("path", { d: "M-70 300q10-70 80-66 46 6 52 50l-40 6q-6 62-20 100 6 40-40 74-46-6-34-164z", fill: o.vlasy }, hlava);
      el("path", { d: "M-52 330q0-72 60-74 52 0 52 56l18 36-18 8v20q0 14-10 18 4 30-28 34-70 6-74-98z", fill: o.plet }, hlava);
      el("path", { d: o.z ? "M-56 322q4-76 68-74 36 4 40 34-30-8-44 6-8 42-42 48-4 46-24 62-12-30 2-76z" : "M-56 340q-12-96 62-96 46 0 50 40-24-4-40 4l-22 46q-18-2-16-22-18-6-34 28z", fill: o.vlasy }, hlava);
      el("ellipse", { cx: -18, cy: 346, rx: 9, ry: 14, fill: o.plet, stroke: "#c4866a", "stroke-width": 2 }, hlava);
      var oko = el("ellipse", { cx: 27, cy: 326, rx: 4.5, ry: 6, fill: "#1d2b47" }, hlava);
      el("path", { d: "M14 310q14-8 28-2", fill: "none", stroke: o.vlasy, "stroke-width": 5 }, hlava);
      var usta = el("ellipse", { cx: 36, cy: 381, rx: 10, ry: 2, fill: "#9c3f4d" }, hlava);
      return { trup: trup, hlava: hlava, ruka: ruka, oko: oko, usta: usta };
    }
    var kino = klip.okno.serie === "kino";
    var P = [
      postava(470, 1, { z: true, plet: "#f0c3a4", vlasy: kino ? "#c08a45" : "#6b3f26", sako: kino ? "#4a86d8" : "#1f4fbf", rukav: kino ? "#5a95e4" : "#2a5fd0", nohy: "#24406e" }),
      postava(1130, -1, { plet: "#e9b896", vlasy: kino ? "#3a2a22" : "#8b8f99", sako: kino ? "#24508f" : "#5b7fb8", rukav: kino ? "#2e5fa6" : "#6a8fc8", nohy: "#31476b" }),
    ];
    el("path", { d: "M720 640h160v16H720z M792 656h16v150h-16z M750 806h100v14H750z", fill: "#3f6fb5" }, g);
    [752, 826].forEach(function (x) { el("path", { d: "M" + x + " 608h28v32h-28z M" + (x + 28) + " 614q16 2 0 18", fill: "#fff", stroke: "#3f6fb5", "stroke-width": 3 }, g); });
    var jm = klip.okno.jmena || [], role = klip.okno.role || [];
    [[270, 0], [1010, 1]].forEach(function (v) { el("rect", { x: v[0], y: 176, width: 320, height: 66, rx: 6, fill: "#fff", opacity: 0.92 }, g); text(g, v[0] + 16, 204, jm[v[1]] || "", { "font-weight": 700, "font-size": 26 }); text(g, v[0] + 16, 230, role[v[1]] || "", { "font-size": 19 }); });
    var dnes = new Intl.DateTimeFormat("sv-SE", { timeZone: "Europe/Prague" }).format(new Date()), pozn = eter(klip.okno.premiera, klip.okno.udaje, dnes);
    if (pozn) {
      var cast = pozn.split(" · údaje ");
      el("rect", { x: 594, y: 176, width: 412, height: 62, rx: 8, fill: "#0d2f66" }, g);
      text(g, 800, cast[1] ? 201 : 215, cast[0], { fill: "#fff", "font-size": 21, "font-weight": 700, "text-anchor": "middle" });
      if (cast[1]) text(g, 800, 228, "údaje " + cast[1], { fill: "#fff", "font-size": 19, "text-anchor": "middle" });
    }
    var karta = el("g", {}, g), tit = el("g", {}, g);
    var posledni = -1, kartaJe = null;
    function radky(s, n) { var o = [""]; String(s).split(/\s+/).forEach(function (v) { if ((o[o.length - 1] + " " + v).trim().length > n) o.push(v); else o[o.length - 1] = (o[o.length - 1] + " " + v).trim(); }); return o; }
    return {
      update: function () {},
      rec: function (cas, kdo, usta, seg) {
        mr.setAttribute("transform", "translate(" + ((cas * 3) % 260 - 130) + " 0)");
        P.forEach(function (p, i) {
          var mluvi = i === kdo, o = mluvi ? +usta : 0;
          p.usta.setAttribute("ry", (2 + o * 1.1).toFixed(1));
          p.oko.setAttribute("ry", (cas + i * 1.7) % 4.3 < 0.14 ? 0.6 : 6);
          p.trup.setAttribute("transform", "translate(0 " + (Math.sin(cas * 1.3 + i * 2) * 2).toFixed(1) + ")");
          p.hlava.setAttribute("transform", "rotate(" + (mluvi ? Math.sin(cas * 1.9) * 2.5 : Math.max(0, Math.sin(cas * 0.7 + i)) * 2).toFixed(2) + " -5 420)");
          p.ruka.setAttribute("transform", "rotate(" + (mluvi ? -Math.max(0, Math.sin(cas * 0.9)) * 12 : 0).toFixed(1) + " -40 490)");
        });
        if (seg === posledni) return;
        posledni = seg;
        var s = klip.segments[seg];
        while (tit.firstChild) tit.removeChild(tit.firstChild);
        /* titulek po dvou řádcích */
        var L = radky(s.text, 74).slice(0, 4), y = 770 - L.length * 36;
        el("rect", { x: 200, y: y - 38, width: 1200, height: L.length * 36 + 22, rx: 8, fill: "#0d2f66", opacity: 0.88 }, tit);
        L.forEach(function (t, i) { text(tit, 800, y + i * 36 - 6, t, { fill: "#fff", "text-anchor": "middle" }); });
        if (s.karta) kartaJe = seg;
        if (s.karta || (kartaJe !== null && seg - kartaJe > 2)) {
          while (karta.firstChild) karta.removeChild(karta.firstChild);
          if (!s.karta) { kartaJe = null; return; }
          var R = s.karta.r, h = 62 + R.length * 40;
          el("rect", { x: 570, y: 244, width: 460, height: h, rx: 10, fill: "#fff", stroke: "#1f4fbf", "stroke-width": 3 }, karta);
          text(karta, 800, 282, s.karta.n, { "text-anchor": "middle", "font-weight": 700, "font-size": 24 });
          R.forEach(function (v, i) { text(karta, 588, 326 + i * 40, v[0], { "font-size": 19 }); text(karta, 1012, 326 + i * 40, v[1], { "font-size": 19, "text-anchor": "end", "font-weight": 700 }); });
        }
      },
    };
  };
})(window);

/* Zkouška úst podle hlásek (NTV_USTA v src/assets/svgplayer.js): node tools/test_usta.js */
"use strict";
const fs = require("fs"), path = require("path"), assert = require("assert");
const zdroj = fs.readFileSync(path.join(__dirname, "../src/assets/svgplayer.js"), "utf8");
const okno = {};
new Function("window", zdroj.slice(0, zdroj.indexOf("t.NTV_USTA = {")) + zdroj.slice(zdroj.indexOf("t.NTV_USTA = {")).split("})(window);")[0] + "})(window);")(okno);
const U = okno.NTV_USTA, znaky = (s) => U.hlasky(s).map((h) => h[0]).join("");
assert.strictEqual(znaky("máma"), "MAMA");
assert.strictEqual(znaky("chléb"), "KLEM");
assert.strictEqual(znaky("houba"), "KOUMA");
assert.strictEqual(znaky("věž"), "FJEZ");
assert.strictEqual(U.vyslov("2026"), "dva tisíce dvacet šest");
assert.strictEqual(U.vyslov("3,5"), "tři celá pět");
assert.strictEqual(U.vyslov("ČR"), "čé er");
assert.strictEqual(U.vyslov("NATO"), "nato");
const klip = { duration: 6, segments: [{ start: 0, end: 5.6, speak: "Titulek zprávy", text: "", words: [["Baví", 1.6], ["mě", 2.1], ["fotbal", 2.4], ["dnes.", 3.0], ["Ano", 4.2]] }] };
const P = U.planuj(klip);
/* při každé retnici se rty v jejím čase opravdu zavřou, u otevřených samohlásek otevřou */
function nej(k, od, do_) { let m = 0; for (let e = od; e < do_; e += 0.004) m = Math.max(m, U.tvar(P, e)[k]); return m; }
assert(nej("p", 1.5, 1.75) > 0.95, "B v Baví zavře rty");
assert(nej("f", 1.7, 2.1) > 0.95, "V v Baví opře ret o zuby");
assert(nej("p", 2.05, 2.25) > 0.95, "M v mě");
assert(nej("p", 2.5, 2.9) > 0.95, "B ve fotbal");
assert(nej("o", 1.6, 1.9) > 0.8, "A v Baví otevře ústa");
assert(nej("o", 3.75, 4.0) < 0.05, "v pauze mezi větami jsou ústa zavřená");
assert(nej("o", 0.1, 1.5) > 0.4, "čtený titulek hýbe ústy");
for (let i = 1; i < P.t.length; i++) assert(P.t[i] > P.t[i - 1], "časy klíčů rostou");
/* mrkání: 10 minut řeči */
const m = U.mrkani(); let zav = 0, posl = 0, casy = [], hodn = [];
for (let e = 0; e < 600; e += 1 / 60) { const b = m(e, null); assert(b >= 0 && b <= 1); hodn.push(b); if (b > 0.5 && posl <= 0.5) casy.push(e); posl = b; }
const mez = casy.slice(1).map((c, i) => c - casy[i]);
assert(casy.length > 110 && casy.length < 260, "počet mrknutí za 10 min: " + casy.length);
assert(Math.max(...mez) < 7 && mez.some((x) => x < 0.6), "mezery " + Math.max(...mez));
console.log("NTV_USTA v pořádku · mrknutí/min:", (casy.length / 10).toFixed(1), "· mezery", Math.min(...mez).toFixed(2), "–", Math.max(...mez).toFixed(2), "s");

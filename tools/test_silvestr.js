/* Silvestrovský modul: kdy platí, pásma, texty, zpestření kola, program. Použití: node tools/test_silvestr.js */
"use strict";
const fs = require("fs"), path = require("path"), vm = require("vm"), A = require("assert"), KOD = fs.readFileSync(path.join(__dirname, "../assets/silvestr.js"), "utf8");
function v(cas) { const w = { location: { search: "?silvestr=" + cas } }, c = { window: w, location: w.location, Date, SvgClip: { persona: (id) => ({ id, name: id }) } }; vm.runInNewContext(KOD, c); return w.NTV_SILV; }
const tt = (x) => x, f = (c) => v(c).faze();
A.deepEqual(["2026-12-30T23:59", "2026-12-31T05:58", "2026-12-31T06:01", "2026-12-31T23:58", "2027-01-01T00:01", "2027-01-01T23:58", "2027-01-02T00:01", "2027-07-01T12:00"].map(f), ["", "", "silvestr", "silvestr", "novyrok", "novyrok", "", ""]);
A.equal(v("2026-12-31T12:00").rok(), 2027); A.equal(v("2027-01-01T12:00").rok(), 2027); A.equal(v("2027-12-31T12:00").rok(), 2028);
/* posuny míst podle databáze časových pásem */
for (const [p, , z] of v("2026-12-31T12:00").MISTA) { const t = Date.UTC(2027, 0, 1) - p * 36e5, s = new Intl.DateTimeFormat("en-GB", { timeZone: z, dateStyle: "short", timeStyle: "short" }).format(t); A.equal(s, "01/01/2027, 00:00", z); }
let texty = 0;
for (const c of ["2026-12-31T08:00", "2026-12-31T11:30", "2026-12-31T12:30", "2026-12-31T18:20", "2026-12-31T23:30", "2027-01-01T00:20", "2027-01-01T11:30", "2027-01-01T13:00", "2027-12-31T20:00"]) {
  const N = v(c), L = N.seznam(); A(L.length >= 5, c);
  for (const p of L) { const P = N.porad(p.k, tt); A(P.items.length >= 5, p.k); for (const i of P.items.slice(1)) { const m = i.m(); texty++; A(!/[{}]|undefined|NaN/.test(m.text + m.title), m.text); A(m.text.length > 110 && m.text.length <= 460, m.text.length + " " + m.text); A(/AI/.test(m.src)); } }
  A.equal(L.some((p) => p.k === "rok"), !c.startsWith("2027-12"), c);
  if (N.seznam().some((p) => p.k === "svet")) console.log(c.slice(5), "|", N.svet().slice(1).map((x) => x[2]).join("\n              "));
}
A.equal(v("2027-01-01T13:00").seznam().some((p) => p.k === "svet"), false);
/* kolo: mimo svátek beze změny, závěr zůstane poslední, žádná zpráva se ve dne neztratí */
const Z = [{ kind: "bumper" }, { kind: "news", title: "Úvod" }]; for (let i = 0; i < 8; i++) Z.push({ kind: "bumper" }, ...[1, 2, 3].map((n) => ({ kind: "news", title: "z" + i + n }))); Z.push({ kind: "news", title: "Závěr" }, { kind: "bumper", type: "timer" });
A.equal(v("2026-12-20T12:00").zpestri(Z, tt), Z);
for (const [c, min, max] of [["2026-12-31T10:00", 24, 24], ["2026-12-31T21:00", 16, 16]]) { const o = v(c).zpestri(Z, tt), n = o.filter((x) => /^z/.test(x.title || "")).length; A(n >= min && n <= max, c + " " + n); A(o.some((x) => x.kind === "silv") && o.some((x) => x.silv)); A.equal(o.at(-1).type, "timer"); A.equal(o.filter((x) => x.title === "Závěr").length, 1); }
/* večer od osmi bez smutných zpráv, varování zůstane; prázdná rubrika nemá znělku */
{ const K = [{ kind: "bumper" }, { kind: "news", title: "Úvod" }, { kind: "bumper", type: "domaci" }, { kind: "news", title: "smutna", nalada: "sad" }, { kind: "bumper", type: "region" }, { kind: "news", title: "varovani", nalada: "sad", dulezite: true }, { kind: "news", title: "Závěr" }, { kind: "bumper", type: "timer" }], J = (c) => v(c).zpestri(K, tt).map((x) => x.title + "/" + x.type);
  A(!J("2026-12-31T21:00").some((x) => /smutna|domaci/.test(x)) && J("2026-12-31T21:00").some((x) => /varovani/.test(x))); A(J("2026-12-31T19:00").some((x) => /smutna/.test(x))); }
/* pozdravy se mezi rubrikami neopakují dřív než po dvaceti (Silvestr) a deseti (Nový rok), sousední čte vždy někdo jiný; vzkazy nejsou v nabídce */
for (const [c, kolik] of [["2026-12-31T21:00", 20], ["2027-01-01T10:00", 10]]) { const N = v(c), T = []; while (T.length < 2 * kolik) N.zpestri(Z, tt).forEach((x) => x.silv && !N.seznam().some((p) => !/^(pozdravy|novorok)$/.test(p.k) && N.obsah(p.k, x.title)) && T.push(x)); A.equal(new Set(T.slice(0, kolik).map((x) => x.title)).size, kolik, c); T.slice(1, kolik).forEach((x, i) => A(x.host.id !== T[i].host.id, x.title)); A(!N.seznam().some((p) => p.k[0] === "_")); }
/* pořad, který divák právě viděl podle programu, se v kole hned neopakuje */
{ const N = v("2026-12-31T23:21"); N.porad("rok", tt); A(!N.zpestri(Z, tt).some((x) => x.title === "Začíná v pátek")); }
/* chudé noční kolo doplní pořad před závěrem; opakovaně, i když všechny pořady nedávno běžely */
{ const N = v("2027-01-01T01:30"), M = [{ kind: "bumper" }, { kind: "news", title: "Úvod" }, { kind: "news", title: "Závěr" }, { kind: "bumper", type: "timer" }]; for (let i = 0; i < 12; i++) { const o = N.zpestri(M, tt).map((x) => x.title); A(o.length >= 9 && o.indexOf("Závěr") === o.length - 2 && o[1] === "Úvod", o.join()); } }
/* obloha je spočítaná jen pro Silvestr 2026; po půlnoci „novoroční“ názvy; pozdrav podle hodiny */
A(v("2026-12-31T17:00").je("obloha") && !v("2027-01-01T10:00").je("obloha") && !v("2027-12-31T17:00").je("obloha") && v("2027-12-31T17:00").je("kuchyne"));
A.equal(v("2027-01-01T10:00").porad("kviz", tt).name, "Novoroční kvíz"); A.equal(v("2026-12-31T10:00").porad("kviz", tt).name, "Silvestrovský kvíz");
for (const [c, z] of [["2026-12-31T08:00", "Dobré ráno"], ["2026-12-31T14:00", "Dobrý den"], ["2026-12-31T21:00", "Dobrý večer"], ["2027-01-01T01:00", "Dobrý večer"]]) for (const k of ["kviz", "svet", "zvyky"]) { const t = v(c).porad(k, tt).items[1].m().text; A(t.startsWith(z), c + " " + t.slice(0, 40)); A(c[3] !== "7" || !/ilvestrovsk/.test(t), t); }
/* každý pořad z programu obou dnů opravdu existuje */
{ const [d1, d2] = v("2026-12-31T10:00").program(), N1 = v("2026-12-31T10:00"), N2 = v("2027-01-01T01:00"); for (const [d, N] of [[d1, N1], [d2, N2]]) for (const x of d.sloty) if (/^s-(?!pulnoc)/.test(x[1])) A(N.je(x[1].slice(2)), x[1]); A(d1.sloty.some((x) => x[1] === "s-obloha")); }
/* program: seřazený, bez dvou pořadů ve stejný čas, pořady existují; na Silvestra je vidět i zítřek */
const DEN = ["00:00", "00:30", "01:30", "02:00", "06:00", "07:30", "10:00", "12:00", "14:00", "17:30", "19:00", "21:00", "23:30"].map((t) => ({ t }));
for (const [c, dny] of [["2026-12-31T10:00", [3, 4]], ["2027-01-01T10:00", [4]], ["2027-12-31T10:00", [4, 5]], ["2026-12-20T10:00", []]]) { const R = v(c).program(); A.equal(JSON.stringify(R.map((x) => x.den)), JSON.stringify(dny), c); for (const p of R) { const T = v(c).slouci(DEN, p).map((x) => x.t); A.equal(new Set(T).size, T.length, c + " " + T.sort()); } }
for (const [c, i] of [["2026-12-31T10:00", 0], ["2027-01-01T10:00", 0], ["2027-12-31T10:00", 0]]) for (const x of v(c).program()[i].sloty) if (/^s-(?!pulnoc)/.test(x[1])) A(v(c).je(x[1].slice(2)), c + " " + x[1]);
/* kvíz: každá otázka má aspoň 8 vteřin na rozmyšlenou a hned po ní odpověď */
{ const I = v("2026-12-31T10:00").porad("kviz", tt).items; let n = 0; I.forEach((x, i) => { if (/^Otázka/.test(x.title)) { n++; A(x.cekat >= 8, x.title); A(/^Odpověď/.test(I[i + 1].title)); } }); A.equal(n, 5); }
A.equal(v("2026-12-20T12:00").vitani() + v("2026-12-20T12:00").lista().length, "0");
A(v("2026-12-31T23:59").pulnoc() && !v("2026-12-31T23:50").pulnoc() && !v("2027-01-01T00:05").pulnoc());
console.log("Silvestr v pořádku,", texty, "textů");

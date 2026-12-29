/* Délka a téma zpráv. Spuštění: node tools/test_souvislosti.js [soubor se seznamem zpráv]  (po tools/sestav.py) */
const fs = require('fs'), path = require('path'); global.window = {}; require(path.resolve(__dirname, '../assets/souvislosti.js')); const S = window.NTV_SOUV; let n = 0;
const ok = (p, co) => { n++; if (!p) { console.error('✗', co); process.exit(1); } };
const t = (title, k, reg) => { const m = S.temata({ title, reg })[0]; ok(m === k, title + ' → ' + m + ', má být ' + k); };
t('Kuba po úderech přerušuje vztahy s USA', 'kuba'); t('Tomajka potěšila reakce týmu na kritiku defenzivy', 'obecne'); t('Jakub vyhrál', 'obecne');
t('Čeští hokejisté porazili na MS juniorů Lotyšsko 4:1', 'hokejmsj'); t('Chtěla pomoct sestře. AI projekt jí otevřel dveře', 'ai'); t('Vítr na Sněžce měl sílu orkánu, lanovka stojí', 'orkan');
t('Konec Bruselu, jak ho známe? Volební rok 2027 může otřást EU, rozbuškou je Francie', 'eu'); t('Na muže na Slovensku zaútočila medvědice', 'medved'); t('Věřil výrobcům kojeneckého mléka, říká vědec', 'veda'); t('Žádný návrat nás nečeká, říká historik', 'obecne'); t('Muž chtěl uhasit požár ve sklepě, nadýchal se zplodin', 'pozar'); t('Najdete Kima? Vůdce KLDR se objevil na fotografii', 'cina');
t('Přehled uzavřených veřejnoprávních smluv', 'smlouvy', 'OLK'); t('Oznámení', 'kraj:OLK', 'OLK'); t('Nový Harry Potter je výpravný a akční. Kouzlo filmu mu ale chybí', 'film'); t('Vláda schválila návrh', 'vlada'); t('Film měl premiéru v kině', 'film');
const Z = process.argv[2] ? JSON.parse(fs.readFileSync(process.argv[2])).items : [{ title: 'Krátký titulek', text: '' }, { title: 'Kuba', text: 'Text.' }, { title: 'Film v kině', text: '' }]; let min = 1e9, ob = [];
for (let kolo = 0; kolo < 2; kolo++) for (const z of Z) for (const tempo of [1, 1.12]) {
  const o = S.dopln(z, tempo), s = (z.title.length + o.text.length) / (15.5 * tempo); min = Math.min(min, s); ok(s >= 21, `${z.title}: ${s.toFixed(1)} s`); ok(!o.doplneno || s < 48, `${z.title}: moc dlouhé ${s.toFixed(1)} s`); ok(!z.text || o.text.startsWith(z.text.trim()), 'text zprávy musí být první');
  if (process.argv[2] && !kolo && tempo === 1) { const k = S.temata(z); if (k[0] === 'obecne') ob.push(z.title); if (process.argv[3]) console.log(k.slice(0, 3).join(',').padEnd(30), z.title.slice(0, 110)); } }
console.log(`Souvislosti v pořádku (${n} kontrol), nejkratší zpráva ${min.toFixed(1)} s` + (ob.length ? `, bez tématu ${ob.length}/${Z.length}:\n  ` + ob.join('\n  ') : ''));

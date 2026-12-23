/* Co nesmí zaznít v živém vysílání: odkud zpráva je. Spuštění: node tools/test_rec.js */
const fs = require('fs'), s = fs.readFileSync(__dirname + '/../src/index.html', 'utf8');
const m = s.match(/  function ntvBezWebu\(t\) \{[\s\S]*?\n  \}/); if (!m) throw Error('chybí ntvBezWebu');
const f = new Function(m[0] + ';return ntvBezWebu')(); let n = 0;
const je = (a, b) => { n++; if (f(a) !== b) { console.error('✗', a, '→', f(a)); process.exit(1); } };
je('„Člověk přitahuje témata,“ říká v rozhovoru pro Aktuálně.cz herec Petr Uhlík', '„Člověk přitahuje témata,“ říká v rozhovoru herec Petr Uhlík');
je('Most se otevře v pondělí, informoval server Novinky.cz.', 'Most se otevře v pondělí.');
je('Podle nových dat roste zájem, píše Web.cz.', 'Podle nových dat roste zájem.');
je('Silnice je podle serveru iDNES.cz uzavřená.', 'Silnice je podle serveru iDNES.cz uzavřená.'.replace(' podle serveru iDNES.cz', ''));
je('Nehodu potvrdila ČTK mluvčí policie.', 'Nehodu potvrdila mluvčí policie.');
je('Vlak nejede, informovala agentura ČTK.', 'Vlak nejede.');
je('Seznam.cz koupil novou budovu.', 'Seznam.cz koupil novou budovu.');
je('Práce pro Liberec pokračují podle plánu.', 'Práce pro Liberec pokračují podle plánu.');
je('ČTK slaví výročí.', 'ČTK slaví výročí.');
je('', '');
for (const [soubor, co] of [['src/index.html', /" Zdroj: "|\. Zdroj: "|odkazy na originály/], ['lib/prepis.php', /Informuje o tom|najdete přímo u zdroje/]]) { n++; if (co.test(fs.readFileSync(__dirname + '/../' + soubor, 'utf8'))) { console.error('✗ zdroj se vrátil do řeči:', soubor); process.exit(1); } }
console.log('V řeči nezní zdroje (' + n + ' kontrol)');

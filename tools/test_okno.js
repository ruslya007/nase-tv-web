/* node tools/test_okno.js – poznámka o prvním vysílání magazínu */
const assert = require('assert'), fs = require('fs'), path = require('path');
const window = {}; new Function('window', fs.readFileSync(path.join(__dirname, '../src/assets/okno.js'), 'utf8'))(window);
const e = window.NTV_OKNO_ETER;
assert.strictEqual(e('2027-01-03', '29. 12. 2026', '2026-12-31'), 'PŘEDPREMIÉRA · premiéra 3. 1. 2027 · údaje k 29. 12. 2026');
assert.strictEqual(e('2027-01-03', '29. 12. 2026', '2027-01-03'), 'PREMIÉRA 3. 1. 2027 · údaje k 29. 12. 2026');
assert.strictEqual(e('2027-01-03', '29. 12. 2026', '2027-02-10'), 'ARCHIV · poprvé vysíláno 3. 1. 2027 · údaje k 29. 12. 2026');
assert.strictEqual(e(undefined, undefined, '2027-02-10'), '');
console.log('Poznámka o vysílání v pořádku (4 kontroly)');

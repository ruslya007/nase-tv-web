# Žlutá lišta (2.91)

Samostatný prvek `assets/pas.js` nad přehrávačem. Pořady ani přechody mezi zprávami ji nerestartují; bloky na sebe navazují a nová data se projeví až v dalším bloku.

Pořadí: hlavní zprávy (nejvýš 5 celých vět) → suroviny a paliva → euro a dolar → jedna zpráva z technologií. Prázdný blok se vynechá.

- **Zprávy:** jen zpravodajská média a redakce, dnes nebo včera. Přednost mají zprávy s více zdroji. Když je text přepsaný výrobnou, jde na lištu jeho první věta, jinak titulek zdroje, který je celou větou. Kvízy, otázky, výroky, návnady, sport a kultura se nepoužijí.
- **Ceny** (`api/trhy.php`, `lib/trhy.php`): ropa Brent a zemní plyn Henry Hub – U.S. EIA; euro/dolar – ECB; benzin a nafta – ČSÚ, sada CENPHMT (CC BY 4.0). Trend je proti hodnotě nejméně o týden starší. U ceny je vždy datum, příliš stará se neukáže.
- **Akcie:** nejsou zapojené. Bezplatné služby veřejné zobrazení kurzů zakazují, je potřeba placená licence (external display).
- Hokejový přenos má vlastní grafiku, tam se lišta skryje.

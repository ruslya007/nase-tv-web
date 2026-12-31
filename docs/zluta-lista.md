# Žlutá lišta a řízení vysílání (2.92)

Samostatný prvek `assets/pas.js` nad přehrávačem. Pořady ani přechody mezi zprávami ji nerestartují; bloky na sebe navazují a nová data se projeví až v dalším bloku.

Pořadí: hlavní zprávy (nejvýš 5 celých vět) → vlastní věta redakce → suroviny a paliva → měny → Česko v číslech → jedna zpráva z technologií. Prázdný blok se vynechá.

**Studio → Řízení vysílání** (`api/rizeni.php`, `lib/rizeni.php`, data v `data/rizeni/`): mimořádné hlášení s dobou platnosti, zapnutí lišty, vlastní věta, stažení zprávy z lišty a tabulka ukazatelů (zapnout, pořadí, ruční hodnota). Funguje bez domácího počítače. Diváci změnu dostanou do dvou minut, ceny do deseti.

- **Zprávy:** jen zpravodajská média a redakce, dnes nebo včera. Přednost mají zprávy s více zdroji. Když je text přepsaný výrobnou, jde na lištu jeho první věta, jinak titulek zdroje, který je celou větou. Kvízy, otázky, výroky, návnady, sport a kultura se nepoužijí.
- **Ceny** (`api/trhy.php`, `lib/trhy.php`): ropa Brent a zemní plyn Henry Hub – U.S. EIA; euro/dolar – ECB; benzin a nafta – ČSÚ, sada CENPHMT (CC BY 4.0). Trend je proti hodnotě nejméně o týden starší. U ceny je vždy datum, příliš stará se neukáže.
- **Koruna:** ECB. **Inflace:** ČSÚ, sada CEN0101H, meziročně. **HDP a veřejný dluh:** Eurostat; dluh je konsolidovaný dluh vládních institucí dělený počtem obyvatel ve stejném čtvrtletí (ministerstvo financí uvádí jen státní dluh, číslo se proto liší).
- **Bitcoin:** jen ruční hodnota, platí 1 den. Bezplatné služby nedovolují automatické zobrazení na webu s reklamou.
- Jen bezplatné zdroje.
- **Akcie:** nejsou zapojené. Bezplatné služby veřejné zobrazení kurzů zakazují.
- Hokejový přenos má vlastní grafiku, tam se lišta skryje.

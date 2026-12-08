# Technická pravidla vysílání – Hokejová liga (kanál Naší TV)

*Tento dokument se generuje přímo ze zdrojového kódu (`viewer/gen_docs.js`), takže odpovídá skutečné funkci. Verze ze dne 2026-12-08.*

## 1. Základní zásady (neměnné)

1. **Bez AI za běhu.** Celé vysílání ligy počítá obyčejný deterministický program v prohlížeči diváka. Nevolá žádnou umělou inteligenci, žádnou externí službu ani databázi. Fungovalo by stejně bez internetu, jakmile je stránka načtena. Hlas čte nastavený hlas prohlížeče, případně domácí výrobna hlasu (Piper); i ta je jen předem připravený program, ne generativní AI za běhu.
2. **Čas je jediný zdroj pravdy.** Všechny výsledky, hráči i události jsou pevná funkce času (semínko generátoru je odvozeno z číslování sezóny, kola a zápasu). Všichni diváci vidí ve stejný okamžik stejný zápas, nic se neukládá.
3. **Vymyšlená liga.** Kluby, hráči, trenéři, sponzory a výsledky jsou smyšlené. Skutečné jsou jen názvy obcí. Postavy a fotografie jsou vytvořené počítačem a vždy označené (AI / generováno počítačem). Nikdy se nepředstírá skutečná osoba.
4. **Označení.** Každý záběr nese štítky „HOKEJOVÁ LIGA“, „VYMYŠLENÁ LIGA · GENEROVÁNO POČÍTAČEM“ a „AI“. Reklama je vždy označena popiskem „REKLAMA“.
5. **Žádné logy, žádné sledování.** Vysílání neukládá nic o divácích. Region a jazyk se pamatují jen po souhlasu.
6. **Změna kódu mění sezónu.** Protože výsledky jsou funkcí kódu, změna pravidel simulace přepíše i podobu dosud neodehraných zápasů. Při každé změně modelu je proto nutné zapsat změnu do tohoto dokumentu a nasadit ji se zálohou.

## 2. Časový rozvrh

- Zápas trvá v reálném čase **150 minut** (slot 9000 s): 8 min předzápasový blok, 3 × 36 min třetiny, 2 × 12 min přestávky, ~10 min závěr / prodloužení / nájezdy.
- Sezóna: **313 slotů**; základní část 44 kol × 6 zápasů (264 zápasů), play off čtvrtfinále a semifinále na tři výhry, finále na čtyři, poté pauza. Nasazení 1–8 podle tabulky.
- Začátek sezóny (slot 0): 8. 12. 2026 00:00 UTC.
- Rychlost hry: v třetině 1 herní sekunda = 1,8 reálné sekundy.

## 3. Model hráče

Každý hráč (20 v kádru: 2 brankáři, 6 obránců, 12 útočníků) má vlastní, jednotlivě generované vlastnosti (3–99 bodů):

| Vlastnost | Význam |
|---|---|
| síla | fyzická síla, hra do těla |
| zkušenost | roste s věkem |
| věk | 17–38 let |
| rychlost | bruslení, klesá se zvyšujícím se věkem |
| technika | zacházení s pukem, přihrávky, střelba |
| obrana | odvozeno ze síly, zkušenosti a techniky |
| povaha | jedna z deseti povah (kapitán, střelec, bojovník, talent, veterán, dříč, hvězda, ledový klid, žolík, stěna) |
| preference | útočník: dálková střela / hra před brankou / individuální hra / nahrávač; obránce: dálková střela / obranná hra / výstavba hry |

**Celkové hodnocení** je vážený součet: útočník 0,30 technika + 0,25 rychlost + 0,20 síla + 0,15 zkušenost + 0,10 obrana; obránce 0,30 obrana + 0,25 síla + 0,20 zkušenost + 0,15 technika + 0,10 rychlost; brankář 0,5 technika + 0,3 zkušenost + 0,2 síla. Z hodnocení a povahy vznikají koeficienty útoku, obrany a trestů, které používá simulace.

**Maskoti** – v každém týmu jsou dva začínající hráči (útočník a obránce, 17–19 let) s ochranou obličeje (klecí). Mají nižší zkušenost i hodnocení a hrají ve čtvrté lajně, resp. třetí obranné dvojici. Na obrazovce mají vykreslenou klec.

## 4. Trenéři a soustavy

Každý klub má trenéra s jedním ze šesti systémů. Systém určuje (a) jak trenér skládá lajny, (b) jak dlouho která lajna hraje, (c) které útočné vzorce tým volí, (d) tempo a trestnost.

| Systém | Popis | Řazení lajn podle | Tempo | Trestnost | Čas lajn 1–4 | Čas dvojic 1–3 |
|---|---|---|---|---|---|---|
| kanadský hokej | tvrdá hra do těla, nahazování a boj o puk v rozích, střely z dálky na clonu | sila | 1.03 | 1.25 | 0.36 / 0.3 / 0.22 / 0.12 | 0.4 / 0.34 / 0.26 |
| ruský hokej | držení puku, rychlé kombinace a přihrávky, technická hra | tech | 1 | 0.9 | 0.34 / 0.3 / 0.22 / 0.14 | 0.38 / 0.34 / 0.28 |
| finský hokej | disciplína, vyvážené lajny, pevná obrana a spolehlivý brankář | vyvážení (hadí rozdělení) | 0.96 | 0.65 | 0.3 / 0.28 / 0.24 / 0.18 | 0.35 / 0.34 / 0.31 |
| hra z protiútoků | stáhne se do obrany a jedním rychlým přechodem vyrazí na branku | rych | 0.98 | 0.9 | 0.35 / 0.3 / 0.22 / 0.13 | 0.4 / 0.34 / 0.26 |
| hluboká obrana | pasti u vlastní modré, málo střel, trpělivé čekání na chybu soupeře | obr | 0.88 | 0.8 | 0.32 / 0.28 / 0.22 / 0.18 | 0.36 / 0.34 / 0.3 |
| švédský hokej | cyklování v rozích, střela od modré a aktivní obránci | ov | 1 | 0.8 | 0.34 / 0.29 / 0.23 / 0.14 | 0.42 / 0.34 / 0.24 |

**Soustavy na ledě.** Útok: čtyři lajny po třech útočnících (střed, levé a pravé křídlo). Obrana: tři dvojice obránců. Střídání probíhá po zhruba 45 sekundách herního času, výběr lajny je vážený podle časového rozdělení systému. V přesilovce hrají hlavně první dvě lajny. Maskoti jsou vždy zařazeni do posledních lajn.

## 5. Simulace zápasu

Hra se vyhodnocuje po 10 herních sekundách. V každém kroku pro každý tým: síla útoku (aktuální lajna a dvojice) proti obraně soupeře, tempo a trenérský systém určují šanci na střelu; střelce vybírá vážený výběr podle útočných vlastností a preference; šance na gól závisí na střelci a brankáři. Dále se losují souboje a tresty (2 minuty, přesilovka). Remíza: prodloužení (první gól) a nájezdy. Výsledek je v průměru kolem 5,4 gólu na zápas.

## 6. Katalog 100 vizuálních epizod

Vizualizace skládá zápas z katalogu **20 útočných vzorců × 5 zakončení = 100 epizod**. Epizody se kombinují, mění se jen barvy dresů, čísla, maskoti a kontext (hráči, tým). Vzorec vybírá trenérský systém útočícího týmu a preference střelce; zakončení určuje simulace.

Zakončení: gól, zákrok brankáře, střela mimo, zblokováno, tyčka.

| # | Vzorec | Štítky |
|---|---|---|
| 1 | Samostatný průnik středního útočníka | rush, indiv |
| 2 | Přihrávka a zpětná přihrávka | pass |
| 3 | Držení puku v rohu (cyklus) | cycle |
| 4 | Střela od modré s clonou | shot, screen |
| 5 | Střela z mezikruží po přihrávce (one-timer) | shot, pass |
| 6 | Rychlý protiútok tři na dva | counter, rush |
| 7 | Nahození a bojový souboj o puk | dump |
| 8 | Obejití branky (wrap-around) | indiv, screen |
| 9 | Samostatný nájezd (breakaway) | rush, indiv |
| 10 | Dva na jednoho | counter, pass |
| 11 | Přihrávka za branku na volného hráče | pass, screen |
| 12 | Dálková střela od modré čáry | shot |
| 13 | Napadání a ztráta puku soupeřem | forecheck, dump |
| 14 | Přesilovka – deštník | pp, pass, shot |
| 15 | Přihrávka zpoza branky do slotu | pass, cycle |
| 16 | Vstup do pásma pustěnou přihrávkou | rush, pass |
| 17 | Přihrávka obránců a střela | shot, pass |
| 18 | Kličkování mezi dvěma obránci | indiv, rush |
| 19 | Dorážka po odraženém puku | screen, cycle |
| 20 | Akce po vhazování | pass, shot |

Všech 100 kombinací (číslo epizody = číslo vzorce × 5 + zakončení): 1. Samostatný průnik středního útočníka – gól; 2. Samostatný průnik středního útočníka – zákrok brankáře; 3. Samostatný průnik středního útočníka – střela mimo; 4. Samostatný průnik středního útočníka – zblokováno; 5. Samostatný průnik středního útočníka – tyčka; 6. Přihrávka a zpětná přihrávka – gól; 7. Přihrávka a zpětná přihrávka – zákrok brankáře; 8. Přihrávka a zpětná přihrávka – střela mimo; 9. Přihrávka a zpětná přihrávka – zblokováno; 10. Přihrávka a zpětná přihrávka – tyčka; 11. Držení puku v rohu (cyklus) – gól; 12. Držení puku v rohu (cyklus) – zákrok brankáře; 13. Držení puku v rohu (cyklus) – střela mimo; 14. Držení puku v rohu (cyklus) – zblokováno; 15. Držení puku v rohu (cyklus) – tyčka; 16. Střela od modré s clonou – gól; 17. Střela od modré s clonou – zákrok brankáře; 18. Střela od modré s clonou – střela mimo; 19. Střela od modré s clonou – zblokováno; 20. Střela od modré s clonou – tyčka; 21. Střela z mezikruží po přihrávce (one-timer) – gól; 22. Střela z mezikruží po přihrávce (one-timer) – zákrok brankáře; 23. Střela z mezikruží po přihrávce (one-timer) – střela mimo; 24. Střela z mezikruží po přihrávce (one-timer) – zblokováno; 25. Střela z mezikruží po přihrávce (one-timer) – tyčka; 26. Rychlý protiútok tři na dva – gól; 27. Rychlý protiútok tři na dva – zákrok brankáře; 28. Rychlý protiútok tři na dva – střela mimo; 29. Rychlý protiútok tři na dva – zblokováno; 30. Rychlý protiútok tři na dva – tyčka; 31. Nahození a bojový souboj o puk – gól; 32. Nahození a bojový souboj o puk – zákrok brankáře; 33. Nahození a bojový souboj o puk – střela mimo; 34. Nahození a bojový souboj o puk – zblokováno; 35. Nahození a bojový souboj o puk – tyčka; 36. Obejití branky (wrap-around) – gól; 37. Obejití branky (wrap-around) – zákrok brankáře; 38. Obejití branky (wrap-around) – střela mimo; 39. Obejití branky (wrap-around) – zblokováno; 40. Obejití branky (wrap-around) – tyčka; 41. Samostatný nájezd (breakaway) – gól; 42. Samostatný nájezd (breakaway) – zákrok brankáře; 43. Samostatný nájezd (breakaway) – střela mimo; 44. Samostatný nájezd (breakaway) – zblokováno; 45. Samostatný nájezd (breakaway) – tyčka; 46. Dva na jednoho – gól; 47. Dva na jednoho – zákrok brankáře; 48. Dva na jednoho – střela mimo; 49. Dva na jednoho – zblokováno; 50. Dva na jednoho – tyčka; 51. Přihrávka za branku na volného hráče – gól; 52. Přihrávka za branku na volného hráče – zákrok brankáře; 53. Přihrávka za branku na volného hráče – střela mimo; 54. Přihrávka za branku na volného hráče – zblokováno; 55. Přihrávka za branku na volného hráče – tyčka; 56. Dálková střela od modré čáry – gól; 57. Dálková střela od modré čáry – zákrok brankáře; 58. Dálková střela od modré čáry – střela mimo; 59. Dálková střela od modré čáry – zblokováno; 60. Dálková střela od modré čáry – tyčka; 61. Napadání a ztráta puku soupeřem – gól; 62. Napadání a ztráta puku soupeřem – zákrok brankáře; 63. Napadání a ztráta puku soupeřem – střela mimo; 64. Napadání a ztráta puku soupeřem – zblokováno; 65. Napadání a ztráta puku soupeřem – tyčka; 66. Přesilovka – deštník – gól; 67. Přesilovka – deštník – zákrok brankáře; 68. Přesilovka – deštník – střela mimo; 69. Přesilovka – deštník – zblokováno; 70. Přesilovka – deštník – tyčka; 71. Přihrávka zpoza branky do slotu – gól; 72. Přihrávka zpoza branky do slotu – zákrok brankáře; 73. Přihrávka zpoza branky do slotu – střela mimo; 74. Přihrávka zpoza branky do slotu – zblokováno; 75. Přihrávka zpoza branky do slotu – tyčka; 76. Vstup do pásma pustěnou přihrávkou – gól; 77. Vstup do pásma pustěnou přihrávkou – zákrok brankáře; 78. Vstup do pásma pustěnou přihrávkou – střela mimo; 79. Vstup do pásma pustěnou přihrávkou – zblokováno; 80. Vstup do pásma pustěnou přihrávkou – tyčka; 81. Přihrávka obránců a střela – gól; 82. Přihrávka obránců a střela – zákrok brankáře; 83. Přihrávka obránců a střela – střela mimo; 84. Přihrávka obránců a střela – zblokováno; 85. Přihrávka obránců a střela – tyčka; 86. Kličkování mezi dvěma obránci – gól; 87. Kličkování mezi dvěma obránci – zákrok brankáře; 88. Kličkování mezi dvěma obránci – střela mimo; 89. Kličkování mezi dvěma obránci – zblokováno; 90. Kličkování mezi dvěma obránci – tyčka; 91. Dorážka po odraženém puku – gól; 92. Dorážka po odraženém puku – zákrok brankáře; 93. Dorážka po odraženém puku – střela mimo; 94. Dorážka po odraženém puku – zblokováno; 95. Dorážka po odraženém puku – tyčka; 96. Akce po vhazování – gól; 97. Akce po vhazování – zákrok brankáře; 98. Akce po vhazování – střela mimo; 99. Akce po vhazování – zblokováno; 100. Akce po vhazování – tyčka.

## 7. Kamery a záběry

Hlavní záběr ze tří čtvrtí (hráči jsou vidět z boku a shora, lehká perspektiva), útočné pásmo (přiblížení), **brankářská kamera** (detail brány při střele), **kombinace** (sledování puku při přihrávkách), **faulová situace** (zblízka, pád hráče, rozhodčí zvedá ruku, hráč na trestnou lavici), **vhazování** (detail kruhu na začátku třetiny), oslava gólu (světlo za brankou, publikum poskakuje). Kamery se střídají podle času uvnitř epizody.

## 8. Aréna a pozadí

Plné hlediště, LED reklamní pás nahoře (vždy s popiskem REKLAMA; jsou-li ve vysílání schválené reklamy, čte je z nich, jinak ukazuje ukázkové texty), reklamní panely na mantinelech. V přestávkách a před zápasem jezdí **rolba**: jede vždy dopředu po pruzích podél hřiště a na koncích se otáčí v oblouku (neotáčí se na místě ani nejede pozpátku), čistý led je zvýrazněn. Obsluha v oranžových vestách opravuje branky.

## 9. Předzápasový blok a studio

Sekvence před zápasem (pevná, bez AI):
1. Pozdrav moderátora (studio nad arénou).
2. **Historická událost** v hokeji: nejbližší výročí z ověřeného seznamu (pokud nejde o dnešní den, uvede, za kolik dní nebo před kolika dny bylo).
3. **Kdo je domácí a kdo host** a **jejich místa v tabulce** s body a zápasy; zobrazí se tabulka s podsvícenými dnešními týmy.
4. **Sestava domácích a hostů**: karty hráčů první lajny a brankáře s generovanou „živou“ fotografií (mrká, kýve hlavou), číslem, rolí, hodnocením a věkem (maskot s ochranou obličeje je označen); moderátor shrne trenéra, systém a statistiky.
5. **Statistiky před zápasem**: nejlepší útočník, srovnání brankářů.
V přestávce se střídá rozhovor ve studiu s vymyšlenou bývalou hvězdou (vždy označená AI) a tabulka, portréty, trenér, klub, roztleskávačky, ukázkový fanshop.

## 10. Historická výročí (použitý seznam)

Datový seznam je v souboru `viewer/hokej.js` (`HIST`). Každá položka nese datum a zdroj, ověřený v prosinci 2026 (finále MS 2001, 2005 a 2010, první halový zápas 1875, oznámení Stanley Cupu 1892); neověřené položky byly odstraněny. Vysílání čte datum i zdroj z téhož seznamu. Nové položky smí přibýt jen po ověření ve spolehlivém zdroji.

```
3,3,1875,"v Montrealu se na Victoria Skating Rink hrál první zaznamenaný organizovaný zápas v hale","Montreal Gazette 3. 3. 1875; IIHF uznává zápas jako první organizovaný; Wikipedie: First indoor ice hockey game"],
    [3,18,1892,"lord Stanley oznámil, že daruje pohár pro nejlepší hokejový tým Kanady, dnešní Stanley Cup","NHL.com (125 let Stanley Cupu); The Canadian Encyclopedia"],
    [5,13,2001,"Česko v Hannoveru porazilo Finsko 3:2 v prodloužení a vyhrálo mistrovství světa potřetí v řadě","IIHF (statistiky MS 2001); Radio Prague International"],
    [5,15,2005,"Česko ve Vídni porazilo ve finále mistrovství světa Kanadu 3:0, brankář Tomáš Vokoun chytil 29 střel","IIHF; Wikipedie: 2005 IIHF World Championship final; UPI 15. 5. 2005"],
    [5,23,2010,"Česko v Kolíně nad Rýnem porazilo ve finále mistrovství světa Rusko 2:1","IIHF Game Summary č. 56 (stats.iihf.com); Wikipedie: 2010 IIHF World Championship final"
```

## 11. Charakter hráče

Každý hráč má vedle sportovních hodnot i vlastní charakter (`player.kar`), generovaný deterministicky z klíče `"kar"+sezóna-klub-pořadí` samostatným generátorem, takže nijak neovlivňuje výsledky simulace. Pole: **modalita hry** (styl na ledě podle postu), **životní paradigma**, **heslo do zápasu**, **povaha**, **záliba a povolání mimo led**, **původ** (domovská obec klubu), **předzápasový rituál** a volitelná **přezdívka**. Seznamy variant jsou v `KMOD, KPAR, KMOT, KZAL, KPOV, KRIT, KPREZ, KTEM` v `hokej_liga.js`. Všechny hodnoty jsou smyšlené a nesmí odkazovat na skutečné osoby.

## 12. Stránka ligy (/liga/)

Samostatná statická stránka bez databáze a bez AI: engine ligy je vložen přímo do `liga/index.html` (build `viewer/liga/build.py`, spouští ho `package.sh`). Sekce: přehled (tabulka, poslední a nejbližší zápasy, nejlepší hráči), týmy a stránka týmu (klub, trenér a systém, partner označený REKLAMA, lajny, soupiska, zápasy), hráči (hledání, filtry, karta s hodnotami a charakterem), rozpis a výsledky po kolech, play off, statistiky (body, góly, asistence, trestné minuty) a výběr sezóny. Zobrazují se jen odehrané zápasy podle skutečného času. Stránka je označena jako vymyšlená a generovaná počítačem. Struktura je inspirována obvyklým uspořádáním klubových webů velkých lig; nejsou přebírány žádné texty, loga ani obrázky.

## 13. Fyzikální model pohybu

Cílová poloha hráče z choreografie je jen přání; skutečný pohyb řídí kinematický model (`lim()` v `hokej_stage.js`). Limity: bruslař 9 m/s a zrychlení 5,5 m/s² (asi 32 km/h), brankář 3,5 m/s a 7 m/s², rozhodčí 7 m/s a 4 m/s². Hráč u cíle brzdí tak, aby se zastavil včas, u mantinelu ztrácí rychlost ve směru stěny. Mezi klipy se poloha hráčů přenáší: nový klip začíná tam, kde hráč skončil, a může se přiblížit k nové formaci jen o to, co stihne za uplynulý čas. Pravidlo ofsajdu: dokud puk není v útočném pásmu, útočník nesmí překročit útočnou modrou čáru před pukem (nositel puku je výjimka). Měření ukázalo maximum 9,0 / 3,5 / 7,0 m/s.

## 14. Ukázkový zápas a záznam hry

Adresa `/?hkdemo=1` pustí ukázkový zápas hned od buly, `/?hkdemo=uvod` i s představením týmů. Při každém spuštění se losuje náhodná sezóna a kolo, takže se hrají vždy jiné týmy, soupisky a průběh (živé vysílání ligy zůstává deterministické podle času, aby všichni diváci viděli totéž). Odehrané klipy se zaznamenávají jako skript: pro každý klip název, skóre, čísla hráčů a snímky po 0,1 s se souřadnicemi [x,y] v metrech a rychlostí v m/s pro H0–H4, A0–A4, GH, GA, R a polohou puku. Tlačítko „Záznam hry (JSON)“ stáhne soubor `zaznam-zapasu-<sezóna>-<kolo>.json` (formát `nase-liga-zaznam-1`).

## 14b. Puk, hokejka a střela

Puk se nepohybuje sám: drží se na čepeli hokejky hráče, který ho vede (mírné kličkování), a odlétá jen po úderu. Přihrávka vychází z čepele přihrávajícího po nápřahu a letí k čepeli příjemce (rychlost asi 17 m/s). Při ztrátě puku jej model dotahuje k novému držiteli rychlostí nejvýš 24 m/s. Střela: střelec se otočí k brance, provede nápřah (asi 0,5 s) a úder, puk opustí jeho čepel a letí se stopou; brankář reaguje. Hokejka má násadu, rukojeť a zahnutou čepel a švihá se podle nápřahu a úderu.

## 14c. Herní engine podle pravidel IIHF (od prosince 2026)

Dřívější „choreografie“ byla nahrazena skutečnou simulací hry (`hokej_game.js`). Celý zápas se při prvním zobrazení odsimuluje (asi 0,5 s) deterministicky podle semínka sezóna/kolo/týmy – bez AI a bez generování za běhu. Statistická simulace (`hokej_liga.js`) dál rozhoduje, KDO střílí, kdo dá gól, kdo je trestán a kdy; engine k tomu odehraje věrohodnou hru: držení puku, přihrávky, přechod do pásma, střela přesně v čase události.

Rozměry branky (engine 2.4): hrací otvor je přesně 1,83 m široký (±0,915 m od osy) jako kreslená branka; brankář se pohybuje jen uvnitř brankoviště (±1,6 m, hloubka 0,9 m před čárou).

Shoda s přiloženými pravidly IIHF 2026/27 (engine 2.5): přestávka mezi třetinami je 15 minut (77.2); vhazování – 5 s na postavení (76.3) s horní mezí 8 s a nejpozději po postavení obou centrů, křídla stojí mimo kruh R 4,5 m (76.6); hráči za brankovou čárou objíždějí síť; síť je těleso hluboké 1,12 m, puk zezadu nevyjede přes čáru; mantinel 1,07 m, sklo 1,8 m, odrazová lišta světle žlutá (1.3). Nemodelováno: 3minutová přestávka před prodloužením (84.1), střídání centra při porušení vhazování (76.3, novinka 2026/27), vyvolání brankáře navíc v prodloužení.

Volný puk (engine 2.3): po uvolnění brzdí třecí odpor ledu (1,5 m/s² + 0,13·v), odrazy od mantinelu ubírají polovinu rychlosti, vyhazování (dump) míří do rohu těsně za modrou čárou a střela mimo branku se o konec kluziště zastaví; nejbližší bruslař každého týmu vždy puk honí. Měření na 15 seedech: volné lety nad 25 m kleslo z 324 na 75, nad 40 m z 212 na 8.

Implementovaná pravidla: hřiště 60×30 m (rozměr MS IIHF; pravidla připouštějí 60×26–30 m), rohy zaoblené poloměrem 8,5 m, červená středová čára, modré čáry 22,5 m od konců (neutrální pásmo 15 m; IIHF Příloha VI, str. 224), čtyři body ve středním pásmu 1,5 m od modrých čar, koncové body 6 m před brankovou čárou a 7 m od osy, značky tvaru L, brankové čáry 4 m od mantinelu, brankoviště (plocha 2,45 m široká s obloukem R 1,83 m, str. 227) a vymezený prostor brankáře (6,8 m na brankové čáře, 8,6 m u mantinelu), středový kruh R 4,5 m, koncové kruhy R 4,5 m s dvojitými značkami 1,7 m a modrými čárami, 5 červených bodů pro vhazování (neutrální body 1,5 m od modré čáry, 14 m od sebe; koncové body 6 m od brankové čáry, 14 m od sebe), brankovými čárami a vhazovacími body (střed, neutrální a koncová pásma); 5 bruslařů + brankář; vhazování po každém přerušení (střed po gólu a na začátku třetin, nejbližší bod v pásmu po zákroku brankáře, po faulu v obranném pásmu provinilce); ofsajd (puk překročí modrou čáru, útočník je v pásmu před pukem → přerušení, vhazování v neutrálním pásmu); icing (puk z vlastní poloviny přejde cizí brankovou čáru, nedotkne se ho nikdo; neplatí v oslabení; vhazování v pásmu provinilého týmu); malý trest 2 min (hráč dojede na trestnou lavici, tým hraje v oslabení 4 na 5, první gól přesilovky trest ukončí); střídání za chodu přes lavičky; zmrzlý puk → přerušení; puk odražený od mantinelu, branky a brankáře. Puk se hýbe jen po úderu hráče (přihrávka, střela, dump) nebo odrazem.

Fyzika: bruslař nejvýše asi 9 m/s a zrychlení 5,5 m/s², brankář 3,5 m/s; při zápisu se měří maximum rychlosti (test: 8,8 m/s). Z každého zápasu vzniká záznam (formát `nase-liga-zaznam-2`: snímky po 0,1 s – kdo kde je, puk, brankáři, rozhodčí, seznam událostí a obsazení čísel dresů), který přehrávač kreslí přímo; stáhnout ho lze z ukázkového zápasu. Ofsajd: puk musí vždy vstoupit do pásma první – útočníci bez puku čekají za modrou čárou, nositel puku nevjede do pásma, dokud je někdo z jeho týmu před čárou, a přihrávka z pásma ven se nehraje; porušení se píská okamžitě. Rozhodčí při každém přerušení (ofsajd, icing, trest, zadržený puk, gól) zapíská (zvuk se řídí tlačítkem hlasu), zvedne ruku podle signálu (ofsajd vodorovně, icing a trest nahoru, gól ukazuje do branky) a objeví se titulek s vysvětlením. Po gólu a po zadržení puku brankářem se v době přerušení pustí opakování akce zpomaleně (rychlost 0,6–0,7×) s plakátkem „Opakování“ a přechodovým stěrem; hráči občas předvedou kličku (finta) – obránce je krátce zpomalen a titulek ji označí. Zbývá doladit: zákaz zbytečného hromadění hráčů u puku, více druhů taktiky podle trenérů, odložený trest.

Opakování a gólový moment: po gólu se rozsvítí brankové světlo a síť zčervená, zazní houkačka (tón vygenerovaný ve WebAudio, jen po souhlasu se zvukem), obrazovka krátce zabliká a kamera najede na branku; banner ukazuje číslo a jméno střelce a až dvě asistence (z posledních přihrávek v záznamu). Po gólu, po zákroku s přerušením hry, po malém trestu, ofsajdu a icingu následuje opakování zpomaleně s označením druhu situace. U trestů se druh přestupku losuje deterministicky (krosček, hákování, podražení, nepovolený bodyček, vysoká hůl, držení); při opakování krosčeku a vysoké hole provinilec drží hůl vodorovně před tělem a kamera sleduje provinilce. Střídání lajn se při čekání na vhazování nespouští, aby se hra neprotahovala.

**Lavice, střídání a trenéři.** Obě střídačky jsou za mantinelem u středu hřiště, hráči na nich sedí a při střídání je vidět, jak jedna pětka odjíždí ke dveřím a druhá najíždí na led. Vyloučení hráči sedí na trestné lavici na opačné straně. Za každou střídačkou stojí trenér, který gestikuluje a při gólu nebo vyloučení reaguje. Brankáři mají helmu s maskou, všichni bruslaři a rozhodčí mají helmu s průhledným štítem nebo mřížkou.

**Povzbuzování diváků.** Tlačítka „Střílej!", „Do toho!" a „Bránit!" jsou pouze kulisa: spustí zvuk a nápis, ale výsledek zápasu to neovlivní. Zápas je totiž jeden a stejný pro všechny diváky a je předem dán deterministicky. Skutečný vliv na hru by vyžadoval hlasování diváků a společný server a není zapnutý.

**Nezávislá kontrola pravidel.** Soubor `tests/kontrola_pravidel.js` čte jen záznam zápasu (polohy a události), ne vnitřek enginu, a měří rychlosti, hranice kluziště a rohů, počty hráčů na ledě proti trestům, ofsajdy (puk musí celý přejít modrou čáru, dotyk čáry je neutrální pásmo), vhazování, branky a trestné lavice. Aktuální známé odchylky: u ofsajdů se zhruba 3 na zápas nepískají a 1 se pískne zbytečně, útočníci jich způsobují příliš mnoho (zhruba 20–30 na zápas, v reálu jen několik), krátké skoky rychlosti kolem 11–13 m/s při nástupu na trestnou lavici a občas vhazování, při němž střed není přesně u bodu.

## 14d. Výsledek jen z platných událostí na ledě (od sezóny 2)

**Co se změnilo.** Dosud (sezóna 1) statistická simulace předem určila výsledek, události a střelce a engine k nim „dohrál" hru; rozhodnutí o ofsajdu se u předem označeného gólu potlačovalo a puk se mohl přemístit ke střelci. Od sezóny 2 (interně `S=1`) to neplatí: `HG.play(game,S,{free:1})` nic neplánuje, nepotlačuje a nepřemisťuje puk za účelem výsledku. Gól vznikne jen tehdy, když střela nebo jiné zahrání puku **fyzicky** přejde brankovou čáru mezi tyčemi a rozhodčí ho podle pravidel uzná. Schopnosti hráčů (útok, technika, rychlost, obrana, brankář), taktiky trenérů (`EP.SYS`: váhy hry, útok, obrana, tempo, tresty, střídání) a náhoda (deterministické semínko) ovlivňují jen **rozhodování a pravděpodobnost** jednotlivých akcí: kdo střílí, zda střela jde mimo, bude zablokována, chycena, nebo skončí v síti, zda dojde k přestupku.

**Odvozování.** Skóre, střelce, asistence (nejvýše dvě, řetěz přihrávek týmu střelce nepřerušený držením soupeře, odrazem soupeře nebo přerušením hry), tresty, střely, zákroky a tabulka se odvozují z potvrzeného záznamu utkání funkcemi `HD.make`, `HD.goals` a `HD.assists` (`hokej_digest.js`). Přehrávač počítá skóre ze stejných událostí `goal` a asistence bere z `HD.assists`; /liga/ čte výsledek, události `g.ev` a tabulku z uloženého digestu. Digest nese otisk (FNV-1a) a pravidla, podle kterých zápas vznikl.

**Ukládání a potvrzení.** Celý zápas se v prohlížeči spočítá za 0,4–0,9 s, celá sezóna (264 zápasů + play off) by ale trvala minuty, a proto výsledky ukládá server: `api/liga_vysledky.php` (GET veřejně, bez cookies a bez záznamu návštěvníků; POST jen se zapisovacím klíčem). Server přijme digest až po skutečném konci zápasu (`425`, pokud zápas ještě neskončil), zkontroluje jeho vnitřní shodu (součet gólů, průběh skóre, nejvýše dvě asistence, rozhodnutí po prodloužení o jeden gól) a **jednou uložený výsledek se už nikdy nemění** (`409`). Zapisovací klíč není v repozitáři; leží na serveru v `data/liga/klic.php`. Oficiálním zapisovatelem je skript `viewer/tools/zapisovatel.js` (spustí tentýž engine a pošle digest; klíč čte jen z proměnné prostředí `LIGA_KLIC`). Zápas, který nemá potvrzený záznam, se v /liga/ nezapočítá (zobrazí se bez výsledku) a série play off čekají na potvrzené zápasy.

**Od kdy platí a co zůstává.** Hranice je v konfiguraci `HK.RULES.freeFromSeason = 1`. Sezóna 1 (interně `S=0`, od 8. 12. 2026 0:00 UTC) a všechny zápasy, které se v ní už odehrály, zůstávají **beze změny** – tabulka, výsledky, statistiky i záznamy jsou zachovány tak, jak byly odvysílány. Nová pravidla a ukládání se použijí **od prvního zápasu sezóny 2** (slot 0), který začíná **9. 1. 2027 v 14:30 UTC (15:30 SEČ)**, tj. až s oficiálním začátkem sezóny; dříve se nic neukládá. Server odmítne zápis výsledku z jakékoli sezóny `< 1`.

### Použité vydání pravidel IIHF a ustanovení

Zdroj: *IIHF Official Rule Book 2026/27*, verze 1.0 (červen 2026), oficiální PDF Mezinárodní federace ledního hokeje. Poznámka k ověření: text pravidel byl čten přes shrnující čtečku PDF (přímé adresy jednotlivých stránek pravidel 76, 78 a 81 nebyly dostupné), proto jsou čísla ustanovení uvedena tak, jak je čtečka vrátila; před ostrým provozem je vhodné je ještě jednou porovnat s tištěným vydáním.

| Oblast | Ustanovení | Jak je v enginu |
|---|---|---|
| Body vhazování | 1.9, 76.1, 76.2 | středový bod (30 cm, kruh 4,50 m); neutrální body 60 cm, 1,50 m od modré čáry, 14,0 m od sebe; koncové body 60 cm, kruh 4,50 m; brankář nevhazuje; po trestu vhazuje útočící tým v koncovém pásmu provinilého týmu (výjimky pro trest po gólu a na začátku/konci periody → střed), po neplatném gólu v neutrálním pásmu |
| Vhazující | 76.3–76.7 | vhazuje první dostupný hráč v pořadí středních útočníků; ostatní stojí ≥ 4,5 m; puk se pouští až po zaujetí pozic (kontrolor ověřuje vzdálenost vhazujících ≤ 2,6 m od bodu) |
| Platnost gólu | 78.1–78.5 | gól jen přejde-li puk čáru mezi tyčemi; neplatný při zpožděném ofsajdu; max. dvě asistence; neuznání gólu po úmyslném odrazu apod. engine nemodeluje (není rozlišení rukou/brusle) |
| Zakázané uvolnění | 81.1, 81.2, 81.5, 81.6 | puk z vlastní poloviny přejde cizí brankovou čáru mimo tyče bez dotyku; jen když tým není v početní nevýhodě; po odrazu od soupeře (odraz se nepočítá jako střela) se neuplatní; vhazování v koncovém pásmu provinilého týmu |
| Ofsajd | 83.1–83.7 | viz níže |
| Zmrazený puk | 85.2 | vhazování v pásmu bránícího |
| Tresty | 15.2, 15.4, 15.5, 16.1, 16.2, 18.2, 19.1, 19.4, 26.1, 26.2, 35.1 | menší trest 2:00 bez náhradníka; končí gólem soupeře při početní výhodě (nejdříve odpykaný trest, ne při nájezdu); vždy ≥ 3 hráči v poli; početní stav `str` v záznamu |
| Prodloužení | 84.3, 8.1, 9.6 | 5 minut do prvního gólu (`RUL.ot = 300`), poté nájezdy |

**Ofsajd – okamžitý × signalizovaný.** Režim se volí v konfiguraci `HK.RULES.offside`:

* `"iihf"` (výchozí) – **zpožděný (signalizovaný) ofsajd** 83.3–83.5: útočník je před pukem při vstupu do pásma → záznam `offsideSignal`, hra pokračuje. Vyklizení (`offsideClear`): „puk opustil pásmo" (puk i s obranou ven), nebo „hráči opustili pásmo" (všichni provinilci zpět za čáru; engine toleruje 0,45 m, kontrolor 0,8 m). Píšťalka (`offside` + `offsideBy`) při dotyku puku útočníkem, přihrávce/držení útočníkem, a po 8 s nevyklizeného stavu („nevyklizeno"). Střela útočníka za signalizovaného ofsajdu zastaví hru okamžitě; gól ze střely vypálené **před** signálem (přes modrou čáru za letu) se neuznává (`nogoal`, 83.4). Vhazování (83.6): puk vnesený přes čáru → bod u modré čáry za neutrálním pásmem; puk střelený/přihraný dovnitř → bod v pásmu původu, kde provinilý tým získá nejméně území.
* `"strict"` – **vlastní přísnější režim ligy, odchylka od pravidel IIHF**: okamžité přerušení při jakémkoli vstupu útočníka před pukem (`offsideBy` s `mode:"strict"`). Je to výslovně označené nastavení; do vysílání se zapíná jen rozhodnutím ligy a každý záznam nese v události `rules` režim, podle kterého vznikl.
* **Puk opustí pásmo a vrátí se:** vyklizení ruší původní signál; nový vstup je nový posuzovaný vstup (nový signál, bez ohledu na dřívější).

**Konfigurace** (`HK.RULES`): `freeFromSeason`, `offside` (`iihf`/`strict`), `ot` (délka prodloužení v s), `icing` (zapnout zakázané uvolnění), `minor` (menší trest v s hrací doby), `storeUrl`, `edition`. Záznam nese použitá pravidla v události `rules`.

**Zjednodušení, která platí pro ligu** (nejde o pravidla IIHF): hodiny běží bez zastavení (menší trest = 120 s plynulého času); zpožděné tresty se nemodelují (okamžitá píšťalka); „bránění nositeli puku" u zpožděného ofsajdu se nemodeluje (jen dotyk); prodloužení se hraje 3 na 3 (IIHF 84.1; při trestu 4 na 3, při dvojitém 5 na 3, síla se upravuje při přerušení podle 84.3), bez 3minutové přestávky před prodloužením; **nájezdy nejsou fyzický děj**, jsou jediným prvkem, který se losuje podle schopností střelce a brankáře (události `so`); výška břevna se v dvourozměrném modelu neověřuje; vhazování po trestu používá jen koncové pásmo provinilého týmu bez výjimky neutrálního pásma; zkušební odražení puku (bez střelce) se neposuzuje jako střela.

### Ověřování

* `tests/kontrolor.js` – **nezávislý kontrolor**: čte jen záznam (`F`, `EL`, `IDS`), ne vnitřek enginu, a z poloh hráčů a puku sám posuzuje: rychlosti a hranice kluziště, vstupy do pásma a ofsajd (včetně nepísknutého a neoprávněného), vyklizení, platnost gólů a neplatných gólů, puk v brance bez gólu, zakázané uvolnění a jeho výjimky, body vhazování podle příčiny přerušení, trest (doba 120 s, ukončení gólem, početní stav) i souhlas součtu gólů s výsledkem.
* `tests/scenare.js` – reprodukovatelné scénáře (pevné rozestavění a příkazy, všechno ostatní rozhodují pravidla): platný vstup do pásma, ofsajd před střelou, střela za letu při ofsajdu (neplatný gól), střelba při signalizovaném ofsajdu, běžný platný gól, ofsajd v režimu `strict`, vyklizení pukem a hráči, puk opustí pásmo a vrátí se, zakázané uvolnění a výjimka v oslabení, konec přesilovky časem a gólem. Každý scénář soudí kontrolor i očekávání čtená ze záznamu.
* `tests/porovnani_seedu.js` – na 12 pevných seedech (sezóna, slot) porovná skóre v záznamu (`EL`, `RES`), v přehrávači (stejná smyčka přes události `goal`) a v /liga/ (výsledek, statistiky hráčů, trestné minuty, řádek tabulky a body), totožnost střelců a determinismus (dvojí výpočet = stejný otisk).
* `tests/kontrola_zaznamu.js [sezóna] [počet] [rozestup]` – spustí zápasy a vypíše nálezy kontrolora; poslední plošný běh (16 sezón × 8 zápasů, různé rozestupy) skončil bez nálezů.

Poslední kalibrace (32 zápasů): průměrně 4,6 gólu, 59 střel a 5 trestů na zápas, 22 % zápasů do nájezdů (prodloužení 5 na 5 je nízkogólové).

## 14e. Pohyb hráčů ve volném režimu (od sezóny 2)

Platí jen pro sezóny `S ≥ 1` (volný režim); sezóna 1 se nemění. Hráč bez puku už netíhne k puku, ale plní roli (`targetFree` v `hokej_game.js`):

* **Nositel puku** hledá cestu a přihrávku podle užitku: přihrávka se hraje jen když spoluhráč získá lepší střeleckou pozici (vzdálenost a úhel k brance), je volná dráha a technika přihrávajícího/přijímajícího to dovolí. Zpětná přihrávka tomu, kdo mu právě přihrál (do 4 s), je penalizována. Dřívější náhodné „cyklování“ bez účelu bylo odstraněno.
* **Spoluhráči** jsou rozmístěni: nejbližší útočník nabízí (3,5 m za a ~7 m do strany od nositele), druhý jde do slotu, třetí na slabou stranu, obránci drží modrou čáru; v neutrálním pásmu jsou útočníci na třech drahách a obránci kryjí zády. Hráč bez puku drží od puku nejméně 6,2 m (výjimka: clona před brankou, obránci v brankovišti, oslabení). Před nájezdem přes modrou čáru zůstávají útočníci za ní, dokud nenajede puk.
* **Obránci** drží spojnici puk–brána (5,5–13 m od branky), před brankou kryjí slot; útočníci hlídají nejbližší hrozbu na straně branky. Po ztrátě puku se tým okamžitě přepne na obranné role (návrat k brance), odražený puk řeší nejbližší hráč každého týmu a ostatní drží krytí.
* **Brankář** dál upravuje příčné postavení podle polohy puku (do ±1,5 m od středu branky); úhel střely před výstřelem se nově nemodeluje (zůstává jako další krok).
* **Oslabení:** tým v oslabení hraje kompaktní „box“ (4 hráči) nebo trojúhelník (3 hráči) před brankou a nechodí za pukem do rohů; tlačí jen nejbližší hráč na nositele ve slotu.

**Vliv trenéra** (`EP.SYS`, měřitelný):
* **Výběr lajn** – dosavadní váhy `toi`/`dp` (rozdělení času na ledě).
* **Délka střídání** – nové pole `shift` (s): kanadský 40, ruský 46, finský 50, kontraútok 38, hluboká obrana 54, švédský 44; skutečná délka každé směny kolísá o ±12 % a každý tým střídá samostatně (událost `chg`). Test: průměr 39,9 s (kanadský), 37,3 s (kontraútok), 45,2 s (ruský), 53,1 s (hluboká obrana).
* **Intenzita napadání** – váha `forecheck`: dosah napadání nositele je 6 + 4×váha metru (kanadský 14,8 m, hluboká obrana 7,2 m), rychlost napadání .84 + .08×váha; druhý napadající jen u systémů s váhou nad 2,1.
* **Rozvážná rozehrávka × protiútok** – při každém získání puku se losuje režim: pravděpodobnost protiútoku roste s váhami `counter` a `rush`, rozvážné hry s `pass` a `cycle`. Protiútok: útoční hráči vyráží před nositele a ten nese puk rychleji (92 % × oproti 80 %) a snáze přihrává dopředu.

**Maskoti** (začínající hráči s ochranou obličeje): každý z 12 týmů má v soupisce právě dva (útočník a obránce, 17–19 let, nižší ohodnocení), vždy v 4. útočné lajně / 3. obranné dvojici; ochrana (klec) je vykreslena na kartě, na ledě i v přehrávači, brankář má masku. `tests/maskoti_strida.js` ověřuje počty, věk, nasazení na led (306 změn sestavy s maskotem v 6 zápasech), počet hráčů na ledě (maximum 5 za tým; 99,3 % snímků ≤ platná síla, zbytek jsou přechody při nástupu a odchodu z trestné lavice) a rozdíly délky střídání podle systému.

**Měření před × po** (12 pevných seedů, `tests/pohyb_metriky.js`, průměr na zápas):

| ukazatel | před | po |
|---|---|---|
| signalizované ofsajdy | 3,58 | 1,33 |
| písknuté ofsajdy | 1,33 | 0,25 |
| přihrávky | 1067 | 527 |
| zpětné přihrávky (tam a zpět do 5 s) | 150 | 7,8 |
| přihrávky bez herního účelu | 255 | 83 |
| nejdelší řetěz přihrávek | 19 | 12 |
| střely | 57,2 | 69,7 |
| góly | 5,17 | 5,08 |
| tresty | 5,75 | 7,75 |
| zakázaná uvolnění | 5,58 | 3,33 |
| podíl hry s ≥5 bruslaři do 6 m od puku | 31,3 % | 29,2 % |
| podíl hry s ≥4 bruslaři do 3,5 m od puku | 6,5 % | 9,5 % |
| výměny hráčů, průměrná délka směny | 549 / 65 s | 574 / 63 s |
| skoky nad 13 m/s, nálezy kontrolora | 0, 0 | 0, 0 |
| zrychlení nad 8 m/s² (snímků) | 3015 | 1942 |

Nejslabší výsledek: shlukování u puku se zlepšilo jen málo (podíl času s pěti a více hráči do 6 m z 31 % na 29 %) a těsné shluky 4 hráčů do 3,5 m se zhoršily (obranné krytí ve dvojici s útočníkem). Počet trestů vzrostl (osobní krytí vede k více kontaktům). Obojí je zapsáno jako další krok ladění.

## 14f. Záznam utkání – formát `nase-liga-zaznam-3`

Úplný přehratelný zápis celého utkání od prvního vhazování po konec 3. třetiny, případně prodloužení a nájezdy (`hokej_zaznam.js`, objekt `HZ`). Vzniká deterministicky lokálně (bez AI služeb) z výstupu enginu a nahrazuje starší export `nase-liga-zaznam-2` (ten přehrávač stále umí načíst). Velikost: asi 8,5 MB JSON (3 MB po gzipu) na utkání; přehrávač čte i soubory `.json.gz`.

**Obsah souboru**

| pole | význam |
|---|---|
| `format`, `formatVersion` | `"nase-liga-zaznam-3"`, 3 |
| `engine` | `name`, `version` (verze enginu, nyní 2.5), použitá `rules` (ofsajd iihf/strict, icing, délka prodloužení), `edition` pravidel IIHF a konfigurace ligy |
| `seed` | `S` (sezóna, od 0), `slot` (pořadí utkání), `key` = "S-slot", `rng` (řetězec semínka generátoru: `eng<S>|<slot>|<domácí>|<hosté>`), `hash` (otisk výsledku, FNV-1a, stejný jako potvrzený výsledek na serveru) |
| `game` | domácí a hosté (id týmů), název, `startEpoch`/`startUtc` (začátek utkání dle rozvrhu) |
| `teams[2]` | soupisky (brankáři, lajny útočníků a obránců, každý hráč: číslo, jméno, post, věk, ovlivňující schopnosti `ov, att, def, tech, rych, sila, obr, zk, g`, `mask` = maskot s ochranou obličeje) a taktika trenéra (`system`, `tactics`: váhy herních vzorců, tempo, trestnost, délka směny, rozdělení času lajn) |
| `timing` | `dt` 0,1 s, počet snímků, `simSeconds`, třetiny (0–1200–2400–3600 s), prodloužení (300 s 5 na 5, náhlá smrt), nájezdy, model časomíry |
| `units` | slovní popis souřadnic a jednotek (viz níže) uvnitř souboru |
| `frames` | `columns` (názvy 58 sloupců), `rowLength`, `count`, `data` (plochý seznam celých čísel, snímek po snímku) |
| `events` | všechny události (`t`, `per`, `clock`, `clockText`, `k` + pole události) |
| `views` | přehledy odvozené z událostí: `kontakty`, `strely`, `preruseni` (kdy se hra zastavila, proč a kdy se obnovila vhazováním), `tresty`, `stridani` (`identity` = kdo je na jaké pozici od kdy, `zmenyLajn`), `skore` (každá změna skóre), `najezdy` |
| `result`, `score`, `digest` | výsledek (`gh, ga, ot, so, sw, reg`), góly s časy, digest zápasu |

**Souřadnice a jednotky.** Kluziště 60 × 30 m; počátek (0, 0) v rohu u střídaček, osa `x` podél kluziště (0–60 m), osa `y` napříč (0–30 m). Domácí (hráči k = 0–4) útočí směrem +x a brání branku na x = 4; hosté (k = 5–9) útočí směrem −x a brání x = 56. Brankové čáry x = 4 a 56, modré čáry x = 21,5 a 38,5, střed (30, 15). **Poloha je v centimetrech (celá čísla), rychlost v desetinách m/s**, odvozená centrální diferencí poloh sousedních snímků. Hráč mimo hru má x = −5000. Každý snímek obsahuje v pořadí: 10 bruslařů (`x, y, vx, vy`), 2 brankáře (`x, y, vx, vy`), rozhodčího (`x, y`), puk (`x, y, vx, vy`), stav puku (0 vedený/volný, 1 střela), držitele puku (index bruslaře, −1 = volný), časomíru a třetinu. **Čas:** simulační `t` v sekundách (snímek i = i × 0,1 s); `clock` = zbývající čas třetiny (1200 s na třetinu, v prodloužení 300 s; hodiny se zastaví při přerušení a rozběhnou vhozením, třetina končí na 00:00 – viz 14g, `HZ.clockRun`), `per` = 1–3, 4 = prodloužení.

**Spuštění a export**
* `/?hkdemo=1` při každém otevření vygeneruje nové utkání (náhodná sezóna ≥ 1 a kolo) a začne rovnou vhazováním. `/?hkdemo=1&seed=SEZÓNA-SLOT` (například `seed=23456-17`) spustí **stejné utkání znovu** pro ladění; seed je vidět v pravém dolním rohu, odkaz „znovu stejný seed“ je tam také.
* Tlačítko **⬇ Záznam zápasu (JSON)** v pravém dolním rohu přehrávače stáhne záznam (v ukázce kdykoli, v živém vysílání až po skončení utkání, aby se neprozradil průběh). V detailu utkání na /liga/ (Rozpis a výsledky, Poslední výsledky) je u odehraných utkání odkaz **⬇ záznam**.
* Tlačítko **⬆ Přehrát záznam** načte stažený soubor (`.json` i `.json.gz`) a přehraje utkání od vhazování do konce **z uložených snímků, ne z enginu**: změna enginu po stažení přehrání neovlivní. Soupiska a taktika uvnitř souboru slouží k archivaci; karty hráčů a komentář okolo zápasu čerpají z aktuálního generátoru ligy, jména a čísla na ledě však berou ze záznamu.
* **Živá liga:** průběh i herní čas jsou funkcí rozvrhu (`t0` utkání a hodin), nikoli připojení diváka; dva diváci připojení v různém čase proto vidí ve stejné vteřině totéž (stejný herní čas, polohy, skóre). Zpomalené záběry po gólu jsou lokální překryv přehrávače a neovlivní živý čas.

**Ověření** – `node tests/zaznam_format.js`: dvě různé ukázky se liší; dvě spuštění stejného seedu dají shodný soubor; úplnost obsahu (seed, verze, soupisky, taktiky, události, přerušení, tresty, střídání, skóre); stažený soubor po `parse` souhlasí s původním průběhem na 0,5 cm, nezávislý kontrolor nad ním nenachází porušení a digest souhlasí s otiskem; přehrávání po „změně enginu“ (engine nahrazen funkcí, která vyhodí chybu) stále dostane uložené snímky; dvakrát nezávisle spočítané utkání dává v 9 časech (před zápasem, v každé třetině, po konci) stejný herní čas, polohy i skóre.

## 14g. Režie vysílání, ledová plocha a zvuky

**Kamera.** Hlavní kamera ukazuje kluziště ze tří čtvrtin (mírné zešikmení perspektivy, `SHR` = 0,08) a drží puk s předstihem ve směru jeho pohybu (rychlost z nahrávky, předstih nejvýše 6 m); svisle sleduje puk jen mírně. Detailní záběry se volí podle zapsaných událostí a vždy ukazují příčinu i následek:

| Událost | Záběr | Co je vidět |
|---|---|---|
| `shot` (−1,0 až +1,8 s) | `shot` – těžiště mezi střelcem a brankou, zvětšení podle vzdálenosti | napřáhnutí, kontakt hole s pukem, stopa střely, reakce brankáře |
| `feint` (−0,8 až +1,1 s) | `feint` – na hráče s pukem | finta a obcházený soupeř |
| `pen` (−1,3 až +1,9 s) | `foul` – těžiště mezi provinilcem a soupeřem | konkrétní kontakt a pád soupeře |
| `goal` (0 až +3 s) | `goalcam` – před brankou | světlo, brankář v síti, oslava |

**Přerušení.** Hvizd, gesto rozhodčího, titulek a zastavení časomíry vycházejí ze stejného časového bodu události (`HZ.stopT`): ofsajd, icing, zadržený puk a gól v čase události, trest 0,3 s po kontaktu a zadržený puk 0,25 s po zákroku (reakce rozhodčího). Titulek je česky podle druhu události (ofsajd, icing, zadržený puk, malý trest s druhem přestupku a čísly obou hráčů). Hodiny se zastaví a rozběhnou vhozením (`drop`); zobrazený čas je poměr odehrané doby třetiny, takže každá třetina končí přesně na 00:00, v prodloužení běží 5:00 odehrané doby (`HZ.clockRun`, ve snímcích i událostech záznamu). Při zastaveném čase svítí hodiny žlutě se symbolem ⏸.

**Trest.** Konkrétní kontakt (`pen`: provinilec `pk`, poražený `v`, druh `ft`) se v přenosu i ve zpomaleném záběru zvýrazní spojnicí obou hráčů, kruhem a nápisem „KONTAKT · druh“; provinilec provede pohyb hole podle druhu (krosček, hákování, podražení, vysoká hůl, držení, bodyček) a poražený padá podle síly kontaktu.

**Gól.** Světlo za brankou, siréna a ovace diváků, skóre, střelec a zapsané asistence mají společný čas gólu v záznamu. Zpomalený záběr následuje po oslavě (gól 3,4 s, trest 1,4 s, ofsajd a icing 2,2 s), jede rychlostí 0,6–0,7×, mezi živým vysíláním a záběrem je krátký přechod a vrací se nejpozději 0,8 s před dalším vhazováním; když na záběr nezbývá aspoň 2 s záznamu, vynechá se.

**Branky a značení.** Přední tyče stojí přesně na brankové čáře (x = 4 m a 56 m), síť je 1,83 m široká, 1,22 m vysoká a u země 1,12 m hluboká (IIHF). Všechny čáry se kreslí jako lomená čára přes projekci, takže středový bod (30; 15) leží přesně na středové čáře při jakékoli poloze kamery (kontrola: odchylka < 1 px).

**Reklamy a slogany na ledě.** Pravidlo IIHF 1.1: loga na ledě nesmějí zasahovat do značení; při návrhu jsme se řídili i praxí lig (nejméně 0,3 m od čáry; reklamní plochy: kruhy, střed, pásma v neutrální zóně). Výchozí rozmístění: střed (domácí | hosté, NAŠE | LIGA, obojí mimo červenou čáru), kruhy obranných pásem (slogan klubu, sponzor s popiskem REKLAMA), dvě pásma v neutrální zóně (Naše TV; sponzor domácích s popiskem REKLAMA). Vlastní rozmístění: `rink.iceAds = [{x, y, w, h, txt, col, tag, a}]` nebo `HkClip.iceAds` (pole nebo funkce `rk → pole`); souřadnice v metrech, `tag` je popisek pod textem (u sponzorů „REKLAMA“), `a` průhlednost. Slogan klubu lze zadat polem `slogan` u klubu (jinak „<přezdívka> do toho!“).

**Zvuk.** Komentář (hlas) a zvuky haly (píšťalka, siréna gólu, ovace, úder hole do puku, zákrok) mají dvě nezávislá tlačítka (🎙 Komentář, 🏟 Zvuky haly; i v ovládání přehrávače). Zvuky haly se přehrávají v čase zapsané události; při připojení uprostřed zápasu nebo posunu v čase se zvuky starších událostí nespouštějí.

**Ověření v prohlížeči** (Chrome, `?hkdemo=1&seed=…&hkdebug=1`; `HkClip.trace` zapisuje spuštěné zvuky, nikam se neposílá): zákrok (střela → zákrok → hvizd → zadržený puk, čas stojí), gól (světlo, siréna, skóre, střelec, asistence, zpomalený záběr, návrat), ofsajd (hvizd, gesto, titulek, čas stojí, obnovení vhozením), krosček (kontakt, trest, zpomalený záběr). Zvuk byl ověřen technicky (vytvoření oscilátorů Web Audio ve správném čase, vypnutí tlačítkem); poslechem ověřit nelze, takže hlasitost a barva tónu zůstávají otevřené.

## 14h. Úvod, studio a stránka /liga/

- **Úvod** (`?hkdemo=uvod`, v živém vysílání před zápasem): historická událost se zdrojem, domácí a hosté (každý tým přesně 60 s: první pětka a brankář s čísly a živými portréty), statistiky; po plánovaném úvodu následuje přechod na buly. `/?hkdemo=1` otevře zápas přímo.
- **Moderátor** je ve studiu, v přestávkách a v rozhovorech s vymyšlenými bývalými hráči. **Charakterová poznámka** hráče, který právě zasáhl do děje, se vysílá v krátké pauze; každé pole charakteru se u hráče použije nejvýš jednou, stejný hráč ani pole nejde dvakrát po sobě a vstupy se kontrolují proti opakování.
- **Studio** má pozadí plné arény (tribuny, mantinel, led). **Rolba** jede přední částí napřed v plynulých obloucích, personál u branek pracuje s lopatami. Reklamní pás používá `ADS` (jen schválené položky), jinak označený náhradní text.
- **/liga/**: vstup do aktuálního zápasu, detail utkání `#/zapas/SEZÓNA/SLOT` (průběh, brankáři, přehrání záznamu `/?hkdemo=1&seed=SEZÓNA-SLOT` u základní části, JSON záznam), brankářské statistiky (zákroky, góly, úspěšnost) a odkazy mezi hráčem, týmem a zápasy. Statistiky se počítají ze stejných událostí `g.ev` jako ve vysílání.

## 14i. Klubové stránky, fórum a hlasování

- **Klubová stránka** (`/liga/#/tym/N`): týdenní rozpis, domácí aréna, klubové barvy (původní kresba, bez cizích log), profil trenéra, doprovodný tým roztleskávaček, **fanshop jako katalog** (nic se neprodává) a fórum. Údaje o kapacitě arény, věku trenéra apod. jsou vygenerované a označené jako vymyšlené; názvy obcí zůstávají skutečné.
- **Fórum s premoderací** (`api/forum.php`, úložiště `lib/vstore.php` + studiová relace `ntv_ok`): odeslaný příspěvek je „čeká“, veřejně se zobrazí až po schválení (`/api/forum.php?a=admin`, jen studio). Zamítnutý se nikdy nezobrazí. Odkazy, e-maily a telefony se nepřijímají, skryté pole zachytává roboty, neukládá se IP. Zveřejnění vyžaduje zaškrtnutý souhlas.
- **Pokřiky** „Střílej!“, „Do toho!“ a „Bránit!“ mají viditelnou odezvu: nápis, povzbuzení domácích nebo hostů a reakci trenéra. Bez zapnutého hlasování jsou jen kulisa a zápas se nemění; je pro všechny diváky stejný.
- **Volitelný režim hlasování** (`api/trener.php`, ve výchozím stavu vypnuto, zapíná studio): jen testovací utkání `/?hkdemo=1&seed=S-K&vote=ČÍSLO`. Rozhodovací okamžiky jsou v herních sekundách 300, 600, 900, 1500, 1800, 2100, 2700, 3000, 3300; hlasování se uzavře 12 s před okamžikem, výsledek (většina za každou stranu, remíza = beze změny) zapíše server do společného logu a engine ho uplatní jako trenérské rozhodnutí (Střílej! +35 % střelecké šance, Do toho! +12 %, Bránit! −18 % vlastní a −14 % soupeřova). Čas a log jsou společné, takže všichni diváci vidí stejnou událost i stav; záznam obsahuje blok `hlasovani` a není potvrzeným výsledkem ligy. Test: `node tests/hlasovani.js`.

## 15. Rozšiřování

Nový vzorec epizody: přidat řádek do `EP.PAT` (trasa puku v souřadnicích `d, v` a konečná formace), pak spustit `node viewer/gen_docs.js`. Nový systém trenéra: přidat do `EP.SYS` a přiřadit klubu v `CL[].sys`. Fórum fanoušků s premoderací a katalog fanshopu (bez plateb) jsou zatím jen ukázkové texty.

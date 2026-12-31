# Senior a Seniorka TV

Klidné vysílání do společenské místnosti domova seniorů: `/senior/`. Běží samo, obrazovku nikdo nemusí ovládat.

## Spuštění
Na `/senior/` vyberte kraj, obtížnost a čtení nahlas. Nastavení zůstane v adrese, například `/senior/?start=1&kraj=LBK&uroven=lehci&hlas=1&rezim=1`.
Bez obsluhy na Windows: `chrome.exe --kiosk --autoplay-policy=no-user-gesture-required "https://freecztv.online/senior/?start=1&kraj=LBK&hlas=1"`.
Personál: mezerník zastaví a pustí, šipka vpravo přejde dál.

## Denní režim
| Čas | Co běží |
|---|---|
| 6:30–11:30 a 14:00–18:00 | úkoly, vzpomínky, pohyb vsedě, dobré zprávy |
| 11:30–14:00 a 18:00–21:00 | klid, vzpomínky, písničky, málo úkolů |
| 21:00–6:30 | jen velké hodiny, bez hlasu |

O Silvestru a na Nový rok přibude přání; odpoledne, večer i v noci je na obrazovce napsáno, že rány venku jsou ohňostroj a nic se neděje.

Úkol má vždy otázku, čas na přemýšlení a odpověď. Chyba se nehodnotí. Obrázky k zapamatování se vrátí asi po čtyřech minutách.

## Věra na začátku směny
Moderátorka Věra uvede každou směnu: pozdraví, řekne den, svátek a počasí, upozorní na výstrahu, ohlásí program a položí jednu otázku. Trvá to jednu až dvě a půl minuty podle toho, zda čte nahlas. Začátky se nastavují na úvodní obrazovce nebo v adrese (`smeny=7:00,14:00,19:00`; prázdné `smeny=` úvody vypne). Rozběhnutou otázku nechá doběhnout. Směnu, která začne v nočním klidu, neuvádí, aby nikoho nebudila; ozve se ráno po jeho skončení. Po spuštění stránky přijde úvod právě běžící směny, pokud do další nezbývá méně než 20 minut.
Postava je z `assets/moderatori/neaktivni/specialni-projekty/vera.json`, její stav v hlavním vysílání se nemění.

## Obsah
`src/senior/obsah.txt`: jeden řádek je jedna položka. Po úpravě spusťte `python3 tools/sestav.py`, které hlídá tvar i zdvojení. Přísloví, pranostiky a písničky jsou lidové. Výročí jsou z `lib/vyroci.txt`, jmeniny z balíku namedays-cs (Roman Ožana, MIT). Dobré zprávy bere z vysílání jen s označením „radost“, výstrahy z `/api/fronta.php`.

Pořad je pro potěšení a procvičení. Neslibuje léčebný účinek a nenahrazuje vyšetření paměti. Nic neukládá a diváky nezaznamenává.

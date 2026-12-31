# Silvestr a Nový rok (2.90)

Zapíná se **samo každý rok 31. 12. v 6:00** a vypíná 2. 1. v 0:00 (pražský čas). Mimo tu dobu se na webu nic nemění.

## Co divák uvidí
- **Zastávky** mezi rubrikami: hodiny se zbývajícím časem, balónkový letopočet, celá redakce. 3D scéna je ve `src/studio3d/studio.js` (`slavnost`), bez 3D se použije obrázek `assets/podklady/oslava-1.webp`.
- **Pozdravy** moderátorů a **pořady**: Silvestr ve zdraví, Nový rok kolem světa (počítá se podle hodin), Silvestrovská obloha, Kuchyně na poslední chvíli, Silvestrovské zvyky, Silvestr s úsměvem, Silvestrovský kvíz, Co přinese rok 2027, po půlnoci Novoroční přání a Předsevzetí. Jsou i v nabídce „Pořady na vyžádání“ a v programu dne.
- Mezi rubrikami se střídají pozdravy a kratší **vzkazy** (kdo dnes slouží, kdo je sám, voda a léky…). Stejný text se vrátí nejdřív po dvaceti dalších.
- **Odpočet:** ve 23:58:30 se běžný program přeruší, v posledních deseti vteřinách se odpočítává, o půlnoci zazní dvanáct úderů a následují novoroční přání.
- Večer (od 18 h) a po půlnoci je pořadů víc a zpráv méně. Od 20 h do 3 h se nehrají smutné zprávy; varování a mimořádné zprávy zůstávají vždy.
- Studio má balónky, praporky a konfety. U smutných zpráv se výzdoba nezapne.
- **Senior TV:** přání, odpoledne a večer vysvětlení, že rány venku jsou ohňostroj; stejná věta je i na nočních hodinách.

## Úpravy
- Texty: `src/silvestr.txt` (návod je na začátku souboru). Oddíl s podtržítkem (`_vzkazy`) není v nabídce pořadů, hraje jen mezi rubrikami. Pořad jen pro jeden rok má místo „oba“ napsaný letopočet, například `2028`; ostatní roky se neukáže. **Na příští Silvestr je potřeba napsat nové díly „Co přinese rok 2028“ a „Silvestrovská obloha“** (polohy planet se každý rok liší), jinak se v programu vynechají.
- Časy v programu: `program()` v `src/assets/silvestr.js`.
- Sestavení: `python3 tools/sestav.py`, 3D scéna `python3 tools/studio3d.py`, kontrola `node tools/test_silvestr.js`.
- Náhled v jiném čase: na konec adresy přidat `?silvestr=2026-12-31T23:58`. Platí jen v tom okně.
- Rychlé vypnutí: smazat na serveru `assets/silvestr.js`, web pak jede jako v jiný den.

## Zprávy, které do televize nepatří (platí celý rok)
- `lib/prevzeti.json`, seznam `nadpis_nepouzivat_slova`: internetové kvízy, průběžné přenosy „ONLINE:“ a odpovědi úřadů na žádosti o informace. Posuzuje se jen titulek; vyřadí se i zprávy, které už ve vysílání jsou. Vlastních zpráv redakce se to netýká.
- Datum vydání přilepené před titulek („30. prosince 2026 Začátek…“) se nečte. Datum události zůstává.
- Slova „premiér“, „Cannes“ a „Karlovy Vary“ řadí zprávu do rubriky Film, jen když je v ní řeč o filmu nebo festivalu.

# Panel výstrah a mimořádných zpráv

Samostatná obrazovka pro nádraží, čekárny a domovy seniorů: `/panel/`. Schematická mapa světa sama doletí na místo nové události.

## Spuštění
Na `/panel/` vyberte místo a kraj a klepněte na „Spustit na celou obrazovku“. Nastavení zůstane v adrese, například:

- `/panel/?misto=nadrazi&kraj=LBK`
- `/panel/?misto=domov&kraj=LBK` (větší písmo, klidnější tempo, ze světa jen události červeného stupně)
- `/panel/?misto=nadrazi&ukazka=1` (vymyšlené události, viditelně označené)

Bez obsluhy na Windows: `chrome.exe --kiosk "https://freecztv.online/panel/?misto=nadrazi&kraj=LBK"`.

## Co se ve frontě objeví (`/api/fronta.php`)
| Druh | Zdroj | Podmínka |
|---|---|---|
| výstraha | ČHMÚ, otevřená data CAP | platná, seznam ověřený v posledních 6 hodinách |
| událost | USGS (volné dílo) | zemětřesení od 6,5, v Evropě od 5,0, nebo oranžový a červený stupeň dopadu |
| událost | GDACS (OSN a Evropská komise, CC BY 4.0) | cyklona, povodeň, sopka, požár; oranžový nebo červený stupeň |
| zpráva | redakce | označená ve Studiu jako mimořádná, nebo potvrzená třemi redakcemi |

Zprávy s citlivým slovem čekají na schválení ve Studiu stejně jako ve vysílání. U zpráv médií se ukazuje jen titulek a zdroj. Zpráva bez místa v titulku ukáže celé Česko bez značky.

## Provoz
Panel se ptá serveru každou minutu a server po odpovědi obnoví frontu i běžné zprávy. Jeden trvale běžící panel tak udržuje stanici čerstvou i bez návštěvníků. Bez spojení panel po 10 minutách upozorní na stáří údajů, po 3 hodinách nechá jen výstrahy, které podle svého konce ještě platí. Neukládá nic do prohlížeče a návštěvníky nezaznamenává.

Panel je informační, nenahrazuje jednotný systém varování ani pokyny záchranářů.

## Kód
`lib/fronta.php` fronta a hledání místa · `src/panel/index.html` panel · `tools/mapa.py` mapa (`assets/mapa.js`) a místa (`lib/mista.json`) · `tools/test_fronta.php` testy

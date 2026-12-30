# Knihovna vlastních hlasů FreeCZTV – licenčně čistý řetězec

Cíl: 4 hlasy bez cizích licenčních omezení – mužský, ženský, starší žena, mladistvá žena.

## Pravidla
1. **Žádný výchozí model s nejasnou licencí.** Nepoužívat `cs_CZ-jirka-*` ani jiné hlasy Piper doladěné z `en_US-lessac`
   (data lessac/Blizzard = jen výzkum, komerční použití vyloučeno).
2. **Základní český model se natrénuje od nuly** jen z dat CC0 (Mozilla Common Voice – čeština, CC0) a z vlastních nahrávek.
3. **Každý hlas se doladí jen z nahrávek mluvčího s podepsaným souhlasem** (SOUHLAS.txt, za nezletilou rodiče).
4. Software: Piper (MIT), espeak-ng jen jako nástroj pro fonetický přepis (GPL se na výsledný model nevztahuje).
5. Ke každému hlasu MODEL_CARD: data, souhlasy, datum, verze, otisk SHA-256 souborů.

## Hlasy
| hlas | mluvčí | stav |
|---|---|---|
| mužský | Ruslan | nahrávání |
| ženský | Taťána | nahrávání |
| mladistvá žena | dcera | nahrávání (souhlas rodičů) |
| starší žena | upřesnit | — |

## Postup na RTX 4060
1. Základ: Common Voice CS (CC0) → filtr kvality → trénink vícemluvčího modelu Piper od nuly (dny, běží na pozadí).
2. Doladění každého rodinného hlasu z vlastních ~1 500 vět (2–3 h).
3. Export ONNX, poslech, MODEL_CARD, zapojení do výroby.

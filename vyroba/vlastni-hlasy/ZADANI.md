# FreeCZTV / Naše TV – vlastní hlasy (zadání pro samostatnou větev)

> Vložte celé do nové konverzace. Odpovídej vždy česky. Majitel: prom. lékař Ruslan Bikbulatov, Liberec.
> Repozitář: https://github.com/ruslya007/nase-tv-web · větev **`claude/hlasy-vlastni`** · PR **#8** (neslučovat do `main` bez souhlasu majitele).

## 1. Cíl
Licenčně **úplně čistá knihovna českých hlasů** pro výrobu videí FreeCZTV (Piper, ONNX, offline, trénink na vlastním GPU):

| hlas | mluvčí | použití |
|---|---|---|
| mužský | Ruslan (majitel) | moderátor šachů „Václav“ (`moderatorky/vaclav`) |
| ženský | Taťána (manželka) | moderátorky zpráv |
| mladistvá žena | dcera (17 let – souhlas podepisují rodiče) | moderátorky, mladší pořady |
| starší žena | **zatím neurčeno** – otevřená otázka | pořady pro seniory |

## 2. Licenční zjištění (závazné)
- `cs_CZ-jirka-*` (Piper) má dataset CC0, ale **je doladěný z `en_US-lessac`**. Data lessac (Blizzard 2011/2013) mají
  licenci jen pro výzkum, komerční použití výslovně vyloučeno; komunita Piper to nemá vyřešené (rhasspy/piper#271,
  HF piper-voices diskuse #94). ⇒ **Jirku ani jiné hlasy z lessac nepoužívat jako výchozí bod.**
- Licenčně čistý řetězec:
  1. **Základní český model od nuly** jen z dat **CC0** – Mozilla Common Voice, čeština (ověřit aktuální licenci a verzi
     datasetu při stažení, uložit důkaz do MODEL_CARD).
  2. **Doladění každého hlasu jen z rodinných nahrávek** s podepsaným souhlasem (`SOUHLAS.txt`).
  3. Software: Piper (MIT); espeak-ng jen jako nástroj fonetického přepisu.
  4. Ke každému hlasu `MODEL_CARD.md`: data + licence + odkazy, souhlas (kdo, datum), verze, SHA-256 souborů, parametry tréninku.
- **Prověřit Kasandru** (současný hlas, kasandra-v3, autor Ondřej Šimek, převod ONNX TigreGotico, CC BY 4.0): z jakého
  výchozího modelu vznikla – pokud z lessac/jirka, nahlásit riziko majiteli a navrhnout přechod na vlastní hlasy.
- AI hlas vždy označit (popisek „AI moderátorka a hlas“ ve videu – AI Act čl. 50).

## 3. Co už je hotové (větev `claude/hlasy-vlastni`, složka `vyroba/vlastni-hlasy/`)
- `studio.py` + `studio.html` – místní nahrávací studio (127.0.0.1:8790, bez logů, bez internetu).
  Mluvčí `ruslan` / `tatiana` / `dcera`; WAV 22 050 Hz, 16 bit, mono; kontrola přebuzení a ticha, oříznutí ticha
  (0,15 s okraje); ukládá `nahravky/<mluvci>/<id>.wav` + `metadata.csv` (formát Piper `id|věta`).
  Prohlížeč nahrává bez potlačení šumu/ozvěny/AGC. Zkratky: mezerník, Enter, P, →.
- `korpus.py` → `korpus.txt` – zatím 929 vět (šablony počasí, šachy, teploty, data, pevné věty s ř/ů/ď/ť/ň/ch/dž
  + věty ze zpráv freecztv.online). Cíl 1 500 vět/hlas. Opakované spuštění doplňuje, čísla vět se nemění, pořadí promíchané.
- `NahravaniHlasu.cmd`, `CTIMNE.txt`, `SOUHLAS.txt`, `LICENCE-PLAN.md`, `.gitignore` (nahrávky se necommitují).

## 4. Co zbývá (navržené pořadí)
1. **Kontrola kvality nahrávek** (`kontrola.py`): hlasitost, šum v tichu, ořez, délka vs. počet slov, rychlost řeči,
   přebuzení; report HTML; seznam vět k přenahrání.
2. **Základní model z Common Voice CS (CC0)**: stažení (ruční krok majitele – Mozilla vyžaduje souhlas s podmínkami),
   filtr (hlasy up/down, délka 1–12 s, SNR), převzorkování 22 050 Hz, příprava Piper `preprocess`, trénink vícemluvčího
   modelu **od nuly** (quality medium). Prostředí: **Windows 11 + WSL2 Ubuntu + CUDA**, RTX 4060 Laptop 8 GB, i9-13900HX,
   32 GB RAM. Výslovně: batch size, precision (16-mixed), max_epochs, checkpoint každých N kroků, obnovení po přerušení.
3. **Doladění 4 hlasů** z rodinných nahrávek (od checkpointu z kroku 2), export ONNX + `.onnx.json`, ukázky k poslechu.
4. **Zapojení do výroby** (`main` až po souhlasu):
   - `vyroba/hlasy-moderatorek/hlasy_moderatorek.py` – dnes jeden model Kasandra + profily (tempo, výška) per moderátorka;
     `nastaveni.ini` sekce `[hlasy]`, `[kasandra]`; `KREDIT` text. Rozšířit na **model per moderátor/ka**.
   - `vyroba/portal074-monitor/hlas27.py` – `profily()` (hlasy.json → „moderatorky“), `namluv(text, host, …)`.
   - Moderátor šachů: `portal.py → moderator_sachu()` přepne šachy na `[sachy] moderator = vaclav` v
     `hlasy-moderatorek/nastaveni.ini`, **jen když má hlas v `hlas27.profily()`** a hotový portrét/masku/tvar.json.
   - Kredit ve videu (`rezie29.py`, spodní lišta) a na webu podle MODEL_CARD.
5. Hlas **starší ženy** – až majitel určí mluvčí.

## 5. Pravidla projektu (platí i zde)
- Vždy česky. Bez logů uživatelů. Žádné klíče/tajemství do Gitu ani chatu.
- Výroba = jeden kompletní zip `FreeCZTV-vyroba.zip` (pevný název); experimentální práce ve větvi + PR.
- Pracovat bez mezitestů majitele; každý skript zkontrolovat 2× (senior programátor, pak přísný tester);
  všechny parametry výslovně, nespoléhat na výchozí; cílem je GPU (RTX 4060), emulace smí být pomalá.
- Commit trailer: `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.
- U větší práce nejdřív krátký plán, pak realizace.

## 6. Otevřené otázky pro majitele
1. Kdo namluví **starší ženu**?
2. Mikrofon a místnost pro nahrávání (stejné pro všechny).
3. Licence výsledných hlasů navenek: jen pro FreeCZTV, nebo zveřejnit (např. CC BY 4.0)?

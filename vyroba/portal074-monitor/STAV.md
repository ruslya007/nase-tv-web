# Monitor výroby: formát stavu (verze 1)

Monitor (`monitor.html`) se každou sekundu ptá na `GET stav.json` na stejné adrese, ze které byl otevřen.
Jakákoli výrobna (Python portal.py nebo Rust) ho může obsloužit, když poskytne tyto adresy jen na 127.0.0.1:

| Adresa | Co vrací |
| --- | --- |
| `GET /` | soubor `monitor.html` |
| `GET /stav.json` | stav podle schématu níže, `Cache-Control: no-store` |
| `GET /video/<key>.mp4` | hotové video ze složky `vystup`, s podporou hlavičky `Range` |
| `POST /ted` | probudí výrobnu a spustí cyklus hned |

## Schéma `stav.json`

```json
{
  "ver": 1,
  "worker": "portal 0.7.4",            // název a verze výrobny
  "pid": 1234,
  "start": 1797680000.0,               // unix čas spuštění
  "ts": 1797680123.4,                  // unix čas odpovědi (monitor podle něj počítá odpočty)
  "stav": "pracuje",                   // start | stahuji | pracuje | ceka | chyba
  "dalsi_cyklus": 1797681000.0,        // nebo null
  "aktualni": {                        // nebo null, když se nic nevyrábí
    "key": "f632eaf66cf50736-4317477d5c89",
    "id": "f632eaf66cf50736",
    "title": "…", "c": "domaci", "znaky": 325,
    "zacatek": 1797680100.0,           // začátek výroby této zprávy
    "krok": "render",                  // hlas | render | kontrola
    "krok_zacatek": 1797680112.0,
    "prubeh": {"krok": "render", "i": 120, "n": 728, "delka": 29.1, "pozn": "volitelný text"}
  },
  "fronta": [
    {
      "key": "…", "id": "…", "title": "…", "c": "domaci",
      "ts": 1797671838,                // kdy zpráva přišla do vysílání
      "znaky": 325,
      "stav": "ceka",                  // ceka | zpracovava | hotovo | chyba | preskoceno
      "duvod": null,                   // text u preskoceno a chyba
      "trvani": 38.1, "delka": 29.12, "velikost": 2255025, "cas": 1797680140   // jen u hotovo
    }
  ],
  "log": [[1797680100.2, "Začínám: …"]] // posledních nejvýš 300 řádků
}
```

`key` je `id + "-" + prvních 12 znaků sha256(titulek + "\n" + text)`, stejně jako název souboru ve `vystup`.
Rychlost výroby a odhad do konce fronty si monitor počítá sám z hotových položek (`delka / trvani`, sekundy na znak).

V Rustu stačí stav držet v `Arc<Mutex<Stav>>` se `serde::Serialize` a obsloužit ho přes `axum`. Kroky GPU renderu
zapisují do `prubeh` číslo snímku, případně i dávku NVENC, a monitor se nemusí měnit.
Pro nový krok (například `asr`) stačí přidat dvojici do pole `KROKY` v `monitor.html`.

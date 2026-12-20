# FreeCZTV – produkční architektura 3.0 (návrh)
## Zásady
Jeden projekt, více typů pořadů. Rust je finální renderer, Three.js editor a náhled, SDXL jediný generátor obrazu. Stávající 2.13 pipeline zůstává funkční. Žádné automatické publikování experimentů.
## Vrstvy a odpovědnosti
1. Redakce: zdroje, ověřená fakta, licence, schválený text, opravy a revize.
2. Dramaturgie: typ pořadu, cílová délka, kapitoly, účinkující, záměr každé scény.
3. Scénář: mluvený text, dialogy, akce, obrazové požadavky, zdroje; stabilní ID segmentů.
4. Casting a kontinuita: identita postavy, hlas, kostým, lokace, vztahy a stav mezi epizodami; verze assetů.
5. Zvuk: TTS, dialogy, skutečné časové značky, ruchy, hudba s právy; zvuk určuje časovou osu.
6. Obrazová redakce: relevantní ověřený archiv > schválená ilustrace SDXL > neutrální studio. AI označení; nikdy fiktivní fotografie vydávaná za důkaz.
7. Režie: explicitní záměry segmentů -> záběry, kamery, wall, akce, světlo; ruční override má přednost. production230 je kontrakt prostorové scény.
8. Kompilátor: neměnný manifest assetů, časová osa v celých snímcích, kontrola referencí, capability gate podle rendereru.
9. Výroba: fronta, GPU lease, render, kontrola výstupu, retry pouze bezpečných kroků.
10. Distribuce: čistý web a export, titulky, kredity, schválení, publikace oddělená od renderu.
## Profily
Zprávy: faktická přesnost, krátké studio, kontextový obraz po větách.
Mimořádné: rychlost, důraz, ověřené informace, žádná dramatizace.
Počasí: mapy a data, nikoli generované předpovědi.
Sport: výsledky, tabulky, ověřené záběry, ilustrace označit.
Ekonomika: grafy s jednotkami, zdroji a datem.
Rozhovor: střídání mluvčích, reakční záběry, nepřerušovat větu.
Dokument: kapitoly, archiv, komentář, oddělení rekonstrukcí.
Film/seriál/anime: scénář, kontinuita, casting, prostředí, dialogy, akce, střih; fikce označena.
## Stavový automat
draft -> editorial_approved -> planned -> assets_ready -> audio_ready -> compiled -> rendered -> qc_passed -> release_approved -> published.
failed je samostatný stav s posledním úspěšným checkpointem; oprava vstupu vytváří novou revizi. Publikaci nikdy neodvozuje renderer.
## Kontrakty
Project/Revision -> Segment -> AssetRequest -> AudioTiming -> Shot -> RenderManifest -> QCReport -> Release.
Stabilní ID, SHA256 assetů, verze schématu, původ a licence, relativní cesty, žádné klíče.
Čas v produkčním manifestu: integer frame, fps explicitně; sekundy production230 převádět jednou, bez mezer a překryvů.
## Capability gates
legacy2d: portrét, grafika, zvuk; preview3d: Three.js; spatial_video: až po skutečném ověření Rust renderu; rig/IK až poté. Nepodporovaná akce se nesmí tiše vydávat za splněnou.
## Etapy
2.32 dramaturgický kontrakt a profily; 2.33 kontinuita a asset manifest; 2.34 časová kompilace; 2.35 QC a stavový automat; 2.36 integrace s production230; 2.37 editor; 2.38 technická validace prostorového renderu. Čísla jsou návrh logické větve, nikoli tvrzení o hotových funkcích.

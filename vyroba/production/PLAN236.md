# Příprava výroby 2.32–2.36

Z adresáře vyroba spusťte `python -m unittest test_production236`.
Test obsahuje úplný příklad volání compile_preview. Pro vlastní skript v tomto adresáři přidejte portal074-monitor do PYTHONPATH.

- Vstupem je scéna production230, profil, segmenty a časové úseky zvuku v sekundách. Každý segment odpovídá jednomu úseku se stejným ID, mluvčím a cestou k zvuku. Pauzy zahrňte do úseků. Kamera ze scény má přednost. max_shot je doporučení.
- Cesty v assets jsou relativní s lomítky. Uveďte source a license. Předchozí cast lze předat jako previous pro kontrolu hlasu a obsahu portrétu. Změnu vyřešte redakčně před novou revizí.
- Výstup je samostatný plán s intervaly [start, end) ve snímcích. scene_metadata obsahuje původní doprovodná data, včetně případných časů v sekundách. Pro dnešní Three.js ponechte původní scénu. Plán zatím nemá přehrávač ani video backend.
- Job pouze eviduje stav v paměti. retry odblokuje poslední checkpoint, krok spouští volající. QC přijímá externí výsledky pro oba výstupy. Nekontroluje obsah médií, pravost zdrojů ani oprávnění schvalovatele. published je záznam o samostatné publikaci.

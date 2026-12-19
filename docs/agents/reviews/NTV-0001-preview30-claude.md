# Review NTV-0001 / preview30 — Claude, 2026-12-19

Testovaný commit: evolution 7970fae (během testu přibyl 6127b5c, ten netestován).
Prostředí: Linux bez GPU (llvmpipe), FFmpeg s x264. NVENC zde nelze; výkon na RTX 4060 neověřen.

## Ověřeno lokálně
- Unit testy (16) a demo_visual30.py: OK. Rust build evolution: OK.
- Změna strih.rs (studio.kompozice) je zpětně kompatibilní: bez pole se chová jako main.
- Postup render-preview30.md na skutečné zprávě (Dakar, 10,1 s hlasu, 3 věty, 3 vlastní podklady s ověřenými právy):
  visual_pipeline30 → visual_job30 (bez i s --auto-layout) → render_preview30. Oba rendery hotové:
  h264 1280×720, 50 fps, obraz 10,100 s / zvuk 10,106 s, kodek auto spadl na x264 (očekávané bez GPU).
- --auto-layout: moderátorka vlevo (rect 0,0,560,720) a podklad vpravo funguje, přechod zpět na celé studio také.
- Kredit podkladu a licence v patičce, štítek ILUSTRACE AI u AI obrázku: OK.

## Nálezy (k opravě před integrací)
1. **Nesoulad vět:** planner dělí text článku, ale hlas a strih.json vznikají z mluveného textu
   (hlas27.text_zpravy / hlasy_moderatorek.spoken_text). U Dakaru 2 věty článku proti 3 mluveným →
   „Invalid sentence boundaries“. Vstupem planneru musí být mluvený text, ze kterého vznikl hlas.
2. **Dvojité označení AI:** visual_job30 nastavuje oznaceni_ai=True, takže renderer kreslí svůj kredit
   (credit262 v shaderu) pod overlay panel – v obraze je vidět průsvitný druhý text. Ve strih-režimu
   dávat oznaceni_ai=False (jako rezie29), kredit nese vrstva.
3. **Tmavé plochy:** visual_graphics30 používá tmavě modré pruhy (20,44,72). Od verze 2.12 platí
   pravidlo správce: jen bílomodrá grafika, žádné tmavé tóny, nejvýš střední modrá (#2F5FB3) s bílým
   písmem, panely bílé/světle modré (#EEF4FB) s tmavě modrým textem. Převzít paletu z rezie29.py.
4. **Jméno moderátorky:** v patičce interní ID „tereza“; má být zobrazované jméno („Tereza“) jako v rezie29.
5. **Chybí 1080p a čistý obraz:** experimental30 dělá jen 720p export bez strih.cisty. Main už má
   `<klíč>-web.mp4` (bezpečné zóny přehrávače, viz vyroba/ZACNETE-ZDE.txt, verze 2.12) a webový
   přehrávač ho umí přehrát. Nové kompozice musí dávat obě sady vrstev a respektovat zóny
   (Full HD: nahoře 0–150 px, dole od 950 px; MIMOŘÁDNĚ může krýt 854–950).
6. Párování podkladů jen podle slov: 2 ze 3 vět zůstaly bez podkladu i při 3 dostupných obrázcích
   rubriky. Pro rubrikové ilustrace by měl existovat fallback (obraz28.select).

## Doporučení
Neintegrovat do rezie29/portal, dokud nejsou opraveny body 1–3 a 5. Další krok: adaptér, který vezme
plan28.json + strih.json z produkční cesty a přidá jen kompozice studia, s oběma výstupy (export i čistý obraz).
Bez nasazení, bez změn main.

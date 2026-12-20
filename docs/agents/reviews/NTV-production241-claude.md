# Kontrola FreeCZTV 2.41 (Claude, 2026-12-20)

Kontrolováno: `chatgpt/billboard-231` @ **5b2d6d1** (PR #6). Opravy ve větvi `claude/review-241`.
Platforma: Linux x86-64, 2 jádra CPU, OpenGL **llvmpipe (LLVM 20.1.2)** – softwarové, bez GPU a bez NVENC.
**Windows a RTX 4060 neověřeny.** Main/WEDOS beze změny, média jen lokálně.

## Testy (po opravách)
- cargo build/test scena238 OK, bez varování.
- `NTV_SCENE=cpu|compare|gpu`: test_scene241 + test_spatial238 + test_performance240 – **8/8 OK v každém režimu**.
- test_editor237, test_production236 OK; sady 2.22–2.30 27/27 OK (po opravě testu kamer).

## Nalezené chyby a opravy
1. **P1 režim `gpu` padal bez NVENC** a hlavně: sonda/kodek – opraveno takto: scena238 nejdřív ověří h264_nvenc
   krátkým testem a bez něj použije libx264 (jako ntv-render). Sonda má `stdin(null)` – první verze opravy
   sondu nechala číst rgb rouru moderátorky (rozbitý stream, UnexpectedEof) – podchyceno testem návratu z prostřihu.
2. **P1 mezipaměť snímku fungovala jen v režimu compare** (`cached = Some(cam)` bylo uvnitř compare bloku) →
   v cpu/gpu se renderoval každý snímek i pro statickou kameru. Opraveno; compare porovnává jen nově renderované snímky.
3. **P2 test_scena230 neznal kameru `polocelek`** → CI (test_*230) by selhalo. Test doplněn.

## Skutečný render Tereza (portrét 1254² + maska, hlas Kasandra, 798 snímků, 50 fps)
Scéna: polocelek 0–4 s → front 4–6 → **prostřih bez moderátorky** 6–8 → left 8–12 (**jízda**) → polocelek 12–15.96.
| režim | výstup | čas | snímky/s |
|---|---|---|---|
| compare (OpenGL llvmpipe + CPU reference, libx264) | 1920×1080, 50/1, 798 sn., zvuk 15.975 s | 148.8 s | 5.36 |
| gpu (OpenGL llvmpipe, libx264 – NVENC zde není) | totéž | 38.5 s | 20.7 |
| cpu 2.40 (pro srovnání) | totéž | 108 s | ≈7.4 |
- **Shoda CPU/GPU**: 699 porovnaných snímků, **max MAE 0.176/255**, max peak 96 (jednotlivé pixely na hranách
  billboardu/stolu – rozdílné zaokrouhlení vzorkování NEAREST); pohledem vlasy i hrany stolu shodné.
- **Synchronizace v GPU režimu** (kódovaný klip): **453/453 čitelných snímků posun 0** včetně návratu z prostřihu.
- Polocelek funguje (hlava a ramena nad stolem, vhodná velikost pro zprávy).
- Maska +3 %: u vlasů slabý světlý lem (pozadí portrétu) – na světlém studiu přijatelné, na tmavé stěně by byl vidět.

## Doporučení
- RTX: Test238 → Test241 → Test-221; zapsat ovladač, OpenGL renderer (musí být NVIDIA, ne Intel UHD), FPS, VRAM.
- Výkon GPU režimu: textura portrétu se nahrává každý snímek (TexImage2D) a obraz se čte zpět přes RAM – na RTX
  ověřit; případně TexSubImage2D a PBO pro asynchronní čtení.
- GPU limit 2 panely (stěna + 1 herec) – pro rozhovor 2 herců zvýšit na 4.
- Lem vlasů: místo rozšíření masky odbarvit okrajové pixely na barvu vlasů (premultiplied alpha / dilatace barvy).

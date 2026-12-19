# Visual plan 30 — experiment
Files: vyroba/portal074-monitor/visual_plan30.py and test_visual_plan30.py.
Run from that directory: python -m unittest -v test_visual_plan30
CLI: python visual_plan30.py input.json media output.json
Input: text, duration (seconds), optional cuts (sentence boundaries including zero and duration), assets (file relative to media, description, tags, rights_verified, credit, license).
Output: version, timing, duration, shots with od/do/typ/text/podklad. Output must not exist.
Limitations: lexical matching only; punctuation splitting may misread abbreviations; file existence is not decode validation; rights_verified is an editorial assertion, not independent license verification. Estimated timing is not speech alignment. Tests added but not executed by ChatGPT.
Integration: keep rezie29 unchanged until adapter can preserve special weather/chess/facts templates, studio intervals, clean/export credits and CPU video fallback. Never publish experimental output automatically.
Next: run tests locally, validate actual media with ffprobe, then implement opt-in adapter and compare rendered output with legacy.

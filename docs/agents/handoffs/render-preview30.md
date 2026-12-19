# Local preview 30
Use a separate evolution checkout, never production. Existing renderer binary, FFmpeg/FFprobe, Python 3.11 and Pillow required.
From vyroba/portal074-monitor:
```
python visual_pipeline30.py input.json media report.preview30.json
python visual_job30.py path/to/uloha25.json report.preview30.json media new-preview-dir
python render_preview30.py path/to/ntv-render.exe new-preview-dir/experimental30.json
```
Input JSON contains article (title,text), duration matching WAV, optional cuts, assets with file,description,tags,kind,credit,license,rights_verified. Use actual licensed local assets. Base job paths resolve relative to base job file.
Output: experimental30.mp4, render30.log, render30.probe.json.
Acceptance: inspect log for GPU and NVENC (auto can fall back to x264), check duration, 1280x720, frame rate, audio sync, source credits, AI label and visual transitions. No publication.
Known limits: no actual GPU test yet, no full decoding check, no real sentence alignment unless cuts supplied, still-image GPU only. Preserve legacy production. Do not claim render success until local output inspected.

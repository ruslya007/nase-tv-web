@echo off
chcp 65001 >nul
set PYTHONUTF8=1
rem FreeCZTV 2.54 - tematicka pozadi zprav pres lokalni ComfyUI + SDXL (ComfyUI musi bezet na 127.0.0.1:8188)
cd /d "%~dp0portal074-monitor"
if not exist "..\.venv25\Scripts\python.exe" (echo Nejdriv spustte Start29.cmd, ktery pripravi prostredi.& pause & exit /b 1)
"..\.venv25\Scripts\python.exe" pozadi_sdxl.py %*
if exist "media\temata\nahled.html" start "" "media\temata\nahled.html"
pause

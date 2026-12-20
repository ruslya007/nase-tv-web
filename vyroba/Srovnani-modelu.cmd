@echo off
rem FreeCZTV Visual AI 0.4.14 – srovnání SDXL / SDXL Lightning / FLUX schnell na stejných promptech a seedech. Nic se nepublikuje ani neschvaluje.
setlocal
cd /d "%~dp0"
chcp 65001 >nul
set "PYTHONUTF8=1"
set "PY=%~dp0portal074-monitor\.venv30\Scripts\python.exe"
if not exist "%PY%" (echo Nejdriv jednou spustte Test-visual-ai.cmd (vytvori Python prostredi). & pause & exit /b 1)
set "O=%~dp0test-visual-ai\srovnani"
if exist "%O%" rmdir /s /q "%O%"
mkdir "%O%"
set "LOG=%O%\vysledek-srovnani.txt"
echo FreeCZTV srovnani modelu - %DATE% %TIME% > "%LOG%"
nvidia-smi --query-gpu=name,driver_version,memory.total --format=csv,noheader >> "%LOG%" 2>&1
cd ntv-visual-ai
"%PY%" -m unittest discover >> "%LOG%" 2>&1 || (echo Testy selhaly, viz %LOG% & pause & exit /b 1)
echo Generuji 10 ilustraci pro kazdy model (SDXL ~3 min, Lightning ~1 min, FLUX ~3 min)...
"%PY%" srovnani.py "%O%" --na-rubriku 2 --seed 4060 >> "%LOG%" 2>&1
type "%O%\srovnani.txt"
type "%O%\srovnani.txt" >> "%LOG%"
echo.
echo Poslete prosim test-visual-ai\srovnani\vysledek-srovnani.txt a srovnani.json
start "" "%O%\srovnani.html"
pause

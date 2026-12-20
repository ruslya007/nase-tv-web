@echo off
rem FreeCZTV Visual AI 0.4.10 - skutečný test SDXL (lokální ComfyUI) + předání GPU rendereru. Nic se nepublikuje.
rem Před spuštěním: ComfyUI běží (run_nvidia_gpu.bat) a model je v ComfyUI\models\checkpoints. Viz ntv-visual-ai\NAVOD-SDXL.txt
setlocal
cd /d "%~dp0"
chcp 65001 >nul
set "PATH=%USERPROFILE%\.cargo\bin;%LOCALAPPDATA%\Microsoft\WinGet\Links;%SystemRoot%\System32;%PATH%"
for /d %%G in ("%LOCALAPPDATA%\Microsoft\WinGet\Packages\Gyan.FFmpeg*") do for /d %%H in ("%%G\ffmpeg*") do call set "PATH=%%H\bin;%%PATH%%"
set "CMAKE_POLICY_VERSION_MINIMUM=3.5"
set "PYTHONUTF8=1"
set "CKPT=%~1"
if "%CKPT%"=="" set "CKPT=sd_xl_base_1.0.safetensors"
set "O=%~dp0test-visual-ai"
if not exist "%O%" mkdir "%O%"
set "LOG=%O%\vysledek-visual-ai.txt"
echo FreeCZTV Visual AI 0.4.10 test - %DATE% %TIME% > "%LOG%"
nvidia-smi --query-gpu=name,driver_version,memory.total,memory.used --format=csv,noheader >> "%LOG%" 2>&1
echo [1/5] Preklad rendereru...
cd ntv-render
cargo build --locked --release --features portable --bin ntv-render >> "%LOG%" 2>&1 || goto chyba
cd ..\portal074-monitor
echo [2/5] Python a testy...
if not exist ".venv30\Scripts\python.exe" py -3.12 -m venv .venv30
if not exist ".venv30\Scripts\python.exe" py -3 -m venv .venv30
set "PY=%~dp0portal074-monitor\.venv30\Scripts\python.exe"
"%PY%" -m pip install -q pillow >> "%LOG%" 2>&1 || goto chyba
"%PY%" -m unittest discover -p "test_visual*30.py" >> "%LOG%" 2>&1 || goto chyba
cd ..\ntv-visual-ai
"%PY%" -m unittest discover >> "%LOG%" 2>&1 || goto chyba
echo [3/5] Je ComfyUI spustene a je v nem model?
"%PY%" -c "import comfy_local as c,sys;a=c.request('/object_info/CheckpointLoaderSimple')['CheckpointLoaderSimple']['input']['required']['ckpt_name'][0];print('Modely v ComfyUI:',a);sys.exit(0 if sys.argv[1] in a else 3)" "%CKPT%" >> "%LOG%" 2>&1
if errorlevel 1 (echo ComfyUI nebezi na 127.0.0.1:8188 nebo chybi model %CKPT%. Viz NAVOD-SDXL.txt & goto chyba)
echo [4/5] Generovani SDXL: sport, ekonomika, region, zdravi, kultura (2 obrazky na rubriku)...
if exist "%O%\sdxl" rmdir /s /q "%O%\sdxl"
"%PY%" bench_sdxl.py "%CKPT%" "%O%\sdxl" --na-rubriku 2 >> "%LOG%" 2>&1 || goto chyba
type "%O%\sdxl\bench.txt"
if exist "..\hlasy-moderatorek\nastaveni.ini" (echo Synchronizace se Studiem... & "%PY%" studio_sync.py "%O%\sdxl\archiv" >> "%LOG%" 2>&1)
echo [5/5] Predani GPU rendereru (stejny zamek vyroba.lock, model uvolnen)...
echo VRAM pred renderem: >> "%LOG%"
nvidia-smi --query-gpu=memory.used --format=csv,noheader >> "%LOG%" 2>&1
cd ..\portal074-monitor
set "T=%~dp0test-preview30"
if exist "%T%\vystup" rmdir /s /q "%T%\vystup"
if exist "%T%\zprava.preview30.json" del "%T%\zprava.preview30.json"
"%PY%" visual_pipeline30.py "%T%\vstup.json" media "%T%\zprava.preview30.json" --strih-cuts "%T%\strih.json" >> "%LOG%" 2>&1 || goto chyba
"%PY%" visual_job30.py "%T%\uloha25.json" "%T%\zprava.preview30.json" media "%T%\vystup" --auto-layout >> "%LOG%" 2>&1 || goto chyba
"%PY%" ..\ntv-visual-ai\gpu_lease.py --lock vyroba.lock --timeout 600 -- "%PY%" render_preview30.py "%~dp0ntv-render\target\release\ntv-render.exe" "%T%\vystup\experimental30.json" >> "%LOG%" 2>&1 || goto chyba
type "%T%\vystup\render30.log" >> "%LOG%" 2>nul
echo.
echo ===== Souhrn =====
type "%O%\sdxl\bench.txt"
findstr /C:"GPU:" /C:"Kodek" /C:"Hotovo:" "%LOG%"
echo.
echo Poslete prosim test-visual-ai\vysledek-visual-ai.txt a test-visual-ai\sdxl\bench.json
echo Ilustrace ke schvaleni: test-visual-ai\sdxl\ke-schvaleni.html (nic neni schvalene)
start "" "%O%\sdxl\ke-schvaleni.html"
pause
exit /b 0
:chyba
echo Neco selhalo. Poslete prosim test-visual-ai\vysledek-visual-ai.txt
pause
exit /b 1

@echo off
rem FreeCZTV 2.21 - kontrolni render na RTX: 4 moderatorky x 3 scenare, 1920x1080 50 fps, export + cisty obraz. Nic se nepublikuje.
setlocal
cd /d "%~dp0"
chcp 65001 >nul
set "PATH=%USERPROFILE%\.cargo\bin;%LOCALAPPDATA%\Microsoft\WinGet\Links;%SystemRoot%\System32;%PATH%"
for /d %%G in ("%LOCALAPPDATA%\Microsoft\WinGet\Packages\Gyan.FFmpeg*") do for /d %%H in ("%%G\ffmpeg*") do call set "PATH=%%H\bin;%%PATH%%"
set "PYTHONUTF8=1"
set "CMAKE_POLICY_VERSION_MINIMUM=3.5"
if not exist "test221" mkdir test221
set "LOG=%~dp0test221\vysledek221.txt"
echo FreeCZTV 2.21 test - %DATE% %TIME% > "%LOG%"
nvidia-smi --query-gpu=name,driver_version,memory.total --format=csv,noheader >> "%LOG%" 2>&1
if not exist "portal074-monitor\.venv25\Scripts\python.exe" (echo Nejdriv jednou spustte Start29.cmd. & pause & exit /b 1)
echo [1/3] Preklad rendereru a prototypu kamer...
cd ntv-render
cargo build --locked --release --features portable --bins >> "%LOG%" 2>&1 || goto chyba
cargo test --locked --release --features portable --bins >> "%LOG%" 2>&1 || goto chyba
cd ..\portal074-monitor
echo [2/3] Testy rezie a portretu...
".venv25\Scripts\python.exe" -m unittest test_director221 >> "%LOG%" 2>&1 || goto chyba
cd ..\moderatorky
"..\portal074-monitor\.venv25\Scripts\python.exe" -m unittest test_rozsir_portrety >> "%LOG%" 2>&1 || goto chyba
cd ..\portal074-monitor
echo [3/3] Render 12 poradu 1920x1080 50 fps (asi 3 minuty)...
".venv25\Scripts\python.exe" test221.py >> "%LOG%" 2>&1 || goto chyba
cd ..
findstr /C:"Hotovo" /C:"VRAM" "%LOG%"
echo.
echo Poslete prosim test221\vysledek221.txt a test221\vysledky221.json
start "" "%~dp0test221"
pause
exit /b 0
:chyba
echo Neco selhalo. Poslete prosim test221\vysledek221.txt
pause
exit /b 1

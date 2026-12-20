@echo off
setlocal
cd /d "%~dp0"
chcp 65001 >nul
set "PATH=%USERPROFILE%\.cargo\bin;%LOCALAPPDATA%\Microsoft\WinGet\Links;%SystemRoot%\System32;%PATH%"
for /d %%G in ("%LOCALAPPDATA%\Microsoft\WinGet\Packages\Gyan.FFmpeg*") do for /d %%H in ("%%G\ffmpeg*") do call set "PATH=%%H\bin;%%PATH%%"
set "NTV_VIDEO_KEY="
set "NTV_RENDER="
rem velikost moderatorky v okne studia (1.0 = cela vyska okna, 0.65 = mensi postava)
set "NTV_MERITKO=0.75"
set "NTV_SKLADBA=stala"
set "CMAKE_POLICY_VERSION_MINIMUM=3.5"
set "PYTHONUTF8=1"
set "LOG=%~dp0portal074-monitor\vysledek29.txt"
echo FreeCZTV 2.9 - %DATE% %TIME% > "%LOG%"
echo Slozka vyroby: %~dp0>> "%LOG%"
if exist "%~dp0VERZE.txt" type "%~dp0VERZE.txt" >> "%LOG%"
set "PEVNA="
if exist "%LOCALAPPDATA%\FreeCZTV\slozka.txt" set /p PEVNA=<"%LOCALAPPDATA%\FreeCZTV\slozka.txt"
if defined PEVNA if /i not "%PEVNA%\"=="%~dp0" (echo. & echo POZOR: spoustite vyrobu z %~dp0, ale nainstalovana je v %PEVNA%. & echo Pouzijte zastupce "FreeCZTV vyroba" na plose. & echo.)
nvidia-smi --query-gpu=name,driver_version --format=csv,noheader >> "%LOG%" 2>&1
ffmpeg -hide_banner -version 2>nul | findstr /b "ffmpeg version" >> "%LOG%"
ffmpeg -version >nul || goto chyba
ffprobe -version >nul || goto chyba
ffmpeg -hide_banner -filters 2>nul | findstr /i rubberband >nul || goto chyba
if not exist "hlasy-moderatorek\hlasy\kasandra-v3.onnx" (echo Instaluji hlasy moderatorek... & powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0hlasy-moderatorek\instalace_hlasu.ps1")
if not exist "hlasy-moderatorek\hlasy\kasandra-v3.onnx" (echo Chybi model hlasu Kasandra. & goto chyba)
cd ntv-render
cargo build --locked --release --features portable >> "%LOG%" 2>&1 || goto chyba
cd ..\portal074-monitor
if not exist ".venv25\Scripts\python.exe" py -3.12 -m venv .venv25
if not exist ".venv25\Scripts\python.exe" goto chyba
if not exist ".venv25\ready210" (
 ".venv25\Scripts\python.exe" -m pip install -r requirements25.txt || goto chyba
 echo OK > .venv25\ready210
)
echo.
echo 1  Slunovrat a Dakar - ukazky 16x9
echo 2  Mistni vyroba ze seznamu FreeCZTV s monitorem
echo 3  Pocasi, sachy a sport
echo 4  Archiv a kontrola zdroju
echo 5  Hlasy A/B - porovnani vysky hlasu moderatorek
echo 6  Skutecna data: pocasi Liberec (Open-Meteo) a sachova uloha dne (Lichess)
echo 7  Vyroba ze seznamu FreeCZTV + nahrani videi na web freecztv.online
choice /c 1234567 /n /m "Volba 1 az 7 "
if errorlevel 7 goto webvideo
if errorlevel 6 goto data
if errorlevel 5 goto hlasy
if errorlevel 4 goto archiv
if errorlevel 3 goto skola
if errorlevel 2 goto portal
".venv25\Scripts\python.exe" portal.py --demo --bez-prohlizece || goto chyba
call :souhrn
start "" "%CD%\vystup"
exit /b 0
:skola
".venv25\Scripts\python.exe" portal.py --demo --skola --bez-prohlizece || goto chyba
call :souhrn
start "" "%CD%\vystup"
exit /b 0
:data
".venv25\Scripts\python.exe" portal.py --data --bez-prohlizece || goto chyba
call :souhrn
start "" "%CD%\vystup"
exit /b 0
:hlasy
".venv25\Scripts\python.exe" hlasy_ab.py >> "%LOG%" 2>&1 || goto chyba
start "" "%CD%\ab\index.html"
exit /b 0
:archiv
".venv25\Scripts\python.exe" portal.py --archiv || goto chyba
exit /b 0
:webvideo
if not exist "..\hlasy-moderatorek\nastaveni.ini" (echo Chybi hlasy-moderatorek\nastaveni.ini s klicem vyrobny. & goto chyba)
".venv25\Scripts\python.exe" portal.py --web-video --vse || goto chyba
exit /b 0
:portal
".venv25\Scripts\python.exe" portal.py || goto chyba
exit /b 0
:souhrn
echo.
echo ===== Souhrn (celý výpis: portal074-monitor\vysledek29.txt) =====
findstr /C:"GPU:" /C:"NVENC" /C:"Kodek:" /C:"Střih" /C:"Hotovo" "%LOG%"
pause
exit /b 0
:chyba
echo Výpis je v portal074-monitor\vysledek29.txt - pošlete ho.
echo Chyba. Zkontrolujte vypis, Rust MSVC, CMake, FFmpeg, Python 3.12 a model hlasu.
pause
exit /b 1

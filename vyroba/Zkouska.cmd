@echo off
chcp 65001 >nul
set "PATH=%USERPROFILE%\.cargo\bin;%LOCALAPPDATA%\Microsoft\WinGet\Links;%SystemRoot%\System32;%PATH%"
for /d %%G in ("%LOCALAPPDATA%\Microsoft\WinGet\Packages\Gyan.FFmpeg*") do for /d %%H in ("%%G\ffmpeg*") do call set "PATH=%%H\bin;%%PATH%%"
set "CMAKE_POLICY_VERSION_MINIMUM=3.5"
set "LOG=%~dp0vysledek.txt"
echo Naše TV – zkouška ntv-render 2.2 (oči) > "%LOG%"
echo %DATE% %TIME% >> "%LOG%"
echo Sestavuji program (poprvé to trvá pár minut)...
cd /d "%~dp0ntv-render"
cargo build --release --features portable >> "%LOG%" 2>&1 || goto chyba
echo Renderuji ukázku...
cd /d "%~dp0test"
"..\ntv-render\target\release\ntv-render.exe" uloha.json >> "%LOG%" 2>&1 || goto chyba
echo Renderuji zpomalený detail mrknutí...
"..\ntv-render\target\release\ntv-render.exe" uloha_detail.json >> "%LOG%" 2>&1 || goto chyba
echo.
echo ===== Výsledek (uloženo do vysledek.txt) =====
findstr /C:"GPU:" /C:"NVENC" /C:"Kodek:" /C:"Hotovo:" "%LOG%"
start "" tereza-22.mp4
pause
exit /b
:chyba
echo.
echo Něco selhalo. Pošlete mi soubor vysledek.txt (je ve složce vyroba).
powershell -NoProfile -Command "Get-Content -Tail 25 -Encoding UTF8 \"%LOG%\""
pause

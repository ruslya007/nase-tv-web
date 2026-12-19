@echo off
chcp 65001 >nul
set "PATH=%USERPROFILE%\.cargo\bin;%LOCALAPPDATA%\Microsoft\WinGet\Links;%SystemRoot%\System32;%PATH%"
for /d %%G in ("%LOCALAPPDATA%\Microsoft\WinGet\Packages\Gyan.FFmpeg*") do for /d %%H in ("%%G\ffmpeg*") do call set "PATH=%%H\bin;%%PATH%%"
cd /d "%~dp0ntv-render"
cargo build --release --features portable || goto chyba
cd /d "%~dp0test"
"..\ntv-render\target\release\ntv-render.exe" uloha.json || goto chyba
start "" tereza-21.mp4
pause
exit /b
:chyba
echo Neco selhalo - poslete mi posledni radky vypisu.
pause

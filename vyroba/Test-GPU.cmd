@echo off
setlocal
cd /d "%~dp0"
chcp 65001 >nul
set "PATH=%USERPROFILE%\.cargo\bin;%LOCALAPPDATA%\Microsoft\WinGet\Links;%SystemRoot%\System32;%PATH%"
for /d %%G in ("%LOCALAPPDATA%\Microsoft\WinGet\Packages\Gyan.FFmpeg*") do for /d %%H in ("%%G\ffmpeg*") do call set "PATH=%%H\bin;%%PATH%%"
set "NTV_VIDEO_KEY="
set "NTV_RENDER="
set "CMAKE_POLICY_VERSION_MINIMUM=3.5"
set "PYTHONUTF8=1"
set "LOG=%~dp0GPU26.txt"
echo FreeCZTV 2.6 - lokalni test > "%LOG%"
nvidia-smi --query-gpu=name,driver_version --format=csv >> "%LOG%" 2>&1
cd /d "%~dp0ntv-render"
echo Sestavuji renderer. Prvni sestaveni muze trvat nekolik minut.
cargo build --locked --release --features portable >> "%LOG%" 2>&1 || goto buildfail
cd /d "%~dp0test"
echo Testuji OpenGL...
"..\ntv-render\target\release\ntv-render.exe" gpu26.json --snimky 0.72 >> "%LOG%" 2>&1 || goto glfail
findstr /i /c:"GPU:" "%LOG%" | findstr /i /c:"RTX 4060" >nul
if errorlevel 1 (echo OpenGL funguje, RTX 4060 nepotvrzena >> "%LOG%") else (echo OpenGL RTX 4060 OK >> "%LOG%")
goto nv
:buildfail
echo Sestaveni selhalo >> "%LOG%"
goto nv
:glfail
echo OpenGL test selhal >> "%LOG%"
:nv
echo Testuji NVENC...
ffmpeg.exe -hide_banner -loglevel error -f lavfi -i "color=c=gray:s=1920x1080:r=50:d=1" -pix_fmt yuv420p -c:v h264_nvenc -preset p7 -tune hq -rc vbr -cq 20 -b:v 0 -spatial-aq 1 -temporal-aq 1 -bf 3 -f null - >> "%LOG%" 2>&1
if errorlevel 1 (echo NVENC test selhal >> "%LOG%") else (echo NVENC H264 1080p50 OK >> "%LOG%")
ffmpeg.exe -hide_banner -loglevel error -f lavfi -i "sine=frequency=220:duration=1" -af "rubberband=pitch=0.92:formant=preserved:pitchq=quality" -f null - >> "%LOG%" 2>&1
if errorlevel 1 (echo Rubberband test selhal >> "%LOG%") else (echo Rubberband OK >> "%LOG%")
type "%LOG%"
echo Vysledek je v "%LOG%"
pause

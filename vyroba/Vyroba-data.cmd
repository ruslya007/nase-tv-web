@echo off
rem FreeCZTV - výroba skutečných dat bez obsluhy (spouští ji Plánovač úloh, viz Naplanovat-data.cmd).
rem Jen místní výroba do portal074-monitor\vystup, nic se nepublikuje. Výpis: portal074-monitor\vysledek-data.txt
setlocal
cd /d "%~dp0"
chcp 65001 >nul
set "PATH=%USERPROFILE%\.cargo\bin;%LOCALAPPDATA%\Microsoft\WinGet\Links;%SystemRoot%\System32;%PATH%"
for /d %%G in ("%LOCALAPPDATA%\Microsoft\WinGet\Packages\Gyan.FFmpeg*") do for /d %%H in ("%%G\ffmpeg*") do call set "PATH=%%H\bin;%%PATH%%"
set "PYTHONUTF8=1"
set "NTV_MONITOR_PORT=8771"
set "LOG=%~dp0portal074-monitor\vysledek-data.txt"
echo ===== %DATE% %TIME% >> "%LOG%"
if not exist "portal074-monitor\.venv25\Scripts\python.exe" (echo Nejprve jednou spustte Start29.cmd. >> "%LOG%" & exit /b 1)
if not exist "ntv-render\target\release\ntv-render.exe" (echo Chybi ntv-render - spustte Start29.cmd. >> "%LOG%" & exit /b 1)
if not exist "portal074-monitor\.venv25\ready210" (echo Chybi knihovny 2.10 - spustte jednou Start29.cmd. >> "%LOG%" & exit /b 1)
cd portal074-monitor
".venv25\Scripts\python.exe" portal.py --data --bez-prohlizece >> "%LOG%" 2>&1
exit /b %ERRORLEVEL%

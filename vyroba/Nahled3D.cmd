@echo off
rem FreeCZTV 2.30b – lokalni nahled 3D studia (three.js). Nic se nepublikuje.
rem Volitelne: Nahled3D.cmd  = vytvori scenu z posledni rezie (rezie222.json), jinak ukazkova demo230.json
setlocal
cd /d "%~dp0"
chcp 65001 >nul
set "PYTHONUTF8=1"
chcp 65001 >nul
set "PY=%~dp0portal074-monitor\.venv25\Scripts\python.exe"
if not exist "%PY%" set "PY=python"
if not exist "nahled3d\node_modules\three\build\three.module.js" (
  where npm >nul 2>&1 || (echo Chybi Node.js ^(npm^). Nainstalujte: winget install OpenJS.NodeJS.LTS & pause & exit /b 1)
  pushd nahled3d & call npm ci --no-audit --no-fund & popd
)
if exist "portal074-monitor\rezie222.json" (pushd portal074-monitor & "%PY%" scena230.py rezie222.json & popd)
start "" http://127.0.0.1:8230/nahled3d/
"%PY%" -m http.server 8230 --bind 127.0.0.1

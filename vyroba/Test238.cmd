@echo off
setlocal
cd /d "%~dp0"
chcp 65001 >nul
set "PYTHONUTF8=1"
set "NTV_RENDER=%CD%\production\render242.json"
cargo test --manifest-path ntv-render\Cargo.toml --release --features portable --bin scena238
if errorlevel 1 goto failed
cargo build --manifest-path ntv-render\Cargo.toml --release --features portable --bin scena238
if errorlevel 1 goto failed
set "SCENA238=%CD%\ntv-render\target\release\scena238.exe"
set "NTV_SCENE=cpu"
"portal074-monitor\.venv25\Scripts\python.exe" -m unittest -v test_editor237 test_production236 test_spatial238 test_performance240 test_scene241
if errorlevel 1 goto failed
echo OK
pause
exit /b 0
:failed
echo Test failed
pause
exit /b 1

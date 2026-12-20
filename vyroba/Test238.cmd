@echo off
setlocal
cd /d "%~dp0"
cargo test --manifest-path ntv-render\Cargo.toml --release --features portable --bin scena238
if errorlevel 1 goto failed
cargo build --manifest-path ntv-render\Cargo.toml --release --features portable --bin scena238
if errorlevel 1 goto failed
set "SCENA238=%CD%\ntv-render\target\release\scena238.exe"
python -m unittest -v test_editor237 test_production236 test_spatial238 test_performance240
if errorlevel 1 goto failed
echo OK
pause
exit /b 0
:failed
echo Test failed
pause
exit /b 1

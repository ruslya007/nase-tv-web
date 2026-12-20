@echo off
rem FreeCZTV 0.4.15 – večerní dávka ilustrací SDXL (ComfyUI musí běžet). Lze naplánovat v Plánovači úloh, např. denně 21:30.
setlocal
cd /d "%~dp0ntv-visual-ai"
chcp 65001 >nul
set "PYTHONUTF8=1"
set "PY=%~dp0portal074-monitor\.venv30\Scripts\python.exe"
set "COMFY=%~1"
if "%COMFY%"=="" set "COMFY=D:\ComfyUI\ComfyUI_windows_portable\ComfyUI\output"
"%PY%" vecerni_davka.py --comfy-vystup "%COMFY%" --limit 10 >> "%~dp0ilustrace-vecer.log" 2>&1
type "%~dp0ilustrace-vecer.log" | more +0

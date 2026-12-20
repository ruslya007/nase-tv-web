@echo off
chcp 65001 >nul
set PYTHONUTF8=1
rem FreeCZTV 2.61 - moderator sachu: 1) bez parametru 4 varianty (ComfyUI SDXL), 2) --vyber N, 3) --kalibrace
cd /d "%~dp0moderatorky"
"..\portal074-monitor\.venv25\Scripts\python.exe" novy_moderator.py %*
pause

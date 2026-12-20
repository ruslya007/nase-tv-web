@echo off
rem FreeCZTV 2.37 - editor scenare a kamer (pouziva Python prostredi vyroby)
cd /d "%~dp0"
chcp 65001 >nul
set "PYTHONUTF8=1"
set "PY=%~dp0portal074-monitor\.venv25\Scripts\python.exe"
if not exist "%PY%" (echo Nejdriv jednou spustte Start29.cmd ^(vytvori Python prostredi^). & pause & exit /b 1)
"%PY%" editor237.py
if errorlevel 1 pause

@echo off
rem FreeCZTV - prepis zprav vlastnimi slovy mistni AI (2.71). Nejdriv spustte LM Studio nebo Ollamu s modelem.
rem Prepis.cmd = bezi stale, Prepis.cmd ukazka = jen vyzkousi model, na web nic neposila.
setlocal
cd /d "%~dp0"
chcp 65001 >nul
title FreeCZTV - prepis zprav
set "PYTHONUTF8=1"
set "PY=%~dp0portal074-monitor\.venv25\Scripts\python.exe"
if not exist "%PY%" set "PY=%~dp0hlasy-moderatorek\.venv\Scripts\python.exe"
if not exist "%PY%" (echo Chybi Python vyrobny - spustte jednou Start29.cmd. & pause & exit /b 1)
if /i "%~1"=="ukazka" ("%PY%" prepis\prepis.py --ukazka & pause & exit /b)
"%PY%" prepis\prepis.py --smycka
pause

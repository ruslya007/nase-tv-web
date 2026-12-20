@echo off
chcp 65001 >nul
set PYTHONUTF8=1
rem FreeCZTV - domaci nahravaci studio vlastnich hlasu (jen tento pocitac, bez internetu)
cd /d "%~dp0"
set "PY=..\.venv25\Scripts\python.exe"
if not exist "%PY%" set "PY=py -3"
if not exist korpus.txt %PY% korpus.py
%PY% studio.py
pause

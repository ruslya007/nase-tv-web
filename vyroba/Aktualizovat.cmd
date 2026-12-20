@echo off
rem FreeCZTV – aktualizace vyroby z GitHubu do teze slozky. Pred spustenim zavrete okno vyroby.
setlocal
chcp 65001 >nul
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0aktualizace.ps1"
if errorlevel 1 (echo. & echo Aktualizace se nepovedla - viz hlaseni vyse.)
pause

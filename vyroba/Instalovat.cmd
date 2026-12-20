@echo off
rem FreeCZTV – instalace vyroby do jedne pevne slozky (D:\FreeCZTV\vyroba, bez disku D: C:\FreeCZTV\vyroba).
rem Spustte z rozbaleneho zipu. Klic vyrobny, hlasy, masky a vystupy v cilove slozce zustanou.
setlocal
chcp 65001 >nul
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0instalace.ps1" -Zdroj "%~dp0."
if errorlevel 1 (echo. & echo Instalace se nepovedla - viz hlaseni vyse.)
pause

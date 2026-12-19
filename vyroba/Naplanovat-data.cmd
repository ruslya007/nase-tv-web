@echo off
rem Zapne nebo vypne denní výrobu dat (počasí a šachová úloha) v 6:30 a 15:00. Běží pod vaším účtem, když jste přihlášen.
setlocal
chcp 65001 >nul
schtasks /Query /TN "FreeCZTV\Data rano" >nul 2>&1
if not errorlevel 1 goto vypnout
schtasks /Create /TN "FreeCZTV\Data rano" /TR "\"%~dp0Vyroba-data.cmd\"" /SC DAILY /ST 06:30 /F || goto chyba
schtasks /Create /TN "FreeCZTV\Data odpoledne" /TR "\"%~dp0Vyroba-data.cmd\"" /SC DAILY /ST 15:00 /F || goto chyba
echo.
echo Zapnuto: kazdy den 6:30 a 15:00 (Plánovač úloh, slozka FreeCZTV).
echo Videa: %~dp0portal074-monitor\vystup   Vypis: portal074-monitor\vysledek-data.txt
echo Opetovnym spustenim tohoto souboru planovani vypnete.
pause
exit /b 0
:vypnout
schtasks /Delete /TN "FreeCZTV\Data rano" /F >nul 2>&1
schtasks /Delete /TN "FreeCZTV\Data odpoledne" /F >nul 2>&1
echo.
echo Planovana vyroba dat vypnuta.
pause
exit /b 0
:chyba
echo Nepodarilo se vytvorit ulohu v Planovaci uloh.
pause
exit /b 1

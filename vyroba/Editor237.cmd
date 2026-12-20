@echo off
cd /d "%~dp0"
python editor237.py
if errorlevel 1 pause

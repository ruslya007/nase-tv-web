@echo off
setlocal
cd /d "%~dp0"
if not exist node_modules\three\build\three.module.js (
  call npm install --ignore-scripts --no-audit --no-fund
  if errorlevel 1 goto failed
)
python -c "from http.server import ThreadingHTTPServer,SimpleHTTPRequestHandler; import webbrowser; s=ThreadingHTTPServer(('127.0.0.1',0),SimpleHTTPRequestHandler); url='http://127.0.0.1:'+str(s.server_port)+'/humanoit.html'; print(url,flush=True); webbrowser.open(url); s.serve_forever()"
if not errorlevel 1 exit /b 0
:failed
echo Zkontrolujte instalaci Python 3 a Node.js s npm.
pause
exit /b 1

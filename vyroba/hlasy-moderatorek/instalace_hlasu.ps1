# Naše TV – instalace hlasů moderátorek (doplněk domácí výrobny). Spouští se přes INSTALOVAT-HLASY.bat.
$ErrorActionPreference = "Stop"
$D = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $D
function Krok($t) { Write-Host ""; Write-Host "== $t" -ForegroundColor Cyan }
if (-not (Test-Path "nastaveni.ini")) { Write-Host "Ve složce chybí nastaveni.ini domácí výrobny (adresa a klíč). Zkopírujte obsah tohoto balíčku do složky výrobny." -ForegroundColor Yellow }
Krok "1/4 Python a virtuální prostředí"
if (-not (Test-Path ".venv\Scripts\python.exe")) {
  $py = $null
  try { & py -3.12 --version *> $null; if ($LASTEXITCODE -eq 0) { $py = "py -3.12" } } catch {}
  $cand = Join-Path $env:LOCALAPPDATA "Programs\Python\Python312\python.exe"
  if (-not $py -and (Test-Path $cand)) { $py = "`"$cand`"" }
  if (-not $py) { winget install -e --id Python.Python.3.12 --scope user --accept-package-agreements --accept-source-agreements; $py = "`"$cand`"" }
  cmd /c "$py -m venv .venv"; if ($LASTEXITCODE) { throw "venv selhalo" }
}
$P = Join-Path $D ".venv\Scripts\python.exe"
Krok "2/4 Knihovny (ONNX Runtime, Piper fonetizace, MP3)"
& $P -m pip install --quiet onnx onnxruntime piper-tts lameenc numpy
if ($LASTEXITCODE) { throw "instalace knihoven selhala" }
Krok "3/4 Ukázky hlasů (složka ukazky)"
& $P hlasy_moderatorek.py --ukazka
if ($LASTEXITCODE) { throw "ukázka selhala – podívejte se do hlasy_moderatorek.log" }
Krok "4/4 Automatické spouštění každých 10 minut"
$W = Join-Path $D ".venv\Scripts\pythonw.exe"; $S = Join-Path $D "hlasy_moderatorek.py"
schtasks /Create /F /SC MINUTE /MO 10 /TN "Nase TV hlasy moderatorek" /TR "`"$W`" `"$S`"" | Out-Null
Write-Host ""; Write-Host "Hotovo. Hlasy moderátorek se namlouvají samy každých 10 minut (Plánovač úloh: 'Nase TV hlasy moderatorek')." -ForegroundColor Green
Write-Host "Záznam práce: hlasy_moderatorek.log. Vypnutí: VYPNOUT-HLASY.bat"

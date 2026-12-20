# FreeCZTV - instalace a aktualizace výroby do JEDNÉ pevné složky (2.52)
# Všechny cesty jsou výslovné; zvolená složka se pamatuje v %LOCALAPPDATA%\FreeCZTV\slozka.txt.
param(
  [Parameter(Mandatory=$true)][string]$Zdroj,   # složka s novou verzí (obsahuje Start29.cmd)
  [string]$Cil = ""                             # volitelně jiná cílová složka (jen při první instalaci)
)
$ErrorActionPreference = "Stop"
[Console]::OutputEncoding = [Text.Encoding]::UTF8
function Krok($t) { Write-Host ""; Write-Host "== $t" -ForegroundColor Cyan }

$Zdroj = (Resolve-Path -LiteralPath $Zdroj).Path.TrimEnd('\')
if (-not (Test-Path -LiteralPath (Join-Path $Zdroj "Start29.cmd"))) { throw "Ve zdroji $Zdroj chybí Start29.cmd - to není složka výroby." }

$Pamet = Join-Path $env:LOCALAPPDATA "FreeCZTV\slozka.txt"
if ($Cil -eq "") {
  if (Test-Path -LiteralPath $Pamet) { $Cil = (Get-Content -LiteralPath $Pamet -Encoding UTF8 -TotalCount 1).Trim() }
  elseif (Test-Path -LiteralPath "D:\") { $Cil = "D:\FreeCZTV\vyroba" }
  else { $Cil = "C:\FreeCZTV\vyroba" }
}
$Cil = $Cil.TrimEnd('\')
$Stejna = ($Cil -ieq $Zdroj)   # zip rozbalený přímo do složky výroby: nic se nekopíruje, jen zástupci a paměť složky
Krok "Cílová složka výroby: $Cil"

# běžící výroba (monitor na portu 8770) - nepřepisovat soubory pod rukama
$bezi = Get-NetTCPConnection -LocalAddress 127.0.0.1 -LocalPort 8770 -State Listen -ErrorAction SilentlyContinue
if ($bezi) { throw "Výroba právě běží (monitor na http://127.0.0.1:8770/). Zavřete okno výroby a spusťte instalaci znovu." }

New-Item -ItemType Directory -Force -Path $Cil | Out-Null
New-Item -ItemType Directory -Force -Path (Split-Path $Pamet) | Out-Null
Set-Content -LiteralPath $Pamet -Value $Cil -Encoding UTF8

# převzetí klíče výrobny ze staré instalace (jen když v cíli ještě není)
$ini = Join-Path $Cil "hlasy-moderatorek\nastaveni.ini"
if (-not (Test-Path -LiteralPath $ini)) {
  Krok "Hledám nastaveni.ini (klíč výrobny) ve starých složkách výroby"
  $nalez = @()
  foreach ($disk in @("C:\", "D:\") | Where-Object { Test-Path $_ }) {
    $nalez += Get-ChildItem -Path $disk -Filter nastaveni.ini -Recurse -Depth 6 -ErrorAction SilentlyContinue |
      Where-Object { $_.Directory.Name -eq "hlasy-moderatorek" -and -not $_.FullName.StartsWith($Cil, [StringComparison]::OrdinalIgnoreCase) }
  }
  $nalez = $nalez | Sort-Object LastWriteTime -Descending
  if ($nalez.Count -ge 1) {
    New-Item -ItemType Directory -Force -Path (Split-Path $ini) | Out-Null
    Copy-Item -LiteralPath $nalez[0].FullName -Destination $ini
    Write-Host "   převzato z: $($nalez[0].FullName)"
  } else { Write-Host "   nenalezeno - nastaveni.ini zkopírujte do $(Split-Path $ini) ručně (klíč nikdy neposílejte chatem)." -ForegroundColor Yellow }
}

if ($Stejna) { Krok "Nová verze už je přímo ve složce výroby - kopírování přeskočeno" } else {
Krok "Kopíruji novou verzi (nic se nemaže: klíč, hlasy, masky, výstupy a Python prostředí zůstávají)"
& robocopy $Zdroj $Cil /E /R:2 /W:2 /NFL /NDL /NJH /NJS /NP /XD ".venv25" "vystup" "target" "node_modules" /XF "nastaveni.ini" "vysledek29.txt" | Out-Null
if ($LASTEXITCODE -ge 8) { throw "Kopírování selhalo (robocopy $LASTEXITCODE)." }
# knihovna 3D náhledu z balíku (když ji balík obsahuje)
$nm = Join-Path $Zdroj "nahled3d\node_modules"
if (Test-Path -LiteralPath $nm) { & robocopy $nm (Join-Path $Cil "nahled3d\node_modules") /E /R:2 /W:2 /NFL /NDL /NJH /NJS /NP | Out-Null }

}
Krok "Zástupci na ploše"
$plocha = [Environment]::GetFolderPath("Desktop")
$sh = New-Object -ComObject WScript.Shell
foreach ($z in @(@("FreeCZTV výroba", "Start29.cmd"), @("FreeCZTV aktualizace", "Aktualizovat.cmd"))) {
  $l = $sh.CreateShortcut((Join-Path $plocha ($z[0] + ".lnk")))
  $l.TargetPath = Join-Path $Cil $z[1]; $l.WorkingDirectory = $Cil; $l.Save()
  Write-Host "   $($z[0]) -> $(Join-Path $Cil $z[1])"
}
$verze = Join-Path $Cil "VERZE.txt"
if (Test-Path -LiteralPath $verze) { Krok ("Nainstalovaná verze: " + (Get-Content -LiteralPath $verze -Encoding UTF8 -TotalCount 1)) }
Krok "Hotovo. Výrobu spouštějte zástupcem FreeCZTV výroba na ploše (= $Cil\Start29.cmd)."

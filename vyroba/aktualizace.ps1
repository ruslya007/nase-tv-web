# FreeCZTV - aktualizace výroby z GitHubu (větev main) do stejné pevné složky (2.52)
$ErrorActionPreference = "Stop"
[Console]::OutputEncoding = [Text.Encoding]::UTF8
$Repo = "ruslya007/nase-tv-web"; $Vetev = "main"
$Tmp = Join-Path $env:TEMP ("FreeCZTV-aktualizace-" + [Guid]::NewGuid().ToString("N").Substring(0, 8))
New-Item -ItemType Directory -Force -Path $Tmp | Out-Null
try {
  Write-Host "== Zjišťuji poslední verzi ($Repo, $Vetev)" -ForegroundColor Cyan
  $commit = Invoke-RestMethod -Uri "https://api.github.com/repos/$Repo/commits/$Vetev" -Headers @{ "User-Agent" = "FreeCZTV-aktualizace" } -TimeoutSec 30
  $sha = $commit.sha.Substring(0, 7); $msg = ($commit.commit.message -split "`n")[0]
  Write-Host "   $sha - $msg"
  $zip = Join-Path $Tmp "main.zip"
  Write-Host "== Stahuji" -ForegroundColor Cyan
  & curl.exe -L --fail --silent --show-error -o $zip "https://github.com/$Repo/archive/$($commit.sha).zip"
  if ($LASTEXITCODE -ne 0) { throw "Stažení selhalo (curl $LASTEXITCODE)." }
  & tar.exe -xf $zip -C $Tmp
  if ($LASTEXITCODE -ne 0) { throw "Rozbalení selhalo (tar $LASTEXITCODE)." }
  $zdroj = Get-ChildItem -LiteralPath $Tmp -Directory | ForEach-Object { Join-Path $_.FullName "vyroba" } | Where-Object { Test-Path (Join-Path $_ "Start29.cmd") } | Select-Object -First 1
  if (-not $zdroj) { throw "V balíku chybí složka vyroba." }
  Set-Content -LiteralPath (Join-Path $zdroj "VERZE.txt") -Value "$sha $msg (aktualizace z GitHubu $(Get-Date -Format 'yyyy-MM-dd HH:mm'))" -Encoding UTF8
  & powershell -NoProfile -ExecutionPolicy Bypass -File (Join-Path $PSScriptRoot "instalace.ps1") -Zdroj $zdroj
  if ($LASTEXITCODE -ne 0) { throw "Instalace nové verze selhala." }
} finally { Remove-Item -LiteralPath $Tmp -Recurse -Force -ErrorAction SilentlyContinue }

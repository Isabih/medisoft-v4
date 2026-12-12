# Portable Node.js for building hivcare-frontend (12 Dec 2026). Official zip from nodejs.org, SHA-256 checked.
$ErrorActionPreference = 'Stop'
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
$ver  = 'v26.15.0'
$name = "node-$ver-win-x64"
$base = "https://nodejs.org/dist/$ver"
$dest = 'C:\xampp\nodejs'
$tmp  = Join-Path $env:TEMP "$name.zip"
$log  = Join-Path $PSScriptRoot 'get-node.log'
function Log($m) { Add-Content -Path $log -Value ("[" + (Get-Date -Format 'HH:mm:ss') + "] " + $m) }
try {
  Log "downloading $base/$name.zip"
  Invoke-WebRequest -UseBasicParsing "$base/$name.zip" -OutFile $tmp
  $sums = (Invoke-WebRequest -UseBasicParsing "$base/SHASUMS256.txt").Content
  $line = ($sums -split "`n") | Where-Object { $_ -match "  $name\.zip$" } | Select-Object -First 1
  $expected = ($line -split '\s+')[0].ToLower()
  $actual = (Get-FileHash $tmp -Algorithm SHA256).Hash.ToLower()
  Log "sha256 expected $expected"
  Log "sha256 actual   $actual"
  if (-not $expected -or $expected -ne $actual) { throw 'checksum mismatch - not installed' }
  $unz = Join-Path $env:TEMP "nodeunz_$ver"
  if (Test-Path $unz) { Remove-Item $unz -Recurse -Force }
  Expand-Archive -Path $tmp -DestinationPath $unz -Force
  if (Test-Path $dest) { throw "$dest already exists - left as it is" }
  Move-Item (Join-Path $unz $name) $dest
  Remove-Item $tmp -Force
  Log ("node: " + (& "$dest\node.exe" -v))
  Log "DONE"
} catch { Log ("FAILED: " + $_.Exception.Message) }

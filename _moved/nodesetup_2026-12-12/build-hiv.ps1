# npm install + npm run build for hivcare-frontend with the portable Node.js in C:\xampp\nodejs (12 Dec 2026)
$ErrorActionPreference = 'Continue'
$node = 'C:\xampp\nodejs'
$fe   = 'C:\xampp\htdocs\medisoft\hivcare\hivcare-frontend'
$log  = Join-Path $PSScriptRoot 'build-hiv.log'
function Log($m) { Add-Content -Path $log -Value ("[" + (Get-Date -Format 'HH:mm:ss') + "] " + $m) }
$env:Path = "$node;" + $env:Path
$env:npm_config_cache = "$node\npm-cache"
Set-Location $fe
Log "npm install ..."
& "$node\npm.cmd" install --no-audit --no-fund 2>&1 | ForEach-Object { Add-Content -Path $log -Value $_ }
Log ("npm install exit " + $LASTEXITCODE)
if ($LASTEXITCODE -ne 0) { Log "FAILED at npm install"; exit 1 }
Log "npm run build ..."
& "$node\npm.cmd" run build 2>&1 | ForEach-Object { Add-Content -Path $log -Value $_ }
Log ("npm run build exit " + $LASTEXITCODE)
if ($LASTEXITCODE -ne 0) { Log "FAILED at build"; exit 1 }
Log "DONE"

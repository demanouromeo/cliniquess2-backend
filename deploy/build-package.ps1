<#
Builds an upload-ready zip of the Laravel backend for shared hosting where the
docroot is a plain subfolder (public_html/cliniquess-backend/) rather than a
path you can point at Laravel's public/ folder. See ../../DEPLOYMENT.md.

Run from anywhere; paths below are relative to this script's location.

    powershell -ExecutionPolicy Bypass -File backend\deploy\build-package.ps1
#>
$ErrorActionPreference = 'Stop'

$deployDir = $PSScriptRoot
$backend   = Split-Path $deployDir -Parent
$outRoot   = Join-Path (Split-Path $backend -Parent) '.deploy'
$stage     = Join-Path $outRoot 'cliniquess-backend'
$zipPath   = Join-Path $outRoot 'cliniquess-backend.zip'

if (-not (Test-Path (Join-Path $backend '.env.production'))) {
    throw "backend\.env.production not found - create it before building a deploy package."
}

if (Test-Path $stage) { Remove-Item $stage -Recurse -Force }
New-Item -ItemType Directory -Path $stage -Force | Out-Null

Write-Host "Copying source..."
robocopy $backend $stage /E /NFL /NDL /NJH /NJS /NP `
  /XD (Join-Path $backend '.git') (Join-Path $backend 'vendor') (Join-Path $backend 'tests') `
       (Join-Path $backend 'bootstrap\cache') (Join-Path $backend 'storage\framework\cache') `
       (Join-Path $backend 'storage\framework\sessions') (Join-Path $backend 'storage\framework\testing') `
       (Join-Path $backend 'storage\framework\views') (Join-Path $backend 'public\storage') `
       (Join-Path $backend 'storage\app\public') (Join-Path $backend 'storage\logs') `
       (Join-Path $backend 'deploy') `
  /XF '.env' '.env.production' '.env.example' '.phpunit.result.cache' '*.log' `
      '.editorconfig' '.gitattributes' '.gitignore' '.npmrc' 'README.md' `
      'phpunit.xml' 'package.json' 'vite.config.js'
if ($LASTEXITCODE -ge 8) { throw "robocopy failed with exit code $LASTEXITCODE" }

# Recreate empty runtime dirs that must exist (and be writable) on the server
$emptyDirs = @(
  'bootstrap\cache',
  'storage\framework\cache\data',
  'storage\framework\sessions',
  'storage\framework\testing',
  'storage\framework\views',
  'storage\logs',
  'storage\app\public'
)
foreach ($d in $emptyDirs) {
  $p = Join-Path $stage $d
  New-Item -ItemType Directory -Path $p -Force | Out-Null
  New-Item -ItemType File -Path (Join-Path $p '.gitkeep') -Force | Out-Null
}

Copy-Item (Join-Path $backend '.env.production') (Join-Path $stage '.env') -Force

Write-Host "Installing production dependencies (composer install --no-dev)..."
Push-Location $stage
composer install --no-dev --optimize-autoloader --no-interaction
if ($LASTEXITCODE -ne 0) { Pop-Location; throw "composer install failed" }
Pop-Location

Write-Host "Hoisting public/ front controller into the docroot..."
Copy-Item (Join-Path $deployDir 'root-index.php') (Join-Path $stage 'index.php') -Force
Copy-Item (Join-Path $deployDir 'root-htaccess') (Join-Path $stage '.htaccess') -Force
Copy-Item (Join-Path $stage 'public\favicon.ico') (Join-Path $stage 'favicon.ico') -Force
Copy-Item (Join-Path $stage 'public\robots.txt') (Join-Path $stage 'robots.txt') -Force

Write-Host "Hardening: denying direct web access to non-public source/data dirs..."
foreach ($d in @('app','bootstrap','config','database','resources','routes','storage','vendor','tests')) {
  $p = Join-Path $stage $d
  if (Test-Path $p) {
    Copy-Item (Join-Path $deployDir 'deny-all-htaccess') (Join-Path $p '.htaccess') -Force
  }
}

Write-Host "Zipping..."
if (Test-Path $zipPath) { Remove-Item $zipPath -Force }
Push-Location $stage
# tar.exe (bsdtar, built into Windows 10+) handles the long vendor/ paths that
# Compress-Archive chokes on.
tar.exe -a -c -f $zipPath *
Pop-Location

$size = [math]::Round((Get-Item $zipPath).Length / 1MB, 1)
Write-Host "Done: $zipPath ($size MB)"
Write-Host "Contains production secrets (.env) - upload then delete, don't commit or share it."

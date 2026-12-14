# Genera el paquete listo para subir al hosting:
#   ..\instaladores\licencias-centinela-hosting.zip
#
#   powershell -ExecutionPolicy Bypass -File empaquetar.ps1
#
# El paquete lleva las dependencias de PHP (vendor) y la interfaz ya compilada,
# asi que en el hosting no hacen falta Composer ni Node. NO lleva la clave
# privada de licencias ni la base de datos local.

$ErrorActionPreference = 'Stop'
$root = $PSScriptRoot
Set-Location $root

Write-Host 'Compilando la interfaz...' -ForegroundColor Cyan
npm run build | Out-Null
if ($LASTEXITCODE -ne 0) { throw 'Fallo npm run build.' }

$stage = Join-Path $env:TEMP 'licencias-centinela-paquete'
if (Test-Path $stage) { Remove-Item $stage -Recurse -Force }

Write-Host 'Copiando archivos...' -ForegroundColor Cyan
robocopy $root $stage /E /NFL /NDL /NJH /NJS /NP `
    /XD node_modules vendor tests .git .github `
    /XF .env .env.backup *.sqlite *.sqlite-journal *.log hot empaquetar.ps1 phpunit.xml .phpunit.result.cache | Out-Null
if ($LASTEXITCODE -ge 8) { throw 'Fallo la copia de archivos.' }

# Nada de estado local: sesiones, cache, vistas compiladas ni cache de paquetes.
foreach ($dir in 'storage\framework\cache\data', 'storage\framework\sessions', 'storage\framework\views', 'bootstrap\cache') {
    Get-ChildItem (Join-Path $stage $dir) -Force -ErrorAction SilentlyContinue |
        Where-Object { $_.Name -ne '.gitignore' } | Remove-Item -Recurse -Force
}

Write-Host 'Instalando dependencias de produccion...' -ForegroundColor Cyan
composer install --working-dir=$stage --no-dev --optimize-autoloader --no-interaction --quiet
if ($LASTEXITCODE -ne 0) { throw 'Fallo composer install.' }

# .env de produccion con una clave de aplicacion nueva.
$bytes = New-Object byte[] 32
[Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
$env = (Get-Content (Join-Path $stage '.env.hosting') -Raw) -replace '(?m)^APP_KEY=.*$', ('APP_KEY=base64:' + [Convert]::ToBase64String($bytes))
[IO.File]::WriteAllText((Join-Path $stage '.env'), $env, (New-Object Text.UTF8Encoding($false)))
Remove-Item (Join-Path $stage '.env.hosting'), (Join-Path $stage '.env.example') -Force

# Si el hosting no deja elegir la carpeta publica, esto envia todo a public/.
[IO.File]::WriteAllText((Join-Path $stage '.htaccess'), @'
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteRule ^(.*)$ public/$1 [L]
</IfModule>
'@, (New-Object Text.UTF8Encoding($false)))

$outDir = Join-Path (Split-Path -Parent $root) 'instaladores'
New-Item -ItemType Directory -Force $outDir | Out-Null
$zip = Join-Path $outDir 'licencias-centinela-hosting.zip'
if (Test-Path $zip) { Remove-Item $zip -Force }

Write-Host 'Comprimiendo...' -ForegroundColor Cyan
tar -a -c -f $zip -C $stage .
if ($LASTEXITCODE -ne 0) { throw 'Fallo la compresion.' }
Remove-Item $stage -Recurse -Force

'{0}  ({1:N1} MB)' -f $zip, ((Get-Item $zip).Length / 1MB)

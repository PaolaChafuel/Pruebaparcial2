$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
$php = 'C:\xampp\php\php.exe'
if ($env:XAMPP_PHP) { $php = $env:XAMPP_PHP }
if (-not (Test-Path $php)) {
    $cmd = Get-Command php -ErrorAction SilentlyContinue
    if ($cmd) { $php = $cmd.Source } else { throw 'No se encontró PHP. Ajusta XAMPP_PHP o instala XAMPP en C:\xampp.' }
}
& $php inicializar.php
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
Write-Host 'Abre http://127.0.0.1:8080 en tu navegador.'
& $php -S 127.0.0.1:8080 -t public

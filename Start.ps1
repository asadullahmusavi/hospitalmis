param([string]$Xampp = $env:XAMPP_HOME, [switch]$EmptyClinic)
$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath $PSScriptRoot
if (!$Xampp) {
    $Xampp = Get-PSDrive -PSProvider FileSystem | Where-Object { $_.Root -match '^[A-Za-z]:\\$' } |
        ForEach-Object { Join-Path $_.Root 'xampp' } |
        Where-Object { Test-Path -LiteralPath "$_\php\php.exe" } | Select-Object -First 1
}
if (!$Xampp) { throw 'Install XAMPP for Windows with PHP 8.1+ from https://www.apachefriends.org/download.html or set XAMPP_HOME.' }
$php = Join-Path $Xampp 'php\php.exe'
$mysql = Join-Path $Xampp 'mysql'
$ini = Join-Path $mysql 'bin\my.ini'
$server = Join-Path $mysql 'bin\mysqld.exe'
foreach ($file in @($php,$ini,$server)) {
    if (!(Test-Path -LiteralPath $file)) { throw "Missing XAMPP file: $file" }
}
& $php -r 'exit(PHP_VERSION_ID >= 80100 ? 0 : 1);'
if ($LASTEXITCODE -ne 0) { throw 'XAMPP PHP 8.1 or newer is required.' }
if ((& $php -m) -notcontains 'pdo_mysql') { throw 'Enable extension=pdo_mysql in XAMPP php.ini.' }

function Test-ClinicPort([int]$Port) {
    $client = New-Object Net.Sockets.TcpClient
    try { $client.Connect('127.0.0.1',$Port); return $true }
    catch { return $false }
    finally { $client.Dispose() }
}

$env:DB_HOST='127.0.0.1'
$env:DB_PORT='3306'
$section = ''
foreach ($line in (Get-Content -LiteralPath $ini)) {
    if ($line -match '^\s*\[([^\]]+)\]') { $section = $Matches[1] }
    if ($section -eq 'mysqld' -and $line -match '^\s*port\s*=\s*(\d+)') { $env:DB_PORT=$Matches[1] }
}
$port=8080
while ($port -lt 8090 -and (Test-ClinicPort $port)) { $port++ }
if ($port -eq 8090) { throw 'No free web port from 8080 to 8089.' }
if (!(Test-ClinicPort $env:DB_PORT)) {
    Write-Host 'Starting XAMPP MySQL ...'
    $process = Start-Process -FilePath $server -WorkingDirectory $Xampp -ArgumentList @("--defaults-file=`"$ini`"",'--standalone','--bind-address=127.0.0.1') -WindowStyle Hidden -PassThru
    for ($i=0; $i -lt 60; $i++) {
        Start-Sleep -Milliseconds 500
        if (Test-ClinicPort $env:DB_PORT) { break }
        if ($process.HasExited) { break }
    }
    if (!(Test-ClinicPort $env:DB_PORT)) { throw "Start MySQL in XAMPP Control Panel. Check port $env:DB_PORT and the MySQL logs." }
}
$base = Join-Path $env:LOCALAPPDATA 'DentaMIS'
New-Item -ItemType Directory -Force -Path $base | Out-Null
$env:DENTA_BACKUPS=Join-Path $base 'backups'
$env:DENTA_CONFIG=Join-Path $base 'xampp.json'
$env:DENTA_MYSQL=$mysql
$env:DB_NAME='dentamis_xampp'
$env:DB_USER='dentamis_app'
$env:DEMO_DATA=[int](!$EmptyClinic)
if ($EmptyClinic -and (Test-Path -LiteralPath $env:DENTA_CONFIG)) { throw 'EmptyClinic is only for fresh installs.' }
& $php database/xampp.php
if ($LASTEXITCODE -eq 2) {
    $password = Read-Host 'XAMPP MySQL root password' -AsSecureString
    $env:DENTA_ROOT_PASSWORD = (New-Object System.Net.NetworkCredential('root',$password)).Password
    try { & $php database/xampp.php }
    finally { Remove-Item Env:DENTA_ROOT_PASSWORD -ErrorAction SilentlyContinue }
}
if ($LASTEXITCODE -ne 0) { throw 'XAMPP database setup failed. See the message above.' }
$settings = Get-Content -LiteralPath $env:DENTA_CONFIG -Raw | ConvertFrom-Json
$env:DB_PASSWORD=$settings.db
Remove-Item Env:DENTA_ROOT_PASSWORD,Env:DENTA_CONFIG,Env:DENTA_MYSQL -ErrorAction SilentlyContinue
$url="http://127.0.0.1:$port"
$phpArgs=@('-d','display_errors=Off','-d','upload_max_filesize=128M','-d','post_max_size=132M','-S',"127.0.0.1:$port",'-t','public')
if ((& $php -m) -notcontains 'sodium' -and (Test-Path (Join-Path $Xampp 'php\ext\php_sodium.dll'))) {
    $phpArgs=@('-d','extension=sodium') + $phpArgs
}
$web=Start-Process -FilePath $php -WorkingDirectory $PSScriptRoot -ArgumentList $phpArgs -WindowStyle Hidden -PassThru
try {
    for ($i=0; $i -lt 40; $i++) {
        Start-Sleep -Milliseconds 250
        if ($web.HasExited) { throw 'PHP stopped during startup.' }
        if (Test-ClinicPort $port) { break }
    }
    $page=Invoke-WebRequest -UseBasicParsing -Uri $url -TimeoutSec 10
    if (!$page.Content.Contains('Clinic sign in')) { throw 'Sign-in page failed to load.' }
    Write-Host "Open $url - keep this window open. Press Ctrl+C to stop the website."
    Start-Process $url
    while (!$web.HasExited) { Start-Sleep -Seconds 1 }
} finally {
    if (!$web.HasExited) { $web.Kill() }
}

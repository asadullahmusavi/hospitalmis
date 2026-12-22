param([switch]$EmptyClinic)
$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath $PSScriptRoot
if (![Environment]::Is64BitOperatingSystem) { throw 'Requires 64-bit Windows.' }
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
$base = Join-Path $env:LOCALAPPDATA 'DentaMIS'
New-Item -ItemType Directory -Force -Path $base | Out-Null
$phpHome = Join-Path $base 'php-8.4.29'
$mysqlHome = Join-Path $base 'mysql-8.4.13.1-winx64'
$php = Join-Path $phpHome 'php.exe'
$server = Join-Path $mysqlHome 'bin\mysqld.exe'
$data = Join-Path $base 'data'
$config = Join-Path $base 'credentials.json'
$url = 'http://127.0.0.1:8080'

function Install-ClinicPackage($Name, $Urls, $Hash, $Target, $Nested) {
    if (Test-Path -LiteralPath $Target) { return }
    $zip = Join-Path $base "$Name.zip"
    $stage = Join-Path $base ([guid]::NewGuid().ToString())
    foreach ($address in $Urls) {
        Write-Host "Downloading $Name from $address ..."
        try {
            if (Get-Command curl.exe -ErrorAction SilentlyContinue) {
                & curl.exe -fL --retry 2 -o $zip $address
                if ($LASTEXITCODE -ne 0) { throw 'Download failed.' }
            } else {
                Invoke-WebRequest -UseBasicParsing -Uri $address -OutFile $zip
            }
            if ((Get-FileHash -LiteralPath $zip -Algorithm SHA256).Hash -ne $Hash) {
                throw 'Package checksum mismatch.'
            }
        } catch { Write-Warning $_; continue }
        Write-Host "Extracting $Name ..."
        Add-Type -AssemblyName System.IO.Compression.FileSystem
        [IO.Compression.ZipFile]::ExtractToDirectory($zip,$stage)
        if ($Nested) {
            Move-Item -LiteralPath (Join-Path $stage $Nested) -Destination $Target
            Remove-Item -LiteralPath $stage
        } else { Move-Item -LiteralPath $stage -Destination $Target }
        Remove-Item -LiteralPath $zip
        return
    }
    throw "Unable to download a verified $Name package. Check the internet connection and retry."
}

function New-ClinicSecret {
    $bytes = New-Object byte[] 18
    $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
    $rng.GetBytes($bytes)
    $rng.Dispose()
    return [BitConverter]::ToString($bytes).Replace('-','')
}

function Test-ClinicPort([int]$Port) {
    $tcp = New-Object Net.Sockets.TcpClient
    try { $tcp.Connect('127.0.0.1',$Port); return $true }
    catch { return $false }
    finally { $tcp.Dispose() }
}

if (Test-ClinicPort 8080) { throw "Port 8080 is already in use. Check $url or close the other server first." }
$phpZip = 'php-8.4.29-nts-Win32-vs17-x64.zip'
Install-ClinicPackage 'PHP' @(
    "https://windows.php.net/downloads/releases/$phpZip",
    "https://windows.php.net/downloads/releases/archives/$phpZip"
) 'ed349675f2a8d34dd19867285465ee594e24157c4969c1fe7538366892f0eaa6' $phpHome ''
$mysqlZip = 'mysql-8.4.13.1-winx64.zip'
Install-ClinicPackage 'MySQL' @(
    "https://cdn.mysql.com/Downloads/MySQL-8.4/$mysqlZip",
    "https://cdn.mysql.com/archives/mysql-8.4/$mysqlZip"
) 'b96b13299bd0e74deaf543ae77d7aea5dac57bfae24ae30902d8899912a43382' $mysqlHome 'mysql-8.4.13.1-winx64'

$phpArgs = @('-n','-d',"extension_dir=$phpHome\ext",'-d','extension=pdo_mysql','-d','display_errors=Off','-d',"session.save_path=$env:TEMP")
$modules = & $php @phpArgs -m
if ($LASTEXITCODE -ne 0 -or $modules -notcontains 'pdo_mysql') {
    throw 'PHP could not load. Install Microsoft Visual C++ x64 runtime from https://aka.ms/vs/17/release/vc_redist.x64.exe and retry.'
}
if (Test-Path -LiteralPath $config) {
    if ($EmptyClinic) { throw 'EmptyClinic only applies on the first run. Existing data is preserved.' }
    $secrets = Get-Content -LiteralPath $config -Raw | ConvertFrom-Json
} else {
    if (Test-Path -LiteralPath $data) { throw "Existing database found. Restore $config before starting." }
    $secrets = @{db=New-ClinicSecret; admin=New-ClinicSecret; control=New-ClinicSecret; demo=[int](!$EmptyClinic)}
    $secrets | ConvertTo-Json | Set-Content -LiteralPath $config -Encoding ASCII
}
$env:DB_HOST='127.0.0.1'
$env:DB_PORT='33306'
$env:DB_USER='denta'
$env:DB_PASSWORD=$secrets.db
$env:DEMO_DATA=$secrets.demo
$env:ADMIN_PASSWORD=$secrets.admin
$mysqlArgs = @('--no-defaults',"--basedir=$mysqlHome","--datadir=$data",'--secure-file-priv=NULL')
$init = Join-Path $base 'initialize.sql'
$log = Join-Path $base 'mysql.log'
$ownsServer = $false
if (!(Test-ClinicPort 33306)) {
    if (!(Test-Path -LiteralPath $data)) {
        Write-Host 'Preparing MySQL for first use ...'
        & $server @mysqlArgs --initialize "--log-error=$log"
        if ($LASTEXITCODE -ne 0) { throw "Database initialization failed. Check $log and the Visual C++ x64 runtime." }
    }
    @(
        'CREATE DATABASE IF NOT EXISTS denta CHARACTER SET utf8mb4;',
        "CREATE USER IF NOT EXISTS 'denta'@'localhost' IDENTIFIED BY '$($secrets.db)';",
        "GRANT ALL ON denta.* TO 'denta'@'localhost';",
        "CREATE USER IF NOT EXISTS 'clinic_stop'@'localhost' IDENTIFIED BY '$($secrets.control)';",
        "GRANT SHUTDOWN ON *.* TO 'clinic_stop'@'localhost';"
    ) | Set-Content -LiteralPath $init -Encoding ASCII
    $options = $mysqlArgs + @('--mysqlx=OFF','--bind-address=127.0.0.1','--port=33306',"--init-file=$init","--log-error=$log")
    $quoted = $options | ForEach-Object { '"' + $_ + '"' }
    $process = Start-Process -FilePath $server -ArgumentList $quoted -WindowStyle Hidden -PassThru
    $ownsServer = $true
    for ($i=0; $i -lt 60; $i++) {
        if ($process.HasExited) { throw "MySQL stopped. See $log" }
        if (Test-ClinicPort 33306) { break }
        Start-Sleep -Milliseconds 500
    }
    if ($i -eq 60) { throw "MySQL startup timed out. See $log" }
    Remove-Item -LiteralPath $init -ErrorAction SilentlyContinue
}
try {
    & $php @phpArgs database/setup.php
    if ($LASTEXITCODE -ne 0) { throw "Database setup failed. Check port 33306 and $log." }
    Remove-Item Env:ADMIN_PASSWORD
    Write-Host "Login: admin   Password: $($secrets.admin)"
    Write-Host "Open $url - keep this window open. Press Ctrl+C to stop."
    $webArgs = $phpArgs + @('-S','127.0.0.1:8080','-t','public')
    $web = Start-Process -FilePath $php -ArgumentList ($webArgs | ForEach-Object { '"' + $_ + '"' }) -WorkingDirectory $PSScriptRoot -WindowStyle Hidden -PassThru
    for ($i=0; $i -lt 30; $i++) {
        Start-Sleep -Milliseconds 300
        if ($web.HasExited) { throw 'PHP stopped during startup.' }
        if (Test-ClinicPort 8080) { break }
    }
    $page = Invoke-WebRequest -UseBasicParsing -Uri $url -TimeoutSec 10
    if (!$page.Content.Contains('Clinic sign in')) { throw 'Sign-in page failed to load.' }
    Start-Process $url
    while (!$web.HasExited) { Start-Sleep -Seconds 1 }
} finally {
    if ($web -and !$web.HasExited) { $web.Kill() }
    if ($ownsServer -and !$process.HasExited) {
        $env:MYSQL_PWD=$secrets.control
        & "$mysqlHome\bin\mysqladmin.exe" --no-defaults --host=127.0.0.1 --port=33306 --user=clinic_stop shutdown
        Remove-Item Env:MYSQL_PWD
    }
}

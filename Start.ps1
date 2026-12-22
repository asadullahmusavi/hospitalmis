param([switch]$EmptyClinic)
$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
docker info | Out-Null
if ($LASTEXITCODE -ne 0) { throw 'Start Docker Desktop with Linux containers.' }
function New-ClinicSecret {
    $bytes = New-Object byte[] 18
    $generator = [Security.Cryptography.RandomNumberGenerator]::Create()
    $generator.GetBytes($bytes)
    $generator.Dispose()
    return [Convert]::ToBase64String($bytes)
}
if (!(Test-Path .env)) {
    $demo = if ($EmptyClinic) { 0 } else { 1 }
    @("DB_PASSWORD=$(New-ClinicSecret)", "ADMIN_PASSWORD=$(New-ClinicSecret)", "DEMO_DATA=$demo") | Set-Content .env -Encoding ASCII
} elseif ($EmptyClinic) {
    throw 'EmptyClinic applies only to a fresh installation. Existing data has been preserved.'
}
docker compose up -d --build --wait
if ($LASTEXITCODE -ne 0) { throw 'Check docker compose logs and port 8080.' }
$url = 'http://127.0.0.1:8080'
for ($attempt=0; $attempt -lt 30; $attempt++) {
    try {
        $result = Invoke-WebRequest $url -UseBasicParsing -TimeoutSec 3
        if ($result.Content.Contains('Sign in')) { break }
    } catch { Start-Sleep -Seconds 1 }
}
if ($attempt -ge 30) { throw 'Startup failed. Check docker compose logs web.' }
Write-Host 'Username: admin'
Write-Host (Get-Content .env | Where-Object { $_ -like 'ADMIN_PASSWORD=*' })
Start-Process $url

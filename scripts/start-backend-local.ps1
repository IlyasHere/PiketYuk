param(
    [string] $PhpPath,
    [int] $Port = 8000
)

$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot

# Mencari PHP 8.4 dari instalasi Winget
if (-not $PhpPath) {
    $wingetRoot = Join-Path $env:LOCALAPPDATA 'Microsoft\WinGet\Packages'

    $wingetPhp = Get-ChildItem -LiteralPath $wingetRoot -Directory -Filter 'PHP.PHP.8.4_*' -ErrorAction SilentlyContinue |
        ForEach-Object { Join-Path $_.FullName 'php.exe' } |
        Where-Object { Test-Path -LiteralPath $_ } |
        Select-Object -First 1

    $PhpPath = if ($wingetPhp) {
        $wingetPhp
    } else {
        (Get-Command php -ErrorAction Stop).Source
    }
}

# Konfigurasi PHP
$PhpPath = (Resolve-Path -LiteralPath $PhpPath).Path
$phpDirectory = Split-Path -Parent $PhpPath
$phpIni = Join-Path $phpDirectory 'php.ini'

$env:Path = "$phpDirectory;$env:Path"

$iniOptions = @()

if (Test-Path -LiteralPath $phpIni) {
    $env:PHPRC = $phpDirectory
    $iniOptions = @('-c', $phpIni)
}

# Memeriksa versi PHP
$phpVersion = & $PhpPath @iniOptions -r 'echo PHP_VERSION;'

if ([version]$phpVersion -lt [version]'8.4.1') {
    throw "PiketYuk memerlukan PHP 8.4.1 atau lebih baru. PHP terpilih: $phpVersion ($PhpPath)."
}

# Memeriksa apakah port backend sudah digunakan
if (Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue) {
    throw "Port $Port sudah dipakai. Hentikan server backend lama atau gunakan terminal yang sudah berjalan."
}

# Memeriksa extension PostgreSQL jika menggunakan Neon
$envFile = Join-Path $projectRoot 'backend\.env'

if (
    (Test-Path -LiteralPath $envFile) -and
    (Select-String -LiteralPath $envFile -Pattern '^\s*PIKET_STORAGE_DRIVER\s*=\s*pgsql\s*$' -Quiet)
) {
    & $PhpPath @iniOptions -r "exit(extension_loaded('pdo_pgsql') ? 0 : 1);"

    if ($LASTEXITCODE -ne 0) {
        throw 'Aktifkan extension pdo_pgsql pada php.ini PHP 8.4 sebelum memakai Neon.'
    }
}

# Konfigurasi khusus server lokal
# Data aplikasi tetap mengikuti konfigurasi .env
$env:SESSION_DRIVER = 'file'
$env:CACHE_STORE = 'file'
$env:PIKET_DB_PERSISTENT = 'true'

# Konfigurasi upload foto
$phpOptions = $iniOptions + @(
    '-d', 'upload_max_filesize=3M',
    '-d', 'post_max_size=4M'
)

# Optimasi PHP menggunakan OPcache
$opcacheDll = Join-Path $phpDirectory 'ext\php_opcache.dll'

$opcacheLoaded = [bool](
    & $PhpPath @iniOptions -m |
        Select-String -SimpleMatch 'Zend OPcache'
)

if (
    -not $opcacheLoaded -and
    (Test-Path -LiteralPath $opcacheDll)
) {
    $phpOptions += @(
        '-d', "zend_extension=$opcacheDll"
    )
}

if ($opcacheLoaded -or (Test-Path -LiteralPath $opcacheDll)) {
    $phpOptions += @(
        '-d', 'opcache.enable_cli=1',
        '-d', 'opcache.validate_timestamps=1',
        '-d', 'opcache.revalidate_freq=2'
    )
}

# Informasi server
Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "          PIKETYUK BACKEND              " -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "PHP       : $phpVersion"
Write-Host "Server    : http://127.0.0.1:$Port"
Write-Host "Session   : File"
Write-Host "Cache     : File"
Write-Host "Database  : Mengikuti konfigurasi .env"
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

# Menjalankan backend Laravel
Push-Location (Join-Path $projectRoot 'backend')

try {
    & $PhpPath @phpOptions -S "127.0.0.1:$Port" -t public
} finally {
    Pop-Location
}

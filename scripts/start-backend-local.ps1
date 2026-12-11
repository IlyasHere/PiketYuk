param(
    [string] $PhpPath,
    [int] $Port = 8000
)

$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot

if (-not $PhpPath) {
    $wingetRoot = Join-Path $env:LOCALAPPDATA 'Microsoft\WinGet\Packages'
    $wingetPhp = Get-ChildItem -LiteralPath $wingetRoot -Directory -Filter 'PHP.PHP.8.4_*' -ErrorAction SilentlyContinue |
        ForEach-Object { Join-Path $_.FullName 'php.exe' } |
        Where-Object { Test-Path -LiteralPath $_ } |
        Select-Object -First 1
    $PhpPath = if ($wingetPhp) { $wingetPhp } else { (Get-Command php -ErrorAction Stop).Source }
}

$PhpPath = (Resolve-Path -LiteralPath $PhpPath).Path
$phpVersion = & $PhpPath -r 'echo PHP_VERSION;'
if ([version]$phpVersion -lt [version]'8.4.1') {
    throw "PiketYuk memerlukan PHP 8.4.1 atau lebih baru. PHP terpilih: $phpVersion ($PhpPath)."
}

# Hanya berlaku untuk proses server lokal; data aplikasi tetap mengikuti .env.
$env:SESSION_DRIVER = 'file'
$env:CACHE_STORE = 'file'
$env:PIKET_DB_PERSISTENT = 'true'

$phpOptions = @('-d', 'upload_max_filesize=3M', '-d', 'post_max_size=4M')
$opcacheDll = Join-Path (Split-Path -Parent $PhpPath) 'ext\php_opcache.dll'
$opcacheLoaded = [bool](& $PhpPath -m | Select-String -SimpleMatch 'Zend OPcache')
if (-not $opcacheLoaded -and (Test-Path -LiteralPath $opcacheDll)) {
    $phpOptions += @('-d', "zend_extension=$opcacheDll")
}

if ($opcacheLoaded -or (Test-Path -LiteralPath $opcacheDll)) {
    $phpOptions += @('-d', 'opcache.enable_cli=1', '-d', 'opcache.validate_timestamps=1', '-d', 'opcache.revalidate_freq=2')
}

Write-Host "Backend lokal: PHP $phpVersion, sesi/cache file, koneksi PostgreSQL persisten, http://127.0.0.1:$Port"
Push-Location (Join-Path $projectRoot 'backend')
try {
    & $PhpPath @phpOptions -S "127.0.0.1:$Port" -t public
} finally {
    Pop-Location
}

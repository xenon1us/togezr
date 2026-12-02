param(
    [ValidateRange(1, 65535)]
    [int]$Port = 8080
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$runtime = Join-Path $root '.runtime'
$phpHome = Join-Path $runtime 'php-8.5.13'
$phpExe = Join-Path $phpHome 'php.exe'
$phpZip = Join-Path $runtime 'php-8.5.13-nts-Win32-vs17-x64.zip'
$phpUrl = 'https://downloads.php.net/~windows/releases/archives/php-8.5.13-nts-Win32-vs17-x64.zip'
$expectedHash = '4AE6C72BC0CA4F6B8F3E9B107874BAE0135699F3AABE6C26A1F6103D040EEA97'

try {
    if (-not [Environment]::Is64BitOperatingSystem -or $env:PROCESSOR_ARCHITECTURE -eq 'ARM64') {
        throw 'This launcher requires Windows x64. See the README for manual startup.'
    }
    if (-not (Test-Path -LiteralPath $phpExe) -or
        -not (Test-Path -LiteralPath (Join-Path $phpHome 'ext\php_pdo_sqlite.dll'))) {
        New-Item -ItemType Directory -Force -Path $runtime | Out-Null
        $cached = (Test-Path -LiteralPath $phpZip) -and
            ((Get-FileHash -LiteralPath $phpZip -Algorithm SHA256).Hash -eq $expectedHash)
        if (-not $cached) {
            Write-Host 'Downloading PHP 8.5.13 from php.net...'
            [Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
            $ProgressPreference = 'SilentlyContinue'
            Invoke-WebRequest -UseBasicParsing -Uri $phpUrl -OutFile $phpZip
        }
        if ((Get-FileHash -LiteralPath $phpZip -Algorithm SHA256).Hash -ne $expectedHash) {
            throw 'The downloaded PHP ZIP did not match the official SHA-256 checksum.'
        }
        Expand-Archive -LiteralPath $phpZip -DestinationPath $phpHome -Force
        Remove-Item -LiteralPath $phpZip
    }

    $public = Join-Path $root 'public'
    $router = Join-Path $public 'router.php'
    Push-Location -LiteralPath $phpHome
    try {
        $phpOptions = @('-n', '-d', 'extension_dir=ext', '-d', 'extension=pdo_sqlite', '-d', 'extension=mbstring', '-d', 'opcache.enable=0', '-d', 'opcache.enable_cli=0')
        $modules = & $phpExe @phpOptions -m
        if ($LASTEXITCODE -ne 0 -or $modules -notcontains 'pdo_sqlite' -or $modules -notcontains 'mbstring') {
            throw 'PHP could not start or load its extensions. Check Visual C++ Redistributable x64 (see README).'
        }
        Write-Host "Open http://localhost:$Port in your browser. Stop with Ctrl+C."
        & $phpExe @phpOptions -S "127.0.0.1:$Port" -t $public $router
        if ($LASTEXITCODE -ne 0) {
            throw 'The local web server stopped with an error. If the port is occupied, try start.bat -Port 8081.'
        }
    } finally {
        Pop-Location
    }
} catch {
    Write-Host "Startup failed: $($_.Exception.Message)" -ForegroundColor Red
    exit 1
}

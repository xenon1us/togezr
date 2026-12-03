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

function Get-Sha256([string]$file) {
    $stream = [IO.File]::OpenRead($file)
    try {
        $algorithm = [Security.Cryptography.SHA256]::Create()
        try {
            return [BitConverter]::ToString($algorithm.ComputeHash($stream)).Replace('-', '')
        } finally {
            $algorithm.Dispose()
        }
    } finally {
        $stream.Dispose()
    }
}

try {
    if (-not [Environment]::Is64BitOperatingSystem -or $env:PROCESSOR_ARCHITECTURE -eq 'ARM64') {
        throw 'This launcher requires Windows x64. See the README for manual startup.'
    }
    if (-not (Test-Path -LiteralPath $phpExe) -or
        -not (Test-Path -LiteralPath (Join-Path $phpHome 'ext\php_pdo_sqlite.dll'))) {
        New-Item -ItemType Directory -Force -Path $runtime | Out-Null
        $cached = (Test-Path -LiteralPath $phpZip) -and
            ((Get-Sha256 $phpZip) -eq $expectedHash)
        if (-not $cached) {
            Write-Host 'Downloading PHP 8.5.13 from php.net...'
            [Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
            $client = [Net.WebClient]::new()
            try {
                $client.DownloadFile($phpUrl, $phpZip)
            } catch {
                throw ('Could not download PHP. Use the Windows ZIP from Releases or see README. ' + $_.Exception.Message)
            } finally {
                $client.Dispose()
            }
            if ((Get-Sha256 $phpZip) -ne $expectedHash) {
                throw 'The downloaded PHP ZIP did not match the official SHA-256 checksum.'
            }
        }
        Add-Type -AssemblyName System.IO.Compression.FileSystem
        $unpacked = Join-Path $runtime ('php-unpack-' + [Guid]::NewGuid().ToString('N'))
        [IO.Compression.ZipFile]::ExtractToDirectory($phpZip, $unpacked)
        if (Test-Path -LiteralPath $phpHome) {
            $previous = Join-Path $runtime ('php-previous-' + [Guid]::NewGuid().ToString('N'))
            [IO.Directory]::Move($phpHome, $previous)
        }
        [IO.Directory]::Move($unpacked, $phpHome)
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

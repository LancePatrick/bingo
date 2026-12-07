param(
    [switch]$NoStart
)

$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath $PSScriptRoot
$project = $PSScriptRoot
$envPath = Join-Path $project '.env'

function Write-Step([string]$message) {
    Write-Host "`n[BINGO] $message" -ForegroundColor Cyan
}

function Fail([string]$message) {
    Write-Host "`n[ERROR] $message" -ForegroundColor Red
    exit 1
}

function Read-DotEnv([string]$name, [string]$fallback = '') {
    if (-not (Test-Path -LiteralPath $envPath)) { return $fallback }
    $pattern = '^' + [regex]::Escape($name) + '=(.*)$'
    foreach ($line in [System.IO.File]::ReadAllLines($envPath)) {
        $match = [regex]::Match($line, $pattern)
        if ($match.Success) {
            $value = $match.Groups[1].Value.Trim()
            if ($value.Length -ge 2 -and (($value[0] -eq '"' -and $value[$value.Length - 1] -eq '"') -or ($value[0] -eq "'" -and $value[$value.Length - 1] -eq "'"))) {
                $value = $value.Substring(1, $value.Length - 2)
            }
            return $value
        }
    }
    return $fallback
}

function Write-DotEnv([string]$name, [string]$value) {
    $safeValue = $value
    if ($safeValue -match '[\s#"'']') {
        $safeValue = '"' + $safeValue.Replace('\', '\\').Replace('"', '\"') + '"'
    }
    $lines = @([System.IO.File]::ReadAllLines($envPath))
    $replaced = $false
    for ($i = 0; $i -lt $lines.Length; $i++) {
        if ($lines[$i] -match ('^' + [regex]::Escape($name) + '=')) {
            $lines[$i] = $name + '=' + $safeValue
            $replaced = $true
            break
        }
    }
    if (-not $replaced) { $lines += ($name + '=' + $safeValue) }
    [System.IO.File]::WriteAllLines($envPath, [string[]]$lines, (New-Object System.Text.UTF8Encoding($false)))
}

function Assert-LastExit([string]$message) {
    if ($LASTEXITCODE -ne 0) { Fail "$message (exit code $LASTEXITCODE)." }
}

function Secure-ToPlain([System.Security.SecureString]$secure) {
    $ptr = [System.Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)
    try { return [System.Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr) }
    finally { [System.Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr) }
}

function Test-MySql([string]$hostName, [string]$port, [string]$database, [string]$username, [string]$password) {
    $env:BINGO_INSTALL_DB_HOST = $hostName
    $env:BINGO_INSTALL_DB_PORT = $port
    $env:BINGO_INSTALL_DB_DATABASE = $database
    $env:BINGO_INSTALL_DB_USERNAME = $username
    $env:BINGO_INSTALL_DB_PASSWORD = $password
    try {
        & php (Join-Path $project 'scripts\initialize_database.php') | Out-Host
        return ($LASTEXITCODE -eq 0)
    }
    finally {
        Remove-Item Env:BINGO_INSTALL_DB_HOST -ErrorAction SilentlyContinue
        Remove-Item Env:BINGO_INSTALL_DB_PORT -ErrorAction SilentlyContinue
        Remove-Item Env:BINGO_INSTALL_DB_DATABASE -ErrorAction SilentlyContinue
        Remove-Item Env:BINGO_INSTALL_DB_USERNAME -ErrorAction SilentlyContinue
        Remove-Item Env:BINGO_INSTALL_DB_PASSWORD -ErrorAction SilentlyContinue
    }
}

if (-not (Test-Path -LiteralPath (Join-Path $project 'artisan'))) { Fail 'Laravel project files are missing from this folder.' }
if (-not (Get-Command php -ErrorAction SilentlyContinue)) { Fail 'PHP not found. Open the VS Code terminal with Laragon PHP on PATH.' }

& php (Join-Path $project 'scripts\check_requirements.php')
if ($LASTEXITCODE -ne 0) { Fail 'PHP 8.2+ with pdo_mysql is required. Enable the correct PHP build in Laragon.' }

Write-Step "Project: $project"
if (-not (Test-Path -LiteralPath $envPath)) {
    Copy-Item -LiteralPath (Join-Path $project '.env.example') -Destination $envPath
    Write-Host 'Created .env from .env.example.' -ForegroundColor Green
} else {
    Write-Host 'Existing .env preserved.' -ForegroundColor Green
}

$appEnv = Read-DotEnv 'APP_ENV' 'local'
if ($appEnv -ne 'local' -and $appEnv -ne 'testing') { Fail 'This installer is for local testing only. Existing production configuration was not changed.' }

Write-Step 'Dependencies'
if (-not (Test-Path -LiteralPath (Join-Path $project 'vendor\autoload.php'))) {
    if (-not (Get-Command composer -ErrorAction SilentlyContinue)) { Fail 'Composer is not available on PATH.' }
    & composer install --no-interaction
    Assert-LastExit 'Composer install failed'
} else {
    Write-Host 'Composer dependencies already installed; skipping download.' -ForegroundColor Green
}

Write-Step 'Laravel application key'
if ([string]::IsNullOrWhiteSpace((Read-DotEnv 'APP_KEY'))) {
    & php artisan key:generate --no-interaction
    Assert-LastExit 'Could not generate APP_KEY'
} else {
    Write-Host 'Existing APP_KEY preserved.' -ForegroundColor Green
}

Write-Step 'MySQL database setup'
$dbHost = Read-DotEnv 'DB_HOST' '127.0.0.1'
$dbPort = Read-DotEnv 'DB_PORT' '3306'
$dbName = Read-DotEnv 'DB_DATABASE' 'bingo_interactive'
$dbUser = Read-DotEnv 'DB_USERNAME' 'root'
$dbPassword = Read-DotEnv 'DB_PASSWORD' ''

$connected = Test-MySql $dbHost $dbPort $dbName $dbUser $dbPassword
for ($attempt = 1; -not $connected -and $attempt -le 3; $attempt++) {
    Write-Host "`nMySQL connection failed. Check that Laragon MySQL is running." -ForegroundColor Yellow
    $choice = Read-Host "MySQL host [$dbHost]"
    if (-not [string]::IsNullOrWhiteSpace($choice)) { $dbHost = $choice.Trim() }
    $choice = Read-Host "MySQL port [$dbPort]"
    if (-not [string]::IsNullOrWhiteSpace($choice)) { $dbPort = $choice.Trim() }
    $choice = Read-Host "MySQL username [$dbUser]"
    if (-not [string]::IsNullOrWhiteSpace($choice)) { $dbUser = $choice.Trim() }
    $secret = Read-Host 'MySQL password (hidden; Enter if blank)' -AsSecureString
    $dbPassword = Secure-ToPlain $secret
    $connected = Test-MySql $dbHost $dbPort $dbName $dbUser $dbPassword
}
if (-not $connected) { Fail 'Database could not be initialized. Verify MySQL root credentials in Laragon/phpMyAdmin. No migrations were applied.' }

Write-DotEnv 'DB_CONNECTION' 'mysql'
Write-DotEnv 'DB_HOST' $dbHost
Write-DotEnv 'DB_PORT' $dbPort
Write-DotEnv 'DB_DATABASE' $dbName
Write-DotEnv 'DB_USERNAME' $dbUser
Write-DotEnv 'DB_PASSWORD' $dbPassword
$dbPassword = $null

Write-Step 'Migrations'
& php artisan config:clear
Assert-LastExit 'Config clear failed'
& php artisan migrate --force
Assert-LastExit 'Database migrations failed'

Write-Step 'Administrator'
& php artisan bingo:bootstrap-admin --check
$adminExists = ($LASTEXITCODE -eq 0)
if (-not $adminExists) {
    $adminEmail = Read-DotEnv 'BINGO_ADMIN_EMAIL' 'bingo@gmail.com'
    if ([string]::IsNullOrWhiteSpace($adminEmail)) { $adminEmail = 'bingo@gmail.com' }
    $choice = Read-Host "Admin email [$adminEmail]"
    if (-not [string]::IsNullOrWhiteSpace($choice)) { $adminEmail = $choice.Trim() }
    $adminPassword = ''
    while ($adminPassword.Length -lt 12) {
        $secret = Read-Host 'Admin password (hidden, minimum 12 characters)' -AsSecureString
        $adminPassword = Secure-ToPlain $secret
        if ($adminPassword.Length -lt 12) { Write-Host 'Password must contain at least 12 characters.' -ForegroundColor Yellow }
    }
    $env:BINGO_ADMIN_EMAIL = $adminEmail
    $env:BINGO_ADMIN_PASSWORD = $adminPassword
    try {
        & php artisan bingo:bootstrap-admin
        Assert-LastExit 'Admin bootstrap failed'
    } finally {
        Remove-Item Env:BINGO_ADMIN_EMAIL -ErrorAction SilentlyContinue
        Remove-Item Env:BINGO_ADMIN_PASSWORD -ErrorAction SilentlyContinue
        $adminPassword = $null
    }
    Write-DotEnv 'BINGO_ADMIN_EMAIL' $adminEmail
    Write-DotEnv 'BINGO_ADMIN_PASSWORD' ''
} else {
    Write-Host 'Existing admin account found; no replacement or password reset.' -ForegroundColor Green
}

Write-Step 'Core checks'
& php scripts\verify_core.php
Assert-LastExit 'Core Bingo checks failed'
& php artisan test
Assert-LastExit 'Laravel unit tests failed'

Write-Host "`n[BINGO] SETUP COMPLETE" -ForegroundColor Green
Write-Host 'Login URL: http://127.0.0.1:8000' -ForegroundColor Green
Write-Host 'Existing users, database records, .env and APP_KEY are preserved.'
Write-Host 'Test credits and manual loads are for local testing; no payment gateway is connected.' -ForegroundColor Yellow

if ($NoStart) { exit 0 }

Write-Step 'Starting scheduler in another PowerShell window'
$schedulerCommand = "Set-Location -LiteralPath '$($project.Replace("'", "''"))'; php artisan schedule:work"
try {
    Start-Process -FilePath 'powershell.exe' -WorkingDirectory $project -ArgumentList @('-NoExit','-NoProfile','-ExecutionPolicy','Bypass','-Command',('"' + $schedulerCommand + '"')) | Out-Null
} catch {
    Write-Host 'Scheduler window could not start. Run php artisan schedule:work in another terminal.' -ForegroundColor Yellow
}

Write-Step 'Starting Bingo web server (Ctrl+C to stop)'
& php artisan serve --host=127.0.0.1 --port=8000
if ($LASTEXITCODE -ne 0) { Fail 'Web server could not start. Another app may already use port 8000.' }

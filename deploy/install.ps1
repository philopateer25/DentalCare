<#
.SYNOPSIS
    DOXamigo clinic installer (Docker Desktop + Watchtower). Run as Administrator.

.DESCRIPTION
    New install: installs Docker Desktop if needed, asks for the clinic details,
    pulls the DOXamigo images, creates the clinic and its admin (random password,
    shown once), activates the license, opens the firewall for the clinic network.
    Running it again on an installed PC updates the setup and keeps all data.

    Turn it into an .exe with PS2EXE (Win-PS2EXE window, or deploy\docker\build-installer.ps1).
    It is self-contained: the compose file and settings template are inside it.
    Windows PowerShell 5.1 compatible; ASCII only (PS 5.1 reads BOM-less files as ANSI).

    Never runs `docker compose down -v`: -v would delete the clinic's database.
#>
param(
    [string]$InstallDir,
    [string]$EnrollmentCode,
    [string]$TailscaleAuthKey = $env:DENTALCARE_TS_AUTHKEY
)

$ErrorActionPreference = 'Stop'

# Everything the installer writes is inside this script, so converting it with
# PS2EXE (Win-PS2EXE or Invoke-ps2exe) needs no other files.
# Edit the clinic compose file / settings template HERE; deploy/docker/README.md explains them.
$ClinicCompose = @'
# DOXamigo on a clinic PC (Docker Desktop). Installed by deploy/install.ps1 as
# C:\DOXamigo\docker-compose.yml next to C:\DOXamigo\.env (settings + secrets).
#
# The code lives ONLY inside the images. Clinic data lives in named volumes
# (database, uploads) and C:\DOXamigo\backups. Watchtower pulls new images at
# night and recreates the containers; the app container then backs up the
# database (if the update changes it), runs migrations and starts again.
#
# Never `docker compose down -v` on a clinic: -v deletes the database volume.

name: doxamigo

x-app: &app
  # One private repository, two kinds of tags: app-<channel> and web-<channel>.
  image: ${DOXAMIGO_IMAGE:-philohany12/dentalcare-app}:app-${DOXAMIGO_CHANNEL:-stable}
  restart: unless-stopped
  env_file: .env
  volumes:
    - storage:/var/www/html/storage
    - data:/var/www/html/database/data
    - ./backups:/var/www/html/storage/app/backups
  labels:
    com.centurylinklabs.watchtower.enable: "true"
  networks: [doxamigo]

services:
  app:
    <<: *app
    container_name: doxamigo_app

  worker:
    <<: *app
    container_name: doxamigo_worker
    user: "www-data"
    command: ["php", "artisan", "queue:work", "database", "--sleep=3", "--tries=3"]
    depends_on: [app]

  scheduler:
    <<: *app
    container_name: doxamigo_scheduler
    user: "www-data"
    # Heartbeat every 30 min, license clock, encrypted backup at 02:00.
    command: ["php", "artisan", "schedule:work"]
    depends_on: [app]

  web:
    image: ${DOXAMIGO_IMAGE:-philohany12/dentalcare-app}:web-${DOXAMIGO_CHANNEL:-stable}
    container_name: doxamigo_web
    restart: unless-stopped
    ports:
      - "${DOXAMIGO_PORT:-80}:80"
    volumes:
      - storage:/var/www/html/storage:ro
    depends_on: [app]
    labels:
      com.centurylinklabs.watchtower.enable: "true"
    networks: [doxamigo]

  watchtower:
    # Maintained fork of containrrr/watchtower (archived; 1.7.1 can't apply updates
    # on Docker Engine 29+). Pinned: change deliberately, after testing an update.
    image: nickfedor/watchtower:1.24.1
    container_name: doxamigo_watchtower
    restart: unless-stopped
    volumes:
      - /var/run/docker.sock:/var/run/docker.sock
    # REPO_USER / REPO_PASS: the read-only pull token for the private repository.
    # A separate file, so the token is not passed into the app containers. (A
    # bind-mounted folder can't be locked down: Docker Desktop reads it as the
    # signed-in user, not as Administrator.)
    env_file: registry.env
    environment:
      # Only update DOXamigo's own containers, never anything else on the PC.
      WATCHTOWER_LABEL_ENABLE: "true"
      # 6-field cron (with seconds), Cairo time: outside clinic hours.
      WATCHTOWER_SCHEDULE: ${DOXAMIGO_UPDATE_SCHEDULE:-0 30 3 * * *}
      TZ: Africa/Cairo
      WATCHTOWER_CLEANUP: "true"
      WATCHTOWER_TIMEOUT: 60s
    networks: [doxamigo]

volumes:
  storage:
  data:

networks:
  doxamigo:
'@

$ClinicEnvTemplate = @'
# DOXamigo clinic (Docker). Written once by install.ps1 to C:\DOXamigo\.env.
# Used by docker compose (DOXAMIGO_* lines) and passed into the containers.
# {{PLACEHOLDERS}} are filled in by install.ps1. Keep this file private.

# --- Images and updates (Watchtower) ---
# One private repository; tags app-<channel> / web-<channel>
DOXAMIGO_IMAGE={{IMAGE}}
# stable = everyone, pilot = clinics that get new versions first
DOXAMIGO_CHANNEL={{CHANNEL}}
DOXAMIGO_PORT={{PORT}}
DOXAMIGO_UPDATE_SCHEDULE=0 30 3 * * *

# --- App ---
APP_NAME=DOXamigo
APP_ENV=production
APP_KEY={{APP_KEY}}
APP_DEBUG=false
APP_TIMEZONE=Africa/Cairo
APP_URL={{APP_URL}}
APP_LOCALE=en
APP_FALLBACK_LOCALE=en
CLINIC_LAN_URL={{LAN_URL}}

LOG_CHANNEL=daily
LOG_LEVEL=warning
LOG_DAILY_DAYS=14

DB_CONNECTION=sqlite
DB_DATABASE=/var/www/html/database/data/database.sqlite

SESSION_DRIVER=database
SESSION_LIFETIME=720
QUEUE_CONNECTION=database
CACHE_STORE=database
FILESYSTEM_DISK=local
BROADCAST_CONNECTION=log
MAIL_MAILER=log

# --- License (central app) ---
LICENSE_SERVER_URL={{CENTRAL_URL}}
# Same id for every container, so they count as one PC (see HardwareFingerprint).
LICENSE_MACHINE_ID={{MACHINE_ID}}

BACKUP_DELETE_PASSWORD={{BACKUP_PASSWORD}}
'@

$CentralUrl = 'https://doxamigo-central.philopateerhanyk360.workers.dev'
$DefaultImage = 'philohany12/dentalcare-app'

$Utf8NoBom = New-Object System.Text.UTF8Encoding($false)

# Everything is also written here, so a failed install can be diagnosed.
$LogFile = Join-Path $env:TEMP 'doxamigo-install.log'

function Write-Log([string]$text) {
    try { Add-Content -LiteralPath $LogFile -Value ('[{0}] {1}' -f (Get-Date -Format 'yyyy-MM-dd HH:mm:ss'), $text) -Encoding UTF8 } catch { }
}
function Write-Step([string]$text) { Write-Host ""; Write-Host "==> $text" -ForegroundColor Cyan; Write-Log "==> $text" }
function Stop-Install([string]$text) {
    Write-Log "STOPPED: $text"
    Write-Host ""
    Write-Host $text -ForegroundColor Red
    Write-Host "Details: $LogFile" -ForegroundColor Yellow
    Read-Host 'Press Enter to close'
    exit 1
}

# Runs an outside program (docker, netsh, icacls...). Its error channel is treated
# as plain text - Docker prints download progress there - and success is judged by
# the exit code only. Inside a PS2EXE .exe, stderr would otherwise end the script.
function Invoke-Native([string]$exe, [string[]]$arguments, [switch]$Quiet, [switch]$NoLog, $InputText = $null) {
    $script:NativeOutput = New-Object System.Collections.Generic.List[string]
    if (-not $NoLog) { Write-Log "> $exe $($arguments -join ' ')" }
    $previous = $ErrorActionPreference
    $ErrorActionPreference = 'Continue'
    try {
        $handle = {
            $line = "$_"
            $script:NativeOutput.Add($line)
            if (-not $NoLog) { Write-Log "  $line" }
            if (-not $Quiet) { Write-Host $line }
        }
        if ($null -ne $InputText) {
            $InputText | & $exe @arguments 2>&1 | ForEach-Object $handle
        } else {
            & $exe @arguments 2>&1 | ForEach-Object $handle
        }
        $code = $LASTEXITCODE
    } catch {
        Write-Log "  failed to run: $($_.Exception.Message)"
        $code = 9999
    } finally {
        $ErrorActionPreference = $previous
    }
    if ($null -eq $code) { $code = 0 }
    if (-not $NoLog) { Write-Log "  exit $code" }
    return $code
}

function Read-Value([string]$prompt, [string]$default = '', [switch]$Required) {
    while ($true) {
        $suffix = if ($default) { " [$default]" } else { '' }
        $value = Read-Host "$prompt$suffix"
        if (-not $value) { $value = $default }
        $value = $value.Trim()
        if ($value -or -not $Required) { return $value }
        Write-Host '  This is required.' -ForegroundColor Yellow
    }
}

function New-RandomBase64([int]$bytes) {
    $buffer = New-Object byte[] $bytes
    [System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($buffer)
    return [Convert]::ToBase64String($buffer)
}

function Get-LanAddress {
    $configs = Get-NetIPConfiguration -ErrorAction SilentlyContinue | Where-Object { $_.IPv4DefaultGateway -and $_.NetAdapter.Status -eq 'Up' }
    foreach ($c in $configs) {
        foreach ($ip in $c.IPv4Address) {
            if ($ip.IPAddress -match '^(10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[01])\.)') { return $ip.IPAddress }
        }
    }
    return $null
}

function Test-PortFree([int]$p) {
    $listener = $null
    try {
        $listener = New-Object System.Net.Sockets.TcpListener([System.Net.IPAddress]::Any, $p)
        $listener.Start()
        return $true
    } catch { return $false } finally { if ($listener) { $listener.Stop() } }
}

function Invoke-Compose([string[]]$arguments, [switch]$AllowFailure, [switch]$Quiet, [switch]$NoLog) {
    Push-Location $Root
    try {
        $code = Invoke-Native 'docker' (@('compose') + $arguments) -Quiet:$Quiet -NoLog:$NoLog
    } finally { Pop-Location }
    if ($code -ne 0 -and -not $AllowFailure) { Stop-Install "docker compose $($arguments -join ' ') failed. Send a photo of this window to DOXamigo support." }
    return $code
}

# Safety net: an unexpected error shows a message and waits, instead of the
# window closing by itself.
trap {
    Write-Log "CRASH: $($_ | Out-String)"
    Write-Host ''
    Write-Host "Something went wrong: $($_.Exception.Message)" -ForegroundColor Red
    Write-Host "Details: $LogFile  - send this file to DOXamigo support." -ForegroundColor Yellow
    Read-Host 'Press Enter to close'
    exit 1
}

# ---------------------------------------------------------------------------
Write-Log "DOXamigo installer started on $env:COMPUTERNAME"
$principal = New-Object Security.Principal.WindowsPrincipal([Security.Principal.WindowsIdentity]::GetCurrent())
if (-not $principal.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) { Stop-Install 'Please run the installer as Administrator (right-click > Run as administrator).' }

Write-Host '=============================================' -ForegroundColor Cyan
Write-Host ' DOXamigo clinic installer' -ForegroundColor Cyan
Write-Host '=============================================' -ForegroundColor Cyan

$Root = Read-Value 'Install folder' 'C:\DOXamigo'
New-Item -ItemType Directory -Force -Path $Root, (Join-Path $Root 'backups') | Out-Null
$EnvFile = Join-Path $Root '.env'
# Update account for Watchtower (REPO_USER / REPO_PASS). Read by docker compose,
# which runs as Administrator, so it can be locked to Administrators.
$RegistryEnv = Join-Path $Root 'registry.env'
# Older installer versions kept it here (read only to resume such an install).
$OldRegistryConfig = Join-Path $Root 'registry\config.json'
# Written only when a first install has fully finished. A folder with settings
# but no flag is a half-finished install: it is resumed, not treated as an update.
$DoneFlag = Join-Path $Root 'installed.flag'
$IsUpdate = Test-Path -LiteralPath $DoneFlag

# 1. PC check ----------------------------------------------------------------
Write-Step 'Checking this PC'
$cpu = Get-CimInstance Win32_Processor | Select-Object -First 1
$cs = Get-CimInstance Win32_ComputerSystem
$virtOk = $cs.HypervisorPresent -or $cpu.VirtualizationFirmwareEnabled
if (-not $virtOk) {
    Write-Host 'Hardware virtualization is OFF, so Docker cannot run on this PC.' -ForegroundColor Yellow
    Write-Host 'Either enable "Intel VT-x" / "AMD SVM" in the BIOS, or install with DOXamigo-Setup.exe (no Docker needed).' -ForegroundColor Yellow
    if ((Read-Host 'Continue anyway? (y/N)') -notmatch '^[Yy]') { exit 1 }
}
$ramGb = [math]::Round($cs.TotalPhysicalMemory / 1GB, 1)
$freeGb = [math]::Round((Get-PSDrive -Name ($Root.Substring(0, 1))).Free / 1GB, 1)
if ($ramGb -lt 6) { Write-Host "Only $ramGb GB of memory: Docker needs about 2 GB on its own; DOXamigo may be slow." -ForegroundColor Yellow }
if ($freeGb -lt 25) { Write-Host "Only $freeGb GB free on the install drive (25 GB recommended)." -ForegroundColor Yellow }

# 2. Docker Desktop -----------------------------------------------------------
Write-Step 'Docker Desktop'
$dockerExe = 'C:\Program Files\Docker\Docker\Docker Desktop.exe'
if (-not (Get-Command docker -ErrorAction SilentlyContinue)) {
    $installer = Join-Path $env:TEMP 'DockerDesktopInstaller.exe'
    Write-Host 'Downloading Docker Desktop (about 500 MB)...'
    [Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
    Invoke-WebRequest -Uri 'https://desktop.docker.com/win/main/amd64/Docker%20Desktop%20Installer.exe' -OutFile $installer -UseBasicParsing
    Write-Host 'Installing Docker Desktop (several minutes)...'
    $p = Start-Process -FilePath $installer -ArgumentList 'install', '--quiet', '--accept-license' -Wait -PassThru
    if ($p.ExitCode -ne 0 -and $p.ExitCode -ne 3010) { Stop-Install "Docker Desktop failed to install (code $($p.ExitCode))." }
    $env:Path += ';C:\Program Files\Docker\Docker\resources\bin'
}
if (Test-Path -LiteralPath $dockerExe) { Start-Process -FilePath $dockerExe -ErrorAction SilentlyContinue }

Write-Host 'Waiting for Docker to start...'
$deadline = (Get-Date).AddMinutes(10)
while ($true) {
    if ((Invoke-Native 'docker' @('info') -Quiet) -eq 0) { break }
    if ((Get-Date) -gt $deadline) { Stop-Install 'Docker did not start within 10 minutes. Restart the PC, open Docker Desktop once, then run this installer again.' }
    Start-Sleep -Seconds 5
}

# Docker Desktop must start with Windows (it starts after this user signs in).
$settings = Join-Path $env:APPDATA 'Docker\settings-store.json'
if (Test-Path -LiteralPath $settings) {
    try {
        $json = Get-Content -LiteralPath $settings -Raw | ConvertFrom-Json
        if ($json.PSObject.Properties['AutoStart']) { $json.AutoStart = $true } else { $json | Add-Member -NotePropertyName AutoStart -NotePropertyValue $true }
        [System.IO.File]::WriteAllText($settings, ($json | ConvertTo-Json -Depth 10), $Utf8NoBom)
    } catch { Write-Host 'Could not switch on "Start Docker Desktop when you sign in"; please tick it in Docker Desktop > Settings.' -ForegroundColor Yellow }
}

# 3. Settings -----------------------------------------------------------------
function Get-EnvValue([string]$key) {
    if (-not (Test-Path -LiteralPath $EnvFile)) { return '' }
    $hit = Select-String -LiteralPath $EnvFile -Pattern "^$([regex]::Escape($key))=(.*)$" | Select-Object -First 1
    if ($hit) { return $hit.Matches[0].Groups[1].Value.Trim() } else { return '' }
}
function Set-EnvValue([string]$key, [string]$value) {
    $lines = [System.IO.File]::ReadAllLines($EnvFile)
    $found = $false
    for ($i = 0; $i -lt $lines.Count; $i++) {
        if ($lines[$i] -match "^$([regex]::Escape($key))=") { $lines[$i] = "$key=$value"; $found = $true }
    }
    if (-not $found) { $lines += "$key=$value" }
    [System.IO.File]::WriteAllLines($EnvFile, [string[]]$lines, $Utf8NoBom)
}
function Connect-Registry([string]$user, [string]$token) {
    # Watchtower gets REPO_USER / REPO_PASS from registry.env; this install's own pull uses docker login.
    [System.IO.File]::WriteAllText($RegistryEnv, "REPO_USER=$user`r`nREPO_PASS=$token`r`n", $Utf8NoBom)
    return ((Invoke-Native 'docker' @('login', '-u', $user, '--password-stdin') -InputText $token) -eq 0)
}

$enrollment = ''
if ($IsUpdate) {
    Write-Step 'Existing installation found: updating it (your data is kept)'
} else {
    if (Test-Path -LiteralPath $EnvFile) {
        Write-Step 'A previous install did not finish: continuing it (its settings are kept)'
    }
    Write-Step 'Clinic details'
    $clinicName = (Read-Value 'Clinic name' -Required).Replace('"', '')
    do { $adminEmail = Read-Value 'Admin email (used to log in)' -Required } until ($adminEmail -match '^[^@\s]+@[^@\s]+\.[^@\s]+$')
    $enrollment = Read-Value 'Enrollment code from DOXamigo (DXA-XXXX-XXXX-XXXX), or Enter to skip'

    if (-not (Test-Path -LiteralPath $EnvFile)) {
        $Port = 80
        if (-not (Test-PortFree 80)) {
            Write-Host 'Port 80 is used by another program (often IIS or Skype); using 8080.' -ForegroundColor Yellow
            $Port = 8080
        }
        $lan = Get-LanAddress
        $suffix = if ($Port -eq 80) { '' } else { ":$Port" }
        $values = @{
            '{{IMAGE}}'           = $DefaultImage
            '{{CHANNEL}}'         = 'pilot'
            '{{PORT}}'            = "$Port"
            '{{APP_KEY}}'         = 'base64:' + (New-RandomBase64 32)
            '{{APP_URL}}'         = $(if ($lan) { "http://$lan$suffix" } else { "http://localhost$suffix" })
            '{{LAN_URL}}'         = $(if ($lan) { "http://$lan$suffix" } else { '' })
            '{{CENTRAL_URL}}'     = $CentralUrl
            '{{MACHINE_ID}}'      = ((New-RandomBase64 18) -replace '[^A-Za-z0-9]', '')
            '{{BACKUP_PASSWORD}}' = (New-RandomBase64 18)
        }
        $envText = $ClinicEnvTemplate
        foreach ($k in $values.Keys) { $envText = $envText.Replace($k, $values[$k]) }
        [System.IO.File]::WriteAllText($EnvFile, $envText, $Utf8NoBom)
    }

    # Update account: reuse the one saved by an unfinished install if it still works.
    $connected = $false
    try {
        if (Test-Path -LiteralPath $RegistryEnv) {
            $text = [System.IO.File]::ReadAllText($RegistryEnv)
            $user = [regex]::Match($text, '(?m)^REPO_USER=(.+)$').Groups[1].Value.Trim()
            $token = [regex]::Match($text, '(?m)^REPO_PASS=(.+)$').Groups[1].Value.Trim()
            if ($user -and $token) { $connected = Connect-Registry $user $token }
        } elseif (Test-Path -LiteralPath $OldRegistryConfig) {
            $saved = (Get-Content -LiteralPath $OldRegistryConfig -Raw | ConvertFrom-Json).auths.'https://index.docker.io/v1/'.auth
            $pair = [Text.Encoding]::ASCII.GetString([Convert]::FromBase64String($saved)).Split(':', 2)
            if ($pair.Count -eq 2) { $connected = Connect-Registry $pair[0] $pair[1] }
        }
    } catch { $connected = $false }
    # The old locked registry folder is no longer used.
    if (Test-Path -LiteralPath (Split-Path -Parent $OldRegistryConfig)) {
        Invoke-Native 'cmd' @('/c', 'rmdir', '/s', '/q', (Split-Path -Parent $OldRegistryConfig)) -Quiet | Out-Null
    }
    while (-not $connected) {
        $registryUser = Read-Value 'Update account (Docker Hub user)' 'philohany12'
        $registryToken = Read-Value 'Update token (read-only, from DOXamigo)' -Required
        $connected = Connect-Registry $registryUser $registryToken
        if (-not $connected) { Write-Host 'That account/token was not accepted. Check it and try again.' -ForegroundColor Yellow }
    }
}

$Port = [int]$(if (Get-EnvValue 'DOXAMIGO_PORT') { Get-EnvValue 'DOXAMIGO_PORT' } else { 80 })
$image = $(if (Get-EnvValue 'DOXAMIGO_IMAGE') { Get-EnvValue 'DOXAMIGO_IMAGE' } else { $DefaultImage })

# Which release line this clinic follows. Check it exists before downloading.
$channel = Get-EnvValue 'DOXAMIGO_CHANNEL'
if (-not $IsUpdate) { $channel = Read-Value 'Update channel (pilot = test clinics, stable = everyone)' $(if ($channel) { $channel } else { 'pilot' }) }
while ((Invoke-Native 'docker' @('manifest', 'inspect', "$image`:app-$channel") -Quiet) -ne 0) {
    Write-Host "No DOXamigo version is published on the '$channel' channel yet (or the update token cannot see it)." -ForegroundColor Yellow
    $channel = Read-Value 'Update channel (pilot / stable)' $(if ($channel -eq 'stable') { 'pilot' } else { 'stable' })
}
Set-EnvValue 'DOXAMIGO_CHANNEL' $channel

# Only DOXamigo's own folders: the settings files are private.
Invoke-Native 'icacls' @($EnvFile, '/inheritance:r', '/grant:r', 'SYSTEM:F', 'Administrators:F') -Quiet | Out-Null
Invoke-Native 'icacls' @($RegistryEnv, '/inheritance:r', '/grant:r', 'SYSTEM:F', 'Administrators:F') -Quiet | Out-Null

[System.IO.File]::WriteAllText((Join-Path $Root 'docker-compose.yml'), $ClinicCompose, $Utf8NoBom)

# 4. Start --------------------------------------------------------------------
Write-Step 'Downloading DOXamigo and starting it (first time: several minutes)'
Invoke-Compose @('pull') | Out-Null
Invoke-Compose @('up', '-d', '--remove-orphans') | Out-Null

Write-Host 'Waiting for the database to be ready...'
$deadline = (Get-Date).AddMinutes(5)
while ((Invoke-Compose @('exec', '-T', 'app', 'php', 'artisan', 'migrate:status') -AllowFailure -Quiet) -ne 0) {
    if ((Get-Date) -gt $deadline) { Stop-Install 'DOXamigo did not start. Run: docker compose -f C:\DOXamigo\docker-compose.yml logs app   and send the output to support.' }
    Start-Sleep -Seconds 5
}

$login = ''
if (-not $IsUpdate) {
    Write-Step 'Creating the clinic and its admin'
    $file = '/var/www/html/storage/app/first-login.txt'
    Invoke-Compose @('exec', '-T', '-u', 'www-data', 'app', 'php', 'artisan', 'clinic:install', "--clinic=$clinicName", "--admin-email=$adminEmail", "--credentials-file=$file") | Out-Null
    Push-Location $Root
    try {
        # -NoLog: the temporary password must not end up in the log file.
        Invoke-Native 'docker' @('compose', 'exec', '-T', 'app', 'cat', $file) -Quiet -NoLog | Out-Null
        $login = $script:NativeOutput -join "`r`n"
        Invoke-Native 'docker' @('compose', 'exec', '-T', 'app', 'rm', '-f', $file) -Quiet | Out-Null
    } finally { Pop-Location }

    if ($enrollment) {
        Write-Step 'Activating the license'
        if ((Invoke-Compose @('exec', '-T', '-u', 'www-data', 'app', 'php', 'artisan', 'license:activate', $enrollment) -AllowFailure) -ne 0) {
            Write-Host 'Activation failed (no internet?). Enter the code later on the License page.' -ForegroundColor Yellow
        }
    }
}

# 5. Network, power, shortcut ---------------------------------------------------
Write-Step 'Opening the firewall for the clinic network'
Invoke-Native 'netsh' @('advfirewall', 'firewall', 'delete', 'rule', 'name=DOXamigo') -Quiet | Out-Null
Invoke-Native 'netsh' @('advfirewall', 'firewall', 'add', 'rule', 'name=DOXamigo', 'dir=in', 'action=allow', 'protocol=TCP', "localport=$Port", 'profile=private,domain') -Quiet | Out-Null
Invoke-Native 'powercfg' @('/change', 'standby-timeout-ac', '0') -Quiet | Out-Null
Invoke-Native 'powercfg' @('/change', 'hibernate-timeout-ac', '0') -Quiet | Out-Null

$suffix = if ($Port -eq 80) { '' } else { ":$Port" }
$desktop = [Environment]::GetFolderPath('CommonDesktopDirectory')
[System.IO.File]::WriteAllText((Join-Path $desktop 'DOXamigo.url'), "[InternetShortcut]`r`nURL=http://localhost$suffix/admin`r`n", (New-Object System.Text.ASCIIEncoding))

# Optional remote support (key typed in, never stored in this installer).
if (-not $IsUpdate -and -not (Get-Command tailscale -ErrorAction SilentlyContinue)) {
    $tsKey = Read-Value 'Tailscale key for remote support (Enter to skip)'
    if ($tsKey) {
        $ts = Join-Path $env:TEMP 'tailscale-setup.exe'
        Invoke-WebRequest -Uri 'https://pkgs.tailscale.com/stable/tailscale-setup-latest.exe' -OutFile $ts -UseBasicParsing
        Start-Process -FilePath $ts -ArgumentList '/quiet' -Wait
        $tsExe = Join-Path $env:ProgramFiles 'Tailscale\tailscale.exe'
        if (Test-Path -LiteralPath $tsExe) { Invoke-Native $tsExe @('up', "--authkey=$tsKey", '--unattended') -NoLog | Out-Null }
    }
}

# 6. Done ----------------------------------------------------------------------
[System.IO.File]::WriteAllText($DoneFlag, "Installed $(Get-Date -Format s)`r`n", $Utf8NoBom)
$lan = Get-LanAddress
Write-Host ''
Write-Host '=============================================' -ForegroundColor Green
Write-Host ' DOXamigo is ready' -ForegroundColor Green
Write-Host '=============================================' -ForegroundColor Green
if ($login) {
    Write-Host $login -ForegroundColor White
    Write-Host 'WRITE THE PASSWORD DOWN NOW - it is not shown again.' -ForegroundColor Yellow
}
Write-Host "On this PC:     http://localhost$suffix/admin  (desktop shortcut: DOXamigo)"
if ($lan) { Write-Host "Other devices:  http://$lan$suffix   (same Wi-Fi / network)" }
Write-Host 'Updates install automatically every night at 03:30.'
Write-Host 'Keep this PC on during clinic hours, and signed in to Windows (Docker starts after sign-in).'
Read-Host 'Press Enter to close'

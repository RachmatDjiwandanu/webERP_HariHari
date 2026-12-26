# Stop MariaDB portable untuk development lokal.
# Lokasi instalasi dibaca dari environment variable MARIADB_HOME (default: E:\Tools\mariadb).
param(
    [string]$MariaDbHome = $(if ($env:MARIADB_HOME) { $env:MARIADB_HOME } else { 'E:\Tools\mariadb' })
)

$ErrorActionPreference = 'Stop'

$admin = Join-Path $MariaDbHome 'bin\mariadb-admin.exe'
$config = Join-Path $MariaDbHome 'my.ini'

if (-not (Test-Path $admin)) {
    Write-Error "MariaDB tidak ditemukan di '$MariaDbHome'."
    exit 1
}

# peringatan dari mariadb-admin ditulis ke stderr; jangan sampai dianggap error oleh PowerShell.
$ErrorActionPreference = 'Continue'
& $admin "--defaults-file=$config" -u root shutdown 2>&1 | Out-Null
if ($LASTEXITCODE -eq 0) {
    Write-Host 'Database dihentikan.'
} else {
    Write-Error "Gagal menghentikan database (exit code $LASTEXITCODE)."
    exit 1
}

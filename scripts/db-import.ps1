# Impor ulang database db_hari_hari dari file SQL proyek.
# PERINGATAN: seluruh data di database db_hari_hari akan dihapus lalu dibuat ulang.
param(
    [string]$MariaDbHome = $(if ($env:MARIADB_HOME) { $env:MARIADB_HOME } else { 'E:\Tools\mariadb' }),
    [string]$SqlFile = (Join-Path $PSScriptRoot '..\backend\database\db_hari_hari.sql'),
    [string]$Database = 'db_hari_hari',
    [switch]$Force
)

$ErrorActionPreference = 'Stop'

if (-not (Test-Path $SqlFile)) {
    Write-Error "File SQL tidak ditemukan: $SqlFile"
    exit 1
}

& (Join-Path $PSScriptRoot 'db-start.ps1') -MariaDbHome $MariaDbHome

if (-not $Force) {
    $answer = Read-Host "Semua data di database '$Database' akan dihapus. Lanjutkan? (y/N)"
    if ($answer -notin @('y', 'Y')) {
        Write-Host 'Dibatalkan.'
        exit 0
    }
}

$mysql = Join-Path $MariaDbHome 'bin\mariadb.exe'
$sqlPath = (Resolve-Path $SqlFile).Path -replace '\\', '/'

# mariadb.exe menulis peringatan SSL ke stderr; jangan sampai dianggap error oleh PowerShell.
$ErrorActionPreference = 'Continue'

& $mysql -h 127.0.0.1 -P 3306 -u root -e "DROP DATABASE IF EXISTS ``$Database``; CREATE DATABASE ``$Database`` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;" 2>&1 | Out-Null
if ($LASTEXITCODE -ne 0) {
    Write-Error 'Gagal membuat ulang database.'
    exit 1
}

& $mysql -h 127.0.0.1 -P 3306 -u root $Database -e "SOURCE $sqlPath" 2>&1 | Out-Null
if ($LASTEXITCODE -ne 0) {
    Write-Error 'Gagal mengimpor file SQL.'
    exit 1
}

Write-Host "Database '$Database' berhasil diimpor dari $SqlFile"

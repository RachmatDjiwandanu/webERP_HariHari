# Start MariaDB portable untuk development lokal.
# Lokasi instalasi dibaca dari environment variable MARIADB_HOME (default: E:\Tools\mariadb).
param(
    [string]$MariaDbHome = $(if ($env:MARIADB_HOME) { $env:MARIADB_HOME } else { 'E:\Tools\mariadb' }),
    [int]$Port = 3306
)

$ErrorActionPreference = 'Stop'

function Test-DbPort {
    param([int]$PortNumber)
    $client = New-Object System.Net.Sockets.TcpClient
    try {
        $client.Connect('127.0.0.1', $PortNumber)
        return $true
    } catch {
        return $false
    } finally {
        $client.Close()
    }
}

if (Test-DbPort -Port $Port) {
    Write-Host "Database sudah berjalan di 127.0.0.1:$Port"
    exit 0
}

$daemon = Join-Path $MariaDbHome 'bin\mariadbd.exe'
$config = Join-Path $MariaDbHome 'my.ini'

if (-not (Test-Path $daemon)) {
    Write-Error "MariaDB tidak ditemukan di '$MariaDbHome'. Pasang MariaDB portable atau set environment variable MARIADB_HOME."
    exit 1
}

Start-Process -FilePath $daemon -ArgumentList "--defaults-file=$config" -WindowStyle Hidden

for ($i = 0; $i -lt 40; $i++) {
    Start-Sleep -Milliseconds 500
    if (Test-DbPort -Port $Port) {
        Write-Host "Database berjalan di 127.0.0.1:$Port"
        exit 0
    }
}

Write-Error "Database gagal start dalam 20 detik. Cek log di '$MariaDbHome\data\*.err'."
exit 1

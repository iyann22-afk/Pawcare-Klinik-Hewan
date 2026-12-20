$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
$bin = (Get-ChildItem 'C:\laragon\bin\mysql\*\bin\mysqld.exe' -ErrorAction SilentlyContinue | Sort-Object FullName -Descending | Select-Object -First 1).DirectoryName
if (!$bin) { $bin = Split-Path (Get-Command mysqld.exe).Source }
$mysql = Join-Path $bin 'mysqld.exe'
$runtime = Join-Path $PSScriptRoot '.runtime'
$data = Join-Path $runtime 'data'
New-Item -ItemType Directory -Force -Path $runtime | Out-Null
$seed = Join-Path $runtime 'start.sql'
$passfile = Join-Path $runtime 'db.key'
if (!(Test-Path $passfile)) {
    if (Test-Path $data) { throw 'Kunci DB lokal tidak ada. Periksa folder .runtime.' }
    [IO.File]::WriteAllText($passfile,[guid]::NewGuid().ToString('N'))
}
$pw = [IO.File]::ReadAllText($passfile).Trim()
if ($pw -notmatch '^[0-9a-f]{32}$') {throw 'Kunci lokal tidak valid.'}
$opts = @('--no-defaults', "--datadir=$data",'--bind-address=127.0.0.1','--port=3316','--mysqlx=OFF','--innodb-buffer-pool-size=64M','--max-connections=30')
if (!(Test-Path "$data\mysql")) {
    & $mysql @opts --initialize-insecure --console
    if ($LASTEXITCODE) { throw 'Inisialisasi MySQL gagal.' }
}
function Test-KlinikPort([int]$port) {
    $tcp=New-Object Net.Sockets.TcpClient
    try { return $tcp.ConnectAsync('127.0.0.1',$port).Wait(350) -and $tcp.Connected } catch {return $false} finally {$tcp.Dispose()}
}
if (!(Test-KlinikPort 3316)) {
    $rootpw = [guid]::NewGuid().ToString('N')
    [IO.File]::WriteAllText((Join-Path $runtime 'admin.cnf'),"[client]`r`nuser=root`r`npassword=$rootpw`r`nport=3316`r`nhost=127.0.0.1`r`n")
    [IO.File]::WriteAllText($seed, @"
ALTER USER 'root'@'localhost' IDENTIFIED BY '$rootpw';
CREATE DATABASE IF NOT EXISTS klinik_25781025 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS klinik_25781025_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'klinik'@'127.0.0.1' IDENTIFIED BY '$pw';
GRANT SELECT,INSERT,UPDATE,CREATE,REFERENCES ON klinik_25781025.* TO 'klinik'@'127.0.0.1';
GRANT SELECT,INSERT,UPDATE,CREATE,REFERENCES ON klinik_25781025_test.* TO 'klinik'@'127.0.0.1';
"@)
    $arguments = (($opts + @("--init-file=$seed","--console")) | ForEach-Object {'"'+$_+'"'}) -join ' '
    $dbProcess=Start-Process -FilePath $mysql -ArgumentList $arguments -WindowStyle Hidden -PassThru -RedirectStandardError "$runtime\startup.log"
    for ($j=0;$j -lt 80 -and !(Test-KlinikPort 3316);$j++) {Start-Sleep -Milliseconds 400; if($dbProcess.HasExited){break}}
    if (!(Test-KlinikPort 3316)) {throw 'MySQL belum siap. Periksa .runtime\startup.log'}
}
Write-Host 'MySQL lokal siap di 127.0.0.1:3316'
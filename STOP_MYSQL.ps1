Set-Location $PSScriptRoot
$bin=(Get-ChildItem 'C:\laragon\bin\mysql\*\bin\mysqladmin.exe' -ErrorAction SilentlyContinue | Sort-Object FullName -Descending | Select-Object -First 1).FullName
if (!$bin) { $bin=(Get-Command mysqladmin.exe).Source }
if (Test-Path '.runtime\admin.cnf') { & $bin "--defaults-extra-file=$PSScriptRoot\.runtime\admin.cnf" shutdown }

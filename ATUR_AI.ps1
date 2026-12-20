Set-Location $PSScriptRoot
$model=Read-Host 'Nama model dari dosen (kosong untuk mendeteksi jika hanya ada satu)'
$key=Read-Host 'API key OmniRoute (tersembunyi)' -AsSecureString
$cred=New-Object System.Net.NetworkCredential('local',$key)
@($cred.Password,$model) | php bin/omni.php
Remove-Variable cred,key

param([string]$PhpPath,[string]$MysqlBin)
$ErrorActionPreference='Stop'
$projectPath=$PSScriptRoot
$backendPath=Join-Path $projectPath 'backend'
$frontendPath=Join-Path $projectPath 'frontend'
if(-not $PhpPath){$found=Get-Command php -ErrorAction SilentlyContinue;if($found){$PhpPath=$found.Source}else{$PhpPath=(Get-ChildItem -Path 'C:\laragon\bin\php\*\php.exe' -ErrorAction SilentlyContinue | Select-Object -Last 1).FullName}}
if(-not $PhpPath -or -not(Test-Path -LiteralPath $PhpPath)){throw 'PHP 8.3+ tidak ditemukan. Gunakan -PhpPath dengan path php.exe.'}
if(-not $MysqlBin){$found=Get-Command mysqld -ErrorAction SilentlyContinue;if($found){$MysqlBin=Split-Path $found.Source}else{$MysqlBin=(Get-ChildItem -Path 'C:\laragon\bin\mysql\*\bin\mysqld.exe' -ErrorAction SilentlyContinue | Select-Object -Last 1).DirectoryName}}
if(-not(Test-Path -LiteralPath (Join-Path $backendPath '.env'))){throw 'Buat backend/.env mengikuti README.md terlebih dahulu.'}
if(-not(Test-Path -LiteralPath (Join-Path $backendPath 'vendor\autoload.php'))){throw 'Jalankan composer install di backend terlebih dahulu.'}
if(-not(Test-Path -LiteralPath (Join-Path $frontendPath 'node_modules\vite\bin\vite.js'))){Push-Location $frontendPath;try{npm install;if($LASTEXITCODE -ne 0){throw 'npm install gagal.'}}finally{Pop-Location}}
$runtimePath=Join-Path $backendPath 'storage\local-processes.json'
$records=@()
if(Test-Path -LiteralPath $runtimePath){$records=@((Get-Content -LiteralPath $runtimePath -Raw | ConvertFrom-Json) | Where-Object kind)}
function Record-Process($process,$kind){$script:records+=@{id=$process.Id;started=$process.StartTime.ToUniversalTime().ToString('o');kind=$kind};$script:records | ConvertTo-Json -Depth 5 | Set-Content -LiteralPath $runtimePath}
function Test-SmartPos([int]$port) {
 try {
  $health=Invoke-RestMethod -Uri "http://127.0.0.1:$port/api/health" -TimeoutSec 2
  return $health.status -eq 'ok' -and $health.app -eq 'SmartPOS'
 } catch { return $false }
}
function Get-SmartPosPort([int[]]$ports) {
 $available=$null
 foreach($port in $ports){
  if(Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue){
   if(Test-SmartPos $port){return $port}
  } elseif($null -eq $available) {
   $available=$port
  }
 }
 if($null -ne $available){return $available}
 throw "Tidak ada port SmartPOS yang tersedia di $($ports -join ', ')."
}
$backendPort=Get-SmartPosPort @(8000,8001)
$frontendPort=Get-SmartPosPort @(5173,5174)
if(-not(Get-NetTCPConnection -LocalPort 3308 -State Listen -ErrorAction SilentlyContinue)){
 $dataPath=Join-Path $backendPath 'storage\mysql'
 if(-not(Test-Path -LiteralPath (Join-Path $dataPath 'auto.cnf'))){throw 'Database MySQL lokal belum diinisialisasi. Ikuti panduan README atau gunakan Docker Compose.'}
 if(-not $MysqlBin){throw 'MySQL tidak ditemukan. Gunakan -MysqlBin.'}
 $basePath=Split-Path $MysqlBin
 $process=Start-Process -FilePath (Join-Path $MysqlBin 'mysqld.exe') -ArgumentList "--no-defaults --basedir=`"$basePath`" --datadir=`"$dataPath`" --port=3308 --bind-address=127.0.0.1 --mysqlx=OFF" -WindowStyle Hidden -PassThru
 Record-Process $process 'mysql'
 for($i=0;$i -lt 40;$i++){if(Get-NetTCPConnection -LocalPort 3308 -State Listen -ErrorAction SilentlyContinue){break};Start-Sleep -Milliseconds 250}
}
if(-not(Get-NetTCPConnection -LocalPort $backendPort -State Listen -ErrorAction SilentlyContinue)){$process=Start-Process -FilePath $PhpPath -WorkingDirectory $backendPath -ArgumentList "artisan serve --host=127.0.0.1 --port=$backendPort --tries=1" -WindowStyle Hidden -PassThru;Record-Process $process 'backend'}
if(-not(Get-NetTCPConnection -LocalPort $frontendPort -State Listen -ErrorAction SilentlyContinue)){
 $nodePath=(Get-Command node).Source
 $previousTarget=$env:SMARTPOS_API_TARGET
 try {
  $env:SMARTPOS_API_TARGET="http://127.0.0.1:$backendPort"
  $process=Start-Process -FilePath $nodePath -WorkingDirectory $frontendPath -ArgumentList "node_modules/vite/bin/vite.js --host 127.0.0.1 --port $frontendPort" -WindowStyle Hidden -PassThru
  Record-Process $process 'frontend'
 } finally { $env:SMARTPOS_API_TARGET=$previousTarget }
}
for($i=0;$i -lt 40;$i++){
 if(Test-SmartPos $frontendPort){Write-Host "SmartPOS siap: http://127.0.0.1:$frontendPort/";Write-Host 'Akun demo: owner@smartpos.test / SmartPOS123!';exit 0}
 Start-Sleep -Milliseconds 250
}
throw "Server belum siap. Periksa backend/storage/logs/laravel.log dan port $backendPort/$frontendPort."

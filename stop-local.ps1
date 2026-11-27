param([string]$MysqlBin)
$ErrorActionPreference='Stop'
$runtimePath=Join-Path $PSScriptRoot 'backend\storage\local-processes.json'
if(-not(Test-Path -LiteralPath $runtimePath)){Write-Host 'Tidak ada proses yang dicatat oleh start-local.ps1.';exit 0}
$records=@(Get-Content -LiteralPath $runtimePath -Raw | ConvertFrom-Json)
function Get-OwnedDescendants([int]$parentId) {
 foreach($child in @(Get-CimInstance Win32_Process -Filter "ParentProcessId = $parentId")) {
  $child
  Get-OwnedDescendants $child.ProcessId
 }
}
foreach($record in ($records | Where-Object {$_.kind -ne 'mysql'})){
 $process=Get-Process -Id $record.id -ErrorAction SilentlyContinue
 if($process -and $process.StartTime.ToUniversalTime().Ticks -eq ([datetime]$record.started).ToUniversalTime().Ticks){
  $descendants=@(Get-OwnedDescendants $process.Id)
  Stop-Process -Id $process.Id -ErrorAction SilentlyContinue
  [array]::Reverse($descendants)
  foreach($child in $descendants){Stop-Process -Id $child.ProcessId -ErrorAction SilentlyContinue}
 }
}
foreach($record in ($records | Where-Object {$_.kind -eq 'mysql'})){
 $process=Get-Process -Id $record.id -ErrorAction SilentlyContinue
 if($process -and $process.StartTime.ToUniversalTime().Ticks -eq ([datetime]$record.started).ToUniversalTime().Ticks){$binPath=Split-Path $process.Path;& (Join-Path $binPath 'mysqladmin.exe') --host=127.0.0.1 --port=3308 --user=root shutdown;if($LASTEXITCODE -ne 0){throw 'MySQL gagal shutdown secara bersih.'}}
}
Set-Content -LiteralPath $runtimePath -Value '[]'
Write-Host 'Server SmartPOS yang dicatat sudah dihentikan. Database tetap tersimpan.'

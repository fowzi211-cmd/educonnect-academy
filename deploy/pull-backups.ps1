<#
Copies the newest server backup to this PC, so losing the server does not lose the data.

Run it by hand:        powershell -ExecutionPolicy Bypass -File deploy\pull-backups.ps1 -Server 1.2.3.4
Run it every morning:  add  -Schedule  once (it registers a daily 04:30 Windows task).

It logs in as the read-only user "backupfetch" with its own key (see deploy/BACKUP.md), never as root.
#>
param(
    [Parameter(Mandatory = $true)][string]$Server,
    [string]$User = 'backupfetch',
    [string]$RemoteDir = '/var/www/nadacenter/storage/backups',
    [string]$LocalDir = (Join-Path $env:USERPROFILE 'Documents\nadacenter-backups'),
    [string]$Key = (Join-Path $env:USERPROFILE '.ssh\nadacenter_backup'),
    [int]$KeepDays = 60,
    [switch]$Schedule
)

$ErrorActionPreference = 'Stop'
New-Item -ItemType Directory -Force $LocalDir | Out-Null
$log = Join-Path $LocalDir 'pull.log'
function Log($m) { "$(Get-Date -Format 's')  $m" | Tee-Object -FilePath $log -Append | Write-Host }

if ($Schedule) {
    $action = New-ScheduledTaskAction -Execute 'powershell.exe' -Argument "-NoProfile -ExecutionPolicy Bypass -File `"$PSCommandPath`" -Server $Server"
    $trigger = New-ScheduledTaskTrigger -Daily -At 4:30am
    $settings = New-ScheduledTaskSettingsSet -StartWhenAvailable
    Register-ScheduledTask -TaskName 'NadaCenterBackupPull' -Action $action -Trigger $trigger -Settings $settings -Force | Out-Null
    Log 'Scheduled: every day at 04:30 (or at the next start if the PC was off).'
}

$sshOptions = @('-i', $Key, '-o', 'BatchMode=yes', '-o', 'StrictHostKeyChecking=accept-new')

# The newest backup is the last name in the listing (names are date-stamped).
$newest = (& ssh @sshOptions "$User@$Server" "ls -1 $RemoteDir/backup_*.zip | tail -1").Trim()
if (-not $newest) { Log 'FAILED: no backup found on the server.'; exit 1 }

$name = Split-Path $newest -Leaf
$target = Join-Path $LocalDir $name

if (Test-Path $target) {
    Log "Already have $name."
} else {
    & scp @sshOptions "$User@${Server}:$newest" "$target.part"
    if ($LASTEXITCODE -ne 0) { Log 'FAILED: copy did not finish.'; exit 1 }

    # Prove the copy is a whole zip before keeping it.
    try {
        Add-Type -AssemblyName System.IO.Compression.FileSystem
        $zip = [IO.Compression.ZipFile]::OpenRead("$target.part")
        $hasDb = $zip.Entries | Where-Object { $_.FullName -eq 'database.sqlite' }
        $zip.Dispose()
        if (-not $hasDb) { throw 'database.sqlite missing' }
    } catch {
        Remove-Item "$target.part" -Force
        Log "FAILED: the copied file is not a valid backup ($_)."
        exit 1
    }

    Move-Item "$target.part" $target
    Log ("Saved {0} ({1:N1} MB)." -f $name, ((Get-Item $target).Length / 1MB))
}

Get-ChildItem $LocalDir -Filter 'backup_*.zip' | Where-Object { $_.LastWriteTime -lt (Get-Date).AddDays(-$KeepDays) } | ForEach-Object {
    Remove-Item $_.FullName -Force
    Log "Removed old copy $($_.Name)."
}

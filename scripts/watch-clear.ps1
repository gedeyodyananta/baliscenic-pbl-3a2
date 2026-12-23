# ============================================================
# Auto Cache Clearer - PencarianWisata
# Otomatis clear cache Laravel setiap ada file yang berubah
# ============================================================

$projectPath = "C:\laragon\www\PencarianWisata"
$phpExe     = "C:\laragon\bin\php\php-8.5.11-Win32-vs17-x64\php.exe"
$artisan    = "$projectPath\artisan"

# Folder yang dipantau
$watchPaths = @(
    "$projectPath\config",
    "$projectPath\resources\views",
    "$projectPath\app"
)

Write-Host ""
Write-Host "======================================" -ForegroundColor Cyan
Write-Host "  Laravel Auto Cache Clearer" -ForegroundColor Cyan
Write-Host "  Project: PencarianWisata" -ForegroundColor Cyan
Write-Host "======================================" -ForegroundColor Cyan
Write-Host "  Memantau perubahan file..." -ForegroundColor Green
Write-Host "  Tekan Ctrl+C untuk berhenti." -ForegroundColor Yellow
Write-Host ""

# Buat FileSystemWatcher untuk setiap folder
$watchers = @()
foreach ($path in $watchPaths) {
    $watcher = New-Object System.IO.FileSystemWatcher
    $watcher.Path = $path
    $watcher.Filter = "*.*"
    $watcher.IncludeSubdirectories = $true
    $watcher.EnableRaisingEvents = $true
    $watchers += $watcher
}

# Timer debounce: hindari clear berulang kalau save banyak file sekaligus
$lastRun = [DateTime]::MinValue
$debounceSeconds = 2

$action = {
    $now = [DateTime]::Now
    # Ambil variabel dari scope luar
    $last = $Event.MessageData.LastRun
    $debounce = $Event.MessageData.Debounce
    $php = $Event.MessageData.PhpExe
    $art = $Event.MessageData.Artisan
    $proj = $Event.MessageData.ProjectPath

    if (($now - $last).TotalSeconds -lt $debounce) { return }
    $Event.MessageData.LastRun = $now

    $changedFile = $Event.SourceEventArgs.Name
    Write-Host ""
    Write-Host "[$(Get-Date -Format 'HH:mm:ss')] Perubahan terdeteksi: $changedFile" -ForegroundColor Yellow
    Write-Host "  -> Membersihkan cache..." -ForegroundColor Gray

    # Tentukan cache mana yang perlu dihapus berdasarkan folder
    $fullPath = $Event.SourceEventArgs.FullPath

    if ($fullPath -like "*\config\*") {
        & $php $art config:clear 2>&1 | Out-Null
        Write-Host "  [OK] config:clear" -ForegroundColor Green
    }

    if ($fullPath -like "*\resources\views\*") {
        & $php $art view:clear 2>&1 | Out-Null
        Write-Host "  [OK] view:clear" -ForegroundColor Green
    }

    if ($fullPath -like "*\app\*") {
        & $php $art cache:clear 2>&1 | Out-Null
        Write-Host "  [OK] cache:clear" -ForegroundColor Green
    }

    Write-Host "  Cache bersih! Refresh browser kamu." -ForegroundColor Cyan
}

# Shared state object untuk debounce
$sharedData = [PSCustomObject]@{
    LastRun     = [DateTime]::MinValue
    Debounce    = $debounceSeconds
    PhpExe      = $phpExe
    Artisan     = $artisan
    ProjectPath = $projectPath
}

# Daftarkan event listener untuk setiap watcher
foreach ($watcher in $watchers) {
    Register-ObjectEvent -InputObject $watcher -EventName "Changed" -Action $action -MessageData $sharedData | Out-Null
    Register-ObjectEvent -InputObject $watcher -EventName "Created" -Action $action -MessageData $sharedData | Out-Null
}

# Jaga script tetap berjalan
try {
    while ($true) {
        Wait-Event -Timeout 1
    }
} finally {
    foreach ($watcher in $watchers) {
        $watcher.EnableRaisingEvents = $false
        $watcher.Dispose()
    }
    Get-EventSubscriber | Unregister-Event
    Write-Host "Watcher dihentikan." -ForegroundColor Red
}

param(
    [ValidateSet("debian12", "debian13", "debiantesting", "ubuntu2204", "ubuntu2404", "ubuntu2604", "el9", "el10", "multiserver", "agent", "autoinstaller", "all")]
    [string]$Os = "debian12",
    [string]$Filter = ""
)

$ErrorActionPreference = "Stop"
$ComposeFile = Join-Path $PSScriptRoot "..\..\docker-compose.test.yml"

$Targets = switch ($Os) {
    "all"           { @("panel-debian12", "panel-debian13", "panel-debiantesting", "panel-ubuntu2204", "panel-ubuntu2404", "panel-ubuntu2604", "panel-el9", "panel-el10", "autoinstaller-debian12", "autoinstaller-debian13", "autoinstaller-ubuntu2204", "autoinstaller-ubuntu2404") }
    "multiserver"   { @("multiserver-test") }
    "agent"         { @("agent-go") }
    "autoinstaller" { @("autoinstaller-debian12", "autoinstaller-debian13", "autoinstaller-ubuntu2204", "autoinstaller-ubuntu2404") }
    default         { @("panel-$Os") }
}

$Results = @()
try {
    foreach ($svc in $Targets) {
        Write-Host "`n============================================================" -ForegroundColor Cyan
        Write-Host " Running RivoCP Docker Test Suite: $svc" -ForegroundColor Cyan
        Write-Host "============================================================`n" -ForegroundColor Cyan

        $sw = [System.Diagnostics.Stopwatch]::StartNew()
        $profileArgs = @("--profile", "matrix", "--profile", "multiserver", "--profile", "agent", "--profile", "autoinstaller")

        if ($Filter -ne "" -and $svc -ne "agent-go" -and -not $svc.StartsWith("autoinstaller-")) {
            & docker compose -f $ComposeFile @profileArgs run --rm --build $svc sh -c "php -v && php -d memory_limit=512M vendor/bin/phpunit --filter=$Filter"
        } else {
            & docker compose -f $ComposeFile @profileArgs run --rm --build $svc
        }

        $sw.Stop()
        $ok = ($LASTEXITCODE -eq 0)
        $Results += [PSCustomObject]@{
            Service  = $svc
            Status   = if ($ok) { "PASS" } else { "FAIL" }
            Duration = "{0:N1}s" -f $sw.Elapsed.TotalSeconds
        }
        if (-not $ok) {
            Write-Host "FAILED: $svc" -ForegroundColor Red
        }
    }
} finally {
    Write-Host "`nCleaning up Docker test stack..." -ForegroundColor DarkGray
    & docker compose -f $ComposeFile --profile matrix --profile multiserver --profile agent --profile autoinstaller down -v --remove-orphans | Out-Null
}

Write-Host "`n================ RivoCP Test Matrix Summary ================" -ForegroundColor Green
$Results | Format-Table -AutoSize

if ($Results | Where-Object { $_.Status -ne "PASS" }) {
    exit 1
}

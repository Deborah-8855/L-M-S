# Install all dependencies for lms-ai-platform
# - npm (lms-backend) - run npm install if needed
# - Python (ai-ingestion, ai-orchestrator) - requires Python installed

$ErrorActionPreference = "Stop"
$root = $PSScriptRoot

Write-Host "`n=== lms-ai-platform dependency installer ===" -ForegroundColor Cyan

# 1. npm for lms-backend
Write-Host "`n[1/3] lms-backend (npm)..." -ForegroundColor Yellow
$backendPath = Join-Path $root "lms-backend"
$nodeModules = Join-Path $backendPath "node_modules"
if (-not (Test-Path $nodeModules)) {
    Set-Location $backendPath
    npm install
    if ($LASTEXITCODE -ne 0) { exit 1 }
    Set-Location $root
    Write-Host "  npm packages installed." -ForegroundColor Green
} else {
    Write-Host "  node_modules already present. Skip with: cd lms-backend; npm install" -ForegroundColor Gray
}

# 2. Python - ai-ingestion
Write-Host "`n[2/3] ai-ingestion (Python)..." -ForegroundColor Yellow
$req1 = Join-Path $root "ai-ingestion\requirements.txt"
if (Test-Path $req1) {
    try {
        python -m pip install -r $req1 --quiet
        Write-Host "  ai-ingestion dependencies installed." -ForegroundColor Green
    } catch {
        Write-Host "  Python not found or pip failed. Install Python from https://www.python.org/downloads/ then run this script again." -ForegroundColor Red
    }
} else {
    Write-Host "  requirements.txt not found." -ForegroundColor Gray
}

# 3. Python - ai-orchestrator
Write-Host "`n[3/3] ai-orchestrator (Python)..." -ForegroundColor Yellow
$req2 = Join-Path $root "ai-orchestrator\requirements.txt"
if (Test-Path $req2) {
    try {
        python -m pip install -r $req2 --quiet
        Write-Host "  ai-orchestrator dependencies installed." -ForegroundColor Green
    } catch {
        Write-Host "  Python not found or pip failed. Install Python from https://www.python.org/downloads/ then run this script again." -ForegroundColor Red
    }
} else {
    Write-Host "  requirements.txt not found." -ForegroundColor Gray
}

Write-Host "`n=== Done ===" -ForegroundColor Cyan

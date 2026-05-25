# Install Python dependencies for ai-orchestrator
# Run this after installing Python from https://www.python.org/downloads/

$req = Join-Path $PSScriptRoot "ai-orchestrator\requirements.txt"
if (-not (Test-Path $req)) {
    Write-Host "Error: ai-orchestrator\requirements.txt not found." -ForegroundColor Red
    exit 1
}

Write-Host "Installing ai-orchestrator dependencies..." -ForegroundColor Cyan
python -m pip install -r $req
if ($LASTEXITCODE -eq 0) {
    Write-Host "ai-orchestrator dependencies installed." -ForegroundColor Green
} else {
    Write-Host "Install failed. Make sure Python is installed and in PATH." -ForegroundColor Red
    exit 1
}

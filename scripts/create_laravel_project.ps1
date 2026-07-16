<#
Creates a Laravel project in `backend` using Composer,
then copies prepared migration/controller stubs into the project.

Usage (PowerShell):
  Set-Location -Path "e:\rouh-perfume"
  .\scripts\create_laravel_project.ps1
#>

Param()

function Fail($msg) { Write-Host $msg -ForegroundColor Red; exit 1 }

if (-not (Get-Command composer -ErrorAction SilentlyContinue)) {
    Fail "Composer not found in PATH. Install Composer and re-run the script."
}

$target = Join-Path -Path (Get-Location) -ChildPath 'backend'
if (Test-Path $target) {
    Write-Host "Warning: 'backend' already exists. The script will not overwrite an existing project." -ForegroundColor Yellow
    $answer = Read-Host "Delete existing 'backend' folder and continue? (y/N)"
    if ($answer -ne 'y') { Fail "Aborted by user." }
    Remove-Item -Recurse -Force $target
}

Write-Host "Creating Laravel project in $target..." -ForegroundColor Green
composer create-project laravel/laravel backend --prefer-dist
if ($LASTEXITCODE -ne 0) { Fail "Composer failed to create Laravel project." }

Write-Host "Copying prepared stubs into Laravel project..." -ForegroundColor Green

# Copy controller stub
$stubs = Join-Path -Path (Get-Location) -ChildPath 'backend/laravel-migration/stubs'
if (Test-Path $stubs) {
    # Ensure controllers folder exists
    $controllers = Join-Path $target 'app/Http/Controllers'
    Copy-Item -Path (Join-Path $stubs 'SubmitQuizController.php') -Destination $controllers -Force -ErrorAction SilentlyContinue

    # Copy migrations and seeders
    $migrationsDest = Join-Path $target 'database/migrations'
    Copy-Item -Path (Join-Path $stubs 'migrations/*') -Destination $migrationsDest -Recurse -Force -ErrorAction SilentlyContinue

    $seedersDest = Join-Path $target 'database/seeders'
    Copy-Item -Path (Join-Path $stubs 'PerfumeSeeder.php') -Destination $seedersDest -Force -ErrorAction SilentlyContinue

    # Copy route snippet as guidance (do not overwrite)
    Copy-Item -Path (Join-Path $stubs 'routes-api.php') -Destination (Join-Path $target 'routes') -Force -ErrorAction SilentlyContinue
}
else { Write-Host "No stubs directory found; skipping copy." -ForegroundColor Yellow }

Write-Host "Done. Next steps:" -ForegroundColor Green
Write-Host "  1. cd backend" -ForegroundColor Cyan
Write-Host "  2. cp .env.example .env and edit DB settings" -ForegroundColor Cyan
Write-Host "  3. php artisan key:generate" -ForegroundColor Cyan
Write-Host "  4. php artisan migrate" -ForegroundColor Cyan
Write-Host "  5. php artisan db:seed --class=PerfumeSeeder" -ForegroundColor Cyan
Write-Host "  6. php artisan serve --host=127.0.0.1 --port=8000" -ForegroundColor Cyan

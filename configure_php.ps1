$phpDir = "C:\php-8.5.0"
$iniFile = "$phpDir\php.ini"
$devIni = "$phpDir\php.ini-development"

Write-Host "Configuring PHP in $phpDir..."

# Check if php.ini exists, if not copy from development
if (-not (Test-Path $iniFile)) {
    if (Test-Path $devIni) {
        Copy-Item $devIni $iniFile
        Write-Host "Created php.ini from template."
    } else {
        Write-Error "Could not find php.ini-development in $phpDir"
        exit 1
    }
}

# Read content
$content = Get-Content $iniFile

# Enable extensions (Uncomment lines)
$content = $content -replace ';extension_dir = "ext"', 'extension_dir = "ext"'
$content = $content -replace ';extension=mbstring', 'extension=mbstring'
$content = $content -replace ';extension=mysqli', 'extension=mysqli'
$content = $content -replace ';extension=pdo_mysql', 'extension=pdo_mysql'

# Save content
$content | Set-Content $iniFile

Write-Host "PHP Configured successfully!"
Write-Host "Extensions enabled: mbstring, mysqli, pdo_mysql"

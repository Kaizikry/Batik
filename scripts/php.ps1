# Runs LocalWP's PHP for the batik site: scripts\php.ps1 <file> [args]
# The site must be running in LocalWP. PHP scripts get the WordPress folder in WP_ROOT.
$ErrorActionPreference = 'Stop'

$sites = Get-Content "$env:APPDATA\Local\sites.json" -Raw | ConvertFrom-Json
$site = @($sites.PSObject.Properties.Value) | Where-Object name -eq 'batik'
if (-not $site) { throw 'No LocalWP site named "batik" in sites.json.' }

$sitePath = $site.path -replace '^~', $env:USERPROFILE
$env:WP_ROOT = [IO.Path]::GetFullPath((Join-Path $sitePath 'app\public'))

$php = "$env:APPDATA\Local\lightning-services\php-8.2.29+0\bin\win64\php.exe"
$ini = "$env:APPDATA\Local\run\$($site.id)\conf\php\php.ini"

# If PHP cannot start, $LASTEXITCODE keeps its old value and the run would look like a success.
foreach ($needed in $php, $ini) {
    if (-not (Test-Path -LiteralPath $needed)) { throw "Not found: $needed. Is the site set up in LocalWP?" }
}

# With 'Stop', a caller's 2>&1 would turn PHP's first stderr line into a script error.
$ErrorActionPreference = 'Continue'
# A php.exe that exists but cannot launch leaves this as it is, so start from failure.
$global:LASTEXITCODE = 1
# display_startup_errors=0 hides Local's harmless php_imagick.dll warning.
& $php -c $ini -d display_startup_errors=0 @args
exit $LASTEXITCODE

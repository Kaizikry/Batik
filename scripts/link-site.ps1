# Joins this project's theme and plugin into the LocalWP site with directory junctions.
# Safe to run again. It never replaces a folder that is already there.
$ErrorActionPreference = 'Stop'

$sites = Get-Content "$env:APPDATA\Local\sites.json" -Raw | ConvertFrom-Json
$site = @($sites.PSObject.Properties.Value) | Where-Object name -eq 'batik'
if (-not $site) { throw 'No LocalWP site named "batik" in sites.json.' }

$content = Join-Path ($site.path -replace '^~', $env:USERPROFILE) 'app\public\wp-content'
$project = Split-Path $PSScriptRoot -Parent

$links = @{
    'plugins\batik-shop'   = 'plugin\batik-shop'
    'themes\batik-atelier' = 'theme\batik-atelier'
}

foreach ($entry in $links.GetEnumerator()) {
    $link = [IO.Path]::GetFullPath((Join-Path $content $entry.Key))
    $target = Join-Path $project $entry.Value

    if (Test-Path -LiteralPath $link) {
        $item = Get-Item -LiteralPath $link -Force
        if ($item.LinkType -ne 'Junction' -or $item.Target -ne $target) {
            throw "$link already exists and is not a junction to $target."
        }
        "already linked: $link"
        continue
    }

    New-Item -ItemType Junction -Path $link -Target $target | Out-Null
    "linked: $link -> $target"
}

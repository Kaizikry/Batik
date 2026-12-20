# Smoke test of the theme shell: tests\smoke.ps1 [base url]
# Fetches the home page and checks the header and footer. Exits 1 if any check fails.
param([string]$Base = 'http://batik.local')
$ErrorActionPreference = 'Stop'
$Base = $Base.TrimEnd('/')

$failed = 0
function Check([string]$name, [bool]$ok) {
    if ($ok) { "PASS $name" } else { "FAIL $name"; $script:failed++ }
}

try {
    $page = Invoke-WebRequest "$Base/" -UseBasicParsing
    # The brand name is the site title, so the test reads it from WordPress rather than typing it.
    $siteName = (Invoke-RestMethod "$Base/wp-json/").name
} catch {
    "FAIL could not fetch $Base ($($_.Exception.Message))"
    exit 1
}
$html = $page.Content
$decode = { param($s) [System.Net.WebUtility]::HtmlDecode($s) }

# A link whose address ends with $path and whose visible text is $text (tags inside allowed).
function Has-Link([string]$path, [string]$text) {
    $pattern = '<a\s[^>]*href="' + [regex]::Escape("$Base$path") + '"[^>]*>(?<t>.*?)</a>'
    foreach ($m in [regex]::Matches($html, $pattern, 'Singleline')) {
        $visible = (& $decode ($m.Groups['t'].Value -replace '<[^>]+>', '')).Trim()
        if ($visible -match "^$([regex]::Escape($text))") { return $true }
    }
    return $false
}

$header = [regex]::Match($html, '<header[\s>].*?</header>', 'Singleline').Value
$footer = [regex]::Match($html, '<footer[\s>].*?</footer>', 'Singleline').Value
$footerText = (& $decode ($footer -replace '<[^>]+>', ' ')) -replace '\s+', ' '

Check 'home answers 200' ($page.StatusCode -eq 200)
Check "header shows the site title ($siteName)" ($siteName -and ((& $decode ($header -replace '<[^>]+>', ' ')) -match [regex]::Escape($siteName)))
Check 'link to Men' (Has-Link '/product-category/men/' 'Men')
Check 'link to Women' (Has-Link '/product-category/women/' 'Women')
Check 'link to Motifs' (Has-Link '/what-is-batik/' 'Motifs')
Check 'link to Find us' (Has-Link '/find-us/' 'Find us')
Check 'cart link with a count' ($html -match ('<a\s[^>]*href="' + [regex]::Escape("$Base/cart/") + '"[^>]*>\s*Cart\s*\(\s*(<[^>]+>\s*)*\d+'))
Check 'footer payment line' ($footerText -match "Pay with FPX online banking, Touch 'n Go eWallet or GrabPay\.")
Check 'footer says payments are demo only' ($footerText -match 'Demo mode\. No real payment is taken on this site yet\.')
Check 'no Google Fonts at runtime' ($html -notmatch 'fonts\.(googleapis|gstatic)\.com')
Check 'self-hosted fonts are linked' ($html -match 'batik-atelier/assets/css/tokens\.css')

if ($failed) { "`n$failed check(s) failed"; exit 1 }
"`nAll checks passed"
exit 0

# Smoke test of the theme shell and home page: tests\smoke.ps1 [base url]
# Fetches the home page and checks the header, footer and home sections. Exits 1 if any check fails.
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

# ---------- home page (Task 6) ----------
$main = [regex]::Match($html, '<main[\s>].*?</main>', 'Singleline').Value
$textOf = { param($s) ((& $decode ($s -replace '<[^>]+>', ' ')) -replace '\s+', ' ').Trim() }
function Section([string]$class) {
    [regex]::Match($main, '<section\s[^>]*class="[^"]*\b' + [regex]::Escape($class) + '\b[^"]*"[^>]*>.*?</section>', 'Singleline').Value
}
# A link in $part to $url whose class list contains $class and whose text starts with $text.
function Has-Button([string]$part, [string]$url, [string]$class, [string]$text) {
    $pattern = '<a\s[^>]*href="' + [regex]::Escape($url) + '"[^>]*>(?<t>.*?)</a>'
    foreach ($m in [regex]::Matches($part, $pattern, 'Singleline')) {
        $visible = (& $textOf $m.Groups['t'].Value)
        if ($m.Value -match ('class="[^"]*\b' + [regex]::Escape($class) + '\b') -and $visible -match "^$([regex]::Escape($text))") { return $true }
    }
    return $false
}

$hero = Section 'home-hero'
$h1 = [regex]::Match($hero, '<h1[\s>].*?</h1>', 'Singleline').Value
Check 'hero headline' ((& $textOf $h1) -eq 'Batik with a story in every line.')
Check 'hero: Shop men button (ink)' (Has-Button $hero "$Base/product-category/men/" 'btn--ink' 'Shop men')
Check 'hero: Shop women button' (Has-Button $hero "$Base/product-category/women/" 'btn' 'Shop women')

# The five newest published products, newest first, as the Store API lists them.
# Windows PowerShell passes a JSON array down the pipeline as one object, so assign it first.
$newest = Invoke-RestMethod "$Base/wp-json/wc/store/v1/products?orderby=date&order=desc&per_page=5"
$newest = @($newest)
$newSection = Section 'home-new'
$shown = @([regex]::Matches($newSection, '<h3\s[^>]*class="wall-label__name"[^>]*>(?<n>.*?)</h3>', 'Singleline') | ForEach-Object { & $textOf $_.Groups['n'].Value })
$expected = @($newest | ForEach-Object { & $decode $_.name })
Check "new this month: the $($expected.Count) newest products in order ($($expected -join ', '))" ($expected.Count -eq 5 -and (($shown -join '|') -eq ($expected -join '|')))
Check 'new this month: prices as RM 309' ((& $textOf $newSection) -match '\bRM \d+\b')

$dyeSection = Section 'home-dyes'
foreach ($dye in 'sogan', 'indigo', 'secang', 'kunyit') {
    Check "dye strip links to $dye" ($dyeSection -match ('<a\s[^>]*class="[^"]*\bstrip\b[^"]*"[^>]*href="' + [regex]::Escape("$Base/shop/?filter_dye=$dye") + '"|<a\s[^>]*href="' + [regex]::Escape("$Base/shop/?filter_dye=$dye") + '"[^>]*class="[^"]*\bstrip\b'))
}

# The next pop-up is the soonest dated one that has not ended; WordPress is asked which that is.
$expectedNext = (& "$PSScriptRoot\..\scripts\php.ps1" "$PSScriptRoot\next-popup.php" 2>$null | Out-String).Trim()
Check 'WordPress answered which pop-up is next' ($LASTEXITCODE -eq 0)
$popupSection = Section 'home-popups'
$nextItems = [regex]::Matches($popupSection, '<li\s[^>]*class="[^"]*\bpopup--next\b.*?</li>', 'Singleline')
if ($expectedNext) {
    $next = if ($nextItems.Count) { $nextItems[0].Value } else { '' }
    $venue = & $textOf ([regex]::Match($next, '<p\s[^>]*class="popup__venue"[^>]*>(.*?)</p>', 'Singleline').Groups[1].Value)
    $when = & $textOf ([regex]::Match($next, '<p\s[^>]*class="popup__when"[^>]*>(.*?)</p>', 'Singleline').Groups[1].Value)
    Check "next pop-up is the soonest upcoming one ($expectedNext)" ($nextItems.Count -eq 1 -and $venue -eq (& $decode $expectedNext))
    Check 'next pop-up shows its dates' ($when -match '^\d{1,2} [A-Z][a-z]{2}|^\d{1,2} to \d{1,2} [A-Z][a-z]{2}')
} else {
    Check 'no upcoming pop-up: none is marked next' ($nextItems.Count -eq 0 -and $popupSection -match 'class="home-empty"|class="popup ')
}

Check 'WhatsApp chat link' ($html -match '<a\s[^>]*class="whatsapp-button"[^>]*href="https://wa\.me/\d+"[^>]*target="_blank"[^>]*rel="noopener"')

$story = Section 'home-motif'
Check 'motif story is marked as a draft' ((& $textOf $story) -match 'Draft, to confirm with the maker')

if ($failed) { "`n$failed check(s) failed"; exit 1 }
"`nAll checks passed"
exit 0

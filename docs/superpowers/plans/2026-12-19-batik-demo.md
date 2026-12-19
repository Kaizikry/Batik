# Batik Demo Store Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A working demo shop on the laptop that looks like the approved mockups, takes a guest order through a mock FPX or e-wallet payment, and lets the owner add products and ship orders.

**Architecture:** A classic PHP theme (`batik-atelier`) holds all looks; one plugin (`batik-shop`) holds all behaviour, so the theme can change without losing shop data. Both live in this project folder and are joined into the LocalWP site with directory junctions.

**Tech Stack:** WordPress 7.1.5, WooCommerce 11.4.1, PHP 8.2.29, MySQL 8.4.0 (LocalWP), plain CSS and a little vanilla JavaScript. No build step, Composer or WP-CLI.

**Spec:** `docs/PRD.md`, plus the approved mockups in `design/png/` (generator `design/build.mjs`).

## Environment

- Site root: `C:\Users\ROG STRIX\Local Sites\batik\app\public`, URL `http://batik.local`. LocalWP must show the site as running.
- PHP: `%APPDATA%\Local\lightning-services\php-8.2.29+0\bin\win64\php.exe -c %APPDATA%\Local\run\<siteId>\conf\php\php.ini`. The `php_imagick.dll` warning on the command line is harmless.
- Admin login: `local-admin.txt` (never commit, never print).
- Already done: WordPress installed, WooCommerce active, currency MYR, pages Shop, Cart, Checkout and My account exist.

## Global Constraints

- Colours: paper `#F2ECE3`, paper-2 `#EAE2D6`, paper-3 `#DFD5C5`, ink `#2B1F18`, ink-2 `#4A3B31`, muted `#76675A`, rule `#D2C7B8`, card `#FAF7F1`, card-edge `#E3DACB`, pencil `#8A7F74`, signal (indigo) `#2C3A5A`.
- Dyes (cloth / line): sogan `#6B4A32`/`#EFE3CF`, indigo `#2F3F66`/`#E9E4D6`, secang `#9E4B36`/`#F2E4D2`, kunyit `#B98A2E`/`#F6EBCB`. Dye colours appear only as cloth and swatches, never on buttons.
- Radius 3px. Main button ink-filled with paper text; second button a 1px ink outline; links have an indigo underline. Indigo stays under 4% of a screen.
- No tracked capital labels, eyebrow badges, middle-dot strings or emoji. Headlines at most 7 words on the home hero.
- WCAG 2.1 AA. Pencil-coloured text below 24px uses `#6F655B`; on paper-3 use ink-2, not muted.
- Fonts: Fraunces Light (display), Lato (body), Caveat (pencil notes), self-hosted, all OFL.
- No "hand-drawn", "batik tulis" or similar claim about the maker's work. Motif meanings and story text carry "Draft, to confirm with the maker".
- Brand name, photos, prices, mall dates and motif list are placeholders. Brand name comes from the site title, never typed into templates.
- Sizes S, M, L, XL, XXL with stock per size. Currency MYR, shown as `RM 309`.
- Shipping: Peninsular RM8; Sabah, Sarawak, Labuan RM15; free from RM200.
- Payments: FPX, Touch 'n Go eWallet, GrabPay, all mock and labelled "Demo mode. No real payment is taken on this site yet."
- English default, Bahasa Malaysia on every page.
- Every download (fonts, plugins, language packs) needs the user's yes first, naming file, source and size.

## Review Focus

1. A payment return URL with a wrong or missing order key: the order stays unpaid (Task 10).
2. "Approve" sent twice (double click, back button): one payment, stock reduced once (Task 10).
3. A size sells out after it was added to the cart: payment is refused with a message, stock never goes below 0 (Task 10).
4. Cart of exactly RM200, or a Labuan address: free at RM200; Labuan gets the RM15 rate (Task 9).
5. A product with no photo, motif or Malay name: pages render with fallbacks and no PHP warnings (Task 8).

## Calls made in this plan

- Classic shortcode cart and checkout, not WooCommerce blocks: simpler to style and to plug the mock gateway into.
- Custom "Add a product" and "Orders to ship" screens, as in mockups 07 and 08, on top of WooCommerce data.
- TranslatePress (free) for Malay pages; product Malay names stored by our plugin.
- Left for go-live: live Instagram feed (demo links out to the profile), real analytics IDs, security, backup and caching plugins, hosting.

## File Structure

```
.gitignore
scripts/php.ps1              run Local's PHP for this site
scripts/link-site.ps1        junction theme and plugin into the site
scripts/seed-demo.php        demo products, motifs, pop-ups, pages, menus
tests/run.php                test harness (test(), assert_same(), assert_true())
tests/test-*.php             one file per plugin area
tests/smoke.ps1              page status and content checks
design/lib/cloth.mjs         stand-in cloth drawings (moved out of build.mjs)
design/cloth-studies.mjs     export product and motif PNGs to seed/images/
plugin/batik-shop/batik-shop.php
plugin/batik-shop/includes/{catalog,content-types,settings,shipping,gateway-mock,admin-product,admin-orders,roles,forms,i18n,marketing}.php
theme/batik-atelier/{style.css,functions.php,header.php,footer.php,front-page.php,page.php,single-motif.php}
theme/batik-atelier/templates/{find-us,motifs,contact,bulk-order}.php
theme/batik-atelier/woocommerce/{archive-product.php,content-product.php,content-single-product.php}
theme/batik-atelier/assets/{css/tokens.css,css/theme.css,js/theme.js,fonts/}
```

---

### Task 1: Foundation

**Files:** Create `.gitignore`, `scripts/php.ps1`, `scripts/link-site.ps1`, `tests/run.php`, `tests/test-foundation.php`, `plugin/batik-shop/batik-shop.php`, `theme/batik-atelier/{style.css,functions.php,index.php}`.

**Interfaces:**
- Produces: `scripts\php.ps1 <file> [args]` (reads the site id and `WP_ROOT` from `%APPDATA%\Local\sites.json`); `test(string $name, callable $fn): void`; `assert_same(mixed $expected, mixed $actual): void`; `assert_true(bool $value, string $message = ''): void`; constant `BATIK_SHOP_DIR`.

- [ ] **Step 1:** `git init`; `.gitignore` lists `local-admin.txt`, `*.log`, `design/_view/`.
- [ ] **Step 2:** Write `php.ps1` and `run.php` (loads `wp-load.php`, includes every `tests/test-*.php`, optional name filter, exit code 1 on any failure).
- [ ] **Step 3:** Failing test:

```php
test('plugin and theme are active', function () {
    assert_true(is_plugin_active('batik-shop/batik-shop.php'));
    assert_same('batik-atelier', get_stylesheet());
});
```

- [ ] **Step 4:** Run `scripts\php.ps1 tests\run.php`. Expected: 1 failed.
- [ ] **Step 5:** Write plugin header file and minimal theme; `link-site.ps1` creates the two junctions; activate both.
- [ ] **Step 6:** Run tests. Expected: 1 passed. `http://batik.local` returns 200.
- [ ] **Step 7:** Commit `chore: project foundation`.

### Task 2: Catalogue data

**Files:** Create `plugin/batik-shop/includes/catalog.php`, `tests/test-catalog.php`.

**Interfaces:**
- Produces: attributes `pa_size`, `pa_dye`, `pa_sleeve`; categories `men`, `women`; meta `_batik_motif_id`, `_batik_edition_total`, `_batik_name_ms`.
- `batik_edition_label(int $in_stock, int $edition_total): string`
- `batik_stock_by_size(WC_Product $product): array` e.g. `['S'=>0,'M'=>1]`
- `batik_create_product(array $data): int|WP_Error` with keys `name`, `name_ms`, `description`, `category`, `price`, `dye`, `sleeve`, `motif_id`, `edition_total`, `stock` (size => int), `image_ids`, `status`.

- [ ] **Step 1:** Failing tests:

```php
assert_same('Sold out', batik_edition_label(0, 3));
assert_same('1 of 3', batik_edition_label(1, 3));
assert_same('3 of 3', batik_edition_label(5, 3));
assert_same('Last piece', batik_edition_label(1, 0));
assert_same('', batik_edition_label(4, 0));
// batik_create_product with stock ['S'=>0,'M'=>1,'L'=>2] and price 309:
assert_same(['S'=>0,'M'=>1,'L'=>2,'XL'=>0,'XXL'=>0], batik_stock_by_size(wc_get_product($id)));
assert_same('309', wc_get_product($id)->get_variation_regular_price());
// price 0, empty name, or negative stock:
assert_true(is_wp_error(batik_create_product($bad)));
```

- [ ] **Step 2:** Run `scripts\php.ps1 tests\run.php catalog`. Expected: FAIL.
- [ ] **Step 3:** Implement. Variable product, one variation per size, stock managed per variation. Tests delete what they create.
- [ ] **Step 4:** Run again. Expected: PASS. Commit `feat: catalogue data`.

### Task 3: Motifs, pop-ups, story blocks, settings

**Files:** Create `includes/content-types.php`, `includes/settings.php`, `tests/test-content.php`.

**Interfaces:**
- Produces: post types `batik_motif`, `batik_popup` (meta `city`, `venue_detail`, `start`, `end` as `Y-m-d`, `map_url`), `batik_story`.
- `batik_upcoming_popups(string $today, int $limit = 0): array` of `['title','city','detail','start','end','map_url']`
- `batik_date_range(string $start, string $end): string`
- `batik_story_text(string $slug): string`
- `batik_whatsapp_url(string $message = ''): string`; option `batik_whatsapp` (default `60000000000`), option `batik_instagram`, `batik_tiktok`.

- [ ] **Step 1:** Failing tests:

```php
assert_same('12 to 18 Jan', batik_date_range('2027-01-12', '2027-01-18'));
assert_same('28 Feb to 6 Mar', batik_date_range('2027-02-28', '2027-03-06'));
assert_same('Dates to come', batik_date_range('', ''));
// events ending yesterday are left out; undated ones come last
assert_same(['Soon', 'Later', 'Undated'], array_column(batik_upcoming_popups('2027-01-01'), 'title'));
assert_same('https://wa.me/60000000000?text=Hi%20there', batik_whatsapp_url('Hi there'));
assert_same('', batik_story_text('no-such-block'));
```

- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement, with a meta box for pop-up fields and a settings page under Settings.
- [ ] **Step 4:** Run. Expected: PASS. Commit `feat: motifs, pop-ups and story blocks`.

### Task 4: Stand-in pictures and demo content

**Files:** Create `design/lib/cloth.mjs`, `design/cloth-studies.mjs`, `scripts/seed-demo.php`, `tests/test-seed.php`; modify `design/build.mjs` to import from `lib/cloth.mjs`.

**Interfaces:**
- Consumes: `batik_create_product`, the content types.
- Produces: `seed/images/<slug>.png` (1200x1500); `seed-demo.php`, safe to run twice.

- [ ] **Step 1:** Failing test: after seeding, 10 published products (6 men, 4 women), 5 motifs (bunga raya, pucuk rebung, awan larat, daun sirih, bunga tanjung), 4 pop-ups dated in 2027, and pages `our-story`, `what-is-batik`, `find-us`, `size-care`, `shipping-returns`, `contact`, `bulk-order`, `privacy`, `terms`. Seeding twice gives the same counts.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Move the drawing functions, rerun `node design/build.mjs` (expected: `ok`, 11 frames), export PNGs through the FigCraft CLI, write the seed script with names and prices from the mockups.
- [ ] **Step 4:** Seed, run tests. Expected: PASS. Commit `feat: demo content`.

### Task 5: Theme shell

**Files:** `theme/batik-atelier/{style.css,functions.php,header.php,footer.php}`, `assets/css/{tokens,theme}.css`, `assets/js/theme.js`, `assets/fonts/`, `tests/smoke.ps1`.

**Interfaces:**
- Produces: CSS custom properties `--color-*`, `--font-display`, `--font-body`, `--font-pencil`; classes `.btn`, `.btn--ink`, `.link`, `.card`, `.print`, `.wall-label`, `.strip`; `batik_wax_line(string $variant): string` (inline SVG); menus `primary`, `shop`, `learn`, `help`.

- [ ] **Step 1:** Ask the user for the font download (Fraunces, Lato, Caveat; woff2 from Google Fonts, with licence files).
- [ ] **Step 2:** Smoke test: home contains the site title, links to Men, Women, Motifs, Find us, a cart link with a count, and the footer payment line.
- [ ] **Step 3:** Run `tests\smoke.ps1`. Expected: FAIL.
- [ ] **Step 4:** Build header, footer, tokens and components to match mockups 00, 01 and 09. Mobile menu works by keyboard and without JavaScript.
- [ ] **Step 5:** Run smoke. Expected: PASS. Compare screenshots at 1440 and 390 with the mockups. Commit.

### Task 6: Home page

**Files:** `front-page.php`, `theme.css`.

**Interfaces:** Consumes `batik_upcoming_popups`, `batik_edition_label`, component classes.

- [ ] **Step 1:** Smoke test: hero headline "Batik with a story in every line.", both shop buttons, five newest products, four dye strips linking to `/shop/?filter_dye=<slug>`, next pop-up venue.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Build sections in mockup 01 order. Hero headline and first button visible at 1280x800 and 390x800.
- [ ] **Step 4:** Run smoke, check both widths. Commit.

### Task 7: Shop listing

**Files:** `woocommerce/archive-product.php`, `woocommerce/content-product.php`, `catalog.php` (filtering), `tests/test-catalog.php`.

**Interfaces:**
- Produces: query vars `filter_size`, `filter_dye`, `filter_sleeve`, `motif`, `min_price`, `max_price`, `orderby`; `batik_product_query_args(array $params): array`.

- [ ] **Step 1:** Failing tests: `filter_size=M` returns only products with M in stock; `motif=<slug>` returns only that motif; an unknown value returns zero products, not all.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement the filters (plain GET form, works without JavaScript) and the gallery-hang layout of mockup 02, with an empty-result message and a "Clear filters" link.
- [ ] **Step 4:** Tests and smoke for `/product-category/men/`. Commit.

### Task 8: Product page

**Files:** `woocommerce/content-single-product.php`, `theme.js`, `catalog.php`, `tests/smoke.ps1`.

- [ ] **Step 1:** Smoke test: price `RM 309`, sizes S to XXL with sold-out sizes disabled, edition label, "Add to cart", "Ask about this on WhatsApp", a WhatsApp share link, size chart link, motif snippet. A product created with no photo, motif or Malay name returns 200 and `wp-content/debug.log` gains no lines.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Build to mockups 03 and 10, sticky add-to-cart on mobile, WhatsApp message includes product name and URL.
- [ ] **Step 4:** Run smoke. Add to cart in the browser. Commit.

### Task 9: Cart, checkout and shipping

**Files:** `includes/shipping.php`, `theme.css`, `seed-demo.php` (classic cart and checkout shortcodes), `tests/test-shipping.php`.

**Interfaces:**
- Produces: `batik_setup_shipping(): void` (idempotent); `batik_shipping_cost(string $state, float $subtotal): float`, computed through WooCommerce zones.

- [ ] **Step 1:** Failing tests:

```php
assert_same(8.0,  batik_shipping_cost('KUL', 199.99));
assert_same(0.0,  batik_shipping_cost('KUL', 200.00));
assert_same(15.0, batik_shipping_cost('SBH', 100.00));
assert_same(15.0, batik_shipping_cost('SWK', 100.00));
assert_same(15.0, batik_shipping_cost('LBN', 100.00));
assert_same(0.0,  batik_shipping_cost('SWK', 250.00));
```

- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Two zones plus free shipping; hide the flat rate when free applies. Guest checkout on, account creation optional. Style to mockup 04.
- [ ] **Step 4:** Run. Expected: PASS. Commit.

### Task 10: Mock payment gateway

**Files:** `includes/gateway-mock.php`, `tests/test-gateway.php`.

**Interfaces:**
- Produces: gateways `batik_mock_fpx`, `batik_mock_tng`, `batik_mock_grabpay` sharing `Batik_Mock_Gateway extends WC_Payment_Gateway`; `batik_mock_enabled(): bool` (true only when `wp_get_environment_type() === 'local'`); `batik_mock_complete(int $order_id, string $order_key, string $result): string` returning the redirect URL, `$result` in `approve|cancel`.

- [ ] **Step 1:** Failing tests:

```php
batik_mock_complete($id, 'wrong-key', 'approve');
assert_same('pending', wc_get_order($id)->get_status());
batik_mock_complete($id, $key, 'approve');
batik_mock_complete($id, $key, 'approve');
assert_same('processing', wc_get_order($id)->get_status());
assert_same(0, wc_get_product($variation_id)->get_stock_quantity()); // started at 1, bought 1
// second order for the same last piece:
batik_mock_complete($id2, $key2, 'approve');
assert_same('pending', wc_get_order($id2)->get_status());
assert_true(wc_get_product($variation_id)->get_stock_quantity() >= 0);
// cancel leaves the order unpaid and returns to checkout
assert_same('pending', wc_get_order($id3)->get_status());
```

- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement. The demo bank screen lists sample FPX banks, shows the demo notice, and posts with a nonce.
- [ ] **Step 4:** Run. Expected: PASS. Complete one guest order per method in the browser. Commit.

### Task 11: Content pages and forms

**Files:** `page.php`, `templates/{find-us,motifs,contact,bulk-order}.php`, `single-motif.php`, `includes/forms.php`, `tests/test-forms.php`.

**Interfaces:**
- Produces: `batik_subscribe(string $email): true|WP_Error`; `batik_send_bulk_enquiry(array $data): true|WP_Error` (`name`, `email`, `phone`, `quantity`, `message`).

- [ ] **Step 1:** Failing tests: invalid email is a `WP_Error`; the same email twice stores one subscriber; a bulk enquiry with quantity 0 or empty name is a `WP_Error`; a good one sends one mail.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Forms with nonce and honeypot; Find Us and motif pages to mockups 05 and 06 (map card with a Google Maps link per venue).
- [ ] **Step 4:** Tests and smoke for every page in Task 4's list. Commit.

### Task 12: Owner admin

**Files:** `includes/{admin-product,admin-orders,roles}.php`, `tests/test-admin.php`.

**Interfaces:**
- Consumes: `batik_create_product`.
- Produces: `batik_mark_shipped(int $order_id, string $tracking): true|WP_Error`; meta `_batik_tracking`.

- [ ] **Step 1:** Failing tests: empty tracking is a `WP_Error` and status stays `processing`; a number sets `completed` and appears in the customer email and order page. A `shop_manager` cannot `install_plugins`, `switch_themes` or `manage_options`, and can edit products, motifs and pop-ups.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Screens "Add a product" (with photo upload) and "Orders to ship" as in mockups 07 and 08; hide unrelated menus from `shop_manager`. The user creates the owner's account in wp-admin.
- [ ] **Step 4:** Run. Expected: PASS. Commit.

### Task 13: Bahasa Malaysia

**Files:** `includes/i18n.php`, `tests/test-i18n.php`.

**Interfaces:** Produces `batik_product_name(int $product_id, string $locale): string`.

- [ ] **Step 1:** Ask the user for the downloads: TranslatePress and the `ms_MY` language packs.
- [ ] **Step 2:** Failing test: `ms_MY` returns the Malay name; an empty Malay name or `en_US` returns the English one.
- [ ] **Step 3:** Implement, add the EN / BM switch to the header, draft Malay strings for the theme and checkout.
- [ ] **Step 4:** Tests pass; `/ms/` home and checkout show Malay. Commit.

### Task 14: Sharing and consent

**Files:** `includes/marketing.php`, `tests/test-marketing.php`.

**Interfaces:** Produces `batik_og_tags(int $post_id): array`; options `batik_ga4`, `batik_meta_pixel`, `batik_tiktok_pixel`.

- [ ] **Step 1:** Failing tests: a product returns `og:title`, `og:description`, `og:image`, `og:url`; with IDs set, no tracking script is in the page source before consent.
- [ ] **Step 2:** Run. Expected: FAIL.
- [ ] **Step 3:** Implement the tags and a meta description in the page's language, a consent banner with equal "Accept" and "Decline" buttons, and loaders that run only after Accept.
- [ ] **Step 4:** Run. Expected: PASS. Commit.

### Task 15: Demo readiness

- [ ] **Step 1:** Full test and smoke run. Expected: all pass.
- [ ] **Step 2:** Guest order on a 390px screen from home to "order received", in English and Malay.
- [ ] **Step 3:** Keyboard-only pass; contrast check on every token pair in use; page weight and Lighthouse mobile score (target 85).
- [ ] **Step 4:** Owner walkthrough: add a product in under 5 minutes, then ship an order. Write it up in `docs/owner-guide.md`.
- [ ] **Step 5:** Commit; report what is still placeholder.

<?php
defined('ABSPATH') || exit;

add_action('after_setup_theme', function () {
    load_theme_textdomain('batik-atelier', get_template_directory() . '/languages');
    add_theme_support('title-tag');
    add_theme_support('woocommerce');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets']);
    register_nav_menus([
        'primary' => __('Header menu', 'batik-atelier'),
        'shop' => __('Footer: Shop', 'batik-atelier'),
        'learn' => __('Footer: Learn', 'batik-atelier'),
        'help' => __('Footer: Help', 'batik-atelier'),
    ]);
});

// The mockups have no sidebar, and WooCommerce's default one logs deprecation notices.
add_action('init', function () {
    remove_action('woocommerce_sidebar', 'woocommerce_get_sidebar', 10);
});

/** URL and cache-busting version of a theme file. */
function batik_asset(string $path): array
{
    $file = get_template_directory() . '/' . $path;
    return [get_template_directory_uri() . '/' . $path, is_file($file) ? (string) filemtime($file) : null];
}

add_action('wp_enqueue_scripts', function () {
    [$tokens, $v1] = batik_asset('assets/css/tokens.css');
    [$theme, $v2] = batik_asset('assets/css/theme.css');
    [$js, $v3] = batik_asset('assets/js/theme.js');
    wp_enqueue_style('batik-tokens', $tokens, [], $v1);
    wp_enqueue_style('batik-theme', $theme, ['batik-tokens'], $v2);
    wp_enqueue_script('batik-theme', $js, [], $v3, ['in_footer' => true, 'strategy' => 'defer']);
});

// The two faces seen above the fold load first.
add_action('wp_head', function () {
    foreach (['fraunces-300-latin', 'lato-400-latin'] as $font) {
        printf('<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url(get_template_directory_uri() . "/assets/fonts/$font.woff2"));
    }
}, 2);

/**
 * The wax line: one tapered stroke, drawn as a filled shape so it thins to a point at both ends.
 * Variants: header (under the wordmark), footer (under the footer wordmark), section (full-width divider).
 */
function batik_wax_line(string $variant): string
{
    $lines = [
        'header' => ['0 0 120 14', 'M0 8 C40 0 80 14 120 4 C80 17 40 3 0 8 Z'],
        'footer' => ['0 0 1200 44', 'M0 26 C240 8 400 44 640 22 C880 0 1000 8 1200 30 C1000 13 880 5 640 27 C400 49 240 13 0 26 Z'],
        'section' => ['0 0 1440 120', 'M0 60 C260 0 470 110 720 50 C970 -10 1200 80 1440 70 C1200 88 970 0 720 57 C470 117 260 7 0 60 Z'],
    ];
    [$box, $path] = $lines[$variant] ?? $lines['section'];
    $class = 'wax-line wax-line--' . (isset($lines[$variant]) ? $variant : 'section');
    return sprintf(
        '<svg class="%s" viewBox="%s" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="%s" fill="currentColor"/></svg>',
        esc_attr($class),
        esc_attr($box),
        esc_attr($path)
    );
}

/** Items in the cart, or 0 where there is no cart (admin, command line). */
function batik_cart_count(): int
{
    return function_exists('WC') && WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
}

// The header prints the main menu twice (bar and mobile panel); item IDs would repeat.
add_filter('nav_menu_item_id', '__return_empty_string');

/** A theme menu as a plain list, or nothing when the location has no menu. */
function batik_menu(string $location, string $class): void
{
    if (!has_nav_menu($location)) {
        return;
    }
    wp_nav_menu([
        'theme_location' => $location,
        'container' => false,
        'menu_class' => $class,
        'depth' => 1,
        'fallback_cb' => false,
    ]);
}

/* ---------- home page helpers ---------- */

/**
 * Published products a shopper can see, newest first.
 * $tax: taxonomy => term slug, such as ['product_cat' => 'men'] or ['pa_dye' => 'indigo'].
 * @return WC_Product[]
 */
function batik_newest_products(int $limit, array $tax = [], array $exclude = [], bool $with_picture = false): array
{
    if (!function_exists('wc_get_product')) {
        return [];
    }
    $tax_query = [['taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => ['exclude-from-catalog'], 'operator' => 'NOT IN']];
    foreach ($tax as $taxonomy => $slug) {
        $tax_query[] = ['taxonomy' => $taxonomy, 'field' => 'slug', 'terms' => [$slug]];
    }
    $args = [
        'post_type' => 'product',
        'post_status' => 'publish',
        'posts_per_page' => $limit,
        // Seeded products share a timestamp, so the ID settles the order (as the Store API does).
        'orderby' => ['date' => 'DESC', 'ID' => 'DESC'],
        'post__not_in' => array_map('intval', $exclude),
        'tax_query' => $tax_query,
        'fields' => 'ids',
        'no_found_rows' => true,
        'ignore_sticky_posts' => true,
    ];
    if ($with_picture) {
        $args['meta_query'] = [['key' => '_thumbnail_id', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC']];
    }
    return array_values(array_filter(array_map('wc_get_product', (new WP_Query($args))->posts)));
}

/** "RM 309", or "From RM 229" when sizes are priced differently. Empty when there is no price. */
function batik_price_text(WC_Product $product): string
{
    $min = $product->is_type('variable') ? $product->get_variation_price('min') : $product->get_price();
    $max = $product->is_type('variable') ? $product->get_variation_price('max') : $min;
    if ($min === '' || $min === null) {
        return '';
    }
    $amount = number_format_i18n((float) $min, floor((float) $min) == (float) $min ? 0 : 2);
    /* translators: %s: price in ringgit, such as 309 */
    $text = sprintf(__('RM %s', 'batik-atelier'), $amount);
    /* translators: %s: lowest price, such as RM 229 */
    return (float) $max > (float) $min ? sprintf(__('From %s', 'batik-atelier'), $text) : $text;
}

/** The pencilled note beside a price: "1 of 3", "Last piece", "Sold out" or nothing. */
function batik_edition_text(WC_Product $product): string
{
    if (!function_exists('batik_edition_label') || !function_exists('batik_stock_by_size')) {
        return '';
    }
    return batik_edition_label(array_sum(batik_stock_by_size($product)), (int) $product->get_meta('_batik_edition_total'));
}

/**
 * A matted print: the picture, or a plain slot when there is none, with an optional pencilled note.
 * Options: class (extra classes), size (image size), sizes (attribute), eager (load first), note.
 */
function batik_print(int $attachment_id, array $o = []): string
{
    $attributes = ['sizes' => $o['sizes'] ?? '(max-width: 959px) 90vw, 33vw'];
    if (!empty($o['eager'])) {
        $attributes += ['loading' => 'eager', 'fetchpriority' => 'high'];
    }
    $image = $attachment_id ? wp_get_attachment_image($attachment_id, $o['size'] ?? 'large', false, $attributes) : '';
    if ($image === '') {
        $image = '<span class="print__empty">' . esc_html__('Picture to come', 'batik-atelier') . '</span>';
    }
    $note = ($o['note'] ?? '') !== '' ? '<figcaption class="print__note">' . esc_html($o['note']) . '</figcaption>' : '';
    return sprintf(
        '<figure class="%s"><div class="print__slot">%s</div>%s</figure>',
        esc_attr(trim('print ' . ($o['class'] ?? ''))),
        $image,
        $note
    );
}

/** The shop page address, with a fallback while WooCommerce is off. */
function batik_shop_url(): string
{
    $url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : '';
    return $url ?: home_url('/shop/');
}

/** A product category's address, with a fallback when the category is missing. */
function batik_category_url(string $slug): string
{
    $link = get_term_link($slug, 'product_cat');
    return is_wp_error($link) ? batik_shop_url() : $link;
}

/** A page's address by its slug, with a guess at the address when the page is missing. */
function batik_page_url(string $slug): string
{
    $page = get_page_by_path($slug);
    return $page ? get_permalink($page) : home_url("/$slug/");
}

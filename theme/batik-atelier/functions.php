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

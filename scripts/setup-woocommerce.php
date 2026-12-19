<?php
// Activates WooCommerce and applies the demo shop settings. Safe to run again.
// Env: WP_ROOT (path to app/public). Run twice on a fresh site: activate, then set up.
$root = getenv('WP_ROOT');
if (!$root) {
    fwrite(STDERR, "WP_ROOT is required\n");
    exit(1);
}
$_SERVER['HTTP_HOST'] = 'batik.local';
$_SERVER['REQUEST_URI'] = '/';
require $root . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

if (!is_plugin_active('woocommerce/woocommerce.php')) {
    $result = activate_plugin('woocommerce/woocommerce.php');
    echo is_wp_error($result) ? 'activation failed: ' . $result->get_error_message() . "\n" : "activated\n";
    exit(is_wp_error($result) ? 1 : 0);
}

WC_Install::install();
WC_Install::create_pages();

$settings = [
    'woocommerce_default_country' => 'MY:KUL',
    'woocommerce_currency' => 'MYR',
    'woocommerce_currency_pos' => 'left_space',
    'woocommerce_allow_tracking' => 'no',
    'woocommerce_coming_soon' => 'no',
    'woocommerce_enable_guest_checkout' => 'yes',
    'woocommerce_onboarding_profile' => ['skipped' => true],
];
foreach ($settings as $key => $value) {
    update_option($key, $value);
}
delete_transient('_wc_activation_redirect');
flush_rewrite_rules();

echo 'WooCommerce ' . WC()->version . ', currency ' . get_woocommerce_currency() . "\n";
foreach (['shop', 'cart', 'checkout', 'myaccount'] as $page) {
    $id = wc_get_page_id($page);
    echo $page . ': ' . ($id > 0 ? get_permalink($id) : 'missing') . "\n";
}

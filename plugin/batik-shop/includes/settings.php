<?php
// Shop settings: WhatsApp number and social links, under the WooCommerce menu.

defined('ABSPATH') || exit;

const BATIK_DEFAULT_WHATSAPP = '60000000000';

function batik_whatsapp_url(string $message = ''): string
{
    $number = preg_replace('/\D+/', '', (string) get_option('batik_whatsapp', BATIK_DEFAULT_WHATSAPP));
    $url = 'https://wa.me/' . ($number !== '' ? $number : BATIK_DEFAULT_WHATSAPP);
    return $message === '' ? $url : $url . '?text=' . rawurlencode($message);
}

add_action('admin_init', function () {
    register_setting('batik_settings', 'batik_whatsapp', [
        'type' => 'string',
        'default' => BATIK_DEFAULT_WHATSAPP,
        'sanitize_callback' => fn ($v) => preg_replace('/\D+/', '', (string) $v) ?: BATIK_DEFAULT_WHATSAPP,
    ]);
    foreach (['batik_instagram', 'batik_tiktok'] as $option) {
        register_setting('batik_settings', $option, ['type' => 'string', 'default' => '', 'sanitize_callback' => 'esc_url_raw']);
    }
});

// options.php asks for manage_options by default; a shop manager must be able to save too.
add_filter('option_page_capability_batik_settings', fn () => 'manage_woocommerce');

add_action('admin_menu', function () {
    add_submenu_page('woocommerce', 'Shop settings', 'Shop settings', 'manage_woocommerce', 'batik-settings', 'batik_settings_page');
});

function batik_settings_page(): void
{
    echo '<div class="wrap"><h1>Shop settings</h1>';
    settings_errors();
    echo '<form method="post" action="options.php">';
    settings_fields('batik_settings');
    echo '<table class="form-table">';
    $fields = [
        'batik_whatsapp' => ['WhatsApp number', 'Digits only, with country code, for example 60123456789.', 'text'],
        'batik_instagram' => ['Instagram link', 'https://www.instagram.com/yourshop', 'url'],
        'batik_tiktok' => ['TikTok link', 'https://www.tiktok.com/@yourshop', 'url'],
    ];
    foreach ($fields as $name => [$label, $hint, $type]) {
        printf(
            '<tr><th><label for="%1$s">%2$s</label></th><td><input class="regular-text" type="%3$s" id="%1$s" name="%1$s" value="%4$s"><p class="description">%5$s</p></td></tr>',
            esc_attr($name),
            esc_html($label),
            esc_attr($type),
            esc_attr((string) get_option($name, $name === 'batik_whatsapp' ? BATIK_DEFAULT_WHATSAPP : '')),
            esc_html($hint)
        );
    }
    echo '</table>';
    submit_button();
    echo '</form></div>';
}

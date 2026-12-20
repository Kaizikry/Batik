<?php
/**
 * Plugin Name: Batik Shop
 * Description: Shop behaviour for the batik store. It stays in place when the theme changes.
 * Version: 0.1.0
 * Requires at least: 7.1
 * Requires PHP: 8.2
 * Requires Plugins: woocommerce
 * Text Domain: batik-shop
 */

defined('ABSPATH') || exit;

define('BATIK_SHOP_DIR', __DIR__);

require_once BATIK_SHOP_DIR . '/includes/catalog.php';
require_once BATIK_SHOP_DIR . '/includes/content-types.php';
require_once BATIK_SHOP_DIR . '/includes/settings.php';

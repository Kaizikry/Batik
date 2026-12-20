<?php defined('ABSPATH') || exit; ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e('Skip to content', 'batik-atelier'); ?></a>

<header class="site-header">
    <p class="notice-strip">
        <span class="notice-strip__long"><?php esc_html_e('Delivery across Malaysia. Free shipping over RM200 (placeholder amount).', 'batik-atelier'); ?></span>
        <span class="notice-strip__short"><?php esc_html_e('Free shipping over RM200', 'batik-atelier'); ?></span>
    </p>

    <div class="header-bar">
        <details class="mobile-menu">
            <summary class="mobile-menu__toggle"><?php esc_html_e('Menu', 'batik-atelier'); ?></summary>
            <nav class="mobile-menu__panel" aria-label="<?php esc_attr_e('Main', 'batik-atelier'); ?>">
                <?php batik_menu('primary', 'mobile-menu__list'); ?>
            </nav>
        </details>

        <nav class="main-nav" aria-label="<?php esc_attr_e('Main', 'batik-atelier'); ?>">
            <?php batik_menu('primary', 'main-nav__list'); ?>
        </nav>

        <a class="wordmark" href="<?php echo esc_url(home_url('/')); ?>" rel="home">
            <span class="wordmark__name"><?php bloginfo('name'); ?></span>
            <?php echo batik_wax_line('header'); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG ?>
        </a>

        <div class="header-tools">
            <?php do_action('batik_atelier_language_switch'); // The EN / BM switch is added here by the Malay task. ?>
            <a class="cart-link" href="<?php echo esc_url(function_exists('wc_get_cart_url') ? wc_get_cart_url() : home_url('/cart/')); ?>">
                <?php
                /* translators: %s: number of items in the cart */
                printf(esc_html__('Cart (%s)', 'batik-atelier'), '<span class="cart-link__count">' . esc_html((string) batik_cart_count()) . '</span>');
                ?>
            </a>
        </div>
    </div>
</header>

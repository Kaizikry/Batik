<?php defined('ABSPATH') || exit; ?>
<footer class="site-footer">
    <div class="site-footer__inner">
        <p class="footer-wordmark"><?php bloginfo('name'); ?></p>
        <?php echo batik_wax_line('footer'); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG ?>

        <div class="footer-columns">
            <?php
            $columns = [
                'shop' => __('Shop', 'batik-atelier'),
                'learn' => __('Learn', 'batik-atelier'),
                'help' => __('Help', 'batik-atelier'),
            ];
            foreach ($columns as $location => $heading) :
                if (!has_nav_menu($location)) {
                    continue;
                }
                ?>
                <nav class="footer-menu" aria-labelledby="footer-menu-<?php echo esc_attr($location); ?>">
                    <h2 class="footer-menu__heading" id="footer-menu-<?php echo esc_attr($location); ?>"><?php echo esc_html($heading); ?></h2>
                    <?php batik_menu($location, 'footer-menu__list'); ?>
                </nav>
            <?php endforeach; ?>
            <?php do_action('batik_atelier_footer_signup'); // The email signup is added here by the forms task. ?>
        </div>

        <div class="footer-base">
            <p><?php esc_html_e("Pay with FPX online banking, Touch 'n Go eWallet or GrabPay.", 'batik-atelier'); ?> <?php esc_html_e('Demo mode. No real payment is taken on this site yet.', 'batik-atelier'); ?></p>
            <p><?php esc_html_e('Pictures are stand-in drawings until the maker sends photographs.', 'batik-atelier'); ?></p>
        </div>
    </div>
</footer>
<?php if (function_exists('batik_whatsapp_url')) : ?>
    <a class="whatsapp-button" href="<?php echo esc_url(batik_whatsapp_url()); ?>" target="_blank" rel="noopener">
        <?php esc_html_e('Chat on WhatsApp', 'batik-atelier'); ?><span class="screen-reader-text"> <?php esc_html_e('(opens in a new tab)', 'batik-atelier'); ?></span>
    </a>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>

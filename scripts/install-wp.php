<?php
// One-off installer for the LocalWP demo site. Needs the site running in LocalWP.
// Env: WP_ROOT (path to app/public), WP_ADMIN_PASS (from local-admin.txt).
$root = getenv('WP_ROOT');
$pass = getenv('WP_ADMIN_PASS');
if (!$root || !$pass) {
    fwrite(STDERR, "WP_ROOT and WP_ADMIN_PASS are required\n");
    exit(1);
}

define('WP_INSTALLING', true);
$_SERVER['HTTP_HOST'] = 'batik.local';
$_SERVER['REQUEST_URI'] = '/';

// No "your site is ready" email for a local demo.
function wp_new_blog_notification() {}

require $root . '/wp-load.php';
require ABSPATH . 'wp-admin/includes/upgrade.php';

if (is_blog_installed()) {
    echo "already installed\n";
    exit(0);
}

wp_install('Batik (demo)', 'batikadmin', 'admin@example.com', false, '', $pass);

global $wp_rewrite;
update_option('siteurl', 'http://batik.local');
update_option('home', 'http://batik.local');
update_option('timezone_string', 'Asia/Kuala_Lumpur');
update_option('blog_public', 0);
$wp_rewrite->set_permalink_structure('/%postname%/');
$wp_rewrite->flush_rules();

echo is_blog_installed() ? "installed\n" : "failed\n";

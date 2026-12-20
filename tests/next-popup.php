<?php
// Prints the venue the home page should mark as the next pop-up (the soonest dated
// upcoming one), or nothing when there is none. Used by tests\smoke.ps1.
// Run: scripts\php.ps1 tests\next-popup.php
$_SERVER['HTTP_HOST'] = 'batik.local';
$_SERVER['REQUEST_URI'] = '/';
require getenv('WP_ROOT') . '/wp-load.php';

foreach (batik_upcoming_popups(current_time('Y-m-d')) as $popup) {
    if ($popup['start'] !== '') {
        echo $popup['title'];
        break;
    }
}

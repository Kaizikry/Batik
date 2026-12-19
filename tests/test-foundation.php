<?php
test('plugin and theme are active', function () {
    assert_true(is_plugin_active('batik-shop/batik-shop.php'));
    assert_same('batik-atelier', get_stylesheet());
});

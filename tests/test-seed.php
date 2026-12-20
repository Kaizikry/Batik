<?php
// Counts the demo content by its seed marker (meta _batik_seed), so posts made by other
// tests never change the result. Seeding changes the dev database on purpose and is safe to repeat.

require_once dirname(__DIR__) . '/scripts/seed-demo.php';

const BATIK_TEST_SEED_PRODUCTS = [
    'men' => ['kemeja-bunga-raya', 'kemeja-awan', 'kemeja-sirih', 'kemeja-tanjung', 'kemeja-rebung', 'kemeja-larat'],
    'women' => ['gaun-sirih', 'blaus-tanjung', 'blaus-larat', 'gaun-bunga-raya'],
];
const BATIK_TEST_SEED_MOTIFS = ['bunga-raya', 'pucuk-rebung', 'awan-larat', 'daun-sirih', 'bunga-tanjung'];
const BATIK_TEST_SEED_PAGES = ['our-story', 'what-is-batik', 'find-us', 'size-care', 'shipping-returns', 'contact', 'bulk-order', 'privacy', 'terms'];

/** Posts of a type that carry one of these seed keys. */
function batik_test_seeded(string $type, array $keys, string $status = 'publish'): array
{
    return get_posts([
        'post_type' => $type,
        'post_status' => $status,
        'numberposts' => -1,
        'meta_query' => [['key' => '_batik_seed', 'value' => $keys, 'compare' => 'IN']],
    ]);
}

test('seeding twice gives the same counts', function () {
    batik_seed_demo();
    $count = fn () => [
        count(batik_test_seeded('product', array_merge(...array_values(BATIK_TEST_SEED_PRODUCTS)))),
        count(batik_test_seeded('batik_motif', BATIK_TEST_SEED_MOTIFS)),
        count(batik_test_seeded('page', BATIK_TEST_SEED_PAGES)),
        count(get_posts(['post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => '_batik_seed_image', 'fields' => 'ids'])),
    ];
    $first = $count();
    batik_seed_demo();
    assert_same($first, $count());
    assert_same([10, 5, 9], array_slice($first, 0, 3));
});

test('seeded products: 6 men, 4 women, priced, sized, pictured', function () {
    foreach (BATIK_TEST_SEED_PRODUCTS as $category => $keys) {
        $products = batik_test_seeded('product', $keys);
        assert_same(count($keys), count($products), "published $category products");
        foreach ($products as $post) {
            $product = wc_get_product($post->ID);
            assert_true(has_term($category, 'product_cat', $post->ID), "$post->post_title is in $category");
            assert_same(['S', 'M', 'L', 'XL', 'XXL'], array_keys(batik_stock_by_size($product)));
            assert_true((float) $product->get_variation_price('min') > 0, "$post->post_title has a price");
            assert_true($product->get_image_id() > 0, "$post->post_title has a picture");
            assert_same('Stand-in picture', get_post($product->get_image_id())->post_excerpt);
            assert_true((int) $product->get_meta('_batik_motif_id') > 0, "$post->post_title has a motif");
        }
    }
});

test('mockup names and prices', function () {
    $find = fn ($key) => wc_get_product(batik_test_seeded('product', [$key])[0]->ID);
    assert_same('Kemeja Bunga Raya', $find('kemeja-bunga-raya')->get_name());
    assert_same(309.0, (float) $find('kemeja-bunga-raya')->get_variation_price('min'));
    assert_same(359.0, (float) $find('gaun-sirih')->get_variation_price('min'));
    assert_same(229.0, (float) $find('blaus-tanjung')->get_variation_price('min'));
    assert_same(0, array_sum(batik_stock_by_size($find('kemeja-larat'))));
});

test('five motifs with a draft meaning and a stand-in picture', function () {
    $motifs = batik_test_seeded('batik_motif', BATIK_TEST_SEED_MOTIFS);
    assert_same(5, count($motifs));
    foreach ($motifs as $motif) {
        assert_true(str_contains($motif->post_content, 'Draft, to confirm with the maker'), "$motif->post_title carries the draft note");
        assert_true(get_post_thumbnail_id($motif->ID) > 0, "$motif->post_title has a picture");
    }
});

test('four pop-ups dated in 2027', function () {
    $popups = get_posts([
        'post_type' => 'batik_popup',
        'post_status' => 'publish',
        'numberposts' => -1,
        'meta_query' => [['key' => '_batik_seed', 'value' => ['mid-valley', 'gurney-plaza', 'aeon-tebrau', 'imago-kk'], 'compare' => 'IN']],
    ]);
    assert_same(4, count($popups));
    foreach ($popups as $popup) {
        foreach (['start', 'end'] as $key) {
            assert_true(str_starts_with((string) get_post_meta($popup->ID, $key, true), '2027-'), "$popup->post_title $key is in 2027");
        }
        assert_true((string) get_post_meta($popup->ID, 'city', true) !== '');
    }
});

test('nine pages with templates, draft notes and no craft claims', function () {
    $pages = batik_test_seeded('page', BATIK_TEST_SEED_PAGES);
    assert_same(9, count($pages));
    $templates = ['what-is-batik' => 'templates/motifs.php', 'find-us' => 'templates/find-us.php', 'contact' => 'templates/contact.php', 'bulk-order' => 'templates/bulk-order.php'];
    foreach ($pages as $page) {
        assert_true(str_contains($page->post_content, 'Draft, to confirm with the maker') || str_contains($page->post_content, 'Placeholder'), "$page->post_name carries a draft note");
        $actual = (string) get_post_meta($page->ID, '_wp_page_template', true);
        assert_same($templates[$page->post_name] ?? '', $actual === 'default' ? '' : $actual);
    }
});

test('no seeded text claims the work is hand drawn', function () {
    $texts = [];
    foreach (batik_test_seeded('page', BATIK_TEST_SEED_PAGES) as $post) {
        $texts[] = $post->post_title . ' ' . $post->post_content;
    }
    foreach (batik_test_seeded('batik_motif', BATIK_TEST_SEED_MOTIFS) as $post) {
        $texts[] = $post->post_title . ' ' . $post->post_content;
    }
    foreach (batik_test_seeded('product', array_merge(...array_values(BATIK_TEST_SEED_PRODUCTS))) as $post) {
        $texts[] = $post->post_title . ' ' . $post->post_content;
    }
    assert_true(count($texts) === 24);
    foreach ($texts as $text) {
        assert_true(!preg_match('/hand[- ]?(drawn|made|painted|crafted)|batik tulis|\btulis\b/i', $text), 'craft claim in: ' . substr($text, 0, 60));
    }
});

/** Seeded items of the menu at a theme location: [title => url], in menu order. */
function batik_test_menu_links(string $location): array
{
    $menu_id = get_nav_menu_locations()[$location] ?? 0;
    $links = [];
    foreach (wp_get_nav_menu_items($menu_id) ?: [] as $item) {
        if (get_post_meta($item->ID, '_batik_seed', true) !== '') {
            $links[$item->title] = $item->url;
        }
    }
    return $links;
}

test('four menus are made and placed in the theme locations', function () {
    batik_seed_demo();
    $page = fn ($slug) => get_permalink(get_page_by_path($slug));
    $cat = fn ($slug) => get_term_link($slug, 'product_cat');
    assert_same([
        'Men' => $cat('men'),
        'Women' => $cat('women'),
        'Motifs' => $page('what-is-batik'),
        'Find us' => $page('find-us'),
    ], batik_test_menu_links('primary'));
    assert_same([
        'Men' => $cat('men'),
        'Women' => $cat('women'),
        'Size and care guide' => $page('size-care'),
    ], batik_test_menu_links('shop'));
    assert_same([
        'Our story' => $page('our-story'),
        'What is batik' => $page('what-is-batik'),
        'Motif dictionary' => $page('what-is-batik') . '#motif-dictionary',
    ], batik_test_menu_links('learn'));
    assert_same([
        'Shipping and returns' => $page('shipping-returns'),
        'Contact' => $page('contact'),
        'Bulk orders' => $page('bulk-order'),
        'Privacy policy' => $page('privacy'),
        'Terms of sale' => $page('terms'),
    ], batik_test_menu_links('help'));
});

test('seeding twice does not duplicate menus or menu items', function () {
    batik_seed_demo();
    $count = fn () => [
        count(get_terms(['taxonomy' => 'nav_menu', 'hide_empty' => false, 'meta_key' => '_batik_seed'])),
        count(get_posts(['post_type' => 'nav_menu_item', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_batik_seed'])),
    ];
    $first = $count();
    batik_seed_demo();
    assert_same($first, $count());
    assert_same([4, 15], $first);
});

test('motif rewrite rule is flushed', function () {
    batik_seed_demo();
    assert_true(array_key_exists('motif/([^/]+)(?:/([0-9]+))?/?$', (array) get_option('rewrite_rules')), 'motif URLs are routed');
});

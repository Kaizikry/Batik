<?php
// Every fixture carries its own marker as the Malay name, so cleanup finds exactly
// what a test created, even when the code under test saved something it should not have.

function batik_test_product_ids(string $marker): array
{
    return get_posts([
        'post_type' => 'product',
        'post_status' => 'any',
        'numberposts' => -1,
        'fields' => 'ids',
        'meta_key' => '_batik_name_ms',
        'meta_value' => $marker,
    ]);
}

function batik_test_variation_ids(int $product_id): array
{
    return get_posts([
        'post_type' => 'product_variation',
        'post_parent' => $product_id,
        'post_status' => 'any',
        'numberposts' => -1,
        'fields' => 'ids',
    ]);
}

function batik_test_delete_products(string $marker): void
{
    foreach (batik_test_product_ids($marker) as $id) {
        // WooCommerce only cascades to variations for a logged-in user.
        foreach (batik_test_variation_ids($id) as $variation_id) {
            wc_get_product($variation_id)->delete(true);
        }
        wc_get_product($id)->delete(true);
    }
}

function batik_test_product_data(string $marker, array $overrides = []): array
{
    return array_merge([
        'name' => 'Test shirt',
        'name_ms' => $marker,
        'description' => 'A test fixture.',
        'category' => 'men',
        'price' => 309,
        'dye' => 'sogan',
        'sleeve' => 'short',
        'motif_id' => 123,
        'edition_total' => 3,
        'stock' => ['S' => 0, 'M' => 1, 'L' => 2],
        'image_ids' => [901, 902, 903],
        'status' => 'publish',
    ], $overrides);
}

test('edition label', function () {
    assert_same('Sold out', batik_edition_label(0, 3));
    assert_same('1 of 3', batik_edition_label(1, 3));
    assert_same('3 of 3', batik_edition_label(5, 3));
    assert_same('Last piece', batik_edition_label(1, 0));
    assert_same('', batik_edition_label(4, 0));
    assert_same('Sold out', batik_edition_label(0, 0));
});

test('catalogue has its attributes and categories, set up only once', function () {
    $count = fn () => [
        count(wc_get_attribute_taxonomies()),
        (int) wp_count_terms(['taxonomy' => 'pa_size', 'hide_empty' => false]),
        (int) wp_count_terms(['taxonomy' => 'pa_dye', 'hide_empty' => false]),
        (int) wp_count_terms(['taxonomy' => 'pa_sleeve', 'hide_empty' => false]),
        (int) wp_count_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]),
    ];
    foreach (['pa_size', 'pa_dye', 'pa_sleeve'] as $taxonomy) {
        assert_true(taxonomy_exists($taxonomy), "missing taxonomy $taxonomy");
    }
    foreach (['men', 'women'] as $slug) {
        assert_true((bool) get_term_by('slug', $slug, 'product_cat'), "missing category $slug");
    }
    $before = $count();
    batik_setup_catalog();
    assert_same($before, $count());

    $sizes = get_terms(['taxonomy' => 'pa_size', 'hide_empty' => false, 'orderby' => 'meta_value_num', 'meta_key' => 'order', 'fields' => 'names']);
    assert_same(['S', 'M', 'L', 'XL', 'XXL'], array_values(array_intersect($sizes, ['S', 'M', 'L', 'XL', 'XXL'])));
});

test('create product stores sizes, stock, price and details', function () {
    $marker = 'batik-test-' . wp_generate_uuid4();
    try {
        $id = batik_create_product(batik_test_product_data($marker));
        assert_true(is_int($id), is_wp_error($id) ? $id->get_error_message() : 'no product id');
        $product = wc_get_product($id);

        assert_same(['S' => 0, 'M' => 1, 'L' => 2, 'XL' => 0, 'XXL' => 0], batik_stock_by_size($product));
        assert_same(309.0, (float) $product->get_variation_regular_price());
        assert_same('variable', $product->get_type());
        assert_same('publish', $product->get_status());
        assert_same('Test shirt', $product->get_name());
        assert_same('A test fixture.', $product->get_description());
        assert_same(5, count($product->get_children()));
        assert_same('instock', $product->get_stock_status());
        assert_same(['men'], wp_get_post_terms($id, 'product_cat', ['fields' => 'slugs']));
        assert_same('Sogan', $product->get_attribute('pa_dye'));
        assert_same('Short', $product->get_attribute('pa_sleeve'));
        assert_same($marker, $product->get_meta('_batik_name_ms'));
        assert_same(123, (int) $product->get_meta('_batik_motif_id'));
        assert_same(3, (int) $product->get_meta('_batik_edition_total'));
        assert_same(901, (int) $product->get_image_id());
        assert_same([902, 903], array_map('intval', $product->get_gallery_image_ids()));

        // A shopper picking a size must land on a real variation.
        $store = WC_Data_Store::load('product');
        $medium = wc_get_product($store->find_matching_product_variation($product, ['attribute_pa_size' => 'm']));
        assert_true($medium instanceof WC_Product_Variation, 'no variation for size M');
        assert_same(true, $medium->get_manage_stock());
        assert_same(1, $medium->get_stock_quantity());
    } finally {
        batik_test_delete_products($marker);
    }
    assert_same([], batik_test_variation_ids($id));
});

test('create product works without the optional fields', function () {
    $marker = 'batik-test-' . wp_generate_uuid4();
    try {
        $id = batik_create_product([
            'name' => 'Test dress',
            'name_ms' => $marker,
            'category' => 'women',
            'price' => '229.50',
            'stock' => [],
        ]);
        assert_true(is_int($id), is_wp_error($id) ? $id->get_error_message() : 'no product id');
        $product = wc_get_product($id);

        assert_same(['S' => 0, 'M' => 0, 'L' => 0, 'XL' => 0, 'XXL' => 0], batik_stock_by_size($product));
        assert_same(229.5, (float) $product->get_variation_regular_price());
        assert_same('publish', $product->get_status());
        assert_same('outofstock', $product->get_stock_status());
        assert_same('', $product->get_attribute('pa_dye'));
        assert_same('', $product->get_attribute('pa_sleeve'));
        assert_same(0, (int) $product->get_meta('_batik_motif_id'));
        assert_same(0, (int) $product->get_meta('_batik_edition_total'));
        assert_same(0, (int) $product->get_image_id());
    } finally {
        batik_test_delete_products($marker);
    }
});

test('create product accepts a plain price from text or code', function () {
    $marker = 'batik-test-' . wp_generate_uuid4();
    try {
        foreach ([['1000', 1000.0], ['309.90', 309.9], [229.5, 229.5], [289, 289.0]] as [$price, $stored]) {
            $id = batik_create_product(batik_test_product_data($marker, ['price' => $price]));
            assert_true(is_int($id), is_wp_error($id) ? $id->get_error_message() : 'no product id');
            assert_same($stored, (float) wc_get_product($id)->get_variation_regular_price());
        }
    } finally {
        batik_test_delete_products($marker);
    }
});

test('create product removes everything when a size cannot be saved', function () {
    $marker = 'batik-test-' . wp_generate_uuid4();
    $parent_id = 0;
    $attempts = 0;
    // Lets two sizes save, then makes wp_insert_post refuse the rest.
    $refuse = function (bool $empty, array $post) use (&$parent_id, &$attempts): bool {
        if ($post['post_type'] !== 'product_variation') {
            return $empty;
        }
        $parent_id = (int) $post['post_parent'];
        return ++$attempts > 2 ? true : $empty;
    };
    add_filter('wp_insert_post_empty_content', $refuse, 10, 2);
    try {
        $result = batik_create_product(batik_test_product_data($marker));
        assert_true(is_wp_error($result), 'reported success with sizes missing');
        assert_same('batik_save', $result->get_error_code());
        assert_true($parent_id > 0, 'the filter never saw a variation');
        assert_same([], batik_test_product_ids($marker));
        assert_same([], batik_test_variation_ids($parent_id));
    } finally {
        remove_filter('wp_insert_post_empty_content', $refuse, 10);
        batik_test_delete_products($marker);
    }
});

test('create product refuses bad input and saves nothing', function () {
    $marker = 'batik-test-' . wp_generate_uuid4();
    $bad = [
        'price 0' => ['price' => 0],
        'price not a number' => ['price' => 'abc'],
        'price in scientific notation' => ['price' => '1e3'],
        'price with three decimals' => ['price' => '9.999'],
        'price with a trailing newline' => ['price' => "309\n"],
        'negative price' => ['price' => -5],
        'empty name' => ['name' => '  '],
        'negative stock' => ['stock' => ['M' => -1]],
        'fractional stock' => ['stock' => ['M' => 1.5]],
        'unknown size' => ['stock' => ['XS' => 1]],
        'stock not a list' => ['stock' => 5],
        'unknown category' => ['category' => 'kids'],
        'unknown dye' => ['dye' => 'pink'],
        'unknown sleeve' => ['sleeve' => 'puffed'],
        'negative edition' => ['edition_total' => -1],
        'unknown status' => ['status' => 'live'],
    ];
    try {
        foreach ($bad as $case => $overrides) {
            $result = batik_create_product(batik_test_product_data($marker, $overrides));
            assert_true(is_wp_error($result), "accepted: $case");
        }
        assert_same([], batik_test_product_ids($marker));
    } finally {
        batik_test_delete_products($marker);
    }
});

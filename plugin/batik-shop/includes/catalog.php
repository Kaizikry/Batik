<?php
// Catalogue data: sizes, dyes, sleeves, categories and how a product is created.

defined('ABSPATH') || exit;

const BATIK_SIZES = ['S', 'M', 'L', 'XL', 'XXL'];
const BATIK_DYES = ['sogan' => 'Sogan', 'indigo' => 'Indigo', 'secang' => 'Secang', 'kunyit' => 'Kunyit'];
const BATIK_SLEEVES = ['short' => 'Short', 'long' => 'Long'];
const BATIK_CATEGORIES = ['men' => 'Men', 'women' => 'Women'];

// After WooCommerce has registered its own taxonomies (init 5).
add_action('init', function () {
    if (get_option('batik_catalog_version') !== '1') {
        batik_setup_catalog();
        update_option('batik_catalog_version', '1');
    }
}, 20);

/** Creates whatever is missing of the attributes, their terms and the categories. */
function batik_setup_catalog(): void
{
    $attributes = [
        'size' => ['Size', array_combine(array_map('strtolower', BATIK_SIZES), BATIK_SIZES)],
        'dye' => ['Dye', BATIK_DYES],
        'sleeve' => ['Sleeve', BATIK_SLEEVES],
    ];
    foreach ($attributes as $slug => [$label, $terms]) {
        if (!wc_attribute_taxonomy_id_by_name($slug)) {
            wc_create_attribute(['name' => $label, 'slug' => $slug, 'order_by' => 'menu_order']);
        }
        $taxonomy = "pa_$slug";
        // WooCommerce only registers a new attribute's taxonomy on the next request.
        if (!taxonomy_exists($taxonomy)) {
            register_taxonomy($taxonomy, ['product', 'product_variation'], ['hierarchical' => false, 'show_ui' => false, 'rewrite' => false]);
        }
        batik_add_terms($taxonomy, $terms);
    }
    batik_add_terms('product_cat', BATIK_CATEGORIES);
}

function batik_add_terms(string $taxonomy, array $terms): void
{
    $order = 0;
    foreach ($terms as $slug => $name) {
        if (!get_term_by('slug', $slug, $taxonomy)) {
            $term = wp_insert_term($name, $taxonomy, ['slug' => $slug]);
            if (!is_wp_error($term)) {
                update_term_meta($term['term_id'], 'order', $order);
            }
        }
        $order++;
    }
}

/** The small note beside a price. An edition total of 0 means the run is not numbered. */
function batik_edition_label(int $in_stock, int $edition_total): string
{
    if ($in_stock <= 0) {
        return __('Sold out', 'batik-shop');
    }
    if ($edition_total > 0) {
        return sprintf(__('%1$d of %2$d', 'batik-shop'), min($in_stock, $edition_total), $edition_total);
    }
    return $in_stock === 1 ? __('Last piece', 'batik-shop') : '';
}

/** Pieces in stock per size label, smallest size first. */
function batik_stock_by_size(WC_Product $product): array
{
    $found = [];
    foreach ($product->get_children() as $variation_id) {
        $variation = wc_get_product($variation_id);
        if (!$variation) {
            continue;
        }
        $slug = $variation->get_attributes()['pa_size'] ?? '';
        // A disabled variation cannot be bought, whatever its stock says.
        $found[$slug] = $variation->get_status() === 'publish' ? max(0, (int) $variation->get_stock_quantity()) : 0;
    }
    $stock = [];
    foreach (BATIK_SIZES as $size) {
        $slug = strtolower($size);
        if (isset($found[$slug])) {
            $stock[$size] = $found[$slug];
        }
    }
    return $stock;
}

/**
 * Creates a product with one variation per size.
 *
 * Required: name, category (men|women), price. Optional: name_ms, description,
 * dye and sleeve (term slugs), motif_id, edition_total, stock (size => pieces,
 * missing sizes are 0), image_ids (first is the main photo), status
 * (publish by default, or draft, pending, private). Values must be unslashed.
 */
function batik_create_product(array $data): int|WP_Error
{
    $name = sanitize_text_field($data['name'] ?? '');
    if ($name === '') {
        return new WP_Error('batik_name', __('Enter a product name.', 'batik-shop'));
    }
    $price = $data['price'] ?? '';
    // is_numeric() is too loose: WooCommerce would strip the "e" from "1e3" and store 13.
    $plain = (is_string($price) || is_int($price) || is_float($price)) && preg_match('/^\d+(\.\d{1,2})?$/D', (string) $price);
    if (!$plain || $price <= 0) {
        return new WP_Error('batik_price', __('Enter a price above 0.', 'batik-shop'));
    }
    $category = $data['category'] ?? '';
    if (!isset(BATIK_CATEGORIES[$category])) {
        return new WP_Error('batik_category', __('Choose Men or Women.', 'batik-shop'));
    }
    $status = $data['status'] ?? 'publish';
    if (!in_array($status, ['publish', 'draft', 'pending', 'private'], true)) {
        return new WP_Error('batik_status', __('Unknown product status.', 'batik-shop'));
    }
    $choices = ['dye' => BATIK_DYES, 'sleeve' => BATIK_SLEEVES];
    foreach ($choices as $key => $allowed) {
        $value = $data[$key] ?? '';
        if ($value !== '' && !isset($allowed[$value])) {
            return new WP_Error("batik_$key", sprintf(__('Unknown %s.', 'batik-shop'), $key));
        }
    }
    $edition_total = filter_var($data['edition_total'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    if ($edition_total === false) {
        return new WP_Error('batik_edition', __('The edition size must be 0 or a whole number.', 'batik-shop'));
    }
    $stock = $data['stock'] ?? [];
    if (!is_array($stock) || array_diff(array_keys($stock), BATIK_SIZES)) {
        return new WP_Error('batik_stock', __('Stock must be listed by size: S, M, L, XL or XXL.', 'batik-shop'));
    }
    foreach ($stock as $size => $quantity) {
        $stock[$size] = filter_var($quantity, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($stock[$size] === false) {
            return new WP_Error('batik_stock', sprintf(__('Stock for size %s must be 0 or a whole number.', 'batik-shop'), $size));
        }
    }

    batik_setup_catalog();

    $slugs = ['size' => array_map('strtolower', BATIK_SIZES)];
    foreach (array_keys($choices) as $key) {
        if (($data[$key] ?? '') !== '') {
            $slugs[$key] = [$data[$key]];
        }
    }
    $attributes = [];
    foreach ($slugs as $key => $term_slugs) {
        $attribute = new WC_Product_Attribute();
        $attribute->set_id(wc_attribute_taxonomy_id_by_name($key));
        $attribute->set_name("pa_$key");
        $attribute->set_options(array_map(fn ($slug) => get_term_by('slug', $slug, "pa_$key")->term_id, $term_slugs));
        $attribute->set_position(count($attributes));
        $attribute->set_visible(true);
        $attribute->set_variation($key === 'size');
        $attributes[] = $attribute;
    }

    $images = array_values(array_filter(array_map('absint', $data['image_ids'] ?? [])));

    $product = new WC_Product_Variable();
    $product->set_name($name);
    $product->set_description(wp_kses_post($data['description'] ?? ''));
    $product->set_status($status);
    $product->set_category_ids([get_term_by('slug', $category, 'product_cat')->term_id]);
    $product->set_attributes($attributes);
    $product->set_image_id($images[0] ?? 0);
    $product->set_gallery_image_ids(array_slice($images, 1));
    $product->update_meta_data('_batik_name_ms', sanitize_text_field($data['name_ms'] ?? ''));
    $product->update_meta_data('_batik_motif_id', absint($data['motif_id'] ?? 0));
    $product->update_meta_data('_batik_edition_total', $edition_total);
    $id = $product->save();
    if (!$id) {
        return new WP_Error('batik_save', __('The product could not be saved.', 'batik-shop'));
    }

    $saved = [];
    foreach (BATIK_SIZES as $position => $size) {
        $variation = new WC_Product_Variation();
        $variation->set_parent_id($id);
        $variation->set_attributes(['pa_size' => strtolower($size)]);
        $variation->set_menu_order($position);
        $variation->set_regular_price((string) $price);
        $variation->set_manage_stock(true);
        $variation->set_stock_quantity($stock[$size] ?? 0);
        // A failed insert throws nothing; the ID just stays 0.
        if (!$variation->save()) {
            foreach ($saved as $made) {
                $made->delete(true);
            }
            $product->delete(true);
            return new WP_Error('batik_save', __('The product could not be saved.', 'batik-shop'));
        }
        $saved[] = $variation;
    }
    // Brings the parent's price range and stock status in line with its sizes.
    WC_Product_Variable::sync($id);

    return $id;
}

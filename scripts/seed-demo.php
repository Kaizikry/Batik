<?php
// Demo content: products, motifs, pop-ups, story blocks and pages, with stand-in pictures.
// Run: scripts\php.ps1 scripts\seed-demo.php   (safe to run again: nothing is duplicated)
// Every post made here carries the meta _batik_seed (its key), which is how it is found again.
// Names, prices and dates are placeholders. Menus carry _batik_seed as term meta, menu items as post meta.

$batik_seed_from_cli = !defined('ABSPATH');
if ($batik_seed_from_cli) {
    $root = getenv('WP_ROOT');
    if (!$root) {
        fwrite(STDERR, "WP_ROOT is required; run this through scripts\\php.ps1\n");
        exit(1);
    }
    $_SERVER['HTTP_HOST'] = 'batik.local';
    $_SERVER['REQUEST_URI'] = '/';
    define('WP_DISABLE_FATAL_ERROR_HANDLER', true);
    require $root . '/wp-load.php';
}

const BATIK_SEED_DRAFT = 'Draft, to confirm with the maker.';

/** The post of this type that the seed made under this key, or 0. */
function batik_seed_find(string $type, string $key): int
{
    $ids = get_posts([
        'post_type' => $type,
        'post_status' => 'any',
        'numberposts' => 1,
        'fields' => 'ids',
        'meta_query' => [['key' => '_batik_seed', 'value' => $key]],
    ]);
    return $ids ? (int) $ids[0] : 0;
}

/** Adds the stand-in picture seed/images/<slug>.png to the media library once; returns its ID. */
function batik_seed_image(string $slug, string $title): int
{
    $found = get_posts(['post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_batik_seed_image', 'meta_value' => $slug]);
    if ($found) {
        return (int) $found[0];
    }
    $source = dirname(__DIR__) . "/seed/images/$slug.png";
    if (!is_file($source)) {
        throw new RuntimeException("Missing picture: $source (run node design/cloth-studies.mjs)");
    }
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $tmp = wp_tempnam("$slug.png");
    copy($source, $tmp);
    $id = media_handle_sideload(['name' => "$slug.png", 'tmp_name' => $tmp], 0, null, [
        'post_title' => "Stand-in picture: $title",
        'post_excerpt' => 'Stand-in picture',
    ]);
    if (is_wp_error($id)) {
        @unlink($tmp);
        throw new RuntimeException("Picture $slug: " . $id->get_error_message());
    }
    update_post_meta($id, '_wp_attachment_image_alt', "Stand-in picture: $title");
    update_post_meta($id, '_batik_seed_image', $slug);
    return (int) $id;
}

function batik_seed_demo_data(): array
{
    $draft = BATIK_SEED_DRAFT;
    $motifs = [
        'bunga-raya' => ['Bunga raya', "The hibiscus, Malaysia's national flower. Its five petals are often read as a sign of national pride. $draft"],
        'pucuk-rebung' => ['Pucuk rebung', "The young bamboo shoot, drawn as a row of triangles. It is often read as growth and good fortune. $draft"],
        'awan-larat' => ['Awan larat', "A flowing, trailing vine that curls like cloud. It is often read as a line that carries on without end. $draft"],
        'daun-sirih' => ['Daun sirih', "The betel leaf, offered to guests in Malay custom. It is often read as welcome and respect. $draft"],
        'bunga-tanjung' => ['Bunga tanjung', "A small, sweetly scented flower, drawn in repeating clusters. It is often read as gentle charm. $draft"],
    ];
    // key => [name, category, price, dye, sleeve, motif, edition_total, stock by size]
    $products = [
        'kemeja-bunga-raya' => ['Kemeja Bunga Raya', 'men', '309', 'sogan', 'short', 'bunga-raya', 3, ['M' => 1]],
        'kemeja-awan' => ['Kemeja Awan', 'men', '289', 'indigo', 'long', 'awan-larat', 0, ['S' => 2, 'M' => 4, 'L' => 4, 'XL' => 2, 'XXL' => 1]],
        'kemeja-sirih' => ['Kemeja Sirih', 'men', '309', 'secang', 'short', 'daun-sirih', 0, ['S' => 1, 'M' => 3, 'L' => 3, 'XL' => 2]],
        'kemeja-tanjung' => ['Kemeja Tanjung', 'men', '269', 'kunyit', 'short', 'bunga-tanjung', 0, ['S' => 2, 'M' => 3, 'L' => 3, 'XL' => 2, 'XXL' => 1]],
        'kemeja-rebung' => ['Kemeja Rebung', 'men', '329', 'indigo', 'long', 'pucuk-rebung', 0, ['S' => 2, 'M' => 3, 'L' => 2, 'XL' => 1]],
        'kemeja-larat' => ['Kemeja Larat', 'men', '309', 'sogan', 'long', 'awan-larat', 0, []],
        'gaun-sirih' => ['Gaun Sirih', 'women', '359', 'secang', 'short', 'daun-sirih', 1, ['S' => 1]],
        'blaus-tanjung' => ['Blaus Tanjung', 'women', '229', 'kunyit', 'short', 'bunga-tanjung', 0, ['S' => 2, 'M' => 3, 'L' => 2, 'XL' => 1]],
        'blaus-larat' => ['Blaus Larat', 'women', '249', 'secang', 'long', 'awan-larat', 0, ['S' => 2, 'M' => 2, 'L' => 2]],
        'gaun-bunga-raya' => ['Gaun Bunga Raya', 'women', '379', 'indigo', 'short', 'bunga-raya', 0, ['S' => 1, 'M' => 2, 'L' => 1]],
    ];
    $popups = [
        'mid-valley' => ['Mid Valley Megamall', 'Kuala Lumpur', 'Level 1, Centre Court', '2027-01-12', '2027-01-18'],
        'gurney-plaza' => ['Gurney Plaza', 'Penang', 'Ground floor atrium', '2027-02-02', '2027-02-08'],
        'aeon-tebrau' => ['Aeon Tebrau City', 'Johor Bahru', 'Level G, main concourse', '2027-02-20', '2027-02-26'],
        'imago-kk' => ['Imago Shopping Mall', 'Kota Kinabalu', 'Level 1, event hall', '2027-03-10', '2027-03-16'],
    ];
    $stories = [
        'home-motif-story' => ['Motif story', "Bunga raya is Malaysia's national flower. Each motif has its own page with what it means. $draft"],
        'our-story-intro' => ['Our story, opening line', "A small label that sells at malls across the country, now online. $draft"],
    ];
    $pages = [
        'our-story' => ['Our story', "<p>This label began at a mall booth, with one maker, a table of shirts and a lot of conversations about the cloth.</p>\n<p>The website lets more people see the pieces and where the next pop-up will be. The real story, in the maker's own words, goes here.</p>\n<p>$draft</p>", ''],
        'what-is-batik' => ['What is batik', "<p>Batik is a way of decorating cloth. Wax is applied to the cloth, the cloth is dyed, and the wax keeps the dye out of the covered parts, so a pattern is left behind.</p>\n<p>The motif dictionary below explains the patterns used on these pieces. How each piece is made will be described here once the maker has confirmed it.</p>\n<p>$draft</p>", 'templates/motifs.php'],
        'find-us' => ['Find us', "<p>The next pop-up dates are listed below. Dates and malls are placeholders until the maker confirms them.</p>\n<p>$draft</p>", 'templates/find-us.php'],
        'size-care' => ['Size and care guide', "<p>Pieces come in sizes S, M, L, XL and XXL. Measure a shirt that fits you well, lay it flat, and compare it with the size chart on the product page.</p>\n<p>Care: wash separately in cold water, dry in the shade and iron on the reverse. Dye colours may soften with washing.</p>\n<p>$draft</p>", ''],
        'shipping-returns' => ['Shipping and returns', "<p>Shipping within Peninsular Malaysia is RM 8. Sabah, Sarawak and Labuan are RM 15. Orders from RM 200 ship free.</p>\n<p>Unworn pieces can be returned within 7 days of delivery. Placeholder terms, to be confirmed.</p>\n<p>Payment is by FPX, Touch 'n Go eWallet or GrabPay. Demo mode. No real payment is taken on this site yet.</p>\n<p>$draft</p>", ''],
        'contact' => ['Contact', "<p>Questions about a piece, a size or an order? Send a message below or chat on WhatsApp.</p>\n<p>$draft</p>", 'templates/contact.php'],
        'bulk-order' => ['Bulk orders', "<p>Ordering for a wedding, a team or an event? Tell us what you need and when, and we will reply with options.</p>\n<p>$draft</p>", 'templates/bulk-order.php'],
        'privacy' => ['Privacy policy', "<p>Placeholder text, not legal advice. It will describe what personal data the shop collects (name, address, phone, email), why, and how to ask for it to be removed.</p>\n<p>$draft</p>", ''],
        'terms' => ['Terms of sale', "<p>Placeholder text, not legal advice. It will describe prices, payment, delivery, returns and who to contact.</p>\n<p>$draft</p>", ''],
    ];
    // location => [menu name, items]; an item is [title, 'cat'|'page', slug] or [title, 'page', slug, '#anchor'].
    $menus = [
        'primary' => ['Main menu', [['Men', 'cat', 'men'], ['Women', 'cat', 'women'], ['Motifs', 'page', 'what-is-batik'], ['Find us', 'page', 'find-us']]],
        'shop' => ['Footer: Shop', [['Men', 'cat', 'men'], ['Women', 'cat', 'women'], ['Size and care guide', 'page', 'size-care']]],
        'learn' => ['Footer: Learn', [['Our story', 'page', 'our-story'], ['What is batik', 'page', 'what-is-batik'], ['Motif dictionary', 'page', 'what-is-batik', '#motif-dictionary']]],
        'help' => ['Footer: Help', [['Shipping and returns', 'page', 'shipping-returns'], ['Contact', 'page', 'contact'], ['Bulk orders', 'page', 'bulk-order'], ['Privacy policy', 'page', 'privacy'], ['Terms of sale', 'page', 'terms']]],
    ];
    return compact('motifs', 'products', 'popups', 'stories', 'pages', 'menus');
}

/** Makes the theme menus once and fills an empty theme location. Items the owner changed are left alone. */
function batik_seed_menus(array $menus): void
{
    $locations = get_theme_mod('nav_menu_locations', []);
    foreach ($menus as $location => [$name, $items]) {
        $found = get_terms(['taxonomy' => 'nav_menu', 'hide_empty' => false, 'fields' => 'ids', 'meta_key' => '_batik_seed', 'meta_value' => $location]);
        $menu_id = $found ? (int) $found[0] : 0;
        if (!$menu_id) {
            $menu_id = wp_create_nav_menu($name);
            if (is_wp_error($menu_id)) {
                throw new RuntimeException("Menu $location: " . $menu_id->get_error_message());
            }
            update_term_meta($menu_id, '_batik_seed', $location);
        }
        foreach ($items as $position => $item) {
            [$title, $kind, $slug] = $item;
            $key = "$location:" . sanitize_title($title);
            if (batik_seed_find('nav_menu_item', $key)) {
                continue;
            }
            $args = ['menu-item-title' => $title, 'menu-item-status' => 'publish', 'menu-item-position' => $position + 1];
            if ($kind === 'cat') {
                $term = get_term_by('slug', $slug, 'product_cat');
                if (!$term) {
                    throw new RuntimeException("Menu $location: no product category $slug");
                }
                $args += ['menu-item-type' => 'taxonomy', 'menu-item-object' => 'product_cat', 'menu-item-object-id' => $term->term_id];
            } else {
                $page_id = batik_seed_find('page', $slug);
                if (!$page_id) {
                    throw new RuntimeException("Menu $location: no seeded page $slug");
                }
                $args += isset($item[3])
                    ? ['menu-item-type' => 'custom', 'menu-item-url' => get_permalink($page_id) . $item[3]]
                    : ['menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $page_id];
            }
            $item_id = wp_update_nav_menu_item($menu_id, 0, $args);
            if (is_wp_error($item_id)) {
                throw new RuntimeException("Menu item $key: " . $item_id->get_error_message());
            }
            update_post_meta($item_id, '_batik_seed', $key);
        }
        if (empty($locations[$location]) || !wp_get_nav_menu_object($locations[$location])) {
            $locations[$location] = $menu_id;
        }
    }
    set_theme_mod('nav_menu_locations', $locations);
}

/** Creates or completes all demo content. Existing posts are left as the owner edited them. */
function batik_seed_demo(): void
{
    ['motifs' => $motifs, 'products' => $products, 'popups' => $popups, 'stories' => $stories, 'pages' => $pages, 'menus' => $menus] = batik_seed_demo_data();

    $motif_ids = [];
    foreach ($motifs as $key => [$title, $meaning]) {
        $id = batik_seed_find('batik_motif', $key);
        if (!$id) {
            $id = wp_insert_post(['post_type' => 'batik_motif', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $key, 'post_content' => $meaning, 'post_excerpt' => $meaning, 'meta_input' => ['_batik_seed' => $key]], true);
            if (is_wp_error($id)) {
                throw new RuntimeException("Motif $key: " . $id->get_error_message());
            }
        }
        if (!get_post_thumbnail_id($id)) {
            set_post_thumbnail($id, batik_seed_image($key, $title));
        }
        $motif_ids[$key] = (int) $id;
    }

    foreach ($products as $key => [$name, $category, $price, $dye, $sleeve, $motif, $edition, $stock]) {
        if (batik_seed_find('product', $key)) {
            continue;
        }
        $id = batik_create_product([
            'name' => $name,
            'name_ms' => $name,
            'category' => $category,
            'price' => trim($price),
            'dye' => $dye,
            'sleeve' => $sleeve,
            'motif_id' => $motif_ids[$motif],
            'edition_total' => $edition,
            'stock' => $stock,
            'description' => '<p>' . ($category === 'women' ? 'Cotton batik top or dress.' : 'Cotton batik shirt.') . ' ' . BATIK_SEED_DRAFT . '</p>',
            'image_ids' => [batik_seed_image($key, $name)],
        ]);
        if (is_wp_error($id)) {
            throw new RuntimeException("Product $key: " . $id->get_error_message());
        }
        update_post_meta($id, '_batik_seed', $key);
    }

    foreach ($popups as $key => [$title, $city, $detail, $start, $end]) {
        if (batik_seed_find('batik_popup', $key)) {
            continue;
        }
        wp_insert_post(['post_type' => 'batik_popup', 'post_status' => 'publish', 'post_title' => $title, 'meta_input' => [
            '_batik_seed' => $key,
            'city' => $city,
            'venue_detail' => $detail,
            'start' => $start,
            'end' => $end,
            'map_url' => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode("$title $city"),
        ]]);
    }

    foreach ($stories as $key => [$title, $text]) {
        if (!batik_seed_find('batik_story', $key)) {
            wp_insert_post(['post_type' => 'batik_story', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $key, 'post_content' => $text, 'meta_input' => ['_batik_seed' => $key]]);
        }
    }

    foreach ($pages as $key => [$title, $content, $template]) {
        $id = batik_seed_find('page', $key);
        if (!$id) {
            // A page that already has this address (made by hand) is taken over rather than duplicated.
            $existing = get_page_by_path($key);
            $id = $existing ? $existing->ID : wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $key, 'post_content' => $content]);
            update_post_meta($id, '_batik_seed', $key);
        }
        // Until the theme has the template file, WordPress falls back to page.php.
        if ($template !== '') {
            update_post_meta($id, '_wp_page_template', $template);
        }
    }

    batik_seed_menus($menus);

    // So /motif/<slug>/ works as soon as the motifs exist.
    flush_rewrite_rules();
}

if ($batik_seed_from_cli) {
    batik_seed_demo();
    echo "Demo content is in place.\n";
}

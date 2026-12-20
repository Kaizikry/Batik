<?php
// Fixtures carry a unique marker in the title and are removed in finally, so these
// tests keep passing after demo pop-ups and story blocks are seeded.

function batik_test_make_popup(string $marker, string $name, string $start, string $end): int
{
    return wp_insert_post([
        'post_type' => 'batik_popup',
        'post_status' => 'publish',
        'post_title' => "$marker $name",
        'meta_input' => [
            'city' => 'Test City',
            'venue_detail' => 'Level 1',
            'start' => $start,
            'end' => $end,
            'map_url' => 'https://example.test/map',
        ],
    ]);
}

function batik_test_delete_posts(string $type, string $marker): void
{
    $ids = get_posts([
        'post_type' => $type,
        'post_status' => 'any',
        'numberposts' => -1,
        'fields' => 'ids',
        's' => $marker,
    ]);
    foreach ($ids as $id) {
        wp_delete_post($id, true);
    }
}

test('post types exist', function () {
    assert_true(post_type_exists('batik_motif'));
    assert_true(post_type_exists('batik_popup'));
    assert_true(post_type_exists('batik_story'));
});

test('date range', function () {
    assert_same('12 to 18 Jan', batik_date_range('2027-01-12', '2027-01-18'));
    assert_same('28 Feb to 6 Mar', batik_date_range('2027-02-28', '2027-03-06'));
    assert_same('Dates to come', batik_date_range('', ''));
    assert_same('12 Jan', batik_date_range('2027-01-12', '2027-01-12'));
    assert_same('12 Jan', batik_date_range('2027-01-12', ''));
    assert_same('Dates to come', batik_date_range('', '2027-01-12'));
    assert_same('Dates to come', batik_date_range('not a date', ''));
    assert_same('28 Dec 2026 to 3 Jan 2027', batik_date_range('2026-12-28', '2027-01-03'));
});

test('upcoming popups drop finished events and put undated last', function () {
    $marker = 'zzpopuptest' . wp_generate_password(8, false, false);
    try {
        batik_test_make_popup($marker, 'Past', '2026-12-20', '2026-12-31');
        batik_test_make_popup($marker, 'Undated', '', '');
        batik_test_make_popup($marker, 'Later', '2027-02-01', '2027-02-05');
        batik_test_make_popup($marker, 'Soon', '2027-01-05', '2027-01-08');
        batik_test_make_popup($marker, 'Today only', '2027-01-01', '');
        $mine = fn (array $rows) => array_values(array_filter($rows, fn ($r) => str_starts_with($r['title'], $marker)));
        $titles = fn (array $rows) => array_map(fn ($r) => trim(substr($r['title'], strlen($marker))), $mine($rows));

        assert_same(['Today only', 'Soon', 'Later', 'Undated'], $titles(batik_upcoming_popups('2027-01-01')));
        assert_same(['Later', 'Undated'], $titles(batik_upcoming_popups('2027-01-09')));

        $first = $mine(batik_upcoming_popups('2027-01-02'))[0];
        assert_same(['title', 'city', 'detail', 'start', 'end', 'map_url'], array_keys($first));
        assert_same('Test City', $first['city']);
        assert_same('Level 1', $first['detail']);
        assert_same('2027-01-05', $first['start']);
        assert_same('https://example.test/map', $first['map_url']);

        assert_same(2, count(batik_upcoming_popups('2027-01-02', 2)));
    } finally {
        batik_test_delete_posts('batik_popup', $marker);
    }
});

test('upcoming popups cope with unpadded dates and reversed ranges', function () {
    $marker = 'zzpopuptest' . wp_generate_password(8, false, false);
    try {
        batik_test_make_popup($marker, 'Unpadded', '2027-1-5', '2027-1-8');
        batik_test_make_popup($marker, 'Reversed', '2027-01-10', '2027-01-02');
        $titles = fn (string $today) => array_map(
            fn ($r) => trim(substr($r['title'], strlen($marker))),
            array_values(array_filter(batik_upcoming_popups($today), fn ($r) => str_starts_with($r['title'], $marker)))
        );
        assert_same(['Unpadded', 'Reversed'], $titles('2027-01-01'));
        assert_same(['Reversed'], $titles('2027-01-09'));
        assert_same([], $titles('2027-01-11'));
        $row = array_values(array_filter(batik_upcoming_popups('2027-01-01'), fn ($r) => str_ends_with($r['title'], 'Unpadded')))[0];
        assert_same('2027-01-05', $row['start']);
        assert_same('2027-01-08', $row['end']);
        assert_same('2027-01-05', batik_clean_date('2027-1-5'));
        assert_same('', batik_clean_date('junk'));
    } finally {
        batik_test_delete_posts('batik_popup', $marker);
    }
});

test('whatsapp url', function () {
    $previous = get_option('batik_whatsapp', null);
    try {
        update_option('batik_whatsapp', '60123456789');
        assert_same('https://wa.me/60123456789?text=Hi%20there', batik_whatsapp_url('Hi there'));
        assert_same('https://wa.me/60123456789', batik_whatsapp_url());
        update_option('batik_whatsapp', '+60 12-345 6789');
        assert_same('https://wa.me/60123456789', batik_whatsapp_url());
        delete_option('batik_whatsapp');
        assert_same('https://wa.me/60000000000', batik_whatsapp_url());
    } finally {
        if ($previous === null) {
            delete_option('batik_whatsapp');
        } else {
            update_option('batik_whatsapp', $previous);
        }
    }
});

test('story text', function () {
    $marker = 'zzstorytest' . wp_generate_password(8, false, false);
    try {
        assert_same('', batik_story_text('no-such-block'));
        wp_insert_post([
            'post_type' => 'batik_story',
            'post_status' => 'publish',
            'post_title' => $marker,
            'post_name' => $marker,
            'post_content' => "  Draft story text.  \n",
        ]);
        assert_same('Draft story text.', batik_story_text($marker));
        wp_insert_post([
            'post_type' => 'batik_story',
            'post_status' => 'draft',
            'post_title' => $marker . 'd',
            'post_name' => $marker . 'd',
            'post_content' => 'Hidden',
        ]);
        assert_same('', batik_story_text($marker . 'd'));
    } finally {
        batik_test_delete_posts('batik_story', $marker);
    }
});

test('settings page is for shop managers', function () {
    assert_same('manage_woocommerce', apply_filters('option_page_capability_batik_settings', 'manage_options'));
});

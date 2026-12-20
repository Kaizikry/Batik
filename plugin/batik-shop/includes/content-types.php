<?php
// Motifs, pop-up dates and story blocks: content the owner edits in the dashboard.

defined('ABSPATH') || exit;

const BATIK_POPUP_FIELDS = [
    'city' => 'City',
    'venue_detail' => 'Venue detail (mall, level, booth)',
    'start' => 'First day',
    'end' => 'Last day (leave empty for a single day)',
    'map_url' => 'Map link',
];

add_action('init', function () {
    register_post_type('batik_motif', [
        'labels' => ['name' => 'Motifs', 'singular_name' => 'Motif', 'add_new_item' => 'Add a motif', 'edit_item' => 'Edit motif'],
        'public' => true,
        'has_archive' => false,
        'rewrite' => ['slug' => 'motif'],
        'menu_icon' => 'dashicons-art',
        'supports' => ['title', 'editor', 'excerpt', 'thumbnail'],
        'show_in_rest' => true,
    ]);
    register_post_type('batik_popup', [
        'labels' => ['name' => 'Pop-ups', 'singular_name' => 'Pop-up', 'add_new_item' => 'Add a pop-up', 'edit_item' => 'Edit pop-up'],
        'public' => false,
        'show_ui' => true,
        'menu_icon' => 'dashicons-location',
        'supports' => ['title'],
        'register_meta_box_cb' => 'batik_popup_meta_box',
    ]);
    register_post_type('batik_story', [
        'labels' => ['name' => 'Story blocks', 'singular_name' => 'Story block', 'add_new_item' => 'Add a story block', 'edit_item' => 'Edit story block'],
        'public' => false,
        'show_ui' => true,
        'menu_icon' => 'dashicons-text-page',
        'supports' => ['title', 'editor'],
    ]);
});

function batik_popup_meta_box(): void
{
    add_meta_box('batik_popup_details', 'Pop-up details', 'batik_popup_meta_box_html', 'batik_popup', 'normal', 'high');
}

function batik_popup_meta_box_html(WP_Post $post): void
{
    wp_nonce_field('batik_popup_save', 'batik_popup_nonce');
    echo '<table class="form-table">';
    foreach (BATIK_POPUP_FIELDS as $key => $label) {
        $type = in_array($key, ['start', 'end'], true) ? 'date' : ($key === 'map_url' ? 'url' : 'text');
        printf(
            '<tr><th><label for="batik_%1$s">%2$s</label></th><td><input class="regular-text" type="%3$s" id="batik_%1$s" name="batik_%1$s" value="%4$s"></td></tr>',
            esc_attr($key),
            esc_html($label),
            esc_attr($type),
            esc_attr((string) get_post_meta($post->ID, $key, true))
        );
    }
    echo '</table>';
}

add_action('save_post_batik_popup', function (int $post_id) {
    if (!isset($_POST['batik_popup_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['batik_popup_nonce'])), 'batik_popup_save')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    foreach (array_keys(BATIK_POPUP_FIELDS) as $key) {
        $raw = isset($_POST["batik_$key"]) ? wp_unslash($_POST["batik_$key"]) : '';
        if ($key === 'start' || $key === 'end') {
            $value = batik_clean_date((string) $raw);
        } elseif ($key === 'map_url') {
            $value = esc_url_raw((string) $raw);
        } else {
            $value = sanitize_text_field((string) $raw);
        }
        update_post_meta($post_id, $key, $value);
    }
});

function batik_parse_date(string $value): ?DateTimeImmutable
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $errors = DateTimeImmutable::getLastErrors();
    if (!$date || ($errors && ($errors['warning_count'] || $errors['error_count']))) {
        return null;
    }
    return $date;
}

/** A date as Y-m-d, or an empty string when it is not a real date. */
function batik_clean_date(string $value): string
{
    $date = batik_parse_date(trim($value));
    return $date ? $date->format('Y-m-d') : '';
}

/** "12 to 18 Jan", "28 Feb to 6 Mar", "12 Jan" for one day, "Dates to come" without a start. */
function batik_date_range(string $start, string $end): string
{
    $from = batik_parse_date($start);
    if (!$from) {
        return 'Dates to come';
    }
    $to = batik_parse_date($end) ?: $from;
    if ($to < $from) {
        $to = $from;
    }
    if ($from == $to) {
        return $from->format('j M');
    }
    if ($from->format('Y') !== $to->format('Y')) {
        return $from->format('j M Y') . ' to ' . $to->format('j M Y');
    }
    if ($from->format('n') === $to->format('n')) {
        return $from->format('j') . ' to ' . $to->format('j M');
    }
    return $from->format('j M') . ' to ' . $to->format('j M');
}

/**
 * Pop-ups that have not finished by $today (Y-m-d), soonest first, undated last.
 * @return array<int, array{title:string,city:string,detail:string,start:string,end:string,map_url:string}>
 */
function batik_upcoming_popups(string $today, int $limit = 0): array
{
    $posts = get_posts(['post_type' => 'batik_popup', 'post_status' => 'publish', 'numberposts' => -1]);
    $dated = [];
    $undated = [];
    foreach ($posts as $post) {
        // Meta may have been written directly, so normalise before comparing as strings.
        $start = batik_clean_date((string) get_post_meta($post->ID, 'start', true));
        $end = batik_clean_date((string) get_post_meta($post->ID, 'end', true));
        $row = [
            'title' => $post->post_title,
            'city' => (string) get_post_meta($post->ID, 'city', true),
            'detail' => (string) get_post_meta($post->ID, 'venue_detail', true),
            'start' => $start,
            'end' => $end,
            'map_url' => (string) get_post_meta($post->ID, 'map_url', true),
        ];
        if ($start === '') {
            $undated[] = $row;
            continue;
        }
        $last = max($start, $end);
        if ($last >= $today) {
            $dated[] = $row;
        }
    }
    usort($dated, fn ($a, $b) => [$a['start'], $a['title']] <=> [$b['start'], $b['title']]);
    usort($undated, fn ($a, $b) => $a['title'] <=> $b['title']);
    $rows = array_merge($dated, $undated);
    return $limit > 0 ? array_slice($rows, 0, $limit) : $rows;
}

/** Text of the published story block with this slug, or an empty string. */
function batik_story_text(string $slug): string
{
    $posts = get_posts(['post_type' => 'batik_story', 'post_status' => 'publish', 'name' => $slug, 'numberposts' => 1]);
    return $posts ? trim($posts[0]->post_content) : '';
}

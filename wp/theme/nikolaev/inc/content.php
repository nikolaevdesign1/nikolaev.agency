<?php
/** Projects: a post type with the fields the case page needs. Articles are ordinary posts. */

defined('ABSPATH') || exit;

add_action('init', function () {
    register_post_type('project', [
        'labels' => [
            'name' => 'Projects',
            'singular_name' => 'Project',
            'add_new_item' => 'Add project',
            'edit_item' => 'Edit project',
            'all_items' => 'All projects',
        ],
        'public' => true,
        'has_archive' => 'projects',
        'rewrite' => ['slug' => 'projects', 'with_front' => false],
        'menu_icon' => 'dashicons-portfolio',
        'menu_position' => 5,
        'supports' => ['title', 'thumbnail', 'page-attributes', 'revisions'],
        'show_in_rest' => true,
    ]);

    register_post_type('nk_message', [
        'labels' => ['name' => 'Messages', 'singular_name' => 'Message'],
        'public' => false,
        'show_ui' => true,
        'menu_icon' => 'dashicons-email-alt',
        'menu_position' => 26,
        'supports' => ['title', 'editor'],
        'capability_type' => 'post',
        'capabilities' => ['create_posts' => 'do_not_allow'],
        'map_meta_cap' => true,
    ]);
});

/** Field definitions for the project box: key => [label, kind, hint]. */
function nk_project_fields(): array
{
    return [
        'client' => ['Client', 'text', ''],
        'category' => ['Category', 'text', 'Media, Technology, E-commerce…'],
        'location' => ['Location', 'text', 'Remote, London…'],
        'year' => ['Year', 'text', ''],
        'services' => ['Services', 'text', 'Comma separated: Website, UI/UX'],
        'featured' => ['Show on the home page', 'checkbox', ''],
        'summary' => ['Summary', 'textarea', 'One or two lines for cards and search results.'],
        'cover' => ['Cover image URL', 'text', 'Used when no featured image is set. Example: /projects/tud.webp'],
        'video' => ['Cover video URL', 'text', 'Takes priority over the image.'],
        'coverCaption' => ['Cover caption', 'text', ''],
        'statement' => ['Statement', 'textarea', 'The big line on the project page.'],
        'about' => ['About', 'textarea', 'Paragraphs separated by an empty line.'],
        'problem' => ['Problem', 'textarea', ''],
        'results' => ['Results', 'textarea', ''],
        'behance' => ['Behance URL', 'text', ''],
        'url' => ['Live site URL', 'text', ''],
        'credits' => ['Credits', 'textarea', 'One per line: Design: Oleg Nikolaev'],
        'awards' => ['Awards (JSON)', 'json', '[{"source":"Behance","title":"Featured in Behance UI/UX","url":"https://…"}]'],
        'links' => ['Links (JSON)', 'json', '[{"label":"Website","url":"https://…"}]'],
        'place' => ['Place on the globe (JSON)', 'json', '{"city":"London","lat":51.51,"lon":-0.13}'],
        'blocks' => ['Page blocks (JSON)', 'json', '[{"type":"media","media":{"type":"image","src":"https://…"},"caption":"…"}]'],
    ];
}

add_action('add_meta_boxes', function () {
    add_meta_box('nk_project', 'Case page', 'nk_project_box', 'project', 'normal', 'high');
});

function nk_project_box(WP_Post $post): void
{
    wp_nonce_field('nk_project_save', 'nk_project_nonce');
    echo '<style>.nk-f{margin:0 0 14px}.nk-f label{display:block;font-weight:600;margin-bottom:4px}.nk-f input[type=text],.nk-f textarea{width:100%}.nk-f textarea.nk-json{font-family:monospace;font-size:12px}.nk-f p{margin:4px 0 0;color:#646970}</style>';
    foreach (nk_project_fields() as $key => [$label, $kind, $hint]) {
        $value = get_post_meta($post->ID, 'nk_' . $key, true);
        $id = 'nk_' . $key;
        echo '<div class="nk-f">';
        if ($kind === 'checkbox') {
            printf('<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label>', esc_attr($id), checked($value, '1', false), esc_html($label));
        } else {
            printf('<label for="%1$s">%2$s</label>', esc_attr($id), esc_html($label));
            if ($kind === 'text') {
                printf('<input type="text" id="%1$s" name="%1$s" value="%2$s">', esc_attr($id), esc_attr($value));
            } else {
                $rows = $kind === 'json' ? ($key === 'blocks' ? 10 : 4) : 4;
                printf('<textarea id="%1$s" name="%1$s" rows="%3$d" class="%4$s">%2$s</textarea>', esc_attr($id), esc_textarea($value), $rows, $kind === 'json' ? 'nk-json' : '');
            }
        }
        if ($hint) {
            printf('<p>%s</p>', esc_html($hint));
        }
        echo '</div>';
    }
}

add_action('save_post_project', function (int $post_id) {
    if (!isset($_POST['nk_project_nonce']) || !wp_verify_nonce($_POST['nk_project_nonce'], 'nk_project_save')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    foreach (nk_project_fields() as $key => [, $kind]) {
        $name = 'nk_' . $key;
        if ($kind === 'checkbox') {
            update_post_meta($post_id, $name, isset($_POST[$name]) ? '1' : '');
            continue;
        }
        $raw = isset($_POST[$name]) ? wp_unslash($_POST[$name]) : '';
        if ($kind === 'json') {
            $raw = trim($raw);
            // Invalid JSON is kept out, so a typo can't break the page; the previous value stays.
            if ($raw !== '' && json_decode($raw) === null) {
                continue;
            }
            update_post_meta($post_id, $name, $raw);
        } elseif ($kind === 'textarea') {
            update_post_meta($post_id, $name, sanitize_textarea_field($raw));
        } else {
            update_post_meta($post_id, $name, sanitize_text_field($raw));
        }
    }
});

/** Article extras: share links mirrored on other platforms. */
add_action('add_meta_boxes', function () {
    add_meta_box('nk_article', 'Article', function (WP_Post $post) {
        wp_nonce_field('nk_article_save', 'nk_article_nonce');
        $socials = get_post_meta($post->ID, 'nk_socials', true);
        echo '<p><label for="nk_socials"><strong>Also published on (JSON)</strong></label></p>';
        printf('<textarea id="nk_socials" name="nk_socials" rows="3" style="width:100%%;font-family:monospace;font-size:12px">%s</textarea>', esc_textarea($socials));
        echo '<p style="color:#646970">[{"label":"LinkedIn","href":"https://…"}] — labels: LinkedIn, Twitter, Substack. The excerpt is the description for search and cards; the featured image is the cover.</p>';
    }, 'post', 'normal');
});

add_action('save_post_post', function (int $post_id) {
    if (!isset($_POST['nk_article_nonce']) || !wp_verify_nonce($_POST['nk_article_nonce'], 'nk_article_save')) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    $raw = trim(wp_unslash($_POST['nk_socials'] ?? ''));
    if ($raw === '' || json_decode($raw) !== null) {
        update_post_meta($post_id, 'nk_socials', $raw);
    }
});

add_action('after_setup_theme', function () {
    add_theme_support('post-thumbnails');
    add_theme_support('editor-styles');
});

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
        'behance' => ['Behance URL', 'text', 'Button on the project page.'],
        'url' => ['Website URL', 'text', 'Button on the project page. The page shows these two only.'],
        'credits' => ['Credits', 'textarea', 'One per line: Design: Oleg Nikolaev'],
        'awards' => ['Awards (JSON)', 'json', 'One object per award, separated by a comma. source: Behance, Awwwards or CSSDA.'],
        'links' => ['Links (JSON)', 'json', '[{"label":"Website","url":"https://…"}]'],
        'place' => ['Place on the globe (JSON)', 'json', '{"city":"London","lat":51.51,"lon":-0.13}'],
        'blocks' => ['Page blocks (JSON)', 'json', '[{"type":"media","media":{"type":"image","src":"https://…"},"caption":"…"}]'],
    ];
}

add_action('add_meta_boxes', function () {
    add_meta_box('nk_project', 'Case page', 'nk_project_box', 'project', 'normal', 'high');
});

add_action('admin_enqueue_scripts', function (string $hook) {
    if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
        return;
    }
    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== 'project') {
        return;
    }
    wp_enqueue_media();
    wp_enqueue_script(
        'nk-case-media',
        NK_URI . '/assets/case-media.js',
        ['jquery', 'media-editor'],
        nk_asset_version('assets/case-media.js'),
        true
    );
});

/** Text sections that can be followed by one or two media rows. */
function nk_media_sections(): array
{
    return [
        'statement' => 'Media after the statement',
        'about' => 'Media after About',
        'problem' => 'Media after Problem',
        'results' => 'Media after Results',
    ];
}

function nk_project_box(WP_Post $post): void
{
    wp_nonce_field('nk_project_save', 'nk_project_nonce');
    echo '<style>
.nk-f{margin:0 0 14px}.nk-f label{display:block;font-weight:600;margin-bottom:4px}
.nk-f input[type=text],.nk-f textarea{width:100%}.nk-f textarea.nk-json{font-family:monospace;font-size:12px}
.nk-f p,.nk-gallery p{margin:4px 0 0;color:#646970}
.nk-gallery{margin:-6px 0 18px;padding:12px;background:#f6f7f7;border:1px solid #dcdcde}
.nk-row{margin-top:10px;padding-top:10px;border-top:1px solid #dcdcde}
.nk-slots{display:flex;gap:10px;margin-top:8px}
.nk-slot{flex:1;min-width:0;background:#fff;border:1px solid #dcdcde;padding:8px}
.nk-slot img,.nk-slot video{display:block;width:100%;max-height:88px;object-fit:cover;background:#111;margin-bottom:8px}
.nk-bar{display:flex;flex-wrap:wrap;gap:6px;align-items:center}
.nk-bar .button.is-active{background:#1d2327;color:#fff;border-color:#1d2327}
</style>';

    $media_after = array_keys(nk_media_sections());
    foreach (nk_project_fields() as $key => [$label, $kind, $hint]) {
        if ($key === 'video' || $key === 'blocks' || $key === 'links') {
            continue;
        }
        $value = get_post_meta($post->ID, 'nk_' . $key, true);
        $id = 'nk_' . $key;
        echo '<div class="nk-f">';
        if ($key === 'cover') {
            $video = (string) get_post_meta($post->ID, 'nk_video', true);
            echo '<label>Cover</label>';
            echo '<div id="nk-cover" class="nk-picker" data-cover="' . esc_attr($value) . '" data-video="' . esc_attr($video) . '">';
            echo '<div class="nk-bar">';
            echo '<button type="button" class="button nk-kind" data-kind="image">Image</button>';
            echo '<button type="button" class="button nk-kind" data-kind="video">Video</button>';
            echo '<button type="button" class="button button-primary nk-add">Add</button>';
            echo '<button type="button" class="button nk-remove">Remove</button>';
            echo '</div><div class="nk-preview"></div>';
            printf('<input type="hidden" id="nk_cover" name="nk_cover" value="%s">', esc_attr($value));
            printf('<input type="hidden" id="nk_video" name="nk_video" value="%s">', esc_attr($video));
            echo '</div>';
            echo '<p>Add an image or a video. It replaces a typed-in address.</p>';
        } elseif ($kind === 'checkbox') {
            printf('<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label>', esc_attr($id), checked($value, '1', false), esc_html($label));
        } else {
            printf('<label for="%1$s">%2$s</label>', esc_attr($id), esc_html($label));
            if ($kind === 'text') {
                printf('<input type="text" id="%1$s" name="%1$s" value="%2$s">', esc_attr($id), esc_attr($value));
            } else {
                $rows = $kind === 'json' ? 4 : 4;
                printf('<textarea id="%1$s" name="%1$s" rows="%3$d" class="%4$s">%2$s</textarea>', esc_attr($id), esc_textarea($value), $rows, $kind === 'json' ? 'nk-json' : '');
            }
            if ($hint) {
                printf('<p>%s</p>', esc_html($hint));
            }
        }
        echo '</div>';
        if (in_array($key, $media_after, true)) {
            $title = nk_media_sections()[$key];
            echo '<div class="nk-gallery" data-section="' . esc_attr($key) . '">';
            echo '<strong>' . esc_html($title) . '</strong>';
            echo '<p>One or two rows. Each row is 1, 2 or 3 across. Add picks an image or a video from the library.</p>';
            echo '<div class="nk-rows"></div>';
            echo '<p><button type="button" class="button nk-add-row">Add row</button></p>';
            echo '</div>';
        }
    }
    $blocks = (string) get_post_meta($post->ID, 'nk_blocks', true);
    printf('<textarea id="nk_blocks" name="nk_blocks" hidden>%s</textarea>', esc_textarea($blocks));
}

function nk_clean_media($value): ?array
{
    if (!is_array($value)) {
        return null;
    }
    $src = esc_url_raw((string) ($value['src'] ?? ''));
    if ($src === '') {
        return null;
    }
    $media = [
        'type' => (($value['type'] ?? '') === 'video') ? 'video' : 'image',
        'src' => $src,
    ];
    $alt = sanitize_text_field((string) ($value['alt'] ?? ''));
    $poster = esc_url_raw((string) ($value['poster'] ?? ''));
    if ($alt !== '') {
        $media['alt'] = $alt;
    }
    if ($poster !== '') {
        $media['poster'] = $poster;
    }
    return $media;
}

function nk_clean_blocks(array $blocks): array
{
    $clean = [];
    foreach ($blocks as $block) {
        if (!is_array($block)) {
            continue;
        }
        $type = (string) ($block['type'] ?? '');
        $place = (string) ($block['place'] ?? '');
        $places = ['statement', 'about', 'content', 'problem', 'results'];
        $kept = in_array($place, $places, true) ? ['place' => $place] : [];
        if ($type === 'rows' && is_array($block['rows'] ?? null)) {
            $rows = [];
            foreach (array_slice($block['rows'], 0, 2) as $row) {
                $items = [];
                foreach (array_slice($row['items'] ?? [], 0, 3) as $item) {
                    $media = nk_clean_media($item);
                    if ($media) {
                        $items[] = $media;
                    }
                }
                if ($items) {
                    $rows[] = ['items' => $items];
                }
            }
            if ($rows) {
                $clean[] = array_merge(['type' => 'rows', 'rows' => $rows], $kept);
            }
            continue;
        }
        if (in_array($type, ['media', 'media2', 'media3', 'media4', 'text', 'credits'], true)) {
            $clean[] = $block;
        }
    }
    return $clean;
}

/**
 * JSON from the project box. A missing comma between objects is filled in,
 * because that is the typo that used to make Awards look like it never saved.
 * Returns null when the text still cannot be read.
 */
function nk_decode_json(string $raw)
{
    $raw = trim($raw);
    if ($raw === '') {
        return [];
    }
    $decode = function (string $text) {
        $value = json_decode($text, true);
        return json_last_error() === JSON_ERROR_NONE ? $value : null;
    };
    $decoded = $decode($raw);
    if ($decoded !== null) {
        return $decoded;
    }
    $fixed = str_replace(["\u{201C}", "\u{201D}", "\u{2018}", "\u{2019}"], ['"', '"', "'", "'"], $raw);
    $fixed = preg_replace('/,\s*([}\]])/', '$1', $fixed);
    $fixed = preg_replace('/([}\]])\s*(?=[{\[])/', '$1,', $fixed);
    return $decode($fixed);
}

function nk_clean_awards($decoded): array
{
    if (!is_array($decoded)) {
        return [];
    }
    $clean = [];
    foreach ($decoded as $award) {
        if (!is_array($award)) {
            continue;
        }
        $source = sanitize_text_field((string) ($award['source'] ?? ''));
        $title = sanitize_text_field((string) ($award['title'] ?? ''));
        if ($source === '' && $title === '') {
            continue;
        }
        $item = ['source' => $source, 'title' => $title];
        $url = esc_url_raw((string) ($award['url'] ?? ''));
        if ($url !== '') {
            $item['url'] = $url;
        }
        $clean[] = $item;
    }
    return $clean;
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
    $rejected = [];
    foreach (nk_project_fields() as $key => [$label, $kind]) {
        $name = 'nk_' . $key;
        if ($kind === 'checkbox') {
            update_post_meta($post_id, $name, isset($_POST[$name]) ? '1' : '');
            continue;
        }
        if (!isset($_POST[$name])) {
            continue;
        }
        $raw = wp_unslash($_POST[$name]);
        if ($kind === 'json') {
            $decoded = nk_decode_json($raw);
            if ($decoded === null) {
                $rejected[] = $label;
                continue;
            }
            if ($key === 'blocks') {
                $decoded = nk_clean_blocks(is_array($decoded) ? $decoded : []);
            } elseif ($key === 'awards') {
                $decoded = nk_clean_awards($decoded);
            }
            $raw = $decoded === [] || $decoded === null
                ? ''
                : wp_json_encode($decoded, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            update_post_meta($post_id, $name, $raw);
        } elseif ($kind === 'textarea') {
            update_post_meta($post_id, $name, sanitize_textarea_field($raw));
        } else {
            update_post_meta($post_id, $name, sanitize_text_field($raw));
        }
    }
    if ($rejected) {
        set_transient('nk_json_error_' . get_current_user_id(), $rejected, 60);
    }
    // The case page has two buttons. Award links are not among them.
    $buttons = [];
    $behance = esc_url_raw((string) get_post_meta($post_id, 'nk_behance', true));
    $website = esc_url_raw((string) get_post_meta($post_id, 'nk_url', true));
    if ($behance !== '') {
        $buttons[] = ['label' => 'Behance', 'url' => $behance];
    }
    if ($website !== '') {
        $buttons[] = ['label' => 'Website', 'url' => $website];
    }
    update_post_meta(
        $post_id,
        'nk_links',
        $buttons ? wp_json_encode($buttons, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : ''
    );
});

add_action('admin_notices', function () {
    $screen = get_current_screen();
    if (!$screen || $screen->base !== 'post' || $screen->post_type !== 'project') {
        return;
    }
    $rejected = get_transient('nk_json_error_' . get_current_user_id());
    if (!$rejected) {
        return;
    }
    delete_transient('nk_json_error_' . get_current_user_id());
    $verb = count($rejected) > 1 ? 'were' : 'was';
    echo '<div class="notice notice-error"><p>' . esc_html(implode(' and ', $rejected) . " {$verb} not saved. The text is not valid JSON, so the previous value stayed.") . '</p></div>';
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

/** The projects list is the release order: drag a row, the site follows. */
add_action('pre_get_posts', function (WP_Query $query) {
    if (!is_admin() || !$query->is_main_query() || $query->get('post_type') !== 'project') {
        return;
    }
    if (isset($_GET['orderby'])) {
        return;
    }
    $query->set('orderby', 'menu_order');
    $query->set('order', 'ASC');
});

add_filter('edit_project_per_page', fn() => 100);

add_filter('manage_project_posts_columns', function (array $columns): array {
    return ['nk_order' => '<span class="screen-reader-text">Order</span>'] + $columns;
});

add_action('manage_project_posts_custom_column', function (string $column) {
    if ($column === 'nk_order') {
        echo '<span class="nk-drag" title="Drag to set the order">↕</span>';
    }
});

add_action('admin_notices', function () {
    $screen = get_current_screen();
    if (!$screen || $screen->id !== 'edit-project') {
        return;
    }
    echo '<div class="notice notice-info"><p>Drag a project by the arrow to set the release order. The top one is first on the site.</p></div>';
});

add_action('admin_enqueue_scripts', function (string $hook) {
    if ($hook !== 'edit.php') {
        return;
    }
    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== 'project') {
        return;
    }
    wp_enqueue_script('jquery-ui-sortable');
    wp_enqueue_script(
        'nk-project-order',
        NK_URI . '/assets/project-order.js',
        ['jquery', 'jquery-ui-sortable'],
        nk_asset_version('assets/project-order.js'),
        true
    );
    wp_add_inline_script('nk-project-order', 'window.nkProjectOrder=' . wp_json_encode([
        'nonce' => wp_create_nonce('nk_project_order'),
    ]) . ';', 'before');
});

add_action('admin_head', function () {
    $screen = get_current_screen();
    if (!$screen || $screen->id !== 'edit-project') {
        return;
    }
    echo '<style>.column-nk_order{width:32px}.nk-drag{cursor:grab;font-size:16px;color:#787c82}.ui-sortable-helper{background:#fff;box-shadow:0 4px 16px rgba(0,0,0,.12)}</style>';
});

/** Give every project its own number once, so the list does not jump the first time it sorts by order. */
add_action('admin_init', function () {
    if (get_option('nk_project_order_ready')) {
        return;
    }
    if (!current_user_can('edit_posts')) {
        return;
    }
    $posts = get_posts([
        'post_type' => 'project',
        'post_status' => 'any',
        'numberposts' => -1,
        'orderby' => 'date',
        'order' => 'DESC',
    ]);
    $orders = array_unique(array_map(fn($post) => (int) $post->menu_order, $posts));
    if (count($posts) > 1 && count($orders) === 1) {
        global $wpdb;
        foreach ($posts as $order => $post) {
            $wpdb->update($wpdb->posts, ['menu_order' => $order], ['ID' => $post->ID]);
            clean_post_cache($post->ID);
        }
    }
    update_option('nk_project_order_ready', '1', false);
});

add_action('wp_ajax_nk_project_order', function () {
    check_ajax_referer('nk_project_order', 'nonce');
    if (!current_user_can('edit_posts')) {
        wp_send_json_error(null, 403);
    }
    $ids = array_values(array_filter(array_map('intval', (array) ($_POST['ids'] ?? []))));
    global $wpdb;
    foreach ($ids as $order => $id) {
        if (get_post_type($id) !== 'project') {
            continue;
        }
        $wpdb->update($wpdb->posts, ['menu_order' => $order], ['ID' => $id]);
        clean_post_cache($id);
    }
    wp_send_json_success();
});

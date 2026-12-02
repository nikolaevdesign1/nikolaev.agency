<?php
/**
 * One-off import of the Next.js site's content:
 *   wp nikolaev import --projects=<projects.json> [--articles=<articles.json> --images=<dir>]
 * Projects and articles are matched by slug, so running it again updates instead of duplicating.
 */

defined('ABSPATH') || exit;

class NK_CLI
{
    /**
     * Imports projects and articles.
     *
     * ## OPTIONS
     * --projects=<file>
     * [--articles=<file>]
     * [--images=<dir>]
     */
    public function import($args, $assoc)
    {
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $projects = json_decode(file_get_contents($assoc['projects']), true);
        foreach ($projects as $order => $p) {
            $this->project($p, $order);
        }
        WP_CLI::success(count($projects) . ' projects');

        if (!empty($assoc['articles'])) {
            $articles = json_decode(file_get_contents($assoc['articles']), true);
            foreach ($articles as $a) {
                $this->article($a, rtrim($assoc['images'] ?? '', '/'));
            }
            WP_CLI::success(count($articles) . ' articles');
        }
        flush_rewrite_rules(true);
    }

    private function find(string $type, string $slug): ?WP_Post
    {
        $found = get_posts(['post_type' => $type, 'name' => $slug, 'post_status' => 'any', 'numberposts' => 1]);
        return $found[0] ?? null;
    }

    private function project(array $p, int $order): void
    {
        $existing = $this->find('project', $p['slug']);
        $id = wp_insert_post([
            'ID' => $existing->ID ?? 0,
            'post_type' => 'project',
            'post_status' => 'publish',
            'post_name' => $p['slug'],
            'post_title' => $p['title'],
            'menu_order' => $order,
        ]);
        $text = ['client', 'category', 'location', 'year', 'summary', 'cover', 'video', 'coverCaption', 'statement', 'about', 'problem', 'results', 'behance', 'url'];
        foreach ($text as $key) {
            update_post_meta($id, 'nk_' . $key, $p[$key] ?? '');
        }
        update_post_meta($id, 'nk_services', implode(', ', $p['services'] ?? []));
        update_post_meta($id, 'nk_featured', !empty($p['featured']) ? '1' : '');
        update_post_meta($id, 'nk_credits', implode("\n", $p['credits'] ?? []));
        $awards = $p['awards'] ?? [];
        if (!$awards && !empty($p['award'])) {
            $awards = [['source' => $p['awardSource'] ?? 'Behance', 'title' => $p['award']]];
        }
        foreach (['awards' => $awards, 'links' => $p['links'] ?? [], 'blocks' => $p['blocks'] ?? [], 'place' => $p['place'] ?? null] as $key => $value) {
            update_post_meta($id, 'nk_' . $key, $value ? wp_json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : '');
        }
        WP_CLI::log("project {$p['slug']}");
    }

    /** Uploads a picture once; the source id is remembered so a second run reuses it. */
    private function image(string $src, string $dir, string $alt, int $parent): ?array
    {
        $key = basename($src);
        $found = get_posts(['post_type' => 'attachment', 'meta_key' => 'nk_source', 'meta_value' => $key, 'numberposts' => 1]);
        if ($found) {
            $id = $found[0]->ID;
        } else {
            $file = "{$dir}/{$key}.jpg";
            if (!file_exists($file)) {
                WP_CLI::warning("missing picture {$key}");
                return null;
            }
            $tmp = wp_tempnam($key);
            copy($file, $tmp);
            $id = media_handle_sideload(['name' => sanitize_title($alt ?: $key) . '.jpg', 'tmp_name' => $tmp], $parent, $alt);
            if (is_wp_error($id)) {
                WP_CLI::warning($id->get_error_message());
                return null;
            }
            update_post_meta($id, 'nk_source', $key);
            update_post_meta($id, '_wp_attachment_image_alt', $alt);
        }
        return ['id' => $id, 'url' => wp_get_attachment_image_url($id, 'full')];
    }

    private function article(array $a, string $dir): void
    {
        $existing = $this->find('post', $a['slug']);
        $id = wp_insert_post([
            'ID' => $existing->ID ?? 0,
            'post_type' => 'post',
            'post_status' => 'publish',
            'post_name' => $a['slug'],
            'post_title' => $a['title'],
            'post_excerpt' => $a['description'],
            'post_date' => $a['date'] . ' 09:00:00',
            'post_content' => '',
        ]);

        $html = [];
        foreach ($a['content'] as $block) {
            switch ($block['type']) {
                case 'p':
                    $html[] = "<!-- wp:paragraph -->\n<p>" . esc_html($block['text']) . "</p>\n<!-- /wp:paragraph -->";
                    break;
                case 'h2':
                case 'h3':
                    $level = (int) substr($block['type'], 1);
                    $attrs = $level === 2 ? '' : ' {"level":3}';
                    $html[] = "<!-- wp:heading{$attrs} -->\n<h{$level} class=\"wp-block-heading\">" . esc_html($block['text']) . "</h{$level}>\n<!-- /wp:heading -->";
                    break;
                case 'image':
                    $img = $this->image($block['src'], $dir, $block['alt'] ?? '', $id);
                    if ($img) {
                        $html[] = "<!-- wp:image {\"id\":{$img['id']},\"sizeSlug\":\"full\"} -->\n<figure class=\"wp-block-image size-full\"><img src=\"" . esc_url($img['url']) . "\" alt=\"" . esc_attr($block['alt'] ?? '') . "\" class=\"wp-image-{$img['id']}\"/></figure>\n<!-- /wp:image -->";
                    }
                    break;
                case 'list':
                    $tag = $block['ordered'] ? 'ol' : 'ul';
                    $items = implode('', array_map(fn($i) => "<!-- wp:list-item -->\n<li>" . esc_html($i) . "</li>\n<!-- /wp:list-item -->", $block['items']));
                    $attrs = $block['ordered'] ? ' {"ordered":true}' : '';
                    $html[] = "<!-- wp:list{$attrs} -->\n<{$tag} class=\"wp-block-list\">{$items}</{$tag}>\n<!-- /wp:list -->";
                    break;
                case 'quote':
                    $html[] = "<!-- wp:quote -->\n<blockquote class=\"wp-block-quote\"><!-- wp:paragraph -->\n<p>" . esc_html($block['text']) . "</p>\n<!-- /wp:paragraph --></blockquote>\n<!-- /wp:quote -->";
                    break;
                case 'divider':
                    $html[] = "<!-- wp:separator -->\n<hr class=\"wp-block-separator has-alpha-channel-opacity\"/>\n<!-- /wp:separator -->";
                    break;
            }
        }
        wp_update_post(['ID' => $id, 'post_content' => implode("\n\n", $html)]);

        if (!empty($a['cover'])) {
            $cover = $this->image($a['cover'], $dir, $a['title'], $id);
            if ($cover) {
                set_post_thumbnail($id, $cover['id']);
            }
        }
        $term = term_exists($a['category'], 'category') ?: wp_insert_term($a['category'], 'category');
        if (!is_wp_error($term)) {
            wp_set_post_categories($id, [(int) $term['term_id']]);
        }
        update_post_meta($id, 'nk_socials', $a['socials'] ? wp_json_encode($a['socials'], JSON_UNESCAPED_SLASHES) : '');
        WP_CLI::log("article {$a['slug']}");
    }
}

WP_CLI::add_command('nikolaev', 'NK_CLI');

<?php
/** Turns WordPress content into the shapes the front end expects (lib/data/projects.ts, lib/data/media.ts). */

defined('ABSPATH') || exit;

function nk_project_from_post(WP_Post $post): array
{
    $meta = fn(string $key) => (string) get_post_meta($post->ID, 'nk_' . $key, true);
    $json = function (string $key) use ($meta) {
        $raw = trim($meta($key));
        return $raw === '' ? null : json_decode($raw, true);
    };

    $project = [
        'slug' => $post->post_name,
        'title' => html_entity_decode(get_the_title($post), ENT_QUOTES),
        'client' => $meta('client') ?: html_entity_decode(get_the_title($post), ENT_QUOTES),
        'category' => $meta('category'),
        'location' => $meta('location') ?: 'Remote',
        'year' => $meta('year'),
        'services' => array_values(array_filter(array_map('trim', explode(',', $meta('services'))))),
        'summary' => $meta('summary'),
    ];

    if ($meta('featured') === '1') {
        $project['featured'] = true;
    }
    $cover = get_the_post_thumbnail_url($post, 'full') ?: $meta('cover');
    if ($cover) {
        $project['cover'] = $cover;
    }
    foreach (['video', 'behance', 'url', 'coverCaption', 'statement', 'about', 'problem', 'results'] as $key) {
        if ($meta($key) !== '') {
            $project[$key] = $meta($key);
        }
    }
    $credits = array_values(array_filter(array_map('trim', preg_split('/\R/', $meta('credits')))));
    if ($credits) {
        $project['credits'] = $credits;
    }
    foreach (['awards', 'links', 'blocks', 'place'] as $key) {
        $value = $json($key);
        if ($value) {
            $project[$key] = $value;
        }
    }
    return $project;
}

function nk_projects(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $posts = get_posts([
        'post_type' => 'project',
        'post_status' => 'publish',
        'numberposts' => -1,
        'orderby' => ['menu_order' => 'ASC', 'date' => 'DESC'],
    ]);
    return $cache = array_map('nk_project_from_post', $posts);
}

/** Article body as blocks: paragraphs, headings, images, lists, quotes, dividers. */
function nk_article_blocks(string $html): array
{
    $blocks = [];
    if (trim($html) === '') {
        return $blocks;
    }
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div id="nk">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $rootNode = $doc->getElementById('nk');
    if (!$rootNode) {
        return $blocks;
    }
    $text = fn(DOMNode $n) => trim(preg_replace('/\s+/u', ' ', $n->textContent));

    $walk = function (DOMNode $parent) use (&$walk, &$blocks, $text) {
        foreach ($parent->childNodes as $node) {
            if (!$node instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($node->tagName);
            switch ($tag) {
                case 'p':
                    $img = $node->getElementsByTagName('img')->item(0);
                    if ($img && $text($node) === '') {
                        $blocks[] = ['type' => 'image', 'src' => $img->getAttribute('src'), 'alt' => $img->getAttribute('alt')];
                    } elseif ($text($node) !== '') {
                        $blocks[] = ['type' => 'p', 'text' => $text($node)];
                    }
                    break;
                case 'h1':
                case 'h2':
                    $blocks[] = ['type' => 'h2', 'text' => $text($node)];
                    break;
                case 'h3':
                case 'h4':
                case 'h5':
                case 'h6':
                    $blocks[] = ['type' => 'h3', 'text' => $text($node)];
                    break;
                case 'figure':
                case 'img':
                    $img = $tag === 'img' ? $node : $node->getElementsByTagName('img')->item(0);
                    if ($img) {
                        $blocks[] = ['type' => 'image', 'src' => $img->getAttribute('src'), 'alt' => $img->getAttribute('alt')];
                    } elseif ($node->getElementsByTagName('blockquote')->length) {
                        $walk($node);
                    }
                    break;
                case 'ul':
                case 'ol':
                    $items = [];
                    foreach ($node->childNodes as $li) {
                        if ($li instanceof DOMElement && strtolower($li->tagName) === 'li') {
                            $items[] = $text($li);
                        }
                    }
                    if ($items) {
                        $blocks[] = ['type' => 'list', 'ordered' => $tag === 'ol', 'items' => $items];
                    }
                    break;
                case 'blockquote':
                    $blocks[] = ['type' => 'quote', 'text' => $text($node)];
                    break;
                case 'hr':
                    $blocks[] = ['type' => 'divider'];
                    break;
                case 'div':
                case 'section':
                    $walk($node);
                    break;
            }
        }
    };
    $walk($rootNode);
    return $blocks;
}

function nk_article_from_post(WP_Post $post, bool $with_content): array
{
    $html = apply_filters('the_content', $post->post_content);
    $blocks = nk_article_blocks($html);
    $words = str_word_count(wp_strip_all_tags($post->post_content));

    $first_p = '';
    $first_img = '';
    foreach ($blocks as $block) {
        if (!$first_p && $block['type'] === 'p') {
            $first_p = $block['text'];
        }
        if (!$first_img && $block['type'] === 'image') {
            $first_img = $block['src'];
        }
    }
    $description = trim($post->post_excerpt) ?: wp_trim_words($first_p, 28, '…');
    $categories = get_the_category($post->ID);
    $socials = json_decode((string) get_post_meta($post->ID, 'nk_socials', true), true);

    return [
        'slug' => $post->post_name,
        'title' => html_entity_decode(get_the_title($post), ENT_QUOTES),
        'description' => $description,
        'category' => $categories ? html_entity_decode($categories[0]->name, ENT_QUOTES) : 'Notes',
        'date' => get_the_date('Y-m-d', $post),
        'readMinutes' => max(1, (int) ceil($words / 220)),
        'cover' => get_the_post_thumbnail_url($post, 'full') ?: $first_img,
        'excerpt' => wp_trim_words($first_p, 40, '…'),
        'content' => $with_content ? $blocks : [],
        'socials' => is_array($socials) ? $socials : [],
    ];
}

/** Published articles, newest first. Only the one being read carries its full body. */
function nk_articles(?int $full_id = null): array
{
    $posts = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'date', 'order' => 'DESC']);
    return array_map(fn($p) => nk_article_from_post($p, $p->ID === $full_id), $posts);
}

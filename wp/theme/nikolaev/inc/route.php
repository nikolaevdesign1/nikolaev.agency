<?php
/** Decides which screen the front end draws for the current request. */

defined('ABSPATH') || exit;

/** Page slugs that have their own screen in the app. Any other page is drawn from its WordPress content. */
const NK_SCREENS = ['about', 'contact', 'privacy', 'cookies', 'terms', 'accessibility'];

function nk_route(): array
{
    if (is_front_page()) {
        return ['type' => 'home'];
    }
    if (is_post_type_archive('project')) {
        return ['type' => 'projects'];
    }
    if (is_singular('project')) {
        return ['type' => 'project', 'slug' => get_queried_object()->post_name];
    }
    if (is_home() || is_category() || is_tag()) {
        return ['type' => 'media'];
    }
    if (is_singular('post')) {
        return ['type' => 'article', 'slug' => get_queried_object()->post_name];
    }
    if (is_page()) {
        $page = get_queried_object();
        if (in_array($page->post_name, NK_SCREENS, true)) {
            return ['type' => $page->post_name];
        }
        return [
            'type' => 'page',
            'title' => html_entity_decode(get_the_title($page), ENT_QUOTES),
            'html' => apply_filters('the_content', $page->post_content),
        ];
    }
    return ['type' => '404'];
}

/** Everything the app needs, printed into the page as JSON. */
function nk_page_data(array $route): array
{
    $article_id = $route['type'] === 'article' ? get_queried_object_id() : null;
    return [
        'route' => $route,
        'projects' => nk_projects(),
        'articles' => nk_articles($article_id),
    ];
}

add_action('template_redirect', function () {
    // Projects keep the address they had before the case texts were added.
    if (is_404()) {
        $legacy = [
            'atelier-40' => 'atelier-40-fashion-journal',
            'pynai' => 'pyn-ai-navigation-app',
            'litt' => 'litt-ecommerce',
            'tud' => 'tud-ecommerce',
            'shuttle-pro' => 'shuttle-pro-car-wash-app',
            'structura' => 'structura-family-website',
            'alnima' => 'alnima-ecommerce',
            'alnima-io' => 'alnima-mobile-app',
            'froki' => 'froki-brand-identity',
        ];
        $path = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
        if (preg_match('#^projects/([^/]+)$#', $path, $m) && isset($legacy[$m[1]])) {
            wp_safe_redirect(home_url('/projects/' . $legacy[$m[1]]), 301);
            exit;
        }
    }
});

<?php
/** Addresses, pages, static files and a clean <head>. */

defined('ABSPATH') || exit;

/** Pages the site needs; created once when the theme is switched on. slug => title */
const NK_PAGES = [
    'home' => 'Home',
    'media' => 'Media',
    'about' => 'About',
    'contact' => 'Contact',
    'privacy' => 'Privacy policy',
    'cookies' => 'Cookie policy',
    'terms' => 'Terms of use',
    'accessibility' => 'Accessibility',
];

function nk_install(): void
{
    foreach (NK_PAGES as $slug => $title) {
        $page = get_page_by_path($slug);
        if (!$page) {
            $id = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $title]);
        } else {
            $id = $page->ID;
            if ($page->post_status !== 'publish') {
                wp_update_post(['ID' => $id, 'post_status' => 'publish']);
            }
        }
        if ($slug === 'home') {
            update_option('page_on_front', $id);
        }
        if ($slug === 'media') {
            update_option('page_for_posts', $id);
        }
    }
    update_option('show_on_front', 'page');
    // Articles live at /media/<slug>; no trailing slashes, as on the Next.js site.
    update_option('permalink_structure', '/media/%postname%');
    update_option('default_comment_status', 'closed');
    flush_rewrite_rules(true);
    nk_htaccess();
}
add_action('after_switch_theme', 'nk_install');

/**
 * The app asks for files at the site root (/video/hero.mp4, /projects/tud.webp, /og.png…), as on Vercel.
 * These rules serve them from the theme's public folder and send the form endpoints to the REST API.
 * They sit in their own block above WordPress's, so saving permalinks in the admin leaves them alone.
 */
function nk_htaccess(): void
{
    $file = ABSPATH . '.htaccess';
    $public = 'wp-content/themes/' . get_template() . '/public';
    $block = <<<HTACCESS
# BEGIN nikolaev.agency
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteBase /
RewriteRule ^(video|images|models|maintenance)/(.+)$ {$public}/$1/$2 [L]
RewriteRule ^projects/([^/]+\.(webp|png|jpe?g|gif|avif|svg|mp4|webm))$ {$public}/projects/$1 [L,NC]
RewriteRule ^(avatar\.webp|og\.png|icon-light\.svg|icon-dark\.svg|icon-192\.png|apple-icon\.png|mark-on-light\.png|mark-on-dark\.png|mark-192\.png|mark-apple\.png)$ {$public}/$1 [L]
RewriteRule ^api/(contact|subscribe|captcha)$ index.php?rest_route=/nikolaev/v1/$1 [QSA,L]
</IfModule>
# END nikolaev.agency
HTACCESS;
    $current = file_exists($file) ? (string) file_get_contents($file) : '';
    $current = preg_replace('/# BEGIN nikolaev\.agency.*?# END nikolaev\.agency\R*/s', '', $current);
    file_put_contents($file, $block . "\n\n" . $current);
}

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('nk-fonts', 'https://fonts.googleapis.com/css2?family=Geist+Mono:wght@400;500&display=swap', [], null);
    wp_enqueue_style('nk-app', NK_URI . '/assets/app.css', ['nk-fonts'], nk_asset_version('assets/app.css'));
    wp_add_inline_style('nk-app', nk_font_faces());
    wp_enqueue_script('nk-app', NK_URI . '/assets/app.js', [], nk_asset_version('assets/app.js'), ['in_footer' => true]);

    // The block editor's front-end styles would fight the app's own.
    foreach (['wp-block-library', 'wp-block-library-theme', 'global-styles', 'classic-theme-styles'] as $handle) {
        wp_dequeue_style($handle);
    }
}, 20);

add_filter('script_loader_tag', function (string $tag, string $handle) {
    return $handle === 'nk-app' ? str_replace('<script ', '<script type="module" ', $tag) : $tag;
}, 10, 2);

function nk_asset_version(string $file): string
{
    $path = NK_DIR . '/' . $file;
    return file_exists($path) ? (string) filemtime($path) : NK_VERSION;
}

function nk_font_faces(): string
{
    $base = NK_URI . '/assets/fonts/';
    $faces = [
        ['LibreCaslonCondensed-Regular.woff2', 400, 'normal'],
        ['LibreCaslonCondensed-Bold.woff2', 700, 'normal'],
        ['LibreCaslonCondensed-Italic.woff2', 400, 'italic'],
        ['LibreCaslonCondensed-BoldItalic.woff2', 700, 'italic'],
    ];
    $css = '';
    foreach ($faces as [$file, $weight, $style]) {
        $css .= "@font-face{font-family:'Libre Caslon Condensed';src:url('{$base}{$file}') format('woff2');font-weight:{$weight};font-style:{$style};font-display:swap}";
    }
    return $css . ":root{--font-serif:'Libre Caslon Condensed','Times New Roman',serif;--font-mono-display:'Geist Mono',ui-monospace,SFMono-Regular,Menlo,monospace}";
}

// A quiet <head>: no emoji script, generator tag or shortlinks.
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('wp_head', 'wp_generator');
remove_action('wp_head', 'wp_shortlink_wp_head');
remove_action('wp_head', 'wlwmanifest_link');
remove_action('wp_head', 'rsd_link');
add_filter('show_admin_bar', fn($show) => is_admin() ? $show : false);

// No comments anywhere.
add_filter('comments_open', '__return_false', 20);
add_filter('pings_open', '__return_false', 20);

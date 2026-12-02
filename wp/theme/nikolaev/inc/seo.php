<?php
/** Title, description, canonical link, share tags and structured data for every screen. */

defined('ABSPATH') || exit;

const NK_SITE_TITLE = 'nikolaev.agency | Premium design agency';
const NK_SITE_DESCRIPTION = 'nikolaev.agency is a premium design agency working at the intersection of brand, product, and motion.';

const NK_SOCIAL = [
    'https://x.com/oleg_nikolaev1',
    'https://www.behance.net/oleg_nikolaev1',
    'https://www.linkedin.com/in/nikolaevdesign1/',
    'https://www.instagram.com/nikolaev_design1/',
    'https://dribbble.com/nikolaev_design1',
    'https://www.threads.com/@nikolaev_design1',
    'https://www.tiktok.com/@nikolaev_design1',
    'https://www.awwwards.com/nikolaev_design/',
];

/** Fixed screens: [title, description]. A page's excerpt in WordPress overrides the description. */
function nk_screen_meta(string $type): array
{
    return [
        'projects' => ['Projects', 'Selected work from Nikolaev.'],
        'media' => ['Media', 'Notes on design, AI, and running a small studio, from Nikolaev.'],
        'about' => ['About', 'nikolaev.agency is a small digital-first studio. Direct access, no account managers.'],
        'contact' => ['Contact', 'Get in touch with Nikolaev.'],
        'privacy' => ['Privacy policy', 'How Nikolaev handles personal data.'],
        'cookies' => ['Cookie policy', 'What Nikolaev stores in your browser.'],
        'terms' => ['Terms of use', 'Terms for using the Nikolaev website.'],
        'accessibility' => ['Accessibility', 'Accessibility statement for Nikolaev.'],
        '404' => ['Page not found', NK_SITE_DESCRIPTION],
    ][$type] ?? ['', NK_SITE_DESCRIPTION];
}

function nk_abs(string $url): string
{
    return preg_match('#^https?://#', $url) ? $url : home_url($url);
}

/** Head tags for the route; also used for the <title>. */
function nk_meta(array $route, array $data): array
{
    $type = $route['type'];
    $image = home_url('/og.png');
    $og_type = 'website';
    $published = null;
    $ld = null;

    if ($type === 'home') {
        $title = '';
        $description = NK_SITE_DESCRIPTION;
    } elseif ($type === 'project') {
        $project = current(array_filter($data['projects'], fn($p) => $p['slug'] === $route['slug'])) ?: [];
        $title = $project['title'] ?? 'Project';
        $description = $project['summary'] ?? NK_SITE_DESCRIPTION;
        if (!empty($project['cover'])) {
            $image = nk_abs($project['cover']);
        }
        $ld = [
            '@context' => 'https://schema.org',
            '@type' => 'CreativeWork',
            'name' => $title,
            'description' => $description,
            'url' => nk_abs('/projects/' . $route['slug']),
            'image' => $image,
            'genre' => $project['category'] ?? '',
            'keywords' => implode(', ', $project['services'] ?? []),
            'dateCreated' => $project['year'] ?? '',
            'creator' => ['@id' => home_url('/#organization')],
        ];
    } elseif ($type === 'article') {
        $article = current(array_filter($data['articles'], fn($a) => $a['slug'] === $route['slug'])) ?: [];
        $title = $article['title'] ?? 'Article';
        $description = $article['description'] ?? NK_SITE_DESCRIPTION;
        if (!empty($article['cover'])) {
            $image = nk_abs($article['cover']);
        }
        $og_type = 'article';
        $published = $article['date'] ?? null;
        $ld = [
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $title,
            'description' => $description,
            'image' => $image,
            'datePublished' => $published,
            'dateModified' => get_the_modified_date('Y-m-d'),
            'articleSection' => $article['category'] ?? '',
            'mainEntityOfPage' => get_permalink(),
            'author' => ['@id' => home_url('/#organization')],
            'publisher' => ['@id' => home_url('/#organization')],
        ];
    } elseif ($type === 'page') {
        $title = $route['title'];
        $description = NK_SITE_DESCRIPTION;
    } else {
        [$title, $description] = nk_screen_meta($type);
    }

    if (is_page() && has_excerpt()) {
        $description = get_the_excerpt();
    }

    $canonical = $type === '404' ? null : (is_front_page() ? home_url('/') : get_permalink(get_queried_object_id()));
    if (is_post_type_archive('project')) {
        $canonical = home_url('/projects');
    } elseif (is_home()) {
        $canonical = home_url('/media');
    }

    return [
        'title' => $title,
        'full_title' => $title ? $title . ' | nikolaev.agency' : NK_SITE_TITLE,
        'description' => $description,
        'canonical' => $canonical,
        'image' => $image,
        'og_type' => $og_type,
        'published' => $published,
        'ld' => $ld,
    ];
}

function nk_head(array $meta): void
{
    $e = 'esc_attr';
    printf("<title>%s</title>\n", esc_html($meta['full_title']));
    printf('<meta name="description" content="%s">' . "\n", $e($meta['description']));
    if ($meta['canonical']) {
        printf('<link rel="canonical" href="%s">' . "\n", esc_url($meta['canonical']));
        printf('<meta property="og:url" content="%s">' . "\n", esc_url($meta['canonical']));
    }
    if (is_404()) {
        echo '<meta name="robots" content="noindex">' . "\n";
    }
    printf('<meta property="og:title" content="%s">' . "\n", $e($meta['full_title']));
    printf('<meta property="og:description" content="%s">' . "\n", $e($meta['description']));
    echo '<meta property="og:site_name" content="nikolaev.agency">' . "\n";
    echo '<meta property="og:locale" content="en_US">' . "\n";
    printf('<meta property="og:type" content="%s">' . "\n", $e($meta['og_type']));
    printf('<meta property="og:image" content="%s">' . "\n", esc_url($meta['image']));
    if ($meta['published']) {
        printf('<meta property="article:published_time" content="%s">' . "\n", $e($meta['published']));
    }
    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
    printf('<meta name="twitter:title" content="%s">' . "\n", $e($meta['full_title']));
    printf('<meta name="twitter:description" content="%s">' . "\n", $e($meta['description']));
    printf('<meta name="twitter:image" content="%s">' . "\n", esc_url($meta['image']));

    echo '<link rel="icon" href="/mark-on-light.png?v=4" type="image/png" media="(prefers-color-scheme: light)">' . "\n";
    echo '<link rel="icon" href="/mark-on-dark.png?v=4" type="image/png" media="(prefers-color-scheme: dark)">' . "\n";
    echo '<link rel="icon" href="/mark-192.png?v=4" type="image/png" sizes="192x192">' . "\n";
    echo '<link rel="apple-touch-icon" href="/mark-apple.png?v=4" sizes="180x180">' . "\n";

    $org = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                '@id' => home_url('/#organization'),
                'name' => 'nikolaev.agency',
                'alternateName' => ['Nikolaev', 'Nikolaev Design Studio'],
                'url' => home_url('/'),
                'logo' => home_url('/icon-192.png'),
                'image' => home_url('/og.png'),
                'description' => NK_SITE_DESCRIPTION,
                'email' => 'info@nikolaev.agency',
                'foundingDate' => '2021',
                'areaServed' => 'Worldwide',
                'sameAs' => NK_SOCIAL,
            ],
            [
                '@type' => 'WebSite',
                '@id' => home_url('/#website'),
                'name' => 'nikolaev.agency',
                'url' => home_url('/'),
                'description' => NK_SITE_DESCRIPTION,
                'inLanguage' => 'en',
                'publisher' => ['@id' => home_url('/#organization')],
            ],
        ],
    ];
    foreach (array_filter([$org, $meta['ld']]) as $ld) {
        echo '<script type="application/ld+json">' . wp_json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "</script>\n";
    }
}

/** The theme prints its own title and canonical link. */
remove_action('wp_head', 'rel_canonical');
remove_action('wp_head', '_wp_render_title_tag', 1);

/** Sitemap: WordPress core (/wp-sitemap.xml); /sitemap.xml points to it. Users and tags are left out. */
add_filter('wp_sitemaps_add_provider', fn($provider, $name) => $name === 'users' ? false : $provider, 10, 2);
add_filter('wp_sitemaps_taxonomies', fn($taxonomies) => array_diff_key($taxonomies, ['post_tag' => 1, 'category' => 1]));
add_filter('wp_sitemaps_post_types', fn($types) => array_diff_key($types, ['nk_message' => 1]));
add_action('init', function () {
    add_rewrite_rule('^sitemap\.xml$', 'index.php?sitemap=index', 'top');
});
add_filter('robots_txt', function (string $output) {
    return "User-agent: *\nAllow: /\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n\nSitemap: " . home_url('/wp-sitemap.xml') . "\n";
}, 99);

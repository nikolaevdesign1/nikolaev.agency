<?php
/**
 * nikolaev.agency theme.
 *
 * WordPress keeps the content (projects, articles, pages, messages) and renders the page head and a plain-HTML
 * copy of the content for search engines; assets/app.js draws the real interface over it.
 */

defined('ABSPATH') || exit;

define('NK_DIR', get_template_directory());
define('NK_URI', get_template_directory_uri());
define('NK_VERSION', '1.0.0');

require NK_DIR . '/inc/content.php';
require NK_DIR . '/inc/data.php';
require NK_DIR . '/inc/route.php';
require NK_DIR . '/inc/seo.php';
require NK_DIR . '/inc/forms.php';
require NK_DIR . '/inc/setup.php';

if (defined('WP_CLI') && WP_CLI) {
    require NK_DIR . '/inc/cli.php';
}

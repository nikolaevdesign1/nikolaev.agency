<?php
/**
 * The one template: head and SEO from WordPress, a plain copy of the content for crawlers,
 * then the React app (assets/app.js) takes over #nk-root.
 */

defined('ABSPATH') || exit;

$nk_route = nk_route();
if ($nk_route['type'] === '404') {
    status_header(404);
}
$nk_data = nk_page_data($nk_route);
$nk_meta = nk_meta($nk_route, $nk_data);
?><!doctype html>
<html <?php language_attributes(); ?> class="min-h-full antialiased">
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>document.documentElement.classList.add('nk-js')</script>
<style>.nk-js .nk-fallback{display:none}body{background:#fcfbf9}</style>
<?php nk_head($nk_meta); ?>
<?php wp_head(); ?>
</head>
<body class="flex min-h-screen flex-col font-sans">
<?php wp_body_open(); ?>
<div id="nk-root" style="display:contents">
<?php require NK_DIR . '/inc/fallback.php'; ?>
</div>
<script id="nk-data" type="application/json"><?php echo wp_json_encode($nk_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?></script>
<?php wp_footer(); ?>
</body>
</html>

<?php
/**
 * The page as plain HTML: what search engines and visitors without JavaScript read.
 * The app replaces it as soon as it starts. Expects $nk_route, $nk_data, $nk_meta.
 */

defined('ABSPATH') || exit;

$nav = ['/' => 'Home', '/about' => 'About', '/projects' => 'Projects', '/media' => 'Media', '/contact' => 'Contact'];
?>
<div class="nk-fallback gutter" style="padding-top:6rem;padding-bottom:4rem;max-width:960px">
  <nav aria-label="Main">
    <?php foreach ($nav as $href => $label) : ?>
      <a href="<?php echo esc_url(home_url($href)); ?>" style="margin-right:1rem"><?php echo esc_html($label); ?></a>
    <?php endforeach; ?>
  </nav>
  <main>
<?php
switch ($nk_route['type']) {
    case 'project':
        $p = current(array_filter($nk_data['projects'], fn($x) => $x['slug'] === $nk_route['slug']));
        if ($p) {
            printf('<h1>%s</h1>', esc_html($p['title']));
            printf('<p>%s · %s · %s</p>', esc_html($p['category']), esc_html($p['year']), esc_html(implode(', ', $p['services'])));
            if (!empty($p['cover'])) {
                printf('<img src="%s" alt="%s" style="max-width:100%%;height:auto">', esc_url($p['cover']), esc_attr($p['title']));
            }
            foreach (['statement', 'summary', 'about', 'problem', 'results'] as $key) {
                if (!empty($p[$key])) {
                    echo wpautop(esc_html($p[$key]));
                }
            }
        }
        break;
    case 'article':
        printf('<article><h1>%s</h1>', esc_html(get_the_title()));
        printf('<p><time datetime="%s">%s</time></p>', esc_attr(get_the_date('Y-m-d')), esc_html(get_the_date()));
        echo apply_filters('the_content', get_post_field('post_content', get_queried_object_id()));
        echo '</article>';
        break;
    case 'page':
        printf('<h1>%s</h1>', esc_html($nk_route['title']));
        echo $nk_route['html'];
        break;
    default:
        printf('<h1>%s</h1>', esc_html($nk_meta['title'] ?: 'nikolaev.agency — Premium design agency'));
        printf('<p>%s</p>', esc_html($nk_meta['description']));
        if (in_array($nk_route['type'], ['home', 'projects'], true)) {
            echo '<h2>Projects</h2><ul>';
            foreach ($nk_data['projects'] as $p) {
                printf('<li><a href="%s">%s</a> — %s</li>', esc_url(home_url('/projects/' . $p['slug'])), esc_html($p['title']), esc_html($p['summary']));
            }
            echo '</ul>';
        }
        if (in_array($nk_route['type'], ['home', 'media'], true) && $nk_data['articles']) {
            echo '<h2>Media</h2><ul>';
            foreach ($nk_data['articles'] as $a) {
                printf('<li><a href="%s">%s</a> — %s</li>', esc_url(home_url('/media/' . $a['slug'])), esc_html($a['title']), esc_html($a['description']));
            }
            echo '</ul>';
        }
        if (is_page() && get_queried_object()) {
            echo apply_filters('the_content', get_queried_object()->post_content);
        }
}
?>
  </main>
  <footer><p>nikolaev.agency · <a href="mailto:info@nikolaev.agency">info@nikolaev.agency</a></p></footer>
</div>

<?php

namespace FacultyHub;

if (!defined('ABSPATH')) {
    exit;
}
function public_assets()
{
    wp_register_style('facultyhub', plugins_url('assets/public.css', FACULTYHUB_FILE), [], VERSION);
    wp_register_script('facultyhub', plugins_url('assets/public.js', FACULTYHUB_FILE), [], VERSION, true);
}
function register_display()
{
    wp_register_script('fh-block', plugins_url('assets/block.js', FACULTYHUB_FILE), ['wp-blocks','wp-element','wp-block-editor','wp-components'], VERSION, true);
    add_shortcode('facultyhub', __NAMESPACE__.'\\directory_shortcode');
    add_shortcode('facultyhub_profile', __NAMESPACE__.'\\profile_shortcode');
    add_shortcode('facultyhub_count', __NAMESPACE__.'\\count_shortcode');
    register_block_type('facultyhub/directory', ['api_version' => 3,'editor_script' => 'fh-block','attributes' => ['department' => ['type' => 'string','default' => ''],'preset' => ['type' => 'string','default' => 'standard']],'render_callback' => fn ($a) => directory_shortcode($a)]);
}
function shell($mode, $args = [])
{
    wp_enqueue_style('facultyhub');
    wp_enqueue_script('facultyhub');
    $endpoint = add_query_arg(array_merge(['mode' => $mode], $args), rest_url('facultyhub/v1/display'));
    return '<div class="fh-root" data-fh-endpoint="'.esc_url($endpoint).'" aria-live="polite"><p>Loading faculty information…</p><noscript>Enable JavaScript to view this directory.</noscript></div>';
}
function directory_shortcode($atts = [])
{
    $a = shortcode_atts(['department' => '','group' => '','preset' => 'standard','layout' => '','per_page' => '24'], (array)$atts, 'facultyhub');
    return shell('directory', array_map('sanitize_title', $a));
}
function profile_shortcode($atts = [])
{
    $a = shortcode_atts(['id' => 0,'slug' => ''], (array)$atts);
    $slug = sanitize_title($a['slug']);
    if (!$slug && absint($a['id']) && is_public(get_post(absint($a['id'])))) {
        $slug = get_post_field('post_name', absint($a['id']));
    }
    if (!$slug || !is_public(get_page_by_path($slug, OBJECT, 'fh_faculty'))) {
        return '';
    }
    return shell('profile', ['slug' => $slug]);
}
function count_shortcode($atts = [])
{
    $a = shortcode_atts(['department' => '','group' => ''], (array)$atts);
    return shell('count', array_map('sanitize_title', $a));
}
function register_api()
{
    register_rest_route('facultyhub/v1', '/display', ['methods' => 'GET','permission_callback' => '__return_true','callback' => __NAMESPACE__.'\\api_display']);
}
function no_cache()
{
    nocache_headers();
    do_action('litespeed_control_set_nocache', 'FacultyHub dynamic display');
}
function api_display($r)
{
    no_cache();
    $mode = txt($r->get_param('mode'));
    $cfg = config();
    if (!in_array($mode, ['','directory','count','profile'], true)) {
        return new \WP_Error('invalid_mode', 'Invalid mode', ['status' => 400]);
    }
    if ($mode === 'profile') {
        $post = get_page_by_path(sanitize_title(txt($r->get_param('slug'))), OBJECT, 'fh_faculty');
        if (!is_public($post)) {
            return new \WP_Error('not_found', 'Faculty profile unavailable', ['status' => 404]);
        }
        $html = full_profile(public_data($post, 'detail', $cfg));
    } else {
        $a = [];
        foreach (['department','group','preset','layout'] as $k) {
            $a[$k] = sanitize_title(txt($r->get_param($k)));
        }
        $p = $cfg['presets'][$a['preset']] ?? $cfg['presets']['standard'] ?? preset_defaults();
        if (isset(layouts()[$a['layout']])) {
            $p['layout'] = $a['layout'];
        }
        $all = select_faculty($a, $p, $cfg);
        $html = $mode === 'count' ? '<span class="fh-count">'.count($all).'</span>' : paged_directory($all, $p, $cfg, $r);
    }
    $response = rest_ensure_response(['html' => $html]);
    $response->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    return $response;
}
function profile_route()
{
    $slug = get_query_var('facultyhub_profile');
    if (!$slug) {
        return;
    }
    no_cache();
    $post = get_page_by_path(sanitize_title(txt($slug)), OBJECT, 'fh_faculty');
    $ok = is_public($post);
    status_header($ok ? 200 : 404);
    if (wp_is_block_theme()) {
        ob_start();
        block_template_part('header');
        $header = ob_get_clean();
        ob_start();
        block_template_part('footer');
        $footer = ob_get_clean();
        echo '<!doctype html><html ';
        language_attributes();
        echo '><head><meta charset="'.esc_attr(get_bloginfo('charset')).'"><meta name="viewport" content="width=device-width,initial-scale=1">';
        wp_head();
        echo '</head><body ';
        body_class();
        echo '>';
        wp_body_open();
        echo $header;
    } else {
        get_header();
    }
    echo '<main class="fh-root fh-profile-page">'.($ok ? shell('profile', ['slug' => $post->post_name]) : '<p>Faculty profile unavailable.</p>').'</main>';
    if (wp_is_block_theme()) {
        echo $footer;
        wp_footer();
        echo '</body></html>';
    } else {
        get_footer();
    }
    exit;
}
function style_vars($p)
{
    $p += preset_defaults();
    return '--fh-border:'.$p['border'].'px;--fh-tablet-font:'.$p['tablet_font'].'px;--fh-mobile-font:'.$p['mobile_font'].'px;--fh-fit:'.$p['fit'].';--fh-shadow:'.($p['shadow'] ? '0 4px 15px #172c4815' : 'none').';--fh-accent:'.$p['accent'].';--fh-bg:'.$p['bg'].';--fh-ink:'.$p['ink'].';--fh-radius:'.$p['radius'].'px;--fh-gap:'.$p['gap'].'px;--fh-pad:'.$p['padding'].'px;--fh-photo:'.$p['photo'].'px;--fh-font:'.$p['font'].'px;--fh-desktop:'.$p['desktop'].';--fh-tablet:'.$p['tablet'].';--fh-mobile:'.$p['mobile'].';--fh-align:'.$p['align'];
}
function field_html($k, $v)
{
    $label = fields()[$k] ?? $k;
    if ($k === 'photo') {
        return '<img class="fh-photo" src="'.esc_url($v).'" alt="" loading="lazy" width="160" height="160">';
    }
    if ($k === 'links') {
        $out = '';
        foreach ($v as $label => $u) {
            $out .= '<a href="'.esc_url($u).'" rel="noopener noreferrer">'.esc_html(ucfirst($label)).'</a> ';
        }
        return '<div class="fh-links">'.$out.'</div>';
    }
    if ($k === 'cv') {
        return '<p><a href="'.esc_url($v).'">Public CV</a></p>';
    }
    if ($k === 'publications' || $k === 'academic') {
        $out = '';
        foreach ($v as $r) {
            $u = $r['url'] ?? '';
            $t = esc_html($r['title'] ?? '');
            $out .= '<li>'.($u ? '<a href="'.esc_url($u).'">'.$t.'</a>' : $t).' '.esc_html(implode(' · ', array_filter([$r['type'] ?? '',$r['authors'] ?? '',$r['doi'] ?? '',$r['venue'] ?? '',$r['kind'] ?? '',$r['year'] ?? '',$r['detail'] ?? '']))).'</li>';
        }
        return '<section><h3>'.esc_html($label).'</h3><ul>'.$out.'</ul></section>';
    }
    return '<div class="fh-field fh-field-'.esc_attr($k).'"><span>'.esc_html($label).'</span> '.($k === 'email' ? '<a href="mailto:'.esc_attr($v).'">'.esc_html($v).'</a>' : nl2br(esc_html((string)$v))).'</div>';
}
function search_text($d)
{
    return implode(' ', array_filter([$d['name'],$d['designation'] ?? '',$d['department'] ?? '',$d['interests'] ?? '',$d['qualification'] ?? '']));
}
function paged_directory($all, $p, $cfg, $r)
{
    $size = max(1, min(100, absint(txt($r->get_param('per_page'))) ?: 24));
    $page = max(1, absint(txt($r->get_param('page'))));
    $query = $p['search'] ? substr(txt($r->get_param('q')), 0, 128) : '';
    $remote = count($all) > $size;
    if ($query !== '') {
        $fields = array_intersect($p['fields'], ['designation','department','qualification','interests']);
        $all = array_values(array_filter($all, fn ($f) => stripos(search_text(public_data($f, $p['format'], $cfg, $fields)), $query) !== false));
    }
    $pages = max(1, (int)ceil(count($all) / $size));
    $page = min($page, $pages);
    $html = directory_html(array_slice($all, ($page - 1) * $size, $size), $p, $cfg);
    if (!$remote && $query === '') {
        return $html;
    }
    $html = str_replace('class="fh-search"', 'class="fh-search" data-fh-remote="1" value="'.esc_attr($query).'"', $html);
    $nav = '<nav class="fh-pager" aria-label="Faculty pages">';
    if ($page > 1) {
        $nav .= '<button type="button" data-fh-page="'.($page - 1).'">Previous</button>';
    }
    $nav .= ' '.(int)$page.' / '.$pages.' ';
    if ($page < $pages) {
        $nav .= '<button type="button" data-fh-page="'.($page + 1).'">Next</button>';
    }
    return $html.$nav.'</nav>';
}
function card_html($d, $p)
{
    $h = '<article class="fh-card" data-fh-search="'.esc_attr(strtolower(search_text($d))).'">';
    if (in_array('photo', $p['fields'], true) && isset($d['photo'])) {
        $h .= field_html('photo', $d['photo']);
    }
    $h .= '<div class="fh-card-body"><h3>'.esc_html($d['name']).'</h3>';
    foreach ($p['fields'] as $k) {
        if ($k === 'photo' || !isset($d[$k])) {
            continue;
        }
        $h .= field_html($k, $d[$k]);
    }
    $h .= '<div class="fh-actions">';
    if ($p['link'] ?? true) {
        $h .= '<a class="fh-button" href="'.esc_url($d['url']).'">Full profile</a>';
    }
    if ($p['popup']) {
        $h .= '<button type="button" class="fh-preview" data-fh-fallback="'.esc_url($d['url']).'" data-fh-profile="'.esc_attr($d['slug']).'" data-fh-url="'.esc_url(add_query_arg(['mode' => 'profile','slug' => $d['slug']], rest_url('facultyhub/v1/display'))).'">Quick view</button>';
    }
    return $h.'</div></div></article>';
}
function directory_html($all, $p, $cfg)
{
    $h = '<section class="fh-directory fh-layout-'.esc_attr($p['layout']).' fh-shape-'.esc_attr($p['shape']).'" style="'.esc_attr(style_vars($p)).'">';
    if ($p['search']) {
        $h .= '<label class="fh-search-label">Search faculty <input type="search" class="fh-search" placeholder="Name or visible profile information"></label>';
    }
    if (!$all) {
        return $h.'<p>No faculty found.</p></section>';
    }
    $groups = [];
    foreach ($all as $f) {
        $d = public_data($f, $p['format'], $cfg, $p['fields']);
        $d = array_intersect_key($d, array_flip(array_merge(['name','url','slug'], $p['fields'])));
        $key = $p['layout'] === 'grouped' ? ($d['department'] ?? 'Faculty') : 'Faculty';
        $groups[$key][] = $d;
    }
    foreach ($groups as $name => $ds) {
        if ($p['layout'] === 'grouped') {
            $h .= '<h2>'.esc_html($name).'</h2>';
        }
        $h .= '<div class="fh-grid">';
        foreach ($ds as $d) {
            $h .= card_html($d, $p);
        }
        $h .= '</div>';
    }
    return $h.'<p class="fh-empty" hidden>No matching faculty.</p></section>';
}
function full_profile($d)
{
    $h = '<article class="fh-full"><header>';
    if (isset($d['photo'])) {
        $h .= field_html('photo', $d['photo']);
    }
    $h .= '<h2>'.esc_html($d['name']).'</h2></header>';
    foreach ($d as $k => $v) {
        if (isset(fields()[$k]) && $k !== 'photo') {
            $h .= field_html($k, $v);
        }
    }
    return $h.'<p><a href="'.esc_url($d['url']).'">Permanent profile link</a></p><button type="button" class="fh-print">Print CV / Save PDF</button></article>';
}

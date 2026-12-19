<?php
namespace FacultyHub;

if (!defined('ABSPATH')) {
    exit;
}

// Public routing is opt-in. Only the reviewed batch and its source pages qualify.
function directory_plan()
{
    $batch = get_option('fh_review_batch', '');
    $plan = ['ids'=>[], 'pages'=>[], 'checks'=>[]];
    if (!$batch) {
        return $plan;
    }
    foreach (records('fh_faculty', 'draft') as $post) {
        $id = $post->ID;
        if (meta($id, '_fh_review_batch', '') !== $batch) {
            continue;
        }
        $r = meta($id, '_fh_review');
        if (!$r || !review_eligible($post) || $post->post_password !== '' || review_hash($id) !== meta($id, '_fh_review_hash', '')) {
            wp_die('Batch changed. Review draft '.(int)$id.' before publishing.');
        }
        $plan['ids'][] = $id;
        $plan['checks'][$id] = review_hash($id);
        foreach ($r['sources'] as $source) {
            $page = (int)$source['page'];
            $p = get_post($page);
            if (!$p || $p->post_type !== 'page' || $p->post_status !== 'publish' || $p->post_password || $page === (int)get_option('page_on_front') || get_permalink($page) !== $source['url']) {
                wp_die('A source page has changed. Review the page mapping.');
            }
            $plan['pages'][$page][$id] = (int)$source['order'];
            $plan['checks']['page-'.$page] = $p->post_modified_gmt;
        }
    }
    ksort($plan['pages']);
    return $plan;
}
function directory_admin()
{
    guard();
    $live = get_option('fh_directory', []);
    $plan = $live ?: directory_plan();
    echo '<div class="wrap"><h1>Directory publishing</h1>';
    if (isset($_GET['fh_notice'])) {
        echo '<p>'.esc_html(txt($_GET['fh_notice'])).'</p>';
    }
    if (!$plan['ids']) {
        echo '<p>No reviewed batch available.</p></div>';
        return;
    }
    echo '<p>'.count($plan['ids']).' reviewed profiles. Public display uses the live directory Design Studio. Expanded fields require explicit enablement and experience requires individual verification.</p>';
    echo '<form action="'.esc_url(admin_url('admin-post.php')).'" method="post"><input type="hidden" name="action" value="fh_directory">';
    wp_nonce_field('fh_directory_'.hash('sha256', wp_json_encode($plan)));
    echo '<p>Choose the main directory. Other pages display only their original members in source order. Existing Elementor content is preserved.</p>';
    foreach ($plan['pages'] as $id=>$members) {
        echo '<p><label><input type="radio" name="main" required value="'.(int)$id.'" '.checked($live['main'] ?? 0, $id, false).($live ? ' disabled' : '').'>'.esc_html(get_the_title($id)).' (#'.(int)$id.', '.count($members).' source records)</label></p>';
    }
    echo '<label><input required type="checkbox" name="confirm" value="1"> '.($live ? 'Restore original page rendering and return this batch to drafts.' : 'Publish this roster and switch all listed pages to FacultyHub.').'</label>';
    submit_button($live ? 'Restore original listings' : 'Publish reviewed directory');
    echo '</form></div>';
}
add_action('admin_menu', static function () {
    add_submenu_page('facultyhub', 'Directory publishing', 'Directory publishing', 'manage_options', 'fh-directory', __NAMESPACE__.'\directory_admin');
}, 35);
function purge_directory($plan)
{
    foreach (array_keys($plan['pages']) as $page) {
        do_action('litespeed_purge_post', $page);
        do_action('litespeed_purge_url', get_permalink($page));
    }
}
function directory_revert($ids)
{
    foreach ($ids as $id) {
        if (get_post_type($id) !== 'fh_faculty' || get_post_status($id) === 'trash') {
            continue;
        }
        $original = meta($id, '_fh_published_hash', '');
        $unchanged = $original === review_hash($id);
        $p = meta($id, '_fh_profile');
        if (($p['status'] ?? '') === 'active') {
            $p['status'] = 'review';
            update_post_meta($id, '_fh_profile', wp_slash($p));
        }
        wp_update_post(['ID'=>$id,'post_status'=>'draft']);
        if ($unchanged) {
            update_post_meta($id, '_fh_review_hash', review_hash($id));
        }
    }
}
add_action('admin_post_fh_directory', static function () {
    guard();
    $live = get_option('fh_directory', []);
    $plan = $live ?: directory_plan();
    check_admin_referer('fh_directory_'.hash('sha256', wp_json_encode($plan)));
    $main = absint(input('main'));
    if (!$plan['ids'] || !input('confirm') || (!$live && !isset($plan['pages'][$main]))) {
        wp_die('Check the batch, page and confirmation.');
    }
    if (!add_option('fh_directory_lock', time(), '', false)) {
        wp_die('Publication in progress. Check status before retrying.');
    }
    $changed = [];
    try {
        if ($live) {
            delete_option('fh_directory');
            directory_revert($plan['ids']);
            $message = 'Original listings restored';
        } else {
            foreach ($plan['ids'] as $id) {
                $p = meta($id, '_fh_profile');
                $p['status'] = 'active';
                $changed[] = $id;
                update_post_meta($id, '_fh_profile', wp_slash($p));
                $result = wp_update_post(['ID'=>$id,'post_status'=>'publish'], true);
                if (is_wp_error($result) || !is_public(get_post($id))) {
                    throw new \RuntimeException();
                }
            }
            foreach ($changed as $id) {
                update_post_meta($id, '_fh_published_hash', review_hash($id));
            }
            $plan['main'] = $main;
            if (!add_option('fh_directory', $plan, '', false)) {
                throw new \RuntimeException();
            }
            $message = 'Directory enabled';
        }
    } catch (\Throwable $error) {
        directory_revert($changed);
        $message = 'Publication failed. Inspect the batch.';
    } finally {
        delete_option('fh_directory_lock');
    }
    purge_directory($plan);
    audit($message, ['count'=>count($plan['ids'])]);
    redirect('fh-directory', $message);
});
add_action('template_redirect', static function () {
    $plan = get_option('fh_directory', []);
    $id = get_queried_object_id();
    if (!is_page() || !isset($plan['pages'][$id]) || get_post_status($id) !== 'publish' || post_password_required($id) || (allowed() && (is_preview() || isset($_GET["elementor-preview"])))) {
        return;
    }
    no_cache();
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0', true);
    if (isset($_GET['member'])) {
        $member = absint(txt($_GET['member']));
        if (!$member || $id !== $plan['main'] || !in_array($member, $plan['ids'], true) || !is_public(get_post($member))) {
            wp_die('Profile unavailable', '', ['response'=>404]);
        }
        remove_action('wp_head','rel_canonical');
        add_action('wp_head', static function () use ($id, $member) {
            echo '<link rel="canonical" href="'.esc_url(add_query_arg('member', $member, get_permalink($id))).'">';
        });
        add_filter('document_title_parts', static function ($parts) use ($member) {
            $parts['title'] = get_the_title($member);
            return $parts;
        });
    }
    render_directory($id, $plan);
}, 20);

// Omit the superseded Elementor text from front-end excerpts, search and core REST.
add_filter('rest_prepare_page', static function ($response, $post, $request) {
    if (isset(get_option('fh_directory', [])['pages'][$post->ID]) && !($request['context'] === 'edit' && current_user_can('edit_post',$post->ID))) {
        $data = $response->get_data();
        unset($data['content'], $data['excerpt'], $data['meta']);
        $response->set_data($data);
    }
    return $response;
}, PHP_INT_MAX, 3);
add_action('pre_get_posts', static function ($q) {
    if (!is_admin() && ($q->is_search() || $q->is_feed())) {
        $pages = array_keys(get_option('fh_directory', [])['pages'] ?? []);
        if ($pages) {
            $q->set('post__not_in',array_unique(array_merge((array)$q->get('post__not_in'),$pages)));
        }
    }
});
add_filter('get_the_excerpt', static function ($text, $post) {
    return $post && isset(get_option('fh_directory', [])['pages'][$post->ID]) ? $post->post_title : $text;
}, 99, 2);

// Secondary loops and embeds must not render the retired page builder content.
add_filter('the_content', static function ($content) {
    $id = get_the_ID();
    if (!is_admin() && !allowed() && isset(get_option('fh_directory', [])['pages'][$id])) {
        return '<a href="'.esc_url(get_permalink($id)).'">'.esc_html(get_the_title($id)).'</a>';
    }
    return $content;
}, PHP_INT_MAX);

// Retired, mapped listing paths lead to the matching view of the sole directory.
function retired_directory_target($path, $plan)
{
    if (empty($plan['main']) || get_post_status($plan['main']) !== 'publish') {
        return '';
    }
    $url = get_permalink($plan['main']);
    if (!$url || untrailingslashit(wp_parse_url($url, PHP_URL_PATH)) === untrailingslashit($path)) {
        return '';
    }
    foreach ($plan['pages'] as $page => $members) {
        if ($page === $plan['main'] || get_post_status($page) !== 'draft' || !$members) {
            continue;
        }
        $uri = get_page_uri($page);
        if (!$uri || untrailingslashit(wp_parse_url(home_url('/'.$uri), PHP_URL_PATH)) !== untrailingslashit($path)) {
            continue;
        }
        $views = [];
        $lead = true;
        foreach (array_keys($members) as $id) {
            if (!is_public(get_post($id))) {
                continue;
            }
            $lead = $lead && field_permitted($id, 'designation') && in_array('Principal and HODs', term_names($id, 'fh_group'), true);
            $views[] = field_permitted($id, 'department') ? (meta($id, '_fh_review')['collection'] ?? '') : '';
        }
        if (!$views) {
            return $url;
        }
        $view = $lead ? 'lead' : (count(array_unique($views)) === 1 ? $views[0] : '');
        return $view === '' ? $url : $url.'#fh-view='.rawurlencode($view);
    }
    return '';
}
add_action('template_redirect', static function () {
    if (!is_404() || is_preview() || !in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET','HEAD'], true)) {
        return;
    }
    $path = wp_parse_url(wp_unslash($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    if (!$path) {
        return;
    }
    $target = retired_directory_target($path, get_option('fh_directory', []));
    if ($target && wp_safe_redirect($target, 301, 'FacultyHub')) {
        exit;
    }
}, 1);

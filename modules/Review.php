<?php

namespace FacultyHub;

if (!defined('ABSPATH')) {
    exit;
}

// Keep new records in review until a batch is explicitly approved.
add_filter('wp_insert_post_data', static function ($data) {
    if (!get_option('fh_directory_lock') && !get_option('fh_directory') && in_array($data['post_type'], ['fh_faculty','fh_work'], true) && in_array($data['post_status'], ['publish','future','private'], true)) {
        $data['post_status'] = 'draft';
    }
    return $data;
});
add_action('admin_menu', static function () {
    add_submenu_page('facultyhub', 'Migration review', 'Migration review', 'manage_options', 'fh-review', __NAMESPACE__.'\\review_admin');
}, 30);
function review_eligible($post)
{
    return allowed() && $post && $post->post_type === 'fh_faculty' && $post->post_status === 'draft' && meta($post->ID, '_fh_review_id', '') && !in_array(meta($post->ID, '_fh_profile')['status'] ?? '', ['archived','retired','former'], true);
}
function review_admin()
{
    guard();
    echo '<div class="wrap fh-admin"><h1>FacultyHub · Migration review</h1><p>Imported profiles start in draft. Directory publishing controls public display. The preview remains private.</p>';
    $page = get_option('fh_review_page');
    if ($page && get_post_status($page) === 'private') {
        echo '<p><a class="button button-primary" href="'.esc_url(get_permalink($page)).'">Open private directory</a></p>';
    }
    if (isset($_GET['fh_notice'])) {
        echo '<p>'.esc_html(txt($_GET['fh_notice'])).'</p>';
    }
    echo '<table class="widefat striped"><thead><tr><th>Profile</th><th>Sources</th><th>Photo ID</th><th>Unverified opening balances</th><th>Review flags</th></tr></thead><tbody>';
    foreach (records('fh_faculty', ['draft','publish']) as $f) {
        $r = meta($f->ID, '_fh_review');
        if (!$r) {
            continue;
        }
        echo '<tr><td><a href="'.esc_url(get_edit_post_link($f->ID)).'">'.esc_html($f->post_title).'</a></td><td>';
        foreach ($r['sources'] as $s) {
            echo '<a href="'.esc_url(get_permalink($s['page'])).'">'.(int)$s['page'].' #'.(int)$s['order'].'</a> ';
        }
        echo '</td><td>'.(int)meta($f->ID, '_fh_profile')['photo'].'</td><td>'.esc_html(implode(' · ', $r['balances'])).'</td><td>'.esc_html(implode(', ', $r['flags'])).'</td></tr>';
    }
    echo '</tbody></table><h2>Stage source records</h2><p>Use a reviewed JSON array of public card data. Only existing local page and photo references are accepted. Existing identities are skipped.</p>';
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="fh_stage">';
    wp_nonce_field('fh_stage');
    echo '<textarea aria-label="Source records" name="payload" rows="4" style="width:100%" required></textarea>';
    submit_button('Validate migration');
    echo '</form>';
    $job = get_transient('fh_review_'.get_current_user_id());
    if ($job) {
        echo '<h2>'.count($job['rows']).' proposed drafts</h2><p>Confirm only after checking source mappings and photos. Existing records are skipped.</p><ul>';
        foreach ($job['rows'] as $r) {
            echo '<li>'.esc_html($r['name'].' · '.implode(', ', $r['departments']).' · photo '.$r['photo'].' · '.implode(', ', $r['flags'])).'</li>';
        }
        echo '</ul><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="fh_stage"><input type="hidden" name="token" value="'.esc_attr($job['token']).'">';
        wp_nonce_field('fh_stage');
        submit_button('Import drafts and create private preview');
        echo '</form>';
    }
    if ($batch = get_option('fh_review_batch')) {
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="fh_stage"><input type="hidden" name="rollback" value="'.esc_attr($batch).'">';
        wp_nonce_field('fh_stage');
        tick('confirm', 'Move unchanged drafts from this batch to Trash. Leave the private page and terms intact.');
        submit_button('Roll back last import', 'secondary');
        echo '</form>';
    }
    echo '</div>';
}
function review_clean($raw)
{
    $rows = [];
    $seen = [];
    if (!is_array($raw) || !$raw || count($raw) > 100) {
        wp_die('Expected 1 to 100 records.');
    }
    foreach ($raw as $record) {
        if (!is_array($record)) {
            wp_die('Malformed record.');
        }
        $r = [];
        foreach (['name','designation','qualification','interests','key','email'] as $k) {
            $r[$k] = txt($record[$k] ?? '');
        }
        $r['photo'] = absint($record['photo'] ?? 0);
        $r['collection'] = txt($record['collection'] ?? '');
        if (!$r['name'] || !$r['key'] || isset($seen[$r['key']]) || ($r['photo'] && !wp_attachment_is_image($r['photo']))) {
            wp_die('Check name, unique key or attachment for '.esc_html($r['name']));
        }
        $seen[$r['key']] = true;
        if (!is_email($r['email'])) {
            $r['email'] = '';
        }
        foreach (['departments','flags'] as $k) {
            $r[$k] = array_values(array_unique(array_filter(array_map(__NAMESPACE__.'\\txt', (array)($record[$k] ?? [])))));
        }
        $r['leader'] = !empty($record['leader']);
        $r['balances'] = [];
        foreach (['teaching','industry','research','administrative','total'] as $k) {
            if (($v = txt($record['balances'][$k] ?? '')) !== '') {
                $r['balances'][$k] = $v;
            }
        }
        $r['sources'] = [];
        foreach ((array)($record['sources'] ?? []) as $s) {
            $page = absint($s['page'] ?? 0);
            if (!$page || get_post_type($page) !== 'page' || get_post_status($page) !== 'publish') {
                wp_die('Invalid source page');
            }
            $source = ['page' => $page,'order' => absint($s['order'] ?? 0),'photo' => absint($s['photo'] ?? 0),'url' => get_permalink($page)];
            foreach (['name','designation','department','qualification','teaching','industry','interests','email'] as $k) {
                $source[$k] = txt($s[$k] ?? '');
            }
            $r['sources'][] = $source;
        }
        if (!$r['sources'] || !in_array($r['photo'], array_column($r['sources'], 'photo'), true)) {
            wp_die('Missing provenance');
        }
        $rows[] = $r;
    }
    return $rows;
}
function review_hash($id)
{
    $state = [get_post_field('post_title', $id),get_post_field('post_modified_gmt', $id)];
    foreach (['profile','period','qualification','academic','balance','custom','hidden','review'] as $key) {
        $state[] = meta($id, '_fh_'.$key);
    }
    foreach (['fh_department','fh_designation','fh_group'] as $tax) {
        $state[] = term_ids($id, $tax);
    }
    return hash('sha256', wp_json_encode($state));
}
add_action('admin_post_fh_stage', static function () {
    guard();
    check_admin_referer('fh_stage');
    $transient = 'fh_review_'.get_current_user_id();
    if ($rollback = txt(input('rollback'))) {
        if (!input('confirm') || $rollback !== get_option('fh_review_batch')) {
            wp_die('Confirm the current batch.');
        }
        $n = 0;
        foreach (records('fh_faculty', 'draft') as $f) {
            if (meta($f->ID, '_fh_review_batch', '') === $rollback && review_hash($f->ID) === meta($f->ID, '_fh_review_hash', '') && wp_trash_post($f->ID)) {
                $n++;
            }
        }
        audit('Review rollback', ['batch' => $rollback,'trashed' => $n]);
        redirect('fh-review', "$n unchanged drafts moved to Trash.");
    }
    if (!input('token')) {
        delete_transient($transient);
        $payload = input('payload');
        if (!is_string($payload) || strlen($payload) > 500000) {
            wp_die('Invalid size.');
        }
        $rows = review_clean(json_decode($payload, true));
        set_transient($transient, ['rows' => $rows,'token' => wp_generate_uuid4()], 900);
        redirect('fh-review', 'Validation complete. Nothing imported yet.');
    }
    $job = get_transient($transient);
    if (!$job || !hash_equals($job['token'], txt(input('token')))) {
        wp_die('Preview expired.');
    }
    $page = get_option('fh_review_page');
    if ($page && (get_post_status($page) !== 'private' || !get_post_meta($page, '_fh_review_page', true))) {
        wp_die('Check private review page.');
    }
    if (!$page && get_page_by_path('facultyhub-preview')) {
        wp_die('Preview slug already used.');
    }
    if (!add_option('fh_review_busy', time(), '', false)) {
        wp_die('Import already running. Check the batch before retrying.');
    }
    $n = 0;
    $skip = 0;
    $errors = 0;
    try {
        if (!$page) {
            $page = wp_insert_post(['post_type' => 'page','post_status' => 'private','post_title' => 'FacultyHub — Faculty Directory Preview','post_name' => 'facultyhub-preview','post_content' => '','meta_input' => ['_fh_review_page' => 1]], true);
            if (is_wp_error($page) || get_post_status($page) !== 'private') {
                throw new \RuntimeException('Private page creation failed');
            }
            update_option('fh_review_page', $page, false);
        }
        $known = [];
        foreach (records('fh_faculty', ['draft','publish','future','trash','private','pending']) as $p) {
            $known[meta($p->ID, '_fh_review_id', '')] = true;
        }
        foreach ($job['rows'] as $rank => $r) {
            if (isset($known[$r['key']])) {
                $skip++;
                continue;
            }
            $profile = clean_profile(['status' => 'review','photo' => $r['photo'],'qualification' => $r['qualification'],'interests' => $r['interests'],'email' => $r['email']]);
            $profile['status'] = 'review';
            $r['extracted'] = gmdate('c');
            $r['rank'] = $rank;
            $r['effective_verified'] = false;
            $r['accrues'] = false;
            $id = wp_insert_post(wp_slash(['post_type' => 'fh_faculty','post_status' => 'draft','post_title' => $r['name'],'post_name' => sanitize_title($r['name']),'meta_input' => ['_fh_profile' => $profile,'_fh_review' => $r,'_fh_review_id' => $r['key'],'_fh_review_batch' => $job['token']]]), true);
            if (is_wp_error($id)) {
                $errors++;
                continue;
            }
            foreach (['fh_department' => $r['departments'],'fh_designation' => array_filter([$r['designation']]),'fh_group' => array_filter([$r['leader'] ? 'Principal and HODs' : '',$r['collection']])] as $tax => $names) {
                $terms = [];
                foreach ($names as $name) {
                    $term = term_exists($name, $tax) ?: wp_insert_term($name, $tax);
                    if (is_wp_error($term)) {
                        $errors++;
                        continue;
                    }
                    $terms[] = (int)$term['term_id'];
                }
                if (is_wp_error(wp_set_object_terms($id, $terms, $tax))) {
                    $errors++;
                }
            }
            update_post_meta($id, '_fh_review_hash', review_hash($id));
            $n++;
        }
        if ($n) {
            update_option('fh_review_batch', $job['token'], false);
        }
        delete_transient($transient);
        audit('Draft import', ['batch' => $job['token'],'created' => $n,'skipped' => $skip,'errors' => $errors]);
    } catch (\Throwable $e) {
        $errors++;
    } finally {
        delete_option('fh_review_busy');
    }
    redirect('fh-review', "$n drafts created, $skip existing, $errors errors.");
});

add_action('template_redirect', static function () {
    $page = (int)get_option('fh_review_page');
    if (!$page || !is_page($page) || !get_post_meta($page, '_fh_review_page', true)) {
        return;
    }
    no_cache();
    header('X-Robots-Tag: noindex, nofollow, noarchive', true);
    if (!allowed() || get_post_status($page) !== 'private') {
        wp_die('Unavailable', '', ['response' => 404]);
    }
    // Elementor registers its body class filter at priority 10.
    add_action('template_redirect', static function () use ($page) {
        render_directory($page);
    }, 20);
}, -5);

function render_directory($page, $plan = [])
{
    if ($plan) { render_live_directory($page, $plan); }
    $public = !empty($plan);
    $subset = $public && $plan['main'] !== $page;
    $url = get_permalink($plan['main'] ?? $page);
    $single = absint($_GET['member'] ?? 0);
    if ($public) {
        $scope = $subset ? array_keys($plan['pages'][$page]) : $plan['ids'];
        $all = array_filter(records('fh_faculty', 'publish'), fn ($p) => in_array($p->ID, $scope, true) && is_public($p));
    } else {
        $all = array_filter(records('fh_faculty', ['draft','publish']), fn ($p) => review_eligible($p) || (is_public($p) && meta($p->ID, '_fh_review')));
    }
    $rank = fn ($p) => $subset ? $plan['pages'][$page][$p->ID] : meta($p->ID, '_fh_review')['rank'];
    usort($all, fn ($a,$b) => $rank($a) <=> $rank($b));
    $selected = $public ? ['photo','designation','department','qualification','interests','email'] : null;
    $members = [];
    $departments = [];
    $collections = [];
    foreach ($all as $post) {
        $id = $post->ID;
        if ($single && $id !== $single) {
            continue;
        }
        $d = public_data($post, 'detail', null, $selected, !$public);
        $d['url'] = add_query_arg('member', $id, $url);
        $r = meta($id, '_fh_review');
        foreach (($public ? [] : $r['balances']) as $k => $v) {
            if (field_permitted($id, $k) && empty($d[$k])) {
                $d[$k] = $v.' · date unverified';
            }
        }
        $d['groups'] = isset($d['department']) ? term_names($id, 'fh_department') : [];
        $d['collection'] = isset($d['department']) ? ($r['collection'] ?? '') : '';
        $d['lead'] = isset($d['designation']) && in_array('Principal and HODs', term_names($id, 'fh_group'), true);
        foreach ($d['groups'] as $dept) {
            $departments[$dept] = $dept;
        }
        if ($d['collection']) {
            $collections[$d['collection']] = $d['collection'];
        }
        $members[$id] = $d;
    }
    if ($single && !isset($members[$single])) {
        wp_die('Profile unavailable', '', ['response' => 404]);
    }
    natcasesort($departments);
    wp_enqueue_style('fh-review', plugins_url('assets/review.css', FACULTYHUB_FILE), [], VERSION);
    wp_enqueue_script('fh-review', plugins_url('assets/review.js', FACULTYHUB_FILE), [], VERSION, true);
    if (!wp_is_block_theme()) {
        get_header();
    } else {
        echo '<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1">';
        wp_head();
        echo '</head><body>';
        wp_body_open();
    }
    echo '<main class="fhr">';
    if (!$public) {
        echo '<div class="fhr-kicker">Administrator preview · Review records</div>';
    } elseif ($subset) {
        echo '<a href="'.esc_url($url).'">← All faculty</a>';
    }
    if ($single) {
        $d = $members[$single];
        echo '<a href="'.esc_url($url).'">← Faculty directory</a><div class="fhr-profile">';
        review_photo($single, $d);
        echo '<h1>'.esc_html($d['name']).'</h1>';
        foreach ($d as $key => $value) {
            if (isset(fields()[$key]) && $key !== 'photo') {
                echo field_html($key, $value);
            }
        }
        if (!$public) {
            echo '<p><a href="'.esc_url(get_edit_post_link($single)).'">Review faculty record</a></p>';
        }
        echo '</div>';
    } else {
        echo '<h1>'.esc_html($subset ? get_the_title($page) : 'Faculty directory').'</h1><div class="fhr-tools"><label>Search faculty<input type="search" placeholder="Name, subject or qualification" id="fhr-search"></label><label>Department<select id="fhr-dept"><option value="">All departments</option>';
        foreach ($departments as $dept) {
            echo '<option>'.esc_html($dept).'</option>';
        }
        echo '</select></label><label'.($subset ? ' hidden' : '').'>View<select id="fhr-view"><option value="">All faculty</option><option value="lead">Principal and HODs</option>';
        foreach ($collections as $c) {
            echo '<option value="'.esc_attr($c).'">'.esc_html($c).'</option>';
        }
        echo '</select></label></div><p id="fhr-count" role="status">'.count($members).' profiles</p><div class="fhr-grid">';
        foreach ($members as $id => $d) {
            echo '<article class="fhr-card" data-collection="'.esc_attr($d['collection']).'" data-depts="'.esc_attr(wp_json_encode($d['groups'])).'" data-lead="'.(int)$d['lead'].'" data-search="'.esc_attr(search_text($d)).'">';
            review_photo($id, $d);
            echo '<div class="fhr-summary"><h2>'.esc_html($d['name']).'</h2><div class="fhr-role">'.esc_html($d['designation'] ?? '').'</div><p>'.esc_html($d['department'] ?? '').'</p></div>';
            if (isset($d['qualification'])) {
                echo '<p class="fhr-qual">'.esc_html($d['qualification']).'</p>';
            }
            echo '<div class="fhr-links"><a href="'.esc_url($d['url']).'">View profile</a><button type="button" data-open="fhr-'.$id.'">Quick view</button></div>';
            echo '<dialog id="fhr-'.$id.'" aria-label="'.esc_attr($d['name']).'"><button type="button" class="fhr-close" autofocus>Close</button>';
            review_photo($id, $d);
            echo '<h2>'.esc_html($d['name']).'</h2>';
            foreach (['designation','department','qualification','interests','teaching','industry','total','links','email'] as $k) {
                if (isset($d[$k])) {
                    echo field_html($k, $d[$k]);
                }
            }
            echo '<p><a href="'.esc_url($d['url']).'">View full profile →</a></p></dialog></article>';
        }
        echo '</div>';
    }
    echo '</main>';
    if (!wp_is_block_theme()) {
        get_footer();
    } else {
        wp_footer();
        echo '</body></html>';
    }
    exit;
}
function review_photo($id, $d)
{
    if (isset($d['photo'])) {
        echo wp_get_attachment_image(meta($id, '_fh_profile')['photo'], 'medium', false, ['class' => 'fhr-photo','alt' => $d['name'],'loading' => 'lazy','sizes' => '100px']);
    }
}

add_action('add_meta_boxes_fh_faculty', static function ($post) {
    if (!allowed() || !meta($post->ID, '_fh_review')) {
        return;
    }
    add_meta_box('fh_sources', 'Migration evidence', static function ($post) {
        guard();
        $r = meta($post->ID, '_fh_review');
        echo '<p>Captured '.esc_html($r['extracted']).' UTC. Employment and effective dates require verification. Literal opening balances stay fixed and are excluded from calculated totals until verified. Enter confirmed dates or balances in the editor after checking the sources.</p>';
        echo '<p><strong>'.esc_html(implode(' · ',$r['flags'])).'</strong></p>';
        foreach ($r['sources'] as $s) {
            echo '<details><summary>'.esc_html(get_the_title($s['page']).' · position '.$s['order']).'</summary><dl>';
            foreach ($s as $key => $value) {
                if ($value !== '') {
                    echo '<dt><strong>'.esc_html(ucfirst($key)).'</strong></dt><dd>'.esc_html($value).'</dd>';
                }
            }
            echo '</dl></details>';
        }
    }, 'fh_faculty', 'normal', 'high');
});

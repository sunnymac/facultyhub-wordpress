<?php

namespace FacultyHub;

if (!defined('ABSPATH')) {
    exit;
}
function admin_menu()
{
    add_menu_page('FacultyHub', 'FacultyHub', 'manage_options', 'facultyhub', __NAMESPACE__.'\\admin_page', 'dashicons-welcome-learn-more', 26);
    foreach (['fh-controls' => 'Visibility Manager','fh-design' => 'Design Studio','fh-order' => 'Ordering & ranks','fh-custom' => 'Custom fields','fh-bulk' => 'Bulk management','fh-research' => 'Metadata import','fh-reports' => 'Reports & data','fh-demo' => 'Demo & help','fh-audit' => 'Activity history'] as $slug => $title) {
        add_submenu_page('facultyhub', $title, $title, 'manage_options', $slug, __NAMESPACE__.'\\admin_page');
    }
    foreach (['fh_department' => 'Departments','fh_designation' => 'Designations','fh_group' => 'Groups'] as $tax => $label) {
        add_submenu_page('facultyhub', $label, $label, 'manage_options', 'edit-tags.php?taxonomy='.$tax.'&post_type=fh_faculty');
    }
}
function admin_assets($hook)
{
    $screen = get_current_screen();
    if (!$screen || (!str_contains($screen->id, 'facultyhub') && !str_starts_with($screen->id, 'fh-') && !in_array($screen->post_type, ['fh_faculty','fh_work'], true))) {
        return;
    }
    wp_enqueue_style('fh-admin', plugins_url('assets/admin.css', FACULTYHUB_FILE), [], VERSION);
    wp_enqueue_script('fh-admin', plugins_url('assets/admin.js', FACULTYHUB_FILE), ['jquery'], VERSION, true);
    wp_enqueue_media();
    if ($screen->id === 'fh-design' || str_contains($screen->id, 'fh-design')) {
        wp_enqueue_style('fh-admin-preview', plugins_url('assets/public.css', FACULTYHUB_FILE), [], VERSION);
        wp_enqueue_style('fh-review-preview', plugins_url('assets/review.css', FACULTYHUB_FILE), [], VERSION);
        wp_enqueue_style('fh-directory-design-preview', plugins_url('assets/directory-design.css', FACULTYHUB_FILE), [], VERSION);
    }
}
function h($s)
{
    echo esc_html((string)$s);
}
function field($name, $label, $value = '', $type = 'text', $attrs = '')
{
    echo '<label class="fh-admin-field"><span>'.esc_html($label).'</span>';
    if ($type === 'textarea') {
        echo '<textarea name="'.esc_attr($name).'" rows="3">'.esc_textarea((string)$value).'</textarea>';
    } else {
        echo '<input type="'.esc_attr($type).'" name="'.esc_attr($name).'" value="'.esc_attr((string)$value).'" '.$attrs.'>';
    }
    echo '</label>';
}
function dropdown($name, $label, $value, $options)
{
    echo '<label class="fh-admin-field"><span>'.esc_html($label).'</span><select name="'.esc_attr($name).'">';
    foreach ($options as $k => $v) {
        echo '<option value="'.esc_attr($k).'" '.selected((string)$value, (string)$k, false).'>'.esc_html($v).'</option>';
    }
    echo '</select></label>';
}
function tick($name, $label, $checked = false, $value = '1')
{
    echo '<label class="fh-check"><input type="checkbox" name="'.esc_attr($name).'" value="'.esc_attr($value).'" '.checked($checked, true, false).'> '.esc_html($label).'</label>';
}
function open_form($op, $page)
{
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'" enctype="multipart/form-data" class="fh-admin-form"><input type="hidden" name="action" value="fh_action"><input type="hidden" name="op" value="'.esc_attr($op).'"><input type="hidden" name="return" value="'.esc_attr($page).'">';
    wp_nonce_field('fh_action');
}
function close_form($text = 'Save changes')
{
    echo '<input type="hidden" name="complete" value="1">';
    submit_button($text);
    echo '</form>';
}
function section($title, $desc = '')
{
    echo '<section class="fh-panel"><h2>'.esc_html($title).'</h2>';
    if ($desc) {
        echo '<p class="description">'.esc_html($desc).'</p>';
    }
}
function end_section()
{
    echo '</section>';
}
function field_checks($name, $selected)
{
    echo '<div class="fh-check-grid">';
    foreach (fields() as $k => $v) {
        tick($name.'[]', $v, in_array($k, $selected, true), $k);
    }
    echo '</div>';
}
function scope_options()
{
    $out = ['all' => 'All faculty'];
    foreach (['department' => 'fh_department','group' => 'fh_group'] as $k => $tax) {
        foreach (terms($tax) as $t) {
            $out[$k.':'.$t->term_id] = ucfirst($k).': '.$t->name;
        }
    }
    return $out;
}
function faculty_checks($name, $selected = [])
{
    echo '<div class="fh-check-grid fh-scroll">';
    foreach (records('fh_faculty') as $f) {
        tick($name.'[]', $f->post_title, in_array($f->ID, $selected, true), (string)$f->ID);
    }
    echo '</div>';
}
function add_boxes()
{
    add_meta_box('fh_faculty_data', 'FacultyHub profile details', __NAMESPACE__.'\\faculty_box', 'fh_faculty', 'normal', 'high');
    add_meta_box('fh_work_data', 'Research metadata & faculty associations', __NAMESPACE__.'\\work_box', 'fh_work', 'normal', 'high');
}
function repeat_table($kind, $rows, $columns)
{
    echo '<div class="fh-repeat" data-kind="'.esc_attr($kind).'"><div class="fh-repeat-rows">';
    $i = 0;
    foreach ($rows as $r) {
        repeat_row($kind, (string)$i++, $r, $columns);
    }
    echo '</div><template>';
    repeat_row($kind, '__INDEX__', [], $columns);
    echo '</template><button type="button" class="button fh-add-row">Add entry</button></div>';
}
function repeat_row($kind, $index, $r, $columns)
{
    echo '<div class="fh-repeat-row">';
    foreach ($columns as $k => $def) {
        [$label,$type] = $def;
        $name = 'fh_'.$kind.'['.$index.']['.$k.']';
        $v = $r[$k] ?? '';
        if ($type === 'category') {
            dropdown($name, $label, $v, array_combine(categories(), array_map('ucfirst', categories())));
        } elseif ($type === 'bool') {
            tick($name, $label, (bool)$v);
        } else {
            field($name, $label, $v, $type);
        }
    }
    echo '<button type="button" class="button fh-remove-row">Remove entry</button></div>';
}
function faculty_box($post)
{
    $id = $post->ID;
    $p = meta($id, '_fh_profile');
    wp_nonce_field('fh_save_'.$id, 'fh_nonce');
    echo '<div class="fh-admin"><p>Enter the faculty name in the title above. Use the department, designation and group boxes to assign memberships. Publish only approved information.</p>';
    section('Identity & contact');
    dropdown('fh_profile[status]', 'Employment status', $p['status'] ?? 'active', ['review' => 'Under review','active' => 'Active','visiting' => 'Visiting','leave' => 'On leave','former' => 'Former','retired' => 'Retired','archived' => 'Archived']);
    echo '<div class="fh-photo-control">';
    field('fh_profile[photo]', 'Photo attachment ID', $p['photo'] ?? 0, 'number');
    echo '<button type="button" class="button fh-media">Choose photograph</button><div class="fh-photo-preview">';
    if (!empty($p['photo'])) {
        echo wp_get_attachment_image($p['photo'], 'thumbnail');
    }
    echo '</div></div><div class="fh-form-grid">';
    foreach (basic_fields() as $k => $label) {
        switch ($k) {
            case 'joining':
            case 'leaving':
                $type = 'date';
                break;
            case 'email':
                $type = 'email';
                break;
            case 'bio':
            case 'subjects':
            case 'interests':
            case 'responsibilities':
                $type = 'textarea';
                break;
            default:
                $type = 'text';
                break;
        }
        field('fh_profile['.$k.']', $label, $p[$k] ?? '', $type);
    }
    echo '</div><p class="description">Employee ID, joining and relieving dates are not public fields. Only upload public-approved photos and CVs; Media Library URLs are not private storage.</p>';
    end_section();
    section('Qualifications');
    repeat_table('qualification', meta($id, '_fh_qualification'), ['degree' => ['Degree','text'],'institution' => ['University / institution','text'],'specialization' => ['Specialization','text'],'year' => ['Year','number']]);
    end_section();
    section('Experience periods', 'End date is exclusive. Blank end means ongoing. Do not duplicate an opening balance with the same historical periods.');
    repeat_table('period', meta($id, '_fh_period'), ['category' => ['Category','category'],'start' => ['Start date','date'],'end' => ['End date (exclusive)','date'],'employer' => ['Employer','text']]);
    end_section();
    section('Opening balances', 'For historical experience with unknown dates. Accruing balances increase from the recorded effective date. Approximate totals are marked.');
    repeat_table('balance', meta($id, '_fh_balance'), ['category' => ['Category','category'],'asof' => ['As of date','date'],'years' => ['Years','number'],'months' => ['Months','number'],'days' => ['Days','number'],'accrues' => ['Continues increasing','bool']]);
    end_section();
    directory_profile_controls($id);
    section('Other academic records', 'Use record type for patents, projects, grants, awards, FDPs, certifications, guidance, datasets and more. All entries in this section share one visibility switch.');
    repeat_table('academic', meta($id, '_fh_academic'), ['kind' => ['Record type','text'],'title' => ['Title','text'],'year' => ['Year','number'],'detail' => ['Details','textarea'],'url' => ['Public link','url']]);
    end_section();
    section('Custom fields');
    $c = meta($id, '_fh_custom');
    foreach (config()['custom'] as $k => $d) {
        if ($d['type'] === 'boolean') {
            tick('fh_custom['.$k.']', $d['label'], ($c[$k] ?? '') === 'Yes');
        } elseif ($d['type'] === 'choice') {
            dropdown('fh_custom['.$k.']', $d['label'], $c[$k] ?? '', ['' => 'Choose'] + array_combine($d['choices'], $d['choices']));
        } elseif ($d['type'] === 'multi') {
            echo '<fieldset><legend>'.esc_html($d['label']).'</legend>';
            foreach ($d['choices'] as $choice) {
                tick('fh_custom['.$k.'][]', $choice, in_array($choice, explode("\n", $c[$k] ?? ''), true), $choice);
            }
            echo '</fieldset>';
        } else {
            field('fh_custom['.$k.']', $d['label'], $c[$k] ?? '', in_array($d['type'], ['number','date','url','textarea','email'], true) ? $d['type'] : 'text');
        }
    }
    end_section();
    section('Individual privacy exceptions', 'Only check fields that should be hidden for this faculty member. An unchecked field follows the global and department rules.');
    echo '<p><a class="button" href="'.esc_url(admin_link('fh-controls',['faculty'=>$id])).'">Inspect saved visibility for this profile</a></p>';
    field_checks('fh_hidden', meta($id, '_fh_hidden'));
    echo '<input type="hidden" name="fh_complete" value="1">';
    end_section();
    echo '</div>';
}
function work_box($post)
{
    $v = meta($post->ID, '_fh_work');
    wp_nonce_field('fh_save_'.$post->ID, 'fh_nonce');
    echo '<div class="fh-admin"><p>Approve reviewed research metadata and associate this record with all relevant faculty. One DOI should have one canonical record.</p><div class="fh-form-grid">';
    foreach (work_fields() as $k => $label) {
        field('fh_work['.$k.']', $label, $v[$k] ?? '');
    }
    echo '</div>';
    tick('fh_work[approved]', 'Approved for public display', !empty($v['approved']));
    echo '<h3>Faculty associations</h3>';
    faculty_checks('fh_work_faculty', $v['faculty'] ?? []);
    echo '<input type="hidden" name="fh_complete" value="1">';
    if (get_transient('fh_dup_'.get_current_user_id())) {
        delete_transient('fh_dup_'.get_current_user_id());
        echo '<p class="notice notice-warning">Duplicate DOI detected. This record is not approved; use the existing canonical work instead.</p>';
    }
    echo '</div>';
}
function admin_page()
{
    guard();
    $page = sanitize_key($_GET['page'] ?? 'facultyhub');
    $cfg = config();
    echo '<div class="wrap fh-admin"><h1>FacultyHub <span class="fh-version">0.9.7 beta · Visual Template Library</span></h1>';
    if (isset($_GET['fh_notice'])) {
        echo '<div class="notice notice-info is-dismissible"><p>'.esc_html(txt(wp_unslash($_GET['fh_notice']))).'</p></div>';
    }
    switch ($page) {
        case 'fh-controls':visibility_admin($cfg);
            break;
        case 'fh-design':
            if (empty($_GET['legacy']) && empty($_GET['preset'])) { directory_design_admin(); break; }
            echo '<p><a class="button button-primary" href="'.esc_url(admin_link('fh-design')).'">← Back to faculty display settings</a></p>';
            $key = sanitize_key($_GET['preset'] ?? 'standard');
            $p = ($cfg['presets'][$key] ?? []) + preset_defaults();
            section('Legacy saved design presets', 'Preserved for compatibility. These do not control the live mapped directory.');
            foreach ($cfg['presets'] as $slug => $preset) {
                echo '<a class="button" href="'.esc_url(admin_link($page, ['legacy'=>1,'preset' => $slug])).'">'.esc_html($preset['title']).'</a> ';
            }
            end_section();
            section('Preset editor');
            open_form('preset', $page);
            echo '<div class="fh-form-grid">';
            field('key', 'Preset key (new key saves a copy)', $key);
            field('title', 'Display name', $p['title']);
            dropdown('layout', 'Layout', $p['layout'], layouts());
            dropdown('format', 'Experience format', $p['format'], ['ym' => 'Years and months','years' => 'Completed years','detail' => 'Years months days','decimal' => 'Decimal','compact' => 'Compact','plus' => 'Years+']);
            dropdown('sort', 'Sort order', $p['sort'], ['name' => 'Name A–Z','name_desc' => 'Name Z–A','manual' => 'Manual scope order','designation' => 'Designation rank','experience' => 'Total experience','publications' => 'Publication count']);
            dropdown('shape', 'Photograph shape', $p['shape'], ['circle' => 'Circle','rounded' => 'Rounded','square' => 'Square']);
            dropdown('align', 'Alignment', $p['align'], ['left' => 'Left','center' => 'Center']);
            foreach (['desktop','tablet','mobile','radius','gap','padding','photo','font','mobile_font','tablet_font','border'] as $k) {
                field($k, ucfirst($k), $p[$k], 'number');
            }
            foreach (['accent','bg','ink'] as $k) {
                field($k, ucfirst($k).' color', $p[$k], 'color');
            }
            echo '</div>';
            dropdown('fit', 'Photo crop', $p['fit'], ['cover' => 'Fill','contain' => 'Fit']);
            tick('link', 'Full profile link', $p['link']);
            tick('shadow', 'Card shadow', $p['shadow']);
            tick('popup', 'Enable quick-view popup', $p['popup']);
            tick('search', 'Enable search', $p['search']);
            echo '<h3>Shortcode fields</h3><p>These choices apply only to this legacy preset, not the mapped faculty directory. Select and reorder the fields below.</p><div class="fh-design-order">';
            $legacyFields=fields(); foreach (array_unique(array_merge($p['fields'],array_keys($legacyFields))) as $k) {
                if (!isset($legacyFields[$k])) { continue; }
                echo '<div class="fh-order-row" draggable="true">'; tick('fields[]',$legacyFields[$k],in_array($k,$p['fields'],true),$k);
                echo '<span><button type="button" class="button fh-up" aria-label="Move '.esc_attr($legacyFields[$k]).' up">↑</button> <button type="button" class="button fh-down" aria-label="Move '.esc_attr($legacyFields[$k]).' down">↓</button></span></div>';
            }
            echo '</div><label>Preview width <select id="fh-width"><option value="1200">Desktop</option><option value="768">Tablet</option><option value="375">Mobile</option></select></label> <label><input type="checkbox" name="empty_preview"> Empty results</label><div style="overflow:auto"><iframe title="Directory preview" sandbox="" id="fh-design-preview" style="height:450px;width:1200px;border:1px solid #ddd"></iframe></div>';
            close_form('Save preset');
            echo '<p>Shortcode: <code>'.esc_html('[facultyhub preset="'.$key.'"]').'</code></p>';
            end_section();
            break;
        case 'fh-order':section('Manual scope ordering', 'Independent order per department, group or all faculty. Drag rows or use the arrow buttons.');
            $scope = txt($_GET['scope'] ?? 'all');
            if (!isset(scope_options()[$scope])) {
                $scope = 'all';
            }
            echo '<form method="get"><input type="hidden" name="page" value="fh-order">';
            dropdown('scope', 'Scope', $scope, scope_options());
            submit_button('Load scope', 'secondary', 'submit', false);
            echo '</form>';
            open_form('order', $page);
            echo '<input type="hidden" name="scope" value="'.esc_attr($scope).'">';
            $fs = records('fh_faculty');
            if ($scope !== 'all') {
                [$kind,$term] = explode(':', $scope);
                $fs = array_filter($fs, fn ($f) => in_array((int)$term, term_ids($f->ID, $kind === 'department' ? 'fh_department' : 'fh_group'), true));
            }
            $rank = array_flip($cfg['orders'][$scope] ?? []);
            usort($fs, fn ($a, $b) => ($rank[$a->ID] ?? 9999) <=> ($rank[$b->ID] ?? 9999));
            echo '<div class="fh-order-list">';
            foreach ($fs as $f) {
                echo '<div class="fh-order-row" draggable="true"><input type="hidden" name="order[]" value="'.(int)$f->ID.'"><span>'.esc_html($f->post_title).'</span><button type="button" class="button fh-up" aria-label="Move up">↑</button><button type="button" class="button fh-down" aria-label="Move down">↓</button></div>';
            }
            echo '</div>';
            close_form('Save order');
            end_section();
            section('Designation ranks', 'Smaller numbers appear first when designation sorting is selected.');
            open_form('ranks', $page);
            foreach (terms('fh_designation') as $t) {
                field('rank['.$t->term_id.']', $t->name, $cfg['ranks'][$t->term_id] ?? 100, 'number');
            }
            close_form();
            end_section();
            break;
        case 'fh-custom':section('Custom field builder', 'Fields are private unless explicitly enabled. Existing values are retained when a definition changes.');
            open_form('custom', $page);
            field('key', 'Stable field key (letters, numbers, underscores)');
            field('label', 'Label');
            dropdown('type', 'Type', 'text', ['text' => 'Text','textarea' => 'Long text','number' => 'Number','date' => 'Date','boolean' => 'Yes/No','url' => 'URL','email' => 'Email','choice' => 'Single choice','multi' => 'Multiple choices']);
            field('choices', 'Choice values, one per line', '', 'textarea');
            field('departments', 'Restrict to department IDs (comma separated, blank for all)');
            tick('public', 'Allow public display (still subject to visibility rules)');
            close_form('Add / update definition');
            echo '<table class="widefat striped"><thead><tr><th>Key</th><th>Label</th><th>Type</th><th>Public permitted</th></tr></thead><tbody>';
            foreach ($cfg['custom'] as $k => $d) {
                echo '<tr><td>'.esc_html($k).'</td><td>'.esc_html($d['label']).'</td><td>'.esc_html($d['type']).'</td><td>'.(!empty($d['public']) ? 'Yes' : 'No').'</td></tr>';
            }
            echo '</tbody></table>';
            end_section();
            break;
        case 'fh-bulk':section('Bulk changes', 'Select records and preview before applying. Undo restores only fields still matching the applied values.');
            open_form('bulk_preview', $page);
            echo '<input type="search" class="fh-filter" placeholder="Filter names" aria-label="Filter faculty"> <button type="button" class="button fh-select">Select matching</button>';
            faculty_checks('faculty');
            dropdown('kind', 'Operation', 'status', ['status' => 'Employment status','department' => 'Replace department memberships','designation' => 'Replace designation memberships','group' => 'Replace group memberships','responsibilities' => 'Set responsibilities','hide' => 'Hide one field on selected profiles','show' => 'Remove individual hide (global rules still apply)']);
            field('value', 'Value (status key, term ID or field key)');
            echo '<p>Status keys: active, visiting, leave, former, retired, archived. Term IDs are shown below.</p><p>';
            foreach (['fh_department','fh_designation','fh_group'] as $tax) {
                foreach (terms($tax) as $t) {
                    echo esc_html($t->name.': '.$t->term_id).' · ';
                }
            }
            echo '</p>';
            close_form('Preview bulk change');
            $job = get_transient('fh_bulk_'.get_current_user_id());
            if ($job) {
                echo '<h3>Pending preview</h3><p>'.esc_html($job['kind'].' → '.$job['value'].' · '.count($job['items']).' records').'</p><ul>';
                foreach ($job['items'] as $i => $row) {
                    echo '<li>'.esc_html(get_the_title($i).' : '.wp_json_encode($row['before']).' → '.wp_json_encode($row['after'])).'</li>';
                }
                echo '</ul>';
                open_form('bulk_apply', $page);
                echo '<input type="hidden" name="token" value="'.esc_attr($job['token']).'">';
                close_form('Confirm apply');
            }
            $last = get_option('fh_last_bulk', []);
            if ($last) {
                open_form('bulk_undo', $page);
                field('token', '', $last['token'] ?? $last['at'], 'hidden');
                echo '<p>Last bulk operation: '.esc_html($last['at'].' • '.$last['kind'].' • '.count($last['items']).' records').'</p>';
                close_form('Undo last bulk operation');
            }
            end_section();
            break;
        case 'fh-research':section('Crossref / DataCite / ORCID import', 'Imports create unapproved drafts. Existing DOI records are not overwritten or linked without review. Public ORCID access may depend on provider policy.');
            open_form('research', $page);
            dropdown('provider', 'Provider', 'crossref', ['datacite' => 'DataCite DOI','crossref' => 'Crossref DOI','orcid' => 'ORCID works']);
            field('identifier', 'DOI or ORCID');
            $opts = [0 => 'No association'];
            foreach (records('fh_faculty') as $f) {
                $opts[$f->ID] = $f->post_title;
            }
            dropdown('faculty', 'Associate drafts with faculty', 0, $opts);
            close_form('Fetch metadata into drafts');
            echo '<p><a href="'.esc_url(admin_url('edit.php?post_type=fh_work')).'">Review research records</a></p>';
            end_section();
            break;
        case 'fh-reports':reports_page();
            break;
        case 'fh-demo':section('Demo data', 'Creates clearly labelled fictional drafts and sample active profiles only after your explicit action. Use on staging.');
            open_form('demo', $page);
            close_form('Create sample data');
            open_form('demo_remove', $page);
            close_form('Move demo records to trash');
            end_section();
            section('Usage & documentation');
            echo '<p>Use <code>[facultyhub]</code> or <code>[facultyhub department="your-slug" preset="standard"]</code> in an Elementor Shortcode widget or WordPress page. Select FacultyHub Directory in Elementor if available. All documentation is included in the source ZIP under docs/.</p>';
            end_section();
            break;
        case 'fh-audit':section('Activity history', 'Most recent 100 plugin-recorded events. Does not capture every native WordPress change.');
            echo '<table class="widefat striped"><thead><tr><th>UTC timestamp</th><th>User ID</th><th>Action</th><th>Details</th></tr></thead><tbody>';
            foreach (get_option('fh_audit', []) as $r) {
                echo '<tr><td>'.esc_html($r['at']).'</td><td>'.(int)$r['actor'].'</td><td>'.esc_html($r['action']).'</td><td>'.esc_html(wp_json_encode($r['data'])).'</td></tr>';
            }
            echo '</tbody></table>';
            end_section();
            break;
        default:echo '<p>Centralized academic profiles · Administrator-only management · Beta for staging evaluation.</p><div class="fh-metrics">';
            $all = records('fh_faculty');
            foreach (['Faculty records' => count($all),'Public faculty' => count(array_filter($all, __NAMESPACE__.'\\is_public')),'Departments' => count(terms('fh_department')),'Research records' => count(records('fh_work'))] as $label => $n) {
                echo '<div><strong>'.(int)$n.'</strong><span>'.esc_html($label).'</span></div>';
            }
            echo '</div>';
            section('Quick start');
            foreach (['post-new.php?post_type=fh_faculty' => 'Add faculty','edit.php?post_type=fh_faculty' => 'Manage faculty','admin.php?page=fh-design' => 'Design Studio','admin.php?page=fh-controls' => 'Visibility Manager','admin.php?page=fh-demo' => 'Demo data & help'] as $u => $label) {
                echo '<a class="button button-primary" href="'.esc_url(admin_url($u)).'">'.esc_html($label).'</a> ';
            }
            echo '<p>Use Migration review for the restricted directory. Public shortcodes and endpoints are disabled in this build.</p>';
            end_section();
    }
    echo '</div>';
}
add_action('wp_ajax_fh_preview', static function () {
    guard();
    check_ajax_referer('fh_action', '_wpnonce');
    $p = clean_preset(wp_unslash($_POST));
    $cfg = config();
    $all = input('empty_preview') ? [] : array_slice(select_faculty([], $p, $cfg), 0, 6);
    wp_send_json_success(directory_html($all, $p, $cfg));
});

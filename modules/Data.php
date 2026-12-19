<?php

namespace FacultyHub;

if (!defined('ABSPATH')) {
    exit;
}
function bulk_value($id, $kind)
{
    switch ($kind) {
        case 'responsibilities':
            return meta($id, '_fh_profile')['responsibilities'] ?? '';
        case 'group':
            return term_ids($id, 'fh_group');
        case 'status':
            return meta($id, '_fh_profile')['status'] ?? 'active';
        case 'department':
            return term_ids($id, 'fh_department');
        case 'designation':
            return term_ids($id, 'fh_designation');
        default:
            return meta($id, '_fh_hidden');
    }
}
function bulk_write($id, $kind, $v)
{
    if (get_post_type($id) !== 'fh_faculty') {
        return false;
    }
    if (in_array($kind, ['status','responsibilities'], true)) {
        $p = meta($id, '_fh_profile');
        $p[$kind] = $v;
        update_post_meta($id, '_fh_profile', $p);
    } elseif (in_array($kind, ['department','designation','group'])) {
        foreach ($v as $t) {
            if (!term_exists((int)$t, 'fh_'.$kind)) {
                return false;
            }
        }
        return !is_wp_error(wp_set_object_terms($id, array_map('intval', $v), 'fh_'.$kind));
    } else {
        update_post_meta($id, '_fh_hidden', $v);
    }
    return true;
}
function admin_action()
{
    guard();
    check_admin_referer('fh_action');
    $op = sanitize_key(input('op'));
    $page = sanitize_key(input('return', 'facultyhub'));
    $cfg = config();
    $notice = 'Saved.';
    switch ($op) {
        case 'visibility_matrix':
            if (!input('complete')) { wp_die('Incomplete visibility form.'); }
            $scope=txt(input('scope'));
            if ($scope!=='' && (!str_starts_with($scope,'department:') || !isset(scope_options()[$scope]))) { wp_die('Invalid department.'); }
            if ($scope==='') { wp_die('Edit global permissions in Design Studio.'); }
            $global=[]; foreach (fields() as $field=>$label) { $global[$field]=in_array($field,$cfg['hidden'],true)?'hide':'allow'; }
            $result=visibility_matrix_apply($cfg,$scope,$global,input('department',[]),input('matrix_token'),input('confirm_allow')==='1');
            if (isset($result['error'])) {
                wp_die(esc_html($result['error']), 'Visibility not saved', ['response'=>400,'back_link'=>true]);
            }
            if ($result['config']!==$cfg) {
                set_config($result['config']);
                audit('visibility matrix updated',['scope'=>$scope?:'global','previous_global'=>$cfg['hidden'],'previous_department'=>$cfg['scopes'][$scope]??[]]);
                $plan=get_option('fh_directory',[]); if (!empty($plan['pages'])) { purge_directory($plan); }
            }
            wp_safe_redirect(admin_link('fh-controls',['scope'=>$scope,'faculty'=>absint(input('faculty',0)),'fh_notice'=>'Visibility settings saved. Check the saved faculty diagnostic below.']));
            exit;
        case 'visibility':if (!input('complete')) {
            wp_die('Incomplete visibility form.');
        }
            $cfg['hidden'] = array_values(array_intersect(keys(input('hidden', [])), array_keys(fields())));
            set_config($cfg);
            audit('global visibility updated');
            break;
        case 'scope':if (!input('complete')) {
            wp_die('Incomplete visibility form.');
        }
            $s = txt(input('scope'));
            if (!str_starts_with($s, 'department:') || !isset(scope_options()[$s])) {
                wp_die('Invalid department');
            }
            $cfg['scopes'][$s] = array_values(array_intersect(keys(input('hidden', [])), array_keys(fields())));
            set_config($cfg);
            audit('department visibility updated', ['scope' => $s]);
            break;
        case 'directory_design':directory_design_save();
            break;
        case 'preset':$k = sanitize_key(input('key'));
            if (!$k) {
                wp_die('Preset key required');
            }
            $cfg['presets'][$k] = clean_preset(wp_unslash($_POST));
            set_config($cfg);
            audit('preset saved', ['preset' => $k]);
            wp_safe_redirect(admin_link($page, ['preset' => $k,'fh_notice' => 'Preset saved.']));
            exit;
        case 'order':$s = txt(input('scope'));
            if (!isset(scope_options()[$s])) {
                wp_die('Invalid scope');
            }
            $cfg['orders'][$s] = array_values(array_filter(ids(input('order', [])), fn ($i) => get_post_type($i) === 'fh_faculty'));
            set_config($cfg);
            audit('order saved', ['scope' => $s]);
            wp_safe_redirect(admin_link($page, ['scope' => $s,'fh_notice' => 'Order saved.']));
            exit;
        case 'ranks':foreach ((array)input('rank', []) as $i => $r) {
            if (term_exists((int)$i, 'fh_designation')) {
                $cfg['ranks'][(int)$i] = min(99999, absint($r));
            }
        }
            set_config($cfg);
            audit('ranks updated');
            break;
        case 'custom':$k = sanitize_key(input('key'));
            $label = txt(input('label'));
            $type = txt(input('type'));
            if (!$k || !$label || !in_array($type, ['text','textarea','number','date','boolean','url','email','choice','multi'], true)) {
                wp_die('Invalid field definition');
            }
            if (isset($cfg['custom'][$k]) && $cfg['custom'][$k]['type'] !== $type) {
                wp_die('Field type is immutable; use a new key to change type.');
            }
            $choices = array_values(array_unique(array_filter(array_map(__NAMESPACE__.'\\txt', explode("\n", area(input('choices')))), 'strlen')));
            if (in_array($type, ['choice','multi'], true) && !$choices) {
                wp_die('Enter choices.');
            }
            $scope = txt(input('departments'));
            $deps = $scope === '' ? [] : ids(explode(',', $scope));
            if ($scope !== '' && (!$deps || !preg_match('/^\d+(?:,\s*\d+)*$/D', $scope))) {
                wp_die('Invalid department list');
            }
            foreach ($deps as $dep) {
                if (!term_exists($dep, 'fh_department')) {
                    wp_die('Unknown department');
                }
            }
            $cfg['custom'][$k] = ['departments' => $deps,'choices' => $choices,'label' => $label,'type' => $type,'public' => !empty(input('public'))];
            set_config($cfg);
            audit('custom field saved', ['key' => $k]);
            break;
        case 'bulk_preview':$kind = txt(input('kind'));
            $value = txt(input('value'));
            if (!in_array($kind, ['status','department','designation','group','responsibilities','hide','show'], true)) {
                wp_die('Invalid operation');
            }
            if ($kind === 'status' && !in_array($value, ['active','visiting','leave','former','retired','archived'], true)) {
                wp_die('Invalid status');
            }
            if (in_array($kind, ['department','designation','group']) && !term_exists((int)$value, 'fh_'.$kind)) {
                wp_die('Invalid term');
            }
            if (in_array($kind, ['hide','show']) && !isset(fields()[$value])) {
                wp_die('Invalid field');
            }
            $items = [];
            foreach (ids(input('faculty', [])) as $id) {
                if (get_post_type($id) !== 'fh_faculty') {
                    continue;
                }
                $b = bulk_value($id, $kind);
                switch ($kind) {
                    case 'status':
                    case 'responsibilities':
                        $a = $value;
                        break;
                    case 'department':
                    case 'designation':
                    case 'group':
                        $a = [(int)$value];
                        break;
                    case 'hide':
                        $a = array_values(array_unique(array_merge($b, [$value])));
                        break;
                    case 'show':
                        $a = array_values(array_diff($b, [$value]));
                        break;
                }
                if ($a !== $b) {
                    $items[$id] = ['before' => $b,'after' => $a];
                }
            }
            set_transient('fh_bulk_'.get_current_user_id(), ['token' => wp_generate_uuid4(),'kind' => $kind,'value' => $value,'items' => $items], 900);
            $notice = 'Preview created. No records changed.';
            break;
        case 'bulk_apply':$job = get_transient('fh_bulk_'.get_current_user_id());
            if (!$job || !hash_equals($job['token'], txt(input('token')))) {
                wp_die('Preview expired.');
            }
            delete_transient('fh_bulk_'.get_current_user_id());
            $ok = [];
            $skip = 0;
            foreach ($job['items'] as $id => $r) {
                if (get_post_type($id) !== 'fh_faculty' || bulk_value($id, $job['kind']) !== $r['before'] || !bulk_write($id, $job['kind'], $r['after'])) {
                    $skip++;
                    continue;
                }
                $ok[$id] = $r;
            }
            if ($ok) {
                $last = get_option('fh_last_bulk', []);
                $stack = get_option('fh_bulk_stack', []);
                if ($last) {
                    array_unshift($stack, $last);
                }
                update_option('fh_bulk_stack', array_slice($stack, 0, 9), false);
                update_option('fh_last_bulk', ['token' => $job['token'],'actor' => get_current_user_id(),'at' => gmdate('c'),'kind' => $job['kind'],'items' => $ok], false);
            }
            audit('bulk applied', ['batch' => $job['token'],'count' => count($ok),'skipped' => $skip]);
            invalidate();
            $notice = count($ok).' changed; '.$skip.' skipped (conflict or error).';
            break;
        case 'bulk_undo':$job = get_option('fh_last_bulk', []);
            if (!$job || !hash_equals($job['token'] ?? $job['at'], txt(input('token')))) {
                wp_die('Batch changed. Reload and review.');
            }
            $ok = 0;
            $skip = 0;
            foreach ($job['items'] ?? [] as $id => $r) {
                if (get_post_type($id) !== 'fh_faculty' || bulk_value($id, $job['kind']) !== $r['after'] || !bulk_write($id, $job['kind'], $r['before'])) {
                    $skip++;
                    continue;
                }
                $ok++;
            }
            $stack = get_option('fh_bulk_stack', []);
            update_option('fh_last_bulk', array_shift($stack) ?? [], false);
            update_option('fh_bulk_stack', $stack, false);
            audit('bulk undone', ['batch' => $job['token'] ?? $job['at'],'count' => $ok,'skipped' => $skip]);
            invalidate();
            $notice = "$ok restored; $skip conflicts skipped.";
            break;
        case 'research':$f = absint(input('faculty'));
            if ($f && get_post_type($f) !== 'fh_faculty') {
                wp_die('Invalid faculty');
            }
            $v = txt(input('identifier'));
            switch (input('provider')) {
                case 'orcid':
                    $r = orcid_works($v);
                    break;
                case 'datacite':
                    $r = datacite($v);
                    break;
                default:
                    $r = crossref($v);
                    break;
            }
            if (is_wp_error($r)) {
                $notice = $r->get_error_message();
                break;
            }
            if (isset($r['title'])) {
                $r = [$r];
            }
            $counts = ['draft' => 0,'existing' => 0,'error' => 0];
            foreach ($r as $work) {
                [$s,$id] = stage_work($work, $f);
                $counts[$s]++;
            }
            audit('metadata import', $counts);
            $notice = $counts['draft'].' drafts; '.$counts['existing'].' existing DOI records; '.$counts['error'].' errors. Review in Research works.';
            break;
        case 'demo':demo_create();
            $notice = 'Demo records created. Review sample profiles.';
            break;
        case 'demo_remove':foreach (['fh_faculty','fh_work'] as $type) {
            foreach (records($type) as $p) {
                if (meta($p->ID, '_fh_demo', 0)) {
                    if ($type === 'fh_work' && array_filter(meta($p->ID, '_fh_work')['faculty'] ?? [], fn ($id) => !meta($id, '_fh_demo', 0))) {
                        continue;
                    }
                    wp_trash_post($p->ID);
                }
            }
        }
            audit('demo records trashed');
            invalidate();
            $notice = 'Marked demo records moved to trash. Shared taxonomy terms retained.';
            break;
        case 'xlsx':export_workbook();
            exit;
        case 'export':export_csv();
            exit;
        case 'import_preview':$notice = import_preview();
            break;
        case 'import_apply':$notice = import_apply();
            break;
        default:wp_die('Unsupported operation');
    }
    redirect($page, $notice);
}
function demo_create()
{
    foreach (records('fh_faculty') as $f) {
        if (meta($f->ID, '_fh_demo', 0)) {
            return;
        }
    }
    $depts = [];
    foreach (['Demo Computing','Demo Engineering'] as $label) {
        $t = term_exists($label, 'fh_department') ?: wp_insert_term($label, 'fh_department');
        if (!is_wp_error($t)) {
            $depts[] = (int)$t['term_id'];
        }
    }
    $d = term_exists('Demo Assistant Professor', 'fh_designation') ?: wp_insert_term('Demo Assistant Professor', 'fh_designation');
    for ($i = 1;$i <= 6;$i++) {
        $id = wp_insert_post(['post_type' => 'fh_faculty','post_status' => 'publish','post_title' => 'Demo Faculty '.$i], true);
        if (is_wp_error($id)) {
            continue;
        }
        update_post_meta($id, '_fh_demo', 1);
        update_post_meta($id, '_fh_profile', ['status' => 'active','qualification' => 'M.E., B.E.','bio' => 'Fictional demonstration profile. Not an actual faculty member.','interests' => 'Teaching and research','email' => '','joining' => '2020-01-01']);
        update_post_meta($id, '_fh_period', [['category' => 'teaching','start' => '2020-01-01','end' => '','employer' => 'Demo institution']]);
        if ($depts) {
            wp_set_object_terms($id, [$depts[($i - 1) % count($depts)]], 'fh_department');
        }
        if (!is_wp_error($d)) {
            wp_set_object_terms($id, [(int)$d['term_id']], 'fh_designation');
        }
    }
    $demo = array_values(array_filter(records('fh_faculty', 'publish'), fn ($f) => meta($f->ID, '_fh_demo', 0)));
    if (count($demo) >= 2) {
        $work = wp_insert_post(['post_type' => 'fh_work','post_title' => 'Demo • Fictional teaching laboratory study','post_status' => 'publish']);
        if ($work) {
            update_post_meta($work, '_fh_demo', 1);
            update_post_meta($work, '_fh_work', ['approved' => true,'type' => 'Demo','year' => '2026','faculty' => [$demo[0]->ID,$demo[1]->ID]]);
        }
    }
    audit('demo created');
    invalidate();
}
function report_date($value)
{
    $date = parse_date(txt($value));
    return $date && $date <= date_today() ? $date : date_today();
}
function report_rows($department = 0, $asof = null)
{
    $asof ??= date_today();
    $rows = [];
    foreach (records('fh_faculty') as $f) {
        if ($department && !in_array($department, term_ids($f->ID, 'fh_department'), true)) {
            continue;
        }
        $p = meta($f->ID, '_fh_profile');
        $kinds = [];
        foreach (meta($f->ID, '_fh_academic') as $entry) {
            $kind = strtolower(trim($entry['kind'] ?? '')) ?: 'other';
            $kinds[$kind] = ($kinds[$kind] ?? 0) + 1;
        }
        $summary = [];
        foreach ($kinds as $kind => $n) {
            $summary[] = $kind.' ('.$n.')';
        }
        $rows[] = ['as_of' => $asof->format('Y-m-d'),'history' => $asof < date_today() ? 'Unknown • current roster only' : 'Current','demo' => meta($f->ID, '_fh_demo', 0) ? 'Yes' : 'No','academic_now' => implode(', ', $summary),'id' => $f->ID,'name' => $f->post_title,'status' => $p['status'] ?? '','department' => implode('; ', term_names($f->ID, 'fh_department')),'designation' => implode('; ', term_names($f->ID, 'fh_designation')),'qualification' => $p['qualification'] ?? '','email' => $p['email'] ?? '','teaching_days' => faculty_exp($f->ID, 'teaching', $asof)['total_days'],'industry_days' => faculty_exp($f->ID, 'industry', $asof)['total_days'],'research_days' => faculty_exp($f->ID, 'research', $asof)['total_days'],'admin_days' => faculty_exp($f->ID, 'administrative', $asof)['total_days'],'institution_days' => faculty_exp($f->ID, 'institutional', $asof)['total_days'],'basis' => faculty_exp($f->ID, 'total', $asof)['estimated'] ? 'Estimated' : (faculty_exp($f->ID, 'total', $asof)['recorded'] ? 'Dated' : 'Unknown'),'total_days' => faculty_exp($f->ID, 'total', $asof)['total_days'],'publications' => count(public_works($f->ID))];
    }
    return $rows;
}
function reports_page()
{
    section('Current faculty reports', 'Administrator-only. Only experience uses the selected date. All memberships, statuses and publication counts are current. Unknown history cannot be reconstructed. Publication counts are approved public work associations; shared works appear once per associated person.');
    $dep = absint($_GET['department'] ?? 0);
    $opts = [0 => 'All departments'];
    foreach (terms('fh_department') as $t) {
        $opts[$t->term_id] = $t->name;
    }
    echo '<form method="get"><input type="hidden" name="page" value="fh-reports">';
    dropdown('department', 'Department', $dep, $opts);
    $asof = report_date($_GET['asof'] ?? '');
    field('asof', 'Experience as of', $asof->format('Y-m-d'), 'date');
    submit_button('Filter', 'secondary', 'submit', false);
    echo '</form>';
    $rows = report_rows($dep, $asof);
    $unique = [];
    foreach ($rows as $r) {
        $unique += public_works($r['id']);
    }
    echo '<p><strong>'.count($rows).' faculty records · '.count($unique).' unique approved works</strong></p><div style="overflow:auto"><table class="widefat striped"><thead><tr>';
    foreach (array_keys($rows[0] ?? ['name' => '']) as $k) {
        echo '<th>'.esc_html(str_replace('_', ' ', $k)).'</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr>';
        foreach ($r as $v) {
            echo '<td>'.esc_html((string)$v).'</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
    echo '<button type="button" class="button" onclick="window.print()">Print report / Save PDF</button>';
    foreach (['export' => 'CSV','xlsx' => 'Excel'] as $op => $label) {
        if ($op === 'xlsx' && !workbook_available()) {
            continue;
        }
        open_form($op, 'fh-reports');
        field('asof', '', $asof->format('Y-m-d'), 'hidden');
        echo '<input type="hidden" name="department" value="'.(int)$dep.'">';
        close_form('Download report '.$label);
    }
    end_section();
    section('Faculty CSV / XLSX import', 'Excel first sheet or UTF-8 CSV: external_key,name,department,designation,qualification,email. Creates drafts only. External key identifies imported records; existing keys are skipped, not overwritten. Maximum 500 rows / 2 MB.');
    open_form('import_preview', 'fh-reports');
    echo '<input type="file" name="csv" accept=".xlsx,.csv,text/csv" required>';
    close_form('Preview import');
    $job = get_transient('fh_import_'.get_current_user_id());
    if ($job) {
        echo '<p>'.count($job['rows']).' valid new rows; '.$job['skips'].' invalid or duplicate rows skipped.</p><ul>';
        foreach (array_slice($job['rows'], 0, 20) as $r) {
            echo '<li>'.esc_html($r['name'].' — '.$r['department']).'</li>';
        }
        echo '</ul>';
        open_form('import_apply', 'fh-reports');
        echo '<input type="hidden" name="token" value="'.esc_attr($job['token']).'">';
        close_form('Confirm draft import');
    }
    end_section();
}
function csv_safe($v)
{
    $s = (string)$v;
    return preg_match('/^(?:[\p{Z}\p{C}\s]*[=+@\-＝＋＠－]|[\t\r\n])/u', $s) ? "'".$s : $s;
}
function export_csv()
{
    nocache_headers();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="facultyhub-report.csv"');
    $out = fopen('php://output', 'w');
    $rows = report_rows(absint(input('department')), report_date(input('asof')));
    fputcsv($out, array_keys($rows[0] ?? ['id' => '','name' => '','status' => '','department' => '','designation' => '','qualification' => '','email' => '','teaching_days' => '','industry_days' => '','total_days' => '','publications' => '']), ',', '"', '');
    foreach ($rows as $r) {
        fputcsv($out, array_map(__NAMESPACE__.'\\csv_safe', $r), ',', '"', '');
    }
    fclose($out);
}
function existing_keys()
{
    $out = [];
    foreach (records('fh_faculty', ['publish','draft','private','pending','future','trash']) as $f) {
        $k = meta($f->ID, '_fh_external_key', '');
        if ($k !== '') {
            $out[$k] = 1;
        }
    }
    return $out;
}
function import_preview()
{
    delete_transient('fh_import_'.get_current_user_id());
    $f = $_FILES['csv'] ?? [];
    if (($f['error'] ?? 1) !== UPLOAD_ERR_OK || ($f['size'] ?? 0) > 2000000 || !is_uploaded_file($f['tmp_name'])) {
        return 'Invalid CSV upload.';
    }
    switch (strtolower(pathinfo($f['name'], PATHINFO_EXTENSION))) {
        case 'xlsx':
            $handle = workbook_csv($f['tmp_name']);
            break;
        case 'csv':
            $handle = fopen($f['tmp_name'], 'r');
            break;
        default:
            $handle = false;
            break;
    }
    if (!$handle) {
        return 'Invalid spreadsheet. Use the six template columns and plain cells. Excel requires ZIP and SimpleXML.';
    }
    $head = fgetcsv($handle, 0, ',', '"', '');
    if (!$head) {
        fclose($handle);
        return 'Empty CSV.';
    }
    $head[0] = preg_replace('/^\xEF\xBB\xBF/', '', $head[0]);
    $head = array_map('trim', $head);
    $expected = ['external_key','name','department','designation','qualification','email'];
    if ($head !== $expected) {
        fclose($handle);
        return 'Header must be: '.implode(',', $expected);
    }
    $seen = existing_keys();
    $rows = [];
    $skip = 0;
    $n = 0;
    while (($raw = fgetcsv($handle, 0, ',', '"', '')) !== false) {
        if (++$n > 500) {
            fclose($handle);
            return 'CSV exceeds 500 rows.';
        }
        if (count($raw) !== 6) {
            $skip++;
            continue;
        }
        $r = array_combine($expected, array_map(__NAMESPACE__.'\\txt', $raw));
        if (!$r['external_key'] || !$r['name'] || isset($seen[$r['external_key']]) || ($r['email'] && !is_email($r['email']))) {
            $skip++;
            continue;
        }
        $seen[$r['external_key']] = 1;
        $rows[] = $r;
    }
    fclose($handle);
    set_transient('fh_import_'.get_current_user_id(), ['token' => wp_generate_uuid4(),'rows' => $rows,'skips' => $skip], 900);
    return 'Preview ready. No faculty records changed.';
}
function import_apply()
{
    $job = get_transient('fh_import_'.get_current_user_id());
    if (!$job || !hash_equals($job['token'], txt(input('token')))) {
        return 'Preview expired.';
    }
    delete_transient('fh_import_'.get_current_user_id());
    $seen = existing_keys();
    $n = 0;
    $skip = 0;
    foreach ($job['rows'] as $r) {
        if (isset($seen[$r['external_key']])) {
            $skip++;
            continue;
        }
        $id = wp_insert_post(['post_type' => 'fh_faculty','post_title' => $r['name'],'post_status' => 'draft'], true);
        if (is_wp_error($id)) {
            $skip++;
            continue;
        }
        update_post_meta($id, '_fh_external_key', $r['external_key']);
        update_post_meta($id, '_fh_profile', ['status' => 'active','qualification' => $r['qualification'],'email' => $r['email']]);
        foreach (['department','designation'] as $k) {
            if (!$r[$k]) {
                continue;
            }
            $t = term_exists($r[$k], 'fh_'.$k) ?: wp_insert_term($r[$k], 'fh_'.$k);
            if (!is_wp_error($t)) {
                wp_set_object_terms($id, [(int)$t['term_id']], 'fh_'.$k);
            }
        }
        $seen[$r['external_key']] = 1;
        $n++;
    }
    audit('CSV imported', ['drafts' => $n,'skipped' => $skip]);
    invalidate();
    return "$n drafts created; $skip skipped. Review before publishing.";
}

<?php

namespace FacultyHub;

if (PHP_SAPI !== 'cli' || getenv('FH_DISPOSABLE') !== 'yes') {
    exit(2);
}
require getenv('FH_BOOT');
function verify($label, $ok)
{
    if (!$ok) {
        throw new \Exception("FAIL $label");
    }
    echo "PASS $label\n";
}
function display_test($params = [])
{
    $req = new \WP_REST_Request('GET', '/facultyhub/v1/display');
    $req->set_query_params($params);
    return rest_do_request($req);
}
verify('admin access and schema', allowed() && (int)get_option('fh_schema') === 2);
$cfg = config();
migrate();
verify('idempotent migration', config() === $cfg);
$id = wp_insert_post(['post_type' => 'fh_faculty','post_status' => 'draft','post_title' => 'Fixture Scientist','post_name' => 'fixture-scientist']);
update_post_meta($id, '_fh_profile', ['status' => 'active']);
verify('draft shortcode and REST', profile_shortcode(['id' => $id]) === '' && display_test(['mode' => 'profile','slug' => 'fixture-scientist'])->get_status() === 404);
wp_update_post(['ID' => $id,'post_status' => 'publish']);
$_POST = ['fh_complete' => 1,'fh_nonce' => 'bad','fh_profile' => ['status' => 'retired']];
save_faculty($id, get_post($id));
verify('invalid nonce ignored', is_public(get_post($id)));
$sub = wp_insert_user(['user_login' => 'fixture'.wp_rand(),'user_pass' => wp_generate_password(),'role' => 'subscriber']);
wp_set_current_user($sub);
$_POST['fh_nonce'] = wp_create_nonce('fh_save_'.$id);
save_faculty($id, get_post($id));
verify('subscriber even with nonce', !allowed() && !current_user_can('edit_post', $id) && is_public(get_post($id)));
wp_set_current_user(1);
$_POST = ['fh_complete' => 1,'fh_nonce' => wp_create_nonce('fh_save_'.$id),'fh_profile' => ['status' => 'active','employee' => 'secret-id','phone' => 'private-number','cv' => 'https://example.invalid/private.pdf','joining' => '2020-01-01','bio' => '<script>test</script>','email' => 'fiction@example.invalid'],'fh_period' => [['category' => 'teaching','start' => '2020-01-01','end' => '']]];
wp_update_post(['ID' => $id,'post_title' => 'Fixture Lecturer']);
$_POST = [];
verify('native save', meta($id, '_fh_profile')['employee'] === 'secret-id');
foreach (['fh_department','fh_designation','fh_group'] as $tax) {
    $ids = [];
    foreach (['North','South'] as $name) {
        $term = term_exists($name, $tax) ?: wp_insert_term($name, $tax);
        $ids[] = (int)$term['term_id'];
    }
    wp_set_object_terms($id, $ids, $tax);
    verify($tax, count(term_ids($id, $tax)) === 2);
}
$d = term_ids($id, 'fh_department')[1];
$p = preset_defaults();
$p['sort'] = 'manual';
$new = $cfg;
$new['orders']['department:'.$d] = [$id];
$new['orders']['all'] = [$id];
verify('manual order', select_faculty([], $p, $new)[0]->ID === $id);
$new['scopes']['department:'.$d] = ['email'];
$new['hidden'] = [];
set_config($new);
verify('department denies email', !isset(public_data(get_post($id))['email']));
update_post_meta($id, '_fh_hidden', ['phone']);
verify('individual denies phone', !field_permitted($id, 'phone'));
verify('daily calculation', faculty_exp($id, 'teaching', parse_date('2026-12-18'))['total_days'] - faculty_exp($id, 'teaching', parse_date('2026-12-17'))['total_days'] === 1);
$new['hidden'] = array_merge(categories(), ['total']);
$new['presets']['standard']['sort'] = 'experience';
$new['presets']['standard']['fields'] = array_keys(fields());
set_config($new);
wp_set_current_user(0);
verify('anonymous restricted', !allowed() && !current_user_can('edit_post', $id));
foreach (['fh_faculty','fh_work'] as $type) {
    verify('no native REST '.$type, rest_do_request('/wp/v2/'.$type)->get_status() === 404);
}
foreach ([['mode' => 'profile','slug' => 'fixture-scientist'],['mode' => 'directory']] as $args) {
    $response = display_test($args);
    $html = $response->get_data()['html'] ?? '';
    verify('redaction '.$args['mode'], str_contains($html, 'Fixture Lecturer') && !preg_match('/experience|private-number|secret-id|private.pdf|fiction@example|<script>/i', $html));
}
$p = $new['presets']['standard'];
verify('hidden experience sort fallback', wp_list_pluck(select_faculty([], $p, $new), 'ID') === wp_list_pluck(select_faculty([], preset_defaults(), $new), 'ID'));
verify('block and shortcode', str_contains(do_blocks('<!-- wp:facultyhub/directory /-->'), 'data-fh-endpoint') && str_contains(do_shortcode('[facultyhub_count]'), 'mode=count'));
wp_set_current_user(1);
verify('bulk status', bulk_write($id, 'status', 'archived') && display_test(['mode' => 'profile','slug' => 'fixture-scientist'])->get_status() === 404);
verify('zero false choice', custom_value('0', ['type' => 'number']) === '0' && custom_value(false, ['type' => 'boolean']) === 'No' && custom_value(['X','Y'], ['type' => 'multi','choices' => ['Y']]) === 'Y');
verify('CSV defense', csv_safe(" \t=2+2") === "' \t=2+2" && csv_safe('中文') === '中文');
verify('DOI normalization', doi_norm('https://doi.org/10.1111/ABC') === '10.1111/abc');
$mock = static function () {
    return $GLOBALS['mock_response'];
};
add_filter('pre_http_request', $mock);
foreach ([new \WP_Error('timeout', 'Timeout'),['response' => ['code' => 429]],['response' => ['code' => 200],'body' => '{}']] as $reply) {
    $GLOBALS['mock_response'] = $reply;
    verify('provider failure', is_wp_error(crossref('10.1111/test')));
}
foreach (['crossref' => ['message' => ['DOI' => '10.1111/test','title' => ['Fixture']]],'datacite' => ['data' => ['attributes' => ['doi' => '10.1111/test','titles' => [['title' => 'Fixture']]]]],'orcid_works' => ['group' => [['work-summary' => [['title' => ['title' => ['value' => 'Fixture']]]]]]]] as $method => $json) {
    $GLOBALS['mock_response'] = ['response' => ['code' => 200],'body' => wp_json_encode($json)];
    $fn = __NAMESPACE__.'\\'.$method;
    $r = $fn($method === 'orcid_works' ? '0000-0000-0000-0001' : '10.1111/test');
    verify('mock '.$method, ($r['title'] ?? $r[0]['title'] ?? '') === 'Fixture');
}
remove_filter('pre_http_request', $mock);
$work = ['title' => 'Fixture','doi' => '10.1111/test'];
[$result,$wid] = stage_work($work, $id);
verify('draft and duplicate', $result === 'draft' && stage_work($work, $id)[0] === 'existing' && !meta($wid, '_fh_work')['approved']);
update_post_meta($wid, '_fh_work', ['approved' => true,'faculty' => [$id,4]]);
wp_update_post(['ID' => $wid,'post_status' => 'publish']);
verify('shared work deduplication', isset(public_works($id)[$wid],public_works(4)[$wid]));
set_config($cfg);
wp_delete_post($wid, true);
wp_delete_post($id, true);
verify('activity events', count(get_option('fh_audit')) > 0);

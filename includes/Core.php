<?php

namespace FacultyHub;

if (!defined('ABSPATH')) {
    exit;
}
function activate()
{
    migrate();
    add_option('fh_config', defaults(), '', false);
}
function defaults()
{
    return ['hidden' => ['phone','cv'],'presets' => ['standard' => preset_defaults()],'custom' => [],'scopes' => [],'orders' => [],'ranks' => []];
}
function config()
{
    $x = get_option('fh_config', []);
    return array_replace(defaults(), is_array($x) ? $x : []);
}
function set_config($x)
{
    update_option('fh_config', $x, false);
    invalidate();
}
function invalidate()
{
    unset($GLOBALS['fh_work_index']);

    do_action('facultyhub_changed');
}
function allowed()
{
    return current_user_can('manage_options');
}
function guard()
{
    if (!allowed()) {
        wp_die('Administrator access required.', '', ['response' => 403]);
    }
}
function input($k, $d = '')
{
    return isset($_POST[$k]) ? wp_unslash($_POST[$k]) : $d;
}
function txt($x)
{
    return is_scalar($x) ? sanitize_text_field((string)$x) : '';
}
function area($x)
{
    return is_scalar($x) ? sanitize_textarea_field((string)$x) : '';
}
function url($x)
{
    return is_scalar($x) ? esc_url_raw((string)$x, ['http','https']) : '';
}
function keys($x)
{
    return is_array($x) ? array_values(array_unique(array_filter(array_map('sanitize_key', array_filter($x, 'is_string'))))) : [];
}
function ids($x)
{
    return is_array($x) ? array_values(array_unique(array_filter(array_map('absint', $x)))) : [];
}
function records($type, $status = 'any')
{
    return get_posts(['post_type' => $type,'post_status' => $status,'numberposts' => -1,'orderby' => 'title','order' => 'ASC','suppress_filters' => true]);
}
function terms($tax)
{
    $t = get_terms(['taxonomy' => $tax,'hide_empty' => false]);
    return is_wp_error($t) ? [] : $t;
}
function capabilities()
{
    return array_fill_keys(['edit_post','read_post','delete_post','edit_posts','edit_others_posts','publish_posts','read_private_posts','delete_posts','delete_private_posts','delete_published_posts','delete_others_posts','edit_private_posts','edit_published_posts','create_posts'], 'manage_options');
}
function register_types()
{
    foreach (['fh_faculty' => ['Faculty','Faculty member'],'fh_work' => ['Research works','Research work']] as $k => $n) {
        register_post_type($k, ['labels' => ['name' => $n[0],'singular_name' => $n[1],'add_new_item' => 'Add '.$n[1]],'public' => false,'publicly_queryable' => false,'exclude_from_search' => true,'show_ui' => true,'show_in_menu' => 'facultyhub','show_in_rest' => false,'rewrite' => false,'query_var' => false,'supports' => ['title'],'capabilities' => capabilities(),'map_meta_cap' => false,'can_export' => false]);
    }
    foreach (['fh_department' => 'Departments','fh_designation' => 'Designations','fh_group' => 'Groups'] as $k => $label) {
        register_taxonomy($k, ['fh_faculty'], ['label' => $label,'public' => false,'show_ui' => true,'show_in_rest' => false,'show_admin_column' => true,'rewrite' => false,'query_var' => false,'capabilities' => array_fill_keys(['manage_terms','edit_terms','delete_terms','assign_terms'], 'manage_options')]);
    }
}
function meta($id, $key, $default = [])
{
    $v = get_post_meta($id, $key, true);
    return $v === '' ? $default : $v;
}
function term_ids($id, $tax)
{
    $r = get_the_terms($id, $tax);
    return !$r || is_wp_error($r) ? [] : array_map('intval', wp_list_pluck($r, 'term_id'));
}
function term_names($id, $tax)
{
    $r = get_the_terms($id, $tax);
    return !$r || is_wp_error($r) ? [] : wp_list_pluck($r, 'name');
}
function audit($action, $payload = [])
{
    $a = get_option('fh_audit', []);
    array_unshift($a, ['operation' => wp_generate_uuid4(),'at' => gmdate('c'),'actor' => get_current_user_id(),'action' => $action,'data' => $payload]);
    update_option('fh_audit', array_slice($a, 0, 100), false);
}
function admin_link($page = 'facultyhub', $args = [])
{
    return add_query_arg(array_merge(['page' => $page], $args), admin_url('admin.php'));
}
function redirect($page, $notice)
{
    wp_safe_redirect(admin_link($page, ['fh_notice' => $notice]));
    exit;
}
function date_today()
{
    return new \DateTimeImmutable(current_time('Y-m-d'), new \DateTimeZone('UTC'));
}

function migrate()
{
    $old = (int)get_option('fh_schema', 0);
    if ($old >= 2) {
        return;
    }
    if (!add_option('fh_upgrading', time(), '', false)) {
        if (time() - (int)get_option('fh_upgrading') > 300) {
            delete_option('fh_upgrading');
        }
        return;
    }
    try {
        if ($old) {
            add_option('fh_config_v1_backup', get_option('fh_config', []), '', false);
        }
        $cfg = config();
        foreach ($cfg['presets'] as &$preset) {
            $preset = array_replace(preset_defaults(), $preset);
        }
        unset($preset);
        update_option('fh_config', $cfg, false);
        if (get_option('fh_config') === $cfg) {
            update_option('fh_schema', 2, false);
        }
    } finally {
        delete_option('fh_upgrading');
    }
}
add_action('plugins_loaded', __NAMESPACE__.'\\migrate');
add_action('clean_post_cache', static function ($id, $post) {
    if (in_array($post->post_type, ['fh_faculty','fh_work'], true)) {
        invalidate();
    }
}, 10, 2);
add_action('set_object_terms', static function ($id, $terms, $tt, $tax) {
    if (in_array($tax, ['fh_department','fh_group','fh_designation'], true)) {
        invalidate();
    }
}, 10, 4);

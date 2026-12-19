<?php

namespace FacultyHub;

if (!defined('ABSPATH')) {
    exit;
}
function basic_fields()
{
    return ['qualification' => 'Qualifications (summary)','email' => 'Official email','phone' => 'Office phone','bio' => 'Biography','subjects' => 'Subjects taught','interests' => 'Research interests','orcid' => 'ORCID URL','scholar' => 'Google Scholar URL','scopus' => 'Scopus URL','wos' => 'Web of Science URL','researchgate' => 'ResearchGate URL','website' => 'Professional website','cv' => 'Public CV URL','employee' => 'Internal employee ID','joining' => 'Institution joining date','leaving' => 'Relieving date','responsibilities' => 'Responsibilities'];
}
function clean_profile($raw)
{
    $r = [];
    foreach (basic_fields() as $k => $label) {
        $v = $raw[$k] ?? '';
        $r[$k] = in_array($k, ['orcid','scholar','scopus','wos','researchgate','website','cv']) ? url($v) : ($k === 'email' ? sanitize_email(is_string($v) ? $v : '') : (in_array($k, ['bio','subjects','interests','responsibilities']) ? area($v) : txt($v)));
    }
    foreach (['joining','leaving'] as $k) {
        if (!parse_date($r[$k])) {
            $r[$k] = '';
        }
    }
    $r['photo'] = absint($raw['photo'] ?? 0);
    if (!$r['photo'] || !wp_attachment_is_image($r['photo'])) {
        $r['photo'] = 0;
    }
    $r['status'] = in_array($raw['status'] ?? '', ['review','active','visiting','leave','former','retired','archived'], true) ? $raw['status'] : 'active';
    return $r;
}
function rows_clean($raw, $kind)
{
    $out = [];
    foreach (array_slice(is_array($raw) ? $raw : [], 0, 100) as $r) {
        if (!is_array($r)) {
            continue;
        }
        if ($kind === 'period') {
            $cat = txt($r['category'] ?? '');
            $s = txt($r['start'] ?? '');
            $e = txt($r['end'] ?? '');
            if (!in_array($cat, categories(), true) || !parse_date($s) || ($e !== '' && (!parse_date($e) || $e <= $s))) {
                continue;
            }
            $out[] = ['category' => $cat,'start' => $s,'end' => $e,'employer' => txt($r['employer'] ?? '')];
        } elseif ($kind === 'balance') {
            $cat = txt($r['category'] ?? '');
            $a = txt($r['asof'] ?? '');
            if (!in_array($cat, categories(), true) || !parse_date($a)) {
                continue;
            }
            $out[$cat] = ['category' => $cat,'asof' => $a,'years' => min(80, absint($r['years'] ?? 0)),'months' => min(11, absint($r['months'] ?? 0)),'days' => min(31, absint($r['days'] ?? 0)),'accrues' => !empty($r['accrues'])];
        } elseif ($kind === 'qualification') {
            if (!txt($r['degree'] ?? '')) {
                continue;
            }
            $out[] = ['degree' => txt($r['degree']),'institution' => txt($r['institution'] ?? ''),'specialization' => txt($r['specialization'] ?? ''),'year' => txt($r['year'] ?? '')];
        } else {
            if (!txt($r['title'] ?? '')) {
                continue;
            }
            $out[] = ['kind' => txt($r['kind'] ?? ''),'title' => txt($r['title']),'year' => txt($r['year'] ?? ''),'detail' => area($r['detail'] ?? ''),'url' => url($r['url'] ?? '')];
        }
    }
    return array_values($out);
}
function custom_value($v, $def)
{
    switch ($def['type']) {
        case 'email':
            return is_email(txt($v)) ?: '';
        case 'choice':
            return in_array(txt($v), $def['choices'], true) ? txt($v) : '';
        case 'multi':
            return implode("\n", array_intersect($def['choices'], array_map(__NAMESPACE__.'\\txt', (array)$v)));
        case 'number':
            return is_numeric($v) ? (string)(0 + $v) : '';
        case 'date':
            return parse_date($v) ? $v : '';
        case 'boolean':
            return filter_var($v, FILTER_VALIDATE_BOOLEAN) ? 'Yes' : 'No';
        case 'url':
            return url($v);
        case 'textarea':
            return area($v);
        default:
            return txt($v);
    }
}
function save_faculty($id, $post)
{
    if (!allowed() || !input('fh_complete') || wp_is_post_revision($id) || wp_is_post_autosave($id) || !wp_verify_nonce(txt(input('fh_nonce')), 'fh_save_'.$id)) {
        return;
    }
    $p = clean_profile((array)input('fh_profile', []));
    update_post_meta($id, '_fh_profile', $p);
    foreach (['period','balance','qualification','academic'] as $k) {
        update_post_meta($id, '_fh_'.$k, rows_clean(input('fh_'.$k, []), $k));
    }
    $custom = [];
    $raw = (array)input('fh_custom', []);
    foreach (config()['custom'] as $k => $d) {
        $custom[$k] = custom_value($raw[$k] ?? '', $d);
    }
    update_post_meta($id, '_fh_custom', $custom);
    update_post_meta($id, '_fh_hidden', keys(input('fh_hidden', [])));
    audit('faculty saved', ['id' => $id]);
    invalidate();
}
function faculty_exp($id, $category, $asof = null)
{
    $p = meta($id, '_fh_profile');
    $periods = meta($id, '_fh_period');
    $balances = meta($id, '_fh_balance');
    $stop = parse_date($p['leaving'] ?? '');
    if (!empty($p['joining']) && parse_date($p['joining']) && !array_filter($periods, fn ($r) => $r['category'] === 'institutional') && !array_filter($balances, fn ($r) => $r['category'] === 'institutional')) {
        $periods[] = ['category' => 'institutional','start' => $p['joining'],'end' => $p['leaving'] ?? ''];
    }
    return experience($periods, $balances, $asof ?? date_today(), $category, $stop);
}
function is_public($post)
{
    return $post && $post->post_type === 'fh_faculty' && $post->post_password === '' && trim($post->post_title) !== '' && $post->post_status === 'publish' && in_array(meta($post->ID, '_fh_profile')['status'] ?? 'archived', ['active','visiting'], true);
}
function profile_url($id)
{
    return add_query_arg('facultyhub_profile', get_post_field('post_name', $id), home_url('/'));
}

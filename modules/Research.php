<?php

namespace FacultyHub;

if (!defined('ABSPATH')) {
    exit;
}
function doi_norm($s)
{
    $s = strtolower(trim(preg_replace('~^(?:https?://(?:dx\.)?doi\.org/|doi:\s*)~i', '', trim((string)$s))));
    return strlen($s) <= 255 && preg_match('~^10\.\d{4,9}/[^\s<>]+$~D', $s) ? $s : '';
}
function work_fields()
{
    return ['doi' => 'DOI','type' => 'Publication type','authors' => 'Authors','venue' => 'Journal / conference / publisher','year' => 'Publication year','citation' => 'Volume, issue, pages','indexing' => 'Verified indexing (manual)','quartile' => 'Verified quartile (manual)','url' => 'Publisher URL','evidence' => 'Indexing evidence URL','quartile_year' => 'Quartile year','source' => 'Metadata source'];
}
function save_work($id, $post)
{
    if (!allowed() || !input('fh_complete') || wp_is_post_revision($id) || wp_is_post_autosave($id) || !wp_verify_nonce(txt(input('fh_nonce')), 'fh_save_'.$id)) {
        return;
    }
    $r = (array)input('fh_work', []);
    $v = array_intersect_key(meta($id, '_fh_work'), ['retrieved' => 1]);
    foreach (work_fields() as $k => $label) {
        $v[$k] = in_array($k, ['url','evidence'], true) ? url($r[$k] ?? '') : txt($r[$k] ?? '');
    }
    $rawDoi = $v['doi'];
    $v['doi'] = doi_norm($v['doi']);
    $v['faculty'] = array_values(array_filter(ids(input('fh_work_faculty', [])), fn ($i) => get_post_type($i) === 'fh_faculty'));
    $v['approved'] = !empty($r['approved']) && (!$rawDoi || $v['doi']);
    if ($v['doi']) {
        foreach (records('fh_work') as $other) {
            if ($other->ID !== $id && (meta($other->ID, '_fh_work')['doi'] ?? '') === $v['doi']) {
                $v['approved'] = false;
                set_transient('fh_dup_'.get_current_user_id(), 1, 60);
                break;
            }
        }
    }
    update_post_meta($id, '_fh_work', $v);
    audit('research saved', ['id' => $id]);
    invalidate();
}
function work_index()
{
    if (isset($GLOBALS['fh_work_index'])) {
        return $GLOBALS['fh_work_index'];
    }
    $out = [];
    foreach (records('fh_work', 'publish') as $w) {
        $r = meta($w->ID, '_fh_work');
        if (empty($r['approved']) || $w->post_password !== '') {
            continue;
        }
        foreach ($r['faculty'] ?? [] as $faculty) {
            $out[$faculty][$w->ID] = ['title' => $w->post_title,'year' => $r['year'] ?? '','venue' => $r['venue'] ?? '','authors' => $r['authors'] ?? '','doi' => $r['doi'] ?? '','url' => $r['url'] ?? '','type' => $r['type'] ?? ''];
        }
    }
    return $GLOBALS['fh_work_index'] = $out;
}
function public_works($faculty)
{
    return work_index()[$faculty] ?? [];
}
function fetch_json($url, $headers = [])
{
    $r = wp_safe_remote_get($url, ['timeout' => 12,'redirection' => 0,'limit_response_size' => 2000000,'headers' => array_merge(['Accept' => 'application/json','User-Agent' => 'FacultyHub/'.VERSION.' ('.home_url('/').')'], $headers)]);
    if (is_wp_error($r)) {
        return $r;
    }
    if (wp_remote_retrieve_response_code($r) !== 200) {
        return new \WP_Error('provider', 'Provider returned HTTP '.wp_remote_retrieve_response_code($r));
    }
    $x = json_decode(wp_remote_retrieve_body($r), true);
    return is_array($x) ? $x : new \WP_Error('provider', 'Invalid provider response');
}
function crossref($doi)
{
    $doi = doi_norm($doi);
    if (!$doi) {
        return new \WP_Error('doi', 'Invalid DOI');
    }
    $x = fetch_json('https://api.crossref.org/works/'.rawurlencode($doi));
    if (is_wp_error($x)) {
        return $x;
    }
    $m = $x['message'] ?? [];
    if (!is_array($m) || !is_array($m['title'] ?? null) || !txt($m['title'][0] ?? '') || !is_array($m['author'] ?? []) || doi_norm(txt($m['DOI'] ?? '')) !== $doi) {
        return new \WP_Error('metadata', 'No title returned');
    }
    return ['title' => txt($m['title'][0]),'doi' => $doi,'type' => txt($m['type'] ?? ''),'authors' => implode(', ', array_map(fn ($a) => txt(($a['given'] ?? '').' '.($a['family'] ?? $a['name'] ?? '')), array_filter($m['author'] ?? [], 'is_array'))),'venue' => txt($m['container-title'][0] ?? ''),'year' => txt($m['published']['date-parts'][0][0] ?? $m['issued']['date-parts'][0][0] ?? ''),'citation' => trim(implode(', ', array_filter([$m['volume'] ?? '',$m['issue'] ?? '',$m['page'] ?? '']))),'url' => 'https://doi.org/'.$doi,'source' => 'Crossref'];
}
function orcid_works($id)
{
    $id = preg_replace('~^https?://orcid\.org/~i', '', trim($id));
    if (!preg_match('/^\d{4}-\d{4}-\d{4}-\d{3}[\dX]$/D', $id)) {
        return new \WP_Error('orcid', 'Invalid ORCID');
    }
    $headers = ['Accept' => 'application/vnd.orcid+json'];
    if (defined('FACULTYHUB_ORCID_TOKEN') && FACULTYHUB_ORCID_TOKEN) {
        $headers['Authorization'] = 'Bearer '.FACULTYHUB_ORCID_TOKEN;
    }
    $x = fetch_json('https://pub.orcid.org/v3.0/'.rawurlencode($id).'/works', $headers);
    if (is_wp_error($x)) {
        return $x;
    }
    if (!is_array($x['group'] ?? null)) {
        return new \WP_Error('metadata', 'Invalid works list');
    }
    $out = [];
    foreach (array_slice($x['group'] ?? [], 0, 50) as $g) {
        $w = $g['work-summary'][0] ?? [];
        $doi = '';
        foreach ((array)($w['external-ids']['external-id'] ?? []) as $e) {
            if (($e['external-id-type'] ?? '') === 'doi') {
                $doi = doi_norm(txt($e['external-id-value'] ?? ''));
                break;
            }
        }
        $title = txt($w['title']['title']['value'] ?? '');
        if ($title) {
            $out[] = ['title' => $title,'doi' => $doi,'type' => txt($w['type'] ?? ''),'year' => txt($w['publication-date']['year']['value'] ?? ''),'source' => 'ORCID '.$id,'url' => $doi ? 'https://doi.org/'.$doi : ''];
        }
    }
    return $out;
}
function stage_work($r, $faculty)
{
    if (!txt($r['title'] ?? '')) {
        return ['error',0];
    }
    $r['retrieved'] = gmdate('c');
    if (!empty($r['doi'])) {
        foreach (records('fh_work') as $w) {
            if ((meta($w->ID, '_fh_work')['doi'] ?? '') === $r['doi']) {
                return ['existing',$w->ID];
            }
        }
    }
    $id = wp_insert_post(['post_type' => 'fh_work','post_status' => 'draft','post_title' => $r['title']], true);
    if (is_wp_error($id)) {
        return ['error',0];
    }
    unset($r['title']);
    $r['faculty'] = $faculty ? [$faculty] : [];
    $r['approved'] = false;
    update_post_meta($id, '_fh_work', $r);
    return ['draft',$id];
}
function datacite($input)
{
    $doi = doi_norm($input);
    if (!$doi) {
        return new \WP_Error('doi', 'Invalid DOI');
    }
    $response = fetch_json('https://api.datacite.org/dois/'.rawurlencode($doi));
    if (is_wp_error($response)) {
        return $response;
    }
    $data = $response['data']['attributes'] ?? [];
    $title = txt($data['titles'][0]['title'] ?? '');
    if (!$title || doi_norm(txt($data['doi'] ?? '')) !== $doi) {
        return new \WP_Error('metadata', 'Missing title or DOI mismatch');
    }
    $names = [];
    foreach ((array)($data['creators'] ?? []) as $creator) {
        $names[] = txt($creator['name'] ?? '');
    }
    return ['title' => $title,'doi' => $doi,'authors' => implode(', ', array_filter($names)),'type' => txt($data['types']['resourceTypeGeneral'] ?? ''),'year' => txt($data['publicationYear'] ?? ''),'venue' => txt($data['publisher'] ?? ''),'source' => 'DataCite','url' => 'https://doi.org/'.$doi];
}

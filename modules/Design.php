<?php

namespace FacultyHub;

if (!defined('ABSPATH')) {
    exit;
}
function layouts()
{
    return ['vertical' => 'Classic vertical','horizontal' => 'Horizontal','modern' => 'Modern card','minimal' => 'Minimal','academic' => 'Academic','compact' => 'Compact list','leadership' => 'Leadership','research' => 'Research portfolio','overlay' => 'Photo overlay','table' => 'Table directory','carousel' => 'Faculty carousel','grouped' => 'Department grouped'];
}
function preset_defaults()
{
    return ['link' => true,'shadow' => true,'border' => 1,'tablet_font' => 15,'mobile_font' => 15,'fit' => 'cover','title' => 'Standard','layout' => 'vertical','fields' => ['photo','designation','department','qualification','teaching','industry','interests','email'],'format' => 'ym','sort' => 'name','desktop' => 3,'tablet' => 2,'mobile' => 1,'accent' => '#235587','bg' => '#ffffff','ink' => '#222222','radius' => 12,'gap' => 18,'padding' => 18,'photo' => 110,'shape' => 'circle','font' => 15,'align' => 'center','popup' => true,'search' => true];
}
function clean_preset($r)
{
    $p = preset_defaults();
    $p['title'] = txt($r['title'] ?? 'Standard');
    $p['layout'] = isset(layouts()[$r['layout'] ?? '']) ? $r['layout'] : 'vertical';
    $p['fields'] = array_values(array_intersect(keys(is_array($r['fields']??null)?$r['fields']:preg_split('/[\s,]+/', txt($r['fields'] ?? ''))), array_keys(fields())));
    foreach (['format' => ['ym','years','detail','decimal','compact','plus'],'sort' => ['name','name_desc','manual','designation','experience','joining','publications'],'fit' => ['cover','contain'],'shape' => ['circle','rounded','square'],'align' => ['left','center']] as $k => $a) {
        $p[$k] = in_array($r[$k] ?? '', $a, true) ? $r[$k] : $p[$k];
    }
    foreach (['border' => [0,6],'tablet_font' => [12,24],'mobile_font' => [12,24],'desktop' => [1,6],'tablet' => [1,4],'mobile' => [1,2],'radius' => [0,40],'gap' => [0,40],'padding' => [4,40],'photo' => [48,260],'font' => [12,22]] as $k => [$min,$max]) {
        $p[$k] = max($min, min($max, absint($r[$k] ?? $p[$k])));
    }
    foreach (['accent','bg','ink'] as $k) {
        $p[$k] = sanitize_hex_color($r[$k] ?? '') ?: $p[$k];
    }
    foreach (['popup','search','shadow','link'] as $k) {
        $p[$k] = !empty($r[$k]);
    }
    return $p;
}
function select_faculty($args, $p, $cfg)
{
    $all = array_values(array_filter(records('fh_faculty', 'publish'), __NAMESPACE__.'\\is_public'));
    $scope = 'all';
    foreach (['department' => 'fh_department','group' => 'fh_group'] as $k => $tax) {
        if (empty($args[$k])) {
            continue;
        }
        $t = get_term_by('slug', sanitize_title($args[$k]), $tax);
        if (!$t) {
            return [];
        }
        $all = array_values(array_filter($all, fn ($f) => in_array((int)$t->term_id, term_ids($f->ID, $tax), true)));
        $scope = $k.':'.$t->term_id;
    }
    $sort = $p['sort'];
    if ($sort === 'experience' && array_filter($all, fn ($f) => !field_permitted($f->ID, 'total', $cfg) || !in_array('total', $p['fields'], true))) {
        $sort = 'name';
    }
    if ($sort === 'publications' && array_filter($all, fn ($f) => !field_permitted($f->ID, 'publications', $cfg) || !in_array('publications', $p['fields'], true))) {
        $sort = 'name';
    }
    if ($sort === 'designation' && array_filter($all, fn ($f) => !field_permitted($f->ID, 'designation', $cfg) || !in_array('designation', $p['fields'], true))) {
        $sort = 'name';
    }
    if ($sort === 'joining') {
        $sort = 'name';
    } // employment dates are admin-only.
    $order = array_flip($cfg['orders'][$scope] ?? []);
    $scores = [];
    foreach ($all as $f) {
        switch ($sort) {
            case 'manual':
                $scores[$f->ID] = $order[$f->ID] ?? 999999;
                break;
            case 'designation':
                $scores[$f->ID] = min(array_merge([999999], array_map(fn ($t) => (int)($cfg['ranks'][$t] ?? 999999), term_ids($f->ID, 'fh_designation'))));
                break;
            case 'experience':
                $scores[$f->ID] = -faculty_exp($f->ID, 'total')['total_days'];
                break;
            case 'publications':
                $scores[$f->ID] = -count(public_works($f->ID));
                break;
            default:
                $scores[$f->ID] = 0;
                break;
        }
    }
    usort($all, fn ($a, $b) => ($scores[$a->ID] <=> $scores[$b->ID]) ?: ($sort === 'name_desc' ? -1 : 1) * strnatcasecmp($a->post_title, $b->post_title) ?: ($a->ID <=> $b->ID));
    return $all;
}

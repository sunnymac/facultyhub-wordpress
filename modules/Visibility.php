<?php

namespace FacultyHub;

if (!defined('ABSPATH')) {
    exit;
}
function fields()
{
    $f = ['photo' => 'Photograph','designation' => 'Designation','department' => 'Department','qualification' => 'Qualifications','teaching' => 'Teaching experience','industry' => 'Industry experience','research' => 'Research experience','administrative' => 'Administrative experience','institutional' => 'Institutional experience','total' => 'Total experience','interests' => 'Research interests','publications' => 'Publications','academic' => 'Other academic records','email' => 'Official email','phone' => 'Office phone','bio' => 'Biography','subjects' => 'Subjects taught','links' => 'Academic profile links','cv' => 'Public CV','responsibilities' => 'Responsibilities'];
    foreach (config()['custom'] as $k => $d) {
        $f['custom_'.$k] = $d['label'];
    }
    return $f;
}
function field_permitted($id, $field, $cfg = null)
{
    $cfg = $cfg ?? config();
    if (!isset(fields()[$field])) {
        return false;
    }
    if ($field === 'cv') {
        foreach (array_merge(categories(), ['total']) as $exp) {
            if (!field_permitted($id, $exp, $cfg)) {
                return false;
            }
        }
    }
    if ($field === 'total' && array_intersect(categories(), $cfg['hidden'])) {
        return false;
    }
    if (in_array($field, $cfg['hidden'], true) || in_array($field, meta($id, '_fh_hidden'), true)) {
        return false;
    }
    foreach (term_ids($id, 'fh_department') as $term) {
        $deny = $cfg['scopes']['department:'.$term] ?? [];
        if (in_array($field, $deny, true) || ($field === 'total' && array_intersect(categories(), $deny))) {
            return false;
        }
    }
    if ($field === 'total' && array_intersect(categories(), meta($id, '_fh_hidden'))) {
        return false;
    }
    if (str_starts_with($field, 'custom_') && ($deps = $cfg['custom'][substr($field, 7)]['departments'] ?? []) && !array_intersect($deps, term_ids($id, 'fh_department'))) {
        return false;
    }
    if (str_starts_with($field, 'custom_') && empty($cfg['custom'][substr($field, 7)]['public'])) {
        return false;
    }
    return true;
}
function public_data($post, $format = 'ym', $cfg = null, $selected = null, $review = false)
{
    if (!is_public($post) && !($review && review_eligible($post))) {
        return [];
    }
    $cfg = $cfg ?? config();
    $id = $post->ID;
    $p = meta($id, '_fh_profile');
    $d = ['name' => $post->post_title,'url' => profile_url($id),'slug' => $post->post_name];
    foreach (fields() as $k => $label) {
        if (($selected !== null && !in_array($k, $selected, true)) || !field_permitted($id, $k, $cfg)) {
            continue;
        }
        $v = '';
        switch ($k) {
            case 'photo':$v = empty($p['photo']) ? '' : (wp_get_attachment_image_url($p['photo'], 'medium') ?: '');
                break;
            case 'department':$v = implode(', ', term_names($id, 'fh_department'));
                break;
            case 'designation':$v = implode(', ', term_names($id, 'fh_designation'));
                break;
            case 'qualification':$v = $p[$k] ?? '';
                $q = meta($id, '_fh_qualification');
                if ($q) {
                    $v = implode("\n", array_map(fn ($a) => implode(' · ', array_filter($a)), $q));
                }
                break;
            case 'publications':$v = public_works($id);
                break;
            case 'academic':$v = meta($id, '_fh_academic');
                break;
            case 'links':$v = array_filter(array_intersect_key($p, array_flip(['orcid','scholar','scopus','wos','researchgate','website'])));
                break;
            default:if (in_array($k, array_merge(categories(), ['total']), true)) {
                $v = format_exp(faculty_exp($id, $k), $format);
            } elseif (str_starts_with($k, 'custom_')) {
                $v = meta($id, '_fh_custom')[substr($k, 7)] ?? '';
            } else {
                $v = $p[$k] ?? '';
            }
        }
        if ($v !== '' && $v !== [] && $v !== null) {
            $d[$k] = $v;
        }
    }
    return $d;
}

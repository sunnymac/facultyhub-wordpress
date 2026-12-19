<?php
namespace FacultyHub;
if (!defined('ABSPATH')) { exit; }

// Presentation only. The original deny-wins policy and saved option keys remain authoritative.
function visibility_layers($field, $layers) {
    $reasons=[];
    foreach ($layers as $name=>$deny) {
        if (in_array($field,$deny,true)) { $reasons[]=$name.' hides this field'; continue; }
        if ($field==='total' && array_intersect(categories(),$deny)) {
            $reasons[]=$name.' hides an experience category';
        } elseif ($field==='cv' && array_intersect(array_merge(categories(),['total']),$deny)) {
            $reasons[]=$name.' hides experience (CV protection)';
        }
    }
    return $reasons;
}
function visibility_matrix_token($cfg,$scope) {
    return hash('sha256',serialize([$scope,$cfg['hidden'],$cfg['scopes'][$scope]??[],array_keys(fields())]));
}
// Validate a full explicit matrix, rather than interpreting missing checkboxes as public permission.
function visibility_matrix_apply($cfg,$scope,$global,$department,$token,$confirmed) {
    if (!is_string($token) || !hash_equals(visibility_matrix_token($cfg,$scope),$token)) {
        return ['error'=>'Settings changed since this screen loaded. Reload and review them again.'];
    }
    $known=array_keys(fields());
    $columns=['global'=>$global];
    if ($scope!=='') { $columns['department']=$department; }
    foreach ($columns as $column=>$values) {
        if (!is_array($values) || count($values)!==count($known) || array_diff($known,array_keys($values))) {
            return ['error'=>'Incomplete visibility matrix. No settings saved.'];
        }
        foreach ($values as $value) {
            if (!in_array($value,$column==='global'?['allow','hide']:['inherit','hide'],true)) {
                return ['error'=>'Invalid visibility choice. No settings saved.'];
            }
        }
    }
    $oldGlobal=$cfg['hidden']; $oldDepartment=$cfg['scopes'][$scope]??[];
    // Preserve historical/unknown keys and every unselected department.
    $newGlobal=array_values(array_unique(array_merge(array_diff($oldGlobal,array_keys(array_filter($global,fn($v)=>$v==='allow'))),array_keys(array_filter($global,fn($v)=>$v==='hide')))));
    $newDepartment=$scope!==''?array_values(array_unique(array_merge(array_diff($oldDepartment,array_keys(array_filter($department,fn($v)=>$v==='inherit'))),array_keys(array_filter($department,fn($v)=>$v==='hide'))))):$oldDepartment;
    if (!$confirmed && (array_diff($oldGlobal,$newGlobal)||array_diff($oldDepartment,$newDepartment))) {
        return ['error'=>'Confirm that the newly allowed information is approved for public display. No settings saved.'];
    }
    $cfg['hidden']=$newGlobal;
    if ($scope!=='' && $newDepartment!==$oldDepartment) { $cfg['scopes'][$scope]=$newDepartment; }
    return ['config'=>$cfg];
}
function visibility_select($column,$key,$label,$hidden) {
    $global=$column==='global'; $allow=$global?'allow':'inherit';
    echo '<select class="fh-vis-choice" data-column="'.esc_attr($column).'" name="'.esc_attr($column).'['.esc_attr($key).']" aria-label="'.esc_attr($label.' — '.($global?'All faculty':'Selected department')).'" data-original="'.($hidden?'hide':$allow).'">';
    echo '<option value="'.$allow.'" '.selected($hidden,false,false).'>'.($global?'Allow':'Follow global').'</option><option value="hide" '.selected($hidden,true,false).'>Hide</option></select>';
}
function visibility_status($reasons) {
    return $reasons?['hidden','Hidden',implode('; ',$reasons)]:['allowed','Allowed','No restriction at these levels'];
}
function visibility_admin($cfg) {
    $page='fh-controls';
    $deps=array_filter(scope_options(),fn($k)=>str_starts_with($k,'department:'),ARRAY_FILTER_USE_KEY);
    $scope=txt(wp_unslash($_GET['scope']??''));
    if (!isset($deps[$scope])) { $scope=''; }
    $faculty=absint($_GET['faculty']??0);
    $people=records('fh_faculty'); $person=null; $options=['0'=>'Choose a faculty member'];
    foreach ($people as $f) { $options[(string)$f->ID]=$f->post_title.' (#'.$f->ID.')'; if ((int)$f->ID===$faculty) { $person=$f; } }
    section('Privacy exceptions & faculty diagnostics','Global permissions and view selections are now managed together in Design Studio. Use this page only for department exceptions and individual diagnostics.');
    echo '<div class="fh-vis-guide"><div><strong>1. All faculty</strong><p>Allow = eligible for display. Hide = hidden across the institution.</p></div><div><strong>2. Department exception</strong><p>Follow global = no extra restriction. Hide = additionally hidden for that department.</p></div><div><strong>3. Individual profile</strong><p>May add restrictions. Neither a department nor a profile can override a global Hide.</p></div></div>';
    echo '<p><strong>Important:</strong> Hidden experience categories also hide Total experience; hidden experience or total also blocks CV links. Individual privacy, publication approval, and empty fields can further limit display.</p>';
    echo '<p><a class="button" href="'.esc_url(admin_link('fh-design')).'">Open faculty display settings (global permissions and all views)</a></p>';
    echo '<form method="get" class="fh-vis-load"><input type="hidden" name="page" value="fh-controls"><div class="fh-form-grid">';
    dropdown('scope','Department to compare',$scope,[''=>'All faculty only']+$deps);
    dropdown('faculty','Inspect a faculty member (optional)',(string)$faculty,$options);
    echo '</div>'; submit_button('Load comparison','secondary','submit',false); echo '</form>';
    end_section();
    section('Permission matrix',$scope!==''?'Editing exceptions for '.$deps[$scope].'. Global permissions are read-only here.':'Read-only global permissions. Load a department to edit its exceptions.');
    $g=$cfg['hidden']; $d=$cfg['scopes'][$scope]??[];
    if (!array_diff(array_keys(fields()),$g)) { echo '<div class="notice notice-warning inline"><p><strong>All listed fields are globally hidden.</strong> Published names remain visible. Review the global column; nothing has been reset automatically.</p></div>'; }
    open_form('visibility_matrix',$page);
    echo '<input type="hidden" name="scope" value="'.esc_attr($scope).'"><input type="hidden" name="faculty" value="'.(int)$faculty.'"><input type="hidden" name="matrix_token" value="'.esc_attr(visibility_matrix_token($cfg,$scope)).'">';
    echo '<p class="description">Change global permissions in Design Studio. Department restrictions cannot override global privacy.</p>';
    echo '<div class="fh-vis-tablewrap"><table class="widefat striped fh-vis-matrix"><thead><tr><th scope="col">Field</th><th scope="col">All faculty</th>';
    if ($scope!=='') { echo '<th scope="col">'.esc_html($deps[$scope]).'</th>'; }
    echo '<th scope="col">'.($scope!==''?'Result for selected department':'Global result').'</th></tr></thead><tbody>';
    foreach (fields() as $k=>$label) {
        $layers=['Global'=>$g]; if ($scope!=='') { $layers['Department']=$d; }
        [$style,$state,$why]=visibility_status(visibility_layers($k,$layers));
        $private=str_starts_with($k,'custom_')&&empty($cfg['custom'][substr($k,7)]['public']);
        if ($private) { $style='hidden';$state='Hidden';$why='Private custom field'; }
        echo '<tr data-field="'.esc_attr($k).'" data-private="'.($private?'1':'0').'"><th scope="row">'.esc_html($label).'</th><td>'; echo '<input type="hidden" class="fh-vis-choice" data-column="global" data-original="'.(in_array($k,$g,true)?'hide':'allow').'" name="global['.esc_attr($k).']" value="'.(in_array($k,$g,true)?'hide':'allow').'">'.(in_array($k,$g,true)?'Hide':'Allow'); echo '</td>';
        if ($scope!=='') { echo '<td>'; visibility_select('department',$k,$label,in_array($k,$d,true)); echo '</td>'; }
        echo '<td><strong class="fh-vis-state is-'.esc_attr($style).'">'.esc_html($state).'</strong><span class="fh-vis-reason">'.esc_html($why).'</span></td></tr>';
    }
    echo '</tbody></table></div><p class="description">Allowed means not hidden at the levels shown; it is not a guarantee that data appears in every view. Highest qualification follows Qualifications permission.</p>';
    tick('confirm_allow','I confirm any newly allowed fields are approved for public display. (Required when removing restrictions.)');
    echo '<p class="fh-vis-unsaved" role="status" aria-live="polite">No unsaved changes.</p>';
    if ($scope!=='') { close_form('Save department exceptions'); } else { echo '</form>'; } end_section();
    if ($person) { visibility_faculty_inspector($person,$cfg); }
}
function visibility_faculty_inspector($post,$cfg) {
    $id=$post->ID;
    section('Saved visibility — '.$post->post_title,'Read-only diagnostic for this profile, using saved settings (not unsaved matrix changes). Includes every assigned department and the live directory Design Studio.');
    $deps=term_ids($id,'fh_department'); $names=[];
    foreach (terms('fh_department') as $t) { $names[(int)$t->term_id]=$t->name; }
    $layers=['Global'=>$cfg['hidden']];
    foreach ($deps as $dep) { $layers['Department: '.($names[$dep]??'#'.$dep)]=$cfg['scopes']['department:'.$dep]??[]; }
    $layers['Individual profile']=meta($id,'_fh_hidden');
    $p=directory_design(); $verified=directory_experience_verified($id);
    echo '<p><strong>Departments:</strong> '.esc_html(implode(', ',array_map(fn($dep)=>$names[$dep]??'#'.$dep,$deps))?:'None').'</p><p><strong>Profile publication:</strong> '.(is_public($post)?'Published / eligible':'Not publicly eligible').' · <strong>Publication mode:</strong> '.($p['expanded']?'Selected public fields':'Basic only').' · <strong>Experience verification:</strong> '.($verified?'Approved':'Not approved or changed').'</p>';
    echo '<p><a class="button" href="'.esc_url(admin_url('post.php?post='.(int)$id.'&action=edit#fh-experience-approval')).'">Edit this faculty profile</a> <a class="button" href="'.esc_url(admin_link('fh-design')).'">Change view fields</a></p>';
    $data=[]; foreach (['card','quick','full'] as $view) { $data[$view]=directory_display_data($post,$p,$view); }
    echo '<div class="fh-vis-tablewrap"><table class="widefat striped fh-vis-inspector"><thead><tr><th>Field</th><th>Permission / reason</th><th>Card</th><th>Quick view</th><th>Full profile</th></tr></thead><tbody>';
    foreach (directory_fields() as $k=>$label) {
        $policy=$k==='highest_qualification'?'qualification':$k;
        $permitted=field_permitted($id,$policy,$cfg); $why=visibility_layers($policy,$layers);
        if (!$permitted && !$why) { $why[]='Private or outside custom field scope'; }
        echo '<tr><th scope="row">'.esc_html($label).'</th><td><strong class="fh-vis-state is-'.($permitted?'allowed':'hidden').'">'.($permitted?'Allowed':'Hidden').'</strong><span class="fh-vis-reason">'.esc_html($why?implode('; ',$why):'No saved privacy restriction').'</span></td>';
        foreach (['card','quick','full'] as $view) {
            $state=directory_display_status($post,$p,$view,$k,$data[$view],$cfg);
            echo '<td><span class="fh-vis-state '.($state==='Included'?'is-allowed':'').'">'.esc_html($state).'</span></td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div><p class="description">Included means the current live renderer supplies a public value for this view, if this profile is in the live directory roster. No data values are exposed in this diagnostic. Legacy shortcodes and private previews may use different field selections.</p>';
    end_section();
}

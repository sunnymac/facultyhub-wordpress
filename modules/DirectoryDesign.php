<?php
namespace FacultyHub;
if (!defined('ABSPATH')) { exit; }

// Presentation settings are deliberately separate from schema 2 and the roster.
function directory_fields() {
    return ['highest_qualification'=>'Highest qualification'] + fields();
}
function directory_templates($view) {
    return $view === 'card' ? ['horizontal'=>'Horizontal portrait','vertical'=>'Classic vertical','modern'=>'Modern academic card','compact'=>'Compact list','feature'=>'Academic highlight card','minimal'=>'Minimal directory card'] : ['classic'=>'Classic stacked','horizontal'=>'Horizontal header','academic'=>'Academic portfolio','compact'=>'Compact summary','modern_portfolio'=>$view==='quick'?'Modern summary':'Modern Academic','sidebar'=>'Professional Sidebar','cv'=>'Minimal Academic CV','accordion'=>'Compact Accordion'];
}
function directory_design_defaults() {
    return [
        'expanded'=>false, 'full_all'=>true, 'format'=>'ym', 'desktop_columns'=>3, 'tablet_columns'=>2, 'mobile_columns'=>1,
        'accent'=>'#195b98', 'radius'=>12, 'photo'=>80, 'gap'=>18, 'padding'=>18,
        'visual'=>['header'=>'template','shape'=>'template','desktop_photo'=>120,'mobile_photo'=>100,'highlights'=>'icons','qualification'=>'template','interests'=>'template','sections'=>'template','platforms'=>'icons','section_icons'=>true,'print'=>false],
        'card'=>['desktop'=>'horizontal','mobile'=>'horizontal','fields'=>['photo','designation','department','highest_qualification','total']],
        'quick'=>['desktop'=>'horizontal','mobile'=>'classic','fields'=>['photo','designation','department','highest_qualification','total','teaching','industry','interests','email']],
        'full'=>['desktop'=>'academic','mobile'=>'classic','fields'=>array_keys(directory_fields())],
    ];
}
function directory_design_clean($raw) {
    $p = directory_design_defaults();
    $p['expanded'] = !empty($raw['expanded']);
    $p['full_all'] = !empty($raw['full_all']);
    if (in_array($raw['format'] ?? '', ['ym','years','detail','decimal','compact','plus'], true)) { $p['format']=$raw['format']; }
    foreach (['desktop_columns'=>[1,5],'tablet_columns'=>[1,3],'mobile_columns'=>[1,2],'radius'=>[0,32],'photo'=>[60,150],'gap'=>[8,32],'padding'=>[10,32]] as $key=>[$min,$max]) {
        $p[$key]=max($min,min($max,absint($raw[$key] ?? $p[$key])));
    }
    $p['accent']=sanitize_hex_color($raw['accent'] ?? '') ?: $p['accent'];
    $visual=is_array($raw['visual']??null)?$raw['visual']:[];
    foreach (['header'=>['template','solid','gradient','light'],'shape'=>['template','circle','rounded','square'],'highlights'=>['icons','numbers','text'],'qualification'=>['template','timeline','table','list'],'interests'=>['template','tags','plain'],'sections'=>['template','single','two','adaptive'],'platforms'=>['icons','text']] as $k=>$values) {
        if(in_array($visual[$k]??null,$values,true)) $p['visual'][$k]=$visual[$k];
    }
    foreach(['desktop_photo','mobile_photo'] as $k) $p['visual'][$k]=max(60,min(180,absint($visual[$k]??$p['visual'][$k])));
    foreach(['section_icons','print'] as $k) if(isset($visual['present']) || array_key_exists($k,$visual)) $p['visual'][$k]=!empty($visual[$k]);
    foreach (['card','quick','full'] as $view) {
        $v = is_array($raw[$view] ?? null) ? $raw[$view] : [];
        foreach (['desktop','mobile'] as $device) {
            if (is_string($v[$device] ?? null) && isset(directory_templates($view)[$v[$device]])) { $p[$view][$device]=$v[$device]; }
        }
        if (isset($v['present'])) {
            $p[$view]['fields']=array_values(array_intersect(keys($v['fields'] ?? []),array_keys(directory_fields())));
            if (is_array($v['order'] ?? null)) {
                $original=array_flip($p[$view]['fields']);
                $positions=$v['order'];
                usort($p[$view]['fields'],fn($a,$b)=>(absint($positions[$a]??9999)<=>absint($positions[$b]??9999)) ?: ($original[$a]<=>$original[$b]));
            }
        }
    }
    if (is_array($raw['full']['order']??null)) {
        $all=array_values(array_unique(array_merge($p['full']['fields'],array_keys(directory_fields()))));
        $original=array_flip($all); $positions=$raw['full']['order'];
        usort($all,fn($a,$b)=>(absint($positions[$a]??9999)<=>absint($positions[$b]??9999)) ?: ($original[$a]<=>$original[$b]));
        $p['full']['all_order']=$all;
    } elseif (is_array($raw['full']['all_order']??null)) {
        $p['full']['all_order']=array_values(array_intersect(keys($raw['full']['all_order']),array_keys(directory_fields())));
    }
    return $p;
}
function directory_design() {
    $saved=get_option('fh_directory_design', []);
    if (!is_array($saved) || !$saved) { return directory_design_defaults(); }
    foreach (['card','quick','full'] as $view) { if (is_array($saved[$view] ?? null)) { $saved[$view]['present']=1; } }
    return directory_design_clean($saved);
}
function directory_view_fields($p,$view) {
    if ($view==='full' && $p['full_all']) {
        return array_values(array_unique(array_merge($p['full']['all_order']??$p['full']['fields'],array_keys(directory_fields()))));
    }
    return $p[$view]['fields'];
}
function degree_rank($degree) {
    $s=strtolower(trim((string)$degree));
    if (preg_match('/pursu|ongoing|appearing|in progress|candidate|enrolled|studying|not completed/i',$s)) { return 0; }
    $s=preg_replace('/[.\s\-]+/','',$s);
    if (preg_match('/^(phd|dphil|doctorofphilosophy|doctorate|dsc|edd|deng)/',$s)) { return 50; }
    if (preg_match('/^(mphil|masterofphilosophy)/',$s)) { return 40; }
    if (preg_match('/^(mtech|meng|msc|mca|mba|mcom|me(?:\(|$)|ma(?:\(|$)|master)/',$s)) { return 30; }
    if (preg_match('/^(pgdiploma|postgraduatediploma|pgd)/',$s)) { return 25; }
    if (preg_match('/^(btech|beng|bsc|bca|bba|bcom|be(?:\(|$)|ba(?:\(|$)|bachelor)/',$s)) { return 20; }
    if (preg_match('/^diploma/',$s)) { return 10; }
    return 0;
}
function highest_qualification($id) {
    $override=meta($id,'_fh_highest_qualification','');
    if ($override !== '') { return $override; }
    $best=''; $rank=0;
    foreach (meta($id,'_fh_qualification') as $q) {
        $r=degree_rank($q['degree'] ?? '');
        if ($r>$rank) {
            $rank=$r;
            $best=trim($q['degree'].(!empty($q['specialization']) ? ' ('.$q['specialization'].')' : ''));
        }
    }
    if ($rank) { return $best; }
    // Legacy summary: only recognize clear degree tokens. Never assume the first is highest.
    $summary=meta($id,'_fh_profile')['qualification'] ?? '';
    foreach (preg_split('/[,;\n]+/', $summary) as $item) {
        $r=degree_rank($item);
        if ($r>$rank) { $rank=$r; $best=trim($item); }
    }
    return $best;
}
function directory_experience_hash($id) {
    $profile=meta($id,'_fh_profile');
    return hash('sha256',wp_json_encode([meta($id,'_fh_period'),meta($id,'_fh_balance'),$profile['joining'] ?? '',$profile['leaving'] ?? '']));
}
function directory_experience_verified($id) {
    $hash=meta($id,'_fh_experience_verified','');
    return is_string($hash) && $hash!=='' && hash_equals($hash,directory_experience_hash($id));
}
function directory_profile_controls($id) {
    echo '<div id="fh-experience-approval"></div>';
    section('Public profile presentation — experience review','Review the calculated experience below. Select approve and click Update to publish it where permitted. These options do not change the underlying records.');
    field('fh_highest_qualification','Highest completed qualification (optional override)',meta($id,'_fh_highest_qualification',''));
    $verified=directory_experience_verified($id);
    echo '<p><strong>Experience publication: '.($verified?'Verified for public display':'Not verified for public display').'</strong></p>';
    foreach (array_merge(categories(),['total']) as $k) {
        $value=format_exp(faculty_exp($id,$k),'detail');
        if ($value!=='') { echo '<p>'.esc_html(fields()[$k].': '.$value).'</p>'; }
    }
    foreach (meta($id,'_fh_balance') as $balance) {
        foreach (meta($id,'_fh_period') as $period) {
            if (($balance['category'] ?? '')===($period['category'] ?? '') && !empty($period['start']) && !empty($balance['asof']) && $period['start'] < $balance['asof']) {
                echo '<p style="color:#8a4b00"><strong>Review possible overlap:</strong> '.esc_html(fields()[$balance['category']] ?? 'Experience').' has a period beginning before its opening balance date. Confirm whether the historical amount already includes that period.</p>';
                break;
            }
        }
    }
    echo '<p class="description">Check all dated periods and opening balances. Existing approximate values remain marked. Do not verify overlapping or unconfirmed histories without checking the calculated total. Verification expires when experience inputs change.</p>';
    dropdown('fh_experience_review','Experience review action','keep',['keep'=>'Keep current approval (expires if inputs change)','verify'=>'I have checked the records and approve public experience','revoke'=>'Revoke experience approval']);
    echo '<input type="hidden" name="fh_display_controls" value="1">';
    end_section();
}
add_action('save_post_fh_faculty', __NAMESPACE__.'\\directory_save_profile_controls', 20, 2);
function directory_save_profile_controls($id,$post) {
    if (!allowed() || !input('fh_complete') || !input('fh_display_controls') || wp_is_post_revision($id) || wp_is_post_autosave($id) || !wp_verify_nonce(txt(input('fh_nonce')),'fh_save_'.$id)) { return; }
    update_post_meta($id,'_fh_highest_qualification',txt(input('fh_highest_qualification')));
    $action=input('fh_experience_review');
    if ($action==='verify') {
        update_post_meta($id,'_fh_experience_verified',directory_experience_hash($id));
        audit('experience publication approved',['id'=>$id]);
    } elseif ($action==='revoke') {
        delete_post_meta($id,'_fh_experience_verified');
        audit('experience publication revoked',['id'=>$id]);
    }
    invalidate();
    $plan=get_option('fh_directory',[]); if (!empty($plan['pages'])) { purge_directory($plan); }
}
function directory_display_data($post,$p,$view,$cfg=null) {
    $selected=directory_view_fields($p,$view);
    $safe=['photo','designation','department','qualification','highest_qualification','interests','email'];
    if (!$p['expanded']) { $selected=array_values(array_intersect($selected,$safe)); }
    if (!directory_experience_verified($post->ID)) { $selected=array_values(array_diff($selected,array_merge(categories(),['total']))); }
    $d=public_data($post,$p['format'],$cfg,array_values(array_diff($selected,['highest_qualification'])));
    if ($d && in_array('highest_qualification',$selected,true) && field_permitted($post->ID,'qualification',$cfg)) {
        $v=highest_qualification($post->ID);
        if ($v!=='') { $d['highest_qualification']=$v; }
    }
    return $d;
}
// The same diagnostic is used in the preview and saved-profile inspector.
function directory_display_status($post,$p,$view,$key,$data,$cfg=null) {
    if (isset($data[$key])) { return 'Included'; }
    if (!is_public($post)) { return 'Not public'; }
    $cfg=$cfg??config(); $id=$post->ID;
    $policy=$key==='highest_qualification'?'qualification':$key;
    if (!field_permitted($id,$policy,$cfg)) {
        $layers=['Global'=>$cfg['hidden']];
        foreach (term_ids($id,'fh_department') as $dep) { $term=function_exists('get_term')?get_term($dep,'fh_department'):null; $name=is_object($term)&&isset($term->name)?$term->name:'#'.$dep; $layers['Department '.$name]=$cfg['scopes']['department:'.$dep]??[]; }
        $layers['Individual profile']=meta($id,'_fh_hidden');
        $reasons=visibility_layers($policy,$layers);
        return 'Hidden: '.($reasons?implode('; ',$reasons):'private or outside field scope');
    }
    if (!in_array($key,directory_view_fields($p,$view),true)) { return 'Not selected for this view'; }
    if (!$p['expanded']&&!in_array($key,['photo','designation','department','qualification','highest_qualification','interests','email'],true)) { return 'Basic-only publication mode'; }
    if (in_array($key,array_merge(categories(),['total']),true)) {
        if (!faculty_exp($id,$key)['recorded']) { return 'No experience data'; }
        if (!directory_experience_verified($id)) { return 'Experience review required'; }
    }
    return 'No public data';
}
function directory_recommended_fields($view) {
    return directory_design_defaults()[$view]['fields'];
}
// Fictional sample data never reads or writes faculty records.
function directory_sample_data() {
    return ['name'=>'Dr. Alex Morgan','photo'=>true,'designation'=>'Associate Professor','department'=>'Computer Engineering','highest_qualification'=>'PhD (Computer Science)','total'=>'≈ 12 years 6 months','teaching'=>'≈ 10 years 6 months','industry'=>'2 years','qualification'=>"PhD · Example University · Computer Science · 2021\nM.Tech · Example Institute · Computing · 2015\nB.E. · Example College · Engineering · 2012",'interests'=>'Artificial Intelligence, Data Science, Cybersecurity','subjects'=>'Machine Learning, Python Programming','responsibilities'=>'Research coordinator','email'=>'faculty@example.invalid','phone'=>'123','links'=>['orcid'=>'#','scholar'=>'#','scopus'=>'#'],'url'=>'#','bio'=>'Example academic profile. This information is fictional.'];
}
function directory_template_thumbnail($key,$view) {
    // Schematic, not a screenshot; actual renderer preview appears below.
    $dark=in_array($key,['academic','modern_portfolio','sidebar','accordion','feature'],true);
    $vertical=in_array($key,['vertical','modern','classic','cv'],true);
    $small=$view==='card';
    $s='<svg viewBox="0 0 180 108" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg"><rect x="1" y="1" width="178" height="106" rx="6" fill="#f5f7fa" stroke="#cbd5e1"/>';
    if($key==='compact' && $view==='card') return $s.'<rect x="8" y="18" width="164" height="72" rx="5" fill="white" stroke="#dce4ed"/><rect x="15" y="26" width="28" height="34" rx="3" fill="#acc1d4"/><path d="M50 30h91M50 40h76M50 49h57M50 60h83" stroke="#416d91" stroke-width="4"/><rect x="15" y="70" width="70" height="12" rx="3" fill="#195b98"/><rect x="92" y="70" width="70" height="12" rx="3" fill="white" stroke="#195b98"/></svg>';
    if($key==='minimal') return $s.'<rect x="8" y="7" width="164" height="94" fill="white" stroke="#a4b6c6"/><rect x="15" y="14" width="25" height="30" fill="#acc1d4"/><path d="M47 20h95M47 32h64M15 55h110M15 66h87" stroke="#416d91" stroke-width="4"/><path d="M15 82h150" stroke="#ccd8e4"/><path d="M20 90h45M90 90h45" stroke="#195b98" stroke-width="3"/></svg>';
    if($key==='sidebar') return $s.'<rect x="7" y="7" width="53" height="94" rx="4" fill="#173b57"/><circle cx="33" cy="27" r="12" fill="#a9c4d7"/><path d="M17 47h33M17 56h27M17 66h33" stroke="#d9e7ef" stroke-width="4"/><rect x="67" y="7" width="106" height="29" rx="4" fill="white" stroke="#dce4ed"/><rect x="67" y="41" width="106" height="29" rx="4" fill="white" stroke="#dce4ed"/><rect x="67" y="75" width="106" height="26" rx="4" fill="white" stroke="#dce4ed"/><path d="M76 16h67M76 25h83M76 50h72M76 59h54M76 84h73M76 92h63" stroke="#8aa5bb" stroke-width="4"/></svg>';
    $bg=$dark?'#173b57':'#ffffff';$ink=$dark?'#e2eef7':'#30516c';
    $s.='<rect x="7" y="7" width="166" height="'.($vertical?54:42).'" rx="4" fill="'.$bg.'" stroke="#dce4ed"/>';
    if($vertical) $s.='<circle cx="90" cy="23" r="12" fill="#acc1d4"/><path d="M53 42h74M65 51h50" stroke="'.$ink.'" stroke-width="4"/>';
    else $s.='<rect x="14" y="13" width="28" height="30" rx="4" fill="#acc1d4"/><path d="M50 19h92M50 29h70M50 38h58" stroke="'.$ink.'" stroke-width="4"/>';
    if($key==='modern_portfolio'||$key==='feature') $s.='<rect x="7" y="54" width="80" height="18" rx="3" fill="#d8e6f2"/><rect x="93" y="54" width="80" height="18" rx="3" fill="#d8e6f2"/><path d="M20 63h52M106 63h52" stroke="#416d91" stroke-width="4"/><rect x="7" y="77" width="166" height="24" rx="3" fill="white" stroke="#dce4ed"/><path d="M16 85h71M16 94h132" stroke="#9eb2c4" stroke-width="3"/>';
    elseif($key==='accordion') {foreach([54,70,86] as $y)$s.='<rect x="7" y="'.$y.'" width="166" height="13" rx="3" fill="white" stroke="#dce4ed"/><path d="M15 '.($y+7).'h85" stroke="#416d91" stroke-width="3"/><path d="M158 '.($y+5).'l4 4 4 -4" stroke="#416d91" fill="none"/>';}
    elseif($small) $s.='<path d="M16 69h92M16 78h71" stroke="#8aa5bb" stroke-width="4"/><rect x="16" y="87" width="69" height="12" rx="3" fill="#195b98"/><rect x="91" y="87" width="69" height="12" rx="3" fill="white" stroke="#195b98"/>';
    elseif($key==='academic') $s.='<rect x="7" y="54" width="166" height="20" rx="3" fill="white" stroke="#dce4ed"/><rect x="7" y="79" width="80" height="22" rx="3" fill="white" stroke="#dce4ed"/><rect x="93" y="79" width="80" height="22" rx="3" fill="white" stroke="#dce4ed"/><path d="M15 63h106M15 88h51M101 88h51" stroke="#8aa5bb" stroke-width="4"/>';
    else $s.='<path d="M15 70h148M15 84h148M15 98h148" stroke="#d2dce6"/><path d="M16 66h45M76 66h74M16 80h45M76 80h74M16 94h45M76 94h74" stroke="#8aa5bb" stroke-width="3"/>';
    return $s.'</svg>';
}
function directory_template_gallery($p,$view,$title) {
    echo '<details class="fh-template-box fh-template-gallery" data-fh-gallery="'.esc_attr($view).'"'.($view==='full'?' open':'').'><summary><strong>'.esc_html($title).'</strong></summary><input type="hidden" name="'.$view.'[present]" value="1">';
    echo '<div class="fh-gallery-tabs" role="group" aria-label="Choose preview device"><button type="button" class="button" data-fh-device="desktop" aria-pressed="true">Desktop / tablet</button> <button type="button" class="button" data-fh-device="mobile" aria-pressed="false">Mobile</button></div>';
    foreach(['desktop'=>'Desktop / tablet','mobile'=>'Mobile (below 768 px)'] as $device=>$label) {
        echo '<fieldset class="fh-gallery-device" data-fh-device-panel="'.$device.'"><legend>'.esc_html($label).'</legend><div class="fh-template-options">';
        foreach(directory_templates($view) as $key=>$name) {
            echo '<label class="fh-template-option"><input type="radio" name="'.$view.'['.$device.']" value="'.esc_attr($key).'" '.checked($p[$view][$device],$key,false).'>'.directory_template_thumbnail($key,$view).'<span>'.esc_html($name).'</span></label>';
        }
        echo '</div></fieldset>';
    }
    echo '<p class="description"><strong>Sample preview — fictional data.</strong> Choose a thumbnail to preview the layout. Sample content and experience values are fictional; appearance changes are previewed here. The faculty preview below uses actual field permissions and display format. No changes go live until saved.</p><div class="fh-gallery-preview"><iframe title="'.esc_attr($title.' sample template preview').'" sandbox="" loading="lazy"></iframe></div>';
    // Reuse the public renderer, with a local placeholder portrait and no external URLs.
    foreach(directory_templates($view) as $key=>$name) {
        $sample=$p; $sample[$view]['desktop']=$key; $sample[$view]['mobile']=$key; $sample[$view]['fields']= $view==='card'?['photo','designation','department','highest_qualification','total']:array_values(array_intersect(array_keys(directory_sample_data()),array_keys(directory_fields()))); $sample['full_all']=false;
        $d=directory_sample_data(); if($view==='quick') unset($d['qualification'],$d['bio']);
        echo '<template data-fh-sample="'.esc_attr($key).'"><main class="fhr fhr-v2" style="'.esc_attr(directory_style($sample).($view==='quick'?';max-width:640px':'')).'">';
        if($view==='card') {echo '<div class="fhr-grid fhr-preview-grid">';directory_card(0,$d,[],$sample,false);echo '</div>';}
        else directory_profile_content(0,$d,$sample,$view);
        echo '</main></template>';
    }
    echo '</details>';
}
function directory_design_admin() {
    $p=directory_design(); $cfg=config();
    section('Faculty display settings','Manage global permissions, field selection and device templates in one place. Department and individual privacy exceptions still take precedence.');
    if (!$p['expanded']) { echo '<div class="notice notice-warning inline"><p><strong>Experience and other expanded fields are currently blocked.</strong> Your saved publication mode is Basic only. Choose Selected public fields below, confirm approval and save. Experience must also be reviewed on the faculty record.</p></div>'; }
    echo '<p><a class="button" href="'.esc_url(admin_link('fh-controls')).'">Department exceptions &amp; faculty diagnostics</a> <a class="button" href="'.esc_url(admin_link('fh-design',['legacy'=>1])).'">Advanced: legacy shortcode presets</a></p>';
    open_form('directory_design','fh-design');
    echo '<input type="hidden" name="matrix_token" value="'.esc_attr(visibility_matrix_token($cfg,'')).'">';
    echo '<nav class="fh-studio-nav" aria-label="Design Studio sections"><a href="#fh-studio-fields">Field display</a><a href="#fh-studio-templates">Visual templates</a><a href="#fh-studio-appearance">Appearance</a><a href="#fh-studio-preview">Faculty preview</a><a href="#fh-studio-save">Save settings</a></nav><h3>1. Publication mode</h3>';
    dropdown('expanded','Public directory mode',$p['expanded']?'1':'0',['1'=>'Selected public fields (recommended)','0'=>'Basic only (restrict expanded information)']);
    echo '<p class="description">Selected public fields permits the choices in the table below. Unverified experience, unapproved research works, private fields and migration evidence remain protected.</p>';
    echo '<h3 id="fh-studio-fields">2. What should appear?</h3><p>One row per field. Allow means eligible for publication; a check in a view includes it when data and privacy rules permit. Name is always shown.</p>';
    tick('full_all','Full profile: automatically include every populated, permitted public field',$p['full_all']);
    echo '<div class="fh-display-tools"><button type="button" class="button" data-fh-recommended>Use recommended field selection</button> <button type="button" class="button" data-fh-order-toggle aria-expanded="false">Show field order</button> <button type="button" class="button" data-fh-global-exp="allow">Allow all experience</button> <button type="button" class="button" data-fh-global-exp="hide">Hide all experience</button></div>';
    echo '<p class="description">Recommended selection changes view checkboxes only; no privacy or faculty records are changed. Order numbers are optional; identity fields remain in the header.</p>';
    echo '<div class="fh-vis-tablewrap"><table class="widefat striped fh-display-matrix '.($p['full_all']?'fh-full-auto':'').'"><thead><tr><th>Field</th><th>All faculty permission</th><th>Directory card</th><th>Quick view</th><th>Full profile</th></tr></thead><tbody>';
    $all=directory_fields();
    $orders=[]; foreach (['card','quick','full'] as $view) { $orders[$view]=array_flip(array_values(array_unique(array_merge($view==='full'&&isset($p['full']['all_order'])?$p['full']['all_order']:$p[$view]['fields'],array_keys($all))))); }
    foreach ($all as $key=>$label) {
        $private=str_starts_with($key,'custom_')&&empty($cfg['custom'][substr($key,7)]['public']);
        echo '<tr data-field="'.esc_attr($key).'" data-private="'.($private?'1':'0').'"><th scope="row">'.esc_html($key==='qualification'?'All qualifications':$label).'</th><td>';
        if ($key==='highest_qualification') { echo '<span>Follows qualifications</span>'; }
        else { visibility_select('global',$key,$label,in_array($key,$cfg['hidden'],true)); }
        if ($private) { echo '<small>Private custom field</small>'; }
        echo '<small class="fh-display-rule"></small></td>';
        foreach (['card'=>'Directory card','quick'=>'Quick view','full'=>'Full profile'] as $view=>$title) {
            $selected=in_array($key,$p[$view]['fields'],true); $recommended=in_array($key,directory_recommended_fields($view),true);
            echo '<td><span class="fh-display-control '.($view==='full'?'fh-full-control':'').'"><input type="checkbox" name="'.$view.'[fields][]" value="'.esc_attr($key).'" aria-label="'.esc_attr($label.' — '.$title).'" data-recommended="'.($recommended?'1':'0').'" '.checked($selected,true,false).'><label class="fh-display-order" hidden>Order <input type="number" min="1" max="9999" name="'.$view.'[order]['.esc_attr($key).']" value="'.($orders[$view][$key]+1).'" aria-label="'.esc_attr($label.' order — '.$title).'"></label></span>';
            if ($view==='full') { echo '<span class="fh-full-auto-note">Auto</span>'; }
            echo '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
    echo '<h3 id="fh-studio-templates">3. Visual templates</h3><p>Open a view, choose Desktop or Mobile, then click a visual template. The fictional preview changes immediately, before saving.</p><div class="fh-template-grid fh-template-library">';
    foreach (['card'=>'Directory card','quick'=>'Quick view','full'=>'Full profile'] as $view=>$title) directory_template_gallery($p,$view,$title);
    echo '</div><details id="fh-studio-appearance" class="fh-panel"><summary><strong>Appearance and spacing</strong></summary><div class="fh-form-grid">';
    dropdown('format','Experience format',$p['format'],['ym'=>'Years and months','years'=>'Completed years','detail'=>'Years months days','decimal'=>'Decimal','compact'=>'Compact','plus'=>'Years+']);
    foreach (['desktop_columns'=>'Desktop columns','tablet_columns'=>'Tablet columns','mobile_columns'=>'Mobile columns','radius'=>'Corner radius','photo'=>'Card portrait size','gap'=>'Card gap','padding'=>'Card padding'] as $key=>$label) { field($key,$label,$p[$key],'number'); }
    field('accent','Accent color',$p['accent'],'color'); echo '</div><h4>Portfolio appearance</h4><p class="description">Template defaults preserve the existing styles. Explicit choices override template styling; highlights apply to new portfolio templates.</p><input type="hidden" name="visual[present]" value="1"><div class="fh-form-grid">';
    foreach(['header'=>['Header background',['template'=>'Template default','solid'=>'Dark solid','gradient'=>'Dark gradient','light'=>'Light']],'shape'=>['Photograph shape',['template'=>'Template default','circle'=>'Circle','rounded'=>'Rounded rectangle','square'=>'Square']],'highlights'=>['Experience highlights',['icons'=>'Icon and value','numbers'=>'Value and label','text'=>'Plain text']],'qualification'=>['Qualification layout',['template'=>'Template default','timeline'=>'Timeline','table'=>'Structured rows','list'=>'List']],'interests'=>['Research interests',['template'=>'Template default','tags'=>'Tags','plain'=>'Plain text']],'sections'=>['Section layout',['template'=>'Template default','single'=>'Single column','two'=>'Two columns on desktop','adaptive'=>'Adaptive grid']],'platforms'=>['Academic links',['icons'=>'Platform initials','text'=>'Text only']]] as $k=>[$label,$opts]) dropdown('visual['.$k.']',$label,$p['visual'][$k],$opts);
    field('visual[desktop_photo]','New portfolio portrait size — desktop',$p['visual']['desktop_photo'],'number');field('visual[mobile_photo]','New portfolio portrait size — mobile',$p['visual']['mobile_photo'],'number');
    tick('visual[section_icons]','Show section icons on new portfolio templates',$p['visual']['section_icons']);tick('visual[print]','Enable print profile button',$p['visual']['print']);echo '</div></details>';
    $plan=get_option('fh_directory',[]); $choices=[];
    foreach (records('fh_faculty','publish') as $post) { if (is_public($post) && (!$plan || in_array($post->ID,$plan['ids'],true))) { $choices[$post->ID]=$post->post_title; } }
    if ($choices) {
        $member=absint($_GET['faculty']??0); if (!isset($choices[$member])) { $member=array_key_first($choices); }
        echo '<h3 id="fh-studio-preview">4. Preview and diagnose</h3><p class="description">Administrator-only preview of unsaved choices. Department and individual restrictions remain. No changes are published until you save.</p><div class="fh-form-grid">';
        dropdown('preview_member','Faculty member',$member,$choices);
        dropdown('preview_view','Preview view','card',['card'=>'Directory card','quick'=>'Quick view','full'=>'Full profile']);
        dropdown('preview_width','Viewport','desktop',['desktop'=>'Desktop','tablet'=>'Tablet','mobile'=>'Mobile']);
        echo '</div><div id="fh-live-diagnostic" class="fh-diagnostic" role="status" aria-live="polite">Loading preview diagnostics…</div><p><a id="fh-review-experience-link" class="button" target="_blank" rel="noopener noreferrer" href="'.esc_url(admin_url('post.php?post='.$member.'&action=edit#fh-experience-approval')).'">Review / approve this faculty experience</a> <a id="fh-inspect-link" class="button" target="_blank" rel="noopener noreferrer" href="'.esc_url(admin_link('fh-controls',['faculty'=>$member])).'">Inspect saved restrictions</a> <button type="button" class="button" id="fh-refresh-preview">Refresh preview</button></p><div class="fh-live-preview-wrap"><iframe title="Live directory design preview" id="fh-live-design-preview" sandbox="" style="width:100%;height:420px;border:1px solid #ccd0d4"></iframe></div>';
    }
    if (!$choices) echo '<p id="fh-studio-preview" class="description">No published faculty yet. The fictional template previews above are available without faculty records.</p>';
    echo '<span id="fh-studio-save"></span>';
    tick('confirm_allow','I confirm newly allowed or newly expanded information is approved for public display (required when widening access).');
    echo '<p class="description">Saving updates the global permissions and the three live views together. Existing department exceptions and faculty data are preserved.</p>';
    close_form('Save faculty display settings'); end_section();
}
function directory_combined_settings($raw,$cfg,$old) {
    if (!isset($raw['expanded']) || !in_array($raw['expanded'],['0','1',0,1],true)) { return ['error'=>'Choose a publication mode.']; }
    foreach (['card','quick','full'] as $view) { if (!isset($raw[$view]['present'])) { return ['error'=>'Incomplete view configuration.']; } }
    $p=directory_design_clean($raw);
    $confirmed=($raw['confirm_allow']??'')==='1';
    if (!$old['expanded'] && $p['expanded'] && !$confirmed) { return ['error'=>'Confirm approved public information before enabling selected public fields.']; }
    $result=visibility_matrix_apply($cfg,'',$raw['global']??[],[],$raw['matrix_token']??'', $confirmed);
    if (isset($result['error'])) { return $result; }
    return ['design'=>$p,'config'=>$result['config']];
}
function directory_design_save() {
    if (!input('complete')) { wp_die('Incomplete directory design form.'); }
    $cfg=config(); $result=directory_combined_settings(wp_unslash($_POST),$cfg,directory_design());
    if (isset($result['error'])) { wp_die(esc_html($result['error']),'Settings not saved',['response'=>400,'back_link'=>true]); }
    if ($cfg!==$result['config']) { set_config($result['config']); audit('global visibility updated in display settings',['previous_global'=>$cfg['hidden']]); }
    update_option('fh_directory_design',$result['design'],false);
    audit('live directory design saved'); invalidate();
    $plan=get_option('fh_directory',[]); if (!empty($plan['pages'])) { purge_directory($plan); }
    wp_safe_redirect(admin_link('fh-design',['faculty'=>absint(input('preview_member',0)),'fh_notice'=>'Faculty display settings saved.'])); exit;
}
add_action('wp_ajax_fh_live_design_preview', __NAMESPACE__.'\\directory_design_preview');
function directory_design_preview() {
    guard(); check_ajax_referer('fh_action','_wpnonce');
    $post=get_post(absint(input('preview_member')));
    $plan=get_option('fh_directory',[]);
    if (!is_public($post) || ($plan && !in_array($post->ID,$plan['ids'],true))) { wp_send_json_error('Profile unavailable',404); }
    $view=txt(input('preview_view')); if (!in_array($view,['card','quick','full'],true)) { $view='card'; }
    $raw=wp_unslash($_POST); $p=directory_design_clean($raw); $cfg=config();
    // Unsaved privacy choices may be previewed only in this administrator-only endpoint.
    $r=visibility_matrix_apply($cfg,'',$raw['global']??[],[],$raw['matrix_token']??'',true);
    if (isset($r['error'])) { wp_send_json_error($r['error'],400); }
    $cfg=$r['config'];
    $d=directory_display_data($post,$p,$view,$cfg);
    $d['url']='#';
    ob_start();
    echo '<main class="fhr fhr-v2" style="'.esc_attr(directory_style($p)).'">';
    if ($view==='card') { echo '<div class="fhr-grid fhr-preview-grid">'; directory_card($post->ID,$d,[],$p,false); echo '</div>'; }
    else { directory_profile_content($post->ID,$d,$p,$view,input('preview_width')==='mobile'?'mobile':'desktop'); }
    echo '</main>';
    $html=ob_get_clean(); $diagnostic=[];
    foreach (directory_fields() as $key=>$label) {
        if (in_array($key,directory_view_fields($p,$view),true)||$key==='total') {
            $diagnostic[]=['field'=>$label,'status'=>directory_display_status($post,$p,$view,$key,$d,$cfg)];
        }
    }
    wp_send_json_success(['html'=>$html,'diagnostic'=>$diagnostic,'experience_verified'=>directory_experience_verified($post->ID),'edit_url'=>admin_url('post.php?post='.$post->ID.'&action=edit#fh-experience-approval'),'inspector_url'=>admin_link('fh-controls',['faculty'=>$post->ID])]);
}
function directory_style($p) {
    return '--fhr-accent:'.$p['accent'].';--fhr-radius:'.$p['radius'].'px;--fhr-photo:'.$p['photo'].'px;--fhr-gap:'.$p['gap'].'px;--fhr-padding:'.$p['padding'].'px;--fhr-desktop:'.$p['desktop_columns'].';--fhr-tablet:'.$p['tablet_columns'].';--fhr-mobile:'.$p['mobile_columns'].';--fhr-profile-photo:'.$p['visual']['desktop_photo'].'px;--fhr-profile-photo-mobile:'.$p['visual']['mobile_photo'].'px';
}
function directory_template_class($p,$view) {
    return 'fhr-'.$view.'-desktop-'.$p[$view]['desktop'].' fhr-'.$view.'-mobile-'.$p[$view]['mobile'].' '.directory_visual_classes($p);
}
function directory_visual_classes($p) {
    $v=$p['visual']??directory_design_defaults()['visual']; $classes=[];
    foreach(['header','shape','highlights','qualification','interests','sections','platforms'] as $k) $classes[]='fhr-opt-'.$k.'-'.$v[$k];
    $classes[]=$v['section_icons']?'fhr-opt-section-icons':'fhr-opt-no-section-icons';
    return implode(' ',$classes);
}
function directory_field($k,$v) {
    if ($k==='highest_qualification') { return '<div class="fh-field fh-field-highest_qualification"><span>Highest qualification</span>'.esc_html($v).'</div>'; }
    if ($k==='links') {
        $labels=['orcid'=>'ORCID','scholar'=>'Google Scholar','scopus'=>'Scopus','wos'=>'Web of Science','researchgate'=>'ResearchGate','website'=>'Professional website'];
        $html='<div class="fh-field fh-field-links"><span>Academic profile links</span><div class="fhr-academic-links">';
        foreach ($v as $key=>$url) { if (isset($labels[$key]) && esc_url($url)) { $html.='<a href="'.esc_url($url).'" rel="noopener noreferrer"><span class="fhr-platform-mark fhr-platform-'.esc_attr($key).'" aria-hidden="true">'.esc_html(['orcid'=>'iD','scholar'=>'G','scopus'=>'S','wos'=>'W','researchgate'=>'RG','website'=>'↗'][$key]).'</span>'.esc_html($labels[$key]).'</a>'; } }
        return $html.'</div></div>';
    }
    if ($k==='qualification') {
        $html='<div class="fh-field fh-field-qualification"><span>Qualifications</span><ul class="fhr-qual-list">';
        foreach(explode("\n",$v) as $line) {
            $parts=explode(' · ',$line); $html.='<li><span class="fhr-qual-degree">'.esc_html(array_shift($parts)).'</span>';
            foreach($parts as $part) $html.='<span class="fhr-qual-sep"> · </span><span class="fhr-qual-part">'.esc_html($part).'</span>';
            $html.='</li>';
        }
        return $html.'</ul></div>';
    }
    if($k==='interests') {
        $html='<div class="fh-field fh-field-interests"><span>Research interests</span><div class="fhr-interest-list">';
        foreach(explode(',',$v) as $i=>$part) $html.=($i?'<span class="fhr-tag-sep">, </span>':'').'<span class="fhr-interest-tag">'.nl2br(esc_html(trim($part))).'</span>';
        return $html.'</div></div>';
    }
    return field_html($k,$v);
}
function directory_identity($id,$d,$heading='h2') {
    echo '<div class="fhr-identity">';
    if($id===0 && isset($d['photo'])) echo '<svg class="fhr-photo fhr-sample-photo" viewBox="0 0 100 120" role="img" aria-label="Fictional portrait placeholder"><rect width="100" height="120" fill="#dce8f2"/><circle cx="50" cy="39" r="22" fill="#8ba9c2"/><path d="M10 120v-11a40 40 0 0 1 80 0v11" fill="#587b98"/></svg>';
    else review_photo($id,$d);
    echo '<div class="fhr-summary"><'.$heading.'>'.esc_html($d['name']).'</'.$heading.'>';
    if (isset($d['designation'])) { echo '<div class="fhr-role">'.esc_html($d['designation']).'</div>'; }
    if (isset($d['department'])) { echo '<p>'.esc_html($d['department']).'</p>'; }
    echo '</div></div>';
}
function directory_card($id,$d,$quick,$p,$with_dialog=true) {
    $dept=$d['groups'] ?? [];
    echo '<article class="fhr-card '.esc_attr(directory_template_class($p,'card')).'" data-collection="'.esc_attr($d['collection'] ?? '').'" data-depts="'.esc_attr(wp_json_encode($dept)).'" data-lead="'.(int)($d['lead'] ?? 0).'" data-search="'.esc_attr(search_text($d).' '.($d['highest_qualification'] ?? '')).'">';
    directory_identity($id,$d);
    echo '<div class="fhr-card-fields">';
    foreach (directory_view_fields($p,'card') as $k) { if (!in_array($k,['photo','designation','department'],true) && isset($d[$k])) { echo directory_field($k,$d[$k]); } }
    echo '</div><div class="fhr-links"><a href="'.esc_url($d['url']).'">View profile</a><button type="button" data-open="fhr-'.(int)$id.'">Quick view</button></div>';
    if ($with_dialog) {
        echo '<dialog id="fhr-'.(int)$id.'" aria-label="'.esc_attr($quick['name']).'"><div class="fhr-dialog-bar"><strong>Faculty overview</strong><button type="button" class="fhr-close" autofocus>Close</button></div><div class="fhr-dialog-body">';
        directory_profile_content($id,$quick,$p,'quick');
        echo '</div><div class="fhr-dialog-footer"><a href="'.esc_url($d['url']).'">View full profile →</a></div></dialog>';
    }
    echo '</article>';
}
function directory_profile_content($id,$d,$p,$view,$preview_device=null) {
    $templates=[$p[$view]['desktop'],$p[$view]['mobile']];
    $new=array_intersect($templates,['modern_portfolio','sidebar','cv','accordion']);
    $accordion=in_array('accordion',$templates,true);
    $highlights=array_intersect($templates,['modern_portfolio','sidebar','accordion']);
    echo '<article class="fhr-portfolio fhr-'.esc_attr($view).' '.esc_attr(directory_template_class($p,$view)).'">';
    echo '<div class="fhr-profile-header">';
    directory_identity($id,$d,$view==='full'?'h1':'h2');
    $selected=directory_view_fields($p,$view);
    $highlight_keys=array_values(array_filter(['highest_qualification','total','teaching'],fn($k)=>in_array($k,$selected,true)&&isset($d[$k])));
    if($highlights && $highlight_keys) {
        echo '<div class="fhr-highlights">';
        foreach($highlight_keys as $key) echo '<div class="fhr-highlight"><span class="fhr-highlight-icon" aria-hidden="true">'.($key==='highest_qualification'?'◇':($key==='total'?'◷':'▤')).'</span>'.directory_field($key,$d[$key]).'</div>';
        echo '</div>';
    }
    if($view==='full'&&!empty($p['visual']['print'])) echo '<button type="button" class="fhr-print" data-fhr-print>Print profile</button>';
    echo '</div>';
    $sections=[
        'Overview'=>['highest_qualification','total','bio'],
        'Educational qualifications'=>['qualification'],
        'Professional experience'=>categories(),
        'Teaching and research'=>['subjects','interests','responsibilities'],
        'Academic profiles and publications'=>['links','publications'],
        'Other academic contributions'=>['academic'],
        'Contact and CV'=>['email','phone','cv'],
    ];
    if ($view==='quick' && !$new) { $sections=['Summary'=>$selected]; }
    else {
        $known=array_merge(...array_values($sections));
        $sections['Additional information']=array_values(array_diff($selected,$known,['photo','designation','department']));
        $order=array_flip($selected);
        uasort($sections,function($a,$b) use($order) { return min(array_map(fn($k)=>$order[$k] ?? PHP_INT_MAX,$a ?: [''])) <=> min(array_map(fn($k)=>$order[$k] ?? PHP_INT_MAX,$b ?: [''])); });
    }
    $icons=['Overview'=>'◇','Educational qualifications'=>'▤','Professional experience'=>'◷','Teaching and research'=>'✧','Academic profiles and publications'=>'▥','Other academic contributions'=>'＋','Contact and CV'=>'✉','Additional information'=>'·','Summary'=>'◇'];
    echo '<div class="fhr-portfolio-content">';
    foreach ($sections as $label=>$keys) {
        $keys=array_values(array_filter($selected,fn($k)=>in_array($k,$keys,true) && !in_array($k,['photo','designation','department'],true) && isset($d[$k])));
        if (!$keys) { continue; }
        $only=$highlights&&!array_diff($keys,$highlight_keys);
        $class='fhr-profile-section'.($only?' fhr-highlight-only':'').($label==='Educational qualifications'?' fhr-qual-section':'');
        $heading='<span class="fhr-section-icon" aria-hidden="true">'.($icons[$label]??'·').'</span>'.esc_html($label);
        if($accordion) echo '<details class="'.esc_attr($class).'"'.(($preview_device && $p[$view][$preview_device]==='accordion') || ($id===0 && $p[$view]['desktop']==='accordion' && $p[$view]['mobile']==='accordion')?'':' open').'><summary>'.$heading.'</summary>';
        else echo '<section class="'.esc_attr($class).'">';
        if ($view==='full'||$new) echo '<h2>'.$heading.'</h2>';
        echo '<div class="fhr-section-body">';
        foreach ($keys as $k) echo directory_field($k,$d[$k]);
        echo '</div>'.($accordion?'</details>':'</section>');
    }
    echo '</div></article>';
}
function render_live_directory($page,$plan) {
    $p=directory_design(); $subset=$plan['main']!==$page; $url=get_permalink($plan['main']);
    $single=absint($_GET['member'] ?? 0);
    $scope=$subset?array_keys($plan['pages'][$page]):$plan['ids'];
    $all=array_values(array_filter(records('fh_faculty','publish'),fn($post)=>in_array($post->ID,$scope,true) && is_public($post)));
    $rank=fn($post)=>$subset?($plan['pages'][$page][$post->ID] ?? PHP_INT_MAX):(meta($post->ID,'_fh_review')['rank'] ?? PHP_INT_MAX);
    usort($all,fn($a,$b)=>($rank($a)<=>$rank($b)) ?: ($a->ID<=>$b->ID));
    $members=[];$departments=[];$collections=[];
    foreach ($all as $post) {
        $id=$post->ID; if ($single && $id!==$single) { continue; }
        $d=directory_display_data($post,$p,$single?'full':'card');
        if (!$d) { continue; }
        $d['url']=add_query_arg('member',$id,$url);
        if ($single) { $members[$id]=[$d,[]]; continue; }
        $d['groups']=isset($d['department'])?term_names($id,'fh_department'):[];
        $d['collection']=isset($d['department'])?(meta($id,'_fh_review')['collection'] ?? ''):'';
        $d['lead']=isset($d['designation']) && in_array('Principal and HODs',term_names($id,'fh_group'),true);
        foreach ($d['groups'] as $dept) { $departments[$dept]=$dept; }
        if ($d['collection']) { $collections[$d['collection']]=$d['collection']; }
        $members[$id]=[$d,directory_display_data($post,$p,'quick')];
    }
    if ($single && !isset($members[$single])) { wp_die('Profile unavailable','',['response'=>404]); }
    natcasesort($departments);
    wp_enqueue_style('fh-review',plugins_url('assets/review.css',FACULTYHUB_FILE),[],VERSION);
    wp_enqueue_style('fh-directory-design',plugins_url('assets/directory-design.css',FACULTYHUB_FILE),['fh-review'],VERSION);
    wp_enqueue_script('fh-review',plugins_url('assets/review.js',FACULTYHUB_FILE),[],VERSION,true);
    if (!wp_is_block_theme()) { get_header(); } else { echo '<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1">'; wp_head(); echo '</head><body>'; wp_body_open(); }
    echo '<main class="fhr fhr-v2" style="'.esc_attr(directory_style($p)).'">';
    if ($single) {
        echo '<a class="fhr-back" href="'.esc_url($url).'">← Faculty directory</a>';
        directory_profile_content($single,$members[$single][0],$p,'full');
    } else {
        if ($subset) { echo '<a href="'.esc_url($url).'">← All faculty</a>'; }
        echo '<h1>'.esc_html($subset?get_the_title($page):'Faculty directory').'</h1><div class="fhr-tools"><label>Search faculty<input type="search" placeholder="Name or visible profile information" id="fhr-search"></label><label>Department<select id="fhr-dept"><option value="">All departments</option>';
        foreach ($departments as $dept) { echo '<option>'.esc_html($dept).'</option>'; }
        echo '</select></label><label'.($subset?' hidden':'').'>View<select id="fhr-view"><option value="">All faculty</option><option value="lead">Principal and HODs</option>';
        foreach ($collections as $c) { echo '<option value="'.esc_attr($c).'">'.esc_html($c).'</option>'; }
        echo '</select></label></div><p id="fhr-count" role="status">'.count($members).' profiles</p><div class="fhr-grid">';
        foreach ($members as $id=>[$d,$quick]) { directory_card($id,$d,$quick,$p); }
        echo '</div>';
    }
    echo '</main>';
    if (!wp_is_block_theme()) { get_footer(); } else { wp_footer(); echo '</body></html>'; }
    exit;
}

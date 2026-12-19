<?php
// Pure fixture tests for the production presentation layer; no live WordPress or institutional data.
namespace {
    define('ABSPATH',__DIR__);
    function add_action(...$args) {}
    function get_option($k,$d=[]) { return $GLOBALS['options'][$k] ?? $d; }
    function absint($x) { return abs((int)$x); }
    function sanitize_hex_color($s) { return is_string($s) && preg_match('/^#[0-9a-f]{6}$/i',$s)?$s:null; }
    function wp_json_encode($x) { return json_encode($x); }
    function esc_html($s) { return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8'); }
    function esc_attr($s) { return esc_html($s); }
    function esc_url($s) { return preg_match('~^(https?://|#)~i',$s)?esc_attr($s):''; }
    function wp_get_attachment_image_url($id,$size) { return 'https://example.invalid/portrait.png'; }
    function get_post_field($k,$id) { return 'example'; }
    function home_url($s) { return 'https://example.invalid/'; }
    function add_query_arg(...$args) { return 'https://example.invalid/?member=1'; }
}
namespace FacultyHub {
    function config() { return $GLOBALS['cfg']; }
    function meta($id,$key,$default=[]) { return $GLOBALS['fixture'][$key] ?? $default; }
    function term_ids($id,$tax) { return [1]; }
    function term_names($id,$tax) { return [$tax==='fh_department'?'Engineering':'Professor']; }
    function keys($x) { return is_array($x)?array_values(array_unique(array_filter($x,'is_string'))):[]; }
    function date_today() { return parse_date('2026-12-18'); }
    function public_works($id) { return [['title'=>'Approved fictional research','url'=>'https://example.invalid/research']]; }
    function review_photo($id,$d) { if(isset($d['photo'])) echo '<img class="fhr-photo" src="data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22100%22 height=%22120%22%3E%3Crect width=%22100%22 height=%22120%22 fill=%22%23ccd8e7%22/%3E%3C/svg%3E" alt="Example portrait">'; }
    require __DIR__.'/../modules/Experience.php';
    require __DIR__.'/../modules/Faculty.php';
    require __DIR__.'/../modules/Visibility.php';
    require __DIR__.'/../modules/PublicView.php';
    require __DIR__.'/../modules/DirectoryDesign.php';
    require __DIR__.'/../modules/VisibilityAdmin.php';
    function check($name,$ok) { if(!$ok) {fwrite(STDERR,"FAIL $name\n"); exit(1);} echo "PASS $name\n"; }
    $GLOBALS['options']=[];
    $GLOBALS['cfg']=['hidden'=>[],'scopes'=>[],'custom'=>['secret'=>['label'=>'Secret','public'=>false],'public'=>['label'=>'Public note','public'=>true]]];
    $GLOBALS['fixture']=['_fh_profile'=>['status'=>'active','photo'=>1,'qualification'=>'BE, MTech, PhD','employee'=>'secret employee','joining'=>'2025-09-01','leaving'=>'','subjects'=>'Programming','interests'=>'AI','orcid'=>'https://example.invalid/orcid','email'=>'prof@example.invalid','phone'=>'123'], '_fh_qualification'=>[['degree'=>'B.E.','specialization'=>'Engineering'],['degree'=>'PhD (Pursuing)'],['degree'=>'M.Tech','specialization'=>'Computing'],['degree'=>'PhD','specialization'=>'Security']], '_fh_period'=>[['category'=>'teaching','start'=>'2025-09-01','end'=>'']], '_fh_balance'=>[['category'=>'teaching','asof'=>'2026-12-18','years'=>15,'months'=>0,'days'=>0,'accrues'=>true]], '_fh_custom'=>['secret'=>'hidden text','public'=>'Fictional public information'], '_fh_hidden'=>[]];
    $post=(object)['ID'=>1,'post_type'=>'fh_faculty','post_status'=>'publish','post_title'=>'Example professor','post_name'=>'example','post_password'=>''];
    $p=directory_design_defaults();
    check('highest completed degree is ranked not entry order',highest_qualification(1)==='PhD (Security)');
    check('ongoing doctorate is not completed',degree_rank('Ph.D. (Pursuing)')===0);
    check('master outranks bachelor',degree_rank('M.E.')>degree_rank('B.E.'));
    $d=directory_display_data($post,$p,'card');
    check('compact default fields',isset($d['highest_qualification']) && !isset($d['qualification']) && !isset($d['total']));
    check('expanded fields off by default',!isset(directory_display_data($post,$p,'full')['subjects']));
    $p['expanded']=true;
    $d=directory_display_data($post,$p,'full');
    check('full view all populated public fields',isset($d['qualification'],$d['subjects'],$d['links'],$d['publications'],$d['custom_public']));
    check('no private employee ID or private custom field',!isset($d['employee'],$d['joining'],$d['leaving'],$d['custom_secret']));
    check('unverified experience withheld',!isset($d['total'],$d['teaching']));
    $GLOBALS['fixture']['_fh_experience_verified']=directory_experience_hash(1);
    $d=directory_display_data($post,$p,'full');
    check('approved experience present and overlap union',isset($d['total']) && strpos($d['teaching'],'15 years')!==false);
    $GLOBALS['cfg']['hidden']=['qualification','total'];
    $d=directory_display_data($post,$p,'card');
    check('global deny covers highest qualification and total',!isset($d['highest_qualification'],$d['total']));
    $GLOBALS['cfg']['hidden']=[]; $GLOBALS['cfg']['scopes']=['department:1'=>['qualification','teaching']];
    $d=directory_display_data($post,$p,'full');
    check('department deny covers derived fields',!isset($d['highest_qualification'],$d['qualification'],$d['teaching'],$d['total']));
    $GLOBALS['cfg']['scopes']=[]; $GLOBALS['fixture']['_fh_hidden']=['qualification'];
    check('individual deny covers highest qualification',!isset(directory_display_data($post,$p,'card')['highest_qualification']));
    $GLOBALS['fixture']['_fh_hidden']=[];
    $GLOBALS['fixture']['_fh_period'][0]['start']='2025-09-02';
    check('experience edits invalidate approval',!directory_experience_verified(1) && !isset(directory_display_data($post,$p,'full')['teaching']));
    $GLOBALS['fixture']['_fh_period'][0]['start']='2025-09-01';
    $GLOBALS['fixture']['_fh_highest_qualification']='Verified qualification';
    check('manual highest override',highest_qualification(1)==='Verified qualification');
    unset($GLOBALS['fixture']['_fh_highest_qualification']);
    $raw=$p;$raw['card']=['desktop'=>'modern','mobile'=>'compact','fields'=>['department','invalid','highest_qualification'],'present'=>1];$raw['desktop_columns']=100;
    $q=directory_design_clean($raw);
    check('responsive templates separately saved', $q['card']['desktop']==='modern' && $q['card']['mobile']==='compact');
    check('unrecognized fields removed and values bounded',$q['card']['fields']===['department','highest_qualification'] && $q['desktop_columns']===5);
    $GLOBALS['options']['fh_directory_design']=$q;
    check('saved settings round trip',directory_design()===$q);
    // Combined editor requires explicit approval and never changes department exceptions.
    $GLOBALS['cfg']['scopes']=['department:1'=>['research']];
    $cfg=config(); $cfg['hidden']=['phone']; $GLOBALS['cfg']=$cfg;
    $new=directory_design_defaults(); $new['expanded']='1';
    foreach (['card','quick','full'] as $v) { $new[$v]['present']=1; }
    $new['global']=array_fill_keys(array_keys(fields()),'allow');
    $new['matrix_token']=visibility_matrix_token($cfg,'');
    check('combined save requires confirmation before expanded display',isset(directory_combined_settings($new,$cfg,directory_design_defaults())['error']));
    $new['confirm_allow']='1';
    $res=directory_combined_settings($new,$cfg,directory_design_defaults());
    check('combined save keeps existing department exceptions',isset($res['config']) && $res['config']['scopes']===$cfg['scopes'] && $res['config']['hidden']===[] && $res['design']['expanded']);
    $bad=$new; unset($bad['global']['phone']);
    check('combined save rejects missing permission choices',isset(directory_combined_settings($bad,$cfg,directory_design_defaults())['error']));
    $bad=$new;$bad['matrix_token']='stale';check('combined save rejects stale privacy settings',isset(directory_combined_settings($bad,$cfg,directory_design_defaults())['error']));
    $new['card']['order']=['total'=>1,'photo'=>2];$new['full']['order']=['subjects'=>1,'photo'=>2];
    $res=directory_combined_settings($new,$cfg,directory_design_defaults());
    check('optional field order saved independently',$res['design']['card']['fields'][0]==='total' && directory_view_fields($res['design'],'full')[0]==='subjects');
    $GLOBALS['options']['fh_directory_design']=$res['design'];
    check('automatic full-profile order round trips',directory_design()===$res['design']);
    $GLOBALS['cfg']['scopes']=[];$GLOBALS['cfg']['hidden']=[];
    $saved=directory_design_defaults();
    check('diagnostic identifies basic-only gate',directory_display_status($post,$saved,'card','total',directory_display_data($post,$saved,'card'))==='Basic-only publication mode');
    $saved['expanded']=true;unset($GLOBALS['fixture']['_fh_experience_verified']);
    check('diagnostic identifies review requirement',directory_display_status($post,$saved,'card','total',directory_display_data($post,$saved,'card'))==='Experience review required');
    $GLOBALS['fixture']['_fh_experience_verified']=directory_experience_hash(1);
    check('approved experience included after explicit publication mode',directory_display_status($post,$saved,'card','total',directory_display_data($post,$saved,'card'))==='Included');
    $GLOBALS['cfg']['scopes']=['department:1'=>['research']];
    check('diagnostic explains inherited total restriction',strpos(directory_display_status($post,$saved,'card','total',directory_display_data($post,$saved,'card')),'Department #1 hides an experience category')!==false);
    $GLOBALS['cfg']['scopes']=[];
    check('draft excluded',directory_display_data((object)array_replace((array)$post,['post_status'=>'draft']),$p,'full')===[]);
    $old=directory_design_defaults();unset($old['visual']);
    $GLOBALS['options']['fh_directory_design']=$old;
    $loaded=directory_design();
    check('legacy settings retain card, quick and full templates and receive default appearance', $loaded['card']===$old['card']&&$loaded['quick']===$old['quick']&&$loaded['full']===$old['full']&&$loaded['visual']===directory_design_defaults()['visual']);
    $old['full']['desktop']='sidebar';$old['full']['mobile']='accordion';$old['visual']=['header'=>'light','shape'=>'circle','desktop_photo'=>999,'mobile_photo'=>5,'section_icons'=>false,'print'=>true];
    $clean=directory_design_clean($old);
    check('new template pair and bounded appearance survive sanitization',$clean['full']['desktop']==='sidebar'&&$clean['full']['mobile']==='accordion'&&$clean['visual']['desktop_photo']===180&&$clean['visual']['mobile_photo']===60&&!$clean['visual']['section_icons']&&$clean['visual']['print']);
    $old['full']['desktop']='not_a_template';$old['visual']['header']='bad;style';
    $clean=directory_design_clean($old);check('unknown visual choices rejected',$clean['full']['desktop']==='academic'&&$clean['visual']['header']==='template');
    $d=directory_display_data($post,$p,'full');$p['full']['desktop']='modern_portfolio';$p['full']['mobile']='accordion';
    ob_start(); directory_profile_content(1,$d,$p,'full');$html=ob_get_clean();
    check('new templates include only filtered permitted data',strpos($html,'fhr-highlights')!==false&&strpos($html,'secret employee')===false&&strpos($html,'hidden text')===false);
    unset($GLOBALS['fixture']['_fh_experience_verified']);$d=directory_display_data($post,$p,'full');ob_start();directory_profile_content(1,$d,$p,'full');$html=ob_get_clean();
    check('no unapproved experience in either body or header',strpos($html,'fh-field-total')===false&&strpos($html,'fh-field-teaching')===false);
    $GLOBALS['fixture']['_fh_experience_verified']=directory_experience_hash(1);
    if(getenv('FH_VISUAL_FIXTURES')) {
        $dir=getenv('FH_VISUAL_FIXTURES');$base=directory_design_defaults();$base['expanded']=true;
        foreach(['card','quick','full'] as $view) foreach(directory_templates($view) as $key=>$label) {
            $sample=$base;$sample[$view]['desktop']=$key;$sample[$view]['mobile']=$key;
            $d=directory_display_data($post,$sample,$view);$d['url']='#';
            ob_start();echo '<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1"><style>'.file_get_contents(__DIR__.'/../assets/review.css').file_get_contents(__DIR__.'/../assets/directory-design.css').'</style><body style="margin:0"><main class="fhr fhr-v2" style="'.directory_style($sample).'">';
            if($view==='card') {echo '<div class="fhr-grid fhr-preview-grid">';directory_card(1,$d,[],$sample,false);echo '</div>';}
            else directory_profile_content(1,$d,$sample,$view);
            echo '</main><script>'.file_get_contents(__DIR__.'/../assets/review.js').'</script></body>';file_put_contents($dir.'/'.$view.'-'.$key.'.html',ob_get_clean());
        }
        $sample=$base;$sample['full']['desktop']='sidebar';$sample['full']['mobile']='accordion';$d=directory_display_data($post,$sample,'full');
        ob_start();echo '<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1"><style>'.file_get_contents(__DIR__.'/../assets/review.css').file_get_contents(__DIR__.'/../assets/directory-design.css').'</style><body style="margin:0"><main class="fhr fhr-v2" style="'.directory_style($sample).'">';directory_profile_content(1,$d,$sample,'full');echo '</main><script>'.file_get_contents(__DIR__.'/../assets/review.js').'</script></body>';file_put_contents($dir.'/mixed.html',ob_get_clean());
    }
    $p['card']['desktop']='vertical';$p['card']['mobile']='compact';
    $p['quick']['desktop']='academic';$p['quick']['mobile']='horizontal';
    $p['full']['desktop']='academic';$p['full']['mobile']='classic';
    if (getenv('FH_RENDER_FIXTURE')) {
        $d=directory_display_data($post,$p,'card');$q=directory_display_data($post,$p,'quick');$full=directory_display_data($post,$p,'full');
        // Add fictional long content to exercise the independently scrolling dialog.
        $q['interests']=str_repeat('Fictional research interest. ',100);
        ob_start(); echo '<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><style>'.file_get_contents(__DIR__.'/../assets/review.css').file_get_contents(__DIR__.'/../assets/directory-design.css').'</style></head><body style="margin:0"><main class="fhr fhr-v2" style="'.directory_style($p).'"><h1>Faculty directory</h1><div class="fhr-tools"><label>Search<input id="fhr-search"></label><label>Department<select id="fhr-dept"><option value="">All</option></select></label><label>View<select id="fhr-view"><option value="">All</option></select></label></div><p id="fhr-count">1 profile</p><div class="fhr-grid">'; directory_card(1,$d,$q,$p); echo '</div>'; directory_profile_content(1,$full,$p,'full'); echo '</main><script>'.file_get_contents(__DIR__.'/../assets/review.js').'</script></body></html>';file_put_contents(getenv('FH_RENDER_FIXTURE'),ob_get_clean());
    }
}

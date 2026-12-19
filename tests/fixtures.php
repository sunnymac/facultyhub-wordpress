<?php
require __DIR__.'/boot.php';
FacultyHub\demo_create();
$u = wp_upload_bits('placeholder.png', null, file_get_contents(ABSPATH.'wp-includes/images/w-logo-blue-white-bg.png'));
$id = wp_insert_attachment(['post_mime_type'=>'image/png','post_title'=>'Fixture','post_status'=>'inherit'], $u['file']);
foreach (FacultyHub\records('fh_faculty','publish') as $i=>$f) {
    if (!FacultyHub\meta($f->ID,'_fh_demo',0)) continue;
    $p = FacultyHub\meta($f->ID,'_fh_profile');
    $p['photo']=$id;
    $p['interests']=str_repeat('FictionalResearch',9);
    update_post_meta($f->ID,'_fh_profile',$p);
    if (!$i) wp_update_post(['ID'=>$f->ID,'post_title'=>'A'.str_repeat('LongName',12)]);
}
$page = wp_insert_post(['post_type'=>'page','post_title'=>'Layout QA','post_status'=>'publish','post_content'=>implode("\n\n",array_map(fn($key)=>"[facultyhub layout=$key]",array_keys(FacultyHub\layouts())))]);
echo home_url('/?page_id='.$page)."\n";

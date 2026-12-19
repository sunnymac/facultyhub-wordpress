<?php
namespace FacultyHub;

if (PHP_SAPI !== 'cli' || getenv('FH_DISPOSABLE') !== 'yes') {
    exit(2);
}
require getenv('FH_BOOT');
function directory_check($condition, $message)
{
    if (!$condition) {
        throw new \RuntimeException($message);
    }
    echo "PASS $message\n";
}
directory_check(allowed() && (int)get_option('fh_schema') === 2, 'administrator and schema');
$page = wp_insert_post(['post_title'=>'Example faculty page','post_type'=>'page','post_status'=>'publish','post_content'=>'Retired biography']);
$id = wp_insert_post(['post_title'=>'Example faculty member','post_type'=>'fh_faculty','post_status'=>'draft']);
update_post_meta($id, '_fh_profile', ['status'=>'review','qualification'=>'Example degree']);
update_post_meta($id, '_fh_review_id', 'fixture-'.$id);
update_post_meta($id, '_fh_review', ['sources'=>[['page'=>$page,'order'=>1,'url'=>get_permalink($page)]],'balances'=>['teaching'=>'unverified sample'],'rank'=>1]);
update_post_meta($id, '_fh_review_batch', 'test-batch');
update_post_meta($id, '_fh_review_hash', review_hash($id));
update_option('fh_review_batch','test-batch');
$plan = directory_plan();
directory_check($plan['ids'] === [$id] && $plan['pages'][$page][$id] === 1, 'source mapping');
directory_check(review_eligible(get_post($id)) && !is_public(get_post($id)), 'review only');
$_POST = ['fh_complete'=>1,'fh_nonce'=>'invalid','fh_profile'=>['status'=>'active']];
save_faculty($id, get_post($id));
directory_check(meta($id,'_fh_profile')['status'] === 'review', 'bad nonce rejected');
$sub = wp_insert_user(['user_login'=>'example'.wp_rand(),'user_pass'=>wp_generate_password(),'role'=>'subscriber']);
wp_set_current_user($sub);
$_POST['fh_nonce'] = wp_create_nonce('fh_save_'.$id);
save_faculty($id,get_post($id));
directory_check(!allowed() && !review_eligible(get_post($id)) && meta($id,'_fh_profile')['status'] === 'review', 'subscriber denied with valid nonce');
wp_set_current_user(0);
directory_check(public_data(get_post($id),'ym',null,null,true) === [], 'anonymous draft excluded');
$plan['main'] = $page;
update_option('fh_directory',$plan);
$response = rest_do_request(new \WP_REST_Request('GET','/wp/v2/pages/'.$page));
directory_check($response->get_status() === 200 && !isset($response->get_data()['content']), 'legacy REST content removed');
directory_check(rest_do_request(new \WP_REST_Request('GET','/facultyhub/v1/display'))->get_status() === 404, 'no alternate display API');

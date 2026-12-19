<?php
namespace { define('ABSPATH',__DIR__); }
namespace FacultyHub {
function categories(){return ['teaching','industry','research','administrative','institutional'];}
function config(){return $GLOBALS['cfg'];}
function term_ids($id,$tax){return [1,2];}
function meta($id,$key){return $GLOBALS['individual'];}
require __DIR__.'/../modules/Visibility.php';
require __DIR__.'/../modules/VisibilityAdmin.php';
function check($label,$ok){if(!$ok){fwrite(STDERR,"FAIL $label\n");exit(1);}echo "PASS $label\n";}
$cfg=['hidden'=>['cv','photo','obsolete'],'scopes'=>['department:1'=>['teaching'],'department:2'=>['phone']],'custom'=>['private'=>['label'=>'Private','public'=>false]],'presets'=>['original'=>['layout'=>'vertical']],'orders'=>['all'=>[1,2]],'ranks'=>[]];
$GLOBALS['cfg']=$cfg;$GLOBALS['individual']=[];
$g=array_fill_keys(array_keys(fields()),'allow');$d=array_fill_keys(array_keys(fields()),'inherit');
$g['cv']=$g['photo']='hide';$d['teaching']='hide';$s='department:1';$token=visibility_matrix_token($cfg,$s);
check('unchanged matrix preserves exact config',visibility_matrix_apply($cfg,$s,$g,$d,$token,false)['config']===$cfg);
check('global hide wins despite department inherit',!field_permitted(1,'photo',$cfg));
check('department deny blocks experience total and CV',count(visibility_layers('total',['Global'=>[],'Department'=>['teaching']]))===1 && count(visibility_layers('cv',['Global'=>[],'Department'=>['teaching']]))===1);
check('individual restrictions preserved and explained',count(visibility_layers('email',['Individual'=>['email']]))===1);
$g['photo']='allow';check('new permission requires confirmation',isset(visibility_matrix_apply($cfg,$s,$g,$d,$token,false)['error']));
$r=visibility_matrix_apply($cfg,$s,$g,$d,$token,true)['config'];
check('explicit change preserves all unrelated settings',!in_array('photo',$r['hidden'])&&in_array('obsolete',$r['hidden'])&&$r['scopes']===$cfg['scopes']&&$r['presets']===$cfg['presets']&&$r['orders']===$cfg['orders']);
check('stale token rejected',isset(visibility_matrix_apply($r,$s,$g,$d,$token,true)['error']));
$partial=$g;unset($partial['email']);check('partial form rejected',isset(visibility_matrix_apply($cfg,$s,$partial,$d,$token,true)['error']));
$bad=$d;$bad['email']='allow';check('department cannot force show',isset(visibility_matrix_apply($cfg,$s,$g,$bad,$token,true)['error']));
$d['teaching']='inherit';$r=visibility_matrix_apply($cfg,$s,$g,$d,$token,true)['config'];check('department changes only selected department',$r['scopes']['department:1']===[]&&$r['scopes']['department:2']===['phone']);
check('global-only save leaves every department intact',visibility_matrix_apply($cfg,'',$g,[],visibility_matrix_token($cfg,''),true)['config']['scopes']===$cfg['scopes']);
check('private custom fields remain denied',!field_permitted(1,'custom_private',$r));
check('all fields hidden is not automatically reset',visibility_matrix_apply(array_replace($cfg,['hidden'=>array_keys(fields())]),'',array_fill_keys(array_keys(fields()),'hide'),[],visibility_matrix_token(array_replace($cfg,['hidden'=>array_keys(fields())]),''),false)['config']['hidden']===array_keys(fields()));
}

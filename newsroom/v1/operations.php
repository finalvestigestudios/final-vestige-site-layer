<?php
if (!defined('ABSPATH')) exit;

// Explicit launch switch; wp-config constants always override. No general settings access.
function fvn_operational_mode() {return get_option('fvn_operational_mode','')==='six-hour-v1';}
function fvn_flag($constant) {return defined($constant)?constant($constant)===true:fvn_operational_mode();}
function fvn_editorial_authorized($id,$user=0) {
    $user=$user?:get_current_user_id();
    $p=get_post($id);
    return $p&&$p->post_type==='fv_news'&&$p->post_status==='draft'&&$user>0&&
        user_can($user,'manage_options')&&user_can($user,'publish_posts')&&user_can($user,'edit_post',$id);
}
function fvn_register_operational_meta() {
    // Core REST auth and capabilities; no public write endpoint or secrets.
    register_post_meta('fv_news','_fvn_editorial_submission',[
        'type'=>'string','single'=>true,'default'=>'',
        'show_in_rest'=>['schema'=>['type'=>'string','context'=>['edit']]],
        'auth_callback'=>function($allowed,$key,$id,$user){return fvn_editorial_authorized($id,$user);},
        'sanitize_callback'=>function($value){return is_string($value)&&strlen($value)<=48000?$value:'';},
    ]);
    register_post_meta('fv_news','_fvn_editorial_receipt',[
        'type'=>'string','single'=>true,'default'=>'',
        'show_in_rest'=>['schema'=>['type'=>'string','context'=>['edit']]],
        'auth_callback'=>'__return_false',
    ]);
}
add_action('init','fvn_register_operational_meta',30);
function fvn_packet_error($message) {return new WP_Error('fvn_editorial',$message);}
function fvn_process_editorial_packet($id,$raw) {
    if (!fvn_editorial_authorized($id)||!is_string($raw)||strlen($raw)>48000) return fvn_packet_error('Not an authorized saved news draft.');
    $r=json_decode($raw,true,16);
    if (!is_array($r)||($r['schema']??'')!=='fv-news-editorial-action/1') return fvn_packet_error('Invalid packet schema.');
    if (($r['action']??'')==='enable_runtime') {
        if (count($r)!==3||($r['confirm']??'')!=='ENABLE_FV_NEWS_SIX_HOUR_EDITORIAL') return fvn_packet_error('Explicit launch confirmation required.');
        update_option('fvn_operational_mode','six-hour-v1',false);
        fvn_cron_setup();
        return ['status'=>'runtime_enabled','discovery'=>fvn_enabled(),'publication'=>fvn_publication_enabled(),'scheduled'=>(bool)wp_next_scheduled('fvn_collect_leads')];
    }
    if (($r['action']??'')!=='approve' || !fvn_publication_enabled() || ($r['attest']??'')!=='SOURCE_AND_IMAGE_REVIEW_COMPLETE') return fvn_packet_error('Explicit source and image review required.');
    $allowed=['schema','action','attest','expected','evidence'];
    if (count($r)!==count($allowed)||array_diff($allowed,array_keys($r))) return fvn_packet_error('Unexpected fields.');
    $p=get_post($id);
    $expected=$r['expected']??null;
    if (!is_array($expected)||count($expected)!==5||($expected['title']??null)!==$p->post_title||
        ($expected['content']??null)!==$p->post_content||($expected['excerpt']??null)!==$p->post_excerpt||
        ($expected['featured_media']??null)!==(int)get_post_thumbnail_id($id)) return fvn_packet_error('Saved article or featured image changed.');
    $desk=$expected['desk']??null;
    $terms=wp_get_post_terms($id,'fv_news_desk',['fields'=>'slugs']);
    if (!is_string($desk)||!isset(fvn_desks()[$desk])||is_wp_error($terms)||$terms!==[$desk]) return fvn_packet_error('Saved editorial desk differs.');
    $e=$r['evidence']??null;
    $fields=array_diff_key(fvn_fields(),['reviewer'=>true]);
    if (!is_array($e)||count($e)!==count($fields)||array_diff_key($fields,$e)) return fvn_packet_error('Complete evidence fields required.');
    foreach ($fields as $key=>$label) {
        $v=$e[$key];
        if (!is_string($v)||trim($v)===''||strlen($v)>4000||strip_tags($v)!==$v) return fvn_packet_error('Invalid evidence field.');
        if (in_array($key,['source_url','image_url'],true)&&!fvn_https($v)) return fvn_packet_error('HTTPS source records required.');
    }
    if (!in_array($e['story_type'],['news','developing','analysis','research','correction'],true)) return fvn_packet_error('Invalid story type.');
    if (!get_post_thumbnail_id($id)||!wp_attachment_is_image(get_post_thumbnail_id($id))||
        trim((string)get_post_meta(get_post_thumbnail_id($id),'_wp_attachment_image_alt',true))==='') return fvn_packet_error('Cleared image and alternative text required.');
    $lock='fvn_operational_review_lock_'.$id;
    if (!add_option($lock,time(),'','no')) return fvn_packet_error('Review already running.');
    try {
        if (!fvn_editorial_authorized($id)) return fvn_packet_error('Draft status changed.');
        $terms=wp_get_post_terms($id,'fv_news_desk',['fields'=>'slugs']);
        if (is_wp_error($terms)||$terms!==[$desk]) return fvn_packet_error('Editorial desk changed before review.');
        $p=get_post($id);
        if ($expected['title']!==$p->post_title||$expected['content']!==$p->post_content||$expected['excerpt']!==$p->post_excerpt||
            $expected['featured_media']!==(int)get_post_thumbnail_id($id)) return fvn_packet_error('Draft changed before review.');
        delete_post_meta($id,'_fvn_approved_hash');
        foreach ($fields as $key=>$label) update_post_meta($id,'_fvn_'.$key,wp_slash(sanitize_textarea_field($e[$key])));
        update_post_meta($id,'_fvn_reviewer','FV News editorial desk (AI-assisted source review; authorized WordPress editor ID '.get_current_user_id().')');
        // This records the authenticated submitter, not an invented independent human reviewer.
        update_post_meta($id,'_jetpack_dont_email_post_to_subs',true);
        update_post_meta($id,'jetpack_publicize_feature_enabled',false);
        $hash=fvn_snapshot($id);
        if (!$hash) return fvn_packet_error('Saved evidence or image incomplete.');
        update_post_meta($id,'_fvn_approved_by',get_current_user_id());
        update_post_meta($id,'_fvn_approved_at',gmdate(DATE_W3C));
        update_post_meta($id,'_fvn_approved_hash',$hash);
        if (!fvn_ready($id)) return fvn_packet_error('Saved approval readback failed.');
        return ['status'=>'approved_draft','snapshot'=>$hash];
    } finally {delete_option($lock);}
}
function fvn_rest_editorial_submission($post,$request,$creating) {
    $meta=$request->get_param('meta');
    if (!is_array($meta)||!array_key_exists('_fvn_editorial_submission',$meta)) return;
    $id=(int)$post->ID;
    if (!fvn_editorial_authorized($id)) return;
    $raw=$meta['_fvn_editorial_submission'];
    // Only operate on the already saved draft; do not combine approval and publish.
    $result=fvn_process_editorial_packet($id,$raw);
    delete_post_meta($id,'_fvn_editorial_submission');
    $receipt=is_wp_error($result)?['status'=>'rejected','reason'=>$result->get_error_message()]:$result;
    $receipt['at']=gmdate(DATE_W3C);
    update_post_meta($id,'_fvn_editorial_receipt',wp_slash(wp_json_encode($receipt)));
}
add_action('rest_after_insert_fv_news','fvn_rest_editorial_submission',100,3);

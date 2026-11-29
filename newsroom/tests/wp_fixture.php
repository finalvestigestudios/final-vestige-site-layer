<?php
// Disposable WordPress database only. Never invoke against a real site.
if (PHP_SAPI !== 'cli' || getenv('FVN_DISPOSABLE_FIXTURE') !== '1') exit(2);
$mode=$argv[1]??'';
if (!in_array($mode,['install','disabled','enabled'],true)) exit(2);
$_SERVER['HTTP_HOST']='fv-news.invalid';
$_SERVER['REQUEST_URI']='/';
if ($mode==='install') define('WP_INSTALLING',true);
require '/var/www/html/wp-load.php';
if (DB_NAME!=='fvn_fixture'||DB_HOST!=='fvn-db') throw new RuntimeException('Not the disposable database');
add_filter('pre_wp_mail','__return_true');
add_filter('pre_http_request',function(){return new WP_Error('fixture_offline','Outbound requests disabled in fixture');},1);
if ($mode==='install') {
    require_once ABSPATH.'wp-admin/includes/upgrade.php';
    if (!is_blog_installed()) wp_install('FV fixture','fixture_admin','fixture@example.invalid',true,'','fixture-only-password','en_US');
    update_option('home','http://fv-news.invalid');
    update_option('siteurl','http://fv-news.invalid');
    update_option('permalink_structure','/%postname%/');
    echo "Fixture installed; WordPress ".$GLOBALS['wp_version']."; PHP ".PHP_VERSION."\n";
    exit;
}
require_once ABSPATH.'wp-admin/includes/plugin.php';
$admin=get_user_by('login','fixture_admin');
if (!$admin) throw new RuntimeException('No fixture admin');
wp_set_current_user($admin->ID);
function fvn_expect($condition,$label) {
    if (!$condition) throw new RuntimeException('FAIL '.$label);
    echo 'PASS '.$label."\n";
}
if ($mode==='disabled') {
    $error=activate_plugin('fv-newsroom/fv-newsroom.php');
    fvn_expect(!is_wp_error($error),'plugin activation');
    fvn_expect(post_type_exists('fv_news'),'registered post type');
    fvn_expect(taxonomy_exists('fv_news_desk'),'registered desk taxonomy');
    fvn_expect(count(get_terms(['taxonomy'=>'fv_news_desk','hide_empty'=>false]))===8,'eight seeded desks');
    fvn_expect(!fvn_enabled()&&!fvn_publication_enabled()&&!fvn_schema_enabled()&&!fvn_sitemap_enabled()&&!fvn_live_enabled(),'all flags off by default');
    fvn_expect(!wp_next_scheduled('fvn_collect_leads'),'no scheduled collection');
    fvn_expect(!fvn_conversion_enabled()&&fvn_dispatch_card()==='','conversion off by default');
    $id=wp_insert_post(['post_type'=>'fv_news','post_status'=>'publish','post_title'=>'Synthetic fixture story','post_content'=>'Synthetic claim for testing only.','post_author'=>$admin->ID],true);
    fvn_expect(!is_wp_error($id)&&$id>0,'fixture article inserted');
    fvn_expect(get_post_status($id)==='draft','unreviewed publication blocked');
    wp_set_object_terms($id,'science-space','fv_news_desk');
    foreach (fvn_fields() as $key=>$label) {
        $value=in_array($key,['source_url','image_url'],true)?'https://example.invalid/record':($key==='story_type'?'research':'Synthetic fixture evidence');
        update_post_meta($id,'_fvn_'.$key,$value);
    }
    $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lWQAAAAASUVORK5CYII=',true);
    $upload=wp_upload_bits('fixture-news.png',null,$png);
    fvn_expect(empty($upload['error']),'synthetic image uploaded to fixture');
    $image=wp_insert_attachment(['post_mime_type'=>'image/png','post_title'=>'Fixture image','post_status'=>'inherit'],$upload['file'],$id,true);
    fvn_expect(!is_wp_error($image)&&$image>0,'fixture attachment inserted');
    update_post_meta($image,'_wp_attachment_image_alt','Synthetic test pixel');
    update_post_meta($id,'_thumbnail_id',$image);
    update_post_meta($id,'_fvn_research_response','PRIVATE-FIXTURE-MARKER');
    $hash=fvn_snapshot($id);
    fvn_expect(is_string($hash)&&strlen($hash)===64,'complete evidence snapshot');
    fvn_expect(!fvn_ready($id),'complete evidence alone does not approve');
    // Test setup only: simulates stored approval, not the actual admin POST/nonce path.
    update_post_meta($id,'_fvn_approved_by',$admin->ID);
    update_post_meta($id,'_fvn_approved_hash',$hash);
    fvn_expect(fvn_ready($id),'matching approval fingerprint');
    update_post_meta($id,'_fvn_image_credit','Changed image credit');
    fvn_expect(!fvn_ready($id),'image provenance edit invalidates approval');
    update_post_meta($id,'_fvn_image_credit','Synthetic fixture evidence');
    fvn_expect(fvn_ready($id),'exact reviewed data restored');
    wp_update_post(['ID'=>$id,'post_status'=>'publish']);
    fvn_expect(get_post_status($id)==='draft','global publication flag blocks approved draft');
    update_option('fvn_fixture_story_id',$id,false);
    wp_set_current_user(0);
    $request=new WP_REST_Request('GET','/wp/v2/fv_news/'.$id);
    $response=rest_do_request($request);
    fvn_expect($response->get_status()>=400,'anonymous REST cannot read draft');
    $request=new WP_REST_Request('GET','/wp/v2/fv_news');
    $response=rest_do_request($request);
    fvn_expect($response->get_status()===200&&$response->get_data()===[],'anonymous REST list excludes drafts');
    $request=new WP_REST_Request('GET','/fv-news/v1/revision');
    $response=rest_do_request($request);
    fvn_expect($response->get_status()===404,'disabled revision endpoint returns 404');
} else {
    fvn_expect(fvn_publication_enabled(),'test-only publication flag');
    $card=fvn_dispatch_card();
    fvn_expect(fvn_conversion_enabled()&&strpos($card,home_url('/dispatch/'))!==false,'existing Dispatch destination');
    fvn_expect(strpos($card,'<form')===false&&strpos($card,'<script')===false,'conversion card has no new form or tracker');
    $id=(int)get_option('fvn_fixture_story_id');
    fvn_expect($id>0&&get_post_status($id)==='draft'&&fvn_ready($id),'approved fixture draft carried across processes');
    $result=wp_update_post(['ID'=>$id,'post_status'=>'publish'],true);
    fvn_expect(!is_wp_error($result)&&get_post_status($id)==='publish','approved unchanged draft can publish');
    wp_set_current_user(0);
    $response=rest_do_request(new WP_REST_Request('GET','/wp/v2/fv_news/'.$id));
    fvn_expect($response->get_status()===200,'approved story accessible in public REST');
    fvn_expect(strpos(wp_json_encode($response->get_data()),'PRIVATE-FIXTURE-MARKER')===false,'private research response excluded from public REST');
    wp_set_current_user($admin->ID);
    update_post_meta($id,'_fvn_image_credit','Independent provenance change');
    fvn_expect(get_post_status($id)==='draft'&&!fvn_ready($id),'independent story metadata change withdraws published story');
    wp_set_current_user(0);
    $response=rest_do_request(new WP_REST_Request('GET','/wp/v2/fv_news/'.$id));
    fvn_expect($response->get_status()>=400,'metadata-withdrawn story hidden in anonymous REST');
    wp_set_current_user($admin->ID);
    update_post_meta($id,'_fvn_image_credit','Synthetic fixture evidence');
    wp_update_post(['ID'=>$id,'post_status'=>'publish']);
    fvn_expect(get_post_status($id)==='publish','restored exact approval can republish in fixture');
    $image=get_post_thumbnail_id($id);
    update_post_meta($image,'_wp_attachment_image_alt','Independent image change');
    fvn_expect(get_post_status($id)==='draft'&&!fvn_ready($id),'independent attachment edit withdraws story');
    update_post_meta($image,'_wp_attachment_image_alt','Synthetic test pixel');
    wp_update_post(['ID'=>$id,'post_status'=>'publish']);
    fvn_expect(get_post_status($id)==='publish','restored attachment approval can republish in fixture');
    wp_set_object_terms($id,'earth','fv_news_desk',false);
    fvn_expect(get_post_status($id)==='draft'&&!fvn_ready($id),'independent taxonomy change withdraws story');
    wp_set_object_terms($id,'science-space','fv_news_desk',false);
    wp_update_post(['ID'=>$id,'post_status'=>'publish']);
    fvn_expect(get_post_status($id)==='publish','restored taxonomy approval can republish in fixture');
    wp_update_post(['ID'=>$id,'post_title'=>'Modified after approval']);
    fvn_expect(get_post_status($id)==='draft'&&!fvn_ready($id),'material edit returns story to draft');
    wp_set_current_user(0);
    $response=rest_do_request(new WP_REST_Request('GET','/wp/v2/fv_news/'.$id));
    fvn_expect($response->get_status()>=400,'withdrawn story excluded from anonymous REST');
}
echo "Fixture mode completed: ".$mode."\n";

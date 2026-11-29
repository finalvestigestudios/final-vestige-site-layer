<?php
if (!defined('ABSPATH')) exit;

// Public eligibility is checked independently of the write-time approval gate.
function fvn_public_eligible($post) {
    $p=get_post($post);
    return $p && $p->post_type==='fv_news' && $p->post_status==='publish' &&
        $p->post_password==='' && fvn_publication_enabled() && fvn_ready($p->ID);
}
function fvn_withdraw_invalid($id) {
    static $busy=[];
    $id=(int)$id;
    if (!$id||isset($busy[$id])) return;
    $p=get_post($id);
    if (!$p||$p->post_type!=='fv_news'||$p->post_status!=='publish'||fvn_public_eligible($p)) return;
    $busy[$id]=true;
    try {wp_update_post(['ID'=>$id,'post_status'=>'draft']);}
    finally {unset($busy[$id]);}
}
function fvn_attachment_dependents($id) {
    $q=new WP_Query(['post_type'=>'fv_news','post_status'=>'publish','fields'=>'ids',
        'posts_per_page'=>-1,'no_found_rows'=>true,'suppress_filters'=>true,
        'meta_key'=>'_thumbnail_id','meta_value'=>(int)$id]);
    foreach ($q->posts as $story) fvn_withdraw_invalid($story);
}
function fvn_metadata_changed($meta,$id,$key,$value) {
    $p=get_post($id);
    if (!$p) return;
    if ($p->post_type==='fv_news') {
        if ($key==='_thumbnail_id'||strpos($key,'_fvn_')===0) fvn_withdraw_invalid($id);
    } elseif ($p->post_type==='attachment'&&in_array($key,['_wp_attachment_image_alt','_wp_attached_file','_wp_attachment_metadata'],true)) {
        fvn_attachment_dependents($id);
    }
}
foreach (['added_post_meta','updated_post_meta','deleted_post_meta'] as $hook) add_action($hook,'fvn_metadata_changed',100,4);
function fvn_attachment_saved($id) {fvn_attachment_dependents($id);}
add_action('edit_attachment','fvn_attachment_saved',100);
function fvn_term_changed($id,$terms,$ttids,$taxonomy) {
    if ($taxonomy==='fv_news_desk') fvn_withdraw_invalid($id);
}
add_action('set_object_terms','fvn_term_changed',100,4);
function fvn_term_removed($id,$ttids,$taxonomy) {
    if ($taxonomy==='fv_news_desk') fvn_withdraw_invalid($id);
}
add_action('deleted_term_relationships','fvn_term_removed',100,3);
// Secondary protection: omit invalid news from front-end WP_Query results.
// Not a substitute for cache purge, REST and third-party sitemap audits.
function fvn_filter_public_posts($posts,$query) {
    if (is_admin()||(defined('WP_CLI')&&WP_CLI)||$query->get('suppress_filters')||$query->get('post_status')==='draft'||$query->is_preview()) return $posts;
    return array_values(array_filter($posts,function($p){
        return !($p instanceof WP_Post)||$p->post_type!=='fv_news'||fvn_public_eligible($p);
    }));
}
add_filter('the_posts','fvn_filter_public_posts',100,2);
function fvn_direct_guard() {
    if (!is_singular('fv_news')||is_preview()) return;
    $p=get_queried_object();
    if (fvn_public_eligible($p)) return;
    global $wp_query;
    $wp_query->set_404();
    status_header(404);
    nocache_headers();
    $template=get_404_template();
    if ($template) include $template;
    exit;
}
add_action('template_redirect','fvn_direct_guard',1);
function fvn_rest_guard($response,$handler,$request) {
    if ($response!==null||!in_array($request->get_method(),['GET','HEAD'],true)) return $response;
    if (!preg_match('#^/wp/v2/fv_news/([0-9]+)$#D',$request->get_route(),$m)) return $response;
    // Authorized edit-context access is still subject to core REST permissions.
    if ($request['context']==='edit'&&current_user_can('edit_post',(int)$m[1])) return $response;
    if (!fvn_public_eligible((int)$m[1])) return new WP_Error('fvn_not_public','News story unavailable',['status'=>404]);
    return $response;
}
add_filter('rest_request_before_callbacks','fvn_rest_guard',100,3);

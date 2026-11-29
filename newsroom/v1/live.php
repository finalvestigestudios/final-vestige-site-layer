<?php
if (!defined('ABSPATH')) exit;

function fvn_live_enabled() {
    return defined('FV_NEWS_LIVE_REFRESH_ENABLED')&&FV_NEWS_LIVE_REFRESH_ENABLED===true&&fvn_publication_enabled();
}
// No private leads, drafts, article body, author records or internal metrics leave this endpoint.
function fvn_live_revision($desk='',$now=null) {
    $args=[
        'post_type'=>'fv_news','post_status'=>'publish','has_password'=>false,
        'posts_per_page'=>25,'no_found_rows'=>true,'ignore_sticky_posts'=>true,
        'orderby'=>['date'=>'DESC','ID'=>'DESC'],
    ];
    $args['date_query']=fvn_rotation_date_query('current',$now);
    if ($desk!=='') $args['tax_query']=[['taxonomy'=>'fv_news_desk','field'=>'slug','terms'=>[$desk]]];
    $q=new WP_Query($args);
    $rows=[];
    foreach ($q->posts as $p) {
        if (fvn_public_eligible($p)) $rows[]=[(int)$p->ID,$p->post_date_gmt,$p->post_modified_gmt,(string)get_post_meta($p->ID,'_fvn_approved_hash',true)];
    }
    return hash('sha256',wp_json_encode($rows));
}
function fvn_live_route() {
    register_rest_route('fv-news/v1','/revision',[
        'methods'=>WP_REST_Server::READABLE,
        'permission_callback'=>'__return_true',
        'args'=>['desk'=>['type'=>'string','default'=>'','validate_callback'=>function($value){return $value===''||array_key_exists($value,fvn_desks());}]],
        'callback'=>function($request){
            if (!fvn_live_enabled()||!get_option('blog_public')) return new WP_Error('fvn_disabled','News refresh unavailable',['status'=>404]);
            $res=new WP_REST_Response(['revision'=>fvn_live_revision((string)$request['desk'])],200);
            $res->header('Cache-Control','no-store, max-age=0');
            return $res;
        },
    ]);
}
add_action('rest_api_init','fvn_live_route');
function fvn_live_desk() {
    if (!is_tax('fv_news_desk')) return '';
    $term=get_queried_object();
    return isset($term->slug)&&isset(fvn_desks()[$term->slug])?$term->slug:'';
}
function fvn_live_archive_enabled() {
    return fvn_live_enabled()&&(is_post_type_archive('fv_news')||is_tax('fv_news_desk'))&&!is_paged()&&!fvn_is_older_archive();
}
function fvn_live_assets() {
    if (!fvn_live_archive_enabled()) return;
    wp_enqueue_script('fvn-live',plugins_url('live.js',__FILE__),[],'0.2.0',true);
}
add_action('wp_enqueue_scripts','fvn_live_assets');
function fvn_live_marker() {
    if (!fvn_live_archive_enabled()) return;
    $desk=fvn_live_desk();
    $url=add_query_arg('desk',$desk,rest_url('fv-news/v1/revision'));
    printf('<div id="fvn-live" class="fvn-live" data-url="%s" data-revision="%s" hidden><p role="status" aria-live="polite">The latest news edition has changed.</p><button type="button">Refresh latest news</button></div>',esc_url($url),esc_attr(fvn_live_revision($desk)));
}

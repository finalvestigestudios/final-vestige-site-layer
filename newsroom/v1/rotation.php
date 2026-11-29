<?php
if (!defined('ABSPATH')) exit;

// A rolling presentation window, never a post lifecycle or deletion job.
// UTC arithmetic makes the 12-hour boundary independent of daylight saving.
function fvn_rotation_now() {
    static $now=null;
    if ($now===null) $now=time();
    return $now;
}
function fvn_rotation_cutoff($now=null) {
    return (int)($now??fvn_rotation_now())-12*HOUR_IN_SECONDS;
}
function fvn_rotation_date_query($mode='current',$now=null) {
    $now=(int)($now??fvn_rotation_now());
    $cutoff=gmdate('Y-m-d H:i:s',fvn_rotation_cutoff($now));
    if ($mode==='archive') return [['column'=>'post_date_gmt','before'=>$cutoff,'inclusive'=>true]];
    return [
        'relation'=>'AND',
        ['column'=>'post_date_gmt','after'=>$cutoff,'inclusive'=>false],
        ['column'=>'post_date_gmt','before'=>gmdate('Y-m-d H:i:s',$now),'inclusive'=>true],
    ];
}
function fvn_archive_rewrite() {
    add_rewrite_rule('^news-archive/page/([1-9][0-9]*)/?$','index.php?post_type=fv_news&fvn_archive=1&paged=$matches[1]','top');
    add_rewrite_rule('^news-archive/?$','index.php?post_type=fv_news&fvn_archive=1','top');
}
add_action('init','fvn_archive_rewrite',20);
add_filter('query_vars',function($vars){$vars[]='fvn_archive';return $vars;});
function fvn_archive_url() {return home_url('/news-archive/');}
function fvn_is_older_archive($query=null) {
    if ($query===null) {
        global $wp_query;
        $query=$wp_query;
    }
    return $query instanceof WP_Query&&$query->is_post_type_archive('fv_news')&&(string)$query->get('fvn_archive')==='1';
}
function fvn_rotation_main_query($query) {
    if (is_admin()||!$query->is_main_query()||$query->is_feed()||$query->is_singular()||
        !($query->is_post_type_archive('fv_news')||$query->is_tax('fv_news_desk'))) return;
    $older=fvn_is_older_archive($query);
    $query->set('post_type','fv_news');
    $query->set('post_status','publish');
    $query->set('has_password',false);
    $query->set('ignore_sticky_posts',true);
    $query->set('posts_per_page',12);
    $query->set('orderby',['date'=>'DESC','ID'=>'DESC']);
    $query->set('date_query',fvn_rotation_date_query($older?'archive':'current'));
}
add_action('pre_get_posts','fvn_rotation_main_query',20);
// Core canonical redirect must not collapse this dedicated route to /news/.
add_filter('redirect_canonical',function($redirect){return fvn_is_older_archive()?false:$redirect;});
function fvn_rotation_cache_headers() {
    if (!(is_post_type_archive('fv_news')||is_tax('fv_news_desk'))||is_feed()) return;
    if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE',true);
    nocache_headers();
}
add_action('template_redirect','fvn_rotation_cache_headers',-1);
function fvn_archive_link() {
    return '<a href="'.esc_url(fvn_archive_url()).'">Browse the permanent news archive</a>';
}

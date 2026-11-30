<?php
if (!defined('ABSPATH')) exit;

// A rolling presentation window, never a post lifecycle or deletion job.
// UTC arithmetic makes the six-hour boundary independent of daylight saving.
function fvn_rotation_now() {
    static $now=null;
    if ($now===null) $now=time();
    return $now;
}
function fvn_rotation_hours() {return 6;}
function fvn_rotation_cutoff($now=null) {
    return (int)($now??fvn_rotation_now())-fvn_rotation_hours()*HOUR_IN_SECONDS;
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
add_filter('query_vars',function($vars){return array_merge($vars,['fvn_archive','fvn_q','fvn_desk','fvn_from','fvn_to','fvn_sort']);});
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
    if ($older) fvn_archive_filter_query($query);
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

// Dedicated query vars keep archive filters out of global site search.
function fvn_archive_filter_values($query) {
    $get=function($key) use ($query) { $value=$query->get($key);return is_string($value)?trim($value):''; };
    $text=sanitize_text_field($get('fvn_q'));
    $text=function_exists('mb_substr')?mb_substr($text,0,120):substr($text,0,120);
    $desk=$get('fvn_desk');
    if (!isset(fvn_desks()[$desk])) $desk='';
    $sort=$get('fvn_sort');
    if (!in_array($sort,['newest','oldest','relevance'],true)||($sort==='relevance'&&$text==='')) $sort='newest';
    $dates=[];
    foreach (['from','to'] as $key) {
        $date=$get('fvn_'.$key);
        $dates[$key]='';
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$date,$m)&&checkdate((int)$m[2],(int)$m[3],(int)$m[1])) $dates[$key]=$date;
    }
    return ['q'=>$text,'desk'=>$desk,'from'=>$dates['from'],'to'=>$dates['to'],'sort'=>$sort];
}
function fvn_archive_filter_query($query) {
    $f=fvn_archive_filter_values($query);
    if ($f['desk']!=='') $query->set('tax_query',[['taxonomy'=>'fv_news_desk','field'=>'slug','terms'=>[$f['desk']]]]);
    $dates=fvn_rotation_date_query('archive');
    if ($f['from']!=='') $dates[]=['column'=>'post_date_gmt','after'=>$f['from'].' 00:00:00','inclusive'=>true];
    if ($f['to']!=='') $dates[]=['column'=>'post_date_gmt','before'=>$f['to'].' 23:59:59','inclusive'=>true];
    $query->set('date_query',$dates);
    if ($f['q']!=='') {
        $query->set('s',$f['q']);
        $query->set('search_columns',['post_title','post_excerpt','post_content']);
    }
    if ($f['sort']==='oldest') $query->set('orderby',['date'=>'ASC','ID'=>'ASC']);
    if ($f['sort']==='relevance') {
        // WP_Query's native search relevance ordering needs the search flag.
        // The post-type archive flag stays true, so the archive template still owns rendering.
        $query->is_search=true;
        $query->set('orderby','relevance');
    }
}
function fvn_archive_page_url($page,$filters=[]) {
    $page=max(1,(int)$page);
    $url=$page===1?fvn_archive_url():trailingslashit(fvn_archive_url()).'page/'.$page.'/';
    $args=[];
    foreach (['q','desk','from','to','sort'] as $key) {
        if (!empty($filters[$key])&&($key!=='sort'||$filters[$key]!=='newest')) $args['fvn_'.$key]=rawurlencode($filters[$key]);
    }
    return $args?add_query_arg($args,$url):$url;
}
function fvn_archive_controls() {
    if (!fvn_is_older_archive()) return;
    $f=fvn_archive_filter_values($GLOBALS['wp_query']);
    echo '<form class="fvn-archive-filters" method="get" action="'.esc_url(fvn_archive_url()).'" aria-label="Search and filter earlier news">';
    printf('<label>Search reporting<input name="fvn_q" type="search" maxlength="120" value="%s" placeholder="Headline, subject or keyword"></label>',esc_attr($f['q']));
    echo '<label>Editorial desk<select name="fvn_desk"><option value="">All desks</option>';
    foreach (fvn_desks() as $slug=>$label) printf('<option value="%s"%s>%s</option>',esc_attr($slug),selected($f['desk'],$slug,false),esc_html($label));
    echo '</select></label>';
    printf('<label>From (UTC)<input type="date" name="fvn_from" value="%s"></label><label>Through (UTC)<input type="date" name="fvn_to" value="%s"></label>',esc_attr($f['from']),esc_attr($f['to']));
    echo '<label>Sort<select name="fvn_sort">';
    foreach (['newest'=>'Newest first','oldest'=>'Oldest first','relevance'=>'Search relevance'] as $key=>$label) printf('<option value="%s"%s>%s</option>',esc_attr($key),selected($f['sort'],$key,false),esc_html($label));
    echo '</select></label><div class="fvn-filter-actions"><button type="submit">Find reporting</button><a href="'.esc_url(fvn_archive_url()).'">Clear filters</a></div></form>';
}
function fvn_archive_pagination() {
    global $wp_query;
    if (!fvn_is_older_archive($wp_query)) {the_posts_pagination(['mid_size'=>1,'prev_text'=>'Previous','next_text'=>'Next']);return;}
    $total=(int)$wp_query->max_num_pages;
    if ($total<2) return;
    $page=max(1,(int)$wp_query->get('paged'));
    $f=fvn_archive_filter_values($wp_query);
    echo '<nav class="fvn-archive-pages" aria-label="News archive pages">';
    if ($page>1) echo '<a rel="prev" href="'.esc_url(fvn_archive_page_url($page-1,$f)).'">Previous</a>';
    printf('<span aria-current="page">Page %d of %d</span>',$page,$total);
    if ($page<$total) echo '<a rel="next" href="'.esc_url(fvn_archive_page_url($page+1,$f)).'">Next</a>';
    echo '</nav>';
}

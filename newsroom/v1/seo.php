<?php
if (!defined('ABSPATH')) exit;

// Separate opt-in flags: avoid duplicate schema with the site's existing SEO stack.
function fvn_sitemap_enabled() {
    return defined('FV_NEWS_SITEMAP_ENABLED') && FV_NEWS_SITEMAP_ENABLED===true;
}
function fvn_schema_enabled() {
    return defined('FV_NEWS_SCHEMA_ENABLED') && FV_NEWS_SCHEMA_ENABLED===true;
}
function fvn_indexable_site() {
    return (bool)get_option('blog_public');
}
function fvn_news_rewrite() {
    add_rewrite_rule('^fv-news-sitemap\.xml$','index.php?fvn_news_sitemap=1','top');
}
add_action('init','fvn_news_rewrite');
add_filter('query_vars',function($vars){$vars[]='fvn_news_sitemap';return $vars;});

function fvn_xml($value) {
    return htmlspecialchars((string)$value,ENT_XML1|ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
}
function fvn_sitemap_document($posts,$now) {
    $xml='<?xml version="1.0" encoding="UTF-8"?>'."\n".
        '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">'."\n";
    $count=0;
    foreach ($posts as $post) {
        if ($count>=1000) break;
        if ($post->post_type!=='fv_news'||$post->post_status!=='publish'||$post->post_password!==''||!fvn_ready($post->ID)) continue;
        $date=get_post_datetime($post,'date','gmt');
        $url=get_permalink($post);
        if (!$date||$date->getTimestamp()<$now-2*DAY_IN_SECONDS||$date->getTimestamp()>$now||!fvn_https($url)) continue;
        $title=trim(wp_strip_all_tags(get_the_title($post)));
        if (!$title) continue;
        $xml.='<url><loc>'.fvn_xml($url).'</loc><news:news><news:publication>'.
            '<news:name>Final Vestige News</news:name><news:language>en</news:language></news:publication>'.
            '<news:publication_date>'.fvn_xml($date->format(DATE_W3C)).'</news:publication_date>'.
            '<news:title>'.fvn_xml($title).'</news:title></news:news></url>'."\n";
        $count++;
    }
    return $xml.'</urlset>'."\n";
}
function fvn_sitemap_response() {
    if ((string)get_query_var('fvn_news_sitemap')!=='1') return;
    if (!fvn_sitemap_enabled()||!fvn_indexable_site()) {
        status_header(404); nocache_headers(); exit;
    }
    $now=time();
    $query=new WP_Query([
        'post_type'=>'fv_news','post_status'=>'publish','has_password'=>false,
        'posts_per_page'=>1000,'no_found_rows'=>true,'ignore_sticky_posts'=>true,
        'orderby'=>['date'=>'DESC','ID'=>'DESC'],
        'date_query'=>[['column'=>'post_date_gmt','after'=>gmdate('Y-m-d H:i:s',$now-2*DAY_IN_SECONDS),'before'=>gmdate('Y-m-d H:i:s',$now),'inclusive'=>true]],
    ]);
    status_header(200);
    header('Content-Type: application/xml; charset=UTF-8');
    nocache_headers();
    echo fvn_sitemap_document($query->posts,$now);
    exit;
}
add_action('template_redirect','fvn_sitemap_response',0);

function fvn_article_schema() {
    if (!fvn_schema_enabled()||!fvn_indexable_site()||!is_singular('fv_news')) return;
    $post=get_queried_object();
    if (!$post instanceof WP_Post||$post->post_status!=='publish'||$post->post_password!==''||!fvn_ready($post->ID)) return;
    $published=get_post_datetime($post,'date','gmt');
    $modified=get_post_datetime($post,'modified','gmt');
    $author=get_userdata($post->post_author);
    $url=get_permalink($post);
    $image=get_the_post_thumbnail_url($post,'full');
    if (!$published||!$modified||!$author||trim($author->display_name)===''||!fvn_https($url)||!fvn_https($image)) return;
    $schema=[
        '@context'=>'https://schema.org','@type'=>'NewsArticle',
        'mainEntityOfPage'=>['@type'=>'WebPage','@id'=>$url],
        'headline'=>wp_strip_all_tags(get_the_title($post)),
        'image'=>[$image],
        'datePublished'=>$published->format(DATE_W3C),
        'dateModified'=>$modified->format(DATE_W3C),
        'author'=>['@type'=>'Person','name'=>$author->display_name,'url'=>get_author_posts_url($author->ID)],
        'publisher'=>['@type'=>'Organization','name'=>'Final Vestige News','url'=>get_post_type_archive_link('fv_news')],
        'inLanguage'=>'en',
    ];
    $json=wp_json_encode($schema,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
    if ($json!==false) echo '<script type="application/ld+json">'.$json.'</script>'."\n";
}
add_action('wp_head','fvn_article_schema',30);

<?php
if (!defined('ABSPATH')) exit;

// Display only actual published and currently approved articles. No simulated popularity.
function fvn_portal_stories($limit=12,$desk='',$mode='current') {
    $args=['post_type'=>'fv_news','post_status'=>'publish','has_password'=>false,'posts_per_page'=>min(40,max(1,(int)$limit*3)),'no_found_rows'=>true,'ignore_sticky_posts'=>true,'orderby'=>['date'=>'DESC','ID'=>'DESC']];
    $args['date_query']=fvn_rotation_date_query($mode);
    if ($desk!=='') $args['tax_query']=[['taxonomy'=>'fv_news_desk','field'=>'slug','terms'=>[$desk]]];
    $q=new WP_Query($args);
    $result=[];
    foreach ($q->posts as $p) {
        if (!fvn_public_eligible($p)) continue;
        $result[]=$p;
        if (count($result)>=$limit) break;
    }
    return $result;
}
function fvn_story_type_label($id) {
    $types=['news'=>'News','developing'=>'Developing','analysis'=>'Analysis','research'=>'Research','correction'=>'Correction'];
    return $types[strtolower(trim((string)get_post_meta($id,'_fvn_story_type',true)))]??'Reporting';
}
function fvn_latest_strip() {
    if (!is_post_type_archive('fv_news')||is_paged()||fvn_is_older_archive()) return;
    $stories=fvn_portal_stories(4);
    if (!$stories) return;
    echo '<section class="fvn-headlines" aria-label="Latest headlines"><h2>Latest</h2><ul>';
    foreach ($stories as $p) printf('<li><a href="%s">%s</a></li>',esc_url(get_permalink($p)),esc_html(get_the_title($p)));
    echo '</ul></section>';
}
function fvn_desk_directory() {
    if (!is_post_type_archive('fv_news')||is_paged()||fvn_is_older_archive()) return;
    $terms=get_terms(['taxonomy'=>'fv_news_desk','hide_empty'=>true]);
    if (is_wp_error($terms)||!$terms) return;
    $sections=[];
    foreach ($terms as $term) {
        $stories=fvn_portal_stories(2,$term->slug);
        $link=get_term_link($term);
        if ($stories&&!is_wp_error($link)) $sections[]=[$term,$link,$stories];
    }
    if (!$sections) return;
    echo '<section class="fvn-desk-directory" aria-labelledby="fvn-desks-heading"><h2 id="fvn-desks-heading">Explore the news desks</h2><div class="fvn-desk-grid">';
    foreach ($sections as [$term,$link,$stories]) {
        echo '<section class="fvn-desk-section"><h3><a href="'.esc_url($link).'">'.esc_html($term->name).'</a></h3>';
        foreach ($stories as $p) {
            $img=get_the_post_thumbnail($p,'medium_large',['loading'=>'lazy','decoding'=>'async']);
            echo '<article class="fvn-desk-story">'.($img?'<div class="fvn-desk-photo">'.$img.'</div>':'').'<div><p class="fvn-kicker">'.esc_html(fvn_story_type_label($p->ID)).'</p><h4><a href="'.esc_url(get_permalink($p)).'">'.esc_html(get_the_title($p)).'</a></h4><time datetime="'.esc_attr(get_the_date(DATE_W3C,$p)).'">'.esc_html(get_the_date('M j, Y',$p)).'</time></div></article>';
        }
        echo '<p><a href="'.esc_url($link).'">More from this desk</a></p></section>';
    }
    echo '</div></section>';
}

function fvn_archive_fallback() {
    if (fvn_is_older_archive()||is_paged()) return;
    $desk=fvn_live_desk();
    $stories=fvn_portal_stories(3,$desk,'archive');
    if (!$stories) return;
    echo '<section class="fvn-desk-directory" aria-label="From the archive"><h2>From the archive</h2><p>Earlier reporting, clearly identified as such.</p><ul>';
    foreach ($stories as $p) printf('<li><a href="%s">%s</a> — <time datetime="%s">%s</time></li>',esc_url(get_permalink($p)),esc_html(get_the_title($p)),esc_attr(get_the_date(DATE_W3C,$p)),esc_html(get_the_date('M j, Y',$p)));
    echo '</ul><p>'.fvn_archive_link().'</p></section>';
}

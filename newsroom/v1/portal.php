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
function fvn_desk_jump_navigation() {
    if (!is_post_type_archive('fv_news')||is_paged()||fvn_is_older_archive()) return;
    echo '<nav class="fvn-topic-jumps" aria-label="Jump to news topics">';
    foreach (fvn_desks() as $slug=>$label)
        printf('<a href="#fvn-desk-%s">%s</a>',esc_attr($slug),esc_html($label));
    echo '</nav>';
}
function fvn_desk_directory() {
    if (!is_post_type_archive('fv_news')||is_paged()||fvn_is_older_archive()) return;
    $terms=get_terms(['taxonomy'=>'fv_news_desk','hide_empty'=>false]);
    if (is_wp_error($terms)||!$terms) return;
    $by_slug=[];
    foreach ($terms as $term) $by_slug[$term->slug]=$term;
    echo '<section class="fvn-desk-directory" aria-labelledby="fvn-desks-heading"><h2 id="fvn-desks-heading">News by topic</h2><div class="fvn-desk-grid">';
    foreach (fvn_desks() as $slug=>$label) {
        if (!isset($by_slug[$slug])) continue;
        $link=get_term_link($by_slug[$slug]);
        if (is_wp_error($link)) continue;
        $stories=fvn_portal_stories(3,$slug);
        $older=false;
        if (!$stories) {$stories=fvn_portal_stories(2,$slug,'archive');$older=true;}
        echo '<section class="fvn-desk-section" id="fvn-desk-'.esc_attr($slug).'"><h3><a href="'.esc_url($link).'">'.esc_html($label).'</a></h3>';
        if ($older&&$stories) echo '<p class="fvn-desk-age">From the archive · earlier reporting</p>';
        if (!$stories) echo '<p class="fvn-desk-age">No verified reports yet. Check back for this topic.</p>';
        foreach ($stories as $p) {
            $img=get_the_post_thumbnail($p,'medium_large',['loading'=>'lazy','decoding'=>'async']);
            echo '<article class="fvn-desk-story">'.($img?'<div class="fvn-desk-photo">'.$img.'</div>':'').'<div><p class="fvn-kicker">'.esc_html(fvn_story_type_label($p->ID)).'</p><h4><a href="'.esc_url(get_permalink($p)).'">'.esc_html(get_the_title($p)).'</a></h4><time datetime="'.esc_attr(get_the_date(DATE_W3C,$p)).'">'.esc_html(get_the_date('M j, Y · H:i T',$p)).'</time></div></article>';
        }
        echo '<div class="fvn-topic-links"><a href="'.esc_url($link).'">Latest in this topic</a><a href="'.esc_url(fvn_archive_page_url(1,['desk'=>$slug])).'">Topic archive</a></div></section>';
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

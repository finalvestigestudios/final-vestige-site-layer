<?php
/**
 * Plugin Name: FV Newsroom (review candidate)
 * Description: Dedicated, evidence-first news archive and private source lead queue. Independent candidate; not loaded by Site Layer.
 * Version: 0.12.0
 */
if (!defined('ABSPATH')) { exit; }
require_once __DIR__.'/sources.php';
require_once __DIR__.'/review.php';
require_once __DIR__.'/seo.php';
require_once __DIR__.'/live.php';
require_once __DIR__.'/editorial.php';
require_once __DIR__.'/portal.php';
require_once __DIR__.'/handoff.php';
require_once __DIR__.'/public-guard.php';
require_once __DIR__.'/conversion.php';
require_once __DIR__.'/promote.php';
require_once __DIR__.'/media.php';
require_once __DIR__.'/pacing.php';
require_once __DIR__.'/feed-fetch.php';
require_once __DIR__.'/rotation.php';
require_once __DIR__.'/operations.php';

function fvn_desks() {
    return [
        'archaeology' => 'Archaeology & Lost History',
        'science-space' => 'Science & Space',
        'hidden-record' => 'The Hidden Record',
        'mysteries' => 'Mysteries & Anomalies',
        'technology' => 'Technology & Human Ingenuity',
        'engineering-failures' => 'Catastrophes & Engineering Failures',
        'mind' => 'Mind & Consciousness',
        'earth' => 'Earth & the Extraordinary',
    ];
}
function fvn_register() {
    register_post_type('fv_news', [
        'label'=>'FV News', 'public'=>true, 'show_in_rest'=>true,
        'has_archive'=>'news', 'rewrite'=>['slug'=>'news','with_front'=>false],
        'supports'=>['title','editor','excerpt','thumbnail','author','revisions','custom-fields'],
        'menu_icon'=>'dashicons-media-document',
    ]);
    register_taxonomy('fv_news_desk', ['fv_news'], [
        'label'=>'News Desks', 'public'=>true, 'show_in_rest'=>true,
        'hierarchical'=>true, 'rewrite'=>['slug'=>'news-desk','with_front'=>false],
    ]);
}
add_action('init','fvn_register');
function fvn_activate() {
    fvn_register();
    foreach (fvn_desks() as $slug=>$label) {
        if (!term_exists($slug,'fv_news_desk')) {
            wp_insert_term($label,'fv_news_desk',['slug'=>$slug]);
        }
    }
    fvn_news_rewrite();
    fvn_archive_rewrite();
    flush_rewrite_rules(false);
}
register_activation_hook(__FILE__,'fvn_activate');
function fvn_deactivate() {
    wp_clear_scheduled_hook('fvn_collect_leads');
    unregister_post_type('fv_news');
    unregister_taxonomy('fv_news_desk');
    flush_rewrite_rules(false);
}
register_deactivation_hook(__FILE__,'fvn_deactivate');

function fvn_fields() {
    return [
        'source_url'=>'Primary source HTTPS URL',
        'source_notes'=>'Verification, original reporting and additional sources',
        'claim_ledger'=>'Material claims and direct evidence, with limitations and conflicting findings',
        'original_contribution'=>'Original reporting or context that adds value beyond the source',
        'story_type'=>'Reporting type: news, developing, analysis, research, or correction',
        'image_url'=>'Original image record / licensing URL',
        'image_credit'=>'Image credit, license and any restrictions',
        'image_context'=>'Image relationship to the event: documentary or illustrative; date and caption accuracy',
        'reviewer'=>'Actual responsible reviewer',
    ];
}
function fvn_box() {
    add_meta_box('fvn-evidence','News evidence and image rights','fvn_box_render','fv_news','normal','high');
}
add_action('add_meta_boxes_fv_news','fvn_box');
function fvn_box_render($post) {
    wp_nonce_field('fvn_review','fvn_nonce');
    foreach (fvn_fields() as $key=>$label) {
        printf('<p><label for="fvn_%1$s">%2$s</label><br><textarea class="widefat" rows="2" id="fvn_%1$s" name="fvn[%1$s]">%3$s</textarea></p>',
            esc_attr($key),esc_html($label),esc_textarea(get_post_meta($post->ID,'_fvn_'.$key,true)));
    }
    echo '<p>Save as draft before publication. A source link is not verification. An image must be cleared at item level and have accurate alternative text.</p>';
    if ($post->post_status==='draft'&&get_post_meta($post->ID,'_fvn_lead_key',true)) {
        echo '<p><a href="'.esc_url(fvn_handoff_url($post->ID)).'">Import private editorial response</a></p>';
    }
    if (fvn_media_draft($post->ID)&&!get_post_thumbnail_id($post->ID)) echo '<p><a href="'.esc_url(fvn_media_url($post->ID)).'">Prepare and attach a cleared image</a></p>';
    echo '<p>Review status: '.(fvn_ready($post->ID)?'Saved snapshot approved':'Not approved / changes require review').'</p>';
    if (current_user_can('publish_posts') && $post->ID && $post->post_status==='draft') {
        echo '<p><a href="'.esc_url(fvn_review_url($post->ID)).'">Review saved draft separately</a></p>';
    }
}
function fvn_save($id) {
    if (wp_is_post_revision($id) || wp_is_post_autosave($id) ||
        !current_user_can('edit_post',$id) ||
        empty($_POST['fvn_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['fvn_nonce'])),'fvn_review')) { return; }
    $data = isset($_POST['fvn']) && is_array($_POST['fvn']) ? wp_unslash($_POST['fvn']) : [];
    foreach (fvn_fields() as $key=>$label) {
        $value = isset($data[$key]) && is_string($data[$key]) ? $data[$key] : '';
        update_post_meta($id,'_fvn_'.$key,substr(sanitize_textarea_field($value),0,4000));
    }
    // Review approval is issued separately by a publisher after saving.
}
add_action('save_post_fv_news','fvn_save');
function fvn_https($url) {
    $p=wp_parse_url($url);
    return is_array($p) && ($p['scheme']??'')==='https' && !empty($p['host']) && empty($p['user']) && empty($p['pass']);
}
function fvn_evidence_complete($id) {
    $p=get_post($id);
    if (!$p||$p->post_type!=='fv_news'||$p->post_password!==''||trim($p->post_title)===''||strpos($p->post_title,'[Research required]')===0||trim(wp_strip_all_tags($p->post_content))==='') return false;
    foreach (fvn_fields() as $key=>$label) {
        $v=get_post_meta($id,'_fvn_'.$key,true);
        if (!is_string($v) || trim($v)==='') return false;
        if (in_array($key,['source_url','image_url'],true) && !fvn_https($v)) return false;
    }
    if (!in_array(strtolower(trim((string)get_post_meta($id,'_fvn_story_type',true))),['news','developing','analysis','research','correction'],true)) return false;
    $image=get_post_thumbnail_id($id);
    $terms=wp_get_post_terms($id,'fv_news_desk',['fields'=>'ids']);
    return $image && wp_attachment_is_image($image) &&
        trim((string)get_post_meta($image,'_wp_attachment_image_alt',true))!=='' &&
        !is_wp_error($terms) && !empty($terms);
}
// Publication is human-only. Existing draft evidence is required; no feed item becomes a post.
function fvn_gate($data,$postarr) {
    if (($data['post_type']??'')==='fv_news' && in_array($data['post_status']??'',['publish','future'],true)) {
        $id=(int)($postarr['ID']??0);
        if (!fvn_publication_enabled()||$data['post_status']==='future'||!current_user_can('publish_posts')||!fvn_ready($id)||!fvn_proposed_matches_saved($data,$id)) $data['post_status']='draft';
    }
    return $data;
}
add_filter('wp_insert_post_data','fvn_gate',10,2);
// Re-evaluate after metabox, terms and featured image writes where available.
function fvn_final_gate($id,$post) {
    if ($post->post_type==='fv_news' && in_array($post->post_status,['publish','future'],true) && (!fvn_publication_enabled()||$post->post_status==='future'||!fvn_ready($id))) {
        remove_action('wp_after_insert_post','fvn_final_gate',100);
        wp_update_post(['ID'=>$id,'post_status'=>'draft']);
        add_action('wp_after_insert_post','fvn_final_gate',100,2);
    }
}
add_action('wp_after_insert_post','fvn_final_gate',100,2);

function fvn_template($template) {
    if (is_post_type_archive('fv_news') || is_tax('fv_news_desk')) {
        return __DIR__.'/archive.php';
    }
    return $template;
}
add_filter('template_include','fvn_template');
function fvn_assets() {
    if (is_post_type_archive('fv_news') || is_tax('fv_news_desk') || is_singular('fv_news')) {
        wp_enqueue_style('fvn-news',plugins_url('news.css',__FILE__),[],'0.12.0');
    }
}
add_action('wp_enqueue_scripts','fvn_assets');
function fvn_evidence($content) {
    if (!is_singular('fv_news') || !in_the_loop() || !is_main_query()) return $content;
    $id=get_the_ID();
    if (!fvn_ready($id)) return $content;
    $source=get_post_meta($id,'_fvn_source_url',true);
    $credit=get_post_meta($id,'_fvn_image_credit',true);
    $image=get_post_meta($id,'_fvn_image_url',true);
    return $content.'<aside class="fvn-evidence"><h2>Sources &amp; image provenance</h2><p><a href="'.esc_url($source).'">Primary source</a></p><p><a href="'.esc_url($image).'">Image record</a> — '.esc_html($credit).'</p><p><a href="'.esc_url(home_url('/editorial-standards/')) .'">Editorial standards</a></p><p>'.fvn_archive_link().'</p></aside>';
}
add_filter('the_content','fvn_evidence',20);

// Source polling is OFF until an operator enables the constant after reviewing the source registry.
// Discovery stores only bounded metadata in a private admin queue, never article bodies or images.
function fvn_sources() {
    return fvn_source_registry();
}
function fvn_schedule($s) { $s['fvn_five_minutes']=['interval'=>300,'display'=>'FV five minutes']; return $s; }
add_filter('cron_schedules','fvn_schedule');
function fvn_enabled() { return fvn_flag('FV_NEWS_DISCOVERY_ENABLED'); }
function fvn_cron_setup() {
    if (fvn_enabled()) {
        if (!wp_next_scheduled('fvn_collect_leads')) wp_schedule_event(time()+60,'fvn_five_minutes','fvn_collect_leads');
    } else {
        if (wp_next_scheduled('fvn_collect_leads')) wp_clear_scheduled_hook('fvn_collect_leads');
    }
}
add_action('init','fvn_cron_setup',20);
function fvn_source_match($url,$domain) {
    if (!fvn_https($url)) return false;
    $host=strtolower((string)wp_parse_url($url,PHP_URL_HOST));
    return $host===$domain || substr($host,-strlen('.'.$domain))==='.' . $domain;
}
function fvn_collect() {
    // Atomic option insert rather than a non-atomic transient check/set.
    // A killed worker leaves an intentional fail-closed lock for operator review.
    if (!fvn_enabled()||!add_option('fvn_lead_lock_v2',time(),'','no')) return;
    try {
        $stored=get_option('fvn_source_leads',[]);
        $leads=[];
        foreach ((array)$stored as $lead) {
            if (!is_array($lead)||empty($lead['url'])) continue;
            $key=fvn_source_key($lead['url']);
            if ($key) $leads[$key]=$lead;
        }
        $health=(array)get_option('fvn_source_health',[]);
        $publishers=(array)get_option('fvn_publisher_health',[]);
        $plan=fvn_source_plan(fvn_sources(),$health,$publishers,time());
        foreach ($plan as $key=>$source) {
            $previous=$health[$key]??[];
            $now=time();
            $domain=$source['domain'];
            // Persist a cooldown before I/O so a stopped worker cannot immediately retry.
            $publishers[$domain]=fvn_publisher_record($domain,$now,0);
            update_option('fvn_publisher_health',$publishers,false);
            $result=fvn_fetch_source($source);
            $status=(int)$result['status'];
            $publishers[$domain]=fvn_publisher_record($domain,time(),$status,$result['retry']??'');
            update_option('fvn_publisher_health',$publishers,false);
            if (!isset($result['feed'])) {
                $health[$key]=fvn_source_health_record($previous,false,$now);
                $health[$key]['http_status']=$status;
                update_option('fvn_source_health',$health,false);
                continue;
            }
            $feed=$result['feed'];
            $accepted=0;
            foreach ($feed->get_items(0,20) as $item) {
                $url=esc_url_raw($item->get_permalink(),['https']);
                $date=(int)$item->get_date('U');
                if (!fvn_source_match($url,$source['domain'])||!$date||$date<$now-7*DAY_IN_SECONDS||$date>$now+300) continue;
                $hash=fvn_source_key($url);
                if (!$hash||isset($leads[$hash])) continue;
                $title=fvn_source_title($item->get_title());
                if (!$title) continue;
                $leads[$hash]=['title'=>$title,'url'=>$url,'published'=>$date,
                    'discovered'=>$now,'source'=>$source['label'],'desk'=>$source['desk']];
                $accepted++;
            }
            $health[$key]=fvn_source_health_record($previous,true,$now,$accepted);
            $health[$key]['http_status']=$status;
        }
        $leads=array_filter($leads,function($l){return ($l['published']??0)>=time()-7*DAY_IN_SECONDS;});
        uasort($leads,function($a,$b){return $b['published']<=>$a['published'];});
        update_option('fvn_source_leads',array_slice($leads,0,150,true),false);
        update_option('fvn_source_health',$health,false);
    } finally {
        delete_option('fvn_lead_lock_v2');
    }
}
add_action('fvn_collect_leads','fvn_collect');
function fvn_admin_menu() {
    add_submenu_page('edit.php?post_type=fv_news','Source leads','Source leads','edit_posts','fvn-leads','fvn_admin');
}
add_action('admin_menu','fvn_admin_menu');
function fvn_admin() {
    if (!current_user_can('edit_posts')) return;
    echo '<div class="wrap"><h1>FV News source leads</h1><p>Private leads only. Verify each item, add original reporting, clear images, and create a separate editorial draft. No automatic publishing.</p>';
    echo '<p>Discovery: '.(fvn_enabled()?'Enabled':'Disabled').'</p>';
    if (get_option('fvn_lead_lock_v2')) echo '<p>Collector locked; investigate the worker before clearing a stale lock.</p>';
    foreach ((array)get_option('fvn_source_health',[]) as $k=>$h) {
        printf('<p>%s: %s — checked %s UTC · consecutive errors %d · new leads %d</p>',esc_html($k),!empty($h['ok'])?'Feed read':'Feed error',esc_html(gmdate('Y-m-d H:i',(int)$h['checked'])),(int)($h['failure_streak']??0),(int)($h['accepted']??0));
    }
    echo '<h2>Publisher pacing</h2><ul>';
    foreach ((array)get_option('fvn_publisher_health',[]) as $domain=>$state) {
        printf('<li>%s: next eligible request %s UTC; last HTTP status %d</li>',esc_html($domain),esc_html(gmdate('Y-m-d H:i',(int)($state['next_allowed']??0))),(int)($state['http_status']??0));
    }
    echo '</ul><h2>Quarantined feeds</h2><ul>';
    foreach (fvn_quarantined_sources() as $key=>$reason) printf('<li>%s: %s</li>',esc_html($key),esc_html($reason));
    echo '</ul>';
    fvn_render_ranked_queue(get_option('fvn_source_leads',[]));
    fvn_render_watchlist();
    echo '</div>';
}

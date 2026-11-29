<?php
// Exercise the actual WordPress query partition; never use against production.
if (PHP_SAPI!=='cli'||getenv('FVN_DISPOSABLE_FIXTURE')!=='1') exit(2);
$_SERVER['HTTP_HOST']='fv-news.invalid';
$_SERVER['REQUEST_URI']='/';
require '/var/www/html/wp-load.php';
if (DB_NAME!=='fvn_fixture'||DB_HOST!=='fvn-db'||!fvn_publication_enabled()) throw new RuntimeException('Not an isolated fixture');
add_filter('pre_wp_mail','__return_true');
add_filter('pre_http_request',function(){return new WP_Error('fixture_offline','Blocked');},1);
$admin=get_user_by('login','fixture_admin');
wp_set_current_user($admin->ID);
function check_rotation($ok,$label) {
    if (!$ok) throw new RuntimeException('FAIL '.$label);
    echo "PASS ".$label."\n";
}
$now=fvn_rotation_now();
$cutoff=fvn_rotation_cutoff($now);
check_rotation($now-$cutoff===43200,'rotation window exactly 12 hours');
check_rotation(str_ends_with(fvn_archive_url(),'/news-archive/'),'dedicated news archive URL');
$rules=get_option('rewrite_rules',[]);
check_rotation(($rules['^news-archive/?$']??'')==='index.php?post_type=fv_news&fvn_archive=1','archive route registered');
check_rotation(isset($rules['^news-archive/page/([1-9][0-9]*)/?$']),'archive pagination route registered');
$base=(int)get_option('fvn_fixture_story_id');
$image=get_post_thumbnail_id($base);
if (!$image) throw new RuntimeException('Fixture image missing');
function story_at($title,$date,$desk,$base,$image,$admin) {
    $id=wp_insert_post(['post_type'=>'fv_news','post_status'=>'draft','post_title'=>$title,
        'post_content'=>'Synthetic rotation fixture article.','post_excerpt'=>'Synthetic test.',
        'post_author'=>$admin,'post_date'=>get_date_from_gmt(gmdate('Y-m-d H:i:s',$date)),
        'post_date_gmt'=>gmdate('Y-m-d H:i:s',$date)],true);
    if (is_wp_error($id)||!$id) throw new RuntimeException('Fixture insert failed');
    foreach (fvn_fields() as $key=>$label) update_post_meta($id,'_fvn_'.$key,wp_slash(get_post_meta($base,'_fvn_'.$key,true)));
    wp_set_object_terms($id,$desk,'fv_news_desk');
    update_post_meta($id,'_thumbnail_id',$image);
    $hash=fvn_snapshot($id);
    if (!$hash) throw new RuntimeException('Fixture evidence invalid');
    update_post_meta($id,'_fvn_approved_by',$admin);
    update_post_meta($id,'_fvn_approved_hash',$hash);
    $result=wp_update_post(['ID'=>$id,'post_status'=>'publish','post_date'=>get_date_from_gmt(gmdate('Y-m-d H:i:s',$date)),
        'post_date_gmt'=>gmdate('Y-m-d H:i:s',$date)],true);
    if (is_wp_error($result)||get_post_status($id)!=='publish') throw new RuntimeException('Fixture publication failed');
    return $id;
}
$fresh=story_at('Rotation fresh',$now-3600,'science-space',$base,$image,$admin->ID);
$near=story_at('Rotation one second before expiry',$cutoff+1,'science-space',$base,$image,$admin->ID);
$boundary=story_at('Rotation exactly twelve hours',$cutoff,'science-space',$base,$image,$admin->ID);
$old=story_at('Rotation older',$now-13*3600,'science-space',$base,$image,$admin->ID);
$old2=story_at('Rotation older two',$now-48*3600,'earth',$base,$image,$admin->ID);
$ids=[$fresh,$near,$boundary,$old,$old2];
$snapshot=[];
foreach ($ids as $id) $snapshot[$id]=[get_post_status($id),get_permalink($id),get_post_field('post_content',$id),get_post_field('post_date_gmt',$id)];
wp_set_current_user(0);
function rotation_main($args) {
    $original=$GLOBALS['wp_the_query'];
    $original_query=$GLOBALS['wp_query'];
    $q=new WP_Query();
    $GLOBALS['wp_the_query']=$q;
    $GLOBALS['wp_query']=$q;
    try {$q->query($args); return array_map(function($p){return (int)$p->ID;},$q->posts);}
    finally {$GLOBALS['wp_the_query']=$original;$GLOBALS['wp_query']=$original_query;}
}
$current=rotation_main(['post_type'=>'fv_news']);
$archive=rotation_main(['post_type'=>'fv_news','fvn_archive'=>'1']);
check_rotation($current===[$fresh,$near],'latest page includes only current twelve-hour stories');
check_rotation($archive===[$boundary,$old,$old2],'archive includes exact cutoff and all older stories');
check_rotation(!array_intersect($current,$archive)&&count(array_merge($current,$archive))===5,'no gaps or overlap at boundary');
$desk=rotation_main(['fv_news_desk'=>'science-space']);
check_rotation($desk===[$fresh,$near],'topic desk shows current window only');
check_rotation(array_map(function($p){return (int)$p->ID;},fvn_portal_stories(12))===$current,'headline modules use same current window');
check_rotation(array_map(function($p){return (int)$p->ID;},fvn_portal_stories(12,'','archive'))===$archive,'fallback uses older archive only');
check_rotation(fvn_live_revision('science-space',$now)!==fvn_live_revision('science-space',$now+1),'aging out changes live revision without publishing');
foreach ($ids as $id) {
    $r=rest_do_request(new WP_REST_Request('GET','/wp/v2/fv_news/'.$id));
    if ($r->get_status()!==200) throw new RuntimeException('Archived article unavailable via REST');
    $readback=[get_post_status($id),get_permalink($id),get_post_field('post_content',$id),get_post_field('post_date_gmt',$id)];
    if ($readback!==$snapshot[$id]) throw new RuntimeException('Rotation changed original article');
}
check_rotation(true,'all articles retain published status, original permalink, content and date');
check_rotation(true,'older individual stories remain publicly accessible via REST');
wp_set_current_user($admin->ID);
foreach ($ids as $id) wp_delete_post($id,true); // synthetic fixture cleanup only
echo "ROTATION_FIXTURE_SUCCESS\n";

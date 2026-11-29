<?php
if (PHP_SAPI!=='cli'||getenv('FVN_DISPOSABLE_FIXTURE')!=='1') exit(2);
$mode=$argv[1]??'';
if (!in_array($mode,['disabled','enabled'],true)) exit(2);
$_SERVER['HTTP_HOST']='fv-news.invalid';
$_SERVER['REQUEST_URI']='/';
require '/var/www/html/wp-load.php';
if (DB_NAME!=='fvn_fixture'||DB_HOST!=='fvn-db'||fvn_publication_enabled()) throw new RuntimeException('Not an isolated editorial fixture');
add_filter('pre_wp_mail','__return_true');
add_filter('pre_http_request',function(){return new WP_Error('fixture_offline','Outbound requests blocked');},1);
$admin=get_user_by('login','fixture_admin');
if (!$admin) throw new RuntimeException('Missing fixture admin');
wp_set_current_user($admin->ID);
function check_editorial($ok,$name) {if (!$ok) throw new RuntimeException('FAIL '.$name);echo 'PASS '.$name."\n";}
if ($mode==='disabled') {
    check_editorial(!fvn_media_enabled()&&!fvn_promotion_enabled(),'editorial and media feature flags off by default');
    exit;
}
require_once ABSPATH.'wp-admin/includes/file.php';
$key=str_repeat('a',64);
$url='https://example.invalid/fixture';
$id=wp_insert_post(['post_type'=>'fv_news','post_status'=>'draft','post_title'=>'[Research required] '.$key,'post_content'=>'','post_excerpt'=>'','post_author'=>$admin->ID],true);
check_editorial(!is_wp_error($id)&&$id>0,'research placeholder created');
update_post_meta($id,'_fvn_lead_key',$key);
update_post_meta($id,'_fvn_source_url',$url);
$raw=wp_json_encode(['schema'=>'fv-news-editorial-response/1','lead_key'=>$key,'primary_source'=>$url,
    'headline'=>'Fixture candidate','summary'=>'Fixture summary','body'=>"Synthetic editorial text.\n\n[fixture_shortcode] must remain literal.",
    'story_type'=>'research','original_contribution'=>'Fixture analysis',
    'claims'=>[['claim'=>'Fixture claim','source_url'=>$url,'evidence'=>'Fixture evidence','limitations'=>'Not real reporting']],
    'images'=>[],'seo_title'=>'Fixture headline','meta_description'=>'Fixture summary']);
update_post_meta($id,'_fvn_research_response',wp_slash($raw));
$candidate=fvn_promotion_candidate($id);
check_editorial(is_array($candidate)&&hash_equals(hash('sha256',$raw),$candidate['hash']),'saved proposal bound to exact fingerprint');
check_editorial(is_wp_error(fvn_promote_candidate($id,str_repeat('b',64)))&&get_post($id)->post_content==='','stale fingerprint rejected without draft change');
add_option('fvn_promote_lock_'.$id,time(),'','no');
check_editorial(is_wp_error(fvn_promote_candidate($id,$candidate['hash'])),'overlapping promotion rejected');
delete_option('fvn_promote_lock_'.$id);
$result=fvn_promote_candidate($id,$candidate['hash']);
$p=get_post($id);
check_editorial($result===$id&&$p->post_status==='draft'&&$p->post_title==='Fixture candidate','candidate copied into editable draft only');
check_editorial(strpos($p->post_content,'[fixture_shortcode]')===false&&strpos($p->post_content,'&#91;fixture_shortcode&#93;')!==false,'candidate shortcodes escaped');
check_editorial(!fvn_ready($id)&&!get_post_meta($id,'_fvn_claim_ledger',true)&&!get_post_thumbnail_id($id),'copy does not attest evidence or imagery');
check_editorial(is_wp_error(fvn_promote_candidate($id,$candidate['hash'])),'nonempty draft cannot be overwritten by promotion');
$rights=['record_url'=>'https://www.usgs.gov/media/images/usgs-researchers-collecting-gas-released-a-small-piece-gas-hydrate-bearing-sediment','credit'=>'USGS','rights_basis'=>'Public Domain per exact source item; historical image, not 2023–24 test footage','context'=>'Historical documentary image released in October 2022','alt'=>'Researchers collecting released gas from a sediment sample','caption'=>'USGS researchers examining hydrate-bearing sediment in an image released in October 2022.'];
$invalid=$rights;unset($invalid['rights_basis']);
check_editorial(is_wp_error(fvn_media_fields($invalid)),'missing image rights rejected');
$invalid=$rights;$invalid['record_url']='http://example.invalid';
check_editorial(is_wp_error(fvn_media_fields($invalid)),'non-HTTPS provenance rejected');
check_editorial(is_wp_error(fvn_prepare_image(__FILE__)),'non-image content rejected');
$synthetic='/tmp/fvn-generated.png';
$canvas=imagecreatetruecolor(1800,1200);imagefill($canvas,0,0,imagecolorallocate($canvas,25,60,90));imagepng($canvas,$synthetic);imagedestroy($canvas);
$prepared=fvn_prepare_image($synthetic);
check_editorial(!is_wp_error($prepared)&&$prepared['width']===1600&&$prepared['height']===1067,'oversize image normalized without cropping');
check_editorial(hash_file('sha256',$prepared['path'])===$prepared['derivative_sha256'],'derivative hash verified');
unlink($prepared['path']);
$has_real=is_file('/tmp/fvn-usgs.jpg');
$input=$has_real?'/tmp/fvn-usgs.jpg':$synthetic;
if (!$has_real) {
    $rights=['record_url'=>$url,'credit'=>'Synthetic fixture','rights_basis'=>'Generated test image only','context'=>'Synthetic test only','alt'=>'Blue fixture rectangle','caption'=>'Synthetic fixture'];
}
$attachment=fvn_media_attach($id,$input,$rights);
check_editorial(!is_wp_error($attachment)&&get_post_thumbnail_id($id)===$attachment,'prepared image attached to draft');
$record=get_post_meta($attachment,'_fvn_media_record',true);
check_editorial(is_array($record)&&$record['original_sha256']===hash_file('sha256',$input)&&$record['derivative_sha256']===hash_file('sha256',get_attached_file($attachment)),'original and stored derivative digests recorded');
check_editorial(get_post_meta($attachment,'_wp_attachment_image_alt',true)===$rights['alt']&&get_post_meta($id,'_fvn_image_url',true)===$rights['record_url'],'image alt and item-level provenance persisted');
check_editorial(!fvn_ready($id)&&get_post_status($id)==='draft','image attestation does not approve article');
check_editorial(is_wp_error(fvn_media_attach($id,$input,$rights)),'existing featured image not overwritten');
if ($has_real) echo 'USGS_MEDIA_RECEIPT '.wp_json_encode(['record_url'=>$rights['record_url'],'original_bytes'=>filesize($input),'original_sha256'=>$record['original_sha256'],'derivative_bytes'=>filesize(get_attached_file($attachment)),'derivative_sha256'=>$record['derivative_sha256'],'width'=>$record['width'],'height'=>$record['height']])."\n";
else echo "Real USGS asset unavailable; image fixture synthetic only.\n";
wp_delete_attachment($attachment,true);
wp_delete_post($id,true);
unlink($synthetic);
echo "EDITORIAL_FIXTURE_SUCCESS\n";

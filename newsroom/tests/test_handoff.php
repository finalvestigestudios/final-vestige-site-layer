<?php
// CLI-only offline validator contract test. Exclude this directory from deploy packaging.
if (PHP_SAPI!=='cli') exit;
define('ABSPATH',__DIR__);
function add_action(...$args){}
function fvn_https($url) {$p=parse_url($url);return is_array($p)&&($p['scheme']??'')==='https'&&!empty($p['host'])&&empty($p['user'])&&empty($p['pass']);}
require __DIR__.'/../v1/handoff.php';
$key=str_repeat('a',64);$url='https://example.org/primary';
$base=['schema'=>'fv-news-editorial-response/1','lead_key'=>$key,'primary_source'=>$url,'headline'=>'Synthetic headline','summary'=>'Synthetic summary','body'=>'Synthetic body','story_type'=>'research','original_contribution'=>'Synthetic contribution','claims'=>[['claim'=>'Synthetic claim','source_url'=>$url,'evidence'=>'Synthetic evidence','limitations'=>'Unverified fixture']],'images'=>[],'seo_title'=>'Synthetic SEO title','meta_description'=>'Synthetic description'];
$count=0;
function expect($ok,$label){global $count;if(!$ok)throw new RuntimeException($label);$count++;echo "PASS $label\n";}
function validate($r){global $key,$url;return fvn_handoff_validate(json_encode($r),$key,$url);}
expect(isset(validate($base)['response']),'valid proposal without image');
$r=$base;$r['images'][]=['record_url'=>$url,'creator'=>'Fixture','rights_basis'=>'Unverified candidate','credit'=>'Fixture','alt'=>'Fixture','context'=>'Illustrative'];expect(isset(validate($r)['response']),'valid image proposal');
$r=$base;$r['lead_key']='wrong';expect(isset(validate($r)['error']),'wrong lead');
$r=$base;$r['primary_source']='https://example.org/other';expect(isset(validate($r)['error']),'wrong primary source');
$r=$base;$r['publish']=true;expect(isset(validate($r)['error']),'publish command rejected');
$r=$base;$r['body']='<script>test</script>';expect(isset(validate($r)['error']),'HTML rejected');
$r=$base;$r['story_type']='breaking';expect(isset(validate($r)['error']),'unsupported story type');
$r=$base;$r['claims']=[];expect(isset(validate($r)['error']),'empty ledger');
$r=$base;$r['claims'][0]['source_url']=[];expect(isset(validate($r)['error']),'malformed evidence URL');
$r=$base;$r['claims'][0]['source_url']='http://example.org/primary';expect(isset(validate($r)['error']),'non-HTTPS evidence');
$r=$base;$r['claims'][0]['limitations']='';expect(isset(validate($r)['error']),'missing limitations');
$r=$base;$r['images'][]=['record_url'=>[],'creator'=>'Fixture','rights_basis'=>'x','credit'=>'x','alt'=>'x','context'=>'x'];expect(isset(validate($r)['error']),'malformed image URL');
$r=$base;$r['images'][]=['record_url'=>$url,'creator'=>'Fixture','rights_basis'=>'','credit'=>'x','alt'=>'x','context'=>'x'];expect(isset(validate($r)['error']),'missing image rights basis');
$r=$base;$r['headline']=str_repeat('x',221);expect(isset(validate($r)['error']),'oversized headline');
expect(isset(fvn_handoff_validate('{bad',$key,$url)['error']),'malformed JSON');
expect(isset(fvn_handoff_validate(str_repeat('a',48001),$key,$url)['error']),'oversized payload');
echo "$count checks passed\n";

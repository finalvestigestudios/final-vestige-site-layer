<?php
// Offline contract tests with minimal WordPress function substitutes; not WP integration.
if (PHP_SAPI !== 'cli') exit;
define('ABSPATH', __DIR__);
function wp_parse_url($url) {return parse_url($url);}
function fvn_https($url) {$p=parse_url($url);return is_array($p)&&($p['scheme']??'')==='https'&&!empty($p['host'])&&empty($p['user'])&&empty($p['pass']);}
require __DIR__.'/sources.php';
require __DIR__.'/pacing.php';
function check($condition,$name) {if (!$condition) throw new RuntimeException($name);echo "PASS $name\n";}
check(count(fvn_source_registry())===25,'25 feed entries');
check(count(array_unique(array_column(fvn_source_registry(),'url')))===25,'unique feed endpoints');
check(count(fvn_manual_watch_registry())===5,'five manual watch pages');
$desks=array_unique(array_merge(array_column(fvn_source_registry(),'desk'),array_column(fvn_manual_watch_registry(),'desk'))); sort($desks);
check($desks===['archaeology','earth','engineering-failures','hidden-record','mind','mysteries','science-space','technology'],'all eight desks represented');
check(fvn_source_key('https://NEWS.MIT.EDU/2026/story?x=2&utm_source=foo#top')===fvn_source_key('https://news.mit.edu/2026/story?x=2'),'campaign and fragment stripped');
check(fvn_source_key('https://news.mit.edu/article?id=1')!==fvn_source_key('https://news.mit.edu/article?id=2'),'meaningful query preserved');
check(fvn_source_key('http://news.mit.edu/article')==='','non-HTTPS rejected');
check(fvn_source_key('https://person:pass@news.mit.edu/article')==='','userinfo rejected');
$a=fvn_source_health_record([],true,100,2);$b=fvn_source_health_record($a,false,200);$c=fvn_source_health_record($b,false,300);$d=fvn_source_health_record($c,true,400,1);
check($b['last_success']===100&&$c['failure_streak']===2,'failure streak preserves last success');
check($d['failure_streak']===0&&$d['last_success']===400&&$d['accepted']===1,'recovery resets failure streak');

$registry=fvn_source_registry();
check(count(fvn_active_sources($registry))===23,'two malformed feeds quarantined');
$now=1800000000;
$plan=fvn_source_plan($registry,[],[],$now);
check(count($plan)===7&&count(array_unique(array_column($plan,'domain')))===7,'one request per publisher');
check(isset($plan['mit-research'])&&!isset($plan['nasa-photojournal']),'primary feed prioritized and quarantines excluded');
$state=['mit.edu'=>fvn_publisher_record('mit.edu',$now,429,'7200')];
check(!in_array('mit.edu',array_column(fvn_source_plan($registry,[],$state,$now+3600),'domain'),true),'publisher-wide Retry-After respected');
check(fvn_retry_delay(gmdate(DATE_RFC7231,$now+4000),$now,1800)===4000,'HTTP-date Retry-After');
check(fvn_publisher_record('loc.gov',$now,429)['next_allowed']===$now+1800,'429 fallback');
check(fvn_publisher_record('loc.gov',$now,200)['next_allowed']===$now+600,'LOC normal request gap');
$health=['mit-research'=>['checked'=>$now-300,'failure_streak'=>0]];
$plan=fvn_source_plan($registry,$health,[],$now);
check(!isset($plan['mit-research'])&&in_array('mit.edu',array_column($plan,'domain'),true),'specialty feed receives intervening slot');

<?php
// Offline contract tests with minimal WordPress function substitutes; not WP integration.
if (PHP_SAPI !== 'cli') exit;
define('ABSPATH', __DIR__);
function wp_parse_url($url) {return parse_url($url);}
function fvn_https($url) {$p=parse_url($url);return is_array($p)&&($p['scheme']??'')==='https'&&!empty($p['host'])&&empty($p['user'])&&empty($p['pass']);}
require __DIR__.'/sources.php';
function check($condition,$name) {if (!$condition) throw new RuntimeException($name);echo "PASS $name\n";}
check(count(fvn_source_registry())===8,'eight feed entries');
check(count(array_unique(array_column(fvn_source_registry(),'url')))===8,'unique feed endpoints');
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

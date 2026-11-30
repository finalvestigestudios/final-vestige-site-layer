<?php
// Real WordPress collector against bounded live-response captures or deterministic test XML.
// No external requests, production credentials, or published content in this fixture.
if (PHP_SAPI!=='cli'||getenv('FVN_DISPOSABLE_FIXTURE')!=='1') exit(2);
$mode=$argv[1]??'';
if (!in_array($mode,['captured','synthetic'],true)) exit(2);
$_SERVER['HTTP_HOST']='fv-news.invalid';
$_SERVER['REQUEST_URI']='/';
require '/var/www/html/wp-load.php';
if (DB_NAME!=='fvn_fixture'||DB_HOST!=='fvn-db'||!fvn_enabled()||fvn_publication_enabled()) throw new RuntimeException('Not an isolated discovery-only fixture');
add_filter('pre_wp_mail','__return_true');
function expect_collector($condition,$label) {
    if (!$condition) throw new RuntimeException('FAIL '.$label);
    echo "PASS ".$label."\n";
}
$registry=fvn_active_sources(fvn_source_registry());
$by_url=[];
$captures=0;
foreach ($registry as $key=>$src) {
    $by_url[$src['url']]=[$key,$src];
    if (is_file('/tmp/fvn-captures/'.$key.'.xml')) $captures++;
}
// Test real SimplePie parsing while preserving isolation and avoiding stale cache.
add_action('wp_feed_options',function($feed){$feed->enable_cache(false);},99);
$requests=0;
add_filter('pre_http_request',function($pre,$args,$url) use ($mode,$by_url,&$requests) {
    if (!isset($by_url[$url])) return new WP_Error('fixture_block','Outbound request blocked');
    $requests++;
    [$key,$src]=$by_url[$url];
    if ($mode==='captured') {
        $file='/tmp/fvn-captures/'.$key.'.xml';
        if (!is_file($file)||filesize($file)>2000000) return new WP_Error('fixture_unavailable','No validated response capture');
        $body=file_get_contents($file);
    } else {
        if ($key==='ntsb-press') return ['headers'=>['retry-after'=>'7200'],'body'=>'','response'=>['code'=>429,'message'=>'Too Many Requests'],'cookies'=>[],'filename'=>null];
        $base='https://'.$src['domain'].'/fvn-fixture/'.$key;
        $item=function($title,$url,$date) {
            return '<item><title>'.esc_html($title).'</title><link>'.esc_html($url).'</link><guid>'.esc_html($url).'</guid><pubDate>'.gmdate(DATE_RSS,$date).'</pubDate><description>PRIVATE-RAW-FIXTURE-BODY</description></item>';
        };
        $now=time();
        $body='<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"><channel><title>Fixture</title><link>'.esc_html($src['url']).'</link><description>Fixture</description>'.
            $item('Fresh discovery',$base,$now-60).
            $item('Campaign duplicate',$base.'?utm_source=test',$now-120).
            $item('Old report',$base.'/stale',$now-8*DAY_IN_SECONDS).
            $item('Future report',$base.'/future',$now+DAY_IN_SECONDS).
            $item('Foreign source','https://example.invalid/fvn-fixture/'.$key,$now-60).
            '</channel></rss>';
    }
    return ['headers'=>['content-type'=>'application/rss+xml; charset=UTF-8'],'body'=>$body,'response'=>['code'=>200,'message'=>'OK'],'cookies'=>[],'filename'=>null];
},99,3);
delete_option('fvn_source_leads');
delete_option('fvn_source_health');
delete_option('fvn_publisher_health');
delete_option('fvn_lead_lock_v2');
$before=wp_count_posts('fv_news');
fvn_collect();
$first_requests=$requests;
expect_collector($first_requests===7,'one actual HTTP request per publisher in first pass');
$requests=0;
fvn_collect();
expect_collector($requests===0,'publisher cooldown blocks immediate repeat');
if ($mode==='synthetic') {
    $state=(array)get_option('fvn_publisher_health',[]);
    expect_collector($state['ntsb.gov']['http_status']===429&&$state['ntsb.gov']['next_allowed']>=time()+7190,'429 Retry-After stored across publisher');
}
// Advance only fixture's persisted publisher cooldowns; source freshness remains real.
for ($i=0;$i<count($registry);$i++) {
    if (count((array)get_option('fvn_source_health',[]))===count($registry)) break;
    $state=(array)get_option('fvn_publisher_health',[]);
    foreach ($state as &$publisher) $publisher['next_allowed']=time()-1;
    unset($publisher);
    update_option('fvn_publisher_health',$state,false);
    fvn_collect();
}
$leads=(array)get_option('fvn_source_leads',[]);
$health=(array)get_option('fvn_source_health',[]);
$after=wp_count_posts('fv_news');
expect_collector(!get_option('fvn_lead_lock_v2'),'collector releases lock after run');
expect_collector(count($health)===count($registry),'collector records health for every active endpoint');
expect_collector(!isset($health['nasa-photojournal'])&&!isset($health['nasa-earth-photos']),'quarantined feeds not requested');
expect_collector((array)$before===(array)$after,'collector creates no posts');
expect_collector(count($leads)<=150,'bounded private lead queue');
foreach ($leads as $key=>$lead) {
    if ($key!==fvn_source_key($lead['url'])||$lead['published']<time()-7*DAY_IN_SECONDS||$lead['published']>time()+300||
        array_diff(array_keys($lead),['title','url','published','discovered','source','desk'])) throw new RuntimeException('Invalid private lead record');
}
expect_collector(strpos(wp_json_encode($leads),'PRIVATE-RAW-FIXTURE-BODY')===false,'collector does not store source body');
if ($mode==='synthetic') {
    expect_collector(count($leads)===count($registry)-1,'dedupe, age, future and foreign-domain rejection through real parser');
    expect_collector(!$health['ntsb-press']['ok']&&$health['ntsb-press']['failure_streak']===1,'source 429 isolated');
    $requests=0;
    add_option('fvn_lead_lock_v2',time(),'','no');
    fvn_collect();
    expect_collector($requests===0,'overlapping collector blocked');
    delete_option('fvn_lead_lock_v2');
    fvn_collect();
    expect_collector(count((array)get_option('fvn_source_leads'))===count($leads),'repeated collection remains idempotent');
    expect_collector(((array)get_option('fvn_source_health'))['ntsb-press']['failure_streak']===1,'failed endpoint backoff preserves health');
} else {
    $ok=count(array_filter($health,function($h){return !empty($h['ok']);}));
    echo 'WORDPRESS_COLLECTOR_LIVE '.wp_json_encode(['captured'=>$captures,'parsed'=>$ok,'unique_recent_leads'=>count($leads),'requests'=>$requests,'by_source'=>array_map(function($h){return ['ok'=>$h['ok'],'accepted'=>$h['accepted']];},$health)])."\n";
    if ($captures>0) expect_collector($ok>0,'at least one live response parsed by actual WordPress collector');
    else echo "No response captures available; live replay inconclusive.\n";
}

if ($mode==='synthetic') {
    $base='https://news.mit.edu/fvn-fixture-redirect';
    expect_collector(fvn_feed_redirect('/rss/research',$base,'mit.edu')==='https://news.mit.edu/rss/research','relative publisher redirect accepted');
    expect_collector(fvn_feed_redirect('https://other.mit.edu/rss',$base,'mit.edu')==='https://other.mit.edu/rss','same-publisher HTTPS redirect accepted');
    foreach (['https://mit.edu.example.invalid/rss','https://example.invalid/rss','http://news.mit.edu/rss','https://user:pass@news.mit.edu/rss','https://news.mit.edu:444/rss'] as $bad)
        expect_collector(fvn_feed_redirect($bad,$base,'mit.edu')==='','unsafe redirect refused: '.$bad);
    $seen=[];
    $scenario='same';
    $redirect_fixture=function($pre,$args,$url) use (&$seen,&$scenario,$base) {
        $seen[]=$url;
        if ($url===$base) {
            $target=$scenario==='same'?'/fvn-fixture-final':($scenario==='loop'?$base:'https://example.invalid/rss');
            return ['headers'=>['location'=>$target],'body'=>'','response'=>['code'=>302,'message'=>'Found'],'cookies'=>[],'filename'=>null];
        }
        if ($url==='https://news.mit.edu/fvn-fixture-final') {
            $body='<?xml version="1.0"?><rss version="2.0"><channel><title>Fixture redirect</title><link>https://news.mit.edu/</link><description>Fixture</description><item><title>Fresh fixture</title><link>https://news.mit.edu/test</link><pubDate>'.gmdate(DATE_RSS).'</pubDate></item></channel></rss>';
            return ['headers'=>['content-type'=>'application/rss+xml'],'body'=>$body,'response'=>['code'=>200,'message'=>'OK'],'cookies'=>[],'filename'=>null];
        }
        return new WP_Error('fixture_refused','External request blocked');
    };
    add_filter('pre_http_request',$redirect_fixture,1000,3);
    $source=['url'=>$base,'domain'=>'mit.edu'];
    $result=fvn_fetch_source($source);
    expect_collector(isset($result['feed'])&&count($seen)===2,'bounded redirect followed and resulting RSS parsed');
    $seen=[];$scenario='foreign';
    $result=fvn_fetch_source($source);
    expect_collector(!isset($result['feed'])&&count($seen)===1,'cross-publisher redirect never requested');
    $seen=[];$scenario='loop';
    $result=fvn_fetch_source($source);
    expect_collector(!isset($result['feed'])&&count($seen)===1,'redirect loop blocked before repeated request');
    remove_filter('pre_http_request',$redirect_fixture,1000);
}

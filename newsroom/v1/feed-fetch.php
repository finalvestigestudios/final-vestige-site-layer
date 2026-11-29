<?php
if (!defined('ABSPATH')) exit;

// One bounded, same-source HTTPS request. Do not follow redirects or fetch enclosure URLs.
function fvn_fetch_source($source) {
    $url=$source['url'];
    if (!fvn_source_match($url,$source['domain'])||!in_array(wp_parse_url($url,PHP_URL_PORT),[null,443],true)) return ['status'=>0,'error'=>'Source URL refused'];
    $response=wp_safe_remote_get($url,[
        'timeout'=>8,'redirection'=>0,'limit_response_size'=>2000001,
        'user-agent'=>'FV-Newsroom-Feed/1.0; '.home_url('/'),
        'headers'=>['Accept'=>'application/rss+xml, application/atom+xml, application/xml, text/xml'],
    ]);
    if (is_wp_error($response)) return ['status'=>0,'error'=>'HTTP request failed'];
    $status=(int)wp_remote_retrieve_response_code($response);
    $retry=wp_remote_retrieve_header($response,'retry-after');
    if ($status!==200) return ['status'=>$status,'retry'=>$retry,'error'=>'HTTP response not OK'];
    $raw=wp_remote_retrieve_body($response);
    if (!is_string($raw)||$raw===''||strlen($raw)>2000000||strpos($raw,"\0")!==false||stripos($raw,'<!DOCTYPE')!==false||stripos($raw,'<!ENTITY')!==false)
        return ['status'=>$status,'error'=>'Invalid or oversized XML'];
    // Parse only the already retrieved bytes, never auto-discover or fetch another URL.
    if (!class_exists('SimplePie\\SimplePie',false)) require_once ABSPATH.WPINC.'/class-simplepie.php';
    require_once ABSPATH.WPINC.'/class-wp-simplepie-sanitize-kses.php';
    $feed=new SimplePie\SimplePie();
    $feed->get_registry()->register(SimplePie\Sanitize::class,'WP_SimplePie_Sanitize_KSES',true);
    $feed->enable_cache(false);
    $feed->set_raw_data($raw);
    if (!$feed->init()||$feed->error()) return ['status'=>$status,'error'=>'Feed parsing failed'];
    return ['status'=>$status,'feed'=>$feed];
}

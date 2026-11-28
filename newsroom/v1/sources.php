<?php
if (!defined('ABSPATH')) exit;

// Directory-backed discovery endpoints. Not a grant of republication rights.
// Runtime feed parsing, usage review and availability are still required.
function fvn_source_registry() {
    return [
        'nasa'=>['label'=>'NASA News Releases','url'=>'https://www.nasa.gov/news-release/feed/','domain'=>'nasa.gov','desk'=>'science-space','directory'=>'https://www.nasa.gov/rss-feeds/'],
        'noaa'=>['label'=>'NOAA','url'=>'https://www.noaa.gov/rss.xml','domain'=>'noaa.gov','desk'=>'earth','directory'=>'https://www.noaa.gov/rss-feeds'],
        'mit-research'=>['label'=>'MIT Research','url'=>'https://news.mit.edu/rss/research','domain'=>'mit.edu','desk'=>'technology','directory'=>'https://news.mit.edu/rss'],
        'mit-anthropology'=>['label'=>'MIT Anthropology','url'=>'https://news.mit.edu/rss/topic/anthropology','domain'=>'mit.edu','desk'=>'archaeology','directory'=>'https://news.mit.edu/rss'],
        'mit-neuroscience'=>['label'=>'MIT Neuroscience','url'=>'https://news.mit.edu/rss/topic/neuroscience-neurology-and-cognitive-sciences','domain'=>'mit.edu','desk'=>'mind','directory'=>'https://news.mit.edu/rss'],
    ];
}
function fvn_source_key($url) {
    $p=wp_parse_url($url);
    if (!is_array($p)||empty($p['host'])||!fvn_https($url)) return '';
    // Strip fragments and only explicit campaign parameters. Preserve content IDs.
    $pairs=[];
    foreach (explode('&',$p['query']??'') as $pair) {
        if ($pair==='') continue;
        $name=strtolower(rawurldecode(explode('=',$pair,2)[0]));
        if (strpos($name,'utm_')===0||in_array($name,['fbclid','gclid','msclkid'],true)) continue;
        $pairs[]=$pair;
    }
    $normalized='https://'.strtolower($p['host']).(isset($p['port'])?':'.$p['port']:'').($p['path']??'/').($pairs?'?'.implode('&',$pairs):'');
    return hash('sha256',$normalized);
}
function fvn_source_title($raw) {
    $text=trim(sanitize_text_field(wp_strip_all_tags((string)$raw)));
    return function_exists('mb_substr')?mb_substr($text,0,500):wp_html_excerpt($text,500,'');
}
function fvn_source_health_record($previous,$ok,$now,$count=0) {
    return [
        'ok'=>(bool)$ok,'checked'=>(int)$now,
        'last_success'=>$ok?(int)$now:(int)($previous['last_success']??0),
        'failure_streak'=>$ok?0:(int)($previous['failure_streak']??0)+1,
        'accepted'=>(int)$count,
    ];
}

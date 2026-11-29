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
        'usgs-national'=>['label'=>'USGS National News','url'=>'https://www.usgs.gov/news/national-news-release/feed','domain'=>'usgs.gov','desk'=>'earth','directory'=>'https://www.usgs.gov/news/news-releases/national-news-releases'],
        'ntsb-press'=>['label'=>'NTSB Press Releases','url'=>'https://www.ntsb.gov/_layouts/feed.aspx?page=674e62a9-4f3b-4058-846b-150bc1c21aa0&pageurl=%2FPages%2FRSS-Feed-Page.aspx&web=%2F&wp=5c78a16b-edcb-475c-8a9c-93c00783cd61&xsl=1','domain'=>'ntsb.gov','desk'=>'engineering-failures','directory'=>'https://www.ntsb.gov/pages/rss.aspx'],
        'ntsb-reports'=>['label'=>'NTSB Reports','url'=>'https://www.ntsb.gov/_layouts/feed.aspx?page=674e62a9-4f3b-4058-846b-150bc1c21aa0&pageurl=%2FPages%2FRSS-Feed-Page.aspx&web=%2F&wp=4d4ae30f-92c9-4e6c-9c58-6bac99822531&xsl=1','domain'=>'ntsb.gov','desk'=>'engineering-failures','directory'=>'https://www.ntsb.gov/pages/rss.aspx'],
        'mit-history'=>['label'=>'MIT History','url'=>'https://news.mit.edu/rss/topic/history','domain'=>'mit.edu','desk'=>'archaeology','directory'=>'https://news.mit.edu/rss'],
        'mit-oceans'=>['label'=>'MIT Ocean Science','url'=>'https://news.mit.edu/rss/topic/oceans','domain'=>'mit.edu','desk'=>'earth','directory'=>'https://news.mit.edu/rss'],
        'mit-physics'=>['label'=>'MIT Physics','url'=>'https://news.mit.edu/rss/topic/physics','domain'=>'mit.edu','desk'=>'science-space','directory'=>'https://news.mit.edu/rss'],
        'mit-robotics'=>['label'=>'MIT Robotics','url'=>'https://news.mit.edu/topic/mitrobotics-rss.xml','domain'=>'mit.edu','desk'=>'technology','directory'=>'https://news.mit.edu/rss'],
        'mit-space'=>['label'=>'MIT Space','url'=>'https://news.mit.edu/topic/mitspace-rss.xml','domain'=>'mit.edu','desk'=>'science-space','directory'=>'https://news.mit.edu/rss'],
        'mit-energy'=>['label'=>'MIT Energy','url'=>'https://news.mit.edu/rss/topic/energy','domain'=>'mit.edu','desk'=>'technology','directory'=>'https://news.mit.edu/rss'],
        'mit-materials'=>['label'=>'MIT Materials','url'=>'https://news.mit.edu/rss/topic/materials-science-and-engineering','domain'=>'mit.edu','desk'=>'technology','directory'=>'https://news.mit.edu/rss'],
        'mit-ai'=>['label'=>'MIT AI','url'=>'https://news.mit.edu/topic/mitartificial-intelligence2-rss.xml','domain'=>'mit.edu','desk'=>'technology','directory'=>'https://news.mit.edu/rss'],
        'usgs-featured'=>['label'=>'USGS Featured Stories','url'=>'https://www.usgs.gov/news/featured-story/feed','domain'=>'usgs.gov','desk'=>'earth','directory'=>'https://www.usgs.gov/news/featured-stories'],
        'nasa-photojournal'=>['label'=>'NASA Photojournal','url'=>'https://science.nasa.gov/feed/photojournal/latest-content/','domain'=>'nasa.gov','desk'=>'science-space','directory'=>'https://science.nasa.gov/photojournal/rss-feeds/'],
        'nasa-earth-photos'=>['label'=>'NASA Earth Photojournal','url'=>'https://science.nasa.gov/feed/photojournal/gallery/earth','domain'=>'nasa.gov','desk'=>'earth','directory'=>'https://science.nasa.gov/photojournal/rss-feeds/'],
        'nsf-news'=>['label'=>'NSF News','url'=>'https://www.nsf.gov/rss/rss_www_news.xml','domain'=>'nsf.gov','desk'=>'technology','directory'=>'https://www.nsf.gov/rss'],
        'loc-timeless'=>['label'=>'LOC Timeless','url'=>'https://blogs.loc.gov/loc/feed/','domain'=>'loc.gov','desk'=>'hidden-record','directory'=>'https://www.loc.gov/subscribe/'],
        'loc-rare-books'=>['label'=>'LOC Bibliomania','url'=>'https://blogs.loc.gov/bibliomania/feed/','domain'=>'loc.gov','desk'=>'hidden-record','directory'=>'https://www.loc.gov/subscribe/'],
        'loc-science'=>['label'=>'LOC Inside Adams','url'=>'https://blogs.loc.gov/inside_adams/feed/','domain'=>'loc.gov','desk'=>'technology','directory'=>'https://www.loc.gov/subscribe/'],
        'loc-manuscripts'=>['label'=>'LOC Unfolding History','url'=>'https://blogs.loc.gov/manuscripts/feed/','domain'=>'loc.gov','desk'=>'hidden-record','directory'=>'https://www.loc.gov/subscribe/'],
        'loc-maps'=>['label'=>'LOC Worlds Revealed','url'=>'https://blogs.loc.gov/maps/feed/','domain'=>'loc.gov','desk'=>'archaeology','directory'=>'https://www.loc.gov/subscribe/'],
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

function fvn_manual_watch_registry() {
    return [
        'archives'=>['label'=>'National Archives News','url'=>'https://www.archives.gov/news','desk'=>'hidden-record'],
        'archives-press'=>['label'=>'National Archives Press Releases','url'=>'https://www.archives.gov/press/press-releases','desk'=>'hidden-record'],
        'aaro-reports'=>['label'=>'AARO Congressional and Press Products','url'=>'https://www.aaro.mil/Congressional-Press-Products/','desk'=>'mysteries'],
        'aaro-imagery'=>['label'=>'AARO Official Imagery','url'=>'https://www.aaro.mil/UAP-Cases/Official-UAP-Imagery/','desk'=>'mysteries'],
        'smithsonian'=>['label'=>'Smithsonian Newsdesk','url'=>'https://www.si.edu/newsdesk','desk'=>'archaeology'],
    ];
}

<?php
if (!defined('ABSPATH')) exit;

// Failed XML candidates remain visible for maintenance, never automatically polled.
function fvn_quarantined_sources() {
    return ['nasa-photojournal'=>'Repeated XML parsing error','nasa-earth-photos'=>'Repeated XML parsing error'];
}
function fvn_active_sources($registry) {
    return array_diff_key($registry,fvn_quarantined_sources());
}
function fvn_publisher_gap($domain) {
    return $domain==='loc.gov'?600:300;
}
function fvn_source_due($key,$previous,$now) {
    $checked=(int)($previous['checked']??0);
    if (!$checked) return true;
    $fail=(int)($previous['failure_streak']??0);
    if ($fail>0) return $now-$checked>=min(3600,300*(2**min(4,$fail)));
    return $now-$checked>=300;
}
function fvn_source_plan($registry,$health,$publishers,$now) {
    $groups=[];
    foreach (fvn_active_sources($registry) as $key=>$source) {
        $domain=$source['domain'];
        if (!fvn_source_due($key,$health[$key]??[],$now)) continue;
        if ($now<(int)($publishers[$domain]['next_allowed']??0)) continue;
        $groups[$domain][]=$key;
    }
    $plan=[];
    foreach ($groups as $domain=>$keys) {
        usort($keys,function($a,$b) use ($health){
            return ((int)($health[$a]['checked']??0)<=>(int)($health[$b]['checked']??0))?:strcmp($a,$b);
        });
        // MIT's broad research feed gets a slot every ten minutes when due,
        // with other slots assigned to the least-recently-checked feed.
        $key=$keys[0];
        if ($domain==='mit.edu'&&in_array('mit-research',$keys,true)&&
            $now-(int)($health['mit-research']['checked']??0)>=600) $key='mit-research';
        $plan[$key]=$registry[$key];
    }
    return $plan;
}
function fvn_retry_delay($header,$now,$fallback) {
    if (is_array($header)) $header=reset($header);
    $header=is_string($header)?trim($header):'';
    if ($header!==''&&ctype_digit($header)) {
        // Avoid integer overflow; extremely long cooldowns require manual review.
        return max(1,min(31536000,(int)$header));
    }
    if ($header!=='') {
        $date=strtotime($header);
        if ($date!==false&&$date>$now) return min(31536000,$date-$now);
    }
    return (int)$fallback;
}
function fvn_publisher_record($domain,$now,$status,$retry='') {
    $delay=fvn_publisher_gap($domain);
    if ($status===429||$status===503) {
        $delay=max($delay,fvn_retry_delay($retry,$now,$status===429?1800:600));
    }
    return ['last_attempt'=>(int)$now,'next_allowed'=>(int)$now+$delay,'http_status'=>(int)$status];
}

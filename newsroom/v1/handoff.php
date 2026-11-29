<?php
if (!defined('ABSPATH')) exit;

// Research responses are untrusted proposals, never approval or publishing commands.
function fvn_handoff_validate($raw,$expected_key,$expected_url) {
    if (!is_string($raw)||strlen($raw)>48000) return ['error'=>'Response exceeds 48 KB or is not text.'];
    $r=json_decode($raw,true,16);
    if (!is_array($r)||json_last_error()!==JSON_ERROR_NONE) return ['error'=>'Invalid JSON.'];
    $keys=['schema','lead_key','primary_source','headline','summary','body','story_type','original_contribution','claims','images','seo_title','meta_description'];
    if (count($r)!==count($keys)||array_diff($keys,array_keys($r))) return ['error'=>'Unexpected or missing fields.'];
    if ($r['schema']!=='fv-news-editorial-response/1'||$r['lead_key']!==$expected_key||$r['primary_source']!==$expected_url) return ['error'=>'Response does not match this lead.'];
    foreach (['headline'=>220,'summary'=>900,'body'=>16000,'original_contribution'=>1800,'seo_title'=>120,'meta_description'=>320] as $k=>$max) {
        if (!is_string($r[$k])||trim($r[$k])===''||strlen($r[$k])>$max||strip_tags($r[$k])!==$r[$k]) return ['error'=>'Invalid plain-text field: '.$k];
    }
    if (!in_array($r['story_type'],['news','developing','analysis','research','correction'],true)) return ['error'=>'Invalid reporting type.'];
    if (!is_array($r['claims'])||count($r['claims'])<1||count($r['claims'])>16||array_values($r['claims'])!==$r['claims']) return ['error'=>'Provide 1–16 material claims.'];
    foreach ($r['claims'] as $c) {
        if (!is_array($c)||count($c)!==4||array_diff(['claim','source_url','evidence','limitations'],array_keys($c))||!is_string($c['source_url']??null)||!fvn_https($c['source_url'])) return ['error'=>'Invalid claim evidence record.'];
        foreach (['claim','evidence','limitations'] as $k) {
            if (!is_string($c[$k])||strlen($c[$k])>1000||trim($c[$k])===''||strip_tags($c[$k])!==$c[$k]) return ['error'=>'Incomplete claim or limitations.'];
        }
    }
    if (!is_array($r['images'])||count($r['images'])>5||array_values($r['images'])!==$r['images']) return ['error'=>'Invalid image candidates.'];
    foreach ($r['images'] as $im) {
        if (!is_array($im)||count($im)!==6||array_diff(['record_url','creator','rights_basis','credit','alt','context'],array_keys($im))||!is_string($im['record_url']??null)||!fvn_https($im['record_url'])) return ['error'=>'Invalid image record.'];
        foreach (['creator','rights_basis','credit','alt','context'] as $k) {
            if (!is_string($im[$k])||strlen($im[$k])>500||trim($im[$k])===''||strip_tags($im[$k])!==$im[$k]) return ['error'=>'Incomplete image provenance.'];
        }
    }
    return ['response'=>$r];
}
function fvn_handoff_url($id) {
    return add_query_arg(['post_type'=>'fv_news','page'=>'fvn-handoff','story'=>(int)$id],admin_url('edit.php'));
}
function fvn_handoff_menu() {
    add_submenu_page('edit.php?post_type=fv_news','Editorial response','Editorial response','edit_posts','fvn-handoff','fvn_handoff_screen');
}
add_action('admin_menu','fvn_handoff_menu');
function fvn_handoff_draft($id) {
    $p=get_post($id);
    return $p&&$p->post_type==='fv_news'&&$p->post_status==='draft'&&current_user_can('edit_post',$id)&&preg_match('/^[a-f0-9]{64}$/D',(string)get_post_meta($id,'_fvn_lead_key',true));
}
function fvn_handoff_screen() {
    $id=isset($_GET['story'])?absint($_GET['story']):0;
    echo '<div class="wrap"><h1>FV editorial response</h1>';
    if (!fvn_handoff_draft($id)) {echo '<p>Open an existing source-lead draft and follow its editorial response link.</p></div>';return;}
    $key=get_post_meta($id,'_fvn_lead_key',true);
    $url=get_post_meta($id,'_fvn_source_url',true);
    $saved=get_post_meta($id,'_fvn_research_response',true);
    echo '<p>Import an AI or researcher proposal. This stores a private candidate only; it never modifies the article, selects an image, records approval, or publishes.</p>';
    echo '<p>Lead: <code>'.esc_html($key).'</code><br>Primary source: <a href="'.esc_url($url).'">'.esc_html($url).'</a></p>';
    if ($saved) echo '<p>Existing candidate (unverified):</p><pre style="white-space:pre-wrap">'.esc_html($saved).'</pre>';
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
    wp_nonce_field('fvn_handoff_'.$id);
    printf('<input type="hidden" name="action" value="fvn_handoff"><input type="hidden" name="story" value="%d">',$id);
    echo '<label for="fvn_response">Editorial response JSON</label><textarea id="fvn_response" name="response" rows="18" class="large-text code" required></textarea>';
    submit_button('Save private research candidate');
    echo '</form>';
    fvn_promotion_form($id);
    echo '</div>';
}
function fvn_handoff_save() {
    $id=isset($_POST['story'])?absint($_POST['story']):0;
    if (($_SERVER['REQUEST_METHOD']??'')!=='POST'||!fvn_handoff_draft($id)) wp_die('Forbidden','',['response'=>403]);
    check_admin_referer('fvn_handoff_'.$id);
    $raw=isset($_POST['response'])&&is_string($_POST['response'])?wp_unslash($_POST['response']):'';
    $r=fvn_handoff_validate($raw,get_post_meta($id,'_fvn_lead_key',true),get_post_meta($id,'_fvn_source_url',true));
    if (isset($r['error'])) wp_die(esc_html($r['error']),'',['response'=>400]);
    // Protected metadata is not registered for REST. Never fill evidence or review fields automatically.
    $json=wp_json_encode($r['response'],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES);
    if ($json===false) wp_die('Encoding failed','',['response'=>400]);
    $saved=update_post_meta($id,'_fvn_research_response',wp_slash($json));
    if ($saved===false&&get_post_meta($id,'_fvn_research_response',true)!==$json) wp_die('Candidate could not be saved','',['response'=>500]);
    update_post_meta($id,'_fvn_research_response_at',gmdate(DATE_W3C));
    wp_safe_redirect(fvn_handoff_url($id));exit;
}
add_action('admin_post_fvn_handoff','fvn_handoff_save');

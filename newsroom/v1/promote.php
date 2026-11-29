<?php
if (!defined('ABSPATH')) exit;

function fvn_promotion_enabled() {
    return defined('FV_NEWS_PROMOTION_ENABLED') && FV_NEWS_PROMOTION_ENABLED===true;
}
function fvn_promotion_candidate($id) {
    if (!fvn_promotion_enabled()||!fvn_handoff_draft($id)) return null;
    $p=get_post($id);
    $key=(string)get_post_meta($id,'_fvn_lead_key',true);
    if ($p->post_title!=='[Research required] '.$key||$p->post_content!==''||$p->post_excerpt!==''||
        get_post_meta($id,'_fvn_approved_hash',true)) return null;
    $raw=get_post_meta($id,'_fvn_research_response',true);
    if (!is_string($raw)||$raw==='') return null;
    $result=fvn_handoff_validate($raw,$key,get_post_meta($id,'_fvn_source_url',true));
    if (!isset($result['response'])) return null;
    return ['hash'=>hash('sha256',$raw),'response'=>$result['response']];
}
function fvn_plain_article($text) {
    // Escape markup and prevent the proposed prose from activating shortcodes.
    $safe=str_replace(['[',']'],['&#91;','&#93;'],esc_html($text));
    return wpautop($safe);
}
function fvn_promote_candidate($id,$expected) {
    if (!is_string($expected)||!preg_match('/^[a-f0-9]{64}$/D',$expected)) return new WP_Error('fvn_invalid','Invalid candidate fingerprint.');
    if (!fvn_promotion_enabled()||!fvn_handoff_draft($id)) return new WP_Error('fvn_forbidden','Draft promotion unavailable.');
    $lock='fvn_promote_lock_'.(int)$id;
    if (!add_option($lock,time(),'','no')) return new WP_Error('fvn_locked','Promotion already in progress.');
    try {
        $candidate=fvn_promotion_candidate($id);
        if (!$candidate||!hash_equals($candidate['hash'],$expected)) return new WP_Error('fvn_changed','Candidate or placeholder changed. No text copied.');
        $r=$candidate['response'];
        $result=wp_update_post(wp_slash([
            'ID'=>$id,'post_status'=>'draft','post_title'=>sanitize_text_field($r['headline']),
            'post_excerpt'=>str_replace(['[',']'],['&#91;','&#93;'],esc_html($r['summary'])),
            'post_content'=>fvn_plain_article($r['body']),
        ]),true);
        if (is_wp_error($result)||!$result||get_post_status($id)!=='draft') return new WP_Error('fvn_write','Draft write not confirmed.');
        update_post_meta($id,'_fvn_promoted_candidate_hash',$expected);
        // Evidence, image selection, rights, reviewer and approval are untouched.
        return (int)$result;
    } finally {delete_option($lock);}
}
function fvn_promotion_form($id) {
    $candidate=fvn_promotion_candidate($id);
    if (!$candidate) return;
    echo '<h2>Prepare an editable draft</h2><p>Copy proposed headline, summary and article text into the empty research placeholder. Evidence and image approval are not copied. This cannot publish.</p>';
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
    wp_nonce_field('fvn_promote_'.$id);
    printf('<input type="hidden" name="action" value="fvn_promote"><input type="hidden" name="story" value="%d"><input type="hidden" name="candidate" value="%s">',$id,esc_attr($candidate['hash']));
    echo '<p><label><input type="checkbox" name="confirm" value="1" required> I want to copy this unverified candidate into the empty editorial draft.</label></p>';
    submit_button('Copy to draft for editing');
    echo '</form>';
}
function fvn_promote_action() {
    $id=isset($_POST['story'])?absint($_POST['story']):0;
    if (($_SERVER['REQUEST_METHOD']??'')!=='POST'||!fvn_handoff_draft($id)||($_POST['confirm']??'')!=='1') wp_die('Forbidden','',['response'=>403]);
    check_admin_referer('fvn_promote_'.$id);
    $hash=isset($_POST['candidate'])&&is_string($_POST['candidate'])?wp_unslash($_POST['candidate']):'';
    $result=fvn_promote_candidate($id,$hash);
    if (is_wp_error($result)) wp_die(esc_html($result->get_error_message()),'',['response'=>409]);
    wp_safe_redirect(admin_url('post.php?post='.$id.'&action=edit'));exit;
}
add_action('admin_post_fvn_promote','fvn_promote_action');

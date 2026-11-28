<?php
if (!defined('ABSPATH')) exit;

// Explicit saved-draft review. Editing a reviewed value invalidates the approval.
function fvn_snapshot($id) {
    $p=get_post($id);
    if (!$p||$p->post_type!=='fv_news'||!fvn_evidence_complete($id)) return '';
    $fields=[];
    foreach (fvn_fields() as $key=>$label) $fields[$key]=(string)get_post_meta($id,'_fvn_'.$key,true);
    $terms=wp_get_post_terms($id,'fv_news_desk',['fields'=>'ids']);
    if (is_wp_error($terms)||!$terms) return '';
    $terms=array_map('intval',$terms);
    sort($terms,SORT_NUMERIC);
    $image=(int)get_post_thumbnail_id($id);
    $attachment=get_post($image);
    if (!$attachment) return '';
    $data=[
        'title'=>$p->post_title,'content'=>$p->post_content,'excerpt'=>$p->post_excerpt,
        'author'=>(int)$p->post_author,'password'=>$p->post_password,
        'fields'=>$fields,'desks'=>$terms,'image'=>$image,
        'image_file'=>(string)get_post_meta($image,'_wp_attached_file',true),
        'image_metadata'=>wp_get_attachment_metadata($image),
        'image_alt'=>(string)get_post_meta($image,'_wp_attachment_image_alt',true),
        'image_caption'=>$attachment->post_excerpt,
    ];
    $json=wp_json_encode($data);
    return $json===false?'':hash('sha256',$json);
}
function fvn_ready($id) {
    if (!$id) return false;
    $approved=(string)get_post_meta($id,'_fvn_approved_hash',true);
    $approver=(int)get_post_meta($id,'_fvn_approved_by',true);
    $current=fvn_snapshot($id);
    return $approved!==''&&$current!==''&&$approver>0&&
        user_can($approver,'publish_posts')&&hash_equals($approved,$current);
}
function fvn_review_url($id) {
    return add_query_arg(['post_type'=>'fv_news','page'=>'fvn-review','story'=>(int)$id],admin_url('edit.php'));
}
function fvn_review_menu() {
    add_submenu_page('edit.php?post_type=fv_news','Review saved story','Review saved story','publish_posts','fvn-review','fvn_review_screen');
}
add_action('admin_menu','fvn_review_menu');
function fvn_review_screen() {
    $id=isset($_GET['story'])?absint($_GET['story']):0;
    if (!current_user_can('publish_posts')) wp_die('Forbidden',403);
    $p=get_post($id);
    echo '<div class="wrap"><h1>Review saved FV News story</h1>';
    if (!$p||$p->post_type!=='fv_news'||$p->post_status!=='draft'||!current_user_can('edit_post',$id)) {
        echo '<p>Open an existing draft and follow its review link.</p></div>';return;
    }
    $hash=fvn_snapshot($id);
    echo '<p>Review the saved headline, text, source links, image licensing and factual claims. Approval does not publish.</p>';
    echo '<h2>'.esc_html($p->post_title).'</h2>';
    echo '<pre style="white-space:pre-wrap;overflow-wrap:anywhere">'.esc_html($p->post_content).'</pre>';
    echo '<p>Excerpt: '.esc_html($p->post_excerpt).'</p>';
    foreach (fvn_fields() as $key=>$label) echo '<p><strong>'.esc_html($label).':</strong> '.esc_html(get_post_meta($id,'_fvn_'.$key,true)).'</p>';
    echo wp_get_attachment_image(get_post_thumbnail_id($id),'medium');
    if (!$hash) { echo '<p>Complete the evidence and featured image fields first.</p></div>';return; }
    echo '<p>Snapshot: <code>'.esc_html($hash).'</code></p>';
    echo '<form action="'.esc_url(admin_url('admin-post.php')).'" method="post">';
    wp_nonce_field('fvn_approve_'.$id);
    echo '<input type="hidden" name="action" value="fvn_approve"><input type="hidden" name="story" value="'.esc_attr($id).'"><input type="hidden" name="snapshot" value="'.esc_attr($hash).'">';
    echo '<p><label><input type="checkbox" name="attested" value="1" required> I reviewed this saved draft, verified its claims and original contribution, and cleared its featured image for the intended use.</label></p>';
    submit_button('Approve saved draft (not publish)');
    echo '</form></div>';
}
function fvn_approve() {
    if (($_SERVER['REQUEST_METHOD']??'')!=='POST') wp_die('POST required',405);
    $id=isset($_POST['story'])?absint($_POST['story']):0;
    if (!current_user_can('publish_posts')||!current_user_can('edit_post',$id)) wp_die('Forbidden',403);
    check_admin_referer('fvn_approve_'.$id);
    $p=get_post($id);
    $expected=isset($_POST['snapshot'])&&is_string($_POST['snapshot'])?sanitize_text_field(wp_unslash($_POST['snapshot'])):'';
    $actual=fvn_snapshot($id);
    if (!$p||$p->post_type!=='fv_news'||$p->post_status!=='draft'||($_POST['attested']??'')!=='1'||!$actual||!hash_equals($actual,$expected)) wp_die('Saved draft changed or evidence is incomplete. Review again.',409);
    update_post_meta($id,'_fvn_approved_by',get_current_user_id());
    update_post_meta($id,'_fvn_approved_at',gmdate(DATE_W3C));
    update_post_meta($id,'_fvn_approved_hash',$actual);
    wp_safe_redirect(fvn_review_url($id));exit;
}
add_action('admin_post_fvn_approve','fvn_approve');

function fvn_publication_enabled() {
    return defined('FV_NEWS_PUBLICATION_ENABLED')&&FV_NEWS_PUBLICATION_ENABLED===true;
}
function fvn_proposed_matches_saved($data,$id) {
    $p=get_post($id);
    if (!$p||$p->post_type!=='fv_news') return false;
    foreach (['post_title','post_content','post_excerpt','post_author','post_password'] as $field) {
        if (!array_key_exists($field,$data)||(string)wp_unslash($data[$field])!==(string)$p->$field) return false;
    }
    return true;
}
// The review is a saved-data gate, not a cryptographic attestation of attachment bytes.
// REST/editor, scheduled status, concurrent writes and notification integration must be tested.

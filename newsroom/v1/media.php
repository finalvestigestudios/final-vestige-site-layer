<?php
if (!defined('ABSPATH')) exit;

function fvn_media_enabled() {
    return defined('FV_NEWS_MEDIA_ENABLED')&&FV_NEWS_MEDIA_ENABLED===true;
}
function fvn_media_draft($id) {
    $p=get_post($id);
    return fvn_media_enabled()&&$p&&$p->post_type==='fv_news'&&$p->post_status==='draft'&&
        current_user_can('edit_post',$id)&&current_user_can('upload_files');
}
// Only local operator-supplied raster files; no URL fetching in production.
function fvn_prepare_image($path) {
    if (!is_string($path)||!is_file($path)||!is_readable($path)||filesize($path)>12*1024*1024||filesize($path)<1)
        return new WP_Error('fvn_size','Image file is unavailable or exceeds 12 MiB.');
    $mime=wp_get_image_mime($path);
    $size=wp_getimagesize($path);
    if (!in_array($mime,['image/jpeg','image/png','image/webp'],true)||!is_array($size)||
        $size[0]<320||$size[1]<240||$size[0]*$size[1]>40000000)
        return new WP_Error('fvn_image','Unsupported raster image or unsafe dimensions.');
    $source_hash=hash_file('sha256',$path);
    if (!$source_hash) return new WP_Error('fvn_hash','Cannot fingerprint original.');
    $editor=wp_get_image_editor($path);
    if (is_wp_error($editor)) return $editor;
    if (max($size[0],$size[1])>1600) {
        $result=$editor->resize(1600,1600,false);
        if (is_wp_error($result)) return $result;
    }
    $editor->set_quality(85);
    $tmp=wp_tempnam('fvn-image');
    if (!$tmp) return new WP_Error('fvn_temp','Cannot allocate temporary file.');
    $out=$tmp.'.jpg';
    @unlink($tmp);
    $saved=$editor->save($out,'image/jpeg');
    if (is_wp_error($saved)) {@unlink($out);return $saved;}
    $actual=$saved['path']??$out;
    $new=wp_getimagesize($actual);
    $hash=is_file($actual)?hash_file('sha256',$actual):false;
    if (!$hash||wp_get_image_mime($actual)!=='image/jpeg'||!is_array($new)||max($new[0],$new[1])>1600||
        $new[0]>$size[0]||$new[1]>$size[1]) {
        @unlink($actual);return new WP_Error('fvn_output','Derivative failed validation.');
    }
    return ['path'=>$actual,'original_sha256'=>$source_hash,'derivative_sha256'=>$hash,'width'=>$new[0],'height'=>$new[1],'bytes'=>filesize($actual)];
}
function fvn_media_fields($input) {
    $out=[];
    foreach (['record_url'=>2000,'credit'=>500,'context'=>500,'alt'=>300,'caption'=>500,'rights_basis'=>500] as $key=>$max) {
        $v=$input[$key]??null;
        if (!is_string($v)||trim($v)===''||strlen($v)>$max||strip_tags($v)!==$v) return new WP_Error('fvn_rights','Complete all provenance fields.');
        $out[$key]=trim(sanitize_textarea_field($v));
        if ($out[$key]==='') return new WP_Error('fvn_rights','Empty provenance field.');
    }
    if (!fvn_https($out['record_url'])) return new WP_Error('fvn_rights','Use an HTTPS item record.');
    return $out;
}
function fvn_media_attach($id,$path,$input) {
    if (!fvn_media_draft($id)||get_post_thumbnail_id($id)) return new WP_Error('fvn_forbidden','Choose an editable draft without a featured image.');
    $fields=fvn_media_fields($input);
    if (is_wp_error($fields)) return $fields;
    $lock='fvn_media_lock_'.(int)$id;
    if (!add_option($lock,time(),'','no')) return new WP_Error('fvn_locked','Image attachment already in progress.');
    $prepared=null;
    $attachment=0;
    try {
        if (!fvn_media_draft($id)||get_post_thumbnail_id($id)) return new WP_Error('fvn_changed','Draft or featured image changed.');
        require_once ABSPATH.'wp-admin/includes/file.php';
        require_once ABSPATH.'wp-admin/includes/media.php';
        require_once ABSPATH.'wp-admin/includes/image.php';
        $prepared=fvn_prepare_image($path);
        if (is_wp_error($prepared)) return $prepared;
        $attachment=media_handle_sideload(['name'=>'fv-news-'.substr($prepared['derivative_sha256'],0,16).'.jpg','tmp_name'=>$prepared['path']],$id);
        if (is_wp_error($attachment)) return $attachment;
        $attached=get_attached_file($attachment);
        if (!$attached||!is_file($attached)||hash_file('sha256',$attached)!==$prepared['derivative_sha256']) {
            wp_delete_attachment($attachment,true);return new WP_Error('fvn_hash','Stored image does not match derivative.');
        }
        wp_update_post(wp_slash(['ID'=>$attachment,'post_excerpt'=>$fields['caption']]));
        update_post_meta($attachment,'_wp_attachment_image_alt',wp_slash($fields['alt']));
        $record=['record_url'=>$fields['record_url'],'credit'=>$fields['credit'],'context'=>$fields['context'],
            'rights_basis'=>$fields['rights_basis'],'original_sha256'=>$prepared['original_sha256'],
            'derivative_sha256'=>$prepared['derivative_sha256'],'width'=>$prepared['width'],'height'=>$prepared['height'],
            'attested_by'=>get_current_user_id(),'attested_at'=>gmdate(DATE_W3C)];
        update_post_meta($attachment,'_fvn_media_record',wp_slash($record));
        if (!fvn_media_draft($id)||get_post_thumbnail_id($id)||!set_post_thumbnail($id,$attachment)) {
            wp_delete_attachment($attachment,true);return new WP_Error('fvn_attach','Could not attach image to unchanged draft.');
        }
        update_post_meta($id,'_fvn_image_url',wp_slash($fields['record_url']));
        update_post_meta($id,'_fvn_image_credit',wp_slash($fields['credit'].'; '.$fields['rights_basis']));
        update_post_meta($id,'_fvn_image_context',wp_slash($fields['context']));
        // Rights assertion is an operator's claim, not automated legal verification or article approval.
        return (int)$attachment;
    } finally {
        if (is_array($prepared)&&isset($prepared['path'])&&is_file($prepared['path'])) @unlink($prepared['path']);
        delete_option($lock);
    }
}
function fvn_media_url($id) {return add_query_arg(['post_type'=>'fv_news','page'=>'fvn-media','story'=>(int)$id],admin_url('edit.php'));}
function fvn_media_menu() {add_submenu_page('edit.php?post_type=fv_news','Prepare documentary image','Prepare documentary image','upload_files','fvn-media','fvn_media_screen');}
add_action('admin_menu','fvn_media_menu');
function fvn_media_screen() {
    $id=isset($_GET['story'])?absint($_GET['story']):0;
    echo '<div class="wrap"><h1>Prepare a cleared news image</h1>';
    if (!fvn_media_draft($id)||get_post_thumbnail_id($id)) {echo '<p>Open an editable news draft without a featured image.</p></div>';return;}
    echo '<p>Use a locally acquired image only after checking its exact source record and rights. WordPress media URLs may be publicly accessible even on drafts. This uploads a re-encoded JPEG (maximum 1600px), not an approved story.</p>';
    echo '<form method="post" enctype="multipart/form-data" action="'.esc_url(admin_url('admin-post.php')).'">';
    wp_nonce_field('fvn_media_'.$id);
    printf('<input type="hidden" name="action" value="fvn_media"><input type="hidden" name="story" value="%d">',$id);
    echo '<p><label>Cleared JPEG, PNG or WebP file <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required></label></p>';
    foreach (['record_url'=>'Exact source item URL','credit'=>'Credit','rights_basis'=>'Reuse license or permission and restrictions','context'=>'Documentary or illustrative context and date','alt'=>'Accurate alternative text','caption'=>'Accurate caption'] as $key=>$label)
        printf('<p><label for="fvn_media_%1$s">%2$s</label><br><textarea required class="widefat" rows="2" name="rights[%1$s]" id="fvn_media_%1$s"></textarea></p>',esc_attr($key),esc_html($label));
    echo '<p><label><input type="checkbox" required name="attest" value="1"> I verified this file and have permission for the intended public editorial use, including resizing.</label></p>';
    submit_button('Prepare and attach image to draft');
    echo '</form></div>';
}
function fvn_media_action() {
    $id=isset($_POST['story'])?absint($_POST['story']):0;
    if (($_SERVER['REQUEST_METHOD']??'')!=='POST'||!fvn_media_draft($id)||($_POST['attest']??'')!=='1') wp_die('Forbidden','',['response'=>403]);
    check_admin_referer('fvn_media_'.$id);
    $file=$_FILES['image']??[];
    if (!isset($file['tmp_name'],$file['error'])||!is_string($file['tmp_name'])||$file['error']!==UPLOAD_ERR_OK||!is_uploaded_file($file['tmp_name'])) wp_die('Invalid upload','',['response'=>400]);
    $rights=isset($_POST['rights'])&&is_array($_POST['rights'])?wp_unslash($_POST['rights']):[];
    $result=fvn_media_attach($id,$file['tmp_name'],$rights);
    if (is_wp_error($result)) wp_die(esc_html($result->get_error_message()),'',['response'=>400]);
    wp_safe_redirect(admin_url('post.php?post='.$id.'&action=edit'));exit;
}
add_action('admin_post_fvn_media','fvn_media_action');

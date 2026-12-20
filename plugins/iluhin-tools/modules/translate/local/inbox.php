<?php
defined('ABSPATH') || exit;
// A single protected, non-public metadata row per source and target language.
// Status is the first JSON key so a paginated status filter needs no JSON extension.
function ilt_local_box_list($q){
    global $wpdb;
    $page=max(1,absint($q['page']??1));
    $state=$q['state']??'ready';
    if(!in_array($state,['ready','later','error'],true))wp_send_json_error('Нет такого фильтра.');
    $prefix=$wpdb->esc_like('_iluq_check_').'%';
    $where=" FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID=m.post_id WHERE m.meta_key LIKE %s AND p.post_status='publish' AND p.post_password='' ";
    $counts=[];
    foreach(['ready','later','error'] as $s){
        $counts[$s]=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*)".$where." AND m.meta_value LIKE %s",$prefix,'{"state":"'.$s.'",%'));
    }
    $page=min($page,max(1,(int)ceil($counts[$state]/25)));
    $rows=$wpdb->get_results($wpdb->prepare("SELECT m.post_id,m.meta_key,p.post_title,p.post_type".$where." AND m.meta_value LIKE %s ORDER BY m.meta_id ASC LIMIT 25 OFFSET %d",$prefix,'{"state":"'.$state.'",%',($page-1)*25));
    $items=[];
    foreach($rows as $r)if(current_user_can('edit_post',$r->post_id))$items[]=['id'=>(int)$r->post_id,'type'=>$r->post_type,'lang'=>substr($r->meta_key,strlen('_iluq_check_')),'title'=>$r->post_title];
    wp_send_json_success(compact('counts','items','page'));
}
function ilt_local_box_write($id,$key,$old,$data){
    $data['rev']=wp_generate_uuid4();
    $data['time']=time();
    $json=wp_json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    if(!$json)wp_send_json_error('Не удалось подготовить черновик.');
    $ok=$old===''?add_post_meta($id,$key,wp_slash($json),true):update_post_meta($id,$key,wp_slash($json),$old);
    if(!$ok||get_post_meta($id,$key,true)!==$json)wp_send_json_error('Не удалось подтвердить запись черновика. Обновите список проверки.');
    wp_send_json_success(['rev'=>$data['rev'],'state'=>$data['state']]);
}
function ilt_local_box_answers($strings,$answers){
    $out=[];
    foreach($strings as $k=>$s){
        $v=$answers[$k]??'';
        if(!is_string($v)||strlen($v)>24000)wp_send_json_error('Некорректный фрагмент.');
        $out[$k]=trim($v);
    }
    return $out;
}
function ilt_local_box_version($p,$tr,$post){
    // A shared dictionary entry can be approved in a different post meanwhile.
    return hash('sha256',serialize([$post->post_title,$p['parts'],$p['map'],$tr]));
}

function ilt_local_render_field($post,$field,$parts,$maps,$out){
    $value='';
    foreach($parts as $part) $value.=is_array($part)?ilt_local_restore($out[$part[0]],$maps[$part[0]]??[]):$part;
    if($field==='title') return sanitize_text_field($value);
    return user_can($post->post_author,'unfiltered_html')?$value:wp_kses_post($value);
}

// Older releases could leave the review row behind after saving the translation.
// Reconstruct only fields represented in this draft, even if no longer stale.
function ilt_local_box_matches($post,$lang,$box,$tr){
    if(!$box['strings']||$box['title']!==$post->post_title)return false;
    $pending=$box['strings'];
    $out=$box['answers'];
    foreach($pending as $k=>$s){
        $v=$out[$k]??'';
        if(!is_string($v)||trim($v)===''||ilt_local_bad_markup($v)||!ilt_local_complete($s,$v))return false;
    }
    foreach(ilt_source_fields($post) as $field=>$src){
        if(!in_array($field,$box['fields'],true))continue;
        $probe=['strings'=>[],'map'=>[]];
        $parts=ilt_local_field_plan($probe,$field,$src);
        if(!array_intersect_key($probe['strings'],$pending))continue;
        if(array_diff_assoc($probe['strings'],$pending)||($tr['src'][$field]??'')!==md5($src))return false;
        if($tr[$field]!==ilt_local_render_field($post,$field,$parts,$probe['map'],$out))return false;
        $pending=array_diff_key($pending,$probe['strings']);
    }
    $dict=ilt_dict($lang);
    foreach($box['terms'] as $k){
        if(!isset($pending[$k])||md5($pending[$k])!==$k||($dict[$k]['t']??null)!==$out[$k])return false;
        unset($pending[$k]);
    }
    return !$pending;
}

function ilt_local_close_review($id,$lang,$key,$old){
    // delete_metadata() unslashes its comparison value, including JSON escapes.
    delete_post_meta($id,$key,wp_slash($old));
    wp_cache_delete($id,'post_meta');
    $left=get_post_meta($id,$key,true);
    if($left!=='')wp_send_json_error($left===$old
        ?'Перевод сохранён. Не удалось убрать черновик. Откройте карточку заново.'
        :'Перевод сохранён. В проверке есть новая версия черновика. Обновите список.');
    wp_send_json_success(['enabled'=>isset(ilt_targets()[$lang])]);
}

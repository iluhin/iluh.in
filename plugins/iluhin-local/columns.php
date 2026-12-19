<?php
defined('ABSPATH') || exit;

// Recompute from the current source, including taxonomy and metabox values.
// No saved flag that could go stale on an edit outside the post editor.
function iluq_status($post,$lang){
    $id=$post->ID;
    $box=json_decode((string)get_post_meta($id,'_iluq_check_'.$lang,true),true);
    if($box)return ['review',(['later'=>'Отложено','error'=>'Ошибка','ready'=>'Проверить'])[$box['state']]??'Проверить'];
    $tr=ilt_get_tr($id,$lang);
    $dict=ilt_dict($lang);
    $pending=(array)get_option('iluq_ui_drafts_'.$lang,[]);
    $done=false;$missing=false;$changed=false;$review=false;
    foreach(ilt_source_fields($post) as $field=>$s){
        if(!ilt_has_source_letters($s))continue;
        if(($tr[$field]??'')==='')$missing=true;
        elseif(($tr['src'][$field]??'')!==md5($s))$changed=true;
        else $done=true;
    }
    $rows=[];iluq_ui_object($rows,$id);
    foreach(['post_tag','category'] as $tax){
        if(!is_object_in_taxonomy($post->post_type,$tax))continue;
        $terms=get_the_terms($id,$tax);
        if(is_wp_error($terms))return ['missing','Ошибка чтения'];
        foreach($terms?:[] as $term)if(ilt_has_source_letters($term->name))$rows[md5($term->name)]=true;
    }
    foreach($rows as $k=>$row){
        if(($dict[$k]['t']??'')!=='')$done=true;
        elseif(isset($pending[$k]))$review=true;
        else $missing=true;
    }
    if($changed)return ['changed','Изменён'];
    if($missing)return ['missing',$done?'Частично':'Нет'];
    if($review)return ['dictionary','В словаре'];
    return $done?['done','Готово']:['empty','Нет текста'];
}
add_action('admin_init',function(){
    if(!iluq_ready()||!current_user_can('manage_options'))return;
    foreach(ilt_post_types() as $type){
        add_filter("manage_{$type}_posts_columns",function($cols){
            $cols['iluq_languages']='Перевод';return $cols;
        },99);
        add_action("manage_{$type}_posts_custom_column",function($column,$id)use($type){
            if($column!=='iluq_languages')return;
            $p=get_post($id);
            if(!$p||$p->post_status!=='publish'||$p->post_password!==''||!current_user_can('edit_post',$id)){echo '—';return;}
            $all=get_post_meta($id,'_ilt',true);
            $langs=ilt_targets();
            foreach(ilt_language_catalog()+['de'=>'Deutsch'] as $lang=>$name)
                if(isset($all[$lang])||get_post_meta($id,'_iluq_check_'.$lang,true)!=='')$langs[$lang]=$name;
            if(!$langs)$langs=['de'=>'Deutsch'];
            foreach($langs as $lang=>$name){
                [$state,$text]=iluq_status($p,$lang);
                $color=$state==='done'?'#06674f':($state==='missing'||$state==='changed'?'#93461b':'#235878');
                $url=add_query_arg(['page'=>'ilu-local','material'=>$id,'kind'=>$type,'target'=>$lang,'view'=>$state],admin_url('tools.php'));
                printf('<a style="color:%s;display:inline-block;margin:2px 6px 2px 0;font-weight:600" href="%s" title="%s">%s · %s</a>',$color,esc_url($url),esc_attr($name),esc_html(strtoupper($lang)),esc_html($text));
            }
        },10,2);
    }
});

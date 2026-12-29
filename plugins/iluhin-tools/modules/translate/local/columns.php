<?php
defined('ABSPATH') || exit;

// Recompute from the current source, including taxonomy and metabox values.
// No saved flag that could go stale on an edit outside the post editor.
function ilt_local_status($post,$lang){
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
    static $bundles=[];
    if(!isset($bundles[$id])){
        $bundles[$id]=[];
        ilt_local_ui_object($bundles[$id],$id);
    }
    $rows=$bundles[$id];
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
    if(!ilt_local_ready()||!current_user_can('manage_options'))return;
    foreach(ilt_post_types() as $type){
        add_filter("manage_{$type}_posts_columns",function($cols){
            $out=[];
            foreach($cols as $key=>$title){
                if(in_array($key,['tags','date'],true))$out['iluq_languages']='Перевод';
                $out[$key]=$title;
            }
            return $out+['iluq_languages'=>'Перевод'];
        },99);
        add_action("manage_{$type}_posts_custom_column",function($column,$id)use($type){
            if($column!=='iluq_languages')return;
            $p=get_post($id);
            if(!$p||$p->post_status!=='publish'||$p->post_password!==''||!current_user_can('edit_post',$id)){echo '—';return;}
            foreach(ilt_targets() as $lang=>$name){
                [$state,$text]=ilt_local_status($p,$lang);
                $review=in_array($state,['review','dictionary'],true);
                $action=$review?'Проверить':($state==='done'?'Открыть перевод':'Перевести');
                $title=$name.' · '.$text.' · '.$action;
                $url=ilt_admin_url('plan',['material'=>$id,'kind'=>$type,'target'=>$lang,'view'=>$state]);
                $attrs=sprintf('class="ilt-code is-%s" title="%s" aria-label="%s"',esc_attr($state),esc_attr($title),esc_attr($title));
                $code=esc_html(strtoupper($lang));
                if($review||$state==='done'){
                    if($state==='done')$url=ilt_localize_url(get_permalink($id),$lang);
                    printf('<a %s href="%s">%s</a>',$attrs,esc_url($url),$code);
                }elseif($state==='empty'){
                    printf('<span %s>%s</span>',$attrs,$code);
                }else{
                    printf('<button %s type="submit" form="ilt-quick-form" formmethod="post" formaction="%s" name="ilt_quick" value="%s">%s</button>',$attrs,esc_url($url),esc_attr(wp_create_nonce('ilt_quick_'.$id.'_'.$lang)),$code);
                }
            }
        },10,2);
    }
});
add_action('admin_head-edit.php',function(){
    echo '<style>
    .column-iluq_languages{width:14%}
    .column-iluq_languages .ilt-code{display:inline-flex;align-items:center;justify-content:center;min-width:34px;padding:4px 7px;margin:2px;border-radius:7px;border:1px dashed #b6bcc3;background:#f6f7f8;color:#555d65;font:600 12px/1.35 system-ui;cursor:pointer}
    .ilt-code.is-done{background:#e3f6e8;color:#176530;border:1px solid transparent}
    .ilt-code.is-review,.ilt-code.is-dictionary{background:#fff1ce;color:#764500;border:1px solid transparent}
    .ilt-code.is-changed:after{content:" ↻";margin-left:3px}
    .column-iluq_languages .ilt-code:hover{background:#161619;color:#fff}
    </style>';
});

// Do not submit the list screen's filters, bulk action or post_type to admin.php.
add_action('admin_footer-edit.php','ilt_quick_form');
add_action('admin_footer-post.php','ilt_quick_form');
function ilt_quick_form(){
    echo '<form method="post" id="ilt-quick-form"></form>';
}

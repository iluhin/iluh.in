<?php
defined( 'ABSPATH' ) || exit;
function ilt_local_ready(){
    return function_exists('ilt_stale_fields') && function_exists('ilt_dict_put') && function_exists('ilt_targets');
}
// Ends an operation with its answer. The same code serves the browser and the background Kaggle queue.
class ILT_Reply extends Exception{
    public $ok;public $data;public $status;
    public function __construct($ok,$data,$status=null){parent::__construct('');$this->ok=$ok;$this->data=$data;$this->status=$status;}
}
function ilt_reply($ok,$data=null,$status=null){
    throw new ILT_Reply($ok,$data,$status);
}
function ilt_local_call($q){
    try{ilt_local_handle($q);}catch(ILT_Reply $reply){return $reply;}
    return new ILT_Reply(false,'Нет ответа операции.');
}
// Build the same deterministic plan on preview and commit. Model output is text only.
require_once __DIR__.'/sentences.php';
require_once __DIR__.'/inbox.php';
require_once __DIR__.'/interface.php';
require_once __DIR__.'/scenes.php';
require_once __DIR__.'/columns.php';
require_once __DIR__.'/kaggle.php';
function ilt_local_plan($post,$lang,$fields,$redo=false){
    $plan=['parts'=>[],'strings'=>[],'terms'=>[],'map'=>[]];
    $src=$redo?ilt_source_fields($post):ilt_stale_fields($post->ID,$lang);
    $existing=ilt_get_tr($post->ID,$lang);
    // Changed hand-edited fields always require explicit approval.
    foreach(ilt_source_fields($post) as $key=>$value){
        if(!empty($existing['edited'][$key])&&($existing['src'][$key]??'')!==md5($value)&&in_array($key,$fields,true)){
            $src[$key]=$value;
            $plan['manual']=true;
        }
    }
    foreach($src as $field=>$value){
        if(!in_array($field,$fields,true)||(!empty($existing['edited'][$field])&&($existing['src'][$field]??'')===md5($value)))continue;
        $plan['parts'][$field]=ilt_local_field_plan($plan,$field,$value);
    }
    $dict=ilt_dict($lang);
    foreach(['tags'=>'post_tag','cats'=>'category'] as $field=>$tax){
        if(!in_array($field,$fields,true) || !is_object_in_taxonomy($post->post_type,$tax)) continue;
        $terms=wp_get_object_terms($post->ID,$tax);
        if(is_wp_error($terms)) ilt_reply(false,'Ошибка чтения терминов.');
        foreach($terms as $term){
            $s=$term->name; $key=md5($s);
            if(!ilt_has_source_letters($s) || !empty($dict[$key]['t']) || !empty($dict[$key]['e'])) continue;
            $plan['terms'][$key]=$s;
            $plan['strings'][$key]=$s;
        }
    }
    if(in_array('bundle',$fields,true)){
        $rows=[];ilt_local_ui_object($rows,$post->ID);
        foreach($rows as $k=>$row){
            if(!empty($dict[$k]['e'])||($dict[$k]['t']??'')!=='')continue;
            $plan['terms'][$k]=$plan['strings'][$k]=$row['s'];
        }
        $pending=(array)get_option('iluq_ui_drafts_'.$lang,[]);
        foreach(array_intersect_key($plan['terms'],$pending) as $k=>$v)unset($plan['terms'][$k],$plan['strings'][$k]);
    }
    return $plan;
}
add_action('wp_ajax_iluq',function(){
    check_ajax_referer('iluq');
    $reply=ilt_local_call(json_decode(wp_unslash($_POST['data']??''),true));
    if($reply->ok)wp_send_json_success($reply->data);
    wp_send_json_error($reply->data,$reply->status);
});
// Settings of the plan screen. "enable" lists languages the user is about to publish.
function ilt_local_save_plan($q){
    $s=ilt_settings();$langs=ilt_targets();$catalog=ilt_language_catalog();
    foreach((array)($q['enable']??[]) as $code)if(is_string($code)&&isset($catalog[$code])&&$code!==ilt_source())$langs+=[$code=>$catalog[$code]];
    $in=['types'=>$s['types'],'languages'=>implode("\n",array_map(function($code,$name){return $code.' '.$name;},array_keys($langs),$langs))];
    foreach(['profile'=>'profile','engine'=>'engine','publish'=>'publish','glossary'=>'glossary','style'=>'wishes'] as $name=>$from)if(is_string($q[$from]??null))$in[$name]=$q[$from];
    update_option(ILT_OPTION,ilt_sanitize_settings($in));
    ilt_reply(true,['active'=>array_keys(ilt_targets()),'nonce'=>wp_create_nonce('iluq')]);
}
function ilt_local_handle($q){
    if(!current_user_can('manage_options') || !ilt_local_ready()) ilt_reply(false,'Проверьте права и модуль перевода.');
    $op=$q['op']??'';
    if($op==='plan')ilt_local_save_plan($q);
    if(!in_array($op,['uiScan','uiPublish','uiDraft','inbox','scan','list','read','retryRead','stage','replace','save','open','approve','finish','defer'],true))ilt_reply(false,'Неизвестная операция.',400);
    if(in_array($op,['uiScan','uiPublish','uiDraft'],true))ilt_local_ui_ajax($q);
    if($op==='inbox')ilt_local_box_list($q);
    $type=$q['type']??''; $lang=$q['lang']??'';
    $targets=['de'=>'Deutsch']+ilt_targets()+ilt_language_catalog();
    $types=array_values(array_filter(ilt_post_types(),'post_type_exists'));
    $all=$type==='__all';
    if(!$types||(!$all&&!in_array($type,$types,true)) || !isset($targets[$lang]) || $lang==='ru') ilt_reply(false,'Проверьте тип и язык.');
    $id=absint($q['id']??0);
    if($op==='scan'){
        global $wpdb;
        $wanted=$all?$types:[$type];
        $marks=implode(',',array_fill(0,count($wanted),'%s'));
        $where=$wpdb->prepare("post_type IN ($marks) AND post_status='publish' AND post_password='' AND ID >= %d",...array_merge($wanted,[$id]));
        $end=absint($q['end']??0);
        if(!$end)$end=(int)$wpdb->get_var("SELECT MAX(ID) FROM {$wpdb->posts} WHERE $where");
        if($wpdb->last_error)ilt_reply(false,'Не удалось определить границы очереди.');
        $ids=$wpdb->get_col("SELECT ID FROM {$wpdb->posts} WHERE $where AND ID <= $end ORDER BY ID LIMIT 200");
        if($wpdb->last_error)ilt_reply(false,'Не удалось загрузить список материалов.');
        ilt_reply(true,['ids'=>$ids,'end'=>$end,'nonce'=>wp_create_nonce('iluq')]);
    }
    if($q['op']==='list'){
        global $wpdb;
        $limit=max(1,min(5000,absint($q['count'])));
        $ids=$wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type=%s AND post_status='publish' AND post_password='' AND ID >= %d ORDER BY ID LIMIT %d",$type,$id,$limit));
        ilt_reply(true,$ids);
    }
    $post=$id?get_post($id):null;
    if($all&&$post&&in_array($post->post_type,$types,true))$type=$post->post_type;
    if(!$post || $post->post_type!==$type || $post->post_status!=='publish' || $post->post_password!=='' || !current_user_can('edit_post',$id)) {
        if(!empty($q['night'])&&in_array($op,['read','stage','save'],true))ilt_reply(true,['skip'=>true]);
        ilt_reply(false,'Материал недоступен. Обновите очередь.');
    }
    $keyname='_iluq_check_'.$lang;
    $old=get_post_meta($id,$keyname,true);
    $box=$old!==''?json_decode($old,true):null;
    if($op==='save'&&!empty($q['trust'])){
        if($old!=='')ilt_reply(true,['skip'=>true]);
        if(!isset(ilt_targets()[$lang]))ilt_reply(false,'Показ языка отключён. Включите его в ILUHIN TOOLS и продолжите очередь.');
        $q['redo']=false;
    }
    if($op==='read'&&!empty($q['night'])&&$old!=='')ilt_reply(true,['exists'=>true,'nonce'=>wp_create_nonce('iluq')]);
    if(in_array($op,['open','approve','finish','defer','retryRead','replace'],true)){
        if(!$box)ilt_reply(false,'Черновик уже обработан. Обновите список.');
        if($op!=='open'&&($q['rev']??'')!==$box['rev'])ilt_reply(false,'Черновик изменён. Откройте его заново.');
        if($op==='defer'){
            $box['state']='later';
            $box['answers']=ilt_local_box_answers($box['strings'],$q['answers']??[]);
            $box['edited']=array_values(array_intersect(array_keys($box['strings']),(array)($q['edited']??[])));
            ilt_local_box_write($id,$keyname,$old,$box);
        }
        $q['fields']=$box['fields'];$q['redo']=$box['redo'];
    }
    $p=ilt_local_plan($post,$lang,(array)$q['fields'],!empty($q['redo']));
    $tr=ilt_get_tr($id,$lang);
    $hash=hash('sha256',serialize([$id,$lang,$p,$tr]));
    $version=ilt_local_box_version($p,$tr,$post);
    if(in_array($op,['open','approve','finish'],true)){
        $stale=$version!==$box['version']||array_diff_key($p['strings'],$box['strings']);
        $applied=$stale&&!array_diff_key($p['strings'],$box['strings'])&&ilt_local_box_matches($post,$lang,$box,$tr);
        if($op==='finish'){
            if(!$applied)ilt_reply(false,'Сохранённый перевод отличается от черновика. Откройте карточку заново.');
            ilt_local_close_review($id,$lang,$keyname,$old);
        }
        if($op==='open'){
            $box['applied']=$applied;
            $box['stale']=(bool)$stale;
            $box['ignored']=array_keys(array_diff_key($box['strings'],$p['strings']));
            ilt_reply(true,$box);
        }
        if($stale)ilt_reply(false,'Исходник или опубликованный перевод изменился. Повторите перевод.');
        $q['hash']=$hash;
        $q['op']='save';
    }
    if($op==='stage'||$op==='replace'){
        if($op==='stage'&&$old!==''){
            if(!empty($q['night']))ilt_reply(true,['skip'=>true]);
            ilt_reply(false,'Уже есть черновик. Откройте «Проверку».');
        }
        if($op==='stage'&&!empty($q['night'])&&$hash!==($q['hash']??''))ilt_reply(true,['reload'=>true]);
        if($hash!==($q['hash']??'')||!$p['strings'])ilt_reply(false,'Материал изменился. Получите его заново.');
        $out=ilt_local_box_answers($p['strings'],$q['answers']??[]);
        $problem=sanitize_text_field($q['issue']??'');
        foreach($p['strings'] as $k=>$s){
            if($out[$k]===''||ilt_local_bad_markup($out[$k])||!ilt_local_complete($s,$out[$k])){
                if(!$problem)$problem='Есть неполные фрагменты. Проверьте выделенные поля.';
                break;
            }
        }
        $data=['state'=>$problem?'error':'ready','issue'=>$problem,'version'=>$version,'title'=>$post->post_title,
        'fields'=>array_values((array)$q['fields']),'redo'=>!empty($q['redo']),'strings'=>$p['strings'],'answers'=>$out,
        'edited'=>array_values(array_intersect(array_keys($out),(array)($q['edited']??[]))),
        'model'=>sanitize_text_field($q['model']??''),'terms'=>array_keys($p['terms'])];
        ilt_local_box_write($id,$keyname,$old,$data);
    }
    if(!empty($p['manual'])&&$op==='save')ilt_reply(false,'Требуется проверка ручных правок.');
    $contextKeys=[];
    foreach(['content','excerpt'] as $field){
        foreach($p['parts'][$field]??[] as $part) if(is_array($part)) $contextKeys[$part[0]]=$field;
    }
    if($op==='read'||$op==='retryRead') ilt_reply(true,['manual'=>!empty($p['manual']),'nonce'=>wp_create_nonce('iluq'),'hash'=>$hash,'title'=>$post->post_title,'strings'=>(object)$p['strings'],'contextKeys'=>array_keys($contextKeys),'groups'=>(object)$contextKeys,'terms'=>array_keys($p['terms']),'language'=>$targets[$lang]]);
    if($op==='save'&&!empty($q['trust'])&&$hash!==($q['hash']??''))ilt_reply(true,['reload'=>true]);
    if($q['op']!=='save' || $hash!==($q['hash']??'')) ilt_reply(false,'Данные изменились. Сбросьте очередь и перечитайте запись.');
    $out=[];
    foreach($p['strings'] as $key=>$s){
        $v=$q['answers'][$key]??null;
        if(!is_string($v) || trim($v)==='' || strlen($v)>12000 || ilt_local_bad_markup($v)) ilt_reply(false,'Проверьте пустые строки, HTML и шорткоды в переводе.');
        if(!ilt_local_complete($s,$v))ilt_reply(false,'Потеряны части текста или метки. Нажмите «Восстановить фрагменты».');
        $out[$key]=trim($v);
    }
    foreach($p['parts'] as $field=>$parts){
        $value=ilt_local_render_field($post,$field,$parts,$p['map'],$out);
        if(!empty($q['edited']) && is_array($q['edited'])){
            foreach($parts as $part) if(is_array($part)&&in_array($part[0],$q['edited'],true)){
                $tr['edited'][$field]=true;break;
            }
        }
        $tr[$field]=$value;
        $tr['src'][$field]=md5(ilt_source_fields($post)[$field]);
    }
    if($p['parts']){
        $tr['time']=time(); $tr['status']='ok'; $tr['error']='';
        ilt_put_tr($id,$lang,$tr);
        if(ilt_get_tr($id,$lang)!==$tr) ilt_reply(false,'Не удалось подтвердить запись перевода.');
    }
    $entries=[];
    foreach($p['terms'] as $key=>$s) $entries[$key]=['s'=>$s,'t'=>$out[$key],'e'=>in_array($key,(array)($q['edited']??[]),true)];
    if($entries){
        ilt_dict_put($lang,$entries);
        $saved=get_option('ilt_dict_'.$lang,[]);
        foreach($entries as $key=>$entry) if(($saved[$key]['t']??null)!==$entry['t']) ilt_reply(false,'Проверьте сохранение словаря.');
    }
    if($op==='approve')ilt_local_close_review($id,$lang,$keyname,$old);
    ilt_reply(true,true);
}

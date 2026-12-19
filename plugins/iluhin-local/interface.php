<?php
defined('ABSPATH') || exit;

// Match ILUHIN TOOLS' exact keys: text nodes retain HTML entities, attributes do not.
function iluq_ui_add(&$rows,$value,$group){
    if(!is_string($value))return;
    $s=trim($value);
    if(!$s||preg_match('/видите только вы|добавьте их в админке|«\s*»|^,\s/iu',$s)||strlen($s)>6000||!ilt_has_source_letters($s)||preg_match('~[<>\x00]|https?://|\S+@\S+|\[/?\w+[^\]]*\]|\{\{|%\d*\$?[sd]~iu',$s))return;
    foreach(array_unique([$s,esc_html($s)]) as $text){
        $k=md5($text);
        if(!isset($rows[$k]))$rows[$k]=['s'=>$text,'group'=>$group];
    }
}
function iluq_ui_markup(&$rows,$html,$group){
    $html=preg_replace('~<!--.*?-->|<(script|style|textarea|svg|code|pre)\b[^>]*>.*?</\1>~is',' ',$html);
    preg_match_all('~\s(?:alt|title|placeholder|aria-label)\s*=\s*(["\x27])([^<>]*?)\1~isu',$html,$attrs);
    foreach($attrs[2] as $v)iluq_ui_add($rows,html_entity_decode($v,ENT_QUOTES|ENT_HTML5,'UTF-8'),$group);
    foreach(preg_split('~<[^>]*>|\R~u',$html) as $v)iluq_ui_add($rows,$v,$group);
}
function iluq_ui_common(&$rows){
    foreach(['Коротко','Скачать','Сайт программы','О программе','Источник:','Открыть сайт','Открыть приложение','Весь альбом','Открыть','Архивная копия','Открыть сайт как он был','Хочу похожий','Подробнее','Загружаю','Похожий проект'] as $s)
        iluq_ui_add($rows,$s,'Кнопки и ссылки');
    if(function_exists('iluhin_work_fields'))foreach(iluhin_work_fields() as $f){
        if(($f['type']??'')!=='text')continue;
        foreach(array_merge([$f['label']],$f['as']??[]) as $label)iluq_ui_add($rows,$label,'Поля работы');
    }
    if(function_exists('iluhin_post_fields'))foreach(iluhin_post_fields() as $f)
        if($f['type']==='text'&&$f['in']==='soft')iluq_ui_add($rows,$f['label'],'Поля записи');
    // Read only literal HTML from public template files. Never execute templates.
    if(function_exists('token_get_all')){
        foreach(array_unique([get_stylesheet_directory(),get_template_directory()]) as $dir){
            foreach(['/*.php','/template-parts/*.php','/template-parts/*/*.php','/templates/*.html','/parts/*.html'] as $pattern){
                foreach(glob($dir.$pattern)?:[] as $file){
                    if(!is_readable($file)||basename($file)==='functions.php'||filesize($file)>524288)continue;
                    $html='';
                    foreach(token_get_all((string)file_get_contents($file)) as $t){
                        if(!is_array($t))continue;
                        if($t[0]===T_INLINE_HTML)$html.=$t[1];
                        elseif($t[0]===T_OPEN_TAG||$t[0]===T_OPEN_TAG_WITH_ECHO)$html.='<!--php-->';
                    }
                    iluq_ui_markup($rows,$html,'Шаблон · '.basename($file));
                }
            }
        }
    }
    $seed=apply_filters('ilt_seed_strings',[get_option('blogname'),get_option('blogdescription')]);
    foreach($seed as $v)if(is_string($v)){
        if(strpos($v,'<')!==false)iluq_ui_markup($rows,$v,'Настройки темы');
        else{
            iluq_ui_add($rows,$v,'Тема и сообщения');
            if(strpos($v,"\n")!==false)foreach(preg_split('/\R/u',$v) as $line)iluq_ui_add($rows,ltrim($line,'- '),'Тема и тарифы');
        }
    }
    $menus=wp_get_nav_menus();
    if(!is_wp_error($menus))foreach($menus as $menu){
        $items=wp_get_nav_menu_items($menu->term_id);
        if(!is_array($items))continue;
        foreach($items as $item)if(empty($item->_invalid)&&$item->post_status==='publish')iluq_ui_add($rows,$item->title,'Меню');
    }
    foreach((array)get_option('ilt_pending',[]) as $v)iluq_ui_add($rows,$v,'Обнаружено на сайте');
}
function iluq_ui_object(&$rows,$id){
    if(get_post_type($id)==='post'){
        if(!function_exists('iluhin_post_meta')||!function_exists('iluhin_post_groups')||!function_exists('iluhin_field_in'))return;
        $values=iluhin_post_meta($id);$groups=iluhin_post_groups($id);
        foreach(iluhin_post_fields() as $k=>$f){
            if(!in_array($f['type'],['text','textarea'],true)||empty($values[$k])||!iluhin_field_in($f,$groups))continue;
            if($f['in']==='soft')iluq_ui_add($rows,$f['label'],'Карточка программы');
            if($k==='brief')iluq_ui_add($rows,'Коротко','Карточка записи');
            foreach(preg_split('/\R/u',$values[$k]) as $line)iluq_ui_add($rows,$line,$f['label'].' · № '.$id);
        }
    }elseif(get_post_type($id)==='portfolio'){
        if(function_exists('iluhin_work_fields')&&function_exists('iluhin_work_meta')){
            $values=iluhin_work_meta($id);
            $groups=function_exists('iluhin_work_groups')?iluhin_work_groups($id):[];
            foreach(iluhin_work_fields() as $k=>$f){
                if($f['type']!=='text'||empty($values[$k]))continue;
                if($groups&&function_exists('iluhin_field_in')&&!iluhin_field_in($f,$groups))continue;
                if($k!=='stack')iluq_ui_add($rows,function_exists('iluhin_field_label')?iluhin_field_label($f,$groups):$f['label'],'Поля работы');
                foreach($k==='stack'?explode(',',$values[$k]):[$values[$k]] as $v)iluq_ui_add($rows,$v,$f['label'].' · № '.$id);
            }
        }
        foreach(['Подробнее','Хочу похожий'] as $s)iluq_ui_add($rows,$s,'Карточка работы');
        if(!empty($values['link'])&&function_exists('iluhin_work_link_label')&&function_exists('iluhin_work_kind'))
            iluq_ui_add($rows,iluhin_work_link_label($values['link'],iluhin_work_kind($id)),'Карточка работы');
        $terms=get_the_terms($id,'portfolio_categories');
        if($terms&&!is_wp_error($terms)){
            $names=wp_list_pluck($terms,'name');
            foreach($names as $v)iluq_ui_add($rows,$v,'Категория работы');
            iluq_ui_add($rows,implode(', ',$names),'Категории работы');
        }
    }elseif(get_post_type($id)==='page'){
        $meta=get_post_meta($id,'_iluhin_tariff',true);
        if(is_array($meta)){
            iluq_ui_add($rows,$meta['lead']??'','Тариф · № '.$id);
            foreach((array)($meta['shots']??[]) as $shot)iluq_ui_add($rows,$shot['title']??'','Подпись · № '.$id);
        }
    }
}
function iluq_ui_pages(&$rows,$after){
    global $wpdb;
    $ids=$wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE (post_type IN ('page','portfolio') OR (post_type='post' AND EXISTS (SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id={$wpdb->posts}.ID AND m.meta_key='_iluhin_post'))) AND post_status='publish' AND post_password='' AND ID > %d ORDER BY ID LIMIT 80",$after));
    if($wpdb->last_error)wp_send_json_error('Не удалось прочитать список страниц.');
    foreach($ids as $id){
        if(!current_user_can('edit_post',$id))continue;
        iluq_ui_object($rows,$id);
    }
    return count($ids)===80?(int)end($ids):0;
}
function iluq_ui_ajax($q){
    $lang=$q['lang']??'';
    $langs=['de'=>'Deutsch']+ilt_targets()+ilt_language_catalog();
    if(!is_string($lang)||$lang==='ru'||!isset($langs[$lang]))wp_send_json_error('Проверьте язык.');
    $option='iluq_ui_drafts_'.$lang;
    $drafts=(array)get_option($option,[]);
    $dict=ilt_dict($lang);
    if($q['op']==='uiScan'){
        $rows=[];$after=absint($q['after']??0);
        if(!$after){
            if(!in_array($lang,['de','en'],true)){
                foreach(iluq_scene_copy() as $items)foreach($items as $source=>$unused)iluq_ui_add($rows,$source,'Интерактивная карточка');
            }
            iluq_ui_common($rows);
        }
        $next=!empty($q['sharedOnly'])?0:iluq_ui_pages($rows,$after);
        foreach($rows as $k=>&$row){
            if(!empty($dict[$k]['e'])||($dict[$k]['t']??'')!=='')unset($rows[$k]);
            elseif(isset($drafts[$k]))$row+=$drafts[$k];
        }
        unset($row);
        wp_send_json_success(['rows'=>(object)$rows,'next'=>$next,'nonce'=>wp_create_nonce('iluq')]);
    }
    $s=$q['source']??'';$v=$q['value']??'';
    if(!is_string($s)||!is_string($v)||!ilt_has_source_letters($s)||strlen($s)>6000||strlen($v)>12000||preg_match('/[<>\x00]/',$s))wp_send_json_error('Недопустимая строка.');
    $k=md5($s);$v=trim($v);
    if(!empty($dict[$k]['e'])||($dict[$k]['t']??'')!=='')wp_send_json_success(['skip'=>true]);
    if(($drafts[$k]['rev']??'')!==($q['rev']??''))wp_send_json_error('Черновик изменён. Обновите список.');
    if($q['op']==='uiPublish'){
        if(!isset(ilt_targets()[$lang]))wp_send_json_error('Включите показ языка в ILUHIN TOOLS.');
        if($v===''||iluq_bad_markup($v)||!iluq_complete($s,$v))wp_send_json_error('Проверьте текст перевода.');
        ilt_dict_put($lang,[$k=>['s'=>$s,'t'=>$v,'e'=>!empty($q['edited'])]]);
        if((get_option('ilt_dict_'.$lang,[])[$k]['t']??null)!==$v)wp_send_json_error('Не удалось подтвердить запись в словарь.');
        if(isset($drafts[$k])){unset($drafts[$k]);update_option($option,$drafts,false);}
        wp_send_json_success(['published'=>true,'nonce'=>wp_create_nonce('iluq')]);
    }
    $drafts[$k]=['v'=>$v,'rev'=>wp_generate_uuid4(),'issue'=>sanitize_text_field($q['issue']??'')];
    if(!update_option($option,$drafts,false))wp_send_json_error('Не удалось сохранить черновик.');
    wp_send_json_success($drafts[$k]+['nonce'=>wp_create_nonce('iluq')]);
}

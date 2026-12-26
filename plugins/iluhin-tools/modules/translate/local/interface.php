<?php
defined('ABSPATH') || exit;

// Match ILUHIN TOOLS' exact keys: text nodes retain HTML entities, attributes do not.
function ilt_local_ui_add(&$rows,$value,$group){
    if(!is_string($value))return;
    $s=trim($value);
    if(!$s||preg_match('/видите только вы|добавьте их в админке|«\s*»|^,\s/iu',$s)||strlen($s)>6000||!ilt_has_source_letters($s)||preg_match('~[<>\x00]|https?://|\S+@\S+|\[/?\w+[^\]]*\]|\{\{|%\d*\$?[sd]~iu',$s))return;
    foreach(array_unique([$s,esc_html($s)]) as $text){
        $k=md5($text);
        if(!isset($rows[$k]))$rows[$k]=['s'=>$text,'group'=>$group];
    }
}
function ilt_local_ui_markup(&$rows,$html,$group){
    $html=preg_replace('~<!--.*?-->|<(script|style|textarea|svg|code|pre)\b[^>]*>.*?</\1>~is',' ',$html);
    preg_match_all('~\s(?:alt|title|placeholder|aria-label|aria-roledescription|data-title|data-done)\s*=\s*(["\x27])([^<>]*?)\1~isu',$html,$attrs);
    foreach($attrs[2] as $v)ilt_local_ui_add($rows,html_entity_decode($v,ENT_QUOTES|ENT_HTML5,'UTF-8'),$group);
    foreach(preg_split('~<[^>]*>|\R~u',$html) as $v)ilt_local_ui_add($rows,$v,$group);
}
function ilt_local_template_strings(&$rows,$file){
    if(!$file||!function_exists('token_get_all'))return;
    if(!is_readable($file)||basename($file)==='functions.php'||filesize($file)>524288)return;
    $html='';
    foreach(token_get_all((string)file_get_contents($file)) as $t){
        if(!is_array($t))continue;
        if($t[0]===T_INLINE_HTML)$html.=$t[1];
        elseif($t[0]===T_OPEN_TAG||$t[0]===T_OPEN_TAG_WITH_ECHO)$html.='<!--php-->';
    }
    ilt_local_ui_markup($rows,$html,'Шаблон · '.basename($file));
}

// The pricing index is composed from two templates, site settings and linked plans.
// Use the same sources for the queue and the language column, even with an empty editor.
function ilt_local_tariffs(&$rows){
    $group='Страница тарифов';
    ilt_local_template_strings($rows,locate_template('page-tariffs.php'));
    ilt_local_template_strings($rows,locate_template('template-parts/plans.php'));
    $prices=iluhin_get('prices');
    if(empty($prices['note']))$prices['note']='Опишите задачу, предложу состав и сроки.';
    foreach(['page_lead','card_title','note','button'] as $key){
        $html=iluhin_kses_inline($prices[$key]??'',in_array($key,['button','card_title'],true)?'format':'inline');
        ilt_local_ui_markup($rows,$html,$group);
        // A line break within a text node is part of the key on the front end.
        foreach(preg_split('~<[^>]*>~u',$html) as $node)ilt_local_ui_add($rows,$node,$group);
    }
    foreach($prices['plans']??[] as $plan){
        $name=$plan['name']??'';
        ilt_local_ui_add($rows,$name,$group);
        ilt_local_ui_add($rows,$plan['price']??'',$group);
        if(!empty($prices['button']))ilt_local_ui_add($rows,wp_strip_all_tags($prices['button']).': '.$name,$group);
        foreach(iluhin_plan_items($plan) as $item)ilt_local_ui_add($rows,$item[0],$group);
        if(($prices['page_view']??'')!=='pick')continue;
        $linked=iluhin_plan_page_id($plan);
        if(!$linked||get_post_status($linked)!=='publish'||get_post_field('post_password',$linked)!=='')continue;
        $meta=get_post_meta($linked,'_iluhin_tariff',true);
        ilt_local_ui_add($rows,($meta['lead']??'')?:get_post_field('post_excerpt',$linked),$group);
    }
}

// Labels and parameters of ILUHIN shortcodes, exactly as they are drawn. The text of the post is translated with the post.
function ilt_local_ui_shortcodes(&$rows){
    global $wpdb,$post;
    if(!function_exists('ilus_shortcodes'))return;
    if(function_exists('ilus_script_labels'))foreach(ilus_script_labels() as $labels)foreach($labels as $label)ilt_local_ui_add($rows,$label,'Шорткоды');
    $types=ilt_post_types();
    if(!$types)return;
    $ids=$wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_status='publish' AND post_password='' AND post_type IN (".implode(',',array_fill(0,count($types),'%s')).") AND (post_content LIKE %s OR post_content LIKE %s)",array_merge($types,['%'.$wpdb->esc_like('[ilu_').'%','%'.$wpdb->esc_like('[su_').'%'])));
    $own=function($out,$tag,$atts,$m)use(&$rows){
        // Other plugins' shortcodes must not run here.
        if(!ilt_own_shortcode($tag))return '';
        if($tag!=='ilu_schedule')return $out;
        // Both states of a scheduled block, whatever the date is now.
        ilt_local_ui_add($rows,$atts['fallback']??'','Шорткоды');
        return do_shortcode($m[5]);
    };
    $take=function($html,$tag)use(&$rows){
        if(!is_string($html))return $html;
        $html=preg_replace('~<p class="ilus-error">.*?</p>~s','',$html);
        // Titles of related posts are translated with those posts.
        ilt_local_ui_markup($rows,$tag==='ilu_related'?preg_replace('~<a\b.*?</a>~is','',$html):$html,'Шорткоды');
        return $html;
    };
    $was=$post;
    add_filter('pre_do_shortcode_tag',$own,10,4);add_filter('ilus_hash_files','__return_false');add_filter('do_shortcode_tag',$take,10,2);
    // shortcut: all posts with shortcodes in one request, page it like ilt_local_ui_pages if a site has thousands.
    foreach($ids as $id){
        $post=get_post($id);setup_postdata($post);
        $parts=preg_split('~(\[[^\]\r\n]*\])~',$post->post_content,-1,PREG_SPLIT_DELIM_CAPTURE);
        foreach($parts as $i=>$part)if($i%2===0)$parts[$i]=preg_replace('/\p{Cyrillic}+/u','x',$part);
        do_shortcode(implode('',$parts));
    }
    remove_filter('pre_do_shortcode_tag',$own);remove_filter('ilus_hash_files','__return_false');remove_filter('do_shortcode_tag',$take);
    $post=$was;
    if($post)setup_postdata($post);
}

function ilt_local_ui_common(&$rows){
    ilt_local_ui_shortcodes($rows);
    foreach(['Коротко','Скачать','Сайт программы','О программе','Источник:','Открыть сайт','Открыть приложение','Весь альбом','Открыть','Архивная копия','Открыть сайт как он был','Хочу похожий','Подробнее','Загружаю','Похожий проект'] as $s)
        ilt_local_ui_add($rows,$s,'Кнопки и ссылки');
    if(function_exists('iluhin_work_fields'))foreach(iluhin_work_fields() as $f){
        if(($f['type']??'')!=='text')continue;
        foreach(array_merge([$f['label']],$f['as']??[]) as $label)ilt_local_ui_add($rows,$label,'Поля работы');
    }
    if(function_exists('iluhin_post_fields'))foreach(iluhin_post_fields() as $f)
        if($f['type']==='text'&&$f['in']==='soft')ilt_local_ui_add($rows,$f['label'],'Поля записи');
    // Read only literal HTML from public template files. Never execute templates.
    if(function_exists('token_get_all')){
        foreach(array_unique([get_stylesheet_directory(),get_template_directory()]) as $dir){
            foreach(['/*.php','/template-parts/*.php','/template-parts/*/*.php','/templates/*.html','/parts/*.html'] as $pattern){
                foreach(glob($dir.$pattern)?:[] as $file){
                    ilt_local_template_strings($rows,$file);
                }
            }
        }
    }
    $seed=apply_filters('ilt_seed_strings',[get_option('blogname'),get_option('blogdescription')]);
    foreach($seed as $v)if(is_string($v)){
        if(strpos($v,'<')!==false)ilt_local_ui_markup($rows,$v,'Настройки темы');
        else{
            ilt_local_ui_add($rows,$v,'Тема и сообщения');
            if(strpos($v,"\n")!==false)foreach(preg_split('/\R/u',$v) as $line)ilt_local_ui_add($rows,ltrim($line,'- '),'Тема и тарифы');
        }
    }
    $menus=wp_get_nav_menus();
    if(!is_wp_error($menus))foreach($menus as $menu){
        $items=wp_get_nav_menu_items($menu->term_id);
        if(!is_array($items))continue;
        foreach($items as $item)if(empty($item->_invalid)&&$item->post_status==='publish')ilt_local_ui_add($rows,$item->title,'Меню');
    }
    foreach((array)get_option('ilt_pending',[]) as $v)ilt_local_ui_add($rows,$v,'Обнаружено на сайте');
}
function ilt_local_ui_object(&$rows,$id){
    if(get_post_type($id)==='post'){
        foreach(['Теги','Соседние записи','Раньше','Позже','Скачать','Сайт программы','О программе','Источник:'] as $label)ilt_local_ui_add($rows,$label,'Блоки записи');
        if(!function_exists('iluhin_post_meta')||!function_exists('iluhin_post_groups')||!function_exists('iluhin_field_in'))return;
        $values=iluhin_post_meta($id);$groups=iluhin_post_groups($id);
        foreach(iluhin_post_fields() as $k=>$f){
            if(!in_array($f['type'],['text','textarea'],true)||empty($values[$k])||!iluhin_field_in($f,$groups))continue;
            if($f['in']==='soft')ilt_local_ui_add($rows,$f['label'],'Карточка программы');
            if($k==='brief')ilt_local_ui_add($rows,'Коротко','Карточка записи');
            foreach(preg_split('/\R/u',$values[$k]) as $line)ilt_local_ui_add($rows,$line,$f['label'].' · № '.$id);
        }
    }elseif(get_post_type($id)==='portfolio'){
        if(function_exists('iluhin_work_fields')&&function_exists('iluhin_work_meta')){
            $values=iluhin_work_meta($id);
            $groups=function_exists('iluhin_work_groups')?iluhin_work_groups($id):[];
            foreach(iluhin_work_fields() as $k=>$f){
                if($f['type']!=='text'||empty($values[$k]))continue;
                if($groups&&function_exists('iluhin_field_in')&&!iluhin_field_in($f,$groups))continue;
                if($k!=='stack')ilt_local_ui_add($rows,function_exists('iluhin_field_label')?iluhin_field_label($f,$groups):$f['label'],'Поля работы');
                foreach($k==='stack'?explode(',',$values[$k]):[$values[$k]] as $v)ilt_local_ui_add($rows,$v,$f['label'].' · № '.$id);
            }
        }
        $gallery=function_exists('iluhin_work_gallery')?iluhin_work_gallery($id):wp_parse_id_list($values['gallery']??'');
        $images=array_values(array_filter(array_merge([get_post_thumbnail_id($id)],$gallery)));
        if(function_exists('iluhin_work_kind')){
            $kind=iluhin_work_kind($id);
            if(function_exists('iluhin_work_links')&&function_exists('iluhin_work_link_label')){
                foreach(iluhin_work_links($id) as $link)ilt_local_ui_add($rows,iluhin_work_link_label($link,$kind),'Ссылки работы');
            }
            if(function_exists('iluhin_work_archive')&&!empty($values['archive'])){
                $archive=iluhin_work_archive($values['archive']);
                if(!empty($archive['when']))foreach(['Открыть сайт как он был','Архивная копия'] as $label)
                    ilt_local_ui_add($rows,$label.' · '.$archive['when'],'Архив работы');
            }
        }
        foreach($images as $i=>$image){
            ilt_local_ui_add($rows,sprintf('Открыть картинку %d из %d',$i+1,count($images)),'Галерея');
            ilt_local_ui_add($rows,get_post_meta($image,'_wp_attachment_image_alt',true),'Описание изображения');
            ilt_local_ui_add($rows,wp_get_attachment_caption($image),'Подпись изображения');
        }
        foreach(['Фото','Сайт','Приложение','Другое','Открыть сайт как он был','О работе','Технологии','Архивная копия','Похожий проект','Галерея','Экраны','Ещё работы','Все работы','Картинки работы','Закрыть','Предыдущая картинка','Следующая картинка','Подробнее','Хочу похожий','Открыть сайт','Открыть приложение','Весь альбом'] as $s)ilt_local_ui_add($rows,$s,'Карточка работы');
        if(!empty($values['link'])&&function_exists('iluhin_work_link_label')&&function_exists('iluhin_work_kind'))
            ilt_local_ui_add($rows,iluhin_work_link_label($values['link'],iluhin_work_kind($id)),'Карточка работы');
        $terms=get_the_terms($id,'portfolio_categories');
        if(!$terms){
            $fallback=['photo'=>'Фото','site'=>'Сайт','app'=>'Приложение'];
            ilt_local_ui_add($rows,'Работа · '.($fallback[$kind??'']??'Другое'),'Заголовок работы');
        }
        if($terms&&!is_wp_error($terms)){
            $names=wp_list_pluck($terms,'name');
            foreach($names as $v)ilt_local_ui_add($rows,$v,'Категория работы');
            ilt_local_ui_add($rows,implode(', ',$names),'Категории работы');
            ilt_local_ui_add($rows,'Работа · '.implode(', ',$names),'Заголовок работы');
        }
    }elseif(get_post_type($id)==='page'){
        $template=get_page_template_slug($id);
        if(function_exists('iluhin_get')&&function_exists('iluhin_plan_items')&&
           ($template==='page-tariffs.php'||(!$template&&get_post_field('post_name',$id)==='tariffs'))){
            ilt_local_tariffs($rows);
        }
        $meta=get_post_meta($id,'_iluhin_tariff',true);
        if(is_array($meta)){
            ilt_local_ui_add($rows,$meta['lead']??'','Тариф · № '.$id);
            foreach((array)($meta['shots']??[]) as $shot)ilt_local_ui_add($rows,$shot['title']??'','Подпись · № '.$id);
        }
    }
}
function ilt_local_ui_pages(&$rows,$after){
    global $wpdb;
    $ids=$wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE (post_type IN ('page','portfolio') OR (post_type='post' AND EXISTS (SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id={$wpdb->posts}.ID AND m.meta_key='_iluhin_post'))) AND post_status='publish' AND post_password='' AND ID > %d ORDER BY ID LIMIT 80",$after));
    if($wpdb->last_error)ilt_reply(false,'Не удалось прочитать список страниц.');
    foreach($ids as $id){
        if(!current_user_can('edit_post',$id))continue;
        ilt_local_ui_object($rows,$id);
    }
    return count($ids)===80?(int)end($ids):0;
}
function ilt_local_ui_ajax($q){
    $lang=$q['lang']??'';
    $langs=['de'=>'Deutsch']+ilt_targets()+ilt_language_catalog();
    if(!is_string($lang)||$lang==='ru'||!isset($langs[$lang]))ilt_reply(false,'Проверьте язык.');
    $option='iluq_ui_drafts_'.$lang;
    $drafts=(array)get_option($option,[]);
    $dict=ilt_dict($lang);
    if($q['op']==='uiScan'){
        $rows=[];$after=absint($q['after']??0);
        if(!$after){
            if(!in_array($lang,['de','en'],true)){
                foreach(ilt_local_scene_copy() as $items)foreach($items as $source=>$unused)ilt_local_ui_add($rows,$source,'Интерактивная карточка');
            }
            ilt_local_ui_common($rows);
        }
        $next=!empty($q['sharedOnly'])?0:ilt_local_ui_pages($rows,$after);
        foreach($rows as $k=>&$row){
            if(!empty($dict[$k]['e'])||($dict[$k]['t']??'')!=='')unset($rows[$k]);
            elseif(isset($drafts[$k]))$row+=$drafts[$k];
        }
        unset($row);
        // A second translation of the whole site: every finished string except hand edits.
        if(!empty($q['again'])&&!$after)foreach($dict as $k=>$entry){
            $s=$entry['s']??'';
            if(!empty($entry['e'])||($entry['t']??'')===''||isset($drafts[$k])||!is_string($s)||md5($s)!==(string)$k||!ilt_has_source_letters($s)||strlen($s)>6000||preg_match('/[<>\x00]/',$s))continue;
            $rows[$k]=['s'=>$s,'group'=>'Общий словарь','again'=>true];
        }
        ilt_reply(true,['rows'=>(object)$rows,'next'=>$next,'nonce'=>wp_create_nonce('iluq')]);
    }
    $s=$q['source']??'';$v=$q['value']??'';
    if(!is_string($s)||!is_string($v)||!ilt_has_source_letters($s)||strlen($s)>6000||strlen($v)>12000||preg_match('/[<>\x00]/',$s))ilt_reply(false,'Недопустимая строка.');
    $k=md5($s);$v=trim($v);
    $again=!empty($q['again'])&&$q['op']==='uiPublish';
    if(!empty($dict[$k]['e'])||(($dict[$k]['t']??'')!==''&&!$again))ilt_reply(true,['skip'=>true]);
    if(($drafts[$k]['rev']??'')!==($q['rev']??''))ilt_reply(false,'Черновик изменён. Обновите список.');
    if($q['op']==='uiPublish'){
        if(!isset(ilt_targets()[$lang]))ilt_reply(false,'Включите показ языка в ILUHIN TOOLS.');
        if($v===''||ilt_local_bad_markup($v)||!ilt_local_complete($s,$v))ilt_reply(false,'Проверьте текст перевода.');
        ilt_dict_put($lang,[$k=>['s'=>$s,'t'=>$v,'e'=>!empty($q['edited'])]]);
        $kept=get_option('ilt_dict_'.$lang,[])[$k]??[];
        if(empty($kept['e'])&&($kept['t']??null)!==$v)ilt_reply(false,'Не удалось подтвердить запись в словарь.');
        if(isset($drafts[$k])){unset($drafts[$k]);update_option($option,$drafts,false);}
        ilt_reply(true,['published'=>true,'nonce'=>wp_create_nonce('iluq')]);
    }
    $drafts[$k]=['v'=>$v,'rev'=>wp_generate_uuid4(),'issue'=>sanitize_text_field($q['issue']??'')];
    if(!update_option($option,$drafts,false))ilt_reply(false,'Не удалось сохранить черновик.');
    ilt_reply(true,$drafts[$k]+['nonce'=>wp_create_nonce('iluq')]);
}

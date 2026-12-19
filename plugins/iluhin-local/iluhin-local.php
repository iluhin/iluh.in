<?php
/*
Plugin Name: Iluhin Local — Hy-MT2, Qwen3 и TranslateGemma
Description: Локальная очередь для модуля «Перевод сайта ИИ» в ILUHIN TOOLS.
Version: 0.8.0
Requires PHP: 7.4
Requires at least: 6.4
*/
defined('ABSPATH') || exit;

add_action('admin_menu', function(){
    add_management_page('Локальный перевод','Локальный перевод','manage_options','ilu-local','iluq_page');
});
function iluq_ready(){
    return function_exists('ilt_stale_fields') && function_exists('ilt_dict_put') && function_exists('ilt_targets');
}
function iluq_page(){
    if(!iluq_ready()){
        echo '<div class="wrap"><h1>Локальный перевод</h1>Включите модуль «Перевод сайта ИИ» в ILUHIN TOOLS.</div>';
        return;
    }
    wp_enqueue_script('iluq',plugins_url('local.js',__FILE__),[], '0.8.0', true);
    wp_localize_script('iluq','iluq',['nonce'=>wp_create_nonce('iluq'),'site'=>get_current_blog_id().'-'.get_current_user_id()]);
    ?>
    <div class="wrap" id="iluq">
    <style><?php readfile(__DIR__.'/workspace.css'); ?></style>
    <nav class="iq-tabs"><button id="iq-main" aria-pressed="true">Перевод</button><button id="iq-inbox" aria-pressed="false">Проверка</button><button id="iq-site" aria-pressed="false">Словарь</button></nav>
    <div id="iq-interface" hidden>
      <div class="iq-top"><h1>Общий словарь</h1><span id="iq-engine"></span></div>
      <section>
        <div class="iq-bar"><label>Язык <select id="iq-destinationLang"></select></label>
        <button id="iq-scanSite">Найти непереведённые строки</button></div>
        <p>Шаблоны, меню, кнопки, поля записей и работ, категории портфолио, тарифы и сообщения темы. Одинаковые строки переводятся один раз для всего сайта.</p>
        <div class="iq-bar">
          <label>Сохранение <select id="iq-siteMode"><option value="review">На проверку</option><option value="trust">Доверие · публиковать сразу</option></select></label>
          <button class="iq-primary" id="iq-siteRun" disabled>Перевести</button>
          <button id="iq-sitePause" hidden>Пауза</button>
        </div>
        <?php if(ilt_ready()) echo '<small>В ILUHIN TOOLS настроен отдельный сервис. Отключите его для работы только с локальной моделью.</small>'; ?>
        <p id="iq-siteStatus"  role="status">Выберите язык и запустите поиск. Черновики хранятся в WordPress и доступны здесь после повторного поиска.</p>
        <progress id="iq-siteProgress" hidden aria-label="Ход перевода интерфейса"></progress>
      </section>
      <section id="iq-siteResults" hidden>
        <div class="iq-bar"><h2 class="iq-name" id="iq-siteCount"></h2>
          <select id="iq-siteFilter" aria-label="Фильтр"><option value="all">Все строки</option><option value="drafts">Все черновики</option><option value="new">Без перевода</option><option value="review">На проверку</option><option value="error">Ошибки</option></select>
          <input type="search" id="iq-find" placeholder="Поиск по тексту" aria-label="Поиск по тексту">
        </div>
        <div class="iq-head pair"><span>Оригинал</span><span>Перевод</span></div>
        <div id="iq-siteRows"></div>
        <div class="iq-bar"><button id="iq-earlier">Назад</button><span id="iq-sitePage"></span><button id="iq-laterPage">Дальше</button></div>
      </section>
    </div>
    <div id="iq-work">
    <div class="iq-top"><h1>Локальный перевод</h1><span id="iq-profile"></span>
    <button id="iq-test">Проверить модель</button><button id="iq-toggle" aria-controls="iq-options" aria-expanded="true">Настройки</button></div>
    <?php if(ilt_ready()) echo '<details class="iq-note"><summary>В ILUHIN TOOLS настроен отдельный сервис</summary>Его задания могут выполняться независимо. Для локальной работы отключите внешний сервис и остановите его очередь.</details>'; ?>
    <section id="iq-options">
    <fieldset id="iq-settings">
    <div class="iq-controls">
    <label>Язык <select id="iq-lang">
    <?php foreach(['de'=>'Deutsch']+ilt_targets()+ilt_language_catalog() as $code=>$name)
        printf('<option value="%s" data-active="%d">%s%s</option>',esc_attr($code),(int)isset(ilt_targets()[$code]),esc_html($name),isset(ilt_targets()[$code])?'':' · показ выключен'); ?>
    </select></label>
    <label>Что перевести <select id="iq-type"><option value="__all" selected>Весь сайт</option>
    <?php foreach(ilt_post_types() as $type) if(post_type_exists($type))
        printf('<option value="%s" %s>%s</option>',esc_attr($type),'',esc_html(get_post_type_object($type)->labels->name)); ?>
    </select></label>
    <label>Сколько <input id="iq-count" type="number" min="0" value="0"><button type="button" id="iq-all">Без лимита</button></label>
    </div>
    <h2>Как сохранить</h2>
    <div class="iq-modes">
      <label><input type="radio" name="iq-mode" id="iq-auto"><span><strong>Доверие</strong>Сразу публиковать и переходить дальше. Ошибки отправлять в «Проверку».</span></label>
      <label><input type="radio" name="iq-mode" id="iq-night" checked><span><strong>На проверку</strong>Собрать все переводы в черновиках. Проверить и опубликовать позже.</span></label>
      <label><input type="radio" name="iq-mode" id="iq-manualmode"><span><strong>По одному</strong>Подтверждать каждый материал. Общие строки оставить на проверку.</span></label>
    </div>
    <div id="iq-summary" aria-live="polite"></div>
    <details class="iq-more"><summary>Модель и дополнительные настройки</summary>
    <label>С ID <input type="number" id="iq-start" min="1" value="1" style="width:95px"></label>
    <small>Начальный ID для выборки материалов</small>
    <div hidden><?php foreach(['title','content','excerpt','tags','cats','bundle'] as $key)
        echo '<input type="checkbox" checked name="iq-fields" value="'.$key.'">'; ?></div>
    <p id="iq-redoline"><label><input id="iq-redo" type="checkbox"> Повторно перевести заполненные поля без ручных правок</label></p>
    <hr>
    <label>Профиль <select id="iq-model"><option value="Hy-MT2-7B">Hy-MT2 · 7B</option><option value="Hy-MT2-1.8B">Hy-MT2 · 1.8B</option><option value="Qwen3">Qwen3</option><option value="TranslateGemma">TranslateGemma · тест</option></select></label>
    <p>Профиль меняет формат запроса. Нужную модель запустите в llamafile вручную.</p>
    <label>Стиль <select id="iq-style"><option value="">По умолчанию</option><option value="natural editorial prose">Редакционный</option><option value="formal business writing">Деловой</option><option value="friendly conversational prose">Разговорный</option><option value="precise technical writing">Технический</option></select></label>
    <label><input id="iq-context" type="checkbox" checked> Учитывать заголовок и соседние фрагменты</label>
    <details><summary>Словарь терминов для выбранного языка</summary>
    <textarea id="iq-gloss" rows="4" maxlength="4000" placeholder="Например, для немецкого языка&#10;запись = Beitrag&#10;рубрика = Kategorie"></textarea>
    <p>Одна пара на строку через знак равенства. Настройки сохраняются в этом браузере.</p></details>
    </details>
    </fieldset>
    <small>Оставьте вкладку и llamafile открытыми. Отключите спящий режим компьютера.</small>
    </section>
    <section class="iq-desk">
    <div class="iq-bar">
    <div class="iq-name"><small id="iq-meta">Новая очередь</small><h2 id="iq-title">Выберите материалы</h2></div>
    <button id="iq-run" class="iq-primary">Начать</button>
    <button id="iq-pause" disabled hidden>Пауза</button>
    <button id="iq-reset" hidden>Сбросить</button>
    </div>
    <div class="iq-line"><span role="status" id="iq-status">Запустите llamafile и оставьте вкладку открытой.</span><span id="iq-stats"></span></div>
    <progress id="iq-progress" max="1" value="0" aria-label="Ход перевода"></progress>
    <div id="iq-actions" hidden><button id="iq-repair" hidden>Восстановить фрагменты</button><button class="iq-primary" id="iq-save">Сохранить перевод</button>
    <button id="iq-stage">Дальше всё на проверку</button><button id="iq-skip">Пропустить запись</button></div>
    <div class="iq-head pair"><span>Русский</span><span id="iq-target">Перевод</span></div>
    <div id="iq-live" hidden><div class="pair"><div id="iq-source"></div><div id="iq-output" dir="auto"></div></div></div>
    <div id="iq-fix" hidden>
      <label for="iq-manual">Исправьте перевод вручную или нажмите «Продолжить» для повторного запроса.</label>
      <textarea id="iq-manual" dir="auto" rows="5"></textarea>
      <button id="iq-apply" class="iq-primary">Принять фрагмент и продолжить</button>
    </div>
    <div id="iq-empty">Здесь появятся оригинал и перевод каждого фрагмента.</div>
    <div id="iq-review"></div></section>
    <section class="iq-help">
    <details><summary>Если браузер не подключается к модели</summary>
    <p>После запуска очереди скачайте задание для текущей записи. Положите файл в отдельную папку, откройте в ней PowerShell и вставьте команды ниже. Выберите полученный result.json для проверки.</p>
    <button class="button" id="iq-export">Скачать job.json</button> <input type="file" id="iq-import" accept=".json">
    <textarea readonly rows="10"><?php echo esc_textarea(file_get_contents(__DIR__.'/powershell.txt')); ?></textarea>
    </details></section></div>
    <div id="iq-box" hidden>
      <div class="iq-top"><h1>Проверка переводов</h1><button id="iq-sharedReview">Черновики общих строк</button><button id="iq-refresh">Обновить</button></div>
      <p role="status" id="iq-note"></p>
      <section id="iq-list"><div class="iq-bar">
        <button id="iq-ready">К проверке</button><button id="iq-later">Отложено</button><button id="iq-error">Ошибки</button>
      </div><div id="iq-rows"></div>
      <div class="iq-bar"><button id="iq-prev">Назад</button><span id="iq-page"></span><button id="iq-next">Дальше</button></div></section>
      <section id="iq-card" hidden><div class="iq-bar"><button id="iq-back">← Список</button><h2 class="iq-name" id="iq-caption"></h2></div>
      <p id="iq-warning"></p>
      <div class="iq-bar iq-tools"><button class="iq-primary" id="iq-ok">ОК · применить</button><button id="iq-repeat">Повторить</button><button id="iq-defer">Отложить</button></div>
      <div class="pair iq-head"><span>Русский</span><span id="iq-destination"></span></div><div id="iq-pairs"></div></section>
    </div></div>
    <?php
}

// Build the same deterministic plan on preview and commit. Model output is text only.
require_once __DIR__.'/sentences.php';
require_once __DIR__.'/inbox.php';
require_once __DIR__.'/interface.php';
require_once __DIR__.'/scenes.php';
require_once __DIR__.'/columns.php';
function iluq_plan($post,$lang,$fields,$redo=false){
    $plan=['parts'=>[],'strings'=>[],'terms'=>[],'map'=>[]];
    $src=$redo?ilt_source_fields($post):ilt_stale_fields($post->ID,$lang);
    $existing=ilt_get_tr($post->ID,$lang);
    foreach($src as $field=>$value){
        if(!in_array($field,$fields,true)||!empty($existing['edited'][$field]))continue;
        $plan['parts'][$field]=iluq_field_plan($plan,$field,$value);
    }
    $dict=ilt_dict($lang);
    foreach(['tags'=>'post_tag','cats'=>'category'] as $field=>$tax){
        if(!in_array($field,$fields,true) || !is_object_in_taxonomy($post->post_type,$tax)) continue;
        $terms=wp_get_object_terms($post->ID,$tax);
        if(is_wp_error($terms)) wp_send_json_error('Ошибка чтения терминов.');
        foreach($terms as $term){
            $s=$term->name; $key=md5($s);
            if(!ilt_has_source_letters($s) || !empty($dict[$key]['t']) || !empty($dict[$key]['e'])) continue;
            $plan['terms'][$key]=$s;
            $plan['strings'][$key]=$s;
        }
    }
    if(in_array('bundle',$fields,true)){
        $rows=[];iluq_ui_object($rows,$post->ID);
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
    if(!current_user_can('manage_options') || !iluq_ready()) wp_send_json_error('Проверьте права и модуль перевода.');
    $q=json_decode(wp_unslash($_POST['data']??''),true);
    $op=$q['op']??'';
    if(in_array($op,['uiScan','uiPublish','uiDraft'],true))iluq_ui_ajax($q);
    if($op==='inbox')iluq_box_list($q);
    $type=$q['type']??''; $lang=$q['lang']??'';
    $targets=['de'=>'Deutsch']+ilt_targets()+ilt_language_catalog();
    $types=array_values(array_filter(ilt_post_types(),'post_type_exists'));
    $all=$type==='__all';
    if(!$types||(!$all&&!in_array($type,$types,true)) || !isset($targets[$lang]) || $lang==='ru') wp_send_json_error('Проверьте тип и язык.');
    $id=absint($q['id']??0);
    if($op==='scan'){
        global $wpdb;
        $wanted=$all?$types:[$type];
        $marks=implode(',',array_fill(0,count($wanted),'%s'));
        $where=$wpdb->prepare("post_type IN ($marks) AND post_status='publish' AND post_password='' AND ID >= %d",...array_merge($wanted,[$id]));
        $end=absint($q['end']??0);
        if(!$end)$end=(int)$wpdb->get_var("SELECT MAX(ID) FROM {$wpdb->posts} WHERE $where");
        if($wpdb->last_error)wp_send_json_error('Не удалось определить границы очереди.');
        $ids=$wpdb->get_col("SELECT ID FROM {$wpdb->posts} WHERE $where AND ID <= $end ORDER BY ID LIMIT 200");
        if($wpdb->last_error)wp_send_json_error('Не удалось загрузить список материалов.');
        wp_send_json_success(['ids'=>$ids,'end'=>$end,'nonce'=>wp_create_nonce('iluq')]);
    }
    if($q['op']==='list'){
        global $wpdb;
        $limit=max(1,min(5000,absint($q['count'])));
        $ids=$wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type=%s AND post_status='publish' AND post_password='' AND ID >= %d ORDER BY ID LIMIT %d",$type,$id,$limit));
        wp_send_json_success($ids);
    }
    $post=$id?get_post($id):null;
    if($all&&$post&&in_array($post->post_type,$types,true))$type=$post->post_type;
    if(!$post || $post->post_type!==$type || $post->post_status!=='publish' || $post->post_password!=='' || !current_user_can('edit_post',$id)) {
        if(!empty($q['night'])&&in_array($op,['read','stage','save'],true))wp_send_json_success(['skip'=>true]);
        wp_send_json_error('Материал недоступен. Обновите очередь.');
    }
    $keyname='_iluq_check_'.$lang;
    $old=get_post_meta($id,$keyname,true);
    $box=$old!==''?json_decode($old,true):null;
    if($op==='save'&&!empty($q['trust'])){
        if($old!=='')wp_send_json_success(['skip'=>true]);
        if(!isset(ilt_targets()[$lang]))wp_send_json_error('Показ языка отключён. Включите его в ILUHIN TOOLS и продолжите очередь.');
        $q['redo']=false;
    }
    if($op==='read'&&!empty($q['night'])&&$old!=='')wp_send_json_success(['exists'=>true,'nonce'=>wp_create_nonce('iluq')]);
    if(in_array($op,['open','approve','finish','defer','retryRead','replace'],true)){
        if(!$box)wp_send_json_error('Черновик уже обработан. Обновите список.');
        if($op!=='open'&&($q['rev']??'')!==$box['rev'])wp_send_json_error('Черновик изменён. Откройте его заново.');
        if($op==='defer'){
            $box['state']='later';
            $box['answers']=iluq_box_answers($box['strings'],$q['answers']??[]);
            $box['edited']=array_values(array_intersect(array_keys($box['strings']),(array)($q['edited']??[])));
            iluq_box_write($id,$keyname,$old,$box);
        }
        $q['fields']=$box['fields'];$q['redo']=$box['redo'];
    }
    $p=iluq_plan($post,$lang,(array)$q['fields'],!empty($q['redo']));
    $tr=ilt_get_tr($id,$lang);
    $hash=hash('sha256',serialize([$id,$lang,$p,$tr]));
    $version=iluq_box_version($p,$tr,$post);
    if(in_array($op,['open','approve','finish'],true)){
        $stale=$version!==$box['version']||array_diff_key($p['strings'],$box['strings']);
        $applied=$stale&&!array_diff_key($p['strings'],$box['strings'])&&iluq_box_matches($post,$lang,$box,$tr);
        if($op==='finish'){
            if(!$applied)wp_send_json_error('Сохранённый перевод отличается от черновика. Откройте карточку заново.');
            iluq_close_review($id,$lang,$keyname,$old);
        }
        if($op==='open'){
            $box['applied']=$applied;
            $box['stale']=(bool)$stale;
            $box['ignored']=array_keys(array_diff_key($box['strings'],$p['strings']));
            wp_send_json_success($box);
        }
        if($stale)wp_send_json_error('Исходник или опубликованный перевод изменился. Нажмите «Повторить».');
        $q['hash']=$hash;
        $q['op']='save';
    }
    if($op==='stage'||$op==='replace'){
        if($op==='stage'&&$old!==''){
            if(!empty($q['night']))wp_send_json_success(['skip'=>true]);
            wp_send_json_error('Уже есть черновик. Откройте «Проверку».');
        }
        if($op==='stage'&&!empty($q['night'])&&$hash!==($q['hash']??''))wp_send_json_success(['reload'=>true]);
        if($hash!==($q['hash']??'')||!$p['strings'])wp_send_json_error('Материал изменился. Получите его заново.');
        $out=iluq_box_answers($p['strings'],$q['answers']??[]);
        $problem=sanitize_text_field($q['issue']??'');
        foreach($p['strings'] as $k=>$s){
            if($out[$k]===''||iluq_bad_markup($out[$k])||!iluq_complete($s,$out[$k])){
                if(!$problem)$problem='Есть неполные фрагменты. Проверьте выделенные поля.';
                break;
            }
        }
        $data=['state'=>$problem?'error':'ready','issue'=>$problem,'version'=>$version,'title'=>$post->post_title,
        'fields'=>array_values((array)$q['fields']),'redo'=>!empty($q['redo']),'strings'=>$p['strings'],'answers'=>$out,
        'edited'=>array_values(array_intersect(array_keys($out),(array)($q['edited']??[]))),
        'model'=>sanitize_text_field($q['model']??''),'terms'=>array_keys($p['terms'])];
        iluq_box_write($id,$keyname,$old,$data);
    }
    $contextKeys=[];
    foreach(['content','excerpt'] as $field){
        foreach($p['parts'][$field]??[] as $part) if(is_array($part)) $contextKeys[$part[0]]=$field;
    }
    if($op==='read'||$op==='retryRead') wp_send_json_success(['nonce'=>wp_create_nonce('iluq'),'hash'=>$hash,'title'=>$post->post_title,'strings'=>(object)$p['strings'],'contextKeys'=>array_keys($contextKeys),'groups'=>(object)$contextKeys,'terms'=>array_keys($p['terms']),'language'=>$targets[$lang]]);
    if($op==='save'&&!empty($q['trust'])&&$hash!==($q['hash']??''))wp_send_json_success(['reload'=>true]);
    if($q['op']!=='save' || $hash!==($q['hash']??'')) wp_send_json_error('Данные изменились. Сбросьте очередь и перечитайте запись.');
    $out=[];
    foreach($p['strings'] as $key=>$s){
        $v=$q['answers'][$key]??null;
        if(!is_string($v) || trim($v)==='' || strlen($v)>12000 || iluq_bad_markup($v)) wp_send_json_error('Проверьте пустые строки, HTML и шорткоды в переводе.');
        if(!iluq_complete($s,$v))wp_send_json_error('Потеряны части текста или метки. Нажмите «Восстановить фрагменты».');
        $out[$key]=trim($v);
    }
    foreach($p['parts'] as $field=>$parts){
        $value=iluq_render_field($post,$field,$parts,$p['map'],$out);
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
        if(ilt_get_tr($id,$lang)!==$tr) wp_send_json_error('Не удалось подтвердить запись перевода.');
    }
    $entries=[];
    foreach($p['terms'] as $key=>$s) $entries[$key]=['s'=>$s,'t'=>$out[$key],'e'=>in_array($key,(array)($q['edited']??[]),true)];
    if($entries){
        ilt_dict_put($lang,$entries);
        $saved=get_option('ilt_dict_'.$lang,[]);
        foreach($entries as $key=>$entry) if(($saved[$key]['t']??null)!==$entry['t']) wp_send_json_error('Проверьте сохранение словаря.');
    }
    if($op==='approve')iluq_close_review($id,$lang,$keyname,$old);
    wp_send_json_success(true);
});

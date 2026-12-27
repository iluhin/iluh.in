<?php
defined('ABSPATH') || exit;
// One translation run on Kaggle: the browser only prepares the texts, everything after "launch" happens on the server.
// preparing -> queued -> running -> importing -> (queued again while texts remain) -> done | failed | stopped
require_once __DIR__.'/kaggle-api.php';
const ILT_KG_RUN='ilt_kaggle_run';
const ILT_KG_BATCH=600000; // characters of packed jobs in one notebook

function ilt_kg_run(){
    wp_cache_delete(ILT_KG_RUN,'options');
    $run=get_option(ILT_KG_RUN,[]);
    return is_array($run)&&isset($run['state'])?$run:null;
}
function ilt_kg_save($run){
    $run['time']=time();
    update_option(ILT_KG_RUN,$run,false);
    return $run;
}
function ilt_kg_active($run){
    return $run&&in_array($run['state'],['queued','running','importing'],true);
}
function ilt_kg_pack($data){
    return base64_encode(gzencode(wp_json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),9));
}
function ilt_kg_unpack($text){
    $raw=@gzdecode((string)base64_decode((string)$text,true),50000000);
    $data=$raw===false?null:json_decode($raw,true);
    return is_array($data)?$data:null;
}
function ilt_kg_clear($run){
    foreach(array_keys($run['parts']??[]) as $n){delete_option('ilt_kg_in_'.$n);delete_option('ilt_kg_out_'.$n);}
}
/** What the browser may see. */
function ilt_kg_view($run=null){
    $run=$run??ilt_kg_run();$key=ilt_kg_key();
    $view=['user'=>$key['user']??'','run'=>null];
    if($run){
        $view['run']=array_intersect_key($run,array_flip(['id','state','lang','langs','trust','posts','strings','stats','error','note','started','version','retry','round']))+['left'=>ilt_kg_left($run),'more'=>in_array('new',array_column($run['parts'],'state'),true),'age'=>time()-(int)($run['started']??time()),'progress'=>ilt_kg_ahead($run)];
        if($key&&!empty($run['version']))$view['run']['url']='https://www.kaggle.com/code/'.$key['user'].'/'.ILT_KG_SLUG;
    }
    return $view;
}
/** Progress of the current launch with the time left as of now, or null. "later": texts waiting for the next launch. */
function ilt_kg_ahead($run){
    $seen=$run['progress']??null;
    if($run['state']!=='running'||!$seen)return null;
    $later=0;
    foreach($run['parts'] as $part)if($part['state']==='new')$later+=$part['count'];
    $eta=$seen['eta']===null?null:max(0,$seen['eta']-(time()-$seen['at']));
    return ['percent'=>$seen['percent'],'ready'=>$seen['ready'],'eta'=>$eta,'later'=>$later];
}
/** Reads the log once a minute, and at every step during the last minute of the countdown. */
function ilt_kg_look($run,$key){
    $eta=ilt_kg_ahead($run)['eta']??null;
    if(time()<($run['looked']??0)+60&&($eta===null||$eta>60))return $run;
    $seen=ilt_kg_progress($key,$run['version']);
    // The same line again keeps its old time, so the countdown goes on.
    if($seen&&$seen['sec']!==($run['progress']['sec']??-1))$run['progress']=$seen+['at'=>time()];
    return ['looked'=>time()]+$run;
}
function ilt_kg_left($run){
    $left=0;
    foreach($run['parts'] as $part)$left+=max(0,$part['count']-($part['pos']??0));
    return $left;
}

// ---------- browser requests ----------

add_action('wp_ajax_ilukg',function(){
    check_ajax_referer('iluq');
    if(!current_user_can('manage_options')||!ilt_local_ready())wp_send_json_error('Проверьте права и модуль перевода.');
    $q=json_decode(wp_unslash($_POST['data']??''),true);
    try{ilt_kg_handle(is_array($q)?$q:[]);}catch(ILT_Reply $reply){
        if($reply->ok)wp_send_json_success($reply->data);
        wp_send_json_error($reply->data);
    }
});
function ilt_kg_handle($q){
    $op=$q['op']??'';$run=ilt_kg_run();
    if($op==='status'){ilt_kg_tick();ilt_reply(true,ilt_kg_view());}
    if($op==='connect'){
        $user=ilt_kg_connect($q['token']??'');
        if(is_wp_error($user))ilt_reply(false,$user->get_error_message());
        ilt_reply(true,ilt_kg_view()+['quota'=>ilt_kg_quota()]);
    }
    if($op==='check'){
        $key=ilt_kg_key();
        $user=$key?ilt_kg_connect($key['token']):new WP_Error('stop','Сначала сохраните ключ.');
        if(is_wp_error($user))ilt_reply(false,$user->get_error_message());
        ilt_reply(true,ilt_kg_view()+['quota'=>ilt_kg_quota()]);
    }
    if($op==='forget'){
        if(ilt_kg_active($run))ilt_reply(false,'Сначала остановите перевод.');
        delete_option(ILT_KG_KEY);ilt_reply(true,ilt_kg_view());
    }
    if($op==='start')ilt_kg_start($q,$run);
    if($op==='add'||$op==='launch'){
        if(!$run||($q['run']??'')!==$run['id'])ilt_reply(false,'Подготовка прервана. Запустите перевод заново.');
        if($op==='launch'&&ilt_kg_active($run))ilt_reply(true,ilt_kg_view($run)); // a repeated request
        if($run['state']!=='preparing')ilt_reply(false,'Подготовка прервана. Запустите перевод заново.');
        if($op==='add')ilt_kg_add($q,$run);
        if(!$run['parts'])ilt_reply(false,'Нет материалов для перевода.');
        ilt_kg_go($run);
    }
    if($op==='stop'){
        if($run){
            // Wait for a background step, otherwise it would write its own state over this one.
            if(!ilt_kg_lock(25))ilt_reply(false,'Сайт сохраняет переводы. Повторите через минуту.');
            wp_clear_scheduled_hook('ilt_kg_cron');
            $run=ilt_kg_run();ilt_kg_clear($run);
            $run=ilt_kg_save(['state'=>'stopped','parts'=>[],'note'=>'','error'=>'']+$run);
            ilt_kg_unlock();
        }
        ilt_reply(true,ilt_kg_view($run));
    }
    if($op==='retry'){
        if(!$run||$run['state']!=='failed'||!$run['parts'])ilt_reply(false,'Продолжать нечего. Запустите новый перевод.');
        ilt_kg_go($run);
    }
    ilt_reply(false,'Неизвестная операция.');
}
function ilt_kg_go($run){
    // Results that were already downloaded are saved first.
    $got=in_array('got',array_column($run['parts'],'state'),true);
    $run=ilt_kg_save(['state'=>$got?'importing':'queued','tries'=>0,'next'=>0,'error'=>'','note'=>'']+$run);
    ilt_kg_schedule();
    ilt_reply(true,ilt_kg_view($run));
}
function ilt_kg_start($q,$run){
    if(!ilt_kg_key())ilt_reply(false,'Сначала подключите Kaggle.');
    if(ilt_kg_active($run))ilt_reply(false,'Перевод уже идёт. Дождитесь окончания или остановите его.');
    if($run&&$run['state']==='preparing'&&$run['owner']!==get_current_user_id()&&time()-$run['time']<120)ilt_reply(false,'Другой администратор готовит перевод.');
    $type=$q['type']??'';$langs=array_values(array_unique(array_filter((array)($q['langs']??[]),'is_string')));$redo=!empty($q['redo']);
    $trust=!empty($q['trust']);
    $fields=array_values(array_intersect(['title','content','excerpt','tags','cats','bundle'],(array)($q['fields']??[])));
    if(!is_string($type)||($type!=='__all'&&!in_array($type,ilt_post_types(),true))||!$langs||array_diff($langs,array_keys(ilt_targets()+ilt_language_catalog()))||in_array(ilt_source(),$langs,true)||!$fields)ilt_reply(false,'Проверьте тип и язык.');
    if($trust&&array_diff($langs,array_keys(ilt_targets())))ilt_reply(false,'Для публикации включите показ языка или выберите «Проверка».');
    if(!in_array($q['model']??'',['Hy-MT3-7B','Hy-MT2-7B','Hy-MT2-1.8B'],true))ilt_reply(false,'Для Kaggle выберите профиль Hy-MT в настройках.');
    $sampling=[];
    foreach(['temperature','top_p','top_k','repeat_penalty'] as $name){
        if(!is_numeric($q['sampling'][$name]??null))ilt_reply(false,'Нет настроек модели.');
        $sampling[$name]=$q['sampling'][$name]+0;
    }
    $retry=null;
    if(isset($q['retry'])){
        // One draft from the review screen. Its revision guards the edits made while Kaggle works.
        if(!is_int($q['retry']['id']??null)||!is_string($q['retry']['rev']??null)||count($langs)!==1||$type==='__all'||$trust)ilt_reply(false,'Неверный черновик.');
        if($run&&empty($run['retry'])&&$run['state']==='failed'&&$run['parts'])ilt_reply(false,'На Kaggle не закончен другой перевод. Откройте «Перевод» и нажмите «Продолжить».');
        if($run&&empty($run['retry'])&&$run['state']==='preparing'&&time()-$run['time']<120)ilt_reply(false,'Сейчас готовится другой перевод для Kaggle.');
        $retry=['id'=>$q['retry']['id'],'rev'=>$q['retry']['rev'],'type'=>$type,'lang'=>$langs[0]];
        $draft=ilt_local_call(['op'=>'retryRead','fields'=>$fields]+$retry);
        if(!$draft->ok)ilt_reply(false,$draft->data);
    }
    if($run)ilt_kg_clear($run);
    $run=ilt_kg_save(['retry'=>$retry,

        'id'=>$langs[0].'-'.time().'-'.wp_generate_password(6,false),'state'=>'preparing','owner'=>get_current_user_id(),
        'type'=>$type,'lang'=>$langs[0],'langs'=>$langs,'fields'=>$fields,'redo'=>$redo,'trust'=>$trust,'model'=>$q['model'],
        'sampling'=>$sampling,'parts'=>[],'posts'=>0,'strings'=>0,
        'stats'=>['saved'=>0,'review'=>0,'skipped'=>0,'changed'=>0,'failed'=>0],
        'round'=>0,'version'=>0,'tries'=>0,'next'=>0,'error'=>'','note'=>'','started'=>time(),
    ]);
    ilt_reply(true,ilt_kg_view($run));
}
/** One portion of texts. The number makes a repeated request harmless. */
function ilt_kg_add($q,$run){
    $n=$q['n']??null;$ui=($q['kind']??'')==='ui';
    if(isset($q['gz']))$q['posts']=ilt_kg_unpack($q['gz']);
    if(!is_int($n)||$n<0||$n>count($run['parts'])||!is_array($q['posts']??null)||!$q['posts'])ilt_reply(false,'Неверная часть задания.');
    if($n<count($run['parts']))ilt_reply(true,['n'=>$n]);
    $lang=$q['lang']??'';
    if(!in_array($lang,$run['langs'],true))ilt_reply(false,'Неверная часть задания.');
    foreach($q['posts'] as $post){
        if(!is_int($post['id']??null)||empty($post['items'])||!is_array($post['items']))ilt_reply(false,'Неверная часть задания.');
        foreach($post['items'] as $item)if(!is_string($item['s']??null)||!is_array($item['messages']??null)||!is_int($item['max_tokens']??null))ilt_reply(false,'Неверная часть задания.');
    }
    $run['parts'][$n]=ilt_kg_put($run,$n,['ui'=>$ui,'lang'=>$lang,'target'=>sanitize_text_field($q['target']??'')],$q['posts']);
    $run[$ui?'strings':'posts']+=count($q['posts']);
    ilt_kg_save($run);
    ilt_reply(true,['n'=>$n]);
}
/** Stores a part as a complete job file for the notebook. */
function ilt_kg_put($run,$n,$part,$posts,$dry=0){
    $ui=$part['ui'];$lang=$part['lang'];$target=$part['target'];
    $packed=ilt_kg_pack(['v'=>1,'id'=>$run['id'].'-'.$n,'type'=>$ui?'ui':$run['type'],'lang'=>$lang,'fields'=>$ui?[]:$run['fields'],'redo'=>$run['redo'],'model'=>$run['model'],'target'=>$target,'sampling'=>$run['sampling'],'posts'=>array_values($posts)]);
    update_option('ilt_kg_in_'.$n,$packed,false);
    if(get_option('ilt_kg_in_'.$n)!==$packed)ilt_reply(false,'Не удалось сохранить задание в базе сайта.');
    return ['ui'=>$ui,'lang'=>$lang,'target'=>$target,'count'=>count($posts),'size'=>strlen($packed),'state'=>'new','pos'=>0,'dry'=>$dry];
}

// ---------- background work ----------

function ilt_kg_lock($wait=0){
    global $wpdb;
    return (string)$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s,%d)',substr(md5(DB_NAME.$wpdb->prefix),0,20).'_ilt_kg',$wait))==='1';
}
function ilt_kg_unlock(){
    global $wpdb;
    $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)',substr(md5(DB_NAME.$wpdb->prefix),0,20).'_ilt_kg'));
}
function ilt_kg_schedule(){
    if(!wp_next_scheduled('ilt_kg_cron'))wp_schedule_single_event(time()+60,'ilt_kg_cron');
}
add_action('ilt_kg_cron','ilt_kg_cron');
/** Saves a whole launch and sends the next one in a single visit: at night WP-Cron may come only every 15 minutes. */
function ilt_kg_cron(){
    $until=time()+100;
    do{
        // Read everything afresh: an administrator may have edited a translation since the last step.
        if(function_exists('wp_cache_flush_runtime'))wp_cache_flush_runtime();
        unset($GLOBALS['ilt_dicts']);
        $worked=ilt_kg_tick();$run=ilt_kg_run();
        $limit=(int)ini_get('max_execution_time'); // the step asks for 180 seconds, a host may refuse
    }while($worked&&($limit===0||$limit>=180)&&time()<$until&&in_array($run['state']??'',['importing','queued'],true)&&time()>=$run['next']);
}
/** One short step, true when it was made. Called by WP-Cron and by an open translation page; safe to call at any time. */
function ilt_kg_tick(){
    if(!ilt_kg_active(ilt_kg_run()))return false;
    if(!ilt_kg_lock()){ilt_kg_schedule();return false;} // WP-Cron has already removed its event
    $visitor=get_current_user_id();
    try{
        $run=ilt_kg_run(); // may have changed before the lock
        if(!ilt_kg_active($run))return false;
        ilt_kg_schedule(); // first, so a crash below does not end the run
        if(function_exists('set_time_limit'))@set_time_limit(180);
        wp_set_current_user($run['owner']);
        $key=ilt_kg_key();
        if(!$key||!current_user_can('manage_options'))$run=ilt_kg_fail($run,'Нет ключа Kaggle или прав у администратора, который запустил перевод.');
        elseif(time()>=$run['next']){
            if($run['state']==='queued')$run=ilt_kg_send($run,$key);
            elseif($run['state']==='running')$run=ilt_kg_watch($run,$key);
            if($run['state']==='importing')$run=ilt_kg_import($run);
        }
        ilt_kg_save($run);
        if(!ilt_kg_active($run))wp_clear_scheduled_hook('ilt_kg_cron');
    }catch(ILT_Reply $reply){
        ilt_kg_save(ilt_kg_fail(ilt_kg_run(),is_string($reply->data)?$reply->data:'Ошибка сохранения.'));
    }finally{
        wp_set_current_user($visitor);
        ilt_kg_unlock();
    }
    return true;
}
function ilt_kg_fail($run,$message){
    // Everything that was not imported can be sent again by "Продолжить".
    foreach($run['parts'] as &$part)if($part['state']==='sent')$part['state']='new';
    unset($part);
    return ['state'=>'failed','error'=>trim($message),'note'=>'','batch'=>'']+$run;
}
/** A temporary error waits longer each time; a lasting one ends the run. */
function ilt_kg_error($run,$error){
    if($error->get_error_code()==='retry'&&$run['tries']<8){
        return ['tries'=>$run['tries']+1,'next'=>time()+min(600,20*2**$run['tries']),'note'=>$error->get_error_message().' Повторю сам.']+$run;
    }
    return ilt_kg_fail($run,$error->get_error_message());
}
function ilt_kg_names($run,$what){
    $names=[];
    foreach($run['parts'] as $n=>$part)if($part['state']==='sent')$names[$n]='kaggle-'.$what.'-'.$n.'.json';
    return $names;
}
function ilt_kg_send($run,$key){
    if(empty($run['batch'])){
        $size=0;
        foreach($run['parts'] as &$part){
            if($part['state']!=='new')continue;
            if($size&&$size+$part['size']>($run['limit']??ILT_KG_BATCH))break;
            $part['state']='sent';$size+=$part['size'];
        }
        unset($part);
        if(!$size)return ilt_kg_finish($run);
        $run=['batch'=>$run['id'].'-r'.(++$run['round']),'tries'=>0]+$run;
        ilt_kg_save($run);
    }else{
        // The previous attempt was cut short. Do not start the same work twice.
        $version=ilt_kg_started($key,$run['batch']);
        if(is_wp_error($version))return ilt_kg_error($run,$version);
        if($version)return ['state'=>'running','progress'=>null,'looked'=>0,'version'=>$version,'tries'=>0,'next'=>time()+20,'note'=>'']+$run;
    }
    $files=[];
    foreach(ilt_kg_names($run,'job') as $n=>$name)$files[$name]=get_option('ilt_kg_in_'.$n);
    $version=ilt_kg_push($key,ilt_kg_notebook($files,$run['batch']));
    if(is_wp_error($version)&&$version->get_error_code()==='large'&&count($files)>1){
        foreach($run['parts'] as &$part)if($part['state']==='sent')$part['state']='new';
        unset($part);
        return ['batch'=>'','limit'=>(int)(($run['limit']??ILT_KG_BATCH)/2)]+$run;
    }
    if(is_wp_error($version))return ilt_kg_error($run,$version);
    return ['state'=>'running','progress'=>null,'looked'=>0,'version'=>$version,'tries'=>0,'next'=>time()+20,'note'=>'']+$run;
}
function ilt_kg_watch($run,$key){
    $status=ilt_kg_status($key,$run['version']);
    if(is_wp_error($status))return ilt_kg_error($run,$status);
    if($status[0]==='run')$run=ilt_kg_look($run,$key);
    if($status[0]==='wait'||$status[0]==='run')return ['tries'=>0,'next'=>time()+20,'note'=>$status[0]==='wait'?'Ждёт свободную видеокарту.':'']+$run;
    $names=ilt_kg_names($run,'result');
    $files=ilt_kg_output($key,$run['version'],array_values($names));
    if(is_wp_error($files))return ilt_kg_error($run,$files);
    $empty=true;
    foreach($names as $n=>$name){
        $result=json_decode($files[$name]??'',true);
        // A partial result also counts: the notebook saves finished posts as it goes.
        $ours=is_array($result)&&($result['id']??'')===$run['id'].'-'.$n&&is_array($result['posts']??null);
        update_option('ilt_kg_out_'.$n,ilt_kg_pack($ours?$result['posts']:[]),false);
        if($ours&&$result['posts'])$empty=false;
        $run['parts'][$n]['state']='got';$run['parts'][$n]['pos']=0;
    }
    return ['state'=>'importing','batch'=>'','tries'=>0,'next'=>0,'note'=>'','halt'=>$status[0]==='error'?$status[1]:'','empty'=>$empty]+$run;
}
function ilt_kg_import($run){
    $until=time()+20;
    foreach($run['parts'] as $n=>$part){
        if($part['state']!=='got')continue;
        $part+=['lang'=>$run['lang'],'target'=>$run['target']??'']; // a run started by 1.8.0
        $job=ilt_kg_unpack(get_option('ilt_kg_in_'.$n));$ready=ilt_kg_unpack(get_option('ilt_kg_out_'.$n));
        if($job===null||$ready===null)return ilt_kg_fail($run,'Повреждены данные задания в базе. Запустите перевод заново.');
        $ready=array_column($ready,'items','id');
        if($part['ui']){
            $pairs=[];
            foreach($job['posts'] as $row)if(is_string($ready[$row['id']]['t']['t']??null))$pairs[$row['items']['t']['s']]=$ready[$row['id']]['t']['t'];
            foreach(ilt_kg_store_strings($part['lang'],$run['trust'],$pairs,$run['redo']&&$run['trust']) as $what=>$count)$run['stats'][$what]=($run['stats'][$what]??0)+$count;
        }else for($pos=$part['pos'];$pos<count($job['posts']);){
            $row=$job['posts'][$pos];
            if(isset($ready[$row['id']])){
                // Saved before the work: a post that crashes PHP is not retried forever.
                $crashed=($run['at']??'')===$n.'/'.$pos;
                $run['at']=$n.'/'.$pos;if(!$crashed)ilt_kg_save($run);
                $run['stats'][$crashed?'failed':ilt_kg_store_post(['lang'=>$part['lang']]+$run,$row,$ready[$row['id']])]++;
            }
            $run['parts'][$n]['pos']=++$pos;$run['at']='';
            ilt_kg_save($run);
            if(time()>=$until&&$pos<count($job['posts']))return $run;
        }
        // Whatever Kaggle did not finish goes into the next launch.
        $rest=array_filter($job['posts'],function($row)use($ready){return !isset($ready[$row['id']]);});
        $dry=count($rest)===count($job['posts'])?$part['dry']+(empty($run['halt'])&&!empty($run['empty'])?1:0):0; // time may have run out before this part
        if($rest&&$dry<2)$run['parts'][$n]=ilt_kg_put($run,$n,$part,$rest,$dry);
        else{
            $run['stats']['failed']+=count($rest);
            $run['parts'][$n]=['state'=>'done','pos'=>$part['count']]+$part;
            delete_option('ilt_kg_in_'.$n);
        }
        ilt_kg_save($run);
        delete_option('ilt_kg_out_'.$n); // last: until then this part can be replayed
        if(time()>=$until)return $run;
    }
    if(!empty($run['halt']))return ilt_kg_fail(['halt'=>'']+$run,$run['halt']);
    foreach($run['parts'] as $part)if($part['state']==='new')return ['state'=>'queued']+$run;
    return ilt_kg_finish($run);
}
function ilt_kg_finish($run){
    ilt_kg_clear($run);
    return ['state'=>'done','parts'=>[],'note'=>'','error'=>'']+$run;
}

// ---------- saving, by the same rules as the browser import ----------

/** Model answer without its reasoning; empty when it holds markup. */
function ilt_kg_clean($text){
    $text=trim(preg_replace('~^\s*<think>.*?</think>~is','',(string)$text)??'');
    $text=preg_replace(['/&(?:lt|#0*60|#x0*3c);(?=\s*=?\s*[+\-−]?[0-9])/iu','/&(?:gt|#0*62|#x0*3e);(?=\s*=?\s*[+\-−]?[0-9])/iu'],['<','>'],$text)??'';
    return $text===''||ilt_local_bad_markup($text)?'':$text;
}
/** Reason to send the answer for review, or ''. */
function ilt_kg_doubt($source,$text,$lang){
    if($text===''||!ilt_local_complete($source,$text))return 'Проверьте неполные фрагменты.';
    if(strlen($text)>12000)return 'Слишком длинный ответ модели.';
    if(ilt_has_source_letters($source)&&$text===trim($source))return 'Ответ совпадает с оригиналом.';
    return ilt_local_leftover($text,$lang)?'В переводе остались русские слова.':'';
}
/** saved | review | skipped | changed | failed */
function ilt_kg_store_post($run,$row,$ready){
    if(!empty($run['retry']))return ilt_kg_store_retry($run,$row,$ready);
    $base=['type'=>$run['type'],'lang'=>$run['lang'],'fields'=>$run['fields'],'redo'=>$run['redo'],'id'=>$row['id'],'night'=>true,'trust'=>$run['trust']];
    for($try=0;$try<2;$try++){
        $job=ilt_local_call(['op'=>'read']+$base);
        if(!$job->ok)return 'failed';
        $strings=(array)($job->data['strings']??[]);
        if(!$strings)return 'skipped'; // already translated, waiting for review or gone
        $answers=[];$issue=empty($job->data['manual'])?'':'Исходник изменился после ручной правки. Сравните перевод.';
        foreach($strings as $k=>$source){
            if(($row['items'][$k]['s']??null)!==$source||!is_string($ready[$k]['t']??null))return 'changed';
            $answers[$k]=ilt_kg_clean($ready[$k]['t']);
            if(strlen($answers[$k])>24000)$answers[$k]='';
            $issue=$issue?:ilt_kg_doubt($source,$answers[$k],$run['lang']);
        }
        $op=$run['trust']&&!$issue?'save':'stage';
        $reply=ilt_local_call(['op'=>$op,'hash'=>$job->data['hash'],'answers'=>$answers,'edited'=>[],'issue'=>$issue,'model'=>$run['model'].' · Kaggle']+$base);
        if($reply->ok&&!empty($reply->data['reload']))continue;
        if($reply->ok&&!empty($reply->data['skip']))return 'skipped';
        return !$reply->ok?'failed':($op==='save'?'saved':'review');
    }
    return 'changed';
}
/** Replaces the draft that was sent for a second translation. An incomplete answer leaves the draft as it was. */
function ilt_kg_store_retry($run,$row,$ready){
    $base=['fields'=>$run['fields'],'id'=>$row['id']]+$run['retry'];
    $job=ilt_local_call(['op'=>'retryRead']+$base);
    if(!$job->ok)return 'changed'; // approved, edited or gone meanwhile
    $answers=[];$issue='';
    foreach((array)$job->data['strings'] as $k=>$source){
        if(($row['items'][$k]['s']??null)!==$source||!is_string($ready[$k]['t']??null))return 'changed';
        $answers[$k]=ilt_kg_clean($ready[$k]['t']);
        if($answers[$k]===''||strlen($answers[$k])>12000||!ilt_local_complete($source,$answers[$k]))return 'failed';
        $issue=$issue?:ilt_kg_doubt($source,$answers[$k],$run['retry']['lang']);
    }
    $reply=ilt_local_call(['op'=>'replace','hash'=>$job->data['hash'],'answers'=>$answers,'issue'=>$issue,'model'=>$run['model'].' · Kaggle']+$base);
    return $reply->ok?'review':'changed';
}
/** The whole portion in one write: thousands of separate option updates would take many minutes. */
function ilt_kg_store_strings($lang,$trust,$pairs,$again=false){
    // Read fresh copies: an administrator may have edited them since this step began.
    unset($GLOBALS['ilt_dicts'][$lang]);
    foreach(['ilt_dict_','iluq_ui_drafts_'] as $name)wp_cache_delete($name.$lang,'options');
    $dict=ilt_dict($lang);$option='iluq_ui_drafts_'.$lang;$drafts=(array)get_option($option,[]);
    $entries=[];$held=[];$stats=['saved'=>0,'review'=>0,'skipped'=>0,'kept'=>0];
    foreach($pairs as $source=>$text){
        $source=(string)$source;$k=md5($source);
        $done=($dict[$k]['t']??'')!=='';
        if(!empty($dict[$k]['e'])||($done&&!$again)||isset($drafts[$k])||!ilt_has_source_letters($source)||strlen($source)>6000||preg_match('/[<>\x00]/',$source)){$stats['skipped']++;continue;}
        $text=ilt_kg_clean($text);$issue=ilt_kg_doubt($source,$text,$lang);
        if($done&&$issue){$stats['kept']++;continue;} // the old translation is better than a doubtful one
        if($trust&&!$issue)$entries[$k]=['s'=>$source,'t'=>$text,'e'=>false];
        else $held[$k]=['v'=>strlen($text)>12000?'':$text,'rev'=>wp_generate_uuid4(),'issue'=>$issue];
    }
    if($entries){
        ilt_dict_put($lang,$entries);
        $saved=get_option('ilt_dict_'.$lang,[]);
        foreach($entries as $k=>$entry)if(empty($saved[$k]['e'])&&($saved[$k]['t']??null)!==$entry['t'])ilt_reply(false,'Не удалось сохранить словарь.');
    }
    if($held){
        update_option($option,$drafts+$held,false);
        if(array_diff_key($held,(array)get_option($option,[])))ilt_reply(false,'Не удалось сохранить черновики строк.');
    }
    return ['saved'=>count($entries),'review'=>count($held)]+$stats;
}

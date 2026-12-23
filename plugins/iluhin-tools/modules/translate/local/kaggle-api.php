<?php
defined('ABSPATH') || exit;
// Talks to the official Kaggle API (api.kaggle.com). The token is stored on the site and never sent back to the browser.
const ILT_KG_KEY='ilt_kaggle_key';
const ILT_KG_TITLE='Iluhin Tools Auto Translate';
const ILT_KG_SLUG='iluhin-tools-auto-translate'; // Kaggle derives the slug from the title

function ilt_kg_key(){
    $key=get_option(ILT_KG_KEY,[]);
    return is_array($key)&&!empty($key['token'])&&!empty($key['user'])?$key:null;
}
/** Decoded answer, or WP_Error: code "retry" may pass by itself, "stop" needs the owner. */
function ilt_kg_api($method,$body,$token,$timeout=30){
    $answer=wp_remote_post('https://api.kaggle.com/v1/'.$method,[
        'timeout'=>$timeout,'redirection'=>0,'user-agent'=>'iluhin-tools',
        'headers'=>['Authorization'=>'Bearer '.$token,'Content-Type'=>'application/json'],
        'body'=>wp_json_encode((object)$body),
    ]);
    if(is_wp_error($answer))return new WP_Error('retry','Хостинг не смог связаться с Kaggle. '.$answer->get_error_message());
    $code=(int)wp_remote_retrieve_response_code($answer);
    $data=json_decode(wp_remote_retrieve_body($answer),true);
    if($code>=200&&$code<300&&is_array($data))return $data;
    $detail=is_array($data)?($data['error']['message']??$data['message']??''):'';
    $detail=is_string($detail)?sanitize_text_field(mb_substr($detail,0,300)):'';
    if($code===401)return new WP_Error('stop','Kaggle не принял ключ. Создайте новый и сохраните его здесь.');
    if($code===403)return new WP_Error('stop','Kaggle отказал в доступе. Проверьте, что телефон в аккаунте подтверждён. '.$detail);
    if($code===404)return new WP_Error('missing','Kaggle не нашёл блокнот. '.$detail);
    if($code===413||($code===400&&preg_match('/too (?:large|long|big)|exceed|size/i',$detail)))return new WP_Error('large','Kaggle не принял задание такого размера. '.$detail);
    return new WP_Error($code===429||$code>=500||$code<300?'retry':'stop','Kaggle ответил ошибкой '.$code.'. '.$detail);
}
function ilt_kg_connect($token){
    $token=trim((string)$token);
    if(!preg_match('/^KGAT_[A-Za-z0-9_\-]{8,200}$/',$token))return new WP_Error('stop','Нужен ключ, который начинается с KGAT_.');
    $who=ilt_kg_api('security.OAuthService/IntrospectToken',['token'=>$token],$token);
    if(is_wp_error($who))return $who;
    if(empty($who['active'])||!preg_match('/^[\w\-]+$/',$who['username']??''))return new WP_Error('stop','Ключ не действует. Создайте новый.');
    update_option(ILT_KG_KEY,['token'=>$token,'user'=>$who['username']],false);
    return $who['username'];
}
/** Hours of GPU left this week, or null when Kaggle does not say. */
function ilt_kg_quota(){
    $key=ilt_kg_key();
    $data=$key?ilt_kg_api('kernels.KernelsApiService/GetAcceleratorQuotaStatistics',[],$key['token'],15):null;
    if(!is_array($data)||!preg_match('/^(\d+)/',(string)($data['gpuQuota']['totalTimeAllowed']??''),$all))return null;
    return round(max(0,$all[1]-(float)($data['gpuQuota']['timeUsed']??0))/3600,1);
}
/** The plugin's own notebook with the job files packed inside, so no dataset is needed. $mark names this batch. */
function ilt_kg_notebook($files,$mark){
    // Decoded as objects: empty {} must not turn into [].
    $book=json_decode(file_get_contents(__DIR__.'/iluhin-translate-kaggle.ipynb'));
    foreach($book->cells as $cell)$cell->source=implode('',(array)$cell->source);
    $code="# $mark\nimport base64\nimport gzip\n\nINPUT = Path(\"/tmp/iluhin-job\")\nINPUT.mkdir(exist_ok=True)\n";
    foreach($files as $name=>$packed)$code.='(INPUT / "'.$name.'").write_bytes(gzip.decompress(base64.b64decode("'.$packed."\")))\n";
    $cell=(object)['cell_type'=>'code','execution_count'=>null,'metadata'=>(object)[],'outputs'=>[],'source'=>$code];
    array_splice($book->cells,3,0,[$cell]); // after the helpers, before the model
    return wp_json_encode($book);
}
/** Version number of the started run. */
function ilt_kg_push($key,$text){
    $answer=ilt_kg_api('kernels.KernelsApiService/SaveKernel',[
        'slug'=>$key['user'].'/'.ILT_KG_SLUG,'newTitle'=>ILT_KG_TITLE,'text'=>$text,
        'language'=>'python','kernelType'=>'notebook','isPrivate'=>true,'enableGpu'=>true,'enableInternet'=>true,
        'machineShape'=>'NvidiaTeslaT4','kernelExecutionType'=>'SAVE_AND_RUN_ALL',
    ],$key['token'],90);
    if(is_wp_error($answer))return $answer;
    if(!empty($answer['error'])&&preg_match('/too (?:large|long|big)|exceed.*size/i',(string)$answer['error']))return new WP_Error('large','Kaggle не принял задание такого размера.');
    if(!empty($answer['error']))return new WP_Error('stop','Kaggle не запустил перевод. '.sanitize_text_field(mb_substr((string)$answer['error'],0,300)));
    $version=(int)($answer['versionNumber']??0);
    return $version?:new WP_Error('retry','Kaggle не сообщил номер запуска.');
}
/** After a lost answer: the version that already holds this batch, or 0. */
function ilt_kg_started($key,$mark){
    $answer=ilt_kg_api('kernels.KernelsApiService/GetKernel',['userName'=>$key['user'],'kernelSlug'=>ILT_KG_SLUG],$key['token']);
    if(is_wp_error($answer))return $answer->get_error_code()==='retry'?$answer:0; // before the first launch there is no notebook
    return strpos((string)($answer['blob']['source']??''),$mark)!==false?(int)($answer['metadata']['currentVersionNumber']??0):0;
}
/** wait | run | done | error, plus the reason. */
function ilt_kg_status($key,$version){
    $answer=ilt_kg_api('kernels.KernelsApiService/GetKernelSessionStatus',['userName'=>$key['user'],'kernelSlug'=>ILT_KG_SLUG,'versionLabel'=>'v'.$version],$key['token']);
    if(is_wp_error($answer))return $answer;
    $status=strtoupper((string)($answer['status']??'QUEUED'));
    $why=sanitize_text_field(mb_substr((string)($answer['failureMessage']??''),0,300));
    if(strpos($status,'COMPLETE')!==false)return ['done',''];
    if(strpos($status,'CANCEL')!==false)return ['error','Запуск остановлен на Kaggle.'];
    if(strpos($status,'ERROR')!==false)return ['error',$why?:'Блокнот на Kaggle завершился с ошибкой.'];
    return [strpos($status,'RUNNING')!==false?'run':'wait',''];
}
/** Last progress line of a running notebook, or null. The log is a stream that stays open, so it is cut off by the timeout. */
function ilt_kg_progress($key,$version){
    require_once ABSPATH.'wp-admin/includes/file.php';
    $file=wp_tempnam('ilt-kaggle');
    if(!$file)return null;
    // On a timeout WordPress returns an error, but the lines received so far are already in the file.
    wp_remote_get('https://api.kaggle.com/v1/kernels/logs/stream/'.$key['user'].'/'.ILT_KG_SLUG.'?versionLabel=v'.(int)$version,[
        'timeout'=>8,'redirection'=>0,'user-agent'=>'iluhin-tools','stream'=>true,'filename'=>$file,
        'headers'=>['Authorization'=>'Bearer '.$key['token'],'Accept'=>'text/event-stream, */*'],
    ]);
    $log=(string)file_get_contents($file);
    wp_delete_file($file);
    return ilt_kg_progress_parse($log);
}
function ilt_kg_progress_parse($log){
    if(!preg_match_all('~iluhin-progress percent=(\d{1,3}) posts=(\d{1,7})/(\d{1,7}) eta=(-?\d{1,6}) sec=(\d{1,6});~',$log,$all,PREG_SET_ORDER))return null;
    $last=array_map('intval',array_slice(end($all),1));
    return ['percent'=>min(100,$last[0]),'ready'=>min($last[1],$last[2]),'eta'=>$last[3]<0?null:$last[3],'sec'=>$last[4]];
}
/** file name => raw content for the wanted output files. */
function ilt_kg_output($key,$version,$names){
    $out=[];$page='';
    do{
        $answer=ilt_kg_api('kernels.KernelsApiService/ListKernelSessionOutput',['userName'=>$key['user'],'kernelSlug'=>ILT_KG_SLUG,'versionLabel'=>'v'.$version,'pageSize'=>100]+($page!==''?['pageToken'=>$page]:[]),$key['token'],60);
        if(is_wp_error($answer))return $answer;
        foreach($answer['files']??[] as $file){
            $name=basename((string)($file['fileName']??''));$url=(string)($file['url']??'');
            if(!in_array($name,$names,true)||strpos($url,'https://')!==0)continue;
            // A signed address: the token must not travel there.
            $got=wp_safe_remote_get($url,['timeout'=>90,'user-agent'=>'iluhin-tools']);
            if(is_wp_error($got)||(int)wp_remote_retrieve_response_code($got)!==200)return new WP_Error('retry','Не удалось скачать результат с Kaggle.');
            $out[$name]=wp_remote_retrieve_body($got);
        }
        $page=(string)($answer['nextPageToken']??'');
    }while($page!==''&&count($out)<count($names));
    return $out;
}

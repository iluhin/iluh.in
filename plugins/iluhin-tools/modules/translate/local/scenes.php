<?php
defined('ABSPATH') || exit;

function ilt_local_scene_copy(){
    return [
        'labels'=>[
            'Проект'=>'Projekt','Часы'=>'Stunden','Вёрстка'=>'Layout','Интеграции'=>'Integration',
            'Тесты'=>'Tests','Запуск'=>'Start','Итого'=>'Gesamt','Обновить'=>'Aktualisieren','Начать'=>'Starten'
        ],
        'notes'=>[
            'Илья, спасибо! Теперь я сам меняю фото и тексты на сайте. Всё оказалось просто!'=>"Danke, Ilja!\nJetzt ändere ich Bilder\nund Texte selbst.\nDas ist ganz einfach!",
            'Илья, у нас заказ! Клиент нашёл сайт и уже через пять минут записался на завтра.'=>"Ilja, ein Auftrag!\nEin Kunde fand die Seite\nund buchte fünf Minuten\nspäter für morgen.",
            'Спасибо за терпение! Вы даже записали видео о том, как добавлять товары. Очень удобно!'=>"Danke für Ihre Geduld!\nIhr Video zeigt mir, wie\nich Produkte hinzufüge.\nSehr praktisch!",
            'Илья, всё работает! Теперь заявки приходят прямо в телефон. Почту можно не трогать.'=>"Ilja, alles klappt!\nAnfragen kommen jetzt\ndirekt aufs Handy. Kein\nBlick ins Postfach nötig."
        ]
    ];
}
add_action('wp_enqueue_scripts',function(){
    if(!function_exists('ilt_is_translated')||!ilt_is_translated()||!function_exists('ilt_dict'))return;
    $lang=ilt_lang();
    if(in_array($lang,['ru','en'],true))return;
    $dict=ilt_dict($lang);$out=['lang'=>$lang];
    foreach(ilt_local_scene_copy() as $group=>$items){
        foreach($items as $source=>$de){
            $entry=$dict[md5($source)]['t']??'';
            $out[$group][]=$entry!==''&&$entry!==$source?$entry:($lang==='de'?$de:'');
        }
    }
    wp_enqueue_script('iluq-scenes',plugins_url('scenes.js',__FILE__),[],ILT_VERSION,true);
    wp_localize_script('iluq-scenes','iluqScenes',$out);
},30);

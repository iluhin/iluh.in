<?php
defined('ABSPATH') || exit;

// Prefer paragraphs. The target is soft: never cut an oversized sentence to fit.
function ilt_local_chunks($text,$limit=850){
    if(strlen($text)<=$limit)return [$text];
    $rx='~[.!?…]+[»”"’)\]]*\s+(?=(?:⟦\d+⟧\s*)*[«„“"(\x{2014}\x{2013}\s]*[\p{Lu}\d])~u';
    preg_match_all($rx,$text,$hits,PREG_OFFSET_CAPTURE);
    $prev=0; $group=''; $size=0; $result=[];
    $hits[0][]=['',strlen($text)];
    foreach($hits[0] as list($sep,$at)){
        $end=$at+strlen($sep);
        $sentence=substr($text,$prev,$end-$prev);
        if($sep!=='' && preg_match('~(?:^|[^\p{L}])(?:\p{Lu}|[а-яё]|гг|ул|стр|рис|см|им|проф|акад|пер|руб|тыс|млн|тд|тп|др|пр|напр|тел|ред|обл|пос|ст|моск|англ|рус|ср|мин|ок|зам|доц)\.\s*$~u',$sentence))continue;
        if($sep!=='' && preg_match('~(?:^|[^\p{L}])(?:[Тт]\.\s*[едеакп]|[Ии]\s+т\.\s*[дп]|[А-ЯЁA-Z]\.[А-ЯЁA-Z])\.\s*$~u',$sentence))continue;
        $prev=$end;
        $len=preg_match_all('/./us',$sentence);
        if($size && $size+$len>$limit){$result[]=$group;$size=0;$group='';}
        $group.=$sentence;$size+=$len;
    }
    if($group!=='')$result[]=$group;
    return $result;
}
function ilt_local_marks($s){
    preg_match_all('/⟦[0-9]+⟧/u',$s,$m);
    return $m[0];
}
function ilt_local_field_plan(&$plan,$field,$value){
    $rx=<<<'RX'
~(<!--.*?-->|<pre\b[^>]*>.*?</pre\s*>|<code\b[^>]*>.*?</code\s*>|<style\b[^>]*>.*?</style\s*>|<textarea\b[^>]*>.*?</textarea\s*>|<script\b[^>]*>.*?</script\s*>|<svg\b[^>]*>.*?</svg\s*>|<(?:[^<>"']|"[^"]*"|'[^']*')+>|\[[^\]\r\n]*\]|https?://[^\s<>\[\]]+|⟦\d+⟧|(?:\r\n|\r(?!\n)|\n)(?:[ \t]*(?:\r\n|\r|\n))+|\r\n|[\r\n])~isu
RX;
    $pieces=preg_split($rx,$value,-1,PREG_SPLIT_DELIM_CAPTURE);
    if(!is_array($pieces))ilt_reply(false,'Не удалось разобрать разметку.');
    $parts=[];$buf='';$map=[];$seq=0;
    $flush=function()use(&$parts,&$buf,&$map,&$plan,$field,&$seq){
        if($buf==='')return;
        // Leave leading and trailing markup out of the model's response.
        if(!preg_match('/^((?:\s|⟦\d+⟧)*)(.*?)((?:\s|⟦\d+⟧)*)$/us',$buf,$m))ilt_reply(false,'Ошибка разбора абзаца.');
        $parts[]=strtr($m[1],$map);
        foreach(ilt_local_chunks($m[2]) as $chunk){
            if(!ilt_has_source_letters($chunk)){$parts[]=strtr($chunk,$map);continue;}
            preg_match('/^(\s*)(.*?)(\s*)$/us',$chunk,$v);
            $key=md5($field.'|'.(++$seq).'|'.$v[2]);
            $plan['strings'][$key]=$v[2];
            $marks=ilt_local_marks($v[2]);
            if($marks)$plan['map'][$key]=array_intersect_key($map,array_flip($marks));
            $parts[]=$v[1];$parts[]=[$key];$parts[]=$v[3];
        }
        $parts[]=strtr($m[3],$map);$buf='';$map=[];
    };
    foreach($pieces as $i=>$piece){
        if(!($i%2)){$buf.=$piece;continue;}
        if(preg_match('~^(?:</?(?:p|div|section|h[1-6]|li|[ou]l|table|tbody|thead|tfoot|td|th|tr|caption|article|header|footer|aside|nav|main|figure|figcaption|blockquote|address|hr|pre|script|style|textarea|svg|dt|dd|dl|summary|details|form|button)\b|<!--\s*/?wp:|(?:\r\n|\r(?!\n)|\n)[ \t]*[\r\n])~iu',$piece)){
            $flush();$parts[]=$piece;continue;
        }
        $mark='⟦'.(count($map)+1).'⟧';$map[$mark]=$piece;$buf.=$mark;
    }
    $flush();return $parts;
}
function ilt_local_restore($text,$map){
    if(ilt_local_marks($text)!==array_keys($map))ilt_reply(false,'Нарушен порядок меток форматирования.');
    return strtr(esc_html($text),$map);
}

function ilt_local_bad_markup($v){
    $plain=preg_replace('/[<>](?=\s*=?\s*[+\-−]?[0-9])/u','',$v);
    return $plain===null || preg_match('/[<>\[\]]|\x00|\x60\x60\x60/u',$plain);
}

/** The translation still holds Russian words. Languages written in Cyrillic cannot be checked this way. */
function ilt_local_leftover($text,$lang){
    return !in_array(strtok($lang,'-'),['uk','be','bg','sr','mk','kk','ky','mn','tg','tt','ba','cv'],true)&&(bool)preg_match('/\p{Cyrillic}/u',$text);
}
function ilt_local_complete($source,$target){
    $marks=ilt_local_marks($source);
    if($marks!==ilt_local_marks($target))return false;
    if(!$marks)return true;
    $chunks=preg_split('/⟦\d+⟧/u',$target);
    foreach(preg_split('/⟦\d+⟧/u',$source) as $i=>$text){
        if(preg_match('/\p{Cyrillic}/u',$text)&&!preg_match('/[\p{L}\p{N}]/u',$chunks[$i]))return false;
    }
    return true;
}

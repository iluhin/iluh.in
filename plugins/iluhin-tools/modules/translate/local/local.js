(()=>{
'use strict';
const el=id=>document.getElementById('iq-'+id), say=s=>el('status').textContent=s;
const quick=iluq.quick==='yes';
const key='iluq1-'+location.pathname.replace(/admin\.php$/, 'tools.php')+iluq.site, fields=[...document.querySelectorAll('[name=iq-fields]')];
const queueKey=quick?key+'-quick-'+location.search:key;
let q=JSON.parse(localStorage.getItem(queueKey)||'null'), job=null, answers={}, busy=false, pause=false;
function persist(){
 if(q) localStorage.setItem(queueKey,JSON.stringify(q)); else localStorage.removeItem(queueKey);
}
let edited=new Set(),fixed=new Set();
const termMemory=new Map();
const draftKey=queueKey+'-draft';
function draft(){
 try{
 if(!job||!q)sessionStorage.removeItem(draftKey);
 else sessionStorage.setItem(draftKey,JSON.stringify({hash:job.hash,answers,edited:[...edited],fixed:[...fixed]}));
 }catch{el('meta').textContent='Черновик доступен до обновления страницы'}
}
function settings(show){
 el('options').hidden=!show;
 el('toggle').setAttribute('aria-expanded',String(show));
 el('toggle').textContent=show?'Свернуть':'Развернуть';
}
el('toggle').onclick=()=>settings(el('options').hidden);
function profile(){
 el('profile').textContent=modeLabel()+'   ·   RU → '+el('lang').value.toUpperCase();
 el('target').textContent=el('lang').selectedOptions?.[0]?.textContent.split(' · ')[0]||el('lang').value;
}
function meter(done,total){
 const progress=el('progress');
 if(q.scan&&!Number(q.count)){progress.removeAttribute('value');return}
 progress.max=q.scan?Number(q.count):q.ids.length||1;
 progress.value=(q.scan?q.saved:q.pos)+(total?done/total:0);
}
function historyRow(k,i){
 const row=document.createElement('div'),left=document.createElement('div'),right=document.createElement('div');
 row.className='pair'; left.textContent=comparisons(job.strings[k]);right.textContent=answers[k];
 left.setAttribute('data-index','№ '+(i+1)+(job.terms.includes(k)?' · Словарь':''));
 right.dir='auto';row.append(left,right);el('review').prepend(row);
}
function begin(k,s,i,n){
 el('live').hidden=false;el('empty').hidden=true;
 el('source').setAttribute('data-index','№ '+(i+1)+(job.terms.includes(k)?' · Словарь':''));
 el('source').textContent=comparisons(s);el('output').textContent='Перевожу…';meter(i,n);
}
async function streamed(r){
 const reader=r.body.getReader(),decoder=new TextDecoder();
 let pending='',text='',done=false;
 function line(str){
 if(!str.startsWith('data:'))return;
 const data=str.slice(5).trim();
 if(!data)return;
 if(data==='[DONE]'){done=true;return}
 const event=JSON.parse(data);
 if(event.error)throw Error('Ошибка генерации. Повторите фрагмент.');
 const a=event.choices?.[0];if(!a)return;
 if(a.finish_reason==='length')throw Error('Ответ оборван. Проверьте размер контекста.');
 if(a.finish_reason==='stop')done=true;
 text+=a.delta?.content||a.message?.content||'';
 const visible=text.replace(/^\s*<think>[\s\S]*?(?:<\/think>|$)/i,'').trim();
 if(visible)el('output').textContent=visible;
 }
 try{
 while(!done){
 const chunk=await reader.read();
 pending+=decoder.decode(chunk.value,{stream:!chunk.done});
 const lines=pending.split('\n');pending=lines.pop();
 for(const l of lines)line(l);
 if(chunk.done){line(pending);break}
 }
 }finally{reader.cancel().catch(()=>{})}
 if(!done)throw Error('Связь прервалась. Нажмите «Продолжить», чтобы повторить фрагмент.');
 return clean(text);
}
function ui(){
 el('settings').disabled=busy||!!q;
 el('model-name').textContent=el('model').selectedOptions[0]?.textContent||iluq.profile;
 document.querySelectorAll('[data-scope]').forEach(button=>{
  button.setAttribute('aria-pressed',String(button.dataset.scope===el('type').value));
 });
 el('site').disabled=busy;el('sharedReview').disabled=busy;
 for(const id of ['run','reset','test','save','skip','import','apply','repair','stage']) el(id).disabled=busy;
 if(el('run').dataset.unavailable==='1'||(!q&&el('auto').checked&&inactive())||(q?.engine&&q.engine!=='local'))el('run').disabled=true;
 el('pause').disabled=!busy||!q;
 el('run').textContent=q?'Продолжить':el('auto').checked?'Перевести и опубликовать':el('night').checked?'Начать перевод':'Начать по одному';
 el('run').hidden=!!(busy&&q)||!!(job&&!el('actions').hidden);
 el('pause').hidden=!(busy&&q);el('pause').disabled=pause;
 el('reset').hidden=!q||busy;
 el('test').hidden=!!q&&busy;
 profile();
 el('export').disabled=!job||busy;
}
async function task(fn){
 if(busy)return;
 busy=true; pause=false; ui();
 try{await fn()}catch(e){if(!el('live').hidden&&el('fix').hidden)el('output').textContent='Запрос прерван';say(e.message||String(e))}
 finally{busy=false;ui()}
}
async function wp(op,extra={}){
 const data={op,night:!!(q?.night||q?.auto),trust:!!q?.auto,redo:!!q?.redo,type:q?.type,lang:q?.lang,fields:q?.fields,id:q?.ids[q.pos],...extra};
 let r;
 for(let attempt=0;attempt<3;attempt++){
  const ctrl=new AbortController(),timer=setTimeout(()=>ctrl.abort(),60000);
  try{
   r=await fetch(ajaxurl,{method:'POST',signal:ctrl.signal,body:new URLSearchParams({action:'iluq',_ajax_nonce:iluq.nonce,data:JSON.stringify(data)})});
   if(r.status<500||!(q?.night||q?.auto)||!['read','stage','scan'].includes(op)||attempt===2)break;
  }catch(e){
   if(!(q?.night||q?.auto)||!['read','stage','scan'].includes(op)||attempt===2)throw Error('Нет связи с WordPress. Проверьте подключение и повторите запрос.');
  }finally{clearTimeout(timer)}
  say('WordPress не отвечает. Повторяю запрос…');
  await new Promise(resolve=>setTimeout(resolve,3000*(attempt+1)));
 }
 const result=await r.json().catch(()=>null);
 if(result===-1)throw Error('Сессия WordPress истекла. Войдите заново и обновите вкладку.');
 if(!result?.success)throw Error(result?.data||'Нет ответа WordPress. Обновите страницу и проверьте вход.');
 if(result.data?.nonce)iluq.nonce=result.data.nonce;
 return result.data;
}
const names={de:'German',en:'English',es:'Spanish',it:'Italian',fr:'French',pt:'Portuguese',pl:'Polish',nl:'Dutch',uk:'Ukrainian',kk:'Kazakh',tr:'Turkish',ar:'Arabic',hi:'Hindi',zh:'Chinese',ja:'Japanese',ko:'Korean'};
function options(){
 return {model:el('model').value,style:el('style').value,context:el('context').checked,gloss:el('gloss').value,lang:el('lang').value};
}
function prefs(){
 el('test-result').hidden=true;
 profile();
 const o=options();
 localStorage.setItem(key+'prefs',JSON.stringify({...o,gloss:undefined}));
 localStorage.setItem(key+'terms-'+o.lang,o.gloss);
}
function restore(o){
 el('model').value=q?.model||iluq.profile;
 el('style').value=o.style||'';
 el('context').checked=o.context!==false;
 if(o.lang)el('lang').value=o.lang;
 if(!el('lang').value)el('lang').selectedIndex=0;
 el('gloss').value=o.gloss??localStorage.getItem(key+'terms-'+el('lang').value)??'';
}
restore(q?{model:'Qwen3',context:false,...q}:JSON.parse(localStorage.getItem(key+'prefs')||'{}'));
el('lang').onchange=()=>{el('gloss').value=localStorage.getItem(key+'terms-'+el('lang').value)||'';prefs()};
for(const id of ['model','style','context','gloss'])el(id).onchange=prefs;
function marks(s){return (s.match(/⟦\d+⟧/gu)||[]).join(' ')}
const splitMarks=s=>s.split(/⟦\d+⟧/gu);
const readable=s=>s.replace(/(?:\s*⟦\d+⟧\s*)+/gu,' ').trim();
const russian=s=>/\p{Script=Cyrillic}/u.test(s);
function complete(src,dst){
 if(!dst?.trim()||marks(src)!==marks(dst))return false;
 if(!marks(src))return true;
 const cells=splitMarks(dst);
 return splitMarks(src).every((v,i)=>!russian(v)||/[\p{L}\p{N}]/u.test(cells[i]));
}
function valid(k){return complete(job.strings[k],answers[k])}
const broken=()=>Object.keys(job.strings).filter(k=>!valid(k));
async function restoreText(k,i,oldAnswer=answers[k]){
 const src=job.strings[k],raw=oldAnswer||'';
 const normalized=raw.replace(/[⟦【〔〖［]\s*(\d+)\s*[⟧】〕〗］]/gu,'⟦$1⟧');
 if(complete(src,normalized))return normalized;
 const parts=src.split(/(⟦\d+⟧)/gu);
 const translated=[];
 for(let j=0;j<parts.length;j++){
  const part=parts[j];
  if(j%2||!russian(part)){translated.push(part);continue}
  say('Восстанавливаю фрагмент № '+(i+1)+' · часть '+(1+j/2)+' из '+((parts.length+1)/2));
  const result=await translate(part.trim(),job.language,k,false,readable(src));
  if(!/[\p{L}\p{N}]/u.test(result)||/[⟦⟧【】]/u.test(result))throw Error('Не удалось восстановить часть текста. Повторите попытку.');
  translated.push(part.match(/^\s*/u)[0]+result+part.match(/\s*$/u)[0]);
 }
 return translated.join('');
}
async function recover(k,i){
 const next=await restoreText(k,i);
 if(!complete(job.strings[k],next))throw Error('Неполный ответ модели.');
 answers[k]=next;fixed.add(k);draft();
}
async function repairAll(){
 const keys=broken();
 if(keys.some(k=>edited.has(k))&&!confirm('Заменить ручные правки только в повреждённых фрагментах?'))return;
 const inputs=el('review').querySelectorAll('textarea');
 inputs.forEach(t=>t.readOnly=true);
 try{
 for(const k of keys){
  if(pause)break;
  await recover(k,Object.keys(job.strings).indexOf(k));
 }
 }finally{review()}
}
el('repair').onclick=()=>task(repairAll);
function neighbor(k,delta){
 const i=job.contextKeys.indexOf(k), other=job.contextKeys[i+delta];
 if(!other||job.groups?.[other]!==job.groups?.[k])return '';
 const v=job.strings[other].replace(/⟦\d+⟧/gu,' ').trim();
 if(v.length<=300)return v;
 const units=v.split(/(?<=[.!?…])\s+(?=[А-ЯЁA-Z«])/u);
 const sentence=delta<0?units.at(-1):units[0];
 return sentence.length<=360?sentence:'';
}
function body(s,lang,k,whole){
 const o=retryProfile||options(), target=names[o.lang]||lang;
 const pairs=[o.gloss,iluq.glossary].filter(Boolean).join('\n').split(/\r?\n/).map(x=>x.split('=').map(y=>y.trim())).map(([a,b])=>[a,b||a])
 .filter(([a,b])=>a&&b&&s.toLowerCase().includes(a.toLowerCase())).slice(0,12);
 const hints=[];
 s=comparisons(s);
 if(pairs.length)hints.push('Terminology:\n'+pairs.map(([a,b])=>a+' translates to '+b).join('\n').slice(0,650));
 if(iluq.style)hints.push(iluq.style);
 if(o.style)hints.push('Use '+o.style+'.');
 if(o.context&&k&&job?.contextKeys?.includes(k)&&job.title)hints.push('Article title for context only, do not repeat it: '+job.title.slice(0,180));
 if(whole)hints.push('Context only. Do not output the whole passage. Translate ONLY the requested part below. Passage: '+whole.slice(0,1200));
 if(!whole&&o.context&&k&&job?.contextKeys?.includes(k)){
 const prev=neighbor(k,-1), next=neighbor(k,1);
 if(prev)hints.push('Previous context (do not translate or output): '+prev);
 if(next)hints.push('Following context (do not translate or output): '+next);
 }
 if(marks(s))hints.push('Keep these exact formatting tokens in order, once each, around the corresponding translated words: '+marks(s));
 const prefix=hints.length?hints.join('\n')+'\n':'';
 const base={model:o.model,max_tokens:Math.min(4096,Math.max(1200,Math.ceil(s.length*1.3))),stream:false};
 const instruction='Translate the following text into '+target+'. Return only the translation, without commentary:\n';
 if(o.model==='Qwen3')return {...base,temperature:0.15,messages:[
 {role:'system',content:prefix+'Translate Russian website text into '+target+'. Preserve names and numbers. Output only translated text.'},
 {role:'user',content:s+'\n/no_think'}]};
 if(o.model==='TranslateGemma')return {...base,temperature:0.1,messages:[{role:'user',content:'You are a professional Russian (ru) to '+target+' ('+o.lang+') translator. '+prefix+instruction+'\n'+s}]};
 return {...base,temperature:0.7,top_p:0.6,top_k:20,repeat_penalty:1.05,messages:[{role:'user',content:prefix+instruction+s}]};
}
function stats(){
 if(!q||!q.ms)return;
 const seconds=q.ms/1000;
 let label=Math.round(q.chars/seconds*60)+' зн./мин · генерация '+Math.round(seconds)+' с';
 if(!q.scan&&q.pos&&q.pos<q.ids.length)label+=' · осталось примерно '+Math.ceil(seconds/q.pos*(q.ids.length-q.pos)/60)+' мин без проверки';
 el('stats').textContent=label;
}
let pendingKey=null;
function comparisons(s){
 return s.replace(/&(?:lt|#0*60|#x0*3c);(?=\s*=?\s*[+\-−]?[0-9])/gi,'<')
         .replace(/&(?:gt|#0*62|#x0*3e);(?=\s*=?\s*[+\-−]?[0-9])/gi,'>');
}
class AnswerError extends Error{
 constructor(msg,raw){super(msg);this.raw=raw}
}
function clean(s){
 const t=comparisons(String(s??'').replace(/^\s*<think>[\s\S]*?<\/think>/i,'').trim());
 if(!t)throw new AnswerError('Модель вернула пустой ответ.',t);
 if(/[<>\[\]\x00]|\x60\x60\x60/.test(t.replace(/[<>](?=\s*=?\s*[+\-−]?[0-9])/g,'')))
  throw new AnswerError('В ответе есть разметка или скобки. Уберите их перед сохранением.',t);
 return t;
}
async function fragment(s,k,i){
 for(let attempt=0;attempt<2;attempt++){
  try{
   const value=await translate(s,job.language,k,attempt===0);
   return value;
  }catch(e){
   if(!(e instanceof AnswerError))throw e;
   if(!attempt){say(e.message+' Повторяю запрос без потока…');continue}
   pendingKey=k;el('fix').hidden=false;el('manual').value=e.raw;
   el('output').textContent=e.raw||'Нет текста';
   say('Фрагмент № '+(i+1)+'. '+e.message);return null;
  }
 }
}
async function translate(s,lang,k,stream=!!k,whole){
 const ctrl=new AbortController(), timer=setTimeout(()=>ctrl.abort(),300000);
 try{
 const r=await fetch('http://127.0.0.1:8080/v1/chat/completions',{method:'POST',credentials:'omit',redirect:'error',referrerPolicy:'no-referrer',signal:ctrl.signal,headers:{'Content-Type':'application/json'},body:JSON.stringify({...body(s,lang,k,whole),stream})});
 if(stream&&[400,422,501].includes(r.status))return translate(s,lang,k,false,whole);
 if(!r.ok)throw Error('llamafile вернул HTTP '+r.status);
 if(stream&&r.headers?.get('content-type')?.includes('text/event-stream'))return await streamed(r);
 const a=(await r.json()).choices[0];
 if(a?.finish_reason==='length')throw Error('Модель оборвала ответ. Проверьте размер контекста.');
 return clean(a?.message?.content);
 }catch(e){if(e instanceof TypeError||ctrl.signal.aborted)throw Error('Нет ответа модели. Проверьте llamafile и доступ браузера к локальной сети. Ниже есть вариант через PowerShell.');throw e}
 finally{clearTimeout(timer)}
}
function clear(){

 pendingKey=null;el('fix').hidden=true;
 job=null; answers={};edited.clear();fixed.clear();draft();el('live').hidden=true;el('empty').hidden=false;el('actions').hidden=true;el('review').replaceChildren();
}
function review(){
 el('live').hidden=true;el('empty').hidden=true;meter(1,1);
 let index=0;
 el('review').replaceChildren();
 for(const [k,s] of Object.entries(job.strings)){
 const row=document.createElement('div'), label=document.createElement('div'), input=document.createElement('textarea');
 row.className='pair';label.textContent=(job.terms.includes(k)?'Общий словарь · ':'')+comparisons(s);
 label.setAttribute('data-index','№ '+(++index));input.setAttribute('aria-label','Перевод '+index);
 input.dir='auto';input.value=answers[k];input.rows=Math.max(2,Math.ceil(input.value.length/55));
 const number=index;const check=()=>{input.setAttribute('aria-invalid',String(!valid(k)));label.setAttribute('data-index','№ '+number+(valid(k)?(fixed.has(k)?' · Восстановлено, проверьте перевод':''):' · Неполный перевод'))};
 check();input.oninput=()=>{answers[k]=input.value;edited.add(k);check();el('repair').hidden=!broken().length;draft()};
 row.append(label,input);el('review').append(row);
 }
 el('actions').hidden=false;el('repair').hidden=!broken().length;
 if(broken().length)return say('Проверьте выделенные фрагменты или нажмите «Восстановить фрагменты».');
 if(fixed.size)return say('Восстановлены фрагменты № '+Object.keys(job.strings).map((k,i)=>fixed.has(k)?i+1:null).filter(Boolean).join(', ')+'. Проверьте текст перед сохранением.');
 say('Сверьте перевод. Изменения в общем словаре влияют на совпадающие строки по всему сайту.');
}
function advance(saved){
 if(saved)q.saved++;q.pos++;meter(0,0);stats();persist();clear();ui();
}
function conflict(r){
 if(r.skip){advance(false);return true}
 if(!r.reload)return false;
 if(q.changed===q.pos)advance(false);
 else{q.changed=q.pos;clear();persist()}
 return true;
}
async function save(){
 const bad=Object.keys(job.strings).findIndex(k=>!valid(k));
 if(bad!==-1)throw Error('Проверьте метки в переводе № '+(bad+1));
 const r=await wp('save',{hash:job.hash,answers,edited:[...edited]});
 if(!conflict(r))advance(true);
}
async function run(){
 pendingKey=null;el('fix').hidden=true;
 if(!q){
 const f=fields.filter(x=>x.checked).map(x=>x.value);
 if(!f.length||!el('type').value||!el('count').checkValidity()||!el('start').checkValidity()||!el('count').value||!el('start').value)throw Error('Выберите поля и тип материала. Начальный ID от 1, количество от 0.');
 if(!el('lang').value)throw Error('Выберите язык перевода.');
 if(el('auto').checked&&inactive())throw Error('Для публикации включите язык в ILUHIN TOOLS или выберите «Проверка».');
 el('jump').hidden=true;prefs();el('empty').textContent='Загружаю фрагменты…';el('stats').textContent='';el('progress').value=0;say('Загружаю материалы…');
 const config={...options(),engine:'local',single:singleId&&el('type').value===singleType&&Number(el('start').value)===singleId?singleId:0,scan:true,seen:0,night:el("night").checked,errors:0,redo:el("redo").checked,ms:0,chars:0,type:el('type').value,lang:el('lang').value,fields:f,auto:!el('redo').checked&&el('auto').checked,start:el('start').value,count:el('count').value,pos:0,saved:0,ids:[]};
 termMemory.clear();q=config;
 if(q.single){q.ids=[q.single];q.last=true}
 persist();
 }
 if(q.engine&&q.engine!=='local')throw Error('Это старая очередь. Нажмите «Сбросить» и создайте локальную. Сохранённые переводы останутся в WordPress.');
 settings(false);ui();el('status').scrollIntoView?.({block:'nearest'});
 while(true){
 if(q.scan&&Number(q.count)&&q.saved+(q.auto?q.errors:0)>=Number(q.count))break;
 if(pause)return say('Пауза. Нажмите «Продолжить».');
 if(q.pos>=q.ids.length){
  if(!q.scan||q.last)break;
  const page=await wp('scan',{id:q.cursor||q.start,end:q.end});
  q.seen+=q.pos;q.pos=0;q.ids=page.ids;q.end=page.end;q.changed=null;
  q.cursor=Number(page.ids.at(-1))+1;
  q.last=!page.ids.length||q.cursor>page.end;
  persist();
  if(!q.ids.length)break;
 }
 const id=q.ids[q.pos];
 el('meta').textContent=modeLabel()+'   ·   ID '+id+'   ·   '+(q.night?'В проверке ':q.auto?'Опубликовано ':'Сохранено ')+q.saved+(q.scan&&Number(q.count)?' из '+q.count:'')+'   ·   Просмотрено '+((q.seen||0)+q.pos)+(q.errors?'   ·   Ошибок '+q.errors:'');
 if(!job){
 el('title').textContent='Загружаю материал…';
 job=await wp('read');
 if(job.exists||job.skip){advance(false);continue}
 try{
 const cache=JSON.parse(sessionStorage.getItem(draftKey)||'null');
 if(cache?.hash===job.hash){answers=cache.answers;edited=new Set(cache.edited||[]);fixed=new Set(cache.fixed||[]);}
 }catch{}
 }
 el('title').textContent=job.title||'Без заголовка';
 el('review').replaceChildren();
 const items=Object.entries(job.strings);
 if(!items.length){advance(false);continue}
 let issue=job?.manual?'Исходник изменился после ручной правки. Сравните перевод.':'';
 for(const [i,[k,s]] of items.entries()){
 if(pause)return say('Пауза. Готовые фрагменты останутся в этой вкладке.');
 if(!(k in answers)&&job.terms?.includes(k)&&termMemory.has(k))answers[k]=termMemory.get(k);
 if(k in answers&&!valid(k)&&!edited.has(k)&&marks(s)){
 try{await recover(k,i)}catch{ /* Keep the original draft for review. */ }
 }
 if(k in answers){el('empty').hidden=true;historyRow(k,i);meter(i+1,items.length);continue}
 begin(k,s,i,items.length);
 say('Перевод фрагмента '+(i+1)+' из '+items.length+'   ·   '+Math.floor(100*i/items.length)+'%');
 const start=performance.now();
 let value;
 try{
  value=await fragment(s,k,i);
  if(value===null){
   if(!q.night&&!q.auto)return;
   issue='Фрагмент № '+(i+1)+' требует проверки.';pendingKey=null;el('fix').hidden=true;
   answers[k]='';draft();continue;
  }

 }catch(e){
  if(!q.night&&!q.auto)throw e;
  if(e.message.startsWith('Нет ответа модели')||e.message.startsWith('llamafile')) {
   throw Error(e.message+' Очередь на паузе. Проверьте связь и нажмите «Продолжить».');
  }
  issue='Фрагмент № '+(i+1)+' · '+e.message;answers[k]='';draft();break;
 }
 answers[k]=value;
 draft();
 if(!valid(k)&&marks(s)){
  try{await recover(k,i)}catch{ /* Never replace a draft with an incomplete repair. */ }
 }
 historyRow(k,i);el('live').hidden=true;meter(i+1,items.length);
 q.ms=(q.ms||0)+performance.now()-start;q.chars=(q.chars||0)+s.length;stats();
 }
 if(q.night||q.auto){
  for(const k of Object.keys(answers)){
   if(new TextEncoder().encode(answers[k]).length>24000){
    answers[k]='';issue='Ответ слишком длинный. Повторите фрагмент.';
   }
  }
  if(!issue&&broken().length)issue='Проверьте неполные фрагменты.';
  if(!issue&&Object.values(answers).some(v=>new TextEncoder().encode(v).length>12000))issue='Слишком длинный ответ модели.';
  if(fixed.size&&!issue)issue='Проверьте восстановленные фрагменты.';
  if(!issue&&Object.keys(job.strings).some(k=>russian(job.strings[k])&&answers[k].trim()===job.strings[k].trim()))issue='Ответ совпадает с оригиналом.';
  if(q.night||issue)await sendDraft(issue);
  else await save();
  continue;
 }
 return review();
 }
 if(!q.single&&q.type==='__all'&&q.fields.includes('bundle')){
  if(!await runShared())return;
 }
 const total=(q.seen||0)+q.pos;
 el('progress').max=1;el('progress').value=1;
 el('jump').hidden=!(q.errors||q.commonDrafts||q.night&&q.saved);
 el('meta').textContent=modeLabel();el('empty').textContent='Очередь обработана.';
 el('title').textContent='Очередь завершена';el('stats').textContent='';settings(true);
 say('Просмотрено '+total+' · '+(q.night?'в проверке ':q.auto?'опубликовано ':'сохранено ')+q.saved+' · '+(q.auto?'на проверку с ошибками ':'из них с ошибками ')+(q.errors||0)+' · пропущено '+(total-q.saved-(q.auto?q.errors||0:0))+'.');
 if(q.commonSaved||q.commonDrafts)say(el('status').textContent+' Общие строки · опубликовано '+(q.commonSaved||0)+' · в словаре на проверке '+(q.commonDrafts||0)+'.');
 const openReview=q.single&&(q.errors||q.night&&q.saved);
 const item={id:q.single,type:q.type,lang:q.lang};
 q=null;persist();
 if(openReview){switchTab(true);await boxTask(()=>openCard(item))}
}
el('test').onclick=()=>task(async()=>{
 prefs();
 const result=el('test-result');
 result.hidden=false;
 result.textContent='Проверяю подключение…';
 const health=el('health');
 health.textContent='Подключение…';health.dataset.state='wait';
 try{
 const t=performance.now(), text=await translate('Добро пожаловать на наш сайт!',el('lang').selectedOptions[0].textContent.split(' · ')[0]);
 health.textContent='Модель отвечает';health.dataset.state='ok';
 result.textContent='Ответ модели · '+text+' · '+((performance.now()-t)/1000).toFixed(1)+' с';
 }catch(error){health.textContent='Ошибка подключения';health.dataset.state='error';result.textContent=error.message+' Откройте «Инструкцию» для диагностики.'}
});
el('apply').onclick=()=>task(async()=>{
 if(!pendingKey||!job)return;
 const t=clean(el('manual').value);
 if(marks(t)!==marks(job.strings[pendingKey]))throw Error('Восстановите метки в исходном порядке.');
 answers[pendingKey]=t;edited.add(pendingKey);draft();
 el('live').hidden=true;await run();
});
el('run').onclick=()=>task(async()=>{
 if(strings.some(r=>r.changed))throw Error('Сначала сохраните правки в словаре или обновите его список.');
 let wake;
 try{
  if(el('auto').checked||el('night').checked){
   try{wake=await navigator.wakeLock?.request('screen')}catch{}
  }
  await run();
 }finally{if(wake)await wake.release().catch(()=>{})}
});
el('pause').onclick=()=>{pause=true;el('pause').disabled=true;say('Пауза после текущего запроса…')};
el('save').onclick=()=>task(async()=>{await save();await run()});
el('skip').onclick=()=>task(async()=>{advance(false);await run()});
el('reset').onclick=()=>{
 if(q&&!confirm('Удалить очередь и несохранённый перевод? Сохранённые данные останутся.'))return;
 q=null;persist();restore({lang:el('lang').value,context:true});clear();settings(true);el('empty').textContent='Здесь появятся оригинал и перевод каждого фрагмента.';el('meta').textContent='Новая очередь';el('progress').value=0;ui();el('stats').textContent='';modeUI();say('Выберите параметры нового запуска.');
};
el('export').onclick=()=>{
 const items=Object.entries(job.strings).map(([k,s])=>({key:k,body:body(s,job.language,k)}));
 const a=document.createElement('a');a.download='job.json';a.href=URL.createObjectURL(new Blob([JSON.stringify({hash:job.hash,items})],{type:'application/json'}));a.click();setTimeout(()=>URL.revokeObjectURL(a.href),3000);
};
el('import').onchange=e=>task(async()=>{
 const file=e.target.files[0];e.target.value='';if(!file)return;
 const data=JSON.parse(await file.text());
 if(!job||data.hash!==job.hash)throw Error('Результат не соответствует текущей записи.');
 answers=Object.fromEntries(Object.keys(job.strings).map(k=>[k,clean(data.answers[k])]));
 pendingKey=null;el("fix").hidden=true;draft();review();
});
async function runShared(){
 el('title').textContent='Шаблоны и интерактивные блоки';
 el('meta').textContent=modeLabel()+' · '+q.lang.toUpperCase();
 say('Проверяю общие тексты…');
 const data=await wp('uiScan',{sharedOnly:true});
 const reserved=new Set(q.reserved||[]);
 const batch=Object.entries(data.rows).filter(([k,r])=>!r.rev&&!reserved.has(k));
 const progress=el('progress');
 progress.max=batch.length||1;progress.value=0;
 el('empty').hidden=true;el('review').replaceChildren();
 for(const [i,[k,row]] of batch.entries()){
  if(pause){say('Пауза. Сохранённые строки останутся в WordPress.');return false}
  el('live').hidden=false;
  el('source').textContent=row.s;
  el('output').textContent='…';
  say(row.group+' · '+(i+1)+' из '+batch.length);
  await siteTranslate(row,q.auto,q.lang);
  el('output').textContent=row.v||row.issue;
  const pair=document.createElement('div');pair.className='pair';
  for(const s of [row.s,row.v||row.issue]){
   const cell=document.createElement('div');cell.textContent=s;pair.append(cell);
  }
  el('review').prepend(pair);
  if(el('review').childElementCount>12)el('review').lastElementChild.remove();
  el('live').hidden=true;progress.value=i+1;
  if(row.published)q.commonSaved=(q.commonSaved||0)+1;
  else q.commonDrafts=(q.commonDrafts||0)+1;
  persist();
 }
 el('empty').hidden=!!batch.length;
 return true;
}

const params=new URLSearchParams(location.search);
let singleId=Number(params.get('material')),singleType=params.get('kind');
if((q&&!['dictionary','review'].includes(params.get('view')))||!Number.isSafeInteger(singleId)||singleId<=0||![...el('type').options].some(o=>o.value===singleType&&singleType!=='__all')||![...el('lang').options].some(o=>o.value===params.get('target')))singleId=0;
if(!q)el(iluq.trust?'auto':'night').checked=true;
if(singleId&&!q){
 el('type').value=singleType;el('count').value=1;el('start').value=singleId;
 el('lang').value=params.get('target');el('lang').onchange();
}
function modeLabel(){
 return el('auto').checked?'Полное доверие':el('night').checked?'Проверка':'По одному';
}
function inactive(){return el('lang').selectedOptions[0]?.dataset.active==='0'}
function modeUI(){
 const trust=el('auto').checked;
 el('redoline').hidden=trust;
 if(trust)el('redo').checked=false;
 const n=el('count').value;
 if(!q&&el('meta').textContent==='Новая очередь'){
  el('title').textContent=trust?'Полное доверие':el('night').checked?'Сохранить в черновики':'Перевод с подтверждением';
 }
 const scope=el('type').value;
 const shared=scope==='__all';
 el('summary').textContent=trust&&inactive()?'Включите этот язык в настройках или выберите «Проверка», чтобы сохранить черновики.':
 singleId?'Только материал № '+singleId+' со всеми полями. Для новой выборки измените тип или количество.':
 (Number(n)>0?'Лимит материалов — '+n+'. ':'Без ограничения по количеству. ')+
 (shared?'Меню и подписи переводятся отдельно. ':'')+
 (el('redo').checked?'Повторный перевод включён.':'Готовые переводы пропускаются.');
 ui();
}
function normalSelection(){
 if(singleId){singleId=0;if(this!==el('start'))el('start').value=1}
 modeUI();
}
el('all').onclick=()=>{el('count').value='0';normalSelection()};
document.querySelectorAll('[data-scope]').forEach(button=>button.onclick=()=>{
 el('type').value=button.dataset.scope;
 normalSelection.call(el('type'));
});
el('type').onchange=el('start').oninput=normalSelection;
el('redo').onchange=modeUI;
for(const id of ['night','auto','manualmode','lang','count'])el(id).addEventListener('change',modeUI);
el('count').oninput=normalSelection;
settings(!q);
if(q){
 if(q.redo)q.auto=false;
 meter(0,0);el('meta').textContent='Очередь на паузе';el('title').textContent='Продолжить перевод';
 for(const id of ['type','lang','start','count'])el(id).value=q[id];
 el('redo').checked=!!q.redo;el(q.night?'night':q.auto?'auto':'manualmode').checked=true;fields.forEach(x=>x.checked=q.fields.includes(x.value));
 if(q.engine&&q.engine!=='local')say('Очередь внешнего сервиса остановлена. Нажмите «Сбросить» и создайте локальную. Сохранённые переводы останутся в WordPress.');
 else say('Очередь сохранена. Обработано '+((q.seen||0)+q.pos)+'. Нажмите «Продолжить». Готовые фрагменты восстановятся, если черновик совпадает с записью.');
}
let state='ready',page=1,selected=null,card=null,dirty=false,boxBusy=false,retryProfile=null;
const note=t=>el('note').textContent=t;
const filters={ready:'К проверке',later:'Отложено',error:'Ошибки'};
modeUI();
async function sendDraft(issue=''){
 const r=await wp('stage',{hash:job.hash,answers,issue,edited:[...edited],model:q.model});
 if(conflict(r))return;
 if(r.state==='ready')for(const k of job.terms||[]){
  if(!edited.has(k)&&valid(k))termMemory.set(k,answers[k]);
 }
 if(job.terms?.length)q.reserved=[...new Set([...(q.reserved||[]),...job.terms])];
 if(r.state==='error')q.errors=(q.errors||0)+1;
 advance(!q.auto);
}
el('stage').onclick=()=>task(async()=>{
 await sendDraft();q.night=true;q.auto=false;el('night').checked=true;modeUI();persist();await run();
});
function leaveCard(){return !dirty||confirm('Уйти без сохранения правок? «Отложить» сохранит их в WordPress.')}
async function boxTask(fn){
 if(boxBusy)return;
 boxBusy=true;note('');
 const controls=[...el('box').querySelectorAll('button,textarea'),el('main'),el('inbox')];
 const enabled=controls.filter(e=>!e.disabled);enabled.forEach(e=>e.disabled=true);
 try{await fn()}catch(e){note(e.message)}
 finally{enabled.forEach(e=>e.disabled=false);boxBusy=false;
 if(card)el('ok').disabled=!!card.stale&&!card.applied;
 el('prev').disabled=page===1;el('next').disabled=page>=pages}
}
let pages=1;
async function list(message='',preferErrors=false){
 const res=await wp('inbox',{state,page});
 if(preferErrors&&res.counts.error&&state!=='error'){state='error';page=1;return list()}
 el('inbox').textContent='Проверка · '+Object.values(res.counts).reduce((a,b)=>a+b,0);
 card=null;dirty=false;page=res.page;pages=Math.max(1,Math.ceil(res.counts[state]/25));
 el('list').hidden=false;el('card').hidden=true;
 for(const [k,v] of Object.entries(filters)){
  el(k).textContent=v+' · '+res.counts[k];el(k).setAttribute('aria-pressed',String(k===state));
 }
 el('page').textContent=page+' / '+pages;
 const rows=el('rows');rows.replaceChildren();
 for(const item of res.items){
  const btn=document.createElement('button'), title=document.createElement('span'), info=document.createElement('small');
  title.textContent=item.title||'Без заголовка';info.textContent='ID '+item.id+'   ·   RU → '+item.lang.toUpperCase()+'   ›';
  btn.append(title,info);btn.onclick=()=>boxTask(()=>openCard(item));rows.append(btn);
 }
 if(!res.items.length)rows.textContent='В этом разделе пока нет материалов.';
 note(message);
}
async function openCard(item){
 const data=await wp('open',item);selected=item;card=data;dirty=false;
 el('list').hidden=true;el('card').hidden=false;
 el('caption').textContent=data.title+' · ID '+item.id;
 el('destination').textContent=item.lang.toUpperCase()+' · '+data.model;
 el('ok').textContent=data.applied?'ОК · убрать из проверки':'Одобрить';
 el('repeat').hidden=el('defer').hidden=!!data.applied;
 el('warning').textContent=data.applied?'Этот перевод уже сохранён в ILUHIN TOOLS и совпадает с черновиком. Можно убрать его из проверки.':[data.stale?'Исходник или перевод изменился. Перед применением нажмите «Повторить».':'',data.issue,data.ignored.length?'Уже принятые общие термины пропущены.':''].filter(Boolean).join(' ');
 const container=el('pairs');container.replaceChildren();
 let n=0;
 for(const [key,src] of Object.entries(data.strings)){
  if(data.ignored.includes(key)&&!data.stale)continue;
  const row=document.createElement('div'), label=document.createElement('div'), area=document.createElement('textarea');
  row.className='pair';label.textContent=comparisons(src);label.setAttribute('data-index','№ '+(++n)+(data.terms.includes(key)?' · Общий словарь':''));
  area.readOnly=!!data.applied;area.dir='auto';area.value=data.answers[key]||'';area.rows=Math.max(2,Math.ceil(area.value.length/55));
  area.setAttribute('aria-label','Перевод '+n);
  const mark=()=>area.setAttribute('aria-invalid',String(!complete(src,area.value)));
  mark();area.oninput=()=>{dirty=true;data.answers[key]=area.value;if(!data.edited.includes(key))data.edited.push(key);mark()};
  row.append(label,area);container.append(row);
 }
 el('card').scrollIntoView({block:'start'});
 el('pairs').querySelector('[aria-invalid=true]')?.focus();
}
function payload(){return {...selected,rev:card.rev,answers:card.answers,edited:card.edited}}
el('ok').onclick=()=>boxTask(async()=>{
 if(card.stale&&!card.applied)throw Error('Повторите перевод для актуальной версии.');
 const bad=el('pairs').querySelector('[aria-invalid=true]');
 if(bad){bad.scrollIntoView({block:'center'});throw Error('Проверьте выделенный фрагмент и метки разметки.')}
 const result=await wp(card.applied?'finish':'approve',payload());
 dirty=false;
 const msg=card.applied?'Черновик убран из проверки. Сохранённый перевод оставлен без изменений.':'Перевод сохранён и убран из проверки.';
 await list(msg+(result.enabled===false?' Показ языка '+selected.lang.toUpperCase()+' отключён в ILUHIN TOOLS.':''));
});
el('defer').onclick=()=>boxTask(async()=>{await wp('defer',payload());dirty=false;await list('Материал отложен вместе с правками.')});
el('repeat').onclick=()=>boxTask(async()=>{
 if(busy)throw Error('Поставьте текущую очередь на паузу перед повторным переводом.');
 if(!confirm('Перевести заново через запущенную модель ('+el('model').value+')? Готовый результат заменит черновик с правками.'))return;
 const prev=job;
 try{
  const args={...selected,rev:card.rev};
  job=await wp('retryRead',args);
  const items=Object.entries(job.strings),next={};
  if(!items.length)throw Error('Нет доступных полей для повторного перевода. Проверьте уже принятые переводы.');
  retryProfile={...options(),lang:selected.lang,gloss:localStorage.getItem(key+'terms-'+selected.lang)||''};
  for(const [i,[k,s]] of items.entries()){
   note('Повторный перевод · '+(i+1)+' из '+items.length);
   next[k]=await translate(s,job.language,k,false);
   if(!complete(s,next[k]))next[k]=await restoreText(k,i,next[k]);
   if(!complete(s,next[k]))throw Error('Ответ неполный. Предыдущий черновик сохранён.');
  }
  await wp('replace',{...args,hash:job.hash,answers:next,model:retryProfile.model});
  dirty=false;await openCard(selected);note('Новый перевод сохранён на проверку.');
 }finally{job=prev;retryProfile=null}
});
for(const k of Object.keys(filters))el(k).onclick=()=>boxTask(()=>{state=k;page=1;return list()});
el('prev').onclick=()=>boxTask(()=>{page--;return list()});
el('next').onclick=()=>boxTask(()=>{page++;return list()});
el('refresh').onclick=el('back').onclick=()=>{if(leaveCard())boxTask(()=>list())};
function switchTab(check){
 if(!quick&&!singleId)history.replaceState(null,'',location.pathname+'?page=ilt&tab='+(check?'review':'plan'));
 el('interface').hidden=true;el('site').setAttribute('aria-pressed','false');
 el('work').hidden=check;el('box').hidden=!check;
 el('main').setAttribute('aria-pressed',String(!check));el('inbox').setAttribute('aria-pressed',String(check));
}
el('main').onclick=()=>{if(canLeaveSite()&&leaveCard()){dirty=false;switchTab(false)}};
el('inbox').onclick=()=>{if(canLeaveSite()&&leaveCard()){
 switchTab(true);boxTask(()=>list('',true));
}};

// Site dictionary. Keep the post queue and its current draft independent.
const siteLang=el('destinationLang'),siteSay=t=>el('siteStatus').textContent=t;
siteLang.innerHTML=el('lang').innerHTML;
siteLang.value=el('lang').value;
let strings=[],sitePage=1,siteBusy=false,sitePause=false;
const siteNew=r=>!r.rev&&!r.published&&!r.changed;
function siteView(){
 const filter=el('siteFilter').value,search=el('find').value.trim().toLowerCase();
 const pending=strings.filter(r=>!r.published);
 const rows=pending.filter(r=>(filter==='all'||(filter==='drafts'&&r.rev)||filter===(r.issue?'error':r.rev||r.changed?'review':'new'))&&
  (!search||[r.group,r.s,r.v].join(' ').toLowerCase().includes(search)));
 const count=pending.filter(siteNew).length;
 el('siteCount').textContent='К переводу '+count+' · на проверку '+(pending.length-count);
 el('siteRun').disabled=siteBusy||!count;
 el('siteRun').textContent=(el('siteMode').value==='trust'?'Опубликовать после перевода':'Перевести на проверку')+' · '+count;
 const pages=Math.max(1,Math.ceil(rows.length/20));
 sitePage=Math.min(sitePage,pages);
 el('sitePage').textContent=sitePage+' / '+pages;
 el('earlier').disabled=sitePage===1;el('laterPage').disabled=sitePage===pages;
 const root=el('siteRows');root.replaceChildren();
 if(!rows.length)root.textContent='Нет строк для показа.';
 for(const r of rows.slice((sitePage-1)*20,sitePage*20)){
  const node=(tag,parent,text='')=>{const n=document.createElement(tag);n.textContent=text;parent.append(n);return n};
  const pair=node('div',root);pair.className='pair';
  const left=node('div',pair),right=node('div',pair);
  node('small',left,r.group);node('span',left,r.s);
  if(r.issue)node('small',right,r.issue).className='iq-problem';
  const input=node('textarea',right);input.value=r.v||'';input.dir='auto';input.disabled=siteBusy;input.setAttribute('aria-label',r.s);
  const bar=node('div',right);bar.className='iq-bar';
  function button(label,fn){
   const b=node('button',bar,label);b.disabled=siteBusy;b.onclick=()=>siteTask(fn);return b;
  }
  const publish=button('Одобрить',async()=>{checkActive();await siteWrite(r,true);siteSay('Строка сохранена в общем словаре.')});
  publish.disabled=siteBusy||!input.value.trim();publish.className='iq-primary';
  button(r.rev?'Повторить':'Перевести',async()=>{if(!(r.changed||r.v)||confirm('Заменить введённый текст?'))await siteTranslate(r,false)});
  button('Отложить',async()=>{await siteWrite(r,false);siteSay('Черновик сохранён. Его можно открыть здесь после поиска.')});
  input.oninput=()=>{r.v=input.value;r.changed=true;r.issue='';publish.disabled=!r.v.trim()};
 }
}
async function siteTask(fn,batch=false){
 if(siteBusy||busy||boxBusy)return siteSay('Дождитесь окончания запроса или поставьте очередь материалов на паузу.');
 siteBusy=true;sitePause=false;siteSay('');
 const locked=['main','inbox','destinationLang','scanSite','siteMode','siteFilter','find'];
 locked.forEach(id=>el(id).disabled=true);el('sitePause').hidden=!batch;
 siteView();
 let wake;
 try{
  if(batch)try{wake=await navigator.wakeLock?.request('screen')}catch{}
  await fn();
 }catch(e){siteSay(e.message||String(e))}
 finally{
  if(wake)await wake.release().catch(()=>{});
  locked.forEach(id=>el(id).disabled=false);el('sitePause').hidden=true;
  siteBusy=false;siteView();
 }
}
function checkActive(){
 if(siteLang.selectedOptions[0].dataset.active==='0')throw Error('Для публикации включите показ языка в ILUHIN TOOLS.');
}
async function siteWrite(r,publish,lang=siteLang.value){
 const result=await wp(publish?'uiPublish':'uiDraft',{lang,source:r.s,value:r.v||'',rev:r.rev||'',edited:!!r.changed,issue:r.issue||''});
 if(result.skip||result.published)r.published=true;
 else Object.assign(r,result);
 r.changed=false;
}
async function siteTranslate(r,trust,lang=siteLang.value){
 const language=[...siteLang.options].find(o=>o.value===lang).textContent.split(' · ')[0];
 retryProfile={...options(),lang,gloss:localStorage.getItem(key+'terms-'+lang)||''};
 let value='',issue='';
 try{
  value=await translate(r.s,language,null,false);
  if(value===r.s)issue='Ответ совпал с оригиналом.';
  if(!complete(r.s,value)||new TextEncoder().encode(value).length>12000){issue='Проверьте ответ модели.';value=''}
 }catch(e){
  if(e.message.startsWith('Нет ответа модели')||e.message.startsWith('llamafile'))throw e;
  issue=e.message;
 }finally{retryProfile=null}
 if(issue&&r.v){siteSay(issue+' Предыдущий перевод сохранён.');return}
 r.v=value;r.issue=issue;r.changed=false;
 await siteWrite(r,trust&&!issue,lang);
}
function canLeaveSite(){
 if(el('interface').hidden||!strings.some(r=>r.changed))return true;
 if(!confirm('Есть несохранённые правки. Продолжить без сохранения?'))return false;
 strings=[];el('siteResults').hidden=true;siteView();return true;
}
el('site').onclick=()=>{
 if(!el('interface').hidden||boxBusy||!leaveCard())return;
 dirty=false;el('work').hidden=el('box').hidden=true;el('interface').hidden=false;
 for(const id of ['site','main','inbox'])el(id).setAttribute('aria-pressed',String(id==='site'));
 if(!strings.length)priorLang=siteLang.value=el('lang').value;
 el('engine').textContent='Профиль · '+el('model').value;
 if(busy)siteSay('Сначала поставьте очередь материалов на паузу.');
};
let priorLang=siteLang.value;
siteLang.onchange=()=>{
 if(!canLeaveSite()){siteLang.value=priorLang;return}
 priorLang=siteLang.value;strings=[];el('siteResults').hidden=true;el('siteProgress').hidden=true;siteSay('Запустите поиск для выбранного языка.');siteView();
};
el('scanSite').onclick=()=>scanDictionary(false);
function scanDictionary(draftsOnly){
 if(!canLeaveSite())return;
 siteTask(async()=>{
  priorLang=siteLang.value;
  el('siteProgress').hidden=true;
  const found=new Map();let after=0;
  do{
   siteSay('Поиск строк · найдено '+found.size);
   const res=await wp('uiScan',{lang:siteLang.value,after});
   for(const [k,r] of Object.entries(res.rows))if(!found.has(k))found.set(k,r);
   after=res.next;
  }while(after);
  strings=[...found.values()];sitePage=1;el('siteFilter').value=draftsOnly?'drafts':'all';el('find').value='';
  el('siteResults').hidden=false;
  siteSay(draftsOnly?'Черновики общих строк · '+strings.filter(r=>r.rev).length:strings.length?'Найдено строк без опубликованного перевода · '+strings.length+'. Запуск обработает все новые строки, включая скрытые фильтром.':'Новых строк не найдено.');
 });
};
el('siteRun').onclick=()=>siteTask(async()=>{
 const trust=el('siteMode').value==='trust';
 if(trust)checkActive();
 const batch=strings.filter(siteNew),progress=el('siteProgress');
 if((el('find').value||el('siteFilter').value!=='all')&&!confirm('Обработать все новые строки, включая скрытые фильтром? Количество — '+batch.length))return;
 progress.hidden=false;progress.max=batch.length;progress.value=0;
 for(const [i,r] of batch.entries()){
  if(sitePause)break;
  siteSay((i+1)+' из '+batch.length+' · '+r.group+' · '+r.s.slice(0,120));
  await siteTranslate(r,trust);progress.value=i+1;
  if(i%5===0)siteView();
 }
 const saved=batch.filter(r=>r.published).length;
 siteSay((sitePause?'Пауза':'Готово')+' · в словаре '+saved+' · на проверку '+(progress.value-saved)+' · осталось '+(batch.length-progress.value));
},true);
el('sitePause').onclick=()=>{sitePause=true;siteSay('Пауза после текущей строки…')};
el('earlier').onclick=()=>{sitePage--;siteView()};
el('laterPage').onclick=()=>{sitePage++;siteView()};
el('siteFilter').onchange=el('find').oninput=()=>{sitePage=1;siteView()};
el('siteMode').onchange=siteView;

el('jump').onclick=()=>el('inbox').click();
el('sharedReview').onclick=()=>{
 if(!leaveCard())return;
 dirty=false;el('site').click();
 if(!el('interface').hidden){
  siteLang.value=el('lang').value;scanDictionary(true);
 }
};
if(singleId&&params.get('view')==='review'){
 switchTab(true);
 boxTask(()=>openCard({id:singleId,type:singleType,lang:params.get('target')}));
}else if(singleId&&params.get('view')==='dictionary')el('sharedReview').click();
else if(params.get('tab')==='review')el('inbox').click();
else if(quick&&singleId&&!q){
 history.replaceState(null,'',location.pathname+'?page=ilt');
 el('run').click();
}
ui();
window.addEventListener("beforeunload",event=>{
 if(!busy&&!siteBusy&&!boxBusy&&!dirty&&!strings.some(row=>row.changed))return;
 event.preventDefault();event.returnValue="";
});
})();

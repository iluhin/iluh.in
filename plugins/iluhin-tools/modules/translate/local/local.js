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
const chips=[...document.querySelectorAll('[name=iq-langs]')],langs=()=>chips.filter(x=>x.checked).map(x=>x.value);
// The hidden select holds the language being worked on; the chips hold the whole choice.
function pick(codes){
 chips.forEach(x=>x.checked=codes.includes(x.value));
 if(langs().length)el('lang').value=langs()[0];
}
const langName=code=>[...el('lang').options].find(o=>o.value===code)?.textContent||code.toUpperCase();
const engine=()=>el('engineKaggle').checked?'kaggle':'local';
function engineUI(){
 const k=engine()==='kaggle';
 for(const o of el('model').options)o.hidden=o.disabled=k&&!o.value.startsWith('Hy-MT');
 if(k&&!el('model').value.startsWith('Hy-MT'))el('model').value='Hy-MT2-7B';
 el('localPanel').hidden=el('localRun').hidden=k;el('kaggle').hidden=!k;
 if(k)el('test-result').hidden=true;
}
function profile(){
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
 document.querySelectorAll('#iluq .iq-lock').forEach(x=>x.disabled=busy||!!q);
 engineUI();
 document.querySelectorAll('[data-scope]').forEach(button=>{
  button.setAttribute('aria-pressed',String(button.dataset.scope===el('type').value));
 });
 el('site').disabled=busy;el('sharedReview').disabled=busy;
 for(const id of ['run','reset','test','save','skip','import','apply','repair','stage','batchExport','batchImport']) el(id).disabled=busy;
 kaggleUI();
 if(el('run').dataset.unavailable==='1'||(!q&&!langs().length)||(q?.engine&&q.engine!=='local'))el('run').disabled=true;
 el('pause').disabled=!busy||!q;
 el('run').textContent=q?'Продолжить':goLabel();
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
   if(r.status<500||!data.night||!['read','stage','scan'].includes(op)||attempt===2)break;
  }catch(e){
   if(!data.night||!['read','stage','scan'].includes(op)||attempt===2)throw Error('Нет связи с WordPress. Проверьте подключение и повторите запрос.');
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
 return {model:el('model').value,style:el('style').value,context:el('context').checked,lang:el('lang').value};
}
function prefs(){
 el('test-result').hidden=true;
 profile();
 const o=options();
 if(!quick&&!singleId)localStorage.setItem(key+'prefs',JSON.stringify({style:o.style,context:o.context,langs:langs()}));
}
function restore(o){
 el('model').value=q?.model||iluq.profile;
 el('style').value=o.style||'';
 el('context').checked=o.context!==false;
 pick(q?[q.lang,...(q.next||[])]:o.langs||chips.filter(x=>x.dataset.active==='1').map(x=>x.value));
}
// Terms used to live in the browser, one list per language. Move them into the shared list once.
const oldTerms=[...el('lang').options].flatMap(({value})=>{
 const lines=(localStorage.getItem(key+'terms-'+value)||'').split(/\r?\n/).filter(x=>x.trim());
 return lines.map(x=>value+': '+x.trim());
});
if(oldTerms.length)el('gloss').value=[el('gloss').value.trim(),...oldTerms].filter(Boolean).join('\n');
// Saves the plan on the site; enable also makes the chosen languages visible to visitors.
async function planSave(enable=false){
 const r=await wp('plan',{profile:el('model').value,engine:engine(),publish:el('auto').checked?'trust':'review',glossary:el('gloss').value,wishes:el('wishes').value,enable:enable?langs():[]});
 for(const x of document.querySelectorAll('#iq-lang option,#iq-destinationLang option,[name=iq-langs]'))x.dataset.active=r.active.includes(x.value)?'1':'0';
 for(const o of el('lang').options)localStorage.removeItem(key+'terms-'+o.value);
}
const planChanged=()=>{prefs();modeUI();planSave().catch(e=>say(e.message))};
restore(q?{context:false,...q}:JSON.parse(localStorage.getItem(key+'prefs')||'{}'));
for(const id of ['style','context'])el(id).onchange=prefs;
for(const id of ['model','gloss','wishes','engineLocal','engineKaggle','auto','night'])el(id).addEventListener('change',planChanged);
chips.forEach(x=>x.onchange=()=>{pick(langs());prefs();modeUI()});
function marks(s){return (s.match(/⟦\d+⟧/gu)||[]).join(' ')}
const splitMarks=s=>s.split(/⟦\d+⟧/gu);
const readable=s=>s.replace(/(?:\s*⟦\d+⟧\s*)+/gu,' ').trim();
const russian=s=>/\p{Script=Cyrillic}/u.test(s);
// Same rule as ilt_local_leftover(): languages written in Cyrillic cannot be checked this way.
const leftover=(s,lang)=>!/^(uk|be|bg|sr|mk|kk|ky|mn|tg|tt|ba|cv)(-|$)/.test(lang)&&russian(s);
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
 const pairs=el('gloss').value.split(/\r?\n/).map(x=>{
  const own=x.match(/^\s*([a-z]{2}(?:-[a-z]{2,4})?)\s*:\s*(.+)$/i);
  return own?own[1].toLowerCase()===o.lang?own[2]:'':x;
 }).map(x=>x.split('=').map(y=>y.trim())).map(([a,b])=>[a,b||a])
 .filter(([a,b])=>a&&b&&s.toLowerCase().includes(a.toLowerCase())).slice(0,12);
 const hints=[];
 s=comparisons(s);
 if(pairs.length)hints.push('Terminology:\n'+pairs.map(([a,b])=>a+' translates to '+b).join('\n').slice(0,650));
 if(el('wishes').value.trim())hints.push(el('wishes').value.trim());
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
 let first=null;
 for(let attempt=0;attempt<2;attempt++){
  try{
   const value=await translate(s,job.language,k,attempt===0);
   if(!attempt&&leftover(value,q.lang)){first=value;say('В ответе остались русские слова. Повторяю запрос…');continue}
   return value;
  }catch(e){
   if(first!==null)return first;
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
 }catch(e){if(e instanceof TypeError||ctrl.signal.aborted)throw Error('Нет ответа модели. Проверьте llamafile и доступ браузера к локальной сети. Вариант через файл описан в «Инструкции».');throw e}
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
 if(conflict(r))return;
 if(q.redo&&job.terms?.length)q.reserved=[...new Set([...(q.reserved||[]),...job.terms])];
 advance(true);
}
async function run(){
 pendingKey=null;el('fix').hidden=true;
 if(!q){
 const f=fields.filter(x=>x.checked).map(x=>x.value);
 if(!f.length||!el('type').value||!el('count').checkValidity()||!el('start').checkValidity()||!el('count').value||!el('start').value)throw Error('Выберите поля и тип материала. Начальный ID от 1, количество от 0.');
 if(!el('lang').value)throw Error('Выберите язык перевода.');
 await planSave(el('auto').checked);pick(langs());
 el('jump').hidden=true;prefs();el('empty').textContent='Загружаю фрагменты…';el('stats').textContent='';el('progress').value=0;say('Загружаю материалы…');
 const config={...options(),engine:'local',single:singleId&&el('type').value===singleType&&Number(el('start').value)===singleId?singleId:0,scan:true,seen:0,night:el("night").checked,errors:0,redo:el("redo").checked,ms:0,chars:0,type:el('type').value,lang:el('lang').value,next:langs().slice(1),fields:f,auto:el('auto').checked,start:el('start').value,count:el('count').value,pos:0,saved:0,ids:[]};
 termMemory.clear();q=config;
 if(q.single){q.ids=[q.single];q.last=true}
 persist();
 }
 if(q.batch&&batch?.id!==q.batch)throw Error('Выберите kaggle-result.json ещё раз, чтобы продолжить загрузку.');
 if(q.engine&&q.engine!=='local')throw Error('Это старая очередь. Нажмите «Сбросить» и создайте локальную. Сохранённые переводы останутся в WordPress.');
 ui();el('status').scrollIntoView?.({block:'nearest'});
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
 if(q.batch){
  const ready=batchAnswers(id);
  if(!ready){q.unmatched=(q.unmatched||0)+1;advance(false);continue}
  answers={...ready,...answers};
 }
 let issue=job?.manual?'Исходник изменился после ручной правки. Сравните перевод.':'';
 for(const [i,[k,s]] of items.entries()){
 if(pause)return say('Пауза. Готовые фрагменты останутся в этой вкладке.');
 if(!(k in answers)&&job.terms?.includes(k)&&termMemory.has(k))answers[k]=termMemory.get(k);
 if(!q.batch&&k in answers&&!valid(k)&&!edited.has(k)&&marks(s)){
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
  if(!issue&&Object.values(answers).some(v=>leftover(v,q.lang)))issue='В переводе остались русские слова.';
  if(q.night||issue)await sendDraft(issue);
  else await save();
  continue;
 }
 return review();
 }
 if(!q.single&&!q.batch&&q.type==='__all'&&q.fields.includes('bundle')){
  if(!await runShared())return;
 }
 const total=(q.seen||0)+q.pos;
 el('progress').max=1;el('progress').value=1;
 el('jump').hidden=!(q.errors||q.commonDrafts||q.night&&q.saved);
 el('meta').textContent=modeLabel();el('empty').textContent='Очередь обработана.';
 el('title').textContent='Очередь завершена';el('stats').textContent='';
 say('Просмотрено '+total+' · '+(q.night?'в проверке ':q.auto?'опубликовано ':'сохранено ')+q.saved+' · '+(q.auto?'на проверку с ошибками ':'из них с ошибками ')+(q.errors||0)+' · пропущено '+(total-q.saved-(q.auto?q.errors||0:0))+'.');
 if(q.unmatched)say(el('status').textContent+' Исходник изменился или перевод неполный · '+q.unmatched+'. Выгрузите их новым заданием.');
 if(q.commonSaved||q.commonDrafts||q.commonKept)say(el('status').textContent+' Общие строки · опубликовано '+(q.commonSaved||0)+' · в словаре на проверке '+(q.commonDrafts||0)+(q.commonKept?' · оставлен прежний перевод '+q.commonKept:'')+'.');
 if(q.next?.length||q.report){
  const report=[...(q.report||[]),langName(q.lang)+'. '+el('status').textContent];
  if(q.next?.length){
   const [lang,...next]=q.next;
   q={...q,lang,next,report,review:q.review||!el('jump').hidden,ids:q.single?[q.single]:[],last:!!q.single,pos:0,saved:0,seen:0,errors:0,ms:0,chars:0,cursor:0,end:0,changed:null,reserved:[],commonSaved:0,commonDrafts:0,commonKept:0,unmatched:0};
   el('lang').value=lang;termMemory.clear();persist();return run();
  }
  say(report.join(' '));if(q.review)el('jump').hidden=false;
 }
 const openReview=q.single&&!q.report&&(q.errors||q.night&&q.saved);
 const item={id:q.single,type:q.type,lang:q.lang};
 q=null;persist();pick(langs());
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
// The old translations are not kept anywhere.
const replaceOk=()=>!el('auto').checked||!el('redo').checked||confirm('Заменить готовые переводы новыми без проверки? Вернуть старые нельзя. Ручные правки останутся.');
el('run').onclick=()=>(q||replaceOk())&&task(async()=>{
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
 q=null;batch=null;persist();pick(langs());clear();el('empty').textContent='Здесь появятся оригинал и перевод каждого фрагмента.';el('meta').textContent='';el('progress').value=0;ui();el('stats').textContent='';modeUI();say('Выберите параметры нового запуска.');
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
// Batch translation on a remote GPU: one file with every prompt out, one file with answers back.
let batch=null;
function download(name,data){
 const a=document.createElement('a');a.download=name;a.href=URL.createObjectURL(new Blob([JSON.stringify(data)],{type:'application/json'}));a.click();setTimeout(()=>URL.revokeObjectURL(a.href),3000);
}
function batchItem(s,k){
 const {messages,max_tokens}=body(s,job.language,k);
 return {s,messages,max_tokens};
}
// Settings of a Kaggle job, checked once for the file export and the automatic run.
function batchPlan(){
 if(q)throw Error('Сначала завершите или сбросьте текущую очередь.');
 const o=options(),chosen=fields.filter(x=>x.checked).map(x=>x.value);
 if(!o.model.startsWith('Hy-MT'))throw Error('Для Kaggle выберите версию Hy-MT на шаге 1.');
 if(!o.lang||!chosen.length||!el('count').checkValidity()||!el('start').checkValidity())throw Error('Проверьте язык, количество и начальный ID.');
 prefs();
 const limit=Number(el('count').value),plan={type:el('type').value,lang:o.lang,fields:chosen,redo:el('redo').checked};
 const {model,messages,max_tokens,stream,...sampling}=body('');
 return {limit,plan,model:o.model,target:names[o.lang]||el('lang').selectedOptions[0].textContent.split(' · ')[0],sampling};
}
// Reads every untranslated post of the plan; add() receives its prompts and dictionary keys.
async function collect({plan,limit},add){
 let id=Number(el('start').value)||1,end=0,seen=0,found=0;
 const full=()=>limit>0&&found>=limit;
 const only=singleId&&id===singleId?singleId:0;
 try{
  while(!full()){
   const page=only?{ids:[only],end:only}:await wp('scan',{...plan,night:true,id,end});
   if(!page.ids.length)break;
   end=page.end;id=Number(page.ids.at(-1))+1;
   for(const post of page.ids){
    if(full())break;
    job=await wp('read',{...plan,night:true,id:post});
    say('Готовлю задание · просмотрено '+(++seen)+' · в задании '+found);
    if(job.exists||job.skip)continue;
    const items=Object.entries(job.strings);
    if(!items.length)continue;
    found++;
    await add({id:Number(post),items:Object.fromEntries(items.map(([k,s])=>[k,batchItem(s,k)]))},job.terms||[]);
   }
   if(id>end)break;
  }
 }finally{job=null}
}
el('batchExport').onclick=()=>task(async()=>{
 const set=batchPlan(),{plan,model,target,sampling}=set,posts=[];
 await collect(set,post=>posts.push(post));
 if(!posts.length)return say('Нет материалов для перевода.');
 download('kaggle-job-'+plan.lang+'-'+plan.type.replace(/^_+/,'')+'.json',{v:1,id:plan.lang+'-'+Date.now(),...plan,model,target,sampling,posts});
 say('Задание скачано · материалов '+posts.length+'.');
});
function batchAnswers(id){
 const items=batch.posts.get(Number(id));
 if(!items||Object.entries(job.strings).some(([k,s])=>items[k]?.s!==s||typeof items[k].t!=='string'))return null;
 return Object.fromEntries(Object.keys(job.strings).map(k=>{
  try{return [k,clean(items[k].t)]}catch{return [k,'']}
 }));
}
el('batchImport').onchange=e=>task(async()=>{
 const file=e.target.files[0];e.target.value='';if(!file)return;
 const data=JSON.parse(await file.text());
 if(data?.v!==1||!data.id||!data.lang||!data.type||!Array.isArray(data.fields)||!Array.isArray(data.posts)||!data.posts.length||data.posts.some(p=>!Number.isSafeInteger(p?.id)||!p.items))throw Error('Это не результат Kaggle или в нём нет готовых материалов.');
 if(q&&q.batch!==data.id)throw Error('Сначала завершите или сбросьте текущую очередь.');
 if(!q){
  el('lang').value=data.lang;el('type').value=data.type;
  if(el('lang').value!==data.lang||el('type').value!==data.type)throw Error('Язык или тип материалов из файла не включён в настройках.');
  const auto=el('auto').checked;
  if(auto&&inactive())throw Error('Для публикации включите язык в ILUHIN TOOLS или выберите «Проверка».');
  if(auto&&!confirm('Опубликовать переводы без проверки? Материалов в файле — '+data.posts.length+'.'+(data.redo?' Они заменят готовые, вернуть старые нельзя.':'')))return;
  singleId=0;el('jump').hidden=true;termMemory.clear();
  q={...options(),model:data.model,engine:'local',batch:data.id,scan:false,seen:0,night:!auto,auto,redo:!!data.redo,errors:0,ms:0,chars:0,type:data.type,lang:data.lang,fields:data.fields,start:'1',count:'0',pos:0,saved:0,ids:data.posts.map(p=>p.id)};
 }
 // A later run of the same job may hold more finished posts.
 q.ids=[...new Set([...q.ids,...data.posts.map(p=>p.id)])];
 batch={id:data.id,posts:new Map(data.posts.map(p=>[p.id,p.items]))};
 persist();await run();
});
// The dictionary is redone only with the whole site, not with a limited part of it.
const everything=({count,start})=>!Number(count)&&Number(start)<=1;
async function runShared(){
 el('title').textContent='Шаблоны и интерактивные блоки';
 el('meta').textContent=modeLabel()+' · '+q.lang.toUpperCase();
 say('Проверяю общие тексты…');
 const again=q.auto&&q.redo&&everything(q),data=await wp('uiScan',{sharedOnly:true,again});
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
  if(row.published&&row.issue)row.v='Оставлен прежний перевод. '+row.issue;
  el('output').textContent=row.v||row.issue;
  const pair=document.createElement('div');pair.className='pair';
  for(const s of [row.s,row.v||row.issue]){
   const cell=document.createElement('div');cell.textContent=s;pair.append(cell);
  }
  el('review').prepend(pair);
  if(el('review').childElementCount>12)el('review').lastElementChild.remove();
  el('live').hidden=true;progress.value=i+1;
  if(again)q.reserved=[...(q.reserved||[]),k]; // finished strings are offered again after a pause
  if(row.published){const kind=row.issue?'commonKept':'commonSaved';q[kind]=(q[kind]||0)+1}
  else q.commonDrafts=(q.commonDrafts||0)+1;
  persist();
 }
 el('empty').hidden=!!batch.length;
 return true;
}

// Automatic Kaggle run: this tab prepares the texts, then the site works on its own.
let kg=iluq.kaggle||{user:'',run:null},kgTimer=0,kgBusy=false,kgProblem='';
const kgActive=()=>['queued','running','importing'].includes(kg.run?.state);
// Seconds left by the last answer of the site, counted down on this computer.
const kgEta=()=>{const eta=kg.run?.progress?.eta;return eta==null?null:Math.max(0,eta-(Date.now()-(kg.got??=Date.now()))/1000)};
const clock=s=>{s=Math.round(s);const h=Math.floor(s/3600),two=n=>String(n).padStart(2,'0');return (h?h+':':'')+two(Math.floor(s%3600/60))+':'+two(s%60)};
function kgClock(){
 const p=kg.run?.progress,box=el('kgTime'),eta=kgEta();
 box.hidden=kg.run?.state!=='running';
 if(box.hidden)return;
 const mins=Math.max(1,Math.round((kg.run.age||0)/60)),passed='всего прошло '+(mins<60?'':Math.floor(mins/60)+' ч ')+mins%60+' мин';
 box.textContent=(!p?'Время этой части появится, когда Kaggle начнёт переводить'
  :p.percent>=100?'Перевод готов, Kaggle сохраняет результат'
  :eta===null?'Считаю оставшееся время'
  :eta<=60?'Приблизительно осталось 01:00, уточняю'
  :'Приблизительно осталось '+(kg.run.round>1||kg.run.more?'до конца этой части ':'')+clock(eta))+' · '+passed+(p?.later?' · ещё '+p.later+' пойдут следующим запуском':'');
}
setInterval(kgClock,1000);
function kaggleUI(){
 const r=kg.run,on=kgActive(),left=r?.left||0,total=(r?.posts||0)+(r?.strings||0);
 el('kgRun').hidden=on;el('kgRun').disabled=busy||kgBusy||!!q||!kg.user||!langs().length||el('run').dataset.unavailable==='1';
 el('kgRun').textContent=goLabel();
 el('kgStop').hidden=!on;el('kgRetry').hidden=!(r?.state==='failed'&&left);
 el('kgStop').disabled=el('kgRetry').disabled=kgBusy||busy;
 for(const id of ['kgConnect','kgCheck','kgForget'])el(id).disabled=kgBusy||busy;
 const k=engine()==='kaggle';
 el('kgForm').hidden=!k||!!kg.user;el('kgAccount').hidden=!k||!kg.user;el('kgNote').hidden=!k||!el('kgNote').textContent;
 el('kgUser').textContent=kg.user?'Подключён аккаунт '+kg.user:'';
 const link=el('kgLink');link.hidden=!r?.url||!(on||r.state==='failed'||r.state==='stopped');
 if(r?.url)link.querySelector('a').href=r.url;
 if(busy||kgBusy&&!r)return;
 const s=r?.stats||{},p=r?.progress,ready=p?Math.min(total,total-left+p.ready):0;
 const sum='Опубликовано '+(s.saved||0)+' · на проверке '+(s.review||0)+(s.skipped?' · уже готово '+s.skipped:'')+(s.kept?' · оставлен прежний перевод '+s.kept:'')+(s.changed?' · исходник изменился '+s.changed:'')+(s.failed?' · не удалось '+s.failed:'')+'.';
 const size=[r?.posts&&'материалов '+r.posts,r?.strings&&'общих строк '+r.strings].filter(Boolean).join(', ');
 const saved=total-left,count=n=>n.toLocaleString('ru-RU'),many=r?.round>1||r?.more;
 const stored=saved?' · сайт уже забрал '+count(saved)+' из '+count(total):' · '+size;
 const text={
  queued:'Отправляю на Kaggle'+(saved?' следующую часть':'')+stored+'.',
  running:(p?'Kaggle переводит':'Запуск на Kaggle')+(many?' · часть '+r.round+(r.more?'':', последняя'):'')+(p?' · готово '+count(ready)+' из '+count(total)+' · '+Math.floor(100*ready/(total||1))+'%':'')+(p?'':stored)+'. Вкладку можно закрыть.',
  importing:'Сохраняю на сайт'+(many?' часть '+r.round:'')+' · готово '+count(saved)+' из '+count(total)+'. Вкладку можно закрыть.',
  done:'Готово. '+sum,
  failed:'Перевод остановился. '+(r?.error||'')+' '+sum,
  stopped:'Остановлено. '+sum+' Запуск на Kaggle закончится сам, досрочно его можно прервать на Kaggle.',
  preparing:'Подготовка была прервана. Запустите перевод заново.',
 }[r?.state]||(kg.user?'Держите вкладку открытой, пока готовятся тексты.':'Подключите аккаунт Kaggle на шаге 1.');
 el('kgStatus').textContent=(text+' '+(on&&r.note||'')+' '+kgProblem).trim();el('kgStatus').dataset.state=r?.state||'';
 const bar=el('kgProgress');bar.hidden=!on;
 // The bar covers the whole task; without a value it only shows that something is going on.
 if(saved||p){bar.max=total||1;bar.value=Math.max(saved,ready)}else bar.removeAttribute('value');
 kgClock();
}
async function kgCall(op,extra={}){
 // Every step except "start" may be repeated safely.
 for(let attempt=0;;attempt++){
  try{
   const r=await fetch(ajaxurl,{method:'POST',body:new URLSearchParams({action:'ilukg',_ajax_nonce:iluq.nonce,data:JSON.stringify({op,...extra})})});
   if(r.status<500){
    const answer=await r.json().catch(()=>null);
    if(answer===-1)throw Object.assign(Error('Сессия WordPress истекла. Войдите заново и обновите вкладку.'),{final:true});
    if(!answer?.success)throw Object.assign(Error(answer?.data||'Нет ответа WordPress.'),{final:!!answer||r.status>=400});
    return answer.data?.run?{...answer.data,got:Date.now()}:answer.data;
   }
   throw Error('WordPress не отвечает. Код '+r.status+'.');
  }catch(e){
   if(e.final||op==='start'||attempt===3)throw e;
   await new Promise(done=>setTimeout(done,3000*(attempt+1)));
  }
 }
}
async function gzip(text){
 const bytes=new Uint8Array(await new Response(new Blob([text]).stream().pipeThrough(new CompressionStream('gzip'))).arrayBuffer());
 let out='';for(let i=0;i<bytes.length;i+=8192)out+=String.fromCharCode(...bytes.subarray(i,i+8192));
 return btoa(out);
}
const packed=async posts=>typeof CompressionStream==='function'?{gz:await gzip(JSON.stringify(posts))}:{posts};
function kgWatch(){
 clearTimeout(kgTimer);
 if(!kgActive())return;
 kgTimer=setTimeout(async()=>{
  try{if(!kgBusy)kg=await kgCall('status')}catch(e){kg.run.note=e.message}
  ui();repeatUI();if(kg.run?.retry&&!kgActive())await repeatDone(kg.run);
  if(kg.run&&!kgActive()&&!busy)wp('inbox',{state:'ready',page:1}).then(res=>{el('inbox').textContent='Проверка · '+Object.values(res.counts).reduce((a,b)=>a+b,0)}).catch(()=>{});
  kgWatch();
 },kg.run.state==='importing'?1500:10000);
}
async function kgTask(fn){
 if(kgBusy)return;
 kgBusy=true;kgProblem='';ui();
 try{await fn()}catch(e){el('kgNote').textContent=e.message;if(kg.user)kgProblem=e.message}
 finally{kgBusy=false;ui();kgWatch()}
}
const kgHours=n=>n==null?'':' Видеокарта доступна ещё '+n+' ч на этой неделе.';
el('kgConnect').onclick=()=>kgTask(async()=>{
 const input=el('kgToken');el('kgNote').textContent='Проверяю ключ…';
 const r=await kgCall('connect',{token:input.value});
 input.value='';kg=r;el('kgNote').textContent='Kaggle подключён.'+kgHours(r.quota);
});
el('kgCheck').onclick=()=>kgTask(async()=>{
 el('kgNote').textContent='Проверяю связь…';kg=await kgCall('check');el('kgNote').textContent='Связь есть.'+kgHours(kg.quota);
});
el('kgForget').onclick=()=>{
 if(confirm('Удалить ключ Kaggle с сайта?'))kgTask(async()=>{kg=await kgCall('forget');el('kgNote').textContent='Ключ удалён с сайта. На Kaggle он действует, пока вы его не отзовёте.'});
};
el('kgStop').onclick=()=>{
 if(confirm('Остановить перевод? Уже сохранённое останется.'))kgTask(async()=>{kg=await kgCall('stop')});
};
el('kgRetry').onclick=()=>kgTask(async()=>{kg=await kgCall('retry')});
el('kgRun').onclick=()=>{
 if(!replaceOk())return;
 let problem='';
 const show=text=>{el('kgStatus').dataset.state='';el('kgStatus').textContent=text};
 return task(async()=>{
  try{
   kgProblem='';
   const codes=langs(),first=batchPlan(),trust=el('auto').checked;
   show('Готовлю тексты. Не закрывайте вкладку…');
   await planSave(trust);
   kg=await kgCall('start',{...first.plan,langs:codes,trust,model:first.model,sampling:first.sampling});
   const run=kg.run.id;let n=0,buffer=[],size=0,found=0;
   for(const code of codes){
   el('lang').value=code;
   const set=batchPlan(),{plan,target}=set,terms=new Set(),where=codes.length>1?langName(code)+'. ':'';
   const flush=async kind=>{
    if(!buffer.length)return;
    await kgCall('add',{run,n,kind,lang:code,target,...await packed(buffer)});n++;buffer=[];size=0;
   };
   const push=async(kind,row)=>{
    const length=JSON.stringify(row).length;
    if(size&&size+length>200000)await flush(kind);
    buffer.push(row);size+=length;
   };
   await collect(set,async(post,keys)=>{
    keys.forEach(k=>terms.add(k));found++;show(where+'Готовлю тексты. Не закрывайте вкладку… Материалов '+found);
    await push('post',post);
   });
   await flush('post');
   if(plan.type==='__all'&&!singleId&&plan.fields.includes('bundle')){
    show(where+'Готовлю меню и подписи. Не закрывайте вкладку…');
    const rows=new Map();let after=0;
    do{
     const page=await wp('uiScan',{lang:plan.lang,after,again:trust&&plan.redo&&everything({count:set.limit,start:el('start').value})});
     for(const [k,r] of Object.entries(page.rows))if(!r.rev&&!terms.has(k))rows.set(k,r.s);
     after=page.next;
    }while(after);
    let id=0;
    for(const s of rows.values()){const {messages,max_tokens}=body(s,target);await push('ui',{id:++id,items:{t:{s,messages,max_tokens}}})}
    await flush('ui');
   }
   }
   if(!n){kg=await kgCall('stop');kg.run=null;problem='Всё уже переведено или ждёт проверки. Новых текстов нет.';return}
   kg=await kgCall('launch',{run});
  }catch(e){problem=e.message}
  finally{pick(langs())}
 }).then(()=>{if(problem){show(problem);el('kgStatus').dataset.state='failed'}say('');kgWatch()});
};

const params=new URLSearchParams(location.search);
let singleId=Number(params.get('material')),singleType=params.get('kind');
if((q&&!['dictionary','review'].includes(params.get('view')))||!Number.isSafeInteger(singleId)||singleId<=0||![...el('type').options].some(o=>o.value===singleType&&singleType!=='__all')||![...el('lang').options].some(o=>o.value===params.get('target')))singleId=0;
if(!q)el(iluq.trust?'auto':'night').checked=true;
if(singleId&&!q){
 el('type').value=singleType;el('count').value=1;el('start').value=singleId;
 pick([params.get('target')]);
}
function modeLabel(){
 return el('auto').checked?'Полное доверие':el('night').checked?'Проверка':'По одному';
}
const goLabel=()=>el('auto').checked?'Перевести и опубликовать':el('night').checked?'Перевести и проверить':'Начать по одному';
el(q||(iluq.engine||(iluq.kaggle?.user?'kaggle':'local'))!=='kaggle'?'engineLocal':'engineKaggle').checked=true;
if(['queued','running','importing'].includes(iluq.kaggle?.run?.state)&&!q)el('engineKaggle').checked=true;
if(q?.batch)el('filesBox').hidden=false;
if(!el('filesBox').hidden)el('engineLocal').checked=true;
function inactive(){return el('lang').selectedOptions[0]?.dataset.active==='0'}
function modeUI(){
 const trust=el('auto').checked;
 const n=el('count').value;
 const scope=el('type').value,chosen=langs();
 const hiddenLangs=trust?chosen.filter(code=>chips.some(x=>x.value===code&&x.dataset.active==='0')):[];
 const shared=scope==='__all';
 el('summary').textContent=!chosen.length?'Отметьте хотя бы один язык на шаге 3.':
 (singleId?'Только материал № '+singleId:document.querySelector('[data-scope="'+scope+'"] strong')?.firstChild.textContent.trim()||'')+
 (shared&&!singleId?' с меню и подписями':'')+' → '+chosen.map(langName).join(', ')+'. '+
 (Number(n)>0&&!singleId?'Не больше '+n+' на каждый язык. ':'')+
 (!el('redo').checked?'Готовые переводы пропускаются.':
  (trust?'Готовые переводы будут сделаны заново и сразу заменят старые.':'Готовые переводы будут сделаны заново.')+
  (trust&&shared&&!singleId&&everything({count:n,start:el('start').value})?'':' Готовые меню, подписи и метки останутся прежними.'))+
 (hiddenLangs.length?' После публикации на сайте появятся '+hiddenLangs.map(langName).join(', ')+'.':'');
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
for(const id of ['manualmode','count'])el(id).addEventListener('change',modeUI);
el('count').oninput=normalSelection;
if(q){
 meter(0,0);el('meta').textContent='Очередь на паузе';el('title').textContent='Продолжить перевод';
 for(const id of ['type','start','count'])el(id).value=q[id];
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
 el('prev').disabled=page===1;el('next').disabled=page>=pages;repeatUI()}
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
 el('repeat').hidden=el('repeatKg').hidden=el('defer').hidden=!!data.applied;
 el('warning').textContent=data.applied?'Этот перевод уже сохранён в ILUHIN TOOLS и совпадает с черновиком. Можно убрать его из проверки.':[data.stale?'Исходник или перевод изменился. Перед применением повторите перевод.':'',data.issue,data.ignored.length?'Уже принятые общие термины пропущены.':''].filter(Boolean).join(' ');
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
// Second translation of the open draft. When one system is unavailable, the other one takes over.
const modelDown=e=>e.message.startsWith('Нет ответа модели')||e.message.startsWith('llamafile');
async function withDraft(fn){
 const prev=job,args={...selected,rev:card.rev};
 try{
  job=await wp('retryRead',args);
  if(!Object.keys(job.strings).length)throw Error('Нет доступных полей для повторного перевода. Проверьте уже принятые переводы.');
  await fn(args);
 }finally{job=prev;retryProfile=null}
}
const repeatLocal=()=>withDraft(async args=>{
 const items=Object.entries(job.strings),next={};
 retryProfile={...options(),lang:selected.lang};
 for(const [i,[k,s]] of items.entries()){
  note('Повторный перевод · '+(i+1)+' из '+items.length);
  next[k]=await translate(s,job.language,k,false);
  if(!complete(s,next[k]))next[k]=await restoreText(k,i,next[k]);
  if(!complete(s,next[k]))throw Error('Ответ неполный. Предыдущий черновик сохранён.');
 }
 await wp('replace',{...args,hash:job.hash,answers:next,model:retryProfile.model});
 dirty=false;await openCard(selected);
});
const repeatKaggle=()=>withDraft(async args=>{
 if(kgBusy)throw Error('Kaggle занят. Повторите через минуту.');
 kgBusy=true;note('Отправляю на Kaggle…');
 try{
  const current=options();
  retryProfile={...current,lang:selected.lang,model:current.model.startsWith('Hy-MT')?current.model:'Hy-MT2-7B'};
  const {model,messages,max_tokens,stream,...sampling}=body('',job.language);
  const items=Object.fromEntries(Object.entries(job.strings).map(([k,s])=>[k,batchItem(s,k)]));
  const lang=selected.lang,id=Number(selected.id);
  const started=await kgCall('start',{type:selected.type,langs:[lang],fields:card.fields,redo:true,model,sampling,retry:{id,rev:args.rev}});
  const run=started.run.id;
  await kgCall('add',{run,n:0,kind:'post',lang,target:names[lang]||job.language,...await packed([{id,items}])});
  kg=await kgCall('launch',{run});
 }finally{kgBusy=false;ui()}
 kgWatch();
});
async function repeatWith(first){
 if(busy)throw Error('Поставьте текущую очередь на паузу перед повторным переводом.');
 const local=first==='local';
 if(!confirm((local?'Перевести заново на локальной модели ('+el('model').value+')? Если она не ответит, тексты уйдут на Kaggle.':'Перевести заново на Kaggle? Это займёт несколько минут. Если Kaggle недоступен, попробую локальную модель.')+' Готовый результат заменит черновик с правками.'))return;
 await withDraft(()=>{}); // a changed draft is not a reason to switch systems
 let problem;repeatWhy='';
 try{await (local?repeatLocal:repeatKaggle)();if(local)note('Новый перевод сохранён на проверку.');return}
 catch(e){if(local&&!modelDown(e))throw e;problem=e.message}
 if(!local)return localInstead(problem);
 try{await repeatKaggle();repeatWhy='Локальная модель не ответила. '}catch(e){throw Error(problem+' Kaggle тоже недоступен. '+e.message)}
}
async function localInstead(problem){
 try{await repeatLocal();note('Kaggle недоступен. '+problem+' Перевела локальная модель, черновик обновлён.')}
 catch(e){throw Error('Kaggle недоступен. '+problem+' Локальная модель не помогла. '+e.message+' Прежний черновик сохранён.')}
}
el('repeat').onclick=()=>boxTask(()=>repeatWith('local'));
el('repeatKg').onclick=()=>boxTask(()=>repeatWith('kaggle'));
let repeatWhy='';
const repeatPending=()=>!!card&&kgActive()&&kg.run.retry?.rev===card.rev;
function repeatUI(){
 if(!card||boxBusy)return;
 const pending=repeatPending(),on=kgActive();
 el('repeatKg').disabled=on;el('repeatKg').title=on?'Kaggle уже переводит. Дождитесь окончания.':'';
 el('pairs').querySelectorAll('textarea').forEach(x=>x.readOnly=!!card.applied||pending);
 if(pending)note(repeatWhy+'Kaggle переводит эту запись · прошло '+Math.max(1,Math.round((kg.run.age||0)/60))+' мин'+(kgEta()>60?' · приблизительно осталось '+Math.ceil(kgEta()/60)+' мин':'')+'. Вкладку можно закрыть, результат появится здесь. '+(kg.run.note||''));
}
// The Kaggle run of a single draft has ended while this page was open.
async function repeatDone(run){
 if(!card||run.retry.rev!==card.rev||el('box').hidden)return;
 await boxTask(async()=>{
  if(run.state==='stopped')return note('Повтор остановлен. Прежний черновик сохранён.');
  if(run.state==='failed'){
   kg=await kgCall('stop');
   if(busy)throw Error('Kaggle недоступен. '+run.error+' Прежний черновик сохранён.');
   return localInstead(run.error);
  }
  if(!run.stats.review)return note(run.stats.changed?'Материал изменился, пока Kaggle переводил. Откройте карточку заново.':'Kaggle вернул неполный перевод. Прежний черновик сохранён.');
  dirty=false;await openCard(selected);note('Новый перевод с Kaggle готов. Проверьте его.');
 });
}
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
 const result=await wp(publish?'uiPublish':'uiDraft',{lang,source:r.s,value:r.v||'',rev:r.rev||'',edited:!!r.changed,issue:r.issue||'',again:!!r.again});
 if(result.skip||result.published)r.published=true;
 else Object.assign(r,result);
 r.changed=false;
}
async function siteTranslate(r,trust,lang=siteLang.value){
 const language=[...siteLang.options].find(o=>o.value===lang).textContent.split(' · ')[0];
 retryProfile=siteProfile(lang);
 let answer='',issue='';
 try{answer=await translate(r.s,language,null,false)}catch(e){
  if(e.message.startsWith('Нет ответа модели')||e.message.startsWith('llamafile'))throw e;
  issue=e.message;
 }finally{retryProfile=null}
 await siteStore(r,answer,issue,trust,lang);
}
const siteProfile=lang=>({...options(),lang});
async function siteStore(r,value,issue,trust,lang){
 if(!issue){
  if(value===r.s)issue='Ответ совпал с оригиналом.';
  else if(leftover(value,lang))issue='В переводе остались русские слова.';
  if(!complete(r.s,value)||new TextEncoder().encode(value).length>12000){issue='Проверьте ответ модели.';value=''}
 }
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
// The dictionary goes to Kaggle in the same format as posts: one string is one "post".
el('siteExport').onclick=()=>siteTask(async()=>{
 const lang=siteLang.value,rows=strings.filter(siteNew);
 if(!rows.length)throw Error('Сначала найдите непереведённые строки.');
 retryProfile=siteProfile(lang);
 try{
  if(!retryProfile.model.startsWith('Hy-MT'))throw Error('Для Kaggle выберите версию Hy-MT на шаге 1.');
  const target=names[lang]||siteLang.selectedOptions[0].textContent.split(' · ')[0];
  const {model,messages,max_tokens,stream,...sampling}=body('',target);
  const posts=rows.map((r,i)=>{
   const {messages,max_tokens}=body(r.s,target);
   return {id:i+1,items:{t:{s:r.s,messages,max_tokens}}};
  });
  download('kaggle-job-'+lang+'-ui.json',{v:1,id:lang+'-ui-'+Date.now(),type:'ui',lang,fields:[],redo:false,model,target,sampling,posts});
  siteSay('Задание скачано · строк '+posts.length+'.');
 }finally{retryProfile=null}
});
el('siteImport').onchange=e=>siteTask(async()=>{
 const file=e.target.files[0];e.target.value='';if(!file)return;
 const data=JSON.parse(await file.text()),lang=siteLang.value,trust=el('siteMode').value==='trust';
 if(data?.v!==1||data.type!=='ui'||!Array.isArray(data.posts))throw Error('Это не результат Kaggle для общих строк.');
 if(data.lang!==lang)throw Error('Файл для языка '+String(data.lang).toUpperCase()+'. Выберите его и найдите строки заново.');
 const ready=new Map(data.posts.map(p=>[p.items?.t?.s,p.items?.t?.t]));
 const rows=strings.filter(r=>siteNew(r)&&typeof ready.get(r.s)==='string');
 if(!rows.length)throw Error('Нет подходящих строк. Сначала найдите непереведённые строки.');
 if(trust){checkActive();if(!confirm('Опубликовать строки без проверки? Количество — '+rows.length+'.'))return}
 const progress=el('siteProgress');progress.hidden=false;progress.max=rows.length;progress.value=0;
 for(const [i,r] of rows.entries()){
  if(sitePause)break;
  siteSay('Сохраняю '+(i+1)+' из '+rows.length);
  let answer='',issue='';
  try{answer=clean(ready.get(r.s))}catch(error){issue=error.message}
  await siteStore(r,answer,issue,trust,lang);progress.value=i+1;
 }
 const saved=rows.filter(r=>r.published).length;
 siteSay((sitePause?'Пауза':'Готово')+' · в словаре '+saved+' · на проверку '+(progress.value-saved)+' · осталось '+(rows.length-progress.value));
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
 el(engine()==='kaggle'?'kgRun':'run').click();
}
ui();kgWatch();
window.addEventListener("beforeunload",event=>{
 if(!busy&&!siteBusy&&!boxBusy&&!dirty&&!strings.some(row=>row.changed))return;
 event.preventDefault();event.returnValue="";
});
})();

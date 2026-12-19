(()=>{
'use strict';
const {labels,notes,lang}=iluqScenes;
const svg=(name,attrs,parent)=>{
 const node=document.createElementNS('http://www.w3.org/2000/svg',name);
 for(const [k,v] of Object.entries(attrs))node.setAttribute(k,v);
 parent.append(node);return node;
};
function fit(node,width){
 node.removeAttribute('textLength');
 if(node.getComputedTextLength()>width){
  node.setAttribute('lengthAdjust','spacingAndGlyphs');node.setAttribute('textLength',width);
 }
}
function lines(text){
 if(text.split('\n').length===4)return text.split('\n');
 const words=text.trim().split(/\s+/u),out=[];
 if(words.length<4){
  const chars=Array.from(text),n=Math.ceil(chars.length/4);
  return [0,1,2,3].map(i=>chars.slice(i*n,(i+1)*n).join(''));
 }
 for(let i=4;i>1;i--){
  const target=words.join(' ').length/i;
  let row=words.shift();
  while(words.length>=i&&row.length+words[0].length/2<target)row+=' '+words.shift();
  out.push(row);
 }
 return [...out,words.join(' ')];
}
function start(){
 const active=()=>!document.documentElement.lang||document.documentElement.lang.split(/[-_]/)[0]===lang.split(/[-_]/)[0];
 for(const letter of document.querySelectorAll('.ilu-letter')){
  const nodes=[...letter.querySelectorAll('text')];
  const index=['Илья, спасибо!','Илья, у нас заказ!','Спасибо за терпение!','Илья, всё работает!'];
  const render=()=>{
   const text=notes[index.indexOf(nodes[0]?.textContent.trim())];
   if(!text||!active())return;
   const rows=lines(text);
   observer.disconnect();
   nodes.forEach((node,i)=>{node.textContent=rows[i]||'';fit(node,392)});
   watch();
  };
  const observer=new MutationObserver(render);
  const watch=()=>observer.observe(letter,{childList:true,characterData:true,subtree:true});
  watch();render();
  document.fonts?.ready.then(()=>nodes.forEach(n=>fit(n,392)));
 }
 for(const group of document.querySelectorAll('.ilu-device-ru')){
  group.querySelectorAll('text').forEach((n,i)=>{
   if(labels[i+7]&&active()){n.textContent=labels[i+7];fit(n,i?63:40)}
  });
 }
 // A removable ruled insert keeps the photograph and the theme's hover animation intact.
 if(!labels.slice(0,7).every(Boolean))return;
 document.querySelectorAll('.ilu-scene--prices img[data-ink-ru]').forEach((img,i)=>{
  const layer=svg('svg',{viewBox:'0 0 543 724',preserveAspectRatio:'none','aria-hidden':'true',class:'ilu-art iluq-sheet'},img.parentNode);
  layer.style.cssText='background:transparent;pointer-events:none;position:absolute;inset:0;width:100%;height:100%';
  const id='iluq-page-'+i;
  const gradient=svg('linearGradient',{id,x1:0,y1:0,x2:1,y2:1},svg('defs',{},layer));
  ['#cab69f','#ead9c5','#dbc6af'].forEach((color,j)=>svg('stop',{offset:j/2,'stop-color':color},gradient));
  const g=svg('g',{transform:'matrix(1 .12 -.205 1 88 71)'},layer);
  svg('rect',{x:3,y:4,width:381,height:418,rx:4,fill:'#513527',opacity:.25},g);
  svg('rect',{width:381,height:418,rx:4,fill:'url(#'+id+')',stroke:'#c7b199'},g);
  for(const y of [62,108,154,200,246,292,338])svg('path',{d:'M14 '+y+'h352',stroke:'#694b35',opacity:y===338?.72:.22},g);
  svg('path',{d:'M220 15V385M332 15V338',stroke:'#856f59',opacity:.33},g);
  const pen=svg('g',{style:'font:30px IluCaveat,cursive;fill:#49362b'},g);
  const write=(x,y,v,w)=>{const t=svg('text',{x,y},pen);t.textContent=v;fit(t,w);document.fonts?.ready.then(()=>fit(t,w))};
  [labels[0],'API',...labels.slice(2,7)].forEach((s,j)=>write(24,j===6?379:46+46*j,s,186));
  [labels[1],'6.5','12.0','4.5','3.0','2.0','28.0'].forEach((s,j)=>write(232,j===6?379:46+46*j,s,94));
  for(const y of [79,125,217])svg('path',{d:'M342 '+y+'l6 10 16 -21',fill:'none',stroke:'var(--acc,#d59620)','stroke-width':4,'stroke-linecap':'round'},g);
  svg('path',{d:'M228 387q49 -5 83 -3M232 392l75 -3',fill:'none',stroke:'#664936'},g);
  const sync=()=>layer.style.display=active()?'':'none';
  sync();new MutationObserver(sync).observe(document.documentElement,{attributes:true,attributeFilter:['lang']});
 });
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();

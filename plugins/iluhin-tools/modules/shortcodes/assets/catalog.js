(() => {
  const root = document.querySelector('.ilcat');
  if (!root) return;
  const all = selector => [...root.querySelectorAll(selector)];
  const cards = all('.ic-card');
  const sections = all('.ic-section');
  const filters = all('[data-filter]');
  const search = root.querySelector('input[type=search]');
  const empty = root.querySelector('.ic-empty');
  const status = root.querySelector('.ic-status');
  const key = 'ilus-catalog:' + location.pathname;
  let fav = new Set(), mode = 'grid', group = 'all', timer;
  try {
    const data = JSON.parse(localStorage.getItem(key) || '{}');
    fav = new Set(data.fav || []);
    if (data.mode === 'list') mode = 'list';
  } catch {}
  const persist = () => {
    try { localStorage.setItem(key, JSON.stringify({fav:[...fav],mode})); } catch {}
  };
  const hints = {
    pricing:'прайс пакеты стоимость услуги цена сравнение', goal:'сбор средств процент цель шкала прогресс бар',
    related:'посты статьи рекомендации похожие материалы', schedule:'акция даты видимость период расписание',
    qr:'куар qr код телефон ссылка', countdown:'таймер акция время дата срок дедлайн',
    compare:'до после before after фото сравнение', text_slider:'отзывы слайды цитаты карусель',
    slider:'галерея фото слайды карусель', expand:'скрыть длинный текст раскрыть продолжение',
    accordion:'faq вопросы ответы', app:'скачать файл приложение github гитхаб', button:'ссылка призыв действие',
    code:'код листинг скрипт подсветка скачать файл js php bat reg', discuss:'контакты обратная связь заявка', lightbox:'увеличить изображение фото', quote:'отзыв автор'
  };
  // Small non-interactive samples. Only the constructor loads the full demo and embeds.
  const lines = '<i class="ic-lines"></i>';
  const pic = '<i class="ic-pic"></i>';
  const pill = text => '<b class="ic-pill">'+text+'</b>';
  const samples = {
    pricing:'<em>Старт<b>15 000 ₽</b></em><em class="ic-hot">Бизнес<b>35 000 ₽</b></em>',
    code:'<i class="ic-stack"><small>&lt;/&gt; script.js</small><b>const a = 1;</b></i>',
    button:pill('Написать мне'),discuss:pill('Обсудить проект'),
    countdown:'<em><b>06</b>дней</em><em><b>14</b>часов</em><em><b>32</b>минут</em>',
    app:'<em>↓ &nbsp; Скачать</em><em>▶ &nbsp; Google Play</em>',
    compare:'<i class="ic-split"><b>↔</b></i>',slider:'‹ '+pic+' ›',
    text_slider:'<i class="ic-stack"><b>“ Сайт сделали за неделю ”</b><small>● &nbsp;○ &nbsp;○</small></i>',
    lightbox:'<i class="ic-pic">+</i>',youtube:'<i class="ic-video">▶</i>',
    related:'<i class="ic-stack"><b>Читайте также</b><small>Как выбрать домен &nbsp; →</small><small>Запуск сайта &nbsp; →</small></i>',
    expand:'<i class="ic-stack">'+lines+'<u>Читать дальше ↓</u></i>',
    accordion:'<i class="ic-stack"><em>Сколько стоит? +</em><em>Какие сроки?　　 ＋</em></i>',
    spoiler:'<em>Что входит в услугу?　⌄</em>',
    tabs:'<i class="ic-stack"><b><u>Услуги</u>　 Цены　 Сроки</b>'+lines+'</i>',
    tooltip:'<i class="ic-stack"><b class="ic-dark">Подсказка</b><u>Подробнее</u></i>',
    box:'<i class="ic-stack"><b class="ic-bar">Что входит</b>'+lines+'</i>',
    note:'<em class="ic-note">Акция до конца месяца</em>',row:lines+lines,
    divider:'<i class="ic-rule"></i> Наверх ↑ <i class="ic-rule"></i>',
    spacer:'<i class="ic-gap">↕　40 px</i>',
    quote:'<i class="ic-note">«Внимание к деталям»</i>',
    text_callout:'Проект <b class="ic-good">запущен</b>',heading:'<b class="ic-heading">Как я работаю</b>',
    highlight:'Сделаю <mark>за три дня</mark>',label:'<b class="ic-good">✓ Готово</b>',
    list:'<i class="ic-stack"><b>✓　Дизайн</b><b>✓　Разработка</b><b>✓　Поддержка</b></i>',
    dropcap:'<b class="ic-cap">М</b>'+lines,
    goal:'<i class="ic-stack"><b>18 из 25 мест　　 72%</b><i class="ic-meter"></i></i>',
    qr:'<svg width="66" height="66" viewBox="0 0 25 25" fill="currentColor"><path fill-rule="evenodd" d="M2 2h7v7H2zM3 3v5h5V3zM4 4h3v3H4zM16 2h7v7h-7zM17 3v5h5V3zM18 4h3v3h-3zM2 16h7v7H2zM3 17v5h5v-5zM4 18h3v3H4z"/><path d="M11 2h3v2h-3zM11 6h2v5h-2zM14 9h1v5h-1zM2 11h5v2H2zM8 10h2v5H8zM11 13h2v5h-2zM16 11h4v2h-4zM21 10h2v6h-2zM15 15h4v4h-4zM11 20h2v3h-2zM14 21h5v2h-5zM21 18h2v5h-2z"/></svg>',schedule:'<em>01 дек</em> → <em class="ic-hot">15 дек</em>'
  };
  const normalize = s => s.toLowerCase().replace(/ё/g,'е').replace(/[\[\]\/]/g,'').trim();
  const announce = msg => {
    clearTimeout(timer);
    status.textContent = msg;
    timer = setTimeout(()=>{status.textContent='';},2100);
  };
  const selectStar = card => {
    const star = card.querySelector('.ic-star');
    const on = fav.has(card.dataset.name);
    star.setAttribute('aria-pressed',String(on));
    star.textContent = on ? '★' : '☆';
    star.title = on ? 'Убрать из избранного' : 'В избранное';
    star.setAttribute('aria-label',star.title+' — '+card.querySelector('h4').textContent);
  };
  cards.forEach(card => {
    const tag = card.dataset.name;
    card.querySelector('.ic-sample span').innerHTML = samples[tag] || '';
    const e = window.ILUS_BUILDER?.schema[tag];
    card.dataset.search = normalize([card.querySelector('.ic-info').textContent,'ilu_'+tag,
      e?.child ? 'ilu_'+e.child.tag : '', hints[tag] || '', card.querySelector('.ic-source small')?.textContent || ''].join(' '));
    selectStar(card);
  });
  const matches = (c,k) => k==='all' || (k==='fav' && fav.has(c.dataset.name)) ||
    (k==='new' && c.dataset.new==='1') || c.closest('section').dataset.group===k;
  function refresh() {
    const words = normalize(search.value).split(/\s+/);
    const hits = cards.filter(c=>words.every(w=>c.dataset.search.includes(w)));
    cards.forEach(c=>{ c.hidden = !hits.includes(c) || !matches(c,group); });
    filters.forEach(btn=>{
      btn.setAttribute('aria-pressed',String(btn.dataset.filter===group));
      btn.querySelector('small').textContent = hits.filter(c=>matches(c,btn.dataset.filter)).length;
    });
    sections.forEach(section=>{
      const n = section.querySelectorAll('.ic-card:not([hidden])').length;
      section.hidden = !n;
      section.querySelector('h3 small').textContent=n;
    });
    empty.hidden = cards.some(c=>!c.hidden);
    empty.querySelector('p').textContent = group==='fav' && !fav.size ?
      'Нажмите ☆ на карточке, чтобы сохранить шорткод в этом браузере.' : 'Ничего не найдено. Попробуйте другое слово или раздел.';
    root.classList.toggle('ic-list',mode==='list');
    root.classList.toggle('ic-mixed', ['all','fav','new'].includes(group));
    all('[data-view]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.view===mode)));
  }
  const reveal = (card,open) => {
    card.querySelector('.ic-code').setAttribute('aria-expanded',String(open));
    card.querySelector('.ic-source').hidden=!open;
  };
  search.addEventListener('input',refresh);
  document.addEventListener('keydown',e=>{
    if (document.querySelector('dialog[open]') || e.ctrlKey || e.metaKey || e.altKey) return;
    if (e.key==='/' && !e.target.closest('input,textarea,select,[contenteditable]')) {
      e.preventDefault(); search.focus(); search.select();
    } else if (e.key==='Enter' && e.target===search) {
      const shown = cards.filter(c=>!c.hidden);
      if (shown.length===1) shown[0].querySelector('.ic-open').click();
    }
  });
  root.addEventListener('click',async e=>{
    const btn=e.target.closest('button');
    if (!btn) return;
    const card=btn.closest('.ic-card');
    if (btn.dataset.filter) group=btn.dataset.filter;
    else if (btn.dataset.view) {mode=btn.dataset.view;persist();}
    else if (btn.closest('.ic-empty')) {search.value='';group='all';}
    else if (!card) return;
    else if (btn.matches('.ic-star')) {
      const tag=card.dataset.name;
      if (fav.has(tag)) fav.delete(tag); else fav.add(tag);
      persist();selectStar(card);
      announce(fav.has(tag)?'Добавлено в избранное':'Удалено из избранного');
    } else if (btn.matches('.ic-code')) {
      reveal(card,btn.getAttribute('aria-expanded')!=='true');
    } else if (btn.matches('.ic-copy')) {
      const code=card.querySelector('textarea');
      try { await navigator.clipboard.writeText(code.value); }
      catch {
        reveal(card,true);code.focus();code.select();
        if (!document.execCommand('copy')) {announce('Код выделен. Нажмите Ctrl+C или ⌘C.');return;}
      }
      announce('Скопировано · '+card.querySelector('h4').textContent);
    } else return;
    refresh();
  });
  refresh();
})();

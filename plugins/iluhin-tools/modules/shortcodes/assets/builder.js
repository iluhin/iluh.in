/*
 * Iluhin Shortcodes: the "Вставить шорткод" window. Tiles by group, a form built from
 * ILUS_BUILDER.schema, a live preview rendered by the server, Insert / Copy / Reset.
 * window.IlusBuilder.open({ tag, onInsert }) opens it; without onInsert there is no Insert button.
 * open({ edit, onInsert }) opens the form of a shortcode found in a text by IlusBuilder.find(text).
 */
(() => {
  const data = window.ILUS_BUILDER;
  if (!data) return;
  const { schema, groups, icons } = data;
  const { defaults, write, find } = window.IlusMarkup;

  const h = (tag, attrs = {}, ...kids) => {
    const el = document.createElement(tag);
    Object.entries(attrs).forEach(([k, v]) => {
      if (k === "class") el.className = v;
      else if (k.startsWith("on")) el.addEventListener(k.slice(2), v);
      else if (v === true) el.setAttribute(k, "");
      else if (v !== false && v != null) el.setAttribute(k, v);
    });
    kids.flat().forEach((kid) => { if (kid != null && kid !== false) el.append(kid); });
    return el;
  };
  const dashicon = (name) => h("span", { class: `dashicons dashicons-${name}`, "aria-hidden": "true" });

  let dlg;
  let main;
  let search;
  let codeBox;
  let frame;
  let insertBtn;
  let onInsert = null;
  let suspended = false; // closed only while the media library is open
  let opener = null;
  let state = null;
  let edited = null; // the state being edited as it was read from the text
  let previewTimer = 0;
  let previewSeq = 0;
  let scheme = "dark";
  const thumbs = {}; // attachment id -> thumbnail url, filled by the media picker

  /* ---------- preview ---------- */

  const refresh = () => {
    if (!state) return;
    previewSeq++;
    codeBox.value = write(schema, state);
    clearTimeout(previewTimer);
    previewTimer = setTimeout(preview, 300);
  };
  const preview = async () => {
    const seq = ++previewSeq;
    const body = new FormData();
    body.append("action", "ilus_preview");
    body.append("_ajax_nonce", data.nonce);
    body.append("code", codeBox.value);
    body.append("scheme", scheme);
    frame.closest(".ilb-preview").classList.add("is-loading");
    try {
      const res = await fetch(data.ajax, { method: "POST", body, credentials: "same-origin" });
      const json = await res.json();
      if (seq !== previewSeq) return; // a newer render is on its way
      if (!json.success) throw new Error("preview");
      frame.srcdoc = json.data.html;
    } catch {
      if (seq === previewSeq) frame.srcdoc = '<p style="font:14px system-ui;color:#7a7e85;padding:24px">Предпросмотр недоступен.</p>';
    } finally {
      if (seq === previewSeq) frame.closest(".ilb-preview").classList.remove("is-loading");
    }
  };

  /* ---------- fields ---------- */

  const iconLabels = { none: "Без иконки", user: "Аватар", woman: "Женский аватар", users: "Группа людей", quote: "Цитата", chat: "Сообщение", smile: "Смайлик", star: "Звезда", heart: "Сердце", like: "Нравится", check: "Галочка", award: "Медаль", shield: "Щит", rocket: "Ракета", phone: "Телефон", mail: "Письмо", globe: "Глобус", clock: "Часы", bulb: "Лампа", bolt: "Молния", more: "Ещё иконки", home: "Дом", briefcase: "Портфель", calendar: "Календарь", bookmark: "Закладка", flag: "Флаг", sun: "Солнце", moon: "Луна", camera: "Камера", gift: "Подарок", code: "Код" };
  const mainIcons = ["", "user", "woman", "users", "quote", "chat", "smile",
    "star", "heart", "like", "check", "award", "shield", "rocket",
    "phone", "mail", "globe", "clock", "bulb", "bolt"];
  const extraIcons = ["home", "briefcase", "calendar", "bookmark", "flag", "sun", "moon", "camera", "gift", "code"];
  const iconField = (id, value, set) => {
    const grid = h("div", { class: "ilb-icons" });
    const extra = h("div", { class: "ilb-icons ilb-icons--extra" });
    const pop = h("div", { id: id + "-pop", class: "ilb-icon-pop", hidden: true, role: "group", "aria-label": iconLabels.more },
      h("strong", {}, "Дополнительные иконки"), extra);
    const wrap = h("div", { class: "ilb-picker", role: "group", "aria-labelledby": id + "-l" }, grid, pop);
    const more = h("button", { type: "button", class: "ilb-more", "aria-controls": pop.id, "aria-expanded": "false" });
    const toggle = open => {
      pop.hidden = !open;
      more.setAttribute("aria-expanded", String(open));
      if (!open) return;
      const form = wrap.closest(".ilb-form");
      const pane = getComputedStyle(form).overflowY === "auto" ? form : wrap.closest(".ilb-main");
      const bounds = pane.getBoundingClientRect();
      const rect = more.getBoundingClientRect();
      pop.classList.toggle("is-above", rect.bottom + pop.offsetHeight + 10 > bounds.bottom && rect.top - bounds.top > pop.offsetHeight + 10);
      pop.scrollIntoView({ block: "nearest" });
      (extra.querySelector('[aria-pressed="true"]') || extra.firstElementChild).focus({preventScroll: true});
    };
    const select = name => {
      wrap.querySelectorAll("[data-icon]").forEach(b => b.setAttribute("aria-pressed", String(b.dataset.icon === name)));
      const custom = extraIcons.includes(name);
      more.classList.toggle("is-picked", custom);
      more.innerHTML = custom ? icons[name] : '<svg viewBox="0 0 24 24" aria-hidden="true" fill="currentColor"><circle cx="5" cy="12" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="19" cy="12" r="1.8"/></svg>';
      more.title = custom ? iconLabels.more + " · " + iconLabels[name] : iconLabels.more;
      more.setAttribute("aria-label", more.title);
    };
    [...mainIcons, ...extraIcons].forEach(name => {
      const title = iconLabels[name || "none"];
      const b = h("button", { type: "button", title, "aria-label": title, "data-icon": name, onclick: () => {
        select(name);
        set(name);
        toggle(false);
        if (extra.contains(b)) more.focus({preventScroll: true});
      }});
      b.innerHTML = name ? icons[name] : '<span class="ilb-none">—</span>';
      (mainIcons.includes(name) ? grid : extra).append(b);
    });
    grid.append(more);
    more.onclick = () => toggle(pop.hidden);
    wrap.onkeydown = e => {
      if (e.key === "Escape" && !pop.hidden) {
        e.preventDefault();
        e.stopPropagation();
        toggle(false);
        more.focus();
      }
    };
    wrap.onfocusout = e => {
      if (e.relatedTarget && !wrap.contains(e.relatedTarget) && !pop.hidden) toggle(false);
    };
    select(value);
    return wrap;
  };

  let uid = 0;
  const control = (f, value, set) => {
    const id = `ilb-f${++uid}`;
    const type = f.type;
    let input;
    let labelFor = id; // groups of buttons are named by aria-labelledby instead
    if (type === "select") {
      const opts = Object.entries(f.options);
      const short = opts.length <= 4 && opts.every(([, label]) => label.length <= 14);
      if (short && !f.compact) {
        labelFor = null;
        input = h("div", { class: "ilb-seg", role: "radiogroup", "aria-labelledby": `${id}-l` },
          opts.map(([v, label]) => h("button", {
            type: "button", role: "radio", "aria-checked": String(v === value),
            onclick: (e) => {
              e.currentTarget.parentNode.querySelectorAll("button").forEach((b) => b.setAttribute("aria-checked", String(b === e.currentTarget)));
              set(v);
            },
          }, label)));
      } else {
        input = h("select", { id, onchange: (e) => set(e.target.value) },
          opts.map(([v, label]) => h("option", { value: v, selected: v === value }, label)));
      }
    } else if (type === "toggle") {
      input = h("label", { class: "ilb-switch" },
        h("input", { type: "checkbox", id, checked: value === "yes", onchange: (e) => set(e.target.checked ? "yes" : "no") }),
        h("span", { "aria-hidden": "true" }));
    } else if (type === "textarea") {
      input = h("textarea", { id, rows: f.rows || 2, class: f.mono ? "ilb-mono" : "", spellcheck: f.mono ? "false" : null, wrap: f.mono ? "off" : null, oninput: (e) => set(e.target.value) }, value);
    } else if (type === "number") {
      input = h("span", { class: "ilb-num" },
        h("input", { type: "number", id, value, min: f.min, max: f.max, step: f.step || 1, oninput: (e) => set(e.target.value) }),
        f.unit ? h("span", {}, f.unit) : null);
    } else if (type === "color") {
      const text = h("span", { class: "ilb-color__val" }, value || "По умолчанию");
      const swatch = h("input", { type: "color", id, value: value || "#ffb627",
        oninput: (e) => { set(e.target.value); text.textContent = e.target.value; wrap.classList.remove("is-empty"); } });
      const wrap = h("span", { class: `ilb-color${value ? "" : " is-empty"}` },
        h("label", { class: "ilb-color__pick" }, swatch, text),
        h("button", { type: "button", class: "ilb-link", title: "Сбросить цвет", "aria-label": "Сбросить цвет — " + f.label, onclick: () => { set(""); text.textContent = "По умолчанию"; wrap.classList.add("is-empty"); } }, "↺"));
      input = wrap;
    } else if (type === "icon") {
      labelFor = null;
      input = iconField(id, value, set);
    } else if (type === "media" || type === "image") {
      labelFor = null;
      input = mediaField(f, value, set, type === "media");
    } else {
      input = h("input", { type: ["url","datetime-local"].includes(type) ? type : "text", id, value, oninput: (e) => set(e.target.value) });
    }
    return h("div", { class: `ilb-field ilb-field--${type}` },
      h("label", { class: "ilb-label", id: `${id}-l`, for: labelFor }, f.label),
      input,
      f.hint ? h("p", { class: "ilb-hint" }, f.hint) : null);
  };

  const mediaField = (f, value, set, many) => {
    const list = h("ul", { class: "ilb-media" });
    let ids = String(value).split(",").map((s) => s.trim()).filter(Boolean);
    // A shortcode opened for editing knows only the ids: ask the media library for the pictures.
    const loadThumbs = () => ids.filter((id) => /^\d+$/.test(id) && !(id in thumbs)).forEach((id) => {
      thumbs[id] = "";
      window.wp?.media?.attachment(id).fetch().then((a) => { thumbs[id] = a.sizes?.thumbnail?.url || a.image?.src || a.icon || ""; draw(); }, () => {});
    });
    const draw = () => {
      list.replaceChildren(...ids.map((id, k) => h("li", {},
        thumbs[id] ? h("img", { src: thumbs[id], alt: "" }) : h("span", { class: "ilb-media__ph" }, `#${id}`),
        h("button", { type: "button", "aria-label": "Убрать", onclick: () => { ids = ids.filter((_, j) => j !== k); set(ids.join(",")); draw(); } }, "×"))));
    };
    const pick = () => {
      if (!window.wp?.media) return;
      const types = (f.library || "image").split(",");
      const media = window.wp.media({ title: f.label, multiple: many ? "add" : false, library: { type: types }, button: { text: "Выбрать" } });
      media.on("open", () => {
        const sel = media.state().get("selection");
        ids.forEach((id) => sel.add(window.wp.media.attachment(id)));
      });
      media.on("select", () => {
        const chosen = media.state().get("selection").toJSON();
        chosen.forEach((a) => { thumbs[a.id] = a.sizes?.thumbnail?.url || a.image?.src || a.icon; });
        ids = chosen.map((a) => String(a.id));
        set(ids.join(","));
        draw();
      });
      // The builder is a modal dialog: everything outside it is inert, so step aside while the library is open.
      suspended = true;
      dlg.close();
      media.on("close", () => { suspended = false; if (!dlg.open) dlg.showModal(); });
      media.open();
    };
    draw();
    loadThumbs();
    return h("div", { class: "ilb-mediafield" }, list, h("button", { type: "button", class: "ilb-btn ilb-btn--ghost", onclick: pick }, many ? "Выбрать в медиатеке" : "Выбрать картинку"));
  };

  // Row definitions affect presentation only. Attribute order still comes from the PHP schema.
  const spoilerRows = ["style radius", "icon icon_pos", "title_color title_bg", "body_color body_bg", "accent"];
  const navigationRows = ["arrows arrow_style", "dots loop", "autoplay interval",
    "arrow_bg arrow_color", "accent dot_color"];
  const layouts = {
    plan: ["title price","badge","button url"],
    goal: ["title","value max","unit color"],
    qr: ["url","caption size"],
    compare: ["before after","left right","position"],
    expand: ["intro","more less"],
    related: ["title","by","limit photos"],
    heading: ["level align", "size margin"],
    highlight: ["background color"],
    text_callout: ["type", "animation", "repeat pause", "fill radius", "background color"],
    quote: ["cite url"],
    list: ["icon icon_color"],
    tooltip: ["text", "title position"],
    box: ["title radius", "box_color title_color"],
    note: ["type radius", "note_color text_color"],
    divider: ["top text", "style", "size margin", "divider_color link_color"],
    column: ["size center"],
    tabs: ["active vertical"],
    tab: ["title disabled"],
    spoiler: ["title open", "anchor", ...spoilerRows],
    accordion: ["single gap", ...spoilerRows],
    slider: ["ids", "view", "ratio fit", "captions radius", "background", ...navigationRows],
    slide: ["src caption"],
    text_slider: ["view per_view", "align radius", "icon_shape icon_color", "background color",
       ...navigationRows],
    text_slide: ["icon", "image", "title caption"],
    youtube: ["url", "title", "autoplay mute", "responsive", "width height"],
    lightbox: ["src", "type title"],
    button: ["url target", "desc", "style size", "wide center", "background color"],
    discuss: ["topic", "style size", "center"],
    app: ["google_play app_store", "rustore appgallery", "microsoft_store github", "apk",
      "chrome firefox", "edge opera", "file", "name note", "version version_url",
      "filesize bits", "md5", "theme align", "background color"]
  };

  const fieldsOf = (tag, fields, vals, onChange) => {
    const unused = new Set(Object.keys(fields));
    const nodes = new Map();
    const rows = [];
    const update = () => {
      const show = (keys, visible) => keys.split(" ").forEach(k => {
        if (nodes.has(k)) nodes.get(k).hidden = !visible;
      });
      if (tag === "slider" || tag === "text_slider") {
        show("per_view", vals.view === "cards");
        show("interval", vals.autoplay === "yes");
        show("arrow_style", vals.arrows === "yes");
        show("arrow_bg arrow_color", vals.arrows === "yes" || vals.autoplay === "yes");
        show("dot_color", vals.dots !== "none");
      }
      if (tag === "youtube") show("width height", vals.responsive !== "yes");
      if (tag === "text_callout") show("repeat pause", vals.animation !== "none");
      if (tag === "spoiler" || tag === "accordion") show("icon_pos accent", vals.icon !== "none");
      rows.forEach(row => {
        const count = Array.from(row.children).filter(el => !el.hidden).length;
        row.hidden = !count;
        row.classList.toggle("is-pair", count === 2);
      });
    };
    const addRow = spec => {
      const names = spec.split(" ").filter(n => unused.delete(n));
      if (!names.length) return;
      const row = h("div", { class: "ilb-settings-row", "data-row": spec });
      names.forEach(n => {
        const f = fields[n];
        const node = control({...f, compact: names.length > 1 && spec !== "level align" && spec !== "align radius"}, vals[n] ?? f.default, v => {
          vals[n] = v;
          update();
          onChange();
        });
        node.dataset.field = n;
        nodes.set(n, node);
        row.append(node);
      });
      rows.push(row);
    };
    (layouts[tag] || []).forEach(addRow);
    // New fields must remain available even before their layout is specified.
    Array.from(unused).forEach(addRow);
    update();
    return rows;
  };
  /* ---------- children list ---------- */

  const childList = (e) => {
    const box = h("div", { class: "ilb-items" });
    const draw = () => {
      const c = e.child;
      box.replaceChildren(
        h("p", { class: "ilb-items__title" }, `${c.title}: ${state.items.length}`),
        ...state.items.map((it, k) => {
          const move = (d) => { const j = k + d; if (j < 0 || j >= state.items.length) return; [state.items[k], state.items[j]] = [state.items[j], state.items[k]]; draw(); refresh(); };
          const first = Object.entries(c.fields).find(([, f]) => ["text", "url"].includes(f.type));
          const label = () => `${k + 1}. ${(first && it.values[first[0]]) || `${c.title} ${k + 1}`}`;
          const nameEl = h("span", { class: "ilb-item__name" }, label());
          return h("details", { class: "ilb-item", open: it.open },
            h("summary", {},
              nameEl,
              h("span", { class: "ilb-item__tools" },
                h("button", { type: "button", "aria-label": "Выше", disabled: k === 0, onclick: (ev) => { ev.preventDefault(); move(-1); } }, "↑"),
                h("button", { type: "button", "aria-label": "Ниже", disabled: k === state.items.length - 1, onclick: (ev) => { ev.preventDefault(); move(1); } }, "↓"),
                h("button", { type: "button", "aria-label": "Удалить", disabled: state.tag === "pricing" && state.items.length === 1, onclick: (ev) => { ev.preventDefault(); state.items.splice(k, 1); draw(); refresh(); } }, "×"))),
            h("div", { class: "ilb-item__body" },
              fieldsOf(c.tag, c.fields, it.values, () => { nameEl.textContent = label(); refresh(); }),
              c.content === false ? null : control({ type: "textarea", label: "Текст" }, it.content, (v) => { it.content = v; refresh(); })));
        }),
        h("button", { type: "button", class: "ilb-btn ilb-btn--ghost ilb-items__add", onclick: () => { state.items.push(newItem(e, true)); draw(); refresh(); } }, `+ Добавить: ${c.title.toLowerCase()}`));
      box.querySelectorAll("details").forEach((d, k) => {
        const item = state.items[k];
        d.addEventListener("toggle", () => { if (d.isConnected) item.open = d.open; });
      });
    };
    draw();
    return box;
  };
  const newItem = (e, open = false, i = -1) => {
    const {content = e.child.content, ...preset} = e.child.presets?.[i] || {};
    return {values: {...defaults(e.child.fields), ...preset}, content: content || "", open};
  };

  /* ---------- views ---------- */

  // Starred on the «Шорткоды» page (catalog.js), which stores them under the path of admin.php.
  const favorites = () => {
    try {
      const key = "ilus-catalog:" + location.pathname.replace(/[^/]*$/, "admin.php");
      return JSON.parse(localStorage.getItem(key)).fav.filter((tag) => Object.hasOwn(schema, tag));
    } catch { return []; }
  };

  // The last five shortcodes put into a text or copied, newest first.
  const RECENT = "ilus-recent:" + location.pathname.replace(/[^/]*$/, "");
  const recent = () => {
    try {
      return JSON.parse(localStorage.getItem(RECENT)).filter((tag) => Object.hasOwn(schema, tag)).slice(0, 5);
    } catch { return []; }
  };
  const remember = (tag) => {
    try {
      localStorage.setItem(RECENT, JSON.stringify([tag, ...recent().filter((t) => t !== tag)].slice(0, 5)));
    } catch { /* storage is off: the window works without the list */ }
  };

  const list = () => {
    clearTimeout(previewTimer);
    previewSeq++;
    state = null;
    dlg.classList.remove("is-form");
    insertBtn.closest(".ilb-foot").hidden = true;
    const tile = (tag, find) => h("button", { type: "button", class: "ilb-tile", "data-find": find.toLowerCase(), onclick: () => form(tag) },
      dashicon(schema[tag].icon), h("span", {}, schema[tag].title));
    const section = (label, tiles) => h("section", { class: "ilb-group" }, h("h3", {}, label), h("div", { class: "ilb-tiles" }, tiles));
    // Recent and favorite tiles carry no search text, so a search shows each match once, in its group.
    const last = recent().map((tag) => tile(tag, ""));
    const fav = favorites().map((tag) => tile(tag, ""));
    main.replaceChildren(h("div", { class: "ilb-list" },
      last.length ? section("Последние", last) : [],
      fav.length ? section("★ Избранное", fav) : [],
      Object.entries(groups).map(([g, label]) => section(label, Object.entries(schema).filter(([, e]) => e.group === g)
        .map(([tag, e]) => tile(tag, `${e.title} ${e.desc} ilu_${tag} ${e.child?.tag || ""}`)))),
      h("p", { class: "ilb-empty", hidden: true }, "Ничего не нашлось.")));
    filter();
  };

  const filter = () => {
    const q = search.value.trim().toLowerCase();
    if (state && q) list();
    main.querySelectorAll(".ilb-tile").forEach((t) => { t.hidden = !!q && !t.dataset.find.includes(q); });
    main.querySelectorAll(".ilb-group").forEach((g) => { g.hidden = !g.querySelector(".ilb-tile:not([hidden])"); });
    const empty = main.querySelector(".ilb-empty");
    if (empty) empty.hidden = !!main.querySelector(".ilb-tile:not([hidden])");
  };

  const QUOTE_TAGS = ['p','br','strong','em','u','s','ol','ul','li','a','b','i','strike','div'];
  // Parsed apart from the page: nothing in a saved quote can run or load here.
  const parseQuote = (html) => new DOMParser().parseFromString(html, 'text/html').body;
  const allowedURL = v => /^(?:https?:\/\/|mailto:|tel:|\/|#|\.\.?\/)/i.test(v) && !/\s/.test(v);
  // Quotes with other tags or attributes are edited as text, so the visual editor cannot drop them.
  const quoteFits = (html) => Array.from(parseQuote(html).querySelectorAll('*')).every((el) => QUOTE_TAGS.includes(el.localName)
    && Array.from(el.attributes).every(({ name, value }) => (name === 'href' && el.localName === 'a' ? allowedURL(value)
      : /^(?:p|div|li|ul|ol)$/.test(el.localName) && (name === 'align' || (name === 'style' && /^\s*text-align:\s*\w+\s*;?\s*$/.test(value))))));

  // Visual editor used only by ilu_quote. Keep the saved code portable between editors.
  const quoteEditor = (value, set) => {
    const id = 'ilb-quote-' + (++uid);
    const toolbar = h('div', {class:'ilb-qbar', role:'group', 'aria-label':'Форматирование текста'});
    const editor = h('div', {class:'ilb-qtext', id, contenteditable:'true', role:'textbox',
      'aria-multiline':'true', 'aria-labelledby':id+'-label'});
    const url = h('input', {type:'text', placeholder:'https://', 'aria-label':'Адрес ссылки'});
    const linkRow = h('div', {class:'ilb-qurl', hidden:true}, url);
    const buttons = new Map();
    // Keep only the tags and paragraph alignment the toolbar produces.
    const serialize = (source = editor) => {
      if (!source.textContent.trim()) return '';
      const copy = source.cloneNode(true);
      const tags = {b:'strong',i:'em',strike:'s',div:'p'};
      Array.from(copy.querySelectorAll('*')).reverse().forEach(node => {
        const tag = tags[node.localName] || node.localName;
        if (!['p','br','strong','em','u','s','ol','ul','li','a'].includes(tag)) {
          node.replaceWith(...node.childNodes);
          return;
        }
        const clean = document.createElement(tag);
        if (tag === 'a') {
          const href = node.getAttribute('href') || '';
          if (!allowedURL(href)) { node.replaceWith(...node.childNodes); return; }
          clean.setAttribute('href', href);
        }
        const align = node.style.textAlign || node.getAttribute('align');
        if (/^(p|li|ul|ol)$/.test(tag) && /^(left|right|center|justify)$/.test(align)) {
          clean.setAttribute('style', 'text-align: ' + align);
        }
        clean.append(...node.childNodes);
        if (tag === 'p' && clean.querySelector('p,ul,ol')) node.replaceWith(...clean.childNodes);
        else node.replaceWith(clean);
      });
      return copy.innerHTML;
    };
    // Plain text keeps its paragraphs and line breaks, as WordPress shows them.
    const blocks = /<(?:p|div|ul|ol)\b/i.test(value) ? value
      : value.trim().split(/\n\s*\n/).map((t) => '<p>' + t.replace(/(?:<br\s*\/?>)?\n/gi, '<br>') + '</p>').join('');
    editor.innerHTML = serialize(parseQuote(blocks)) || '<p><br></p>';
    let saved;
    const remember = () => {
      const selection = window.getSelection();
      if (!selection.rangeCount || !editor.contains(selection.getRangeAt(0).commonAncestorContainer)) return;
      saved = selection.getRangeAt(0).cloneRange();
      buttons.forEach((b,cmd) => b.setAttribute('aria-pressed',String(document.queryCommandState(cmd))));
    };
    const restore = () => {
      const range = saved;
      editor.focus({preventScroll:true});
      if (range && editor.contains(range.commonAncestorContainer)) {
        const sel = window.getSelection();
        sel.removeAllRanges();
        sel.addRange(range);
      }
    };
    let last = value;
    const sync = () => {
      remember();
      const html = serialize();
      if (html !== last) { last = html; set(html); }
    };
    const run = (cmd, arg = null) => {
      restore();
      document.execCommand(cmd, false, arg);
      sync();
    };
    const closeLink = () => { linkRow.hidden = true; restore(); remember(); };
    const applyLink = () => {
      let href = url.value.trim();
      if (href && !allowedURL(href) && /^[^\s:/]+\.[^\s:/]+(?:\/|$)/.test(href)) href = 'https://' + href;
      if (href && !allowedURL(href)) {
        url.setCustomValidity('Укажите адрес сайта, почту с mailto: или телефон с tel:.');
        url.reportValidity();
        return;
      }
      closeLink();
      if (!href) run('unlink');
      else if (window.getSelection().isCollapsed) {
        const a = h('a', {href}, href);
        run('insertHTML',a.outerHTML);
      } else run('createLink',href);
    };
    const openLink = () => {
      restore();
      const sel = window.getSelection();
      const anchor = sel.anchorNode;
      const link = (anchor?.parentElement?.closest('a') || anchor?.closest?.('a'));
      if (link && editor.contains(link) && sel.isCollapsed) {
        const range = document.createRange();
        range.selectNodeContents(link);
        sel.removeAllRanges();
        sel.addRange(range);
      }
      remember();
      url.value = link?.getAttribute('href') || '';
      url.setCustomValidity('');
      linkRow.hidden = false;
      url.focus();
      url.select();
    };
    url.oninput = () => url.setCustomValidity('');
    linkRow.onkeydown = e => {
      if (e.key === 'Escape' || e.key === 'Enter') {
        e.preventDefault();
        e.stopPropagation();
        if (e.key === 'Escape') closeLink(); else applyLink();
      }
    };
    linkRow.append(h('button',{type:'button',onclick:applyLink},'OK'),
      h('button',{type:'button','aria-label':'Отмена',onclick:closeLink},'×'));
    const draw = (d) => '<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><path d="'+d+'"/></svg>';
    const controls = [
      ['bold','Жирный','<b>B</b>'], ['italic','Курсив','<i>I</i>'],
      ['underline','Подчёркнутый','<u>U</u>'], ['strikeThrough','Зачёркнутый','<s>S</s>'],
      ['justifyLeft','По левому краю',draw('M2 4h16M2 8h10M2 12h16M2 16h10')],
      ['justifyCenter','По центру',draw('M2 4h16M5 8h10M2 12h16M5 16h10')],
      ['justifyRight','По правому краю',draw('M2 4h16M8 8h10M2 12h16M8 16h10')],
      ['justifyFull','По ширине',draw('M2 4h16M2 8h16M2 12h16M2 16h16')],
      ['insertUnorderedList','Маркированный список',draw('M3 5h.3M3 10h.3M3 15h.3M7 5h11M7 10h11M7 15h11')],
      ['insertOrderedList','Нумерованный список',draw('M2 4l1-1v5M2 12q3-2 2 1l-2 3h3M8 5h10M8 10h10M8 15h10')],
      ['link','Ссылка',draw('M7 10l-2 2a3 3 0 0 0 4 4l3-3M13 10l2-2a3 3 0 0 0-4-4L8 7M7 13l6-6')],
      ['clear','Очистить форматирование','T<sub>×</sub>']
    ];
    controls.forEach(([cmd,title,html],index) => {
      const b = h('button',{type:'button',title,'aria-label':title,
        onmousedown:e=>e.preventDefault(), onclick:()=>{
          linkRow.hidden = true;
          if (cmd === 'link') openLink();
          else if (cmd === 'clear') {
            if (document.queryCommandState('insertUnorderedList')) run('insertUnorderedList');
            if (document.queryCommandState('insertOrderedList')) run('insertOrderedList');
            run('unlink');
            run('removeFormat');
            run('justifyLeft');
          } else run(cmd);
        }});
      b.innerHTML = html;
      if (index < 10) buttons.set(cmd,b);
      toolbar.append(b);
    });
    editor.oninput = sync;
    editor.onfocus = () => { linkRow.hidden = true; };
    editor.onkeyup = editor.onmouseup = editor.ontouchend = remember;
    editor.onkeydown = e => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase()==='k') {
        e.preventDefault();
        openLink();
      }
    };
    editor.onpaste = e => {
      e.preventDefault();
      document.execCommand('insertText',false,e.clipboardData.getData('text/plain'));
      sync();
    };
    editor.ondrop = e => e.preventDefault();
    return h('div',{class:'ilb-field'},
      h('span',{class:'ilb-label',id:id+'-label',onclick:()=>editor.focus()},'Текст'),
      h('div',{class:'ilb-qbox'},toolbar,linkRow,editor));
  };

  const form = (tag) => {
    const e = schema[tag];
    state = state && state.tag === tag ? state : {
      tag,
      values: defaults(e.fields),
      content: e.content === false ? "" : e.content,
      items: e.child ? Array.from({ length: e.child.items }, (_,i) => newItem(e,tag === "pricing" && i === 0,i)) : [],
    };
    dlg.classList.add("is-form");
    const visual = tag === "quote" && quoteFits(state.content);
    insertBtn.closest(".ilb-foot").hidden = false;
    // Same origin, as in WordPress's own post preview: an opaque-origin frame gets no theme styles or fonts in some browsers.
    frame = h("iframe", { class: "ilb-frame", title: "Предпросмотр", sandbox: "allow-scripts allow-same-origin" });
    codeBox = h("textarea", { class: "ilb-code", readonly: true, rows: 3, "aria-label": "Код шорткода" });
    const schemes = [["dark", "Тёмная"], ["grey", "Серая"], ["light", "Светлая"]];
    const replay = tag === "text_callout" ? h("button", {
      type: "button", class: "ilb-link ilb-preview__replay", "aria-label": "Повторить анимацию",
      disabled: state.values.animation === "none",
      onclick: () => { clearTimeout(previewTimer); preview(); },
    }, "Повторить") : null;
    main.replaceChildren(
      h("div", { class: "ilb-form", "data-tag": tag },
        edited ? null : h("nav", { class: "ilb-crumbs" },
          h("button", { type: "button", class: "ilb-link", onclick: () => { search.value = ""; list(); } }, "Все шорткоды"),
          h("span", { "aria-hidden": "true" }, " / "), h("strong", {}, e.title)),
        h("p", { class: "ilb-desc" }, visual ? "Выделите текст и выберите форматирование. Enter — новый абзац, Shift + Enter — перенос строки." : e.desc),
        visual ? quoteEditor(state.content, v => { state.content = v; refresh(); }) :
        e.content === false || e.child ? null : control({ type: "textarea", label: tag === "expand" ? "Продолжение" : tag === "code" ? "Код" : "Текст", rows: tag === "code" ? 12 : 2, mono: tag === "code" }, state.content, (v) => { state.content = v; refresh(); }),
        fieldsOf(tag, e.fields, state.values, () => {
          if (replay) replay.disabled = state.values.animation === "none";
          refresh();
        }),
        e.child ? childList(e) : null),
      h("div", { class: "ilb-preview" },
        h("div", { class: "ilb-preview__head" },
          h("span", {}, "Предпросмотр"),
          h("div", { class: "ilb-preview__actions" }, replay,
            h("div", { class: "ilb-seg ilb-seg--small", role: "radiogroup", "aria-label": "Тема предпросмотра" },
              schemes.map(([v, label]) => h("button", {
                type: "button", role: "radio", "aria-checked": String(v === scheme),
                onclick: (ev) => { scheme = v; ev.currentTarget.parentNode.querySelectorAll("button").forEach((b) => b.setAttribute("aria-checked", String(b === ev.currentTarget))); preview(); },
              }, label))))),
        frame,
        codeBox));
    refresh();
    main.querySelector(visual ? ".ilb-qtext" : ".ilb-form input, .ilb-form textarea, .ilb-form select, .ilb-form button:not(.ilb-link)")?.focus();
  };

  /* ---------- window ---------- */

  const copy = async (btn) => {
    remember(state.tag);
    try {
      await navigator.clipboard.writeText(codeBox.value);
    } catch {
      codeBox.select();
      document.execCommand("copy");
    }
    const was = btn.textContent;
    btn.textContent = "Скопировано";
    setTimeout(() => { btn.textContent = was; }, 2000);
  };

  const build = () => {
    search = h("input", { type: "search", class: "ilb-search", placeholder: "Найти шорткод", "aria-label": "Найти шорткод",
      oninput: filter,
      onkeydown: (e) => {
        if (e.key !== "Enter") return;
        e.preventDefault();
        const shown = [...main.querySelectorAll(".ilb-tile:not([hidden])")];
        if (shown.length === 1) shown[0].click();
      } });
    insertBtn = h("button", { type: "button", class: "ilb-btn", onclick: () => { const c = codeBox.value; const cb = onInsert; remember(state.tag); dlg.close(); cb?.(c); } }, "Вставить");
    const copyBtn = h("button", { type: "button", class: "ilb-btn ilb-btn--ghost", onclick: (e) => copy(e.currentTarget) }, "Скопировать");
    const resetBtn = h("button", { type: "button", class: "ilb-btn ilb-btn--ghost", onclick: () => { const t = state.tag; state = edited && structuredClone(edited); form(t); } }, "Сбросить");
    main = h("div", { class: "ilb-main" });
    dlg = h("dialog", { class: "ilb", "aria-labelledby": "ilb-title" },
      h("header", { class: "ilb-head" },
        h("h2", { id: "ilb-title" }, "Вставить шорткод"),
        search,
        h("button", { type: "button", class: "ilb-close", "aria-label": "Закрыть", onclick: () => dlg.close() }, "×")),
      main,
      h("footer", { class: "ilb-foot", hidden: true }, insertBtn, copyBtn, resetBtn));
    dlg.addEventListener("pointerdown", e => {
      dlg.querySelectorAll(".ilb-icon-pop:not([hidden])").forEach(pop => {
        if (!pop.parentElement.contains(e.target)) {
          pop.hidden = true;
          pop.parentElement.querySelector(".ilb-more").setAttribute("aria-expanded", "false");
        }
      });
    });
    dlg.addEventListener("close", () => { if (suspended) return; clearTimeout(previewTimer); opener?.focus?.(); });
    document.body.append(dlg);
  };

  const open = ({ tag = "", edit = null, onInsert: cb = null } = {}) => {
    if (!dlg) build();
    opener = document.activeElement;
    onInsert = cb;
    insertBtn.hidden = !cb;
    search.value = "";
    edited = edit;
    state = edit && structuredClone(edit);
    search.hidden = !!edit;
    insertBtn.textContent = edit ? "Сохранить" : "Вставить";
    dlg.querySelector("#ilb-title").textContent = edit ? `Изменить: ${schema[edit.tag].title}` : "Вставить шорткод";
    const start = edit ? edit.tag : tag;
    if (start && schema[start]) form(start); else list();
    if (!dlg.open) dlg.showModal();
    if (!start) search.focus();
  };

  window.IlusBuilder = { open, find: (text) => find(schema, text) };

  document.addEventListener("click", (e) => {
    const btn = e.target.closest("[data-ilus-builder], [data-ilus-builder-tag]");
    if (!btn) return;
    e.preventDefault();
    if (btn.hasAttribute("data-ilus-builder-tag")) {
      open({ tag: btn.getAttribute("data-ilus-builder-tag") });
    } else {
      open({ onInsert: (c) => window.wp?.media?.editor?.insert(c) });
    }
  });
})();

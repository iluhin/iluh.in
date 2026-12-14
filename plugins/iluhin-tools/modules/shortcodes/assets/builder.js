/*
 * Iluhin Shortcodes: the "Вставить шорткод" window. Tiles by group, a form built from
 * ILUS_BUILDER.schema, a live preview rendered by the server, Insert / Copy / Reset.
 * window.IlusBuilder.open({ tag, onInsert }) opens it; without onInsert there is no Insert button.
 */
(() => {
  const data = window.ILUS_BUILDER;
  if (!data) return;
  const { schema, groups, icons } = data;
  // Kinds the visitor types: written whenever filled. Choices: written only when they differ from the default.
  const FREE = ["text", "textarea", "url", "icon", "image", "media"];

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
  const clean = (v) => String(v).replace(/"/g, "”").replace(/\[/g, "(").replace(/\]/g, ")");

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
  let previewTimer = 0;
  let previewSeq = 0;
  let scheme = "dark";
  const thumbs = {}; // attachment id -> thumbnail url, filled by the media picker

  /* ---------- shortcode text ---------- */

  const defaults = (fields) => Object.fromEntries(Object.entries(fields).map(([n, f]) => [n, f.default]));
  const attrs = (fields, vals, always = []) => Object.entries(fields).map(([n, f]) => {
    const v = vals[n] ?? "";
    const write = always.includes(n) || (FREE.includes(f.type) ? v !== "" : String(v) !== String(f.default));
    return write ? ` ${n}="${clean(v)}"` : "";
  }).join("");
  const tagText = (tag, fields, vals, content, inner, always) => {
    const open = `[ilu_${tag}${attrs(fields, vals, always)}]`;
    if (inner) return `${open}\n${inner}\n[/ilu_${tag}]`;
    return content === false ? open : `${open}${content}[/ilu_${tag}]`;
  };
  const code = () => {
    const e = schema[state.tag];
    const inner = e.child
      ? state.items.map((it) => tagText(e.child.tag, e.child.fields, it.values, e.child.content === false ? false : it.content)).join("\n")
      : "";
    const content = e.content === false || (e.child && !inner && !state.content) ? false : state.content;
    // Stories have their own server defaults (9:16, autoplay), so the form's values must be written out.
    const always = state.tag === "slider" && state.values.view === "stories" ? ["ratio", "autoplay"] : [];
    return tagText(state.tag, e.fields, state.values, content, inner, always);
  };

  /* ---------- preview ---------- */

  const refresh = () => {
    if (!state) return;
    codeBox.value = code();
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

  let uid = 0;
  const control = (f, value, set) => {
    const id = `ilb-f${++uid}`;
    const type = f.type;
    let input;
    let labelFor = id; // groups of buttons are named by aria-labelledby instead
    if (type === "select") {
      const opts = Object.entries(f.options);
      const short = opts.length <= 4 && opts.every(([, label]) => label.length <= 14);
      if (short) {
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
      input = h("textarea", { id, rows: 4, oninput: (e) => set(e.target.value) }, value);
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
        h("button", { type: "button", class: "ilb-link", onclick: () => { set(""); text.textContent = "По умолчанию"; wrap.classList.add("is-empty"); } }, "Сбросить"));
      input = wrap;
    } else if (type === "icon") {
      labelFor = null;
      input = h("div", { class: "ilb-icons", role: "radiogroup", "aria-labelledby": `${id}-l` },
        ["", ...Object.keys(icons)].map((name) => {
          const b = h("button", {
            type: "button", role: "radio", "aria-checked": String(name === value), title: name || "Без иконки", "aria-label": name || "Без иконки",
            onclick: () => { b.parentNode.querySelectorAll("button").forEach((x) => x.setAttribute("aria-checked", String(x === b))); set(name); },
          });
          b.innerHTML = name ? icons[name] : '<span class="ilb-none">—</span>';
          return b;
        }));
    } else if (type === "media" || type === "image") {
      labelFor = null;
      input = mediaField(f, value, set, type === "media");
    } else {
      input = h("input", { type: type === "url" ? "url" : "text", id, value, oninput: (e) => set(e.target.value) });
    }
    return h("div", { class: `ilb-field ilb-field--${type}` },
      h("label", { class: "ilb-label", id: `${id}-l`, for: labelFor }, f.label),
      input,
      f.hint ? h("p", { class: "ilb-hint" }, f.hint) : null);
  };

  const mediaField = (f, value, set, many) => {
    const list = h("ul", { class: "ilb-media" });
    let ids = String(value).split(",").map((s) => s.trim()).filter(Boolean);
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
    return h("div", { class: "ilb-mediafield" }, list, h("button", { type: "button", class: "ilb-btn ilb-btn--ghost", onclick: pick }, many ? "Выбрать в медиатеке" : "Выбрать картинку"));
  };

  const fieldsOf = (fields, vals, onChange) => Object.entries(fields).map(([n, f]) => control(f, vals[n] ?? f.default, (v) => { vals[n] = v; onChange(); }));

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
                h("button", { type: "button", "aria-label": "Удалить", onclick: (ev) => { ev.preventDefault(); state.items.splice(k, 1); draw(); refresh(); } }, "×"))),
            h("div", { class: "ilb-item__body" },
              fieldsOf(c.fields, it.values, () => { nameEl.textContent = label(); refresh(); }),
              c.content === false ? null : control({ type: "textarea", label: "Текст" }, it.content, (v) => { it.content = v; refresh(); })));
        }),
        h("button", { type: "button", class: "ilb-btn ilb-btn--ghost ilb-items__add", onclick: () => { state.items.push(newItem(e, true)); draw(); refresh(); } }, `+ Добавить: ${c.title.toLowerCase()}`));
      box.querySelectorAll("details").forEach((d, k) => d.addEventListener("toggle", () => { state.items[k].open = d.open; }));
    };
    draw();
    return box;
  };
  const newItem = (e, open = false) => ({ values: defaults(e.child.fields), content: e.child.content === false ? "" : e.child.content, open });

  /* ---------- views ---------- */

  const list = () => {
    state = null;
    dlg.classList.remove("is-form");
    insertBtn.closest(".ilb-foot").hidden = true;
    main.replaceChildren(h("div", { class: "ilb-list" },
      Object.entries(groups).map(([g, label]) => {
        const tiles = Object.entries(schema).filter(([, e]) => e.group === g)
          .map(([tag, e]) => h("button", { type: "button", class: "ilb-tile", "data-find": `${e.title} ${e.desc}`.toLowerCase(), onclick: () => form(tag) },
            dashicon(e.icon), h("span", {}, e.title)));
        return h("section", { class: "ilb-group" }, h("h3", {}, label), h("div", { class: "ilb-tiles" }, tiles));
      }),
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

  const form = (tag) => {
    const e = schema[tag];
    state = state && state.tag === tag ? state : {
      tag,
      values: defaults(e.fields),
      content: e.content === false ? "" : e.content,
      items: e.child ? Array.from({ length: e.child.items }, () => newItem(e)) : [],
    };
    dlg.classList.add("is-form");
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
      h("div", { class: "ilb-form" },
        h("nav", { class: "ilb-crumbs" },
          h("button", { type: "button", class: "ilb-link", onclick: () => { search.value = ""; list(); } }, "Все шорткоды"),
          h("span", { "aria-hidden": "true" }, " / "), h("strong", {}, e.title)),
        h("p", { class: "ilb-desc" }, e.desc),
        e.content === false || e.child ? null : control({ type: "textarea", label: "Текст" }, state.content, (v) => { state.content = v; refresh(); }),
        fieldsOf(e.fields, state.values, () => {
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
    main.querySelector(".ilb-form input, .ilb-form textarea, .ilb-form select, .ilb-form button:not(.ilb-link)")?.focus();
  };

  /* ---------- window ---------- */

  const copy = async (btn) => {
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
    insertBtn = h("button", { type: "button", class: "ilb-btn", onclick: () => { const c = codeBox.value; const cb = onInsert; dlg.close(); cb?.(c); } }, "Вставить");
    const copyBtn = h("button", { type: "button", class: "ilb-btn ilb-btn--ghost", onclick: (e) => copy(e.currentTarget) }, "Скопировать");
    const resetBtn = h("button", { type: "button", class: "ilb-btn ilb-btn--ghost", onclick: () => { const t = state.tag; state = null; form(t); } }, "Сбросить");
    main = h("div", { class: "ilb-main" });
    dlg = h("dialog", { class: "ilb", "aria-labelledby": "ilb-title" },
      h("header", { class: "ilb-head" },
        h("h2", { id: "ilb-title" }, "Вставить шорткод"),
        search,
        h("button", { type: "button", class: "ilb-close", "aria-label": "Закрыть", onclick: () => dlg.close() }, "×")),
      main,
      h("footer", { class: "ilb-foot", hidden: true }, insertBtn, copyBtn, resetBtn));
    dlg.addEventListener("close", () => { if (suspended) return; clearTimeout(previewTimer); opener?.focus?.(); });
    document.body.append(dlg);
  };

  const open = ({ tag = "", onInsert: cb = null } = {}) => {
    if (!dlg) build();
    opener = document.activeElement;
    onInsert = cb;
    insertBtn.hidden = !cb;
    search.value = "";
    state = null;
    if (tag && schema[tag]) form(tag); else list();
    if (!dlg.open) dlg.showModal();
    if (!tag) search.focus();
  };

  window.IlusBuilder = { open };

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

/*!
 * Iluhin settings screen, and the same fields in boxes of the page editor.
 * Copyright (c) 2026 Ilya Anisimov (https://iluh.in). All rights reserved.
 */
(() => {
  // a select's note follows the picked option
  document.addEventListener("change", (e) => {
    const field = e.target.closest?.(".ilu-field");
    if (e.target.type !== "radio" || !field) return;
    field.querySelectorAll(".ilu-note").forEach((n) => { n.hidden = n.dataset.note !== e.target.value; });
  });
  const form = document.getElementById("iluForm");
  // in the page editor the fields sit in boxes inside the editor's own form
  const root = form || document.querySelector(".ilu--box")?.closest("form");
  if (!root) return;
  root.querySelectorAll('.ilu-field input[type="range"]').forEach(slider => {
    const output = slider.nextElementSibling;
    if (!output?.matches("output")) return;
    const show = () => { output.value = slider.value + "%"; };
    slider.addEventListener("input", show);
    root.addEventListener("reset", () => requestAnimationFrame(show));
    show();
  });
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const tabs = $$(".ilu-tabs [role=tab]");
  const state = document.getElementById("iluState");
  const toast = document.getElementById("iluToast");

  // ---------- tabs: remembered in the URL hash ----------
  const show = (sec, focus) => {
    if (!tabs.some((t) => t.dataset.sec === sec)) sec = tabs[0].dataset.sec;
    tabs.forEach((t) => {
      const on = t.dataset.sec === sec;
      t.setAttribute("aria-selected", on);
      t.tabIndex = on ? 0 : -1;
      document.getElementById(`sec-${t.dataset.sec}`).hidden = !on;
      if (on && focus) t.focus();
    });
    history.replaceState(null, "", `#${sec}`);
    form.action = `options.php#${sec}`;
  };
  tabs.forEach((t, i) => {
    t.addEventListener("click", () => show(t.dataset.sec));
    t.addEventListener("keydown", (e) => {
      const step = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 }[e.key];
      if (!step) return;
      e.preventDefault();
      show(tabs[(i + step + tabs.length) % tabs.length].dataset.sec, true);
    });
  });
  if (tabs.length) show(location.hash.slice(1));
  // options.php drops the hash on redirect; keep the open tab through the referer
  const ref = form?.querySelector('input[name="_wp_http_referer"]');
  form?.addEventListener("submit", () => { if (ref) ref.value = ref.value.split("#")[0].replace(/&settings-updated=true/, "") + location.hash; });

  // section on/off is mirrored in the tab list
  $$("[data-toggle]").forEach((c) => c.addEventListener("change", () => {
    tabs.find((t) => t.dataset.sec === c.dataset.toggle).classList.toggle("is-off", !c.checked);
  }));

  // ---------- unsaved changes ----------
  let dirty = false;
  const setDirty = (on) => {
    dirty = on;
    if (!state) return;
    state.textContent = on ? "Есть несохранённые изменения" : "";
    state.classList.toggle("is-dirty", on);
  };
  root.addEventListener("input", () => setDirty(true));
  root.addEventListener("change", () => setDirty(true));
  // the page editor keeps its own watch over leaving with changes
  if (form) addEventListener("beforeunload", (e) => { if (dirty) { e.preventDefault(); e.returnValue = ""; } });
  form?.addEventListener("submit", () => {
    dirty = false;
    const btn = document.getElementById("iluSave");
    btn.setAttribute("aria-busy", "true");
    btn.querySelector("span").textContent = "Сохраняю…";
  });
  if (toast?.classList.contains("is-on")) setTimeout(() => toast.classList.remove("is-on"), 3200);

  // ---------- repeaters ----------
  let uid = Date.now();
  const syncRep = (rep) => rep.classList.toggle("is-full", rep.querySelectorAll(":scope > .ilu-rep__list > .ilu-row").length >= +rep.dataset.max);
  $$(".ilu-rep").forEach(syncRep);

  root.addEventListener("click", (e) => {
    const b = e.target.closest("button");
    if (!b) return;
    const row = b.closest(".ilu-row");
    const rep = b.closest(".ilu-rep");

    if (b.hasAttribute("data-fold")) {
      const open = row.classList.toggle("is-closed") === false;
      b.setAttribute("aria-expanded", open);
      return;
    }
    if (b.hasAttribute("data-help")) {
      b.setAttribute("aria-expanded", b.closest(".ilu-field").classList.toggle("is-help"));
      return;
    }
    if (b.hasAttribute("data-color-set")) {
      const text = b.closest(".ilu-color").querySelector("input[type=text]");
      text.value = b.dataset.colorSet;
      text.dispatchEvent(new Event("input", { bubbles: true }));
      return;
    }
    if (b.hasAttribute("data-add")) {
      const tpl = rep.querySelector(":scope > template");
      const id = String(uid++);
      const node = tpl.content.firstElementChild.cloneNode(true);
      // nested names and ids carry the placeholder; give the row a unique key
      $$("[name],[id],[for]", node).forEach((el) => ["name", "id", "for"].forEach((a) => el.hasAttribute(a) && el.setAttribute(a, el.getAttribute(a).replaceAll("__i__", id))));
      node.classList.add("is-new");
      node.classList.remove("is-closed");
      node.querySelector("[data-fold]")?.setAttribute("aria-expanded", "true");
      rep.querySelector(":scope > .ilu-rep__list").append(node);
      node.querySelector("input:not([type=hidden]):not([type=radio]),textarea")?.focus();
      syncRep(rep);
      setDirty(true);
    } else if (b.hasAttribute("data-del")) {
      const title = row.querySelector(".ilu-row__title").textContent.trim();
      if (!confirm(`Удалить «${title}»? Пункт исчезнет после сохранения.`)) return;
      const list = row.parentElement;
      row.remove();
      syncRep(list.closest(".ilu-rep"));
      setDirty(true);
    } else if (b.matches("[data-oup],[data-odown]")) {
      const item = b.closest(".ilu-order__item");
      const up = b.hasAttribute("data-oup");
      const sib = up ? item.previousElementSibling : item.nextElementSibling;
      if (!sib || !sib.matches(".ilu-order__item")) return;
      if (up) sib.before(item); else sib.after(item);
      const box = item.closest("[data-order]");
      box.querySelector(":scope > input").value = [...box.querySelectorAll(":scope > .ilu-order__item")].map((el) => el.dataset.key).join(",");
      b.focus(); setDirty(true);
    } else if (b.hasAttribute("data-up") && row.previousElementSibling) {
      row.previousElementSibling.before(row); b.focus(); setDirty(true);
    } else if (b.hasAttribute("data-down") && row.nextElementSibling) {
      row.nextElementSibling.after(row); b.focus(); setDirty(true);
    } else if (b.hasAttribute("data-pick")) {
      pick(b.closest(".ilu-media"));
    } else if (b.hasAttribute("data-reset")) {
      const m = b.closest(".ilu-media");
      m.querySelector("input").value = "0";
      m.querySelector("img,video").src = m.dataset.default;
      m.querySelector("img,video").hidden = !m.dataset.default;
      b.hidden = true;
      const clear = m.querySelector("[data-clear]");
      if (clear) clear.hidden = !m.dataset.default;
      setDirty(true);
    } else if (b.hasAttribute("data-clear")) {
      const m = b.closest(".ilu-media");
      m.querySelector("input").value = "-1";
      m.querySelector("video").removeAttribute("src");
      b.hidden = true;
      m.querySelector("[data-reset]").hidden = false;
      setDirty(true);
    }
  });

  // row titles follow their title or caption, else the first filled text (same order as the PHP)
  root.addEventListener("input", (e) => {
    const row = e.target.closest(".ilu-row");
    if (!row?.dataset.names || !e.target.matches("input[type=text],textarea")) return;
    const grid = row.querySelector(":scope > .ilu-grid");
    const text = row.dataset.names.split(",").map((k) => grid.querySelector(`[name$="[${k}]"]`)?.value.trim()).find(Boolean) || "";
    row.querySelector(".ilu-row__title").textContent = text.split(/\s+/).slice(0, 8).join(" ") || "Новый пункт";
  });

  // ---------- help behind a "?" button; it also opens while the field is being edited ----------
  $$(".ilu-field").forEach((f) => {
    if (!f.querySelector(":scope > .ilu-help, :scope > .ilu-rep > .ilu-help")) return;
    f.classList.add("has-help");
    const b = document.createElement("button");
    b.type = "button";
    b.className = "ilu-qm";
    b.dataset.help = "";
    b.textContent = "?";
    b.setAttribute("aria-label", "Подсказка");
    b.setAttribute("aria-expanded", "false");
    f.prepend(b);
  });

  // ---------- fields shown only for one value of a select ----------
  const conds = $$("[data-show-if]");
  const syncConds = () => conds.forEach((f) => {
    const on = root.querySelector(`input[name="${CSS.escape(f.dataset.showIf)}"]:checked`);
    f.hidden = !on || !f.dataset.showValue.split(" ").includes(on.value);
  });
  root.addEventListener("change", syncConds);
  syncConds();

  // ---------- colour: palette and code stay in step ----------
  $$("[data-color-for]").forEach((pick) => {
    const text = document.getElementById(pick.dataset.colorFor);
    pick.addEventListener("input", () => { text.value = pick.value; });
    text.addEventListener("input", () => { if (/^#[0-9a-f]{6}$/i.test(text.value)) pick.value = text.value; });
  });

  // ---------- search across every section ----------
  const find = document.getElementById("iluFind");
  const panes = $$(".ilu-pane");
  let opened = location.hash.slice(1);
  find?.addEventListener("input", () => {
    const q = find.value.trim().toLowerCase();
    form.classList.toggle("is-finding", !!q);
    if (!q) {
      $$(".is-miss").forEach((el) => el.classList.remove("is-miss"));
      show(opened);
      return;
    }
    if (!form.classList.contains("is-finding")) opened = location.hash.slice(1);
    panes.forEach((p) => {
      p.hidden = false;
      $$(".ilu-block", p).forEach((blk) => {
        const title = blk.querySelector("summary").textContent.toLowerCase();
        let hits = 0;
        $$(":scope > .ilu-grid > .ilu-field", blk).forEach((f) => {
          const hit = title.includes(q) || f.textContent.toLowerCase().includes(q);
          f.classList.toggle("is-miss", !hit);
          hits += hit;
        });
        blk.classList.toggle("is-miss", !hits);
        if (hits) blk.open = true;
      });
      p.classList.toggle("is-miss", !$$(".ilu-block:not(.is-miss)", p).length);
    });
  });
  tabs.forEach((t) => t.addEventListener("click", () => {
    if (!find?.value) { opened = t.dataset.sec; return; }
    find.value = "";
    find.dispatchEvent(new Event("input"));
    show(t.dataset.sec);
  }));

  // Settings only. Use the physical S key in either keyboard layout.
  if (form) {
    const hint = form.querySelector(".ilu-bar__key");
    if (hint) hint.textContent = "Удерживайте S · 1,5 с";
    const save = document.getElementById("iluSave");
    const busy = () => !save || save.disabled || save.getAttribute("aria-busy") === "true";
    const blocked = el => el?.isContentEditable ||
      el?.closest?.('textarea, select, input:not([type=radio]):not([type=checkbox]):not([type=range]):not([type=button]):not([type=submit]), [role="textbox"], [role="combobox"], [role="searchbox"]');
    const modal = () => document.body.classList.contains("modal-open") ||
      document.querySelector('dialog[open], [role="dialog"][aria-modal="true"]:not([hidden])');
    let timer = null, count = null;
    function cancelHold() {
      if (timer === null) return;
      clearTimeout(timer);
      clearInterval(count);
      timer = count = null;
      setDirty(dirty);
    }
    function submit() {
      if (!busy() && !document.hidden && document.hasFocus() && !modal()) form.requestSubmit(save);
    }
    addEventListener("keydown", e => {
      const isS = e.code === "KeyS" || (!e.code && /^[sы]$/i.test(e.key));
      if (!isS || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.isComposing) cancelHold();
      if (!isS || e.isComposing || e.defaultPrevented || e.altKey || e.shiftKey || modal()) return;
      if (e.ctrlKey || e.metaKey) {
        e.preventDefault();
        if (!e.repeat) submit();
        return;
      }
      if (e.repeat || timer !== null || busy() || blocked(e.target) || blocked(document.activeElement)) return;
      let seconds = 1.5;
      const show = () => { if (state) state.textContent = "До сохранения · " + seconds.toFixed(1).replace(".", ",") + " с"; };
      show();
      count = setInterval(() => { if (seconds > 0.5) { seconds -= 0.5; show(); } }, 500);
      timer = setTimeout(() => {
        cancelHold();
        if (!blocked(document.activeElement)) submit();
      }, 1500);
    }, true);
    addEventListener("keyup", cancelHold, true);
    addEventListener("blur", cancelHold);
    addEventListener("pagehide", cancelHold);
    document.addEventListener("visibilitychange", cancelHold);
    document.addEventListener("focusin", cancelHold, true);
    document.addEventListener("pointerdown", cancelHold, true);
    document.addEventListener("compositionstart", cancelHold, true);
    form.addEventListener("submit", cancelHold, true);
  }

  // ---------- media picker ----------
  function pick(m) {
    if (!window.wp?.media) return;
    const video = m.dataset.kind === "video";
    const frame = wp.media(video
      ? { title: "Выберите видео", button: { text: "Поставить это видео" }, library: { type: "video" }, multiple: false }
      : { title: "Выберите фото", button: { text: "Поставить это фото" }, library: { type: "image" }, multiple: false });
    frame.on("select", () => {
      const a = frame.state().get("selection").first().toJSON();
      m.querySelector("input").value = a.id;
      m.querySelector("img,video").src = video ? a.url : a.sizes?.medium?.url || a.url;
      m.querySelector("img,video").hidden = false;
      m.querySelector("[data-reset]").hidden = false;
      const clear = m.querySelector("[data-clear]");
      if (clear) clear.hidden = false;
      setDirty(true);
    });
    frame.open();
  }
})();

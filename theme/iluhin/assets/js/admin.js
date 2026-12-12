/*!
 * Iluhin settings screen.
 * Copyright (c) 2026 Ilya Anisimov (https://iluh.in). All rights reserved.
 */
(() => {
  const form = document.getElementById("iluForm");
  if (!form) return;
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
  show(location.hash.slice(1));
  // options.php drops the hash on redirect; keep the open tab through the referer
  const ref = form.querySelector('input[name="_wp_http_referer"]');
  form.addEventListener("submit", () => { if (ref) ref.value = ref.value.split("#")[0].replace(/&settings-updated=true/, "") + location.hash; });

  // section on/off is mirrored in the tab list
  $$("[data-toggle]").forEach((c) => c.addEventListener("change", () => {
    tabs.find((t) => t.dataset.sec === c.dataset.toggle).classList.toggle("is-off", !c.checked);
  }));

  // ---------- unsaved changes ----------
  let dirty = false;
  const setDirty = (on) => {
    dirty = on;
    state.textContent = on ? "Есть несохранённые изменения" : "";
    state.classList.toggle("is-dirty", on);
  };
  form.addEventListener("input", () => setDirty(true));
  form.addEventListener("change", () => setDirty(true));
  addEventListener("beforeunload", (e) => { if (dirty) { e.preventDefault(); e.returnValue = ""; } });
  form.addEventListener("submit", () => {
    dirty = false;
    const btn = document.getElementById("iluSave");
    btn.setAttribute("aria-busy", "true");
    btn.querySelector("span").textContent = "Сохраняю…";
  });
  if (toast.classList.contains("is-on")) setTimeout(() => toast.classList.remove("is-on"), 3200);

  // ---------- repeaters ----------
  let uid = Date.now();
  const syncRep = (rep) => rep.classList.toggle("is-full", rep.querySelectorAll(":scope > .ilu-rep__list > .ilu-row").length >= +rep.dataset.max);
  $$(".ilu-rep").forEach(syncRep);

  form.addEventListener("click", (e) => {
    const b = e.target.closest("button");
    if (!b) return;
    const row = b.closest(".ilu-row");
    const rep = b.closest(".ilu-rep");

    if (b.hasAttribute("data-add")) {
      const tpl = rep.querySelector(":scope > template");
      const id = String(uid++);
      const node = tpl.content.firstElementChild.cloneNode(true);
      // nested names and ids carry the placeholder; give the row a unique key
      $$("[name],[id],[for]", node).forEach((el) => ["name", "id", "for"].forEach((a) => el.hasAttribute(a) && el.setAttribute(a, el.getAttribute(a).replaceAll("__i__", id))));
      node.classList.add("is-new");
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
    } else if (b.hasAttribute("data-up") && row.previousElementSibling) {
      row.previousElementSibling.before(row); b.focus(); setDirty(true);
    } else if (b.hasAttribute("data-down") && row.nextElementSibling) {
      row.nextElementSibling.after(row); b.focus(); setDirty(true);
    } else if (b.hasAttribute("data-pick")) {
      pick(b.closest(".ilu-media"));
    } else if (b.hasAttribute("data-reset")) {
      const m = b.closest(".ilu-media");
      m.querySelector("input").value = "0";
      m.querySelector("img").src = m.dataset.default;
      b.hidden = true;
      setDirty(true);
    }
  });

  // row titles follow their first text field
  form.addEventListener("input", (e) => {
    const row = e.target.closest(".ilu-row");
    if (!row || !e.target.matches("input[type=text],textarea")) return;
    const first = row.querySelector(":scope > .ilu-grid input[type=text], :scope > .ilu-grid textarea");
    if (first === e.target) row.querySelector(".ilu-row__title").textContent = e.target.value.trim().split(/\s+/).slice(0, 8).join(" ") || "Новый пункт";
  });

  // ---------- media picker ----------
  function pick(m) {
    if (!window.wp?.media) return;
    const frame = wp.media({ title: "Выберите фото", button: { text: "Поставить это фото" }, library: { type: "image" }, multiple: false });
    frame.on("select", () => {
      const a = frame.state().get("selection").first().toJSON();
      m.querySelector("input").value = a.id;
      m.querySelector("img").src = a.sizes?.medium?.url || a.url;
      m.querySelector("[data-reset]").hidden = false;
      setDirty(true);
    });
    frame.open();
  }
})();

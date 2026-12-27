/*!
 * ILUHIN TOOLS admin kit: save bar state, "saved" toast, module switches, copy buttons, filters.
 * Copyright (c) 2026 Ilya Anisimov (https://iluh.in). All rights reserved.
 */
(() => {
  const toast = (text) => {
    const el = document.createElement("div");
    el.className = "itk-toast";
    el.setAttribute("role", "status");
    el.textContent = text;
    document.body.append(el);
    requestAnimationFrame(() => el.classList.add("is-on"));
    setTimeout(() => { el.classList.remove("is-on"); setTimeout(() => el.remove(), 400); }, 2600);
  };

  const url = new URL(location.href);
  if (url.searchParams.has("settings-updated") || url.searchParams.has("saved")) {
    if (!document.querySelector(".itk .notice-error")) toast("Сохранено");
    url.searchParams.delete("settings-updated");
    url.searchParams.delete("saved");
    history.replaceState(null, "", url); // a reload must not show the toast again
  }

  // On a phone the navigation and the tabs scroll sideways: the current one must be in sight.
  document.querySelectorAll('.itk-nav [aria-current="page"], .itk-seg [aria-current="page"]').forEach((link) => {
    const row = link.parentElement;
    row.scrollLeft = link.offsetLeft - row.offsetLeft - (row.clientWidth - link.offsetWidth) / 2;
  });

  // Save bar: says when the form has unsaved changes.
  document.querySelectorAll("form[data-itk-form]").forEach((form) => {
    const state = form.querySelector(".itk-bar__state");
    if (!state) return;
    const idle = state.textContent;
    const mark = () => { state.textContent = state.dataset.dirty; state.classList.add("is-dirty"); };
    form.addEventListener("input", mark);
    form.addEventListener("change", mark);
    form.addEventListener("submit", () => { state.textContent = idle; state.classList.remove("is-dirty"); });
  });

  // Saving from the keyboard, as in the theme: hold S for 1.5 s, or Ctrl/Cmd+S. The physical key, so both layouts work.
  const barForm = () => [...document.querySelectorAll("form[data-itk-form]")]
    .find((f) => f.querySelector(".itk-bar")?.getClientRects().length);
  const typing = (el) => el?.isContentEditable || el?.closest?.('textarea, select, input:not([type=radio]):not([type=checkbox]):not([type=range]):not([type=button]):not([type=submit]), [role="textbox"], [role="combobox"], [role="searchbox"]');
  const modal = () => document.body.classList.contains("modal-open") ||
    document.querySelector('dialog[open], [role="dialog"][aria-modal="true"]:not([hidden])');
  let hold = null;
  const cancelHold = () => {
    if (!hold) return;
    clearTimeout(hold.timer);
    clearInterval(hold.count);
    if (hold.state) hold.state.textContent = hold.text;
    hold = null;
  };
  const save = (form) => {
    const button = form.querySelector('.itk-bar [type="submit"]');
    if (!button.disabled && !document.hidden && !modal()) form.requestSubmit(button);
  };
  addEventListener("keydown", (e) => {
    const isS = e.code === "KeyS" || (!e.code && /^[sы]$/i.test(e.key));
    if (!isS || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.isComposing) cancelHold();
    const form = isS && !e.isComposing && !e.defaultPrevented && !e.altKey && !e.shiftKey && !modal() && barForm();
    if (!form) return;
    if (e.ctrlKey || e.metaKey) {
      e.preventDefault();
      if (!e.repeat) save(form);
      return;
    }
    if (e.repeat || hold || typing(e.target) || typing(document.activeElement)) return;
    const state = form.querySelector(".itk-bar__state");
    let seconds = 1.5;
    const show = () => { if (state) state.textContent = "До сохранения · " + seconds.toFixed(1).replace(".", ",") + " с"; };
    hold = {
      state, text: state?.textContent,
      count: setInterval(() => { if (seconds > 0.5) { seconds -= 0.5; show(); } }, 500),
      timer: setTimeout(() => { cancelHold(); if (!typing(document.activeElement)) save(form); }, 1500),
    };
    show();
  }, true);
  ["keyup", "blur", "pagehide"].forEach((type) => addEventListener(type, cancelHold, true));
  ["visibilitychange", "focusin", "pointerdown", "compositionstart", "submit"].forEach((type) => document.addEventListener(type, cancelHold, true));

  // Module switch: the card dims and its chip says "Выключен" right away.
  document.querySelectorAll(".itk-mod .itk-switch input").forEach((box) => box.addEventListener("change", () => {
    const card = box.closest(".itk-mod");
    const chip = card.querySelector(".itk-chip");
    card.classList.toggle("is-off", !box.checked);
    chip.textContent = box.checked ? chip.dataset.on : chip.dataset.off;
  }));

  // A button that destroys something asks first.
  document.querySelectorAll("[data-itk-confirm]").forEach((button) => button.addEventListener("click", (e) => {
    if (!confirm(button.dataset.itkConfirm)) e.preventDefault();
  }));

  // File area: shows the chosen archive and keeps the button off until there is one.
  document.querySelectorAll(".itk-drop").forEach((area) => {
    const input = area.querySelector("input");
    const name = area.querySelector("[data-itk-file]");
    const hint = area.querySelector("[data-itk-file-hint]");
    const button = area.closest("form").querySelector("[type=submit]");
    const empty = [name.textContent, hint.textContent];
    const show = () => {
      const file = input.files[0];
      const bad = !!file && !/\.zip$/i.test(file.name);
      area.classList.remove("is-over");
      area.classList.toggle("is-set", !!file && !bad);
      area.classList.toggle("is-bad", bad);
      name.textContent = file ? file.name : empty[0];
      hint.textContent = !file ? empty[1] : bad ? "Нужен архив .zip. Выберите другой файл" : `${Math.max(1, Math.round(file.size / 1024))} КБ. Нажмите, чтобы выбрать другой`;
      button.disabled = !file || bad;
    };
    input.addEventListener("change", show);
    input.addEventListener("dragenter", () => area.classList.add("is-over"));
    for (const type of ["dragleave", "drop"]) input.addEventListener(type, () => area.classList.remove("is-over"));
    show();
  });

  // Copy: [data-itk-copy] copies the value or text of the element its value points to.
  document.addEventListener("click", async (e) => {
    const btn = e.target.closest("[data-itk-copy]");
    if (!btn) return;
    const src = btn.closest("[data-itk-copy-scope]")?.querySelector(btn.dataset.itkCopy);
    if (!src) return;
    const text = "value" in src ? src.value : src.textContent;
    let ok = true;
    try { await navigator.clipboard.writeText(text); }
    catch { // a site without HTTPS has no clipboard object
      if (src.select) src.select(); else getSelection().selectAllChildren(src);
      ok = document.execCommand("copy");
    }
    if (btn.dataset.busy) return;
    btn.dataset.busy = "1";
    const label = btn.textContent;
    btn.textContent = ok ? "Скопировано" : "Не вышло, скопируйте вручную";
    setTimeout(() => { btn.textContent = label; delete btn.dataset.busy; }, 1500);
  });

  // Filter: <input data-itk-filter="selector of items"> hides items without the typed text.
  document.querySelectorAll("[data-itk-filter]").forEach((input) => {
    const items = [...document.querySelectorAll(input.dataset.itkFilter)];
    const empty = document.getElementById(input.dataset.itkEmpty || "");
    input.addEventListener("input", () => {
      const q = input.value.trim().toLowerCase();
      let shown = 0;
      items.forEach((item) => {
        item.hidden = q !== "" && !item.textContent.toLowerCase().includes(q);
        shown += item.hidden ? 0 : 1;
      });
      if (empty) empty.hidden = shown > 0;
    });
  });
})();

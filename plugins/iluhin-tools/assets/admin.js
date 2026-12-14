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
    toast("Сохранено");
    url.searchParams.delete("settings-updated");
    url.searchParams.delete("saved");
    history.replaceState(null, "", url); // a reload must not show the toast again
  }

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

  // Module switch: the card dims and its chip says "Выключен" right away.
  document.querySelectorAll(".itk-mod .itk-switch input").forEach((box) => box.addEventListener("change", () => {
    const card = box.closest(".itk-mod");
    const chip = card.querySelector(".itk-chip");
    card.classList.toggle("is-off", !box.checked);
    chip.textContent = box.checked ? chip.dataset.on : chip.dataset.off;
  }));

  // Copy: [data-itk-copy] copies the value or text of the element its value points to.
  document.addEventListener("click", async (e) => {
    const btn = e.target.closest("[data-itk-copy]");
    if (!btn) return;
    const src = btn.closest("[data-itk-copy-scope]")?.querySelector(btn.dataset.itkCopy);
    if (!src) return;
    const text = "value" in src ? src.value : src.textContent;
    try { await navigator.clipboard.writeText(text); }
    catch { src.select?.(); document.execCommand("copy"); }
    const label = btn.textContent;
    btn.textContent = "Скопировано";
    setTimeout(() => { btn.textContent = label; }, 1500);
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

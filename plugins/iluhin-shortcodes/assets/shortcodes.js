/* Iluhin Shortcodes: tabs (click and arrow keys, WAI-ARIA tabs pattern). */
(() => {
  const select = (tabs, btn) => {
    tabs.querySelectorAll(":scope > .ilus-tabs__list > [role='tab']").forEach((b) => {
      const on = b === btn;
      b.setAttribute("aria-selected", on ? "true" : "false");
      b.tabIndex = on ? 0 : -1;
      const panel = document.getElementById(b.getAttribute("aria-controls"));
      if (panel) panel.hidden = !on;
    });
  };
  document.querySelectorAll("[data-ilus-tabs]").forEach((tabs) => {
    const list = tabs.querySelector(":scope > .ilus-tabs__list");
    if (!list) return;
    list.addEventListener("click", (e) => {
      const btn = e.target.closest("[role='tab']");
      if (btn) select(tabs, btn);
    });
    list.addEventListener("keydown", (e) => {
      const all = [...list.querySelectorAll("[role='tab']")];
      const i = all.indexOf(document.activeElement);
      if (i < 0) return;
      const step = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key];
      let next = null;
      if (step) next = all[(i + step + all.length) % all.length];
      if (e.key === "Home") next = all[0];
      if (e.key === "End") next = all[all.length - 1];
      if (!next) return;
      e.preventDefault();
      next.focus();
      select(tabs, next);
    });
  });
})();

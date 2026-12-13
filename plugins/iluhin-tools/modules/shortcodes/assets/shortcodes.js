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

/* Iluhin Shortcodes: lightbox in a native <dialog>; arrows page through the images of the page. */
(() => {
  const links = [...document.querySelectorAll("a[data-ilus-lightbox]")];
  if (!links.length || typeof HTMLDialogElement !== "function") return;
  const images = links.filter((a) => a.dataset.ilusLightbox === "image");
  const dlg = document.createElement("dialog");
  dlg.className = "ilus-lb";
  dlg.setAttribute("aria-label", "Просмотр");
  dlg.innerHTML =
    '<div class="ilus-lb__stage"></div><p class="ilus-lb__cap"></p><span class="ilus-lb__count"></span>' +
    '<button type="button" class="ilus-lb__close" aria-label="Закрыть">&times;</button>' +
    '<button type="button" class="ilus-lb__prev" aria-label="Предыдущая">&larr;</button>' +
    '<button type="button" class="ilus-lb__next" aria-label="Следующая">&rarr;</button>';
  document.body.append(dlg);
  const stage = dlg.querySelector(".ilus-lb__stage");
  const cap = dlg.querySelector(".ilus-lb__cap");
  const count = dlg.querySelector(".ilus-lb__count");
  const prev = dlg.querySelector(".ilus-lb__prev");
  const next = dlg.querySelector(".ilus-lb__next");
  let index = -1;

  const show = (a) => {
    const type = a.dataset.ilusLightbox;
    const alt = a.querySelector("img")?.alt || "";
    const node = document.createElement(type === "image" ? "img" : "iframe");
    node.src = a.href;
    if (type === "image") node.alt = alt;
    else { node.allow = "autoplay; encrypted-media; picture-in-picture; fullscreen"; node.title = a.dataset.title || "Видео"; }
    stage.replaceChildren(node);
    cap.textContent = a.dataset.title || alt;
    index = images.indexOf(a);
    const many = index >= 0 && images.length > 1;
    prev.hidden = next.hidden = count.hidden = !many;
    count.textContent = many ? `${index + 1} / ${images.length}` : "";
    if (!dlg.open) dlg.showModal();
  };
  const step = (dir) => { if (index >= 0) show(images[(index + dir + images.length) % images.length]); };

  links.forEach((a) => a.addEventListener("click", (e) => {
    if (e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
    e.preventDefault();
    show(a);
  }));
  dlg.querySelector(".ilus-lb__close").addEventListener("click", () => dlg.close());
  prev.addEventListener("click", () => step(-1));
  next.addEventListener("click", () => step(1));
  // A click or tap outside the card (on the dimmed page) closes the viewer; the backdrop reports the dialog as target.
  dlg.addEventListener("click", (e) => {
    if (e.target !== dlg) return;
    const r = dlg.getBoundingClientRect();
    if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) dlg.close();
  });
  dlg.addEventListener("keydown", (e) => {
    if (e.key === "ArrowRight") step(1);
    if (e.key === "ArrowLeft") step(-1);
  });
  // Stop video playback when the viewer closes.
  dlg.addEventListener("close", () => stage.replaceChildren());
  let x0 = null;
  dlg.addEventListener("touchstart", (e) => { x0 = e.touches[0].clientX; }, { passive: true });
  dlg.addEventListener("touchend", (e) => {
    if (x0 === null) return;
    const dx = e.changedTouches[0].clientX - x0;
    if (Math.abs(dx) > 50) step(dx < 0 ? 1 : -1);
    x0 = null;
  });
})();

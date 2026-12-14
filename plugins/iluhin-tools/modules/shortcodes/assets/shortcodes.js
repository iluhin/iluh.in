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

/* Iluhin Shortcodes: animate a short phrase once when it comes into view. */
(() => {
  const callouts = document.querySelectorAll("[data-ilus-text-motion]");
  if (!callouts.length || typeof Intl.Segmenter !== "function" || !Element.prototype.animate) return;

  const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
  const graphemes = new Intl.Segmenter(undefined, { granularity: "grapheme" });
  const transforms = (...values) => values.map((transform) => ({ transform }));
  const effects = {
    flip: transforms("perspective(8em) rotateX(0deg)", "perspective(8em) rotateX(360deg)"),
    wave: transforms("none", "scale(1.25)", "none"),
    pulse: transforms("none", "scale(.9)", "scale(1.12)", "none"),
    bounce: transforms("none", "translateY(-.28em)", "none", "translateY(-.11em)", "none"),
    swing: transforms("none", "rotate(-16deg)", "rotate(12deg)", "rotate(-6deg)", "none"),
    glide: transforms("translateX(-.2em)", "translateX(.08em)", "none"),
    fade: [{ opacity: 1 }, { opacity: .25 }, { opacity: 1 }],
    shake: transforms("none", "translateX(-.09em)", "translateX(.09em)", "translateX(-.05em)", "none"),
  };

  const play = (callout) => {
    const effect = callout.dataset.ilusTextMotion;
    const frames = effects[effect];
    if (reducedMotion.matches || !Array.isArray(frames)) return;

    const text = callout.textContent;
    const source = document.createElement("span");
    source.className = "ilus-text-callout__source";
    source.textContent = text;

    const visual = document.createElement("span");
    visual.className = "ilus-text-callout__motion";
    visual.setAttribute("aria-hidden", "true");
    const letters = [];
    text.split(/( +)/).filter(Boolean).forEach((part) => {
      if (part.startsWith(" ")) {
        visual.append(part);
        return;
      }
      const word = document.createElement("span");
      word.className = "ilus-text-callout__word";
      for (const { segment } of graphemes.segment(part)) {
        const letter = document.createElement("span");
        letter.className = "ilus-text-callout__letter";
        letter.textContent = segment;
        word.append(letter);
        letters.push(letter);
      }
      visual.append(word);
    });

    callout.replaceChildren(source, visual);
    const pulse = effect === "pulse";
    const stagger = pulse ? 0 : Math.min(45, 850 / Math.max(1, letters.length - 1));
    const animations = letters.map((letter, index) => letter.animate(frames, {
      duration: 650,
      delay: index * stagger,
      iterations: pulse ? 2 : 1,
      easing: "ease-in-out",
    }).finished);

    Promise.allSettled(animations).then(() => callout.replaceChildren(...source.childNodes));
  };

  if (typeof IntersectionObserver !== "function") {
    callouts.forEach(play);
    return;
  }
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(({ target, isIntersecting }) => {
      if (!isIntersecting) return;
      observer.unobserve(target);
      play(target);
    });
  });
  callouts.forEach((callout) => observer.observe(callout));
})();

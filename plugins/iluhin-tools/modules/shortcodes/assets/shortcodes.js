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
  const word = (s) => window.ilusText?.[s] || s; // translated by the page
  const attr = (s) => s.replace(/[&<>"]/g, (c) => `&#${c.charCodeAt()};`);
  const links = [...document.querySelectorAll("a[data-ilus-lightbox]")];
  if (!links.length || typeof HTMLDialogElement !== "function") return;
  const images = links.filter((a) => a.dataset.ilusLightbox === "image");
  const dlg = document.createElement("dialog");
  dlg.className = "ilus-lb";
  dlg.setAttribute("aria-label", word("Просмотр"));
  dlg.innerHTML =
    '<div class="ilus-lb__stage"></div><p class="ilus-lb__cap"></p><span class="ilus-lb__count"></span>' +
    '<button type="button" class="ilus-lb__close" aria-label="' + attr(word("Закрыть")) + '">&times;</button>' +
    '<button type="button" class="ilus-lb__prev" aria-label="' + attr(word("Предыдущая")) + '">&larr;</button>' +
    '<button type="button" class="ilus-lb__next" aria-label="' + attr(word("Следующая")) + '">&rarr;</button>';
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
    else { node.allow = "autoplay; encrypted-media; picture-in-picture; fullscreen"; node.title = a.dataset.title || word("Видео"); }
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

/* Iluhin Shortcodes: play text effects while the phrase is in view. */
(() => {
  const callouts = document.querySelectorAll("[data-ilus-text-motion]");
  if (!callouts.length || typeof Intl.Segmenter !== "function" || !Element.prototype.animate) return;

  const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
  const graphemes = new Intl.Segmenter(undefined, { granularity: "grapheme" });
  const transforms = (...values) => values.map((transform) => ({ transform }));
  const originalEffect = (frames, options = {}) => ({
    frames, unit: "letter", duration: 650, stagger: 45, staggerWindow: 850,
    easing: "ease-in-out", fill: "none", ...options,
  });
  const effects = {
    flip: {
      unit: "letter", duration: 820, stagger: 82, easing: "ease-in-out",
      frames: [
        { transform: "perspective(4em) rotateX(0deg)" },
        { transform: "perspective(4em) rotateX(180deg)", offset: .48 },
        { transform: "perspective(4em) rotateX(360deg)" },
      ],
    },
    wave: {
      unit: "letter", duration: 850, stagger: 100, easing: "ease-in-out",
      frames: transforms("scale(1)", "scale(1.5)", "scale(.89)", "scale(1)"),
    },
    pulse: {
      unit: "phrase", duration: 1050,
      frames: [
        { transform: "scale(1)", easing: "ease-out" },
        { transform: "scale(1.2)", offset: .15, easing: "ease-in" },
        { transform: "scale(1)", offset: .31, easing: "ease-out" },
        { transform: "scale(1.12)", offset: .46, easing: "ease-in-out" },
        { transform: "scale(1)" },
      ],
    },
    bounce: {
      unit: "letter", duration: 950, stagger: 76,
      frames: [
        { transform: "translateY(0) scaleY(1)", easing: "ease-out" },
        { transform: "translateY(-.72em) scaleY(1)", offset: .3, easing: "ease-in" },
        { transform: "translateY(0) scaleY(.78)", offset: .56, easing: "ease-out" },
        { transform: "translateY(-.25em) scaleY(1)", offset: .72, easing: "ease-in" },
        { transform: "translateY(0) scaleY(1)" },
      ],
    },
    swing: {
      unit: "letter", duration: 1250, stagger: 34, easing: "ease-in-out",
      frames: transforms("rotate(0deg)", "rotate(-40deg)", "rotate(34deg)", "rotate(-19deg)", "rotate(8deg)", "rotate(0deg)"),
    },
    glide: {
      unit: "word", duration: 950, stagger: 220, easing: "cubic-bezier(.16,1,.3,1)",
      frames: [
        { transform: "translateX(1.35em)", opacity: 0 },
        { transform: "translateX(0)", opacity: 1 },
      ],
    },
    fade: {
      unit: "phrase", duration: 1450, easing: "ease-out",
      frames: [
        { opacity: 0, filter: "blur(.26em)" },
        { opacity: 1, filter: "blur(0)" },
      ],
    },
    shake: {
      unit: "phrase", duration: 520,
      frames: transforms("translateX(0)", "translateX(-.22em)", "translateX(.22em)", "translateX(-.18em)", "translateX(.14em)", "translateX(-.08em)", "translateX(0)"),
    },
    classic_flip: originalEffect(transforms("perspective(8em) rotateX(0deg)", "perspective(8em) rotateX(360deg)")),
    classic_wave: originalEffect(transforms("none", "scale(1.25)", "none")),
    classic_pulse: originalEffect(transforms("none", "scale(.9)", "scale(1.12)", "none"), { stagger: 0, iterations: 2 }),
    classic_bounce: originalEffect(transforms("none", "translateY(-.28em)", "none", "translateY(-.11em)", "none")),
    classic_swing: originalEffect(transforms("none", "rotate(-16deg)", "rotate(12deg)", "rotate(-6deg)", "none")),
    classic_glide: originalEffect(transforms("translateX(-.2em)", "translateX(.08em)", "none")),
    classic_fade: originalEffect([{ opacity: 1 }, { opacity: .25 }, { opacity: 1 }]),
    classic_shake: originalEffect(transforms("none", "translateX(-.09em)", "translateX(.09em)", "translateX(-.05em)", "none")),
  };

  const motionTargets = (visual, text, unit) => {
    if (unit === "phrase") {
      visual.classList.add("ilus-text-callout__motion--phrase");
      visual.textContent = text;
      return [visual];
    }

    const targets = [];
    for (const part of text.split(/( +)/).filter(Boolean)) {
      if (part.startsWith(" ")) {
        visual.append(part);
        continue;
      }
      const word = document.createElement("span");
      word.className = "ilus-text-callout__word";
      visual.append(word);
      if (unit === "word") {
        word.textContent = part;
        targets.push(word);
        continue;
      }
      for (const { segment } of graphemes.segment(part)) {
        const letter = document.createElement("span");
        letter.className = "ilus-text-callout__letter";
        letter.textContent = segment;
        word.append(letter);
        targets.push(letter);
      }
    }
    return targets;
  };

  const play = async (callout, effect) => {
    const text = callout.textContent;
    const source = document.createElement("span");
    source.className = "ilus-text-callout__source";
    source.textContent = text;

    const visual = document.createElement("span");
    visual.className = "ilus-text-callout__motion";
    visual.setAttribute("aria-hidden", "true");
    const targets = motionTargets(visual, text, effect.unit);

    callout.replaceChildren(source, visual);
    const stagger = Math.min(effect.stagger ?? 0, (effect.staggerWindow ?? 1050) / Math.max(1, targets.length - 1));
    const animations = targets.map((target, index) => target.animate(effect.frames, {
      duration: effect.duration,
      delay: index * stagger,
      easing: effect.easing ?? "linear",
      iterations: effect.iterations ?? 1,
      fill: effect.fill ?? "backwards",
    }).finished);

    await Promise.allSettled(animations);
    callout.replaceChildren(...source.childNodes);
  };

  const playback = (callout, effect) => {
    const pause = Number(callout.dataset.ilusTextPause ?? 1000);
    const repeat = callout.dataset.ilusTextRepeat;
    let remaining = repeat === "0" ? Infinity : Math.max(1, Number.parseInt(repeat, 10) || 1);
    let visible = false;
    let playing = false;
    let timer = null;
    let nextStart = 0;

    const update = () => {
      if (!visible || reducedMotion.matches) {
        clearTimeout(timer);
        timer = null;
        return;
      }
      if (playing || remaining === 0 || timer !== null) return;
      timer = setTimeout(async () => {
        timer = null;
        if (reducedMotion.matches) return;
        playing = true;
        remaining--;
        await play(callout, effect);
        playing = false;
        nextStart = performance.now() + pause;
        update();
      }, Math.max(0, Math.ceil(nextStart - performance.now())));
    };

    return {
      update,
      setVisible(value) {
        visible = value;
        update();
      },
    };
  };

  const controllers = new Map();
  for (const callout of callouts) {
    const effect = effects[callout.dataset.ilusTextMotion];
    if (Array.isArray(effect?.frames)) controllers.set(callout, playback(callout, effect));
  }
  reducedMotion.addEventListener("change", () => controllers.forEach((controller) => controller.update()));

  if (typeof IntersectionObserver !== "function") {
    controllers.forEach((controller) => controller.setVisible(true));
    return;
  }
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(({ target, isIntersecting }) => controllers.get(target).setVisible(isIntersecting));
  });
  controllers.forEach((_, callout) => observer.observe(callout));
})();

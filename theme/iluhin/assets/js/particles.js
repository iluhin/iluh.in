/*!
 * Iluhin hero portrait made of particles.
 * Copyright (c) 2026 Ilya Anisimov (https://iluh.in). All rights reserved.
 *
 * On load the portrait assembles from dots, then the photo fades in over them.
 * With a mouse, a hole follows the cursor: the photo is masked out there and its dots scatter.
 */
(() => {
  const hero = document.querySelector('.hero[data-effect="particles"]');
  if (!hero) return;
  const box = hero.querySelector(".hero__photo");
  const img = box && box.querySelector("img");
  const reveal = () => hero.classList.remove("hero--assemble");
  if (!img || matchMedia("(prefers-reduced-motion: reduce)").matches || !window.CanvasRenderingContext2D) return reveal();

  const RADIUS = 120;
  const fine = matchMedia("(pointer: fine) and (min-width: 1024px)").matches;
  const cv = document.createElement("canvas");
  cv.className = "hero__dots";
  cv.setAttribute("aria-hidden", "true");
  box.append(cv);
  const ctx = cv.getContext("2d");
  const acc = getComputedStyle(document.documentElement).getPropertyValue("--acc").trim() || "#ffb627";

  let dots = [], W = 0, H = 0, step = 7, raf = 0, mode = "intro", t0 = 0;
  let mx = -1e4, my = -1e4, hr = 0, hrGoal = 0, visible = true;

  // Sample the photo the way CSS shows it: object-fit cover at the computed object-position.
  function build() {
    const r = box.getBoundingClientRect();
    W = r.width; H = r.height;
    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    cv.width = Math.round(W * dpr); cv.height = Math.round(H * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    step = W < 700 ? 5 : 7;
    const cols = Math.ceil(W / step), rows = Math.ceil(H / step);
    const off = document.createElement("canvas");
    off.width = cols; off.height = rows;
    const o = off.getContext("2d", { willReadFrequently: true });
    const [px, py] = getComputedStyle(img).objectPosition.split(" ").map((v) => (v.endsWith("%") ? parseFloat(v) / 100 : 0.5));
    const s = Math.max(cols / img.naturalWidth, rows / img.naturalHeight);
    const dw = img.naturalWidth * s, dh = img.naturalHeight * s;
    o.filter = getComputedStyle(img).filter;
    o.drawImage(img, (cols - dw) * px, (rows - dh) * py, dw, dh);
    const data = o.getImageData(0, 0, cols, rows).data; // throws on a cross-origin image

    const prev = dots;
    dots = [];
    for (let y = 0; y < rows; y++) {
      for (let x = 0; x < cols; x++) {
        const i = (y * cols + x) * 4;
        const l = (data[i] * 0.299 + data[i + 1] * 0.587 + data[i + 2] * 0.114) / 255;
        if (l < 0.09) continue; // the dark backdrop stays empty
        const hx = x * step + step / 2, hy = y * step + step / 2;
        const a = Math.random() * Math.PI * 2, d = (0.4 + Math.random() * 0.8) * Math.max(W, H) * 0.5;
        dots.push({
          hx, hy,
          x: prev.length ? hx : hx + Math.cos(a) * d,
          y: prev.length ? hy : hy + Math.sin(a) * d,
          size: step * (0.25 + 0.6 * l),
          level: Math.min(5, Math.floor(l * 6)),
          amber: Math.random() < 0.06,
          delay: Math.random() * 0.5,
        });
      }
    }
  }

  const FILLS = [0.25, 0.4, 0.55, 0.7, 0.85, 1].map((a) => `rgba(241,239,234,${a})`);

  function draw(alphaNear) {
    ctx.clearRect(0, 0, W, H);
    // batch by colour: setting fillStyle per dot is the expensive part
    for (let lv = 0; lv <= 6; lv++) {
      ctx.fillStyle = lv === 6 ? acc : FILLS[lv];
      for (const p of dots) {
        if ((lv === 6) !== p.amber || (lv < 6 && p.level !== lv)) continue;
        if (alphaNear && Math.hypot(p.hx - mx, p.hy - my) > hr * 1.15) continue;
        ctx.fillRect(p.x - p.size / 2, p.y - p.size / 2, p.size, p.size);
      }
    }
  }

  function intro(t) {
    const e = (t - t0) / 1000;
    let settled = true;
    for (const p of dots) {
      const k = Math.min(1, Math.max(0, (e - p.delay) / 1.1));
      const f = 1 - (1 - k) ** 3;
      p.x += (p.hx - p.x) * (0.04 + f * 0.2);
      p.y += (p.hy - p.y) * (0.04 + f * 0.2);
      if (Math.abs(p.hx - p.x) + Math.abs(p.hy - p.y) > 0.6) settled = false;
    }
    draw(false);
    if (settled || e > 2.6) {
      mode = "hover";
      reveal();
      cv.classList.add("is-idle");
      // after the cross-fade the canvas only ever draws inside the cursor hole
      setTimeout(() => { ctx.clearRect(0, 0, W, H); cv.classList.remove("is-idle"); if (fine) box.classList.add("is-live"); }, 950);
      raf = 0;
      return;
    }
    raf = requestAnimationFrame(intro);
  }

  function hover() {
    hr += (hrGoal - hr) * 0.14;
    box.style.setProperty("--hr", `${hr.toFixed(1)}px`);
    const reach = RADIUS * 1.3;
    for (const p of dots) {
      const dx = p.hx - mx, dy = p.hy - my, dist = Math.hypot(dx, dy);
      let tx = p.hx, ty = p.hy;
      if (dist < reach && hr > 1) {
        const push = (1 - dist / reach) ** 2 * 34 * (hr / RADIUS);
        tx += (dx / (dist || 1)) * push; ty += (dy / (dist || 1)) * push;
      }
      p.x += (tx - p.x) * 0.22; p.y += (ty - p.y) * 0.22;
    }
    draw(true);
    if (hrGoal === 0 && hr < 0.5) {
      hr = 0; box.style.setProperty("--hr", "0px"); ctx.clearRect(0, 0, W, H); raf = 0;
      return;
    }
    raf = requestAnimationFrame(hover);
  }

  const kick = () => { if (!raf && visible && mode === "hover") raf = requestAnimationFrame(hover); };

  function start() {
    try { build(); } catch (e) { cv.remove(); return reveal(); }
    if (!dots.length) { cv.remove(); return reveal(); }
    t0 = performance.now();
    raf = requestAnimationFrame(intro);
  }

  // wait for the photo and for the loader to step aside, so the assembly is actually seen
  const whenReady = () => new Promise((res) => {
    const tick = () => (document.documentElement.classList.contains("is-loading") ? setTimeout(tick, 80) : res());
    tick();
  });
  (img.complete ? Promise.resolve() : new Promise((res, rej) => { img.addEventListener("load", res, { once: true }); img.addEventListener("error", rej, { once: true }); }))
    .then(() => img.decode().catch(() => {}))
    .then(whenReady)
    .then(start, reveal);

  if (fine) {
    hero.addEventListener("pointermove", (e) => {
      if (mode !== "hover" || !box.classList.contains("is-live")) return;
      const r = box.getBoundingClientRect();
      mx = e.clientX - r.left; my = e.clientY - r.top;
      const inside = mx > 0 && my > 0 && mx < W && my < H;
      hrGoal = inside ? RADIUS : 0;
      box.style.setProperty("--hx", `${mx}px`); box.style.setProperty("--hy", `${my}px`);
      kick();
    }, { passive: true });
    hero.addEventListener("pointerleave", () => { hrGoal = 0; kick(); });
  }

  new IntersectionObserver(([e]) => { visible = e.isIntersecting; if (!visible) hrGoal = 0; }).observe(hero);

  let rt;
  addEventListener("resize", () => {
    clearTimeout(rt);
    rt = setTimeout(() => { if (mode === "hover") { try { build(); } catch (e) { /* keep the old dots */ } } }, 200);
  });
})();

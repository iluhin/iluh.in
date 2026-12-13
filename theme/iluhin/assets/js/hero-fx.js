/*!
 * Iluhin hero portrait effects: liquid glass, blinds and spotlight.
 * Copyright (c) 2026 Ilya Anisimov (https://iluh.in). All rights reserved.
 *
 * "Develop" needs no script (CSS only); particles live in particles.js.
 */
(() => {
  const hero = document.querySelector(".hero[data-effect]");
  const fx = hero && hero.dataset.effect;
  if (!["liquid", "slices", "spot"].includes(fx)) return;
  const box = hero.querySelector(".hero__photo");
  const img = box && box.querySelector("img");
  if (!img || matchMedia("(prefers-reduced-motion: reduce)").matches) return;
  const fine = matchMedia("(pointer: fine) and (min-width: 1024px)").matches;
  const src = (img.currentSrc || img.src).replace(/"/g, "%22");

  // the intro starts once the loader has stepped aside, so it is actually seen
  const afterLoader = (fn) => {
    const tick = () => (document.documentElement.classList.contains("is-loading") ? setTimeout(tick, 80) : fn());
    tick();
  };

  // pointer in photo fractions, eased in a frame loop that sleeps once everything has settled
  const p = { x: 0.6, y: 0.34, tx: 0.6, ty: 0.34, on: 0, ton: 0 };
  let raf = 0, frame = () => {};
  const loop = () => {
    p.x += (p.tx - p.x) * 0.14; p.y += (p.ty - p.y) * 0.14; p.on += (p.ton - p.on) * 0.12;
    frame();
    raf = Math.abs(p.tx - p.x) + Math.abs(p.ty - p.y) + Math.abs(p.ton - p.on) > 0.001 ? requestAnimationFrame(loop) : 0;
  };
  const wake = () => { if (!raf) raf = requestAnimationFrame(loop); };
  if (fine) {
    hero.addEventListener("pointermove", (e) => {
      const r = box.getBoundingClientRect();
      p.tx = (e.clientX - r.left) / r.width; p.ty = (e.clientY - r.top) / r.height; p.ton = 1;
      wake();
    });
    hero.addEventListener("pointerleave", () => { p.ton = 0; wake(); });
  }
  const pct = (v) => `${(v * 100).toFixed(2)}%`;

  if (fx === "liquid") {
    // the portrait surfaces through ripples that calm down, then a glass lens follows the cursor
    const noise = document.getElementById("heroRippleNoise"), map = document.getElementById("heroRippleMap");
    if (noise && map) {
      img.classList.add("is-rippling");
      afterLoader(() => {
        const t0 = performance.now(), dur = 2600;
        const step = (t) => {
          const k = Math.min(1, (t - t0) / dur), calm = (1 - k) ** 3;
          map.setAttribute("scale", (70 * calm).toFixed(1));
          noise.setAttribute("baseFrequency", `${(0.006 + 0.01 * calm).toFixed(4)} ${(0.012 + 0.016 * calm).toFixed(4)}`);
          if (k < 1) requestAnimationFrame(step); else img.classList.remove("is-rippling");
        };
        requestAnimationFrame(step);
      });
    }
    if (fine) {
      const lens = document.createElement("div");
      lens.className = "hero__lens";
      lens.setAttribute("aria-hidden", "true");
      const copy = new Image();
      copy.alt = "";
      copy.src = src;
      lens.append(copy);
      box.append(lens);
      frame = () => {
        lens.style.setProperty("--lx", pct(p.x));
        lens.style.setProperty("--ly", pct(p.y));
        lens.style.setProperty("--lr", `${(p.on * 115).toFixed(1)}px`);
      };
    }
  }

  if (fx === "slices") {
    // the portrait slides together from strips; with a mouse the strips near it lean after the cursor
    const n = innerWidth < 700 ? 10 : 14;
    const wrap = document.createElement("div");
    wrap.className = "hero__slices";
    wrap.setAttribute("aria-hidden", "true");
    wrap.style.setProperty("--n", n);
    wrap.style.setProperty("--src", `url("${src}")`);
    for (let k = 0; k < n; k++) {
      const s = document.createElement("span");
      s.style.setProperty("--k", k);
      wrap.append(s);
    }
    wrap.classList.add("is-waiting");
    box.append(wrap);
    hero.classList.add("is-slicing");
    afterLoader(() => wrap.classList.remove("is-waiting"));
    const strips = [...wrap.children];
    frame = () => strips.forEach((s, k) => {
      const d = ((k + 0.5) / n - p.y) * n / 2.2;
      s.style.setProperty("--sx", `${((p.x - 0.5) * 40 * Math.exp(-d * d) * p.on).toFixed(1)}px`);
    });
  }

  if (fx === "spot") {
    // the light rests on the face and follows the cursor; without a mouse CSS lets it roam by itself
    if (!fine) return;
    box.classList.add("is-follow");
    frame = () => {
      box.style.setProperty("--spx", pct(0.6 + (p.x - 0.6) * p.on));
      box.style.setProperty("--spy", pct(0.34 + (p.y - 0.34) * p.on));
    };
  }
})();

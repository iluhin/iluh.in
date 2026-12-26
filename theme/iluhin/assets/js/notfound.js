/*!
 * Iluhin 404 page: the glass lens and the spotlight follow the pointer.
 * Copyright (c) 2026 Ilya Anisimov (https://iluh.in). All rights reserved.
 *
 * Until the pointer moves, CSS lets them roam by themselves; the other looks need no script.
 */
(() => {
  const el = document.querySelector(".nf--lens, .nf--spot");
  if (!el || matchMedia("(prefers-reduced-motion: reduce)").matches) return;
  const box = el.querySelector(".nf__art");
  const p = { x: 50, y: 50, tx: 50, ty: 50 };
  let raf = 0;
  const pct = (v) => Math.min(100, Math.max(0, v * 100));
  const step = () => {
    p.x += (p.tx - p.x) * 0.14; p.y += (p.ty - p.y) * 0.14;
    box.style.setProperty("--nx", `${p.x.toFixed(2)}%`);
    box.style.setProperty("--ny", `${p.y.toFixed(2)}%`);
    raf = Math.abs(p.tx - p.x) + Math.abs(p.ty - p.y) > 0.05 ? requestAnimationFrame(step) : 0;
  };
  el.addEventListener("pointermove", (e) => {
    const r = box.getBoundingClientRect();
    p.tx = pct((e.clientX - r.left) / r.width); p.ty = pct((e.clientY - r.top) / r.height);
    if (!box.classList.contains("is-follow")) {
      // take over from where the roaming animation is, without a jump
      const s = getComputedStyle(box);
      p.x = parseFloat(s.getPropertyValue("--nx")) || 50; p.y = parseFloat(s.getPropertyValue("--ny")) || 50;
      box.classList.add("is-follow");
    }
    if (!raf) raf = requestAnimationFrame(step);
  }, { passive: true });
})();

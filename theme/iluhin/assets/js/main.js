/*!
 * Iluhin theme script.
 * Copyright (c) 2026 Ilya Anisimov (https://iluh.in). All rights reserved.
 */
(() => {
  const d = document.documentElement;
  const $ = (s) => document.querySelector(s);
  const $$ = (s) => [...document.querySelectorAll(s)];
  const cfg = window.ILUHIN || {};
  const reduced = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const store = { get: (k) => { try { return localStorage.getItem(k); } catch (e) { return null; } }, set: (k, v) => { try { localStorage.setItem(k, v); } catch (e) { /* private mode */ } } };

  // loader off once images are in; never longer than 4s
  const ready = () => d.classList.remove("is-loading");
  if (document.readyState === "complete") ready(); else addEventListener("load", ready);
  setTimeout(ready, 4000);

  // SVG refraction inside backdrop-filter works in Chromium only
  if (cfg.refract && navigator.userAgentData?.brands?.some((b) => b.brand === "Chromium")) d.classList.add("refract");

  const hint = (t) => { const h = $("#hint"); if (!h) return; h.textContent = t; h.classList.add("is-on"); clearTimeout(hint.t); hint.t = setTimeout(() => h.classList.remove("is-on"), 1600); };
  const toast = (t, ms = 2800) => { const el = $("#toast"); el.textContent = t; el.classList.add("is-on"); clearTimeout(toast.t); toast.t = setTimeout(() => el.classList.remove("is-on"), ms); };
  const NAMES = { light: "Светлая тема", grey: "Серая тема", dark: "Тёмная тема", v: "Вертикальная прокрутка", h: "Горизонтальная лента" };

  // ---------- scheme ----------
  const setScheme = (s, say) => {
    d.dataset.scheme = s;
    if (say) store.set("iluhin-scheme", s);
    $$("button[data-scheme]").forEach((b) => b.setAttribute("aria-pressed", b.dataset.scheme === s));
    if (say) hint(NAMES[s]);
  };
  $$("button[data-scheme]").forEach((b) => b.addEventListener("click", () => setScheme(b.dataset.scheme, true)));
  setScheme(d.dataset.scheme);

  // ---------- mobile menu ----------
  const rail = $("#rail"), menuBtn = $("#menuBtn");
  const closeMenu = () => { rail.classList.remove("is-open"); menuBtn.setAttribute("aria-expanded", "false"); };
  menuBtn.addEventListener("click", () => menuBtn.setAttribute("aria-expanded", rail.classList.toggle("is-open")));
  addEventListener("keydown", (e) => { if (e.key === "Escape") closeMenu(); });

  // specular highlight follows the pointer on the glass under it
  document.addEventListener("pointermove", (e) => {
    const g = e.target.closest?.(".glass");
    if (!g) return;
    const r = g.getBoundingClientRect();
    g.style.setProperty("--mx", `${e.clientX - r.left}px`);
    g.style.setProperty("--my", `${e.clientY - r.top}px`);
  }, { passive: true });

  // ---------- reveal + counters ----------
  function count(el) {
    const end = +el.dataset.count, t0 = performance.now(), dur = 1400;
    const fmt = (n) => n.toLocaleString("ru-RU");
    const step = (t) => { const p = Math.min(1, (t - t0) / dur); el.textContent = fmt(Math.round(end * (1 - (1 - p) ** 3))); if (p < 1) requestAnimationFrame(step); };
    if (reduced) el.textContent = fmt(end); else requestAnimationFrame(step);
  }
  const io = new IntersectionObserver((es) => es.forEach((e) => {
    if (!e.isIntersecting) return;
    e.target.classList.add("in");
    e.target.querySelectorAll("[data-r]").forEach((el, k) => (el.style.transitionDelay = `${Math.min(k, 6) * 70}ms`));
    e.target.querySelectorAll("[data-count]").forEach(count);
    io.unobserve(e.target);
  }), { threshold: 0.2 });

  // ---------- contact ----------
  const mail = $("#mail");
  if (mail) mail.addEventListener("click", () => {
    const addr = mail.dataset.email;
    navigator.clipboard.writeText(addr).then(() => toast("Почта скопирована"), () => (location.href = `mailto:${addr}`));
  });
  $$("[data-plan]").forEach((a) => a.addEventListener("click", () => { const p = $("#plan"); if (p) p.value = a.dataset.plan; }));

  const form = $("#form");
  if (form) form.addEventListener("submit", async (e) => {
    e.preventDefault();
    const err = $("#formError"), btn = form.querySelector("[type=submit]"), label = btn.querySelector("span");
    const req = [...form.querySelectorAll("[required]")];
    const bad = req.filter((f) => (f.type === "checkbox" ? !f.checked : !f.value.trim()));
    req.forEach((f) => f.setAttribute("aria-invalid", bad.includes(f)));
    if (bad.length) {
      err.textContent = bad.some((f) => f.type === "checkbox") && bad.length === 1 ? "Нужно согласие на обработку данных." : "Заполните, пожалуйста, все поля.";
      return bad[0].focus();
    }
    err.textContent = "";
    const body = new FormData(form);
    body.append("action", "iluhin_contact");
    body.append("nonce", cfg.nonce || "");
    btn.setAttribute("aria-busy", "true"); label.textContent = "Отправляю…";
    try {
      const res = await fetch(cfg.ajax, { method: "POST", body, credentials: "same-origin" });
      const json = await res.json().catch(() => ({}));
      if (!json.success) throw new Error(json.data?.message || "Не получилось отправить. Попробуйте ещё раз.");
      form.reset();
      toast(json.data.message, 4200);
    } catch (x) {
      err.textContent = x.message;
    } finally {
      btn.removeAttribute("aria-busy"); label.textContent = "Отправить";
    }
  });

  // ---------- inner pages: no ribbon, just reveals ----------
  const track = $("#track");
  if (!track) {
    d.dataset.eff = "v";
    $$("[data-r]").forEach((el) => io.observe(el));
    return;
  }

  // ---------- front page: vertical or horizontal ----------
  const stage = $("#content");
  const panels = $$(".panel");
  const links = $$(".rail nav a");
  const linkOf = (i) => links.find((a) => a.dataset.id === panels[i].id);
  const canH = () => innerWidth >= 1024 && innerHeight >= 640;
  let active = 0, dist = 0, wrapTop = 0, x = 0;

  const measure = () => {
    if (d.dataset.eff !== "h") return;
    dist = track.scrollWidth - innerWidth;
    stage.style.setProperty("--wrap-h", `${dist + innerHeight}px`);
    wrapTop = stage.offsetTop;
  };
  const targetY = (i) => d.dataset.eff === "h" ? wrapTop + Math.min(panels[i].offsetLeft, dist) : panels[i].getBoundingClientRect().top + scrollY;

  const applyLayout = (keep = true) => {
    const eff = d.dataset.layout === "h" && canH() ? "h" : "v";
    const was = active;
    d.dataset.eff = eff;
    $$("button[data-layout]").forEach((b) => { b.setAttribute("aria-pressed", b.dataset.layout === eff); b.disabled = b.dataset.layout === "h" && !canH(); });
    track.style.transform = "";
    stage.style.removeProperty("--wrap-h");
    measure();
    if (keep) { x = eff === "h" ? Math.min(panels[was].offsetLeft, dist) : 0; scrollTo({ top: targetY(was), behavior: "instant" }); }
  };
  $$("button[data-layout]").forEach((b) => b.addEventListener("click", () => {
    d.dataset.layout = b.dataset.layout; store.set("iluhin-layout", b.dataset.layout);
    applyLayout(); hint(NAMES[b.dataset.layout]);
  }));
  // mobile URL-bar resizes must not jump the page: re-apply only when the layout really changes
  addEventListener("resize", () => {
    const next = d.dataset.layout === "h" && canH() ? "h" : "v";
    if (next !== d.dataset.eff || next === "h") applyLayout();
  });

  const setActive = (i) => {
    if (i === active && linkOf(i)?.classList.contains("is-on")) return;
    active = i;
    const on = linkOf(i);
    links.forEach((a) => a.classList.toggle("is-on", a === on));
  };
  const spy = new IntersectionObserver((es) => es.forEach((e) => {
    if (d.dataset.eff === "v" && e.isIntersecting) setActive(panels.indexOf(e.target));
  }), { rootMargin: "-45% 0px -50% 0px" });
  panels.forEach((p) => { spy.observe(p); io.observe(p); });

  // one frame loop: horizontal pan with easing, card parallax, progress bar
  const bar = $("#progress");
  const imgs = panels.map((p) => p.querySelector(".card img"));
  const tick = () => {
    const max = d.scrollHeight - innerHeight;
    bar.style.setProperty("--p", max > 0 ? (scrollY / max).toFixed(4) : 0);
    if (d.dataset.eff === "h") {
      const goal = Math.max(0, Math.min(dist, scrollY - wrapTop));
      x = reduced ? goal : x + (goal - x) * 0.12;
      if (Math.abs(goal - x) < 0.3) x = goal;
      track.style.transform = `translate3d(${-x}px,0,0)`;
      const w = innerWidth;
      panels.forEach((p, i) => {
        const off = p.offsetLeft - x;
        if (imgs[i] && off > -w && off < w) imgs[i].style.setProperty("--px", `${(off / w) * -40}px`);
      });
      setActive(Math.min(panels.length - 1, Math.round(x / w)));
    }
    requestAnimationFrame(tick);
  };

  // in-page anchors: horizontal mode maps a panel to its scroll position
  $$('a[href*="#"]').forEach((a) => a.addEventListener("click", (e) => {
    if (a.pathname !== location.pathname) return;
    const i = panels.findIndex((p) => `#${p.id}` === a.hash);
    if (i < 0) return;
    e.preventDefault();
    closeMenu();
    scrollTo({ top: targetY(i), behavior: reduced ? "instant" : "smooth" });
    history.replaceState(null, "", a.hash);
  }));

  applyLayout(false);
  setActive(0);
  // deep link: run after the browser's own anchor jump, which ignores the horizontal ribbon
  history.scrollRestoration = "manual";
  const jump = () => {
    const i = panels.findIndex((p) => `#${p.id}` === location.hash);
    if (i <= 0) return;
    measure();
    x = d.dataset.eff === "h" ? Math.min(panels[i].offsetLeft, dist) : 0;
    scrollTo({ top: targetY(i), behavior: "instant" });
  };
  if (location.hash) { requestAnimationFrame(jump); addEventListener("load", jump); }
  requestAnimationFrame(tick);
})();

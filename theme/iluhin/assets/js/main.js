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
  const T = cfg.i18n || {};
  const NAMES = { light: T.light, grey: T.grey, dark: T.dark, v: T.v, h: T.h };

  // ---------- liquid marker (dock buttons, active menu item) ----------
  // The drop first stretches over both the old and the new target, then contracts onto the new one.
  const box = (el) => ({ l: el.offsetLeft, t: el.offsetTop, w: el.offsetWidth, h: el.offsetHeight });
  const place = (pill, r) => Object.assign(pill.style, { left: `${r.l}px`, top: `${r.t}px`, width: `${r.w}px`, height: `${r.h}px` });
  const flow = (pill, target) => {
    if (!pill || !target?.offsetWidth) return;
    const to = box(target), from = pill.box;
    pill.box = to;
    clearTimeout(pill.t);
    if (!from || reduced || (from.l === to.l && from.t === to.t)) {
      pill.classList.add("is-instant"); place(pill, to); void pill.offsetWidth; pill.classList.remove("is-instant");
      return;
    }
    const l = Math.min(from.l, to.l), t = Math.min(from.t, to.t);
    place(pill, { l, t, w: Math.max(from.l + from.w, to.l + to.w) - l, h: Math.max(from.t + from.h, to.t + to.h) - t });
    pill.t = setTimeout(() => place(pill, to), 190);
  };
  const movePill = (btn) => flow(btn.closest(".dock__group")?.querySelector(".dock__pill"), btn);
  const markPressed = (attr, value) => $$(`button[data-${attr}]`).forEach((b) => {
    const on = b.dataset[attr] === value;
    b.setAttribute("aria-pressed", on);
    if (on) movePill(b);
  });

  // ---------- scheme ----------
  const setScheme = (s, say) => {
    d.dataset.scheme = s;
    if (say) store.set("iluhin-scheme", s);
    markPressed("scheme", s);
    if (say) hint(NAMES[s]);
  };
  $$("button[data-scheme]").forEach((b) => b.addEventListener("click", () => setScheme(b.dataset.scheme, true)));
  // the switches live in a popover: measure the drops once it is shown
  $("#viewPanel")?.addEventListener("toggle", (e) => {
    if (e.newState !== "open") return;
    $$("#viewPanel button[aria-pressed='true']").forEach((b) => { const p = b.closest(".dock__group").querySelector(".dock__pill"); p.box = null; movePill(b); });
  });
  setScheme(d.dataset.scheme);

  // ---------- mobile menu ----------
  const rail = $("#rail"), menuBtn = $("#menuBtn");
  // On phones the whole toolbar is one "Menu" drop: opening morphs it wide and plays the chosen entrance,
  // closing plays the exit first and folds the toolbar back. Desktop overlay menus open and close at once.
  const phone = matchMedia("(max-width: 1023px)");
  const morph = (fn) => {
    if (!document.startViewTransition || reduced || !phone.matches) return fn();
    d.classList.add("mm-vt");
    document.startViewTransition(fn).finished.finally(() => d.classList.remove("mm-vt"));
  };
  let shut = 0, openY = 0;
  const isOpen = () => rail.classList.contains("is-open") && !d.classList.contains("mm-closing");
  const openMenu = () => {
    clearTimeout(shut);
    openY = scrollY;
    morph(() => {
      d.classList.remove("mm-closing");
      d.classList.add("mm-open");
      rail.classList.add("is-open");
      menuBtn.setAttribute("aria-expanded", "true");
      // the drops in the toolbar were measured while it was folded: place them on the pressed buttons again
      $$(".dock button[aria-pressed='true']").forEach((b) => { const p = b.closest(".dock__group")?.querySelector(".dock__pill"); if (p) p.box = null; movePill(b); });
    });
  };
  const closeMenu = () => {
    if (!isOpen()) return;
    const done = () => morph(() => {
      d.classList.remove("mm-open", "mm-closing");
      rail.classList.remove("is-open");
      menuBtn.setAttribute("aria-expanded", "false");
    });
    if (!phone.matches || reduced) return done();
    d.classList.add("mm-closing");
    shut = setTimeout(done, 280);
  };
  const navPill = $(".nav__pill");
  const markNav = () => {
    const on = $(".rail nav a.is-on");
    navPill?.classList.toggle("is-on", !!on);
    if (on) flow(navPill, on);
  };
  // the top bar must end where the dock starts
  const fitBar = () => {
    const dock = $(".dock");
    if (dock) d.style.setProperty("--dock-w", `${dock.offsetWidth + 12}px`);
    if (navPill) navPill.box = null;
    markNav();
  };
  addEventListener("resize", fitBar);
  document.fonts?.ready.then(fitBar);
  fitBar();
  menuBtn.addEventListener("click", () => (isOpen() ? closeMenu() : openMenu()));
  addEventListener("keydown", (e) => { if (e.key === "Escape" && isOpen()) { closeMenu(); menuBtn.focus(); } });
  // a tap anywhere else or a real scroll of the page folds the menu back
  addEventListener("pointerdown", (e) => { if (isOpen() && !e.target.closest(".rail, .dock, .dock__langlist")) closeMenu(); });
  addEventListener("scroll", () => { if (isOpen() && phone.matches && Math.abs(scrollY - openY) > 60) closeMenu(); }, { passive: true });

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

  // prices on phones: one plan at a time, the tabs above follow the swipe and jump to a plan.
  // While the table is on screen the plans turn by themselves until the visitor touches it.
  $$(".ptable__tabs").forEach((bar) => {
    const box = bar.nextElementSibling, pill = bar.querySelector(".ptable__pill");
    const tabs = [...bar.querySelectorAll(".ptable__tab")], cols = [...box.querySelectorAll("thead th")];
    const step = () => (cols[1] ? cols[1].offsetLeft - cols[0].offsetLeft : box.clientWidth) || 1;
    const cur = () => Math.min(tabs.length - 1, Math.round(box.scrollLeft / step()));
    const go = (k) => box.scrollTo({ left: step() * k, behavior: reduced ? "auto" : "smooth" });
    let on = -1;
    const sync = () => {
      const i = cur();
      if (i === on) return;
      on = i;
      tabs.forEach((t, k) => t.setAttribute("aria-current", String(k === i)));
      flow(pill, tabs[i]);
      // keep the active tab in view inside the bar without moving the page
      bar.scrollTo({ left: tabs[i].offsetLeft - (bar.clientWidth - tabs[i].offsetWidth) / 2, behavior: reduced ? "auto" : "smooth" });
    };
    const replace = () => { pill.box = null; on = -1; sync(); };
    tabs.forEach((t, k) => t.addEventListener("click", () => go(k)));
    addEventListener("resize", replace);
    document.fonts?.ready.then(replace);
    replace();

    // a sideways scroll we did not start (a swipe) or a tap on the tabs hands control to the visitor;
    // scrolling the page over the table does not
    let timer = 0, user = false, auto = 0;
    const stop = () => { clearInterval(timer); timer = 0; };
    const yield_ = () => { user = true; stop(); };
    const play = () => {
      if (user || reduced || timer || !bar.offsetWidth) return;
      timer = setInterval(() => { auto = Date.now(); go((cur() + 1) % tabs.length); }, 4000);
    };
    box.addEventListener("scroll", () => { if (Date.now() - auto > 1200) yield_(); sync(); }, { passive: true });
    ["pointerdown", "keydown"].forEach((ev) => bar.addEventListener(ev, yield_, { passive: true }));
    new IntersectionObserver(([e]) => (e.isIntersecting ? play() : stop()), { threshold: 0.6 }).observe(box);
  });

  // category bars (blog, works): the drop rests on the current link and flows to the one under the pointer
  $$(".chips").forEach((bar) => {
    const pill = bar.querySelector(".chips__pill"), items = [...bar.querySelectorAll(".chips__item")];
    const home = items.find((a) => a.getAttribute("aria-current") === "page") || items[0];
    if (!pill || !home) return;
    let lit = home;
    const go = (a) => { lit.classList.remove("is-lit"); lit = a; a.classList.add("is-lit"); flow(pill, a); };
    const reset = () => { pill.box = null; go(home); bar.scrollLeft = home.offsetLeft - (bar.clientWidth - home.offsetWidth) / 2; };
    bar.classList.add("is-live");
    items.forEach((a) => { a.addEventListener("pointerenter", (e) => { if (e.pointerType === "mouse") go(a); }); a.addEventListener("focus", () => go(a)); });
    bar.addEventListener("pointerleave", () => go(home));
    bar.addEventListener("focusout", (e) => { if (!bar.contains(e.relatedTarget)) go(home); });
    addEventListener("resize", reset);
    document.fonts?.ready.then(reset);
    reset();
  });

  // work-in-progress stamp: lands big once per session, then flies to the corner and stays as a seal
  const wip = $("#wip");
  if (wip) {
    const stamp = wip.querySelector(".wip__stamp");
    const set = (state) => {
      const go = () => { wip.dataset.state = state; stamp.setAttribute("aria-expanded", String(state !== "seal")); };
      document.startViewTransition && !reduced ? document.startViewTransition(go) : go();
    };
    wip.addEventListener("click", (e) => {
      if (wip.dataset.state === "big") return set("seal");
      if (e.target.closest(".wip__stamp")) set(wip.dataset.state === "open" ? "seal" : "open");
    });
    document.addEventListener("keydown", (e) => { if (e.key === "Escape" && wip.dataset.state !== "seal") set("seal"); });
    let seen = false;
    try { seen = sessionStorage.getItem("iluhin_wip") === "1"; sessionStorage.setItem("iluhin_wip", "1"); } catch (_) {}
    if (!seen) {
      wip.dataset.state = "big";
      stamp.setAttribute("aria-expanded", "true");
      setTimeout(() => wip.dataset.state === "big" && set("seal"), 5200);
    }
  }

  // ---------- contact ----------
  const mail = $("#mail");
  if (mail) mail.addEventListener("click", () => {
    const addr = mail.dataset.email;
    navigator.clipboard.writeText(addr).then(() => toast(T.copied), () => (location.href = `mailto:${addr}`));
  });
  $$("[data-plan]").forEach((a) => a.addEventListener("click", () => { const p = $("#plan"); if (p) p.value = a.dataset.plan; }));

  // every request form (the Contacts one and the one in the "discuss" popup)
  $$("form.js-ask").forEach((form) => form.addEventListener("submit", async (e) => {
    e.preventDefault();
    const err = form.querySelector(".form__error"), btn = form.querySelector("[type=submit]"), label = btn.querySelector("span");
    const req = [...form.querySelectorAll("[required]")];
    const bad = req.filter((f) => (f.type === "checkbox" ? !f.checked : !f.value.trim()));
    req.forEach((f) => f.setAttribute("aria-invalid", bad.includes(f)));
    if (bad.length) {
      err.textContent = bad.some((f) => f.type === "checkbox") && bad.length === 1 ? T.consent : T.fill;
      return bad[0].focus();
    }
    err.textContent = "";
    const body = new FormData(form);
    body.append("action", "iluhin_contact");
    body.append("nonce", cfg.nonce || "");
    body.append("lang", d.lang || "");
    body.append("page", location.href.split("#")[0]);
    btn.setAttribute("aria-busy", "true"); label.textContent = T.sending;
    try {
      const res = await fetch(cfg.ajax, { method: "POST", body, credentials: "same-origin" });
      const json = await res.json().catch(() => ({}));
      if (!json.success) throw new Error(json.data?.message || T.failed);
      form.reset();
      form.dispatchEvent(new CustomEvent("iluhin:sent", { detail: json.data.message }));
      if (!form.closest("dialog")) toast(json.data.message, 4200);
    } catch (x) {
      err.textContent = x.message;
    } finally {
      btn.removeAttribute("aria-busy"); label.textContent = T.send;
    }
  }));

  // ---------- popups: one helper for the work card and the "discuss" form ----------
  // showModal gives the focus trap, Esc and the top layer; a click on the backdrop closes,
  // and the focus goes back to what opened the popup (back() may point it elsewhere).
  const modal = (dlg, back) => {
    let from = null;
    dlg.addEventListener("click", (e) => { if (e.target === dlg || e.target.closest("[data-close]")) dlg.close(); });
    dlg.addEventListener("close", () => {
      if (!$("dialog.mdl[open]")) d.classList.remove("has-modal");
      (back?.() || from)?.focus?.({ preventScroll: true });
    });
    return (opener) => {
      $$("dialog.mdl[open]").forEach((o) => o !== dlg && o.close());
      from = opener || document.activeElement;
      d.classList.add("has-modal");
      if (!dlg.open) dlg.showModal();
    };
  };

  // privacy policy: its links open the text in a glass popup over the page (and over the form popup);
  // links to other pages of the site inside it open in the same popup, with a back button.
  // The pages stay for direct visits; whatever cannot be shown here opens as usual
  const privDlg = $("#docDlg"), doc = cfg.privacy;
  if (privDlg && doc) {
    const path = (u) => new URL(u, location.href).pathname.replace(/\/+$/, "");
    const q = (s) => privDlg.querySelector(s);
    const cache = new Map(), stack = [];
    let from = null;
    // a published page of this site by its address, or null
    const load = async (url) => {
      const key = path(url);
      if (!cache.has(key)) {
        const slug = key.split("/").pop();
        const res = slug && await fetch(`${doc.pages}?slug=${encodeURIComponent(slug)}&_fields=title,content,link`, { credentials: "same-origin" });
        const page = res?.ok ? (await res.json()).find((p) => path(p.link) === key) : null;
        cache.set(key, page ? { url: page.link, title: page.title.rendered, html: page.content.rendered } : null);
      }
      return cache.get(key);
    };
    const render = () => {
      const page = stack.at(-1);
      q(".doc__title").innerHTML = page.title; // the site's own published page
      q(".doc__body").innerHTML = page.html;
      q(".doc__foot a").href = page.url;
      q(".doc__back").hidden = stack.length < 2;
      q(".mdl__in").scrollTop = 0;
    };
    const go = async (a, fresh) => {
      if (fresh) {
        from = a;
        d.classList.add("has-modal");
        if (!privDlg.open) privDlg.showModal();
      }
      try {
        const page = await load(a.href);
        if (!page) throw new Error("not a page");
        if (fresh) stack.length = 0;
        stack.push(page);
        render();
      } catch {
        location.href = a.href;
      }
    };
    privDlg.addEventListener("click", (e) => { if (e.target === privDlg || e.target.closest("[data-close]")) privDlg.close(); });
    privDlg.addEventListener("close", () => {
      if (!$("dialog.mdl[open]")) d.classList.remove("has-modal");
      from?.focus?.({ preventScroll: true });
    });
    q(".doc__back").addEventListener("click", () => { stack.pop(); render(); q(".doc__title").focus(); });
    document.addEventListener("click", (e) => {
      const a = e.target.closest("a[href]");
      if (!a || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || a.target === "_blank") return;
      const u = new URL(a.href, location.href);
      if (a.closest("#docDlg")) {
        if (a.closest(".doc__foot") || u.origin !== location.origin || u.hash || /\.\w{2,4}$/.test(u.pathname)) return;
        e.preventDefault();
        go(a, false);
      } else if (path(a.href) === path(doc.url) && path(location.href) !== path(doc.url)) {
        e.preventDefault();
        go(a, true);
      }
    });
  }

  const wdlg = $("#workDlg");
  if (wdlg) {
    let list = [], at = 0;
    const open = modal(wdlg, () => list[at]?.querySelector(".work__open"));
    const q = (s) => wdlg.querySelector(s);
    const show = (i) => {
      at = (i + list.length) % list.length;
      const card = list[at], tpl = card.querySelector("template.work__more"), go = card.querySelector("h4 a");
      const img = card.querySelector(".work__open img"), pic = img ? img.cloneNode() : card.querySelector(".work__blank")?.cloneNode(true);
      if (img) Object.assign(pic, { loading: "eager", alt: "", sizes: "(max-width: 1000px) 100vw, 1000px" });
      q(".wdlg__cat").textContent = card.querySelector(".work__cat")?.textContent || "";
      q(".wdlg__title").textContent = go.textContent;
      const more = tpl.content.cloneNode(true);
      q(".wdlg__info").replaceChildren(...more.querySelectorAll("dl"));
      q(".wdlg__text").replaceChildren(...more.querySelectorAll("p"));
      q(".wdlg__go").href = go.href;
      q(".wdlg__ask").dataset.discuss = `${T.like}: ${go.textContent.trim()}`;
      // the live site shows its domain on the cover; an archived copy says so
      const site = q(".wdlg__site"), link = tpl.dataset.link;
      site.hidden = !link;
      if (link) {
        const host = new URL(link, location.href).hostname.replace(/^www\./, "");
        site.href = link;
        site.querySelector("span").textContent = host === "web.archive.org" ? T.archived : host;
      }
      // photo reports: thumbnails on the picture switch between the shots
      const shots = JSON.parse(tpl.dataset.photos || "[]"), thumbs = q(".wdlg__thumbs");
      const paint = (big, bg) => q(".wdlg__pic").replaceChildren(...[["wdlg__bg", bg], ["", big]].map(([className, src]) => Object.assign(document.createElement("img"), { className, fetchPriority: "high", alt: "", src })));
      // the tile's picture is loaded already: blurred, it fills the stage until the original arrives
      if (shots.length > 1) paint(shots[0][0], img?.currentSrc || shots[0][0]);
      else q(".wdlg__pic").replaceChildren(...(pic ? [pic] : []));
      thumbs.hidden = shots.length < 2;
      wdlg.classList.toggle("is-photos", shots.length > 1);
      thumbs.replaceChildren(...shots.map(([big, small], n) => {
        const b = document.createElement("button");
        b.type = "button";
        b.setAttribute("aria-label", `${n + 1} / ${shots.length}`);
        if (!n) b.setAttribute("aria-current", "true");
        b.append(Object.assign(document.createElement("img"), { src: small || big, alt: "", loading: "lazy" }));
        b.addEventListener("click", () => {
          paint(big, small || big);
          thumbs.querySelectorAll("button").forEach((x) => x.toggleAttribute("aria-current", x === b));
        });
        return b;
      }));
      wdlg.classList.toggle("is-single", list.length < 2);
      q(".wdlg__count").textContent = `${at + 1} / ${list.length}`;
      q(".mdl__in").scrollTop = 0;
    };
    document.addEventListener("click", (e) => {
      const b = e.target.closest(".work__open");
      if (!b) return;
      const card = b.closest(".work");
      list = [...card.parentElement.children].filter((c) => c.querySelector(":scope > figure > .work__open"));
      show(list.indexOf(card));
      open(b);
    });
    wdlg.addEventListener("click", (e) => { const s = e.target.closest("[data-step]"); if (s) show(at + Number(s.dataset.step)); });
    wdlg.addEventListener("keydown", (e) => {
      if (list.length < 2 || !["ArrowLeft", "ArrowRight"].includes(e.key)) return;
      show(at + (e.key === "ArrowRight" ? 1 : -1));
    });
  }

  // work page, archive copy: on wide screens the site as it was opens inside the browser window; phones follow the link.
  // The frame is sandboxed: archived pages run their own scripts but cannot navigate this page away.
  document.addEventListener("click", (e) => {
    const go = e.target.closest(".mock-b__live");
    if (!go || go.hasAttribute("data-arch-open") || !matchMedia("(min-width: 641px)").matches) return;
    e.preventDefault();
    const win = go.closest(".mock-b");
    const frame = Object.assign(document.createElement("iframe"), { className: "mock-b__frame is-loading", src: go.href, title: go.textContent.trim(), referrerPolicy: "no-referrer" });
    frame.addEventListener("load", () => frame.classList.remove("is-loading"), { once: true });
    frame.setAttribute("sandbox", "allow-scripts allow-same-origin allow-forms allow-popups");
    win.querySelector(".mock-b__screen").replaceWith(frame);
    win.classList.add("is-live");
    const bar = win.querySelector(".mock-b__bar span");
    if (go.dataset.when) bar.textContent += ` · ${go.dataset.when}`;
  });

  // work page, own archive copy (#archDlg): a full-screen browser over the page. The copy runs in a frame
  // sandboxed without same-origin, so it cannot touch this page or the site's cookies; a bridge script in
  // every archived page (ILUHIN TOOLS) reports the open page and takes back, forward and reload.
  const adlg = $("#archDlg");
  if (adlg) {
    const open = modal(adlg);
    const stage = adlg.querySelector(".abro__stage"), path = adlg.querySelector("[data-path]"), tab = adlg.querySelector('[data-ab="tab"]');
    const base = new URL(".", new URL(adlg.dataset.src, location.href)).pathname; // the folder of the start page
    let frame = null, width = 0; // 0: the full width of the window
    const shown = () => { frame.classList.remove("is-loading"); stage.classList.add("is-on"); };
    const fit = () => {
      if (!frame) return;
      const w = width ? Math.max(width, 320) : stage.clientWidth, k = Math.min(1, stage.clientWidth / w);
      Object.assign(frame.style, { width: `${w}px`, height: `${stage.clientHeight / k}px`, transform: `scale(${k})` });
      stage.classList.toggle("is-narrow", w < stage.clientWidth);
    };
    const pick = (w) => {
      width = w;
      adlg.querySelectorAll("[data-dev]").forEach((b) => b.setAttribute("aria-checked", String(+b.dataset.dev === w)));
      fit();
    };
    const send = (cmd) => frame?.contentWindow?.postMessage({ iluArch: cmd }, "*");
    addEventListener("message", (e) => {
      if (!frame || e.source !== frame.contentWindow || e.data?.iluArch !== "nav") return;
      shown();
      const p = String(e.data.path || "/");
      const rel = p.startsWith(base) ? "/" + p.slice(base.length) : p;
      path.textContent = rel.replace(/(^|\/)index\.html?$/i, "$1") || "/";
      tab.href = new URL(p, location.href).href;
    });
    document.addEventListener("click", (e) => {
      const b = e.target.closest("[data-arch-open]");
      if (!b) return;
      open(b);
      if (!frame) {
        frame = Object.assign(document.createElement("iframe"), { className: "abro__frame is-loading", src: adlg.dataset.src, title: adlg.getAttribute("aria-label"), referrerPolicy: "no-referrer" });
        frame.setAttribute("sandbox", "allow-scripts");
        frame.addEventListener("load", shown); // pages without the bridge (an old dead counter can hold "load" back, the bridge reports earlier)
        stage.append(frame);
        pick(0);
      }
      requestAnimationFrame(fit);
    });
    adlg.addEventListener("click", (e) => {
      const b = e.target.closest("[data-ab],[data-dev]");
      if (!b) return;
      if (b.hasAttribute("data-dev")) pick(+b.dataset.dev);
      else if (b.dataset.ab !== "tab") send(b.dataset.ab);
    });
    addEventListener("resize", fit);
  }
  // the still preview of the copy in the work page window: a 1280 px page scaled to the window
  $$(".mock-b__screen--peek").forEach((el) => new ResizeObserver(() => el.style.setProperty("--k", el.clientWidth / 1280)).observe(el));

  // "scroll down" hint: after a few idle seconds on the first screen; the first scroll, tap or key hides it for good
  const shint = $(".shint");
  if (shint) {
    const evs = ["scroll", "wheel", "touchstart", "keydown", "pointerdown"];
    let timer = 0;
    const done = () => {
      clearTimeout(timer);
      shint.classList.remove("is-on");
      evs.forEach((ev) => removeEventListener(ev, done, true));
    };
    evs.forEach((ev) => addEventListener(ev, done, { capture: true, passive: true }));
    if (!location.hash) timer = setTimeout(() => shint.classList.add("is-on"), 4500);
  }

  // left and right arrows open the neighbouring post or work; the hint shows once the reader gets to the end ([data-end])
  const akeys = $(".akeys");
  if (akeys) {
    const end = $("[data-end]");
    // the huge top margin counts everything above the screen as seen, so a jump past the end (the End key) works too
    if (end) new IntersectionObserver((es) => akeys.classList.toggle("is-on", es.at(-1).isIntersecting), { rootMargin: "1000000px 0px 0px 0px" }).observe(end);
    const to = (side) => akeys.querySelector(`.akeys__i--${side}`)?.dataset.url;
    const urls = { ArrowLeft: to("prev"), ArrowRight: to("next") };
    // a reader who has used the keys once knows them: no more hints
    akeys.hidden = !!store.get("iluhin_akeys");
    addEventListener("keydown", (e) => {
      if (!urls[e.key] || e.defaultPrevented || e.repeat || e.altKey || e.ctrlKey || e.metaKey || e.shiftKey) return;
      // the key may belong to a field, a dialog, the menu or a strip
      if ($("dialog[open]") || isOpen() || e.target.closest?.("input, textarea, select, audio, video, [contenteditable], [role], [tabindex]")) return;
      store.set("iluhin_akeys", "1");
      akeys.hidden = true; // the Back button can restore this page as it was
      location.href = urls[e.key];
    });
  }

  // tariff page sliders: a scroll-snap strip with arrows, dots, a caption, thumbnails and an optional autoplay
  $$("[data-slider]").forEach((root) => {
    const track = root.querySelector("[data-track]"), slides = [...track.children], total = slides.length;
    const dots = root.querySelector("[data-dots]"), count = root.querySelector("[data-count]"), cap = root.querySelector("[data-caption]");
    const thumbs = [...(root.querySelector("[data-thumbs]")?.children || [])];
    if (total < 2 || !dots) return;
    // the slide whose centre is nearest the strip's centre; slides may be narrower than the strip
    const mid = (el) => el.offsetLeft + el.offsetWidth / 2;
    const now = () => {
      const c = track.scrollLeft + track.clientWidth / 2;
      return slides.reduce((best, s, i) => (Math.abs(mid(s) - c) < Math.abs(mid(slides[best]) - c) ? i : best), 0);
    };
    const go = (i) => {
      const s = slides[(i + total) % total];
      track.scrollTo({ left: mid(s) - track.clientWidth / 2, behavior: reduced ? "instant" : "smooth" });
    };
    const marks = slides.map((_, i) => {
      const b = document.createElement("button");
      b.type = "button";
      b.setAttribute("aria-label", `${root.dataset.what || ""} ${i + 1}`.trim());
      b.addEventListener("click", () => go(i));
      return dots.appendChild(b);
    });
    thumbs.forEach((b, i) => b.addEventListener("click", () => go(i)));
    let shown = -1;
    const tell = () => {
      const at = now();
      if (at === shown) return;
      shown = at;
      marks.forEach((b, i) => b.setAttribute("aria-current", String(i === at)));
      thumbs.forEach((b, i) => b.setAttribute("aria-current", String(i === at)));
      slides.forEach((s, i) => s.classList.toggle("is-on", i === at));
      if (count) count.textContent = `${at + 1} / ${total}`;
      if (cap) {
        const n = document.createElement("b"), t = document.createElement("span");
        n.textContent = String(at + 1).padStart(2, "0");
        t.textContent = slides[at].dataset.cap || "";
        cap.replaceChildren(n, t);
        cap.classList.remove("is-new");
        void cap.offsetWidth; // restarts the fade
        cap.classList.add("is-new");
      }
    };
    root.querySelector("[data-prev]").addEventListener("click", () => go(now() - 1));
    root.querySelector("[data-next]").addEventListener("click", () => go(now() + 1));
    track.addEventListener("scroll", tell, { passive: true });
    addEventListener("resize", () => { shown = -1; tell(); }, { passive: true });
    track.addEventListener("keydown", (e) => {
      if (e.key === "ArrowLeft" || e.key === "ArrowRight") { e.preventDefault(); go(now() + (e.key === "ArrowRight" ? 1 : -1)); }
    });
    // a side slide peeking in is brought to the middle first; only the middle one opens the viewer
    track.addEventListener("click", (e) => {
      const s = e.target.closest("[data-track] > *");
      if (!s || s.classList.contains("is-on")) return;
      e.preventDefault();
      e.stopPropagation();
      go(slides.indexOf(s));
    }, true);
    tell();
    const ms = Number(root.dataset.auto);
    if (!ms || reduced) return;
    // turns on its own, but waits while the pointer or focus is inside or the tab is hidden
    let held = false;
    ["pointerenter", "focusin"].forEach((t) => root.addEventListener(t, () => { held = true; }));
    ["pointerleave", "focusout"].forEach((t) => root.addEventListener(t, () => { held = false; }));
    setInterval(() => { if (!held && !document.hidden) go(now() + 1); }, ms);
  });

  // tariffs page, "Витрина": the plan tabs switch the open panel
  $$("[data-pick]").forEach((root) => {
    const tabs = [...root.querySelectorAll("[role=tab]")], panels = [...root.querySelectorAll("[role=tabpanel]")];
    const show = (at) => {
      tabs.forEach((t, i) => { t.setAttribute("aria-selected", String(i === at)); t.tabIndex = i === at ? 0 : -1; });
      panels.forEach((p, i) => { p.hidden = i !== at; });
    };
    tabs.forEach((t, i) => {
      t.addEventListener("click", () => show(i));
      t.addEventListener("keydown", (e) => {
        const step = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 }[e.key];
        if (!step) return;
        e.preventDefault();
        const to = (i + step + tabs.length) % tabs.length;
        show(to);
        tabs[to].focus();
      });
    });
  });

  // prices, "Переключатель": chips the chosen plan lacks fly into the tray beside the card or fall under it, back on the list when it has them
  $$("[data-drop]").forEach((root) => {
    const tabs = [...root.querySelectorAll("[role=tab]")], pill = root.querySelector(".pdrop__pill");
    const prices = root.querySelector(".pdrop__prices"), pile = root.querySelector(".pdrop__pile");
    if (!tabs.length) return;
    const rows = [...root.querySelectorAll(".pdrop__rows > li")], acts = [...root.querySelectorAll(".pdrop__acts")];
    const chips = [...root.querySelectorAll(".pdrop__chip")].map((el) => ({ el, k: +el.dataset.k, plans: el.dataset.in.split(",").map(Number) })).sort((a, b) => a.k - b.k);
    let at = tabs.findIndex((t) => t.getAttribute("aria-selected") === "true");
    const spot = (el) => { const r = el.getBoundingClientRect(); return [r.left, r.top + r.height / 2, el.offsetWidth]; };
    const tilt = (el) => getComputedStyle(el).rotate.replace("none", "0deg");
    const toss = (x, y, end, from, w) => [ // up and aside in an arc, then down onto the pile
      { translate: `${x}px ${y}px`, rotate: "0deg", width: `${from}px`, easing: "cubic-bezier(.2,.6,.6,1)" },
      { translate: `${x * 0.5}px ${Math.min(y, 0) - 44}px`, rotate: "7deg", width: `${(from + w) / 2}px`, offset: 0.38, easing: "cubic-bezier(.45,0,.9,.6)" },
      { translate: "0 0", rotate: `calc(${end} * 3)`, width: `${w}px`, offset: 0.76, easing: "ease-out" },
      { translate: "0 -7px", rotate: `calc(${end} * -1)`, width: `${w}px`, offset: 0.88, easing: "ease-in" },
      { translate: "0 0", rotate: end, width: `${w}px` },
    ];
    const fall = (x, y, end) => [
      { translate: `${x}px ${y}px`, rotate: "0deg", easing: "cubic-bezier(.5,0,.85,.5)" },
      { translate: "0 0", rotate: `calc(${end} * 3)`, offset: 0.68, easing: "ease-out" },
      { translate: "0 -8px", rotate: `calc(${end} * -1)`, offset: 0.83, easing: "ease-in" },
      { translate: "0 0", rotate: end },
    ];
    const show = (to) => {
      if (to === at) return;
      at = to;
      tabs.forEach((t, i) => { t.setAttribute("aria-selected", String(i === at)); t.tabIndex = i === at ? 0 : -1; });
      root.querySelector("[role=tabpanel]").setAttribute("aria-labelledby", tabs[at].id);
      flow(pill, tabs[at]);
      prices.style.setProperty("--at", at);
      [...prices.children].forEach((b, i) => (i === at ? b.removeAttribute("aria-hidden") : b.setAttribute("aria-hidden", "true")));
      acts.forEach((a, i) => { a.hidden = i !== at; });
      root.querySelectorAll("[data-vals]").forEach((b) => { // an item outside the plan shows what the plan it opens gives
        const vals = JSON.parse(b.dataset.vals), chip = chips.find(({ el }) => el.contains(b));
        b.textContent = vals[!chip || chip.plans.includes(at) ? at : chip.plans[0]] ?? "";
      });
      if (!pile) return;

      const was = chips.map((c) => ({ xy: spot(c.el), rot: tilt(c.el), off: c.el.parentNode === pile })), high = pile.offsetHeight;
      root.getAnimations({ subtree: true }).forEach((a) => { if (a.id === "drop") a.cancel(); });
      chips.forEach(({ el, k, plans }) => {
        const has = plans.includes(at);
        el.disabled = has;
        if (has) { rows[k].append(el); rows[k].firstElementChild.setAttribute("aria-hidden", "true"); }
        else { pile.prepend(el); rows[k].firstElementChild.removeAttribute("aria-hidden"); } // the first to fall lies at the bottom
      });
      const left = pile.children.length;
      root.querySelector("[data-all]").hidden = left > 0;
      root.querySelector("[data-left]").hidden = !left;
      root.querySelector("[data-left] b").textContent = left;
      if (reduced) return;

      const now = chips.map((c) => spot(c.el)), beside = getComputedStyle(pile.parentNode).display === "flex";
      if (!beside) pile.animate([{ height: `${high}px` }, { height: `${pile.offsetHeight}px` }], { id: "drop", duration: 450, easing: "cubic-bezier(.16,1,.3,1)" });
      let down = 0, up = 0;
      chips.forEach(({ el }, i) => {
        const x = was[i].xy[0] - now[i][0], y = was[i].xy[1] - now[i][1], off = el.parentNode === pile, from = was[i].xy[2], w = now[i][2];
        if (off && !was[i].off) el.animate(beside ? toss(x, y, tilt(el), from, w) : fall(x, y, tilt(el)), { id: "drop", duration: beside ? 820 : 720, delay: 70 * down++, fill: "backwards" });
        else if (Math.hypot(x, y) > 1) el.animate([{ translate: `${x}px ${y}px`, rotate: was[i].rot, width: `${from}px` }, { translate: "0 0", rotate: tilt(el), width: `${w}px` }], { id: "drop", duration: 560, delay: off ? 0 : 45 * up++, easing: "cubic-bezier(.16,1,.3,1)", fill: "backwards" });
      });
    };
    tabs.forEach((t, i) => {
      t.addEventListener("click", () => show(i));
      t.addEventListener("keydown", (e) => {
        const step = { ArrowRight: 1, ArrowLeft: -1 }[e.key];
        if (!step) return;
        e.preventDefault();
        const to = (i + step + tabs.length) % tabs.length;
        show(to);
        tabs[to].focus();
      });
    });
    pile?.addEventListener("click", (e) => {
      const c = chips.find(({ el }) => el === e.target.closest(".pdrop__chip"));
      if (!c) return;
      show(c.plans[0]);
      tabs[at].focus({ preventScroll: true });
    });
    const replace = () => { pill.box = null; flow(pill, tabs[at]); };
    addEventListener("resize", replace);
    document.fonts?.ready.then(replace);
    replace();
  });

  // work page: every picture opens the full-screen viewer; a scroll-snap strip gives swipe for free
  const sdlg = $("#shotDlg");
  if (sdlg) {
    const open = modal(sdlg);
    const strip = sdlg.querySelector(".shots__strip"), count = sdlg.querySelector(".shots__count");
    const total = strip.children.length;
    const now = () => Math.round(strip.scrollLeft / strip.clientWidth);
    const go = (i, smooth = true) => strip.scrollTo({ left: ((i + total) % total) * strip.clientWidth, behavior: smooth && !reduced ? "smooth" : "instant" });
    const tell = () => { if (count) count.textContent = `${now() + 1} / ${total}`; };
    strip.addEventListener("scroll", tell, { passive: true });
    document.addEventListener("click", (e) => {
      const b = e.target.closest("[data-shot]");
      if (!b) return;
      open(b);
      strip.querySelectorAll("img").forEach((img) => { img.loading = "eager"; });
      go(Number(b.dataset.shot), false);
      tell();
      strip.focus({ preventScroll: true });
    });
    sdlg.addEventListener("click", (e) => {
      const s = e.target.closest("[data-go]");
      if (s) go(now() + Number(s.dataset.go));
      else if (e.target.tagName === "FIGURE") sdlg.close(); // the empty space around a picture closes, like a backdrop
    });
    sdlg.addEventListener("keydown", (e) => {
      if (!["ArrowLeft", "ArrowRight"].includes(e.key)) return;
      e.preventDefault();
      go(now() + (e.key === "ArrowRight" ? 1 : -1));
    });
  }

  const ddlg = $("#discussDlg");
  if (ddlg) {
    const open = modal(ddlg);
    const form = ddlg.querySelector("form"), done = ddlg.querySelector(".ask__done"), head = ddlg.querySelector(".ask__head");
    const ask = (topic, opener) => {
      form.hidden = head.hidden = false; done.hidden = true;
      form.querySelector("[name=plan]").value = topic || "";
      open(opener);
      form.querySelector("[name=name]").focus();
    };
    form.addEventListener("iluhin:sent", (e) => {
      form.hidden = head.hidden = true; done.hidden = false;
      done.querySelector(".ask__text").textContent = e.detail;
      done.querySelector(".ask__title").focus();
    });
    // #discuss or #discuss:Topic in any link, or data-discuss="Topic" (tariff buttons, the shortcode)
    const topicOf = (hash) => { try { return decodeURIComponent(hash.split(":").slice(1).join(":")); } catch (x) { return ""; } };
    document.addEventListener("click", (e) => {
      const a = e.target.closest('a[href^="#discuss"], [data-discuss]');
      if (!a) return;
      e.preventDefault();
      ask(a.dataset.discuss ?? topicOf(a.getAttribute("href") || ""), a);
    });
    if (/^#discuss(:|$)/.test(location.hash)) ask(topicOf(location.hash));
  }

  // experience: long task texts show one line, the button opens the rest
  $$(".roles__more").forEach((btn) => {
    const text = btn.previousElementSibling;
    const fit = () => { btn.hidden = !text.classList.contains("is-open") && text.scrollHeight <= text.clientHeight + 2; };
    btn.addEventListener("click", () => {
      const open = text.classList.toggle("is-open");
      btn.setAttribute("aria-expanded", String(open));
      btn.textContent = open ? "Свернуть" : "Развернуть";
    });
    fit();
    addEventListener("resize", fit, { passive: true });
  });

  // footer: the "©" chip opens the full line on a tap or click (hover and focus are handled in CSS)
  const foot = $("#siteFoot");
  if (foot) {
    const chip = foot.querySelector(".site-foot__chip");
    const setFoot = (on) => { foot.classList.toggle("is-on", on); chip.setAttribute("aria-expanded", String(on)); };
    chip.addEventListener("click", () => setFoot(!foot.classList.contains("is-on")));
    document.addEventListener("pointerdown", (e) => { if (!foot.contains(e.target)) setFoot(false); }, { passive: true });
    addEventListener("keydown", (e) => { if (e.key === "Escape" && foot.classList.contains("is-on")) { setFoot(false); chip.focus(); } });
  }

  // cookie notice on every page: shown until accepted, the choice is kept for a year. Neutral names
  // (cnote, not "cookie"), because some ad blockers hide buttons whose id mentions cookies.
  const cnote = $("#cnote");
  if (cnote && !document.cookie.split("; ").includes("iluhin_cookie=1")) {
    cnote.hidden = false;
    $("#cnoteOk").addEventListener("click", () => {
      document.cookie = "iluhin_cookie=1; max-age=31536000; path=/; SameSite=Lax";
      cnote.hidden = true;
    });
  }

  // "always fresh": a copy of the page from the browser's cache that is older than the deployed
  // build reloads itself once, past any page cache (the _v mark is taken off the address again)
  const build = cfg.build;
  const url = new URL(location.href);
  if (url.searchParams.has("_v")) {
    url.searchParams.delete("_v");
    history.replaceState(history.state, "", url);
  }
  const checkBuild = async () => {
    try {
      const res = await fetch(`${build.url}?t=${Date.now()}`, { cache: "no-store" });
      const live = res.ok ? (await res.text()).trim() : "";
      // a missing build.txt can come back as an HTML page with status 200: only a short id counts
      if (!/^[\w.-]{1,40}$/.test(live) || live === build.id || sessionStorage.getItem("iluhin_build") === live) return;
      sessionStorage.setItem("iluhin_build", live); // one try per build, so a stale page cache cannot loop
      url.searchParams.set("_v", live);
      location.replace(url);
    } catch { /* offline: keep the copy */ }
  };
  if (build) {
    checkBuild();
    addEventListener("pageshow", (e) => e.persisted && checkBuild());
  }

  // The handwritten notes follow the page language, including in-place switches.
  const papers = $$("img[data-ink-ru]");
  if (papers.length) {
    const syncPaper = () => {
      const english = /^en(?:[-_]|$)/i.test(d.lang);
      for (const img of papers) {
        const src = english ? img.dataset.inkEn : img.dataset.inkRu;
        if (src && img.getAttribute("src") !== src) img.src = src;
      }
    };
    syncPaper();
    new MutationObserver(syncPaper).observe(d, { attributes:true, attributeFilter:["lang"] });
  }

  // Each visit to the visible card selects one decorative note.
  $$(".ilu-letter").forEach(letter => {
    const card = letter.closest(".card");
    const notes = [
      [["Илья, спасибо!", "Теперь я сам меняю", "фото и тексты на сайте.", "Всё оказалось просто!"],
       ["Thank you, Ilya!", "Now I can update photos", "and text on my own.", "It’s so easy!"]],
      [["Илья, у нас заказ!", "Клиент нашёл сайт", "и уже через пять минут", "записался на завтра."],
       ["Our first booking!", "Five minutes after finding", "our site, a client booked", "a slot for tomorrow."]],
      [["Спасибо за терпение!", "Вы даже записали видео", "о том, как добавлять", "товары. Очень удобно!"],
       ["Thanks for your patience!", "You even made a video", "showing how to add items.", "That really helped!"]],
      [["Илья, всё работает!", "Теперь заявки приходят", "прямо в телефон.", "Почту можно не трогать."],
       ["It works, Ilya!", "New requests go straight", "to my phone. No more", "checking my inbox!"]]
    ];
    let current = Math.floor(Math.random() * notes.length);
    const render = () => {
      const lines = notes[current][/^en(?:[-_]|$)/i.test(d.lang) ? 1 : 0];
      letter.querySelectorAll("text").forEach((el,i) => { el.textContent = lines[i]; });
    };
    const next = () => {
      current = (current + 1 + Math.floor(Math.random() * (notes.length - 1))) % notes.length;
      render();
      if (letter.animate && !matchMedia("(prefers-reduced-motion: reduce)").matches)
        letter.animate([{opacity:.15},{opacity:1}], {duration:420,easing:"ease-out"});
    };
    render();
    new MutationObserver(render).observe(d,{attributes:true,attributeFilter:["lang"]});
    let visible = false, visited = false;
    if ("IntersectionObserver" in window) new IntersectionObserver(([entry]) => {
      if (!entry.isIntersecting || entry.intersectionRatio < .08) visible = false;
      else if (!visible && entry.intersectionRatio >= .4) {
        visible = true;
        if (visited) next();
        visited = true;
      }
    }, {threshold:[0,.08,.4]}).observe(card);

  });

  // Light and depth on hover or tap. Never replace the original caption.
  $$(".ilu-scene").forEach(scene => {
    
    const card = scene.closest(".card");
    const stop = () => card.classList.remove("ilu-lit");
    card.addEventListener("pointerenter", e => {
      if (e.pointerType === "mouse") card.classList.add("ilu-lit");
    });
    card.addEventListener("pointerleave", e => { if (e.pointerType === "mouse") stop(); });
    card.addEventListener("click", e => {
      if (e.pointerType === "touch" || matchMedia("(hover:none)").matches) card.classList.toggle("ilu-lit");
    });
    if ("IntersectionObserver" in window) new IntersectionObserver(([entry]) => {
      if (!entry.isIntersecting) stop();
    }).observe(card);
  });
  // card videos rest on their first frame: they play while the mouse is over the card, on touch
  // screens a tap starts and stops them, and they stop once scrolled away
  $$("video[data-card-video]").forEach((v) => {
    const card = v.closest(".card");
    const play = () => v.play().catch(() => {});
    const stop = () => v.pause();
    if (matchMedia("(hover: hover)").matches) {
      card.addEventListener("pointerenter", play);
      card.addEventListener("pointerleave", stop);
    } else {
      card.addEventListener("click", () => (v.paused ? play() : stop()));
    }
    new IntersectionObserver(([e]) => e.isIntersecting || stop()).observe(card);
  });

  // blog, "load on scroll": near the end of the list the next page's cards join it while a loader
  // shows; the page buttons stay for visitors without scripts and come back on a loading error
  $$("[data-infinite]").forEach((box) => {
    const next = () => box.querySelector(".pager a.next");
    if (!next()) return;
    const list = box.firstElementChild, loader = document.createElement("p");
    loader.className = "more-load";
    loader.setAttribute("role", "status");
    loader.innerHTML = `<span class="more-load__dots" aria-hidden="true"><i></i><i></i><i></i></span><span>${T.more || ""}</span>`;
    box.classList.add("is-infinite");
    box.append(loader);
    let busy = false;
    const stop = () => { watch.disconnect(); loader.remove(); };
    const load = async () => {
      const a = next();
      if (busy || !a) return;
      busy = true;
      loader.classList.add("is-on");
      try {
        const res = await fetch(a.href, { credentials: "same-origin" });
        if (!res.ok) throw new Error(res.status);
        const more = new DOMParser().parseFromString(await res.text(), "text/html").querySelector("[data-infinite]");
        if (!more) throw new Error("no list");
        const cards = [...more.firstElementChild.children];
        list.append(...cards);
        cards.forEach((el) => io.observe(el));
        const pager = more.querySelector(".pager");
        box.querySelector(".pager")?.replaceWith(...(pager ? [pager] : []));
      } catch {
        box.classList.remove("is-infinite");
        stop();
        return;
      }
      busy = false;
      loader.classList.remove("is-on");
      if (!next()) return stop();
      watch.unobserve(loader); // a loader still on screen gets checked again right away
      watch.observe(loader);
    };
    const watch = new IntersectionObserver(([e]) => e.isIntersecting && load(), { rootMargin: "0px 0px 500px" });
    watch.observe(loader);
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
    const last = panels[panels.length - 1];
    dist = Math.max(0, last.offsetLeft + last.offsetWidth - innerWidth);
    stage.style.setProperty("--wrap-h", `${dist + innerHeight}px`);
    wrapTop = stage.offsetTop;
  };
  const targetY = (i) => d.dataset.eff === "h" ? wrapTop + Math.min(panels[i].offsetLeft, dist) : panels[i].getBoundingClientRect().top + scrollY;

  const applyLayout = (keep = true) => {
    const eff = d.dataset.layout === "h" && canH() ? "h" : "v";
    const was = active;
    d.dataset.eff = eff;
    $$("button[data-layout]").forEach((b) => { b.disabled = b.dataset.layout === "h" && !canH(); });
    markPressed("layout", eff);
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
    markNav();
  };
  const spy = new IntersectionObserver((es) => es.forEach((e) => {
    if (d.dataset.eff === "v" && e.isIntersecting) setActive(panels.indexOf(e.target));
  }), { rootMargin: "-45% 0px -50% 0px" });
  panels.forEach((p) => { spy.observe(p); io.observe(p); });

  // one frame loop: horizontal pan with easing, card parallax, progress bar
  const bar = $("#progress");
  const imgs = panels.map((p) => p.querySelector(".card > .ilu-scene, .card > img, .card > video"));
  // vertical parallax: frames scroll with the page, the picture inside drifts up to 5% of the frame; the hero lags only slightly
  const heroPhoto = $(".hero__photo");
  const drift = () => {
    const vh = innerHeight;
    if (heroPhoto && scrollY < vh * 1.5) heroPhoto.style.setProperty("--py", `${(scrollY * 0.12).toFixed(1)}px`);
    imgs.forEach((img) => {
      if (!img) return;
      const r = img.parentElement.getBoundingClientRect();
      if (r.bottom < 0 || r.top > vh) return;
      const off = (r.top + r.height / 2 - vh / 2) / vh;
      img.style.setProperty("--py", `${Math.max(-1, Math.min(1, off)) * r.height * -0.13}px`);
    });
  };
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
        if (!reduced && imgs[i] && off > -w && off < w) imgs[i].style.setProperty("--px", `${(off / w) * -70}px`);
      });
      setActive(Math.min(panels.length - 1, Math.round(x / w)));
    } else if (!reduced) drift();
    requestAnimationFrame(tick);
  };



  // reviews grid: long reviews are clamped, the button shows the rest
  $$(".quote__more").forEach((btn) => {
    const card = btn.closest(".quote");
    const text = card.querySelector("blockquote");
    const fit = () => { btn.hidden = !card.classList.contains("is-open") && text.scrollHeight <= text.clientHeight + 2; };
    btn.addEventListener("click", () => {
      const open = card.classList.toggle("is-open");
      btn.setAttribute("aria-expanded", String(open));
      btn.textContent = open ? "Свернуть" : "Читать полностью";
    });
    fit();
    addEventListener("resize", fit, { passive: true });
  });

  // reviews carousel: faces and arrows jump to a review, native swipes move the faces too
  $$(".quotes").forEach((list) => {
    const nav = list.nextElementSibling;
    if (!nav || !nav.classList.contains("quotes__nav")) return;
    const faces = [...nav.querySelectorAll(".quotes__face")];
    const [prev, next] = nav.querySelectorAll(".quotes__btn");
    // one step is the distance between two cards, so the strip view (two cards in view) pages by one too
    const step = () => (list.children.length > 1 ? list.children[1].offsetLeft - list.children[0].offsetLeft : list.clientWidth) || 1;
    const at = () => Math.round(list.scrollLeft / step());
    const go = (i) => list.scrollTo({ left: step() * i, behavior: reduced ? "auto" : "smooth" });
    const sync = () => {
      const i = at();
      faces.forEach((f, k) => f.setAttribute("aria-current", String(k === i)));
      prev.disabled = i <= 0;
      next.disabled = list.scrollLeft >= list.scrollWidth - list.clientWidth - 2;
    };
    nav.addEventListener("click", (e) => {
      const face = e.target.closest(".quotes__face");
      const arrow = e.target.closest(".quotes__btn");
      if (face) go(Number(face.dataset.i));
      else if (arrow) go(at() + Number(arrow.dataset.dir));
    });
    list.addEventListener("scroll", sync, { passive: true });
    sync();
  });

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

  // horizontal ribbon is magnetic: a small push past the resting panel carries on to the next one,
  // a tiny nudge (trackpad jitter) springs back
  let snapT, home = 0;
  const snap = () => {
    if (d.dataset.eff !== "h" || dragging) return;
    const w = innerWidth, pos = scrollY - wrapTop;
    if (pos <= 0 || pos >= dist) { home = pos <= 0 ? 0 : panels.length - 1; return; }
    const off = pos - home * w, push = Math.min(70, w * 0.04);
    const i = off > push ? Math.ceil(pos / w) : off < -push ? Math.floor(pos / w) : home;
    const k = Math.max(0, Math.min(panels.length - 1, i));
    const y = targetY(k);
    if (Math.abs(y - scrollY) <= 2) { home = k; return; }
    home = k;
    scrollTo({ top: y, behavior: reduced ? "instant" : "smooth" });
  };
  addEventListener("scroll", () => { clearTimeout(snapT); snapT = setTimeout(snap, 120); }, { passive: true });

  // drag the page with the mouse: vertical drag in the column layout, horizontal in the ribbon
  let dragging = false;
  if (cfg.drag && matchMedia("(pointer: fine)").matches) {
    d.classList.add("can-drag");
    const SKIP = "a, button, input, textarea, select, label, summary, [contenteditable], .hero__dots";
    let sx = 0, sy = 0, y0 = 0, last = 0, lastT = 0, vel = 0, armed = false, coast = 0;
    const stopCoast = () => cancelAnimationFrame(coast);
    stage.addEventListener("dragstart", (e) => e.preventDefault());
    stage.addEventListener("pointerdown", (e) => {
      if (e.pointerType !== "mouse" || e.button !== 0 || e.target.closest(SKIP)) return;
      stopCoast();
      armed = true; dragging = false;
      sx = e.clientX; sy = e.clientY; y0 = scrollY; vel = 0;
      last = d.dataset.eff === "h" ? sx : sy; lastT = e.timeStamp;
    });
    addEventListener("pointermove", (e) => {
      if (!armed) return;
      const h = d.dataset.eff === "h";
      const delta = h ? e.clientX - sx : e.clientY - sy;
      if (!dragging) {
        if (Math.abs(delta) < 6) return;
        dragging = true;
        d.classList.add("is-dragging");
        getSelection()?.removeAllRanges();
      }
      const p = h ? e.clientX : e.clientY, dt = Math.max(1, e.timeStamp - lastT);
      vel = vel * 0.6 + ((p - last) / dt) * 0.4;
      last = p; lastT = e.timeStamp;
      scrollTo({ top: y0 - delta, behavior: "instant" });
    });
    const release = () => {
      if (!armed) return;
      armed = false;
      if (!dragging) return;
      d.classList.remove("is-dragging");
      // swallow the click that ends a drag, so links under the cursor stay put
      const kill = (e) => { e.preventDefault(); e.stopPropagation(); };
      addEventListener("click", kill, { capture: true, once: true });
      setTimeout(() => removeEventListener("click", kill, true), 60);
      setTimeout(() => { dragging = false; }, 0);
      let v = reduced ? 0 : vel * 16;
      const glide = () => {
        if (Math.abs(v) < 0.5) return snap();
        scrollTo({ top: scrollY - v, behavior: "instant" });
        v *= 0.92;
        coast = requestAnimationFrame(glide);
      };
      glide();
    };
    addEventListener("pointerup", release);
    addEventListener("pointercancel", release);
    addEventListener("wheel", stopCoast, { passive: true });
  }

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

/* Section backgrounds. The existing controls own data-bg and data-scheme. */
(() => {
  const root = document.documentElement;
  const ambient = document.querySelector('.ambient');
  if (!ambient) return;
  const panels = [...document.querySelectorAll('.panel:not(.hero)')];
  let hosts, layers = [], separate;
  // ?bg=aurora (and ?season=winter) shows an effect without changing the setting: the admin notes link here
  const ask = new URLSearchParams(location.search);
  if (/^(season|aurora|drift|breathe|rays|random)$/.test(ask.get('bg') || '')) root.dataset.bg = ask.get('bg');
  const month = new Date().getMonth();
  const season = /^(spring|summer|autumn|winter)$/.test(ask.get('season') || '') ? ask.get('season')
    : ['winter','winter','spring','spring','spring','summer','summer','summer','autumn','autumn','autumn','winter'][month];
  const reduce = matchMedia('(prefers-reduced-motion: reduce)');
  // Precompute wave samples once. The browser scales the small light map.
  const table = new Float32Array(4096);
  for(let i=0;i<4096;i++) table[i]=Math.sin(i*Math.PI/2048);
  const s = x => table[(x*651.89865)&4095];
  const glow = x => 1/(1+x*x);
  const rnd = new Float32Array(256).map(() => Math.random());
  const R = n => rnd[n & 255];
  // one layer of falling flakes: n cells across, fall speed in screens per second, share of filled cells
  function flakes(x, y, t, n, speed, share, size, seed) {
    const X = x*1.63*n + .35*s(5*y + .3*t + seed), Y = (y - t*speed)*n;
    const i = Math.floor(X), j = Math.floor(Y), id = i*31 + j*17 + seed;
    if (R(id) > share) return 0;
    const dx = X - i - .2 - .6*R(id + 101), dy = Y - j - .2 - .6*R(id + 53);
    const d = 1 - (dx*dx + dy*dy)/(size*size);
    return d > 0 ? d*d : 0;
  }
  // one layer of petals: carried by the wind to the right, swaying, and turning (flat, then full face)
  function petals(x, y, t, n, speed, share, size, seed) {
    const X = (x*1.63 - t*speed*.7)*n + .6*s(3*y + .5*t + seed), Y = (y - t*speed)*n;
    const i = Math.floor(X), j = Math.floor(Y), id = i*31 + j*17 + seed;
    if (R(id) > share) return 0;
    const turn = .25 + .75*Math.abs(s(.8*t + 20*R(id + 7)));
    const dx = (X - i - .25 - .5*R(id + 101))*1.5, dy = (Y - j - .25 - .5*R(id + 53))/turn;
    const d = 1 - (dx*dx + dy*dy)/(size*size);
    return d > 0 ? d*(.6 + .4*turn) : 0;
  }
  const fields = {
    // spring: blossom petals drift on the wind under a soft low sun in the upper left
    spring(x,y,t) {
      const a=x-.12, b=(y-.1)*.62, r=a*a+b*b;
      return .5*glow(r*6)+petals(x,y,t,5,.05,.4,.26,5)+.75*petals(x,y,t,9,.035,.35,.24,2)+.5*petals(x,y,t,15,.025,.3,.22,9)-.08;
    },
    // summer: a hot sun with shimmering rays; now and then a sun spot (a reflection off glass) darts
    // across the page, and soft cloud shadows pass over
    summer(x,y,t) {
      const a=x-.84, b=(y-.16)*.62, r=a*a+b*b;
      const sun=1.5*glow(r*22)+.65*glow(r*4)+.16*s(30*Math.atan2(b,a)+.6*t)*glow(r*2.5);
      const cover=Math.max(0,s(.045*t+1.3));
      const cloud=Math.max(0,(.5+.5*s(2.4*x-.11*t+.7*s(3*y+.05*t)))*(.5+.5*s(4*y+1.2*x+.06*t))-.42)*2.4*cover;
      const k=Math.floor(t/7), f=t/7-k;
      let spot=0;
      if(f<.5) {
        const env=s(f*4096/651.89865), bx=.15+.7*R(k)+.12*s(2.1*t+k), by=.2+.6*R(k+7)+.1*s(2.9*t+k);
        const dx=(x-bx)*1.63, dy=y-by, d=dx*dx*(1.3+.3*s(5*t))+dy*dy;
        spot=env*(2.6*glow(d*900)+.5*glow(d*110));
      }
      return Math.min(1,sun)*(1-.6*cloud)+spot-.3*cloud-.06;
    },
    // autumn: thin slanted rain falling under an overcast sky (drops on the glass: rainGlass)
    autumn(x,y,t) {
      const sky=-.14+.05*s(2*x+.1*t);
      const u=x*1.63*46+y*9, i=Math.floor(u), r=R(i);
      if(r>.5) return sky;
      const q=y*2.4-t*(1.6+.8*r)+r*9, f=q-Math.floor(q), w=1-Math.abs(u-i-.5)*4;
      return (f>.84&&w>0 ? ((f-.84)/.16)*w*.85 : 0)+sky;
    },
    // winter: snow in three depths, near flakes larger and faster
    winter(x,y,t) {
      return .95*flakes(x,y,t,6,.09,.55,.2,7)+.7*flakes(x,y,t,11,.06,.5,.18,3)+.45*flakes(x,y,t,19,.035,.45,.16,1)-.08;
    },
    aurora(x,y,t) {
      const u=x+.13*y+.065*s(6*y+t);
      const f=y-.54-.17*s(7*u+t)-.077*s(15*u-.8*t)-.028*s(32*u+t);
      const folds=.72+.19*s(54*u+3*t)+.09*s(116*u-2*t);
      return folds*(.69*glow(31*f)+.63*glow((f+.12)*6))+.46*glow(14*(f-.23-.08*s(9*x-t)))-.26;
    },
    drift(x,y,t) {
      const u=x+.37*y-.62-.52*s(t);
      const v=y-.54+.35*s(t*1.37);
      return .88*glow(4*u)*glow(2*v)+.48*glow(13*(u-.21))-.63*glow(5*(u+.37))+.18*s(8*y+4*x+t);
    },
    breathe(x,y,t) {
      const a=x-.59-.09*s(t), b=y-.49+.06*s(.79*t);
      const pulse=.5+.5*s(t), r=a*a*1.4+b*b;
      const edge=r-.055-.33*pulse;
      return .65*glow(14*edge)+(.27+.67*pulse)*glow(6*r)-.36*glow(10*(edge-.17))-.13;
    },
    rays(x,y,t) {
      const u=(x-.86+.09*s(.73*t))/(y+.46)+.19*s(t);
      const bands=.53*s(18*u+t)+.29*s(33*u-.72*t)+.18*s(69*u+t);
      return (.36+bands)*glow(1.7*(u+.36))*(1-.46*y)-.13;
    }
  };
  const effects = ['season','aurora','drift','breathe','rays'];
  let picked;
  const percent = Number(root.dataset.bgIntensity ?? 85);
  const intensity = Number.isFinite(percent) ? Math.max(0, Math.min(100, percent)) / 100 : .85;
  const speeds = { spring:1, summer:.6, autumn:1, winter:1, aurora:.64, drift:.48, breathe:.89, rays:.42 };
  const style = document.createElement('style');
  style.textContent = `
    html.ilu-motion .ambient, html[data-bg="off"] .ambient { background:none }
    html.ilu-motion .ambient, html.ilu-motion .ambient::before, html.ilu-motion .ambient::after { animation:none!important }
    html.ilu-motion .ambient::before, html.ilu-motion .ambient::after { content:none }
    html.ilu-motion[data-eff="h"] .panel:not(.hero) { isolation:isolate }
    .ilu-field { position:absolute; inset:0; width:100%; height:100%; pointer-events:none; z-index:-1; border-radius:inherit }
    .ambient > .ilu-field { z-index:0 }
    .rain-glass { position:fixed; inset:0; z-index:55; pointer-events:none; overflow:hidden }
    .rain-glass i { position:absolute; border-radius:50% 50% 47% 47% / 54% 54% 46% 46%;
      background:radial-gradient(circle at 33% 27%, rgba(255,255,255,.85) 0 6%, transparent 16%), radial-gradient(ellipse 60% 35% at 50% 82%, rgba(255,255,255,.3), transparent 70%), rgba(255,255,255,.05);
      -webkit-backdrop-filter:blur(1.4px) brightness(1.22) saturate(1.3); backdrop-filter:blur(1.4px) brightness(1.22) saturate(1.3);
      box-shadow:inset 0 2px 4px rgba(0,0,0,.4), inset 0 -1.5px 1.5px rgba(255,255,255,.5), 0 0 0 .5px rgba(255,255,255,.14), 0 2px 3px rgba(0,0,0,.45) }
    html[data-scheme="light"] .rain-glass i { -webkit-backdrop-filter:blur(1.4px) brightness(.96) contrast(1.2) saturate(1.3); backdrop-filter:blur(1.4px) brightness(.96) contrast(1.2) saturate(1.3);
      box-shadow:inset 0 2px 4px rgba(40,50,70,.28), inset 0 -2px 2px rgba(255,255,255,.95), 0 0 0 .5px rgba(40,50,70,.18), 0 2px 4px rgba(40,50,70,.22) }
    html[data-scheme="light"] .rain-glass b { background:linear-gradient(rgba(40,50,70,0), rgba(40,50,70,.07)) }
    .rain-glass b { position:absolute; border-radius:2px; transform-origin:top;
      background:linear-gradient(rgba(255,255,255,0), rgba(255,255,255,.16)); -webkit-backdrop-filter:blur(.7px); backdrop-filter:blur(.7px) }
    @media print { .rain-glass { display:none } }
    @media print { .ilu-field { display:none } }
  `;
  document.head.append(style);
  if (!("IntersectionObserver" in window)) return;
  function makeLayer(host,i) {
    const c = document.createElement('canvas');
    c.className = 'ilu-field';
    c.setAttribute('aria-hidden','true');
    c.width = 176; c.height = 108;
    const ctx = c.getContext('2d');
    return ctx && {host,c,ctx,img:ctx.createImageData(c.width,c.height),phase:i*2.4};
  }
  const visible = new Set();
  let frame = 0, last = -100, time = 0, mode;
  function paint({ctx,img,phase}) {
    const light=root.dataset.scheme==='light', grey=root.dataset.scheme==='grey';
    const fn=fields[mode], t=time*speeds[mode]+phase;
    const {width:w,height:h,data}=img;
    const warm=mode==='rays'||mode==='drift'||mode==='summer', polar=mode==='aurora', bloom=mode==='spring', sunny=mode==='summer';
    const peak=light?69:grey?62:55;
    for(let j=0,k=0;j<h;j++) {
      const y=j/(h-1), fade=separate?Math.min(1,10*y,10*(1-y)):1;
      const tint=polar ? .5+.5*s(6*y+t):0;
      for(let i=0;i<w;i++) {
        const x=i/(w-1), f=fn(x,y,t);
        const bright=f>0;
        const alpha=bright?peak:(light?166:144);
        const edge=.72+.28*(2*x-1)**2;
        if(light) {
          // summer on a light page is golden sunlight, not the brown of the other warm effects
          data[k++]=bright?(sunny?236:warm?112:bloom?158:polar?48+53*tint:48):255;
          data[k++]=bright?(sunny?160:warm?75:bloom?62:polar?132-57*tint:83):255;
          data[k++]=bright?(sunny?40:warm?30:bloom?98:148):255;
        } else {
          data[k++]=bright?(warm?255:bloom?255:polar?115+77*tint:178):5;
          data[k++]=bright?(warm?223:bloom?196:polar?249-75*tint:220):9;
          data[k++]=bright?(warm?177:bloom?222:255):17;
        }
        data[k++]=Math.min(mode==='summer'?2.6:1,Math.abs(f)*1.24)*fade*alpha*edge*intensity; // the summer sun spot may outshine the rest
      }
    }
    ctx.putImageData(img,0,0);
  }
  // autumn: drops land on the screen glass, sit, and some of them run down leaving a wet trail.
  // Real elements, so each one refracts (blurs and brightens) whatever is under it like a small lens.
  let glassLayer = null, glassTimer = 0;
  function rainDrop() {
    if (document.hidden || glassLayer.childElementCount > 44) return;
    const size = 7 + Math.random()**1.6 * 20, x = Math.random() * innerWidth, y = Math.random() * innerHeight * .85;
    const hold = 1500 + Math.random() * 6000, runs = size > 12 && Math.random() < .7;
    const run = runs ? 60 + Math.random() * 320 : 0, slide = run * 14, total = 350 + hold + slide + 700;
    const at = (ms) => ms / total, drop = document.createElement('i');
    drop.style.cssText = `left:${x - size/2}px;top:${y - size/2}px;width:${size}px;height:${size * 1.06}px`;
    glassLayer.append(drop);
    drop.animate([
      { transform:'scale(.2)', opacity:0 },
      { transform:'scale(1)', opacity:1, offset:at(350) },
      { transform:'translateY(0) scale(1)', opacity:1, offset:at(350 + hold), easing:'cubic-bezier(.55,0,.85,.6)' },
      { transform:`translateY(${run}px) scale(.92,1.12)`, opacity:1, offset:at(350 + hold + slide) },
      { transform:`translateY(${run}px) scale(.6,.7)`, opacity:0 }
    ], { duration:total, fill:'forwards' }).finished.then(() => drop.remove(), () => drop.remove());
    if (!runs) return;
    const trail = document.createElement('b'), w = Math.max(1.5, size * .28);
    trail.style.cssText = `left:${x - w/2}px;top:${y}px;width:${w}px;height:${run}px`;
    glassLayer.prepend(trail);
    trail.animate([
      { transform:'scaleY(0)', opacity:1 },
      { transform:'scaleY(0)', opacity:1, offset:at(350 + hold), easing:'cubic-bezier(.55,0,.85,.6)' },
      { transform:'scaleY(1)', opacity:1, offset:at(350 + hold + slide) },
      { transform:'scaleY(1)', opacity:0 }
    ], { duration:total + 2500, fill:'forwards' }).finished.then(() => trail.remove(), () => trail.remove());
  }
  function rainGlass(on) {
    if (!on) { clearInterval(glassTimer); glassTimer = 0; glassLayer?.remove(); glassLayer = null; return; }
    if (glassLayer) return;
    glassLayer = document.createElement('div');
    glassLayer.className = 'rain-glass';
    glassLayer.setAttribute('aria-hidden', 'true');
    document.body.append(glassLayer);
    glassTimer = setInterval(rainDrop, 450);
  }
  let interval = 48;
  function tick(now) {
    if(now-last>=interval) {
      time += Math.min(100,now-last)/1000;
      last = now;
      const start = performance.now();
      visible.forEach(paint);
      interval = Math.max(48, Math.min(100, (performance.now()-start)*13));
    }
    frame = requestAnimationFrame(tick);
  }
  function sync() {
    cancelAnimationFrame(frame);
    mode = intensity > 0 ? root.dataset.bg : 'off';
    if (mode === 'random') {
      if (!picked) picked = effects[Math.floor(Math.random() * effects.length)];
      mode = picked;
    }
    if (mode === 'season') mode = season;
    const active = Object.prototype.hasOwnProperty.call(fields,mode) && !reduce.matches;
    // Use the effective layout, including the theme's automatic mobile fallback.
    const perPanel = root.dataset.eff === 'h' && panels.length > 0;
    if(active && separate !== perPanel) {
      obs.disconnect();
      obs.takeRecords();
      visible.clear();
      layers.forEach(l => l.c.remove());
      separate = perPanel;
      hosts = separate ? panels : [ambient];
      layers = hosts.map(makeLayer).filter(Boolean);
      layers.forEach(l => obs.observe(l.host));
      if(!separate && layers.length) visible.add(layers[0]);
    }
    root.classList.toggle('ilu-motion',active && layers.length > 0);
    rainGlass(active && mode === 'autumn');
    for(const l of layers) {
      if(!active) l.c.remove();
      else if(!l.c.parentNode) l.host.append(l.c);
    }
    if(active && visible.size && !document.hidden) {
      visible.forEach(paint);
      last = performance.now();
      frame = requestAnimationFrame(tick);
    }
  }
  const obs = new IntersectionObserver(entries => {
    for(const e of entries) {
      const layer = layers.find(l => l.host === e.target);
      if(!layer) continue;
      if(e.isIntersecting) visible.add(layer); else visible.delete(layer);
    }
    sync();
  });
  new MutationObserver(sync).observe(root,{attributes:true,attributeFilter:['data-bg','data-scheme','data-eff']});
  reduce.addEventListener('change',sync);
  document.addEventListener('visibilitychange',sync);
  sync();
})();

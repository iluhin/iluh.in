/*!
 * Iluhin PIN lock for password-protected posts, pages and works (inc/lock.php).
 * Copyright (c) 2026 Ilya Anisimov (https://iluh.in). All rights reserved.
 *
 * The real control is the visually hidden text field: typing, pasting and screen readers use it.
 * The lock drawn next to it (wheels, dial, keypad or flip board) mirrors the field and adds pointer input.
 * The code is posted to wp-login.php?action=postpass with fetch; the followed redirect returns the page,
 * which still holds the lock when the code was wrong.
 */
(() => {
  const reduced = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const fine = () => matchMedia("(pointer: fine)").matches;
  const mod = (n, m = 10) => ((n % m) + m) % m;
  const el = (tag, cls, html) => { const e = document.createElement(tag); e.className = cls; if (html !== undefined) e.innerHTML = html; return e; };
  const wait = (ms) => new Promise((r) => setTimeout(r, ms));

  // ---------- sound: tiny clicks made with WebAudio, only ever after a user action ----------
  let ac = null;
  const audio = () => {
    try { ac = ac || new (window.AudioContext || window.webkitAudioContext)(); if (ac.state === "suspended") ac.resume(); } catch (e) { ac = null; }
    return ac;
  };
  const click = (gain, freq, thump = 0) => {
    const a = ac; if (!a) return;
    const t = a.currentTime, buf = a.createBuffer(1, Math.ceil(a.sampleRate * 0.04), a.sampleRate), ch = buf.getChannelData(0);
    for (let i = 0; i < ch.length; i++) ch[i] = (Math.random() * 2 - 1) * (1 - i / ch.length) ** 4;
    const src = a.createBufferSource(), bp = a.createBiquadFilter(), g = a.createGain();
    src.buffer = buf; bp.type = "bandpass"; bp.frequency.value = freq; bp.Q.value = 1.4; g.gain.value = gain;
    src.connect(bp).connect(g).connect(a.destination); src.start(t);
    if (!thump) return;
    const o = a.createOscillator(), og = a.createGain();
    o.frequency.setValueAtTime(thump, t); o.frequency.exponentialRampToValueAtTime(thump / 2.5, t + 0.12);
    og.gain.setValueAtTime(0.3, t); og.gain.exponentialRampToValueAtTime(0.001, t + 0.14);
    o.connect(og).connect(a.destination); o.start(t); o.stop(t + 0.15);
  };
  let lastTick = 0;
  const sound = {
    tick: (gain = 0.07) => { const now = performance.now(); if (now - lastTick < 28) return; lastTick = now; click(gain, 3400); },
    open: () => { click(0.5, 1700, 150); setTimeout(() => click(0.35, 2800), 110); },
    err: () => { click(0.3, 600, 95); setTimeout(() => click(0.25, 520, 80), 120); },
  };

  // ---------- shared pointer helpers ----------
  const onWheel = (node, fn) => {
    let acc = 0;
    node.addEventListener("wheel", (e) => {
      e.preventDefault(); audio();
      acc += e.deltaY * (e.deltaMode ? 40 : 1);
      while (Math.abs(acc) >= 40) { const s = Math.sign(acc); acc -= s * 40; fn(s); }
    }, { passive: false });
  };
  // vertical drag: move(dy, vy) while dragging, end(dy, vy, tapY) on release; tapY is set for a tap
  const onDrag = (node, move, end) => {
    node.addEventListener("pointerdown", (e) => {
      if (e.button) return;
      audio();
      const y0 = e.clientY;
      let last = y0, lt = e.timeStamp, vy = 0, moved = false;
      node.setPointerCapture(e.pointerId);
      node.classList.add("is-drag");
      const mv = (ev) => {
        const dt = Math.max(1, ev.timeStamp - lt);
        vy = (ev.clientY - last) / dt; last = ev.clientY; lt = ev.timeStamp;
        if (Math.abs(ev.clientY - y0) > 4) moved = true;
        if (moved) move(ev.clientY - y0, vy);
      };
      const up = (ev) => {
        node.removeEventListener("pointermove", mv); node.removeEventListener("pointerup", up); node.removeEventListener("pointercancel", up);
        node.classList.remove("is-drag");
        const r = node.getBoundingClientRect();
        end(ev.clientY - y0, ev.timeStamp - lt > 80 ? 0 : vy, moved ? null : (ev.clientY - r.top) / r.height);
      };
      node.addEventListener("pointermove", mv); node.addEventListener("pointerup", up); node.addEventListener("pointercancel", up);
    });
  };

  // ---------- one lock on one form; opened() runs once the code is right ----------
  function makeLock(form, opened) {
    const kind = form.dataset.lock;
    const T = form.dataset;
    const input = form.querySelector(".lock__input");
    const go = form.querySelector(".lock__go");
    const msg = form.querySelector(".lock__msg");
    const N = +T.len || 4;
    const text = kind === "text"; // a word password: just the glass field
    // wheels and flaps always show all digits, like a real lock; dial and keypad collect them one by one
    const free = kind === "wheels" || kind === "flip";
    const digits = free ? Array(N).fill(0) : [];
    let pos = 0; // the digit that typing sets next
    let prev = "";
    let busy = false;

    // a click on a wheel or flap makes it the one that typing and arrows change; a mouse also gets the keyboard
    const pick = (i, e) => {
      if (busy) return;
      pos = i; sync(); view.active(pos);
      if (e.pointerType === "mouse") input.focus({ preventScroll: true });
    };

    // ---------- variant: combination wheels (3D drums) ----------
    const wheels = () => {
      const ui = el("div", "lock__ui lock__wheels");
      ui.setAttribute("aria-hidden", "true");
      const items = [];
      const render = (it, p, ms = 0, ease = "cubic-bezier(.2,.9,.25,1)") => {
        it.p = p;
        it.drum.style.transition = ms && !reduced ? `transform ${ms}ms ${ease}` : "none";
        it.drum.style.transform = `rotateX(${p * 36}deg)`;
      };
      for (let i = 0; i < N; i++) {
        const w = el("div", "wheel"), drum = el("div", "wheel__drum");
        for (let d = 0; d < 10; d++) { const f = el("span", "wheel__face", String(d)); f.style.transform = `rotateX(${-d * 36}deg) translateZ(var(--r))`; drum.append(f); }
        w.append(drum); ui.append(w);
        const it = { w, drum, p: 0 };
        items.push(it);
        // an idle lock arrives slightly scrambled and settles on 0000
        render(it, reduced ? 0 : -(3 + i * 2));
        const step = () => w.offsetHeight / 2.6;
        let p0 = 0;
        w.addEventListener("pointerdown", (e) => { p0 = it.p; pick(i, e); });
        onDrag(w, (dy) => {
          const p = p0 - dy / step();
          if (Math.round(p) !== Math.round(it.p)) sound.tick();
          render(it, p);
        }, (dy, vy, tap) => {
          // a flick carries the wheel on, at most three digits
          const fling = Math.max(-3, Math.min(3, (vy * 140) / step()));
          const p = tap === null ? Math.round(p0 - dy / step() - fling) : Math.round(it.p) + (tap < 0.34 ? -1 : tap > 0.66 ? 1 : 0);
          if (tap !== null && p !== Math.round(it.p)) sound.tick(0.1);
          render(it, p, 420, "cubic-bezier(.3,1.5,.5,1)");
          put(i, mod(p), "drag");
        });
        onWheel(w, (s) => { pick(i, { pointerType: "" }); sound.tick(0.1); render(it, Math.round(it.p) + s, 220); put(i, mod(Math.round(it.p)), "drag"); });
      }
      requestAnimationFrame(() => requestAnimationFrame(() => items.forEach((it, i) => setTimeout(() => render(it, 0, 900), i * 90))));
      return {
        ui,
        set(i, d, how) {
          const it = items[i], base = Math.round(it.p);
          let delta = mod(d - base);
          if (how === "type" && !reduced) render(it, base + delta + 10, 720);
          else { if (delta > 5) delta -= 10; render(it, base + delta, 200); }
        },
        active: (i) => items.forEach((it, k) => it.w.classList.toggle("is-cur", k === i)),
      };
    };

    // ---------- variant: split-flap board ----------
    const flip = () => {
      const ui = el("div", "lock__ui lock__flips");
      ui.setAttribute("aria-hidden", "true");
      const items = [];
      const half = (cls) => el("span", `flap__${cls}`, "<b>0</b>");
      const step = (it, next, ms) => {
        const [top, bot, fold, fall] = it.parts;
        top.firstChild.textContent = next; fold.firstChild.textContent = it.cur; fall.firstChild.textContent = next;
        it.cur = next;
        const done = () => { bot.firstChild.textContent = next; fold.firstChild.textContent = next; };
        if (!ms || reduced) { done(); return Promise.resolve(); }
        sound.tick(0.05);
        const a = fold.animate([{ transform: "rotateX(0deg)" }, { transform: "rotateX(-90deg)" }], { duration: ms / 2, easing: "ease-in", fill: "forwards" });
        const b = fall.animate([{ transform: "rotateX(90deg)" }, { transform: "rotateX(0deg)" }], { duration: ms / 2, delay: ms / 2, easing: "cubic-bezier(.3,1.6,.6,1)", fill: "both" });
        return b.finished.then(() => { done(); a.cancel(); b.cancel(); }, () => {});
      };
      // flaps only fall forward, as on a real board; a long way runs faster
      const run = async (it) => {
        if (it.running) return;
        it.running = true;
        while (it.cur !== it.target) {
          const left = it.back ? mod(it.cur - it.target) : mod(it.target - it.cur);
          await step(it, mod(it.cur + (it.back ? -1 : 1)), left > 2 ? 70 : 190);
        }
        it.running = false;
      };
      for (let i = 0; i < N; i++) {
        const c = el("div", "flap");
        const parts = ["top", "bot", "fold", "fall"].map(half);
        c.append(...parts); ui.append(c);
        const it = { c, parts, cur: 0, target: 0, back: false };
        items.push(it);
        c.addEventListener("pointerdown", (e) => pick(i, e));
        // flaps fall forward when pulled down or tapped on the top half, back the other way
        const nudge = (s) => { it.back = s < 0; it.target = mod(it.target + s); run(it); put(i, it.target, "drag"); };
        let done = 0;
        onDrag(c, (dy) => {
          const n = Math.trunc(dy / 26);
          while (done !== n) { const s = n > done ? 1 : -1; done += s; nudge(s); }
        }, (dy, vy, tap) => { done = 0; if (tap !== null) nudge(tap < 0.5 ? 1 : -1); });
        onWheel(c, (s) => { pick(i, { pointerType: "" }); nudge(s); });
      }
      return {
        ui,
        set(i, d, how) {
          const it = items[i];
          it.back = how !== "type" && mod(d - it.target) > 5;
          // retyping the same digit still runs the board once round, so every key press shows
          if (how === "type" && d === it.target && !it.running && !reduced) { it.target = mod(d - 1); run(it).then(() => { it.target = d; run(it); }); return; }
          it.target = d; run(it);
        },
        active: (i) => items.forEach((it, k) => it.c.classList.toggle("is-cur", k === i)),
      };
    };

    // ---------- slots for the collected digits (dial and keypad) ----------
    const slots = (dots) => {
      const box = el("div", `lock__slots${dots ? " lock__slots--dots" : ""}`);
      const s = [];
      for (let i = 0; i < N; i++) { const x = el("span", "slot"); box.append(x); s.push(x); }
      return {
        box,
        set(i, d) { s[i].textContent = dots ? "" : d; s[i].classList.remove("is-on"); void s[i].offsetWidth; s[i].classList.add("is-on"); },
        clear(i) { s[i].textContent = ""; s[i].classList.remove("is-on"); },
        active: (i) => s.forEach((x, k) => x.classList.toggle("is-cur", k === i)),
      };
    };

    // ---------- variant: safe dial ----------
    const dial = () => {
      const ui = el("div", "lock__ui lock__dial");
      const face = el("div", "dial");
      const disc = el("div", "dial__disc");
      disc.setAttribute("aria-hidden", "true");
      for (let d = 0; d < 10; d++) { const n = el("span", "dial__num", `<b>${d}</b>`); n.style.transform = `rotate(${d * 36}deg)`; disc.append(n); }
      face.append(el("i", "dial__mark"), disc, go);
      const sl = slots(false);
      ui.append(face, sl.box);
      let a = 0; // disc angle, degrees clockwise; the digit under the mark is mod(round(-a / 36))
      const render = (to, ms = 0) => {
        a = to;
        disc.style.transition = ms && !reduced ? `transform ${ms}ms cubic-bezier(.25,.8,.25,1)` : "none";
        disc.style.transform = `rotate(${a}deg)`;
      };
      const under = () => mod(Math.round(-a / 36));
      const angle = (e) => { const r = face.getBoundingClientRect(); return (Math.atan2(e.clientX - r.left - r.width / 2, r.top + r.height / 2 - e.clientY) * 180) / Math.PI; };
      // like a real safe, digits are dialled turning right, then left, and so on
      const spinTo = (d, dir) => {
        const delta = mod(dir > 0 ? -d * 36 - a : a + d * 36, 360) || 360;
        render(a + dir * delta, 260 + delta * 1.3);
        return 260 + delta * 1.3;
      };
      face.addEventListener("pointerdown", (e) => {
        if (e.button || busy || e.target.closest(".lock__go")) return;
        audio();
        face.setPointerCapture(e.pointerId);
        const r = face.getBoundingClientRect();
        const x0 = e.clientX, y0 = e.clientY;
        let g = angle(e), moved = false;
        const mv = (ev) => {
          if (Math.hypot(ev.clientX - x0, ev.clientY - y0) > 5) moved = true;
          const now = angle(ev), was = under();
          render(a + mod(now - g + 180, 360) - 180);
          g = now;
          if (under() !== was) sound.tick();
        };
        const up = (ev) => {
          face.removeEventListener("pointermove", mv); face.removeEventListener("pointerup", up); face.removeEventListener("pointercancel", up);
          if (ev.type === "pointercancel") return;
          if (moved) { render(Math.round(a / 36) * 36, 260); commit(under()); return; }
          // a tap on a number turns the dial to it
          if (Math.hypot(ev.clientX - r.left - r.width / 2, ev.clientY - r.top - r.height / 2) < r.width * 0.19) return;
          const d = mod(Math.round((angle(ev) - a) / 36));
          spinTo(d, pos % 2 ? -1 : 1);
          commit(d);
        };
        face.addEventListener("pointermove", mv); face.addEventListener("pointerup", up); face.addEventListener("pointercancel", up);
      });
      let idle = 0;
      onWheel(face, (s) => { if (busy) return; sound.tick(0.1); render(Math.round(a / 36) * 36 - s * 36, 160); clearTimeout(idle); idle = setTimeout(() => commit(under()), 650); });
      return {
        ui,
        set(i, d, how) {
          const ms = how === "type" ? spinTo(d, i % 2 ? -1 : 1) : 0;
          setTimeout(() => sl.set(i, d), reduced ? 0 : Math.min(ms, 500));
        },
        clear: sl.clear,
        active: sl.active,
      };
    };

    // ---------- variant: keypad with a bolt ----------
    const keypad = () => {
      const ui = el("div", "lock__ui lock__keypad");
      const top = el("div", "lock__screen");
      const sl = slots(true);
      const bolt = el("span", "bolt", "<i></i>");
      bolt.setAttribute("aria-hidden", "true");
      top.append(sl.box, bolt);
      const grid = el("div", "keys");
      const keys = {};
      ["1", "2", "3", "4", "5", "6", "7", "8", "9", "del", "0", "go"].forEach((k) => {
        if (k === "go") { grid.append(go); return; }
        const b = el("button", `key${k === "del" ? " key--del" : ""}`, k === "del" ? '<svg viewBox="0 0 24 24"><path d="M9 6h10a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H9l-6-6z"/><path d="m12 10 4 4m0-4-4 4"/></svg>' : k);
        b.type = "button"; b.tabIndex = -1; b.setAttribute("aria-hidden", "true");
        b.addEventListener("pointerdown", (e) => e.preventDefault()); // keep focus where it is, no soft keyboard
        b.addEventListener("click", () => { audio(); if (busy) return; if (k === "del") back(); else commit(+k); });
        keys[k] = b; grid.append(b);
      });
      ui.append(top, grid);
      const press = (k) => { const b = keys[k]; if (!b) return; sound.tick(0.12); b.classList.remove("is-down"); void b.offsetWidth; b.classList.add("is-down"); };
      return {
        ui,
        set(i, d) { press(String(d)); sl.set(i, d); },
        clear(i) { sl.clear(i); },
        del: () => press("del"),
        active: sl.active,
      };
    };

    const view = text ? null : { wheels, dial, keypad, flip }[kind]();
    if (view) {
      form.querySelector(".lock__body").prepend(view.ui);
      form.classList.add("is-live");
    }
    form.noValidate = true; // the field may hold fewer digits than the wheels show; send() checks the code
    input.removeAttribute("required");

    // ---------- state ----------
    const sync = () => { input.value = digits.slice(0, pos).join(""); prev = input.value; };
    const put = (i, d, how) => {
      digits[i] = d;
      if (how !== "drag") view.set(i, d, how);
      if (i < pos && how !== "type") sync();
      hush();
    };
    // a digit from the dial or keypad goes to the next free slot
    const commit = (d) => {
      if (busy || pos >= N) return;
      digits[pos] = d; view.set(pos, d, "push");
      pos++; sync(); view.active(pos); hush();
    };
    const back = () => {
      if (busy || !pos) return;
      pos--; digits.length = pos; view.clear(pos); view.del?.(); sync(); view.active(pos);
    };
    const hush = () => { if (!busy) { msg.textContent = ""; form.classList.remove("is-error"); } };

    input.addEventListener("input", () => {
      if (!view) { hush(); return; }
      const s = input.value.replace(/\D/g, "").slice(0, N);
      input.value = s;
      if (busy) { input.value = prev; return; }
      audio();
      for (let i = 0; i < s.length; i++) if (s[i] !== prev[i]) put(i, +s[i], "type");
      if (!free) for (let i = s.length; i < digits.length; i++) view.clear(i);
      if (!free) { if (s.length < prev.length) view.del?.(); digits.length = s.length; }
      pos = s.length; prev = s; view.active(pos); hush();
    });
    input.addEventListener("keydown", (e) => {
      if (!view) return;
      // on a full lock a new digit starts over from the first wheel
      if (free && /^\d$/.test(e.key) && input.value.length >= N && input.selectionStart === input.selectionEnd) { input.value = ""; prev = ""; pos = 0; }
      if (!free || busy) return;
      const cur = Math.min(pos, N - 1);
      if (e.key === "ArrowUp" || e.key === "ArrowDown") {
        e.preventDefault(); audio(); sound.tick(0.1);
        put(cur, mod(digits[cur] + (e.key === "ArrowUp" ? 1 : -1)), "step");
      } else if (e.key === "ArrowLeft" || e.key === "ArrowRight") {
        e.preventDefault();
        pos = Math.max(0, Math.min(N - 1, cur + (e.key === "ArrowRight" ? 1 : -1))); sync(); view.active(pos);
      }
    });
    input.addEventListener("focus", () => { form.classList.add("is-typing"); view?.active(pos); });
    input.addEventListener("blur", () => form.classList.remove("is-typing"));

    // ---------- submit ----------
    const fail = (text, hard) => {
      busy = false; form.removeAttribute("aria-busy");
      msg.textContent = text;
      form.classList.remove("is-error"); void form.offsetWidth; form.classList.add("is-error");
      if (hard) {
        sound.err();
        if (!view) input.select();
        else if (!free) setTimeout(() => { for (let i = 0; i < N; i++) view.clear(i); digits.length = 0; pos = 0; sync(); view.active(0); }, reduced ? 0 : 420);
        else { pos = 0; sync(); view.active(0); }
      }
      if (matchMedia("(pointer: fine)").matches || document.activeElement === input) input.focus({ preventScroll: true });
    };
    const code = () => (view ? digits.join("") : input.value);
    const ready = () => (view ? digits.length === N : input.value.length > 0);
    const unlock = () => {
      msg.textContent = T.open;
      sound.open();
      form.classList.add("is-open");
      opened();
    };
    const send = async () => {
      audio();
      if (busy) return;
      if (!ready()) { fail(T.short, false); return; }
      busy = true; form.setAttribute("aria-busy", "true");
      const body = new FormData(form);
      body.set("post_password", code());
      let res;
      try {
        res = await fetch(form.action, { method: "POST", body, credentials: "same-origin" });
      } catch (e) { res = null; }
      if (res && res.status === 429) { fail(T.many, true); return; }
      if (!res || !res.ok) { input.value = code(); HTMLFormElement.prototype.submit.call(form); return; } // let the browser post it
      const html = await res.text();
      // the item's own page still shows its lock when the code was wrong
      if (html.includes("ilu-page--locked")) { await wait(reduced ? 0 : 260); fail(T.wrong, true); return; }
      unlock();
    };
    form.addEventListener("submit", (e) => { e.preventDefault(); send(); });
    go.addEventListener("pointerdown", () => audio());


    view?.active(free ? -1 : 0);
    if (matchMedia("(pointer: fine)").matches) input.focus({ preventScroll: true });
  }

  // ---------- the item's own page: the lock dissolves, then the page reloads open ----------
  const own = document.querySelector(".ilu-page--locked form[data-lock]");
  if (own) {
    makeLock(own, async () => {
      await wait(reduced ? 150 : 800);
      own.closest(".ilu-page").classList.add("is-leaving");
      await wait(reduced ? 250 : 550);
      location.reload();
    });
  }

  // ---------- links to protected items open their lock in place (inc/lock.php prints the forms) ----------
  const store = document.getElementById("lock-forms");
  if (!store || store.dataset.mode === "page") return;
  const mode = store.dataset.mode;
  const key = (u) => { const x = new URL(u, location.href); return x.origin + x.pathname.replace(/\/?$/, "/"); };
  const forms = new Map([...store.querySelectorAll("template[data-lock-url]")].map((t) => [key(t.dataset.lockUrl), t]));
  const formFor = (a) => forms.get(key(a.href)).content.firstElementChild.cloneNode(true);
  const cardOf = (a) => a.closest(".post-card, .work, article, li") || a;
  const PAD = '<svg viewBox="0 0 48 48" aria-hidden="true"><path d="M15 22v-6a9 9 0 0 1 18 0v6" fill="none" stroke="currentColor" stroke-width="3.4" stroke-linecap="round"/><rect x="9" y="21" width="30" height="22" rx="7" fill="currentColor"/></svg>';
  const X = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
  const closer = () => { const b = el("button", "lockpop__x", X); b.type = "button"; b.setAttribute("aria-label", store.dataset.close); return b; };

  // locked cards: a frosted cover with a padlock instead of the picture
  document.querySelectorAll("a[href]").forEach((a) => {
    if (!forms.has(key(a.href))) return;
    a.setAttribute("aria-haspopup", "dialog");
    const card = cardOf(a);
    if (card === a || card.classList.contains("is-locked")) return;
    card.classList.add("is-locked");
    card.querySelector("figure")?.append(el("span", "lockbadge", PAD));
  });

  // after the code: a glow spreads from the padlock over the screen, then the browser goes to the item
  const leave = async (url, from, host) => {
    try { sessionStorage.setItem("ilu-lock-used", "1"); } catch (e) { /* private mode: back shows the old list */ }
    await wait(reduced ? 150 : 650);
    const r = from.getBoundingClientRect(), f = el("div", "lockflash");
    f.style.setProperty("--x", `${r.left + r.width / 2}px`);
    f.style.setProperty("--y", `${r.top + r.height / 2}px`);
    host.append(f);
    await wait(reduced ? 200 : 620);
    location.href = url;
  };
  // back from an item opened here: the browser shows its cached copy, where the item is still locked
  addEventListener("pageshow", (e) => {
    if (!e.persisted && performance.getEntriesByType("navigation")[0]?.type !== "back_forward") return;
    try {
      if (!sessionStorage.getItem("ilu-lock-used")) return;
      sessionStorage.removeItem("ilu-lock-used");
    } catch (err) { return; }
    location.reload();
  });

  // a plate in the middle of the screen; with flip the clicked card flies there and turns over
  const pop = (a, card, flipIt) => {
    const form = formFor(a);
    const dlg = el("dialog", `lockpop${flipIt ? " lockpop--flip" : ""}`);
    const stage = el("div", "lockpop__stage"), back = el("div", "lockpop__back"), x = closer();
    back.append(form, x);
    stage.append(back);
    dlg.append(stage);
    dlg.setAttribute("aria-label", form.querySelector(".lock__title").textContent);
    const r0 = card.getBoundingClientRect();
    let face = null;
    if (flipIt) {
      face = card.cloneNode(true);
      face.removeAttribute("data-r");
      face.querySelectorAll("[data-r]").forEach((n) => n.removeAttribute("data-r"));
      face.classList.add("lockpop__card");
      Object.assign(face.style, { width: `${r0.width}px`, height: `${r0.height}px` });
      const front = el("div", "lockpop__front");
      front.append(face);
      stage.prepend(front);
    }
    document.body.append(dlg);
    dlg.showModal();
    document.documentElement.classList.add("has-modal");
    let done = false, closing = false;
    makeLock(form, () => { done = true; leave(a.href, form.querySelector(".lock__go"), dlg); });

    const r1 = stage.getBoundingClientRect();
    let frames;
    if (flipIt) {
      const sx = r0.width / r1.width, sy = r0.height / r1.height;
      const dx = r0.left + r0.width / 2 - (r1.left + r1.width / 2), dy = r0.top + r0.height / 2 - (r1.top + r1.height / 2);
      face.style.transform = `scale(${1 / sx}, ${1 / sy})`;
      frames = [
        { transform: `translate(${dx}px, ${dy}px) scale(${sx}, ${sy}) rotateY(0deg)` },
        { transform: `translate(${dx * 0.35}px, ${dy * 0.35 - 40}px) scale(${((sx + 1) / 2) * 1.06}, ${((sy + 1) / 2) * 1.06}) rotateY(100deg)`, offset: 0.55 },
        { transform: "translate(0px, 0px) scale(1, 1) rotateY(180deg)" },
      ];
      card.style.visibility = "hidden";
    } else {
      frames = reduced ? [{ opacity: 0 }, { opacity: 1 }] : [{ opacity: 0, transform: "translateY(28px) scale(.94)", filter: "blur(10px)" }, { opacity: 1, transform: "none", filter: "blur(0)" }];
    }
    const time = flipIt ? 860 : 480;
    stage.animate(frames, { duration: reduced ? 200 : time, easing: "cubic-bezier(.3,.75,.2,1)" });

    const close = async () => {
      if (done || closing) return;
      closing = true;
      dlg.classList.add("is-closing");
      await stage.animate(frames, { duration: reduced ? 150 : time * 0.75, easing: "cubic-bezier(.5,0,.3,1)", direction: "reverse", fill: "forwards" }).finished.catch(() => {});
      card.style.visibility = "";
      dlg.close();
      dlg.remove();
      if (!document.querySelector("dialog[open]")) document.documentElement.classList.remove("has-modal");
      a.focus({ preventScroll: true });
    };
    dlg.addEventListener("cancel", (e) => { e.preventDefault(); close(); });
    dlg.addEventListener("click", (e) => { if (e.target === dlg) close(); });
    x.addEventListener("click", close);
  };

  // the lock covers the card itself; a card too small for it gets the plate instead
  const inline = (a, card) => {
    if (card === a) return false;
    const form = formFor(a);
    const box = el("div", "lockcard"), x = closer();
    box.append(form, x);
    card.classList.add("has-lockcard");
    card.append(box);
    let done = false, closing = false;
    makeLock(form, async () => {
      done = true;
      await wait(reduced ? 100 : 600);
      if (!reduced) box.animate([{ transform: "none", opacity: 1 }, { transform: "translateX(40%) rotateY(-24deg)", opacity: 0 }], { duration: 520, easing: "cubic-bezier(.6,0,.4,1)", fill: "forwards" });
      leave(a.href, card, document.body);
    });
    if (form.scrollWidth > box.clientWidth + 1 || form.scrollHeight > box.clientHeight + 1) {
      box.remove();
      card.classList.remove("has-lockcard");
      return false;
    }
    const frames = [{ clipPath: "inset(0 0 100% 0 round 18px)" }, { clipPath: "inset(0 0 0% 0 round 18px)" }];
    if (!reduced) box.animate(frames, { duration: 460, easing: "cubic-bezier(.3,.75,.2,1)" });
    const close = async () => {
      if (done || closing) return;
      closing = true;
      if (!reduced) await box.animate(frames, { duration: 320, easing: "cubic-bezier(.5,0,.3,1)", direction: "reverse", fill: "forwards" }).finished.catch(() => {});
      box.remove();
      card.classList.remove("has-lockcard");
      a.focus({ preventScroll: true });
    };
    x.addEventListener("click", close);
    box.addEventListener("keydown", (e) => { if (e.key === "Escape") close(); });
    return true;
  };

  // capture phase: the lock goes first, before the work popup and other link handlers of main.js
  document.addEventListener("click", (e) => {
    if (e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.target.closest(".lockpop, .lockcard")) return;
    let a = e.target.closest("a[href]");
    if (!a || !forms.has(key(a.href))) {
      const cover = e.target.closest(".work__open");
      a = cover && cover.closest(".work")?.querySelector("a[href]");
      if (!a || !forms.has(key(a.href))) return;
    }
    e.preventDefault();
    e.stopImmediatePropagation();
    audio();
    const card = cardOf(a);
    if (card.querySelector(".lockcard")) return;
    if (mode === "inline" && inline(a, card)) return;
    pop(a, card, mode === "flip" && card !== a && !reduced);
  }, true);
})();

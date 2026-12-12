// iluh.in prototype interactions. Vanilla JS, no dependencies.
(() => {
  const root = document.documentElement;
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const reduced = matchMedia("(prefers-reduced-motion: reduce)").matches;

  if (!CSS.supports("animation-timeline: view()")) root.classList.add("no-sda");

  // ---------- toast ----------
  const toastEl = $("#toast");
  let toastTimer;
  const toast = (msg, ms = 2600) => {
    toastEl.textContent = msg;
    toastEl.classList.add("is-on");
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toastEl.classList.remove("is-on"), ms);
  };

  // ---------- theme ----------
  const themeBtn = $("#themeToggle");
  const applyTheme = (t) => {
    root.dataset.theme = t;
    themeBtn.innerHTML = t === "dark" ? '<i class="ph ph-moon-stars"></i>' : '<i class="ph ph-sun"></i>';
  };
  applyTheme(root.dataset.theme);
  themeBtn.addEventListener("click", () => {
    const next = root.dataset.theme === "dark" ? "light" : "dark";
    const run = () => applyTheme(next);
    localStorage.setItem("theme", next);
    document.startViewTransition && !reduced ? document.startViewTransition(run) : run();
  });

  // ---------- mobile menu ----------
  const burger = $("#burger");
  const menu = $("#menu");
  const setMenu = (open) => {
    menu.hidden = !open;
    burger.setAttribute("aria-expanded", String(open));
    burger.innerHTML = open ? '<i class="ph ph-x"></i>' : '<i class="ph ph-list"></i>';
    document.body.style.overflow = open ? "hidden" : "";
  };
  burger.addEventListener("click", () => setMenu(menu.hidden));
  menu.addEventListener("click", (e) => e.target.closest("a") && setMenu(false));
  addEventListener("keydown", (e) => e.key === "Escape" && !menu.hidden && setMenu(false));

  // ---------- reveal + count-up ----------
  const countUp = (el) => {
    const end = Number(el.dataset.count);
    const suffix = el.dataset.suffix || "";
    if (reduced) return;
    const t0 = performance.now();
    const step = (t) => {
      const p = Math.min(1, (t - t0) / 1400);
      el.textContent = Math.round(end * (1 - Math.pow(1 - p, 4))) + (p === 1 ? suffix : "");
      if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  };
  const revealIO = new IntersectionObserver((entries) => {
    for (const e of entries) {
      if (!e.isIntersecting) continue;
      e.target.classList.add("is-in");
      const num = $("[data-count]", e.target);
      if (num) countUp(num);
      revealIO.unobserve(e.target);
    }
  }, { rootMargin: "0px 0px -10% 0px" });
  $$(".reveal").forEach((el, i) => {
    el.style.transitionDelay = `${(i % 4) * 70}ms`;
    revealIO.observe(el);
  });

  // ---------- active nav link ----------
  const links = $$(".nav__links a");
  const navIO = new IntersectionObserver((entries) => {
    for (const e of entries) {
      if (!e.isIntersecting) continue;
      links.forEach((a) => a.classList.toggle("is-active", a.hash === `#${e.target.id}`));
    }
  }, { rootMargin: "-45% 0px -50% 0px" });
  ["path", "services", "works", "thoughts", "contact"].forEach((id) => navIO.observe(document.getElementById(id)));

  // ---------- spotlight on tiles ----------
  $$(".spot").forEach((el) => {
    el.addEventListener("pointermove", (e) => {
      const r = el.getBoundingClientRect();
      el.style.setProperty("--x", `${e.clientX - r.left}px`);
      el.style.setProperty("--y", `${e.clientY - r.top}px`);
    });
  });

  // ---------- thoughts: auto-loading list ----------
  const U = "https://iluh.in/wp-content/uploads/";
  const POSTS = [
    ["25.10.26", "Куда ушли мои мысли", "Мысли", "pxl_20260926_143445015-449x286.jpeg", "kuda-ushli-moi-mysli"],
    ["03.08.26", "Свобода вместо расписания", "Мысли", "20260613_172845798-449x286.jpeg", "svoboda-vmesto-raspisaniya"],
    ["28.07.26", "Всему своё время", "Мысли", "20260611_121700070-449x286.jpeg", "vsemu-svoyo-vremya"],
    ["12.07.26", "Недрагоценные камни", "Мысли", "20260711_142728_972.webp", "nedragotsennye-kamni"],
    ["08.07.26", "Игра «Морской бой»", "Прочее", "7ec5533d6de97603a7be648137102203.png", "igra-morskoy-boy"],
    ["07.07.26", "Microsoft Edge 150", "Софт", "microsoft-edge.jpg", "microsoft-edge"],
    ["28.06.26", "Время, возраст и цена решений", "Мысли", "20260706_175015_964.webp", "vremya-vozrast-i-tsena-resheniy"],
    ["01.06.26", "Игра «Гексагон»", "Прочее", "hexagon.png", "hexagon"],
  ];
  const BATCH = 4;
  const list = $("#posts");
  const loader = $("#loader");
  const allBtn = $("#postsAll");
  let shown = 0;
  let busy = false;

  const renderBatch = () => {
    const html = POSTS.slice(shown, shown + BATCH).map(([date, title, tag, img, slug], i) => `
      <li class="post" style="--i:${i}">
        <a href="/${slug}/" data-img="${U + img}">
          <img class="post__thumb" src="${U + img}" alt="" loading="lazy">
          <span class="post__date">${date}</span>
          <span class="post__title">${title}</span>
          <span class="post__tag">#${tag}</span>
        </a>
      </li>`).join("");
    list.insertAdjacentHTML("beforeend", html);
    shown += BATCH;
  };

  renderBatch();
  // shortcut: the delay fakes network latency to show the skeleton; the theme fetches the next page instead
  const loadIO = new IntersectionObserver(([e]) => {
    if (!e.isIntersecting || busy) return;
    if (shown >= POSTS.length) {
      loadIO.disconnect();
      loader.classList.remove("is-on");
      allBtn.hidden = false;
      return;
    }
    busy = true;
    loader.classList.add("is-on");
    setTimeout(() => {
      renderBatch();
      busy = false;
      loader.classList.remove("is-on");
      if (shown >= POSTS.length) { loadIO.disconnect(); allBtn.hidden = false; }
    }, 900);
  }, { rootMargin: "0px 0px 200px 0px" });
  const sentinel = document.createElement("div");
  list.after(sentinel);
  loadIO.observe(sentinel);

  // ---------- hover preview that follows the cursor ----------
  const preview = $("#preview");
  if (matchMedia("(hover: hover)").matches) {
    let raf = 0;
    list.addEventListener("pointerover", (e) => {
      const a = e.target.closest("a[data-img]");
      if (!a) return;
      if (preview.src !== a.dataset.img) preview.src = a.dataset.img;
      preview.classList.add("is-on");
    });
    list.addEventListener("pointerleave", () => preview.classList.remove("is-on"));
    list.addEventListener("pointermove", (e) => {
      cancelAnimationFrame(raf);
      raf = requestAnimationFrame(() => {
        preview.style.setProperty("--px", `${e.clientX + 24}px`);
        preview.style.setProperty("--py", `${e.clientY - 90}px`);
      });
    });
  }

  // ---------- copy e-mail ----------
  $("#copyMail").addEventListener("click", async (e) => {
    const mail = e.currentTarget.dataset.mail;
    try {
      await navigator.clipboard.writeText(mail);
      toast("Адрес скопирован");
    } catch {
      location.href = `mailto:${mail}`;
    }
  });

  // ---------- form ----------
  const form = $("#form");
  const err = $("#formError");
  form.addEventListener("submit", (e) => {
    e.preventDefault();
    const empty = $$("input, textarea", form).filter((f) => !f.value.trim());
    $$("input, textarea", form).forEach((f) => f.setAttribute("aria-invalid", String(empty.includes(f))));
    if (empty.length) {
      err.textContent = "Заполните, пожалуйста, все поля.";
      empty[0].focus();
      return;
    }
    err.textContent = "";
    toast("В прототипе форма не отправляется. На сайте письмо уйдёт на web@iluh.in.", 3600);
  });

  // ---------- slow navigation hint ----------
  addEventListener("click", (e) => {
    const a = e.target.closest("a[href]");
    if (!a || a.hash || a.target || e.metaKey || e.ctrlKey || a.origin !== location.origin) return;
    setTimeout(() => toast("Открываю страницу, ещё секунду…", 8000), 600);
  });
})();

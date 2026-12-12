// DOM layer of direction B: menu, reveals, chapter rail, links into the 3D world.
(() => {
  const $ = (s) => document.querySelector(s);
  const $$ = (s) => [...document.querySelectorAll(s)];

  // mobile menu
  const burger = $("#burger"), menu = $("#menu");
  const setMenu = (open) => { burger.setAttribute("aria-expanded", open); menu.hidden = !open; };
  burger.addEventListener("click", () => setMenu(menu.hidden));
  menu.addEventListener("click", (e) => e.target.closest("a") && setMenu(false));

  // blur-rise reveals
  const io = new IntersectionObserver((es) => es.forEach((e) => e.isIntersecting && (e.target.classList.add("is-in"), io.unobserve(e.target))), { rootMargin: "0px 0px -10% 0px" });
  $$("[data-reveal]").forEach((el, i) => { el.style.transitionDelay = `${(i % 6) * 60}ms`; io.observe(el); });

  // scramble the mono coordinate once the scene is ready
  const scramble = (el) => {
    const text = el.textContent, chars = "0123456789°/NABCDEFX";
    let f = 0;
    const id = setInterval(() => {
      el.textContent = [...text].map((c, i) => (c === " " || i < f / 2 ? c : chars[(Math.random() * chars.length) | 0])).join("");
      if (++f > text.length * 2) { clearInterval(id); el.textContent = text; }
    }, 28);
  };
  document.addEventListener("world:ready", () => $$("[data-scramble]").forEach(scramble), { once: true });

  // rail mirrors the camera chapter
  const rail = $$(".rail a");
  document.addEventListener("world:chapter", (e) => {
    const ch = e.detail === 4 ? 3 : e.detail;
    rail.forEach((a) => a.classList.toggle("is-on", +a.dataset.ch === ch));
  });

  // craft items light their marker on the monolith
  $$("#craftList li").forEach((li) => li.addEventListener("pointerenter", () => {
    $$("#craftList li").forEach((x) => x.classList.toggle("is-on", x === li));
    document.dispatchEvent(new CustomEvent("world:svc", { detail: +li.dataset.svc }));
  }));

  // work links light their pane in the gallery
  $$("[data-work]").forEach((a) => {
    a.addEventListener("pointerenter", () => document.dispatchEvent(new CustomEvent("world:work", { detail: +a.dataset.work })));
    a.addEventListener("pointerleave", () => document.dispatchEvent(new CustomEvent("world:work", { detail: -1 })));
  });

  // copy e-mail
  const toast = (t) => { const el = $("#toast"); el.textContent = t; el.classList.add("is-on"); setTimeout(() => el.classList.remove("is-on"), 2200); };
  $("#copyMail").addEventListener("click", (e) => {
    const mail = e.currentTarget.dataset.mail;
    navigator.clipboard.writeText(mail).then(() => toast("Почта скопирована"), () => (location.href = `mailto:${mail}`));
  });
})();

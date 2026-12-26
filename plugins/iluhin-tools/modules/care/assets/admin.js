/*!
 * Module "Защита и SEO": "tick all", busy buttons, a confirmation before clearing a list.
 * Copyright (c) 2026 Ilya Anisimov (https://iluh.in). All rights reserved.
 */
(() => {
  document.querySelectorAll("[data-icr-all]").forEach((all) => all.addEventListener("change", () => {
    all.form.querySelectorAll('[name="ids[]"]').forEach((box) => { box.checked = all.checked; });
  }));

  // A check takes a while: the button says so and cannot be pressed twice.
  document.querySelectorAll(".icr-do").forEach((form) => form.addEventListener("submit", (e) => {
    const sure = form.querySelector("[data-icr-sure]");
    if (sure && !confirm(sure.dataset.icrSure)) {
      e.preventDefault();
      return;
    }
    const btn = form.querySelector("button");
    btn.disabled = true;
    btn.textContent = "Подождите…";
  }));

  // A removed page has no new address.
  const code = document.getElementById("icr-code");
  if (code) {
    const to = document.getElementById("icr-to");
    const show = () => { to.disabled = code.value === "410"; to.required = !to.disabled; };
    code.addEventListener("change", show);
    show();
  }
})();

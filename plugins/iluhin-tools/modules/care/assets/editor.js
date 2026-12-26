/*! "Вид в поиске" in the editor: live preview and letter counts. Copyright (c) 2026 Ilya Anisimov (https://iluh.in). All rights reserved. */
(() => {
  document.querySelectorAll(".icr-look").forEach((box) => {
    const pairs = [["#icr-snippet-title", ".icr-look__card b"], ["#icr-snippet-desc", ".icr-look__card span"]];
    pairs.forEach(([field, place]) => {
      const input = box.querySelector(field);
      const text = box.querySelector(place);
      const count = input.closest("p").querySelector("[data-icr-count]");
      const show = () => {
        const length = input.value.trim().length;
        const fit = Number(count.dataset.icrCount);
        text.textContent = input.value.trim() || text.dataset.icrAuto;
        count.textContent = length ? `${length} из ${fit}${length > fit ? ", длинно" : ""}` : "";
        count.classList.toggle("is-long", length > fit);
      };
      input.addEventListener("input", show);
      show();
    });
  });
})();

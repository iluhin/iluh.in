/*!
 * ILUHIN TOOLS "Почта" screen: the usual port follows the encryption, the test letter.
 * Copyright (c) 2026 Ilya Anisimov (https://iluh.in). All rights reserved.
 */
(() => {
  const cfg = window.ILM || {};
  const port = document.getElementById("ilm-port");
  const usual = ["465", "587", "25"];
  document.querySelectorAll('input[data-port]').forEach((radio) => radio.addEventListener("change", () => {
    if (port && (port.value === "" || usual.includes(port.value))) port.value = radio.dataset.port; // a custom port stays
  }));

  const send = document.getElementById("ilm-send");
  const out = document.getElementById("ilm-result");
  if (!send || !out) return;
  send.addEventListener("click", async () => {
    const body = new FormData();
    body.append("action", "iluhin_mail_test");
    body.append("nonce", cfg.nonce);
    body.append("to", document.getElementById("ilm-to").value);
    send.disabled = true;
    out.className = "ilm-result";
    out.textContent = "Отправляю…";
    try {
      const res = await fetch(cfg.ajax, { method: "POST", body, credentials: "same-origin" });
      const json = await res.json().catch(() => ({ success: false, data: { message: `Ошибка сервера (${res.status})` } }));
      out.textContent = json.data?.message || "Не получилось.";
      out.classList.add(json.success ? "is-ok" : "is-bad");
    } catch (e) {
      out.textContent = "Нет связи с сайтом.";
      out.classList.add("is-bad");
    }
    send.disabled = false;
  });
})();

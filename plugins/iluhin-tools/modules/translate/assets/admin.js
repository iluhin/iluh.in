/*!
 * Iluhin Translate admin.
 * Copyright (c) 2026 Ilya Anisimov (https://iluh.in). All rights reserved.
 */
(() => {
  const cfg = window.ILT || {};
  const $ = (s) => document.querySelector(s);

  const call = async (action, data = {}) => {
    const body = new FormData();
    body.append("action", action);
    body.append("nonce", cfg.nonce);
    Object.entries(data).forEach(([k, v]) => body.append(k, v));
    const res = await fetch(cfg.ajax, { method: "POST", body, credentials: "same-origin" });
    const json = await res.json().catch(() => ({ success: false, data: { message: `Ошибка сервера (${res.status})` } }));
    if (!json.success) throw new Error(json.data?.message || "Не получилось.");
    return json.data || {};
  };

  const log = (text, bad = false) => {
    const li = document.createElement("li");
    li.textContent = text;
    if (bad) li.className = "is-bad";
    $("#ilt-log").append(li);
    li.scrollIntoView({ block: "nearest" });
  };

  const all = $("#ilt-all");
  if (all) all.addEventListener("click", async () => {
    all.disabled = true;
    $("#ilt-log").textContent = "";
    const box = $(".ilt-progress"), bar = $("#ilt-bar");
    box.hidden = false;
    try {
      const plan = await call("ilt_plan");
      const posts = plan.posts || [];
      let pending = plan.pending || 0;
      const total = posts.length + Math.ceil(pending / 60);
      let step = 0;
      const tick = () => bar.style.setProperty("--p", total ? ++step / total : 1);
      log(`Страниц и записей к переводу: ${posts.length}, текстов сайта: ${pending}.`);
      for (const p of posts) {
        try { await call("ilt_post", { id: p.id }); log(`Готово: ${p.title}`); }
        catch (e) { log(`${p.title}: ${e.message}`, true); }
        tick();
      }
      let guard = 100;
      while (pending > 0 && guard-- > 0) {
        const r = await call("ilt_texts");
        pending = r.pending || 0;
        $("#ilt-pending").textContent = pending;
        log(`Тексты сайта: осталось ${pending}.`);
        tick();
      }
      bar.style.setProperty("--p", 1);
      log("Всё переведено.");
    } catch (e) {
      log(e.message, true);
    } finally {
      all.disabled = false;
    }
  });

  const test = $("#ilt-test");
  if (test) test.addEventListener("click", async () => {
    test.disabled = true;
    $("#ilt-log").textContent = "";
    log("Проверяю…");
    try { log((await call("ilt_test")).message); } catch (e) { log(e.message, true); }
    test.disabled = false;
  });

  const filter = $("#ilt-filter");
  if (filter) filter.addEventListener("input", () => {
    const q = filter.value.trim().toLowerCase();
    document.querySelectorAll(".ilt-texts tbody tr").forEach((tr) => {
      const text = tr.cells[0].textContent.toLowerCase() + " " + tr.querySelector("textarea").value.toLowerCase();
      tr.hidden = q !== "" && !text.includes(q);
    });
  });
})();

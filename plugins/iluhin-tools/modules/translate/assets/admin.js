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
    if (!json.success) throw Object.assign(new Error(json.data?.message || "Не получилось."), { service: json.data?.service !== false, quota: !!json.data?.quota });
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
      // three service errors in a row mostly mean the daily allowance is over: the server waits for the next day
      let fails = 0, errors = 0;
      const failed = async (text, e) => {
        log(text, true);
        errors++;
        if (!e.service || ++fails < 3) return false;
        const r = await call("ilt_pause", { message: e.message });
        log(`Сервис трижды подряд ответил ошибкой. Если это дневной лимит, перевод продолжится сам после ${r.until}, вкладку можно закрыть. Если причина другая (например, неверный ключ), исправьте настройки и нажмите «Перевести всё» снова.`, true);
        return true;
      };
      let stopped = false, guard = 100;
      while (pending > 0 && guard-- > 0 && !stopped) {
        try {
          const r = await call("ilt_texts");
          pending = r.pending || 0;
          fails = 0;
          $("#ilt-pending").textContent = pending;
          log(`Тексты сайта: осталось ${pending}.`);
        } catch (e) {
          stopped = await failed(`Тексты сайта: ${e.message}`, e);
          if (!e.service) break; // the same texts would fail again: go on with the pages
        }
        tick();
      }
      for (const p of posts) {
        if (stopped) break;
        try { await call("ilt_post", { id: p.id }); fails = 0; log(`Готово: ${p.title}`); }
        catch (e) {
          if (e.quota) { log(e.message); stopped = true; break; }
          stopped = await failed(`${p.title}: ${e.message}`, e);
        }
        tick();
      }
      if (!stopped) {
        bar.style.setProperty("--p", 1);
        log(errors ? "Готово, но с ошибками: их видно выше. Нажмите «Перевести всё» ещё раз позже." : "Всё переведено.");
      }
    } catch (e) {
      log(e.message, true);
    } finally {
      all.disabled = false;
    }
  });

  const stop = $("#ilt-stop");
  if (stop) stop.addEventListener("click", async () => {
    stop.disabled = true;
    try { await call("ilt_stop"); stop.closest("p").textContent = "Фоновый перевод остановлен."; } catch (e) { log(e.message, true); }
  });

  const test = $("#ilt-test");
  if (test) test.addEventListener("click", async () => {
    test.disabled = true;
    $("#ilt-log").textContent = "";
    log("Проверяю…");
    try { log((await call("ilt_test")).message); } catch (e) { log(e.message, true); }
    test.disabled = false;
  });

  // Settings: a tab per service; the chosen one is shown and becomes active on save.
  const svc = $(".ilt-svc");
  if (svc) {
    const show = () => {
      const on = svc.querySelector(".ilt-svc__tab input:checked")?.value;
      svc.querySelectorAll(".ilt-svc__panel").forEach((p) => { p.hidden = p.dataset.svc !== on; });
    };
    svc.addEventListener("change", (e) => { if (e.target.name?.endsWith("[provider]")) show(); });
    svc.addEventListener("click", (e) => {
      const pick = e.target.closest(".ilt-model");
      if (!pick) return;
      const panel = pick.closest(".ilt-svc__panel");
      panel.querySelector("input[list]").value = pick.dataset.model;
      panel.querySelectorAll(".ilt-model").forEach((b) => b.classList.toggle("is-on", b === pick));
    });
    svc.addEventListener("input", (e) => {
      if (!e.target.matches("input[list]")) return;
      e.target.closest(".ilt-svc__panel").querySelectorAll(".ilt-model").forEach((b) => b.classList.toggle("is-on", b.dataset.model === e.target.value.trim()));
    });
    svc.querySelectorAll("[data-ilt-test]").forEach((btn) => btn.addEventListener("click", async () => {
      const out = btn.nextElementSibling;
      btn.disabled = true;
      out.className = "ilt-svc__result";
      out.textContent = "Проверяю…";
      try { out.textContent = (await call("ilt_test")).message; out.classList.add("is-ok"); }
      catch (err) { out.textContent = err.message; out.classList.add("is-bad"); }
      btn.disabled = false;
    }));
  }

  // Plan: how long the chosen work takes at the chosen pace, updated as the form changes.
  const sum = $(".ilt-plan__sum");
  if (sum) {
    const plan = sum.closest(".ilt-plan");
    const word = (n, one, few, many) => {
      const t = n % 10, h = n % 100;
      return t === 1 && h !== 11 ? one : t >= 2 && t <= 4 && (h < 12 || h > 14) ? few : many;
    };
    const update = () => {
      const langs = [...plan.querySelectorAll(".ilt-lang input:checked")];
      const extra = plan.querySelector("#ilt-extra").value.split("\n").filter((l) => /^\s*[a-z]{2}/i.test(l)).length;
      const count = langs.length + extra;
      const added = langs.some((i) => i.dataset.saved === "0") || extra > 0 && sum.dataset.todo === "0";
      const todo = Number(added ? sum.dataset.total : sum.dataset.todo);
      const perDay = Number(plan.querySelector("#ilt-per-day").value) || 0;
      const perHour = Number(plan.querySelector("#ilt-per-hour").value) || 0;
      const daily = perDay || (perHour ? perHour * 24 : 0);
      let text = count ? `К переводу: ${todo} ${word(todo, "запись", "записи", "записей")} на ${count} ${word(count, "язык", "языка", "языков")}.` : "Не выбран ни один язык.";
      if (count && todo && daily) {
        const days = Math.ceil(todo / daily);
        text += ` В этом темпе примерно ${days} ${word(days, "день", "дня", "дней")}.`;
      }
      if (count && sum.dataset.cf === "1") {
        const free = Math.floor(120 / count);
        text += ` Бесплатного лимита Cloudflare хватает примерно на ${free} ${word(free, "запись", "записи", "записей")} в день на всех выбранных языках (на gpt-oss-120b; на 20b вдвое больше).`;
      }
      sum.textContent = text;
    };
    plan.addEventListener("input", update);
    plan.addEventListener("change", update);
    update();
  }

  const filter = $("#ilt-filter");
  if (filter) filter.addEventListener("input", () => {
    const q = filter.value.trim().toLowerCase();
    document.querySelectorAll(".ilt-texts tbody tr").forEach((tr) => {
      const text = tr.cells[0].textContent.toLowerCase() + " " + tr.querySelector("textarea").value.toLowerCase();
      tr.hidden = q !== "" && !text.includes(q);
    });
  });
})();

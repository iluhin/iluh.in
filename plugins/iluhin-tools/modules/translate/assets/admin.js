(() => {
  const $ = selector => document.querySelector(selector);
  const filter = $("#ilt-filter");
  if (filter) filter.addEventListener("input", () => {
    const q = filter.value.trim().toLowerCase();
    document.querySelectorAll(".ilt-texts tbody tr").forEach((tr) => {
      const text = tr.cells[0].textContent.toLowerCase() + " " + tr.querySelector("textarea").value.toLowerCase();
      tr.hidden = q !== "" && !text.includes(q);
    });
  });
})();

// Search the entire publication list. The GET form also works without JavaScript.
(() => {
  const form = document.querySelector('.ilt-search');
  if (!form) return;
  const input = form.elements.find;
  const results = document.querySelector('#ilt-results');
  let timer, pending;
  function address() {
    const url = new URL(location.href);
    url.search = new URLSearchParams(new FormData(form));
    return url;
  }
  async function search() {
    const url = address();
    const request = new AbortController();
    pending = request;
    results.setAttribute('aria-busy','true');
    try {
      const response = await fetch(url,{signal:request.signal});
      const doc = new DOMParser().parseFromString(await response.text(),'text/html');
      const next = doc.querySelector('#ilt-results');
      if (!response.ok || !next) throw Error();
      if (request.signal.aborted) return;
      results.replaceChildren(...next.childNodes);
      history.replaceState(null,'',url);
    } catch (error) {
      if (!request.signal.aborted) location.assign(url);
    } finally {
      if (pending === request) results.removeAttribute('aria-busy');
    }
  }
  input.addEventListener('input', () => {
    pending?.abort();
    clearTimeout(timer);
    form.closest('.ilt-tools').querySelectorAll('a').forEach(link => {
      const url = new URL(link.href);
      url.searchParams.set('find',input.value);
      link.href = url.href;
    });
    timer = setTimeout(search,350);
  });
})();

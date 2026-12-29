/* Draws QR codes in the browser, so that nothing leaves the site, and waits for the phone. */
(() => {
  'use strict';
  document.querySelectorAll('[data-qr]').forEach(box => {
    const qr = qrcode(0, 'M');
    qr.addData(box.dataset.qr);
    qr.make();
    box.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 16, scalable: true });
  });

  const wait = document.querySelector('[data-ilw-poll]');
  if (!wait) return;
  const stop = () => {
    wait.querySelector('.ilw-qr__state').textContent = wait.dataset.expired;
    wait.querySelector('.ilw-qr__code').hidden = true;
  };
  async function poll() {
    try {
      const reply = await (await fetch(wait.dataset.ilwPoll, { method: 'POST', credentials: 'same-origin' })).json();
      if (reply.status === 'ok') return window.location.assign(reply.url);
      if (reply.status === 'expired') return stop();
    } catch { /* A lost connection: try again. */ }
    window.setTimeout(poll, 2000);
  }
  poll();
})();

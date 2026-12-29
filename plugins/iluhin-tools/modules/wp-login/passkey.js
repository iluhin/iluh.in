/* Passkeys: the button of the login screens and "add a key" on the settings screen. */
(() => {
  'use strict';
  if (!window.PublicKeyCredential) return;
  const bytes = text => Uint8Array.from(atob(text.replace(/-/g, '+').replace(/_/g, '/')), c => c.charCodeAt(0));
  const text = buffer => btoa(String.fromCharCode(...new Uint8Array(buffer))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
  const post = async (url, data) => (await fetch(url, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams(data) })).json();
  const known = ids => ids.map(id => ({ type: 'public-key', id: bytes(id) }));

  document.querySelectorAll('[data-ilw-pk]').forEach(box => {
    const button = box.querySelector('button');
    const state = box.querySelector('[role="status"]');
    const second = box.dataset.ilwPk === 'second';
    let form = document.querySelector(second ? '#ilw-code' : '#loginform');
    if (!form) return;
    // Under the usual buttons, whatever step the page is on.
    if (!second) form.querySelector('.submit')?.after(box);
    // The big fingerprint is the button where the page shows one; the caption under it serves the keyboard.
    const disc = document.querySelector('#login .ilw-intro .ilw-disc');
    if (disc) {
      disc.after(box);
      disc.classList.add('ilw-disc--go');
      disc.onclick = () => button.click();
      button.textContent = box.dataset.touch;
      box.classList.add('ilw-pk--disc');
    }
    box.hidden = false;
    button.onclick = async () => {
      button.disabled = true;
      state.textContent = '';
      try {
        const options = await post(box.dataset.url, { do: 'options', use: box.dataset.ilwPk });
        if (!options.challenge) throw new Error('refused');
        const found = await navigator.credentials.get({ publicKey: {
          challenge: bytes(options.challenge),
          rpId: options.rpId,
          allowCredentials: known(options.allow),
          userVerification: 'required',
        } });
        const reply = JSON.stringify({
          id: found.id,
          client: text(found.response.clientDataJSON),
          data: text(found.response.authenticatorData),
          signature: text(found.response.signature),
          user: found.response.userHandle ? text(found.response.userHandle) : '',
        });
        const field = (target, name, value) => target.append(Object.assign(document.createElement('input'), { type: 'hidden', name, value }));
        if (!second) {
          const login = form;
          form = Object.assign(document.createElement('form'), { method: 'post', action: box.dataset.url, hidden: true });
          if (login.redirect_to) field(form, 'redirect_to', login.redirect_to.value);
          if (login.rememberme?.checked) field(form, 'rememberme', 'forever');
          document.body.append(form);
        }
        field(form, 'passkey', reply);
        // Not requestSubmit(): the empty password and code fields must not stop it.
        HTMLFormElement.prototype.submit.call(form);
      } catch (error) {
        // Closing the system window is not a failure.
        if (error.name !== 'NotAllowedError') state.textContent = box.dataset.error;
        button.disabled = false;
      }
    };
  });

  const add = document.querySelector('[data-ilw-pk-add]');
  add?.addEventListener('submit', async event => {
    event.preventDefault();
    const note = add.querySelector('[role="alert"]');
    const button = add.querySelector('button');
    const ask = async data => {
      const reply = await post(add.dataset.url, { _wpnonce: add.dataset.nonce, ...data });
      if (!reply.success) throw new Error(reply.data || 'Не получилось.');
      return reply.data;
    };
    button.disabled = true;
    note.hidden = true;
    try {
      const options = await ask({ action: 'iluhin_pk_options', confirm: add.elements.confirm.value });
      const made = await navigator.credentials.create({ publicKey: {
        challenge: bytes(options.challenge),
        rp: { id: options.rpId, name: options.rpName },
        user: { id: bytes(options.userId), name: options.userName, displayName: options.userName },
        pubKeyCredParams: [{ type: 'public-key', alg: -7 }, { type: 'public-key', alg: -257 }],
        excludeCredentials: known(options.exclude),
        authenticatorSelection: { residentKey: 'required', userVerification: 'required' },
      } });
      await ask({ action: 'iluhin_pk_add', name: add.elements.name.value, passkey: JSON.stringify({
        client: text(made.response.clientDataJSON),
        data: text(made.response.getAuthenticatorData()),
        key: text(made.response.getPublicKey()),
        alg: made.response.getPublicKeyAlgorithm(),
      }) });
      location.reload();
    } catch (error) {
      note.textContent = error.name === 'NotAllowedError' ? 'Добавление отменено.'
        : error.name === 'InvalidStateError' ? 'Это устройство уже добавлено.' : error.message;
      note.hidden = false;
      button.disabled = false;
    }
  });
})();

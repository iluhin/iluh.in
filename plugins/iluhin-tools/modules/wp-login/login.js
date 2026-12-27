(() => {
  'use strict';
  const panel = document.querySelector('#login');
  const intro = panel?.querySelector('.ilw-intro');
  if (!intro) return;
  // Until here the page is bare WordPress; the styles keep it hidden so it does not flash by.
  document.body.classList.add('ilw-ready');

  const mode = intro.querySelector('.ilw-mode');
  function picker(box) {
    const trigger = box.querySelector('.ilw-trigger');
    const menu = box.querySelector('.ilw-menu');
    const toggle = open => {
      menu.hidden = !open;
      trigger.setAttribute('aria-expanded', String(open));
    };
    trigger.onclick = () => toggle(menu.hidden);
    document.addEventListener('click', e => { if (!box.contains(e.target)) toggle(false); });
    box.addEventListener('focusout', e => { if (e.relatedTarget && !box.contains(e.relatedTarget)) toggle(false); });
    box.addEventListener('keydown', e => {
      if (e.key === 'Escape' && !menu.hidden) { toggle(false); trigger.focus(); }
    });
    box.hidden = false;
  }
  if (mode) picker(mode);
  const preference = 'iluhin-scheme';
  const choices = intro.querySelectorAll('[data-scheme]');
  function theme(value) {
    if (value === 'auto') value = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    document.body.classList.toggle('ilw-dark', value === 'dark');
    document.body.classList.toggle('ilw-grey', value === 'grey');
    choices.forEach(btn => btn.setAttribute('aria-pressed', String(btn.dataset.scheme === value)));
  }
  let scheme = intro.dataset.scheme || 'light';
  // Without the switch the theme from the settings is final.
  if (mode || document.body.classList.contains('ilw-interim')) try {
    scheme = localStorage.getItem(preference) || (localStorage.getItem('iluhin.login.dark') === '1' ? 'dark' : scheme);
  } catch {}
  theme(scheme);
  choices.forEach(btn => btn.onclick = () => {
    theme(btn.dataset.scheme);
    try { localStorage.setItem(preference, btn.dataset.scheme); } catch {}
  });

  // Keep the WordPress locale list, current action and redirect fields intact.
  const select = document.querySelector('#language-switcher-locales');
  if (select?.selectedOptions.length && select.form) {
    const flags = new Map([...intro.querySelectorAll('template[data-ilw-flag]')].map(t => [t.dataset.ilwFlag, t.content]));
    const box = document.createElement('div');
    box.className = 'ilw-picker ilw-lang';
    box.innerHTML = '<button type="button" class="ilw-trigger" aria-expanded="false" aria-controls="ilw-locales"></button><div class="ilw-menu" id="ilw-locales" hidden></div>';
    const trigger = box.firstChild;
    const menu = box.lastChild;
    for (const option of select.options) {
      const code = (option.value || 'en').split(/[_-]/)[0].toLowerCase();
      const item = document.createElement('button');
      item.type = 'button';
      let name = option.text;
      if (name === option.value && typeof Intl.DisplayNames === 'function') {
        try {
          const native = new Intl.DisplayNames([code], { type: 'language' }).of(code);
          name = native.charAt(0).toLocaleUpperCase(code) + native.slice(1);
        } catch { /* Keep the WordPress label for custom locales. */ }
      }
      item.textContent = name;
      if (flags.has(code)) item.prepend(flags.get(code).cloneNode(true));
      if (option.selected) {
        item.setAttribute('aria-current', 'true');
        trigger.textContent = code.toUpperCase();
        if (flags.has(code)) trigger.prepend(flags.get(code).cloneNode(true));
        trigger.setAttribute('aria-label', (select.labels[0]?.textContent.trim() || 'Language') + ' · ' + name);
      }
      item.onclick = () => {
        select.selectedIndex = option.index;
        select.form.requestSubmit();
      };
      menu.append(item);
    }
    picker(box);
    select.form.hidden = true;
    select.form.after(box);
  }

  const foot = document.createElement('div');
  foot.className = 'ilw-foot';
  panel.append(foot);
  panel.querySelectorAll('#nav,#backtoblog,.privacy-policy-page-link').forEach(item => foot.append(item));
  if (!foot.childElementCount) foot.remove();
  // Notices, form and links form the second half of the wide layout.
  const main = document.createElement('div');
  main.className = 'ilw-main';
  main.append(...[...panel.children].filter(item => item !== intro && !item.matches('h1,.wp-login-logo')));
  panel.append(main);
  const nav = foot.querySelector('#nav');
  if (nav && intro.querySelector('.ilw-tabs')) {
    // Registration and login are already linked in the top switch.
    const extra = nav.querySelector('.wp-login-register,.wp-login-log-in');
    if (extra) {
      const separator = extra.nextSibling;
      if (separator?.nodeType === Node.TEXT_NODE && /^[\s|·]*$/.test(separator.textContent)) separator.remove();
      extra.remove();
    }
  }

  // The second step: six boxes drawn over the real field, so paste and the phone's code suggestion keep working.
  const codeForm = panel.querySelector('#ilw-code');
  const otp = codeForm?.querySelector('#ilw-otp');
  if (otp) {
    const box = document.createElement('div');
    const cells = Array.from({ length: 6 }, () => document.createElement('i'));
    const swap = document.createElement('button');
    let timer = 0;
    box.className = 'ilw-otp';
    otp.before(box);
    box.append(otp, ...cells);
    cells.forEach(cell => cell.setAttribute('aria-hidden', 'true'));
    swap.type = 'button';
    swap.className = 'ilw-swap';
    codeForm.querySelector('.submit').after(swap);
    const draw = () => {
      const active = document.activeElement === otp ? Math.min(otp.value.length, 5) : -1;
      cells.forEach((cell, i) => {
        cell.textContent = otp.value[i] || '–';
        cell.classList.toggle('is-set', i < otp.value.length);
        cell.classList.toggle('is-on', i === active);
      });
    };
    const digits = on => {
      clearTimeout(timer);
      box.classList.toggle('is-digits', on);
      otp.value = '';
      otp.inputMode = on ? 'numeric' : 'text';
      swap.textContent = on ? codeForm.dataset.backup : codeForm.dataset.app;
      draw();
    };
    otp.addEventListener('input', () => {
      clearTimeout(timer);
      if (!box.classList.contains('is-digits')) return;
      // A pasted "123 456" is six digits too.
      otp.value = otp.value.replace(/\D/g, '').slice(0, 6);
      draw();
      if (otp.value.length === 6) timer = setTimeout(() => codeForm.requestSubmit(), 250);
    });
    // The boxes show no caret, so typing always goes on at the end.
    const toEnd = () => { if (box.classList.contains('is-digits')) otp.setSelectionRange(otp.value.length, otp.value.length); };
    ['focus', 'blur', 'click', 'keyup'].forEach(type => otp.addEventListener(type, () => { toEnd(); draw(); }));
    swap.onclick = () => { digits(!box.classList.contains('is-digits')); otp.focus(); };
    codeForm.addEventListener('submit', event => {
      clearTimeout(timer);
      // Enter and the timer must not send the same code twice: the second copy would be refused.
      if (panel.classList.contains('ilw-sending')) return event.preventDefault();
      panel.classList.add('ilw-sending');
    });
    window.addEventListener('pageshow', () => panel.classList.remove('ilw-sending'));
    digits(true);
    return;
  }

  const form = panel.querySelector('#loginform,#registerform,#lostpasswordform');
  const first = form?.querySelector('#user_login');
  const submit = form?.querySelector('#wp-submit');
  if (!first || !submit) return;
  const second = form.querySelector('#user_pass,#user_email');
  const row = first.closest('p');
  const other = second?.closest('.user-pass-wrap,p');
  const controls = submit.closest('.submit');
  if (!row || !controls || (second && !other)) return;
  const pass = second?.id === 'user_pass';
  function field(box, icon) {
    box.classList.add('ilw-field', 'ilw-' + icon);
    const glyph = document.createElement('span');
    glyph.setAttribute('aria-hidden', 'true');
    glyph.className = 'dashicons dashicons-' + icon;
    box.prepend(glyph);
  }
  field(row, second && !pass ? 'admin-users' : 'email');
  if (pass || !second) {
    const label = row.querySelector('label');
    if (label && !label.querySelector('input')) label.textContent = intro.dataset.user;
  }
  const sending = on => panel.classList.toggle('ilw-sending', on);
  // Never simulate a successful login. WordPress confirms it by redirecting.
  function send() {
    sending(true);
    window.setTimeout(() => sending(false), 8000);
  }
  window.addEventListener('pageshow', () => sending(false));
  const flat = second && intro.dataset.steps === '0';
  if (flat) {
    field(other, pass ? 'lock' : 'email');
    panel.classList.add('ilw-flat');
  }
  if (!second || flat) {
    form.addEventListener('submit', event => { if (!event.defaultPrevented) send(); });
    return;
  }
  field(other, pass ? 'lock' : 'email');
  const extras = form.querySelectorAll('.forgetmenot,#reg_passmail');
  const dots = document.createElement('div');
  dots.className = 'ilw-dots';
  dots.setAttribute('aria-hidden', 'true');
  dots.append(document.createElement('i'), document.createElement('i'), document.createElement('i'));
  const next = document.createElement('button');
  const back = document.createElement('button');
  next.type = back.type = 'button';
  next.className = 'ilw-next';
  next.textContent = intro.dataset.next;
  back.className = 'ilw-back';
  back.textContent = '← ' + intro.dataset.back;
  controls.before(dots);
  controls.append(next, back);
  controls.classList.add('ilw-actions');
  const originalNoValidate = form.noValidate;
  function step(last, focus = true) {
    panel.dataset.step = last ? '2' : '1';
    row.hidden = last;
    // Core disables display:none password inputs when user-profile.js initializes.
    other.classList.toggle('ilw-waiting', !last);
    extras.forEach(el => { el.hidden = !last; });
    back.hidden = !last;
    next.hidden = last;
    submit.hidden = !last;
    form.noValidate = !last || originalNoValidate;
    if (focus) (last ? second : first).focus();
  }
  next.onclick = () => {
    if (first.reportValidity()) step(true);
  };
  back.onclick = () => step(false);
  first.addEventListener('keydown', e => {
    if (e.key === 'Enter' && !e.isComposing && !row.hidden) {
      e.preventDefault();
      next.click();
    }
  });
  first.addEventListener('invalid', () => { if (row.hidden) step(false); });
  form.addEventListener('submit', event => {
    if (!row.hidden) {
      event.preventDefault();
      next.click();
      return;
    }
    if (!first.reportValidity() || !second.reportValidity()) {
      event.preventDefault();
      return;
    }
    if (!event.defaultPrevented) send();
  });
  step(false, false);
})();

// End-to-end check of the sign-in over HTTP against a throwaway local Playground (admin / password).
// Turns the second factor of that admin on and leaves it on. Usage: node flow.mjs http://127.0.0.1:9400
import { createHash, createHmac, generateKeyPairSync, randomBytes, sign } from 'node:crypto';

const base = process.argv[2] ?? 'http://127.0.0.1:9400';
let fails = 0;
const check = (name, ok) => { console.log(`${ok ? 'ok  ' : 'FAIL'} ${name}`); if (!ok) fails++; };

function browser() {
  const jar = new Map([['wordpress_test_cookie', 'WP%20Cookie%20check']]);
  return {
    jar,
    signedIn: () => [...jar.keys()].some(k => k.startsWith('wordpress_logged_in')),
    async go(path, form) {
      const response = await fetch(new URL(path, base), {
        method: form ? 'POST' : 'GET',
        redirect: 'manual',
        body: form && new URLSearchParams(form),
        headers: { cookie: [...jar].map(([k, v]) => `${k}=${v}`).join('; ') },
      });
      for (const line of response.headers.getSetCookie()) {
        const [name, ...value] = line.split(';')[0].split('=');
        if (!value.join('') || /expires=Thu, 01[ -]Jan[ -]1970/i.test(line)) jar.delete(name);
        else jar.set(name, value.join('='));
      }
      return { status: response.status, to: response.headers.get('location') ?? '', text: await response.text() };
    },
  };
}

function totp(secret, step = Math.floor(Date.now() / 30000)) {
  const bits = [...secret].map(c => 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'.indexOf(c).toString(2).padStart(5, '0')).join('');
  const key = Buffer.from(bits.match(/.{8}/g).map(b => parseInt(b, 2)));
  const counter = Buffer.alloc(8);
  counter.writeBigUInt64BE(BigInt(step));
  const hash = createHmac('sha1', key).update(counter).digest();
  return String((hash.readUInt32BE(hash[19] & 15) & 0x7fffffff) % 1e6).padStart(6, '0');
}

const password = { log: 'admin', pwd: 'password', testcookie: '1' };
const field = (html, name) => html.match(new RegExp(`name="${name}" value="([^"]*)"`))?.[1];
const unescape = url => url.replaceAll('&#038;', '&').replaceAll('&amp;', '&');

// Link the app from the settings screen.
const admin = browser();
await admin.go('/wp-login.php', password);
check('without a second factor the password is enough', admin.signedIn());
let page = (await admin.go('/wp-admin/admin.php?page=ilw')).text;
const form = page.slice(page.indexOf('value="iluhin_2fa"'));
const nonce = field(form, '_wpnonce');
await admin.go('/wp-admin/admin-post.php', { action: 'iluhin_2fa', _wpnonce: nonce, do: 'start' });
page = (await admin.go('/wp-admin/admin.php?page=ilw&two=setup')).text;
const secret = page.match(/secret=([A-Z2-7]+)/)?.[1];
check('the screen shows a secret to scan', Boolean(secret));
let answer = await admin.go('/wp-admin/admin-post.php', { action: 'iluhin_2fa', _wpnonce: nonce, do: 'confirm', code: totp(secret, 1) });
check('a wrong code does not link the app', answer.to.includes('two=bad'));
answer = await admin.go('/wp-admin/admin-post.php', { action: 'iluhin_2fa', _wpnonce: nonce, do: 'confirm', code: totp(secret, Math.floor(Date.now() / 30000) - 1) });
check('a right code links it', answer.to.includes('two=on'));
page = (await admin.go('/wp-admin/admin.php?page=ilw&two=on')).text;
const backup = page.match(/<pre>([^<]+)<\/pre>/)?.[1].trim().split('\n') ?? [];
check('backup codes are shown', backup.length === 10);
check('and only once', !(await admin.go('/wp-admin/admin.php?page=ilw')).text.includes('<pre>'));

// Second step.
const pc = browser();
answer = await pc.go('/wp-login.php', { ...password, redirect_to: `${base}/wp-admin/tools.php` });
check('the password alone gives the code screen and no session', answer.to.includes('action=ilw_2fa') && !pc.signedIn());
check('admin stays closed', (await pc.go('/wp-admin/tools.php')).status === 302);
page = (await pc.go('/wp-login.php?action=ilw_2fa')).text;
check('the code screen has a form', page.includes('id="ilw-code"'));
check('the code screen names the app and can switch to a backup code', page.includes('class="ilw-app"') && page.includes('data-backup='));
check('a wrong code is refused', (await pc.go('/wp-login.php?action=ilw_2fa', { code: '000000x' })).status === 200 && !pc.signedIn());
const seen = totp(secret);
answer = await pc.go('/wp-login.php?action=ilw_2fa', { code: seen });
check('the right code signs in and keeps redirect_to', pc.signedIn() && answer.to.endsWith('/wp-admin/tools.php'));
const thief = browser();
await thief.go('/wp-login.php', password);
await thief.go('/wp-login.php?action=ilw_2fa', { code: seen });
check('a seen code cannot be used again', !thief.signedIn());
check('a stranger cannot open the code screen', !(await browser().go('/wp-login.php?action=ilw_2fa')).to.includes('wp-admin'));

const xml = `<?xml version="1.0"?><methodCall><methodName>wp.getProfile</methodName><params><param><value>1</value></param><param><value>admin</value></param><param><value>password</value></param></params></methodCall>`;
const rpc = await (await fetch(`${base}/xmlrpc.php`, { method: 'POST', body: xml })).text();
check('XML-RPC does not take the password alone', rpc.includes('faultCode'));

// QR.
const tv = browser();
check('the login page offers QR', (await tv.go('/wp-login.php')).text.includes('ilw-qr-go'));
page = (await tv.go('/wp-login.php?action=ilw_qr')).text;
const approve = unescape(page.match(/data-qr="([^"]+)"/)[1]);
const poll = unescape(page.match(/data-ilw-poll="([^"]+)"/)[1]);
const number = page.match(/ilw-qr__number"><i>(\d)<\/i><i>(\d)</).slice(1).join('');
check('the QR screen is dressed like the code screen', page.includes('class="ilw-app"'));
const status = async who => JSON.parse((await who.go(poll, {})).text).status;
check('the computer waits', (await status(tv)) === 'pending');
check('a phone that is not signed in is sent to sign in', (await browser().go(approve)).to.includes('redirect_to='));
page = (await pc.go(approve)).text;
check('the phone sees the question', page.includes('id="ilw-approve"'));
check('a forged answer without a nonce is refused', (await pc.go(approve, { answer: 'yes', number })).status === 403);
await pc.go(approve, { answer: 'yes', number, _wpnonce: field(page, '_wpnonce') });
const onlooker = browser();
check('a browser without the secret cookie gets nothing', (await status(onlooker)) === 'expired' && !onlooker.signedIn());
check('the computer is signed in', (await status(tv)) === 'ok' && tv.signedIn());
check('the request is gone', (await status(tv)) === 'expired');

// Switching off needs a code.
page = (await pc.go('/wp-admin/admin.php?page=ilw')).text;
const own = field(page.slice(page.indexOf('value="iluhin_2fa"')), '_wpnonce');
answer = await pc.go('/wp-admin/admin-post.php', { action: 'iluhin_2fa', _wpnonce: own, do: 'disable', code: '111111x' });
check('it cannot be switched off without a code', answer.to.includes('two=bad'));

// The "session expired" window of the admin: the same look, without what does not fit or leads out of it.
const popup = browser();
page = (await popup.go('/wp-login.php?interim-login=1')).text;
check('the expired-session window has the module look', page.includes('login.css') && page.includes('ilw-interim') && page.includes('ilw-intro'));
check('without the QR link and the theme switch', !page.includes('ilw-qr-go') && !page.includes('ilw-mode'));
await popup.go('/wp-login.php', { ...password, 'interim-login': '1' });
page = (await popup.go('/wp-login.php?action=ilw_2fa')).text;
check('its code screen too', page.includes('login.css') && page.includes('ilw-interim') && page.includes('id="ilw-code"'));
check('and "back" stays in the window', /href="[^"]*interim-login=1"/.test(page));

// Passkeys, with an authenticator made of Node's crypto.
const b64 = bytes => Buffer.from(bytes).toString('base64url');
const pair = () => generateKeyPairSync('ec', { namedCurve: 'P-256' });
const keys = pair();
const id = randomBytes(32);
const clientData = (type, challenge) => Buffer.from(JSON.stringify({ type, challenge, origin: new URL(base).origin }));
const authData = (flags, tail = Buffer.alloc(0)) => Buffer.concat([createHash('sha256').update(new URL(base).hostname).digest(), Buffer.from([flags, 0, 0, 0, 0]), tail]);
const answerFor = (challenge, user, key = keys.privateKey) => {
  const client = clientData('webauthn.get', challenge);
  const data = authData(0x05);
  const signature = sign('sha256', Buffer.concat([data, createHash('sha256').update(client).digest()]), key);
  return JSON.stringify({ id: b64(id), client: b64(client), data: b64(data), signature: b64(signature), user });
};
const ask = async (who, use) => JSON.parse((await who.go('/wp-login.php?action=ilw_pk', { do: 'options', use })).text || '{}');

check('the login page carries a copyright line', /class="ilw-copy">© \d{4} /.test((await browser().go('/wp-login.php')).text));
check('passkeys are off until switched on', !(await browser().go('/wp-login.php')).text.includes('data-ilw-pk') && !(await ask(browser(), 'login')).challenge);
page = (await pc.go('/wp-admin/admin.php?page=ilw')).text;
const settings = page.slice(page.indexOf("value='iluhin_login'"));
const save = on => pc.go('/wp-admin/options.php', {
  option_page: 'iluhin_login', action: 'update', _wpnonce: field(settings, '_wpnonce'),
  'iluhin_login[qr]': '1', 'iluhin_login[steps]': '1', 'iluhin_login[passkey]': on, 'iluhin_login[passkey2]': on,
});
await save('1');
check('no key button while there are no keys', !(await browser().go('/wp-login.php')).text.includes('data-ilw-pk'));
page = (await pc.go('/wp-admin/admin.php?page=ilw')).text;
check('the card says where the code comes from', page.includes('6 цифр из Microsoft Authenticator'));
const pkNonce = page.match(/data-ilw-pk-add[^>]*data-nonce="([^"]+)"/)?.[1] ?? '';
const ajax = async fields => JSON.parse((await pc.go('/wp-admin/admin-ajax.php', { _wpnonce: pkNonce, ...fields })).text || '{}');
check('an open admin tab alone cannot add a key', (await ajax({ action: 'iluhin_pk_options', confirm: 'password' })).success === false);
const made = (await ajax({ action: 'iluhin_pk_options', confirm: backup[1] })).data ?? {};
const credential = authData(0x45, Buffer.concat([Buffer.alloc(16), Buffer.from([0, 32]), id]));
const added = await ajax({ action: 'iluhin_pk_add', name: 'Test "key"', passkey: JSON.stringify({
  client: b64(clientData('webauthn.create', made.challenge)), data: b64(credential),
  key: b64(keys.publicKey.export({ type: 'spki', format: 'der' })), alg: -7,
}) });
check('the second factor lets a key in', added.success === true);
page = (await pc.go('/wp-admin/admin.php?page=ilw')).text;
check('the key is listed', page.includes('Test &quot;key&quot;'));

const phone = browser();
check('the login page offers the passkey', (await phone.go('/wp-login.php')).text.includes('data-ilw-pk="login"'));
let options = await ask(phone, 'login');
await phone.go('/wp-login.php?action=ilw_pk', { passkey: answerFor(options.challenge, made.userId, pair().privateKey) });
check('another key does not sign in', !phone.signedIn());
options = await ask(phone, 'login');
const good = answerFor(options.challenge, made.userId);
answer = await phone.go('/wp-login.php?action=ilw_pk', { passkey: good, redirect_to: '/wp-admin/tools.php' });
check('the passkey alone signs in and keeps redirect_to', phone.signedIn() && answer.to.endsWith('/wp-admin/tools.php'));
const replay = browser();
await ask(replay, 'login');
answer = await replay.go('/wp-login.php?action=ilw_pk', { passkey: good });
check('an answer cannot be used again', !replay.signedIn() && answer.to.includes('ilw_pk=failed'));

const desk = browser();
check('a stranger gets no second-step challenge', !(await ask(desk, 'second')).challenge);
await desk.go('/wp-login.php', password);
check('the code screen offers the passkey', (await desk.go('/wp-login.php?action=ilw_2fa')).text.includes('data-ilw-pk="second"'));
options = await ask(desk, 'second');
check('and names the keys of this account', options.allow?.[0] === b64(id));
await desk.go('/wp-login.php?action=ilw_2fa', { passkey: answerFor(options.challenge, made.userId) });
check('the passkey replaces the code', desk.signedIn());

await save('');
const late = browser();
check('switched off, no challenge is given', !(await ask(late, 'login')).challenge);
await late.go('/wp-login.php', password);
check('and the code screen has no key button', !(await late.go('/wp-login.php?action=ilw_2fa')).text.includes('data-ilw-pk'));
await save('1');
page = (await pc.go('/wp-admin/admin.php?page=ilw')).text;
const removal = page.slice(page.indexOf('value="iluhin_pk_delete"'));
await pc.go('/wp-admin/admin-post.php', { action: 'iluhin_pk_delete', _wpnonce: field(removal, '_wpnonce'), id: b64(id) });
const gone = browser();
options = await ask(gone, 'login');
await gone.go('/wp-login.php?action=ilw_pk', { passkey: answerFor(options.challenge, made.userId) });
check('a removed key does not sign in', !gone.signedIn());

// Lock: five wrong codes, then even a backup code waits.
const guess = browser();
await guess.go('/wp-login.php', password);
for (let i = 0; i < 5; i++) await guess.go('/wp-login.php?action=ilw_2fa', { code: 'wrong' });
page = (await guess.go('/wp-login.php?action=ilw_2fa', { code: backup[0] })).text;
check('five wrong codes lock the second step', !guess.signedIn() && /15/.test(page.match(/login_error[\s\S]{0,200}/)?.[0] ?? ''));

console.log(fails ? `\n${fails} failed` : '\nall passed');
process.exitCode = fails ? 1 : 0;

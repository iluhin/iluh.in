// End-to-end check of the sign-in over HTTP against a throwaway local Playground (admin / password).
// Turns the second factor of that admin on and leaves it on. Usage: node flow.mjs http://127.0.0.1:9400
import { createHmac } from 'node:crypto';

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
check('a wrong code is refused', (await pc.go('/wp-login.php?action=ilw_2fa', { code: '000000x' })).status === 200 && !pc.signedIn());
answer = await pc.go('/wp-login.php?action=ilw_2fa', { code: totp(secret) });
check('the right code signs in and keeps redirect_to', pc.signedIn() && answer.to.endsWith('/wp-admin/tools.php'));
const thief = browser();
await thief.go('/wp-login.php', password);
await thief.go('/wp-login.php?action=ilw_2fa', { code: totp(secret) });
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
const number = page.match(/ilw-qr__number">(\d\d)</)[1];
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

// Lock: five wrong codes, then even a backup code waits.
const guess = browser();
await guess.go('/wp-login.php', password);
for (let i = 0; i < 5; i++) await guess.go('/wp-login.php?action=ilw_2fa', { code: 'wrong' });
page = (await guess.go('/wp-login.php?action=ilw_2fa', { code: backup[0] })).text;
check('five wrong codes lock the second step', !guess.signedIn() && /15/.test(page.match(/login_error[\s\S]{0,200}/)?.[0] ?? ''));

console.log(fails ? `\n${fails} failed` : '\nall passed');
process.exitCode = fails ? 1 : 0;

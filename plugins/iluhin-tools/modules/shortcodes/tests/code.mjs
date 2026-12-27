// node modules/shortcodes/tests/code.mjs
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const { tokens, encode } = createRequire(import.meta.url)('../assets/code.js');

const samples = {
  js: 'const a = "x // not"; // yes\nif (a) { run(1.5); }',
  php: "<?php\n$x = 'y'; # c\n",
  html: '<a href="/x">don\'t</a><!-- c -->',
  css: '.a { color: #fff; /* c */ }',
  bat: '@echo off\nrem note\nset "X=%PATH%"',
  vbs: "Dim a ' note\na = \"x\"",
  reg: 'Windows Registry Editor Version 5.00\n; c\n[HKEY_CURRENT_USER\\X]\n"A"=dword:00000001',
  sh: '#!/bin/sh\necho "$HOME" # c',
  json: '{"a": "b", "n": -1.5, "t": true}',
  ini: '; c\n[s]\nkey = value',
  ps1: '# c\nGet-Item $env:TEMP',
  py: 'def f():\n    return "x"  # c',
  sql: "SELECT * FROM t WHERE a = 'b' -- c",
  txt: 'просто <текст>',
};
for (const [lang, src] of Object.entries(samples)) {
  const out = tokens(src, lang);
  assert.equal(out.map((t) => t[1]).join(''), src, `${lang}: not a character lost`);
  if (lang !== 'txt') assert.ok(out.some((t) => t[0]), `${lang}: something is highlighted`);
}
const type = (lang, piece) => tokens(samples[lang], lang).find((t) => t[1] === piece)?.[0];
assert.equal(type('js', '"x // not"'), 'str');
assert.equal(type('js', '// yes'), 'com');
assert.equal(type('js', 'const'), 'key');
assert.equal(type('json', '"a"'), 'attr');
assert.equal(type('json', '"b"'), 'str');

// Downloads: Windows scripts need CRLF; regedit and Windows Script Host need UTF-16 for non-Latin text.
const bytes = (text, ext) => Buffer.from(encode(text, ext));
assert.equal(bytes('a\nb', 'bat').toString(), 'a\r\nb\r\n');
assert.equal(bytes('a\nb', 'sh').toString(), 'a\nb\n');
assert.deepEqual([...bytes('я', 'reg')], [0xff, 0xfe, 0x4f, 0x04, 0x0d, 0x00, 0x0a, 0x00]);
assert.deepEqual([...bytes('я', 'vbs').subarray(0, 2)], [0xff, 0xfe]);
assert.deepEqual([...bytes('a', 'ps1').subarray(0, 3)], [0xef, 0xbb, 0xbf]);
console.log('all passed');

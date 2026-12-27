// node modules/shortcodes/tests/markup.mjs
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const { write, find } = createRequire(import.meta.url)('../assets/markup.js');

const f = (type, def = '') => ({ type, default: def });
const schema = {
  youtube: { content: false, fields: { url: f('url', 'https://youtu.be/sample'), title: f('text', 'Видео YouTube'), mute: f('toggle', 'no'), width: f('number') } },
  box: { content: 'Текст', fields: { title: f('text', 'Заголовок'), color: f('color') } },
  code: { content: 'x', fields: { lang: f('select') } },
  slide: { content: false, fields: { src: f('url') } },
  slider: { content: '', fields: { ids: f('media'), view: f('select', 'classic'), ratio: f('select', '16:9'), autoplay: f('toggle', 'no') }, child: { tag: 'slide', content: false, fields: { src: f('url'), caption: f('text') } } },
  tabs: { content: '', fields: { active: f('number', '1') }, child: { tag: 'tab', content: 'Текст', fields: { title: f('text', 'Вкладка') } } },
  goal: { content: false, fields: { value: f('number', '18'), max: f('number', '25') } },
};
const one = (text) => find(schema, text)[0];
const same = (text) => assert.equal(write(schema, one(text).state), text);

// What the window made comes back unchanged.
same('[ilu_youtube url="https://youtu.be/MZFr6_uXBJo" title="В человеке бесценна душа"]');
same('[ilu_box title="Состав" color="#ffb627"]Текст с [ilu_youtube url="a"] внутри\n\nи <b>тегом</b>[/ilu_box]');
same('[ilu_code lang="php"]\n<?php\n\n  $a = [1];\n[/ilu_code]');
same('[ilu_slider ids="1,2" view="thumbs"]');
same('[ilu_slider ids="1" view="stories" ratio="9:16" autoplay="yes"]\n[ilu_slide src="a" caption="б"]\n[ilu_slide src="c"]\n[/ilu_slider]');
same('[ilu_tabs]\n[ilu_tab title="Один"]Первый\nабзац[/ilu_tab]\n[ilu_tab title="Два"]Второй[/ilu_tab]\n[/ilu_tabs]');

// Nothing written by hand is lost: other prefix, unknown attributes, a choice equal to the default.
same('[su_box title="a" class="wide" data-x="1"]b[/su_box]');
same('[ilu_youtube url="a" mute="no" class="x"]');

same('[su_slider ids="1,2" autoplay="5000"]');
same('[ilu_youtube url="a" title=""]');
same(`[ilu_box title='Фильм "Дюна" [2']x[/ilu_box]`);
const cleared = one('[ilu_box title="a"]x[/ilu_box]').state;
cleared.values.title = '';
assert.equal(write(schema, cleared), '[ilu_box title=""]x[/ilu_box]', 'an emptied title does not turn into the default one');

// The form shows what the server would use.
assert.equal(one("[ilu_youtube url='a' MUTE=1]").state.values.mute, 'yes');
assert.equal(one('[ilu_youtube url="a"]').state.values.title, '', 'a missing title is not replaced by the sample');
assert.equal(one('[ilu_box color="#fb2"]x[/ilu_box]').state.values.color, '#ffbb22');
assert.deepEqual(one('[ilu_goal]').state.values, { value: '65', max: '100' });
assert.equal(one('[ilu_slider view="stories"]').state.values.ratio, '9:16');

assert.equal(one('[ilu_youtube url=abc mute=yes/]').state.values.mute, 'yes');

// Several in one text; text around stays outside the ranges; a self-closed one ends at its bracket.
const text = 'до [ilu_youtube url="a" /] между [ilu_box]b[/ilu_box] после';
assert.deepEqual(find(schema, text).map((p) => text.slice(p.start, p.end)), ['[ilu_youtube url="a" /]', '[ilu_box]b[/ilu_box]']);

// Not ours, shown as text, or more than the form can hold.
assert.equal(find(schema, '[gallery ids="1"] [ilu_unknown] [[ilu_youtube url="a"]] ilu_box').length, 0);
assert.equal(one('[ilu_tabs]потерянный текст[ilu_tab title="a"]b[/ilu_tab][/ilu_tabs]').state, null);
assert.equal(one('[ilu_youtube url="a"]текст[/ilu_youtube]').state, null);

console.log('ok');

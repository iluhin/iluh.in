# Admin design guide for Iluhin plugins

How every admin screen of an Iluhin plugin looks and is built. The reference implementation is
ILUHIN TOOLS (`plugins/iluhin-tools`): the kit in `assets/admin.css` and `assets/admin.js`, the
shell in `admin.php`. The look matches the theme's "Мой сайт" screen, so the owner sees one product.
Approved by the owner on 2026-12-14.

## 1. Where a new tool goes

1. **A module of ILUHIN TOOLS** (default). Add it to `iluhin_tools_modules()` in `loader.php`
   and put its code in `modules/<key>/`. It gets the menu, the shell, the kit and an overview card
   for free.
2. **A separate plugin** only when it must be installed without ILUHIN TOOLS (another site, a
   product for sale). Copy `assets/admin.css`, `assets/admin.js` and the shell functions into it
   under its own prefix (for example `ixx-` instead of `itk-`). Keep the tokens, markup and rules
   below unchanged; only the prefix differs, so two plugins never fight over class names.

Never load the theme's admin CSS from a plugin: the plugin must work with any theme.

## 2. Registering a module

```php
'mymodule' => array(
	'title'     => 'Полное название',            // overview card
	'desc'      => 'Что делает, одной-двумя фразами.',
	'file'      => 'mymodule/mymodule.php',
	'required'  => false,                         // true only if the Iluhin theme cannot work without it
	'icon'      => 'chart-bar',                   // dashicon name without "dashicons-"
	'page'      => 'imm',                         // screen slug, if the module has a screen
	'nav'       => 'Короткое имя',                // left navigation label, one or two words
	'cap'       => 'manage_options',              // who may open the screen (default manage_options)
	'cta'       => 'Настроить',                   // overview link text (default "Настроить")
	'post_type' => 'my_type',                     // if it adds a WordPress section (shown under "Разделы сайта" with a count)
),
```

The module adds its screen under the plugin menu, on the default priority (the parent is added on 9):

```php
add_submenu_page( 'iluhin-tools', 'Полное название', 'Полное название', 'manage_options', 'imm', 'imm_page' );
```

Every slug listed in `page` gets the kit enqueued automatically. Module-specific CSS lives in
`modules/<key>/assets/admin.css`, is enqueued only on its own screen (priority 10, after the kit)
and is versioned with the module's own version constant or `ILUHIN_TOOLS_VERSION`. Bump the version
whenever admin CSS or JS changes, or browsers keep the old files.

## 3. The shell

Every screen is wrapped in the shell; nothing else may print its own header, `h1` or footer.

```php
function imm_page() {
	iluhin_tools_shell_open( 'mymodule', 'Заголовок раздела', 'Одна строка: что здесь делают.', $side );
	// content
	iluhin_tools_shell_close();
}
```

- `$current` is the module key (the overview uses `overview`); it highlights the navigation item.
- `$side` (optional, ready HTML) sits at the right of the section head: tabs from
  `iluhin_tools_seg( $links, $current, 'Подпись для чтения с экрана' )` or a search field.
- WordPress notices land under the head by themselves (`.wp-header-end` is in the shell).
- Tabs inside a module are links (`?page=imm&tab=x`), not JS-only panels: a reload or a shared link
  opens the same tab.

```
┌──────────────────────────────────────────────────────────┐
│ [in] ILUHIN TOOLS · версия            Открыть сайт ↗     │  .itk-top, dark
├────────────────┬─────────────────────────────────────────┤
│ ИНСТРУМЕНТЫ    │ Заголовок                  [ Таб | Таб ]│  .itk-head
│ ▣ Обзор        │ Строка-пояснение                        │
│ ◎ Модуль       │ ┌──────────┐ ┌──────────┐ ┌──────────┐  │  .itk-cards
│ РАЗДЕЛЫ САЙТА  │ │ карточка │ │ карточка │ │ карточка │  │
│ ▤ Работы  54   │ └──────────┘ └──────────┘ └──────────┘  │
└────────────────┴─────────────────────────────────────────┘
                              Изменений нет   [Сохранить]     .itk-bar, sticky
```

## 4. Tokens

Defined once on `.itk`; use the variables, never raw colours, in kit-based CSS.

| Token | Value | Use |
|---|---|---|
| `--acc` | `#ffb627` | primary button, switch on, active marker, focus ring |
| `--ink` | `#18191c` | text, headings |
| `--soft` | `#50545b` | secondary text |
| `--dim` | `#7a7e85` | hints, group labels, counts |
| `--line` | `#e3e5e9` | borders |
| `--bg` | `#f4f5f7` | quiet fills, hovers, neutral chips |
| `--card` | `#fff` | cards, navigation |
| `--dark` | `#151517` | top bar, current nav item and tab, toast |
| `--ok` / `--ok-bg` | `#1e7a3a` / `#e3f6e8` | done, on |
| `--warn` / `--warn-bg` | `#8a5b00` / `#fff3d6` | needs attention, outdated |
| `--bad` / `--bad-bg` | `#b32d2e` / `#fde7e7` | errors |
| `--r` | `14px` | card radius (inner blocks 10-12px, pills 999px) |

Type: the WordPress admin font; 14px body, 24px section title, 15-17px card titles, 12-13px hints.
Spacing: 14-16px between cards, 20-24px card padding (16px on phones).

## 5. Components

| Need | Markup |
|---|---|
| Card | `<section class="itk-card">` (`itk-card--wide` spans the row) in `<div class="itk-cards">` |
| Group of cards with a title | `<section class="itk-sec"><h3 class="itk-sec__t">…</h3><p class="itk-sec__d">…</p><div class="itk-cards">…` |
| Primary action | `<button class="itk-btn">Глагол</button>`; one per card at most |
| Secondary action | `<button class="itk-btn itk-btn--ghost">…</button>` |
| Text link to go somewhere | `<a class="itk-link">Открыть раздел<span aria-hidden="true"> →</span></a>` |
| On/off | `<label class="itk-switch"><input type="checkbox" …><span class="itk-switch__ui"></span>Подпись</label>` |
| State | `<span class="itk-chip itk-chip--ok">Включён</span>` (`--warn`, `--bad`, none = neutral) |
| Progress | `<div class="itk-progress"><span style="--p:0.42"></span></div>` (0 to 1) |
| Notice inside a screen | `<p class="itk-note">` or `<p class="itk-note itk-note--warn">` |
| Search over a list | `<label class="itk-find"><span class="dashicons dashicons-search" aria-hidden="true"></span><input type="search" data-itk-filter=".item-selector" data-itk-empty="id-of-empty-text" aria-label="…"></label>` |
| Nothing to show | `<p class="itk-empty">Ничего не нашлось.</p>` |
| Copy a snippet | wrap in `data-itk-copy-scope`, button `data-itk-copy="textarea"` |
| Fields block | `<div class="itk-fields">` (auto columns; `itk-fields--one` for a single column) |
| Field | `<p class="itk-field"><label for="x">Подпись</label><input id="x" …><small class="itk-hint">Подсказка</small></p>` |
| Choice of a few options | `<div class="itk-opts" role="radiogroup"><label class="itk-opt"><input type="radio" …><span>SSL</span></label>…</div>` |
| Checkbox line | `<label class="itk-check"><input type="checkbox" …> Подпись</label>` |
| Two equal columns of cards | `<div class="itk-cards itk-cards--two">` (one column on phones) |
| Secret (password, key) | `type="password"`, `autocomplete="new-password"`, never printed back; a `сохранён` chip, empty field keeps it, a checkbox removes it |
| Save a settings form | `<form … data-itk-form>` + `iluhin_tools_save_bar( 'Сохранить' )` before `</form>` |

The kit script also shows the "Сохранено" toast after `settings-updated` or `saved=1` in the
address, so screens do not print their own "saved" notice.

## 6. Rules

- **One screen, one job.** The head says what the screen is for in one line; the most frequent
  action is the most visible thing on it.
- **Cards group what belongs together**; a card has a title, at most a short explanation, its
  fields, and at most one primary button. Long help goes into a side block or behind a link.
- **State is visible without reading**: a chip or a progress bar, colour plus a word (never colour alone).
- **Settings are saved with the sticky bar**; one form per screen. Actions that run right away
  (test a connection, start a job) are buttons inside their card and say what happened next to them.
- **Text**: admin strings in Russian, short, plain words, no jargon; buttons are verbs
  ("Сохранить", "Проверить подключение"); counts with the right plural form.
- **Phones (≤ 782px)** must work: the navigation becomes a scrolling strip, grids become one column,
  nothing is wider than the screen (grid tracks are `minmax(0, 1fr)`), tap targets ≥ 34px.
- **Accessibility**: every control has a visible or `screen-reader-text` label, focus shows the
  amber ring, current item uses `aria-current="page"`, live results use `aria-live="polite"`,
  motion stops under `prefers-reduced-motion`.
- **Safety**: escape everything printed (`esc_html`, `esc_attr`, `esc_url`); check the capability
  at the top of each screen and in every AJAX or `admin-post` handler; keys and passwords are never
  echoed back into the page (show "сохранён" instead).
- **No inline `<style>`**, no emojis, no third-party UI libraries, no build step.

## 7. Checklist for a new screen

- [ ] Registered in `iluhin_tools_modules()` with `icon`, `page`, `nav`; shows in the navigation and on the overview.
- [ ] Wrapped in `iluhin_tools_shell_open()` / `iluhin_tools_shell_close()`; tabs via `iluhin_tools_seg()`.
- [ ] Only kit classes plus a small module `admin.css` on the kit tokens; version bumped.
- [ ] Checked in Playground at 1440 and 375 px: no horizontal scroll, console clean.
- [ ] `plugins/iluhin-tools/tests/selfcheck.php` still passes; the module has its own selfcheck for new logic.

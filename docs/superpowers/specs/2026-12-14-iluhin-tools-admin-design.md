# ILUHIN TOOLS admin redesign

Approved by the owner on 2026-12-14.

## Intent

The plugin's admin screens look like three different products: "Модули" is a bare WP table,
"Перевод сайта" has its own `.ilt` style, "Шорткоды" carries inline CSS. The owner wants one
stylish, intuitive admin with clear blocks and navigation, in the same family as the theme's
"Мой сайт" screen (dark header, left navigation, amber accent, cards, switches). Once it ships,
its rules become a design guide for every future plugin.

## Goals

- One shared admin kit inside the plugin (CSS + a little JS) with the "Мой сайт" tokens.
- One shell on every plugin screen: dark top bar (logo, name, version, "Открыть сайт"),
  left navigation (Обзор, enabled module screens, then "Сайт": Работы, Заявки with counts).
- "Модули" becomes "Обзор": module cards with icon, description, status, switch for optional
  modules, "Настроить" link; sticky save bar.
- "Перевод сайта": its four tabs become a segmented switch in the section head; language
  cards get a progress bar. Behaviour, ids and AJAX untouched.
- "Шорткоды": search, a copy button per example, live preview, no inline styles.
- 375 px: the left navigation becomes a horizontal strip of tabs above the content.

## Non-goals

- Post editor metaboxes ("Перевод", "О работе"), CPT list screens of Работы and Заявки.
- The WP sidebar menu stays where it is (only "Модули" is renamed "Обзор").
- No change to settings storage, sanitizing, AJAX or cron.

## Approaches

- **Own kit in the plugin (chosen).** The plugin must work with any theme, so it cannot load
  the theme's `admin.css`; it carries the same tokens under its own `itk-` prefix.
- Load the theme's admin CSS: breaks whenever the theme is not active. Rejected.
- Restyle each screen on its own: what exists now, the cause of the mismatch. Rejected.

## Builder notes

- Kit files: `plugins/iluhin-tools/assets/admin.css`, `assets/admin.js`, enqueued on every
  ILUHIN TOOLS screen with `ILUHIN_TOOLS_VERSION`; shell helpers in `admin.php`
  (`iluhin_tools_shell_open( $current, $title )` / `iluhin_tools_shell_close()`).
- Translate keeps its own `admin.css` for module-specific parts, rebased on kit tokens;
  bump `ILT_VERSION`.
- Admin strings in Russian, code and comments in English.

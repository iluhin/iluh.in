# ILUHIN TOOLS admin redesign Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** One shell and one admin kit for every ILUHIN TOOLS screen, in the "Мой сайт" style.

**Architecture:** The plugin carries its own kit (`assets/admin.css`, `assets/admin.js`, prefix `itk-`)
with the theme's tokens; `admin.php` renders the shell (top bar + left nav) around each screen's
content. Module screens keep their logic and ids and only change markup and styles.

**Tech Stack:** WordPress admin, PHP 7.4+, vanilla JS, plain CSS. No build.

**Spec:** `docs/superpowers/specs/2026-12-14-iluhin-tools-admin-design.md`

## Global Constraints

- Admin strings in Russian; code and comments in English; no emojis.
- Plugin works with any theme: never load the theme's admin CSS.
- Tokens: ink #18191c, soft #50545b, dim #7a7e85, line #e3e5e9, bg #f4f5f7, card #fff,
  radius 14px, accent #ffb627, dark bar #151517.
- Translate: element ids used by `modules/translate/assets/admin.js` stay; bump `ILT_VERSION` to 1.3.0.
- `ILUHIN_TOOLS_VERSION` becomes 1.1.0 (asset cache key).

## Review Focus

- Plugin switched off (theme loads required modules only): shortcodes page must not fatal on missing shell functions.
- Translate module off: nav hides "Перевод", overview card shows it off with no settings link.
- A user with `edit_posts` but not `manage_options` opens "Шорткоды": nav shows only what they can open.
- 375 px: nav scrolls horizontally, save bar does not cover content.
- Old notices (settings-updated, legacy plugin warning) still show inside the shell.

---

### Task 1: Kit and shell, overview screen

**Files:**
- Create: `plugins/iluhin-tools/assets/admin.css`, `plugins/iluhin-tools/assets/admin.js`
- Modify: `plugins/iluhin-tools/admin.php`, `plugins/iluhin-tools/loader.php` (version, `icon` per module)
- Test: `plugins/iluhin-tools/tests/selfcheck.php`

**Interfaces:**
- Produces: `iluhin_tools_nav(): array` (key => [title, icon, url, count|null], filtered by capability and module state),
  `iluhin_tools_shell_open( string $current, string $title, string $lead = '' ): void`,
  `iluhin_tools_shell_close(): void`; hook suffixes registered in `$GLOBALS['iluhin_tools_screens']`
  get the kit enqueued.

- [ ] Selfcheck: nav has `overview`, `shortcodes`, `works`, `leads`; has `translate` only while the module is on.
- [ ] Implement kit CSS (shell, cards, switch, buttons, seg, save bar, toast, 960px breakpoint) and JS (dirty save bar, copy buttons, filter).
- [ ] Overview: module cards with icon, chip, switch, "Настроить"; sticky save bar; submenu renamed "Обзор".
- [ ] Lint, commit `feat(tools): shared admin kit and overview screen`.

### Task 2: Translate screen in the shell

**Files:** Modify `modules/translate/inc/admin.php`, `modules/translate/assets/admin.css`, `modules/translate/translate.php`

- [ ] Wrap `ilt_admin_page` in the shell; tabs become `itk-seg` links in the section head; summary as lead.
- [ ] Status cards: big number, progress bar (ok / total), stats as chips. Rebase `.ilt` tokens on the kit.
- [ ] Run translate selfcheck; commit `feat(translate): admin screen in the ILUHIN TOOLS shell`.

### Task 3: Shortcodes screen in the shell

**Files:** Modify `modules/shortcodes/inc/admin.php`

- [ ] Shell (guarded by `function_exists`), search field filtering cards, copy button per example, styles moved to the kit.
- [ ] Commit `feat(shortcodes): reference page in the ILUHIN TOOLS shell`.

### Task 4: Verify and ship

- [ ] Playground at 1440 and 375 px: overview, translate tabs, shortcodes; console clean.
- [ ] Push `prototype`, watch deploy, curl live asset versions.

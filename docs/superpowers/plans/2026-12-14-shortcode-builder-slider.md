# Shortcode builder, sliders, styled spoilers Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add `[ilu_slider]`, `[ilu_text_slider]`, styled `[ilu_spoiler]`/`[ilu_accordion]` and a "Вставить шорткод" builder window with live preview to the shortcodes module.

**Architecture:** Shortcodes render server-side in PHP (existing `ilus_*` pattern); one vanilla JS engine on CSS scroll-snap drives both sliders and loads only with them. The builder is a `<dialog>` built in vanilla JS from a PHP schema (`ilus_schema()`), previewing through an admin-ajax endpoint in a sandboxed iframe, opened from a block, a classic-editor media button and the reference page.

**Tech Stack:** WordPress (PHP 7.4+), vanilla JS ES2020, CSS; no build, no dependencies. Tests: the module's browser-run `tests/selfcheck.php` in WordPress Playground; UI checked in the Playground browser.

**Spec:** `docs/superpowers/specs/2026-12-14-shortcode-builder-slider-design.md`

All paths below are relative to `plugins/iluhin-tools/modules/shortcodes/` unless they start with `docs/` or `plugins/`.

## Global Constraints

- No dependencies, no build step, no JSX; PHP 7.4+ syntax.
- Must work with the ILUHIN TOOLS plugin inactive: never call `iluhin_tools_*` or rely on `iluhin-tools-admin` assets from builder/block code.
- Colours only through `ilus_color()` (hex or ''); numbers through `ilus_int()`; every output escaped.
- A spoiler/accordion with no new attributes, and any `su_spoiler`/`su_accordion`, renders byte-identical markup to today.
- Front slider CSS/JS load only on pages that render a slider (handles `iluhin-slider`).
- UI strings Russian; code, comments, commits English; conventional commits ending with `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.
- Admin tokens: accent `#ffb627`, ink `#18191c`, soft `#50545b`, dim `#7a7e85`, line `#e3e5e9`, bg `#f4f5f7`, dark `#151517`, radius 14px.
- `ILUS_VERSION` becomes `1.1.0`.
- `prefers-reduced-motion`: no autoplay, no animated slide change.
- Commit only files this plan touches; branch `prototype`; do not switch branches.

## Review Focus

1. A post with two sliders and a tabs block on one page: each slider keeps its own state; arrows of one never move the other.
2. Leaving a slide that plays a video (file or YouTube) pauses it, including through autoplay and stories auto-advance.
3. Builder text values containing `"`, `[` or `]` produce a shortcode that still parses (test in Task 5 via PHP round-trip of the JS rules is not possible; check in Task 7 browser step with a title `Скидка "50%" [до мая]`).
4. A slider with only an unsupported `su_slider` source or bad ids shows the editor note and no broken markup for visitors.
5. Preview endpoint called with another plugin's shortcode (e.g. `[gallery]`) leaves it as text.

---

### Task 1: Styled spoiler and accordion

**Files:**
- Modify: `inc/layout.php` (`ilus_accordion`, `ilus_spoiler`), `inc/helpers.php` (add `ilus_pick`), `assets/shortcodes.css` (spoiler section)
- Test: `tests/selfcheck.php`

**Interfaces:**
- Produces: `ilus_pick( string $value, array $allowed, string $default ): string`. Accordion stack `$GLOBALS['ilus_accordion']` entries become `array( 'name' => string, 'atts' => array )` (name is '' when `single="no"`).
- CSS hooks: classes `ilus-spoiler--line|card|glass|glass-dark`, `ilus-spoiler--plus|arrow|noicon`, `ilus-spoiler--right`; custom properties `--ilus-sp-title`, `--ilus-sp-title-bg`, `--ilus-sp-body`, `--ilus-sp-body-bg`, `--ilus-sp-acc`, `--ilus-sp-radius`; accordion `--ilus-acc-gap`.

- [ ] **Step 1: Capture today's markup as fixtures and write failing tests** in `tests/selfcheck.php`:

```php
$plain = '<details class="ilus-spoiler"><summary>Подробнее</summary><div class="ilus-spoiler__body">x</div></details>';
$check( 'plain spoiler unchanged', $plain === do_shortcode( '[ilu_spoiler]x[/ilu_spoiler]' ) );
$check( 'su values keep the old look', $plain === do_shortcode( '[su_spoiler style="fancy" icon="plus"]x[/su_spoiler]' ) );
$check( 'su tag ignores even shared names', false === strpos( do_shortcode( '[su_spoiler icon="arrow" style="card"]x[/su_spoiler]' ), 'ilus-spoiler--' ) );
$sp = do_shortcode( '[ilu_spoiler style="glass-dark" icon="plus" icon_pos="right" title_bg="#112233" accent="red"]x[/ilu_spoiler]' );
$check( 'spoiler style, icon, side classes', false !== strpos( $sp, 'ilus-spoiler--glass-dark' ) && false !== strpos( $sp, 'ilus-spoiler--plus' ) && false !== strpos( $sp, 'ilus-spoiler--right' ) );
$check( 'spoiler colours hex only', false !== strpos( $sp, '--ilus-sp-title-bg:#112233' ) && false === strpos( $sp, 'red' ) );
$check( 'unknown style falls back', false === strpos( do_shortcode( '[ilu_spoiler style="neon"]x[/ilu_spoiler]' ), 'ilus-spoiler--' ) );
$multi = do_shortcode( '[ilu_accordion single="no"][ilu_spoiler]a[/ilu_spoiler][ilu_spoiler]b[/ilu_spoiler][/ilu_accordion]' );
$check( 'accordion single=no drops name', false === strpos( $multi, 'name=' ) );
$inh = do_shortcode( '[ilu_accordion style="card" icon="plus"][ilu_spoiler]a[/ilu_spoiler][ilu_spoiler style="line"]b[/ilu_spoiler][/ilu_accordion]' );
$check( 'accordion passes defaults, spoiler wins', 1 === substr_count( $inh, 'ilus-spoiler--card' ) && 1 === substr_count( $inh, 'ilus-spoiler--line' ) && 2 === substr_count( $inh, 'ilus-spoiler--plus' ) );
$check( 'accordion stack empty after use', empty( $GLOBALS['ilus_accordion'] ) );
```

Before editing, confirm the `$plain` fixture equals today's output (run selfcheck once; the first two checks must pass on the old code, the rest fail).

- [ ] **Step 2: Run selfcheck** in Playground (`/wp-content/plugins/iluhin-tools/modules/shortcodes/tests/selfcheck.php`). Expected: the two "unchanged" checks ok, the new ones FAIL.

- [ ] **Step 3: Implement** in `inc/layout.php`. New attributes per spec section 3 (`style`, `icon`, `icon_pos`, `title_color`, `title_bg`, `body_color`, `body_bg`, `accent`, `radius`; accordion also `single` default `yes`, `gap`). Values apply only when `0 === strpos( $tag, 'ilu_' )`. Spoiler attributes left empty fall back to the enclosing accordion's `atts`. Default values add no class and no style attribute. CSS: line, card, glass, glass-dark, plus (two bars, vertical one hides when open), arrow, noicon, right side (icon after the title, `margin-left:auto`), height animation under `@supports selector(::details-content)` with `interpolate-size: allow-keywords`.

- [ ] **Step 4: Run selfcheck.** Expected: all passed (old checks too).

- [ ] **Step 5: Commit** `feat(shortcodes): spoiler and accordion styles, icons and colours`.

### Task 2: Icon set and media slider markup

**Files:**
- Create: `inc/slider.php`
- Modify: `shortcodes.php` (require `inc/slider.php`, `ILUS_VERSION` 1.1.0), `inc/helpers.php` (add `slider`, `slide`, `text_slider`, `text_slide` to `ilus_shortcodes()`; register style+script handle `iluhin-slider` for `assets/slider.css|js`, script `in_footer`; create empty `assets/slider.css` and `assets/slider.js` so handles resolve)
- Test: `tests/selfcheck.php`

**Interfaces:**
- Produces: `ilus_icons(): array` (name => inner SVG markup, 16 names from the spec); `ilus_icon( string $name ): string` (full `<svg class="ilus-icon" viewBox="0 0 24 24" aria-hidden="true">…</svg>` or ''); `ilus_slider( $atts, $content, $tag )`, `ilus_slide( $atts, $content, $tag )` (pushes to `$GLOBALS['ilus_slides']` stack top, returns ''); `ilus_slider_media( string $ids ): array` of items `array( 'type' => 'image'|'video'|'youtube', 'html' => string, 'thumb' => string url, 'caption' => string )`; `ilus_slider_nav( array $a, array $items ): string` (shared arrows/dots/thumbs/bars/play markup); `ilus_slider_assets()`.
- Markup contract for Task 4 (JS/CSS): root `<section class="ilus-slider ilus-slider--{view} ilus-slider--{arrow_style}" data-ilus-slider data-view data-autoplay="{ms or 0}" data-loop="1|0" aria-roledescription="карусель" aria-label style="--ilus-sl-ratio;--ilus-sl-radius;--ilus-sl-acc;--ilus-sl-arrow-bg;--ilus-sl-arrow;--ilus-sl-dot;--ilus-sl-bg">`; inside `.ilus-slider__frame` > `.ilus-slider__track` > `.ilus-slider__slide[role=group][aria-roledescription=слайд][aria-label="N из M"]` (each may hold `.ilus-slider__cap`); controls rendered with `hidden`: `button.ilus-slider__prev`, `button.ilus-slider__next`, `.ilus-slider__dots` of `button.ilus-slider__dot` (or `.ilus-slider__count` for numbers), `.ilus-slider__thumbs` of `button.ilus-slider__thumb`, `.ilus-slider__bars` of `span.ilus-slider__bar > i` (stories), `button.ilus-slider__play` when autoplay. Dots style class `ilus-slider--dots-lines|numbers|none`, captions off adds `ilus-slider--nocap`, fit contain adds `ilus-slider--contain`. YouTube facade: `<button class="ilus-yt" data-ilus-yt="{id}" aria-label="Смотреть видео"><img src="{poster}" alt="" loading="lazy"></button>`.

- [ ] **Step 1: Write failing tests.** Create two attachments in the test itself with `wp_insert_attachment()` (one `image/jpeg` with a generated 4x4 file via `wp_upload_bits` + `wp_generate_attachment_metadata`, one `video/mp4` record), delete them at the end with `wp_delete_attachment( $id, true )`.

```php
$s = do_shortcode( "[ilu_slider ids=\"$img,$vid,999999\"][ilu_slide src=\"https://youtu.be/dQw4w9WgXcQ\" caption=\"Ролик\"][/ilu_slider]" );
$check( 'slider has three slides, bad id skipped', 3 === substr_count( $s, 'ilus-slider__slide' ) );
$check( 'video attachment becomes a video tag', false !== strpos( $s, '<video' ) && false !== strpos( $s, 'playsinline' ) );
$check( 'youtube slide is a facade, no iframe', false !== strpos( $s, 'data-ilus-yt="dQw4w9WgXcQ"' ) && false === strpos( $s, '<iframe' ) );
$check( 'slides labelled N of M', false !== strpos( $s, 'aria-label="3 из 3"' ) );
$check( 'unknown view falls back to classic', false !== strpos( do_shortcode( "[ilu_slider ids=\"$img\" view=\"cube\"]" ), 'ilus-slider--classic' ) );
$check( 'stories defaults to portrait and autoplay', 1 === preg_match( '#--ilus-sl-ratio:9 ?/ ?16#', do_shortcode( "[ilu_slider ids=\"$img\" view=\"stories\"]" ) ) && false !== strpos( do_shortcode( "[ilu_slider ids=\"$img\" view=\"stories\"]" ), 'data-autoplay="5000"' ) );
$check( 'slider colour hex only', false === strpos( do_shortcode( "[ilu_slider ids=\"$img\" accent=\"url(x)\"]" ), 'url(x)' ) );
$check( 'su_slider media source maps to ids', 1 === substr_count( do_shortcode( "[su_slider source=\"media: $img\" autoplay=\"3000\"]" ), 'ilus-slider__slide' ) && false !== strpos( do_shortcode( "[su_slider source=\"media: $img\" autoplay=\"3000\"]" ), 'data-autoplay="3000"' ) );
$check( 'su_slider autoplay 0 is off', false !== strpos( do_shortcode( "[su_slider source=\"media: $img\" autoplay=\"0\"]" ), 'data-autoplay="0"' ) );
$check( 'unsupported su source: note for editors only', false !== strpos( do_shortcode( '[su_slider source="posts: recent"]' ), 'ilus-error' ) ); // run as admin
$check( 'empty slider renders no section', false === strpos( do_shortcode( '[ilu_slider ids="999999"]' ), '<section' ) );
$check( 'slide stack empty after use', empty( $GLOBALS['ilus_slides'] ) );
$check( 'icon set has 16 icons', 16 === count( ilus_icons() ) && '' === ilus_icon( 'nope' ) );
```

- [ ] **Step 2: Run selfcheck.** Expected: new checks FAIL (fatal on undefined function is acceptable as the failing state; then add the require first so failures are reported per check).
- [ ] **Step 3: Implement** `inc/slider.php` per spec section 1 (attribute table, defaults, ratio map `16:9`→`16 / 9` etc., `interval` seconds → `data-autoplay` ms, `autoplay="no"` → 0; stories: `autoplay` defaults to yes and `ratio` to `9:16` only when the attribute is absent from `$atts`). Images via `wp_get_attachment_image( $id, 'large', false, array( 'loading' => $i ? 'lazy' : 'eager' ) )`; thumbnails `wp_get_attachment_image_url( $id, 'thumbnail' )`; video poster from `get_post_thumbnail_id( $id )`. Video file slides from `[ilu_slide src]` by extension `mp4|webm|mov`. `su_` handling only when the tag starts with `su_`. Editor note text: `[ilu_slider]: нет слайдов` / `[su_slider]: источник «posts» не поддерживается`, only for `current_user_can( 'edit_posts' )`.
- [ ] **Step 4: Run selfcheck.** Expected: all passed.
- [ ] **Step 5: Commit** `feat(shortcodes): media slider markup and icon set`.

### Task 3: Text slider markup

**Files:**
- Modify: `inc/slider.php`
- Test: `tests/selfcheck.php`

**Interfaces:**
- Consumes: `ilus_icon()`, `ilus_slider_nav()`, `ilus_slider_assets()` from Task 2.
- Produces: `ilus_text_slider( $atts, $content, $tag )`, `ilus_text_slide( $atts, $content, $tag )` (stack `$GLOBALS['ilus_text_slides']`). Root uses the same contract as Task 2 with extra class `ilus-slider--text ilus-slider--{single|cards}`, `--ilus-sl-per:{1-3}`, `--ilus-ts-bg`, `--ilus-ts-color`, `--ilus-ts-icon`, `ilus-slider--align-left`, `ilus-slider--icon-circle|square|none`; slide body: `.ilus-ts__media` (icon svg or round `img`), `.ilus-ts__title`, `.ilus-ts__text`, `.ilus-ts__caption`.

- [ ] **Step 1: Write failing tests:**

```php
$t = do_shortcode( '[ilu_text_slider view="cards" per_view="9" icon_color="#ff0000"][ilu_text_slide icon="star" title="Игорь" caption="Кафе"]Быстро[/ilu_text_slide][ilu_text_slide image="https://example.com/a.jpg" icon="star"]Удобно[/ilu_text_slide][/ilu_text_slider]' );
$check( 'text slider two slides', 2 === substr_count( $t, 'ilus-slider__slide' ) );
$check( 'icon svg rendered', 1 === substr_count( $t, '<svg class="ilus-icon' ) );
$check( 'image overrides icon', false !== strpos( $t, 'src="https://example.com/a.jpg"' ) );
$check( 'per_view clamped to 3', false !== strpos( $t, '--ilus-sl-per:3' ) );
$check( 'caption and title escaped and shown', false !== strpos( $t, 'ilus-ts__caption">Кафе' ) && false !== strpos( $t, 'ilus-ts__title">Игорь' ) );
$check( 'text slide stack empty', empty( $GLOBALS['ilus_text_slides'] ) );
```

- [ ] **Step 2: Run selfcheck.** Expected: FAIL.
- [ ] **Step 3: Implement** per spec section 2 (`interval` default 6, `image` accepts attachment id or URL via `esc_url`).
- [ ] **Step 4: Run selfcheck.** Expected: all passed.
- [ ] **Step 5: Commit** `feat(shortcodes): text slider`.

### Task 4: Slider engine and styles

**Files:**
- Create content of: `assets/slider.js`, `assets/slider.css`
- Test: a scratch page in Playground (not committed) with: classic + thumbs + thumbs-side + carousel + stories sliders (2 photos, 1 video file, 1 YouTube each), one text slider per view, plus a tabs block.

**Interfaces:**
- Consumes: markup contract from Tasks 2-3.
- Produces: nothing for PHP; `assets/slider.js` self-initialises every `[data-ilus-slider]` on `DOMContentLoaded` (script is in footer: run immediately).

- [ ] **Step 1: Write the scratch page** via WP-CLI-less Playground: create a draft post containing the shortcodes (through the selfcheck-style PHP file in the scratchpad mounted into Playground, or the editor).
- [ ] **Step 2: Implement `slider.js`**: one `init(root)` per slider. Track scroll-snap views: active index from an `IntersectionObserver` on slides (threshold 0.6, root = track); `go(i)` uses `slide.scrollIntoView({ inline: 'center'|'start', block: 'nearest', behavior })` without scrolling the page vertically (use `track.scrollTo({ left })` computed from `offsetLeft`). Stories: absolute stacked slides, `is-active` class, bars fill with CSS animation of duration = interval or `video.duration`, pointer events: tap < 250 ms on left third prev / else next, hold ≥ 250 ms pauses, horizontal swipe > 50 px. Autoplay: `setTimeout` chain, paused by `pointerenter`, `focusin`, any playing video in root, `document.hidden`; disabled when `matchMedia('(prefers-reduced-motion: reduce)')` matches; `.ilus-slider__play` toggles and updates its `aria-label` ("Пауза" / "Запустить"). On slide change: pause every `<video>` not in the active slide; `postMessage('{"event":"command","func":"pauseVideo","args":""}', '*')` to their YouTube iframes. YouTube facade click → replace with iframe `https://www.youtube-nocookie.com/embed/{id}?autoplay=1&enablejsapi=1&rel=0` (title "Видео YouTube"). Keyboard: Left/Right/Home/End on root `keydown`. Reveal `hidden` controls on init; arrows `disabled` at ends when `data-loop="0"`; update `aria-current="true"` on the active dot/thumb, keep thumbs row scrolled to the active thumb.
- [ ] **Step 3: Implement `slider.css`** for all views and the text slider per spec (scroll-snap `x mandatory`, hidden scrollbar, `aspect-ratio: var(--ilus-sl-ratio)`, arrows 44px, focus ring in `--ilus-sl-acc`, carousel slide width 72% with neighbours `opacity:.5; scale:.9`, thumbs-side grid `1fr 18%` falling to under-frame below 768px, stories max-width 420px with bars top and caption gradient, cards view `flex: 0 0 calc((100% - gaps) / var(--ilus-sl-per))` with 2 / 1 per view at 1024 / 768 px, reduced-motion rules).
- [ ] **Step 4: Browser check in Playground at 1440 and 375 (touch emulation via mobile preset):** each view: arrows, dots, thumbs, keyboard, swipe, loop on/off, autoplay pauses on hover and resumes; video pauses when leaving its slide (check `video.paused` via javascript_tool); YouTube facade loads iframe only on click; two sliders independent; tabs still switch; no horizontal page scroll (`document.documentElement.scrollWidth === innerWidth`); no console errors. Expected: all hold.
- [ ] **Step 5: Commit** `feat(shortcodes): slider engine and views`.

### Task 5: Builder schema

**Files:**
- Create: `inc/schema.php` (required from `shortcodes.php` only when `is_admin() || wp_doing_ajax()`)
- Test: `tests/selfcheck.php`

**Interfaces:**
- Produces: `ilus_schema_groups(): array` (`text` => 'Текст', `blocks` => 'Блоки', `toggles` => 'Раскрывающиеся', `media` => 'Медиа', `actions` => 'Действия'); `ilus_schema(): array` tag (without prefix) => `array( 'title', 'group', 'icon' (dashicon name without `dashicons-`), 'desc', 'fields' => array( name => field ), 'content' => string|false, 'child' => array( 'tag', 'title', 'fields', 'content', 'items' => int ) | absent )`. Field keys: `type` (text|textarea|number|select|toggle|color|url|media|image|icon), `label`, `default` (string), optional `hint`, `options` (value => label), `min`, `max`, `step`, `unit`, `multiple` (bool), `library` ('image'|'video'|'image,video').
- 21 entries in the spec's group order; existing shortcodes take fields from their current `ilus_atts()` defaults in `inc/*.php` (skip `class` and Shortcodes Ultimate-only leftovers that do nothing).

- [ ] **Step 1: Write failing tests:**

```php
$schema = ilus_schema();
$check( 'schema has 21 entries', 21 === count( $schema ) );
$bad = array();
foreach ( $schema as $tag => $e ) {
	if ( ! shortcode_exists( 'ilu_' . $tag ) || ! isset( ilus_schema_groups()[ $e['group'] ] ) ) { $bad[] = $tag; }
	if ( isset( $e['child'] ) && ! shortcode_exists( 'ilu_' . $e['child']['tag'] ) ) { $bad[] = $tag . '>child'; }
	$fields = $e['fields'] + ( isset( $e['child'] ) ? $e['child']['fields'] : array() );
	foreach ( $fields as $name => $f ) {
		if ( 'select' === $f['type'] && ! isset( $f['options'][ $f['default'] ] ) ) { $bad[] = "$tag.$name"; }
	}
}
$check( 'schema tags registered, groups known, select defaults valid', array() === $bad );
$check( 'slider schema has media and five views', 'media' === $schema['slider']['fields']['ids']['type'] && 5 === count( $schema['slider']['fields']['view']['options'] ) );
```

- [ ] **Step 2: Run selfcheck.** Expected: FAIL.
- [ ] **Step 3: Implement `inc/schema.php`.** Russian labels and hints, short.
- [ ] **Step 4: Run selfcheck.** Expected: all passed.
- [ ] **Step 5: Commit** `feat(shortcodes): builder schema`.

### Task 6: Builder server side (enqueue, preview, block, media button)

**Files:**
- Create: `inc/builder.php` (required from `shortcodes.php` when `is_admin() || wp_doing_ajax()`), `assets/block.js` (stub registering the block; finished in Task 8)
- Test: `tests/selfcheck.php`

**Interfaces:**
- Consumes: `ilus_schema()`, `ilus_schema_groups()`, `ilus_icons()`.
- Produces: `ilus_builder_enqueue( string $mode )` (`'editor'|'reference'`; enqueues `wp_enqueue_media()`, style `ilus-builder` = `assets/builder.css`, script `ilus-builder` = `assets/builder.js`, localized `ILUS_BUILDER = { schema, groups, icons (name => svg), ajax, nonce ('ilus_preview'), mode }`); `ilus_render_own( string $code ): string` (runs `do_shortcode` with `$GLOBALS['shortcode_tags']` temporarily filtered to tags starting `ilu_` plus `su_` tags whose callback starts with `ilus_`; restores in `finally`-equivalent); `ilus_preview_document( string $html ): string` (full HTML: theme stylesheet — `ILUHIN_URI . '/assets/css/main.css'` when `defined('ILUHIN_URI')`, else `get_stylesheet_uri()` — then the styles and footer scripts the render enqueued, printed by `wp_print_styles()`/`wp_print_scripts()` for handles in `wp_styles()->queue`/`wp_scripts()->queue`, body `<div class="prose">`); AJAX `wp_ajax_ilus_preview` (POST `code`, `check_ajax_referer( 'ilus_preview' )`, `current_user_can( 'edit_posts' )`, `wp_kses_post` when `! current_user_can( 'unfiltered_html' )`, responds `wp_send_json_success( array( 'html' => ... ) )`). Hooks: `admin_enqueue_scripts` on `post.php`/`post-new.php` for `edit_posts` users → `ilus_builder_enqueue( 'editor' )`; `media_buttons` → `<button type="button" class="button ilus-builder-open" data-ilus-builder>Шорткод</button>` (dashicon `editor-code`); `init` → `register_block_type( 'iluhin/shortcode', array( 'editor_script' => 'ilus-block' ) )` with `ilus-block` deps `wp-blocks, wp-element, wp-block-editor, wp-components, wp-data, ilus-builder`.

- [ ] **Step 1: Write failing tests:**

```php
$check( 'preview renders only own tags', false !== strpos( ilus_render_own( '[ilu_label]x[/ilu_label] [gallery]' ), '[gallery]' ) && false !== strpos( ilus_render_own( '[ilu_label]x[/ilu_label]' ), 'ilus-label' ) );
$check( 'shortcode tags restored after preview', shortcode_exists( 'gallery' ) );
$check( 'preview document links module css', false !== strpos( ilus_preview_document( ilus_render_own( '[ilu_spoiler]x[/ilu_spoiler]' ) ), 'shortcodes.css' ) );
$check( 'block registered', WP_Block_Type_Registry::get_instance()->is_registered( 'iluhin/shortcode' ) );
// endpoint guard: nonce missing
$_POST = array( 'code' => '[ilu_label]x[/ilu_label]' );
$check( 'preview needs a nonce', false === check_ajax_referer( 'ilus_preview', false, false ) );
```

(selfcheck loads `wp-load.php` without admin; `require_once` `inc/schema.php` and `inc/builder.php` at the top of the builder section if their functions are missing.)

- [ ] **Step 2: Run selfcheck.** Expected: FAIL.
- [ ] **Step 3: Implement `inc/builder.php`** and a minimal `assets/block.js` that registers the block with title "Шорткод ILUHIN", icon `editor-code`, keywords `['шорткод','shortcode','iluhin']`, `save: () => null`, edit = placeholder text only.
- [ ] **Step 4: Run selfcheck.** Expected: all passed.
- [ ] **Step 5: Commit** `feat(shortcodes): builder endpoint, block and media button`.

### Task 7: Builder window

**Files:**
- Create content of: `assets/builder.js`, `assets/builder.css`

**Interfaces:**
- Consumes: `ILUS_BUILDER` from Task 6.
- Produces: `window.IlusBuilder.open( { tag?: string, onInsert?: (code: string) => void } )`. Without `onInsert` the Insert button is hidden. Also binds clicks on `[data-ilus-builder]` (classic media button: inserts with `wp.media.editor.insert( code )`) and `[data-ilus-builder-tag]` (reference page: opens on that tag, copy only).

- [ ] **Step 1: Implement `builder.js`**: one `<dialog class="ilb">` created on first open. List view: header title + search + close, groups with tile buttons (dashicon + title), search filters by title/desc (case-insensitive), Enter opens the only match. Form view: breadcrumb "Все шорткоды / {title}" + desc; left form generated from fields (labels with `for`, hints); `media` field opens `wp.media({ multiple, library: { type } })` and shows thumbnails with remove buttons; `color` = `<input type=color>` plus "По умолчанию" (empty value not written); `icon` = grid of icon buttons; child list with Добавить / Удалить / Выше / Ниже and collapsible items titled by their first text field. Code builder: `[ilu_{tag} k="v"…]content[/ilu_{tag}]`, attributes equal to default omitted, values: `"` → `”`, `[` → `(`, `]` → `)`; self-closing when `content === false` and no children. Right side: preview iframe `sandbox="allow-scripts"`, `srcdoc` from the AJAX answer, debounced 300 ms, old render kept until the new one arrives, error text "Предпросмотр недоступен" on failure; read-only code box under it. Footer: Вставить (primary), Скопировать ("Скопировано" for 2 s), Сбросить. Escape closes; focus returns to the opener.
- [ ] **Step 2: Implement `builder.css`** in the ILUHIN admin look with the Global Constraints tokens, scoped to `.ilb`; ≤ 782px the preview stacks under the form.
- [ ] **Step 3: Browser check in Playground (reference page wired in Task 8 is not needed yet; open from the block editor console with `IlusBuilder.open()`):** tiles grouped, search, every one of 21 entries opens and previews without console errors; slider media picker adds photo and video; child add/remove/reorder; Review Focus 3 title `Скидка "50%" [до мая]` yields a shortcode whose preview shows the title; reset; copy. 1440 and 375.
- [ ] **Step 4: Commit** `feat(shortcodes): builder window with live preview`.

### Task 8: Entry points and reference page

**Files:**
- Modify: `assets/block.js`, `inc/admin.php`

**Interfaces:**
- Consumes: `IlusBuilder.open`, `ilus_builder_enqueue`.

- [ ] **Step 1: Finish `block.js`**: edit renders `wp.components.Placeholder` (label "Шорткод ILUHIN", instructions "Выберите шорткод и настройте его в окне с предпросмотром.") with a `Button` "Выбрать шорткод" calling `IlusBuilder.open({ onInsert: code => replaceBlocks(clientId, createBlock('core/shortcode', { text: code })) })`; opens automatically once when the block is inserted.
- [ ] **Step 2: Reference page** (`inc/admin.php`): add entries for Слайдер, Слайдер текста and the new spoiler/accordion options to `ilus_reference()`; each card gets a ghost button "Открыть в конструкторе" with `data-ilus-builder-tag="{tag}"`; call `ilus_builder_enqueue( 'reference' )` in the page's `admin_print_styles` hook (and enqueue `iluhin-slider` so slider demos work).
- [ ] **Step 3: Browser check:** block editor: insert block via `/шорткод`, window opens, insert a slider → a Shortcode block with the code; post preview shows the slider. Reference page: button opens the right shortcode, no Insert button, copy works. Classic editor: install Classic Editor in Playground if available offline, else call the media button markup check via selfcheck-free manual HTML check and note it as unverified.
- [ ] **Step 4: Commit** `feat(shortcodes): builder from block editor, classic editor and reference page`.

### Task 9: Review, deploy, notes

- [ ] **Step 1:** Run full selfcheck; run `php -n -l` on every changed PHP file with `C:/Users/me/OneDrive/Other/sites/php-8.5.8/php.exe`. Expected: all passed, no syntax errors.
- [ ] **Step 2:** Dispatch code-reviewer and security-reviewer on the branch diff since the spec commit; fix CRITICAL/HIGH.
- [ ] **Step 3:** Update `docs/plugin-admin-design.md` only if the builder introduced a component other plugins should reuse (otherwise skip).
- [ ] **Step 4:** Push `prototype`; watch the deploy run (`gh run list --repo iluhin/iluh.in`, `gh run watch`); check live `assets/slider.js` returns 200 and `tests/` 404.
- [ ] **Step 5:** Update memory file with the builder's existence and entry points.

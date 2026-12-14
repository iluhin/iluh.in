# Shortcode builder, media slider, text slider, styled spoilers: design

Date: 2026-12-14. Module: `plugins/iluhin-tools/modules/shortcodes` (required module of ILUHIN TOOLS, prefix `ilus`).

## Intent

The site owner writes posts and pages with the module's shortcodes but has to remember tags and attributes (the reference page only lists examples). They want what Shortcodes Ultimate gave them: pick a shortcode from groups, set it up in a form, see it live, insert it. On top of that they want three things the module lacks:

1. A media slider that scrolls photos and video, with buttons and touch navigation, and several looks: from classic (arrows left/right, dots under the picture that show how many items there are) through thumbnails under or beside the picture to one unique look of our own.
2. A text slider (testimonials, theses) where each slide can have an icon and a caption.
3. Spoiler and accordion with real styling. Both shortcodes exist (`[ilu_spoiler]`, `[ilu_accordion]`) but have one look.

Each of the three gets settings for its elements and colours. The builder must make all of this usable without reading docs.

## Goals

- `[ilu_slider]` with five views, photo + video, arrows, dots, thumbnails, keyboard, swipe, autoplay.
- `[ilu_text_slider]` with icon, title, caption per slide, two views, colours.
- `[ilu_spoiler]` / `[ilu_accordion]`: styles, icons, colours, "only one open" switch.
- Builder window: groups, search, tile grid; on pick, a settings form on the left and a live preview on the right; Insert, Copy, Reset.
- Builder opens from the block editor, the classic editor and the reference page.

## Non-goals

- New colour or style options for the other 18 shortcodes. The user chose "new three first"; others come as a separate step. In the builder they get forms for the attributes they already have.
- Editing an already inserted shortcode through the builder (parsing it back into the form).
- Slider libraries, a build step, React/JSX source.
- Saving builder presets ("Шаблоны" in Shortcodes Ultimate).
- Infinite-clone looping; loop means "after the last comes the first".

## Anti-goals (a failure even if it works)

- Old content changes look: a spoiler or accordion with no new attributes must render byte-identical markup to today. This includes old `[su_spoiler]` content with Shortcodes Ultimate values such as `style="fancy"` or `icon="plus"`: today those render the default look, and they keep it.
- A page without a slider loads slider JS or CSS.
- The builder looks like a copy of Shortcodes Ultimate. It uses the ILUHIN admin look (tokens from `docs/plugin-admin-design.md`).
- Video keeps playing in a slide the visitor has left.
- Any external request on page load that the visitor did not ask for beyond what `[ilu_youtube]` already does (YouTube poster image from `i.ytimg.com` is allowed, iframe only after click).

## Constraints

- PHP 7.4+, vanilla JS (ES2020, no transpile), no dependencies, no build. Same as the rest of the plugin.
- The module must work when the ILUHIN TOOLS plugin is inactive (the theme boots required modules from `loader.php`). So the builder cannot depend on `iluhin-tools-admin` kit files or `iluhin_tools_*` functions; it ships its own CSS with the kit's tokens copied (`#ffb627` accent, ink `#18191c`, soft `#50545b`, dim `#7a7e85`, line `#e3e5e9`, bg `#f4f5f7`, dark `#151517`, radius 14px).
- UI strings in Russian, code/comments/docs in English.
- Colour attributes accept only hex (`ilus_color()`); numbers go through `ilus_int()`; every attribute is escaped on output. Empty colour = theme variable.
- Front assets load only where the shortcode renders (existing `ilus_assets()` pattern, plus new handles for the slider).
- The theme shows post text inside `.prose`; front colours come from theme variables (`--acc`, `--ink`, `--line`, `--bg2`, ...) through the `--ilus-*` fallbacks already in `shortcodes.css`.
- `prefers-reduced-motion`: no autoplay, no slide animation.
- Accessibility: buttons are `<button>` with Russian `aria-label`, 44px touch targets, visible focus in accent.

## Approaches considered

- **A. Own slider on native CSS scroll-snap + small JS (picked by the user).** Swipe is the browser's own scrolling, JS adds arrows, dots, thumbnails, autoplay, keyboard and the stories view. About 8-10 KB, loaded only with a slider. Fits the "no dependencies" rule; tabs and lightbox are built the same way.
- B. Splide (~30 KB). Ready thumbnails and carousel, but stories would still be custom and its CSS must be bent to our colours; one more thing to update.
- C. Swiper (~140 KB). Most effects, too heavy for a personal site; stories still custom.

## Design

### 1. Media slider `[ilu_slider]`

Slides come from two sources, in this order:

1. `ids="12,15,40"`: media library attachments. Images render with `wp_get_attachment_image()` (srcset, `loading="lazy"` except the first). Video attachments (`video/*` mime) render as `<video controls playsinline preload="metadata">` with the attachment's featured image as `poster` when it has one. Caption = attachment caption.
2. Child `[ilu_slide src="..." caption="..." alt="..." poster="..."]`: `src` is an image URL, a video file URL (by extension mp4/webm/mov) or a YouTube URL (`ilus_youtube_id()`). YouTube slides are a facade: poster (`poster` attribute or `https://i.ytimg.com/vi/<id>/hqdefault.jpg`) with a play button; click swaps in the `youtube-nocookie` iframe with `enablejsapi=1`.

Attributes (default first):

| Attribute | Values | Notes |
|---|---|---|
| `view` | `classic`, `thumbs`, `thumbs-side`, `carousel`, `stories` | unknown value -> `classic` |
| `ratio` | `16:9`, `4:3`, `3:2`, `1:1`, `4:5`, `9:16` | frame aspect ratio; `stories` defaults to `9:16` when ratio is not given |
| `fit` | `cover`, `contain` | how media fills the frame; `contain` shows bars in `background` |
| `radius` | 0-40, default 14 | px |
| `arrows` | `yes`, `no` | |
| `arrow_style` | `circle`, `square`, `bare` | bare = icon only with shadow |
| `dots` | `dots`, `lines`, `numbers`, `none` | numbers = "3 / 8" counter; ignored in `stories` (has its own bars) |
| `autoplay` | `no`, `yes` | |
| `interval` | 2-30, default 5 | seconds per photo |
| `loop` | `yes`, `no` | |
| `captions` | `yes`, `no` | caption bar over the bottom of the slide |
| `accent` | hex | active dot, thumbnail ring, stories bars, focus; default theme accent |
| `arrow_bg`, `arrow_color` | hex | default glass dark / white |
| `dot_color` | hex | inactive dots |
| `background` | hex | frame background (for `contain`), default `#000` |
| `title` | text | `aria-label` of the region, default "Слайдер" |
| `class` | text | extra classes |

Views:

- **classic**: one slide in the frame; arrows over the left and right edges, vertically centred; dots (or lines / counter) centred under the frame.
- **thumbs**: classic frame plus a row of thumbnails under it, scrollable sideways; the active one has an accent ring; clicking a thumbnail goes to its slide. Video and YouTube thumbnails carry a small play mark.
- **thumbs-side**: thumbnails in a column to the right of the frame (frame ~80% width); under 768px they move under the frame as in `thumbs`.
- **carousel**: the active slide is ~72% wide in the centre, neighbours peek on both sides at reduced opacity and scale; click on a neighbour goes to it.
- **stories** (our unique view): a portrait frame (9:16 by default, max-width ~420px, centred). Segmented progress bars on top, one per slide, the current one filling over `interval` seconds (for a video file: over its duration, advancing on `ended`). Tap the left third = previous, the rest = next; press-and-hold pauses; swipe also works. Caption sits at the bottom over a dark gradient. Autoplay is on by default in this view (`autoplay` attribute still turns it off). YouTube slides in stories do not auto-advance (no end event without the full API): their bar fills when visited and waits for a tap.

Behaviour (all views):

- Markup: `<section class="ilus-slider ilus-slider--<view>" aria-roledescription="карусель" aria-label="...">`, track `<div class="ilus-slider__track">` of `<div role="group" aria-roledescription="слайд" aria-label="N из M">`. Without JS the track is a scroll-snap strip that swipes and scrolls; arrows/dots are rendered hidden and revealed by JS.
- Swipe and trackpad: native horizontal scroll with `scroll-snap-type: x mandatory` (classic, thumbs, thumbs-side, carousel). JS reads the active slide from scroll position (IntersectionObserver or `scrollend`) and keeps dots/thumbnails/aria in step. Stories uses a stacked frame (only the current slide visible, fade) and pointer events for tap/hold/swipe.
- Arrows and dots call `scrollTo`/`scrollIntoView` with smooth behaviour (instant under reduced motion). With `loop="no"` the arrow at an end is disabled; with `loop="yes"` next from the last goes to the first.
- Keyboard: Left/Right when focus is inside the slider; Home/End.
- Autoplay pauses on hover, on focus inside, while any video in the slider plays, while the tab is hidden, and is off entirely under reduced motion. A visible pause/play button appears when autoplay is on (WCAG 2.2.2).
- Leaving a slide pauses its `<video>` and sends `pauseVideo` to its YouTube iframe via `postMessage`.
- Several sliders on one page work independently. Script: `assets/slider.js`, style: `assets/slider.css`, registered as `iluhin-slider` and enqueued by the shortcode only.
- Empty slider (no valid ids/slides): editors see the `ilus-error` note as `[ilu_youtube]` does; visitors see nothing.

Old Shortcodes Ultimate content: `[su_slider source="media: 1,2,3" autoplay="3000"]` maps `source="media: ..."` to `ids` and a numeric `autoplay` >= 1000 to `autoplay="yes"` + `interval=ms/1000`; `autoplay="0"` or `"no"` is off. Other sources (`posts:`, `category:`, `taxonomy:`, `dir:`) are not supported: editors see an `ilus-error` note naming the unsupported source, visitors see nothing (today, with Shortcodes Ultimate off, such a tag prints as raw text). `su_carousel` is not handled. Other su_slider attributes are ignored. The live content is not visible from here, so which sources it uses is unknown.

In the builder, library media (`ids`) and YouTube/URL slides are two separate lists, shown in that order; they cannot be interleaved (builder's call).

### 2. Text slider `[ilu_text_slider]` + `[ilu_text_slide]`

```
[ilu_text_slider view="single" icon_color="#ffb627"]
[ilu_text_slide icon="quote" title="Игорь" caption="Директор кафе"]Сайт сделали за неделю.[/ilu_text_slide]
[ilu_text_slide image="45" caption="Анна, фотограф"]Удобно править самой.[/ilu_text_slide]
[/ilu_text_slider]
```

Slide attributes: `icon` (name from the built-in set or empty), `image` (attachment id or URL; shown round, overrides `icon`), `title` (bold line, optional), `caption` (small line under the text, e.g. name and role). Content = the text (may contain simple formatting).

Slider attributes:

| Attribute | Values | Notes |
|---|---|---|
| `view` | `single`, `cards` | single: one slide, large centred text; cards: 1-3 cards visible |
| `per_view` | 1-3, default 3 | cards view only; 2 under 1024px, 1 under 768px |
| `align` | `center`, `left` | |
| `icon_shape` | `circle`, `square`, `none` | plate behind the icon |
| `arrows`, `arrow_style`, `dots`, `autoplay`, `interval`, `loop` | as in the media slider | `interval` default 6 |
| `background` | hex | slide/card background; default theme `--bg2` |
| `color` | hex | text colour |
| `icon_color` | hex | icon colour; default accent |
| `accent` | hex | dots, arrows hover, focus |
| `radius` | 0-40, default 14 | card corners |
| `class` | | |

Built-in icon set (inline SVG, 24px grid, stroke `currentColor`), about 16 names: `quote`, `star`, `heart`, `check`, `bolt`, `bulb`, `chat`, `user`, `rocket`, `award`, `clock`, `shield`, `phone`, `mail`, `globe`, `code`. Lives in one PHP function (`ilus_icons()`) used by the shortcode and passed to the builder's icon picker.

Uses the same JS engine and CSS file as the media slider (no video logic needed). Swipe, arrows, dots, keyboard and autoplay behave the same. Without JS it is a scroll-snap strip.

### 3. Spoiler and accordion

New `[ilu_spoiler]` attributes (all optional; with none given the output is exactly today's):

| Attribute | Values | Notes |
|---|---|---|
| `style` | `default`, `line`, `card`, `glass`, `glass-dark` | default = current bordered look; line = only a bottom rule, no box; card = white card with soft shadow; glass = translucent light with blur; glass-dark = dark translucent with light text |
| `icon` | `chevron`, `plus`, `arrow`, `none` | chevron = current; plus turns into minus when open |
| `icon_pos` | `left`, `right` | current = left |
| `title_color`, `title_bg` | hex | header text / background |
| `body_color`, `body_bg` | hex | content text / background |
| `accent` | hex | icon and focus ring |
| `radius` | 0-40 | |

Only the values above are recognised. Shortcodes Ultimate values (`fancy`, `simple`, `plus-circle`, `caret`, ...) and any unknown value fall back to the defaults, so old posts keep today's look (builder's call, see the anti-goals). Of the names both plugins share, `icon="plus"` and `icon="arrow"` would restyle old su content, so the new `style`/`icon` values take effect only on `ilu_` tags; on `su_` tags the attributes are ignored as today.

`[ilu_accordion]` gets:

- `single` (`yes` default = today's "one open at a time" via the shared `name`; `no` drops `name` so several can be open).
- `gap` (0-40 px between items; default = today's 10px).
- The same `style`, `icon`, `icon_pos`, colour and `radius` attributes as the spoiler, acting as defaults for every spoiler inside (passed through a stack like the existing accordion name). An attribute on a single spoiler wins.

Open/close animates height where the browser supports `::details-content` / `interpolate-size`; elsewhere it opens instantly. No JS.

### 4. Builder ("Вставить шорткод")

**Schema.** One PHP function `ilus_schema()` describes every shortcode shown in the builder: tag, title, group, dashicon, one-line description, fields, content (default text, or none for self-closing tags), and for container shortcodes a child definition (child tag, its fields and content, item title for the list, initial items). The JS builds forms from it; nothing about individual shortcodes is hard-coded in JS.

Field types: `text`, `textarea`, `number` (min, max, step, unit), `select` (options value => label), `toggle` (yes/no), `color` (native colour input plus a "По умолчанию" clear button; empty = not written), `url`, `media` (attachment ids through `wp.media`, `multiple`, `library` image/video), `image` (one attachment), `icon` (picker from `ilus_icons()`). Each field has a label and an optional hint.

Groups and entries (21 tiles):

- Текст: Заголовок, Выделение, Метка, Буквица, Цитата, Список, Подсказка
- Блоки: Блок с заголовком, Заметка, Разделитель, Отступ, Колонки (row + column children)
- Раскрывающиеся: Вкладки (tabs + tab children), Спойлер, Аккордеон (accordion + spoiler children)
- Медиа: Слайдер, Слайдер текста (text_slider + text_slide children), Видео YouTube, Лайтбокс
- Действия: Кнопка, Обсудить проект

Existing shortcodes get fields only for attributes they already support (listed in `ilus_reference()` today). Child tags (`tab`, `column`, `slide`, `text_slide`) are not separate tiles.

**Window.** A `<dialog>` (Escape closes, focus stays inside), about 1200px wide and 90vh tall, in the ILUHIN admin look:

```
+--------------------------------------------------------------+
| Вставить шорткод                    [ Найти шорткод     ]  X |
+--------------------------------------------------------------+
| ТЕКСТ                                                        |
| [H Заголовок] [~ Выделение] [# Метка] [A Буквица] ...        |
| БЛОКИ                                                        |
| [] Блок с заголовком  [i Заметка] ...                        |
| ...                                                          |
+--------------------------------------------------------------+
```

After picking a tile:

```
+--------------------------------------------------------------+
| <- Все шорткоды / Слайдер            [ Найти шорткод     ]  X |
+---------------------------+----------------------------------+
| Слайды   [Выбрать медиа]  |  Предпросмотр                    |
| [img][img][vid] + YouTube |  +----------------------------+  |
| Вид  (o) Классика ...     |  |   live render (iframe)     |  |
| Пропорции [16:9 v]        |  +----------------------------+  |
| Акцент [#] По умолчанию   |                                  |
| ... (form scrolls)        |  [ilu_slider ids="..."] (code)   |
+---------------------------+----------------------------------+
| [Вставить]  [Скопировать]  [Сбросить]                        |
+--------------------------------------------------------------+
```

- Search filters tiles by title and description as you type; Enter on a single match opens it.
- Container shortcodes show their children as a list of collapsible items with "Добавить", "Удалить", "Выше", "Ниже"; each item has the child's fields and content.
- The generated shortcode is shown read-only under the preview. Attributes equal to their default are left out; a straight double quote inside a value is replaced by `”`, and `[` `]` by `(` `)`, because shortcode attributes cannot hold them.
- "Сбросить" returns the form to defaults. "Скопировать" copies the code and shows "Скопировано". "Вставить" inserts and closes. Where there is no editor (reference page) "Вставить" is hidden.
- Under 782px the preview goes under the form.

**Live preview.** On every change (debounced ~300 ms) the builder POSTs the shortcode to `admin-ajax.php?action=ilus_preview` (nonce, `edit_posts`). The server renders only this module's tags (`ilu_*` and the `su_*` aliases it owns; other plugins' shortcodes in the text are left as text) after `wp_kses_post()` when the user lacks `unfiltered_html`, wraps it in `<div class="prose">` and returns a full HTML document that links the active theme's main stylesheet (handle `iluhin` / `assets/css/main.css` when the Iluhin theme is active, else `get_stylesheet_uri()`), the module's CSS and the scripts the render enqueued. The builder shows it in `<iframe sandbox="allow-scripts" srcdoc="...">` (no same-origin: preview scripts cannot touch the admin). The previous render stays visible while the next loads.

**Where it opens.**

- Block editor: a block "Шорткод ILUHIN" (`iluhin/shortcode`, found in the inserter and by `/шорткод`). Its placeholder has a button "Выбрать шорткод" that opens the builder; "Вставить" replaces the placeholder with a core Shortcode block (`core/shortcode`) holding the code. Registered with plain `wp.blocks` / `wp.element.createElement`, no JSX.
- Classic editor and any editor with media buttons: a "Шорткод" button next to "Добавить медиафайл" (`media_buttons` action); "Вставить" uses `wp.media.editor.insert()` (works in visual and text modes).
- Reference page "Шорткоды": each card gets "Открыть в конструкторе"; the window opens straight on that shortcode, with Copy only. `wp_enqueue_media()` is called there so media fields work.

Files: `assets/builder.js`, `assets/builder.css`, `assets/block.js`, PHP in `inc/schema.php`, `inc/builder.php` (enqueues, media button, block, preview endpoint). Enqueued only on post edit screens (`post.php`, `post-new.php`) for users with `edit_posts`, and on the reference page.

### Files touched

- New: `inc/slider.php` (slider, slide, text slider, text slide, `ilus_icons()`), `inc/schema.php`, `inc/builder.php`, `assets/slider.js`, `assets/slider.css`, `assets/builder.js`, `assets/builder.css`, `assets/block.js`.
- Changed: `shortcodes.php` (requires, `ILUS_VERSION` 1.1.0), `inc/helpers.php` (register new tags and the `iluhin-slider` handles), `inc/layout.php` (spoiler/accordion), `assets/shortcodes.css` (spoiler styles), `inc/admin.php` (reference entries for the new shortcodes, "Открыть в конструкторе"), `tests/selfcheck.php`.
- `ILUHIN_TOOLS_VERSION` bump only if kit files change (they should not).

### Testing

- `tests/selfcheck.php` (run in Playground): spoiler with no new attributes renders exactly today's markup; accordion `single="no"` has no `name`; style/icon class mapping incl. su values; colours reject non-hex; slider from ids renders images and a `<video>` for a video attachment; slide with YouTube URL renders a facade, not an iframe; unknown view falls back to classic; su_slider `source="media: ..."` maps to ids; text slider renders icon SVG and image; every schema entry: tag is registered, every select default is one of its options, every child tag is registered; preview endpoint refuses without nonce/capability.
- Browser checks in Playground at 1440 and 375 px: each slider view with photos + a video + a YouTube slide (arrows, dots, thumbnails, keyboard, swipe via touch emulation, autoplay pause on hover, video pauses on leave, stories tap/hold); text slider both views; spoiler styles; builder from the block editor, classic editor (if installable in Playground) and reference page; preview updates; insert lands in the post; no horizontal scroll; no console errors.

## Left to the builder

- Exact CSS of each view and style within the tokens and the descriptions above.
- Thumbnail sizes, gradient strength under captions, how many items of a long thumbnail row are visible.
- JS structure inside `slider.js` and `builder.js`, as long as one engine serves both sliders.
- Russian copy of field labels and hints (short, plain, consistent with existing reference texts).
- Exact SVG paths of the icon set.

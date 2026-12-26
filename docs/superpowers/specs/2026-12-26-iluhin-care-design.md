# "Защита и SEO": a module of ILUHIN TOOLS for protection, SEO and clean-up

Decided by the owner on 2026-12-26: a module of ILUHIN TOOLS (`modules/care`), not a separate plugin.
The separate plugin ILUHIN CARE 0.1.0 was built and installed on iluh.in the same day; the module takes
over its settings, journal and file list, so functions, options and tables keep the `icr_` prefix.

## Intent

Replace Clearfy Pro 3.7.3 on every site. Keep what does real work, drop what only looks like
protection or SEO, turn one-line tweaks into plain switches, and add what Clearfy lacks. Finding foreign
PHP files early, web shells named like system files above all, is the main job of stage 1.

## Approaches

- **Module of ILUHIN TOOLS (chosen by the owner).** One plugin, one menu, one kit. The price: the required
  modules (works, requests) come along to every site, and ILUHIN TOOLS needs WordPress 6.4.
- Separate plugin with a copy of the kit: tried first as ILUHIN CARE 0.1.0, dropped.

Clearfy's code is proprietary and is not copied; everything is written anew.

## Stages

1. **Protection** (done). Module 1.1 adds the self-test "Проверка", see below.
2. **SEO** (done, module 1.0): titles and descriptions, sitemap, Schema.org, noindex, redirects, 404 journal.
3. Clean-up and convenience (not started): head, emoji, feeds, comments, revisions, database, cookie notice,
   maintenance mode, transliteration, local avatars, settings search, copying posts.

## Stage 1

- **Sign-in**: attempts per address are limited; failures come from one journal table, so parallel
  requests cannot lose a count. Private sign-in address: opening it sets a cookie, and `wp-login.php`
  answers 404 without the cookie. No URL is rewritten, so links in the theme never reveal the address
  and WP Login (two-factor, QR) keeps working. Post passwords and reset links stay open.
- **Access**: XML-RPC, user listing (REST, ?author=, sitemap, oEmbed), application passwords, the
  code editor, security headers, HSTS.
- **Files**: core against wordpress.org checksums, foreign files in core folders, PHP where it does not
  belong, new or changed PHP in plugins and themes against a stored baseline, known web shell traits,
  administrators nobody approved. Daily, with a letter when something new turns up.
- **Uploads**: a rule against running PHP, tested by a real request; taken back if it breaks files.

Everything is off after installation; one button switches on the recommended set. The private address is
never part of that set, because it can lock the owner out.

## Stage 2

- **Titles and descriptions**: fields "Вид в поиске" on posts, pages and terms. Without typed text the
  description comes from the page itself; the site-wide text stays on the home page only. The tags are
  printed by the module `seo` through the filter `iluhin_tools_seo_page_description`.
- **Index**: WordPress makes the sitemap and the robots tag, the module corrects them: hidden and
  password-protected pages, date and author archives, attachment pages, optionally tags.
- **Schema.org**: one JSON-LD graph: owner, site, page, breadcrumbs.
- **Redirects**: option `icr_redirects`, 301/302/410, a star only at the end. Sign-in, admin and API are never
  redirected, circles are refused, a visitor can never choose the target site. Rules of Clearfy Pro are
  offered for import with other sites not ticked: a stranger could have planted them.
- **404 journal**: table `icr_404`, one row per address, at most 1000, without visitor addresses and probes.
- With Yoast, Rank Math, AIOSEO, SEOPress or The SEO Framework on, the SEO part stays silent; redirects and
  the journal keep working.

Left out on purpose: IndexNow, a robots.txt editor, canonical links for archives, import from other SEO plugins.

## Self-test (module 1.1)

Asked for by the owner on 2026-12-26: take what is useful from the AI pentester Shannon
(github.com/KeygraphHQ/shannon). Shannon itself cannot live in a plugin: it needs Docker, Node, a paid AI key and
a staging copy, and its authors forbid production sites. It is AGPL-3.0, so only ideas are taken, no code or text.

- **Proof before report.** Each row is a real, harmless try: a leftover file is reported only when the server
  gives out its first bytes; what could not be tried says "Не проверено", never "Закрыто".
- **PHP**: the version against the releases that closed CVE-2026-109618 and CVE-2026-109619. The fixed versions come
  from the CVE records made by PHP Group. Shannon's crash probe is left out: it kills a PHP process.
- **Outside**: leftover files, PHP in uploads, HTTP without encryption, logins, XML-RPC, headers, folder listings.
- **Inside**: guessable administrator passwords (against the hashes, never through the form), registration
  with rights, errors on pages.
- **Code**: `ICR_Trace` follows request data to SQL, commands, files, addresses, objects and the page. Cleaning
  must suit the place: `sanitize_text_field()` does not make a query or an address safe. Tuned on
  12,436 PHP files of real plugins and themes until no false alarm was left. By the button only, as is the list of handlers open to guests.
- **New protections**: weak passwords refused for people who can edit; letters for a new password limited per
  address; the form "lost password" answers the same for an unknown login.

The daily run writes a letter only about dangerous rows, once per finding.

## Non-goals

- Deleting or quarantining files: the plugin only reports (as the owner chose for "Неиспользуемые файлы").
- Hiding versions, blocking copying or right click, HTML minifying, a cloud service.
- Multisite.

## Ways back in

`define( 'ILUHIN_CARE_OFF', true );` in `wp-config.php` stops the whole module, the settings stay.
Switching the module or ILUHIN TOOLS off removes the daily task and the uploads rule and keeps the data.
Deleting the old separate plugin keeps the data too, as long as ILUHIN TOOLS 1.11.0 or newer is active.

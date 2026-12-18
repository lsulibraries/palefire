# Palefire architecture

A working map of the theme for maintainers: where things live, how a page is
put together, and where a change should go. The README covers each feature in
depth; this file is the index you read first. Update it when a new pattern,
data source or folder appears.

Last reviewed: 2026-12-10.

## Scope

- Palefire renders only `/v2*` paths on lib.lsu.edu. The Rules module switches
  the theme; every other path uses the older Origami theme. Never touch Origami.
- **lib** (production) is the source of truth. **libstage** is cloned from it
  now and then and is rarely used for testing.
- Drupal config (fields, paragraph types, displays, Views) is made by hand in
  the production UI or by a script in `scripts/`. The repo never holds config
  YAML.
- Custom modules (`palefire_search`, `libanswers`, `gin_ui_mods`,
  `linkchecker_teams_webhook`, …) live in their own lsulibraries repos. A theme
  `git pull` never updates them. The exception is `modules/palefire_notes`,
  which ships inside the theme folder.

## How a page is built

```
node (modular_page)
 └─ field_sections → paragraphs (one per section)
     └─ templates/paragraphs/paragraph--<bundle>.html.twig
         ├─ preprocess: palefire_preprocess_paragraph__<bundle>()  palefire.theme
         │              PalefireHooks::preprocessParagraph()        src/Hook/
         ├─ partials:   templates/includes/*.html.twig
         └─ library:    palefire/<name> (palefire.libraries.yml), attached
                        in the template or preprocess, only where it is needed
```

- Any paragraph with `field_section_title` becomes a `<section>` with a stable
  anchor and can appear in the "On this page" table of contents
  (`components/toc/`, `templates/navigation/palefire-modular-toc.html.twig`).
- Landing bundles (`bento_search`, `landing_hero`, `landing_department`) and
  `location_space` print the page `<h1>`. See the constants at the top of
  `src/Hook/PalefireHooks.php`.
- Page-wide state goes on `<html>` as classes, from the inline script at the
  end of `templates/layout/html.html.twig` (`window.palefirePageFlags`). It
  reruns after each Swup page swap (`js/palefire-swup.js`). Use these flags
  instead of `html:has(…)` or `body:has(…)` selectors (see Traps and
  `docs/performance-testing.md`).

### Marker paragraphs

A `guide_text` paragraph whose body is a single marker, like `<p>[instagram]</p>`,
draws a data-driven block instead of text. The dispatch is in
`palefire_preprocess_paragraph__guide_text()` (`palefire.theme`):

| Marker | Class (`src/`) | Partial (`templates/includes/`) |
| --- | --- | --- |
| `[analytics:report]`, `[analytics:feedback]` | `AnalyticsReport` | `analytics-report`, `analytics-feedback` |
| `[research:<part>]` | `ResearchFigures` | `research-figures` |
| `[quality:scores\|fixes\|checks]` | `QualityReport` | `quality-report` |
| `[instagram]` or `[instagram:<handle>]` (another of `InstagramStats::ACCOUNTS`; its dated `<li>` items mark the chart, `InstagramStats::marks()`; post figures before the pull from `scripts/data/instagram-history.json`, then posts, likes and comments from State `monthly`) | `InstagramStats` | `instagram-report` |
| `[instagram-insights]` (with dated `<li><time datetime>` events; one whose words start "End:" closes the span the day before it) | `InstagramStats::insights()` | `instagram-insights` |
| `[instagram-reach]` (split at its first dated `<li>`; older posts from `scripts/data/instagram-history.json`) | `InstagramStats::reach()` | `instagram-reach` |
| `[newsletter-stats]`, `[newsletter-archive]`, `[newsletter-compare]` | `NewsletterStats`, `NewsletterReview` | `newsletter-*` |
| `[podcast]` | `PodcastFeed` | `podcast` |
| `[pr-timeline]` | `PrTimeline` | `pr-timeline` |
| `[page-review-hub]` | `PageReview` | `page-review-hub` |
| `[broken-links]` | `BrokenLinksReport` | `broken-links-report` |
| `[change-chart]`, `[change-chart:pie]` | `ChangeChart` | `change-chart`, `change-pie` |
| `[fellows]`, `[fellows:apply]` | `FacultyFellows` | `fellows-band`, `fellows-apply` |
| `[request-paths]`, `[special-collections-faqs]` | (theme) | `guide-request-paths`, `guide-faqs` |
| `[styleguide:<plate>]` | (theme) | `styleguide-plate` |

When you add a marker, add a row here.

In an exhibition, a paragraph that is only a link to one of the site’s own MP4
files plays it in place (`ExhibitVideo`); a JPEG of the same name beside it is
the poster. A video with speech needs captions, which this does not add.

## Where to make a change

| To change… | Look in |
| --- | --- |
| A section's markup | `templates/paragraphs/paragraph--<bundle>.html.twig`, then its `includes/` partials |
| What a section receives | `palefire_preprocess_paragraph__<bundle>()` and its `_palefire_*` helpers in `palefire.theme` |
| Page head, TOC, anchors, `<html>` attributes, blocks | `src/Hook/PalefireHooks.php` |
| Styles | `scss/components/_<name>.scss` (in `css/style.css`), or a page-only entry `scss/<name>.scss` → `css/<name>.css` |
| Tokens (colors, type, spacing, `$pf-hairline`) | `scss/_variables.scss`, `scss/components/_modular-tokens.scss` |
| Behavior | `js/<name>.js` (one Drupal behavior per library) plus its entry in `palefire.libraries.yml` |
| Page content or fields | a `scripts/palefire_*.php` script, run with drush on production |
| Building maps | `maps/buildings.yml`, `templates/includes/*.svg.twig`, `js/building-map.js` |
| /v2/special figures (ledger, cabinet) | `data/special-ledger.json`; sources and recount steps in `docs/analytics/` |
| Editor-facing form layout | production UI; record it in `docs/editing-ui.md` |

### Hooks: one implementation each

A theme may implement each hook only once. A second `palefire_<hook>()` takes
every page down. Before adding one, search for both spellings
(`preprocess_html` and `preprocessHtml`) in `palefire.theme` and
`src/Hook/PalefireHooks.php`. Every `preprocess_paragraph` concern goes
through `PalefireHooks::preprocessParagraph()` or a bundle-specific
`palefire_preprocess_paragraph__<bundle>()`.

## Data

Figures shown on pages never come from visitors' browsers calling third
parties. They are pulled on the server into Drupal State, or kept in the repo.

| Source | Where it is kept | Filled by |
| --- | --- | --- |
| GA4 analytics | State `palefire.analytics_report` | `scripts/palefire_analytics_pull.php` (nightly) |
| OpenAlex research figures | State `palefire.research_figures` | `scripts/palefire_research_pull.php` (nightly) |
| Podcast feed | State `palefire.podcast` | `scripts/palefire_podcast_pull.php` (nightly) |
| PageSpeed / lint scores | State `palefire.quality_report` | `scripts/palefire_quality_pull.php` (nightly) |
| Newsletter figures | State `palefire.newsletter_stats` | `scripts/palefire_newsletter_pull.php` (nightly) |
| Instagram figures | State `palefire.instagram_stats` (lsulibraries; another of `InstagramStats::ACCOUNTS` under `palefire.instagram_stats.<handle>`, read with `handle=<handle>`) | `scripts/palefire_instagram_import.php` (seed), `palefire_instagram_pull.php` (nightly), `palefire_instagram_post_counts.php` (posts, likes and comments by month back to 2014, once) |
| /v2/special ledger and cabinet figures | `data/special-ledger.json` | edited by hand |
| /v2/special cabinet photos | Collection photo nodes (`field_cp_*`) | editors, in Drupal; `scripts/palefire_collection_photos_setup.php`, `_import.php`. A drawer with none uses `cabinet.photos` in the ledger file |
| Quick Start Guides (/v2/special, /v2/oralhistory Research and Create) | Quick Start nodes (`field_qs_*`; Path, Stop, Screenshot paragraphs; shared stops in the Paragraphs Library), picked by a hero's or tab's `field_quick_start` | editors, in Drupal; `scripts/palefire_quick_start_setup.php`, `_import.php`. Until the theme reads the field, and when it is empty, `guide-request-paths.html.twig` and `landing.html.twig` draw their built-in guides |
| Faculty fellows | `data/faculty-fellows.json` | edited by hand. A fellow’s `work` that links to an exhibition here shows once that page is published (then `drush cr`), and the exhibition closes on the fellows band |
| Old South Baton Rouge (ARCH 5000) exhibition | the students’ text and pictures, in a folder on the server (never in this repo) | `scripts/palefire_exhibit_arch_5000.php` |
| Interviews, search showcase | `data/mossville-interviews.json`, `data/search-showcase.json` | build scripts |

The nightly pulls run from the deploy user's crontab, between 5:00 and 5:35.
Rerunning a page's build script changes only its words, never its figures.
Keys, tokens and server paths stay out of the repo and out of guide pages.

Instagram figures: Meta keeps about two years, and each figure starts on a
different day (reach and profile visits 2024-12-08, link clicks 2025-01-13,
views and interactions 2025-08-22, follows 2025-12-03). Business Suite exports
cap per-post data at one year per file, and its card CSVs are UTF-16 with a
`sep=,` first line. Link clicks come from exports only: the API counts about
ten times what Business Suite shows. They and profile visits are kept but not
shown (`InstagramStats::HIDDEN`). Likes, comments, shares and saves are summed from the
kept posts by the month each went out (`POST_METRICS`), shown in `ORDER`.
For months the exports don't cover whole, posts, likes and comments come from State
`monthly` (`palefire_instagram_post_counts.php`: the API's list of every
post, back to Dec 2014); the same script keeps each post's caption, link,
type, likes and comments in State `palefire.instagram_older_posts`
(`InstagramStats::OLDER`), apart from the pull's State, for the months'
Most liked posts before the pull. The API's reach, views, shares and saves for posts
over about two years old are not usable (a handful where the exports had
hundreds), and it doesn't list posts deleted or archived since, so 2021-22
counts can run under their exports. A Meta "API access blocked" (code 200)
on every call means the developer account behind the app needs confirming
at developers.facebook.com; the pull stops until it is.

## Scripts (`scripts/`)

Run on production from the theme folder:
`drush php:script scripts/<name>.php -- <args>`, then `drush cr`.

- **Dry run by default.** `apply=1` writes. `force=1` overwrites a node that
  was edited in the UI since the script last ran. Pull scripts take `dry=1`.
- Kinds by prefix: `palefire_guide_*` (guide pages), `palefire_exhibit_*`
  (exhibitions), `palefire_location_*`, `palefire_special_*`,
  `palefire_section_tabs_*`, `*_setup.php` (field or bundle setup, once),
  `*_pull.php` (nightly data).
- Two living pages grow with every change: the redesign guide
  (`palefire_guide_palefire_redesign.php`, Day by day bullets tagged
  `[feature]`, `[design]`, `[fix]`, `[performance]`, `[accessibility]`,
  `[content]` or `[staff]`) and the style guide (`palefire_styleguide.php`;
  new plates go at the end of `PALEFIRE_STYLEGUIDE_PLATES`).
- A project with its own guide keeps it current too: Combined Search work
  updates `palefire_guide_index_search.php` (Status at a glance plus a Day by
  day entry). The redesign guide stays an overview; detail goes in the
  project guide.
- Day by day is written oldest first, one dated guide text a day ("Fri Dec
  11: …" or "Tue Oct 13 to Wed Oct 14: …"), but a section whose first text
  holds `[day-grid:<year>]` shows it only as a planner calendar, newest month
  first (`src/DayGrid.php`, `includes/day-grid.html.twig`, library
  `palefire/day-grid`). `palefire_preprocess_field()` drops the dated blocks
  from that section; each day's entries print in its own native popover. A
  heading without that date pattern stays on the page as a normal block.
- A page saved in the UI after its script ran needs `force=1` on the next run.
- A content change does not ship with `git pull`. It needs its script run.

## Build

- Sass 1.105 compiles `scss/style.scss` plus one entry per page-only library
  (the `build:css` script in `package.json` lists them all). Commit the
  compiled `css/` files.
- `palefire_library_info_alter()` versions each library by a hash of its files,
  so `drush cr` is the whole cache-busting step. Don't bump the versions in
  `palefire.libraries.yml`.
- `build/` holds Node tools: `copy-assets.js` (vendor JS, icons),
  `changelog-trim.js` (README keeps the 5 newest entries), `safe-pull.js`
  (pulls into a checkout holding other sessions' uncommitted edits: backs up,
  merges each overlapping file three ways, keeps both sides only where both
  added changelog lines or Day by day entries at one spot, checks nothing was
  lost, then pulls and restores; `--dry-run` changes nothing), drawing generators
  (`recorder-mark.js`, `still-life.js`, `hill-campus-map/`), mockup builders,
  and `preview/` (headless Edge harness; always start Edge through
  `build/preview/edge.js`).

## JavaScript conventions

- One Drupal behavior per file, attached with `once()`. Swup 4 swaps page
  content without a full reload, so behaviors must attach and detach cleanly.
- To change text that a `:has()` rule might watch, use
  `Drupal.palefireSetText()` (`js/palefire.js`), which edits the text node in
  place.
- To hide rows in a long list, use a modifier class with `display: none`, not
  the `hidden` attribute (see Traps).
- Every motion has a `prefers-reduced-motion` path. Animation loops that use
  `requestAnimationFrame` also need an event fallback, because background tabs
  and headless browsers run no frames.

## Docs

| File | What |
| --- | --- |
| `README.md` | Feature reference and the 5 newest changelog entries |
| `CHANGELOG.md` | Full change history |
| `docs/styleguide.md` | Design rules, component inventory, add-a-component checklist |
| `docs/editing-ui.md` | Modular edit form: groups, rules, log |
| `docs/performance-testing.md` | Server timing, client-side trace method, `:has()` costs, measurement log |
| `docs/redesign-screenshots.md` | Retaking the before and after screenshots of "A New Look for LSU Libraries" (`build/redesign-shots/`) |
| `docs/read-along-captions.md` | Caption timing method for audio clips |
| `docs/manuscript-transcriptions.md` | Manuscripts read as type: line maps, their format, readings to check |
| `docs/rpoe-advocate-pages.md` | Steps for the held newspaper pages |
| `docs/analytics/` | Collection figures and how to recount them |
| `docs/decisions.md` | Settled design and naming choices, dated |
| `docs/drawings.md` | Generated and hand-drawn marks: sources, rebuild steps, gotchas |
| `docs/lookups.md` | Catalog, cover and digital library lookups for content scripts |
| `modules/palefire_notes/README.md` | Note columns, bulk actions, the Feedback View |
| `docs/mockups/` | Design studies; not loaded by the site |

## Traps

Each of these has cost real time or caused an outage. Add new ones with a date.

- **`:has()` and restyles (2026-11-12, 2026-11-19).** A `:has()` rule whose
  subject is `html`, `body`, `:root` or `.pf-page`, or whose rightmost part has
  no class, type or id (`X:has(…) > *`), makes Chrome restyle the whole page
  whenever anything named inside any `:has()` changes. Use `<html>` page flags,
  Twig modifier classes, or custom properties set on the subject.
- **`hidden` on list rows** is named in `:has()` rules and triggers those
  restyles. Use a modifier class.
- **Line endings.** LF only. Check for CR with Node.
- **PHP strings.** Use the typographic ’ in PHP string copy, and brace
  variables next to curly quotes (`"“{$value}”"`).
- **Node replace.** Pass the replacement as a function:
  `s.replace(a, () => b)`. A string replacement expands `$'` and `$&`.
- **Git Bash paths.** An argument that starts with `/` is rewritten to a
  Windows path (`</ul>` became `<C:/Program Files/Git/ul>`). Pass markup
  through a file.
- **Shared checkout.** `README.md`, `css/style.css`, `palefire.theme` and
  `docs/styleguide.md` often hold several people's uncommitted work. Stage
  only your own lines. After a merge, recompile `css/style.css` from Sass
  instead of merging the compiled file.
- **Restyling live markup early.** CSS that restyles existing markup can ship
  before its Twig or JS does. Give new CSS a hook that only the new markup has.
- **Cache headers.** On a page-cache hit, `X-Drupal-Dynamic-Cache: MISS` is
  the stored header from when the page was built, not a live reading.
- **Font Awesome.** FA 5.15.4 Pro lives on the server at
  `/libraries/fontawesome-pro/`. Inline its SVGs with `source()`. Use FA 5
  names only, and never commit FA files.
- **Module folders on production.** A hand-copied module folder isn't a git
  clone. A bare `git pull` inside it pulls the site repo instead. Guard the
  pull, and `chgrp`/`chmod` a copied folder before `drush en`.

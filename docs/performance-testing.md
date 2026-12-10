# Performance testing: Palefire `/v2*` pages

Quick reference for timing how long `/v2*` pages on lib.lsu.edu take to build
and send. Keep it short and factual; add new measurements to the log at the end.

## How to measure from a workstation

- Use Windows curl (`/c/Windows/System32/curl.exe`); Git Bash curl lacks the
  site's intermediate certificate.
- Space requests a few seconds apart; the site's firewall blocks bursts.
- Template:

  ```bash
  /c/Windows/System32/curl.exe -s -o out.html -D hdr.txt \
    -w "%{http_code} ttfb=%{time_starttransfer}s total=%{time_total}s size=%{size_download}\n" \
    "https://lib.lsu.edu/v2/special"
  grep -i "x-drupal\|cache-control" hdr.txt
  ```

- Add `--compressed` to see the gzip transfer size instead of the raw HTML size.

## Reading the cache headers

| Header | Meaning |
| --- | --- |
| `X-Drupal-Cache: HIT` | Internal Page Cache (anonymous, whole response) served it. ~0.1 s. |
| `X-Drupal-Cache: MISS` | Page was built by Drupal this request. |
| `X-Drupal-Dynamic-Cache` | Dynamic Page Cache result **for the request that built the page**. |

**Trap:** on a page-cache HIT, the stored response is replayed with its
original headers, so `X-Drupal-Dynamic-Cache: MISS` on a HIT only says what
happened when the page was first built. It is not a live reading.

To see the live Dynamic Page Cache state, skip the page cache with a unique
query string (page cache keys on the full URL; the theme's render caches do
not vary by unknown query args):

```bash
/c/Windows/System32/curl.exe -s -o /dev/null -D h.txt -w "ttfb=%{time_starttransfer}s\n" \
  "https://lib.lsu.edu/v2/special?pfperf=$(date +%s)"
```

Each unique URL adds one small `cache_page` entry. Do it a handful of times,
not in loops.

## Three build states

1. **Page cache HIT** ~0.1 s: nothing built.
2. **Page cache MISS, Dynamic Page Cache HIT** ~0.15-0.2 s: the page is put
   together from cached parts. This is what a `?pfperf=` request shows when
   nothing has changed.
3. **Cold** (both MISS, render cache entries gone): every section rebuilt.
   Happens after `drush cr` (which also recompiles every Twig template and the
   container, so it is the worst case) or after a save that invalidates a
   cache tag the page carries (`node_list:article`, `taxonomy_term_list:*`,
   `node:<id>`, `search_api_list:*` ...). 6-11 s measured.

Cold time cannot be produced from outside without a deploy or a content save.
Time it right after a production `drush cr`, or use the server-side profiling
script below.

## Server-side cold profile (read only)

`scripts/palefire_perf_profile.php` builds one page cold inside a drush
process and says where the time goes. It is safe on production: it switches
the render cache and the Dynamic Page Cache to a null cache in that process'
memory only, so nothing is cleared, and it compiles Twig in memory.

```bash
drush php:script scripts/palefire_perf_profile.php -- path=/v2/special
drush php:script scripts/palefire_perf_profile.php -- path=/v2/oralhistory entity=1
```

Output: pass 1 (includes PHP class loading and Twig compiling, so it is close
to a post-`drush cr` request, but slower, because the CLI has no opcache) and
pass 2 (the cold render alone; compare this one). It also lists Twig templates
by own time, query counts and repeated query shapes, outgoing HTTP calls
(LibCal and so on), and the page's cache tags, contexts and max-age. Add
`entity=1` to also skip the persistent entity cache.

`flush=1` is different: it clears every cache exactly as `drush cr` does
(so only run it when a `drush cr` is fine), then times the first build step
by step: theme registry, route lookup, each section of the page cold, and the
rest of the page.
For each step over 0.3 s it also lists its queries by the theme or custom
module line that led to them (nearest such frame in the backtrace) and by
table.

The server cannot curl its own public address (`curl` gives `000`), so time
post-`drush cr` visits from a workstation instead.

### First results (2026-12-08)

| Page | Pass 1 | Pass 2 (cold render) | Queries (pass 2) | DB time | Outgoing HTTP |
| --- | --- | --- | --- | --- | --- |
| /v2/special | 1,947 ms | 232 ms | 285 (199 `cache_entity` reads) | 55 ms | 0 |
| /v2/oralhistory | 1,481 ms | 169 ms | 169 (115 `cache_entity` reads) | 53 ms | 0 |

What it means:

- The theme's own rendering is cheap: a cold render of the busiest page is
  about 0.2 s. No API calls (LibCal, LibAnswers ...) happen during render.
- `field--node--field-scroll-section--modular-page` has most of the "own"
  time (131 ms / 92 ms), but that includes the preprocess of every section it
  prints, so it is the page body as a whole, not one slow template.
- So multi-second cold times come from what `drush cr` clears site-wide
  (container, router, plugin discovery, theme registry, compiled Twig, entity
  and config caches), paid by the first visitor after a deploy. They do not
  come from the theme's render code or from content saves.
- Broad tags on /v2/special: `node_list:article`, `node_list:tile`,
  `taxonomy_term_list:building_space`, `config:block_list`, `libcal_gantt`.
  /v2/oralhistory adds `taxonomy_term_list` (all vocabularies),
  `taxonomy_term_list:glossary`, `search_api_list:bento_search`,
  `palefire_podcast`. A save of that kind costs the page a ~0.2-0.5 s rebuild.

### After a cache clear, section by section (`flush=1`, 2026-12-08)

| Step | /v2/special | /v2/oralhistory |
| --- | --- | --- |
| Cache clear itself (not a visit) | 4.1 s | 5.0 s |
| Theme registry | 0.46 s | 0.49 s |
| Landing hero | 0.98 s, 376 queries | 0.85 s, 351 queries |
| **Exhibitions carousel** (Off the Walls, Online / Showcase) | **7.5 s, 15,001 queries** | **6.1 s, 10,291 queries** |
| Other sections | 0.04-0.18 s each | 0.03-0.14 s each |
| Rest of the page | 1.06 s | 0.45 s |

Cause: `PalefireHooks::exhibitionTally()` (each card's clips, pictures and
reading time) walked every exhibition's paragraphs one revision load at a
time. Its result is cached in `cache_data`, which `drush cr` empties, so every
deploy paid it again. Fixed 2026-12-08 by loading each depth in one batch;
after numbers below.

| After | /v2/special | /v2/oralhistory |
| --- | --- | --- |
| One batch per depth per exhibition (commit 752921f) | carousel 2.4 s, 3,234 q; build 6.6 s | carousel 1.8 s, 2,247 q; build 4.7 s |
| One batch per depth for all exhibitions (`exhibitionTallies()`) | carousel 2.1 s, 3,036 q; build 5.4 s | carousel 1.4 s, 2,046 q; build 4.3 s |
| Tag checksums preloaded, wrong tag `paragraph:<id>` | carousel 2.1 s, 3,053 q (no change) | carousel 1.5 s, 2,049 q (no change) |
| Tag checksums preloaded, `paragraph:<id>:revisions` | carousel 1.5 s, 343 q; build 5.6 s | carousel 1.4 s, 351 q; build 3.5 s |
| Counts in key-value store `palefire.exhibit_tally` (survive `drush cr`), counts already stored | carousel 0.23 s, 268 q; build 4.5 s | (first count of its exhibitions: 1.3 s) |

Why the 3,000 remained: Drupal 11 caches loaded revisions
(`setPersistentRevisionCache()`), each entry tagged `paragraph:<id>:revisions` (not `paragraph:<id>`: a
preload of that tag changed nothing, measured 2026-12-08), and
`DatabaseCacheTagsChecksum` reads each unseen tag with its own query (2,710 of
3,049 on /v2/special, found with the script’s call chains). Any code that loads
thousands of entities right after a cache clear pays this; looking the tags
up first with `getCurrentChecksum()` makes it one query.

"Build" is the sum of the steps after the cache clear (CLI, no opcache). The
hero (~0.9-1.25 s, 350-430 queries) and the rest of the page (1.3-1.9 s) are
the next largest steps.

The first `flush=1` run reported "Session has not been set" for the hero and
tabs sections (the script's request had no session; fixed since), so those two
times were partial.

## What is left (2026-12-08)

After the fixes, a real first visit to /v2/special after a cache clear is
1.7 s (from 8.9 s). Remaining, largest first:

- (Done) Exhibitions carousel, ~1.4-1.5 s with only ~350 queries: PHP time to load
  and cache about 2,700 paragraph revisions for the counts. Chosen fix: the
  counts live in the key-value store `palefire.exhibit_tally`, keyed by node
  and checked against its changed time and `EXHIBIT_TALLY_VERSION`, so a
  cache clear no longer recounts them. Direct SQL counting was the
  alternative (always fresh, but a rewrite tied to table names).
- Landing hero, ~0.9-1.3 s, 325-430 queries spread over many lines; the
  largest is palefire.theme:2405 (`PathValidator::getUrl()` per link, ~50
  queries).
- Rest of the page, 0.5-1.4 s, mostly core (config, field definitions,
  token info) rebuilding after the clear.
- Theme registry, ~0.5 s, once per cache clear.

## Where the page weight goes (`/v2/special`, 2026-12-08)

HTML 764 KB raw. Largest parts:

- `templates/includes/hill-campus-map.svg.twig` campus drawing inlined: ~205 KB
  (27%). Generated by `build/hill-campus-map/build.js`.
- SVG `d=` path data on the page in total: ~193 KB; all inline SVGs ~282 KB.
- `class` attributes ~135 KB, whitespace runs ~120 KB, HTML comments ~35 KB
  (Twig debug is off; these are template comments).

`/v2/oralhistory`: 522 KB; `data-pf-podcast-about` attributes repeat each
episode's full description (~64 KB of `data-` attributes).

Script for the breakdown: count bytes per regex (`<svg ...</svg>`,
`\sclass="..."`, `\sd="..."`, `<!--...-->`, `\sdata-[\w-]+="..."`) over the
saved HTML with Python (`py`).

## Client-side: scroll and restyle jank

Server timing above is one half; the other is main-thread work in the
browser. Method found on /v2/special (2026-11-12):

- Headless Edge (always started through `build/preview/edge.js`) with
  `Emulation.setCPUThrottlingRate` 4 and `Tracing.start` (categories
  `devtools.timeline` and `disabled-by-default-devtools.timeline`), driven by
  `Input.synthesizeScrollGesture`, which makes real frames even headless.
  Phone traces need `gestureSourceType: mouse`; touch gestures don't scroll
  headless.
- Summarize the `CrRendererMain` thread (find it through `thread_name`
  metadata events): FunctionCall by function name, UpdateLayoutTree (with
  `args.elementCount`), Layout, Commit and IntersectionObserver. Layout or
  style nested inside a FunctionCall is forced.
- Compare main-thread milliseconds between variants, not fps: a hidden
  browser pane throttles or stops `requestAnimationFrame`, and headless frame
  timings use a software GPU.
- To find what triggers a restyle, add the
  `disabled-by-default-devtools.timeline.invalidationTracking` category and
  look for `ScheduleStyleInvalidationTracking` with `changedPseudo: has` on
  HTML or BODY.
- To test a selector change, rewrite the CSS aggregate in flight
  (`Fetch.fulfillRequest`) before it is parsed. Deleting rules through the
  CSSOM after load is not a valid test, because the invalidation flags stay.
- To prove a refactor changes nothing visible, diff the computed style of
  every element (and its `::before`/`::after`) between the old and new CSS.

### What `:has()` costs

- Chrome keeps one shared invalidation set for every `:has()` used before a
  combinator. If the subject of a `:has()` rule is `html`, `body`, `:root` or
  `.pf-page`, or the rightmost part of the selector has no type, class or id
  (`X:has(…) > *`, `> :nth-last-child(2)`), then a change to anything named
  in any `:has()` argument, including `[hidden]`, restyles the whole page.
- Focus and hover changes walk up the ancestors. Each ancestor tested by a
  `:has()` rule picks up the shared set, which also collects bare tag names
  (`li`, `a`, `svg`) from rules like `X:has() li`.
- Fixes that worked:
  - page flags on `<html>` from the inline script in `html.html.twig`;
  - Twig modifier classes;
  - custom properties set on the `:has()` subject;
  - `Drupal.palefireSetText()` to change text nodes in place;
  - a modifier class instead of `hidden` for paged lists.
- 2026-11-12 baseline (7 s scroll, 4x CPU): the desktop main thread took
  10.6 s, 4.6 s of it forced style and layout; the phone took 13.7 s,
  dominated by Commit and IntersectionObserver. The stylesheet had 521
  `:has()` rules. After the page-flag refactor, restyle time went from
  1.7-1.9 s to 1.05 s on desktop, and from 2.8-3.0 s to 1.1-1.4 s at 390px.
- Still open: `css/newsletter-review.css` has
  `.pf-main:has(.pf-nla):not(:has(.pf-nlr))>*` (newsletter pages only), and
  the guide prose tree and table rules still add `li`, `ul` and `td`.

## Measurement log

| Date | Page | State | TTFB | Notes |
| --- | --- | --- | --- | --- |
| 2026-12-08 | /v2/oralhistory | cold (MISS/MISS) | 5.9 s | 522 KB |
| 2026-12-08 | /v2/special | cold, probably after `drush cr` | 10.7 s total | 764 KB |
| 2026-12-08 | /v2/special | page HIT | 0.10 s | |
| 2026-12-08 | /v2/special?pfperf= | page MISS, dynamic HIT | 0.15-0.20 s | |
| 2026-12-08 | /v2/oralhistory?pfperf= | page MISS, dynamic HIT | 0.16-0.17 s | |
| 2026-12-08 | homepage | page HIT | | 183 KB |
| 2026-12-08 10:54 | /v2/special | first visit after `drush cr` | 8.9 s | MISS/MISS |
| 2026-12-08 10:54 | /v2/oralhistory | second page after that `drush cr` | 7.0 s | MISS/MISS; the shared rebuild did not make it fast |
| 2026-12-08 10:54 | both | next visit | 0.06-0.08 s | page HIT |
| 2026-12-08 11:14 | /v2/special | first visit after a cache clear, all fixes live | 2.8 s | MISS/MISS (was 8.9 s) |
| 2026-12-08 11:14 | /v2/special | next visit | 0.085 s | page HIT |
| 2026-12-08 11:27 | /v2/special | first visit after a cache clear, counts kept | 1.7 s | MISS/MISS (8.9 s at 10:54) |
| 2026-12-08 11:27 | /v2/oralhistory | first visit after the profiler had built it with `?pfperf=` | 0.83 s | MISS/MISS, sections partly cached, not a clean cold number |

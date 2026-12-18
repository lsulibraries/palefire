# Palefire decisions

Settled choices, so nobody reopens them by accident. Newest first within each
area. Add a dated line when a choice is made; strike it through (don't delete
it) when it is reversed, and say what replaced it.

## Header and utility panels

- **2026-12-11: from lg up each utility panel opens where its job fits;
  below lg they stay drawers.** Search is a modal (the page dimmed and
  blurred), since 2026-12-14 under its icon like the others: the icon is
  how most people open it, and its scope menu and Search button are clicked
  where the hand already is (it was centered at first, as Ctrl+K promises a
  palette). While searching the page behind does not matter, and Ctrl+K
  promises a palette. Hours and Accounts are popovers under their icon (a
  glance and a short menu need no backdrop). Settings is a popover with no
  dimming, so the colors can be judged on the page as they change. Ask Us
  docks on the right and is not modal, because a chat lasts minutes and its
  links are read on the page. All five as centered modals was considered
  and rejected for those three reasons. Below lg the drawers, and the panels
  opening as pages inside the menu, already fit a phone, so they stay.

- **2026-12-14: a page's own search field outranks the search window while
  it is in view.** On a landing whose hero has a search field, Ctrl+K and
  the header's Search icon focus that field (a ring opens out from it once)
  and the window stays shut; scrolled out of view, both open the window.
  Turning the window off on those pages was considered and rejected: from
  far down the page it would throw the reader back to the top and lose their
  place. One rule for the key and the icon, so the Ctrl K hint in the field
  is true whenever it can be seen. Before this, Ctrl+K did both at once.

- **2026-12-14: a section's name on its index rule is its permalink.** The
  name itself is the link (to the section's #anchor; a click copies the
  address and leaves the page where it is), not a separate icon button: one
  target, nothing added to the rule at rest, and the link mark only on hover
  and focus. Added by script, so without it the name is the decoration it
  was. Copying on click was chosen over only setting the address bar, with
  a visible and spoken "Link copied", since sharing is the point.

## Naming and search

- **2026-12-16: chosen results are kept for the tab, not the visitor.**
  They carry from search to search so a list can be built from several, in
  `sessionStorage`, so they're gone when the tab closes: library computers
  are shared. A visitor can choose to keep the list on their device: 30 days
  in that browser, off by default, with a warning about shared computers
  beside it. No accounts or emailing, which would hold personal data here.
  Nothing chosen means every result shown, as before.
- **2026-12-17: a list is put in order by hand, and always numbered.** No
  sorting by title or author: lists are short, and the drawer has enough in
  it. Numbers have no setting, so a list reads the same on screen, on paper
  and by link. Citation programs sort by their own rules.
- **2026-12-17: the ribbon is about a third slower,** to keep the page calm. It
  still quickens for a search, by a little over twice its resting speed.
- **2026-12-17: the list tags each item with its source, not its type.** The
  source says where to find it again. It's the source it was first added from,
  when a record is in two.
- **2026-12-17: searched words are marked in a result's author line too.** A
  search for an author finds books whose titles don't have the name, and the
  mark shows why. The whole line follows the title's rule, not only the name.
- **2026-12-17: guides and databases can go on a list, but aren't in Export
  citations by default.** A list is for keeping and sharing sources, and
  they're sources. People seldom cite them, so the file of every result shown
  leaves them out. Library pages, news, gear and staff have no Add to list.
- **2026-12-16: Search everything shows only when nothing is found** in a
  narrower scope. Tried on the total's line too, and dropped: with results,
  the page was too busy, and the menu in the field already does it. Beside
  Reset order it would have read as a filter setting.
- **2026-12-16: adding to the list opens it once, not every time.** The
  first add in a tab shows where the list is and what it can do. Opened on
  each add, it would cover the results still being chosen from. It folds on
  scroll only while untouched: a phone's keyboard scrolls the page as the
  name is typed.
- **2026-12-16: Combined Search says What's new, not a version.**
  A version number means nothing to a visitor and goes stale, and "Last
  updated" beside results reads as the Catalog's. The link
  had the newest entry's date at first; the dates are only in the list it
  opens now. By day, the last
  30 days, only what a visitor would notice.
- **2026-12-16: a shared list travels in its link.** Its citations are
  compressed after the `#`, so there is no account, nothing stored and
  nothing sent to the server, and a list can leave a library computer. 25
  records at most: some mail and chat programs cut longer links. Anyone can
  write such a link, so it's shown as shared and unchecked, is never added
  unasked, and links only to hosts our own results use. It carries no shelf
  locations or availability, which would be out of date.
- **2026-12-16: the control says Add to list, with a bookmark.** A hollow box
  in the margin shipped first and looked like a form stuck on the page, then
  Select and a plus, but a plus here opens something (Show location) and
  Select didn't say what for. From three mockups: a second solid button
  beside Show location was too much on every row, and a Select results mode
  would be missed.
- **2026-12-16: the active Combined Search field is a line with a glow**, not
  a gold frame, which was heavy joined to the solid button. The line is the
  one hover already draws, and the hairline doesn't change. Over the ribbon
  its fill goes from 30% to 55%, to make up for the glow's light. Forced
  colors get an outline, since they drop both.
- **2026-12-16: the glow is stirred by typing, not left to flicker.** Chosen
  from six live studies. A candle flickering on its own would have to stop
  within five seconds (WCAG 2.2.2) and draws the eye while nothing happens;
  one that answers each key is still when the reader is. The active field's
  fill over the ribbon went from 55% to 75% with it, so typed words keep
  4.5:1 at the flame's peak over the brightest ripple.

- **2026-12-16: a printed record has its whole drawer**, with folded values
  open, since nothing opens on paper. Contents have a column of their own,
  so most boxes take one line.

- **2026-12-16: citations are COinS.**
  Page-level `citation_*` tags describe one work, not a list, and unAPI has
  Zotero fetch every record one at a time before it shows its list. COinS
  needs no request, and Dublin Core with Zotero's type names covers
  manuscripts and interviews. The RIS file is built in the browser from the
  same data. The Export citations card opens on a click, not on hover, so it
  works by touch and keyboard.

- **2026-12-16: the citation programs show their logos, all four or none.**
  Each has a light and a dark file in the site's `/libraries/citation-logos`,
  outside this public repo, since they are trademarks. Until all eight files
  are there the card sets the names in type: one logo among three names would
  read as a preference. They name the programs the file works with and
  nothing more, so they're small, unaltered in shape and with no claim of
  partnership. Zotero publishes both versions. The others come from the
  companies' own sites: Mendeley's white header logo, with a dark one-color
  version for light pages, and the EndNote and EndNote Fusion (RefWorks until
  October 2026) wordmarks, with a white version for dark pages.

- **2026-12-14: with words searched, they are Combined Search's title**, with
  "Combined Search" in the kicker and the total and scope on a line under it
  (option D of docs/mockups/search-title-query.html). Chosen over keeping the
  title and a large label over the results (the words three times) and over
  a sentence ("Results for ... in ...", which wraps on phones). Feedback and
  Search tips sat under the sources from 62rem until 2026-12-16, when they
  and Export citations went back over the field, on the total's line, so
  they're in one place before and after a search.

- **2026-12-14: the scope is a menu at the start of the search field**, not
  a row of tabs under it, on Combined Search and in the header's search
  window. A plate of the header's and breadcrumb bar's glass (the chrome
  color at 90%; at first the darkest ink at 16%), its line only on hover,
  open and focused (at first boxed in the hairline like the Ctrl K key;
  with the fill, the line at rest was one layer too many), and the main
  menu's faded triangle for its arrow. No blur of its own: it sits on the
  field's frosted glass, and a blur nested there only blurs the field's
  flat fill. Its list puts All
  first and the other three under "Narrow to", since they are parts of All;
  each says what it covers and, after a search, how many results it has, on
  all four for now (All and Research read alike, as Discovery's count
  dominates both; revisit if that's noise). The empty field says what the
  scope searches. Chosen over an open label with a divider (reads as a
  heading) and the browser's own select (can't show what each covers).
  The mode links and the window's radios stay in the markup for no-script
  visits; the menu is made over them.

- **2026-12-14: the header's search drawer is titled "Combined Search"**, as
  the page it opens, in the title color the page titles use (`--pf-g-title`:
  the accent where it reads), instead of "Search".
- **2026-12-14: a ribbon moves behind Combined Search's head, and it reacts to
  the search.** A slow wave of fine strands in the accent, on the page and in
  the search drawer, that quickens, swells and brightens while sources are
  loading and calms once they're in. Chosen over a drift that never changes
  (A) and one that only moves on the empty page and then flattens into a
  still line (B), because the motion then means something: it is the loading
  state. It is a canvas redrawn by script (capped at 30 frames a second, about
  half a millisecond each, stopped off screen and in hidden tabs), because a
  CSS-only version can only slide a fixed shape. It spans the window's width
  and fades out on every side rather than stopping at the column, and stays
  faint behind the kicker, title and lede.
- **2026-12-14: the ribbon ripples once for each source that comes back**
  (variation 3 of six studies of C), instead of only swelling while busy. A
  search quickens it a little; each source's ripple shows the search filling
  in. Chosen over gathering into a cord, a progress sweep, a held breath that
  breaks, and silver turning gold.
- **2026-12-14: the search field is frosted glass over the ribbon** (from
  48rem), where it was opaque so typed words never sat over it. Measured,
  the words keep 9:1 on the page at half fill; the window's field needs 70%
  because its ribbon is strongest right behind it. Phones, reduced
  transparency and high contrast keep the solid field.
- **2026-12-14: the page's frosted field is 30% fill over a 10px blur**
  (was 50% and 14px), to let the ribbon's light and movement through. The
  blur, not the fill, is what hid the strands, and also what keeps words
  readable: unblurred, a strand can be as bright as the type. 6px and 8px
  were measured and rejected (the placeholder fell under 4.5:1 on the
  brightest ripple). At 10px typed words keep 6.8:1 and the placeholder,
  raised to 86% of the text color there, 5.2:1. The window's field
  followed the same day (30% and 10px; 7.9:1 and 6:1 with a ripple's lift
  counted), and so did the heroes' fields over their film, from 44rem: the
  film's veil is 82% or more there, so even a white frame leaves 9:1 and
  5.3:1. Phones keep the solid hero field, where the film is bare.
  2026-12-16: the heroes' fields alone went darker, to 60% of the header's
  glass color: at 30% of the field's own lighter fill they were lost in the
  picture. 45% was still faint on Special Collections, and at 75% the scope
  box no longer showed on the field. In all 12 reading colors, with the
  worst frame behind, typed words keep 8.4:1 and the placeholder 5.1:1.
- **2026-12-11: closed cabinet rows hint at the drawer: the chart as the
  row's rule, and a peek on hover.** Study B (the drawer's chart pressed
  into a 12px band along the row's foot) with study D (the drawer's first
  figures shown on hover), chosen over mini charts in a column (A: a fourth
  layer in the row, and four chart shapes stacked read busy) and one specimen
  photo per row (C: loses the reel). D's mockup grew the row on hover; built
  instead within the row's 128px (the one figure gives way to the four), as
  a hover that moves the rows below counts against real visitors' layout
  shift. The figure sits over its unit, set from the left, as the drawer's
  own figures are.
- **2026-11-10: the search page is "Combined Search".** The working name
  "Index" is retired from visitor copy. Machine names keep `pf-index`, and the
  guide node keeps its title "Index Search Project". Change the product name in
  one place and never rename machine names to match. "Library Search" was
  rejected because it suggests only the building's own holdings.
- **2026-11-05: nothing new is named "bento".** The existing `bento_*` Views
  and the `bento_search` index stay until `/bento` is retired.
- **2026-11-05: local sources query Search API directly** on the
  `bento_search` index, not through separate Views (Views differ in matching
  rules, and most sources share one index).
- **2026-11-09: the archive source searches only `finding_aid` and
  `oral_history`**, filtered in `palefire_search` (`record_types` in
  `SearchSources.php`). If the `bento_search` index later drops the other
  archive record types, the module filter can stay; the index needs a reindex.
- **2026-11-05: no vendor names in visitor labels or URL values.** Use
  "Discovery" and "Catalog", not "EDS" or "Sirsi"; the library is moving to
  Alma. Each external source sits behind one swappable definition. The one
  exception is the disabled "Alma (coming soon)" source option
  (`upcoming` in SearchSources), to be replaced once Alma is connected.

## /v2/special

- **2026-12-14: the Quick Start's tab bar reveals itself once ("Power on").**
  As the bar first scrolls into view the control assembles itself: the track
  presses in, the labels rise, the key comes up, and the lamps run from the
  last tab to the open one (about 1.4s, `_section-tabs.scss`, Reveal).
  Reason: drawn finished and still, on a band of its own color, the bar
  could pass for decoration. It uses only what the control has (shadow, key,
  legend, lamps), so the rule that only the indicator lights still holds.
  Compared in `docs/mockups/quick-start-tabs-reveal.html` and not chosen:
  the lamps alone (5px, easy to miss), the key sliding home from the last
  slot (the key is off its tab until the bar is seen), and a glint across
  the track (a second light). A nudge of the key toward the next tab is
  held in reserve as a second beat, should the tabs still be missed; do not
  make the first one louder or repeat it. Once per page load, never for a
  bar already in view or opened by a link, and off for reduced motion.

- **2026-12-17: the hero's Upcoming list is hidden for now.** The landing hero
  shows no events until `PALEFIRE_HERO_COMING` in `palefire.theme` is TRUE
  again. The list's template, styles and script stay, and News and events
  stays held back by its own switch, as below.
- **2026-12-14: News and events is held back; its next events sit under the
  hero's search.** Up to three rows (Upcoming, All events) under the search
  on the first screen, in the section's row voice; the section itself, its
  part 02 number and its row in the hero's contents are off, so the sections
  after the Quick Start count on from it. It is a switch, not a removal:
  `PALEFIRE_HERO_NEWS_PART` in `palefire.theme` (FALSE) keeps the section out
  of the page and both contents lists while `_palefire_hero_coming()` feeds
  the list; TRUE brings part 02 back unchanged. Reason: the events stay on
  the first screen while the rest of the section (the large feature, blog
  and Instagram cards) is reworked, here or on the coming /v2 Libraries
  homepage. On the stage the title steps down (10.5svh, 9.5svh under 56rem
  tall) and the Scroll cue gives way to the list under 56rem, so the list
  stays on the first screen at 1024 by 768.
- **2026-12-11: the cabinet's gallery is wider, inside the margins, and
  its photos open in the viewer.** Bled to the screen's edge, it broke the
  section's margins; it now ends where the section does. To keep its photos
  a size worth looking at there, it takes 7 of the 16 columns (was 5), the
  rows are 10rem tall (a long name wraps in its 5 columns), and a fourth
  strand comes in once the gallery is 32rem wide, so each strand stays
  near 8rem. A photo clicked opens on the exhibitions' stage among its
  drawer's photos, with their titles, captions and sources. The gallery
  stays hidden from screen readers; each open drawer's View the photos
  button is the same way in for the keyboard (2026-12-14: shown only on
  keyboard focus; with a pointer the gallery is enough, and the button
  crowded the drawer's page button, which sits on the left; the same day
  the foot's buttons, a search of the collection and the page again, were
  dropped, so a drawer has one button; the Williams Center's is on the
  primary slab, as it leads to a whole page and not a guide). The drift holds under the
  pointer, so a photo stays where it was aimed at.
- **2026-12-11: Collections cabinet closed rows are an index beside a
  gallery (study 01b).** The filmstrip rows lacked composition and a clear
  type hierarchy. Of seven studies plus 01b
  (`docs/mockups/collections-closed-drawers.html`), the closed cabinet is
  now a numbered index (name, figure, unit) on 11 of the 16 columns, beside
  a gallery bled to the screen's edge: three strands of photos drifting
  upward, gray at rest, the pointed-at drawer's own photos in color. It
  supersedes the 12-10 filmstrip (the reel), the chart band at the row's
  foot and the peek of figures. Open drawers are unchanged, and the gallery
  steps aside while one is open. The drift runs only in view, has a pause
  button and stops with reduced motion.
- **2026-12-11: figures carry no plus sign; a word qualifies them.** The
  ledger's `qualifier` sits in small mono capitals over the figure: "more
  than" (LLMVC 250,000, Oral History 750), "over" (Book Collections
  150,000, shorter, for variety) and "exactly" (University Archives 2,559,
  a true count), so the numerals stay clean and the hedge lives in words.
  The drawers keep their exact catalog-record counts.
- **2026-12-10: an open drawer's name goes into the breadcrumb.** The
  pinned glass row under the breadcrumb bar read as a second header that
  wasn't the site's. Of six options (study C chosen), the drawer now joins
  the page's one bar as its last crumb, with Close drawer and a progress
  line, only while its row is out of view.
- **2026-12-10: no photos inside an open drawer.** The photos show only as
  the closed rows' reel; an open drawer starts with its note and figures,
  close under its name. Moving them to the drawer's foot was considered
  and dropped.
- **2026-12-10: Remembered and recorded is refreshed, not replaced.** It
  read flat beside the other drawers. Fading remembered lines, a river of
  how many series remember and were recorded in each year, a playhead
  sweep on opening and alternate row bands were added
  (`docs/mockups/oral-history-chart-refresh.html`). The river's figures
  read "series remember it" and "series recorded in it", in the legend's
  words: "Remember" and "Recording" alone read as two unrelated verbs.
  The axis keeps 1870, the Mulhern series and the drawer's figure need it.
  Grouping the series by theme was left for later: it needs someone to
  classify them.
- **2026-12-10: Remembered and recorded keeps solid lines.** The fading
  remembered lines of the refresh were dropped: they made a series harder
  to follow back to its start. The remembered years are a solid line and
  the wait a dashed accent line; the river, the sweep, the row bands and
  the 1991 mark stay.
- **2026-12-10: the Center's founding is marked at 1991 on Remembered and
  recorded.** A ledger mark, not code, so the year or its words change in
  `data/special-ledger.json`. The year is not stated on the Center's /v2
  pages; confirm it with the Center.
- **2026-12-10: links inside the cabinet stay on /v2.** A drawer photo's
  link searches its source collection on `/v2/search` (`mode=special`),
  never the Louisiana Digital Library, the Scholarly Repository or a PDF.
  The photo's source still names where it comes from, as text.
- **2026-12-10: Collections cabinet is a filmstrip; Oral History gets the
  remembered/recorded timeline.** Closed rows run their photos as a darkened
  reel; the open drawer shows them in full as a scrolling film. LLMVC's chart
  is a column with leader lines, Book Collections a zoomed strip (the small
  collections pulled out), replacing the strip and the shelf. For Oral
  History, study H2 (the years each series remembers against the years it was
  recorded) was chosen; H1 dots by series, H3 wall of names, H4 a year of
  listening and H5 mosaic are kept as candidates for /v2/oralhistory. The
  study page counts 1,146 interviews in 29 series from the Center's former
  series page (about 2016), against the drawer's "750+": recount before any
  figure ships. Studies: `docs/mockups/oral-history-chart-studies/`.
- **2026-12-10: Collections cabinet charts.** University Archives plays its
  years as a timeline sweep, Oral History shows one dot per interview, Book
  Collections stands on a shelf of spines, and LLMVC keeps its photo strip.
  Pies were rejected: the guide's figures mix units, so each chart uses one
  unit. Studies: `docs/mockups/cabinet-drawer-charts.html`.
- **2026-12-09: Collections (03) is the "F1 Bands" cabinet.** Four drawers,
  one open at a time (`<details name>`). The faded lead-photo plate shows only
  while a drawer is open, full-bleed across the section, never on closed rows.
  Phones get a plain link menu. Every figure is sourced and recountable
  (`docs/analytics/collection-figures.md`). Studies:
  `docs/mockups/collections-cabinet-variations.html`,
  `docs/mockups/collections-side-menu.html`.
- **2026-12-07: hours fold into a row under the floor map.** The status,
  "This week", Directions, and Parking & travel sit on one row; "This week"
  opens a drawer with the week, all library hours, and the click-to-load mini
  map (kept on purpose). The hours anchor id stays, so hero and TOC links land
  on it, open the drawer, and focus the status. Unit homepages keep the
  non-indexed aside. Reason: visitors scrolled past a section that repeated the
  hero's hours. Mockup: `docs/mockups/visit-row-drawer.html`.

## /v2/oralhistory

- **2026-12-10: Browse by series is option A2, the deck over a shelf.** Staff
  liked the deck but missed the description changing: it sat under the deck,
  often below the fold, while the eye was on the card. From 1024px the series
  on the deck leads the section (its label on the left, read first; the deck
  on the right) and every series runs under them on one shelf, opened by a
  lead card on what a series is, as the Faculty Fellows band opens on its
  program card. Cards stay links: pointing at or tabbing to one loads the
  deck, a click opens its interviews. Grid / List became Shelf / List; under
  1024px the grid stays, with no deck. Rejected: A (one reel at a time, the
  exhibitions band's way), A1 (the deck beside an index of names), A3 (a tape
  box label), B (today's layout, its caption moved up). Studies:
  `docs/mockups/series-reel-band.html` and the canvas "Oral History series:
  reel band with the deck".
- **2026-12-10: the deck gets an index; the section is sans.** From 1280px
  an index of every series stands to the right of the deck, as the
  exhibitions band's beside its canvas. The series names, the deck label and
  the lead card's figure moved from Playfair Display to the body sans, as
  the bands' sans titles: the serif stood out now that the layouts match.
- **2026-12-10: from 1280px, Browse by series is option 3.** The index and
  the shelf listed the same 40 series twice, so from 1280px the index takes
  the shelf's place (the large deck keeps the shelf), and its rows are the
  real links there. The label's View N interviews button becomes the
  series' own card (reel and count band, "Browse this series" where the
  card has the name, so the name isn't repeated), rising in with each
  series so the change is seen. The lead card is named "Browse by series".
  Rejected: option 1 (the index with the button kept) and option 2 (deck
  and index on top, the text below the fold at 1440). Under 1280px nothing
  changes.
- **2026-12-10: the deck shows the series' size; the link is text.** The
  series' card in the label repeated the deck's reel and didn't read as a
  link, so it's gone: "Browse this series" is a text link under the
  description, and the deck's reel flanges are translucent, so the tape
  pack's size shows whole as each series winds on. Rejected: a still life
  of tape boxes beside the deck with the series' case leaning on it (a
  second reel, or an empty case, beside the one on the deck).
- **2026-12-10: one Remembered and recorded chart, in two places.** Browse
  by series on /v2/oralhistory has a Series / Timeline switch on its rule,
  in place of Search them all (the lead card and each series already link
  to search), as the carousels' switches stand. Timeline is the chart of
  Yours to Explore's Oral History drawer, never a copy: the same
  `_palefire_cabinet()` builds it from the same row of
  data/special-ledger.json, the same include draws it
  (includes/memory-chart.html.twig) and the same styles and script run it,
  so any edit shows in both. From 64rem only, as the drawers: the chart has
  no narrow form. The index beside the deck starts at the first series (no
  lead row).
- **2026-12-10: the deck's caption ends in facts and the slab.** The caption
  keeps its top on the line it shares with the reels and the list; its foot
  is held level with the deck's: a facts row as an exhibition's (Interviews,
  Remembered, Recorded) with the exhibitions' slab under it ("Browse this
  series", `.pf-exhibit-button--primary`), so a short description leaves a
  planned gap, not an empty corner. The years are the chart's own (each
  series' row, matched by its search link), first to last; a series the
  chart doesn't date shows dashes, so the row never jumps. Rejected: the
  text column starting lower (no clean line to meet: the deck's top is in
  perspective) and the plain text link at the foot alone.
- **2026-12-11: the series index selects on click.** As the exhibitions
  band's index, a row is a button: a click (or Enter) puts its series on
  the deck and marks it current; pointing at a row no longer changes the
  deck, and the caption's Browse this series button opens the interviews.
  Where the index shows (80rem) the caption is read and its button is in
  the tab order, named for its series. The shelf's cards (64 to 80rem) stay
  links that put their series on the deck when pointed at.
- **2026-12-14: the Quick Start is three steps, numbered.** The Williams
  Center wanted one way to an interview, in order, not three ways to pick
  from: 1 Discover an interview (Combined Search, its abstract), 2 Request it
  (the catalog's Find Item and Request Item, then a visit or a copy), 3
  Listen your way. Numbers, not letters, as the Steps pattern rules:
  letters for alternatives, numbers for a sequence. Step 3's stops are the
  endings (the Reading Room, walk-in during open hours, or your own copy
  on your own device), so they are a plain list and their diamonds have no
  line between them. Listen in the LDL is gone: the director's markup
  struck it. Meet with our staff (the old C) became a Reach out line under
  Before you visit. The Record tab reads Create (its anchor stays
  #record), and its ways went from D, E, F back to A, B, C, since Research
  no longer uses letters.
- **2026-12-14: an "or" between step 3's diamonds.** No line read as
  unfinished, and a dashed line would still say "then" (and, on transit
  maps, "not yet built"), so a small mono "or" sits where the line was.
- **2026-12-14: Quick Start Guides become content.** One Quick Start node
  per guide (Special Collections; Oral History Research and Create), picked
  by the hero's or tab's Quick Start field, so editors change the words
  without a theme release. Paths and stops are paragraphs; Find Item and
  Request Item, used five times, are Paragraphs Library items, so one edit
  changes every guide. Screenshots are Media with their alt text. Modular
  page editors can edit them. Limits keep the layout: three paths, four
  stops, short labels. The theme keeps its built-in guides as the fallback
  while the field is empty. Rejected: a structured list in guide text, as
  the location pages' Steps (too fragile for icons, panels and
  screenshots); copies of the shared stops (five places to keep in step).
  The location pages' Steps stay as they are.

## Exhibitions

- **2026-12-14: two pictures in one frame are a pair, marked by Align
  "1 0 0 0".** Two figures of an image group, the first laid over the second
  as it is (a page before and after). The pair's wall tile shows both,
  split down the middle, and a wall that opens on one has a slider on its
  lead. Chosen so "A New Look for LSU Libraries" stops showing mostly old
  screenshots: every lead and every pair's tile was its Before. The mark is
  the existing Align field at its identity value, not a new field or a
  size test, because since 2026-12-11 only an aligned pair is compared at
  all (an unaligned two are pages), so the redesign pairs needed it anyway.
  A drawing turned and scaled onto its proof is aligned but not in one
  frame, so Audubon's tiles and leads are unchanged. Only a lead taken from
  the gallery's first picture gets the slider, never one an editor chose.
  The slider is a range input the size of the picture, so pointer, touch
  and keys share one control; the names sit in the bottom corners because
  a screenshot's top corners hold its logo and icons.
- **2026-12-14: "A New Look for LSU Libraries" argues the dark default in
  our own terms.** Its research gallery cites Nielsen Norman Group articles
  only where they support a choice (scope starting on All, visible menus,
  reader-set colors, non-blocking panels, motion, captions, consistency,
  folded long text). The two dark mode articles and the carousel article
  are left out: this site is a special case, long seated research sessions
  and public research stations, and Settings changes the color in one
  click. The mega menu article is left out because the menus are plain
  lists. The public page names Origami and Palefire once, in its
  introduction.
- **2026-12-16: a manuscript's transcription is a typeset sheet, not a wipe
  or an overlay.** The Transcription button fades the scan into level type of
  one size that takes the height it needs and scrolls; the chosen line's
  handwriting shows in a strip under it, over its words. A wipe cuts every
  line mid-sentence and a half fade makes hand and type both unreadable. Type
  laid along the slanted lines was mocked up
  (`docs/mockups/manuscript-transcription.html`) and was too small and uneven
  to read. Matching is by line, not by word. The full transcription stays in
  the panel, folded.
- **2026-12-18: the chosen line's handwriting opens under it in the sheet.**
  The strip under the sheet put the hand far from its words, and the eye had
  to cross the page to compare them. Now it opens between the chosen line and
  the next, with the same tint and bar, and the other lines dim to a color
  that still reads at 4.5:1. Lines it moves slide rather than jump. Pointing
  further down, the chosen line rises to the pointer; keeping it still by
  scrolling was tried and fails at the top of the sheet, where there is no
  room to scroll. Laying the hand over the next lines was rejected: it hides
  the text and chases the pointer. The hand is a little smaller than in the
  strip (the sheet's width, not the stage's); trimming the scan's margins
  was measured and gains under 10%, as the pages are written edge to edge.
  The same day the sheet went dark around them: the lines not chosen are
  dimmed light text on `#1f1a14` (5:1), and only the chosen line and its
  hand stay on paper, a lit band in the dark viewer. Dimmed ink on paper
  read as faded rather than set aside.
- **2026-12-11: "Exhibition text" heads the entry's text in the object view.**
  Chosen over "Curators' text" (wrong where students or fellows wrote it)
  and "Panel text" (the viewer's column is already called the panel, and a
  museum panel is a room's wall text, like the gallery intros).
- **2026-12-11: one strip, no page turner.** In the object view every page
  of every book is a stop on the strip, with a hairline bracket over a
  book's pages; the "Page 1 of 3" turner under the picture is retired, as
  a book in a set had both. An aligned pair is still a comparison.
- **2026-12-11: texts hang with the pictures they discuss.** The pairing
  audit (`docs/exhibition-pairing-audit/`) found essays and their pictures
  hung as separate entries. `scripts/palefire_exhibit_pairings.php` applies
  `scripts/data/exhibit-pairings.json`: an essay takes the figures and books
  of the entries it names, and a gallery's opening essay moves onto the
  gallery. Two or more pictures open as a set with a strip (one at a time,
  names in the text show theirs); a big group of photographs stays its own
  entry. Old anchors live in State `palefire.exhibit_was` and print as
  `data-pf-was`, so links keep working. On the wall the count is "×3" after
  the picture mark, not words, and the chip keeps the reading time.
  Skipped rows and why are in the JSON.
- **2026-12-08: newspaper front pages from NewsBank wait for permission.**
  Four *Morning Advocate* pages are held until The Advocate grants permission
  by email; the steps are in `docs/rpoe-advocate-pages.md`. The licensed
  images never go in this repo.
- **2026-12-07: the RPOE timeline is the exhibition's map.** It is a band
  under the cover, not chapter 01: no number, no next placard. The walls stay
  as the rooms. The Nation wall folds into the map as a muted background lane
  (Display value `context`, "Timeline context"); a context gallery leaves the
  page contents, count and stats. The band shows one line by default (gallery
  lanes in Options), with one toolbar under it and an overview strip with a
  draggable window. The event under the band uses the exhibitions carousel
  layout. Reason: four lanes, numerals, and two ways through the same 56
  events overwhelmed casual visitors. Plan and prototype:
  `docs/mockups/rpoe-timeline-plan.html`, `docs/mockups/rpoe-prototype.html`.
  Still open: the timeline gallery intro says "four galleries", and the
  Nation's clips can't be reached once folded.
- **2026-12-10: an exhibitions band can open on a different exhibition each
  visit.** Opening exhibition (`field_tile_opening`, Section options of a
  Content section): first (default), random, or random among those marked
  Featured for the Exhibitions page. The pick is made in the browser, never
  in PHP, because Internal Page Cache would freeze a server-side pick for
  every anonymous visitor. The last item is never picked (the band does not
  loop, so Next would be dead), a new one is picked on every load and
  reload, the pick is kept by URL in sessionStorage only for Back and
  Forward (keeping it for the whole visit made reloads look broken), and
  crawlers and no-JS readers get the first. Not offered
  on the band that opens the Exhibitions page: its first canvas is the LCP
  image, loaded eagerly.
- **2026-12-10: one standard for exhibition cover labels.** The label reads
  Title, date. Maker. Medium. View record, as one line on the exhibitions
  band's progress rule. The title is the picture's own name; the date a
  year, range or decade, with "ca." (never "c." or "About"); the maker who
  made it, with dates when known, never a lender or collection and empty
  when unknown; the medium what it is, then where it is held with its call
  number, a lender's "Courtesy of" included; the link the record the
  exhibition review matched. The values live in
  `scripts/palefire_exhibit_cover_labels_standard.php`.
- **2026-12-10: one standard for exhibition cover labels.** The label reads
  Title, date. Maker. Medium. View record, as one line on the exhibitions
  band's progress rule. The title is the picture's own name; the date a
  year, range or decade, with "ca." (never "c." or "About"); the maker who
  made it, with dates when known, never a lender or collection and empty
  when unknown; the medium what it is, then where it is held with its call
  number, a lender's "Courtesy of" included; the link the record the
  exhibition review matched. The values live in
  `scripts/palefire_exhibit_cover_labels_standard.php`.
- **2026-12-11: the picture viewer's links are stacked slabs, and each
  picture names its file.** View's links (catalog record, finding aid,
  Louisiana Digital Library) are full-width slabs one over another, each
  opening in a new tab with an arrow, rather than underlined words in a row:
  the panel has the room, and a row of two or three wrapped unevenly. A
  File row ends the credit with the pixel size, kind and weight of the file
  the viewer opens full screen (not the archival original, which the site
  does not keep), as a museum's image record does. The title page's cover
  opens with its object label, as every item does.
- **2026-12-11: with an index beside the canvas, the band's picture sits
  under one round, even wash, as bright as the text allows, with no
  spotlight and no backing behind the list.** Inside a circle centered on
  the cover (7.6rem past the band's middle, 9.25rem from xl, at 46% of the
  height) the wash is 81% of the band color, out to 14rem (18rem from xl);
  past that it eases on a Gaussian curve to the band color by 38rem
  (46rem), so it shows no edge and is never lighter than 81%. Short top and
  bottom fades join it to the bands around it; the picture is blurred 2px.
  The darkness is calibrated on a pure white picture, the worst case: at 81%
  and .62 opacity every text keeps 4.5:1 over white, the list included, so
  over any picture. `js/exhibit-showcase.js` raises the opacity per picture
  from its brightest point under the text (a point a fraction s of the way
  to white composites like white at s times the opacity), up to .9.
  Archival scans nearly always have white paper under some text, so most
  pictures stay at .62. Reason: the cover sits 1.3rem from the title and
  figures and 2.5rem from the list, so any pool lighter than the text
  allows either reached the text or hid behind the cover. Tried first: a
  straight band of light (a stripe), a small spotlight blurred 6px (too
  dark and blurry), a wide ellipse with a straight fade (an edge, and the
  description at 3.6:1), a ramp darkening the wash before the list (it
  blacked out wide screens' margins), a tall ellipse (a column of light), a
  26rem circle clipped by a text-column layer (still a column), a pool on
  the cover's right edge (hidden by the cover and list), a Gaussian pool
  with a darker 90% wash around it, a pool centered on the cover (only a
  glow at its corners), and a flat even wash (fine, but square). No
  backdrop blur behind the list: nearly invisible over the blurred
  picture, and redrawn on every frame of each crossfade. Picked
  2026-12-11. Bands without an index keep the old wash.

- **Captions keep the transcript's word order.** Timing may move, words never
  do (`docs/read-along-captions.md`).

## Location pages

- **2026-11-01, on hold: desktop booking dock.** Only on rooms bookable
  through LibCal. Collapsed, it shows availability, Book, and the contents
  ring; the booking opens in a side sheet beside the page at 1280px and up,
  and in a drawer below that. Room facts and policy marks stay out of the
  dock; below 1280px the sheet gets a fact strip (seats · sound · floor), and
  step 2 lists limiting rules in words above Reserve. Rooms booked by request
  (Lecture Hall) get no dock. **Wait until the location pages are finished.**

## Guides

- **2026-12-11: Day by day is a calendar, not a list.** A guide’s log shows as a
  planner grid (a row a month, newest first; a column a day), and a day’s
  entries open in a popover, newest first. The list of dated blocks no
  longer prints: both at once doubled a page that was already the longest on
  the site, and every dated heading was an "On this page" link. The scripts
  keep writing the log oldest first, since Changes by week counts from it.

- **2026-12-11: Likes, shares and saves on Instagram Statistics count per post.**
  Each month adds up the posts that went out in it, over each post’s whole
  life, from the post counts already kept (exports and the nightly pull).
  Meta’s per-day account totals would match Reach and Views, but Business
  Suite exports lack them and the history would hang on a two-year API
  backfill. They stand with the other figures, in the big numbers and the
  table; profile visits are hidden to make room, so the table stays at
  eight columns and fits at 1024 with its sticky header. Hidden figures
  (`InstagramStats::HIDDEN`: profile visits, link clicks) are still kept;
  link clicks came from exports only, so were mostly partial.

- **2026-12-11: Instagram insights weigh events by a day’s average.**
  The first dated event is set against as many days before it and the same
  days a year earlier, so spans of any length compare, and the year before
  shows the season (the fall semester) the days just before cannot. Events
  are dated list items in the block, not code, so editors add them.

- **2026-12-12: Instagram long-term reach is measured in posts, not days.**
  The committee's share is read against its share of the posts made (40 of
  469), not of the days, since the posts are what it changed. A typical post
  is the median, so one post that spreads far moves it little. Posts before
  the nightly pull (Dec 9, 2024) come from the team's monthly exports as day
  and reach only (`scripts/data/instagram-history.json`); a post's lifetime
  reach lands within about 5% of its export's, so the two make one line.
  Totals are not added across the exports' gaps (May 2022 to April 2024,
  September 2024): the strips start with the pull. Collaborations hosted on
  another account have no reach and are left out, not counted as zero.

- **2026-12-12: Instagram Insights leads with single multiples, for a meeting.**
  The page has to make the committee's case at a glance, so each figure is
  one multiple with its raw numbers under it, never a share or a percent
  change. Per-post figures use the median, the cautious number (averages run
  four to five times higher, lifted by the viral posts); totals are set
  against a whole year (2025). Each is also set against the same weeks a
  year before, since the school year is seasonal. The weekly timeline left
  Insights: it repeated the report's chart, which now carries the events.

- **2026-12-12: The Instagram report counts posts, and leads with them.**
  Every other figure comes from the posts made, so Posts comes first, and it
  answers "you just posted more" at a glance (the committee posted less).
  Its change carries no up or down color: more posts is not better. The
  report's span stays the nightly pull's (from Dec 2024): the exports hold
  per-post figures only, and adding up per-post reach counts a person more
  than once, so they never join the account's figures.

- **2026-12-12: A typical-post multiple needs 10 or more before.** Shares
  went from a median of 2 to 7, and "3.5×" from single digits overstates
  it in a meeting. Below 10 the figure is left out of the typical-post rows;
  totals keep it, being in the thousands.

- **2026-12-12: Insights' per-day figures are multiples, also before the
  viral post.** Day totals mix how often the account posted with how each
  post did, and since Nov 22 they rest on the viral posts, so each also
  shows the multiple up to the day before (a date window, since daily
  reach cannot have a post taken out). Some fall under 1x; that is shown.

- **2026-12-12: A month the list of every post skips had no posts.** The
  API lists every post kept, so from its first month (Dec 2014) to the
  pull, a month without one counts zero posts, likes and comments, not a
  `//` break (Jan to Jul 2015, Jul 2016, Jul 2019). Breaks are left for
  figures with no record.

- **2026-12-12: The committee's span can end.** Insights counts the
  committee's posts only: an event whose words start "End:" closes the
  span the day before it. It sits in the page's own list rather than in
  code, so it can move, and it is not marked: the wording stays "since
  Sep 15" and the weekly chart runs on.

- **2026-12-12: Older months list their most liked posts.** The API's
  list of every post gives caption, link, likes and comments but no views
  or reach for posts over about two years old, so months before the pull
  rank by likes, and the box says "Most liked posts" there. They are kept
  in their own State key so the nightly pull's stays small.

- **2026-12-12: The Years list sits under the chart.** Beside the title it
  read as part of it ("Reach by month 2025–2026"); at the end of the key,
  labeled "Years", it reads as a control.

- **2026-12-12: The table opens on the pull's months, and its note is two
  lines.** With rows back to 2014 the table ran to 136 months; it opens on
  Dec 2024 onward, the rest behind Show earlier months. The note had grown
  into a paragraph; it now says what the marks mean, then where each
  figure starts (from the data, so it stays right) and, in one sentence,
  where the older figures come from.

- **2026-12-12: Comments is a figure of its own.** Like likes, a post's
  comment count is a live counter Meta keeps for every post, so it reaches
  back to 2014 where reach and the rest cannot. It sits after Likes; the
  nine figures are three rows of three from 40rem.

- **2026-12-12: Posts and likes reach back to 2014; by month the chart
  shows two years at a time.** The exports' gaps were missing files, not a
  quiet account: the API lists every post, so posts and likes by month come
  from it wherever the exports don't cover a month whole. Reach, views,
  shares and saves stay blank there, as Meta no longer keeps them for old
  posts. 145 months in one row left bars about 2px wide on a phone, so by
  month the chart shows two years, the last two first, with a Years list;
  a month picked elsewhere moves it to that month's years. Quarters and
  years still show every period; by quarter, a narrow chart names every
  other year.

- **2026-12-12: The report reaches back to 2021 where the exports allow.**
  Post figures before the pull come from the team's exports, a month only
  when every post in it has the figure (2021-22 left most likes blank).
  Each figure starts at its own first month and a run without records is
  one `//` break, not empty columns. Reach, views, interactions and follows
  stay with the pull: the exports have no account-wide totals, and
  per-post sums would be a different measure.

- **2026-12-12: The Instagram page has no Long-term reach section.**
  Insights already sets the committee against earlier posts; the 40
  against the 429 read weakly as sums and added little. A Conclusion takes
  its place: written figures dated Dec 12, 2026, claiming what the changes
  came with, not what each caused. The template and reach() are kept
  unused until a cleanup.

- **2026-12-12: Long-term reach is the 40 posts against the 429 only.**
  The typical-post month chart and its figures repeated what Insights
  says about a typical post, over a span with long gaps in the records.

- **2026-12-12: The per-day row compares the same weeks only.** Its
  "before Nov 22" lines split the row's one comparison in two; the
  typical-post rows already set the viral posts aside.

- **2026-12-12: Long-term reach cards lead with sum against sum.** The
  committee's 40 posts against the 429 before, as a multiple like every
  other card (1.0x reach), over the two sums as bars. Per-post multiples
  were offered and declined: the section is about the 40 against the 429.
  This replaces the share as the large figure in the entry below.

- **2026-12-12: Long-term reach shares are Insights cards.** One way to
  read a comparison across the page: a large figure over two labeled bars.
  The share is the large figure, not a multiple: the 40 posts' totals sit
  just under the 429 before (0.99x), and a per-post multiple would rest on
  averages the viral posts inflate. Replaces the share strips below.

- **2026-12-12: The Instagram page has no rulers.** The Insights rulers
  of the posts before and after the viral post went the way of the period
  ruler: the rows already carry those figures as plain numbers.

- **2026-12-12: Long-term reach has no period ruler.** Log spacing,
  labels on both sides and periods of unequal length (a month, a year) took
  explaining, and the month chart shows the same climb plainly. A plain
  bar list was offered and declined; the periods only feed the figure.

- **2026-12-12: The share strips show one share against one fair share.**
  A fill from the left for the committee's share of each total and a tick
  at its share of the posts replace the year-shaded strips and the zoom
  wedge from the posts strip, which needed explaining before they read.

- **2026-12-12: Insights compares like seasons and says what is on
  record.** The "two lucky posts" objection is answered on the
  typical-post figures (the median without the two most viewed), not on
  the totals, where it repeated four times. Insights opens with a
  few sentences on the committee's results, written from the live figures
  so they never go stale. The per-day table drops "the days before" (mostly summer
  break) for the same weeks a year before. Each row holds one comparison,
  the one its header names: the totals row no longer adds a line against
  every post on record. Gaps in the record are drawn and named rather
  than left blank.

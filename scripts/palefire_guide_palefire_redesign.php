<?php

/**
 * @file
 * Guide page: "Palefire Redesign Project", the living project record for the
 * whole lib.lsu.edu redesign (the Palefire theme), as a Modular page in guide
 * mode. Run palefire_guide_setup.php and palefire_guide_blocks_setup.php
 * first.
 *
 *   drush php:script scripts/palefire_guide_palefire_redesign.php
 *   drush php:script scripts/palefire_guide_palefire_redesign.php -- apply=1
 *   drush cr
 *
 * A dry run unless apply=1. Built the same way as
 * palefire_guide_ldl_migration.php and palefire_guide_index_search.php: this
 * script is the page's source and can be run again. A new page is created
 * UNPUBLISHED; after that each build replaces the intro and sections in a new
 * revision, and stops if the page was edited in Drupal or has a newer draft
 * (force=1 overrides the first).
 *
 * Optional arguments after "--": apply=1, force=1, format=<text format>,
 * path=<alias> (default /v2/guides/palefire-redesign-project).
 *
 * Project guides with their own pages (Combined Search, the LDL Quartex
 * migration, the style guide) are linked, not copied: their detail stays on
 * their own pages. Status changes go in "Status at a glance" and
 * "Workstreams", and each working day's work goes in "Day by day" at the end.
 * Each Day by day bullet starts with its kind of work, such as
 * "<li>[design] …" (the keys in $kinds below); the build counts them into
 * "Changes by week" and takes the tags out of the page. The log is written
 * oldest first, but "[day-grid:2026]" in its first text makes the page show
 * it only as a calendar, newest month first (Drupal\palefire\DayGrid).
 * This page may be published, so security findings and server details stay
 * out of it.
 */
declare(strict_types=1);

use Drupal\field\Entity\FieldConfig;
use Drupal\node\Entity\Node;
use Drupal\paragraphs\Entity\Paragraph;

if (PHP_SAPI !== 'cli') {
  return;
}

$args = [];
foreach ((isset($extra) && is_array($extra)) ? $extra : [] as $arg) {
  if (str_contains((string) $arg, '=')) {
    [$k, $v] = explode('=', (string) $arg, 2);
    $args[trim($k)] = trim($v);
  }
}
$apply = ($args['apply'] ?? '') === '1';
$force = ($args['force'] ?? '') === '1';

foreach (['guide_section', 'guide_text', 'guide_accordion'] as $id) {
  if (!\Drupal::entityTypeManager()->getStorage('paragraphs_type')->load($id)) {
    throw new \RuntimeException("'$id' not found. Run palefire_guide_setup.php first.");
  }
}
foreach (['guide_flow', 'guide_status_board', 'guide_stats', 'guide_code'] as $id) {
  if (!\Drupal::entityTypeManager()->getStorage('paragraphs_type')->load($id)) {
    throw new \RuntimeException("'$id' not found. Run palefire_guide_blocks_setup.php first.");
  }
}

$title = 'Palefire Redesign Project';
$old_titles = [];

// Guide text uses the WYSIWYG format (machine name or label "WYSIWYG"),
// never full_html.
$formats = filter_formats();
$format = $args['format'] ?? NULL;
foreach ($format === NULL ? $formats : [] as $id => $candidate) {
  if ($id === 'wysiwyg' || strcasecmp((string) $candidate->label(), 'WYSIWYG') === 0) {
    $format = $id;
    break;
  }
}
if ($format === NULL) {
  throw new \RuntimeException('No WYSIWYG text format found. Pass format=<machine name>.');
}
if (!isset($formats[$format])) {
  throw new \RuntimeException("Text format '$format' not found.");
}

// Content helpers: plain arrays, so a dry run creates nothing and the
// fingerprint covers exactly what the page will say. ------------------------

$sections = [];
$section = function (string $heading, array $blocks) use (&$sections): void {
  $sections[] = ['title' => $heading, 'blocks' => $blocks];
};
$text = fn (?string $heading, string $body, string $style = 'default') => [
  'kind' => 'text',
  'heading' => $heading,
  'body' => $body,
  'style' => $style,
];
$accordion = fn (?string $heading, array $items, string $intro = '') => [
  'kind' => 'accordion',
  'heading' => $heading,
  'intro' => $intro,
  'items' => $items,
];
$flow = fn (?string $heading, array $steps, string $caption = '') => [
  'kind' => 'flow',
  'heading' => $heading,
  'steps' => $steps,
  'caption' => $caption,
];
$step = fn (string $title, string $note = '', string $kind = 'step', string $link = '', string $group = '', string $if = '', string $then = '', string $then_note = '', string $tone = 'plain') => [
  'title' => $title,
  'note' => $note,
  'kind' => $kind,
  'link' => $link,
  'group' => $group,
  'if' => $if,
  'then' => $then,
  'then_note' => $then_note,
  'tone' => $tone,
];
$status = fn (?string $heading, array $items) => [
  'kind' => 'status',
  'heading' => $heading,
  'items' => $items,
];
$stats = fn (?string $heading, array $items) => [
  'kind' => 'stats',
  'heading' => $heading,
  'items' => $items,
];

$intro = '<p>The project record for the new LSU Libraries website, built on the Palefire theme: what it covers, where each part stands, what was decided, what is still open, and what was done each day.</p>';

// Sections. ----------------------------------------------------------------

$section('Purpose', [
  $text(NULL, <<<'HTML'
<p>Palefire is the new design for lib.lsu.edu: a Drupal 11 theme with the calm of a museum website, Swiss type and grids, reading colors chosen for long research sessions, and WCAG 2.2 AA throughout. It is being built in the open on the live site, under /v2, beside the old pages, one section at a time.</p>
<p>This page is the overview. It says what each part of the redesign is, where it stands and what comes next, and links to each part's own guide where there is one. It does not repeat them.</p>
HTML),
  $text('Project guides', <<<'HTML'
<ul>
<li><a href="/node/133022">Combined Search Project</a>: the new search page, with its own status board and Day by day log.</li>
<li><a href="/v2/special/guides/ldl-quartex-migration">LDL Quartex Migration</a>: the Louisiana Digital Library's move to Quartex, which runs beside the redesign.</li>
<li><a href="/v2/guides/exhibition-migration-review">Exhibition Migration Review</a> and <a href="/v2/guides/special-collections-exhibitions">Special Collections Exhibitions</a>: how the oral history and Special Collections exhibitions moved, with every correction for curators to check.</li>
<li><a href="/v2/special/internal/styleguide">Palefire style guide</a>: the palette, type, components and the rules behind them, for editors and developers.</li>
<li><a href="/v2/internal/analytics">Website Analytics</a>: the last 28 days of visits, searches and Combined Search feedback, and the main pages’ Lighthouse scores, for staff only.</li>
<li><a href="/v2/internal/broken-links">Broken Links</a>: live broken link figures, sorted the Siteimprove way, for staff who look after the website.</li>
</ul>
HTML),
]);

$section('Status at a glance', [
  $text(NULL, <<<'HTML'
<p><strong>Status as of Thu 12 Nov 2026:</strong> the Special Collections section at /v2/special is built and live, with its landing, guides, exhibitions, location pages, Ask us form and mobile dock. Combined Search is running at /v2/search and the header's Search drawer uses it, while the site's other search forms still go to the old page. The staff directory is at /v2/staff. The style guide records the palette and components and grows with them. Analytics label every page by its section and kind, so reports carry over when /v2 is dropped, and a staff-only Website Analytics page shows the figures. Combined Search asks visitors whether they found what they needed, ahead of sharing it for testing. Still ahead: pointing the remaining searches at Combined Search, the desktop booking dock, the Alma connection, and the move from /v2/special to /special.</p>
HTML, 'callout'),
  $stats(NULL, [
    ['30', 'Days since the first Modular page, Tue 13 Oct'],
    ['900+', 'Changes to the theme'],
    ['3', 'Project guides linked here'],
  ]),
]);

$section('Day by day', [
  $text(NULL, <<<'HTML'
<p>What was done on each working day, newest first. Each day with work is shaded by how much changed; pick one to read that day’s changes. Combined Search and the LDL migration keep fuller logs in their own guides.</p>
<p>[day-grid:2026]</p>
HTML),
  $text('Sun Sep 27: The theme starts', <<<'HTML'
<ul>
<li>[feature] Started the Palefire theme for Drupal 11, with Font Awesome icons and the current page in the breadcrumb.</li>
</ul>
HTML),
  $text('Tue Oct 13 to Wed Oct 14: Modular pages', <<<'HTML'
<ul>
<li>[feature] Added Modular pages: full-width scroll sections with a table of contents beside them, and video in sections.</li>
</ul>
HTML),
  $text('Thu Oct 15: Sections, sidebar and the first building map', <<<'HTML'
<ul>
<li>[design] Sections got full-page backgrounds under a frosted header and sidebar, and dark sections got dark chrome.</li>
<li>[feature] Drew the Hill Memorial building map: pick a room in the legend and it lights up on the drawing.</li>
<li>[feature] Started the Special Collections landing, with a Visit card showing hours and directions.</li>
</ul>
HTML),
  $text('Fri Oct 16: Header, guides and reading colors', <<<'HTML'
<ul>
<li>[feature] New header, logo and drawers for Hours, Search and Settings, and Swiss styling for the events carousel and hero.</li>
<li>[feature] Started guide pages, using LibGuides' content model so guides can move across.</li>
<li>[feature] Added reading colors and a reader font setting, and versioned the theme's files so updates reach visitors at once.</li>
</ul>
HTML),
  $text('Sat Oct 17 to Sun Oct 18: Phones and Twilight', <<<'HTML'
<ul>
<li>[feature] Built the phone header and full-screen menu, with drawers that open over it.</li>
<li>[design] Twilight became the default reading color, and every hover uses the same timing.</li>
<li>[design] Soft hairlines replaced solid lines, the landing hero got its first lead panel, and the tile showcase arrived.</li>
</ul>
HTML),
  $text('Mon Oct 19 to Tue Oct 20: The landing hero', <<<'HTML'
<ul>
<li>[feature] The Special Collections hero filled the first screen and drew back like a curtain to reveal the map.</li>
<li>[feature] Built the first draft of How to Use Special Collections, with request paths drawn as subway lines, and switched guides to the WYSIWYG text format.</li>
<li>[feature] Added the Quick Guide to the landing.</li>
</ul>
HTML),
  $text('Wed Oct 21: Exhibitions and Louisiana Newspapers', <<<'HTML'
<ul>
<li>[feature] Built exhibition pages, and rebuilt AVES, Occult Science and Audubon as the first three.</li>
<li>[feature] Built the Louisiana Newspapers guide with a clickable parish map and family trees.</li>
<li>[staff] Reorganized the README as a reference with a short changelog.</li>
</ul>
HTML),
  $text('Thu Oct 22 to Fri Oct 23: A Swiss homepage', <<<'HTML'
<ul>
<li>[feature] The Special Collections footer appears on Special Collections pages, and the Main Library footer elsewhere.</li>
<li>[design] Reworked the hero on a sixteen-column grid with hero banners, this week's hours and the Quick Start as a timetable.</li>
<li>[feature] One full-screen viewer for exhibition images and family trees, From the stacks, and the A New Look for LSU Libraries exhibition with before and after pairs.</li>
</ul>
HTML),
  $text('Mon Oct 26: Parking, glossary and Mossville', <<<'HTML'
<ul>
<li>[feature] Added parking guides and the Special Collections Glossary, and calmer page transitions.</li>
<li>[feature] Built the Mossville History Project exhibition, with clips that play with transcripts.</li>
</ul>
HTML),
  $text('Wed Oct 28 to Thu Oct 29: Gallery openings', <<<'HTML'
<ul>
<li>[feature] Audubon's manuscripts as whole pages with transcriptions, exhibition titles in Playfair Display, and the reading rail for the table of contents.</li>
</ul>
HTML),
  $text('Fri Oct 30: Ask us and program pages', <<<'HTML'
<ul>
<li>[feature] Added the Ask Special Collections form with its FAQs, sending questions through LibAnswers.</li>
<li>[feature] Added program pages for research grants and fellowships, and exhibition readings drawn as book covers.</li>
<li>[staff] Switched theme copy to American spelling, and tidied the edit forms for editors.</li>
</ul>
HTML),
  $text('Sat Oct 31: Staff directory, style guide and location pages', <<<'HTML'
<ul>
<li>[feature] Built the staff directory at /v2/staff and Who to ask.</li>
<li>[staff] Started the Palefire style guide.</li>
<li>[feature] Built the first location page, the Lecture Hall, and the Exhibitions page.</li>
<li>[feature] Room photos in the building map's tooltips, Written at Hill as a shelf of books, oral history transcripts that light up with the audio, and the 404 page as an empty display case.</li>
</ul>
HTML),
  $text('Sun Nov 1 to Mon Nov 2: Mobile dock and Quiet Study', <<<'HTML'
<ul>
<li>[feature] Added the mobile dock on Special Collections pages: hours, the next step and Contents at the bottom of the screen.</li>
<li>[feature] Built the Quiet Study page as the second location page, and one button system for the whole site.</li>
<li>[staff] Agreed a design for a desktop booking dock, on hold until the location pages are done.</li>
</ul>
HTML),
  $text('Tue Nov 3 to Wed Nov 4: Section tabs and a new hero', <<<'HTML'
<ul>
<li>[feature] Section tabs (Research, Study, Ask us) head the Quick Start, and glossary terms can be tapped for a definition in guide text.</li>
<li>[feature] Rebuilt the Special Collections hero as a split cover with Highlights, and gave the landing a numbered contents index.</li>
</ul>
HTML),
  $text('Thu Nov 5: Project guides and Combined Search', <<<'HTML'
<ul>
<li>[feature] Added guide blocks for flow charts, status boards, figures and code, and built the LDL Quartex Migration guide with them.</li>
<li>[feature] Put the first build of the new search page on production. Its daily log continues in the <a href="/node/133022">Combined Search Project</a> guide.</li>
</ul>
HTML),
  $text('Fri Nov 6: Search on the landing', <<<'HTML'
<ul>
<li>[feature] The Special Collections hero search opens the new search page, its first link from the site.</li>
<li>[staff] Started the Combined Search guide's status board and Day by day log.</li>
</ul>
HTML),
  $text('Mon Nov 9: Header search and the Union Art Gallery', <<<'HTML'
<ul>
<li>[feature] The header's Search drawer searches the new page, and the phone menu got search and described sections.</li>
<li>[feature] Built the LSU Union Art Gallery exhibition, and reworked the Cream and Lavender reading colors.</li>
</ul>
HTML),
  $text('Tue Nov 10: Combined Search and print', <<<'HTML'
<ul>
<li>[design] The search page took its name, Combined Search.</li>
<li>[design] Printing now gives clean black-on-white pages across the site, and copy prices are shown per item.</li>
</ul>
HTML),
  $text('Wed Nov 11: Crosswalk guide and analytics', <<<'HTML'
<ul>
<li>[feature] Built the MODS Field Crosswalk guide, with a wide section option for guides.</li>
<li>[feature] Combined Search: About this item, oral history series, and Oral histories as its own source.</li>
<li>[staff] Added the analytics labels and events: page section and kind on every page, page views between pages and Combined Search searches.</li>
</ul>
HTML),
  $text('Thu Nov 12: Analytics live, feedback and a staff report', <<<'HTML'
<ul>
<li>[staff] Analytics went live: GTM version 10 added the Palefire tags, GA4's own history page views were turned off, and version 11 counts the old site's pop-up pages.</li>
<li>[content] Merged Ordering Copies into How to Use Special Collections.</li>
<li>[design] The Ask us form became a carved sheet with a Send key, and the search buttons were restyled on both searches.</li>
<li>[staff] The style guide now explains the palette, and started this project guide.</li>
<li>[design] New favicons: the official LSU letters, gold in dark mode.</li>
<li>[feature] Combined Search: a Show more list can be shared or reloaded without losing its results, with a Copy link button, and the first result shows without scrolling. The Search drawer can send the typed words to Discovery or the Catalog.</li>
<li>[feature] Combined Search asks "Did you find what you needed?" under the results. An answer opens a feedback form in a drawer, with the search filled in, so visitors keep their results.</li>
<li>[performance] Smoother scrolling: the page restyles about half as much while scrolling, and the Written at Hill shelf can be dragged with the mouse.</li>
<li>[staff] Analytics now also count controls used, searches that found nothing, results opened and feedback, and a staff-only Website Analytics page shows the last 28 days, updated each night.</li>
</ul>
HTML),
  $text('Fri Nov 13: Analytics catch-up', <<<'HTML'
<ul>
<li>[staff] This guide caught up with the afternoon of Nov 12, and the Website Analytics figures now refresh every night.</li>
<li>[staff] The Website Analytics page shows the mode of each search (All, Research, Special Collections or Website) beside its words, and Combined Search now sends each filter chosen, for a Filters chosen table on the same page.</li>
<li>[design] Combined Search: each section now ends in a full-width row leading to its full list (Show all Discovery results, with the total and a gold arrow) on the same gray slab as the Open online buttons, easier to find than the small link at the far right it replaces.</li>
<li>[design] Buttons: the gray buttons site-wide (Quick Start Guide and Visit links, account buttons, FAQ buttons, Combined Search's row buttons) now answer hover and focus with a slightly deeper gray and a thin accent line drawn along the bottom, instead of turning fully white or black with the words reversed. Main actions such as Search and Plan a research visit keep the full fill.</li>
<li>[fix] Newsletter review page: the round Comment buttons on narrow screens now show the same feedback icon as /v2/search, instead of a blank circle; the close buttons show an X again.</li>
<li>[design] Newsletter review page: the feedback form now says a name is optional, so reviewers can leave notes anonymously.</li>
<li>[design] Newsletter review page: the past issues are now a plain catalog grid, with small flat front pages and no movement, so the draft stays the focus. Review pages now live at /v2/internal/newsletter-review/.</li>
<li>[design] Newsletter review page: the past issues now sit below the draft and the feedback form, the same grid as the newsletters page, so reviewers can compare the new issue with earlier ones. It reads the newsletters page’s list, so there’s only one list to keep up to date.</li>
<li>[design] Newsletters page: on wide screens the list of years now sits under the introduction and stays in view, marking the year you’re looking at. The newest issue in the before-and-after slider now always shows its latest draft. On the newsletter review page the feedback form now stays beside the email on more screens, including 1440-pixel laptops, where it had dropped to a button at the bottom.</li>
<li>[design] Newsletter archive: past issues are now a grid, a row for each year with the year beside it and a list of years at the top to jump to one, instead of a shelf to scroll sideways. On wide screens the page’s title and introduction stay in view in a column of their own.</li>
<li>[content] Newsletter archive now reaches back to February 2018: all 35 newsletters sent since then, each with its front page and send date. The 2013 to 2017 issues can’t be included, because Constant Contact no longer offers a public view of them.</li>
<li>[design] Newsletter archive: past issues now sit on a shelf like Written at Hill, each shown as the front page of the email (masthead, date and lead story) with its issue number and the day it was sent. Drag it or use the arrows; choosing an issue still opens it on the page.</li>
<li>[feature] Newsletter archive, LSU Libraries Newsletter (/v2/newsletters, unpublished until Fall 2026 is sent): the five issues sent since August 2025 as a gallery of covers, each opening on the page, and a slider that wipes between the July 2026 issue and the new Fall 2026 look. Editors add an issue by adding a link to its list.</li>
<li>[feature] Newsletter review page: an unlisted page per issue (first, Fall 2026) that shows the Constant Contact draft as it is now, with a Comment button beside each story and a feedback form that follows the reader down the page (a sheet on phones). A link ending in ?for= and a name or headline words takes each featured person straight to their own story, marked "Your story". Comments are saved with the draft's version.</li>
<li>[feature] Drafted an unpublished page, LSU Research, by the Numbers, that introduces the Libraries’ OpenAlex research dashboard and links to it. Its figures and charts (works each year, open access, top journals, funders and topics, the most cited works) refresh from OpenAlex each night. It is now a dashboard on first load: four headline figures, then one grid of panels with every chart and list, and a short About the data section.</li>
<li>[design] On plain pages the page title now lines up with the sections below it on wide screens.</li>
<li>[design] LSU Research, by the Numbers: the most cited works are now cards set like a journal offprint, with the journal, title, first authors and year, the citation count and the DOI.</li>
<li>[content] LSU Research, by the Numbers now carries what the old dashboard showed: total and average citations, open access and the top publishers year by year, the most published LSU authors, the latest works, and the 20 most cited.</li>
<li>[accessibility] On the same page, pointing at or tapping a band in the open access bars shows its count, and highlights that kind of access everywhere on the page, so nobody has to match shades of color. The most cited works also say whether each is open access.</li>
<li>[feature] LSU Research, by the Numbers also estimates the open access publishing fees (APCs) on works led by LSU authors each year, about $9.8 million since 2020, with a note on what the estimate can’t know. The publishers table no longer needs a scroll bar.</li>
<li>[content] Faculty Fellowship page brought up to date from the program's own files: the five 2026 fellows, earlier cohorts with the classes they have taught, and the four-day orientation.</li>
<li>[design] Exhibitions: people with a biography and no images, such as the fellows and grant recipients, now sit side by side in two or three columns on wider screens.</li>
<li>[design] Newsletter review pages no longer show a table of contents: each is one draft to read from top to bottom.</li>
</ul>
HTML),
  $text('Mon Nov 16: Smaller map labels, Ask Us drawer, room pages', <<<'HTML'
<ul>
<li>[design] Building map: the label that opens over a room (floor, access, name, a line about the room and its link) is about half its old size, narrower and with smaller type, so it no longer covers neighboring rooms and the map is easier to keep exploring.</li>
<li>[design] Building map: the room label no longer repeats the room's link (the room itself is the link), and the floor now sits beside the access on one line (Floor 2 | Walk in), so the label is shorter again.</li>
<li>[design] Building map: a small stacked-floors mark before the floor in each room label, the room’s floor lit in gold, like a building directory. It draws one layer for each floor of the building, so a five-floor Middleton map will get five layers without new work.</li>
<li>[design] Building map: the floors mark’s outlines now use the same faint line as the hatch swatches beside them, and the McIlhenny Room’s label text is down to two short sentences, so it no longer covers half the map.</li>
<li>[feature] Ask Us drawer: a Main Library | Special Collections switch at the top, starting on the section you are in. Main Library offers Live Chat and email as before. Special Collections now shows the same question slip as the Ask us section, in place of the old AskUs widget, so a question sent from any page reaches Special Collections the same way. The form loads only when that side is shown.</li>
<li>[design] Ask Us drawer: the Main Library's email form is now the same question slip, in place of the plain white AskUs form. It asks what you need help with, and for research help, whether it's for a course and which one, as the old form did.</li>
<li>[design] Room pages now read alike: every section is numbered, and the Reading Room shows its full rules in a House rules section, with just the essentials at the top, so its facts and photos are no longer pushed down. Photos no longer show file names as captions, and a section without a title gets a default heading.</li>
<li>[content] The McIlhenny Room is now marked For classes, not Book online: it isn’t booked by the public, it’s where faculty hold classes with Special Collections. The building map lists it under its own heading.</li>
<li>[design] Building map on room pages: the room you are looking at now has its name in a clean band across the room, instead of a cut-out that looked torn against the room's stripes.</li>
<li>[design] The Lecture Hall page no longer has a Reserve button at the top, like the McIlhenny Room: the request form and the person to ask are in its Book section, after the house rules.</li>
<li>[design] On the Lecture Hall page, the line with the person to ask now sits at the end of House rules, instead of at the top or beside the Reserve button.</li>
<li>[design] Building map on room pages: the room's name now sits on a short plate shaped to the room's floor, instead of a band running the room's whole length.</li>
<li>[design] Building map on room pages: back to the box around the room's name, which now also hides the walls and room edges it overlaps, so no line runs through the name.</li>
<li>[content] Lecture Hall and McIlhenny Room pages: no more opening hours under the title, since neither room is open to walk into. The same spot now says By request, with a link down to how to request it (Request a date, Plan a class). The Reading Room and Quiet Study keep their hours.</li>
<li>[content] Quiet Study page: a Need to know at the top, like the other rooms. It has no requirements, so it lists what isn’t allowed (No food or drink).</li>
<li>[feature] New internal PR timeline page: the main public relations events in a vertical timeline. Anyone with the link can leave a note on an item without signing in; notes show on the page only after staff approve them, and readers turn them on with Show notes.</li>
<li>[feature] Drafted two unpublished collection pages: the Louisiana and Lower Mississippi Valley Collections (manuscripts, books, photographs, political papers, newspapers and giving) and the Book Collections (every named collection, from the Rare Book Collection to the Bowlus comic books, with links to the Rare Books guide’s subject checklists). The text comes from the fuller 2023 pages, and ten pictures from the Louisiana Digital Library. Once they’re published, a short Collections section, What Hill Holds, lists them on the Special Collections homepage with University Archives and Oral History, and old links to the LLMVC tile land on its row.</li>
<li>[content] Collection pages: every gallery now opens on a full-width picture, as Manuscripts did, with a caption: an early map of Louisiana, the Capitol from the air, Huey Long’s inauguration, a 1909 Baton Rouge newspaper and Natchez’s Main Street on the LLMVC page, and pages from the medieval manuscript facsimiles on Book Collections.</li>
<li>[content] Collection pages no longer link to the old site’s Special Collections pages (Manuscript Subject Guides, Tips for Finding Books, Audubon Day); Combined Search and the new guides cover them.</li>
<li>[design] Exhibition transcripts (Mossville and the other oral history clips): as a clip plays, everything already heard stays gold, not only the phrase being spoken, so the gold fills the transcript like a progress bar. What’s still to come stays gray, and going back in the clip turns the later text gray again.</li>
<li>[feature] Drafted an Oral History homepage at /v2/oralhistory, built like the Special Collections one. Its right-hand column opens on the Hill building map with the Oral History room lit; its search looks in the oral histories only; its Quick Start gives three ways in (listen online, order a copy, meet with the Center’s staff); and a new Browse by series lists every series with how many interviews it holds, each opening that series in Combined Search. The videos already chosen for the old draft play as a faint background behind the whole intro, rather than in the right-hand column, which keeps the map. Below come the collection, the Center’s services, the digital exhibitions and the podcast, and who to ask.</li>
<li>[feature] Thumbs up and down on the PR timeline’s items and on the newsletter review page’s stories, counted right away; the review page now also shows the notes the team approves, under the draft, behind the same Show notes switch. Sample notes show what it looks like.</li>
<li>[feature] A thumb can now be changed: choose the other one to switch, or the same one again to take it back.</li>
<li>[design] Exhibition titles are now in the site’s plain sans type by default, on the title page and in the Exhibitions list. An exhibition keeps the elegant serif only when its editor picks Serif under Exhibition title style.</li>
<li>[feature] Drafted nine more oral history exhibitions from the old Oral History site, as unpublished pages like Mossville’s: History of Graphic Design in South Louisiana, Georgetown 272, History of KLSU, Tempests, the New Orleans Jazz &amp; Heritage Festival, Cooperative Extension at LSU, A Lady in the South, Integrating LSU and Saturday Night in Tiger Stadium. Every clip was evened out the same way, in one channel and at one comfortable loudness, so no interview is much quieter or louder than the next.</li>
<li>[content] All exhibition audio, Mossville’s included, is now a little louder (-16 LUFS, the level podcasts use), so it doesn’t sound quiet next to other sites.</li>
<li>[content] The oral history exhibitions, Mossville and the ten new ones, now live under Oral History rather than Special Collections, at addresses named like the old site’s folders: /v2/oralhistory/exhibitions/jf for the Jazz Fest exhibition, gu272 for Georgetown 272, storm for Tempests, and so on. Old addresses forward to the new ones.</li>
<li>[design] On the Oral History homepage, the map now marks the room the way the location pages do, with the gold arrow and a clear plate behind the name; the exhibition cards show their whole picture; and they link to the new exhibition pages. In Combined Search, chosen filters no longer sit over a scrollbar: they wrap, and long series names are shortened.</li>
<li>[design] On the Oral History homepage, the exhibition cards open the new exhibitions and show their whole pictures, and the small map at the top is drawn as on a location page, every room named, with the Oral History room in gold stripes, a clear label and a bobbing arrow. Landing heroes have a new Spotlight box for the warm light beside the film; Oral History has it off.</li>
<li>[content] The oral history exhibition cards use the same pictures as the old Oral History page’s Showcase, so they’re recognizable at a glance. The exhibitions’ own title pages keep their large covers.</li>
<li>[feature] The Oral History homepage has tabs under its intro, Listen, Record and Explore, like the old page’s three parts, and its series are shown as tape reels in their boxes, each rolling out when you point at it. Explore shows the online exhibitions across the full width as film stills, each with its title underneath.</li>
<li>[fix] On Special Collections and Oral History, the Quick Start’s diamonds light up in gold again, one after another, every time you come back to their tab, not only the first time.</li>
<li>[design] Oral History’s Ask us tab has the same speech-bubbles icon as Special Collections’.</li>
<li>[design] The sliding key on the tab bars now covers the other icons as it moves, like a real key on top of its track.</li>
<li>[design] The tab you choose now lights up just as the key lands on it, like a switch clicking into place.</li>
<li>[performance] The Oral History homepage loads faster: the tape recorder drawing behind the Record tab now loads only when you open that tab, and it’s about half as complex as before, with no visible difference.</li>
<li>[feature] On Oral History’s Record tab, Workshops, Seminars, Create your own, Collaborate and Consultations now open their details right on the page, like the Special Collections Quick Start, instead of sending you to the old site.</li>
<li>[fix] The tab bars on Special Collections and Oral History are in place as soon as the page appears, instead of popping in a moment later.</li>
<li>[performance] Pages do less work as they load: a stylesheet pattern that made the browser recheck the whole page after small changes is gone, and the What Endures episode list no longer triggers it. The Oral History homepage’s podcast setup went from about a second of work to a quarter of that on a slow computer.</li>
<li>[design] The faded film behind the Oral History intro now sinks into the dark page like ink, its light parts the page’s own color and its dark parts soft shadows, instead of sitting on top as a gray panel.</li>
<li>[feature] The Oral History homepage has a podcast section, What Endures, with the newest episode and the five before it, played in the same small player at the foot of the screen as the exhibitions’ clips. The episodes come from the Center’s SoundCloud each night, so a new one appears the next morning with nothing for staff to do, and the podcast picture in the top column is now the newest episode with its own Play button.</li>
<li>[design] The Oral History homepage no longer repeats the whole Hill map and its rooms; its Find us map in the top right now jumps to the hours and directions.</li>
<li>[design] What Endures: the hand-drawn cassette is now the podcast’s title (screen readers still hear “What Endures”), and the episodes line up with the exhibition cards above: the newest episode’s picture in the first column, its text in the next two, the earlier episodes in the last two. The short summaries no longer stop at “Dr.”, and the small Play buttons in the list are easier to see.</li>
<li>[feature] What Endures has its own mark: a hand-drawn cassette beside the heading, with the title written on its label in gold marker. It draws itself when you scroll to it, and its reels turn while an episode plays. The tape deck that replaced the episode picture is gone.</li>
<li>[fix] Oral History’s exhibition cards: every picture now fills its card, with no empty band above and below.</li>
<li>[feature] Oral History’s pages have their own footer, in the same style as the Main Library and Special Collections footers: the Williams Center’s hours at Hill, phone, Ask, and links to listen online, the FAQs and the podcast.</li>
<li>[design] Oral History’s exhibitions are shown in the site’s usual five-across grid of cards again, like every other showcase.</li>
<li>[feature] What Endures: while an episode plays, the newest episode’s picture turns into the exhibitions’ reel-to-reel tape deck, labeled What Endures, its reels turning; the picture comes back when the player closes.</li>
<li>[fix] Quick Start buttons are plain again (no underline); What Hill Holds’ picture now meets the top of the page’s first screen with no dark band; What Endures has one link to every episode instead of two.</li>
<li>[fix] The Pause button for a page’s background film works wherever you click it, icon included.</li>
<li>[fix] Oral History’s map: the room’s gold outline no longer runs through its name.</li>
<li>[fix] Oral History’s Pause button for the background film works again.</li>
<li>[design] Oral History’s page title is now set as type, without a frame, so it reads as the page’s name rather than as a logo.</li>
<li>[fix] Oral History’s map: the room’s name sits on a clean plate inside the room, without cutting into the room next door. “Read the FAQs” now opens the page’s own Ask us tab instead of another website.</li>
<li>[design] The Center’s mark has more room inside its frame and sits in an even field of space, like a picture in a mat.</li>
<li>[design] The Center’s mark on the Oral History homepage now has equal, roomier space above and below it, more on wide screens.</li>
<li>[design] The Oral History homepage opens with the T. Harry Williams Center’s own mark, the name in a white frame as on the Center’s earlier site, in place of the plain page title.</li>
<li>[feature] Oral History’s series: after “Show all”, a “Show less” button folds them back to two rows, keeping your place on the page.</li>
<li>[feature] Oral History’s series start with two rows and a “Show all 39 series” button, so the exhibitions below aren’t pushed far down the page.</li>
<li>[feature] Oral History’s series can be shown as a grid of tape reels, five across like the other sections, or as a plain list of names and counts, with the same Grid / List switch as the rest of the page.</li>
<li>[feature] The Oral History homepage’s tabs are now Research, Record and Ask us. Ask us has Oral History’s common questions and a question form that goes straight to the Williams Center’s Director by email. The exhibitions have their own Showcase section under the series, in wide 21:9 frames.</li>
<li>[design] The Oral History exhibitions are listed like a gallery catalog: each picture in a wide frame with its title underneath, instead of dark gradient cards.</li>
<li>[design] Second try: the Oral History film is back to a plain faded film that melts into the page at its foot, with no edge, and the series reels are larger, at most four to a row.</li>
<li>[design] Oral History’s Browse by series is now a grid of tape reels in their boxes, like the audio-only clips in the exhibitions: each box names a series and how many interviews it holds, and the reel rolls out when you point at it.</li>
<li>[design] Exhibition title pages: the Contents button now sits right under the title, before the introduction, so it’s always on the first screen. Where the Scroll cue shows, the Begin button is gone, since the cue does the same job.</li>
<li>[fix] Exhibition walls: the Audio only boxes for clips without a picture are now as tall as the photographs beside them.</li>
<li>[content] All the Oral History exhibitions are now labeled Digital Exhibition like Mossville, their cards show each exhibition’s own title photo instead of the poster, and the posters now appear at the end of each exhibition’s last section.</li>
<li>[feature] The end of each exhibition now shows all the other exhibitions as a full-width grid of photos, starting with the next one, so you can pick any of them; the links back to Oral History or Special Collections stay underneath.</li>
<li>[feature] Moving between exhibitions: the exhibition’s name in the breadcrumb now opens a list of the other exhibitions in its group (Oral History’s, or Special Collections’), and after the last section a Next exhibition panel shows the next one with its picture, then a link back to Oral History or Special Collections (and, for Special Collections, to all exhibitions). Every section also has a Contents button by its title, so you can jump to another section without scrolling back to the top.</li>
<li>[accessibility] All ten new oral history exhibitions now have read-along transcripts like Mossville’s: as a clip plays, the words light up phrase by phrase, and clicking a phrase plays from there.</li>
<li>[design] The last section of an exhibition, when it opens with a large photo (like Mossville’s About the Project), now keeps that photo behind its text all the way down to the footer, instead of fading it out above a plain band.</li>
<li>[content] Mossville’s About the Project now opens with a large photo of the project’s “Come Tell Your Story” sign on an interview table.</li>
<li>[fix] Special Collections’ exhibitions section is back to its usual picture cards; the gallery-style list with titles under the pictures is only on the Oral History pages.</li>
<li>[design] On a computer screen, an exhibition section with no introduction keeps its photo full screen, with a softer shadow at the bottom behind the title. The title and the clips now scroll up together, with no pause, and the top of the first row of clips shows under the title from the start.</li>
<li>[design] In an exhibition clip’s panel, Keep listening, Show image and Close are now small icons, like a window’s minimize, maximize and close buttons; point at one (or tab to it) to see its name.</li>
<li>[feature] Exhibition clips with a photo now have a Hide image button on the photo: the photo goes away, the clip’s transcript stays open beside the exhibition, and it keeps playing while you scroll. Show image brings the photo back. The little minimize icon is now a Keep listening button next to Close.</li>
<li>[feature] Oral history clips keep playing while you browse. A clip without a photo opens as a panel beside the exhibition (a sheet at the bottom on phones), so you can keep scrolling while you listen. Any clip can be minimized to a small player bar at the bottom of the screen; its title opens the clip again right where it is, with the transcript still following along.</li>
<li>[feature] Review mode: add ?review to the end of any Palefire page’s address to leave notes and thumbs on it, section by section, with a pin beside each heading. No sign-in. Approved notes show on the page and on a hub at /v2/internal/page-review. The panel also points out that text size and colors can be changed in Settings.</li>
<li>[fix] Approved notes now show right away on the PR timeline, the newsletter review and in review mode. Show notes is on to start; turn it off to hide them.</li>
<li>[design] Newsletter review: each story’s notes and thumbs open from a small chip under its Comment button, with Show more when there are more than fit before the next story.</li>
<li>[feature] Reviewers who have opened a review link now see a small Review this page button on every Palefire page, so they never need to remember ?review. Nobody else sees it.</li>
<li>[content] Past newsletters on the site no longer have working links, so nobody is sent to outdated pages. The draft under review keeps its links for checking.</li>
<li>[content] The Reading Room page no longer has a booking button at the top: it is a walk-in room.</li>
<li>[feature] Room pages: the photos of a room open full screen, the same way exhibition pictures do, with arrows to step through them.</li>
<li>[feature] Exhibitions can now have a Timeline gallery: every dated event from the other galleries in one list, in date order and grouped by decade, read top to bottom on phones and computers alike. Each event says which gallery it belongs to and opens it. Entries can carry a date, shown under their heading, and on a wall an event with no picture hangs as a card with its date. Integrating LSU opens with one, like the old listening station’s timeline.</li>
<li>[design] Exhibition timelines: events with only text are no longer clickable. Their few lines are shown right on the timeline, so nothing opens just to show a sentence; events with a picture or clip still open them.</li>
<li>[design] Exhibition walls: the same events now hang beside the pictures as wall labels, with their date, heading and text, instead of date cards that opened a nearly empty window. A link to one scrolls to its label.</li>
<li>[feature] Newsletter reviewers now get answers: staff can reply to an approved note and mark it Open, Changed, Kept as is or Waiting on someone. The reply, the status and the drafts it went through show under the note, and resolved notes gather under Resolved, shown open.</li>
<li>[staff] Staff have one Feedback list of every note from the newsletter, page and timeline reviews, with filters for type, status and whether it shows publicly, and can show or hide several notes at once with one click.</li>
<li>[staff] Staff can reply to a newsletter note right from the review page: a Reply button under each note, seen only by staff, opens the reply form and brings them back to the note.</li>
<li>[design] Newsletter review notes show at a glance on computers: each story’s notes sit open in a margin beside the email, two at a time before Show more, with the feedback form still beside them on a laptop-size screen or larger. Replies are signed Kyle.</li>
</ul>
HTML),
  $text('Tue Nov 17: Live Chat and What are these?', <<<'HTML'
<ul>
<li>[fix] Ask Us drawer: Live Chat’s form can be read again. The chat service draws white labels for a dark page, but the drawer showed it on white, so only empty boxes and the Start Chat button could be seen. It now sits on the drawer’s own dark glass, or on a dark panel when a light reading color is chosen.</li>
<li>[fix] Combined Search: What are these? works again. It had started opening an empty box. Now it shows a short line under each source saying what it searches, and hides them again; the page remembers the choice. Long filter names in the bar above the results are shortened with an ellipsis, and the filters wrap onto a second line instead of scrolling sideways.</li>
<li>[fix] Combined Search: those lines first showed up all together at the top of the Source list, apart from their sources. Each now sits under its own source.</li>
<li>[design] Ask Us drawer: Live Chat now looks like the email forms beside it, with the same gold rule, place and date, cells with fine lines, small capital labels, fields drawn as a single line and a gold Send bar. The forms in the drawer no longer have the words Question slip at the top.</li>
<li>[design] Live Chat also follows light reading colors such as Cream: dark ink on the page’s own paper, instead of a black box.</li>
<li>[fix] Combined Search: Databases searches the A–Z Databases list, so subjects count: nutrition finds 18 databases instead of 2. Show all for Research Guides and Databases now stays on the page, filtered to that source, like the other sections.</li>
<li>[design] Combined Search: Place hold opens the catalog in a new tab, so someone placing holds on several items keeps their results open behind it.</li>
<li>[feature] Special Collections: in What Hill Holds, pointing at a collection (or tabbing to it) now shows a picture from that collection behind the heading on the left, faded under the page color so the words stay easy to read, the way the map shows a room’s photo.</li>
<li>[design] Special Collections: that picture now fills the whole section, and a short credit for the item (who made it, what it is, when) appears at the bottom left while it shows. Time in the Archive works the same way once its program pages have pictures.</li>
<li>[design] Special Collections: the picture now covers the section from edge to edge on wide screens too. Time in the Archive does the same, with a picture from the collections for each program: Byrne’s colorful Euclid for Teaching, Kircher’s book on music for the Faculty Fellowship, an 1850 map of Louisiana’s roads and steamboat routes for Research Grants, and Viela Spell’s photograph of two young women on a tractor for the Summer Project.</li>
<li>[content] Louisiana and Lower Mississippi Valley Collections: the three photographs in Photographs now hang on a wall, one for each studio (Lytle, Mugnier, Donn Young), whole instead of cropped, each opening full screen.</li>
<li>[design] Special Collections: What Hill Holds and Time in the Archive have more room above and below the words, and the picture now stays while you move around the section, so you can click View record under its credit to see the item on the Louisiana Digital Library.</li>
<li>[content] Special Collections Quick Start Guide: “sign in or register” under Before you visit now opens the request sign-in page in a new tab, where visitors can register as a Guest.</li>
<li>[content] Special Collections, Study tab: the placeholder about the Quiet Study room’s hours is gone. The room keeps the building’s hours, and visitors are asked to pack up 15 minutes before closing.</li>
<li>[design] Special Collections, Written at Hill: each book now takes one column of the same grid as the guide cards above it, five across on a wide screen, so the covers line up under the cards. Next and Previous, and a flick of the shelf, stop with the books back on those columns. The fade at the shelf’s edge is narrower, so it only softens the outer edge of the end books.</li>
<li>[staff] Special Collections, Study tab: the facts under the Quiet Study photo now come from the room’s own entry in Building spaces, the same as the room’s page, so both always agree. Seats, Wi-Fi, outlets and lighting show as soon as they are filled in there; until then nothing is shown in their place.</li>
<li>[content] Special Collections, Ask tab: the note about reply times now says we usually reply within two business days.</li>
<li>[feature] Special Collections: the search at the top of the page now types out searches to try, like the Special Collections search on the search page, and Ctrl+K (⌘K on a Mac) jumps to it from anywhere on the page.</li>
</ul>
HTML),
  $text('Wed Nov 18: Room page photo filters', <<<'HTML'
<ul>
<li>[feature] Room pages: each page can choose how the room’s photo behind the top looks, with a new Photo filter on its Location section. Faded (the default, how every room page looks now) shows it in color, darkened. Black and white darkens it and takes the color out, as room pages looked before Nov 9. No filter shows the photo as it is on dark reading colors, for a photo already picked to be dark enough for white text over it; light reading colors still fade it.</li>
<li>[feature] Special Collections: its video now plays behind the title and search, faded under the page color, the way Oral History’s does, and the right-hand column shows the highlights from the start. Any landing page can choose this with a new Video setting: beside in the column (as before), or in the main column faded, in black and white, or with no filter.</li>
<li>[design] Landing pages: the faint gold light on the title side, which stood for light from the video beside it, now turns off by itself when the video plays in the main column.</li>
<li>[design] Phones: when a landing page’s video plays in the main column (Special Collections, Oral History), it now fills the whole screen like a poster, with the title, hours and search at the bottom of the screen. The hours bar at the bottom stays out of the way while the search is on screen, comes up once you scroll past it, and tucks away again when you scroll back to the top.</li>
<li>[fix] Phones: tapping Contents at the top of Special Collections or Oral History now opens the list of sections right there; before, the list stayed hidden and the page could jump far down. On every screen, the Log in or register and Contents buttons over the video now blur the picture behind them, so their labels are easier to read.</li>
<li>[fix] Phones: on Special Collections and Oral History the highlights are back right under the full-screen video, before the Quick Start Guide.</li>
<li>[design] Phones: those highlights are now a numbered list, like the Quick Start Guide’s steps. Each row shows its number, its category, its title and a small picture, so all five items get a picture and none is hidden. Each row draws in gently as it scrolls into view.</li>
<li>[fix] Phones: in that list the blog post now fades back with the others when another item is pointed at or focused, and the Research / Study / Ask Us tabs follow the list more closely.</li>
<li>[design] What Endures has a new cassette for its title: a smoked plastic one with the title printed on it in gold, seen a little from the side so you can see its thickness, its window, screws and the engraved A in relief. It sits centered between two thin lines that fade out to the edges, a little smaller than before, with more room before the episodes. The lines draw outward and the title writes itself when you scroll to it; the reels turn while an episode plays.</li>
<li>[design] The tape deck that appears when an oral history clip has no picture is drawn more accurately. The block in the middle with the counter and the name plate is now a real three-dimensional shape measured from photos of the Tascam machine, so its corners meet and its sides line up with the angle of the deck. Buttons, feet and the meter frames show only the sides you would actually see, and lines where two surfaces meet are no longer drawn twice as bright.</li>
<li>[fix] Service lists in a landing page’s Quick Start: when you point at a service with a photo, the photo now fills the whole band behind the list, from edge to edge. Before, it went behind the band instead, so it only peeked out above the tabs and below the panel.</li>
<li>[feature] A new drawing joins the cassette and the tape deck: the Sony PCM-D10 field recorder we use for oral histories, drawn as a solid object lying on a table, seen from the end with its two microphone sockets, so its face, side and end all show with their buttons, switches and sockets standing out or set in, its body with sides rolled nearly half round and the screen flat in the middle, the low fins on either side that shelter its two microphone sockets, its two-ring level dial with its numbers sitting in the smooth molded guard that swells out of the side, and its two microphones angled toward each other. It is shown recording, with its level meters moving, its red record light pulsing and its counter ticking, over and over. There is also a plain line version with no shading, drawn like the tape deck, where only the outlines and edges show. The line version now sits on the Oral History page, in the Record your own tab, rising faintly from the bottom of the band behind the services.</li>
<li>[feature] Oral History, Record your own tab: rebuilt like the Research tab’s Quick Start Guide. The Williams Center’s services are three ways in the order a newcomer goes, lettered on from Research’s A, B and C: D Learn how (workshops and seminars), E Start a project (create your own or collaborate), F Get help (reach out or book a consultation). A short “Before you record” list now fills the left column, and the recorder drawing rises from the bottom of the band behind them.</li>
<li>[fix] The recorder drawing’s screen: the lines across it (the dividers, the level meters, the REC badge) used to break or jump where the screen curves. They now run unbroken over the curve.</li>
<li>[design] Oral History, Record your own tab: the Hours button and the other buttons in that column now frost the drawing behind them, like glass, so they stay easy to read. They do this only where there’s a drawing or photo behind them; over a plain background the effect would look the same but slow scrolling.</li>
<li>[design] What Endures has a new layout. The title is now a normal heading like the other sections, with a short line under it, and the cassette sits tilted at the right, running off the edge. On phones the cassette is centered under the title. The episodes are one numbered list, newest first, with the date, length and a Play button on each line; the newest is in gold and marked Latest.</li>
<li>[design] What Endures: point at an episode and the section fades to that episode’s own photo, in gray behind the text. The cassette’s tape now shows how long the episode is (the longest one fills the reel), and winds from one reel to the other while it plays. The cassette looks like smoked plastic with the photo blurred behind it.</li>
<li>[feature] Oral History’s series now sit beside the tape deck on wide screens. The heading, its short introduction and the deck stay in place on the left while you scroll the series on the right, with a thin line running the full height between them. Point at or tab to a series and it goes on the deck: its name, a short description and how many interviews it holds appear under “On the deck” and the reels turn for a moment. Each series card is now a reel seen through a lightly frosted case, fuller for bigger series, with the number of interviews on a faint band across the top; the frost clears when you point at it. On phones and tablets the series stay as they were, without the deck. Eleven series still need a description.</li>
<li>[design] Oral History’s series and their tape deck, a second pass. The deck now winds its tape to the series you point at: a big series fills the right-hand reel, a small one leaves most of the tape on the left. The deck’s column now fits on the screen, so it stays fully in view while you scroll the series, and the thin line between them runs the full length of the series. Instead of showing all 39 at once, the button now says Show more and adds a few rows each time, then Show less.</li>
<li>[fix] The tape deck beside Oral History’s series no longer grows and shrinks as you move between series: the caption under it now keeps the same height for every series.</li>
<li>[design] What Endures: point at an episode and the heading area now tells it, with its date, its opening paragraph and who made it, and the photo’s credit appears under the cassette. Every episode is listed now, in a list that scrolls in place under the heading, so the heading stays in view. The cassette blurs the photo behind it more strongly.</li>
<li>[fix] Under the tape deck, a series’ description now follows its name closely even when the name fits on one line. The reading rail at the left edge of the page now reads straight down on Oral History: the Series part no longer makes the next part of the rail look already read.</li>
<li>[design] What Endures: the cassette is see-through again, with the photo showing through its smoked plastic and a lighter tape window.</li>
<li>[design] Under Oral History’s series, the Show more button now says how many you are seeing, for example “Showing 12 of 39”. Under the tape deck, the link now says what it opens, for example “View 60 interviews”, instead of “Open series”.</li>
<li>[design] What Endures: the episode list is shorter (about five rows, fewer on a small screen) so the heading and its description stay on screen while you browse. Rows are a little tighter, the photo credit sits under the episode length, and the date column shows just the month.</li>
<li>[design] Ask us forms on Special Collections and Oral History: the words Question slip are gone from the top of the form, as in the Ask Us drawer. The place and today’s date stay.</li>
<li>[design] On the tape deck beside Oral History’s series, only the left reel (the tape being loaded) now changes with the series you point at; the right reel, the deck’s own, stays as it is.</li>
<li>[fix] On large screens, the tape deck beside Oral History’s series now stays fully in view until the last row of series has scrolled past, instead of sliding off the top early.</li>
<li>[design] Pointing at a series card now pulls focus to its reel: as the frosted case clears, the name and the number of interviews go soft and faint, like a camera focusing on the reel. Tabbing to a card with the keyboard keeps its name sharp.</li>
<li>[design] Hill Memorial map: when the map shows a room on Floor 2 highlighted (Oral History’s page, a room’s own page), the words Floor 2 are now in the same highlight color, so you can tell at a glance which floor the room is on.</li>
<li>[design] The soft-focus effect on series cards now happens only on wide screens, where the tape deck names the series; on smaller screens, where the card is the only place to read its name, the name stays sharp.</li>
<li>[design] Oral History series cards: the thin line around each reel stays the same soft gray when you point at it; only the frosted case clears.</li>
<li>[design] The tape deck beside Oral History’s series now runs like a real one: when you point at a series it fast-winds (forward or back) to that series’ amount of tape, then plays at normal speed for as long as you stay on the series, and winds down to a stop when you leave.</li>
<li>[design] The tape deck no longer rewinds: pointing at a bigger series, the reels pause while the fuller reel settles in, and winding forward to a smaller one is gentler, keeping the page calm.</li>
<li>[design] Beside the series, the Series heading and its intro now scroll away, so the tape deck and its caption alone stay in view, larger, with the drawing centered in its column.</li>
<li>[design] On a series card, the reel now waits a moment before it turns, so the name softening out of focus comes first and the two don’t happen at once.</li>
<li>[design] What Endures: the cassette’s window is lighter and shows its works: the tape running from each reel round the guide rollers, the wound tape on the reels, a printed scale and a glint on the plastic.</li>
<li>[content] Every series now has a description (the fuller ones from the old series page, and new short and fuller lines for the eleven that had none). The caption under the tape deck shows one when it fits (Insurance reads in full), screen readers hear it on every card, the series’ name lights gold while you’re on it, and the deck’s darkest slots are left clear so they no longer stand out.</li>
<li>[feature] Hill Memorial map: a small north arrow now lies on the drawing, in the empty space at the lower right, so you can match the building to campus. North is toward the Reading Room end; the entrance faces east.</li>
<li>[design] Oral History’s series: Show more is now a full-width button across the grid, with how many are showing at its end, and View interviews under the tape deck is a matching button, both in the same style as the site’s other buttons.</li>
<li>[design] What Endures: the heading area is shorter (a slightly smaller cassette, a little less room kept for episode descriptions), so the episode list starts higher, and small laptop screens show more of it.</li>
<li>[feature] Oral History’s series: after Show more, a Show less button now sits right beside it, so you can fold the list back at any point, not only once every series is showing.</li>
<li>[design] Oral History’s series: the list view now shows more at a time (twelve beside the tape deck) with a tiny reel at the start of each row, and the Show more and Show less buttons line up with the columns of the cards above them.</li>
<li>[content] What Endures: a longer introduction under the heading (more than 6,000 hours of interviews, Louisiana’s hidden stories), and a Listen on SoundCloud button under the episode list.</li>
<li>[design] Oral History’s series: the thin line between the tape deck and the cards is gone, so the space between them does the separating, and the cards line up with the map below.</li>
<li>[fix] What Endures: fixed the few gold dots that showed on the cassette before its handwritten title began to draw.</li>
<li>[design] What Endures: the reels inside the cassette sit a little deeper behind the window, and the episodes are numbered from the first, so the newest has the highest number.</li>
<li>[design] Oral History’s homepage: the Plan your visit section is gone; the Find us highlight and today’s hours under the title already say where and when. Pointing at Find us now shows Hill Memorial’s front under the floor plan, the floors frosted over the photo as on the room pages.</li>
<li>[design] Oral History’s series: the tape deck now fills its column; on shorter screens its bottom fades to a faint trace behind the series name and description instead of the whole drawing shrinking.</li>
<li>[design] Oral History’s series: the tape deck no longer fast-forwards when you move to a smaller series; the tape simply settles to its new amount while the reels keep their calm playing speed.</li>
<li>[fix] Oral History: the empty band under the footer is gone. Hidden text in the podcast’s episode list was spilling out of its scrolling box and making the page longer than its content.</li>
<li>[design] What Endures: the tape inside the cassette now has depth: each run of tape is a ribbon seen at the cassette’s angle, and the reels show their sides, so they read as discs of tape.</li>
<li>[design] What Endures: the tape now curves smoothly onto each reel and fades into the reel’s color as it winds on, following the reels as they fill and empty.</li>
<li>[design] What Endures: the cassette and recorder drawings no longer use pure black; their darkest shades are a warm near-black, and the cassette’s two holes are now open.</li>
<li>[fix] What Endures: the cassette’s two holes now go right through it, and its reels turn as the tape winds on or off for each episode you point at.</li>
<li>[fix] What Endures: while an episode plays, the cassette stays on it; pointing at other episodes no longer changes the tape.</li>
<li>[design] What Endures: the cassette is now drawn like a real one, in real proportions: one tape runs from reel to reel along the bottom past the felt pad, the spools and tape packs are full size and show faintly through the smoked plastic beyond the window, the circles around the reels are gone, and all four holes in the foot now go right through.</li>
<li>[design] What Endures: the cassette’s window is now clear glass: the episode photo shows sharp through it, while the plastic around it stays frosted.</li>
<li>[design] Oral History’s series: the tape deck’s two level meters now light up softly and their needles drift gently while a series plays, then settle back when you move away.</li>
<li>[design] Oral History’s series: the tape deck’s level meters now glow softly from a hidden bulb at the bottom of each window instead of being tinted all over.</li>
<li>[fix] The tape deck’s level meters: the needles no longer poke out below their windows, and the round caps they pivot from are quieter.</li>
<li>[design] What Endures: the highlight on a pointed-at episode now starts a little before its number, and the episode photos behind the section show their own color, faded under the page color like the location pages’ photos.</li>
<li>[design] The tape deck now threads the tape properly: it passes over the capstan, and the rubber pinch roller closes on it when a series plays. The series name under the deck is always gold.</li>
<li>[feature] Oral History’s series: a small surprise on the tape deck. Its PLAY, PAUSE and STOP keys can be clicked, and PLAY keeps the reels turning after you move away.</li>
<li>[design] What Endures: the episodes now come five to a page instead of in a small scrolling box. Arrows under the list step through the pages, and the episode you point at still shows at the top of the section.</li>
<li>[design] The tape deck is now set up the way archives digitize: the LINE and REPRO switches are pressed in with softly lit lamps, and the record switches are off. Its small labels are also straighter.</li>
<li>[fix] The tape deck’s lit lamps no longer show a dark square around them.</li>
<li>[fix] The tape deck’s switch lamps now turn off with the meters when it stops.</li>
<li>[design] What Endures: three episodes to a page now, so the list stays short enough to see together with the cassette and the episode’s description.</li>
<li>[design] Oral History’s series no longer repeat a “Series” heading and intro (kept for screen readers); the tape deck moves up level with the first cards.</li>
<li>[fix] The Grid / List switch now lines up with the last column of cards under it, on every page that has one.</li>
<li>[feature] Double-click the Oral History tape deck to see it large across the page; Restore, Escape or another double-click puts it back.</li>
<li>[design] The tape deck’s double-click enlargement is now a true secret: no magnifier cursor hints at it.</li>
<li>[design] Double-clicked, the tape deck now fills the whole width of the section.</li>
<li>[fix] The series cards’ hover is smooth on phones now: the frosted glass fades instead of un-blurring, and the reel turns only where there is a pointer.</li>
</ul>
HTML),
  $text('Thu Nov 19: Scholarly Repository full text', <<<'HTML'
<ul>
<li>[fix] Combined Search: the Scholarly Repository is searched through the full text of each document again, now that the repository lets our website through its firewall. The site’s own copy of its records still adds abstracts and stands in if the repository doesn’t answer.</li>
</ul>
HTML),
  $text('Thu Nov 19: Oral history locations', <<<'HTML'
<ul>
<li>[fix] Combined Search: oral histories searched on their own keep their Show location panels. When the catalog is slow to answer on a first search, the page asks again for the rows it missed instead of leaving them without one.</li>
</ul>
HTML),
  $text('Thu Nov 19: News and Notes newest first', <<<'HTML'
<ul>
<li>[design] Combined Search: News and Notes results start with the newest story, in its own list and in its section under All. Relevance and Oldest first are still in the Sort menu.</li>
</ul>
HTML),
  $text('Thu Nov 19: Recording formats behind the Quick Start', <<<'HTML'
<ul>
<li>[feature] Oral History’s Quick Start: a faint hairline drawing of the formats the interviews were recorded on (a tape reel, a cassette, two clear MiniDiscs and the memory cards) now lies behind the foot of the Research panel, under options A, B and C, as the recorder lies behind the Record tab. It has no labels, since the recordings are digitized and not handed out, and it rises gently into place as it scrolls into view unless motion is reduced.</li>
<li>[design] Oral History’s Quick Start: the formats drawing now stands on a corner of a table instead of in a row, on a tidy grid at the table’s angle (the cassette and MiniDiscs side by side, the reel behind them, the cards in front, one even gap between all), larger, rising out of the panel’s bottom right corner and cropped by the band’s edges, so it reads as a background and not as another row of content.</li>
</ul>
HTML),
  $text('Thu Nov 19: Series descriptions editable in Drupal', <<<'HTML'
<ul>
<li>[staff] Oral History’s series descriptions (the short line on each card and in the tape deck’s caption, and the fuller one) can now be edited by content editors in Drupal, as terms in an Oral history series vocabulary, one per series, seeded with the current text. Until a term is edited, or if it is cleared, the site keeps showing the text built into the theme. Editors can be assigned to series so they show in My Content.</li>
</ul>
HTML),
  $text('Thu Nov 19: Background video saves battery and data', <<<'HTML'
<ul>
<li>[performance] The opening video on landing pages now also pauses while you’re on another browser tab and picks up again when you come back, and the next clip in a playlist only starts downloading once the video has been on screen. It already paused when scrolled out of view.</li>
</ul>
HTML),
  $text('Thu Nov 19: Oral History hero column lists the page', <<<'HTML'
<ul>
<li>[feature] The column beside the title on Oral History’s homepage now works as the page’s contents: under the Find us map, numbered rows for the Quick Start, the Series, the exhibitions and What Endures (with the newest episode and its Play button), each jumping down to its section with the same number its heading carries. The map stays up while you move down the list; only the podcast row brings up a picture of its own. Find us now opens directions, since it used to link back to the page itself. A new box on the Landing hero, Contents in the column, switches any hero between this and the usual highlights; Oral History has it ticked.</li>
<li>[fix] The page’s Contents menu (in the breadcrumb and beside the search) now lists Browse by series as 02, between the Quick Start and the exhibitions; it used to skip from 01 to 03.</li>
<li>[fix] The table of contents on the left no longer has an “Oral History” link that went nowhere (it pointed at the tabs the Quick Start already shows).</li>
</ul>
HTML),
  $text('Thu Nov 19: Tape deck lamps restored', <<<'HTML'
<ul>
<li>[fix] Oral History’s tape deck: the lit LINE and REPRO lamps and the sharper small print are back. Two changes saved seconds apart had left them out of the site’s stylesheet.</li>
</ul>
HTML),
  $text('Thu Nov 19: Oral History opening screen on phones', <<<'HTML'
<ul>
<li>[design] On a phone, the dark shading behind the Center’s name is lighter and starts more gradually, so the film shows through instead of sitting behind a gray slab. The small labels above the name (LSU Libraries, Hill Memorial Library) are now full white so they stay easy to read.</li>
<li>[design] The Center’s name no longer runs from edge to edge of the screen; it has room on the right.</li>
</ul>
HTML),
  $text('Thu Nov 19: Exhibition Migration Review guide', <<<'HTML'
<ul>
<li>[staff] A new guide page, Exhibition Migration Review, lists every change made to the online exhibitions when they moved to the new site: each correction to the old text (old → new), the questions that still need a curator’s answer, the wording written new such as alt text and captions, and how the audio and images were prepared (mono, leveled to −16 LUFS, AAC). One section per exhibition. It starts unpublished.</li>
</ul>
HTML),
  $text('Thu Nov 19: Mossville and KLSU fixes', <<<'HTML'
<ul>
<li>[content] Mossville History Project: 21 photo captions no longer read “Photo. Photo by…”, a slip from the move. The Family & Community photo of Vera Payne is now captioned with her name instead of Lenoria Ambrose’s, and two photos in Work now name who is in them.</li>
<li>[content] History of KLSU: a missing space in one transcript (“gone, or the station?”).</li>
</ul>
HTML),
  $text('Thu Nov 19: Opening screen on phones, tidied', <<<'HTML'
<ul>
<li>[design] Oral History and Special Collections on a phone: the dark band at the top is gone. The shading under the menu and breadcrumb now matches the wider screens, and the Pause button sits at the end of the breadcrumb line instead of on a row of its own.</li>
<li>[design] More space above and below the page’s title.</li>
<li>[design] The film now stays in place behind the list of highlights (or the page’s sections) as you scroll, and the page closes over it after the last one.</li>
<li>[design] Oral History’s Find us map is shown full width instead of as a small thumbnail, drawn straight on the film with its floors frosted, as on the room pages.</li>
<li>[design] The latest episode’s play button is now a small, quiet icon in the corner of its picture.</li>
</ul>
HTML),
  $text('Thu Nov 19: Exhibition Migration Review as tables', <<<'HTML'
<ul>
<li>[staff] The Exhibition Migration Review now shows each correction as a row of a table: where it is, the old text (grayed and struck through) and the new text side by side, so the changes are easy to scan. On a phone each correction is a short card labeled Before and After.</li>
<li>[staff] The review now covers only the eleven oral history exhibitions.</li>
<li>[fix] Long web addresses in guide text now wrap on a phone instead of pushing the page sideways.</li>
</ul>
HTML),
  $text('Thu Nov 19: Transcripts back to the speakers’ words', <<<'HTML'
<ul>
<li>[content] In seven oral history exhibitions, 41 transcript passages that had been tidied during the move are back to what the speaker actually said, such as “It’s as almost as if” and “ya know”. Spelling and punctuation fixes stay.</li>
<li>[staff] Thirteen likely typing slips keep their fix but are marked on the Exhibition Migration Review for checking against the recordings.</li>
</ul>
HTML),
  $text('Thu Nov 19: Ask form asks you to confirm', <<<'HTML'
<ul>
<li>[feature] Pressing Send on an Ask form now opens a short confirmation first: please ask in your own words, then three quick points, each with a two-tone icon and starting in bold: AI tools invent sources, check every number (call, collection, box and folder numbers) in our catalog, and we may call or meet with you to confirm what you need. The question is sent only after you choose Agree and send; Cancel or Escape goes back to the form.</li>
<li>[design] The two buttons run across the bottom of the box like the form’s Send bar, and Agree and send has the same paper plane as Send.</li>
<li>[design] The closing line uses the name typed in the form: “I, (your name), confirm my question is accurate to the best of my knowledge.”</li>
</ul>
HTML),
  $text('Thu Nov 19: Exhibition Migration Review shows whole passages', <<<'HTML'
<ul>
<li>[staff] On the Exhibition Migration Review, the After column now shows the full new wording instead of “…” shorthand, which had made small spelling fixes look like cut words. Text that was taken out says “Removed”.</li>
</ul>
HTML),
  $text('Thu Nov 19: Reels turning behind the Quick Start', <<<'HTML'
<ul>
<li>[feature] Oral History’s Quick Start now has a film of a reel-to-reel deck turning behind it, across the full width, kept dark so all the text reads as clearly as before. It only loads and plays while the guide is on screen, a Pause button sits at its bottom right, and it starts paused for anyone who has asked for less motion.</li>
<li>[design] The drawing of recording formats moved from the Research tab to the Ask us tab.</li>
</ul>
HTML),
  $text('Thu Nov 19: Exhibitions as canvases on a gallery wall', <<<'HTML'
<ul>
<li>[design] The Exhibitions page and Oral History’s Showcase now show exhibitions the same way: as canvases with real depth, their edges wrapped like a printed canvas, on a row you can drag and fling. The shown exhibition’s picture fades in behind the whole band.</li>
<li>[design] Each exhibition’s year is a small framed tag above its description, and one that also had a show in the building says so.</li>
<li>[design] On Oral History the exhibitions keep the order editors give them in the Showcase section.</li>
</ul>
HTML),
  $text('Thu Nov 19: Exhibitions that were also in the building', <<<'HTML'
<ul>
<li>[content] Eight online exhibitions that also had a show in Hill Memorial Library now say so, and link to the news post about that show: Occult Science, AVES, Saturday Night in Tiger Stadium, Integrating LSU, A Lady in the South, Cooperative Extension, Tempests and Georgetown 272.</li>
</ul>
HTML),
  $text('Thu Nov 19: Reels now load for everyone', <<<'HTML'
<ul>
<li>[fix] The film behind Oral History’s Quick Start, and the recorder drawing in its Record tab, weren’t loading for visitors because of a wrong file address. Both load now.</li>
</ul>
HTML),
  $text('Thu Nov 19: Showcase heading back in front', <<<'HTML'
<ul>
<li>[fix] On Oral History, the picture behind the exhibitions had slipped in front of the Showcase heading and its line of text, so they looked faded. They’re back on top.</li>
<li>[fix] The picture now changes with the exhibition being described, right away, instead of a second or two later.</li>
</ul>
HTML),
  $text('Thu Nov 19: How much there is to hear', <<<'HTML'
<ul>
<li>[feature] Each exhibition with oral history clips now says how many it has, how long they run in all, and how long one runs on average, in small tags beside its year. The lengths come from the audio files themselves, so a new or replaced clip counts without anyone typing a number.</li>
</ul>
HTML),
  $text('Thu Nov 19: Captions for What Endures', <<<'HTML'
<ul>
<li>[accessibility] The podcast player now shows live captions: the words being said, and who says them, on top of the player, with the line before just above so a sentence reads whole, and a CC button to turn them off. A Transcript button opens the whole episode as text, following along as it plays; click any line to jump there. The interview excerpts use the transcriptions the Center published on its old blog, word for word; the rest was transcribed by computer, and the transcript says so.</li>
<li>[design] The player itself: Play is now at the far left, there is a volume control (on computers; phones use their own buttons), and the player and captions sit on frosted glass over the page.</li>
</ul>
HTML),
  $text('Thu Nov 19: The treasure chest, and facts at the foot', <<<'HTML'
<ul>
<li>[design] An exhibition that also had a show in the building now shows the same treasure chest its title page uses, instead of the words.</li>
<li>[design] The small facts (year, the chest, clips and how long they run) now sit under the description, just above Enter the exhibition, like the line at the foot of a museum label.</li>
</ul>
HTML),
  $text('Thu Nov 19: The full Mossville interviews', <<<'HTML'
<ul>
<li>[content] The Mossville History Project exhibition has a new gallery before About the Project, The Full Interviews: every interview the project recorded, in full. Each narrator has a portrait, who interviewed them and the accession number, then each tape with its length, a player and its summary and transcript.</li>
<li>[content] It takes the place of the separate directory page made in 2017. Many of that page’s links played the wrong person’s recording; each tape now plays its own. Three interviews that were on the server but missing from the page are included.</li>
</ul>
HTML),
  $text('Thu Nov 19: A facts row, and pictures shown whole', <<<'HTML'
<ul>
<li>[feature] Each exhibition in the band now ends with four facts in the same places every time: the year, how many clips, how long they run, and whether it was also shown in the building, with a link to the post about it. A dash means there is none.</li>
<li>[design] The description is now the start of the exhibition’s own introduction, with the credit line under it in smaller type.</li>
<li>[design] Enter the exhibition no longer moves: it sits level with the arrows whichever exhibition is shown, and the facts sit level with the foot of the picture.</li>
<li>[design] A thin line under the arrows shows how far along the band you are, in place of the dots.</li>
<li>[design] Every picture is now shown whole, all at one height, so a wide picture makes a wider canvas.</li>
<li>[feature] Where an exhibition’s cover has its label filled in (maker, title, date), it shows under the picture as a small museum caption. Only Audubon’s is filled in so far.</li>
<li>[design] Off the Walls, Online on the Special Collections homepage is now the same band, and the band’s section title and line of text are gone on it and on Oral History: the numbered rule already names the section.</li>
</ul>
HTML),
  $text('Thu Nov 19: Portrait canvases again, and the title level with the picture', <<<'HTML'
<ul>
<li>[design] The pictures in the band are portrait again, all the same shape, like a row of works on a wall. A wide picture is cropped around its focus; the whole picture is on the exhibition’s own page.</li>
<li>[design] The credit line under each description is gone (it is on every exhibition’s title page), and the description is a little shorter, so the title lines up with the top of the picture again.</li>
</ul>
HTML),
  $text('Thu Nov 19: Reels only on Research, smoother scrolling', <<<'HTML'
<ul>
<li>[design] The film behind Oral History’s Quick Start now shows only on the Research tab and stops on the others.</li>
<li>[performance] Scrolling past it is smooth again: a blending effect on the film was making the browser work much harder than it needed to, and it made no visible difference.</li>
</ul>
HTML),
  $text('Thu Nov 19: Reel edges match the page', <<<'HTML'
<ul>
<li>[design] The film behind Oral History’s Quick Start now fades into the page color above and below it, so there is no lighter strip where it ends.</li>
</ul>
HTML),
  $text('Thu Nov 19: More of the transcript on phones', <<<'HTML'
<ul>
<li>[design] On phones and tablets, an oral history clip now opens with its transcript on the whole screen, over a soft blur of its photo. The photo is a small thumbnail beside the title: tap it to see it whole, and Transcript to go back. The arrows to the next clip sit beside the count at the top. Computers look as they did.</li>
<li>[design] The full Mossville interviews open the same way as the clips, instead of a player on every card. Each card opens its interview a tape at a time, and the arrows step through every tape.</li>
<li>[accessibility] Their typed transcripts, until now only PDFs, are the text beside the recording, word for word and in the same order, and light up line by line as it plays, as the clips do. The timing comes from speech recognition lined up with the transcript; the transcript’s own words always win. Recognition is still working through the 82 hours, and the tapes it hasn’t reached are timed from the transcribers’ own time marks for now.</li>
</ul>
HTML),
  $text('Thu Nov 19: Still life back on Research, drawings reach the edge', <<<'HTML'
<ul>
<li>[design] The film behind Oral History’s Quick Start is gone; the line drawing of recording formats is back on the Research tab.</li>
<li>[fix] That drawing and the Record tab’s recorder now run right to the bottom edge of the band, where a thin strip of plain color used to show under them.</li>
</ul>
HTML),
  $text('Thu Nov 19: One line under the pictures', <<<'HTML'
<ul>
<li>[design] Under the exhibition pictures there is now a single line, across the full width, that fills in as you move through the exhibitions, with the count at its end. The extra lines above the facts and the arrows are gone.</li>
<li>[design] Enter the exhibition fills the width of the description, and the arrows are the same height as it.</li>
<li>[design] Each picture is now exactly as tall as the description beside it, from the title down to the facts. On the Exhibitions page, a picture’s caption sits just below it.</li>
</ul>
HTML),
  $text('Thu Nov 19: News and events on Special Collections', <<<'HTML'
<ul>
<li>[feature] A new News and events section, “Happening at Hill,” right under the Special Collections opening screen. The next event shows large with its date and, when it is 16 days away or less, the day’s forecast; the next few are listed beside it, and the event’s photo fills the section behind a soft wash. Pointing at or tabbing to an event brings it forward; on a phone the event stays pinned while the list scrolls.</li>
<li>[feature] Under the events: the newest blog post beside the latest Instagram post, so the section stays fresh between blog posts.</li>
<li>[staff] The events come from LibCal: those tagged with a new “Special Collections” category, or, until staff start tagging, everything at Hill Memorial. The LibCal Gantt module now also pulls the latest Instagram post every hour and keeps a local copy of its picture; its key lives on the server only.</li>
<li>[feature] The opening screen’s column can now be a table of contents, as on Oral History: the News and events row names the next event and its forecast.</li>
</ul>
HTML),
  $text('Thu Nov 19: News and events when nothing is scheduled', <<<'HTML'
<ul>
<li>[feature] With no event coming up, News and events now leads with something else instead of looking empty: a blog post from the last 30 days, or else the exhibition on view at Hill, set large with its picture behind the section, and a line saying no talks or events are scheduled, with the calendar link.</li>
<li>[staff] To be picked, the exhibition’s post needs its On view dates filled in, and Where set to Hill Memorial Library (or left empty).</li>
<li>[design] With neither, the blog and Instagram posts sit side by side on their own.</li>
</ul>
HTML),
  $text('Thu Nov 19: News and events moves up to 02', <<<'HTML'
<ul>
<li>[design] On Special Collections, News and events is now part 02 of the opening screen, right after the Quick Start and before the map: Rooms and access is 03, Hours and directions 04.</li>
<li>[staff] Nothing to edit: the section stays where it is in the page’s sections, and the opening screen draws it in its new place. Its title, Eyebrow, Lede and calendar link work as before.</li>
<li>[design] The contents list beside the opening screen and the page’s side contents show it in the same place.</li>
</ul>
HTML),
  $text('Thu Nov 19: A background picture of your choosing', <<<'HTML'
<ul>
<li>[staff] Articles and pages have a new optional field, Background image, under the page’s own picture on the edit form.</li>
<li>[staff] Where pointing at a link fills the screen with the page’s picture (News and events, the highlights beside the opening screen, lists of pages, From the stacks), this picture is used instead. Pick a wide picture, at least 1920 pixels across.</li>
<li>[staff] Left empty, nothing changes: the page’s cover or Image is used as before. Cards and small pictures always keep the cover.</li>
</ul>
HTML),
  $text('Thu Nov 19: Longer descriptions, and a sideways step', <<<'HTML'
<ul>
<li>[design] Each exhibition’s description in the band now uses whatever room is left beside the picture, so a short title shows more of its introduction, ending in “…” on a whole line. The pictures keep their height.</li>
<li>[design] Moving between exhibitions, the text now slides sideways in the direction you’re going, the way the Oral History tabs do, instead of bobbing up and down.</li>
</ul>
HTML),
  $text('Thu Nov 19: Broken links, sorted the Siteimprove way', <<<'HTML'
<ul>
<li>[fix] 271 old news articles copied over from the previous site showed their HTML as text. Their body had no text format, so Drupal printed the code; they now use the site’s normal format.</li>
<li>[staff] Broken links are sorted the way Siteimprove sorts them: confirmed broken (the page or site is gone, two checks in a row), to review (may be temporary, or only fail for the checker), and dismissed. Of nearly 11,000 rows in the old report, 45 are confirmed broken; most of the rest were working links or false alarms.</li>
<li>[staff] A triage page lists each broken address once, with the pages it’s on and edit links, the links that affect the most pages first, and lets editors recheck, dismiss or restore links. A new staff page, Broken Links, shows the live figures and explains the lists.</li>
<li>[content] 108 pages had links to www.lib.lsu.edu, the staging site, plain http, or Outlook’s Safe Links wrappers; they now point straight at lib.lsu.edu or the real address.</li>
</ul>
HTML),
  $text('Thu Nov 19: Teaching & Research is a list again', <<<'HTML'
<ul>
<li>[fix] Teaching &amp; Research on the Special Collections homepage is back to its list of rows, like What Hill Holds. It had picked up the exhibitions’ picture carousel by mistake, because its pages are built the same way as exhibitions.</li>
</ul>
HTML),
  $text('Wed Nov 25: Room above the play button', <<<'HTML'
<ul>
<li>[fix] In an exhibition’s item view on a wide screen, a clip’s play button sat on top of the “Interviewed by” line above it. The player now sits clear of it, with the same space as everywhere else.</li>
</ul>
HTML),
  $text('Mon Nov 23: Mossville ends where it should; darker object view', <<<'HTML'
<ul>
<li>[fix] Mossville’s Full Interviews now shows all 49 interviews at once instead of folding them under “Read more”, and the page no longer runs on into several screens of blank space below the footer.</li>
<li>[design] An opened exhibition item now sits on the same darker glass as the menu bar, so the page behind is quieter and the text reads more easily.</li>
</ul>
HTML),
  $text('Mon Nov 23: A Lady in the South gets its own About', <<<'HTML'
<ul>
<li>[content] About the Exhibition on A Lady in the South is now a wall like the other sections: the two narrators as portrait tiles, the exhibition’s poster with the acknowledgments, and the narrators’ own words as a text plate. It opens on the 1933 Home Economics Club page, so it no longer looks like the end of the section before it.</li>
</ul>
HTML),
  $text('Mon Nov 23: No more double posters', <<<'HTML'
<ul>
<li>[fix] When a section of an exhibition has no opening picture chosen, it borrows its first picture. That picture is no longer shown a second time further down: it stays framed at the top, with its caption and a View link.</li>
<li>[content] This tidies the “About the Exhibition” sections of six oral history exhibitions, which showed the poster twice.</li>
</ul>
HTML),
  $text('Mon Nov 23: The player follows you down a transcript', <<<'HTML'
<ul>
<li>[design] In an exhibition’s object view on a computer, an interview’s player no longer sits fixed over the transcript on a solid band. It scrolls away with the text.</li>
<li>[feature] Once it has gone, a slim player appears at the foot beside the arrows: play or pause, the time and the clip’s title. Scroll back up and the full player is there again.</li>
<li>[design] Phones and side panels keep the fixed player.</li>
</ul>
HTML),
  $text('Mon Nov 23: The exhibitions at the end keep their order', <<<'HTML'
<ul>
<li>[fix] The row of exhibitions at the end of each exhibition now always lists them in the same order. It opens on the exhibition you just finished, so you can see where it sits and step back or forward to its neighbors.</li>
</ul>
HTML),
  $text('Mon Nov 23: Biographies on the glass', <<<'HTML'
<ul>
<li>[design] In oral history exhibitions, a speaker’s biography beside the transcript no longer sits on a solid gray panel. It shares the soft blurred background of the rest of the view.</li>
</ul>
HTML),
  $text('Mon Nov 23: A clear end to every exhibition', <<<'HTML'
<ul>
<li>[feature] When you step through an exhibition’s items, the last one now ends the exhibition instead of jumping back to the first. Scrolling on, or pressing the right arrow, shows “End of the exhibition” with its title and two choices: Back to the gallery, or Start again. The arrow buttons dim at the first and last items.</li>
<li>[design] The “keep scrolling” message now sits on the same soft blurred backdrop as the rest of the view, and the scroll bar sits at the right edge of the screen instead of next to the words.</li>
<li>[design] The bar of tools above each wall of pictures has a single line above it, not one above and one below.</li>
</ul>
HTML),
  $text('Mon Nov 23: Every wall shows its whole picture', <<<'HTML'
<ul>
<li>[design] Exhibition sections laid out as a wall of pictures now always open on their whole picture in a frame, the first section too. Only a first section that reads as a story keeps the full-screen picture.</li>
</ul>
HTML),
  $text('Mon Nov 23: Exhibition walls keep to the page column', <<<'HTML'
<ul>
<li>[design] On wide screens, the pictures on an exhibition wall now sit in the same centered column as the sections on the Special Collections homepage, instead of running to the edge of the window. Rows are shorter and easier to scan. Laptops and phones look the same as before.</li>
</ul>
HTML),
  $text('Mon Nov 23: Exhibition sections show their whole picture', <<<'HTML'
<ul>
<li>[design] Every section of a digital exhibition after the first now shows its opening picture whole, uncropped, over a soft blurred copy of itself. Before, most were cropped to fill the screen. The first section keeps its full-screen picture as the exhibition’s cover.</li>
<li>[staff] Editors no longer need the “Show whole image” box; it can be removed from the form.</li>
</ul>
HTML),
  $text('Sat Nov 21: Picture details in rows', <<<'HTML'
<ul>
<li>[design] When you open a picture in an exhibition, the details under its description (which collection it comes from, its call number and the catalog link) now sit in their own labeled rows, Source, Call no. and View, like the details on a museum wall label.</li>
</ul>
HTML),
  $text('Sat Nov 21: Every phrase lights up as you listen', <<<'HTML'
<ul>
<li>[fix] In oral history clips, the transcript now lights up every phrase in gold as it is spoken. Before, a phrase was skipped wherever the speaker’s words differed slightly from the typed transcript, such as “can” for “could”.</li>
</ul>
HTML),
  $text('Sat Nov 21: A new way to look at exhibition items', <<<'HTML'
<ul>
<li>[feature] Opening an item in an exhibition now blurs the page behind it and shows the item in a centered frame, like a museum label beside the work: the picture on the left, its text on the right, with the gallery’s name and Close across the top.</li>
<li>[design] Previous and Next sit at the foot of the text, and the arrow keys step too. Each step fades the text out and draws it back in, with fine lines that draw across the frame.</li>
<li>[design] Text-only items open as one centered column of text in the same frame, so the page behind no longer moves while you read on.</li>
<li>[design] On phones the picture sits above the text, with Previous and Next always at the bottom.</li>
</ul>
HTML),
  $text('Fri Nov 20: Scrolling through text items no longer moves the page', <<<'HTML'
<ul>
<li>[fix] When you keep scrolling through an exhibition’s items and reach a text-only item, the page behind it no longer scrolls. Scrolling over the page itself, beside the text panel, still scrolls the page.</li>
</ul>
HTML),
  $text('Fri Nov 20: Captions beside tall pictures', <<<'HTML'
<ul>
<li>[design] A tall framed picture now has its caption beside it, lined up with the bottom of the picture, like a label on a gallery wall, so the picture can be larger and the caption shows in full.</li>
<li>[design] Captions no longer underline when you point at them; they change color.</li>
</ul>
HTML),
  $text('Fri Nov 20: No blank space under text items, Close no longer looks selected', <<<'HTML'
<ul>
<li>[fix] Text-only items no longer end with a stretch of empty space you can scroll into (it grew after moving on from a picture item).</li>
<li>[fix] After scrolling on to the next item, the Close button no longer shows its focus outline as if it had been selected.</li>
</ul>
HTML),
  $text('Fri Nov 20: Dates on their own line, and framed pictures on every gallery', <<<'HTML'
<ul>
<li>[design] A gallery title’s dates now sit on their own small line under the subtitle, like the date line on a museum label.</li>
<li>[design] Galleries that open on their entries (such as Golden Age) now show a framed picture with its full caption beside the title, the same as galleries with an introduction.</li>
</ul>
HTML),
  $text('Fri Nov 20: Keep-scrolling works on touchpads', <<<'HTML'
<ul>
<li>[fix] The keep-scrolling prompt now works with laptop touchpads and smooth-scrolling mice: once you reach the end, keep scrolling and the prompt fills, then moves on. Before, it waited for a pause those devices never make, so nothing happened.</li>
<li>[design] A quick flick that runs into the end still won’t move you on by itself; it takes a deliberate scroll.</li>
</ul>
HTML),
  $text('Fri Nov 20: A fuller keep-scrolling cue, and a smooth step', <<<'HTML'
<ul>
<li>[design] The keep-scrolling prompt (and its scroll-up twin) now fills the whole sidebar, centered, with a larger title, and it takes a little more scrolling to move on.</li>
<li>[design] Moving on with it is now a smooth fade: the sidebar stays in place while its text fades to the next item’s, and the picture fades in or out behind it. Going from a picture item to a text-only item (which shows only the sidebar) no longer jumps or slides the panel in again.</li>
</ul>
HTML),
  $text('Fri Nov 20: Steadier arrow buttons', <<<'HTML'
<ul>
<li>[design] The arrow buttons on the exhibitions showcase, the podcast and the events calendar keep the same outline when you point at them; only the fill changes.</li>
</ul>
HTML),
  $text('Fri Nov 20: Full captions under framed pictures', <<<'HTML'
<ul>
<li>[fix] The label under a framed opening picture now shows the whole caption, including the collection and credit, instead of a shortened first sentence.</li>
</ul>
HTML),
  $text('Fri Nov 20: Titles and subtitles in exhibitions', <<<'HTML'
<ul>
<li>[design] A gallery title with a colon now shows the part before the colon large and the rest underneath as a subtitle, for example “Contexts” over “Free People of Color in the Americas, 1492–1830.” A title ending in a year or range, such as “Decline and Civil War, 1830–1865,” puts the dates underneath. Editors keep typing the title as one line.</li>
</ul>
HTML),
  $text('Fri Nov 20: The keep-scrolling cue as an overlay', <<<'HTML'
<ul>
<li>[design] At the end of an item, the “Keep scrolling for the next page” prompt no longer adds empty space below the text, so the scroll bar ends where the text does. Keep scrolling once you are at the end and the prompt fades in over the bottom of the panel, with the next item’s title; keep going to move on, or stop and it fades away. It works just like the scroll-up prompt at the top.</li>
<li>[fix] One scroll now moves one item. A fast scroll could carry on through a short item and skip ahead (first item straight to the third); now you have to pause at the end and scroll again, in either direction.</li>
</ul>
HTML),
  $text('Fri Nov 20: Just the caption under framed pictures', <<<'HTML'
<ul>
<li>[design] The label under a framed picture is now just its caption; clicking the caption or the picture opens it full screen.</li>
</ul>
HTML),
  $text('Fri Nov 20: Labels under framed pictures', <<<'HTML'
<ul>
<li>[design] On larger screens a gallery’s framed opening picture now has its label underneath, like a museum wall label, and clicking the picture opens it full screen.</li>
</ul>
HTML),
  $text('Fri Nov 20: Scroll on between sections, and back', <<<'HTML'
<ul>
<li>[feature] At the last item of a section, keep scrolling (or use the arrow) to go on to the first item of the next section; the prompt says “Keep scrolling for the next section”.</li>
<li>[feature] Scrolling up when you are already at the top of the panel now goes back: a prompt fades in under the top bar, “Keep scrolling up for the previous page”, with the previous item’s title, and keep scrolling up to go back to it. It only starts from a fresh scroll at the top, so scrolling quickly back up the text will not jump by accident, and it fades away if you stop.</li>
</ul>
HTML),
  $text('Fri Nov 20: A cleaner Find us map on phones', <<<'HTML'
<ul>
<li>[fix] On phones the Find us map on Oral History’s homepage stays a plain drawing; the building’s photo no longer appears behind it when tapped.</li>
</ul>
HTML),
  $text('Fri Nov 20: Easier reading over title pictures on phones', <<<'HTML'
<ul>
<li>[design] On phones and tablets an exhibition still opens on its clear picture; as the introduction scrolls up, the picture softens and darkens behind it so the text stays easy to read.</li>
</ul>
HTML),
  $text('Fri Nov 20: A lighter backdrop for framed pictures', <<<'HTML'
<ul>
<li>[design] Behind a framed opening picture, the faint backdrop now only softens and draws in as the text arrives; it darkens only behind the text.</li>
</ul>
HTML),
  $text('Fri Nov 20: Framed pictures stay in focus', <<<'HTML'
<ul>
<li>[design] When a gallery shows its opening picture whole, in a frame, the picture now stays sharp and bright as the text comes in; only the faint copy behind it is veiled, softened and drawn in.</li>
</ul>
HTML),
  $text('Fri Nov 20: Keep scrolling shows it is working', <<<'HTML'
<ul>
<li>[design] At the end of a gallery item, the “Keep scrolling” prompt now stays in the middle of the panel as you scroll, and its line fills in gold to show how far you have to go. The next item’s title brightens and rises as you get closer.</li>
<li>[design] Just before the end the prompt changes to “Opening the next page”. At the end there is a short pause, and the next item fades in; scrolling back up during the pause cancels it. With reduced motion turned on, the line and the words still change but nothing moves.</li>
</ul>
HTML),
  $text('Fri Nov 20: Serif gallery titles with the Reader font', <<<'HTML'
<ul>
<li>[design] With the Reader font setting on, an exhibition’s large gallery titles change to Times New Roman as well, to match the book-style text under them.</li>
</ul>
HTML),
  $text('Fri Nov 20: Reader font on exhibitions', <<<'HTML'
<ul>
<li>[feature] The Reader font setting now works on exhibitions too: their longer writing (gallery introductions, essays, captions and biographies) switches to a book-style serif. It is off unless a visitor turns it on in Settings.</li>
</ul>
HTML),
  $text('Fri Nov 20: Keep scrolling on every gallery item', <<<'HTML'
<ul>
<li>[feature] The “Keep scrolling for the next page” prompt at the end of a text panel now ends every item opened from an exhibition gallery: pictures and clips too. Keep scrolling past it, or select it, to go on to the next item.</li>
</ul>
HTML),
  $text('Fri Nov 20: A focus pull', <<<'HTML'
<ul>
<li>[design] As the veil and blur come over a gallery’s opening picture on a large screen, the picture also moves in very slightly, as a camera does when its focus is pulled. It stays still for anyone who has asked for less motion.</li>
</ul>
HTML),
  $text('Fri Nov 20: Show less, and a softer veil over the picture', <<<'HTML'
<ul>
<li>[design] On a gallery’s opening, Show less now takes you back to where you were when you clicked Read more, with a short fade, instead of sweeping the page back up through the opening.</li>
<li>[design] On a large screen the picture behind a gallery’s opening text is now veiled and softly blurred across its whole width, deepening as the text comes in, in place of the darker corner at its lower left.</li>
<li>[design] The bar under the header with the breadcrumb is the taller one on exhibitions too.</li>
</ul>
HTML),
  $text('Fri Nov 20: Text panels open beside the page', <<<'HTML'
<ul>
<li>[feature] A text panel in an exhibition (one with no picture) now opens as a sidebar over the page instead of in the full viewer. The exhibition beside it stays clear, not blurred, and you can keep scrolling and clicking it with the panel open.</li>
<li>[feature] The panel has its own previous and next arrows and the count at the top. Stepping to an item with a picture opens the full viewer, and stepping back to text returns to the sidebar. On phones it is a sheet at the bottom of the screen.</li>
</ul>
HTML),
  $text('Fri Nov 20: Opened items over frosted glass', <<<'HTML'
<ul>
<li>[design] When you open a picture, a clip or a text panel in an exhibition, the exhibition now shows through behind it, blurred and dimmed like frosted glass, as it does behind the search and hours panels. The text beside it is on a darker glass, like the breadcrumb bar.</li>
<li>[design] A text panel opens as the text alone, in the usual narrow column, with no empty picture area. At its end, “Keep scrolling for the next page” names what comes next: keep scrolling, or select it, to go on.</li>
<li>[design] On phones a clip’s transcript is on the same glass instead of a blurred copy of the photo, and the player at the foot of the screen is glass too, with a lighter play button and a plainer expand button.</li>
</ul>
HTML),
  $text('Fri Nov 20: A roomier breadcrumb bar', <<<'HTML'
<ul>
<li>[design] The thin bar under the header with the breadcrumb is a little taller, so its small capitals no longer crowd its edges.</li>
</ul>
HTML),
  $text('Fri Nov 20: Framed pictures over a faint backdrop', <<<'HTML'
<ul>
<li>[design] Behind a framed cover or a gallery picture shown whole, the copy of the picture that fills the screen is now faint and fades out at the top and bottom, as the picture behind the exhibitions carousel does, instead of a heavy blur.</li>
</ul>
HTML),
  $text('Fri Nov 20: Gallery picture labels end where they should', <<<'HTML'
<ul>
<li>[fix] The small label on a gallery’s opening picture shows the caption’s first sentence. Where a caption had a line break after that sentence, the label ran on into the next line with no space (“1817.David Hunt Letters…”), and “No.” was taken for the end of a sentence (“Special Order No”). Both are fixed; the full captions were always right.</li>
</ul>
HTML),
  $text('Fri Nov 20: Every exhibition in the Special Collections carousel', <<<'HTML'
<ul>
<li>[content] The exhibitions carousel on the Special Collections page now shows every Special Collections exhibition on the new site, newest first, from Made in America (2026) back to Sugar at LSU (1995). Woven Louisiana History, shown in Hill Memorial Library, is the one Oral History exhibition in it.</li>
</ul>
HTML),
  $text('Fri Nov 20: The cover’s View label', <<<'HTML'
<ul>
<li>[design] An exhibition’s opening picture now has the same small “View” label in its top right corner that the gallery pictures have. It replaces the square enlarge button at the end of the breadcrumb bar, and opens the picture full screen.</li>
</ul>
HTML),
  $text('Fri Nov 20: British Voices from South Asia comes to v2', <<<'HTML'
<ul>
<li>[content] The 1996 Hill Memorial Library exhibition British Voices from South Asia, about British life in India before Independence, is rebuilt as a v2 exhibition, not published yet: thirteen galleries, every one a wall with a picture to open it.</li>
<li>[content] Each of the six history sections hangs its essay as a text plate beside its postcards, prints and photographs, then gives way to its own interview excerpts, which the old site kept as six pages at the end. The excerpts, from Frank de Caro and Rosan Augusta Jordan’s interviews for the T. Harry Williams Center, hang as 42 plates of a few voices each, under the old pages’ topics.</li>
<li>[content] The old pages had two pictures’ captions swapped and one interview page that repeated another; both are fixed. No sharper scans of the 1996 pictures turned up, so they keep their original size.</li>
</ul>
HTML),
  $text('Fri Nov 20: The Baton Rouge Bus Boycott comes to v2', <<<'HTML'
<ul>
<li>[content] The 1998 oral history exhibition on the 1953 Baton Rouge bus boycott, made by McKinley High School students and an LSU class, is rebuilt as a v2 exhibition with the other oral history exhibitions, not published yet: four galleries, every one a wall with a picture to open it.</li>
<li>[content] The chronology hangs as dated wall labels; Mary Price’s history hangs as text plates between the photographs of the free ride system; the people who made the boycott work each have their portrait, their recorded words with a transcript that lights up as they speak, and their story.</li>
<li>[content] No sharper copies of the photographs turned up on the R: drive or in the Louisiana Digital Library, which holds the full interviews instead, so six biographies now link to them.</li>
</ul>
HTML),
  $text('Fri Nov 20: Framed gallery pictures beside the title', <<<'HTML'
<ul>
<li>[fix] On wider screens a framed gallery picture now sits to the right of the gallery’s title and text instead of in the middle of the screen, so the two no longer overlap.</li>
</ul>
HTML),
  $text('Fri Nov 20: Small gallery pictures framed like the cover', <<<'HTML'
<ul>
<li>[design] When a gallery’s opening picture is too small to fill the screen, “Show whole image” now shows it whole, set in from the edges with a soft shadow over a blurred copy of itself, the way “Frame the cover” shows a small cover. Before, a gallery shown as a wall ignored the box and enlarged the picture.</li>
<li>[content] Free People of Color in Louisiana had the box ticked on every gallery by default; it is unticked there, so its full-size pictures still fill the screen.</li>
</ul>
HTML),
  $text('Fri Nov 20: Gallery pictures open from their label', <<<'HTML'
<ul>
<li>[fix] The big picture that opens a gallery no longer opens full screen wherever you click it, which happened by accident while reading. A small label in its top corner names the picture, and its View button opens it.</li>
</ul>
HTML),
  $text('Fri Nov 20: No sideways scroll on exhibition walls on phones', <<<'HTML'
<ul>
<li>[fix] On a narrow phone a very tall picture beside a wide one could shrink to a sliver, and a word in its label pushed the page sideways (Georgetown 272’s clipping about James Farmer). Such a picture now takes its own row, and long words in labels wrap.</li>
</ul>
HTML),
  $text('Fri Nov 20: A reading column for oral history transcripts', <<<'HTML'
<ul>
<li>[design] Oral history clips and full interviews open with a wider transcript panel on larger screens, so the words run about 55 characters to the line instead of 42, with the photo beside it.</li>
<li>[design] On tablets and phones, where the transcript fills the screen, its lines stop at a comfortable reading width.</li>
</ul>
HTML),
  $text('Fri Nov 20: Woven Louisiana History, two Acadian makers in their own words', <<<'HTML'
<ul>
<li>[content] The old two-page exhibition Woven Louisiana History: Acadian Textiles is rebuilt as a v2 exhibition with the other oral history exhibitions, not published yet: the weaver Gladys Clark and the seamstress Laura Mae Romero, who made work for LSU’s Acadian Handicraft Project, each a picture on one wall with their recording, transcript and a short biography.</li>
<li>[content] Two text plates hang beside them: the story of the project, from its records in Special Collections, and where the interviews come from.</li>
<li>[content] Gladys Clark’s portrait is a new, sharper scan from the 2024 Hill exhibition’s files, and a basket of the brown cotton she spun opens the gallery.</li>
<li>[content] Its 2024 press release turned up: the page now names the Hill Memorial Library exhibition it belonged to and the people who organized it, quotes them, and opens on the release’s photograph of Gladys Clark weaving in costume, with a second of an Acadian Handicraft display in New York.</li>
</ul>
HTML),
  $text('Fri Nov 20: Creole Echoes, the French-speaking city in seventeen galleries', <<<'HTML'
<ul>
<li>[content] The 2001 exhibition Creole Echoes, on the French-language music and literature of nineteenth-century New Orleans, is rebuilt as a v2 exhibition, not published yet: seventeen galleries, each a wall that opens with a short text plate and hangs the case’s books, sheet music, newspapers and photographs beside it.</li>
<li>[content] The writers and composers (Alfred Mercier, Adrien Rouquette, Placide Canonge, Armand Lanusse, Léona Queyrouze, Sidonie de la Houssaye, Louis Moreau Gottschalk and Basile Barès) each have a plate of their own.</li>
<li>[content] Four George François Mugnier stereographs of French Quarter houses and four de la Houssaye papers are new, sharper copies from the Louisiana Digital Library; the stereographs now show the whole card.</li>
<li>[content] The lesson plans for teachers come along as their own gallery, with dead links taken out and the section names brought up to date.</li>
</ul>
HTML),
  $text('Fri Nov 20: Free People of Color’s history chapters hang as walls', <<<'HTML'
<ul>
<li>[design] Golden Age and Decline and Civil War are walls now: each chapter is cut into four text plates at the turns in Michael Taylor’s argument, with its documents hung between them. Open the first plate and press next to read the chapter in order, documents and all.</li>
<li>[design] Resources is a wall of four plates, one for each list: the bibliography, online records, subject guides and organizations.</li>
<li>[design] Taylor’s text is unchanged; only where it divides and the plate titles are new.</li>
</ul>
HTML),
  $text('Fri Nov 20: Seven more faces among the Tiger Stadium narrators', <<<'HTML'
<ul>
<li>[content] On Saturday Night in Tiger Stadium, The Narrators now shows portraits of David Browndyke, John Hunter, Margaret Jameson, Roger Ogden, Thomas Ruffin and Cecil Taylor. They were on the old biography pages but had been left out, so these narrators showed only their names.</li>
<li>[content] No photo of Jesse Coates turned up in the old exhibition or the Louisiana Digital Library, so his entry shows the Chemical Engineering Building, now Jesse Coates Hall, from the University Archives, with a caption that says so.</li>
<li>[content] Nine narrators still have no picture. The old exhibition showed a tiger in their place; the Gumbo yearbooks are the likeliest place to find them.</li>
</ul>
HTML),
  $text('Fri Nov 20: A Lady in the South’s history, in six chapters', <<<'HTML'
<ul>
<li>[design] The History gallery of A Lady in the South was one long essay with 21 photographs between its paragraphs. It is now a wall: six chapters, from Vocational education and the home to Living in the houses, each a text plate with a one-line summary, followed by its photographs.</li>
<li>[design] Open a chapter to read it, then step on through its photographs and into the next chapter, so the whole essay still reads in order. The photographs have short titles of their own, such as Pressure canning or Huey Long at Homecoming, 1933.</li>
<li>[design] About the Exhibition is a wall too: the two women interviewed, Dorothy Colvin Howell and A.B. Clark, as portraits that open their biographies, then In their words and Acknowledgments as text plates. It used to open on a small yearbook portrait blown up behind all of its text, which made the text hard to read.</li>
</ul>
HTML),
  $text('Fri Nov 20: More walls, and a picture for every gallery', <<<'HTML'
<ul>
<li>[design] Every exhibition gallery now opens on a picture. Where none was chosen, the first picture inside the gallery opens it; the eight galleries with no picture of their own, such as AVES’s Sources and Occult’s Index, were given one from their exhibition.</li>
<li>[design] More galleries hang as walls you can browse at a glance: six of AVES’s, Cooperative Extension’s Narrators, Integrating LSU’s The Nation, Lady in the South’s scrapbook and Tiger Stadium’s Lagniappe. Pictures that stand on their own in a gallery now hang on the wall too, each opening full screen.</li>
<li>[design] Tiger Stadium’s 33 narrators, one long page of text, are now a wall of portraits; each opens their life story. Narrators without a portrait hang as their name.</li>
<li>[design] Georgetown 272 and Cooperative Extension now open each speaker’s biography beside the clip, as Graphic Design does.</li>
</ul>
HTML),
  $text('Fri Nov 20: Free People of Color links back to its collections', <<<'HTML'
<ul>
<li>[content] Each of the 60 collections in The Collections had a “View the collection online” link in 2015, lost when the old digital collection host shut down. 58 now have “In the Louisiana Digital Library”, which finds that collection’s scans in the project’s LDL collection; two items were never put online.</li>
<li>[content] Terminology ends again with its pointer to the encyclopedia entry on Creoles, now in 64 Parishes, the encyclopedia once called KnowLA.</li>
</ul>
HTML),
  $text('Fri Nov 20: Text plates and a reading view for exhibitions', <<<'HTML'
<ul>
<li>[feature] Exhibition walls can now hang text plates: a number and a short summary set large, like a pull quote, the same height as the pictures beside them, with the title and a reading time underneath. Free People of Color in Louisiana’s The Collections (one plate per partner library) and Terminology are the first, as walls of plates only.</li>
<li>[feature] Entries with no picture open in a reading view: the plate fades back and the text gets a wide column in larger type, for reading at length.</li>
</ul>
HTML),
  $text('Fri Nov 20: Every Free People of Color gallery opens on a picture', <<<'HTML'
<ul>
<li>[content] The Collections, Terminology and Resources had no lead picture. The Collections now opens on the sculptor Eugène Warburg’s 1851 sketch of a marble floor for St. Louis Cathedral, kin to his letter on the cover; Terminology on the page of the register, whose color column is what the glossary explains; Resources on the cover of Basile Barès’s carnival music of 1875, one of the old exhibition’s own pictures, now from Tulane’s copy.</li>
</ul>
HTML),
  $text('Fri Nov 20: Free People of Color in Louisiana comes to v2', <<<'HTML'
<ul>
<li>[content] The 2015 exhibition from the NEH project with the Louisiana State Museum, the New Orleans Public Library, The Historic New Orleans Collection and Tulane is built as a new exhibition page, not published yet: Michael Taylor’s history in seven chapters, the 60 collections by partner, Terminology, Resources and About the Project.</li>
<li>[content] The old pages had four small pictures. The new page has twelve, all from the project’s own collection in the Louisiana Digital Library, at full size: a receipt to Rose signed by Andrew Jackson, a mother’s petition to free her daughter, the register free people of color had to sign to stay in the state, a sheriff’s sale, the sculptor Eugène Warburg’s letter to Paris and more. Each caption links its record.</li>
<li>[content] Eight typos fixed and dead partner links replaced; curators can check every change in the Special Collections Exhibitions guide.</li>
</ul>
HTML),
  $text('Fri Nov 20: News and events steps aside when there is no news', <<<'HTML'
<ul>
<li>[design] When nothing is scheduled at Hill, no blog post is from the last 30 days and no exhibition is on view, News and events now disappears from Special Collections instead of showing one lonely card. The opening screen’s numbers close up behind it.</li>
<li>[design] It comes back by itself within an hour of an event appearing in LibCal, a new blog post, or an exhibition’s On view dates starting. Nothing to switch on or off.</li>
</ul>
HTML),
  $text('Fri Nov 20: Past newsletters kept on our own site', <<<'HTML'
<ul>
<li>[feature] The newsletter archive now keeps its own copy of every sent issue, pictures included, so past issues stay readable even if we stop using Constant Contact or a picture is deleted there. Drafts under review still come straight from Constant Contact.</li>
<li>[fix] Newsletter review: notes no longer go missing when the section they name doesn’t match a headline exactly. A note finds its story despite differences in capitals or punctuation, or by the small label above it (“Oral history”) when only one story has that label; any other note stays in the Notes and thumbs list under the draft.</li>
<li>[staff] Newsletter review: a note marked Changed now shows a check on a gold chip, so finished notes stand out at a glance. Kept as is shows an equals sign.</li>
</ul>
HTML),
  $text('Fri Nov 20: Special Collections exhibitions get their own guide and facts', <<<'HTML'
<ul>
<li>[staff] A new guide, <a href="/v2/guides/special-collections-exhibitions">Special Collections Exhibitions</a>, records how AVES, Audubon, Occult and the Union Art Gallery moved to the new site: what changed, what was corrected, and what curators still need to check. It also sets out proposals for AVES’s 43 biographies.</li>
<li>[design] In the exhibitions band, an exhibition without oral history clips now shows how many images it has and about how long it takes to read, instead of empty Clips and Listening.</li>
</ul>
HTML),
  $text('Fri Nov 20: Press, in place of In the building', <<<'HTML'
<ul>
<li>[content] The last fact in the exhibitions band is now Press: a Read the release link to the news post about the exhibition’s show at Hill. The treasure chest icon and the vague About the show link are gone.</li>
<li>[content] Occult, AVES, Integrating LSU and Georgetown 272 have their show dates on their posts, taken from the posts’ own text. Four others still need theirs confirmed.</li>
<li>[design] The facts row is tidier: every fact is now one small label over one value, all set the same way, with no smaller line underneath. Reading is labeled Est. reading, and Listening shows only the total.</li>
</ul>
HTML),
  $text('Fri Nov 20: Every exhibition cover gets its label', <<<'HTML'
<ul>
<li>[content] Fourteen more exhibition covers now have the small museum-style label under their picture in the exhibitions band: who made it, what it is, when, and where it is held, taken from each exhibition’s own captions.</li>
<li>[fix] Audubon’s label named the wrong plate. It now reads Carolina Parrot, plate 26, which is the picture actually shown.</li>
</ul>
HTML),
  $text('Fri Nov 20: Occult Science as one wall of books', <<<'HTML'
<ul>
<li>[design] Occult Science’s eight short themed galleries are now one wall, The Objects: all 22 books side by side, grouped under their themes. Each opens full screen with its catalog record and commentary.</li>
<li>[design] Books shown with two pictures, such as a title page and a plate, now turn like pages instead of being laid over each other, and each page keeps its own caption.</li>
</ul>
HTML),
  $text('Fri Nov 20: Captions on the minimized player', <<<'HTML'
<ul>
<li>[accessibility] When an oral history clip is minimized with Keep listening, the player at the foot of the screen now shows captions, as the podcast player does: the words being heard, with the line before them above. A CC button beside Close turns them off and on, and the choice is remembered for the podcast too.</li>
<li>[accessibility] The words being heard are in gold, as in the transcript. On large screens the captions show the two lines before them as well; phones and tablets show one, so the captions never cover much of the page.</li>
<li>[design] The Hide image button is gone from the clips, since Keep listening already lets you put the picture away and go on through the exhibition.</li>
</ul>
HTML),
  $text('Fri Nov 20: The Showcase holds its shape on big screens', <<<'HTML'
<ul>
<li>[fix] On very wide screens, or zoomed far out, the exhibitions band on the Oral History page squeezed into a thin strip. It now keeps the same width as the rest of the page at any size, and lines up with the sections below it.</li>
</ul>
HTML),
  $text('Fri Nov 20: The Showcase, newest first', <<<'HTML'
<ul>
<li>[content] The exhibitions on the Oral History page now run from the newest, History of Graphic Design in South Louisiana (2019), to the oldest, Do Not Tear Up My Earth (2001).</li>
<li>[content] History of KLSU and History of Graphic Design now show their years, and the Mossville History Project links to the news post from when it went online.</li>
<li>[content] History of Graphic Design is now pictured by its poster, the designer Don Smith painting at a window, and the label under the picture says so: Don Smith in his studio, about 1961.</li>
</ul>
HTML),
  $text('Fri Nov 20: Biographies open beside the gallery', <<<'HTML'
<ul>
<li>[feature] In exhibitions, a long biography is now a short card: when the person lived, their role, two sentences on who they were, and a Read the biography button that says how long it is. Their books and plates now sit right under the card instead of below a long page of text.</li>
<li>[feature] Read the biography opens the whole life in a panel beside the gallery (a sheet from the bottom on phones), so the exhibition stays in view. Previous and Next move through the gallery’s people, and a citation shows its source right there under the paragraph.</li>
<li>[staff] Each entry has two new optional fields, Summary and Role. Until a summary is written, the card shows the biography’s first sentence in italics, which marks the cards that still need one.</li>
<li>[content] All 42 people in AVES now have their two-sentence summary and role on their card, drafted from their own biographies for curators to review. A missing space in Hernández’s biography is fixed.</li>
</ul>
HTML),
  $text('Fri Nov 20: AVES hung as walls, long texts folded', <<<'HTML'
<ul>
<li>[design] AVES was one very long scroll, every essay and biography open. Its four chapters of people (Collecting by Individuals, Museum Men, Collecting by Museums and Life Histories) are now walls: the chapter’s essay at the top, folded with Read more, then a tile for each person that opens their life full screen. People and Places and Modern Fieldwork are walls of their photographs, each with a short title.</li>
<li>[design] A person with no portrait gets a name tile: their name set large on a plain plate, with when they lived and their role, so every person has a place on the wall.</li>
<li>[feature] In every exhibition, a long opening essay now folds at the foot of its first screen with Read more, and so does any long text in a gallery. Sources shows its first twelve, with Show all 177 sources; a citation still takes you straight to its source.</li>
<li>[design] Biographies, a typed list of names, is now a timeline of the lives in the order they were born, each name opening its biography. Life dates move out of the headings into each entry’s Date, so links to the old addresses still work.</li>
<li>[design] Most people in AVES are shown by a plate from their own book, which read like a portrait of them. Each of those tiles now says which book it comes from (“from Birds of Jamaica”) under the person’s name, taken from the picture’s caption. Alt text in AVES now spells color the American way.</li>
<li>[design] A wall’s line of facts (“10 entries”) no longer ends in a Contents button, which read as the contents of those entries. The exhibition’s contents are still a click away in the rail.</li>
</ul>
HTML),
  $text('Fri Nov 20: The podcast captions, proofread', <<<'HTML'
<ul>
<li>[accessibility] We read every What Endures caption against what was being said and fixed nearly 500 words the computer misheard: names like Tureaud, Pitchenik and the Houma, places like the Atchafalaya Basin and West Feliciana, and words that sounded alike but made no sense in the sentence.</li>
</ul>
HTML),
  $text('Fri Nov 20: A clip’s biography behind a button', <<<'HTML'
<ul>
<li>[design] When an oral history clip opens, the speaker’s biography no longer fills the space above the recording and its transcript. The minimized player now starts with Play, then the speaker’s name over the clip’s title, then the controls, with the button that opens the clip again right above Close; the volume slider is left to the full view. The speaker’s name now heads the recording, over who interviewed them; click the name (it has a + after it) for their biography, and the + turns to × while it’s open. The panel has fewer lines, and the caption sits right under the title.</li>
<li>[design] On computers, the biography opens in a second panel beside the transcript, so you can read about the speaker while the clip plays. On phones and tablets it takes the screen, with Back to the clip to return. Moving to the next clip shows its speaker’s biography.</li>
</ul>
HTML),
  $text('Fri Nov 20: No sideways scrolling on exhibition pages', <<<'HTML'
<ul>
<li>[fix] On phones, the AVES exhibition could be pushed sideways, and the bottom bar seemed to run off the screen. Two things caused it: web addresses typed out in full in the citations, and the word “Acknowledgments” at the big title size. Long addresses now wrap onto the next line, and a very long word in a gallery title breaks with a hyphen when it doesn’t fit, so on computers it no longer runs off its band onto the picture either.</li>
</ul>
HTML),
  $text('Fri Nov 20: Graphic Design says what each clip is', <<<'HTML'
<ul>
<li>[feature] At the end of every exhibition, the exhibitions now appear the way they do on the Oral History page: one at a time with its summary, the next ones beside it, and arrows to browse. It opens on the exhibition you just read, so Next takes you to the next one. Its button says “Back to the start” and takes you up to the cover. The “← Oral History” link under the band is now a quiet link with more room above it, so it reads as the way out rather than another button. Under them, a “← Oral History” button goes back.</li>
<li>[design] The list of exhibitions under an exhibition’s title in the breadcrumb now looks like the table of contents: small capitals in the typewriter face, each with its year in gold, the one you are on in bold. A long title that wraps to two lines now keeps its room instead of crowding the row below.</li>
<li>[fix] On History of Graphic Design in South Louisiana, every tile on the wall showed the speaker’s name twice. Each now reads like Mossville’s: what the clip is about (“Failing every subject except art”) over who is speaking (Kenny Harrison).</li>
<li>[content] Each clip opens with the short summary the old site had in its menu, and the wall opens with two sentences on who the ten speakers are, in place of a blown-up, mostly blank letterhead.</li>
<li>[content] The Biography button now carries the speaker’s name, and About the Project gets a picture: the cover of a 1968 brochure of New Orleans graphic artists, shown whole at its own size.</li>
<li>[feature] The cover photo, Don Smith painting by a window, is small, and blown up to fill the screen it looked blurry. A new “Frame the cover” checkbox on exhibitions shows the photo whole, at its own size, over a soft blurred wash of itself. It is off unless ticked, so it only changes Graphic Design for now.</li>
<li>[feature] Most of these clips run a minute or two, so each one now opens with its speaker’s biography beside the transcript. A new “Open biographies with each clip” checkbox on exhibitions turns this on. It only happens on a computer screen; on a phone the biography would cover the clip, so it stays behind the speaker’s name. Close it once and it stays closed.</li>
<li>[design] About the Project now opens on the 1968 brochure cover as a full-screen background behind its heading, and the poster at the end of the page is gone, since it is already the exhibition’s cover. With a biography open, the clip’s picture now moves aside to sit whole beside it instead of under it; the speaker’s name in the biography lines up with the clip’s title beside it, in the same type; and the opening text over the wall of interviews lines up with the wall’s right edge on wide screens.</li>
</ul>
HTML),
  $text('Fri Nov 20: History of KLSU, a logo for each call sign', <<<'HTML'
<ul>
<li>[design] On History of KLSU, each of the five galleries now opens with its station’s logo over its title, as the old exhibition did: KFGC’s typewriter letters, WJBO, the dot-matrix WLSU, WPRG’s “fm 107 stereo” and the boxed 91.1 KLSU. Each was redrawn from the old site’s small images, without the dates printed on them, so it stays sharp at any size and takes the page’s colors.</li>
<li>[content] The gallery titles now use the years on those logos: KFGC, 1915–1926; WJBO, 1936–1947; WLSU, 1947–1957, 1965–1979; WPRG, 1979–1983; KLSU, 1983–present.</li>
<li>[feature] Any exhibition can do the same: galleries have a new optional Mark field for a one-color logo, shown where a gallery opens on its picture.</li>
</ul>
HTML),
  $text('Fri Nov 20: Audubon’s Suggested Reading hangs as a wall', <<<'HTML'
<ul>
<li>[design] Suggested Reading on the Audubon exhibition now opens like the other walls: the white ibis full screen with the title, “20 books · 5 articles” and the note on the catalog, then the covers hung on the page color under Selected works and Fiction, each with its citation under it.</li>
<li>[feature] Before, the covers sat over the ibis picture, where the citations faded into it. Any gallery made only of reading lists can be a wall the same way, by setting its Display to Wall.</li>
</ul>
HTML),
  $text('Fri Nov 20: Sugar at LSU comes to v2', <<<'HTML'
<ul>
<li>[content] Sugar at LSU: A Chronology, the 1995 exhibition for two hundred years of Louisiana sugar, is drafted as an unpublished v2 exhibition: seven galleries from the Introduction to Today and Tomorrow, Also on Display and About the Exhibition, every one a wall with a lead picture.</li>
<li>[content] Each of the thirteen cases’ essays hangs as a text plate with a short summary and a list of the case’s other items, followed by its pictures.</li>
<li>[content] Ten pictures are new or sharper copies from the Louisiana Digital Library and the Special Collections drive, among them the 1905 photograph of the first sugar kettle on the cover, the Audubon Sugar Factory in 1926 and a Mugnier glass negative of the New Orleans levee and refinery.</li>
</ul>
HTML),
  $text('Fri Nov 20: New from Old Natchez comes to v2', <<<'HTML'
<ul>
<li>[content] New from Old Natchez, the 2002 exhibition of manuscripts about Natchez that Special Collections had just acquired, is drafted as an unpublished v2 exhibition: an Introduction, a gallery for each of the eight collections and About the Exhibition, every one a wall with a lead picture.</li>
<li>[content] Each letter or ledger hangs as one tile you can page through, with its note and, where the old site had one, a typed transcription. Each collection opens with short text plates on the family and the papers.</li>
<li>[content] The pictures are the exhibition’s own 2002 scans, found on the Special Collections drive at about twice the old size, and two letters come whole from the Louisiana Digital Library. The cover is a 1913 photograph of a river baptism at Natchez from a family scrapbook.</li>
</ul>
HTML),
  $text('Fri Nov 20: Made in America, the fall 2026 exhibition, comes to v2', <<<'HTML'
<ul>
<li>[content] Made in America: Selected Imprints from 1776–1826, the exhibition in Hill Memorial Library this fall for the nation’s 250th anniversary, is built as a v2 exhibition, not published yet. Its old page was only an announcement; the new one carries the exhibition’s own panels: the introduction, Thomas Paine, Benjamin Franklin, and the printers Isaiah Thomas, Mathew Carey and Benjamin Levy.</li>
<li>[content] Four galleries, each a wall that opens on a picture: Introduction, Printing and Printers, Louisiana, and Natural History and Science. The panel text hangs as text plates between the books, maps, prints and newspapers on display.</li>
<li>[content] All 28 pictures are the Digitization Lab’s new scans made for the exhibition, from Darby’s 1816 map of Louisiana to Wilson’s blue jay and Franklin’s chart of the Gulf Stream.</li>
</ul>
HTML),
  $text('Fri Nov 20: From Red Stick to River Capital comes to v2', <<<'HTML'
<ul>
<li>[content] The 1999 Hill Memorial Library exhibition on three centuries of Baton Rouge history has a v2 page at /v2/special/exhibitions/brhistory, not published yet: fourteen galleries, each a wall that opens on a full-screen photograph.</li>
<li>[content] The long texts are cut into short plates between the pictures, and each case ends with a plate listing everything that was in it in 1999.</li>
<li>[content] Most pictures are now the Louisiana Digital Library’s full-size scans (Andrew D. Lytle’s photographs, postcards, University Archives) in place of the old 300-pixel images. The corrections and each picture’s source are in the Special Collections Exhibitions guide.</li>
</ul>
HTML),
  $text('Fri Nov 20: Blue and Gray for Boys and Girls comes to v2', <<<'HTML'
<ul>
<li>[content] Blue and Gray for Boys and Girls, Special Collections’ exhibition of Civil War books for young people from the Michael Lehman Williamson Collection, is rebuilt as a v2 exhibition, not published yet: an introduction, twelve cases from 1860 to 2001, author profiles and links, every one a wall with a picture to open it.</li>
<li>[content] Each case hangs its essay as a text plate beside the covers and illustrations of its books, with the photograph of the case as it was shown. A third of the old pages no longer opened, so their text was recovered from the exhibition’s own label files.</li>
<li>[content] The pictures are new: the exhibition’s 2012 scans of the books, far sharper than the old pages’ small photographs.</li>
</ul>
HTML),
  $text('Fri Nov 20: Louisiana for Bibliophiles comes to v2', <<<'HTML'
<ul>
<li>[content] Louisiana for Bibliophiles, the 2011 Hill Memorial Library exhibition on the history of reading in Louisiana, is rebuilt as a v2 exhibition, not published yet: seven galleries from early libraries to Camp Claiborne, and About the Exhibition with its index, every one a wall with a picture to open it.</li>
<li>[content] The essays are cut into short text plates hung before the books, letters and photographs they describe; books shown in several pages page through in one tile, and the index links to the galleries.</li>
<li>[content] Most pictures are new copies from the exhibition’s 2011 scans, two and a half times the old pages’ size. The corrections and each picture’s source are in the Special Collections Exhibitions guide.</li>
</ul>
HTML),
  $text('Tue Dec 1: Combined Search feedback', <<<'HTML'
<ul>
<li>[fix] Combined Search acted on the first staff feedback: quoted phrases now find their exact words in finding aids, oral histories and library pages; Request to view opens in a new tab; and Vault copies can no longer be requested.</li>
<li>[design] Results found by a phrase now highlight the phrase itself and show the passage where it appears.</li>
<li>[content] Special Collections Guides now includes every guide filed under Special Collections on the guides site, so the Book Arts Collection guide comes up without needing a tag.</li>
</ul>
HTML),
  $text('Mon Dec 1: Reach out stays on the page', <<<'HTML'
<ul>
<li>[design] On the Oral History homepage, “Reach out” in the Quick Start now opens the Ask us tab and highlights the question form, as it does on Special Collections, instead of sending you to the AskUs site.</li>
<li>[content] “Listen at Hill” now says Reading Room instead of Room 201.</li>
</ul>
HTML),
  $text('Mon Dec 1: Reading Room throughout', <<<'HTML'
<ul>
<li>[content] The Oral History homepage now says the Reading Room at Hill everywhere it mentions where to listen or meet for a consultation (it said Room 201 in two places).</li>
</ul>
HTML),
  $text('Tue Dec 1: Hill on the campus map', <<<'HTML'
<ul>
<li>[feature] The Special Collections homepage now opens its right-hand column with a small campus map, “Find us: Hill Memorial”: Hill drawn from the outside in gold among Allen, Peabody, Main Library, the Quad and the Campus Mounds, in the same style as the Oral History floor map. It links down to Hours and directions.</li>
<li>[content] The map is made from OpenStreetMap data, credited under Hours and directions.</li>
</ul>
HTML),
  $text('Mon Dec 1: Special Collections in the Oral History footer', <<<'HTML'
<ul>
<li>[feature] The footer on Oral History pages now lists Special Collections under “Also at LSU Libraries,” above the Main Library, each with today’s hours.</li>
</ul>
HTML),
  $text('Mon Dec 1: Oral History and University Archives in the Special Collections footer', <<<'HTML'
<ul>
<li>[feature] The footer on Special Collections pages now lists the Williams Center for Oral History beside the Main Library, and links to University Archives and the Quiet Study room in place of the reading room policies, all library hours and the Audubon exhibition.</li>
</ul>
HTML),
  $text('Wed Dec 2: What Endures episodes on phones', <<<'HTML'
<ul>
<li>[fix] On phones, the What Endures episode list on the Oral History home page squeezed each title into a narrow strip with the play button over it. The episode numbers are back, so each row reads number, title and date, then play, as it does on larger screens.</li>
<li>[design] The podcast player’s captions show the words being spoken in gold. In the transcript, everything heard so far turns gold as the voice goes and the rest stays gray, as in the exhibition oral history clips.</li>
<li>[design] In an oral history’s full view, the photo’s caption now sits under the photo on larger screens, so the title leads straight into the recording. On phones, where the transcript covers the photo, it stays under the title.</li>
<li>[accessibility] Woven Louisiana History’s two interviews now light up their transcripts in gold as they play, like the other oral history exhibitions. They had no timing files.</li>
<li>[fix] In the Keep listening bar for oral history clips, the Expand button sat on top of Close while captions showed, so the two looked like one broken button. Expand now sits in the corner of the captions, just above Close.</li>
</ul>
HTML),
  $text('Wed Dec 2: Clearer headings on Special Collections', <<<'HTML'
<ul>
<li>[accessibility] On the Special Collections homepage, two headings that only screen readers use skipped a level: the search box’s heading came straight after the page title one level too deep, and “This week” in Hours and directions was two levels under its section. Both now sit one level down, so the page reads as a clean outline. Nothing changes on screen.</li>
</ul>
HTML),
  $text('Wed Dec 2: Exhibition pictures load when you reach them', <<<'HTML'
<ul>
<li>[performance] The exhibitions carousel near the foot of the Special Collections and Oral History homepages now loads its pictures as you scroll to it, instead of with the top of the page, so the page’s first picture loads sooner. The carousel looks the same. The Exhibitions page, where the carousel is the first thing you see, still loads its first picture right away.</li>
</ul>
HTML),
  $text('Wed Dec 2: Special Collections “Find us” map on phones', <<<'HTML'
<ul>
<li>[fix] On phones, the Special Collections homepage’s campus map sat on top of the building photo, so the photo’s windows and railings ran through the map’s lines. The photo now ends at the search box, and the map sits on a solid band the full width of the screen, with Hill Memorial in gold and the street names larger. The photo fades gently into the band, with no line where it ends, and the map’s title sits on the solid band with room above it.</li>
<li>[design] The four “On this page” links under the map are gone on phones. The Contents button and the Contents menu at the top of the page already lead to the same places. The Research, Study and Ask us tabs now come right after the map, about a third of a screen sooner. Tablets and computers keep the links.</li>
</ul>
HTML),
  $text('Wed Dec 2: Matching arrows in the exhibitions carousel', <<<'HTML'
<ul>
<li>[design] In the exhibitions carousel, the arrow on the Enter button was smaller and heavier than the Previous and Next arrows beside it. All three now use the same drawing at the same size, so the row reads as one set. This shows on the Exhibitions page, at the foot of the Special Collections and Oral History homepages, and at the end of each exhibition.</li>
</ul>
HTML),
  $text('Wed Dec 2: Faculty Fellows on Special Collections', <<<'HTML'
<ul>
<li>[feature] The Special Collections homepage has a new Faculty Fellows section, after Written at Hill. It works like the exhibitions carousel: each fellow is a card in their cohort’s color showing their course, and beside it their name, department, project, the number of classes taught, and the archivists and curators they worked with. Where the students’ work or the collection is online, a button goes to it.</li>
<li>[feature] A row of years above it starts on the current cohort and shows earlier ones with one click. A Gallery / List switch, like the grid and list buttons on the homepage, lists every fellow in one table, where a year narrows the list and a name opens that fellow’s card.</li>
<li>[staff] Fellows are kept in one file in the theme, so a new cohort needs no page editing. The style guide shows the section too.</li>
</ul>
HTML),
  $text('Wed Dec 2: Faculty Fellows, in order and introduced', <<<'HTML'
<ul>
<li>[design] Within each cohort, fellows are now listed by last name, then first name, in the cards and in the list.</li>
<li>[design] The Previous and Next arrows now sit under the fellow’s name and stay in the same place as you browse, whether or not a fellow has a button. The button, when there is one, sits under the cards on the right.</li>
<li>[content] A short introduction above the cohorts says what the Faculty Fellows program is. It is the section’s Lede, so it can be edited on the page like any other section’s.</li>
</ul>
HTML),
  $text('Wed Dec 2: The Faculty Fellows program’s own card', <<<'HTML'
<ul>
<li>[feature] The Faculty Fellows section now opens on a card for the program itself, before the current fellows: what the fellowship is and who it is for, whether applications are open, when they open next (or the deadline while open), and whom to contact. Its card shows how many fellows there have been since 2023.</li>
<li>[feature] While applications are open, its button is Apply; while closed, it links to the full description of the fellowship. Right now applications are closed and reopen in spring 2027, as the Special Collections page says.</li>
<li>[content] The introduction that sat above the years moved into this card, in a shorter version that fits.</li>
</ul>
HTML),
  $text('Wed Dec 2: A Faculty Fellowship guide', <<<'HTML'
<ul>
<li>[feature] The Faculty Fellowship has a new guide page, ready for review: what the fellowship is, how the year goes from applying in spring to teaching the course, what fellows receive, how to apply, every past fellow by cohort, and common questions.</li>
<li>[staff] Whether applications are open, when they reopen, whom to contact, and the fellows themselves come from the same file as the Special Collections homepage, so the guide never falls out of date.</li>
<li>[design] Once it is published, “Read about the fellowship” on the homepage goes to it, and the older program page is retired: its address opens the guide instead.</li>
</ul>
HTML),
  $text('Wed Dec 2: Faculty Fellowship guide, tidied', <<<'HTML'
<ul>
<li>[design] On the Faculty Fellowship guide, whom to contact is now set at reading size beside Status and Opens, rather than as a large figure that broke onto two lines.</li>
<li>[design] The fellows section is now called “Fellows by cohort”, since it opens on the current fellows, not only past ones.</li>
</ul>
HTML),
  $text('Wed Dec 2: Faculty Fellows years and views, lined up', <<<'HTML'
<ul>
<li>[design] In the Faculty Fellows section, the row of years and the Gallery / List switch now hang from one thin line: on the Special Collections homepage, the section’s own rule under “Faculty Fellows”. The chosen year and the chosen view are each marked the same way, with a heavier stretch of that line, and Gallery and List sit level with the fellow counts under the years.</li>
<li>[design] On phones and narrow screens, Gallery and List move to their own row under the years, on their own line.</li>
<li>[design] On the Faculty Fellowship guide, the application status figures are a little smaller, so “Spring 2027” stays on one line.</li>
</ul>
HTML),
  $text('Wed Dec 2: Faculty Fellows canvases and switch, as in the proposal', <<<'HTML'
<ul>
<li>[design] In the Faculty Fellows section, Gallery and List now stand on the line, level with the section’s name, and the years hang below it. Choosing a year no longer makes the line flicker.</li>
<li>[design] Each fellow’s canvas is drawn as a box, with its top and right side showing, and the canvases beside the one shown sit a step back.</li>
<li>[design] “Current cohort” is a pale gold tab over the top of the canvas, and the same gold on the label beside it, so it no longer covers the word Fellow.</li>
</ul>
HTML),
  $text('Wed Dec 2: Summaries for the 2025–26 Faculty Fellows', <<<'HTML'
<ul>
<li>[content] Each of the eight 2025–26 Faculty Fellows now has a short description of the course they built, taken from this year’s Impact Report, in place of “Project summary coming at the end of the fellowship year.”</li>
</ul>
HTML),
  $text('Wed Dec 2: “Current cohort” moves onto the canvas', <<<'HTML'
<ul>
<li>[design] On the Faculty Fellows canvases, “Current cohort” is now a gold strip running in from the canvas’s left edge, just under the word Fellow, instead of a tab over the top edge.</li>
</ul>
HTML),
  $text('Wed Dec 2: The campus map fills the column on computers', <<<'HTML'
<ul>
<li>[design] On computers, the Special Collections homepage’s “Find us” campus map no longer sits as a small picture at the top of the right-hand column. It now fills the whole column, from under the header icons to the foot of the screen, with Hill Memorial in gold just above “Find us: Hill Memorial”. Under the links to the page’s sections the map fades to a faint outline, so the links stay easy to read.</li>
<li>[design] The map stays the same size on every screen. A wider or taller screen shows more of the campus around Hill instead of a bigger drawing, and the buildings and trees toward the edges are kept sparse so the column stays calm.</li>
<li>[design] Phones, and tablets held upright, are unchanged.</li>
<li>[design] The names of the other buildings (Allen, Peabody, Main Library) are now a soft gray, like the street and the Quad, instead of bright white, so only Hill Memorial’s gold stands out and none of them looks like a link.</li>
<li>[design] The map now reaches the bottom of the column, behind the four links, instead of stopping just under the “Find us” title with a hard edge. It fades more gently there, to about half strength, and on computers the other buildings’ names are a size smaller.</li>
<li>[fix] A large area northeast of Hill was being shaded like a lawn, which drew a stray diagonal band across the top of the map. That shading is gone.</li>
<li>[design] On Special Collections and Oral History, the right-hand column no longer has a panel sliding across it as the page opens, so the map draws itself in where you can see it. A soft shadow now runs down the column’s left edge, as if the main side lies on top of it. It is barely there where the words start, so they are just as easy to read.</li>
<li>[design] That shadow is now longer and fainter, so it melts into the column instead of showing as a dark stripe, and it fades out toward the bottom instead of ending in a straight line. The map itself is also less faded: it stays at full strength down past the “Find us” title and is lighter near the top.</li>
<li>[design] On computers the street name on the map, Field House Drive, is smaller and a quieter gray, so it reads as the road’s name instead of crowding Hill Memorial’s label. It stays on the map because it is the street people use to drive up or be dropped off.</li>
<li>[fix] The Field House Drive name now sits on the street itself, running along it, instead of slightly off it near the roundabout.</li>
<li>[design] Hill Memorial and its gold name now sit in a soft clearing: the street, contour lines and lawn shading around them fade out just before they reach the gold, instead of running right up to it, so Hill reads first among the map’s lines. The neighboring buildings are untouched.</li>
</ul>
HTML),
  $text('Wed Dec 2: Faster moves between big pages', <<<'HTML'
<ul>
<li>[performance] Going from the Special Collections homepage to Oral History took close to 4 seconds on a slower computer, with the screen frozen for 2 of them. The new page’s moving parts (table of contents, tabs, tiles, the podcast player) each measured the page and changed it in turn, so the browser worked the whole page out about 14 times. They now measure together and then make their changes together, so it is worked out once or twice.</li>
<li>[performance] Parts of the page further down wait until they are near the screen before they measure, so the browser can keep skipping them.</li>
<li>[performance] Files a page needs that the previous page didn’t now load all at once, and start loading when the pointer rests on a link.</li>
<li>[performance] Big pages fade in instead of using the browser’s page-turn effect, which held the screen still until the new page was ready.</li>
<li>[performance] On the same slower computer, the move now takes about 2 seconds after a click (it took 3.8) and 2.5 after resting the pointer on the link (it took 5.5). Nothing looks different.</li>
</ul>
HTML),
  $text('Wed Dec 2: Every change checked before it reaches the site', <<<'HTML'
<ul>
<li>[staff] Each change to the theme is now checked on GitHub as soon as it is pushed: every PHP file and every template is read for mistakes that would stop a page from loading, and files saved with the wrong line endings are caught. A red mark on the change means it doesn’t go to the live site until it is fixed.</li>
<li>[staff] Two exhibition setup scripts left a name out of their notes when they skipped something; they now name it.</li>
</ul>
HTML),
  $text('Wed Dec 2: Quicker keyboard moves on the homepages', <<<'HTML'
<ul>
<li>[performance] On the Special Collections and Oral History homepages, moving with the Tab key onto or off the video’s Pause button, the hero cards, the Contents button or the tiles further down made the browser recheck the look of most of the page, up to about a quarter of a second each time on a slow phone. A handful of style rules were written so the browser could not tell which part of the page they affected. They now name their part of the page directly, so a move in the top of the page rechecks only that part (about a fifteenth as many items), and a move among the tiles only a few dozen. Nothing looks or behaves differently.</li>
</ul>
HTML),
  $text('Wed Dec 2: Site quality on the Website Analytics page', <<<'HTML'
<ul>
<li>[staff] The Website Analytics page has a new Site quality section: each night five of the main pages (Special Collections, Exhibitions, Oral History, Combined Search and LSU Research) are measured with Google’s PageSpeed Insights, on a phone and on a computer, for speed, accessibility, good practice and search. Each score shows its change since about a week before.</li>
<li>[staff] Below the scores, the checks that fail on the most pages, each with a link to Google’s explanation of the fix, and how long the main content takes to show on a phone.</li>
<li>[staff] It also shows the latest GitHub check of the theme, which now says how many PHP files and templates it read, so a pass can no longer mean nothing was checked.</li>
</ul>
HTML),
  $text('Wed Dec 2: A photo behind Rooms and access', <<<'HTML'
<ul>
<li>[feature] On the Special Collections homepage, the Rooms and access map now rests on a photo of the McIlhenny Room instead of a plain background. Pointing at a room still brings up that room’s photo, and the map returns to the McIlhenny Room when you move away.</li>
<li>[fix] The photo now fills the whole Rooms and access section, from the end of the section above to the start of Hours and directions. Before, it faded out well short of both, leaving a dark band at the top and the foot.</li>
<li>[staff] The resting photo is the Photo on the Hill Memorial term in Building spaces, so it can be changed there without any code. It loads only once the page has finished loading and the map is close, so it does not slow the page down.</li>
</ul>
HTML),
  $text('Wed Dec 2: Fewer clashes when work is combined', <<<'HTML'
<ul>
<li>[staff] When two pieces of work on the theme are made side by side and then combined, their notes in the change history and the style guide are now kept together automatically, instead of stopping to ask which to keep.</li>
<li>[staff] The site’s stylesheets are rebuilt from their sources each time work is combined, so the live site never gets a half-merged stylesheet.</li>
</ul>
HTML),
  $text('Wed Dec 2: Oral History on phones, no Latest episode row', <<<'HTML'
<ul>
<li>[design] On phones, the Oral History homepage’s opening no longer shows the Latest episode row under the “Find us” map. The opening now goes straight from the map to the research paths.</li>
<li>[design] Every episode, the newest first, is still in the What Endures section further down the page. Tablets and larger screens keep the row.</li>
</ul>
HTML),
  $text('Wed Dec 2: What Endures episodes play right on the page', <<<'HTML'
<ul>
<li>[feature] Clicking anywhere on an episode in the What Endures list now plays it in the small player at the foot of the screen. Before, the title opened the episode on SoundCloud.</li>
<li>[design] The round Play buttons at the end of each row are gone, since the whole row now plays. While an episode plays, its title turns gold with three small moving bars beside it.</li>
<li>[design] Listen on SoundCloud, under the list, still goes to every episode on SoundCloud.</li>
</ul>
HTML),
  $text('Wed Dec 2: Oral History FAQs stay on the site', <<<'HTML'
<ul>
<li>[fix] The Oral History FAQs link in the Oral History footer now opens the Ask Us tab on the Oral History homepage, instead of sending people to a separate FAQ website.</li>
<li>[design] The Oral History footer no longer has an All library hours link. The hours for Hill and the Main Library already show right beside it.</li>
</ul>
HTML),
  $text('Wed Dec 2: Better examples on the donating guide', <<<'HTML'
<ul>
<li>[content] The Examples from our collections gallery on Donating Materials to Special Collections now shows the kinds of things people actually give: a family letter from 1857, a Baton Rouge photograph from the Andrew D. Lytle Collection, a 1932 student scrapbook, a University Archives photo of the 1926 campus dedication, a soldier’s papers from Camp Claiborne, and an Audubon plate.</li>
<li>[content] Each one comes from a donated collection and links to the exhibition where it is shown. The two empty spaces left for editors to fill are gone.</li>
</ul>
HTML),
  $text('Mon Dec 7: Mossville interviews at an even volume', <<<'HTML'
<ul>
<li>[content] The 72 full interviews in the Mossville exhibition now play leveled copies, made the same way as the exhibition’s short clips: one even volume from tape to tape, so listeners no longer have to turn the sound up and down between narrators.</li>
<li>[performance] The copies are about a quarter of the size of the 2017 recordings (2.3 GB instead of 8 GB), so they start sooner on phones. Each one is the same length as its original, so the transcripts still follow along word for word.</li>
<li>[content] The 2017 recordings are unchanged and stay on the server.</li>
</ul>
HTML),
  $text('Mon Dec 7: Exhibition timelines you can browse', <<<'HTML'
<ul>
<li>[feature] An exhibition’s Timeline gallery now opens as a band of time with a row for each gallery, so the events sit at their true dates and the stories run side by side. In Integrating LSU, the 1953 bus boycott shows as the burst it was, beside the lawsuits at LSU and the sit-ins in East Baton Rouge.</li>
<li>[feature] Under the band, one event at a time: its picture, date, a few lines, and a link that opens it in its gallery, where its clips play. Previous and Next, the arrow keys or a swipe move through the events, and the band follows.</li>
<li>[feature] Buttons jump to a decade, show the whole span, zoom, or hide a gallery. Dragging the band, or the small strip of the whole span under it, moves through time. Where events crowd together a numbered circle shows how many; clicking it zooms in.</li>
<li>[accessibility] “Read as a list” shows the timeline as before, top to bottom by decade, and the page remembers which one a reader chose. Screen readers hear each event’s name, date and place in the list as they move.</li>
<li>[staff] Nothing for editors changes: it is drawn from the dates and galleries the exhibition already has, and a wall’s headings (“The lawsuits, 1946–1953”) name the stretches of time.</li>
</ul>
HTML),
  $text('Mon Dec 7: Previewing changes no longer needs a pass key', <<<'HTML'
<ul>
<li>[staff] The tool that shows unpublished design changes on the live pages before they go out now works without the special pass key it used to need to get past the site’s firewall. The firewall now lets the development computer through on its own.</li>
<li>[staff] Nothing changes on the website itself.</li>
</ul>
HTML),
  $text('Mon Dec 7: Gallery walls hang in even rows', <<<'HTML'
<ul>
<li>[design] The pictures on an exhibition wall now hang like a line hang in a gallery: every row is one height and runs the full width, so the tops and bottoms of the frames line up. The rows are chosen together, so a wall no longer ends on one small picture left alone on its row. Integrating LSU shows it best.</li>
<li>[design] Dated events with no picture (the small labels such as “1951, First Black Graduate”) stand as tall as the pictures beside them, widening a little where their words need it. A few labels in a row together make one band across the wall.</li>
<li>[design] Very tall or very wide pictures, like a newspaper column, no longer shrink to a sliver with their title a word a line: they hang at a sensible shape and show whole, on a plain plate.</li>
<li>[design] Every title under a picture takes at most two lines, and a speaker’s name one line, so each row is as deep as the next. The full title and speaker show when the picture is opened.</li>
<li>[design] Phones keep their layout. Nothing for editors changes.</li>
</ul>
HTML),
  $text('Mon Dec 7: Audio clips on walls look like text plates', <<<'HTML'
<ul>
<li>[design] A clip with no picture no longer shows as a drawn tape reel on an exhibition wall. It hangs like the wall’s text plates: “Audio” and the year over a short gold rule, then the clip’s Summary, or the first sentences of its text, set large. The title and speaker stay under it, as under every picture.</li>
<li>[design] Opening one still plays it in the panel beside the page, with the tape deck on the stage.</li>
<li>[fix] Summaries no longer stop after a person’s initials (“A. P.”) or a title such as “Sr.”, on text plates too.</li>
<li>[staff] Editors can change what a clip’s plate says with the entry’s Summary field.</li>
</ul>
HTML),
  $text('Mon Dec 7: How long each clip runs', <<<'HTML'
<ul>
<li>[feature] Every oral history clip on an exhibition wall now shows how long it runs, such as 2:14, at the end of the line with the speaker’s name, so visitors can tell a quick listen from a long one before they press play.</li>
<li>[performance] The time comes from the clip’s transcript timings, so nothing extra loads. A clip without a timings file shows its speaker only.</li>
<li>[design] Photographs and documents don’t get an equivalent: a size or file type means little to a visitor, and the labels already line up.</li>
</ul>
HTML),
  $text('Mon Dec 7: The year beside each picture', <<<'HTML'
<ul>
<li>[feature] A photograph or document on an exhibition wall now shows its year beside its title, as a museum’s object label does: 1953, or 1941–1945 for a span. A manuscript shows the year and its pages, such as 1953 · 4 pages.</li>
<li>[staff] The year comes from the entry’s Date, the same one that places it on the exhibition’s Timeline, so adding a Date to an entry adds both. Pictures without a Date show their title alone.</li>
<li>[design] Clips keep their speaker and listening time, and people their life dates.</li>
</ul>
HTML),
  $text('Mon Dec 7: One label for every tile', <<<'HTML'
<ul>
<li>[design] Every tile on an exhibition wall now has the same label under it: the title, then one line with who at the left and when or how long at the right. A year no longer drops to the left under a two-line title, and the dates and times of a row stand in one column.</li>
<li>[design] The left side names the speaker of a clip, and a long name gives way first. The right side holds the listening time, the year, life dates, pages, reading time or plate number.</li>
<li>[design] Dated notes with no picture keep their words on the plate with its gold rule. Their title and date now sit on the label below it, like every other tile, so a row of notes and pictures lines up.</li>
</ul>
HTML),
  $text('Mon Dec 7: A band of facts under every tile', <<<'HTML'
<ul>
<li>[design] Each tile’s facts now sit in a thin band between two fine rules, straight under the picture, with the title below. Because the band is always one line tall and always in the same place, every band in a row lines up, however long the titles are.</li>
<li>[design] Speakers are shown by name alone, such as A. P. Tureaud, Jr.; their role is still in the clip’s credit when the clip is opened.</li>
<li>[design] Dated events without a picture now look like the audio and text plates beside them: the same plain surface, “Event” over the gold rule, and short ones set in the same large type.</li>
</ul>
HTML),
  $text('Mon Dec 7: The campus map, true to the ground north of Hill', <<<'HTML'
<ul>
<li>[fix] On wide screens, the campus drawing beside the Special Collections cover had a large dark patch at its top, north of Hill. Checked against satellite photos, the drawing was missing what is really there: the Ion Baton Rouge apartments, a five-story block on Alaska Street, and the small streets of the Northgate neighborhood.</li>
<li>[content] Both are drawn now. The apartment block’s outline was traced from satellite photos, because the open map data the drawing comes from has only a dot for it. No new names were added to the map.</li>
<li>[design] Parking lots have a fine dotted texture inside their dashed outlines, so they read as paved ground. Trees fill the yards and open ground left between the streets and buildings, thinning out toward the edge.</li>
</ul>
HTML),
  $text('Mon Dec 7: The campus map reaches every edge of a tall window', <<<'HTML'
<ul>
<li>[fix] In a tall or zoomed-out browser window, the campus drawing beside the Special Collections cover used to stop in straight lines: an empty strip at the top left and buildings cut off on the right. The drawing now covers a much larger part of campus, and past its far edge it fades out softly instead of stopping.</li>
<li>[performance] The drawing is built more simply where only wide screens see it, so the page has fewer parts than before even with more campus in it. Phones see the same map as before, and no new names were added.</li>
</ul>
HTML),
  $text('Mon Dec 7: The rest of the campus map filled in', <<<'HTML'
<ul>
<li>[fix] On wider screens, three more spots on the campus drawing beside the Special Collections cover were bare. The Pete Maravich Assembly Center was missing, because the map data files it as a stadium. It now stands west of Hill like the other buildings.</li>
<li>[fix] The Parade Ground east of Memorial Tower is now drawn as one lawn, the size it really is, with no trees on it, since it is open grass.</li>
<li>[design] Parking lots read more clearly: their dots are a little stronger, and their driving aisles are drawn as thin lines. No new names were added to the map.</li>
</ul>
HTML),
  $text('Mon Dec 7: Marks for sound, pictures and words', <<<'HTML'
<ul>
<li>[feature] Every label’s band now opens with a small mark for what the tile is: a gold sound wave for an oral history clip, a picture for a photograph or document, and lines of text for a note or text plate. A clip with a photo now shows it is a clip before it is opened. The wave moves once when the tile is pointed at or focused, unless reduced motion is on.</li>
<li>[design] The fact at the right of the band sits on a small chip. A filled chip says how long something takes: a clip’s listening time or a text’s reading time. A chip with only an outline says when it is from: a year, a span of years or life dates.</li>
<li>[design] The band keeps only the fine rule beneath it; the picture’s edge closes it above.</li>
<li>[design] Dated events without a picture keep the same text size however wide they hang, so they never stand taller than the pictures in their row.</li>
</ul>
HTML),
  $text('Mon Dec 7: Every carousel on the Special Collections page works the same way', <<<'HTML'
<ul>
<li>[design] Beyond the Basics, Faculty Fellows, Written at Hill and Off the Walls, Online now share one set of controls under each row: how many are in view, such as “1–4 / 33”, over a thin line that fills as you go, then the previous and next arrows. Before, each section put its arrows somewhere else.</li>
<li>[design] Beyond the Basics is now a row you scroll sideways too, like the others, instead of a tall grid. Any default Tile showcase on the site does the same; one with five cards or fewer still shows them all at once on a wide screen.</li>
<li>[feature] The Gallery and List buttons sit at the right of each section’s top line, as on Faculty Fellows. Written at Hill and Off the Walls, Online gain a List: every book with its year, author and publisher, or every exhibition with its year and summary.</li>
<li>[feature] A list longer than 12 shows its first 10 with a “Show all” button, so the page does not grow all at once; “Show fewer” folds it again. The Faculty Fellows list does the same.</li>
<li>[fix] Links such as “All publications” and “See all” now sit under the carousel. The Explore guides link in Beyond the Basics went to a page that does not exist and is removed (a content change, run on the server).</li>
<li>[design] The background pictures and the look of Faculty Fellows and Off the Walls, Online are unchanged.</li>
</ul>
HTML),
  $text('Mon Dec 7: No second line under the book shelf', <<<'HTML'
<ul>
<li>[design] The rows of books and cards on the Special Collections page no longer show a small gray scrollbar under them. The progress line under each row already shows how far along it you are, so the two said the same thing.</li>
<li>[design] The rows still scroll the same ways: swipe, trackpad, dragging with the mouse, the Tab key and the arrows.</li>
</ul>
HTML),
  $text('Mon Dec 7: What Hill Holds shows its size, and the programs say who they are for', <<<'HTML'
<ul>
<li>[design] What Hill Holds is one list again: the “Webpage” and “More” labels were the site’s own filing words, not headings for visitors.</li>
<li>[content] Each collection shows a number and what it counts (750+ recorded interviews, 250,000+ photographs, 150,000+ books over five centuries), and its note is written to fit, so nothing is cut off mid-word.</li>
<li>[design] Later the same day the section was rebuilt as a spread: one wide photo across the section with the collection’s number set large on it (250,000+ photographs), and the four collections in a row of links under it. Pointing at one, or tapping it on a phone, changes the photo, so all four can be browsed before choosing. University Archives still needs a photo, and Book Collections a wide one.</li>
<li>[content] For a few hours an asterisk on “What Hill Holds” led to a note that parts of the collections are kept in off-campus storage. It read as fine print, so it came off, and the section is now called “Yours to Explore”: a heading about what visitors can use, true wherever a box is kept. Old links to the section still land on it.</li>
<li>[feature] Time in the Archive became three columns, one each for instructors, visiting scholars and LSU undergraduates, each with a large figure that counts up as it comes into view, who can take part and when.</li>
<li>[feature] Under them a program year shows the months for class visits and the Summer Project, with its application and decision months outlined until the 2027 dates are announced, and the section ends with an Ask about a program button.</li>
<li>[staff] The figures and wording live in one file in the theme, so they can be updated without touching the pages.</li>
<li>[fix] Signed-in editors now see the same three columns as visitors; a draft page in the section’s list had switched it back to the plain list for anyone who could see drafts.</li>
<li>[feature] Yours to Explore now has the chosen collection’s photo faded behind the whole section, as Off the Walls, Online does with its exhibitions, changing as you choose another collection.</li>
<li>[fix] Its photos now fill their frame from the middle; on a short window they had been cut off from the top, so the Book Collections flamingo showed only blank paper. A tall photo, like that Audubon plate, is shown whole and centered.</li>
<li>[fix] Links to Ask us on the Special Collections page (“Ask Special Collections”) now stop with the question form’s top in view, below the breadcrumb bar.</li>
<li>[fix] In Faculty Fellows, the section’s label (“07 Faculty Fellows”) no longer fades out and back each time a year is chosen.</li>
<li>[content] Three collections in Yours to Explore get guides of their own, drafted for review: the Louisiana and Lower Mississippi Valley Collections, the Book Collections and University Archives. Each says what is in the collection, how to find something in it, and how to see it at Hill or get a copy; University Archives’ also tells campus offices how to transfer records. Once they are published they take the collection pages’ place in the section, with the same photos and figures. The exhibition pages of highlights stay, and each guide ends with a link to its own. Oral History keeps its own home page.</li>
<li>[design] Links and motion in both sections now match the rest of the page. In Time in the Archive each program ends with its link as a full-width row with a thin line over it; pointing at it draws a gold line across. The first program is titled Class Visits here, and the Who and When lines are shorter, so the three titles, figures and links line up across the columns. The program year’s bars grow in from January when they come into view. In Yours to Explore the photo’s number counts up the first time it is seen, the row of collections under it shows names only, each with an arrow, and Oral History is listed by its full name, the T. Harry Williams Center for Oral History. Old links to each row and column still land on it.</li>
<li>[content] Teaching with Special Collections, Research Grants and the Summer Project are being rebuilt as guides, as the Faculty Fellowship was: each with its figures, a step-by-step of how it works, who can apply and how. They start unpublished; once each is published, its old page and the link in Time in the Archive both lead to it.</li>
</ul>
HTML),
  $text('Mon Dec 7: The Special Collections page in a new order', <<<'HTML'
<ul>
<li>[design] After the visit sections, the page now runs: the collections, then the exhibitions that show them, then the teaching and research programs, the Faculty Fellows they fund, the books written at Hill, and the guides last.</li>
<li>[design] The guides (how to use Special Collections, parking, the glossary, donating, newspapers) had sat in the middle of the page, between the collections and the exhibitions. They are reference, so they close the page.</li>
<li>[design] The section numbers follow the new order on their own.</li>
</ul>
HTML),
  $text('Mon Dec 7: Plan your visit folds into the map', <<<'HTML'
<ul>
<li>[design] On the Special Collections page, hours and directions are no longer a section of their own. They are one row under the floor map: whether Hill is open now, a This week button, Directions and Parking &amp; travel.</li>
<li>[design] This week opens a drawer with the week’s hours, a link to all library hours and the Google map, which still loads only when asked.</li>
<li>[design] Readers kept scrolling past the old section, which repeated the hours already shown at the top of the page. The row takes about a tenth of the room, and the sections after it are numbered one lower.</li>
<li>[design] The hours link at the top of the page and the Find us card still land on the hours, and open the drawer on the way.</li>
</ul>
HTML),
  $text('Mon Dec 7: The exhibitions bands come in as you scroll', <<<'HTML'
<ul>
<li>[design] Off the Walls, Online and Faculty Fellows were the only sections on the Special Collections page that did not move as they came into view. Now each is hung once, like a wall in a gallery: the faded picture behind it comes up, the canvases slide along the rail and turn into place one after another, then the title, the text, the facts, the button and the arrows follow.</li>
<li>[design] Faculty Fellows also brings in its row of years one by one, and each colored plate slides in and fills from the bottom up before its writing appears; its top edge and the Current cohort tab follow once it is full, so nothing floats above an empty plate, and its shadow on the wall deepens as it fills rather than appearing at the end. Choosing another year plays a quicker version.</li>
<li>[design] The picture behind each band slowly settles as you scroll past it, in browsers that can tie motion to scrolling; in the others it settles once as the band comes in.</li>
<li>[design] A thin line now sits over the facts (year, clips and so on) in every exhibitions band.</li>
<li>[accessibility] Clicking, tabbing or pressing a key in a band shows everything at once. With Reduce motion on, in the browser or the site’s Settings, nothing moves.</li>
</ul>
HTML),
  $text('Mon Dec 7: Click outside an exhibition item to close it', <<<'HTML'
<ul>
<li>[feature] On a large screen, an exhibition item opens in a frame over the blurred page. Clicking the blurred area around the frame now closes it, as Close and the Esc key do.</li>
<li>[fix] Selecting text in the item and letting go outside the frame does not close it.</li>
</ul>
HTML),
  $text('Mon Dec 7: Faculty Fellows in the program year', <<<'HTML'
<ul>
<li>[content] The program year in Time in the Archive now has a Faculty Fellows row: applications in May, decisions in June, orientation in August, and the fall meetings from September to December. Like the Summer Project, its dates are outlined until the 2027 dates are announced.</li>
<li>[content] The months come from the fellowship page’s own history: applications were due May 15 in 2025 and May 14 in 2026, applicants were told by July, and orientation has been four days in mid-August.</li>
<li>[accessibility] Screen readers hear the row as one sentence, as with the other programs.</li>
</ul>
HTML),
  $text('Mon Dec 7: Research Grants in the program year', <<<'HTML'
<ul>
<li>[content] The program year also has a Research Grants row, above Faculty Fellows: applications in May, awards in June, and the grant year from July. Its dates are outlined until the 2027 dates are announced.</li>
<li>[content] From the grants page’s own history: the cycle opens in March, applications were due May 1 in 2025 (extended to May 15) and in 2026, awards were announced June 9, 2025, and the research runs July 1 to the following June 30.</li>
</ul>
HTML),
  $text('Mon Dec 7: Faculty Fellows, dates and wording', <<<'HTML'
<ul>
<li>[content] The program’s card in the Faculty Fellows section now says when applications are due as well as when they open: Opens Spring 2027, Due Mid-May.</li>
<li>[content] Its introduction adds the $2,500 stipend and how the year goes (orientation in August, meetings through the fall, then the course), and names librarians beside archivists and curators, as the guide does.</li>
<li>[content] The five 2026–27 fellows each show their project, from the June all-staff notes, in place of “Project summary coming at the end of the fellowship year.” Who each works with is still to be filled in.</li>
<li>[content] On the Faculty Fellowship guide, the first step is now Apply by mid-May, with decisions by July, How to apply says applications close in mid-May, and an editor’s note that was showing on the page under “Can two of us apply together?” is gone.</li>
</ul>
HTML),
  $text('Mon Dec 7: Written at Hill without the fade', <<<'HTML'
<ul>
<li>[fix] The book shelf in Written at Hill no longer fades out at its ends. Once Next moved the shelf, the fade covered part of the first book’s title, author and publisher. The books are now simply cut off at the shelf’s edge, as rows of cards are.</li>
</ul>
HTML),
  $text('Mon Dec 7: All publications moves into the introduction', <<<'HTML'
<ul>
<li>[design] In Written at Hill, the All publications link is now the last words of the introduction under the heading, underlined with an arrow after it, instead of a separate line under the shelf.</li>
</ul>
HTML),
  $text('Mon Dec 7: The program year shows what runs into the next year', <<<'HTML'
<ul>
<li>[design] In the program year, the Research Grants and Faculty Fellows bars now end in an arrowhead at December, as both carry on into the next year: a grant runs from July to the following June, and each fellow teaches the course in the spring or fall after the fellowship’s fall meetings.</li>
</ul>
HTML),
  $text('Mon Dec 7: A proposal for class requests', <<<'HTML'
<ul>
<li>[content] A new guide, Class Requests: A Proposal, sets out how Special Collections class requests could move onto the website: one request form, a record for each class that the instruction team can assign and follow, and a calendar the team controls. It starts unpublished, for the team to discuss.</li>
</ul>
HTML),
  $text('Mon Dec 7: The program year starts with last year’s grants and fellows', <<<'HTML'
<ul>
<li>[design] Research Grants and Faculty Fellows now have bars from January to April too, each with a notch at its start to show it carries on from the year before: last year’s grants run until the end of June, and last year’s fellows teach their courses in the spring. With the arrowheads at December, each row reads as one year running into the next.</li>
</ul>
HTML),
  $text('Mon Dec 7: The RPOE timeline becomes the exhibition’s map', <<<'HTML'
<ul>
<li>[feature] The Relentless Pursuit of “Equal” timeline is now the exhibition’s map: a band of time under the cover with every dated entry, and below it one entry at a time with a link that opens it in its gallery.</li>
<li>[feature] One row of controls under the band: Previous and Next, All years to see the whole span again, Zoom out and Zoom in, and Options (show the galleries as one line or one each, turn galleries on and off, jump to a decade, fold the empty decades, read it as a list).</li>
<li>[feature] A slim overview under the band shows the whole span; drag its window to move, or its edges to zoom.</li>
<li>[design] Bigger targets for every square and label, and the year stays at the left edge when zoomed in.</li>
<li>[fix] Buttons and the drawing no longer get highlighted by accident when clicking or dragging; the text of an entry can still be selected.</li>
<li>[feature] Further down, a slim bar under the breadcrumbs shows where the wall you are reading sits in time. Click a square to open that entry, or Timeline to go back up to the map.</li>
<li>[feature] The Nation gallery can fold into the map as its background: a new Display choice, Timeline context, takes a gallery off the page and draws its dates as a quiet lane behind the others.</li>
</ul>
HTML),
  $text('Tue Dec 8: The timeline’s entry looks like the exhibitions carousel', <<<'HTML'
<ul>
<li>[design] The entry shown under the RPOE timeline is now laid out like the exhibitions carousel on the Oral History and Special Collections pages: its picture faded behind it, the words at the left and the picture at the right, and the arrows, the next entry’s title and the progress line underneath.</li>
<li>[feature] A slab at the bottom right, where the carousel has Enter the exhibition, opens the entry in its gallery, with an expand icon. Clicking the picture opens it too.</li>
<li>[design] Each entry carries the same label as its tile on the wall: the sound wave for a clip, with the speaker and listening time, or the picture or text mark, plus the date.</li>
<li>[design] The previous and next arrows moved down beside the entry; the row under the timeline keeps All years, Zoom and Options.</li>
<li>[design] The numbered gallery links under the timeline are gone.</li>
<li>[design] The entry now sits in the same column as the gallery walls below it, while the timeline keeps the full width; the entry’s faded picture spreads behind the whole timeline, out to the edges of the page.</li>
<li>[design] The slim timeline bar that appears further down lines up with the header: its label starts under the LSU Libraries logo and its Timeline button ends under the header’s last icon.</li>
<li>[design] The years shown and the timeline’s controls (All years, Zoom, Options) moved into one row above the timeline, so the entry sits right under it.</li>
<li>[fix] Tall pictures in the entry now fit their space instead of being cut off.</li>
<li>[design] The entry’s photo floats on the faded background at its own shape, without the gray bars beside it.</li>
<li>[fix] Opening an entry from the timeline no longer scrolls the page down to its gallery: it opens over the timeline, and closing it brings you back to the timeline where you were.</li>
<li>[content] Pictures scanned with black bars around them, such as the City Park pool group, are cropped to the picture itself; the uncropped originals are kept on the server.</li>
</ul>
HTML),
  $text('Tue Dec 8: Whole yearbook pages, full screen and a calendar for events', <<<'HTML'
<ul>
<li>[content] Three RPOE photos (Kerry Pourciau, Harambe and Alpha Kappa Alpha) now show their whole page from the 1973 <em>Gumbo</em>, LSU’s yearbook, scanned large. The photo stays bright and the rest of the page is faded until you zoom in; on the wall, the tile still shows just the photo.</li>
<li>[content] Their captions credit the yearbook, link to it, and for Harambe and Alpha Kappa Alpha name everyone the yearbook names.</li>
<li>[staff] Any exhibition picture can now do this: an Image’s new “Focus on part of the image” field takes the part to keep bright.</li>
<li>[design] Zooming in fills the whole picture area of the object view, out to its edges and under the buttons, instead of stopping at the picture’s own box.</li>
<li>[feature] A new button beside Zoom shows the picture full screen, at its largest size. The arrow keys still step through the gallery; Esc or the button comes back.</li>
<li>[design] While a transcript plays, the phrase being spoken is a lighter shade than the ones already read.</li>
<li>[design] Event tiles on the walls (a date with no picture or clip) are marked with a small calendar instead of the text lines.</li>
<li>[fix] A clip that opens in the side panel now plays like the others: its player scrolls away with the transcript, and a slim player with Play, the time and the title stays at the foot of the panel.</li>
<li>[fix] A long caption under a picture, such as Harambe’s list of 31 names, no longer runs over the photo: it shows three lines and Show more, and opening it makes the photo smaller so the whole caption fits. The caption is hidden while the photo is zoomed or full screen.</li>
<li>[content] Maxine Crump’s RPOE portrait now shows its whole page from the 1965 <em>Gumbo</em> (page 418, the Junior Division), with her portrait kept bright and the caption crediting and linking the yearbook.</li>
<li>[content] “SU Students Killed” adds <em>The Daily Reveille</em>’s front page for November 17, 1972, from the Louisiana Digital Library, beside the <em>Morning Advocate</em>’s.</li>
<li>[content] Whole pages for the four <em>Morning Advocate</em> clippings are ready and wait for the paper’s permission. The other clippings come from the afternoon <em>State-Times</em>, which the library’s newspaper database doesn’t have for those days, so they stay as they are.</li>
</ul>
HTML),
  $text('Tue Dec 8: A walkthrough for exhibition editors', <<<'HTML'
<ul>
<li>[staff] A new guide, Editing Exhibitions: A Walkthrough, takes new content editors through an online exhibition: how it is put together, creating one, the title page, galleries and what goes in them, the Exhibitions page, accessibility, and what to check before publishing. Screenshots of the editing form, with the parts to look at numbered and outlined, sit beside the steps; select one to see it full screen.</li>
<li>[staff] The exhibition editing form now starts with Mode, Title and Intro, and the title page fields (label, subtitle, title style, title image, key facts, credit line, year and the rest) sit together in one Title page group instead of being spread down the form. The group appears only when Mode is Exhibition, so other kinds of page no longer show those fields. Inside it, the five fields of the title image’s label sit in their own Cover label group, closed until you open it.</li>
<li>[staff] The help under each field on that form was rewritten. Mode now explains all of its choices, the two pictures have clear names (Title image for the title page, Card picture for cards and lists), and notes like “Exhibition pages only” are gone, since the form now shows each kind of page only its own fields.</li>
<li>[staff] The form is much shorter to get through. The Title page group starts closed and the Sections come right after it, so an exhibition’s sections are on the first screen instead of six screens down. Everything else sits in closed groups below the Sections, and each kind of page sees only its own: Physical exhibition and Exhibitions page for exhibitions, Guide for guides, Location for page and landing pages, Images for all. Category and Authorized editors moved to the right-hand column.</li>
<li>[staff] The same for the sections inside landing pages and guides. Opening a section now shows what you edit most (the heading, the cards, the tabs, the text) and folds its settings into closed groups such as Intro and link, Quick guide and Section options. On Special Collections the hero section went from about four screens to one, and News and events to a few lines. The help under these fields was rewritten too, and covers the guides’ newer blocks.</li>
</ul>
HTML),
  $text('Tue Dec 8: Shorter phrases in the oral history read-along', <<<'HTML'
<ul>
<li>[design] As a clip plays, its transcript lights up a phrase at a time. A phrase used to be a whole sentence, up to 26 words, so a long one stayed lit for ten seconds or more and the light no longer showed where the speaker was. Phrases now run about 8 words, 12 at most in almost every case.</li>
<li>[design] Phrases break where a reader would pause: at a comma, a dash or a trailing-off “. . .”, or before a word like “and,” “but” or “because.” They never break inside a [bracketed note] or right after a word like “the” or “would.”</li>
<li>[accessibility] Every clip in the twelve oral history exhibitions with audio was timed again against its recording, word by word, so each shorter phrase lights up as it is spoken.</li>
<li>[fix] 31 transcripts that were corrected after their timing was made (a word or two each, across eight exhibitions) now light up their corrected words too.</li>
<li>[performance] Browsers that kept the old timing pick up the new one at once.</li>
</ul>
HTML),
  $text('Tue Dec 8: The read-along keeps up with slow speakers', <<<'HTML'
<ul>
<li>[design] Some narrators take their time: a 12-word sentence could still stay lit for ten seconds. Any phrase that takes more than five seconds to say is now split where the speaker pauses, so the light moves on when they do.</li>
<li>[design] Fewer than 1 phrase in 150 now stays lit longer than eight seconds, down from about 1 in 7 this morning.</li>
<li>[staff] How the captions are made, and how to do the same for the What Endures podcast and the Mossville full interviews, is written up for whoever does it next.</li>
</ul>
HTML),
  $text('Tue Dec 8: Shorter phrases in the What Endures podcast', <<<'HTML'
<ul>
<li>[design] The podcast’s transcript lights up a phrase at a time too. Every episode now gets the same shorter phrases as the exhibitions: about 8 words, 12 at most in almost every case, split again where a slow speaker pauses.</li>
<li>[accessibility] Each was timed again against its recording, word by word. The words themselves didn’t change, so every correction made to the captions is kept.</li>
<li>[fix] Phrases lit for more than eight seconds went from about 1 in 30 to 1 in 250. A handful of quoted passages whose written words differ from the recording are still out of step and will be fixed by ear.</li>
</ul>
HTML),
  $text('Tue Dec 8: Faster first visits after an update', <<<'HTML'
<ul>
<li>[performance] After every site update, the first visit to the Special Collections and Oral History home pages took 7 to 9 seconds while the server rebuilt them. Most of that time went to one thing: the exhibitions carousel (Off the Walls, Online; Showcase) counting each exhibition’s clips, pictures and reading time, which looked up every block of every exhibition one at a time, some 15,000 lookups.</li>
<li>[performance] It now looks them up in a few large batches, for all the exhibitions in the carousel at once, so the counts come out the same in a fraction of the time. The same goes for the Exhibitions page and the cards at the end of each exhibition.</li>
<li>[performance] The last big delay was Drupal checking each of those blocks against its cache one at a time, some 2,700 checks; they are now done in one go.</li>
<li>[performance] The counts are now kept between site updates, so they are only redone for an exhibition after it is edited. The first visit to Special Collections after an update went from about 9 seconds this morning to under 3.</li>
<li>[staff] A new performance testing page in the theme’s notes records how to time pages, what the cache headers mean, and the measurements so far, and a new script times a page’s first build section by section on the server.</li>
</ul>
HTML),
  $text('Tue Dec 8: Changes by week', <<<'HTML'
<ul>
<li>[feature] This guide has a new section, Changes by week: a bar for each week, split by the kind of work done (new features, design, fixes, speed, accessibility, content, and staff tools and records). A switch shows each week’s count or its share, pointing at a week gives its numbers, and the whole table opens under the chart.</li>
<li>[feature] Status at a glance adds Kinds of work: a ring showing each kind’s share of the changes, for all weeks or any one week chosen from a list. The legend gives each kind’s count and share, and the ring redraws itself when another week is chosen.</li>
<li>[staff] Every change listed in Day by day, 746 so far, is now marked with its kind of work, and the counts are made each time this guide is rebuilt, so the chart keeps up with the log.</li>
</ul>
HTML),
  $text('Wed Dec 9: Newsletter Statistics', <<<'HTML'
<ul>
<li>[staff] A new staff page, Newsletter Statistics, shows how the library’s email newsletters do: for the last 12 months, the issues sent, the emails delivered, the click and open rates and the people who unsubscribed; then each recent issue on its own, the links readers clicked in the latest one, and how many people are on each mailing list.</li>
<li>[staff] The figures come from Constant Contact each night, the same way the Website Analytics page’s come from Google. Only totals are read and kept, never a subscriber’s name or address, and the page stays unpublished, for signed-in staff.</li>
<li>[staff] Click rate leads, as the surest sign an issue was read. Open rates are shown but run high, because some email apps open messages on their own.</li>
</ul>
HTML),
  $text('Wed Dec 9: Instagram Statistics', <<<'HTML'
<ul>
<li>[staff] A new staff page, Instagram Statistics, shows how the library’s Instagram account does month by month: reach, views, interactions, profile visits, link clicks and new followers, back to December 2024, as far as Meta keeps them.</li>
<li>[feature] A switch groups the figures by month, quarter or year, and another picks which one the chart shows. Each bar picks its period: the period’s six figures show large, with the change since the one before, and its five most viewed posts are listed with their links. The table under the chart has every figure and sorts by any column.</li>
<li>[accessibility] The bars are one stop for the keyboard, with the arrow keys moving between periods, and each says its figure to screen readers. A period a figure only partly covers is hatched and marked in the table, not only colored.</li>
<li>[staff] Two years of history came from Meta Business Suite’s exports and are loaded with a script; a nightly pull from Meta can add each new day the same way.</li>
<li>[staff] The style guide’s Charts plate shows the report from six made-up months.</li>
<li>[design] On Instagram Statistics, each change since the period before is now colored, green going up and rose going down, with an arrow, so a good month stands out at a glance. The colors read clearly on every reading color, light and dark.</li>
<li>[design] The period’s figures count up from zero when the page opens and roll to the new numbers when another period is picked, and the bars grow from the baseline the first time the chart is seen. Screen readers hear each figure whole, and none of it moves with motion reduced.</li>
<li>[design] Each figure’s change now compares it with the same month a year before (a quarter with the same quarter, a year with the year before), which leaves out the swing of the school year: September’s reach reads “+46% vs. Sep 2025”. Where Meta kept nothing a year before, it says so.</li>
<li>[design] The chart says its bars can be picked, a faint column lights behind the bar under the pointer, and each year is named under the months from a hairline at its first bar, so the years no longer run into each other.</li>
<li>[staff] Instagram Statistics now keeps itself current: each night the site reads the last week of figures and the recent posts’ counts from Meta, through a read-only app on the library’s business account, and adds them to the page. Meta only keeps two years, and new followers for 30 days, so the nightly read is what keeps the history growing.</li>
<li>[design] Instagram Statistics opens on its figures: the introduction moved down into About these figures, the period shown and the Month / Quarter / Year switch share the report’s first line, and the chart’s title and figure switch share a row, so the six figures and most of the chart are on screen as the page opens.</li>
<li>[design] Instagram Statistics draws its bars in the page’s own accent, softened, with the picked month in the whole accent, so the chart takes the reader’s chosen colors, gold on the default dark page and plum on Cream, instead of a blue of its own.</li>
<li>[fix] The picked month’s bar keeps its width: its figure, set in bold, had widened the bar into the next one.</li>
<li>[fix] The first nightly read counted two days as one and dated new followers a day early; both now match Business Suite’s history exactly. Link clicks stay with Business Suite’s exports, because Meta’s API counts them differently and would have shown a jump that never happened.</li>
<li>[fix] The nightly read asks Meta for the current version of its API, v27.0, so it won’t stop working when Meta retires the older one it used to ask for.</li>
<li>[design] The most viewed posts on Instagram Statistics show each post’s picture beside its words, a small square that links to the post like its caption does. A post whose picture hasn’t been saved yet keeps a quiet empty square, and the list has no pictures at all until the first are saved.</li>
<li>[design] Instagram Statistics keeps its controls in reach: once the period and Month / Quarter / Year scroll away, a slim bar under the site header carries them, with arrows for the period before and after and the chart’s figure, so the table and the most viewed posts can be changed without scrolling back up. It leaves with the report.</li>
<li>[design] The table on Instagram Statistics washes every other row faintly so a line is easy to follow across, and the picked period’s row has room inside its highlight and a short stroke of the page’s accent at its start, like its bar in the chart.</li>
<li>[design] On a wide screen, Instagram Statistics keeps its chart beside the table: turned on its side, a bar a month, newest at the top like the table, pinned as the table scrolls by, with the picked month in the accent and its figure under it. A click on a bar picks that month.</li>
<li>[feature] A guide can drop its table of contents: “Hide the table of contents” in the Guide group of the edit form, for a guide read as one report or tool. Instagram Statistics and the MODS crosswalk use it, giving their reports the whole width.</li>
<li>[design] Guides with their table of contents hidden line up with the footer on wide screens instead of hugging the window’s edge, and Instagram Statistics takes a wide section, so its report has room for the chart beside the table.</li>
<li>[design] A row of the Instagram Statistics table now picks its month, as a bar does: a click anywhere on it, or Tab to its name and Enter, and the figures, the chart and the most viewed posts all follow.</li>
<li>[content] About these figures on Instagram Statistics opens straight on what each figure counts: the paragraph restating what the page shows and how to use its controls is gone.</li>
<li>[design] The Instagram Statistics report runs the full width of the page, so it ends where the rule under the title and the footer do instead of stopping short of them.</li>
<li>[design] The Instagram Statistics table tints the column of the figure the chart shows, and follows it when another figure is picked, so the chart and its numbers read together. The picked month’s name in the table now matches its label beside the chart.</li>
<li>[staff] The nightly read also saves a small square picture of each post, cropped from the middle, for the most viewed posts on Instagram Statistics: the newest posts first, then up to 60 older ones a night until every post has one. Only the picture is kept, at 160 pixels, never Meta’s link to it, which expires.</li>
<li>[design] In the Yours to Explore cabinet, every part of a chart explains itself: point at it, or Tab to it, and a small panel gives its name, its count and what it is (Esc closes it). The photos open with their source and links to their records, as pictures in an exhibition do. Each drawer ends with a search of that collection beside its guide, in smaller buttons, and an open drawer keeps its name pinned at the top while you scroll through it. Its photo behind the section is now as clear as on the exhibition carousels.</li>
<li>[design] Yours to Explore on Special Collections is now a cabinet: each of the four collections is a drawer with a strip of its photos and its main figure. Opening one shows its pictures, four figures, a chart and what is inside, with a link to its guide at the bottom right, as on the exhibition carousels. Its lead photo fades in behind the whole section while it is open. Every photo opens in the exhibitions’ picture viewer. On phones the section is a short list of links to each collection’s page.</li>
<li>[fix] Scrolling from a picture to a text page in an exhibition’s viewer no longer shows a sideways scrollbar for a moment: the layout switches at once while the page changes.</li>
<li>[fix] Zooming into a picture in an exhibition’s viewer fills the whole picture area again, up to its edges and under the zoom buttons, instead of stopping inside a margin; zooming back out, the picture shrinks smoothly before the margin returns.</li>
</ul>
HTML),
  $text('Wed Dec 9: Where to find each exhibition item', <<<'HTML'
<ul>
<li>[design] In the exhibitions, the links saying where an item can be seen (its Louisiana Digital Library record, its catalog record or its finding aid) now show only when the picture is opened full screen, in the View line under its source, so the captions on the page read as plain labels. Without JavaScript they show in the caption as before.</li>
<li>[staff] A review of every item in the 24 digital exhibitions has begun, about 1,280 pictures and 300 interview clips, to give each one a link to where it can be seen or asked for. The rules for which link to use and how to word it are written down first, and a script adds the links exhibition by exhibition once they have been checked.</li>
<li>[fix] A picture in an image group, such as one page of a letter, now shows the group’s caption when it is opened full screen, with where the item can be found. Before, it opened with no caption at all.</li>
<li>[staff] The review found links for about 500 items across 20 of the 24 exhibitions: 532 links to the Louisiana Digital Library, the catalog and finding aids. The rest are loans, project photographs or interviews not yet in the Digital Library, and are listed for a person to look at.</li>
<li>[staff] The exhibition guides list where each item can be found, exhibition by exhibition, with the uncertain matches first for curators to decide.</li>
<li>[feature] Each interview clip in the exhibitions can link to the whole interview, at the end of the line naming the speaker and the date: its Louisiana Digital Library record, then its catalog record or finding aid. Editors add them in a new field, “Where to hear the whole interview”, right under the speaker’s line.</li>
</ul>
HTML),
  $text('Wed Dec 9: Every exhibition at a glance', <<<'HTML'
<ul>
<li>[feature] The exhibitions carousels (Oral History’s Showcase, Off the Walls, Online, the Exhibitions page and the band at the end of each exhibition) show every exhibition at once as small squares beside the picture, so one already in mind is a click away instead of a dozen presses of Next. The one shown is in full color with a short line under it; a click shows another at once.</li>
<li>[design] Only the shown exhibition’s picture is on screen now, with no others trailing beside it, and its title opens it, as Enter the exhibition does. The squares only brighten, never grow or slide, and each picture is cropped on its focal point, so a face stays in view.</li>
<li>[feature] When there are more squares than fit beside the picture, the last one reads “+N, Show all” and opens the rest there. On phones the squares sit under the picture in two rows of seven.</li>
<li>[design] Faculty Fellows gets the same squares, each showing its course code on the cohort’s color until the fellows have pictures.</li>
<li>[design] The squares became a list of names, since an exhibition is remembered by its name more than its cover: beside the picture, every exhibition numbered with its title and year, like a gallery’s room list, the one shown marked by its number in gold and a short gold stroke. The rows share the picture’s height, so the list starts and ends with it.</li>
<li>[feature] When there are more than fit beside the picture, the last row is Show all, which opens the rest below it while the picture keeps its size; on phones the list sits under the picture, six and Show all. The list never scrolls on its own.</li>
<li>[design] In Faculty Fellows each row is a fellow’s name with the course code in place of the year.</li>
<li>[design] Every name in the list now reads whole, on two lines when it needs them, with its year after it as a small tag in a hairline box, so it reads as a label rather than part of the title. The list sits closer to the picture and ends with it, Show all taking the last row when the names need more room. Where the column is narrow, each name keeps to one line.</li>
<li>[design] The exhibitions bands no longer have a Gallery / List switch: the list beside the picture names every exhibition. The section’s See all link is back on its top line.</li>
<li>[fix] The faded picture behind an exhibitions band is now cropped on the cover’s focal point, as the picture in front is, so a face set as the focus stays in view.</li>
<li>[design] The line under each exhibition’s title, its subtitle, now takes the page’s accent color, the title’s gold on the dark page, so the two read as one heading.</li>
<li>[design] In Faculty Fellows the course leads, since the program exists to build new courses: under each fellow’s name, in the accent color, its code and title (“ARCH 5000 · Design Studio”), with the department moved to the small line above the name.</li>
<li>[design] Pointing at an exhibition’s title no longer draws a line under it: the thin arrow from Enter the exhibition fades in after the last word instead, quieter, and it says where the link goes.</li>
<li>[design] In Faculty Fellows the Current cohort label is now a ribbon wrapped round the canvas’s edge, its fold tucked behind, and every fellow of the current cohort wears it, not only the first.</li>
<li>[design] An exhibition’s subtitle is now half the size of its title, set just under it, so the two read as one heading rather than a title and a caption.</li>
<li>[design] The subtitle is now part of the title’s link: clicking or pointing at either opens the exhibition, and the arrow shows after the title.</li>
<li>[fix] A thin gold line beside the second name in a band’s list, a sliver of the next canvas peeking past the picture, is gone.</li>
<li>[design] The exhibitions bands no longer push their text up as they scroll into view: the words are there from the start, and only the pictures come in. This also ends the stray line that showed beside the second name in the list while it rose.</li>
</ul>
HTML),
  $text('Thu Dec 10: Smoother drawers in Yours to Explore', <<<'HTML'
<ul>
<li>[performance] Opening another drawer in Yours to Explore is smooth again. Pinning a drawer’s name made the browser restyle the whole page twice on every switch; now only the name and the section rail change, a quarter of the work.</li>
</ul>
HTML),
  $text('Thu Dec 10: The pinned name darkens only at the top', <<<'HTML'
<ul>
<li>[design] In Yours to Explore, an open drawer’s name no longer sits on a dark band while it is still in its place. The band fades in only when the name reaches the top of the page and stays there as you scroll through the drawer, and fades away when it lets go.</li>
</ul>
HTML),
  $text('Thu Dec 10: Charts that move in Yours to Explore', <<<'HTML'
<ul>
<li>[design] Three of the Yours to Explore charts now move when their drawer opens. University Archives’ years play out as a timeline: a gold line sweeps from 1830 to today as each record group’s bar grows, under a line showing how many groups were keeping records each year; afterward, moving across the chart names any year and lights the groups at work then. Oral History shows one dot for every interview, filling in series by series. Book Collections stands its named collections on a shelf as book spines, each as wide as its share. Every part still explains itself on hover or Tab, and with reduced motion the charts appear finished.</li>
</ul>
HTML),
  $text('Thu Dec 10: The pinned collection name on Special Collections', <<<'HTML'
<ul>
<li>[design] In the Yours to Explore cabinet, the open drawer’s pinned name now has the same dark glass as the breadcrumb bar above it, and the page’s section rail on the left moves down to start under it while it is pinned, then slides back.</li>
</ul>
HTML),
  $text('Thu Dec 10: Yours to Explore as a filmstrip', <<<'HTML'
<ul>
<li>[design] Each closed drawer in Yours to Explore now runs a long, darkened filmstrip of its collection’s photos behind its name, which brightens and drifts a little when you point at it. Opening the drawer fades the strip and drops the same photos into the drawer in full, at their own shapes, in a row you can scroll sideways or step through with Previous and Next.</li>
<li>[design] Inside an open drawer the collection’s description now reads large, with its four figures in a row beneath it.</li>
<li>[design] The Louisiana and Lower Mississippi Valley Collections chart stands up as a column, a fine line running from each part to its row, where the count, the share and what it is are written out.</li>
<li>[design] Book Collections’ chart shows Laughlin and the Rare Book Collection in a tall strip, then pulls the smaller collections out into a strip of their own, so none is a sliver.</li>
<li>[fix] The closed drawers’ filmstrips stop at the edge of their rows instead of running on to the side of the screen, and the collections with fewer photos repeat them so their strips still fill the row.</li>
<li>[design] The closed drawers’ filmstrips run edge to edge with no gaps between photos, and the plus sign now sits a little in from the end of each row instead of against its edge.</li>
<li>[design] The photos in an open drawer are smaller, so more of them show at once.</li>
<li>[design] Pointing at a closed drawer now draws its filmstrip slowly a little closer, instead of sliding it to the side; with reduced motion it only brightens.</li>
<li>[content] Every link inside the Yours to Explore drawers now stays on the new site: each photo’s link searches the Special Collections for the collection it comes from (the Mugnier scenes, the Fonville Winans Collection, the Gumbo and so on), in place of links out to the Louisiana Digital Library, the Scholarly Repository and a PDF finding aid.</li>
<li>[content] The Louisiana and Lower Mississippi Valley Collections drawer’s search button now reads “Search the records” instead of “Search the finding aids”.</li>
<li>[fix] An open drawer’s four figures end on a single line instead of a double line with an empty strip between.</li>
<li>[design] An open drawer no longer repeats its photos in a strip at the top: it opens straight onto its headline and figures, just under the drawer’s name. The photos stay as the darkened strip behind each closed drawer.</li>
<li>[content] Oral History’s Remembered and recorded chart now shows the years four more series remember: Baton Rouge Blues (1960 to 1997), Baton Rouge History and Culture (1940 to 1989), Brusly Centennial (1940 to 1979) and Perique Tobacco (1918 to 2000), taken from their interviews’ focus dates and, for Perique, the transcripts themselves. United Houma Nation is still dated only by when it was recorded.</li>
<li>[content] The Oral History drawer’s fourth figure is now 1870, the earliest year its interviews remember (centenarians recorded from 1969 to 1974 recalling slavery and the Spanish-American War), in place of “Online”. The figure 36 is now labeled “series of interviews, each on one subject” instead of the lone word “series”.</li>
<li>[feature] Each Yours to Explore drawer now offers its page (the Williams Center, or the collection’s guide) right under its figures, not only at the foot.</li>
<li>[design] Oral History’s Remembered and recorded chart no longer shades rows as you point at it, which was too busy; the series that reach the pointed year still stand out by their brighter names and lines.</li>
<li>[fix] Browsing Oral History’s Remembered and recorded chart no longer flickers: moving onto a series name keeps the year you were pointing at, and each series stays highlighted for its whole span, including the wait and the gaps between recordings.</li>
<li>[design] Pointing at a year on Oral History’s Remembered and recorded chart now highlights each series that reaches it as a whole shaded row, and the others fade back, so it’s easy to see which ones it is.</li>
<li>[design] Oral History’s Remembered and recorded chart goes back to solid lines for the years remembered and a dashed line for the wait, which are easier to read than the fading ones, and pointing along the chart no longer makes the list blink: the series fade in and out as the year changes.</li>
<li>[design] Oral History’s Remembered and recorded chart now marks 1991, the year the Williams Center was founded, with a dashed line down the chart, so you can see which recordings came before the Center and which it made.</li>
<li>[design] Oral History’s Remembered and recorded chart is livelier: each series’ remembered years fade in from the earliest, a shape over the rows shows how many series remember each year and how many were recorded in it, and opening the drawer sweeps a gold line from 1870 to 2020 that draws the rows as it passes. Names now sit right beside their lines, and every other row is faintly shaded so it’s easy to follow a series across.</li>
<li>[feature] Oral History’s Remembered and recorded chart keeps its years in view: they run along the top and stay under the breadcrumb bar as you scroll the series, and pointing at the chart shows the exact year with a line down the rows, lighting the series that reach it. Each series name now opens its interviews in Combined Search.</li>
<li>[content] A drawer no longer repeats itself: what its figures now describe left its Inside list, and what remains is headed Also inside, lined up under the figures. The words under each figure now stand out as what is being counted.</li>
<li>[content] Each drawer figure now has a sentence of context under it, as Time in the Archive’s programs do: whose papers, which studios, which books. The sentences come from what each drawer already said.</li>
<li>[design] The drawers’ figures now look and move like Time in the Archive’s: bright, light numbers over small gray labels, counting up once you see them.</li>
<li>[fix] Opening a drawer below an open one now really lands on the new drawer’s name: the drawer above used to keep folding away after the page had moved, carrying the new drawer up past the top of the screen.</li>
<li>[design] An open drawer now reads like a smaller copy of its section: the gold name is set like Yours to Explore’s heading, a size smaller, and the sentence under it matches the section’s introduction.</li>
<li>[design] An open drawer reads in clear steps: its gold name is the one large line, the figures come a size down, and the sentence about the collection is now a smaller, softer introduction set close under the name, with more room before the figures. The minus now sits beside the name’s first line.</li>
<li>[design] An open drawer’s name grows larger than the headline under it, so it reads as the heading of the drawer, and the figure beside it fades away, since the drawer repeats it large just below.</li>
<li>[design] The online exhibitions’ carousels no longer have a See all link on the line above them: the list of every exhibition is already built into the carousel.</li>
<li>[fix] Opening a drawer while another one above it was open used to drop you near the new drawer’s end, as the one above folded away. Now the new drawer’s name lands just under the breadcrumb, with its headline and figures in view.</li>
<li>[design] An open drawer no longer pins a second, blurred bar under the breadcrumb. Once its name scrolls away, the page’s own breadcrumb carries it: the drawer’s name as the last step (choose it to go back to the drawer’s start), Close drawer at the right end, and a thin gold line along the bar for how far through the drawer you are.</li>
<li>[design] An open drawer’s large figures count up from zero as it opens, and lose the lines above and below them.</li>
<li>[design] The Oral History drawer’s chart now sets each series’ years remembered against the years its interviews were recorded: a gray line for what the narrators remember, the gold for when they spoke, and a dashed line for the wait between, from the Michael Mulhern centenarians’ 1870s to recordings made in 2016.</li>
<li>[content] The chart’s years come from the Center’s former series list (about 2016), for the 28 series it dates; newer series are not dated there yet.</li>
<li>[content] Both collections show ten photos now, five more each from the Louisiana Digital Library: the Baton Rouge riverfront, Jackson Square, James Rivers, The New Advocate and Natchez’s Main Street; and five manuscript facsimiles, from the Ashburnham Pentateuch to the Libro de los medicamentos simples.</li>
</ul>
HTML),
  $text('Thu Dec 10: Exhibition viewer fixes', <<<'HTML'
<ul>
<li>[fix] The before/after slider in the Audubon exhibition names its two sides “Drawing” and “Proof” again, on screen and to screen readers, instead of running each name into “Louisiana Digital Library (opens in a new tab)”.</li>
</ul>
HTML),
  $text('Thu Dec 10: Exhibitions carousels', <<<'HTML'
<ul>
<li>[fix] Show all under the list beside an exhibitions band’s picture opens the rest of the list again. The title and description’s area reached invisibly across the band and caught the button’s clicks; the list now sits above it.</li>
</ul>
HTML),
  $text('Thu Dec 10: A handbook for the theme', <<<'HTML'
<ul>
<li>[staff] The theme now has a short handbook for anyone working on it: one page that shows how a page is put together and where each kind of change goes, a dated list of design and naming decisions already settled, notes on how the drawings are built, how to look up catalog and digital library records, and how to find what slows a page down in the browser. Knowledge that lived only in personal notes is now written down beside the code.</li>
</ul>
HTML),
  $text('Thu Dec 10: Exhibitions that open on a different one each visit', <<<'HTML'
<ul>
<li>[feature] An exhibitions band, such as Special Collections’ From the Galleries or Oral History’s Showcase, can now open on a different exhibition each visit, so returning visitors meet more of them. Under Section options, Opening exhibition offers the first in the list (as before), a different one each visit, or a different one of those set to Featured. The last in the list is never the opening one, so Next always leads on, and coming back during the same visit shows the same one. Search engines still see the first, and the page loads no slower.</li>
<li>[content] Special Collections’ From the Galleries and Oral History’s Showcase now open on a different exhibition each visit.</li>
<li>[fix] Reloading the page now opens the band on another exhibition too. Before, the first pick stayed for the whole visit, so reloading always showed the same one; now only going Back to the page brings back the one it showed.</li>
</ul>
HTML),
  $text('Thu Dec 10: Rooms and access as a Directory', <<<'HTML'
<ul>
<li>[feature] The Hill Memorial map on Special Collections can now switch to a Directory: the same rooms as a chart, from the Lobby to each floor, each room and what is in it, such as the collections used in the Reading Room, the exhibition in each gallery and how to book the class and event rooms. Switching lifts each room’s name off the drawing and sets it in the chart, and back. Editors keep what each room lists on its Building spaces term, in two new fields, In this room and In this room label.</li>
<li>[design] On phones the Directory is easier to use: the two floors are tabs, so one floor shows at a time, and each room is a short row that opens to what is in it and a link to the room’s own page, instead of one long list with everything open.</li>
</ul>
HTML),
  $text('Thu Dec 10: The picture shown, on the progress line', <<<'HTML'
<ul>
<li>[design] In the exhibitions bands, the label of the picture shown now runs along the progress line as one line, Picture shown and then its title, date, maker and where it is held, with View record where the picture has a record online.</li>
<li>[content] Every exhibition cover label now follows one pattern, so dates, makers and lenders read the same way from one exhibition to the next, and seven more covers link to their records.</li>
</ul>
HTML),
  $text('Thu Dec 10: A series described in search', <<<'HTML'
<ul>
<li>[feature] Choosing a series on Oral History opens its interviews in Combined Search, and now the series’ description sits under its name there, so you know what the series covers before browsing its interviews. A long description shows its first three lines with Read more. Editors change it in the series’ Description in the Oral history series vocabulary.</li>
</ul>
HTML),
  $text('Thu Dec 10: The series under the deck', <<<'HTML'
<ul>
<li>[design] On Oral History, Browse by series now leads with the series on the tape deck: its name and full description on the left, where you read first, and the deck on the right. Every series sits on one shelf of reels under them, to scroll with the arrows or drag. Pointing at a reel, or tabbing to it, lifts it and puts it on the deck, so the description changes right above it; a click opens its interviews, as before. The Grid / List switch reads Shelf / List, and phones keep the grid.</li>
<li>[feature] The shelf opens with a card on what an oral history series is, with how many series there are and a link to every interview, as the Faculty Fellows band opens on the program. It is on the deck when the page loads.</li>
<li>[design] On wide screens a numbered list of every series stands to the right of the deck, as the exhibitions carousels have beside their picture. Pointing at a name puts that series on the deck, and the one on the deck is marked. The series names are now in the same sans type as the other carousels’ titles.</li>
<li>[design] On screens 1280px and wider the list on the right replaces the shelf of reels, so each series is listed once, and the list can be tabbed through. Its scrollbar only shows when the pointer is on the list. Under the description, the series’ own reel stands where the View button was, reading “Browse this series”, and slides in each time a new series goes on the deck. The opening card is now called “Browse by series”.</li>
<li>[design] Pointing at a name in the list now plays the reel’s reveal on the card under the description: the case clears and the reel turns, as on the shelf. The card stays put at the foot of the description, level with the bottom of the deck, so a longer or shorter description no longer moves it. The “All 39 series” line over the list is gone.</li>
<li>[design] The card under the description is gone again: it repeated the reel on the deck and didn’t look like something to click. “Browse this series →” is now a text link right under the description, and the deck’s reels are see-through, so you can watch the tape grow or shrink to each series’ size as you move down the list.</li>
<li>[feature] Browse by series has a Series / Timeline switch on its line, where Search them all was, as the carousels have. Timeline shows the Remembered and recorded chart from Yours to Explore on the Special Collections page: the same chart drawn from the same data, so a change to it shows in both places. Its years sweep in as you switch to it. The list beside the deck now starts with the first series, and its scrollbar fades in and out instead of appearing all at once.</li>
<li>[design] Under each series’ description on the deck, a row of facts now sits level with the foot of the deck, as on the exhibitions: how many interviews, the years they remember and the years they were recorded, taken from the Remembered and recorded chart. Series the chart doesn’t date yet show a dash. Under the facts, “Browse this series” is now the same button as the exhibitions’ “Enter exhibition”.</li>
<li>[design] The list of series beside the deck now works like the exhibitions carousels’ lists: clicking a name puts that series on the deck instead of leaving the page, and the “Browse this series” button opens its interviews. Just pointing at a name no longer changes the deck.</li>
</ul>
HTML),
  $text('Thu Dec 10: The tape deck in an exhibition', <<<'HTML'
<ul>
<li>[fix] In an exhibition, a clip with no picture opened full screen plays on the same tape deck as Oral History’s Browse by series: its slots, sockets and counter window are left clear instead of filled in, which showed as dark spots, nearly black in the dark reading colors.</li>
</ul>
HTML),
  $text('Thu Dec 10: View record under the cover', <<<'HTML'
<ul>
<li>[fix] In the exhibitions bands, the View record link at the end of the picture’s label, on the line under the cover, could not be clicked where it fell under the exhibition’s description. It can again.</li>
</ul>
HTML),
  $text('Thu Dec 10: Every exhibition beside the cover', <<<'HTML'
<ul>
<li>[design] On Oral History’s Showcase (and Off the Walls and Online on Special Collections), the list beside the cover now names every exhibition from the start: the cover grows to the list’s height rather than the list folding behind Show all. A much longer list, one that would make the cover taller than most of the window, still folds with Show all.</li>
</ul>
HTML),
  $text('Thu Dec 10: The light behind an exhibition list', <<<'HTML'
<ul>
<li>[accessibility] Where a list of exhibitions or fellows stands beside the cover, the shown one’s picture behind the band is lit behind the cover only. Behind the list it is dimmed again as behind the text, so the list’s gray names and years keep their contrast over a light picture; before, the brightest part of the picture fell right behind the list.</li>
</ul>
HTML),
  $text('Fri Dec 11: Steadier photos as a drawer opens', <<<'HTML'
<ul>
<li>[fix] Opening a drawer in Yours to Explore on Special Collections no longer makes the photos behind its row jump: they used to shrink to the open row’s height and shift along in the first frame, and if the pointer had drawn them slightly closer they spilled past the row’s edges while fading. They now keep their size and place, held inside the row, and fade where they are.</li>
</ul>
HTML),
  $text('Fri Dec 11: Closed drawers that hint at what is inside', <<<'HTML'
<ul>
<li>[design] Each closed drawer in Yours to Explore on Special Collections now has its chart pressed into a thin band along its foot: University Archives’ years of record groups, Oral History’s river of years remembered and recorded, and the other two drawers’ parts as a skyline stepping down. At rest the band is faint; pointing at a row turns it gold and lifts it.</li>
<li>[design] Each row’s figure now sits over its words, set from the left like the figures inside the drawer. Pointing at a row (or reaching it with the keyboard) lifts that figure away and the drawer’s four figures rise in its place, one after another, without the row growing, so nothing below it moves.</li>
</ul>
HTML),
  $text('Fri Dec 11: A spotlight on the cover', <<<'HTML'
<ul>
<li>[design] Where a list stands beside an exhibition’s cover, the light on the picture behind the band is now a soft round spotlight on the cover rather than a straight band, and the picture is gently blurred, so it reads as the room’s light rather than a second picture. The list stays on the darker wash, keeping its contrast.</li>
</ul>
HTML),
  $text('Fri Dec 11: Sugar at LSU opens on the P.O.J. cane bulletin', <<<'HTML'
<ul>
<li>[content] Sugar at LSU’s title page now shows the American Sugar Cane League’s Bulletin of March 1, 1925, announcing P.O.J. cane, in place of the 1905 sugar kettle. The scan is small, so it is shown whole over a blur of itself, with its label and a link to the finding aid. The Introduction’s text and About the Exhibition’s credits now sit over each gallery’s opening picture with Read more, instead of hanging as a tile below. The kettle now hangs in History to the 1700s, beside case 1.</li>
</ul>
HTML),
  $text('Fri Dec 11: Longer lines on wide screens', <<<'HTML'
<ul>
<li>[design] In the exhibition and fellows carousels on wide screens, the description beside the cover now runs further across the empty space before it, about 75 characters a line, so more of it shows before it is cut off.</li>
</ul>
HTML),
  $text('Fri Dec 11: A wider, clearer spotlight', <<<'HTML'
<ul>
<li>[design] The spotlight on an exhibition’s cover, where a list stands beside it, is wider and brighter, and the picture behind the band is only lightly softened, so the band no longer looks dark or blurry. The list keeps its contrast.</li>
</ul>
HTML),
  $text('Fri Dec 11: Catalog links that land on the item', <<<'HTML'
<ul>
<li>[feature] A Catalog record link from an exhibition now opens Combined Search on that very book or collection: it is marked Linked item, scrolled into view and its location opened, instead of leaving the reader to find it in a list.</li>
<li>[content] All 284 Catalog record links in the exhibitions now name their record, each checked against the call number found when the links were researched; two that had stopped finding anything now search by call number.</li>
</ul>
HTML),
  $text('Fri Dec 11: Copy a link to one item', <<<'HTML'
<ul>
<li>[feature] In Combined Search, a catalog result’s location panel now has Copy link to this item (Share this item on a phone). Whoever opens the link lands on that book, marked Linked item with its location open, so a librarian or curator can send someone straight to it.</li>
</ul>
HTML),
  $text('Fri Dec 11: Yours to Explore as an index beside a gallery', <<<'HTML'
<ul>
<li>[design] The closed drawers of Yours to Explore on Special Collections are now a numbered index: each collection’s name large, its figure set from the right with a word over it (more than, over, exactly) instead of a plus sign, and its unit under it. Beside them on wide screens, a gallery of the collections’ photos drifts slowly upward in three strands, gray at rest; pointing at a collection brings its own photos in, in color. The gallery steps aside while a drawer is open, runs only while it is on screen, has a pause button, and stays still with reduced motion. The open drawers are unchanged.</li>
</ul>
HTML),
  $text('Fri Dec 11: A brighter room around the cover', <<<'HTML'
<ul>
<li>[design] Where a list stands beside an exhibition’s cover, the light around the cover is brighter and fades out gradually, with no edge where it ends.</li>
<li>[design] The list sits on a soft panel of the band’s color, so it reads clearly whatever the picture behind it.</li>
<li>[accessibility] The light no longer reaches the description and figures beside the cover, which had dropped below the contrast standard over some pictures; the description, figures and list now keep their contrast over every exhibition’s picture.</li>
</ul>
HTML),
  $text('Fri Dec 11: Copy link beside Full record', <<<'HTML'
<ul>
<li>[design] Copy link to this item now matches Full record in the catalog beside it: the same outlined button, with a copy icon where the other has its arrow (a share icon on phones).</li>
</ul>
HTML),
  $text('Fri Dec 11: The gallery’s photos open large', <<<'HTML'
<ul>
<li>[feature] In Yours to Explore on Special Collections, a photo in the gallery beside the collections now opens large on the same stage as an exhibition’s pictures, with its title, caption and source, and the arrows step through that collection’s photos. The gallery holds still under the pointer so a photo is easy to click. Each open drawer has a View the photos button that opens the same pictures from the keyboard.</li>
<li>[fix] The gallery now stays inside the section’s margins instead of running out to the edge of the screen.</li>
<li>[design] The gallery is wider and the collections’ rows taller, so its photos stay a good size inside the margins; on a wide screen it shows four strands of photos instead of three.</li>
</ul>
HTML),
  $text('Fri Dec 11: The photo clicked is the one shown', <<<'HTML'
<ul>
<li>[fix] Clicking a photo in the Yours to Explore gallery now opens that photo. It used to open one from another collection, because the collections’ hidden photo layers lay over the one shown and took the click.</li>
</ul>
HTML),
  $text('Fri Dec 11: Every cover with its label, links as slabs', <<<'HTML'
<ul>
<li>[fix] View on an exhibition’s title page opened the cover with no words beside it, on all 24 exhibitions. It now shows the cover’s label: what the picture is, its date, where it is held and a link to its record.</li>
<li>[design] In the picture viewer, the links to an item’s record, finding aid or Louisiana Digital Library page are slabs stacked one over another, each with an arrow, and open in a new tab.</li>
<li>[feature] The viewer names each picture’s file under its credit: its size in pixels, its kind and its weight.</li>
</ul>
HTML),
  $text('Fri Dec 11: Each header panel opens where its job fits', <<<'HTML'
<ul>
<li>[design] On a wide screen the header’s Search opens as a box in the middle of the screen, the page dimmed and softly blurred behind it, instead of a drawer at the far left edge. Its four places to search are a row of buttons, with a line under them saying what the chosen one covers.</li>
<li>[design] Hours, Accounts and Settings open just under their own icon and leave the page undimmed, so colors and text size change in plain view as they are picked. A click anywhere else or Escape closes them.</li>
<li>[feature] Ask Us docks on the right and leaves the page usable: a chat carries on while the reader scrolls or moves to another page, and the other panels open beside it.</li>
<li>[feature] Ctrl K opens Search from any page but Combined Search, which keeps the keys for its own field.</li>
</ul>
HTML),
  $text('Fri Dec 11: A softer page behind the panels, and Ask Us tucks away', <<<'HTML'
<ul>
<li>[design] The page behind Search is more blurred. Hours, Accounts and Settings now soften the page behind them too, while the header stays sharp; a click on the page still closes them.</li>
<li>[design] In Settings, pointing at a text size, a color or a reading option clears the page behind for a moment, so the change can be seen plainly before choosing.</li>
<li>[feature] Ask Us has a Minimize button beside its close button. The panel tucks into an Ask Us button at the bottom right of the screen, and the chat is still there when it opens again.</li>
</ul>
HTML),
  $text('Fri Dec 11: One soft backdrop behind every panel', <<<'HTML'
<ul>
<li>[design] Search, Hours, Accounts and Settings now soften the page behind them the same way: a light wash and the same blur, with the header kept sharp. Search had been darker and more blurred than the others.</li>
<li>[design] Ask Us softens the page behind it too, so every panel looks the same when open.</li>
</ul>
HTML),
  $text('Fri Dec 11: A gentler blur, and Ask Us closes like the rest', <<<'HTML'
<ul>
<li>[design] The blur behind the header panels is gentler, and it fades in and out more slowly and evenly, so the page settles out of focus and back in calmly.</li>
<li>[feature] A click on the page now closes Ask Us, as it does Hours, Accounts and Settings. Opening another panel or clicking a header icon leaves it open, so Settings can still sit beside a chat.</li>
<li>[fix] Closing Ask Us and Settings with one click now clears the blur; it used to stay.</li>
</ul>
HTML),
  $text('Fri Dec 11: Day by day as a calendar', <<<'HTML'
<ul>
<li>[feature] The Day by day log in this guide, the Combined Search guide and the LDL migration guide is now a calendar laid out like a printed year planner, in place of the long list of days: a row for each month the log covers, newest first, a column for each day, Sundays shaded. A day with work is filled, deeper the more changed, with its number of changes written in it. Picking a day opens that day’s entries beside it, newest first; on a phone they rise from the bottom of the screen.</li>
<li>[accessibility] Each day in the calendar is a button named with its full date and number of changes, and it opens even without JavaScript. Escape closes the entries and returns to the day, and on a narrow screen each month splits into two or four rows of days so no day is too small to tap.</li>
<li>[staff] The guide scripts still write Day by day oldest first, one block a day; the page draws the calendar from those blocks and no longer shows them as a list.</li>
</ul>
HTML),
  $text('Fri Dec 11: Pulling past other sessions’ work', <<<'HTML'
<ul>
<li>[staff] A new tool, build/safe-pull.js, brings the shared working copy up to date when other sessions’ unsaved edits would block it. It keeps every edit from both sides, joins two changelog lines or Day by day entries added at the same place, and stops without changing anything if a merge needs a person to decide.</li>
</ul>
HTML),
  $text('Fri Dec 11: Day by day moves up, and a smarter safe pull', <<<'HTML'
<ul>
<li>[staff] build/safe-pull.js also joins a set of finished Day by day entries from one session with new ones from another, which stopped its first real run; it still stops when two sessions changed the same entry.</li>
<li>[staff] In this guide, Day by day and Changes by week now come right after Status at a glance, ahead of Workstreams, Analytics, Decisions, Open questions and Next steps.</li>
</ul>
HTML),
  $text('Fri Dec 11: Column names that stay in view', <<<'HTML'
<ul>
<li>[design] On a wide screen the Instagram Statistics table keeps its column names in view: the header row stays under the controls pinned at the top while the months scroll by, so every number keeps its label.</li>
</ul>
HTML),
  $text('Fri Dec 11: Likes, shares and saves on Instagram Statistics', <<<'HTML'
<ul>
<li>[feature] The Instagram Statistics chart can now show likes, shares and saves, picked from the switch above it or the menu in the pinned bar. Each month counts the posts that went out that month, over each post’s whole life so far, back to December 2024.</li>
<li>[content] Link clicks are no longer shown: they only came in a few times a year from Meta’s exports, so most months were incomplete. They are still kept, so they can come back.</li>
</ul>
HTML),
  $text('Fri Dec 11: A softer events backdrop and a larger date', <<<'HTML'
<ul>
<li>[design] Happening at Hill: the event’s picture behind the section is softly blurred, as the exhibition carousels’ pictures are, so the lettering on an event flyer reads as light rather than a second line of text.</li>
<li>[design] The month and weekday now stand beside the large day number, in the same gold and light lettering, like a leaf from a desk calendar. On a phone they keep their small line.</li>
<li>[fix] In the Upcoming list, a forecast no longer touches the edge of the selected row.</li>
</ul>
HTML),
  $text('Fri Dec 11: The event date in the page’s own lettering', <<<'HTML'
<ul>
<li>[design] On a phone, the next event now shows under Find us at the top of the Special Collections page when it is two weeks away or less, with its date and forecast; it had been hidden there with the other contents links.</li>
<li>[staff] A read-only check of what the library calendar’s connection allows, to see whether visitors could sign up for an event without leaving the page.</li>
<li>[design] Register is now a solid button like Enter the exhibition, so signing up stands out from the quieter Details link.</li>
<li>[feature] The featured event now shows its details from the library calendar: who presents it, a short description, who it is for, and whether registration is required, with the seats left. An event that takes registrations links straight to Register, and its row in the Upcoming list says registration is required.</li>
<li>[design] Happening at Hill: the large day number now uses the same lettering as every other big figure on the Special Collections page, so it no longer looks borrowed from another site. Beside it, behind a thin rule, the weekday sits over the month, most specific first, in white and gray, so gold marks only the number.</li>
</ul>
HTML),
  $text('Fri Dec 11: Likes, shares and saves up top', <<<'HTML'
<ul>
<li>[design] On Instagram Statistics, likes, shares and saves now stand with the other figures: in the big numbers, in the table and in the chart’s switch, after interactions. Profile visits are no longer shown, to make room; they are still kept.</li>
</ul>
HTML),
  $text('Fri Dec 11: Insights on Instagram Statistics', <<<'HTML'
<ul>
<li>[feature] Instagram Statistics has a new Insights section: every figure week by week, with the committee forming on Sep 15 and the Nov 22 viral post marked on the timeline, the views of the posts since Sep 15 against all of 2025’s, and a day’s average since against the days before and the same days a year earlier. It updates each night with the rest of the figures, and a new event is one dated line in the section.</li>
</ul>
HTML),
  $text('Fri Dec 11: The committee by name', <<<'HTML'
<ul>
<li>[content] The Insights timeline on Instagram Statistics now names its first marker: Social Media Committee formed, Sep 15, 2026.</li>
</ul>
HTML),
  $text('Fri Dec 11: The committee’s first post', <<<'HTML'
<ul>
<li>[content] The Insights timeline on Instagram Statistics marks the committee’s first post, Sep 24, 2026, between the committee forming and the viral post; the names over the timeline take three rows so they don’t overlap.</li>
<li>[fix] The Instagram Statistics page briefly showed an error after the Insights section went live: one number in its template was written in a form Twig doesn’t accept. Fixed the same hour.</li>
</ul>
HTML),
  $text('Sat Dec 12: Long-term reach on Instagram Statistics', <<<'HTML'
<ul>
<li>[fix] On the Instagram chart, a month with no posts (July 2019, for one) now shows as zero instead of a // break, which is kept for months with no record.</li>
<li>[design] The Instagram report’s table now opens on December 2024 onward, with a button to show the earlier months, and its note is two short lines: what the marks mean, and the month or day each figure is on record from.</li>
<li>[content] Instagram Insights counts only the committee’s own posts, 40 of them.</li>
<li>[fix] On the Instagram report, a month before December 2024 no longer says it had no posts under Most viewed posts: it says posts are listed one by one from December 2024, as earlier months have counts only.</li>
<li>[content] Months before December 2024 now list their most liked posts, with caption, link, likes and comments, read once from Instagram’s list of every post.</li>
<li>[design] The Instagram chart’s Years list moved from beside its title to the key under the chart, labeled Years, so it no longer reads as part of the title.</li>
<li>[fix] Instagram posts that open on a video slide now get their thumbnail, from that slide’s cover.</li>
<li>[feature] The Instagram report has a Comments figure, after Likes: comments on the posts that went out in each period, back to December 2014 like posts and likes. The figures above the chart now sit three across.</li>
<li>[feature] The Instagram report now counts posts and their likes back to the account’s first post in December 2014, filling the months the communications team’s exports missed. Reach and the other figures stay blank there, as Instagram no longer keeps them for old posts.</li>
<li>[design] By month, the Instagram chart now shows two years at a time, the last two first, with a Years list beside its title to pick earlier ones; picking a month in the table moves the chart to its years.</li>
<li>[fix] The nightly Instagram pull had stopped after Meta asked to confirm the developer account behind it; once confirmed, it runs again and the two missed days fill in.</li>
<li>[fix] When Link checker updates a link that has moved for good, it now saves the page as a new revision under its own account, with a note naming both links, and leaves the page’s Updated date alone. Before, the fix was credited to whoever last edited the page, even a former staff member, and old articles looked newly updated.</li>
<li>[design] On narrower screens, the Instagram totals now read as a two-by-two grid, with Likes taking one column instead of a whole row.</li>
<li>[design] Every bar on the Instagram Statistics Insights now names its posts, such as “40 posts since Sep 15” against “48 posts, same weeks of 2025”.</li>
<li>[content] The Instagram Statistics Conclusion now says librarians posted to the shared account alongside the communications team.</li>
<li>[content] The Instagram Statistics Conclusion now matches Insights: 48 posts in the same weeks of 2025, and October 2026 as the best month since reach records began.</li>
<li>[content] On the Instagram Statistics page, the daily-totals comparison is now headed by its posts, 40 in 2026 against 48 in the same weeks of 2025, rather than by its 85 days.</li>
<li>[feature] The Instagram report’s chart now reaches back to September 2021 for posts and shares, and May 2024 for likes and saves, from the communications team’s monthly exports. Missing months are stepped over with a // break, so the bars stay side by side.</li>
<li>[design] Insights now opens with the committee’s posts against earlier in 2026, then the totals, then the same weeks of 2025.</li>
<li>[content] The Instagram Statistics page trades its Long-term reach section for a Conclusion: with librarians on the committee, fewer posts and a turn toward entertaining ones, a typical post now reaches 2.5 times as many accounts as earlier in 2026.</li>
<li>[content] The Instagram report’s table note now says from which day Instagram’s account-wide totals (views, interactions, follows) are on record, so the empty early months are explained.</li>
<li>[design] Long-term reach is now only the committee’s 40 posts against the 429 before them; the month-by-month chart of a typical post is gone.</li>
<li>[design] The Insights per-day row now sticks to the same weeks a year before, without its “before Nov 22” lines, and every large multiple shows one decimal.</li>
<li>[design] Long-term reach cards now lead with a multiple like the rest of the page: what the committee’s 40 posts earned against all 429 posts before them.</li>
<li>[design] Long-term reach now uses the same cards as Insights: each total shows the committee’s share large, then the 40 posts against the 429 before them as two bars on one scale. The Insights intro ends with its last figure.</li>
<li>[design] Insights no longer draws rulers of the posts before and after the Nov 22 viral post; the rows above them already give those figures in plain numbers.</li>
<li>[design] In the Insights intro, each count is bold together with its noun, such as “12 weeks” and “40 posts”.</li>
<li>[design] The Insights intro sets only its figures in bold, bright type, the rest in body text, and sits right under its heading again.</li>
<li>[design] Long-term reach no longer draws a ruler of periods since 2021, which was hard to read; the month-by-month chart carries that story, and the figure above it still says a typical post now beats every period since 2021.</li>
<li>[design] Long-term reach’s share bars were rebuilt: each total fills from the left with the committee’s share, against a tick at their 9% share of the posts, so “9% of the posts, half of everything” reads at a glance. The zoom wedge and year shades are gone.</li>
<li>[content] Long-term reach now opens with “40 posts vs. the 21 months before” over its share strips, then “A typical post vs. every month since Sep 2021” over the figures and charts, in place of its intro paragraph.</li>
<li>[content] Insights no longer lists its dated events in a numbered list, a leftover from the weekly timeline; the intro, headers and rulers already name the days that matter.</li>
<li>[content] The “40 posts vs. all 235 of 2025” row no longer adds a line against every post on record since 2021 or 2024, a second comparison under a header about 2025; Long-term reach already shows that share.</li>
<li>[fix] On phones, the typical-post subheaders no longer start a line with their dot.</li>
<li>[content] Insights’ row headers were rewritten to be read at a glance, such as “40 posts vs. all 235 of 2025: all posts added together” and “40 posts vs. 174 earlier in 2026: the typical single post”, and set larger as the subsection titles they are.</li>
<li>[design] Insights’ figures show every number in bold, bright type, the bars’ values and the counts and dates in the line under them, so they read at a glance.</li>
<li>[content] In Insights’ totals, Likes now comes first and spans the row, with Reach, Views and Shares under it.</li>
<li>[content] Insights’ per-day table became a row of multiples with paired bars, each also measured up to the day before the viral post: reach a day is 8.3× the same weeks of 2025, and 1.3× before Nov 22, when the account posted less often. The totals row now reads “compared to the entire year of 2025 combined”, with Likes on its own row.</li>
<li>[content] Long-term reach’s month-by-month dots show their month, figure and post count on hover.</li>
<li>[content] Insights now opens with the committee’s results in a few sentences, taken from the live figures. The “without the 2 most viewed” line left the four totals and went under each typical-post figure, where it shows a typical post barely changes without the viral posts (2.5× becomes 2.4×). Long-term reach’s intro speaks of the full record since Dec 9, 2024.</li>
<li>[fix] Long-term reach’s legends set each swatch a little apart from its label, and the items further apart.</li>
<li>[content] Insights was checked for fairness. The totals now also show the 38 posts without the two viral ones (39% of 2025’s reach from 16% as many posts), the per-day table compares with the same weeks a year before rather than the summer just before, and the notes say which way each comparison leans.</li>
<li>[content] Long-term reach adds October 2023, March 2024 and April 2024, from exports found on the Libraries Communication site and in the Giving Day 2024 postmortem. The months with no records left are hatched and named on the chart, so the blank reads as missing, not as no posts.</li>
<li>[feature] Instagram Statistics has a Long-term reach section. The 40 posts since the committee formed on Sep 15 are 9% of the 469 posts since Dec 2024, and they earned 45% of those posts’ views and 52% of their likes. A typical post’s reach is set against every period and month since September 2021, back to the communications team’s first exports: October 2026 is the highest month on record.</li>
<li>[feature] Insights adds rulers that split the committee’s run at Nov 22, so the committee’s own lift shows apart from the viral post: before it, a typical post already had 2.6 times the views and 2.8 times the likes of earlier in 2026.</li>
<li>[fix] The Insights figures showed about three seconds late; they now fade in as they come into view.</li>
<li>[design] Instagram Statistics reads at a glance, for showing in a meeting. Insights drops its weekly chart, which repeated the one above, and leads with single multiples: the 40 posts since Sep 15 together got 1.8 times the reach of all 235 posts of 2025, and a typical post now gets 2.5 times the reach of one earlier in 2026 and 1.9 times that of the same weeks of 2025, since the school year is seasonal.</li>
<li>[feature] The report’s chart marks the committee’s first post, Sep 24, with a numbered line in its bar.</li>
<li>[feature] The Instagram report adds a Posts figure, the posts made each month, so the chart shows that the committee posted less (15, 15 and 11 a month, against about 20 earlier in 2026) while its reach grew. Its change from a year before is left uncolored: fewer posts is neither good nor bad.</li>
<li>[design] Each figure in Insights now has two labeled bars under its multiple, the committee’s period against the one it is set against, so the difference shows before anyone reads a number.</li>
<li>[content] Long-term reach’s best month is now “Best month for a typical post, whole months” (October 2026), with December so far shown under it. The chart at the top counts the whole account’s reach, where December leads, so the two no longer seem to disagree.</li>
<li>[content] Insights no longer shows shares for a typical post: going from 2 shares to 7 made “3.5×” look bigger than it is. A typical-post figure now needs 10 or more before to be shown; shares stay in the totals, which are in the thousands.</li>
<li>[fix] The Sep 24 line on the report’s chart stopped short of the bars on wide screens; it now runs the full height.</li>
</ul>
HTML),
]);

$section('Workstreams', [
  $status('Where each part stands', [
    ['done', 'Theme foundations', 'Modular pages with scroll sections, the table of contents and reading rail, the header, menus and drawers, page transitions, reading colors (Twilight by default) and text size, print styles, and cache busting.'],
    ['done', 'Special Collections landing', '/v2/special: the hero with its search, Highlights and today\'s hours, the Quick Start Guide with request paths and section tabs (Research, Study, Ask us), the Hill Memorial building map, From the stacks, Written at Hill, partnerships and program pages, and the Special Collections footer.'],
    ['running', 'Mobile dock', 'Below 768px on Special Collections pages: Hill\'s hours, the section\'s next step and Contents, one thumb away. A desktop booking dock for rooms booked through LibCal is designed and waits until the location pages are done.'],
    ['done', 'Exhibitions', 'Exhibition pages with title pages, galleries, walls, an object viewer, readings and oral history clips with transcripts. AVES, Audubon, Occult Science, Mossville, the Union Art Gallery and A New Look for LSU Libraries are built, with an Exhibitions page listing digital and physical shows.'],
    ['running', 'Combined Search', 'The new search page at /v2/search, replacing /bento. Running on production in four modes, opened by the Special Collections hero and the header\'s Search drawer. Detail in the <a href="/node/133022">Combined Search Project</a> guide.'],
    ['running', 'Locations and hours', 'Location pages led by the building map, with today\'s hours, policy marks, facts, house rules, photos and booking. The Lecture Hall and Quiet Study pages are the first two. Hours come from LibCal in the hero, footer, dock, Hours drawer and Combined Search.'],
    ['done', 'Staff directory', '/v2/staff: the directory, profiles, and a Who to ask section on Special Collections pages.'],
    ['running', 'Guides', 'Guide pages in the LibGuides model, with flow charts, status boards, figures, code, field crosswalks and glossary terms. How to Use Special Collections (now holding copy prices), Research Help, Louisiana Newspapers, Parking and Travel, Donating Materials, the Glossary and the MODS crosswalk are built, plus the project guides above.'],
    ['running', 'Style guide', 'A living style guide at <a href="/v2/special/internal/styleguide">/v2/special/internal/styleguide</a>, with plates drawn from the theme\'s own tokens and a written source of rules. It is updated with every new component or token.'],
    ['running', 'Analytics', 'GA4 through Google Tag Manager, with every page labeled by section and kind rather than by address. Live since Thu 12 Nov, with a staff-only Website Analytics page. Key event and annotation to come. See Analytics below.'],
    ['todo', 'Move from /v2/special to /special', 'Drop /v2 from the addresses once the section is ready to replace the old pages, with redirects so old links and bookmarks still work.'],
    ['todo', 'Alma', 'The Libraries are moving from Discovery and the current catalog to Alma. Combined Search is ready for it, with vendor names kept out of labels and each source swappable. Waiting on the sandbox.'],
  ]),
  $accordion('Notes on each workstream', [
    ['Special Collections', <<<'HTML'
<p>The first section rebuilt, and the model for the rest. The landing went through several hero designs (a video cover, banners, a split cover with Highlights) before settling on the current one, and its Quick Start became section tabs for Research, Study and Ask us. The Ask us form posts questions through LibAnswers. Ordering Copies was merged into How to Use Special Collections on Thu 12 Nov, so copy requests live in the guide patrons already use.</p>
HTML],
    ['Combined Search', <<<'HTML'
<p>Searches the catalog, Discovery, journals, databases, e-textbooks, research guides, finding aids, oral histories and the site in one page, in All, Research, Special Collections and Website modes. Its status board, findings and daily log are in the <a href="/node/133022">Combined Search Project</a> guide. Still to do there: point the other search forms at it, add Palefire pages to the search index, and connect Alma.</p>
HTML],
    ['Locations and hours', <<<'HTML'
<p>Each room or space gets a page built like /v2/special: one section per part (the room, photos, hours and directions, house rules, booking), numbered and banded, with the map at the top. The Lecture Hall (booked by request) and Quiet Study (walk-in) were built first to test both kinds. The desktop booking dock waits until these pages settle.</p>
HTML],
    ['Staff directory', <<<'HTML'
<p>Staff profiles and a directory at /v2/staff, and Who to ask contact rows on Special Collections pages. Combined Search's Staff source reads the same records.</p>
HTML],
    ['Guides', <<<'HTML'
<p>Guides keep LibGuides' content model so editors can move pages across, and add blocks LibGuides can't do: request paths, flow charts, status boards, figures with progress bars, code boxes, the field crosswalk, glossary terms and related guide cards. Guide text uses the WYSIWYG format. Project guides like this one are built by scripts so they can be rebuilt as the work moves.</p>
HTML],
    ['Style guide', <<<'HTML'
<p>Started Sat 31 Oct. Records the palette and why it is softer than the university brand, type, buttons, hairlines, motion and each component, with notes for editors. Every change to a component or token updates it in the same change.</p>
HTML],
    ['Move from /v2/special to /special', <<<'HTML'
<p>The new pages live under /v2 so they can be built beside the old site. Moving them means changing the section's root address in the theme, the page aliases, links written into templates and guide scripts, and adding redirects from every /v2 address. Analytics already label pages by kind rather than address, so reports continue across the move. No date yet.</p>
HTML],
  ]),
]);

$section('Analytics', [
  $text(NULL, <<<'HTML'
<p><strong>Live since Thu 12 Nov 2026.</strong> The site reports to the GA4 property "LSU Libraries" (G-LDZDEE43H3) through the Google Tag Manager container GTM-NWRXN8P4, loaded by Drupal's Google Tag module.</p>
HTML, 'callout'),
  $text('Pages are labeled by what they are', <<<'HTML'
<p>Reports group pages by what they are, not by their address, so they keep working when /v2 is dropped. Every Palefire page's <code>&lt;html&gt;</code> element carries two labels:</p>
<ul>
<li><code>data-pf-section</code>: <em>special</em> (Special Collections) or <em>library</em> (everything else).</li>
<li><code>data-pf-type</code>: the kind of page, such as search, guide, exhibition, landing, location, staff-profile or not-found.</li>
</ul>
<p>Both go to GA4 as <code>pf_section</code> and <code>pf_type</code>, with matching custom dimensions: Page section, Page type and Search mode.</p>
HTML),
  $text('Events', <<<'HTML'
<ul>
<li><strong>Page views between pages:</strong> Palefire moves between pages without a full reload, so it sends a <code>pf_page_view</code> event once each new page is in. GA4's own history-based page views are turned off, so nothing is counted twice.</li>
<li><strong>Searches:</strong> each new Combined Search sends <code>pf_search</code> with the words searched (email addresses removed) and the mode. Filters, sorting, paging, Back and reloads don't count again.</li>
<li><strong>The old site:</strong> its pages open some content in pop-ups that change the address. Since GTM version 11 (Thu 12 Nov), the "Old site - GA4 page_view (history)" tag counts those, on pages without the Palefire labels only.</li>
<li><strong>Controls:</strong> <code>pf_interaction</code> records which tabs, buttons and settings are used in the section tabs, Ask us, reading settings, the phone dock and the building map. Text that visitors type is never sent.</li>
<li><strong>Filters:</strong> <code>pf_search_filter</code> each time a source, filter, year range or sort order is added to a Combined Search, with the mode.</li>
<li><strong>Search outcomes:</strong> <code>pf_search_empty</code> when every source comes back empty, and <code>pf_search_result</code> with the source and position when a result is opened.</li>
<li><strong>Feedback:</strong> <code>pf_search_feedback</code> when someone opens Combined Search's feedback form, and <code>pf_search_feedback_sent</code> when it is sent.</li>
</ul>
HTML),
  $text('Website Analytics page', <<<'HTML'
<p>A staff-only guide page, <a href="/v2/internal/analytics">Website Analytics</a>, shows the last 28 days: page views and visitors with the change since the 28 days before, views by part of the site and kind of page, twelve weeks of views, the most viewed pages, Combined Searches by mode, the most frequent search terms with the mode each was searched in, the filters chosen, searches that found nothing, results opened, the most used controls, and the Combined Search feedback with its latest comments. Figures are fetched from GA4 each night. While /v2 is being tested it counts the new site only, and its figures show only to signed-in staff, even if the page is published by mistake.</p>
HTML),
  $status('Analytics checklist', [
    ['done', 'Page labels', 'data-pf-section and data-pf-type on every Palefire page, kept in step between pages.'],
    ['done', 'Palefire tags', 'Published in GTM version 10, with custom dimensions Page section, Page type and Search mode in GA4.'],
    ['done', 'No double counting', 'GA4\'s history-based page views turned off; Palefire sends its own.'],
    ['done', 'Old site page views', 'GTM version 11 (Thu 12 Nov) counts the old site\'s pop-up pages.'],
    ['done', 'Controls and search outcomes', 'GTM version 12 (Thu 12 Nov) sends controls used, searches that found nothing and results opened.'],
    ['running', 'Filters', 'Combined Search sends each filter chosen (Fri 13 Nov). Waiting on a GTM tag and the Search filter custom dimension in GA4.'],
    ['done', 'Feedback events', 'GTM version 13 (Thu 12 Nov) sends Combined Search feedback opened and sent.'],
    ['done', 'Website Analytics page', 'A staff-only page with the last 28 days, updated each night.'],
    ['todo', 'Search as a key event', 'Star search as a key event once GA4 lists it, a day or so after the first searches arrive.'],
    ['todo', 'Annotation', 'Add a GA4 annotation for Thu 12 Nov 2026, so the change in counting is explained in every report.'],
    ['todo', 'More reports', 'Explorations in GA4 by Page section, Page type and Search mode, for questions the Website Analytics page can\'t answer.'],
  ]),
]);

$section('Decisions', [
  $text(NULL, <<<'HTML'
<ul>
<li><strong>Build in place.</strong> The new pages are built on the live site under /v2, beside the old ones, and reach visitors section by section.</li>
<li><strong>Accessibility is not optional.</strong> WCAG 2.2 AA everywhere: contrast measured for every reading color, visible focus, reduced motion respected, and pages checked at 320, 768, 1024 and 1440 pixels with no sideways scrolling.</li>
<li><strong>A calm palette.</strong> Palefire is the Libraries' coordinated design package, with soft contrast for long reading sessions, Twilight as the default and twelve reading colors to choose from. Purple and gold are kept for meaning. The reasons are in the style guide.</li>
<li><strong>Hairlines.</strong> Every line and border uses the same soft 20% hairline.</li>
<li><strong>Combined Search</strong> is the search page's name for visitors (Index was its working name). Nothing new is named "bento".</li>
<li><strong>No vendor names in labels.</strong> Visitors see Discovery and Catalog, not the products behind them, so the move to Alma changes nothing they see.</li>
<li><strong>Analytics by page kind, not address.</strong> So reports survive the move from /v2.</li>
<li><strong>Configuration by hand.</strong> Drupal settings are changed in the production interface; the theme and its scripts come through the repository.</li>
<li><strong>Scripts as the source of project pages.</strong> Guides like this one are rebuilt by a script, so their history is in the repository.</li>
<li><strong>One guide for copies.</strong> Ordering Copies was merged into How to Use Special Collections.</li>
<li><strong>American spelling</strong> in all theme copy: color, gray, center, catalog.</li>
<li><strong>Desktop booking dock waits</strong> until the location pages are finished.</li>
</ul>
HTML),
]);

$section('Open questions', [
  $text(NULL, <<<'HTML'
<ul>
<li>When does /v2/special become /special, and does the rest of the site follow at the same time or section by section?</li>
<li>When will the Alma sandbox be ready to connect, and what will requesters sign in with once requests move to Alma?</li>
<li>Which design will Combined Search's result rows use?</li>
<li>When do the header, landing and 404 searches move to Combined Search, and when does /bento get its redirect?</li>
<li>Which location pages come next after the Lecture Hall and Quiet Study, and when are they settled enough for the desktop booking dock?</li>
<li>Which reports do staff need first from the new analytics?</li>
<li>Should this guide be published, or stay a staff page?</li>
</ul>
HTML),
]);

$section('Next steps', [
  $text(NULL, <<<'HTML'
<ol>
<li>Star search as a key event in GA4 and add the 12 Nov annotation.</li>
<li>Share Combined Search with testers and read their feedback on the Website Analytics page.</li>
<li>Finish testing Combined Search and move the site's other search forms to it.</li>
<li>Build the next location pages, then the desktop booking dock.</li>
<li>Plan the move from /v2/special to /special: a list of addresses, redirects and the date.</li>
<li>Connect Alma when the sandbox is ready.</li>
</ol>
HTML),
  $text('Fri Dec 11: Gallery strands pass each other', <<<'HTML'
<ul>
<li>[design] In the Yours to Explore gallery, every other strand of photos now drifts down while its neighbors drift up, a little slower, so the strands read as separate slides. Hovering, the pause button, the photo viewer and reduced motion still stop them all.</li>
</ul>
HTML),
  $text('Fri Dec 11: A brighter exhibitions band', <<<'HTML'
<ul>
<li>[design] The band behind an exhibition’s cover, where a list stands beside it, is brighter: the picture shows more strongly, the light around the cover is a round pool rather than a tall column, and the panel behind the list fades away toward its end instead of stopping at a hard edge.</li>
<li>[accessibility] How bright the picture may be is worked out against a pure white picture, the worst case, so the text keeps its contrast over any picture. The page then looks at each picture and lets darker ones show more strongly, never past what the text allows.</li>
</ul>
HTML),
  $text('Fri Dec 11: A slower gallery', <<<'HTML'
<ul>
<li>[design] The Yours to Explore gallery drifts about a quarter slower, so a photo stays in view long enough to catch.</li>
</ul>
HTML),
  $text('Fri Dec 11: An even light around the cover', <<<'HTML'
<ul>
<li>[design] The exhibitions band, where a list stands beside the cover, now has one soft, round light centered on the cover instead of a spotlight. It is even inside and fades gently toward the edges, with no ring or column of light, and the panel behind the list is gone.</li>
<li>[accessibility] The light is set to the brightest level that keeps every word in the band, the list included, at full contrast over a pure white picture, so it holds over any picture; darker pictures still show more strongly.</li>
</ul>
HTML),
  $text('Fri Dec 11: Exhibition texts beside their pictures', <<<'HTML'
<ul>
<li>[content] Across 26 exhibitions, an essay and the pictures it discusses now hang as one entry: the women journalists’ essay opens on Eliza Nicholson, Henrietta Brock and Mattie McGrath, and a gallery’s opening essay moves onto the gallery, beside its title, folded under Read more.</li>
<li>[feature] An essay with several pictures shows one at a time, with a strip of thumbnails and names under it, and the names in the essay show their picture when clicked. On a phone the names alone, as tabs.</li>
<li>[design] On the wall, such an essay is its first picture, with “×3” beside the picture mark and its reading time at the right.</li>
<li>[accessibility] The strip and the names in the text are buttons that say which picture is shown, and a picture’s old link still opens the essay on that picture.</li>
</ul>
HTML),
  $text('Fri Dec 11: Every page of a book in view', <<<'HTML'
<ul>
<li>[design] A book shown on its own now has the strip too: a thumbnail for each page under the picture, named by the page’s caption, so every page can be seen and reached at once. A manuscript’s transcription still follows the page shown.</li>
<li>[fix] Zoomed in, the strip and the page buttons fade away instead of sitting on the picture, and come back on zoom out.</li>
<li>[fix] Names under the thumbnails read whole: a document by its quoted title (“Horticulture for the South”), and long words no longer break in the middle.</li>
</ul>
HTML),
  $text('Fri Dec 11: One strip for every page', <<<'HTML'
<ul>
<li>[design] The picture viewer has one way through an entry: the strip. Every page of every book has its own thumbnail, and a fine bracket over the strip groups the pages of one book, so the separate Page 1 of 3 buttons are gone.</li>
<li>[design] A book’s first page is named for the book (“Horticulture for the South”), its other pages by number, and a manuscript’s transcription still follows the page shown.</li>
</ul>
HTML),
  $text('Fri Dec 11: Exhibition text', <<<'HTML'
<ul>
<li>[design] In the picture viewer, the entry’s own words under a picture’s label now have a small heading, Exhibition text, so they read as the entry’s and not the picture’s as the pictures change. It is set like the label’s Source and Call no.</li>
<li>[fix] Names under the thumbnails leave off the words they all share, so three of Horatio Thompson’s gas stations read Gas stations, Esso stations and Esso stations at night.</li>
</ul>
HTML),
  $text('Fri Dec 11: The last Natchez pictures join their essays', <<<'HTML'
<ul>
<li>[content] In Natchez, the Conner scrapbook pages, the Schwartz cashbook and the Stewart ledger now open with the essays that discuss them. Each picture’s own note moved into its caption, so nothing was lost, and a note that only repeated its caption was left out.</li>
</ul>
HTML),
  $text('Fri Dec 11: Header Search matches the page search bars', <<<'HTML'
<ul>
<li>[design] On a wide screen, Search in the header now looks like the search bars on Special Collections and Oral History: a filled field with no frame, a line in the accent drawing along it on hover, and a Search button in the accent with the word on it.</li>
<li>[design] Its four places to search are tabs like Combined Search’s, in small capitals, the chosen one underlined in the accent, instead of a white button.</li>
<li>[fix] This guide’s newest entries had landed under Next steps after the sections were reordered; every dated entry now goes to Day by day and is counted in Changes by week.</li>
</ul>
HTML),
  $text('Mon Dec 14: Where Instagram’s figures begin', <<<'HTML'
<ul>
<li>[content] Instagram Statistics now says why August 2025 is partial: Meta has no views or interactions for the account before August 22, 2025, which a check of Meta’s records confirmed. It also says older days keep Business Suite’s figures, because Meta now counts interactions on some of those days differently.</li>
<li>[content] In the Instagram Statistics table, Views for January to July 2025 now shows the views of each month’s posts, marked with a dagger and explained under the table, where it used to show a dash. The account’s own daily views start in August 2025; the chart and the figures above still use only those.</li>
<li>[content] On Instagram Statistics, what the dagger in the Views column means now has a line of its own under the table, and About these figures explains it too.</li>
<li>[fix] The From the blog card in Special Collections’ news and events now opens with the start of the story. It used to show the “About LSU Libraries” paragraph that closes every news release, so each post read the same.</li>
<li>[content] In the Quick Start Guide, option C’s second step, Receive guidance, now reads “Where to look first” instead of “Chef’s choice”.</li>
</ul>
HTML),
  $text('Mon Dec 14: Oral History’s Quick Start in three steps', <<<'HTML'
<ul>
<li>[design] Oral History’s Quick Start Guide is now one way in, numbered 1, 2, 3, instead of three lettered ways: discover an interview, request it, then listen your way. Step 3’s diamonds stand apart, with no line between them, since its stops are choices: in the Reading Room at Hill, or on your own device. The Listen in the LDL step is gone, as the Williams Center asked.</li>
<li>[content] The steps say the Reading Room is walk-in during open hours, with no appointment needed, and Before you visit ends with a Reach out link to the Williams Center’s question form.</li>
<li>[content] On Oral History, the Record tab is now called Create, and its three ways are lettered A, B and C.</li>
<li>[fix] In the Create tab, Reach out now opens the Ask us tab with its question form outlined, as Reach out does on Research, instead of leaving for AskUs.</li>
</ul>
HTML),
  $text('Mon Dec 14: “or” between Oral History’s last two choices', <<<'HTML'
<ul>
<li>[design] In Oral History’s Quick Start, a small “or” now sits between the two diamonds of step 3, In the Reading Room and On your own device, so it reads as a choice. On phones the two sit a little further apart to make room for it.</li>
<li>[content] Under Before you visit, Louisiana Digital Library is now a link to the Williams Center’s collection there, opening in a new tab, with an arrow after it.</li>
</ul>
HTML),
  $text('Mon Dec 14: Where Oral History visitors sign in', <<<'HTML'
<ul>
<li>[content] Oral History’s Before you visit now says visitors who aren’t affiliated with LSU can sign in or register as a Guest in the request system, with “request system” linking to its sign-in page in a new tab, as on Special Collections.</li>
</ul>
HTML),
  $text('Mon Dec 14: Quick Start Guides editors can change, step 1', <<<'HTML'
<ul>
<li>[staff] The Quick Start Guides on Special Collections and Oral History are becoming content that Modular page editors can change in Drupal: a new Quick Start content type holds a guide’s heading, intro, its paths of stops, the panels and screenshots behind them, and the notes and buttons under it. Find Item and Request Item, used in several guides, are shared, so one edit changes them all.</li>
<li>[staff] A setup script makes the content type and a script copies today’s three guides into it, word for word. The pages don’t change yet: the theme still draws its own guides until the next step teaches it to read them.</li>
</ul>
HTML),
  $text('Mon Dec 14: Instagram Statistics ready for Special Collections', <<<'HTML'
<ul>
<li>[staff] The Instagram figures can now be kept for more than one account. Special Collections’ @lsuspecialcollections gets its own nightly read and its own staff page, Special Collections Instagram Statistics, kept apart from the library’s so the two never mix. It fills in once the account’s Facebook Page is shared with the library’s Meta business portfolio.</li>
</ul>
HTML),
  $text('Mon Dec 14: Upcoming events under the Special Collections search', <<<'HTML'
<ul>
<li>[design] The next events at Hill now show right under the search on the Special Collections homepage’s first screen: up to three, each with its date, title, kind, time and forecast, linking to the event, with All events beside the label. A row disappears on its own once its event is over.</li>
<li>[design] The News and Events section is set aside for now, with its large featured event and its blog and Instagram cards, and so are its number and row in the hero’s contents; the sections after it count on from the Quick Start. It is still in the page’s content, ready to come back here or on the coming Libraries homepage.</li>
</ul>
HTML),
  $text('Mon Dec 14: A ribbon behind Combined Search', <<<'HTML'
<ul>
<li>[design] A slow ribbon of fine gold strands now drifts behind the top of Combined Search, across the whole width of the window and fading out at every edge. It twists and changes shape as it goes, and while results are still loading it quickens and brightens, then settles once they’re in. With reduced motion it holds still.</li>
<li>[design] The header’s search window is now titled Combined Search, in the page titles’ gold, with the same ribbon behind its title and field; it quickens once a search is sent.</li>
</ul>
HTML),
  $text('Mon Dec 14: Upcoming as wide as the intro', <<<'HTML'
<ul>
<li>[design] On a wide screen the Upcoming list under the Special Collections search now ends where the intro above it ends, so its rows line up with the type and each event’s forecast sits close to its title. On smaller screens it keeps the search’s width.</li>
</ul>
HTML),
  $text('Mon Dec 14: A ripple for each source', <<<'HTML'
<ul>
<li>[design] Combined Search’s ribbon now answers a search source by source: each source that comes back sends a bright ripple running along it, so you can see the results filling in. While they load it only quickens a little. The header’s search window sends one when a search is sent.</li>
</ul>
HTML),
  $text('Mon Dec 14: A frosted search field', <<<'HTML'
<ul>
<li>[design] On Combined Search and in the header’s search window, the search field is now frosted glass on larger screens: the ribbon glows softly through it instead of stopping at its edge. Typed words stay clear while a ripple passes. On phones, and for anyone who reduces transparency or turns up contrast, the field stays solid.</li>
</ul>
HTML),
  $text('Mon Dec 14: Combined Search’s bar joins the breadcrumb every time', <<<'HTML'
<ul>
<li>[fix] On a wide screen, Combined Search’s results bar moves up into the breadcrumb bar as you scroll, but in some tabs it stayed a second bar under it, often for signed-in staff. It now docks every time: the page checks the bar afresh as you scroll, so a bar put back in the page, a breadcrumb filled in late or a tab that was asleep no longer leaves it stuck.</li>
</ul>
HTML),
  $text('Mon Dec 14: Hill Memorial Library on the campus map', <<<'HTML'
<ul>
<li>[content] The campus map in Special Collections’ “Find us” names Hill by its full name, Hill Memorial Library, on three lines, to match Main Library beside it. Field House Drive’s name moved down its street to make room.</li>
</ul>
HTML),
  $text('Mon Dec 14: Hill’s name rises from behind its roof', <<<'HTML'
<ul>
<li>[design] As the Special Collections campus map draws in, Hill Memorial Library’s name now rises up from behind the building’s roof instead of fading in, and Field House Drive’s name sits farther down its street, clear of it.</li>
</ul>
HTML),
  $text('Mon Dec 14: Where to search, in the search field', <<<'HTML'
<ul>
<li>[design] The box for where to search takes the same glass as the header and breadcrumb bar, and its arrow is the main menu’s small faded triangle, so it reads as one of the site’s menus.</li>
<li>[design] On a wide screen the search window now opens right under the search icon, like the Hours, Accounts and Settings panels, in place of the middle of the screen, so the scope menu and Search button are where your hand already is. The page behind still dims and blurs, and Ctrl+K opens it in the same place.</li>
<li>[design] The box for where to search loses its outline at rest: its darker fill is enough, and the outline comes in on hover. In the header’s search window it sits evenly inside the shorter field and reads Special, so the words start where you expect. The Accounts panel drops two doubled lines, at the top and bottom of its list.</li>
<li>[design] The Special Collections and Oral History search bars get the same menu for where to search, set to Special Collections (on Oral History, to Oral histories, a new choice under it). The menu’s box is a shade darker than the field, and the gold line that draws along the field on hover runs under it too, on every search bar with the menu.</li>
<li>[design] On Combined Search, what you searched is now the page’s title, with “12 results in Special Collections” under it and Combined Search in the small line above, and it leads the browser tab’s name. Feedback and Search tips move under the list of sources, the results start level with that list, and the box for where to search has more room at its sides.</li>
<li>[design] On Combined Search, Feedback and Search tips move above the search field, at its right end, and the empty row with its line under the field goes, so the results start right after it. In Special Collections, Research and Website the first row of the Source list now says the scope’s name instead of All sources, which read as every source in the Libraries.</li>
<li>[fix] In the header’s search window, the search field’s frosted glass now really blurs the gold ribbon behind it; the browser had been drawing it sharp.</li>
<li>[design] On Combined Search and in the header’s search window, All, Research, Special Collections and Website move from the row of tabs under the field into a small boxed menu at the start of the field. It opens a list with All first and the other three under Narrow to, each saying what it covers; after a search, each shows how many results it has, so you can see at a glance that Special Collections has matches for what you searched everywhere. The empty field says what it will search. The keyboard, screen readers and phones all work with it, and without script the old tabs stay.</li>
</ul>
HTML),
  $text('Mon Dec 14: The drawers’ buttons, back on the left', <<<'HTML'
<ul>
<li>[design] In Yours to Explore on Special Collections, the button under an open drawer’s figures (Visit the Williams Center, or Open the guide) is back on the left, under the first figure. View the photos no longer shows beside it: click a photo in the gallery to see a drawer’s pictures large. With the keyboard, View the photos still appears when you tab past the first button.</li>
<li>[design] The two buttons at the foot of each open drawer are gone (the search of the collection, and the page button a second time). Each drawer now has one button, under its figures.</li>
<li>[design] Visit the Williams Center sits on a bright slab, because it leads to the Center’s own page; Open the guide on the other drawers stays quiet.</li>
</ul>
HTML),
  $text('Mon Dec 14: A New Look for LSU Libraries, brought up to date', <<<'HTML'
<ul>
<li>[content] The before and after exhibition of the redesign grows from five galleries to eleven, with 49 screenshots taken today. New galleries cover the dark default as a calm place for long research, the header and its menus, Combined Search, the Quick Start Guide, the exhibitions’ viewer with its drawing and proof comparison and read-along captions, and the research behind the design choices.</li>
<li>[staff] The exhibition can now be updated in place when the site changes: one command retakes its screenshots from the live site, and its build replaces the pictures and text on the same page. The steps are in the theme’s docs.</li>
</ul>
HTML),
  $text('Mon Dec 14: Before and after, on the cover', <<<'HTML'
<ul>
<li>[feature] In the exhibition of the redesign, each gallery now opens on both screenshots at once: drag the line across the picture, or use the arrow keys, to wipe from the old page to the new. Every pair on the wall below shows both halves too, old on the left and new on the right, where it used to show only the old page.</li>
<li>[fix] Opening a pair in that exhibition compares the two again, by Wipe or Fade. Since last week they had opened as two separate pages.</li>
</ul>
HTML),
  $text('Mon Dec 14: The Quick Start tabs switch themselves on', <<<'HTML'
<ul>
<li>[design] On Special Collections and the oral history page, the tab bar over the Quick Start Guide now assembles itself the first time it scrolls into view: its track presses into the page, the key rises, and the small lights run across to the open tab. It takes about a second and a half and happens once per visit, so the tabs are noticed as something to press.</li>
<li>[accessibility] The reveal never delays a tap or a key, and it does not play for readers who ask for reduced motion.</li>
</ul>
HTML),
  $text('Mon Dec 14: More of the ribbon through the search box', <<<'HTML'
<ul>
<li>[design] On Combined Search, the search box is clearer glass: more of the light and movement of the ribbon behind it comes through. The words you type and the example searches were measured against the brightest moment of the ribbon and stay easy to read.</li>
<li>[fix] On Special Collections, the gold line under the search box now draws and leaves as one line when you point at it. A short piece used to lag behind under the Ctrl K hint, and the line ran across the Search button while it was white.</li>
<li>[design] On phones, the upcoming events under the Special Collections search now sit on the same solid background as the campus map that follows, so the two read as one block and the film fades out above them.</li>
</ul>
HTML),
  $text('Mon Dec 14: Copy a link to any section', <<<'HTML'
<ul>
<li>[feature] The small name over each section of a page, such as “06 Faculty Fellows” on Special Collections, is now a link to that section. Click it and the section’s address is copied, ready to paste into an email or a syllabus; a check and “Link copied” confirm it.</li>
<li>[accessibility] The link works from the keyboard, has a 24-pixel target, and screen readers hear “Link copied.”</li>
</ul>
HTML),
  $text('Mon Dec 14: Links to a section land on the section', <<<'HTML'
<ul>
<li>[fix] A link straight to one part of a page, such as Special Collections’ Off the Walls, Online, now opens on that part. The page used to stop a few hundred pixels past it, or short of it, because the top of the page was still settling when the browser jumped.</li>
<li>[design] The search boxes on Special Collections and Oral History, and the search window in the header, are the same clearer glass as Combined Search’s: the film and the ribbon behind them show through. Phones keep the solid box, where the picture behind it is brightest.</li>
<li>[feature] Ctrl+K (⌘K on a Mac) now goes to the search box on Oral History too.</li>
</ul>
HTML),
  $text('Mon Dec 14: Ctrl+K goes to the search box you can see', <<<'HTML'
<ul>
<li>[fix] On Special Collections and other pages with a search box of their own, pressing Ctrl+K (⌘K on a Mac) or clicking the magnifying glass in the header now puts the cursor in that box, with a brief gold ring around it, instead of opening a second search window on top of it. Once the box has scrolled out of view, both open the search window as before, so readers keep their place on the page.</li>
</ul>
HTML),
  $text('Mon Dec 14: A quieter photo behind the building map', <<<'HTML'
<ul>
<li>[design] On Special Collections, the photo behind the Hill Memorial Library floor plan now rests as dark as it is behind the Directory, so the drawing reads first and switching views no longer changes the background. Point at a room, or reach it with the keyboard, and the photo brightens to where it used to sit, then settles back.</li>
</ul>
HTML),
  $text('Wed Dec 16: A darker search box over the film', <<<'HTML'
<ul>
<li>[design] The search boxes at the top of Special Collections and Oral History are darker, in the same glass as the menu bar, so they stand out from the film behind them. Combined Search, the search window and phones stay as they were.</li>
</ul>
HTML),
  $text('Wed Dec 16: Captions that showed their code', <<<'HTML'
<ul>
<li>[fix] The caption of Children’s Warbler, in the Audubon exhibition’s manuscripts, shows as a normal caption again instead of as code, and its Louisiana Digital Library link is whole. Any other exhibition caption saved the same way is repaired with it.</li>
</ul>
HTML),
  $text('Wed Dec 16: Read Audubon’s manuscripts as type', <<<'HTML'
<ul>
<li>[feature] Audubon’s manuscripts have a Transcription button in the picture viewer. It turns the page into clear, level type with his own line breaks. Point at a line, or step with the arrows, and a strip shows that line in his hand above its words.</li>
<li>[design] A small scroll marks the manuscripts in their gallery, where a clip has its sound wave. The full transcription beside the picture is now folded, so the exhibition’s text stands on its own.</li>
<li>[accessibility] The type can be enlarged, selected and read by a screen reader, which says which words were crossed out. The lines can be stepped through by keyboard.</li>
</ul>
HTML),
  $text('Wed Dec 16: A cleaner transcription beside the manuscripts', <<<'HTML'
<ul>
<li>[design] In the picture viewer, a manuscript’s full transcription opens without a box around it, in line with the text above. On phones the typed page now has the whole screen.</li>
<li>[fix] Each exhibition entry opens at the top of its text, even after the last one was scrolled.</li>
<li>[accessibility] Links to the Louisiana Digital Library and other catalogs in the viewer tell screen readers once, not twice, that they open in a new tab.</li>
</ul>
HTML),
  $text('Wed Dec 16: A map of the manuscript page', <<<'HTML'
<ul>
<li>[feature] While you read an Audubon manuscript as type, a small picture of the page shows where you are: the lines on screen are lit and the chosen line is marked. Click or drag on it to go to another part of the page.</li>
</ul>
HTML),
  $text('Wed Dec 16: Natchez letters as type', <<<'HTML'
<ul>
<li>[feature] Nine letters in the Natchez exhibition can be read as type beside the handwriting, as Audubon’s manuscripts can: the Farrar and Hunt letters, John T. McMurran’s of 1858 and Mary Anderson’s of 1844.</li>
</ul>
HTML),
  $text('Wed Dec 16: Save search results to Zotero and other citation tools', <<<'HTML'
<ul>
<li>[feature] Combined Search results can go straight into citation software. Zotero’s browser button lists the results to save, and Export citations downloads them as a file for EndNote, EndNote Fusion (formerly RefWorks) or Mendeley. Finding aids and oral histories are included.</li>
<li>[feature] Add to list, on each result, builds a list to export or print. It carries from one search to the next, and the printed list has each record’s copies, shelves, boxes and details.</li>
<li>[feature] The list can be kept on the reader’s own device for 30 days. This is off unless ticked, so nothing is left behind on a library computer.</li>
<li>[feature] A list can be shared with a link, up to 25 results, and given a name. Whoever opens the link can add the list to their own.</li>
<li>[design] Files exported from Combined Search have the date and time in their names, so they no longer pile up as (1) and (2).</li>
<li>[feature] Combined Search has a What’s new line with the date of its newest change. It opens a short list of the last 30 days of changes.</li>
<li>[fix] Search tips and Export citations on Combined Search open at their full width, not squeezed into a narrow column, and What’s new opens on every search.</li>
<li>[design] On Combined Search, Export citations, Feedback and Search tips are back above the search field when there are results, the same place as before a search, with What’s new beside them.</li>
<li>[feature] On Combined Search, the first Add to list opens the list so its options are easy to find, and it folds away as you scroll. After that, the bar briefly says what was added.</li>
<li>[feature] On Combined Search, a search limited to one area, such as Special Collections, offers Search everything when nothing is found.</li>
<li>[design] The active search box on Combined Search has a gold line along its foot with a soft glow above it, in place of a full gold frame, and its Search button matches the lettering of the menu beside it.</li>
<li>[design] Typing in the Combined Search box stirs its glow like a candle flame, which settles in about a second. It stays still for anyone who asks for less motion.</li>
<li>[design] The Export citations card shows each program’s logo, in a light or dark version to match the page.</li>
</ul>
HTML),
  $text('Thu Dec 17: Guides and databases on a search list', <<<'HTML'
<ul>
<li>[feature] On Combined Search, Research Guides, Special Collections Guides and Databases can be added to a list with the books and articles, then named, shared, printed or exported with them.</li>
<li>[design] Combined Search marks the searched words in the line under each title, such as the author’s name, as well as in the title.</li>
<li>[design] Each item on a Combined Search list has a small tag for its source, such as Catalog or Research Guide.</li>
<li>[fix] Those tags also show for items added while one source is chosen.</li>
<li>[fix] Combined Search no longer shows a stray 1 under Scholarly Repository results whose record has a number where its abstract would be.</li>
<li>[feature] A Combined Search list is numbered and can be put in order by dragging or with an up arrow. Printing, exporting and sharing keep the order.</li>
<li>[design] The ribbon behind Combined Search moves about a third slower.</li>
</ul>
HTML),
  $text('Thu Dec 17: Two Natchez letters corrected', <<<'HTML'
<ul>
<li>[content] In New from Old Natchez, a January 1864 army order is now signed by the right general, W. Q. Gresham, and its title and summary say what it does: it returns workers taken from Mosville Plantation. Tonie Quitman Lovell’s 1866 letter names her husband, Storrow.</li>
</ul>
HTML),
  $text('Thu Dec 17: Long words in exhibition titles', <<<'HTML'
<ul>
<li>[fix] A gallery title in an exhibition no longer splits in the middle of a long word. “Transportation and Progress” in the Baton Rouge history exhibition broke on wide screens, and “Acknowledgments” in AVES broke on every screen. A title too wide for its column is now set a little smaller, so each word stays whole.</li>
</ul>
HTML),
  $text('Thu Dec 17: Upcoming events hidden on Special Collections', <<<'HTML'
<ul>
<li>[design] The Upcoming events list under the search on the Special Collections homepage is hidden for now. The events are still in the library calendar, and one switch in the theme brings the list back.</li>
</ul>
HTML),
  $text('Thu Dec 17: Old South Baton Rouge, an exhibition of student work', <<<'HTML'
<ul>
<li>[feature] Three projects on Old South Baton Rouge by architecture students in William Hunter’s ARCH 5000 studio are now built as an online exhibition of ten galleries, with then-and-now pictures to compare. It stays unpublished until it has been reviewed.</li>
<li>[feature] An exhibition of a Faculty Fellow’s student work ends on the Faculty Fellows carousel, opened on that fellow. The fellow’s card links to the work once the exhibition is published.</li>
<li>[feature] A short video can play inside an exhibition’s text. It loads only when someone presses play.</li>
</ul>
HTML),
  $text('Fri Dec 18: Handwriting under its line', <<<'HTML'
<ul>
<li>[design] Reading a manuscript as type, the chosen line’s handwriting now opens right under it, and the rest of the page dims, so the two are side by side. It was in a strip below the page.</li>
<li>[design] The rest of the typed page now turns dark, so the chosen line and its handwriting stand out as one lit strip of paper.</li>
</ul>
HTML),
]);

// Changes by week. ---------------------------------------------------------
// Every bullet in Day by day starts with its kind of work, such as
// "<li>[design] …", one of the keys below. The build counts them by week
// (Monday to Sunday, from each entry's first date), takes the tags out of
// the text, and puts the counts in a table under "[change-chart]" in a
// section before Day by day; the theme draws that table as stacked bars
// (Drupal\palefire\ChangeChart). Keep the kinds in this order: a kind's place
// is its color. An unknown tag stops the build; a bullet with no tag is
// listed and left out of the counts.

$kinds = [
  'feature' => ['New features', 'Something new to use: a page, a block, a control or a mode.'],
  'design' => ['Design', 'How something that already exists looks, moves or reads.'],
  'fix' => ['Fixes', 'Something broken, misplaced or wrong that now works.'],
  'performance' => ['Speed', 'Faster pages: caching, lighter pages, fewer requests.'],
  'accessibility' => ['Accessibility', 'Screen readers, keyboards, contrast, motion, captions and labels.'],
  'content' => ['Content', 'Words, pictures, records and people added to or corrected on pages.'],
  'staff' => ['Staff tools and records', 'Editing forms, staff pages, analytics, guides like this one and the scripts behind them.'],
];
// Day by day entries ("Fri Dec 11: ...") written into a later section go
// back to the end of Day by day, in the order written. Entries are added at
// the end of this file, which has not been Day by day since the sections
// were reordered (Day by day and Changes by week now follow Status at a
// glance).
$dated = '/^(Mon|Tue|Wed|Thu|Fri|Sat|Sun) [A-Z][a-z]{2} \d{1,2}: /';
$strays = [];
$days_at = NULL;
foreach ($sections as $i => $item) {
  if ($item['title'] === 'Day by day') {
    $days_at = $i;
    continue;
  }
  $kept = [];
  foreach ($item['blocks'] as $block) {
    if (($block['kind'] ?? '') === 'text' && is_string($block['heading']) && preg_match($dated, $block['heading'])) {
      $strays[] = $block;
    }
    else {
      $kept[] = $block;
    }
  }
  $sections[$i]['blocks'] = $kept;
}
if ($strays && $days_at !== NULL) {
  array_push($sections[$days_at]['blocks'], ...$strays);
}

$days_index = NULL;
foreach ($sections as $i => $item) {
  if ($item['title'] === 'Day by day') {
    $days_index = $i;
  }
}
if ($days_index === NULL) {
  throw new \RuntimeException('No "Day by day" section to count.');
}
$week_counts = [];
$untagged = [];
$year = 2026;
$last_month = 0;
foreach ($sections[$days_index]['blocks'] as $b => $block) {
  if ($block['kind'] !== 'text' || !preg_match('/^[A-Z][a-z]{2} ([A-Z][a-z]{2}) (\d{1,2})\b/', (string) $block['heading'], $m)) {
    continue;
  }
  // Headings carry no year: a month earlier than the last one is next year.
  $month = (int) date('n', strtotime("1 {$m[1]} 2000"));
  if ($month < $last_month) {
    $year++;
  }
  $last_month = $month;
  $day = new \DateTimeImmutable(sprintf('%d-%02d-%02d', $year, $month, (int) $m[2]));
  $monday = $day->modify('-' . ((int) $day->format('N') - 1) . ' days')->format('Y-m-d');
  $week_counts[$monday] ??= array_fill_keys(array_keys($kinds), 0);
  $sections[$days_index]['blocks'][$b]['body'] = preg_replace_callback('#<li>(?:\[([a-z]+)\] )?#', function (array $t) use ($kinds, $monday, $block, &$week_counts, &$untagged): string {
    $kind = $t[1] ?? '';
    if ($kind === '') {
      $untagged[] = $block['heading'];
      return '<li>';
    }
    if (!isset($kinds[$kind])) {
      throw new \RuntimeException("Unknown kind of work [$kind] in Day by day, “{$block['heading']}”. Use one of: " . implode(', ', array_keys($kinds)) . '.');
    }
    $week_counts[$monday][$kind]++;
    return '<li>';
  }, (string) $block['body']);
}
if (!$week_counts) {
  throw new \RuntimeException('No dated entries in Day by day.');
}
// Every week from the first to the last, quiet ones included.
ksort($week_counts);
$first = new \DateTimeImmutable((string) array_key_first($week_counts));
$last = new \DateTimeImmutable((string) array_key_last($week_counts));
$rows = '';
$all_kinds = array_fill_keys(array_keys($kinds), 0);
for ($w = $first; $w <= $last; $w = $w->modify('+7 days')) {
  $counts = $week_counts[$w->format('Y-m-d')] ?? array_fill_keys(array_keys($kinds), 0);
  $cells = '';
  foreach ($counts as $kind => $n) {
    $cells .= "<td>$n</td>";
    $all_kinds[$kind] += $n;
  }
  $rows .= '<tr><th>' . $w->format('M j') . "</th>{$cells}<td>" . array_sum($counts) . "</td></tr>\n";
}
$head = '';
$key = '';
foreach ($kinds as $kind => [$label, $about]) {
  $head .= "<th>$label</th>";
  $key .= "<li><strong>$label</strong> ({$all_kinds[$kind]}): $about</li>\n";
}
$week_total = array_sum($all_kinds);
$table = <<<HTML
<table>
<thead><tr><th>Week of</th>{$head}<th>All</th></tr></thead>
<tbody>
{$rows}</tbody>
</table>
HTML;
$chart = [
  'title' => 'Changes by week',
  'blocks' => [
    $text(NULL, <<<HTML
<p>Each change listed in Day by day, sorted by the kind of work it was and counted by week, Monday to Sunday. Count shows how much was done each week; Share shows each week’s mix, so the weeks can be compared however busy they were. Point at a week for its numbers, or open The numbers for the whole table.</p>
<p>[change-chart]</p>
{$table}
HTML),
    $text('Kinds of work', <<<HTML
<p>Each change counts once, under the kind of work it mostly was. {$week_total} changes so far.</p>
<ul>
{$key}</ul>
HTML),
  ],
];
// The same counts as a ring in Status at a glance, all weeks first, with a
// choice of week ("[change-chart:pie]").
foreach ($sections as $i => $item) {
  if ($item['title'] === 'Status at a glance') {
    $sections[$i]['blocks'][] = $text('Kinds of work', <<<HTML
<p>The share of each kind of work in the {$week_total} changes so far, or in any one week. <a href="#changes-by-week">Changes by week</a> sets the weeks side by side.</p>
<p>[change-chart:pie]</p>
{$table}
HTML);
  }
}
// Right after Day by day, whose entries it counts.
array_splice($sections, $days_index + 1, 0, [$chart]);
if ($untagged) {
  echo 'Changes by week: ' . count($untagged) . ' Day by day bullets have no kind of work and are not counted, under: ' . implode('; ', array_unique($untagged)) . PHP_EOL;
}

// End of sections. ---------------------------------------------------------

$block_count = 0;
foreach ($sections as $item) {
  $block_count += count($item['blocks']);
}
$fingerprint = substr(sha1(json_encode([$intro, $sections], JSON_THROW_ON_ERROR)), 0, 12);
$log_prefix = 'palefire_guide_palefire_redesign.php build';
$log_message = "$log_prefix $fingerprint";

// What's there now. --------------------------------------------------------

$storage = \Drupal::entityTypeManager()->getStorage('node');
$found = \Drupal::entityQuery('node')->accessCheck(FALSE)
  ->condition('type', 'modular_page')
  ->condition('title', [$title, ...$old_titles], 'IN')
  ->range(0, 1)->execute();
$node = $found ? $storage->load((int) reset($found)) : NULL;
$prefix = $apply ? '' : '[dry run] ';

echo "Text format: $format" . PHP_EOL;
echo "Content: " . count($sections) . " sections, $block_count blocks, build $fingerprint." . PHP_EOL;

if ($node) {
  $latest = $storage->getLatestRevisionId($node->id());
  if ($latest && (int) $latest !== (int) $node->getRevisionId()) {
    throw new \RuntimeException("'$title' has a newer draft (revision $latest) than its current revision. Publish or discard it first.");
  }
  $last_log = (string) $node->getRevisionLogMessage();
  if ($last_log === $log_message) {
    echo "'$title' (node/{$node->id()}) already has this build. Nothing to do." . PHP_EOL;
    return;
  }
  if (!str_starts_with($last_log, $log_prefix) && !$force) {
    throw new \RuntimeException("'$title' (node/{$node->id()}) was last saved outside this script (log: \"$last_log\"), and a build would replace any edits. Check its Revisions tab, copy anything worth keeping into this script, then run with force=1.");
  }
  $state = $node->isPublished() ? 'published' : 'unpublished';
  echo "{$prefix}Replace the intro and " . count($node->get('field_scroll_section')) . " sections of node/{$node->id()}, in a new revision. It stays $state." . PHP_EOL;
}
else {
  echo "{$prefix}Create '$title' as an unpublished guide page." . PHP_EOL;
}
foreach ($sections as $item) {
  echo "{$prefix}  {$item['title']} (" . count($item['blocks']) . ' blocks)' . PHP_EOL;
}
if (!$apply) {
  echo 'Dry run: nothing saved. Run again with apply=1 to save.' . PHP_EOL;
  return;
}

// Build. -------------------------------------------------------------------

$html = fn (string $markup) => ['value' => trim($markup), 'format' => $format];
$keep = fn (array $values) => array_filter($values, fn ($v) => $v !== NULL);

$to_paragraph = function (array $block) use ($html, $keep): Paragraph {
  $blank = fn (string $value) => $value !== '' ? $value : NULL;
  // Notes and captions are WYSIWYG fields; here they are written as plain text.
  $rich = fn (string $value) => $value !== '' ? $html('<p>' . htmlspecialchars($value, ENT_NOQUOTES) . '</p>') : NULL;
  if ($block['kind'] === 'flow') {
    $children = [];
    foreach ($block['steps'] as $item) {
      $children[] = Paragraph::create($keep([
        'type' => 'guide_flow_step',
        'field_item_title' => $item['title'],
        'field_flow_note' => $rich($item['note']),
        'field_flow_kind' => $item['kind'],
        'field_flow_group' => $blank($item['group']),
        'field_flow_link' => $blank($item['link']),
        'field_flow_branch_title' => $blank($item['then']),
        'field_flow_branch_label' => $blank($item['if']),
        'field_flow_branch_note' => $rich($item['then_note']),
        'field_flow_branch_tone' => $item['tone'],
      ]));
    }
    return Paragraph::create($keep([
      'type' => 'guide_flow',
      'field_block_title' => $block['heading'],
      'field_flow_steps' => $children,
      'field_flow_caption' => $rich($block['caption']),
    ]));
  }
  if ($block['kind'] === 'status') {
    $children = [];
    foreach ($block['items'] as [$state, $item_title, $note]) {
      $children[] = Paragraph::create([
        'type' => 'guide_status_item',
        'field_status_state' => $state,
        'field_item_title' => $item_title,
        'field_status_note' => $rich($note),
      ]);
    }
    return Paragraph::create($keep([
      'type' => 'guide_status_board',
      'field_block_title' => $block['heading'],
      'field_status_items' => $children,
    ]));
  }
  if ($block['kind'] === 'stats') {
    $children = [];
    foreach ($block['items'] as [$value, $label]) {
      $children[] = Paragraph::create([
        'type' => 'guide_stat',
        'field_stat_value' => $value,
        'field_stat_label' => $label,
      ]);
    }
    return Paragraph::create($keep([
      'type' => 'guide_stats',
      'field_block_title' => $block['heading'],
      'field_stat_items' => $children,
    ]));
  }
  if ($block['kind'] === 'code') {
    return Paragraph::create($keep([
      'type' => 'guide_code',
      'field_block_title' => $block['heading'],
      'field_code_text' => $block['text'],
      'field_code_caption' => $rich($block['caption']),
    ]));
  }
  if ($block['kind'] === 'accordion') {
    $children = [];
    foreach ($block['items'] as [$item_title, $item_body]) {
      $children[] = Paragraph::create([
        'type' => 'accordion_item',
        'field_item_title' => $item_title,
        'field_block_body' => $html($item_body),
      ]);
    }
    return Paragraph::create($keep([
      'type' => 'guide_accordion',
      'field_block_title' => $block['heading'],
      'field_block_intro' => $block['intro'] !== '' ? $html($block['intro']) : NULL,
      'field_accordion_items' => $children,
    ]));
  }
  return Paragraph::create($keep([
    'type' => 'guide_text',
    'field_block_title' => $block['heading'],
    'field_block_body' => $html($block['body']),
    'field_text_style' => $block['style'],
  ]));
};

$has_theme = (bool) FieldConfig::loadByName('paragraph', 'guide_section', 'field_section_theme');
$paragraphs = [];
foreach ($sections as $item) {
  $values = [
    'type' => 'guide_section',
    'field_section_title' => $item['title'],
    'field_guide_blocks' => array_map($to_paragraph, $item['blocks']),
  ];
  if ($has_theme) {
    $values['field_section_theme'] = 'light';
  }
  $paragraphs[] = ['entity' => Paragraph::create($values)];
}

$node_fields = \Drupal::service('entity_field.manager')->getFieldDefinitions('node', 'modular_page');

if ($node) {
  $node->setTitle($title);
  $node->set('field_scroll_section', $paragraphs);
  if (isset($node_fields['field_intro'])) {
    $node->set('field_intro', $html($intro));
  }
  $node->setNewRevision(TRUE);
  $node->setRevisionCreationTime(\Drupal::time()->getRequestTime());
  $node->setRevisionLogMessage($log_message);
  $node->save();
  echo "Saved a new revision of '$title': node/{$node->id()}. Run: drush cr" . PHP_EOL;
  return;
}

$values = [
  'type' => 'modular_page',
  'title' => $title,
  'status' => 0,
  'field_scroll_section' => $paragraphs,
  'path' => ['alias' => '/' . ltrim($args['path'] ?? '/v2/guides/palefire-redesign-project', '/')],
];
if (isset($node_fields['field_modular_type'])) {
  $values['field_modular_type'] = 'guide';
}
if (isset($node_fields['field_intro'])) {
  $values['field_intro'] = $html($intro);
}

// Owner: Kyle Tanglao's Staff node. Subjects are left empty on purpose: this
// is a project record, not a research guide.
$skipped = [];
$owner_field = $node_fields['field_guide_owner'] ?? NULL;
if ($owner_field) {
  $staff_bundles = array_keys($owner_field->getSetting('handler_settings')['target_bundles'] ?? []);
  $match = $staff_bundles ? \Drupal::entityQuery('node')->accessCheck(FALSE)
    ->condition('type', $staff_bundles, 'IN')
    ->condition('title', 'Kyle', 'CONTAINS')
    ->condition('title', 'Tanglao', 'CONTAINS')
    ->range(0, 1)->execute() : [];
  if ($match) {
    $values['field_guide_owner'] = ['target_id' => (int) reset($match)];
  }
  else {
    $skipped[] = 'Guide owner: no Staff node titled like "Kyle Tanglao" was found. Set it on the page.';
  }
}

$page = Node::create($values);
$page->setRevisionLogMessage($log_message);
$page->save();

echo 'Created unpublished guide page: node/' . $page->id() . ' (' . $page->toUrl('canonical', ['absolute' => TRUE])->toString() . ')' . PHP_EOL;
foreach ($skipped as $line) {
  echo 'Skipped: ' . $line . PHP_EOL;
}
echo 'Run: drush cr' . PHP_EOL;

<?php

/**
 * @file
 * The Palefire style guide: a public Modular page in exhibition mode at
 * /v2/special/internal/styleguide, built from the theme's own components.
 *
 *   drush php:script scripts/palefire_styleguide.php
 *   drush cr
 *
 * Optional arguments after "--":
 *   image=<media id>      An Image media item for the figure examples and
 *                         the title page. Without it they are left out.
 *   format=<text format>  Text format for the text (default: WYSIWYG).
 *
 * This script owns the page: run it again after a component is added or
 * changed and it rebuilds every gallery on the existing page (a new
 * revision, so the Revisions tab keeps the old one). Edits made in the
 * editor are replaced on the next run: change the text here instead.
 * Notes and the checklist for adding a component: docs/styleguide.md.
 *
 * Plates (color, type, grid, spacing, lines, motion) are drawn by the
 * theme from its tokens: a text paragraph that is only "[styleguide:<plate>]"
 * (palefire_preprocess_paragraph__guide_text()). The rest of the page is
 * live examples of the exhibition blocks, each with a note for editors.
 *
 * Needs palefire_exhibit_setup.php; readings need
 * palefire_exhibit_reading_setup.php (left out without it). Not listed on
 * the Exhibitions showcase when that field exists.
 */

declare(strict_types=1);

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\media\Entity\Media;
use Drupal\node\Entity\Node;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\paragraphs\Entity\ParagraphsType;

if (PHP_SAPI !== 'cli') {
  return;
}

$args = [];
foreach ((isset($extra) && is_array($extra)) ? $extra : [] as $arg) {
  if (str_contains((string) $arg, '=')) {
    [$k, $v] = explode('=', (string) $arg, 2);
    $args[trim($k)] = trim($v, " \t\"'");
  }
}

foreach (['exhibit_page', 'exhibit_entry', 'exhibit_figure', 'exhibit_gallery', 'exhibit_citation', 'guide_text', 'guide_accordion', 'accordion_item'] as $id) {
  if (!ParagraphsType::load($id)) {
    throw new \RuntimeException("'$id' not found. Run palefire_exhibit_setup.php first.");
  }
}

$path = '/v2/special/internal/styleguide';
$title = 'Palefire Style Guide';
$skipped = [];

// Text uses the WYSIWYG format, never full_html.
$formats = filter_formats();
$format = $args['format'] ?? NULL;
foreach ($format === NULL ? $formats : [] as $id => $candidate) {
  if ($id === 'wysiwyg' || strcasecmp((string) $candidate->label(), 'WYSIWYG') === 0) {
    $format = $id;
    break;
  }
}
if ($format === NULL || !isset($formats[$format])) {
  throw new \RuntimeException('No WYSIWYG text format found. Pass format=<machine name>.');
}

$image = NULL;
if (!empty($args['image'])) {
  $image = Media::load((int) $args['image']);
  if (!$image || $image->getSource()->getPluginId() !== 'image') {
    throw new \RuntimeException("Media {$args['image']} is not an Image media item.");
  }
}

$html = fn (string $markup) => ['value' => trim($markup), 'format' => $format];
$keep = fn (array $values) => array_filter($values, fn ($v) => $v !== NULL && $v !== '' && $v !== []);
// The block's name as editors see it under "Add Block".
$label = fn (string $type) => (string) (ParagraphsType::load($type)?->label() ?? $type);

// Blocks. --------------------------------------------------------------------

$text = fn (string $body, string $style = 'default') => Paragraph::create([
  'type' => 'guide_text',
  'field_block_body' => $html($body),
  'field_text_style' => $style,
]);

// A note for editors: a Callout opening with "For editors".
$note = fn (string $body) => $text("<h4>For editors</h4>\n" . trim($body), 'callout');

$citation = fn (string $body) => Paragraph::create(['type' => 'exhibit_citation', 'field_block_body' => $html($body)]);

$figure = fn (string $caption, string $layout) => $image ? Paragraph::create([
  'type' => 'exhibit_figure',
  'field_figure_image' => ['target_id' => $image->id()],
  'field_figure_caption' => $html($caption),
  'field_figure_layout' => $layout,
]) : NULL;

$accordion = function (array $items, string $intro = '') use ($html, $keep): Paragraph {
  $children = [];
  foreach ($items as [$item_title, $body]) {
    $children[] = Paragraph::create(['type' => 'accordion_item', 'field_item_title' => $item_title, 'field_block_body' => $html($body)]);
  }
  return Paragraph::create($keep([
    'type' => 'guide_accordion',
    'field_block_intro' => $intro !== '' ? $html($intro) : NULL,
    'field_accordion_items' => $children,
  ]));
};

$readings = NULL;
if (ParagraphsType::load('exhibit_reading')) {
  $reading = fn (string $kind, string $author, string $reading_title, string $source, string $details, string $link = '') => Paragraph::create($keep([
    'type' => 'exhibit_reading',
    'field_reading_kind' => $kind,
    'field_reading_author' => $author,
    'field_reading_title' => $reading_title,
    'field_reading_source' => $source,
    'field_reading_details' => $details,
    'field_figure_link' => $link !== '' ? ['uri' => $link] : NULL,
  ]));
  $readings = Paragraph::create([
    'type' => 'exhibit_gallery',
    'field_block_title' => 'Suggested reading',
    'field_gallery_items' => [
      $reading('book', 'Josef Müller-Brockmann', 'Grid Systems in Graphic Design', 'Niggli', '1981'),
      $reading('book', 'Emil Ruder', 'Typography: A Manual of Design', 'Niggli', '1967'),
      $reading('article', 'W3C', 'Web Content Accessibility Guidelines (WCAG) 2.2', 'W3C Recommendation', '2023', 'https://www.w3.org/TR/WCAG22/'),
    ],
  ]);
}
else {
  $skipped[] = 'Readings: exhibit_reading not found (palefire_exhibit_reading_setup.php).';
}
if (!$image) {
  $skipped[] = 'Figures and the title image: pass image=<media id> to show them.';
}

// Galleries. -----------------------------------------------------------------

// Entry dates (field_entry_date) and the Timeline display, when set up.
$date = (bool) FieldConfig::loadByName('paragraph', 'exhibit_entry', 'field_entry_date');
$dated = fn (string $value) => $date ? ['field_entry_date' => $value] : [];
// A biography card's Summary and Role, when set up
// (palefire_exhibit_bio_setup.php).
$bio_fields = array_filter([
  'field_entry_summary' => FieldConfig::loadByName('paragraph', 'exhibit_entry', 'field_entry_summary') ? 'A Leipzig typographer who wrote the handbook of modernist type, then turned back to the classical book. His work runs from the Bauhaus to Penguin Books.' : NULL,
  'field_entry_role' => FieldConfig::loadByName('paragraph', 'exhibit_entry', 'field_entry_role') ? 'Typographer and book designer' : NULL,
]);

$sections = [];
$gallery = function (string $gallery_title, string $anchor, array $blocks) use (&$sections): void {
  $sections[] = Paragraph::create([
    'type' => 'exhibit_page',
    'field_section_title' => $gallery_title,
    'field_section_anchor' => $anchor,
    'field_exhibit_opener' => 'compact',
    'field_guide_blocks' => array_values(array_filter($blocks)),
  ]);
};

$gallery('About this guide', 'about', [
  $text(<<<'HTML'
<p>Palefire is the LSU Libraries theme: a quiet, typographic frame for collections, in the manner of a museum catalog. Its grammar is Swiss. Type, a strict grid and generous space carry the page, the hairline separates, and color is kept for meaning.</p>
<p>This guide is built from the theme itself. Every plate is drawn from the same tokens the site uses, so when a token changes the plate changes with it. Every example below is a real block, as editors add it.</p>
<ul>
<li><strong>Calm.</strong> Few colors, soft lines, slow and subtle motion.</li>
<li><strong>Typographic.</strong> Hierarchy from size, weight and space, not from boxes.</li>
<li><strong>Accessible.</strong> WCAG 2.2 AA in every reading color, with or without motion.</li>
<li><strong>Light.</strong> Little CSS and script, images sized and lazy, no layout shift.</li>
</ul>
<p>[styleguide:overview]</p>
HTML),
  $note(<<<'HTML'
<p>This page is generated by <code>scripts/palefire_styleguide.php</code> in the theme. Changes made here in the editor are replaced the next time the script runs. The notes behind it are in <code>docs/styleguide.md</code>.</p>
<p>A paragraph that is only <code>[styleguide:colors]</code> (or overview, type, grid, spacing, lines, motion, buttons) in any text block draws that plate after the text.</p>
HTML),
]);

$gallery('Color', 'color', [
  $text(<<<'HTML'
<p>Palefire is the Libraries' coordinated design package: one palette, one type family and one set of design elements on every page, the approach PS-10 Addendum A sets out for a unit that speaks to an audience of its own. Its audience reads. A library page is studied for an hour, not glanced at for a second, so the palette is chosen for the long, seated session of research rather than for a poster or a game day.</p>
<ul>
<li><strong>Soft, not stark.</strong> No reading color pairs pure black with pure white. Text clears WCAG AA (4.5:1) with room to spare, without the glare of a white screen that tires the eyes over an afternoon of finding aids and transcripts.</li>
<li><strong>Dark by default.</strong> Twilight, the default, sets soft gray text on a deep ground with pale gold headings: easy in a dim reading room or late at night, and quiet beside the images of the collections.</li>
<li><strong>The reader chooses.</strong> No one ground suits every eye, room and hour: light text on dark can blur for readers with astigmatism, dark text on light can glare. Settings offers twelve reading colors, from Cream and Sepia to Night, with high contrast and reduced motion, and remembers the choice.</li>
<li><strong>Color kept for meaning.</strong> Saturated color pulls the eye away from the text. LSU purple and gold mark identity and the one main action in a view, so they mean something when they appear.</li>
</ul>
<p>Gold fails contrast on white, so it appears only on purple or dark grounds. Everything else comes from the reading color a visitor has chosen in Settings, so these swatches show the reading color in use: pick another one and they repaint, with their contrast measured again.</p>
<p>[styleguide:colors]</p>
HTML),
  $note(<<<'HTML'
<p>Color comes from the theme, not from the editor. For emphasis use a Callout block, like this one. Every reading color keeps it legible.</p>
<p>Asked why the site does not wear the campaign palette throughout? The university's colors identify LSU; the reading colors serve people who stay for hours. Both belong to one coordinated package, and the reading colors are what make long research comfortable and accessible.</p>
HTML),
]);

$gallery('Typography', 'type', [
  $text(<<<'HTML'
<p>One family does the work: Roboto for text, menus and headings, at sizes that grow with the screen. Exhibition titles may be set in Playfair Display, an art-book display face, at display sizes only.</p>
<p>[styleguide:type]</p>
HTML),
  $note(<<<'HTML'
<p>Inside a block that has its own heading, use Heading 4: every Heading 3 becomes a link in the table of contents. Pick an exhibition's title face under "Exhibition title style" (Serif or Sans).</p>
HTML),
]);

$gallery('Grid and breakpoints', 'grid', [
  $text(<<<'HTML'
<p>Bootstrap's twelve columns underlie every layout, mobile first: one column on a phone, more as the screen allows. Reading text holds a measure of about 75 characters, wherever the column is wider.</p>
<p>[styleguide:grid]</p>
HTML),
  $note(<<<'HTML'
<p>An image's Layout places it on the grid: beside the text (image first or second), centered in the text column, or full width with a slow parallax.</p>
HTML),
]);

$gallery('Spacing and lines', 'spacing', [
  $text(<<<'HTML'
<p>Space is the main divider. Where a line is needed it is the hairline, a fifth of the section's line color, like the rows of the opening hours. Fields and buttons without words keep a full 3:1, and every focusable thing shows a clear ring.</p>
<p>[styleguide:spacing]</p>
<p>[styleguide:lines]</p>
HTML),
  $note(<<<'HTML'
<p>Don't add empty paragraphs for space or horizontal rules for separation: blocks are spaced by the theme.</p>
HTML),
]);

$gallery('Motion', 'motion', [
  $text(<<<'HTML'
<p>Movement is slow, eased and brief: color arrives quickly and leaves slowly, pages rise into place, exhibition images settle or are drawn by a curtain. Nothing depends on it, and nothing waits hidden: a page title is at full strength from the first frame, and what reveals on scroll starts at 85% and only brightens. One thing moves on its own: on Combined Search and in the header’s search window, a ribbon of fine gold strands drifts behind the title; while results are loading it quickens a little, and a bright ripple runs along it as each source comes back. The system setting and Settings &gt; Reduce motion stop all of it.</p>
<p>[styleguide:motion]</p>
HTML),
]);

$gallery('Buttons and links', 'buttons', [
  $text(<<<'HTML'
<p>One button in two strengths, and one text link. The primary button is the accent, filled, for the one main action in a view; every other button is a quiet plate of the text color, with no line. Words are Roboto in sentence case, so an action never reads as a label. On hover the text color wipes across and the words invert. An arrow says where a link goes: → stays on the site, ↗ opens another site in a new tab.</p>
<p>[styleguide:buttons]</p>
HTML),
  $note(<<<'HTML'
<p>Buttons come with their blocks: there is nothing to add in the editor. Keep button words short and say what happens ("Request the Lecture Hall", not "Click here").</p>
HTML),
]);

$gallery('Steps', 'steps', [
  $text(<<<'HTML'
<p>A short how-to done in order: two to four steps, each a short name and a one-line note. Wide screens set them across, each under a large accent number; phones run them down one rail, each number in a diamond. A step can have sub-steps, the Quick Start's stops: small diamonds with a duotone icon. One step alone has no number: its name heads its sub-steps, which run across. The numbering says what kind of list it is: letters for alternatives (the Quick Start's A, B and C: pick one), 1, 2, 3 for a sequence, and 01, 02 only for the section index rules. A Quick Start can be a sequence too: Oral History's is numbered 1, 2, 3, and its last step, a set of choices (where to listen), has a small “or” between its diamonds instead of a line.</p>
<p>[styleguide:steps]</p>
HTML),
  $note(<<<'HTML'
<p>In a Booking text, write How to book as a numbered list under its subhead, each item opening with its name in bold: <strong>Send the form</strong> At least two weeks ahead. Keep the name to two to four words and the note to one line, with no full stop. Without a bold name the list prints as written.</p>
<p>Sub-steps are a numbered list inside a step, written the same way. Give one an icon by starting it with <code>[icon:name]</code>, a Font Awesome duotone name (search, file-signature, calendar-check); without one its diamond shows its number.</p>
HTML),
]);

$gallery('Object labels', 'labels', [
  $text(<<<'HTML'
<p>The caption a museum sets beside an object, for a record in the collections: who made it and when they lived, what it is called, its date, medium and size, then a hairline, the collection it belongs to and its call number. The title is the one bright line; the maker and the record are in mono capitals, and the call number never breaks across lines. A card uses the compact label: maker, title, date and call number.</p>
<p>[styleguide:labels]</p>
HTML),
  $note(<<<'HTML'
<p>Labels come from a record's fields: there is nothing to add in the editor yet. Write the date as the catalog has it ("1820–1865", "ca. 1850"), sizes in centimetres, height first, and the collection's full name.</p>
HTML),
]);

$gallery('Charts', 'charts', [
  $text(<<<'HTML'
<p>Counts drawn as bars, for staff pages and project records. Changes by week stacks a bar for each week from its baseline, one muted color for each kind of work, in a fixed order so a kind keeps its color. Count compares how much each week held; Share fills every bar so the mix of each week can be compared. Pointing at a week opens a card with its numbers, and the whole table folds under the chart, so color never carries meaning alone. The same counts can also be a ring of each kind’s share, with a week chosen from a list; its legend gives every count and share.</p>
<p>[styleguide:charts]</p>
HTML),
  $note(<<<'HTML'
<p>In a text block, a paragraph that is only [change-chart] turns the table after it into the chart; [change-chart:pie] turns it into the ring. The table’s first row names the kinds after a first cell for the week, with an optional last column headed All; each row after it is a week: its label (“Nov 16”), then a count for each kind. Keep the kinds in the same order every time. The Palefire Redesign Project guide writes its table from its Day by day log.</p>
HTML),
  $note(<<<'HTML'
<p>A Day by day log can be drawn as a calendar laid out like a printed year planner: a row for each month from the newest entry back to the first, a column for each day, Sundays in a faint wash. A day with work is filled in four steps by how many changes it had, with the count written in it, and opens its entries in a popover, newest first. The calendar replaces the dated blocks, which no longer show on the page. In the log’s first text block, a paragraph that is only [day-grid:2026] draws it, 2026 being the year of the first entry; every other text block in that section whose heading starts with a date (“Fri Dec 11: …” or “Tue Oct 13 to Wed Oct 14: …”) is a day on it.</p>
HTML),
  $note(<<<'HTML'
<p>Under them, the Instagram report: one figure as a bar for each month, quarter or year, in the page’s accent, the picked period in the whole accent and a period only partly counted hatched, with the period’s figures above and a table that sorts by any column below. A text block that is only [instagram] draws it from the figures kept for the library’s account; the plate uses six made-up months. Once the report’s own controls scroll away, a slim bar under the site header carries them: the period before and after, the period shown, Month / Quarter / Year and the chart’s figure. Likes, shares and saves are added up from the posts that went out in each period. A block marked [instagram-insights] draws the same figures week by week, with the dated items of its list marked on the timeline, and weighs the first against the days before it and a year before. Posts, likes, shares and saves reach back before the nightly pull through the communications team’s exports, and posts, likes and comments to 2014 through the list of every post; by month the chart shows two years at a time, with a Years list to pick others. Each figure’s bars start at its own first month, and a run of months without records is one // break, so the bars stay side by side. Insights leads with rows of single multiples, each with its raw numbers under it, so the figures read at a glance; a dated item in the [instagram] block marks its day on the report’s chart with a numbered line. Each Insights multiple has a pair of labeled bars under it, the period since in the accent. Posts, the count of posts made, leads the figures; its change is shown in the ink color, since fewer posts is neither better nor worse. On a wide report the chart also stands on its side beside the table, pinned as the table scrolls by.</p>
HTML),
]);

$gallery('Exhibition blocks', 'blocks', [
  $text(<<<'HTML'
<p>The blocks an exhibition gallery is made of, each as it appears on a page. The notes say where to find them under "Add Block".</p>
HTML),
  $note('<p><strong>' . $label('guide_text') . '</strong>, Style: Plain. Text with Heading 4, lists, links and tables.</p>'),
  $text(<<<'HTML'
<h4>A heading inside a block</h4>
<p>Reading text in an exhibition is set larger and looser than elsewhere on the site, for long reading. Links stay <a href="#about">underlined</a>, so they never depend on color alone.</p>
<ol>
<li>Numbered lists for sequences.</li>
<li>Bulleted lists for everything else.</li>
</ol>
HTML),
  $note('<p><strong>Full interviews</strong>: a text block that is only [interviews:mossville] draws an oral history project’s full interviews: a portrait, the name, interviewer and accession number, then each tape with its length. A card opens the interview in the exhibition’s object view, a tape at a time, with its typed transcript lit phrase by phrase as it plays. On a phone, a clip or interview in the object view puts the transcript on the whole screen over its photo’s wash, with the photo as a thumbnail beside the title. The narrators come from a data file in the theme (data/mossville-interviews.json), so there is no live example here; see The Full Interviews in the Mossville History Project.</p>'),
  $note('<p><strong>Corrections table</strong>: a table whose Before cells hold struck-out text (&lt;del&gt;) and After cells inserted text (&lt;ins&gt;). The old text is muted, the new at full strength, and a note in italics drops below either. On a phone each row stacks, labeled Before and After. Used by the Exhibition Migration Review; the Where column is optional.</p>'),
  $text(<<<'HTML'
<table>
<thead><tr><th scope="col">Where</th><th scope="col">Before</th><th scope="col">After</th></tr></thead>
<tbody>
<tr><th scope="row">Places › c17</th><td><del>Mossville’s post office.</del> <em>clip page</em></td><td><ins>Mossville’s post office</ins></td></tr>
<tr><th scope="row">Work › c55</th><td><del>Photo. Photo by Kyle Tanglao.</del></td><td><ins>John Bernard. Photo by Kyle Tanglao.</ins> <em>fixed 2026-11-19</em></td></tr>
</tbody>
</table>
HTML),
  $note('<p><strong>' . $label('exhibit_citation') . '</strong>: the book\'s record, set like a museum label.</p>'),
  $citation('<p>Müller-Brockmann, Josef. <em>Grid Systems in Graphic Design.</em> Niggli, 1981. (Sample record for this guide.)</p>'),
  $note('<p><strong>' . $label('exhibit_entry') . '</strong>: a person or book inside a gallery. Its heading is a link under the gallery in the table of contents; a long biography folds behind "Read the full biography". Date (optional) shows under the heading, puts the entry on the exhibition’s Timeline, and on a wall an entry with a date and no image or clip hangs as a label, its words read in place.</p>'),
  Paragraph::create([
    'type' => 'exhibit_entry',
    'field_block_title' => 'Josef Müller-Brockmann (1914–1996)',
    'field_section_anchor' => 'muller-brockmann',
  ] + $dated('1914/1996') + [
    'field_entry_bio' => $html('<p>Swiss graphic designer and teacher in Zurich, and a leading voice of the International Typographic Style. His <em>Grid Systems in Graphic Design</em> (1981) set out the modular grid this theme follows.</p>'),
    'field_guide_blocks' => array_values(array_filter([
      $figure('<p>An example figure: the caption sits under the image, which opens full screen.</p>', 'side_start'),
    ])),
  ]),
  $note('<p><strong>Biography card</strong>: a biography of 150 words or more shows as a card. Life comes from the heading’s “(1902–1974)”, Role and Summary from the entry’s own fields (both optional). Read the biography opens the whole life in a panel beside the gallery, a sheet on a phone; Previous and Next move to the gallery’s other cards, and a citation shows its source under its paragraph. Without a Summary the card shows the biography’s first sentence in italics: write one for every card.</p>'),
  Paragraph::create([
    'type' => 'exhibit_entry',
    'field_block_title' => 'Jan Tschichold (1902–1974)',
    'field_section_anchor' => 'tschichold',
  ] + $dated('1902/1974') + $bio_fields + [
    'field_entry_bio' => $html(<<<'HTML'
<p>Jan Tschichold was born in Leipzig, the son of a sign painter, and learned lettering in his father’s workshop before studying at the city’s academy of graphic arts and book trades. In 1923 he saw the first Bauhaus exhibition in Weimar, and it changed the direction of his work.</p>
<p>His book <em>Die neue Typographie</em> (1928) argued for asymmetric layouts, sans serif type and the standard paper sizes, and against ornament and the centered title page. It became the handbook of modernist typography across Europe.</p>
<p>In 1933 the new government arrested him as a “cultural Bolshevik”, and on his release he moved with his family to Basel. There he came to see the classical book as a discipline of its own, and he turned back to centered layouts and serif type.</p>
<p>From 1947 to 1949 he worked for Penguin Books in London, where he redesigned the series and wrote the Penguin Composition Rules for its printers. Late in life he designed the typeface Sabon (1967). The Swiss designers who followed, among them Emil Ruder, took up the clarity of his early work (<a href="#src-ruder">Ruder 1967</a>).</p>
HTML),
  ]),
  $note('<p><strong>Roster</strong>: two or more entries in a row with a biography and no images (a program’s fellows, grant recipients) sit side by side, two columns from 768px and three from 1200px, each row on one hairline. On a phone they stay one under another.</p>'),
  Paragraph::create([
    'type' => 'exhibit_entry',
    'field_block_title' => 'Emil Ruder (1914–1970)',
    'field_section_anchor' => 'ruder',
  ] + $dated('1914/1970') + [
    'field_entry_bio' => $html('<p>Swiss typographer who taught at the Basel School of Design. His <em>Typographie</em> (1967) argued for type set with clarity, contrast and generous white space.</p>'),
  ]),
  Paragraph::create([
    'type' => 'exhibit_entry',
    'field_block_title' => 'Armin Hofmann (1920–2020)',
    'field_section_anchor' => 'hofmann',
  ] + $dated('1920/2020') + [
    'field_entry_bio' => $html('<p>Swiss graphic designer and Ruder’s colleague at Basel. His <em>Graphic Design Manual</em> (1965) taught form, contrast and rhythm from first principles.</p>'),
  ]),
  $image ? $note('<p><strong>' . $label('exhibit_figure') . '</strong>: one image with a caption. Its alt text comes from the media item: describe what the image shows.</p>') : NULL,
  $figure('<p>Layout: Centered in the text column.</p>', 'center'),
  $note('<p><strong>' . $label('exhibit_audio') . '</strong>: an oral history clip with its transcript. On a wall, a clip with no photo hangs as an audio plate, like a text plate: “Audio” and the year over a short gold rule, then the entry’s Summary (else its opening words) set large, the same height as the photos beside it. Every clip’s label shows its speaker and its listening time, taken from its transcript timings file. It opens as a panel beside the page, so readers can keep scrolling the exhibition. A clip with a photo has a Hide image button on the photo: the photo goes and the clip’s panel stays open beside the page, playing on; Show image (the square icon) brings the photo back. Keep listening (the minimize line), beside Close, sends the clip to a bar at the foot of the screen, and the title in the bar opens it again where it left off.</p>'),
  $note('<p><strong>Podcast episodes</strong>: a Text block that is only <code>[podcast]</code> shows Oral History’s podcast, What Endures: the newest episode beside the five before it, each with a Play button. Play uses the same small player at the foot of the screen as the exhibitions’ clips. The episodes come from SoundCloud each night; there is nothing to type or update. Episodes with captions show the words being said over the player (CC turns them off) and a Transcript button with the whole episode as text.</p>'),
  $note('<p><strong>' . $label('guide_accordion') . '</strong>: questions and details a reader can open when they need them.</p>'),
  $accordion([
    ['What belongs in an accordion?', '<p>Material most readers can skip: rules, prices, long lists.</p>'],
    ['What doesn\'t?', '<p>Anything everyone needs. Keep it in the text.</p>'],
  ]),
  $note('<p><strong>Manuscript with a transcription</strong>: a scroll marks it on a wall, and its picture opens with a Transcription button. The page becomes level type with the writer’s own line breaks, and a strip shows the chosen line’s handwriting above its words. Add the transcription as a text block that opens with the Heading 4 “Transcription”; the web team maps the lines to the scan.</p>'),
  $readings ? $note('<p><strong>' . $label('exhibit_gallery') . '</strong> holding <strong>' . $label('exhibit_reading') . '</strong> items: books and articles typeset as covers, with a Grid / List switch.</p>') : NULL,
  $readings,
  $note('<p><strong>' . $label('exhibit_gallery') . '</strong> in a guide, holding one image: the picture runs the full width, uncropped, on a hairline, and opens full screen. Use it for a screenshot with numbered highlights, and list the numbers in its caption.</p>'),
  $note('<p><strong>' . $label('guide_text') . '</strong>, Style: Sources. A bibliography: each item becomes a link target (#src-surname).</p>'),
  $text(<<<'HTML'
<ul>
<li>Müller-Brockmann, Josef. <em>Grid Systems in Graphic Design.</em> Niggli, 1981.</li>
<li>Ruder, Emil. <em>Typography: A Manual of Design.</em> Niggli, 1967.</li>
</ul>
HTML, 'sources'),
]);

if (FieldConfig::loadByName('paragraph', 'exhibit_page', 'field_exhibit_display')) {
  $gallery('Wall', 'wall', [
    $note('<p><strong>Wall</strong>: a Gallery with Display set to Wall hangs its entries as tiles, each its first picture, opening full screen. The gallery’s own text is the wall’s intro, folded with Read more when long. A person with no picture and a biography of 150 words or more is a <strong>name tile</strong>: the name set large on a plain plate, with Life (the entry’s Date, 1930/2017) and Role. A wall of people only counts them and spans their lives (“9 people · Lives 1875–2004”). From tablet width up, the tiles hang in rows of one height that run the full width, chosen together so no row ends on one small tile; a very tall or very wide picture hangs at a sensible shape and shows whole. Titles under the tiles take two lines at most. Straight under every tile is a band closed by a fine rule: a small mark for the tile’s format (a gold sound wave for a clip, a picture, or lines of text), a clip’s speaker by name alone, and at the right a chip, filled for how long (listening or reading time) and outlined for when (a picture’s year, life dates or pages), with the title below, so a row’s bands share one line. A dated event with no picture is set as a text plate, “Event” over the rule, with its date and title on the label below it like any tile. An <strong>essay</strong> (an entry whose text comes first, then the figures or books it discusses) hangs as its first picture, with “×3” by the mark when it has more than one and its reading time in the chip. It opens on one picture at a time with a strip under it, a thumbnail and name for each, and the names in its text show their picture. Every page of a book is a thumbnail of its own, a fine bracket over the strip joining a book’s pages. Zoomed in, the strip steps aside. The entry’s own words under the label are headed Exhibition text.</p>'),
    $note('<p><strong>Before and after</strong>: an Image group of two pictures of the same thing at the same size, such as a page before and after, becomes a pair in one frame when the first image’s <strong>Align</strong> is “1 0 0 0”. Its tile shows both, the first on the left and the second on the right, and opens a comparison you can wipe or fade. A wall whose first entry is such a pair opens on both, with a line to drag across the picture. Caption the two images with one word each (“Before”, “After”): the words name the two sides.</p>'),
    $note('<p><strong>Mark</strong> (optional): a logo over the gallery’s title where it opens on its lead image, as a cover or a wall, e.g. a radio station’s call sign on History of KLSU. Upload one color on transparent, SVG best; it is drawn in the heading color of every reading theme, so its own colors don’t show. It is decorative: the title says what it is.</p>'),
    Paragraph::create([
      'type' => 'exhibit_entry',
      'field_block_title' => 'Karl Gerstner',
      'field_section_anchor' => 'gerstner',
    ] + $dated('1930/2017') + array_filter([
      'field_entry_summary' => isset($bio_fields['field_entry_summary']) ? 'A Basel designer who argued that a designer should write the rules and let the solutions follow. He co-founded the agency GGK and later worked as a painter.' : NULL,
      'field_entry_role' => isset($bio_fields['field_entry_role']) ? 'Graphic designer and painter' : NULL,
    ]) + [
      'field_entry_bio' => $html(<<<'HTML'
<p>Karl Gerstner was born in Basel in 1930 and trained at the city’s school of design, where Emil Ruder and Armin Hofmann taught. In 1959 he founded an advertising agency with the writer Markus Kutter; when Paul Gredinger joined them it became GGK, one of the best-known agencies in Europe.</p>
<p>His book <em>Designing Programmes</em> (1964) argued that a designer should not draw each solution by hand but write a program, a set of rules, and let the solutions follow from it. It is one of the first statements of what is now called systematic or generative design, and it reads as well to programmers as to designers.</p>
<p>He was also a painter in the concrete art tradition, and his color works explore how hue and form can be ordered as a system. In <em>Kompendium für Alphabeten</em> (1972) he treated typography the same way, as a set of variables to be combined. He left advertising to give his time to art, and he died in Basel in 2017.</p>
HTML),
    ]),
    Paragraph::create([
      'type' => 'exhibit_entry',
      'field_block_title' => 'A grid',
      'field_section_anchor' => 'wall-grid',
      'field_guide_blocks' => array_values(array_filter([
        $figure('<p>A picture’s tile: the entry’s first image, its own shape.</p>', 'side_start'),
      ])),
    ]),
    isset($bio_fields['field_entry_summary']) ? Paragraph::create([
      'type' => 'exhibit_entry',
      'field_block_title' => 'Objective design',
      'field_section_anchor' => 'wall-objective',
      'field_entry_summary' => 'A text plate between the pictures: an entry with no picture and a Summary, in the same frame as its row.',
      'field_guide_blocks' => [$text('<p>Swiss designers spoke of objective design: work that serves its content and its reader rather than the designer’s taste. On a wall, an entry like this one, with no picture, hangs as a text plate when it has a Summary, and opens in reading view.</p>')],
    ]) : NULL,
    Paragraph::create([
      'type' => 'exhibit_entry',
      'field_block_title' => 'Josef Müller-Brockmann',
      'field_section_anchor' => 'muller-brockmann',
    ] + $dated('1914/1996') + array_filter([
      'field_entry_role' => isset($bio_fields['field_entry_role']) ? 'Graphic designer' : NULL,
    ]) + [
      'field_entry_bio' => $html('<p>A person whose picture is a page or plate from their own book. The tile names the book under the person (“from <em>Grid Systems in Graphic Design</em>”), read from the caption’s italic title, so the picture is not taken for a portrait.</p>'),
      'field_guide_blocks' => array_values(array_filter([
        $figure('<p>A page from <em>Grid Systems in Graphic Design</em> (Niggli, 1981).</p>', 'side_start'),
      ])),
    ]),
    // A loose picture: an image block outside any entry hangs as its own
    // tile (_palefire_exhibit_loose()).
    $figure('<p>A loose picture. An image block outside any entry hangs on a Wall as its own tile, titled from its caption’s first sentence, and opens in the object view like an entry.</p>', 'center'),
  ]);
  $sections[array_key_last($sections)]->set('field_exhibit_display', 'wall');

  $gallery('Text wall', 'text-wall', [
    $note('<p><strong>Text plate</strong>: an entry with no picture and a <strong>Summary</strong> hangs on any Wall as a text plate, between the pictures and the same height as them: its number and the Summary set large, like a pull quote, with the heading and its reading time (“3 min”) under it like any tile’s label (see “Objective design” in the Wall above). On a <strong>text wall</strong>, where no entry has a picture or a clip, every entry is a plate; one without a Summary shows the first paragraph of its text (up to about 200 characters, ending on a whole sentence where one fits), so write that paragraph as a summary. A plate opens in reading view: the plate dims, and the text gets a wide column in larger type. A long biography on a name tile opens the same way. On a wall that has pictures, an entry with no picture and no Summary still heads a sub-gallery, as before.</p>'),
    Paragraph::create([
      'type' => 'exhibit_entry',
      'field_block_title' => 'The grid',
      'field_section_anchor' => 'text-wall-grid',
      'field_guide_blocks' => [$text(<<<'HTML'
<p>A grid divides the page into columns and rows, and every element takes its place in them.</p>
<p>Müller-Brockmann held that the grid is an expression of an attitude: that a designer’s work should be clear, objective and functional. Its spaces are measured, not guessed, so that the page reads as one ordered whole.</p>
HTML)],
    ]),
    Paragraph::create([
      'type' => 'exhibit_entry',
      'field_block_title' => 'Sans serif',
      'field_section_anchor' => 'text-wall-sans',
      'field_guide_blocks' => [$text(<<<'HTML'
<p>Swiss typography set its text in sans serif faces, Akzidenz-Grotesk first and then Helvetica and Univers, ranged left and ragged right.</p>
<p>The faces were chosen for their neutrality: a letter without ornament lets the words and their order carry the meaning.</p>
HTML)],
    ]),
    Paragraph::create([
      'type' => 'exhibit_entry',
      'field_block_title' => 'White space',
      'field_section_anchor' => 'text-wall-space',
      'field_guide_blocks' => [$text(<<<'HTML'
<p>The empty parts of a page are part of its design: space groups what belongs together and separates what does not.</p>
HTML)],
    ]),
  ]);
  $sections[array_key_last($sections)]->set('field_exhibit_display', 'wall');
}

if ($date && FieldConfig::loadByName('paragraph', 'exhibit_page', 'field_exhibit_display')) {
  $gallery('Timeline', 'timeline', [
    $note('<p><strong>Timeline</strong>: a Gallery with Display set to Timeline lists every entry with a Date in the exhibition’s other galleries, in date order, grouped by decade, each naming its gallery. It opens as the exhibition’s map: the years shown and a row of controls (All years, Zoom, Options) above a band of time with every event at its date, an overview strip beneath it, and one event at a time close below, laid out as the exhibitions carousel: its picture faded behind it, its wall label, Previous and Next with the next title, and a slab that opens it over the page (closing it comes back to the map, not the gallery); past the map a slim strip shows where the wall being read sits in time. A gallery with Display set to Timeline context leaves the page and becomes the band’s background lane. “Read as a list” shows the same events in date order, grouped by decade. A filled dot means the entry has a picture or clip, and opens it; an open ring is text only, shown right on the list, except a life with a biography card, which shows its summary and opens the biography. A wall’s headings name the stretches of time on the band. Write dates as 1953, 1953-06, 1953-06-20, or a range with a slash: 1941/1945. Below, the designers from Exhibition blocks and the Wall.</p>'),
  ]);
  $sections[array_key_last($sections)]->set('field_exhibit_display', 'timeline');
}

if (ParagraphsType::load('guide_flow')) {
  $gallery('Guide blocks', 'guide-blocks', [
    $text(<<<'HTML'
<p>Blocks for showing how work flows and where it stands. All of them are filled in through a form: no code. Find them under "Add Block" in a guide section.</p>
HTML),
    $note('<p><strong>' . $label('guide_flow') . '</strong>: add a step for each box, top to bottom, and drag to reorder. Pick its kind from the menu. To branch to one side, fill in the Branch fields. The theme draws the boxes and arrows, and on a phone the branches move under their steps. Notes and the caption use the normal text editor.</p>'),
    Paragraph::create([
      'type' => 'guide_flow',
      'field_flow_steps' => [
        Paragraph::create(['type' => 'guide_flow_step', 'field_item_title' => 'A reader asks for an item', 'field_flow_kind' => 'start']),
        Paragraph::create(['type' => 'guide_flow_step', 'field_item_title' => 'Is it on the shelf?', 'field_flow_kind' => 'question', 'field_flow_link' => 'no', 'field_flow_branch_title' => 'Bring it to the Reading Room', 'field_flow_branch_label' => 'yes', 'field_flow_branch_tone' => 'good']),
        Paragraph::create(['type' => 'guide_flow_step', 'field_item_title' => 'A curator checks the record', 'field_flow_kind' => 'person']),
      ],
      'field_flow_caption' => $html('<p>A sample chart for this guide.</p>'),
    ]),
    $note('<p><strong>' . $label('guide_status_board') . '</strong>: one item per piece of work. Choose its status from the menu; the words and mark follow.</p>'),
    Paragraph::create([
      'type' => 'guide_status_board',
      'field_status_items' => [
        Paragraph::create(['type' => 'guide_status_item', 'field_status_state' => 'done', 'field_item_title' => 'Finished work', 'field_status_note' => $html('<p>A sentence on what was done.</p>')]),
        Paragraph::create(['type' => 'guide_status_item', 'field_status_state' => 'running', 'field_item_title' => 'Work under way', 'field_status_note' => $html('<p>What it is doing now.</p>')]),
        Paragraph::create(['type' => 'guide_status_item', 'field_status_state' => 'attention', 'field_item_title' => 'Waiting on a decision', 'field_status_note' => $html('<p>Who needs to do what.</p>')]),
        Paragraph::create(['type' => 'guide_status_item', 'field_status_state' => 'todo', 'field_item_title' => 'Work to come', 'field_status_note' => $html('<p>What comes next.</p>')]),
      ],
    ]),
    $note('<p><strong>' . $label('guide_stats') . '</strong>: two to four large numbers. Keep each value short and say in its label what it counts.</p>'),
    Paragraph::create([
      'type' => 'guide_stats',
      'field_stat_items' => [
        Paragraph::create(['type' => 'guide_stat', 'field_stat_value' => '1,240', 'field_stat_label' => 'sample items']),
        Paragraph::create(['type' => 'guide_stat', 'field_stat_value' => '5.7 TB', 'field_stat_label' => 'of sample content']),
      ],
    ]),
    $note('<p><strong>' . $label('guide_code') . '</strong>: paste a command or code as it is. It keeps its line breaks, and long lines scroll inside the block. For a short file name or command inside a sentence, use Text instead.</p>'),
    Paragraph::create([
      'type' => 'guide_code',
      'field_code_text' => "drush cr",
      'field_code_caption' => $html('<p>A sample command.</p>'),
    ]),
  ]);
}

if (ParagraphsType::load('news_events')) {
  $gallery('News and events', 'news', [
    $text(<<<'HTML'
<p>A page section for what is coming up: the next event large on the left, with its day in the accent and the day’s forecast when it is 16 days away or less, the next few in a ruled list beside it, and the event’s photo washed across the whole section. Pointing at or tabbing to a row brings its event forward; on a phone the event pins under the header and the row in the middle of the screen is the one shown. Under them, the newest blog post beside the latest Instagram post.</p>
HTML),
    $note('<p><strong>On a landing hero</strong>: for now the Special Collections homepage sets this section aside and shows no events. Its next three events can show as a ruled list under the hero’s search instead, labeled Upcoming with All events at its end, each row its date, title, kind, time and forecast; a row leaves once its event is over. The section stays in the page’s content and comes back unchanged when the hero draws it again.</p>'),
    $note('<p><strong>' . $label('news_events') . '</strong>: add it as a page section and fill in the Eyebrow, Title, Lede and Link like any other. Pick the blog categories whose newest post it shows. The events come from LibCal (the LibCal Gantt settings choose the calendar and the category, “Special Collections”); the Instagram post from the hourly pull. Nothing to keep up by hand. The example below shows whatever is live.</p>'),
  ]);
  $sections[] = Paragraph::create([
    'type' => 'news_events',
    'field_section_title' => 'Happening at Hill',
    'field_tile_eyebrow' => 'News and events',
    'field_tile_lede' => 'A live example: the same events, post and picture as the Special Collections homepage.',
  ]);
}

$fellows_layout = FieldStorageConfig::loadByName('paragraph', 'field_tile_layout');
if (ParagraphsType::load('tile_showcase') && $fellows_layout
  && isset($fellows_layout->getSetting('allowed_values')['fellows'])
  && class_exists('Drupal\palefire\FacultyFellows')) {
  $gallery('Faculty Fellows', 'fellows', [
    $text(<<<'HTML'
<p>A page section for the Faculty Fellows: each fellow is a canvas on the exhibitions carousel, set as a type plate in the cohort’s color (the course’s subject and number, or “Course in development”), with a wall label beside it: name, department, course, project and three facts (Cohort, Classes, Worked with). The button goes to the students’ work, else the collection, else there is none. Each canvas is drawn as a box, its top and right side showing, and the current cohort’s first carries a pale gold tab. A row of years above it changes cohorts; they hang from one line, and the Gallery / List switch stands on it, where List shows every fellow in a ruled list and a name opens that fellow in the gallery. The program’s own card opens the current cohort with its facts: Status, then Opens and Due while applications are closed (the deadline while open), then Contact.</p>
HTML),
    $note('<p><strong>Tile showcase, Layout Fellows</strong>: add a Tile showcase and set its Layout to Fellows; fill in only the Title and Eyebrow. The fellows come from the theme’s <code>data/faculty-fellows.json</code>: add a cohort there each fall; the newest shows first by itself. The example below is the live list.</p>'),
  ]);
  $sections[] = Paragraph::create([
    'type' => 'tile_showcase',
    'field_section_title' => 'Faculty Fellows',
    'field_tile_eyebrow' => 'Faculty Fellows',
    'field_tile_layout' => 'fellows',
  ]);
}

if (ParagraphsType::load('tile_showcase')) {
  $gallery('Carousels', 'carousels', [
    $text(<<<'HTML'
<p>Every row of cards that scrolls sideways shares one set of controls under it: how many are in view (“1–4 / 33”) over a line that fills to the last of them, then the previous and next arrows, joined. They show only when the row is wider than the page, and each press moves it most of a screen; where it lands is read out to screen readers once it stops. The Gallery / List switch stands at the right of the section’s top line, and the line’s own link moves under the carousel. A List of more than 12 shows its first 10, with Show all and Show fewer under it.</p>
<p>An exhibitions band on a landing is hung as it scrolls in, once: the faded picture behind it comes up, its canvases slide along the rail and turn to rest one after another, then its wall label, facts, button and arrows rise in turn and its progress line fills. The words start at 85%, as every scroll reveal does; only the pictures, which are decoration, start from nothing. In Faculty Fellows the years come in one by one and each plate fills with its cohort’s color from the foot up; choosing a year plays it again, quicker. The picture behind the band settles slowly as the page scrolls past it. A click, a key or a tab into the band shows it all at once.</p>
<p>Beside the exhibitions band’s picture sits its index: every exhibition by name in a numbered list, like a gallery’s room list, so one already in mind is a click away. Each name is given whole, on two lines if it needs them, with its year after it as a small tag on a hairline, so it reads as a label rather than part of the title. The one shown is in the text color, its number in the accent over a short stroke. A click shows that one at once, its picture fading in. The list starts and ends with the picture. In a section’s showcase (Oral History’s, Off the Walls, Online) the picture grows to the whole list first, up to most of the window’s height; when there are more than that, or more than fit elsewhere, the last row is Show all, which opens the rest below it, the picture keeping its size. Where the column is narrow, each name keeps to one line. On a phone the list sits under the picture, six and Show all. In Faculty Fellows each row is a fellow, the course code as the tag. The list never scrolls on its own, and the band has no Gallery / List switch: the list names every exhibition. The picture behind the band is cropped on each cover’s focal point, as the canvas is. Under each title its subtitle, half the title’s size and part of its link, is in the accent color; for a fellow it is the course, code and title, the department on the line above the name. Pointing at the title fades in Enter’s arrow after its last word. A fellow of the current cohort wears a Current cohort ribbon wrapped round the canvas’s edge.</p>
HTML),
    $note('<p><strong>Cover label</strong> (an exhibition’s Cover label fields): it shows on the exhibitions band’s progress line as “Picture shown”, then Title, date. Maker. Medium. Keep to the standard: the date as 1852, 1903–1904, 1930s or ca. 1913; the maker only who made the picture, with their dates, never a lender; the medium what it is, then where it is held (a lender’s Courtesy of goes here); and Record link only for the picture’s own record.</p>'),
    $note('<p><strong>Cover label</strong> (an exhibition’s Cover label fields): it shows on the exhibitions band’s progress line as “Picture shown”, then Title, date. Maker. Medium. Keep to the standard: the date as 1852, 1903–1904, 1930s or ca. 1913; the maker only who made the picture, with their dates, never a lender; the medium what it is, then where it is held (a lender’s Courtesy of goes here); and Record link only for the picture’s own record.</p>'),
    $note('<p><strong>Tile showcase</strong>: the default layout is a carousel of its cards; with five cards or fewer a wide screen shows them all at once. The Covers layout is a shelf of the section’s Publications, with a List of every book; its Link becomes the last words of its Lede, an arrow after it (with no Lede it stays on the rule). Nothing to set for the controls: the theme draws them. Live examples: Beyond the Basics, Written at Hill and Off the Walls, Online on the Special Collections page.</p>'),
    $note('<p><strong>Opening exhibition</strong> (Section options, for a section whose cards are all online exhibitions): the band opens on the first in the list, on a different one each visit, or on a different one of those set to Featured under Exhibitions page. The last is never chosen, so Next always leads on. Each load picks again; going Back to the page shows the one it showed. Search engines, and browsers without scripts, see the first.</p>'),
  ]);
}

$gallery('Header panels', 'header-panels', [
  $text(<<<'HTML'
<p>The five icons at the right of the header each open a panel. On a wide screen each opens where its job fits. Search opens as a box in the middle of the screen, the page softly blurred behind it as it is behind the other panels, in the look of the search bars on Special Collections and Oral History: a filled field and a Search button in the accent. Where to search is a menu at the start of the field, as on Combined Search and in the Special Collections and Oral History search bars: a small box in mono capitals, like a key, that opens the four places, All first and the other three under Narrow to, each with a line saying what it covers. The empty field says what it will search. Hours, Accounts and Settings open just under their own icon over a lightly blurred page, the header kept sharp; a click anywhere else or Escape closes them. In Settings, pointing at an option clears the blur, so its colors and text size can be judged on the page as they are picked. Ask Us docks on the right over the same soft blur, so a chat carries on while the reader moves to another page; a click on the page closes it, but another panel or a header icon leaves it open beside them; Minimize tucks it into a button at the bottom right that opens it again. Ctrl K opens Search from anywhere but Combined Search, which keeps the keys for its own field.</p>
<p>On a phone or tablet the panels are drawers: Search from the header, the others as pages inside the menu, with Menu to go back.</p>
HTML),
  $note('<p><strong>Header panels</strong>: nothing to add or set. Their contents come from the theme and the Utility menu’s links; each link’s icon decides which panel it opens.</p>'),
]);

if (ParagraphsType::load('tile_showcase')) {
  $gallery('Visit row', 'visit-row', [
    $text(<<<'HTML'
<p>Where a landing hero has a building map, its hours sit in one row under the map rather than in a section of their own: whether the building is open now, a This week button, then Directions and Parking &amp; travel. This week opens a drawer under the row with the week’s hours, All library hours and the Google map, which loads only when asked. Links to the hours open the drawer on their way down. Live example: the Special Collections page.</p>
HTML),
    $note('<p><strong>Visit row</strong>: nothing to add or set. It comes from the page’s Hours location and Location fields when the hero has a map; a hero without a map keeps Hours and directions as a section of its own.</p>'),
  ]);

  $gallery('Floor plan and Directory', 'map-directory', [
    $text(<<<'HTML'
<p>A landing hero’s building map has two views, chosen with the Floor plan / Directory switch under its summary. Floor plan is the drawing. Behind both, the building’s photo rests far back, and behind the Floor plan it comes forward while a room is lit. Directory is the same rooms as a chart, read left to right like a museum’s floor directory: the way in, each floor, its rooms with their access, then what is in each room, each a link where it has a page. Switching lifts each room’s name off the drawing and sets it upright in the chart, then the chart’s lines draw in from the entrance outward; Floor plan runs it back. On a phone the floors become tabs, one floor at a time, and each room a row that opens to what is in it and a link to its own page. With Reduce motion the views simply swap.</p>
HTML),
    $note('<p><strong>Directory</strong>: each room lists its Building spaces term’s <em>In this room</em> links, under its <em>In this room label</em> (one short label, such as Collection or On view). The link text is what shows; for words without a page, use <code>&lt;nolink&gt;</code> as the link. A room with none shows its name and access alone. Live example: Rooms and access on the Special Collections page.</p>'),
  ]);

  $gallery('Ledger figures and programs', 'ledger-figures', [
    $text(<<<'HTML'
<p>A Ledger can show scale. Each row gets one figure and what it counts (“750+ recorded interviews”) and a note written to fit, so nothing is cut short. When the rows have photos too, the Ledger becomes a spread: one wide photo across the section with the chosen row’s figure set large on it, and the rows as an index of names under it, each with a hairline and an arrow; the chosen one’s gold rule grows along its hairline. The photo’s first figure counts up once, the first time it is seen. The same photo, faded under the section’s own color, fills the whole section behind it, as in the exhibitions band. A tall photo, such as a book’s plate, is shown whole and centered. Pointing at or tabbing to an entry swaps the photo, its note and the object’s label; on a phone the first tap chooses and the second opens the page. Without photos, the figures sit at the right of each row, light and right-aligned like a price list.</p>
<p>A Ledger of programs becomes one column per program: who it is for, the title, a large figure that counts up once it is on screen, a short note, Who and When, and a link that closes the column as a row: a hairline over the words, the arrow at the right edge, and on hover or focus a gold rule that grows across. Titles and Who and When lines are kept short enough for one line, so the figures and links line up across the columns. Under the columns a program year draws the twelve months with a lane per program and its deadline pinned, a bar that runs on into the next year ending in an arrowhead; once it is on screen its bars grow from their first month, January first. Screen readers hear it as sentences. The section’s link closes it as the one gold button.</p>
HTML),
    $note('<p><strong>Tile showcase, Layout Ledger</strong>: the figures, notes and program details come from the theme’s <code>data/special-ledger.json</code>, keyed by each row’s page path; a change shows after a cache clear. A <code>title</code> there names a row or column on this page only (Class Visits, the T. Harry Williams Center for Oral History) and keeps the anchor its page title gave it. A row not in the file stays a plain ledger row. Each row’s photo is its page’s Background image (else its cover): choose landscape pictures, as the spread is twice as wide as it is tall. A row’s <code>qualifier</code> (more than, over, exactly) is set in small capitals over its figure, so the figure itself never needs a plus sign. The file’s footnote prints under the spread, with an asterisk on the section’s heading. Live examples: What Hill Holds and Time in the Archive on the Special Collections page.</p>'),
  ]);
}

if (ParagraphsType::load('exhibit_figure')) {
  $gallery('Picture tools', 'picture-tools', [
    $text(<<<'HTML'
<p>A picture in an exhibition can keep one part bright: a yearbook page shows whole, its photo at full strength and the rest of the page faded, which eases in a moment after the picture appears. On the wall, the tile shows just that part. Zooming lifts the fade so the whole page can be read.</p>
<p>In the object view, the tools at the picture’s corner are Zoom and Full screen. Zoom fills the whole picture area, out to its edges and under the buttons. Full screen shows the picture alone on the screen at its largest size, without its caption; the arrow keys still step through the gallery, and Esc or the button comes back. The button shows only where the browser allows full screen.</p>
<p>Beside a transcript, a long caption under the picture shows its first three lines and Show more; opening it makes the picture smaller so the whole caption fits. The caption steps aside while the picture is zoomed or full screen.</p>
<p>Where an item can be seen is said in the object view only. Under the caption the source becomes rows: Source, Call no. and View, where View holds the links to the item’s Louisiana Digital Library record, its catalog record or its finding aid. On the page the same caption reads as a plain label, without those links.</p>
<p>While a transcript plays along with a clip, the phrases already heard turn gold and the one being spoken is a lighter gold, so the place in the clip is easy to find. On a wall, an event (a date with no picture or clip) is marked with a small calendar.</p>
HTML),
    $note('<p><strong>Image, Focus on part of the image</strong>: four numbers, in percent of the image, for the part’s left edge, top edge, width and height, e.g. <code>4.7 0 81.25 67.45</code>. Leave it empty to show the image as it is. Live example: Harambe Established at LSU, in The Relentless Pursuit of “Equal.”</p>'),
    $note('<p><strong>Image, Caption</strong>: write what the picture shows, a line break (Shift+Enter), then the source; put a call number at the end in square brackets, e.g. <code>[Mss. 4700]</code>. Links to where the item can be found go last, after the source, separated by commas: Louisiana Digital Library, Catalog record, Finding aid. Those links show only in the object view. Live example: the Chemical Lab photograph in Sugar at LSU.</p>'),
    $note('<p><strong>Audio, Where to hear the whole interview</strong>: up to three links, shown at the end of the speaker and date line: the interview’s Louisiana Digital Library record first, then its catalog record or finding aid, with those words as the link text. Live example: the interviews in Tempests and Tidings once their links are added.</p>'),
  ]);
}

// The page. ------------------------------------------------------------------

$values = [
  'title' => $title,
  'status' => 1,
  'field_scroll_section' => $sections,
  'field_modular_type' => 'exhibition',
  'field_exhibit_kicker' => 'Style guide',
  'field_exhibit_title_style' => 'sans',
  'field_exhibit_subtitle' => 'Color, type, grid, motion and the blocks exhibitions are built from',
  'field_exhibit_credit' => $html('<p>Palefire, the LSU Libraries theme for Drupal. Maintained with the theme.</p>'),
  'field_exhibit_keyfacts' => ['Plates: 11', 'Standard: WCAG 2.2 AA', 'Updated: ' . date('F j, Y')],
  'field_exhibit_prompt' => 'Read it in order, or choose a plate from the table of contents.',
  'field_exhibit_cover' => $image ? ['target_id' => $image->id()] : NULL,
  'field_exhibit_showcase' => 'hidden',
];
$node_fields = \Drupal::service('entity_field.manager')->getFieldDefinitions('node', 'modular_page');
foreach (array_keys($values) as $name) {
  if (str_starts_with($name, 'field_') && !isset($node_fields[$name])) {
    if ($name !== 'field_exhibit_showcase') {
      $skipped[] = "$name is not on Modular page; run palefire_exhibit_setup.php.";
    }
    unset($values[$name]);
  }
}

$alias = \Drupal::service('path_alias.repository')->lookupByAlias($path, 'en')
  ?? \Drupal::service('path_alias.repository')->lookupByAlias($path, \Drupal::languageManager()->getDefaultLanguage()->getId());
$node = NULL;
if ($alias && preg_match('#^/node/(\d+)$#', $alias['path'], $m)) {
  $node = Node::load((int) $m[1]);
  if ($node && $node->bundle() !== 'modular_page') {
    throw new \RuntimeException("$path belongs to node/{$node->id()}, which is not a Modular page. Move it, then re-run.");
  }
}

if ($node) {
  foreach ($values as $name => $value) {
    $node->set($name, $value);
  }
  $node->setNewRevision(TRUE);
  $node->setRevisionCreationTime(\Drupal::time()->getRequestTime());
  $node->setRevisionLogMessage('Style guide rebuilt (palefire_styleguide.php).');
  $node->save();
  echo "Rebuilt the style guide: node/{$node->id()} at $path" . PHP_EOL;
}
else {
  $node = Node::create(['type' => 'modular_page', 'path' => ['alias' => $path, 'pathauto' => 0]] + array_filter($values, fn ($v) => $v !== NULL));
  $node->setRevisionLogMessage('Style guide (palefire_styleguide.php).');
  $node->save();
  echo "Created the style guide, published: node/{$node->id()} at $path" . PHP_EOL;
}
foreach (array_unique($skipped) as $line) {
  echo 'Skipped: ' . $line . PHP_EOL;
}
echo 'Run: drush cr' . PHP_EOL;

<?php

/**
 * @file
 * Guide page: "Editing Exhibitions: A Walkthrough", for new content editors
 * who edit or create an online exhibition: how an exhibition is put
 * together, creating one, the title page, galleries and what goes in them,
 * how it appears on the Exhibitions page, accessibility, and a checklist
 * before publishing. As a Modular page in guide mode. Run
 * palefire_guide_setup.php and palefire_guide_blocks_setup.php first.
 *
 *   drush php:script scripts/palefire_guide_editing_exhibitions.php
 *   drush php:script scripts/palefire_guide_editing_exhibitions.php -- apply=1
 *   drush cr
 *
 * A dry run unless apply=1. Built like palefire_guide_special_exhibitions.php:
 * this script is the page's source and can be run again as the editing form
 * changes. A new page is created UNPUBLISHED; after that each build replaces
 * the intro and sections in a new revision, and stops if the page was edited
 * in Drupal or has a newer draft (force=1 overrides the first).
 *
 * Optional arguments after "--": apply=1, force=1, format=<text format>,
 * path=<alias> (default /v2/special/guides/editing-exhibitions).
 *
 * Field names and help follow the live Modular page form and the
 * Exhibition paragraph types (Gallery, Entry, Image, Image group, Audio,
 * Reading, Catalogue record) as of 2026-12-08, including the Title page
 * group that now holds the title page fields.
 *
 * Screenshots: scripts/data/editing-exhibitions/*.png, the editing form in
 * Gin's light theme with numbered highlights, each shown as a one-picture
 * Image group (full width, opens full screen). Each file becomes an Image
 * media item named "Editing exhibitions: <file> <hash>", so a new capture
 * of the same step makes a new item and the old one stays for the page's
 * earlier revisions. Image groups must be allowed in guide sections
 * (Paragraph types > Guide section > field_guide_blocks), as for the
 * Donating guide.
 */

declare(strict_types=1);

use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\field\Entity\FieldConfig;
use Drupal\file\Entity\File;
use Drupal\media\Entity\Media;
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

foreach (['guide_section', 'guide_text', 'guide_accordion', 'accordion_item'] as $id) {
  if (!\Drupal::entityTypeManager()->getStorage('paragraphs_type')->load($id)) {
    throw new \RuntimeException("'$id' not found. Run palefire_guide_setup.php first.");
  }
}
foreach (['exhibit_gallery', 'exhibit_figure'] as $id) {
  if (!\Drupal::entityTypeManager()->getStorage('paragraphs_type')->load($id)) {
    throw new \RuntimeException("'$id' not found. Run palefire_exhibit_setup.php first.");
  }
}
$shots_dir = __DIR__ . '/data/editing-exhibitions';
foreach (['guide_flow', 'guide_flow_step'] as $id) {
  if (!\Drupal::entityTypeManager()->getStorage('paragraphs_type')->load($id)) {
    throw new \RuntimeException("'$id' not found. Run palefire_guide_blocks_setup.php first.");
  }
}

$title = 'Editing Exhibitions: A Walkthrough';
$alias = '/' . trim($args['path'] ?? '/v2/special/guides/editing-exhibitions', '/');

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

// Content. Blocks are plain arrays so the fingerprint covers exactly what
// the page will say. ---------------------------------------------------------

$text = fn (?string $heading, string $body, string $style = 'default') => [
  'kind' => 'text',
  'heading' => $heading,
  'body' => $body,
  'style' => $style,
];
// Steps: [title, note, kind (start|step|question|person)].
$flow = fn (?string $heading, array $steps, string $caption = '') => [
  'kind' => 'flow',
  'heading' => $heading,
  'steps' => $steps,
  'caption' => $caption,
];
// Items: [title, body HTML].
$accordion = fn (?string $heading, array $items, string $intro = '') => [
  'kind' => 'accordion',
  'heading' => $heading,
  'items' => $items,
  'intro' => $intro,
];

// A screenshot: [file in $shots_dir, alt text, caption HTML]. The hash puts
// a changed file in the fingerprint, so a new capture rebuilds the page.
$shot = function (string $file, string $alt, string $caption) use ($shots_dir): array {
  $path = $shots_dir . '/' . $file;
  if (!is_file($path)) {
    throw new \RuntimeException("Screenshot not found: $path");
  }
  return [
    'kind' => 'shot',
    'file' => $file,
    'hash' => substr((string) sha1_file($path), 0, 8),
    'alt' => $alt,
    'caption' => $caption,
  ];
};

$intro = '<p>A walkthrough for content editors who are new to the online exhibitions: how an exhibition is put together, how to create one, what each part of the editing form does, and what to check before you publish.</p>';

$sections = [];

$sections[] = ['title' => 'Before you start', 'blocks' => [
  $text(NULL, <<<'HTML'
<ul>
<li><strong>You need an editor account.</strong> If you can’t see an Edit tab on an exhibition, ask the guide owner listed at the top of this page for access.</li>
<li><strong>Find an exhibition to edit</strong> with the Edit exhibitions link in the top bar once you are signed in, or open the exhibition on the site and choose its Edit tab.</li>
<li><strong>Nothing changes until you save.</strong> Use Preview to see your changes first. Every save keeps the earlier version, so a mistake can be undone from the Revisions tab.</li>
<li><strong>Say what you changed.</strong> The Revision log message box in the right-hand column is a sentence for whoever edits next, e.g. “Corrected the dates in the Bungalows gallery.”</li>
<li><strong>Work on a copy when it’s a big change.</strong> A new exhibition starts unpublished: only signed-in editors can see it until you switch Published on.</li>
</ul>
HTML),
  $shot('03-save-light.png', 'The top right of the editing form: the Published switch, the Save and Preview buttons, and in the right-hand column the Revision log message box and the URL alias, numbered 1 to 5.', '<ol><li>Published: off keeps the page to signed-in editors.</li><li>Save.</li><li>Preview: see your changes before saving.</li><li>Revision log message: a sentence on what you changed.</li><li>URL alias: the page’s address.</li></ol>'),
]];

$sections[] = ['title' => 'How an exhibition is put together', 'blocks' => [
  $text(NULL, '<p>Every online exhibition is one Modular page with its Mode set to Exhibition. The page holds a title page and a list of galleries; each gallery holds the entries, pictures, sound and text visitors read in order.</p>'),
  $flow(NULL, [
    ['The exhibition page', 'Mode: Exhibition. Its title, intro and the fields in the Title page group make the opening screen.', 'start'],
    ['Galleries', 'Under Sections, one “Exhibition: Gallery” for each room of the exhibition. Each has a title, an opening, an optional lead image and a Display (Story, Wall, Timeline or Timeline context).', 'step'],
    ['What a gallery holds', 'Under the gallery’s Content: entries (a person, an object or an event), images, image groups, audio clips, readings and catalog records, in the order visitors meet them.', 'step'],
    ['Inside an entry', 'An entry has its own Content too, so a person can have their portrait, a clip and a catalog record together.', 'step'],
  ], 'The table of contents, gallery numbers and the next-gallery links are made for you from the gallery and entry headings.'),
]];

$sections[] = ['title' => 'Create a new exhibition', 'blocks' => [
  $flow(NULL, [
    ['Add a Modular page', 'In the admin menu, Content, then Add content, then Modular.', 'start'],
    ['Set Mode to Exhibition first', 'Mode is the first field. Pick Exhibition before anything else: the groups an exhibition uses appear once you do, each closed until you select its heading.', 'step'],
    ['Title and Intro', 'The title is the exhibition’s name. The intro is one or two sentences that invite visitors in.', 'step'],
    ['Fill in the Title page group', 'See “The title page” below. Only the fields you need: empty ones simply don’t show.', 'step'],
    ['Add a first gallery', 'Under Sections, Add Section, then Exhibition: Gallery. Give it a title and a Display, then add its content.', 'step'],
    ['Set the address', 'In the right-hand column, URL alias: /v2/special/exhibitions/ followed by a short name, e.g. /v2/special/exhibitions/sugar.', 'step'],
    ['Save, still unpublished', 'Leave Published off and choose Save. Then look at it on the site, at phone size too.', 'step'],
    ['Ready?', 'When it reads well and the checklist at the end of this page is done, switch Published on and save.', 'question'],
  ]),
  $shot('01-start-light.png', 'The top of the editing form: Mode set to Exhibition, then the Title and Intro text fields, numbered 1 to 3.', '<ol><li>Mode: choose Exhibition before anything else.</li><li>Title: the exhibition’s name.</li><li>Intro text: one or two sentences that invite visitors in.</li></ol>'),
  $text(NULL, '<p>Fields for other kinds of page (Hours, Map search, Guide owner, Subjects) can be left empty on an exhibition.</p>', 'callout'),
]];

$sections[] = ['title' => 'The title page', 'blocks' => [
  $text(NULL, '<p>The first screen of an exhibition. Its fields are together in the Title page group, under Mode, Title and Intro, which appears only when Mode is Exhibition. It starts closed: select its heading to open it. Sections come right after it, and the rest of the form below them: the Physical exhibition, Exhibitions page and Images groups, each closed. Category and Authorized editors are in Listing and access, in the right-hand column. Most fields are optional.</p>'),
  $shot('02-title-page-light.png', 'The Title page group, open, with its Title page label, Exhibition subtitle and Exhibition title style fields, numbered 1 to 4.', '<ol><li>The Title page group: select its heading to open or close it.</li><li>Title page label.</li><li>Exhibition subtitle.</li><li>Exhibition title style.</li></ol>'),
  $accordion(NULL, [
    ['Title page label', '<p>The small word over the title. Leave it empty for “Exhibition”. A program page might use “Fellowship” or “Research grant”.</p>'],
    ['Exhibition subtitle', '<p>The line under the title.</p>'],
    ['Exhibition title style', '<p>The typeface of the title: <strong>Serif</strong> (Playfair Display, an art-book display face) or <strong>Sans</strong> (the site’s own display type, plain and documentary). Empty means Serif.</p>'],
    ['Title image', '<p>The picture the title page opens on. It is also the exhibition’s picture on the Exhibitions page, and on cards elsewhere on the site unless Card picture (in the Images group, below Sections) has one of its own. Choose a picture that still reads when cropped wide. Its alt text comes from the media item, so describe what it shows there.</p>'],
    ['Frame the cover', '<p>Turn this on when the title image looks soft blown up to fill the screen: it is shown whole, at its own scale, over a blurred wash of itself.</p>'],
    ['Key facts', '<p>One fact per line as “Label: value”, e.g. “Curated by: Special Collections”. They show in a row on the title page. Three or four read best.</p>'],
    ['Main button', '<p>An optional button on the title page, e.g. to an application form on a program page. Most exhibitions leave it empty.</p>'],
    ['Exhibition credit line', '<p>The collection and the funder, as you would print them on a gallery wall.</p>'],
    ['Exhibition year', '<p>Shown as a tile under the credit line, e.g. the year the exhibition opened.</p>'],
    ['Exhibition prompt', '<p>The line that points visitors to the galleries. Leave it empty for “Choose a gallery from the table of contents to begin.”</p>'],
    ['Open biographies with each clip', '<p>For exhibitions of short clips: on a computer, a speaker’s biography opens beside the transcript when the clip opens. On phones it stays a button.</p>'],
  ]),
  $accordion('Cover label', [
    ['What it is', '<p>A small museum-style label for the title image: what the picture is, who made it, when, its medium, and a link to its record. Its fields are in the Cover label group inside the Title page group, just after the title image; select Cover label to open it. The label shows only when its title is filled.</p>'],
    ['The five fields', '<ul><li><strong>Title:</strong> the picture’s title.</li><li><strong>Maker:</strong> who made it, with their dates, e.g. John James Audubon (1785–1851).</li><li><strong>Date:</strong> when it was made, e.g. 1827–1838.</li><li><strong>Medium:</strong> its medium or edition, e.g. Folio edition, plate 21.</li><li><strong>Record link:</strong> the picture’s own page online, e.g. its Louisiana Digital Library record.</li></ul>'],
  ]),
]];

$sections[] = ['title' => 'Galleries', 'blocks' => [
  $text(NULL, '<p>Each gallery is one “Exhibition: Gallery” under Sections. Drag the rows to reorder galleries; choose Edit on a row to open it, and Collapse to close it again.</p>'),
  $shot('04-sections-light.png', 'The Sections list of an exhibition: one row per gallery, each with a drag handle at the left and an Edit button at the right, numbered 1 and 2.', '<ol><li>Drag a gallery by its handle to move it.</li><li>Edit opens the gallery’s settings and content.</li></ol>'),
  $shot('05-gallery-light.png', 'An open gallery: its Gallery title field and the Opening choices (Cover, Full screen then pan, Compact), numbered 1 and 2.', '<ol><li>Gallery title: its heading and its line in the table of contents.</li><li>Opening: how the gallery begins.</li></ol>'),
  $accordion(NULL, [
    ['Gallery title and anchor', '<p>The title is the gallery’s heading and its line in the table of contents. The anchor is the short name in its web address (…#featherwork); leave it empty to use the title. Change an anchor only if you know nothing links to it.</p>'],
    ['Opening', '<ul><li><strong>Cover:</strong> the gallery opens on its lead image, with the title and opening text on it.</li><li><strong>Full screen, then pan:</strong> the lead image first without text, then the text below it.</li><li><strong>Compact:</strong> a shorter band above the title, for galleries that are mostly text.</li></ul><p>Without a lead image, Cover and Full screen look the same.</p>'],
    ['Lead image and its options', '<p>A full-width picture at the top of the gallery. Without a caption it is decoration and is not read aloud, so don’t use a picture the gallery depends on. With a caption it is described by its alt text and opens full screen.</p><ul><li><strong>Keep in view when cropped:</strong> which part to keep (top, bottom, left, right) when the screen crops it.</li><li><strong>Show whole image:</strong> uncropped and centered, for plates on white paper and tall pictures.</li><li><strong>Mirror lead image:</strong> flips it left to right.</li></ul>'],
    ['Display', '<ul><li><strong>Story:</strong> the entries one after another, to read through.</li><li><strong>Wall:</strong> the entries’ first pictures side by side, like a hang in a gallery; each opens full screen with its caption and text.</li><li><strong>Timeline:</strong> the exhibition’s map. Every dated entry in the exhibition becomes a mark on it.</li><li><strong>Timeline context:</strong> a gallery of background events. It leaves the table of contents, and its dated entries show behind the timeline instead.</li></ul>'],
    ['Mark and Sheet size', '<p><strong>Mark:</strong> a one-color logo over the gallery’s title, e.g. a radio station’s call sign, as SVG or PNG. <strong>Sheet size:</strong> for walls of prints or maps, the sheet’s height × width in inches, e.g. “40 × 27”, to draw it to scale beside the other galleries’ sheets.</p>'],
    ['Hide from the table of contents', '<p>For a gallery that should be on the page but not listed in the table of contents.</p>'],
  ]),
]];

$sections[] = ['title' => 'What goes in a gallery', 'blocks' => [
  $text(NULL, '<p>Under a gallery’s Content, choose Add Block and pick one of these. Their order in the form is their order on the page.</p>'),
  $accordion(NULL, [
    ['Exhibition: Entry', '<p>A person, an object or an event, with its own heading and its own Content.</p><ul><li><strong>Heading:</strong> e.g. “Francisco Hernández (1514-1587)”. Life dates in the heading show on the biography’s card.</li><li><strong>Date:</strong> e.g. 1953, 1953-06-20, or a range with a slash, 1941/1945. A date puts the entry on the exhibition’s timeline.</li><li><strong>Role</strong> and <strong>Summary:</strong> a few words and two sentences for the biography’s card.</li><li><strong>Biography:</strong> the full text; long ones fold after their opening lines.</li></ul>'],
    ['Exhibition: Image', '<p>One picture with its caption. Choose the picture from the media library; its alt text is part of the media item, so check it says what the picture shows. Captions name what it is and where it comes from: maker, title, date, collection. Leave the advanced fields (focus on part of the image, line up with the next image) to the exhibition’s builder unless you know you need them.</p>'],
    ['Exhibition: Image group', '<p>Two or more images shown together, with an optional heading and one caption for the group.</p>'],
    ['Exhibition: Audio', '<p>A short clip: MP3 or M4A, a title, and the speaker and date (“John P. O’Neill, interviewed 2011”). <strong>A transcript is required</strong>: people who can’t hear the clip read it instead, and it lights up phrase by phrase as the clip plays.</p>'],
    ['Exhibition: Reading', '<p>A book or article for further reading. Kind: book or article. Type the title without quotes or italics; the site adds them. Add a link to the catalog record or the article when there is one.</p>'],
    ['Exhibition: Catalogue record', '<p>An item’s catalog description, as in the catalog: title, imprint, format and references.</p>'],
  ]),
]];

$sections[] = ['title' => 'On the Exhibitions page', 'blocks' => [
  $text(NULL, '<p>The Exhibitions page lists every exhibition with its title image, title and subtitle. A few fields on the exhibition decide how it appears there. They are in two groups below Sections: Exhibitions page and Physical exhibition.</p>'),
  $accordion(NULL, [
    ['Exhibitions showcase', '<p><strong>Featured</strong> comes first, with a label, e.g. while a related physical exhibition is on. Empty means <strong>Listed</strong>. <strong>Not listed</strong> keeps it off the page.</p>'],
    ['Why it is featured', '<p>One short line shown with the Featured label, e.g. “On view in Hill Memorial Library through March 6”.</p>'],
    ['Physical exhibition', '<p>When the online exhibition accompanied a show in the building: <strong>Physical exhibition note</strong> is one short sentence, e.g. “Physical exhibition under the same name debuted on May 23, 2011, at Hill Memorial Library.” <strong>Physical exhibition post</strong> links the blog post about the show; its on-view dates can feature the exhibition while the show is on.</p>'],
  ]),
]];

$sections[] = ['title' => 'Accessibility', 'blocks' => [
  $text(NULL, <<<'HTML'
<ul>
<li><strong>Alt text on every picture</strong> that carries meaning, written in the media item: what the picture shows, in a sentence. Don’t start with “Image of”.</li>
<li><strong>A transcript for every clip.</strong> The form won’t save an audio block without one.</li>
<li><strong>Captions say what and where from.</strong> Maker, title, date and collection, so the picture can be found again.</li>
<li><strong>Headings describe.</strong> Gallery titles and entry headings become the table of contents, so each should make sense on its own.</li>
<li><strong>Links say where they go.</strong> “The 1853 yellow fever map”, not “click here”.</li>
<li><strong>Leave the styling to the site.</strong> Don’t add colors, bold headings or spacing by hand: the exhibition design does that, and hand styling can break contrast for some readers.</li>
</ul>
HTML),
]];

$sections[] = ['title' => 'Before you publish', 'blocks' => [
  $text(NULL, <<<'HTML'
<ol>
<li>Preview, then open the saved page on the site and read it through, every gallery.</li>
<li>Look at it on a phone, or with the browser window made narrow.</li>
<li>Check the table of contents: every gallery and entry heading reads well there.</li>
<li>Open a few pictures full screen and play a few clips with their transcripts.</li>
<li>Check the URL alias, the title image and the Exhibitions showcase choice.</li>
<li>Write a revision log message, switch Published on and save.</li>
</ol>
HTML),
  $text(NULL, '<p>Questions or something that looks wrong on the page? Ask the guide owner listed at the top of this page.</p>', 'callout'),
]];

// End of sections. ---------------------------------------------------------

$block_count = 0;
foreach ($sections as $item) {
  $block_count += count($item['blocks']);
}
$fingerprint = substr(sha1(json_encode([$intro, $sections], JSON_THROW_ON_ERROR)), 0, 12);
$log_prefix = 'palefire_guide_editing_exhibitions.php build';
$shot_count = 0;
foreach ($sections as $item) {
  foreach ($item['blocks'] as $block) {
    $shot_count += (int) ($block['kind'] === 'shot');
  }
}
$log_message = "$log_prefix $fingerprint";

// What's there now. --------------------------------------------------------

$storage = \Drupal::entityTypeManager()->getStorage('node');
$found = \Drupal::entityQuery('node')->accessCheck(FALSE)
  ->condition('type', 'modular_page')
  ->condition('title', $title)
  ->range(0, 1)->execute();
$node = $found ? $storage->load((int) reset($found)) : NULL;
$prefix = $apply ? '' : '[dry run] ';

echo "Text format: $format" . PHP_EOL;
echo 'Content: ' . count($sections) . " sections, $block_count blocks ($shot_count screenshots), build $fingerprint." . PHP_EOL;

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
  $taken = \Drupal::service('path_alias.manager')->getPathByAlias($alias);
  if ($taken !== $alias) {
    echo "Skipped: $alias is already used by $taken. Pass path=<alias>." . PHP_EOL;
    return;
  }
  echo "{$prefix}Create '$title' as an unpublished guide page at $alias." . PHP_EOL;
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

// The Image media type and its source field (as the exhibition scripts).
$media_type = NULL;
foreach (\Drupal::entityTypeManager()->getStorage('media_type')->loadMultiple() as $candidate) {
  if ($candidate->getSource()->getPluginId() === 'image' && ($media_type === NULL || $candidate->id() === 'image')) {
    $media_type = $candidate;
  }
}
if (!$media_type) {
  throw new \RuntimeException('No Image media type found.');
}
$source_field = $media_type->getSource()->getConfiguration()['source_field'];
/** @var \Drupal\Core\File\FileSystemInterface $fs */
$fs = \Drupal::service('file_system');
$destination = 'public://guides/editing-exhibitions';
$fs->prepareDirectory($destination, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);

// One media item per screenshot and hash, reused when it exists.
$media = function (array $block) use ($shots_dir, $fs, $destination, $media_type, $source_field): int {
  $name = 'Editing exhibitions: ' . pathinfo($block['file'], PATHINFO_FILENAME) . ' ' . $block['hash'];
  $existing = \Drupal::entityQuery('media')->accessCheck(FALSE)
    ->condition('bundle', $media_type->id())->condition('name', $name)->range(0, 1)->execute();
  if ($existing) {
    return (int) reset($existing);
  }
  $path = $shots_dir . '/' . $block['file'];
  $uri = $fs->copy($path, $destination . '/' . $block['file'], FileExists::Rename);
  $file = File::create(['uri' => $uri, 'status' => 1]);
  $file->save();
  [$width, $height] = getimagesize($path) ?: [NULL, NULL];
  $item = Media::create([
    'bundle' => $media_type->id(),
    'name' => $name,
    'status' => 1,
    $source_field => [
      'target_id' => $file->id(),
      'alt' => $block['alt'],
      'width' => $width,
      'height' => $height,
    ],
  ]);
  $item->save();
  echo "Imported {$block['file']} as media {$item->id()}" . PHP_EOL;
  return (int) $item->id();
};

$to_paragraph = function (array $block) use ($html, $keep, $media): Paragraph {
  if ($block['kind'] === 'shot') {
    $figure = Paragraph::create([
      'type' => 'exhibit_figure',
      'field_figure_image' => ['target_id' => $media($block)],
      'field_figure_caption' => $html($block['caption']),
      'field_figure_layout' => 'center',
    ]);
    return Paragraph::create([
      'type' => 'exhibit_gallery',
      'field_gallery_items' => [$figure],
    ]);
  }
  if ($block['kind'] === 'flow') {
    $children = [];
    foreach ($block['steps'] as [$step_title, $note, $kind]) {
      $children[] = Paragraph::create($keep([
        'type' => 'guide_flow_step',
        'field_item_title' => $step_title,
        'field_flow_note' => $note !== '' ? $html('<p>' . htmlspecialchars($note, ENT_NOQUOTES) . '</p>') : NULL,
        'field_flow_kind' => $kind,
        'field_flow_branch_tone' => 'plain',
      ]));
    }
    return Paragraph::create($keep([
      'type' => 'guide_flow',
      'field_block_title' => $block['heading'],
      'field_flow_steps' => $children,
      'field_flow_caption' => $block['caption'] !== '' ? $html('<p>' . htmlspecialchars($block['caption'], ENT_NOQUOTES) . '</p>') : NULL,
    ]));
  }
  if ($block['kind'] === 'accordion') {
    $children = [];
    foreach ($block['items'] as [$item_title, $body]) {
      $children[] = Paragraph::create([
        'type' => 'accordion_item',
        'field_item_title' => $item_title,
        'field_block_body' => $html($body),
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
  'path' => ['alias' => $alias],
];
if (isset($node_fields['field_modular_type'])) {
  $values['field_modular_type'] = 'guide';
}
if (isset($node_fields['field_intro'])) {
  $values['field_intro'] = $html($intro);
}

// Owner: Kyle Tanglao's Staff node, so "ask the guide owner" has a name.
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

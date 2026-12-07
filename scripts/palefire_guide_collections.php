<?php

/**
 * @file
 * Guide pages for three of the collections in "Yours to Explore" on the
 * Special Collections homepage, as unpublished Modular pages in guide mode:
 * the Louisiana and Lower Mississippi Valley Collections, the Book
 * Collections and University Archives. Each says what is in the collection,
 * how to find something in it, and how to see it at Hill or get a copy.
 *
 *   drush php:script scripts/palefire_guide_collections.php
 *   drush php:script scripts/palefire_guide_collections.php -- apply=1
 *
 * Then review the guides, resolve the [Editor: …] notes and publish them, and
 * put them in the homepage's section in place of the collection pages:
 *
 *   drush php:script scripts/palefire_guide_collections.php -- swap=1
 *   drush php:script scripts/palefire_guide_collections.php -- swap=1 apply=1
 *   drush cr
 *
 * Without apply=1 it only checks and reports what it would do.
 *
 * Unlike palefire_guide_special_programs.php, nothing is retired: the
 * collection pages keep their addresses. The LLMVC and Book Collections
 * pages are exhibitions of highlights, and each guide ends with a link to
 * its own. University Archives' page (a landing page of four links) stays
 * too, until an editor decides otherwise.
 *
 * Optional arguments after "--":
 *   apply=1               Make the change.
 *   only=<slug>           One guide: llmvc, book-collections or
 *                         university-archives.
 *   swap=1                Instead of creating the guides: for each published
 *                         guide, swap its collection page for it in "Yours to
 *                         Explore" on the homepage. A guide not yet published
 *                         is skipped.
 *   page=<alias>          The homepage for swap=1 (default /v2/special).
 *   format=<text format>  Text format for the guides' text (default: the
 *                         WYSIWYG format).
 *
 * Text is from the collection pages, the old University Archives page
 * (lib.lsu.edu/special/archives) and How to Use Special Collections, checked
 * live 2026-12-07. What still needs Special Collections to confirm is an
 * [Editor: …] note.
 *
 * Each guide gets its collection page's Background image and cover, so the
 * homepage's spread shows the same photo and object label after the swap.
 * The row's figure and note in data/special-ledger.json stay keyed by the
 * collection page's path; the file's "moved" list maps each guide's path to
 * it.
 *
 * Creates up to three Modular pages, UNPUBLISHED, owned by Kyle Tanglao when
 * a Staff node with that name exists. A guide whose alias is taken is
 * skipped.
 */

declare(strict_types=1);

use Drupal\field\Entity\FieldConfig;
use Drupal\node\Entity\Node;
use Drupal\node\NodeInterface;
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

// slug => [title, collection page]. The guide is at /v2/special/guides/<slug>
// and has its collection page's title, which the homepage's index shows.
$collections = [
  'llmvc' => ['Louisiana and Lower Mississippi Valley Collections', '/v2/special/llmvc'],
  'book-collections' => ['Book Collections', '/v2/special/bookcollections'],
  'university-archives' => ['University Archives', '/v2/special/universityarchives'],
];
if (isset($args['only'])) {
  if (!isset($collections[$args['only']])) {
    throw new \RuntimeException("Unknown only={$args['only']}: use " . implode(', ', array_keys($collections)) . '.');
  }
  $collections = [$args['only'] => $collections[$args['only']]];
}
$guide_alias = fn (string $slug) => "/v2/special/guides/$slug";
$section_titles = ['Yours to Explore', 'What Hill Holds'];

$aliases = \Drupal::service('path_alias.manager');
$nodes = \Drupal::entityTypeManager()->getStorage('node');
$node_at = function (string $path_alias) use ($aliases, $nodes): ?NodeInterface {
  $path = $aliases->getPathByAlias($path_alias);
  $node = preg_match('#^/node/(\d+)$#', $path, $m) ? $nodes->load((int) $m[1]) : NULL;
  return $node instanceof NodeInterface ? $node : NULL;
};
$pending = function (NodeInterface $node) use ($nodes): void {
  $latest = $nodes->getLatestRevisionId($node->id());
  if ($latest && (int) $latest !== (int) $node->getRevisionId()) {
    throw new \RuntimeException("node/{$node->id()} (“{$node->label()}”) has a newer draft (revision $latest). Publish or discard it first.");
  }
};

// Swap the guides into the homepage's section. -----------------------------

if (($args['swap'] ?? '') === '1') {
  $home_alias = '/' . trim($args['page'] ?? '/v2/special', '/');
  $home = $node_at($home_alias);
  if (!$home || !$home->hasField('field_scroll_section')) {
    throw new \RuntimeException("No Modular page at $home_alias.");
  }
  $pending($home);

  // Collection page => guide, for each published guide.
  $page_to_guide = [];
  foreach ($collections as $slug => [$title, $page_alias]) {
    $guide = $node_at($guide_alias($slug));
    if (!$guide || !$guide->hasField('field_modular_type') || $guide->get('field_modular_type')->value !== 'guide') {
      echo "Skipped $title: no guide at {$guide_alias($slug)}. Create it first (apply=1 without swap)." . PHP_EOL;
      continue;
    }
    if (!$guide->isPublished()) {
      echo "Skipped $title: the guide (node/{$guide->id()}) is not published yet. Review and publish it first." . PHP_EOL;
      continue;
    }
    $page = $node_at($page_alias);
    if (!$page) {
      echo "Skipped $title: no page at $page_alias." . PHP_EOL;
      continue;
    }
    $page_to_guide[(int) $page->id()] = [(int) $guide->id(), $title];
  }
  if (!$page_to_guide) {
    echo 'Nothing to swap.' . PHP_EOL;
    return;
  }

  $changed = NULL;
  foreach ($home->get('field_scroll_section') as $delta => $item) {
    $section = $item->entity;
    if (!$section instanceof Paragraph || !$section->hasField('field_tiles') || !$section->hasField('field_section_title')
      || !in_array(trim((string) $section->get('field_section_title')->value), $section_titles, TRUE)) {
      continue;
    }
    $tiles = $section->get('field_tiles')->getValue();
    foreach ($tiles as $i => $tile) {
      $id = (int) ($tile['target_id'] ?? 0);
      if (isset($page_to_guide[$id])) {
        [$guide_id, $title] = $page_to_guide[$id];
        $tiles[$i] = ['target_id' => $guide_id];
        $changed = [$delta, $section, $tiles];
        echo ($apply ? 'Swapping' : 'Dry run: would swap') . " $title's page (node/$id) for its guide (node/$guide_id) in “{$section->get('field_section_title')->value}”." . PHP_EOL;
      }
    }
    break;
  }
  if (!$changed) {
    echo "Nothing to swap on $home_alias: its collections section already lists the guides, or has no such section." . PHP_EOL;
    return;
  }
  if (!$apply) {
    echo 'Run again with -- swap=1 apply=1.' . PHP_EOL;
    return;
  }
  [$delta, $section, $tiles] = $changed;
  $section->set('field_tiles', $tiles);
  $section->setNewRevision(TRUE);
  $section->save();
  $home->get('field_scroll_section')->set($delta, [
    'target_id' => $section->id(),
    'target_revision_id' => $section->getRevisionId(),
  ]);
  $home->setNewRevision(TRUE);
  $home->setRevisionLogMessage('Collection guides in Yours to Explore, in place of the collection pages (palefire_guide_collections.php swap=1).');
  $home->save();
  echo 'Done. The homepage lists the guides; the collection pages are unchanged. Run: drush cr' . PHP_EOL;
  return;
}

// Create the guides. ---------------------------------------------------------

foreach (['guide_section', 'guide_text', 'guide_stats', 'guide_stat', 'guide_flow', 'guide_flow_step', 'guide_accordion', 'accordion_item'] as $id) {
  if (!\Drupal::entityTypeManager()->getStorage('paragraphs_type')->load($id)) {
    throw new \RuntimeException("Paragraph type '$id' not found. Run palefire_guide_setup.php and palefire_guide_blocks_setup.php first.");
  }
}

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
echo "Text format: $format" . PHP_EOL;

// Block helpers (same shapes as palefire_guide_special_programs.php). ------

$html = fn (string $markup) => ['value' => trim($markup), 'format' => $format];
$keep = fn (array $values) => array_filter($values, fn ($v) => $v !== NULL);

$text = fn (?string $heading, string $body, string $style = 'default') => Paragraph::create($keep([
  'type' => 'guide_text',
  'field_block_title' => $heading,
  'field_block_body' => $html($body),
  'field_text_style' => $style,
]));

$stats = function (?string $heading, array $items) use ($keep): Paragraph {
  $children = [];
  foreach ($items as [$value, $label]) {
    $children[] = Paragraph::create([
      'type' => 'guide_stat',
      'field_stat_value' => $value,
      'field_stat_label' => $label,
    ]);
  }
  return Paragraph::create($keep([
    'type' => 'guide_stats',
    'field_block_title' => $heading,
    'field_stat_items' => $children,
  ]));
};

// Steps: [title, note, kind (start|step)].
$flow = function (?string $heading, array $steps, string $caption = '') use ($html, $keep): Paragraph {
  $children = [];
  foreach ($steps as [$step_title, $note, $kind]) {
    $children[] = Paragraph::create($keep([
      'type' => 'guide_flow_step',
      'field_item_title' => $step_title,
      'field_flow_note' => $note !== '' ? $html('<p>' . $note . '</p>') : NULL,
      'field_flow_kind' => $kind,
      'field_flow_branch_tone' => 'plain',
    ]));
  }
  return Paragraph::create($keep([
    'type' => 'guide_flow',
    'field_block_title' => $heading,
    'field_flow_steps' => $children,
    'field_flow_caption' => $caption !== '' ? $html('<p>' . $caption . '</p>') : NULL,
  ]));
};

$accordion = function (?string $heading, array $items, string $intro = '') use ($html, $keep): Paragraph {
  $children = [];
  foreach ($items as [$item_title, $body]) {
    $children[] = Paragraph::create([
      'type' => 'accordion_item',
      'field_item_title' => $item_title,
      'field_block_body' => $html($body),
    ]);
  }
  return Paragraph::create($keep([
    'type' => 'guide_accordion',
    'field_block_title' => $heading,
    'field_block_intro' => $intro !== '' ? $html($intro) : NULL,
    'field_accordion_items' => $children,
  ]));
};

$section = function (string $heading, array $blocks, string $theme = 'light'): Paragraph {
  $values = [
    'type' => 'guide_section',
    'field_section_title' => $heading,
    'field_guide_blocks' => array_values(array_filter($blocks)),
  ];
  if (FieldConfig::loadByName('paragraph', 'guide_section', 'field_section_theme')) {
    $values['field_section_theme'] = $theme;
  }
  return Paragraph::create($values);
};

$search = fn (string $q) => '/v2/search?q=' . rawurlencode($q) . '&amp;mode=special';
$ask = fn (string $lead) => $text(NULL, '<p>' . $lead . ' <a href="/v2/special#ask-question">Ask Special Collections</a>, or email <a href="mailto:special@lsu.edu">special@lsu.edu</a>.</p>', 'callout');

// The same for every collection: how to see it at Hill or get a copy, from
// How to Use Special Collections.
$use = fn (string $what) => $section('See it at Hill, or get a copy', [
  $text(NULL, <<<HTML
<p>Nothing in Special Collections leaves the building, and $what is open to everyone: you don’t need to be affiliated with LSU. Every request starts from the item’s record in the catalog.</p>
HTML),
  $flow('See it in the Reading Room', [
    ['Make an account', 'Sign in to your <a href="https://specialcollections.lib.lsu.edu/RemoteAuth/aeon.dll">Special Collections account</a>: LSU people with single sign-on, everyone else as a Guest.', 'start'],
    ['Request each item', 'From its catalog record, choose Request Item. One request for each box or volume, with the box number from the finding aid; up to 10 open at once.', 'step'],
    ['Book a visit', 'Appointments aren’t required, but with one your materials are waiting when you arrive.', 'step'],
    ['Read it at Hill', 'Staff bring the materials to you in the <a href="/v2/special/readingroom">Reading Room</a>.', 'step'],
  ]),
  $text('Or order a digital copy', <<<'HTML'
<p>From the same Request Item form, choose “Switch to Duplication Order Form” and describe exactly what to copy. Scans are 50 cents an item ($1 at high resolution), plus a $10 fee for each order; staff approve every copy and email an invoice, then the copies.</p>
HTML),
  $text(NULL, '<p>Step by step, with screenshots: <a href="/v2/special/guides/special-collections">How to Use Special Collections</a>. Coming in person? <a href="/v2/special/guides/parking-hill-memorial-library">Parking and travel to Hill Memorial Library</a>.</p>'),
]);

// The guides. Built in closures, so a guide that is skipped creates no
// paragraphs. ----------------------------------------------------------------

$guides = [
  'llmvc' => [
    'intro' => '<p>Papers of families, plantations, merchants and politicians, with books, maps, newspapers, sheet music and nearly a quarter of a million photographs, from the French and Spanish colonial years to today: the largest gathering of materials on Louisiana and the Lower Mississippi Valley anywhere, and all of it open to read at Hill Memorial Library.</p>',
    'sections' => fn () => [
      $section('What’s in the collections', [
        $stats(NULL, [
          ['5,000+', 'Manuscript groups'],
          ['10 million+', 'Manuscript items'],
          ['250,000+', 'Photographs'],
          ['50,000+', 'Books, maps, newspapers and other published items'],
        ]),
        $accordion(NULL, [
          ['Manuscripts', <<<'HTML'
<p>The papers of individuals and families, the records of plantations, merchants and financial institutions, and the files of political, social and labor organizations. They cover the valley from Memphis to New Orleans, and are especially strong for Natchez, St. Francisville, Baton Rouge and New Orleans, from the colonial years to large 20th-century collections. A leading source on the antebellum plantation, the Civil War and the Reconstruction South.</p>
HTML],
          ['Books, maps and sheet music', <<<'HTML'
<p>Books, periodicals, maps, state documents, sheet music and recordings from the 17th century to today. Especially strong in plantation life, Civil War-era Louisiana, state and local politics, Louisiana fiction and poetry, and early travel accounts of French colonial North America.</p>
HTML],
          ['Photographs', <<<'HTML'
<p>From a daguerreotype of Varina Davis made around 1845 to recent work. Many photographs are in family and business papers; there are also whole studio collections: the Norman Studio (Natchez), Andrew D. Lytle (Baton Rouge), George François Mugnier (New Orleans), Fonville Winans (Baton Rouge) and Donn Young (New Orleans). More than 20 photograph collections can be seen, in part, on the <a href="https://louisianadigitallibrary.org/">Louisiana Digital Library</a>.</p>
HTML],
          ['Political papers', '<p>Papers of elected officials at the state and national levels, among them Huey Long, Russell Long and other members of the Long family, and Senators J. Bennett Johnston and John Breaux, with collections on party politics, consultants, staff and lobbying groups. Search by name, for example <a href="' . $search('Russell Long') . '">Russell Long</a>.</p>'],
          ['Louisiana newspapers', <<<'HTML'
<p>Louisiana newspapers collected since the 1930s, historical and current, with preservation microfilm from the 1940s. <a href="/v2/special/guides/louisiananewspapers">Louisiana Newspapers</a> lists what we hold, parish by parish, and where to read it.</p>
HTML],
        ], '<p>The collections in five parts. Each is searched the same way.</p>'),
      ]),
      $section('Find what you need', [
        $flow(NULL, [
          ['Search', 'Search <a href="/v2/search?mode=special">Combined Search</a>: catalog records and finding aids together. Try a family, a place, a business or a person.', 'start'],
          ['Read the finding aid', 'A manuscript collection’s finding aid describes it box by box and folder by folder.', 'step'],
          ['Note the box', 'Write down the collection’s name and number and the box you need: that is what you request.', 'step'],
        ], 'Not sure where to start? Ask: a librarian can suggest collections before you search.'),
        $text('Other places to look', <<<'HTML'
<ul>
<li><a href="https://guides.lib.lsu.edu/Louisiana-History">Louisiana History Research Tools</a>: the published reference works most used for people and places in Louisiana history.</li>
<li><a href="https://louisianadigitallibrary.org/">Louisiana Digital Library</a>: photographs and documents from the collections, online.</li>
<li><a href="/v2/special/guides/book-collections">Book Collections</a>: the rest of Special Collections’ rare books.</li>
</ul>
HTML),
      ]),
      $use('the LLMVC'),
      $section('More about the collections', [
        $text(NULL, '<p>See the collections’ highlights, from a 1718 map of Louisiana to Fonville Winans’s photographs: <a href="/v2/special/llmvc">Louisiana and Lower Mississippi Valley Collections</a>.</p>'),
        $text(NULL, '<p>The LLMVC is built on gifts, and welcomes manuscripts, printed materials and photographs in its collecting areas. See <a href="/v2/special/guides/donating-materials">Donating Materials to Special Collections</a>.</p>'),
        $ask('Questions about the collections?'),
      ]),
    ],
  ],

  'book-collections' => [
    'intro' => '<p>More than 150,000 books for study and teaching, from the first books printed in Europe to comic books, with natural history and scientific illustration a particular strength. Every one is in the catalog, and every one can be read at Hill Memorial Library.</p>',
    'sections' => fn () => [
      $section('What’s in the collections', [
        $stats(NULL, [
          ['150,000+', 'Books'],
          ['25,000+', 'Titles in the Rare Book Collection'],
          ['15th century', 'The earliest printed books'],
          ['125+', 'Medieval and Renaissance manuscript facsimiles'],
        ]),
        $accordion(NULL, [
          ['Rare Book Collection', '<p>European printing from the 15th century on: the history of books and printing, 18th-century British literature, Christianity, travel and exploration, fine printing and book arts, and the history of slavery. Highlights include incunables, Shakespeare’s Second Folio (1632), the <a href="' . $search('Kelmscott Chaucer') . '">Kelmscott Chaucer</a> and the <em>Description de l’Égypte</em>.</p>'],
          ['E. A. McIlhenny Natural History Collection', '<p>Botanical and ornithological illustration: the double elephant folio of Audubon’s <em>Birds of America</em> and original Audubon drawings, Catesby, Gould, Lear, a complete run of <em>Curtis’s Botanical Magazine</em> and Margaret Stones’s watercolors of the flora of Louisiana.</p>'],
          ['Wyatt Houston Day Collection of Poetry by African Americans', '<p>More than 800 items, from Phillis Wheatley’s <em>Poems</em> (1787) through Paul Laurence Dunbar and the Harlem Renaissance.</p>'],
          ['Andrei Codrescu Collection of Outsider Literature', '<p>About 5,000 volumes of late 20th-century fiction and poetry, many from small presses.</p>'],
          ['Civil War fiction and children’s books', '<p>The David Madden Collection of Civil War Fiction (published after 1950) and the Michael Lehman Williamson Collection of more than 900 Civil War books for young people.</p>'],
          ['Laughlin Collection', '<p>More than 30,000 items from the library of the photographer Clarence John Laughlin: science fiction, fantasy and mystery, art and book design, photography, spiritualism, surrealism and the occult.</p>'],
          ['Sherlock Holmes and comic books', '<p>The Russell Mann Sherlock Holmes Research Collection, and the Bowlus Comic Book Collection of more than 7,000 comic books, many from the Silver Age.</p>'],
          ['Games, Lincoln and crayfish', '<p>The Gladney Chess Collection, the Carriere Collection of Poker and Hoyle, the Judge Warren Jones Lincoln Collection, and the Rhoades Crayfish Collection, four centuries of scientific writing on crayfish.</p>'],
        ], '<p>The named collections. Many rare books on Louisiana are in the <a href="/v2/special/guides/llmvc">Louisiana and Lower Mississippi Valley Collections</a>.</p>'),
      ]),
      $section('Find a book', [
        $flow(NULL, [
          ['Search', 'Search <a href="/v2/search?mode=special">Combined Search</a> by title, author or subject. Every book in Special Collections is in the catalog.', 'start'],
          ['Open the record', 'The record says which collection the book belongs to and gives its call number.', 'step'],
          ['Request it', 'Choose Request Item from the record, to read it at Hill or to order a copy of some pages.', 'step'],
        ]),
        $text('Browse by subject', <<<'HTML'
<p>The <a href="https://guides.lib.lsu.edu/rarebooks/book-history">Guide to Rare Books</a> keeps checklists of rare books in selected subjects, among them the <a href="https://guides.lib.lsu.edu/rarebooks/book-history">history of books and printing</a>, <a href="https://guides.lib.lsu.edu/rarebooks/medieval">medieval and Renaissance manuscript facsimiles</a>, <a href="https://guides.lib.lsu.edu/rarebooks/art">art and art history</a>, <a href="https://guides.lib.lsu.edu/rarebooks/slavery">the history of slavery</a>, <a href="https://guides.lib.lsu.edu/rarebooks/literature-languages">literature and languages</a> and <a href="https://guides.lib.lsu.edu/rarebooks/new-acquisitions">recent acquisitions</a>.</p>
HTML),
      ]),
      $use('the Book Collections'),
      $section('More about the collections', [
        $text(NULL, '<p>See the collections’ highlights, from the Vienna Dioscorides to Silver Age comics: <a href="/v2/special/bookcollections">Book Collections</a>. The double elephant folio of <em>Birds of America</em> is shown on Audubon Day, and online in <a href="/v2/special/exhibitions/audubon">John James Audubon in Louisiana</a>.</p>'),
        $text(NULL, '<p>Teaching? Librarians build class sessions around rare books, from the history of printing to books as material culture. See <a href="/v2/special/guides/teaching">Teaching with Special Collections</a>.</p>'),
        $ask('Looking for a book you can’t find?'),
      ]),
    ],
  ],

  'university-archives' => [
    'intro' => '<p>The history of LSU, told by its own records: its offices and presidents, its faculty, students and organizations, its publications and photographs. University Archives is the official home of the university’s historically significant records, and they are open to everyone.</p>',
    'sections' => fn () => [
      $section('What’s in the archives', [
        $text(NULL, <<<'HTML'
<p>Records of the university and of its faculty, students and alumni, in any format: correspondence and subject files of deans, directors and chairs; minutes and reports of departments and committees; self-studies, histories and accreditation reports; publications such as newsletters and annual reports; and photographs, among them the LSU Photograph Collection. The student newspaper, <em>The Reveille</em>, and the yearbook, the <em>Gumbo</em>, are here too.</p>
<p>[Editor: a figure for the size of the archives (linear feet, record groups or photographs), and its earliest records.]</p>
HTML),
      ]),
      $section('Find what you need', [
        $flow(NULL, [
          ['Search', 'Search <a href="/v2/search?mode=special">Combined Search</a> for an office, a person, an organization or an event.', 'start'],
          ['Read the finding aid', 'University records are filed in numbered record groups, one for each office or kind of record; a finding aid lists each box.', 'step'],
          ['Note the box', 'Write down the record group and the box you need: that is what you request.', 'step'],
        ], 'Not sure which office kept what you need? Ask: the archivist can point you to the right record group.'),
        $text('Online now', <<<'HTML'
<ul>
<li><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-reveille:collection"><em>The Reveille</em> on the Louisiana Digital Library</a>: digital issues from 1897 to the present.</li>
<li><a href="https://issuu.com/thedailyreveille/docs"><em>The Reveille</em> on Issuu</a>: full issues printed since 2009.</li>
<li><a href="https://repository.lsu.edu/">LSU Scholarly Repository</a>: LSU scholarship, including dissertations and theses.</li>
<li><a href="/historylsu">History of LSU</a>: a research guide to the university’s history.</li>
</ul>
HTML),
      ]),
      $use('University Archives'),
      $section('Transferring records to the archives', [
        $text(NULL, <<<'HTML'
<p>Campus offices: University Archives keeps records, in any format, that document decision-making, university-wide policy and special programs and projects. We are glad to receive:</p>
<ul>
<li>correspondence and subject files of deans, directors and chairs;</li>
<li>publications, such as newsletters and annual reports;</li>
<li>records of programs and curriculum development;</li>
<li>departmental and committee minutes and reports;</li>
<li>self-studies, histories and accreditation reports;</li>
<li>records of symposia, special projects and work with other institutions, government, business or industry;</li>
<li>photographs, especially with their subjects identified.</li>
</ul>
<p>Please don’t send routine files of only short-term use (routing slips, worksheets, rough drafts, blank forms, extra copies of publications) or records your office didn’t create.</p>
HTML),
        $text(NULL, '<p><strong>To transfer records,</strong> contact the University Archivist, Zach Tompkins, to arrange a consultation, request boxes, or set up an LSU Box folder for digital files. [Editor: an email address, and a line for student, faculty and staff organizations.]</p>', 'callout'),
        $ask('Questions about LSU’s history or its records?'),
      ]),
    ],
  ],
];

// Owner: Kyle Tanglao's Staff node. ---------------------------------------

$node_fields = \Drupal::service('entity_field.manager')->getFieldDefinitions('node', 'modular_page');
$owner = NULL;
$owner_field = $node_fields['field_guide_owner'] ?? NULL;
if ($owner_field) {
  $staff_bundles = array_keys($owner_field->getSetting('handler_settings')['target_bundles'] ?? []);
  $match = $staff_bundles ? \Drupal::entityQuery('node')->accessCheck(FALSE)
    ->condition('type', $staff_bundles, 'IN')
    ->condition('title', 'Kyle', 'CONTAINS')
    ->condition('title', 'Tanglao', 'CONTAINS')
    ->range(0, 1)->execute() : [];
  $owner = $match ? (int) reset($match) : NULL;
  if ($owner === NULL) {
    echo 'Skipped: Guide owner: no Staff node titled like "Kyle Tanglao" was found. Set it on the pages.' . PHP_EOL;
  }
}

// The collection page's pictures, so the homepage's spread keeps its photo
// and object label once the guide takes the page's place.
$pictures = ['field_backdrop_image', 'field_image_cover', 'field_exhibit_cover'];

foreach ($collections as $slug => [$title, $page_alias]) {
  $alias = $guide_alias($slug);
  $taken = $aliases->getPathByAlias($alias);
  if ($taken !== $alias) {
    echo "Skipped $title: $alias is already used by $taken. Delete that page first to rebuild it." . PHP_EOL;
    continue;
  }
  $page = $node_at($page_alias);
  $copied = [];
  foreach ($page ? $pictures : [] as $field) {
    if (isset($node_fields[$field]) && $page->hasField($field) && !$page->get($field)->isEmpty()) {
      $copied[$field] = $page->get($field)->getValue();
    }
  }
  $note = $page ? ($copied ? ' with ' . implode(', ', array_keys($copied)) . " from $page_alias" : ", no pictures on $page_alias to copy") : ", and no page at $page_alias to copy pictures from";
  if (!$apply) {
    echo "Dry run: would create '$title' at $alias, unpublished$note." . PHP_EOL;
    continue;
  }
  $values = [
    'type' => 'modular_page',
    'title' => $title,
    'status' => 0,
    'field_scroll_section' => $guides[$slug]['sections'](),
    'path' => ['alias' => $alias],
  ] + $copied;
  if (isset($node_fields['field_modular_type'])) {
    $values['field_modular_type'] = 'guide';
  }
  if (isset($node_fields['field_intro'])) {
    $values['field_intro'] = $html($guides[$slug]['intro']);
  }
  if ($owner !== NULL) {
    $values['field_guide_owner'] = ['target_id' => $owner];
  }
  $guide = Node::create($values);
  $guide->setRevisionLogMessage("Guide: $title, how to find and use the collection (palefire_guide_collections.php).");
  $guide->save();
  echo "Created unpublished guide '$title'$note: node/" . $guide->id() . ' (' . $guide->toUrl('canonical', ['absolute' => TRUE])->toString() . ')' . PHP_EOL;
}

echo $apply
  ? 'Resolve the [Editor: …] notes, review, publish, then run with -- swap=1 to list the guides in Yours to Explore.' . PHP_EOL
  : 'Run again with -- apply=1.' . PHP_EOL;

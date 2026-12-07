<?php

/**
 * @file
 * Guide pages for three Special Collections programs, as unpublished Modular
 * pages in guide mode: Teaching with Special Collections (class visits),
 * Special Collections Research Grants and the Special Collections Summer
 * Project. They replace the exhibition-mode program pages at
 * /v2/special/programs/<slug>, as palefire_guide_faculty_fellowship.php did
 * for the Faculty Fellowship.
 *
 *   drush php:script scripts/palefire_guide_special_programs.php
 *   drush php:script scripts/palefire_guide_special_programs.php -- apply=1
 *
 * Then review the guides, resolve the [Editor: …] notes and publish them, and
 * retire the old program pages:
 *
 *   drush php:script scripts/palefire_guide_special_programs.php -- retire=1
 *   drush php:script scripts/palefire_guide_special_programs.php -- retire=1 apply=1
 *   drush cr
 *
 * Without apply=1 it only checks and reports what it would do.
 *
 * Optional arguments after "--":
 *   apply=1               Make the change.
 *   only=<slug>           One program: teaching, research-grants or
 *                         summer-project.
 *   retire=1              Instead of creating the guides: for each published
 *                         guide, unpublish the old program page (a new
 *                         revision, nothing deleted), point its alias at the
 *                         guide, and swap it for the guide in "Time in the
 *                         Archive" on the homepage, so the section's columns,
 *                         links and bookmarks all open the guide. A guide not
 *                         yet published is skipped.
 *   page=<alias>          The homepage for retire=1 (default /v2/special).
 *   format=<text format>  Text format for the guides' text (default: the
 *                         WYSIWYG format).
 *
 * Text is from the program pages (palefire_special_programs.php, checked
 * against the live pages 2026-12-07) and the figures in
 * data/special-ledger.json. What the program pages still left to Special
 * Collections to confirm stays an [Editor: …] note.
 *
 * Time in the Archive's columns are matched to their wording in
 * data/special-ledger.json by page path. The file's programs are keyed by
 * the guides' paths, and its "moved" list maps the old program paths to
 * them, so the columns show before and after retire=1.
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

// slug => title. The guide is at /v2/special/guides/<slug>, the old program
// page at /v2/special/programs/<slug>; both have the same title.
$programs = [
  'teaching' => 'Teaching with Special Collections',
  'research-grants' => 'Special Collections Research Grants',
  'summer-project' => 'Special Collections Summer Project',
];
if (isset($args['only'])) {
  if (!isset($programs[$args['only']])) {
    throw new \RuntimeException("Unknown only={$args['only']}: use " . implode(', ', array_keys($programs)) . '.');
  }
  $programs = [$args['only'] => $programs[$args['only']]];
}
$guide_alias = fn (string $slug) => "/v2/special/guides/$slug";
$old_alias = fn (string $slug) => "/v2/special/programs/$slug";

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

// Retire the old program pages. ---------------------------------------------

if (($args['retire'] ?? '') === '1') {
  $home_alias = '/' . trim($args['page'] ?? '/v2/special', '/');
  $home = $node_at($home_alias);
  if (!$home || !$home->hasField('field_scroll_section')) {
    throw new \RuntimeException("No Modular page at $home_alias.");
  }
  $pending($home);

  // Old page => guide, for each published guide.
  $swaps = [];
  foreach ($programs as $slug => $title) {
    $guide = $node_at($guide_alias($slug));
    if (!$guide || !$guide->hasField('field_modular_type') || $guide->get('field_modular_type')->value !== 'guide') {
      echo "Skipped $title: no guide at {$guide_alias($slug)}. Create it first (apply=1 without retire)." . PHP_EOL;
      continue;
    }
    if (!$guide->isPublished()) {
      echo "Skipped $title: the guide (node/{$guide->id()}) is not published yet. Review and publish it first, so the old page's links don't lead nowhere." . PHP_EOL;
      continue;
    }
    // Found by title, not alias: once retired, the old alias leads to the
    // guide, and a second run still finds the old page's tile to swap.
    $ids = \Drupal::entityQuery('node')->accessCheck(FALSE)
      ->condition('type', 'modular_page')
      ->condition('title', $title)
      ->condition('nid', $guide->id(), '<>')
      ->execute();
    $old = NULL;
    foreach ($nodes->loadMultiple($ids) as $candidate) {
      if (!$candidate->hasField('field_modular_type') || $candidate->get('field_modular_type')->value !== 'guide') {
        $old = $candidate;
        break;
      }
    }
    if (!$old) {
      echo "Skipped $title: no old program page found." . PHP_EOL;
      continue;
    }
    $pending($old);
    $records = \Drupal::entityTypeManager()->getStorage('path_alias')->loadByProperties(['alias' => $old_alias($slug), 'path' => '/node/' . $old->id()]);
    $swaps[] = ['slug' => $slug, 'title' => $title, 'old' => $old, 'guide' => $guide, 'records' => $records];
    echo ($apply ? 'Retiring' : 'Dry run: would retire') . " node/{$old->id()} (“{$title}”, " . ($old->isPublished() ? 'published' : 'already unpublished') . ')'
      . ($records ? ", pointing {$old_alias($slug)} at the guide, node/{$guide->id()}" : ", its alias already moved") . '.' . PHP_EOL;
  }
  if (!$swaps) {
    echo 'Nothing to retire.' . PHP_EOL;
    return;
  }

  // The homepage's tiles that point at an old page.
  $old_to_guide = [];
  foreach ($swaps as $swap) {
    $old_to_guide[(int) $swap['old']->id()] = (int) $swap['guide']->id();
  }
  $changed_sections = [];
  foreach ($home->get('field_scroll_section') as $delta => $item) {
    $section = $item->entity;
    if (!$section instanceof Paragraph || !$section->hasField('field_tiles')) {
      continue;
    }
    $tiles = $section->get('field_tiles')->getValue();
    $hit = FALSE;
    foreach ($tiles as $i => $tile) {
      $id = (int) ($tile['target_id'] ?? 0);
      if (isset($old_to_guide[$id])) {
        $tiles[$i] = ['target_id' => $old_to_guide[$id]];
        $hit = TRUE;
      }
    }
    if ($hit) {
      $changed_sections[$delta] = [$section, $tiles];
      $label = $section->hasField('field_section_title') ? (string) $section->get('field_section_title')->value : $section->bundle();
      echo ($apply ? 'Swapping' : 'Dry run: would swap') . " the old pages for the guides in “{$label}” on $home_alias." . PHP_EOL;
    }
  }
  if (!$changed_sections) {
    echo "No section on $home_alias lists an old program page: its tiles are already the guides, or were set by hand." . PHP_EOL;
  }

  if (!$apply) {
    echo 'Run again with -- retire=1 apply=1.' . PHP_EOL;
    return;
  }

  foreach ($swaps as $swap) {
    $old = $swap['old'];
    if ($old->isPublished()) {
      $old->setUnpublished();
      $old->setNewRevision(TRUE);
      $old->setRevisionLogMessage("Retired: replaced by the guide at {$guide_alias($swap['slug'])} (palefire_guide_special_programs.php).");
      $old->save();
    }
    foreach ($swap['records'] as $record) {
      $record->set('path', '/node/' . $swap['guide']->id());
      $record->save();
    }
  }
  if ($changed_sections) {
    foreach ($changed_sections as $delta => [$section, $tiles]) {
      $section->set('field_tiles', $tiles);
      $section->setNewRevision(TRUE);
      $section->save();
      $home->get('field_scroll_section')->set($delta, [
        'target_id' => $section->id(),
        'target_revision_id' => $section->getRevisionId(),
      ]);
    }
    $home->setNewRevision(TRUE);
    $home->setRevisionLogMessage('Program guides in place of the old program pages (palefire_guide_special_programs.php retire=1).');
    $home->save();
  }
  echo 'Done. The old pages are unpublished (nothing deleted; their revisions are kept), their aliases open the guides, and the homepage lists the guides. Run: drush cr' . PHP_EOL;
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

// Block helpers (same shapes as palefire_guide_faculty_fellowship.php). ----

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

$items = fn (array $names) => '<ul><li>' . implode('</li><li>', $names) . '</li></ul>';
$ask = fn (string $lead) => $text(NULL, '<p>' . $lead . ' <a href="/v2/special#ask-question">Ask Special Collections</a>, or email <a href="mailto:special@lsu.edu">special@lsu.edu</a>.</p>', 'callout');

// The guides. Built in closures, so a guide that is skipped creates no
// paragraphs. ----------------------------------------------------------------

$guides = [
  'teaching' => [
    'intro' => '<p>Bring your class to Hill Memorial Library. A librarian builds a session around your course, from medieval manuscripts to Cold War propaganda, so your students can handle, question and write about the real thing.</p>',
    'sections' => fn () => [
      $section('About class visits', [
        $text(NULL, <<<'HTML'
<p>Special Collections hosts more than a hundred class visits a year, for over 2,500 students from across the university. A visit lets students:</p>
<ul>
<li>learn hands-on, with the material in front of them;</li>
<li>meet objects from other centuries and cultures directly;</li>
<li>find ideas for creative work;</li>
<li>learn how archives work and how to research with primary sources;</li>
<li>sharpen their thinking, writing and speaking by researching and presenting historical objects;</li>
<li>build investigative skills they will use in later study and work.</li>
</ul>
HTML),
        $stats(NULL, [
          ['100+', 'Class visits a year'],
          ['2,500+', 'Students a year'],
          ['Any field', 'From science and engineering to art and history'],
        ]),
      ]),
      $section('How a visit comes together', [
        $flow(NULL, [
          ['Request a class', 'Tell us about your course, your students and what you hope they take away.', 'start'],
          ['Plan it with a librarian', 'Together you choose the materials and shape the session: a lecture from the materials, a hands-on exercise, or student presentations.', 'step'],
          ['Your class at Hill', 'Your students work with the materials in a classroom at Hill Memorial Library.', 'step'],
          ['Back in the Reading Room', 'Students can return on their own to keep researching for papers and projects.', 'step'],
        ]),
        $text('Built around your course', <<<'HTML'
<p>Every visit is shaped to the class. Some instructors lecture from the materials; others run hands-on exercises such as document analysis worksheets, and some classes end in student presentations or performances.</p>
<p>Library staff bring expertise in primary source literacy, the history of books and printing, literary history, and rare books as material culture.</p>
HTML),
      ]),
      $section('Sample activities', [
        $text(NULL, '<p>Two activities we often run. Each can be adapted to your course.</p>'),
        $text('Object Identification', <<<'HTML'
<p><strong>For classes new to primary sources and special collections.</strong> Students work in pairs on an object they have never seen, with no context: a sorority dance card, a cryptic telegram, a true crime scrapbook, a brochure for canning frogs. A worksheet leads them from the basics (what kind of source it is, who made it, when and why) to the research questions it could answer.</p>
<p><em>Builds:</em> archival and visual literacy; material and textual analysis.</p>
HTML),
        $text('Reading Maps', <<<'HTML'
<p><strong>For classes with a theme that want to work with visual sources.</strong> After a short introduction to reading maps, from cartouches and scales to rhumb lines and depth soundings, small groups work through a worksheet on a map’s geography, detail, accuracy and imagery. Then comes the hard question: who was it for, and how did they use it? Grand sea charts were often bought by landlocked elites, and nineteenth-century railroad maps did as much to sell western land as to guide travelers.</p>
<p>Hill holds nearly 2,000 wall maps, hundreds of manuscript maps, architectural drawings and historical atlases, so the activity can follow your topic: medieval and early modern mapping, exploration, westward expansion and land surveys, military plans, urban planning and Sanborn fire insurance maps, Louisiana’s waterways, floods and coast, plantations, timber and oil, tourism, even fictional worlds.</p>
<p><em>Builds:</em> visual literacy; visual and material analysis; historical context.</p>
HTML),
      ]),
      $section('Example classes', [
        $accordion(NULL, [
          ['Medieval Literature', $items(['The Hours of Henry VIII', '<em>Sermones Meffreth alias Ortulus regine de tempore</em>', '<em>Apocalipsis</em>', 'Ovid’s <em>Metamorphoses</em> (1505)'])],
          ['Photography', $items(['Jane McCowan Photographs and Papers', 'Andrew D. Lytle Album Photograph Collection', '<em>The Burr McIntosh Monthly</em>', 'Ian Van Coller, <em>Winter Quarters…Cape Evans, Antarctica</em>'])],
          ['Food in History', $items(['An 1867 recipe book', 'William Turner’s <em>Herbal</em>', '<em>The Picayune Creole Cookbook</em>'])],
          ['Shakespeare', $items(['Shakespeare’s Second Folio (two copies)', 'Boydell’s illustrated Shakespeare', 'The Trevelyon Miscellany of 1608'])],
          ['Cold War Propaganda', $items(['<em>Stalin Hates Baton Rouge</em>', '<em>Facts to Fight Communism</em>', 'USSR Photo-70 Exhibition', 'John C. Chase cartoons'])],
          ['Sports Rhetoric', $items(['Simeon A. “Alex” Box Scrapbook', '1981 LSU Tiger NCAA Tournament Guide', 'LSU Athletics Policies and Procedures Manual', '<em>LSU Football Magazine</em>'])],
          ['Slavery in Baton Rouge', $items(['Turnbull-Allain Papers', 'Eliza L. Magruder Diary', 'William Harris poster', 'James Monette Daybook and Diary'])],
          ['Landscape Architecture', $items(['Walter Horn’s <em>The Plan of St. Gall</em>', 'Aesop, <em>Labyrinte de Versailles</em>', 'William Bartram’s <em>Travels</em>'])],
          ['Music Theory', $items(['Euclid’s <em>Les septieme</em>', 'The Eton Choirbook', 'Spanish music on vellum', 'Mozart’s Requiem'])],
          ['Disability Studies', $items(['Louisiana Leper Home records', 'Insane Asylum of the State of Louisiana', '<em>Cripple Punk Mag</em>', 'William Hay’s <em>Deformity: An Essay</em>'])],
          ['History of Mathematics', $items(['<em>Sphaera Mundi</em>', 'Euclid', 'Archimedes', 'Newton'])],
          ['Literary LSU', $items(['<em>Southern Review</em> records', 'A Robert Penn Warren letter', 'Robert Penn Warren, <em>All the King’s Men</em>', 'John Kennedy Toole, <em>A Confederacy of Dunces</em>'])],
          ['Victorian True Crime', $items(['<em>The Police Code for the British Empire</em>', 'Provosty Arthur Dayries Papers', 'Clarence John Laughlin scrapbooks', 'Mary Elizabeth Braddon, <em>Ralph the Bailiff</em>'])],
          ['Spanish Literature', $items(['<em>Cantigas de Santa Maria</em>', 'Cristóbal de las Casas', 'Bernardo Aldrete', 'Cervantes'])],
          ['British Literature', $items(['Martin Gregory’s Bible', '<em>Paradise Lost</em>', '<em>The Faerie Queene</em>', 'Chaucer'])],
          ['Horror', $items(['<em>Frankenstein</em>', 'Letters of Mary Shelley', '<em>The Vampyre</em>', '<em>Vampirella</em> annual'])],
        ], '<p>The collections support classes in almost any field. A sampling of past classes, with some of the materials pulled for them:</p>'),
      ]),
      $section('Request a class', [
        $text(NULL, <<<'HTML'
<p>Tell us about your course, your students and what you hope they take away. A librarian will work with you to choose materials and plan the session.</p>
<p><a href="https://lsu.libwizard.com/f/class_request">Request a class</a></p>
<p>Class visits are led by John Miles, Curator of Books and Head of Instruction. [Editor: confirm, with an email address.]</p>
HTML),
        $text(NULL, '<p><strong>Plan ahead:</strong> [Editor: how far in advance to request a visit.]</p>', 'callout'),
        $text('Going further', '<p>Want to build the archive into a course over a whole year, with a cohort and a stipend? See the <a href="/v2/special/guides/faculty-fellowship">Special Collections Faculty Fellowship</a>.</p>'),
      ]),
    ],
  ],

  'research-grants' => [
    'intro' => '<p>Each year LSU Libraries funds scholars whose research depends on materials found only at Hill Memorial Library, paying for travel, lodging and other costs of a stay in Baton Rouge.</p>',
    'sections' => fn () => [
      $section('About the grants', [
        $text(NULL, <<<'HTML'
<p>Research Grants bring scholars to Baton Rouge to work in person with collections held only at LSU: manuscripts and family papers, rare books, university records and oral histories. Recipients use the award for travel, lodging and the other essentials of a research stay at Hill Memorial Library.</p>
<p>The grants are awarded every year to researchers at any stage, from graduate students to senior faculty, whose projects need what Hill holds.</p>
HTML),
        $stats(NULL, [
          ['4', 'Scholars funded for 2025–26'],
          ['Yearly', 'A new round of grants'],
        ]),
      ]),
      $section('How to apply', [
        $flow(NULL, [
          ['Ask about the collections', 'Before you apply, tell us what you plan to use. We can help you find the right finding aids and plan the length of your stay.', 'start'],
          ['Send your application', '[Editor: what to send, e.g. a research plan naming the collections you will use, a CV and any letters, and where to send it.]', 'step'],
          ['Hear back', '[Editor: when decisions are made.]', 'step'],
          ['Your stay at Hill', 'Work with the collections in the Reading Room, with staff to help.', 'step'],
        ]),
        $text('Who can apply', '<p>[Editor: confirm eligibility, e.g. graduate students, postdoctoral researchers, faculty and independent scholars, and whether applicants must live outside the Baton Rouge area.]</p>'),
        $text('The award', '<p>[Editor: the number and amount of grants for the next cycle, and what they may be spent on.]</p>'),
        $text(NULL, '<p><strong>Deadline:</strong> [Editor: date]. <strong>Decisions:</strong> [Editor: date].</p>', 'callout'),
      ]),
      $section('2025–26 scholars', [
        $text(NULL, '<p>Four scholars were funded for 2025–26. Their projects range from francophone identity in the Gulf South to Black militia service, the Civil War home front, and the forests of the Jim Crow South.</p>'),
        $text('Catherine La Prairie', <<<'HTML'
<p><strong>Master’s student, Global, International, and Comparative History, Georgetown University</strong></p>
<p>In <em>Peasants of the New World</em>, La Prairie studies how French and American writers portrayed Louisiana’s Acadians in the decades after the Louisiana Purchase, and how those portraits carried their own worries about national unity and imperial decline. At Hill she is reading manuscripts and personal papers to trace how the stories shaped ideas of governance and belonging on both sides of the Atlantic.</p>
HTML),
        $text('Owen James Hyman', <<<'HTML'
<p><strong>Instructional associate professor of African American Studies, University of Mississippi; co-editor of the <em>Journal of Mississippi History</em></strong></p>
<p>Hyman’s monograph, <em>Cut Over Color Lines: Black Forests in the Jim Crow South</em>, follows the African Americans who watched the forests of the Lake Pontchartrain Basin and the Lower Pearl River Valley fall in the century after emancipation. Hill’s forest history collections, covering the region’s coast, its lumber firms and their workers, show how racial violence and exclusion changed with the land, and how Black communities organized along its waterways.</p>
HTML),
        $text('A. J. Blaylock', <<<'HTML'
<p><strong>PhD candidate, University of North Carolina at Chapel Hill</strong></p>
<p>Blaylock’s dissertation, “The Sons of Chalmette: Black State Militiamen and the Battle for Citizenship in Nineteenth-Century Louisiana,” asks why Louisiana, alone among slave states, at times let Black men serve in its militia before the Civil War, and how that service became part of their fight for full citizenship across the century.</p>
HTML),
        $text('John Sacher', <<<'HTML'
<p><strong>Professor of history, University of Central Florida</strong></p>
<p>Sacher is writing a new history of the Civil War in Louisiana, tentatively titled <em>Louisiana’s Civil War</em>, the first in more than sixty years. He is adding voices from the home front found in Special Collections: women, ordinary soldiers, and enslaved and freed African Americans.</p>
<p><a href="https://lib.lsu.edu/250918/scresearchgrants">Read the 2025–26 announcement</a></p>
HTML),
      ]),
      $section('Questions', [
        $ask('Not sure the collections you need are at Hill?'),
      ]),
    ],
  ],

  'summer-project' => [
    'intro' => '<p>LSU undergraduates spend the summer on a research or creative project of their own, built on a collection at Hill Memorial Library and mentored by an archivist or librarian. Run with the Office of Undergraduate Research.</p>',
    'sections' => fn () => [
      $section('About the project', [
        $text(NULL, <<<'HTML'
<p>Each summer, Special Collections and the LSU Office of Undergraduate Research choose students to spend the summer on a project of their own, built on one of Hill’s archival collections. Each student works with an archivist or librarian as a mentor.</p>
<p>Projects can draw on anything at Hill: the Louisiana and Lower Mississippi Valley Collections, rare books, University Archives, the T. Harry Williams Center for Oral History, the Louisiana newspapers and more.</p>
HTML),
        $stats(NULL, [
          ['$3,000', 'At most, paid by the hour'],
          ['2', 'Students each summer'],
          ['3.0', 'Minimum college GPA'],
        ]),
        $text(NULL, '<p>[Editor: a past student and their project, with a photo, would show what a summer here looks like.]</p>'),
      ]),
      $section('How the year goes', [
        $flow(NULL, [
          ['Apply in February', 'Through the Office of Undergraduate Research.', 'start'],
          ['Decisions in March', 'Two students are chosen, each matched with a mentor.', 'step'],
          ['Your summer at Hill', 'June to August: your own project, built on a Hill collection, paid for the hours you work.', 'step'],
        ], 'The 2027 dates are to be announced. For Summer 2026, applications closed February 15, with decisions on March 30.'),
      ]),
      $section('Who can apply', [
        $text(NULL, <<<'HTML'
<p>To apply, you must:</p>
<ul>
<li>be enrolled full time as an undergraduate in the following fall;</li>
<li>have a college GPA of at least 3.0;</li>
<li>be in good standing with the university.</li>
</ul>
<p>Students are paid for the hours they work on the project, up to $3,000. You can’t be paid by this program and another source for the same hours on a project. [Editor: confirm the pay and number of students for Summer 2027.]</p>
HTML),
      ]),
      $section('How to apply', [
        $text(NULL, '<p>Applications go through the Office of Undergraduate Research.</p><p><a href="https://www.lsu.edu/our/funding/special_collections.php">Apply on the Office of Undergraduate Research site</a></p>'),
        $text(NULL, '<p><strong>Summer 2027:</strong> apply by February (date to be announced); decisions in March.</p>', 'callout'),
        $ask('Not sure which collection suits your idea? Talk to us before you apply.'),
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

foreach ($programs as $slug => $title) {
  $alias = $guide_alias($slug);
  // Found by alias, not title: the old program page has the same title.
  $taken = $aliases->getPathByAlias($alias);
  if ($taken !== $alias) {
    echo "Skipped $title: $alias is already used by $taken. Delete that page first to rebuild it." . PHP_EOL;
    continue;
  }
  if (!$apply) {
    echo "Dry run: would create '$title' at $alias, unpublished." . PHP_EOL;
    continue;
  }
  $values = [
    'type' => 'modular_page',
    'title' => $title,
    'status' => 0,
    'field_scroll_section' => $guides[$slug]['sections'](),
    'path' => ['alias' => $alias],
  ];
  if (isset($node_fields['field_modular_type'])) {
    $values['field_modular_type'] = 'guide';
  }
  if (isset($node_fields['field_intro'])) {
    $values['field_intro'] = $html($guides[$slug]['intro']);
  }
  if ($owner !== NULL) {
    $values['field_guide_owner'] = ['target_id' => $owner];
  }
  $page = Node::create($values);
  $page->setRevisionLogMessage("Guide: $title, from the program page (palefire_guide_special_programs.php).");
  $page->save();
  echo "Created unpublished guide '$title': node/" . $page->id() . ' (' . $page->toUrl('canonical', ['absolute' => TRUE])->toString() . ')' . PHP_EOL;
}

echo $apply
  ? 'Resolve the [Editor: …] notes, review, publish, then run with -- retire=1 to retire the old program pages.' . PHP_EOL
  : 'Run again with -- apply=1.' . PHP_EOL;

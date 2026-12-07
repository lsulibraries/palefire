<?php

/**
 * @file
 * Guide page: "Special Collections Faculty Fellowship", as an unpublished
 * Modular page in guide mode: what the fellowship is, how the year goes,
 * what fellows receive, how to apply, every past fellow, and questions.
 * It replaces the program page at /v2/special/programs/faculty-fellowship.
 *
 *   drush php:script scripts/palefire_guide_faculty_fellowship.php
 *   drush php:script scripts/palefire_guide_faculty_fellowship.php -- apply=1
 *
 * Then review the guide and publish it, and retire the old program page:
 *
 *   drush php:script scripts/palefire_guide_faculty_fellowship.php -- retire=1
 *   drush php:script scripts/palefire_guide_faculty_fellowship.php -- retire=1 apply=1
 *   drush cr
 *
 * Without apply=1 it only checks and reports what it would do.
 *
 * Optional arguments after "--":
 *   apply=1               Make the change.
 *   retire=1              Instead of creating the guide: unpublish the old
 *                         program page (a new revision, nothing deleted) and
 *                         point its alias at the guide, so links to it
 *                         (Time in the Archive, bookmarks) open the guide.
 *                         Only once the guide is published.
 *   format=<text format>  Text format for the guide's text (default: the
 *                         WYSIWYG format).
 *   path=<alias>          The guide's alias (default
 *                         /v2/special/guides/faculty-fellowship).
 *   old=<alias>           The program page's alias (default
 *                         /v2/special/programs/faculty-fellowship).
 *   retitle=1             Instead: bring the existing guide's section titles
 *                         up to date ("Past fellows" is now "Fellows by
 *                         cohort"), as new revisions.
 *   dates=1               Instead: bring the existing guide's application
 *                         dates up to date (apply by mid-May, decisions by
 *                         July) and drop the editor's note on co-taught
 *                         courses, as new revisions.
 *
 * Program facts are from the fellowship's page and files (checked
 * 2026-12-02). Two guide text blocks hold markers the theme fills from
 * data/faculty-fellows.json (FacultyFellows):
 * - "[fellows:apply]": Status, Deadline or Opens, Contact, and Apply while
 *   applications are open.
 * - "[fellows]": every cohort's fellows, with the Gallery/List switch.
 * So the status, dates and fellows stay current without editing the page.
 *
 * Once the guide is published, the program card on /v2/special links to it
 * ("Read about the fellowship", program.guide_url in the data file). Run
 * drush cr after publishing so the card picks it up.
 *
 * Creates one Modular page, UNPUBLISHED, owned by Kyle Tanglao when a Staff
 * node with that name exists. It stops if the guide's alias is taken.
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
$alias = '/' . trim($args['path'] ?? '/v2/special/guides/faculty-fellowship', '/');
$old_alias = '/' . trim($args['old'] ?? '/v2/special/programs/faculty-fellowship', '/');
$title = 'Special Collections Faculty Fellowship';

$aliases = \Drupal::service('path_alias.manager');
$nodes = \Drupal::entityTypeManager()->getStorage('node');
$node_at = function (string $path_alias) use ($aliases, $nodes): ?NodeInterface {
  $path = $aliases->getPathByAlias($path_alias);
  $node = preg_match('#^/node/(\d+)$#', $path, $m) ? $nodes->load((int) $m[1]) : NULL;
  return $node instanceof NodeInterface ? $node : NULL;
};

// Retire the old program page. ----------------------------------------------

if (($args['retire'] ?? '') === '1') {
  $guide = $node_at($alias);
  if (!$guide || !$guide->hasField('field_modular_type') || $guide->get('field_modular_type')->value !== 'guide') {
    throw new \RuntimeException("No guide at $alias. Create it first (apply=1 without retire).");
  }
  if (!$guide->isPublished()) {
    throw new \RuntimeException("The guide (node/{$guide->id()}) is not published yet. Review and publish it first, so the old page's links don't lead nowhere.");
  }
  $old = $node_at($old_alias);
  if (!$old) {
    echo "Skipped: nothing at $old_alias." . PHP_EOL;
    return;
  }
  if ((int) $old->id() === (int) $guide->id()) {
    echo "Already done: $old_alias leads to the guide (node/{$guide->id()})." . PHP_EOL;
    return;
  }
  $latest = $nodes->getLatestRevisionId($old->id());
  if ($latest && (int) $latest !== (int) $old->getRevisionId()) {
    throw new \RuntimeException("node/{$old->id()} has a newer draft (revision $latest). Publish or discard it first.");
  }
  $records = \Drupal::entityTypeManager()->getStorage('path_alias')->loadByProperties(['alias' => $old_alias, 'path' => '/node/' . $old->id()]);
  echo ($apply ? 'Retiring' : 'Dry run: would retire') . " node/{$old->id()} (“{$old->label()}”, " . ($old->isPublished() ? 'published' : 'unpublished') . "): unpublish it in a new revision, and point $old_alias (" . count($records) . ' alias record(s)) at the guide, node/' . $guide->id() . '.' . PHP_EOL;
  if (!$apply) {
    echo 'Run again with -- retire=1 apply=1.' . PHP_EOL;
    return;
  }
  $old->setUnpublished();
  $old->setNewRevision(TRUE);
  $old->setRevisionLogMessage("Retired: replaced by the guide at $alias (palefire_guide_faculty_fellowship.php).");
  $old->save();
  foreach ($records as $record) {
    $record->set('path', '/node/' . $guide->id());
    $record->save();
  }
  echo "Done. node/{$old->id()} is unpublished (nothing deleted; its revisions are kept) and $old_alias opens the guide. Run: drush cr" . PHP_EOL;
  return;
}

// Retitle sections on the existing guide. -----------------------------------

if (($args['retitle'] ?? '') === '1') {
  // Old title => new title. The section opens on the current cohort, so
  // "Past fellows" undersold it (2026-12-02).
  $titles = ['Past fellows' => 'Fellows by cohort'];
  $guide = $node_at($alias);
  if (!$guide || !$guide->hasField('field_scroll_section')) {
    throw new \RuntimeException("No guide at $alias.");
  }
  $latest = $nodes->getLatestRevisionId($guide->id());
  if ($latest && (int) $latest !== (int) $guide->getRevisionId()) {
    throw new \RuntimeException("node/{$guide->id()} has a newer draft (revision $latest). Publish or discard it first.");
  }
  $changed = 0;
  foreach ($guide->get('field_scroll_section') as $delta => $item) {
    $section = $item->entity;
    if (!$section || !$section->hasField('field_section_title')) {
      continue;
    }
    $old_title = (string) $section->get('field_section_title')->value;
    if (!isset($titles[$old_title])) {
      continue;
    }
    echo ($apply ? 'Retitling' : 'Dry run: would retitle') . " section “{$old_title}” to “{$titles[$old_title]}”." . PHP_EOL;
    $changed++;
    if ($apply) {
      $section->set('field_section_title', $titles[$old_title]);
      $section->setNewRevision(TRUE);
      $section->save();
      $guide->get('field_scroll_section')->set($delta, [
        'target_id' => $section->id(),
        'target_revision_id' => $section->getRevisionId(),
      ]);
    }
  }
  if ($changed === 0) {
    echo 'Nothing to retitle: already done.' . PHP_EOL;
    return;
  }
  if (!$apply) {
    echo 'Run again with -- retitle=1 apply=1.' . PHP_EOL;
    return;
  }
  $guide->setNewRevision(TRUE);
  $guide->setRevisionLogMessage('Section titles updated (palefire_guide_faculty_fellowship.php retitle=1).');
  $guide->save();
  echo "Done: node/{$guide->id()} saved as a new revision. Run: drush cr" . PHP_EOL;
  return;
}

// Bring the existing guide's dates up to date. ------------------------------

if (($args['dates'] ?? '') === '1') {
  // Old text => new text, wherever it is in the guide's text, steps and
  // questions. From the old fellowship page's revisions (node 6144):
  // applications were due May 4 and May 15, 2025, and May 14, 2026, and
  // applicants were told by July (2024). The editor's note on co-taught
  // courses is dropped until it is answered (2026-12-07).
  $replacements = [
    'Apply in the spring' => 'Apply by mid-May',
    'A short proposal, a teaching statement and a CV.</p>' => 'A short proposal, a teaching statement and a CV. Decisions by July.</p>',
    'Applications are open each spring to LSU teaching faculty. Send:' => 'Applications open each spring to LSU teaching faculty and close in mid-May. Send:',
    ' [Editor: confirm how a co-taught course shares the stipend.]' => '',
  ];
  $guide = $node_at($alias);
  if (!$guide || !$guide->hasField('field_scroll_section')) {
    throw new \RuntimeException("No guide at $alias.");
  }
  $latest = $nodes->getLatestRevisionId($guide->id());
  if ($latest && (int) $latest !== (int) $guide->getRevisionId()) {
    throw new \RuntimeException("node/{$guide->id()} has a newer draft (revision $latest). Publish or discard it first.");
  }
  $changed = 0;
  // Fixes one paragraph and those under it, saving each changed one as a
  // new revision and pointing its parent at it. TRUE when anything changed.
  $fix = function (Paragraph $paragraph) use (&$fix, $apply, $replacements, &$changed): bool {
    $dirty = FALSE;
    foreach (['field_item_title', 'field_flow_note', 'field_block_body'] as $name) {
      if (!$paragraph->hasField($name) || $paragraph->get($name)->isEmpty()) {
        continue;
      }
      $value = (string) $paragraph->get($name)->value;
      $new = strtr($value, $replacements);
      if ($new === $value) {
        continue;
      }
      echo ($apply ? 'Updating' : 'Dry run: would update') . " {$paragraph->bundle()} {$name}: “" . mb_substr(trim(strip_tags($value)), 0, 70) . '…”' . PHP_EOL;
      $changed++;
      $dirty = TRUE;
      if ($apply) {
        $item = $paragraph->get($name)->first()->getValue();
        $item['value'] = $new;
        $paragraph->set($name, $item);
      }
    }
    foreach (['field_guide_blocks', 'field_flow_steps', 'field_accordion_items'] as $name) {
      if (!$paragraph->hasField($name)) {
        continue;
      }
      foreach ($paragraph->get($name) as $delta => $ref) {
        $child = $ref->entity;
        if ($child instanceof Paragraph && $fix($child)) {
          $dirty = TRUE;
          if ($apply) {
            $paragraph->get($name)->set($delta, [
              'target_id' => $child->id(),
              'target_revision_id' => $child->getRevisionId(),
            ]);
          }
        }
      }
    }
    if ($dirty && $apply) {
      $paragraph->setNewRevision(TRUE);
      $paragraph->save();
    }
    return $dirty;
  };
  foreach ($guide->get('field_scroll_section') as $delta => $item) {
    $section = $item->entity;
    if ($section instanceof Paragraph && $fix($section) && $apply) {
      $guide->get('field_scroll_section')->set($delta, [
        'target_id' => $section->id(),
        'target_revision_id' => $section->getRevisionId(),
      ]);
    }
  }
  if ($changed === 0) {
    echo 'Nothing to update: the dates are already current, or an editor has reworded them.' . PHP_EOL;
    return;
  }
  if (!$apply) {
    echo 'Run again with -- dates=1 apply=1.' . PHP_EOL;
    return;
  }
  $guide->setNewRevision(TRUE);
  $guide->setRevisionLogMessage('Application dates updated (palefire_guide_faculty_fellowship.php dates=1).');
  $guide->save();
  echo "Done: node/{$guide->id()} saved as a new revision. Run: drush cr" . PHP_EOL;
  return;
}

// Create the guide. ----------------------------------------------------------

foreach (['guide_section', 'guide_text', 'guide_stats', 'guide_stat', 'guide_flow', 'guide_flow_step', 'guide_accordion', 'accordion_item'] as $id) {
  if (!\Drupal::entityTypeManager()->getStorage('paragraphs_type')->load($id)) {
    throw new \RuntimeException("Paragraph type '$id' not found. Run palefire_guide_setup.php and palefire_guide_blocks_setup.php first.");
  }
}

// Found by alias, not title: the old program page has the same title.
$taken = $aliases->getPathByAlias($alias);
if ($taken !== $alias) {
  echo "Skipped: $alias is already used by $taken. Delete that page first to rebuild it, or pass path=<alias>." . PHP_EOL;
  return;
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

// Figures from the theme's fellows file, so they match the band. ----------

$fellow_count = 24;
$first_year = 2023;
$file = DRUPAL_ROOT . '/' . \Drupal::service('extension.list.theme')->getPath('palefire') . '/data/faculty-fellows.json';
$data = is_readable($file) ? json_decode((string) file_get_contents($file), TRUE) : NULL;
if (is_array($data['fellows'] ?? NULL) && $data['fellows']) {
  $years = array_filter(array_map(fn ($f) => (int) ($f['cohort'] ?? 0), $data['fellows']));
  $fellow_count = count($data['fellows']);
  $first_year = $years ? min($years) : $first_year;
}
echo "Figures: $fellow_count fellows since $first_year." . PHP_EOL;

// Block helpers (same shapes as palefire_guide_donating.php). ------------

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

// The guide. ----------------------------------------------------------------

$sections = [
  $section('About the fellowship', [
    $text(NULL, <<<'HTML'
<p>Each year, a small group of LSU faculty join Special Collections as Faculty Fellows. Working with our archivists, curators and librarians, each fellow designs or redesigns a course around the rare books, manuscripts, photographs and archives at Hill Memorial Library.</p>
<p>The fellowship has two goals: to bring more LSU students into contact with primary sources, and to build a community of faculty who teach with them.</p>
HTML),
    $stats(NULL, [
      [(string) $fellow_count, 'Faculty Fellows so far'],
      ['$2,500', 'Stipend for each fellow'],
      [(string) $first_year, 'First cohort'],
    ]),
  ]),
  $section('How the year goes', [
    $flow(NULL, [
      ['Apply by mid-May', 'A short proposal, a teaching statement and a CV. Decisions by July.', 'start'],
      ['Orientation in August', 'Four days in Special Collections: the collections, the Reading Room and teaching with primary sources.', 'step'],
      ['Meet through the fall', 'Every two weeks, with the other fellows and Special Collections staff, while you build the course.', 'step'],
      ['Teach the course', 'Your students work with the collections in class and in the Reading Room.', 'step'],
    ], 'Dates for each year are announced when applications open.'),
    $text('Past fall meetings', <<<'HTML'
<ul>
<li>Developing Primary Source Literacy in the Classroom</li>
<li>Learning from Collections as Data</li>
<li>Building Digital Collections and Editions in the Classroom</li>
</ul>
HTML),
  ]),
  $section('What you get', [
    $text(NULL, <<<'HTML'
<ul>
<li><strong>A $2,500 stipend</strong> for the fellowship year.</li>
<li><strong>Time with the collections</strong>, guided by the archivists and curators who know them best.</li>
<li><strong>Help shaping assignments</strong> around primary sources, from a single class visit to a semester-long project.</li>
<li><strong>A cohort</strong> of colleagues from across campus who teach with archives too.</li>
</ul>
HTML),
  ]),
  $section('How to apply', [
    $text(NULL, <<<'HTML'
<p>Applications open each spring to LSU teaching faculty and close in mid-May. Send:</p>
<ol>
<li>A brief curriculum development proposal: the course, and how you would use Special Collections in it.</li>
<li>A brief statement of your teaching philosophy, focused on student research.</li>
<li>Your current CV.</li>
</ol>
<p>[fellows:apply]</p>
HTML),
  ]),
  $section('Fellows by cohort', [
    $text(NULL, <<<'HTML'
<p>Every fellow so far, by cohort, with the course they built and the collections they worked with. Switch to List to see them all at once.</p>
<p>[fellows]</p>
HTML),
  ]),
  $section('Questions', [
    $accordion(NULL, [
      ['Who can apply?', '<p>LSU faculty who teach, from any department. The course can be new or one you already teach.</p>'],
      ['How many fellows are chosen each year?', '<p>Five to eight, so each fellow gets time with the collections and with staff.</p>'],
      ['How much time does it take?', '<p>Four days of orientation in August, then a meeting every two weeks through the fall, plus the time you spend building the course.</p>'],
      ['Can two of us apply together?', '<p>Yes, if you co-teach the course. Please say so in the proposal.</p>'],
      ['Do my students need any experience with archives?', '<p>No. Special Collections staff teach students how to find and handle materials, in class or in the Reading Room.</p>'],
    ]),
    $text(NULL, '<p>Questions about the fellowship? Email Special Collections at <a href="mailto:special@lsu.edu">special@lsu.edu</a>.</p>', 'callout'),
  ]),
];

if (!$apply) {
  echo "Dry run: would create '$title' at $alias, unpublished, with " . count($sections) . ' sections. Run again with -- apply=1.' . PHP_EOL;
  return;
}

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
    echo 'Skipped: Guide owner: no Staff node titled like "Kyle Tanglao" was found. Set it on the page.' . PHP_EOL;
  }
}

$values = [
  'type' => 'modular_page',
  'title' => $title,
  'status' => 0,
  'field_scroll_section' => $sections,
  'path' => ['alias' => $alias],
];
if (isset($node_fields['field_modular_type'])) {
  $values['field_modular_type'] = 'guide';
}
if (isset($node_fields['field_intro'])) {
  $values['field_intro'] = $html('<p>A year-long fellowship for LSU teaching faculty: build a course around the rare books, manuscripts and archives at Hill Memorial Library, with Special Collections staff alongside you.</p>');
}
if ($owner !== NULL) {
  $values['field_guide_owner'] = ['target_id' => $owner];
}

$page = Node::create($values);
$page->setRevisionLogMessage("Guide: $title (palefire_guide_faculty_fellowship.php).");
$page->save();
echo 'Created unpublished guide page: node/' . $page->id() . ' (' . $page->toUrl('canonical', ['absolute' => TRUE])->toString() . ')' . PHP_EOL;
echo 'Check the [Editor: …] note, review, publish, then run with -- retire=1 to retire the old program page.' . PHP_EOL;

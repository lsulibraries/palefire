<?php

/**
 * @file
 * Guide page: "Class Requests: A Proposal", as an unpublished Modular page
 * in guide mode. It proposes moving Special Collections class requests onto
 * the /v2 site: one request form, a record for each class that the
 * instruction team can see and assign, statuses, a calendar the team
 * controls, and LibAnswers kept for the email thread with the instructor.
 *
 *   drush php:script scripts/palefire_guide_class_requests.php
 *   drush php:script scripts/palefire_guide_class_requests.php -- apply=1
 *   drush cr
 *
 * Without apply=1 it only checks and reports what it would do.
 *
 * Optional arguments after "--":
 *   apply=1               Make the change.
 *   format=<text format>  Text format for the guide's text (default: the
 *                         WYSIWYG format).
 *   path=<alias>          The guide's alias (default
 *                         /v2/special/guides/class-requests).
 *
 * The proposal answers the instruction team’s working document on revising
 * the course request system (Fall 2026) and the comments on it. It is an
 * internal proposal: review it before publishing, or keep it unpublished
 * and share the link with the team.
 *
 * Creates one Modular page, UNPUBLISHED, owned by Kyle Tanglao when a Staff
 * node with that name exists. It stops if the guide's alias is taken.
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
$alias = '/' . trim($args['path'] ?? '/v2/special/guides/class-requests', '/');
$title = 'Class Requests: A Proposal';

foreach (['guide_section', 'guide_text', 'guide_flow', 'guide_flow_step', 'guide_status_board', 'guide_status_item', 'guide_accordion', 'accordion_item'] as $id) {
  if (!\Drupal::entityTypeManager()->getStorage('paragraphs_type')->load($id)) {
    throw new \RuntimeException("Paragraph type '$id' not found. Run palefire_guide_setup.php and palefire_guide_blocks_setup.php first.");
  }
}

$taken = \Drupal::service('path_alias.manager')->getPathByAlias($alias);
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

// Block helpers (same shapes as palefire_guide_faculty_fellowship.php). ----

$html = fn (string $markup) => ['value' => trim($markup), 'format' => $format];
$keep = fn (array $values) => array_filter($values, fn ($v) => $v !== NULL);

$text = fn (?string $heading, string $body, string $style = 'default') => Paragraph::create($keep([
  'type' => 'guide_text',
  'field_block_title' => $heading,
  'field_block_body' => $html($body),
  'field_text_style' => $style,
]));

// Steps: [title, note, kind (start|step|question|person)].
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

// Items: [state (done|running|attention|todo), title, note].
$board = function (?string $heading, array $items, string $intro = '') use ($html, $keep): Paragraph {
  $children = [];
  foreach ($items as [$state, $item_title, $note]) {
    $children[] = Paragraph::create([
      'type' => 'guide_status_item',
      'field_status_state' => $state,
      'field_item_title' => $item_title,
      'field_status_note' => $html('<p>' . $note . '</p>'),
    ]);
  }
  return Paragraph::create($keep([
    'type' => 'guide_status_board',
    'field_block_title' => $heading,
    'field_block_intro' => $intro !== '' ? $html($intro) : NULL,
    'field_status_items' => $children,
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
  $section('The proposal', [
    $text(NULL, <<<'HTML'
<p>Instructors request a class through one form on the Libraries website. Each request becomes a record the whole instruction team can see, assign and move through a short set of statuses. Confirmed classes appear on a calendar the team controls.</p>
<p>LibAnswers stays for one job: the email conversation with the instructor. Aeon is kept out of the first release, so it can’t hold up the rest.</p>
HTML),
    $text(NULL, '<p>This page is a proposal for the instruction team to discuss. Nothing here has been built yet.</p>', 'callout'),
  ]),
  $section('What isn’t working today', [
    $text(NULL, <<<'HTML'
<ul>
<li><strong>Requests live in several places.</strong> A form, a LibAnswers ticket, a SharePoint calendar, LibCal and personal email each hold part of a class.</li>
<li><strong>No one can see where a request stands.</strong> Librarians who aren’t copied on a thread can’t tell whether a class is confirmed, scheduled or pulled.</li>
<li><strong>Scheduling runs through one person.</strong> Librarians on the instruction team can’t easily schedule their own classes.</li>
<li><strong>The teaching calendar is separate from room bookings.</strong> Classes need to line up with the lecture hall and building calendars, and today they don’t.</li>
<li><strong>Attachments go missing.</strong> Instructors upload syllabi and assignments, but the files don’t reach the LibAnswers ticket.</li>
<li><strong>There’s no lasting record.</strong> Past classes are hard to count or look back on.</li>
</ul>
HTML),
  ]),
  $section('How a request would move', [
    $flow(NULL, [
      ['An instructor fills in the request form', 'On the Libraries website: course, section, enrollment, the assignment or learning goals, items wanted, one to three preferred dates, the syllabus, and a preferred librarian.', 'start'],
      ['A class record is created', 'The record holds everything from the form. A LibAnswers ticket is opened at the same time for the email thread with the instructor.', 'step'],
      ['The coordinator or a librarian takes it', 'One or more librarians are assigned. Anyone on the team can change the assignment later.', 'person'],
      ['Is one of the preferred dates possible?', 'If not, the librarian proposes another date through the ticket.', 'question'],
      ['Confirmed and scheduled', 'The class appears on the team’s calendar, and the instructor and librarians get a calendar invite.', 'step'],
      ['Items paged, class taught, items reshelved', 'Each step is a status on the record, so everyone can see it.', 'step'],
      ['The record stays', 'Every class is kept for reports by term, department and librarian.', 'start'],
    ], 'Statuses: Received, Confirmed, Scheduled, Paged, Taught, Reshelved.'),
  ]),
  $section('What the team asked for', [
    $accordion(NULL, [
      ['An easy request form for instructors', '<p>One form on the Libraries website, built like the Ask forms the site already sends into LibAnswers. Its fields prompt instructors to tell us more: the assignment, learning goals and items wanted.</p>'],
      ['A drop-down to choose a librarian', '<p>The form offers the instruction team by name. The choice assigns the record, and the team can change it later.</p>'],
      ['A ticket that copies everyone', '<p>Each request opens a LibAnswers ticket that copies the assigned librarians. Replies from the instructor or any librarian reach everyone on it.</p>'],
      ['Adding and removing librarians', '<p>Assignment is a field on the record, not a fixed email list, so it can change as plans do.</p>'],
      ['Progress updates on the ticket', '<p>Statuses on the record (Received, Confirmed, Scheduled, Paged, Taught, Reshelved), visible on a team dashboard.</p>'],
      ['Proposed times and calendar invites', '<p>Instructors give one to three preferred dates on the form. When a class is confirmed, it goes on the team’s calendar and everyone gets an invite.</p>'],
      ['A record for the future', '<p>Every request is kept and can be exported by term, department or librarian.</p>'],
      ['An activity in Aeon', '<p>Planned for a later phase (see Rollout). Until then, the record lists the items wanted so they can be entered in Aeon by hand.</p>'],
    ], '<p>The working document on revising the course request system listed these needs. Each one maps to part of the proposal.</p>'),
  ]),
  $section('How it would be built', [
    $text(NULL, <<<'HTML'
<ul>
<li><strong>Request form:</strong> on the /v2 site, using the same approach as the site’s current Ask forms, with spam protection.</li>
<li><strong>Class records:</strong> a content type for class requests, with statuses managed by Drupal’s core workflow tools.</li>
<li><strong>Staff dashboard:</strong> an admin view of every request, filtered by status, librarian and term, visible only to the instruction team.</li>
<li><strong>Calendar:</strong> a calendar view of confirmed classes, plus a calendar feed that Outlook and the building calendars can subscribe to.</li>
<li><strong>Emails and invites:</strong> sent when a record is created, assigned or scheduled, from a shared Special Collections address.</li>
<li><strong>Syllabi and files:</strong> kept in Drupal’s private file storage, never public.</li>
</ul>
<p>The code would live in a small module of its own, apart from the theme, and be deployed like the site’s other modules.</p>
HTML),
  ]),
  $section('Rollout', [
    $board(NULL, [
      ['todo', 'Now: fix missing attachments', 'Find out why syllabi uploaded to the current form don’t reach the LibAnswers ticket, and fix it. This helps right away, whatever the team decides.'],
      ['todo', 'Phase 1: form, records and dashboard', 'The request form, class records, librarian assignment, statuses, the LibAnswers ticket and the staff dashboard.'],
      ['todo', 'Phase 2: calendar and invites', 'The class calendar, its feed for Outlook and the building calendars, and invites when a class is scheduled.'],
      ['todo', 'Phase 3: Aeon', 'Either a custom Aeon activity export template, as other libraries have done, or the Aeon API if Atlas Systems confirms it is available to LSU.'],
    ], '<p>Each phase is usable on its own. We would run Phase 1 alongside the current process for one semester before retiring anything.</p>'),
  ]),
  $section('Trade-offs and risks', [
    $text(NULL, <<<'HTML'
<ul>
<li><strong>We maintain it.</strong> We gain our own data, one place for every class and a calendar we control. In return, the system is ours to keep running instead of a vendor’s.</li>
<li><strong>Email stays in LibAnswers.</strong> Building email threads into the website would be the hardest part to get right, so the proposal leaves that to LibAnswers.</li>
<li><strong>The calendar must match room bookings.</strong> It only helps if the lecture hall and building calendars use the same source.</li>
<li><strong>Aeon may stay manual.</strong> Direct integration may never be possible, so the first two phases don’t depend on it.</li>
<li><strong>Accounts.</strong> Every librarian who handles classes needs a website login with the instruction team role.</li>
</ul>
HTML),
  ]),
  $section('Decisions for the team', [
    $text(NULL, <<<'HTML'
<ol>
<li>Do we agree to move class requests onto the Libraries website?</li>
<li>Which calendar is the source of truth for class times and rooms: the SharePoint teaching calendar, the building and lecture hall calendar, or the new class calendar?</li>
<li>Which fields should the request form ask for?</li>
<li>Which shared address should requests and invites come from?</li>
<li>Who coordinates requests that don’t name a librarian?</li>
</ol>
HTML),
    $text(NULL, '<p>Comments on this proposal are welcome. Email Special Collections at <a href="mailto:special@lsu.edu">special@lsu.edu</a>.</p>', 'callout'),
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
  $values['field_intro'] = $html('<p>A proposal to bring Special Collections class requests into one place on the Libraries website: one form, one record for each class, a shared view of where every request stands, and a calendar the team controls.</p>');
}
if ($owner !== NULL) {
  $values['field_guide_owner'] = ['target_id' => $owner];
}

$page = Node::create($values);
$page->setRevisionLogMessage("Guide: $title (palefire_guide_class_requests.php).");
$page->save();
echo 'Created unpublished guide page: node/' . $page->id() . ' (' . $page->toUrl('canonical', ['absolute' => TRUE])->toString() . ')' . PHP_EOL;
echo 'Review it, then publish it or share the unpublished link with the instruction team.' . PHP_EOL;

<?php

/**
 * @file
 * Fills the Quick Start content type (palefire_quick_start_setup.php) with
 * the three guides the theme draws today, word for word: Special
 * Collections (A, B, C), Oral History: Research (1, 2, 3) and Oral
 * History: Create (A, B, C).
 *
 *   drush php:script themes/custom/palefire/scripts/palefire_quick_start_import.php
 *   drush php:script themes/custom/palefire/scripts/palefire_quick_start_import.php -- apply=1
 *   drush php:script themes/custom/palefire/scripts/palefire_quick_start_import.php -- apply=1 link=1
 *   drush cr
 *
 * Without apply=1 it only reports what it would do.
 *
 * - The screenshots, now in the theme's images/guides/special-collections/,
 *   are copied to public://quick-start/ and become Image media items, with
 *   their alt text. One already made is reused.
 * - Find Item and Request Item, used by both Special Collections and Oral
 *   History, become Paragraphs Library items when the library is enabled,
 *   so one edit changes every guide; otherwise each guide gets a copy.
 * - A guide whose Name already exists is left as it is: re-running never
 *   overwrites what editors changed.
 * - link=1 also points the pages at their guides: the landing heroes of
 *   /v2/special and /v2/oralhistory, and Oral History's Create tab (anchor
 *   "record"), through their Quick Start field. Each page gets a new
 *   revision. Until the theme reads that field the pages don't change; once
 *   it does, the guide shows from the node.
 *
 * It stops, saving nothing, when the content type or its fields are missing.
 * A page with a newer draft than its published revision is skipped.
 */

declare(strict_types=1);

use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\field\Entity\FieldConfig;
use Drupal\file\Entity\File;
use Drupal\media\Entity\Media;
use Drupal\node\Entity\Node;
use Drupal\node\NodeInterface;
use Drupal\node\Entity\NodeType;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\paragraphs\Entity\ParagraphsType;
use Drupal\paragraphs\ParagraphInterface;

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
$link = ($args['link'] ?? '') === '1';
$prefix = $apply ? '' : '[dry run] ';

if (!NodeType::load('quick_start') || !FieldConfig::loadByName('node', 'quick_start', 'field_qs_paths')
  || !ParagraphsType::load('quick_start_stop') || !FieldConfig::loadByName('paragraph', 'quick_start_stop', 'field_qs_shots')) {
  echo "The Quick Start content type isn’t set up. Run palefire_quick_start_setup.php -- apply=1 first.\n";
  return;
}
$library = \Drupal::moduleHandler()->moduleExists('paragraphs_library') && ParagraphsType::load('from_library');
$format = FieldConfig::loadByName('node', 'quick_start', 'field_qs_intro')->getSetting('allowed_formats')[0] ?? 'basic_html';

// The Image media type and its source field.
$media_type = NULL;
foreach (\Drupal::entityTypeManager()->getStorage('media_type')->loadMultiple() as $candidate) {
  if ($candidate->getSource()->getPluginId() === 'image' && ($media_type === NULL || $candidate->id() === 'image')) {
    $media_type = $candidate;
  }
}
$source_field = $media_type->getSource()->getSourceFieldDefinition($media_type)->getName();
$images = DRUPAL_ROOT . '/' . \Drupal::service('extension.list.theme')->getPath('palefire') . '/images/guides/special-collections/';
$folder = 'public://quick-start';
$fs = \Drupal::service('file_system');

// The guides, as the theme draws them today. -------------------------------------
// A stop: icon, label, note; then href (+ newtab), or detail (paragraphs),
// button [label, url] and shots [file, alt, mark "x y w h"].
$find = [
  'icon' => 'search', 'label' => 'Find Item', 'note' => 'In the catalog',
  'detail' => ['Search the catalog, then open the item’s record. It lists the contents, the abstract, a link to the finding aid when there is one, and the format. Scroll down to the Holdings and Available tabs.'],
  'shots' => [['catalog-record.webp', 'A catalog record for the William Y. Dixon papers, with Holdings and Available tabs below it.', '']],
  'button' => ['Search the library catalog', 'https://catalog.lib.lsu.edu'],
  'library' => 'Find Item (catalog)',
];
$request = [
  'icon' => 'file-signature', 'label' => 'Click Request Item', 'note' => 'Bottom right area',
  'detail' => ['On the Available tab, choose Request Item at the end of the row you want. Then sign in: LSU students, faculty and staff use single sign-on, and everyone else signs in or registers as a Guest. You don’t need to be affiliated with LSU.'],
  'shots' => [['available-tab.webp', 'The Available tab: a table of copies, each with a Request Item link in the last column, outlined.', '85 46 11.6 39']],
  'library' => 'Click Request Item (catalog)',
];
$book_visit = ['book-visit.webp', 'The end of the request form: Reading Room and Appointment menus, a New Appointment button, and Submit Request to View In-Person.', ''];
$duplication = ['duplication-switch.webp', 'The request form’s Item Information, with the Switch to Duplication Order Form button at the top right, outlined.', '74.2 6 24.6 25'];
$ask_oh = '#ask-question';

$guides = [
  [
    'name' => 'Special Collections',
    'heading' => 'Quick Start Guide',
    'numbering' => 'letters',
    'intro' => '<p>Special Collections materials don’t circulate. Choose one of <strong>three ways</strong> to start: see it in the Reading Room (A), order a digital copy (B), or have a librarian help you find what you need first (C).</p>',
    'link' => ['Full guide', '/v2/special/guides/special-collections'],
    'paths' => [
      ['See it', 'in person', FALSE, [
        $find,
        $request,
        [
          'icon' => 'calendar-check', 'label' => 'Book a visit', 'note' => 'Recommended',
          'detail' => ['The request form fills in the item for you; add the box number from the finding aid. Choose an appointment, or New Appointment, then Submit Request to View In-Person. Appointments aren’t required, but with one your materials are waiting when you arrive.'],
          'shots' => [$book_visit],
        ],
        ['icon' => 'book-reader', 'label' => 'Read it at Hill', 'note' => 'Staff bring it to you', 'href' => '/v2/special/readingroom'],
      ]],
      ['Get a', 'digital copy', FALSE, [
        $find,
        $request,
        [
          'icon' => 'exchange', 'label' => 'Switch to duplication', 'note' => 'Top right of the form',
          'detail' => ['Choose Switch to Duplication Order Form at the top right of the request form. Then list what to copy under Selections To Be Reproduced, with box and folder numbers from the finding aid, and pick a format and delivery method.'],
          'shots' => [$duplication],
        ],
        [
          'icon' => 'paper-plane', 'label' => 'Pay invoice to receive copies', 'note' => 'Invoice in 24–48 hours',
          'detail' => ['Photocopies and low-resolution PDF scans cost 50 cents an item, and high-resolution JPEG or TIFF scans $1 an item, plus a $10 processing fee per order; one fee covers requests you submit together. Staff email an invoice with payment instructions, usually within 24–48 hours (not counting weekends and holidays). Allow 5–7 business days for the order; your scans are emailed in the format you chose.'],
        ],
      ]],
      ['Ask an', 'expert for help', FALSE, [
        ['icon' => 'comments-alt', 'label' => 'Reach out', 'note' => 'AskUs or email form', 'href' => '#ask-question'],
        ['icon' => 'lightbulb-on', 'label' => 'Receive guidance', 'note' => 'Where to look first'],
        $find,
        ['icon' => 'repeat', 'label' => 'Start options A or B', 'note' => 'Thank your librarian'],
      ]],
    ],
    'notes_title' => 'Before you visit',
    'notes' => '<ul><li>You don’t need to be affiliated with LSU: <a href="https://specialcollections.lib.lsu.edu/RemoteAuth/aeon.dll">sign in or register</a> as a Guest.</li><li>Appointments aren’t required, but with one your materials are waiting when you arrive.</li><li>Staff bring the materials to you in the Reading Room at Hill.</li><li>Scans are 50 cents an item ($1 at high resolution), plus a $10 fee per order, emailed in 5–7 business days.</li></ul>',
    'buttons' => [['Full guide', '/v2/special/guides/special-collections'], ['Prices', '/v2/special/guides/special-collections#copy-prices']],
    'page' => '/v2/special',
    'tab' => NULL,
  ],
  [
    'name' => 'Oral History: Research',
    'heading' => 'Quick Start Guide',
    'numbering' => 'numbers',
    'intro' => '<p>Louisiana’s largest oral history collection, many of its interviews online. <strong>Three steps</strong> to an interview: discover it (1), request it (2), then listen your way (3): in the Reading Room at Hill, or on your own device.</p>',
    'link' => ['Collections', '/oralhistory/collections'],
    'paths' => [
      ['Discover', 'an interview', FALSE, [
        ['icon' => 'search', 'label' => 'Search interviews', 'note' => 'In Combined Search', 'href' => '/v2/search?mode=special&source%5B%5D=oral_histories'],
        [
          'icon' => 'file-alt', 'label' => 'Read its abstract', 'note' => 'A PDF summary',
          'detail' => ['Most interviews have an abstract, a PDF summary of the conversation. Open it from the interview’s row in the results: PDF Abstract.'],
        ],
      ]],
      ['Request', 'it', FALSE, [
        $find,
        $request,
        [
          'icon' => 'exchange', 'label' => 'Choose a visit or a copy', 'note' => 'On the request form',
          'detail' => [
            'To listen at Hill, choose Submit Request to View In-Person. The Reading Room is walk-in during open hours, so no appointment is needed.',
            'For a copy of your own, choose Switch to Duplication Order Form at the top right of the form, then say whether you need the recording, the transcript or both.',
          ],
          'shots' => [$book_visit, $duplication],
        ],
      ]],
      ['Listen', 'your way', TRUE, [
        ['icon' => 'headphones-alt', 'label' => 'In the Reading Room', 'note' => 'Walk in during open hours', 'href' => '/v2/special/readingroom'],
        [
          'icon' => 'download', 'label' => 'On your own device', 'note' => 'Your copy, once paid',
          'detail' => ['Staff email an invoice with payment instructions, usually within 24–48 hours (not counting weekends and holidays). Once it’s paid, your copy is sent to you to keep, to play on your own computer or phone.'],
        ],
      ]],
    ],
    'notes_title' => 'Before you visit',
    'notes' => '<ul><li>Many interviews are online, in the <a href="https://louisianadigitallibrary.org/lsu-thwcoh">Louisiana Digital Library</a>.</li><li>Access is in the Reading Room at Hill, walk-in during open hours: no appointment needed.</li><li>Copies of recordings and transcripts are ordered as Special Collections copies are, for a small fee.</li><li>You don’t need to be affiliated with LSU: sign in or register as a Guest in the <a href="https://specialcollections.lib.lsu.edu/RemoteAuth/aeon.dll">request system</a>.</li><li>Questions? <a href="#ask-question">Reach out</a> to the Williams Center.</li></ul>',
    'buttons' => [['Collections', '/oralhistory/collections'], ['FAQs', 'https://askus.lib.lsu.edu/search/?t=0&g=12395'], ['Prices', '/v2/special/guides/special-collections#copy-prices']],
    'page' => '/v2/oralhistory',
    'tab' => NULL,
  ],
  [
    'name' => 'Oral History: Create',
    'heading' => 'Record your own',
    'numbering' => 'letters',
    'intro' => '<p>Record an oral history yourself or with the Williams Center, so what you record is kept. Choose one of <strong>three ways</strong>: learn how (A), start a project (B), or get help (C).</p>',
    'link' => NULL,
    'paths' => [
      ['Learn', 'how', FALSE, [
        [
          'icon' => 'chalkboard-teacher', 'label' => 'Workshops', 'note' => 'Planning to interviewing',
          'detail' => ['Are you interested in learning about oral history best practices? At our workshops, you will learn about project planning, doing background research, conducting interviews, and what happens to the interview afterward, all based on best practices established by the Oral History Association.'],
        ],
        [
          'icon' => 'users-class', 'label' => 'Seminars', 'note' => 'Taught at LSU',
          'detail' => ['Please stay tuned for announcements on upcoming oral history seminars taught at LSU.'],
        ],
      ]],
      ['Start a', 'project', FALSE, [
        [
          'icon' => 'clipboard-list', 'label' => 'Create your own', 'note' => 'Our guide to getting started',
          'detail' => [
            'If you would like to do your own oral history project but are not sure where to start, take our advice. Start small and manageable and go from there. Think about what you want as a final product and what resources are available to you, and arrange your timeline, your goals, and your action items around that.',
            'We are happy to provide project planning advice via a consultation and/or training. If you would like to take it to another level and think partnering with the Williams Center could work for you, see Collaborate, the next step.',
          ],
        ],
        [
          'icon' => 'handshake', 'label' => 'Collaborate', 'note' => 'A partnership with the Center',
          'detail' => [
            'Finding like-minded organizations is the first step in creating meaningful partnerships, which is at the heart of the Center’s mission to document Louisiana’s diverse cultural history. We rely on your expertise about your subject, and in return, we provide leadership, expertise, and educational tools for oral history best practices.',
            'When partnering with the Williams Center, there are a variety of potential relationships to explore. The Center offers the following services, which vary case by case depending on the needs of the project and available resources: training, consultations, equipment loans, and collaboration on resource-seeking and presentation. Partners are responsible for providing interviews that meet the Center’s collection development criteria. If they are able to provide transcription or indexing of interviews, this will speed up the Center’s ability to process and provide public access to those interviews.',
            'To that end, Williams Center staff will advise on best practices and will loan digital field recorders that record audio in preservation-quality format (.wav). The Center will preserve the master files and create compressed user copies for access. We are also able to partner with additional repositories to ensure that several copies of the interview collections exist via multiple access points.',
          ],
        ],
      ]],
      ['Get', 'help', FALSE, [
        ['icon' => 'comments-alt', 'label' => 'Reach out', 'note' => 'AskUs or email', 'href' => $ask_oh],
        [
          'icon' => 'calendar-check', 'label' => 'Consultations', 'note' => 'By appointment',
          'detail' => ['Are you incorporating oral history into your research? If you are interested in learning more about using our existing primary sources or creating new oral history interviews for your research or curriculum, contact Williams Center Director Jennifer Abraham Cramer to schedule a consultation.'],
          'button' => ['Email Jennifer Abraham Cramer', 'mailto:jabrah1@lsu.edu'],
        ],
      ]],
    ],
    'notes_title' => 'Before you record',
    'notes' => '<ul><li>Workshops follow the Oral History Association’s best practices, from planning to what happens after the interview.</li><li>Start small: decide what you want as a final product, then plan your timeline around it.</li><li>Research consultations are by appointment, in the Reading Room at Hill.</li></ul>',
    'buttons' => [],
    'page' => '/v2/oralhistory',
    'tab' => 'record',
  ],
];

// Helpers ---------------------------------------------------------------------------
$uri = static fn (string $url): string => str_starts_with($url, '/') || str_starts_with($url, '#') ? 'internal:' . $url : $url;
$text = static fn (array $paragraphs): array => [
  'value' => implode("\n", array_map(static fn (string $p): string => '<p>' . $p . '</p>', $paragraphs)),
  'format' => $format,
];

// A screenshot's media item: the theme's file, copied in once.
$media_cache = [];
$media = static function (string $file, string $alt) use (&$media_cache, $images, $folder, $fs, $media_type, $source_field, $apply): ?int {
  if (isset($media_cache[$file])) {
    return $media_cache[$file];
  }
  if (!is_file($images . $file)) {
    echo "Missing screenshot $images$file: left out.\n";
    return NULL;
  }
  $target = "$folder/$file";
  $found = \Drupal::entityTypeManager()->getStorage('file')->loadByProperties(['uri' => $target]);
  $existing = $found ? reset($found) : NULL;
  if ($existing) {
    $ids = \Drupal::entityQuery('media')->accessCheck(FALSE)
      ->condition('bundle', $media_type->id())->condition($source_field . '.target_id', $existing->id())->range(0, 1)->execute();
    if ($ids) {
      return $media_cache[$file] = (int) reset($ids);
    }
  }
  if (!$apply) {
    echo "[dry run] Would add the screenshot $file to the media library.\n";
    return $media_cache[$file] = 0;
  }
  if (!$existing) {
    $fs->prepareDirectory($folder, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);
    $copied = $fs->copy($images . $file, $target, FileExists::Rename);
    $existing = File::create(['uri' => $copied, 'status' => 1]);
    $existing->save();
  }
  [$width, $height] = @getimagesize($fs->realpath($existing->getFileUri()) ?: '') ?: [NULL, NULL];
  $item = Media::create([
    'bundle' => $media_type->id(),
    'name' => 'Quick Start: ' . $file,
    'status' => 1,
    $source_field => ['target_id' => $existing->id(), 'alt' => $alt, 'width' => $width, 'height' => $height],
  ]);
  $item->save();
  echo "Added the screenshot $file to the media library.\n";
  return $media_cache[$file] = (int) $item->id();
};

// A stop paragraph, unsaved (its host saves it).
$build_stop = static function (array $stop) use ($uri, $text, $media): Paragraph {
  $values = [
    'type' => 'quick_start_stop',
    'field_qs_label' => $stop['label'],
    'field_qs_note' => $stop['note'] ?? '',
    'field_qs_icon' => $stop['icon'],
  ];
  if (isset($stop['href'])) {
    $values['field_qs_link_to'] = ['uri' => $uri($stop['href'])];
    $values['field_qs_newtab'] = (int) ($stop['newtab'] ?? FALSE);
  }
  if (isset($stop['detail'])) {
    $values['field_qs_detail'] = $text($stop['detail']);
  }
  if (isset($stop['button'])) {
    $values['field_qs_button'] = ['uri' => $uri($stop['button'][1]), 'title' => $stop['button'][0]];
  }
  $shots = [];
  foreach ($stop['shots'] ?? [] as [$file, $alt, $mark]) {
    if ($id = $media($file, $alt)) {
      $shots[] = Paragraph::create(['type' => 'quick_start_shot', 'field_qs_image' => ['target_id' => $id], 'field_qs_mark' => $mark]);
    }
  }
  $values['field_qs_shots'] = $shots;
  return Paragraph::create($values);
};

// A shared stop: one library item, used through a From library paragraph.
$library_cache = [];
$stop_or_library = static function (array $stop) use (&$library_cache, $library, $build_stop, $apply): Paragraph {
  if (!$library || !isset($stop['library'])) {
    return $build_stop($stop);
  }
  $label = $stop['library'];
  if (!isset($library_cache[$label])) {
    $storage = \Drupal::entityTypeManager()->getStorage('paragraphs_library_item');
    $found = $storage->loadByProperties(['label' => $label]);
    $item = $found ? reset($found) : NULL;
    if (!$item && $apply) {
      $item = $storage->create(['label' => $label, 'paragraphs' => [$build_stop($stop)]]);
      $item->save();
      echo "Added \"$label\" to the Paragraphs Library.\n";
    }
    elseif (!$item) {
      echo "[dry run] Would add \"$label\" to the Paragraphs Library.\n";
    }
    $library_cache[$label] = $item ? (int) $item->id() : 0;
  }
  return Paragraph::create(['type' => 'from_library', 'field_reusable_paragraph' => ['target_id' => $library_cache[$label]]]);
};

// The guides ---------------------------------------------------------------------
echo $library
  ? "Find Item and Request Item come from the Paragraphs Library.\n"
  : "The Paragraphs Library is not enabled: each guide gets its own copy of Find Item and Request Item.\n";
$nodes = [];
foreach ($guides as $guide) {
  $ids = \Drupal::entityQuery('node')->accessCheck(FALSE)->condition('type', 'quick_start')->condition('title', $guide['name'])->range(0, 1)->execute();
  if ($ids) {
    $nodes[$guide['name']] = Node::load((int) reset($ids));
    echo "Quick Start \"{$guide['name']}\" exists (node " . reset($ids) . "): left as it is.\n";
    continue;
  }
  $stops_count = array_sum(array_map(static fn (array $path): int => count($path[3]), $guide['paths']));
  echo $prefix . "Quick Start \"{$guide['name']}\": " . count($guide['paths']) . " paths, $stops_count stops.\n";
  $paths = [];
  foreach ($guide['paths'] as [$line_1, $line_2, $choices, $stops]) {
    $paths[] = Paragraph::create([
      'type' => 'quick_start_path',
      'field_qs_name_1' => $line_1,
      'field_qs_name_2' => $line_2,
      'field_qs_choices' => (int) $choices,
      'field_qs_stops' => array_map($stop_or_library, $stops),
    ]);
  }
  if (!$apply) {
    continue;
  }
  $node = Node::create([
    'type' => 'quick_start',
    'title' => $guide['name'],
    'status' => 1,
    'field_qs_heading' => $guide['heading'],
    'field_qs_numbering' => $guide['numbering'],
    'field_qs_intro' => ['value' => $guide['intro'], 'format' => $format],
    'field_qs_link' => $guide['link'] ? ['uri' => $uri($guide['link'][1]), 'title' => $guide['link'][0]] : [],
    'field_qs_paths' => $paths,
    'field_qs_notes_title' => $guide['notes_title'],
    'field_qs_notes' => ['value' => $guide['notes'], 'format' => $format],
    'field_qs_buttons' => array_map(static fn (array $b): array => ['uri' => $uri($b[1]), 'title' => $b[0]], $guide['buttons']),
  ]);
  $node->setRevisionLogMessage('Imported from the theme (palefire_quick_start_import.php).');
  $node->save();
  $nodes[$guide['name']] = $node;
  echo "Saved Quick Start \"{$guide['name']}\" (node {$node->id()}).\n";
}

// link=1: point the pages at their guides. ---------------------------------------
if (!$link) {
  echo "Pages unchanged: run with link=1 to point them at their guides.\n";
  echo $apply ? "Done. Run drush cr.\n" : "Dry run: nothing saved. Run again with apply=1 to save.\n";
  return;
}
$storage = \Drupal::entityTypeManager()->getStorage('node');
foreach (array_unique(array_column($guides, 'page')) as $alias) {
  $path = \Drupal::service('path_alias.manager')->getPathByAlias($alias);
  $page = preg_match('#^/node/(\d+)$#', $path, $m) ? $storage->load($m[1]) : NULL;
  if (!$page instanceof NodeInterface || !$page->hasField('field_scroll_section')) {
    echo "No page at $alias: skipped.\n";
    continue;
  }
  $latest = $storage->getLatestRevisionId($page->id());
  if ($latest && (int) $latest !== (int) $page->getRevisionId()) {
    echo "$alias has a newer draft (revision $latest) than its published revision: skipped. Publish or discard it first.\n";
    continue;
  }
  $changed = FALSE;
  foreach ($guides as $guide) {
    if ($guide['page'] !== $alias) {
      continue;
    }
    $node = $nodes[$guide['name']] ?? NULL;
    // The hero holds the Research guide; a tab holds its own.
    $target = NULL;
    $parent = NULL;
    foreach ($page->get('field_scroll_section')->referencedEntities() as $section) {
      if ($guide['tab'] === NULL && $target === NULL && $section->hasField('field_quick_start') && $section->hasField('field_quick_guide_title')) {
        $target = $section;
      }
      if ($guide['tab'] !== NULL && $section->bundle() === 'section_tabs') {
        foreach ($section->get('field_tabs')->referencedEntities() as $tab) {
          if ($target === NULL && $tab->hasField('field_quick_start') && trim((string) $tab->get('field_tab_anchor')->value) === $guide['tab']) {
            $target = $tab;
            $parent = $section;
          }
        }
      }
    }
    $where = $guide['tab'] === NULL ? 'hero' : "#{$guide['tab']} tab";
    if (!$target instanceof ParagraphInterface) {
      echo "$alias: no $where with a Quick Start field: skipped \"{$guide['name']}\".\n";
      continue;
    }
    if ($node && (int) $target->get('field_quick_start')->target_id === (int) $node->id()) {
      echo "$alias: the $where already shows \"{$guide['name']}\".\n";
      continue;
    }
    echo $prefix . "$alias: the $where will show \"{$guide['name']}\".\n";
    if ($apply && $node) {
      $target->set('field_quick_start', ['target_id' => $node->id()]);
      $target->setNeedsSave(TRUE);
      $parent?->setNeedsSave(TRUE);
      $changed = TRUE;
    }
  }
  if ($changed) {
    $page->setNewRevision(TRUE);
    $page->setRevisionLogMessage('Quick Start Guides from their Quick Start nodes (palefire_quick_start_import.php).');
    $page->save();
    echo "Saved a new revision of $alias.\n";
  }
}
echo $apply ? "Done. Run drush cr.\n" : "Dry run: nothing saved. Run again with apply=1 to save.\n";

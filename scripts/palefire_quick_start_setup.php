<?php

/**
 * @file
 * Creates the Quick Start content type: the Quick Start Guides on
 * /v2/special and /v2/oralhistory (its Research and Create tabs), kept by
 * editors instead of in the theme's guide-request-paths.html.twig and
 * landing.html.twig. Idempotent: safe to re-run, which also brings labels,
 * help text and forms up to date. Nothing is deleted.
 *
 *   drush php:script themes/custom/palefire/scripts/palefire_quick_start_setup.php
 *   drush php:script themes/custom/palefire/scripts/palefire_quick_start_setup.php -- apply=1
 *   drush cr
 *
 * Without apply=1 it only lists what it would create.
 *
 * Shared stops (Find Item, Request Item) are Paragraphs Library items, so
 * one edit changes every guide. Enable the library first
 * (drush en paragraphs_library -y); without it the stops can only be
 * copies, and the script says so.
 *
 * Content type "Quick Start" (quick_start), one node per guide:
 *   Title                admin name only, e.g. "Oral History: Research"
 *   field_qs_heading     the heading on the page, e.g. "Quick Start Guide"
 *   field_qs_numbering   letters (ways to pick from) or numbers (in order)
 *   field_qs_intro       the lines under the heading
 *   field_qs_link        the link at the end of the guide’s rule
 *   field_qs_paths       Paragraphs: Path, at most three
 *   field_qs_notes_title "Before you visit"
 *   field_qs_notes       the notes under it, a list
 *   field_qs_buttons     up to four square buttons under the notes
 *
 * Paragraph "Quick Start path" (quick_start_path):
 *   field_qs_name_1, field_qs_name_2   the name, on two lines
 *   field_qs_choices     its stops are choices ("or" between them)
 *   field_qs_stops       Paragraphs: Stop (or a library item), at most four
 *
 * Paragraph "Quick Start stop" (quick_start_stop):
 *   field_qs_label, field_qs_note, field_qs_icon
 *   field_qs_link_to, field_qs_newtab   a link, or else:
 *   field_qs_detail      the panel’s text, opened from the stop
 *   field_qs_button      a button at the end of the panel
 *   field_qs_shots       Paragraphs: Screenshot, at most three
 *
 * Paragraph "Quick Start screenshot" (quick_start_shot):
 *   field_qs_image       an Image media item (its alt text is used)
 *   field_qs_mark        the box to outline: "x y w h" in percent
 *
 * It also adds "Quick Start" (field_quick_start, a reference to one Quick
 * Start) to every landing paragraph that has the Quick guide fields, and to
 * the Section tabs' Tab. The theme reads them once its preprocess ships;
 * until then, and whenever the field is empty, the built-in guide shows.
 *
 * Roles that can edit any Modular page get create, edit and delete on
 * Quick Starts, and the library’s permissions when it is enabled.
 */

declare(strict_types=1);

use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\Core\Field\Entity\BaseFieldOverride;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\node\Entity\NodeType;
use Drupal\paragraphs\Entity\ParagraphsType;
use Drupal\user\Entity\Role;

if (PHP_SAPI !== 'cli') {
  return;
}
$apply = in_array('apply=1', $extra ?? [], TRUE);
$modules = \Drupal::moduleHandler();

foreach (['node', 'paragraphs', 'entity_reference_revisions', 'media', 'options', 'text', 'link', 'field'] as $module) {
  if (!$modules->moduleExists($module)) {
    echo "The $module module is not enabled; enable it first.\n";
    return;
  }
}
$library = $modules->moduleExists('paragraphs_library') && ParagraphsType::load('from_library');

// The Image media type the screenshots point to.
$media_type = NULL;
foreach (\Drupal::entityTypeManager()->getStorage('media_type')->loadMultiple() as $candidate) {
  if ($candidate->getSource()->getPluginId() === 'image' && ($media_type === NULL || $candidate->id() === 'image')) {
    $media_type = $candidate;
  }
}
if (!$media_type) {
  echo "No Image media type found.\n";
  return;
}

// The text format for the intro, notes and panels: Basic HTML (bold, links,
// lists), else the WYSIWYG format.
$formats = filter_formats();
$format = isset($formats['basic_html']) ? 'basic_html' : NULL;
foreach ($format === NULL ? $formats : [] as $id => $candidate) {
  if ($id === 'wysiwyg' || strcasecmp((string) $candidate->label(), 'WYSIWYG') === 0) {
    $format = $id;
    break;
  }
}
if ($format === NULL) {
  echo "No Basic HTML or WYSIWYG text format found.\n";
  return;
}

// The landing paragraphs that hold the Quick guide fields today.
$heroes = [];
foreach (['bento_search', 'landing_department', 'landing_hero'] as $bundle) {
  if (FieldConfig::loadByName('paragraph', $bundle, 'field_quick_guide_title')) {
    $heroes[] = $bundle;
  }
}
$tab_ready = (bool) ParagraphsType::load('section_tab');

$media_widget = $modules->moduleExists('media_library') ? 'media_library_widget' : 'entity_reference_autocomplete';
$err = static fn (array $bundles): array => [
  'handler' => 'default:paragraph',
  'handler_settings' => [
    'target_bundles' => array_combine($bundles, $bundles),
    'negate' => 0,
    'target_bundles_drag_drop' => array_map(static fn ($i) => ['enabled' => TRUE, 'weight' => $i], array_flip($bundles)),
  ],
];
$paragraphs_widget = static fn (string $title, string $plural, string $default, int $weight): array => [
  'type' => 'paragraphs',
  'weight' => $weight,
  'settings' => [
    'title' => $title,
    'title_plural' => $plural,
    'edit_mode' => 'closed',
    'closed_mode' => 'summary',
    'add_mode' => 'button',
    'form_display_mode' => 'default',
    'default_paragraph_type' => $default,
  ],
];

// Paragraph types: id => [label, description]. --------------------------------
$types = [
  'quick_start_shot' => ['Quick Start screenshot', 'A screenshot in a Quick Start stop’s panel, with the control to click outlined.'],
  'quick_start_stop' => ['Quick Start stop', 'One stop on a Quick Start path: a diamond with an icon, a short label and note. It links somewhere, or opens a panel with a few sentences and screenshots.'],
  'quick_start_path' => ['Quick Start path', 'One column of a Quick Start Guide: a lettered way to pick from, or a numbered step.'],
];

// Fields: [entity type, bundle, name, label, field type, storage settings,
// cardinality, help, field values, widget]. ------------------------------------
$text_long = ['allowed_formats' => [$format]];
$fields = [
  // The screenshot.
  ['paragraph', 'quick_start_shot', 'field_qs_image', 'Screenshot', 'entity_reference', ['target_type' => 'media'], 1,
    'An Image from the media library, or upload one: a WebP or PNG about 1,000 to 1,250 px wide, cropped to the part that matters. Its alt text says what it shows and what is outlined, e.g. “The Available tab: a table of copies, each with a Request Item link in the last column, outlined.”',
    ['required' => TRUE, 'settings' => ['handler' => 'default:media', 'handler_settings' => ['target_bundles' => [$media_type->id() => $media_type->id()]]]],
    ['type' => $media_widget, 'weight' => 0]],
  ['paragraph', 'quick_start_shot', 'field_qs_mark', 'Outline', 'string', ['max_length' => 48], 1,
    'Optional. The control to outline in gold, as four numbers in percent of the picture: left edge, top edge, width, height, e.g. “85 46 11.6 39”. Leave empty for no outline.',
    [], ['type' => 'string_textfield', 'weight' => 1, 'settings' => ['size' => 24, 'placeholder' => '85 46 11.6 39']]],

  // The stop.
  ['paragraph', 'quick_start_stop', 'field_qs_label', 'Label', 'string', ['max_length' => 40], 1,
    'What to do, in two to four words, e.g. “Click Request Item”. It sits beside the diamond, so keep it short: long labels break the rows on wide screens.',
    ['required' => TRUE], ['type' => 'string_textfield', 'weight' => 0, 'settings' => ['size' => 40]]],
  ['paragraph', 'quick_start_stop', 'field_qs_note', 'Note', 'string', ['max_length' => 40], 1,
    'Optional. A few words under the label, e.g. “Bottom right area”.',
    [], ['type' => 'string_textfield', 'weight' => 1, 'settings' => ['size' => 40]]],
  ['paragraph', 'quick_start_stop', 'field_qs_icon', 'Icon', 'string', ['max_length' => 64], 1,
    'A Font Awesome 5 duotone icon name, as on fontawesome.com, e.g. “search”, “calendar-check”, “headphones-alt”. A name the site doesn’t have shows an empty diamond.',
    ['required' => TRUE], ['type' => 'string_textfield', 'weight' => 2, 'settings' => ['size' => 24, 'placeholder' => 'search']]],
  ['paragraph', 'quick_start_stop', 'field_qs_link_to', 'Link', 'link', ['link_type' => 17, 'title' => 0], 1,
    'Optional. Where the stop goes when clicked: a page on this site (start with /, e.g. /v2/special/readingroom), an https address, or #ask-question for the page’s question form. With a link, the panel fields below are not used.',
    ['settings' => ['link_type' => 17, 'title' => 0]], ['type' => 'link_default', 'weight' => 3]],
  ['paragraph', 'quick_start_stop', 'field_qs_newtab', 'Open the link in a new tab', 'boolean', [], 1,
    'Tick for a site outside the library’s, so the guide stays open behind it. The page tells screen readers it opens a new tab.',
    ['default_value' => [['value' => 0]], 'settings' => ['on_label' => 'Yes', 'off_label' => 'No']], ['type' => 'boolean_checkbox', 'weight' => 4, 'settings' => ['display_label' => TRUE]]],
  ['paragraph', 'quick_start_stop', 'field_qs_detail', 'Panel text', 'text_long', [], 1,
    'Without a link: what the panel says when the stop is clicked. A sentence or two per paragraph, at most three paragraphs. No headings.',
    ['settings' => $text_long], ['type' => 'text_textarea', 'weight' => 5, 'settings' => ['rows' => 5]]],
  ['paragraph', 'quick_start_stop', 'field_qs_button', 'Panel button', 'link', ['link_type' => 17, 'title' => 2], 1,
    'Optional. A button at the end of the panel, with its words, e.g. “Search the library catalog”. It opens in a new tab, so the guide stays open; an email (mailto:) address opens in place.',
    ['settings' => ['link_type' => 17, 'title' => 2]], ['type' => 'link_default', 'weight' => 6]],
  ['paragraph', 'quick_start_stop', 'field_qs_shots', 'Screenshots', 'entity_reference_revisions', ['target_type' => 'paragraph'], 3,
    'Optional. Up to three screenshots under the panel text, in order. They load only when the panel opens.',
    ['settings' => $err(['quick_start_shot'])], $paragraphs_widget('Screenshot', 'Screenshots', 'quick_start_shot', 7)],

  // The path.
  ['paragraph', 'quick_start_path', 'field_qs_name_1', 'Name, first line', 'string', ['max_length' => 24], 1,
    'The first words of the name, e.g. “Get a”. On wide screens the name runs on two lines, so the columns read alike.',
    ['required' => TRUE], ['type' => 'string_textfield', 'weight' => 0, 'settings' => ['size' => 24]]],
  ['paragraph', 'quick_start_path', 'field_qs_name_2', 'Name, second line', 'string', ['max_length' => 24], 1,
    'The rest of the name, e.g. “digital copy”. Elsewhere the two lines run together.',
    [], ['type' => 'string_textfield', 'weight' => 1, 'settings' => ['size' => 24]]],
  ['paragraph', 'quick_start_path', 'field_qs_choices', 'Its stops are choices', 'boolean', [], 1,
    'Tick when the stops are ways to finish, not an order (“In the Reading Room” or “On your own device”): an “or” stands between them instead of a line.',
    ['default_value' => [['value' => 0]], 'settings' => ['on_label' => 'Yes', 'off_label' => 'No']], ['type' => 'boolean_checkbox', 'weight' => 2, 'settings' => ['display_label' => TRUE]]],
  ['paragraph', 'quick_start_path', 'field_qs_stops', 'Stops', 'entity_reference_revisions', ['target_type' => 'paragraph'], 4,
    'Two to four stops, in order. A stop used in several guides (Find Item, Request Item) comes from the library, so one edit changes them all.',
    ['required' => TRUE, 'settings' => $err($library ? ['quick_start_stop', 'from_library'] : ['quick_start_stop'])], $paragraphs_widget('Stop', 'Stops', 'quick_start_stop', 3)],

  // The guide.
  ['node', 'quick_start', 'field_qs_heading', 'Heading', 'string', ['max_length' => 64], 1,
    'The heading on the page, also its line in the contents, e.g. “Quick Start Guide”.',
    ['required' => TRUE], ['type' => 'string_textfield', 'weight' => 1, 'settings' => ['size' => 40]]],
  ['node', 'quick_start', 'field_qs_numbering', 'Numbering', 'list_string', ['allowed_values' => ['letters' => 'Letters (A, B, C): ways to pick from', 'numbers' => 'Numbers (1, 2, 3): steps in order']], 1,
    'Letters when a visitor picks one path; numbers when every visitor goes through them in order.',
    ['required' => TRUE, 'default_value' => [['value' => 'letters']]], ['type' => 'options_buttons', 'weight' => 2]],
  ['node', 'quick_start', 'field_qs_intro', 'Intro', 'text_long', [], 1,
    'Two or three sentences under the heading. Name the paths with their letters or numbers, e.g. “find it (1), request it (2)”, and bold the count (“<strong>three ways</strong>”).',
    ['required' => TRUE, 'settings' => $text_long], ['type' => 'text_textarea', 'weight' => 3, 'settings' => ['rows' => 4]]],
  ['node', 'quick_start', 'field_qs_link', 'Rule link', 'link', ['link_type' => 17, 'title' => 2], 1,
    'Optional. The link at the right end of the guide’s rule, with its words, e.g. “Full guide” to /v2/special/guides/special-collections.',
    ['settings' => ['link_type' => 17, 'title' => 2]], ['type' => 'link_default', 'weight' => 4]],
  ['node', 'quick_start', 'field_qs_paths', 'Paths', 'entity_reference_revisions', ['target_type' => 'paragraph'], 3,
    'One to three paths, in order; they get their letters or numbers from this order. Wide screens set them in three columns beside the intro.',
    ['required' => TRUE, 'settings' => $err(['quick_start_path'])], $paragraphs_widget('Path', 'Paths', 'quick_start_path', 5)],
  ['node', 'quick_start', 'field_qs_notes_title', 'Notes heading', 'string', ['max_length' => 48], 1,
    'The small heading over the notes, e.g. “Before you visit”.',
    [], ['type' => 'string_textfield', 'weight' => 6, 'settings' => ['size' => 40]]],
  ['node', 'quick_start', 'field_qs_notes', 'Notes', 'text_long', [], 1,
    'A bulleted list of three to five short things a first-time visitor asks. Links to other sites open in a new tab, with an arrow after them.',
    ['settings' => $text_long], ['type' => 'text_textarea', 'weight' => 7, 'settings' => ['rows' => 6]]],
  ['node', 'quick_start', 'field_qs_buttons', 'Buttons', 'link', ['link_type' => 17, 'title' => 2], 4,
    'Up to four square buttons under the notes, each with its words, e.g. “Prices”. Parking & travel and today’s hours come from the page’s Location by themselves.',
    ['settings' => ['link_type' => 17, 'title' => 2]], ['type' => 'link_default', 'weight' => 8]],
];

// Where a guide is used: the landing heroes and the tabs.
$reference = [
  'Quick Start', 'entity_reference', ['target_type' => 'node'], 1,
  'Optional. The Quick Start Guide to show here, from Content › Quick Start. Empty shows the built-in guide.',
  ['settings' => ['handler' => 'default:node', 'handler_settings' => ['target_bundles' => ['quick_start' => 'quick_start'], 'auto_create' => FALSE]]],
  ['type' => 'entity_reference_autocomplete', 'weight' => 30, 'settings' => ['match_operator' => 'CONTAINS', 'size' => 60, 'placeholder' => '']],
];
foreach (array_merge($heroes, $tab_ready ? ['section_tab'] : []) as $bundle) {
  $fields[] = array_merge(['paragraph', $bundle, 'field_quick_start'], $reference);
}

$title_help = 'A name for editors only, e.g. “Oral History: Research”. The page shows the Heading below.';
$type_help = 'A Quick Start Guide: a heading, an intro, one to three paths of stops, and notes with buttons. Shown where a landing hero or a tab picks it in its Quick Start field. Not a page: nobody visits one by itself.';

// Dry run -----------------------------------------------------------------------
if (!$apply) {
  echo $library
    ? "The Paragraphs Library is enabled: Stops can come from it.\n"
    : "The Paragraphs Library is not enabled (drush en paragraphs_library -y): shared stops would be copies.\n";
  echo "Text format for the intro, notes and panels: $format\n";
  foreach ($types as $id => [$label]) {
    echo (ParagraphsType::load($id) ? 'Exists' : 'Would create') . " paragraph type $id ($label)\n";
  }
  echo (NodeType::load('quick_start') ? 'Exists' : 'Would create') . " content type quick_start\n";
  foreach ($fields as [$entity, $bundle, $name, $label]) {
    echo (FieldConfig::loadByName($entity, $bundle, $name) ? 'Exists' : 'Would add') . " $entity.$bundle.$name ($label)\n";
  }
  if (!$heroes) {
    echo "No landing paragraph has the Quick guide fields: no hero gets a Quick Start field.\n";
  }
  echo "Would grant create, edit and delete on Quick Starts to the roles that can edit any Modular page.\n";
  echo "Dry run only. Run again with -- apply=1 to make the changes.\n";
  return;
}

// Paragraph types ---------------------------------------------------------------
foreach ($types as $id => [$label, $description]) {
  $type = ParagraphsType::load($id);
  if (!$type) {
    $type = ParagraphsType::create(['id' => $id, 'label' => $label, 'description' => $description]);
    echo "Created paragraph type $id\n";
  }
  else {
    $type->set('label', $label)->set('description', $description);
  }
  // A stop can be promoted to the library, to share it.
  if ($id === 'quick_start_stop' && $library) {
    $type->setThirdPartySetting('paragraphs_library', 'allow_library_conversion', TRUE);
  }
  $type->save();
}

// Content type ------------------------------------------------------------------
$node_type = NodeType::load('quick_start');
if (!$node_type) {
  NodeType::create([
    'type' => 'quick_start',
    'name' => 'Quick Start',
    'description' => $type_help,
    'new_revision' => TRUE,
    'display_submitted' => FALSE,
    'preview_mode' => 0,
  ])->save();
  echo "Created content type quick_start\n";
}
else {
  $node_type->set('name', 'Quick Start')->set('description', $type_help)->set('display_submitted', FALSE)->save();
}
if ($modules->moduleExists('menu_ui')) {
  NodeType::load('quick_start')->setThirdPartySetting('menu_ui', 'available_menus', [])->setThirdPartySetting('menu_ui', 'parent', '')->save();
}
$definitions = \Drupal::service('entity_field.manager')->getBaseFieldDefinitions('node');
$override = BaseFieldOverride::loadByName('node', 'quick_start', 'title')
  ?: BaseFieldOverride::createFromBaseFieldDefinition($definitions['title'], 'quick_start');
$override->setLabel('Name')->setDescription($title_help)->save();

// Fields ------------------------------------------------------------------------
foreach ($fields as [$entity, $bundle, $name, $label, $field_type, $storage_settings, $cardinality, $help, $values]) {
  $storage = FieldStorageConfig::loadByName($entity, $name);
  if (!$storage) {
    FieldStorageConfig::create([
      'field_name' => $name,
      'entity_type' => $entity,
      'type' => $field_type,
      'settings' => array_intersect_key($storage_settings, array_flip(['max_length', 'target_type', 'allowed_values'])),
      'cardinality' => $cardinality,
    ])->save();
    echo "Created storage $entity.$name\n";
  }
  elseif ($field_type === 'list_string' && $storage->getSetting('allowed_values') != $storage_settings['allowed_values']) {
    $storage->setSetting('allowed_values', $storage_settings['allowed_values'])->save();
    echo "Updated the options of $entity.$name\n";
  }
  $config = FieldConfig::loadByName($entity, $bundle, $name);
  if (!$config) {
    FieldConfig::create([
      'field_name' => $name,
      'entity_type' => $entity,
      'bundle' => $bundle,
      'label' => $label,
      'description' => $help,
    ] + $values)->save();
    echo "Added $entity.$bundle.$name\n";
  }
  else {
    $config->setLabel($label)->setDescription($help);
    // Keep the allowed stop types in step with the library.
    if ($name === 'field_qs_stops') {
      $config->setSetting('handler_settings', $values['settings']['handler_settings']);
    }
    $config->save();
  }
}

// Forms -------------------------------------------------------------------------
/** @var \Drupal\Core\Entity\EntityDisplayRepositoryInterface $repo */
$repo = \Drupal::service('entity_display.repository');
$forms = [];
foreach ($fields as [$entity, $bundle, $name, , , , , , , $widget]) {
  $forms["$entity.$bundle"][$name] = $widget;
}
foreach ($forms as $key => $widgets) {
  [$entity, $bundle] = explode('.', $key);
  if ($entity === 'node') {
    // The guide's own form: only these, in this order.
    $form = EntityFormDisplay::load("node.$bundle.default") ?: EntityFormDisplay::create([
      'targetEntityType' => 'node',
      'bundle' => $bundle,
      'mode' => 'default',
      'status' => TRUE,
    ]);
    foreach (array_keys($form->getComponents()) as $existing) {
      $form->removeComponent($existing);
    }
    $form->setComponent('title', ['type' => 'string_textfield', 'weight' => 0, 'settings' => ['size' => 60]]);
    $form->setComponent('status', ['type' => 'boolean_checkbox', 'weight' => 20, 'settings' => ['display_label' => TRUE]]);
  }
  else {
    $form = $repo->getFormDisplay($entity, $bundle, 'default');
  }
  foreach ($widgets as $name => $widget) {
    // The hero's and tab's field goes after their own, once; an editor's
    // later move is kept.
    if ($name === 'field_quick_start' && $form->getComponent($name)) {
      continue;
    }
    if ($name === 'field_quick_start') {
      $widget['weight'] = (int) max(array_column($form->getComponents(), 'weight') ?: [0]) + 1;
    }
    $form->setComponent($name, $widget + ['settings' => [], 'third_party_settings' => []]);
  }
  $form->save();
  echo "Saved the form of $key\n";
}

// Displays: the theme draws the guide itself; nothing prints on its own.
foreach (array_keys($types) as $bundle) {
  $view = $repo->getViewDisplay('paragraph', $bundle, 'default');
  foreach (array_keys($view->getComponents()) as $existing) {
    $view->removeComponent($existing);
  }
  $view->save();
}
foreach (array_merge($heroes, $tab_ready ? ['section_tab'] : []) as $bundle) {
  $repo->getViewDisplay('paragraph', $bundle, 'default')->removeComponent('field_quick_start')->save();
}

// Permissions: whoever edits Modular pages. ---------------------------------------
$known = array_keys(\Drupal::service('user.permissions')->getPermissions());
$wanted = ['create quick_start content', 'edit any quick_start content', 'delete any quick_start content', 'view quick_start revisions', 'revert quick_start revisions'];
if ($library) {
  $wanted = array_merge($wanted, ['create paragraph library item', 'edit paragraph library item']);
}
$wanted = array_values(array_intersect($wanted, $known));
foreach (Role::loadMultiple() as $role) {
  if ($role->isAdmin() || !$role->hasPermission('edit any modular_page content')) {
    continue;
  }
  foreach ($wanted as $permission) {
    $role->grantPermission($permission);
  }
  $role->save();
  echo 'Granted Quick Start permissions to ' . $role->label() . ': ' . implode(', ', $wanted) . "\n";
}

echo "Done. Run palefire_quick_start_import.php next, then drush cr.\n";

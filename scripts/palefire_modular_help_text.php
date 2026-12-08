<?php

/**
 * @file
 * Labels and help text for the Modular page form (node.modular_page).
 *
 * Run from the theme folder:
 *   drush php:script scripts/palefire_modular_help_text.php
 *   drush php:script scripts/palefire_modular_help_text.php -- apply=1
 *   drush cr
 *
 * Without apply=1 it prints each change (old and new label and help text)
 * and saves nothing. With apply=1 it saves the changed field settings. The
 * plan and its rules are in docs/editing-ui.md ("Help text plan"):
 * - Mode lists every value the field has, and says it decides which fields
 *   appear below it.
 * - Intro text, Category, Title image (was "Exhibition title image") and
 *   Card picture (was "Cover image") say where they show.
 * - The cover label fields drop "Cover label: " from their labels (the
 *   Cover label group names them).
 * - Scoping prefixes the form groups make unnecessary ("Exhibition pages
 *   only:", "Showcase pages only:", "Guide pages only:", "Optional.") go.
 * - “(optional)” leaves every label: nothing on this form is required.
 * - Straight quotes in plain help text become typographic ones.
 *
 * Only labels and descriptions change: no form display, widget, value or
 * dependency rule is touched. Safe to re-run: a second run changes nothing.
 * Undo: edit the field by hand (Manage fields).
 */

declare(strict_types=1);

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;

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
$apply = !empty($args['apply']);
$bundle = 'modular_page';

// The Mode list, one line per value the field has, in its own order. A
// value without a line here shows its label alone.
$mode_lines = [
  'page' => 'a standard page of mostly static text.',
  'guide' => 'step-by-step or instructional content, with a contents list.',
  'landing' => 'a front page built from landing sections, such as a department or a library.',
  'location' => 'a library or room: hours, map and the Visit card.',
  'form' => 'a page that mainly collects responses through a form.',
  'exhibition' => 'a digital exhibition, with a title page and galleries.',
  'showcase' => 'the page that lists exhibitions.',
];
$mode_help = 'Choose this first: it decides how the page is laid out and which fields appear below.<ul>';
$mode_storage = FieldStorageConfig::loadByName('node', 'field_modular_type');
foreach (($mode_storage ? $mode_storage->getSetting('allowed_values') : []) ?? [] as $value => $label) {
  $line = $mode_lines[$value] ?? '';
  $mode_help .= '<li><b>' . htmlspecialchars((string) $label) . '</b>' . ($line !== '' ? ': ' . $line : '') . '</li>';
}
$mode_help .= '</ul>';

// New label and help text by field; NULL keeps what is there (after the
// general rules below).
$fields = [
  'field_modular_type' => [NULL, $mode_help],
  'field_intro' => [
    NULL,
    'A short paragraph under the page title. It is also the page’s summary on cards, on the Exhibitions page and in search results; when empty, those use the start of the Body (an exhibition, its credit line).',
  ],
  'field_category' => [
    NULL,
    'The small label on this page’s card, e.g. “Digital Exhibition”. Two or more terms join into one label. Leave empty for no label.',
  ],
  'field_exhibit_kicker' => ['Title page label', NULL],
  'field_exhibit_credit' => [
    NULL,
    'The credit line on the title page, after the intro, e.g. the collection and the funder. On the Exhibitions page it stands in for an empty Intro text.',
  ],
  'field_exhibit_prompt' => [
    NULL,
    'A line over the Begin and Contents buttons on the title page, e.g. “Choose a gallery from the table of contents to begin.” Leave empty for no line.',
  ],
  'field_exhibit_physical' => [
    NULL,
    'Not used on the page: the treasure chest tile shows when Physical exhibition note is filled.',
  ],
  'field_exhibit_cover' => [
    'Title image',
    'The full-screen picture behind the title page. It is also the exhibition’s picture on the Exhibitions page, and on cards when Card picture is empty. Decorative: describe it in the Cover label below.',
  ],
  'field_exhibit_cover_title' => ['Title', 'The picture’s title. The label shows only when this is filled.'],
  'field_exhibit_cover_maker' => ['Maker', NULL],
  'field_exhibit_cover_date' => ['Date', NULL],
  'field_exhibit_cover_medium' => ['Medium', NULL],
  'field_exhibit_cover_url' => ['Record link', NULL],
  'field_image_cover' => [
    'Card picture',
    'The picture on this page’s card wherever it is listed or linked from other pages. When empty, an exhibition uses its Title image, and a landing page the picture of its first landing section.',
  ],
  'field_location_display' => [
    NULL,
    'A link only, or a link plus a small map that loads when someone clicks it. Both need Map search filled.',
  ],
];

// Scoping prefixes the groups make unnecessary, and what replaces them.
$prefixes = [
  '/^Exhibition pages only, when Featured:\s*/u' => 'When Featured: ',
  '/^Exhibition pages only:\s*/u' => '',
  '/^Showcase pages only:\s*/u' => '',
  '/^Guide pages only:\s*/u' => '',
  '/^Optional\.\s*/u' => '',
];

// Straight quotes to typographic ones, in help text without HTML.
$curly = function (string $text): string {
  if (str_contains($text, '<')) {
    return $text;
  }
  $text = preg_replace('/(?<=\w)\'(?=\w)/u', '’', $text);
  $text = preg_replace('/(?<=\w|[.,!?])\'/u', '’', $text);
  $text = preg_replace('/\'(?=\w)/u', '‘', $text);
  return preg_replace('/"([^"]*)"/u', '“$1”', $text);
};

$changed = 0;
$missing = [];
foreach (\Drupal::service('entity_field.manager')->getFieldDefinitions('node', $bundle) as $name => $definition) {
  if (!str_starts_with($name, 'field_') && $name !== 'body') {
    continue;
  }
  $field = FieldConfig::loadByName('node', $bundle, $name);
  if (!$field) {
    continue;
  }
  $old_label = (string) $field->getLabel();
  $old_help = (string) $field->getDescription();
  [$label, $help] = $fields[$name] ?? [NULL, NULL];

  $label ??= preg_replace('/\s*\(optional\)\s*$/iu', '', $old_label);
  if ($help === NULL) {
    $help = $old_help;
    foreach ($prefixes as $pattern => $replace) {
      $help = preg_replace($pattern, $replace, $help);
    }
    $help = $curly($help);
    if ($help !== $old_help && $help !== '') {
      $help = mb_strtoupper(mb_substr($help, 0, 1)) . mb_substr($help, 1);
    }
  }

  if ($label === $old_label && $help === $old_help) {
    continue;
  }
  $changed++;
  echo $name . PHP_EOL;
  if ($label !== $old_label) {
    echo '  label: “' . $old_label . '” -> “' . $label . '”' . PHP_EOL;
  }
  if ($help !== $old_help) {
    echo '  help was: ' . ($old_help === '' ? '(none)' : $old_help) . PHP_EOL;
    echo '  help now: ' . $help . PHP_EOL;
  }
  if ($apply) {
    $field->setLabel($label)->setDescription($help)->save();
  }
}
foreach (array_keys($fields) as $name) {
  if (!FieldConfig::loadByName('node', $bundle, $name)) {
    $missing[] = $name;
  }
}

if ($missing) {
  echo 'Not on this site (skipped): ' . implode(', ', $missing) . PHP_EOL;
}
if (!$changed) {
  echo 'Nothing to change.' . PHP_EOL;
}
else {
  echo ($apply ? 'Saved ' : 'Would change ') . $changed . ' field(s).' . ($apply ? ' Run drush cr.' : ' Run with -- apply=1 to save.') . PHP_EOL;
}

<?php

/**
 * @file
 * Labels and help text for the section and guide block forms (Paragraphs).
 *
 * Run from the theme folder, after palefire_edit_form_tidy.php (which owns
 * the landing sections' shared wording and the Layout help):
 *   drush php:script scripts/palefire_section_help_text.php
 *   drush php:script scripts/palefire_section_help_text.php -- apply=1
 *   drush cr
 *
 * Without apply=1 it prints each change (old and new label and help text)
 * and saves nothing. With apply=1 it saves the changed fields. The same
 * rules as palefire_modular_help_text.php (docs/editing-ui.md, "Help text
 * plan"), on the paragraph types in $bundles:
 * - “(optional)” leaves every label, and an “Optional.” at the start or end
 *   of help text goes: Drupal marks the fields that are required.
 * - Straight quotes in plain help text become typographic ones.
 * - Fields with no help, or help that has gone out of date, get their own
 *   ($fields below): the guide section’s Link name and contents box, its
 *   Content list (every block type it can hold), Publications, the News
 *   and events and Section tabs links, Text style, flow chart arrows.
 *
 * Only labels and descriptions change: no form display, widget or value
 * is touched, and Layout (field_tile_layout) is left to the tidy script.
 * Safe to re-run: a second run changes nothing. Undo: edit the field by
 * hand (Paragraph types > Manage fields).
 */

declare(strict_types=1);

use Drupal\field\Entity\FieldConfig;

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

// The landing sections and the guide blocks a /v2 page can hold.
$bundles = [
  'landing_hero', 'hero_tile', 'tile_showcase', 'publication', 'news_events',
  'section_tabs', 'section_tab', 'events_carousel', 'landing_department',
  'landing_stacks', 'bento_search', 'map',
  'guide_section', 'guide_text', 'guide_accordion', 'accordion_item',
  'guide_flow', 'guide_flow_step', 'resource_list', 'librarian_card',
  'guide_video', 'guide_stats', 'guide_stat', 'guide_code', 'guide_crosswalk',
  'guide_progress', 'guide_progress_row', 'guide_status_board',
  'guide_status_item',
];

// New label and help text, by "bundle.field" (or "field" for every bundle
// that has it); NULL keeps what is there (after the general rules).
$fields = [
  'field_section_bg' => [
    'Background image',
    'A picture behind the whole section, filling it. Leave empty for the page color.',
  ],
  // As palefire_edit_form_tidy.php words it, so the two agree.
  'tile_showcase.field_tiles' => [
    NULL,
    'Tiles or Modular pages, in the order shown; drag to reorder. Each card uses the item’s title, card picture and Category terms, and links to it. Unpublished items are left out.',
  ],
  'tile_showcase.field_tile_publications' => [
    NULL,
    'The books for the Covers layout, in order. Eight make two even rows on a wide screen.',
  ],
  'news_events.field_tiles' => [
    NULL,
    'Not used: News and events shows the next events, the newest blog post and the latest Instagram post.',
  ],
  'news_events.field_tile_link' => [
    NULL,
    'The calendar link after the events. Its text should say where it goes, e.g. “All events”.',
  ],
  'section_tabs.field_tile_link' => [
    NULL,
    'An optional link after the tabs. Its text should say where it goes.',
  ],
  'guide_section.field_section_anchor' => [
    'Link name',
    'Ends a link straight to this section: “search-tips” makes …/your-guide#search-tips. Lowercase letters, numbers and hyphens. Empty makes one from the section title.',
  ],
  'guide_section.field_section_toc_hide' => [
    'Leave out of “On this page”',
    'Tick to keep this section out of the page’s list of sections.',
  ],
  'guide_section.field_guide_blocks' => [
    NULL,
    'The section’s blocks, in order: text, resource lists, accordions, flow charts, figures, image groups, librarian cards, videos and more. Add one with the button under the list; drag a row to move it.',
  ],
  'guide_text.field_text_style' => [
    NULL,
    'Plain, or Callout: a highlighted box for a note or a warning.',
  ],
  'guide_text.field_block_body' => [
    NULL,
    'The text. Lists, tables and links work here.',
  ],
  'guide_accordion.field_accordion_items' => [
    NULL,
    'The panels, in order. Drag a row to move it.',
  ],
  'guide_flow_step.field_flow_kind' => [
    NULL,
    'What kind of box: Step, Start or end, Question, or A person does this.',
  ],
  'guide_flow_step.field_flow_branch_label' => [
    NULL,
    'Words on the branch’s arrow, e.g. “yes” or “failed”.',
  ],
  'guide_flow_step.field_flow_branch_note' => [
    NULL,
    'A short line under the branch’s title.',
  ],
  'guide_flow_step.field_flow_link' => [
    NULL,
    'Words on the arrow to the next step, e.g. “no” or “go-ahead”.',
  ],
  'librarian_card.field_block_title' => [
    NULL,
    'A heading such as “Your librarian”. Shows as a sub-link under the section in “On this page”.',
  ],
  'librarian_card.field_librarian' => [
    NULL,
    'Start typing the staff member’s name.',
  ],
  'guide_crosswalk.field_block_title' => [
    NULL,
    'A heading above the chart, listed in “On this page”.',
  ],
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
foreach ($bundles as $bundle) {
  foreach (\Drupal::service('entity_field.manager')->getFieldDefinitions('paragraph', $bundle) as $name => $definition) {
    if (!str_starts_with($name, 'field_') || $name === 'field_tile_layout') {
      continue;
    }
    $field = FieldConfig::loadByName('paragraph', $bundle, $name);
    if (!$field) {
      continue;
    }
    $old_label = (string) $field->getLabel();
    $old_help = (string) $field->getDescription();
    [$label, $help] = $fields["$bundle.$name"] ?? $fields[$name] ?? [NULL, NULL];

    $label ??= preg_replace('/\s*\(optional\)\s*$/iu', '', $old_label);
    if ($help === NULL) {
      $help = $curly($old_help);
      $help = preg_replace('/^Optional[.:]\s+/u', '', $help);
      $help = preg_replace('/\s+Optional\.$/u', '', $help);
      if ($help !== '') {
        $help = mb_strtoupper(mb_substr($help, 0, 1)) . mb_substr($help, 1);
      }
    }

    if ($label === $old_label && $help === $old_help) {
      continue;
    }
    $changed++;
    echo "$bundle.$name" . PHP_EOL;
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
}

if (!$changed) {
  echo 'Nothing to change.' . PHP_EOL;
}
else {
  echo ($apply ? 'Saved ' : 'Would change ') . $changed . ' field(s).' . ($apply ? ' Run drush cr.' : ' Run with -- apply=1 to save.') . PHP_EOL;
}

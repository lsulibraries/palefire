<?php

/**
 * @file
 * Opening exhibition: which one an exhibitions band opens on.
 *
 * Run on the server from the Drupal root:
 *   drush php:script scripts/palefire_tile_opening_field.php
 *   drush php:script scripts/palefire_tile_opening_field.php -- apply=1
 *   drush cr
 *
 * A dry run unless apply=1: it says what it would add. Safe to run again;
 * what exists is left as it is.
 *
 * Adds field_tile_opening (List (text), one, default "first") to the
 * Content section paragraph (tile_showcase), on its edit form after "Full
 * page" (field_full_page), in the same group (Section options), and on no
 * view display: the theme reads it (palefire_preprocess_paragraph__tile_showcase()).
 * It acts only where every card is an online exhibition, so the section is
 * drawn as the exhibitions band (From the galleries on Special Collections,
 * Showcase on Oral History):
 * - first: the first in the list, as before.
 * - random: a different one each visit (never the last, so Next leads on).
 * - featured: a different one of those set to Featured under Exhibitions
 *   page (field_exhibit_showcase); with none, as random.
 * The pick is made in the browser (js/exhibit-showcase.js), so the cached
 * page stays one copy, and kept for the visit.
 */

declare(strict_types=1);

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;

if (PHP_SAPI !== 'cli') {
  return;
}

$args = [];
foreach ($extra ?? [] as $arg) {
  if (str_contains((string) $arg, '=')) {
    [$key, $value] = explode('=', (string) $arg, 2);
    $args[$key] = $value;
  }
}
$apply = ($args['apply'] ?? '') === '1';
echo $apply ? 'Applying.' . PHP_EOL : 'Dry run: nothing is saved. Add -- apply=1 to apply.' . PHP_EOL;

$bundle = 'tile_showcase';
$name = 'field_tile_opening';
$after = 'field_full_page';
$label = 'Opening exhibition';
$help = 'For a section whose cards are all online exhibitions (shown as the exhibitions band): which one a visitor sees first. “Featured” picks from the exhibitions set to Featured under Exhibitions page, or from all of them when none is. The last in the list is never picked, so Next always leads on. A visitor who comes back during the same visit sees the same one.';
$options = [
  'first' => 'The first in the list',
  'random' => 'A different one each visit',
  'featured' => 'A different featured one each visit',
];

if (!\Drupal::entityTypeManager()->getStorage('paragraphs_type')->load($bundle)) {
  throw new \RuntimeException("Paragraph type '$bundle' not found.");
}

$existing = FieldStorageConfig::loadByName('paragraph', $name);
if ($existing && $existing->getType() !== 'list_string') {
  throw new \RuntimeException("paragraph.$name already exists as '{$existing->getType()}'. Delete it in Manage fields and re-run.");
}
if (!$existing) {
  echo "Storage paragraph.$name: new (" . implode(', ', array_keys($options)) . ')' . PHP_EOL;
  if ($apply) {
    FieldStorageConfig::create([
      'field_name' => $name,
      'entity_type' => 'paragraph',
      'type' => 'list_string',
      'cardinality' => 1,
      'settings' => ['allowed_values' => $options],
    ])->save();
  }
}

if (!FieldConfig::loadByName('paragraph', $bundle, $name)) {
  echo "Field paragraph.$bundle.$name: new" . PHP_EOL;
  if ($apply) {
    FieldConfig::create([
      'field_name' => $name,
      'entity_type' => 'paragraph',
      'bundle' => $bundle,
      'label' => $label,
      'description' => $help,
      'required' => FALSE,
      'default_value' => [['value' => 'first']],
    ])->save();
  }
}
else {
  echo "Field paragraph.$bundle.$name already exists" . PHP_EOL;
}

/** @var \Drupal\Core\Entity\EntityDisplayRepositoryInterface $displays */
$displays = \Drupal::service('entity_display.repository');

// The edit form: after $after, in its field group if it has one.
$form = $displays->getFormDisplay('paragraph', $bundle, 'default');
$components = $form->getComponents();
if (!isset($components[$name])) {
  echo "Edit form: placed after " . (isset($components[$after]) ? $after : 'the last field') . PHP_EOL;
  $weight = isset($components[$after])
    ? (int) $components[$after]['weight'] + 1
    : max(array_merge([0], array_map(static fn ($c) => (int) ($c['weight'] ?? 0), $components))) + 1;
  if (isset($components[$after])) {
    foreach ($components as $other => $component) {
      if ((int) ($component['weight'] ?? 0) >= $weight) {
        $component['weight'] = (int) $component['weight'] + 1;
        $form->setComponent($other, $component);
      }
    }
  }
  $form->setComponent($name, ['type' => 'options_select', 'weight' => $weight, 'settings' => []]);
  foreach ($form->getThirdPartySettings('field_group') as $group_name => $group) {
    $children = $group['children'] ?? [];
    $at = array_search($after, $children, TRUE);
    if ($at !== FALSE && !in_array($name, $children, TRUE)) {
      array_splice($children, $at + 1, 0, [$name]);
      $group['children'] = $children;
      $form->setThirdPartySetting('field_group', $group_name, $group);
      echo "In the \"{$group['label']}\" group" . PHP_EOL;
    }
  }
  if ($apply) {
    $form->save();
  }
}
else {
  echo 'Already on the edit form' . PHP_EOL;
}

// Not on any view display: the theme reads it.
foreach (array_keys($displays->getViewModeOptionsByBundle('paragraph', $bundle)) as $mode) {
  $view = $displays->getViewDisplay('paragraph', $bundle, $mode);
  if (!$view->isNew() && $view->getComponent($name)) {
    echo "View display $bundle.$mode: hidden" . PHP_EOL;
    if ($apply) {
      $view->removeComponent($name)->save();
    }
  }
}

echo ($apply ? 'Done.' : 'Dry run done.') . ' Then: drush cr, and choose Opening exhibition under Section options on From the galleries (Special Collections) and Showcase (Oral History).' . PHP_EOL;

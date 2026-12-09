<?php

/**
 * @file
 * Guides read as one report: adds “Hide the table of contents”
 * (field_hide_toc) to Modular pages and ticks it on Instagram Statistics
 * and the LDL MODS to Quartex Crosswalk, so they lose the table of
 * contents column (PalefireHooks::hidesToc()).
 *
 *   drush php:script scripts/palefire_hide_toc.php
 *   drush php:script scripts/palefire_hide_toc.php -- apply=1
 *   drush cr
 *
 * A dry run unless apply=1: it says what it would do and saves nothing.
 *
 * 1. The field: a Boolean on Modular page, default off, its checkbox last in
 *    the Guide group of the edit form (group_guide, shown only for guides),
 *    or last on the form without that group. Never on Manage display: the
 *    theme reads it. A field that already exists is left as it is.
 * 2. The pages: ticked where they are guides and not ticked yet.
 *
 * Safe to re-run. Undo: untick it on a page’s edit form; to remove the
 * option, delete the field in Manage fields.
 */

declare(strict_types=1);

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\node\Entity\NodeType;
use Drupal\node\NodeInterface;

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
$say = fn (string $line) => print(($apply ? '' : '[dry run] ') . $line . PHP_EOL);

$bundle = 'modular_page';
$name = 'field_hide_toc';
$group = 'group_guide';
$pages = [
  '/v2/internal/instagram',
  '/v2/special/guides/mods-field-crosswalk',
];

if (!NodeType::load($bundle)) {
  throw new \RuntimeException("Content type '{$bundle}' not found.");
}

// 1. The field.
$storage = FieldStorageConfig::loadByName('node', $name);
if ($storage && $storage->getType() !== 'boolean') {
  throw new \RuntimeException("node.{$name} already exists as '{$storage->getType()}', not 'boolean'. Delete it in Manage fields and re-run.");
}
if ($storage) {
  $say("Storage node.{$name} exists.");
}
else {
  $say("Creates storage node.{$name} (Boolean).");
  if ($apply) {
    FieldStorageConfig::create([
      'field_name' => $name,
      'entity_type' => 'node',
      'type' => 'boolean',
      'cardinality' => 1,
    ])->save();
  }
}

$field_exists = (bool) FieldConfig::loadByName('node', $bundle, $name);
if ($field_exists) {
  $say("Field node.{$bundle}.{$name} exists, left as it is.");
}
else {
  $say("Creates field node.{$bundle}.{$name}, “Hide the table of contents”, default off.");
  if ($apply) {
    FieldConfig::create([
      'field_name' => $name,
      'entity_type' => 'node',
      'bundle' => $bundle,
      'label' => 'Hide the table of contents',
      'description' => 'For a guide read as one report or tool, such as a dashboard: the page drops its table of contents column and gives the room to the content.',
      'required' => FALSE,
      'default_value' => [['value' => 0]],
      'settings' => ['on_label' => 'Hidden', 'off_label' => 'Shown'],
    ])->save();
  }
}

/** @var \Drupal\Core\Entity\EntityDisplayRepositoryInterface $displays */
$displays = \Drupal::service('entity_display.repository');
$form = $displays->getFormDisplay('node', $bundle, 'default');
if ($form->getComponent($name)) {
  $say('Checkbox already on the edit form.');
}
else {
  $groups = $form->getThirdPartySettings('field_group');
  $components = $form->getComponents();
  $in_group = isset($groups[$group]);
  $siblings = $in_group ? ($groups[$group]['children'] ?? []) : array_keys($components);
  $weights = array_map(fn ($child) => (int) ($components[$child]['weight'] ?? 0), $siblings);
  $weight = ($weights ? max($weights) : 0) + 1;
  $say('Puts the checkbox on the edit form, ' . ($in_group ? "last in the “{$groups[$group]['label']}” group" : 'last (no Guide group found)') . " (weight {$weight}).");
  if ($apply) {
    $form->setComponent($name, [
      'type' => 'boolean_checkbox',
      'weight' => $weight,
      'settings' => ['display_label' => TRUE],
    ]);
    if ($in_group && !in_array($name, $groups[$group]['children'] ?? [], TRUE)) {
      $settings = $groups[$group];
      $settings['children'][] = $name;
      $form->setThirdPartySetting('field_group', $group, $settings);
    }
    $form->save();
  }
}

// Never printed on the page.
foreach (array_keys($displays->getViewModeOptionsByBundle('node', $bundle)) as $mode) {
  $view = $displays->getViewDisplay('node', $bundle, $mode);
  if (!$view->isNew() && $view->getComponent($name)) {
    $say("Hides it on the “{$mode}” display.");
    if ($apply) {
      $view->removeComponent($name)->save();
    }
  }
}

// 2. The pages. On a dry run before the field exists, they are only listed.
$storage_nodes = \Drupal::entityTypeManager()->getStorage('node');
$aliases = \Drupal::service('path_alias.manager');
$saved = 0;
foreach ($pages as $alias) {
  $path = $aliases->getPathByAlias($alias);
  $nid = preg_match('#^/node/(\d+)$#', $path, $m) ? (int) $m[1] : 0;
  $node = $nid ? $storage_nodes->load($nid) : NULL;
  if (!$node instanceof NodeInterface || $node->bundle() !== $bundle) {
    $say("Skipped {$alias}: no Modular page there.");
    continue;
  }
  if ($node->get('field_modular_type')->value !== 'guide') {
    $say("Skipped {$alias} (node/{$nid}): not a guide.");
    continue;
  }
  if ($node->hasField($name) && (bool) $node->get($name)->value) {
    $say("{$alias} (node/{$nid}): already ticked, left alone.");
    continue;
  }
  $say("{$alias} (node/{$nid}, “{$node->label()}”): ticks Hide the table of contents.");
  if ($apply) {
    if (!$node->hasField($name)) {
      // The field was made above in this run: load the page afresh.
      $storage_nodes->resetCache([$nid]);
      $node = $storage_nodes->load($nid);
    }
    $node->set($name, TRUE);
    $node->setNewRevision(TRUE);
    $node->setRevisionLogMessage('Hide the table of contents: read as one report (palefire_hide_toc.php).');
    $node->save();
    $saved++;
  }
}

$say($apply ? "Saved {$saved} page(s). Run drush cr." : 'Nothing saved. Run again with apply=1.');

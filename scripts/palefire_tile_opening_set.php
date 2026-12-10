<?php

/**
 * @file
 * Sets Opening exhibition on the exhibitions bands of Special Collections
 * and Oral History.
 *
 *   drush php:script scripts/palefire_tile_opening_set.php
 *   drush php:script scripts/palefire_tile_opening_set.php -- apply=1
 *   drush cr
 *
 * A dry run unless apply=1. Optional: value=first|random|featured (default
 * random); force=1 to save even where the page has a newer draft.
 *
 * On /v2/special and /v2/oralhistory (their sections: field_scroll_section),
 * every Content section (tile_showcase)
 * whose cards are all online exhibitions, so it shows as the exhibitions
 * band (as _palefire_exhibition_tiles() in palefire.theme decides), gets
 * field_tile_opening set to the value. Needs the field:
 * scripts/palefire_tile_opening_field.php. Each paragraph is saved in
 * place, without a new revision. A page with a draft newer than its
 * published version is skipped unless force=1, as publishing that draft
 * would bring back its own copy of the section. Safe to re-run.
 */

declare(strict_types=1);

use Drupal\field\Entity\FieldConfig;
use Drupal\node\NodeInterface;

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
$force = ($args['force'] ?? '') === '1';
$value = $args['value'] ?? 'random';
if (!in_array($value, ['first', 'random', 'featured'], TRUE)) {
  throw new \RuntimeException("value must be first, random or featured, not “{$value}”.");
}
echo $apply ? 'Applying.' . PHP_EOL : 'Dry run: nothing is saved. Add -- apply=1 to apply.' . PHP_EOL;

if (!FieldConfig::loadByName('paragraph', 'tile_showcase', 'field_tile_opening')) {
  throw new \RuntimeException('field_tile_opening is not on the Content section yet. Run scripts/palefire_tile_opening_field.php -- apply=1 first.');
}

$is_exhibit = static fn ($node): bool => $node instanceof NodeInterface
  && $node->bundle() === 'modular_page'
  && $node->hasField('field_modular_type')
  && $node->get('field_modular_type')->value === 'exhibition';

$aliases = \Drupal::service('path_alias.manager');
$storage = \Drupal::entityTypeManager()->getStorage('node');
$found = 0;
foreach (['/v2/special', '/v2/oralhistory'] as $path) {
  $system = $aliases->getPathByAlias($path);
  $node = preg_match('#^/node/(\d+)$#', $system, $m) ? $storage->load($m[1]) : NULL;
  $field = $node instanceof NodeInterface ? (array_values(array_filter(['field_scroll_section', 'field_sections'], [$node, 'hasField']))[0] ?? NULL) : NULL;
  if (!$field) {
    echo "$path: not a page with sections ($system). Skipped." . PHP_EOL;
    continue;
  }
  $latest = $storage->getLatestRevisionId($node->id());
  $draft = $latest && (int) $latest !== (int) $node->getRevisionId();
  echo "$path: node {$node->id()}" . ($draft ? " (has a newer draft, revision $latest)" : '') . PHP_EOL;
  if ($draft && !$force) {
    echo '  Skipped: has a newer draft. Publish or discard it, or add force=1.' . PHP_EOL;
    continue;
  }
  foreach ($node->get($field)->referencedEntities() as $paragraph) {
    if ($paragraph->bundle() !== 'tile_showcase' || !$paragraph->hasField('field_tile_opening')) {
      continue;
    }
    $layout = $paragraph->hasField('field_tile_layout') ? $paragraph->get('field_tile_layout')->value : NULL;
    if (in_array($layout, ['ledger', 'index'], TRUE) || !$paragraph->hasField('field_tiles')) {
      continue;
    }
    $tiles = $paragraph->get('field_tiles')->referencedEntities();
    if (count($tiles) < 2 || count(array_filter($tiles, $is_exhibit)) !== count($tiles)) {
      continue;
    }
    $found++;
    $title = $paragraph->hasField('field_section_title') ? trim((string) $paragraph->get('field_section_title')->value) : '';
    $now = (string) $paragraph->get('field_tile_opening')->value ?: '(empty: first)';
    echo "  Paragraph {$paragraph->id()} “{$title}”, " . count($tiles) . " exhibitions: $now → $value" . PHP_EOL;
    if ($apply && $now !== $value) {
      $paragraph->set('field_tile_opening', $value);
      $paragraph->setNewRevision(FALSE);
      $paragraph->save();
      echo '    Saved.' . PHP_EOL;
    }
  }
}

if (!$found) {
  echo 'No exhibitions band found.' . PHP_EOL;
}
echo ($apply ? 'Done.' : 'Dry run done.') . ' Then: drush cr' . PHP_EOL;

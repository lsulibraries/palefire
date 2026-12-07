<?php

/**
 * @file
 * Reorders the sections of the Special Collections homepage so the page
 * reads as one arc: how to visit, what Hill holds, what is on show, the
 * programs, the people they fund, the books that came of them, and the
 * reference shelf last.
 *
 *   drush php:script themes/custom/palefire/scripts/palefire_special_section_order.php
 *   drush php:script themes/custom/palefire/scripts/palefire_special_section_order.php -- apply=1
 *   drush cr
 *
 * A dry run unless apply=1: it prints the order now and the new one, and
 * saves nothing.
 *
 * Optional arguments after "--":
 *   apply=1         Save.
 *   page=<alias>    The homepage (default /v2/special).
 *
 * The new order (the numbers follow the page, so they change with it):
 *   04 Collections         Yours to Explore            (was What Hill Holds)
 *   05 From the Galleries  Off the Walls, Online       (was 08)
 *   06 Teaching & Research Time in the Archive         (was 09)
 *   07 Faculty Fellows     Faculty Fellows             (was 06)
 *   08 In Print            Written at Hill             (was 07)
 *   09 Go deeper           Beyond the Basics           (was 05)
 *
 * Only these six move, and only among the places they hold now: the hero
 * and anything else on the page keep their places. The alternating tones
 * follow position, so they need no change.
 *
 * It stops, saving nothing, when:
 * - one of the six is missing, or a title is on the page twice;
 * - the homepage has a newer draft than its published revision, which a
 *   save here would bypass.
 */

declare(strict_types=1);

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
$alias = '/' . trim($args['page'] ?? '/v2/special', '/');

$order = [
  'Yours to Explore',
  'Off the Walls, Online',
  'Time in the Archive',
  'Faculty Fellows',
  'Written at Hill',
  'Beyond the Basics',
];

// The homepage. ------------------------------------------------------------
$path = \Drupal::service('path_alias.manager')->getPathByAlias($alias);
if (!preg_match('#^/node/(\d+)$#', $path, $m)) {
  throw new \RuntimeException("No node found at $alias.");
}
$storage = \Drupal::entityTypeManager()->getStorage('node');
$node = $storage->load($m[1]);
if (!$node || !$node->hasField('field_scroll_section')) {
  throw new \RuntimeException("Node {$m[1]} has no field_scroll_section.");
}
$latest = $storage->getLatestRevisionId($node->id());
if ($latest && (int) $latest !== (int) $node->getRevisionId()) {
  throw new \RuntimeException("$alias has a newer draft (revision $latest) than its published revision. Publish or discard it first.");
}

$items = $node->get('field_scroll_section')->getValue();
$sections = $node->get('field_scroll_section')->referencedEntities();
if (count($items) !== count($sections)) {
  throw new \RuntimeException("$alias has a section that no longer loads. Fix it in the editor first.");
}

$labels = [];
$found = [];
foreach ($sections as $delta => $section) {
  $label = $section->hasField('field_section_title') ? trim((string) $section->get('field_section_title')->value) : '';
  $labels[$delta] = $label !== '' ? $label : '(' . $section->bundle() . ')';
  // Its first title, before palefire_special_collections_heading.php.
  if ($label === 'What Hill Holds') {
    $label = 'Yours to Explore';
  }
  if (in_array($label, $order, TRUE)) {
    if (isset($found[$label])) {
      throw new \RuntimeException("“{$label}” is on $alias twice. Nothing saved.");
    }
    $found[$label] = $delta;
  }
}
$missing = array_diff($order, array_keys($found));
if ($missing) {
  throw new \RuntimeException('Not on ' . $alias . ': “' . implode('”, “', $missing) . '”. Nothing saved.');
}

// The six places they hold now, filled in the new order.
$slots = array_values($found);
sort($slots);
$new_items = $items;
$new_labels = $labels;
foreach ($order as $i => $label) {
  $new_items[$slots[$i]] = $items[$found[$label]];
  $new_labels[$slots[$i]] = $labels[$found[$label]];
}

echo "Now on $alias:" . PHP_EOL;
foreach ($labels as $delta => $label) {
  echo '  ' . ($delta + 1) . ". $label" . PHP_EOL;
}
echo 'New order:' . PHP_EOL;
foreach ($new_labels as $delta => $label) {
  echo '  ' . ($delta + 1) . ". $label" . PHP_EOL;
}

if ($new_labels === $labels) {
  echo 'Already in this order. Nothing to do.' . PHP_EOL;
  return;
}
if (!$apply) {
  echo 'Dry run: nothing saved. Run again with apply=1 to save.' . PHP_EOL;
  return;
}

$node->set('field_scroll_section', $new_items);
$node->setNewRevision(TRUE);
$node->setRevisionLogMessage('Special Collections: sections reordered, Collections, Galleries, Teaching & Research, Fellows, In Print, Go deeper (palefire_special_section_order.php).');
$node->save();
echo "Saved a new revision of “{$node->label()}”. Run: drush cr" . PHP_EOL;

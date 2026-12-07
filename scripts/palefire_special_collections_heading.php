<?php

/**
 * @file
 * Renames the Special Collections homepage's collections section from
 * "What Hill Holds" to "Yours to Explore", keeping its address.
 *
 *   drush php:script scripts/palefire_special_collections_heading.php
 *   drush php:script scripts/palefire_special_collections_heading.php -- apply=1
 *   drush cr
 *
 * A dry run unless apply=1: it reports what it would do and saves nothing.
 *
 * Why: "What Hill Holds" suggested everything is in the building, though
 * parts of the collections are kept in off-campus storage. The new heading
 * is about access, true wherever a box is kept.
 *
 * The section's id comes from its title unless its Section anchor is set,
 * so the anchor is set to "what-hill-holds" (when empty): links to
 * /v2/special#what-hill-holds, the table of contents and the breadcrumb's
 * section menu keep landing on it.
 *
 * Optional arguments after "--":
 *   apply=1         Save.
 *   page=<alias>    The homepage (default /v2/special).
 *
 * It stops, saving nothing, when the homepage has a newer draft than its
 * published revision, which a save here would bypass. Run again after it
 * is done and it reports nothing to do.
 */

declare(strict_types=1);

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
$alias = '/' . trim($args['page'] ?? '/v2/special', '/');
$old_title = 'What Hill Holds';
$new_title = 'Yours to Explore';
$anchor = 'what-hill-holds';

$path = \Drupal::service('path_alias.manager')->getPathByAlias($alias);
$storage = \Drupal::entityTypeManager()->getStorage('node');
$node = preg_match('#^/node/(\d+)$#', $path, $m) ? $storage->load((int) $m[1]) : NULL;
if (!$node instanceof NodeInterface || !$node->hasField('field_scroll_section')) {
  throw new \RuntimeException("No Modular page at $alias.");
}
$latest = $storage->getLatestRevisionId($node->id());
if ($latest && (int) $latest !== (int) $node->getRevisionId()) {
  throw new \RuntimeException("$alias has a newer draft (revision $latest) than its published revision. Publish or discard it first.");
}

$found = NULL;
foreach ($node->get('field_scroll_section') as $delta => $item) {
  $section = $item->entity;
  if (!$section || $section->bundle() !== 'tile_showcase' || !$section->hasField('field_section_title')) {
    continue;
  }
  $title = trim((string) $section->get('field_section_title')->value);
  if ($title === $new_title) {
    echo "Nothing to do: the section is already “{$new_title}”." . PHP_EOL;
    return;
  }
  if ($title === $old_title) {
    $found = [$delta, $section];
    break;
  }
}
if (!$found) {
  throw new \RuntimeException("No Tile showcase titled “{$old_title}” on $alias.");
}
[$delta, $section] = $found;

$has_anchor = $section->hasField('field_section_anchor');
$current_anchor = $has_anchor ? trim((string) $section->get('field_section_anchor')->value) : '';
echo ($apply ? '' : '[dry run] ') . "Rename section " . ($delta + 1) . " on $alias from “{$old_title}” to “{$new_title}”." . PHP_EOL;
if (!$has_anchor) {
  echo ($apply ? '' : '[dry run] ') . "The section has no Section anchor field: its id will follow the new title (#yours-to-explore), and links to #$anchor will land at the top of the page." . PHP_EOL;
}
elseif ($current_anchor === '') {
  echo ($apply ? '' : '[dry run] ') . "Set its Section anchor to “{$anchor}”, so #$anchor still lands on it." . PHP_EOL;
}
else {
  echo ($apply ? '' : '[dry run] ') . "Its Section anchor stays “{$current_anchor}”." . PHP_EOL;
}
if (!$apply) {
  echo 'Dry run: nothing saved. Run again with apply=1 to save.' . PHP_EOL;
  return;
}

$section->set('field_section_title', $new_title);
if ($has_anchor && $current_anchor === '') {
  $section->set('field_section_anchor', $anchor);
}
$section->setNewRevision(TRUE);
$section->save();
$node->get('field_scroll_section')->set($delta, [
  'target_id' => $section->id(),
  'target_revision_id' => $section->getRevisionId(),
]);
$node->setNewRevision(TRUE);
$node->setRevisionLogMessage("Special Collections: “{$old_title}” is now “{$new_title}” (palefire_special_collections_heading.php).");
$node->save();
echo "Saved a new revision of “{$node->label()}”. Run: drush cr" . PHP_EOL;

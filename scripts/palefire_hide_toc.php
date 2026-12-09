<?php

/**
 * @file
 * Guides read as one report: ticks “Hide the table of contents”
 * (field_hide_toc) on Instagram Statistics and the LDL MODS to Quartex
 * Crosswalk, so they lose the table of contents column.
 *
 *   drush php:script scripts/palefire_hide_toc.php
 *   drush php:script scripts/palefire_hide_toc.php -- apply=1
 *   drush cr
 *
 * A dry run unless apply=1: it says what it would do and saves nothing.
 *
 * Needs the field first: a Boolean “Hide the table of contents”
 * (field_hide_toc) on the Modular page type, added by hand (README). A page
 * already ticked is left alone; one whose address no longer leads to a
 * guide is skipped.
 *
 * Undo: untick “Hide the table of contents” on the page’s edit form.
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
$say = fn (string $line) => print(($apply ? '' : '[dry run] ') . $line . PHP_EOL);

$pages = [
  '/v2/internal/instagram',
  '/v2/special/guides/mods-field-crosswalk',
];

$storage = \Drupal::entityTypeManager()->getStorage('node');
$aliases = \Drupal::service('path_alias.manager');
$saved = 0;
foreach ($pages as $alias) {
  $path = $aliases->getPathByAlias($alias);
  $nid = preg_match('#^/node/(\d+)$#', $path, $m) ? (int) $m[1] : 0;
  $node = $nid ? $storage->load($nid) : NULL;
  if (!$node instanceof NodeInterface || $node->bundle() !== 'modular_page') {
    $say("Skipped {$alias}: no Modular page there.");
    continue;
  }
  if (!$node->hasField('field_hide_toc')) {
    throw new \RuntimeException('“Hide the table of contents” (field_hide_toc) not found on Modular pages. Add the field first (README).');
  }
  if ($node->get('field_modular_type')->value !== 'guide') {
    $say("Skipped {$alias} (node/{$nid}): not a guide.");
    continue;
  }
  if ((bool) $node->get('field_hide_toc')->value) {
    $say("{$alias} (node/{$nid}): already ticked, left alone.");
    continue;
  }
  $say("{$alias} (node/{$nid}, “{$node->label()}”): ticks Hide the table of contents.");
  if ($apply) {
    $node->set('field_hide_toc', TRUE);
    $node->setNewRevision(TRUE);
    $node->setRevisionLogMessage('Hide the table of contents: read as one report (palefire_hide_toc.php).');
    $node->save();
    $saved++;
  }
}

$say($apply ? "Saved {$saved} page(s)." : 'Nothing saved. Run again with apply=1.');

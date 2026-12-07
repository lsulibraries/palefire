<?php

/**
 * @file
 * Clears the dead "Explore guides" link from Beyond the Basics.
 *
 *   drush php:script scripts/palefire_carousel_links.php
 *   drush php:script scripts/palefire_carousel_links.php -- apply=1
 *   drush cr
 *
 * On /v2/special the Beyond the Basics section (a Tile showcase, eyebrow
 * "Go deeper") linked to a page that does not exist. Its cards are now a
 * carousel with a List that shows every guide, so the section needs no
 * link: this empties the paragraph's Link (field_tile_link). The other
 * sections keep theirs (All publications, See all), shown under their
 * carousels.
 *
 * A dry run unless apply=1. Prints the link it finds; does nothing when
 * the Link is already empty.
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
$prefix = $apply ? '' : '[dry run] ';

$alias = '/v2/special';
$section_title = 'Beyond the Basics';

$path = \Drupal::service('path_alias.manager')->getPathByAlias($alias);
if (!preg_match('~^/node/(\d+)$~', $path, $m)) {
  echo "No page at {$alias}." . PHP_EOL;
  return;
}
$node = \Drupal::entityTypeManager()->getStorage('node')->load((int) $m[1]);
if (!$node instanceof NodeInterface || !$node->hasField('field_scroll_section')) {
  echo "The page at {$alias} has no sections." . PHP_EOL;
  return;
}

$found = NULL;
foreach ($node->get('field_scroll_section')->referencedEntities() as $paragraph) {
  if ($paragraph->bundle() === 'tile_showcase'
    && $paragraph->hasField('field_section_title')
    && trim((string) $paragraph->get('field_section_title')->value) === $section_title) {
    $found = $paragraph;
    break;
  }
}
if (!$found) {
  echo "No Tile showcase titled “{$section_title}” on {$alias}." . PHP_EOL;
  return;
}
if (!$found->hasField('field_tile_link') || $found->get('field_tile_link')->isEmpty()) {
  echo "“{$section_title}” has no link: nothing to do." . PHP_EOL;
  return;
}

$link = $found->get('field_tile_link')->first();
$uri = (string) $link->uri;
$text = (string) $link->title;
echo $prefix . "Remove the link “{$text}” ({$uri}) from “{$section_title}” (paragraph {$found->id()})." . PHP_EOL;
if ($apply) {
  $found->set('field_tile_link', []);
  $found->setNewRevision(FALSE);
  $found->save();
  echo 'Saved. Run drush cr.' . PHP_EOL;
}
else {
  echo 'Dry run: nothing saved. Run again with apply=1 to save.' . PHP_EOL;
}

<?php

/**
 * @file
 * Adds the "End:" event to the Insights block of Instagram Statistics.
 *
 *   drush php:script scripts/palefire_instagram_end_event.php
 *   drush php:script scripts/palefire_instagram_end_event.php -- apply=1
 *
 * An Insights event whose words start "End:" stops every comparison the
 * day before it, without a mark on the page
 * (Drupal\palefire\InstagramStats::insights()), so the committee's posts
 * are 40. This adds that item to the block's dated list, in place, leaving the rest of the page as edited in Drupal
 * (palefire_instagram_page.php would need force=1 and rebuild it all).
 * Safe to re-run: a block that already has the day is left alone.
 */

declare(strict_types=1);

use Drupal\Core\Cache\Cache;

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

$item = '<li><time datetime="2026-12-09">Dec 9, 2026</time>: End</li>';

$found = \Drupal::entityQuery('node')->accessCheck(FALSE)
  ->condition('type', 'modular_page')
  ->condition('title', 'Instagram Statistics')
  ->range(0, 1)->execute();
if (!$found) {
  throw new \RuntimeException('No Instagram Statistics page found.');
}
$node = \Drupal::entityTypeManager()->getStorage('node')->load((int) reset($found));

$changed = 0;
foreach ($node->get('field_scroll_section')->referencedEntities() as $section) {
  if (!$section->hasField('field_guide_blocks')) {
    continue;
  }
  foreach ($section->get('field_guide_blocks')->referencedEntities() as $block) {
    if (!$block->hasField('field_block_body')) {
      continue;
    }
    $body = (string) $block->get('field_block_body')->value;
    if (!str_contains($body, '[instagram-insights]')) {
      continue;
    }
    if (str_contains($body, 'datetime="2026-12-09"')) {
      echo "The Insights block (paragraph {$block->id()}) already has Dec 9, 2026. Nothing to do." . PHP_EOL;
      continue;
    }
    $at = strpos($body, '</ul>', (int) strpos($body, '[instagram-insights]'));
    if ($at === FALSE) {
      throw new \RuntimeException("The Insights block (paragraph {$block->id()}) has no dated list.");
    }
    $body = substr_replace($body, $item . "\n", $at, 0);
    echo "{$prefix}Add “Dec 9, 2026: End” to the Insights block (paragraph {$block->id()})." . PHP_EOL;
    if ($apply) {
      $block->get('field_block_body')->value = $body;
      $block->save();
    }
    $changed++;
  }
}
if ($changed && $apply) {
  Cache::invalidateTags($node->getCacheTags());
  echo 'Saved. Run drush cr.' . PHP_EOL;
}
elseif ($changed) {
  echo 'Dry run: nothing saved. Run again with apply=1 to save.' . PHP_EOL;
}

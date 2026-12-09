<?php

/**
 * @file
 * Loads the library's Instagram history into Drupal (Drupal\palefire\InstagramStats).
 *
 *   drush php:script scripts/palefire_instagram_import.php
 *   drush php:script scripts/palefire_instagram_import.php -- apply=1
 *
 * Reads scripts/data/instagram-seed.json, built from a Meta Business Suite
 * export by build/instagram-seed.js, and adds its days and posts to the
 * figures kept in Drupal's State. A dry run unless apply=1. Days and posts
 * already kept stay as they are, so it can be run again after a nightly pull
 * has started; replace=1 lets the file's figures win. The report's pages
 * redraw on their own; nothing else changes.
 *
 * Optional arguments after "--": apply=1, replace=1, file=<seed JSON>.
 */

declare(strict_types=1);

use Drupal\palefire\InstagramStats;

if (PHP_SAPI !== 'cli') {
  return;
}

$args = [];
foreach ((isset($extra) && is_array($extra)) ? $extra : [] as $arg) {
  if (str_contains((string) $arg, '=')) {
    [$k, $v] = explode('=', (string) $arg, 2);
    $args[trim($k)] = trim($v, " \t\"'");
  }
}
$apply = ($args['apply'] ?? '') === '1';
$replace = ($args['replace'] ?? '') === '1';

$file = $args['file'] ?? __DIR__ . '/data/instagram-seed.json';
if (!is_readable($file)) {
  throw new \RuntimeException("Can’t read $file.");
}
$seed = json_decode((string) file_get_contents($file), TRUE);
if (!is_array($seed) || empty($seed['daily']) || !is_array($seed['daily'])) {
  throw new \RuntimeException("$file has no daily figures.");
}

$kept = \Drupal::state()->get(InstagramStats::STATE);
$data = InstagramStats::merge(is_array($kept) ? $kept : [], $seed, $replace);
if (empty($data['source']) || $replace) {
  $data['source'] = trim(($seed['source'] ?? 'Meta Business Suite export') . (isset($seed['exported']) ? ', ' . $seed['exported'] : ''));
}

$lines = [];
foreach (InstagramStats::METRICS as $key => [$label]) {
  $days = $data['daily'][$key] ?? [];
  $lines[] = sprintf('%-15s %s to %s, %d days', $label, $days ? array_key_first($days) : '-', $days ? array_key_last($days) : '-', count($days));
}
$lines[] = sprintf('%-15s %d', 'Posts', count($data['posts']));
$changed = "{$data['changed']['days']} days and {$data['changed']['posts']} posts " . ($replace ? 'added or replaced' : 'added');
$summary = implode("\n", $lines);

if (!$apply) {
  print "[dry run] Would keep:\n$summary\n$changed. Run again with apply=1 to save.\n";
  return;
}
InstagramStats::save($data);
print "Instagram figures saved:\n$summary\n$changed.\n";

<?php

/**
 * @file
 * Refreshes the site quality figures (Drupal\palefire\QualityReport).
 *
 *   drush php:script scripts/palefire_quality_pull.php -- key=<file>
 *   drush php:script scripts/palefire_quality_pull.php -- key=<file> dry=1
 *
 * Run nightly from the server's crontab. Asks Google's PageSpeed Insights
 * API to run Lighthouse on each page in QualityReport::PAGES, phone and
 * desktop (ten requests, run together, a minute or two), and GitHub for the
 * theme's latest Lint run (no key). PageSpeed Insights needs a free Google
 * API key: put it alone in a file outside the web root and this repo,
 * readable only by the cron user, and pass key=<that path>.
 *
 * The figures go to Drupal's State and the page's parts redraw; nothing else
 * changes. A page that fails keeps its last good result. A dry run (dry=1)
 * prints the scores without keeping them.
 */

declare(strict_types=1);

use Drupal\palefire\QualityReport;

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

if (empty($args['key']) || !is_readable($args['key'])) {
  throw new \RuntimeException('Pass key=<file holding the PageSpeed Insights API key>.');
}
$key = trim((string) file_get_contents($args['key']));
if ($key === '') {
  throw new \RuntimeException("The key file {$args['key']} is empty.");
}

$data = QualityReport::pull($key);

$lines = [];
foreach (QualityReport::PAGES as $path => $name) {
  foreach (['mobile', 'desktop'] as $strategy) {
    $id = "$path|$strategy";
    $result = $data['results'][$id] ?? NULL;
    $scores = $result ? implode(' ', array_map(fn ($c, $s) => "$c $s", array_keys($result['scores']), $result['scores'])) : 'no result yet';
    $note = isset($data['errors'][$id]) ? "  (this pull failed: {$data['errors'][$id]})" : '';
    $lines[] = sprintf('%-24s %-8s %s%s', $name, $strategy, $scores, $note);
  }
}
$lint = $data['lint'] ?? NULL;
$lines[] = $lint ? "Lint: {$lint['status']} {$lint['conclusion']} at {$lint['sha']} " . implode('; ', $lint['counts']) : 'Lint: GitHub not reached';
$summary = implode("\n", $lines);

if (($args['dry'] ?? '') === '1') {
  print "Dry run, nothing kept.\n$summary\n";
  return;
}
QualityReport::save($data);
print "Quality figures updated.\n$summary\n";

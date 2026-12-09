<?php

/**
 * @file
 * Refreshes the email newsletter figures (Drupal\palefire\NewsletterStats).
 *
 *   drush php:script scripts/palefire_newsletter_pull.php -- token=<file>
 *   drush php:script scripts/palefire_newsletter_pull.php -- token=<file> dry=1
 *
 * Run nightly from the server's crontab. The token file comes from
 * build/newsletter-authorize.js, run once on a computer by someone who can
 * sign in to the library's Constant Contact account. Keep it outside the web
 * root and this repo, readable and writable only by the cron user: every run
 * replaces the refresh token in it. A refresh token unused for 180 days
 * stops working, so the nightly run also keeps it alive.
 *
 * Only totals are kept (sends, opens, clicks, unsubscribes, links clicked,
 * list sizes), never a subscriber. A dry run (dry=1) prints them without
 * keeping them, though it still replaces the refresh token.
 */

declare(strict_types=1);

use Drupal\palefire\NewsletterStats;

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
if (empty($args['token'])) {
  throw new \RuntimeException('Pass token=<file from build/newsletter-authorize.js>.');
}

$data = NewsletterStats::pull(NewsletterStats::accessToken($args['token']));

$lines = [];
foreach (array_slice($data['issues'], 0, 6) as $issue) {
  $delivered = $issue['sends'] - $issue['bounces'];
  $lines[] = sprintf('%s  %-40s %6d delivered, %5.1f%% clicked, %5.1f%% opened, %d links',
    $issue['sent'] ? date('Y-m-d', $issue['sent']) : '----------',
    mb_substr($issue['name'], 0, 40),
    $delivered,
    $delivered ? 100 * $issue['clicks'] / $delivered : 0,
    $delivered ? 100 * $issue['opens'] / $delivered : 0,
    count($issue['links']));
}
foreach ($data['lists'] as $list) {
  $lines[] = sprintf('List  %-40s %6d members', mb_substr($list['name'], 0, 40), $list['members']);
}
foreach ($data['errors'] as $error) {
  $lines[] = "Not read: $error";
}
$summary = sprintf("%d issues, %d lists.\n", count($data['issues']), count($data['lists'])) . implode("\n", $lines);

if (($args['dry'] ?? '') === '1') {
  print "Dry run, nothing kept. $summary\n";
  return;
}
NewsletterStats::save($data);
print "Newsletter figures updated: $summary\n";

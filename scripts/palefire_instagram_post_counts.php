<?php

/**
 * @file
 * Keeps posts, likes and comments by month, back to the first post.
 *
 *   drush php:script scripts/palefire_instagram_post_counts.php
 *   drush php:script scripts/palefire_instagram_post_counts.php -- apply=1
 *
 * The report (Drupal\palefire\InstagramStats::view()) counts posts from the
 * nightly pull's posts and, before them, from the team's monthly exports,
 * which miss whole months (May 2022 to September 2023, November 2023 to
 * February 2024, September 2024) and everything before September 2021. The
 * Instagram API still lists every post the account has kept, with its day
 * and its likes and comments, so this reads that list once and keeps, by
 * month (Pacific time, as the exports and the pull do), the posts made and
 * their likes and comments.
 * The report uses them only for months the exports don't cover whole.
 * It also keeps each post itself (its day, type, caption, link, likes and
 * comments) under InstagramStats::OLDER, so the report can list a month's
 * most liked posts before the nightly pull has any.
 *
 * Reach, views, shares and saves are not read: Meta no longer keeps them for
 * posts more than about two years old, and gives a handful where the exports
 * had hundreds. Posts since deleted or archived are not listed, so a month
 * can count fewer posts than its export did.
 *
 * The token is the nightly pull's ($settings['palefire_instagram_token']),
 * sent in a header and never printed. Without apply=1 it is a dry run: it
 * prints each month and keeps nothing. Run again any time; it replaces the
 * months it kept before.
 *
 * Optional arguments after "--":
 *   apply=1          keep what was read.
 *   handle=lsulibraries  the account (InstagramStats::ACCOUNTS); each is
 *                    kept under its own State, like the nightly pull's.
 *   account=<id>     the Instagram account's ID, if none is kept.
 *   version=v27.0    the Graph API version.
 */

declare(strict_types=1);

use Drupal\Core\Site\Settings;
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

$token = trim((string) Settings::get('palefire_instagram_token', ''));
if ($token === '') {
  throw new \RuntimeException('No token: add $settings[‘palefire_instagram_token’] to settings.php.');
}
$version = preg_match('/^v\d+\.\d+$/', $args['version'] ?? '') ? $args['version'] : 'v27.0';
$base = "https://graph.facebook.com/$version/";
$tz = new \DateTimeZone('America/Los_Angeles');

$get = function (string $path, array $query = []) use ($base, $token): array {
  $response = \Drupal::httpClient()->get($base . ltrim($path, '/'), [
    'query' => $query,
    'headers' => ['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json'],
    'timeout' => 30,
    'http_errors' => FALSE,
  ]);
  $body = json_decode((string) $response->getBody(), TRUE);
  if ($response->getStatusCode() !== 200 || !is_array($body) || isset($body['error'])) {
    $message = is_array($body) ? (string) ($body['error']['message'] ?? '') : '';
    $message = str_replace($token, '[token]', $message !== '' ? $message : 'HTTP ' . $response->getStatusCode());
    throw new \RuntimeException("$path: $message");
  }
  return $body;
};

$handle = InstagramStats::handle($args['handle'] ?? '');
if ($handle === '') {
  throw new \RuntimeException('handle= must be one of: ' . implode(', ', InstagramStats::ACCOUNTS) . '.');
}
$kept = \Drupal::state()->get(InstagramStats::stateKey($handle));
$kept = is_array($kept) ? $kept : [];
$account = preg_replace('/\D/', '', $args['account'] ?? '') ?: (string) ($kept['account']['id'] ?? '');
if ($account === '') {
  throw new \RuntimeException("No Instagram account kept yet for @$handle. Run palefire_instagram_pull.php -- handle=$handle apply=1 first, or pass account=<id>.");
}
// Never keep one account's posts under another's.
$username = strtolower((string) ($get($account, ['fields' => 'username'])['username'] ?? ''));
if ($username !== $handle) {
  throw new \RuntimeException("Account $account is @$username, not @$handle. Nothing kept.");
}

// Every post the API lists, by month.
$monthly = [];
$count = 0;
$older = [];
$types = ['CAROUSEL_ALBUM' => 'carousel', 'IMAGE' => 'image'];
$query = ['fields' => 'id,timestamp,like_count,comments_count,caption,permalink,media_type,media_product_type', 'limit' => 100];
$pages = 0;
do {
  $page = $get($account . '/media', $query);
  foreach ($page['data'] ?? [] as $media) {
    if (empty($media['timestamp'])) {
      continue;
    }
    $at = (new \DateTimeImmutable((string) $media['timestamp']))->setTimezone($tz);
    $month = $at->format('Y-m');
    $url = (string) ($media['permalink'] ?? '');
    if (str_starts_with($url, 'https://www.instagram.com/')) {
      $older[$month][] = [
        'id' => preg_replace('/\D/', '', (string) ($media['id'] ?? '')),
        'published' => $at->format('Y-m-d H:i'),
        'type' => $types[$media['media_type'] ?? ''] ?? (($media['media_product_type'] ?? '') === 'REELS' ? 'reel' : 'video'),
        'caption' => mb_substr(trim((string) ($media['caption'] ?? '')), 0, 160),
        'url' => $url,
        'likes' => max(0, (int) ($media['like_count'] ?? 0)),
        'comments' => max(0, (int) ($media['comments_count'] ?? 0)),
      ];
    }
    $monthly[$month]['posts'] = ($monthly[$month]['posts'] ?? 0) + 1;
    $monthly[$month]['likes'] = ($monthly[$month]['likes'] ?? 0) + max(0, (int) ($media['like_count'] ?? 0));
    $monthly[$month]['comments'] = ($monthly[$month]['comments'] ?? 0) + max(0, (int) ($media['comments_count'] ?? 0));
    $count++;
  }
  $after = (string) ($page['paging']['cursors']['after'] ?? '');
  $more = !empty($page['paging']['next']) && $after !== '';
  $query['after'] = $after;
} while ($more && ++$pages < 200);

if (!$monthly) {
  print "The API listed no posts. Nothing kept.\n";
  return;
}
ksort($monthly);
printf("%-8s %6s %8s %9s\n", 'Month', 'Posts', 'Likes', 'Comments');
foreach ($monthly as $month => $m) {
  printf("%-8s %6d %8d %9d\n", $month, $m['posts'], $m['likes'], $m['comments']);
}
// Each month's most liked, as the report will list them.
ksort($older);
print "\nMost liked post each month:\n";
foreach ($older as $month => $list) {
  usort($list, fn (array $a, array $b): int => [$b['likes'], $b['comments']] <=> [$a['likes'], $a['comments']]);
  $top = $list[0];
  printf("%-8s %5d  %s\n", $month, $top['likes'], mb_strimwidth(preg_replace('/\s+/', ' ', $top['caption']) ?: '(no caption)', 0, 70, '...'));
}
$listed = array_sum(array_map('count', $older));
print "\n$count posts in " . count($monthly) . ' months, ' . array_key_first($monthly) . ' to ' . array_key_last($monthly) . ".\n";

if (!$apply) {
  print "$listed posts with a link, kept one by one.\n";
  print "[dry run] Nothing kept. Run again with apply=1 to keep it.\n";
  return;
}
// Read again just before saving, so a nightly pull that ran meanwhile
// isn't undone.
$data = \Drupal::state()->get(InstagramStats::stateKey($handle));
$data = is_array($data) ? $data : [];
$data['monthly'] = $monthly;
$data['monthly_read'] = (new \DateTimeImmutable('now', $tz))->format('Y-m-d');
\Drupal::state()->set(InstagramStats::olderKey($handle), $older);
InstagramStats::save($data, $handle);
print "Kept @$handle: " . count($monthly) . " months and $listed posts.\n";

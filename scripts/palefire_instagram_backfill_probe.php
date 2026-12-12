<?php

/**
 * @file
 * Checks what the Instagram API still gives for posts the exports miss.
 *
 *   drush php:script scripts/palefire_instagram_backfill_probe.php
 *
 * Read only: it keeps nothing and changes nothing. It lists every post the
 * API returns, counts them by month (Pacific time, as the exports do) beside
 * the posts in scripts/data/instagram-history.json, then asks for the
 * counts of a few posts in each month the exports miss, and of a few posts
 * the exports do have, so the API's reach can be set beside the export's.
 *
 * The token is the nightly pull's ($settings['palefire_instagram_token']),
 * sent in a header and never printed.
 *
 * Optional arguments after "--":
 *   sample=2         posts to ask counts for in each month (0 to skip).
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
$sample = max(0, min(10, (int) ($args['sample'] ?? 2)));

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
    if (is_array($body) && isset($body['error'])) {
      $message .= ' (code ' . ($body['error']['code'] ?? '-') . ', subcode ' . ($body['error']['error_subcode'] ?? '-') . ')';
    }
    throw new \RuntimeException("$path: $message", is_array($body) ? (int) ($body['error']['code'] ?? 0) : 0);
  }
  return $body;
};

$kept = \Drupal::state()->get(InstagramStats::STATE);
$account = preg_replace('/\D/', '', $args['account'] ?? '') ?: (string) ($kept['account']['id'] ?? '');
if ($account === '') {
  foreach ($get('me/accounts', ['fields' => 'instagram_business_account{id}', 'limit' => 50])['data'] ?? [] as $page) {
    if (!empty($page['instagram_business_account']['id'])) {
      $account = (string) $page['instagram_business_account']['id'];
      break;
    }
  }
}
if ($account === '') {
  throw new \RuntimeException('No Instagram account found. Pass account=<id>.');
}
// The nightly pull never reads the account itself, so a refusal here is
// only noted.
try {
  $me = $get($account, ['fields' => 'username,media_count']);
  print "Account @{$me['username']}: Meta says {$me['media_count']} posts in all.\n";
}
catch (\RuntimeException $e) {
  print 'Account details refused: ' . $e->getMessage() . "\n";
}

// Every post the API lists, newest first.
$posts = [];
$query = ['fields' => 'id,timestamp,media_type,like_count,comments_count', 'limit' => 100];
$pages = 0;
do {
  try {
    $page = $get($account . '/media', $query);
  }
  catch (\RuntimeException $e) {
    if ($query['fields'] === 'id,timestamp,media_type') {
      throw $e;
    }
    // Fall back to fields the nightly pull reads every night.
    print 'Post list refused with like and comment counts: ' . $e->getMessage() . "\n";
    $query['fields'] = 'id,timestamp,media_type';
    $page = $get($account . '/media', $query);
  }
  foreach ($page['data'] ?? [] as $media) {
    $posts[] = $media + ['day' => (new \DateTimeImmutable((string) $media['timestamp']))->setTimezone($tz)->format('Y-m-d')];
  }
  $after = (string) ($page['paging']['cursors']['after'] ?? '');
  $more = !empty($page['paging']['next']) && $after !== '';
  $query['after'] = $after;
} while ($more && ++$pages < 200);
$oldest = $posts ? end($posts)['day'] : '';
print 'The API listed ' . count($posts) . " posts, the oldest on $oldest.\n\n";

// Posts by month: the API's against the exports'.
$file = dirname(__DIR__) . '/scripts/data/instagram-history.json';
$history = is_file($file) ? json_decode((string) file_get_contents($file), TRUE) : [];
$exported = [];
foreach ($history['posts'] ?? [] as $row) {
  $m = substr((string) $row[0], 0, 7);
  $exported[$m] = ($exported[$m] ?? 0) + 1;
}
$api = [];
$by_month = [];
foreach ($posts as $post) {
  $m = substr($post['day'], 0, 7);
  $api[$m] = ($api[$m] ?? 0) + 1;
  $by_month[$m][] = $post;
}
ksort($api);
printf("%-8s %5s %8s\n", 'Month', 'API', 'Exports');
foreach ($api as $m => $n) {
  if ($m > '2024-12') {
    break;
  }
  printf("%-8s %5d %8s%s\n", $m, $n, isset($exported[$m]) ? (string) $exported[$m] : '-', isset($exported[$m]) ? '' : '   <- no export');
}

if ($sample === 0) {
  return;
}

// Counts for a few posts a month, up to the nightly pull's start.
print "\nCounts the API gives for a few posts a month (reach, likes, comments, shares, saved; like_count and comments_count from the post itself):\n";
$counts = ['reach', 'likes', 'comments', 'shares', 'saved', 'views'];
$refusals = [];
foreach ($by_month as $m => $list) {
  if ($m > '2024-11' || $m < '2021-09') {
    continue;
  }
  foreach (array_slice($list, 0, $sample) as $post) {
    $values = [];
    try {
      foreach ($get($post['id'] . '/insights', ['metric' => implode(',', $counts)])['data'] ?? [] as $row) {
        $values[$row['name']] = $row['values'][0]['value'] ?? $row['total_value']['value'] ?? NULL;
      }
    }
    catch (\RuntimeException $e) {
      // One refused count refuses the call: ask one at a time.
    }
    foreach ($values ? [] : $counts as $metric) {
      try {
        $rows = $get($post['id'] . '/insights', ['metric' => $metric])['data'] ?? [];
        foreach ($rows as $row) {
          $values[$metric] = $row['values'][0]['value'] ?? $row['total_value']['value'] ?? NULL;
        }
      }
      catch (\RuntimeException $e) {
        $values[$metric] = 'refused';
        $why = preg_replace('/^\S+: /', '', $e->getMessage());
        $refusals[$why] = ($refusals[$why] ?? 0) + 1;
      }
    }
    $line = [];
    foreach ($values as $k => $v) {
      $line[] = "$k " . ($v ?? '-');
    }
    printf("%s %-14s %s | like_count %s, comments_count %s\n", $post['day'], $post['media_type'] ?? '', implode(', ', $line), $post['like_count'] ?? '-', $post['comments_count'] ?? '-');
  }
}

// The export's reach for the same days, to set beside the API's.
print "\nThe export's reach on those days, where there is an export:\n";
$reach = [];
foreach ($history['posts'] ?? [] as $row) {
  $reach[$row[0]][] = $row[1];
}
foreach ($by_month as $m => $list) {
  foreach (array_slice($list, 0, $sample) as $post) {
    if (isset($reach[$post['day']])) {
      print $post['day'] . ': ' . implode(', ', $reach[$post['day']]) . "\n";
    }
  }
}

if ($refusals) {
  print "\nWhat Meta said when it refused:\n";
  foreach ($refusals as $why => $n) {
    print "  ($n) $why\n";
  }
}

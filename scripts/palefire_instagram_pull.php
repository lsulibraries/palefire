<?php

/**
 * @file
 * Adds the newest Instagram figures (Drupal\palefire\InstagramStats).
 *
 *   drush php:script scripts/palefire_instagram_pull.php
 *   drush php:script scripts/palefire_instagram_pull.php -- apply=1
 *
 * Run nightly from the server's crontab with apply=1. Reads the last few
 * days of the account's figures and the recent posts' counts from the
 * Instagram API (Graph API, through the library's Facebook Page) and adds
 * them to what is kept, replacing days already kept, because Meta revises
 * its newest figures for a day or two. Meta keeps about two years of daily
 * figures and only 30 days of new followers, so the nightly run is what
 * keeps the history.
 *
 * The access token is a system user token from the library's Meta business
 * portfolio, kept only in the site's settings.php as
 * $settings['palefire_instagram_token']. It is sent in a header and never
 * printed.
 *
 * Without apply=1 it is a dry run: it prints each day it read beside the
 * figure already kept for that day, so the two can be compared, and keeps
 * nothing.
 *
 * Optional arguments after "--":
 *   apply=1          keep what was read.
 *   days=7           whole days to read, ending yesterday (1 to 30).
 *   from=, to=       a range of days instead (Y-m-d; at most 90 days).
 *   post_days=60     read the counts of posts from this many days back.
 *   account=<id>     the Instagram account's ID, if it can't be found.
 *   version=v24.0    the Graph API version.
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
$version = preg_match('/^v\d+\.\d+$/', $args['version'] ?? '') ? $args['version'] : 'v24.0';
$base = "https://graph.facebook.com/$version/";

// Meta's insight days run midnight to midnight Pacific time, and Business
// Suite's exports give post times in Pacific time too, so the pull does the
// same and a post keeps its day.
$meta_tz = new \DateTimeZone('America/Los_Angeles');
$local_tz = $meta_tz;

/**
 * One Graph API call: the decoded answer, or an exception with Meta's words.
 */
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

$kept = \Drupal::state()->get(InstagramStats::STATE);
$kept = is_array($kept) ? $kept : [];
$errors = [];

// The account: given, kept from an earlier run, or found through the Pages
// the token can see.
$account = ['id' => preg_replace('/\D/', '', $args['account'] ?? ''), 'username' => ''];
if ($account['id'] === '' && !empty($kept['account']['id'])) {
  $account = $kept['account'];
}
if ($account['id'] === '') {
  $pages = $get('me/accounts', ['fields' => 'name,instagram_business_account{id,username}', 'limit' => 50]);
  foreach ($pages['data'] ?? [] as $page) {
    if (!empty($page['instagram_business_account']['id'])) {
      $account = [
        'id' => (string) $page['instagram_business_account']['id'],
        'username' => (string) ($page['instagram_business_account']['username'] ?? ''),
      ];
      break;
    }
  }
  if ($account['id'] === '') {
    throw new \RuntimeException('No Instagram account found on the Pages this token can see. Pass account=<id>.');
  }
}
if ($account['username'] === '') {
  $me = $get($account['id'], ['fields' => 'username']);
  $account['username'] = (string) ($me['username'] ?? '');
}

// The days to read.
$yesterday = (new \DateTimeImmutable('today', $meta_tz))->modify('-1 day');
if (!empty($args['from'])) {
  $from = \DateTimeImmutable::createFromFormat('!Y-m-d', $args['from'], $meta_tz);
  $to = !empty($args['to']) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $args['to'], $meta_tz) : $yesterday;
  if (!$from || !$to || $from > $to || $to > $yesterday || $from->diff($to)->days > 89) {
    throw new \RuntimeException('from= and to= must be days in order, before today, at most 90 days apart.');
  }
}
else {
  $days = max(1, min(30, (int) ($args['days'] ?? 7)));
  $to = $yesterday;
  $from = $yesterday->modify('-' . ($days - 1) . ' days');
}

// Each day's totals, one call a day. Meta names the figures differently
// from the page; a figure Meta refuses is tried again on its own, so one
// retired name doesn't lose the rest. Link clicks are not read: the API's
// website_clicks counts several times what Business Suite does, so they
// come only from its exports (palefire_instagram_import.php).
$names = [
  'reach' => 'reach',
  'views' => 'views',
  'total_interactions' => 'interactions',
  'profile_views' => 'visits',
];
$incoming = ['daily' => [], 'posts' => []];
$refused = [];
for ($day = $from; $day <= $to; $day = $day->modify('+1 day')) {
  $ymd = $day->format('Y-m-d');
  $query = [
    'period' => 'day',
    'metric_type' => 'total_value',
    'since' => $day->getTimestamp(),
    // Meta counts the whole day "until" falls in, so end a second before
    // midnight or the total covers two days.
    'until' => $day->modify('+1 day')->getTimestamp() - 1,
  ];
  $asked = array_diff(array_keys($names), $refused);
  $rows = [];
  try {
    $rows = $get($account['id'] . '/insights', $query + ['metric' => implode(',', $asked)])['data'] ?? [];
  }
  catch (\RuntimeException $e) {
    foreach ($asked as $metric) {
      try {
        $rows = array_merge($rows, $get($account['id'] . '/insights', $query + ['metric' => $metric])['data'] ?? []);
      }
      catch (\RuntimeException $e) {
        $refused[] = $metric;
        $errors[] = $e->getMessage();
      }
    }
  }
  foreach ($rows as $row) {
    $key = $names[$row['name'] ?? ''] ?? NULL;
    if ($key !== NULL && isset($row['total_value']['value'])) {
      $incoming['daily'][$key][$ymd] = (int) $row['total_value']['value'];
    }
  }
}

// New followers by day: a running series Meta keeps for 30 days only.
if ($from->diff($yesterday)->days < 30) {
  try {
    $series = $get($account['id'] . '/insights', [
      'metric' => 'follower_count',
      'period' => 'day',
      'since' => $from->getTimestamp(),
      'until' => $to->modify('+2 days')->getTimestamp(),
    ]);
    foreach ($series['data'][0]['values'] ?? [] as $value) {
      // end_time is the start of the day the count is for.
      $end = new \DateTimeImmutable((string) $value['end_time']);
      $ymd = $end->setTimezone($meta_tz)->format('Y-m-d');
      if ($ymd >= $from->format('Y-m-d') && $ymd <= $to->format('Y-m-d')) {
        $incoming['daily']['follows'][$ymd] = (int) ($value['value'] ?? 0);
      }
    }
  }
  catch (\RuntimeException $e) {
    $errors[] = $e->getMessage();
  }
}

// Recent posts and each one's lifetime counts.
$post_days = max(1, min(400, (int) ($args['post_days'] ?? 60)));
$oldest = (new \DateTimeImmutable('now', $local_tz))->modify("-$post_days days");
$types = ['CAROUSEL_ALBUM' => 'carousel', 'VIDEO' => 'reel', 'IMAGE' => 'image'];
$counts = ['views', 'reach', 'likes', 'comments', 'shares', 'saved', 'follows'];
$query = ['fields' => 'id,timestamp,media_type,caption,permalink', 'limit' => 50];
$path = $account['id'] . '/media';
$pages = 0;
while ($path !== '' && $pages++ < 20) {
  $page = $get($path, $query);
  foreach ($page['data'] ?? [] as $media) {
    $published = (new \DateTimeImmutable((string) $media['timestamp']))->setTimezone($local_tz);
    if ($published < $oldest) {
      $path = '';
      break;
    }
    $values = [];
    try {
      $rows = $get($media['id'] . '/insights', ['metric' => implode(',', $counts)])['data'] ?? [];
    }
    catch (\RuntimeException $e) {
      // Some counts don't exist for every kind of post: ask one at a time.
      $rows = [];
      foreach ($counts as $metric) {
        try {
          $rows = array_merge($rows, $get($media['id'] . '/insights', ['metric' => $metric])['data'] ?? []);
        }
        catch (\RuntimeException $e) {
          // This kind of post has no such count.
        }
      }
    }
    foreach ($rows as $row) {
      $values[$row['name'] ?? ''] = (int) ($row['values'][0]['value'] ?? $row['total_value']['value'] ?? 0);
    }
    $incoming['posts'][] = [
      'id' => (string) $media['id'],
      'published' => $published->format('Y-m-d H:i'),
      'type' => $types[$media['media_type'] ?? ''] ?? 'image',
      'caption' => (string) ($media['caption'] ?? ''),
      'url' => (string) ($media['permalink'] ?? ''),
      'views' => $values['views'] ?? 0,
      'reach' => $values['reach'] ?? 0,
      'likes' => $values['likes'] ?? 0,
      'comments' => $values['comments'] ?? 0,
      'shares' => $values['shares'] ?? 0,
      'saves' => $values['saved'] ?? 0,
      'follows' => $values['follows'] ?? 0,
    ];
  }
  if ($path !== '') {
    $next = (string) ($page['paging']['next'] ?? '');
    $after = (string) ($page['paging']['cursors']['after'] ?? '');
    $path = ($next !== '' && $after !== '') ? $account['id'] . '/media' : '';
    $query['after'] = $after;
  }
}

// What was read, beside what is kept.
$lines = [sprintf('Account @%s (%s). Days %s to %s, Pacific time.', $account['username'], $account['id'], $from->format('Y-m-d'), $to->format('Y-m-d'))];
$lines[] = '';
$header = sprintf('%-10s', 'Day');
foreach (InstagramStats::METRICS as $key => [$label]) {
  $header .= sprintf(' %20s', $label);
}
$lines[] = $header . '   (read / kept now)';
for ($day = $from; $day <= $to; $day = $day->modify('+1 day')) {
  $ymd = $day->format('Y-m-d');
  $line = $ymd;
  foreach (array_keys(InstagramStats::METRICS) as $key) {
    $read = $incoming['daily'][$key][$ymd] ?? '-';
    $now = $kept['daily'][$key][$ymd] ?? '-';
    $line .= sprintf(' %20s', "$read / $now");
  }
  $lines[] = $line;
}
$lines[] = '';
$lines[] = sprintf('%d posts since %s:', count($incoming['posts']), $oldest->format('Y-m-d'));
foreach (array_slice($incoming['posts'], 0, 8) as $post) {
  $was = $kept['posts'][$post['id']] ?? NULL;
  $lines[] = sprintf('  %s %-8s %7d views %6d reach %4d likes%s  %s',
    $post['published'], $post['type'], $post['views'], $post['reach'], $post['likes'],
    $was ? sprintf(' (kept: %s, %d views)', $was['published'], $was['views']) : '',
    mb_substr(preg_replace('/\s+/', ' ', $post['caption']), 0, 40));
}
foreach (array_unique($errors) as $error) {
  $lines[] = "Not read: $error";
}
$summary = implode("\n", $lines);

if (!$apply) {
  print "[dry run] Nothing kept.\n$summary\nRun again with apply=1 to keep it.\n";
  return;
}
$data = InstagramStats::merge($kept, $incoming, TRUE);
$data['account'] = $account;
$data['source'] = 'Meta Business Suite exports and the Instagram API';
InstagramStats::save($data);
print "Instagram figures updated: {$data['changed']['days']} days and {$data['changed']['posts']} posts added or replaced.\n$summary\n";

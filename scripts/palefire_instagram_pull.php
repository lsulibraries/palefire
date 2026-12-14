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
 * Each account is read on its own and kept under its own State
 * (InstagramStats::stateKey()): the library's by default, another of
 * InstagramStats::ACCOUNTS with handle=, each from its own cron line. The
 * token reaches an account only through a Facebook Page linked to it that
 * the system user has been given; the run stops, keeping nothing, if the
 * account it finds is not the handle asked for.
 *
 *   drush php:script scripts/palefire_instagram_pull.php -- handle=lsuspecialcollections
 *
 * Optional arguments after "--":
 *   apply=1          keep what was read.
 *   handle=lsulibraries  the account (InstagramStats::ACCOUNTS).
 *   days=7           whole days to read, ending yesterday (1 to 30).
 *   from=, to=       a range of days instead (Y-m-d; at most 90 days).
 *   post_days=60     read the counts of posts from this many days back.
 *   account=<id>     the Instagram account's ID, if it can't be found.
 *   version=v27.0    the Graph API version.
 *   thumbs=60        post pictures to fetch at most (0 to skip).
 *   retry=1          try again the post pictures skipped for now.
 *
 * Post pictures: the report shows a small square picture beside each of a
 * period's most viewed posts when InstagramStats::thumbUri() names a file
 * that exists. Each run saves the missing ones, recent posts first, then
 * older posts already kept, newest first, up to thumbs=. Meta's picture
 * links are signed and expire, so only the 160 by 160 JPEG is kept, never
 * the link. A carousel shows its first slide, or that slide's cover when
 * it is a video (the album's own media_url is then the video file). A post
 * Meta can no longer show is skipped for 30 days (retry=1 tries them now). A rate
 * limit from Meta stops the step and leaves the rest for the next night.
 */

declare(strict_types=1);

use Drupal\Core\Cache\Cache;
use Drupal\Core\File\FileSystemInterface;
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

// Meta's insight days run midnight to midnight Pacific time, and Business
// Suite's exports give post times in Pacific time too, so the pull does the
// same and a post keeps its day.
$meta_tz = new \DateTimeZone('America/Los_Angeles');
$local_tz = $meta_tz;

/**
 * One Graph API call: the decoded answer, or an exception with Meta's words
 * and Meta's error code as the exception's code.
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
    throw new \RuntimeException("$path: $message", is_array($body) ? (int) ($body['error']['code'] ?? 0) : 0);
  }
  return $body;
};

$handle = InstagramStats::handle($args['handle'] ?? '');
if ($handle === '') {
  throw new \RuntimeException('handle= must be one of: ' . implode(', ', InstagramStats::ACCOUNTS) . '.');
}
$state_key = InstagramStats::stateKey($handle);
$kept = \Drupal::state()->get($state_key);
$kept = is_array($kept) ? $kept : [];
$errors = [];

// The account: given, kept from an earlier run, or the one with this
// handle on the Pages the token can see.
$account = ['id' => preg_replace('/\D/', '', $args['account'] ?? ''), 'username' => ''];
if ($account['id'] === '' && !empty($kept['account']['id'])) {
  $account = $kept['account'];
}
if ($account['id'] === '') {
  $pages = $get('me/accounts', ['fields' => 'name,instagram_business_account{id,username}', 'limit' => 50]);
  foreach ($pages['data'] ?? [] as $page) {
    if (!empty($page['instagram_business_account']['id']) && strtolower((string) ($page['instagram_business_account']['username'] ?? '')) === $handle) {
      $account = [
        'id' => (string) $page['instagram_business_account']['id'],
        'username' => (string) ($page['instagram_business_account']['username'] ?? ''),
      ];
      break;
    }
  }
  if ($account['id'] === '') {
    throw new \RuntimeException("No Page this token can see is linked to @$handle. Give the system user the account’s Page, or pass account=<id>.");
  }
}
if ($account['username'] === '') {
  $me = $get($account['id'], ['fields' => 'username']);
  $account['username'] = (string) ($me['username'] ?? '');
}
// Never keep one account's figures under another's.
if (strtolower($account['username']) !== $handle) {
  throw new \RuntimeException("Account {$account['id']} is @{$account['username']}, not @$handle. Nothing kept.");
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
$query = ['fields' => 'id,timestamp,media_type,caption,permalink,media_url,thumbnail_url,children{media_type,media_url,thumbnail_url}', 'limit' => 50];
// A post's picture link: a video's cover, a photo, or a carousel's first
// slide (its cover when that slide is a video).
$picture = function (array $media) use (&$picture): string {
  if (($media['media_type'] ?? '') === 'CAROUSEL_ALBUM' && !empty($media['children']['data'][0])) {
    return $picture($media['children']['data'][0]);
  }
  return (string) ((($media['media_type'] ?? '') === 'VIDEO' ? ($media['thumbnail_url'] ?? '') : ($media['media_url'] ?? '')) ?: '');
};
// Picture links for this run's posts, by ID.
$pictures = [];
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
    $pictures[(string) $media['id']] = $picture($media);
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

// Post pictures still to save: this run's posts, then older kept posts,
// newest first, leaving out any skipped in the last 30 days.
$thumb_uri = fn (string $id): string => method_exists(InstagramStats::class, 'thumbUri')
  ? InstagramStats::thumbUri($id)
  : 'public://instagram/' . preg_replace('/\D/', '', $id) . '.jpg';
$thumb_limit = max(0, min(500, (int) ($args['thumbs'] ?? 60)));
$skip_key = 'palefire.instagram_thumb_skip';
$skipped = \Drupal::state()->get($skip_key, []);
$skipped = is_array($skipped) && ($args['retry'] ?? '') !== '1' ? array_filter($skipped, fn ($time): bool => (int) $time > time() - 30 * 86400) : [];
$known = $kept['posts'] ?? [];
uasort($known, fn (array $a, array $b): int => strcmp((string) ($b['published'] ?? ''), (string) ($a['published'] ?? '')));
$missing = [];
foreach (array_merge(array_column($incoming['posts'], 'id'), array_map('strval', array_keys($known))) as $id) {
  $id = (string) $id;
  if ($id !== '' && !isset($missing[$id]) && !isset($skipped[$id]) && !file_exists($thumb_uri($id))) {
    $missing[$id] = TRUE;
  }
}
$missing = array_map('strval', array_keys($missing));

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
$lines[] = '';
$lines[] = sprintf('Post pictures: %d missing, %d to fetch this run (thumbs=%d), %d skipped for now.', count($missing), min(count($missing), $thumb_limit), $thumb_limit, count($skipped));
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
InstagramStats::save($data, $handle);
print "Instagram figures updated: {$data['changed']['days']} days and {$data['changed']['posts']} posts added or replaced.\n$summary\n";

// Post pictures: a 160 by 160 JPEG for each, cropped from the middle.
if (!$thumb_limit || !$missing) {
  return;
}
$fs = \Drupal::service('file_system');
$dir = dirname($thumb_uri('0'));
if (!$fs->prepareDirectory($dir, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS)) {
  print "Post pictures: can’t write to $dir.\n";
  return;
}
$saved = 0;
$failed = 0;
$stopped = '';
foreach (array_slice($missing, 0, $thumb_limit) as $id) {
  $tmp = '';
  try {
    $url = $pictures[$id] ?? NULL;
    if ($url === NULL) {
      $url = $picture($get($id, ['fields' => 'media_type,media_url,thumbnail_url,children{media_type,media_url,thumbnail_url}']));
    }
    if ($url === '') {
      throw new \RuntimeException("$id: Meta gives no picture");
    }
    // Meta's picture host needs no token, so none is sent.
    $tmp = (string) $fs->tempnam('temporary://', 'igthumb');
    \Drupal::httpClient()->get($url, ['sink' => $fs->realpath($tmp), 'timeout' => 30]);
    $image = \Drupal::service('image.factory')->get($tmp);
    if (!$image->isValid() || !$image->scaleAndCrop(160, 160) || !$image->convert('jpg') || !$image->save($thumb_uri($id))) {
      throw new \RuntimeException("$id: the picture could not be read or saved");
    }
    $saved++;
  }
  catch (\RuntimeException $e) {
    if (in_array($e->getCode(), [4, 17, 32, 613], TRUE)) {
      $stopped = $e->getMessage();
      break;
    }
    $skipped[$id] = time();
    $failed++;
  }
  finally {
    if ($tmp !== '' && ($real = $fs->realpath($tmp)) && is_file($real)) {
      unlink($real);
    }
  }
}
\Drupal::state()->set($skip_key, $skipped);
if ($saved) {
  Cache::invalidateTags([InstagramStats::CACHE_TAG]);
}
printf("Post pictures: %d saved, %d skipped for 30 days, %d still missing.%s\n", $saved, $failed, count($missing) - $saved - $failed, $stopped !== '' ? " Stopped at Meta’s rate limit: $stopped" : '');

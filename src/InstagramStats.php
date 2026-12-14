<?php

declare(strict_types=1);

namespace Drupal\palefire;

use Drupal\Core\Cache\Cache;

/**
 * The library's Instagram figures, by month, quarter and year.
 *
 * Daily account figures (views, reach, interactions, link clicks, profile
 * visits, follows) and each post's lifetime counts are kept in Drupal's
 * State. scripts/palefire_instagram_import.php loads the history Meta
 * Business Suite exports (scripts/data/instagram-seed.json, built by
 * build/instagram-seed.js); a nightly pull can add new days with merge().
 *
 * A guide text paragraph that is only "[instagram]"
 * (palefire_preprocess_paragraph__guide_text()) draws the report
 * (includes/instagram-report.html.twig, js/instagram-report.js): a bar for
 * each period of one figure, a table of every figure sortable by any column,
 * and the period's most viewed posts. Visitors' browsers never call Meta.
 *
 * Meta keeps about two years and started each figure on a different day, so
 * a figure has no value before its first day, and a period it only partly
 * covers is marked as partial.
 */
final class InstagramStats {

  public const STATE = 'palefire.instagram_stats';

  public const CACHE_TAG = 'palefire_instagram_stats';

  /**
   * Where palefire_instagram_post_counts.php keeps every post the API lists,
   * by month (Y-m): id, published (Y-m-d H:i, Pacific), type, caption, url,
   * likes and comments. Kept apart from STATE, which the nightly pull reads
   * and writes, so that stays small. The report lists a month's most liked
   * from it where the pull has no posts.
   */
  public const OLDER = 'palefire.instagram_older_posts';

  /**
   * A text block's "[instagram]" paragraph: the report follows the block.
   * "[instagram:<handle>]" draws another of ACCOUNTS (its handle in
   * group 1); the plain marker is HANDLE's.
   */
  public const MARKER = '#<p>\s*\[instagram(?::([a-z0-9._]+))?\]\s*</p>#i';

  /**
   * A text block's "[instagram-insights]" paragraph: the
   * multiples and the comparisons follow the block (insights()). Takes
   * ":<handle>" like MARKER.
   */
  public const INSIGHTS_MARKER = '#<p>\s*\[instagram-insights(?::([a-z0-9._]+))?\]\s*</p>#i';

  /**
   * A text block's "[instagram-reach]" paragraph: the long-term reach
   * section follows the block (reach()). Takes ":<handle>" like MARKER.
   */
  public const REACH_MARKER = '#<p>\s*\[instagram-reach(?::([a-z0-9._]+))?\]\s*</p>#i';

  /**
   * The library's own account: its figures keep the plain STATE and OLDER
   * keys and the team's exports (HISTORY).
   */
  public const HANDLE = 'lsulibraries';

  /**
   * Every account the site keeps figures for, by Instagram handle. Each is
   * read by the nightly pull with handle=<handle> and kept under its own
   * State (stateKey()), so two accounts' figures never mix. The same token
   * reads them all, once its system user is given the account's Page.
   */
  public const ACCOUNTS = ['lsulibraries', 'lsuspecialcollections'];

  /**
   * The posts before the nightly pull, from the team's exports.
   */
  private const HISTORY = 'scripts/data/instagram-history.json';

  /**
   * An event in the same block: a list item holding a <time> with its day,
   * as "<li><time datetime="2026-09-15">Sep 15, 2026</time>: Committee
   * formed</li>".
   */
  private const EVENT = '#<li[^>]*>((?:(?!</li>).)*?<time[^>]*datetime="(\d{4}-\d{2}-\d{2})"[^>]*>.*?</time>(?:(?!</li>).)*)</li>#is';

  /**
   * HANDLE's profile; profile() gives any account's.
   */
  public const PROFILE = 'https://www.instagram.com/lsulibraries/';

  /**
   * The figures, in their order on the page, as key => [label, what it is].
   */
  public const METRICS = [
    'reach' => ['Reach', 'Accounts that saw a post, story or reel, added up day by day, so someone who saw posts on three days counts three times.'],
    'views' => ['Views', 'Times posts, stories and reels were played or shown, counting repeat views.'],
    'interactions' => ['Interactions', 'Likes, comments, shares, saves and replies.'],
    'visits' => ['Profile visits', 'Times someone opened the library’s profile.'],
    'link_clicks' => ['Link clicks', 'Taps on the link in the profile.'],
    'follows' => ['Follows', 'New followers.'],
  ];

  /**
   * Figures still read and kept but left off the page, to make room for
   * likes, shares and saves. Link clicks come only from Business Suite's
   * exports, a few times a year, so they were mostly partial. Listed here
   * they stay in State, ready to show again.
   */
  public const HIDDEN = ['visits', 'link_clicks'];

  /**
   * The shown figures' order on the page: the posts made first, as the
   * others come from them; a post figure after the interactions it is part
   * of, follows last.
   */
  private const ORDER = ['posts', 'reach', 'views', 'interactions', 'likes', 'comments', 'shares', 'saves', 'follows'];

  /**
   * Figures added up from the posts kept, as key => [label, what it is],
   * each under the month its post went out, for the post's whole life so
   * far. Stories have none. Shown like the account's figures, in ORDER.
   * Posts counts the posts themselves (postValue()).
   */
  public const POST_METRICS = [
    'posts' => ['Posts', 'Photos, carousels and reels that went out in the period. Stories are not counted.'],
    'likes' => ['Likes', 'Likes on the posts that went out in the period, over each post’s life so far.'],
    'comments' => ['Comments', 'Comments on the posts that went out in the period, over each post’s life so far.'],
    'shares' => ['Shares', 'Shares of the posts that went out in the period, over each post’s life so far.'],
    'saves' => ['Saves', 'Saves of the posts that went out in the period, over each post’s life so far.'],
  ];

  /**
   * The figure the chart opens on: the one kept longest.
   */
  public const DEFAULT_METRIC = 'reach';

  /**
   * Posts kept for each month, most viewed first.
   */
  public const TOP_POSTS = 5;

  /**
   * Where the nightly pull keeps each post's thumbnail: a 160 x 160 JPEG
   * named for the post (thumbUri()). Meta's own image links expire, so the
   * report only ever shows these copies, and a post without one shows none.
   */
  public const THUMBS = 'public://instagram';

  private const TYPES = ['reel' => 'Reel', 'carousel' => 'Carousel', 'image' => 'Photo', 'video' => 'Video'];

  /**
   * One of ACCOUNTS, lowercased: HANDLE when none is given, '' when the
   * one given is not kept.
   */
  public static function handle(?string $given): string {
    $given = strtolower(ltrim(trim((string) $given), '@'));
    if ($given === '') {
      return self::HANDLE;
    }
    return in_array($given, self::ACCOUNTS, TRUE) ? $given : '';
  }

  /**
   * Where an account's figures are kept: STATE for HANDLE, else
   * STATE.<handle>.
   */
  public static function stateKey(string $handle = self::HANDLE): string {
    return $handle === self::HANDLE ? self::STATE : self::STATE . '.' . $handle;
  }

  /**
   * Where an account's older posts are kept (OLDER, as stateKey()).
   */
  public static function olderKey(string $handle = self::HANDLE): string {
    return $handle === self::HANDLE ? self::OLDER : self::OLDER . '.' . $handle;
  }

  /**
   * An account's Instagram profile.
   */
  public static function profile(string $handle = self::HANDLE): string {
    return 'https://www.instagram.com/' . rawurlencode($handle) . '/';
  }

  /**
   * Adds days and posts to what is kept.
   *
   * @param array $data
   *   What is kept now (State), or [].
   * @param array $incoming
   *   daily (metric => [Y-m-d => count]) and posts (each with id, published
   *   "Y-m-d H:i", type, caption, url and its counts).
   * @param bool $overwrite
   *   TRUE to replace days and posts already kept (a pull's newer figures);
   *   FALSE to only fill in what is missing (loading history).
   *
   * @return array
   *   The data to keep, with counts of days and posts added or replaced.
   */
  public static function merge(array $data, array $incoming, bool $overwrite = FALSE): array {
    $data += ['daily' => [], 'posts' => []];
    $added = 0;
    $posts = 0;
    foreach (array_keys(self::METRICS) as $key) {
      $data['daily'][$key] ??= [];
      foreach ($incoming['daily'][$key] ?? [] as $day => $count) {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $day) || !is_numeric($count)) {
          continue;
        }
        if ($overwrite || !isset($data['daily'][$key][$day])) {
          $data['daily'][$key][$day] = max(0, (int) $count);
          $added++;
        }
      }
      ksort($data['daily'][$key]);
    }
    foreach ($incoming['posts'] ?? [] as $post) {
      $clean = is_array($post) ? self::post($post) : NULL;
      if ($clean && ($overwrite || !isset($data['posts'][$clean['id']]))) {
        $data['posts'][$clean['id']] = $clean;
        $posts++;
      }
    }
    $data['changed'] = ['days' => $added, 'posts' => $posts];
    return $data;
  }

  /**
   * Keeps an account's figures (HANDLE's by default) and redraws the report.
   */
  public static function save(array $data, string $handle = self::HANDLE): void {
    unset($data['changed']);
    $data['updated'] = \Drupal::time()->getRequestTime();
    \Drupal::state()->set(self::stateKey($handle), $data);
    Cache::invalidateTags([self::CACHE_TAG]);
  }

  /**
   * Everything the template and its script need, or NULL with no figures.
   *
   * @param array|null $data
   *   What is kept (State), or NULL to read it.
   * @param array|null $history
   *   The team's exports before the nightly pull (history()), or NULL to
   *   read them; [] for none. Only HANDLE has them.
   * @param string $handle
   *   The account (handle()); '' is HANDLE, one not in ACCOUNTS has none.
   *
   * @return array|null
   *   metrics (key, label, help, since: its first day in words), grains
   *   (month, quarter, year: each a list of periods, oldest first, with key,
   *   label, short, group (the year, for the chart's labels), group_start,
   *   values and partial by metric, and its month keys), posts (by month
   *   key, the most viewed first), selected (the last whole month), the
   *   chart's first figure, last (the newest day kept, in words), exported
   *   (the pull's first post's day when earlier months come from the
   *   exports, else ''), recent (that day's month, or ''), record
   *   (where each figure starts), updated, source, profile and handle.
   */
  public static function view(?array $data = NULL, ?array $history = NULL, string $handle = self::HANDLE): ?array {
    $handle = self::handle($handle);
    if ($handle === '') {
      return NULL;
    }
    $data ??= \Drupal::state()->get(self::stateKey($handle));
    if (!is_array($data) || empty($data['daily'])) {
      return NULL;
    }
    $first = [];
    $last = [];
    $sums = [];
    foreach (array_diff(array_keys(self::METRICS), self::HIDDEN) as $key) {
      $days = $data['daily'][$key] ?? [];
      if (!$days) {
        continue;
      }
      ksort($days);
      $first[$key] = (string) array_key_first($days);
      $last[$key] = (string) array_key_last($days);
      foreach ($days as $day => $count) {
        $month = substr((string) $day, 0, 7);
        $sums[$key][$month] = ($sums[$key][$month] ?? 0) + (int) $count;
      }
    }
    if (!$first) {
      return NULL;
    }
    $start = min($first);
    $end = max($last);

    // The post figures, under the month each post went out: kept from the
    // first post's day, so the months before it show none.
    $posted = '';
    foreach ($data['posts'] ?? [] as $post) {
      $day = substr((string) ($post['published'] ?? ''), 0, 10);
      if ($day < $start || $day > $end) {
        continue;
      }
      $posted = $posted === '' ? $day : min($posted, $day);
      foreach (array_keys(self::POST_METRICS) as $key) {
        $sums[$key][substr($day, 0, 7)] = ($sums[$key][substr($day, 0, 7)] ?? 0) + self::postValue($post, $key);
      }
    }
    if ($posted !== '') {
      foreach (array_keys(self::POST_METRICS) as $key) {
        $first[$key] = $posted;
        $last[$key] = $end;
      }
    }

    // Before the pull's first post, the team's monthly exports: each row a
    // post's day, reach, likes, shares, saves and comments (NULL where the
    // export left it blank). A month counts for a post figure only when
    // every post in it has that figure, so a part-blank month never reads
    // low; a month with no export has none, and the chart steps over it.
    $kept = [];
    if ($posted !== '') {
      $history ??= self::history($handle);
      $columns = ['posts' => NULL, 'likes' => 2, 'shares' => 3, 'saves' => 4, 'comments' => 5];
      $old = [];
      foreach ($history['posts'] ?? [] as $row) {
        if (!is_array($row) || !isset($row[0]) || (string) $row[0] >= $posted) {
          continue;
        }
        $month = substr((string) $row[0], 0, 7);
        foreach ($columns as $key => $at) {
          $value = $at === NULL ? 1 : ($row[$at] ?? NULL);
          $old[$key][$month]['sum'] = ($old[$key][$month]['sum'] ?? 0) + (int) $value;
          $old[$key][$month]['whole'] = ($old[$key][$month]['whole'] ?? TRUE) && $value !== NULL;
        }
      }
      foreach ($old as $key => $by_month) {
        foreach ($by_month as $month => $m) {
          if ($m['whole']) {
            $sums[$key][$month] = ($sums[$key][$month] ?? 0) + $m['sum'];
            $kept[$key][$month] = TRUE;
            $start = min($start, $month . '-01');
          }
        }
      }

      // Then, for the months the exports don't cover whole, the posts made
      // and their likes and comments as the API lists them now
      // (scripts/palefire_instagram_post_counts.php), back to the first
      // post. Reach and the rest Meta no longer keeps for old posts. The
      // list is every post kept, so a month it skips had none: zero, not a
      // break (July 2019).
      $monthly = array_filter($data['monthly'] ?? [], fn ($m, $month): bool => is_array($m) && preg_match('/^\d{4}-\d{2}$/', (string) $month) === 1, ARRAY_FILTER_USE_BOTH);
      // A figure counts only once the script has read it (comments came
      // later than posts and likes).
      $read = array_filter(['posts', 'likes', 'comments'], fn (string $key): bool => (bool) array_filter($monthly, fn (array $m): bool => isset($m[$key])));
      if ($monthly && $read) {
        $cursor = new \DateTimeImmutable(min(array_keys($monthly)) . '-01');
        while ($cursor->format('Y-m') < substr($posted, 0, 7)) {
          $month = $cursor->format('Y-m');
          foreach ($read as $key) {
            if (!isset($kept[$key][$month])) {
              $sums[$key][$month] = (int) ($monthly[$month][$key] ?? 0);
              $kept[$key][$month] = TRUE;
              $start = min($start, $month . '-01');
            }
          }
          $cursor = $cursor->modify('+1 month');
        }
      }
    }

    // Where the account's daily views are not on record (before August 22,
    // 2025), the table shows the views of the month's posts instead, over
    // each post's life so far, marked apart (from_posts). Only whole months:
    // after the month of the first post kept, before the month views start.
    $post_views = [];
    if ($posted !== '' && isset($first['views'])) {
      foreach ($data['posts'] ?? [] as $post) {
        $month = substr((string) ($post['published'] ?? ''), 0, 7);
        if ($month > substr($posted, 0, 7) && $month < substr($first['views'], 0, 7)) {
          $post_views[$month] = ($post_views[$month] ?? 0) + (int) ($post['views'] ?? 0);
        }
      }
    }

    // Months, oldest first. A metric is partial in a month it starts or
    // stops inside; NULL in a month it has no days in.
    $months = [];
    $cursor = new \DateTimeImmutable(substr($start, 0, 7) . '-01');
    $stop = substr($end, 0, 7);
    while ($cursor->format('Y-m') <= $stop) {
      $key = $cursor->format('Y-m');
      $month_first = $cursor->format('Y-m-d');
      $month_last = $cursor->format('Y-m-t');
      $values = [];
      $partial = [];
      foreach (self::keys() as $metric) {
        // A month from the exports is whole up to the pull's first post.
        $exported = isset($kept[$metric][$key]);
        $pulled = isset($first[$metric]) && $first[$metric] <= $month_last && $last[$metric] >= $month_first;
        $covered = $exported || $pulled;
        $values[$metric] = $covered ? ($sums[$metric][$key] ?? 0) : NULL;
        $partial[$metric] = $pulled && (($first[$metric] > $month_first && !$exported) || $last[$metric] < $month_last);
      }
      $months[] = [
        'key' => $key,
        'label' => $cursor->format('M Y'),
        'short' => $cursor->format('M'),
        'group' => $cursor->format('Y'),
        'values' => $values,
        'partial' => $partial,
        'from_posts' => $values['views'] === NULL && !empty($post_views[$key]) ? ['views' => $post_views[$key]] : [],
        'months' => [$key],
      ];
      $cursor = $cursor->modify('+1 month');
    }

    $grains = [
      'month' => $months,
      'quarter' => self::group($months, fn (array $m): string => substr($m['key'], 0, 4) . '-Q' . (int) ceil((int) substr($m['key'], 5, 2) / 3), 3),
      'year' => self::group($months, fn (array $m): string => substr($m['key'], 0, 4), 12),
    ];
    foreach ($grains as $grain => &$periods) {
      $group = '';
      foreach ($periods as &$period) {
        if ($grain === 'quarter') {
          [$year, $q] = explode('-', $period['key']);
          $period['label'] = "$q $year";
          $period['short'] = $q;
          $period['group'] = $year;
        }
        elseif ($grain === 'year') {
          $period['label'] = $period['key'];
          $period['short'] = $period['key'];
          $period['group'] = '';
        }
        $period['group_start'] = $period['group'] !== $group;
        $group = $period['group'];
      }
      unset($period);
    }
    unset($periods);

    // The last month every figure covers whole: the one the page opens on.
    $selected = $months[count($months) - 1]['key'];
    foreach (array_reverse($months) as $month) {
      if (!in_array(TRUE, $month['partial'], TRUE)) {
        $selected = $month['key'];
        break;
      }
    }

    $metrics = self::metricList($first);

    // Where each figure's record starts: a post figure at its first month
    // with a value (its "Kept from" too), an account-wide one at its first
    // day. Figures that start together are named together, oldest first.
    $record = [];
    foreach ($metrics as &$metric) {
      $key = $metric['key'];
      $sort = $first[$key] ?? '';
      if ($metric['post']) {
        foreach ($months as $month) {
          if ($month['values'][$key] !== NULL) {
            $sort = $month['key'] . '-01';
            $metric['since'] = $month['label'];
            break;
          }
        }
      }
      if ($sort !== '' && $metric['since'] !== '') {
        $record[$sort . '|' . $metric['since']]['since'] = $metric['since'];
        $record[$sort . '|' . $metric['since']]['names'][] = $metric['label'];
      }
    }
    unset($metric);
    ksort($record);
    foreach ($record as &$at) {
      $names = array_map('strtolower', $at['names']);
      $names[0] = $at['names'][0];
      $last = array_pop($names);
      $at['figures'] = $names ? implode(', ', $names) . ' ' . t('and') . ' ' . $last : $last;
      unset($at['names']);
    }
    unset($at);

    // Each month's top posts: the pull's, most viewed; before them, the
    // API list's, most liked (liked: TRUE), as older posts have no views.
    $listed = self::topPosts($data['posts'] ?? []);
    $older = \Drupal::state()->get(self::olderKey($handle));
    $older = is_array($older) ? $older : [];
    foreach ($older as $month => $list) {
      if (isset($listed[$month]) || !is_array($list) || !preg_match('/^\d{4}-\d{2}$/', (string) $month)) {
        continue;
      }
      $list = array_filter($list, fn ($p): bool => is_array($p) && isset($p['published'], $p['url']) && str_starts_with((string) $p['url'], 'https://www.instagram.com/'));
      usort($list, fn (array $a, array $b): int => [(int) ($b['likes'] ?? 0), (int) ($b['comments'] ?? 0)] <=> [(int) ($a['likes'] ?? 0), (int) ($a['comments'] ?? 0)]);
      foreach (array_slice($list, 0, self::TOP_POSTS) as $post) {
        $caption = mb_substr(trim((string) ($post['caption'] ?? '')), 0, 160);
        $listed[$month][] = [
          'date' => self::day(substr((string) $post['published'], 0, 10)),
          'sort' => (string) $post['published'],
          'type' => self::TYPES[$post['type'] ?? ''] ?? 'Post',
          'caption' => $caption !== '' ? $caption : (string) t('No caption'),
          'url' => (string) $post['url'],
          'thumb' => '',
          'score' => (int) ($post['likes'] ?? 0),
          'likes' => (int) ($post['likes'] ?? 0),
          'comments' => (int) ($post['comments'] ?? 0),
          'liked' => TRUE,
        ];
      }
    }
    ksort($listed);

    return [
      'metrics' => $metrics,
      'grains' => $grains,
      'posts' => $listed,
      'selected' => $selected,
      'metric' => self::DEFAULT_METRIC,
      'first' => self::day($start),
      'last' => self::day($end),
      // The pull's first post's day when months before it come from the
      // team's exports, else ''.
      'exported' => $kept ? self::day($posted) : '',
      // The pull's first month when earlier ones are kept (Y-m), else '':
      // the table opens on the periods from it, the rest a click away.
      'recent' => $kept ? substr($posted, 0, 7) : '',
      // That month in words while no older posts are kept: posts are listed
      // one by one only from it. '' once they are.
      'listed' => $kept && !$older ? date('M Y', strtotime($posted)) : '',
      // Each figure's first period on record, oldest first: since (in
      // words) and figures ("Posts, likes and comments").
      'record' => array_values($record),
      'updated' => isset($data['updated']) ? date('M j, Y', (int) $data['updated']) : '',
      'source' => (string) ($data['source'] ?? ''),
      'profile' => self::profile($handle),
      'handle' => $handle,
    ];
  }

  /**
   * Six made-up months for the style guide's Charts plate.
   *
   * Views start in the second month and the last month is under way, so
   * the plate shows an empty bar and partial ones. The posts are made up
   * too and link to the profile.
   *
   * @return array
   *   As view().
   */
  public static function sample(): array {
    $daily = [];
    $day = new \DateTimeImmutable('2025-10-01');
    $i = 0;
    while ($day->format('Y-m-d') <= '2026-03-12') {
      $ymd = $day->format('Y-m-d');
      $wave = 1 + 0.6 * sin($i / 9) + ($day->format('N') < 6 ? 0.3 : 0);
      $daily['reach'][$ymd] = (int) round(420 * $wave + $i * 2);
      $daily['visits'][$ymd] = (int) round(14 * $wave);
      $daily['link_clicks'][$ymd] = $i % 11 === 0 ? 1 : 0;
      if ($ymd >= '2025-11-17') {
        $daily['views'][$ymd] = (int) round(1100 * $wave + $i * 5);
        $daily['interactions'][$ymd] = (int) round(48 * $wave);
        $daily['follows'][$ymd] = (int) round(3 * $wave);
      }
      $day = $day->modify('+1 day');
      $i++;
    }
    $captions = [
      ['reel', 'A first look inside the new reading room, before the doors open.'],
      ['carousel', 'Five finds from this week’s pull: maps, menus and a 1912 dance card.'],
      ['image', 'Finals hours start Monday. Bring a friend; we’ll bring the coffee.'],
    ];
    $posts = [];
    foreach (['2026-01', '2026-02'] as $m => $month) {
      foreach ($captions as $p => [$type, $caption]) {
        $views = (3 - $p) * 1800 + $m * 900;
        $posts[] = [
          'id' => (string) (900 + $m * 10 + $p),
          'published' => sprintf('%s-%02d 10:00', $month, 6 + $p * 7),
          'type' => $type,
          'caption' => $caption,
          'url' => self::PROFILE,
          'views' => $views,
          'reach' => (int) ($views * 0.6),
          'likes' => (int) ($views * 0.04),
          'comments' => $p,
          'shares' => 2 + $p,
          'saves' => 4 - $p,
        ];
      }
    }
    $data = self::merge([], ['daily' => $daily, 'posts' => $posts]);
    $data['source'] = 'made-up figures';
    $data['updated'] = strtotime('2026-03-12 06:00');
    return self::view($data, []);
  }

  /**
   * Months into quarters or years.
   *
   * @param array $months
   *   From view(), oldest first.
   * @param callable $key
   *   A month's period key.
   * @param int $size
   *   Months in a whole period.
   *
   * @return array
   *   Periods: a figure's value is the sum of its months; it is partial when
   *   any of its months is partial or has no value, or the period is not
   *   whole within the months kept.
   */
  private static function group(array $months, callable $key, int $size): array {
    $periods = [];
    foreach ($months as $month) {
      $k = $key($month);
      $periods[$k] ??= ['key' => $k, 'values' => [], 'partial' => [], 'months' => [], 'missing' => []];
      $periods[$k]['months'][] = $month['key'];
      foreach ($month['values'] as $metric => $value) {
        if ($value !== NULL) {
          $periods[$k]['values'][$metric] = ($periods[$k]['values'][$metric] ?? 0) + $value;
        }
        else {
          $periods[$k]['missing'][$metric] = TRUE;
        }
        $periods[$k]['partial'][$metric] = ($periods[$k]['partial'][$metric] ?? FALSE) || $month['partial'][$metric];
      }
    }
    foreach ($periods as &$period) {
      $short = count($period['months']) < $size;
      foreach (self::keys() as $metric) {
        $has = isset($period['values'][$metric]);
        $period['values'][$metric] = $has ? $period['values'][$metric] : NULL;
        $period['partial'][$metric] = $has && ($period['partial'][$metric] || $short || !empty($period['missing'][$metric]));
      }
      unset($period['missing']);
      $period += ['label' => '', 'short' => '', 'group' => ''];
    }
    unset($period);
    return array_values($periods);
  }

  /**
   * Takes the events out of a text block's HTML.
   *
   * @return array
   *   The HTML without the events' list items (and any list left empty),
   *   and the events, oldest first: day (Y-m-d) and label, the item's words
   *   after its <time>.
   */
  public static function events(string $html): array {
    $events = [];
    if (preg_match_all(self::EVENT, $html, $matches, PREG_SET_ORDER)) {
      foreach ($matches as [, $inner, $ymd]) {
        $words = preg_replace('#<time[^>]*>.*?</time>#is', '', $inner);
        $label = trim(html_entity_decode(strip_tags((string) $words), ENT_QUOTES | ENT_HTML5), " \t\n\r\0\x0B:–—-");
        if ($label !== '' && strtotime($ymd)) {
          $events[] = ['day' => $ymd, 'label' => $label];
        }
      }
      $html = preg_replace(self::EVENT, '', $html);
      $html = preg_replace('#<ul[^>]*>\s*</ul>#i', '', (string) $html);
    }
    usort($events, fn (array $a, array $b): int => $a['day'] <=> $b['day']);
    return [(string) $html, $events];
  }

  /**
   * The multiples, rulers and comparisons, or NULL with no figures (weeks are
   * still returned, for the events' places).
   *
   * @param array $events
   *   From events(), oldest first. The first is the one compared against:
   *   its days since against as many days before it and the same days a
   *   year earlier, and its posts' views against the whole year before its
   *   own.
   * @param array|null $data
   *   The stored figures; State when NULL.
   * @param array|null $history
   *   Posts before the nightly pull as [day, reach] pairs; HISTORY when NULL.
   * @param string $handle
   *   The account, as view().
   *
   * @return array|null
   *   metrics (as view()), metric (the chart's first figure), weeks (oldest
   *   first: key, the Monday; label; when, the Monday in words; tick, a
   *   quarter's first month it holds; year, set on a year's first week; values and partial by metric),
   *   events (day, label, when in words, week: its index), compare (or
   *   NULL), compared (typical-post multiples against earlier in the
   *   event's year and the same weeks a year before: key, from, to, rows
   *   from multiples()), overall (the posts since, added up, against every
   *   post before them and the year before the event's, or NULL), posts
   *   (or NULL) and steps (or NULL: with two events or more,
   *   rulers of a typical post and a day's reach before and after the last)
   *   and handle.
   */
  public static function insights(array $events, ?array $data = NULL, ?array $history = NULL, string $handle = self::HANDLE): ?array {
    $handle = self::handle($handle);
    if ($handle === '') {
      return NULL;
    }
    $data ??= \Drupal::state()->get(self::stateKey($handle));
    if (!is_array($data) || empty($data['daily'])) {
      return NULL;
    }
    // Every shown figure by day; a post figure under its post's day.
    $daily = [];
    $first = [];
    $last = [];
    foreach (array_diff(array_keys(self::METRICS), self::HIDDEN) as $key) {
      $days = $data['daily'][$key] ?? [];
      if ($days) {
        ksort($days);
        $daily[$key] = $days;
        $first[$key] = (string) array_key_first($days);
        $last[$key] = (string) array_key_last($days);
      }
    }
    if (!$first) {
      return NULL;
    }
    $start = min($first);
    $end = max($last);
    $posts = [];
    foreach ($data['posts'] ?? [] as $post) {
      $day = substr((string) ($post['published'] ?? ''), 0, 10);
      if ($day >= $start && $day <= $end) {
        $posts[] = $post + ['day' => $day];
      }
    }
    if ($posts) {
      $posted = min(array_column($posts, 'day'));
      foreach (array_keys(self::POST_METRICS) as $key) {
        $daily[$key] = [];
        foreach ($posts as $post) {
          $daily[$key][$post['day']] = ($daily[$key][$post['day']] ?? 0) + self::postValue($post, $key);
        }
        $first[$key] = $posted;
        $last[$key] = $end;
      }
    }

    // A figure's total over days it covers whole, or NULL.
    $sum = function (string $key, string $from, string $to) use ($daily, $first, $last): ?int {
      if (!isset($first[$key]) || $first[$key] > $from || $last[$key] < $to) {
        return NULL;
      }
      $total = 0;
      foreach ($daily[$key] as $day => $count) {
        if ($day >= $from && $day <= $to) {
          $total += (int) $count;
        }
      }
      return $total;
    };

    // Weeks, Monday to Sunday. A figure is partial in a week it starts or
    // stops inside, and NULL in one it has no days in.
    $weeks = [];
    $cursor = new \DateTimeImmutable($start);
    $cursor = $cursor->modify('-' . ((int) $cursor->format('N') - 1) . ' days');
    while ($cursor->format('Y-m-d') <= $end) {
      $monday = $cursor->format('Y-m-d');
      $sunday = $cursor->modify('+6 days')->format('Y-m-d');
      $values = [];
      $partial = [];
      foreach (array_keys($daily) as $key) {
        if (!isset($first[$key]) || $first[$key] > $sunday || $last[$key] < $monday) {
          $values[$key] = NULL;
          $partial[$key] = FALSE;
          continue;
        }
        $from = max($first[$key], $monday);
        $to = min($last[$key], $sunday);
        $total = 0;
        foreach ($daily[$key] as $day => $count) {
          if ($day >= $from && $day <= $to) {
            $total += (int) $count;
          }
        }
        $values[$key] = $total;
        $partial[$key] = $from > $monday || $to < $sunday;
      }
      $tick = '';
      for ($d = $cursor; $d->format('Y-m-d') <= $sunday; $d = $d->modify('+1 day')) {
        if ($d->format('j') === '1' && in_array($d->format('n'), ['1', '4', '7', '10'], TRUE)) {
          $tick = $d->format('M');
        }
      }
      $weeks[] = [
        'key' => $monday,
        'label' => (string) t('Week of @day', ['@day' => self::day($monday)]),
        'when' => self::day($monday),
        'tick' => $tick,
        // Under each January's tick only, so a first part-year never crowds it.
        'year' => $tick === 'Jan' ? $cursor->modify('+6 days')->format('Y') : '',
        'values' => $values,
        'partial' => $partial,
      ];
      $cursor = $cursor->modify('+7 days');
    }

    // An event whose words start "End:" closes the span the day before it,
    // unmarked: every comparison stops there, though the weeks run on.
    foreach ($events as $i => $stop) {
      if (preg_match('/^end\b/i', (string) $stop['label'])) {
        $end = min($end, (new \DateTimeImmutable($stop['day']))->modify('-1 day')->format('Y-m-d'));
        unset($events[$i]);
      }
    }
    $events = array_values($events);

    $shown = [];
    foreach ($events as $event) {
      if ($event['day'] < $weeks[0]['key'] || $event['day'] > $end) {
        continue;
      }
      $index = 0;
      foreach ($weeks as $i => $week) {
        if ($week['key'] <= $event['day']) {
          $index = $i;
        }
      }
      $shown[] = $event + ['when' => self::day($event['day']), 'week' => $index];
    }

    // The first event against the days before it and a year before.
    $compare = NULL;
    $post_figures = NULL;
    $event = $shown[0] ?? NULL;
    if ($event && $event['day'] < $end) {
      $since = new \DateTimeImmutable($event['day']);
      $until = new \DateTimeImmutable($end);
      $days = (int) $since->diff($until)->days + 1;
      $before_from = $since->modify('-' . $days . ' days')->format('Y-m-d');
      $before_to = $since->modify('-1 day')->format('Y-m-d');
      $ago_from = $since->modify('-1 year')->format('Y-m-d');
      $ago_to = $until->modify('-1 year')->format('Y-m-d');
      // The last event (the viral post), when later than the first: each
      // figure also up to the day before it, so a reader sees the gain
      // does not rest on it.
      $split = count($shown) > 1 && end($shown)['day'] > $event['day'] && end($shown)['day'] <= $end ? end($shown) : NULL;
      $times = fn (?float $now, ?float $then): ?float => $now === NULL || !$then ? NULL : round($now / $then, 1);
      // Each figure up to its own newest day (follows come a day later),
      // so its windows are as long as its days since.
      $rows = [];
      foreach (self::metricList($first) as $metric) {
        $key = $metric['key'];
        $to = min($end, $last[$key] ?? $end);
        $n = $to >= $event['day'] ? (int) $since->diff(new \DateTimeImmutable($to))->days + 1 : 0;
        $per = fn (?int $total): ?float => $total === NULL || $n === 0 ? NULL : round($total / $n, 1);
        $now_total = $n ? $sum($key, $event['day'], $to) : NULL;
        $ago_total = $n ? $sum($key, $ago_from, (new \DateTimeImmutable($to))->modify('-1 year')->format('Y-m-d')) : NULL;
        $rows[] = [
          'key' => $key,
          'label' => $metric['label'],
          'neutral' => $metric['neutral'] ?? FALSE,
          'since' => $n ? $per($now_total) : NULL,
          'before' => $n ? $per($sum($key, $since->modify('-' . $n . ' days')->format('Y-m-d'), $before_to)) : NULL,
          'ago' => $n ? $per($ago_total) : NULL,
          // The totals behind since and ago, for the posts row's heading.
          'total' => $now_total,
          'ago_total' => $ago_total,
        ];
        $row = &$rows[array_key_last($rows)];
        $row['times'] = $times($row['since'], $row['ago']);
        $row['early'] = NULL;
        if ($split && $n) {
          $pre_to = (new \DateTimeImmutable($split['day']))->modify('-1 day');
          $m = (int) $since->diff($pre_to)->days + 1;
          $pre_now = $sum($key, $event['day'], $pre_to->format('Y-m-d'));
          $pre_then = $sum($key, $ago_from, $pre_to->modify('-1 year')->format('Y-m-d'));
          $row['early'] = $pre_now === NULL || $pre_then === NULL ? NULL : $times($pre_now / $m, $pre_then / $m);
        }
        unset($row);
      }
      $compare = [
        'event' => $event['label'],
        'when' => $event['when'],
        'days' => $days,
        'before' => self::day($before_from) . ' – ' . self::day($before_to),
        'ago' => self::day($ago_from) . ' – ' . self::day($ago_to),
        'year' => $ago_from ? substr($ago_from, 0, 4) : '',
        'split' => $split ? self::day($split['day']) : NULL,
        'rows' => $rows,
      ];

      // Its posts' views against all the posts of the year before its own.
      $base = (string) ((int) substr($event['day'], 0, 4) - 1);
      $after = array_values(array_filter($posts, fn (array $p): bool => $p['day'] >= $event['day'] && $p['day'] <= $end));
      $year_posts = array_values(array_filter($posts, fn (array $p): bool => substr($p['day'], 0, 4) === $base));
      $views = fn (array $list): int => array_sum(array_map(fn (array $p): int => (int) ($p['views'] ?? 0), $list));
      if ($after && $year_posts && $views($year_posts) > 0 && ($first['views'] ?? $first[array_key_last($first)]) !== '' && min(array_column($posts, 'day')) <= $base . '-01-01') {
        usort($after, fn (array $a, array $b): int => (int) ($b['views'] ?? 0) <=> (int) ($a['views'] ?? 0));
        $top = $after[0];
        $post_figures = [
          'year' => $base,
          'count' => count($after),
          'views' => $views($after),
          'year_count' => count($year_posts),
          'year_views' => $views($year_posts),
          'top' => [
            'views' => (int) ($top['views'] ?? 0),
            'when' => self::day($top['day']),
            'caption' => mb_strimwidth(trim((string) ($top['caption'] ?? '')), 0, 90, '…'),
            'url' => (string) ($top['url'] ?? ''),
          ],
        ];
      }
    }

    // The first event's lift apart from the last one's: a typical post (the
    // median) and a day's reach, earlier in the first event's year, the same
    // weeks a year before, from the first event to the last, and since the
    // last, which stands off the scale.
    $steps = NULL;
    $split = count($shown) > 1 ? end($shown) : NULL;
    if ($event && $split && $split['day'] > $event['day'] && $split['day'] <= $end) {
      $day_before = fn (string $ymd): string => (new \DateTimeImmutable($ymd))->modify('-1 day')->format('Y-m-d');
      $year_back = fn (string $ymd): string => (new \DateTimeImmutable($ymd))->modify('-1 year')->format('Y-m-d');
      $periods = [
        'earlier' => [substr($event['day'], 0, 4) . '-01-01', $day_before($event['day'])],
        'ago' => [$year_back($event['day']), $year_back($day_before($split['day']))],
        'run' => [$event['day'], $day_before($split['day'])],
        'after' => [$split['day'], $end],
      ];
      $names = [
        'earlier' => (string) t('Jan 1 – @day', ['@day' => self::day($periods['earlier'][1])]),
        'ago' => (string) t('Same weeks, @year', ['@year' => substr($periods['ago'][0], 0, 4)]),
        'run' => self::day($periods['run'][0]) . ' – ' . self::day($periods['run'][1]),
        'after' => self::day($periods['after'][0]) . ' – ' . self::day($periods['after'][1]),
      ];
      $middle = function (array $values): ?float {
        if (!$values) {
          return NULL;
        }
        sort($values);
        $n = count($values);
        return $n % 2 ? (float) $values[intdiv($n, 2)] : ($values[$n / 2 - 1] + $values[$n / 2]) / 2;
      };
      $typical = function (string $key, bool $positive) use ($posts, $periods, $middle): array {
        $out = [];
        foreach ($periods as $name => [$a, $b]) {
          $values = [];
          foreach ($posts as $post) {
            $v = (int) ($post[$key] ?? 0);
            if ($post['day'] >= $a && $post['day'] <= $b && (!$positive || $v > 0)) {
              $values[] = $v;
            }
          }
          $out[$name] = count($values) >= 3 ? $middle($values) : NULL;
        }
        return $out;
      };
      $per_day = function (string $key) use ($sum, $periods, $first): array {
        $out = [];
        foreach ($periods as $name => [$a, $b]) {
          $total = isset($first[$key]) ? $sum($key, $a, $b) : NULL;
          $n = (int) (new \DateTimeImmutable($a))->diff(new \DateTimeImmutable($b))->days + 1;
          $out[$name] = $total === NULL ? NULL : $total / $n;
        }
        return $out;
      };
      $rulers = [];
      foreach ([
        ['views', (string) t('A typical post’s views'), (string) t('median'), $typical('views', TRUE)],
        ['likes', (string) t('A typical post’s likes'), (string) t('median'), $typical('likes', FALSE)],
        ['reach', (string) t('Reach a day'), (string) t('average'), $per_day('reach')],
      ] as [$key, $label, $how, $values]) {
        if ($values['earlier'] === NULL || $values['run'] === NULL || $values['after'] === NULL) {
          continue;
        }
        $on = array_filter(['earlier' => $values['earlier'], 'ago' => $values['ago'], 'run' => $values['run']], fn ($v) => $v !== NULL && $v > 0);
        $logs = array_map('log', $on);
        $lo = min($logs);
        $hi = max($logs);
        $dots = [];
        foreach ($values as $name => $value) {
          if ($value === NULL) {
            continue;
          }
          $dots[] = [
            'key' => $name,
            'label' => $names[$name],
            'value' => (int) round($value),
            // On a log scale over the dots before the last event, inset;
            // the dot after it past a break at the right.
            'x' => $name === 'after' ? 95 : ($hi > $lo && $value > 0 ? round(6 + (log($value) - $lo) / ($hi - $lo) * 66, 2) : 6),
          ];
        }
        $at = array_column($dots, 'x', 'key');
        $rulers[] = [
          'key' => $key,
          'label' => $label,
          'how' => $how,
          'dots' => $dots,
          'times' => $values['earlier'] > 0 ? round($values['run'] / $values['earlier'], 1) : NULL,
          'from' => $at['earlier'],
          'to' => $at['run'],
        ];
      }
      $steps = $rulers ? [
        'split' => $split['label'],
        'split_when' => $split['when'],
        'event' => $event['label'],
        'rulers' => $rulers,
      ] : NULL;
    }

    // The overall row: the posts since the first event, added up, against
    // every post before them combined (reach back to the team's first
    // exports, the rest to the nightly pull's first post) and against all
    // of the year before the event's.
    $overall = NULL;
    if ($event && $posts) {
      $history ??= self::history($handle);
      $base = (string) ((int) substr($event['day'], 0, 4) - 1);
      $after = array_filter($posts, fn (array $p): bool => $p['day'] >= $event['day'] && $p['day'] <= $end);
      $before = array_filter($posts, fn (array $p): bool => $p['day'] < $event['day']);
      $year = array_filter($posts, fn (array $p): bool => substr($p['day'], 0, 4) === $base);
      $pull_from = min(array_column($posts, 'day'));
      $old = array_values(array_filter($history['posts'] ?? [], fn ($row): bool => is_array($row) && isset($row[0], $row[1]) && $row[0] < $pull_from && (int) $row[1] > 0));
      $total = fn (array $list, string $key): int => array_sum(array_map(fn (array $p): int => max(0, (int) ($p[$key] ?? 0)), $list));
      $rows = [];
      foreach (['reach' => t('Reach'), 'views' => t('Views'), 'likes' => t('Likes'), 'shares' => t('Shares')] as $key => $label) {
        $since = $total($after, $key);
        $was = $total($before, $key);
        $count = count($before);
        $from = $pull_from;
        if ($key === 'reach' && $old) {
          $was += array_sum(array_column($old, 1));
          $count += count($old);
          $from = $old[0][0];
        }
        if ($since <= 0 || $was <= 0) {
          continue;
        }
        $in_year = $total($year, $key);
        $rows[] = [
          'key' => $key,
          'label' => (string) $label,
          'since' => $since,
          'before' => $was,
          'count' => $count,
          'from' => date('M Y', strtotime($from)),
          'times' => round($since / $was, 1),
          'year' => $in_year > 0 && min(array_column($posts, 'day')) <= $base . '-01-01' ? [
            'total' => $in_year,
            'count' => count($year),
            'times' => round($since / $in_year, 1),
          ] : NULL,
        ];
      }
      $overall = $rows ? [
        'count' => count($after),
        'base' => $base,
        'rows' => $rows,
      ] : NULL;
    }

    // The headline multiples: a typical post since the first event against
    // one from earlier in its year, and against the same weeks a year
    // before, as the school year is seasonal.
    $compared = [];
    if ($event && $event['day'] < $end) {
      $back = fn (string $ymd, string $by): string => (new \DateTimeImmutable($ymd))->modify($by)->format('Y-m-d');
      $now = [$event['day'], $end];
      foreach ([
        'earlier' => [substr($event['day'], 0, 4) . '-01-01', $back($event['day'], '-1 day')],
        'ago' => [$back($event['day'], '-1 year'), $back($end, '-1 year')],
      ] as $name => $then) {
        $rows = self::multiples($posts, $now, $then);
        if ($rows) {
          $compared[] = [
            'key' => $name,
            // Posts in the span, for the row's title.
            'count' => count(array_filter($posts, fn (array $p): bool => $p['day'] >= $then[0] && $p['day'] <= $then[1])),
            'from' => self::day($then[0]),
            'to' => self::day($then[1]),
            'rows' => $rows,
          ];
        }
      }
    }

    return [
      'metrics' => self::metricList($first),
      'metric' => isset($first['views']) ? 'views' : self::DEFAULT_METRIC,
      'weeks' => $weeks,
      'events' => $shown,
      'compare' => $compare,
      'posts' => $post_figures,
      'steps' => $steps,
      'compared' => $compared,
      'overall' => $overall,
      'handle' => $handle,
    ];
  }

  /**
   * The long-term reach section: the first event's share of each record,
   * a typical post's reach period by period, and month by month, or NULL
   * with no figures.
   *
   * @param array $events
   *   From events(), oldest first. The first splits the record.
   * @param array|null $data
   *   The stored figures; State when NULL.
   * @param array|null $history
   *   Posts before the nightly pull as [day, reach] pairs; HISTORY when NULL.
   * @param string $handle
   *   The account, as view().
   *
   * @return array|null
   *   event (day, when, label, or NULL), facts (counts, or NULL),
   *   shares (the pulled posts' figures split by year and the event, the
   *   posts made first; at, where the event's posts begin, in percent),
   *   ladder (a typical post's reach by period, with each dot's place on a
   *   log scale), months (month by month, with the scale's grid) and
   *   source (the older posts' source, or '').
   */
  public static function reach(array $events, ?array $data = NULL, ?array $history = NULL, string $handle = self::HANDLE): ?array {
    $handle = self::handle($handle);
    if ($handle === '') {
      return NULL;
    }
    $data ??= \Drupal::state()->get(self::stateKey($handle));
    $history ??= self::history($handle);
    $daily = is_array($data) ? ($data['daily']['reach'] ?? []) : [];
    if (!$daily) {
      return NULL;
    }
    ksort($daily);
    $start = (string) array_key_first($daily);
    $end = (string) array_key_last($daily);
    $event = NULL;
    foreach ($events as $candidate) {
      if ($candidate['day'] > $start && $candidate['day'] <= $end) {
        $event = $candidate + ['when' => self::day($candidate['day'])];
        break;
      }
    }

    // Every post's day and reach: the older exports, then the nightly pull.
    // A post without a reach (a collaboration hosted elsewhere) is left out.
    $posts = [];
    $pulled = [];
    foreach ($data['posts'] ?? [] as $post) {
      $day = substr((string) ($post['published'] ?? ''), 0, 10);
      if ($day !== '' && $day <= $end) {
        $pulled[] = $post + ['day' => $day];
      }
    }
    $pull_from = $pulled ? min(array_column($pulled, 'day')) : $end;
    foreach ($history['posts'] ?? [] as $row) {
      if (is_array($row) && isset($row[0], $row[1]) && $row[0] < $pull_from && (int) $row[1] > 0) {
        $posts[] = [(string) $row[0], (int) $row[1]];
      }
    }
    foreach ($pulled as $post) {
      if ((int) ($post['reach'] ?? 0) > 0) {
        $posts[] = [$post['day'], (int) $post['reach']];
      }
    }
    sort($posts);

    $median = function (array $values): ?float {
      if (!$values) {
        return NULL;
      }
      sort($values);
      $n = count($values);
      return $n % 2 ? (float) $values[intdiv($n, 2)] : ($values[$n / 2 - 1] + $values[$n / 2]) / 2;
    };

    // Month by month: a typical post's reach (the median), NULL where no
    // post was recorded. The month still running is marked partial.
    $months = NULL;
    if ($posts) {
      $by = [];
      foreach ($posts as [$day, $reach]) {
        $by[substr($day, 0, 7)][] = $reach;
      }
      $cursor = new \DateTimeImmutable(substr($posts[0][0], 0, 7) . '-01');
      $last = substr($end, 0, 7);
      $rows = [];
      while ($cursor->format('Y-m') <= $last) {
        $key = $cursor->format('Y-m');
        $value = isset($by[$key]) ? $median($by[$key]) : NULL;
        $rows[] = [
          'key' => $key,
          'label' => $cursor->format('M Y'),
          'value' => $value === NULL ? NULL : (int) round($value),
          'count' => count($by[$key] ?? []),
          'after' => $event && $key >= substr($event['day'], 0, 7),
          'partial' => $key === $last && $end < $cursor->modify('last day of this month')->format('Y-m-d'),
          'year' => $cursor->format('n') === '1' ? $cursor->format('Y') : '',
        ];
        $cursor = $cursor->modify('+1 month');
      }
      // The scale fits the whole months; the month still running can pass
      // it and is drawn at the top, marked.
      $peak = max(array_column(array_filter($rows, fn (array $r): bool => $r['value'] !== NULL && !$r['partial']), 'value') ?: [1]);
      $step = 1;
      for ($scale = 1; $scale <= 1000000; $scale *= 10) {
        foreach ([1, 2, 5] as $base) {
          if ($peak / ($base * $scale) <= 5) {
            $step = $base * $scale;
            break 2;
          }
        }
      }
      $top = (int) (ceil($peak / $step) * $step);
      $best = NULL;
      foreach ($rows as $i => $row) {
        $rows[$i]['x'] = count($rows) > 1 ? round($i / (count($rows) - 1) * 100, 2) : 50;
        $rows[$i]['y'] = $row['value'] === NULL ? NULL : round(min($row['value'], $top) / $top * 100, 2);
        $rows[$i]['over'] = $row['value'] !== NULL && $row['value'] > $top;
        if ($row['value'] !== NULL && !$row['partial'] && ($best === NULL || $row['value'] > $best['value'])) {
          $best = $row;
        }
      }
      // Three months or more without records, named on the plot so a blank
      // reads as missing exports, not as no posts.
      $gaps = [];
      $run = [];
      foreach (array_merge($rows, [['value' => 0]]) as $row) {
        if ($row['value'] === NULL) {
          $run[] = $row;
          continue;
        }
        if (count($run) >= 3) {
          $gaps[] = [
            'from' => $run[0]['x'],
            'to' => end($run)['x'],
            'label' => (string) t('No records, @from – @to', ['@from' => $run[0]['label'], '@to' => end($run)['label']]),
          ];
        }
        $run = [];
      }
      $months = [
        'rows' => $rows,
        'gaps' => $gaps,
        'grid' => range($step, $top, $step),
        'top' => $top,
        'best' => $best,
        'first' => $rows[0]['label'],
        'from' => $event ? date('M Y', strtotime($event['day'])) : '',
      ];
    }

    // A typical post's reach by period: each calendar year before the
    // event's, its year up to it, and since. Periods under ten posts are
    // left out; a period's name says which months it covers.
    $ladder = NULL;
    if ($posts && $event) {
      $groups = [];
      $event_year = substr($event['day'], 0, 4);
      foreach ($posts as [$day, $reach]) {
        $key = $day >= $event['day'] ? 'since' : (substr($day, 0, 4) === $event_year ? 'before' : substr($day, 0, 4));
        $groups[$key][] = [$day, $reach];
      }
      $order = array_values(array_filter(array_keys($groups), fn ($key): bool => (bool) preg_match('/^\d{4}$/', (string) $key)));
      sort($order);
      $order = array_merge($order, array_intersect(['before', 'since'], array_keys($groups)));
      $rungs = [];
      foreach ($order as $key) {
        $list = $groups[$key];
        if (count($list) < 10) {
          continue;
        }
        $from = $list[0][0];
        $to = end($list)[0];
        if ($key === 'since') {
          $label = (string) t('Since @day', ['@day' => self::day($event['day'])]);
        }
        elseif ($key === 'before') {
          $label = (string) t('Jan 1 – @day', ['@day' => self::day((new \DateTimeImmutable($event['day']))->modify('-1 day')->format('Y-m-d'))]);
        }
        elseif (substr($from, 5, 2) === '01' && substr($to, 5, 2) === '12') {
          $label = $key;
        }
        elseif (substr($from, 0, 7) === substr($to, 0, 7)) {
          // One month's posts: Oct 2023.
          $label = date('M', strtotime($from)) . ' ' . $key;
        }
        else {
          $label = date('M', strtotime($from)) . ' – ' . date('M', strtotime($to)) . ' ' . $key;
        }
        $rungs[] = [
          'key' => $key,
          'label' => $label,
          'value' => (int) round($median(array_column($list, 1))),
          'count' => count($list),
          'run' => $key === 'since',
        ];
      }
      if (count($rungs) > 1 && end($rungs)['run']) {
        $logs = array_map(fn (array $r): float => log(max(1, $r['value'])), $rungs);
        $lo = min($logs);
        $hi = max($logs);
        foreach ($rungs as $i => $rung) {
          $rungs[$i]['x'] = $hi > $lo ? round(6 + ($logs[$i] - $lo) / ($hi - $lo) * 88, 2) : 50;
        }
        $n = count($rungs);
        $ladder = [
          'rungs' => $rungs,
          'times' => $rungs[$n - 2]['value'] > 0 ? round($rungs[$n - 1]['value'] / $rungs[$n - 2]['value'], 1) : NULL,
          'from' => $rungs[$n - 2]['x'],
          'to' => $rungs[$n - 1]['x'],
          'first' => $rungs[0]['label'],
          'before' => $rungs[$n - 2]['label'],
          'before_value' => $rungs[$n - 2]['value'],
          'highest' => $rungs[$n - 1]['value'] >= max(array_column($rungs, 'value')),
        ];
      }
    }

    // The posts split by year and the event: the posts made first, as the
    // scale, then what they earned, each the posts' own figures added up.
    // Every row marks where the event's posts begin in the count, so a
    // larger share than that is earned past their number.
    $shares = NULL;
    $facts = NULL;
    if ($event && $pulled) {
      $post_from = min(array_column($pulled, 'day'));
      $years = [];
      for ($year = (int) substr($post_from, 0, 4); $year <= (int) substr($event['day'], 0, 4); $year++) {
        $years[] = (string) $year;
      }
      $part = fn (string $day): string => $day >= $event['day'] ? 'since' : substr($day, 0, 4);
      $rows = [];
      foreach ([
        'posts' => [t('Posts made'), ''],
        'reach' => [t('Reach'), t('accounts each post reached, added up')],
        'views' => [t('Views'), ''],
        'likes' => [t('Likes'), ''],
        'shares' => [t('Shares'), ''],
        'saves' => [t('Saves'), ''],
        'comments' => [t('Comments'), ''],
      ] as $key => [$label, $note]) {
        $totals = array_fill_keys(array_merge($years, ['since']), 0);
        foreach ($pulled as $post) {
          $totals[$part($post['day'])] += $key === 'posts' ? 1 : max(0, (int) ($post[$key] ?? 0));
        }
        $all = array_sum($totals);
        if ($all <= 0) {
          continue;
        }
        $segments = [];
        foreach ($totals as $name => $value) {
          $segments[] = ['value' => $value, 'tone' => $name === 'since' ? 'run' : ($name === $years[0] && count($years) > 2 ? 'old' : 'year')];
        }
        $rows[] = [
          'key' => $key,
          'label' => (string) $label,
          'note' => (string) $note,
          'segments' => $segments,
          'since' => $totals['since'],
          'total' => $all,
          'share' => round($totals['since'] / $all * 100),
        ];
      }
      if ($rows && $rows[0]['key'] === 'posts' && $rows[0]['since'] > 0) {
        $at = round((1 - $rows[0]['since'] / $rows[0]['total']) * 100, 2);
        $by = array_column($rows, NULL, 'key');
        // The key: each year by name, the event's own year up to it, then since.
        $keys = [];
        foreach ($years as $i => $year) {
          $keys[] = [
            'tone' => $i === 0 && count($years) > 2 ? 'old' : 'year',
            'label' => $year === substr($event['day'], 0, 4) ? (string) t('Jan 1 – @day', ['@day' => self::day((new \DateTimeImmutable($event['day']))->modify('-1 day')->format('Y-m-d'))]) : ($i === 0 ? date('M j', strtotime($post_from)) . ' – Dec 31, ' . $year : $year),
          ];
        }
        $keys[] = ['tone' => 'run', 'label' => (string) t('Since @day', ['@day' => $event['when']])];
        // Whole months from the first pulled post to the event, for the title.
        $span = (new \DateTimeImmutable($post_from))->diff(new \DateTimeImmutable($event['day']));
        $shares = ['rows' => $rows, 'at' => $at, 'from' => self::day($post_from), 'keys' => $keys, 'months' => $span->y * 12 + $span->m];
        $facts = [
          'posts' => $rows[0]['since'],
          'before' => $rows[0]['total'] - $rows[0]['since'],
          'posts_share' => $rows[0]['share'],
          'views' => $by['views']['share'] ?? NULL,
          'likes' => $by['likes']['share'] ?? NULL,
          'reach' => $by['reach']['share'] ?? NULL,
          'from' => self::day($post_from),
        ];
      }
    }

    return [
      'event' => $event,
      'facts' => $facts,
      'shares' => $shares,
      'ladder' => $ladder,
      'months' => $months,
      'source' => (string) ($history['source'] ?? ''),
    ];
  }

  /**
   * The posts before the nightly pull, from the team's exports
   * (scripts/data/instagram-history.json in the theme), or []. Only HANDLE
   * has them.
   */
  private static function history(string $handle = self::HANDLE): array {
    if ($handle !== self::HANDLE) {
      return [];
    }
    static $history;
    if ($history === NULL) {
      $history = [];
      $path = DRUPAL_ROOT . '/' . \Drupal::service('extension.list.theme')->getPath('palefire') . '/' . self::HISTORY;
      $json = is_readable($path) ? json_decode((string) file_get_contents($path), TRUE) : NULL;
      if (is_array($json)) {
        $history = $json;
      }
    }
    return $history;
  }

  /**
   * The shown figures, in ORDER: key, label, title (the chart's name for
   * it), help, since (its first day in words), post (added up from posts)
   * and, for posts, neutral (its change shown without up or down colors).
   */
  private static function metricList(array $first): array {
    $metrics = [];
    foreach (self::METRICS as $key => [$label, $help]) {
      if (in_array($key, self::HIDDEN, TRUE)) {
        continue;
      }
      $metrics[] = [
        'key' => $key,
        'label' => $label,
        'title' => $label,
        'help' => $help,
        'since' => isset($first[$key]) ? self::day($first[$key]) : '',
        'post' => FALSE,
      ];
    }
    foreach (self::POST_METRICS as $key => [$label, $help]) {
      $metrics[] = [
        'key' => $key,
        'label' => $label,
        'title' => $key === 'posts' ? (string) t('Posts made') : (string) t('@figure on posts', ['@figure' => $label]),
        'help' => $help,
        'since' => isset($first[$key]) ? self::day($first[$key]) : '',
        'post' => TRUE,
        // Neither more nor fewer posts is better: its change is uncolored.
        'neutral' => $key === 'posts',
      ];
    }
    usort($metrics, fn (array $a, array $b): int => self::place($a['key']) <=> self::place($b['key']));
    return $metrics;
  }

  /**
   * A post's part in a post figure: 1 for posts, else its count.
   */
  private static function postValue(array $post, string $key): int {
    return $key === 'posts' ? 1 : (int) ($post[$key] ?? 0);
  }

  /**
   * A figure's place in ORDER; any other after them.
   */
  private static function place(string $key): int {
    $at = array_search($key, self::ORDER, TRUE);
    return $at === FALSE ? count(self::ORDER) : $at;
  }

  /**
   * Every shown figure's key: the account's, then the posts'.
   */
  private static function keys(): array {
    return array_merge(array_values(array_diff(array_keys(self::METRICS), self::HIDDEN)), array_keys(self::POST_METRICS));
  }

  /**
   * Each month's most viewed posts (reach where a post has no views).
   *
   * Any longer period's most viewed are among its months' own, so the
   * script ranks a quarter or a year from these.
   */
  private static function topPosts(array $posts): array {
    $by_month = [];
    foreach ($posts as $post) {
      $by_month[substr($post['published'], 0, 7)][] = $post;
    }
    $out = [];
    foreach ($by_month as $month => $list) {
      usort($list, fn (array $a, array $b): int => [self::score($b), $b['published']] <=> [self::score($a), $a['published']]);
      foreach (array_slice($list, 0, self::TOP_POSTS) as $post) {
        $out[$month][] = [
          'date' => self::day(substr($post['published'], 0, 10)),
          'sort' => $post['published'],
          'type' => self::TYPES[$post['type']] ?? 'Post',
          'caption' => $post['caption'] !== '' ? $post['caption'] : (string) t('No caption'),
          'url' => $post['url'],
          'thumb' => self::thumb($post['id']),
          'score' => self::score($post),
          'views' => $post['views'],
          'reach' => $post['reach'],
          'likes' => $post['likes'],
          'comments' => $post['comments'],
          'shares' => $post['shares'],
          'saves' => $post['saves'],
        ];
      }
    }
    ksort($out);
    return $out;
  }

  /**
   * The stream URI for a post's thumbnail, whether or not it exists yet.
   */
  public static function thumbUri(string $id): string {
    return self::THUMBS . '/' . preg_replace('/\D/', '', $id) . '.jpg';
  }

  /**
   * A post's thumbnail as a URL for the page, or '' while it has none.
   */
  private static function thumb(string $id): string {
    $uri = self::thumbUri($id);
    if (!is_file($uri)) {
      return '';
    }
    return \Drupal::service('file_url_generator')->generateString($uri) . '?v=' . filemtime($uri);
  }

  /**
   * A post's place in the ranking.
   */
  private static function score(array $post): int {
    return (int) ($post['views'] ?: $post['reach']);
  }

  /**
   * One post as kept, or NULL when it lacks an ID, a date or an Instagram
   * link.
   */
  private static function post(array $post): ?array {
    $id = preg_replace('/\D/', '', (string) ($post['id'] ?? ''));
    $published = (string) ($post['published'] ?? '');
    $url = (string) ($post['url'] ?? '');
    if ($id === '' || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $published) || !str_starts_with($url, 'https://www.instagram.com/')) {
      return NULL;
    }
    $n = fn (string $k): int => max(0, (int) ($post[$k] ?? 0));
    return [
      'id' => $id,
      'published' => $published,
      'type' => isset(self::TYPES[$post['type'] ?? '']) ? (string) $post['type'] : 'image',
      'caption' => mb_substr(trim((string) ($post['caption'] ?? '')), 0, 160),
      'url' => $url,
      'views' => $n('views'),
      'reach' => $n('reach'),
      'likes' => $n('likes'),
      'comments' => $n('comments'),
      'shares' => $n('shares'),
      'saves' => $n('saves'),
      'follows' => $n('follows'),
    ];
  }

  /**
   * A typical post (the median) in one span against one in another, for
   * views, likes, shares and reach, with the averages beside them.
   *
   * @param array $posts
   *   Posts with a 'day' (Y-m-d) and their figures.
   * @param string[] $now
   *   The span compared, [from, to].
   * @param string[] $then
   *   The span it is set against, [from, to].
   *
   * @return array
   *   One row a figure with enough posts on both sides and a typical post of
   *   10 or more before: key, label, times,
   *   since and before (the medians), average (the averages' multiple).
   *   A post without a reach (a collaboration) is left out of reach.
   */
  private static function multiples(array $posts, array $now, array $then): array {
    $median = function (array $values): ?float {
      if (!$values) {
        return NULL;
      }
      sort($values);
      $n = count($values);
      return $n % 2 ? (float) $values[intdiv($n, 2)] : ($values[$n / 2 - 1] + $values[$n / 2]) / 2;
    };
    // The two most viewed posts of the span, set aside once more so a reader
    // can see the typical post does not rest on them.
    $ranked = array_filter($posts, fn (array $p): bool => $p['day'] >= $now[0] && $p['day'] <= $now[1]);
    uasort($ranked, fn (array $a, array $b): int => (int) ($b['views'] ?? 0) <=> (int) ($a['views'] ?? 0));
    $top = array_slice(array_keys($ranked), 0, 2);
    $rows = [];
    foreach (['reach' => t('Reach'), 'views' => t('Views'), 'likes' => t('Likes'), 'shares' => t('Shares')] as $key => $label) {
      $was = [];
      $is = [];
      $rest = [];
      foreach ($posts as $i => $post) {
        $v = (int) ($post[$key] ?? 0);
        if ($key === 'reach' && $v <= 0) {
          continue;
        }
        if ($post['day'] >= $now[0] && $post['day'] <= $now[1]) {
          $is[] = $v;
          if (!in_array($i, $top, TRUE)) {
            $rest[] = $v;
          }
        }
        elseif ($post['day'] >= $then[0] && $post['day'] <= $then[1]) {
          $was[] = $v;
        }
      }
      $a = $median($was);
      $b = $median($is);
      // A typical post under 10 before (shares, 2) makes a multiple of
      // single digits that reads larger than it is: left out.
      if (count($was) < 5 || count($is) < 5 || $a === NULL || $a < 10 || $b === NULL) {
        continue;
      }
      $mean_was = array_sum($was) / count($was);
      $rows[] = [
        'key' => $key,
        'label' => (string) $label,
        'times' => round($b / $a, 1),
        'since' => (int) round($b),
        'before' => (int) round($a),
        'average' => $mean_was > 0 ? round((array_sum($is) / count($is)) / $mean_was, 1) : NULL,
        'rest' => count($rest) >= 5 && count($rest) < count($is) ? round($median($rest) / $a, 1) : NULL,
      ];
    }
    return $rows;
  }

  /**
   * Events from events() with their day in words, for the report's chart.
   */
  public static function marks(array $events): array {
    return array_map(fn (array $event): array => $event + ['when' => self::day($event['day'])], $events);
  }

  /**
   * "2025-08-23" as "Aug 23, 2025".
   */
  private static function day(string $ymd): string {
    $time = strtotime($ymd . ' 12:00');
    return $time ? date('M j, Y', $time) : $ymd;
  }

}

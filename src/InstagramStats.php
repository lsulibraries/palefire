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

  public const MARKER = '#<p>\s*\[instagram\]\s*</p>#i';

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
   * The shown figures' order on the page: a post figure after the
   * interactions it is part of, follows last.
   */
  private const ORDER = ['reach', 'views', 'interactions', 'likes', 'shares', 'saves', 'follows'];

  /**
   * Figures added up from the posts kept, as key => [label, what it is],
   * each under the month its post went out, for the post's whole life so
   * far. Stories have none. Shown like the account's figures, in ORDER.
   */
  public const POST_METRICS = [
    'likes' => ['Likes', 'Likes on the posts that went out in the period, over each post’s life so far.'],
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

  private const TYPES = ['reel' => 'Reel', 'carousel' => 'Carousel', 'image' => 'Photo'];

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
   * Keeps the figures and redraws the report.
   */
  public static function save(array $data): void {
    unset($data['changed']);
    $data['updated'] = \Drupal::time()->getRequestTime();
    \Drupal::state()->set(self::STATE, $data);
    Cache::invalidateTags([self::CACHE_TAG]);
  }

  /**
   * Everything the template and its script need, or NULL with no figures.
   *
   * @return array|null
   *   metrics (key, label, help, since: its first day in words), grains
   *   (month, quarter, year: each a list of periods, oldest first, with key,
   *   label, short, group (the year, for the chart's labels), group_start,
   *   values and partial by metric, and its month keys), posts (by month
   *   key, the most viewed first), selected (the last whole month), the
   *   chart's first figure, last (the newest day kept, in words), updated
   *   and source.
   */
  public static function view(?array $data = NULL): ?array {
    $data ??= \Drupal::state()->get(self::STATE);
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
        $sums[$key][substr($day, 0, 7)] = ($sums[$key][substr($day, 0, 7)] ?? 0) + (int) ($post[$key] ?? 0);
      }
    }
    if ($posted !== '') {
      foreach (array_keys(self::POST_METRICS) as $key) {
        $first[$key] = $posted;
        $last[$key] = $end;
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
        $covered = isset($first[$metric]) && $first[$metric] <= $month_last && $last[$metric] >= $month_first;
        $values[$metric] = $covered ? ($sums[$metric][$key] ?? 0) : NULL;
        $partial[$metric] = $covered && ($first[$metric] > $month_first || $last[$metric] < $month_last);
      }
      $months[] = [
        'key' => $key,
        'label' => $cursor->format('M Y'),
        'short' => $cursor->format('M'),
        'group' => $cursor->format('Y'),
        'values' => $values,
        'partial' => $partial,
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

    // title: the chart's name for the figure; post: added up from posts.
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
        'title' => (string) t('@figure on posts', ['@figure' => $label]),
        'help' => $help,
        'since' => isset($first[$key]) ? self::day($first[$key]) : '',
        'post' => TRUE,
      ];
    }
    usort($metrics, fn (array $a, array $b): int => self::place($a['key']) <=> self::place($b['key']));

    return [
      'metrics' => $metrics,
      'grains' => $grains,
      'posts' => self::topPosts($data['posts'] ?? []),
      'selected' => $selected,
      'metric' => self::DEFAULT_METRIC,
      'first' => self::day($start),
      'last' => self::day($end),
      'updated' => isset($data['updated']) ? date('M j, Y', (int) $data['updated']) : '',
      'source' => (string) ($data['source'] ?? ''),
      'profile' => self::PROFILE,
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
    return self::view($data);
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
   * "2025-08-23" as "Aug 23, 2025".
   */
  private static function day(string $ymd): string {
    $time = strtotime($ymd . ' 12:00');
    return $time ? date('M j, Y', $time) : $ymd;
  }

}

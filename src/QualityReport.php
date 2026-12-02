<?php

declare(strict_types=1);

namespace Drupal\palefire;

use Drupal\Core\Cache\Cache;
use GuzzleHttp\Promise\Utils;

/**
 * Lighthouse scores and the theme's own checks (scripts/palefire_quality_pull.php).
 *
 * Each night a drush script asks Google's PageSpeed Insights API to run
 * Lighthouse on a few /v2 pages, phone and desktop, and asks GitHub for the
 * latest Lint run on the theme's main branch, and keeps the results in
 * Drupal's State. A guide text paragraph that is only "[quality:<part>]"
 * (palefire_preprocess_paragraph__guide_text()) draws one part
 * (includes/quality-report.html.twig): the scores, what to fix first, or the
 * checks. Visitors' browsers never call either API.
 *
 * Lighthouse runs on Google's servers against the public page, as an
 * anonymous visitor sees it: the same view Siteimprove and search engines
 * judge. A request that fails keeps that page's last good result.
 */
final class QualityReport {

  public const STATE = 'palefire.quality_report';

  public const CACHE_TAG = 'palefire_quality_report';

  /**
   * The parts a "[quality:<part>]" marker can draw.
   */
  public const MARKER = '#<p>\s*\[quality:(scores|fixes|checks)\]\s*</p>#i';

  /**
   * The pages measured, as path => name.
   */
  public const PAGES = [
    '/v2/special' => 'Special Collections',
    '/v2/special/exhibitions' => 'Exhibitions',
    '/v2/oralhistory' => 'Oral History',
    '/v2/search' => 'Combined Search',
    '/v2/research-dashboard' => 'LSU Research',
  ];

  public const SITE = 'https://lib.lsu.edu';

  /**
   * Lighthouse's categories, in its order, with plain names.
   */
  public const CATEGORIES = [
    'performance' => 'Performance',
    'accessibility' => 'Accessibility',
    'best-practices' => 'Best practices',
    'seo' => 'SEO',
  ];

  private const STRATEGIES = ['mobile' => 'Phone', 'desktop' => 'Desktop'];

  private const PSI = 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed';

  private const LINT_RUNS = 'https://api.github.com/repos/lsulibraries/palefire/actions/workflows/lint.yml/runs?branch=main&per_page=1';

  /**
   * Days of scores kept, for the change since a week ago.
   */
  private const HISTORY_DAYS = 35;

  /**
   * Runs Lighthouse on every page and reads the latest Lint run.
   *
   * Returns the data to keep: the previous pull's, with each page that came
   * back replaced, today's scores added to the history, and the Lint run.
   * Error messages never include the key.
   */
  public static function pull(string $api_key): array {
    $previous = \Drupal::state()->get(self::STATE);
    $data = is_array($previous) ? $previous : [];
    $data += ['results' => [], 'history' => [], 'errors' => []];
    $data['errors'] = [];
    $client = \Drupal::httpClient();
    $promises = [];
    foreach (array_keys(self::PAGES) as $path) {
      foreach (array_keys(self::STRATEGIES) as $strategy) {
        $query = 'url=' . rawurlencode(self::SITE . $path) . '&strategy=' . $strategy . '&key=' . rawurlencode($api_key);
        foreach (array_keys(self::CATEGORIES) as $category) {
          $query .= '&category=' . $category;
        }
        $promises["$path|$strategy"] = $client->getAsync(self::PSI . '?' . $query, [
          'timeout' => 150,
          'headers' => ['Accept' => 'application/json'],
        ]);
      }
    }
    $now = \Drupal::time()->getRequestTime();
    foreach (Utils::settle($promises)->wait() as $id => $outcome) {
      if ($outcome['state'] !== 'fulfilled') {
        $data['errors'][$id] = self::redact($outcome['reason'] instanceof \Throwable ? $outcome['reason']->getMessage() : 'Request failed', $api_key);
        continue;
      }
      $json = json_decode((string) $outcome['value']->getBody(), TRUE);
      $result = is_array($json) ? self::result($json['lighthouseResult'] ?? [], $now) : NULL;
      if (!$result) {
        $data['errors'][$id] = self::redact((string) ($json['error']['message'] ?? 'No Lighthouse result'), $api_key);
        continue;
      }
      $data['results'][$id] = $result;
    }
    // Today's scores, one entry a day (a second pull the same day replaces
    // it), then only the last few weeks.
    $today = date('Y-m-d', $now);
    foreach ($data['results'] as $id => $result) {
      if (($result['measured'] ?? 0) >= $now - 3600) {
        $data['history'][$today][$id] = $result['scores'];
      }
    }
    ksort($data['history']);
    $data['history'] = array_slice($data['history'], -self::HISTORY_DAYS, NULL, TRUE);
    $data['lint'] = self::lint() ?? ($data['lint'] ?? NULL);
    $data['updated'] = $now;
    return $data;
  }

  /**
   * One page's result from Lighthouse's JSON, or NULL if it has no scores.
   */
  private static function result(array $lh, int $now): ?array {
    $scores = [];
    foreach (array_keys(self::CATEGORIES) as $category) {
      $score = $lh['categories'][$category]['score'] ?? NULL;
      if ($score === NULL) {
        return NULL;
      }
      $scores[$category] = (int) round($score * 100);
    }
    $audits = $lh['audits'] ?? [];
    $fails = [];
    foreach (array_keys(self::CATEGORIES) as $category) {
      foreach ($lh['categories'][$category]['auditRefs'] ?? [] as $ref) {
        $audit = $audits[$ref['id']] ?? NULL;
        // The metrics themselves are reported as figures, not as fixes.
        if (!$audit || ($ref['group'] ?? '') === 'metrics' || !isset($audit['score']) || $audit['score'] === NULL || $audit['score'] >= 0.9) {
          continue;
        }
        if (in_array($audit['scoreDisplayMode'] ?? '', ['informative', 'notApplicable', 'manual', 'error'], TRUE)) {
          continue;
        }
        $savings = (int) round((float) ($audit['details']['overallSavingsMs'] ?? $audit['metricSavings']['LCP'] ?? 0));
        if (($ref['weight'] ?? 0) <= 0 && $savings < 100) {
          continue;
        }
        preg_match('#\]\((https://[^)\s]+)\)#', (string) ($audit['description'] ?? ''), $learn);
        $fails[$ref['id']] = [
          'title' => trim(preg_replace('#[`\[\]]#', '', (string) ($audit['title'] ?? $ref['id']))),
          'category' => $category,
          'weight' => (float) ($ref['weight'] ?? 0),
          'savings' => $savings,
          'learn' => $learn[1] ?? '',
        ];
      }
    }
    return [
      'scores' => $scores,
      'metrics' => [
        'lcp' => isset($audits['largest-contentful-paint']['numericValue']) ? (int) round($audits['largest-contentful-paint']['numericValue']) : NULL,
        'cls' => isset($audits['cumulative-layout-shift']['numericValue']) ? round((float) $audits['cumulative-layout-shift']['numericValue'], 3) : NULL,
        'tbt' => isset($audits['total-blocking-time']['numericValue']) ? (int) round($audits['total-blocking-time']['numericValue']) : NULL,
      ],
      'fails' => $fails,
      'measured' => $now,
    ];
  }

  /**
   * The latest Lint run on main: its result, commit, date, link and counts.
   *
   * GitHub's public API, no key (60 requests an hour per server; this uses
   * three). NULL when GitHub can't be reached, so the last one is kept.
   */
  private static function lint(): ?array {
    $get = function (string $url): ?array {
      try {
        $response = \Drupal::httpClient()->get($url, [
          'timeout' => 30,
          'headers' => ['Accept' => 'application/vnd.github+json', 'User-Agent' => 'palefire-quality-report'],
        ]);
        $json = json_decode((string) $response->getBody(), TRUE);
        return is_array($json) ? $json : NULL;
      }
      catch (\Throwable $e) {
        return NULL;
      }
    };
    $run = $get(self::LINT_RUNS)['workflow_runs'][0] ?? NULL;
    if (!$run) {
      return NULL;
    }
    $lint = [
      'status' => (string) $run['status'],
      'conclusion' => (string) ($run['conclusion'] ?? ''),
      'sha' => substr((string) $run['head_sha'], 0, 7),
      'message' => strtok((string) ($run['head_commit']['message'] ?? ''), "\n") ?: '',
      'when' => strtotime((string) $run['updated_at']) ?: 0,
      'url' => (string) $run['html_url'],
      'counts' => [],
    ];
    // Each step posts what it read as a notice ("204 PHP files, 0 with
    // syntax errors"; .github/workflows/lint.yml).
    $job = $get((string) $run['jobs_url'])['jobs'][0]['id'] ?? NULL;
    if ($job) {
      foreach ($get('https://api.github.com/repos/lsulibraries/palefire/check-runs/' . (int) $job . '/annotations') ?? [] as $note) {
        if (($note['annotation_level'] ?? '') === 'notice' && in_array($note['title'] ?? '', ['PHP', 'Twig'], TRUE)) {
          $lint['counts'][] = (string) $note['message'];
        }
      }
    }
    return $lint;
  }

  /**
   * An error message without the key, short enough for a log line.
   */
  private static function redact(string $message, string $key): string {
    $message = str_replace([$key, rawurlencode($key)], '<key>', $message);
    $message = preg_replace('#key=[^&\s]+#', 'key=<key>', $message);
    return mb_substr(trim(preg_replace('#\s+#', ' ', $message)), 0, 200);
  }

  public static function save(array $data): void {
    \Drupal::state()->set(self::STATE, $data);
    Cache::invalidateTags([self::CACHE_TAG]);
  }

  /**
   * The template's variables for one part, or NULL before the first pull.
   */
  public static function view(string $part): ?array {
    $data = \Drupal::state()->get(self::STATE);
    if (!is_array($data) || empty($data['updated'])) {
      return NULL;
    }
    $date = fn (int $time): string => \Drupal::service('date.formatter')->format($time, 'custom', 'M j, Y');
    $view = ['updated' => $date((int) $data['updated'])];
    switch ($part) {
      case 'scores':
        $base = self::baseline($data['history'] ?? [], (int) $data['updated']);
        $view['since'] = $base ? $date(strtotime($base[0])) : NULL;
        $view['categories'] = array_values(self::CATEGORIES);
        $view['devices'] = [];
        foreach (self::STRATEGIES as $strategy => $device) {
          $rows = [];
          foreach (self::PAGES as $path => $name) {
            $result = $data['results']["$path|$strategy"] ?? NULL;
            $cells = [];
            foreach (array_keys(self::CATEGORIES) as $category) {
              $score = $result['scores'][$category] ?? NULL;
              $before = $base[1]["$path|$strategy"][$category] ?? NULL;
              $cells[] = [
                'score' => $score,
                'band' => $score === NULL ? 'none' : self::band($score),
                'change' => $score !== NULL && $before !== NULL && $score !== $before ? ($score > $before ? '+' : '−') . abs($score - $before) : '',
              ];
            }
            $rows[] = [
              'name' => $name,
              'url' => self::SITE . $path,
              'cells' => $cells,
              // A page this pull couldn't measure shows its last good result.
              'measured' => $result && $result['measured'] < (int) $data['updated'] - 3600 ? $date((int) $result['measured']) : NULL,
            ];
          }
          $view['devices'][] = ['label' => $device, 'rows' => $rows];
        }
        // Loading on a phone, the slower case: Core Web Vitals' thresholds.
        $view['speed'] = [];
        foreach (self::PAGES as $path => $name) {
          $m = $data['results']["$path|mobile"]['metrics'] ?? [];
          $view['speed'][] = [
            'name' => $name,
            'lcp' => self::metric($m['lcp'] ?? NULL, 2500, 4000, fn ($v) => number_format($v / 1000, 1) . ' s'),
            'cls' => self::metric($m['cls'] ?? NULL, 0.1, 0.25, fn ($v) => number_format($v, 2)),
            'tbt' => self::metric($m['tbt'] ?? NULL, 200, 600, fn ($v) => number_format($v) . ' ms'),
          ];
        }
        return $view;

      case 'fixes':
        // Each failing check once, with the pages and devices it fails on:
        // the most pages first, then the most weight in its score.
        $fixes = [];
        foreach ($data['results'] as $id => $result) {
          [$path, $strategy] = explode('|', $id);
          if (!isset(self::PAGES[$path])) {
            continue;
          }
          foreach ($result['fails'] ?? [] as $audit => $fail) {
            $fix = &$fixes[$audit];
            $fix ??= $fail + ['pages' => [], 'devices' => [], 'max_savings' => 0];
            $fix['pages'][$path] = self::PAGES[$path];
            $fix['devices'][$strategy] = self::STRATEGIES[$strategy];
            $fix['max_savings'] = max($fix['max_savings'], $fail['savings']);
            $fix['weight'] = max($fix['weight'], $fail['weight']);
            unset($fix);
          }
        }
        uasort($fixes, fn ($a, $b) => [count($b['pages']), $b['weight'], $b['max_savings']] <=> [count($a['pages']), $a['weight'], $a['max_savings']]);
        $view['total'] = count($fixes);
        $view['fixes'] = [];
        foreach (array_slice($fixes, 0, 10) as $fix) {
          $pages = count($fix['pages']) === count(self::PAGES) ? t('All @count pages', ['@count' => count(self::PAGES)]) : implode(', ', $fix['pages']);
          $view['fixes'][] = [
            'title' => $fix['title'],
            'category' => self::CATEGORIES[$fix['category']] ?? $fix['category'],
            'where' => $pages . ' · ' . strtolower(implode((string) t(' and '), array_values($fix['devices']))),
            'savings' => $fix['max_savings'] >= 100 ? t('Could save about @time', ['@time' => number_format($fix['max_savings'] / 1000, 1) . ' s']) : '',
            'learn' => $fix['learn'],
          ];
        }
        return $view;

      case 'checks':
        $lint = $data['lint'] ?? NULL;
        $view['lint'] = $lint ? [
          'state' => $lint['status'] !== 'completed' ? 'running' : ($lint['conclusion'] === 'success' ? 'passed' : 'failed'),
          'commit' => $lint['sha'],
          'message' => $lint['message'],
          'when' => $lint['when'] ? $date((int) $lint['when']) : '',
          'url' => $lint['url'],
          'counts' => $lint['counts'],
        ] : NULL;
        $view['errors'] = count($data['errors'] ?? []);
        $view['pages'] = count(self::PAGES);
        return $view;
    }
    return NULL;
  }

  /**
   * Lighthouse's bands: 90 and up good, 50 to 89 needs work, below poor.
   */
  private static function band(int $score): string {
    return $score >= 90 ? 'good' : ($score >= 50 ? 'fair' : 'poor');
  }

  /**
   * A metric's value in words and its band, or NULL when not measured.
   */
  private static function metric(int|float|null $value, float $good, float $poor, callable $format): ?array {
    if ($value === NULL) {
      return NULL;
    }
    return [
      'value' => $format($value),
      'band' => $value <= $good ? 'good' : ($value <= $poor ? 'fair' : 'poor'),
    ];
  }

  /**
   * The scores to compare with: the newest day at least a week old, else
   * the oldest kept, as [date, scores]; NULL with only today's.
   */
  private static function baseline(array $history, int $now): ?array {
    $today = date('Y-m-d', $now);
    $week = date('Y-m-d', $now - 7 * 86400);
    $base = NULL;
    foreach ($history as $day => $scores) {
      if ($day === $today) {
        continue;
      }
      if ($day <= $week || $base === NULL) {
        $base = [$day, $scores];
      }
    }
    return $base;
  }

}

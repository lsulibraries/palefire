<?php

declare(strict_types=1);

namespace Drupal\palefire;

use Drupal\Core\Url;

/**
 * The live broken links summary on the staff Broken Links guide page.
 *
 * A guide text paragraph that is only "[broken-links]" draws it after the
 * text (palefire_preprocess_paragraph__guide_text(),
 * includes/broken-links-report.html.twig). The figures come from the
 * linkchecker_teams_webhook module's triage service
 * (lsulibraries/linkchecker_teams_webhook), which sorts Link checker's
 * results the way Siteimprove does: confirmed broken, to review, dismissed.
 * Without that module the page says so instead of failing. The work itself
 * (recheck, dismiss, restore) stays on the triage page,
 * /admin/reports/linkchecker/triage; this is the summary staff read.
 *
 * Built by scripts/palefire_broken_links_page.php.
 */
final class BrokenLinksReport {

  /**
   * Who may see the figures: Link checker's own report permission.
   */
  public const PERMISSION = 'access broken links report';

  /**
   * The paragraph that marks where the summary goes.
   */
  public const MARKER = '#<p>\s*\[broken-links\]\s*</p>#i';

  /**
   * The triage service.
   */
  private const SERVICE = 'linkchecker_teams_webhook.triage';

  /**
   * Confirmed links listed on the page.
   */
  private const TOP = 10;

  /**
   * How long the summary is kept, in seconds. Link checker rechecks links
   * on cron, so an hour is fresh enough and keeps the page quick.
   */
  public const MAX_AGE = 3600;

  /**
   * Whether the triage module is installed.
   */
  public static function available(): bool {
    return \Drupal::hasService(self::SERVICE);
  }

  /**
   * The figures for the template, or NULL without the triage module.
   *
   * @return array|null
   *   - figures: label and value for the three lists.
   *   - reasons: bars for the To review list, by problem.
   *   - top: the confirmed links that affect the most pages: url, reason,
   *     pages (count), found (the first pages, label and url).
   *   - confirmed_more: confirmed links not listed.
   *   - certificate: links failing only because this server could not
   *     verify a certificate.
   *   - triage_url: the triage page.
   *   - updated: when the newest result was checked.
   */
  public static function view(): ?array {
    if (!self::available()) {
      return NULL;
    }
    /** @var \Drupal\linkchecker_teams_webhook\LinkTriage $triage */
    $triage = \Drupal::service(self::SERVICE);
    $triage->sync();
    $rows = $triage->rows();
    $counts = $triage->counts($rows);

    $confirmed = array_filter($rows, fn (array $row) => $row['list'] === 'confirmed');
    $review = array_filter($rows, fn (array $row) => $row['list'] === 'review');
    $own = count(array_filter($confirmed, fn (array $row) => $row['internal']));

    $figures = [
      ['label' => t('Confirmed broken'), 'value' => number_format($counts['confirmed'])],
      ['label' => t('On this site'), 'value' => number_format($own)],
      ['label' => t('To review'), 'value' => number_format($counts['review'])],
      ['label' => t('Dismissed'), 'value' => number_format($counts['dismissed'])],
    ];

    $by_reason = [];
    foreach ($review as $row) {
      $by_reason[$row['reason']] = ($by_reason[$row['reason']] ?? 0) + 1;
    }
    arsort($by_reason);
    $max = max([1, ...array_values($by_reason)]);
    $reasons = [];
    foreach (array_slice($by_reason, 0, 6, TRUE) as $reason => $count) {
      $reasons[] = [
        'label' => $reason,
        'value' => number_format($count),
        'width' => round($count / $max * 100, 1),
      ];
    }

    // rows() is already sorted by priority: pages affected, our own links
    // counting double.
    $top = array_slice($confirmed, 0, self::TOP, TRUE);
    $pages = $triage->pages(array_keys($top));
    $listed = [];
    foreach ($top as $hash => $row) {
      $found = [];
      foreach (array_slice($pages[$hash] ?? [], 0, 2) as $page) {
        $found[] = [
          'label' => $page['label'],
          'url' => $page['url'] ? $page['url']->toString() : NULL,
        ];
      }
      $listed[] = [
        'url' => $row['url'],
        'href' => preg_match('#^(https?:)?//|^/#i', $row['url']) ? $row['url'] : NULL,
        'short' => mb_strimwidth(preg_replace('#^https?://(www\.)?#i', '', $row['url']), 0, 60, '…'),
        'reason' => $row['reason'],
        'pages' => $row['pages'],
        'more' => max(0, $row['pages'] - count($found)),
        'found' => $found,
      ];
    }

    $checked = array_column($rows, 'last_check');
    return [
      'figures' => $figures,
      'reasons' => $reasons,
      'top' => $listed,
      'confirmed_more' => max(0, count($confirmed) - count($listed)),
      'certificate' => count(array_filter($rows, fn (array $row) => $row['reason'] === 'Certificate could not be verified')),
      'triage_url' => Url::fromUserInput('/admin/reports/linkchecker/triage')->toString(),
      'updated' => $checked ? \Drupal::service('date.formatter')->format((int) max($checked), 'custom', 'M j, g:i a') : NULL,
    ];
  }

}

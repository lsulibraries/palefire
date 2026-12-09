<?php

declare(strict_types=1);

namespace Drupal\palefire;

use Drupal\Core\Cache\Cache;

/**
 * Email newsletter figures from Constant Contact (scripts/palefire_newsletter_pull.php).
 *
 * Each night a drush script trades a stored refresh token for an access
 * token, reads the account's sent campaigns, their unique sends, opens,
 * clicks, bounces and unsubscribes, the links clicked in the latest issues
 * and the size of each active list, and keeps only those totals in Drupal's
 * State. No subscriber's name or address is read or kept. A guide text
 * paragraph that is only "[newsletter-stats]"
 * (palefire_preprocess_paragraph__guide_text()) draws them
 * (includes/newsletter-stats.html.twig), for staff only.
 *
 * Constant Contact may send a new refresh token with each access token, so
 * the pull writes it back to its file before doing anything else.
 */
final class NewsletterStats {

  public const STATE = 'palefire.newsletter_stats';

  public const CACHE_TAG = 'palefire_newsletter_stats';

  public const MARKER = '#<p>\s*\[newsletter-stats\]\s*</p>#i';

  private const API = 'https://api.cc.email/v3';

  private const TOKEN = 'https://authz.constantcontact.com/oauth2/default/v1/token';

  /**
   * Issues kept and shown, newest first.
   */
  private const ISSUES = 24;

  /**
   * Latest issues whose links are read.
   */
  private const LINK_ISSUES = 5;

  /**
   * Days of subscriber totals kept, for growth.
   */
  private const HISTORY_DAYS = 400;

  /**
   * Swaps the token file's refresh token for an access token.
   *
   * The file is JSON: {"client_id": "...", "refresh_token": "..."} from
   * build/newsletter-authorize.js (PKCE, so there is no client secret). The
   * new refresh token is written back at once, through a temporary file, so
   * a failure later in the pull never loses it.
   */
  public static function accessToken(string $file): string {
    $saved = is_readable($file) ? json_decode((string) file_get_contents($file), TRUE) : NULL;
    if (!is_array($saved) || empty($saved['client_id']) || empty($saved['refresh_token'])) {
      throw new \RuntimeException("$file is not a token file from build/newsletter-authorize.js.");
    }
    if (!is_writable($file) || !is_writable(dirname($file))) {
      throw new \RuntimeException("$file must be writable by this user: each refresh replaces the token in it.");
    }
    try {
      $response = \Drupal::httpClient()->post(self::TOKEN, [
        'timeout' => 30,
        'headers' => ['Accept' => 'application/json'],
        'form_params' => [
          'client_id' => $saved['client_id'],
          'refresh_token' => $saved['refresh_token'],
          'grant_type' => 'refresh_token',
        ],
      ]);
    }
    catch (\Throwable $e) {
      throw new \RuntimeException('Constant Contact refused the refresh token. Run build/newsletter-authorize.js again. (' . self::redact($e->getMessage(), $saved) . ')');
    }
    $json = json_decode((string) $response->getBody(), TRUE);
    if (empty($json['access_token'])) {
      throw new \RuntimeException('Constant Contact sent no access token.');
    }
    if (!empty($json['refresh_token']) && $json['refresh_token'] !== $saved['refresh_token']) {
      $saved['refresh_token'] = $json['refresh_token'];
      $saved['refreshed'] = date('c');
      $tmp = $file . '.tmp';
      if (file_put_contents($tmp, json_encode($saved, JSON_PRETTY_PRINT) . "\n") === FALSE) {
        throw new \RuntimeException("Could not write $tmp. The new refresh token is lost; run build/newsletter-authorize.js again.");
      }
      chmod($tmp, 0600);
      rename($tmp, $file);
    }
    return (string) $json['access_token'];
  }

  /**
   * Reads the figures. Returns the data to keep: the previous pull's history
   * with today's subscriber total added.
   */
  public static function pull(string $token): array {
    $previous = \Drupal::state()->get(self::STATE);
    $data = [
      'history' => is_array($previous['history'] ?? NULL) ? $previous['history'] : [],
      'errors' => [],
    ];
    $get = function (string $path, array $query = []) use ($token): array {
      // Constant Contact allows four requests a second.
      usleep(300000);
      $url = str_starts_with($path, '/v3/') ? 'https://api.cc.email' . $path : self::API . $path;
      $response = \Drupal::httpClient()->get($url, [
        'timeout' => 60,
        'query' => $query,
        'headers' => ['Accept' => 'application/json', 'Authorization' => 'Bearer ' . $token],
      ]);
      $json = json_decode((string) $response->getBody(), TRUE);
      return is_array($json) ? $json : [];
    };

    // Sent campaigns with their unique counts, newest first.
    $summaries = [];
    $json = $get('/reports/summary_reports/email_campaign_summaries', ['limit' => 100]);
    foreach ($json['bulk_email_campaign_summaries'] ?? [] as $row) {
      if (!empty($row['campaign_id']) && !empty($row['last_sent_date'])) {
        $summaries[$row['campaign_id']] = $row;
      }
    }
    uasort($summaries, fn ($a, $b) => strcmp((string) $b['last_sent_date'], (string) $a['last_sent_date']));
    $summaries = array_slice($summaries, 0, self::ISSUES, TRUE);

    // Their names: the campaign list, page by page, until all are found.
    $names = [];
    $path = '/emails';
    $query = ['limit' => 500];
    for ($page = 0; $page < 10 && $path && array_diff_key($summaries, $names); $page++) {
      $json = $get($path, $query);
      foreach ($json['campaigns'] ?? [] as $campaign) {
        if (!empty($campaign['campaign_id'])) {
          $names[$campaign['campaign_id']] = (string) ($campaign['name'] ?? '');
        }
      }
      $path = (string) ($json['_links']['next']['href'] ?? '');
      $query = [];
    }

    $data['issues'] = [];
    $n = 0;
    foreach ($summaries as $id => $row) {
      $counts = $row['unique_counts'] ?? [];
      $issue = [
        'name' => $names[$id] ?? '',
        'sent' => strtotime((string) $row['last_sent_date']) ?: 0,
        'sends' => (int) ($counts['sends'] ?? 0),
        'bounces' => (int) ($counts['bounces'] ?? 0),
        'opens' => (int) ($counts['opens'] ?? 0),
        'clicks' => (int) ($counts['clicks'] ?? 0),
        'optouts' => (int) ($counts['optouts'] ?? 0),
        'forwards' => (int) ($counts['forwards'] ?? 0),
        'links' => [],
      ];
      // The links people clicked in the latest few issues, by unique clicks.
      if ($n++ < self::LINK_ISSUES) {
        try {
          $activity = NULL;
          foreach ($get('/emails/' . rawurlencode($id))['campaign_activities'] ?? [] as $a) {
            if (($a['role'] ?? '') === 'primary_email') {
              $activity = (string) $a['campaign_activity_id'];
            }
          }
          if ($activity) {
            $links = $get('/reports/email_reports/' . rawurlencode($activity) . '/links');
            foreach ($links['link_click_counts'] ?? [] as $link) {
              $url = (string) ($link['link_url'] ?? $link['url'] ?? '');
              $clicks = (int) ($link['unique_clicks'] ?? $link['clicks'] ?? 0);
              if ($url !== '' && $clicks > 0) {
                $issue['links'][] = ['url' => self::cleanUrl($url), 'clicks' => $clicks];
              }
            }
            usort($issue['links'], fn ($a, $b) => $b['clicks'] <=> $a['clicks']);
            $issue['links'] = array_slice($issue['links'], 0, 8);
          }
        }
        catch (\Throwable $e) {
          $data['errors'][] = 'Links for "' . $issue['name'] . '": ' . self::redact($e->getMessage());
        }
      }
      $data['issues'][] = $issue;
    }

    // Active lists and their members (a contact on two lists counts twice).
    $data['lists'] = [];
    try {
      $json = $get('/contact_lists', ['include_membership_count' => 'active', 'status' => 'active', 'limit' => 500]);
      foreach ($json['lists'] ?? [] as $list) {
        if (isset($list['membership_count'])) {
          $data['lists'][] = ['name' => (string) ($list['name'] ?? ''), 'members' => (int) $list['membership_count']];
        }
      }
      usort($data['lists'], fn ($a, $b) => $b['members'] <=> $a['members']);
    }
    catch (\Throwable $e) {
      $data['errors'][] = 'Lists: ' . self::redact($e->getMessage());
      $data['lists'] = is_array($previous['lists'] ?? NULL) ? $previous['lists'] : [];
    }

    $now = \Drupal::time()->getRequestTime();
    if ($data['lists']) {
      $data['history'][date('Y-m-d', $now)] = array_column($data['lists'], 'members', 'name');
      ksort($data['history']);
      $data['history'] = array_slice($data['history'], -self::HISTORY_DAYS, NULL, TRUE);
    }
    $data['updated'] = $now;
    return $data;
  }

  public static function save(array $data): void {
    \Drupal::state()->set(self::STATE, $data);
    Cache::invalidateTags([self::CACHE_TAG]);
  }

  /**
   * The template's variables, or NULL before the first pull.
   */
  public static function view(): ?array {
    $data = \Drupal::state()->get(self::STATE);
    if (!is_array($data) || empty($data['updated'])) {
      return NULL;
    }
    $date = fn (int $time, string $f = 'M j, Y'): string => \Drupal::service('date.formatter')->format($time, 'custom', $f);
    $pct = fn (int $part, int $whole): ?float => $whole > 0 ? round(100 * $part / $whole, 1) : NULL;
    $now = (int) $data['updated'];

    // The last 12 months, rates over delivered emails (sent less bounced),
    // as Constant Contact counts them.
    $year = array_filter($data['issues'] ?? [], fn ($i) => $i['sent'] >= $now - 365 * 86400);
    $sum = fn (string $key): int => array_sum(array_column($year, $key));
    $delivered = $sum('sends') - $sum('bounces');
    $figures = [
      ['label' => t('Issues sent'), 'value' => number_format(count($year))],
      ['label' => t('Emails delivered'), 'value' => number_format($delivered)],
      ['label' => t('Click rate'), 'value' => self::rate($pct($sum('clicks'), $delivered))],
      ['label' => t('Clicks per open'), 'value' => self::rate($pct($sum('clicks'), $sum('opens')))],
      ['label' => t('Open rate'), 'value' => self::rate($pct($sum('opens'), $delivered))],
      ['label' => t('Unsubscribed'), 'value' => number_format($sum('optouts'))],
    ];

    $issues = [];
    foreach ($data['issues'] ?? [] as $i) {
      $d = $i['sends'] - $i['bounces'];
      $issues[] = [
        'name' => $i['name'] !== '' ? $i['name'] : t('Untitled issue'),
        'date' => $i['sent'] ? $date((int) $i['sent']) : '',
        'delivered' => number_format($d),
        'clicks' => self::rate($pct($i['clicks'], $d)),
        'opens' => self::rate($pct($i['opens'], $d)),
        'optouts' => number_format($i['optouts']),
        'links' => array_map(fn ($l) => ['url' => $l['url'], 'label' => self::linkLabel($l['url']), 'clicks' => number_format($l['clicks'])], $i['links'] ?? []),
      ];
    }

    // Each list's size now and its change since about 30 days ago.
    $history = $data['history'] ?? [];
    $base = NULL;
    foreach ($history as $day => $counts) {
      if ($day <= date('Y-m-d', $now - 30 * 86400)) {
        $base = [$day, $counts];
      }
    }
    $lists = [];
    foreach ($data['lists'] ?? [] as $list) {
      $before = $base[1][$list['name']] ?? NULL;
      $change = $before === NULL ? '' : ($list['members'] >= $before ? '+' : '−') . number_format(abs($list['members'] - $before));
      $lists[] = ['name' => $list['name'], 'members' => number_format($list['members']), 'change' => $change];
    }

    return [
      'updated' => $date($now),
      'figures' => $figures,
      'issues' => $issues,
      'latest' => array_values(array_filter($issues, fn ($i) => $i['links']))[0] ?? NULL,
      'lists' => $lists,
      'since' => $base ? $date((int) strtotime($base[0])) : NULL,
      'errors' => count($data['errors'] ?? []),
    ];
  }

  private static function rate(?float $value): string {
    return $value === NULL ? '–' : number_format($value, 1) . '%';
  }

  /**
   * A link without its tracking query (utm_*), so the same page counts once.
   */
  private static function cleanUrl(string $url): string {
    $parts = parse_url($url);
    if (!$parts || empty($parts['host'])) {
      return $url;
    }
    parse_str($parts['query'] ?? '', $query);
    $query = array_filter($query, fn ($k) => !str_starts_with((string) $k, 'utm_'), ARRAY_FILTER_USE_KEY);
    return ($parts['scheme'] ?? 'https') . '://' . $parts['host'] . ($parts['path'] ?? '') . ($query ? '?' . http_build_query($query) : '');
  }

  /**
   * A link's host and path, short, for the table.
   */
  private static function linkLabel(string $url): string {
    $label = preg_replace('#^https?://(www\.)?#', '', $url);
    return mb_strlen($label) > 60 ? mb_substr($label, 0, 59) . '…' : $label;
  }

  /**
   * An error message without tokens, short enough for a log line.
   */
  private static function redact(string $message, array $saved = []): string {
    foreach (array_filter([$saved['refresh_token'] ?? '', $saved['client_id'] ?? '']) as $secret) {
      $message = str_replace($secret, '<token>', $message);
    }
    $message = preg_replace('#(Bearer|refresh_token=)\s*[^&\s"]+#', '$1 <token>', $message);
    return mb_substr(trim(preg_replace('#\s+#', ' ', $message)), 0, 200);
  }

}

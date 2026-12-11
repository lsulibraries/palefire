<?php

declare(strict_types=1);

namespace Drupal\palefire;

use Drupal\paragraphs\ParagraphInterface;

/**
 * Day by day as a year planner: a row for each month, a column for each day.
 *
 * A guide text paragraph that is only "[day-grid]" or "[day-grid:2026]"
 * (the year of the first entry; the year the page was made when left out)
 * draws the grid after its text (includes/day-grid.html.twig,
 * css/day-grid.css, js/day-grid.js). Its data is the other text blocks in
 * the same guide section whose headings start with a date:
 *
 *   Fri Dec 11: One soft backdrop behind every panel
 *   Tue Oct 13 to Wed Oct 14: Modular pages
 *
 * The grid replaces them: palefire_preprocess_field() leaves those blocks
 * out of a section that has the marker (dropEntries()), and each day's
 * entries are printed in that day's popover instead, newest first.
 *
 * Headings carry no year, so a month earlier than the one before it starts
 * the next year, as the guide scripts count their weeks. The log is written
 * oldest first; the grid shows the months from the newest to the oldest,
 * and only those from the first entry to the last.
 */
final class DayGrid {

  /**
   * The paragraph that draws the grid.
   */
  public const MARKER = '#<p>\s*\[day-grid(?::(\d{4}))?\]\s*</p>#i';

  /**
   * A dated heading: the first day, an optional last day, then the title.
   */
  public const HEADING = '/^[A-Z][a-z]{2} ([A-Z][a-z]{2}) (\d{1,2})(?: to [A-Z][a-z]{2} ([A-Z][a-z]{2}) (\d{1,2}))?:\s*(.+)$/';

  /**
   * Heat steps for a day's fill, by its number of changes.
   */
  private const LEVELS = 4;

  /**
   * Whether a paragraph is a dated guide text, one day of a log.
   */
  public static function isEntry(mixed $paragraph): bool {
    return $paragraph instanceof ParagraphInterface
      && $paragraph->bundle() === 'guide_text'
      && preg_match(self::HEADING, trim((string) $paragraph->get('field_block_title')->value)) === 1;
  }

  /**
   * Leaves the dated blocks out of a guide section whose grid draws them.
   *
   * @param array $variables
   *   A field_guide_blocks field's template variables.
   */
  public static function dropEntries(array &$variables): void {
    $paragraphs = [];
    $grid = FALSE;
    foreach ($variables['items'] ?? [] as $delta => $item) {
      $paragraph = $item['content']['#paragraph'] ?? NULL;
      $paragraphs[$delta] = $paragraph;
      $grid = $grid || ($paragraph instanceof ParagraphInterface
        && $paragraph->bundle() === 'guide_text'
        && preg_match(self::MARKER, (string) $paragraph->get('field_block_body')->value));
    }
    if (!$grid) {
      return;
    }
    foreach ($paragraphs as $delta => $paragraph) {
      if (self::isEntry($paragraph)) {
        unset($variables['items'][$delta]);
      }
    }
  }

  /**
   * Reads a dated heading.
   *
   * @return array{0: int, 1: int, 2: int, 3: int, 4: string}|null
   *   Start month and day, end month and day, and the title; NULL when the
   *   heading has no date.
   */
  public static function heading(string $heading): ?array {
    if (!preg_match(self::HEADING, trim($heading), $m)) {
      return NULL;
    }
    $month = self::month($m[1]);
    $end_month = isset($m[3]) && $m[3] !== '' ? self::month($m[3]) : $month;
    if (!$month || !$end_month) {
      return NULL;
    }
    $end_day = isset($m[4]) && $m[4] !== '' ? (int) $m[4] : (int) $m[2];
    return [$month, (int) $m[2], $end_month, $end_day, trim($m[5])];
  }

  /**
   * The grid for the section that holds the marker's paragraph.
   *
   * @param \Drupal\paragraphs\ParagraphInterface $paragraph
   *   The guide text with the marker.
   * @param int $year
   *   The year of the first dated entry.
   *
   * @return array|null
   *   The template's variables, or NULL when the section has no dated block.
   */
  public static function build(ParagraphInterface $paragraph, int $year): ?array {
    $section = $paragraph->getParentEntity();
    if (!$section instanceof ParagraphInterface || !$section->hasField('field_guide_blocks')) {
      return NULL;
    }
    $entries = [];
    foreach ($section->get('field_guide_blocks')->referencedEntities() as $block) {
      if (!self::isEntry($block)) {
        continue;
      }
      $body = $block->get('field_block_body');
      $entries[] = [
        'read' => self::heading((string) $block->get('field_block_title')->value),
        'changes' => preg_match_all('#<li\b#i', (string) $body->value),
        'body' => [
          '#type' => 'processed_text',
          '#text' => (string) $body->value,
          '#format' => (string) $body->format,
        ],
      ];
    }
    return self::grid($entries, $year);
  }

  /**
   * Lays out the months and days for a list of read headings.
   *
   * @param array $entries
   *   Each: read (from heading()), changes (its number of list items) and
   *   body (what the popover prints), oldest first, as the log is written.
   * @param int $year
   *   The year of the first entry.
   */
  public static function grid(array $entries, int $year): ?array {
    $days = [];
    $last_month = 0;
    $total = 0;
    foreach ($entries as $entry) {
      [$month, $day, $end_month, $end_day, $title] = $entry['read'];
      if ($month < $last_month) {
        $year++;
      }
      $start = \DateTimeImmutable::createFromFormat('!Y-n-j', "$year-$month-$day");
      $end_year = $end_month < $month ? $year + 1 : $year;
      $end = \DateTimeImmutable::createFromFormat('!Y-n-j', "$end_year-$end_month-$end_day");
      if (!$start) {
        continue;
      }
      if (!$end || $end < $start || $start->diff($end)->days > 31) {
        $end = $start;
      }
      $shown = [
        'title' => $title,
        'span' => $start != $end ? $start->format('M j') . ' to ' . $end->format('M j') : '',
        'body' => $entry['body'],
      ];
      for ($d = $start; $d <= $end; $d = $d->modify('+1 day')) {
        $key = $d->format('Y-m-d');
        $days[$key] ??= ['changes' => 0, 'entries' => []];
        $days[$key]['changes'] += $entry['changes'];
        // Newest first within the day too.
        array_unshift($days[$key]['entries'], $shown);
      }
      $last_month = $end_month;
      $year = $end_year;
      $total += $entry['changes'];
    }
    if (!$days) {
      return NULL;
    }
    ksort($days);
    $most = max(array_column($days, 'changes')) ?: 1;
    $first = new \DateTimeImmutable(substr((string) array_key_first($days), 0, 7) . '-01');
    $last = new \DateTimeImmutable(substr((string) array_key_last($days), 0, 7) . '-01');
    $months = [];
    $year_shown = NULL;
    for ($m = $last; $m >= $first; $m = $m->modify('-1 month')) {
      $cells = [];
      for ($d = 1; $d <= (int) $m->format('t'); $d++) {
        $date = $m->setDate((int) $m->format('Y'), (int) $m->format('n'), $d);
        $info = $days[$date->format('Y-m-d')] ?? NULL;
        $cell = [
          'day' => $d,
          'weekday' => $date->format('D'),
          'sunday' => $date->format('N') === '7',
        ];
        if ($info) {
          $cell += [
            'date' => $date->format('Y-m-d'),
            'label' => $date->format('l, F j, Y'),
            'changes' => $info['changes'],
            'level' => $info['changes'] ? max(1, (int) ceil(self::LEVELS * log(1 + $info['changes']) / log(1 + $most))) : 1,
            'entries' => $info['entries'],
          ];
        }
        $cells[] = $cell;
      }
      $months[] = [
        'name' => $m->format('M'),
        'full' => $m->format('F Y'),
        'number' => (int) $m->format('n'),
        // The year beside the first month shown and wherever it changes.
        'year' => $year_shown !== $m->format('Y') ? $m->format('Y') : '',
        'days' => $cells,
      ];
      $year_shown = $m->format('Y');
    }
    return [
      'months' => $months,
      'working_days' => count($days),
      'changes' => $total,
      'from' => (new \DateTimeImmutable((string) array_key_first($days)))->format('M j, Y'),
      'to' => (new \DateTimeImmutable((string) array_key_last($days)))->format('M j, Y'),
    ];
  }

  /**
   * A month number from its three-letter name.
   */
  private static function month(string $name): int {
    $i = array_search(strtolower($name), ['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec'], TRUE);
    return $i === FALSE ? 0 : $i + 1;
  }

}

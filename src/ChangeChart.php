<?php

declare(strict_types=1);

namespace Drupal\palefire;

/**
 * Changes by week: a stacked bar for each week, one color per kind of work.
 *
 * A guide text paragraph that is only "[change-chart]" turns the first table
 * after it in the same block into the chart (includes/change-chart.html.twig,
 * css/change-chart.css, js/change-chart.js). The table is the chart's data
 * and stays under it, folded, as the numbers. Its header row names the
 * kinds of work after a first cell for the week and before an optional last
 * "All" column; each body row is a week, its label first, then a count per
 * kind:
 *
 *   Week of | New features | Design | … | All
 *   Nov 16  | 20           | 15     | … | 70
 *
 * "[change-chart:pie]" draws the same table as a ring of each kind's share,
 * with a choice of week (includes/change-pie.html.twig), all weeks first.
 *
 * Colors follow a kind's place in the header (seven slots), so the script
 * that writes the table keeps its kinds in a fixed order. The Palefire
 * Redesign Project guide writes it from its Day by day log
 * (scripts/palefire_guide_palefire_redesign.php).
 */
final class ChangeChart {

  /**
   * The paragraph that draws the chart.
   */
  public const MARKER = '#<p>\s*\[change-chart(?::(pie))?\]\s*</p>#i';

  /**
   * Color slots (change-chart.scss); a kind past the last is not drawn.
   */
  public const SLOTS = 7;

  /**
   * Takes the chart's table out of a text that had the marker.
   *
   * @param string $text
   *   The text after the marker.
   *
   * @return array{0: ?array, 1: string}
   *   The data (kinds, weeks) or NULL when there is no usable table, and the
   *   text without the table.
   */
  public static function parse(string $text): array {
    if (!preg_match('#<table\b[^>]*>.*?</table>#is', $text, $table, PREG_OFFSET_CAPTURE)) {
      return [NULL, $text];
    }
    preg_match_all('#<tr\b[^>]*>(.*?)</tr>#is', $table[0][0], $rows);
    $kinds = [];
    $weeks = [];
    $all = FALSE;
    foreach ($rows[1] as $row) {
      preg_match_all('#<t([hd])\b[^>]*>(.*?)</t\1>#is', $row, $cells);
      $values = array_map([self::class, 'plain'], $cells[2]);
      if (count($values) < 2) {
        continue;
      }
      if (!$kinds) {
        array_shift($values);
        $all = strcasecmp((string) end($values), 'All') === 0;
        $kinds = $all ? array_slice($values, 0, -1) : $values;
        $kinds = array_slice($kinds, 0, self::SLOTS);
        continue;
      }
      $label = array_shift($values);
      $counts = [];
      foreach ($kinds as $i => $kind) {
        $counts[] = max(0, (int) preg_replace('/\D/', '', $values[$i] ?? '0'));
      }
      $weeks[] = ['label' => $label, 'counts' => $counts];
    }
    if (!$kinds || !$weeks) {
      return [NULL, $text];
    }
    $text = substr_replace($text, '', $table[0][1], strlen($table[0][0]));
    return [['kinds' => $kinds, 'weeks' => $weeks], $text];
  }

  /**
   * Everything the template needs.
   *
   * @param array $data
   *   From parse().
   *
   * @return array{kinds: array, weeks: array, total: int, many: bool}
   *   The kinds (label, slot, total), the weeks (label, month, day,
   *   month_start, total, height as a percent of the busiest week, tight (too
 *   short in Count for gaps between segments), segments
   *   with slot, label and count, summary for screen readers), the number of
   *   changes in all, and whether there are enough weeks to thin the labels.
   */
  public static function view(array $data): array {
    $max = 1;
    foreach ($data['weeks'] as $week) {
      $max = max($max, array_sum($week['counts']));
    }
    $kinds = [];
    foreach ($data['kinds'] as $i => $label) {
      $kinds[$i] = ['label' => $label, 'slot' => $i + 1, 'total' => 0];
    }
    $weeks = [];
    $month = '';
    foreach ($data['weeks'] as $week) {
      $total = array_sum($week['counts']);
      $segments = [];
      $words = [];
      foreach ($week['counts'] as $i => $count) {
        $kinds[$i]['total'] += $count;
        if ($count > 0) {
          $segments[] = ['slot' => $i + 1, 'label' => $kinds[$i]['label'], 'count' => $count];
          $words[] = $kinds[$i]['label'] . ' ' . $count;
        }
      }
      // "Nov 16": the month over the day, the month only where it changes.
      $parts = preg_split('/\s+/', trim($week['label']), 2);
      $week_month = count($parts) === 2 ? $parts[0] : '';
      $weeks[] = [
        'label' => $week['label'],
        'month' => $week_month,
        'day' => $parts[count($parts) - 1],
        'month_start' => $week_month !== '' && $week_month !== $month,
        'total' => $total,
        'height' => round($total / $max * 100, 2),
        // Too short in Count for each segment to keep its gap (about 6px a
        // segment on the 13rem plot): the gaps go, the colors stay.
        'tight' => $total > 0 && $total / $max * 208 < count($segments) * 6,
        'segments' => $segments,
        'words' => $words,
      ];
      $month = $week_month ?: $month;
    }
    return [
      'kinds' => array_values($kinds),
      'weeks' => $weeks,
      'total' => array_sum(array_column($kinds, 'total')),
      'many' => count($weeks) > 16,
    ];
  }

  /**
   * The same counts as a ring of shares, with a choice of week.
   *
   * @param array $data
   *   From parse().
   *
   * @return array{kinds: array, options: array, total: int}
   *   The kinds (label, slot); the choices, all weeks first, then each week
   *   with changes, newest first (value, label, total, slices: count,
   *   percent, dash and offset on a ring 100 long, each slice a hair short
   *   so the page color parts them); and the changes in all.
   */
  public static function pie(array $data): array {
    $choices = [['value' => 'all', 'label' => 'All weeks', 'counts' => array_fill(0, count($data['kinds']), 0)]];
    foreach ($data['weeks'] as $week) {
      foreach ($week['counts'] as $i => $count) {
        $choices[0]['counts'][$i] += $count;
      }
    }
    foreach (array_reverse($data['weeks']) as $week) {
      if (array_sum($week['counts']) > 0) {
        $choices[] = ['value' => $week['label'], 'label' => 'Week of ' . $week['label'], 'counts' => $week['counts']];
      }
    }
    $options = [];
    foreach ($choices as $choice) {
      $total = array_sum($choice['counts']);
      $offset = 0.0;
      $slices = [];
      foreach ($choice['counts'] as $count) {
        $share = $total ? $count / $total * 100 : 0;
        $slices[] = [
          'count' => $count,
          'percent' => (int) round($share),
          'dash' => $count ? round(max(0.0, $share - 0.6), 2) : 0,
          'offset' => round($offset, 2),
        ];
        $offset += $share;
      }
      $options[] = ['value' => $choice['value'], 'label' => $choice['label'], 'total' => $total, 'slices' => $slices];
    }
    $kinds = [];
    foreach ($data['kinds'] as $i => $label) {
      $kinds[] = ['label' => $label, 'slot' => $i + 1];
    }
    return ['kinds' => $kinds, 'options' => $options, 'total' => $options[0]['total']];
  }

  /**
   * Six made-up weeks for the style guide's Charts plate.
   *
   * @param bool $pie
   *   TRUE for the ring, FALSE for the bars.
   *
   * @return array
   *   As pie() or view().
   */
  public static function sample(bool $pie = FALSE): array {
    $rows = [
      'Nov 2' => [5, 2, 0, 0, 0, 1, 1],
      'Nov 9' => [10, 16, 1, 1, 1, 4, 6],
      'Nov 16' => [24, 40, 12, 2, 3, 15, 6],
      'Nov 23' => [2, 9, 4, 0, 0, 2, 1],
      'Nov 30' => [10, 32, 8, 7, 2, 9, 10],
      'Dec 7' => [20, 58, 19, 8, 5, 22, 15],
    ];
    $weeks = [];
    foreach ($rows as $label => $counts) {
      $weeks[] = ['label' => (string) $label, 'counts' => $counts];
    }
    $data = [
      'kinds' => ['New features', 'Design', 'Fixes', 'Speed', 'Accessibility', 'Content', 'Staff tools and records'],
      'weeks' => $weeks,
    ];
    return $pie ? self::pie($data) : self::view($data);
  }

  /**
   * A cell's words, without markup.
   */
  private static function plain(string $html): string {
    return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
  }

}

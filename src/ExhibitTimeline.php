<?php

declare(strict_types=1);

namespace Drupal\palefire;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\paragraphs\ParagraphInterface;

/**
 * An exhibition's timeline: every dated entry in date order.
 *
 * Entries get a date from field_entry_date (exhibit_entry, made by
 * palefire_exhibit_setup.php): "1953", "1953-06", "1953-06-20", or a range
 * with a slash ("1953-06-20/1953-06-22", "1941/1945"). A gallery set to
 * Display "timeline" draws the dated entries of all its sibling galleries,
 * whatever gallery each is in (includes/exhibit-timeline.html.twig,
 * scss/exhibit-timeline.scss). Each event links to its entry's heading, so
 * js/exhibition.js opens that gallery, or the entry in a wall's object view.
 *
 * One list, read top to bottom: events in date order on a hairline spine,
 * grouped by decade, a filled dot for an entry with a picture or clip and a
 * ring for text only, each naming its gallery. From a 48rem container the
 * decade stands in a column at the left (scss/exhibit-timeline.scss).
 *
 * The same events also go to the page as JSON (browse()), for the browse
 * view js/exhibit-timeline.js draws over the list: a lane per gallery at
 * true time scale, and one event at a time on a stage beneath it.
 */
final class ExhibitTimeline {

  private const MONTHS = [1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

  /**
   * Reads a date value.
   *
   * @return array{start: int[], end: ?int[], iso: string, label: string}|null
   *   start and end as [year, month, day] (0 for a missing part), iso the
   *   start for <time datetime>, label as shown ("June 20–22, 1953").
   */
  public static function parse(?string $raw): ?array {
    $raw = trim((string) $raw);
    if ($raw === '') {
      return NULL;
    }
    $parts = array_map('trim', explode('/', $raw, 2));
    $start = self::point($parts[0]);
    if (!$start) {
      return NULL;
    }
    $end = isset($parts[1]) ? self::point($parts[1]) : NULL;
    if ($end && self::decimal($end, TRUE) <= self::decimal($start)) {
      $end = NULL;
    }
    $iso = sprintf('%04d', $start[0]) . ($start[1] ? sprintf('-%02d', $start[1]) . ($start[2] ? sprintf('-%02d', $start[2]) : '') : '');
    return ['start' => $start, 'end' => $end, 'iso' => $iso, 'label' => self::label($start, $end)];
  }

  /**
   * "1953", "1953-06" or "1953-06-20" as [year, month, day].
   */
  private static function point(string $value): ?array {
    if (!preg_match('/^(\d{4})(?:-(\d{1,2})(?:-(\d{1,2}))?)?$/', $value, $m)) {
      return NULL;
    }
    $y = (int) $m[1];
    $mo = isset($m[2]) ? (int) $m[2] : 0;
    $d = isset($m[3]) ? (int) $m[3] : 0;
    if ($mo > 12 || $d > 31 || ($d && !$mo)) {
      return NULL;
    }
    return [$y, $mo, $d];
  }

  /**
   * A point as a decimal year; $end takes the end of a month or year.
   */
  private static function decimal(array $p, bool $end = FALSE): float {
    [$y, $m, $d] = $p;
    if (!$m) {
      return $y + ($end ? 0.999 : 0);
    }
    if (!$d) {
      return $y + ($m - 1 + ($end ? 0.999 : 0)) / 12;
    }
    return $y + ($m - 1) / 12 + ($d - 1) / 372;
  }

  /**
   * The shown date: "1953", "June 1953", "June 20, 1953", "June 20–22,
   * 1953", "October–December 1961", "1941–1945", "March 28 – April 2, 1960".
   */
  private static function label(array $s, ?array $e): string {
    $one = function (array $p, bool $year = TRUE): string {
      [$y, $m, $d] = $p;
      $text = $m ? self::MONTHS[$m] . ($d ? " $d" : '') : '';
      if ($year) {
        $text .= $m ? ($d ? ", $y" : " $y") : (string) $y;
      }
      return $text;
    };
    if (!$e) {
      return $one($s);
    }
    if ($s[0] !== $e[0] || !$s[1] || !$e[1]) {
      // Across years, or years only.
      return ($s[1] && $e[1]) ? $one($s) . ' – ' . $one($e) : $s[0] . '–' . $e[0];
    }
    if ($s[1] === $e[1] && $s[2] && $e[2]) {
      return self::MONTHS[$s[1]] . " {$s[2]}–{$e[2]}, {$s[0]}";
    }
    if (!$s[2] && !$e[2]) {
      return self::MONTHS[$s[1]] . '–' . self::MONTHS[$e[1]] . " {$s[0]}";
    }
    return $one($s, FALSE) . ' – ' . $one($e);
  }

  /**
   * The timeline for a gallery set to Display "timeline".
   *
   * @return array|null
   *   NULL when no sibling gallery has a dated entry. Else:
   *   - strands: ['title', 'anchor'] per gallery with dated entries, in
   *     page order.
   *   - events: in date order, each ['anchor', 'title', 'label', 'iso',
   *     'strand' (the gallery's title), 'row' (its index in strands),
   *     'media' (a picture or clip), 'audio', 'thumb'
   *     (_palefire_exhibit_image() values or NULL), 'link' (a picture,
   *     clip or biography's card: the event links to its entry), 'summary'
   *     (a card's summary or opening sentence), 'text' (an entry with no
   *     picture, clip or card: its biography and text blocks as a render
   *     array, shown in place; it has no link), 'index'].
   *   - decades: ['label' ("1950s"), 'events'].
   *   - rooms: the galleries a visitor walks through (every sibling but a
   *     Display “Timeline context” one), ['title', 'anchor', 'number'],
   *     for the links under the map.
   *   A strand and its events from a “Timeline context” gallery carry
   *   'context': the muted background lane, with no link (the gallery is
   *   not on the page) and its words shown in place.
   *   - json: the browse view's data (see browse()), as a JSON string
   *     safe inside <script type="application/json">.
   */
  public static function build(ParagraphInterface $page, CacheableMetadata $cache): ?array {
    $node = $page->getParentEntity();
    if (!$node || !$node->hasField('field_scroll_section')) {
      return NULL;
    }
    $cache->addCacheableDependency($node);
    $strands = [];
    $events = [];
    $rooms = [];
    foreach ($node->get('field_scroll_section')->referencedEntities() as $gallery) {
      if ($gallery->id() === $page->id() || $gallery->bundle() !== 'exhibit_page' || !$gallery->isPublished() || !$gallery->hasField('field_guide_blocks')) {
        continue;
      }
      // Display “Timeline context”: not a room, its entries the muted
      // background lane (_palefire_exhibit_context()).
      $context = _palefire_exhibit_context($gallery);
      if (!$context) {
        $rooms[] = [
          'title' => trim((string) $gallery->get('field_section_title')->value),
          'anchor' => $gallery->hasField('field_section_anchor') ? trim((string) $gallery->get('field_section_anchor')->value) : '',
        ];
      }
      $row = NULL;
      // The period an event falls in: the last sub-gallery heading above it
      // ("The lawsuits, 1946–1953").
      $period = '';
      foreach ($gallery->get('field_guide_blocks')->referencedEntities() as $entry) {
        if ($entry->bundle() !== 'exhibit_entry' || !$entry->isPublished() || !$entry->hasField('field_entry_date')) {
          continue;
        }
        $date = self::parse($entry->get('field_entry_date')->value);
        if (!$date) {
          if (self::isHeading($entry)) {
            $period = trim((string) $entry->get('field_block_title')->value);
          }
          continue;
        }
        if ($row === NULL) {
          $title = trim((string) $gallery->get('field_section_title')->value);
          $anchor = $gallery->hasField('field_section_anchor') ? trim((string) $gallery->get('field_section_anchor')->value) : '';
          $row = count($strands);
          $strands[] = ['title' => $title, 'anchor' => $anchor, 'context' => $context];
        }
        [$media, $audio, $thumb, $text, $picture] = self::media($entry, $cache);
        $title = trim((string) $entry->get('field_block_title')->value);
        // A life with a biography's card: a link to it, its name and summary
        // (or opening sentence) here, the life read in its gallery.
        $card = _palefire_exhibit_bio_card($entry, $title);
        $events[] = [
          'anchor' => _palefire_exhibit_entry_anchor($entry),
          'title' => $card ? $card['name'] : $title,
          // A context entry is not on the page: nothing to open.
          'link' => !$context && ($media || $card),
          'context' => $context,
          'summary' => $card ? ($card['summary'] ?: $card['opening']) : '',
          'label' => $date['label'],
          'iso' => $date['iso'],
          'strand' => $strands[$row]['title'],
          'row' => $row,
          'start' => self::decimal($date['start']),
          'end' => $date['end'] ? self::decimal($date['end'], TRUE) : self::decimal($date['start'], TRUE),
          'range' => (bool) $date['end'],
          'period' => $period,
          'excerpt' => $card ? ($card['summary'] ?: $card['opening']) : self::excerpt($entry),
          'picture' => $picture,
          'media' => $media,
          'audio' => $audio,
          'thumb' => $thumb,
          // Text only: read on the timeline itself, not opened.
          'text' => !$context && ($media || $card) ? NULL : $text,
        ];
      }
    }
    if (!$events) {
      return NULL;
    }
    // Date order; a tie keeps the page order.
    $order = array_keys($events);
    usort($order, fn ($a, $b) => [$events[$a]['start'], $a] <=> [$events[$b]['start'], $b]);

    $out = [];
    $decades = [];
    $browse = [];
    foreach ($order as $i => $key) {
      $e = $events[$key];
      $decade = (int) (floor($e['start'] / 10) * 10) . 's';
      $browse[] = self::browse($e);
      unset($e['start'], $e['end'], $e['range'], $e['period'], $e['excerpt'], $e['picture']);
      $e['index'] = $i;
      $out[] = $e;
      if (!$decades || end($decades)['label'] !== $decade) {
        $decades[] = ['label' => $decade, 'events' => []];
      }
      $decades[array_key_last($decades)]['events'][] = $e;
    }

    // The rooms, numbered as js/exhibition.js numbers the galleries (the
    // timeline, the map, takes no number).
    foreach ($rooms as $k => &$room) {
      $room['number'] = sprintf('%02d', $k + 1);
    }
    unset($room);

    return [
      'strands' => $strands,
      'events' => $out,
      'decades' => $decades,
      'rooms' => array_values(array_filter($rooms, fn ($room) => $room['anchor'] !== '' && $room['title'] !== '')),
      'json' => json_encode([
        'strands' => array_map(fn ($s) => ['title' => $s['title'], 'context' => $s['context']], $strands),
        'events' => $browse,
      ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION),
    ];
  }

  /**
   * One event for the browse view (js/exhibit-timeline.js).
   *
   * a, b: start and end as decimal years (a point runs to the end of its
   * day, month or year); range: a span with a slash; row: its gallery's
   * lane; clips: how many clips; image: the stage's picture or NULL.
   */
  private static function browse(array $e): array {
    $image = $e['picture'];
    return [
      'anchor' => $e['anchor'],
      'title' => $e['title'],
      'label' => $e['label'],
      'iso' => $e['iso'],
      'row' => $e['row'],
      'context' => $e['context'],
      'link' => $e['link'],
      'a' => round($e['start'], 5),
      'b' => round($e['end'], 5),
      'range' => $e['range'],
      'period' => $e['period'],
      'text' => $e['excerpt'],
      'media' => $e['media'],
      'clips' => $e['audio'],
      'image' => $image ? [
        'src' => $image['src'],
        'srcset' => $image['srcset'],
        'sizes' => $image['sizes'],
        'width' => $image['width'],
        'height' => $image['height'],
        'alt' => $image['alt'],
      ] : NULL,
    ];
  }

  /**
   * An undated entry that heads a sub-gallery on a wall: a heading, maybe
   * text, but no picture, clip, biography or summary (_palefire_exhibit_wall()).
   */
  private static function isHeading(ParagraphInterface $entry): bool {
    if (trim((string) $entry->get('field_block_title')->value) === '') {
      return FALSE;
    }
    foreach (['field_entry_bio', 'field_entry_summary'] as $field) {
      if ($entry->hasField($field) && trim(strip_tags((string) $entry->get($field)->value)) !== '') {
        return FALSE;
      }
    }
    foreach ($entry->get('field_guide_blocks')->referencedEntities() as $block) {
      if ($block->isPublished() && in_array($block->bundle(), ['exhibit_figure', 'exhibit_gallery', 'exhibit_audio'], TRUE)) {
        return FALSE;
      }
    }
    return TRUE;
  }

  /**
   * An event's words for the stage: its opening sentence or two, plain.
   */
  private static function excerpt(ParagraphInterface $entry): string {
    $text = _palefire_exhibit_summary($entry);
    if ($text === '' && $entry->hasField('field_entry_bio')) {
      $text = _palefire_plain_excerpt((string) $entry->get('field_entry_bio')->value, 200);
    }
    return $text;
  }

  /**
   * Whether an entry has a picture or a clip, how many clips, its first
   * picture (for the card), its words (biography and text blocks, as a
   * render array) and its first picture at the browse view's stage size,
   * as [media, audio, thumb, text, picture].
   */
  private static function media(ParagraphInterface $entry, CacheableMetadata $cache): array {
    $audio = 0;
    $item = NULL;
    $text = [];
    $add = function ($field) use (&$text): void {
      if (!$field->isEmpty() && trim(strip_tags((string) $field->value)) !== '') {
        $text[] = ['#type' => 'processed_text', '#text' => $field->value, '#format' => $field->format];
      }
    };
    if ($entry->hasField('field_entry_bio')) {
      $add($entry->get('field_entry_bio'));
    }
    foreach ($entry->get('field_guide_blocks')->referencedEntities() as $block) {
      if (!$block->isPublished()) {
        continue;
      }
      if ($block->bundle() === 'guide_text' && $block->hasField('field_block_body')) {
        $add($block->get('field_block_body'));
      }
      if ($block->bundle() === 'exhibit_audio') {
        $audio++;
      }
      if ($item === NULL && $block->bundle() === 'exhibit_figure' && !$block->get('field_figure_image')->isEmpty()) {
        $item = $block->get('field_figure_image')->first();
      }
      if ($item === NULL && $block->bundle() === 'exhibit_gallery') {
        foreach ($block->get('field_gallery_items')->referencedEntities() as $figure) {
          if (!$figure->get('field_figure_image')->isEmpty()) {
            $item = $figure->get('field_figure_image')->first();
            break;
          }
        }
      }
    }
    $thumb = NULL;
    $picture = NULL;
    if ($item) {
      $image = _palefire_media_image_item($item, $cache);
      $thumb = $image ? _palefire_exhibit_image($image, '5rem', $cache) : NULL;
      $picture = $image ? _palefire_exhibit_image($image, '(min-width: 62rem) 30rem, (min-width: 40rem) 42vw, 100vw', $cache) : NULL;
    }
    return [$audio > 0 || $thumb !== NULL, $audio, $thumb, $text ?: NULL, $picture];
  }

}

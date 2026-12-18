<?php

declare(strict_types=1);

namespace Drupal\palefire;

/**
 * The Faculty Fellows band (includes/fellows-band.html.twig).
 *
 * A Tile showcase whose Layout is "fellows" (the value is added to
 * field_tile_layout's allowed values by hand; the section by
 * scripts/palefire_special_fellows_section.php) draws every Special
 * Collections Faculty Fellow from data/faculty-fellows.json: one
 * exhibitions band per cohort (includes/exhibit-carousel.html.twig, with
 * noun "fellow"), newest first, the newest open, and a list of everyone.
 * Fellows within a cohort go by last name, then first (sortKey()). The
 * current cohort's band opens on the program's own card (intro()): what
 * it is, and Status, Deadline or Opens, and Contact, from the file's
 * "program".
 *
 * Each fellow becomes a card in the band's own shape
 * (PalefireHooks::exhibitionCard()): title (the name), kicker (the
 * course), subtitle (the department), lede (the summary), facts (Cohort,
 * Classes, Worked with), object (the footnote under the canvas: the
 * collection, else the course), and plate, a type plate in place of a
 * cover: the course's subject and number set large on the cohort's color.
 * The button goes to the most real thing the fellow has: the students'
 * work, else the collection; with neither there is no button. Work that is
 * an exhibition here (https://lib.lsu.edu/v2/…) counts once its page is
 * published (work()), and that exhibition closes on the band, opened on
 * its fellow (forExhibition(), includes/exhibit-end.html.twig).
 *
 * The file ships with the theme: a change shows after drush cr.
 */
final class FacultyFellows {

  /**
   * The data file, from the theme's folder.
   */
  const FILE = 'data/faculty-fellows.json';

  /**
   * In a guide's text, a paragraph that is only "[fellows]" draws the band
   * (no program card: the guide is the program's page); "[fellows:apply]"
   * draws the program's status, dates and contact with its button.
   */
  public const MARKER = '#<p>\s*\[fellows(?::(apply))?\]\s*</p>#i';

  /**
   * The band, or NULL when the file is missing or holds no fellows.
   *
   * @return array|null
   *   - cohorts: newest first, each: key (the year it began), label
   *     ("2026–27"), current (the newest), tone (0–3, the plate color:
   *     the year mod 4, so a cohort keeps its color), count, items (cards),
   *     shown (the one the band opens on: the newest), start (the card it
   *     opens on: 0).
   *   - rows: every fellow for the list, newest cohort first: name,
   *     cohort (key), label, current, department, course, classes, work
   *     (label, url) or NULL, index (its place in its cohort's band).
   *   - total: how many fellows.
   */
  public static function band(string $lede = '', bool $with_intro = TRUE): ?array {
    $data = self::data();
    if ($data === NULL) {
      return NULL;
    }
    $fellows = is_array($data['fellows'] ?? NULL) ? $data['fellows'] : [];

    $by_cohort = [];
    foreach ($fellows as $fellow) {
      $name = trim((string) ($fellow['name'] ?? ''));
      $year = (int) ($fellow['cohort'] ?? 0);
      if ($name === '' || $year < 2000) {
        continue;
      }
      $by_cohort[$year][] = $fellow;
    }
    if (!$by_cohort) {
      return NULL;
    }
    krsort($by_cohort);
    // Within a cohort: by last name, then first, whatever the file's order.
    foreach ($by_cohort as &$list) {
      usort($list, static fn (array $a, array $b): int => strcmp(self::sortKey($a), self::sortKey($b)));
    }
    unset($list);
    $newest = array_key_first($by_cohort);

    $cohorts = [];
    $rows = [];
    $total = 0;
    $program = is_array($data['program'] ?? NULL) ? $data['program'] : [];
    foreach ($by_cohort as $year => $list) {
      $label = $year . '–' . substr((string) ($year + 1), -2);
      $current = $year === $newest;
      // The current cohort's band opens on the program itself.
      $intro = $current && $with_intro ? self::intro($program, $lede, array_sum(array_map('count', $by_cohort)), array_key_last($by_cohort), $label) : NULL;
      $shift = $intro ? 1 : 0;
      $items = [];
      foreach ($list as $index => $fellow) {
        $items[] = self::card($fellow, $label, $current, $index === 0);
        $work = self::work($fellow);
        $rows[] = [
          'name' => trim((string) $fellow['name']),
          'cohort' => $year,
          'label' => $label,
          'current' => $current,
          'department' => trim((string) ($fellow['department'] ?? '')),
          'course' => trim((string) ($fellow['course'] ?? '')),
          'classes' => (int) ($fellow['classes'] ?? 0),
          'work' => $work,
          'index' => $index + $shift,
        ];
      }
      $total += count($items);
      $cohorts[] = [
        'key' => $year,
        'label' => $label,
        'current' => $current,
        'tone' => $year % 4,
        'count' => count($items),
        'items' => $intro ? array_merge([$intro], $items) : $items,
        'shown' => $current,
        'start' => 0,
      ];
    }

    return ['cohorts' => $cohorts, 'rows' => $rows, 'total' => $total];
  }

  /**
   * The band for an exhibition of a fellow's students' work, or NULL.
   *
   * The exhibition is a fellow's when the data file's "work" for them links
   * to it. The band opens on that fellow's cohort and card, whose button
   * goes back to the exhibition's start, as an exhibition's own card does
   * in the exhibitions band (PalefireHooks::exhibitEnd()).
   *
   * @param string $alias
   *   The exhibition's address ("/v2/…").
   */
  public static function forExhibition(string $alias): ?array {
    $name = NULL;
    foreach (self::data()['fellows'] ?? [] as $fellow) {
      $work = self::link($fellow['work'] ?? NULL, 'label');
      if ($work && self::localPath($work['url']) === $alias) {
        $name = trim((string) ($fellow['name'] ?? ''));
        break;
      }
    }
    $band = $name ? self::band() : NULL;
    if (!$band) {
      return NULL;
    }
    foreach ($band['rows'] as $row) {
      if ($row['name'] !== $name) {
        continue;
      }
      foreach ($band['cohorts'] as &$cohort) {
        $cohort['shown'] = $cohort['key'] === $row['cohort'];
        if ($cohort['shown']) {
          $cohort['start'] = $row['index'];
          $cohort['items'][$row['index']] = [
            'url' => '#main-content',
            'cta' => (string) t('Back to the start'),
            'top' => TRUE,
          ] + $cohort['items'][$row['index']];
        }
      }
      unset($cohort);
      return $band + ['fixed' => TRUE];
    }
    return NULL;
  }

  /**
   * The path of a link to this site's new pages ("/v2/…"), or ''.
   */
  private static function localPath(string $url): string {
    return preg_match('#^https://lib\.lsu\.edu(/v2/[^?\#]+)#', $url, $m) ? rtrim($m[1], '/') : '';
  }

  /**
   * A fellow's students' work, or NULL: an exhibition here only once its
   * page is published, so the link never leads to a missing page.
   */
  private static function work(array $fellow): ?array {
    $work = self::link($fellow['work'] ?? NULL, 'label');
    $path = $work ? self::localPath($work['url']) : '';
    return $path !== '' && !self::published($path) ? NULL : $work;
  }

  /**
   * The data file, decoded, or NULL.
   */
  private static function data(): ?array {
    $file = DRUPAL_ROOT . '/' . \Drupal::service('extension.list.theme')->getPath('palefire') . '/' . self::FILE;
    if (!is_readable($file)) {
      return NULL;
    }
    $data = json_decode((string) file_get_contents($file), TRUE);
    return is_array($data) ? $data : NULL;
  }

  /**
   * The program's status for "[fellows:apply]" in a guide, or NULL.
   *
   * @return array|null
   *   facts (label, value, url) as on the program card, and url and cta for
   *   its button: Apply while open, none while closed (the guide says how).
   */
  public static function apply(): ?array {
    $data = self::data();
    $program = is_array($data['program'] ?? NULL) ? $data['program'] : NULL;
    if (!$program) {
      return NULL;
    }
    $open = strtolower(trim((string) ($program['status'] ?? ''))) === 'open';
    $apply = trim((string) ($program['apply_url'] ?? ''));
    return [
      // The guide says when applications close in its own steps, so its
      // figures keep three: Status, Opens or Deadline, Contact.
      'facts' => array_values(array_filter(
        self::intro($program, '', 0, 0, '')['facts'],
        static fn (array $fact): bool => ($fact['key'] ?? '') !== 'due',
      )),
      'url' => $open && preg_match('#^https://#', $apply) ? $apply : '',
      'cta' => t('Apply for the fellowship'),
    ];
  }

  /**
   * Whether an alias ("/v2/…") belongs to a published node.
   */
  private static function published(string $alias): bool {
    $path = \Drupal::service('path_alias.manager')->getPathByAlias($alias);
    if (!preg_match('#^/node/(\d+)$#', $path, $m)) {
      return FALSE;
    }
    $node = \Drupal::entityTypeManager()->getStorage('node')->load($m[1]);
    return $node !== NULL && $node->isPublished();
  }

  /**
   * A fellow's sort key: last name, then the rest ("Williams Anne Stuckey").
   *
   * The last name is the name's last word ("Capra-Ribeiro", "O’Connell");
   * an optional "sort" in the data file ("Last First") overrides it, for a
   * two-word last name. Accents and punctuation are ignored.
   */
  private static function sortKey(array $fellow): string {
    $key = trim((string) ($fellow['sort'] ?? ''));
    if ($key === '') {
      $words = preg_split('/\s+/u', trim((string) $fellow['name']));
      $last = array_pop($words);
      $key = $last . ' ' . implode(' ', $words);
    }
    $key = \Drupal::transliteration()->transliterate($key, 'en');
    return trim((string) preg_replace('/[^a-z ]+/', '', strtolower($key)));
  }

  /**
   * One fellow as a card of the exhibitions band.
   */
  private static function card(array $fellow, string $label, bool $current, bool $first): array {
    $name = trim((string) $fellow['name']);
    $course = trim((string) ($fellow['course'] ?? ''));
    [$code, $course_title] = array_pad(array_map('trim', explode(':', $course, 2)), 2, '');
    [$subject, $number] = array_pad(explode(' ', $code, 2), 2, '');
    $classes = (int) ($fellow['classes'] ?? 0);
    $worked_with = array_filter(array_map('trim', (array) ($fellow['worked_with'] ?? [])));
    $summary = trim((string) ($fellow['summary'] ?? ''));
    $collection = self::link($fellow['collection'] ?? NULL, 'title');
    $work = self::work($fellow);

    // The most real thing there is: what the students made, else the
    // collection (only with a link), else no button.
    $url = '';
    $cta = '';
    if ($work && $work['url'] !== '') {
      $url = $work['url'];
      $cta = t('See the student work');
    }
    elseif ($collection && $collection['url'] !== '') {
      $url = $collection['url'];
      $cta = t('See the collection');
    }

    // The footnote under the canvas: the collection the course is built
    // on, else the course itself.
    if ($collection) {
      $object = ['maker' => (string) t('Collection'), 'title' => $collection['text']];
    }
    elseif ($course !== '') {
      $object = ['maker' => $code, 'title' => $course_title];
    }
    else {
      $object = ['maker' => (string) t('Course'), 'title' => (string) t('In development')];
    }

    return [
      'title' => $name,
      'url' => $url,
      'cta' => $cta,
      // The course leads, under the name (the program exists for it); the
      // department sits on the line above.
      'kicker' => trim((string) ($fellow['department'] ?? '')) ?: (string) t('Faculty Fellow'),
      'subtitle' => $course !== '' ? $code . ' · ' . $course_title : (string) t('Course in development'),
      'lede' => $summary !== '' ? $summary : (string) t('Project summary coming at the end of the fellowship year.'),
      'title_style' => 'sans',
      'featured' => $current,
      'badge' => t('Current cohort'),
      // The ribbon on the canvas: every fellow of the current cohort.
      'ribbon' => $current,
      'facts' => [
        ['label' => t('Cohort'), 'value' => $label],
        ['label' => t('Classes'), 'value' => $classes ? (string) $classes : (string) t('In development')],
        ['label' => t('Worked with'), 'value' => implode(', ', $worked_with)],
      ],
      'object' => $object,
      'plate' => [
        'label' => $label,
        'subject' => $subject,
        'number' => $number,
        'title' => $course_title,
        'foot' => trim((string) ($fellow['department'] ?? '')),
        'blank' => $course === '',
      ],
    ];
  }

  /**
   * The program's own card, first in the current cohort's band.
   *
   * From the data file's "program": summary (the section's Lede wins when
   * it has one), status ("open" or "closed"), deadline (shown while open),
   * opens (when it reopens, shown while closed), due (when applications
   * usually close, shown while closed, optional), contact {text, email},
   * apply_url (the button while open) and, while closed, guide_url (the
   * program's guide, once it is published), else info_url, else no button.
   * Its plate sets the fellows' count large.
   */
  private static function intro(array $program, string $lede, int $count, int $first_year, string $label): array {
    $open = strtolower(trim((string) ($program['status'] ?? ''))) === 'open';
    $deadline = trim((string) ($program['deadline'] ?? ''));
    $opens = trim((string) ($program['opens'] ?? ''));
    $due = trim((string) ($program['due'] ?? ''));
    $contact = is_array($program['contact'] ?? NULL) ? $program['contact'] : [];
    $email = trim((string) ($contact['email'] ?? ''));
    $apply = trim((string) ($program['apply_url'] ?? ''));
    $info = trim((string) ($program['info_url'] ?? ''));
    $guide = trim((string) ($program['guide_url'] ?? ''));
    $https = static fn (string $url): string => preg_match('#^https://#', $url) ? $url : '';
    $summary = $lede !== '' ? $lede : trim((string) ($program['summary'] ?? ''));
    $since = (string) t('Since @year', ['@year' => $first_year]);

    if ($open && $https($apply) !== '') {
      [$url, $cta] = [$apply, t('Apply for the fellowship')];
    }
    elseif (str_starts_with($guide, '/v2/') && self::published($guide)) {
      [$url, $cta] = [$guide, t('Read about the fellowship')];
    }
    elseif ($https($info) !== '') {
      [$url, $cta] = [$info, t('Read about the fellowship')];
    }
    else {
      [$url, $cta] = ['', ''];
    }

    return [
      'title' => (string) t('Faculty Fellows'),
      'url' => $url,
      'cta' => $cta,
      'kicker' => (string) t('Special Collections') . ' · ' . $since,
      'subtitle' => trim((string) ($program['for'] ?? '')),
      'lede' => $summary,
      'title_style' => 'sans',
      'featured' => FALSE,
      // While closed, Due (when applications usually close) follows Opens,
      // when the data file has one; the card's facts take four slots.
      'facts' => array_merge(
        [
          ['label' => t('Status'), 'value' => $open ? (string) t('Open') : (string) t('Closed')],
          [
            'label' => $open ? t('Deadline') : t('Opens'),
            'value' => $open ? $deadline : $opens,
          ],
        ],
        !$open && $due !== '' ? [['label' => t('Due'), 'value' => $due, 'key' => 'due']] : [],
        [
          [
            'label' => t('Contact'),
            'value' => trim((string) ($contact['text'] ?? '')) ?: $email,
            'url' => preg_match('/^[^@\s]+@[^@\s]+$/', $email) ? 'mailto:' . $email : '',
          ],
        ],
      ),
      'object' => [
        'maker' => (string) t('Faculty Fellows'),
        'title' => (string) t('@count fellows @since', ['@count' => $count, '@since' => strtolower($since)]),
      ],
      'plate' => [
        'label' => $label,
        'top' => (string) t('Program'),
        'subject' => (string) $count,
        'number' => '',
        'title' => (string) t('Fellows @since', ['@since' => strtolower($since)]),
        'foot' => (string) t('Special Collections'),
        'blank' => FALSE,
      ],
    ];
  }

  /**
   * A {title or label, url} pair from the file, or NULL.
   *
   * @return array|null
   *   text and url (url '' when there is none).
   */
  private static function link(mixed $value, string $key): ?array {
    if (!is_array($value)) {
      return NULL;
    }
    $text = trim((string) ($value[$key] ?? ''));
    $url = trim((string) ($value['url'] ?? ''));
    if ($text === '' || ($url !== '' && !preg_match('#^https://#', $url))) {
      return NULL;
    }
    return ['text' => $text, 'label' => $text, 'url' => $url];
  }

}

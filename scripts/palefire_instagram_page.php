<?php

/**
 * @file
 * Guide page: "Instagram Statistics", the library's Instagram figures month
 * by month, as an UNPUBLISHED Modular page in guide mode, so only signed-in
 * staff who can see unpublished content can open it. Run
 * palefire_guide_setup.php first.
 *
 *   drush php:script scripts/palefire_instagram_page.php
 *   drush php:script scripts/palefire_instagram_page.php -- apply=1
 *   drush cr
 *
 * A dry run unless apply=1. The figures are not in the page: a text block
 * that is only "[instagram]" draws them from what
 * palefire_instagram_import.php loaded (Drupal\palefire\InstagramStats).
 * This script owns the page's words and can be run again; each build is a
 * new revision, and it stops if the page was edited in Drupal (force=1
 * overrides). A new page is created unpublished; a rebuild keeps it as it
 * was.
 *
 * Optional arguments after "--": apply=1, force=1, format=<text format>,
 * path=<alias> (default /v2/internal/instagram).
 *
 * handle=lsuspecialcollections builds Special Collections' own page instead,
 * "Special Collections Instagram Statistics" at
 * /v2/internal/instagram-special: the same report for that account
 * ("[instagram:lsuspecialcollections]", InstagramStats::ACCOUNTS), drawn
 * from its own nightly pull. It says "No Instagram figures yet" until the
 * first pull has run.
 */
declare(strict_types=1);

use Drupal\field\Entity\FieldConfig;
use Drupal\node\Entity\Node;
use Drupal\paragraphs\Entity\Paragraph;

if (PHP_SAPI !== 'cli') {
  return;
}

$args = [];
foreach ((isset($extra) && is_array($extra)) ? $extra : [] as $arg) {
  if (str_contains((string) $arg, '=')) {
    [$k, $v] = explode('=', (string) $arg, 2);
    $args[trim($k)] = trim($v);
  }
}
$apply = ($args['apply'] ?? '') === '1';
$force = ($args['force'] ?? '') === '1';
$handle = strtolower(ltrim($args['handle'] ?? 'lsulibraries', '@'));
if (!in_array($handle, ['lsulibraries', 'lsuspecialcollections'], TRUE)) {
  throw new \RuntimeException('handle= must be lsulibraries or lsuspecialcollections.');
}

foreach (['guide_section', 'guide_text'] as $id) {
  if (!\Drupal::entityTypeManager()->getStorage('paragraphs_type')->load($id)) {
    throw new \RuntimeException("'$id' not found. Run palefire_guide_setup.php first.");
  }
}

$title = 'Instagram Statistics';

$formats = filter_formats();
$format = $args['format'] ?? NULL;
foreach ($format === NULL ? $formats : [] as $id => $candidate) {
  if ($id === 'wysiwyg' || strcasecmp((string) $candidate->label(), 'WYSIWYG') === 0) {
    $format = $id;
    break;
  }
}
if ($format === NULL || !isset($formats[$format])) {
  throw new \RuntimeException('No WYSIWYG text format found. Pass format=<machine name>.');
}

// No intro: the figures open the page, right under its title, and the
// words that explain them follow in About these figures. A rebuild empties
// an intro saved by an earlier build.
$intro = '';

$sections = [
  [
    'title' => 'Month by month',
    // Wide section (field_section_wide): the report spreads to its own
    // 60rem cap, room for the chart on its side beside the table. A dated
    // list item marks its day on the chart (InstagramStats::marks()).
    'wide' => TRUE,
    'blocks' => [
      [NULL, '<p>[instagram]</p><ul><li><time datetime="2026-09-24">Sep 24, 2026</time>: The committee’s first post</li></ul>'],
    ],
  ],
  [
    'title' => 'Insights',
    // Wide like Month by month. Each dated list item is an event, numbered in
    // a list (InstagramStats::events()); the first is the one the
    // comparisons weigh. To add one, add an item: <time datetime="Y-m-d">.
    // An item whose words start "End:" closes the span the day before it.
    'wide' => TRUE,
    'blocks' => [
      [NULL, <<<'HTML'
<p>[instagram-insights]</p>
<ul>
<li><time datetime="2026-09-15">Sep 15, 2026</time>: Social Media Committee formed</li>
<li><time datetime="2026-09-24">Sep 24, 2026</time>: The committee’s first post</li>
<li><time datetime="2026-11-22">Nov 22, 2026</time>: The Robert Pattinson post goes viral</li>
<li><time datetime="2026-12-09">Dec 9, 2026</time>: End</li>
</ul>
HTML],
    ],
  ],
  [
    'title' => 'Conclusion',
    // Written from the figures as of Dec 12, 2026 (Insights carries the live
    // ones): it says so, and claims what the changes came with, not that
    // any one of them caused it.
    'blocks' => [
      [NULL, <<<'HTML'
<p>Since the Social Media Committee formed on Sep 15, 2026, librarians have posted to @lsulibraries alongside the communications team. The account has posted less often, 40 posts in 12 weeks against 48 in the same weeks of 2025, and has turned toward posts made to entertain rather than to announce.</p>
<p>Fewer posts have reached far more people:</p>
<ul>
<li>A typical post reaches <strong>2.5×</strong> as many accounts as one earlier in 2026, and <strong>1.9×</strong> as many as in the same weeks of 2025.</li>
<li>Setting aside the two most viewed posts, those are still <strong>2.4×</strong> and <strong>1.8×</strong>: the gain is not one lucky post.</li>
<li>A typical post draws <strong>3.9×</strong> the likes of the same weeks a year before.</li>
<li>Together, the 40 posts reached <strong>1.7×</strong> as many accounts as all 235 posts of 2025.</li>
<li>October 2026 was the best month for a typical post’s reach since reach records began, in September 2021.</li>
</ul>
<p>The figures cannot say how much each change gave on its own: the committee’s librarians, the slower pace and the lighter posts arrived together. Taken together, they came with the strongest stretch in the account’s record.</p>
<p><em>Figures as of Dec 12, 2026; Insights above keeps them current.</em></p>
HTML],
    ],
  ],
  [
    'title' => 'About these figures',
    'blocks' => [
      ['What each figure counts', <<<'HTML'
<ul>
<li><strong>Reach</strong>: accounts that saw a post, story or reel. Meta counts each day on its own and the figures here add the days up, so someone who saw the library’s posts on three days in a month counts three times. Meta’s own monthly reach, which counts each account once, is lower.</li>
<li><strong>Views</strong>: times posts, stories and reels were played or shown, counting repeat views.</li>
<li><strong>Interactions</strong>: likes, comments, shares, saves and replies.</li>
<li><strong>Likes</strong>, <strong>Shares</strong> and <strong>Saves</strong>: added up from the posts that went out in each month, for each post’s whole life so far, so a post’s later saves still count under the month it went out. Stories are not counted.</li>
<li><strong>Follows</strong>: new followers. People who stopped following are not taken away.</li>
</ul>
HTML],
      ['Where the figures come from', <<<'HTML'
<p>Meta Business Suite, Insights, for the @lsulibraries account. Meta keeps about two years of figures and began keeping each one on a different day: reach from December 2024, views and interactions from August 2025, and follows from December 2025. A figure has no bar before its first day, and a month it only partly covers is drawn lighter and marked as partial, as is the month under way.</p>
<p>Views and interactions start on August 22, 2025, so August 2025 is partial for both. Meta has nothing earlier for this account: it reports no views or interactions on days before then, though reach shows people saw the library’s posts. So that those months are not blank, the table’s Views column shows the views of each month’s posts for January to July 2025, marked †. That is a different count: each post’s views over its life so far, under the month it went out, without stories. The chart and the figures above the table use only the account’s own views.</p>
<p>Days before the nightly read began keep Business Suite’s figures. Meta’s API counts interactions on some of those older days differently (428 against Business Suite’s 727 on August 25, 2025, for one), so the export’s figures are kept rather than mixed. For recent days the two match.</p>
<p>Two years of history came from Business Suite’s exports. Since December 9, 2026, the site reads the last week of figures and the recent posts’ counts from Meta each night, so the history keeps growing past what Meta keeps. Meta revises its newest days for a day or two, and each night’s read replaces them.</p>
<p>A post’s counts are for its whole life so far, not only the month it was posted in, so older posts have had longer to gather views. Posts are ranked by views, or by reach for the few without them. Stories are not listed.</p>
HTML],
      ['Times', <<<'HTML'
<p>Days and posting times follow Meta’s own reports, which use Pacific Time: a post made late in the evening in Baton Rouge can appear on the next day.</p>
HTML],
    ],
  ],
];

// Special Collections' own page: the report, then what the figures count
// (the library page's words) and where they come from.
$default_path = '/v2/internal/instagram';
if ($handle === 'lsuspecialcollections') {
  $title = 'Special Collections Instagram Statistics';
  $default_path = '/v2/internal/instagram-special';
  $counts = $sections[3]['blocks'][0];
  $sections = [
    [
      'title' => 'Month by month',
      'wide' => TRUE,
      'blocks' => [
        [NULL, '<p>[instagram:lsuspecialcollections]</p>'],
      ],
    ],
    [
      'title' => 'About these figures',
      'blocks' => [
        $counts,
        ['Where the figures come from', <<<'HTML'
<p>Meta’s Instagram figures for the @lsuspecialcollections account, read by the site each night: the last week of figures and the recent posts’ counts. Meta revises its newest days for a day or two, and each night’s read replaces them. Meta keeps about two years of figures, and the nightly read keeps them past that.</p>
<p>A post’s counts are for its whole life so far, not only the month it was posted in, so older posts have had longer to gather views. Posts are ranked by views, or by reach for the few without them. Stories are not listed.</p>
HTML],
        ['Times', <<<'HTML'
<p>Days and posting times follow Meta’s own reports, which use Pacific Time: a post made late in the evening in Baton Rouge can appear on the next day.</p>
HTML],
      ],
    ],
  ];
}

$fingerprint = substr(sha1(json_encode([$intro, $sections], JSON_THROW_ON_ERROR)), 0, 12);
$log_prefix = 'palefire_instagram_page.php build';
$log_message = "$log_prefix $fingerprint";

$storage = \Drupal::entityTypeManager()->getStorage('node');
$found = \Drupal::entityQuery('node')->accessCheck(FALSE)
  ->condition('type', 'modular_page')
  ->condition('title', $title)
  ->range(0, 1)->execute();
$node = $found ? $storage->load((int) reset($found)) : NULL;
$prefix = $apply ? '' : '[dry run] ';

if ($node) {
  $latest = $storage->getLatestRevisionId($node->id());
  if ($latest && (int) $latest !== (int) $node->getRevisionId()) {
    throw new \RuntimeException("'$title' has a newer draft (revision $latest). Publish or discard it first.");
  }
  $last_log = (string) $node->getRevisionLogMessage();
  if ($last_log === $log_message) {
    echo "'$title' (node/{$node->id()}) already has this build. Nothing to do." . PHP_EOL;
    return;
  }
  if (!str_starts_with($last_log, $log_prefix) && !$force) {
    throw new \RuntimeException("'$title' (node/{$node->id()}) was last saved outside this script (log: \"$last_log\"). Copy anything worth keeping into this script, then run with force=1.");
  }
  echo "{$prefix}Rebuild node/{$node->id()} in a new revision." . PHP_EOL;
}
else {
  echo "{$prefix}Create '$title' as an unpublished guide page." . PHP_EOL;
}
if (!$apply) {
  echo 'Dry run: nothing saved. Run again with apply=1 to save.' . PHP_EOL;
  return;
}

$html = fn (string $markup) => ['value' => trim($markup), 'format' => $format];
$has_theme = (bool) FieldConfig::loadByName('paragraph', 'guide_section', 'field_section_theme');
$has_wide = (bool) FieldConfig::loadByName('paragraph', 'guide_section', 'field_section_wide');
$paragraphs = [];
foreach ($sections as $item) {
  $blocks = [];
  foreach ($item['blocks'] as [$heading, $body]) {
    $blocks[] = Paragraph::create(array_filter([
      'type' => 'guide_text',
      'field_block_title' => $heading,
      'field_block_body' => $html($body),
    ], fn ($v) => $v !== NULL));
  }
  $values = [
    'type' => 'guide_section',
    'field_section_title' => $item['title'],
    'field_guide_blocks' => $blocks,
  ];
  if ($has_theme) {
    $values['field_section_theme'] = 'light';
  }
  if ($has_wide && !empty($item['wide'])) {
    $values['field_section_wide'] = TRUE;
  }
  $paragraphs[] = ['entity' => Paragraph::create($values)];
}

$node_fields = \Drupal::service('entity_field.manager')->getFieldDefinitions('node', 'modular_page');

if (!$node) {
  $values = [
    'type' => 'modular_page',
    'title' => $title,
    'path' => ['alias' => '/' . ltrim($args['path'] ?? $default_path, '/')],
  ];
  if (isset($node_fields['field_modular_type'])) {
    $values['field_modular_type'] = 'guide';
  }
  $node = Node::create($values);
  $node->setUnpublished();
}
$node->set('field_scroll_section', $paragraphs);
if (isset($node_fields['field_intro'])) {
  $node->set('field_intro', $intro === '' ? NULL : $html($intro));
}
$node->setNewRevision(TRUE);
$node->setRevisionCreationTime(\Drupal::time()->getRequestTime());
$node->setRevisionLogMessage($log_message);
$node->save();

echo "Saved '$title' (" . ($node->isPublished() ? 'published' : 'unpublished') . "): node/{$node->id()} (" . $node->toUrl('canonical', ['absolute' => TRUE])->toString() . '). Run: drush cr' . PHP_EOL;

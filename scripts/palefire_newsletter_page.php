<?php

/**
 * @file
 * Guide page: "Newsletter Statistics", how the library's email newsletters
 * do, issue by issue, as an UNPUBLISHED Modular page in guide mode, so only
 * signed-in staff who can see unpublished content can open it. Run
 * palefire_guide_setup.php first.
 *
 *   drush php:script scripts/palefire_newsletter_page.php
 *   drush php:script scripts/palefire_newsletter_page.php -- apply=1
 *   drush cr
 *
 * A dry run unless apply=1. The figures are not in the page: a text block
 * that is only "[newsletter-stats]" draws them from what
 * palefire_newsletter_pull.php fetched last night
 * (Drupal\palefire\NewsletterStats). This script owns the page's words and
 * can be run again; each build is a new revision, and it stops if the page
 * was edited in Drupal (force=1 overrides). A new page is created
 * unpublished; a rebuild keeps it as it was.
 *
 * Optional arguments after "--": apply=1, force=1, format=<text format>,
 * path=<alias> (default /v2/internal/newsletter).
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

foreach (['guide_section', 'guide_text'] as $id) {
  if (!\Drupal::entityTypeManager()->getStorage('paragraphs_type')->load($id)) {
    throw new \RuntimeException("'$id' not found. Run palefire_guide_setup.php first.");
  }
}

$title = 'Newsletter Statistics';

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

$intro = '<p>How the library’s email newsletters do, issue by issue: how many reach people’s inboxes, how many readers click through, which links they choose, and how each mailing list grows. For library staff; updated each night from Constant Contact.</p>';

$sections = [
  [
    'title' => 'Issue by issue',
    'blocks' => [
      [NULL, '<p>[newsletter-stats]</p>'],
    ],
  ],
  [
    'title' => 'About these figures',
    'blocks' => [
      ['What each figure counts', <<<'HTML'
<ul>
<li><strong>Delivered</strong>: emails sent, less those that bounced.</li>
<li><strong>Click rate</strong>: people who clicked at least one link, out of those delivered. The surest sign an issue was read.</li>
<li><strong>Clicks per open</strong>: people who clicked, out of those who opened: how well the issue’s content drew readers on.</li>
<li><strong>Open rate</strong>: people who opened, out of those delivered. Read it with care: Apple Mail and some work email filters open messages on their own, so it runs high.</li>
<li><strong>Unsubscribed</strong>: people who left the list from that issue.</li>
<li><strong>Links</strong>: people who clicked each link in the latest issues, with tracking tags removed so the same page counts once.</li>
</ul>
<p>Each person counts once per issue, however often they open or click it. The headline figures cover issues sent in the last 12 months.</p>
HTML],
      ['Lists', <<<'HTML'
<p>Each active mailing list’s members, with the change since about 30 days ago once the figures have been kept that long. Someone on two lists counts in both.</p>
HTML],
      ['Where the figures come from', <<<'HTML'
<p>Constant Contact’s reports for the library’s account, read each night. Only totals are kept: no subscriber’s name or email address leaves Constant Contact. For anything this page doesn’t show, open the campaign’s report in Constant Contact itself.</p>
HTML],
    ],
  ],
];

$fingerprint = substr(sha1(json_encode([$intro, $sections], JSON_THROW_ON_ERROR)), 0, 12);
$log_prefix = 'palefire_newsletter_page.php build';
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
  $paragraphs[] = ['entity' => Paragraph::create($values)];
}

$node_fields = \Drupal::service('entity_field.manager')->getFieldDefinitions('node', 'modular_page');

if (!$node) {
  $values = [
    'type' => 'modular_page',
    'title' => $title,
    'path' => ['alias' => '/' . ltrim($args['path'] ?? '/v2/internal/newsletter', '/')],
  ];
  if (isset($node_fields['field_modular_type'])) {
    $values['field_modular_type'] = 'guide';
  }
  $node = Node::create($values);
  $node->setUnpublished();
}
$node->set('field_scroll_section', $paragraphs);
if (isset($node_fields['field_intro'])) {
  $node->set('field_intro', $html($intro));
}
$node->setNewRevision(TRUE);
$node->setRevisionCreationTime(\Drupal::time()->getRequestTime());
$node->setRevisionLogMessage($log_message);
$node->save();

echo "Saved '$title' (" . ($node->isPublished() ? 'published' : 'unpublished') . "): node/{$node->id()} (" . $node->toUrl('canonical', ['absolute' => TRUE])->toString() . '). Run: drush cr' . PHP_EOL;

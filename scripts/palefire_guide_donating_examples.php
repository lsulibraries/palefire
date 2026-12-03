<?php

/**
 * @file
 * Donating Materials guide: new "Examples from our collections".
 *
 * The first examples leaned on rare books and one exhibition and left two
 * figures for editors. These six show the kinds of material donors
 * actually offer (letters, photographs, scrapbooks, LSU records, personal
 * papers, rare books), each from a donated collection and each already an
 * Image media item from an exhibition.
 *
 *   drush php:script themes/custom/palefire/scripts/palefire_guide_donating_examples.php
 *   drush php:script themes/custom/palefire/scripts/palefire_guide_donating_examples.php -- apply=1
 *   drush cr
 *
 * Without apply=1 it only reports. It replaces the figures of the Image
 * group in the guide's "Examples from our collections" section and keeps
 * the group's caption. It stops, changing nothing, if the page, the
 * section, the Image group or any media item is missing. Saved as a new
 * revision, so the old examples can be restored from Revisions.
 *
 * Optional arguments after "--":
 *   path=<alias>  The guide's URL alias (default
 *                 /v2/special/guides/donating-materials).
 */

declare(strict_types=1);

use Drupal\paragraphs\Entity\Paragraph;

if (PHP_SAPI !== 'cli') {
  return;
}

$args = [];
foreach ((isset($extra) && is_array($extra)) ? $extra : [] as $arg) {
  if (str_contains((string) $arg, '=')) {
    [$k, $v] = explode('=', (string) $arg, 2);
    $args[trim($k)] = trim($v, " \t\"'");
  }
}
$apply = ($args['apply'] ?? '') === '1';
$alias = '/' . ltrim($args['path'] ?? '/v2/special/guides/donating-materials', '/');

// Kind of material first, then the item, its collection and where it is
// shown. Same list as palefire_guide_donating.php.
$examples = [
  ['Bibliophiles: esther-wright-letter-1857-1', '<p><strong>Letters.</strong> Esther Wright to her mother, Sarah Wright, April 19, 1857. Wright-Boyd Family Papers. Shown in <a href="/v2/special/exhibitions/louisiana-for-bibliophiles">Louisiana for Bibliophiles</a>.</p>'],
  ['Red Stick: lytle-j-m-white', '<p><strong>Photographs.</strong> The river steamer <em>J. M. White</em> loaded with cotton, off Baton Rouge. Andrew D. Lytle Collection. Shown in <a href="/v2/special/exhibitions/brhistory">From Red Stick to River Capital</a>.</p>'],
  ['Bibliophiles: student-journalists-1932', '<p><strong>Scrapbooks.</strong> “Student Journalists on the Job,” 1932. Marvin G. Osborn Scrapbooks. Shown in <a href="/v2/special/exhibitions/louisiana-for-bibliophiles">Louisiana for Bibliophiles</a>.</p>'],
  ['Red Stick: ua-boyd-dedication-1926', '<p><strong>LSU history.</strong> President Thomas D. Boyd at the dedication of the new campus, April 30, 1926. LSU Photograph Collection, University Archives. Shown in <a href="/v2/special/exhibitions/brhistory">From Red Stick to River Capital</a>.</p>'],
  ['Bibliophiles: camp-claiborne-library-1941', '<p><strong>Personal papers.</strong> Soldiers of the 34th Infantry Division in the Camp Claiborne library, about 1941. Beth Skoog Root Papers. Shown in <a href="/v2/special/exhibitions/louisiana-for-bibliophiles">Louisiana for Bibliophiles</a>.</p>'],
  ['Audubon: folio-carolina-parrot', '<p><strong>Rare books and plates.</strong> Carolina Parrot, from John James Audubon’s <em>The Birds of America</em>. Shown in <a href="/v2/special/exhibitions/audubon">John James Audubon in Louisiana</a>.</p>'],
];

// The page, by alias. ---------------------------------------------------------

$internal = \Drupal::service('path_alias.manager')->getPathByAlias($alias);
if (!preg_match('#^/node/(\d+)$#', $internal, $m)) {
  throw new \RuntimeException("No page at $alias. Pass path=<alias>.");
}
$node = \Drupal::entityTypeManager()->getStorage('node')->load((int) $m[1]);
if (!$node || !$node->hasField('field_scroll_section')) {
  throw new \RuntimeException("$alias is not a Modular page.");
}
echo 'Page: node/' . $node->id() . ' “' . $node->label() . '”' . PHP_EOL;

// The section and its Image group. -------------------------------------------

$section = NULL;
foreach ($node->get('field_scroll_section')->referencedEntities() as $candidate) {
  if ($candidate->hasField('field_section_title') && trim((string) $candidate->get('field_section_title')->value) === 'Examples from our collections') {
    $section = $candidate;
    break;
  }
}
if (!$section) {
  throw new \RuntimeException('No “Examples from our collections” section on the page.');
}
$gallery = NULL;
foreach ($section->get('field_guide_blocks')->referencedEntities() as $block) {
  if ($block->bundle() === 'exhibit_gallery') {
    $gallery = $block;
    break;
  }
}
if (!$gallery) {
  throw new \RuntimeException('No Image group in “Examples from our collections”.');
}

// Media items, all or nothing. ---------------------------------------------

$media_ids = [];
$missing = [];
foreach ($examples as [$name]) {
  $ids = \Drupal::entityQuery('media')->accessCheck(FALSE)
    ->condition('name', $name)
    ->range(0, 1)->execute();
  if ($ids) {
    $media_ids[$name] = (int) reset($ids);
  }
  else {
    $missing[] = $name;
  }
}
if ($missing) {
  throw new \RuntimeException('Media not found: ' . implode(', ', $missing) . '. Nothing changed.');
}

echo 'Now: ' . count($gallery->get('field_gallery_items')->referencedEntities()) . ' figures.' . PHP_EOL;
foreach ($gallery->get('field_gallery_items')->referencedEntities() as $old) {
  $caption = strip_tags((string) ($old->get('field_figure_caption')->value ?? ''));
  echo '  - ' . mb_substr(trim($caption), 0, 70) . PHP_EOL;
}
echo 'New: ' . count($examples) . ' figures.' . PHP_EOL;
foreach ($examples as [$name]) {
  echo "  + $name (media {$media_ids[$name]})" . PHP_EOL;
}

if (!$apply) {
  echo 'Dry run. Run again with -- apply=1 to change the page.' . PHP_EOL;
  return;
}

// Same text format as the group's own caption.
$format = $gallery->get('field_figure_caption')->format ?: 'wysiwyg';

$figures = [];
foreach ($examples as [$name, $caption]) {
  $figures[] = Paragraph::create([
    'type' => 'exhibit_figure',
    'field_figure_image' => ['target_id' => $media_ids[$name]],
    'field_figure_caption' => ['value' => $caption, 'format' => $format],
    'field_figure_layout' => 'center',
  ]);
}

$gallery->set('field_gallery_items', $figures);
$gallery->setNeedsSave(TRUE);
$section->setNeedsSave(TRUE);
$node->setNewRevision(TRUE);
$node->setRevisionLogMessage('Donating guide: new collection examples (palefire_guide_donating_examples.php).');
$node->save();

echo 'Updated: ' . count($figures) . ' examples on ' . $alias . '. Run: drush cr' . PHP_EOL;

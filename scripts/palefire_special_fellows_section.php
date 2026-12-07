<?php

/**
 * @file
 * Adds the "Faculty Fellows" section to the Special Collections homepage:
 * a Tile showcase in the Fellows layout, drawn by the theme from
 * data/faculty-fellows.json (Drupal\palefire\FacultyFellows,
 * includes/fellows-band.html.twig).
 *
 *   drush php:script scripts/palefire_special_fellows_section.php
 *   drush php:script scripts/palefire_special_fellows_section.php -- apply=1
 *   drush cr
 *
 * Before it runs, add "fellows|Fellows" to the Layout field's allowed
 * values by hand (Structure > Paragraph types > Tile showcase > Manage
 * fields > Layout), as "index" and "ledger" were. It stops until then.
 *
 * A dry run unless apply=1: it reports what it would do and saves nothing.
 *
 * Optional arguments after "--":
 *   apply=1         Save.
 *   page=<alias>    The homepage (default /v2/special).
 *   after=<title>   The section to follow (default "Written at Hill"); not
 *                   found, the new one goes before "Off the Walls, Online",
 *                   else last.
 *
 * What it does:
 * - Adds one tile_showcase section: Title "Faculty Fellows" (the TOC's
 *   entry; on the page it is visually hidden, as on the exhibitions band),
 *   Eyebrow "Faculty Fellows" (the index rule; its number follows the
 *   page), Layout Fellows, and a Lede saying what the program is (the text
 *   of the intro card that opens the current cohort's band). No tiles or
 *   link: the band is the data file's. Snap, height, theme and hide from
 *   TOC are copied from the section it follows.
 * - Saves a new revision of the homepage.
 *
 * When a section titled "Faculty Fellows" is already on the page, it only
 * sets that Lede, when the section has none or still has one an earlier
 * version of this script set (an editor's own Lede is never replaced). It
 * stops, saving nothing, when the homepage has a newer draft than its
 * published revision.
 */

declare(strict_types=1);

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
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
$alias = '/' . trim($args['page'] ?? '/v2/special', '/');
$after = $args['after'] ?? 'Written at Hill';
$fallback = 'Off the Walls, Online';
$title = 'Faculty Fellows';
$type = 'tile_showcase';
// The section's Lede: what the program is, the text of the intro card that
// opens the current cohort's band. Short enough to show whole there.
// Since 2026-12-07 it also gives the stipend and how the year goes, and
// names librarians, as the guide does.
$lede = 'Each year, LSU faculty join Special Collections as Faculty Fellows, working with our archivists, curators and librarians to build a course around the rare books, manuscripts and archives at Hill Memorial Library. Fellows receive $2,500, start with orientation in August and meet through the fall before teaching the course.';
// The Ledes earlier versions of this script set: replaced by the one above
// when the section still has one of them, never an editor's own.
$old_ledes = [
  'Each year, LSU faculty join Special Collections as Faculty Fellows. Working with our archivists and curators, each fellow builds or redesigns a course around the rare books, manuscripts and archives at Hill Memorial Library, so their students learn from the original sources. Meet the current cohort, and browse every one before it.',
  'Each year, LSU faculty join Special Collections as Faculty Fellows, working with our archivists and curators to build a course around the rare books, manuscripts and archives at Hill Memorial Library.',
];

// The fields this needs, and the Fellows layout. ---------------------------
foreach (['field_section_title', 'field_tile_layout', 'field_tile_eyebrow'] as $name) {
  if (!FieldConfig::loadByName('paragraph', $type, $name)) {
    throw new \RuntimeException("paragraph.$type.$name not found.");
  }
}
$allowed = FieldStorageConfig::loadByName('paragraph', 'field_tile_layout')->getSetting('allowed_values');
if (!isset($allowed['fellows'])) {
  echo 'The Layout field has no "fellows" value yet. Add "fellows|Fellows" to its allowed values (Structure > Paragraph types > Tile showcase > Manage fields > Layout), then run this again.' . PHP_EOL;
  return;
}
if (!class_exists('Drupal\palefire\FacultyFellows')) {
  echo 'The theme has no src/FacultyFellows.php yet: git pull and drush cr first.' . PHP_EOL;
  return;
}
$log = [];

// The homepage. ------------------------------------------------------------
$path = \Drupal::service('path_alias.manager')->getPathByAlias($alias);
if (!preg_match('#^/node/(\d+)$#', $path, $m)) {
  throw new \RuntimeException("No node found at $alias.");
}
$storage = \Drupal::entityTypeManager()->getStorage('node');
$node = $storage->load($m[1]);
if (!$node || !$node->hasField('field_scroll_section')) {
  throw new \RuntimeException("Node {$m[1]} has no field_scroll_section.");
}
$latest = $storage->getLatestRevisionId($node->id());
if ($latest && (int) $latest !== (int) $node->getRevisionId()) {
  throw new \RuntimeException("$alias has a newer draft (revision $latest) than its published revision. Publish or discard it first.");
}

$sections = $node->get('field_scroll_section')->referencedEntities();
$position = NULL;
$neighbour = NULL;
$before = NULL;
foreach ($sections as $delta => $section) {
  $label = $section->hasField('field_section_title') ? (string) $section->get('field_section_title')->value : '';
  if ($label === $title) {
    // Already there: give it this Lede when it has none or still has the
    // old one this script set; an editor's own Lede is kept.
    $current = $section->hasField('field_tile_lede') ? trim((string) $section->get('field_tile_lede')->value) : NULL;
    if ($current === NULL || $current === $lede || ($current !== '' && !in_array($current, $old_ledes, TRUE))) {
      echo "\"$title\" is already on $alias (section " . ($delta + 1) . '), with its Lede. Nothing to do.' . PHP_EOL;
      return;
    }
    echo ($apply ? '' : '[dry run] ') . "\"$title\" is already on $alias: set its Lede: $lede" . PHP_EOL;
    if (!$apply) {
      echo 'Dry run: nothing saved. Run again with apply=1 to save.' . PHP_EOL;
      return;
    }
    $section->set('field_tile_lede', $lede);
    $section->setNewRevision(TRUE);
    $section->save();
    // Point the page at the section's new revision.
    $items = $node->get('field_scroll_section')->getValue();
    $items[$delta] = ['target_id' => $section->id(), 'target_revision_id' => $section->getRevisionId()];
    $node->set('field_scroll_section', $items);
    $node->setNewRevision(TRUE);
    $node->setRevisionLogMessage("Special Collections: \"$title\" Lede (palefire_special_fellows_section.php).");
    $node->save();
    echo "Saved the Lede and a new revision of \"{$node->label()}\". Run: drush cr" . PHP_EOL;
    return;
  }
  if ($position === NULL && $label === $after) {
    $position = $delta + 1;
    $neighbour = $section;
  }
  if ($before === NULL && $label === $fallback) {
    $before = $delta;
  }
}
if ($position === NULL) {
  $position = $before;
  $neighbour = $before !== NULL ? $sections[$before] : NULL;
  $log[] = "No section titled \"$after\": the new section goes " . ($position === NULL ? 'last' : "before \"$fallback\"") . '.';
}
$position ??= count($sections);

$band = \Drupal\palefire\FacultyFellows::band();
if (!$band) {
  throw new \RuntimeException('The theme’s data/faculty-fellows.json is missing or holds no fellows.');
}
foreach ($band['cohorts'] as $cohort) {
  $log[] = "Cohort {$cohort['label']}: {$cohort['count']} fellows" . ($cohort['current'] ? ' (current)' : '') . '.';
}

$values = [
  'type' => $type,
  'field_section_title' => $title,
  'field_tile_eyebrow' => $title,
  'field_tile_layout' => 'fellows',
  'field_tile_lede' => $lede,
];
// Match the section it follows.
foreach (['field_section_snap', 'field_section_height', 'field_section_theme', 'field_section_toc_hide'] as $name) {
  if ($neighbour && $neighbour->hasField($name) && !$neighbour->get($name)->isEmpty()
    && FieldConfig::loadByName('paragraph', $type, $name)) {
    $values[$name] = $neighbour->get($name)->getValue();
  }
}
$log[] = "Insert \"$title\" as section " . ($position + 1) . ' of ' . (count($sections) + 1) . " on $alias.";

foreach ($log as $line) {
  echo ($apply ? '' : '[dry run] ') . $line . PHP_EOL;
}
if (!$apply) {
  echo 'Dry run: nothing saved. Run again with apply=1 to save.' . PHP_EOL;
  return;
}

$items = $node->get('field_scroll_section')->getValue();
array_splice($items, $position, 0, [['entity' => Paragraph::create($values)]]);
$node->set('field_scroll_section', $items);
$node->setNewRevision(TRUE);
$node->setRevisionLogMessage("Special Collections: \"$title\" section (palefire_special_fellows_section.php).");
$node->save();
echo "Saved a new revision of \"{$node->label()}\". Run: drush cr" . PHP_EOL;

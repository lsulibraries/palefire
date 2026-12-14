<?php

/**
 * @file
 * Renames the Oral History page's Record tab to Create.
 *
 * From the Drupal root:
 *   drush php:script themes/custom/palefire/scripts/palefire_oral_history_create_tab.php
 *   drush php:script themes/custom/palefire/scripts/palefire_oral_history_create_tab.php -- apply=1
 *   drush cr
 *
 * A dry run unless apply=1: it reports what it would do and saves nothing.
 *
 * Optional arguments after "--":
 *   apply=1         Save.
 *   page=<alias>    The page (default /v2/oralhistory).
 *
 * What it does:
 * - The Section tabs' Record tab (anchor "record", or the label "Record")
 *   takes the label "Create". Its anchor stays "record", so links to
 *   #record keep working, and its icon and contents are unchanged.
 * - Saves a new revision of the page.
 *
 * It stops, saving nothing, when:
 * - there is no Section tabs section, or no Record tab;
 * - the tab already reads Create;
 * - the page has a newer draft than its published revision.
 */

declare(strict_types=1);

use Drupal\paragraphs\ParagraphInterface;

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
$alias = '/' . trim($args['page'] ?? '/v2/oralhistory', '/');
$label = 'Create';

// The page. ----------------------------------------------------------------------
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

$tabs = NULL;
foreach ($node->get('field_scroll_section')->referencedEntities() as $section) {
  $tabs ??= $section->bundle() === 'section_tabs' ? $section : NULL;
}
if (!$tabs instanceof ParagraphInterface) {
  throw new \RuntimeException("No Section tabs section on $alias.");
}

$value = static fn (ParagraphInterface $p, string $name): string => $p->hasField($name) ? trim((string) $p->get($name)->value) : '';
$record = NULL;
foreach ($tabs->get('field_tabs')->referencedEntities() as $tab) {
  $anchor = $value($tab, 'field_tab_anchor');
  $name = $value($tab, 'field_tab_label');
  if ($record === NULL && ($anchor === 'record' || strcasecmp($name, 'Record') === 0 || strcasecmp($name, $label) === 0)) {
    $record = $tab;
  }
}
if (!$record instanceof ParagraphInterface) {
  throw new \RuntimeException("No Record tab in the Section tabs on $alias.");
}
$old = $value($record, 'field_tab_label');
if ($old === $label) {
  echo "The tab on $alias already reads $label. Nothing to do." . PHP_EOL;
  return;
}

$prefix = $apply ? '' : '[dry run] ';
echo $prefix . "Tab \"$old\" (#{$value($record, 'field_tab_anchor')}) becomes \"$label\"; its anchor, icon and contents stay." . PHP_EOL;
if (!$apply) {
  echo 'Dry run: nothing saved. Run again with apply=1 to save.' . PHP_EOL;
  return;
}

$record->set('field_tab_label', $label);
$record->setNeedsSave(TRUE);
$tabs->setNeedsSave(TRUE);
$node->setNewRevision(TRUE);
$node->setRevisionLogMessage('Oral History: the Record tab reads Create (palefire_oral_history_create_tab.php).');
$node->save();
echo "Saved a new revision of \"{$node->label()}\". Run: drush cr" . PHP_EOL;

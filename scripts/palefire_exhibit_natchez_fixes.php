<?php

/**
 * @file
 * Corrects three misread names and words in New from Old Natchez.
 *
 *   drush php:script scripts/palefire_exhibit_natchez_fixes.php
 *   drush php:script scripts/palefire_exhibit_natchez_fixes.php -- apply=1
 *   drush cr
 *
 * Read again on the scans:
 * - Farrar, January 19, 1864: signed W. Q. Gresham, the general commanding
 *   at Natchez (published "Surham"), and "conscript the hands" (published
 *   "corrupt the hands"). The title and summary took the signature for the
 *   plantation's owner and the order for its opposite: it returns hands
 *   already conscripted from Mosville Plantation.
 * - Lovell, February 10, 1866: "Storrow", her husband William Storrow
 *   Lovell (published "Linton").
 *
 * data/natchez.json and transcripts/manuscripts/farrar01191864p1.json carry
 * the same corrections. Only the two entries are touched, found by their
 * section anchors, which stay as they are so links keep working. A text an
 * editor has already changed is left alone and listed. A dry run unless
 * apply=1. The page is saved as a new revision. Safe to re-run.
 */

declare(strict_types=1);

use Drupal\Core\Entity\FieldableEntityInterface;
use Drupal\node\Entity\Node;

if (PHP_SAPI !== 'cli') {
  return;
}

$args = [];
foreach ($extra ?? [] as $arg) {
  if (str_contains($arg, '=')) {
    [$key, $value] = explode('=', $arg, 2);
    $args[$key] = $value;
  }
}
$apply = ($args['apply'] ?? '') === '1';

// Per entry anchor: [published, corrected].
$entries = [
  'farrar-surham-1864' => [
    ['The hands on Surham’s plantation, January 19, 1864', 'The hands on Mosville Plantation, January 19, 1864'],
    [
      'Letter, January 19, 1864, ordering Lt. Col. H.A. McCaleb, commanding officer of the 2nd Mississippi Artillery, to conscript hands from W.Q. Surham’s plantation. Includes McCaleb’s reply.',
      'Letter, January 19, 1864, from Brig. Gen. W. Q. Gresham, ordering the commanding officer of the 2nd Mississippi Artillery to return the hands his recruiting officers had conscripted from Mosville Plantation. Includes Lt. Col. H. A. McCaleb’s reply.',
    ],
    ['If you continue to corrupt the hands', 'If you continue to conscript the hands'],
    ['W. Q. Surham', 'W. Q. Gresham'],
  ],
  'mcmurran-1866-02-10' => [
    ['which Linton placed in my hand', 'which Storrow placed in my hand'],
    ['as Linton insisted upon', 'as Storrow insisted upon'],
  ],
];
$misread = ['farrar-surham-1864' => 'Surham', 'mcmurran-1866-02-10' => 'Linton'];

$fields = ['field_block_title', 'field_entry_summary', 'field_figure_caption', 'field_block_body'];
$children = ['field_guide_blocks', 'field_gallery_items', 'field_accordion_items'];

$ids = \Drupal::entityQuery('node')->accessCheck(FALSE)
  ->condition('type', 'modular_page')
  ->condition('title', 'New from Old Natchez')
  ->execute();
if (count($ids) !== 1) {
  throw new \RuntimeException('Expected one Modular page titled New from Old Natchez, found ' . count($ids) . '.');
}
$node = Node::load(reset($ids));
echo 'New from Old Natchez (node/' . $node->id() . '):' . PHP_EOL;

$seen = [];
$found = [];
$count = 0;

// Corrects one paragraph of an entry and everything in it. Returns whether
// any of it changed, so each parent is saved with its new revision.
$correct = function (FieldableEntityInterface $paragraph, string $anchor) use (&$correct, $entries, $misread, $fields, $children, &$found, &$count): bool {
  $changed = FALSE;
  foreach ($fields as $name) {
    if (!$paragraph->hasField($name) || $paragraph->get($name)->isEmpty()) {
      continue;
    }
    $value = (string) $paragraph->get($name)->value;
    $new = $value;
    foreach ($entries[$anchor] as $i => [$old, $right]) {
      if (str_contains($new, $old)) {
        $count += substr_count($new, $old);
        $new = str_replace($old, $right, $new);
        $found[$anchor][$i] = TRUE;
        echo "  $anchor: $old" . PHP_EOL . "    -> $right" . PHP_EOL;
      }
      elseif (str_contains($new, $right)) {
        $found[$anchor][$i] = TRUE;
      }
    }
    if (str_contains($new, $misread[$anchor])) {
      echo "  $anchor: " . $misread[$anchor] . " is still in $name; check it in the editor." . PHP_EOL;
    }
    if ($new !== $value) {
      $paragraph->get($name)->value = $new;
      $changed = TRUE;
    }
  }
  foreach ($children as $name) {
    if ($paragraph->hasField($name)) {
      foreach ($paragraph->get($name)->referencedEntities() as $child) {
        $changed = $correct($child, $anchor) || $changed;
      }
    }
  }
  if ($changed) {
    $paragraph->setNeedsSave(TRUE);
  }
  return $changed;
};

// Finds the two entries at any depth and marks what holds them.
$find = function (FieldableEntityInterface $paragraph) use (&$find, $correct, $entries, $children, &$seen): bool {
  $anchor = $paragraph->hasField('field_section_anchor') ? (string) $paragraph->get('field_section_anchor')->value : '';
  if (isset($entries[$anchor])) {
    $seen[$anchor] = TRUE;
    return $correct($paragraph, $anchor);
  }
  $changed = FALSE;
  foreach ($children as $name) {
    if ($paragraph->hasField($name)) {
      foreach ($paragraph->get($name)->referencedEntities() as $child) {
        $changed = $find($child) || $changed;
      }
    }
  }
  if ($changed) {
    $paragraph->setNeedsSave(TRUE);
  }
  return $changed;
};

$changed = FALSE;
foreach ($node->get('field_scroll_section')->referencedEntities() as $gallery) {
  $changed = $find($gallery) || $changed;
}

foreach ($entries as $anchor => $fixes) {
  if (empty($seen[$anchor])) {
    echo "  Entry not found: $anchor" . PHP_EOL;
    continue;
  }
  foreach ($fixes as $i => [$old]) {
    if (empty($found[$anchor][$i])) {
      echo "  Not found in $anchor (already edited?): $old" . PHP_EOL;
    }
  }
}
echo "  $count correction(s)." . PHP_EOL;

if ($changed && $apply) {
  $node->setNewRevision(TRUE);
  $node->setRevisionCreationTime(\Drupal::time()->getRequestTime());
  $node->setRevisionLogMessage('Corrected readings in the Farrar (1864) and Lovell (1866) letters (palefire_exhibit_natchez_fixes.php).');
  $node->save();
  echo '  Saved.' . PHP_EOL;
}

echo $apply ? 'Done. Run: drush cr' . PHP_EOL : 'Dry run: nothing saved. Add -- apply=1 to save.' . PHP_EOL;

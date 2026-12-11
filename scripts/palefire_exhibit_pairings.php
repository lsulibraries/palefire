<?php

/**
 * @file
 * Puts exhibition texts together with the pictures they discuss.
 *
 * Applies scripts/data/exhibit-pairings.json (from the pairing audit in
 * docs/exhibition-pairing-audit/) to the exhibitions under /v2/special and
 * /v2/oralhistory:
 * - intros: an entry whose text speaks for its whole gallery. Its text
 *   blocks move onto the gallery, where they were the entry, and the entry
 *   goes; the wall hangs them beside the gallery's title, folded under Read
 *   more (js/exhibition.js initWalls()).
 * - merges: an essay entry (into) takes the figures and books of the
 *   entries it discusses (take), after its text, in the order they hung,
 *   and those entries go. Two or more open as a set in the object view
 *   (the strip under the picture); the wall shows the essay as its first
 *   picture, "×3" and its reading time.
 * A taken entry’s date moves to the essay when the essay has none, so the
 * timeline keeps it. A merge marked "text": "caption" also takes an entry
 * whose picture has a note of its own (a text block): the note goes into
 * the picture’s caption, after it, unless the caption already says it
 * (the object view shows it under the label’s Source and Call no.). Anything that would lose content is left alone and
 * reported: a taken entry with text, a clip or a biography of its own, an
 * essay that already has a picture, an intro with anything but text.
 *
 * Old anchors keep working: State palefire.exhibit_was (paragraph id =>
 * anchors) puts them on the moved figure or the gallery as data-pf-was
 * (palefire.theme _palefire_exhibit_was()), and an address with one opens
 * the essay on that picture. The removed entries stay in their node
 * revisions, so a revert brings them back.
 *
 * Idempotent: an anchor no longer found is reported as done. A dry run
 * unless apply=1. Options: only=<key,key> (the JSON’s exhibition keys, as
 * louisiana-for-bibliophiles), confidence=high (skip medium ones).
 *
 *   drush php:script scripts/palefire_exhibit_pairings.php
 *   drush php:script scripts/palefire_exhibit_pairings.php -- apply=1
 *   drush cr
 */

declare(strict_types=1);

use Drupal\Component\Utility\Html;
use Drupal\paragraphs\ParagraphInterface;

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
$prefix = $apply ? '' : '[dry run] ';
$only = array_filter(array_map('trim', explode(',', $args['only'] ?? '')));
$high_only = ($args['confidence'] ?? '') === 'high';

$data_file = __DIR__ . '/data/exhibit-pairings.json';
$data = json_decode((string) file_get_contents($data_file), TRUE);
if (!is_array($data) || !is_array($data['exhibitions'] ?? NULL)) {
  throw new \RuntimeException("Couldn’t read $data_file.");
}

// An entry’s anchor, as the theme makes it (_palefire_exhibit_entry_anchor()).
$anchor_of = function (ParagraphInterface $entry): string {
  $title = trim((string) ($entry->get('field_block_title')->value ?? ''));
  $anchor = $entry->hasField('field_section_anchor') ? trim((string) $entry->get('field_section_anchor')->value) : '';
  $anchor = Html::getClass($anchor !== '' ? $anchor : $title);
  return $anchor !== '' ? $anchor : 'entry-' . $entry->id();
};
$filled = fn (ParagraphInterface $p, string $field) => $p->hasField($field) && trim(strip_tags((string) ($p->get($field)->value ?? ''))) !== '';
$media_bundles = ['exhibit_figure', 'exhibit_gallery'];

// A caption’s words, for telling whether it already says what a note says.
$words = fn (string $html) => trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower(preg_replace('/\[[^\]]*\]/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5)))));
// Where a picture’s caption lives: the figure’s, or a book’s own; a book
// with none, its first page’s.
$caption_of = function (ParagraphInterface $block): ParagraphInterface {
  if ($block->bundle() === 'exhibit_gallery' && trim((string) $block->get('field_figure_caption')->value) === '') {
    $first = $block->get('field_gallery_items')->entity;
    if ($first instanceof ParagraphInterface && $first->hasField('field_figure_caption')) {
      return $first;
    }
  }
  return $block;
};

$state = \Drupal::state();
$was = (array) $state->get('palefire.exhibit_was', []);
$totals = ['intros' => 0, 'merges' => 0, 'taken' => 0, 'left' => 0, 'done' => 0];
$alias_storage = \Drupal::entityTypeManager()->getStorage('path_alias');
$node_storage = \Drupal::entityTypeManager()->getStorage('node');

foreach ($data['exhibitions'] as $key => $plan) {
  if ($only && !in_array($key, $only, TRUE)) {
    continue;
  }
  $intros = $plan['intros'] ?? [];
  $merges = $plan['merges'] ?? [];
  if ($high_only) {
    $intros = array_filter($intros, fn ($i) => ($i['confidence'] ?? '') === 'high');
    $merges = array_filter($merges, fn ($m) => ($m['confidence'] ?? '') === 'high');
  }
  if (!$intros && !$merges) {
    continue;
  }
  echo PHP_EOL . "== $key ({$plan['path']})" . PHP_EOL;
  $aliases = $alias_storage->loadByProperties(['alias' => $plan['path']]);
  $alias = $aliases ? reset($aliases) : NULL;
  $nid = $alias && preg_match('#^/node/(\d+)$#', $alias->getPath(), $m) ? (int) $m[1] : 0;
  $node = $nid ? $node_storage->load($nid) : NULL;
  if (!$node || !$node->hasField('field_scroll_section')) {
    echo "  No page at {$plan['path']}: left alone." . PHP_EOL;
    $totals['left'] += count($intros) + count($merges);
    continue;
  }

  // Every entry by its anchor, with its gallery. The same loaded objects
  // are changed and saved through the node, so each gets a new revision.
  $entries = [];
  $galleries = [];
  foreach ($node->get('field_scroll_section') as $item) {
    $page = $item->entity;
    if (!$page instanceof ParagraphInterface || $page->bundle() !== 'exhibit_page') {
      continue;
    }
    $galleries[$page->id()] = $page;
    foreach ($page->get('field_guide_blocks') as $block_item) {
      $entry = $block_item->entity;
      if ($entry instanceof ParagraphInterface && $entry->bundle() === 'exhibit_entry') {
        $entries[$anchor_of($entry)] ??= ['entry' => $entry, 'page' => $page];
      }
    }
  }
  $changed = FALSE;
  // Taken entries to drop from their gallery, and moved blocks to note
  // under their old anchors once saved (ids are known then).
  $drop = [];
  $notes = [];
  $log = [];

  foreach ($merges as $merge) {
    $into = $entries[$merge['into']] ?? NULL;
    $takes = [];
    $missing = [];
    foreach ($merge['take'] as $anchor) {
      if (isset($entries[$anchor])) {
        $takes[$anchor] = $entries[$anchor];
      }
      else {
        $missing[] = $anchor;
      }
    }
    $label = $merge['into'] . ' + ' . implode(', ', $merge['take']);
    if (!$into || !$takes) {
      echo "  Done already or not found: $label" . ($into ? '' : " (no #{$merge['into']})") . PHP_EOL;
      $totals['done']++;
      continue;
    }
    $essay = $into['entry'];
    $why = [];
    foreach ($essay->get('field_guide_blocks')->referencedEntities() as $block) {
      if (in_array($block->bundle(), array_merge($media_bundles, ['exhibit_audio']), TRUE)) {
        $why[] = "#{$merge['into']} already has a {$block->bundle()}";
        break;
      }
    }
    $moving = [];
    // Notes going into captions: anchor => text blocks.
    $carry = [];
    foreach ($takes as $anchor => $take) {
      if ($take['page']->id() !== $into['page']->id()) {
        $why[] = "#$anchor hangs in another gallery";
        continue;
      }
      if ($filled($take['entry'], 'field_entry_bio')) {
        $why[] = "#$anchor has a biography";
      }
      $blocks = [];
      foreach ($take['entry']->get('field_guide_blocks')->referencedEntities() as $block) {
        if (in_array($block->bundle(), $media_bundles, TRUE)) {
          $blocks[] = $block;
        }
        elseif ($block->bundle() === 'guide_text' && !$filled($block, 'field_block_body')) {
          // An empty text block: nothing lost.
          continue;
        }
        elseif ($block->bundle() === 'guide_text' && ($merge['text'] ?? '') === 'caption') {
          // The picture’s note: into its caption (below).
          $carry[$anchor][] = $block;
        }
        else {
          $why[] = "#$anchor has a {$block->bundle()} of its own";
        }
      }
      if (!$blocks) {
        $why[] = "#$anchor has no picture";
      }
      $moving[$anchor] = $blocks;
    }
    if ($why) {
      echo "  Left alone: $label: " . implode('; ', array_unique($why)) . PHP_EOL;
      $totals['left']++;
      continue;
    }
    $count = array_sum(array_map('count', $moving));
    $note = $missing ? ' (already moved: ' . implode(', ', $missing) . ')' : '';
    echo "  {$prefix}Merge [{$merge['confidence']}] $label: $count block(s) after the essay$note" . PHP_EOL;
    $totals['merges']++;
    $totals['taken'] += count($moving);
    // Each note, into its picture’s caption, or left out as said already.
    $add = [];
    foreach ($carry as $anchor => $texts) {
      $target = $caption_of($moving[$anchor][0]);
      $has = $words((string) $target->get('field_figure_caption')->value);
      foreach ($texts as $text) {
        $body = trim((string) $text->get('field_block_body')->value);
        $said = $words($body);
        $short = mb_strimwidth(trim(preg_replace('/\s+/', ' ', strip_tags($body))), 0, 70, '…');
        if ($said === '' || ($has !== '' && str_contains($has, $said))) {
          echo "    {$prefix}#$anchor: its note repeats the caption, left out: “{$short}”" . PHP_EOL;
          continue;
        }
        echo "    {$prefix}#$anchor: its note goes into the caption: “{$short}”" . PHP_EOL;
        $add[$anchor][] = $body;
      }
    }
    // The timeline keeps a taken entry’s date when the essay has none.
    $has_date = $essay->hasField('field_entry_date') && trim((string) $essay->get('field_entry_date')->value) !== '';
    foreach (array_keys($moving) as $anchor) {
      $source = $takes[$anchor]['entry'];
      if (!$has_date && $source->hasField('field_entry_date') && trim((string) $source->get('field_entry_date')->value) !== '') {
        echo "    {$prefix}Date “{$source->get('field_entry_date')->value}” moves from #$anchor to the essay" . PHP_EOL;
        if ($apply) {
          $essay->set('field_entry_date', $source->get('field_entry_date')->getValue());
        }
        $has_date = TRUE;
      }
    }
    if (!$apply) {
      continue;
    }
    foreach ($moving as $anchor => $blocks) {
      foreach ($blocks as $i => $block) {
        $copy = $block->createDuplicate();
        if ($i === 0 && !empty($add[$anchor])) {
          // The duplicate’s own caption (a book’s first page is its own
          // duplicate too), its format kept; a caption that was empty takes
          // the text block’s.
          $target = $caption_of($copy);
          $caption = $target->get('field_figure_caption');
          $format = $caption->format ?: $carry[$anchor][0]->get('field_block_body')->format;
          $target->set('field_figure_caption', ['value' => trim(trim((string) $caption->value) . "\n" . implode("\n", $add[$anchor])), 'format' => $format]);
        }
        $essay->get('field_guide_blocks')->appendItem($copy);
        if ($i === 0) {
          $notes[] = [$copy, $anchor];
        }
      }
      $drop[$takes[$anchor]['entry']->id()] = TRUE;
    }
    $essay->setNeedsSave(TRUE);
    $into['page']->setNeedsSave(TRUE);
    $log[] = $label;
    $changed = TRUE;
  }

  foreach ($intros as $intro) {
    $found = $entries[$intro['entry']] ?? NULL;
    if (!$found) {
      echo "  Done already or not found: intro #{$intro['entry']}" . PHP_EOL;
      $totals['done']++;
      continue;
    }
    $entry = $found['entry'];
    $page = $found['page'];
    $why = [];
    $texts = [];
    foreach ($entry->get('field_guide_blocks')->referencedEntities() as $block) {
      if ($block->bundle() === 'guide_text') {
        if ($filled($block, 'field_block_body')) {
          $texts[] = $block;
        }
      }
      else {
        $why[] = "it has a {$block->bundle()}";
      }
    }
    if ($filled($entry, 'field_entry_bio')) {
      $why[] = 'it has a biography';
    }
    if ($entry->hasField('field_entry_date') && trim((string) $entry->get('field_entry_date')->value) !== '') {
      $why[] = 'it has a date (a timeline event)';
    }
    if (!$texts) {
      $why[] = 'it has no text';
    }
    if ($why) {
      echo "  Left alone: intro #{$intro['entry']}: " . implode('; ', array_unique($why)) . PHP_EOL;
      $totals['left']++;
      continue;
    }
    $note = !empty($intro['note']) ? " ({$intro['note']})" : '';
    echo "  {$prefix}Intro [{$intro['confidence']}] #{$intro['entry']}: " . count($texts) . " text block(s) onto “{$page->get('field_section_title')->value}”$note" . PHP_EOL;
    $totals['intros']++;
    if (!$apply) {
      continue;
    }
    // The text blocks where the entry was, ahead of the gallery’s entries.
    $list = [];
    foreach ($page->get('field_guide_blocks') as $block_item) {
      $block = $block_item->entity;
      if ($block && $block->id() === $entry->id()) {
        foreach ($texts as $text) {
          $list[] = $text->createDuplicate();
        }
        continue;
      }
      $list[] = $block;
    }
    $page->set('field_guide_blocks', $list);
    $page->setNeedsSave(TRUE);
    $was[$page->id()] = trim(($was[$page->id()] ?? '') . ' ' . $intro['entry']);
    $log[] = 'intro ' . $intro['entry'];
    $changed = TRUE;
  }

  if (!$apply || !$changed) {
    continue;
  }
  // The taken entries leave their galleries.
  foreach ($galleries as $page) {
    $kept = array_values(array_filter(iterator_to_array($page->get('field_guide_blocks')), fn ($item) => !isset($drop[$item->target_id ?? $item->entity?->id()])));
    if (count($kept) !== $page->get('field_guide_blocks')->count()) {
      $page->set('field_guide_blocks', array_map(fn ($item) => $item->entity, $kept));
      $page->setNeedsSave(TRUE);
    }
  }
  $node->setNewRevision(TRUE);
  if (method_exists($node, 'setRevisionLogMessage')) {
    $node->setRevisionLogMessage('Pairing merge: ' . implode('; ', $log));
  }
  $node->save();
  foreach ($notes as [$copy, $anchor]) {
    if ($copy->id()) {
      $was[$copy->id()] = $anchor;
    }
  }
  $state->set('palefire.exhibit_was', $was);
  echo "  Saved node {$node->id()}." . PHP_EOL;
}

echo PHP_EOL . sprintf('%sIntros %d, merges %d (%d entries folded in), left alone %d, done already %d.', $prefix, $totals['intros'], $totals['merges'], $totals['taken'], $totals['left'], $totals['done']) . PHP_EOL;
if (!$apply) {
  echo 'Dry run: nothing saved. Run again with apply=1 to save, then drush cr.' . PHP_EOL;
}

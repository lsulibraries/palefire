<?php

/**
 * @file
 * Sugar at LSU: a new cover picture, and two galleries open on their text.
 *
 *   drush php:script scripts/palefire_exhibit_sugar_cover_intros.php
 *   drush php:script scripts/palefire_exhibit_sugar_cover_intros.php -- apply=1
 *   drush cr
 *
 * A dry run unless apply=1: it says what it would change and saves nothing.
 *
 * - Cover: the American Sugar Cane League’s Bulletin of March 1, 1925
 *   (“P.O.J. cane: an important announcement”, the media item
 *   “Sugar at LSU: sug7b”, already on the page in The 1900s) in place of
 *   the 1905 first kettle. At 444×600 it is framed (Frame the cover), and
 *   its object label is filled from data/sugar.json.
 * - Introduction: its one entry, the plate “Two Hundred Years of
 *   Louisiana Sugar”, becomes the gallery’s own opening text, shown over
 *   the lead with “Read more”; the gallery is a story with the cover
 *   opening (it has no entries left to hang on a wall).
 * - About the Exhibition: the plate “The Exhibition” becomes the wall’s
 *   intro beside the title, with “Read more”; Bibliography and
 *   Acknowledgments stay on the wall.
 * - History to the 1700s: the 1905 kettle (“Sugar at LSU: first-sugar-
 *   kettle-1905”, the old cover) hangs after the West Indies sugar mill,
 *   with its caption from data/sugar.json, and case 1’s list says it
 *   hangs there instead of on the cover.
 *
 * Each step is skipped when it is done already (the cover is no longer
 * the kettle, the plate is gone, the kettle hangs), so it is safe to
 * re-run. The galleries
 * are changed in place; the cover is saved in a new revision.
 */

declare(strict_types=1);

use Drupal\node\NodeInterface;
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

$data = json_decode((string) file_get_contents(__DIR__ . '/data/sugar.json'), TRUE);
if (!is_array($data) || empty($data['cover_label'])) {
  throw new \RuntimeException("Couldn’t read data/sugar.json.");
}

$storage = \Drupal::entityTypeManager()->getStorage('node');
$ids = \Drupal::entityQuery('node')->accessCheck(FALSE)
  ->condition('type', 'modular_page')
  ->condition('title', $data['title'])
  ->execute();
if (count($ids) !== 1) {
  throw new \RuntimeException('Expected one Modular page titled "' . $data['title'] . '", found ' . count($ids) . '.');
}
$node = $storage->load(reset($ids));
assert($node instanceof NodeInterface);
echo 'Page: ' . $node->label() . ' (node ' . $node->id() . ')' . PHP_EOL;

// Galleries. -------------------------------------------------------------------

$galleries = [];
foreach ($node->get('field_scroll_section')->referencedEntities() as $section) {
  if ($section->bundle() === 'exhibit_page') {
    $galleries[(string) $section->get('field_section_anchor')->value] = $section;
  }
}

// Gallery anchor => [the plate that becomes its text, its Display after].
$moves = [
  'introduction' => ['two-hundred-years', 'story'],
  'about' => ['the-exhibition', 'wall'],
];

$saves = 0;
foreach ($moves as $anchor => [$plate_anchor, $display]) {
  $gallery = $galleries[$anchor] ?? NULL;
  echo ($gallery ? (string) $gallery->get('field_section_title')->value : $anchor) . ':' . PHP_EOL;
  if (!$gallery) {
    echo '  not on the page, left alone' . PHP_EOL;
    continue;
  }
  $blocks = $gallery->get('field_guide_blocks')->referencedEntities();
  if (array_filter($blocks, fn ($b) => $b->bundle() === 'guide_text')) {
    echo '  has its own text already, left alone' . PHP_EOL;
    continue;
  }
  $plate = NULL;
  foreach ($blocks as $block) {
    if ($block->bundle() === 'exhibit_entry' && (string) $block->get('field_section_anchor')->value === $plate_anchor) {
      $plate = $block;
    }
  }
  if (!$plate) {
    echo "  no entry #$plate_anchor (moved already?), left alone" . PHP_EOL;
    continue;
  }
  // A copy of each of the plate's text blocks, in order.
  $intro = [];
  foreach ($plate->get('field_guide_blocks')->referencedEntities() as $text) {
    if ($text->bundle() !== 'guide_text') {
      continue;
    }
    $intro[] = Paragraph::create([
      'type' => 'guide_text',
      'field_block_body' => ['value' => (string) $text->get('field_block_body')->value, 'format' => $text->get('field_block_body')->format],
      'field_text_style' => (string) $text->get('field_text_style')->value ?: 'default',
    ]);
  }
  if (!$intro) {
    echo "  #$plate_anchor has no text, left alone" . PHP_EOL;
    continue;
  }
  $rest = array_values(array_filter($blocks, fn ($b) => $b->id() !== $plate->id()));
  echo '  “' . $plate->get('field_block_title')->value . '” (' . count($intro) . ' text blocks) becomes the gallery’s opening text; ' . count($rest) . ' entries stay' . PHP_EOL;
  $old_display = (string) $gallery->get('field_exhibit_display')->value;
  if ($old_display !== $display) {
    echo "  Display: $old_display → $display" . PHP_EOL;
  }
  $saves++;
  if ($apply) {
    $gallery->set('field_guide_blocks', array_merge($intro, $rest));
    $gallery->set('field_exhibit_display', $display);
    $gallery->setNewRevision(FALSE);
    $gallery->save();
  }
}

// The kettle in History to the 1700s. ------------------------------------------

$history = $galleries['to-1800'] ?? NULL;
$kettle = NULL;
foreach ($data['pages'] as $page) {
  foreach ($page['anchor'] === 'to-1800' ? $page['blocks'] : [] as $b) {
    if ($b['anchor'] === 'first-kettle') {
      $kettle = $b;
    }
  }
}
$old_note = '(The exhibition’s cover shows the same kettle on the old downtown campus in 1905.)';
$new_note = '(The same kettle on the old downtown campus in 1905 hangs in this gallery.)';
echo 'History to the 1700s:' . PHP_EOL;
$kettle_media = \Drupal::entityQuery('media')->accessCheck(FALSE)
  ->condition('name', 'Sugar at LSU: first-sugar-kettle-1905')->range(0, 1)->execute();
if (!$history || !$kettle || !$kettle_media) {
  echo '  gallery, data entry or kettle media item not found, left alone' . PHP_EOL;
}
else {
  $blocks = $history->get('field_guide_blocks')->referencedEntities();
  $hung = (bool) array_filter($blocks, fn ($b) => $b->bundle() === 'exhibit_entry' && (string) $b->get('field_section_anchor')->value === 'first-kettle');
  // Case 1's list, in the plate's text blocks.
  $notes = [];
  foreach ($blocks as $block) {
    if ($block->bundle() === 'exhibit_entry') {
      foreach ($block->get('field_guide_blocks')->referencedEntities() as $text) {
        if ($text->bundle() === 'guide_text' && str_contains((string) $text->get('field_block_body')->value, $old_note)) {
          $notes[] = $text;
        }
      }
    }
  }
  if ($hung) {
    echo '  the kettle hangs already, left alone' . PHP_EOL;
  }
  else {
    echo '  the kettle hangs after ' . count($blocks) . ' blocks, as #first-kettle' . PHP_EOL;
  }
  if ($notes) {
    echo '  case 1’s list: the kettle hangs in this gallery, not on the cover' . PHP_EOL;
  }
  if ($apply) {
    foreach ($notes as $text) {
      $text->set('field_block_body', [
        'value' => str_replace($old_note, $new_note, (string) $text->get('field_block_body')->value),
        'format' => $text->get('field_block_body')->format,
      ]);
      $text->setNewRevision(FALSE);
      $text->save();
    }
    if (!$hung) {
      // The text format of the gallery's other captions.
      $format = NULL;
      foreach ($blocks as $block) {
        foreach ($block->bundle() === 'exhibit_entry' ? $block->get('field_guide_blocks')->referencedEntities() : [] as $child) {
          $format ??= $child->hasField('field_figure_caption') ? $child->get('field_figure_caption')->format : NULL;
        }
      }
      $blocks[] = Paragraph::create([
        'type' => 'exhibit_entry',
        'field_block_title' => $kettle['title'],
        'field_section_anchor' => $kettle['anchor'],
        'field_guide_blocks' => [
          Paragraph::create([
            'type' => 'exhibit_figure',
            'field_figure_image' => ['target_id' => (int) reset($kettle_media)],
            'field_figure_caption' => ['value' => trim($kettle['caption']), 'format' => $format ?? 'wysiwyg'],
            'field_figure_layout' => 'side_start',
          ]),
        ],
      ]);
      $history->set('field_guide_blocks', $blocks);
      $history->setNewRevision(FALSE);
      $history->save();
    }
  }
  if (!$hung) {
    $saves++;
  }
}

// Cover. -----------------------------------------------------------------------

$cover_name = 'Sugar at LSU: ' . pathinfo($data['cover'], PATHINFO_FILENAME);
$media = \Drupal::entityQuery('media')->accessCheck(FALSE)
  ->condition('name', $cover_name)->range(0, 1)->execute();
$cover_changed = FALSE;
echo 'Cover:' . PHP_EOL;
if (!$media) {
  echo "  no media item “{$cover_name}”, left alone" . PHP_EOL;
}
else {
  $media_id = (int) reset($media);
  $current = $node->get('field_exhibit_cover')->entity;
  if ($current && (int) $current->id() === $media_id) {
    echo '  already ' . $cover_name . ', left alone' . PHP_EOL;
  }
  else {
    echo '  ' . ($current ? $current->label() : 'none') . " → $cover_name (media $media_id), framed, label “{$data['cover_label']['title']}”" . PHP_EOL;
    $cover_changed = TRUE;
  }
}

if (!$apply) {
  echo "Dry run: $saves galleries" . ($cover_changed ? ' and the cover' : '') . ' to change. Nothing saved. Add apply=1 to save.' . PHP_EOL;
  return;
}

if ($cover_changed) {
  // A fresh copy, with the galleries as just saved.
  $storage->resetCache([$node->id()]);
  $node = $storage->load($node->id());
  $node->set('field_exhibit_cover', ['target_id' => $media_id]);
  $values = [
    'field_exhibit_cover_framed' => empty($data['cover_framed']) ? 0 : 1,
    'field_exhibit_cover_maker' => $data['cover_label']['maker'],
    'field_exhibit_cover_title' => $data['cover_label']['title'],
    'field_exhibit_cover_date' => $data['cover_label']['date'],
    'field_exhibit_cover_medium' => $data['cover_label']['medium'],
    'field_exhibit_cover_url' => $data['cover_label']['url'],
  ];
  foreach ($values as $name => $value) {
    if ($node->hasField($name)) {
      $node->set($name, $value);
    }
    else {
      echo "  $name is not on Modular page: fill it in the editor" . PHP_EOL;
    }
  }
  $node->setNewRevision(TRUE);
  $node->setRevisionLogMessage('Sugar at LSU: the 1925 Bulletin’s P.O.J. cane announcement as the cover, framed (palefire_exhibit_sugar_cover_intros.php).');
  $node->save();
}
$storage->resetCache([$node->id()]);
echo "Saved $saves galleries" . ($cover_changed ? ' and the cover' : '') . '. Run drush cr.' . PHP_EOL;

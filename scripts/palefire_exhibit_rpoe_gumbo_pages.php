<?php

/**
 * @file
 * Integrating LSU (RPOE): three photos become their whole Gumbo pages.
 *
 * Kerry Pourciau, Harambe and Alpha Kappa Alpha were cropped from the 1973
 * Gumbo, LSU's yearbook (pages 75, 195 and 408; the yearbook is in the LSU
 * Scholarly Repository). Each figure now shows the whole page, scanned at
 * 2800 px tall (data/gumbo/), with a focus box on the photo
 * (field_figure_focus): the wall's tile shows only the photo, and in the
 * object view the rest of the page is faded until it is zoomed. The
 * captions credit the yearbook, link to it and, for the two groups, name
 * everyone the yearbook names, spelled as it prints them.
 *
 * Run palefire_exhibit_setup.php first (it adds field_figure_focus), then:
 *
 *   drush php:script themes/custom/palefire/scripts/palefire_exhibit_rpoe_gumbo_pages.php
 *   drush php:script themes/custom/palefire/scripts/palefire_exhibit_rpoe_gumbo_pages.php -- apply=1
 *   drush cr
 *
 * A dry run unless apply=1: it lists what it would change and saves
 * nothing. Each page is imported once as an Image media item ("Integrating
 * LSU: gumbo-1973-page-75"), reused on a re-run. The old crops stay as
 * media items: the exhibition's cover (aka) and the About gallery's lead
 * (harambe) still use them. A caption an editor has changed is kept, and
 * listed. Saves the page as a new revision; restore the previous one to
 * undo. Safe to re-run.
 */

declare(strict_types=1);

use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Entity\FieldableEntityInterface;
use Drupal\field\Entity\FieldConfig;
use Drupal\file\Entity\File;
use Drupal\media\Entity\Media;
use Drupal\node\Entity\Node;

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
$say = fn (string $line) => print(($apply ? '' : '[dry run] ') . $line . PHP_EOL);

$gumbo = 'https://repository.lsu.edu/gumbo/73/';
$credit = fn (int $page) => "from the 1973 <a href=\"$gumbo\"><em>Gumbo</em></a>, LSU’s yearbook, page $page";
$harambe = 'Larry Dennis, Michael Baker, James Louis, Louis Smith, Reginald Laurant, Marshall Webb, Harold Desselle, Jerry Marcellos, Sylvia Yougn, Florene Mason, Katherine Miller, Gregory Burchell, Linda Reed, Irma Muse, Gregory Hamilton, Paulette Clark, Shirrl Patterson, Joseph Patin, Georgia Grayer, Jim Brown, Sandra Compton, Frank Porter, Bridget Matthews, Toussaint Battley, John Adams, Timothy Hardy, Romel Wrenn, John Moody, Joyce Moody, Jackie Burnett and Isacc Brown';
$aka = 'Jacqueline C. Winston, Vanessa Jackson, Peggy E. Terry, Joanne E. Dillon, Brenda J. Hobdy, Wanda J. Fox, Alma Taylor, Kathy Jackson, Faye Richard, Shelia Lewis, Birdia Greer, Demetris Williams, Rose Trahan and Kathryn Altenus';

// The crop each figure shows now (its media item's name), the caption it
// was built with, and what replaces them. Focus: the photo's left, top,
// width and height in percent of the page (from the yearbook PDF).
$pages = [
  'pourciau' => [
    'file' => 'gumbo-1973-page-75.jpg',
    'focus' => '2.07 0 49.12 41.87',
    'was' => 'Kerry Pourciau.',
    'caption' => '<p>Kerry Pourciau, president of the Student Government Association, ' . $credit(75) . '.</p>',
    'alt' => 'Page 75 of the 1973 Gumbo yearbook: Kerry Pourciau speaking into a microphone in a crowd of students, above a photograph of four SGA vice presidents and an essay on student government.',
  ],
  'harambe' => [
    'file' => 'gumbo-1973-page-195.jpg',
    'focus' => '4.7 0 81.25 67.45',
    'was' => 'Members of Harambe at LSU.',
    'caption' => '<p>Members of Harambe at LSU, ' . $credit(195) . ". The yearbook names them: $harambe.</p>",
    'alt' => 'Page 195 of the 1973 Gumbo yearbook: members of Harambe posed on outdoor steps, above the heading “Harambe,” a numbered list of 31 names and an outline key to the photograph.',
  ],
  'aka' => [
    'file' => 'gumbo-1973-page-408.jpg',
    'focus' => '0 0 100 69.3',
    'was' => 'Members of Alpha Kappa Alpha at LSU.',
    'caption' => '<p>Members of Alpha Kappa Alpha at LSU, ' . $credit(408) . ". The yearbook names them: $aka.</p>",
    'alt' => 'Page 408 of the 1973 Gumbo yearbook: members of Alpha Kappa Alpha posed on and around a playground climbing dome, above the heading “Alpha Kappa Alpha,” a numbered list of 14 names and an outline key to the photograph.',
  ],
];

$has_focus = (bool) FieldConfig::loadByName('paragraph', 'exhibit_figure', 'field_figure_focus');
if (!$has_focus) {
  if ($apply) {
    throw new \RuntimeException('exhibit_figure has no field_figure_focus. Run palefire_exhibit_setup.php first.');
  }
  $say('field_figure_focus is not on Image yet: palefire_exhibit_setup.php adds it (run it before apply=1).');
}

$data = json_decode((string) file_get_contents(__DIR__ . '/data/integrating-lsu.json'), TRUE);
$title = (string) ($data['title'] ?? '');
$ids = \Drupal::entityQuery('node')->accessCheck(FALSE)
  ->condition('type', 'modular_page')
  ->condition('title', $title)
  ->execute();
if (count($ids) !== 1) {
  throw new \RuntimeException("Expected one Modular page titled \"$title\", found " . count($ids) . '.');
}
$node = Node::load(reset($ids));
$latest = \Drupal::entityTypeManager()->getStorage('node')->getLatestRevisionId($node->id());
if ($latest && (int) $latest !== (int) $node->getRevisionId()) {
  throw new \RuntimeException("The page has a newer draft (revision $latest). Publish or discard it first.");
}

// The Image media type and its source field.
$media_type = NULL;
foreach (\Drupal::entityTypeManager()->getStorage('media_type')->loadMultiple() as $candidate) {
  if ($candidate->getSource()->getPluginId() === 'image' && ($media_type === NULL || $candidate->id() === 'image')) {
    $media_type = $candidate;
  }
}
if (!$media_type) {
  throw new \RuntimeException('No Image media type found.');
}
$source_field = $media_type->getSource()->getConfiguration()['source_field'];

// One media item per page, reused when it exists. On a dry run, 0 stands
// for one still to import.
$media_id = function (array $page) use ($apply, $say, $media_type, $source_field): int {
  $name = 'Integrating LSU: ' . pathinfo($page['file'], PATHINFO_FILENAME);
  $existing = \Drupal::entityQuery('media')->accessCheck(FALSE)
    ->condition('bundle', $media_type->id())->condition('name', $name)->range(0, 1)->execute();
  if ($existing) {
    return (int) reset($existing);
  }
  $path = __DIR__ . '/data/gumbo/' . $page['file'];
  if (!is_file($path)) {
    throw new \RuntimeException("Missing $path: git pull first.");
  }
  $say("Import $name");
  if (!$apply) {
    return 0;
  }
  /** @var \Drupal\Core\File\FileSystemInterface $fs */
  $fs = \Drupal::service('file_system');
  $destination = 'public://exhibitions/integrating-lsu';
  $fs->prepareDirectory($destination, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);
  $uri = $fs->copy($path, "$destination/" . $page['file'], FileExists::Rename);
  $file = File::create(['uri' => $uri, 'status' => 1]);
  $file->save();
  [$width, $height] = getimagesize($path) ?: [NULL, NULL];
  $item = Media::create([
    'bundle' => $media_type->id(),
    'name' => $name,
    'status' => 1,
    $source_field => [
      'target_id' => $file->id(),
      'alt' => $page['alt'],
      'width' => $width,
      'height' => $height,
    ],
  ]);
  $item->save();
  return (int) $item->id();
};

$plain = fn (string $html) => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
$changed = 0;
$found = [];

// Every figure in the galleries' entries, with its parents: they are marked
// for saving with it, so the page's new revision carries the change.
$walk = function (FieldableEntityInterface $entity, array $parents) use (&$walk, &$changed, &$found, $pages, $media_id, $plain, $say, $has_focus): void {
  if ($entity->bundle() === 'exhibit_figure' && !$entity->get('field_figure_image')->isEmpty()) {
    $current = $entity->get('field_figure_image')->entity;
    $name = $current ? (string) $current->label() : '';
    foreach ($pages as $key => $page) {
      $new_name = 'Integrating LSU: ' . pathinfo($page['file'], PATHINFO_FILENAME);
      if ($name !== "Integrating LSU: $key" && $name !== $new_name) {
        continue;
      }
      $found[$key] = TRUE;
      $edits = [];
      if ($name !== $new_name) {
        $edits['field_figure_image'] = ['target_id' => $media_id($page)];
        $say("$key: the whole page ({$page['file']}) in place of the crop");
      }
      if ($has_focus && (string) $entity->get('field_figure_focus')->value !== $page['focus']) {
        $edits['field_figure_focus'] = $page['focus'];
        $say("$key: focus box {$page['focus']}");
      }
      $caption = (string) $entity->get('field_figure_caption')->value;
      if ($plain($caption) === $page['was']) {
        $edits['field_figure_caption'] = ['value' => $page['caption'], 'format' => $entity->get('field_figure_caption')->format];
        $say("$key: caption \"" . $plain($page['caption']) . '"');
      }
      elseif ($plain($caption) !== $plain($page['caption'])) {
        $say("$key: kept the caption an editor changed (\"" . $plain($caption) . '"); the yearbook credit is: ' . $plain($page['caption']));
      }
      if ($edits) {
        foreach ($edits as $field => $value) {
          $entity->set($field, $value);
        }
        foreach (array_merge([$entity], $parents) as $paragraph) {
          $paragraph->setNeedsSave(TRUE);
        }
        $changed++;
      }
    }
    return;
  }
  foreach (['field_scroll_section', 'field_guide_blocks', 'field_gallery_items'] as $field) {
    if ($entity->hasField($field)) {
      foreach ($entity->get($field)->referencedEntities() as $child) {
        $walk($child, $entity instanceof Node ? [] : array_merge([$entity], $parents));
      }
    }
  }
};
$walk($node, []);

foreach (array_keys(array_diff_key($pages, $found)) as $key) {
  $say("Not found: no figure shows \"Integrating LSU: $key\".");
}
if (!$changed) {
  $say('Nothing to change.');
  return;
}
if (!$apply) {
  $say("Nothing saved: $changed figure(s) to change. Run again with apply=1.");
  return;
}
$node->setNewRevision(TRUE);
$node->setRevisionLogMessage('Integrating LSU: Pourciau, Harambe and Alpha Kappa Alpha as their whole 1973 Gumbo pages (palefire_exhibit_rpoe_gumbo_pages.php). Restore the previous revision to undo.');
$node->save();
$say("Saved $changed figure(s). Run: drush cr");

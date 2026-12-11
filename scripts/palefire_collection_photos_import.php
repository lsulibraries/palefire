<?php

/**
 * @file
 * Fills Collection photo nodes (palefire_collection_photos_setup.php).
 * Idempotent: a photo already there (same drawer and title) is left alone,
 * so editors' changes are kept.
 *
 *   drush php:script themes/custom/palefire/scripts/palefire_collection_photos_import.php
 *   drush php:script themes/custom/palefire/scripts/palefire_collection_photos_import.php -- apply=1
 *   drush php:script themes/custom/palefire/scripts/palefire_collection_photos_import.php -- apply=1 batch=data/collection-photo-candidates.json images=<folder>
 *   drush cr
 *
 * Without apply=1 it lists what it would create.
 *
 * Without batch= it imports the photos now in data/special-ledger.json
 * (each drawer's cabinet.photos): the same title, caption, source, call
 * number, links and crop, published, in the file's order. A public:// image
 * is used where it is; an image in the theme is copied to
 * public://special/collections/. Run it once, then the file's photos can be
 * managed in the editor (the file's list stays as the fallback for a drawer
 * left without photos).
 *
 * With batch= it imports a file of candidate photos (data/collection-photo-candidates.json):
 * images are <images>/<drawer>/<file>, copied to public://special/gallery/.
 * They are created unpublished, so an editor looks each over, then
 * publishes it. Add publish=1 to publish them as they come in.
 *
 * Either way, a photo's Catalog record number (field_cp_record) is filled
 * from data/collection-photo-records.json (call number => the catalog's
 * record number) where it is empty, also on photos already there, so the
 * viewer's Catalog record button appears. A number an editor entered is kept.
 */

use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\file\Entity\File;
use Drupal\media\Entity\Media;
use Drupal\node\Entity\Node;

if (PHP_SAPI !== 'cli') {
  return;
}
$args = [];
foreach ($extra ?? [] as $arg) {
  [$key, $value] = array_pad(explode('=', (string) $arg, 2), 2, '1');
  $args[$key] = $value;
}
$apply = ($args['apply'] ?? '') === '1';
$publish = ($args['publish'] ?? '') === '1';
$theme = dirname(__DIR__);

if (!\Drupal::entityTypeManager()->getStorage('node_type')->load('collection_photo')) {
  echo "The Collection photo content type is missing. Run palefire_collection_photos_setup.php -- apply=1 first.\n";
  return;
}

$media_type = NULL;
foreach (\Drupal::entityTypeManager()->getStorage('media_type')->loadMultiple() as $candidate) {
  if ($candidate->getSource()->getPluginId() === 'image' && ($media_type === NULL || $candidate->id() === 'image')) {
    $media_type = $candidate;
  }
}
if (!$media_type) {
  echo "No Image media type found.\n";
  return;
}
$source_field = $media_type->getSource()->getConfiguration()['source_field'];

// What to import: [drawer, photo fields, image (public:// or a file on disk)].
$rows = [
  '/v2/special/llmvc' => 'llmvc',
  '/v2/special/bookcollections' => 'books',
  '/v2/special/universityarchives' => 'ua',
  '/v2/oralhistory' => 'oh',
];
$todo = [];
if (!empty($args['batch'])) {
  $batch = $theme . '/' . ltrim($args['batch'], '/');
  $images = rtrim((string) ($args['images'] ?? ''), '/\\');
  $data = is_readable($batch) ? json_decode((string) file_get_contents($batch), TRUE) : NULL;
  if (!is_array($data['photos'] ?? NULL) || $images === '' || !is_dir($images)) {
    echo "batch= must be a JSON file in the theme and images= a folder of <drawer>/<file> images.\n";
    return;
  }
  foreach ($data['photos'] as $i => $photo) {
    $todo[] = ['drawer' => $photo['drawer'], 'photo' => $photo, 'disk' => $images . '/' . $photo['drawer'] . '/' . $photo['file'], 'weight' => (int) ($photo['weight'] ?? $i * 10)];
  }
  $folder = 'public://special/gallery';
}
else {
  $ledger = json_decode((string) file_get_contents($theme . '/data/special-ledger.json'), TRUE);
  foreach ($rows as $path => $drawer) {
    foreach ($ledger['rows'][$path]['cabinet']['photos'] ?? [] as $i => $photo) {
      $src = trim((string) ($photo['src'] ?? ''));
      if ($src === '') {
        continue;
      }
      $todo[] = [
        'drawer' => $drawer,
        'photo' => $photo,
        'uri' => str_starts_with($src, 'public://') ? $src : NULL,
        'disk' => str_starts_with($src, 'public://') ? NULL : $theme . '/' . ltrim($src, '/'),
        'weight' => $i * 10,
      ];
    }
  }
  $folder = 'public://special/collections';
}

$records_file = $theme . '/data/collection-photo-records.json';
$records = is_readable($records_file) ? (json_decode((string) file_get_contents($records_file), TRUE) ?: []) : [];
$linked = 0;

$nodes = \Drupal::entityTypeManager()->getStorage('node');
$fs = \Drupal::service('file_system');
$made = 0;
$kept = 0;
$skipped = [];

foreach ($todo as $item) {
  $photo = $item['photo'];
  $title = trim((string) $photo['title']);
  $exists = $nodes->getQuery()->accessCheck(FALSE)->condition('type', 'collection_photo')
    ->condition('field_cp_drawer', $item['drawer'])->condition('title', $title)->range(0, 1)->execute();
  if ($exists) {
    $kept++;
    $node = $nodes->load((int) reset($exists));
    $call = trim((string) $node->get('field_cp_call')->value);
    if ($node->hasField('field_cp_record') && $node->get('field_cp_record')->isEmpty() && $call !== '' && !empty($records[$call])) {
      if ($apply) {
        $node->set('field_cp_record', (string) $records[$call])->save();
      }
      $linked++;
    }
    continue;
  }
  if (!$apply) {
    echo "Would add [{$item['drawer']}] $title\n";
    $made++;
    continue;
  }

  // The image: a file already in public://, or one copied in.
  $uri = $item['uri'] ?? NULL;
  if ($uri === NULL) {
    if (!is_file($item['disk'])) {
      $skipped[] = "Image not found for \"$title\": {$item['disk']}";
      continue;
    }
    $fs->prepareDirectory($folder, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);
    $uri = $fs->copy($item['disk'], $folder . '/' . strtolower(preg_replace('/[^A-Za-z0-9._-]+/', '-', basename($item['disk']))), FileExists::Rename);
  }
  $files = \Drupal::entityTypeManager()->getStorage('file')->loadByProperties(['uri' => $uri]);
  $file = $files ? reset($files) : NULL;
  if (!$file) {
    if (!is_file($fs->realpath($uri) ?: '')) {
      $skipped[] = "File not found: $uri (\"$title\")";
      continue;
    }
    $file = File::create(['uri' => $uri, 'status' => 1]);
    $file->save();
  }
  $media_ids = \Drupal::entityQuery('media')->accessCheck(FALSE)
    ->condition('bundle', $media_type->id())->condition($source_field . '.target_id', $file->id())->range(0, 1)->execute();
  if ($media_ids) {
    $media_id = (int) reset($media_ids);
  }
  else {
    [$width, $height] = @getimagesize($fs->realpath($uri)) ?: [NULL, NULL];
    $media = Media::create([
      'bundle' => $media_type->id(),
      'name' => $title,
      'status' => 1,
      $source_field => ['target_id' => $file->id(), 'alt' => $title, 'width' => $width, 'height' => $height],
    ]);
    $media->save();
    $media_id = (int) $media->id();
  }

  $links = [];
  foreach (array_slice($photo['links'] ?? [], 0, 3) as $link) {
    $url = trim((string) ($link[1] ?? ''));
    if (trim((string) ($link[0] ?? '')) !== '' && $url !== '') {
      $links[] = ['uri' => str_starts_with($url, '/') ? 'internal:' . $url : $url, 'title' => trim((string) $link[0])];
    }
  }
  Node::create([
    'type' => 'collection_photo',
    'title' => $title,
    'status' => ($publish || empty($args['batch'])) ? 1 : 0,
    'field_cp_drawer' => $item['drawer'],
    'field_cp_image' => ['target_id' => $media_id],
    'field_cp_caption' => trim((string) ($photo['caption'] ?? '')),
    'field_cp_source' => trim((string) ($photo['source'] ?? '')),
    'field_cp_call' => trim((string) ($photo['call'] ?? '')),
    'field_cp_record' => (string) ($records[trim((string) ($photo['call'] ?? ''))] ?? ''),
    'field_cp_links' => $links,
    'field_cp_focus' => trim((string) ($photo['focus'] ?? '')),
    'field_cp_weight' => $item['weight'],
    'field_cp_evidence' => trim((string) ($photo['evidence'] ?? '')),
    'field_cp_rights' => trim((string) ($photo['rights'] ?? '')),
  ])->save();
  echo "Added [{$item['drawer']}] $title\n";
  $made++;
}

echo ($apply ? 'Added' : 'Would add') . " $made, left $kept that were already there; " . ($apply ? 'gave' : 'would give') . " $linked of them a catalog record number.\n";
foreach ($skipped as $line) {
  echo "Skipped: $line\n";
}
if (!$apply) {
  echo "Dry run only. Run again with -- apply=1 to make the changes.\n";
}

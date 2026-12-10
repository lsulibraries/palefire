<?php

/**
 * @file
 * "In this room": what the landing hero map's Directory lists for each room.
 *
 *   drush php:script scripts/palefire_space_contents.php
 *   drush php:script scripts/palefire_space_contents.php -- apply=1
 *   drush cr
 *
 * A dry run unless apply=1: it says what it would add. Safe to run again;
 * it only adds.
 *
 * The hero map (Rooms and access on /v2/special) has two views: the floor
 * plan and the Directory, the same rooms as a chart (entrance, floor, room,
 * then what is in the room; includes/map-directory.html.twig). This adds to
 * Building spaces room terms:
 * - field_space_contents ("In this room"): links, any number. The link text
 *   is what the Directory shows; a link to <nolink> shows the words alone.
 * - field_space_contents_label ("In this room label"): one short label set
 *   over each of the room’s links, e.g. "Collection" or "On view".
 * Both on the term’s edit form, after the Note; neither in the term’s own
 * display (the theme prints them from the map’s preprocess).
 *
 * Then fills them in for Hill Memorial’s rooms, from what the page already
 * links to: the collection guides, the current exhibition, the class and
 * event pages. A room that already has links or a label is left as it is.
 */

declare(strict_types=1);

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;

if (PHP_SAPI !== 'cli') {
  return;
}

$args = [];
foreach ($extra ?? [] as $arg) {
  if (str_contains((string) $arg, '=')) {
    [$key, $value] = explode('=', (string) $arg, 2);
    $args[$key] = $value;
  }
}
$apply = ($args['apply'] ?? '') === '1';
echo $apply ? 'Applying.' . PHP_EOL : 'Dry run: nothing is saved. Add -- apply=1 to apply.' . PHP_EOL;

$entity_type = 'taxonomy_term';
$bundle = 'building_space';
if (!\Drupal::entityTypeManager()->getStorage('taxonomy_vocabulary')->load($bundle)) {
  echo 'No Building spaces vocabulary: run palefire_building_map_setup.php first.' . PHP_EOL;
  return;
}

// 1. The fields. --------------------------------------------------------------

$fields = [
  'field_space_contents' => [
    'type' => 'link',
    'cardinality' => FieldStorageConfig::CARDINALITY_UNLIMITED,
    'storage_settings' => [],
    'label' => 'In this room',
    'description' => 'What the Directory view of the map lists under this room: a collection, the current exhibition, how to book. The link text is what shows. For words without a page, type <nolink> as the link.',
    // Internal or external links; link text required.
    'settings' => ['link_type' => 17, 'title' => 2],
    'widget' => ['type' => 'link_default', 'weight' => 20, 'settings' => ['placeholder_url' => '/v2/special/guides/llmvc', 'placeholder_title' => 'Book Collections']],
  ],
  'field_space_contents_label' => [
    'type' => 'string',
    'cardinality' => 1,
    'storage_settings' => ['max_length' => 40],
    'label' => 'In this room label',
    'description' => 'Optional: a short label over each of the links above, e.g. Collection or On view.',
    'settings' => [],
    'widget' => ['type' => 'string_textfield', 'weight' => 19, 'settings' => ['size' => 30, 'placeholder' => 'Collection']],
  ],
];

$added = [];
foreach ($fields as $name => $def) {
  if (!FieldStorageConfig::loadByName($entity_type, $name)) {
    echo "Would add storage {$entity_type}.{$name} ({$def['type']})" . PHP_EOL;
    if ($apply) {
      FieldStorageConfig::create([
        'field_name' => $name,
        'entity_type' => $entity_type,
        'type' => $def['type'],
        'cardinality' => $def['cardinality'],
        'settings' => $def['storage_settings'],
      ])->save();
      echo "  Added storage {$name}" . PHP_EOL;
    }
  }
  if (!FieldConfig::loadByName($entity_type, $bundle, $name)) {
    echo "Would add {$name} (\"{$def['label']}\") to Building spaces" . PHP_EOL;
    if ($apply) {
      FieldConfig::create([
        'field_name' => $name,
        'entity_type' => $entity_type,
        'bundle' => $bundle,
        'label' => $def['label'],
        'description' => $def['description'],
        'settings' => $def['settings'],
      ])->save();
      echo "  Added {$name}" . PHP_EOL;
      $added[] = $name;
    }
  }
}

if ($added) {
  $repo = \Drupal::service('entity_display.repository');
  $form = $repo->getFormDisplay($entity_type, $bundle, 'default');
  $view = $repo->getViewDisplay($entity_type, $bundle, 'default');
  foreach ($added as $name) {
    $form->setComponent($name, $fields[$name]['widget']);
    $view->removeComponent($name);
  }
  $form->save();
  $view->save();
  echo '  Placed on the term edit form, after the Note.' . PHP_EOL;
}

// 2. Hill Memorial’s rooms. ------------------------------------------------------

// map key => [label, [[link text, uri], ...]]. internal: paths keep working
// if the site moves; route:<nolink> shows the words alone.
$seed = [
  'hill_memorial.reading_room' => ['Collection', [
    ['Louisiana and Lower Mississippi Valley Collections', 'internal:/v2/special/guides/llmvc'],
    ['Book Collections', 'internal:/v2/special/guides/book-collections'],
    ['University Archives', 'internal:/v2/special/guides/university-archives'],
  ]],
  'hill_memorial.gallery_1' => ['On view', [
    ['Unlocking Special Collections: A Selection of Staff Favorites', 'internal:/260407/scspringexhibition2026'],
  ]],
  'hill_memorial.gallery_2' => ['On view', [
    ['LSU History', 'route:<nolink>'],
  ]],
  'hill_memorial.quiet_study' => ['Open to everyone', [
    ['Individual, quiet study', 'internal:/v2/special/quietstudy'],
  ]],
  'hill_memorial.seminar_space' => ['Instruction', [
    ['Small-group sessions with collection materials', 'route:<nolink>'],
  ]],
  'hill_memorial.oral_history' => ['Collection', [
    ['T. Harry Williams Center for Oral History', 'internal:/v2/oralhistory'],
  ]],
  'hill_memorial.mcilhenny_room' => ['Seats about fifty', [
    ['Plan a class', 'internal:/v2/special/mcilhennyroom'],
  ]],
  'hill_memorial.lecture_hall' => ['Talks and events', [
    ['Request a date', 'internal:/v2/special/lecturehall'],
  ]],
];

$fields_ready = FieldConfig::loadByName($entity_type, $bundle, 'field_space_contents') && FieldConfig::loadByName($entity_type, $bundle, 'field_space_contents_label');
$terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
foreach ($seed as $map_key => [$label, $links]) {
  $ids = $terms->getQuery()
    ->accessCheck(FALSE)
    ->condition('vid', $bundle)
    ->condition('field_map_key', $map_key)
    ->execute();
  if (!$ids) {
    echo "No room term for {$map_key}: skipped." . PHP_EOL;
    continue;
  }
  foreach ($terms->loadMultiple($ids) as $term) {
    $has_links = $fields_ready && !$term->get('field_space_contents')->isEmpty();
    $has_label = $fields_ready && trim((string) $term->get('field_space_contents_label')->value) !== '';
    if ($has_links || $has_label) {
      echo $term->label() . ': already filled in, left as it is.' . PHP_EOL;
      continue;
    }
    $titles = implode(' / ', array_column($links, 0));
    echo $term->label() . ": would add \"{$label}\": {$titles}" . PHP_EOL;
    if ($apply && $fields_ready) {
      $term->set('field_space_contents_label', $label);
      $term->set('field_space_contents', array_map(static fn (array $link): array => ['title' => $link[0], 'uri' => $link[1]], $links));
      $term->save();
      echo '  Saved.' . PHP_EOL;
    }
  }
}

if ($apply) {
  echo 'Done. Run drush cr.' . PHP_EOL;
}

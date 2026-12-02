<?php

/**
 * @file
 * The Hill Memorial map's resting photo: the McIlhenny Room's.
 *
 *   drush php:script scripts/palefire_map_rest_photo.php
 *   drush php:script scripts/palefire_map_rest_photo.php -- apply=1
 *   drush cr
 *
 * The landing map (/v2/special, Rooms and access) shows a building's own
 * photo while no room is lit: the Photo (field_space_media) of its
 * Building spaces term, the term whose map key is the building alone
 * (hill_memorial). This sets Hill Memorial's to the same Image media item
 * as the McIlhenny Room's (hill_memorial.mcilhenny_room), so both use one
 * file. To use another picture later, change the Photo on the Hill Memorial
 * term in the UI; nothing here needs running again.
 *
 * A dry run unless apply=1. Leaves a building photo that is already set
 * unless force=1.
 */

declare(strict_types=1);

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
$prefix = $apply ? '' : '[dry run] ';

$building_key = 'hill_memorial';
$room_key = 'hill_memorial.mcilhenny_room';

$terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
$find = static function (string $key) use ($terms) {
  $ids = $terms->getQuery()
    ->accessCheck(FALSE)
    ->condition('vid', 'building_space')
    ->condition('field_map_key', $key)
    ->range(0, 1)
    ->execute();
  return $ids ? $terms->load(reset($ids)) : NULL;
};

$building = $find($building_key);
$room = $find($room_key);
if (!$building) {
  echo "No Building spaces term with map key {$building_key}." . PHP_EOL;
  return;
}
if (!$room) {
  echo "No Building spaces term with map key {$room_key}." . PHP_EOL;
  return;
}
if (!$building->hasField('field_space_media')) {
  echo 'Building spaces terms have no field_space_media.' . PHP_EOL;
  return;
}
if ($room->get('field_space_media')->isEmpty()) {
  echo $room->label() . ' has no photo: nothing to copy.' . PHP_EOL;
  return;
}

$media_id = (int) $room->get('field_space_media')->target_id;
$current = $building->get('field_space_media')->isEmpty() ? 0 : (int) $building->get('field_space_media')->target_id;

if ($current === $media_id) {
  echo $building->label() . " already uses the {$room->label()} photo (media {$media_id})." . PHP_EOL;
  return;
}
if ($current && !$force) {
  echo $building->label() . " already has a photo (media {$current}): left as it is. Run with force=1 to replace it." . PHP_EOL;
  return;
}

echo $prefix . 'Set ' . $building->label() . "’s photo to the {$room->label()}’s (media {$media_id})" . ($current ? ", was media {$current}" : '') . '.' . PHP_EOL;
if ($apply) {
  $building->set('field_space_media', ['target_id' => $media_id]);
  $building->save();
}
else {
  echo 'Dry run: nothing saved. Run again with apply=1 to save.' . PHP_EOL;
}

<?php

/**
 * @file
 * Crops black bands out of an exhibition's pictures.
 *
 * Some scans were saved letterboxed or pillarboxed: the picture inside
 * solid black bars. On the timeline's stage and the walls those bars read
 * as part of the picture, and the faded plate behind the map shows them
 * as dark stripes. This finds every picture the exhibition uses (on its
 * blocks, entries and their media, at any depth), measures each edge for
 * rows or columns that are almost all near-black, and crops them off the
 * original file. Everything drawn from the file (image styles, the stage,
 * the walls, the object view) follows.
 *
 * Run from the theme folder on production:
 *   drush php:script scripts/palefire_exhibit_crop_bands.php
 *   drush php:script scripts/palefire_exhibit_crop_bands.php -- apply=1
 *
 * A dry run unless apply=1: it lists each picture with bands and the crop
 * it would make, and saves nothing.
 *
 * Arguments:
 *   apply=1     Crop and save.
 *   path=/v2/…  The exhibition (default /v2/oralhistory/exhibitions/rpoe).
 *   skip=a,b    File names to leave alone (as listed by the dry run).
 *
 * On apply, each file is first copied beside itself as
 * <name>.uncropped.<ext> (kept if one is already there, so a second run
 * never overwrites the true original), then cropped in place at the same
 * format; the width and height stored on every image field that uses it
 * are updated, and its image style derivatives are flushed. To undo one,
 * copy its .uncropped file back over it and run drush cr.
 *
 * A band is a run of rows or columns, from an edge in, where at least 97%
 * of the sampled pixels are near-black (each channel under 28 of 255).
 * Edges thinner than 3px are left, and nothing is cropped past a third of
 * the picture on any side.
 */

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\FieldableEntityInterface;
use Drupal\file\FileInterface;
use Drupal\image\Plugin\Field\FieldType\ImageItem;

$args = [];
foreach ((isset($extra) && is_array($extra)) ? $extra : [] as $arg) {
  if (str_contains((string) $arg, '=')) {
    [$k, $v] = explode('=', (string) $arg, 2);
    $args[trim($k)] = trim($v);
  }
}
$apply = ($args['apply'] ?? '') === '1';
$alias = '/' . trim($args['path'] ?? '/v2/oralhistory/exhibitions/rpoe', '/');
$skip = array_filter(array_map('trim', explode(',', $args['skip'] ?? '')));

if (!function_exists('imagecreatefromstring')) {
  echo 'The GD extension is missing: nothing to do.' . PHP_EOL;
  return;
}

$path = \Drupal::service('path_alias.manager')->getPathByAlias($alias);
$node = preg_match('~^/node/(\d+)$~', $path, $m) ? \Drupal::entityTypeManager()->getStorage('node')->load($m[1]) : NULL;
if (!$node) {
  echo "Not found: {$alias}" . PHP_EOL;
  return;
}

// Every image file the exhibition uses, by file ID: through paragraphs and
// media at any depth.
$files = [];
$seen = [];
$walk = function (FieldableEntityInterface $entity) use (&$walk, &$files, &$seen): void {
  $key = $entity->getEntityTypeId() . ':' . $entity->id();
  if (isset($seen[$key])) {
    return;
  }
  $seen[$key] = TRUE;
  foreach ($entity->getFields() as $field) {
    $type = $field->getFieldDefinition()->getType();
    if ($type === 'image') {
      foreach ($field as $item) {
        if ($item->entity instanceof FileInterface) {
          $files[$item->entity->id()] = $item->entity;
        }
      }
    }
    elseif (in_array($type, ['entity_reference', 'entity_reference_revisions'], TRUE)) {
      $target = $field->getFieldDefinition()->getSetting('target_type');
      if (in_array($target, ['paragraph', 'media'], TRUE)) {
        foreach ($field->referencedEntities() as $child) {
          if ($child instanceof FieldableEntityInterface) {
            $walk($child);
          }
        }
      }
    }
  }
};
$walk($node);

// The bands on each side of a GD image, in pixels.
$bands = function ($im): array {
  $w = imagesx($im);
  $h = imagesy($im);
  $dark = function (int $x, int $y) use ($im): bool {
    $c = imagecolorsforindex($im, imagecolorat($im, $x, $y));
    return $c['red'] < 28 && $c['green'] < 28 && $c['blue'] < 28;
  };
  $row = function (int $y) use ($w, $dark): bool {
    $n = 0;
    $all = 0;
    for ($x = 0; $x < $w; $x += 2) {
      $all++;
      $n += $dark($x, $y) ? 1 : 0;
    }
    return $all && $n / $all >= 0.97;
  };
  $col = function (int $x) use ($h, $dark): bool {
    $n = 0;
    $all = 0;
    for ($y = 0; $y < $h; $y += 2) {
      $all++;
      $n += $dark($x, $y) ? 1 : 0;
    }
    return $all && $n / $all >= 0.97;
  };
  $max_x = intdiv($w, 3);
  $max_y = intdiv($h, 3);
  $l = 0;
  while ($l < $max_x && $col($l)) {
    $l++;
  }
  $r = 0;
  while ($r < $max_x && $col($w - 1 - $r)) {
    $r++;
  }
  $t = 0;
  while ($t < $max_y && $row($t)) {
    $t++;
  }
  $b = 0;
  while ($b < $max_y && $row($h - 1 - $b)) {
    $b++;
  }
  // Thin edges (a scan’s own hairline) are left.
  $cut = ['l' => $l, 'r' => $r, 't' => $t, 'b' => $b];
  foreach ($cut as $side => $px) {
    if ($px < 3) {
      $cut[$side] = 0;
    }
  }
  return $cut + ['w' => $w, 'h' => $h];
};

$file_system = \Drupal::service('file_system');
$usage = \Drupal::service('file.usage');
$found = 0;
$done = 0;

foreach ($files as $fid => $file) {
  $uri = $file->getFileUri();
  $name = basename($uri);
  $real = $file_system->realpath($uri);
  if (!$real || !is_file($real)) {
    continue;
  }
  $mime = $file->getMimeType();
  if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], TRUE)) {
    continue;
  }
  $im = @imagecreatefromstring((string) file_get_contents($real));
  if (!$im) {
    continue;
  }
  $cut = $bands($im);
  if ($cut['l'] + $cut['r'] + $cut['t'] + $cut['b'] === 0) {
    continue;
  }
  $found++;
  $nw = $cut['w'] - $cut['l'] - $cut['r'];
  $nh = $cut['h'] - $cut['t'] - $cut['b'];
  $skipped = in_array($name, $skip, TRUE);
  echo ($apply && !$skipped ? '' : ($skipped ? '[skipped] ' : '[dry run] ')) . "{$name} (file {$fid}): {$cut['w']}×{$cut['h']}, bands left {$cut['l']}, right {$cut['r']}, top {$cut['t']}, bottom {$cut['b']} → {$nw}×{$nh}" . PHP_EOL;
  if (!$apply || $skipped) {
    continue;
  }

  // Keep the true original beside it.
  $backup = preg_replace('~(\.[^./]+)$~', '.uncropped$1', $real);
  if ($backup && !file_exists($backup) && !copy($real, $backup)) {
    echo "  Could not copy {$name} aside: left as it is." . PHP_EOL;
    continue;
  }

  $out = imagecrop($im, ['x' => $cut['l'], 'y' => $cut['t'], 'width' => $nw, 'height' => $nh]);
  if (!$out) {
    echo "  Could not crop {$name}: left as it is." . PHP_EOL;
    continue;
  }
  $saved = match ($mime) {
    'image/png' => imagepng($out, $real, 6),
    'image/webp' => imagewebp($out, $real, 90),
    default => imagejpeg($out, $real, 92),
  };
  if (!$saved) {
    echo "  Could not save {$name}: its .uncropped copy is the original." . PHP_EOL;
    continue;
  }
  clearstatcache(TRUE, $real);
  $file->setSize((int) filesize($real));
  $file->save();

  // The stored size on every image field that uses the file.
  $storage = \Drupal::entityTypeManager();
  foreach ($usage->listUsage($file) as $module => $types) {
    foreach ($types as $type => $ids) {
      if (!$storage->hasDefinition($type)) {
        continue;
      }
      foreach ($storage->getStorage($type)->loadMultiple(array_keys($ids)) as $entity) {
        if (!$entity instanceof ContentEntityInterface) {
          continue;
        }
        $changed = FALSE;
        foreach ($entity->getFields() as $field) {
          if ($field->getFieldDefinition()->getType() !== 'image') {
            continue;
          }
          foreach ($field as $item) {
            if ($item instanceof ImageItem && (int) $item->target_id === (int) $fid) {
              $item->width = $nw;
              $item->height = $nh;
              $changed = TRUE;
            }
          }
        }
        if ($changed) {
          $entity->save();
        }
      }
    }
  }
  image_path_flush($uri);
  $done++;
  echo "  Cropped; the original is kept as " . basename((string) $backup) . PHP_EOL;
}

if (!$found) {
  echo 'No pictures with black bands in ' . count($files) . " pictures of {$alias}." . PHP_EOL;
}
elseif (!$apply) {
  echo "{$found} of " . count($files) . ' pictures have bands. Dry run: nothing saved. Run again with apply=1 to crop.' . PHP_EOL;
}
else {
  echo "Cropped {$done} of {$found}. Run drush cr so pages pick up the new sizes." . PHP_EOL;
}

<?php

/**
 * @file
 * Exhibition page: "A New Look for LSU Libraries", the redesign of
 * lib.lsu.edu shown before and after, as a Modular page in exhibition mode.
 * Run palefire_exhibit_setup.php first.
 *
 * A dry run unless apply=1. The first run creates the page, UNPUBLISHED.
 * A later run updates the same page in place (same node, address and
 * published state): its galleries are rebuilt from the data, and each
 * screenshot whose file has changed is replaced.
 *
 * Two editions from the same data (data/redesign.json):
 * - public: the title page and the public galleries.
 * - staff: the same, then the galleries marked "staff" (building guides and
 *   exhibitions, standards, deployment), under its own title. Restrict who
 *   can view it in the Drupal UI.
 * Both editions share the screenshots' media items, so build both from the
 * same folder.
 *
 * Copy the "Redesign screenshots" folder to the server first
 * (docs/redesign-screenshots.md says how the PNGs are made), then:
 *
 *   drush php:script themes/custom/palefire/scripts/palefire_exhibit_redesign.php -- images=/tmp/redesign-shots path=/v2/exhibitions/redesign
 *   drush php:script themes/custom/palefire/scripts/palefire_exhibit_redesign.php -- images=/tmp/redesign-shots path=/v2/exhibitions/redesign apply=1
 *   drush php:script themes/custom/palefire/scripts/palefire_exhibit_redesign.php -- images=/tmp/redesign-shots edition=staff path=/v2/exhibitions/redesign-staff apply=1
 *   drush cr
 *
 * Arguments after "--":
 *   images=<folder>         Required. The "Redesign screenshots" folder.
 *   apply=1                 Write. Without it, only says what would change.
 *   edition=public|staff    Which page to build (default: public).
 *   format=<text format>    Text format for the text (default: WYSIWYG).
 *   path=<alias>            URL alias, used when the page is created.
 *   credit=1                On an update, also replace the credit line.
 *   nid=<id>                The page to update, when its title was changed
 *                           in Drupal (it is found by title otherwise).
 *
 * An update replaces every gallery with the data's, so text changed in
 * Drupal inside a gallery is lost: change it in data/redesign.json. The
 * title, address and published state are never touched, and the credit
 * line is kept unless credit=1 (editors fill in its names in Drupal).
 *
 * Walls: an entry whose image group holds two figures (captioned "Before"
 * and "After", or "Twilight" and "Cream") is a pair in one frame: its first
 * figure gets Align "1 0 0 0", so it opens the Wipe / Fade comparison, its
 * tile shows both split down the middle, and a wall that opens on it has a
 * slider on its lead. One figure opens as a picture. Screenshots are first screens at
 * 1440 x 900 and 375 x 812 (at 2x); each caption gives its date. Alt text
 * is in the data.
 *
 * Images: each PNG is an Image media item named "Redesign: <file name>"
 * under public://exhibitions/redesign, shared by both editions. A run
 * imports the new ones, replaces the file of any whose PNG has changed and
 * brings the alt text up to date. A PNG missing from the folder keeps the
 * picture already on the site. Missing files are listed at the end.
 */

declare(strict_types=1);

use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\field\Entity\FieldConfig;
use Drupal\file\Entity\File;
use Drupal\media\Entity\Media;
use Drupal\node\Entity\Node;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\paragraphs\Entity\ParagraphsType;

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

foreach (['exhibit_page', 'exhibit_entry', 'exhibit_figure', 'exhibit_gallery', 'guide_text'] as $id) {
  if (!ParagraphsType::load($id)) {
    throw new \RuntimeException("'$id' not found. Run palefire_exhibit_setup.php first.");
  }
}

$edition = $args['edition'] ?? 'public';
if (!in_array($edition, ['public', 'staff'], TRUE)) {
  throw new \RuntimeException('edition must be "public" or "staff".');
}
$staff = $edition === 'staff';

$apply = ($args['apply'] ?? '') === '1';
$replace_credit = ($args['credit'] ?? '') === '1';

$images_dir = rtrim($args['images'] ?? '', '/\\');
if ($images_dir === '' || !is_dir($images_dir)) {
  throw new \RuntimeException('Pass images=<folder>: the "Redesign screenshots" folder copied to the server.');
}

$data_file = __DIR__ . '/data/redesign.json';
$data = json_decode((string) file_get_contents($data_file), TRUE);
if (!is_array($data) || !($data['pages'] ?? [])) {
  throw new \RuntimeException("Couldn't read the galleries from $data_file.");
}
// The staff edition adds its galleries after the public ones.
$pages = array_values(array_filter($data['pages'], fn ($page) => $staff || empty($page['staff'])));

$title = $staff ? $data['staff']['title'] : $data['title'];
$found = \Drupal::entityQuery('node')->accessCheck(FALSE)
  ->condition('type', 'modular_page')
  ->condition('title', $title)
  ->range(0, 1)->execute();
$existing_nid = $found ? (int) reset($found) : NULL;
// nid=<id> names the page when its title was changed in Drupal.
if (!empty($args['nid'])) {
  $existing_nid = (int) $args['nid'];
  $named = Node::load($existing_nid);
  if (!$named || $named->bundle() !== 'modular_page') {
    throw new \RuntimeException("node/$existing_nid is not a Modular page.");
  }
}

// Text uses the WYSIWYG format, never full_html.
$formats = filter_formats();
$format = $args['format'] ?? NULL;
foreach ($format === NULL ? $formats : [] as $id => $candidate) {
  if ($id === 'wysiwyg' || strcasecmp((string) $candidate->label(), 'WYSIWYG') === 0) {
    $format = $id;
    break;
  }
}
if ($format === NULL || !isset($formats[$format])) {
  throw new \RuntimeException('No WYSIWYG text format found. Pass format=<machine name>.');
}
echo ($apply ? '' : '[dry run] ') . "Edition: $edition. Text format: $format. " . ($existing_nid ? "Updating node/$existing_nid." : 'Creating the page.') . PHP_EOL;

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

$skipped = [];
$html = fn (string $markup) => ['value' => trim($markup), 'format' => $format];

// Images. --------------------------------------------------------------------

/** @var \Drupal\Core\File\FileSystemInterface $fs */
$fs = \Drupal::service('file_system');
$destination = 'public://exhibitions/redesign';
if ($apply) {
  $fs->prepareDirectory($destination, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);
}
$media_ids = [];

// What a run did (or would do) to the screenshots.
$stats = ['import' => [], 'replace' => [], 'alt' => [], 'same' => 0];

// Copies a PNG into the files folder; the media item's image field value.
$import = function (string $relative, string $path, string $alt) use ($fs, $destination): array {
  $safe = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower(pathinfo($relative, PATHINFO_FILENAME))), '-') . '.' . strtolower(pathinfo($relative, PATHINFO_EXTENSION));
  $uri = $fs->copy($path, "$destination/$safe", FileExists::Rename);
  $file = File::create(['uri' => $uri, 'status' => 1]);
  $file->save();
  [$width, $height] = getimagesize($path) ?: [NULL, NULL];
  return ['target_id' => $file->id(), 'alt' => $alt, 'width' => $width, 'height' => $height];
};

// One media item per file ("Redesign: <file>"), shared by both editions:
// imported when new, its file replaced when the PNG has changed, its alt
// text brought up to date. Returns the media id, 0 for one a dry run would
// import, NULL when there is no picture.
$media = function (?string $relative) use (&$media_ids, &$stats, $apply, $import, $images_dir, $media_type, $source_field, $data, &$skipped): ?int {
  if (!$relative) {
    return NULL;
  }
  if (array_key_exists($relative, $media_ids)) {
    return $media_ids[$relative];
  }
  $name = 'Redesign: ' . pathinfo($relative, PATHINFO_FILENAME);
  $path = $images_dir . '/' . $relative;
  $alt = (string) ($data['alt'][$relative] ?? '');
  $existing = \Drupal::entityQuery('media')->accessCheck(FALSE)
    ->condition('bundle', $media_type->id())->condition('name', $name)->range(0, 1)->execute();
  $item = $existing ? Media::load(reset($existing)) : NULL;

  if (!is_file($path)) {
    $skipped[] = "Image not found: $path" . ($item ? ' (the picture already on the site is kept).' : '');
    return $media_ids[$relative] = $item ? (int) $item->id() : NULL;
  }

  if ($item) {
    $current = $item->get($source_field)->entity;
    $uri = $current ? $current->getFileUri() : '';
    $same_file = $uri !== '' && is_file($uri) && hash_file('sha1', $uri) === hash_file('sha1', $path);
    $same_alt = (string) $item->get($source_field)->alt === $alt;
    if ($same_file && $same_alt) {
      $stats['same']++;
      return $media_ids[$relative] = (int) $item->id();
    }
    $stats[$same_file ? 'alt' : 'replace'][] = $relative;
    if ($apply) {
      $value = $same_file
        ? ['alt' => $alt] + $item->get($source_field)->first()->getValue()
        : $import($relative, $path, $alt);
      $item->set($source_field, $value);
      $item->save();
    }
    return $media_ids[$relative] = (int) $item->id();
  }

  $stats['import'][] = $relative;
  if (!$apply) {
    return $media_ids[$relative] = 0;
  }
  $item = Media::create([
    'bundle' => $media_type->id(),
    'name' => $name,
    'status' => 1,
    $source_field => $import($relative, $path, $alt),
  ]);
  $item->save();
  return $media_ids[$relative] = (int) $item->id();
};

// Blocks. --------------------------------------------------------------------

$ref = fn (?int $id) => $id ? ['target_id' => $id] : NULL;
$keep = fn (array $values) => array_filter($values, fn ($v) => $v !== NULL && $v !== '');

// Two screenshots of one page share a frame: Align "1 0 0 0" on the first
// lays it over the second as it is, so the pair opens the Wipe / Fade
// comparison, its tile shows both and a wall that opens on it has a slider
// on its lead (_palefire_exhibit_same_frame() in palefire.theme). Without
// it two images are two pages.
$has_align = (bool) FieldConfig::loadByName('paragraph', 'exhibit_figure', 'field_figure_align');
if (!$has_align) {
  $skipped[] = 'field_figure_align is not on Image: re-run palefire_exhibit_setup.php, or the pairs open as two pages, not a comparison.';
}

$figure = function (array $b, string $layout, bool $over = FALSE) use ($media, $ref, $keep, $html, $has_align, &$skipped): Paragraph {
  $id = $media($b['image'] ?? NULL);
  if ($id === NULL) {
    $skipped[] = 'No image for "' . $b['source'] . '": the figure keeps its caption; add the image in the editor.';
  }
  return Paragraph::create($keep([
    'type' => 'exhibit_figure',
    'field_figure_image' => $ref($id),
    'field_figure_caption' => ($b['caption'] ?? '') !== '' ? $html('<p>' . $b['caption'] . '</p>') : NULL,
    'field_figure_layout' => $layout,
    'field_figure_align' => $over && $has_align ? '1 0 0 0' : NULL,
  ]));
};

$block = function (array $b) use (&$block, $figure, $keep, $html): ?Paragraph {
  switch ($b['type']) {
    case 'text':
      return Paragraph::create($keep([
        'type' => 'guide_text',
        'field_block_title' => $b['title'] ?? NULL,
        'field_block_body' => $html($b['body']),
        'field_text_style' => $b['style'] ?? 'default',
      ]));

    case 'gallery':
      return Paragraph::create($keep([
        'type' => 'exhibit_gallery',
        'field_gallery_items' => array_map(fn ($f, $i) => $figure($f, 'center', $i === 0 && count($b['figures']) === 2), $b['figures'], array_keys($b['figures'])),
        'field_figure_caption' => ($b['caption'] ?? '') !== '' ? $html($b['caption']) : NULL,
      ]));

    case 'entry':
      return Paragraph::create($keep([
        'type' => 'exhibit_entry',
        'field_block_title' => $b['title'],
        'field_section_anchor' => $b['anchor'],
        'field_entry_bio' => $b['bio'] !== '' ? $html($b['bio']) : NULL,
        'field_guide_blocks' => array_values(array_filter(array_map($block, $b['blocks']))),
      ]));
  }
  return NULL;
};

// Display (added 2026-10-21): left out where the site's setup predates it
// (the galleries then read as stories; set Wall later).
$has_display = (bool) FieldConfig::loadByName('paragraph', 'exhibit_page', 'field_exhibit_display');
if (!$has_display) {
  $skipped[] = 'field_exhibit_display is not on Gallery: re-run palefire_exhibit_setup.php, then set Display to "Wall" on Special Collections, Guides and Exhibitions.';
}
$sections = [];
foreach ($pages as $page) {
  $sections[] = Paragraph::create($keep([
    'type' => 'exhibit_page',
    'field_section_title' => $page['title'],
    'field_section_anchor' => $page['anchor'],
    'field_exhibit_display' => $has_display ? ($page['display'] ?? 'story') : NULL,
    'field_guide_blocks' => array_values(array_filter(array_map($block, $page['blocks']))),
  ]));
  echo ($apply ? 'Built' : 'Would build') . ' gallery: ' . $page['title'] . PHP_EOL;
}

// The page. ------------------------------------------------------------------

$values = [
  'type' => 'modular_page',
  'title' => $title,
  'status' => 0,
  'field_scroll_section' => $sections,
  'field_modular_type' => 'exhibition',
  'field_exhibit_subtitle' => $staff ? $data['staff']['subtitle'] : $data['subtitle'],
  'field_exhibit_credit' => $html($data['credit']),
  'field_intro' => $html($staff ? $data['staff']['intro'] : $data['intro']),
  'field_exhibit_cover' => $ref($media($data['cover'])),
  'field_exhibit_year' => $data['year'],
];
$node_fields = \Drupal::service('entity_field.manager')->getFieldDefinitions('node', 'modular_page');
foreach (array_keys($values) as $name) {
  if (str_starts_with($name, 'field_') && !isset($node_fields[$name])) {
    $skipped[] = "$name is not on Modular page; run palefire_exhibit_setup.php.";
    unset($values[$name]);
  }
}
if (!empty($args['path'])) {
  $values['path'] = ['alias' => '/' . ltrim($args['path'], '/')];
}

// What happened to the screenshots.
$verb = $apply ? '' : 'would be ';
echo count($stats['import']) . " screenshots {$verb}imported, " . count($stats['replace']) . " {$verb}replaced, " . count($stats['alt']) . " {$verb}given new alt text, {$stats['same']} unchanged." . PHP_EOL;
foreach (['import' => 'New', 'replace' => 'Replaced', 'alt' => 'Alt text'] as $key => $label) {
  if ($stats[$key]) {
    echo "  $label: " . implode(', ', $stats[$key]) . PHP_EOL;
  }
}

$log = "Exhibition: the redesign of lib.lsu.edu, before and after, $edition edition (palefire_exhibit_redesign.php).";
$node = $existing_nid ? Node::load($existing_nid) : NULL;

if ($node) {
  // The page exists: its galleries, intro, subtitle, cover and year follow
  // the data. Title, address and published state stay as they are.
  unset($values['type'], $values['title'], $values['status'], $values['path']);
  if (!$replace_credit) {
    unset($values['field_exhibit_credit']);
  }
  $had = $node->hasField('field_scroll_section') ? $node->get('field_scroll_section')->count() : 0;
  echo "node/$existing_nid (" . ($node->isPublished() ? 'published' : 'unpublished') . ', last changed ' . date('Y-m-d H:i', (int) $node->getChangedTime()) . "): its $had galleries " . ($apply ? 'are' : 'would be') . ' replaced by ' . count($sections) . '. Text changed in Drupal inside a gallery is not kept.' . PHP_EOL;
  echo ($replace_credit ? 'The credit line is replaced (credit=1).' : 'The credit line on the page is kept (credit=1 replaces it).') . PHP_EOL;
  if ($apply) {
    foreach ($values as $name => $value) {
      if ($value !== NULL) {
        $node->set($name, $value);
      }
    }
    $node->setNewRevision(TRUE);
    $node->setRevisionCreationTime(\Drupal::time()->getRequestTime());
    $node->setRevisionLogMessage($log . ' Updated in place.');
    $node->save();
    echo "Updated $edition exhibition page: node/" . $node->id() . ' (' . $node->toUrl('canonical', ['absolute' => TRUE])->toString() . ')' . PHP_EOL;
  }
}
elseif ($apply) {
  $node = Node::create(array_filter($values, fn ($v) => $v !== NULL));
  $node->setRevisionLogMessage($log);
  $node->save();
  echo "Created unpublished $edition exhibition page: node/" . $node->id() . ' (' . $node->toUrl('canonical', ['absolute' => TRUE])->toString() . ')' . PHP_EOL;
}
else {
  echo "An unpublished $edition page titled “{$title}” would be created" . (!empty($args['path']) ? ' at /' . ltrim($args['path'], '/') : '') . '.' . PHP_EOL;
}

foreach (array_unique($skipped) as $line) {
  echo 'Skipped: ' . $line . PHP_EOL;
}
if (!$apply) {
  echo 'Dry run: nothing was changed. Add apply=1 to write.' . PHP_EOL;
}
elseif ($existing_nid) {
  echo 'Run: drush cr' . PHP_EOL;
}
else {
  echo $staff
    ? 'Restrict who can view it, review it, then publish. Run: drush cr' . PHP_EOL
    : 'Review it, then publish. Run: drush cr' . PHP_EOL;
}

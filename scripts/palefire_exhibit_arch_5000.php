<?php

/**
 * @file
 * Exhibition page: "Old South Baton Rouge: Three Studies from ARCH 5000",
 * the StoryMaps of William Hunter's design studio (a 2026–27 Special
 * Collections Faculty Fellow), as a Modular page in exhibition mode. Run
 * palefire_exhibit_setup.php first.
 *
 * A dry run unless apply=1. The first run creates the page, UNPUBLISHED. A
 * later run updates the same page in place (same node, address, credit and
 * published state): its galleries are rebuilt from the data, so text
 * changed in Drupal inside a gallery is lost.
 *
 * The text and pictures are the students' and stay out of this repository.
 * Copy the "arch-5000" folder to the server first; it holds:
 * - arch-5000.json: the text, captions, alt text and order.
 * - masters/: 130 JPEGs, 2560 px at most.
 * - highland-road-drive.mp4 and .jpg: the drive video and its poster.
 *
 *   drush php:script scripts/palefire_exhibit_arch_5000.php -- src=$HOME/arch-5000
 *   drush php:script scripts/palefire_exhibit_arch_5000.php -- src=$HOME/arch-5000 apply=1
 *   drush cr
 *
 * Arguments after "--":
 *   src=<folder>          Required. The "arch-5000" folder.
 *   apply=1               Write. Without it, only says what would change.
 *   format=<text format>  Text format for the text (default: WYSIWYG).
 *   path=<alias>          Default /v2/special/exhibitions/arch-5000.
 *   nid=<id>              The page to update, when it has neither the title
 *                         nor the address any more.
 *
 * Ten walls. An entry is its text, then its pictures. Two pictures of one
 * view (then and now) share a frame: the first has Align "1 0 0 0", so the
 * pair opens the Wipe / Fade comparison, and a wall that opens on one has a
 * slider on its lead. An entry without a picture hangs as a text plate on
 * its Summary. The video is a link on its own line, which the theme plays
 * in place (src/ExhibitVideo.php).
 *
 * Images: one Image media item per JPEG, "ARCH 5000: <file name>", under
 * public://exhibitions/arch-5000, reused on a later run; its file is
 * replaced when the JPEG has changed and its alt text kept up to date.
 *
 * Publishing it: data/faculty-fellows.json already links William Hunter's
 * card to this address; the link appears once the page is published and
 * the cache is rebuilt (drush cr).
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
$apply = ($args['apply'] ?? '') === '1';

foreach (['exhibit_page', 'exhibit_entry', 'exhibit_figure', 'exhibit_gallery', 'guide_text'] as $id) {
  if (!ParagraphsType::load($id)) {
    throw new \RuntimeException("{$id} not found. Run palefire_exhibit_setup.php first.");
  }
}
// Without these the page would be wrong, not just plainer.
foreach ([['exhibit_page', 'field_exhibit_display'], ['exhibit_figure', 'field_figure_align'], ['exhibit_entry', 'field_entry_summary']] as [$bundle, $name]) {
  if (!FieldConfig::loadByName('paragraph', $bundle, $name)) {
    throw new \RuntimeException("{$name} is not on {$bundle}. Run its setup script first.");
  }
}

$src = rtrim($args['src'] ?? '', '/\\');
if ($src === '' || !is_dir($src . '/masters')) {
  throw new \RuntimeException('Pass src=<folder>: the "arch-5000" folder copied to the server.');
}
$data = json_decode((string) @file_get_contents($src . '/arch-5000.json'), TRUE);
if (!is_array($data) || count($data['pages'] ?? []) !== 10) {
  throw new \RuntimeException("Could not read the 10 galleries from {$src}/arch-5000.json.");
}

// Every picture and the video must be there before anything is written.
$wanted = [$data['cover'] => TRUE];
foreach ($data['pages'] as $page) {
  if ($page['lead']) {
    $wanted[$page['lead']] = TRUE;
  }
  foreach ($page['entries'] as $entry) {
    foreach ($entry['pictures'] as $picture) {
      $wanted[$picture['image']] = TRUE;
    }
  }
}
$video_base = pathinfo($data['video'], PATHINFO_FILENAME);
$missing = array_values(array_filter(array_keys($wanted), static fn ($key) => !is_file("{$src}/masters/{$key}.jpg")));
foreach (['mp4', 'jpg'] as $extension) {
  if (!is_file("{$src}/{$video_base}.{$extension}")) {
    $missing[] = "{$video_base}.{$extension}";
  }
}
if ($missing) {
  throw new \RuntimeException('Missing from the folder: ' . implode(', ', $missing));
}

// The page: by nid, then its address, then its title.
$title = $data['title'];
$path = '/' . ltrim($args['path'] ?? '/v2/special/exhibitions/arch-5000', '/');
$nid = (int) ($args['nid'] ?? 0);
if (!$nid && preg_match('#^/node/(\d+)$#', \Drupal::service('path_alias.manager')->getPathByAlias($path), $m)) {
  $nid = (int) $m[1];
}
if (!$nid) {
  $found = \Drupal::entityQuery('node')->accessCheck(FALSE)
    ->condition('type', 'modular_page')->condition('title', $title)->range(0, 1)->execute();
  $nid = $found ? (int) reset($found) : 0;
}
$node = $nid ? Node::load($nid) : NULL;
if ($nid && (!$node || $node->bundle() !== 'modular_page' || $node->get('field_modular_type')->value !== 'exhibition')) {
  throw new \RuntimeException("node/{$nid} is not an exhibition page.");
}
if ($node && !$node->isLatestRevision()) {
  throw new \RuntimeException("node/{$nid} has a newer draft. Publish or delete it first.");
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
$notes = [];
$html_filter = $formats[$format]->filters('filter_html');
if ($html_filter && $html_filter->status) {
  $allowed = (string) ($html_filter->settings['allowed_html'] ?? '');
  foreach (['table', 'caption', 'thead', 'tbody', 'tr', 'th', 'td', 'h4', 'blockquote', 'ul', 'em', 'a'] as $tag) {
    if (!preg_match('/<' . $tag . '[\s>]/', $allowed)) {
      $notes[] = "The {$format} format strips <{$tag}>: allow it, or the text loses it.";
    }
  }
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

echo ($apply ? '' : '[dry run] ') . "Text format: {$format}. " . ($node ? "Updating node/{$nid}." : 'Creating the page.') . PHP_EOL;

// Files. ---------------------------------------------------------------------

/** @var \Drupal\Core\File\FileSystemInterface $fs */
$fs = \Drupal::service('file_system');
$destination = 'public://exhibitions/arch-5000';
if ($apply) {
  $fs->prepareDirectory($destination, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);
}

// The video and its poster keep their names (the poster is found by name).
$video_url = '';
foreach (['jpg', 'mp4'] as $extension) {
  $from = "{$src}/{$video_base}.{$extension}";
  $uri = "{$destination}/{$video_base}.{$extension}";
  $same = is_file($uri) && hash_file('sha1', $uri) === hash_file('sha1', $from);
  echo "{$video_base}.{$extension}: " . ($same ? 'already there' : ($apply ? 'copied' : 'would be copied')) . PHP_EOL;
  if ($apply && !$same) {
    $fs->copy($from, $uri, FileExists::Replace);
  }
  if ($apply && !\Drupal::entityTypeManager()->getStorage('file')->loadByProperties(['uri' => $uri])) {
    File::create(['uri' => $uri, 'status' => 1])->save();
  }
  $video_url = \Drupal::service('file_url_generator')->generateString($uri);
}

$media_ids = [];
$stats = ['imported' => 0, 'replaced' => 0, 'given new alt text' => 0, 'unchanged' => 0];

// One media item per JPEG. Returns its id, or 0 in a dry run for a new one.
$media = function (string $key) use (&$media_ids, &$stats, $apply, $fs, $src, $destination, $media_type, $source_field, $data): int {
  if (isset($media_ids[$key])) {
    return $media_ids[$key];
  }
  $name = "ARCH 5000: {$key}";
  $from = "{$src}/masters/{$key}.jpg";
  $alt = (string) ($data['alt'][$key] ?? '');
  $ids = \Drupal::entityQuery('media')->accessCheck(FALSE)
    ->condition('bundle', $media_type->id())->condition('name', $name)->range(0, 1)->execute();
  $item = $ids ? Media::load(reset($ids)) : NULL;
  $current = $item?->get($source_field)->entity;
  $uri = $current ? $current->getFileUri() : '';
  $same_file = $uri !== '' && is_file($uri) && hash_file('sha1', $uri) === hash_file('sha1', $from);
  if ($same_file && (string) $item->get($source_field)->alt === $alt) {
    $stats['unchanged']++;
    return $media_ids[$key] = (int) $item->id();
  }
  $stats[$same_file ? 'given new alt text' : ($item ? 'replaced' : 'imported')]++;
  if (!$apply) {
    return $media_ids[$key] = $item ? (int) $item->id() : 0;
  }
  if ($same_file) {
    $value = ['alt' => $alt] + $item->get($source_field)->first()->getValue();
  }
  else {
    $file = File::create(['uri' => $fs->copy($from, "{$destination}/{$key}.jpg", FileExists::Rename), 'status' => 1]);
    $file->save();
    [$width, $height] = getimagesize($from);
    $value = ['target_id' => $file->id(), 'alt' => $alt, 'width' => $width, 'height' => $height];
  }
  $item ??= Media::create(['bundle' => $media_type->id(), 'name' => $name, 'status' => 1]);
  $item->set($source_field, $value);
  $item->save();
  return $media_ids[$key] = (int) $item->id();
};

// Galleries. -----------------------------------------------------------------

$html = static fn (string $markup) => ['value' => trim($markup), 'format' => $format];
$ref = static fn (int $id) => $id ? ['target_id' => $id] : NULL;
// Paragraphs are only created when writing; a dry run counts.
$make = static fn (array $values): ?Paragraph => $apply ? Paragraph::create(array_filter($values, static fn ($v) => $v !== NULL && $v !== '')) : NULL;
$text = static fn (string $body): ?Paragraph => $make([
  'type' => 'guide_text',
  'field_block_body' => $html($body),
  'field_text_style' => 'default',
]);

$video_link = '<p><a href="' . $video_url . '">Highland Road from a moving car, East Polk Street to the LSU North Gates, 2 minutes 7 seconds, no sound</a></p>';

$sections = [];
foreach ($data['pages'] as $page) {
  $blocks = [$text($page['intro'])];
  $pictures = 0;
  foreach ($page['entries'] as $entry) {
    $parts = [$text(str_replace('[video]', $video_link, $entry['text']))];
    $figures = [];
    foreach ($entry['pictures'] as $i => $picture) {
      $pictures++;
      $figures[] = $make([
        'type' => 'exhibit_figure',
        'field_figure_image' => $ref($media($picture['image'])),
        'field_figure_caption' => $html($picture['caption']),
        'field_figure_layout' => $entry['pair'] ? 'center' : 'side_start',
        'field_figure_align' => $entry['pair'] && $i === 0 ? '1 0 0 0' : NULL,
      ]);
    }
    if ($entry['pair']) {
      $parts[] = $make(['type' => 'exhibit_gallery', 'field_gallery_items' => $figures]);
    }
    else {
      $parts = array_merge($parts, $figures);
    }
    $blocks[] = $make([
      'type' => 'exhibit_entry',
      'field_block_title' => $entry['title'],
      'field_section_anchor' => $entry['anchor'],
      'field_entry_summary' => $entry['summary'],
      'field_guide_blocks' => $parts,
    ]);
  }
  $sections[] = $make([
    'type' => 'exhibit_page',
    'field_section_title' => $page['title'],
    'field_section_anchor' => $page['anchor'],
    // Without a lead the wall opens on its first pair, with the slider.
    'field_exhibit_lead' => $page['lead'] ? $ref($media($page['lead'])) : NULL,
    'field_exhibit_lead_caption' => $page['lead'] ? $html($page['lead_caption']) : NULL,
    'field_exhibit_display' => 'wall',
    'field_guide_blocks' => $blocks,
  ]);
  echo ($apply ? 'Built' : 'Would build') . ' gallery: ' . $page['title'] . ' (' . count($page['entries']) . " entries, {$pictures} pictures)" . PHP_EOL;
}

// The page. ------------------------------------------------------------------

$label = $data['cover_label'];
$values = [
  'field_scroll_section' => $sections,
  'field_modular_type' => 'exhibition',
  'field_exhibit_subtitle' => $data['subtitle'],
  'field_exhibit_credit' => $html($data['credit']),
  'field_exhibit_cover' => $ref($media($data['cover'])),
  'field_exhibit_year' => $data['year'],
  // A small picture (680 px tall): shown whole over a blur of itself.
  'field_exhibit_cover_framed' => 1,
  'field_exhibit_cover_maker' => $label['maker'],
  'field_exhibit_cover_title' => $label['title'],
  'field_exhibit_cover_date' => $label['date'],
  'field_exhibit_cover_medium' => $label['medium'],
];
$node_fields = \Drupal::service('entity_field.manager')->getFieldDefinitions('node', 'modular_page');
foreach (array_keys($values) as $name) {
  if (!isset($node_fields[$name])) {
    $notes[] = "{$name} is not on Modular page: left out.";
    unset($values[$name]);
  }
}
echo 'Pictures' . ($apply ? '' : ' (would be)') . ': ' . implode(', ', array_map(static fn ($count, $what) => "{$count} {$what}", $stats, array_keys($stats))) . '.' . PHP_EOL;

$log = 'Exhibition: Old South Baton Rouge, student work from ARCH 5000 (palefire_exhibit_arch_5000.php).';
if ($node) {
  // The credit stays as editors left it.
  unset($values['field_exhibit_credit']);
  echo "node/{$nid} (" . ($node->isPublished() ? 'published' : 'unpublished') . '): its ' . $node->get('field_scroll_section')->count() . ' galleries ' . ($apply ? 'are' : 'would be') . ' replaced by ' . count($sections) . '. Text changed in Drupal inside a gallery is not kept.' . PHP_EOL;
  if ($apply) {
    foreach ($values as $name => $value) {
      $node->set($name, $value);
    }
    $node->setNewRevision(TRUE);
    $node->setRevisionCreationTime(\Drupal::time()->getRequestTime());
    $node->setRevisionLogMessage($log . ' Updated in place.');
    $node->save();
  }
}
elseif ($apply) {
  $node = Node::create([
    'type' => 'modular_page',
    'title' => $title,
    'status' => 0,
    'path' => ['alias' => $path],
  ] + $values);
  $node->setRevisionLogMessage($log);
  $node->save();
}
else {
  echo "An unpublished page titled “{$title}” would be created at {$path}." . PHP_EOL;
}

foreach (array_unique($notes) as $line) {
  echo 'Note: ' . $line . PHP_EOL;
}
echo $apply
  ? ($nid ? 'Updated' : 'Created, unpublished:') . ' node/' . $node->id() . ' (' . $node->toUrl('canonical', ['absolute' => TRUE])->toString() . '). Run: drush cr' . PHP_EOL
  : 'Dry run: nothing was changed. Add apply=1 to write.' . PHP_EOL;

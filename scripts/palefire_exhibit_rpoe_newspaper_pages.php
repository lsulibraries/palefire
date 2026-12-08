<?php

/**
 * @file
 * Integrating LSU (RPOE): newspaper crops become their whole front pages.
 *
 * Four figures were cut from Morning Advocate front pages (July 24, 1963,
 * April 5, 1968, January 11 and November 17, 1972) and Maxine Crump’s
 * portrait from the 1965 Gumbo, LSU’s yearbook. Each now shows the whole
 * page with a focus box on the clipped story or portrait
 * (field_figure_focus): the wall’s tile shows only the box, and in the
 * object view the rest of the page is faded until it is zoomed. The Daily
 * Reveille’s front page for November 17, 1972 (Louisiana Digital Library)
 * joins the Advocate’s in “SU Students Killed.”
 *
 * The Gumbo and Reveille pages are in data/gumbo/ and data/newspapers/.
 * The Advocate pages wait for the paper’s permission, and change only with
 * advocate=1 (docs/rpoe-advocate-pages.md). They are licensed, so they are
 * not in this public repository: copy them to the server first and pass
 * their folder as src (default: the home folder). Run
 * palefire_exhibit_setup.php first (it adds field_figure_focus), then:
 *
 *   drush php:script themes/custom/palefire/scripts/palefire_exhibit_rpoe_newspaper_pages.php
 *   drush php:script themes/custom/palefire/scripts/palefire_exhibit_rpoe_newspaper_pages.php -- apply=1
 *   drush cr
 *
 * Once permission is in, with the Advocate pages in the home folder:
 *
 *   drush php:script themes/custom/palefire/scripts/palefire_exhibit_rpoe_newspaper_pages.php -- advocate=1 src=$HOME apply=1
 *
 * A dry run unless apply=1: it lists what it would change and saves
 * nothing. Each page is imported once as an Image media item ("Integrating
 * LSU: advocate-1963-07-24-page-1"), reused on a re-run, so the copies in
 * src can be deleted afterward. The old crops stay as media items. A caption
 * an editor has changed is kept, and listed. Saves the page as a new
 * revision; restore the previous one to undo. Safe to re-run.
 */

declare(strict_types=1);

use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Entity\FieldableEntityInterface;
use Drupal\field\Entity\FieldConfig;
use Drupal\file\Entity\File;
use Drupal\media\Entity\Media;
use Drupal\node\Entity\Node;
use Drupal\paragraphs\Entity\Paragraph;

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
$src = rtrim((string) ($args['src'] ?? getenv('HOME') ?: ''), '/');

$advocate = fn (string $date) => "<em>Morning Advocate</em> front page, $date.";

// The crop each figure shows now (its media item's name), the caption it
// was built with, and what replaces them. Focus: the story's left, top,
// width and height in percent of the page. dir: data/<dir>/ in this
// repository, or src for the licensed pages.
$pages = [
  'maxine' => [
    'file' => 'gumbo-1965-page-418.jpg',
    'dir' => 'gumbo',
    'focus' => '17.4 88.3 8.3 8.2',
    'was' => 'Maxine Crump.',
    'caption' => '<p>Maxine Crump, from the 1965 <a href="https://repository.lsu.edu/gumbo/64/"><em>Gumbo</em></a>, LSU’s yearbook, page 418: the second portrait in the last row of the Junior Division.</p>',
    'alt' => 'Page 418 of the 1965 Gumbo yearbook, “Junior Division of 1965”: nine rows of student portraits beside their names; Maxine M. Crump of Maringouin is second in the last row.',
  ],
  'poolgroup' => [
    'file' => 'advocate-1963-07-24-page-1.jpg',
    'dir' => 'src',
    'focus' => '60.5 41.5 12 19',
    'was' => 'Newspaper report, July 24, 1963.',
    'caption' => '<p>' . $advocate('July 24, 1963') . ' “Negro Group Tries to Mix Pool in Park,” by Jim Crain.</p>',
    'alt' => 'Front page of the Morning Advocate, July 24, 1963, with the story “Negro Group Tries to Mix Pool in Park,” by Jim Crain, in a middle column.',
  ],
  'mlkdeath' => [
    'file' => 'advocate-1968-04-05-page-1.jpg',
    'dir' => 'src',
    'focus' => '1 2 97 38',
    'was' => 'Morning Advocate front page, April 5, 1968.',
    'caption' => '<p>' . $advocate('April 5, 1968') . '</p>',
    'alt' => 'Front page of the Morning Advocate, April 5, 1968, headlined “King Shot to Death in Memphis,” with a portrait of Martin Luther King, Jr., and the stories “Curfew Reimposed; Guard Sent Back” and “Louisiana Negroes React.”',
  ],
  '4dead' => [
    'file' => 'advocate-1972-01-11-page-1.jpg',
    'dir' => 'src',
    'focus' => '2 1 96 42',
    'was' => 'Morning Advocate front page, January 11, 1972.',
    'caption' => '<p>' . $advocate('January 11, 1972') . '</p>',
    'alt' => 'Front page of the Morning Advocate, January 11, 1972, headlined “Violence Leaves 4 Dead Here,” with a photograph of officers at the scene and the story “Four Are Killed, 31 Injured in BR.”',
  ],
  '2dead' => [
    'file' => 'advocate-1972-11-17-page-1.jpg',
    'dir' => 'src',
    'focus' => '2 2 96 36',
    'was' => 'Morning Advocate front page, November 17, 1972.',
    'caption' => '<p>' . $advocate('November 17, 1972') . '</p>',
    'alt' => 'Front page of the Morning Advocate, November 17, 1972, headlined “Clash Leaves 2 Dead; SU Campus Shut Down,” with a photograph of the aftermath at Southern University and the story “State of Emergency Set; Southern Ordered Closed.”',
  ],
];

// The Advocate pages wait for the paper's permission (docs/rpoe-advocate-pages.md):
// without advocate=1 only the Gumbo and Reveille pages change.
$with_advocate = ($args['advocate'] ?? '') === '1';
// The figure the new one follows, as a crop or as its whole page.
$after_names = ['Integrating LSU: 2dead', 'Integrating LSU: ' . pathinfo($pages['2dead']['file'], PATHINFO_FILENAME)];
if (!$with_advocate) {
  $pages = array_filter($pages, fn (array $page) => $page['dir'] !== 'src');
  $say('Advocate pages left as crops (add advocate=1 once permission is in: docs/rpoe-advocate-pages.md).');
}

// A new figure, placed after the figure that shows $after's page.
$added = [
  'after' => '2dead',
  'file' => 'reveille-1972-11-17-page-1.jpg',
  'dir' => 'newspapers',
  'focus' => '1 12.5 98 36.5',
  'caption' => '<p><em>The Daily Reveille</em> front page, November 17, 1972, from the <a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-reveille:20323">Louisiana Digital Library</a>.</p>',
  'alt' => 'Front page of The Daily Reveille, November 17, 1972, headlined “Shootings spark student protests,” with the stories “Two killed at Southern” and “Flag at half-mast mourning 2 dead” and a photograph of policemen guarding the flagpole on the Parade Ground.',
];

$path = function (array $page) use ($src): string {
  return $page['dir'] === 'src' ? "$src/{$page['file']}" : __DIR__ . "/data/{$page['dir']}/{$page['file']}";
};
$missing = [];
foreach (array_merge(array_values($pages), [$added]) as $page) {
  if (!is_file($path($page))) {
    $missing[] = $path($page);
  }
}
if ($missing) {
  $hint = 'Missing ' . implode(', ', $missing) . ': git pull, and copy the Advocate pages to the folder given as src=.';
  if ($apply) {
    throw new \RuntimeException($hint);
  }
  $say($hint);
}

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

$name_of = fn (array $page) => 'Integrating LSU: ' . pathinfo($page['file'], PATHINFO_FILENAME);

// One media item per page, reused when it exists. On a dry run, 0 stands
// for one still to import.
$media_id = function (array $page) use ($apply, $say, $media_type, $source_field, $path, $name_of): int {
  $name = $name_of($page);
  $existing = \Drupal::entityQuery('media')->accessCheck(FALSE)
    ->condition('bundle', $media_type->id())->condition('name', $name)->range(0, 1)->execute();
  if ($existing) {
    return (int) reset($existing);
  }
  $say("Import $name");
  if (!$apply) {
    return 0;
  }
  /** @var \Drupal\Core\File\FileSystemInterface $fs */
  $fs = \Drupal::service('file_system');
  $destination = 'public://exhibitions/integrating-lsu';
  $fs->prepareDirectory($destination, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);
  $uri = $fs->copy($path($page), "$destination/" . $page['file'], FileExists::Rename);
  $file = File::create(['uri' => $uri, 'status' => 1]);
  $file->save();
  [$width, $height] = getimagesize($path($page)) ?: [NULL, NULL];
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
$after_parent = NULL;
$after_parents = [];
$added_found = FALSE;
$mark = function (array $paragraphs): void {
  foreach ($paragraphs as $paragraph) {
    $paragraph->setNeedsSave(TRUE);
  }
};

// Every figure in the galleries' entries, with its parents: they are marked
// for saving with it, so the page's new revision carries the change.
$walk = function (FieldableEntityInterface $entity, array $parents) use (&$walk, &$changed, &$found, &$after_parent, &$after_parents, &$added_found, $pages, $added, $after_names, $media_id, $name_of, $plain, $say, $has_focus, $mark): void {
  if ($entity->bundle() === 'exhibit_figure' && !$entity->get('field_figure_image')->isEmpty()) {
    $current = $entity->get('field_figure_image')->entity;
    $name = $current ? (string) $current->label() : '';
    if ($name === $name_of($added)) {
      $added_found = TRUE;
    }
    if (!$after_parent && in_array($name, $after_names, TRUE)) {
      $after_parent = $parents[0] ?? NULL;
      $after_parents = $parents;
    }
    foreach ($pages as $key => $page) {
      $new_name = $name_of($page);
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
      if ($plain($caption) === $page['was'] && $plain($caption) !== $plain($page['caption'])) {
        $edits['field_figure_caption'] = ['value' => $page['caption'], 'format' => $entity->get('field_figure_caption')->format];
        $say("$key: caption \"" . $plain($page['caption']) . '"');
      }
      elseif ($plain($caption) !== $plain($page['caption'])) {
        $say("$key: kept the caption an editor changed (\"" . $plain($caption) . '"); the new caption would be: ' . $plain($page['caption']));
      }
      if ($edits) {
        foreach ($edits as $field => $value) {
          $entity->set($field, $value);
        }
        $mark(array_merge([$entity], $parents));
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

// The Reveille page, after the Advocate's in the same entry.
if (!$added_found) {
  if (!$after_parent || !$after_parent->hasField('field_guide_blocks')) {
    $say('Not added: ' . $added['file'] . ' (no entry holds the ' . $added['after'] . ' figure).');
  }
  else {
    $say('Add ' . $added['file'] . ' after ' . $added['after'] . ' in "' . $after_parent->get('field_block_title')->value . '"');
    if ($apply) {
      $template = NULL;
      $items = [];
      foreach ($after_parent->get('field_guide_blocks')->referencedEntities() as $child) {
        $items[] = $child;
        $child_media = ($child->bundle() === 'exhibit_figure' && !$child->get('field_figure_image')->isEmpty()) ? $child->get('field_figure_image')->entity : NULL;
        $child_name = $child_media ? (string) $child_media->label() : '';
        if (!$template && in_array($child_name, $after_names, TRUE)) {
          $template = $child;
          $values = [
            'type' => 'exhibit_figure',
            'field_figure_image' => ['target_id' => $media_id($added)],
            'field_figure_caption' => ['value' => $added['caption'], 'format' => $child->get('field_figure_caption')->format],
            'field_figure_layout' => $child->get('field_figure_layout')->value,
          ];
          if ($has_focus) {
            $values['field_figure_focus'] = $added['focus'];
          }
          $items[] = Paragraph::create($values);
        }
      }
      $after_parent->set('field_guide_blocks', $items);
      $mark($after_parents);
    }
    $changed++;
  }
}

if (!$changed) {
  $say('Nothing to change.');
  return;
}
if (!$apply) {
  $say("Nothing saved: $changed change(s). Run again with apply=1.");
  return;
}
$node->setNewRevision(TRUE);
$node->setRevisionLogMessage('Integrating LSU: newspaper crops and Maxine Crump’s portrait as their whole pages, and the Daily Reveille’s November 17, 1972 front page (palefire_exhibit_rpoe_newspaper_pages.php). Restore the previous revision to undo.');
$node->save();
$say("Saved $changed change(s). Run: drush cr");

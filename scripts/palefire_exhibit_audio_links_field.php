<?php

/**
 * @file
 * Exhibition clips: adds “Where to hear the whole interview”
 * (field_audio_links) to the exhibit_audio paragraph type, the links that
 * end a clip’s credit line (templates/paragraphs/paragraph--exhibit-audio
 * .html.twig): its Louisiana Digital Library record, its catalog record.
 *
 *   drush php:script themes/custom/palefire/scripts/palefire_exhibit_audio_links_field.php
 *   drush php:script themes/custom/palefire/scripts/palefire_exhibit_audio_links_field.php -- apply=1
 *   drush cr
 *
 * A dry run unless apply=1: it says what it would do and saves nothing.
 *
 * A Link field, up to three, each with its link text required, internal or
 * external, on the edit form right after “Speaker and date”. Never on
 * Manage display: the theme prints it. A field that already exists is
 * left as it is. scripts/palefire_exhibit_access_links.php fills it.
 *
 * Safe to re-run. Undo: delete the field in the paragraph type’s Manage
 * fields.
 */

declare(strict_types=1);

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\paragraphs\Entity\ParagraphsType;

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

$bundle = 'exhibit_audio';
$name = 'field_audio_links';
$after = 'field_audio_credit';

if (!ParagraphsType::load($bundle)) {
  throw new \RuntimeException("Paragraph type '{$bundle}' not found.");
}
if (!\Drupal::moduleHandler()->moduleExists('link')) {
  throw new \RuntimeException('The Link module is not enabled.');
}

$storage = FieldStorageConfig::loadByName('paragraph', $name);
if ($storage && $storage->getType() !== 'link') {
  throw new \RuntimeException("paragraph.{$name} already exists as '{$storage->getType()}', not 'link'.");
}
if ($storage) {
  $say("Storage paragraph.{$name} exists.");
}
else {
  $say("Creates storage paragraph.{$name} (Link, up to 3).");
  if ($apply) {
    FieldStorageConfig::create([
      'field_name' => $name,
      'entity_type' => 'paragraph',
      'type' => 'link',
      'cardinality' => 3,
    ])->save();
  }
}

if (FieldConfig::loadByName('paragraph', $bundle, $name)) {
  $say("Field paragraph.{$bundle}.{$name} exists, left as it is.");
}
else {
  $say("Creates field paragraph.{$bundle}.{$name}, “Where to hear the whole interview”.");
  if ($apply) {
    FieldConfig::create([
      'field_name' => $name,
      'entity_type' => 'paragraph',
      'bundle' => $bundle,
      'label' => 'Where to hear the whole interview (optional)',
      'description' => 'Shown at the end of the speaker and date line. Link text: Louisiana Digital Library, Catalog record or Finding aid.',
      'required' => FALSE,
      // 17: internal and external links; 2: link text required.
      'settings' => ['link_type' => 17, 'title' => 2],
    ])->save();
  }
}

/** @var \Drupal\Core\Entity\EntityDisplayRepositoryInterface $displays */
$displays = \Drupal::service('entity_display.repository');
$form = $displays->getFormDisplay('paragraph', $bundle, 'default');
if ($form->getComponent($name)) {
  $say('Already on the edit form.');
}
else {
  $credit = $form->getComponent($after);
  $weight = (int) ($credit['weight'] ?? 0);
  $say("Puts it on the edit form after “Speaker and date” (weight {$weight}, the fields after it moved down one).");
  if ($apply) {
    foreach ($form->getComponents() as $field => $component) {
      if ($field !== $after && (int) ($component['weight'] ?? 0) > $weight) {
        $component['weight'] = (int) $component['weight'] + 1;
        $form->setComponent($field, $component);
      }
    }
    $form->setComponent($name, [
      'type' => 'link_default',
      'weight' => $weight + 1,
      'settings' => ['placeholder_url' => '', 'placeholder_title' => 'Louisiana Digital Library'],
    ]);
    // In the same field group as the credit, where it has one.
    foreach ($form->getThirdPartySettings('field_group') as $group => $settings) {
      $children = $settings['children'] ?? [];
      $at = array_search($after, $children, TRUE);
      if ($at !== FALSE && !in_array($name, $children, TRUE)) {
        array_splice($children, $at + 1, 0, [$name]);
        $settings['children'] = $children;
        $form->setThirdPartySetting('field_group', $group, $settings);
      }
    }
    $form->save();
  }
}

// Never printed by Drupal: the theme prints it in the credit line.
foreach (array_keys($displays->getViewModeOptionsByBundle('paragraph', $bundle)) as $mode) {
  $view = $displays->getViewDisplay('paragraph', $bundle, $mode);
  if ($view->getComponent($name)) {
    $say("Hides it on the {$mode} display.");
    if ($apply) {
      $view->removeComponent($name)->save();
    }
  }
}

$say('Done.');

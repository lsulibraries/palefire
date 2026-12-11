<?php

/**
 * @file
 * Creates the Collection photo content type: the photos in the Yours to
 * Explore gallery on /v2/special, kept by editors instead of in the theme's
 * data/special-ledger.json. Idempotent: safe to re-run, which also brings
 * the labels and help text up to date.
 *
 *   drush php:script themes/custom/palefire/scripts/palefire_collection_photos_setup.php
 *   drush php:script themes/custom/palefire/scripts/palefire_collection_photos_setup.php -- apply=1
 *   drush cr
 *
 * Without apply=1 it only lists what it would create. Nothing is deleted.
 *
 * Content type "Collection photo" (collection_photo), one node per photo:
 *   Title               field: the photo's title in the viewer
 *   field_cp_drawer     list_string: llmvc, books, ua or oh
 *   field_cp_image      Image media item
 *   field_cp_caption    plain text, one or two sentences
 *   field_cp_source     the collection or record it comes from
 *   field_cp_call       call number, Mss. number or record group
 *   field_cp_record     catalog record number: the viewer's Catalog record button
 *   field_cp_links      up to three links, on /v2 or https
 *   field_cp_focus      crop center, e.g. "50% 25%"
 *   field_cp_weight     Order (lower first)
 *   field_cp_evidence   staff only: where the catalog evidence was found
 *   field_cp_rights     staff only: rights to check
 *   Published           unpublish to hide a photo without deleting it
 *
 * The cabinet (_palefire_cabinet() in palefire.theme) uses a drawer's
 * published Collection photos in place of the photos in the data file; a
 * drawer with none keeps the file's. palefire_collection_photos_import.php
 * fills the nodes from the file and from a new batch.
 *
 * Roles that can edit any Modular page get create/edit/delete on Collection
 * photos; change that on /admin/people/permissions.
 */

use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\Core\Field\Entity\BaseFieldOverride;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\node\Entity\NodeType;
use Drupal\user\Entity\Role;

if (PHP_SAPI !== 'cli') {
  return;
}
$apply = in_array('apply=1', $extra ?? [], TRUE);

foreach (['node', 'media', 'options', 'text', 'link', 'field'] as $module) {
  if (!\Drupal::moduleHandler()->moduleExists($module)) {
    echo "The $module module is not enabled; enable it first.\n";
    return;
  }
}

// The Image media type the photos point to.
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

$drawers = [
  'llmvc' => 'Louisiana and Lower Mississippi Valley Collections',
  'books' => 'Book Collections',
  'ua' => 'University Archives',
  'oh' => 'T. Harry Williams Center for Oral History',
];

// Fields: name => [label, field type, storage settings, cardinality, help
// text, field settings, widget].
$fields = [
  'field_cp_drawer' => ['Drawer', 'list_string', ['allowed_values' => $drawers], 1,
    'Which drawer of Yours to Explore on /v2/special shows this photo. Pick the collection the item itself belongs to, not the exhibition it was shown in.',
    ['required' => TRUE], ['type' => 'options_select', 'weight' => 0]],
  'field_cp_image' => ['Photo', 'entity_reference', ['target_type' => 'media'], 1,
    'Choose an Image from the media library, or upload one. Upload a JPEG about 3,840 px on its long side and never under 1,600 px; the site makes the smaller sizes itself. Give the media item alt text that says what the photo shows. Crop black scanner borders first.',
    [
      'required' => TRUE,
      'settings' => ['handler' => 'default:media', 'handler_settings' => ['target_bundles' => [$media_type->id() => $media_type->id()]]],
    ], ['type' => \Drupal::moduleHandler()->moduleExists('media_library') ? 'media_library_widget' : 'entity_reference_autocomplete', 'weight' => 2]],
  'field_cp_caption' => ['Caption', 'string_long', [], 1,
    'One or two sentences under the photo in the viewer: what it shows, and the exhibition it was in, e.g. "From Woven Louisiana History, 2024." Plain text, no formatting.',
    [], ['type' => 'string_textarea', 'weight' => 3, 'settings' => ['rows' => 3]]],
  'field_cp_source' => ['Source', 'string', ['max_length' => 255], 1,
    'The collection or record the photo comes from, as plain text, e.g. "Gladys Clark Papers, Louisiana and Lower Mississippi Valley Collections". It shows under the caption.',
    [], ['type' => 'string_textfield', 'weight' => 4, 'settings' => ['size' => 70]]],
  'field_cp_call' => ['Call number', 'string', ['max_length' => 128], 1,
    'The call number, Mss. number or record group, copied from the catalog or finding aid, e.g. "Mss. 4953", "QL616 .R46 1719 VAULT" or "RG A5000". Every photo should have one; the Staff notes below say where you found it.',
    [], ['type' => 'string_textfield', 'weight' => 5, 'settings' => ['size' => 40]]],
  'field_cp_record' => ['Catalog record number', 'string', ['max_length' => 16], 1,
    'The number of the photo’s record in the LSU catalog (the digits after SD_LSU: in the record’s address, or shown on the row in Combined Search). With it, the viewer shows a Catalog record button that opens Combined Search on this record. Leave empty when the item has no catalog record: no button is shown.',
    [], ['type' => 'string_textfield', 'weight' => 5.5, 'settings' => ['size' => 16]]],
  'field_cp_links' => ['Links', 'link', [], 3,
    'Up to three links shown with the photo, each with link text, e.g. "Search the collections". Use a page on this site (start with /, such as /v2/search?mode=special&q=Gladys%20Clark%20Papers) or an https address. Keep links on /v2: do not link to the Louisiana Digital Library, the Scholarly Repository or a PDF.',
    ['settings' => ['link_type' => 17, 'title' => 2]], ['type' => 'link_default', 'weight' => 6]],
  'field_cp_focus' => ['Crop center', 'string', ['max_length' => 12], 1,
    'Where the photo is centered when the gallery crops it to fit: two percentages, across then down, e.g. "50% 25%" keeps the upper middle. Leave empty for the middle (50% 50%). Anything else is ignored.',
    [], ['type' => 'string_textfield', 'weight' => 7, 'settings' => ['size' => 12]]],
  'field_cp_weight' => ['Order', 'integer', [], 1,
    'Lower numbers come first within the drawer; photos with the same number go by title. Leave 0 to keep them alphabetical.',
    ['default_value' => [['value' => 0]]], ['type' => 'number', 'weight' => 8]],
  'field_cp_evidence' => ['Catalog evidence (staff only)', 'string_long', [], 1,
    'Never shown on the site. Where you found the call number or record (finding aid, exhibition label, catalog), and the Louisiana Digital Library link if there is one, so a colleague can check it.',
    [], ['type' => 'string_textarea', 'weight' => 9, 'settings' => ['rows' => 3]]],
  'field_cp_rights' => ['Rights note (staff only)', 'string_long', [], 1,
    'Never shown on the site. Anything to settle before the photo goes up: copyright, donor permission, a sensitive subject. Leave empty when there is nothing to check.',
    [], ['type' => 'string_textarea', 'weight' => 10, 'settings' => ['rows' => 2]]],
];

$title_help = 'The photo’s title in the viewer, in the label’s own words and with its date, e.g. "Gladys Clark with handwoven towels, about 1980".';
$type_help = 'One photo in the Yours to Explore gallery on /v2/special. A published photo shows in its drawer, by Order and then title; unpublish it to hide it without deleting it. A drawer with no published photos shows the ones in the theme’s data file. Photos are not pages: nobody visits one by itself.';

if (!$apply) {
  echo (NodeType::load('collection_photo') ? 'Exists' : 'Would create') . " content type collection_photo\n";
  foreach ($fields as $name => $def) {
    echo (FieldConfig::loadByName('node', 'collection_photo', $name) ? 'Exists' : 'Would add') . " $name ({$def[0]})\n";
  }
  echo "Would grant create, edit and delete on Collection photos to the roles that can edit any Modular page.\n";
  echo "Dry run only. Run again with -- apply=1 to make the changes.\n";
  return;
}

// Content type ----------------------------------------------------------------
$type = NodeType::load('collection_photo');
if (!$type) {
  NodeType::create([
    'type' => 'collection_photo',
    'name' => 'Collection photo',
    'description' => $type_help,
    'new_revision' => TRUE,
    'display_submitted' => FALSE,
    'preview_mode' => 0,
  ])->save();
  echo "Created content type collection_photo\n";
}
else {
  $type->set('name', 'Collection photo')->set('description', $type_help)->set('display_submitted', FALSE)->save();
}

// Photos are not pages: no menu entry for them.
if (\Drupal::moduleHandler()->moduleExists('menu_ui')) {
  $type = NodeType::load('collection_photo');
  $type->setThirdPartySetting('menu_ui', 'available_menus', [])->setThirdPartySetting('menu_ui', 'parent', '')->save();
}

// The title's label and help text, for this type only.
$definitions = \Drupal::service('entity_field.manager')->getBaseFieldDefinitions('node');
$override = BaseFieldOverride::loadByName('node', 'collection_photo', 'title')
  ?: BaseFieldOverride::createFromBaseFieldDefinition($definitions['title'], 'collection_photo');
$override->setLabel('Title')->setDescription($title_help)->save();

// Fields -------------------------------------------------------------------------
foreach ($fields as $name => [$label, $field_type, $storage_settings, $cardinality, $help, $values, $widget]) {
  if (!FieldStorageConfig::loadByName('node', $name)) {
    FieldStorageConfig::create([
      'field_name' => $name,
      'entity_type' => 'node',
      'type' => $field_type,
      'settings' => $storage_settings,
      'cardinality' => $cardinality,
    ])->save();
    echo "Created storage $name\n";
  }
  elseif ($field_type === 'list_string') {
    $storage = FieldStorageConfig::loadByName('node', $name);
    if ($storage->getSetting('allowed_values') != $storage_settings['allowed_values']) {
      $storage->setSetting('allowed_values', $storage_settings['allowed_values'])->save();
      echo "Updated the options of $name\n";
    }
  }
  $config = FieldConfig::loadByName('node', 'collection_photo', $name);
  if (!$config) {
    FieldConfig::create([
      'field_name' => $name,
      'entity_type' => 'node',
      'bundle' => 'collection_photo',
      'label' => $label,
      'description' => $help,
    ] + $values)->save();
    echo "Added $name\n";
  }
  else {
    $config->setLabel($label)->setDescription($help)->save();
    echo "Updated the label and help of $name\n";
  }
}

// Form: the order an editor meets them in, and no promote, sticky, path. ----------
$form = EntityFormDisplay::load('node.collection_photo.default') ?: EntityFormDisplay::create([
  'targetEntityType' => 'node',
  'bundle' => 'collection_photo',
  'mode' => 'default',
  'status' => TRUE,
]);
foreach (array_keys($form->getComponents()) as $existing) {
  $form->removeComponent($existing);
}
$form->setComponent('title', ['type' => 'string_textfield', 'weight' => 1, 'settings' => ['size' => 70]]);
foreach ($fields as $name => $def) {
  $form->setComponent($name, $def[6] + ['settings' => [], 'third_party_settings' => []]);
}
$form->setComponent('status', ['type' => 'boolean_checkbox', 'weight' => 20, 'settings' => ['display_label' => TRUE]]);
$form->save();
echo "Saved the form\n";

// Permissions: whoever edits Modular pages. --------------------------------------
foreach (Role::loadMultiple() as $role) {
  if ($role->isAdmin() || !$role->hasPermission('edit any modular_page content')) {
    continue;
  }
  foreach (['create collection_photo content', 'edit any collection_photo content', 'delete any collection_photo content'] as $permission) {
    $role->grantPermission($permission);
  }
  $role->save();
  echo 'Granted Collection photo permissions to ' . $role->label() . "\n";
}

echo "Done. Run drush cr.\n";

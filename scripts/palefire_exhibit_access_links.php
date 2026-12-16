<?php

/**
 * @file
 * Exhibitions: each figure’s links to where its item can be found.
 *
 *   drush php:script themes/custom/palefire/scripts/palefire_exhibit_access_links.php
 *   drush php:script themes/custom/palefire/scripts/palefire_exhibit_access_links.php -- apply=1
 *   drush php:script themes/custom/palefire/scripts/palefire_exhibit_access_links.php -- only=sugar
 *   drush cr
 *
 * A dry run unless apply=1: it says what it would change and saves
 * nothing. only=<slug> limits it to one file.
 *
 * Reads scripts/data/exhibit-access-links/<slug>.json, one per exhibition
 * (docs/exhibition-links/_conventions.md). For each figure listed it finds
 * the exhibit_figure paragraph on that exhibition whose caption begins
 * with the item’s description, then ends the caption’s credit line (after
 * its line break) with the links given: the Louisiana Digital Library
 * record, the catalog record, the finding aid. Links already ending the
 * credit are replaced; links inside the text stay. With “credit” it also
 * rewrites the credit line itself (a call number put in square brackets,
 * or a credit line added where the caption had none). With “lead” too,
 * the whole caption becomes the description, a line break and the credit:
 * for a caption whose credit was run into its description.
 *
 * On the page those links show only in the picture viewer’s View row
 * (_palefire_caption_viewer_links() in palefire.theme).
 *
 * Image groups (“groups” in the file): found by the group’s caption
 * (“group”), or by a picture in it (“image”), and changed as a figure’s
 * caption is. The viewer shows a group’s caption, with its links, for each
 * picture in it without a caption of its own.
 *
 * Clips (“clips” in the file): each exhibit_audio paragraph whose credit
 * reads as given gets the links in “Where to hear the whole interview”
 * (field_audio_links), shown at the end of its credit line. Every clip
 * with that credit takes them, being the same interview. Run
 * scripts/palefire_exhibit_audio_links_field.php first.
 *
 * Safe to re-run: a caption that already reads as it should is left
 * alone. A figure it can’t find, or finds more than once, is listed and
 * skipped, so a retitled caption is never mislinked. Paragraphs are saved
 * in place, without a new revision.
 *
 * A caption that was empty has no text format; saved without one, its HTML
 * shows as typed and its link breaks. Captions take the WYSIWYG format
 * when they have none. “formats=1” only repairs captions already saved
 * that way (HTML with no format, or Plain text), on every exhibition in the
 * data folder, and changes no words or links:
 *
 *   drush php:script themes/custom/palefire/scripts/palefire_exhibit_access_links.php -- formats=1
 *   drush php:script themes/custom/palefire/scripts/palefire_exhibit_access_links.php -- formats=1 apply=1
 *
 * Undo: edit the figure’s caption on the exhibition’s edit form.
 */

declare(strict_types=1);

use Drupal\Component\Utility\Html;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\file\FileInterface;
use Drupal\media\MediaInterface;
use Drupal\paragraphs\ParagraphInterface;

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
$only = $args['only'] ?? '';
$formats_only = ($args['formats'] ?? '') === '1';
$say = fn (string $line) => print(($apply ? '' : '[dry run] ') . $line . PHP_EOL);

$dir = __DIR__ . '/data/exhibit-access-links';
$files = glob($dir . '/*.json') ?: [];
if ($only !== '') {
  $files = array_values(array_filter($files, fn ($f) => basename($f, '.json') === $only));
}
if (!$files) {
  throw new \RuntimeException('No files in ' . $dir . ($only !== '' ? ' for only=' . $only : '') . '.');
}

// The text format for a caption that has none.
$wysiwyg = NULL;
foreach (filter_formats() as $id => $candidate) {
  if ($id === 'wysiwyg' || strcasecmp((string) $candidate->label(), 'WYSIWYG') === 0) {
    $wysiwyg = $id;
    break;
  }
}
if ($wysiwyg === NULL) {
  throw new \RuntimeException('No WYSIWYG text format found.');
}
// HTML that would show as typed: no format, or Plain text.
$unformatted = fn (string $html, ?string $format): bool => in_array((string) $format, ['', 'plain_text'], TRUE) && preg_match('#<[a-z][^>]*>#i', $html) === 1;

// Plain text, for comparing a caption with the item’s description.
$plain = fn (string $html): string => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

// Every exhibit_figure, exhibit_audio and exhibit_gallery (image group)
// under an entity, through its paragraph fields.
$figures = function (ContentEntityInterface $entity) use (&$figures): array {
  $out = [];
  foreach ($entity->getFields() as $field) {
    $def = $field->getFieldDefinition();
    if ($def->getType() !== 'entity_reference_revisions' || $def->getSetting('target_type') !== 'paragraph') {
      continue;
    }
    foreach ($field->referencedEntities() as $p) {
      if ($p instanceof ParagraphInterface) {
        if (in_array($p->bundle(), ['exhibit_figure', 'exhibit_audio', 'exhibit_gallery'], TRUE)) {
          $out[$p->id()] = $p;
        }
        $out += $figures($p);
      }
    }
  }
  return $out;
};

// A caption with its credit line ending in $links (and reading $credit,
// when given). NULL when the caption has no block to end.
$rewrite = function (string $html, array $links, ?string $credit, ?string $lead = NULL): ?string {
  if ($lead !== NULL) {
    // The caption split anew: its description, then its credit line.
    if ($credit === NULL) {
      return NULL;
    }
    $html = '<p>' . $lead . '<br>' . $credit . '</p>';
    $credit = NULL;
  }
  $dom = Html::load($html);
  $body = $dom->getElementsByTagName('body')->item(0);
  $br = $dom->getElementsByTagName('br')->item(0);
  if (!$br) {
    // No credit line yet: add one to the caption’s last block. Without a
    // credit to put there (a short label such as “Proof”), the links stand
    // alone on it.
    $block = $body->lastChild;
    while ($block && $block->nodeType !== XML_ELEMENT_NODE) {
      $block = $block->previousSibling;
    }
    if (!$block) {
      return NULL;
    }
    $br = $dom->createElement('br');
    $block->appendChild($br);
  }
  $block = $br->parentNode;
  if ($credit !== NULL) {
    while ($br->nextSibling) {
      $block->removeChild($br->nextSibling);
    }
    $fragment = Html::load($credit)->getElementsByTagName('body')->item(0);
    foreach (iterator_to_array($fragment->childNodes) as $node) {
      $block->appendChild($dom->importNode($node, TRUE));
    }
  }
  else {
    // The links now ending the credit go, with the stops between them.
    for ($node = $block->lastChild; $node && !$node->isSameNode($br); $node = $block->lastChild) {
      $is_gap = $node->nodeType === XML_COMMENT_NODE || ($node->nodeType === XML_TEXT_NODE && preg_match('/^[\s.,;·|]*$/u', $node->nodeValue));
      $is_link = $node->nodeType === XML_ELEMENT_NODE && strtolower($node->nodeName) === 'a';
      if (!$is_gap && !$is_link) {
        break;
      }
      $block->removeChild($node);
    }
  }
  // The credit’s own end: no trailing spaces, a full stop before links.
  $last = $block->lastChild;
  if ($last && $last->nodeType === XML_TEXT_NODE) {
    $last->nodeValue = rtrim($last->nodeValue);
  }
  $text = trim($block->textContent);
  $has_credit = !($last && $last->isSameNode($br));
  foreach ($links as $i => $link) {
    $sep = $i ? ', ' : ($has_credit ? (preg_match('/[.?!\]]$/u', $text) ? ' ' : '. ') : '');
    $block->appendChild($dom->createTextNode($sep));
    $a = $dom->createElement('a');
    $a->setAttribute('href', $link['url']);
    $a->appendChild($dom->createTextNode($link['text']));
    $block->appendChild($a);
  }
  return Html::serialize($dom);
};

// A figure’s picture file name (through its media item, or the image field
// itself), lowercased, or ''.
$image_name = function (ParagraphInterface $p): string {
  if ($p->get('field_figure_image')->isEmpty()) {
    return '';
  }
  $target = $p->get('field_figure_image')->entity;
  if ($target instanceof MediaInterface) {
    $source = $target->getSource()->getConfiguration()['source_field'] ?? NULL;
    $target = $source && $target->hasField($source) ? $target->get($source)->entity : NULL;
  }
  // The stored file’s own name (cover_0.jpg), as the page’s address has it,
  // not the name it was uploaded under.
  return $target instanceof FileInterface ? mb_strtolower(basename($target->getFileUri())) : '';
};

// The name the audit saw (an image style’s copy, sug1a.jpg.webp) as the
// original’s (sug1a.jpg): a .webp added after another extension goes.
$audit_name = fn (string $name): string => mb_strtolower(preg_replace('/(\.[a-z0-9]{2,4})\.webp$/i', '$1', basename(trim($name))));

// A link field’s URI: a site path as internal:, anything else as given.
$link_uri = fn (string $url): string => str_starts_with($url, '/') ? 'internal:' . $url : $url;

$aliases = \Drupal::service('path_alias.manager');
$nodes = \Drupal::entityTypeManager()->getStorage('node');
$changed = 0;
$same = 0;
$problems = 0;

foreach ($files as $file) {
  $data = json_decode((string) file_get_contents($file), TRUE);
  $slug = basename($file, '.json');
  if (!is_array($data) || empty($data['path']) || !is_array($data['figures'] ?? []) || !is_array($data['clips'] ?? []) || !is_array($data['groups'] ?? [])) {
    $say($slug . ': can’t read the file, skipped.');
    $problems++;
    continue;
  }
  $system = $aliases->getPathByAlias($data['path']);
  $node = preg_match('#^/node/(\d+)$#', $system, $m) ? $nodes->load($m[1]) : NULL;
  if (!$node) {
    $say($slug . ': no page at ' . $data['path'] . ', skipped.');
    $problems++;
    continue;
  }
  $say($slug . ': ' . $node->label() . ' (node ' . $node->id() . ')');

  if ($formats_only) {
    foreach ($figures($node) as $p) {
      if (!$p->hasField('field_figure_caption')) {
        continue;
      }
      $field = $p->get('field_figure_caption');
      if (!$unformatted((string) $field->value, $field->format)) {
        $same++;
        continue;
      }
      $changed++;
      $say('  + ' . mb_strimwidth($plain((string) $field->value), 0, 90, '…'));
      if ($apply) {
        $field->setValue(['value' => $field->value, 'format' => $wysiwyg]);
        $p->setNewRevision(FALSE);
        $p->save();
      }
    }
    continue;
  }

  // Each figure by its description (the caption before its line break).
  $by_item = [];
  $by_credit = [];
  $by_group = [];
  foreach ($figures($node) as $p) {
    if ($p->bundle() === 'exhibit_audio') {
      $by_credit[$plain((string) ($p->get('field_audio_credit')->value ?? ''))][] = $p;
      continue;
    }
    $caption = (string) ($p->get('field_figure_caption')->value ?? '');
    $lead = preg_split('#<br\s*/?>#i', $caption, 2)[0];
    if ($p->bundle() === 'exhibit_gallery') {
      $by_group[$plain($lead)][] = $p;
    }
    else {
      $by_item[$plain($lead)][] = $p;
    }
  }

  // Figures by their own caption; image groups (“groups” in the file) by
  // the group’s caption, whose links the viewer shows for every picture in
  // it without a caption of its own.
  $entries = [];
  foreach ($data['figures'] ?? [] as $entry) {
    $entries[] = [$entry, (string) ($entry['item'] ?? ''), $by_item, ''];
  }
  foreach ($data['groups'] ?? [] as $entry) {
    $entries[] = [$entry, (string) ($entry['group'] ?? ''), $by_group, 'group '];
  }
  foreach ($entries as [$entry, $item, $index, $kind]) {
    $item = $plain($item);
    $links = array_values(array_filter($entry['links'] ?? [], fn ($l) => !empty($l['url']) && !empty($l['text'])));
    $credit = isset($entry['credit']) ? (string) $entry['credit'] : NULL;
    $lead = isset($entry['lead']) ? (string) $entry['lead'] : NULL;
    $found = $index[$item] ?? [];
    $label = $kind . mb_strimwidth($item, 0, 70, '…');
    // A description used more than once (“Cover.”, or a group with no
    // caption yet): the picture’s file name picks the figure, or the group
    // holding that picture.
    if (!empty($entry['image'])) {
      $file = $audit_name((string) $entry['image']);
      $found = array_values(array_filter($found, fn ($p) => $p->bundle() === 'exhibit_gallery'
        ? (bool) array_filter($p->get('field_gallery_items')->referencedEntities(), fn ($f) => $f instanceof ParagraphInterface && $f->bundle() === 'exhibit_figure' && $image_name($f) === $file)
        : $image_name($p) === $file));
      $label .= ' [' . $file . ']';
    }
    if (count($found) !== 1) {
      $say('  ? ' . $label . (count($found) ? ' (found ' . count($found) . ' times)' : ' (not found)'));
      $problems++;
      continue;
    }
    $p = $found[0];
    $field = $p->get('field_figure_caption');
    $old = (string) $field->value;
    $new = $rewrite($old, $links, $credit, $lead);
    if ($new === NULL) {
      $say('  ? ' . $label . ($lead !== NULL ? ' ("lead" needs "credit")' : ' (no block to end)'));
      $problems++;
      continue;
    }
    // Compared as serialized, so markup alone (<br /> or <br>) isn’t a change.
    $bad_format = $unformatted($new, $field->format);
    if (!$bad_format && $new === Html::serialize(Html::load($old))) {
      $same++;
      continue;
    }
    $changed++;
    $say('  + ' . $label);
    $say('      ' . implode(', ', array_map(fn ($l) => $l['text'] . ' <' . $l['url'] . '>', $links)));
    if ($apply) {
      $field->setValue(['value' => $new, 'format' => $bad_format ? $wysiwyg : $field->format]);
      $p->setNewRevision(FALSE);
      $p->save();
    }
  }

  // Clips: by their credit as it reads now. Every clip with that credit
  // is the same interview, so each takes the links.
  foreach ($data['clips'] ?? [] as $entry) {
    $credit = $plain((string) ($entry['credit'] ?? ''));
    $links = array_values(array_filter($entry['links'] ?? [], fn ($l) => !empty($l['url']) && !empty($l['text'])));
    $found = $credit === '' ? [] : ($by_credit[$credit] ?? []);
    $label = mb_strimwidth($credit, 0, 70, '…');
    if (!$found || !$links) {
      $say('  ? clip ' . $label . ($found ? ' (no links given)' : ' (not found)'));
      $problems++;
      continue;
    }
    $values = array_map(fn ($l) => ['uri' => $link_uri($l['url']), 'title' => $l['text']], array_slice($links, 0, 3));
    foreach ($found as $p) {
      if (!$p->hasField('field_audio_links')) {
        $say('  ? clip ' . $label . ' (no “Where to hear the whole interview” field: run palefire_exhibit_audio_links_field.php first)');
        $problems++;
        continue 2;
      }
      $old = array_map(fn ($v) => ['uri' => $v['uri'], 'title' => $v['title']], $p->get('field_audio_links')->getValue());
      if ($old === $values) {
        $same++;
        continue;
      }
      $changed++;
      $say('  + clip ' . $label . (count($found) > 1 ? ' (' . count($found) . ' clips)' : ''));
      $say('      ' . implode(', ', array_map(fn ($v) => $v['title'] . ' <' . $v['uri'] . '>', $values)));
      if ($apply) {
        $p->set('field_audio_links', $values);
        $p->setNewRevision(FALSE);
        $p->save();
      }
    }
  }
}

$say("Done: {$changed} captions and clips " . ($apply ? 'changed' : 'to change') . ", {$same} already as they should be, {$problems} to look at.");

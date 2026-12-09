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
 * Safe to re-run: a caption that already reads as it should is left
 * alone. A figure it can’t find, or finds more than once, is listed and
 * skipped, so a retitled caption is never mislinked. Paragraphs are saved
 * in place, without a new revision.
 *
 * Undo: edit the figure’s caption on the exhibition’s edit form.
 */

declare(strict_types=1);

use Drupal\Component\Utility\Html;
use Drupal\Core\Entity\ContentEntityInterface;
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
$say = fn (string $line) => print(($apply ? '' : '[dry run] ') . $line . PHP_EOL);

$dir = __DIR__ . '/data/exhibit-access-links';
$files = glob($dir . '/*.json') ?: [];
if ($only !== '') {
  $files = array_values(array_filter($files, fn ($f) => basename($f, '.json') === $only));
}
if (!$files) {
  throw new \RuntimeException('No files in ' . $dir . ($only !== '' ? ' for only=' . $only : '') . '.');
}

// Plain text, for comparing a caption with the item’s description.
$plain = fn (string $html): string => trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

// Every exhibit_figure under an entity, through its paragraph fields.
$figures = function (ContentEntityInterface $entity) use (&$figures): array {
  $out = [];
  foreach ($entity->getFields() as $field) {
    $def = $field->getFieldDefinition();
    if ($def->getType() !== 'entity_reference_revisions' || $def->getSetting('target_type') !== 'paragraph') {
      continue;
    }
    foreach ($field->referencedEntities() as $p) {
      if ($p instanceof ParagraphInterface) {
        if ($p->bundle() === 'exhibit_figure') {
          $out[$p->id()] = $p;
        }
        $out += $figures($p);
      }
    }
  }
  return $out;
};

// A caption with its credit line ending in $links (and reading $credit,
// when given). NULL when there is no line break and no credit to add.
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
    if ($credit === NULL) {
      return NULL;
    }
    // No credit line yet: add one to the caption’s last block.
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

$aliases = \Drupal::service('path_alias.manager');
$nodes = \Drupal::entityTypeManager()->getStorage('node');
$changed = 0;
$same = 0;
$problems = 0;

foreach ($files as $file) {
  $data = json_decode((string) file_get_contents($file), TRUE);
  $slug = basename($file, '.json');
  if (!is_array($data) || empty($data['path']) || !isset($data['figures']) || !is_array($data['figures'])) {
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

  // Each figure by its description (the caption before its line break).
  $by_item = [];
  foreach ($figures($node) as $p) {
    $caption = (string) ($p->get('field_figure_caption')->value ?? '');
    $lead = preg_split('#<br\s*/?>#i', $caption, 2)[0];
    $by_item[$plain($lead)][] = $p;
  }

  foreach ($data['figures'] as $entry) {
    $item = $plain((string) ($entry['item'] ?? ''));
    $links = array_values(array_filter($entry['links'] ?? [], fn ($l) => !empty($l['url']) && !empty($l['text'])));
    $credit = isset($entry['credit']) ? (string) $entry['credit'] : NULL;
    $lead = isset($entry['lead']) ? (string) $entry['lead'] : NULL;
    $found = $by_item[$item] ?? [];
    $label = mb_strimwidth($item, 0, 70, '…');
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
      $say('  ? ' . $label . ($lead !== NULL ? ' ("lead" needs "credit")' : ' (no credit line; give "credit")'));
      $problems++;
      continue;
    }
    // Compared as serialized, so markup alone (<br /> or <br>) isn’t a change.
    if ($new === Html::serialize(Html::load($old))) {
      $same++;
      continue;
    }
    $changed++;
    $say('  + ' . $label);
    $say('      ' . implode(', ', array_map(fn ($l) => $l['text'] . ' <' . $l['url'] . '>', $links)));
    if ($apply) {
      $field->setValue(['value' => $new, 'format' => $field->format]);
      $p->setNewRevision(FALSE);
      $p->save();
    }
  }
}

$say("Done: {$changed} captions " . ($apply ? 'changed' : 'to change') . ", {$same} already as they should be, {$problems} to look at.");

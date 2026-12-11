<?php

/**
 * @file
 * Exhibitions: every cover's object label set to one standard.
 *
 * The label is the line resting on the exhibitions band's progress rule,
 * "Picture shown" and then the label (includes/exhibit-carousel.html.twig).
 * It reads: Title, date. Maker. Medium. View record. So each field holds
 * one kind of thing:
 * - title: the picture's own name, as its exhibition gives it.
 * - date: a day (March 1, 1925), a year, a range (1903–1904), a decade
 *   (1930s), or “ca.” before a year or range. Never “c.” or “About”.
 * - maker: who made it, with their dates in brackets when known. Never a
 *   lender or a collection, and left empty when unknown.
 * - medium: what it is (Photograph, Engraving, Map…), then where it is
 *   held, with the call number: a lender’s “Courtesy of …” goes here.
 * - url: the record online (https), where the exhibition review found a
 *   match: docs/exhibition-links/.
 *   drush php:script scripts/palefire_exhibit_cover_labels_standard.php
 *   drush php:script scripts/palefire_exhibit_cover_labels_standard.php -- apply=1
 *   drush cr
 * A dry run unless apply=1. Unlike palefire_exhibit_cover_labels.php it
 * replaces what is there (an empty value clears the field), so read the
 * dry run: each change is listed as old → new. Not labeled, for want of
 * a source: Do Not Tear Up My Earth. Not here: the LSU Union Art Gallery,
 * whose card opens its old site. Stops, saving nothing for that page, on a
 * page with a newer draft. Safe to re-run.
 */

declare(strict_types=1);

use Drupal\node\NodeInterface;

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

$sc = '/v2/special/exhibitions/';
$oh = '/v2/oralhistory/exhibitions/';
$ldl = 'https://louisianadigitallibrary.org/islandora/object/';
// Path => [title, date, maker, medium, url].
$labels = [
  $oh . 'woven' => ['Gladys Clark with handwoven towels', 'ca. 1980', '', 'Photograph. Gladys Clark Papers, Mss. 4953', 'https://lib.lsu.edu/sites/default/files/sc/findaid/4953.pdf'],
  $sc . 'audubon' => ['Carolina Parrot', '1827–1838', 'John James Audubon (1785–1851)', 'Hand-colored engraving. The Birds of America, folio edition, plate 26', $ldl . 'lsu-sc-jja:8'],
  $oh . 'graphicdesign' => ['Don Smith in his studio', 'ca. 1961', '', 'Photograph, used on the exhibition’s poster', ''],
  $oh . 'gu272' => ['Healy Hall, Georgetown University', '', '', 'Photograph', ''],
  $oh . 'mossvilleexhibit' => ['Map of Mossville', '1932', '', 'Map. LSU Cartographic Information Center', ''],
  $sc . 'fpoc' => ['Letter introducing the sculptor Eugène Warburg', '1852', 'A. Sampson', 'Ink on paper. The Historic New Orleans Collection, 2008.0237.1', $ldl . 'fpoc-p16313coll51:32095'],
  $oh . 'klsu' => ['KLSU antenna', '1984', '', 'Photograph in the Gumbo, 1984. University Archives', ''],
  $oh . 'storm' => ['Hurricane Betsy flooding, seen from Air Force One', '1965', 'Yoichi R. Okamoto (1915–1985)', 'Photograph. LBJ Library', ''],
  $oh . 'lady' => ['The Agnes Morris House', '', '', 'Scrapbook photograph. Courtesy of the Human Ecology Department', ''],
  $oh . 'lsuag' => ['Groups at Colfax, Grant Parish, assembled to board the LSU Agriculture Train of Champions', '1949', '', 'Photograph', ''],
  $oh . 'jf' => ['Memory Map 3', '2013', 'Mary Ann Caffery', 'Drawing of a day at her Jazz Fest', ''],
  $oh . 'rpoe' => ['Members of Alpha Kappa Alpha at LSU', '', '', 'Photograph', ''],
  $oh . 'football' => ['The 1944 team in action', '1944', '', 'Photograph in the Gumbo, 1944. University Archives, LD3118 .G8', ''],
  $oh . 'boycott' => ['A man directs riders to a car marked “Free Ride”', 'June 1953', '', 'Photograph. Courtesy of Ernest Ritchie', ''],
  $sc . 'blue-and-grey' => ['General Lee and Santa Claus', '1867', 'Louise Clack', 'Printed paper cover. Williamson Collection, PS1299 .C1515 G45 1867', 'https://lib.lsu.edu/v2/search?q=PS1299%20.C1515%20G45%201867&source%5B0%5D=catalog&record=1424714'],
  $sc . 'aves' => ['Curl-crested Aracari', '', 'John Gould (1804–1881)', 'Hand-colored lithograph. E. A. McIlhenny Natural History Collection', ''],
  $sc . 'louisiana-for-bibliophiles' => ['Reading Room, Hill Memorial Library', '1903–1904', '', 'Photograph. LSU Photograph Collection, RG A5000', $ldl . 'lsu-ua-uap:476'],
  $sc . 'occult' => ['The Sunflower', '1668', 'Erasmus Francisci (1627–1694)', 'Engraving, plate 796, from Lust- und Stats-Garten. Rare G480 .F7 Flat', 'https://lib.lsu.edu/v2/search?q=Lust-%20und%20Stats-Garten&source%5B0%5D=catalog&record=1122566'],
  $sc . 'natchez' => ['Baptism in the Mississippi River under the hill at Natchez', 'ca. 1913', '', 'Photograph in Mary Macrery Britton Conner’s scrapbook. Lemuel P. Conner Family Papers', $ldl . 'lsu-sc-p120701coll12:27'],
  $sc . 'creole' => ['Old Spanish House, Royal Street (no. 374)', 'ca. 1880–1910', 'George François Mugnier (1855–1936)', 'Stereograph, albumen prints. George François Mugnier New Orleans Scenes, Mss. 1089, 1552', $ldl . 'lsu-sc-gfm:31'],
  $sc . 'brhistory' => ['The Old State Capitol', '', 'Andrew D. Lytle (1834–1917)', 'Photograph. Andrew D. Lytle Collection', $ldl . 'lsu-sc-p15140coll12:267'],
  $sc . 'british-voices' => ['An officer of the Survey of India mapping in the Himalayas', '1930s', '', 'Photograph. Courtesy of Major General R.C.A. Edge', ''],
  // Its cover since 2026-12-11 (palefire_exhibit_sugar_cover_intros.php).
  $sc . 'sugar' => ['P.O.J. cane: an important announcement', 'March 1, 1925', 'American Sugar Cane League of the U.S.A.', 'Bulletin, vol. 3, no. 11. Henry C. Minor Estate Partnership Papers, Mss. 1509', 'https://lib.lsu.edu/sites/default/files/sc/findaid/1509m.pdf'],
];

$storage = \Drupal::entityTypeManager()->getStorage('node');
$aliases = \Drupal::service('path_alias.manager');
$saved = 0;
foreach ($labels as $alias => $values) {
  $path = $aliases->getPathByAlias($alias);
  $node = preg_match('#^/node/(\d+)$#', $path, $m) ? $storage->load($m[1]) : NULL;
  if (!$node instanceof NodeInterface) {
    $say("No page at $alias. Skipped.");
    continue;
  }
  if (!$node->hasField('field_exhibit_cover_title')) {
    throw new \RuntimeException('The page has no cover label fields. Run scripts/palefire_exhibit_cover_label.php first.');
  }
  $latest = $storage->getLatestRevisionId($node->id());
  if ($latest && (int) $latest !== (int) $node->getRevisionId()) {
    $say("$alias has a newer draft (revision $latest). Skipped: publish or discard it first.");
    continue;
  }
  $changes = [];
  foreach (array_combine(['title', 'date', 'maker', 'medium', 'url'], $values) as $key => $value) {
    $field = 'field_exhibit_cover_' . $key;
    if (!$node->hasField($field)) {
      continue;
    }
    $current = trim((string) $node->get($field)->value);
    if ($current !== $value) {
      $node->set($field, $value === '' ? NULL : $value);
      $changes[] = "  $key: “{$current}” → “{$value}”";
    }
  }
  if (!$changes) {
    $say("$alias: already standard.");
    continue;
  }
  $say("$alias:");
  foreach ($changes as $change) {
    $say($change);
  }
  if ($apply) {
    $node->setNewRevision(TRUE);
    $node->setRevisionLogMessage('Cover object label, to the standard (palefire_exhibit_cover_labels_standard.php).');
    $node->save();
    $saved++;
  }
}
$say($apply ? "Saved $saved page(s). Run: drush cr" : 'Nothing saved. Run again with apply=1.');

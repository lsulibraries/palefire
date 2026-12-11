<?php

/**
 * @file
 * Guide page: "Special Collections Exhibitions", every change made to the text,
 * layout and images of the Special Collections online exhibitions (AVES,
 * Audubon, Occult, Union Art Gallery, Free People of Color, New from Old Natchez, Sugar at LSU) when they moved to Palefire, and the
 * open proposals for AVES's biographies,
 * for curators to check: what was corrected (old → new), what to verify,
 * and what was written new. As a Modular page in guide mode. Run
 * palefire_guide_setup.php and palefire_guide_blocks_setup.php first.
 *
 *   drush php:script scripts/palefire_guide_special_exhibitions.php
 *   drush php:script scripts/palefire_guide_special_exhibitions.php -- apply=1
 *   drush cr
 *
 * A dry run unless apply=1. Built as palefire_guide_palefire_redesign.php:
 * this script is the page's source and can be run again. A new page is
 * created UNPUBLISHED; after that each build replaces the intro and
 * sections in a new revision, and stops if the page was edited in Drupal or
 * has a newer draft (force=1 overrides the first).
 *
 * Optional arguments after "--": apply=1, force=1, format=<text format>,
 * path=<alias> (default /v2/guides/special-collections-exhibitions).
 *
 * The exhibitions' sections come from docs/special-exhibition-corrections/*.md,
 * written by the sessions that built each exhibition. Each old → new
 * correction becomes a table row (Where | Before | After), the old text in
 * <del> and the new in <ins>, styled by _guide-corrections.scss.
 */
declare(strict_types=1);

use Drupal\field\Entity\FieldConfig;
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
$force = ($args['force'] ?? '') === '1';

foreach (['guide_section', 'guide_text', 'guide_accordion'] as $id) {
  if (!\Drupal::entityTypeManager()->getStorage('paragraphs_type')->load($id)) {
    throw new \RuntimeException("'$id' not found. Run palefire_guide_setup.php first.");
  }
}
foreach (['guide_flow', 'guide_status_board', 'guide_stats', 'guide_code'] as $id) {
  if (!\Drupal::entityTypeManager()->getStorage('paragraphs_type')->load($id)) {
    throw new \RuntimeException("'$id' not found. Run palefire_guide_blocks_setup.php first.");
  }
}

$title = 'Special Collections Exhibitions';
$old_titles = [];

// Guide text uses the WYSIWYG format (machine name or label "WYSIWYG"),
// never full_html.
$formats = filter_formats();
$format = $args['format'] ?? NULL;
foreach ($format === NULL ? $formats : [] as $id => $candidate) {
  if ($id === 'wysiwyg' || strcasecmp((string) $candidate->label(), 'WYSIWYG') === 0) {
    $format = $id;
    break;
  }
}
if ($format === NULL) {
  throw new \RuntimeException('No WYSIWYG text format found. Pass format=<machine name>.');
}
if (!isset($formats[$format])) {
  throw new \RuntimeException("Text format '$format' not found.");
}
$html_filter = $formats[$format]->filters('filter_html');
if ($html_filter && $html_filter->status) {
  $allowed = (string) ($html_filter->settings['allowed_html'] ?? '');
  foreach (['table', 'thead', 'del', 'ins', 'em'] as $tag) {
    if (!preg_match('/<' . $tag . '[\s>]/', $allowed)) {
      echo "Warning: the $format format strips <$tag>, so the corrections tables lose their styling. Allow it in the format." . PHP_EOL;
    }
  }
}

// Content helpers: plain arrays, so a dry run creates nothing and the
// fingerprint covers exactly what the page will say. ------------------------

$sections = [];
$section = function (string $heading, array $blocks) use (&$sections): void {
  $sections[] = ['title' => $heading, 'blocks' => $blocks];
};
$text = fn (?string $heading, string $body, string $style = 'default') => [
  'kind' => 'text',
  'heading' => $heading,
  'body' => $body,
  'style' => $style,
];
$accordion = fn (?string $heading, array $items, string $intro = '') => [
  'kind' => 'accordion',
  'heading' => $heading,
  'intro' => $intro,
  'items' => $items,
];
$flow = fn (?string $heading, array $steps, string $caption = '') => [
  'kind' => 'flow',
  'heading' => $heading,
  'steps' => $steps,
  'caption' => $caption,
];
$step = fn (string $title, string $note = '', string $kind = 'step', string $link = '', string $group = '', string $if = '', string $then = '', string $then_note = '', string $tone = 'plain') => [
  'title' => $title,
  'note' => $note,
  'kind' => $kind,
  'link' => $link,
  'group' => $group,
  'if' => $if,
  'then' => $then,
  'then_note' => $then_note,
  'tone' => $tone,
];
$status = fn (?string $heading, array $items) => [
  'kind' => 'status',
  'heading' => $heading,
  'items' => $items,
];
$stats = fn (?string $heading, array $items) => [
  'kind' => 'stats',
  'heading' => $heading,
  'items' => $items,
];

$intro = '<p>How the online exhibitions of LSU Libraries Special Collections moved to the new site: what changed on each page, corrections to the old text, things to check, wording written new, and what is proposed next for biographies. For curators and editors to review, one exhibition at a time.</p>';

// Sections. ----------------------------------------------------------------

$section('How to use this page', [
  $text(NULL, <<<'HTML'
<p>This page records how the online exhibitions of LSU Libraries Special Collections moved to the new site, and what is still open. Each exhibition has four lists:</p>
<ul>
<li><strong>Changed on the page:</strong> how the exhibition is laid out now: galleries, walls, transcriptions, readings and images added.</li>
<li><strong>Corrected:</strong> changes made to the old text, written as old → new: typos, names, dates and punctuation.</li>
<li><strong>To verify:</strong> things left as written but in doubt, or that couldn’t be confirmed. These need a curator’s answer.</li>
<li><strong>New wording to check:</strong> text with no old counterpart, such as alt text, captions written new, credit lines and gallery lead captions.</li>
</ul>
<p>Changes made the same way everywhere are described once, in How the exhibitions were moved, and not listed per exhibition. The oral history exhibitions have their own page, the Exhibition Migration Review.</p>
<p>To report a mistake, or to answer a To verify item, note the exhibition and the gallery or entry, and send it to the web team. A fix is made in the exhibition’s data and then on the page, so a rebuild keeps it.</p>
HTML),
]);

$section('How the exhibitions were moved', [
  $text(NULL, <<<'HTML'
<h3>Where they came from</h3>
<ul>
<li><strong>AVES</strong> (2012) and <strong>Occult Science and Philosophy in the Renaissance</strong> (2011) were Hill Online Exhibitions on exhibitions.blogs.lib.lsu.edu, a blog that is gone. Their text comes from the Wayback Machine’s copies.</li>
<li><strong>John James Audubon in Louisiana</strong> (2021) was at lib.lsu.edu/exhibitions/john-james-audubon. The Wayback Machine has its landing and section pages; the bird and manuscript pages come from the students’ copy at /audubon.</li>
<li><strong>LSU Union Art Gallery</strong> was a six-page showcase on libstage, never on the public site.</li>
<li><strong>Free People of Color in Louisiana</strong> (2015) was a set of static pages at /sites/all/files/sc/fpoc, later copied to Showcase pages under /fpoc. Its text comes from the static pages.</li>
<li><strong>Creole Echoes</strong> (2001) was a set of Showcase pages under /creole, copied from the 2001 web exhibition, with a French version under /creole/fr. Its text comes from the English Showcase pages.</li>
<li><strong>New from Old Natchez</strong> (2002) was a set of Showcase pages under /natchez, whose Image and Transcript links go to the 2002 files. Its text comes from the Showcase pages.</li>
<li><strong>Made in America: Selected Imprints from 1776–1826</strong> (2026) had only an announcement at /260908/madeinamerica. Its text comes from the exhibition’s own panels.</li>
<li><strong>From Red Stick to River Capital</strong> (1999) was a set of static pages at /sites/all/files/sc/exhibitions/e-exhibits/redstick, later copied to Showcase pages under /brhistory. Its text comes from the Showcase pages, checked against the static pages.</li>
<li><strong>The Baton Rouge Bus Boycott</strong> (1998, revised 2002) was a set of Showcase pages under /boycott, linking to the 2002 static site for its clips and interviews. Its text comes from the Showcase pages, checked against the static pages. It is an oral history exhibition, so it lives at /v2/oralhistory/exhibitions/boycott.</li>
<li><strong>Blue and Gray for Boys and Girls</strong> (2012) was fifteen pages under /BlueandGrey. Five of them no longer open, so their text comes from the exhibition’s own 2012 label files, which match the pages that still open.</li>
<li><strong>Sugar at LSU: A Chronology</strong> (1995, revised 2002) was a set of Showcase pages under /sugar, with the same pictures at /sites/all/files/sc/exhibitions/e-exhibits/sugar. Its text comes from the Showcase pages.</li>
</ul>
<p>Each now lives at /v2/special/exhibitions/&lt;name&gt;, as one page of galleries. Each is built by a script from a data file in the theme (scripts/data/&lt;name&gt;.json), so it can be rebuilt, and every correction is made in the data file as well as on the page.</p>
<h3>Text</h3>
<ul>
<li>Carried over word for word, then corrected only where listed in each exhibition’s Corrected list.</li>
<li>Text the old pages had saved in the wrong character encoding was decoded back to the original characters exactly.</li>
<li>Straight quotes and apostrophes became curly ones (’ “ ”), and spaced hyphens used as dashes became dashes. These are not listed one by one.</li>
<li>“Middleton Library” became “Main Library”.</li>
<li>Links between the old pages point at the new galleries and entries. Links to other sites open in a new tab and say so.</li>
<li>Every image has new alt text written for people who use screen readers. Alt text is listed under New wording to check.</li>
</ul>
<h3>Layout</h3>
<ul>
<li><strong>Galleries</strong> take the place of the old pages, each with a lead image and a number in the contents.</li>
<li><strong>Entries</strong> are the people, books, birds and shows inside a gallery, each with its own heading and anchor, so other pages can link to it.</li>
<li><strong>Walls</strong> show a gallery’s images side by side at their own proportions, each opening full screen with its caption and text (Audubon’s editions and drawings, all of the Union Art Gallery, Occult’s books, and AVES’s people and photographs). A person with no portrait is a name tile.</li>
<li><strong>Folds</strong>: a long opening essay or text shows its first lines with Read more, and a long Sources list its first twelve.</li>
<li><strong>Catalog records</strong> are set apart from the text, and readings are typeset as covers linked to the catalog.</li>
</ul>
<h3>Images</h3>
<ul>
<li>Each original (4K where there was one) is imported once into the media library, named after its exhibition, so an image used twice is one item and a better scan can replace it everywhere at once.</li>
<li>On the page, each image is served as WebP at the size the screen needs (640, 1,280, 1,920 or 2,560 pixels wide) and loads only as it comes into view.</li>
</ul>
HTML),
]);

$section('AVES', [
  $text(NULL, <<<'HTML'
<p>Now at <a href="/v2/special/exhibitions/aves">/v2/special/exhibitions/aves</a>.</p>
<p>Exhibition: AVES: A Survey of the Literature of Neotropical Ornithology (Hill Online Exhibitions, 2012), selections from the E. A. McIlhenny Natural History Collection, funded by the Coypu Foundation.<br>Old site: the Wayback Machine’s copies of exhibitions.blogs.lib.lsu.edu/?p=5206, all 20 pages and the 53 “Read more” pop-ups.</p>
<h3>Changed on the page</h3>
<ul><li>The 20 pages are 19 galleries on one page. Each person or book is an entry with its own heading and anchor, so a link such as <code>#schauensee</code> lands on it.
</li><li>Each pop-up’s full biography replaces the shortened lead the gallery showed. The “Image:” and “Biography:” labels became the figure and the biography themselves. 43 entries have one, from 118 to 1,293 words. See Biographies, below.
</li><li>Links between pages point at the new anchors. The Biographies gallery is now a timeline of the lives in the order born, each opening its biography (2026-11-20), in place of its hand-written list of names; Humboldt’s life, told in Opening Scientific Exploration, is linked from its intro.
</li><li>Six galleries hang as walls (2026-11-20): Collecting by Individuals, Museum Men, Collecting by Museums and Life Histories, each chapter’s essay as the wall’s intro and a tile for each person (a name tile where there is no portrait), and People and Places and Modern Fieldwork, each photograph an entry with a short title. Life dates moved from the headings into each entry’s Date; the anchors stay as they were.
</li><li>Entry names written in capitals use Capital Case (Francisco Hernández, Georg Markgraf, Juan Ignacio Molina and others).
</li><li>16 of the 17 images the 2012 site showed without a 4K file were added from “Section 4 (additions)”, made from the catalog’s TIFFs.
</li><li>Unused 4K plates and photographs became the galleries’ lead images.
</li></ul>
<h3>Corrected</h3>
<p>Names (entry titles, so also the contents and “In this gallery”):</p>
<table>
<thead><tr><th scope="col">Before</th><th scope="col">After</th></tr></thead>
<tbody>
<tr><td><del>Alcide d’Orbigny(1802-1857)</del></td><td><ins>Alcide d’Orbigny (1802-1857)</ins></td></tr>
<tr><td><del>John Gould 1804-1881)</del></td><td><ins>John Gould (1804-1881)</ins></td></tr>
<tr><td><del>Robert Schomburgk 1804-1865)</del></td><td><ins>Robert Schomburgk (1804-1865)</ins></td></tr>
<tr><td><del>William Phelps, Jr.(1902-1988)</del></td><td><ins>William Phelps, Jr. (1902-1988)</ins></td></tr>
<tr><td><del>Louis Jean Pierre Vieillot (1610-1644)</del></td><td><ins>Louis Jean Pierre Vieillot (1748-1831)</ins> <em>the dates were Markgraf’s</em></td></tr>
<tr><td><del>Francis L. De LaPorte</del></td><td><ins>Francis L. de Laporte</ins></td></tr>
</tbody>
</table>
<p>Text:</p>
<table>
<thead><tr><th scope="col">Before</th><th scope="col">After</th></tr></thead>
<tbody>
<tr><td><del>tyrant- flycatchers</del></td><td><ins>tyrant-flycatchers</ins></td></tr>
<tr><td><del>fast- growing</del></td><td><ins>fast-growing</ins></td></tr>
<tr><td><del>ninety- three</del></td><td><ins>ninety-three</ins></td></tr>
<tr><td><del>Markgraf’s <em>Historia naturalis Brasiliae,</em> (Leiden</del></td><td><ins>Markgraf’s <em>Historia naturalis Brasiliae</em> (Leiden</ins></td></tr>
<tr><td><del>hummingbirds;and</del></td><td><ins>hummingbirds; and</ins></td></tr>
<tr><td><del>rooms,artificial</del></td><td><ins>rooms, artificial</ins></td></tr>
<tr><td><del>mammals,and</del></td><td><ins>mammals, and</ins></td></tr>
<tr><td><del>setting,and</del></td><td><ins>setting, and</ins></td></tr>
<tr><td><del>habitudes.Rio</del></td><td><ins>habitudes. Rio</ins></td></tr>
<tr><td><del>to the base camp,</del></td><td><ins>to the base camp.</ins> <em>end of a paragraph</em></td></tr>
<tr><td><del>passes rapidly from from blossom</del></td><td><ins>passes rapidly from blossom</ins></td></tr>
<tr><td><del>jail– “a putrid</del></td><td><ins>jail – “a putrid</ins></td></tr>
<tr><td><del>of the world –that</del></td><td><ins>of the world – that</ins></td></tr>
<tr><td><del>and others– who</del></td><td><ins>and others – who</ins></td></tr>
<tr><td><del>ornithologists– Ridgway</del></td><td><ins>ornithologists – Ridgway</ins></td></tr>
<tr><td><del>perfect mentor– I</del></td><td><ins>perfect mentor – I</ins></td></tr>
<tr><td><del>(Weimer, 1825-33)</del></td><td><ins>(Weimar, 1825-33)</ins></td></tr>
<tr><td><del>(Weimer, 1822-1831)</del></td><td><ins>(Weimar, 1822-1831)</ins></td></tr>
<tr><td><del>Charles Chubbs’s</del></td><td><ins>Charles Chubb’s</ins></td></tr>
<tr><td><del>took himwest</del></td><td><ins>took him west</ins> <em>Hernández, 2026-11-20</em></td></tr>
<tr><td><del>Middleton Library</del></td><td><ins>Main Library</ins> <em>every text</em></td></tr>
</tbody>
</table>
<h3>To verify</h3>
<ul><li>Schomburgk’s <em>Twelve Views</em> has no file in any of the image folders, so its figure has no image. Is there a scan?
</li><li>The lead images’ captions are taken from the print catalog’s illustration lists. Seven leads (Greenfield, Red-capped Manakin, the Andes, Buenaventura, Chubb paddling, the ongoing expedition and the Solitary Eagle) have no source and are decorative, with no caption.
</li><li>Modern Fieldwork, “Transportation on the Rio Shesha”: the caption ends with “Unfortunately, the lush scenery and abundant wildlife experienced by Weid are gone; today the Rio Doce valley is almost completely deforested.”, the last sentence of the Wied caption in People and Places, and opens a quotation from Stap it never closes. Both as on the 2012 site. Remove the sentence?
</li></ul>
<h3>New wording to check</h3>
<ul><li>The 16 titles for the photographs on the People and Places and Modern Fieldwork walls (2026-11-20), each written from its caption: People and Places: The interior of Guiana, Wied on the Rio Doce, Spix and a ritual drink, Bates mobbed by aracaris, Camp in British Guiana, The Beebes at the barranca, Blair Beebe’s tent, Two castles, Field research today, Candles and computers. Modern Fieldwork: John O’Neill on the Rio Heath, 1977; On the Rio Shesha, 1987; Condor Expedition, 2006; Life in the Condor camp; Preparing Jocotoco antpittas; Tumbes, 2009. And the Biographies timeline’s intro.
</li><li>The 42 biography cards’ Summary and Role (<code>scripts/palefire_exhibit_aves_bio_cards.php</code>, 2026-11-20): two sentences each, drafted only from that entry’s own biography. Change any on the entry’s edit form; the script never overwrites a filled field.
</li><li>The 16 gallery lead captions, the credit line and alt text for every image.
</li></ul>
HTML),
]);

$section('Free People of Color in Louisiana: Revealing an Unknown Past', [
  $text(NULL, <<<'HTML'
<p>Built at <a href="/v2/special/exhibitions/fpoc">/v2/special/exhibitions/fpoc</a>, not published yet.</p>
<p>Exhibition: Free People of Color in Louisiana: Revealing an Unknown Past, the online exhibition of the NEH grant project (2013–2015) of LSU Libraries Special Collections, the Louisiana State Museum, the New Orleans Public Library, The Historic New Orleans Collection and Tulane University’s Louisiana Research Collection.<br>Old site: the static pages at /sites/all/files/sc/fpoc (2015), copied to twelve Showcase pages under /fpoc (with /special/fpoc), whose characters were mis-encoded. The text is taken from the static pages.</p>
<h3>Changed on the page</h3>
<ul><li>Eleven galleries: Introduction; the six chapters of Michael Taylor’s history (Contexts, Early Days, Transition, Golden Age, Decline and Civil War, Legacies); The Collections; Terminology; Resources; About the Project.
</li><li>The Collections: one entry per partner, each with a link to its research center, and its 60 collections as paragraphs.
</li><li>Resources: the Selected Bibliography is a Sources list; the three lists of links follow.
</li><li>About the Project takes in the Grant Team page.
</li><li>Pictures: the old pages had four, at 250px. Three came from The Historic New Orleans Collection’s own holdings and aren’t in the digital collection (the Jules Lion lithograph of the cathedral, the portrait of Victor Séjour, and the <em>Variétés du Carnaval</em> sheet music), so they are left out. The twelve pictures on the new page all come from the project’s collection in the Louisiana Digital Library, made from its 4,000px masters: Bellazire Meullion’s 1845 receipt (from the old About page, now at full size), the Warburg letter (the cover), Marianne’s petition, the Circe act of freedom, the Durand letter, the Lemelle certification, the receipt to Rose signed by Andrew Jackson, the Durnford memorandum book, the Register of free colored persons (its cover and a page), the 1860 sheriff’s sale broadside and the Desdunes prospectus.
</li><li>Lead pictures for the three galleries that had none, each tied to something already on the page: The Collections opens on Eugène Warburg’s 1851 sketch of a marble floor for St. Louis Cathedral, from the Samuel Wilson, Jr. Collection of St. Louis Cathedral Papers, which also holds Jules Lion’s December 1850 offer to paint the cathedral’s ceiling (Lion’s lithograph of the cathedral opened the old exhibition, and Warburg’s letter is the cover). Terminology reuses the page of the Register of free colored persons, whose color column records the glossary’s terms. Resources opens on one of the old exhibition’s own pictures, brought back: Basile Barès’s <em>Les Variétés du Carnaval</em> (1875). The old pages showed The Historic New Orleans Collection’s copy; this is Tulane’s, from the Louisiana Sheet Music Collection in the Hogan Archive, rendered from Tulane’s scan at 2,560px. Barès is one of the composers named in Golden Age. Tulane marks the scan “In Copyright”; the music itself, from 1875, is long out of copyright.
</li><li>The Collections and Terminology are walls of text plates: each partner, and each part of Terminology (“Creole”, Controlled Vocabularies, the historical terms), is a plate with its opening words that opens the full text in reading view. Each partner’s opening line now counts its collections and their years. The glossary of historical terms stays one list rather than a plate per word.
</li><li>Golden Age and Decline and Civil War are walls too: each chapter is four text plates at the turns in its argument (Statehood and a booming city; Authors, artists and musicians; Fortunes in business; Beyond New Orleans. The laws close in; Leaving Louisiana; Divided loyalties; A mixed blessing), each with one of Michael Taylor’s own sentences on it, and the chapter’s documents hung between them. The text is unchanged; only where it divides and the plate titles are new. Resources is a wall of four plates, one per list.
</li></ul>
<h3>Corrected</h3>
<table>
<thead><tr><th scope="col">Before</th><th scope="col">After</th></tr></thead>
<tbody>
<tr><td><del>Ponce de Léon</del></td><td><ins>Ponce de León</ins></td></tr>
<tr><td><del>their experiences..</del></td><td><ins>their experiences.</ins></td></tr>
<tr><td><del>a 25 years-long liaison</del></td><td><ins>a 25-year liaison</ins></td></tr>
<tr><td><del>crystalized</del></td><td><ins>crystallized</ins></td></tr>
<tr><td><del>French speaking-free people of color</del></td><td><ins>French-speaking free people of color</ins></td></tr>
<tr><td><del>Lousiiana</del></td><td><ins>Louisiana</ins> <em>Johanna Lee Davis Smith’s dissertation, in the bibliography</em></td></tr>
<tr><td><del>expressed in herein</del></td><td><ins>expressed herein</ins> <em>the NEH notice</em></td></tr>
<tr><td><del>àcet État</del></td><td><ins>à cet État</ins> <em>Marigny’s <em>Réflexions</em>, in the collection list</em></td></tr>
</tbody>
</table>
<ul><li>Curly quotes and apostrophes, and en dashes in number ranges (1718–1803).
</li>
<li>The italics and spacing around <em>creole</em>, <em>criollo</em> and <em>crioulo</em> (Terminology).
</li></ul>
<h3>Links</h3>
<ul><li>The Grant Team is listed as it was in 2015, without its e-mail addresses.
</li><li>LSU catalog links go to Combined Search; LSU and Louisiana State Museum finding aids (PDFs) still work and are kept.
</li><li>The partners’ old catalog and finding aid links no longer work (The Historic New Orleans Collection’s catalog, Tulane’s Archon and Voyager, the New Orleans Public Library’s nutrias.org pages), so they’re gone; each partner’s entry links to its research center instead.
</li><li>Resources: the links the Showcase pages had already updated are used (UNC Greensboro, the Amistad Research Center and Le Musée de f.p.c. on the Wayback Machine, Rootsweb). The University of Virginia’s visual record has moved to slaveryimages.org.
</li><li>Put back (2026-11-20): each collection’s link to its digitized items. The 2015 site had “View the collection online” under each one, pointing to CONTENTdm, which no longer works; it was taken off between 2016 and 2018. Now “In the Louisiana Digital Library” searches the project’s LDL collection for the collection’s name, for 58 of the 60. Jacques’s 1859 passport and the 1860 registration certificate aren’t in the LDL, so they have none. The bakers’ declarations and passports are searched as the LDL titles them, “Office of the Mayor passports”.
</li><li>Put back (2026-11-20): Terminology’s closing pointer to the encyclopedia entry on Creoles, taken off between 2020 and 2023. KnowLA is now 64 Parishes, so it links to 64parishes.org/entry/creoles.
</li></ul>
<h3>To verify</h3>
<p>Left as written:</p>
<ul><li>“Institute Catholique” (usually “Institution Catholique des Orphelins Indigents”, or “Institut Catholique”).
</li><li>“Henriette Delille … foundress of the Sisters of the Holy Family, the second oldest Catholic religious order for women of color.”
</li><li>“Réflexions … Reprèsentans” in the collection list keeps the 1848 title page’s spelling.
</li><li>The grant team’s titles are as of 2015.
</li></ul>
<h3>New wording to check</h3>
<ul><li>The credit line.
</li><li>The twelve captions and alt texts, written from each item’s LDL record.
</li><li>The cover’s object label (A. Sampson, Letter introducing the sculptor Eugène Warburg, 1852).
</li><li>The Creoles sentence in Terminology, reworded for 64 Parishes.
</li><li>The LDL searches are on the collections’ names, so some bring up neighbors too (“Metoyer” papers find each other); each one’s first results are the right items.
</li></ul>
HTML),
]);

$section('John James Audubon in Louisiana', [
  $text(NULL, <<<'HTML'
<p>Now at <a href="/v2/special/exhibitions/audubon">/v2/special/exhibitions/audubon</a>.</p>
<p>Exhibition: John James Audubon in Louisiana (LSU Libraries digital exhibition, 2021, from <em>Audubon at Oakley</em>, 2008, curated by Elaine Smyth).<br>Old site: the Wayback Machine’s copies of lib.lsu.edu/exhibitions/john-james-audubon and, for the 78 bird and manuscript pages it never captured, the students’ copy at /audubon (nodes 437–520).</p>
<h3>Changed on the page</h3>
<ul><li>Seven galleries on one page, one entry per bird or manuscript. Headings use the 2021 menu names.
</li><li>Elephant Folio, Octavo Edition and Drawings and Proofs are walls: the plates side by side at their own proportions, sortable by plate number or name. The object view shows each edition’s sheet at actual size (40 × 27 in and 11 × 7 in).
</li><li>The 11 drawing-and-proof pairs are compared with a slider, each drawing aligned over its proof.
</li><li>Manuscripts: The Hurricane and The Bear show all four of their pages (the 2021 site showed a close-up), Children’s Warbler shows its whole page, and each has a transcription, page by page.
</li><li>Suggested Reading’s list of citations became typeset covers: Selected works (18 books, 5 articles) and Fiction (2 books), each linked to its catalog record or article.
</li><li>Black-throated Waxwing’s drawing is the full sheet, in place of the 2021 close-up.
</li><li>The pages’ mis-encoded characters were decoded and checked against the pages the Wayback Machine has. No word differs.
</li></ul>
<h3>Corrected</h3>
<ul><li>Spacing and punctuation: spaces around “[now” and “vol. 1”; missing periods and commas; “ : ” and “ ;” in the readings.
</li></ul>
<table>
<thead><tr><th scope="col">Before</th><th scope="col">After</th></tr></thead>
<tbody>
<tr><td><del>FIeld</del></td><td><ins>Field</ins></td></tr>
<tr><td><del>Sociey</del></td><td><ins>Society</ins></td></tr>
<tr><td><del>Boneparte</del></td><td><ins>Bonaparte</ins> <em>headings</em></td></tr>
<tr><td><del>Prarie</del></td><td><ins>Prairie</ins> <em>headings</em></td></tr>
<tr><td><del>Flamigo</del></td><td><ins>Flamingo</ins> <em>headings: the students’ titles; the 2021 menus had them right</em></td></tr>
</tbody>
</table>
<ul><li>Agreed with the editors: six Latin names (Psittacus, Sylvia childrenii, Sylvia roscoe, Haematopus palliatus, Ictinia mississippiensis, Picus querulus), “Susanne Low”, and Heitman’s pages 44–53.
</li></ul>
<h3>To verify</h3>
<ul><li>Three octavo citations give “Philadelphia: J. B. Chevalier, 1856” (Pine Creeping Wood-warbler, Wood Duck, Yellow-throated Vireo). The 1856 edition was not Chevalier’s.
</li></ul>
<h3>New wording to check</h3>
<ul><li>Gallery lead captions, the “Drawing” and “Proof” captions, alt text, the credit line and the physical exhibition note.
</li></ul>
HTML),
]);

$section('LSU Union Art Gallery: Building Community Through Art, 1964–2016', [
  $text(NULL, <<<'HTML'
<p>Built at <a href="/v2/special/exhibitions/unionartgallery">/v2/special/exhibitions/unionartgallery</a>, not published yet.</p>
<p>Exhibition: LSU Union Art Gallery: Building Community Through Art, 1964–2016, flyers, photographs and negatives from the records of the LSU Union Art Gallery.<br>Old site: the six-page showcase at /lsu-unionartgallery, on libstage only.</p>
<h3>Changed on the page</h3>
<ul><li>The introduction, then one gallery per old page: Studio Art, Louisiana Artists, Interdisciplinary Collaboration, Celebration of Books and Visiting Artists.
</li><li>All five are walls: one tile per image, titled by its caption, under a heading for each show.
</li><li>The 91 images were already on the server and kept the old page’s alt text.
</li></ul>
<h3>Corrected</h3>
<ul><li>Text encoding: apostrophes and quotes saved wrongly up to four times over were decoded exactly to ’ “ ”.
</li></ul>
<table>
<thead><tr><th scope="col">Before</th><th scope="col">After</th></tr></thead>
<tbody>
<tr><td><del>Clyde Connel</del></td><td><ins>Clyde Connell</ins> <em>as in its own captions</em></td></tr>
<tr><td><del>Judi Stalh</del></td><td><ins>Judi Stahl</ins> <em>as elsewhere</em></td></tr>
<tr><td><del>gallery talk aby</del></td><td><ins>gallery talk by</ins></td></tr>
</tbody>
</table>
<ul><li>The missing closing quotation mark on “Humor in the Jugular Vein”.
</li>
<li>Trailing periods on some captions.
</li></ul>
<h3>To verify</h3>
<p>Left as written:</p>
<ul><li>One artist appears as “Claude Roberts Trevithick”, “Claudia Roberts” and “Claudia Robert Trevnthick”.
</li><li>“Pamela Micheal”
</li><li>The “Transparent Motifs” heading sits over a “Transparent Motives” flyer.
</li></ul>
<h3>New wording to check</h3>
<ul><li>The credit line, and the cover’s caption and alt text (Janice Sachse, <em>Noon in My Garden</em>). The other gallery leads use the old covers’ alt text as their caption.
</li></ul>
HTML),
]);

$section('Occult Science and Philosophy in the Renaissance', [
  $text(NULL, <<<'HTML'
<p>Now at <a href="/v2/special/exhibitions/occult">/v2/special/exhibitions/occult</a>.</p>
<p>Exhibition: Occult Science and Philosophy in the Renaissance (Hill Online Exhibitions, 2011; shown in Hill Memorial Library in 2010), drawn from the Rare Book, McIlhenny and Rhoades Collections, curated by Michael Taylor.<br>Old site: the Wayback Machine’s copy of exhibitions.blogs.lib.lsu.edu/?p=1257&amp;all=1. The students’ copy at /occult was not used, because its text has encoding errors.</p>
<h3>Changed on the page</h3>
<ul><li>Eleven galleries on one page at first, one entry per book, each with its catalog record. Since 2026-11-20 the eight themed galleries are one wall, The Objects: the 22 books side by side under their eight themes, each opening full screen with its record and commentary (<code>scripts/palefire_exhibit_occult_wall.php</code>).
</li><li>40 images from the “Occult Science 4K” folder.
</li><li>Links point at the new anchors, and the Index links to each book.
</li></ul>
<h3>Corrected</h3>
<table>
<thead><tr><th scope="col">Before</th><th scope="col">After</th></tr></thead>
<tbody>
<tr><td><del>Amboise Paré</del></td><td><ins>Ambroise Paré</ins></td></tr>
</tbody>
</table>
<ul><li>Missing spaces and line breaks in the catalog records and the Index.
</li>
<li>Felgenhauer filed under F in the Index.
</li></ul>
<table>
<thead><tr><th scope="col">Before</th><th scope="col">After</th></tr></thead>
<tbody>
<tr><td><del>Middleton Library</del></td><td><ins>Main Library</ins> <em>as on AVES</em></td></tr>
</tbody>
</table>
<h3>To verify</h3>
<ul><li>Defoe: the catalog record says Oxford: D. A. Talboys, 1840, but the scan (and its folder, BF 1601 D3 1728) is the London, 1728 title page.
</li></ul>
<h3>New wording to check</h3>
<ul><li>Image captions, gallery lead captions, alt text, the credit line and the physical exhibition note.
</li></ul>
HTML),
]);

$section('Woven Louisiana History: Acadian Textiles', [
  $text(NULL, <<<'HTML'
<p>Built at <a href="/v2/oralhistory/exhibitions/woven">/v2/oralhistory/exhibitions/woven</a>, not published yet. It is two interviews, so it lives with the oral history exhibitions; /v2/special/exhibitions/woven redirects there.</p>
<p>Exhibition: Woven Louisiana History: Acadian Textiles, two interview excerpts with makers for LSU’s Acadian Handicraft Project (1942–1962): the weaver Gladys Clark and the seamstress Laura Mae Romero.<br>Old site: /woven/clark and /woven/romero, one photograph, one recording and one transcript each.</p>
<h3>Changed on the page</h3>
<ul><li>One gallery, In Their Words, a wall: the two interviews as picture tiles (photograph, clip, transcript and a short biography), with text plates between them: The Acadian Handicraft Project, The Hill Memorial Library Exhibition (from the 2024 press release, with its organizers’ words) and About the Interviews.
</li><li>New text from LSU Libraries finding aids (Acadian Handicraft Project Records, Mss. 1880; Gladys Clark Papers, Mss. 4953): the introduction, Gladys Clark’s biography and the project plate. Laura Mae Romero’s biography comes from her own words.
</li><li>Pictures: Gladys Clark’s portrait from its 2,750 × 4,200 rescan for the 2024 Hill exhibition (the old page’s was 750 px), and two photographs captioned in the 2024 press release: Gladys Clark weaving in costume, c. 1950 (the gallery’s lead, from a 5,569 × 4,430 scan), and an Acadian Handicraft display in New York, c. 1949. Laura Mae Romero’s 1945 newspaper photograph stays at 233 px: no better copy on the R: drive or in the Louisiana Digital Library.
</li></ul>
<h3>Corrected</h3>
<table>
<thead><tr><th scope="col">Before</th><th scope="col">After</th></tr></thead>
<tbody>
<tr><td><del>the loom that I’ve been waiting on</del></td><td><ins>the loom that I’ve been weaving on</ins></td></tr>
<tr><td><del>I didn’t want a card and spin</del></td><td><ins>I didn’t want to card and spin</ins></td></tr>
<tr><td><del>What my mother would spend</del></td><td><ins>What my mother would spin</ins></td></tr>
<tr><td><del>Pam Rabalis</del></td><td><ins>Pam Rabalais</ins></td></tr>
<tr><td><del>Abbeville Meriodional</del></td><td><ins><em>Abbeville Meridional</em></ins></td></tr>
</tbody>
</table>
<ul><li>Speaker labels in bold on their own paragraphs, a dozen small transcript fixes and the brackets made whole; the full list is in the theme’s docs/special-exhibition-corrections/woven.md.
</li></ul>
<h3>To verify</h3>
<ul><li>Gladys Clark’s interviewer: the old source line says Maida Bergeron, its transcript Maida Owens.
</li><li>Settled by the <a href="https://lib.lsu.edu/24/08/29/fallexhibition">2024 press release</a>: the cover year, the exhibition in Hill Memorial Library (September 23–December 13, 2024) it belonged to, its organizers for the credit line, and the portrait’s caption (towels, c. 1980, not placemats).
</li><li>Left as heard: “little pin offers”, “Mrs. Dickie Daspitt”, “Mr. Isaac Hank”, and Louise Olivier “from Grand Coteau” (the finding aid says Arnaudville).
</li></ul>
<h3>New wording to check</h3>
<ul><li>The introduction, the credit line, both biographies, both text plates, the clip titles, the lead caption and the alt text.
</li></ul>
HTML),
]);

$section('British Voices from South Asia', [
  $text(NULL, <<<'HTML'
<p>Built at <a href="/v2/special/exhibitions/british-voices">/v2/special/exhibitions/british-voices</a>, not published yet.</p>
<p>Exhibition: British Voices from South Asia, held in Hill Memorial Library, April 8 to August 6, 1996, curated and edited by Rosan Augusta Jordan and Frank de Caro, marking the T. Harry Williams Center for Oral History’s acquisition of their interviews with British people who lived and worked in India before Independence.<br>Old site: the 1996 web version at /special/exhibits/india/, copied to thirteen Showcase pages under /BritishVoices: an Introduction, six history sections and six pages of interview excerpts.</p>
<h3>Changed on the page</h3>
<ul><li>Thirteen galleries, all walls with a lead picture. Each history section is followed by its own interview excerpts (the old site kept them as six pages at the end).
</li><li>History sections: the interviewees’ quotations open each gallery; the essay is a text plate; every picture is an entry with its 1996 caption and the words that followed it. Pictures that shared a caption are one entry each, as an image group.
</li><li>Interview galleries: 42 text plates, each a few speakers’ excerpts in the old order, under the old pages’ own topic headings as sub-galleries.
</li><li>Pictures: the 103 JPEGs of the 1996 site, up to 600 px. No larger scans on the R: drive, in the Louisiana Digital Library or in the Wayback Machine; most of the objects were anonymous loans in 1996.
</li></ul>
<h3>Corrected</h3>
<table>
<thead><tr><th scope="col">Before</th><th scope="col">After</th></tr></thead>
<tbody>
<tr><td><del>on July 10, 1947</del></td><td><ins>on August 14 and 15, 1947</ins></td></tr>
<tr><td><del>Samuel Hewitt, Samuel Hewett</del></td><td><ins>Samuel Howitt</ins></td></tr>
<tr><td><del>Mortimer Menpe7s</del></td><td><ins>Mortimer Menpes</ins></td></tr>
<tr><td><del>19xx</del></td><td><ins>1924</ins> <em>the British Empire Exhibition, Wembley</em></td></tr>
<tr><td><del>Byderabad</del></td><td><ins>Hyderabad</ins></td></tr>
</tbody>
</table>
<ul><li>The Benares and Calcutta burning ghat postcards had each other’s captions, and one caption held two pictures; both are fixed.
</li><li>Left out: the second half of the old No India to Go To interviews page, which repeated The Lure of the East word for word, and a caption for a picture that isn’t there.
</li><li>The full list, with small typos, is in the theme’s docs/special-exhibition-corrections/british-voices.md.
</li></ul>
<h3>To verify</h3>
<ul><li>“Barely more than fifty years ago” (written in 1996).
</li><li>“Sir Robert Baden-Powell, Bart.” as the author of Pig-Sticking or Hog-Hunting, and “J. Hedway” as an engraver.
</li><li>The interviewees’ names and ranks as the old pages give them.
</li></ul>
<h3>New wording to check</h3>
<ul><li>The credit line and subtitle, the six essay plate headings, the interview plate headings and the 51 summaries, the cover’s object label and the alt text.
</li></ul>
HTML),
]);

$section('Made in America: Selected Imprints from 1776–1826', [
  $text(NULL, <<<'HTML'
<p>Built at <a href="/v2/special/exhibitions/made-in-america">/v2/special/exhibitions/made-in-america</a>, not published yet.</p>
<p>Exhibition: Made in America: Selected Imprints from 1776–1826, for the nation’s 250th anniversary, in Hill Memorial Library from September 8, 2026, through the fall semester. Curated by Leah Wood Jewett, with text by Brandon Layton, John D. Miles and Lauren Coats; scans by Gabe Harrell.<br>Old site: one announcement page, /260908/madeinamerica, with three paragraphs and two object labels.</p>
<h3>Changed on the page</h3>
<ul><li>The text comes from the announcement and from the exhibition’s two panels, Introduction (Brandon Layton’s essay, Thomas Paine, John D. Miles’s Benjamin Franklin) and Printing &amp; Printers (Overview, Positions, Isaiah Thomas, Mathew Carey, Benjamin Levy), read from the panel files in the exhibition’s working folder on the R: drive.
</li><li>Four galleries, each a wall with a lead picture: Introduction (the panel essay as seven text plates, with Paine, Franklin and two objects between them), Printing and Printers, Louisiana, and Natural History and Science. The plate titles are new; each plate’s summary is one of the panel’s own sentences where one fits.
</li><li>Pictures: the announcement had two, at 350px. All 28 on the new page are the Digitization Lab’s 2026 scans for the exhibition (up to 29,000px), reduced to 2,560px: Bigelow’s tulip poplar (the cover) and bloodroot, the Louisiana Memorial newspaper of 1804, <em>The Constitutionalist</em> of 1811 with its report of the German Coast uprising, Eaton’s Erie Canal survey, Franklin’s Gulf Stream chart, Isaiah Thomas’s colophon, <em>Charlotte</em> printed for Mathew Carey, Carey’s list of books, Levy’s <em>Price-Current</em>, Moreau de Saint-Méry’s <em>Description</em>, Darby’s map, Jefferson’s batture <em>Proceedings</em>, the Battle of New Orleans print, Wilson, Say, Bartram, Dorsey and Coxe’s telegraph.
</li></ul>
<h3>Corrected</h3>
<table>
<thead><tr><th scope="col">Before</th><th scope="col">After</th></tr></thead>
<tbody>
<tr><td><del>Hiberian Journal</del></td><td><ins><em>Hibernian Journal</em></ins></td></tr>
<tr><td><del>James Fennimore Cooper</del></td><td><ins>James Fenimore Cooper</ins></td></tr>
<tr><td><del>Phyllis Wheatley</del></td><td><ins>Phillis Wheatley</ins></td></tr>
<tr><td><del>returning to the United States 1785</del></td><td><ins>returning to the United States in 1785</ins></td></tr>
<tr><td><del>Darby published the map following the War of 1812 by John Melish.</del></td><td><ins>The map was published following the War of 1812 by John Melish.</ins></td></tr>
</tbody>
</table>
<ul><li>“travelled” became “traveled”, number ranges take en dashes, and the type note says it describes the text in Hill Memorial Library. The full list is in the theme’s docs/special-exhibition-corrections/made-in-america.md.
</li></ul>
<h3>To verify</h3>
<ul><li>Left as written: Isaiah Thomas riding “on April 15th” (the ride was April 18, 1775); Webster’s “first American dictionary in 1783” (1783 is his speller); Franklin as “the consummate 19th-century man of letters”; Paine “making wire stays for sails”.
</li><li>Which newspaper printed the Louisiana Memorial (the scan has no masthead; August 1804), which book Isaiah Thomas’s 1788 colophon ends, and which of the two 1816 Darby maps is on display.
</li><li>Call numbers the catalog search didn’t find: Wilson, Dorsey, the Battle of New Orleans print, the Memorial newspaper and the <em>Price-Current</em>.
</li><li>The panels’ suggested reading list (a QR code) isn’t on the page; the list isn’t in the working folder.
</li></ul>
<h3>New wording to check</h3>
<ul><li>The gallery titles Louisiana and Natural History and Science, every plate title and summary, every object caption except the Bigelow and Darby labels, the four lead captions, the cover label and the alt text.
</li></ul>
HTML),
]);

$section('New from Old Natchez', [
  $text(NULL, <<<'HTML'
<p>Built at <a href="/v2/special/exhibitions/natchez">/v2/special/exhibitions/natchez</a>, not published yet.</p>
<p>Exhibition: New from Old Natchez, manuscripts about the Natchez area recently acquired by LSU Libraries Special Collections, shown at the Historic Natchez Foundation from February to August 2002 during the Historic Natchez Conference. Texts by Tara Zachary, Assistant Curator for Manuscripts.<br>Old site: the Showcase pages /natchez/introduction and nodes 290–298 (eight collections and the bibliography), whose Image and Transcript links go to the 2002 files. The text is from the Showcase pages, the transcriptions from the 2002 files.</p>
<h3>Changed on the page</h3>
<ul><li>Ten galleries, all walls with a lead picture: Introduction; the eight collections (Conner, Farrar, Hunt, McMurran-Austen, Muggah-Glover-Guyther, Peirce-Haralson-Rumble, Schwartz, Stewart); About the Exhibition (the Louisiana and Lower Mississippi Valley Collections, the credits and the bibliography).
</li><li>Each collection opens with text plates on the family and the papers; the Schwartz note on the Federal occupation is a plate of its own, Natchez under occupation. Each numbered item is an entry with a short title: its pages, turned in the object view, its note and its transcription. Rebecca Minor’s two letters, one item on the old page, are two entries.
</li><li>Pictures: 77, each the best copy found. Most are the 2002 exhibition’s own 300 dpi scans on the R: drive (EXHIB_Natchez Exhibit Images - 2002), about twice the old web size. Two McMurran letters come from the Louisiana Digital Library at full length (12 and 4 pages, where the old site showed 9 and 3 images); three McMurran letters are only in the old web images. The cover and two Introduction tiles are new crops from the scrapbook scans: the 1913 baptism under the hill and La Belle Talton.
</li><li>The 2002 contact details (e-mail, phone, the Foundation’s address) are gone; the physical exhibition is in the credit line.
</li></ul>
<h3>Corrected</h3>
<table>
<thead><tr><th scope="col">Before</th><th scope="col">After</th></tr></thead>
<tbody>
<tr><td><del>January 17, 1817</del></td><td><ins>January 29, 1817</ins> <em>Israel Loring’s letter, dated “29th Jany 1817”</em></td></tr>
<tr><td><del>Zachary’s Taylor’s nomination</del></td><td><ins>Zachary Taylor’s nomination</ins></td></tr>
<tr><td><del>J.W. Alfvord</del></td><td><ins>J.W. Alvord</ins></td></tr>
<tr><td><del>A letter … give an account</del></td><td><ins>gives an account</ins></td></tr>
<tr><td><del>Pierce-Haralson-Rumble</del></td><td><ins>Peirce-Haralson-Rumble</ins> <em>the Introduction</em></td></tr>
<tr><td><del>as new member of the elite</del></td><td><ins>as a new member of the elite</ins></td></tr>
<tr><td><del>Cartes de visites</del></td><td><ins>Cartes de visite</ins></td></tr>
<tr><td><del>teachers salaries</del></td><td><ins>teachers’ salaries</ins></td></tr>
</tbody>
</table>
<ul><li>Small fixes in “the John T. McMurran Sr.’s death”, “(d.1899) … Md,”, “p. 64-74” and the Harris citation; curly quotes and en dashes in ranges.
</li><li>Transcriptions: 20 characters the old files had lost in the Minor and Rumble letters are restored from context as quotation marks or dashes.
</li><li>The full list is in the theme’s docs/special-exhibition-corrections/natchez.md.
</li></ul>
<h3>To verify</h3>
<p>Left as written:</p>
<ul><li>Alie McMurran’s November 1856 letter has no transcription: the old file stops after its first line, and neither R: nor the LDL has one. The Lovell and Brady transcriptions end before the letters do, as on the old site.
</li><li>Mary Elizabeth McMurran is “(1835–1861)” but died “in 1864” in the next paragraph.
</li><li>The scrapbook is dated “ca. 1898–1903”, but holds photographs of 1905–1906 and ca. 1913.
</li><li>McCrery, MacCrerys and Macrery: three spellings of one family.
</li><li>The Schwartz collection is “Papers” in its heading and “J.C. Schwartz Records” in the Introduction.
</li></ul>
<h3>New wording to check</h3>
<ul><li>The subtitle (“Manuscripts recently acquired by LSU Special Collections”), the credit line and the physical-exhibition note.
</li><li>The entry and plate titles, the plates’ Summaries, the Introduction’s three tile notes, the captions, the cover’s object label and the alt text for every picture.
</li></ul>
HTML),
]);

$section('From Red Stick to River Capital: Three Centuries of Baton Rouge History', [
  $text(NULL, <<<'HTML'
<p>Built at <a href="/v2/special/exhibitions/brhistory">/v2/special/exhibitions/brhistory</a>, not published yet.</p>
<p>Exhibition: From Red Stick to River Capital: Three Centuries of Baton Rouge History, shown in Hill Memorial Library, March 8 – July 2, 1999, curated by V. Faye Phillips, with materials from the Louisiana and Lower Mississippi Valley Collections and University Archives.<br>Old site: the 1999 static pages at /sites/all/files/sc/exhibitions/e-exhibits/redstick, copied to fourteen Showcase pages under /brhistory. The text is taken from the Showcase pages and checked against the 1999 pages.</p>
<h3>Changed on the page</h3>
<ul><li>Fourteen galleries, one per old page: Introduction, the twelve cases (Native Americans and Colonial Origins through City Politics) and Other Photographs.
</li><li>Every gallery is a wall with a lead picture. The long text is divided into text plates between the pictures; the text is unchanged except for the corrections below, and the plate titles and summaries are new.
</li><li>Each case ends with an “In the case” plate listing everything shown in 1999, pictured here or not. Other Photographs ends with “Not pictured”.
</li><li>Pictures: the old pages had about 40 small images (250–700px). Where the Louisiana Digital Library holds the same item, or the same view, the new page uses the LDL master instead (rendered to 2,560px at most); the rest are the 1999 site’s own files, which are larger than the Showcase copies. Six pictures are new, each tied to something on the page: the Lytle view of Baton Rouge after the 1862 attack, the Lafayette Street streetcar, Hill Memorial Library in 1905, the Tunnard carriage factory, Lora Hinton (in place of his letterman plaque), and the Standard Oil postcard and 1904 Capitol postcard the case lists named but didn’t picture.
</li><li>Lead pictures: every gallery opens on an LDL master, mostly from Andrew D. Lytle’s Baton Rouge photographs. Thirteen are 720p or larger (1,500 × 1,221px for the Pintado plan, 2,560px wide for the rest) and fill the screen. Histories of Baton Rouge opens on Lytle’s 1861 Front Street panorama, which exists only at 1,000 × 382px; nothing larger shows the old riverfront, so it is the best lead there is, and “Show whole image” is ticked: it is shown whole over a blurred copy of itself instead of enlarged.
</li><li>The cover is Lytle’s State Capitol (lsu-sc-p15140coll12:267), 1,827 × 2,560px, so “Frame the cover” is left off. The script frames any cover, and shows whole any lead, under 720p (long side under 1,280px or short side under 720px).
</li><li>Credits move to the end of the Introduction, with the Louisiana Endowment for the Humanities.
</li></ul>
<h3>Where the pictures came from</h3>
<p>Searched for rescans:</p>
<ul><li><code>R:\SpecialCollections\Exhibitions\Completed Exhibitions</code>: EXHIB_Portrait_of_a_River_City_GANDY and “EXHIB_Portraits of a River City _ Gandy 2011” are Natchez material (the Gandy photographs), not Baton Rouge; EXHIB_Andrew_D_Lytle_Baton_Rouge_2008 holds that exhibition’s graphics and labels only, no scans; “EXHIB_We Built This City” has none of the 1999 items. Nothing there was used.
</li><li>The Louisiana Digital Library: Andrew D. Lytle’s Baton Rouge Photograph Collection, the LSU Libraries Postcard Collections, the University Archives Photographs Collection, the Pintado Papers, Fonville Winans’s aerial views, the William Waller Survey Collection and Historic Images of Baton Rouge. Matched by title and by comparing the pictures. A postcard’s or a photograph’s record is the compound object; the front is the child named below.
</li></ul>
<table>
<thead><tr><th scope="col">Picture</th><th scope="col">Source</th></tr></thead>
<tbody>
<tr><td>lytle-state-capitol.jpg (cover)</td><td>LDL lsu-sc-p15140coll12:267</td></tr>
<tr><td>lytle-main-street-high-water.jpg</td><td>LDL lsu-sc-p15140coll12:689</td></tr>
<tr><td>pintado-beauregard-1799.jpg</td><td>LDL lsu-sc-pintado:1455</td></tr>
<tr><td>gayoso-land-grant-1797.jpg</td><td>1999 site, case01a.jpg (960px); no LDL copy found</td></tr>
<tr><td>lytle-j-m-white.jpg</td><td>LDL lsu-sc-p15140coll12:461</td></tr>
<tr><td>lytle-convict-levee.jpg</td><td>LDL lsu-sc-p15140coll12:108 (1,000px)</td></tr>
<tr><td>lytle-federal-encampment.jpg</td><td>LDL lsu-sc-p15140coll12:647, same view as the old armycamp.jpg</td></tr>
<tr><td>lytle-after-attack-1862.jpg</td><td>LDL lsu-sc-p15140coll12:40 (1,000px); added</td></tr>
<tr><td>baton-rouge-dollar-1.jpg</td><td>1999 site, case04a.jpg (498px)</td></tr>
<tr><td>baton-rouge-dollar-2.jpg</td><td>1999 site, case04b.jpg (501px); on the 1999 page, left off the Showcase page</td></tr>
<tr><td>lytle-officers-in-camp.jpg</td><td>LDL lsu-sc-p15140coll12:651, same print as the old soldiers.jpg</td></tr>
<tr><td>lytle-firemens-parade.jpg</td><td>LDL lsu-sc-p15140coll12:718</td></tr>
<tr><td>postcard-st-josephs-convent.jpg</td><td>LDL lsu-sc-p16313coll10:1432 (front :1433), same card as the old case03a.jpg</td></tr>
<tr><td>postcard-high-school.jpg</td><td>LDL lsu-sc-p16313coll10:628 (front :629), same card as the old case05b.jpg</td></tr>
<tr><td>dance-card-front.jpg</td><td>1999 site, case03df.jpg (376px)</td></tr>
<tr><td>dance-card-back.jpg</td><td>1999 site, case03db.jpg (378px)</td></tr>
<tr><td>postcard-masonic-temple.jpg</td><td>LDL lsu-sc-p16313coll10:886 (front :887), same card as the old case03b.jpg</td></tr>
<tr><td>fire-company-notice.jpg</td><td>1999 site, case03e.jpg (383px)</td></tr>
<tr><td>playbill-academy-hall-1864.jpg</td><td>1999 site, case03c.jpg (409px)</td></tr>
<tr><td>lytle-texas-pacific-office.jpg</td><td>LDL lsu-sc-p15140coll12:573</td></tr>
<tr><td>postcard-standard-oil.jpg</td><td>LDL lsu-sc-p16313coll10:1747 (front :1748); listed in the case, not pictured in 1999</td></tr>
<tr><td>fresh-water-harbors.jpg</td><td>1999 site, case05c.jpg (458px)</td></tr>
<tr><td>railroad-stock-certificate-1867.jpg</td><td>1999 site, case05e.jpg (587px)</td></tr>
<tr><td>lytle-streetcar-lafayette.jpg</td><td>LDL lsu-sc-p15140coll12:140 (1,000px); added</td></tr>
<tr><td>aviation-meeting-1911.jpg</td><td>1999 site, case05d.jpg (693px)</td></tr>
<tr><td>ua-style-show-1956.jpg</td><td>LDL lsu-ua-uap:1632 (front :1630)</td></tr>
<tr><td>female-institute-1837.jpg</td><td>1999 site, case06b.jpg (617px)</td></tr>
<tr><td>comus-edic.jpg</td><td>1999 site, case06a.jpg (696px)</td></tr>
<tr><td>winans-aerial-1947.jpg</td><td>LDL lsu-sc-p15140coll46:23</td></tr>
<tr><td>latour-plano-1806.jpg</td><td>LDL lsu-sc-p16313coll57:130</td></tr>
<tr><td>postcard-southern-university.jpg</td><td>LDL lsu-sc-p16313coll10:988 (front :989)</td></tr>
<tr><td>bill-of-sale-1844.jpg</td><td>1999 site, case08c.jpg (566px)</td></tr>
<tr><td>longwood-plantation-ad.jpg</td><td>1999 site, case08b.jpg (585px)</td></tr>
<tr><td>ua-lora-hinton.jpg</td><td>LDL lsu-ua-uap:2159; the case had his letterman plaque</td></tr>
<tr><td>lytle-reymond-store.jpg</td><td>LDL lsu-sc-p15140coll12:468</td></tr>
<tr><td>tunnard-carriage-factory.jpg</td><td>LDL lsu-sc-brt:13; added (W. H. Tunnard of Case 3 was of this family)</td></tr>
<tr><td>lytle-sugar-refinery.jpg</td><td>LDL lsu-sc-p15140coll12:39 (1,000px)</td></tr>
<tr><td>lytle-front-street-1861.jpg</td><td>LDL lsu-sc-p15140coll12:690 (1,000px), shown whole</td></tr>
<tr><td>lytle-cadets-pentagon.jpg</td><td>LDL lsu-sc-p15140coll12:232</td></tr>
<tr><td>ua-boyd-dedication-1926.jpg</td><td>LDL lsu-ua-uap:1344 (front :1342)</td></tr>
<tr><td>lsu-dedication-program-1926.jpg</td><td>1999 site, case11b.jpg (404px)</td></tr>
<tr><td>ua-stadium-postcard.jpg</td><td>LDL lsu-ua-uap:1362 (front :1360), same card as the old case11a.jpg</td></tr>
<tr><td>lytle-hill-memorial-1905.jpg</td><td>LDL lsu-sc-p15140coll12:194 (1,000px); added</td></tr>
<tr><td>lsu-calendar-1913.jpg</td><td>1999 site, case11c.jpg (601px)</td></tr>
<tr><td>lytle-capitol-after-fire-1863.jpg</td><td>LDL lsu-sc-p15140coll12:265</td></tr>
<tr><td>ua-huey-long-funeral.jpg</td><td>LDL lsu-ua-uap:1674 (front :1672); the case had a photograph of the funeral flowers</td></tr>
<tr><td>earl-long.jpg</td><td>1999 site, case12a.jpg (699px)</td></tr>
<tr><td>postcard-state-capitol-1904.jpg</td><td>LDL lsu-sc-p16313coll10:1495 (front :1496); listed in the case</td></tr>
<tr><td>lytle-national-cemetery-rows.jpg</td><td>LDL lsu-sc-p15140coll12:37</td></tr>
<tr><td>lytle-national-cemetery.jpg</td><td>LDL lsu-sc-p15140coll12:754, same print as the old cemetery.jpg</td></tr>
<tr><td>gas-powered-tractor.jpg</td><td>1999 site, tractor.jpg (696px)</td></tr>
<tr><td>cars-on-capitol-steps.jpg</td><td>1999 site, cars.jpg (683px)</td></tr>
<tr><td>webb-moss-gin.jpg</td><td>1999 site, mossgin.jpg (686px)</td></tr>
<tr><td>bus-boycott-1953.jpg</td><td>1999 site, boycott.jpg (368px)</td></tr>
<tr><td>orene-muse-billboard.jpg</td><td>1999 site, register.jpg (486px)</td></tr>
<tr><td>peace-rally-1970.jpg</td><td>1999 site, protest.jpg (658px)</td></tr>
<tr><td>steele-burden-1993.jpg</td><td>1999 site, steele.jpg (554px)</td></tr>
<tr><td>rural-life-museum-1995.jpg</td><td>1999 site, statue.jpg (704px)</td></tr>
</tbody>
</table>
<h3>Corrected</h3>
<table>
<thead><tr><th scope="col">Before</th><th scope="col">After</th></tr></thead>
<tbody>
<tr><td><del>Americans residents</del></td><td><ins>American residents</ins></td></tr>
<tr><td><del>“red stick” baton rouge</del></td><td><ins>“red stick”—<em>baton rouge</em>—</ins></td></tr>
<tr><td><del>as shown by a the</del></td><td><ins>as shown by the</ins></td></tr>
<tr><td><del>whose log book is shown at left</del></td><td><ins>was in the exhibition</ins></td></tr>
<tr><td><del>and forming the Washington Fire Company</del></td><td><ins>forming the Washington Fire Company</ins></td></tr>
<tr><td><del>In 1997 by the … cited</del></td><td><ins>In 1997 the … cited</ins></td></tr>
<tr><td><del>Advocate,could</del></td><td><ins>Advocate, could</ins></td></tr>
<tr><td><del>Blakeman &amp; law</del></td><td><ins>Blakeman &amp; Law</ins></td></tr>
<tr><td><del>Provost Marshall’s</del></td><td><ins>Provost Marshal’s</ins></td></tr>
<tr><td><del>Lyndon Bains Johnson</del></td><td><ins>Lyndon Baines Johnson</ins></td></tr>
<tr><td><del>Curated</del></td><td><ins>curated</ins> <em>mid-sentence</em></td></tr>
<tr><td><del>National Register of Historic Buildings</del></td><td><ins>National Register of Historic Places</ins></td></tr>
</tbody>
</table>
<ul><li>“In 1706 the Terrebonne and Lafourche Parishes.” (garbled in 1999 too) → “In 1706 the Houmas moved south, and their descendants live today in Terrebonne and Lafourche Parishes.” This is a reconstruction; see To verify.
</li><li>Em dashes restored: “war—civilian hardships”, “nineties—a city”, “Standard Oil—a stance”
</li><li>“Freed- Persons” → “Freed-Persons”; “African- American” → “African-American”; “African-Americans students” → “African-American students”
</li><li>“recession-proof, ” quote spacing
</li><li>In captions: “Musuem” → “Museum”; “the original the landscaping” → “the original landscaping”
</li><li>Histories of Baton Rouge: a paragraph printed twice is printed once.
</li><li>Links to the 1999 image files inside the text are taken out (the pictures are on the wall).
</li><li>The dead Louisiana Endowment for the Humanities link now goes to https://www.leh.org/.
</li><li>Curly quotes and apostrophes, en dashes in year ranges, ellipses.
</li><li>“Items listed below…” and the “Interpretive Text:” labels are dropped; the plates do their work.
</li></ul>
<h3>To verify</h3>
<p>Left as written:</p>
<ul><li>The Houmas sentence above: what the 1999 text meant to say.
</li><li>David F. Boyd “served from 1870 to 1880”, then Thomas Boyd “1896 to 1927”: a gap, and the dates of both presidencies.
</li><li>The quotation from the Favrot pageant has no closing quotation mark in 1999; where it ends isn’t clear.
</li><li>“LSU, founded in 1859” (the Seminary opened in 1860).
</li><li>Hill Memorial Library “originally constructed in 1925”, beside Lytle’s photograph of the 1905 Hill on the old downtown campus.
</li><li>Figures as of 1999: the population of 231,000, Southern’s 16,000 students, the “139-year history”.
</li><li>Pintado’s Zayalo de Lemos plan, named in Case 1, is not pictured (no LDL copy found).
</li></ul>
<h3>New wording to check</h3>
<ul><li>The credit line.
</li><li>The plate titles and summaries.
</li><li>The captions and alt text, written from each item’s LDL record or the 1999 label.
</li><li>The lead choices, and the added pictures (Hinton, the Tunnard factory, the streetcar, Hill 1905, the 1862 view).
</li></ul>
HTML),
]);

$section('Creole Echoes: The Francophone Music and Literature of Nineteenth-Century New Orleans', [
  $text(NULL, <<<'HTML'
<p>Built at <a href="/v2/special/exhibitions/creole">/v2/special/exhibitions/creole</a>, not published yet.</p>
<p>Exhibition: Résonances créoles / Creole Echoes, Hill Memorial Library, August 20 – November 3, 2001, curated by Frédérique Spill and Jean-Marc Allard Duplantier, with an introduction by Salwa Nacouzi.<br>Old site: the Showcase pages under /creole (introduction, case1–case20, three biographies, the lesson plans, questions and credits). The French version under /creole/fr is not migrated.</p>
<h3>Changed on the page</h3>
<ul><li>Seventeen galleries, all walls with a lead picture: Introduction, the twenty cases (grouped where the old site split one subject over several pages: The Doctor, the Priest and the Dandy; Beyond the “Belle Créole”; Crossing the Musical Color Line; Opera in New Orleans) and For Teachers, which takes in the letter to educators, the three lesson plans and the Questions for Comprehension.
</li><li>Each gallery opens with a text plate, a heading and a summary from the case’s own text; the long biographies are plates of their own. Quotations set apart in italics are block quotes, and “See:” lines are citations.
</li><li>Pictures: 147. Eight are new masters from the Louisiana Digital Library: four George François Mugnier stereographs, shown as whole cards (No. 374 is the cover; Nos. 375 and 418 lead Introduction and The Creole Family), and four items from the Sidonie de la Houssaye Papers. The other 139 are the 2001 images at about 300px; there are no larger copies on the R: drive or in the LDL.
</li><li>Leads: four galleries open on an LDL master of 720p or more and fill the screen (Beyond the “Belle Créole” now on the postcard of de la Houssaye’s home, The Creole Family on Mugnier’s No. 418). The other thirteen have only 2001 images, so their leads have “Show whole image” ticked: shown whole over a blurred wash, not enlarged. The cover is large enough, so it is not framed.
</li><li>Free People of Color in Louisiana covers some of the same people (Barès, Desdunes, Lanusse, Roudanez); the two share no pictures.
</li></ul>
<h3>Corrected</h3>
<table>
<thead><tr><th scope="col">Before</th><th scope="col">After</th></tr></thead>
<tbody>
<tr><td><del>a perineal favorite</del></td><td><ins>a perennial favorite</ins></td></tr>
<tr><td><del>Pierre Delcour</del></td><td><ins>Pierre Dalcour</ins></td></tr>
<tr><td><del>Frédérique Chopin</del></td><td><ins>Frédéric Chopin</ins></td></tr>
<tr><td><del>cause of back people</del></td><td><ins>cause of black people</ins></td></tr>
<tr><td><del>Nantes then to Renne</del></td><td><ins>Nantes then to Rennes</ins></td></tr>
<tr><td><del>(New Orleans, 1972)</del></td><td><ins>(New Orleans, 1872)</ins> <em>a caption</em></td></tr>
<tr><td><del>Peychaus &amp; Garcia, 1976</del></td><td><ins>Peychaud &amp; Garcia, 1876</ins> <em>a caption</em></td></tr>
<tr><td><del>Gwendolin Midlo Hall</del></td><td><ins>Gwendolyn Midlo Hall</ins> <em>Lesson 1</em></td></tr>
</tbody>
</table>
<ul><li>About 40 more typos in the text, captions and lessons (Tabacco, Cemetary, L’Ouverature, Craegus, McIlheney and others), italics that started or stopped a letter off, and book and newspaper titles put in italics; the full list is in the theme’s docs/special-exhibition-corrections/creole.md.
</li></ul>
<h3>Links</h3>
<ul><li>The lesson plans keep The Hermitage, the National Park Service’s Chalmette Battlefield and All Things Cherokee. Links that no longer work (the Louisiana State Museum’s and the Secretary of State’s old sites, HistoryNet, Hillsdale College, a GeoCities page) and the lessons’ links to other exhibition pages are gone.
</li><li>The lessons and questions use the galleries’ new names.
</li></ul>
<h3>To verify</h3>
<ul><li>“the 1764 transfer” of Louisiana to Spain (ceded 1762, completed 1769).
</li><li>Sarah Bernhardt called a “singer” (she was an actress).
</li><li>L’Athénée louisianais founded in 1875, while the declaration shown is dated 1882.
</li><li>“beyond the confident veneer”, and Dear Educator’s mention of links in the lesson plans, some of which are gone.
</li></ul>
<h3>New wording to check</h3>
<ul><li>Every plate title and summary, the picture titles, the alt text, the cover label, the caption for the five Mugnier stereographs and the summaries of the lessons.
</li></ul>
HTML),
]);

$section('The Baton Rouge Bus Boycott', [
  $text(NULL, <<<'HTML'
<p>Built at <a href="/v2/oralhistory/exhibitions/boycott">/v2/oralhistory/exhibitions/boycott</a> (/v2/special/exhibitions/boycott redirects there), not published yet.</p>
<p>Exhibition: The Baton Rouge Bus Boycott, an online exhibition of the T. Harry Williams Center for Oral History, made in summer 1998 by McKinley High School students (guided by LaVada U. Taylor) and the LSU class EDCI 5880 (Petra Munro and Pamela Dean), revised in 2002 by Mary Price and Matt Mullenix.<br>Old site: the Showcase pages /boycott/introduction and nodes 284–287, linking to the 2002 static site for the clips, Rev. Jemison’s story and three student interviews. The text is from the Showcase pages, checked against the static pages.</p>
<h3>Changed on the page</h3>
<ul><li>Four galleries, all walls with a lead picture: Chronology, 1950–1955 (19 dated wall labels and the strike’s newspaper headline); Background (Mary Price’s essay as five text plates between the eleven free ride photographs and three gas stations); The People (eight narrators, each a portrait, clip, transcript, role and biography; Johnnie A. Jones’s portrait and biography; the three student interviews as text plates); Our Thanks.
</li><li>Clips: the eight .wav excerpts as .m4a at −16 LUFS, each transcript checked against its recording, with read-along timings. Rev. Jemison’s story page and its two excerpts are part of his entry.
</li><li>Pictures: no larger copies were found on the R: drive or in the Louisiana Digital Library (the LDL has the interviews, not the photographs), so each is the old image, cropped to the photograph. The cover is the clean “Free Ride” original of the faded banner the Background page used. The strike headline and McKinley High School come from Integrating LSU.
</li><li>Six biographies link to the full interviews in the Louisiana Digital Library.
</li><li>The photo copyright warning and the dead interview abstract link are gone.
</li></ul>
<h3>Corrected</h3>
<table>
<thead><tr><th scope="col">Before</th><th scope="col">After</th></tr></thead>
<tbody>
<tr><td><del>married since 19100</del></td><td><ins>married since 1950</ins> <em>Isadore Tansil, from the 2002 page</em></td></tr>
<tr><td><del>What lead me to get involved</del></td><td><ins>What led me to get involved</ins> <em>Willis Reed, as he says it</em></td></tr>
<tr><td><del>what became know as the Baton Rouge Buss Boycott</del></td><td><ins>what became known as the Baton Rouge Bus Boycott</ins></td></tr>
<tr><td><del>Reverend Jemison said told the policeman</del></td><td><ins>Reverend Jemison told the policeman</ins></td></tr>
<tr><td><del>gaurd · bodygaurd · Reverened</del></td><td><ins>guard · bodyguard · Reverend</ins></td></tr>
<tr><td><del>a footsoldier patroling</del></td><td><ins>a foot soldier patrolling</ins></td></tr>
<tr><td><del>Bus driver “man handles” black woman rider</del></td><td><ins>A bus driver manhandles a black woman rider</ins></td></tr>
<tr><td><del>Jessie Webb</del></td><td><ins>Jesse Webb</ins></td></tr>
<tr><td><del>Mr. Jonnie A. Jones</del></td><td><ins>Johnnie A. Jones</ins></td></tr>
<tr><td><del>Erin Porch · Rahshada Jenkins</del></td><td><ins>Erin Porche · Rashada Jenkins</ins> <em>as in the LDL</em></td></tr>
<tr><td><del>On 19 June 1953</del></td><td><ins>On June 19, 1953</ins></td></tr>
</tbody>
</table>
<ul><li>About 40 small fixes in the three student transcripts (Scotlandville, Rougon, picket, Piccadilly and others), and curly quotes, dashes and spaced ellipses.
</li><li>The full list is in the theme’s docs/special-exhibition-corrections/boycott.md.
</li></ul>
<h3>To verify</h3>
<p>Left as written:</p>
<ul><li>When the boycott ended: called off June 23 with Ordinance 251 on June 24 (Chronology), ended June 24 (Background), June 26 (Integrating LSU).
</li><li>Who announced it on WLCS: Raymond Scott alone, Jemison and Scott, or Reed and Scott, depending on the page.
</li><li>Ernest Ritchie or Richie (Integrating LSU), and whether the gas station photographs are his or Horatio Thompson’s.
</li><li>The years of the interviews other than Jemison’s (1995) and Anderson’s (1998).
</li><li>Laborde’s “Dr. Jemison [sic]”; Robinson’s and Batiste’s mothers’ names, which differ from the LDL; a question missing from Robinson’s interview; Batiste’s “Julius Bond”; Courtney Zachary or Zachery.
</li></ul>
<h3>New wording to check</h3>
<ul><li>The subtitle (“A Recaptured Past”) and credit line, the Chronology headings, the plate titles and Summaries, the picture titles and captions, the clip titles and introductions, the narrators’ roles, the lead captions and the alt text for every picture.
</li></ul>
HTML),
]);

$section('Blue and Gray for Boys and Girls', [
  $text(NULL, <<<'HTML'
<p>Built at <a href="/v2/special/exhibitions/blue-and-grey">/v2/special/exhibitions/blue-and-grey</a>, not published yet.</p>
<p>Exhibition: Blue and Gray for Boys and Girls, Civil War books for young people from the Michael Lehman Williamson Collection in Hill Memorial Library, in twelve cases from 1860 to 2001, with author profiles. The online text dates from July 2012; the 2012 introduction is signed by Leah Wood Jewett, Exhibitions Coordinator.<br>Old site: fifteen pages under /BlueandGrey (node/299–313). Cases 1, 2, 4 and 12 and Author Profiles return an error: each save had mis-encoded their characters again, until the pages were many megabytes. Their text comes from the exhibition’s 2012 label files on the R: drive, which match the pages that still open word for word. The old Introduction had no text, so the 2012 wall label is used.</p>
<h3>Changed on the page</h3>
<ul><li>Fifteen galleries, all walls with a lead picture: Introduction, Cases 1–12, Author Profiles and Links.
</li><li>Each case: its wall text as a text plate, with its Sources; its books as tiles, each with its catalog record and the old note; an “Also in the case” plate for books with no picture; and the old photograph of the case. Case 9 had no wall text.
</li><li>Author Profiles: 21 name tiles under Nineteenth century and Twentieth century, each with its source.
</li><li>Pictures: the old pages had a 750px photograph of each case and one small drawing. The 61 covers and 11 illustrations are new, from the exhibition’s 2012 scans on the R: drive (up to 10,000px). Boykin’s Boys and Girls Stories of the War, which LSU has only on microfilm, is Duke University Libraries’ copy from the Internet Archive. None of the books are in the Louisiana Digital Library. Eleven books have no scan anywhere; most can be seen in the case photographs.
</li><li>Cover: General Lee and Santa Claus (1867), with its object label. Every picture used as a cover or lead is 720p or larger, so the cover isn’t framed and no lead has “Show whole image” ticked: they fill the screen.
</li></ul>
<h3>Corrected</h3>
<table>
<thead><tr><th scope="col">Before</th><th scope="col">After</th></tr></thead>
<tbody>
<tr><td><del>Bellock &amp; Co.</del></td><td><ins>Blelock &amp; Co.</ins></td></tr>
<tr><td><del>W. E. B. Dubois</del></td><td><ins>W. E. B. Du Bois</ins></td></tr>
<tr><td><del>Schomberg Center for the Study of Black Culture</del></td><td><ins>Schomburg Center for Research in Black Culture</ins></td></tr>
<tr><td><del>Zienert, Karen</del></td><td><ins>Zeinert, Karen</ins></td></tr>
<tr><td><del>the Newberry Award-winning <em>Across Five Aprils</em></del></td><td><ins><em>Across Five Aprils</em>, a Newbery Honor book</ins></td></tr>
<tr><td><del>in 1950 he claimed the same prize</del></td><td><ins>in 1951</ins> (Carl Sandburg)</td></tr>
<tr><td><del>Fahs … 1990</del></td><td><ins>2001</ins> (Case 7 sources)</td></tr>
<tr><td><del>Matthew Brady</del></td><td><ins>Mathew Brady</ins></td></tr>
</tbody>
</table>
<ul><li>Curly quotes, dashes, titles in italics and call numbers in catalog form (PS1449 .C475 D78).
</li><li>The full list, with small typos, is in the theme’s docs/special-exhibition-corrections/blue-and-grey.md.
</li></ul>
<h3>Links</h3>
<ul><li>Kept: Carol Hurst’s Civil War in Children’s Literature; the Baldwin Library, de Grummond Collection and University of Minnesota at their new addresses; two Merry Coz pages and Dartmouth’s Casting Characters through the Wayback Machine.
</li><li>Dropped: nine links that are dead or now lead only to a home page.
</li></ul>
<h3>To verify</h3>
<ul><li>The year, 2012, and the credit: the case photographs and author sources look older (Case 12 ends in 2001), and the first curator isn’t named.
</li><li>Hannah Courageous’s call number “S 3523 O4711 H36”.
</li><li>“Reissued … see Case 12” for General Lee and Santa Claus and On the Blockade, which Case 12 doesn’t list.
</li><li>Robertson as “Chairman” of the Centennial Commission, born 1930 with no death date; Tate among the “Fugitive Poets” of the 1930s.
</li></ul>
<h3>New wording to check</h3>
<ul><li>The subtitle, credit line, cover label, plate headings, the Introduction’s closing sentence, the “Also in the case” plates, captions and the 86 alt texts.
</li></ul>
HTML),
]);

$section('Sugar at LSU: A Chronology', [
  $text(NULL, <<<'HTML'
<p>Built at <a href="/v2/special/exhibitions/sugar">/v2/special/exhibitions/sugar</a>, not published yet.</p>
<p>Exhibition: Sugar at LSU: A Chronology, LSU Libraries Special Collections, 1995, for the two hundredth anniversary of commercial sugar production in Louisiana. Curated by Christina Riquelmy and Debra Currie, mounted by Emily Robison. Website by Tatiana Shabelnik and Chuck Thomas, with Elaine Smyth; revised in 2002 by Matt Mullenix.<br>Old site: the Showcase pages /sugar/introduction and nodes 275–281 (History to 1700s, The 1800s, 1900s, Today and Tomorrow, Additional Information, Bibliography, Acknowledgements), with 29 pictures at 600px. The text is from the Showcase pages.</p>
<h3>Changed on the page</h3>
<ul><li>Seven galleries, each with a lead picture: Introduction (its text over the lead, with Read more); History to the 1700s; The 1800s; The 1900s; Today and Tomorrow; Also on Display (was Additional Information); About the Exhibition (the credits over the lead, with Read more; the bibliography and the acknowledgements on the wall). All but the Introduction are walls.
</li><li>Cover (December 11, 2026): the American Sugar Cane League’s <em>Bulletin</em> of March 1, 1925, “P.O.J. cane: an important announcement” (Henry C. Minor Estate Partnership Papers, Mss. 1509), also hung in The 1900s. At 444×600 it is framed over a blur of itself. It replaced the 1905 first kettle, which now hangs in History to the 1700s after the West Indies sugar mill.
</li><li>Each of the thirteen cases’ essays is a text plate with a heading and a Summary, its paragraphs unchanged, then the case’s other items as an “Also in case N” list. The case’s pictures hang after it as entries with short titles.
</li><li>Pictures: 36. Ten come from better copies: nine from Louisiana Digital Library masters (the Mugnier glass negative of the levee and refinery, the 1899 laboratory, the 1907 cane harvester, and six items the cases listed but the old site didn’t picture: the 1905 kettle, on the cover until December 11, 2026, the 1926 Audubon Sugar Factory, the 1970 kettle marker, the first seedling of 1907, sugar students in 1902 and the 1899 chemical laboratory), and the Thornton cane derrick from a 2013 exhibition scan on the R: drive. The other 26 are the old 600px files; no rescans were found. Every lead is 1280×720 or larger except Also on Display’s, the old 447×600 man shaping sugar cones, which is shown whole (framed over a blur of itself) rather than enlarged.
</li><li>The text is 1995’s, so the credit line says so, and its “today” and “this century” read in time.
</li></ul>
<h3>Corrected</h3>
<table>
<thead><tr><th scope="col">Before</th><th scope="col">After</th></tr></thead>
<tbody>
<tr><td><del>Etienne de Bore</del></td><td><ins>Étienne de Boré</ins> <em>as on the 1970 marker</em></td></tr>
<tr><td><del>Thorton Cane Storage</del></td><td><ins>Thornton</ins> <em>as written on the photograph</em></td></tr>
<tr><td><del>William G. Taggert</del></td><td><ins>Taggart</ins> <em>as on the 1907 seedling photograph</em></td></tr>
<tr><td><del>Deer, Noel</del></td><td><ins>Deerr, Noel</ins> <em>the bibliography, twice</em></td></tr>
<tr><td><del>frost-resistance, and heartiness</del></td><td><ins>hardiness</ins></td></tr>
<tr><td><del>Solenopsis invecta</del></td><td><ins><em>Solenopsis invicta</em></ins></td></tr>
<tr><td><del>Eutheola rugiceps</del></td><td><ins><em>Euetheola rugiceps</em></ins></td></tr>
<tr><td><del>Sugar-Cane Disease</del></td><td><ins>Sugar-Cane Diseases</ins> <em>Koike’s title</em></td></tr>
<tr><td><del>Debbie Currie</del></td><td><ins>Debra Currie</ins> <em>as in the Acknowledgements</em></td></tr>
<tr><td><del>1500’s, 1700’s, 1790’s</del></td><td><ins>1500s, 1700s, 1790s</ins> <em>every decade</em></td></tr>
</tbody>
</table>
<ul><li>French accents restored in the bibliography and case lists (précis, canne à sucre, raisonné, Neufchâtel, Mémoires, Amérique, Traité, Dutrône, Baumé, Espérance).
</li><li>Small fixes in spacing and punctuation, double hyphens as em dashes, titles in italics, en dashes in ranges; sug9b’s caption no longer links to its own image.
</li><li>The full list is in the theme’s docs/special-exhibition-corrections/sugar.md.
</li></ul>
<h3>To verify</h3>
<p>Left as written:</p>
<ul><li>“Dr. Clayton C. Mooreland”: may be Moreland.
</li><li>The present-tense figures (80,000 new varieties a year, two refineries left after Supreme closed) are 1995’s.
</li><li>Two captions name more views than are pictured: the experiment station with the 1894 laboratory interior, and the plantation replica with its kettles and interior.
</li><li>Photographers’ credits (Jim Zietz, John Wozniak, Joey Quebedeaux, Jeff Hoy) are as the old pages gave them.
</li></ul>
<h3>New wording to check</h3>
<ul><li>The title split (“Sugar at LSU” / “A Chronology”), the credit line and the cover’s object label.
</li><li>The gallery title changes, the plate titles and Summaries, the entry titles, the lead captions, the notes in brackets in the case lists, and the alt text for every picture.
</li></ul>
HTML),
]);

$section('Louisiana for Bibliophiles: A History of Reading in the Bayou State', [
  $text(NULL, <<<'HTML'
<p>Built at <a href="/v2/special/exhibitions/louisiana-for-bibliophiles">/v2/special/exhibitions/louisiana-for-bibliophiles</a>, not published yet.</p>
<p>Exhibition: Louisiana for Bibliophiles, Hill Memorial Library, June–September 2011, opened for the RBMS conference in Baton Rouge; curated by Tara Zachary Laver and Michael Taylor, the online version designed by Rachel Miller.<br>Old site: ten pages under /louisianaforbibliophile (node/113705–113714), with some characters mis-encoded.</p>
<h3>Changed on the page</h3>
<ul><li>The Introduction is the page’s intro. Eight galleries, all walls with a lead picture: Early Days, Creole Authors, African Americans, Women’s Reading and Novels, Practical Reading, Newspapers, Louisiana Libraries, and About the Exhibition (the curators, and the old Index as a plate whose “See …” lines link to the galleries).
</li><li>The text between pictures is 45 text plates, each with a new heading and summary, hung before the pictures it describes; the longest sections are split where the subject turns. Books shown in several pages are one tile that pages through them.
</li><li>Pictures: 58 of the 74 are new copies from the exhibition’s 2011 TIFF scans on the R: drive, cropped as the old pages had them, up to 2,560px (the old pages’ were 1,000px). Huey Long’s Bible is shown whole, the map beside his notes. Sixteen have no scan; the Louisiana Digital Library has none of them either.
</li><li>Cover: the Hill reading room, 1903–1904, with its object label. African Americans’ lead, the Teachers’ Journal cover, is the only picture under 720p (819 × 1,000, no scan), so it is shown whole over a blur of itself; the other leads fill the screen.
</li></ul>
<h3>Corrected</h3>
<table>
<thead><tr><th scope="col">Before</th><th scope="col">After</th></tr></thead>
<tbody>
<tr><td><del>“Read—and share with your neighbors”</del></td><td><ins>“Read, and lend to your Neighbors”</ins> (as printed on Fisher’s pamphlet)</td></tr>
<tr><td><del>Pouponne et Balthazaar</del></td><td><ins>Pouponne et Balthazar</ins></td></tr>
<tr><td><del>appendre le français</del></td><td><ins>apprendre le français</ins> (Cherbonnier)</td></tr>
<tr><td><del>Fenelon’s</del></td><td><ins>Fénelon’s</ins></td></tr>
<tr><td><del>Pointe a la Hache</del></td><td><ins>Pointe à la Hache</ins></td></tr>
<tr><td><del>LLLMVC</del></td><td><ins>LLMVC</ins></td></tr>
<tr><td><del>LOUISiana Digital Library</del></td><td><ins>Louisiana Digital Library</ins></td></tr>
</tbody>
</table>
<ul><li>Three paragraphs that were printed twice (Esther Wright; Sherman’s library, two) appear once.
</li><li>Curly quotes, dashes, accents and titles in italics.
</li><li>The full list is in the theme’s docs/special-exhibition-corrections/louisiana-for-bibliophiles.md, with the source of every picture.
</li></ul>
<h3>To verify</h3>
<ul><li>Henrietta Brock’s source: the caption says the Thirty-Seventh Annual Session (1916); the scan’s folder says thirty-sixth (1915–1916).
</li><li>The Laussat bookplate is signed “Ph. Favrot”; the lead caption names him.
</li><li>The curators’ and helpers’ titles are as of 2011.
</li></ul>
<h3>New wording to check</h3>
<ul><li>The 45 plate headings and summaries, the tiles’ short titles, the cover label and the 74 alt texts.
</li></ul>
HTML),
]);

$section('Where to find each item', [
  $text(NULL, <<<'HTML'
<p>Each picture and interview clip in the Special Collections exhibitions was checked against the Louisiana Digital Library, the LSU Libraries catalog and the finding aids of Special Collections, to say where the item itself can be seen or asked for. 446 items in 12 of the 13 exhibitions now link to where they are held, 481 links in all.</p>
<ul>
<li><strong>Where the links show.</strong> On the page, a picture's caption reads as before. Opened full screen, its source shows under the picture with a View row of links. A picture in an image group with no caption of its own shows the group's caption, links included. An interview clip ends its credit line with a link to the whole interview.</li>
<li><strong>Which links, in this order.</strong> The item's own record in the Louisiana Digital Library; a Louisiana Digital Library search, where the item is there but has no record of its own; the catalog record; the collection's finding aid. Items held by another institution are linked there when they can be.</li>
<li><strong>Sure and likely.</strong> Sure: the record names the same item (title, date, call number or file). Likely: the right book, collection or folder, though the record doesn't name this page or picture. Both were added. Doubtful matches were not added; they come first below, for a curator to decide.</li>
<li><strong>Corrections.</strong> If a link points to the wrong item, edit the caption's last line (or the clip's “Where to hear the whole interview” field) or tell the web team which item and what's wrong.</li>
</ul>
HTML),
  $text('Held back for a decision', <<<'HTML'
<p>41 possible matches were not added to the pages: the record may not be the same item. Please say for each whether to add it.</p>
<h4>AVES</h4>
<ul>
<li>A Monograph of the Trochilidae, or Family of Hummingbirds. London: Published by the author, 1849-1861. 5 volumes. Folio: <a href="/v2/search?q=Monograph%20of%20the%20Trochilidae">Catalog record</a>. <em>catalog has the Supplement (1887, QL696 .T6 G58 FLAT SUPPL., first) and Humming birds 1849-1858 (QL696 .T6 G58 FLAT V.1); the caption says LSU holds the supplement only; which volume this plate is from isn’t stated</em></li>
<li>Image: White-headed Marsh Tyrant from A Guide to the Birds of South America: <a href="/v2/search?q=Guide%20to%20the%20birds%20of%20South%20America%20Meyer%20de%20Schauensee">Catalog record</a>. <em>catalog has the 1970 and 1982 editions (QL689 .A1 D38, .A1 D38 1982 first); the entry is a different book (Birds of Colombia, 1964) and the edition pictured isn’t stated</em></li>
<li>Maximilian Wied-Neuwied was charmed by the forests in Northeastern Brazil: “Our stay on the Rio Doce was certainly one o: <a href="/v2/search?q=Reise%20nach%20Brasilien%20Wied">Catalog record</a>. <em>the caption quotes Wied 1820 but doesn’t say which book the engraving is from</em></li>
<li>Henry Walter Bates mobbed by curl-crested aracaris, not amused by one of their tribe being shot – a vivid image of the c: <a href="/v2/search?q=QH111%20.B3%201863">Catalog record</a>. <em>Bates, The naturalist on the River Amazons, 1863 (QH111 .B3 1863) is in the catalog, but the caption doesn’t say the engraving is from that edition</em></li>
<li>Two places for studying birds, both described as “castles” by their proprietors. William Beebe’s “jungle castle” was the: <a href="/v2/search?q=Life%20in%20an%20air%20castle">Catalog record</a>. <em>probably Chapman’s “Balcony” from Life in an Air Castle (1938, QH108 .C52), but the caption doesn’t name the source</em></li>
</ul>
<h4>The Baton Rouge Bus Boycott</h4>
<ul>
<li>Isadore Tansil, boycott supporter. <em>No interviewer or date in the credit; LDL has Isadore Tansil Sr., 1996 (lsu-thwcoh-mckinley:14), while this exhibition’s interviews were made by the 1998 class. Needs a person</em></li>
</ul>
<h4>Blue and Gray for Boys and Girls</h4>
<ul>
<li>Cudjo’s Cave, 1893: cover: <a href="/v2/search?q=Cudjo's%20cave">Catalog record</a>. <em>catalog: three Cudjo’s cave records under PS3097 .C84 (1904, 2001, and an undated 1800-1899 one, third); the Hurst [1893] copy is probably the undated one; needs a person</em></li>
<li>Diddie, Dumps, and Tot, 1910: cover: <a href="/v2/search?q=PS3531%20.Y55%20D5">Catalog record</a>. <em>catalog: three 1910 records of Diddie, Dumps, and Tot (PS3531 .Y55 D5 1910, 1910C Acadia, 1910B); which is the Williamson copy isn’t clear</em></li>
<li>Across Five Aprils, 1986: cover: <a href="/v2/search?q=PS3558%20.U4675%20A2">Catalog record</a>. <em>catalog: two 1986 records of Across five Aprils (A2 1986B first, A2 1986 second); which is the Berkley copy shown isn’t clear</em></li>
</ul>
<h4>British Voices from South Asia</h4>
<ul>
<li>Advertisement for tents in the Hoghunter’s Annual (Calcutta) for 1930. <em>LSU holds The Hoghunters' annual, 1928-1939, SK305 .W5 H64 (catalog id 1535206), but the exhibited copy was an anonymous loan. Link only if a copy of the same edition is wanted</em></li>
<li>Advertisement for cooling equipment in the Hoghunter’s Annual (Calcutta) for 1929. <em>LSU holds The Hoghunters' annual, 1928-1939, SK305 .W5 H64, but the exhibited copy was an anonymous loan</em></li>
<li>“The Line of Beaters,” color illustration (from a water color by the author) in Pig-Sticking or Hog-Hunting: A Complete. <em>LSU holds Baden-Powell, Pig-sticking or hog-hunting, 1924, SK305 .W5 B3 1924 (only result), but the exhibited copy was an anonymous loan. If linked, split: lead = the illustration, credit = the book</em></li>
<li>“The Folly of Worshipping Cobras Cut in Stone,” photographic illustration in Across India at the Dawn of the 20th Centur. <em>LSU holds Guinness, Across India at the dawn of the 20th century, 1898, DS421 .G85 1898 (only result), but the exhibited copy was an anonymous loan</em></li>
</ul>
<h4>Creole Echoes</h4>
<ul>
<li>Engraving. Map Of Louisiana. in G. W. Cable, “Who are the Creoles?” Century Magazine, Vol. XXV, 1882-3. <em>Century Magazine [Hill Rare 051 C33]: no catalog record under 051 C33 (finds The Critic); Century is under AP2 .C4. Needs a person</em></li>
<li>Engraving “France Militaire—Prise Du Gros Morne.” in Picture Collection. <em>Picture collection &quot;West Indies&quot; folder E67: catalog has West Indies picture collection at E:65, not E:67. Needs a person</em></li>
<li>Sheet Music. “Souvenirs Du Bal.” (New Orleans: Grunewalds, nd) in New Orleans Music Imprints. <em>Credit &quot;NO Music Imprints—Hill Louisiana M1 M85 1800&quot;: M1 M85 finds nothing; probably the M1 .M86 collection. Needs a person</em></li>
<li>Engraving. “The Theatres of New Orleans.” Scribner’s Monthly. Nov 1873. <em>Scribner's Monthly 1873 [Hill Rare 051 C33]: no catalog record under 051 C33</em></li>
<li>Engraving. Creole man. in The Grandissimes, a story of Creole Life. George Washington Cable. (New York, C. Scribner’s So. <em>Text says the 1880 edition, the call number says 1899 (PS1244 G6 1899). Needs a person to say which</em></li>
<li>Photograph. Bayou Scene. A. Lytle. Fuqua, H. L. Jr. papers, Lytle Photograph Collection and Papers. <em>Catalog: Lytle photograph collection and papers (Fuqua), but at D:92, credit says T:13. Needs a person</em></li>
<li>Speech. The Creoles of History and The Creoles of Romance. Charles Gayarré. (New Orleans: C.E. Hopkins, 1885). <em>Two candidates: Edward Clifton Wharton family papers (UU:120-125) and Charles E.A. Gayarré letters and miscellanea (UU:119, the credit's location). Needs a person</em></li>
<li>Engraving. “France Militaire. Troupes Negres.”. <em>Picture collection &quot;West Indies&quot; folder E-67: catalog has West Indies picture collection at E:65. Needs a person</em></li>
<li>Engraving. “L’Empereur Faustin 1er (Soulouque)” in Picture Collection. <em>Picture collection &quot;West Indies&quot; folder E-67: catalog has West Indies picture collection at E:65</em></li>
<li>Engraving. “Toussaint L’Ouverture” in Picture Collection. <em>Picture collection &quot;West Indies&quot; folder E-67: catalog has West Indies picture collection at E:65</em></li>
<li>Engraving. “Elle Fut Nommée La Ville Du Croissant.” in Almanach de la Louisiane (New Orleans, Francis Bouvain, 1865). <em>Almanach de la Louisiane: catalog has the 1866 volume only; caption is 1865</em></li>
<li>Pamphlet. La Race Latine en Louisiane. Charles Gayarré. in Edward Clifton Wharton Family Papers, Gayarré Collection. <em>Edward Clifton Wharton family papers are at UU:120-125; credit says U: 30, Box 13. Needs a person</em></li>
<li>Engraving. “Cemetery in New Orleans—Widows and Daughters in Full Mourning, Carrying Flowers and Wreaths to Adorn the Gra. <em>Frank Leslie's illustrated newspaper: catalog record is AP2 .L52 FLAT, credit says Hill Rare Flat 051 L56</em></li>
<li>Engraving. “A Nurse Mammy.” in Century Magazine, vol.31 no.6, April 1886. <em>Century Magazine [Hill Rare 051 C33]: no catalog record under 051 C33</em></li>
<li>Newspaper clipping. Portrait of Sidonie de la Houssaye. in Emma T Stafford, Sidonie de la Houssaye Collection. <em>Folder U:104 1:3 holds three digitized clippings (lsu-sc-p120701coll19:4493, :1330, :4913); which one has the portrait needs a look</em></li>
<li>“The Bamboula” The Century Magazine. Feb 1886, vol. 31, no.4. <em>Century Magazine [Hill Rare 051 C33]: no catalog record under 051 C33</em></li>
<li>Photograph. Carte de visite. L.M.Gottschalk. in Hill Louisiana Manuscripts. <em>Catalog has two Louis Moreau Gottschalk photograph records at E:73; credit says E: 70, Mss 2734</em></li>
<li>Manuscript Letter. Louis Moreau Gottschalk. in Hill Louisiana Manuscripts. <em>Catalog has a Louis Moreau Gottschalk letter at MISC:G; credit says MS 1454</em></li>
<li>Newspaper. L’Abeille. 31 Jan 1912. Hill La Manuscripts. <em>L'Abeille, 31 Jan 1912 &quot;99: LSU Coll.&quot;: catalog has L'Abeille on microfilm only</em></li>
<li>Newspaper. La Tribune de la Nouvelle-Orléans. November 27, 1864. <em>La Tribune de la Nouvelle-Orléans: catalog has it on microfilm only (&quot;Hill Louisiana 140-1&quot; not found)</em></li>
<li>French Opera Programs”La Juive” Halevy, 11/10/1888, “Les Huguenots” Meyerbeer, 3/2/1889. “L’Africaine” Meyerbeer, 12/30/. <em>Catalog has two John L. Peytavin papers records (F:6 and C:27-29); a query for the name brings up F:6 first. Needs a person</em></li>
</ul>
<h4>Louisiana for Bibliophiles</h4>
<ul>
<li>Claude Adrien Helvétius, De l’homme. London: Chez la Société Typographique, 1774: <a href="/v2/search?q=%22B2043%20.D33%22">Catalog record</a>. <em>Catalog has De l’homme at B2043 .D33 1773 (caption: 1774); the 1774 record found is an online copy; dates disagree</em></li>
<li>“The Negro Librarian in Louisiana,” in The Bulletin of the Louisiana Library Association, vol. 3, no. 3 (Mar. 1940). <em>Catalog: the LLA Bulletin is Z673 .L872 (holdings V.1–2 shown), but no query brings that record first</em></li>
<li>Public School Library and Lyceum Society notice, between 1846 and 1852: <a href="https://lib.lsu.edu/sites/default/files/sc/findaid/ephemera.pdf">Finding aid</a>. <em>Credit says Mss. 1148, but 1148.pdf is the George Clement Papers; the LLMVC Ephemera Collection finding aid is ephemera.pdf. Needs a person</em></li>
<li>Thomas Affleck, “Horticulture for the South,” DeBow’s Review 19:4 (February 1856), 717–719. <em>Catalog &quot;HF1 .D2&quot; lists several De Bow’s runs; the 1856 volume isn’t first. Needs a person; every picture has its own caption, so the viewer never shows this one</em></li>
</ul>
<h4>Occult Science and Philosophy in the Renaissance</h4>
<ul>
<li>The eagle on the seal of the Territory of Orleans, as on the commission: <a href="/v2/search?q=Narcissus%20Broutin%20commission">Catalog record</a>. <em>catalog: Narcissus Broutin commission, 1808, MISC:B, only result; but the figure is a drawing of the seal “as on the commission”, not the commission itself</em></li>
</ul>
<h4>Sugar at LSU</h4>
<ul>
<li>“The Sugar Harvest in Louisiana,” by A.R. Waud. <em>Harper’s Weekly at Rare Flat 051 H234 not found in the catalog (searches return online and microfilm copies); needs a person</em></li>
<li>Cane wagon advertisement. <em>SB215 .L6864 finds a Louisiana Sugar Planters’ Association “Proceedings” serial (from 1917), not the 1910 Year Book; needs a person</em></li>
</ul>
HTML),
  $accordion('Linked items by exhibition', [
    ['AVES', <<<'HTML'
<p><a href="/v2/special/exhibitions/aves">/v2/special/exhibitions/aves</a>. 31 of 55 pictures and clips link to where they are held (31 likely), and 5 held back.</p>
<table>
<thead><tr><th scope="col">Item</th><th scope="col">Where to find it</th><th scope="col">Match</th><th scope="col">How it was matched</th></tr></thead>
<tbody>
<tr><th scope="row">“The early naturalists,” wrote Henry Walter Bates, “having seen only the bill of a Toucan, which was esteemed as a marvellous production by the virtuosi of the…</th><td><a href="/v2/search?q=Mexicanorum%20historia%20Hernandez&amp;source%5B0%5D=catalog&amp;record=104491">Catalog record</a></td><td>Likely</td><td>catalog: Nova plantarum, animalium et mineralium Mexicanorum historia, Hernández, 1651, QH107 .H54 1651 OVER, only result</td></tr>
<tr><th scope="row">A nicely composed page of Brazilian birds from Georg Markgraf’s Historia naturalis Brasiliae (Leiden and Amsterdam, 1648).</th><td><a href="/v2/search?q=QH117%20.P67&amp;source%5B0%5D=catalog&amp;record=3467165">Catalog record</a></td><td>Likely</td><td>catalog: Historia naturalis Brasiliae, Piso [and Markgraf], 1648, QH117 .P67 FLAT, only result (title search puts a 2023 e-book first)</td></tr>
<tr><th scope="row">Image by Jean Baptiste Audebert, published in Louis Jean Pierre Vieillot’s Oiseaux dorés ou à reflets métalliques (Paris, 1800-02). French color printing of…</th><td><a href="/v2/search?q=Oiseaux%20dores%20ou%20a%20reflets%20metalliques&amp;source%5B0%5D=catalog&amp;record=1303562">Catalog record</a></td><td>Likely</td><td>catalog: Oiseaux dorés ou à reflets métalliques, Audebert [and Vieillot], 1802, QL674 .A83 1802 FLAT, only result</td></tr>
<tr><th scope="row">“Surucua” appearing in Azara’s Voyages dans l’Amérique Méridionale.</th><td><a href="/v2/search?q=F2671%20.A99%201809&amp;source%5B0%5D=catalog&amp;record=3460732">Catalog record</a></td><td>Likely</td><td>catalog: Voyages dans l’Amérique méridionale, Azara, 1809, F2671 .A99 1809 OVER, only result (title search puts online copies first); the figure is from its atlas</td></tr>
<tr><th scope="row">This image, titled “Schiffahrt über die Felsen des Rhéos,” from Wied’s Reise nach Brasilien, illustrates the environment that he encountered in Brazil.</th><td><a href="/v2/search?q=Reise%20nach%20Brasilien%20Wied&amp;source%5B0%5D=catalog&amp;record=450713">Catalog record</a></td><td>Likely</td><td>catalog: Reise nach Brasilien in den Jahren 1815 bis 1817, Wied, 1820-1821, F2511 .W6212 OVER, first</td></tr>
<tr><th scope="row">It is fair to say that illustrations in nineteenth-century German books devoted to Neotropical birds were not of the highest quality. They have neither the…</th><td><a href="/v2/search?q=Avium%20species%20novae&amp;source%5B0%5D=catalog&amp;record=1458849">Catalog record</a></td><td>Likely</td><td>catalog: Avium species novae, Spix, 1824, QL689 .B8 S65 FLAT, only result</td></tr>
<tr><th scope="row">This image by Alphonse Prévost, appearing in Claudio Gay’s Historia fisica y politica de Chile (Paris, 1844-1871) benefits from Gay’s field notes on this…</th><td><a href="/v2/search?q=Historia%20fisica%20y%20politica%20de%20Chile&amp;source%5B0%5D=catalog&amp;record=591037">Catalog record</a></td><td>Likely</td><td>catalog: Historia fisica y politica de Chile, Gay, 1844-1871, F3058 .G27 ATLAS FLAT, first</td></tr>
<tr><th scope="row">An image from Gosse’s unillustrated folio volume, Birds of Jamaica.</th><td><a href="/v2/search?q=Gosse%20Birds%20of%20Jamaica&amp;source%5B0%5D=catalog&amp;record=1303691">Catalog record</a></td><td>Likely</td><td>catalog: The birds of Jamaica, Gosse, 1847, QL688 .J2 G6, first</td></tr>
<tr><th scope="row">It is fair to say that illustrations in 19th German books devoted to Neotropical birds were not of the highest quality. They have neither the formal brilliance…</th><td><a href="/v2/search?q=Untersuchungen%20uber%20die%20Fauna%20Peruana&amp;source%5B0%5D=catalog&amp;record=3460741">Catalog record</a></td><td>Likely</td><td>catalog: Untersuchungen über die Fauna Peruana, Tschudi, 1844-1846, QL248 .T75 FLAT, first</td></tr>
<tr><th scope="row">This image is by Paul Louis Oudart. These two barbets (female and male Capito auratus), at right, are from the ornithology section of the 15-volume Expedition…</th><td><a href="/v2/search?q=F2513%20.C33&amp;source%5B0%5D=catalog&amp;record=456520">Catalog record</a></td><td>Likely</td><td>catalog: Expédition dans les parties centrales de l’Amérique du Sud, Castelnau, 1850-1859, F2513 .C33 PT. 2 OVER, only result (title search finds only a microfiche)</td></tr>
<tr><th scope="row">The tanager is from P. L. Sclater’s A Monograph of the Birds forming the Tanagrine genus Calliste (London, 1857). Perhaps influenced by the English preference…</th><td><a href="/v2/search?q=Tanagrine%20genus%20Calliste&amp;source%5B0%5D=catalog&amp;record=1305407">Catalog record</a></td><td>Likely</td><td>catalog: A monograph of the birds forming the tanagrine genus Calliste, Sclater, 1857, QL696 .P282 S3, only result</td></tr>
<tr><th scope="row">Biologia Centrali-Americana. Aves. [London: Published by the authors, 1879-1904.] 4 volumes: 3 of text, 1 of plates. 4to. (Wood 360; Zimmer 541-42; McIlhenny…</th><td><a href="/v2/search?q=Biologia%20Centrali-Americana%20Aves&amp;source%5B0%5D=catalog&amp;record=1267838">Catalog record</a></td><td>Likely</td><td>catalog: Biologia Centrali-Americana. Aves, Godman, 1879-1904, QH108 .B56 OVER, only result</td></tr>
<tr><th scope="row">Pictured on the right is a Scaled antpitta (Grallaria guatimalensis). Although they resemble them in shape and posture (and ground-dwelling, skulking behavior)…</th><td><a href="/v2/search?q=Biologia%20Centrali-Americana%20Aves&amp;source%5B0%5D=catalog&amp;record=1267838">Catalog record</a></td><td>Likely</td><td>this caption already has a (long prose) “credit”, which the proposed credit replaces: check</td></tr>
<tr><th scope="row">Euphonia musica from The Birds of Haiti and San Domingo.</th><td><a href="/v2/search?q=Birds%20of%20Haiti%20and%20San%20Domingo&amp;source%5B0%5D=catalog&amp;record=1303685">Catalog record</a></td><td>Likely</td><td>catalog: The birds of Haiti and San Domingo, Cory, 1885, QL688 .H2 C7, only result</td></tr>
<tr><th scope="row">Chaetocercus burmeister from Argentine Ornithology.</th><td><a href="/v2/search?q=Argentine%20ornithology&amp;source%5B0%5D=catalog&amp;record=638981">Catalog record</a></td><td>Likely</td><td>catalog: Argentine ornithology, Sclater [and Hudson], 1888-1889, QL689 .A6 S4, first</td></tr>
<tr><th scope="row">“Rosy” from Life in an Air Castle.</th><td><a href="/v2/search?q=Life%20in%20an%20air%20castle&amp;source%5B0%5D=catalog&amp;record=1267864">Catalog record</a></td><td>Likely</td><td>catalog: Life in an air castle, Chapman, 1938, QH108 .C52, first</td></tr>
<tr><th scope="row">Cock of the Rock from In the Wilds of South America.</th><td><a href="/v2/search?q=In%20the%20wilds%20of%20South%20America%20Miller&amp;source%5B0%5D=catalog&amp;record=510839">Catalog record</a></td><td>Likely</td><td>catalog: In the wilds of South America, Miller, 1918, F2223 .M67, only result</td></tr>
<tr><th scope="row">Plate from Catalogo das Aves Amazonicas.</th><td><a href="/v2/search?q=Catalogo%20das%20aves%20amazonicas&amp;source%5B0%5D=catalog&amp;record=1458848">Catalog record</a></td><td>Likely</td><td>catalog: Catalogo das aves Amazonicas, Snethlage, 1914, QL689 .B8 S6, only result</td></tr>
<tr><th scope="row">Chincha Islands, from Oceanic Birds of South America.</th><td><a href="/v2/search?q=Oceanic%20birds%20of%20South%20America&amp;source%5B0%5D=catalog&amp;record=1303708">Catalog record</a></td><td>Likely</td><td>catalog: Oceanic birds of South America, Murphy, 1936, QL689 .A1 M8, first</td></tr>
<tr><th scope="row">Drawing from Catalogue of the Edward E. Ayer Ornithological Library.</th><td><a href="/v2/search?q=Z5335%20.F45&amp;source%5B0%5D=catalog&amp;record=1369990">Catalog record</a></td><td>Likely</td><td>catalog: Catalogue of the Edward E. Ayer Ornithological Library, 1926, Z5335 .F45, only result; the caption names this book (the entry is Zimmer’s Studies of Peruvian Birds)</td></tr>
<tr><th scope="row">Plate 19 from Birds of Surinam.</th><td><a href="/v2/search?q=Haverschmidt%20Birds%20of%20Surinam&amp;source%5B0%5D=catalog&amp;record=1303753">Catalog record</a></td><td>Likely</td><td>catalog: Birds of Surinam, Haverschmidt, 1968, QL689 .S9 H3, first</td></tr>
<tr><th scope="row">Las Aves del Departamento de Lima. Lima: Editado por Dr. Maria Koepcke, 1964. 8vo. (McIlhenny Collection, LSU.)</th><td><a href="/v2/search?q=Las%20aves%20del%20departamento%20de%20Lima&amp;source%5B0%5D=catalog&amp;record=3529970">Catalog record</a></td><td>Likely</td><td>catalog: Las aves del Departamento de Lima, Koepcke, 1964, QL689 .P5 K6 1964, only result; the caption already gives the book</td></tr>
<tr><th scope="row">Birds in Brazil. A Natural History. Translated from the Portuguese by William Belton. Princeton: Princeton University Press, [1993]. 4to. First edition in…</th><td><a href="/v2/search?q=Sick%20Birds%20in%20Brazil&amp;source%5B0%5D=catalog&amp;record=1214930">Catalog record</a></td><td>Likely</td><td>catalog: Birds in Brazil, Sick, 1993, QL689 .B8 S5313 1993, only result</td></tr>
<tr><th scope="row">Birds of Peru. Princeton: Princeton University Press, 2007. 8vo. (McIlhenny Collection, LSU.)</th><td><a href="/v2/search?q=QL689%20.P5%20B57%202007&amp;source%5B0%5D=catalog&amp;record=3311452">Catalog record</a></td><td>Likely</td><td>catalog: Birds of Peru, Schulenberg, 2007, QL689 .P5 B57 2007, only result (title search puts e-books first)</td></tr>
<tr><th scope="row">Las Aves de Chiapas. Tuxtla Gutiérrez: Publicado por el Gobierno del Estado de Chiapas, 1971. 4to. (McIlhenny Collection, LSU.)</th><td><a href="/v2/search?q=Las%20aves%20de%20Chiapas&amp;source%5B0%5D=catalog&amp;record=3538795">Catalog record</a></td><td>Likely</td><td>catalog: Las aves de Chiapas, Alvarez del Toro, 1971, QL686 .A473 1971, only result</td></tr>
<tr><th scope="row">Most early accounts of exploration in the Neotropics focused on the hardships and dangers encountered: survival and the discovery of riches were the point…</th><td><a href="/v2/search?q=Twelve%20views%20in%20the%20interior%20of%20Guiana&amp;source%5B0%5D=catalog&amp;record=434623">Catalog record</a></td><td>Likely</td><td>catalog: Twelve views in the interior of Guiana, Schomburgk, 1841, F2371 .S36 FLAT, only result; the caption names the book</td></tr>
<tr><th scope="row">This photo, from Charles Chubb’s Birds of British Guiana (London, 1916-21), is reminiscent of the grand image from Schomburgk. It also depicts a camping scene…</th><td><a href="/v2/search?q=Chubb%20Birds%20of%20British%20Guiana&amp;source%5B0%5D=catalog&amp;record=1303744">Catalog record</a></td><td>Likely</td><td>catalog: The birds of British Guiana, Chubb, 1916-1921, QL689 .G94 C5, only result; the caption names the book</td></tr>
<tr><th scope="row">Blair Beebe was one of the first women to appear in the largely male world of Neotropical ornithology. Two Bird Lovers in Mexico describes her honeymoon trip…</th><td><a href="/v2/search?q=Two%20bird-lovers%20in%20Mexico&amp;source%5B0%5D=catalog&amp;record=1267834">Catalog record</a></td><td>Likely</td><td>catalog: Two bird-lovers in Mexico, Beebe, 1905, QH107 .B4, only result; the caption names the book</td></tr>
<tr><th scope="row">In Blair Beebe’s opinion, “the cheapest kind of a tent will suffice; for during the winter season in Mexico, every day is like Indian summer – bright and…</th><td><a href="/v2/search?q=Two%20bird-lovers%20in%20Mexico&amp;source%5B0%5D=catalog&amp;record=1267834">Catalog record</a></td><td>Likely</td><td></td></tr>
<tr><th scope="row">It is unlikely that Descourtilz knew the work of Gould. Independently he appears to have realized that effective illustrations required depiction of appropriate…</th><td><a href="/v2/search?q=Oiseaux%20remarquables%20du%20Bresil&amp;source%5B0%5D=catalog&amp;record=1464247">Catalog record</a></td><td>Likely</td><td>the group shows the title page of Descourtilz’s Oiseaux remarquables du Brésil (alt text) with three of its plates; catalog: QL674 .D444 FLAT, first. The plates aren’t named, so check they are from this book and not Oiseaux brillants (1834)</td></tr>
<tr><th scope="row">John Gould’s monographs on South American birds changed the way birds were presented in illustrations. His work on the toucans, published in 1835, was his first…</th><td><a href="/v2/search?q=Monograph%20of%20the%20Ramphastidae&amp;source%5B0%5D=catalog&amp;record=1959633">Catalog record</a></td><td>Likely</td><td>catalog: A monograph of the Ramphastidae, Gould, 1834, QL696 .P57 G697 1834 FLAT, first; the caption names the toucan monograph and the alt text says Gould toucans</td></tr>
</tbody>
</table>
HTML],
    ['The Baton Rouge Bus Boycott', <<<'HTML'
<p><a href="/v2/oralhistory/exhibitions/boycott">/v2/oralhistory/exhibitions/boycott</a>. 2 of 35 pictures and clips link to where they are held (1 sure, 1 likely), and 1 held back.</p>
<table>
<thead><tr><th scope="col">Item</th><th scope="col">Where to find it</th><th scope="col">Match</th><th scope="col">How it was matched</th></tr></thead>
<tbody>
<tr><th scope="row">Rev. T. J. Jemison, interviewed in 1995 (interview clip)</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-thwcoh-mckinley:54">Louisiana Digital Library</a></td><td>Likely</td><td>LDL MODS: T. J. Jemison, interviewers Roderick Jones, Derrek Vaughn, Michelle Johnson, 1995, Mss. 4700.0627; credit names no interviewer</td></tr>
<tr><th scope="row">Dupuy Anderson, interviewed by Dawn Wallace, 1998 (interview clip)</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-thwcoh-mckinley:1">Louisiana Digital Library</a></td><td>Sure</td><td>LDL MODS: Dupuy H. Anderson, interviewer Dawn Deann Wallace, 1998, Mss. 4700.1026</td></tr>
</tbody>
</table>
HTML],
    ['Blue and Gray for Boys and Girls', <<<'HTML'
<p><a href="/v2/special/exhibitions/blue-and-grey">/v2/special/exhibitions/blue-and-grey</a>. 70 of 86 pictures and clips link to where they are held (70 likely), and 3 held back.</p>
<table>
<thead><tr><th scope="col">Item</th><th scope="col">Where to find it</th><th scope="col">Match</th><th scope="col">How it was matched</th></tr></thead>
<tbody>
<tr><th scope="row">Cover. Drummer Boy, 1862: cover, page 13.</th><td><a href="/v2/search?q=PS1449%20.C475%20D78&amp;source%5B0%5D=catalog&amp;record=1496492">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; The drummer boy, Cousin John, 1862, PS1449 .C475 D78 1862</td></tr>
<tr><th scope="row">Page 13. Drummer Boy, 1862: cover, page 13.</th><td><a href="/v2/search?q=PS1449%20.C475%20D78&amp;source%5B0%5D=catalog&amp;record=1496492">Catalog record</a></td><td>Likely</td><td></td></tr>
<tr><th scope="row">Sailor Boy, 1863: cover.</th><td><a href="/v2/search?q=PS1006%20.A5%20S35%201863&amp;source%5B0%5D=catalog&amp;record=1764691">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; The sailor boy, Optic, 1863; or, Jack Somers in the Navy. Boston: Lee and Shepard, 1863. Williamson Collection [PS1006 .A5 S35 1863]</td></tr>
<tr><th scope="row">Frontispiece.</th><td><a href="/v2/search?q=E468%20.T37%201864&amp;source%5B0%5D=catalog&amp;record=1347023">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; A youth’s history of the rebellion, Thayer, 1864-1866</td></tr>
<tr><th scope="row">Cover. Youth’s History of the Rebellion, 1864: frontispiece, cover.</th><td><a href="/v2/search?q=E468%20.T37%201864&amp;source%5B0%5D=catalog&amp;record=1347023">Catalog record</a></td><td>Likely</td><td></td></tr>
<tr><th scope="row">Boys and Girls Stories of the War, 1863: cover.</th><td><a href="/v2/search?q=Boys%20and%20girls%20stories%20of%20the%20war&amp;source%5B0%5D=catalog&amp;record=1420015">Catalog record</a></td><td>Likely</td><td>catalog: The boys and girls stories of the war [microform], Boykin, 1863, MICROFILM 4106 REEL 104:3126, first; the cover pictured is Duke University Libraries’ copy (the page says so), so this is LSU’s microfilm of the same book</td></tr>
<tr><th scope="row">Page 155. Kate Morgan and Her Soldiers, 1862: page 155, cover.</th><td><a href="/v2/search?q=PS911%20.A1%20K37%201862&amp;source%5B0%5D=catalog&amp;record=1575997">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Kate Morgan and her soldiers, 1862</td></tr>
<tr><th scope="row">Cover. Kate Morgan and Her Soldiers, 1862: page 155, cover.</th><td><a href="/v2/search?q=PS911%20.A1%20K37%201862&amp;source%5B0%5D=catalog&amp;record=1575997">Catalog record</a></td><td>Likely</td><td></td></tr>
<tr><th scope="row">Page 72. Dora Darling, 1864: page 72, cover.</th><td><a href="/v2/search?q=PS1052%20.D67%201864&amp;source%5B0%5D=catalog&amp;record=1424729">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Dora Darling, Austin, 1864</td></tr>
<tr><th scope="row">Cover. Dora Darling, 1864: page 72, cover.</th><td><a href="/v2/search?q=PS1052%20.D67%201864&amp;source%5B0%5D=catalog&amp;record=1424729">Catalog record</a></td><td>Likely</td><td></td></tr>
<tr><th scope="row">Hero Boy, 1865: frontispiece.</th><td><a href="/v2/search?q=E672%20.H434%201865&amp;source%5B0%5D=catalog&amp;record=1764683">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; The hero boy, Headley, 1865</td></tr>
<tr><th scope="row">The Little Corporal, 1866: front page.</th><td><a href="/v2/search?q=AP200%20.L58&amp;source%5B0%5D=catalog&amp;record=1530548">Catalog record</a></td><td>Likely</td><td>catalog: The Little corporal (print journal), AP200 .L58, only result; serial record, not the 1866 issue</td></tr>
<tr><th scope="row">Young Lieutenant, 1866: cover.</th><td><a href="/v2/search?q=PS1006%20.A5%20Y96&amp;source%5B0%5D=catalog&amp;record=1396129">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; The young lieutenant, Optic, 1866; or, The Adventures of an Army Officer; a Story of the Great Rebellion. Boston: Lee and Shepard, 1866. Williamson Collection [PS1006 .A5 Y96]</td></tr>
<tr><th scope="row">General Lee and Santa Claus, 1867: cover.</th><td><a href="/v2/search?q=PS1299%20.C1515%20G45%201867&amp;source%5B0%5D=catalog&amp;record=1424714">Catalog record</a></td><td>Likely</td><td>catalog: General Lee and Santa Claus, Clack, 1866-1867, PS1299 .C1515 G45 1867; the page’s E467.1 .L4 C54 1867 finds nothing, so the credit gives the catalog’s number (check)</td></tr>
<tr><th scope="row">Box. The Myriopticon, 1868: box, scene.</th><td><a href="/v2/search?q=Myriopticon&amp;source%5B0%5D=catalog&amp;record=5797337">Catalog record</a></td><td>Likely</td><td>catalog: The Myriopticon: a historical panorama of the rebellion, Milton Bradley, 1866-1890, E468.7 .M96 1890, first; the page gives no call number</td></tr>
<tr><th scope="row">Scene. The Myriopticon, 1868: box, scene.</th><td><a href="/v2/search?q=Myriopticon&amp;source%5B0%5D=catalog&amp;record=5797337">Catalog record</a></td><td>Likely</td><td></td></tr>
<tr><th scope="row">Page 194. Winning His Way, 1883: page 194, cover.</th><td><a href="/v2/search?q=E468%20.C724%201883&amp;source%5B0%5D=catalog&amp;record=1424731">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Winning his way, Coffin, 1883</td></tr>
<tr><th scope="row">Cover. Winning His Way, 1883: page 194, cover.</th><td><a href="/v2/search?q=E468%20.C724%201883&amp;source%5B0%5D=catalog&amp;record=1424731">Catalog record</a></td><td>Likely</td><td></td></tr>
<tr><th scope="row">Life of Gen. Thos. J. Jackson, 1899: cover.</th><td><a href="/v2/search?q=E467.1%20.J15%20W5&amp;source%5B0%5D=catalog&amp;record=1350765">Catalog record</a></td><td>Likely</td><td>catalog: two 1899 records of Life of Gen. Thos. J. Jackson (E467.1 .J15 W5 1899 first, E467.1 .J15 W5 second, the page’s number); both shown by the link</td></tr>
<tr><th scope="row">Page 159. Two Little Confederates, 1937: page 159, page 76, page 179.</th><td><a href="/v2/search?q=PS2514%20.T853&amp;source%5B0%5D=catalog&amp;record=1424720">Catalog record</a></td><td>Likely</td><td>catalog: Two little confederates, Page, 1937, PS2514 .T853 1937, first (a 1998 edition second)</td></tr>
<tr><th scope="row">Page 76. Two Little Confederates, 1937: page 159, page 76, page 179.</th><td><a href="/v2/search?q=PS2514%20.T853&amp;source%5B0%5D=catalog&amp;record=1424720">Catalog record</a></td><td>Likely</td><td></td></tr>
<tr><th scope="row">Page 179. Two Little Confederates, 1937: page 159, page 76, page 179.</th><td><a href="/v2/search?q=PS2514%20.T853&amp;source%5B0%5D=catalog&amp;record=1424720">Catalog record</a></td><td>Likely</td><td></td></tr>
<tr><th scope="row">Abraham Lincoln, the Backwoods Boy, 1883: cover.</th><td><a href="/v2/search?q=E457%20.A39&amp;source%5B0%5D=catalog&amp;record=264067">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Abraham Lincoln, the backwoods boy, Alger, 1883; or, How a Young Rail-splitter Became President. New York: J. R. Anderson &amp; H. S. Allen, 1883. Judge Jones Lincoln Collection [E457 .A39]</td></tr>
<tr><th scope="row">Gen’l Wm. T. Sherman, 1886: cover.</th><td><a href="/v2/search?q=E467.1%20.S55%20F69&amp;source%5B0%5D=catalog&amp;record=1396127">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Gen’l Wm. T. Sherman, Forbes, 1886</td></tr>
<tr><th scope="row">On the Blockade, 1891: cover.</th><td><a href="/v2/search?q=PS1006%20.A5%20O5%201891&amp;source%5B0%5D=catalog&amp;record=1430773">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; On the blockade, Optic, 1891</td></tr>
<tr><th scope="row">Frank Before Vicksburg, 1892: cover.</th><td><a href="/v2/search?q=E475.27%20.F669&amp;source%5B0%5D=catalog&amp;record=1431126">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Frank before Vicksburg, Castlemon; record dated 1900-1999, page says 1892</td></tr>
<tr><th scope="row">On the Wing of Occasions, 1900: cover.</th><td><a href="/v2/search?q=On%20the%20wing%20of%20occasions&amp;source%5B0%5D=catalog&amp;record=982889">Catalog record</a></td><td>Likely</td><td>catalog: On the wing of occasions, Harris, 1900, PS1805 .O5 1900, first</td></tr>
<tr><th scope="row">General Nelson’s Scout, 1899: cover.</th><td><a href="/v2/search?q=PS3507%20.U6614%20G46&amp;source%5B0%5D=catalog&amp;record=1770963">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; General Nelson’s scout, Dunn, 1898-1899</td></tr>
<tr><th scope="row">Littlest Rebel, 1939: cover.</th><td><a href="/v2/search?q=PS3531%20.E47%20L58&amp;source%5B0%5D=catalog&amp;record=1350767">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; The littlest rebel, Peple, 1959/1939</td></tr>
<tr><th scope="row">Before the Dawn, 1903: cover.</th><td><a href="/v2/search?q=PS3501%20.L85%20B44%201903&amp;source%5B0%5D=catalog&amp;record=1486545">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Before the dawn, Altsheler, 1903</td></tr>
<tr><th scope="row">Prisoners of War, 1915: cover.</th><td><a href="/v2/search?q=E612%20.A5%20T66&amp;source%5B0%5D=catalog&amp;record=1474504">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Prisoners of war, Tomlinson, 1915; a Story of Andersonville. Boston: Houghton Mifflin Company, 1915. Williamson Collection [E612 .A5 T66]</td></tr>
<tr><th scope="row">Yankee Girl at Shiloh, 1922: cover.</th><td><a href="/v2/search?q=PS3505%20.U838%20Y266&amp;source%5B0%5D=catalog&amp;record=1488640">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; A Yankee girl at Shiloh, Curtis, 1922</td></tr>
<tr><th scope="row">Abe Lincoln Grows Up, 1928: cover.</th><td><a href="/v2/search?q=E457.3%20.S23%201928&amp;source%5B0%5D=catalog&amp;record=634505">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Abe Lincoln grows up, Sandburg, 1928</td></tr>
<tr><th scope="row">Boy Campaigners of ’61, 1933: cover.</th><td><a href="/v2/search?q=Boy%20campaigners%20of%2061&amp;source%5B0%5D=catalog&amp;record=1589450">Catalog record</a></td><td>Likely</td><td>catalog: Boy campaigners of ’61, Cowan, 1933, PS1449 .C53 B69 1933, only result</td></tr>
<tr><th scope="row">A Boy for the Ages, 1937: cover.</th><td><a href="/v2/search?q=E457.3%20.B22&amp;source%5B0%5D=catalog&amp;record=205261">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; A boy for the ages, Bacheller, 1937, first of two</td></tr>
<tr><th scope="row">Lee and Grant at Appomattox, 1950: cover.</th><td><a href="/v2/search?q=PS3521%20.A47%20L44&amp;source%5B0%5D=catalog&amp;record=1424727">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Lee and Grant at Appomattox, Kantor, 1950</td></tr>
<tr><th scope="row">Monitor and the Merrimac, 1951: cover.</th><td><a href="/v2/search?q=E473.2%20.P7&amp;source%5B0%5D=catalog&amp;record=1479839">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; The Monitor and the Merrimac, Pratt, 1951</td></tr>
<tr><th scope="row">Abraham Lincoln Coloring Book, 1952: cover.</th><td><a href="/v2/search?q=E457.905%20.A27&amp;source%5B0%5D=catalog&amp;record=1479828">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Abraham Lincoln coloring book, 1952</td></tr>
<tr><th scope="row">Robert E. Lee and the Road of Honor, 1955: cover.</th><td><a href="/v2/search?q=E467.1%20.L4%20C37&amp;source%5B0%5D=catalog&amp;record=1349111">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Robert E. Lee and the road of honor, Carter, 1955</td></tr>
<tr><th scope="row">Rifles for Watie, 1957: cover.</th><td><a href="/v2/search?q=PS3561%20.E37588%20R54&amp;source%5B0%5D=catalog&amp;record=631535">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Rifles for Watie, Keith, 1957; record shows 813 K28R</td></tr>
<tr><th scope="row">A Picture Story of the Confederacy, 1965: cover.</th><td><a href="/v2/search?q=Picture%20story%20of%20the%20Confederacy&amp;source%5B0%5D=catalog&amp;record=505105">Catalog record</a></td><td>Likely</td><td>catalog: A picture story of the Confederacy, Kane, 1965, E487 .K3, first (the bare call number puts another book first)</td></tr>
<tr><th scope="row">Jefferson Davis, 1969: cover.</th><td><a href="/v2/search?q=E467.1%20.D26%20T2&amp;source%5B0%5D=catalog&amp;record=1478926">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Jefferson Davis, Tate, 1969</td></tr>
<tr><th scope="row">Ulysses S. Ant &amp; Robert E. Flea, 1970: cover.</th><td><a href="/v2/search?q=PS3562%20.A294%20U59&amp;source%5B0%5D=catalog&amp;record=1755316">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Ulysses S. Ant &amp; Robert E. Flea, LaFleur, 1970-1979</td></tr>
<tr><th scope="row">Sojourner Truth, a Self-made Woman, 1974: cover.</th><td><a href="/v2/search?q=E185.97%20.T888&amp;source%5B0%5D=catalog&amp;record=1019213">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Sojourner Truth, a self-made woman, Ortiz, 1974; record shows 921 T874O</td></tr>
<tr><th scope="row">I Want My Sunday, Stranger!, 1977: cover.</th><td><a href="/v2/search?q=PS3552%20.E1832%20I2&amp;source%5B0%5D=catalog&amp;record=1487331">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; I want my Sunday, stranger!, Beatty, 1977</td></tr>
<tr><th scope="row">Jefferson Davis, 1978: cover.</th><td><a href="/v2/search?q=E467.1%20.D26%20L4&amp;source%5B0%5D=catalog&amp;record=1349088">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Jefferson Davis, Lee, 1978</td></tr>
<tr><th scope="row">Woman Against Slavery, 1978: cover.</th><td><a href="/v2/search?q=PS2956%20.S36%201978&amp;source%5B0%5D=catalog&amp;record=1349230">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Woman against slavery, Scott, 1978</td></tr>
<tr><th scope="row">A Girl Called Boy, 1982: cover.</th><td><a href="/v2/search?q=PS3558%20.U537%20G57&amp;source%5B0%5D=catalog&amp;record=1490832">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; A girl called Boy, Hurmence, 1982; record shows 813 H966G</td></tr>
<tr><th scope="row">Charley Skedaddle, 1987: cover.</th><td><a href="/v2/search?q=PS3552%20.E1832%20C473&amp;source%5B0%5D=catalog&amp;record=1476036">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Charley Skedaddle, Beatty, 1987</td></tr>
<tr><th scope="row">Follow the Drinking Gourd, 1988: cover.</th><td><a href="/v2/search?q=PS3573%20.I5369%20F65&amp;source%5B0%5D=catalog&amp;record=1484016">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Follow the drinking gourd, Winter, 1988</td></tr>
<tr><th scope="row">Clara Barton, 1991: cover.</th><td><a href="/v2/search?q=HV569%20.B3%20D83%201991&amp;source%5B0%5D=catalog&amp;record=1484001">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Clara Barton: healing the wounds, Dubowski, 1991</td></tr>
<tr><th scope="row">Medical Practices of the Civil War, 1992: cover.</th><td><a href="/v2/search?q=E621%20.B55%201992&amp;source%5B0%5D=catalog&amp;record=1484044">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Medical practices in the Civil War, Beller, 1992</td></tr>
<tr><th scope="row">Music in the Civil War, 1992: cover.</th><td><a href="/v2/search?q=ML3551.4%20.C87%201992&amp;source%5B0%5D=catalog&amp;record=1485781">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Music in the Civil War, Currie, 1992</td></tr>
<tr><th scope="row">Between Two Fires, 1993: cover.</th><td><a href="/v2/search?q=E540%20.N3%20H33&amp;source%5B0%5D=catalog&amp;record=1490805">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Between two fires, Hansen, 1993</td></tr>
<tr><th scope="row">Bull Run, 1993: cover.</th><td><a href="/v2/search?q=PS3556%20.L42268%20B85&amp;source%5B0%5D=catalog&amp;record=1244905">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Bull Run, Fleischman, 1993; record shows 813 F5963BU</td></tr>
<tr><th scope="row">Meet Addy, 1993: cover.</th><td><a href="/v2/search?q=PS3566%20.O6424%20M44%201993&amp;source%5B0%5D=catalog&amp;record=1585607">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Meet Addy, Porter, 1993</td></tr>
<tr><th scope="row">Pink and Say, 1994: cover.</th><td><a href="/v2/search?q=PS3566%20.O396%20P5&amp;source%5B0%5D=catalog&amp;record=1335778">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Pink and Say, Polacco, 1994; record shows EASY P762PI</td></tr>
<tr><th scope="row">Frederick Douglass, in His Own Words, 1995: cover.</th><td><a href="/v2/search?q=E449%20.D7324%201995&amp;source%5B0%5D=catalog&amp;record=1485006">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Frederick Douglass, in his own words, 1995</td></tr>
<tr><th scope="row">When Will This Cruel War Be Over?, 1996: cover.</th><td><a href="/v2/search?q=PS3554%20.E5179%20W46&amp;source%5B0%5D=catalog&amp;record=1809387">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; When will this cruel war be over?, Denenberg, 1996</td></tr>
<tr><th scope="row">Soldier’s Heart, 1998: cover.</th><td><a href="/v2/search?q=PS3566%20.A834%20S65&amp;source%5B0%5D=catalog&amp;record=1711897">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Soldier’s heart, Paulsen, 1998; record shows 813 P332SO</td></tr>
<tr><th scope="row">Those Courageous Women of the Civil War, 1998: cover.</th><td><a href="/v2/search?q=E628%20.Z45%201998&amp;source%5B0%5D=catalog&amp;record=1719275">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Those courageous women of the Civil War, Zeinert, 1998</td></tr>
<tr><th scope="row">No Man’s Land, 1999: cover.</th><td><a href="/v2/search?q=PS3552%20.A7676%20N6&amp;source%5B0%5D=catalog&amp;record=1719145">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; No man’s land, Bartoletti, 1999; record shows 813 B292N</td></tr>
<tr><th scope="row">Draw History: Civil War, 1999: cover.</th><td><a href="/v2/search?q=E468.9%20.S7%201999&amp;source%5B0%5D=catalog&amp;record=1820245">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Draw history: Civil War, Spellman, 1999; record shows 743 SP743D</td></tr>
<tr><th scope="row">Letters from Vinnie, 1999: cover.</th><td><a href="/v2/search?q=PS3569%20.A268%20L48%201999&amp;source%5B0%5D=catalog&amp;record=1809698">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Letters from Vinnie, Sappey, 1999; record shows 813 SA241L</td></tr>
<tr><th scope="row">A Confederate Girl, 2000: cover.</th><td><a href="/v2/search?q=E605%20.B5%202000&amp;source%5B0%5D=catalog&amp;record=1820357">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; A Confederate girl, Berry, 2000</td></tr>
<tr><th scope="row">Why Fight?, 2000: cover.</th><td><a href="/v2/search?q=E459%20.N33%202000&amp;source%5B0%5D=catalog&amp;record=1873087">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Why fight?, Naden, 2000</td></tr>
<tr><th scope="row">Rebel Hart, 2000: cover.</th><td><a href="/v2/search?q=PS3558%20.E479124%20R46%202000&amp;source%5B0%5D=catalog&amp;record=1820913">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Rebel Hart, Hemingway, 2000</td></tr>
<tr><th scope="row">Weapons of War, 2000: cover.</th><td><a href="/v2/search?q=E491%20.S85%202000&amp;source%5B0%5D=catalog&amp;record=1841225">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Weapons of war, Stewart, 2000</td></tr>
<tr><th scope="row">The Civil War: A History in Documents, 2000: cover.</th><td><a href="/v2/search?q=E464%20.S48%202001&amp;source%5B0%5D=catalog&amp;record=1873115">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; The Civil War: a history in documents, Seidman, 2001 (page says 2000)</td></tr>
<tr><th scope="row">Standing Like a Stonewall, 2001: cover.</th><td><a href="/v2/search?q=E467.1%20.J15%20R6%202001&amp;source%5B0%5D=catalog&amp;record=1879274">Catalog record</a></td><td>Likely</td><td>catalog: call-number search finds one record, title and date agree; Standing like a stone wall, Robertson, 2001; record shows 921 J14R</td></tr>
</tbody>
</table>
HTML],
    ['British Voices from South Asia', <<<'HTML'
<p><a href="/v2/special/exhibitions/british-voices">/v2/special/exhibitions/british-voices</a>. None of its 103 pictures and clips could be linked yet (4 held back). Most items were anonymous loans to the 1996 exhibition, so LSU has no record of them. Where LSU owns the same edition, the match is held back for a curator to decide.</p>
HTML],
    ['Creole Echoes', <<<'HTML'
<p><a href="/v2/special/exhibitions/creole">/v2/special/exhibitions/creole</a>. 101 of 147 pictures and clips link to where they are held (8 sure, 93 likely), and 21 held back.</p>
<table>
<thead><tr><th scope="col">Item</th><th scope="col">Where to find it</th><th scope="col">Match</th><th scope="col">How it was matched</th></tr></thead>
<tbody>
<tr><th scope="row">Engraving. Creole ladies with fans in The Grandissimes. George Washington Cable. (New York: C. Scribner’s Sons, 1899).</th><td><a href="/v2/search?q=PS%201244%20G6%201899&amp;source%5B0%5D=catalog&amp;record=98545">Catalog record</a></td><td>Likely</td><td>Catalog: The Grandissimes, illus. A. Herter, 1899, PS1244 .G6 1899; call no. agrees</td></tr>
<tr><th scope="row">Photo Etching. “La Belle Creole Cigar and Tobacco Factory” in Groenevelt, Carl E. New Orleans Illustrated in Photo Etching (New Orleans: F.F. Hansell and Bro…</th><td><a href="/v2/search?q=F%20379%20N543%20G76&amp;source%5B0%5D=catalog&amp;record=454494">Catalog record</a></td><td>Likely</td><td>Catalog: Groenevelt, New Orleans illustrated in photo etching, 1892, F379 .N543 G76; only result</td></tr>
<tr><th scope="row">Sheet Music. “La Belle Créole. Polka de Salon” by H. E. Lehmann. (New Orleans, H.E. Lehmann, nd.) in Music Collection of New Orleans Imprints.</th><td><a href="/v2/search?q=%22M1%20.M86%22&amp;source%5B0%5D=catalog&amp;record=53410">Catalog record</a></td><td>Likely</td><td>Collection-level: Music collection of New Orleans imprints, M1 .M86 LARA; Box 3 no. 33 not itemised</td></tr>
<tr><th scope="row">Pamphlet. Discours de l’Honorable F.P. Poché...Sur Les Créoles de la Louisiane prononcé le 7 Février, 1886, jour des Créoles à l’exposition…</th><td><a href="/v2/search?q=F%20380%20C9%20P63&amp;source%5B0%5D=catalog&amp;record=437386">Catalog record</a></td><td>Likely</td><td>Catalog: Poché, Discours ... sur les créoles, 1886, F380 .C9 P63; only result</td></tr>
<tr><th scope="row">Engraving. W.C.C. Claiborne. in A History of Louisiana. Vol.3. Alcée Fortier. (New York: Goupil &amp; co. of Paris, Manzi, Joyant &amp; co., successors, 1904).</th><td><a href="/v2/search?q=F%20369%20F74%201904a&amp;source%5B0%5D=catalog&amp;record=1942343">Catalog record</a></td><td>Likely</td><td>Catalog: Fortier, A history of Louisiana, 1904, F369 .F74 1904A. Credit reads F393, a typo for F369 (the other Fortier captions)</td></tr>
<tr><th scope="row">Pamphlet. La Louisiane. Ses Grands Avantages Attractifs Pour Les Émigrants. (New Orleans: Imprimerie de la “Renaissance Louisianaise,” 1886).</th><td><a href="/v2/search?q=F%20375%20L868&amp;source%5B0%5D=catalog&amp;record=437419">Catalog record</a></td><td>Likely</td><td>Catalog: La Louisiane. Ses grands avantages attractifs pour les émigrants, F375 .L868; catalog dates it 1866, caption 1886</td></tr>
<tr><th scope="row">Engraving. Louisiana Purchase in A History of Louisiana.Vol.3. Alcée Fortier. (New York: Goupil &amp; co. of Paris, Manzi, Joyant &amp; co., successors, 1904).</th><td><a href="/v2/search?q=F%20369%20F74%201904a&amp;source%5B0%5D=catalog&amp;record=1942343">Catalog record</a></td><td>Likely</td><td>Catalog: Fortier, A history of Louisiana, 1904, F369 .F74 1904A (v.3)</td></tr>
<tr><th scope="row">Broadside. “Slave Sale Notice” in Facsimile Collection.</th><td><a href="/v2/search?q=Facsimile%20collection&amp;source%5B0%5D=catalog&amp;record=2735800">Catalog record</a></td><td>Likely</td><td>Collection-level: Facsimile collection, OS:F; name and location agree</td></tr>
<tr><th scope="row">Sheet Music. “La Polka Des Chats.” by J. Monna (New Orleans: P. Werlein, 1894) in Music Collection of New Orleans Imprints.</th><td><a href="/v2/search?q=%22M1%20.M86%22&amp;source%5B0%5D=catalog&amp;record=53410">Catalog record</a></td><td>Likely</td><td>Collection-level: Music collection of New Orleans imprints, M1 .M86; Box 7 no. 2 not itemised</td></tr>
<tr><th scope="row">Drama. La famille créole. Auguste Lussan. (New Orleans: Fremaux et Alfred Moret, 1837).</th><td><a href="/v2/search?q=PQ%203939%20L87%20F3&amp;source%5B0%5D=catalog&amp;record=59992">Catalog record</a></td><td>Likely</td><td>Catalog: Lussan, La famille créole, 1837, PQ3939 .L87 F3; only result</td></tr>
<tr><th scope="row">Stereograph. “No. 420. Old Houses; St. Peters &amp; Chartres.” George François Mugnier, about 1880–1910. Albumen prints.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-gfm:37">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: MODS title &quot;No. 420. Old Houses; St. Peters &amp; Chartres&quot;, Mugnier, Mss. 1089, 1552. Text changes to &quot;Louisiana Digital Library&quot;</td></tr>
<tr><th scope="row">Photographs. New Orleans French Quarter. Mugnier Collection.</th><td><a href="/v2/search?q=George%20Fran%C3%A7ois%20Mugnier%20stereographs%20and%20photographs&amp;source%5B0%5D=catalog&amp;record=1255181">Catalog record</a>, <a href="/sites/default/files/sc/findaid/1785mugnier.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: George François Mugnier stereographs and photographs, U:105 (finding aid 1785mugnier.pdf). Caption is for five photographs, no single record</td></tr>
<tr><th scope="row">Stereograph. “No. 418. Old Houses; Toulouse &amp; Dauphine.” George François Mugnier, about 1880–1910. Albumen prints.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-gfm:36">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: MODS &quot;No. 418. Old Houses; Toulouse &amp; Dauphine&quot;, Mugnier, Mss. 1089, 1552</td></tr>
<tr><th scope="row">Stereograph. “No. 375; Old House, French Quarters.” George François Mugnier, about 1880–1910. Albumen prints.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-gfm:32">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: MODS &quot;No. 375; Old House, French Quarters&quot;, Mugnier, Mss. 1089, 1552</td></tr>
<tr><th scope="row">Stereograph. “No. 374; Old Spanish House Royal St.” George François Mugnier, about 1880–1910. Albumen prints.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-gfm:31">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: MODS &quot;No. 374; Old Spanish House Royal St.&quot;, Mugnier, Mss. 1089, 1552</td></tr>
<tr><th scope="row">Engraving. “Vue d’une fenêtre d’hôtel, le dimanche matin.” in Almanach de la Louisiane (New Orleans: Francis Bouvain, 1866).</th><td><a href="/v2/search?q=AY%2072%20N4%20A54&amp;source%5B0%5D=catalog&amp;record=69808">Catalog record</a></td><td>Likely</td><td>Catalog: Almanach de la Louisiane, AY72 .N4 A54 1866; caption 1866 agrees</td></tr>
<tr><th scope="row">Travel Guide. Historical Sketch Book and Guide to New Orleans. William Head Coleman. (New York: W.H. Coleman, 1885).</th><td><a href="/v2/search?q=F%20379%20N5%20C7&amp;source%5B0%5D=catalog&amp;record=514159">Catalog record</a></td><td>Likely</td><td>Catalog: Coleman, Historical sketch book and guide to New Orleans, 1885, F379 .N5 C7 1885; only result</td></tr>
<tr><th scope="row">Engraving. The Battle of New Orleans in A History of Louisiana. Vol.3. Alcée Fortier. (New York: Goupil &amp; co. of Paris, Manzi, Joyant &amp; co., successors, 1904).</th><td><a href="/v2/search?q=F%20369%20F74%201904a&amp;source%5B0%5D=catalog&amp;record=1942343">Catalog record</a></td><td>Likely</td><td>Catalog: Fortier, A history of Louisiana, 1904, F369 .F74 1904A (v.2)</td></tr>
<tr><th scope="row">Drama. France et Espagne, ou La Louisiane en 1768 et 1769. Louis Placide Canonge. (New Orleans: 1850).</th><td><a href="/v2/search?q=PQ%202203%20C47%20F7&amp;source%5B0%5D=catalog&amp;record=81606">Catalog record</a></td><td>Likely</td><td>Catalog: Canonge, France et Espagne, 1850, PQ2203 .C47 F7; only result</td></tr>
<tr><th scope="row">Engraving. Andrew Jackson in A History of Louisiana. Vol.2. Alcée Fortier. (New York: Goupil &amp; co. of Paris, Manzi, Joyant &amp; co., successors, 1904).</th><td><a href="/v2/search?q=F%20369%20F74%201904a&amp;source%5B0%5D=catalog&amp;record=1942343">Catalog record</a></td><td>Likely</td><td>Catalog: Fortier, A history of Louisiana, 1904, F369 .F74 1904A</td></tr>
<tr><th scope="row">Memoir. Réflexions sur la campagne du Général André Jackson en Louisiane, en 1814 et 1815. Bernard Marigny. (New Orleans, Sollée, 1848).</th><td><a href="/v2/search?q=E%20355.6%20M37&amp;source%5B0%5D=catalog&amp;record=412382">Catalog record</a></td><td>Likely</td><td>Catalog: Marigny, Réflexions sur la campagne du Général André Jackson, 1848, E355.6 .M37; only result</td></tr>
<tr><th scope="row">Drama. Les Martyrs de la Louisiane. Auguste Lussan (Donaldsonville, La.: E. Martin &amp; F. Prou, 1839).</th><td><a href="/v2/search?q=PQ%203939%20L87%20M3&amp;source%5B0%5D=catalog&amp;record=59698">Catalog record</a></td><td>Likely</td><td>Catalog: Lussan, Les martyrs de la Louisiane, 1839, PQ3939 .L87 M3; only result</td></tr>
<tr><th scope="row">Engraving. “O’Reilley.” in A History of Louisiana. Vol.2. Alcée Fortier. (New York: Goupil &amp; co. of Paris, Manzi, Joyant &amp; co., successors, 1904).</th><td><a href="/v2/search?q=F%20369%20F74%201904a&amp;source%5B0%5D=catalog&amp;record=1942343">Catalog record</a></td><td>Likely</td><td>Catalog: Fortier, A history of Louisiana, 1904, F369 .F74 1904A (v.2)</td></tr>
<tr><th scope="row">Poetry. Mil huit cent quatorze et mil huit cent quinze. Tullius Saint-Céran. (New Orleans: Gaux, 1839).</th><td><a href="/v2/search?q=E%20356%20N5%20S2&amp;source%5B0%5D=catalog&amp;record=417340">Catalog record</a></td><td>Likely</td><td>Catalog: Saint-Céran, Mil huit cent quatorze et mil huit cent quinze, E356 .N5 S2; catalog dates it 1838, caption 1839</td></tr>
<tr><th scope="row">Pamphlet. A Critical Dialogue Between Aboo and Caboo on a New Book, or A Grandissime Ascension. Adrien Rouquette. (Mingo City [New Orleans]: Great publishing…</th><td><a href="/v2/search?q=PS%201244%20G7%20R6&amp;source%5B0%5D=catalog&amp;record=982652">Catalog record</a></td><td>Likely</td><td>Catalog: Rouquette, Critical dialogue between Aboo and Caboo, 1880, PS1244 .G7 R6; only result</td></tr>
<tr><th scope="row">MS Letter, George Washington Cable to M. Savini, 1875. in George Washington Cable Miscellany.</th><td><a href="/v2/search?q=George%20Washington%20Cable%20miscellany&amp;source%5B0%5D=catalog&amp;record=2651712">Catalog record</a></td><td>Likely</td><td>Collection-level: George Washington Cable miscellany, W:37; name and location agree</td></tr>
<tr><th scope="row">Engraving. George Washington Cable, in Titcomb Collection.</th><td><a href="/v2/search?q=Titcomb%20papers%20and%20picture%20collection&amp;source%5B0%5D=catalog&amp;record=1254694">Catalog record</a></td><td>Likely</td><td>Collection-level: Charles C. Titcomb papers and picture collection, E:73; location agrees</td></tr>
<tr><th scope="row">Fiction. Chita: a memory of Last Island. Lafcadio Hearn. (New York, Harper &amp; Brothers, 1889).</th><td><a href="/v2/search?q=PS1917%20.C5%20LARA&amp;source%5B0%5D=catalog&amp;record=983317">Catalog record</a></td><td>Likely</td><td>Catalog: Hearn, Chita: a memory of Last Island, 1889, PS1917 .C5 LARA; only result for this query</td></tr>
<tr><th scope="row">Fiction. The Grandissimes. A Story of Creole life. George Washington Cable. (New York: C. Scribner’s Sons, 1880).</th><td><a href="/v2/search?q=PS%201244%20G6%201880&amp;source%5B0%5D=catalog&amp;record=1955622">Catalog record</a></td><td>Likely</td><td>Catalog: Cable, The Grandissimes, 1880, PS1244 .G6 1880; only result</td></tr>
<tr><th scope="row">Fiction. Old Creole Days. George Washington Cable. (New York: C. Scribner’s Sons, 1879).</th><td><a href="/v2/search?q=PS1244%20.O6%20LARA&amp;source%5B0%5D=catalog&amp;record=982655">Catalog record</a></td><td>Likely</td><td>Catalog: Cable, Old Creole days, 1879, PS1244 .O6 LARA; only result for this query</td></tr>
<tr><th scope="row">Poetry. Meschacébéennes, poésies. Dominique Rouquette (Paris: Librairie de Sauvaugnat, 1839).</th><td><a href="/v2/search?q=PQ%203939%20R62%20M4&amp;source%5B0%5D=catalog&amp;record=91062">Catalog record</a></td><td>Likely</td><td>Catalog: D. Rouquette, Meschacébéennes, 1839, PQ3939 .R62 M4 1839; only result</td></tr>
<tr><th scope="row">Fiction. La Nouvelle Atala. Chahta Ima [Adrien Rouquette]. (New Orleans, Imprimerie du Propagateur Catholique, 1879).</th><td><a href="/v2/search?q=PQ%203939%20R6%20A65&amp;source%5B0%5D=catalog&amp;record=173841">Catalog record</a></td><td>Likely</td><td>Catalog: Rouquette, La nouvelle Atala, 1879, PQ3939 .R6 A65; only result</td></tr>
<tr><th scope="row">Sheet Music.”La Savane. Ballade Créole.”in Gottschalk, “Miscellaneous selections for Piano.” (New York, Boston, 1853–1893).</th><td><a href="/v2/search?q=M%2020%20G687%20M5&amp;source%5B0%5D=catalog&amp;record=85004">Catalog record</a></td><td>Likely</td><td>Catalog: Gottschalk, [Miscellaneous selections for piano], 1853-1893, M20 .G687 M5; only result</td></tr>
<tr><th scope="row">History. Nos Hommes et Notre Histoire. Rodolphe Lucien Desdunes. (Montréal: Arbour &amp; Dupont, 1911).</th><td><a href="/v2/search?q=F%20380%20C9%20D47&amp;source%5B0%5D=catalog&amp;record=515411">Catalog record</a></td><td>Likely</td><td>Catalog: Desdunes, Nos hommes et notre histoire, 1911, F380 .C9 D47; only result</td></tr>
<tr><th scope="row">Drama. The Octoroon, or Life in Louisiana. Dion Boucicault. (New York: Samuel French, 1859).</th><td><a href="/v2/search?q=PR%204161%20B2%20O3&amp;source%5B0%5D=catalog&amp;record=52321">Catalog record</a></td><td>Likely</td><td>Catalog: Boucicault, The octoroon, 1859, PR4161 .B2 O3 1859; first of two (1861 second)</td></tr>
<tr><th scope="row">Drama. Richard III, Drame en Cinq Actes, En Prose. Victor Séjour. (Paris: D. Giraud et J Dagneau, 1852).</th><td><a href="/v2/search?q=PQ%203939%20S3%20R5&amp;source%5B0%5D=catalog&amp;record=61894">Catalog record</a></td><td>Likely</td><td>Catalog: Séjour, Richard III, 1852, PQ3939 .S3 R5; only result</td></tr>
<tr><th scope="row">Photograph. Charles Gayarré. The Crescent City Illustrated, Prospectus. Jewell &amp; Prescott.</th><td><a href="/v2/search?q=Crescent%20City%20illustrated%20prospectus&amp;source%5B0%5D=catalog&amp;record=1199358">Catalog record</a></td><td>Likely</td><td>Collection-level: The Crescent City illustrated, Jewell &amp; Prescott, 1872, W:51; location agrees</td></tr>
<tr><th scope="row">Sheet Music “La Marseillaise” (New Orleans: W.H. Leeson, nd.) in Hart-Bonnecaze-Duncan Family Papers.</th><td><a href="/v2/search?q=Hart-Bonnecaze-Duncan%20family%20papers&amp;source%5B0%5D=catalog&amp;record=1171556">Catalog record</a>, <a href="/sites/default/files/sc/findaid/3371m.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: Hart-Bonnecaze-Duncan family papers, OS:H; finding aid 3371m.pdf</td></tr>
<tr><th scope="row">Pamphlet. Du Panlatinisme: nécessité d’une alliance entre la France et la Confédération du Sud. Alfred Mercier. (Paris, Librairie Centrale, 186?).in Pecquet du…</th><td><a href="/v2/search?q=Pecquet%20du%20Bellet%20de%20Verton%20and%20Kariouk%20family%20papers&amp;source%5B0%5D=catalog&amp;record=1619725">Catalog record</a>, <a href="/sites/default/files/sc/findaid/4702.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: Pecquet du Bellet de Verton and Kariouk family papers, 49:14; finding aid 4702.pdf</td></tr>
<tr><th scope="row">Pamphlet. Les Yankees, Fondateurs d’Esclavage Aux États-Unis. Charles Deléry. (Paris: Librairie Centrale, 1864). in Pecquet du Bellet de Verton and Kariouk…</th><td><a href="/v2/search?q=Pecquet%20du%20Bellet%20de%20Verton%20and%20Kariouk%20family%20papers&amp;source%5B0%5D=catalog&amp;record=1619725">Catalog record</a>, <a href="/sites/default/files/sc/findaid/4702.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: Pecquet du Bellet de Verton and Kariouk family papers, 49:14; finding aid 4702.pdf</td></tr>
<tr><th scope="row">Pamphlet. “Etrenne offerte aux abonnés de l’Athénée”, Alfred Mercier, (1888) in Pamphlets, Alfred Mercier.</th><td><a href="/v2/search?q=PQ%203939%20M5%20A6&amp;source%5B0%5D=catalog&amp;record=63986">Catalog record</a></td><td>Likely</td><td>Catalog: Mercier, [Pamphlets], 1860-1894, PQ3939 .M5 A6; only result (no. 5 not itemised)</td></tr>
<tr><th scope="row">Pamphlet. “La fièvre jaune, sa manière d’être à l’égard des étrangers à la Nouvelle-Orléans et dans les campagnes”. Alfred Mercier. (Paris, Delahaye, 1860). in…</th><td><a href="/v2/search?q=PQ%203939%20M5%20A6&amp;source%5B0%5D=catalog&amp;record=63986">Catalog record</a></td><td>Likely</td><td>Catalog: Mercier, [Pamphlets], 1860-1894, PQ3939 .M5 A6; only result (no. 1 not itemised)</td></tr>
<tr><th scope="row">Photograph. “Alfred Mercier”. in A History of Louisiana.Vol.3. Alcée Fortier. (New York: Goupil &amp; co. of Paris, Manzi, Joyant &amp; co., successors, 1904).</th><td><a href="/v2/search?q=F%20369%20F74%201904a&amp;source%5B0%5D=catalog&amp;record=1942343">Catalog record</a></td><td>Likely</td><td>Catalog: Fortier, A history of Louisiana, 1904, F369 .F74 1904A (v.4)</td></tr>
<tr><th scope="row">Fiction. Le vieux Salomon, ou une famille d’esclaves au XIXème siecle. Charles Testut. (New Orleans, 1872).</th><td><a href="/v2/search?q=PQ%203939%20T4%20V5&amp;source%5B0%5D=catalog&amp;record=81302">Catalog record</a></td><td>Likely</td><td>Catalog: Testut, Le vieux Salomon, 1872, PQ3939 .T4 V5 1872; first (2003 reprint second)</td></tr>
<tr><th scope="row">Fiction. L’Habitation Saint-Ybars ou Maîtres et Esclaves en Louisiane. Récit Social. Alfred Mercier (New Orleans: Imprimerie franco-américaine (E. Antoine)…</th><td><a href="/v2/search?q=PQ%203939%20M5%20H3&amp;source%5B0%5D=catalog&amp;record=169152">Catalog record</a></td><td>Likely</td><td>Catalog: Mercier, L'habitation Saint-Ybars, 1881, PQ3939 .M5 H3 1881; first of five</td></tr>
<tr><th scope="row">Manuscript Poem.”À la Louisiane.” Adrien Rouquette. in Rouquette (Adrien) Papers.</th><td><a href="/v2/search?q=Adrien%20Rouquette%20papers&amp;source%5B0%5D=catalog&amp;record=3353497">Catalog record</a>, <a href="/sites/default/files/sc/findaid/0750.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: Adrien Rouquette papers, A:15; finding aid 0750.pdf</td></tr>
<tr><th scope="row">Engraving. “Choctaw Indian Squaws” in New Orleans Characters. Léon Joseph Frémaux. (New Orleans: Peychaud &amp; Garcia, 1876).</th><td><a href="/v2/search?q=N%206435%20N65%20F75&amp;source%5B0%5D=catalog&amp;record=75996">Catalog record</a></td><td>Likely</td><td>Catalog: Frémaux, New Orleans characters, 1876, N6435 .N65 F75; only result</td></tr>
<tr><th scope="row">Photograph. “Bayou Lacombe” in Titcomb Collection</th><td><a href="/v2/search?q=Titcomb%20papers%20and%20picture%20collection&amp;source%5B0%5D=catalog&amp;record=1254694">Catalog record</a></td><td>Likely</td><td>Collection-level: Charles C. Titcomb papers and picture collection, E:73</td></tr>
<tr><th scope="row">Photograph. “Chapel at Chinchuba” in Life of the Abbé Rouquette. Susan B. Elder. (New Orleans: L. Graham co., 1913)</th><td><a href="/v2/search?q=PQ%203939%20R6%20E53&amp;source%5B0%5D=catalog&amp;record=102544">Catalog record</a></td><td>Likely</td><td>Catalog: Elder, Life of the Abbé Adrien Rouquette, 1913, PQ3939 .R6 E53; only result</td></tr>
<tr><th scope="row">Engraving. “Picture of A Rouquette” in Life of the Abbé Rouquette. Susan B. Elder. (New Orleans: L. Graham co., 1913).</th><td><a href="/v2/search?q=PQ%203939%20R6%20E53&amp;source%5B0%5D=catalog&amp;record=102544">Catalog record</a></td><td>Likely</td><td>Catalog: Elder, Life of the Abbé Adrien Rouquette, 1913, PQ3939 .R6 E53; only result</td></tr>
<tr><th scope="row">Sheet Music. “Zozo Mokeur.” W.T. Francis. Paroles de Chatah-Imah [Adrien Rouquette] (New Orleans: L.Grunewald, 1887).</th><td><a href="/v2/search?q=Emmanuel%20Chol%20papers&amp;source%5B0%5D=catalog&amp;record=2653581">Catalog record</a>, <a href="/sites/default/files/sc/findaid/1780m.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: Emmanuel Chol papers; finding aid 1780m.pdf</td></tr>
<tr><th scope="row">Drama. Le Comte de Carmagnola. Louis Placide Canonge. (New Orleans, Courier de la Louisiane, 1856).</th><td><a href="/v2/search?q=PQ%202203%20C47%20C6&amp;source%5B0%5D=catalog&amp;record=81605">Catalog record</a></td><td>Likely</td><td>Catalog: Canonge, Le comte de Carmagnola, 1856, PQ2203 .C47 C6; only result</td></tr>
<tr><th scope="row">Photograph. Louis Placide Canonge. in The Crescent City Illustrated, Prospectus. Jewell &amp; Prescott.</th><td><a href="/v2/search?q=Crescent%20City%20illustrated%20prospectus&amp;source%5B0%5D=catalog&amp;record=1199358">Catalog record</a></td><td>Likely</td><td>Collection-level: The Crescent City illustrated, Jewell &amp; Prescott, 1872, W:51</td></tr>
<tr><th scope="row">“À l’Opéra”. Léona Queyrouze. in Queyrouze (Léona) Papers.</th><td><a href="/v2/search?q=Queyrouze%20Barel%20papers&amp;source%5B0%5D=catalog&amp;record=1533120">Catalog record</a>, <a href="/sites/default/files/sc/findaid/1204.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: Léona Queyrouze Barel papers (X:96-101; credit UU:71); finding aid 1204.pdf</td></tr>
<tr><th scope="row">Manuscript Letter. Louis Placide Canonge to Henri Vignaud, Feb, 12, 1869. in Vignaud papers.</th><td><a href="/v2/search?q=Henry%20Vignaud%20papers&amp;source%5B0%5D=catalog&amp;record=2787090">Catalog record</a>, <a href="/sites/default/files/sc/findaid/1281.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: Henry Vignaud papers, C:66; finding aid 1281.pdf</td></tr>
<tr><th scope="row">Photograph. “Melle. VICTORIA LECÈNE, l’une des lauréates de l’institution Bernard Couvent, couronnée publiquement par M. Lanusse (photographie prise en 1867).”…</th><td><a href="/v2/search?q=F%20380%20C9%20D47&amp;source%5B0%5D=catalog&amp;record=515411">Catalog record</a></td><td>Likely</td><td>Catalog: Desdunes, Nos hommes et notre histoire, 1911, F380 .C9 D47</td></tr>
<tr><th scope="row">Engraving. “Crataegus aestivalis” (May Haw) in The Silva of North America. Charles Sprague Sargent. (Boston: Houghton, Mifflin and Co., 1892)</th><td><a href="/v2/search?q=QK%20481%20S24&amp;source%5B0%5D=catalog&amp;record=600413">Catalog record</a></td><td>Likely</td><td>Catalog: Sargent, The silva of North America, 1890-1902, QK481 .S24 OVER; only result (credit says McIlhenny Collection)</td></tr>
<tr><th scope="row">Newspaper Clipping. Letter from Combes, president of the Academy of Sciences and Letters in Bordeaux. L’Abeille, March, 1st 1885. in Queyrouze Papers.</th><td><a href="/v2/search?q=Queyrouze%20Barel%20papers&amp;source%5B0%5D=catalog&amp;record=1533120">Catalog record</a>, <a href="/sites/default/files/sc/findaid/1204.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: Léona Queyrouze Barel papers; finding aid 1204.pdf</td></tr>
<tr><th scope="row">De l’Indulgence. Léona Queyrouze (New Orleans: Imprimerie Franco-Américaine, 1884).</th><td><a href="/v2/search?q=PQ%203939%20B27%20D4&amp;source%5B0%5D=catalog&amp;record=60501">Catalog record</a></td><td>Likely</td><td>Catalog: Queyrouze, De l'indulgence, 1884, PQ3939 .B27 D4; only result</td></tr>
<tr><th scope="row">Five Photographs of Léona Queyrouze. in Queyrouze Papers.</th><td><a href="/v2/search?q=Queyrouze%20Barel%20papers&amp;source%5B0%5D=catalog&amp;record=1533120">Catalog record</a>, <a href="/sites/default/files/sc/findaid/1204.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: Léona Queyrouze Barel papers. Same caption as #91; the data file gives its image so the script can pick it</td></tr>
<tr><th scope="row">Five Photographs of Léona Queyrouze. in Queyrouze Papers.</th><td><a href="/v2/search?q=Queyrouze%20Barel%20papers&amp;source%5B0%5D=catalog&amp;record=1533120">Catalog record</a>, <a href="/sites/default/files/sc/findaid/1204.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: Léona Queyrouze Barel papers. Same caption as #90; the data file gives its image</td></tr>
<tr><th scope="row">Newspaper Clipping. “Vision” in Queyrouze Papers.</th><td><a href="/v2/search?q=Queyrouze%20Barel%20papers&amp;source%5B0%5D=catalog&amp;record=1533120">Catalog record</a>, <a href="/sites/default/files/sc/findaid/1204.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: Léona Queyrouze Barel papers; finding aid 1204.pdf</td></tr>
<tr><th scope="row">Essay Collection. Strange True Stories of Louisiana. George Washington Cable. (New York: C. Scribner’s Sons, 1889).</th><td><a href="/v2/search?q=PS%201244%20S8%201889&amp;source%5B0%5D=catalog&amp;record=1932722">Catalog record</a></td><td>Likely</td><td>Catalog: Cable, Strange true stories of Louisiana, 1889, PS1244 .S8 1889; only result</td></tr>
<tr><th scope="row">Photograph. Sidonie de la Houssaye’s Home. in Emma T Stafford. Sidonie de la Houssaye Collection.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p120701coll19:3892">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: MODS &quot;Original de la Houssaye home postcard&quot;, Mss. 1445, U:104 Folder 1:4</td></tr>
<tr><th scope="row">Manuscript fiction. Les Quarteronnes de la Nouvelle-Orléans. Sidonie de la Houssaye. in Sidonie de la Houssaye Papers.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p120701coll19:3824">Louisiana Digital Library</a></td><td>Likely</td><td>A page of vol. 6 (Mss. 105, F:17 v.6). Its group (Groups, #10) has a caption on every picture, so it takes the group’s link as a figure entry: LDL Octavia la quarteronne is Mss. 105, F:17 Volume 6, the same volume. Same caption as #102; the data file gives its image</td></tr>
<tr><th scope="row">Manuscript fiction. Les Quarteronnes de la Nouvelle-Orléans. Sidonie de la Houssaye. in Sidonie de la Houssaye Papers.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p120701coll19:3824">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: MODS &quot;Octavia la quarteronne&quot;, Mss. 105, F:17 Volume 6. Same caption as #101; the data file gives its image</td></tr>
<tr><th scope="row">Fiction. Les Quarteronnes de la Nouvelle-Orléans. Sidonie de la Houssaye. (Bonnet Carré, La.: Imprimerie de Meschacébé, 1894).</th><td><a href="/v2/search?q=PQ%203939%20D35%20Q3&amp;source%5B0%5D=catalog&amp;record=60994">Catalog record</a></td><td>Likely</td><td>Catalog: La Houssaye, Les quarteronnes de la Nouvelle-Orléans, 1894-1895, PQ3939 .D35 Q3 1894 V.1; first of three</td></tr>
<tr><th scope="row">Advertising Card. Opening of a School in Franklin, LA by Mme de la Houssaye and Miss Wallis (1882). in Emma T Stafford, Sidonie de la Houssaye Collection.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p120701coll19:3692">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: MODS school opening announcement, 1882, Mss. 1445, U:104 Folder 1:5</td></tr>
<tr><th scope="row">Funeral Notice. Sidonie de la Houssaye. in Emma T Stafford, Sidonie de la Houssaye Collection.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p120701coll19:4254">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: MODS funeral notice, 1894 Feb. 19, Mss. 1445, U:104 Folder 1:5</td></tr>
<tr><th scope="row">Sheet Music. “Bamboula. Danse des Nègres.” in Gottschalk, “Miscellaneous selections for Piano.” (New York, Boston, 1853–1893).</th><td><a href="/v2/search?q=M%2020%20G687%20M5&amp;source%5B0%5D=catalog&amp;record=85004">Catalog record</a></td><td>Likely</td><td>Catalog: Gottschalk, [Miscellaneous selections for piano], M20 .G687 M5 (no. 1)</td></tr>
<tr><th scope="row">Sheet Music. “Le Bananier.”in Gottschalk, “Miscellaneous selections for Piano.” (New York, Boston, 1853–1893).</th><td><a href="/v2/search?q=M%2020%20G687%20M5&amp;source%5B0%5D=catalog&amp;record=85004">Catalog record</a></td><td>Likely</td><td>Catalog: Gottschalk, [Miscellaneous selections for piano], M20 .G687 M5 (no. 2)</td></tr>
<tr><th scope="row">Sheet Music. “Gottschalk’s Choicest Compositions” in Gottschalk, “Miscellaneous selections for Piano.” (New York, Boston, 1853–1893).</th><td><a href="/v2/search?q=M%2020%20G687%20M5&amp;source%5B0%5D=catalog&amp;record=85004">Catalog record</a></td><td>Likely</td><td>Catalog: Gottschalk, [Miscellaneous selections for piano], M20 .G687 M5 (credit omits M5; no. 14)</td></tr>
<tr><th scope="row">Sheet Music. “Creole Songs from New Orleans in the Negro Dialect.” Clara Gottschalk Peterson. (New Orleans: L.Grunewald Co., 1909)</th><td><a href="/v2/search?q=Creole%20songs%20from%20New%20Orleans%20in%20the%20negro%20dialect&amp;source%5B0%5D=catalog&amp;record=4020337">Catalog record</a></td><td>Likely</td><td>Catalog: Peterson, Creole songs from New Orleans in the negro-dialect, 1909, M1668.8 .P5 1909 OVER; only result</td></tr>
<tr><th scope="row">Sheet Music. “La Belle Créole” Basile Barès. (New Orleans: A. Elie., n.d.) in Music Collection of New Orleans Imprints.</th><td><a href="/v2/search?q=%22M1%20.M86%22&amp;source%5B0%5D=catalog&amp;record=53410">Catalog record</a></td><td>Likely</td><td>Collection-level: Music collection of New Orleans imprints, M1 .M86 (Box 2 no. 2)</td></tr>
<tr><th scope="row">Sheet Music “La Louisianaise. Valse Brillante.” Basile Barès. (New Orleans: A.E. Blackmar, 1884).</th><td><a href="/v2/search?q=M%2032%20B37%20L68&amp;source%5B0%5D=catalog&amp;record=75483">Catalog record</a></td><td>Likely</td><td>Catalog: Barès, La Louisianaise. Valse brillante, 1884, M32 .B37 L68 OVER; only result</td></tr>
<tr><th scope="row">Engraving. “Basile Barès”. in Nos Hommes et Notre Histoire. Rodolphe Lucien Desdunes. (Montréal: Arbour &amp; Dupont, 1911).</th><td><a href="/v2/search?q=F%20380%20C9%20D47&amp;source%5B0%5D=catalog&amp;record=515411">Catalog record</a></td><td>Likely</td><td>Catalog: Desdunes, Nos hommes et notre histoire, 1911, F380 .C9 D47.; facing p 164</td></tr>
<tr><th scope="row">Sheet Music.”La Coquette.” Basile Barès. (New Orleans: A. Elie, 1866) in Music Collection of New Orleans Imprints.</th><td><a href="/v2/search?q=%22M1%20.M86%22&amp;source%5B0%5D=catalog&amp;record=53410">Catalog record</a></td><td>Likely</td><td>Collection-level: Music collection of New Orleans imprints, M1 .M86 (Box 2 no. 2d)</td></tr>
<tr><th scope="row">Sheet Music. “La Créole. Souvenir de la Louisiane.” Basile Barès. (New Orleans, A.E. Blackmar, 1869) in Hart-Bonnecaze-Duncan Family papers.</th><td><a href="/v2/search?q=Hart-Bonnecaze-Duncan%20family%20papers&amp;source%5B0%5D=catalog&amp;record=1171556">Catalog record</a>, <a href="/sites/default/files/sc/findaid/3371m.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: Hart-Bonnecaze-Duncan family papers, OS:H; finding aid 3371m.pdf</td></tr>
<tr><th scope="row">Engraving. “Mystic Crew of Comus”. The Illustrated London News. May 8, 1858 in Southern Scenes Engravings.</th><td><a href="/v2/search?q=Southern%20scenes%20engravings&amp;source%5B0%5D=catalog&amp;record=3364786">Catalog record</a></td><td>Likely</td><td>Collection-level: Southern scenes engravings, 1853-1876; only result</td></tr>
<tr><th scope="row">Manuscript. Official Declaration of the Foundation of “L’Athénée” (1882).</th><td><a href="/v2/search?q=L%27Ath%C3%A9n%C3%A9e%20Louisianais%20papers&amp;source%5B0%5D=catalog&amp;record=2145795">Catalog record</a></td><td>Likely</td><td>Collection-level: L'Athénée Louisianais papers, 1876-1919, UU:86; location agrees</td></tr>
<tr><th scope="row">Journal. Comptes-Rendus de l’Athénée Louisianais. 1880.</th><td><a href="/v2/search?q=AS%2036%20L85&amp;source%5B0%5D=catalog&amp;record=271047">Catalog record</a></td><td>Likely</td><td>Catalog: Comptes-rendus de l'Athénée louisianais, AS36 .L85; only result</td></tr>
<tr><th scope="row">Pamphlet. De l’utilité de la langue française aux Etats-Unis. Octave Huard. (New Orleans: Imprimerie Franco-Américaine, 1882).</th><td><a href="/v2/search?q=PC%202073%20H8&amp;source%5B0%5D=catalog&amp;record=75437">Catalog record</a></td><td>Likely</td><td>Catalog: Huard, De l'utilité de la langue française aux Etats-Unis, 1882, PC2073 .H8; only result</td></tr>
<tr><th scope="row">Engraving. “Dr. L. Roudanez, patriote créole, fondateur et propriétaire de la Tribune de la Nouvelle-Orléans.” in Nos Hommes et Notre Histoire. Rodolphe Lucien…</th><td><a href="/v2/search?q=F%20380%20C9%20D47&amp;source%5B0%5D=catalog&amp;record=515411">Catalog record</a></td><td>Likely</td><td>Catalog: Desdunes, Nos hommes et notre histoire, 1911, F380 .C9 D47</td></tr>
<tr><th scope="row">Libretto. Le Pré Aux Clercs. Ferdinand Hérold, paroles de M.E. Planard. (New York: F.G. Berteau, n.d.)</th><td><a href="/v2/search?q=ML%2050%20H566%20P73&amp;source%5B0%5D=catalog&amp;record=78110">Catalog record</a></td><td>Likely</td><td>Catalog: Hérold, Le pré-aux-clercs, ML50 .H566 P73; only result</td></tr>
<tr><th scope="row">Libretto. Robert Le Diable. Giacomo Meyerbeer (Napoleonville, LA: Impr. du pionnier de l’Assomption, 1858).</th><td><a href="/v2/search?q=ML%2050%20M623%20R62%201858&amp;source%5B0%5D=catalog&amp;record=953631">Catalog record</a></td><td>Likely</td><td>Catalog: Meyerbeer, Robert le diable, 1858, ML50 .M623 R62 1858; only result</td></tr>
<tr><th scope="row">Libretto. Silvain. Jean François Marmontel, M. Grétry. (Paris, Merlin, 1770).</th><td><a href="/v2/search?q=848%20M345s&amp;source%5B0%5D=catalog&amp;record=691085">Catalog record</a></td><td>Likely</td><td>Catalog: Marmontel, Silvain, 1770, 848 M345S; only result</td></tr>
<tr><th scope="row">Photograph. French Opera House. in Mugnier Collection.</th><td><a href="/v2/search?q=George%20Fran%C3%A7ois%20Mugnier%20photographs%20and%20exhibit%20catalog&amp;source%5B0%5D=catalog&amp;record=1255180">Catalog record</a>, <a href="/sites/default/files/sc/findaid/1728m.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: George François Mugnier photographs and exhibit catalog, U:104; finding aid 1728m.pdf</td></tr>
<tr><th scope="row">Invitation for the Opera (1889) in Charles Clark Family Papers.</th><td><a href="/v2/search?q=Charles%20Clark%20and%20family%20papers&amp;source%5B0%5D=catalog&amp;record=1254792">Catalog record</a>, <a href="/sites/default/files/sc/findaid/3982.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: Charles Clark and family papers, UU:254; finding aid 3982.pdf</td></tr>
<tr><th scope="row">Newspaper Clipping. “Le Sonnet Impromptu.” Léona Queyrouze, 1892. in Léona Queyrouze Papers.</th><td><a href="/v2/search?q=Queyrouze%20Barel%20papers&amp;source%5B0%5D=catalog&amp;record=1533120">Catalog record</a>, <a href="/sites/default/files/sc/findaid/1204.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: Léona Queyrouze Barel papers; finding aid 1204.pdf</td></tr>
<tr><th scope="row">Engraving. “Carmen” in L’Opéra et Ses Hôtes sous la direction de G. de Beauplan. Fernand Armant. (New Orleans, 18—).</th><td><a href="/v2/search?q=L%27opera%20et%20ses%20hotes&amp;source%5B0%5D=catalog&amp;record=78957">Catalog record</a></td><td>Likely</td><td>Catalog: Armant, L'opéra et ses hôtes, 1881, ML1711.8 .N5 A75; only result. Credit reads ML 1171.8, a typo</td></tr>
<tr><th scope="row">Engraving. Sarah Bernhardt in Le voyage de Sarah Bernhardt en Amérique. Marie Colombier (Paris: M. Dreyfous, 1881).</th><td><a href="/v2/search?q=PN%202638%20B5%20C7&amp;source%5B0%5D=catalog&amp;record=63468">Catalog record</a></td><td>Likely</td><td>Catalog: Colombier, Le voyage de Sarah Bernhardt en Amérique, 1881, PN2638 .B5 C7; only result</td></tr>
<tr><th scope="row">Poetry. Les Vagabondes, poésies américaines. Camille Thierry (Paris: E. Lemerre, éditeur; Bordeaux: De Laporte, éditeur, 1874.) (image group)</th><td><a href="/v2/search?q=PS%203019%20T5%20V3&amp;source%5B0%5D=catalog&amp;record=983452">Catalog record</a></td><td>Likely</td><td>Catalog: Thierry, Les vagabondes, 1874, PS3019 .T5 V3 LARA; first (2004 reprint second)</td></tr>
<tr><th scope="row">Sheet Music. Proclamation de Soulouque aux Haïtiens. Chanson épique. Henri Fourrier. (N.O., Wehrmann, 1859) in Musical composition of Henri Fourrier, 1855–1888…</th><td><a href="/v2/search?q=M%203.1%20F68&amp;source%5B0%5D=catalog&amp;record=29207">Catalog record</a></td><td>Likely</td><td>Catalog: [Musical compositions of Henri Fourrier], 1855-1888, M3.1 .F68; only result</td></tr>
<tr><th scope="row">Political Essay. Nojoque. Une Grave Question Pour Un Continent. H.R. Helper. Traduction française par L. Placide Canonge. (New Orleans: Impr. de la “Plume de…</th><td><a href="/v2/search?q=E%20185.61%20H485&amp;source%5B0%5D=catalog&amp;record=404221">Catalog record</a></td><td>Likely</td><td>Catalog: Helper, Nojoque; une grave question pour un continent, 1867, E185.61 .H485; only result</td></tr>
<tr><th scope="row">Poetry. Préludes de L’Antoniade. Adrien Rouquette. (New Orleans, L Marchand, 1860). (image group)</th><td><a href="/v2/search?q=PQ%203939%20R6%20A66&amp;source%5B0%5D=catalog&amp;record=60304">Catalog record</a></td><td>Likely</td><td>Catalog: Rouquette, Préludes de L'Antoniade, 1860, PQ3939 .R6 A66; only result</td></tr>
<tr><th scope="row">Poetry. Les Savanes, poésies américaines. Adrien Rouquette. (Paris: J. Labitte; New Orleans: A. Moret, 1841). (image group)</th><td><a href="/v2/search?q=PQ%203939%20R6%20A72&amp;source%5B0%5D=catalog&amp;record=173858">Catalog record</a></td><td>Likely</td><td>Catalog: Rouquette, Les savanes, 1841, PQ3939 .R6 A72; only result</td></tr>
<tr><th scope="row">Five Photographs of Léona Queyrouze. in Queyrouze Papers. (image group)</th><td><a href="/v2/search?q=Queyrouze%20Barel%20papers&amp;source%5B0%5D=catalog&amp;record=1533120">Catalog record</a>, <a href="/sites/default/files/sc/findaid/1204.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: Léona Queyrouze Barel papers; finding aid 1204.pdf</td></tr>
<tr><th scope="row">MS letters, Léona Queyrouze to Émile Zola and reply from Zola. in Queyrouze Papers. (image group)</th><td><a href="/v2/search?q=Queyrouze%20Barel%20papers&amp;source%5B0%5D=catalog&amp;record=1533120">Catalog record</a>, <a href="/sites/default/files/sc/findaid/1204.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: Léona Queyrouze Barel papers; finding aid 1204.pdf</td></tr>
<tr><th scope="row">Manuscript poem. “Vision”. in Queyrouze Papers. (image group)</th><td><a href="/v2/search?q=Queyrouze%20Barel%20papers&amp;source%5B0%5D=catalog&amp;record=1533120">Catalog record</a>, <a href="/sites/default/files/sc/findaid/1204.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: Léona Queyrouze Barel papers; finding aid 1204.pdf</td></tr>
<tr><th scope="row">Manuscript. Official Declaration of the Foundation of “L’Athénée” (1882). (image group)</th><td><a href="/v2/search?q=L%27Ath%C3%A9n%C3%A9e%20Louisianais%20papers&amp;source%5B0%5D=catalog&amp;record=2145795">Catalog record</a></td><td>Likely</td><td>Collection-level: L'Athénée Louisianais papers, UU:86</td></tr>
<tr><th scope="row">Newspaper. Le Spiritualiste de la Nouvelle-Orléans. (New Orleans: Jos. Barthet, 1857–58). (image group)</th><td><a href="/v2/search?q=Spiritualiste%20de%20la%20Nouvelle-Orleans&amp;source%5B0%5D=catalog&amp;record=1559636">Catalog record</a></td><td>Likely</td><td>Catalog: Le Spiritualiste de la Nouvelle-Orléans, 1858, BF1002 .S6; first (1857 Le Spiritualiste third)</td></tr>
</tbody>
</table>
HTML],
    ['Free People of Color in Louisiana', <<<'HTML'
<p><a href="/v2/special/exhibitions/fpoc">/v2/special/exhibitions/fpoc</a>. 4 of 4 pictures and clips link to where they are held (4 likely).</p>
<table>
<thead><tr><th scope="col">Item</th><th scope="col">Where to find it</th><th scope="col">Match</th><th scope="col">How it was matched</th></tr></thead>
<tbody>
<tr><th scope="row">A. Sampson, letter introducing the sculptor Eugène Warburg to Monsieur Lafaure in Paris, November 23, 1852.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/fpoc-p16313coll51:32095">Louisiana Digital Library</a></td><td>Likely</td><td>LDL: A. Sampson letter introducing Eugène Warburg, 1852-11-23; source 2008.0237.1, Williams Research Center, THNOC</td></tr>
<tr><th scope="row">Andrew Durnford’s memorandum book, 1855–1858, kept at St. Rosalie Plantation, Plaquemines Parish.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/fpoc-p16313coll51:42140">Louisiana Digital Library</a></td><td>Likely</td><td>LDL: Andrew Durnford memorandum book, 1855-1858; source MSS 485, THNOC</td></tr>
<tr><th scope="row">A page of the register: each entry gives a name, color, age, birthplace, occupation and when the person was allowed to stay.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/fpoc-p16313coll51:41908">Louisiana Digital Library</a></td><td>Likely</td><td>LDL: Register of free colored persons entitled to remain in the state, vol. 1, 1840-1856; source AA 430, Louisiana Division, New Orleans Public Library</td></tr>
<tr><th scope="row">Sheriff’s sale of a lot of ground from the succession of John Taylor, a free man of color, at the City Hotel, November 7, 1860.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/fpoc-p16313coll51:38254">Louisiana Digital Library</a></td><td>Likely</td><td>LDL: E. T. Parker broadside, 1860; source Sheriff’s Sale Broadside Collection, MSS 176, THNOC</td></tr>
</tbody>
</table>
HTML],
    ['From Red Stick to River Capital', <<<'HTML'
<p><a href="/v2/special/exhibitions/brhistory">/v2/special/exhibitions/brhistory</a>. 29 of 45 pictures and clips link to where they are held (20 sure, 9 likely).</p>
<table>
<thead><tr><th scope="col">Item</th><th scope="col">Where to find it</th><th scope="col">Match</th><th scope="col">How it was matched</th></tr></thead>
<tbody>
<tr><th scope="row">Convict laborers building a levee, about 1895–1905.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p15140coll12:108">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: LDL lsu-sc-p15140coll12:108, MODS title and date agree and its thumbnail is the same picture</td></tr>
<tr><th scope="row">The river steamer J. M. White loaded with cotton, off Baton Rouge, about 1895–1905.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p15140coll12:461">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: LDL lsu-sc-p15140coll12:461, MODS title and date agree and its thumbnail is the same picture</td></tr>
<tr><th scope="row">Baton Rouge after the Confederate attack of August 1862.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p15140coll12:40">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: LDL lsu-sc-p15140coll12:40, MODS title and date agree and its thumbnail is the same picture</td></tr>
<tr><th scope="row">United States Army officers in camp at Baton Rouge, 1861–1865.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p15140coll12:651">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: LDL lsu-sc-p15140coll12:651, MODS title and date agree and its thumbnail is the same picture</td></tr>
<tr><th scope="row">United States Army encampment, Baton Rouge, 1862.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p15140coll12:647">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: LDL lsu-sc-p15140coll12:647, MODS title and date agree and its thumbnail is the same picture</td></tr>
<tr><th scope="row">St. Joseph’s Convent, Baton Rouge, about 1909.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p16313coll10:1432">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: LDL lsu-sc-p16313coll10:1432, MODS title and date agree and its thumbnail is the same picture</td></tr>
<tr><th scope="row">High School, Baton Rouge, about 1908.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p16313coll10:628">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: LDL lsu-sc-p16313coll10:628, MODS title and date agree and its thumbnail is the same picture</td></tr>
<tr><th scope="row">Masonic Temple, Baton Rouge, about 1910.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p16313coll10:886">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: LDL lsu-sc-p16313coll10:886, MODS title and date agree and its thumbnail is the same picture</td></tr>
<tr><th scope="row">“Playbill, Academy Hall, May 19, 1864.”</th><td><a href="https://lib.lsu.edu/sites/default/files/sc/findaid/0615m.pdf">Finding aid</a></td><td>Likely</td><td>LDL: no playbill record. Finding aid 0615m.pdf: Violette (Eugene M.) Collection</td></tr>
<tr><th scope="row">View of Standard Oil Co.’s plant, Baton Rouge, 1907–1929.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p16313coll10:1747">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: LDL lsu-sc-p16313coll10:1747, MODS title and date agree and its thumbnail is the same picture</td></tr>
<tr><th scope="row">Baton Rouge, Louisiana: The Greatest of Fresh Water Harbors.</th><td><a href="/v2/search?q=%22F379%20.B33%20B36%22&amp;source%5B0%5D=catalog&amp;record=437480">Catalog record</a></td><td>Likely</td><td>Catalog first for &quot;F379 .B33 B36&quot;: Baton Rouge, Louisiana, the greatest of fresh water harbors…, Baton Rouge Chamber of Commerce; title and publisher agree</td></tr>
<tr><th scope="row">Electric streetcar on Lafayette Street between Third and Convention Streets, 1898.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p15140coll12:140">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: LDL lsu-sc-p15140coll12:140, MODS title and date agree and its thumbnail is the same picture</td></tr>
<tr><th scope="row">Advertisement for Baton Rouge Female Institute, 1837.</th><td><a href="https://lib.lsu.edu/sites/default/files/sc/findaid/3194.pdf">Finding aid</a></td><td>Likely</td><td>LDL: no record. Finding aid 3194.pdf: Laycock (John Taylor and Family) Papers</td></tr>
<tr><th scope="row">“LSU Comus Edic,” photograph, 1916–1917.</th><td><a href="https://lib.lsu.edu/sites/default/files/sc/findaid/2224.pdf">Finding aid</a></td><td>Likely</td><td>LDL: no record. Finding aid 2224.pdf: Stopher (Henry Wallace) Papers</td></tr>
<tr><th scope="row">Arsène Lacarrière Latour, Plano de la Villa de Baton Rouge, laid out on Elias Beauregard’s land in November 1806; copy certified 1809.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p16313coll57:130">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: LDL lsu-sc-p16313coll57:130, MODS title and date agree and its thumbnail is the same picture</td></tr>
<tr><th scope="row">“Longwood Plantation Advertisement,” undated.</th><td><a href="https://lib.lsu.edu/sites/default/files/sc/findaid/3458m.pdf">Finding aid</a></td><td>Likely</td><td>LDL: no record. Finding aid 3458m.pdf: Gianelloni (Sabin J., Sr.) Family Papers</td></tr>
<tr><th scope="row">LSU running back Lora Hinton (number 24), 1972–1975.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-ua-uap:2159">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: LDL lsu-ua-uap:2159, MODS title and date agree and its thumbnail is the same picture</td></tr>
<tr><th scope="row">William F. Tunnard carriage and harness factory, Main and Church Streets, about 1855.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-brt:13">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: LDL lsu-sc-brt:13, MODS title and date agree and its thumbnail is the same picture</td></tr>
<tr><th scope="row">Baton Rouge Sugar Refinery, 1901.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p15140coll12:39">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: LDL lsu-sc-p15140coll12:39, MODS title and date agree and its thumbnail is the same picture</td></tr>
<tr><th scope="row">President Thomas D. Boyd speaking at the dedication of the new campus, April 30, 1926.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-ua-uap:1344">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: LDL lsu-ua-uap:1344, MODS title and date agree and its thumbnail is the same picture</td></tr>
<tr><th scope="row">Louisiana State University Stadium, postcard, 1925–1936.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-ua-uap:1362">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: LDL lsu-ua-uap:1362, MODS title and date agree and its thumbnail is the same picture</td></tr>
<tr><th scope="row">Hill Memorial Library on the old LSU campus, 1905.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p15140coll12:194">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: LDL lsu-sc-p15140coll12:194, MODS title and date agree and its thumbnail is the same picture</td></tr>
<tr><th scope="row">Louisiana State Capitol and grounds for the funeral of Huey P. Long, September 12, 1935.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-ua-uap:1674">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: LDL lsu-ua-uap:1674, MODS title and date agree and its thumbnail is the same picture</td></tr>
<tr><th scope="row">State Capitol, Baton Rouge, postcard, 1904.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p16313coll10:1495">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link checked: LDL lsu-sc-p16313coll10:1495, MODS title and date agree and its thumbnail is the same picture</td></tr>
<tr><th scope="row">Andrew Lytle, “Baton Rouge National Cemetery,” n.d. The cemetery opened in 1867. Evergreens such as holly, wild peach, and bay lined its shell-covered walks.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p15140coll12:754">Louisiana Digital Library</a></td><td>Sure</td><td>The caption’s own inline link, LDL lsu-sc-p15140coll12:754: title and photographer agree and its thumbnail is the same picture; moved to the end of a credit line</td></tr>
<tr><th scope="row">A. M. Robinson, “Gas-powered Tractor,” circa 1920s. The introduction of gas-powered tractors improved agricultural work and made it more financially successful.</th><td><a href="https://lib.lsu.edu/sites/default/files/sc/findaid/3458m.pdf">Finding aid</a></td><td>Likely</td><td>LDL: no record. Finding aid 3458m.pdf: Gianelloni (Sabin J., Sr.) Family Papers</td></tr>
<tr><th scope="row">Jasper Ewing, “Cars on the Steps of the State Capitol,” circa 1939. The steps of the “new” state capitol building have always been a popular place for…</th><td><a href="https://lib.lsu.edu/sites/default/files/sc/findaid/3141.pdf">Finding aid</a></td><td>Likely</td><td>LDL: no record. Finding aid 3141.pdf: Jasper G. Ewing and Sons Photographs and Papers</td></tr>
<tr><th scope="row">Jasper Ewing, “Webb Moss Gin,” circa 1930s. This rare photograph shows employees working at Sidney B. Webb’s moss factory located in a black residential section…</th><td><a href="https://lib.lsu.edu/sites/default/files/sc/findaid/3141.pdf">Finding aid</a></td><td>Likely</td><td>LDL: no record. Finding aid 3141.pdf: Jasper G. Ewing and Sons Photographs and Papers</td></tr>
<tr><th scope="row">A. E. Woolley, “Baton Rouge Bus Boycott,” 1953. Woolley was one of a few photographers determined to record this historic event. In 1953 Baton Rouge was the…</th><td><a href="https://lib.lsu.edu/sites/default/files/sc/findaid/4650.pdf">Finding aid</a></td><td>Likely</td><td>LDL: no record. Finding aid 4650.pdf: Woolley (A.E.) Photographs and Papers</td></tr>
</tbody>
</table>
HTML],
    ['John James Audubon in Louisiana', <<<'HTML'
<p><a href="/v2/special/exhibitions/audubon">/v2/special/exhibitions/audubon</a>. 90 of 95 pictures and clips link to where they are held (90 likely).</p>
<table>
<thead><tr><th scope="col">Item</th><th scope="col">Where to find it</th><th scope="col">Match</th><th scope="col">How it was matched</th></tr></thead>
<tbody>
<tr><th scope="row">American Redstart</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:2">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:2, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Barred Owl Strix nebulosa [now Strix varia]Folio edition, plate 46</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:3">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:3, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Bewick’s Long-tailed Wren</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:4">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:4, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Black-billed Cuckoo [Yellow-billed Cuckoo]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:5">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:5, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Blue-green Warbler [now Cerulean Warbler]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:6">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:6, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Bonaparte Fly Catcher [i.e. Canada Warbler]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:7">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:7, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Carolina Parrot [now Carolina Parakeet, extinct]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:8">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:8, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Children’s Warbler [now Yellow Warbler]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:9">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:9, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Golden-winged Woodpecker [now Northern Flicker]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:11">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:11, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Indigo Bird [now Indigo Bunting]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:15">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:15, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Louisiana Water Thrush [now Louisiana Waterthrush]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:17">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:17, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Mocking Bird [now Northern Mockingbird]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:20">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:20, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Prairie Warbler</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:23">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:23, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Prothonotary Warbler</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:24">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:24, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Red Tailed Hawk</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:27">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:27, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Roscoe’s Yellow-throat [now Common Yellowthroat]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:28">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:28, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Selby’s Flycatcher [Hooded Warbler]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:29">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:29, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Summer Red Bird [now Summer Tanager]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:31">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:31, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">“Swainson’s Warbler” [Magnolia Warbler]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:32">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:32, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Swallow-tailed Hawk [now Swallow-tailed Kite]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:33">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:33, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Tennessee Warbler</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:34">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:34, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Yellow Throat Warbler [now Yellow-throated Warbler]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:37">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:37, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">American Oyster-catcher [now American Oystercatcher]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:1">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:1, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Chipping Bunting [now Chipping Sparrow]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:10">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:10, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Great Blue Heron</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:12">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:12, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Green Heron Ardea virescens, Linnaeus [now Butorides virescens]Octavo edition, plate 367</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:13">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:13, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Hudsonian Curlew [now Whimbrel]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:14">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:14, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Knot or Ash-colored / Red-breasted Sandpiper [now Red Knot]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:25">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:25, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Least Tern Sterna minuta, Linnaeus [now Sternula antillarum]Octavo edition, plate 439</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:16">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:16, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Mallard Anas boschas, Linnaeus [now Anas platyrhynchos]Octavo edition, plate 385</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:18">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:18, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Mississippi Kite</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:19">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:19, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Pied-billed Dobchick [now Pied-billed Grebe]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:21">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:21, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Pine Creeping Wood-warbler [now Pine Warbler]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:22">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:22, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Red-cockaded Woodpecker</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:26">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:26, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Spotted Sandpiper, or Tatler</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:30">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:30, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">White Ibis Ibis alba, Linnaeus [now Eudocimus albus]Octavo edition, plate 360</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:35">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:35, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Wood Duck or Summer Duck [now Wood Duck]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:36">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:36, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Yellow-throated Vireo, or Greenlet</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:39">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:39, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Yellow-breasted Rail [now Yellow Rail]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jja:38">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jja:38, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">American Flamingo</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:21">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:21, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Drawing Black-bellied Plover</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:19">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:19</td></tr>
<tr><th scope="row">Proof Black-bellied Plover</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:20">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:20</td></tr>
<tr><th scope="row">Bell’s Vireo or Greenlet</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:34">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:34, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Drawing Black-throated Waxwing or Bohemian Chatterer [now Bohemian Waxwing]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:13">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:13</td></tr>
<tr><th scope="row">Proof Black-throated Waxwing or Bohemian Chatterer [now Bohemian Waxwing]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:14">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:14</td></tr>
<tr><th scope="row">Canadian Woodpecker</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:44">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:44, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Coerulean Wood Warbler [now Cerulean Warbler]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:8">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:8, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Clapper Rail or Salt-water Marsh Hen</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:18">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:18, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Common Mocking Bird [now Northern Mockingbird]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:11">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:11, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Common Gallinule [now Common Moorhen]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:17">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:17, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Drawing Common Tern</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:23">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:23</td></tr>
<tr><th scope="row">Proof Common Tern</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:24">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:24</td></tr>
<tr><th scope="row">Drawing Curled-crested Phaleris [now Crested Auklet]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:28">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:28</td></tr>
<tr><th scope="row">Proof Curled-crested Phaleris [now Crested Auklet]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:29">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:29</td></tr>
<tr><th scope="row">Drawing Downy Woodpecker</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:45">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:45</td></tr>
<tr><th scope="row">Proof Downy Woodpecker</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:15">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:15</td></tr>
<tr><th scope="row">Drawing Harris’s Finch [now Harris’s Sparrow]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:32">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:32</td></tr>
<tr><th scope="row">Proof Harris’s Finch [now Harris’s Sparrow]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:33">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:33</td></tr>
<tr><th scope="row">Hemlock Warbler [now Blackburnian Warbler]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:7">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:7, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Drawing Ivory Gull</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:25">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:25</td></tr>
<tr><th scope="row">Proof Ivory Gull</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:26">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:26</td></tr>
<tr><th scope="row">Knobbed-billed Phaleris [now Least Auklet]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:30">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:30, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Least Flycatcher</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:38">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:38, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Drawing Missouri Meadowlark [now Western Meadowlark]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:53">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:53</td></tr>
<tr><th scope="row">Proof Missouri Meadowlark [now Western Meadowlark]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:35">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:35</td></tr>
<tr><th scope="row">Mourning Ground Warbler [now Mourning Warbler]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:9">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:9, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Red-bellied Nuthatch [now Red-breasted Nuthatch]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:43">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:43, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Red-eyed Vireo</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:42">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:42, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Rocky Mountain Plover [now Mountain Plover]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:52">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:52, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Saffron-headed Marsh Black-bird or Yellow-headed Troopial [now Yellow-headed Blackbird]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:12">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:12, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Sandwich Tern</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:22">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:22, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Slender-billed Guillemot [now Marbled Murrelet]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:31">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:31, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Sora Rail [now Sora]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:49">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:49, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Sparrow Falcon [now American Kestrel]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:5">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:5, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Tennessee Swamp Warbler [now Tennessee Warbler]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:10">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:10, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Tufted Puffin</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:27">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:27, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Virginian Rail [now Virginia Rail]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:50">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:50, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Welcome Partridge [now Crested Bobwhite]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:47">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:47, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Drawing Western Shore Lark [now Horned Lark]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:39">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:39</td></tr>
<tr><th scope="row">Proof Western Shore Lark [now Horned Lark]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:40">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:40</td></tr>
<tr><th scope="row">Whooping Crane</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:51">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:51, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Drawing Willow Ptarmigan or Willow Grouse [now Willow Ptarmigan]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:48">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:48</td></tr>
<tr><th scope="row">Proof Willow Ptarmigan or Willow Grouse [now Willow Ptarmigan]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:16">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:16</td></tr>
<tr><th scope="row">Wilson’s Flycatching Warbler [now Wilson’s Warbler]</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:6">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:6, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Drawing Yellow-bellied Flycatcher</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:36">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:36</td></tr>
<tr><th scope="row">Proof Yellow-bellied Flycatcher</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:37">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:37</td></tr>
<tr><th scope="row">Yellow-billed Cuckoo</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-jjadp:46">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-jjadp:46, already linked from the bird’s name; title matches</td></tr>
<tr><th scope="row">Manuscript of “Children’s Warbler.”</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-mcilhenny:3">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-mcilhenny:3: John James Audubon manuscript of Children’s warbler, before 1831, Mss. 5190, 1 page (E.A. McIlhenny Natural History Collection); empty caption, placed by image</td></tr>
<tr><th scope="row">John James Audubon’s manuscript of “Scipio and the Bear,” for Ornithological Biography, before 1831. (image group)</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-mcilhenny:7">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-mcilhenny:7: John James Audubon manuscript of Bear killing (Scipio and the bear), before 1831, Mss. 5189, 4 pages; the group has the 4 pages (manuscript-the-bear-1…4); lead to read: John James Audubon’s manuscript of “Scipio and the Bear,” for Ornithological Biography, before 1831</td></tr>
<tr><th scope="row">John James Audubon’s manuscript of “The Hurricane,” for Ornithological Biography, before 1831. (image group)</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-mcilhenny:6">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-sc-mcilhenny:6: John James Audubon manuscript of The hurricane, before 1831, Mss. 5188, 4 pages; the group shows 3 (manuscript-the-hurricane-1…3); lead to read: John James Audubon’s manuscript of “The Hurricane,” for Ornithological Biography, before 1831</td></tr>
</tbody>
</table>
HTML],
    ['Louisiana for Bibliophiles', <<<'HTML'
<p><a href="/v2/special/exhibitions/louisiana-for-bibliophiles">/v2/special/exhibitions/louisiana-for-bibliophiles</a>. 45 of 72 pictures and clips link to where they are held (2 sure, 43 likely), and 4 held back.</p>
<table>
<thead><tr><th scope="col">Item</th><th scope="col">Where to find it</th><th scope="col">Match</th><th scope="col">How it was matched</th></tr></thead>
<tbody>
<tr><th scope="row">Pierre-Clément de Laussat, Mémoires sur ma vie. Pau: E. Vignancourt, 1831.</th><td><a href="/v2/search?q=Laussat%20M%C3%A9moires%20sur%20ma%20vie&amp;source%5B0%5D=catalog&amp;record=3539880">Catalog record</a></td><td>Likely</td><td>Catalog first: Mémoires sur ma vie… Laussat, 1831, F374 .L26 1831 VAULT; title, author, date agree (caption credit “Vault 020”)</td></tr>
<tr><th scope="row">Bookplate of Pierre-Clément de Laussat, in Collection complète des travaux de M. Mirabeau l’aîné, à l’Assemblée Nationale. Paris: Devaux, 1792.</th><td><a href="/v2/search?q=%22DC146%20.M7%20A15%22&amp;source%5B0%5D=catalog&amp;record=454834">Catalog record</a></td><td>Likely</td><td>Catalog, only result: Collection complette des travaux de M. Mirabeau…, 1791–1792, DC146 .M7 A15</td></tr>
<tr><th scope="row">Frontispiece</th><td><a href="/v2/search?q=%22DC136%20.A2%20D44%22&amp;source%5B0%5D=catalog&amp;record=533462">Catalog record</a></td><td>Likely</td><td>Catalog, only result for &quot;DC136 .A2 D44&quot;: Collection des meilleurs ouvrages…, Du Gour, 1793; picture in group 1, which has no uncaptioned picture, so the link goes on the picture</td></tr>
<tr><th scope="row">Title page, inscribed by Favrot</th><td><a href="/v2/search?q=%22DC136%20.A2%20D44%22&amp;source%5B0%5D=catalog&amp;record=533462">Catalog record</a></td><td>Likely</td><td>Catalog, only result for &quot;DC136 .A2 D44&quot;: Collection des meilleurs ouvrages…, Du Gour, 1793; picture in group 1, which has no uncaptioned picture, so the link goes on the picture</td></tr>
<tr><th scope="row">Pierre-Louis Berquin-Duvallon, Vue de la colonie espagnole du Mississipi, ou des provinces de Louisiane et Floride Occidentale. Paris: Imprimerie Expeditive…</th><td><a href="/v2/search?q=%22F373%20.B53%22&amp;source%5B0%5D=catalog&amp;record=512181">Catalog record</a></td><td>Likely</td><td>Catalog, only result: Vue de la colonie espagnole du Mississipi…, Berquin-Duvallon, 1803, F373 .B53 LARA</td></tr>
<tr><th scope="row">Bookplate of the St. Francisville Library Co., in David Ramsay, The History of South-Carolina. Charleston: David Longworth, 1809.</th><td><a href="/v2/search?q=%22F269%20.R17%22&amp;source%5B0%5D=catalog&amp;record=2137918">Catalog record</a></td><td>Likely</td><td>Catalog, only result: The history of South-Carolina…, Ramsay, 1809, F269 .R17</td></tr>
<tr><th scope="row">St. Francisville Library Company membership receipt, signed by David McKeehan, librarian, 1815.</th><td><a href="https://lib.lsu.edu/sites/default/files/sc/findaid/1382.pdf">Finding aid</a></td><td>Likely</td><td>Finding aid 1382.pdf: Pirrie (James) Papers</td></tr>
<tr><th scope="row">Catalogue de la librairie de Gabriel Lavie. New Orleans: Félix Locquin, 1842.</th><td><a href="/v2/search?q=Catalogue%20de%20la%20librairie%20de%20Gabriel%20Lavie&amp;source%5B0%5D=catalog&amp;record=1091757">Catalog record</a></td><td>Likely</td><td>Catalog first: Catalogue de la librairie de Gabriel Lavie, 1842, Ephemera Collection Subgroup VI (caption credit “LARA AEU0459”); title and date agree</td></tr>
<tr><th scope="row">Photograph of Alfred Mercier, in Alcée Fortier, A History of Louisiana. New York: Goupil &amp; Co., 1904.</th><td><a href="/v2/search?q=%22F369%20.F74%201904A%22&amp;source%5B0%5D=catalog&amp;record=1942343">Catalog record</a></td><td>Likely</td><td>Catalog, only result: A history of Louisiana, Fortier, 1904, F369 .F74 1904A</td></tr>
<tr><th scope="row">Alfred Mercier, L’Habitation Saint-Ybars, ou maîtres et esclaves en Louisiane. New Orleans: Imprimerie Franco-Américaine, 1881.</th><td><a href="/v2/search?q=%22PQ3939%20.M5%20H3%22&amp;source%5B0%5D=catalog&amp;record=169152">Catalog record</a></td><td>Likely</td><td>Catalog first: L’habitation Saint-Ybars…, Mercier, 1881, PQ3939 .M5 H3 1881</td></tr>
<tr><th scope="row">Adrien Rouquette, in Susan B. Elder, Life of the Abbé Rouquette. New Orleans: L. Graham Co., 1913.</th><td><a href="/v2/search?q=%22PQ3939%20.R6%20E53%22&amp;source%5B0%5D=catalog&amp;record=102544">Catalog record</a></td><td>Likely</td><td>Catalog, only result: Life of the Abbe Adrien Roquette…, Elder, 1913, PQ3939 .R6 E53</td></tr>
<tr><th scope="row">Frontispiece, Marie-Atala</th><td><a href="/v2/search?q=%22PQ3939%20.R6%20A65%22&amp;source%5B0%5D=catalog&amp;record=173841">Catalog record</a></td><td>Likely</td><td>Catalog, only result for &quot;PQ3939 .R6 A65&quot;: La nouvelle Atala, Rouquette, 1879; picture in group 2, which has no uncaptioned picture, so the link goes on the picture</td></tr>
<tr><th scope="row">Title page Adrien Rouquette, La Nouvelle Atala. New Orleans: Propagateur Catholique, 1879.</th><td><a href="/v2/search?q=%22PQ3939%20.R6%20A65%22&amp;source%5B0%5D=catalog&amp;record=173841">Catalog record</a></td><td>Likely</td><td>Catalog, only result for &quot;PQ3939 .R6 A65&quot;: La nouvelle Atala, Rouquette, 1879; picture in group 2, which has no uncaptioned picture, so the link goes on the picture</td></tr>
<tr><th scope="row">Photograph of Léona Queyrouze</th><td><a href="https://lib.lsu.edu/sites/default/files/sc/findaid/1204.pdf">Finding aid</a></td><td>Likely</td><td>Finding aid 1204.pdf: Barel (Leona Queyrouze) Papers</td></tr>
<tr><th scope="row">Manuscript of Léona Queyrouze’s poem “Vision”</th><td><a href="https://lib.lsu.edu/sites/default/files/sc/findaid/1204.pdf">Finding aid</a></td><td>Likely</td><td>Finding aid 1204.pdf: Barel (Leona Queyrouze) Papers</td></tr>
<tr><th scope="row">Portrait of Sidonie de la Houssaye</th><td><a href="https://louisianadigitallibrary.org/islandora/search/%22Sidonie%20de%20la%20Houssaye%22?type=dismax">Louisiana Digital Library (search)</a>, <a href="https://lib.lsu.edu/sites/default/files/sc/findaid/0105.pdf">Finding aid</a></td><td>Likely</td><td>Finding aid 0105.pdf: La Houssaye (Sidonie de) Papers. LDL has no record for the portrait (lsu-sc-p15140coll19:3624 is a text page), so the existing search link stays. The credit now ends mid-sentence (“Her papers are also in the”), rewritten</td></tr>
<tr><th scope="row">Manuscript sources of George Washington Cable’s Strange True Stories of Louisiana. New York: C. Scribner’s Sons, 1889.</th><td><a href="/v2/search?q=PS1244%20.S8%201889&amp;source%5B0%5D=catalog&amp;record=1932722">Catalog record</a></td><td>Likely</td><td>Catalog, only result: Strange true stories of Louisiana, Cable, 1889, PS1244 .S8 1889</td></tr>
<tr><th scope="row">Police Code of the Parish of West Feliciana. Bayou Sara: Marks &amp; Turner, 1851.</th><td><a href="/v2/search?q=%22KFL599%20.W5%22&amp;source%5B0%5D=catalog&amp;record=3506952">Catalog record</a></td><td>Likely</td><td>Catalog first: Police code of the Parish of West Feliciana, 1851, KFL599 .W5 A35 1851 LARA</td></tr>
<tr><th scope="row">Charles Testut, Le vieux Salomon; ou, Une famille d’esclaves au XIXe siècle. New Orleans: [s.n.], 1872.</th><td><a href="/v2/search?q=%22PQ3939%20.T4%20V5%22&amp;source%5B0%5D=catalog&amp;record=81302">Catalog record</a></td><td>Likely</td><td>Catalog first: Le vieux Salomon…, Testut, 1872, PQ3939 .T4 V5 1872</td></tr>
<tr><th scope="row">Engraved title page</th><td><a href="/v2/search?q=Newcomb%20young%20lady%27s%20guide%20harmonious%20development%20christian%20character&amp;source%5B0%5D=catalog&amp;record=1248598">Catalog record</a></td><td>Likely</td><td>Catalog first: The young lady’s guide to the harmonious development of Christian character, Newcomb, 241 N43YX; picture in group 4, which has no uncaptioned picture, so the link goes on the picture</td></tr>
<tr><th scope="row">Page 196 Harvey Newcomb, The Young Lady’s Guide to the Harmonious Development of Christian Character. New York: M. W. Dodd, 1853.</th><td><a href="/v2/search?q=Newcomb%20young%20lady%27s%20guide%20harmonious%20development%20christian%20character&amp;source%5B0%5D=catalog&amp;record=1248598">Catalog record</a></td><td>Likely</td><td>Catalog first: The young lady’s guide to the harmonious development of Christian character, Newcomb, 241 N43YX; picture in group 4, which has no uncaptioned picture, so the link goes on the picture</td></tr>
<tr><th scope="row">Page 197 Harvey Newcomb, The Young Lady’s Guide to the Harmonious Development of Christian Character. New York: M. W. Dodd, 1853.</th><td><a href="/v2/search?q=Newcomb%20young%20lady%27s%20guide%20harmonious%20development%20christian%20character&amp;source%5B0%5D=catalog&amp;record=1248598">Catalog record</a></td><td>Likely</td><td>Catalog first: The young lady’s guide to the harmonious development of Christian character, Newcomb, 241 N43YX; picture in group 4, which has no uncaptioned picture, so the link goes on the picture</td></tr>
<tr><th scope="row">Cover Thomas Affleck, Affleck’s Southern Rural Almanac, and Plantation and Garden Calendar. Washington, Miss.: Thomas Affleck, 1851.</th><td><a href="/v2/search?q=%22AY81%20.F3%20A23%22&amp;source%5B0%5D=catalog&amp;record=98426">Catalog record</a></td><td>Likely</td><td>Catalog, only result for &quot;AY81 .F3 A23&quot;: Affleck’s southern rural almanac, and plantation and garden calendar, Affleck (the run, not 1851 alone); title, author and call number agree; picture in group 9, which has no uncaptioned picture, so the link goes on the picture</td></tr>
<tr><th scope="row">Raspberries Thomas Affleck, Affleck’s Southern Rural Almanac, and Plantation and Garden Calendar. Washington, Miss.: Thomas Affleck, 1851.</th><td><a href="/v2/search?q=%22AY81%20.F3%20A23%22&amp;source%5B0%5D=catalog&amp;record=98426">Catalog record</a></td><td>Likely</td><td>Catalog, only result for &quot;AY81 .F3 A23&quot;: Affleck’s southern rural almanac, and plantation and garden calendar, Affleck (the run, not 1851 alone); title, author and call number agree; picture in group 9, which has no uncaptioned picture, so the link goes on the picture</td></tr>
<tr><th scope="row">James Ewell, The Planter’s and Mariner’s Medical Companion. Philadelphia: John Bioren, 1807.</th><td><a href="/v2/search?q=RC81%20.E916%201807&amp;source%5B0%5D=catalog&amp;record=1262528">Catalog record</a></td><td>Likely</td><td>Catalog, only result: The planter’s and mariner’s medical companion, Ewell, 1807, RC81 .E916 1807</td></tr>
<tr><th scope="row">Abrégé de la grammaire espagnole. New Orleans: L. Fourcand, 1812.</th><td><a href="/v2/search?q=%22PC4105%20.A37%22&amp;source%5B0%5D=catalog&amp;record=75428">Catalog record</a></td><td>Likely</td><td>Catalog, only result: Abrégé de la grammaire espagnole, 1812, PC4105 .A37 LARA</td></tr>
<tr><th scope="row">Pierre Cherbonnier, Alphabet; ou, Méthode simple &amp; facile de montrer promptement à lire aux enfans ainsi qu’aux étrangers qui veulent apprendre le français. New…</th><td><a href="/v2/search?q=%22PC2109%20.C43%22&amp;source%5B0%5D=catalog&amp;record=1110835">Catalog record</a></td><td>Likely</td><td>Catalog, only result: Alphabet…, Cherbonnier, 1829, PC2109 .C43 LARA</td></tr>
<tr><th scope="row">B. Granet, Elements of the Latin Grammar. New Orleans: Gaux and L. Sollée, 1833.</th><td><a href="/v2/search?q=%22PA2087%20.G73%22&amp;source%5B0%5D=catalog&amp;record=75430">Catalog record</a></td><td>Likely</td><td>Catalog, only result: Elements of the Latin grammar…, Granet, 1833, PA2087 .G73 1833 LARA</td></tr>
<tr><th scope="row">The Confederate Speller. Mount Lebanon, La.: W. F. Wells, 1864.</th><td><a href="/v2/search?q=%22PE1145%20.W65%22&amp;source%5B0%5D=catalog&amp;record=75354">Catalog record</a></td><td>Likely</td><td>Catalog, only result: The Confederate speller, 1864, PE1145 .W65 1864 LARA</td></tr>
<tr><th scope="row">Louisiana English Grammar. Shreveport: Office of the South-Western, 1865.</th><td><a href="/v2/search?q=%22PE1111%20.S545%22&amp;source%5B0%5D=catalog&amp;record=76323">Catalog record</a></td><td>Likely</td><td>Catalog, only result: Louisiana English grammar, 1865, PE1111 .S545 1865 LARA</td></tr>
<tr><th scope="row">The Precious Promise Holy Bible. Philadelphia: John C. Winston Co., 1915. The map of Palestine and Huey P. Long’s notes on the endpapers.</th><td><a href="https://lib.lsu.edu/sites/default/files/sc/findaid/3653.pdf">Finding aid</a></td><td>Likely</td><td>Finding aid 3653.pdf: DeVol (H. Donald) Collection on Huey P. Long</td></tr>
<tr><th scope="row">Eliza Nicholson (1849–1896). From James Henry Harrison, Pearl Rivers, Publisher of the Picayune. New Orleans: Tulane University, 1932.</th><td><a href="/v2/search?q=%22PS2464%20.N2%20Z66%22&amp;source%5B0%5D=catalog&amp;record=52662">Catalog record</a></td><td>Likely</td><td>Catalog, only result: Pearl Rivers, publisher of the Picayune, Harrison, 1932, PS2464 .N2 Z66 1932</td></tr>
<tr><th scope="row">Henrietta McClendon Brock (1873–1948). From Proceedings of the Thirty-Seventh Annual Session of the Louisiana Press Association. [n.p.: n.p., 1916].</th><td><a href="/v2/search?q=Proceedings%20annual%20session%20Louisiana%20Press%20Association&amp;source%5B0%5D=catalog&amp;record=1553547">Catalog record</a></td><td>Likely</td><td>Catalog, only result: Proceedings of the … annual session, Louisiana Press Association, PN4844 .L6 L6 (the series)</td></tr>
<tr><th scope="row">Mattie McGrath (ca. 1867–1926)</th><td><a href="/v2/search?q=United%20Daughters%20of%20the%20Confederacy%20Louisiana%20Division%20collection%201922-1928&amp;source%5B0%5D=catalog&amp;record=3368751">Catalog record</a></td><td>Likely</td><td>No finding aid PDF (428.pdf, 0428.pdf: 404). Catalog first: United Daughters of the Confederacy, Louisiana Division collection, 1922–1928</td></tr>
<tr><th scope="row">The Concordia Eagle. Vidalia, Louisiana, 1873–1890.</th><td><a href="/v2/search?q=Concordia%20eagle%20Vidalia&amp;source%5B0%5D=catalog&amp;record=1258104">Catalog record</a></td><td>Likely</td><td>Catalog first: The Concordia eagle, Microfilm 986 (caption: Mf 986)</td></tr>
<tr><th scope="row">“Student Journalists on the Job,” 1932</th><td><a href="/v2/search?q=Marvin%20G.%20Osborn%20scrapbooks&amp;source%5B0%5D=catalog&amp;record=3259239">Catalog record</a></td><td>Likely</td><td>No finding aid PDF (1730.pdf: 404). Catalog, only result: Marvin G. Osborn scrapbooks, 1906, 1913–1956</td></tr>
<tr><th scope="row">Interior of the Reading Room, Hill Memorial Library, 1903–1904</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-ua-uap:476">Louisiana Digital Library</a></td><td>Sure</td><td>LDL lsu-ua-uap:476: Hill Memorial Library reading room, LSU Photograph Collection; its thumbnail is the same picture</td></tr>
<tr><th scope="row">Postcard of Alexandria Belles &amp; Public Library, 1910</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p16313coll10:1177">Louisiana Digital Library</a></td><td>Sure</td><td>LDL lsu-sc-p16313coll10:1177: Alexandria public library postcard, Louisiana Postcard Collection; its thumbnail is the same picture</td></tr>
<tr><th scope="row">Soldiers from the 34th Infantry Division, Camp Claiborne Library, ca. 1941</th><td><a href="/v2/search?q=Beth%20Skoog%20Root%20papers&amp;source%5B0%5D=catalog&amp;record=3480544">Catalog record</a></td><td>Likely</td><td>No finding aid PDF (5007.pdf: 404). Catalog, only result: Beth Skoog Root papers, 1933–1950</td></tr>
<tr><th scope="row">The Louisiana Colored Teachers’ Journal, vol. 12, no. 3 (Feb.–Mar. 1939). (image group)</th><td><a href="/v2/search?q=Louisiana%20colored%20teachers%20journal&amp;source%5B0%5D=catalog&amp;record=1323070">Catalog record</a></td><td>Likely</td><td>Catalog first: The Louisiana colored teachers’ journal, L13 .L78 V.4 1930–V.14 1941 (holds 1939)</td></tr>
<tr><th scope="row">Esther Wright to her mother, Sarah Wright, 19 April 1857 (image group)</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p15140coll10:5738">Louisiana Digital Library</a>, <a href="https://lib.lsu.edu/sites/default/files/sc/findaid/3362.pdf">Finding aid</a></td><td>Likely</td><td>LDL lsu-sc-p15140coll10:5738: title and date exact; finding aid 3362.pdf: Wright-Boyd Family Papers</td></tr>
<tr><th scope="row">“Books Read and Finished from November 1864 [to August 10, 1865],” from the Mary Cornelia Wright Journal (image group)</th><td><a href="https://lib.lsu.edu/sites/default/files/sc/findaid/3362.pdf">Finding aid</a></td><td>Likely</td><td>Finding aid 3362.pdf: Wright-Boyd Family Papers; LDL: no record for the journal</td></tr>
<tr><th scope="row">Minute Book of the Pan Gnostics Club, 1885–1886 (image group)</th><td><a href="https://lib.lsu.edu/sites/default/files/sc/findaid/1282.pdf">Finding aid</a></td><td>Likely</td><td>Finding aid 1282.pdf: King (Grace) Papers</td></tr>
<tr><th scope="row">“List of Unbound Agric. + Papers,” ca. 1867 (image group)</th><td><a href="https://lib.lsu.edu/sites/default/files/sc/findaid/0003.pdf">Finding aid</a></td><td>Likely</td><td>Finding aid 0003.pdf: Affleck (Thomas) Papers, Mss. 3</td></tr>
<tr><th scope="row">William T. Sherman to David F. Boyd, 20 May 1873 (image group)</th><td><a href="https://lib.lsu.edu/sites/default/files/sc/findaid/0040m.pdf">Finding aid</a></td><td>Likely</td><td>Finding aid 0040m.pdf: Boyd (David French) Family Papers, the Mss. 40m the credit names (0890.pdf is the Sherman Letters, part of these papers)</td></tr>
</tbody>
</table>
HTML],
    ['New from Old Natchez', <<<'HTML'
<p><a href="/v2/special/exhibitions/natchez">/v2/special/exhibitions/natchez</a>. 29 of 78 pictures and clips link to where they are held (8 sure, 21 likely).</p>
<table>
<thead><tr><th scope="col">Item</th><th scope="col">Where to find it</th><th scope="col">Match</th><th scope="col">How it was matched</th></tr></thead>
<tbody>
<tr><th scope="row">Edmond Shenak (?) to David Hunt, January 10, 1822, second page.</th><td><a href="/v2/search?q=David%20Hunt%20letters&amp;source%5B0%5D=catalog&amp;record=3390048">Catalog record</a>, <a href="/sites/default/files/sc/findaid/4788.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: David Hunt letters, 1803-1839, UU:288; finding aid 4788.pdf. Not in LDL</td></tr>
<tr><th scope="row">Baptism in the Mississippi River under the hill at Natchez, ca. 1913.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p120701coll12:27">Louisiana Digital Library</a></td><td>Sure</td><td>LDL: M.M.B. Conner, her book (Mss. 1403), Page 26: the photograph is the top-left one on the page</td></tr>
<tr><th scope="row">La Belle Talton, ca. 1905–1906.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p120701coll12:8">Louisiana Digital Library</a></td><td>Sure</td><td>LDL: M.M.B. Conner, her book (Mss. 1403), Page 13: the oval portrait in the middle of the page</td></tr>
<tr><th scope="row">Photographs of Mammy, Mandy, and an unidentified former slave of the related Chotard family, at Elgin.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p120701coll12:5">Louisiana Digital Library</a></td><td>Sure</td><td>LDL: M.M.B. Conner, her book (Mss. 1403), Page 10: same page</td></tr>
<tr><th scope="row">Photographs of former slaves of the MacCrerys and their descendants Louisa, the Ayres nurse; Russ; Old All Right; and La Belle Talton, ca. 1905–1906.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p120701coll12:8">Louisiana Digital Library</a></td><td>Sure</td><td>LDL: M.M.B. Conner, her book (Mss. 1403), Page 13: same page</td></tr>
<tr><th scope="row">Scenes at Cedar Grove Plantation and a baptism.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p120701coll12:2">Louisiana Digital Library</a></td><td>Likely</td><td>LDL: the scrapbook record, M.M.B. Conner, her book, 1894-1918 (Mss. 1403). Page not matched among the thumbnails</td></tr>
<tr><th scope="row">Baptisms in the Mississippi River under the hill at Natchez, ca. 1913, and at Dixie Pond.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p120701coll12:27">Louisiana Digital Library</a></td><td>Sure</td><td>LDL: M.M.B. Conner, her book (Mss. 1403), Page 26: same page</td></tr>
<tr><th scope="row">Special Order No. 218, August 11, 1863.</th><td><a href="/v2/search?q=B.G.%20Farrar%20papers&amp;source%5B0%5D=catalog&amp;record=1810034">Catalog record</a></td><td>Likely</td><td>Collection-level: B.G. Farrar papers, 1863-1870, MISC:F. No finding aid found</td></tr>
<tr><th scope="row">Israel Loring to David Hunt, January 29, 1817.</th><td><a href="/v2/search?q=David%20Hunt%20letters&amp;source%5B0%5D=catalog&amp;record=3390048">Catalog record</a>, <a href="/sites/default/files/sc/findaid/4788.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: David Hunt letters, UU:288; finding aid 4788.pdf</td></tr>
<tr><th scope="row">David Hunt to Edmond Shenak, January 14, 1822.</th><td><a href="/v2/search?q=David%20Hunt%20letters&amp;source%5B0%5D=catalog&amp;record=3390048">Catalog record</a>, <a href="/sites/default/files/sc/findaid/4788.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: David Hunt letters, UU:288; finding aid 4788.pdf</td></tr>
<tr><th scope="row">Mary Anderson to Mary Curtis Lynch, [March 23, 1844].</th><td><a href="/v2/search?q=Muggah-Glover-Guyther%20family%20papers&amp;source%5B0%5D=catalog&amp;record=2128556">Catalog record</a></td><td>Likely</td><td>Collection-level: Muggah-Glover-Guyther family papers, 1844-1896, 1906, UU:168 (exhibit says 1844-1852, 1906)</td></tr>
<tr><th scope="row">Letter, January 19, 1864, to Lt. Col. H.A. McCaleb, with McCaleb’s reply. (image group)</th><td><a href="/v2/search?q=B.G.%20Farrar%20papers&amp;source%5B0%5D=catalog&amp;record=1810034">Catalog record</a></td><td>Likely</td><td>Collection-level: B.G. Farrar papers, 1863-1870, MISC:F</td></tr>
<tr><th scope="row">B.G. Farrar to Captain T.C. Prescott, December 11, 1864. (image group)</th><td><a href="/v2/search?q=B.G.%20Farrar%20papers&amp;source%5B0%5D=catalog&amp;record=1810034">Catalog record</a></td><td>Likely</td><td>Collection-level: B.G. Farrar papers</td></tr>
<tr><th scope="row">Edmond Shenak (?) to David Hunt, January 10, 1822. (image group)</th><td><a href="/v2/search?q=David%20Hunt%20letters&amp;source%5B0%5D=catalog&amp;record=3390048">Catalog record</a>, <a href="/sites/default/files/sc/findaid/4788.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: David Hunt letters, UU:288; finding aid 4788.pdf</td></tr>
<tr><th scope="row">J. Brady of Wilkins and Linton to David Hunt, October 25, 1823. (image group)</th><td><a href="/v2/search?q=David%20Hunt%20letters&amp;source%5B0%5D=catalog&amp;record=3390048">Catalog record</a>, <a href="/sites/default/files/sc/findaid/4788.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: David Hunt letters; finding aid 4788.pdf</td></tr>
<tr><th scope="row">Peter Dickerson to David Hunt, December 3, 1830. (image group)</th><td><a href="/v2/search?q=David%20Hunt%20letters&amp;source%5B0%5D=catalog&amp;record=3390048">Catalog record</a>, <a href="/sites/default/files/sc/findaid/4788.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: David Hunt letters; finding aid 4788.pdf</td></tr>
<tr><th scope="row">Mary Louise McMurran to John T. McMurran, Jr., August 29, 1856. (image group)</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p15140coll10:6584">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link, kept as it is (not re-checked)</td></tr>
<tr><th scope="row">Alie McMurran to her father, George Austen, [November 1856]. (image group)</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p15140coll10:5020">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link, kept as it is (not re-checked)</td></tr>
<tr><th scope="row">Mary Louise McMurran to Alie McMurran, November 12, 1856. (image group)</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-sc-p15140coll10:6600">Louisiana Digital Library</a></td><td>Sure</td><td>Existing link, kept as it is (not re-checked)</td></tr>
<tr><th scope="row">Mary Louise McMurran to Alie McMurran, February 21, 1857. (image group)</th><td><a href="/v2/search?q=McMurran-Austen%20family%20papers&amp;source%5B0%5D=catalog&amp;record=2004633">Catalog record</a>, <a href="/sites/default/files/sc/findaid/4795.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: McMurran-Austen family papers, OS:M; finding aid 4795.pdf. Item not found in LDL</td></tr>
<tr><th scope="row">John T. McMurran, Sr., to John T. McMurran, Jr., March 9, 1858. (image group)</th><td><a href="/v2/search?q=McMurran-Austen%20family%20papers&amp;source%5B0%5D=catalog&amp;record=2004633">Catalog record</a>, <a href="/sites/default/files/sc/findaid/4795.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: McMurran-Austen family papers; finding aid 4795.pdf</td></tr>
<tr><th scope="row">Antonia (Tonie) Quitman Lovell to Alie McMurran, February 10, 1866. (image group)</th><td><a href="/v2/search?q=McMurran-Austen%20family%20papers&amp;source%5B0%5D=catalog&amp;record=2004633">Catalog record</a>, <a href="/sites/default/files/sc/findaid/4795.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: McMurran-Austen family papers; finding aid 4795.pdf</td></tr>
<tr><th scope="row">Mary Glover to Cousin Julia, June 21, 1848. (image group)</th><td><a href="/v2/search?q=Muggah-Glover-Guyther%20family%20papers&amp;source%5B0%5D=catalog&amp;record=2128556">Catalog record</a></td><td>Likely</td><td>Collection-level: Muggah-Glover-Guyther family papers, UU:168</td></tr>
<tr><th scope="row">Mary Glover to Cousin Julia, September 20, 1850. (image group)</th><td><a href="/v2/search?q=Muggah-Glover-Guyther%20family%20papers&amp;source%5B0%5D=catalog&amp;record=2128556">Catalog record</a></td><td>Likely</td><td>Collection-level: Muggah-Glover-Guyther family papers, UU:168</td></tr>
<tr><th scope="row">Rebecca A. Minor to Frances Haralson, February 17, 1856. (image group)</th><td><a href="/v2/search?q=Peirce-Haralson-Rumble%20family%20papers&amp;source%5B0%5D=catalog&amp;record=2139256">Catalog record</a>, <a href="/sites/default/files/sc/findaid/4771.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: Peirce-Haralson-Rumble family papers, 45:25; finding aid 4771.pdf (Mss. 4771)</td></tr>
<tr><th scope="row">Rebecca A. Minor to Frances Haralson, September 20, 1857. (image group)</th><td><a href="/v2/search?q=Peirce-Haralson-Rumble%20family%20papers&amp;source%5B0%5D=catalog&amp;record=2139256">Catalog record</a>, <a href="/sites/default/files/sc/findaid/4771.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: Peirce-Haralson-Rumble family papers; finding aid 4771.pdf</td></tr>
<tr><th scope="row">Wilson Rumble to Mary Haralson, December 14, 1888. (image group)</th><td><a href="/v2/search?q=Peirce-Haralson-Rumble%20family%20papers&amp;source%5B0%5D=catalog&amp;record=2139256">Catalog record</a>, <a href="/sites/default/files/sc/findaid/4771.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: Peirce-Haralson-Rumble family papers; finding aid 4771.pdf</td></tr>
<tr><th scope="row">Pages from volume 1A, a cashbook, 1863–1891. (image group)</th><td><a href="/v2/search?q=John%20C.%20Schwartz%20papers&amp;source%5B0%5D=catalog&amp;record=1255141">Catalog record</a>, <a href="/sites/default/files/sc/findaid/0385.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: John C. Schwartz papers, A:19-21; finding aid 0385.pdf</td></tr>
<tr><th scope="row">Pages from a mortuary ledger, September 18 to October 9, 1825. (image group)</th><td><a href="/v2/search?q=Robert%20H.%20Stewart%20family%20account%20books&amp;source%5B0%5D=catalog&amp;record=1254681">Catalog record</a>, <a href="/sites/default/files/sc/findaid/0404m.pdf">Finding aid</a></td><td>Likely</td><td>Collection-level: Robert H. Stewart family account books, UU:211; finding aid 0404m.pdf</td></tr>
</tbody>
</table>
HTML],
    ['Occult Science and Philosophy in the Renaissance', <<<'HTML'
<p><a href="/v2/special/exhibitions/occult">/v2/special/exhibitions/occult</a>. 26 of 30 pictures and clips link to where they are held (26 likely), and 1 held back.</p>
<table>
<thead><tr><th scope="col">Item</th><th scope="col">Where to find it</th><th scope="col">Match</th><th scope="col">How it was matched</th></tr></thead>
<tbody>
<tr><th scope="row">The Pythagorean “Y” and the poem on the two paths of life.</th><td><a href="/v2/search?q=Litera%20Pythagorae&amp;source%5B0%5D=catalog&amp;record=52687">Catalog record</a></td><td>Likely</td><td>catalog: Litera Pythagorae Y, Lactantius, 1536, B243 .L3, only result</td></tr>
<tr><th scope="row">Title page. Iamblichus, De Mysteriis Aegyptiorum. Rome: Antonio Blado, 1556. [Rare PA4220 .A7 D4 1556A]</th><td><a href="/v2/search?q=Iamblichus%20De%20mysteriis&amp;source%5B0%5D=catalog&amp;record=1109285">Catalog record</a></td><td>Likely</td><td>catalog: De mysteriis Aegyptiorum, Iamblichus, 1556, PA4220 .A7 D4 1556A, first</td></tr>
<tr><th scope="row">Frontispiece.</th><td><a href="/v2/search?q=Sylva%20sylvarum%201651&amp;source%5B0%5D=catalog&amp;record=1080092">Catalog record</a></td><td>Likely</td><td>catalog: Sylva sylvarum, Bacon, 1651 (Q155 .B14 S95 1651), only result; page gives Rhoades AES8463</td></tr>
<tr><th scope="row">Engraved portrait of the author.</th><td><a href="/v2/search?q=Sylva%20sylvarum%201651&amp;source%5B0%5D=catalog&amp;record=1080092">Catalog record</a></td><td>Likely</td><td></td></tr>
<tr><th scope="row">Opening page of the manuscript.</th><td><a href="/v2/search?q=George%20De%20Forest%20collection&amp;source%5B0%5D=catalog&amp;record=2741358">Catalog record</a></td><td>Likely</td><td>catalog: George De Forest collection (collection-level record, location 31:, matches “31: 26, vol. 46”); no item record for the manuscript</td></tr>
<tr><th scope="row">Page 309. Giambattista della Porta, Phytognomonica. Rotterdam: Joannes Berthelin, 1650. [Rhoades AES9615]</th><td><a href="/v2/search?q=Phytognomonica&amp;source%5B0%5D=catalog&amp;record=1081225">Catalog record</a></td><td>Likely</td><td>catalog: Phytognomonica, Porta, 1650 (QK41 .P8 1650), only result; page gives Rhoades AES9615</td></tr>
<tr><th scope="row">Plate after page 236.</th><td><a href="/v2/search?q=Specula%20physico-mathematico-historica&amp;source%5B0%5D=catalog&amp;record=111052">Catalog record</a></td><td>Likely</td><td>catalog: Specula physico-mathematico-historica, Zahn, Q155 .Z3 FLAT, only result</td></tr>
<tr><th scope="row">The opening of La Somme de la Perfection.</th><td><a href="/v2/search?q=Bibliotheque%20des%20philosophes%20chymiques&amp;source%5B0%5D=catalog&amp;record=10202">Catalog record</a></td><td>Likely</td><td>catalog: Bibliothèque des philosophes (chymiques), tome second, 1678, QD25 .A2 B4, only result</td></tr>
<tr><th scope="row">Title page of the Bibliothèque des Philosophes, Tome Second.</th><td><a href="/v2/search?q=Bibliotheque%20des%20philosophes%20chymiques&amp;source%5B0%5D=catalog&amp;record=10202">Catalog record</a></td><td>Likely</td><td></td></tr>
<tr><th scope="row">Title page. Robert Boyle, New Experiments Physico-Mechanical. Oxford: Thomas Robinson, 1662. [Rare QC161 .B79]</th><td><a href="/v2/search?q=QC161%20.B79&amp;source%5B0%5D=catalog&amp;record=1278396">Catalog record</a></td><td>Likely</td><td>catalog: New experiments physico-mechanical, Boyle, 1662, QC161 .B79, only result (title search puts online copies first)</td></tr>
<tr><th scope="row">An alchemist in his laboratory.</th><td><a href="/v2/search?q=Alchemy%20and%20the%20occult%20Macphail&amp;source%5B0%5D=catalog&amp;record=1398987">Catalog record</a></td><td>Likely</td><td>catalog: Alchemy and the occult (Mellon collection catalogue), 1968-1977, Z6880 .M3 OVER, only result; the engraving is reproduced in it</td></tr>
<tr><th scope="row">Title page. Daniel Defoe, A System of Magick; or, A History of the Black Art. Oxford: D. A. Talboys, 1840. [Rare BF1601 .D3 1840]</th><td><a href="/v2/search?q=BF1601%20.D3%201840&amp;source%5B0%5D=catalog&amp;record=1215592">Catalog record</a></td><td>Likely</td><td>catalog: A system of magic, Defoe, 1840, BF1601 .D3 1840, only result; or, A History of the Black Art. Oxford: D. A. Talboys, 1840. [Rare BF1601 .D3 1840]</td></tr>
<tr><th scope="row">Frontispiece and title page.</th><td><a href="/v2/search?q=Sadducismus%20triumphatus&amp;source%5B0%5D=catalog&amp;record=1215432">Catalog record</a></td><td>Likely</td><td>catalog: Sadducismus triumphatus, Glanvill, 1726, BF1581 .A2 G53 1726, first</td></tr>
<tr><th scope="row">Another of Lilly’s “hierogliphicks.”</th><td><a href="/v2/search?q=BF1812%20.E6%20L7&amp;source%5B0%5D=catalog&amp;record=3292621">Catalog record</a></td><td>Likely</td><td>catalog: Monarchy or no monarchy in England, Lilly, 1651, BF1812 .E6 L7, only result (title search puts online copies first)</td></tr>
<tr><th scope="row">Title page. Marcus Manilius, Astronomicon. Leiden: Ex Officina Plantiniana, 1600. [Rare 878 M314AZS]</th><td><a href="/v2/search?q=Manilius%20Astronomicon%20Scaliger&amp;source%5B0%5D=catalog&amp;record=693942">Catalog record</a></td><td>Likely</td><td>catalog: M. Manilii Astronomicon, ed. Scaliger, 878 M314AZS, first</td></tr>
<tr><th scope="row">Scaliger’s diagram of the astrological houses, p. 273.</th><td><a href="/v2/search?q=Manilius%20Astronomicon%20Scaliger&amp;source%5B0%5D=catalog&amp;record=693942">Catalog record</a></td><td>Likely</td><td></td></tr>
<tr><th scope="row">A dowser with his rod.</th><td><a href="/v2/search?q=Physique%20occulte%20baguette%20divinatoire&amp;source%5B0%5D=catalog&amp;record=1859603">Catalog record</a></td><td>Likely</td><td>catalog: La physique occulte, Vallemont, 1693, BF1628 .V2 1693 MINI, only result</td></tr>
<tr><th scope="row">Title page. Juan Eusebio Nieremberg, Curiosa y Oculta Filosofia. Alcala: Maria Fernandez, 1649. [Rhoades AES9671]</th><td><a href="/v2/search?q=Curiosa%20y%20oculta%20filosofia&amp;source%5B0%5D=catalog&amp;record=1081278">Catalog record</a></td><td>Likely</td><td>catalog: Curiosa, y oculta filosofia, Nieremberg, 1649 (QH41 .N54 1649), only result; page gives Rhoades AES9671</td></tr>
<tr><th scope="row">“De la verdad de los monstros fabulosos,” p. 87.</th><td><a href="/v2/search?q=Curiosa%20y%20oculta%20filosofia&amp;source%5B0%5D=catalog&amp;record=1081278">Catalog record</a></td><td>Likely</td><td></td></tr>
<tr><th scope="row">Plate after page 68.</th><td><a href="/v2/search?q=Specula%20physico-mathematico-historica&amp;source%5B0%5D=catalog&amp;record=111052">Catalog record</a></td><td>Likely</td><td></td></tr>
<tr><th scope="row">The unicorn, p. 781.</th><td><a href="/v2/search?q=QL41%20.G37&amp;source%5B0%5D=catalog&amp;record=1459539">Catalog record</a></td><td>Likely</td><td>catalog: Historiae animalium lib. I de quadrupedibus, Gessner, 1551, QL41 .G37 FLAT V.1, only result</td></tr>
<tr><th scope="row">“Figure d’un animal fort monstrueux.”</th><td><a href="/v2/search?q=Des%20monstres%20des%20prodiges%20des%20voyages&amp;source%5B0%5D=catalog&amp;record=1547085">Catalog record</a></td><td>Likely</td><td>catalog: Des monstres, des prodiges, des voyages, Paré, 1964, QM690 .P37 1964, only result</td></tr>
<tr><th scope="row">Winged and sea dragons.</th><td><a href="/v2/search?q=Des%20monstres%20des%20prodiges%20des%20voyages&amp;source%5B0%5D=catalog&amp;record=1547085">Catalog record</a></td><td>Likely</td><td></td></tr>
<tr><th scope="row">Dragons, Tab. XII.</th><td><a href="/v2/search?q=Beschrijving%20van%20de%20natuur%20der%20viervoetige%20dieren&amp;source%5B0%5D=catalog&amp;record=7993331">Catalog record</a></td><td>Likely</td><td>catalog: Naeukeurige beschryving van de natuur der vier-voetige dieren, Jonston, 1660, QL41 .J74 1660 FLAT, only result; the page still says “Rhoades uncataloged”, so the credit gives the new call number (check)</td></tr>
<tr><th scope="row">The pelican under the rosy cross.</th><td><a href="/v2/search?q=Encyclopedic%20outline%20of%20masonic%20hermetic&amp;source%5B0%5D=catalog&amp;record=2246543">Catalog record</a></td><td>Likely</td><td>catalog: An encyclopedic outline of Masonic, Hermetic, Qabbalistic, and Rosicrucian symbolical philosophy, Hall, 1928, BF1411 .H3 1928 ACADIA, only result</td></tr>
<tr><th scope="row">The sunflower, plate 796.</th><td><a href="/v2/search?q=Lust-%20und%20Stats-Garten&amp;source%5B0%5D=catalog&amp;record=1122566">Catalog record</a></td><td>Likely</td><td>catalog: Ost- und west-indischer wie auch sinesischer lust- und stats-garten, Francisci, 1668, G480 .F7, only result</td></tr>
</tbody>
</table>
HTML],
    ['Sugar at LSU', <<<'HTML'
<p><a href="/v2/special/exhibitions/sugar">/v2/special/exhibitions/sugar</a>. 17 of 28 pictures and clips link to where they are held (17 likely), and 2 held back.</p>
<table>
<thead><tr><th scope="col">Item</th><th scope="col">Where to find it</th><th scope="col">Match</th><th scope="col">How it was matched</th></tr></thead>
<tbody>
<tr><th scope="row">Bills of lading, 27 March 1776 and 3 August 1785, for shipments of raw sugar from Port-au-Prince to Marseille.</th><td><a href="/v2/search?q=Sugar%20imprints%20collection&amp;source%5B0%5D=catalog&amp;record=1709284">Catalog record</a></td><td>Likely</td><td>catalog: Sugar imprints collection, mixed materials, first result; the record is for the whole collection, not the two bills</td></tr>
<tr><th scope="row">Sugar mill, West Indies, 17th century.</th><td><a href="/v2/search?q=Histoire%20naturelle%20et%20morale%20des%20iles%20Antilles&amp;source%5B0%5D=catalog&amp;record=421452">Catalog record</a></td><td>Likely</td><td>catalog: Histoire naturelle et morale des iles Antilles de l’Amerique, Rochefort, 1665, F2001 .R62, first</td></tr>
<tr><th scope="row">Cutting sugarcane, 19th century.</th><td><a href="/v2/search?q=TP379%20.U5%20D87&amp;source%5B0%5D=catalog&amp;record=664453">Catalog record</a></td><td>Likely</td><td>catalog: Notice sur la culture de la canne à sucre, Dureau, 1852, TP379 .U5 D87, only result</td></tr>
<tr><th scope="row">Norbert Rillieux, commemorative plaque placed at the Louisiana State Museum in 1934 by representatives of the sugar industry from around the world.</th><td><a href="/v2/search?q=TP140%20.R55%20N67&amp;source%5B0%5D=catalog&amp;record=648997">Catalog record</a></td><td>Likely</td><td>catalog: Norbert Rillieux, 1934, TP140 .R55 N67, only result</td></tr>
<tr><th scope="row">Designs of Rillieux’s first and second patents for multiple-effect evaporation.</th><td><a href="/v2/search?q=TP375.7%20.D4&amp;source%5B0%5D=catalog&amp;record=622397">Catalog record</a></td><td>Likely</td><td>catalog: The history of sugar, Deerr, 1949-1950, TP375.7 .D4, first</td></tr>
<tr><th scope="row">Steam-powered sugar mill, circa 1830.</th><td><a href="/v2/search?q=TP377%20.P83&amp;source%5B0%5D=catalog&amp;record=660921">Catalog record</a></td><td>Likely</td><td>catalog: The nature and properties of the sugar cane, Porter, 1830, TP377 .P83, first</td></tr>
<tr><th scope="row">Cane transfer device, 1890s.</th><td><a href="/v2/search?q=Louisiana%20planter%20and%20sugar%20manufacturer&amp;source%5B0%5D=catalog&amp;record=910239">Catalog record</a></td><td>Likely</td><td>catalog: The Louisiana planter and sugar manufacturer (serial), TP375 .P58, first; the record is for the whole run, not the 1895 issue</td></tr>
<tr><th scope="row">Interior of a sugar mill belonging to the Edward J. Gay Planting and Manufacturing Company, St. Louis Plantation, Iberville Parish, circa 1900.</th><td><a href="/sites/default/files/sc/findaid/1295ejg.pdf">Finding aid</a></td><td>Likely</td><td>finding aid: Edward J. Gay and Family Papers, Mss. 1295</td></tr>
<tr><th scope="row">Interior of the laboratory, Audubon Park, 1894. The case showed it with a photograph of the experiment station, Audubon Park, New Orleans, the same year.</th><td><a href="/sites/default/files/sc/findaid/2283.pdf">Finding aid</a></td><td>Likely</td><td>finding aid: Charles E. Coates Papers, Mss. 2283</td></tr>
<tr><th scope="row">P.O.J. 213, Hollywood Plantation, Aug. 20, 1927.</th><td><a href="/sites/default/files/sc/findaid/1509m.pdf">Finding aid</a></td><td>Likely</td><td>finding aid: Henry C. Minor Papers, Mss. 1509, 1607 (titled differently from the caption’s “Estate Partnership Papers”: check)</td></tr>
<tr><th scope="row">American Sugar Cane League of the U.S.A., Bulletin, vol. 3, no. 11, March 1, 1925.</th><td><a href="/sites/default/files/sc/findaid/1509m.pdf">Finding aid</a></td><td>Likely</td><td>as #12</td></tr>
<tr><th scope="row">Thornton Cane Storage 80 ft. Steel Derrick at Geo. M. Murrell’s, Iberville Parish. Shown in case 7 without a picture online; this is the photograph itself…</th><td><a href="/sites/default/files/sc/findaid/1295ejg.pdf">Finding aid</a></td><td>Likely</td><td>as #10</td></tr>
<tr><th scope="row">At the Effects and Pan, Audubon Sugar School.</th><td><a href="/sites/default/files/sc/findaid/2283.pdf">Finding aid</a></td><td>Likely</td><td>as #11</td></tr>
<tr><th scope="row">Chemical Lab, Audubon Sugar Experiment Station, 1899: Simon Baum (front) and Jim Harp (rear). Shown in case 8 without a picture online.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-ua-uap:147">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-ua-uap:147: Chemical Lab, Audubon Sugar Experiment Station, 1899, LSU Photograph Collection, 1886-1926</td></tr>
<tr><th scope="row">The Sugar Bulletin, vol. 7, no. 11, March 1, 1929.</th><td><a href="/sites/default/files/sc/findaid/1509m.pdf">Finding aid</a></td><td>Likely</td><td>as #12</td></tr>
<tr><th scope="row">Manual harvesting.</th><td><a href="/v2/search?q=SB228%20.A73&amp;source%5B0%5D=catalog&amp;record=1391016">Catalog record</a></td><td>Likely</td><td>catalog: Louisiana sugar: a story of Louisiana cane sugar, American Sugar Cane League, SB228 .A73, only result; the record’s date is 1939, the caption says 1938</td></tr>
<tr><th scope="row">Experimental cane harvester, Audubon Park Experiment Station, 1907.</th><td><a href="https://louisianadigitallibrary.org/islandora/object/lsu-ua-uap:316">Louisiana Digital Library</a></td><td>Likely</td><td>LDL lsu-ua-uap:316: Experimental cane harvester, Audubon Park Experiment Station, 1907</td></tr>
</tbody>
</table>
HTML],
    ['Woven Louisiana History', <<<'HTML'
<p><a href="/v2/oralhistory/exhibitions/woven">/v2/oralhistory/exhibitions/woven</a>. 2 of 5 pictures and clips link to where they are held (2 likely).</p>
<table>
<thead><tr><th scope="col">Item</th><th scope="col">Where to find it</th><th scope="col">Match</th><th scope="col">How it was matched</th></tr></thead>
<tbody>
<tr><th scope="row">Gladys Clark with handwoven towels, c. 1980.</th><td><a href="/sites/default/files/sc/findaid/4953.pdf">Finding aid</a></td><td>Likely</td><td>Collection named in the caption; Combined Search lists “Gladys Clark papers” with this PDF finding aid (200, application/pdf). Not in LDL</td></tr>
<tr><th scope="row">Mrs. Elmer Stewart, Louise “LuLu” Olivier and Congressman Henry Larcade at an Acadian Handicraft display in New York, c. 1949.</th><td><a href="/sites/default/files/sc/findaid/1880.pdf">Finding aid</a></td><td>Likely</td><td>Collection named in the caption; Combined Search lists “Acadian Handicraft Project records” with this PDF finding aid (200, application/pdf). Not in LDL</td></tr>
</tbody>
</table>
HTML],
  ]),
]);

$section('Biographies', [
  $text(NULL, <<<'HTML'
<p><strong>Status: proposed, not decided.</strong> AVES is the only Special Collections exhibition with biographies so far: 43 of them, 118 to 1,293 words (about 400 on average), three of them for two people (Godman and Salvin, the Schomburgks, the Phelpses). Together they are most of the exhibition’s 48,000 words. Today each one sits in its entry under a “Biography” label, folded after about ten lines with a “Read the full biography” button, and the Biographies gallery is a hand-written list of links.</p>
<h3>What works</h3>
<ul>
<li>Every person has an anchor, so a link such as /v2/special/exhibitions/aves#schauensee reaches them.</li>
<li>The fold keeps a long life from pushing the books and plates out of sight.</li>
</ul>
<h3>What doesn’t</h3>
<ul>
<li>A link to a person lands on the heading with the biography still folded.</li>
<li>The fold cuts mid-sentence, at a height, not at a thought.</li>
<li>Life dates live in the heading text, “Rodolphe Meyer de Schauensee (1901-1984)”, so the site can’t sort, compare or draw them.</li>
<li>The Biographies list is typed by hand, and has to be edited whenever an entry changes.</li>
</ul>
<h3>Proposals, smallest first</h3>
<ol>
<li><strong>Open on arrival.</strong> When the address names a person, unfold their biography. A script change only, no content.</li>
<li><strong>Life dates as data.</strong> Move “(1901-1984)” out of the heading into the entry’s Date field as a range, shown under the name. The three pairs keep their dates in the heading, since the field holds one range. A script can do the other 40, and the dates also let a gallery be shown as a timeline.</li>
<li><strong>A short summary.</strong> An optional “In brief” field of one or two sentences, written by a curator, shown while folded in place of the clipped first lines. With no summary, the fold stays as it is.</li>
<li><strong>A generated index of people.</strong> Replace the hand-written list with an index built from the entries: name, life dates and gallery, sortable by name or by birth, each linking to the entry. Drawn as thin lifespan bars on one shared axis (1514 to 2004), it shows at a glance who overlapped with whom, in the Swiss manner of the rest of the site.</li>
<li><strong>Portraits.</strong> Where Special Collections holds a likeness, a small portrait beside the name. Only where one exists, never a placeholder.</li>
</ol>
<p>Not proposed: a separate page per person, or a site-wide list of people shared across exhibitions. With one exhibition of biographies, that would add editing work without readers to gain from it. It can be revisited if Audubon or a new exhibition adds lives.</p>
<p><strong>Suggested order:</strong> 1 and 2 now (no new writing needed), 4 next, 3 and 5 as curators have time.</p>
HTML),
]);

// End of sections. ---------------------------------------------------------

$block_count = 0;
foreach ($sections as $item) {
  $block_count += count($item['blocks']);
}
$fingerprint = substr(sha1(json_encode([$intro, $sections], JSON_THROW_ON_ERROR)), 0, 12);
$log_prefix = 'palefire_guide_special_exhibitions.php build';
$log_message = "$log_prefix $fingerprint";

// What's there now. --------------------------------------------------------

$storage = \Drupal::entityTypeManager()->getStorage('node');
$found = \Drupal::entityQuery('node')->accessCheck(FALSE)
  ->condition('type', 'modular_page')
  ->condition('title', [$title, ...$old_titles], 'IN')
  ->range(0, 1)->execute();
$node = $found ? $storage->load((int) reset($found)) : NULL;
$prefix = $apply ? '' : '[dry run] ';

echo "Text format: $format" . PHP_EOL;
echo "Content: " . count($sections) . " sections, $block_count blocks, build $fingerprint." . PHP_EOL;

if ($node) {
  $latest = $storage->getLatestRevisionId($node->id());
  if ($latest && (int) $latest !== (int) $node->getRevisionId()) {
    throw new \RuntimeException("'$title' has a newer draft (revision $latest) than its current revision. Publish or discard it first.");
  }
  $last_log = (string) $node->getRevisionLogMessage();
  if ($last_log === $log_message) {
    echo "'$title' (node/{$node->id()}) already has this build. Nothing to do." . PHP_EOL;
    return;
  }
  if (!str_starts_with($last_log, $log_prefix) && !$force) {
    throw new \RuntimeException("'$title' (node/{$node->id()}) was last saved outside this script (log: \"$last_log\"), and a build would replace any edits. Check its Revisions tab, copy anything worth keeping into this script, then run with force=1.");
  }
  $state = $node->isPublished() ? 'published' : 'unpublished';
  echo "{$prefix}Replace the intro and " . count($node->get('field_scroll_section')) . " sections of node/{$node->id()}, in a new revision. It stays $state." . PHP_EOL;
}
else {
  echo "{$prefix}Create '$title' as an unpublished guide page." . PHP_EOL;
}
foreach ($sections as $item) {
  echo "{$prefix}  {$item['title']} (" . count($item['blocks']) . ' blocks)' . PHP_EOL;
}
if (!$apply) {
  echo 'Dry run: nothing saved. Run again with apply=1 to save.' . PHP_EOL;
  return;
}

// Build. -------------------------------------------------------------------

$html = fn (string $markup) => ['value' => trim($markup), 'format' => $format];
$keep = fn (array $values) => array_filter($values, fn ($v) => $v !== NULL);

$to_paragraph = function (array $block) use ($html, $keep): Paragraph {
  $blank = fn (string $value) => $value !== '' ? $value : NULL;
  // Notes and captions are WYSIWYG fields; here they are written as plain text.
  $rich = fn (string $value) => $value !== '' ? $html('<p>' . htmlspecialchars($value, ENT_NOQUOTES) . '</p>') : NULL;
  if ($block['kind'] === 'flow') {
    $children = [];
    foreach ($block['steps'] as $item) {
      $children[] = Paragraph::create($keep([
        'type' => 'guide_flow_step',
        'field_item_title' => $item['title'],
        'field_flow_note' => $rich($item['note']),
        'field_flow_kind' => $item['kind'],
        'field_flow_group' => $blank($item['group']),
        'field_flow_link' => $blank($item['link']),
        'field_flow_branch_title' => $blank($item['then']),
        'field_flow_branch_label' => $blank($item['if']),
        'field_flow_branch_note' => $rich($item['then_note']),
        'field_flow_branch_tone' => $item['tone'],
      ]));
    }
    return Paragraph::create($keep([
      'type' => 'guide_flow',
      'field_block_title' => $block['heading'],
      'field_flow_steps' => $children,
      'field_flow_caption' => $rich($block['caption']),
    ]));
  }
  if ($block['kind'] === 'status') {
    $children = [];
    foreach ($block['items'] as [$state, $item_title, $note]) {
      $children[] = Paragraph::create([
        'type' => 'guide_status_item',
        'field_status_state' => $state,
        'field_item_title' => $item_title,
        'field_status_note' => $rich($note),
      ]);
    }
    return Paragraph::create($keep([
      'type' => 'guide_status_board',
      'field_block_title' => $block['heading'],
      'field_status_items' => $children,
    ]));
  }
  if ($block['kind'] === 'stats') {
    $children = [];
    foreach ($block['items'] as [$value, $label]) {
      $children[] = Paragraph::create([
        'type' => 'guide_stat',
        'field_stat_value' => $value,
        'field_stat_label' => $label,
      ]);
    }
    return Paragraph::create($keep([
      'type' => 'guide_stats',
      'field_block_title' => $block['heading'],
      'field_stat_items' => $children,
    ]));
  }
  if ($block['kind'] === 'code') {
    return Paragraph::create($keep([
      'type' => 'guide_code',
      'field_block_title' => $block['heading'],
      'field_code_text' => $block['text'],
      'field_code_caption' => $rich($block['caption']),
    ]));
  }
  if ($block['kind'] === 'accordion') {
    $children = [];
    foreach ($block['items'] as [$item_title, $item_body]) {
      $children[] = Paragraph::create([
        'type' => 'accordion_item',
        'field_item_title' => $item_title,
        'field_block_body' => $html($item_body),
      ]);
    }
    return Paragraph::create($keep([
      'type' => 'guide_accordion',
      'field_block_title' => $block['heading'],
      'field_block_intro' => $block['intro'] !== '' ? $html($block['intro']) : NULL,
      'field_accordion_items' => $children,
    ]));
  }
  return Paragraph::create($keep([
    'type' => 'guide_text',
    'field_block_title' => $block['heading'],
    'field_block_body' => $html($block['body']),
    'field_text_style' => $block['style'],
  ]));
};

$has_theme = (bool) FieldConfig::loadByName('paragraph', 'guide_section', 'field_section_theme');
$paragraphs = [];
foreach ($sections as $item) {
  $values = [
    'type' => 'guide_section',
    'field_section_title' => $item['title'],
    'field_guide_blocks' => array_map($to_paragraph, $item['blocks']),
  ];
  if ($has_theme) {
    $values['field_section_theme'] = 'light';
  }
  $paragraphs[] = ['entity' => Paragraph::create($values)];
}

$node_fields = \Drupal::service('entity_field.manager')->getFieldDefinitions('node', 'modular_page');

if ($node) {
  $node->setTitle($title);
  $node->set('field_scroll_section', $paragraphs);
  if (isset($node_fields['field_intro'])) {
    $node->set('field_intro', $html($intro));
  }
  $node->setNewRevision(TRUE);
  $node->setRevisionCreationTime(\Drupal::time()->getRequestTime());
  $node->setRevisionLogMessage($log_message);
  $node->save();
  echo "Saved a new revision of '$title': node/{$node->id()}. Run: drush cr" . PHP_EOL;
  return;
}

$values = [
  'type' => 'modular_page',
  'title' => $title,
  'status' => 0,
  'field_scroll_section' => $paragraphs,
  'path' => ['alias' => '/' . ltrim($args['path'] ?? '/v2/guides/special-collections-exhibitions', '/')],
];
if (isset($node_fields['field_modular_type'])) {
  $values['field_modular_type'] = 'guide';
}
if (isset($node_fields['field_intro'])) {
  $values['field_intro'] = $html($intro);
}

// Owner: Kyle Tanglao's Staff node. Subjects are left empty on purpose: this
// is a review list, not a research guide.
$skipped = [];
$owner_field = $node_fields['field_guide_owner'] ?? NULL;
if ($owner_field) {
  $staff_bundles = array_keys($owner_field->getSetting('handler_settings')['target_bundles'] ?? []);
  $match = $staff_bundles ? \Drupal::entityQuery('node')->accessCheck(FALSE)
    ->condition('type', $staff_bundles, 'IN')
    ->condition('title', 'Kyle', 'CONTAINS')
    ->condition('title', 'Tanglao', 'CONTAINS')
    ->range(0, 1)->execute() : [];
  if ($match) {
    $values['field_guide_owner'] = ['target_id' => (int) reset($match)];
  }
  else {
    $skipped[] = 'Guide owner: no Staff node titled like "Kyle Tanglao" was found. Set it on the page.';
  }
}

$page = Node::create($values);
$page->setRevisionLogMessage($log_message);
$page->save();

echo 'Created unpublished guide page: node/' . $page->id() . ' (' . $page->toUrl('canonical', ['absolute' => TRUE])->toString() . ')' . PHP_EOL;
foreach ($skipped as $line) {
  echo 'Skipped: ' . $line . PHP_EOL;
}
echo 'Run: drush cr' . PHP_EOL;

# Pairing audit, batch A (special exhibitions): summary

Exhibitions: Louisiana for Bibliophiles, John James Audubon in Louisiana,
AVES, New from Old Natchez, Creole Echoes, Occult Science and Philosophy in
the Renaissance, Sugar at LSU. All seven were read from the live pages on
2026-12-11, so editor-UI changes are included. 512 entries in all.

One file per exhibition sits beside this one:
[louisiana-for-bibliophiles.md](louisiana-for-bibliophiles.md),
[audubon.md](audubon.md), [aves.md](aves.md), [natchez.md](natchez.md),
[creole.md](creole.md), [occult.md](occult.md), [sugar.md](sugar.md).

## The seven at a glance

| Exhibition | Entries | Build shape | Pairing problem |
|---|---|---|---|
| Louisiana for Bibliophiles | 95 | Essay plate, then the object it describes | Yes, throughout. The clearest case for merging. |
| Audubon | 79 | One bird per entry, plate and text together | None |
| AVES | 59 | Biography cards, most with their own portrait | Only across galleries (People and Places) |
| Natchez | 46 | Collection overview, then transcribed documents | Mild. The documents carry their own text. |
| Creole Echoes | 157 | One long essay, then 4 to 12 captioned pictures | Yes, but as essay plus catalog, not one to one |
| Occult | 30 | One book per entry, picture and text together | None |
| Sugar | 46 | Case essay, then the case's 1 to 4 pictures | Yes. Mostly essay plus 2-4 pictures. |

## Counts by shape

Counted once per text entry (or per picture, for the two picture-led
shapes; "gallery intro" once per gallery). "Already one entry" is where
picture and text already share an entry and nothing needs merging. "Gallery
intro" is a gallery's first text entry that speaks about the gallery as a
whole and belongs on its cover with Show more, not on the wall as plate 01;
where such an entry was first counted as "text with no picture" or "other",
it now counts here instead.

| Shape | Bibliophiles | Audubon | AVES | Natchez | Creole | Occult | Sugar | Total |
|---|---|---|---|---|---|---|---|---|
| 1 text + 1 picture | 21 | | | | | | 1 | 22 |
| 1 text + 2-4 pictures | 6 | | | 2 | 2 | | 10 | 20 |
| 1 text + book | 8 | | | 2 | | | | 10 |
| text + portrait | 1 | | | | | | | 1 |
| picture shared by two texts | 1 | | | | | | 1 | 2 |
| picture with no text | | | 10 | | | | 1 | 11 |
| text with no picture | 1 | | 12 | | | | 3 | 16 |
| gallery intro | 2 | | | 10 | 17 | | | 29 |
| other | 3 | | 4 | 1 | 7 | | | 15 |
| already one entry | | 79 | 29 | | | 22 | | 130 |

Notes on the counts:

- Portraits also sit inside many "1 text + 2-4 pictures" cases (the three
  women journalists, Mercier, Queyrouze, Rillieux's plaque, Canonge).
  "Text + portrait" counts only the cases where the portrait is the whole
  pairing.
- AVES "picture with no text" means a photograph whose own caption is a full
  paragraph (People and Places, Modern Fieldwork). They are complete as they
  stand.
- Creole "other" is the six biographies with 5 to 8 items each (Mercier,
  Rouquette, Queyrouze, de la Houssaye, Gottschalk, Barès) and the second
  opera essay with 7 pictures.
- Natchez "other" is the Introduction's duplicate of a Hunt letter page.
- Gallery intros: Bibliophiles 2 (Creole Authors, Newspapers), Natchez 10
  (every gallery, the collection overview), Creole 17 (every gallery). 25
  are "high", 4 "medium" (Natchez Introduction and About; Creole Lanusse and
  Opera). None of these 29 galleries has an intro of its own today, so
  nothing would duplicate. Seven Creole galleries have a one-line subtitle
  as gallery text, which the intro would follow. AVES and Audubon galleries
  already have long intros of their own and their first entries are
  biographies or birds, so they have none to move; Sugar's first entries are
  case panels with pictures; Occult opens on a heading.
- Bibliophiles "other": the Favrot essay (a book plus a picture it shares
  with the essay before it), Rouquette (portrait plus book), and "Agriculture
  and Southern nationalism" (two books, one hung two entries away).
- 6 Bibliophiles cases are "low" or "medium" confidence on some part; Sugar
  has 4 placement-only pairs. Everything else is "high".

## Layouts phase 2 needs

Merge layouts first, then the layouts that keep entries apart:

1. Essay with a strip of 2-4 pictures (20 cases). Sugar's case panels and
   Bibliophiles' "A land of many tongues", "Wartime education", "Women in
   journalism" and Hill Memorial Library. The strip needs to take a portrait
   (women journalists, Rillieux) as readily as a landscape photograph.
2. Essay beside one picture (22 cases). What the object view already does
   when the text sits in the figure's own entry; for most of Bibliophiles a
   merge is all that is needed.
3. Essay beside a book (10 cases). Bibliophiles' letters, lists, minute
   books and journals; Natchez's Schwartz cashbook and Stewart ledger. The
   book needs its page turner inside the side panel's neighbor, not a strip.
4. Essay with a portrait and a book (Bibliophiles' Rouquette and Mercier).
   A portrait at the head of the text, the book in the picture area.
5. Essay with two books (Bibliophiles' "Agriculture and Southern
   nationalism": Affleck's list and DeBow's Review).
6. Gallery intro on the cover (29 galleries: Creole 17, Natchez 10,
   Bibliophiles 2). The first text entry moves beside the gallery's title
   and entry count, folded with Show more, the way a wall's own intro
   already folds (`foldIntro()` and `addIntroToggle()` in
   `js/exhibition.js`). This is also the answer for Creole's essays that lead
   a catalog of 5 to 12 pictures and Natchez's collection overviews: the
   pictures and documents stay as tiles, and each picture's object view can
   quote the essay sentence that names it or link back to the cover.
7. Biography leading 5 to 8 items (Creole's six biographies). Too many for a
   strip; the biography stays a plate at the head of its run of tiles.
8. See-also across galleries (AVES: Schomburgk, Beebe, Wied, Spix). A link
   or a second picture slot on the biography card that reuses the same media,
   with the picture left where it hangs.

## Should not merge

- AVES People and Places pictures into the biography cards. The gallery has
  its own argument (how naturalists pictured themselves in the field) and
  would be emptied.
- Creole galleries into their essays. One entry with an essay and 5 to 12
  pictures would remove every tile from the wall. Move the essay to the
  cover instead (gallery intro).
- Natchez documents into the collection overviews. Their transcriptions run
  to 3,000 characters each; five in one entry would be 10,000 to 15,000
  characters with five books. Move the overview to the cover instead.
- A gallery intro into the first picture after it. Bibliophiles'
  "Libraries for the masses" and "America's forgotten literature" sit right
  before a picture, but they speak for the whole gallery.
- Natchez Introduction pictures into the Conner and Hunt galleries, which
  already hang the same pages. Leave them, or link to the later entries.
- Audubon's repeated birds (folio plate and drawing or manuscript of the
  same species) and Occult's two Zahn entries. These are deliberate second
  showings in galleries organized by edition or theme.
- Placement-only pairs (Sugar's "Devastation and Transition" and "The Cane
  in Louisiana"; Bibliophiles' "A book from British West Florida" and the
  Hume, medium) until someone checks the physical case lists.

## Odd cases

- Shared pictures. Laussat's bookplate is described by two consecutive
  Bibliophiles essays; Sugar's fire ant photograph is named in one case list
  and discussed in the next essay. Each picture should merge with one essay
  (where it hangs) and the other essay should point to it.
- A picture hung in the wrong place. Bibliophiles' Affleck list hangs after
  the Affleck biography but is described ("a list of which is shown here")
  by the essay two entries later.
- A duplicate anchor. Creole's Opera in New Orleans has an essay and a
  photograph both titled "The French Opera House", and both got the id
  `#the-french-opera-house`. The photograph cannot be linked to. Fix the id
  before any merge script runs on that gallery.
- Ids with curly quotes, apostrophes and accents. Most Creole ids and two
  AVES ids (`#blair-beebe’s-tent`, `#john-o’neill-on-the-rio-heath-1977`).
  A merge script has to copy ids byte for byte.
- Overlap between exhibitions. Creole Echoes and Louisiana for Bibliophiles
  both show La Nouvelle Atala, L'Habitation Saint-Ybars, Le vieux Salomon,
  "Vision", Strange True Stories and portraits of Mercier, Rouquette,
  Queyrouze and de la Houssaye, with different photographs. Ids and file
  names are not unique across exhibitions.

## Anchors

A merge removes the picture entry's id. Bibliophiles would lose 50 and Sugar
28 (both listed in full in their files); Natchez 2 to 6; the others none if
the recommendations above are followed. Nothing in the repo links to these
entry anchors (the one deep link found, `exhibitions/aves#schauensee` in
`scripts/palefire_guide_special_exhibitions.php`, is a biography card that
does not move). The Bibliophiles index links only to galleries. A merge
script should still keep every old id as an extra anchor on the merged
entry.

## Also seen (outside this audit)

The AVES Museum Men and Collecting by Museums lead captions still begin
"[Editor: please verify the species and plate, then delete this line.]".

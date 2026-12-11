# Exhibition pairing audit: batch B summary

Batch B covers six Special Collections exhibitions: blue-and-grey, brhistory, british-voices, fpoc, made-in-america and unionartgallery. Four were read from the live pages on 2026-12-11. Made-in-america is not published; it was read from build data and then checked against the live page as a signed-in user, and the two match. Unionartgallery answers 404 on lib.lsu.edu and libstage.lsu.edu even signed in, so its file is from build data only.

Each exhibition has its own file in this folder with the table of pairings. This page sums them up.

## Counts by shape

One table row is one case: a text and the pictures it pairs with, or a run of entries that share a shape (for example several text-only plates in one gallery, listed together).

| Shape | blue-and-grey | brhistory | british-voices | fpoc | made-in-america | unionartgallery | Total |
|---|---|---|---|---|---|---|---|
| 1 text + 1 picture | 4 | 18 | 2 | 4 | 1 | 0 | 29 |
| 1 text + 2-4 separate pictures | 4 | 6 | 12 | 0 | 0 | 0 | 22 |
| 1 text + multi-page book | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| Text + clip or portrait | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| Picture shared by two texts | 0 | 2 | 0 | 0 | 1 | 0 | 3 |
| Picture with no text | 15 | 2 | 4 | 0 | 3 | 9 | 33 |
| Text with no picture | 9 | 24 | 7 | 6 | 6 | 0 | 52 |
| Other (below) | 7 | 2 | 11 | 1 | 8 | 11 | 40 |
| Total | 39 | 54 | 36 | 11 | 19 | 20 | 179 |

The 40 "other" cases fall into six kinds:

| Kind | Count | Where |
|---|---|---|
| Text naming a picture in another gallery | 12 | british-voices interviews (9), blue-and-grey Case 12, brhistory Orene Muse, made-in-america Levy and Darby |
| Essay framing many unnamed objects | 8 | blue-and-grey case essays (6), british-voices Bungalows and Departure |
| One object split across several tiles | 7 | unionartgallery letters, emails, flyer backs and lists (6), brhistory dollar bills |
| Picture and text already together | 7 | fpoc cover galleries, made-in-america Franklin, Carey, Levy, Darby, Bigelow and two gallery leads, unionartgallery introduction |
| Show heading over untexted pictures | 4 | unionartgallery (Paul Dufour, Pure Vision, Four Women Artists, Getting Along) |
| Text whose picture is the gallery lead, or a note on another text | 2 | made-in-america Isaiah Thomas and the Caslon note |

No exhibition in batch B has a multi-page book (`exhibit_gallery`) or an audio clip, so those two phase 2 layouts get no cases from this batch. The nearest thing to "clip with portrait" is a transcript with a photograph (british-voices, below).

## Gallery intros

A gallery intro is a first text entry that speaks for the whole gallery (general, names no single picture, introduces what follows) and belongs on the gallery's cover beside its title and entry count, with a Show more button, instead of hanging as plate 01. Each exhibition file has its own "Gallery intros" table.

| Result | blue-and-grey | brhistory | british-voices | fpoc | made-in-america | unionartgallery | Total |
|---|---|---|---|---|---|---|---|
| Gallery intro, high confidence | 10 | 1 | 7 | 1 | 1 | 0 | 20 |
| Gallery intro, medium confidence | 2 | 2 | 0 | 1 | 1 | 0 | 6 |
| Maybe (overview that also describes one picture) | 0 | 2 | 0 | 0 | 0 | 0 | 2 |
| Not an intro (a topic, a transcript, a list, or no text) | 3 | 9 | 6 | 3 | 2 | 5 | 28 |
| Already on the cover (cover essay beside the lead) | 0 | 0 | 0 | 6 | 0 | 1 | 7 |

What this changes in the counts above:

- The 26 intros were counted in the main tables as essays pairing with pictures, essays framing unnamed objects, or text with no picture. As cover intros, the blue-and-grey case essays and the six british-voices section essays stop being merge questions at all: the essay introduces the wall from the cover, and each book or object keeps its own tile. That settles most of the "essay framing many objects" cases and hard case 1 below.
- Duplication: no batch B gallery has a long intro of its own where an essay would go, with two exceptions. British-voices galleries carry a short epigraph (one or two interview quotations), which the essay would follow rather than repeat. Made-in-america's Introduction already has the exhibition text on its cover, so `#world-of-print` should follow it under Show more, not become a second cover text.
- brhistory mostly opens a gallery with the first of a run of topics, each with its own pictures, so the "first entry with no picture" sign misleads there; only the Introduction, Histories and Politics openers read as intros.

## Where a merge pays off

- **brhistory** is the model case for the problem: 24 essay-and-picture pairs, almost all adjacent and named in the text ("As the hand-written bill of sale shows", "the Longwood Plantation advertisement"). A merge by position (essay, then the pictures until the next essay), checked against its table, would fix most of the exhibition.
- **blue-and-grey Case 5**: one essay naming the four authors on the wall. Good test for "essay with a strip of 2-4 photos".
- **fpoc**: four one-to-one pairs in Golden Age and Decline (Warburg letter, register page, sheriff's sale, and the weak Durnford book).
- **made-in-america**: `#printers-and-commerce` with `#erie-canal`, and `#isaiah-thomas` with his colophon. Unpublished, so its anchors are free to change.

## Odd cases that need a new lightbox layout

1. **One essay, several groups of objects** (british-voices `#independence`, also `#joys` and `#contented-difficult`). The Departure essay introduces Daniell prints, Company School paintings, architecture on two continents and family ties: 15 objects, each with its own note. A single strip of 2-4 photos cannot hold it. It needs an essay layout with several small labeled strips, or the objects stay on the wall with a link back to the essay.
2. **A transcript that names a photograph in another gallery** (british-voices). Colonel Salmon, in `#lure-family-tradition`: "I've got the portraits in the other room." The `#family-tradition` photograph in the Passage gallery shows him posing with one of them. The transcript is several thousand characters and many speakers. The right layout is a "see the photograph" link both ways, or the photograph shown beside Salmon's passage only, not a merge of the two entries.
3. **One picture, two essays**. In brhistory, `#huey-longs-funeral-1935` belongs to both `#huey-long` ("assassinated in 1935") and `#the-capitols` ("its grounds were overwhelmed with flowers following Huey Long's assassination"). In made-in-america, `#constitutionalist` is claimed by `#partisan-presses` and `#print-and-slavery` (its second picture is the "Insurrection of Blacks" report), and loosely by `#printing-boom`. Either one entry holding both essays, or the picture in one essay and a link from the other.
4. **One document on several tiles** (unionartgallery). Emails "page 1" and "page 2", flyers "front" and "back", a three-page list: each page is its own entry with only the show's name for a caption. This needs the reverse of a merge into text: pages folded into one entry with an image group, which the object view already turns.
5. **An essay pointing backward to other cases** (blue-and-grey `#case-12-text`). It names *General Lee and Santa Claus*, the Oliver Optic Blue and Gray series and *Two Little Confederates*, which hang in Cases 3, 5 and 4; the Case 3 and 5 tiles answer "see Case 12". A cross-reference layout, not a merge.

## What should not merge, and why

- **blue-and-grey case essays and their books** (except the named pairs). The essays introduce a period; the books are the exhibition. Folding 3 to 20 books into each essay would turn every case into one entry and hide the cover wall. The "Case N on display" photographs and "Also in the case" lists belong to the case as a whole.
- **british-voices objects into section essays.** Every object already carries its own paragraph. A merge adds nothing the object lacks and makes the essay unreadable.
- **british-voices interview galleries.** Long transcripts of many speakers. Link the few named photographs; leave the text whole.
- **"In the case" lists, "Not pictured", "Other Photographs"** (brhistory): lists of what is absent, or photographs with full captions of their own.
- **fpoc `#durnford-book` into `#beyond-new-orleans`.** The essay never mentions Durnford or Plaquemines Parish; a merge would claim a link the text does not make.
- **fpoc Collections, Terminology and Resources.** Lists and definitions, no pictures. The register page's source is described in `#nopl`, but a list entry should not absorb a picture.
- **unionartgallery show headings.** There is no text to merge into yet; the show texts exist only as pictures of artist statements, articles and emails.
- **Anything across galleries.** Twelve cases name a picture in another gallery. Moving the picture would empty its own gallery's story; a link is the right tool every time.

## Anchors

Every entry's anchor is its heading id, and the wall tile links to it. A merge retires the absorbed picture's anchor. A search of the repository's scripts, docs, templates and JavaScript found no links to any of the picture anchors named in these tables, and the in-text cross-references ("See Case 4", "see Case 12") are plain text. The two unpublished exhibitions have no outside links at all.

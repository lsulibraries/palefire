# LSU Union Art Gallery: pairing audit

Page: /v2/special/exhibitions/unionartgallery (not published: the live address answers 404).

From build data: `scripts/palefire_exhibit_unionartgallery.php`, `scripts/data/unionartgallery.json` and `scripts/palefire_exhibit_unionartgallery_wall.php` (which rebuilt the five galleries as walls), plus the cover label in `scripts/palefire_exhibit_cover_labels.php`. Changes made in the editor since are not visible here. The page could not be checked live: it answers 404 on lib.lsu.edu and libstage.lsu.edu, even signed in, so it has not been built on either site yet.

This exhibition has almost no text to pair. Apart from the introduction, the only prose is one sentence under the Pure Vision heading. Each gallery is a wall of shows: an entry with a heading and no picture starts a sub-gallery (a heading across the wall, as `_palefire_exhibit_wall()` describes it, "the Union Art Gallery's shows"), and every picture after it is its own entry whose caption is only the show's name. So the show heading and its pictures are already grouped on the wall, but the object view opens one flyer or photograph at a time, with nothing more than the show's name beside it.

The real pairing problem here is different: several single documents (two-page emails, a three-page list, letters and flyers with their backs) were split into one tile per page.

Anchors: show headings use the show's slug (`#paul-dufour`) and each picture the slug plus a number (`#paul-dufour-1` ... `#paul-dufour-13`). `js/exhibition.js` moves a show's anchor onto its heading across the wall, so `#pure-vision` lands over the show's tiles; that behavior must survive any restructuring. A merge of pages into one entry would retire the numbered anchors after the first.

| Gallery | Text entry | Paired entries | Shape | Confidence | Evidence |
|---|---|---|---|---|---|
| Introduction | gallery text | gallery lead (Janice Sachse, *Noon in My Garden*) | Other: lead picture already beside the gallery text | high | The text describes the gallery's three approaches and never names Sachse; her show is in Louisiana Artists (`#janice-sachse-2` is the same painting). |
| Studio Art | `#paul-dufour` (heading, no text) | `#paul-dufour-1` to `#paul-dufour-13` | Other: show heading over 13 untexted pictures | high | Every caption reads "Paul Dufour". Two scrapbook pages, two posters, nine studio photographs. |
| Studio Art | `#pure-vision` | `#pure-vision-1` to `#pure-vision-5` | Other: one sentence over five pictures | high | "The gallery simultaneously hosted exhibitions called 'Turn, Turning, Turned' and 'Pure Vision: American Bead Artists'"; the five tiles are both handbills, a necklace and two works. The only show with text, and it covers two shows. |
| Studio Art | `#tamarind` | `#tamarind-1`; `#tamarind-2` with `#tamarind-3` | Other: one document split across tiles | high | `#tamarind-3` is "Back of Tamarind's 'A Renaissance of Lithography'", the reverse of `#tamarind-2`. |
| Studio Art | `#teaberry` | `#teaberry-1` with `#teaberry-2` | Other: one document split across tiles | high | Flyer and "Back of Flyer". |
| Studio Art | `#transparent-motifs` | `#transparent-motifs-1` | Picture with no text | high | Heading reads "Motifs", flyer reads "Motives" (left as written in the corrections log). |
| Louisiana Artists | `#four-women-artists` | `#four-women-artists-1` to `#four-women-artists-7` | Other: show heading over 7 untexted pictures | high | Photograph, Advocate article, flyer and four artist statements. The artist statements are text documents shown as pictures; transcribing them would give this show its text. |
| Louisiana Artists | `#chalk-festival` | `#chalk-festival-1`, `#chalk-festival-2` | Picture with no text | high | Two photographs. |
| Louisiana Artists | `#clyde-connell` | `#clyde-connell-1`, `#clyde-connell-2` | Picture with no text | high | Pamphlet and magazine page. |
| Louisiana Artists | `#where-we-live-femas-airport-village` | `#…-2`, `#…-3`, `#…-4` (one list); `#…-5`, `#…-6` (one email); `#…-1` flyer | Other: one document split across tiles | high | "Names of children photographers ... (page 1/2/3)" and "Email from Pam Connolly (page 1/2)". |
| Louisiana Artists | `#janice-sachse` | `#janice-sachse-1` to `#janice-sachse-3` | Picture with no text | high | Pamphlet and two paintings; one of them is the exhibition's cover. |
| Louisiana Artists | `#uprooted` | `#uprooted-3` with `#uprooted-4`; `#uprooted-1`, `#uprooted-2` | Other: one document split across tiles | high | "Email from Susan Hoffman to Judi Stahl about her Katrina experiences (page 1/2)". |
| Louisiana Artists | `#william-claxton-jazz` | `#william-claxton-jazz-1` with `-2`; `-3` | Other: one document split across tiles | high | Flyer "(front)" and "(back)", then a Claxton photograph of Ray Charles. |
| Interdisciplinary Collaboration | `#international-expo` | `#international-expo-1` | Picture with no text | high | |
| Interdisciplinary Collaboration | `#arts-of-west-africa` | `#arts-of-west-africa-1` to `-4` | Picture with no text | high | Three event photographs and a Reveille clipping. |
| Interdisciplinary Collaboration | `#getting-along` | `#getting-along-1` to `-9` | Other: show heading over 9 untexted pictures | high | Flyer, six photographs, a panel flyer and an article. The introduction's "race relations in the 1940s" refers to this show; that sentence is the only text about it. |
| Interdisciplinary Collaboration | `#mad-magazine` | `#mad-magazine-1` to `-3` | Picture with no text | high | "Humor in the Jugular Vein". |
| Celebration of Books | none (no show headings) | `#celebration-of-books-1` to `-9` | Picture with no text | high | Two shows (Turning the Page; Artists' Books by Printmakers) with no heading between them. `-6` to `-9` share one caption, "Artist book authors featured in the exhibit", and are likely pages of one list. |
| Visiting Artists | `#bill-hutson` | `#bill-hutson-1`, `#bill-hutson-2` | Picture with no text | high | Flyer and a written evaluation. |
| Visiting Artists | `#luis-cruz-azaceta` | `-1` to `-4`; `-5` with `-6` | Other: one document split across tiles | high | "Letter from Azaceta to Judi Stahl" and "Back of letter". |

## Notes for a merge

- There is nothing to merge text into. The useful phase 3 work here is the reverse: fold each split document (front and back, page 1 and 2) into one entry with an image group, so the object view turns its pages. Seven documents qualify (Tamarind, Teaberry, the FEMA list, the Connolly email, the Hoffman email, the Claxton flyer, the Azaceta letter), and probably the Celebration of Books list.
- Turning each show heading into a text plate would only work once the shows have text. The artist statements, articles and emails already hold that text, as images.
- Celebration of Books has two shows and no heading between them; that is a heading to add, not a merge.

## Gallery intros

A gallery intro is a first text entry that speaks for the whole gallery and belongs on its cover with a Show more button, instead of hanging as plate 01. Source: build data.

| Gallery | First text entry | Gallery intro? | Confidence | Own intro or lead now | Evidence |
|---|---|---|---|---|---|
| Introduction | none (cover text) | already | high | cover essay with lead | Already on the cover. |
| Studio Art | none | no | high | lead only | The first entry is the Paul Dufour show heading with no text; the only text (Pure Vision) belongs to one show. |
| Louisiana Artists | none | no | high | lead only | Show headings only. |
| Interdisciplinary Collaboration | none | no | high | lead only | Show headings only. |
| Celebration of Books | none | no | high | lead only | Pictures only. |
| Visiting Artists | none | no | high | lead only | Show headings only. |

None of the five walls has any gallery text. The introduction's three themes (studio art, Louisiana identity, critical dialogue) map onto these galleries and could seed a short intro for each.

# Pairing audit: Woven Louisiana History: Acadian Textiles (woven)

Live page: https://lib.lsu.edu/v2/oralhistory/exhibitions/woven, read 2026-12-11. Built by `scripts/palefire_exhibit_woven.php` with `scripts/data/woven.json`; `scripts/palefire_exhibit_woven_press.php` added the New York display picture, the Hill Memorial Library Exhibition text and the gallery lead.

One gallery, In Their Words, six entries. The two narrators are already whole (portrait, bio, clip). The one essay-and-tile pair is the press script's: it placed the New York display photo right after the essay about the project, as its own tile. Both name Louise Olivier.

Shape key as in `batch-c-summary.md`.

| Gallery | Text entry | Paired entries | Shape | Confidence | Evidence |
|---|---|---|---|---|---|
| In Their Words | `#gladys-clark` ("I'm an Acadian weaver") | already one entry (portrait with towels + bio + clip); the gallery lead (Clark weaving in costume, c. 1950) is a second picture of her | clip (already merged) | high | Bio: "One of the last traditional Cajun weavers of coton jaune." The lead picture could join her entry as a second figure. |
| In Their Words | `#the-acadian-handicraft-project` | `#an-acadian-handicraft-display-in-new-york` | 1+1 | high | Essay: "Its field representative, Louise V. Olivier ... showed it at public libraries, meetings and festivals." Caption: "Mrs. Elmer Stewart, Louise 'LuLu' Olivier and Congressman Henry Larcade at an Acadian Handicraft display in New York, c. 1949." |
| In Their Words | `#laura-mae-romero` ("I know my work") | already one entry (newspaper photo + bio + clip) | clip (already merged) | high | Photo: Romero holding her baby daughter in a white embroidered gown; bio: she sewed "christening dresses, infant gowns." |
| In Their Words | `#the-hill-memorial-library-exhibition` | none on the page | text-only | high | Names Evangeline, "Acadian girls" photographs and Gladys Clark's papers; none is pictured. |
| In Their Words | `#about-the-interviews` | `#gladys-clark`, `#laura-mae-romero` clips | other: source note naming clips | high (do not merge) | "Gladys Clark spoke with Maida Bergeron ... Laura Mae Romero was interviewed about 1995." It is the citation for both clips, not content for one. |

Counts for woven:

- 1 text + 1 picture: 1
- text + clip/portrait: 2 (already merged)
- text with no picture: 1
- other: 1 (source note)
- gallery intro: 0 (one low candidate, kept as 1+1; see below)
- 1+2-4, book, picture shared, picture with no text, timeline: 0

Anchors a merge would change: `#an-acadian-handicraft-display-in-new-york` would go into `#the-acadian-handicraft-project`.

## Gallery intros

A gallery intro is a first text entry that speaks about the gallery as a whole and belongs on the gallery's cover, beside its title and entry count, folded with "Read more" (the wall intro in `js/exhibition.js`, `initWalls()` and `foldIntro()`), rather than hanging as plate 01. Read live, 2026-12-11.

| Gallery | First text entry | Gallery intro? | Confidence | Evidence | Gallery's own intro / lead caption now |
|---|---|---|---|---|---|
| In Their Words | `#the-acadian-handicraft-project` (plate 02, after Gladys Clark) | no; keep it as an essay with the New York display photo | low | It is general background on the project, the kind of text an intro holds. But the exhibition cover already says the same ("From 1942 until 1962, LSU's General Extension Division ran the Acadian Handicraft Project. Its field representative, Louise Olivier, bought handspun and handwoven cotton ..."), and this is the exhibition's only gallery, so a gallery intro would repeat the cover. Its one picture tie (Olivier in New York) makes it a 1+1 instead. | No wall intro. Lead caption: "Gladys Clark weaving in costume, c. 1950." |

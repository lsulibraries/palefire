# Pairing audit: The Relentless Pursuit of "Equal": Integrating LSU (rpoe)

Live page: https://lib.lsu.edu/v2/oralhistory/exhibitions/rpoe, read 2026-12-11. The Nation gallery is a timeline context lane (Display `context`) and does not hang on the page, so its rows come from build data (`scripts/data/integrating-lsu.json`, `scripts/palefire_exhibit_integrating_lsu.php`).

RPOE is already built the way phase 2 wants: almost every dated event is one entry that holds its own picture, text and clip, so the essay-and-tiles split from Louisiana for Bibliophiles barely happens here. What remains:

- **Chapter labels.** Each wall opens its chapters with an undated text entry ("The lawsuits, 1946–1953", "Segregation reaffirmed, 1958", and so on). Only "The lawsuits" has a sentence; the rest are empty headings. These are dividers, not essays, and should not merge.
- **Dated events with no picture.** Many events are a sentence, sometimes with a clip. Several name a person or place whose picture hangs on a neighboring event. These are timeline events: each keeps its own date and its own place on the timeline band, so a merge would take an event off the timeline. The useful fix is a "see also" link or a shared portrait, not a merge.
- **One misplaced picture.** The Esso station photo hangs on "Strike Ends, Boycott Begins" but belongs with the gasoline collections in "Mass Meetings".

Anchors: every dated entry's anchor is a timeline target (the band links to `#<anchor>`), so any merge must keep the absorbed anchor as an alias or redirect it.

Shape key: 1+1 = 1 text + 1 picture; 1+2-4 = 1 text + 2-4 separate pictures; book = 1 text + multi-page book; clip = text + clip/portrait; shared = picture shared by two or more texts; pic-only = picture with no text; text-only = text with no picture; timeline = timeline event case; other = described.

| Gallery | Text entry | Paired entries | Shape | Confidence | Evidence |
|---|---|---|---|---|---|
| Integrating LSU | The lawsuits, 1946–1953 (no anchor, chapter label with one paragraph) | none to merge; names A. P. Tureaud, Sr., pictured in `#tureaud-jr-sues-lsu` | gallery intro (see Gallery intros below) | medium | "Many of the cases were argued by A. P. Tureaud, Sr." The wall's lead picture is the same Tureaud photo. |
| Integrating LSU | `#hatfield-sues-lsu-law` (1946, sentence only) | `#southern-university-law-school-opens` (1947, sentence + Tureaud, Jr. clip on a deposition) | timeline | medium | 1947 event: "Hatfield's case is dismissed as a result." Two dates, one story; keep both events, link them. |
| Integrating LSU | `#wilson-sues-lsu-law` (text + Tureaud, Jr. clip) | portrait of Tureaud, Jr. in `#tureaud-jr-sues-lsu` | clip | medium | Clip speaker is A. P. Tureaud, Jr.; "He was represented by attorney A. P. Tureaud, Sr." No portrait in this entry. |
| Integrating LSU | `#lsu-law-admits-collins-and-morial`, `#payne-sues-lsu-graduate-school`, `#foister-sues-lsu-medical-school`, `#tureaud-jr-sues-lsu` | already one entry each (picture + text, most with clip) | clip (already merged) | high | Each picture's caption names the event's subject. |
| Integrating LSU | `#first-black-graduate` (1951, Harrington) | none | text-only | high | No picture of Charles E. Harrington anywhere in the exhibition. |
| Integrating LSU | Segregation reaffirmed, 1958 (empty chapter label) | none | other: chapter label | high (do not merge) | Heading only, no body. |
| Integrating LSU | `#first-black-slis-graduate`, `#lsu-stands-on-segregation` | already one entry each | 1+1 (already merged) | high | Captions name Ollie H. Burns and the Board's vote. |
| Integrating LSU | Undergraduates on campus, 1964–1972 (empty chapter label) | none | other: chapter label | high (do not merge) | Heading only. |
| Integrating LSU | `#undergraduates-sue-to-integrate-lsu` (text + Freya Anderson Rivers clip) | Dupuy Anderson's portrait is in the Boycott exhibition (`/boycott#anderson`) | clip, cross-exhibition | low | Clip: "Daddy [Dupuy Anderson] filed suit to integrate LSU." No picture in RPOE. |
| Integrating LSU | `#first-african-american-dorm-resident`, `#harambe-established-at-lsu`, `#kerry-pourciau-elected-sga-president`, `#alpha-kappa-alpha-established-at-lsu` | already one entry each (Gumbo page + text + clip) | clip (already merged) | high | Whole Gumbo pages with a focus box (`palefire_exhibit_rpoe_gumbo_pages.php`, `palefire_exhibit_rpoe_newspaper_pages.php`). Maxine Crump is also a narrator in gu272. |
| Integrating LSU | Recognition, 1990 (empty chapter label) + `#lsu-names-a-building-for-a-p-tureaud-sr` | already one entry | 1+1 (already merged) | high | Daily Reveille report of the dedication. |
| The 1953 Bus Boycott | February: Ordinance 222 (empty chapter label) | none | other: chapter label | high (do not merge) | Heading only. |
| The 1953 Bus Boycott | `#jemison-files-complaint` (Jemison portrait + text + 2 clips) | portrait also serves `#ordinance-222`, `#law-tested`, `#mass-meetings` | shared | high | Jemison is the speaker of the `#ordinance-222` and `#mass-meetings` clips; `#law-tested`: "Reverend Jemison tests the law." |
| The 1953 Bus Boycott | `#ordinance-222` (text + Jemison clip, no picture) | `#jemison-files-complaint` portrait | timeline | high | Clip speaker Rev. T. J. Jemison. Keep separate (own date); show the portrait. |
| The 1953 Bus Boycott | June: The strike and the boycott (empty chapter label) | none | other: chapter label | high (do not merge) | Heading only. |
| The 1953 Bus Boycott | `#compliance-ordered` (Willis Reed portrait + text + Reed clip) | portrait also named in `#struggle-continues` | shared | medium | `#struggle-continues`: "Many objected ... (including Johnnie Jones, Willis Reed, Dupuy Anderson ...)". |
| The 1953 Bus Boycott | `#law-tested`, `#drivers-suspended` (sentences only) | `#jemison-files-complaint` (Jemison); `#drivers-strike` headline | timeline | medium | Both name Ordinance 222 and lead into the strike; each has its own date. |
| The 1953 Bus Boycott | `#drivers-strike` (headline + text) | already one entry | 1+1 (already merged) | high | Headline dated June 15, 1953. Same headline is in the Boycott exhibition's `#strike`. |
| The 1953 Bus Boycott | `#boycott-announced` (sentence only) | none in RPOE | text-only | high | Names Raymond Scott and WLCS; no picture of either. |
| The 1953 Bus Boycott | `#strike-ends-boycott-begins` (Esso photo + text + 2 clips) | the Esso photo belongs with `#mass-meetings` | other: misplaced picture | medium | Photo: "An Esso station in Baton Rouge, 1953." `#mass-meetings`: "the UDL collected money to purchase gasoline for the car pool." The Boycott exhibition says Horatio Thompson's Esso stations sold that gasoline at cost. |
| The 1953 Bus Boycott | `#mass-meetings` (text + 2 clips, no picture) | Esso photo from `#strike-ends-boycott-begins`; Jemison portrait | timeline | medium | See above. A move of one figure, not a merge. |
| The 1953 Bus Boycott | The compromise and after (empty chapter label) | none | other: chapter label | high (do not merge) | Heading only. |
| The 1953 Bus Boycott | `#ordinance-251` (sentence only) | `#boycott-ends` | timeline | medium | `#boycott-ends`: "negotiate a compromise (Ordinance 251)". Two days apart; keep both. |
| The 1953 Bus Boycott | `#boycott-ends`, `#struggle-continues` (text + Johnnie Jones / Almenia Freeman clips) | Jones and Freeman portraits are in the Boycott exhibition (`/boycott#jones`, `/boycott#freeman`) | clip, cross-exhibition | medium | Clip speakers named in each entry. |
| The 1953 Bus Boycott | `#king-learns-from-baton-rouge` (King portrait + text + Jones clip) | already one entry | clip (already merged) | high | |
| East Baton Rouge | Before 1960 (empty chapter label) | none | other: chapter label | high (do not merge) | Heading only. |
| East Baton Rouge | `#naacp-branch-founded` (sentence only) | none | text-only | high | Names Benjamin Stanley; no picture. |
| East Baton Rouge | `#mckinley-opens`, `#integrating-recreation` | already one entry each | clip (already merged) | high | |
| East Baton Rouge | `#discrimination-in-world-war-ii`, `#white-only-golf-courses` (text + clips) | Dupuy Anderson portrait in the Boycott exhibition | clip, cross-exhibition | low | Clip speakers Dupuy Anderson and Reginald Brown. |
| East Baton Rouge | Sit-ins and marches, 1960–1962 (empty chapter label) | none | other: chapter label | high (do not merge) | Heading only. |
| East Baton Rouge | `#kress-sit-in` (text + Hatter clip, no picture) | `#capitol-march` (front page + march photo) | timeline | medium | `#capitol-march`: "marched ... in support of their jailed comrades," the Kress protesters arrested the day before. |
| East Baton Rouge | `#garner-v-louisiana` (sentence only) | `#kress-sit-in` | timeline | medium | The ruling is on the convictions of the March 1960 sit-in participants. |
| East Baton Rouge | `#core-sit-ins` (text + Hurst clip), `#_5-core-arrests` (sentence only) | `#cox-v-louisiana` front page | timeline | high | `#cox-v-louisiana`: "in support of the 25 jailed CORE members." Note the odd anchor `#_5-core-arrests` (the leading "2" was dropped). |
| East Baton Rouge | `#su-students-expelled` (sentence only) | none | text-only | high | |
| East Baton Rouge | Pools, stores and backlash, 1963–1964 (empty chapter label) | none | other: chapter label | high (do not merge) | Heading only. |
| East Baton Rouge | `#pool-closed` (sentence only) | `#city-park-pool-integration` (newspaper report) | timeline | high | "the Parks Commission closed City Park swimming pool." |
| East Baton Rouge | `#backlashes-against-activists` (text + Inez Anderson clip) | none | clip, no portrait | high | No picture of Inez Anderson. |
| East Baton Rouge | `#department-store-integration` (sentence only) | none | text-only | high | |
| East Baton Rouge | Grief and violence, 1968–1972 (empty chapter label) | none | other: chapter label | high (do not merge) | Heading only. |
| East Baton Rouge | `#firebombing`, `#voluntary-curfew` (sentences only) | `#king-assassinated` (front page), `#mourning-kings-murder` (2 photos) | timeline | medium | Four events April 4–8, 1968; the two pictured ones frame the two that are not. |
| East Baton Rouge | `#police-shoot-youth` (text + Burns clip) | none | clip, no portrait | high | |
| East Baton Rouge | `#capitol-march`, `#mourning-kings-murder`, `#su-students-killed` | already one entry with two pictures each | 1+2-4 (already merged) | high | Two figures in one entry. |
| The Nation (context lane, from build data) | `#plessy-v-ferguson` | already one entry (marker photo + text) | 1+1 (already merged) | high | The photo is also the gallery's lead. |
| The Nation (from build data) | `#world-war-ii`, `#korean-war`, `#vietnam-war`, `#civil-rights-act`, `#voting-rights-act` | none | text-only, timeline | high | Context events with no pictures; folded into the timeline band, not hung. |
| About the Exhibition (story) | three text blocks (exhibition, Old Ways No More, Acknowledgments) | none | text-only | high (do not merge) | Story gallery, not a wall. |

Counts for rpoe (each row above counted once, "already merged" rows counted by their shape):

- 1 text + 1 picture: 4 (all already merged)
- 1 text + 2-4 pictures: 1 row covering 3 entries (already merged)
- text + clip/portrait: 10 (4 already merged; 6 have a portrait in another exhibition or none at all)
- picture shared by two or more texts: 2
- text with no picture: 7
- timeline event cases: 10
- gallery intro: 1 (The lawsuits, 1946–1953)
- other: 10 chapter labels (Recognition, 1990 is folded into its event's row), 1 misplaced picture
- picture with no text, multi-page book: 0

## Gallery intros

A gallery intro is a first text entry that speaks about the gallery as a whole and belongs on the gallery's cover, beside its title and entry count, folded with "Read more" (the wall intro in `js/exhibition.js`, `initWalls()` and `foldIntro()`), rather than hanging as plate 01. Read live, 2026-12-11.

| Gallery | First text entry | Gallery intro? | Confidence | Evidence | Gallery's own intro / lead caption now |
|---|---|---|---|---|---|
| Timeline | none (no entries) | no | high | The band has its own intro ("The exhibition's four galleries side by side ..."). | Own intro text; no lead. |
| Integrating LSU | The lawsuits, 1946–1953 | yes, the paragraph; keep the heading as the first chapter label | medium | "LSU was integrated one school at a time, through separate suits for the law school, the graduate school and the undergraduate college. Many of the cases were argued by A. P. Tureaud, Sr." It sums up the whole wall (law, graduate, undergraduate), not one event. Only the 1946–1953 chapter label carries a body, so it reads as plate 01. | No wall intro. Lead caption: Tureaud and his father in the registrar's office (no duplication). |
| The 1953 Bus Boycott | February: Ordinance 222 (empty chapter label) | no | high | Heading only, no body. | No wall intro; lead caption: the Esso station. The wall has no intro at all; one could be written, but there is nothing to move. |
| East Baton Rouge | Before 1960 (empty chapter label) | no | high | Heading only. | No wall intro; lead caption: marchers, April 5, 1968. |
| The Nation (context lane, build data) | Plessy v. Ferguson (has a picture) | no | high | First entry is a dated event with the marker photo. | Not hung. |
| About the Exhibition | none (story gallery) | no | high | Its text is already the gallery's own text. | Own text. |

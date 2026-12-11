# Free People of Color in Louisiana: pairing audit

Page: https://lib.lsu.edu/v2/special/exhibitions/fpoc (read from the live page, 2026-12-11).

Six of the eleven galleries (Introduction, Contexts, Early Days, Transition, Legacies, About) are cover galleries: one lead document beside one long essay, with no entries. Picture and text already meet there, so they are outside the merge question, but in every case the essay never mentions the document beside it (checked by name for each). The lead captions carry the document's story on their own.

Only Golden Age and Decline hang entries on a wall, and they are mostly essays: nine text plates and four document tiles. Collections, Terminology and Resources are lists of text with no pictures.

Anchors: every entry's anchor is its heading id (for example `#warburg-letter`). A merge retires the document's anchor.

| Gallery | Text entry | Paired entries | Shape | Confidence | Evidence |
|---|---|---|---|---|---|
| Introduction, Contexts, Early Days, Transition, Legacies, About | gallery essay | gallery lead document | Other: cover gallery, essay and lead already together | high | No merge needed. None of the essays names its lead (Marianne's petition, Circe's act of freedom, Durand's letter, Lemelle's land claim, the *L'Union Louisianaise* prospectus, Meullion's receipt). Contexts speaks of "freedom papers" and Legacies of "two newspapers", which is as close as they come. |
| Golden Age | `#statehood` | none | Text with no picture | high | General history of the period. |
| Golden Age | `#arts` | `#warburg-letter` | 1 text + 1 picture | high | "Eugène and Daniel Warburg ... became highly regarded sculptors and marble workers"; the letter introduces "the sculptor Eugène Warburg" in Paris. |
| Golden Age | `#business` | none | Text with no picture | high | Names Soulié, Macarty, Casanave, Lafon, Couvent, Delille, Roudanez, Rillieux; none is pictured. |
| Golden Age | `#beyond-new-orleans` | `#durnford-book` | 1 text + 1 picture | low | Free black planters outside New Orleans; Andrew Durnford (St. Rosalie Plantation, Plaquemines Parish) is not named, and Plaquemines is not among the parishes listed. |
| Decline and Civil War | `#laws` | `#register-page` | 1 text + 1 picture | medium | "free persons of color were required to carry passes ... and have their racial status designated in all public records"; the register lists who "was allowed to stay". |
| Decline | `#leaving` | `#sheriffs-sale` | 1 text + 1 picture | medium | "The Panic of 1837 ... pressured some wealthy blacks to sell property"; the 1860 sale is from the succession of John Taylor, a free man of color, who is not named. |
| Decline | `#divided-loyalties`, `#mixed-blessing` | none | Text with no picture | high | Native Guard and wartime losses; nothing pictured. |
| The Collections | `#lsu`, `#lsm`, `#hnoc`, `#tulane`, `#nopl` | none | Text with no picture | high | Collection descriptions with links. The register in `#nopl` is the source of `#register-page`, but a list entry should not absorb a picture. |
| Terminology | `#creole`, `#controlled-vocabularies`, `#historical-terminology` | none | Text with no picture | high | |
| Resources | `#bibliography`, `#online-records`, `#subject-guides`, `#organizations` | none | Text with no picture | high | |

## Notes for a merge

- Golden Age and Decline are the only galleries where a merge applies, and each pair is one essay plus one document. After merging, each wall would show four picture tiles with their essays inside and five essays still alone; the walls would read better as one "essay beside a document" layout per pair.
- `#durnford-book` is the weakest pair. Merging it into `#beyond-new-orleans` would put a Plaquemines Parish memorandum book under an essay about the prairies and the bayou country. Leave it alone, or add a sentence about Durnford first.
- The cover galleries are the model the rest of this exhibition already follows: one document, one essay, side by side.

## Gallery intros

A gallery intro is a first text entry that speaks for the whole gallery and belongs on its cover with a Show more button, instead of hanging as plate 01. Source: live page.

| Gallery | First text entry | Gallery intro? | Confidence | Own intro or lead now | Evidence |
|---|---|---|---|---|---|
| Introduction, Contexts, Early Days, Transition, Legacies, About | none | already | high | cover essay (1,900 to 7,400 characters) with lead | These galleries are already the target layout: essay on the cover beside the lead. |
| Golden Age | `#statehood` | yes | high | lead only | "the granting of statehood in 1812 coincided with the beginning of the 'golden age'"; frames the arts, business and beyond-New-Orleans essays that follow; names no document. |
| Decline and Civil War | `#laws` | yes | medium | lead only | "Louisiana's 'golden age' of free people of color fell into decline around 1830" sets up the gallery, though its last sentence also describes `#register-page`. |
| The Collections | `#lsu` | no | high | own intro (2,673 characters) | One institution's list; the gallery already has an intro. |
| Terminology | `#creole` | no | high | own intro (1,176 characters) | One term's definition. |
| Resources | `#bibliography` | no | high | lead only | A list. |

# Made in America: pairing audit

Page: https://lib.lsu.edu/v2/special/exhibitions/made-in-america (not published: anonymous visitors get "Access denied").

From build data, `scripts/palefire_exhibit_made_in_america.php` and `scripts/data/made-in-america.json`, then checked against the live page as a signed-in user on 2026-12-11: the galleries, entries, their order and which hang as text plates match the data exactly. The text quoted below comes from the data.

This is a new 2026 exhibition, and it was built the way phase 2 wants the others to look: Franklin, Carey, Levy, Bigelow and the Darby map are single entries with the pictures and the text together. What remains is the Introduction's run of essays (text plates with a Summary), which name works that are either not pictured or hang a few tiles away, and a Natural History gallery of pictures with captions but no essays.

Anchors: every entry's anchor is its `anchor` value in the data (for example `#erie-canal`). The page is unpublished, so no outside link depends on them yet; this is the cheapest exhibition in the batch to restructure.

| Gallery | Text entry | Paired entries | Shape | Confidence | Evidence |
|---|---|---|---|---|---|
| Introduction | gallery text | gallery lead (Louisiana Memorial, 1804) | Other: lead picture already beside the gallery text | high | No merge needed; the text does not name the Memorial. |
| Introduction | `#world-of-print` | none | Text with no picture | high | Bibles, newspapers, banknotes, broadsides in general. |
| Introduction | `#founded-with-print` | none | Text with no picture | high | Names *Common Sense*, *The Federalist Papers*, Washington's Farewell Address; none is pictured. |
| Introduction | `#thomas-paine` | none | Text with no picture | high | A biography with no picture of Paine or *Common Sense*. Odd one out: every other person profile in the exhibition has its object. |
| Introduction | `#partisan-presses` and `#print-and-slavery` | `#constitutionalist` | Picture shared by two texts | medium | Partisan presses: "printers were often partisan actors" (it names the *Aurora*, not the *Constitutionalist*). Print and slavery: the second picture is the paper's report of the 1811 German Coast uprising, "Insurrection of Blacks". The entry sits between the two essays. |
| Introduction | `#printing-boom` | none | Text with no picture | medium | Newspaper counts; the *Constitutionalist* could illustrate it too, a third claim on the same picture. |
| Introduction | `#printers-and-commerce` | `#erie-canal` | 1 text + 1 picture | high | "factory towns along the Erie Canal (completed 1825)"; the picture is Eaton's 1824 survey of the district adjoining the Erie Canal. Adjacent. |
| Introduction | `#independent-in-literature` | none | Text with no picture | high | Copyright and Noah Webster; nothing pictured. |
| Introduction | `#benjamin-franklin` | (own pictures) | Other: already one entry, picture and text together | high | Gulf Stream chart, folded and unfolded, with Miles's biography. Franklin is also named in `#partisan-presses` and `#thomas-paine`; leave those as mentions. |
| Printing and Printers | `#overview`, `#positions` | none | Text with no picture | high | General notes on presses and trades. |
| Printing and Printers | `#isaiah-thomas` | gallery lead (Thomas's 1788 colophon) | Other: text whose picture is the gallery lead | high | The lead caption reads "Printed at Worcester, by Isaiah Thomas". The essay hangs as a text plate while its only picture is the lead, which the object view does not open with it. |
| Printing and Printers | `#caslon` | `#isaiah-thomas`, gallery lead | Other: text note on another text | medium | "Printer Isaiah Thomas purchased most of his type from the Caslon foundry." Better as a paragraph inside `#isaiah-thomas` than as its own plate. |
| Printing and Printers | `#mathew-carey`, `#benjamin-levy` | (own pictures) | Other: already one entry, picture and text together | high | |
| Printing and Printers | none | `#moreau-de-saint-mery` | Picture with no text | high | "Printed by the author, 1796": a caption only; the gallery's texts do not mention Moreau de Saint-Méry. |
| Louisiana | `#darby-map` | (own pictures) | Other: already one entry | high | Map, detail and a note. |
| Louisiana | `#benjamin-levy` (Printing and Printers) | `#darby-map` | Other: text naming a related work in another gallery | medium | Levy "published ... William Darby's *A Geographical Description of the State of Louisiana* (1817)"; the Louisiana gallery shows Darby's map, not that book. A link, not a merge. |
| Louisiana | none | `#batture`, `#battle-of-new-orleans` | Picture with no text | high | Captions only; no essay in the gallery. |
| Natural History and Science | `#american-medical-botany` | (own pictures) | Other: already one entry | high | Two plates and a note on Bigelow. |
| Natural History and Science | none | `#american-ornithology`, `#american-entomology`, `#bartram`, `#elements-of-surgery`, `#telegraph` | Picture with no text | high | Captions only; the gallery has no essay. |

## Notes for a merge

- The two clean merges are `#printers-and-commerce` with `#erie-canal`, and `#isaiah-thomas` with his colophon (now only the gallery lead; it would need to be added as the entry's own figure).
- `#constitutionalist` is claimed by two essays on either side of it. One entry "Partisan presses and slavery" holding both essays and the two-picture newspaper would keep both readings.
- Do not invent pictures for `#thomas-paine`, `#founded-with-print` or `#independent-in-literature`. If the case in Hill shows a *Common Sense* or a Webster, that is a scan to request, not a merge.

## Gallery intros

A gallery intro is a first text entry that speaks for the whole gallery and belongs on its cover with a Show more button, instead of hanging as plate 01. Source: live page (signed in) and build data.

| Gallery | First text entry | Gallery intro? | Confidence | Own intro or lead now | Evidence |
|---|---|---|---|---|---|
| Introduction | `#world-of-print` | yes, but it would duplicate | medium | own intro (the exhibition text, about 1,900 characters) with lead | Layton's essay is a general picture of print in 1810 and names no object. The gallery already has an intro on its cover, so either it follows that intro under Show more or stays a plate; it should not become a second cover. |
| Printing and Printers | `#overview` | yes | high | lead only | Titled "Overview": presses, stereotype, steam, paper, women printers; introduces the printer profiles that follow and names no object. `#positions` (a glossary of trades) could follow under Show more. |
| Louisiana | none | no | high | lead only | Pictures only. |
| Natural History and Science | none | no | high | lead only | Pictures only. |

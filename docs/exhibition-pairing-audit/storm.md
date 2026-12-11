# Tempests: Storms in the Archives: pairing audit

Page: https://lib.lsu.edu/v2/oralhistory/exhibitions/storm (read from the live page, 2026-12-11). Built by `scripts/palefire_exhibit_tempests.php`.

Nothing here needs merging. All 41 entries in the five storm galleries are clips, and 40 of them already carry their picture in the same entry: either the speaker's portrait or a topical photograph, map or chart. There are no separate text plates, no narrators gallery and no loose pictures. Each gallery's lead picture is one of its entries' pictures repeated.

"Clip" counts as the entry's text. "Text + clip/portrait" means the picture is the speaker; "1 text + 1 picture" means a clip with a topical picture. "(in place)" means no merge is needed.

Anchors: every entry's anchor is its heading id. No merge is proposed, so none changes.

| Gallery | Text entry | Paired entries | Shape | Confidence | Evidence |
|---|---|---|---|---|---|
| The Old Storms | `#rigauds-grandmother-survived-the-storm-of-1893`, `#a-woman-and-her-three-children-perish-in-the-1926-storm`, `#the-1926-hurricane-and-the-end-of-one-familys` | same entry | 1 text + 1 picture (in place), 3 entries | high | 1853 survey of Grand Isle, a flood photo (also the gallery lead), a 1908 chart of Seabreeze Pass. |
| Audrey and the Marsh | `#hurricanes-flossy-and-betsy-riding-out-storms`, `#the-impact-of-hurricane-audrey-on-marsh-grass-and-erosion`, `#drought-fire-and-storms-in-the-marshlands-around-grand-chenier` | same entry | 1 text + 1 picture (in place), 3 entries | high | Coast Guard station, marsh die-back, a 1928 chart. |
| Audrey and the Marsh | `#red-cross-relief-work-after-hurricane-audrey` | same entry | 1 text + 1 picture (in place) | high | Ida Turcan clip; the photograph (`09-ida-turcan.jpg`, a child on the tile floor of a house that is gone) has alt text but an empty caption. Caption fix, not a merge. |
| Audrey and the Marsh | `#surviving-storms-by-seeking-shelter-in-resilient-oak-trees` | same entry | Text + clip/portrait (in place) | high | Yancy Welch. |
| Betsy | `#the-seriousness-of-betsy-as-men-prayed`, `#grand-isle-rebuilds-after-hurricanes-betsy-and-katrina`, `#long-term-effects-of-betsy-on-the-lower-ninth-ward`, `#surviving-in-the-floodwaters-of-hurricane-betsy`, `#evacuating-in-betsy-to-the-new-orleans-municipal-auditorium`, `#riding-out-hurricane-betsy-in-westwego`, `#national-guard-relief-efforts-after-betsy` | same entry | 1 text + 1 picture (in place), 7 entries | high | Archbishop Hannan, Grand Isle damage, National Guard, Lower Ninth Ward flooding, the view from Air Force One, the TIROS satellite image, President Johnson with William Marshall. |
| Betsy | `#learning-to-evacuate-after-getting-caught`, `#hurricanes-in-the-1960s-experiencing-the-eye-wall-in-betsy`, `#surviving-hurricane-betsy-the-impacts-of-camille-and-katrina`, `#storms-and-political-representation-in-plaquemines-parish`, `#grandfather-rode-out-betsy-with-his-dog-in-the-car` | same entry | Text + clip/portrait (in place), 5 entries | high | George Miller, Robert Gerdes, Jane Sedgebeer, Rose Jackson, Matthew Thiel. |
| Living with the Coast | `#terrebonne-parish-drainage-issues-during-storms`, `#after-the-storm-moving-away-or-elevating-camps-in-cocodrie`, `#the-danger-of-slow-moving-storms-to-barrier-islands`, `#small-storms-that-hit-grand-isle-seem-to-intensify`, `#grand-isles-mayor-on-convincing-people`, `#coastal-restoration-projects-the-transformation` | same entry | 1 text + 1 picture (in place), 6 entries | high | Maps, charts, storm tracks, an elevated camp, Grand Isle after Katrina, South Pass before and after. |
| Living with the Coast | `#constructing-homes-to-handle-flooding`, `#the-importance-of-coastal-restoration`, `#an-improved-oyster-harvest-after-hurricane-andrew` | same entry | Text + clip/portrait (in place), 3 entries | high | Don Gagnon, Kerry St. Pé, Buddy Daisy and Earl Melancon. |
| Katrina and Rita | `#escaping-through-the-roof-in-katrina`, `#losing-everything-after-katrina-in-lakeview`, `#the-emotional-trauma-of-being-displaced`, `#returning-to-new-orleans-after-katrina`, `#evacuating-riverbend-nursing-home-to-kentwood`, `#after-being-rescued-with-her-dog-getting`, `#a-hospitals-preparedness-for-hurricane-katrina`, `#fathers-experience-in-storms-gave-her-strength` | same entry | Text + clip/portrait (in place), 8 entries | high | Ridgley, Ashton, Collins, Minyard, the Chauvins, Webb, Aucoin, Bostick. |
| Katrina and Rita | `#human-kindness-kept-him-from-giving-up` | same entry | Text + clip/portrait (in place), with a second picture | high | Victor Cusher's portrait and the Lower Ninth Ward, October 1, 2005 (also the gallery lead). A clip with two pictures. |
| Katrina and Rita | `#evacuating-with-her-elderly-mother`, `#the-loss-of-livestock-after-hurricanes-rita-and-ike` | same entry | 1 text + 1 picture (in place), 2 entries | high | Displaced people being transported; cattle on high ground in Vermilion Parish. |
| Katrina and Rita | `#bonding-with-fellow-new-orleans-residents` | none | Text with no picture | high | Sharon Bart Normand's clip hangs as a text plate. No picture in the exhibition shows City Hall or Normand. |

## Gallery intro

Checked on the live page, 2026-12-11: whether each gallery's first text entry is really an introduction to the gallery as a whole (general, names no single picture or person, introduces what follows) that belongs on the gallery's cover beside its title and entry count, and whether the gallery already has its own opening text (the wall's folded intro with "Read more", built from the gallery's own text blocks in `js/exhibition.js`) or a lead caption.

| Gallery | First entry | Own intro / lead caption | Gallery intro? | Confidence | Evidence |
|---|---|---|---|---|---|
| The Old Storms, Audrey and the Marsh, Betsy, Living with the Coast, Katrina and Rita | a clip with its picture in every gallery (`#rigauds-grandmother-survived-the-storm-of-1893`, `#hurricanes-flossy-and-betsy-riding-out-storms`, `#the-seriousness-of-betsy-as-men-prayed`, `#terrebonne-parish-drainage-issues-during-storms`, `#escaping-through-the-roof-in-katrina`) | none / lead caption in each | No | high | No gallery opens with text; each opens on one narrator's clip. These galleries have no opening text at all, which is an editorial gap, not a merge. |
| About the Exhibition | not a wall: text only | lead is the poster | No | high | |

## Notes for later phases

- David Camardelle speaks in three clips (`#grand-isle-rebuilds-after-hurricanes-betsy-and-katrina`, `#riding-out-hurricane-betsy-in-westwego`, `#grand-isles-mayor-on-convincing-people`) and is never pictured; each clip has a topical picture, which is right.
- Rose Jackson's clip here and her clip in Do Not Tear Up My Earth (`dntume`, `#a-mother-s-child`) are the same narrator in two exhibitions. Outside this audit's scope, but worth a cross-link.
- The one layout this exhibition asks for is a clip with two pictures (Cusher).

# British Voices from South Asia: pairing audit

Page: https://lib.lsu.edu/v2/special/exhibitions/british-voices (read from the live page, 2026-12-11).

The exhibition alternates two kinds of gallery. The object galleries (Passage, Empire, Bungalows, Diversions, Never the Twain, Departure) each open with one long section essay, followed by objects that already carry their own caption and, usually, a short paragraph of their own. The interview galleries (Lure, Empire interviews, Bungalows interviews, Travel, Twain interviews, Departure interviews) are long transcribed excerpts, 3,000 to 14,000 characters each, with speaker names as subheadings and no pictures.

So the problem here is not an object missing its text: almost every object's own note travels with it. It is the opposite: each section essay sits alone as a text plate while describing whole groups of objects, and the interview galleries never meet the photographs of the people speaking or the places they describe.

Anchors: every entry's anchor is its heading id (for example `#family-tradition`). Note that `#family-tradition` (a photograph in Passage) and `#lure-family-tradition` (an interview text in Lure) are different entries with similar names. Speaker subheadings inside the interview entries have empty ids.

| Gallery | Text entry | Paired entries | Shape | Confidence | Evidence |
|---|---|---|---|---|---|
| Introduction | `#colonial-subculture`, `#the-exhibition`, `#acknowledgments` | none | Text with no picture | high | Introduction and credits; the only picture is the gallery lead. |
| The Passage to India | `#different-world` | `#pocket-book`, `#himalaya-spoon`, `#voyage-postcards` | 1 text + 2-4 separate pictures | medium | "Their literal passage on a steamship ... through the Suez Canal"; the three objects are the P. and O. guide, a liner souvenir and postcards of the voyage. Each has its own note. |
| Passage | `#different-world` | `#family-tradition` | 1 text + 1 picture | medium | "Sometimes generations of the same family went to India"; the photograph shows Colonel Salmon with a portrait of his East India Company ancestor. |
| Passage | none | `#runjeet-singh`, `#i-land-in-india` | Picture with no text | high | Each carries its own paragraph; the essay does not name them. |
| Interviews: The Lure of the East | `#lure-family-tradition` | `#family-tradition` (Passage gallery) | Other: interview naming a photograph in another gallery | high | Colonel W. A. Salmon: "Five generations before me served in India ... And I've got the portraits in the other room." The Passage photograph shows Salmon posing with one of those portraits. Best "clip with portrait" case in the batch. |
| Lure | `#lure-the-voyage` | `#pocket-book`, `#himalaya-spoon` (Passage gallery) | Other: interview naming objects in another gallery | medium | "It carried on in the P. and O.—Penninsular and Oriental—tradition." |
| Lure | `#lure-not-for-the-money`, `#lure-a-career-abroad`, `#lure-arrival` | none | Text with no picture | high | Transcripts only. |
| Running Your Little Empire | `#work-of-empire` | `#tour-surat`, `#royal-visit` | 1 text + 2-4 separate pictures | high | "wives would often play major roles in their husbands' work, touring with them"; tour-surat is an ICS officer's wife on tour, royal-visit a Political Service wife visiting a princely family. |
| Empire | `#work-of-empire` | `#mapping` | 1 text + 1 picture | high | "the Survey of India, which mapped the subcontinent"; caption: "An officer of the Survey of India mapping in the Himalayas". |
| Empire | `#work-of-empire` | `#practice-firing`, `#frontier-postcards`, `#constabulary` | 1 text + 2-4 separate pictures | medium | "intermittent warfare which broke out in such areas as the Northwest Frontier"; all three are Frontier pictures with their own notes. |
| Empire | `#work-of-empire` | `#bastar`, `#hill-states`, `#canal` | 1 text + 2-4 separate pictures | low | Political Service and administration in general; Bastar has its own paragraph on princely states. |
| Empire | `#work-of-empire` | `#christmas-card`, `#sepoy`, `#artillery-elephant`, `#moonshee`, `#tents`, `#doctors-tent` | Picture with no text | medium | Self-captioned; only loosely related to "two large armies" and touring. |
| Interviews: Running Your Little Empire | `#empire-interviews-a-trial-an-earthquake-a` | `#mapping` (Empire gallery) | Other: interview naming a photograph in another gallery | medium | "headed for Dehra Dun, which is one of the headquarters of the Survey of India, and so they taught me how to make maps"; the photograph is courtesy of Major General R.C.A. Edge, who speaks in these interviews. |
| Empire interviews | `#empire-interviews-riots-and-touring` | `#tents`, `#tour-surat` (Empire gallery) | Other: interview describing objects in another gallery | low | "When I was on survey I went out with two horses, an elephant and three bullock carts ... We'd sleep in tents." |
| Empire interviews | the other seven interview entries | none | Text with no picture | high | Transcripts only. |
| Life in the Bungalows | `#contented-difficult` | `#ranchi`, `#tea-bungalow`, `#tea-bungalow-interior` | 1 text + 2-4 separate pictures | medium | "Britons generally occupied commodious bungalows"; three bungalow photographs. |
| Bungalows | `#contented-difficult` | `#bearer-ayah`, `#dhoby`, `#servant-postcards`, `#dhobi-postcards`, `#figurines`, `#behind-the-bungalow`, `#shave`, `#comic-postcards` | Other: essay over a large run of self-captioned objects | medium | "commonly employed numerous servants to run the household"; eight servant objects, each with its own note. |
| Bungalows | `#contented-difficult` | `#plague-cemetery`, `#christmas-in-india`, `#pony`, `#hot-season`, `#dog-keepers` | Picture with no text | medium | Self-captioned; the essay's "sent home to England for schooling" echoes the Christmas in India note. |
| Interviews: Life in the Bungalows | `#bungalows-interviews-dhobis-and-bearers` | `#dhoby`, `#dhobi-postcards` (Bungalows gallery) | Other: interview describing objects in another gallery | medium | Sir Charles Dalton: "One of the best things about life in India was the dhobi". |
| Bungalows interviews | `#bungalows-interviews-punkahs-and-ice`, `#bungalows-interviews-the-hot-weather` | `#hot-season` (Bungalows gallery) | Other: interview describing objects in another gallery | low | Punkahs and heat; the advertisement is for cooling equipment. |
| Bungalows interviews | the other twelve interview entries | none | Text with no picture | high | Transcripts only. |
| Imperial Diversions | `#joys` | `#murree`, `#simla-mall`, `#simla`, `#dandis` | 1 text + 2-4 separate pictures | high | "Simla in the Himalayas became the official summer capital"; "hill stations". |
| Diversions | `#joys` | `#club-scene`, `#two-clubs` | 1 text + 2-4 separate pictures | high | "Virtually wherever in India a few Britons lived, a club evolved. It might have only a modest bar, a tennis court"; two-clubs shows the "Tennis Court & the Club, Nathiagali". |
| Diversions | `#joys` | `#beaters`, `#tiger`, `#over-ridden`, `#hog-hunting`, `#line-of-beaters` | 1 text + 2-4 separate pictures | medium | "the plenitude of wild game provided the shooting"; "horseback riding". Five pictures, more than a strip of four. |
| Interviews: Quite Improbable Places | `#travel-kashmir-and-simla` | `#simla`, `#simla-mall`, `#dandis` (Diversions gallery) | Other: interview describing objects in another gallery | medium | "Going up into the hill stations in rather like a sedan chair: coolies would carry you up". |
| Travel | `#travel-pigsticking-and-shooting`, `#travel-tigers-and-hounds` | `#hog-hunting`, `#over-ridden`, `#line-of-beaters`, `#beaters`, `#tiger` (Diversions gallery) | Other: interview describing objects in another gallery | medium | Pigsticking and tiger shoots. |
| Travel | `#travel-trains` | none | Text with no picture | high | |
| Never the Twain? | `#problematic` | `#garden-party`, `#red-cross-fete`, `#maharajah-dinner`, `#shepherd` | 1 text + 2-4 separate pictures | low | "they frequently had cordial relations with Indians"; the four pictures each carry their own note on social relations. |
| Twain | `#problematic` | `#cobras`, `#suttee`, `#ghats`, `#juggernaut`, `#mohurram`, `#old-deccan-days`, `#temples`, `#william-jones` | Picture with no text | medium | Self-captioned; the essay mentions "cultural misunderstandings" but no object. |
| Interviews: Never the Twain | `#twain-interviews-the-club` | `#two-clubs`, `#club-scene` (Diversions gallery) | Other: interview describing objects in another gallery | low | Indian officers in the clubs after 1930. |
| Twain interviews | `#twain-interviews-a-world-apart`, `#twain-interviews-caste-class-and-race` | none | Text with no picture | high | |
| No More India to Go To | `#independence` | `#gour`, `#plate` | 1 text + 2-4 separate pictures | high | "British landscape artists ... William and Thomas Daniell"; Gour is a Daniell aquatint, the plate "combines two aquatints by the Daniells". |
| Departure | `#independence` | `#clerk`, `#mica`, `#khansamah`, `#basket-makers` | 1 text + 2-4 separate pictures | high | "The tradition of Indian miniature painting adapted itself to a British market"; all four are Company School paintings. |
| Departure | `#independence` | `#mysore`, `#calcutta-esplanade`, `#views-of-bombay`, `#new-delhi`, `#brighton`, `#exhibitions` | Other: essay over a large run of self-captioned objects | high | "European style buildings sprouted all over India, while British architects adapted Indian styles for use both in India and Britain." Six pictures. |
| Departure | `#independence` | `#photo-album`, `#camp-coffee`, `#cadet-corps` | 1 text + 2-4 separate pictures | medium | "as a place where friends or family members lived"; photo-album's note says the same. |
| Interviews: No India to Go To | `#departure-interviews-partition`, `#departure-interviews-the-last-years` | none | Text with no picture | high | |

## Notes for a merge

- Do not fold objects into the section essays. Every object already has its own note; an essay with 15 to 19 objects would become a gallery inside a gallery. The better phase 2 answer is an essay layout with several small labeled strips ("Hill stations", "Clubs", "Field sports"), or simply a link from each object back to its essay.
- `#independence` is the hardest single entry: one essay that introduces four separate groups (Daniell prints, Company School paintings, architecture, family ties).
- The interview galleries should not merge with objects either: they are 3,000 to 14,000 characters each and speak for many people at once. The one clean cross-link is Salmon's "portraits in the other room" in `#lure-family-tradition` and the `#family-tradition` photograph; a "see the photograph" link both ways would do more than a merge.

## Gallery intros

A gallery intro is a first text entry that speaks for the whole gallery and belongs on its cover with a Show more button, instead of hanging as plate 01. Every gallery here except the Introduction already has its own intro on the wall, but it is a short epigraph (one or two interview quotations, 96 to 616 characters), so a section essay under it would not duplicate it. Source: live page.

The six section essays are the clearest gallery intros in batch B. They also replace the "essay framing many objects" rows in the main table: on the cover, the essay introduces the wall and each object keeps its own note.

| Gallery | First text entry | Gallery intro? | Confidence | Own intro or lead now | Evidence |
|---|---|---|---|---|---|
| Introduction | `#colonial-subculture` | yes | high | lead only | Introduces the exhibition; `#the-exhibition` and `#acknowledgments` can follow under Show more. |
| The Passage to India | `#different-world` | yes | high | epigraph (Innes-Wilson) | "The British dominions in India took shape gradually"; names no object. |
| Lure (interviews) | `#lure-not-for-the-money` | no | high | epigraph | A transcript, the first of five. |
| Running Your Little Empire | `#work-of-empire` | yes | high | epigraph (Hainsworth, Mason) | Overview of the services and armies whose pictures follow. |
| Empire interviews | `#empire-interviews-the-district` | no | high | epigraph | Transcript. |
| Life in the Bungalows | `#contented-difficult` | yes | high | epigraph (Adair, Edge) | "Recollections of English domestic life in India present a picture". |
| Bungalows interviews | `#bungalows-interviews-thick-walls-deep-verandahs` | no | high | epigraph | Transcript (after a sub-gallery heading). |
| Imperial Diversions | `#joys` | yes | high | epigraph (Metcalf) | Field sports, hill stations and the club, the three groups that follow. |
| Travel (interviews) | `#travel-trains` | no | high | epigraph | Transcript. |
| Never the Twain? | `#problematic` | yes | high | epigraph (Garrod) | "The nature of relations between the British and Indians changed over time". |
| Twain interviews | `#twain-interviews-a-world-apart` | no | high | epigraph | Transcript. |
| No More India to Go To | `#independence` | yes | high | epigraph (Edge) | Independence, then the cultural ties the objects illustrate. Long (3,000 characters): a good test for Show more. |
| Departure interviews | `#departure-interviews-partition` | no | high | epigraph | Transcript. |

Noticed in passing (not part of the pairing question): the Passage and Lure epigraphs repeat the same Innes-Wilson quotation, and the Empire interviews epigraph ends with the stray words "Running Your Little Empire".

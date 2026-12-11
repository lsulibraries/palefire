# Pairing audit: The Baton Rouge Bus Boycott (boycott)

Live page: https://lib.lsu.edu/v2/oralhistory/exhibitions/boycott, read 2026-12-11. Built by `scripts/palefire_exhibit_boycott.php` with `scripts/data/boycott.json`.

Four galleries, each a different problem:

- **Chronology, 1950–1955** is a list of 19 dated events, all sentences; only the drivers' strike has a picture. The people the events name hang as portraits in The People, and the free ride photos and Thompson's stations hang in Background. These are timeline events: keep each one, and link or borrow a portrait rather than merge.
- **Background** is the batch's clearest essay-and-tiles case. Two essays end by announcing their pictures ("The pictures that follow ..."): eleven free ride photos after "The Boycott Begins" and three gas stations after "Mass Meetings". The other three essays have no picture of their own, though one describes the strike whose headline hangs in Chronology.
- **The People** is already merged: eight narrators are a bio card, portrait and clip. Johnnie A. Jones has a portrait and bio but no clip here (his clips are in RPOE). Three later interviewees (Johnson, Robinson, Batiste) are a bio plus a written interview, no portrait, no clip.
- **Our Thanks** is credits, mostly already joined.

The same 1953 events appear again in RPOE's The 1953 Bus Boycott wall, with portraits and clips. That overlap is cross-exhibition and should not merge.

Shape key as in `batch-c-summary.md`.

| Gallery | Text entry | Paired entries | Shape | Confidence | Evidence |
|---|---|---|---|---|---|
| Chronology | `#black-owned-buses`, `#fares` | none | timeline, text-only | high | Sentences; no picture of the Blue Goose Bus or the Jelly Bean. |
| Chronology | `#city-council`, `#test`, `#called-off`, `#dismissed` | People `#jemison` (portrait + clip) | timeline | high | Each names Reverend Jemison: "Jemison went to the City Council"; "Jemison tests the law"; "Jemison calls off the boycott"; "Jemison does not appeal." |
| Chronology | `#ordinance-222`, `#ignored`, `#suspended` | none | timeline, text-only | high | Ordinance 222 events; no document picture. |
| Chronology | `#comply` | People `#reed` | timeline | high | "Willis Reed meets Jesse Webb, Sr." |
| Chronology | `#strike` | already one entry (headline + sentence); also described by Background `#drivers-strike` | 1+1 (already merged), shared | high | Headline: "Bus Drivers Strike Over Race Issue," June 15, 1953. |
| Chronology | `#organized`, `#announced` | Background `#boycott-begins` | timeline | medium | Both say what the essay says: the UDL and Raymond Scott at WLCS. No picture of Scott. |
| Chronology | `#free-rides` | Background free ride photos (`#free-ride-sign` ... `#free-ride-33`) | timeline | high | "The free ride system goes into effect." The photos are dated June 1953. |
| Chronology | `#gasoline` | Background `#station-15`, `#station-23`, `#station-24` | timeline | high | "money was collected to buy gasoline for the car pool" ↔ Thompson's stations. |
| Chronology | `#stadium`, `#ordinance-251` | Background `#compromise` | timeline | medium | The essay: "Rev. Jemison broke the news to a mass meeting held at Memorial Stadium"; it describes the two-seat compromise. |
| Chronology | `#howard` | none | timeline, text-only | high | Joe Howard; no picture. |
| Chronology | `#king` | People `#jones` | timeline | medium | Jones's bio: "He conferred with Martin Luther King, Jr., when Reverend King visited the city." |
| Background | `#reserved-seats` | People `#jemison` | text-only | low | Names Jemison and Ordinance 222; no picture of its own. |
| Background | `#drivers-strike` | Chronology `#strike` (headline) | 1+1 across galleries | high | "on June 15, 1953, they went on strike to protest against Ordinance 222." |
| Background | `#boycott-begins` | `#free-ride-sign`, `#free-ride-02`, `#free-ride-03`, `#free-ride-06`, `#free-ride-08`, `#free-ride-10`, `#free-ride-11`, `#free-ride-30`, `#free-ride-31`, `#free-ride-32`, `#free-ride-33` | other: 1 text + 11 pictures | high | "The pictures that follow, courtesy of Ernest Ritchie, show the free ride system in action." All eleven captions: "June 1953. Photo courtesy of Ernest Ritchie." |
| Background | `#mass-meetings` | `#station-15`, `#station-23`, `#station-24` | 1+2-4 | high | "The pictures that follow are of Horatio Thompson's gas stations." |
| Background | `#compromise` | none | text-only | high | No picture; names Memorial Stadium and the Montgomery boycott. |
| The People | `#jemison`, `#anderson`, `#spooner`, `#reed`, `#freeman`, `#laborde`, `#tansil`, `#greene` | already one entry each (bio + portrait + clip) | clip (already merged) | high | `#freeman` has a plain bio, not a bio card (Role missing). |
| The People | `#jones` | portrait + bio, no clip; his clips are in RPOE (`/rpoe#boycott-ends`, `/rpoe#king-learns-from-baton-rouge`) | clip, cross-exhibition | medium | RPOE clip lines: "Johnnie Jones, civil rights attorney." |
| The People | `#johnson`, `#robinson`, `#batiste` | none (bio + written interview) | text-only | high | Interviewed by McKinley students Jamahl Fields, Erin Porche and Rashada Jenkins, who are pictured in Thanks `#mckinley-project`. |
| Our Thanks | `#our-thanks` | gallery intro (see Gallery intros below); it also credits the Background free ride photos and stations | gallery intro | high | "Ernest Ritchie and Horatio Thompson for contributing photographs." |
| Our Thanks | `#the-class`, `#mckinley-project`, `#taylor-matthews` | already one entry each (snapshot + text) | 1+1 (already merged) | high | |
| Our Thanks | `#_002-edition` | none | text-only | high | Anchor lost its leading "2" (`#_002-edition`). |

Counts for boycott:

- 1 text + 1 picture: 5 (4 already merged, 1 across galleries: `#drivers-strike` with `#strike`)
- 1 text + 2-4 pictures: 1 (`#mass-meetings`)
- gallery intro: 1 (`#our-thanks`); possible, low: 1 (`#reserved-seats`, counted under text with no picture)
- other: 1 text + 11 pictures (1)
- text + clip/portrait: 8 already merged; 1 cross-exhibition (Jones)
- picture shared: 1 (the strike headline, by an event and an essay)
- text with no picture: 4 rows (`#reserved-seats`, `#compromise`, Johnson/Robinson/Batiste, `#_002-edition`)
- timeline event cases: 10 rows covering 18 Chronology events (the 19th, `#strike`, is the 1+1 above)
- book, picture with no text: 0

Anchors a merge would change: folding the Background pictures into their essays would remove `#free-ride-sign`, `#free-ride-02`, `#free-ride-03`, `#free-ride-06`, `#free-ride-08`, `#free-ride-10`, `#free-ride-11`, `#free-ride-30`, `#free-ride-31`, `#free-ride-32`, `#free-ride-33`, `#station-15`, `#station-23`, `#station-24`. Moving the strike headline into `#drivers-strike` would empty Chronology's only picture; better to show it in both.

## Gallery intros

A gallery intro is a first text entry that speaks about the gallery as a whole and belongs on the gallery's cover, beside its title and entry count, folded with "Read more" (the wall intro in `js/exhibition.js`, `initWalls()` and `foldIntro()`), rather than hanging as plate 01. Read live, 2026-12-11.

| Gallery | First text entry | Gallery intro? | Confidence | Evidence | Gallery's own intro / lead caption now |
|---|---|---|---|---|---|
| Chronology | `#black-owned-buses` (dated 1950) | no | high | A dated event, the first on the list. | No wall intro. Lead caption: the strike headline, June 15, 1953 (the same picture as `#strike`). The wall would gain from an intro, but none exists to move. |
| Background | `#reserved-seats` (text only) | possible, but better kept as the essay's first part | low | It opens Mary Price's essay ("In early 1953, the Baton Rouge city-parish council voted to raise fares"), but it tells the first events rather than introducing the wall; the next four essays continue it. | Own intro already, a byline only: "By Mary Price, Ph.D., with photographs of the free ride system courtesy of Ernest Ritchie and of Horatio Thompson's gas stations." If `#reserved-seats` moved up, it would sit under that byline without duplicating it. |
| The People | `#jemison` (bio card with portrait and clip) | no | high | A narrator entry. | Own intro already: "Recollections of the boycott from some of the people who made it work ..." |
| Our Thanks | `#our-thanks` (plate 01, text only) | yes | high | Same title as the gallery, general, and it introduces what follows: "Ritchie and Horatio Thompson for contributing photographs ... The students at McKinley High School, LaVada U. Taylor, and Fred Matthews ... EDCI 5880 classmates," who are the next three entries. | No wall intro. Lead caption: McKinley High School ("Its students researched and recorded much of this exhibition ..."), which overlaps a little with `#mckinley-project`, not with `#our-thanks`. |

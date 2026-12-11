# Pairing audit, batch C: oral history exhibitions

Six exhibitions under https://lib.lsu.edu/v2/oralhistory/exhibitions/: `rpoe`, `mossvilleexhibit`, `gu272`, `lady`, `boycott`, `woven`. All six live pages were read on 2026-12-11, so the findings reflect editor changes too. The one exception is RPOE's The Nation, a timeline context lane that does not hang on the page; its rows come from `scripts/data/integrating-lsu.json`.

The short version: oral history exhibitions were mostly built with each clip already inside its entry, next to its picture, so the essay-and-tiles split from the special collections exhibitions is rare here. It shows up in two places: the History wall of A Lady in the South and the Background wall of the Bus Boycott. Elsewhere the problems are different: dated events that name a person whose portrait hangs on another event, the same narrator repeated across theme galleries, and clips with no link to the full interview.

## Shape key

| Shape | Meaning |
|---|---|
| 1+1 | 1 text + 1 picture |
| 1+2-4 | 1 text + 2-4 separate pictures |
| book | 1 text + multi-page book |
| clip | text + clip/portrait (narrator, bio, clip) |
| shared | picture shared by two or more texts or clips |
| pic-only | picture with no text |
| text-only | text with no picture |
| timeline | dated event that names a picture hung on another event |
| gallery intro | first text entry that speaks about the gallery as a whole; belongs on the gallery's cover with "Read more", not as plate 01 |
| other | described in the row |

## Counts by shape

Counts are rows in the per-exhibition tables. "Already one entry" means the live page already shows the text, picture and clip together, so nothing needs to change.

| Shape | rpoe | mossvilleexhibit | gu272 | lady | boycott | woven | Total | To act on |
|---|---|---|---|---|---|---|---|---|
| 1+1 | 4 | 0 | 0 | 1 | 5 | 1 | 11 | 2 (boycott `#drivers-strike` with `#strike`; woven handicraft essay with the New York display) |
| 1+2-4 | 1 | 0 | 0 | 4 | 1 | 0 | 6 | 5 (4 Lady History essays; boycott `#mass-meetings`) |
| book | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| clip | 10 | 69 entries + 49 interview cards | 21 | 15 entries + 2 bios kept apart | 8 + 1 | 2 | — | rpoe 6 events with a clip and no portrait (3 portraits are in the Boycott exhibition); lady 2 bios; boycott 1 (Jones's clips are in RPOE); gu272 1 entry with no bio; Mossville 69 clips to link to 49 interview cards |
| shared | 2 | 2 rows (18 narrators) | 1 row (8 narrators) | 2 | 1 | 0 | 8 rows | all are links or a narrator card, not merges |
| pic-only | 0 | 0 | 0 | 6 | 0 | 0 | 6 | 6 (Lady scrapbook 3; the 3 FSA canning photos once Lady's first History essay goes to the cover) |
| text-only | 7 | 1 | 1 | 0 | 4 | 1 | 14 | none: nothing to pair them with |
| timeline | 10 | 0 | 0 | 0 | 10 | 0 | 20 | links or a borrowed portrait only |
| gallery intro | 1 | 0 | 0 | 1 (+2 bios) | 1 (+1 low) | 0 (1 low, kept as 1+1) | 3 | 3 high or medium; 2 narrator bios that could serve as intros; 2 low candidates left in place |
| other | 11 | 0 | 2 | 2 | 1 | 1 | 17 | see below |

The "other" rows: RPOE's 10 chapter labels and one misplaced picture (the Esso station); gu272's newspaper clipping beside Tony Clayton's clip, and Dr. Ibrahima Seck's photo on Leroy Baker's clip; Lady's essay with five trailing pictures in two sets, and the essay quoting four clips; Boycott's eleven free ride photos after one essay; Woven's source note for both clips.

## Gallery intros

Checked for every gallery on the live pages, 2026-12-11: is the first text entry an intro to the whole gallery, and does the gallery already have its own intro (the wall intro beside the title, folded with "Read more" by `initWalls()` and `foldIntro()` in `js/exhibition.js`) or a lead caption, so that the two would not repeat each other? Full tables are at the end of each exhibition file.

| Exhibition | Gallery | First text entry | Gallery intro? | Confidence | Own intro now |
|---|---|---|---|---|---|
| rpoe | Integrating LSU | The lawsuits, 1946–1953 | yes (the paragraph; keep its heading as the first chapter label) | medium | none; lead caption only |
| lady | History | `#vocational-education-and-the-home` | yes | high | none; lead caption only |
| lady | Dorothy Colvin Howell, A.B. Clark | no text entries; their bios sit in About (`#dorothy-colvin-howell`, `#ab-clark`) | the bios would be these galleries' intros | medium | none; lead captions only |
| boycott | Our Thanks | `#our-thanks` | yes | high | none; lead caption on McKinley High School |
| boycott | Background | `#reserved-seats` | possible, but it is the essay's first part | low | a byline only ("By Mary Price, Ph.D. ...") |
| woven | In Their Words | `#the-acadian-handicraft-project` (plate 02) | no: the exhibition cover already says it, and it pairs with the New York photo | low | none; lead caption only |

Not intros: RPOE's other chapter labels (empty headings) and the Nation's first event; Boycott Chronology (a dated event) and The People (a narrator, and the wall has its own intro); every themed gallery in Mossville and gu272 (no text entries at all, and no wall intros). Galleries that already have their own intro text: Lady From the Scrapbook, Boycott Background (byline) and The People, RPOE Timeline, and every About gallery.

One more thing to watch: Lady's exhibition cover reuses sentences from `#home-economics-at-lsu` and `#huey-long-builds-a-campus`, so those two should stay essays, not become intros.

## The hardest cases

1. **Boycott, `#boycott-begins` + 11 free ride photos.** The essay says "The pictures that follow ... show the free ride system in action," and eleven tiles follow, all Ernest Ritchie's, all June 1953. That is too many for a strip of 2-4. It needs an essay with a photo sequence (a contact sheet or a scroll of frames in the side panel). The same photos also illustrate Chronology's `#free-rides` event, in another gallery.
2. **Lady, `#schools-in-the-depression` and its five pictures.** Two FSA farm photos (hoeing, a family meal) and three ironing photos follow this essay. The farm pair reads as the end of the previous essay's canning set; the ironing three fit "home maintenance." Where one essay's pictures end and the next begin is a judgment call. One of the ironing photos (`#at-the-rolling-ironer`) is the machine Howell talks about in her own gallery's `#the-rolling-ironer` clip.
3. **Lady, `#in-their-words`.** One essay quotes four clips from two galleries (orange crates, couples in the Morris House, "part of LSU's history," "a wonderful way to teach"). It can't merge with any one of them. It needs a layout where each quotation plays or links to its clip.
4. **RPOE and Boycott timeline events.** Rev. Jemison's portrait (RPOE `#jemison-files-complaint`, Boycott `#jemison`) is the picture for five or six dated events that name him; Willis Reed's for two. Merging would take events off RPOE's timeline band, which links to each anchor. Instead, the event view needs to borrow a portrait from another entry. In the same wall, the Esso station photo hangs on "Strike Ends, Boycott Begins" but belongs with the gasoline money in "Mass Meetings".
5. **Narrators with several clips (gu272, Mossville, Lady).** gu272 repeats the same whole biography up to three times; Mossville shows the same portrait up to four times; Lady keeps each narrator's bio and portrait in About, away from that narrator's own gallery. A narrator card (portrait and bio once, then that person's clips) fits all three. The galleries are themes, though, so the clips should stay where they are, and the card should be shared or linked.

## New lightbox layouts these cases need

- Essay with a strip of 2-4 photos: Lady History ×5, Boycott `#mass-meetings` (Thompson's three stations), Woven (1 photo).
- Essay with a long photo sequence (5 or more): Boycott `#boycott-begins` (11).
- Narrator card: bio and portrait once, clips listed, a link to the full interview where there is one (Mossville's 49 cards). Covers Lady's two About bios, gu272's eight repeated bios and Mossville's 18 repeat narrators.
- Essay with linked quotations: Lady `#in-their-words`.
- Timeline event with a borrowed portrait or picture from another entry: RPOE and Boycott Chronology.

## What should NOT merge, and why

- **RPOE chapter labels** ("Segregation reaffirmed, 1958" and ten more): they are headings that divide the wall, not essays. Ten have no body at all.
- **Dated events into each other or into a portrait entry** (RPOE, Boycott Chronology): each has its own date and anchor, and RPOE's timeline band links to them. Merging two events drops one from the timeline.
- **Clips across theme galleries** (Mossville, gu272): a narrator's clips sit in different themes on purpose. Link them through a narrator card; don't gather them in one entry.
- **Across exhibitions**: RPOE's bus boycott wall and the Boycott exhibition tell the same 1953 events; Maxine Crump is in RPOE and gu272; Johnnie Jones's portrait is in Boycott while his clips are in RPOE. Cross-links only.
- **Boycott `#strike` headline into `#drivers-strike`**: it is Chronology's only picture. Show it in both places rather than move it.
- **Notes and credits**: Woven `#about-the-interviews`, Boycott `#our-thanks` and `#_002-edition`, the About galleries. They cite or credit; they are not captions.
- **Lady `#home-economics-club-1933`**: nothing in `#federal-and-state-money` ties to it; leave it as its own tile, or move it next to `#huey-long-builds-a-campus` (1933), if anywhere.

## Smaller things found on the way (not pairing)

- gu272 `#we-need-to-open-up-critical-research` shows Dr. Ibrahima Seck beside Leroy Baker's bio and clip; readers may take Seck for Baker.
- gu272 `#im-more-american-than-you`: the photo is from a 2018 interview, the clip from 2017.
- Mossville `#her-mother-kept-the-morning-star-cemetery-in-good-condition` shows a grave at Mt. Zion, not Morning Star Cemetery; `#industrial-potential-of-mossville-land` has no subject in its caption; "proxminity" is misspelled in a title and its anchor.
- Anchors that lost a leading digit: RPOE `#_5-core-arrests`, Boycott `#_002-edition`. Lady `#“all-feminine-reign-ends-at-morris-house”` has curly quotes in its id.

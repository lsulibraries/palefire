# Pairing audit, batch D: oral history exhibitions

Seven exhibitions, read from the live pages on 2026-12-11: [football](football.md) (Saturday Night in Tiger Stadium), [storm](storm.md) (Tempests), [jf](jf.md) (Jazz Fest), [klsu](klsu.md) (History of KLSU), [dntume](dntume.md) (Do Not Tear Up My Earth), [graphicdesign](graphicdesign.md) (History of Graphic Design in South Louisiana) and [lsuag](lsuag.md) (Cooperative Extension at LSU). Nothing came from build data alone.

## The short answer

The oral history exhibitions mostly do not have the essay-apart-from-its-pictures problem. Their unit is the clip, and the builds put each clip and its picture in one entry from the start. KLSU's timeline does the same with each date's text and its clippings. Of about 300 entries and essays, only about a dozen pairings cross entry lines, and most are low or medium confidence. The real work here is layouts for what is already together: a clip with two or three pictures, a clip with a book, and a clip with no picture. Most cross-entry cases are better served by a link than a merge.

## Counts by shape

"Clip" counts as the entry's text. "In place" means the pair already shares one entry; "separate" means a candidate pairing across entries (a merge, a shared picture or a link).

| Shape | In place | Separate candidates |
|---|---|---|
| Text + clip/portrait (speaker's portrait) | 72 (football 32, storm 18, jf 7, dntume 9, graphicdesign 2, lsuag 4) | 3: jf Davis field notes (high); football Richardsons biography (low); graphicdesign About and Don Smith (low) |
| 1 text + 1 picture: clip with a topical picture | 67 (football 24, storm 22, graphicdesign 6, lsuag 6, KLSU text + clip + clipping 9) | 0 |
| 1 text + 1 picture: written text (timeline date, biography, caption-biography) | 88 (KLSU 50, football narrators 24, lsuag narrators 8, lsuag caption-biographies 5, dntume About 1) | 0 |
| 1 text + 2-4 separate pictures | 18 (KLSU 14, dntume 2, graphicdesign Byron Levy 1, storm Cusher 1) | 5: lsuag Badon + hog cholera (high); football Hamilton Johnston + stadium enclosure (medium); football Mike clip + 4-5 Lagniappe pictures (medium); football fight song + band pictures (low); lsuag Howell + Mobley/Mims (low) |
| 1 text + multi-page book | 2, both stored as separate figures: graphicdesign Gus Levy (6 pages), KLSU Free KLSU zine (2 pages) | 0 |
| Picture shared by two texts | KLSU: 10 clippings cited by 2 to 6 dates each; football: portraits repeated on up to 5 clip tiles | 4: lsuag Train of Champions (high), lsuag Home Demonstration Class (high), graphicdesign About lead = Gus Levy page 1 (high), football Ray Roy plate + Alvin Roy advertisement (medium) |
| Picture with no text | 30 (football Lagniappe 14, jf Memory Maps 3, lsuag Pictures 13) | 0 beyond those above |
| Text with no picture | 16 (football narrator plates 9, KLSU clip-only plates 4, jf essays 2, storm Normand 1) | 0 |
| Gallery intro | 2 galleries already have their own opening text on the wall: football Lagniappe, graphicdesign The Interviews | 0: no gallery's first entry is a general text-only introduction |
| Other | 2 empty captions (storm Turcan, dntume `picture16.jpg`); 2 weak picture matches (football placekick, Mike II crowd) | 4: football Schexnaildre caption conflict (medium); football `moorecoates.jpg` may show Jesse Coates (low); KLSU Fall 1994 + December 1994 zine (medium); KLSU Fall 1938 + October 1938 clipping (low) |

Per exhibition: football 64 clips + 14 pictures + 33 narrators; storm 41 clips; jf 7 clips + 3 pictures + 3 essays; KLSU 78 dates; dntume 9 clips + About; graphicdesign 10 clips + About; lsuag 12 clips + 8 narrators + 18 pictures.

## Gallery intro

Of the 26 walled galleries in this batch, none opens with a text-only entry, so none has an introduction hanging as plate 01 that should move to the cover. Every wall opens on a clip, a dated KLSU entry, a narrator or a picture that is about one thing. Two galleries already have their own opening text in the wall's folded intro: football Lagniappe ("A little something extra...") and graphicdesign The Interviews ("Ten voices from south Louisiana's commercial art world..."). The other 24 have no opening text at all, only a lead caption. That is an editorial gap, not a merge: any intro for them would be new writing, so nothing could duplicate. The seven text-only galleries (six About galleries and jf In the Field) are not walls; jf In the Field's first essay is about one narrator, so it is not an intro either. Details are in each exhibition's "Gallery intro" section.

## Odd cases that need a new lightbox layout

1. **Clip + book** (graphicdesign `#gus-levy`). Six monograph pages hang as six figures inside one clip entry. They should become one book, paged beside the summary and clip. The first page is also the About lead, so keep one media item.
2. **Clip + portrait + one or two documents** (storm `#human-kindness-kept-him-from-giving-up`, dntume `#david-and-the-goliaths` and `#i-wasn-t-backing-off`, lsuag `#extension-work-in-the-1920s` once the hog cholera photo joins it). The portrait should lead, with a small strip for the rest.
3. **Timeline date + 2-3 clippings** (14 KLSU entries, such as `#november-27-1924` with three). Short text and several documents, each wanting a full read. A strip of clippings with the date's text above.
4. **Clip with no picture** (KLSU `#fall-1938`, `#fall-1994`, `#_997`, `#february-8-2008`; storm `#bonding-with-fellow-new-orleans-residents`). A plate that plays, with the transcript as the main panel. KLSU `#fall-1994` and `#february-8-2008` hold two clips each.
5. **Essay attached to a clip** (jf field notes on Jo "Cool" Davis). Both the essay and the transcript are long. A tab or "Field notes" link in the clip's object view, not a merge.
6. **One clipping cited by many dates** (KLSU, "First Campus Radio Station Forgotten in Current Growth" behind six dates). An "also cited at" line in the object view.

## What should NOT merge, and why

- **Narrator galleries into clips** (football The Narrators, lsuag Narrators). One narrator, several clips across galleries (John Ferguson has 5, Denver Loupe 3). The Biography button already joins them.
- **KLSU dates into each other.** The wall is a timeline, one date to an entry. `#fall-1994` and `#december-1994` belong together in meaning, but a "see also" keeps both dates readable. Shared clippings stay repeated.
- **Football Lagniappe into the clips.** The gallery is a curated set ("chosen from the hundred the touchscreen offered as lagniappe"). The Mike and stadium pictures can show as related pictures in the clips' object view and still hang in Lagniappe.
- **jf In the Field essays.** The Breashears questions and the *Number Our Days* review concern no picture or clip on the page. Even the Davis field notes are better linked than merged.
- **About texts** (graphicdesign, dntume, football). Project background that mentions a narrator or a book cover in passing.

## The hardest cases

1. **Football Mike clip and the Lagniappe pictures.** The clip (`#where-mike-came-from-and-a-prank-by-tulane`) is about the first live tiger, the students' dimes and a theft "in his cage". Four or five Lagniappe tiles show Mike and his cages, but the gallery was chosen as a set. Moving them thins a designed gallery; leaving them means the clip never shows Mike. This needs a "related pictures" mechanism, not a merge.
2. **Football portrait and caption conflicts.** `merleschexnaildre02.jpg` is Merle Schexnaildre's narrator portrait and also "The Chinese Bandits. Sugar Bowl program, 1959" in `#the-origin-of-the-chinese-bandits`; `moorecoates.jpg` is captioned only "Coach Bernie Moore, left", and the filename hints that the other man is narrator Jesse Coates, whose entry has only a building. Both need someone to look at the pictures before any layout uses them.
3. **KLSU shared clippings.** The problem runs the other way here: one clipping, many dates. Merging would wreck the timeline, and repeating the clipping six times hides that it is one source.
4. **jf Davis field notes.** A clear, high-confidence pairing, but between a reading gallery and a clip wall, and two long texts. It tests whether the object view can hold a clip, a transcript and an essay at once.
5. **lsuag duplicates.** `#home-demonstration-class` is the same file as a clip's picture and the gallery lead; `#train-of-champions` is the same photograph under a second file. Whether Pictures keeps them is an editorial choice. A merge script should not decide it.

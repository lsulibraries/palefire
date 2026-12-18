# Manuscript transcriptions

A manuscript in an exhibition can be read as type in the object view. The
Transcription button fades the scan into a typeset sheet with the same line
breaks. The chosen line's handwriting opens right under it in the sheet,
leveled and enlarged, on a band of paper; the rest of the sheet is dark, its
lines dimmed. A small map of the page lights
the lines in view and marks the chosen one; a click or a drag on it goes there.

## How it fits together

| Part | Where |
| --- | --- |
| Line maps, one per scan | `transcripts/manuscripts/<scan file name>.json` |
| Which scans have one | `_palefire_manuscript_lines()` in `palefire.theme`, by file name (a `_0` Drupal adds on upload is ignored) |
| On the page | `data-pf-lines` on the figure's link; a scroll as the wall tile's format mark |
| Sheet, handwriting, map and fold | `js/manuscript.js`, `scss/manuscript.scss`, library `palefire/manuscript`, loaded only with a figure that has a map |
| Called from | `js/exhibition.js`: `manuscript()` for each picture put on the stage |

A scan without a map keeps its transcription open in the text beside it, as
before. The full transcription in the entry's text block is what search
engines and people without JavaScript get, so it is always needed.

## A line map

```json
{
  "width": 2436,
  "height": 3840,
  "lines": [
    { "y": 526, "a": -0.97, "t": "¶Before I proceed ~of~ at which {I}" }
  ]
}
```

- `width`, `height`: the scan's size in pixels.
- `y`: the line's baseline at the middle of the scan, in pixels.
- `a`: its slope in degrees; negative when it rises to the right.
- `t`: its words. `¶` starts a paragraph, `~words~` were crossed out,
  `{words}` were added between the lines, `[?]` marks an uncertain reading.
  `[not transcribed]` stands for a written line the published text leaves out.
  A line ending in `-` runs on into the next word part.

The words must match the entry's transcription. When one is corrected,
correct the other: the entry's text in Drupal, and the map here. Then run
`drush cr`.

## Audubon: for a curator to check

The maps follow the published words. These were noticed while matching them
to the scans (2026-12-16).

**Order.** The maps follow the page where the published text has crossed-out
words in another place:

- The Bear, page 2, line 12: "in [illegible]" opens the line, before "the
  Wild Boar". The published text has it after "scrapes the earth".
- The Hurricane, page 2, line 12: "followed the current where whirled" ends
  the line, after "moving". The published text has it before "continually".
- The Hurricane, page 2, line 39: "were strewed with" opens the line. The
  published text has it after "no one".

**Readings.** Not changed anywhere; the hand may read otherwise:

- The Bear, page 2, line 23: published "dressing you may well suppose";
  perhaps "dressing you may rest assured".
- The Bear, page 2, line 46: published "at the upper side"; perhaps "at the
  usual Gap".
- The Hurricane, page 2, line 29: published "way ~~afterwards~~ through";
  perhaps "way that afternoon through", not crossed out.
- Children's Warbler, last line: published "Nauseous"; perhaps "Neausesome"
  or a similar spelling.

## Natchez

Nine of its eighteen transcribed letters have maps (2026-12-16): both Farrar
letters, the five Hunt letters, John T. McMurran (1858) and Mary Anderson
(1844). The reply on the second page of Farrar's December 1864 letter is
written sideways, which a map can't hold, so that page stays a scan.

**Excerpts, so no maps.** These nine leave out passages or whole pages of
what was scanned, and need a full transcription first: Mary Louise McMurran
(August 1856, November 1856, February 1857), Tonie Quitman Lovell (1866),
Mary Glover (1848, 1850), Rebecca Minor (1856, 1857) and Wilson Rumble
(1888). In two of them the published text also has passages that are on none
of the scanned pages seen: Mary Glover 1848 (the Whig and Democrat passage,
the dress with a yoke) and Rebecca Minor 1856 (Miss Mary Linton). The February
1857 letter is published twice over in its own text block.

**For a curator to check.** The published text modernizes spelling. These are
more than spelling, and nothing was changed:

- Loring, 1817: "timewill" is a typing slip for "time will" (the map has the
  space; the page doesn't).
- Brady, 1823: published "the cash", perhaps "the cost"; "havoc of rot",
  where the hand goes on "& Hurricanes"; "the word of the speculators",
  perhaps "the nerve"; "territory", perhaps "varieties"; "Honduras of
  standards", where "of standards" isn't in the hand. The prices before "the
  falling off" and the closing, signed Wilkins & Linton, are left out.
- Shenak, 1822: published "attempting to get my cotton", the hand "a trying";
  "Let me know from you", perhaps "let me hear from you".
- McMurran, 1858: published "Jimmy", perhaps "Jinny"; two lines about the
  spring shoes are left out.

**Corrected (2026-12-17)** by `scripts/palefire_exhibit_natchez_fixes.php`, in
the page, its data and the map:

- Farrar, January 1864: "conscript the hands", was "corrupt"; signed W. Q.
  Gresham, the general commanding at Natchez, was "Surham". The G is the one
  in "Genl" under it. The title and summary now say what the order does: it
  returns hands conscripted from Mosville Plantation. The entry's anchor is
  still `farrar-surham-1864`, so links keep working.
- Lovell, 1866: "Storrow", her husband William Storrow Lovell, was "Linton".
- Anderson, 1844: one line, about Mr. Anderson not going to Attakapas, is left
  out.

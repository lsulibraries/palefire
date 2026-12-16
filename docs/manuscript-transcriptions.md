# Manuscript transcriptions

A manuscript in an exhibition can be read as type in the object view. The
Transcription button fades the scan into a typeset sheet with the same line
breaks, and a strip under it shows the chosen line's handwriting, leveled and
enlarged. A small map of the page lights the lines in view and marks the chosen
one; a click or a drag on it goes there.

## How it fits together

| Part | Where |
| --- | --- |
| Line maps, one per scan | `transcripts/manuscripts/<scan file name>.json` |
| Which scans have one | `_palefire_manuscript_lines()` in `palefire.theme`, by file name (`manuscript-*`; a `_0` Drupal adds on upload is ignored) |
| On the page | `data-pf-lines` on the figure's link; a scroll as the wall tile's format mark |
| Sheet, strip, map and fold | `js/manuscript.js`, `scss/manuscript.scss`, library `palefire/manuscript`, loaded only with a figure that has a map |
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

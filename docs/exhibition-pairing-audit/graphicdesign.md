# History of Graphic Design in South Louisiana: pairing audit

Page: https://lib.lsu.edu/v2/oralhistory/exhibitions/graphicdesign (read from the live page, 2026-12-11). Built by `scripts/palefire_exhibit_graphic_design.php`; reworked by `scripts/palefire_exhibit_graphic_design_layout.php`, which gave each clip a headline and an opening summary text, and opens each speaker's biography with the clip.

The Interviews is ten entries. Each already holds a short summary, the clip and its picture. Most pictures are work samples rather than portraits. Nothing needs merging. The one structural problem is Gus Levy's entry: six pages of a 1968 monograph are stored as six separate figures with the same caption, where a book block would serve.

"(in place)" means the pairing already lives in one entry and needs no merge.

Anchors: entries kept their narrator-name anchors (`#mary-borne`, `#gus-levy`...) when their titles became headlines. No merge is proposed.

| Gallery | Text entry | Paired entries | Shape | Confidence | Evidence |
|---|---|---|---|---|---|
| The Interviews | `#mary-borne`, `#tom-varisco`, `#kenny-harrison`, `#michael-deas`, `#kathy-cain-and-paulette-hurdlik` | same entry | 1 text + 1 picture (in place), 5 entries | high | Summary and clip with a work sample: Borne's engraved letterhead, Varisco's *Spoiled*, a 1995 ADDA invitation, Deas's James Dean stamp, the 1989 ADDA roster naming Design Partners. |
| The Interviews | `#peter-a-mayer` | same entry | 1 text + 1 picture (in place) | high | Two clips and the framed article announcing Peter A. Mayer Advertising. |
| The Interviews | `#don-smith` | same entry | Text + clip/portrait (in place) | high | "Don Smith in his studio, ca. 1961". |
| The Interviews | `#justin-shiels` | same entry | Text + clip/portrait (in place) | medium | Two clips; the picture is captioned "Justin Shiels, from his website", so probably, but not certainly, a portrait. |
| The Interviews | `#byron-levy` | same entry | 1 text + 2-4 separate pictures (in place) | high | Two photographs of Levy's art, taken the day of his interview, sharing one caption. |
| The Interviews | `#gus-levy` | same entry | 1 text + multi-page book (in place, as six figures) | high | Six figures, each captioned "From a 1968 monograph on Gus Levy, one of Upton's Series of New Orleans Places and Things", between and after the clip. One object; should become one book block beside the clip. |
| About the Project | about text | lead (`upton-guslevy-01.jpg`) and `#gus-levy` | Picture shared by two texts | high | The About lead is the cover of the Upton series, the same file as Gus Levy's first monograph page. |
| About the Project | about text | `#don-smith` | Text + clip/portrait | low | "Don Smith, an early ADDA president, had kept an original audio/visual presentation" from 1961. The essay is the project's background; it should not move. |

## Gallery intro

Checked on the live page, 2026-12-11: whether each gallery's first text entry is really an introduction to the gallery as a whole (general, names no single picture or person, introduces what follows) that belongs on the gallery's cover beside its title and entry count, and whether the gallery already has its own opening text (the wall's folded intro with "Read more", built from the gallery's own text blocks in `js/exhibition.js`) or a lead caption.

| Gallery | First entry | Own intro / lead caption | Gallery intro? | Confidence | Evidence |
|---|---|---|---|---|---|
| The Interviews | `#mary-borne` (summary + clip + picture) | yes: "Ten voices from south Louisiana's commercial art world..." (set by `palefire_exhibit_graphic_design_layout.php`) / no lead | No (intro already in place) | high | The gallery's own text is already its wall intro; the first entry is one narrator. |
| About the Project | not a wall: text only | lead is the Upton cover | No | high | |

## Notes for later phases

- The layout this exhibition asks for is clip + book (Gus Levy): the summary and clip on one side, the monograph to page through on the other.
- If Gus Levy's pages become a book, its first page and the About lead should stay one media item.

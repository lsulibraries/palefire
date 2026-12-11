# Exhibition access links: conventions

Every item shown in a `/v2` digital exhibition says where it can be seen or
asked for, in the picture viewer only. This file is the rulebook for the
audit (one table per exhibition in this folder) and for
`scripts/palefire_exhibit_access_links.php`, which applies it.

## Where the links show

A figure caption is written as: the description, a line break, then the
credit line (the source as written, then the links):

```
<p><strong>Sugar mill, West Indies, 17th century.</strong><br>
Reproduced from Charles de Rochefort, <em>Histoire naturelle…</em>.
Rotterdam, A. Leers, 1665. [Rare F2001 R62 c.2]
<a href="…">Catalog record</a></p>
```

- On the page, the links that end the credit line are hidden while
  JavaScript runs (`_palefire_caption_viewer_links()` in `palefire.theme`,
  `:root.js .pf-viewer-only` in `_exhibition.scss`). The stored caption is
  not changed, so editors see the links where they typed them.
- In the viewer, `fillLabel()` (`js/exhibition.js`) turns the credit line
  into rows: **Source**, **Call no.** (a call number in square brackets at
  the end of the source) and **View** (the links).
- Only figures that open the viewer: a picture and no Link of their own.
  Book covers with a Link (`field_figure_link`) already go to their record
  and are left alone.
- Links inside a sentence of the description or the credit stay where
  they are, on the page. Only the run of links at the very end moves.

## Which link, in order

1. **Louisiana Digital Library**: the item’s own record
   (`https://louisianadigitallibrary.org/islandora/object/<pid>`), for a
   page of a compound object the page’s record. A search link
   (`/islandora/search/…`) only when there is no single record, and the
   table marks it **search**.
2. **Catalog record**: the LSU catalog record, linked through Combined
   Search, never a vendor address (the catalog is moving to Alma):
   `/v2/search?q=<title or call number>&source%5B0%5D=catalog&record=<id>`.
   The id is the catalog title's number (the `SD_LSU:` number in its record
   address, `data-pf-index-holdings` on its row); with it Combined Search
   marks that row as the Linked item, scrolls to it and opens its location
   (`js/index-search.js`). The search must still bring it up on the first
   page. `_catalog-records.json` holds the id found for each search, checked
   against the call number the research recorded.
   Use it for a book, printed item or a collection without a digitized
   copy.
3. **Finding aid**: the collection’s finding aid, for a manuscript item
   with no digitized copy.
4. **Another institution**: the record at the institution that holds it
   (a partner, NOAA, the Library of Congress), when it isn’t LSU’s.
5. **None**: nothing found. Leave the credit as it is and say so in the
   table, so it can be asked about. Never link a guess.

Up to two links, in that order (for example, Louisiana Digital Library,
Catalog record).

## Link wording

Short, the same on every page, no “click here”, no vendor names:

| Kind | Text |
|---|---|
| LDL record | Louisiana Digital Library |
| LDL search | Louisiana Digital Library (search) |
| Catalog | Catalog record |
| Finding aid | Finding aid |
| Other institution | the institution’s short name, e.g. “Library of Congress” |

Separated by a comma, no full stop after the last.

## Call numbers

A call number at the end of the source goes in square brackets, so the
viewer shows it as its own row: `Louisiana Collection TP379 U5 D87` →
`Louisiana Collection [TP379 U5 D87]`. Mss. numbers too: `[Mss. 4700]`.

## Interviews (oral history)

Clips carry the interview number in their credit (`(4700.2499)`). Each
clip links to its whole interview at the end of its credit line, on the
page (decided 2026-12-09):

> Clovis Rigaud, interviewed by Earl Robicheaux, 2009 (4700.2499) ·
> Louisiana Digital Library

The links live in their own field, “Where to hear the whole interview”
(`field_audio_links`, up to three, added by
`scripts/palefire_exhibit_audio_links_field.php`), not in the credit
text, which scripts read for the speaker’s name. Same order and wording as
figures: the interview’s LDL record first, then its catalog record or the
project’s finding aid.

## Matching rules (research)

- A record matches when its title, date and creator or collection agree
  with the caption. Note which ones agreed in **Evidence**.
- **Confidence**: high (the record’s own image is the same picture),
  medium (same item by title, date and collection, no image to compare),
  low (likely; needs a person). Only high and medium are applied.
- The LDL’s firewall blocks bursts. One request at a time, at least 3
  seconds apart; stop at the first 403 or 429 and wait.

## Each exhibition’s table

`docs/exhibition-links/<slug>.md`, made by `build/exhibit-links-audit.js`
and filled in by hand:

| # | Gallery | Item | Now | Proposed | Kind | Confidence | Evidence |

and `scripts/data/exhibit-access-links/<slug>.json`, what the apply
script reads:

```json
{
  "path": "/v2/special/exhibitions/sugar",
  "figures": [
    {
      "item": "Sugar mill, West Indies, 17th century.",
      "credit": "Reproduced from Charles de Rochefort, <em>Histoire naturelle et morale des îles Antilles de l’Amérique</em>. Rotterdam, A. Leers, 1665. [Rare F2001 R62 c.2]",
      "links": [
        { "kind": "catalog", "text": "Catalog record", "url": "/v2/search?q=F2001%20R62" }
      ]
    }
  ]
}
```

- `item`: the caption’s description as it reads now (the text before the
  line break), which finds the figure. A figure it can’t find, or finds
  twice, is listed and skipped.
- `image`: the picture’s file name as the audit recorded it
  (`sug1a.jpg.webp`). Needed when the description repeats on the page
  (“Cover.”, “Title page.”): the figure is the one with that description
  and that picture. Harmless to give always.
- A caption with no credit line at all gets one: give `credit` (for a
  book: author, title, place and date, then `[call no.]`), and the
  description stays as it is.
  Without `credit`, a short label (“Drawing”, “Proof”) gets its links
  on a line of their own, which the viewer shows as its View row.
- `credit`: the credit line as it should read, without its links; leave
  it out to keep the credit as it is.
- `lead`: the description as it should read (HTML), only for a caption
  whose credit was run into its description (“Grand Isle, 1853. NOAA.”).
  Needs `credit`; the caption becomes `<p>lead<br>credit links</p>`.
- `links`: what ends the credit line. They replace any links already at
  its end.
- A figure with nothing found isn’t in the file.

Image groups go in `"groups"` beside `"figures"` (decided 2026-12-09). A
picture in a group with no caption of its own shows the group’s caption
in the viewer, and the group caption’s ending links are hidden on the page
like a figure’s, so a group of pages (a letter, a manuscript, a book’s
plates) gets its links once, on the group:

```json
"groups": [
  {
    "group": "David Hunt Letters, 1804, 1810–1811…",
    "image": "hunt-1.jpg.webp",
    "credit": "David Hunt Letters, Louisiana and Lower Mississippi Valley Collections [Mss. 4788]",
    "links": [{ "kind": "findingaid", "text": "Finding aid", "url": "…" }]
  }
]
```

- `group`: the group caption’s description as it reads now (`""` for a
  group with no caption). `image`: any one picture in the group, as the
  audit recorded it; needed when `group` repeats or is empty.
- `credit`, `lead`, `links`: as for a figure. A group with no caption at
  all needs `lead` + `credit`.
- A picture in a group that has a caption of its own stays a figure entry.
- Only a group with at least one picture without a caption of its own
  (`uncaptioned` in the audit) gets a group entry. Where every picture has
  its own caption, the viewer never shows the group caption, so its links
  would stay on the page: give each picture a figure entry with the links
  instead.
- `kind` is one of `ldl`, `ldlsearch`, `catalog`, `findingaid`, `other`.

Clips go in `"clips"` beside `"figures"`:

```json
"clips": [
  {
    "credit": "Clovis Rigaud, interviewed by Earl Robicheaux, 2009 (4700.2499)",
    "links": [
      { "kind": "ldl", "text": "Louisiana Digital Library", "url": "https://louisianadigitallibrary.org/islandora/object/…" }
    ]
  }
]
```

- `credit`: the clip’s credit exactly as it reads now, which finds it.
  Every clip with that credit (the same interview) gets the links, so list
  an interview once.
- `links`: up to three. High and medium confidence only.

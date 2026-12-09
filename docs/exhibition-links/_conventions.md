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
   Search (`/v2/search?q=<title or call number>`), never a vendor address
   (the catalog is moving to Alma). Check that the item comes up first.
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

Clips carry the interview number in their credit (`(4700.2499)`). The
table records each interview’s LDL record. Where it shows is still to be
decided (a clip doesn’t open the viewer).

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
- `credit`: the credit line as it should read, without its links; leave
  it out to keep the credit as it is.
- `lead`: the description as it should read (HTML), only for a caption
  whose credit was run into its description (“Grand Isle, 1853. NOAA.”).
  Needs `credit`; the caption becomes `<p>lead<br>credit links</p>`.
- `links`: what ends the credit line. They replace any links already at
  its end.
- A figure with nothing found isn’t in the file.

# Looking up records, covers and digital library objects

How to fetch book data and digital library objects when filling content
scripts. Be polite to every host: send one request at a time, a few seconds
apart, and stop at the first 429. Never try to get past a bot challenge.

## LSU catalog

- **Search page:**
  `https://lsu.ent.sirsi.net/client/en_US/lsu/search/results?qu=<words>`.
  Find `SD_LSU:<id>` in the page. Title words plus the author's surname work
  best; searches by ISBN or with apostrophes often miss.
- **Record page:**
  `.../search/detailnonmodal/ent:$002f$002fSD_LSU$002f0$002fSD_LSU:<id>/one`
  shows the extent ("xvi, 198 pages"). Check each record's `<title>`: one live
  link once pointed at the wrong book.
- **Atom feed** (used by Combined Search's Catalog section, `CatalogSearch.php`):
  `https://lsu.ent.sirsi.net/client/rss/hitlist/lsu/qu=<words>`.
  - No login needed. It always returns 300 entries (`ps` is ignored), about
    250 KB in 1.6 s, and gives no total.
  - Each entry has the title, record link, author, date, call number and
    format.
  - A script is appended after `</feed>`; cut there before strict XML
    parsing.
  - Filter names can't contain a slash: `%2F` breaks the path.
- **Title lookup:** the record page calls
  `https://lalu.sirsi.net/lalu_ilsws/rest/standard/lookupTitleInfo` with the
  client ID printed in the page (`CLIENTID`).
  - Parameters: `titleID` (repeatable), `json=true`,
    `includeItemInfo=true`, `includeAvailabilityInfo=true`. No login is
    needed, and 20 titles took 0.7 s.
  - It gives copies available, libraries, call numbers, location codes and
    due dates. A copy is available when its current location equals its home
    and it has no due date (this matched `totalCopiesAvailable` on 600 of 600
    records).
- **Catalog search API** (`rest/standard/searchCatalog`, then
  `searchCatalogPaging`) sorts newest first only, with no relevance sort.
  `libraryFilter` (e.g. `SPEC_COLL`) and `languageFilter` work; item type and
  year don't. Keep the feed as the search and this API as the backup.

## Book covers and page counts

- **Covers that download fine:**
  - `images-us.bookshop.org/ingram/<isbn13>.jpg?height=2000&v=v2`
  - publisher imgix hosts (`lsu-press-us.imgix.net/covers/<isbn>.jpg`, and the
    same pattern for other university presses)
  - `m.media-amazon.com/images/I/<id>.jpg` with the size suffix removed
- **Placeholders:** a 45,999-byte or 36,617-byte imgix JPEG (1000x1475 or
  900x1350) is a placeholder, not a cover.
- **Always look at a contact sheet** before using covers: one ISBN returned a
  different book.
- **Open Library** (`/isbn/<isbn>.json`, search) works, but page counts are
  often missing and title search can match the wrong book.
- **Don't use:** bookshop.org product pages and loc.gov sit behind bot
  challenges, and the Google Books API runs out of quota without a key.
- Downloaded covers go in the ignored `_reference/publication-covers/` folder
  for the covers script's `images=` option.

## Louisiana Digital Library

- louisianadigitallibrary.org runs Islandora 7:
  - search: `/islandora/search/<query>?type=dismax`
  - object: `/islandora/object/<pid>`
  - metadata: `.../datastream/MODS/view`
  - 600px image: `.../datastream/JPG/view`
- **LSU namespaces:** `lsu-ua-uap` (University Archives Photographs),
  `lsu-sc-mmf` (manuscript facsimiles, used for Book Collections leads),
  `lsu-sc-*` (LLMVC collections).
- **Its firewall blocks bursts.** About 60 parallel fetches got a 429, then
  "Access Forbidden". Go one at a time, a few seconds apart.
- The site's own photos use the JP2 masters at 2400px, imported as Media named
  "Collections: <file>" (see `scripts/palefire_special_collections_leads.php`).

## lib.lsu.edu itself

- The public certificate is served without its intermediate. Node's `fetch`
  fails with `UNABLE_TO_GET_ISSUER_CERT`; Windows `curl.exe` (schannel)
  completes the chain.
- Bursts of requests trip the site firewall's "Confirm you are human"
  challenge. Space page fetches 2 to 4 seconds apart.

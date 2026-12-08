# Integrating LSU: Morning Advocate pages, ready to switch

Status (December 8, 2026): **waiting for permission: The Advocate's by email, and NewsBank's or a microfilm scan for the images (see What to ask for).**
Everything else is built; turning the pages on is one drush command.

## What is waiting

Four figures in the Integrating LSU (RPOE) exhibition are crops of
*Morning Advocate* front pages. The whole pages are ready to replace them,
each with a focus box on the story the crop showed:

| Figure (media name) | Page | Focus box (x y w h, %) | Caption after the switch |
|---|---|---|---|
| `poolgroup` | July 24, 1963, page 1 | `60.5 41.5 12 19` | *Morning Advocate* front page, July 24, 1963. "Negro Group Tries to Mix Pool in Park," by Jim Crain. |
| `mlkdeath` | April 5, 1968, page 1 | `1 2 97 38` | unchanged |
| `4dead` | January 11, 1972, page 1 | `2 1 96 42` | unchanged |
| `2dead` | November 17, 1972, page 1 | `2 2 96 36` | unchanged |

The pages came from the library's newspaper database (900 px wide). They are
licensed, so they are **not** in this public repository. The local copies
are in `_reference/newsbank/` (ignored by git):
`advocate-1963-07-24-page-1.jpg`, `advocate-1968-04-05-page-1.jpg`,
`advocate-1972-01-11-page-1.jpg`, `advocate-1972-11-17-page-1.jpg`.

Already live without permission (LSU's own material): Maxine Crump's page in
the 1965 *Gumbo* and *The Daily Reveille*'s November 17, 1972 front page.

## What to ask for

Two permissions, because two parties have a say:

- **The Advocate** (the copyright holder): permission to show these four
  front pages in full in the online exhibition at
  lib.lsu.edu/v2/oralhistory/exhibitions/rpoe, with the credit line the
  paper wants.
- **The page images themselves:** these copies came from NewsBank through
  LOUIS. NewsBank's standard institutional license allows downloading only
  insubstantial portions for temporary storage, and bars displaying the
  content "in whole or in part" without NewsBank's written consent. So
  either get NewsBank's written consent too (or written confirmation that
  The Advocate's permission covers these images), or scan the same pages
  from LSU's own microfilm and use those scans instead. Microfilm would
  also reach the afternoon *State-Times*, which NewsBank lacks (see Not
  covered below). Scans would replace the files below; check the focus
  boxes against them.

Permission from The Advocate alone is not enough to use the NewsBank
copies. If they name a credit line, update the `caption` values for the
four Advocate pages in `scripts/palefire_exhibit_rpoe_newspaper_pages.php`
before running it (a caption an editor has changed is kept, so edit the
script, not the page, first).

## Switching on

1. Copy the four JPEGs from `_reference/newsbank/` to your home folder on
   the production server.
2. On the server, in the theme folder, dry run, then apply:

   ```bash
   drush php:script scripts/palefire_exhibit_rpoe_newspaper_pages.php -- advocate=1 src=$HOME
   drush php:script scripts/palefire_exhibit_rpoe_newspaper_pages.php -- advocate=1 src=$HOME apply=1 && drush cr
   ```

3. Delete the four copies from the home folder (the media items keep their
   own copies).
4. Add a line to the Palefire Redesign guide and the README changelog.

To undo, restore the page's previous revision.

## If permission is refused

Nothing to do: the crops stay. Delete `_reference/newsbank/` if you like.

## Not covered

`march1960`, `marchzoom`, `teargas`, `strike` and `pool` are clippings from
the afternoon *State-Times*, which the database does not carry for those
dates. They stay as crops whatever the answer.

# Redesign screenshots: how to refresh them

"A New Look for LSU Libraries" (`/v2/exhibitions/redesign`, and the staff edition) shows the site before and after in pairs of screenshots. The new pages keep changing, so the After shots go stale. This note is how to retake them.

## The parts

| Part | Where | What it is |
|---|---|---|
| Shot list | `build/redesign-shots/shots.json` | One line a screenshot: file name, page, size, and the clicks that set it up |
| Capture script | `build/redesign-shots/capture.js` | Takes every shot in the list from the live site, in headless Edge |
| Words | `scripts/data/redesign.json` | Galleries, captions, capture dates and alt text; each figure names its PNG |
| Page builder | `scripts/palefire_exhibit_redesign.php` | Imports the PNGs as media and builds the page |
| The PNGs | A `Redesign screenshots` folder beside the repo, never in it | 49 files as of 2026-12-14 |

The PNGs stay out of git: they are about 30 MB, and the server gets them by a copy, not `git pull`.

## Retake everything

Capture into an empty folder first, look, then copy over the working set.

```bash
node build/redesign-shots/capture.js C:/full/path/to/new-shots
```

- About seven minutes for the 41 shots in the list. It prints `wrote <file>` for each, `MISSING` when a step's button wasn't found, and what a step reported (`phrases lit: 1`).
- It needs the live site and Edge. Edge is started through `build/preview/edge.js`, which closes it however the run ends.
- Before copying, keep the old set: copy the `Redesign screenshots` folder to one named for its date.

## Retake a few

Name them after the folder, without `.png`:

```bash
node build/redesign-shots/capture.js C:/full/path/to/new-shots special-after-desktop,special-after-phone
```

## Check them

Look at every new file. What has gone wrong before:

- **A button moved or was renamed.** The log says `MISSING` and the shot shows the page without the menu, window or viewer open. Fix the step's selector in `shots.json`.
- **A page section was renamed.** The scroll steps use `.pf-quick-guide` and `#yours-to-explore`.
- **The read-along shot has no phrase lit.** The log must say `phrases lit: 1`. The step plays the clip muted and jumps 14 seconds in.
- **The picture-set shot has no strip.** It opens the first wall tile with a count (`.pf-exhibit-wall__count`) in the sugar exhibition; the log says how many stops the strip has.
- **A blank or half-drawn page.** Raise that shot's `wait`. Headless Edge draws no frames on its own, so the script takes throwaway screenshots to let reveals run; a slow page needs longer.

Sizes are fixed: 1440 x 900 for desktop, 750 x 1624 (375 x 812 at 2x) for phones.

## Then update the words

In `scripts/data/redesign.json`:

1. Change the capture date in the caption of each pair that was retaken.
2. Reread the alt text of each retaken file (`alt`, at the end) against the new picture.
3. A new shot needs a line in `shots.json`, a figure in a gallery, and alt text. The data must name every file exactly once in `alt`.

## Shots that cannot be retaken

These pages are gone or have changed, so their files are kept, not captured. They are not in `shots.json`.

| File | From | Date |
|---|---|---|
| `exhibit-aves-before-desktop.png`, `-phone` | The Wayback Machine's copy of lib.lsu.edu/aves/introduction | 13 March 2026 |
| `exhibit-occult-before-2026-desktop.png`, `-phone` | The Wayback Machine's copy of lib.lsu.edu/occult/introduction | 13 March 2026 |
| `exhibit-audubon-before-2026-desktop.png`, `-phone` | lib.lsu.edu/audubon/introduction | 23 October 2026 |
| `guide-sr-before-desktop.png`, `-phone` | guides.lib.lsu.edu/Systematic_Reviews (LibGuides) | 23 October 2026 |

## When the old site goes away

Every Before shot in `shots.json` (`"old": true`, and the Mossville slide show) is taken from a page still on the old theme. When Origami or an old exhibition is retired, that shot can no longer be retaken:

1. Take it out of `shots.json` and add it to the table above with its last capture date.
2. Keep its file. Never delete a Before file that has no live source.
3. For an old oral history exhibition, the saved local copies of the old presentations can be opened instead of the Wayback Machine; say which in the caption.

## What is left out on purpose

- Old pages are shown without their cookie notice and the chat prompt (`old` in the shot list). They covered a third of the first screen, and the exhibition's "How to read this exhibition" note says so.
- New pages are captured as a first-time visitor sees them: Twilight, no saved settings. `store` sets saved Settings for a shot (the Cream shot).
- Screenshots are of public pages only. Nothing signed in.

## Getting them onto the page

`git pull` does not carry the PNGs. Copy the folder to the server, then run the page builder: a dry run first, then with `apply=1`, once for each edition.

- Each PNG is an Image media item named `Redesign: <file name>`, shared by both editions. A run imports the new ones, replaces the file of any whose PNG differs from the one on the site, and brings the alt text up to date. The dry run lists which.
- When the page exists it is updated in place: same node, address and published state. Its galleries are rebuilt from the data, so text changed in Drupal inside a gallery is lost; change it in `scripts/data/redesign.json`. The credit line is kept unless `credit=1`.
- A PNG missing from the folder keeps the picture already on the site, so copying only the retaken files is enough.
- If the page's title was changed in Drupal, pass `nid=<id>`, or the run would create a second page. The dry run says "Updating node/..." or "Creating the page".

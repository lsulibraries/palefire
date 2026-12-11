# Do Not Tear Up My Earth: pairing audit

Page: https://lib.lsu.edu/v2/oralhistory/exhibitions/dntume (read from the live page, 2026-12-11). Built by `scripts/palefire_exhibit_do_not_tear_up_my_earth.php`.

Nine clips in three galleries, each already holding its speaker's portrait (by Gabriella Mills) and a caption that says what she did. Two entries also hold extra pictures. There are no separate text plates or loose pictures, so nothing needs merging. Each gallery's lead is one of its own portraits repeated.

"Clip" counts as the entry's text; "(in place)" means no merge is needed.

Anchors: every entry's anchor is its heading id. No merge is proposed.

| Gallery | Text entry | Paired entries | Shape | Confidence | Evidence |
|---|---|---|---|---|---|
| Awakening | `#the-same-family`, `#we-deserve-better`, `#running-from-the-plant` | same entry | Text + clip/portrait (in place), 3 entries | high | Sister Helen Vinton, Lorna Bourg, Debra Ramirez. |
| Awakening | `#david-and-the-goliaths` | same entry | Text + clip/portrait (in place), with a second picture | high | Theresa Robert's portrait and an editorial cartoon of David and a giant "labeled 'Waste Management'", which the clip's title names. |
| Hysterical Housewives | `#hysterical-housewives-raving-idiots`, `#a-meddlesome-housewife` | same entry | Text + clip/portrait (in place), 2 entries | high | Wilma Subra, Mary Tutweiler. |
| Why Women? | `#a-mother-s-child`, `#don-t-tear-up-my-earth` | same entry | Text + clip/portrait (in place), 2 entries | high | Rose Jackson, Shirley Goldsmith. |
| Why Women? | `#i-wasn-t-backing-off` | same entry | Text + clip/portrait (in place), with two more pictures | high | Clara Baudoin's portrait; the landfill closure sign ("final closure, May 31, 1988"), which her caption explains; and a third picture (`picture16.jpg`) with an empty caption. Caption fix, not a merge. |
| About the Project | about text | lead picture (the book cover) | 1 text + 1 picture (in place) | high | The text names *Women Pioneers of the Louisiana Environmental Movement*; the lead is its cover. |

## Gallery intro

Checked on the live page, 2026-12-11: whether each gallery's first text entry is really an introduction to the gallery as a whole (general, names no single picture or person, introduces what follows) that belongs on the gallery's cover beside its title and entry count, and whether the gallery already has its own opening text (the wall's folded intro with "Read more", built from the gallery's own text blocks in `js/exhibition.js`) or a lead caption.

| Gallery | First entry | Own intro / lead caption | Gallery intro? | Confidence | Evidence |
|---|---|---|---|---|---|
| Awakening, Hysterical Housewives, Why Women? | a clip with its portrait in each (`#the-same-family`, `#hysterical-housewives-raving-idiots`, `#a-mother-s-child`) | none / lead caption (a portrait) in each | No | high | Each opens on one woman's clip. |
| About the Project | not a wall: text only | lead is the book cover | No | high | |

## Notes for later phases

- The layout this exhibition asks for is a clip with a portrait plus one or two documents (Robert, Baudoin).
- Rose Jackson also speaks in Tempests (`storm`, `#storms-and-political-representation-in-plaquemines-parish`). Cross-exhibition link only.

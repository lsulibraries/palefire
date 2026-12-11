# Cooperative Extension at LSU: pairing audit

Page: https://lib.lsu.edu/v2/oralhistory/exhibitions/lsuag (read from the live page, 2026-12-11). Built by `scripts/palefire_exhibit_cooperative_extension.php`.

Three content galleries. Oral Histories is twelve clips, each with a picture in the same entry. Narrators is eight biographies with portraits. Pictures is eighteen photographs whose captions are their only text. The clips are in good shape. The loose material is in Pictures: one photograph illustrates a clip's subject exactly, and two repeat pictures that clips already show.

"Clip" counts as the entry's text. "Text + clip/portrait" means the picture is the speaker; "(in place)" means no merge is needed.

Anchors: every entry's anchor is its heading id. Moving `#hog-cholera` into the Badon clip would retire it.

| Gallery | Text entry | Paired entries | Shape | Confidence | Evidence |
|---|---|---|---|---|---|
| Oral Histories | `#fishing-in-the-morning-gardening-by-the-moon`, `#impact-of-research`, `#endangered-species-act-causes-stir`, `#on-his-service-over-the-years` | same entry | Text + clip/portrait (in place), 4 entries | high | William Richardson, Bill Cochran, Paul Coreil, Denver Loupe; the same files as their narrator portraits. |
| Oral Histories | `#lsu-training-and-home-demonstrations`, `#changes-in-extension-over-60-years`, `#_-h-gave-gina-her-first-sewing-machine`, `#incentive-for-the-sheep-and-swine-building`, `#increase-in-vietnamese-fishermen`, `#on-disaster-recovery` | same entry | 1 text + 1 picture (in place), 6 entries | high | Home demonstration class, a tractor, girls around a sewing machine, dairy cattle at a livestock show, shrimp boats, a disaster information sheet. |
| Oral Histories | `#extension-work-in-the-1920s` | same entry + `#hog-cholera` (Pictures) | 1 text + 2-4 separate pictures | high | Robert Badon: "a tremendous amount of hog cholera all over the state. So I spent most of my time vaccinating hogs for hog cholera". The clip shows agents vaccinating a hog; Pictures has "Pigs grazing in a field and the entrails of animals with hog cholera and swine typhoid". |
| Oral Histories | `#agents-genuinely-helpful` | same entry; same photo as `#train-of-champions` | Picture shared by two texts | high | Both captions read "Groups at Colfax assembled to board the LSU Agriculture Train of Champions, 1949. Grant Parish." (files `c8.jpg` and `public-04.jpg`). Gina Eubanks talks about 4-H agents, not the train, so the tie to the clip is loose. |
| Oral Histories | `#lsu-training-and-home-demonstrations` | same entry; same file as `#home-demonstration-class` | Picture shared by two texts | high | Both show `c2.jpg`, "Home demonstration class, photograph by Jasper Ewing, c. 1930s". It is also the Oral Histories lead. |
| Oral Histories | `#lsu-training-and-home-demonstrations` | possibly `#clyde-mobley`, `#mary-mims` (Pictures) | 1 text + 2-4 separate pictures | low | Dorothy Howell on home economics training; Mobley was "the first parish home demonstration agent", Mims a home demonstration agent. Same field, no name in the clip. |
| Narrators | `#robert-badon`, `#dorothy-howell`, `#william-richardson`, `#denver-loupe`, `#gina-e-eubanks`, `#bill-cochran`, `#paul-coreil`, `#kenneth-roberts` | same entry; their clips in Oral Histories | 1 text + 1 picture (in place), 8 entries | high | Biography with portrait. Loupe has three clips, Eubanks and Coreil two each, so these stay separate; the Biography button joins them to the clips. |
| Pictures | `#william-rufus-dodson`, `#w-h-balis`, `#mary-mims`, `#e-s-richardson`, `#clyde-mobley` | same entry | 1 text + 1 picture (in place), 5 entries | high | The caption is a short biography ("served as the Assistant Supervisor of Agricultural Extension and supervised the boys' pig clubs"). None of these people speaks in a clip. |
| Pictures | none | `#visitors-from-indonesia`, `#eggs-on-knoe-tv`, `#mattress-demonstration`, `#eat-right-and-be-physically-fit`, `#a-car-loaded-with-cabbages`, `#on-the-air-at-klic`, `#pickles-and-preserves`, `#girl-with-winning-cow`, `#health-checks`, `#future-office-of-agricultural-extension` | Picture with no text | high | Captions only. No clip names these events or people. |
| Pictures | none | `#hog-cholera`, `#train-of-champions`, `#home-demonstration-class` | Picture with no text (see above) | high | Candidates or duplicates above. |

## Gallery intro

Checked on the live page, 2026-12-11: whether each gallery's first text entry is really an introduction to the gallery as a whole (general, names no single picture or person, introduces what follows) that belongs on the gallery's cover beside its title and entry count, and whether the gallery already has its own opening text (the wall's folded intro with "Read more", built from the gallery's own text blocks in `js/exhibition.js`) or a lead caption.

| Gallery | First entry | Own intro / lead caption | Gallery intro? | Confidence | Evidence |
|---|---|---|---|---|---|
| Oral Histories | `#extension-work-in-the-1920s` (clip + photo) | none / lead caption | No | high | One clip. |
| Narrators | `#robert-badon` (biography + portrait) | none / lead caption | No | high | One narrator. |
| Pictures | `#visitors-from-indonesia` (picture) | none / lead caption | No | high | One photograph. |
| About the Exhibition | not a wall: text only | lead is the poster | No | high | |

## Notes for later phases

- The one merge worth making is the hog cholera photograph beside Badon's clip: a clip with two pictures.
- `#home-demonstration-class` and `#train-of-champions` repeat pictures that clips already show. Removing them from Pictures, or swapping in another photograph, is an editorial call, not a merge.
- Do not merge Narrators into Oral Histories (one narrator, several clips).

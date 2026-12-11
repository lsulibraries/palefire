# New Orleans Jazz & Heritage Festival: pairing audit

Page: https://lib.lsu.edu/v2/oralhistory/exhibitions/jf (read from the live page, 2026-12-11). Built by `scripts/palefire_exhibit_jazzfest.php`.

Three galleries. Voices of the Festival is seven clips, each with its speaker's portrait in the same entry. Memory Maps is three pictures with captions only. In the Field is a reading gallery: three essays as text blocks, not entries on a wall. One of those essays is the interviewer's field notes on a narrator whose clip and portrait hang in Voices, so the two never meet. That is the only real pairing here.

"Clip" counts as the entry's text; "(in place)" means no merge is needed.

Anchors: Voices and Memory Maps entries use their heading ids. In the Field's essays are headed blocks with ids prefixed `in-the-field-`. Moving the field notes into the Davis entry would retire `#in-the-field-field-notes-reflections-on-oral-history-with-jo-cool-davis`.

| Gallery | Text entry | Paired entries | Shape | Confidence | Evidence |
|---|---|---|---|---|---|
| Voices of the Festival | `#geraldine-vaucresson`, `#patrick-gallagher`, `#tanya-huang`, `#philip-giroir`, `#terrence-osborne`, `#wynoka-boudreaux` | same entry | Text + clip/portrait (in place), 6 entries | high | Each clip and portrait carry the same tape number (for example "Geraldine Vaucresson, Tape No. 4300"). |
| Voices of the Festival | `#joseph-cool-davis` | same entry + `#in-the-field-field-notes-reflections-on-oral-history-with-jo-cool-davis` (In the Field) | Text + clip/portrait | high | Clip and portrait are Tape No. 4303. The essay is "Field Notes: Reflections on Oral History with Jo 'Cool' Davis" and describes the interview visit ("he wheeled himself into the living room", the "Jo 'Cool' Davis" van and T-shirt). About 1,600 characters. |
| Memory Maps | none | `#memory-map-1`, `#memory-map-2`, `#memory-map-3` | Picture with no text | high | Captions only ("Studio Inferno, Jazz Fest vendor, 1991–2013", "Old friends getting older", "Mary Ann Caffery, a day in her 2013 Jazz Fest"). None of these people has a clip, and no essay mentions the maps. |
| In the Field | `#in-the-field-questions-for-dwayne-breashears` | none | Text with no picture | high | Interview questions for Dwayne Breashears of WWOZ. No Breashears clip or picture in the exhibition. |
| In the Field | `#in-the-field-interview-reflections-a-review-of-number-our-days` | none | Text with no picture | high | A review of Barbara Myerhoff's *Number Our Days* (about 5,000 characters). About method, not about any narrator here. |

## Gallery intro

Checked on the live page, 2026-12-11: whether each gallery's first text entry is really an introduction to the gallery as a whole (general, names no single picture or person, introduces what follows) that belongs on the gallery's cover beside its title and entry count, and whether the gallery already has its own opening text (the wall's folded intro with "Read more", built from the gallery's own text blocks in `js/exhibition.js`) or a lead caption.

| Gallery | First entry | Own intro / lead caption | Gallery intro? | Confidence | Evidence |
|---|---|---|---|---|---|
| Voices of the Festival | `#geraldine-vaucresson` (clip + portrait) | none / lead caption | No | high | One narrator. |
| Memory Maps | `#memory-map-1` (picture) | none / lead caption | No | high | |
| In the Field | not a wall: the first essay is `#in-the-field-field-notes-reflections-on-oral-history-with-jo-cool-davis` | none | No | high | The first text is about one narrator (Jo "Cool" Davis), not an introduction to the three essays. |

## Notes for later phases

- The Davis pairing is "essay beside a clip and portrait", and the clip already has a long transcript in the side panel. Merging the essay in would stack two long texts; a "Field notes" link or tab in the object view would serve better than a merge.
- Do not merge the other two essays: neither is about any picture or clip on the page.
- The Memory Maps are hand-drawn pictures that read best full screen; leave them as they are.

# Blue and Gray for Boys and Girls: pairing audit

Page: https://lib.lsu.edu/v2/special/exhibitions/blue-and-grey (read from the live page, 2026-12-11).

Each of the twelve cases opens with one essay plate ("case-N-text") that introduces the period, followed by one picture tile per book, an "Also in the case" text plate listing books not pictured, and a "Case N on display" photograph of the physical case. The essays mostly speak about the period in general and name only a few of the books on the wall. Each book tile already carries its own label and, where needed, a short note, so a book never depends on the essay to make sense.

The Author Profiles gallery is built from bio cards (portrait and biography in one entry already) and the Links gallery is lists of links. Neither is part of this audit.

Anchors: every entry's anchor is its heading id (for example `#drummer-boy`), and the wall tile links to it through `data-pf-tile`. A merge that folds a picture entry into its essay retires the picture's anchor. Lead captions point readers to cases by name ("See Case 4") and two book notes say "see Case 12"; none of them link to an entry anchor, so they would not break.

| Gallery | Text entry | Paired entries | Shape | Confidence | Evidence |
|---|---|---|---|---|---|
| Introduction | `#about` | none | Text with no picture | high | Exhibition overview; the only picture is the gallery lead (Sherman cover, "See Case 4"). |
| Introduction | `#williamson-collection` | none | Text with no picture | high | History of the collection; no object on the wall. |
| Case 1 | `#case-1-text` Drummer boys | `#drummer-boy` | 1 text + 1 picture | high | "as in John Cousin's *Drummer Boy*". |
| Case 1 | `#case-1-text` | `#sailor-boy`, `#youths-history` | Other: case essay framing unnamed books | low | Essay speaks of boys' war adventures and "young lives of famous generals"; neither book is named. |
| Case 1 | none | `#case-1-display` | Picture with no text | high | Photograph of the physical case; belongs to the case as a whole. |
| Case 2 | `#case-2-text` The Confederate juvenile | `#boys-and-girls-stories`, `#kate-morgan`, `#dora-darling`, `#cudjos-cave` | 1 text + 2-4 separate pictures | medium | Describes without naming: Confederate juveniles (Boykin, Richmond 1863), "book titles that refer to female characters" (Kate Morgan, Dora Darling), portrayals of African-American characters (Cudjo's Cave). |
| Case 2 | none | `#case-2-display` | Picture with no text | high | Case photograph. |
| Case 3 | `#case-3-text` War-weary readers | `#little-corporal` | 1 text + 1 picture | medium | "Children's magazines ... were published after the war"; The Little Corporal (1866) is the only magazine in the case. |
| Case 3 | `#case-3-text` | `#hero-boy`, `#young-lieutenant`, `#general-lee-and-santa-claus`, `#myriopticon` | Other: case essay framing unnamed books | low | "reprints of books first issued during the war"; no titles named. |
| Case 3 | none | `#case-3-display` | Picture with no text | high | Case photograph. |
| Case 4 | `#case-4-text` An explosion of war books | `#winning-his-way`, `#stonewall`, `#two-little-confederates`, `#backwoods-boy`, `#sherman` | Other: case essay framing unnamed books | low | Southern vs. Northern interpretations and reconciliation; no title or author named. |
| Case 4 | `#case-4-also` Also in the case | none on this wall (`#jules-verne` bio card in Author Profiles) | Text with no picture | high | Lists Verne's *Texar's Revenge*, which has no picture. |
| Case 4 | none | `#case-4-display` | Picture with no text | high | Case photograph. |
| Case 5 | `#case-5-text` Adventure series for boys | `#on-the-blockade`, `#frank-before-vicksburg`, `#general-nelsons-scout`, `#on-the-wing-of-occasions` | 1 text + 2-4 separate pictures | high | Names "Oliver Optic, Harry Castlemon, Byron Dunn" and "Joel Chandler Harris", the authors of all four books. |
| Case 5 | none | `#case-5-display` | Picture with no text | high | Case photograph. |
| Case 6 | `#case-6-text` Brothers divided | `#diddie-dumps-and-tot`, `#littlest-rebel` | Other: case essay framing unnamed books | low | Reconciliation and "racializing the memory of the war"; no title named. |
| Case 6 | `#case-6-also` | none | Text with no picture | high | List of two books not pictured. |
| Case 6 | none | `#case-6-display` | Picture with no text | high | Case photograph. |
| Case 7 | `#case-7-text` Books for Black children | `#brownies-book` | 1 text + 1 picture | high | "*The Brownies' Book*, a children's version of the NAACP magazine". |
| Case 7 | `#case-7-text` | `#before-the-dawn`, `#prisoners-of-war`, `#yankee-girl-at-shiloh`, `#abe-lincoln-grows-up` | Other: case essay framing unnamed books | low | "Most children's books, however, resembled those written after the turn of the century." |
| Case 7 | `#case-7-also` | none on this wall (`#james-w-nicholson` bio card) | Text with no picture | high | Lists Nicholson's *Stories of Dixie*, not pictured. |
| Case 7 | none | `#case-7-display` | Picture with no text | high | Case photograph. |
| Case 8 | `#case-8-text` Depression and world war | `#boy-campaigners`, `#boy-for-the-ages` | 1 text + 2-4 separate pictures | low | One sentence: "Few books on the Civil War were published from the 1930s"; the two books are those few, but are not named. |
| Case 8 | `#case-8-also` | none | Text with no picture | high | List of two books not pictured. |
| Case 8 | none | `#case-8-display` | Picture with no text | high | Case photograph. |
| Case 9 | none (no essay) | `#lee-and-grant`, `#monitor-and-merrimac`, `#lincoln-coloring-book` | Picture with no text | high | The case has no essay plate. |
| Case 9 | `#case-9-also` | none | Text with no picture | high | List of two books not pictured. |
| Case 9 | none | `#case-9-display` | Picture with no text | high | Case photograph. |
| Case 10 | `#case-10-text` A more realistic hero | `#sojourner-truth` | 1 text + 1 picture | medium | "books that focused on African-American men and women, portrayed as slaves, freemen". |
| Case 10 | `#case-10-text` | `#rifles-for-watie`, `#ulysses-s-ant`, `#road-of-honor`, `#picture-story-confederacy`, `#tate-jefferson-davis` | Other: case essay framing unnamed books | low | "military themes and plots involving friendship between former enemies"; no titles. |
| Case 10 | `#case-10-also` | none | Text with no picture | high | Lists *Rat Hell*, not pictured. |
| Case 10 | none | `#case-10-display` | Picture with no text | high | Case photograph. |
| Case 11 | `#case-11-text` Many perspectives | `#woman-against-slavery`, `#a-girl-called-boy`, `#follow-the-drinking-gourd` | 1 text + 2-4 separate pictures | low | "Women and African Americans emerged as protagonists more frequently than ever"; no titles. |
| Case 11 | none | `#i-want-my-sunday`, `#lee-jefferson-davis`, `#across-five-aprils`, `#charley-skedaddle` | Picture with no text | medium | Not described by the essay beyond "Topics became more varied". |
| Case 11 | none | `#case-11-display` | Picture with no text | high | Case photograph. |
| Case 12 | `#case-12-text` Old classics reissued | `#general-lee-and-santa-claus` (Case 3), `#on-the-blockade` (Case 5), `#two-little-confederates` (Case 4) | Other: text naming pictures in other galleries | high | Names "General Lee and Santa Claus", "Oliver Optic: The Blue and Gray Series" and "Thomas Nelson Page's Two Little Confederates"; the Case 3 and Case 5 tiles answer with "Reissued in 1996 / 2001 (see Case 12)". |
| Case 12 | none | 20 book tiles from `#clara-barton` to `#standing-like-a-stonewall` | Picture with no text | high | The essay names none of the books in its own case. |
| Case 12 | `#case-12-also` | none | Text with no picture | high | List of two books not pictured. |
| Case 12 | none | `#case-12-display` | Picture with no text | high | Case photograph. |

## Notes for a merge

- Only three essays name a book on their own wall: Case 1 (*Drummer Boy*), Case 5 (four authors) and Case 7 (*The Brownies' Book*). Case 5 is the clean "essay with a strip of photos" case.
- The rest are case introductions. Folding every book into its case essay would turn each case into one long entry and hide the book labels; the wall of covers is the point of this exhibition.
- Case 12's essay points backward to books shown in Cases 3, 4 and 5. Those pictures should stay where they are; a cross-reference link is the right tool, not a merge.
- The "Case N on display" photographs and the "Also in the case" lists belong to the case, not to any one book.

## Gallery intros

A gallery intro is a first text entry that speaks for the whole gallery and belongs on its cover, beside the title and entry count, with a Show more button, instead of hanging as plate 01. None of these galleries has its own intro text on the wall today (no folded "Read more" intro); each has only a lead picture and caption, so moving an essay up would not duplicate anything. Source: live page.

Each case essay sits first, has no picture of its own, and introduces the period of the books that follow. This supersedes the essay rows in the main table: where an essay also names a book (Cases 1, 5 and 7), the book stays a tile and the cover essay can link to it.

| Gallery | First text entry | Gallery intro? | Confidence | Own intro or lead now | Evidence |
|---|---|---|---|---|---|
| Introduction | `#about` | yes | high | lead only (Sherman cover) | "Scholars have noted that cultural lessons are instilled in children's books"; introduces the whole exhibition. `#williamson-collection` after it is a second intro text and could follow under Show more. |
| Case 1 | `#case-1-text` Drummer boys | yes | high | lead only | Period essay for 1860–1865; its one named book (*Drummer Boy*) is the gallery lead. |
| Case 2 | `#case-2-text` | yes | high | lead only | "The war-torn South managed to publish books for children as well"; names no book. |
| Case 3 | `#case-3-text` | yes | high | lead only | Children's magazines and dime novels after the war; names no book. |
| Case 4 | `#case-4-text` | yes | high | lead only | Post-Reconstruction "explosion of children's Civil War books". |
| Case 5 | `#case-5-text` | yes | medium | lead only | Introduces the case's adventure series; it names the authors of all four books, so it reads as an intro to the whole wall rather than to one picture. |
| Case 6 | `#case-6-text` | yes | high | lead only | Lively's "brothers divided" view of the period. |
| Case 7 | `#case-7-text` | yes | medium | lead only | Period essay (Birth of a Nation, Du Bois); it also names *The Brownies' Book*, one tile on the wall. |
| Case 8 | `#case-8-text` | yes | high | lead only | One sentence on the few books of 1930–1953. |
| Case 9 | `#case-9-also` | no | high | lead only | The first text is the "Also in the case" list; Case 9 has no essay. |
| Case 10 | `#case-10-text` | yes | high | lead only | "Children's books of this period were more realistic". |
| Case 11 | `#case-11-text` | yes | high | lead only | "featured multiple perspectives". |
| Case 12 | `#case-12-text` | yes | high | lead only | Period essay; the books it names hang in Cases 3–5, not here. |
| Author Profiles | none | no | high | lead only | Bio cards only. |
| Links | `#links-civil-war` | no | high | lead only | A list of links, not an introduction. |

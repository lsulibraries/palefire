# Louisiana for Bibliophiles: text and picture pairings

Source: the live page, https://lib.lsu.edu/v2/special/exhibitions/louisiana-for-bibliophiles, read 2026-12-11.
95 entries in 8 galleries.

This is the exhibition the audit was started for, and it is the plainest
case of the problem. Nearly every gallery alternates a text plate (an essay
with a Summary) and the object it describes, hung as a separate tile. The
essays say so in their own words: "the book displayed here", "shown here",
"the one shown here". A merge here is mostly mechanical: the object entry's
figure or book moves into the essay entry, and the object entry goes away.

Shapes used in every file of this audit: 1 text + 1 picture; 1 text + 2-4
pictures; 1 text + book (a multi-page exhibit_gallery); text + portrait;
picture shared by two texts; picture with no text; text with no picture;
gallery intro; other. "Already one entry" means the picture and its text
already share an entry, so there is nothing to merge. "Gallery intro" means
the gallery's first text entry speaks about the gallery as a whole (judged
by what the text does, not its heading), belongs on the gallery's cover
beside its title and entry count with a Show more button, and should not
hang as plate 01. Each file lists these in their own section, with whether
the gallery already has its own text (the wall's folded intro, built by
`initWalls()` in `js/exhibition.js` from the gallery's non-entry text
blocks) or only a lead caption.

## Pairings

| Gallery | Text entry | Paired entries | Shape | Confidence | Evidence |
|---|---|---|---|---|---|
| Early Days | `#british-west-florida` A book from British West Florida | `#hume-history-of-england` | 1 text + 1 picture | medium | The text tells the story of one Rosedown book's inscription ("McIntosh ... acquired the book from Francis Poussett") but never names Hume; the Hume caption shows a title page "with faded ink inscriptions". Pairing rests on placement and the inscription. |
| Early Days | `#philosophy-southern-frontier` | `#helvetius-de-l-homme` | 1 text + 1 picture | high | "Shown here is another book that belonged to ... Gabriel Benoist"; names Helvétius. |
| Early Days | `#french-colonial-library` | `#laussat-memoires` | 1 text + 1 picture | high | "He later wrote about his experiences in this rare memoir." |
| Early Days | `#dear-and-faithful-companion` | `#laussat-bookplate` (shared) | picture shared by two texts | high | "Laussat's bookplate bears a Basque inscription ..." |
| Early Days | `#favrot-family-library` | `#du-gour-collection` (book, 2 pages); `#laussat-bookplate` (shared) | other: text + book + a picture shared with the previous essay | high | "The book displayed here was inscribed by Favrot" (Du Gour); "Governor Laussat's copy of Mirabeau's writings, shown with Laussat's bookplate". The gallery lead caption also joins the bookplate to Philogène Favrot. |
| Early Days | `#starving-booksellers` | `#berquin-duvallon-vue` | 1 text + 1 picture | high | "the author of the book displayed here dryly remarked ..." (1802). |
| Early Days | `#subscription-library` | `#st-francisville-bookplate` | 1 text + 1 picture | high | "The numbered bookplate shown here ..." |
| Early Days | `#library-company-members` | `#st-francisville-receipt` | 1 text + 1 picture | high | Ends on David McKeehan "as librarian of the town's new subscription library"; the receipt is signed by McKeehan, librarian. |
| Early Days | `#books-by-mail` | `#lavie-catalogue` | 1 text + 1 picture | high | "Gabriel Lavie specialized in importing books from France. His catalog lists ..." |
| Creole Authors | `#forgotten-literature` | none | gallery intro (see below) | high | Names Les Cenelles and Latil's Les Éphémères; neither is pictured. |
| Creole Authors | `#alfred-mercier` | `#mercier-portrait`, `#habitation-saint-ybars` | 1 text + 2-4 pictures (portrait + book) | high | Mercier biography; "In 1881, he published L'Habitation Saint-Ybars". |
| Creole Authors | `#adrien-rouquette` | `#rouquette-portrait`, `#nouvelle-atala` (book, 2 pages) | other: text + portrait + book | high | Rouquette biography; "would publish a short novel entitled La Nouvelle Atala". |
| Creole Authors | `#leona-queyrouze` | `#queyrouze-photograph`, `#queyrouze-vision` | 1 text + 2-4 pictures (portrait + manuscript) | high for the photograph, medium for "Vision" | Queyrouze biography; the text speaks of her poems but does not name "Vision". |
| Creole Authors | `#sidonie-de-la-houssaye` | `#de-la-houssaye-portrait` | text + portrait | high | Biography of the woman in the portrait. |
| Creole Authors | `#grandmothers-diary` | `#cable-manuscripts` | 1 text + 1 picture | high | "She sold at least three of the stories ... to George Washington Cable for his book Strange True Stories of Louisiana". |
| African Americans | `#roots-of-illiteracy` | `#police-code` | 1 text + 1 picture | high | "The law was reprinted in parish police codes, such as the one shown here." |
| African Americans | `#moral-dilemma` | `#fisher-concessions` | 1 text + 1 picture | high | "Mailed to Turnbull ..., the pamphlet carries a printed instruction: 'Read, and lend to your Neighbors.'" |
| African Americans | `#southern-uncle-toms-cabin` | `#testut-vieux-salomon` | 1 text + 1 picture | high | Names Testut and Le vieux Salomon (1872). |
| African Americans | `#crusade-against-illiteracy` | `#colored-teachers-journal` (book, 4 pages) | 1 text + book | medium | Credits the Louisiana Colored Teachers' Association but never names its Journal. |
| African Americans | `#black-libraries` | `#negro-librarian`; also names the Journal above | 1 text + 1 picture (and a second claim on the Journal) | high for the Bulletin, low for the Journal | The Louisiana Library Association "carried articles about black libraries in its quarterly bulletin"; it ends on the Colored Teachers' Association's journal. |
| Women's Reading and Novels | `#trash` | `#picken-waltham` | 1 text + 1 picture | high | "boldly wrote the word 'Trash' on the first page of Andrew Picken's 1833 romance Waltham". |
| Women's Reading and Novels | `#what-not-to-read` | `#young-ladys-guide` (book, 3 pages) | 1 text + book | high | "This copy of The Young Lady's Guide belonged to Marian Darcy." |
| Women's Reading and Novels | `#reading-and-repentance` | `#esther-wright-letter` (book, 4 pages) | 1 text + book | high | Quotes Esther's letter to her mother. |
| Women's Reading and Novels | `#books-read-and-finished` | `#mary-cornelia-wright-list` (book, 2 pages) | 1 text + book | high | "as Mary Cornelia's list illustrates". |
| Women's Reading and Novels | `#ladies-join-the-club` | `#pan-gnostics-minute-book` (book, 2 pages) | 1 text + book | high | The Pan Gnostics, "reformed" in March 1885; "The secretary recorded ...". |
| Practical Reading | `#thomas-affleck` | none of its own (the next entry, `#affleck-list`, is claimed by `#southern-nationalism`) | text with no picture | medium | A biography of Affleck; it never mentions the list that hangs after it. |
| Practical Reading | `#southern-rural-almanac` | `#affleck-almanac` (book, 2 pages) | 1 text + book | high | Names the Southern Rural Almanac and Plantation and Garden Calendar (1851). |
| Practical Reading | `#southern-nationalism` | `#affleck-debows-review` (book, 3 pages); `#affleck-list` (book, 2 pages, hung two entries earlier) | other: text + two books, one out of order | high | "his library of agricultural journals, a list of which is shown here"; "this one from ... DeBow's Review". |
| Practical Reading | `#every-man-his-own-doctor` | `#ewell-medical-companion` | 1 text + 1 picture | high | "This copy of Ewell's guide was owned by Martha Turnbull". |
| Practical Reading | `#popular-science-for-ladies` | `#marcet-conversations-on-chemistry` | 1 text + 1 picture | high | "she signed her name in ... her mother's copy of Jane Marcet's Conversations on Chemistry". |
| Practical Reading | `#land-of-many-tongues` | `#abrege-grammaire-espagnole`, `#cherbonnier-alphabet`, `#granet-latin-grammar` | 1 text + 2-4 pictures | high | "dictionaries and grammars, such as those shown here"; describes each of the three in turn. |
| Practical Reading | `#wartime-education` | `#confederate-speller`, `#louisiana-english-grammar` | 1 text + 2-4 pictures | high | Names both: the Louisiana English Grammar (Shreveport, 1865) and "A similar work is The Confederate Speller". |
| Practical Reading | `#huey-long-bible` | `#huey-long-bible-endpapers` | 1 text + 1 picture | high | "Almost every inch of the front and rear endpapers of his copy of the Bible is covered with notes". Both entries carry the same title. |
| Newspapers | `#libraries-for-the-masses` | none | gallery intro (see below) | high | About newspapers in general; quotes The Louisiana Journal (1825), which is not pictured. |
| Newspapers | `#women-in-journalism` | `#eliza-nicholson`, `#henrietta-brock`, `#mattie-mcgrath` | 1 text + 2-4 pictures (three portraits) | high | Names all three: Eliza Jane Poitevent Nicholson, Henrietta McClendon Brock, Mattie B. McGrath. |
| Newspapers | `#black-journalism` | `#concordia-eagle` | 1 text + 1 picture | high | "The Vidalia Concordia Eagle, probably the first black-owned newspaper in north Louisiana". |
| Newspapers | `#students-fight-censorship` | `#student-journalists` | 1 text + 1 picture | medium | The essay is about the Reveille staff in 1934; the photograph shows LSU student journalists in 1932. Same newsroom, not the same event. |
| Louisiana Libraries | `#sherman-librarian` | `#sherman-books-list` (book, 4 pages) | 1 text + book | high | "purchased about 400 volumes ... from bookseller D. Van Nostrand"; the list is headed "of D. Van Nostrand". |
| Louisiana Libraries | `#library-lost-twice` | `#sherman-letter` (book, 4 pages) | 1 text + book | high | "In the 1873 letter shown here, he writes Superintendent David Boyd". |
| Louisiana Libraries | `#hill-memorial-library` | `#hill-memorial-library-1902`, `#hill-reading-room` | 1 text + 2-4 pictures | high | The history of the building; both photographs show it, outside and in. No "shown here". |
| Louisiana Libraries | `#path-to-public-libraries` | `#lyceum-society-notice` | 1 text + 1 picture | high | "the Public School Library and Lyceum Society ..., a notice for which is displayed here". |
| Louisiana Libraries | `#carnegie-libraries` | `#alexandria-postcard` | 1 text + 1 picture | high | "The Alexandria Public Library, shown on the postcard here". |
| Louisiana Libraries | `#books-for-our-boys` | `#camp-claiborne-library` | 1 text + 1 picture | high | Camp Claiborne, the 34th Infantry Division, librarian Beth Skoog; the caption names the same. |
| About the Exhibition | `#credits`, `#index` | none | not a pairing | high | Credits and an index of items. |

## Gallery intros

Checked on the live page: no gallery in this exhibition has text of its
own, so none shows a folded intro beside its title. Each has only a lead
caption under its cover picture (81 to 201 characters, an object credit,
never prose). The one exception is About the Exhibition, which has a
1,313-character intro of its own and is not an object gallery. So moving a
first entry onto a cover duplicates nothing.

| Gallery | First text entry | Gallery intro? | Confidence | Evidence | Gallery's own intro now |
|---|---|---|---|---|---|
| Early Days | `#british-west-florida` A book from British West Florida | no | medium | It opens on the general point ("For the wealthy Turnbull family ... books were treasured belongings") but turns to one book's inscription, which hangs next to it (Hume). | none; lead caption only |
| Creole Authors | `#forgotten-literature` America's forgotten literature | yes | high | Introduces the whole gallery: the Centenary College project "to help scholars rediscover America's lost literature", the forgotten Louisiana French Creole authors. Names no author who has a picture here, and has no picture of its own. | none; lead caption only (La Nouvelle Atala) |
| African Americans | `#roots-of-illiteracy` The roots of illiteracy | no | medium | General history of the literacy laws, close to an intro, but it ends on "parish police codes, such as the one shown here", so it belongs with `#police-code`. | none; lead caption only |
| Women's Reading and Novels | `#trash` "Trash" | no | high | About one book, Picken's Waltham. | none; lead caption only |
| Practical Reading | `#thomas-affleck` Thomas Affleck, scientific farmer | no | medium | One person's biography; it introduces the three Affleck entries that follow, not the gallery's 19. | none; lead caption only |
| Newspapers | `#libraries-for-the-masses` Libraries for the masses | yes | high | The heading sounds like a library essay, but the text introduces newspapers as the reading of early Louisiana ("newspapers were readily available, supplying a steady stream of not just news ..."), quoting The Louisiana Journal (1825), which is not pictured. Names none of the gallery's pictures or people. | none; lead caption only (the 1932 newsroom) |
| Louisiana Libraries | `#sherman-librarian` LSU's unlikely librarian | no | high | About Sherman's 1860 book purchase; pairs with `#sherman-books-list`. | none; lead caption only |

Moving these two entries off the wall changes their anchors
(`#forgotten-literature`, `#libraries-for-the-masses`); the cover should
keep them as ids on the intro text.

## Anchors a merge would change

Every picture or book entry above has its own anchor (its `h3` id). A merge
that folds the object into its essay removes these 50 anchors:

`#hume-history-of-england`, `#helvetius-de-l-homme`, `#laussat-memoires`,
`#laussat-bookplate`, `#du-gour-collection`, `#berquin-duvallon-vue`,
`#st-francisville-bookplate`, `#st-francisville-receipt`, `#lavie-catalogue`,
`#mercier-portrait`, `#habitation-saint-ybars`, `#rouquette-portrait`,
`#nouvelle-atala`, `#queyrouze-photograph`, `#queyrouze-vision`,
`#de-la-houssaye-portrait`, `#cable-manuscripts`, `#police-code`,
`#fisher-concessions`, `#testut-vieux-salomon`, `#colored-teachers-journal`,
`#negro-librarian`, `#picken-waltham`, `#young-ladys-guide`,
`#esther-wright-letter`, `#mary-cornelia-wright-list`,
`#pan-gnostics-minute-book`, `#affleck-list`, `#affleck-almanac`,
`#affleck-debows-review`, `#ewell-medical-companion`,
`#marcet-conversations-on-chemistry`, `#abrege-grammaire-espagnole`,
`#cherbonnier-alphabet`, `#granet-latin-grammar`, `#confederate-speller`,
`#louisiana-english-grammar`, `#huey-long-bible-endpapers`,
`#eliza-nicholson`, `#henrietta-brock`, `#mattie-mcgrath`,
`#concordia-eagle`, `#student-journalists`, `#sherman-books-list`,
`#sherman-letter`, `#hill-memorial-library-1902`, `#hill-reading-room`,
`#lyceum-society-notice`, `#alexandria-postcard`, `#camp-claiborne-library`.

The page's own "Index of items" links to galleries only (`#early-days` and
so on), not to these anchors, and no script or link audit in the repo points
at them. A merge script should still keep each old id as an extra anchor on
the merged entry, so shared links keep working.

The gallery lead pictures (`#early-days` uses the Laussat bookplate, the
Newspapers lead is the 1932 newsroom, and so on) repeat entry pictures. A
merge does not touch them.

## Cases to watch

- Laussat's bookplate belongs to two essays. It sits after "A dear and
  faithful companion", but "The Favrot family library" also points to it.
  Merge it with the first, and add a line to the Favrot essay that points to
  it rather than copying the picture.
- Affleck's list is hung after the Affleck biography but described by
  "Agriculture and Southern nationalism", two entries later. Move it to that
  essay, next to DeBow's Review.
- The Colored Teachers' Journal is credited by one essay and named by the
  next. Keep it with "The crusade against black illiteracy", where it hangs.
- "LSU students fight censorship" and the 1932 newsroom photograph are about
  the same paper two years apart. A merge is fine, but the caption should keep
  its date so the picture is not read as the 1934 walkout.

# From Red Stick to River Capital: pairing audit

Page: https://lib.lsu.edu/v2/special/exhibitions/brhistory (read from the live page, 2026-12-11).

This exhibition follows the 1999 case labels closely: each gallery is a run of short essays, each essay followed directly by the pictures it talks about, and an "In the case" list at the end. The order is right, but on the wall every essay hangs as its own text plate and every picture as its own tile, so the object view shows a photograph without the paragraph that explains it. This is the clearest example in batch B of the problem the audit is after, and most pairs are adjacent and named.

Anchors: every entry's anchor is its heading id (for example `#after-the-attack-1862`), and the wall tile links to it through `data-pf-tile`. A merge retires the picture's anchor. No other page in the repository was found linking to these picture anchors.

| Gallery | Text entry | Paired entries | Shape | Confidence | Evidence |
|---|---|---|---|---|---|
| Introduction | `#three-centuries`, `#the-red-stick-1699`, `#the-west-florida-republic`, `#war-and-recovery`, `#in-memoriam`, `#about-the-exhibition`, `#credits` | none | Text with no picture | high | Introductory essays; the only picture is the gallery lead. |
| Native Americans and Colonial Origins | `#the-mounds`, `#the-red-stick`, `#a-british-outpost` | none | Text with no picture | high | No pictures of the mounds, the marker or Fort New Richmond. |
| Native Americans | `#fort-san-carlos` | `#gayosos-land-grant-1797` | 1 text + 1 picture | high | "Louisiana governor Manuel Gayoso de Lemos received one of the two largest land grants". The other grant (Elias Beauregard) is the gallery lead picture. |
| Native Americans | `#the-west-florida-republic-2`, `#in-the-case` | none | Text with no picture | high | |
| River Port | `#floods` | `#convicts-building-a-levee` | 1 text + 1 picture | medium | Text names Rabenhorst's photograph of "convicts repairing the levee"; the picture shown is Lytle's view of convicts building a levee, so the subject matches but not the photographer. |
| River Port | `#steamboat-town` | `#the-j-m-white` | 1 text + 1 picture | medium | Steamboat prosperity; the J. M. White is not named in the essay but its china cup is in the case list. |
| River Port | `#a-deep-water-port`, `#in-the-case-2` | none | Text with no picture | high | |
| Civil War and Aftermath | `#occupation` | `#after-the-attack-1862` | 1 text + 1 picture | high | "An attempt by Confederates to retake Baton Rouge in August 1862 led to devastation in the city." |
| Civil War | `#occupation` | `#baton-rouge-dollar-bill`, `#another-baton-rouge-dollar` | Other: two tiles of one object, no text | low | Both captions read "Baton Rouge One Dollar Bills, 1861 and 1862"; the essay never mentions currency. These two belong together as one two-picture entry whatever happens to the essay. |
| Civil War | `#letters-home`, `#william-h-tunnard` | none | Text with no picture | high | The letter and Tunnard's artifacts are not pictured. |
| Civil War | `#lytles-camera` | `#officers-in-camp`, `#federal-encampment-1862` | 1 text + 2-4 separate pictures | high | "The officer in the rocking chair may be General Christopher C. Auger ... The second photograph, taken in 1862, is of the camp of the 7th Vermont". The text reads the two photographs one after the other. |
| Civil War | `#in-the-case-3` | none | Text with no picture | high | |
| Social History | `#churches` | none | Text with no picture | medium | Names St. Joseph's Catholic Church; the convent tile that follows belongs to the schools text. |
| Social History | `#schools` | `#st-josephs-convent`, `#the-high-school` | 1 text + 2-4 separate pictures | medium | "Early Catholic and private schools" and "Public education"; the pictures are a convent school and the High School, neither named. |
| Social History | `#societies-and-lodges` | `#dance-card-1884`, `#dance-card-the-back`, `#masonic-temple` | 1 text + 2-4 separate pictures | high | "German Benevolent Association" (the dance card, front and back) and "the St. James Lodge (Masonic Lodge)". The two dance-card tiles are one object. |
| Social History | `#firemen` | `#fire-company-notice-1843` | 1 text + 1 picture | high | "forming the Washington Fire Company No. 1"; the notice is that company's. |
| Social History | none | `#playbill-1864` | Picture with no text | medium | Academy Hall playbill; no essay mentions theater. |
| Social History | `#in-the-case-4` | none | Text with no picture | high | |
| Transportation and Progress | `#oil-on-the-river` | `#standard-oils-plant` | 1 text + 1 picture | high | "Standard Oil Company opened its refinery in Baton Rouge". |
| Transportation | `#fresh-water-harbor` | `#greatest-of-fresh-water-harbors` | 1 text + 1 picture | high | "known as the 'greatest of fresh water harbors'"; the picture is that brochure. |
| Transportation | `#railroads` | `#railroad-stock-1867` | 1 text + 1 picture | high | "the Baton Rouge, Grosse Tete, and Opelousas Railroad ... the issuance of stock certificates in 1867". |
| Transportation | `#railroads` or `#paving-the-town` | `#electric-streetcar-1898` | Picture shared by two texts | low | Railroads text never mentions streetcars; "In 1893 a municipal streetcar line circled the town" is in `#paving-the-town`, in the Changing Face gallery. |
| Transportation | `#bridge-and-highway` | none | Text with no picture | high | |
| Transportation | `#taking-to-the-air` | `#aviation-meeting-1911` | 1 text + 1 picture | high | "An invitation to the Grand Aviation Meeting in 1911". |
| Transportation | `#in-the-case-5` | none | Text with no picture | high | |
| Baton Rouge Women | `#the-first-women` | none | Text with no picture | high | |
| Women | `#schooling` | `#female-institute-1837` | 1 text + 1 picture | high | "private female institutes for the well-to-do". |
| Women | `#women-at-lsu` | `#comus-edic` | 1 text + 1 picture | high | "The first musical organization for women students at LSU was the 'Comus Edic'". |
| Women | `#voices-and-pens` | `#orene-muse-billboard` (Other Photographs gallery) | Other: text naming a picture in another gallery | medium | "Orene Muse Huckabay ... radio personality"; the billboard tile sits in Other Photographs with its own long caption. |
| Women | `#in-the-case-6` | none | Text with no picture | high | |
| The Changing Face of Baton Rouge | `#a-town-of-682` | `#plan-of-beauregard-town-1806` | 1 text + 1 picture | high | "By 1805 the city's two oldest subdivisions, 'Spanish Town' and 'Beauregard Town,' had been laid out." |
| Changing Face | `#capital-city`, `#paving-the-town`, `#the-energetic-decades`, `#bust-and-plans`, `#in-the-case-7` | none | Text with no picture | high | |
| African-Americans in Baton Rouge | `#slavery-and-segregation` | `#bill-of-sale-1844`, `#longwood-plantation-advertisement` | 1 text + 2-4 separate pictures | high | "As the hand-written bill of sale shows" and "such as the Longwood Plantation advertisement". |
| African-Americans | `#southern-university` | none | Text with no picture | high | Southern's dining hall is the gallery lead, not an entry. |
| African-Americans | `#integrating-lsu` | `#lora-hinton` | 1 text + 1 picture | high | "Lora O. Hinton, Jr. became the first African-American varsity football letterman". |
| African-Americans | `#leaders-and-voices`, `#in-the-case-8` | none | Text with no picture | high | |
| The Businesses of Baton Rouge | `#madame-legendres-inn` | none | Text with no picture | high | |
| Businesses | `#merchants-and-lawmakers` | `#tunnards-carriage-factory` | 1 text + 1 picture | low | Antebellum merchants; the factory (about 1855) is not named. Do not confuse with `#william-h-tunnard` in Civil War, a different Tunnard. |
| Businesses | `#third-street` | `#sugar-refinery-1901` | 1 text + 1 picture | medium | "In 1900 forty-four cane growers and sugar manufacturers gave their mailing address as Baton Rouge." |
| Businesses | `#standard-oil`, `#a-wider-economy`, `#in-the-case-9` | none | Text with no picture | high | |
| Histories of Baton Rouge | `#river-capital`, `#visitors`, `#boosters`, `#historians`, `#in-the-case-10` | none | Text with no picture | high | The gallery has no picture entries. |
| LSU in Baton Rouge | `#from-pineville-to-baton-rouge` | `#dedicating-the-new-campus`, `#dedication-program-1926` | 1 text + 2-4 separate pictures | high | "Thomas Boyd oversaw the planning and building of the new campus"; the photograph shows Boyd speaking at the 1926 dedication. |
| LSU | `#flagship` | none | Text with no picture | high | |
| LSU | `#tigers` | `#the-new-stadium` | 1 text + 1 picture | medium | Athletics paragraph; the stadium is not named. |
| LSU | `#faculty-writers` | none | Text with no picture | high | |
| LSU | `#hill-memorial-library` | `#hill-memorial-library-1905`, `#lsu-calendar-1913` | 1 text + 2-4 separate pictures | high | "Hill Memorial Library ... originally constructed"; the calendar's cover photo is Hill. |
| LSU | `#in-the-case-11` | none | Text with no picture | high | |
| City Politics | `#town-and-capital`, `#the-bourbons` | none | Text with no picture | high | |
| Politics | `#huey-long` and `#the-capitols` | `#huey-longs-funeral-1935` | Picture shared by two texts | high | Huey Long: "assassinated in 1935". The capitols: "In 1935, its grounds were overwhelmed with flowers following Huey Long's assassination", which is exactly the photograph. |
| Politics | `#earl-and-russell-long` | `#earl-k-long` | 1 text + 1 picture | high | "Earl Long followed in the steps of his older brother." |
| Politics | `#the-capitols` | `#the-capitol-1904` | 1 text + 1 picture | high | Freret's rebuilt Capitol of 1880; the postcard is 1904. |
| Politics | `#in-the-case-12` | none | Text with no picture | high | |
| Other Photographs | none | `#national-cemetery`, `#gas-powered-tractor`, `#cars-on-the-capitol-steps`, `#webb-moss-gin`, `#bus-boycott-1953`, `#orene-muse-billboard`, `#peace-rally-1970`, `#steele-burden`, `#rural-life-museum` | Picture with no text | high | Each caption already carries two or three sentences of its own text. |
| Other Photographs | `#not-pictured` | none | Text with no picture | high | Describes nine photographs that are not shown. |

## Notes for a merge

- Almost every pair is adjacent: essay, then its pictures. A merge script can work by position (text entry followed by picture entries until the next text) and then be checked against this table.
- Exceptions to "by position": the dollar bills follow `#occupation` but are not about it; the streetcar follows `#railroads` but its sentence is in another gallery; the playbill follows `#firemen` but is not about it.
- `#huey-longs-funeral-1935` belongs to two essays that sit two entries apart. Merge it with `#the-capitols`, whose sentence describes the photograph, or put both essays and both pictures in one entry.
- "In the case" lists and "Other Photographs" should not merge.

## Gallery intros

A gallery intro is a first text entry that speaks for the whole gallery and belongs on its cover with a Show more button, instead of hanging as plate 01. No gallery here has its own intro text on the wall today, only a lead picture and caption, so nothing would be duplicated. Source: live page.

Most galleries here open with the first topic of a run of topics (essay, its pictures, the next essay), not with an overview, so fewer qualify than the "first entry with no picture" rule suggests.

| Gallery | First text entry | Gallery intro? | Confidence | Own intro or lead now | Evidence |
|---|---|---|---|---|---|
| Introduction | `#three-centuries` | yes | high | lead only | "explores how Baton Rouge's history has shaped the present-day city"; the other six intro texts can follow under Show more. |
| Native Americans | `#the-mounds` | no | medium | lead only | One topic (the campus mounds), followed by unrelated topics. |
| River Port | `#floods` | no | high | lead only | Paired with `#convicts-building-a-levee`. |
| Civil War | `#occupation` | maybe | medium | lead only | Surveys the whole war in Baton Rouge ("They would stay in Baton Rouge until the end of Reconstruction"), but also describes `#after-the-attack-1862`. |
| Social History | `#churches` | no | medium | lead only | One topic among churches, schools, societies, firemen. |
| Transportation | `#oil-on-the-river` | maybe | medium | lead only | "Baton Rouge has been a port city since its beginning ... the booming commercial and industrial city", then Standard Oil, which `#standard-oils-plant` shows. |
| Women | `#the-first-women` | no | medium | lead only | First in a chronology, not an overview. |
| Changing Face | `#a-town-of-682` | no | high | lead only | Paired with `#plan-of-beauregard-town-1806`. |
| African-Americans | `#slavery-and-segregation` | no | high | lead only | Paired with two documents it names. |
| Businesses | `#madame-legendres-inn` | no | high | lead only | One topic. |
| Histories | `#river-capital` | yes | medium | lead only | Introduces the gallery's theme (the histories of the city) through the book the exhibition is based on; the gallery has no pictures. |
| LSU | `#from-pineville-to-baton-rouge` | no | high | lead only | Paired with two dedication pictures. |
| Politics | `#town-and-capital` | yes | medium | lead only | Overview from incorporation in 1817 to the Bourbons; names no picture. |
| Other Photographs | `#not-pictured` (last) | no | high | lead only | The first entries are pictures; the text is a closing list. |

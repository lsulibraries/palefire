# Palefire

Drupal 11 theme for LSU Libraries (lib.lsu.edu), generated from starterkit
and built on Bootstrap 5.3, Dart Sass and Swup 4. The latest build is live
at https://lib.lsu.edu/v2/special.

- [Build](#build)
- [Deploy](#deploy)
- [Repository layout](#repository-layout)
- [Setup scripts](#setup-scripts)
- [Modular pages](#modular-pages)
- [Landing sections](#landing-sections)
- [Building maps](#building-maps)
- [Tile showcase](#tile-showcase)
- [Events carousel](#events-carousel)
- [Section tabs](#section-tabs)
- [Guide pages](#guide-pages)
- [Exhibition pages](#exhibition-pages)
- [Reading colors and Settings](#reading-colors-and-settings)
- [Header, menu and drawers](#header-menu-and-drawers)
- [Page transitions (Swup 4)](#page-transitions-swup-4)
- [Design conventions](#design-conventions)
- [Changelog](#changelog)

## Build

    npm install          # bootstrap, bootstrap-icons, swup, sass
    npm run build        # build:css + copy:assets
    npm run build:css    # scss/style.scss -> css/style.css (compressed)
    npm run watch        # recompile on save

`node_modules/` is not committed. Production only needs the build output in
the repo: `css/style.css`, `js/vendor/` and `images/bi/`. Commit the rebuilt
`css/style.css` with every SCSS change.

`css/style.css` is one minified line, so a patch hunk for it fails whenever
any other style change is uncommitted. If a patch leaves it out, run
`npm run build:css` after applying.

## Deploy

```sh
git pull
drush cr
```

- Staging (libstage) receives changes downstream from production.
- Drupal config (fields, paragraph types, displays) is changed by hand in the
  production UI or by the [setup scripts](#setup-scripts). This repo never
  exports config YAML.
- `drush cr` also refreshes the CSS/JS cache-busting hashes (below).
- **Font Awesome Pro** is licensed, so it is not in this public repo. It lives
  in the site's `/libraries/fontawesome-pro` (Drupal root, including `svgs/`).
  Templates inline its SVGs with `source('libraries/fontawesome-pro/svgs/…',
  ignore_missing = true)`, so no page loads the FA stylesheet or webfont.
  Only FA 5 names are used. When a change adds an icon, check that its SVG
  exists on production and libstage.

### Cache busting

`palefire_library_info_alter()` (`palefire.theme`) sets each library's
version to a 10-character hash of its files' contents, so a changed file gets
a new URL (`style.css?v=<hash>`, or a new `css_….css` aggregate name) and
unchanged files keep theirs. The versions in `palefire.libraries.yml` are only
labels; don't bump them. Files outside the theme and external URLs keep their
declared versions.

## Repository layout

| Path | What |
| --- | --- |
| `palefire.info.yml` | Regions, global libraries, `core_version_requirement: ^11` |
| `palefire.breakpoints.yml` | Bootstrap 5 breakpoints (sm 576 / md 768 / lg 992 / xl 1200 / xxl 1400) |
| `palefire.theme` | Preprocess functions and helpers (`_palefire_*`) |
| `src/Hook/PalefireHooks.php` | OOP theme hooks: TOC, section anchors, page head, landing bundles |
| `scss/` | `_variables.scss` (brand + Bootstrap overrides), `base/`, `layout/`, `components/` |
| `components/toc/` | Single Directory Component: "On this page" navigation |
| `templates/paragraphs/` | Section and block markup for Modular pages |
| `templates/includes/` | Shared partials: logo, utility panels, landing, Visit strip, map key, building and parish drawings, guide head, request paths |
| `templates/navigation/palefire-modular-toc.html.twig` | The TOC. Keep exactly one copy of this file in the theme; a stray copy elsewhere wins the registry |
| `maps/buildings.yml` | Building map definitions |
| `js/` | Behaviours, one library each, attached only where needed |
| `build/copy-assets.js` | Copies Bootstrap JS, Swup and the Bootstrap Icons the theme uses |
| `scripts/` | One-time `drush php:script` setup and content scripts (below) |
| `patches/` | Patches for review (gitignored) |

## Setup scripts

Run from the Drupal root with
`drush php:script themes/custom/palefire/scripts/<script>`, then `drush cr`.
All setup scripts only add what's missing and are safe to re-run.

| Script | Does |
| --- | --- |
| `palefire_visit_setup.php` | Visit fields on Modular page and the `light-map` section theme |
| `palefire_quick_start_setup.php` | The Quick Start content type and its Path, Stop and Screenshot paragraph types, with help text, and a Quick Start field on the landing heroes and the Section tabs' Tab (`-- apply=1`; without it a dry run). Enable `paragraphs_library` first so shared stops can come from the library. Gives Modular page editors create, edit and delete |
| `palefire_quick_start_import.php` | Copies the theme's three Quick Start Guides into Quick Start nodes, screenshots into Media and shared stops into the Paragraphs Library (`-- apply=1`); `link=1` also points /v2/special, /v2/oralhistory and its Create tab at them. A guide that exists is left alone |
| `palefire_building_map_setup.php` | Building spaces vocabulary, building map paragraph types and fields, missing building/room terms. Re-run after editing `buildings.yml`. `-- cleanup` deletes the old `map_space` type |
| `palefire_edit_form_tidy.php` | Shorter edit forms: Paragraphs fields open collapsed (Edit, Duplicate, Add above, drag to reorder), details groups closed, the Auto / Light / Dark section theme hidden, Layout and section field labels and help rewritten. Dry run unless `-- apply=1`; the dry run also lists fields it leaves alone |
| `palefire_404_preview.php` | Copies the 404 page (/404) to an unpublished /v2/404 so the Palefire 404 page can be previewed. Dry run unless `-- apply=1`; leaves node 6174 unchanged |
| `palefire_landing_hero_setup.php` | `landing_hero` paragraph type |
| `palefire_landing_hero_tiles_setup.php` | Hero tile type, Tiles and Blog categories on Landing hero |
| `palefire_news_events_setup.php` | `news_events` paragraph type (News and events: next events with forecasts, newest blog post, latest Instagram post; needs libcal_gantt for the events and Instagram) and its section on /v2/special after the Landing hero; ticks the hero’s “Contents in the column”. Dry run unless `-- apply=1`; `page=none` creates the type only |
| `palefire_landing_department_setup.php` | `landing_department` type (run after the hero tiles script) |
| `palefire_tile_showcase_setup.php` | `tile_showcase` type, its image styles and responsive image styles |
| `palefire_landing_stacks_setup.php` | `landing_stacks` type (From the stacks): Featured item, Blog categories, LibCal calendar and campus (run after the tile showcase and hero tiles scripts) |
| `palefire_guide_setup.php` | Guide content model: Resource type, guide paragraph types, guide fields (incl. Guide editors) |
| `palefire_louisiana_newspapers_setup.php` | `parish_map`, `parish_entry`, `family_trees` paragraph types |
| `palefire_guide_wysiwyg.php` | Moves existing guides' text to the WYSIWYG format (dry run unless `-- apply=1`) |
| `palefire_exhibit_setup.php` | Exhibition content model: `exhibition` mode, title page fields (incl. the program pages' label, key facts and main button), `exhibit_*` paragraph types, `exhibit_*` image styles, the Sources text style (after the guide setup) |
| `palefire_exhibit_reading_setup.php` | Adds Exhibition: Reading (`exhibit_reading`), a book or article typeset as a cover: Kind, author, title, publisher or journal, details and `field_figure_link`, and allows it in the Image group. Run after `palefire_exhibit_setup.php` and after `field_figure_link` is on Exhibition: Image |
| `palefire_exhibit_aves_lead_captions.php` | Fills the 9 draft AVES lead captions on the existing page (empty ones only; stops on a published page unless `-- force=1`) |
| `palefire_exhibit_aves_update.php` | Brings the live AVES page up to `data/aves.json`: Capital Case names, "Main Library", the 16 images from `Section 4 (additions)`, catalogue lead captions (`-- images="<AVES exhibition 4K folder>"`). Keeps editors' own changes |
| `palefire_exhibit_aves_typos.php` | Corrects 25 typos in the live AVES page (missing spaces and brackets in names, hyphen and dash spacing, Vieillot's dates, Weimar, Chubb), the same as in `data/aves.json`. Exact replacements only; lists any it can't find |
| `palefire_exhibit_aves.php` | Builds AVES as an unpublished exhibition (`-- images="<AVES exhibition 4K folder>" path=/v2/exhibitions/aves`), importing the 4K images into Media |
| `palefire_exhibit_occult.php` | Builds Occult Science and Philosophy in the Renaissance as an unpublished exhibition (`-- images="<Occult Science 4K folder>" path=/v2/exhibitions/occult`), importing its 40 images into Media |
| `palefire_exhibit_mossville.php` | Builds the Mossville History Project oral history exhibition as an unpublished exhibition (`-- images=<2560 px masters> audio=<M4A clips> path=/v2/exhibitions/mossville`), importing its 60 photos into Media and its 70 clips as files. Text in `data/mossville.json` |
| `palefire_exhibit_audubon.php` | Builds John James Audubon in Louisiana as an unpublished exhibition (`-- images=<Audubon 4K folder> path=/v2/exhibitions/audubon`), importing its 93 images into Media |
| `palefire_exhibit_redesign.php` | Builds or updates "A New Look for LSU Libraries", the site redesign before and after, as an exhibition (`-- images=<Redesign screenshots folder> path=/v2/exhibitions/redesign apply=1`; without `apply=1` a dry run). The first run creates it unpublished; later runs rebuild its galleries from `data/redesign.json` in place and replace the screenshots whose files changed. `edition=staff` does the staff page, which adds four staff-only galleries under its own title (`path=/v2/exhibitions/redesign-staff`, access restricted in the UI). Both share the screenshots' media items. Retaking the screenshots: `docs/redesign-screenshots.md` |
| `palefire_exhibit_unionartgallery.php` | Builds "LSU Union Art Gallery: Building Community Through Art, 1964–2016" as an unpublished exhibition (`-- path=/v2/special/exhibitions/unionartgallery`), importing its 91 images into Media from the files already on the server. Text in `data/unionartgallery.json`, with the old pages' encoding fixed. Galleries 2 to 6 are walls |
| `palefire_exhibit_fpoc.php` | Builds "Free People of Color in Louisiana: Revealing an Unknown Past" as an unpublished exhibition (`-- images=<fpoc-web/masters> path=/v2/special/exhibitions/fpoc`), importing its 12 pictures from the LDL collection into Media. Text in `data/fpoc.json`, from the 2015 static pages |
| `palefire_exhibit_natchez.php` | Builds "New from Old Natchez" (2002) as an unpublished exhibition at /v2/special/exhibitions/natchez (`-- images=<natchez-masters>`, dry run unless `apply=1`), importing its 77 pictures into Media. Text and transcriptions in `data/natchez.json`, from the Showcase pages and the 2002 files |
| `palefire_exhibit_sugar.php` | Builds "Sugar at LSU: A Chronology" (1995) as an unpublished exhibition at /v2/special/exhibitions/sugar (`-- images=<sugar-masters>`, dry run unless `apply=1`), importing its 36 pictures into Media. Text in `data/sugar.json`, from the Showcase pages |
| `palefire_exhibit_boycott.php` | Builds "The Baton Rouge Bus Boycott" (1998, revised 2002) as an unpublished oral history exhibition (`-- images=<boycott-web/masters> audio=<boycott-web/audio> path=/v2/oralhistory/exhibitions/boycott`, dry run unless `apply=1`), importing its 28 pictures into Media and its 8 clips with their read-along timings (`data/boycott-vtt/`), and redirecting /v2/special/exhibitions/boycott. Text in `data/boycott.json`, from the Showcase pages and the 2002 static site |
| `palefire_exhibit_british_voices.php` | Builds "British Voices from South Asia" (Hill Memorial Library, 1996) as an unpublished exhibition at /v2/special/exhibitions/british-voices (dry run unless `apply=1`; `-- images=<folder> path=<alias>` optional), importing the 1996 site's 103 pictures into Media from the Showcase pages' own files in `public://inline-images`. Thirteen walls, text and captions in `data/british-voices.json` |
| `palefire_exhibit_brhistory.php` | Builds "From Red Stick to River Capital: Three Centuries of Baton Rouge History" (Hill Memorial Library, 1999) as an unpublished exhibition at /v2/special/exhibitions/brhistory from `data/brhistory.json` (`-- images=<brhistory masters folder>`; dry run unless `apply=1`). |
| `palefire_exhibit_made_in_america.php` | Builds "Made in America: Selected Imprints from 1776–1826" as an unpublished exhibition at /v2/special/exhibitions/made-in-america (`-- images=<made-in-america-web/masters>`, dry run unless `apply=1`), importing its 28 pictures (the 2026 exhibition scans, 2,560px) into Media. Text in `data/made-in-america.json`, from the announcement and the exhibition’s two panels |
| `palefire_exhibit_blue_and_grey.php` | Builds "Blue and Gray for Boys and Girls" (Civil War books for young people from the Williamson Collection, in twelve cases, 1860–2001) as an unpublished exhibition at /v2/special/exhibitions/blue-and-grey (dry run unless `apply=1`; `-- images=<blue-and-grey-web/masters> path=…`), importing its 86 pictures into Media. Text in `data/blue-and-grey.json`, from the online pages and the 2012 label files |
| `palefire_exhibit_louisiana_for_bibliophiles.php` | Builds "Louisiana for Bibliophiles: A History of Reading in the Bayou State" (Hill Memorial Library, 2011) as an unpublished exhibition at /v2/special/exhibitions/louisiana-for-bibliophiles (dry run unless `apply=1`; `-- images=<bibliophiles-masters> path=…`), importing its 74 pictures into Media. Text in `data/louisiana-for-bibliophiles.json`, from the ten old /louisianaforbibliophile pages |
| `palefire_exhibit_woven.php` | Builds "Woven Louisiana History: Acadian Textiles" as an unpublished oral history exhibition at /v2/oralhistory/exhibitions/woven, with a 301 from /v2/special/exhibitions/woven (dry run unless `apply=1`; `-- images=<woven-web/masters> audio=<woven-web/audio>`). Text, transcripts and captions in `data/woven.json`, from /woven/clark and /woven/romero |
| `palefire_exhibit_creole.php` | Builds "Creole Echoes: The Francophone Music and Literature of Nineteenth-Century New Orleans" as an unpublished exhibition (dry run unless `apply=1`; `-- images=<creole-masters> path=/v2/special/exhibitions/creole`), 17 walls of text plates and pictures. Text, captions and lesson plans in `data/creole.json`, from the Showcase pages under /creole |
| `palefire_exhibit_woven_press.php` | Woven Louisiana History: brings a page built before 2026-11-20’s press release round up to date from `data/woven.json` (credit, exhibition note, cover label, the weaving lead, the New York display tile and The Hill Memorial Library Exhibition plate; dry run unless `apply=1`, `-- images=<woven-web/masters>`) |
| `palefire_exhibit_fpoc_leads.php` | Gives Free People of Color in Louisiana’s The Collections, Terminology and Resources galleries their lead pictures from `data/fpoc.json` (`-- images=<fpoc-web/leads>`, dry run unless `apply=1`); fills only an empty lead |
| `palefire_exhibit_lady_history_wall.php` | A Lady in the South: History as a wall of six text plates, each followed by its photographs as titled entries (dry run unless `apply=1`; only while the gallery is still its 13 paragraphs and 21 pictures) |
| `palefire_exhibit_lady_about_wall.php` | A Lady in the South: About the Exhibition as a wall, the two narrators as portrait tiles and In their words and Acknowledgments as text plates, with the 1933 Home Economics Club page as its lead (dry run unless `apply=1`; only while the gallery is still its two portraits and four texts) |
| `palefire_exhibit_walls_and_leads.php` | Walls and leads across the exhibitions: Tiger Stadium’s narrators become entries, ten story galleries become walls, eight picture-less galleries get a lead, and Georgetown 272 and Cooperative Extension open biographies with each clip (dry run unless `apply=1`; fills empty leads only, changes only story galleries) |
| `palefire_exhibit_fpoc_history_walls.php` | Free People of Color in Louisiana: Golden Age, Decline and Civil War and Resources as walls of text plates and documents, from `data/fpoc.json` (dry run unless `apply=1`); only a gallery still built as a story whose text matches the data |
| `palefire_exhibit_fpoc_walls.php` | Free People of Color in Louisiana: The Collections and Terminology become walls of text plates from `data/fpoc.json` (dry run unless `apply=1`); Terminology is split into its opening and three entries only while it is still one text block |
| `palefire_exhibit_fpoc_lead_whole.php` | Free People of Color in Louisiana: unticks “Show whole image” on its galleries, which `palefire_exhibit_fpoc.php` had set on every lead by default, so its walls keep their full-screen leads (dry run unless `apply=1`; a gallery keeps it when `data/fpoc.json` sets `"whole": true`) |
| `palefire_tile_opening_set.php` | Sets Opening exhibition (default `value=random`) on every exhibitions band (a Content section whose cards are all online exhibitions) on /v2/special and /v2/oralhistory. Dry run unless `-- apply=1`; skips a page with a newer draft unless `force=1`. Needs `palefire_tile_opening_field.php` first |
| `palefire_tile_opening_field.php` | Opening exhibition (`field_tile_opening`: first, random, featured) on the Content section, in Section options after the section's snap or height field (an earlier run's field outside the group is moved in). Dry run unless `-- apply=1` |
| `palefire_special_online_carousel.php` | Special Collections’ Online carousel on /v2/special (Tile showcase paragraph 1038): its tiles set to every Special Collections exhibition on Palefire, plus Woven Louisiana History, sorted by Exhibition year, newest first, then by title (dry run unless `apply=1`) |
| `palefire_exhibit_fpoc_links.php` | Free People of Color in Louisiana: puts back each collection’s “In the Louisiana Digital Library” link (58 of 60) and Terminology’s pointer to the Creoles entry in 64 Parishes, from `data/fpoc.json` (dry run unless `apply=1`); a paragraph that has its link is left alone |
| `palefire_exhibit_unionartgallery_wall.php` | Turns the Union Art Gallery page built before 2026-11-09 into walls in place: Studio Art, Louisiana Artists, Interdisciplinary Collaboration, Celebration of Books and Visiting Artists get Display "wall", rebuilt as one entry per image under a heading per show, reusing the page's media. `-- dry-run=1` lists the changes; `nid=` picks the page. A gallery that is already a wall is left alone |
| `palefire_exhibit_rpoe_gumbo_pages.php` | Integrating LSU (RPOE): Kerry Pourciau, Harambe and Alpha Kappa Alpha become their whole 1973 *Gumbo* pages (`data/gumbo/`, 2800 px tall) with a focus box on each photo, and captions crediting and linking the yearbook (the two groups name everyone the yearbook names). A dry run unless `apply=1`; keeps a caption an editor changed. Run after `palefire_exhibit_setup.php` |
| `palefire_exhibit_rpoe_newspaper_pages.php` | Integrating LSU (RPOE): Maxine Crump’s portrait becomes page 418 of the 1965 *Gumbo* (`data/gumbo/`) with a focus box, and *The Daily Reveille*’s November 17, 1972 front page (`data/newspapers/`) joins “SU Students Killed.” With `advocate=1 src=<folder>` it also turns the four *Morning Advocate* crops into their whole front pages; those pages are licensed and wait for permission, so they are not in this repository (`docs/rpoe-advocate-pages.md`). Dry run unless `apply=1`; keeps edited captions; new revision. |
| `palefire_exhibit_replace_image.php` | Swaps an Image media item's file for a new one (`-- media="<media name>" file=<path>`), keeping the item, its alt text and every figure using it. For a better scan found after an exhibition was built |
| `palefire_exhibit_showcase.php` | The Exhibitions page: "showcase" on `field_modular_type`, "Exhibitions showcase" (`field_exhibit_showcase`: Featured, Listed, Not listed) and "Why it is featured" (`field_exhibit_feature_note`) under the physical exhibition note, and the page itself, unpublished, at `/v2/special/exhibitions` if nothing has that address. Run `palefire_exhibit_setup.php` first |
| `palefire_exhibit_showcase_posts.php` | Physical exhibitions on the Exhibitions page: on Article, "On view" (`field_exhibit_on_view`, a date range), "Where" (`field_exhibit_where`) and the two showcase fields, after the category; on Modular page, "Physical exhibition post" (`field_exhibit_physical_post`) and "Showcase category" (`field_showcase_category`), set to the Exhibitions term on every showcase page. Run `palefire_exhibit_showcase.php` first |
| `palefire_exhibit_lead_mirror.php` | "Mirror lead image" (`field_exhibit_lead_mirror`, boolean) on Exhibition: Gallery, its checkbox under "Show whole image" (and in that field's group) |
| `palefire_exhibit_audubon_wall.php` | Sets the already-built Audubon page's Elephant Folio, Octavo Edition and Drawings and Proofs to Display "wall", their sheet sizes, the pairs' "Drawing" / "Proof" captions and the drawings' alignments (empty ones only). Run `palefire_exhibit_setup.php` first |
| `palefire_exhibit_audubon_readings.php` | Turns the Audubon page's Suggested Reading list into readings: Image groups "Selected works" (18 books, 5 articles) and "Fiction" (2 books), linked to their catalog records or articles, and cuts the list from the text. `-- dry-run=1` saves nothing. Run `palefire_exhibit_reading_setup.php` first. Saves a new revision; stops if the gallery already has readings |
| `palefire_section_theme_check.php` | Read-only: lists theme options and each section's saved theme, e.g. `… /special` |
| `palefire_guide_demo.php`, `_research_help.php`, `_special_collections.php`, `_louisiana_newspapers.php` | Each builds one guide as an unpublished page (`-- path=/v2/guides/…`). One-time starting points: they stop if a page with the same title exists and never update one |
| `palefire_guide_parking.php` | Builds both visitor parking guides as unpublished pages, Main Library and Hill Memorial Library (`/v2/guides/parking-main-library`, `/v2/guides/parking-hill-memorial-library`; `-- only=main\|hill`, `main_path=`, `hill_path=`). Skips a guide whose title exists |
| `palefire_guide_special_collections_glossary.php` | Builds the Special Collections Glossary as an unpublished page (`/v2/guides/special-collections-glossary`; `-- path=`), linking to How to Use Special Collections. Stops if the title exists |
| `palefire_guide_faqs_section.php` | Adds "Frequently asked questions" to How to Use Special Collections, before "Get help" (`-- before=`): every Special Collections FAQ, most asked first, through a `[special-collections-faqs]` marker. Content only. Dry run unless `-- apply=1`; stops if the section exists |
| `palefire_guide_special_collections_gaps.php` | Adds to How to Use Special Collections what its LibGuide had and it lacked (`-- page=`). Content only. Dry run unless `-- apply=1`; each change skipped when already made |
| `palefire_guide_related.php` | Adds "Related guides" to the five Special Collections guides, before "Get help" or "Contact a curator": a Resource list linking each related guide by node, unpublished ones left out (`-- only=<title>`). Content only. Dry run unless `-- apply=1`; skips a guide that has the section |
| `palefire_guide_hill_rename.php` | Renames the Hill parking guide "Parking and Travel to Hill Memorial Library": title, intro (if unedited), a new alias `/v2/special/guides/parking-and-travel-hill-memorial-library` (the old one kept), and the Resources that link to it (`-- page=`, `path=`). Dry run unless `-- apply=1`; skips what's done |
| `palefire_guide_parking_travel.php` | Adds "Coming from out of town" (airports, hotels, Baton Rouge) to the Hill parking guide, before "Get help" (`-- page=`, `before=`). Content only. Dry run unless `-- apply=1`; stops if the section exists |
| `palefire_guide_blocks_setup.php` | Guide blocks Flow chart, Status board, Figures and Code (`guide_flow`, `guide_status_board`, `guide_stats`, `guide_code` and their items), allowed in guide sections and Section tabs tabs. Run after `palefire_guide_setup.php` |
| `palefire_guide_ldl_migration.php` | Builds the LDL Quartex Migration status guide as an unpublished page (`/v2/special/guides/ldl-quartex-migration`; `-- path=`), after `palefire_guide_blocks_setup.php`. Unlike the other guide scripts it can be run again: it replaces the intro and sections in a new revision and keeps the publishing state. Dry run unless `-- apply=1`; stops if the page was edited in Drupal (`-- force=1` overrides) or has a newer draft |
| `palefire_special_programs.php` | Builds the Special Collections program pages as unpublished exhibitions: Teaching with Special Collections, Research Grants, Faculty Fellowship and Summer Project (`-- prefix=/v2/special/programs` gives `…/teaching`, `…/research-grants`, `…/faculty-fellowship`, `…/summer-project`). Title page with key facts and an Apply button; galleries for the program, its people, how to apply and questions. Drafted from LSU's announcements, with `[Editor: …]` notes for current terms. No title images yet. Skips a page whose title exists (run `palefire_exhibit_setup.php` first) |
| `palefire_faculty_fellowship_update.php` | Retired 2026-12-02: stops once `/v2/special/programs/faculty-fellowship` leads to the guide below. Brought the old Faculty Fellowship page (`/v2/special/programs/faculty-fellowship`) up to date: the 2026 fellows as entries, the earlier cohorts with the classes they taught, the four-day orientation and what the application asks for. Replaces the intro, key facts, prompt and galleries in a new revision and keeps the title image, button, alias and publishing state. Can be run again. Dry run unless `-- apply=1`; stops if the page has a newer draft or was last saved in Drupal (`force=1` overrides) |
| `palefire_guide_faculty_fellowship.php` | Builds the "Special Collections Faculty Fellowship" guide, unpublished, at `/v2/special/guides/faculty-fellowship`: about (fellows, stipend, first cohort), how the year goes (a flow chart), what fellows get, how to apply with the live status row (`[fellows:apply]`), every past fellow (`[fellows]`), and questions. Dry run unless `-- apply=1`. Once the guide is published, `-- retire=1 apply=1` unpublishes the old program page in a new revision (nothing deleted) and points its alias at the guide |
| `palefire_guide_editing_exhibitions.php` | Builds the "Editing Exhibitions: A Walkthrough" guide for new content editors, unpublished, at `/v2/special/guides/editing-exhibitions`: how an exhibition is put together, creating one, the title page, galleries and their blocks, the Exhibitions page fields, accessibility, and a checklist before publishing, with five highlighted screenshots of the form from `scripts/data/editing-exhibitions/`. Dry run unless `-- apply=1`; later runs replace its sections in a new revision and stop if it was edited in Drupal (`force=1` overrides) |
| `palefire_section_help_text.php` | Rewrites labels and help text on the section and guide block paragraph types (29 types): no "(optional)", typographic quotes, new help where missing or out of date. Run after `palefire_edit_form_tidy.php`. Labels and help only. Dry run unless `-- apply=1`; re-runs change nothing |
| `palefire_modular_help_text.php` | Rewrites the Modular page form's labels and help text (`docs/editing-ui.md`, Help text plan): Mode lists every mode, Title image and Card picture, no mode prefixes or "(optional)", typographic quotes. Labels and help only. Dry run unless `-- apply=1`; re-runs change nothing |
| `palefire_guide_special_programs.php` | Builds three unpublished guides from the exhibition-mode program pages: "Teaching with Special Collections", "Special Collections Research Grants" and "Special Collections Summer Project", at `/v2/special/guides/<slug>`. Each has an about section with figures, a flow chart of how it goes, who can apply and how, and questions; the program pages' open `[Editor: …]` notes stay. `only=<slug>` builds one. Dry run unless `-- apply=1`. Once a guide is published, `-- retire=1 apply=1` unpublishes its old program page in a new revision (nothing deleted), points the old alias at the guide and swaps the old page for the guide in Time in the Archive's tiles on `/v2/special`; an unpublished guide is skipped |
| `palefire_guide_collections.php` | Builds three unpublished guides (LLMVC, Book Collections, University Archives) at `/v2/special/guides/<slug>`: what is in each collection, how to find something, how to see it at Hill or get a copy. Copies each collection page's pictures. `swap=1 apply=1` puts the published guides in Yours to Explore in place of the collection pages, which stay. Dry run unless `apply=1`. |
| `palefire_special_programs_section.php` | Adds "Time in the Archive" (Teaching & Research) to `/v2/special` after "Off the Walls, Online": a Ledger Tile showcase of the four program pages, and the `ledger` Layout value if missing. Dry run unless `-- apply=1`; stops if a program page is unpublished (`force=1` overrides), the section exists, or the page has a pending draft |
| `palefire_special_section_order.php` | Reorders `/v2/special`: What Hill Holds, Off the Walls, Online, Time in the Archive, Faculty Fellows, Written at Hill, Beyond the Basics. Only those six move, within the places they hold; the hero and anything else stay put. Dry run unless `-- apply=1`; stops if one is missing or on the page twice, or the page has a pending draft |
| `palefire_special_collections_pages.php` | Builds two unpublished collection pages in exhibition mode: Louisiana and Lower Mississippi Valley Collections (`/v2/special/llmvc`) and Book Collections (`/v2/special/bookcollections`), from the old site's 2023 pages. Title page with key facts and a Search the collections button; galleries per part of the collection, one entry per named book collection with the old tile anchors. `-- images=<folder>` imports the ten LDL images (`collections-images`); `only=llmvc|books` builds one. Skips a page whose title exists |
| `palefire_special_collections_section.php` | Adds "What Hill Holds" (Collections) to `/v2/special` before "Beyond the Basics": a Ledger Tile showcase of LLMVC, Book Collections, University Archives and Oral History. Dry run unless `-- apply=1`; stops if a collection page is unpublished (`force=1` overrides), the section exists, or the page has a pending draft |
| `palefire_special_collections_leads.php` | Adds a lead image to every gallery on the two collection pages that has none (5 on LLMVC, 6 on Book Collections), from `data/special-collections-leads.json` (file, caption, alt per gallery anchor) and `-- images=<folder>`. Dry run unless `apply=1`; never replaces an existing lead; stops on a pending draft |
| `palefire_special_collections_old_links.php` | Removes the links to old /special pages (Manuscript Subject Guides, Tips for Finding Books, the Audubon Day link) from the two collection pages. Dry run unless `-- apply=1`; only the exact text the pages script wrote |
| `palefire_ask_section.php` | Adds "Ask Special Collections" to `/v2/special` before the stacks (`-- after=<title>` to place it): a Tile showcase in the Ask layout (Special Collections FAQs beside a question form), and the `ask` Layout value if missing. The dry run lists the FAQ tiles it would show. Dry run unless `-- apply=1`; stops if the section exists or the page has a pending draft |
| `palefire_staff_setup.php` | Staff directory and profiles: the View `palefire_staff` (`/v2/staff`, `/v2/staff/%`; the theme prints both, `src/StaffDirectory.php`), the "Who to ask" section (`staff_contacts`, rows `staff_contact`: Topic + Person) and the `pf_staff_thumb` / `pf_staff_portrait` image styles (`-- staff=<type>`, default `staff`). Run after the tile showcase scripts |
| `palefire_staff_contacts_section.php` | Adds "Who to ask" to `/v2/special` after "Ask Special Collections" (`-- after=`): six topics, each person found by Job title (a topic with no single match is listed and left out), linked to `/v2/staff?department=special-collections`. Dry run unless `-- apply=1`; stops if the section exists or the page has a pending draft |
| `palefire_section_tabs_special.php` | Adds "Plan your time at Hill" to `/v2/special` after the hero: Section tabs Visit (the Reading Room steps and the copy option), Study (the Quiet Study room) and Ask us (the page's Ask Special Collections showcase, copied in without its title; the old section comes off the page; `-- keep-ask=1` leaves it). Dry run unless `-- apply=1`; stops if the page already has Section tabs or a newer draft |
| `palefire_section_tabs_study_facts.php` | The Study tab on `/v2/special`: drops the opening sentence and the link line (the room photo links instead) and leads with three facts, a row under the photo. Only while the text is still what `palefire_section_tabs_special.php` or this script's first version wrote; dry run unless `-- apply=1` |
| `palefire_glossary_setup.php` | Glossary vocabulary (`glossary`: Name, Description as the definition, Other forms `field_glossary_forms`) for the tap-to-define terms in guide text. `-- import=1` lists the Special Collections Glossary guide's terms not yet in it; add `apply=1` to create them |
| `palefire_section_tabs_setup.php` | Section tabs: the `section_tabs` section (shared section fields, Eyebrow, Lede, Link, Tabs) and `section_tab` (Label, Icon, Link name, and Content: the guide section's blocks plus the Tile showcase). `section_tabs` is allowed wherever `bento_search` is. Run after `palefire_guide_setup.php` |
| `palefire_modular_setup.php` | Legacy: only for sites **without** palefire_modular; exits otherwise |
| `palefire_modular_setup_undo.php` | Removes what a partial legacy run left on a palefire_modular site |

## Modular pages

Any paragraph type with `field_section_title` in `field_sections` on a
`modular_page` node becomes a `<section>` with an H2, a stable anchor and a TOC
entry. `<html data-pf-mode="…">` carries the page's Type (`guide`, `landing`…).

### Page head

`page.html.twig` prints `<header class="pf-modular__head">` above the first
section: the breadcrumb (styled like the TOC, `.pf-breadcrumb--modular`) and
the node title as the only `<h1>` (a placed Page title block is emptied on
Modular pages). When a landing opens the page, the landing prints the `<h1>`
and its own breadcrumb bar instead (`PalefireHooks::titleLandingUuid()`,
`crumbInLanding()`). The `<h1>` uses `$pf-display-weight` (600).

### Table of contents

- From lg, guides keep the TOC as a sticky sidebar; every other mode shows it as
  the **reading rail** (below). Below lg a list-icon button opens it as an
  offcanvas (`<html data-pf-panel="toc">` gives it the drawers' backdrop).
- Its visible title is "Table of contents", a plain label that names the
  `<nav>`.
- **Reading rail** (lg and up, not on guides, `_toc-rail.scss`): the same
  `<nav>` as a 1px hairline at the page edge, one segment per section, as long as
  the section, filled as far as the activation line has read into it. The
  column closes and backgrounds run to the edge. Hover, focus or a first tap
  opens the **index panel** beside it: every section on an even row, a visual
  copy of the links (`aria-hidden`; the rail's links stay the nav), where a
  segment and its row light together. Esc or following a link closes it. With
  the panel closed, the current name shows by itself only while its heading rises from the activation line to 45% of
  the screen (`PEEK_END`), fading as it goes. When the segments can't
  all be 24px tall, it switches to even ticks (`.pf-toc--ticks`). It is set by
  `.pf-modular--toc-rail` (`page.html.twig`), which is left off when the
  sidebar region holds other blocks: the sidebar stays then.
- **Listing:** sections, plus h3s on modes in the block's "Include h3
  sub-links" setting (`deep_modes`, default `guide`); elsewhere only
  `[data-toc]`. Attributes: `data-toc`, `data-toc-label` (short link text),
  `data-toc-detail` (extra screen-reader text), `data-toc-passive` (listed,
  not scroll-highlighted), `data-toc-skip` (area left out). A component that
  renders late dispatches a bubbling `palefire:tocrefresh` to rebuild its
  section's sub-list.
- **Landings:** `PalefireHooks::heroTocIds()` adds Home (`#home`, with
  "Landing" and "Quick guide" sub-links on the hero) and Map (`#map`). A page
  whose only section is its landing gets the TOC from `landing_toc`.
- **Active section:** switches when a section reaches three-quarters down the
  screen (`ACTIVATION_LINE`, `js/modular-toc.js`). The gold bar covers only the
  active link. On guides the current heading lights up with it
  (`.is-toc-current`).
- **Jumps:** `Drupal.palefireGlide()` (`palefire.js`), an eased 600–1100ms
  glide, interruptible, instant under reduced motion. Clicks update the hash
  with `replaceState` (no history entries); the first link and "Back to top"
  go to the very top and clear the hash. Focus moves to the target heading.

### Backgrounds and glass

Section backgrounds (`field_section_bg`) and landing videos bleed under the
sidebar and the top bar, which are frosted glass. `palefireBleedOffset`
(`palefire.js`) measures the reach. Glass tokens: `$pf-glass-blur`,
`$pf-glass-saturate`, `$pf-header-bg-alpha`, and `sidebar-bg` in
`_modular-tokens.scss`. `prefers-reduced-transparency`, `prefers-contrast: more`
and the matching Settings switches make the chrome solid (`pf-solid-chrome`
mixin).

### Scroll snap and motion

- `field_full_page` / `field_section_snap` turn snapping on, md and up only
  (`$pf-snap-breakpoint`). With proximity snapping the snap point is a 1px
  marker at each section's top, so tall sections scroll freely.
- `js/section-reveal.js` slides section H2s in as they enter the view (not on
  guides). Where scroll-driven animations work it hands the slide to CSS
  (`.pf-reveal--scroll`, `animation-timeline: view()`), tied to the scroll;
  elsewhere it plays once. Off with reduced motion.
- Images in content shrink to their column (`max-width: 100%`) and keep
  their width/height attributes.

## Landing sections

Three paragraph types share one markup, `templates/includes/landing.html.twig`,
listed in `PalefireHooks::LANDING_BUNDLES`:

| Type | Use |
| --- | --- |
| `bento_search` | The original landing with a Bento search form (retired, still renders) |
| `landing_hero` | Special Collections hero: lead panel, tiles, Quick Guide, map, Visit strip |
| `landing_department` | Bento-style landing with the hero's tile accordion (Oral History) |

"Bento" was the prototype name. The theme's classes, JS and SCSS say
"landing" (`.pf-landing*`, `landing-video.js`, `_landing*.scss`), while Drupal
machine names keep `bento` (`bento_search`, `field_bento_map`,
`field_bento_hide_lead`, `palefire_preprocess_paragraph__bento_search()`). The
real search still goes to `https://lib.lsu.edu/bento` with
`search_api_fulltext_bento`.

### Fields

Visit fields on `node.modular_page` (all optional; hide them in the node's view
display, the landing prints them):

| Field | Type | Used for |
| --- | --- | --- |
| `field_intro` | Text (formatted, long) | Intro in the lead panel |
| `field_hours_location` | List: LibCal location ID | Status line, week hours, hero's "Open now" line |
| `field_location_name` | Text (plain) | Visit heading |
| `field_location_query` | Text (plain) | Google Maps link and embed |
| `field_location_display` | List: `link` / `embed` | Link only, or link + mini map |

LibCal IDs: `241` (LibCal's "LSU Library", shown as Main Library) and `236`
(Hill Memorial Library). /v2/special should use 236.

On the paragraphs:

| Field | On | Notes |
| --- | --- | --- |
| `field_bento_hide_lead` | Bento search, Landing hero | "Hide lead panel": open on the map alone (only when there is a map) |
| `field_hero_tiles` | Landing hero, Landing department | Up to three Hero tiles (Modular page, optional label and dates). Image: the page's Image Cover, else its landing poster |
| `field_landing_blog_category` | Landing hero | Article Categories; shows the newest article in any of them |
| `field_quick_guide_title`, `_intro`, `_link` | Landing hero | Quick Guide heading, intro and "See full guide" link; empty keeps the default text |

### What the hero shows

- **Bar:** breadcrumb, "Sign in" (Aeon, new tab; the icon alone on phones)
  and the background-video button, sticky under the header for the whole
  landing.
- **Cover** (`.pf-landing--cover`, `.pf-landing__lead--hero`): the video is
  a band behind the title, intro and search, washed into the page color
  like an exhibition cover (solid at its foot, from the left under the
  text), fading into the wash as it scrolls up (scroll-driven; off with
  reduced motion). No glass panel and no snap: the page scrolls on through
  the map in one flow. Title with the intro under it (keep the intro to a
  sentence or two), a 4rem
  search field with an accent-filled Search button and suggested searches
  under it (the optional Landing hero field `field_search_suggestions`, Text
  (plain), any number of values; without it, built-in ones), then At a
  glance (`.pf-today`): today's hours (`js/visit-hours.js`), Next
  event (`js/hero-event.js`, from the events carousel's or From the stacks'
  calendar; "No upcoming events" when there are none), the exhibitions on
  view, and the latest blog post. Every cell is a label, one value line and
  one muted line; four across when the panel is 64rem wide, two by two from
  30rem, stacked below. The Quick Guide follows.
- **Quick Guide:** the request paths from
  `includes/guide-request-paths.html.twig`, shared with the full guide: three
  options A, B, C, each a line of stops. Edit the stops there and both pages
  change. "See full guide" under them. The space around its star rule is
  tighter in the hero, so the guide follows At a glance closely.
- **Map and Visit strip:** the building map with its key and the Visit strip
  (`includes/visit-strip.html.twig`) in one glass panel.
- **On view** (`.pf-landing__onview`): under the map, so the galleries come
  before what's in them. The tile accordion (`includes/landing-exhibits.html.twig`;
  `js/exhibit-rotate.js` crossfades multi-image tiles with a pause button) on
  the Visit panel's glass.

### Background video

`js/landing-video.js`. With two or more videos, two `<video>` layers
crossfade so there is never black between clips (`--pf-landing-fade` and
`FADE_MS`, keep equal). The button pauses/plays both, shows a progress line and
pauses the clip off screen. The video layer is fixed to the viewport and
clipped at the section's foot; on the hero it is the cover band instead
(absolute, watched itself for off screen). Reduced motion and Settings > Pause background
videos start it paused.

### Lead → map

Not on the hero (its cover scrolls on in one flow). Other landings with a
lead and a map:

- `js/landing-snap.js`: from md, a wheel/key step down from the lead's end
  glides to the map and back up. A lead taller than the window scrolls freely
  until its end is halfway up the window. Touch and phones are left to the
  browser.

### "Light, dark at the map"

The `light-map` section theme (added by `palefire_visit_setup.php`) starts
light; when the map comes into view, `building-map.js` adds `.is-map-dark` and
`data-bs-theme="dark"` and sends `palefire:mapview`, and the header and sidebar
follow. It waits for the first scroll, so a page never flashes dark on load.
If a page is dark from the top, check the saved theme with
`palefire_section_theme_check.php`.

## Building maps

A landing shows a floor map through `field_bento_map` → `building_map`.
Each building is one drawing (`templates/includes/*-map.svg.twig`) plus an
entry in `maps/buildings.yml` (label, heading, include, rooms with floor,
`legend` icons). Content lives in the **Building spaces** taxonomy: one term
per building (its description is the note above the legend) with a child term
per room (tooltip, access, optional link). Unpublish a room to draw it as
plain floor.

- **Paragraph fields:** building, Intro (`field_map_intro`, the summary under
  the heading), Room overrides (one room's tooltip/access/link on this page),
  You are here (`field_map_here`: arrow, "Here" badge,
  `aria-current="location"`).
- **To add a building:** drawing under `templates/includes/`, entry in
  `buildings.yml`, re-run `palefire_building_map_setup.php`.
- **Behaviour** (`js/building-map.js`, `_building-map.scss`): rooms light at
  once on hover; the tooltip waits `--pf-map-tip-delay` (1.75s), or opens at
  once on focus or tap. Rooms with links are links, others are buttons, and
  tooltips reach screen readers via `aria-describedby`. The outlines trace and
  rooms fade in the first time a quarter of the map is in view
  (`SETTINGS.duration`, `stagger`, `reveal*`; `--pf-map-reveal-*`).
  Appointment rooms get a broken hatch. Legend swatches follow the map's hatch
  at any size (`--pf-map-hatch-*`).
- **Room photos** (landing, dark swatches): while a room is lit, its photo
  (the room term's Media, in `pf_location_backdrop`, as `data-map-photo` on
  its tooltip source) fills the map's background in colour, darkened by the
  room pages' 87% veil, with the floors frosted over it. The swap waits the
  tooltip's delay and crossfades (`--pf-map-photo-fade`, .7s; none with
  reduced motion). Photos load only when their room is first lit. Tooltips
  no longer carry a photo.
- **Resting photo**: the building's own term (map key = the building alone,
  e.g. `hill_memorial`) may have a Photo too (`map.photo`, as
  `data-map-rest-photo` on `.pf-map`, landing only). It shows, veiled and
  frosted, while no room is lit; a lit room's photo crossfades over it and
  back. Fetched after the page's load event once the map is within a screen
  of the window. To reuse a room's picture, pick the same media item.
- On the cover landings the photo layer runs out over the `--pf-hero-gap`
  above the section's index rule and before Hours and directions, fading
  only across those gaps.
- "Legend & spaces" is a `<details>` that opens like the guide accordions.
- The map heading is an h2 on the hero, h3 elsewhere; it carries `data-toc`.

## Tile showcase

`tile_showcase` (How-to guides, Collections, Specializations): the section
fields plus `field_tile_layout` (`stagger` / `grid` / `index`) and
`field_tiles` (Tile nodes or Modular pages, read by `_palefire_node_card()`).
`index` is a numbered list with no pictures. `masonry` has a Grid / List
switch (its Masonry view was removed 2026-10-30) (`js/tile-views.js`, remembered per browser); Grid is the
default and shows the label under the picture. With one to four cards, five
across, Grid's first card leads, wide enough to fill the row (so put the
guide to start with first); five or more stay even. Each card: the title (h3), the
cover (a Tile's Tile Cover; a Modular page's Image cover or landing poster)
through the
`tile_showcase_portrait`/`_landscape` responsive styles, its Category terms as
the label, and its link. Layouts use container queries; the staggered row is a
swipeable strip under 60rem, with an indicator light per card under it where
the browser has CSS scroll markers (Chrome 135+; the Section tabs' lights, the
one in view lit; tap or Tab to them to jump), else its thin scrollbar.
`js/tile-reveal.js` animates cards in on scroll
(nothing hidden without JS or with reduced motion). A scrim keeps white titles
at 4.5:1 on any image. A card with no cover draws its page instead, as a
desktop shows it (the "On this page" rail, then the title, intro and first
sections; `_palefire_page_outline()`), lying at an angle and blurred, in the
reading swatch's colors.

## From the stacks

`landing_stacks` (`paragraph--landing-stacks.html.twig`, `_stacks.scss`): the
section fields plus the Featured item (`field_tiles`; the first Tile or
Modular page shows, with its cover, title, Category terms and intro), Blog
categories (`field_landing_blog_category`; the newest three articles) and
the events list's LibCal calendar and campus (`field_stacks_calendar`,
`field_stacks_campus`). `js/upcoming.js` lists the next three timed events at
that campus from the events carousel's feed, reading up to three two-week
windows (the feed drops its campus filter after the first, so events are
matched by `campusId`), and only once the list is near the window. With no
events it says so. Its calendar also feeds the hero's Next event cell, so the
events carousel can come off the page.

## Events carousel

`_events-carousel.scss` restyles the `libcal_gantt_carousel` block in the
Swiss style, theme CSS only (colors through its `--ldc-*` properties, every
selector under `.pf-events-carousel`). Day strip with an accent bar, square
prev/next buttons, ruled hours and event lists, image cards with events over a
gradient, and the module's "On this day" fact as a muted footnote.
`section-reveal.js` reveals its parts in sequence. The next three timed events
are listed in the TOC through `palefire:tocrefresh`.

## Section tabs

`section_tabs` (`paragraph--section-tabs.html.twig`, `_section-tabs.scss`,
`js/section-tabs.js`; made by `scripts/palefire_section_tabs_setup.php`): a
few ways in, one panel at a time, such as the Special Collections homepage's
Visit / Study / Ask us. The section fields, Eyebrow, Lede and Link, then
Tabs (`field_tabs`), each a `section_tab`:

| Field | What |
| --- | --- |
| `field_tab_label` | Label, one or two short words ("Visit", "Study", "Ask us") |
| `field_tab_icon` | A Font Awesome 5 name ("landmark"; "duotone/landmark" for another style; solid by default), inlined from `/libraries/fontawesome-pro/svgs`. Check it exists on production and libstage |
| `field_tab_anchor` | Link name (optional): `/v2/special#visit` opens the tab. Defaults to the label as an id |
| `field_guide_blocks` | Content: text, resource lists, accordions, librarian cards, videos, or a Tile showcase (its Ask layout for the question form) |

**The look.** One physical control on the flat page, in the manner of
premium audio hardware: small tracked capitals printed above, an inset track
holding a raised key that slides between carved icons, and an indicator
light under each slot. Track, key and page are one material (the page
color), shaped only by shading lit from the upper left. Only the indicator
lights (the swatch's highlight); the key's icon and the labels are ink.
The panels below stay flat Swiss. **Use one per page at most, and never put
relief on cards or buttons.** The relief colors come from each reading
swatch (`pf-relief()` in `_reading-themes.scss`, as `--pf-g-relief-*`), with
hand-tuned values for Twilight and Night in `$pf-relief-tune`; inactive
labels are the muted text dimmed toward the page at 5:1. High contrast and
forced colors flatten it to outlines.

**Behaviour.** ARIA tabs: arrow keys, Home and End select; Tab moves into
the panel. The key can also be dragged and snaps to the nearest slot
(tapping and the keys do everything, WCAG 2.5.7). The panels follow the
key: the old one leaves the way it left, the new one comes in from the side
it travels toward, then its parts rise one after another (60ms apart; an
Ask section keeps its own reveal). A panel's id opens it from a link, on
arrival and on hashchange, and so does a link to anything inside it
(`#ask-question`, a TOC sub-link), before the browser or Swup scrolls;
choosing a tab writes its id to the address with `replaceState`. Find in
page opens a hidden panel where `hidden="until-found"` is supported.
Where the browser can vibrate (Android, not iOS), choosing a tab gives a
10ms tap and a dragged key a 5ms tick at each slot, like a detent; links
and Find never do. Reduce motion (OS or Settings) switches everything at
once, without haptics. Without JS every panel
shows under its own heading.

**Set up.** Run `palefire_section_tabs_setup.php`, then
`palefire_section_tabs_special.php` (dry run, then `-- apply=1`) to build
`/v2/special`'s, and `drush cr`. Or add a Section tabs section and its tabs
by hand. For `/v2/special`: Visit
(`landmark`), Study (`book-reader`), Ask us (`comments`, holding the Ask
Special Collections Tile showcase), and take the Quick Guide's and the old
Ask section's places so nothing shows twice.

## Glossary terms

The first use of a Glossary term in a guide text block (guides, exhibitions,
Section tabs) is a button in the sentence, with a dotted underline, that
opens a small card: the term, its definition and "Glossary →" to the
Special Collections Glossary guide (when `/v2/guides/special-collections-glossary`
exists). Native popovers (`popovertarget`): keyboard, Escape and tapping
elsewhere come from the browser, one card open at a time. The card sits
under the word with CSS anchor positioning (`position-area`, sliding aside
near a window edge, above with no room below) where supported, and
`js/glossary.js` places it elsewhere.

- Terms: the `glossary` vocabulary (`scripts/palefire_glossary_setup.php`).
  Name as it reads in text, Description as the definition (one or two
  sentences; tags are dropped on the card, cut at 320 characters), Other
  forms for variants. A plain plural matches without one. Unpublished terms
  are ignored.
- Marking: `src/GlossaryTerms.php`, a `#post_render` on the text
  (`palefire_preprocess_paragraph__guide_text()`): whole words, longest form
  first, any capitals, each term once per block. Never inside a link,
  heading, button, code, citation, figure caption or abbreviation, nor in a
  Sources list or a transcription. Cached with the text; any Glossary
  change clears it (`taxonomy_term_list:glossary`).
- Styles: `_glossary.scss`. No relief: the card is the page's surface with a
  hairline and a soft shadow.

## Guide pages

A Modular page with **Type = guide** (`field_modular_type`) holds a whole
research guide on one page: every LibGuide tab becomes a section, every box a
block, and "On this page" lists each block heading (h3), replacing the tab
menu.

### Set up (production, once)

```bash
drush php:script themes/custom/palefire/scripts/palefire_guide_setup.php
drush cr
```

The script finds the Staff type and Subjects vocabulary by name; if unsure it
lists candidates (re-run with `-- staff=<type> vocab=<vocabulary>`). It never
changes an existing view display. Then:

- **Permissions:** give guide editors "Resource: Create new content" and "Edit
  any content".
- **Text format:** guide text uses WYSIWYG, which must allow `<table>`,
  `<caption>`, `<th scope>`, `<h4>`, `<ol>`, `<ul>`, `<code>` and `<a href>`.
  The guide scripts stop if there is no WYSIWYG format (`-- format=<name>`
  picks another).
- **Guide card:** check Staff > Manage display > Guide card.

### Content model

`node.modular_page` guide fields (printed in the page head by
`PalefireHooks::guideHead()` / `includes/guide-head.html.twig`, hidden in the
node display):

| Field | Type | Used for |
| --- | --- | --- |
| `field_modular_type` | existing | `guide` turns on guide mode |
| `field_intro` | existing | The lede under the `<h1>` |
| `field_guide_owner` | Entity reference → Staff | "Guide by" |
| `field_guide_editors` | Entity reference → Staff, unlimited | "Edited by A, B and C" (owner and inaccessible pages skipped) |
| `field_guide_subjects` | Entity reference → Subjects | Subject tags |
| `field_guide_source` | Link | The LibGuide it replaces (not shown) |

**Resource** (`node.resource`): one link, database, book or tool shared by
every guide that lists it. Its own page is `noindex`.

| Field | Type | Notes |
| --- | --- | --- |
| `title` | | Link text |
| `field_resource_link` | Link | Plain address |
| `field_resource_proxy` | Boolean | "Requires LSU login": adds the libezp prefix (`PALEFIRE_PROXY_PREFIX`) |
| `field_resource_type` | List | Picks the icon (`PALEFIRE_RESOURCE_ICONS`) |
| `field_resource_citation` | Text | Line under the title |
| `field_resource_desc` | Long text (plain) | One or two sentences |
| `field_resource_labels` | Text, up to 3 | Free, Paid, Online… |

Paragraph types:

| Type | Fields |
| --- | --- |
| `guide_section` | Shared section fields + `field_guide_blocks` (no snap/height fields; its template must not extend `paragraph.html.twig`) |
| `guide_text` | `field_block_title`, `field_block_body`, `field_text_style` (plain / callout) |
| `resource_list` | `field_block_title`, `field_block_intro`, `field_resources` |
| `guide_accordion` / `accordion_item` | Block title and intro / item title, body, resources |
| `librarian_card` | `field_block_title`, `field_librarian` (→ Staff) |
| `guide_video` | `field_block_title`, `field_video` (Remote video; player loads only on Play, nocookie/`dnt=1`) |
| `guide_flow` / `guide_flow_step` | Heading, intro, steps, caption / title, note, kind (step, start or end, question, a person), group label, arrow label, and a branch's title, label, note and tone |
| `guide_status_board` / `guide_status_item` | Heading, intro, items / status (Done, Running, Needs attention, Not started), title, note |
| `guide_stats` / `guide_stat` | Heading, intro, figures / value, label |
| `guide_code` | Heading, code (plain text, kept as typed), caption |
| `exhibit_gallery` (Image group) | As in exhibitions (below), once ticked in `field_guide_blocks` by hand. In a guide it brings its own lightbox (`palefire/guide-gallery`) |
| `parish_map` / `parish_entry` / `family_trees` | Louisiana Newspapers only (below) |

View modes: `node.guide_item` (Resource in a list) and `node.guide_card`
(Staff).

### Writing a guide

- One section per LibGuide tab; subpages become blocks.
- Block headings are h3 and appear in the TOC. Inside a block use
  **Heading 4**. Accordion contents are not listed.
- Add Resources first, then pick them by title. Paste the plain address and
  tick "Requires LSU login" instead of a libezp link.
- A paragraph that is only `[request-paths]` draws the Special Collections
  request diagram after the block's text. Its stops, "how" text and
  screenshots live in `templates/includes/guide-request-paths.html.twig`.
- A bulleted list with a nested list is drawn as a decision tree.
- Numbered lists become steps; a leading **bold** phrase is the step's title.
- No "Next / Previous" text: the TOC does navigation.
- **Flow chart, Status board, Figures and Code need no code to edit:** each is a
  form, with the WYSIWYG editor for notes and captions. A flow chart is a main
  line whose steps can each branch once to one side; the theme draws the boxes
  and arrows. It can't draw a chart that loops or joins back up.

### Look and behaviour

- Styles in `_guide.scss`, colors from the reading-color tokens (`--pf-g-*`)
  and `--bs-*`; no literal colors.
- Accordions are native `<details>` and open with a staggered fade
  (`palefireAccordionSequence`).
- Tables scroll inside their block on narrow screens. Icons are inline
  Bootstrap Icons SVGs.
- Settings > Reader font for guides switches guides to a system book serif.
- Keep the class names (`.pf-resource`, `.pf-accordion__*`,
  `.pf-guide-block__title`, `.pf-label`) stable: a LibGuides group stylesheet
  is meant to reuse `_guide.scss`.

### The guides

- **Systematic Reviews** (`palefire_guide_demo.php`): the first, demo guide.
- **How to Request Research Help** (`palefire_guide_research_help.php`): from
  lib.lsu.edu/llms.txt, with `[Editor: …]` notes to fill before publishing.
- **How to Use Special Collections** (`palefire_guide_special_collections.php`):
  requesting and visiting (request paths), finding aids, collection types and
  Ask Us. The Ask Us example uses an invented collection on purpose.
  - **Request paths** (`guide-request-paths.html.twig`, also in the landing's
    Quick Guide): a stop with `detail` has a dotted-underlined label that opens
    a native popover (no script) with a sentence or two and, with `shots`,
    screenshots from `images/guides/special-collections/` (WebP, lazy, width
    and height set, so they load only when opened). Esc, the close button or a
    click outside closes it; focus returns to the label. Screenshots come from
    the unpublished "How to Request Materials" and "How to Submit a
    Duplication Request" LibGuide pages (September 2026), cropped to the part
    that matters. Replace a file under the same name when the catalog or
    request system changes.
- **Ordering Copies from Special Collections**: merged into How to Use Special
  Collections in November 2026 (`palefire_guide_merge_duplication.php`). Its
  Prices (now "Copy prices", `#copy-prices`), Copyright and Citing sections
  are in that guide and its build script; `/v2/special/guides/duplication`
  opens the merged guide.
- **Palefire Redesign Project** (`palefire_guide_palefire_redesign.php`): the
  project record for the whole redesign, with workstreams, analytics,
  decisions, open questions and a Day by day log. Like the LDL guide, the
  script is its source: change the text there, pull, and run it again. Add a
  day's entry under Day by day as the work moves.
- **LDL Quartex Migration** (`palefire_guide_ldl_migration.php`): the living
  status of the Louisiana Digital Library's move to Quartex, for the migration
  team. The script is its source: change the text there, pull, and run it
  again. Its Scope and Operator sections name servers and internal paths, so
  review them before publishing.
- **Louisiana Newspapers** (`palefire_guide_louisiana_newspapers.php`, after
  `palefire_louisiana_newspapers_setup.php`): the LibGuide word for word, with
  a clickable map of the 64 parishes.
  - **Parish map** (`js/parish-map.js`, `_parish-map.scss`): one Parish item per
    parish with three WYSIWYG fields; each panel is a `<template>` until
    chosen. Map, Parish menu and list stay in step; list and map light each
    other on hover. The URL keeps the parish (`#parish-orleans`). Side by
    side, the map sticks `--pf-parishes-stick-gap` (2–5rem, by window height)
    under the header and shrinks to fit short windows. In the panel, a linked
    entry's description is muted and a size smaller than its title.
  - **Family trees** are never typed in: `_palefire_newspaper_trees()` reads
    the newspaper records with one database query (any bundle with
    `field_louisiana_parish` and `field_record_url`), and logs and skips on
    failure. The **Family trees** block searches and filters them
    (`js/family-trees.js`).
  - **Tree viewer** (`js/family-tree-viewer.js`): a tree link opens a
    full-screen `<dialog>` that draws the page's JointJS JSON as SVG (JointJS
    is not loaded). Shareable `?tree=<page name>` links; Back closes it.
    Modified clicks and pages without a diagram fall through to the old page.

### Move existing guides to WYSIWYG

```bash
drush php:script themes/custom/palefire/scripts/palefire_guide_wysiwyg.php
drush php:script themes/custom/palefire/scripts/palefire_guide_wysiwyg.php -- apply=1
```

The first run lists what would change; `apply=1` saves each guide as a new
revision. It stops if WYSIWYG lacks the tags above (`force=1` overrides).

## Exhibition pages

A Modular page with **Type = exhibition** holds an online exhibition: a
title page, then every gallery (section) in turn, as one scrolled document.

### Set up (production, once)

```bash
drush php:script themes/custom/palefire/scripts/palefire_exhibit_setup.php
drush cr
```

Run `palefire_guide_setup.php` first (exhibitions reuse its blocks and
`field_guide_blocks`). Give editors "Create new media" for images.

### Content model

On `node.modular_page` (exhibition mode only, printed by
`includes/exhibit-cover.html.twig`): `field_exhibit_title_style` (Serif,
Playfair Display, the default; or Sans), `field_exhibit_subtitle`,
`field_exhibit_cover` (Media: Image, decorative), `field_exhibit_credit`,
`field_exhibit_prompt` (a line over Begin and Contents; empty, none: the
buttons and the Scroll cue say it), and `field_intro` if filled. Optional tiles under the credit:
`field_exhibit_year` (a number) and `field_exhibit_physical_note` (a short
note on the physical exhibition). The note sits behind a tile with FA Pro's
light treasure chest, inlined from
`/libraries/fontawesome-pro/svgs/light/treasure-chest.svg` (the words "On
display" where the server has no FA Pro files). The tile is a button
described by the note, which shows as a tooltip on hover, keyboard focus or
a tap, can itself be hovered, and hides with Esc (WCAG 1.4.13,
`js/exhibition.js`).

| Paragraph type | Fields | Notes |
| --- | --- | --- |
| `exhibit_page` (Gallery) | Title, anchor, TOC hide, `field_exhibit_opener`, `field_exhibit_lead` + `_lead_focus` + `_lead_whole` + `_lead_caption`, `field_exhibit_display`, `field_exhibit_sheet`, `field_guide_blocks` | A section. Opening **Cover** (default): the lead fills the screen and stays put, with the number, title, "In this gallery" links and opening text on it. **Full screen, then pan**: the lead fills the screen with the number, title and links; scrolling, it stays pinned while they fade, then pans through the whole image before the text. **Compact**: a band above the title (scroll-pan, or "Show whole image"). With a caption the lead is a figure (alt text, lightbox, caption); without, decorative. Display **Story** (default), **Wall** (below) or **Timeline** (every dated entry of the other galleries, in date order by decade); Sheet size ("40 × 27", inches) for a wall's "Actual size" |
| `exhibit_entry` (Entry) | `field_block_title` (h3, TOC sub-link), `field_section_anchor`, `field_entry_bio`, `field_entry_date` (optional; puts it on a Timeline gallery, on a wall a label read in place when it has no picture or clip), `field_guide_blocks` | A person or book; the second level of nesting under the TOC |
| `exhibit_figure` (Image) | `field_figure_image`, `field_figure_caption`, `field_figure_layout`, `field_figure_align`, `field_figure_link` (optional), `field_figure_focus` (optional) | Layouts: beside the text (image first / second), centred, full width (parallax). Opens the lightbox; with a Link, links there instead (another site in a new tab), an arrow in the corner, and in an image group shows as a book cover (2:3, uncropped). Alignment ("k rot tx ty": scale, degrees, left and top in proof widths) lays a drawing over the proof after it in a wall's comparison. Focus ("x y w h", percent of the image) keeps one part bright: the wall's tile crops to it, and elsewhere the rest of the image is faded until zoomed |
| `exhibit_gallery` (Image group) | Optional heading, `field_gallery_items` (figures), group caption | Grid; each figure keeps its caption. On a wall, a group of two is compared (slider); of three or more, a manuscript's pages, turned one at a time (tile tagged "4 pages") |
| `exhibit_reading` (Reading) | `field_reading_kind`, `field_reading_author`, `field_reading_title`, `field_reading_source`, `field_reading_details`, `field_figure_link` | A book or article in a reading list, typeset as a cover with no image: a book in one of eight cloth colors (from its title), an article as a journal offprint. Goes in an Image group; the citation is the caption and names the link |
| `exhibit_citation` (Catalogue record) | `field_block_body` | Set like a museum label |
| `exhibit_audio` (Audio) | Title, `field_audio_file`, speaker/date, `field_audio_transcript` (required) | Oral history; custom player, transcript in a `<details>`. Inside an entry it prints no heading: the entry's `<h3>` labels it |

Galleries also take `guide_text`, `guide_accordion` and `guide_video`.
`guide_text` with Style **Sources** gives each list item an id,
`#src-<surname>` (`src/ExhibitSources.php`), so citations can link to it.
Images use the `exhibit_640/1280/1920/2560` WebP styles as a srcset
(`_palefire_exhibit_image()`); the original is never sent. Alt text comes
from the media item. A figure with no image shows only to editors.

### Behaviour

- `js/exhibition.js`: every gallery shown, one after another. "Begin" and
  any `#link` in the text (an entry, a source) glide to the target and focus
  it; the address follows without a history entry. The TOC scrolls as on
  other pages; a link to a wall's entry opens it in the object view, its
  tile scrolled into sight first. The pinned opening ("Full screen, then
  pan") runs on its gallery's own view timeline (`--pf-opener`, inset by
  the header), so it plays wherever the gallery sits in the page.
- TOC: "Home" (the title page) first, entries listed under their gallery whatever the
  block's sub-link setting (`preprocessPalefireModularToc()`); no hide/show
  button. `modular-toc.js` picks its edge cases from the shown gallery.
- Openings on a full-screen photograph (Cover, and a wall's lead), with
  motion and scroll timelines, at every width: the photograph never moves
  on screen. Below lg nothing is held: the wash rises from the foot and
  fades in while the gallery comes up, and each part of the text fades in
  as it scrolls up past the screen's foot (its own `view()`). From lg:
  It fades in where it rests while its gallery comes up, holds under the
  header, and fades out in place at the area's foot. Once it fills the
  screen the text holds at its foot for 90svh (`--pf-reveal`) while the
  side wash fades in slowly and slides in from half its width to the left
  (over 64% of a screen), then the title, the
  facts or links, and the opening text rise in one after another, scrubbed
  by the scroll; then the text scrolls on over the still photograph. A
  Cover whose text runs past the screen (`.is-long`) isn't held: it starts
  lower (56svh) and fades in as it scrolls up. From lg the foot has only
  the title page's light fade, except on openings with no text. Links to a
  gallery land at the reveal's end.
  Not for "Full screen, then pan", which has its own pinned sequence.
- Cover opening (Opening "Cover", stored as `full`, the default with a
  lead): the lead full screen and fixed, as on a wall, with the number,
  heading, "In this gallery" links and the gallery's opening text (its
  untitled text blocks before anything else, moved there by
  `initCovers()`) over its lower left on the wash. The text is never
  folded: the title starts low on the first screen (`--pf-cover-top`), the
  lines at that screen's foot are faded, and the fade lifts over the first
  40% of a screen of scrolling (`measureCover()`, `--pf-fold`,
  `--pf-read`); below lg a veil comes in under the text as it does. The
  rest of the gallery follows below. Without the script the text stays in
  the body.
- Full screen, then pan (Opening "Full screen, then pan", stored as `pan`;
  also every gallery without a lead): from lg the text sits on the image's washed left
  half, as on the title page; below lg the image is on its own at the top,
  fading into the page, with the text under it. The heading is
  palefire_modular's, so `.pf-section__inner` is a grid that places the
  parts around it. The hero's stage is sticky: from lg the image stays
  pinned for `--pf-pan` of scrolling (set by the script from the image's
  proportions: how far it overflows the screen, between a third of a
  screen and 1.6 screens) while the heading and links fade, the wash
  clears and the image tours the whole of itself (`object-position` 0% 0%
  to 100% 100%, so a tall plate pans down and a wide photo across). Below
  lg, with reduced motion or without scroll-driven animations there is no
  pin (below lg the image pans as it scrolls off). After the pan the image
  stays put and the text and the previous / next links slide
  up over it on the page color: the hero then spans the whole gallery
  (its sticky stage holds until the text covers it) and
  `.pf-section__inner::before` sizes the first rows instead.
- The pin runs in order: the heading and links fade (first 30% of a
  screen), the wash clears (15-40%), and only then does the image pan
  (from 40%, `--pf-fade-len`). The image starts right under the
  breadcrumb bar and pins there, so its top edge is never hidden. A
  full-screen lead's caption shows only in the lightbox (visually hidden
  under the image, where it labels the figure for screen readers).
- Breadcrumb: the landing's sub-header bar (`.pf-landing__bar`), with the
  TOC's hide/show button. While a gallery is open the title page folds to
  that bar, sticky under the header for the whole gallery; the `<h1>` stays
  for screen readers. `scroll-padding-top` allows for it. The trail follows
  the open gallery (Home / AVES / Preface; AVES then links back to the
  title page), and the page's crumb shows the full title on hover
  (`js/exhibition.js`, from the `<h1>`). At the bar's right end a zoom
  button (`.pf-exhibit-zoom`) opens the view's opening image (the cover, or
  the gallery's lead) in the lightbox; it fades in while that image is in
  sight and out once the text covers it or it scrolls away.
- The TOC's first link is "Home" (the title page). Galleries whose image
  pins and pans repeat their title, with the gallery number, at the start
  of the text (`.pf-exhibit-body-title`, aria-hidden; not below lg, where
  the heading is just above). "Skip to the text"
  glides past it; the stage allows for the running head
  (`--pf-exhibit-head-h`).
- Motion (`_exhibition.scss`): title page image, kicker, title, credit and
  prompt come in one after another; lead bands open with a curtain and
  pan from the image's top to its bottom over the first 70% of a screen of
  scrolling (`animation-timeline: scroll(root)`), full-width figures pan
  while they cross the screen (`view()`); "Show whole image" leads fade up
  uncropped; side figures rise in. All off under reduced motion, where a
  band rests on "Keep in view when cropped".
- **Wall** (Display "wall"; `_palefire_exhibit_wall()`, the gallery
  template, `js/exhibition.js`, `_exhibition.scss`): each entry's first
  image (or the first two of an image group) on a wall of justified rows,
  sized from the images' own proportions (`--pf-r`), so nothing shifts as
  they load; the wall takes the gallery's full width, its text keeps the
  measure. Labels: the entry's heading and "Pl. 40" (from "plate 40" in the
  caption), the pair's captions ("Drawing · Proof") or an audio clip's
  speaker (its credit before ", interviewed"; on its own line, wrapping,
  `.pf-exhibit-wall__tag--speaker`); a pair's second image
  crossfades in on hover. A wall of clips counts "7 clips" in its facts. "Plate / A–Z" sorts when two or more captions give
  a plate (the tiles slide where the browser has view transitions). Hover
  lifts a tile and dims the rest; tiles rise in as they scroll into view
  (scroll-driven animations). The entries stay in the page, folded away, and
  are the object view's text; they are left out of the TOC
  (`data-toc-skip`: the wall is the gallery's index). Without JS the wall stays `[hidden]` and the gallery
  reads as a story. In place of a story's entry links, a line of facts from
  the wall (`.pf-exhibit-wall__stats`: "22 entries · Plates 2–154 · Sheet
  40 × 27 in", or "11 drawing–proof pairs"). A wall with a lead opens on it
  full screen (`.pf-exhibit-wall-hero`; with a caption it opens in the
  lightbox), with the number, title, facts and folded intro over its lower
  left on the page-color wash (from the foot below lg, from the left from
  lg, the text kept in its dense part; a wall with no intro, only the title
  and facts, gets from lg only a soft rise from the foot, solid to 10% of
  the image's height and gone by 46%, so the photograph shows across the
  rest; its number and facts take the heading color; with scroll
  timelines the photograph stays pinned under the header while the page
  slides up over it, the wash carried up with the title (on the content,
  not the frame) and the wall on the page color, held at full strength
  for a quarter of a screen and gone by 70%); "Read more" grows the area down,
  never the column wider, and the image and its wash stay on screen
  (`.pf-exhibit-wall-hero__frame`, sticky) while the opened text scrolls
  over them; below lg a veil of the page color comes over the image while
  the intro is open. Folded, the intro shows four lines, or from lg over a
  lead as many lines as fill about 78% of the image's screen (measured,
  again on resize). No pan or band, whatever the Opening says.
  Without a lead, from lg the title and facts and the gallery's own text sit side by side as
  wall text, the wall full width below; text longer than four lines folds
  with "Read more" / "Show less" (`.pf-exhibit-wall__text`), so the first
  row of plates is on the first screen.
- **Object view** (a wall's tile, a link to its entry from the TOC or the
  text, the address `#anchor`, Back): a full-screen `<dialog>` in the page's
  reading colors. The image grows out of its tile (`view-transition-name:
  pf-object`) and shrinks back on Esc / Close, focus returning to the tile.
  It shows the tile's loaded image at once, then the size the stage needs;
  click to zoom where you click (largest size), move to look around. A pair
  is a comparison: the second image wiped over the first with a labelled
  slider; click it to zoom both together, like a single image. When the
  first has an alignment the frame takes the second's
  shape, the first is scaled, turned and moved onto it (the files are not
  changed), and Wipe / Fade switches the slider between a wipe and a
  cross-fade (eased; remembered while the page is open). Beside it (below on phones): count, heading, the caption, the
  entry's own text (ids stripped; its other images open in the lightbox),
  and "Actual size" when the gallery has a sheet size: every wall gallery's
  sheet drawn to scale, the current one outlined with the plate in it.
  Arrows, swipe and the buttons step through the wall in its current order,
  updating the address. Reduced motion: no grow, slide or rise.
  An entry with an audio clip: the panel's copy of the player is set up
  again (labelled by the view's title) and the clip stops when the view
  steps on or closes. No frame round the clip there: the transcript is the
  panel's text, under a "Transcript" label in place of the `<details>`,
  and the player pins under the panel's top row on the page color
  (`--pf-viewer-top-h`, measured) while it scrolls by. Behind its image, the tile's
  photo blurred (48px, 70% saturation) at 35% over the reading color
  (`.pf-exhibit-wash`, `setWash()`), fading in after the image and
  crossfading as the view steps, hidden while zoomed; never behind objects,
  whose colors a tinted ground would change.
- Long biographies fold to their opening lines with "Read the full
  biography". Lightbox: `<dialog>`, arrows, swipe, Esc, focus returns.
- Without JS every gallery shows in order and images open on their own.

### Exhibitions showcase

A Modular page with **Type = showcase** (`/v2/special/exhibitions`) lists
every exhibition-mode page under its `<h1>`, then its own sections
(`PalefireHooks::showcase()`, `includes/exhibit-showcase.html.twig`,
`_exhibit-showcase.scss`, `js/exhibit-showcase.js`). It wears the
landing's furniture: the breadcrumb in the glass sub-header bar
(`.pf-showcase-head`, pinned for the page by `js/modular-toc.js`), the
rail TOC (Digital exhibitions, All exhibitions, then the page's
sections), an index rule opening each band (01 Digital exhibitions, 02
Index). The carousel shows the digital exhibitions only; the table lists
every item, physical exhibitions included, and alternating band
colours: the table's band and every other section after it take the
swatch surface. It shares the landing's styles rather than copying them:
<html data-pf-hero> brings the 1280px column, the type tokens and the
section headings; the header and bar are clear at the top and glass once
the page scrolls (-bg-first, the cover bar's rules); the carousel and
the table sit on the landing's grid (four columns from lg, five once the
column is 1280px, --pf-grid-gutter); the <h1> is --pf-hero-title-size.

- A depth carousel: the covers stand in a row going back to the right, the
  front one is shown, its summary beside it (mono label and year, title in
  its own title-page face, subtitle, credit line as text, the exhibition
  button "Enter the exhibition"). Next sends the front cover off and to
  the back, so the row only moves one way. Browse with the square
  Previous / Next buttons (the events carousel's, a size up; "Next" and
  the title it brings beside them), the dots, ← →, swipe, or a click on a
  cover behind. No autoplay; changes are announced politely. Without
  script it shows the first exhibition, still. Arrows are inline SVG
  (Font Awesome's font isn't loaded on these pages).
- A table of all of them: Year, Exhibition, Summary (subtitle and credit
  line), Kind. Below `md` each row stacks: year and kind, title, summary.

Each exhibition's **Exhibitions showcase** field: Featured (first, the
carousel opens on it, a "Featured" label and its "Why it is featured"
line in the summary, on the cover and in the table), Listed, or Not
listed. Empty is Listed, except a page with a main button (a program
page), which needs Listed or Featured to appear. Visitors see published
pages only; editors also see unpublished ones, marked. Featured pages
order by last update, the rest by year (newest first), then title.

Physical exhibitions are blog posts (Articles) in the page's **Showcase
category** (Exhibitions). Each one is listed with "Physical exhibition",
"Read about it" and its **Where** and **On view** dates. An online
exhibition whose **Physical exhibition post** is set keeps one row and
shows the post as a second link ("The physical exhibition", with where
and when); that post isn't listed again. While today is inside a post's
On view dates, an item left empty in Exhibitions showcase is featured,
with "On view in <Where> through <end>" unless a note is typed. The
render cache expires at the next midnight that changes this; Internal
Page Cache ignores that, so for anonymous visitors it changes on the
next save or `drush cr`.

### AVES

`scripts/data/aves.json` (made from the Wayback Machine's copy of
exhibitions.blogs.lib.lsu.edu/?p=5206 and its 53 "Read more" pop-ups) holds
the 19 galleries word for word: each pop-up's full text replaces its
shortened lead, the "Image:" and "Biography:" labels become the figure and
the biography, and old page links point at the new anchors. Images are the
4K originals; 17 exhibition images have no 4K file and are left for editors
(the script lists them). Unused 4K plates and photographs are the galleries'
decorative leads; change them in the editor.

### Occult Science and Philosophy in the Renaissance

`scripts/data/occult.json` holds the 2011 online exhibition (shown in Hill
Memorial Library, January to March 2010) from the Wayback Machine's copy of
exhibitions.blogs.lib.lsu.edu/?p=1257&all=1: Introduction, eight themed
galleries with 21 entries (catalogue record, images, text), Index, About. The
old Gallery page (thumbnails of the same images) is dropped. The students'
copy at lib.lsu.edu/occult was not used: its text has encoding errors and
its images are the same 1,000px files.

- **Text** word for word, except: "Amboise" to "Ambroise" Paré, missing
  spaces and line breaks in records and the Index, Felgenhauer filed under F
  in the Index, and "Main Library" for Middleton (as on AVES). Index lines
  link to their entries; Berthelot's drawings, which had no text, are the
  Ancient Origins lead.
- **New wording to check:** image captions, gallery lead captions, alt
  text, the credit line and the physical exhibition note.
- **To verify:** Defoe's record says Oxford: D. A. Talboys, 1840, but the
  scan (and its folder, BF 1601 D3 1728) is the London, 1728 title page.
- **Images** ("Occult Science 4K", 40 JPEGs, long edge at most 3,840px): the
  2011 files were 1,000px crops. Where the hard drive has a master scan
  (TIFFs, `old/extra scans`), the same framing was found in it and cut at
  full resolution (20 images); the rest are the 1,000px files. Additions
  from the drive: Bacon's portrait, Boyle's title page and five photographs
  of the installation (About, Science or Sorcery? lead). Each gallery's
  lead is one of its own images, credited; the cover is Francisci's
  sunflower plate, as on the 2011 home page.

### John James Audubon in Louisiana

`scripts/data/audubon.json` holds the 2021 digital exhibition (from
*Audubon at Oakley*, 2008): Audubon in Louisiana, Audubon at Oakley, Elephant
Folio (22 plates), Octavo Edition (17), Drawings and Proofs (37),
Manuscripts (3) and Suggested Reading. Each bird page of 2021 is an entry.

- **Text, word for word.** The landing and section pages come from the
  Wayback Machine (lib.lsu.edu/exhibitions/john-james-audubon). It never
  captured 78 of the 79 bird and manuscript pages, so those come from the
  students' copy (/audubon, nodes 437-520), whose text was mis-encoded four
  times over; the bytes survive as entities, so it decodes exactly (no word
  differs from the six pages the Wayback Machine has). Headings are the 2021
  menu names (the students' titles had "Boneparte", "Prarie", "Flamigo").
- **Corrected:** spacing and punctuation (spaces around "[now", "vol. 1",
  missing full stops and commas, " : " and " ;" in the readings, straight
  quotes and spaced hyphens set as curly quotes and dashes, "FIeld",
  "Sociey"); and, agreed with the editors, six Latin names (Psittacus,
  Sylvia childrenii, Sylvia roscoe, Haematopus palliatus, Ictinia
  mississippiensis, Picus querulus), "Susanne Low" and Heitman's pages
  44-53.
- **To verify:** three octavo citations give "Philadelphia: J. B.
  Chevalier, 1856" (Pine Creeping Wood-warbler, Wood Duck, Yellow-throated
  Vireo); the 1856 edition was not Chevalier's.
- **New wording to check:** gallery lead captions, alt text, credit line and
  physical exhibition note.
- **Images** ("Audubon 4K", 93 JPEGs, long edge at most 3,840px). 2021 showed
  600 × 400 close-ups; each was found in a full source on the drive (scored,
  and the low scores checked by eye) and the whole sheet is shown instead:
  the 39 plates from `Audubon Images for Heitman book/Edited images`, 46
  drawings and proofs and the Hurricane's first page at 1,000px or more
  (`source image for cropped ones`, `5188_001.jpg`). The Black-throated
  Waxwing drawing is the full sheet from the Louisiana Digital Library
  (lsu-sc-jjadp:13, a JPEG 2000 at 4,585 × 7,079, checked by eye against
  the 2021 crop; `palefire_exhibit_replace_image.php` for the built page).
  Each of the 11 drawings is aligned with its proof (`align` in the data):
  two to five matching points read off both (beak tips, wing tips, feet,
  title text), fitted, refined against the proof's lines and checked by
  eye; Western Shore Lark and Ivory Gull were redrawn for the plate, so
  theirs is the nearest fit. The Virginian Rail has no larger source and stays a 2021 crop.
- **Manuscripts** (`Audubon 4K/manuscripts`, 9 JPEGs from the Special
  Collections TIFFs in `_reference/manuscripts`: 5188 Hurricane, 5189 Bear,
  5190 Children's Warbler; long edge 3,840px, quality 88, metadata
  stripped). Every page is shown whole: the Hurricane's two-page spread is
  cut at the fold (x = 6,240 of 12,577), and its fourth page is the blank
  back of the leaf. Each entry ends with a transcription made from the scans
  (struck words in `<s>`, interlinear additions in ⟨ ⟩, [?] for uncertain
  readings, a heading per page); it is a draft for a curator to proofread.
  `palefire_exhibit_audubon_manuscripts.php` applies them to the built page. Leads: the Brown Pelican (folio,
  not in 2021) and full-resolution cuts of the 2021 close-ups of the Mocking
  Birds and Great Blue Heron; the cover is the Carolina Parrot. Unused:
  Alexander Wilson's Mocking Bird and Mississippi Kite plates.

### A New Look for LSU Libraries

`scripts/data/redesign.json` holds the redesign exhibition in two editions.
The **public** edition has Introduction, Special Collections, Guides,
Exhibitions and Made for Every Reader. The **staff** edition adds the
galleries marked `"staff": true` (Building a Guide, Building an Exhibition,
Standards Behind the Design, How Changes Reach the Site) and uses `staff`'s
title, subtitle and intro. Restrict the staff page's access in the Drupal UI.

- **Pairs:** the walls' entries are image groups of two figures captioned
  "Before" and "After" (or "Twilight" and "Cream"). The build gives the
  first figure Align "1 0 0 0": two pictures in one frame. So the tile
  reads "Before · After" and shows both, split down the middle; it opens
  the Wipe / Fade comparison; and a wall that opens on a pair has a slider
  on its lead. The group caption gives both addresses and dates.
- **Screenshots** ("Redesign screenshots", 49 PNGs, beside the repo and
  never in it): first screens at 1440 × 900 and at 375 × 812 (2×), taken
  from the live site by `build/redesign-shots/capture.js` from the list in
  `build/redesign-shots/shots.json`. `docs/redesign-screenshots.md` says
  how to retake them, which old pages can no longer be captured, and what
  is hidden on the old pages (the cookie banner and chat pop-up, hidden,
  not accepted). Alt text is in the data.
- **To fill:** the `[Editor: …]` notes (credit, feedback link, contacts,
  redirect plan) and screenshots for Made for Every Reader.

### LSU Union Art Gallery

`scripts/data/unionartgallery.json` holds "LSU Union Art Gallery: Building
Community Through Art, 1964–2016", the six-page showcase at
/lsu-unionartgallery (on libstage only; a 404 on lib.lsu.edu): the
Introduction, then Studio Art, Louisiana Artists, Interdisciplinary
Collaboration, Celebration of Books and Visiting Artists, one entry per show
(Celebration of Books has one show, so its images sit straight in the
gallery). 85 captioned figures; each old page's cover is its gallery's lead.

The five galleries of shows are **walls**, as Audubon's Elephant Folio: one
tile per image, titled by its caption, with the show's name as the label
line in the object view. Each show is a sub-gallery heading (an entry with
no image) over its tiles, with the show's text if it has any (Pure Vision).
Its anchor (#pure-vision) lands on the heading; the tiles are
#<show>-1, -2 and so on.

- **Encoding fixed.** The old pages' apostrophes and quotes were UTF-8 saved
  as Latin-1 up to four times over ("DufourÃÂÃÂ¢ÃÂÃÂÃÂÃÂs", and a run after
  "International Expo" that was a no-break space). The bytes survive as
  entities, so they decode exactly to ’ “ ”, nothing left over. Straight
  apostrophes and quotes are set curly too.
- **Corrected:** "Clyde Connel" (Connell, as in its own captions), "Judi
  Stalh" (Stahl, as elsewhere), "gallery talk aby", the missing closing
  quote on "Humor in the Jugular Vein", and trailing full stops on some
  captions.
- **To verify** (left as written): "Claude Roberts Trevithick" /
  "Claudia Roberts" / "Claudia Robert Trevnthick" for one artist; "Pamela
  Micheal"; the "Transparent Motifs" heading over a "Transparent Motives"
  flyer.
- **New wording to check:** the credit line, the cover's caption and alt
  text (Janice Sachse, *Noon in My Garden*). The other leads use the old
  covers' alt text as their caption.
- **Images** are already on the server (`sites/all/files/sc/exhibitions/
  undergrad_projects/Blandino_Project`, covers in `sites/default/files/
  2025-12`); the script imports them from there, no upload needed (scans are
  about 1,300px on the long edge). A better scan can replace any with
  `palefire_exhibit_replace_image.php`.

## Reading colors and Settings

Settings > **Reading colors** sets page and text colors for the whole site.
Defined once in `$pf-reading-themes` (`_reading-themes.scss`); each swatch
writes only `--pf-g-*` tokens on `<html>`, and Bootstrap, the chrome, the
landing, the map and the calendar read those.

- **Twilight** is the default (`$pf-reading-default`, `DEFAULT_THEME`):
  charcoal `#272429`, text `#edebee`, headings and accent pale gold `#f2dc9b`,
  hovers to lilac `#d4c9dc` / cream gold `#fbf1d6`. `html.html.twig` puts it on
  `<html>` before any script runs; the default is never saved.
- **Others:** Material, Cocoa, Forest, Dusk, Night, Midnight, Solarized (dark),
  Cream, Lavender, Sepia, Sage (light). The first four show, the
  rest behind "More colors". Every swatch keeps text, muted text and links at
  4.5:1 or more, including on glass over a video.
- Optional swatch keys: `title`, `strong`, `em` (multicolor, as Material),
  `highlight` (hero title, Quick Start letters, index numbers; else the
  `title` colour, else the accent), `chrome`, `hover`, `link-hover`.
- **To add a swatch:** an entry in `$pf-reading-themes`, its key in
  `reading_themes` (`utility-panels.html.twig`), `THEMES` (`utility-panels.js`)
  and the pattern in `html.html.twig`; dark ones in `DARK_THEMES` too.

Other settings (saved in `localStorage` key `pf-a11y`, applied before first
paint by the inline script in `html.html.twig`):

| Group | Setting | `<html>` |
| --- | --- | --- |
| Text size | 100 / 115 / 130 / 150% | `data-pf-text-size` |
| Reading | Easy-to-read font (Atkinson Hyperlegible Next, loaded on demand) | `.pf-a11y-font` |
| Reading | Reader font for guides | `.pf-a11y-reader` |
| Reading | More text spacing (WCAG 1.4.12 values) | `.pf-a11y-spacing` |
| Reading | Underline all links | `.pf-a11y-underline` |
| Display | High contrast (pushes the swatch's colors apart, 8.3:1+) | `.pf-a11y-contrast` |
| Display | Reduce transparency | `.pf-a11y-solid` |
| Display | Strong focus outline | `.pf-a11y-focus` |
| Motion | Reduce motion (also zeroes animation delays) | `.pf-a11y-motion` |
| Motion | Pause background videos | `.pf-a11y-pausevideo` |

To add a setting: an item in `settings_groups` (`utility-panels.html.twig`),
its key in `SWITCHES` (`utility-panels.js`) and the inline script's list
(`html.html.twig`), and its CSS (`_a11y-settings.scss`). Scripts listen for
`palefire:a11ychange`.

## Header, menu and drawers

- **Bar** (Origami look, `$pf-header-*` in `_variables.scss`): logo | Primary
  menu | Utility icons; 87px expanded, 49px compact on scroll. The logo is
  inline SVG in `currentColor`, printed by `page.html.twig` when the Header
  region is empty.
- **Fonts:** Roboto (with a metric-matched local fallback, no CLS) and Handjet
  for the Hours clock, from Google Fonts, non-blocking. Exhibition cover titles
  use Playfair Display 500, self-hosted in `fonts/playfair-display/` (Latin,
  23 KB, SIL OFL), preloaded only on exhibition pages.
- **Desktop dropdowns:** links fade in in sequence and their underline draws in
  and out (`$pf-dropdown-stagger`, `$pf-dropdown-fade`).
- **Below lg:** logo | Search | Menu. The menu is a full-screen offcanvas
  (`#pf-primary-menu`, the same element as the desktop menu) with quick-link
  tiles, text size and reading colors (copies of the Settings tiles,
  `initMenuSetting`), and sections as disclosure toggles. Quick-link drawers
  open over the menu (`openOverMenu`); × goes back to the menu.
- **Utility panels** (`includes/utility-panels.html.twig`, outside the header
  and `#swup`): Bootstrap offcanvas elements in the reading colors' glass
  (`$pf-panel-glass`). Below lg they are drawers from the left (over the menu,
  from the right). From lg up each opens where its job fits (`placeWide` in
  `js/utility-panels.js`, "From lg up" in `_utility-panels.scss`): Search is a
  box in the middle over the page washed and blurred, the same look as behind the
  other panels (`pf-panel-veil-look`), its field and modes in the look of
  the hero search bars and Combined Search (an accent Search button, mono
  tabs with an accent rule); Hours, Accounts and
  Settings open under their icon over a light blurred veil (Ask Us too) (`.pf-panel-veil`,
  under the header, never taking the pointer; Settings lifts it while its
  options are pointed at) and close on a click or focus elsewhere; Ask Us docks
  on the right, not modal, so a chat goes on while the page is read or visited,
  and closes on a click or focus on the page (not on another panel or a header
  icon); Minimize tucks it into a button at the foot of the screen. Ctrl+K opens Search on pages without Combined
  Search's own field. Where a page has a search field of its own in view (a
  landing hero's, `js/search-field.js`), Ctrl+K and the Search icon focus
  that field instead, and a ring opens out from it once; scrolled out of
  view, both open Search as elsewhere. Open a panel from script with `Drupal.palefirePanel(panel)`,
  which makes its Bootstrap instance modal or modeless for the width.

| Icon | Panel | Contents |
| --- | --- | --- |
| `search` | Search | The landing search form |
| `clock` | Hours | Date, Handjet clock, OPEN/CLOSED per LibCal location (`hours_locations`), fetched on first open via `Drupal.palefireHours` |
| `chat-dots` | Ask Us | Three LibAnswers widgets as tabs, each iframe loaded when shown. Icon: FA duotone `comments-alt` |
| `person-circle` | Accounts | Account links (`accounts`) |
| `gear` | Settings | Above |

Menu links stay real `<a href>`s. Pick a panel with a `data-panel` link
attribute or by icon (`panel_map` in `menu--utility.html.twig`). To add a
panel: markup in `utility-panels.html.twig`, key in `panels`.

When logged in, the header sits under Drupal's admin toolbar (z-index 500).

## Mobile dock

Below md (768px), on Special Collections pages (`PalefireHooks::isSpecialPage()`,
not the 404 page), a frosted sheet at the bottom of the screen
(`includes/dock.html.twig`, `_dock.scss`, `js/dock.js`, library
`palefire/dock`). One row:

- **Hours:** the library's state over its name and the next change ("Closed" /
  "Hill Memorial Library · opens tomorrow 9 AM"; "Hill" when the full name
  doesn't fit on one line), from `Drupal.palefireHours`. The location is the
  page's `field_hours_location`, else Hill (236). Tapping grows the dock into
  the week, a closure line, "See full hours" and Ask Us (the utility menu's
  Ask drawer; closing it comes back to the week).
- **Action** (most pages have none): the section's, else the page's, from
  `PalefireHooks::dockActions()` (labels, icons and links in one place).
  Section actions are keyed by the TOC anchor and travel in the page's JSON,
  not as attributes on sections. The action folds away while the page shows
  a link to the same place.
- **Contents:** a ring that fills through `<main>`, with the section's printed
  number ("03"); tapping grows the dock into the page's TOC. The breadcrumb's
  section button opens it too. Hidden when the TOC has fewer than two entries.

The utility menu stays in the header on every page (WCAG 3.2.3). Where it
overlaps the dock, it hands off: on dock pages below 768px the menu's Hours
tile, or any other opener of the Hours drawer, opens the dock's week instead
(`Drupal.palefireDock.openHours()`, asked by `palefire.js` and
`utility-panels.js`).

The grabber (or a swipe down) hides the dock for the visit; the tab in the
corner brings it back. The dock lives outside `#swup`; each page brings its
settings in `<script data-pf-dock-page>`. Its glass is 90% (thicker than the
drawers', measured in `_reading-themes.scss`). Dock pages use
`viewport-fit=cover` (`palefire_page_attachments_alter()`), with the page and
drawers padded clear of the notch in landscape. To add an action, add it to
`dockActions()` and its icon to `DOCK_ICONS` (an FA Pro light SVG name).

## Page transitions (Swup 4)

`js/palefire-swup.js` swaps `#swup` (breadcrumb + body) and `#pf-primary-menu`
for anonymous visitors, re-running behaviours and syncing drupalSettings, meta
tags and body classes. Pages that need new assets or contain inline scripts get
a full load. Skipped: links with `data-no-swup`, `data-bs-toggle` or
`data-pf-over-menu`, and any click a script already handled
(`defaultPrevented`).

**View transitions.** Where the browser has the View Transitions API
(Chrome, Edge, Safari 18+) and the next page is already in Swup's cache
(prefetched on hover, focus or touch), the visit is a native view transition
(Swup's `native` option, decided per visit in `visit:start`): the old page
fades out, the new one rises .5rem in, and the card that was tapped glides
into the new page: its picture into the first picture at least 40% of the
window wide in the new page's first screen, its title into the `<h1>`
(`pf-morph-image`, `pf-morph-title`, on `$pf-exhibit-ease`). The header holds
still (`view-transition-name: pf-header`). A page still on its way, Back and
Forward, and every other browser get the CSS fade and loading line as
before; `<html class="pf-vt">` marks a native visit so `base/_swup.scss`
leaves its fade alone. Reduce motion skips both.

## Design conventions

- **Style:** sophisticated, modern museum feel with Swiss/International
  Typographic Style influence; smooth, subtle motion.
- **Lines:** every border and rule is the soft hairline `$pf-hairline` (20% of
  the section's line color), unless a control's boundary needs 3:1 (WCAG
  1.4.11). High contrast sets `--pf-hairline-strength` to 100%.
- **Hover timing:** color in over `$pf-hover-in` (.2s), out over
  `$pf-hover-out` (.5s), `ease`. Resting style carries the out transition,
  hover style the in.
- **Sequenced reveals:** `$pf-menu-stagger` (60ms) and `$pf-menu-fade` (.35s)
  for menus, accordions and the map legend.
- **H2 size:** `$pf-h2-size`, `clamp(1.5rem, 1rem + 1.2vw, 2.125rem)` for
  section titles (guides keep their own scale).
- **Motion off** under `prefers-reduced-motion` and Settings > Reduce motion,
  in CSS and in every script.
- **Relief:** only the Section tabs control. One per page at most; never on
  cards, buttons or fields.
- **Icons:** inline SVG only (Bootstrap Icons, FA 5 Pro from `/libraries`),
  `aria-hidden="true"` when decorative.
- **Contrast:** 4.5:1 text, 3:1 large text and UI, checked on every reading
  color and over a black or white video frame.

## Newsletter front pages

`/v2/newsletters` shows each past issue as its front page on a shelf
(`includes/newsletter-archive.html.twig`). The server can't capture an email,
so each is made once, when the issue is sent, and committed:
`images/newsletters/<Constant Contact id>.webp`, the email's top 600×800 at
a 640px-wide window, below the "View This Email in Your Browser" line,
scaled to 480×640, WebP at quality 74 (about 20–40 KB). Remove Constant
Contact's "content in this preview" note first. With headless Edge and libvips:

```bash
msedge --headless=new --user-data-dir=<new empty folder> --hide-scrollbars --window-size=640,900 --virtual-time-budget=8000 --screenshot=front.png <preview saved as HTML, note removed>
```

```bash
vips crop front.png c.png 20 40 600 800; vips resize c.png r.png 0.8 --kernel lanczos3; vips copy r.png "<id>.webp[Q=74,strip,effort=6]"
```

Constant Contact's preview host sits behind a bot check that can stop
repeated scripted fetches: capture in a browser, one issue at a time. Until
the file is there, the issue shows a cover set in type with its name
and number. Add the issue to the page's list with its sent date:
`<a>Winter 2027</a>: Its line · January 20, 2027`.

## Changelog

The newest entries only. The full history is in [CHANGELOG.md](CHANGELOG.md).

- **2026-12-14:** On a landing with its own search field (the hero's on /v2/special), Ctrl+K and the header's Search icon go to that field while it is in view, its words selected, instead of opening the search window over it; a ring in the accent opens out from the field once (not with reduced motion). Scrolled out of view, both open the search window as before, so a reader keeps their place. Until now Ctrl+K did both at once: `js/search-field.js` focused the field and `js/utility-panels.js` opened the window on top of it. `Drupal.palefireSearchField.focusInView()` is the one test both use (the point at the field's middle belongs to the field, so it is on screen and not under the header or a drawer), and the icon's `aria-expanded` is left alone when it only moves the focus. The ring is drawn by the Web Animations API, so the field's entrance animation is untouched and no CSS changes.
- **2026-12-14:** The scope menu's box wears the header's and breadcrumb bar's glass (the theme's chrome color at 90%), so it reads as part of the site's chrome, and its arrow is the main menu's small faded triangle, brighter on hover and turning over while open (`_scope-menu.scss`, `js/scope-menu.js`). No blur of its own: it sits on the field's frosted glass, where a nested blur would only blur the field's flat fill.
- **2026-12-14:** Section tabs reveal themselves once. As the tab bar first scrolls into view (the Quick Start on /v2/special and /v2/oralhistory), the control assembles itself in about 1.4s: the track presses into the band, the labels rise, the key comes up in the first slot and its label and icon light, then the lamps run from the last tab to the first and the open tab's stays on. `js/section-tabs.js` arms a bar that starts out of view (`.is-armed`, every animation held on its first frame) and runs it when 60% of it shows (`.is-revealing`); a bar already in view, or opened by a link, is left as drawn, and choosing a tab or pressing the bar ends it at once. Opacity and transform only, but for the 5px lamps; no size changes; off for reduced motion (`_section-tabs.scss`, Reveal). `docs/mockups/quick-start-tabs-reveal.html` has the five options that were compared. Why: drawn finished and still, on a band of its own color, the bar could pass for decoration.
- **2026-12-14:** Before and after on a wall's cover and tiles. An image group of two whose first figure has Align "1 0 0 0" is a pair in one frame (`_palefire_exhibit_same_frame()` in `palefire.theme`). Its wall tile shows both pictures, the second on the right half past an accent cut (`tile.split`, `.pf-exhibit-wall__img--split`, `.pf-exhibit-wall__cut`), and the second takes over on hover and focus. A wall that opens on such a pair shows both on its lead with a slider (`wall_lead_pair`, `.pf-exhibit-wall-hero--pair`, `initLeadPair()` in `js/exhibition.js`): a range input the size of the picture under a line and a round handle, so a pointer, a finger and the arrow keys move the cut, with each side named in a bottom corner; without script the second picture shows whole. `scripts/palefire_exhibit_redesign.php` sets that Align on every pair, and the page's "How to read this exhibition" and the staff note on comparisons say so. Why: on "A New Look for LSU Libraries" seven of eight covers and 21 of 28 tiles showed the old screenshot, and since the 2026-12-11 change that compares only aligned pairs, its pairs opened as two pages, not a comparison. Other exhibitions are unchanged: Audubon's drawings are aligned onto their proofs but not in one frame.
- **2026-12-14:** "A New Look for LSU Libraries" (/v2/exhibitions/redesign) is brought up to date with the site. `scripts/data/redesign.json` goes from five public galleries to eleven: A Calm Place to Read (Twilight as the default, for long seated research, with the other reading colors in Settings), The Header, Search (Combined Search), Special Collections, Quick Start Guide, Guides, Exhibitions, Looking Closely (the object view, the drawing and proof comparison, picture sets, read-along captions), Made for Every Reader and Why We Built It This Way (eight design choices set beside Nielsen Norman Group articles), with 49 screenshots where there were 20. `scripts/palefire_exhibit_redesign.php` is now a dry run unless `apply=1` and updates the page in place when it exists (same node, address and published state; the credit line kept unless `credit=1`; `nid=<id>` when the title was changed), replacing a screenshot's file when its PNG has changed and bringing alt text up to date, where it used to stop if the page existed and reuse old pictures by name. New `build/redesign-shots/capture.js` and `shots.json` retake the screenshots from the live site in headless Edge, and `docs/redesign-screenshots.md` says how. Why: the page showed the site of 23 October and left out the search, the header's panels, the exhibitions' viewer and captions, and there was no way to refresh it.

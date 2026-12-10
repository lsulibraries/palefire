# Editing UI: the Modular page form

How the editing form for Modular pages (`modular_page`) is being reshaped so
each Mode shows only the fields it uses, starting with exhibitions. This file
is the working record: what is set up on production now, how to set it up,
what is planned, and a dated log. Update it with every change to the form.

All of this is Drupal configuration, made by hand in the production UI (see
CLAUDE.md). Nothing here is exported as YAML. Editors learn the form from the
guide **Editing Exhibitions: A Walkthrough**
(`scripts/palefire_guide_editing_exhibitions.php`,
`/v2/special/guides/editing-exhibitions`); change the guide with the form.

Admin pages:

- Form display: `/admin/structure/types/manage/modular_page/form-display`
- Dependencies (Conditional Fields): `/admin/structure/types/manage/modular_page/conditionals`
- A gallery's own form: `/admin/structure/paragraphs_type/exhibit_page/form-display`
  and `/admin/structure/paragraphs_type/exhibit_page/conditionals`

Modules: Field Group 8.x-3.6, Conditional Fields 4.0.0-alpha6. The admin
theme is Gin.

## Current state

### Form order

1. Mode (`field_modular_type`): `page`, `guide`, `landing`, `form`,
   `exhibition`, `showcase`.
2. Title, Intro text.
3. **Title page** group, closed.
4. Sections (`field_scroll_section`), so an existing page's sections start
   inside the first screen (New from Old Natchez: 787px down, was 5,885).
5. The mode groups, all closed: Physical exhibition, Exhibitions page,
   Showcase, Guide, Location, Images. Then Drupal's own URL alias, author
   and publishing fields (Gin puts them in the sidebar).
6. **Listing and access** in the sidebar (Details Sidebar, weight 20).

### Groups

| Group | Type | ID | Open | Fields | Shown for Mode |
|---|---|---|---|---|---|
| Title page (`group_title_page`) | Details | `pf-group-title-page` | no (open until 2026-12-08) | kicker, subtitle, title style, title image (`field_exhibit_cover`), frame the cover, **Cover label group**, key facts, main button, credit line, year, prompt, open biographies | exhibition |
| Cover label (`group_cover_label`), inside Title page after the title image | Details | `pf-group-cover-label` | no | title, maker, date, medium, record link (`field_exhibit_cover_*`) | exhibition (through its parent; no rule of its own) |
| Physical exhibition (`group_physical_exhibition`) | Details | `pf-group-physical` | no | accompanied (checkbox), note, post | exhibition |
| Exhibitions page (`group_exhibitions_page`) | Details | `pf-group-exhibitions-page` | no | Exhibitions showcase, Why it is featured | exhibition |
| Showcase (`group_showcase`) | Details | `pf-group-showcase` | no | Exhibition posts category | showcase |
| Guide (`group_guide`) | Details | `pf-group-guide` | no | owner, editors, subjects, Original LibGuide, Hide the table of contents | guide |
| Location (`group_location`) | Details | `pf-group-location` | no | hours, location name, Map search, Map display | page, landing, location |
| Images (`group_images`) | Details | `pf-group-images` | no | Card picture, Background image | all (no rule) |
| Listing and access (`group_listing_access`) | Details Sidebar | `pf-group-listing-access` | no | Category, Authorized editors, HTML Section | all (no rule) |

### Dependency rules

Group rules (the ones to keep):

| Target | Controlled by | Condition | Values | State |
|---|---|---|---|---|
| `group_title_page` | `field_modular_type` | Value, Any of these values (OR) | `exhibition` | Visible |
| `group_physical_exhibition` | `field_modular_type` | Value, Any of these values (OR) | `exhibition` | Visible |
| `group_exhibitions_page` | `field_modular_type` | Value, Any of these values (OR) | `exhibition` | Visible |
| `group_showcase` | `field_modular_type` | Value, Any of these values (OR) | `showcase` | Visible |
| `group_guide` | `field_modular_type` | Value, Any of these values (OR) | `guide` | Visible |
| `group_location` | `field_modular_type` | Value, Any of these values (OR) | `page`, `landing`, `location` | Visible |

A page with no Mode set shows only Images and Listing and access; Location
fields on such a page are kept but hidden until Mode is Page or Landing.

Older field rules, all controlled by Mode. They predate the groups; remove
each once its field is inside a group with its own rule.

- Hidden when Mode is `guide` (they work): `field_image_cover`,
  `field_exhibit_credit`, `field_showcase_category`, `field_exhibit_prompt`,
  `field_exhibit_subtitle`, `field_exhibit_cover`, `field_exhibit_title_style`,
  `field_exhibit_year`, `field_exhibit_showcase`, `field_html_elements`,
  `field_hours_location`, `field_exhibit_keyfacts`, `field_exhibit_action`,
  `field_location_display`, `field_location_query`,
  `field_exhibit_physical_note`, `field_exhibit_physical_post`,
  `field_exhibit_kicker` (twice).
- Stored against `page` but have no effect on the form:
  `field_location_name`, `field_exhibit_feature_note`,
  `content_translation_outdated`, `content_translation_source`, `uuid`.

Every grouped field among these is now redundant: its group hides it. The
only visible effect left is that Card picture is hidden on guides.

### Section forms (Paragraphs)

Each section type's own form puts its main content first and folds the
settings into closed Details groups (Manage form display of the paragraph
type: `/admin/structure/paragraphs_type/<type>/form-display`). No
dependency rules inside sections yet.

| Section type | Open | Closed groups |
|---|---|---|
| Landing hero (`landing_hero`) | Hero tiles, Banners | Background (video, still), Quick guide (heading, text, link), Building map (map, hide lead panel), Blog (categories), Options (spotlight, contents in the column, video) |
| Content section (`tile_showcase`) | Heading, Layout, Cards | Intro and link (kicker, intro, link), Publications, Section options (height, snap, Opening exhibition, background image) |
| News and events (`news_events`) | Heading | Intro and link, Blog, Section options. Cards hidden from the form: no code reads it here |
| Section tabs (`section_tabs`) | Heading, Tabs | Intro and link, Section options (height, snap) |
| Guide section (`guide_section`) | Section title, Content | Options (link name, leave out of “On this page”, wide) |
| Guide: Text (`guide_text`) | Heading, Text | Options (style) |

Opened, on Special Collections: Landing hero 4,170 to 1,402px, News and
events 1,917 to about 340, Section tabs 1,367 to 709, a Content section
2,563 to 1,597 (the rest is its cards).

## How to set things up

### A group

1. Form display > Add field group > **Details**. Label it; the machine name
   becomes `group_<label>`.
2. Settings: a one-line description, **open by default** for the group an
   editor fills first, closed otherwise, and an **ID** (`pf-group-<name>`).
3. Drag the fields into it (or Show row weights and set each field's
   Parent), then Save.

### A group inside a group

Set the child group's Parent to the outer group. It follows the outer
group's rule, so it needs none of its own (Cover label inside Title page).

### A rule that shows a group for some modes

1. Manage Dependencies > Add new dependency: Target = the group
   (`group_<name>`, listed with the fields), Controlled by =
   `field_modular_type`, State = **Visible**, Condition = **Value**.
2. On its settings page: Values input mode **Any of these values (OR)**, one
   mode per line (`page` and `landing` on two lines).
3. Leave alone: the custom selector, Reset, and "Propagate settings to
   fields contained within this one" (the group hides without it).
4. Test on `/node/add/modular_page`: switch Mode through every value. Then
   open an existing page of each mode and check its group shows.

### Pitfalls

- **Custom selector** ("Custom jQuery selector for control field") replaces
  the *controlling* field (Mode), not the target. Setting it to a group's ID
  makes the rule watch the group and never fire.
- **An emptied selector does not save**: the old value stays. Delete the rule
  and add it again.
- **Field rules cannot hide a group**: hiding every field leaves an empty
  group box. Put the rule on the group itself.
- **Hidden is not cleared**: a value in a hidden field is kept and saved.
  Don't turn on Reset, or switching Mode wipes data.
- **Required fields** inside a hidden group still block saving. None are
  required today; check before making one required.

## My Content and authorized editors

Editors find their pages in **My Content** at `/admin/mycontent`. It is a
View, made by hand in the production UI, of the nodes whose
`field_authorized_editors` (a user reference) includes the current user. Add
a person to that field to put a page in their My Content.

- The `authorized_editors_access` module grants node **update** access to the
  users in that field. It covers nodes only. When the field has users, anyone
  not listed is refused.
- `gin_ui_mods` sends users to `/admin/mycontent` after they log in, and adds
  a bulk action, "Add me to authorized editors" (nodes only).
- Items that aren't nodes, such as the Oral history series terms, need their
  own `field_authorized_editors` on their entity type, plus a small View
  block of those items filtered to the current user. Embed it in My Content
  with a "Global: View area" header or footer. Edit access for terms comes
  from role permissions, not the module.

## Which fields each mode uses

From the theme code (`src/Hook/PalefireHooks.php`, `palefire.theme`):

| Mode | Fields |
|---|---|
| all | Title, Intro, Mode, Sections, Authorized editors, URL alias, Published |
| exhibition | Title page group; cover label (`field_exhibit_cover_date`, `_maker`, `_medium`, `_title`, `_url`); `field_exhibit_physical`, `_physical_note`, `_physical_post`; `field_exhibit_showcase`, `field_exhibit_feature_note` |
| showcase | `field_showcase_category` |
| guide | `field_guide_owner`, `field_guide_editors`, `field_guide_subjects`, `field_guide_source`, `field_hide_toc` (no TOC column when ticked) |
| page, landing (location pages) | `field_hours_location`, `field_location_name`, `field_location_query`, `field_location_display` |
| any, for cards | `field_image_cover` (card picture; an exhibition falls back to its title image), `field_backdrop_image`, `field_category` |

Read by no theme code: `field_html_elements`, `field_guide_source`,
`field_exhibit_physical` (the checkbox; the note is used). Check for data
before retiring them.

## Plan

| Step | Status |
|---|---|
| Title page group, Mode first | done 2026-12-08 |
| Rule: Title page shows for exhibition | done 2026-12-08 |
| Cover label group (closed), nested in Title page after the title image | done 2026-12-08 |
| Physical exhibition group (closed): accompanied, note, post; exhibition | done 2026-12-08 |
| Exhibitions page group (closed): exhibitions showcase, why it is featured; exhibition | done 2026-12-08 |
| Showcase group: exhibition posts category; showcase | done 2026-12-08 (closed) |
| Guide group: owner, editors, subjects, original LibGuide; guide | done 2026-12-08 (closed) |
| Location group (closed): hours, location name, map search, map display; page, landing, location | done 2026-12-08 |
| Images group (closed): card picture, background image; all | done 2026-12-08 |
| Listing and access in the sidebar (Details Sidebar): category, authorized editors, HTML Section | done 2026-12-08 |
| Title page closed by default; Sections right after it | done 2026-12-08 |
| Open Title page on a new page only (a form alter in gin_ui_mods) | idea |
| Keep the layout as a re-runnable drush script (form display groups and dependency rules) | idea |
| Delete the old field rules each group replaces | to do |
| Gallery form (`exhibit_page`): Lead image group, Wall options group (sheet size, mark), rules on Display | to do; test with the paragraph widget's AJAX |
| Retire unused fields (hide first, delete after checking data) | to do |
| "New exhibition" link that opens the form with Mode set (gin_ui_mods) | idea |
| Dark Gin screenshots in the guide, chosen from the editor's saved Gin setting | idea |
| Screenshots for Display and Add Block in the guide | to do |
| Help text and labels on the page form (see below): `scripts/palefire_modular_help_text.php` | done 2026-12-08; screenshots 01 and 02 retaken |
| Help text on the exhibition paragraph types | to do |
| Section forms grouped (landing sections, guide section, guide text) | done 2026-12-08 |
| Help text on the section and guide block types: `scripts/palefire_section_help_text.php`, with the tidy script’s shared wording and Layout list updated | script written 2026-12-08 |
| Rules inside sections (Publications only for Covers, Cards hidden for Ask, Covers and Fellows) | to do; test with the paragraph widget’s AJAX |

## Help text plan

The field help was written field by field as the form grew. It now has
three problems: scoping prefixes the groups make unnecessary ("Exhibition
pages only:"), labels that confuse two pictures ("Cover image" is the card
picture; "Exhibition title image" is the title page; "Cover label" describes
the title image), and gaps (Mode lists three of its six values; Category
and HTML Section have none; Intro says "above the search form" on every
page).

### Rules for every description

1. What it is, where it shows, an example, what empty does. One or two
   sentences; three at most.
2. No mode prefix once the field sits in a mode's group: the form does the
   scoping.
3. Plain text: typographic quotes (“ ”, ’), American spelling, no HTML
   except Mode's list. Examples in quotes, e.g. “Fellowship”.
4. Say what a visitor sees, not how it is built. Accessibility notes stay
   (alt text, transcripts).
5. Labels: drop “(optional)” (nothing on this form is required, and Drupal
   marks what is). Inside a group, drop the group's name from the label.

### Field by field

| Field | Now | Change |
|---|---|---|
| `field_modular_type` Mode | Lists Page, Guide, Form only, in `<b>` | List all six: Page, Guide, Landing, Form, Exhibition, Exhibitions showcase, one line each, and say it decides which fields appear below |
| `field_intro` Intro text | “…above the search form” | Check where Intro shows for each mode, then say so |
| `field_category` Category | empty | Check what it drives in `palefire.theme`, then describe it |
| `field_exhibit_kicker` Title page label (optional) | “Exhibition pages only: …” | Label “Title page label”; drop the prefix |
| `field_exhibit_subtitle`, `_title_style`, `_keyfacts`, `_action`, `_credit`, `_year`, `_prompt` | “Exhibition pages only: …” | Drop the prefix; keep the rest |
| `field_exhibit_cover` Exhibition title image | “Exhibition pages only: full-screen image behind the title page. Decorative.” | Label “Title image”. Say it is also the exhibition's picture on the Exhibitions page and on cards, and that the Cover label describes it |
| `field_exhibit_cover_title`, `_maker`, `_date`, `_medium`, `_url` | Labels “Cover label: …” | Labels “Title”, “Maker”, “Date”, “Medium”, “Record link” (the group names them); keep the examples |
| `field_image_cover` Cover image | “…shown when this page appears in search results…” | Label “Card picture”. Where it shows (cards and lists of pages) and what empty uses (an exhibition's title image, else the first landing picture) |
| `field_backdrop_image` Background image (optional) | Good | Label “Background image” |
| `field_exhibit_physical` Accompanied a physical exhibition | Duplicates the note's help | No theme code reads it: hide, then retire if empty |
| `field_exhibit_physical_note`, `_physical_post`, `field_exhibit_showcase` | “Exhibition pages only: …” | Drop the prefix |
| `field_exhibit_feature_note` Why it is featured (optional) | “…only, when Featured: …” | Drop the prefix; show it only when Exhibitions showcase is Featured (a dependency rule) |
| `field_showcase_category` | “Showcase pages only: …” | Drop the prefix |
| `field_guide_subjects` | “Guide pages only: …” | Drop the prefix |
| `field_guide_editors` | “Optional. Staff who…” | Drop “Optional.” |
| `field_guide_source` Original LibGuide (optional) | Good | Label without “(optional)”; no theme code reads it, keep for redirects |
| `field_location_display` Map display | “A link only, or a link plus a small map…” | Add that it needs Map search |
| `field_html_elements` HTML Section | empty | No theme code reads it: hide, then retire if empty |
| `field_hours_location`, `field_location_name`, `field_location_query`, `field_exhibit_bios_open`, `field_exhibit_cover_framed`, `field_authorized_editors`, `field_scroll_section` | Good | Keep; style only (quotes) |

Then the same pass on the exhibition paragraph types (Gallery, Entry,
Image, Image group, Audio, Reading, Catalogue record), whose help is
mostly good but long.

### The script

`scripts/palefire_modular_help_text.php` does the page-form rows above in
one pass (dry run by default, `-- apply=1` saves). It changes labels and
help text only. Explicit rewrites: Mode (built from the field's own values,
so Location appears once that mode exists), Intro text, Category, Title
image, the five cover label fields, Card picture, Map display, Credit line,
Exhibition prompt (its old help named a default that no longer exists: empty
means no line) and the physical exhibition checkbox (says it is not used). General
rules on every other field: the mode prefixes go ("…only, when Featured:"
becomes "When Featured:"), "(optional)" leaves labels, straight quotes
turn typographic in help without HTML. Not in it: hiding
`field_exhibit_physical` and `field_html_elements`, and the Featured
dependency rule (UI steps).

`palefire_edit_form_tidy.php` also sets the Card picture label (it
overwrites labels on re-run), so it now says "Card picture" too.

### Order and how

1. Exhibition fields, as their groups are built (Title page, Cover label
   first).
2. Mode, Intro, Category, Card picture: shared by every mode, so check what
   each does before rewording.
3. Guide, Location and Showcase fields with their groups.
4. Retire the unused fields.
5. Paragraph types.

Each step: change the labels and help, update the Editing Exhibitions
guide where it quotes them (the guide uses the labels), retake any
screenshot that shows a changed label, and log it here.

## Log

- **2026-12-09:** `field_audio_links` on Audio (exhibit_audio), made by
  `scripts/palefire_exhibit_audio_links_field.php` (no hand steps): “Where
  to hear the whole interview (optional)”, Link, up to 3, internal or
  external, link text required, right after Speaker and date (in its group
  if it has one); hidden on Manage display, printed by the theme at the
  end of the credit line. Help text: “Shown at the end of the speaker and
  date line. Link text: Louisiana Digital Library, Catalog record or
  Finding aid.” Filled by `scripts/palefire_exhibit_access_links.php`.

- **2026-12-09:** `field_hide_toc`, made by `scripts/palefire_hide_toc.php` (no hand steps): “Hide the table of contents”
  (Boolean, default off) in the Guide group, last. Read by
  `PalefireHooks::hidesToc()` on guides only; hidden on Manage display.
  Ticked on Instagram Statistics and the MODS crosswalk by
  `scripts/palefire_hide_toc.php`. Help text: “For a guide read as one
  report or tool, such as a dashboard: the page drops its table of
  contents column and gives the room to the content.”

- **2026-12-08:** Field Group installed. Title page group created
  (`group_title_page`, Details, open, ID `pf-group-title-page`) with the 11
  title page fields; Mode, Title and Intro moved to the top. First rule
  attempt put on a field with the group's ID as custom selector: never
  fired, deleted. Rule on `group_title_page` itself (Visible, OR,
  `exhibition`) works: hidden for every other mode on a new page, shown on
  British Voices. Editing Exhibitions guide added with five screenshots of
  the form (`scripts/data/editing-exhibitions/`).
- **2026-12-08:** Cover label group (`group_cover_label`, Details, closed,
  ID `pf-group-cover-label`) inside Title page, after the title image and
  Frame the cover, holding the five cover label fields (title, maker, date,
  medium, record link). It follows Title page's rule: hidden for every mode
  but Exhibition on a new page; on British Voices it shows, closed, with its
  four filled fields. Help text plan written.
- **2026-12-08:** Help text script written
  (`scripts/palefire_modular_help_text.php`); the Editing Exhibitions guide
  says "Title image" and mentions Card picture. Screenshot 02 still shows
  "Title page label (optional)": retake it after the script runs.
- **2026-12-08:** Help text script applied on production (33 fields).
  Screenshots 01 (Mode now lists all six modes) and 02 (Title page label
  without “(optional)”) retaken from British Voices.
- **2026-12-08:** Shorter form. Title page now starts closed and Sections
  follow it. Six new groups, all closed: Physical exhibition, Exhibitions
  page, Showcase, Guide, Location, Images; and Listing and access in the
  sidebar (Details Sidebar). Mode rules (Visible, OR) on Physical
  exhibition and Exhibitions page (`exhibition`), Showcase (`showcase`),
  Guide (`guide`), Location (`page`, `landing`, `location`). Tested on a
  new page through every mode, on New from Old Natchez (Sections at 787px,
  was 5,885) and on the Editing Exhibitions guide. Groups added through
  /form-display/add-group, fields placed by Parent and weight in Manage form
  display, rules added on Manage Dependencies.
- **2026-12-08:** Section forms grouped in the production UI: Landing hero,
  Content section, News and events, Section tabs, Guide section and Guide:
  Text (table above). News and events' Cards field hidden from its form
  (not read by the theme; data kept). Tested on Special Collections (every
  section opened), Oral History and the Editing Exhibitions guide. Help
  text for 29 section and guide block types:
  `scripts/palefire_section_help_text.php`; `palefire_edit_form_tidy.php` now
  words its shared fields the same way (typographic quotes, no
  “(optional)”), limits its Link help to Content sections, and lists the
  Covers and Faculty Fellows layouts in the Layout help.

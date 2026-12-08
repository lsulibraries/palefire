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
3. **Title page** group (below).
4. Everything else, ungrouped, in the old order. Sections
   (`field_scroll_section`) near the end.

### Groups

| Group | Type | ID | Open | Fields | Shown for Mode |
|---|---|---|---|---|---|
| Title page (`group_title_page`) | Details | `pf-group-title-page` | yes | kicker, subtitle, title style, title image (`field_exhibit_cover`), frame the cover, key facts, main button, credit line, year, prompt, open biographies | exhibition |

### Dependency rules

Group rules (the ones to keep):

| Target | Controlled by | Condition | Values | State |
|---|---|---|---|---|
| `group_title_page` | `field_modular_type` | Value, Any of these values (OR) | `exhibition` | Visible |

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

The Title page fields among these are now redundant (the group hides them).

## How to set things up

### A group

1. Form display > Add field group > **Details**. Label it; the machine name
   becomes `group_<label>`.
2. Settings: a one-line description, **open by default** for the group an
   editor fills first, closed otherwise, and an **ID** (`pf-group-<name>`).
3. Drag the fields into it (or Show row weights and set each field's
   Parent), then Save.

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

## Which fields each mode uses

From the theme code (`src/Hook/PalefireHooks.php`, `palefire.theme`):

| Mode | Fields |
|---|---|
| all | Title, Intro, Mode, Sections, Authorized editors, URL alias, Published |
| exhibition | Title page group; cover label (`field_exhibit_cover_date`, `_maker`, `_medium`, `_title`, `_url`); `field_exhibit_physical`, `_physical_note`, `_physical_post`; `field_exhibit_showcase`, `field_exhibit_feature_note` |
| showcase | `field_showcase_category` |
| guide | `field_guide_owner`, `field_guide_editors`, `field_guide_subjects`, `field_guide_source` |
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
| Cover label group (closed): the five cover label fields; exhibition | to do |
| Physical exhibition group (closed): accompanied, note, post; exhibition | to do |
| Showcase listing group (closed): exhibitions showcase, why it is featured; exhibition | to do |
| Showcase group: exhibition posts category; showcase | to do |
| Guide group: owner, editors, subjects, original LibGuide; guide | to do |
| Location group (closed): hours, location name, map search, map display; page, landing (and location, if that mode is added) | to do |
| Images group (closed): cover image, background image; all | to do |
| Listing & access in the sidebar (Details Sidebar): category, authorized editors, HTML Section | to do |
| Delete the old field rules each group replaces | to do |
| Gallery form (`exhibit_page`): Lead image group, Wall options group (sheet size, mark), rules on Display | to do; test with the paragraph widget's AJAX |
| Retire unused fields (hide first, delete after checking data) | to do |
| "New exhibition" link that opens the form with Mode set (gin_ui_mods) | idea |
| Dark Gin screenshots in the guide, chosen from the editor's saved Gin setting | idea |
| Screenshots for Display and Add Block in the guide | to do |

## Log

- **2026-12-08:** Field Group installed. Title page group created
  (`group_title_page`, Details, open, ID `pf-group-title-page`) with the 11
  title page fields; Mode, Title and Intro moved to the top. First rule
  attempt put on a field with the group's ID as custom selector: never
  fired, deleted. Rule on `group_title_page` itself (Visible, OR,
  `exhibition`) works: hidden for every other mode on a new page, shown on
  British Voices. Editing Exhibitions guide added with five screenshots of
  the form (`scripts/data/editing-exhibitions/`).

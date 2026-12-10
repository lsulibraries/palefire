# Palefire notes

A small module shipped inside the theme folder. Drupal finds modules there,
so changes ship with the theme's `git pull` and `drush cr`; no separate
repo or deploy is needed. It is enabled on production.

## What it adds

- **Shared Views columns** (`src/Hook/NoteViewsHooks.php`). "Palefire note"
  columns read an element by its key from whichever note form a submission
  belongs to: comment, section, item, page, name, verdict, approved, status,
  reply and version. Webform Views would give each form its own half-empty
  column; these give one column across all forms.
- **Bulk actions** for Views Bulk Operations: *Show publicly* and *Hide from
  public*. Both set the `approved` element (`src/Plugin/Action/`).

The note forms themselves (`newsletter_review`, `page_review`,
`pr_timeline`) are made by the theme's `scripts/palefire_*_webform.php`
scripts.

## The Feedback View

The View was built by hand in the production Views UI (never config YAML).

- **Location:** label "Feedback", machine name `newsletter_notes` (left over
  from its first version), page `/admin/content/feedback`.
- **Access:** "view any webform submission", so anonymous visitors get 403.
- **Filters:**
  - Type is `webform_id`, exposed and limited to the three note forms.
  - "Has a note" (comment longer than 0) hides rows that only have a thumbs
    vote.
- **Look:** styled like My Content through the Views "Rewrite results"
  option, with no CSS:
  - Gin's `marker` pills for Type and Status, plus `marker--published` when
    a note is shown publicly;
  - `marker marker--date` and `submarker--time` for Sent (date format
    `n/j/y g:ia`, split in Twig);
  - Note and Our reply trimmed to 150 characters on a word boundary;
  - Webform submission Operations (a Gin dropbutton, with a destination).
- **Old notes:** Status is blank on notes saved before the Status field
  existed.

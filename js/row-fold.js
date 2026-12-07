/**
 * @file
 * Long lists open folded: a List view's table of more than twelve rows
 * shows its first ten, then "Show all 33 books", which shows the rest in
 * one go (the first of them takes focus, so the keyboard and a screen
 * reader land on what just appeared) and becomes "Show fewer". Beside it,
 * "Showing 10 of 33", polite, so the change is announced. Folding again
 * holds the button where it was on screen, as Oral History's series do
 * (js/tile-views.js). The pick isn't remembered.
 *
 * Drupal.palefireRowFold(table, options) folds one table (it carries
 * data-pf-fold); options:
 * - rows: () => the rows that count now (a filter may hide others: the
 *   Faculty Fellows list's cohorts set [hidden], which this leaves alone;
 *   the fold uses .is-folded of its own).
 * - label: (count) => the button's words, "Show all @count books".
 * Returns { refresh }, to run after the rows that count have changed.
 *
 * Twelve, not ten: a list of eleven or twelve shows whole, so nobody
 * presses a button for one or two more rows. Without this script, and in
 * print, every row shows (_tile-showcase.scss).
 */
(function (Drupal) {
  'use strict';

  const SHOWN = 10;
  const MOST = 12;
  const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const reduceMotion = () => motion.matches || document.documentElement.classList.contains('pf-a11y-motion');
  let uid = 0;

  Drupal.palefireRowFold = (table, options) => {
    const body = table.tBodies[0];
    if (!body) {
      return { refresh() {} };
    }
    if (!body.id) {
      body.id = 'pf-row-fold-' + (++uid);
    }
    const bar = document.createElement('div');
    bar.className = 'pf-row-fold';
    bar.hidden = true;
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'pf-row-fold__button';
    button.setAttribute('aria-expanded', 'false');
    button.setAttribute('aria-controls', body.id);
    const tally = document.createElement('p');
    tally.className = 'pf-row-fold__tally';
    tally.setAttribute('aria-live', 'polite');
    bar.append(button, tally);
    // Right after the table, inside whatever its view hides.
    table.after(bar);

    let open = false;
    const fold = () => {
      const rows = options.rows();
      const all = Array.from(body.rows);
      const folds = rows.length > MOST;
      all.forEach((row) => {
        row.classList.toggle('is-folded', folds && !open && rows.indexOf(row) >= SHOWN);
      });
      bar.hidden = !folds;
      if (!folds) {
        return rows;
      }
      button.setAttribute('aria-expanded', String(open));
      button.textContent = open ? Drupal.t('Show fewer') : options.label(rows.length);
      return rows;
    };
    const say = (rows) => {
      tally.textContent = open
        ? Drupal.t('Showing all @total', { '@total': rows.length })
        : Drupal.t('Showing @shown of @total', { '@shown': SHOWN, '@total': rows.length });
    };

    button.addEventListener('click', () => {
      if (open) {
        const before = button.getBoundingClientRect().top;
        open = false;
        say(fold());
        window.scrollBy({ top: button.getBoundingClientRect().top - before, behavior: 'instant' });
        button.focus({ preventScroll: true });
        return;
      }
      const shown = options.rows().slice(SHOWN);
      open = true;
      say(fold());
      if (!reduceMotion()) {
        shown.forEach((row, i) => {
          row.style.setProperty('--pf-fold-i', String(Math.min(i, 8)));
          row.classList.add('is-unfolding');
          row.addEventListener('animationend', () => row.classList.remove('is-unfolding'), { once: true });
        });
      }
      const link = shown[0] && shown[0].querySelector('a, button');
      if (link) {
        link.focus({ preventScroll: true });
      }
    });

    const refresh = () => {
      open = false;
      const rows = fold();
      // Quiet on the first fold: only a change the visitor made is read.
      tally.textContent = rows.length > MOST ? Drupal.t('Showing @shown of @total', { '@shown': SHOWN, '@total': rows.length }) : '';
    };
    refresh();
    return { refresh };
  };
})(Drupal);

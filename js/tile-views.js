/**
 * @file
 * The Grid / List switch: on the masonry-layout Tile showcase
 * (paragraph--tile-showcase.html.twig, styled in _tile-showcase.scss) and on
 * an exhibition's reading lists (paragraph--exhibit-gallery.html.twig,
 * _exhibition.scss).
 *
 * Sets data-pf-view on the wrapper and aria-pressed on the buttons, and
 * remembers the visitor's pick in this browser (localStorage), so the next
 * page opens the same way. Tile showcases share one pick, reading lists
 * another (the wrapper's data-pf-views names its key); a pick changes every
 * list of its kind on the page at once. The switch is hidden until this
 * runs: without it the grid is simply there. A pick saved as "masonry" or
 * "default" (views that are gone) starts on Grid.
 *
 * The change morphs where the browser can (View Transitions): each card
 * gets a name for the length of the change only, so it never meets the
 * page transitions' own. None with prefers-reduced-motion or the Settings
 * drawer's "Reduce motion" (html.pf-a11y-motion): the view just changes.
 *
 * The switch spans one column of the grid under it, the last, where it
 * stands (--pf-views-w, .pf-tiles__views--column): as wide as a card at the
 * columns of the moment, never narrower than its two buttons. It is
 * measured in the Grid; the List keeps that width until the page is
 * resized, and opened on the List the switch is as wide as its buttons.
 *
 * A carousel's switch (Gallery / List on a default showcase, the Covers
 * shelf and an embedded exhibitions band) stands on the section's index
 * rule instead, as on Faculty Fellows: it moves into .pf-index-rule, and
 * the rule's own link moves under the showcase (.pf-tiles__foot). Without
 * this script the rule keeps its link and the carousel shows alone. A List
 * longer than twelve rows (table[data-pf-fold]) opens on ten, with "Show
 * all" beneath it (Drupal.palefireRowFold, js/row-fold.js).
 *
 * Oral History's series (.pf-series__views, landing.html.twig) open
 * folded: two rows of the grid (four beside the tape deck, the stylesheet's
 * --pf-fold-rows), or eight of the list (twelve beside it), at the columns of the
 * moment, then a "Show more" button that opens as many again in place, the
 * first of them taking focus. Beside it, "Showing 12 of 39"
 * (.pf-series__shown, the button's description). Once it has been pressed, a second button,
 * "Show less", folds them again beside it; once all show, the first one says "Show less" and folds
 * them again, the page held so the button stays where it was under the
 * pointer. The fold follows the view and the width. Without this script
 * every series shows and there is no button.
 */
(function (Drupal, once) {
  'use strict';

  const VIEWS = ['grid', 'list'];
  const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const reduceMotion = () => motion.matches || document.documentElement.classList.contains('pf-a11y-motion');

  const keyOf = (wrapper) => wrapper.dataset.pfViews || 'pf-tile-view';

  const stored = (key) => {
    try {
      const view = window.localStorage.getItem(key);
      return VIEWS.includes(view) ? view : null;
    }
    catch (e) {
      return null;
    }
  };

  const store = (key, view) => {
    try {
      window.localStorage.setItem(key, view);
    }
    catch (e) {
      // Private windows and blocked storage: the switch still works here.
    }
  };

  // The cards of a wrapper: a showcase's tiles, a reading list's covers.
  const itemsOf = (wrapper) => Array.from(wrapper.querySelectorAll('.pf-tiles__item, .pf-exhibit-group__grid > *'));

  // Each wrapper's switch, which may stand on the section's rule (below),
  // outside the wrapper.
  const groups = new WeakMap();

  const set = (wrapper, view) => {
    wrapper.dataset.pfView = view;
    const group = groups.get(wrapper) || wrapper.querySelector('.pf-tiles__views');
    if (group) {
      group.querySelectorAll('[data-pf-view]').forEach((button) => {
        button.setAttribute('aria-pressed', String(button.dataset.pfView === view));
      });
    }
  };

  // A landing section's carousels (a showcase's Gallery shelf, the books,
  // the exhibitions band): the switch stands on the section's index rule,
  // at its right end, as Faculty Fellows' does, and the rule's link (All
  // publications, See all) moves under the section, where it says what
  // lies beyond the list. Not where the section has no rule. Without this
  // script the rule keeps its link and there is no switch.
  const CAROUSELS = '.pf-tiles--shelf, .pf-tiles--covers, .pf-showcase--embed';

  const stand = (wrapper, group) => {
    const inner = wrapper.matches(CAROUSELS) && wrapper.closest('.pf-section__inner');
    const rule = inner && inner.querySelector(':scope > .pf-index-rule');
    if (!rule) {
      return false;
    }
    const link = rule.querySelector('.pf-index-rule__link');
    if (link) {
      const foot = document.createElement('p');
      foot.className = 'pf-tiles__foot';
      foot.append(link);
      wrapper.after(foot);
    }
    group.classList.add('pf-index-rule__views');
    rule.classList.add('pf-index-rule--views');
    rule.append(group);
    return true;
  };

  // A List's long table opens at ten rows (js/row-fold.js).
  const foldTables = (wrapper) => {
    if (!Drupal.palefireRowFold) {
      return;
    }
    wrapper.querySelectorAll('table[data-pf-fold]').forEach((table) => {
      const books = Boolean(table.closest('.pf-tiles--covers'));
      Drupal.palefireRowFold(table, {
        rows: () => Array.from(table.tBodies[0] ? table.tBodies[0].rows : []).filter((row) => !row.hidden),
        label: (count) => books
          ? Drupal.t('Show all @count books', { '@count': count })
          : Drupal.t('Show all @count exhibitions', { '@count': count }),
      });
    });
  };

  let uid = 0;

  const change = (wrapper, view) => {
    if (view === wrapper.dataset.pfView) {
      return;
    }
    const key = keyOf(wrapper);
    store(key, view);
    const wrappers = Array.from(document.querySelectorAll('[data-pf-view-ready]')).filter((other) => keyOf(other) === key);
    const apply = () => wrappers.forEach((other) => set(other, view));
    if (!document.startViewTransition || reduceMotion()) {
      apply();
      return;
    }
    // Only the cards on screen morph; the rest just change.
    const items = itemsOf(wrapper).filter((item) => {
      const rect = item.getBoundingClientRect();
      return rect.bottom > 0 && rect.top < window.innerHeight;
    });
    const id = ++uid;
    items.forEach((item, i) => {
      item.style.viewTransitionName = `pf-tile-${id}-${i}`;
      item.style.viewTransitionClass = 'pf-tile';
    });
    const transition = document.startViewTransition(apply);
    transition.finished.finally(() => {
      items.forEach((item) => {
        item.style.viewTransitionName = '';
        item.style.viewTransitionClass = '';
      });
    });
  };

  // The grids a switch stands over.
  const GRIDS = '.pf-tiles__list, .pf-series__list, .pf-exhibit-group__grid';

  const span = (wrapper, group) => {
    const grid = wrapper.querySelector(GRIDS);
    if (!grid) {
      return;
    }
    // The grid's last column, or null in the list view.
    const lastTrack = () => {
      if (wrapper.dataset.pfView !== 'grid') {
        return null;
      }
      const tracks = getComputedStyle(grid).gridTemplateColumns.split(' ').map(parseFloat).filter((w) => w > 0);
      return tracks.length ? tracks[tracks.length - 1] : undefined;
    };
    const setTrack = (track, resized) => {
      if (track === null) {
        if (resized) {
          group.style.removeProperty('--pf-views-w');
          group.classList.remove('pf-tiles__views--column');
        }
        return;
      }
      if (track !== undefined) {
        group.style.setProperty('--pf-views-w', track + 'px');
        group.classList.add('pf-tiles__views--column');
      }
    };
    const measure = (resized) => setTrack(lastTrack(), resized);
    // First measured with every other component, once the grid is drawn
    // (palefire.js).
    Drupal.palefireMeasureShown(grid, () => ({ track: lastTrack(), width: grid.clientWidth }), (first) => {
      setTrack(first.track, false);
      if ('ResizeObserver' in window) {
        let width = first.width;
        new ResizeObserver(() => {
          if (grid.clientWidth !== width) {
            width = grid.clientWidth;
            measure(true);
          }
        }).observe(grid);
      }
    });
    new MutationObserver(() => measure(false)).observe(wrapper, { attributes: true, attributeFilter: ['data-pf-view'] });
  };

  // Rows shown while folded, by view.
  const FOLD_ROWS = { grid: 2, list: 8 };

  const fold = (wrapper) => {
    const list = wrapper.querySelector('.pf-series__list');
    const items = list ? Array.from(list.children) : [];
    if (!list || items.length < 2) {
      return;
    }
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'pf-series__more';
    button.setAttribute('aria-expanded', 'false');
    if (!list.id) {
      list.id = 'pf-series-list-' + (++uid);
    }
    button.setAttribute('aria-controls', list.id);
    // A slab: the words, then the arrow at the end (the tally is laid over
    // it before the arrow).
    button.innerHTML = '<span></span><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M8 3v10M4 9l4 4 4-4"/></svg>';
    const label = button.querySelector('span');
    // How many show of how many, beside the button and read with it.
    const tally = document.createElement('span');
    tally.className = 'pf-series__shown';
    tally.id = list.id + '-shown';
    button.setAttribute('aria-describedby', tally.id);
    // Once Show more has been pressed and some are still hidden, Show less
    // beside it folds back to the first page.
    const less = document.createElement('button');
    less.type = 'button';
    less.className = 'pf-series__less';
    less.hidden = true;
    less.setAttribute('aria-controls', list.id);
    less.innerHTML = '<span></span><svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M8 13V3M4 7l4-4 4 4"/></svg>';
    less.querySelector('span').textContent = Drupal.t('Show less');
    const bar = document.createElement('div');
    bar.className = 'pf-series__fold';
    bar.append(button, tally, less);
    list.after(bar);

    // Pages of the fold shown: 1 is folded; each Show more adds one.
    let pages = 1;
    let open = false;
    const name = () => {
      button.setAttribute('aria-expanded', String(open));
      button.classList.toggle('is-open', open);
      label.textContent = open ? Drupal.t('Show less') : Drupal.t('Show more');
    };
    const page = () => {
      const cols = getComputedStyle(list).gridTemplateColumns.split(' ').filter(Boolean).length || 1;
      // The stylesheet may ask for more rows (--pf-fold-rows: the grid
      // beside the tape deck, js/series-deck.js).
      const rows = parseInt(getComputedStyle(list).getPropertyValue('--pf-fold-rows'), 10) || FOLD_ROWS[wrapper.dataset.pfView] || FOLD_ROWS.grid;
      return cols * rows;
    };
    // Written only when the page size or the pages shown change: the
    // ResizeObserver below reports once as it starts, and the tally's text
    // swap restyled the page each time.
    let applied = '';
    const apply = (size = page()) => {
      if (applied === size + '/' + pages) {
        return;
      }
      applied = size + '/' + pages;
      const shown = size * pages;
      items.forEach((item, i) => {
        item.hidden = i >= shown;
      });
      open = shown >= items.length;
      bar.hidden = size >= items.length;
      less.hidden = open || pages < 2;
      tally.textContent = Drupal.t('Showing @shown of @total', { '@shown': Math.min(shown, items.length), '@total': items.length });
      name();
    };

    // Fold again, holding Show more where it was on screen.
    const collapse = () => {
      const before = button.getBoundingClientRect().top;
      pages = 1;
      items.forEach((item) => item.classList.remove('is-unfolding'));
      apply();
      window.scrollBy({ top: button.getBoundingClientRect().top - before, behavior: 'instant' });
    };

    less.addEventListener('click', () => {
      collapse();
      // Show less has gone: the focus goes to Show more beside it.
      button.focus({ preventScroll: true });
    });

    button.addEventListener('click', () => {
      if (open) {
        collapse();
        return;
      }
      const hidden = items.filter((item) => item.hidden);
      pages++;
      apply();
      const shown = hidden.filter((item) => !item.hidden);
      shown.forEach((item) => item.classList.add('is-unfolding'));
      const link = shown[0] && shown[0].querySelector('a');
      if (link) {
        link.focus({ preventScroll: true });
      }
    });

    // First folded with every other component's measurements, once the
    // list is drawn (palefire.js): under a landing's first screen, the
    // browser skips it until it comes near.
    Drupal.palefireMeasureShown(list, page, (size) => apply(size));
    if ('ResizeObserver' in window) {
      new ResizeObserver(() => apply()).observe(list);
    }
    new MutationObserver(() => apply()).observe(wrapper, { attributes: true, attributeFilter: ['data-pf-view'] });
  };

  Drupal.behaviors.palefireTileViews = {
    attach(context) {
      once('pf-tile-views', '.pf-tiles--masonry, [data-pf-views]', context).forEach((wrapper) => {
        const group = wrapper.querySelector('.pf-tiles__views');
        if (!group) {
          return;
        }
        groups.set(wrapper, group);
        wrapper.dataset.pfViewReady = '';
        set(wrapper, stored(keyOf(wrapper)) || 'grid');
        group.hidden = false;
        if (!stand(wrapper, group)) {
          span(wrapper, group);
        }
        foldTables(wrapper);
        group.querySelectorAll('[data-pf-view]').forEach((button) => {
          button.addEventListener('click', () => change(wrapper, button.dataset.pfView));
        });
      });
      once('pf-series-fold', '.pf-series__views', context).forEach(fold);
    },
  };
})(Drupal, once);

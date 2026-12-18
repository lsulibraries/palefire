/**
 * @file
 * The Faculty Fellows band (includes/fellows-band.html.twig): the cohort
 * scale and the Gallery / List switch.
 *
 * Gallery shows one cohort's exhibitions band (js/exhibit-showcase.js runs
 * each band); a year on the scale shows that cohort's instead, from its
 * first fellow, and the band's tint takes the cohort's color. List shows
 * every fellow's row; there the scale gains All (where List opens) and a
 * year filters the rows. A name in the list opens that fellow in the
 * Gallery: its cohort, its canvas at the rail's start, the focus on its
 * button (else on the band). Back in Gallery from a List narrowed to a
 * year, the band shows that year.
 *
 * The view is remembered in this browser (localStorage, "pf-fellows-view"),
 * except at the end of a fellow's own exhibition (data-pf-fellows-fixed),
 * which always opens in Gallery, on that fellow.
 * Each change is announced politely. With reduced motion (the OS setting
 * or html.pf-a11y-motion) nothing fades or glides. Without this script the
 * bar stays hidden, the newest cohort's band shows and the list follows it.
 */
(function (Drupal, once) {
  'use strict';

  const KEY = 'pf-fellows-view';
  const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const reduceMotion = () => motion.matches || document.documentElement.classList.contains('pf-a11y-motion');
  const store = {
    get() {
      try {
        return window.localStorage.getItem(KEY);
      }
      catch (e) {
        return null;
      }
    },
    set(value) {
      try {
        window.localStorage.setItem(KEY, value);
      }
      catch (e) {
        // Private browsing: the view just isn't remembered.
      }
    },
  };

  function band(root) {
    const bar = root.querySelector('[data-pf-fellows-bar]');
    const scale = Array.from(root.querySelectorAll('.pf-fellows__cohort'));
    const views = Array.from(root.querySelectorAll('[data-pf-fellows-view]'));
    const bands = Array.from(root.querySelectorAll('[data-pf-fellows-band]'));
    const rows = Array.from(root.querySelectorAll('.pf-fellows__row'));
    const live = root.querySelector('[data-pf-fellows-live]');
    if (!bar || !bands.length) {
      return;
    }
    const current = bands.find((b) => !b.hidden) || bands[0];
    const state = {
      view: 'gallery',
      cohort: current.dataset.pfFellowsBand,
      filter: 'all',
    };
    const label = (key) => {
      const button = scale.find((b) => b.dataset.cohort === key);
      return button ? button.querySelector('.pf-fellows__year').textContent.trim() : key;
    };
    const say = (text) => {
      if (live) {
        live.textContent = text;
      }
    };

    // The pressed year: the band's cohort in Gallery, the rows' filter
    // (All among them) in List. The scale scrolls it into view on phones.
    const press = () => {
      const key = state.view === 'list' ? state.filter : state.cohort;
      scale.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.cohort === key)));
      views.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.pfFellowsView === state.view)));
      const pressed = scale.find((b) => b.dataset.cohort === key);
      const strip = pressed && pressed.parentElement;
      if (strip && strip.scrollWidth > strip.clientWidth) {
        strip.scrollTo({ left: pressed.offsetLeft - strip.offsetLeft - 16, behavior: reduceMotion() ? 'auto' : 'smooth' });
      }
    };

    // A cohort's band shown, its rail set to fellow k at once (its own
    // scroll listener then shows that fellow's label).
    const showCohort = (key, k = 0) => {
      state.cohort = key;
      bands.forEach((b) => {
        b.hidden = b.dataset.pfFellowsBand !== key;
      });
      const shown = bands.find((b) => !b.hidden);
      const rail = shown.querySelector('[data-pf-showcase-scene]');
      const cards = shown.querySelectorAll('[data-pf-showcase-card]');
      if (rail && cards[k]) {
        rail.scrollTo({ left: Math.abs(cards[k].offsetLeft - cards[0].offsetLeft) * (getComputedStyle(rail).direction === 'rtl' ? -1 : 1), behavior: 'instant' });
      }
      // Where js/section-reveal.js hangs the bands, it replays its reveal,
      // quicker; elsewhere the band fades in.
      if (shown.classList.contains('pf-sc-reveal')) {
        shown.dispatchEvent(new CustomEvent('pf-showcase-shown'));
      }
      else if (!reduceMotion() && shown.animate) {
        shown.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 450, easing: 'cubic-bezier(.22, 1, .36, 1)' });
      }
      return shown;
    };

    // Over twelve rows (All), the list opens at ten with "Show all"
    // (js/row-fold.js); a year's few rows show whole.
    const table = root.querySelector('[data-pf-fold]');
    const folded = table && Drupal.palefireRowFold
      ? Drupal.palefireRowFold(table, {
        rows: () => rows.filter((row) => !row.hidden),
        label: (count) => Drupal.t('Show all @count fellows', { '@count': count }),
      })
      : null;

    const filterRows = (key) => {
      state.filter = key;
      let n = 0;
      rows.forEach((row) => {
        row.hidden = key !== 'all' && row.dataset.cohort !== key;
        n += row.hidden ? 0 : 1;
      });
      if (folded) {
        folded.refresh();
      }
      return n;
    };

    const setView = (view, quiet) => {
      state.view = view;
      root.dataset.view = view;
      if (view === 'list') {
        const n = filterRows('all');
        if (!quiet) {
          say(Drupal.t('List: @count fellows', { '@count': n }));
        }
      }
      else {
        if (state.filter !== 'all' && state.filter !== state.cohort) {
          showCohort(state.filter);
        }
        if (!quiet) {
          say(Drupal.t('Gallery: @cohort cohort', { '@cohort': label(state.cohort) }));
        }
      }
      press();
    };

    bar.addEventListener('click', (event) => {
      const viewButton = event.target.closest('[data-pf-fellows-view]');
      if (viewButton) {
        if (viewButton.dataset.pfFellowsView !== state.view) {
          setView(viewButton.dataset.pfFellowsView);
          store.set(state.view);
        }
        return;
      }
      const year = event.target.closest('.pf-fellows__cohort');
      if (!year) {
        return;
      }
      const key = year.dataset.cohort;
      if (state.view === 'list') {
        const n = filterRows(key);
        say(key === 'all'
          ? Drupal.t('All cohorts: @count fellows', { '@count': n })
          : Drupal.t('@cohort cohort: @count fellows', { '@cohort': label(key), '@count': n }));
      }
      else if (key !== state.cohort && key !== 'all') {
        const shown = showCohort(key);
        say(Drupal.t('@cohort cohort: @count fellows', { '@cohort': label(key), '@count': shown.querySelectorAll('[data-pf-showcase-card]').length }));
      }
      press();
    });

    // A name in the list: that fellow in the Gallery.
    root.addEventListener('click', (event) => {
      const open = event.target.closest('.pf-fellows__open');
      if (!open) {
        return;
      }
      state.filter = 'all';
      setView('gallery', true);
      store.set('gallery');
      const shown = showCohort(open.dataset.cohort, parseInt(open.dataset.index, 10) || 0);
      press();
      say(Drupal.t('Gallery: @name, @cohort cohort', { '@name': open.firstChild.textContent.trim(), '@cohort': label(open.dataset.cohort) }));
      if (root.getBoundingClientRect().top < 0) {
        root.scrollIntoView({ behavior: reduceMotion() ? 'auto' : 'smooth', block: 'start' });
      }
      // The button of the fellow now shown, once its label has turned.
      requestAnimationFrame(() => requestAnimationFrame(() => {
        const button = shown.querySelector('.pf-showcase__summary.is-active .pf-exhibit-button');
        const region = shown.querySelector('[data-pf-showcase-carousel]');
        if (button) {
          button.focus({ preventScroll: true });
        }
        else if (region) {
          region.setAttribute('tabindex', '-1');
          region.focus({ preventScroll: true });
        }
      }));
    });

    bar.hidden = false;
    root.classList.add('is-ready');
    if (store.get() === 'list' && !root.hasAttribute('data-pf-fellows-fixed')) {
      setView('list', true);
    }
    else {
      press();
    }
  }

  Drupal.behaviors.palefireFellowsBand = {
    attach(context) {
      once('pf-fellows', '[data-pf-fellows]', context).forEach(band);
    },
  };
})(Drupal, once);

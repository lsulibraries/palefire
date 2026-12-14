/**
 * @file
 * A landing hero's search field, as Combined Search's (js/index-flair.js):
 *
 * - The empty field types out searches to try ([data-pf-examples], the mode
 *   whose examples it takes from data/search-showcase.json), fetched once
 *   the page is idle. It stops while the field is focused or has words, and
 *   with reduced motion the field keeps its own placeholder.
 * - Ctrl+K (⌘K on a Mac) goes to the field ([data-pf-search-key]) while it
 *   is in view, its words chosen to type over, with a key hint at the
 *   field's end for a mouse on a wide screen (_landing-features.scss). So
 *   does the header's Search icon (js/utility-panels.js, through
 *   Drupal.palefireSearchField.focusInView()). A ring opens out from the
 *   field once, so the eye finds it. Scrolled out of view, both open the
 *   header's Search instead, where the reader is.
 *   Not while a drawer or dialog is open, and not on Combined Search, which
 *   has its own.
 */
((Drupal, drupalSettings, once) => {
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const still = () => reducedMotion.matches || document.documentElement.classList.contains('pf-a11y-motion');
  const base = (drupalSettings.path && drupalSettings.path.baseUrl) || '/';
  const SHOWCASE = `${base}themes/custom/palefire/data/search-showcase.json`;
  const isMac = /Mac|iPhone|iPad/.test(navigator.userAgentData?.platform || navigator.platform || '');

  // Searches to try. -------------------------------------------------------------

  const typeExamples = (input) => {
    if (still() || input.value) {
      return;
    }
    const original = input.getAttribute('placeholder') || '';
    let timer = 0;
    let running = false;
    let examples = [];
    let which = 0;
    const wait = (ms, next) => {
      timer = window.setTimeout(next, ms);
    };
    // Back to the field's own words: the scope's, once a scope menu has
    // named another (scope-menu.js), or what it had.
    const stop = () => {
      running = false;
      window.clearTimeout(timer);
      input.setAttribute('placeholder', input.dataset.pfIndexPlaceholder ?? original);
    };
    const type = (word, length) => {
      if (!running) {
        return;
      }
      input.setAttribute('placeholder', word.slice(0, length));
      if (length < word.length) {
        wait(70, () => type(word, length + 1));
      }
      else {
        wait(2000, () => erase(word, length));
      }
    };
    const erase = (word, length) => {
      if (!running) {
        return;
      }
      input.setAttribute('placeholder', word.slice(0, length));
      if (length > 0) {
        wait(28, () => erase(word, length - 1));
      }
      else {
        which = (which + 1) % examples.length;
        wait(450, () => type(examples[which], 1));
      }
    };
    const start = () => {
      if (!input.isConnected || running || input.value || input.dataset.pfScope || document.activeElement === input || document.hidden || !examples.length || still()) {
        return;
      }
      running = true;
      wait(600, () => type(examples[which], 1));
    };
    input.addEventListener('focus', stop);
    input.addEventListener('input', stop);
    input.addEventListener('blur', start);
    document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));
    reducedMotion.addEventListener?.('change', () => (still() ? stop() : start()));
    (window.requestIdleCallback || window.setTimeout)(() => {
      fetch(SHOWCASE)
        .then((response) => (response.ok ? response.json() : {}))
        .catch(() => ({}))
        .then((data) => {
          examples = data.examples?.[input.dataset.pfExamples] || [];
          which = Math.floor(Math.random() * Math.max(1, examples.length));
          start();
        });
    });
  };

  // Ctrl+K. -----------------------------------------------------------------------

  const fields = [];

  const keyHint = (input) => {
    input.setAttribute('aria-keyshortcuts', 'Control+K Meta+K');
    const hint = document.createElement('span');
    hint.className = 'pf-landing__key';
    hint.setAttribute('aria-hidden', 'true');
    const key = document.createElement('kbd');
    key.textContent = isMac ? '⌘K' : 'Ctrl K';
    hint.append(key);
    input.after(hint);
    fields.push(input);
  };

  // In view: the point at the field's middle is the field's, so not off
  // screen and not under the header, a drawer or a dialog.
  const inView = (input) => {
    const box = input.closest('.pf-landing__field') || input;
    const rect = input.getBoundingClientRect();
    const x = rect.left + rect.width / 2;
    const y = rect.top + rect.height / 2;
    if (!rect.width || y < 0 || y > window.innerHeight || x < 0 || x > window.innerWidth) {
      return false;
    }
    const top = document.elementFromPoint(x, y);
    return !!top && box.contains(top);
  };

  // To the page's own field if it is in view: true when it took the focus.
  const focusInView = () => {
    // Combined Search's own (index-flair.js), or a drawer or dialog open.
    if (document.querySelector('[data-pf-index], dialog[open], .offcanvas.show, [aria-modal="true"]:not([hidden])')) {
      return false;
    }
    const input = fields.find((field) => field.isConnected && !field.disabled && field.offsetParent !== null && inView(field));
    if (!input) {
      return false;
    }
    input.focus({ preventScroll: true });
    input.select();
    const box = input.closest('.pf-landing__field');
    // The ring: an outline in the accent that opens out and fades. Animated
    // here, not by a class, so it lies over the field's entrance animation
    // (_entrance.scss) instead of replacing it. Not with reduced motion:
    // the focus frame says it.
    if (box && box.animate && !still()) {
      const ring = 'var(--pf-landing-accent, var(--pf-toc-accent, currentColor))';
      box.animate([
        { outline: `2px solid ${ring}`, outlineOffset: '0' },
        { outline: '2px solid transparent', outlineOffset: '.75rem' },
      ], { duration: 700, easing: 'cubic-bezier(.2, .7, .2, 1)' });
    }
    return true;
  };

  Drupal.palefireSearchField = { focusInView };

  // The header's own listener (js/utility-panels.js) may have run first and
  // sent the keys here already.
  const onKey = (event) => {
    if (event.defaultPrevented || !(event.ctrlKey || event.metaKey) || event.altKey || event.shiftKey || event.key.toLowerCase() !== 'k') {
      return;
    }
    if (focusInView()) {
      event.preventDefault();
    }
  };

  Drupal.behaviors.palefireSearchField = {
    attach(context) {
      once('pf-search-field-examples', '[data-pf-examples]', context).forEach(typeExamples);
      once('pf-search-field-key', '[data-pf-search-key]', context).forEach(keyHint);
      once('pf-search-field-keys', 'html').forEach(() => document.addEventListener('keydown', onKey));
    },
  };
})(Drupal, drupalSettings, once);

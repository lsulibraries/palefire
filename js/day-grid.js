/**
 * @file
 * Day by day as a year planner (includes/day-grid.html.twig).
 *
 * - Each day with entries is a button for its own native popover, which
 *   the browser opens and closes (Esc and a click outside too) and which
 *   hands focus back to the day when it closes. Without this script it
 *   opens centered on the screen.
 * - Here the popover sits beside its day, below it or above when there is
 *   no room, and follows it on scroll; on a phone it is a sheet along the
 *   bottom of the screen (day-grid.scss). Focus moves to the day's date as
 *   it opens, and the open day keeps its outline.
 * - The filled days come in one after another the first time the grid comes
 *   into view, unless motion is reduced or the grid is already on screen.
 */
(function (Drupal, once) {
  'use strict';

  const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const sheet = () => window.matchMedia('(max-width: 35.99rem)').matches;
  const GAP = 8;
  const EDGE = 12;

  function reveal(el) {
    if (reduced() || !('IntersectionObserver' in window)) {
      return;
    }
    const box = el.getBoundingClientRect();
    if (box.top < window.innerHeight && box.bottom > 0) {
      return;
    }
    el.classList.add('is-waiting');
    const observer = new IntersectionObserver((entries) => {
      if (entries.some((entry) => entry.isIntersecting)) {
        el.classList.remove('is-waiting');
        observer.disconnect();
      }
    }, { threshold: 0.2 });
    observer.observe(el);
  }

  function init(root) {
    root.classList.add('is-placed');
    let open = null;
    let day = null;
    let frame = 0;

    function place() {
      frame = 0;
      if (!open || !day) {
        return;
      }
      open.style.maxHeight = '';
      if (sheet()) {
        open.style.left = '';
        open.style.top = '';
        return;
      }
      const box = day.getBoundingClientRect();
      const w = open.offsetWidth;
      const h = open.offsetHeight;
      const vw = document.documentElement.clientWidth;
      const vh = window.innerHeight;
      const below = vh - box.bottom - GAP - EDGE;
      const above = box.top - GAP - EDGE;
      const left = Math.min(Math.max(EDGE, box.left), vw - w - EDGE);
      let top;
      if (h <= below || below >= above) {
        // Below the day, shortened to the room there if need be.
        top = box.bottom + GAP;
        if (h > below) {
          open.style.maxHeight = Math.max(below, 160) + 'px';
        }
      }
      else {
        const fit = Math.min(h, above);
        open.style.maxHeight = h > above ? above + 'px' : '';
        top = box.top - GAP - fit;
      }
      open.style.left = left + 'px';
      open.style.top = top + 'px';
    }

    function follow() {
      if (!frame) {
        frame = window.requestAnimationFrame(place);
      }
    }

    root.querySelectorAll('.pf-day-grid__pop').forEach((pop) => {
      const invoker = root.querySelector('.pf-day-grid__day[popovertarget="' + pop.id + '"]');
      pop.addEventListener('toggle', (event) => {
        if (event.newState === 'open') {
          open = pop;
          day = invoker;
          pop.scrollTop = 0;
          place();
          if (invoker) {
            invoker.classList.add('is-open');
          }
          window.addEventListener('scroll', follow, { passive: true });
          window.addEventListener('resize', follow, { passive: true });
          const date = pop.querySelector('.pf-day-grid__pop-date');
          if (date) {
            date.focus({ preventScroll: true });
          }
          return;
        }
        if (invoker) {
          invoker.classList.remove('is-open');
        }
        if (open === pop) {
          open = null;
          day = null;
          window.removeEventListener('scroll', follow);
          window.removeEventListener('resize', follow);
        }
      });
    });

    reveal(root);
  }

  Drupal.behaviors.palefireDayGrid = {
    attach(context) {
      once('pf-day-grid', '[data-pf-day-grid]', context).forEach(init);
    },
  };
})(Drupal, once);

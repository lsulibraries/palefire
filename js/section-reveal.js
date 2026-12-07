/**
 * @file
 * Modular pages: things that animate in as they scroll into view, once per
 * page load: revealed, they stay (as the Collections tiles do,
 * js/tile-reveal.js).
 * - Section headings (h2: .pf-section__title) slide in from the left as
 *   they come up from $pf-reveal-from (.85) to full opacity. Where the
 *   browser has scroll-driven animations (Chrome, Edge, Safari 26), the
 *   slide follows the scroll in CSS (.pf-reveal--scroll) and no observer
 *   runs; elsewhere it plays once, as before. Not on guides
 *   (<html data-pf-mode="guide">): their headings stay still.
 * - The Events carousel (libcal_gantt_carousel, inside .pf-events-carousel):
 *   once a fifth of it is in view, its day strip, then each day's label,
 *   date, weather, hours and image card brighten and rise into place one
 *   after another.
 * - Exhibitions bands set into a landing (.pf-showcase--embed,
 *   includes/exhibit-carousel.html.twig: Off the Walls, Online and the
 *   Faculty Fellows cohorts on Special Collections): once a fifth of one is
 *   in view, its plate fades up, its canvases slide along the rail and turn
 *   into place, then its wall label, facts, button, object label and
 *   arrows rise in turn (.pf-sc-reveal, _exhibit-showcase.scss); a
 *   Fellows band also brings in its cohort scale and fills its type plates
 *   (.pf-fe-reveal, _fellows-band.scss). Its plate and canvases
 *   (decorative) wait hidden, its text at $pf-reveal-from. The rail stops
 *   snapping while the canvases slide (.is-hanging), or it would follow
 *   the first one and jump back. A cohort switch (js/fellows-band.js,
 *   pf-showcase-shown) replays it quicker. A click, a key or focus in the
 *   band ends it at once. Not on guides or exhibitions.
 * - Request paths (includes/guide-request-paths.html.twig): as each option
 *   comes into view, its stops rise one after another and the line
 *   draws between them (.pf-paths--reveal, _guide.scss).
 *
 * One IntersectionObserver for each kind. The observed element never moves
 * itself: headings slide sideways only (their vertical place, which is all
 * the observer reads, stays put), and the carousel's parts move inside the
 * observed carousel. Off (everything simply shown) for
 * prefers-reduced-motion, the Settings drawer's "Reduce motion"
 * (html.pf-a11y-motion) and without IntersectionObserver; without JS
 * nothing waits: the waiting states (at $pf-reveal-from, never hidden) need .pf-reveal / .pf-ev-reveal,
 * which only this script adds. Anything that receives keyboard focus, or
 * that a TOC link jumps to, is shown at once. Styles: _modular.scss,
 * _events-carousel.scss, _exhibit-showcase.scss, _fellows-band.scss.
 */
(function (Drupal, once) {
  'use strict';

  const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const reduceMotion = () => motion.matches || document.documentElement.classList.contains('pf-a11y-motion');
  // Not the hero's map heading: there only the map's drawing reveals itself.
  const HEADINGS = '.pf-section__title:not(.visually-hidden)';
  const scrollTimelines = window.CSS && CSS.supports && CSS.supports('animation-timeline: view()');

  // Snapping off while the canvases slide: a snap container follows a snap
  // target that moves, so the rail would scroll after the first canvas and
  // jump back when it landed. Back on when the last one lands, or after
  // 3s if its animation never runs.
  function hang(band) {
    const cards = band.querySelectorAll('.pf-showcase__card');
    const last = cards[cards.length - 1];
    if (!last) {
      return;
    }
    band.classList.add('is-hanging');
    let timer = 0;
    const done = (event) => {
      if (event && event.target !== last) {
        return;
      }
      band.classList.remove('is-hanging');
      band.removeEventListener('animationend', done);
      band.removeEventListener('animationcancel', done);
      clearTimeout(timer);
    };
    band.addEventListener('animationend', done);
    band.addEventListener('animationcancel', done);
    timer = setTimeout(done, 3000);
  }

  // Plays a band's reveal; quick (a cohort switch) at .6 speed, from the
  // start even if it has played.
  function playBand(band, quick) {
    band.classList.remove('is-revealed', 'is-instant');
    band.classList.toggle('is-quick', !!quick);
    // Restarts the animations when it plays again.
    void band.offsetWidth;
    hang(band);
    band.classList.add('is-revealed');
  }

  // Shows a band at once, its animations ended.
  function showBand(band) {
    band.classList.add('is-instant', 'is-revealed');
    band.classList.remove('is-hanging');
  }

  Drupal.behaviors.palefireSectionReveal = {
    attach(context) {
      if (!('IntersectionObserver' in window) || reduceMotion()) {
        return;
      }

      // Not on guides, nor on exhibitions, whose galleries bring their
      // heading in with the gallery (js/exhibition.js, _exhibition.scss).
      const still = ['guide', 'exhibition'].includes(document.documentElement.dataset.pfMode);
      const headings = still ? [] : once('pf-section-reveal', HEADINGS, context);
      // Where the browser runs scroll-driven animations, the heading's slide
      // is tied to the scroll itself (.pf-reveal--scroll, _modular.scss): no
      // observer, and it follows the page exactly as it comes up.
      if (headings.length && scrollTimelines) {
        headings.forEach((heading) => heading.classList.add('pf-reveal--scroll'));
      }
      else if (headings.length) {
        const observer = new IntersectionObserver((entries) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              entry.target.classList.add('is-revealed');
              observer.unobserve(entry.target);
            }
          });
        }, { threshold: 0 });
        headings.forEach((heading) => {
          heading.classList.add('pf-reveal');
          observer.observe(heading);
          heading.addEventListener('focus', () => heading.classList.add('is-revealed'));
        });
      }

      once('pf-ev-reveal', '.pf-events-carousel .libcal-day-carousel', context).forEach((carousel) => {
        const observer = new IntersectionObserver(([entry]) => {
          if (entry.isIntersecting && entry.intersectionRatio >= 0.2) {
            carousel.classList.add('is-revealed');
            observer.disconnect();
          }
        }, { threshold: [0, 0.2] });
        observer.observe(carousel);
        carousel.addEventListener('focusin', () => carousel.classList.add('is-revealed'));
        carousel.classList.add('pf-ev-reveal');
      });

      if (!still) {
        once('pf-sc-reveal', '.pf-showcase--embed[data-pf-showcase]', context).forEach((band) => {
          const observer = new IntersectionObserver(([entry]) => {
            if (entry.isIntersecting && entry.intersectionRatio >= 0.2) {
              playBand(band);
              observer.disconnect();
            }
          }, { threshold: [0, 0.2] });
          observer.observe(band);
          const now = () => {
            observer.disconnect();
            showBand(band);
          };
          band.addEventListener('focusin', now);
          band.addEventListener('pointerdown', now);
          band.addEventListener('pf-showcase-shown', () => {
            observer.disconnect();
            playBand(band, true);
          });
          band.classList.add('pf-sc-reveal');
        });

        // The Fellows cohort scale, on its own: in List the bands are
        // hidden, and the scale still comes in.
        once('pf-fe-reveal', '.pf-fellows', context).forEach((root) => {
          const observer = new IntersectionObserver(([entry]) => {
            if (entry.isIntersecting && entry.intersectionRatio >= 0.2) {
              root.classList.add('is-revealed');
              observer.disconnect();
            }
          }, { threshold: [0, 0.2] });
          observer.observe(root);
          root.addEventListener('focusin', () => root.classList.add('is-revealed'));
          root.classList.add('pf-fe-reveal');
        });
      }

      once('pf-paths-reveal', '.pf-paths', context).forEach((paths) => {
        const lines = Array.from(paths.querySelectorAll('.pf-paths__line'));
        const observer = new IntersectionObserver((entries) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              entry.target.classList.add('is-revealed');
              observer.unobserve(entry.target);
            }
          });
        }, { threshold: 0.2 });
        lines.forEach((line) => {
          observer.observe(line);
          line.addEventListener('focusin', () => line.classList.add('is-revealed'));
        });
        paths.classList.add('pf-paths--reveal');
      });
    },
  };
})(Drupal, once);

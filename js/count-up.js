/**
 * @file
 * Figures that count up to their number once scrolled into view, as
 * Combined Search's counts do (index-flair.js): one second, easing out,
 * from 0. "100+", "$3,000", "~250,000": only the digits count, whatever
 * stands before or after them stays. An ordinal ("15th c.") stays as it
 * is: it would count through "1th", "2th". The counting copy is aria-hidden
 * beside the figure as written (paragraph--tile-showcase.html.twig), so
 * screen readers hear the number once. Runs once per figure; with reduced
 * motion, or without IntersectionObserver, the figure is simply there.
 * Each figure keeps its full width from the start (min-width in ch from
 * the final text, with tabular digits), so nothing beside it moves.
 * It also lets charts marked data-pf-grow (the program year) grow in once
 * seen, under the same conditions.
 */
((Drupal, once) => {
  const COUNT_MS = 1000;
  const still = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.classList.contains('pf-a11y-motion');
  const format = new Intl.NumberFormat(document.documentElement.lang || 'en');

  const count = (element) => {
    const text = element.dataset.pfCountTo || element.textContent.trim();
    const match = text.match(/^(\D*?)(\d[\d,]*)(.*)$/);
    const target = match ? parseInt(match[2].replace(/\D/g, ''), 10) : NaN;
    if (!match || !(target > 1) || /^(st|nd|rd|th)\b/.test(match[3])) {
      return;
    }
    const start = performance.now();
    const step = (now) => {
      const t = Math.min(1, (now - start) / COUNT_MS);
      const eased = 1 - (1 - t) ** 3;
      element.textContent = t < 1 ? `${match[1]}${format.format(Math.round(target * eased))}${match[3]}` : text;
      if (t < 1) {
        window.requestAnimationFrame(step);
      }
    };
    window.requestAnimationFrame(step);
  };

  // Charts whose bars grow in once seen ([data-pf-grow], the program year):
  // is-armed draws them empty, is-grown lets them grow (the timing is in
  // _tile-showcase.scss). Armed only here, so without this script, or with
  // less motion, they are simply there.
  Drupal.behaviors.palefireGrow = {
    attach(context) {
      const charts = once('pf-grow', '[data-pf-grow]', context);
      if (!charts.length || still() || !('IntersectionObserver' in window)) {
        return;
      }
      const watcher = new IntersectionObserver((records) => {
        records.forEach((record) => {
          if (record.isIntersecting) {
            watcher.unobserve(record.target);
            record.target.classList.replace('is-armed', 'is-grown');
          }
        });
      }, { threshold: 0.5 });
      charts.forEach((chart) => {
        chart.classList.add('is-armed');
        watcher.observe(chart);
      });
    },
  };

  Drupal.behaviors.palefireCountUp = {
    attach(context) {
      const figures = once('pf-count-up', '[data-pf-count-up]', context);
      if (!figures.length || still() || !('IntersectionObserver' in window)) {
        return;
      }
      const watcher = new IntersectionObserver((records) => {
        records.forEach((record) => {
          if (record.isIntersecting) {
            watcher.unobserve(record.target);
            count(record.target);
          }
        });
      }, { threshold: 0.6 });
      figures.forEach((figure) => {
        const text = figure.textContent.trim();
        const match = text.match(/^(\D*?)(\d[\d,]*)(.*)$/);
        if (!match || !(parseInt(match[2].replace(/\D/g, ''), 10) > 1) || /^(st|nd|rd|th)\b/.test(match[3])) {
          return;
        }
        figure.style.minWidth = `${text.length}ch`;
        // Waits at 0 ("$0", "0+") until it is seen.
        figure.textContent = `${match[1]}0${match[3]}`;
        figure.dataset.pfCountTo = text;
        watcher.observe(figure);
      });
    },
  };
})(Drupal, once);

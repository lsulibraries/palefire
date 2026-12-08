/**
 * @file
 * Changes by week (includes/change-chart.html.twig).
 *
 * - Count / Share: the switch shows (it is hidden without JavaScript) and
 *   sets the figure's data-mode, which change-chart.scss draws from.
 * - Esc hides the hover card until the pointer leaves the week, so it never
 *   has to be moved away from to be read past (WCAG 1.4.13).
 * - The bars rise from the baseline the first time the chart comes into
 *   view, unless motion is reduced or the chart is already on screen.
 */
(function (Drupal, once) {
  'use strict';

  const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  Drupal.behaviors.pfChangeChart = {
    attach(context) {
      once('pf-change-chart', '[data-pf-change-chart]', context).forEach((chart) => {
        const sw = chart.querySelector('.pf-change-chart__switch');
        const buttons = sw ? Array.from(sw.querySelectorAll('[data-mode]')) : [];
        if (sw && buttons.length) {
          sw.hidden = false;
          buttons.forEach((button) => {
            button.addEventListener('click', () => {
              chart.dataset.mode = button.dataset.mode;
              buttons.forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
            });
          });
        }

        chart.addEventListener('keydown', (event) => {
          if (event.key === 'Escape') {
            chart.classList.add('is-quiet');
          }
        });
        document.addEventListener('keydown', (event) => {
          if (event.key === 'Escape' && chart.matches(':hover')) {
            chart.classList.add('is-quiet');
          }
        });
        chart.addEventListener('pointerout', (event) => {
          const week = event.target.closest('.pf-change-chart__week');
          if (week && !week.contains(event.relatedTarget)) {
            chart.classList.remove('is-quiet');
          }
        });

        if (reduced() || !('IntersectionObserver' in window)) {
          return;
        }
        const box = chart.getBoundingClientRect();
        if (box.top < window.innerHeight && box.bottom > 0) {
          return;
        }
        chart.classList.add('is-waiting');
        const observer = new IntersectionObserver((entries) => {
          if (entries.some((entry) => entry.isIntersecting)) {
            chart.classList.remove('is-waiting');
            observer.disconnect();
          }
        }, { threshold: 0.3 });
        observer.observe(chart);
      });
    },
  };
})(Drupal, once);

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
 *
 * Kinds of work (includes/change-pie.html.twig): the week picker shows, and
 * choosing a week redraws the ring, the legend's counts and shares and the
 * center total, and says the week's figures to screen readers. The ring
 * draws itself in the first time it comes into view, as the bars rise.
 */
(function (Drupal, once) {
  'use strict';

  const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Holds an element in is-waiting until it first comes into view.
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
    }, { threshold: 0.3 });
    observer.observe(el);
  }

  function pie(root) {
    let options;
    try {
      options = JSON.parse(root.dataset.options || '[]');
    }
    catch (e) {
      return;
    }
    const pick = root.querySelector('.pf-change-pie__pick');
    const select = root.querySelector('.pf-change-pie__select');
    if (!pick || !select || options.length < 2) {
      return;
    }
    const slices = root.querySelectorAll('.pf-change-pie__slice');
    const items = root.querySelectorAll('.pf-change-pie__item');
    const label = root.querySelector('[data-pf-cp-label]');
    const total = root.querySelector('[data-pf-cp-total]');
    const live = root.querySelector('[data-pf-cp-live]');
    pick.hidden = false;
    select.addEventListener('change', () => {
      const option = options[Number(select.value)];
      if (!option) {
        return;
      }
      const words = [];
      option.slices.forEach((slice, i) => {
        if (slices[i]) {
          slices[i].style.setProperty('--pf-cp-dash', slice.dash);
          slices[i].style.setProperty('--pf-cp-offset', slice.offset);
        }
        const item = items[i];
        if (item) {
          item.querySelector('[data-pf-cp-count]').textContent = slice.count;
          item.querySelector('[data-pf-cp-percent]').textContent = slice.percent;
          item.classList.toggle('is-zero', !slice.count);
          if (slice.count) {
            words.push(Drupal.t('@kind @count, @percent%', {
              '@kind': item.querySelector('.pf-change-pie__label').textContent,
              '@count': slice.count,
              '@percent': slice.percent,
            }));
          }
        }
      });
      label.textContent = option.label;
      total.textContent = option.total.toLocaleString('en-US');
      live.textContent = Drupal.t('@label: @count changes.', { '@label': option.label, '@count': option.total }) + ' ' + words.join(', ') + '.';
    });
  }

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

        reveal(chart);
      });
      once('pf-change-pie', '[data-pf-change-pie]', context).forEach((root) => {
        pie(root);
        reveal(root);
      });
    },
  };
})(Drupal, once);

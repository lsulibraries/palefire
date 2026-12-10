/**
 * @file
 * The Collections cabinet's chart tooltips (Yours to Explore on /v2/special,
 * includes/collections-cabinet.html.twig).
 *
 * Each chart category shows its tooltip on hover and keyboard focus by CSS
 * alone (_cabinet.scss). This adds what CSS can't:
 * - Esc hides the tooltip that is showing (WCAG 1.4.13, dismissible) until
 *   the pointer or focus leaves its category.
 * - A segment of the strip chart (the colored bar, hidden from screen
 *   readers) shows the tooltip of its entry in the key below.
 * - While an open drawer's row is stuck under the breadcrumb bar, the page
 *   gets .pf-cabinet-stuck and the row's height (--pf-cabinet-stuck-h), so
 *   the reading rail starts under it (_cabinet.scss).
 */
(function (Drupal, once) {
  const HOST = '.pf-cabinet__tip-host';

  Drupal.behaviors.palefireCabinet = {
    attach(context) {
      once('pf-cabinet', '.pf-cabinet__chart', context).forEach((chart) => {
        const hosts = Array.from(chart.querySelectorAll(HOST));
        const reset = (host) => host.classList.remove('is-tip-off');
        hosts.forEach((host) => {
          host.addEventListener('pointerleave', () => reset(host));
          host.addEventListener('blur', () => reset(host));
        });

        chart.querySelectorAll('[data-pf-tip-for]').forEach((part) => {
          const host = hosts[Number(part.dataset.pfTipFor)];
          if (!host) {
            return;
          }
          part.addEventListener('pointerenter', () => host.classList.add('is-tip'));
          part.addEventListener('pointerleave', () => {
            host.classList.remove('is-tip');
            reset(host);
          });
        });

        chart.addEventListener('keydown', (event) => {
          if (event.key === 'Escape') {
            hosts.forEach((host) => {
              if (host.matches(':hover, :focus-visible, .is-tip')) {
                host.classList.add('is-tip-off');
              }
            });
          }
        });
      });

      once('pf-cabinet-stuck', '.pf-cabinet', context).forEach((cabinet) => {
        const root = document.documentElement;
        let frame = 0;
        let was = false;
        const check = () => {
          frame = 0;
          const row = cabinet.querySelector('.pf-cabinet__drawer[open] > .pf-cabinet__row');
          let stuck = false;
          if (row && getComputedStyle(row).position === 'sticky') {
            const top = parseFloat(getComputedStyle(row).top) || 0;
            const box = row.getBoundingClientRect();
            const drawer = row.parentElement.getBoundingClientRect();
            // Stuck: pinned at its top while the rest of its drawer runs on
            // below it.
            stuck = Math.abs(box.top - top) < 1 && drawer.top < top - 1 && drawer.bottom > box.bottom + 1;
            if (stuck) {
              root.style.setProperty('--pf-cabinet-stuck-h', Math.round(box.height) + 'px');
            }
          }
          if (stuck !== was) {
            root.classList.toggle('pf-cabinet-stuck', stuck);
            was = stuck;
          }
        };
        const queue = () => {
          if (!frame) {
            frame = requestAnimationFrame(check);
          }
        };
        root.classList.add('pf-has-cabinet');
        window.addEventListener('scroll', queue, { passive: true });
        window.addEventListener('resize', queue, { passive: true });
        cabinet.addEventListener('toggle', queue, true);
        queue();
      });

      // Esc with the pointer over a segment or a category, focus elsewhere.
      once('pf-cabinet-esc', 'html', context).forEach(() => {
        document.addEventListener('keydown', (event) => {
          if (event.key !== 'Escape') {
            return;
          }
          document.querySelectorAll(HOST + ':is(:hover, .is-tip)').forEach((host) => host.classList.add('is-tip-off'));
        });
      });
    },
  };
}(Drupal, once));

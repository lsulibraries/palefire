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

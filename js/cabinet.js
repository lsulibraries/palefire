/**
 * @file
 * The Collections cabinet's chart tooltips and photo film (Yours to Explore
 * on /v2/special, includes/collections-cabinet.html.twig).
 *
 * Each chart category shows its tooltip on hover and keyboard focus by CSS
 * alone (_cabinet.scss). This adds what CSS can't:
 * - Esc hides the tooltip that is showing (WCAG 1.4.13, dismissible) until
 *   the pointer or focus leaves its category.
 * - A part of a strip, column or zoom chart (the drawing, hidden from
 *   screen readers) shows the tooltip of its entry (the key or the row).
 * - The film of an open drawer's photos: Previous and Next scroll it by
 *   most of its width, and turn off at its ends.
 * - The timeline (University Archives' years): a playhead sweeps 1830 to
 *   2030 when its drawer opens, each bar growing as it passes
 *   (--pf-cabinet-now, .is-sweeping); then, over the tracks, a year cursor
 *   follows the pointer, names the year and how many record groups were at
 *   work, and lights them (.is-scrub, .is-on). Reduced motion draws the
 *   bars whole and keeps the cursor.
 * - While an open drawer's row is stuck under the breadcrumb bar, the row
 *   gets .is-stuck (its glass) and the reading rail .is-cabinet-stuck and
 *   the row's height (--pf-cabinet-stuck-h), so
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

      once('pf-cabinet-film', '.pf-cabinet__band--film', context).forEach((band) => {
        const film = band.querySelector('.pf-cabinet__film');
        const steps = Array.from(band.querySelectorAll('[data-pf-step]'));
        if (!film || !steps.length) {
          return;
        }
        const still = window.matchMedia('(prefers-reduced-motion: reduce)');
        const ends = () => {
          const max = film.scrollWidth - film.clientWidth - 1;
          const at = Math.abs(film.scrollLeft);
          steps.forEach((step) => {
            step.disabled = Number(step.dataset.pfStep) < 0 ? at <= 1 : at >= max;
          });
        };
        steps.forEach((step) => {
          step.addEventListener('click', () => {
            const rtl = getComputedStyle(film).direction === 'rtl' ? -1 : 1;
            film.scrollBy({
              left: Number(step.dataset.pfStep) * rtl * film.clientWidth * 0.8,
              behavior: still.matches || document.documentElement.classList.contains('pf-a11y-motion') ? 'auto' : 'smooth',
            });
          });
        });
        film.addEventListener('scroll', ends, { passive: true });
        band.closest('.pf-cabinet__drawer').addEventListener('toggle', ends);
        window.addEventListener('resize', ends, { passive: true });
        ends();
      });

      once('pf-cabinet-stuck', '.pf-cabinet', context).forEach((cabinet) => {
        // Only the row and the rail change, never <html>: a class or a
        // custom property there restyles every element on the page, which
        // made switching drawers stutter.
        const rail = document.querySelector('.pf-modular--toc-rail > .pf-sidebar.pf-modular__sidebar');
        let frame = 0;
        let pinned = null;
        let height = '';
        const check = () => {
          frame = 0;
          const row = cabinet.querySelector('.pf-cabinet__drawer[open] > .pf-cabinet__row');
          let stuck = false;
          if (row) {
            const box = row.getBoundingClientRect();
            const drawer = row.parentElement.getBoundingClientRect();
            // Stuck: held below its drawer's top edge (it has scrolled past
            // the bars) while the rest of the drawer runs on below it.
            // Geometry only, so nothing forces a restyle.
            stuck = box.top > drawer.top + 1 && drawer.bottom > box.bottom + 1;
            const h = Math.round(box.height) + 'px';
            if (stuck && rail && h !== height) {
              rail.style.setProperty('--pf-cabinet-stuck-h', h);
              height = h;
            }
          }
          const now = stuck ? row : null;
          if (now !== pinned) {
            if (pinned) {
              pinned.classList.remove('is-stuck');
            }
            if (now) {
              now.classList.add('is-stuck');
            }
            if (rail && !now !== !pinned) {
              rail.classList.toggle('is-cabinet-stuck', !!now);
            }
            pinned = now;
          }
        };
        const queue = () => {
          if (!frame) {
            frame = requestAnimationFrame(check);
          }
        };
        if (rail) {
          rail.classList.add('pf-has-cabinet');
        }
        window.addEventListener('scroll', queue, { passive: true });
        window.addEventListener('resize', queue, { passive: true });
        cabinet.addEventListener('toggle', queue, true);
        queue();
      });

      once('pf-cabinet-timeline', '.pf-cabinet__timeline', context).forEach((line) => {
        const drawer = line.closest('.pf-cabinet__drawer');
        const label = line.querySelector('.pf-cabinet__playhead span');
        const cursor = line.querySelector('.pf-cabinet__cursor');
        const chip = cursor ? cursor.querySelector('span') : null;
        const track = line.querySelector('.pf-cabinet__track');
        const rows = Array.from(line.querySelectorAll('.pf-cabinet__year')).map((row) => ({
          row,
          online: row.classList.contains('is-online'),
          spans: Array.from(row.querySelectorAll('[data-from]')).map((bar) => [Number(bar.dataset.from), Number(bar.dataset.to)]),
        }));
        const still = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.classList.contains('pf-a11y-motion');
        let frame = 0;

        const stop = () => {
          cancelAnimationFrame(frame);
          line.classList.remove('is-sweeping');
          line.style.removeProperty('--pf-cabinet-now');
        };
        const sweep = () => {
          stop();
          if (still()) {
            return;
          }
          const start = performance.now();
          const step = (now) => {
            const k = Math.min(1, (now - start) / 2400);
            const eased = k < 0.5 ? 2 * k * k : 1 - ((-2 * k + 2) ** 2) / 2;
            const year = 1830 + eased * 200;
            line.style.setProperty('--pf-cabinet-now', year.toFixed(2));
            if (label) {
              label.textContent = Math.round(year);
            }
            if (k < 1) {
              frame = requestAnimationFrame(step);
            }
            else {
              stop();
            }
          };
          line.style.setProperty('--pf-cabinet-now', '1830');
          line.classList.add('is-sweeping');
          frame = requestAnimationFrame(step);
        };
        if (drawer) {
          drawer.addEventListener('toggle', () => (drawer.open ? sweep() : stop()));
        }

        const clear = () => {
          line.classList.remove('is-scrub');
          rows.forEach((item) => item.row.classList.remove('is-on'));
        };
        line.addEventListener('pointermove', (event) => {
          if (!track || !cursor || event.pointerType === 'touch' || line.classList.contains('is-sweeping')) {
            return;
          }
          const box = track.getBoundingClientRect();
          const k = (event.clientX - box.left) / box.width;
          if (k < 0 || k > 1) {
            clear();
            return;
          }
          const year = Math.round(1830 + k * 200);
          let groups = 0;
          rows.forEach((item) => {
            const on = item.spans.some(([from, to]) => year >= from && year <= to);
            item.row.classList.toggle('is-on', on);
            if (on && !item.online) {
              groups += 1;
            }
          });
          line.classList.add('is-scrub');
          cursor.style.left = (k * 100) + '%';
          cursor.style.setProperty('--pf-cabinet-k', k.toFixed(3));
          chip.textContent = year + ' \u00b7 ' + Drupal.formatPlural(groups, '1 record group', '@count record groups');
        });
        line.addEventListener('pointerleave', clear);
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

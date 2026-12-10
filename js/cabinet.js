/**
 * @file
 * The Collections cabinet's chart tooltips (Yours to Explore
 * on /v2/special, includes/collections-cabinet.html.twig).
 *
 * Each chart category shows its tooltip on hover and keyboard focus by CSS
 * alone (_cabinet.scss). This adds what CSS can't:
 * - Esc hides the tooltip that is showing (WCAG 1.4.13, dismissible) until
 *   the pointer or focus leaves its category.
 * - A part of a strip, column or zoom chart (the drawing, hidden from
 *   screen readers) shows the tooltip of its entry (the key or the row).
 * - The timeline (University Archives' years): a playhead sweeps 1830 to
 *   2030 when its drawer opens, each bar growing as it passes
 *   (--pf-cabinet-now, .is-sweeping); then, over the tracks, a year cursor
 *   follows the pointer, names the year and how many record groups were at
 *   work, and lights them (.is-scrub, .is-on). Reduced motion draws the
 *   bars whole and keeps the cursor.
 * - Once an open drawer's row has scrolled under the breadcrumb bar, the
 *   bar carries the drawer: a last crumb with its name (back to its row),
 *   Close drawer at the bar's end and a line for how far through the drawer
 *   the reader is (--pf-cabinet-p); all taken away when the row comes back
 *   or the drawer ends (_cabinet.scss).
 * - Opening a drawer below an open one closes that one (the shared name),
 *   and its height leaves the page above: the new drawer's row is brought
 *   to just under the breadcrumb bar in the same frame, so it opens in view
 *   instead of partway through.
 * - An open drawer's figures count up from zero to their value, the words
 *   around them as written; screen readers get the value only. Not with
 *   reduced motion.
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

      once('pf-cabinet-bar', '.pf-cabinet', context).forEach((cabinet) => {
        const bar = document.querySelector('.pf-landing__bar');
        const list = bar ? bar.querySelector('.breadcrumb') : null;
        const inner = bar ? bar.querySelector('.pf-landing__bar-inner') : null;
        if (!list || !inner) {
          return;
        }
        // Built once, put in the bar only while they are needed (a hidden
        // last crumb would change which crumbs phones keep, _landing-features.scss).
        const crumb = document.createElement('li');
        crumb.className = 'breadcrumb-item pf-breadcrumb__drawer';
        const back = document.createElement('button');
        back.type = 'button';
        back.className = 'pf-breadcrumb__toc';
        const label = document.createElement('span');
        label.className = 'pf-breadcrumb__section-label';
        const hint = document.createElement('span');
        hint.className = 'visually-hidden';
        hint.textContent = ', ' + Drupal.t('back to its start');
        back.append(label, hint);
        crumb.append(back);
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'pf-cabinet-close';
        close.textContent = Drupal.t('Close drawer');
        const line = document.createElement('span');
        line.className = 'pf-cabinet-progress';
        line.setAttribute('aria-hidden', 'true');
        let current = null;
        let frame = 0;

        const cover = () => Math.max(0, bar.getBoundingClientRect().bottom);
        const toRow = (row) => {
          window.scrollTo({ top: Math.max(0, row.getBoundingClientRect().top + window.scrollY - cover() - 8), behavior: 'auto' });
          row.focus({ preventScroll: true });
        };
        const show = (drawer) => {
          if (drawer === current) {
            return;
          }
          current = drawer;
          if (!drawer) {
            crumb.remove();
            close.remove();
            line.remove();
            return;
          }
          const name = drawer.querySelector('.pf-cabinet__name');
          label.textContent = name.textContent.trim();
          close.setAttribute('aria-label', Drupal.t('Close drawer: @name', { '@name': name.textContent.trim() }));
          list.append(crumb);
          inner.append(close, line);
        };
        const check = () => {
          frame = 0;
          const row = cabinet.querySelector('.pf-cabinet__drawer[open] > .pf-cabinet__row');
          // Drawers show from 64rem of room only; the phone menu has none.
          if (!row || !row.offsetParent) {
            show(null);
            return;
          }
          const top = cover();
          const box = row.parentElement.getBoundingClientRect();
          const gone = row.getBoundingClientRect().bottom <= top;
          show(gone && box.bottom > top + 48 ? row.parentElement : null);
          if (current) {
            const run = box.height - (window.innerHeight - top);
            const p = run > 0 ? Math.min(1, Math.max(0, (top - box.top) / run)) : 1;
            line.style.setProperty('--pf-cabinet-p', p.toFixed(3));
          }
        };
        const queue = () => {
          if (!frame) {
            frame = requestAnimationFrame(check);
          }
        };
        back.addEventListener('click', () => {
          if (current) {
            toRow(current.querySelector('.pf-cabinet__row'));
          }
        });
        close.addEventListener('click', () => {
          if (!current) {
            return;
          }
          const drawer = current;
          const row = drawer.querySelector('.pf-cabinet__row');
          drawer.open = false;
          show(null);
          toRow(row);
        });
        window.addEventListener('scroll', queue, { passive: true });
        window.addEventListener('resize', queue, { passive: true });
        cabinet.addEventListener('toggle', queue, true);
        queue();
      });

      once('pf-cabinet-switch', '.pf-cabinet', context).forEach((cabinet) => {
        cabinet.addEventListener('click', (event) => {
          const row = event.target.closest('.pf-cabinet__drawer:not([open]) > .pf-cabinet__row');
          const before = cabinet.querySelector('.pf-cabinet__drawer[open]');
          if (event.defaultPrevented || !row || !before || !(before.compareDocumentPosition(row) & Node.DOCUMENT_POSITION_FOLLOWING)) {
            return;
          }
          // Open it here rather than by the summary's default, so the
          // collapse and the scroll land before the next paint. The drawer
          // closing above goes without its fold (.is-instant), or the page
          // would keep shrinking above the new row after the scroll.
          event.preventDefault();
          before.classList.add('is-instant');
          row.parentElement.open = true;
          requestAnimationFrame(() => requestAnimationFrame(() => before.classList.remove('is-instant')));
          // The header and the breadcrumb bar, by their sizes: the bar may not
          // be pinned yet when the page lands there.
          const header = document.querySelector('.pf-header');
          const bar = document.querySelector('.pf-landing__bar');
          const top = (header ? Math.max(0, header.getBoundingClientRect().bottom) : 0) + (bar ? bar.offsetHeight : 0);
          window.scrollTo({ top: Math.max(0, row.getBoundingClientRect().top + window.scrollY - top - 8), behavior: 'instant' });
        });
      });

      once('pf-cabinet-count', '.pf-cabinet__drawer', context).forEach((drawer) => {
        // Each figure: its number counts up, the words around it ("+",
        // "million+", "th c.") stay. The written value is what screen
        // readers get; the counting copy is hidden from them.
        const values = Array.from(drawer.querySelectorAll('.pf-cabinet__value')).map((el) => {
          const text = el.textContent.trim();
          const match = text.match(/^([^\d]*)(\d[\d,]*)(.*)$/);
          // Not an ordinal ("15th c."): it would count through "1th", "2th".
          if (!match || /^(st|nd|rd|th)\b/.test(match[3])) {
            return null;
          }
          const said = document.createElement('span');
          said.className = 'visually-hidden';
          said.textContent = text;
          const shown = document.createElement('span');
          shown.setAttribute('aria-hidden', 'true');
          shown.textContent = text;
          el.replaceChildren(said, shown);
          return { shown, text, before: match[1], after: match[3], to: Number(match[2].replace(/,/g, '')), commas: match[2].includes(',') };
        }).filter(Boolean);
        if (!values.length) {
          return;
        }
        const still = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.classList.contains('pf-a11y-motion');
        const format = (n, commas) => (commas ? n.toLocaleString('en-US') : String(n));
        let frame = 0;
        drawer.addEventListener('toggle', () => {
          cancelAnimationFrame(frame);
          if (!drawer.open || still()) {
            values.forEach((v) => { v.shown.textContent = v.text; });
            return;
          }
          const start = performance.now() + 150;
          const step = (now) => {
            const k = Math.min(1, Math.max(0, (now - start) / 1400));
            const eased = 1 - Math.pow(1 - k, 4);
            values.forEach((v) => {
              v.shown.textContent = k >= 1 ? v.text : v.before + format(Math.round(v.to * eased), v.commas) + v.after;
            });
            if (k < 1) {
              frame = requestAnimationFrame(step);
            }
          };
          frame = requestAnimationFrame(step);
        });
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

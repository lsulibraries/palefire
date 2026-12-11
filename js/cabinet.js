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
 * - Remembered and recorded (Oral History): a playhead sweeps 1870 to 2020
 *   when its drawer opens, the rows and the river drawn as it passes and
 *   each recording lit when it is reached (.is-ahead until then); then the
 *   same year cursor, its year named in the axis, which stays under the
 *   breadcrumb bar (CSS). Both set the river's figures beside it: how many
 *   series remember the year and how many were recorded in it.
 * - Once an open drawer's row has scrolled under the breadcrumb bar, the
 *   bar carries the drawer: a last crumb with its name (back to its row),
 *   Close drawer at the bar's end and a line for how far through the drawer
 *   the reader is (--pf-cabinet-p); all taken away when the row comes back
 *   or the drawer ends (_cabinet.scss).
 * - Opening a drawer below an open one closes that one (the shared name),
 *   and its height leaves the page above: the new drawer's row is brought
 *   to just under the breadcrumb bar in the same frame, so it opens in view
 *   instead of partway through.
 * - The gallery beside the closed rows: pointing at a row (or focusing it)
 *   crossfades that collection's layer in, loading its photos the first
 *   time (data-pf-src); leaving the rows brings back the mixed layer. The
 *   drift runs only while the gallery is on screen and the page is shown,
 *   never with reduced motion, and its pause button holds it (WCAG 2.2.2);
 *   it also holds under the pointer and while the viewer is open. A photo
 *   clicked opens on the exhibitions' stage, at its place among its
 *   drawer's photos (the drawer's View the photos links, guide-gallery.js).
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

      // Each row is numbered under its section: 4.1, 4.2 ... where the
      // section's own number (04, in the rule above its heading) is 4.
      once('pf-cabinet-numbers', '.pf-cabinet', context).forEach((cabinet) => {
        const rule = Array.from(document.querySelectorAll('.pf-index-rule__num'))
          .filter((num) => num.compareDocumentPosition(cabinet) & Node.DOCUMENT_POSITION_FOLLOWING)
          .pop();
        const section = rule ? parseInt(rule.textContent, 10) : 0;
        if (!section) {
          return;
        }
        ['.pf-cabinet__menu-item .pf-cabinet__no', '.pf-cabinet__drawer > .pf-cabinet__row > .pf-cabinet__no'].forEach((selector) => {
          cabinet.querySelectorAll(selector).forEach((no, i) => {
            no.textContent = section + '.' + (i + 1);
          });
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

      // Remembered and recorded: a playhead sweep on opening, then a year
      // cursor under the pointer, as the timeline's, named in the sticky
      // axis; the series whose lines reach that year light (.is-on), and the
      // river's figures follow the year.
      once('pf-cabinet-memory', '.pf-cabinet__memory[data-pf-axis]', context).forEach((memory) => {
        const [from, to] = memory.dataset.pfAxis.split(' ').map(Number);
        const plot = memory.querySelector('.pf-cabinet__memory-plot');
        const scale = memory.querySelector('.pf-cabinet__axis-scale');
        const now = memory.querySelector('.pf-cabinet__axis-now');
        const cursor = memory.querySelector('.pf-cabinet__memory-cursor');
        if (!plot || !scale || !now || !cursor || !(to > from)) {
          return;
        }
        const rows = Array.from(memory.querySelectorAll('.pf-cabinet__year')).map((row) => ({
          row,
          spans: Array.from(row.querySelectorAll('[data-from]')).map((bar) => [Number(bar.dataset.from), Number(bar.dataset.to)]),
          remembers: Array.from(row.querySelectorAll('.pf-cabinet__remembered[data-from]')).map((bar) => [Number(bar.dataset.from), Number(bar.dataset.to)]),
          recorded: Array.from(row.querySelectorAll('.pf-cabinet__track i[data-from]')),
        }));
        // A series lights for every year it reaches, from the first year it
        // remembers to its last recording, the wait and the gaps between
        // recordings included, so a row changes only at its two ends as the
        // cursor moves, never blinking year by year.
        rows.forEach((item) => {
          item.reach = item.spans.length ? [Math.min(...item.spans.map((span) => span[0])), Math.max(...item.spans.map((span) => span[1]))] : [Infinity, -Infinity];
        });
        const recorded = rows.flatMap((item) => item.recorded);
        const read = memory.querySelector('.pf-cabinet__river-read');
        const when = read ? read.querySelector('.pf-cabinet__river-when') : null;
        const up = read ? read.querySelector('[data-pf-river="up"]') : null;
        const down = read ? read.querySelector('[data-pf-river="down"]') : null;
        const within = (spans, year) => spans.some(([start, end]) => year >= start && year <= end);
        // The river's figures for a year, or the most in one year (null).
        const tell = (year) => {
          if (!when || !up || !down) {
            return;
          }
          if (year === null) {
            when.textContent = when.dataset.pfRest;
            up.textContent = read.dataset.pfPeak;
            down.textContent = read.dataset.pfBusiest;
            return;
          }
          when.textContent = when.dataset.pfIn.replace('@year', year);
          up.textContent = rows.filter((item) => within(item.remembers, year)).length;
          down.textContent = rows.filter((item) => within(item.recorded.map((bar) => [Number(bar.dataset.from), Number(bar.dataset.to)]), year)).length;
        };
        // The year the cursor last lit (null: none), so the rows and the
        // river's figures change only when the year does.
        let lit = null;
        const clear = () => {
          lit = null;
          memory.classList.remove('is-scrub', 'is-plot');
          rows.forEach((item) => item.row.classList.remove('is-on'));
          if (!memory.classList.contains('is-sweeping')) {
            tell(null);
          }
        };

        // The sweep, once each time the drawer opens.
        const drawer = memory.closest('.pf-cabinet__drawer');
        const still = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.classList.contains('pf-a11y-motion');
        let frame = 0;
        const stop = () => {
          cancelAnimationFrame(frame);
          memory.classList.remove('is-sweeping');
          memory.style.removeProperty('--pf-cabinet-now');
          recorded.forEach((bar) => bar.classList.remove('is-ahead'));
          tell(null);
        };
        const sweep = () => {
          stop();
          if (still()) {
            return;
          }
          clear();
          const start = performance.now();
          let shown = -1;
          const step = (time) => {
            const k = Math.min(1, (time - start) / 2600);
            const eased = 1 - ((1 - k) ** 2.2);
            const year = from + eased * (to - from);
            const whole = Math.floor(year);
            memory.style.setProperty('--pf-cabinet-now', year.toFixed(2));
            if (whole !== shown) {
              shown = whole;
              recorded.forEach((bar) => bar.classList.toggle('is-ahead', Number(bar.dataset.from) > whole));
              scale.style.setProperty('--pf-cabinet-k', ((whole - from) / (to - from)).toFixed(4));
              now.textContent = whole;
              tell(whole);
            }
            if (k < 1) {
              frame = requestAnimationFrame(step);
            }
            else {
              stop();
            }
          };
          memory.style.setProperty('--pf-cabinet-now', String(from));
          recorded.forEach((bar) => bar.classList.add('is-ahead'));
          memory.classList.add('is-sweeping');
          frame = requestAnimationFrame(step);
        };
        if (drawer) {
          drawer.addEventListener('toggle', () => (drawer.open ? sweep() : stop()));
          if (drawer.open) {
            sweep();
          }
        }
        // Out of a drawer (the Timeline of Browse by series,
        // js/series-deck.js), each time whatever shows it says so.
        memory.addEventListener('pf-cabinet-show', sweep);

        // The cursor follows the pointer once a frame at most.
        let pointerX = 0;
        let pending = 0;
        const follow = () => {
          pending = 0;
          if (memory.classList.contains('is-sweeping')) {
            return;
          }
          const box = scale.getBoundingClientRect();
          let k = (pointerX - box.left) / box.width;
          // Over the names the cursor holds its year (and the row's tooltip
          // may show): only leaving the chart clears it, so going between a
          // name and its line doesn't switch the whole chart back and forth.
          if (k < 0) {
            memory.classList.remove('is-plot');
            return;
          }
          k = Math.min(k, 0.9999);
          memory.classList.add('is-plot');
          scale.style.setProperty('--pf-cabinet-k', k.toFixed(4));
          cursor.style.setProperty('--pf-cabinet-k', k.toFixed(4));
          const year = Math.floor(from + k * (to - from));
          if (year !== lit) {
            lit = year;
            rows.forEach((item) => item.row.classList.toggle('is-on', year >= item.reach[0] && year <= item.reach[1]));
            now.textContent = year;
            tell(year);
            memory.classList.add('is-scrub');
          }
        };
        plot.addEventListener('pointermove', (event) => {
          if (event.pointerType === 'touch' || memory.classList.contains('is-sweeping')) {
            return;
          }
          pointerX = event.clientX;
          if (!pending) {
            pending = requestAnimationFrame(follow);
          }
        });
        plot.addEventListener('pointerleave', () => {
          cancelAnimationFrame(pending);
          pending = 0;
          clear();
        });
      });

      once('pf-cabinet-gallery', '.pf-cabinet__gallery', context).forEach((gallery) => {
        const list = gallery.closest('.pf-cabinet__drawers');
        const layers = Array.from(gallery.querySelectorAll('.pf-cabinet__layer'));
        const rest = gallery.querySelector('.pf-cabinet__layer.is-rest');
        const pause = gallery.querySelector('.pf-cabinet__pause');
        if (!list || !rest) {
          return;
        }
        const load = (layer) => {
          layer.querySelectorAll('img[data-pf-src]').forEach((img) => {
            img.src = img.dataset.pfSrc;
            img.removeAttribute('data-pf-src');
          });
        };
        const rows = Array.from(list.querySelectorAll(':scope > .pf-cabinet__drawer > .pf-cabinet__row[data-pf-layer]'));
        let current = null;
        const show = (n) => {
          const next = n === null ? rest : layers.find((layer) => layer.dataset.pfLayer === n) || rest;
          current = next === rest ? null : n;
          // The row whose photos are showing keeps its hover look while the
          // pointer is on the gallery, so it says which collection this is.
          rows.forEach((row) => row.classList.toggle('is-current', current !== null && row.dataset.pfLayer === current));
          load(next);
          layers.forEach((layer) => layer.classList.toggle('is-on', layer === next));
        };
        rows.forEach((row) => {
          row.addEventListener('pointerenter', (event) => {
            if (event.pointerType !== 'touch') {
              show(row.dataset.pfLayer);
            }
          });
          row.addEventListener('focus', () => show(row.dataset.pfLayer));
        });
        // Leaving the rows and gallery doesn't reset them at once: see the
        // cushion below.
        list.addEventListener('pointerleave', (event) => {
          if (event.pointerType !== 'touch') {
            cushion.move(event);
          }
        });
        list.addEventListener('focusout', (event) => {
          if (!list.contains(event.relatedTarget)) {
            show(null);
          }
        });

        // The drift: on screen, the page shown, not held, motion allowed.
        const still = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.classList.contains('pf-a11y-motion');
        let seen = false;
        let held = false;
        let viewing = false;
        const run = () => {
          const moving = seen && !held && !viewing && !still() && !document.hidden;
          gallery.classList.toggle('is-moving', moving);
          if (pause) {
            pause.hidden = still();
          }
        };
        if (pause) {
          pause.addEventListener('click', () => {
            held = !held;
            pause.setAttribute('aria-pressed', String(held));
            run();
          });
        }
        if ('IntersectionObserver' in window) {
          new IntersectionObserver((entries) => {
            seen = entries[entries.length - 1].isIntersecting;
            run();
          }).observe(gallery);
        }
        document.addEventListener('visibilitychange', run);

        // A cushion round the panel, so a pointer that wanders a little off
        // it while aiming at a photo doesn't lose it: the drift stays held
        // within HOLD_PAD of the gallery, and a drawer's photos stay up
        // within LIST_PAD of the rows and gallery; each lets go only after
        // the pointer has been clear of its zone for GRACE ms. Mouse and pen
        // only; touch and the keyboard are as before.
        const HOLD_PAD = 48;
        const LIST_PAD = 24;
        const GRACE = 350;
        let at = null;
        let frame = 0;
        let letGo = 0;
        let putBack = 0;
        const within = (el, pad) => {
          const box = el.getBoundingClientRect();
          return at.x >= box.left - pad && at.x <= box.right + pad && at.y >= box.top - pad && at.y <= box.bottom + pad;
        };
        const settle = () => {
          frame = 0;
          if (!at) {
            return;
          }
          if (within(gallery, HOLD_PAD)) {
            window.clearTimeout(letGo);
            letGo = 0;
            gallery.classList.add('is-near');
          }
          else if (gallery.classList.contains('is-near') && !letGo) {
            letGo = window.setTimeout(() => {
              letGo = 0;
              gallery.classList.remove('is-near');
            }, GRACE);
          }
          if (within(list, LIST_PAD)) {
            window.clearTimeout(putBack);
            putBack = 0;
          }
          else if (current !== null && !putBack) {
            putBack = window.setTimeout(() => {
              putBack = 0;
              show(null);
            }, GRACE);
          }
        };
        const cushion = {
          move(event) {
            at = { x: event.clientX, y: event.clientY };
            if (!frame) {
              frame = window.requestAnimationFrame(settle);
            }
          },
        };
        document.addEventListener('pointermove', (event) => {
          if (event.pointerType !== 'touch' && (seen || gallery.classList.contains('is-near') || current !== null)) {
            cushion.move(event);
          }
        }, { passive: true });
        document.documentElement.addEventListener('pointerleave', () => {
          at = { x: -9999, y: -9999 };
          settle();
        });

        // A photo clicked: its drawer's link at the same place, grown out
        // of the photo; the drift holds until the viewer closes.
        gallery.addEventListener('click', (event) => {
          const shot = event.target.closest('img[data-pf-shot]');
          const open = Drupal.palefireGuideGallery && Drupal.palefireGuideGallery.open;
          if (!shot || !open || !window.HTMLDialogElement) {
            return;
          }
          const [d, k] = shot.dataset.pfShot.split('-');
          const links = list.querySelectorAll('.pf-cabinet__photos[data-pf-drawer="' + d + '"] a[data-pf-lightbox]');
          const link = links[parseInt(k, 10)];
          if (!link) {
            return;
          }
          viewing = true;
          run();
          open(link, shot);
          const dialog = document.querySelector('dialog.pf-viewer');
          if (dialog) {
            dialog.addEventListener('close', () => {
              viewing = false;
              run();
            }, { once: true });
          }
        });
        window.matchMedia('(prefers-reduced-motion: reduce)').addEventListener('change', run);
        run();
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

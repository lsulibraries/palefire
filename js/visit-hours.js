/**
 * @file
 * Visit card hours: "Open now / Closed now" and today's and this week's
 * hours from LibCal, for [data-pf-hours] elements (includes/landing.html.twig
 * Visit card, field_hours_location on the Modular page).
 *
 * Ported from Origami's bento.js (LibCal JSON-LD hours widget, same status
 * rules) without jQuery, ScrollReveal or the 50 ms polling loop:
 * - Each LibCal location is requested once (JSONP, the only form LibCal's
 *   public hours widget offers), however many cards use it.
 * - The status is re-worked out every minute, so "Closes soon" and
 *   "Opens soon" change on their own without a reload.
 * - If LibCal doesn't answer, the card keeps its "All hours" link and hides
 *   the status line.
 *
 * Markup (all parts optional except the root):
 *   <div data-pf-hours data-lid="241">
 *     <span data-pf-hours-status></span>   Open now | Closes soon | ...
 *     <span data-pf-hours-today></span>    9 AM–5 PM today | Opens tomorrow 9 AM
 *     <h3 data-pf-hours-week-label></h3>   This week | Next week (h3 or h4)
 *     <ol data-pf-hours-week></ol>         seven rows, Monday to Sunday
 *   </div>
 *   <a data-pf-hours-jump href="#id">      smooth jump to a Visit panel's
 *                                          hours, then focus there
 *
 * The hero's Visit row (includes/visit-row.html.twig) is a [data-pf-hours]
 * root too, with its week in a drawer: closed once this script runs (open
 * without it), opened by its "This week" button and by any link to the
 * hours or the row (the hero's hours, the Quick Start's, Find us).
 */
((Drupal, once) => {
  const ENDPOINT = 'https://lsu.libcal.com/widget/hours/grid';
  const SOON = 30 * 60 * 1000;
  const LOOKAHEAD_DAYS = 14;
  const requests = {};

  /* ---------------- LibCal (JSONP, one request per location) ---------------- */

  function load(lid) {
    if (!requests[lid]) {
      requests[lid] = new Promise((resolve, reject) => {
        const cb = 'pfLibcalHours' + lid.replace(/\W/g, '');
        const script = document.createElement('script');
        const timer = window.setTimeout(() => reject(new Error('LibCal timeout')), 10000);
        window[cb] = (data) => {
          window.clearTimeout(timer);
          resolve(data || {});
        };
        script.async = true;
        script.src = `${ENDPOINT}?format=jsonld&lid=${encodeURIComponent(lid)}&org=2&callback=${cb}`;
        script.onerror = () => {
          window.clearTimeout(timer);
          reject(new Error('LibCal unavailable'));
        };
        document.head.appendChild(script);
      });
    }
    return requests[lid];
  }

  /* ---------------- Dates and times (same rules as bento.js) ---------------- */

  // "9 AM", "6:30 PM": a no-break space before AM/PM every time (it was
  // "9AM" on the hour), so the two never part at a line end.
  function formatTime(date) {
    let h = date.getHours();
    const m = date.getMinutes();
    const ampm = h >= 12 ? 'PM' : 'AM';
    h = h % 12 || 12;
    const nbsp = '\u00a0';
    return m === 0 ? `${h}${nbsp}${ampm}` : `${h}:${String(m).padStart(2, '0')}${nbsp}${ampm}`;
  }

  function ymd(d) {
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  }

  function addDays(d, n) {
    const out = new Date(d.getFullYear(), d.getMonth(), d.getDate());
    out.setDate(out.getDate() + n);
    return out;
  }

  function specFor(specs, day) {
    const key = ymd(day);
    return specs.find((spec) => {
      const from = spec.validFrom;
      const thru = spec.validThrough;
      return from === thru ? key === from : key >= from && key < thru;
    }) || null;
  }

  function parse(hhmm) {
    return String(hhmm).split(':').map(Number);
  }

  // { open: Date, close: Date } for that day, or null when closed all day.
  function window_(spec, day) {
    if (!spec || !spec.opens || !spec.closes) {
      return null;
    }
    const [oh, om] = parse(spec.opens);
    const [ch, cm] = parse(spec.closes);
    if (oh === 0 && om === 0 && ch === 0 && cm === 0) {
      return null;
    }
    const open = new Date(day.getFullYear(), day.getMonth(), day.getDate(), oh, om);
    const close = (ch === 0 && cm === 0)
      ? addDays(day, 1)
      : new Date(day.getFullYear(), day.getMonth(), day.getDate(), ch, cm);
    return { open, close };
  }

  // "9 AM–5 PM": a closed-up en dash for a range, as the events show times.
  function range(w) {
    return `${formatTime(w.open)}\u2013${formatTime(w.close)}`;
  }

  function nextOpen(specs, now) {
    for (let i = 1; i <= LOOKAHEAD_DAYS; i++) {
      const day = addDays(now, i);
      const w = window_(specFor(specs, day), day);
      if (w) {
        const label = i === 1
          ? Drupal.t('tomorrow')
          : day.toLocaleDateString('en-US', { weekday: 'long' });
        return `${label} ${formatTime(w.open)}`;
      }
    }
    return null;
  }

  // The bento.js states: open, closes soon, opens soon, opens later today,
  // closed until the next open day (tomorrow or later), closed all day.
  function status(specs, now) {
    const today = window_(specFor(specs, now), now);
    if (today && now >= today.open && now < today.close) {
      const soon = today.close - now <= SOON;
      return {
        state: soon ? 'soon' : 'open',
        label: soon ? Drupal.t('Closes soon') : Drupal.t('Open now'),
        detail: soon
          ? Drupal.t('Closes at @time', { '@time': formatTime(today.close) })
          : Drupal.t('@hours today', { '@hours': range(today) }),
      };
    }
    if (today && now < today.open) {
      const soon = today.open - now <= SOON;
      return {
        state: soon ? 'soon' : 'closed',
        label: soon ? Drupal.t('Opens soon') : Drupal.t('Closed now'),
        detail: Drupal.t('Opens today @time', { '@time': formatTime(today.open) }),
      };
    }
    const next = nextOpen(specs, now);
    return {
      state: 'closed',
      label: Drupal.t('Closed now'),
      detail: next ? Drupal.t('Opens @when', { '@when': next }) : '',
    };
  }

  /* ---------------- Rendering ---------------- */

  // Monday to Sunday, a timetable: this week, or the next on a Sunday
  // (LibCal's weeks start on Sunday, so by then it no longer sends the
  // Monday to Saturday before; the status line has Sunday). Each row: the
  // day, its date ("Today" for today), its hours. Days already gone are
  // muted; a day LibCal doesn't list says so instead of "Closed".
  function renderWeek(list, label, specs, now) {
    const sunday = now.getDay() === 0;
    const monday = addDays(now, sunday ? 1 : 1 - now.getDay());
    const today = ymd(now);
    const rows = [];
    for (let i = 0; i < 7; i++) {
      const day = addDays(monday, i);
      const key = ymd(day);
      const spec = specFor(specs, day);
      const w = window_(spec, day);
      const li = document.createElement('li');
      li.className = 'pf-visit__day'
        + (key === today ? ' is-today' : '')
        + (key < today ? ' is-past' : '')
        + (w ? '' : ' is-closed');
      if (key === today) {
        li.setAttribute('aria-current', 'date');
      }
      const name = document.createElement('span');
      name.className = 'pf-visit__day-name';
      name.textContent = day.toLocaleDateString('en-US', { weekday: 'short' });
      const date = document.createElement('span');
      date.className = 'pf-visit__day-date';
      date.textContent = key === today
        ? Drupal.t('Today')
        : day.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
      const time = document.createElement('span');
      time.className = 'pf-visit__day-hours';
      time.textContent = w ? range(w) : (spec ? Drupal.t('Closed') : Drupal.t('Not posted'));
      li.append(name, date, time);
      rows.push(li);
    }
    list.replaceChildren(...rows);
    if (label) {
      label.textContent = sunday ? Drupal.t('Next week') : Drupal.t('This week');
    }
  }

  function render(el, data) {
    const specs = (data && data.openingHoursSpecification) || [];
    const now = new Date();
    const s = status(specs, now);
    const statusEl = el.querySelector('[data-pf-hours-status]');
    const todayEl = el.querySelector('[data-pf-hours-today]');
    const weekEl = el.querySelector('[data-pf-hours-week]');
    el.dataset.hoursState = s.state;
    if (statusEl) {
      statusEl.textContent = s.label;
    }
    if (todayEl) {
      todayEl.textContent = s.detail;
    }
    if (weekEl) {
      renderWeek(weekEl, el.querySelector('[data-pf-hours-week-label]'), specs, now);
    }
    el.classList.add('is-ready');
    el.classList.remove('is-loading', 'is-failed');
  }

  // Shared with the utility menu's Hours panel (utility-panels.js), so both
  // use one LibCal request per location and the same open/closed rules.
  Drupal.palefireHours = {
    load,
    status,
    today: (specs, now) => window_(specFor(specs, now), now),
    // The day's LibCal entry (null when it isn't posted) and its window
    // (null when closed all day): the mobile dock's week (dock.js).
    specFor,
    window: window_,
    range,
    formatTime,
  };

  /* ---------------- Visit row drawer ---------------- */

  // The button shows, the drawer closes (inert, so Tab skips it); the
  // height runs in CSS (_visit.scss .pf-visit-row).
  function drawer(row) {
    const toggle = row.querySelector('[data-pf-visit-toggle]');
    const panel = row.querySelector('[data-pf-visit-drawer]');
    if (!toggle || !panel) {
      return;
    }
    row.pfVisitOpen = (open) => {
      row.classList.toggle('is-open', open);
      toggle.setAttribute('aria-expanded', String(open));
      panel.inert = !open;
    };
    toggle.hidden = false;
    row.classList.add('is-collapsible');
    row.pfVisitOpen(false);
    toggle.addEventListener('click', () => row.pfVisitOpen(!row.classList.contains('is-open')));
  }

  // Open the row's drawer when a link lands on it or inside it.
  function openRowAt(target) {
    const row = target && (target.closest('[data-pf-visit-row]') || target.querySelector('[data-pf-visit-row]'));
    if (row && row.pfVisitOpen) {
      row.pfVisitOpen(true);
    }
  }

  function targetOf(hash) {
    if (!hash || hash.length < 2) {
      return null;
    }
    try {
      return document.getElementById(decodeURIComponent(hash.slice(1)));
    }
    catch (e) {
      return null;
    }
  }

  // Same-page links (Find us, the contents) and an address that arrives
  // with the hash. Once per page, not per attach.
  let rowLinks = false;
  function watchRowLinks() {
    if (rowLinks) {
      return;
    }
    rowLinks = true;
    document.addEventListener('click', (event) => {
      const link = event.target.closest && event.target.closest('a[href*="#"]');
      if (link && link.pathname === window.location.pathname && link.hash) {
        openRowAt(targetOf(link.hash));
      }
    });
    window.addEventListener('hashchange', () => openRowAt(targetOf(window.location.hash)));
    openRowAt(targetOf(window.location.hash));
  }

  const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches
    || document.documentElement.classList.contains('pf-a11y-motion');

  Drupal.behaviors.palefireVisitHours = {
    attach(context) {
      const rows = once('pf-visit-row', '[data-pf-visit-row]', context);
      rows.forEach(drawer);
      if (rows.length) {
        watchRowLinks();
      }
      // The links to the week (the hero's hours, the Quick Start's "See
      // hours"): a glide down to the Visit panel's status line (at once with
      // reduced motion), then focus there for keyboard and screen reader
      // users, and the hash kept for sharing. Focus waits for the glide to
      // end: the building map moves the page itself when focus lands in it
      // mid-entrance (building-map.js), which cut the glide short at 768 to
      // 1199px. The map settling as the page arrives can leave the line a
      // little off, so one short correction first. Without this script the
      // link is a plain jump.
      once('pf-hours-jump', '[data-pf-hours-jump]', context).forEach((link) => {
        link.addEventListener('click', (event) => {
          const target = document.getElementById(link.hash.slice(1));
          if (!target) {
            return;
          }
          event.preventDefault();
          openRowAt(target);
          const behavior = reduceMotion() ? 'auto' : 'smooth';
          target.scrollIntoView({ behavior, block: 'start' });
          window.history.pushState(null, '', link.hash);
          let done = false;
          let timer = 0;
          const arrive = () => {
            if (done) {
              return;
            }
            done = true;
            window.clearTimeout(timer);
            const margin = parseFloat(getComputedStyle(target).scrollMarginTop) || 0;
            const pad = parseFloat(getComputedStyle(document.documentElement).scrollPaddingTop) || 0;
            if (Math.abs(target.getBoundingClientRect().top - margin - pad) > 8) {
              target.scrollIntoView({ behavior, block: 'start' });
            }
            target.focus({ preventScroll: true });
          };
          if ('onscrollend' in window) {
            window.addEventListener('scrollend', arrive, { once: true });
          }
          // No scrollend (already there, or an older browser): focus anyway.
          timer = window.setTimeout(arrive, 1600);
        });
      });
      once('pf-visit-hours', '[data-pf-hours][data-lid]', context).forEach((el) => {
        el.classList.add('is-loading');
        load(el.dataset.lid).then((data) => {
          render(el, data);
          // Every minute, lined up with the clock, so "soon" states flip on time.
          const tick = () => {
            if (!el.isConnected) {
              window.clearInterval(el.pfHoursTimer);
              return;
            }
            render(el, data);
          };
          window.setTimeout(() => {
            tick();
            el.pfHoursTimer = window.setInterval(tick, 60000);
          }, 60000 - (Date.now() % 60000));
        }).catch(() => {
          el.classList.remove('is-loading');
          el.classList.add('is-failed');
          // The row's drawer without a week: the map alone, or nothing.
          const label = el.querySelector('[data-pf-visit-toggle-label]');
          if (label) {
            if (el.querySelector('[data-pf-visit-map]')) {
              label.textContent = Drupal.t('Map');
            }
            else {
              el.pfVisitOpen?.(false);
              label.closest('[data-pf-visit-toggle]').hidden = true;
            }
          }
        });
      });
    },
    detach(context, settings, trigger) {
      if (trigger !== 'unload') {
        return;
      }
      once.remove('pf-visit-hours', '[data-pf-hours][data-lid]', context).forEach((el) => {
        window.clearInterval(el.pfHoursTimer);
      });
    },
  };
})(Drupal, once);

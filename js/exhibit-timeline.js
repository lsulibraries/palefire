/**
 * @file
 * An exhibition's timeline, browsed at true time scale
 * (includes/exhibit-timeline.html.twig, src/ExhibitTimeline.php).
 *
 * Over the list, which stays in the page as the fallback and behind "Read
 * as a list":
 * - The band: a lane per gallery, each event at its date. A dot is a day,
 *   month or year (filled with a picture or clip, a ring for text only); a
 *   span ("1941/1945") is a bar, packed into tracks so bars never overlap.
 *   The periods of a wall (its headings, "The lawsuits, 1946–1953") are
 *   shaded and named. Events too close to tell apart join into a numbered
 *   disc that zooms in when clicked. Dragging the band moves through time.
 * - The strip: the whole span, every event a tick, with a window showing
 *   the years in the band; drag it, or click to move it there.
 * - Buttons: the galleries shown, a decade (or wider) at a glance, the
 *   whole span, zoom.
 * - The stage: one event at a time, its picture (or its year set large),
 *   date, title, gallery and period, opening words and a link into its
 *   gallery (js/exhibition.js opens it, in the object view on a wall, where
 *   its clips play). Previous and Next, the arrow keys, Home and End, and a
 *   swipe on the stage step through the events in date order, the band
 *   following.
 *
 * The band and strip are pictures for the pointer (aria-hidden); the
 * buttons and the stage carry everything, and a polite live region names
 * each event as it is reached. The choice of list or browse is remembered.
 * Reduced motion (the OS setting or Settings > Reduce motion) makes every
 * change instant. Without this script, or without ResizeObserver, the list
 * shows as before.
 */
(function (Drupal, once) {
  'use strict';

  const ROOT = document.documentElement;
  const STORE = 'pfTimelineView';
  // Lane geometry: the name row, the dots' row, a track per row of bars.
  const NAME = 26;
  const DOTS = 30;
  const TRACK = 20;
  const AXIS = 30;
  const PAD = 8;

  function reduceMotion() {
    return ROOT.classList.contains('pf-a11y-motion') || window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  }

  function esc(value) {
    return String(value).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  }

  function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) {
      node.className = className;
    }
    if (text !== undefined) {
      node.textContent = text;
    }
    return node;
  }

  function remembered() {
    try {
      return window.localStorage.getItem(STORE);
    }
    catch (e) {
      return null;
    }
  }

  function remember(value) {
    try {
      window.localStorage.setItem(STORE, value);
    }
    catch (e) {
      // Private mode: the choice lasts for this page only.
    }
  }

  function init(root) {
    const browse = root.querySelector('[data-pf-tl-browse]');
    const source = browse && browse.querySelector('[data-pf-tl-data]');
    const list = root.querySelector('[data-pf-tl-list]');
    if (!source || !list || !('ResizeObserver' in window)) {
      return;
    }
    let data;
    try {
      data = JSON.parse(source.textContent);
    }
    catch (e) {
      return;
    }
    const events = (data.events || []).filter((e) => typeof e.a === 'number' && typeof e.b === 'number');
    const strands = data.strands || [];
    if (events.length < 2) {
      return;
    }

    const band = browse.querySelector('[data-pf-tl-band]');
    const bandSvg = band.querySelector('svg');
    const strip = browse.querySelector('[data-pf-tl-strip]');
    const stripSvg = strip.querySelector('svg');
    const stage = browse.querySelector('[data-pf-tl-stage]');
    const count = browse.querySelector('[data-pf-tl-count]');
    const live = browse.querySelector('[data-pf-tl-live]');
    const steps = browse.querySelectorAll('[data-pf-tl-step]');
    const months = Array.from({ length: 12 }, (_, m) => new Intl.DateTimeFormat(ROOT.lang || 'en', { month: 'short', timeZone: 'UTC' }).format(new Date(Date.UTC(2000, m, 1))));

    // Each event's place: a span's bar from its start, a point at the middle
    // of its day, month or year; bars packed into tracks within their lane.
    const tracks = strands.map(() => []);
    events.forEach((e, i) => {
      e.i = i;
      e.m = e.range ? e.a : (e.a + e.b) / 2;
      if (e.range) {
        const ends = tracks[e.row];
        let k = ends.findIndex((end) => end <= e.a);
        if (k < 0) {
          k = ends.length;
          ends.push(0);
        }
        ends[k] = e.b;
        e.track = k;
      }
    });
    // A wall's periods, from first to last event under each heading.
    const periods = [];
    events.forEach((e) => {
      if (!e.period) {
        return;
      }
      let p = periods.find((q) => q.row === e.row && q.name === e.period);
      if (!p) {
        p = { row: e.row, name: e.period, a: e.a, b: e.b };
        periods.push(p);
      }
      p.a = Math.min(p.a, e.a);
      p.b = Math.max(p.b, e.b);
    });

    const first = Math.min(...events.map((e) => e.a));
    const last = Math.max(...events.map((e) => e.b));
    const edge = Math.max(1, (last - first) * 0.03);
    const domain = { a: first - edge, b: last + edge };
    const MIN_SPAN = 1 / 12;

    // Opens on where most events are: the middle 84%, padded.
    const mids = events.map((e) => e.m).sort((p, q) => p - q);
    const q = (f) => mids[Math.min(mids.length - 1, Math.max(0, Math.round(f * (mids.length - 1))))];
    const lo = q(0.08);
    const hi = q(0.92);
    const pad = Math.max(1, (hi - lo) * 0.08);

    const on = new Set(strands.map((_, r) => r));
    let win = clamp(lo - pad, hi + pad);
    let sel = 0;
    let frame = 0;
    let width = 0;

    // Text widths for placing labels, in the band's own font.
    const ctx = document.createElement('canvas').getContext('2d');
    function measure(text, weight) {
      if (!ctx) {
        return text.length * 7.2;
      }
      ctx.font = (weight || 400) + ' 13px ' + getComputedStyle(bandSvg).fontFamily;
      return ctx.measureText(text).width;
    }

    function clamp(a, b) {
      let span = Math.min(Math.max(b - a, MIN_SPAN), domain.b - domain.a);
      a = Math.max(domain.a, Math.min(a, domain.b - span));
      return { a, b: a + span };
    }

    function shown() {
      return events.filter((e) => on.has(e.row));
    }

    function tickStep(span, px, min) {
      const steps = [1 / 12, 1 / 4, 1, 2, 5, 10, 20, 25, 50, 100, 200];
      return steps.find((s) => (s / span) * px >= min) || 200;
    }

    function tickLabel(v, step) {
      const year = Math.floor(v + 1e-6);
      const month = Math.round((v - year) * 12) % 12;
      return step < 1 && month ? months[month] : String(year);
    }

    function drawBand() {
      const W = band.clientWidth;
      if (!W) {
        return;
      }
      const span = win.b - win.a;
      const x = (v) => PAD + ((v - win.a) / span) * (W - PAD * 2);
      const lanes = [];
      let y = 0;
      strands.forEach((name, row) => {
        if (!on.has(row)) {
          return;
        }
        const h = NAME + DOTS + tracks[row].length * TRACK + 8;
        lanes.push({ row, name, y, h });
        y += h;
      });
      const H = y + AXIS;
      band.style.height = H + 'px';
      let back = '';
      let marks = '';
      let text = '';

      lanes.forEach((lane) => {
        const top = lane.y + NAME;
        const dotY = top + DOTS / 2;
        back += `<line class="pf-tlb__rule" x1="0" x2="${W}" y1="${lane.y + lane.h}" y2="${lane.y + lane.h}"/>`;
        // Periods: shaded, named in the name row where there is room.
        let nameEnd = PAD + measure(lane.name, 700) + 20;
        text += `<text class="pf-tlb__lane" x="${PAD}" y="${lane.y + 18}">${esc(lane.name)}</text>`;
        periods.filter((p) => p.row === lane.row).forEach((p) => {
          const x0 = Math.max(0, x(p.a) - 6);
          const x1 = Math.min(W, x(p.b) + 6);
          if (x1 <= x0) {
            return;
          }
          back += `<rect class="pf-tlb__period" x="${x0}" y="${top - 2}" width="${x1 - x0}" height="${lane.h - NAME - 4}"/>`;
          const tx = Math.max(x0 + 4, nameEnd);
          const tw = measure(p.name);
          if (tx + tw <= x1 - 4 && tx + tw <= W - PAD) {
            text += `<text class="pf-tlb__period-name" x="${tx}" y="${lane.y + 18}">${esc(p.name)}</text>`;
            nameEnd = tx + tw + 16;
          }
        });

        const mine = events.filter((e) => e.row === lane.row);
        const taken = { dots: [] };
        const labels = [];

        // Spans: bars on their tracks, named after their end.
        const bars = mine.filter((e) => e.range && x(e.b) > -20 && x(e.a) < W + 20);
        bars.forEach((e) => {
          const by = dotY + DOTS / 2 + 4 + e.track * TRACK + TRACK / 2;
          const x0 = x(e.a);
          const w = Math.max(4, x(e.b) - x0);
          const chosen = e.i === sel;
          marks += `<g data-i="${e.i}"><rect class="pf-tlb__hit" x="${x0}" y="${by - 10}" width="${w}" height="20"/><rect class="pf-tlb__bar${chosen ? ' is-on' : ''}" x="${x0}" y="${by - (chosen ? 4 : 3)}" width="${w}" height="${chosen ? 8 : 6}" rx="3"/></g>`;
          const next = bars.filter((o) => o.track === e.track && o.a >= e.b).map((o) => x(o.a));
          labels.push({ e, x: x0 + w + 6, y: by, limit: next.length ? Math.min(...next) - 6 : W - PAD, key: 't' + e.track, bold: chosen });
        });

        // Points: neighbors too close to tell apart join into a numbered
        // disc.
        const points = mine.filter((e) => !e.range).map((e) => ({ e, x: x(e.m) })).filter((p) => p.x > -20 && p.x < W + 20);
        const groups = [];
        points.forEach((p) => {
          const g = groups[groups.length - 1];
          if (g && p.x - g[g.length - 1].x < (g.length > 1 ? 24 : 16)) {
            g.push(p);
          }
          else {
            groups.push([p]);
          }
        });
        const items = [];
        groups.forEach((g) => {
          if (g.length > 1) {
            const cx = g.reduce((t, p) => t + p.x, 0) / g.length;
            const a = g[0].e.a;
            const b = Math.max(...g.map((p) => p.e.b));
            const has = g.some((p) => p.e.i === sel);
            marks += `<g data-zoom="${a},${b}"><circle class="pf-tlb__hit" cx="${cx}" cy="${dotY}" r="16"/>${has ? `<circle class="pf-tlb__halo" cx="${cx}" cy="${dotY}" r="17"/>` : ''}<circle class="pf-tlb__cluster" cx="${cx}" cy="${dotY}" r="13"/><text class="pf-tlb__cluster-count" x="${cx}" y="${dotY + 4.5}">${g.length}</text></g>`;
            items.push({ x: cx, r: 18 });
            return;
          }
          g.forEach((p) => {
            const chosen = p.e.i === sel;
            marks += `<g data-i="${p.e.i}"><circle class="pf-tlb__hit" cx="${p.x}" cy="${dotY}" r="14"/>${chosen ? `<circle class="pf-tlb__halo" cx="${p.x}" cy="${dotY}" r="11"/>` : ''}<circle class="pf-tlb__dot${p.e.media ? ' is-media' : ''}${chosen ? ' is-on' : ''}" cx="${p.x}" cy="${dotY}" r="${chosen ? 6.5 : 5.5}"/></g>`;
            items.push({ x: p.x, r: chosen ? 12 : 8, e: p.e });
          });
        });
        items.sort((p, r) => p.x - r.x);
        items.forEach((it, k) => {
          if (it.e) {
            const nx = k + 1 < items.length ? items[k + 1].x - items[k + 1].r - 6 : W - PAD;
            labels.push({ e: it.e, x: it.x + 11, y: dotY, limit: nx, key: 'dots', bold: it.e.i === sel, back: it.x - 11 });
          }
        });

        // The chosen event's name first, then any that fit, never over
        // another name or mark.
        labels.sort((p, r) => (r.bold - p.bold));
        labels.forEach((l) => {
          const w = measure(l.e.title, l.bold ? 700 : 400);
          let x0 = l.x;
          if (x0 + w > l.limit) {
            if (!l.bold) {
              return;
            }
            // The chosen one may sit before its dot, or run past its
            // neighbor, so it is always named.
            x0 = l.back !== undefined && l.back - w >= PAD ? l.back - w : Math.min(x0, W - PAD - w);
          }
          const row = taken[l.key] || (taken[l.key] = []);
          if (!l.bold && (x0 < 0 || row.some(([a, b]) => x0 < b && x0 + w > a))) {
            return;
          }
          row.push([x0 - 6, x0 + w + 6]);
          text += `<text class="pf-tlb__label${l.bold ? ' is-on' : ''}" x="${x0}" y="${l.y + 4.5}">${esc(l.e.title)}</text>`;
        });
      });

      // The axis.
      const axisY = H - AXIS + 6;
      back += `<line class="pf-tlb__rule" x1="0" x2="${W}" y1="${axisY}" y2="${axisY}"/>`;
      const step = tickStep(span, W - PAD * 2, 56);
      for (let v = Math.ceil(win.a / step - 1e-9) * step; v <= win.b + 1e-9; v += step) {
        const tx = x(v);
        if (tx < 16 || tx > W - 16) {
          continue;
        }
        back += `<line class="pf-tlb__rule" x1="${tx}" x2="${tx}" y1="${axisY}" y2="${axisY + 5}"/>`;
        text += `<text class="pf-tlb__tick" x="${tx}" y="${H - 6}">${esc(tickLabel(v, step))}</text>`;
      }
      bandSvg.innerHTML = back + marks + text;
    }

    function drawStrip() {
      const W = strip.clientWidth;
      if (!W) {
        return;
      }
      const rows = strands.map((_, r) => r).filter((r) => on.has(r));
      const rh = 6;
      const H = rows.length * (rh + 2) + 34;
      strip.style.height = H + 'px';
      const x = (v) => PAD + ((v - domain.a) / (domain.b - domain.a)) * (W - PAD * 2);
      let h = '';
      events.forEach((e) => {
        const r = rows.indexOf(e.row);
        if (r < 0) {
          return;
        }
        h += `<rect class="pf-tlb__tick-mark" x="${x(e.a)}" y="${8 + r * (rh + 2)}" width="${Math.max(2, x(e.b) - x(e.a))}" height="${rh}"/>`;
      });
      const step = tickStep(domain.b - domain.a, W - PAD * 2, 56);
      for (let v = Math.ceil(domain.a / step) * step; v <= domain.b; v += step) {
        h += `<text class="pf-tlb__tick" x="${x(v)}" y="${H - 6}">${Math.round(v)}</text>`;
      }
      const a = x(win.a);
      const b = Math.max(a + 6, x(win.b));
      h += `<rect class="pf-tlb__window" x="${a}" y="3" width="${b - a}" height="${rows.length * (rh + 2) + 10}"/>`;
      stripSvg.innerHTML = h;
    }

    function draw() {
      drawBand();
      drawStrip();
    }

    // Moves the band to [a, b], gliding unless motion is reduced.
    function glide(a, b) {
      const to = clamp(a, b);
      const from = { ...win };
      window.cancelAnimationFrame(frame);
      if (reduceMotion()) {
        win = to;
        draw();
        return;
      }
      const t0 = performance.now();
      const tick = (now) => {
        let p = Math.min(1, (now - t0) / 380);
        p = 1 - (1 - p) ** 3;
        win = { a: from.a + (to.a - from.a) * p, b: from.b + (to.b - from.b) * p };
        draw();
        if (p < 1) {
          frame = window.requestAnimationFrame(tick);
        }
      };
      frame = window.requestAnimationFrame(tick);
    }

    function picture(e) {
      const box = el('div', 'pf-tlb__pic');
      if (e.image) {
        const img = el('img');
        img.src = e.image.src;
        if (e.image.srcset) {
          img.srcset = e.image.srcset;
          img.sizes = e.image.sizes;
        }
        if (e.image.width) {
          img.width = e.image.width;
          img.height = e.image.height;
        }
        img.alt = e.image.alt || '';
        img.decoding = 'async';
        box.append(img);
      }
      else {
        const plate = el('span', 'pf-tlb__plate', e.iso.slice(0, 4));
        plate.setAttribute('aria-hidden', 'true');
        box.append(plate);
      }
      return box;
    }

    // Fetches the neighbors' pictures, so stepping shows them at once.
    function warm(index) {
      const v = shown();
      [-1, 1].forEach((d) => {
        const e = v[index + d];
        if (e && e.image) {
          const img = new Image();
          if (e.image.srcset) {
            img.sizes = e.image.sizes;
            img.srcset = e.image.srcset;
          }
          img.src = e.image.src;
        }
      });
    }

    function show(i, { move = false, say = false } = {}) {
      sel = i;
      const e = events[i];
      const v = shown();
      const n = v.indexOf(e);
      if (move && (e.a < win.a || Math.min(e.b, e.a + (win.b - win.a)) > win.b)) {
        const span = Math.max(win.b - win.a, (e.b - e.a) * 1.4);
        glide(e.m - span / 2, e.m + span / 2);
      }
      else {
        draw();
      }

      const text = el('div', 'pf-tlb__text');
      const date = el('time', 'pf-tlb__date', e.label);
      date.dateTime = e.iso;
      const meta = [strands[e.row], e.period].filter(Boolean).join(' · ');
      text.append(date, el('h3', 'pf-tlb__title', e.title), el('p', 'pf-tlb__meta', meta));
      if (e.text) {
        text.append(el('p', 'pf-tlb__words', e.text));
      }
      const open = el('a', 'pf-tlb__open', e.clips ? Drupal.formatPlural(e.clips, 'Listen in the gallery · 1 clip', 'Listen in the gallery · @count clips') : Drupal.t('Open in the gallery'));
      open.href = '#' + e.anchor;
      const acts = el('p', 'pf-tlb__acts');
      acts.append(open);
      text.append(acts);
      stage.replaceChildren(picture(e), text);
      if (!reduceMotion()) {
        stage.classList.remove('is-turning');
        // Restarts the fade.
        void stage.offsetWidth;
        stage.classList.add('is-turning');
      }

      count.textContent = Drupal.t('@n of @count', { '@n': n + 1, '@count': v.length });
      steps[0].disabled = n <= 0;
      steps[1].disabled = n >= v.length - 1;
      if (say) {
        live.textContent = Drupal.t('@title, @date. @n of @count.', { '@title': e.title, '@date': e.label, '@n': n + 1, '@count': v.length });
      }
      warm(n);
    }

    // After a jump in time, the stage follows when its event is out of
    // sight: the first event there with a picture or clip.
    function pickWithin(a, b) {
      const e = events[sel];
      if (on.has(e.row) && e.m >= a && e.m <= b) {
        return;
      }
      const there = shown().filter((o) => o.m >= a && o.m <= b);
      const pick = there.find((o) => o.media) || there[0];
      if (pick) {
        show(pick.i, { say: true });
      }
    }

    function step(d) {
      const v = shown();
      const n = Math.max(0, Math.min(v.length - 1, v.indexOf(events[sel]) + d));
      show(v[n].i, { move: true, say: true });
    }

    // Presets: the whole span and each decade with events, or wider
    // stretches when decades would be too many buttons.
    const presets = browse.querySelector('[data-pf-tl-presets]');
    function preset(label, a, b) {
      const button = el('button', 'pf-tlb__preset', label);
      button.type = 'button';
      button.addEventListener('click', () => {
        glide(a, b);
        pickWithin(a, b);
      });
      presets.append(button);
    }
    preset(Drupal.t('Whole span'), domain.a, domain.b);
    let size = 10;
    let starts = [];
    do {
      starts = [...new Set(mids.map((m) => Math.floor(m / size) * size))];
      if (starts.length > 8) {
        size *= size === 10 ? 2.5 : 2;
      }
    } while (starts.length > 8);
    starts.forEach((s) => preset(size === 10 ? s + 's' : s + '–' + (s + size - 1), s - size * 0.05, s + size * 1.05));

    browse.querySelectorAll('[data-pf-tl-zoom]').forEach((button) => {
      button.addEventListener('click', () => {
        const e = events[sel];
        const span = win.b - win.a;
        const inside = e.m >= win.a && e.m <= win.b;
        const mid = button.dataset.pfTlZoom === 'in' && inside ? e.m : (win.a + win.b) / 2;
        const next = button.dataset.pfTlZoom === 'in' ? span / 2 : span * 2;
        glide(mid - next / 2, mid + next / 2);
      });
    });

    steps.forEach((button) => button.addEventListener('click', () => step(Number(button.dataset.pfTlStep))));

    browse.querySelectorAll('[data-row]').forEach((button) => {
      button.addEventListener('click', () => {
        const row = Number(button.dataset.row);
        if (on.has(row)) {
          if (on.size === 1) {
            return;
          }
          on.delete(row);
        }
        else {
          on.add(row);
        }
        button.setAttribute('aria-pressed', String(on.has(row)));
        if (!on.has(events[sel].row)) {
          const here = events[sel].a;
          const near = shown().reduce((best, e) => (Math.abs(e.a - here) < Math.abs(best.a - here) ? e : best));
          show(near.i, { move: true, say: true });
        }
        else {
          show(sel);
        }
      });
    });

    browse.addEventListener('keydown', (event) => {
      if (event.altKey || event.ctrlKey || event.metaKey || event.target.closest('input, textarea, select')) {
        return;
      }
      const v = shown();
      if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
        step(event.key === 'ArrowRight' ? 1 : -1);
      }
      else if (event.key === 'Home' || event.key === 'End') {
        show((event.key === 'Home' ? v[0] : v[v.length - 1]).i, { move: true, say: true });
      }
      else {
        return;
      }
      event.preventDefault();
    });

    // The band: a click on a mark picks it (a disc zooms in); a drag moves
    // through time.
    let pan = null;
    band.addEventListener('pointerdown', (event) => {
      if (event.button !== 0) {
        return;
      }
      pan = { id: event.pointerId, x: event.clientX, from: { ...win }, target: event.target, moved: false };
    });
    band.addEventListener('pointermove', (event) => {
      if (!pan || pan.id !== event.pointerId) {
        return;
      }
      const dx = event.clientX - pan.x;
      if (!pan.moved && Math.abs(dx) < 5) {
        return;
      }
      if (!pan.moved) {
        pan.moved = true;
        band.setPointerCapture(event.pointerId);
        band.classList.add('is-panning');
        window.cancelAnimationFrame(frame);
      }
      const span = pan.from.b - pan.from.a;
      const shift = (dx / Math.max(1, band.clientWidth - PAD * 2)) * span;
      win = clamp(pan.from.a - shift, pan.from.b - shift);
      draw();
    });
    const endPan = (event) => {
      if (!pan || pan.id !== event.pointerId) {
        return;
      }
      const { moved, target } = pan;
      pan = null;
      band.classList.remove('is-panning');
      if (moved || event.type === 'pointercancel' || !(target instanceof Element)) {
        return;
      }
      const mark = target.closest('[data-i], [data-zoom]');
      if (!mark) {
        return;
      }
      if (mark.dataset.zoom) {
        const [a, b] = mark.dataset.zoom.split(',').map(Number);
        const span = Math.max(MIN_SPAN, (b - a) * 1.3);
        glide((a + b) / 2 - span / 2, (a + b) / 2 + span / 2);
        pickWithin(a, b);
      }
      else {
        show(Number(mark.dataset.i), { say: true });
      }
    };
    band.addEventListener('pointerup', endPan);
    band.addEventListener('pointercancel', endPan);

    // The strip: drag the window, or click to move it there.
    let grab = null;
    const yearAt = (clientX) => {
      const r = strip.getBoundingClientRect();
      return domain.a + ((clientX - r.left - PAD) / Math.max(1, r.width - PAD * 2)) * (domain.b - domain.a);
    };
    strip.addEventListener('pointerdown', (event) => {
      if (event.button !== 0) {
        return;
      }
      const v = yearAt(event.clientX);
      const span = win.b - win.a;
      window.cancelAnimationFrame(frame);
      if (v < win.a || v > win.b) {
        win = clamp(v - span / 2, v + span / 2);
        draw();
      }
      grab = { id: event.pointerId, offset: v - win.a, x: event.clientX, held: false };
    });
    strip.addEventListener('pointermove', (event) => {
      if (!grab || grab.id !== event.pointerId) {
        return;
      }
      if (!grab.held && Math.abs(event.clientX - grab.x) < 4) {
        return;
      }
      if (!grab.held) {
        grab.held = true;
        strip.setPointerCapture(event.pointerId);
      }
      const span = win.b - win.a;
      const a = yearAt(event.clientX) - grab.offset;
      win = clamp(a, a + span);
      draw();
    });
    const drop = () => {
      grab = null;
    };
    strip.addEventListener('pointerup', drop);
    strip.addEventListener('pointercancel', drop);

    // A swipe on the stage steps, on touch screens.
    let swipe = null;
    stage.addEventListener('pointerdown', (event) => {
      swipe = event.pointerType === 'touch' ? event.clientX : null;
    });
    stage.addEventListener('pointerup', (event) => {
      if (swipe !== null && Math.abs(event.clientX - swipe) > 50) {
        step(event.clientX < swipe ? 1 : -1);
      }
      swipe = null;
    });

    const resize = new ResizeObserver(() => {
      if (band.clientWidth !== width) {
        width = band.clientWidth;
        draw();
      }
    });

    // List or browse, remembered.
    const switcher = root.querySelector('[data-pf-tl-switch]');
    const toggle = switcher.querySelector('[data-pf-tl-toggle]');
    function view(browsing) {
      root.classList.toggle('is-browsing', browsing);
      // The band takes the gallery's full width; its text keeps the measure.
      if (root.parentElement) {
        root.parentElement.classList.toggle('pf-tl-wide', browsing);
      }
      browse.hidden = !browsing;
      list.hidden = browsing;
      toggle.textContent = browsing ? toggle.dataset.labelList : toggle.dataset.labelBrowse;
      if (browsing) {
        width = 0;
        resize.observe(band);
      }
      else {
        resize.disconnect();
      }
    }
    toggle.addEventListener('click', () => {
      const browsing = !root.classList.contains('is-browsing');
      remember(browsing ? 'browse' : 'list');
      view(browsing);
    });

    // Starts on the event the address names, else the first with a
    // picture or clip in the opening years.
    const named = events.find((e) => location.hash === '#' + e.anchor);
    const opening = events.filter((e) => e.m >= win.a && e.m <= win.b);
    const start = named || opening.find((e) => e.media) || opening[0] || events[0];
    if (named) {
      const span = win.b - win.a;
      win = clamp(named.m - span / 2, named.m + span / 2);
    }
    switcher.hidden = false;
    view(remembered() !== 'list');
    show(start.i);
  }

  Drupal.behaviors.pfExhibitTimeline = {
    attach(context) {
      once('pf-tl-browse', '[data-pf-timeline]', context).forEach(init);
    },
  };

})(Drupal, once);

/**
 * @file
 * An exhibition's map: its timeline at a glance, under the cover
 * (includes/exhibit-timeline.html.twig, src/ExhibitTimeline.php).
 *
 * Over the list, which stays in the page as the fallback and behind
 * Options > Read as a list:
 * - The band, on one line: every event the same small square on a shared
 *   baseline, filled for a picture or clip, open for text only. Where
 *   events crowd they stand as a block of squares (no numbers), which
 *   opens when clicked. A span ("1941/1945") is a thin bracket. The
 *   context gallery's events (Display "Timeline context") run muted on a
 *   lane of their own beneath. Options > Each gallery gives every gallery
 *   its lane, its periods shaded. Dragging the band moves through time;
 *   Ctrl or Cmd with the wheel (or a pinch) zooms, the plain wheel scrolls
 *   the page. Zoomed to months, each year starts at a dashed line and the
 *   year in view stays at the axis's left.
 * - The years shown, above the band.
 * - The overview, under it: the whole span, every event a tick, with a
 *   window on the stretch the band shows. Drag the window to pan, its ends
 *   to zoom, or click the line to go there.
 * - The band's toolbar, in a head with the years shown: All years, zoom,
 *   and Options (one line or each gallery, the galleries shown, a decade,
 *   the folding of empty years, the list).
 * - The event shown, as the exhibitions carousel shows an exhibition: its
 *   picture faded behind it (two layers that crossfade), its wall tile's
 *   label band (format mark, speaker, listening time) with its date, its
 *   title, gallery and period, its opening words, and its picture (or its
 *   year set large) at the right; under it the count and progress line,
 *   Previous / Next with the next title, and a slab into its gallery
 *   (js/exhibition.js opens it, in the object view on a wall); a click on
 *   the picture does the same. Previous and Next, the arrow keys, Home and
 *   End, and a swipe on the stage step through the events in date order; stepping into a block
 *   opens it, so the chosen event moves along the axis.
 * - The strip ("you are here"): past the map, a slim bar at the top with
 *   the band's squares, the entry being read in the accent, its gallery
 *   and period, and a way back up to the map.
 *
 * The band, the overview and the strip are pictures for the pointer
 * (aria-hidden); the buttons and the stage carry everything, and a polite
 * live region names each event as it is reached. Reduced motion (the OS
 * setting or Settings > Reduce motion) makes every change instant. Without
 * this script, or without ResizeObserver, the list shows as before.
 */
(function (Drupal, once) {
  'use strict';

  const ROOT = document.documentElement;
  const STORE = 'pfTimelineView';
  // Years with no events for longer than this fold to a short gap.
  const GAP = 10;
  const GAP_WIDTH = 1.2;
  const MIN_SPAN = 1 / 12;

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

  const year = (v) => Math.floor(v + 1e-6);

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
    const strands = (data.strands || []).map((s) => (typeof s === 'string' ? { title: s, context: false } : s));
    const events = (data.events || []).filter((e) => typeof e.a === 'number' && typeof e.b === 'number');
    if (events.length < 2 || !strands.length) {
      return;
    }

    const q = (selector) => browse.querySelector(selector);
    const bandBox = q('[data-pf-tl-band]');
    const band = bandBox.querySelector('svg');
    const wheelHint = q('[data-pf-tl-wheel]');
    const track = q('[data-pf-tl-track]');
    const trackSvg = track.querySelector('svg');
    const windowEl = q('[data-pf-tl-window]');
    const stage = q('[data-pf-tl-stage]');
    // The expand mark after "Open in…", from the server's icon set; none if
    // the file is missing.
    const openIcon = q('[data-pf-tl-open-icon]');
    const count = q('[data-pf-tl-count]');
    const meter = q('[data-pf-tl-meter]');
    const upnext = q('[data-pf-tl-upnext]');
    const upnextTitle = q('[data-pf-tl-upnext-title]');
    const openSlab = q('[data-pf-tl-open]');
    const plates = Array.from(browse.querySelectorAll('[data-pf-tl-plate]'));
    let plateSrc = null;
    const live = q('[data-pf-tl-live]');
    const yearsEl = q('[data-pf-tl-years]');
    const steps = browse.querySelectorAll('[data-pf-tl-step]');
    const zoomIn = q('[data-pf-tl-zoom="in"]');
    const zoomOut = q('[data-pf-tl-zoom="out"]');
    const allYears = q('[data-pf-tl-all]');
    const more = q('[data-pf-tl-more]');
    const options = q('[data-pf-tl-options]');
    const monthName = (style) => Array.from({ length: 12 }, (_, m) => new Intl.DateTimeFormat(ROOT.lang || 'en', { month: style, timeZone: 'UTC' }).format(new Date(Date.UTC(2000, m, 1))));
    const monthsLong = monthName('long');
    const months = monthName('short');

    // Each event: its place (a span from its start, a point at the middle of
    // its day, month or year), whether it is context, whether it is a span
    // long enough to draw as one.
    events.forEach((e, i) => {
      e.i = i;
      e.cx = Boolean(e.context || (strands[e.row] && strands[e.row].context));
      e.span = Boolean(e.range) && e.b - e.a > 0.2;
      e.m = e.span ? e.a : (e.a + e.b) / 2;
      e.mark = Boolean(e.image) || e.clips > 0;
    });
    // Spans packed into tracks: per gallery (each gallery's lane), and for
    // the one line (the galleries together, the context apart).
    const tracksBy = strands.map(() => []);
    const tracksOne = [];
    const tracksContext = [];
    const pack = (ends, e) => {
      let k = ends.findIndex((end) => end <= e.a);
      if (k < 0) {
        k = ends.length;
        ends.push(0);
      }
      ends[k] = e.b;
      return k;
    };
    events.forEach((e) => {
      if (e.span) {
        e.trackBy = pack(tracksBy[e.row], e);
        e.trackOne = pack(e.cx ? tracksContext : tracksOne, e);
      }
    });
    // A gallery's periods, from the first to the last event under each
    // heading ("The lawsuits, 1946–1953").
    const periods = [];
    events.forEach((e) => {
      if (!e.period) {
        return;
      }
      let p = periods.find((o) => o.row === e.row && o.name === e.period);
      if (!p) {
        p = { row: e.row, name: e.period, a: e.a, b: e.b };
        periods.push(p);
      }
      p.a = Math.min(p.a, e.a);
      p.b = Math.max(p.b, e.b);
    });

    const firstYear = year(Math.min(...events.map((e) => e.a)));
    const lastYear = year(Math.max(...events.map((e) => e.b)) - 0.01);
    const domain = { a: firstYear - 1, b: lastYear + 2 };
    const on = new Set(strands.map((_, r) => r));
    let fold = true;
    let split = false;
    let gaps = [];
    let win = { a: domain.a, b: domain.b };
    let sel = 0;
    let hover = -1;
    let frame = 0;
    let width = 0;
    let unpackTimer = 0;

    const shown = () => events.filter((e) => on.has(e.row));

    // Folding: a stretch of more than GAP years with no event shown is
    // drawn GAP_WIDTH years wide.
    function computeGaps() {
      const spans = shown().map((e) => [e.a, e.b]).sort((p, o) => p[0] - o[0]);
      gaps = [];
      if (!spans.length) {
        return;
      }
      let end = spans[0][1];
      spans.slice(1).forEach(([a, b]) => {
        if (a - end > GAP) {
          gaps.push([end + 0.5, a - 0.5]);
        }
        end = Math.max(end, b);
      });
    }
    const f = (v) => {
      if (!fold) {
        return v;
      }
      let d = v;
      gaps.forEach(([a, b]) => {
        if (v >= b) {
          d -= (b - a) - GAP_WIDTH;
        }
        else if (v > a) {
          d -= (v - a) * (1 - GAP_WIDTH / (b - a));
        }
      });
      return d;
    };
    const finv = (d) => {
      let lo = domain.a - 200;
      let hi = domain.b + 200;
      for (let k = 0; k < 50; k++) {
        const mid = (lo + hi) / 2;
        if (f(mid) < d) {
          lo = mid;
        }
        else {
          hi = mid;
        }
      }
      return (lo + hi) / 2;
    };

    // Text widths for placing labels, in the band's own font.
    const ctx = document.createElement('canvas').getContext('2d');
    const font = window.getComputedStyle(band).fontFamily || 'sans-serif';
    function measure(text, weight) {
      ctx.font = (weight || 400) + ' 13px ' + font;
      return ctx.measureText(text).width;
    }
    function fit(text, room) {
      if (measure(text) <= room) {
        return text;
      }
      let s = text;
      while (s.length > 6) {
        s = s.slice(0, -1).trimEnd();
        if (measure(s + '…') <= room) {
          return s + '…';
        }
      }
      return '';
    }
    const say = (text) => {
      live.textContent = text;
    };

    function clamp(a, b) {
      const s = Math.min(Math.max(b - a, MIN_SPAN), domain.b - domain.a);
      const start = Math.max(domain.a, Math.min(a, domain.b - s));
      return { a: start, b: start + s };
    }

    // "1934–1953", "Dec 1952 – Jan 1954", "June–July 1953", "1953": a span
    // as words, kept within the events' first and last years.
    function rangeLabel(a, b) {
      if (b - a >= 1.5) {
        const p = Math.min(Math.max(Math.round(a), firstYear), lastYear);
        const o = Math.min(Math.max(Math.round(b), firstYear), lastYear);
        return p === o ? String(p) : p + '–' + o;
      }
      const ya = year(a);
      const yb = year(b - 0.001);
      const ma = Math.max(0, Math.min(11, Math.floor((a - ya) * 12)));
      const mb = Math.max(0, Math.min(11, Math.floor((b - 0.001 - yb) * 12)));
      if (ya !== yb) {
        return months[ma] + ' ' + ya + ' – ' + months[mb] + ' ' + yb;
      }
      return ma === mb ? monthsLong[ma] + ' ' + ya : monthsLong[ma] + '–' + monthsLong[mb] + ' ' + ya;
    }
    function showYears() {
      const whole = win.b - win.a >= domain.b - domain.a - 0.01;
      yearsEl.textContent = whole ? firstYear + '–' + lastYear : rangeLabel(Math.max(win.a, domain.a), Math.min(win.b, domain.b));
    }

    // Glides the band to a span (instant with reduced motion).
    function go(a, b) {
      const t = clamp(a, b);
      const fa = f(win.a);
      const fb = f(win.b);
      const ta = f(t.a);
      const tb = f(t.b);
      window.cancelAnimationFrame(frame);
      if (reduceMotion()) {
        win = t;
        draw();
        showYears();
        return;
      }
      const t0 = window.performance.now();
      const tick = (now) => {
        let p = Math.min(1, (now - t0) / 420);
        p = 1 - (1 - p) ** 3;
        win = { a: finv(fa + (ta - fa) * p), b: finv(fb + (tb - fb) * p) };
        draw();
        if (p < 1) {
          frame = window.requestAnimationFrame(tick);
        }
        else {
          win = t;
          draw();
          showYears();
        }
      };
      frame = window.requestAnimationFrame(tick);
    }

    function lanes() {
      if (split) {
        return strands.map((s, r) => ({
          name: s.title,
          row: r,
          context: s.context,
          events: events.filter((e) => e.row === r),
          periods: periods.filter((p) => p.row === r),
          tracks: tracksBy[r].length,
          track: (e) => e.trackBy,
        })).filter((ln) => on.has(ln.row));
      }
      const out = [];
      const rooms = events.filter((e) => !e.cx && on.has(e.row));
      if (rooms.length) {
        out.push({ name: '', row: -1, big: true, events: rooms, periods: [], tracks: tracksOne.length, track: (e) => e.trackOne });
      }
      const context = strands.map((s, r) => r).filter((r) => strands[r].context && on.has(r));
      if (context.length) {
        out.push({
          name: context.map((r) => strands[r].title).join(', '),
          row: context.length === 1 ? context[0] : -1,
          context: true,
          events: events.filter((e) => e.cx && on.has(e.row)),
          periods: [],
          tracks: tracksContext.length,
          track: (e) => e.trackOne,
        });
      }
      return out;
    }

    function drawBand() {
      const W = band.clientWidth;
      if (!W) {
        return;
      }
      const whole = win.b - win.a >= domain.b - domain.a - 0.01;
      zoomOut.disabled = whole;
      allYears.disabled = whole;
      zoomIn.disabled = win.b - win.a <= MIN_SPAN + 0.001;
      const L = 10;
      const R = 10;
      const fa = f(win.a);
      const fb = f(win.b);
      const x = (v) => L + (f(v) - fa) / (fb - fa) * (W - L - R);
      const TR = 16;
      const all = lanes();
      let y = 0;
      all.forEach((ln) => {
        ln.head = ln.name ? 24 : 6;
        ln.body = ln.big ? 78 : (ln.context ? 30 : 36);
        ln.y = y;
        ln.h = ln.head + ln.body + ln.tracks * TR + 6;
        y += ln.h;
      });
      const H = y + 30;
      bandBox.style.height = H + 'px';
      band.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
      let back = '';
      let marks = '';
      let text = '';
      let targets = '';
      all.forEach((ln) => {
        const top = ln.y + ln.head;
        const dotY = top + (ln.big ? 30 : ln.body / 2);
        const cx = ln.context ? ' is-context' : '';
        back += `<line class="pf-tlb__rule" x1="0" x2="${W}" y1="${ln.y + ln.h}" y2="${ln.y + ln.h}"/>`;
        let nameEnd = L;
        if (ln.name) {
          text += `<text class="pf-tlb__lane${cx}" x="${L}" y="${ln.y + 16}">${esc(ln.name)}</text>`;
          nameEnd = L + measure(ln.name, 700) + 14;
        }
        ln.periods.forEach((p) => {
          const x0 = Math.max(0, x(p.a) - 5);
          const x1 = Math.min(W, x(p.b) + 5);
          if (x1 - x0 < 2) {
            return;
          }
          back += `<g data-z="${p.a},${p.b}" data-n="${esc(p.name)}" data-l="${p.row}"><title>${esc(p.name)}</title><rect class="pf-tlb__period" x="${x0}" y="${top - 2}" width="${x1 - x0}" height="${ln.h - ln.head - 4}"/></g>`;
          const tx = Math.max(x0 + 4, nameEnd);
          const room = Math.min(x1, W - R) - 4 - tx;
          if (room < 44) {
            return;
          }
          const short = p.name.split(/,\s|:\s/)[0];
          const t = measure(p.name) <= room ? p.name : fit(short, room);
          if (t) {
            text += `<text class="pf-tlb__period-name" x="${tx}" y="${ln.y + 16}">${esc(t)}</text>`;
            nameEnd = tx + measure(t) + 12;
          }
        });

        const labels = [];
        const taken = { sub: [] };
        // Spans: a thin bracket each, on its own track below the squares.
        const spans = ln.events.filter((e) => e.span && x(e.b) > -20 && x(e.a) < W + 20);
        spans.forEach((e) => {
          const k = ln.track(e);
          const by = top + ln.body + k * TR + 2;
          const x0 = x(e.a);
          const w = Math.max(4, x(e.b) - x0);
          const chosen = e.i === sel ? ' is-current' : '';
          marks += `<g data-i="${e.i}"><title>${esc(e.title + ', ' + e.label)}</title><rect class="pf-tlb__hit" x="${x0 - 6}" y="${by - 14}" width="${w + 12}" height="28"/><path class="pf-tlb__span${cx}${chosen}" d="M${x0} ${by - 3.5}v7M${x0} ${by}H${x0 + w}M${x0 + w} ${by - 3.5}v7"/></g>`;
          if (ln.context) {
            const next = spans.filter((o) => o.a > e.a).map((o) => x(o.a));
            labels.push({ e, x: Math.max(L, x0), y: dotY, lim: next.length ? Math.min(...next) - 8 : W - R, row: 'd' });
          }
          else {
            const next = spans.filter((o) => ln.track(o) === k && o.a >= e.b).map((o) => x(o.a));
            labels.push({ e, x: x0 + w + 6, y: by, lim: next.length ? Math.min(...next) - 6 : W - R, row: 't' + k });
          }
        });

        // Points: every event the same square on a shared baseline; a busy
        // stretch is a block of them.
        const points = ln.events.filter((e) => !e.span).map((e) => ({ e, x: x(e.m) })).filter((p) => p.x > -20 && p.x < W + 20);
        const tight = win.b - win.a <= MIN_SPAN + 0.002;
        const S = ln.big ? 6 : 5;
        const GP = 1.5;
        const RW = ln.big ? 4 : 2;
        const blockWidth = (n) => Math.ceil(n / RW) * (S + GP) - GP;
        const mid = (g) => (g[0].x + g[g.length - 1].x) / 2;
        const HM = RW * (S + GP) - GP;
        const base = dotY + HM / 2;
        const sy = base - S / 2;
        // An event stands alone once the view is no wider than a few of its
        // own date spans (a bare year, a month).
        const settled = (p) => tight || win.b - win.a <= 3 * (p.e.b - p.e.a) + MIN_SPAN;
        const groups = [];
        points.forEach((p) => {
          const g = groups[groups.length - 1];
          const last = g && g[g.length - 1];
          if (g && !settled(p) && !settled(last) && p.x - last.x < (ln.big ? 30 : (ln.context ? 10 : 20))) {
            g.push(p);
          }
          else {
            groups.push([p]);
          }
        });
        const extent = (g) => (g.length > 1 ? [mid(g) - blockWidth(g.length) / 2, mid(g) + blockWidth(g.length) / 2] : [g[0].x - 8, g[0].x + 8]);
        const loose = (g) => g.length > 1 || !settled(g[0]);
        for (let k = 0; k < groups.length - 1;) {
          if (!ln.context && loose(groups[k]) && loose(groups[k + 1]) && (groups[k].length > 1 || groups[k + 1].length > 1) && extent(groups[k + 1])[0] - extent(groups[k])[1] < 12) {
            groups.splice(k, 2, groups[k].concat(groups[k + 1]));
            k = Math.max(0, k - 1);
          }
          else {
            k++;
          }
        }
        let edge = -Infinity;
        groups.forEach((g) => {
          const half = g.length > 1 ? blockWidth(g.length) / 2 : S / 2;
          g.c = Math.max(g.length > 1 ? mid(g) : g[0].x, edge + 6 + half);
          edge = g.c + half;
        });
        const square = (p, sx, sy0, s) => `<rect class="pf-tlb__dot${p.e.mark ? ' is-media' : ''}${cx}${p.e.i === sel ? ' is-current' : ''}" x="${sx + 0.75}" y="${sy0 + 0.75}" width="${s - 1.5}" height="${s - 1.5}"/>`;
        const items = [];
        groups.forEach((g) => {
          if (g.length > 1) {
            const n = g.length;
            const c = g.c;
            const a = g[0].e.a;
            const b = Math.max(...g.map((p) => p.e.b));
            const has = g.some((p) => p.e.i === sel);
            const label = rangeLabel(a, b);
            const rows = Math.min(RW, n);
            const w = blockWidth(n);
            const h = rows * (S + GP) - GP;
            const gx = c - w / 2;
            const gy = base - h;
            const halo = has ? `<rect class="pf-tlb__halo" x="${gx - 3}" y="${gy - 3}" width="${w + 6}" height="${h + 6}"/>` : '';
            const title = Drupal.t('@count events, @span', { '@count': n, '@span': label });
            marks += `<g data-z="${a},${b}" data-n="${esc(label)}" data-l="${ln.row}"><title>${esc(title)}</title><rect class="pf-tlb__hit" x="${c - Math.max(16, w / 2 + 6)}" y="${base - HM / 2 - Math.max(20, HM / 2 + 6)}" width="${Math.max(32, w + 12)}" height="${Math.max(40, HM + 12)}"/>${halo}${g.map((p, j) => square(p, gx + Math.floor(j / RW) * (S + GP), base - S - (j % RW) * (S + GP), S)).join('')}</g>`;
            if (ln.big) {
              const ya = Math.floor(a);
              const yb = Math.floor(b - 1e-6);
              const sub = win.b - win.a < 8 ? label : (ya === yb ? String(ya) : ya + '–' + yb);
              const sw = measure(sub);
              const sx = c - sw / 2;
              if (sx >= 0 && sx + sw <= W && !taken.sub.some(([p, o]) => sx < o && sx + sw > p)) {
                taken.sub.push([sx - 8, sx + sw + 8]);
                text += `<text class="pf-tlb__sub" x="${c}" y="${base + 15}">${esc(sub)}</text>`;
              }
            }
            items.push({ x: c, r: w / 2 + 6 });
            return;
          }
          const p = g[0];
          const X = g.c;
          const halo = p.e.i === sel ? `<rect class="pf-tlb__halo" x="${X - S / 2 - 3}" y="${sy - S / 2 - 3}" width="${S + 6}" height="${S + 6}"/>` : '';
          marks += `<g data-i="${p.e.i}"><title>${esc(p.e.title + ', ' + p.e.label)}</title><rect class="pf-tlb__hit" x="${X - 16}" y="${sy - 20}" width="32" height="40"/>${halo}${square(p, X - S / 2, sy - S / 2, S)}</g>`;
          items.push({ x: X, r: S / 2 + 5, e: p.e });
        });
        items.sort((p, o) => p.x - o.x);
        items.forEach((it, k) => {
          if (it.e) {
            labels.push({ e: it.e, x: it.x + S / 2 + 7, y: sy, lim: k + 1 < items.length ? items[k + 1].x - items[k + 1].r - 6 : W - R, row: 'd', back: it.x - S / 2 - 7 });
          }
        });
        // Labels where they fit, the chosen and the pointed-at first; the
        // chosen one is always shown, above its square if need be.
        const rank = (l) => (l.e.i === sel ? 2 : 0) + (l.e.i === hover ? 1 : 0);
        labels.sort((p, o) => rank(o) - rank(p));
        labels.forEach((l) => {
          const strong = rank(l) > 0;
          const w = measure(l.e.title, strong ? 700 : 400);
          let x0 = l.x;
          let ly = l.y;
          if (x0 + w > l.lim) {
            if (!strong) {
              return;
            }
            if (l.back !== undefined) {
              x0 = Math.max(L, Math.min(l.back + 7 + S / 2 - w / 2, W - R - w));
              ly = base - HM - 8;
            }
            else {
              x0 = Math.min(x0, W - R - w);
            }
          }
          const row = taken[l.row] || (taken[l.row] = []);
          const clash = row.some(([a, b]) => x0 < b && x0 + w > a);
          if ((!strong && (x0 < 0 || clash)) || (strong && l.e.i !== sel && clash)) {
            return;
          }
          row.push([x0 - 6, x0 + w + 6]);
          // The label is part of its event's target.
          targets += `<g data-i="${l.e.i}"><rect class="pf-tlb__hit" x="${x0 - 4}" y="${ly - 12}" width="${w + 8}" height="24"/></g>`;
          text += `<text class="pf-tlb__label${cx}${strong ? ' is-current' : ''}" x="${x0}" y="${ly + 4.5}">${esc(l.e.title)}</text>`;
        });
      });

      // The axis: folded stretches marked with a dotted line, ticks at a
      // step that leaves room for each label.
      const ay = H - 24;
      back += `<line class="pf-tlb__rule" x1="0" x2="${W}" y1="${ay}" y2="${ay}"/>`;
      if (fold) {
        gaps.forEach(([a, b]) => {
          const xa = x(a);
          const xb = x(b);
          if (xb < 0 || xa > W) {
            return;
          }
          const mx = (xa + xb) / 2;
          back += `<line class="pf-tlb__fold" x1="${mx}" x2="${mx}" y1="0" y2="${ay}"/><path class="pf-tlb__break" d="M${mx - 5} ${ay + 5}l4 -10M${mx + 1} ${ay + 5}l4 -10"/>`;
        });
      }
      const per = (W - L - R) / (fb - fa);
      const step = [1 / 12, 1 / 4, 1, 2, 5, 10, 20, 50].find((s) => s * per >= 46) || 50;
      let last = -99;
      let pinnedEnd = -99;
      // Zoomed to months: the year in view stays at the left, until the
      // next year's boundary pushes it out.
      if (step < 1) {
        const y0 = year(Math.max(win.a, domain.a) + 1e-4);
        const sw = measure(String(y0), 700) + 4;
        const sx = Math.min(6, x(y0 + 1) - sw / 2 - sw - 14);
        if (sx + sw > 0) {
          text += `<text class="pf-tlb__tick is-year" x="${sx}" y="${H - 5}">${y0}</text>`;
          pinnedEnd = sx + sw + 10;
        }
      }
      for (let v = Math.ceil(win.a / step - 1e-9) * step; v <= win.b + 1e-9; v += step) {
        if (fold && gaps.some(([a, b]) => v > a && v < b)) {
          continue;
        }
        const X = x(v);
        if (X < 14 || X > W - 14 || X - last < 44) {
          continue;
        }
        last = X;
        const y0 = year(v);
        const mo = Math.round((v - y0) * 12) % 12;
        const isYear = step < 1 && !mo;
        if (isYear) {
          back += `<line class="pf-tlb__year" x1="${X}" x2="${X}" y1="0" y2="${ay}"/>`;
        }
        back += `<line class="pf-tlb__notch${isYear ? ' is-year' : ''}" x1="${X}" x2="${X}" y1="${ay}" y2="${ay + (isYear ? 8 : 5)}"/>`;
        if (isYear || X - 22 >= pinnedEnd) {
          text += `<text class="pf-tlb__tick${isYear ? ' is-year' : ''}" x="${X}" y="${H - 5}" text-anchor="middle">${step < 1 && mo ? months[mo] : y0}</text>`;
        }
      }
      band.innerHTML = back + targets + marks + text;
    }

    // The overview: the whole span, every event a tick, and the window.
    let overviewKey = '';
    let overviewSel = -1;
    function overview() {
      const A = f(domain.a);
      const T = f(domain.b) - A;
      const key = fold + '|' + gaps.map((g) => g.join()).join() + '|' + Array.from(on).join();
      if (key !== overviewKey) {
        overviewKey = key;
        overviewSel = -1;
        trackSvg.innerHTML = '<line class="pf-tlb__base" x1="0" x2="1000" y1="14" y2="14"/>' + shown().map((e) => {
          const px = ((f(e.m) - A) / T * 1000).toFixed(1);
          return `<line data-o="${e.i}" class="pf-tlb__mark${e.cx ? ' is-context' : ''}" x1="${px}" x2="${px}" y1="10" y2="18"/>`;
        }).join('');
      }
      if (overviewSel !== sel) {
        const old = trackSvg.querySelector('.is-current');
        if (old) {
          old.classList.remove('is-current');
        }
        const now = trackSvg.querySelector(`[data-o="${sel}"]`);
        if (now) {
          now.classList.add('is-current');
        }
        overviewSel = sel;
      }
      const left = (f(win.a) - A) / T * 100;
      const span = (f(win.b) - f(win.a)) / T * 100;
      windowEl.style.left = 'min(' + left.toFixed(3) + '%, calc(100% - 8px))';
      windowEl.style.width = 'max(' + span.toFixed(3) + '%, 8px)';
      windowEl.classList.toggle('is-small', windowEl.offsetWidth < 28);
      windowEl.classList.toggle('is-whole', span > 99.5);
    }

    function draw() {
      drawBand();
      overview();
    }

    // Stepping into a block opens it, so the chosen event moves along the
    // axis rather than up a column.
    function unpack(n) {
      const g = band.querySelector('[data-z] .is-current');
      if (!g || !n) {
        return;
      }
      let [a, b] = g.parentNode.dataset.z.split(',').map(Number);
      const pad = Math.max(1 / 24, (b - a) * 0.08);
      const s = win.b - win.a;
      a -= pad;
      b += pad;
      if (b - a > 0.7 * s) {
        const e = events[sel];
        const h = Math.max(s / 6, 1.5 * (e.b - e.a));
        if (2 * h >= 0.9 * s) {
          return;
        }
        a = e.m - h;
        b = e.m + h;
      }
      go(a, b);
      unpackTimer = window.setTimeout(() => unpack(n - 1), reduceMotion() ? 0 : 440);
    }

    function picture(e) {
      const box = el('div', 'pf-tlb__pic');
      // A tap on the picture opens the entry too. The words' link is the
      // one screen readers and the Tab key meet, so this one stays out of
      // both, and the picture's alt text stays outside it.
      if (entryOf(e)) {
        const open = el('a', 'pf-tlb__pic-link');
        open.href = '#' + e.anchor;
        open.tabIndex = -1;
        open.setAttribute('aria-hidden', 'true');
        // Opens over the page as it is (js/exhibition.js), as the slab does.
        open.setAttribute('data-pf-exhibit-stay', '');
        box.append(open);
      }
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

    // The slab under the words, where the carousel has Enter: it opens the
    // entry in its gallery, as the picture does. A context event has no
    // entry: the slab is hidden, its row kept.
    function slab(e, gallery) {
      if (!entryOf(e)) {
        openSlab.hidden = true;
        return;
      }
      const words = e.clips
        ? Drupal.formatPlural(e.clips, 'Listen in @gallery · 1 clip', 'Listen in @gallery · @count clips', { '@gallery': gallery })
        : Drupal.t('Open in @gallery', { '@gallery': gallery });
      const name = el('span', 'visually-hidden', ': ' + e.title);
      const parts = [words, name];
      const mark = openIcon && openIcon.content.querySelector('svg');
      if (mark) {
        const svg = mark.cloneNode(true);
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('focusable', 'false');
        parts.push(svg);
      }
      openSlab.replaceChildren(...parts);
      openSlab.href = '#' + e.anchor;
      openSlab.hidden = false;
    }

    // The plate: the event's picture faded behind the stage, crossfading
    // between two layers as it changes; its smallest size, as the
    // carousel's plate uses its 640px one.
    function plate(e) {
      let src = null;
      if (e.image) {
        src = e.image.src;
        if (e.image.srcset) {
          const sizes = e.image.srcset.split(',').map((c) => c.trim().split(/\s+/)).map(([u, w]) => [u, parseInt(w, 10) || 0]).filter(([u, w]) => u && w >= 480).sort((a, b) => a[1] - b[1]);
          if (sizes.length) {
            src = sizes[0][0];
          }
        }
      }
      if (src === plateSrc) {
        return;
      }
      plateSrc = src;
      const on = plates.find((layer) => layer.classList.contains('is-on'));
      const next = plates.find((layer) => layer !== on) || plates[0];
      if (on) {
        on.classList.remove('is-on');
      }
      if (src && next) {
        next.style.backgroundImage = 'url("' + src.replace(/["\\]/g, '\\$&') + '")';
        next.classList.add('is-on');
      }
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

    // Where an event's entry is on the page, or null (a context entry).
    const entryOf = (e) => (!e.cx && e.anchor ? document.getElementById(e.anchor) : null);
    // What a reader sees of it: on a wall the entry folds away and its tile
    // or note hangs instead (exhibition.js initWalls).
    const spotOf = (e) => {
      const node = entryOf(e);
      if (!node || node.getClientRects().length) {
        return node;
      }
      const page = node.closest('.pf-section') || document;
      const id = CSS.escape(e.anchor);
      return page.querySelector('[data-pf-tile="' + id + '"], [data-pf-note="' + id + '"]') || null;
    };

    function show(i, { move = false, announce = false } = {}) {
      sel = i;
      const e = events[i];
      const v = shown();
      const n = v.indexOf(e);
      window.clearTimeout(unpackTimer);
      if (move && (e.m < win.a || e.m > win.b)) {
        const s = Math.min(domain.b - domain.a, (win.b - win.a) * 3);
        go(e.m - s / 2, e.m + s / 2);
        unpackTimer = window.setTimeout(() => unpack(5), reduceMotion() ? 0 : 440);
      }
      else {
        draw();
        if (move) {
          unpack(5);
        }
      }

      const gallery = strands[e.row] ? strands[e.row].title : '';
      const text = el('div', 'pf-tlb__text');
      // The label band, as on the event's wall tile: its format mark, a
      // clip's speaker and listening time (the tile's own, cloned), and the
      // event's date on the hollow chip, where the tile has its year.
      const band = el('p', 'pf-exhibit-wall__meta');
      const spot = spotOf(e);
      const tileBand = spot && spot.matches('[data-pf-tile], [data-pf-note]') ? spot.querySelector('.pf-exhibit-wall__meta') : null;
      if (tileBand) {
        tileBand.querySelectorAll(':scope > .pf-exhibit-wall__mark, :scope > .pf-exhibit-wall__tag--speaker').forEach((node) => band.append(node.cloneNode(true)));
      }
      const date = el('time', 'pf-exhibit-wall__tag pf-exhibit-wall__tag--when pf-tlb__date', e.label);
      date.dateTime = e.iso;
      band.append(date);
      const long = tileBand && tileBand.querySelector(':scope > .pf-exhibit-wall__tag--long');
      if (long) {
        band.append(long.cloneNode(true));
      }
      const meta = el('p', 'pf-tlb__meta', gallery);
      if (e.period) {
        const period = el('button', 'pf-tlb__period-link', e.period);
        period.type = 'button';
        period.dataset.pfTlPeriod = '';
        meta.append(' · ', period);
      }
      text.append(band, el('h3', 'pf-tlb__title', e.title), meta);
      if (e.text) {
        text.append(el('p', 'pf-tlb__words', e.text));
      }
      if (e.cx) {
        text.append(el('p', 'pf-tlb__note', Drupal.t('Background to the galleries')));
      }
      stage.replaceChildren(picture(e), text);
      slab(e, gallery);
      plate(e);
      if (!reduceMotion()) {
        stage.classList.remove('is-turning');
        // Restarts the fade.
        void stage.offsetWidth;
        stage.classList.add('is-turning');
      }

      // "06 / 56", the progress line, and what Next brings, as on the
      // exhibitions carousel.
      const pad = (k) => String(k).padStart(2, '0');
      const now = el('span', '', pad(n + 1));
      count.replaceChildren(now, ' / ' + pad(v.length));
      meter.style.transform = 'scaleX(' + ((n + 1) / v.length) + ')';
      const after = v[n + 1];
      upnextTitle.textContent = after ? after.title : '';
      upnext.classList.toggle('is-last', !after);
      steps[0].disabled = n <= 0;
      steps[1].disabled = n >= v.length - 1;
      // An end reached from its own arrow: focus moves to the other one
      // rather than falling to the page.
      steps.forEach((button, k) => {
        if (button.disabled && document.activeElement === button) {
          steps[1 - k].focus();
        }
      });
      if (announce) {
        say(Drupal.t('@title, @date. @n of @count.', { '@title': e.title, '@date': e.label, '@n': n + 1, '@count': v.length }));
      }
      warm(n);
    }

    function step(d) {
      const v = shown();
      const n = Math.max(0, Math.min(v.length - 1, v.indexOf(events[sel]) + d));
      show(v[n].i, { move: true, announce: true });
    }

    // Opens a stretch (a block, a period, a decade); the stage follows when
    // its event is out of sight there.
    function open(label, a, b, row) {
      const pad = Math.max(1 / 24, (b - a) * 0.08);
      go(a - pad, b + pad);
      say(Drupal.t('Showing @span', { '@span': label }));
      const e = events[sel];
      if (on.has(e.row) && e.m >= a - pad && e.m <= b + pad) {
        return;
      }
      const there = shown().filter((o) => o.m >= a - pad && o.m <= b + pad);
      const own = there.filter((o) => o.row === row && o.m >= a && o.m <= b);
      const pool = own.length ? own : there;
      const pick = pool.find((o) => o.mark) || pool[0];
      if (pick) {
        show(pick.i);
      }
    }

    // Toolbar.
    steps.forEach((button) => button.addEventListener('click', () => step(Number(button.dataset.pfTlStep))));
    zoomIn.addEventListener('click', () => {
      const e = events[sel];
      const inside = e.m >= win.a && e.m <= win.b;
      const fm = inside ? f(e.m) : (f(win.a) + f(win.b)) / 2;
      const s = (f(win.b) - f(win.a)) / 4;
      go(finv(fm - s), finv(fm + s));
    });
    zoomOut.addEventListener('click', () => {
      const fm = (f(win.a) + f(win.b)) / 2;
      const s = f(win.b) - f(win.a);
      go(finv(fm - s), finv(fm + s));
    });
    allYears.addEventListener('click', () => {
      go(domain.a, domain.b);
      say(Drupal.t('Showing all years'));
    });
    more.addEventListener('click', () => {
      const opening = options.hidden;
      options.hidden = !opening;
      more.setAttribute('aria-expanded', String(opening));
    });
    stage.addEventListener('click', (ev) => {
      if (!ev.target.closest('[data-pf-tl-period]')) {
        return;
      }
      const e = events[sel];
      const p = periods.find((o) => o.row === e.row && o.name === e.period);
      if (p) {
        open(p.name, p.a, p.b, p.row);
      }
    });
    browse.addEventListener('keydown', (ev) => {
      if (ev.target.closest('input')) {
        return;
      }
      const k = ev.key;
      if (k === 'ArrowRight' || k === 'ArrowLeft') {
        step(k === 'ArrowRight' ? 1 : -1);
        ev.preventDefault();
      }
      else if ((k === '+' || k === '=' || k === '-') && !ev.ctrlKey && !ev.metaKey) {
        const button = k === '-' ? zoomOut : zoomIn;
        if (!button.disabled) {
          button.click();
        }
        ev.preventDefault();
      }
      else if (k === 'Home' || k === 'End') {
        const v = shown();
        show((k === 'Home' ? v[0] : v[v.length - 1]).i, { move: true, announce: true });
        ev.preventDefault();
      }
    });

    // Options: one line or each gallery, the galleries shown, a decade, the
    // folding of empty years.
    const viewButtons = browse.querySelectorAll('[data-pf-tl-view]');
    viewButtons.forEach((button) => {
      button.addEventListener('click', () => {
        split = button.dataset.pfTlView === 'split';
        viewButtons.forEach((o) => o.setAttribute('aria-pressed', String(o === button)));
        draw();
        say(split ? Drupal.t('Each gallery on its own line') : Drupal.t('All galleries on one line'));
      });
    });
    browse.querySelectorAll('[data-row]').forEach((button) => {
      button.addEventListener('click', () => {
        const r = Number(button.dataset.row);
        if (on.has(r)) {
          if (on.size === 1) {
            return;
          }
          on.delete(r);
        }
        else {
          on.add(r);
        }
        button.setAttribute('aria-pressed', String(on.has(r)));
        computeGaps();
        if (!on.has(events[sel].row)) {
          const h = events[sel].a;
          const near = shown().reduce((p, e) => (Math.abs(e.a - h) < Math.abs(p.a - h) ? e : p));
          show(near.i, { move: true, announce: true });
        }
        else {
          show(sel);
        }
      });
    });
    const decades = q('[data-pf-tl-decades]');
    Array.from(new Set(events.map((e) => Math.floor(e.m / 10) * 10))).forEach((d) => {
      const button = el('button', 'pf-tlb__choice', d + 's');
      button.type = 'button';
      button.addEventListener('click', () => open(d + 's', d, d + 10));
      decades.append(button);
    });
    q('[data-pf-tl-fold]').addEventListener('change', (ev) => {
      fold = ev.target.checked;
      draw();
      say(fold ? Drupal.t('Years with no events folded') : Drupal.t('True scale'));
    });

    // The band: point at an event to name it, click a square or label to
    // show it, a block or period to open it; drag to move through time.
    let pan = null;
    band.addEventListener('pointerdown', (ev) => {
      if (ev.button !== 0) {
        return;
      }
      pan = { x: ev.clientX, fa: f(win.a), fb: f(win.b), target: ev.target, moved: false };
    });
    band.addEventListener('pointermove', (ev) => {
      if (!pan) {
        const g = ev.target.closest && ev.target.closest('[data-i]');
        const h = g ? Number(g.dataset.i) : -1;
        if (h !== hover) {
          hover = h;
          drawBand();
        }
        return;
      }
      const dx = ev.clientX - pan.x;
      if (!pan.moved && Math.abs(dx) < 5) {
        return;
      }
      if (!pan.moved) {
        pan.moved = true;
        band.setPointerCapture(ev.pointerId);
        window.cancelAnimationFrame(frame);
      }
      const dd = dx / Math.max(1, band.clientWidth - 20) * (pan.fb - pan.fa);
      win = clamp(finv(pan.fa - dd), finv(pan.fb - dd));
      draw();
    });
    const endPan = (ev) => {
      if (!pan) {
        return;
      }
      const { moved, target } = pan;
      pan = null;
      if (moved) {
        showYears();
        return;
      }
      if (ev.type === 'pointercancel') {
        return;
      }
      const g = target.closest && target.closest('[data-i],[data-z]');
      if (!g) {
        return;
      }
      if (g.dataset.z) {
        const [a, b] = g.dataset.z.split(',').map(Number);
        open(g.dataset.n, a, b, Number(g.dataset.l));
      }
      else {
        show(Number(g.dataset.i), { announce: true });
      }
    };
    band.addEventListener('pointerup', endPan);
    band.addEventListener('pointercancel', endPan);
    band.addEventListener('pointerleave', () => {
      if (hover !== -1 && !pan) {
        hover = -1;
        drawBand();
      }
    });
    // Ctrl or Cmd with the wheel (a trackpad pinch) zooms toward the
    // pointer; a sideways scroll pans; the plain wheel scrolls the page and
    // says how to zoom.
    let wheelTimer = 0;
    let hintTimer = 0;
    if (/Mac|iP/.test(window.navigator.platform)) {
      wheelHint.textContent = wheelHint.dataset.labelMac;
    }
    band.addEventListener('wheel', (ev) => {
      const W = band.clientWidth;
      const fa = f(win.a);
      const fb = f(win.b);
      const u = Math.min(1, Math.max(0, (ev.clientX - band.getBoundingClientRect().left - 10) / (W - 20)));
      if (ev.ctrlKey || ev.metaKey) {
        ev.preventDefault();
        window.cancelAnimationFrame(frame);
        const k = Math.exp(Math.max(-1, Math.min(1, ev.deltaY / (ev.deltaMode ? 3 : 100))) * 0.25);
        const fm = fa + u * (fb - fa);
        win = clamp(finv(fm - (fm - fa) * k), finv(fm + (fb - fm) * k));
        draw();
        window.clearTimeout(wheelTimer);
        wheelTimer = window.setTimeout(showYears, 250);
        return;
      }
      if (Math.abs(ev.deltaX) > Math.abs(ev.deltaY) || ev.shiftKey) {
        ev.preventDefault();
        window.cancelAnimationFrame(frame);
        const d = (ev.shiftKey ? ev.deltaY : ev.deltaX) / (W - 20) * (fb - fa);
        win = clamp(finv(fa + d), finv(fb + d));
        draw();
        window.clearTimeout(wheelTimer);
        wheelTimer = window.setTimeout(showYears, 250);
        return;
      }
      wheelHint.classList.add('is-shown');
      window.clearTimeout(hintTimer);
      hintTimer = window.setTimeout(() => wheelHint.classList.remove('is-shown'), 1100);
    }, { passive: false });
    // A swipe on the stage steps.
    let swipe = null;
    stage.addEventListener('pointerdown', (ev) => {
      swipe = ev.pointerType === 'touch' ? ev.clientX : null;
    });
    stage.addEventListener('pointerup', (ev) => {
      if (swipe !== null && Math.abs(ev.clientX - swipe) > 50) {
        step(ev.clientX < swipe ? 1 : -1);
      }
      swipe = null;
    });

    // The overview: drag the window to pan, its ends to zoom; click the
    // line to go there.
    q('[data-pf-tl-first]').textContent = firstYear;
    q('[data-pf-tl-last]').textContent = lastYear;
    let drag = null;
    const whole = () => ({ A: f(domain.a), T: f(domain.b) - f(domain.a) });
    const grip = (px) => {
      const r = windowEl.getBoundingClientRect();
      if (r.width >= 28 && Math.abs(px - r.left) <= 8) {
        return 'a';
      }
      if (r.width >= 28 && Math.abs(px - r.right) <= 8) {
        return 'b';
      }
      return px >= r.left - 4 && px <= r.right + 4 ? 'm' : '';
    };
    track.addEventListener('pointerdown', (ev) => {
      if (ev.button !== 0) {
        return;
      }
      const rect = track.getBoundingClientRect();
      const { A, T } = whole();
      let mode = grip(ev.clientX);
      let fa = f(win.a);
      let fb = f(win.b);
      if (!mode) {
        const c = A + (ev.clientX - rect.left) / rect.width * T;
        const h = (fb - fa) / 2;
        const t = clamp(finv(c - h), finv(c + h));
        go(t.a, t.b);
        fa = f(t.a);
        fb = f(t.b);
        mode = 'm';
      }
      drag = { mode, x: ev.clientX, fa, fb, moved: false };
      track.setPointerCapture(ev.pointerId);
      track.classList.add('is-dragging');
      ev.preventDefault();
    });
    track.addEventListener('pointermove', (ev) => {
      if (!drag) {
        const m = grip(ev.clientX);
        track.style.cursor = m === 'a' || m === 'b' ? 'ew-resize' : (m ? 'grab' : 'pointer');
        return;
      }
      if (!drag.moved && Math.abs(ev.clientX - drag.x) < 3) {
        return;
      }
      if (!drag.moved) {
        drag.moved = true;
        window.cancelAnimationFrame(frame);
      }
      const { A, T } = whole();
      const d = (ev.clientX - drag.x) / track.getBoundingClientRect().width * T;
      const least = f(domain.a + MIN_SPAN) - A;
      if (drag.mode === 'm') {
        win = clamp(finv(drag.fa + d), finv(drag.fb + d));
      }
      else if (drag.mode === 'a') {
        win = clamp(finv(Math.max(A, Math.min(drag.fa + d, drag.fb - least))), finv(drag.fb));
      }
      else {
        win = clamp(finv(drag.fa), finv(Math.min(A + T, Math.max(drag.fb + d, drag.fa + least))));
      }
      draw();
    });
    const endDrag = () => {
      if (!drag) {
        return;
      }
      drag = null;
      track.classList.remove('is-dragging');
      showYears();
    };
    track.addEventListener('pointerup', endDrag);
    track.addEventListener('pointercancel', endDrag);

    // The strip: where on the timeline the wall being read sits.
    const here = root.querySelector('[data-pf-tl-here]');
    const hereLabel = here.querySelector('[data-pf-tl-here-label]');
    const hereMarks = here.querySelector('svg');
    const hereBack = here.querySelector('[data-pf-tl-here-back]');
    // The gallery's section is its own layer (z-index), which the walls
    // after it would paint over: the strip moves up to the page's layer,
    // taking the map's colors along.
    const layer = root.closest('.pf-swup');
    if (layer) {
      const look = window.getComputedStyle(root);
      ['--pf-tl-accent', '--pf-tl-ink', '--pf-tl-ring', '--pf-tl-bg', '--pf-tl-rule', '--pf-tl-ease', '--pf-mono-label', '--pf-exhibit-mono', '--pf-exhibit-muted'].forEach((name) => {
        const value = look.getPropertyValue(name);
        if (value) {
          here.style.setProperty(name, value);
        }
      });
      layer.append(here);
    }
    const placed = events.filter((e) => !e.cx && !e.span);
    let current = -1;
    let hereShown = false;
    function drawStrip() {
      const W = hereMarks.clientWidth;
      if (!W || !hereShown) {
        return;
      }
      const H = 30;
      const s = 5;
      const gp = 1.2;
      const rows = 4;
      const base = 24;
      const A = f(domain.a);
      const T = f(domain.b) - A;
      const X = (v) => 6 + (f(v) - A) / T * (W - 12);
      const cols = [];
      placed.forEach((e) => {
        const px = X(e.m);
        const c = cols[cols.length - 1];
        if (c && c.list.length < rows && px - c.x0 < s + gp) {
          c.list.push(e);
        }
        else {
          cols.push({ x0: px, x: Math.max(px, c ? c.x + s + gp : -1e9), list: [e] });
        }
      });
      let out = '';
      cols.forEach((c) => c.list.forEach((e, j) => {
        out += `<rect class="pf-tl__here-dot${e.mark ? ' is-media' : ''}${e.i === current ? ' is-current' : ''}" x="${c.x + 0.6}" y="${base - s - j * (s + gp) + 0.6}" width="${s - 1.2}" height="${s - 1.2}"/><rect class="pf-tl__here-hit" data-e="${e.i}" x="${c.x - 1.5}" y="0" width="${s + 3}" height="${H}"><title>${esc(e.title + ', ' + e.label)}</title></rect>`;
      }));
      hereMarks.setAttribute('viewBox', `0 0 ${W} ${H}`);
      hereMarks.innerHTML = out;
    }
    let ticking = 0;
    // The foot of what stays on top of the page: the header and, once the
    // page has moved, the pinned breadcrumb bar.
    function edge() {
      return Math.max(0, ...[document.querySelector('.pf-header'), document.querySelector('.pf-landing__bar.is-pinned')]
        .map((el) => (el ? el.getBoundingClientRect().bottom : 0)));
    }
    const pages = Array.from(document.querySelectorAll('.pf-sections > .pf-section'));
    function follow() {
      ticking = 0;
      const line = window.innerHeight * 0.4;
      let now = -1;
      let nearest = -Infinity;
      // The lowest entry on the page (the events run by date, not by wall).
      let bottom = -Infinity;
      placed.forEach((e) => {
        const node = spotOf(e);
        if (!node) {
          return;
        }
        const box = node.getBoundingClientRect();
        const top = box.top;
        bottom = Math.max(bottom, box.bottom);
        if (top <= line && top > nearest) {
          nearest = top;
          now = e.i;
        }
      });
      // At the head of the next gallery, before its first entry: that
      // gallery's earliest entry, not the last one of the gallery above.
      const page = now === -1 ? null : pages.find((sec) => {
        const r = sec.getBoundingClientRect();
        return r.top <= line && r.bottom > line;
      });
      if (page && !page.contains(spotOf(events[now]))) {
        const first = placed.find((e) => page.contains(spotOf(e)));
        if (first) {
          now = first.i;
        }
      }
      // Past the map and among the walls, until the last wall is behind.
      const past = root.getBoundingClientRect().bottom < 0;
      const behind = bottom < -window.innerHeight * 0.5;
      const visible = past && now !== -1 && !behind;
      if (visible !== hereShown) {
        hereShown = visible;
        here.hidden = false;
        here.classList.toggle('is-shown', visible);
        hereBack.tabIndex = visible ? 0 : -1;
        if (visible) {
          drawStrip();
        }
      }
      // Under the header and the breadcrumb bar, which slide in and out
      // with the scroll's direction.
      if (visible) {
        const top = edge() + 'px';
        if (here.style.getPropertyValue('--pf-tl-here-top') !== top) {
          here.style.setProperty('--pf-tl-here-top', top);
        }
      }
      if (visible && now !== current) {
        current = now;
        const e = events[now];
        hereLabel.textContent = [strands[e.row] ? strands[e.row].title : '', e.period].filter(Boolean).join(' · ');
        drawStrip();
      }
    }
    window.addEventListener('scroll', () => {
      if (!ticking && root.classList.contains('is-browsing')) {
        ticking = window.requestAnimationFrame(follow);
      }
    }, { passive: true });
    // A jump by the exhibition's own route (exhibition.js onClick), which
    // glides past the galleries' scroll gates and opens a wall's entry; a
    // plain jump to the anchor where that script isn't running.
    function travel(id) {
      const link = document.createElement('a');
      link.href = '#' + id;
      link.hidden = true;
      root.append(link);
      link.click();
      link.remove();
    }
    hereMarks.addEventListener('click', (ev) => {
      const hit = ev.target.closest('[data-e]');
      const e = hit && events[Number(hit.dataset.e)];
      if (e && entryOf(e)) {
        travel(e.anchor);
      }
    });
    hereBack.addEventListener('click', () => {
      if (current !== -1) {
        show(current, { move: true });
      }
      // To the band itself, clear of the header and the pinned breadcrumb
      // bar, with the site's glide (palefire.js), which the galleries'
      // scroll gates let through.
      const to = Math.max(0, window.scrollY + browse.getBoundingClientRect().top - edge() - 16);
      const arrive = () => {
        browse.tabIndex = -1;
        browse.focus({ preventScroll: true });
      };
      if (Drupal.palefireGlide) {
        Drupal.palefireGlide(to, arrive, { interruptible: true });
      }
      else {
        window.scrollTo({ top: to, behavior: 'instant' });
        arrive();
      }
    });

    const resize = new ResizeObserver(() => {
      if (bandBox.clientWidth !== width) {
        width = bandBox.clientWidth;
        draw();
        drawStrip();
      }
    });

    // The map or the list, remembered.
    const switcher = root.querySelector('[data-pf-tl-switch]');
    const toList = q('[data-pf-tl-list-view]');
    const toMap = switcher.querySelector('[data-pf-tl-toggle]');
    function view(browsing) {
      root.classList.toggle('is-browsing', browsing);
      // The band takes the gallery's full width; its text keeps the measure.
      if (root.parentElement) {
        root.parentElement.classList.toggle('pf-tl-wide', browsing);
      }
      browse.hidden = !browsing;
      list.hidden = browsing;
      switcher.hidden = browsing;
      if (browsing) {
        width = 0;
        resize.observe(bandBox);
      }
      else {
        resize.disconnect();
        hereShown = false;
        here.classList.remove('is-shown');
      }
    }
    toMap.addEventListener('click', () => {
      remember('browse');
      view(true);
      more.focus();
    });
    toList.addEventListener('click', () => {
      remember('list');
      view(false);
      toMap.focus();
    });

    // Opens on all the years, on the event the address names, else the
    // first with a picture or clip in the first room.
    computeGaps();
    const named = events.find((e) => location.hash === '#' + e.anchor);
    const roomRows = events.filter((e) => !e.cx).map((e) => e.row);
    const firstRoom = roomRows.length ? Math.min(...roomRows) : 0;
    const inFirst = events.filter((e) => e.row === firstRoom);
    const start = named || inFirst.find((e) => e.mark) || inFirst[0] || events[0];
    showYears();
    view(remembered() !== 'list');
    show(start.i);
  }

  Drupal.behaviors.pfExhibitTimeline = {
    attach(context) {
      once('pf-tl-browse', '[data-pf-timeline]', context).forEach(init);
    },
  };

})(Drupal, once);

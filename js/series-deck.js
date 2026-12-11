/**
 * @file
 * The tape deck over Oral History's series (landing.html.twig,
 * .pf-series__deck; styled in _landing-features.scss).
 *
 * On wide screens (64rem and up, .has-deck) the series on the deck leads
 * the section: its label on the left, the deck on the right, the series
 * on a shelf under them (see Option A2 below). The deck's drawing (images/exhibit-deck.svg, the one
 * the exhibitions' object view plays clips on) is fetched once, as the
 * section comes near. Pointing at or focusing a series puts it on the
 * deck: the counter shows its interview count, the caption its name,
 * description and a link to them in search ("View 60 interviews"), and
 * the tape winds to it: the series is the tape loaded, so the supply reel
 * (left) holds as much as its card shows (its share of the largest series,
 * by area); the take-up reel (right) is the deck's own, a few turns
 * threaded, and stays. The tape eases to its new level over a second; the
 * reels never wind fast either way (it would break the page's calm). They
 * are turned here, not by CSS, so they spin up and down like a motor's:
 * at playing speed (PLAY down and the pinch roller in once the tape has
 * settled) for as long as the pointer is on the series or the focus in
 * them, slowing to a stop after. The meters light and their needles rise
 * to playing level and wander slowly about it, each channel its own way,
 * then sink back to rest.
 * At rest it shows the lead card (what a series is, every interview),
 * else the largest series.
 *
 * Option A2 (docs/decisions.md): on wide screens the series on the deck
 * leads, its label on the left and the deck on the right, and the series
 * run under them on one shelf (Grid, renamed Shelf here), with Previous /
 * Next and grab-and-fling. The card on the deck is lifted (.is-on).
 *
 * From 80rem (option 3, docs/decisions.md) the shelf gives way to an index
 * of every series to the right of the deck, as the exhibitions band's
 * beside its canvas; as there, a click on a row (not pointing at it) puts
 * its series on the deck. The caption's link is a line of text under the
 * description, "Browse this series" ("Browse them all" on the lead card),
 * held at the deck's foot under the series' facts: its interviews and the
 * years they remember and were recorded in (Remembered and recorded's own
 * data, palefire.theme);
 * the series' size shows on the deck itself, its reels' flanges clear
 * enough to see the tape pack grow and shrink (_landing-features.scss).
 *
 * An easter egg, for the pointer only (the deck stays hidden from assistive
 * tech and out of the tab order; nothing here is needed): its PLAY, PAUSE
 * and STOP keys work. PLAY keeps it playing after the pointer leaves, PAUSE
 * holds the reels and needles where they are (again to go on), STOP lets it
 * run down there and then; pointing at a series takes over again. And a
 * double-click on the deck draws it large, across both columns, the series
 * under it, so its detail shows; Restore (its corner), another
 * double-click or Escape puts it back, the page where it was. The change
 * morphs where the browser can (View Transitions). Reduced motion (or the Settings
 * drawer's "Reduce motion"): the caption and the tape change, the meters
 * light with their needles at playing level (CSS), nothing runs.
 *
 * Series / Timeline (modes() below): from 64rem a switch on the section's
 * rule, in place of Search them all, shows the Remembered and recorded
 * chart of Yours to Explore in place of the series: the same chart, from
 * the same data (includes/memory-chart.html.twig), its sweep played each
 * time it's shown (js/cabinet.js). The pick is remembered; narrower, the
 * series alone and the rule's link.
 *
 * Decorative throughout: the deck and its caption are aria-hidden, and each
 * card already says its name and count and is described by its
 * description. Without this script, or on narrow screens, the section is
 * the heading over the series, as before.
 */
(function (Drupal, once) {
  'use strict';

  const wide = window.matchMedia('(min-width: 64rem)');
  const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const still = () => motion.matches || document.documentElement.classList.contains('pf-a11y-motion');
  let markup = null;

  const fetchDeck = (url) => {
    markup = markup || fetch(url).then((response) => {
      if (!response.ok) {
        throw new Error(response.statusText);
      }
      return response.text();
    });
    return markup;
  };

  // A card's series: its name, count, description (the fuller one, and
  // the short line when there is one to fall back on) and link.
  const seriesOf = (link) => {
    const text = link.getAttribute('aria-describedby');
    const desc = text ? document.getElementById(text) : null;
    return {
      name: (link.querySelector('.pf-series-reel__name') || {}).textContent || '',
      count: (link.querySelector('.pf-series-reel__count') || {}).textContent || '',
      text: desc ? desc.textContent.trim() : '',
      short: desc ? desc.getAttribute('data-pf-short') || '' : '',
      url: link.href,
      remembered: link.dataset.pfRemembered || '',
      recorded: link.dataset.pfRecorded || '',
    };
  };

  // The tape, redrawn as build/exhibit-deck.js draws it (keep the two in
  // step): the same projection, reels and tape path, for a share of a full
  // supply reel. The drawing's parts carry data-tape.
  const RAD = Math.PI / 180;
  const COS = Math.cos(-35 * RAD);
  const SIN = Math.sin(-35 * RAD);
  const EYE = 2400;
  const pr = (x, y, z) => {
    const X = x - 410;
    const x1 = X * COS + z * SIN;
    const s = EYE / (EYE - (-X * SIN + z * COS));
    return [x1 * s, (y - 450) * s];
  };
  const fmt = (n) => String(Math.round(n * 10) / 10);
  const pointsOf = (pts, z) => pts.map((p) => pr(p[0], p[1], z).map(fmt).join(',')).join(' ');
  const circle = (cx, cy, r) => Array.from({ length: 40 }, (_, i) => [cx + r * Math.cos(i / 20 * Math.PI), cy + r * Math.sin(i / 20 * Math.PI)]);
  const REELS = [{ cx: 130, k: 5 / 7, hub: 44 }, { cx: 690, k: 1, hub: 50 }];
  const AREA = 104 * 104 - 44 * 44;

  const tangent = (A, B) => {
    const dx = B.c[0] - A.c[0];
    const dy = B.c[1] - A.c[1];
    const len = Math.hypot(dx, dy);
    const ux = dx / len;
    const uy = dy / len;
    for (const s1 of [1, -1]) {
      for (const s2 of [1, -1]) {
        for (const sg of [1, -1]) {
          const r1 = s1 * A.r;
          const r2 = s2 * B.r;
          const cs = (r1 - r2) / len;
          if (Math.abs(cs) <= 1) {
            const sn = sg * Math.sqrt(1 - cs * cs);
            const nx = ux * cs - uy * sn;
            const ny = uy * cs + ux * sn;
            const p1 = [A.c[0] + r1 * nx, A.c[1] + r1 * ny];
            const p2 = [B.c[0] + r2 * nx, B.c[1] + r2 * ny];
            const tx = p2[0] - p1[0];
            const ty = p2[1] - p1[1];
            const ok = (u, w) => tx * (w * -u[1]) + ty * (w * u[0]) > 0;
            if (ok([s1 * nx, s1 * ny], A.w) && ok([s2 * nx, s2 * ny], B.w)) {
              return [p1, p2];
            }
          }
        }
      }
    }
    return [A.c, B.c];
  };
  const segment = (a, b) => {
    const n = Math.max(1, Math.ceil(Math.hypot(b[0] - a[0], b[1] - a[1]) / 6));
    return Array.from({ length: n + 1 }, (_, i) => [a[0] + (b[0] - a[0]) * i / n, a[1] + (b[1] - a[1]) * i / n]);
  };
  const arc = (K, a, d) => {
    const a0 = Math.atan2(a[1] - K.c[1], a[0] - K.c[0]);
    let dl = Math.atan2(d[1] - K.c[1], d[0] - K.c[0]) - a0;
    while (K.w > 0 && dl < 0) {
      dl += 2 * Math.PI;
    }
    while (K.w < 0 && dl > 0) {
      dl -= 2 * Math.PI;
    }
    const n = Math.max(2, Math.ceil(Math.abs(dl) * K.r / 5));
    return Array.from({ length: n + 1 }, (_, i) => [K.c[0] + K.r * Math.cos(a0 + dl * i / n), K.c[1] + K.r * Math.sin(a0 + dl * i / n)]);
  };
  const tapePath = (rs, rt) => {
    const cs = [{ c: [130, 140], r: rs, w: -1 }, { c: [67, 522], r: 22, w: -1 }, { c: [164, 483], r: 43, w: 1 }, { c: [617, 473], r: 7.5, w: -1 }, { c: [752, 520], r: 22, w: -1 }, { c: [690, 140], r: rt, w: -1 }];
    const tg = [];
    for (let i = 0; i < 5; i++) {
      tg.push(tangent(cs[i], cs[i + 1]));
    }
    const pts = [];
    let gA = 0;
    let cD = 0;
    for (let i = 0; i < 5; i++) {
      pts.push(...segment(tg[i][0], tg[i][1]));
      if (i < 4) {
        if (i === 1) {
          gA = pts.length - 1;
        }
        pts.push(...arc(cs[i + 1], tg[i][1], tg[i + 1][0]));
        if (i === 2) {
          cD = pts.length - 1;
        }
      }
    }
    const dist = (p, c) => Math.hypot(p[0] - c[0], p[1] - c[1]);
    let j = 0;
    while (j < gA && dist(pts[j], [130, 140]) < 165 * 5 / 7) {
      j++;
    }
    let k = pts.length - 1;
    while (k > cD && dist(pts[k], [690, 140]) < 165) {
      k--;
    }
    return { aIn: pts.slice(0, j + 1), aOut: pts.slice(Math.max(0, j - 1), gA + 1), b: pts.slice(gA, cD + 1), cOut: pts.slice(cD, k + 2), cIn: pts.slice(k) };
  };

  // The take-up reel: a few turns of tape threaded on, whatever is loaded.
  const TAKE_UP = Math.sqrt(50 * 50 + AREA * 0.04);

  const wind = (svg, share) => {
    const parts = {};
    svg.querySelectorAll('[data-tape]').forEach((el) => {
      parts[el.dataset.tape] = el;
    });
    const radii = [Math.sqrt(44 * 44 + AREA * share), TAKE_UP];
    REELS.forEach((reel, i) => {
      if (parts['pack' + i]) {
        parts['pack' + i].setAttribute('points', pointsOf(circle(reel.cx, 140, radii[i]), 21));
      }
      if (parts['edge' + i]) {
        parts['edge' + i].setAttribute('points', pointsOf(circle(reel.cx, 140, Math.max(reel.hub, radii[i] - 16 * reel.k)), 21));
      }
    });
    const path = tapePath(radii[0], radii[1]);
    Object.keys(path).forEach((key) => {
      const pts = path[key];
      if (parts[key] && pts.length > 1) {
        parts[key].setAttribute('points', pointsOf(pts, 15) + ' ' + pointsOf(pts.slice().reverse(), 27));
      }
    });
  };

  const number = (count) => parseInt(count.replace(/\D/g, ''), 10) || 0;
  const digits = (count) => String(number(count)).padStart(4, '0').slice(-4);

  function start(section) {
    const deck = section.querySelector('[data-pf-series-deck]');
    const links = Array.from(section.querySelectorAll('.pf-series__link'));
    if (!deck || !links.length || !window.fetch || !window.DOMParser) {
      return;
    }
    const machine = deck.querySelector('.pf-series__machine');
    const now = deck.querySelector('.pf-series__now');
    const name = now.querySelector('.pf-series__now-name');
    const text = now.querySelector('.pf-series__now-text');
    const open = now.querySelector('.pf-series__now-open');
    const view = now.querySelector('.pf-series__now-view');
    // The button's name for screen readers: which series it opens.
    let named = null;
    if (view) {
      named = document.createElement('span');
      named.className = 'visually-hidden';
      view.after(named);
    }
    // The facts over the link: its interviews and the years they remember
    // and were recorded in (a dash where the chart doesn't date it).
    const facts = Array.from(now.querySelectorAll('[data-pf-fact]'));
    let svg = null;
    let current = null;
    let swap = 0;
    // The lead card (every series, landing.html.twig) holds the deck at
    // rest, its reel full; the largest series fills the reel for the rest.
    const lead = section.querySelector('.pf-series__link--lead');
    const most = Math.max(1, ...links.filter((link) => link !== lead).map((link) => number(seriesOf(link).count)));
    // How full the supply reel is: the largest series fills it, the
    // smallest still shows a few turns.
    const shareOf = (series) => 0.06 + 0.94 * Math.min(1, number(series.count) / most);
    // As drawn (build/exhibit-deck.js: 65% left on the supply reel).
    let share = 0.65;

    // The motor. Playing speed is the exhibitions' deck (_exhibition.scss
    // .spin: a turn in 5s, the take-up in 7s), counterclockwise, the only
    // speed there is. Speeds ease toward it (EASE seconds), so a start or
    // stop is a spin-up or a run-down, never a jump.
    const PLAY = [-360 / 5, -360 / 7];
    const EASE = 0.3;
    let reels = [[], []];
    // The VU needles, left and right: at rest and at playing level as the
    // exhibitions' deck has them (_exhibition.scss .needle, and is-held in
    // _landing-features.scss), the level wandering a few degrees (two slow
    // waves, a second and a half and three seconds, out of step between the
    // channels); NEEDLE_EASE seconds to follow, so none of it is a flicker.
    const NEEDLE_REST = -38;
    const NEEDLE_PLAY = -12;
    const NEEDLE_EASE = 0.4;
    let needles = [];
    const needle = [NEEDLE_REST, NEEDLE_REST];
    const angle = [0, 0];
    const speed = [0, 0];
    let winding = null;
    let held = false;
    // The keys: PLAY latches it on, PAUSE holds it still.
    let latched = false;
    let paused = false;
    let pointerIn = false;
    let motor = 0;
    let last = 0;

    const playing = () => {
      deck.classList.toggle('is-held', held);
      deck.classList.toggle('is-playing', held && !winding);
      deck.classList.toggle('is-paused', held && paused);
    };

    const turn = (time) => {
      const dt = last ? Math.min(0.05, (time - last) / 1000) : 0;
      last = time;
      let gear = held && !paused ? 1 : 0;
      if (winding) {
        const p = Math.min(1, (time - winding.begin) / winding.length);
        share = winding.from + (winding.to - winding.from) * (p < 0.5 ? 2 * p * p : 1 - Math.pow(-2 * p + 2, 2) / 2);
        wind(svg, share);
        if (p >= 1) {
          winding = null;
          playing();
        }
      }
      const k = 1 - Math.exp(-dt / EASE);
      // Runs on while the tape settles, whether or not the reels turn.
      let moving = gear !== 0 || winding !== null;
      [0, 1].forEach((i) => {
        speed[i] += (PLAY[i] * gear - speed[i]) * k;
        angle[i] = (angle[i] + speed[i] * dt) % 360;
        reels[i].forEach((el) => {
          el.style.rotate = angle[i].toFixed(2) + 'deg';
        });
        moving = moving || Math.abs(speed[i]) > 0.5;
      });
      const kn = 1 - Math.exp(-dt / NEEDLE_EASE);
      const s = time / 1000;
      needles.forEach((el, i) => {
        if (paused) {
          return;
        }
        const to = held ? NEEDLE_PLAY + 3.5 * Math.sin(s * 2.1 + i * 2.4) + 2 * Math.sin(s * 4.2 + i * 1.1) : NEEDLE_REST;
        needle[i] += (to - needle[i]) * kn;
        el.style.rotate = needle[i].toFixed(2) + 'deg';
        moving = moving || Math.abs(to - needle[i]) > 0.2;
      });
      if (moving) {
        motor = window.requestAnimationFrame(turn);
      }
      else {
        motor = 0;
        last = 0;
        speed[0] = 0;
        speed[1] = 0;
      }
    };

    const run = () => {
      // Reduced motion: the needles back to CSS (playing level while held).
      if (still()) {
        needles.forEach((el) => {
          el.style.rotate = '';
        });
      }
      if (svg && !motor && !still()) {
        last = 0;
        motor = window.requestAnimationFrame(turn);
      }
    };

    const hold = (on) => {
      if (!on) {
        latched = false;
        paused = false;
      }
      if (held !== on) {
        held = on;
      }
      playing();
      run();
    };

    const tape = (quiet) => {
      if (!svg || !current) {
        return;
      }
      const to = shareOf(current);
      if (quiet || still()) {
        winding = null;
        share = to;
        wind(svg, share);
        return;
      }
      // Emptier or fuller, the tape settles in over a second.
      winding = { from: share, to: to, begin: window.performance.now(), length: 1000 };
      playing();
      run();
    };

    const counter = () => {
      if (svg && current) {
        const shown = svg.querySelector('.count');
        if (shown) {
          shown.textContent = digits(current.count);
        }
      }
    };

    // The fuller description when it fits the caption's six lines, else
    // the short line. Checked again whenever the caption changes size (the
    // deck shown, the column resized, the fonts in): hidden, it measures 0.
    // `later`: measured with every other component (Drupal.palefireMeasure,
    // palefire.js), before the frame is drawn; the deck's first fill.
    const overflows = () => !!current && !!current.short && !!text.clientHeight && text.scrollHeight > text.clientHeight + 1;
    const fit = (later) => {
      if (!current) {
        return;
      }
      Drupal.palefireSetText(text, current.text);
      if (later === true) {
        const series = current;
        Drupal.palefireMeasureShown(text, overflows, (over) => {
          if (over && current === series) {
            Drupal.palefireSetText(text, series.short);
          }
        });
        return;
      }
      if (overflows()) {
        Drupal.palefireSetText(text, current.short);
      }
    };
    if ('ResizeObserver' in window) {
      new ResizeObserver(() => fit()).observe(now);
    }

    const put = (link, quiet) => {
      const series = seriesOf(link);
      if (current && current.url === series.url) {
        return;
      }
      current = series;
      // The card on the deck, lifted on the shelf (_landing-features.scss),
      // and its row in the index marked, brought into the index's view
      // unless the pointer is on the index.
      links.forEach((other) => other.classList.toggle('is-on', other === link));
      rows.forEach((row, i) => {
        const on = listed[i] === link;
        row.classList.toggle('is-active', on);
        if (on) {
          row.setAttribute('aria-current', 'true');
        }
        else {
          row.removeAttribute('aria-current');
        }
        if (on && !onIndex && index.clientHeight && (row.offsetTop < index.scrollTop || row.offsetTop + row.offsetHeight > index.scrollTop + index.clientHeight)) {
          index.scrollTo({ top: row.offsetTop - index.clientHeight / 3, behavior: quiet || still() ? 'auto' : 'smooth' });
        }
      });
      const fill = () => {
        name.textContent = series.name;
        fit(quiet);
        // It opens the series' interviews in search (every interview, for
        // the lead card).
        if (view) {
          view.textContent = link === lead ? Drupal.t('Browse them all') : Drupal.t('Browse this series');
        }
        if (named) {
          named.textContent = link === lead ? Drupal.t(': every oral history') : ': ' + series.name;
        }
        open.href = series.url;
        facts.forEach((fact) => {
          const key = fact.dataset.pfFact;
          fact.textContent = key === 'count' ? number(series.count).toLocaleString() : series[key] || '\u2014';
        });
        now.classList.remove('is-swapping');
      };
      counter();
      tape(quiet);
      window.clearTimeout(swap);
      if (quiet || still()) {
        fill();
        // Reduced motion still holds it (the meters lit), though nothing
        // turns.
        if (!quiet) {
          hold(true);
        }
        return;
      }
      now.classList.add('is-swapping');
      swap = window.setTimeout(fill, 160);
      hold(true);
    };

    const load = () => {
      fetchDeck(deck.dataset.pfSeriesDeck).then((source) => {
        const drawing = new DOMParser().parseFromString(source, 'image/svg+xml').documentElement;
        if (drawing.localName !== 'svg' || svg) {
          return;
        }
        svg = document.importNode(drawing, true);
        const kind = svg.querySelector('.kind');
        const year = svg.querySelector('.year');
        if (kind) {
          kind.textContent = Drupal.t('Interviews').toLocaleUpperCase();
        }
        if (year) {
          year.textContent = '';
        }
        // Fit the column's height, held to its bottom (centered) by the caption.
        svg.setAttribute('preserveAspectRatio', 'xMidYMax meet');
        machine.append(svg);
        reels = [Array.from(svg.querySelectorAll('.spin--0')), Array.from(svg.querySelectorAll('.spin--1'))];
        needles = Array.from(svg.querySelectorAll('.needle'));
        counter();
        tape(true);
      }).catch(() => {
        // No drawing: the caption still follows the series.
      });
    };

    // The index beside the deck (from 80rem, as the exhibitions band's
    // beside its canvas): every series numbered, by name, with its count,
    // from the first series (the lead card stays the deck's rest, not a
    // row), named for screen readers by how many. As the exhibitions
    // band's index, a row is a button: a click (or Enter) puts its series
    // on the deck, marked as current, and the caption's button under the
    // facts opens its interviews. There the shelf is hidden, so the caption
    // is read and its button is in the tab order (wideIndex below).
    const browse = document.createElement('div');
    browse.className = 'pf-series__browse';
    const index = document.createElement('ol');
    index.className = 'pf-series__index';
    const listed = links.filter((link) => link !== lead);
    index.setAttribute('aria-label', Drupal.t('All @count series', { '@count': listed.length }));
    browse.append(index);
    let onIndex = false;
    const rows = listed.map((link, i) => {
      const series = seriesOf(link);
      const item = document.createElement('li');
      const row = document.createElement('button');
      row.type = 'button';
      row.className = 'pf-series__entry';
      const called = link.querySelector(':scope > .visually-hidden');
      if (called) {
        row.setAttribute('aria-label', called.textContent.trim());
      }
      if (link.hasAttribute('aria-describedby')) {
        row.setAttribute('aria-describedby', link.getAttribute('aria-describedby'));
      }
      row.innerHTML = '<span class="pf-series__entry-n"></span><span class="pf-series__entry-name"></span><span class="pf-series__entry-count"></span>';
      row.children[0].textContent = String(i + 1).padStart(2, '0');
      row.children[1].textContent = series.name;
      row.children[2].textContent = number(series.count).toLocaleString();
      item.append(row);
      index.append(item);
      return row;
    });
    deck.append(browse);
    const pick = (event) => {
      const row = event.target.closest('.pf-series__entry');
      if (row) {
        put(listed[rows.indexOf(row)], false);
        if (!held || paused) {
          paused = false;
          hold(true);
        }
      }
    };
    index.addEventListener('click', pick);
    // Where the index shows (80rem, _landing-features.scss), the caption
    // is the series' page in brief, as an exhibition's summary: read, and
    // its button reached by Tab, named for its series. Narrower, the shelf's
    // cards are the links and the caption stays a picture.
    const wideIndex = window.matchMedia('(min-width: 80rem)');
    const caption = () => {
      if (wideIndex.matches) {
        now.removeAttribute('aria-hidden');
        open.removeAttribute('tabindex');
      }
      else {
        now.setAttribute('aria-hidden', 'true');
        open.tabIndex = -1;
      }
    };
    wideIndex.addEventListener('change', caption);
    caption();
    index.addEventListener('pointerenter', () => {
      onIndex = true;
    });
    index.addEventListener('pointerleave', () => {
      onIndex = false;
    });

    const largest = links.reduce((best, link) => (number(seriesOf(link).count) > number(seriesOf(best).count) ? link : best), links[0]);
    put(lead || largest, true);

    // The shelf (Grid, renamed Shelf beside the deck): the series in one
    // row under it, Previous / Next at its start as the non-drag way along
    // (WCAG 2.5.7), a mouse grabbing and flinging it (js/drag-glide.js).
    // At either end its button dims but stays, so the pair doesn't jump.
    const list = section.querySelector('.pf-series__list');
    const gridWord = section.querySelector('.pf-tiles__view[data-pf-view="grid"] span');
    const gridText = gridWord ? gridWord.textContent : '';
    let nav = null;
    const shelf = () => {
      if (nav || !list) {
        return;
      }
      if (!list.id) {
        list.id = 'pf-series-shelf-' + Math.random().toString(36).slice(2, 8);
      }
      nav = document.createElement('div');
      nav.className = 'pf-series__shelf-nav';
      const arrow = (way, label, path) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'pf-tiles__shelf-button';
        button.dataset.pfShelf = way;
        button.setAttribute('aria-controls', list.id);
        button.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' + path + '"/></svg><span class="visually-hidden"></span>';
        button.querySelector('span').textContent = label;
        button.addEventListener('click', () => {
          list.scrollBy({ left: (way === 'next' ? 1 : -1) * list.clientWidth * 0.8, behavior: still() ? 'auto' : 'smooth' });
        });
        nav.append(button);
        return button;
      };
      const back = arrow('prev', Drupal.t('Previous series'), 'M19 12H5m6-6-6 6 6 6');
      const on = arrow('next', Drupal.t('Next series'), 'M5 12h14m-6-6 6 6-6 6');
      list.before(nav);
      const ends = () => {
        back.disabled = list.scrollLeft <= 1;
        on.disabled = list.scrollLeft + list.clientWidth >= list.scrollWidth - 1;
      };
      list.addEventListener('scroll', ends, { passive: true });
      if ('ResizeObserver' in window) {
        new ResizeObserver(ends).observe(list);
      }
      ends();
      if (Drupal.palefireDragGlide) {
        Drupal.palefireDragGlide(list, { item: '.pf-series__item' });
      }
    };

    // The deck drawn large (.is-big) and back.
    const restore = document.createElement('button');
    restore.type = 'button';
    restore.className = 'pf-series__restore';
    restore.tabIndex = -1;
    restore.setAttribute('aria-hidden', 'true');
    restore.hidden = true;
    restore.innerHTML = '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 2v4H2M10 2v4h4M6 14v-4H2M10 14v-4h4"/></svg><span></span>';
    restore.querySelector('span').textContent = Drupal.t('Restore');
    deck.append(restore);
    let back = 0;
    const big = (on) => {
      if (on === section.classList.contains('is-big') || (on && !section.classList.contains('has-deck'))) {
        return;
      }
      const change = () => {
        if (on) {
          back = window.scrollY;
        }
        section.classList.toggle('is-big', on);
        restore.hidden = !on;
        if (on) {
          deck.scrollIntoView({ block: 'start', behavior: 'instant' });
        }
        else {
          window.scrollTo({ top: back, behavior: 'instant' });
        }
      };
      if (!document.startViewTransition || still()) {
        change();
        return;
      }
      deck.style.viewTransitionName = 'pf-series-deck';
      document.startViewTransition(change).finished.finally(() => {
        deck.style.viewTransitionName = '';
      });
    };

    let loaded = false;
    const layout = () => {
      const on = wide.matches;
      if (!on) {
        section.classList.remove('is-big');
        restore.hidden = true;
      }
      section.classList.toggle('has-deck', on);
      deck.hidden = !on;
      if (gridWord) {
        gridWord.textContent = on ? Drupal.t('Shelf') : gridText;
      }
      if (on) {
        shelf();
      }
      if (on && !loaded) {
        loaded = true;
        if ('IntersectionObserver' in window) {
          const near = new IntersectionObserver((entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
              near.disconnect();
              load();
            }
          }, { rootMargin: '600px 0px' });
          near.observe(section);
        }
        else {
          load();
        }
      }
    };
    layout();
    wide.addEventListener('change', layout);

    const hand = (event) => {
      const link = event.target.closest('.pf-series__link');
      if (link && section.classList.contains('has-deck')) {
        put(link, false);
        // A series pointed at plays, after STOP or PAUSE too.
        if (!held || paused) {
          paused = false;
          hold(true);
        }
      }
    };
    section.addEventListener('mouseover', hand);
    // The keys (pointer only): each goes in as it is pressed.
    machine.addEventListener('click', (event) => {
      const key = event.target.closest('.key');
      if (!key || !current) {
        return;
      }
      key.classList.add('is-down');
      window.setTimeout(() => key.classList.remove('is-down'), 160);
      if (key.classList.contains('key--play')) {
        paused = false;
        hold(true);
        latched = true;
      }
      else if (key.classList.contains('key--pause')) {
        if (held) {
          paused = !paused;
          latched = true;
          playing();
          run();
        }
      }
      else {
        hold(false);
      }
    });
    machine.addEventListener('dblclick', (event) => {
      if (!event.target.closest('.key')) {
        big(!section.classList.contains('is-big'));
      }
    });
    restore.addEventListener('click', () => big(false));
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') {
        big(false);
      }
    });
    section.addEventListener('focusin', hand);
    // Plays while the pointer is on the series or the focus in them.
    section.addEventListener('pointerenter', () => {
      pointerIn = true;
    });
    section.addEventListener('pointerleave', () => {
      pointerIn = false;
      if (!latched && !section.contains(document.activeElement)) {
        hold(false);
      }
    });
    section.addEventListener('focusout', (event) => {
      if (!latched && !section.contains(event.relatedTarget) && !pointerIn) {
        hold(false);
      }
    });
  }

  // Series / Timeline: the switch on the rule (.pf-series__modes), the
  // series (.pf-series__split) or the chart (.pf-series__timeline).
  const MODE_KEY = 'pf-series-mode';

  const modes = (section) => {
    const group = section.querySelector('.pf-series__modes');
    const split = section.querySelector('.pf-series__split');
    const timeline = section.querySelector('.pf-series__timeline');
    const rule = group && group.closest('.pf-index-rule');
    if (!rule || !split || !timeline) {
      return;
    }
    const memory = timeline.querySelector('.pf-cabinet__memory');
    let mode = 'series';
    try {
      mode = window.localStorage.getItem(MODE_KEY) === 'timeline' ? 'timeline' : 'series';
    }
    catch (e) {
      // Blocked storage: the series, as at first.
    }
    const set = (told) => {
      const on = mode === 'timeline' && wide.matches;
      split.hidden = on;
      timeline.hidden = !on;
      group.querySelectorAll('[data-pf-series-mode]').forEach((button) => {
        button.setAttribute('aria-pressed', String(button.dataset.pfSeriesMode === mode));
      });
      if (on && told && memory) {
        memory.dispatchEvent(new CustomEvent('pf-cabinet-show'));
      }
    };
    group.addEventListener('click', (event) => {
      const button = event.target.closest('[data-pf-series-mode]');
      if (!button || button.dataset.pfSeriesMode === mode) {
        return;
      }
      mode = button.dataset.pfSeriesMode;
      try {
        window.localStorage.setItem(MODE_KEY, mode);
      }
      catch (e) {
        // Private windows: the switch still works here.
      }
      section.classList.add('is-switched');
      set(true);
    });
    wide.addEventListener('change', () => set(false));
    group.hidden = false;
    section.classList.add('has-modes');
    set(false);
  };

  Drupal.behaviors.palefireSeriesDeck = {
    attach(context) {
      once('pf-series-deck', '.pf-series', context).forEach((section) => {
        modes(section);
        start(section);
      });
    },
  };
})(Drupal, once);

/**
 * @file
 * Hill Memorial building map: draw-on outline, hover sync, tooltips and the
 * landing background dim.
 *
 * Markup: paragraph--building-map.html.twig (map, legend, space list,
 * hidden tooltip sources) inside includes/landing.html.twig.
 * Hovering or focusing a room, its name on the map, or its entry in the list
 * lights the room, turns its name gold and shows a tooltip built from that
 * room's .pf-map__tip-src. Rooms with a link follow it on click; rooms
 * without one are buttons that pin their tooltip. A page about one room
 * (data-map-here) gets a "here" arrow above that room's name.
 */
(function (Drupal, once) {
  'use strict';

  const SETTINGS = {
    duration: 1800,      // trace window, ms (codepen: 5000; was 3200)
    stagger: 500,        // spread of path start times, ms (was 900)
    // Room reveal after the trace: keep these three in step with
    // --pf-map-reveal-step / -fade / -label-lag in _building-map.scss.
    revealStep: 45,      // ms between one room and the next (was 70)
    revealFade: 450,     // ms each room takes to fade in (was 550)
    revealLabelLag: 150, // ms a room's name follows its room (was 220)
    strokeWidthPt: 0.5,  // outline weight as displayed
    easing: 'cubic-bezier(0.45, 0, 0.2, 1)',
    hideDelay: 140,      // ms; lets the pointer cross onto the tooltip (WCAG 1.4.13)
    tipGap: 14,          // px between the room name and the tooltip
    hatchPeriod: 20,     // map units: the hatch <pattern> height in the drawing
    appointmentHatch: 'broken', // 'broken' (staggered dashes) or 'lines' (the drawing's own hatch)
    hereGap: 68,         // map units between the "here" arrow and the room name (clears the name's cut-out)
  };
  const SVG_NS = 'http://www.w3.org/2000/svg';
  const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
  // OS setting, or the Settings drawer's "Reduce motion" (html.pf-a11y-motion).
  const reduceMotion = () => motion.matches || document.documentElement.classList.contains('pf-a11y-motion');
  // Phones: the drawing fits the width and the legend leads
  // (_building-map.scss, same breakpoint).
  const phone = window.matchMedia('(max-width: 575.98px)');

  // Appointment rooms: the walk-in hatch cut into 20-unit dashes, staggered
  // row to row, so access reads from the texture and not only from a dimmer
  // grey. Built from the drawing's own mask (same period, same black cuts
  // between rooms), so no drawing needs editing. Adds .has-broken-hatch to
  // the map, which switches the appointment opacity and legend swatch.
  function brokenHatch(root, svg) {
    const mask = svg.querySelector('mask[id$="-hatch"]');
    const fill = mask && mask.querySelector('rect[fill^="url("]');
    const rooms = svg.querySelectorAll('.pf-map__region.is-appointment .pf-map__hatch');
    if (!fill || !rooms.length) return;
    const id = mask.id + '-broken';
    const pattern = document.createElementNS(SVG_NS, 'pattern');
    pattern.setAttribute('id', id + '-lines');
    pattern.setAttribute('patternUnits', 'userSpaceOnUse');
    pattern.setAttribute('width', '40');
    pattern.setAttribute('height', '40');
    [[0, 7.5], [20, 27.5]].forEach(([x, y]) => {
      const dash = document.createElementNS(SVG_NS, 'rect');
      dash.setAttribute('x', x);
      dash.setAttribute('y', y);
      dash.setAttribute('width', '20');
      dash.setAttribute('height', '5');
      dash.setAttribute('fill', '#fff');
      pattern.appendChild(dash);
    });
    const broken = mask.cloneNode(true);
    broken.setAttribute('id', id);
    broken.querySelector('rect[fill^="url("]').setAttribute('fill', 'url(#' + id + '-lines)');
    mask.parentNode.append(pattern, broken);
    rooms.forEach((room) => room.setAttribute('mask', 'url(#' + id + ')'));
    root.classList.add('has-broken-hatch');
  }

  // The landing's room photos: while a room with a photo is lit (hover,
  // focus, a tap, its list entry), its photo fills the map's background
  // (#map), darkened as the room's own page darkens it, and the floors are
  // frosted over it (_building-map.scss). Each photo is fetched the first
  // time its room is lit and shown once decoded; the swap waits the
  // tooltip's hover wait, so sweeping across rooms doesn't flash photos,
  // and the photo lingers a moment after the last room goes out. Two
  // slots crossfade: the new photo fades in over the old, which goes once
  // it is covered. Nothing happens where CSS hides the layer (light
  // swatches, more contrast, forced colors).
  //
  // The building's own photo (data-map-rest-photo) shows while no room is
  // lit: fetched once the page has loaded and the map is within a screen of
  // the window, so it never competes with the page's first paint. Veiled
  // and frosted as a room's photo is.
  //
  // The whole layer rests receded, as far back as it sits behind the
  // directory (.has-map-dim, _building-map.scss), and comes up to full
  // strength only while a room is lit (.is-map-lit), with or without a photo
  // of its own. Both follow the photo's own waits, so they move together.
  function photoBackdrop(root, wrap, svg, delay) {
    const REST = ' rest'; // a space: no room key has one
    const urls = {};
    root.querySelectorAll('.pf-map__tip-src[data-map-photo]').forEach((src) => {
      urls[src.dataset.mapTip] = src.dataset.mapPhoto;
    });
    if (root.dataset.mapRestPhoto) urls[REST] = root.dataset.mapRestPhoto;
    if (!Object.keys(urls).length) return null;
    let restOn = false; // the map is near the window, after the page's load
    const LINGER = 400; // ms the photo stays after the last room goes out

    const layer = document.createElement('div');
    layer.className = 'pf-map-photo';
    layer.setAttribute('aria-hidden', 'true');
    const view = document.createElement('div');
    view.className = 'pf-map-photo__view';
    const slots = [0, 1].map(() => {
      const slot = document.createElement('div');
      slot.className = 'pf-map-photo__img';
      view.append(slot);
      return slot;
    });
    layer.append(view);
    wrap.prepend(layer);
    wrap.classList.add('has-map-photos', 'has-map-dim');

    // The frosted floors (as on a room's page, js/location-plate.js): a
    // layer under the drawing masked to Floor 1's outline and the rooms'
    // hit areas, in the drawing's own viewBox, so CSS blurs the photo
    // behind exactly those.
    const shapes = svg.querySelectorAll('.pf-map__floors path, .pf-map__hit');
    let frost = null;
    if (shapes.length) {
      const paths = Array.from(shapes, (path) => '<path d="' + path.getAttribute('d') + '"/>').join('');
      const mask = '<svg xmlns="' + SVG_NS + '" viewBox="' + svg.getAttribute('viewBox') + '" preserveAspectRatio="none">' + paths + '</svg>';
      frost = document.createElement('div');
      frost.className = 'pf-map__frost';
      frost.setAttribute('aria-hidden', 'true');
      frost.style.setProperty('--pf-map-frost', 'url("data:image/svg+xml,' + encodeURIComponent(mask) + '")');
      svg.before(frost);
    }

    const ready = {};
    const load = (url) => {
      if (!ready[url]) {
        const img = new Image();
        img.src = url;
        ready[url] = img.decode().then(() => true, () => false);
      }
      return ready[url];
    };
    let wanted = null;
    let wantLit = false;
    let shown = null;
    let front = 0;
    let timer = 0;

    const apply = (key) => {
      if (key === shown) return;
      if (!key) {
        slots.forEach((slot) => slot.classList.remove('is-on', 'is-prev'));
        wrap.classList.remove('is-map-photo');
        shown = null;
        return;
      }
      const url = urls[key];
      load(url).then((ok) => {
        if (!ok || wanted !== key || shown === key) return;
        const old = slots[front];
        front = 1 - front;
        const slot = slots[front];
        slot.style.setProperty('--pf-map-photo', 'url("' + url + '")');
        slot.classList.remove('is-prev');
        slot.classList.add('is-on');
        if (old.classList.contains('is-on')) {
          old.classList.remove('is-on');
          old.classList.add('is-prev');
        }
        wrap.classList.add('is-map-photo');
        shown = key;
      });
    };

    const want = (key) => {
      let next = key && key !== REST && urls[key] ? key : (restOn ? REST : null);
      if (next && getComputedStyle(layer).display === 'none') next = null;
      const lit = !!next && !!key && key !== REST;
      if (next === wanted && lit === wantLit) return;
      wanted = next;
      wantLit = lit;
      clearTimeout(timer);
      timer = setTimeout(() => {
        wrap.classList.toggle('is-map-lit', lit);
        apply(next);
      }, lit ? delay() : LINGER);
    };

    let watch = null;
    const onLoad = () => {
      const start = () => {
        restOn = true;
        if (!wanted) want(null);
      };
      if (!('IntersectionObserver' in window)) {
        start();
        return;
      }
      watch = new IntersectionObserver((entries) => {
        if (!entries.some((e) => e.isIntersecting)) return;
        watch.disconnect();
        watch = null;
        start();
      }, { rootMargin: '100% 0px' });
      watch.observe(wrap);
    };
    if (urls[REST]) {
      if (document.readyState === 'complete') onLoad();
      else window.addEventListener('load', onLoad, { once: true });
    }

    return {
      want,
      disconnect() {
        clearTimeout(timer);
        window.removeEventListener('load', onLoad);
        if (watch) watch.disconnect();
        wanted = null;
        layer.remove();
        if (frost) frost.remove();
        wrap.classList.remove('has-map-photos', 'has-map-dim', 'is-map-photo', 'is-map-lit');
      },
    };
  }

  function initMap(root) {
    const svg = root.querySelector('[data-map-svg]');
    if (svg && SETTINGS.appointmentHatch === 'broken') brokenHatch(root, svg);
    if (!svg) return;
    const stage = root.querySelector('.pf-map__stage') || root;
    // The landing's map wrapper (#map). On the hero the map inside it can
    // be mid-way through its reveal, held in place (_landing-hero.scss): drawn
    // higher than its place in the page. The wrapper never moves, so
    // anything that asks "is the map on screen?" watches the wrapper, and
    // shift() is how far the map is drawn from its place (0 when still).
    const wrap = root.parentElement && root.parentElement.matches('.pf-landing__visit') ? root.parentElement : null;
    const shift = () => (wrap ? root.getBoundingClientRect().top - wrap.getBoundingClientRect().top : 0);
    const lines = Array.from(svg.querySelectorAll('.pf-map__lines:not(.pf-map__lines--hidden) path'));
    const regions = Array.from(root.querySelectorAll('.pf-map__region[data-map-region]'));
    const items = Array.from(root.querySelectorAll('.pf-map__item[data-map-region]'));
    const labels = Array.from(root.querySelectorAll('[data-map-label]'));
    const live = new Set(regions.map((r) => r.dataset.mapRegion));
    const regionFor = (key) => regions.find((r) => r.dataset.mapRegion === key);
    labels.forEach((label) => label.classList.toggle('is-live', live.has(label.dataset.mapLabel)));

    // Keep the outline at 0.5pt at any size without non-scaling-stroke, so
    // dash lengths and getTotalLength() share the same (user) units.
    // Only values that changed are written: each is inherited by every
    // line, room and label in the drawing (about 770 elements), so a rewrite,
    // even of the same value, restyled them all. draw() calls this again as
    // the map scrolls into view, which made a 300ms stall (2026-11-12 trace,
    // CPU slowed 4x).
    const mapVars = {};
    const setMapVar = (name, value) => {
      if (mapVars[name] !== value) {
        mapVars[name] = value;
        root.style.setProperty(name, value);
      }
    };
    const fitStroke = () => {
      const m = svg.getScreenCTM();
      const scale = m ? Math.hypot(m.a, m.b) : 0;
      if (scale > 0) {
        setMapVar('--pf-map-line', String((SETTINGS.strokeWidthPt * 96 / 72) / scale));
        // Map units per screen px: keeps the room numbers one size.
        setMapVar('--pf-map-px', String(1 / scale));
        // Legend swatches draw the map's hatch at the map's current size,
        // snapped to whole device pixels: with a fractional period every line
        // lands on a different sub-pixel offset and is antialiased
        // differently (the first one looked thinner). Snapped, all four lines
        // render identically.
        const dpr = window.devicePixelRatio || 1;
        const period = Math.max(4, Math.round(SETTINGS.hatchPeriod * scale * dpr));
        const line = Math.max(1, Math.round(period * 0.25));
        const offset = Math.round((period - line) / 2);
        setMapVar('--pf-map-hatch-period', (period / dpr) + 'px');
        setMapVar('--pf-map-hatch-line', (line / dpr) + 'px');
        setMapVar('--pf-map-hatch-offset', (offset / dpr) + 'px');
      }
    };
    if ('ResizeObserver' in window) new ResizeObserver(fitStroke).observe(svg);
    else window.addEventListener('resize', fitStroke, { passive: true });
    fitStroke();

    // Room numbers (phones only, _building-map.scss): the names are too
    // small to show there, so each room in the list gets a number, in list
    // order, and the same number sits on its room in the drawing, centred
    // on where the name would be. Both are aria-hidden: the entries and
    // rooms keep their names. The markers are drawn in screen px whatever
    // the drawing's size (--pf-map-px).
    const nums = [];
    const numLayer = document.createElementNS(SVG_NS, 'g');
    numLayer.setAttribute('class', 'pf-map__nums');
    numLayer.setAttribute('aria-hidden', 'true');
    // Landmarks (the Lobby: no room, no tooltip) are numbered with the
    // rooms, in list order, so phones can find them too.
    Array.from(root.querySelectorAll('.pf-map__item[data-map-region], .pf-map__landmark[data-map-landmark]')).filter((item) => item.dataset.mapLandmark || live.has(item.dataset.mapRegion)).forEach((item, i) => {
      const key = item.dataset.mapRegion || item.dataset.mapLandmark;
      const badge = document.createElement('span');
      badge.className = 'pf-map__item-num';
      badge.setAttribute('aria-hidden', 'true');
      badge.textContent = String(i + 1);
      item.prepend(badge);
      const marker = document.createElementNS(SVG_NS, 'g');
      marker.setAttribute('class', 'pf-map__num');
      marker.dataset.mapNum = key;
      marker.style.setProperty('--n', String(i));
      const dot = document.createElementNS(SVG_NS, 'circle');
      dot.setAttribute('r', '11');
      const text = document.createElementNS(SVG_NS, 'text');
      text.setAttribute('text-anchor', 'middle');
      text.setAttribute('dy', '.35em');
      text.textContent = String(i + 1);
      marker.append(dot, text);
      numLayer.appendChild(marker);
      nums.push(marker);
    });
    if (nums.length) {
      svg.appendChild(numLayer);
      root.classList.add('has-nums');
      const placeNums = () => {
        const m = svg.getScreenCTM();
        if (!m) return;
        const inverse = m.inverse();
        nums.forEach((marker) => {
          const key = marker.dataset.mapNum;
          const anchor = labels.find((l) => l.dataset.mapLabel === key) || regionFor(key);
          // Not while a name is lifted by hover.
          if (!anchor || anchor.classList.contains('is-active')) return;
          const r = anchor.getBoundingClientRect();
          if (!r.width) return;
          const pt = new DOMPoint(r.left + r.width / 2, r.top + r.height / 2).matrixTransform(inverse);
          marker.style.setProperty('--x', pt.x.toFixed(1));
          marker.style.setProperty('--y', pt.y.toFixed(1));
        });
      };
      placeNums();
      if (document.fonts && document.fonts.ready) document.fonts.ready.then(placeNums);
    }

    // Tooltip ---------------------------------------------------------------
    // Screen readers get the same text through aria-describedby on each
    // region, so the visual tooltip itself is aria-hidden.
    const tip = document.createElement('div');
    tip.className = 'pf-map__tip';
    tip.setAttribute('aria-hidden', 'true');
    stage.appendChild(tip);
    // Tooltip titles are set in the exhibition serif, which other pages
    // never download: fetch it when the pointer or focus first reaches the
    // map, so it is in before the hover wait ends.
    const warm = () => {
      if (document.fonts && document.fonts.load) document.fonts.load('500 1em "Playfair Display"').catch(() => {});
    };
    root.addEventListener('pointerenter', warm, { once: true });
    root.addEventListener('focusin', warm, { once: true });
    let current = null;
    let hideTimer = 0;
    let showTimer = 0;
    let hovered = null; // room lit by hover while its tooltip waits
    let pinned = null;  // space tapped in the list and scrolled to (revealStage, hide)
    let byHover = false; // the open tooltip came from hover (not focus or a tap)
    let finishDraw = () => {}; // set by the draw-on trace, below
    let resting = null; // the page's own room, lit while no other is (rest)
    // Hover wait before a tooltip shows: --pf-map-tip-delay (s or ms).
    const tipDelay = () => {
      const v = getComputedStyle(root).getPropertyValue('--pf-map-tip-delay').trim();
      const n = parseFloat(v);
      return Number.isFinite(n) ? (v.endsWith('ms') ? n : n * 1000) : 250;
    };
    // The landing's room photos behind the map (photoBackdrop, above).
    const photos = wrap ? photoBackdrop(root, wrap, svg, tipDelay) : null;
    if (photos) root.pfMapPhoto = photos;

    function mark(key, on) {
      regions.concat(items).forEach((el) => {
        if (el.dataset.mapRegion === key) el.classList.toggle('is-active', on);
      });
      labels.forEach((el) => {
        if (el.dataset.mapLabel === key) el.classList.toggle('is-active', on);
      });
      nums.forEach((el) => {
        if (el.dataset.mapNum === key) el.classList.toggle('is-active', on);
      });
    }
    const anyLit = () => regions.some((r) => r.classList.contains('is-active'));

    // A resting room hands the light to any other that takes it and gets it
    // back when that one goes out. Both happen in one go, so nothing flickers.
    function setActive(key, on) {
      if (on && resting && key !== resting) mark(resting, false);
      mark(key, on);
      if (resting && !anyLit()) mark(resting, true);
      // While a room is lit the rest of the drawing dims (_building-map.scss).
      root.classList.toggle('is-focusing', anyLit());
      if (photos) {
        const lit = regions.find((r) => r.classList.contains('is-active'));
        photos.want(lit ? lit.dataset.mapRegion : null);
      }
    }

    // On a room's own page (data-map-here) the room stays lit once the map
    // has drawn itself in, as it looks on hover, without its tooltip.
    const rest = () => {
      const key = root.dataset.mapHere;
      if (resting || !key || !live.has(key)) return;
      resting = key;
      if (!anyLit()) setActive(key, true);
    };

    // Where a room's name sits unlifted: a lit name rises, and the resting
    // room's always is. Measured with the class off and no transition, so
    // nothing moves on screen.
    const restingBox = (el) => {
      if (!el.classList.contains('is-active')) return el.getBoundingClientRect();
      el.style.transition = 'none';
      el.classList.remove('is-active');
      const box = el.getBoundingClientRect();
      el.classList.add('is-active');
      el.getBoundingClientRect();
      el.style.transition = '';
      return box;
    };

    function place(key) {
      const anchorEl = labels.find((l) => l.dataset.mapLabel === key)
        || regions.find((r) => r.dataset.mapRegion === key);
      if (!anchorEl) return;
      const box = stage.getBoundingClientRect();
      const a = anchorEl.getBoundingClientRect();
      const w = tip.offsetWidth;
      const cx = a.left + a.width / 2 - box.left;
      let x = Math.round(cx - w / 2);
      x = Math.max(8, Math.min(x, box.width - w - 8));
      // The space the label can use, in the stage's coordinates: what the
      // window shows of the stage, below the header and the landing's
      // sticky breadcrumb bar (the sticky drawing slides under both), and
      // no lower than just past the stage.
      const cover = Math.max(0, ...['.pf-header', '.pf-landing__bar'].map((s) => {
        const el = document.querySelector(s);
        return el ? el.getBoundingClientRect().bottom : 0;
      }));
      const top = Math.max(0, cover - box.top) + 8;
      const bottom = Math.min(box.height + 40, window.innerHeight - box.top) - 8;
      // The name lifts on hover; aim above where it will be.
      const aboveEnd = a.top - box.top - SETTINGS.tipGap - 6;
      const belowY = Math.round(a.bottom - box.top + SETTINGS.tipGap);
      const fits = (h) => ({ above: aboveEnd - h >= top, below: belowY + h <= bottom });
      // Above, else below; failing both, the side with more room.
      const h = tip.offsetHeight;
      const fit = fits(h);
      const below = !fit.above && (fit.below || bottom - belowY > aboveEnd - top);
      const aim = below ? belowY : Math.round(aboveEnd - h);
      // A window too short for either side: slide it into view. Past a few
      // px its pointer would no longer meet the room, so it's hidden.
      const y = Math.max(top, Math.min(aim, bottom - h));
      tip.classList.toggle('is-below', below);
      tip.classList.toggle('is-adrift', Math.abs(y - aim) > SETTINGS.tipGap - 4);
      tip.style.setProperty('--tip-x', x + 'px');
      tip.style.setProperty('--tip-y', y + 'px');
      tip.style.setProperty('--tip-arrow', Math.max(18, Math.min(w - 18, cx - x)) + 'px');
    }

    function show(key) {
      clearTimeout(hideTimer);
      clearTimeout(showTimer);
      byHover = false; // showSoon sets it back after
      if (!live.has(key)) return;
      if (hovered && hovered !== key) setActive(hovered, false);
      hovered = null;
      if (current !== key) {
        if (current) setActive(current, false);
        const src = root.querySelector('.pf-map__tip-src[data-map-tip="' + key + '"]');
        if (!src) return;
        tip.innerHTML = src.innerHTML;
        current = key;
      }
      setActive(key, true);
      place(key);
      tip.classList.add('is-open');
    }

    // Pointer hover: wait first, unless a tooltip is already open (moving
    // from room to room then feels instant).
    function showSoon(key) {
      if (pinned) return;
      clearTimeout(hideTimer);
      if (current && tip.classList.contains('is-open')) { clearTimeout(showTimer); show(key); byHover = true; return; }
      if (!live.has(key)) return;
      // The room, its name and its list entry light at once; only the
      // tooltip waits. Moving between a room and its name keeps the wait.
      if (key === hovered && showTimer) return;
      clearTimeout(showTimer);
      if (hovered && hovered !== key) setActive(hovered, false);
      hovered = key;
      setActive(key, true);
      showTimer = setTimeout(() => { showTimer = 0; show(key); byHover = true; }, tipDelay());
    }

    // A pinned space (revealStage) ignores hover in and out, since the
    // scroll to the drawing slides rooms and list entries under the
    // pointer; a tap elsewhere, Escape or a second tap closes it.
    function hide(now) {
      if (pinned && !now) return;
      clearTimeout(hideTimer);
      const done = () => {
        // The tooltip's wait ends here, not on pointerleave, so crossing
        // from a room onto its name (or back) doesn't restart it.
        clearTimeout(showTimer);
        showTimer = 0;
        if (current) setActive(current, false);
        if (hovered && hovered !== current) setActive(hovered, false);
        current = null;
        hovered = null;
        pinned = null;
        tip.classList.remove('is-open');
      };
      if (now) done();
      else hideTimer = setTimeout(done, SETTINGS.hideDelay);
    }

    tip.addEventListener('pointerenter', () => clearTimeout(hideTimer));
    tip.addEventListener('pointerleave', () => hide());
    root.addEventListener('keydown', (e) => { if (e.key === 'Escape' && current) hide(true); });
    window.addEventListener('resize', () => { if (current) place(current); }, { passive: true });
    // Scrolling moves the page under a still pointer, and browsers don't
    // reliably fire pointerleave until the pointer itself moves, so a hover
    // tooltip could stay open over the next section. On scroll, check what
    // is now under the pointer's last position; if it's no longer a room,
    // its name, a list entry or the tooltip, close (or stop waiting). Focus
    // and tap tooltips stay. The page scrolling also changes how much of
    // the stage the header and bar cover: place again. Once a frame.
    let pointer = null;
    const track = (e) => {
      pointer = e.pointerType === 'touch' ? null : { x: e.clientX, y: e.clientY };
    };
    document.addEventListener('pointermove', track, { passive: true });
    document.addEventListener('pointerover', track, { passive: true });
    const stillHovered = () => {
      const el = pointer && document.elementFromPoint(pointer.x, pointer.y);
      return !!(el && el.closest('.pf-map__region, .pf-map__item, .pf-map__tip, [data-map-label].is-live'));
    };
    let placeFrame = 0;
    window.addEventListener('scroll', () => {
      if (!(current || hovered) || placeFrame) return;
      placeFrame = requestAnimationFrame(() => {
        placeFrame = 0;
        if (!pinned && (hovered || (current && byHover)) && !stillHovered()) { hide(true); return; }
        if (current) place(current);
      });
    }, { passive: true });
    const scroller = root.querySelector('.pf-map__scroller');
    if (scroller) scroller.addEventListener('scroll', () => { if (current) place(current); }, { passive: true });

    const focusVisible = (el) => { try { return el.matches(':focus-visible'); } catch (e) { return true; } };
    const hoverable = (el, key) => {
      el.addEventListener('pointerenter', (e) => { if (e.pointerType !== 'touch') showSoon(key); });
      el.addEventListener('pointerleave', (e) => { if (e.pointerType !== 'touch') hide(); });
      el.addEventListener('focus', () => { if (focusVisible(el)) show(key); });
      el.addEventListener('blur', () => hide());
    };
    // Rooms without a link are role="button" (map) or <button> (list):
    // activating one shows its tooltip, as hover does. Space/Enter on the
    // SVG <g> need handling by hand; a real <button> fires click itself.
    // A pointer click toggles; a keyboard press (detail 0) only opens, since
    // focus has usually opened it already. Escape closes.
    const pressable = (el, key) => {
      el.addEventListener('click', (e) => {
        if (el.matches('a, [href]')) return;
        e.preventDefault();
        if (e.detail > 0 && current === key && tip.classList.contains('is-open')) hide(true);
        else show(key);
      });
      if (el.tagName.toLowerCase() === 'button') return;
      el.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ' || e.key === 'Spacebar') {
          e.preventDefault();
          el.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));
        }
      });
    };

    regions.forEach((region) => {
      const key = region.dataset.mapRegion;
      hoverable(region, key);
      // Touch has no hover: the first tap shows the tooltip, a second tap on
      // the same room follows its link.
      let touch = false;
      region.addEventListener('pointerdown', (e) => { touch = e.pointerType === 'touch'; });
      region.addEventListener('click', (e) => {
        if (touch && current !== key && region.matches('a')) { e.preventDefault(); show(key); }
        touch = false;
      });
      pressable(region, key);
    });
    // Room names are selectable text that sit above the hit area, so they
    // carry the hover themselves. A click on a name (not a text selection)
    // does what a click on the room does.
    labels.forEach((label) => {
      const key = label.dataset.mapLabel;
      if (!live.has(key)) return;
      const region = regionFor(key);
      let touch = false;
      label.addEventListener('pointerenter', (e) => { if (e.pointerType !== 'touch') showSoon(key); });
      label.addEventListener('pointerleave', (e) => { if (e.pointerType !== 'touch') hide(); });
      label.addEventListener('pointerdown', (e) => { touch = e.pointerType === 'touch'; });
      label.addEventListener('click', (e) => {
        const wasTouch = touch;
        touch = false;
        const selection = window.getSelection && window.getSelection();
        if (selection && !selection.isCollapsed && String(selection).trim()) return;
        const href = region && region.getAttribute('href');
        if (!href) { region.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true, detail: 1 })); return; }
        if (wasTouch && current !== key) { show(key); return; }
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.button === 1) window.open(href, '_blank', 'noopener');
        else window.location.assign(href);
      });
    });
    // A tapped space whose room is out of sight (the legend under the
    // drawing: phones, stacked layouts) brings the drawing into view, so
    // the room lighting up and its tooltip are seen. The drawing arrives
    // already drawn (no draw-on trace hiding the room), and the space stays
    // open until a tap elsewhere or Escape. Pointer only: a keyboard press
    // keeps focus, and the page, where they are.
    const revealStage = (key) => {
      const box = stage.getBoundingClientRect();
      const top = parseFloat(getComputedStyle(stage).scrollMarginTop) || 0;
      if (box.top >= top && box.bottom <= window.innerHeight) return;
      pinned = key;
      finishDraw();
      stage.scrollIntoView({ block: 'start', behavior: reduceMotion() ? 'auto' : 'smooth' });
    };
    items.forEach((item) => {
      const key = item.dataset.mapRegion;
      hoverable(item, key);
      pressable(item, key);
      item.addEventListener('click', (e) => {
        if (e.detail > 0 && current === key && tip.classList.contains('is-open')) revealStage(key);
      });
    });
    document.addEventListener('pointerdown', (e) => {
      if (current && !e.target.closest('.pf-map__region, .pf-map__item, .pf-map__tip, [data-map-label].is-live')) hide(true);
    });

    // "Here" marker -----------------------------------------------------------
    // data-map-here names the room this page is about (field_map_here). The
    // arrow is drawn in map units over that room's name, so it scales with
    // the drawing and only needs placing once the name has its final font.
    const hereKey = root.dataset.mapHere;
    if (hereKey && live.has(hereKey)) {
      const hereRegion = regionFor(hereKey);
      hereRegion.setAttribute('aria-current', 'location');
      const hereLabel = labels.find((l) => l.dataset.mapLabel === hereKey);
      if (hereLabel) hereLabel.classList.add('is-here');
      // Its floor's name in the highlight color too (data-map-floor lists
      // the rooms on that floor).
      root.querySelectorAll('[data-map-floor]').forEach((floor) => {
        floor.classList.toggle('is-lit', floor.dataset.mapFloor.split(' ').includes(hereKey));
      });
      const marker = document.createElementNS(SVG_NS, 'g');
      marker.setAttribute('class', 'pf-map__here');
      marker.setAttribute('aria-hidden', 'true');
      const arrow = document.createElementNS(SVG_NS, 'path');
      arrow.setAttribute('class', 'pf-map__here-arrow');
      arrow.setAttribute('d', 'M-46 -92 H46 L0 0 Z');
      arrow.setAttribute('stroke-linejoin', 'round');
      marker.appendChild(arrow);
      svg.appendChild(marker);

      // The name's cut-out (_building-map.scss, .pf-map__knock): a black
      // rect around the name's letters, with an even margin, on the name's
      // own plane. It carries the name's --x/--y and .is-active, so CSS
      // gives it the same angle and lift. Two copies: one in the room's
      // hatch mask clears the stripes; one in a mask of its own over the
      // drawing's lines and the rooms' outlines clears any wall or edge the
      // box overlaps, so the name sits on a clear plate, never crossed by a
      // line drawn over it.
      const hatch = hereRegion.querySelector('.pf-map__hatch');
      const maskRef = hatch && /#([^)"']+)/.exec(hatch.getAttribute('mask') || '');
      const hatchMask = maskRef && document.getElementById(maskRef[1]);
      const knocks = [];
      if (hereLabel && hatchMask) {
        const makeKnock = () => {
          const knock = document.createElementNS(SVG_NS, 'rect');
          knock.setAttribute('class', 'pf-map__knock');
          knock.setAttribute('fill', '#000');
          knocks.push(knock);
          return knock;
        };
        hatchMask.appendChild(makeKnock());
        const walls = document.createElementNS(SVG_NS, 'mask');
        walls.id = maskRef[1] + '-here-walls';
        walls.setAttribute('maskUnits', 'userSpaceOnUse');
        const view = svg.viewBox.baseVal;
        const sheet = document.createElementNS(SVG_NS, 'rect');
        sheet.setAttribute('fill', '#fff');
        if (view && view.width) {
          [walls, sheet].forEach((el) => {
            el.setAttribute('x', view.x);
            el.setAttribute('y', view.y);
            el.setAttribute('width', view.width);
            el.setAttribute('height', view.height);
          });
        }
        walls.append(sheet, makeKnock());
        hatchMask.parentNode.insertBefore(walls, hatchMask);
        svg.querySelectorAll('.pf-map__lines, .pf-map__hit').forEach((el) => {
          if (!el.hasAttribute('mask')) el.setAttribute('mask', 'url(#' + walls.id + ')');
        });
        const follow = () => {
          knocks.forEach((knock) => {
            knock.setAttribute('style', hereLabel.getAttribute('style') || '');
            knock.classList.toggle('is-active', hereLabel.classList.contains('is-active'));
          });
        };
        follow();
        new MutationObserver(follow).observe(hereLabel, { attributes: true, attributeFilter: ['class', 'style'] });
      }
      // From the letters themselves (not the line box or the trailing
      // letter-spacing), in the name's own units: cap height over each
      // baseline, the first glyph's left to the last glyph's right.
      const sizeKnock = () => {
        if (!knocks.length) return;
        const cs = getComputedStyle(hereLabel);
        const em = parseFloat(cs.fontSize) || 62;
        const spacing = parseFloat(cs.letterSpacing) || 0;
        const cap = em * 0.72;
        const pad = em * 0.7;
        const box = { left: Infinity, right: -Infinity, top: Infinity, bottom: -Infinity };
        const lines = hereLabel.querySelectorAll('tspan');
        (lines.length ? [...lines] : [hereLabel]).forEach((line) => {
          const text = line.textContent;
          for (let i = 0; i < line.getNumberOfChars() && i < text.length; i++) {
            if (/\s/.test(text[i])) continue;
            const start = line.getStartPositionOfChar(i);
            const extent = line.getExtentOfChar(i);
            box.left = Math.min(box.left, extent.x);
            box.right = Math.max(box.right, extent.x + extent.width - spacing);
            box.top = Math.min(box.top, start.y - cap);
            box.bottom = Math.max(box.bottom, start.y);
          }
        });
        if (!Number.isFinite(box.left)) return;
        knocks.forEach((knock) => {
          knock.setAttribute('x', (box.left - pad).toFixed(1));
          knock.setAttribute('y', (box.top - pad).toFixed(1));
          knock.setAttribute('width', (box.right - box.left + pad * 2).toFixed(1));
          knock.setAttribute('height', (box.bottom - box.top + pad * 2).toFixed(1));
        });
      };

      const placeHere = () => {
        sizeKnock();
        const target = hereLabel || hereRegion;
        const m = svg.getScreenCTM();
        // Measure without the hover lift.
        const r = restingBox(target);
        if (!m || !r.width) return;
        const pt = new DOMPoint(r.left + r.width / 2, r.top).matrixTransform(m.inverse());
        marker.setAttribute('transform', 'translate(' + pt.x.toFixed(1) + ' ' + (pt.y - SETTINGS.hereGap).toFixed(1) + ')');
      };
      placeHere();
      if (document.fonts && document.fonts.ready) document.fonts.ready.then(placeHere);
      if ('ResizeObserver' in window) new ResizeObserver(placeHere).observe(svg);
    }

    // Legend: open while it sits beside the map, collapsed when it moves
    // under it, and open again on phones, where the drawing is small and the
    // legend is the way in. The layout comes from the stylesheet
    // (--pf-map-layout, set by a container query in _building-map.scss), so
    // this follows the space the map really has, TOC sidebar or not. Only
    // acts when that changes, so a reader's own toggle is never overridden.
    // Without JS it is open. The landing hero's indexed key has no toggle
    // and no data-map-key (map-key.html.twig).
    const key = root.querySelector('[data-map-key]');
    if (key) {
      let open = null;
      const syncKey = () => {
        const now = phone.matches || getComputedStyle(root).getPropertyValue('--pf-map-layout').trim() !== 'stacked';
        if (now === open) return;
        open = now;
        key.open = open;
      };
      if ('ResizeObserver' in window) new ResizeObserver(syncKey).observe(root);
      else window.addEventListener('resize', syncKey, { passive: true });
      syncKey();
    }

    // Sticky drawing (split layout, _building-map.scss): only while it fits
    // in the window below the top bar. A taller drawing would stick with its
    // bottom cut off, so .is-unstuck lets it scroll with the page instead.
    const stageEl = root.querySelector('.pf-map__stage');
    if (stageEl) {
      const syncStick = () => {
        root.classList.remove('is-unstuck');
        const cs = getComputedStyle(stageEl);
        if (cs.position !== 'sticky') return;
        const top = parseFloat(cs.top) || 0;
        root.classList.toggle('is-unstuck', stageEl.offsetHeight + top + 16 > window.innerHeight);
      };
      if ('ResizeObserver' in window) new ResizeObserver(() => requestAnimationFrame(syncStick)).observe(stageEl);
      window.addEventListener('resize', syncStick, { passive: true });
      syncStick();
    }

    // Keyboard focus moving into the map mid-reveal: the browser scrolls to
    // where the map is drawn, not where it will settle, and the control
    // could end up off screen. Scroll to its place instead (the map is still
    // by the time the page gets there).
    if (wrap) {
      root.addEventListener('focusin', (event) => {
        const by = shift();
        if (Math.abs(by) < 1) return;
        const r = event.target.getBoundingClientRect();
        const top = r.top - by;
        // Below the header as it is now (cached), it is below the compact
        // one too: only then is the compact height worked out, which lays
        // a copy of the header out (palefire.js) and restyled the page as a
        // map link was pressed (2026-12-02).
        const now = Drupal.palefireLayout ? Drupal.palefireLayout.header() : Infinity;
        const head = top < now ? ((Drupal.palefireCompactHeaderHeight && Drupal.palefireCompactHeaderHeight()) || 0) : 0;
        if (top < head || top + r.height > window.innerHeight) {
          window.scrollTo({ top: window.scrollY + top - head - 16 });
        }
      });
      // Opened at a #hash inside the map: the browser placed it the same
      // way, so put it right once the page has loaded.
      const hashedEl = location.hash && document.getElementById(decodeURIComponent(location.hash.slice(1)));
      const hashed = hashedEl && root.contains(hashedEl) ? hashedEl : null;
      if (hashed) {
        window.addEventListener('load', () => requestAnimationFrame(() => {
          const by = shift();
          if (Math.abs(by) < 1) return;
          const margin = parseFloat(getComputedStyle(hashed).scrollMarginTop) || 0;
          const pad = parseFloat(getComputedStyle(document.documentElement).scrollPaddingTop) || 0;
          window.scrollTo({ top: window.scrollY + hashed.getBoundingClientRect().top - by - margin - pad, behavior: 'instant' });
        }), { once: true });
      }
    }

    // Landing: dim + blur the background video while the map is in view.
    // Also drives the light-map section theme (see below).
    const landing = root.closest('.pf-landing');
    if (landing && 'IntersectionObserver' in window) {
      const steps = [0, 0.1, 0.2, 0.3, 0.4, 0.5, 0.6];
      // Load flash fix: a page opened at the top always starts light. The
      // observer's first report comes before fonts, the "This week" list
      // (visit-hours.js opens it on lg) and the snap settle, so it could
      // call the map "in view" for a frame and flip the section, header and
      // sidebar dark, then straight back to light. Nothing changes until
      // the visitor has scrolled (or the page opened already scrolled: a
      // #anchor or a restored position); then the latest state applies.
      const ARM_AT = 8; // px
      // A map-only landing (no lead panel) opens on the map, so it is in view
      // from the start: armed at once, and the CSS already starts it dark
      // (_landing-swiss.scss), so there is no light frame to flip from.
      let armed = window.scrollY > ARM_AT || landing.classList.contains('pf-landing--map-only');
      let latest = false;
      const apply = (inView) => {
        // Seen once, the map stays shown (_landing-swiss.scss holds it back
        // on light sections only until then), so it doesn't fade out and
        // back in each time it leaves and re-enters the window.
        if (inView) landing.classList.add('has-map-seen');
        if (landing.classList.contains('is-map-in-view') === inView) return;
        landing.classList.toggle('is-map-in-view', inView);
        // "Light, dark at the map" sections (field_section_theme = light-map):
        // the same signal turns the section and the page chrome dark, so the
        // overlay and the theme always switch together (modular-toc.js).
        const section = landing.closest('[data-section-theme="light-map"]');
        if (section) {
          section.classList.toggle('is-map-dark', inView);
          if (inView) section.setAttribute('data-bs-theme', 'dark');
          else section.removeAttribute('data-bs-theme');
        }
        document.dispatchEvent(new CustomEvent('palefire:mapview', { detail: { inView, landing, section } }));
      };
      const dim = new IntersectionObserver(([entry]) => {
        const seen = entry.intersectionRect.height;
        latest = entry.isIntersecting
          && (entry.intersectionRatio >= 0.3 || seen >= window.innerHeight * 0.45);
        if (armed) apply(latest);
      }, { threshold: steps });
      dim.observe(wrap || root);
      // Lets CSS hold the map back on light sections until it is in view
      // (_landing-swiss.scss); without this script the map always shows.
      // Not while the map reveals itself: its own fade does that job, and
      // holding it back would hide the reveal.
      if (getComputedStyle(root).getPropertyValue('--pf-map-reveal').trim() !== 'on') {
        landing.classList.add('has-map-view');
      }
      const arm = new AbortController();
      if (!armed) {
        window.addEventListener('scroll', () => {
          if (window.scrollY <= ARM_AT) return;
          armed = true;
          arm.abort();
          apply(latest);
        }, { passive: true, signal: arm.signal });
      }
      // detach() calls disconnect(): stop the observer and the arm listener.
      root.pfMapDim = { disconnect() { dim.disconnect(); arm.abort(); } };
    }

    // Draw-on trace (from the codepen), once: the first time the map
    // scrolls into view. After that it stays drawn.
    if (reduceMotion() || !lines.length || typeof lines[0].animate !== 'function') { rest(); return; }
    root.classList.add('is-tracing');
    // Reveal order: rooms top to bottom (then left to right) through the
    // drawing; each name shares its room's place in the order.
    const centre = (el) => { const b = el.getBoundingClientRect(); return { x: b.left + b.width / 2, y: b.top + b.height / 2 }; };
    const ordered = regions.map((el) => ({ el, c: centre(el) }))
      .sort((a, b) => (Math.abs(a.c.y - b.c.y) > 8 ? a.c.y - b.c.y : a.c.x - b.c.x))
      .map(({ el }) => el);
    const seqOf = new Map(ordered.map((el, i) => [el.dataset.mapRegion, i]));
    ordered.forEach((el, i) => el.style.setProperty('--pf-map-seq', String(i)));
    const unlisted = Array.from(svg.querySelectorAll('.pf-map__label')).filter((l) => !seqOf.has(l.dataset.mapLabel));
    labels.forEach((label) => {
      if (seqOf.has(label.dataset.mapLabel)) label.style.setProperty('--pf-map-seq', String(seqOf.get(label.dataset.mapLabel)));
    });
    unlisted.forEach((label, i) => label.style.setProperty('--pf-map-seq', String(Math.round(ordered.length * 0.5) + i)));
    const seqEnd = Math.max(ordered.length, Math.round(ordered.length * 0.5) + unlisted.length);
    root.style.setProperty('--pf-map-seq-end', String(seqEnd));
    const records = lines.map((path) => ({ path, length: path.getTotalLength(), top: path.getBBox().y }))
      .sort((a, b) => a.top - b.top);
    const longest = Math.max(1, ...records.map((r) => r.length));
    const hideLines = () => records.forEach(({ path, length }) => {
      path.style.strokeDasharray = `${length} ${length}`;
      path.style.strokeDashoffset = String(length);
    });
    hideLines();
    // 'hidden' (ready to draw), 'drawing' or 'drawn'. `run` tells a draw
    // that finished apart from one finishDraw() cut short.
    let state = 'hidden';
    let run = 0;
    let animations = [];
    let timers = [];
    const later = (fn, ms) => { timers.push(setTimeout(fn, ms)); };
    const draw = () => {
      const current = ++run;
      state = 'drawing';
      // From here on: what fades in with the whole draw (a location page's
      // frosted floors, _location.scss) starts now, not on load.
      root.classList.add('is-playing');
      fitStroke();
      const spread = Math.min(SETTINGS.stagger, SETTINGS.duration * 0.5);
      const windowMs = SETTINGS.duration - spread;
      animations = records.map(({ path, length }, i) => path.animate(
        [{ strokeDashoffset: length }, { strokeDashoffset: 0 }],
        {
          duration: Math.max(250, windowMs * Math.pow(length / longest, 0.55)),
          delay: 80 + (i / Math.max(1, records.length - 1)) * spread,
          easing: SETTINGS.easing,
          fill: 'both',
        },
      ));
      // Rooms start fading in as the last lines land (see the stylesheet for
      // the order); .is-revealing carries the staggered delays and is
      // dropped afterwards so hovers and focus never inherit them.
      const revealMs = (seqEnd * SETTINGS.revealStep) + SETTINGS.revealLabelLag + SETTINGS.revealFade + 100;
      later(() => {
        root.classList.add('is-revealing', 'is-drawn');
        later(() => { root.classList.remove('is-revealing'); rest(); }, revealMs);
      }, SETTINGS.duration * 0.72);
      Promise.all(animations.map((a) => a.finished.catch(() => {}))).then(() => {
        if (current !== run) return;
        animations.forEach((a) => a.cancel());
        animations = [];
        records.forEach(({ path }) => { path.style.strokeDasharray = ''; path.style.strokeDashoffset = ''; });
        root.classList.remove('is-tracing');
        state = 'drawn';
      });
    };
    // Straight to the end, no trace (revealStage).
    finishDraw = () => {
      if (state === 'drawn') return;
      run++;
      timers.forEach(clearTimeout);
      timers = [];
      animations.forEach((a) => a.cancel());
      animations = [];
      records.forEach(({ path }) => { path.style.strokeDasharray = ''; path.style.strokeDashoffset = ''; });
      root.classList.remove('is-tracing', 'is-revealing');
      root.classList.add('is-drawn');
      state = 'drawn';
      rest();
    };
    if (!('IntersectionObserver' in window)) { draw(); return; }
    // Draws when a quarter of it first comes into view, then stops
    // watching. In a landing it watches the wrapper and works out the
    // drawing's own share from where it sits in the page (less shift()),
    // so a map drawn higher during its reveal doesn't count as seen.
    const svgSeen = () => {
      const r = svg.getBoundingClientRect();
      const top = r.top - shift();
      const seen = Math.min(top + r.height, window.innerHeight) - Math.max(top, 0);
      return r.height > 0 && seen / r.height >= 0.25;
    };
    const io = new IntersectionObserver(([entry]) => {
      if (entry.isIntersecting && state === 'hidden' && (wrap ? svgSeen() : entry.intersectionRatio >= 0.25)) {
        io.disconnect();
        draw();
      }
    }, { threshold: wrap ? Array.from({ length: 51 }, (_, i) => i / 50) : [0.25] });
    io.observe(wrap || svg);
    root.pfMapDraw = {
      disconnect() {
        io.disconnect();
        timers.forEach(clearTimeout);
      },
    };
  }

  Drupal.behaviors.palefireBuildingMap = {
    attach(context) {
      once('pf-building-map', '[data-pf-map]', context).forEach(initMap);
    },
    detach(context, settings, trigger) {
      // Swup swaps #swup: stop the dim observer and clear the landing state.
      if (trigger !== 'unload') return;
      context.querySelectorAll('[data-pf-map]').forEach((root) => {
        if (root.pfMapDim) root.pfMapDim.disconnect();
        if (root.pfMapDraw) root.pfMapDraw.disconnect();
        if (root.pfMapPhoto) root.pfMapPhoto.disconnect();
        const landing = root.closest('.pf-landing');
        if (landing) landing.classList.remove('is-map-in-view', 'has-map-view', 'has-map-seen');
        const section = landing ? landing.closest('[data-section-theme="light-map"]') : null;
        if (section) {
          section.classList.remove('is-map-dark');
          section.removeAttribute('data-bs-theme');
        }
      });
    },
  };
})(Drupal, once);

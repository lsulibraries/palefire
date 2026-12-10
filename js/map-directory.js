/**
 * @file
 * Building map, landing hero: Floor plan / Directory.
 *
 * Markup: the switch (.pf-map-view) in paragraph--building-map.html.twig,
 * the chart in includes/map-directory.html.twig. Styles:
 * scss/map-directory.scss.
 *
 * Directory: the drawing fades where it stands and each room name lifts off
 * it (its slanted name on the drawing, or its number on phones) and settles
 * upright in the chart; then the chart's hairlines and lines draw in and
 * each room's contents follow. Floor plan runs it back. The map's height
 * eases between the two. Reduced motion (the OS setting or Settings >
 * Reduce motion, html.pf-a11y-motion) swaps the views with a short fade.
 * The view out of sight is inert. The rule's "8 spaces" link (to the key)
 * brings the floor plan back first.
 *
 * Phones (under 768px): the floors are tabs, one floor shown at a time, and
 * each room is a row that opens to its contents and its own page. The tab
 * roles are set only there; from 768px every floor shows as the chart.
 */
(function (Drupal, once) {
  'use strict';

  const EASE = 'cubic-bezier(.22, 1, .36, 1)';
  const FLY = 900;      // ms a name takes to land
  const FLY_STEP = 40;  // ms between one name and the next
  const BUILD_AT = 420; // ms after the switch: hairlines, lines and contents
  const HEIGHT = 750;   // ms the map's height eases
  const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const reduceMotion = () => motion.matches || document.documentElement.classList.contains('pf-a11y-motion');
  const wide = window.matchMedia('(min-width: 768px)');

  function initDirectory(dir) {
    const root = dir.closest('[data-pf-map]');
    const toggle = root && root.querySelector('[data-map-view]');
    if (!toggle) return;
    const buttons = Array.from(toggle.querySelectorAll('[data-map-view-to]'));
    const figure = root.querySelector(':scope > .pf-map__stage');
    const aside = root.querySelector(':scope > .pf-map__aside');
    const svg = root.querySelector('.pf-map__svg');
    const wires = dir.querySelector('[data-map-dir-wires]');
    const visit = root.closest('.pf-landing__visit');
    const outOfView = [figure, aside].filter(Boolean);
    let view = 'plan';
    let busy = false;
    let timers = [];
    const later = (fn, ms) => timers.push(setTimeout(fn, ms));

    root.classList.add('has-directory');
    dir.inert = true;
    dir.querySelectorAll('.pf-map-dir__leaves > li').forEach((li, i) => li.style.setProperty('--i', String(i)));

    // --- Room for the summary (the hero's desktop layout sets it in the
    // drawing's corner, in this same grid area): the chart starts under
    // the switch.
    function clearSummary() {
      // The chart's own top: its padding is this clearance, not its place.
      const over = toggle.getBoundingClientRect().bottom - dir.getBoundingClientRect().top;
      dir.style.setProperty('--pf-dir-clear', over > 0 ? `${Math.ceil(over + 40)}px` : '0px');
    }

    // --- The chart's lines: from each node's hairline to its children's,
    // an elbow halfway across the gap. --d orders them from the entrance out.
    function drawWires() {
      if (!wires) return;
      if (!wide.matches) {
        wires.replaceChildren();
        return;
      }
      const box = dir.getBoundingClientRect();
      let paths = '';
      dir.querySelectorAll('.pf-map-dir__branch').forEach((branch) => {
        const node = branch.querySelector(':scope > .pf-map-dir__node');
        if (!node) return;
        const depth = branch.classList.contains('pf-map-dir__branch--root') ? 0 : branch.classList.contains('pf-map-dir__branch--floor') ? 1 : 2;
        const n = node.getBoundingClientRect();
        const x1 = n.right - box.left;
        const y1 = Math.round(n.bottom - box.top) - 0.5;
        branch.querySelectorAll(':scope > .pf-map-dir__kids > li > .pf-map-dir__node, :scope > .pf-map-dir__fold > .pf-map-dir__fold-inner > .pf-map-dir__leaves > li > .pf-map-dir__leaf').forEach((kid) => {
          const k = kid.getBoundingClientRect();
          const x2 = k.left - box.left;
          const y2 = Math.round(k.bottom - box.top) - 0.5;
          const xm = Math.round(x1 + (x2 - x1) / 2) + 0.5;
          const room = depth ? (kid.closest('[data-map-dir-room]') || {}).dataset?.mapDirRoom || '' : '';
          paths += `<path pathLength="1" style="--d:${depth}" data-room="${room}" d="M${x1.toFixed(1)} ${y1}H${xm}V${y2}H${x2.toFixed(1)}"/>`;
        });
      });
      wires.innerHTML = paths;
    }

    function relayout() {
      if (root.classList.contains('is-view-moving')) return;
      clearSummary();
      if (view === 'directory') drawWires();
    }
    if ('ResizeObserver' in window) {
      const ro = new ResizeObserver(() => requestAnimationFrame(relayout));
      ro.observe(root);
      ro.observe(dir);
    }
    else {
      window.addEventListener('resize', relayout, { passive: true });
    }
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(relayout);
    relayout();

    // --- Where each name flies from: its name on the drawing, or its
    // number where the names are hidden (phones). A floor flies from its
    // floor name, when the drawing has one.
    const shown = (el) => {
      if (!el) return null;
      const r = el.getBoundingClientRect();
      return r.width && getComputedStyle(el).visibility !== 'hidden' ? el : null;
    };
    function sourceFor(node) {
      if (!svg) return null;
      const key = node.dataset.mapFly;
      if (key) {
        return shown(svg.querySelector(`[data-map-label="${CSS.escape(key)}"]`)) || shown(svg.querySelector(`[data-map-num="${CSS.escape(key)}"]`));
      }
      const branch = node.closest('.pf-map-dir__branch--floor');
      const rooms = branch ? Array.from(branch.querySelectorAll('[data-map-dir-room]'), (li) => li.dataset.mapDirRoom) : [];
      const floorLabel = Array.from(svg.querySelectorAll('.pf-map__label--floor[data-map-floor]'))
        .find((label) => label.dataset.mapFloor.split(' ').some((room) => rooms.includes(room)));
      return shown(floorLabel);
    }
    // Only names on screen fly: the chart's on wide screens, the rows of the
    // chosen floor on phones.
    function flyers() {
      return Array.from(dir.querySelectorAll('[data-map-fly], [data-map-fly-floor]')).map((node) => {
        const name = node.querySelector('.pf-map-dir__name');
        if (!name || !name.getBoundingClientRect().width) return null;
        const source = sourceFor(node);
        return source && name ? { name, source, flat: source.classList.contains('pf-map__label--floor'), num: !source.matches('.pf-map__label') } : null;
      }).filter(Boolean);
    }
    // The transform that sets a chart name over its source: centered on it,
    // slanted as the drawing's names are (rooms stand at -25deg skew, floor
    // names lie flat at 35deg), at the drawing's type size. Numbers: no slant.
    function over(f) {
      const s = f.source.getBoundingClientRect();
      const n = f.name.getBoundingClientRect();
      const dx = (s.left + s.width / 2) - (n.left + n.width / 2);
      const dy = (s.top + s.height / 2) - (n.top + n.height / 2);
      if (f.num) return `translate(${dx}px, ${dy}px) scale(.4)`;
      const size = parseFloat(getComputedStyle(f.source).fontSize) || 62;
      const ctm = svg.getScreenCTM();
      const k = ctm ? (size * Math.hypot(ctm.a, ctm.b)) / (parseFloat(getComputedStyle(f.name).fontSize) || 13) * 0.85 : 1;
      return `translate(${dx}px, ${dy}px) rotate(-25deg) skewX(${f.flat ? 35 : -25}deg) scale(${k.toFixed(3)})`;
    }

    // --- The map's height, from where it was to where it lands.
    function easeHeight(from) {
      const to = root.offsetHeight;
      if (Math.abs(to - from) < 2) return;
      root.animate([{ height: `${from}px` }, { height: `${to}px` }], { duration: HEIGHT, easing: EASE });
    }

    function setPressed() {
      buttons.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.mapViewTo === view)));
      dir.inert = view !== 'directory';
      outOfView.forEach((el) => { el.inert = view === 'directory'; });
      if (visit) visit.classList.toggle('is-map-directory', view === 'directory');
    }

    function settle() {
      timers.forEach(clearTimeout);
      timers = [];
      busy = false;
      root.classList.remove('is-view-moving');
      document.documentElement.style.removeProperty('overflow-anchor');
      relayout();
    }

    function toDirectory() {
      view = 'directory';
      busy = true;
      if (reduceMotion()) {
        root.classList.add('is-directory', 'is-built');
        setPressed();
        drawWires();
        settle();
        return;
      }
      // The page keeps its place while the map changes height.
      document.documentElement.style.overflowAnchor = 'none';
      const from = root.offsetHeight;
      const list = flyers();
      root.classList.add('is-view-moving', 'is-directory', 'is-names-out');
      setPressed();
      drawWires();
      list.forEach((f, i) => {
        f.name.animate([
          { transform: over(f), opacity: 0 },
          { opacity: 1, offset: 0.14 },
          { transform: 'none', opacity: 1 },
        ], { duration: FLY, delay: i * FLY_STEP, easing: EASE, fill: 'backwards' });
      });
      easeHeight(from);
      later(() => root.classList.add('is-built'), BUILD_AT);
      later(settle, Math.max(FLY + list.length * FLY_STEP, HEIGHT) + 50);
    }

    function toPlan(instant) {
      view = 'plan';
      busy = true;
      if (instant || reduceMotion()) {
        root.classList.remove('is-directory', 'is-built', 'is-names-out');
        setPressed();
        settle();
        return;
      }
      document.documentElement.style.overflowAnchor = 'none';
      root.classList.add('is-view-moving');
      root.classList.remove('is-built');
      later(() => {
        const from = root.offsetHeight;
        root.classList.remove('is-directory');
        setPressed();
        easeHeight(from);
        const list = flyers();
        const anims = list.map((f, i) => f.name.animate([
          { transform: 'none', opacity: 1 },
          { opacity: 1, offset: 0.82 },
          { transform: over(f), opacity: 0 },
        ], { duration: 750, delay: i * 30, easing: EASE, fill: 'forwards' }));
        later(() => root.classList.remove('is-names-out'), 620 + list.length * 30);
        Promise.all(anims.map((a) => a.finished)).catch(() => {}).then(() => {
          anims.forEach((a) => a.cancel());
          root.classList.remove('is-names-out');
          settle();
        });
      }, 160);
    }

    // --- Phones: floor tabs and room rows.
    const tabs = Array.from(dir.querySelectorAll('[data-map-dir-tab]'));
    const panelFor = (tab) => dir.querySelector(`[data-map-dir-floor="${CSS.escape(tab.dataset.mapDirTab)}"]`);
    let floor = tabs[0] ? tabs[0].dataset.mapDirTab : null;
    function showFloor(tab, animate) {
      floor = tab.dataset.mapDirTab;
      tabs.forEach((t) => {
        const on = t === tab;
        const panel = panelFor(t);
        t.setAttribute('aria-selected', String(on));
        t.tabIndex = on ? 0 : -1;
        if (!panel) return;
        panel.classList.toggle('is-floor-off', !on);
        panel.classList.toggle('is-floor-in', on && animate && !reduceMotion());
      });
    }
    function syncLayout() {
      const narrow = !wide.matches;
      const list = tabs[0] && tabs[0].parentElement;
      if (list) {
        if (narrow) {
          list.setAttribute('role', 'tablist');
          list.setAttribute('aria-label', Drupal.t('Floors'));
        }
        else {
          list.removeAttribute('role');
          list.removeAttribute('aria-label');
        }
      }
      tabs.forEach((t) => {
        const panel = panelFor(t);
        if (narrow) {
          t.setAttribute('role', 'tab');
          if (panel) {
            t.setAttribute('aria-controls', panel.id);
            panel.setAttribute('role', 'tabpanel');
            panel.setAttribute('aria-labelledby', t.id);
          }
        }
        else {
          ['role', 'aria-controls', 'aria-selected', 'tabindex'].forEach((a) => t.removeAttribute(a));
          if (panel) {
            ['role', 'aria-labelledby'].forEach((a) => panel.removeAttribute(a));
            panel.classList.remove('is-floor-off', 'is-floor-in');
          }
        }
      });
      if (narrow && tabs.length) showFloor(tabs.find((t) => t.dataset.mapDirTab === floor) || tabs[0], false);
    }
    tabs.forEach((tab, i) => {
      tab.addEventListener('click', () => {
        if (tab.getAttribute('aria-selected') !== 'true') showFloor(tab, true);
      });
      tab.addEventListener('keydown', (event) => {
        const last = tabs.length - 1;
        const to = { ArrowRight: i === last ? 0 : i + 1, ArrowLeft: i ? i - 1 : last, Home: 0, End: last }[event.key];
        if (to === undefined || !tab.hasAttribute('role')) return;
        event.preventDefault();
        showFloor(tabs[to], true);
        tabs[to].focus();
      });
    });
    dir.querySelectorAll('[data-map-dir-floor]').forEach((panel) => {
      panel.addEventListener('animationend', () => panel.classList.remove('is-floor-in'));
    });
    dir.querySelectorAll('button.pf-map-dir__room-toggle').forEach((row) => row.addEventListener('click', () => {
      row.setAttribute('aria-expanded', String(row.getAttribute('aria-expanded') !== 'true'));
    }));
    if (wide.addEventListener) wide.addEventListener('change', syncLayout);
    syncLayout();

    buttons.forEach((button) => button.addEventListener('click', () => {
      const to = button.dataset.mapViewTo;
      if (busy || to === view) return;
      if (to === 'directory') toDirectory();
      else toPlan(false);
    }));

    // The section rule's "8 spaces" goes to the key, under the drawing.
    document.addEventListener('click', (event) => {
      const link = event.target.closest && event.target.closest('a[href$="#rooms-and-access"]');
      if (link && view === 'directory') toPlan(true);
    });

    // --- A room lit in the chart: its branch and lines in gold, the rest
    // step back, as on the drawing.
    dir.querySelectorAll('[data-map-dir-room]').forEach((branch) => {
      const key = branch.dataset.mapDirRoom;
      const on = () => {
        dir.classList.add('is-focusing');
        branch.classList.add('is-active');
        if (wires) wires.querySelectorAll(`path[data-room="${CSS.escape(key)}"]`).forEach((p) => p.classList.add('is-active'));
      };
      const off = () => {
        if (branch.matches(':focus-within')) return;
        dir.classList.remove('is-focusing');
        branch.classList.remove('is-active');
        if (wires) wires.querySelectorAll('path.is-active').forEach((p) => p.classList.remove('is-active'));
      };
      branch.addEventListener('pointerenter', on);
      branch.addEventListener('pointerleave', off);
      branch.addEventListener('focusin', on);
      branch.addEventListener('focusout', () => setTimeout(off));
    });
  }

  Drupal.behaviors.palefireMapDirectory = {
    attach(context) {
      once('pf-map-directory', '[data-map-directory]', context).forEach(initDirectory);
    },
  };
})(Drupal, once);

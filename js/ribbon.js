/**
 * @file
 * The search ribbon: a slow wave of fine strands behind a search's head, on
 * Combined Search (index-ribbon.js) and in the Combined Search drawer (below).
 *
 * Decoration only: an aria-hidden canvas the script adds, so without it the
 * page is as before. The host's CSS color is the strands' color; its size and
 * fades are the caller's CSS (_index-ribbon.scss, _ribbon.scss).
 *
 * - Two sheets of strands. Their shape is worked out again each frame from a
 *   few slow sine terms in place and time, so crests rise and fall and the
 *   twists, where a sheet turns edge-on, drift along it. Strands add light
 *   where they bunch, so the twists glow; on a light reading color they
 *   darken instead (multiply).
 * - While a search is out the wave quickens a little and brightens (setBusy),
 *   and each source that comes back sends a bright ripple running along it
 *   (ripple), so the search can be seen filling in.
 * - At most 30 frames a second, and none while it's off screen or closed, the
 *   tab is hidden, or after the page has gone (Swup).
 * - Reduced motion (the OS setting, or Settings > Reduce motion): one still
 *   frame; a search only brightens it, with no ripples.
 */
((Drupal, once) => {
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const still = () => reducedMotion.matches || document.documentElement.classList.contains('pf-a11y-motion');
  const TAU = Math.PI * 2;
  const FRAME_MS = 32;
  // How fast the wave follows a change, in seconds (smaller is quicker).
  const EASE_S = 0.8;
  // At rest, and while a search is out.
  const CALM = { speed: 0.65, amp: 1, gain: 1 };
  const BUSY = { speed: 1.4, amp: 1.05, gain: 1.2 };
  // A ripple: how far it runs in a second (in widths), how much brighter its
  // middle is, and its half-width (in widths).
  const RIPPLE = { speed: 0.6, lift: 1.5, wide: 0.07 };

  // Each sheet: its strands, middle (share of the band's height), the terms
  // of its center line [height, waves across, speed in rad/s, phase], and its
  // width, the twist's waves across, speed and phase, how fast it breathes,
  // and the strands' alpha.
  const SHEETS = [
    {
      n: 26, y: 0.52, terms: [[0.19, 0.8, 0.19, 0], [0.08, 1.9, -0.31, 1.3], [0.03, 3.4, 0.43, 2.2]],
      w: 0.34, wk: 1.4, wv: -0.23, wp: 0.4, br: 0.17, alpha: 0.075,
    },
    {
      n: 14, y: 0.48, terms: [[0.12, 1.1, -0.15, 2], [0.06, 2.5, 0.27, 0.5], [0.025, 4.1, -0.4, 1.1]],
      w: 0.17, wk: 2.1, wv: 0.31, wp: 1.9, br: 0.23, alpha: 0.07,
    },
  ];

  const ribbons = new Set();
  let raf = 0;
  let last = 0;

  // A computed color as [r, g, b], from rgb() or color(srgb …).
  const rgbOf = (text) => {
    const numbers = (text.match(/[\d.]+/g) || []).map(Number);
    const scale = text.startsWith('color(') ? 255 : 1;
    return numbers.length >= 3 ? numbers.slice(0, 3).map((value) => Math.round(value * scale)) : [253, 208, 35];
  };
  const lightness = ([r, g, b]) => (0.2126 * r + 0.7152 * g + 0.0722 * b) / 255;

  // A strand's color: flat, or with a ripple's bright band in it, as a
  // gradient across the width.
  const paint = (ribbon, alpha) => {
    const [r, g, b] = ribbon.rgb;
    if (!ribbon.ripples.length) {
      return `rgba(${r},${g},${b},${alpha})`;
    }
    const gradient = ribbon.ctx.createLinearGradient(0, 0, ribbon.width, 0);
    for (let i = 0; i <= 24; i++) {
      const x = i / 24;
      const lift = ribbon.ripples.reduce((sum, ripple) => sum + ripple.lift * Math.exp(-(((x - ripple.x) / RIPPLE.wide) ** 2)), 1);
      gradient.addColorStop(x, `rgba(${r},${g},${b},${Math.min(1, alpha * lift)})`);
    }
    return gradient;
  };

  const draw = (ribbon) => {
    const { ctx, width, height, t, p } = ribbon;
    if (!width || !height) {
      return;
    }
    ctx.clearRect(0, 0, width, height);
    ctx.globalCompositeOperation = ribbon.light ? 'multiply' : 'lighter';
    ctx.lineWidth = 1;
    const tone = ribbon.light ? 0.8 : 1;
    const step = 10;
    const columns = Math.ceil(width / step) + 1;
    const mid = new Float32Array(columns);
    const wide = new Float32Array(columns);
    SHEETS.forEach((sheet, index) => {
      const envelope = 0.85 + 0.15 * Math.sin(0.07 * t + index * 2);
      const breathe = 0.7 + 0.3 * Math.sin(sheet.br * t + index);
      for (let j = 0; j < columns; j++) {
        const x = (j * step / width) * TAU;
        let y = 0;
        sheet.terms.forEach(([a, k, v, phase]) => {
          y += a * envelope * Math.sin(k * x + v * t + phase);
        });
        mid[j] = height * (sheet.y + y * p.amp);
        wide[j] = height * sheet.w * p.amp * breathe * Math.sin(sheet.wk * x + sheet.wv * t + sheet.wp);
      }
      // The sheet's face: a faint fill between its edges.
      ctx.beginPath();
      for (let j = 0; j < columns; j++) {
        ctx.lineTo(j * step, mid[j] - wide[j] / 2);
      }
      for (let j = columns - 1; j >= 0; j--) {
        ctx.lineTo(j * step, mid[j] + wide[j] / 2);
      }
      ctx.fillStyle = paint(ribbon, 0.035 * p.gain * tone);
      ctx.fill();
      // Its strands: the edges brightest, each with a slight bow of its own.
      for (let i = 0; i < sheet.n; i++) {
        const f = i / (sheet.n - 1) - 0.5;
        const edge = (Math.abs(f) * 2) ** 4;
        ctx.beginPath();
        for (let j = 0; j < columns; j++) {
          const x = (j * step / width) * TAU;
          const bow = height * 0.02 * p.amp * f * Math.sin(3 * x + 0.29 * t + i * 0.45);
          ctx.lineTo(j * step, mid[j] + f * wide[j] + bow);
        }
        ctx.strokeStyle = paint(ribbon, Math.min(1, sheet.alpha * (0.55 + 2.2 * edge) * p.gain * tone));
        ctx.stroke();
      }
    });
    ribbon.dirty = false;
  };

  // Moves each value a step toward its goal, and each ripple along; true
  // while any is still moving.
  const settle = (ribbon, dt) => {
    ribbon.ripples.forEach((ripple) => {
      ripple.x += RIPPLE.speed * dt;
    });
    ribbon.ripples = ribbon.ripples.filter((ripple) => ripple.x < 1.2);
    let moving = ribbon.ripples.length > 0;
    const k = 1 - Math.exp(-dt / EASE_S);
    Object.keys(ribbon.goal).forEach((key) => {
      const gap = ribbon.goal[key] - ribbon.p[key];
      if (Math.abs(gap) > 0.002) {
        ribbon.p[key] += gap * k;
        moving = true;
      }
      else {
        ribbon.p[key] = ribbon.goal[key];
      }
    });
    return moving;
  };

  const frame = (now) => {
    raf = 0;
    if (last && now - last < FRAME_MS) {
      raf = window.requestAnimationFrame(frame);
      return;
    }
    const dt = last ? Math.min(0.1, (now - last) / 1000) : 0;
    last = now;
    let again = false;
    ribbons.forEach((ribbon) => {
      if (!ribbon.host.isConnected) {
        ribbon.stop();
        return;
      }
      if (!ribbon.visible || document.hidden) {
        return;
      }
      const easing = settle(ribbon, dt);
      const live = !still();
      if (live) {
        ribbon.t += dt * ribbon.p.speed;
      }
      if (live || easing || ribbon.dirty) {
        draw(ribbon);
      }
      again = again || live || easing;
    });
    if (again) {
      raf = window.requestAnimationFrame(frame);
    }
    else {
      last = 0;
    }
  };

  const kick = () => {
    if (!raf && ribbons.size) {
      last = 0;
      raf = window.requestAnimationFrame(frame);
    }
  };

  /**
   * Adds a ribbon to a host element and starts it.
   *
   * @param {HTMLElement} host
   *   The element the canvas fills (positioned and faded by its own CSS).
   * @param {HTMLElement} root
   *   The element whose text color says whether the reading color is light.
   *
   * @return {object}
   *   The ribbon, with setBusy(busy), ripple() and stop().
   */
  const create = (host, root) => {
    const canvas = document.createElement('canvas');
    host.append(canvas);
    const self = {
      host,
      ctx: canvas.getContext('2d'),
      t: 40 + Math.random() * 60,
      p: { ...CALM },
      goal: { ...CALM },
      ripples: [],
      visible: false,
      dirty: true,
      rgb: [253, 208, 35],
      light: false,
      width: 0,
      height: 0,
    };

    // The strands' color (the host's), and whether the reading color is light.
    const colors = () => {
      self.rgb = rgbOf(getComputedStyle(host).color);
      self.light = lightness(rgbOf(getComputedStyle(root).color)) < 0.5;
      self.dirty = true;
      kick();
    };

    const size = () => {
      // The window's width without its scrollbar, for a host that reaches
      // both edges without widening the page.
      host.style.setProperty('--pf-ribbon-bar', `${window.innerWidth - document.documentElement.clientWidth}px`);
      const ratio = Math.min(window.devicePixelRatio || 1, 1.5);
      self.width = host.clientWidth;
      self.height = host.clientHeight;
      canvas.width = Math.round(self.width * ratio);
      canvas.height = Math.round(self.height * ratio);
      self.ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
      self.dirty = true;
      kick();
    };

    const resized = new ResizeObserver(size);
    const seen = new IntersectionObserver(([entry]) => {
      self.visible = entry.isIntersecting;
      self.dirty = true;
      kick();
    });
    const recolored = new MutationObserver(colors);

    self.setBusy = (busy) => {
      Object.assign(self.goal, busy ? (still() ? { ...CALM, gain: BUSY.gain } : BUSY) : CALM);
      kick();
    };
    self.ripple = () => {
      if (!still()) {
        // Sources that land together follow each other in, a little apart.
        const before = self.ripples[self.ripples.length - 1];
        self.ripples.push({ x: before ? Math.min(-0.1, before.x - 0.15) : -0.1, lift: RIPPLE.lift });
        kick();
      }
    };
    self.stop = () => {
      resized.disconnect();
      seen.disconnect();
      recolored.disconnect();
      ribbons.delete(self);
    };

    colors();
    size();
    resized.observe(host);
    seen.observe(host);
    recolored.observe(document.documentElement, { attributes: true, attributeFilter: ['class', 'data-bs-theme', 'data-pf-theme', 'style'] });
    ribbons.add(self);
    host.classList.add('is-shown');
    return self;
  };

  const supported = () => !!(window.ResizeObserver && window.IntersectionObserver && document.createElement('canvas').getContext);

  document.addEventListener('visibilitychange', kick);
  reducedMotion.addEventListener('change', () => {
    ribbons.forEach((item) => {
      item.dirty = true;
    });
    kick();
  });

  Drupal.palefireRibbon = { create, supported };

  // The Combined Search drawer: made the first time it opens, behind its
  // title and field. A search sent quickens it and sends a ripple along it,
  // until the next page takes over; it calms if the drawer closes first.
  const panel = (drawer) => {
    let ribbon = null;
    drawer.addEventListener('show.bs.offcanvas', () => {
      if (ribbon || !supported()) {
        return;
      }
      const host = document.createElement('div');
      host.className = 'pf-ribbon pf-panel__ribbon';
      host.setAttribute('aria-hidden', 'true');
      drawer.prepend(host);
      ribbon = create(host, drawer);
    });
    drawer.addEventListener('submit', () => {
      if (ribbon) {
        ribbon.setBusy(true);
        ribbon.ripple();
      }
    });
    drawer.addEventListener('hidden.bs.offcanvas', () => ribbon && ribbon.setBusy(false));
  };

  Drupal.behaviors.palefireRibbon = {
    attach(context) {
      once('pf-ribbon-panel', '.pf-panel--search', context).forEach(panel);
    },
  };
})(Drupal, once);

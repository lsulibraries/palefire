/**
 * @file
 * Utility menu panels (templates/includes/utility-panels.html.twig):
 * Bootstrap offcanvas elements, placed by the screen's width.
 *
 * Below lg they are drawers from the left (inside the phone menu, from the
 * right: openOverMenu, palefire.js). From lg up each opens where its job
 * fits (placeWide, below; _utility-panels.scss "From lg up"):
 * - Search: a modal box just under its icon, over a dimmed, blurred page.
 * - Hours, Accounts, Settings: a panel just under its icon, not modal. A
 *   click or focus anywhere else, Escape or its × closes it. Settings
 *   leaves the page undimmed, so its colors show as they are picked.
 * - Ask Us: docked on the right, not modal, so a chat goes on while the
 *   page is read or visited (Swup keeps it). A click or focus on the page,
 *   Escape or its × closes it; the others open beside it, not over it, and
 *   leave it open.
 * Hours, Accounts, Settings and Ask Us lay a blurred veil over the page
 * (initVeil); Settings lifts it while its options are pointed at. Ask Us can be
 * minimized to a button at the foot of the screen (initAskMinimize).
 * Ctrl+K (⌘K) opens Search on pages without the Index's own field. Where
 * the page has a search field of its own in view (a landing hero's,
 * js/search-field.js), Ctrl+K and the Search icon go to that field instead.
 *
 * Bootstrap does the opening, closing, focus trap, Escape and backdrop.
 * This file only adds:
 * - <html data-pf-panel="hours"> while a panel is open, so the backdrop
 *   can dim more on light pages than on dark ones (_utility-panels.scss).
 * - "See full hours" goes to the URL of the menu link that opened the
 *   panel (falls back to the LibCal hours page in the markup).
 * - Focus moves to the search box when the Search panel opens, and its mode
 *   starts on the section the page is in: the Index's own mode there,
 *   Special Collections under /v2/special, else All. All is left out of the
 *   address, as the Index leaves it out.
 * - Links inside a panel close it first, so a Swup visit never leaves an
 *   open drawer (the panels are outside #swup and are kept between pages).
 * - Hours panel: today's date, a clock that ticks on the minute, and an
 *   open / closed row per LibCal location. LibCal is only asked the first
 *   time the panel opens, and through Drupal.palefireHours
 *   (visit-hours.js), so a location the Visit card already loaded is not
 *   requested again.
 * - Ask Us: the Main Library | Special Collections switch starts on the
 *   page's section. Live Chat's LibAnswers iframe gets its src the first
 *   time it shows, so nothing loads from LibAnswers until then; each
 *   question slip (Main Library Email, Special Collections) gets its form
 *   the first time it shows (loadSlip).
 * - Settings: saves the visitor's choices (localStorage "pf-a11y") and
 *   applies them to <html> at once. html.html.twig applies the saved
 *   copy before the first paint on every page load. Sends
 *   palefire:a11ychange (landing-video.js pauses on it).
 * - Utility icon tooltips: Escape hides the one showing (WCAG 1.4.13).
 */
((Drupal, once) => {
  const ROOT = document.documentElement;

  function clockText(date) {
    const h = date.getHours() % 12 || 12;
    const m = String(date.getMinutes()).padStart(2, '0');
    return `${h}:${m} ${date.getHours() >= 12 ? 'PM' : 'AM'}`;
  }

  function dateText(date) {
    return date
      .toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric' })
      .replace(',', '');
  }

  // "Opens tomorrow 9AM" -> <span class="pf-hours__when-lead">Opens</span>
  // tomorrow 9AM (Origami's light first word, bold rest).
  function setWhen(el, text) {
    const [lead, ...rest] = String(text).split(' ');
    if (!rest.length || !/^(Opens|Closes)$/.test(lead)) {
      el.textContent = text;
      return;
    }
    const span = document.createElement('span');
    span.className = 'pf-hours__when-lead';
    span.textContent = lead;
    el.replaceChildren(span, ` ${rest.join(' ')}`);
  }

  function renderLocation(li, data) {
    const H = Drupal.palefireHours;
    const specs = (data && data.openingHoursSpecification) || [];
    const now = new Date();
    const s = H.status(specs, now);
    const today = H.today(specs, now);
    const open = !!today && now >= today.open && now < today.close;
    const badge = li.querySelector('[data-pf-hours-badge]');
    const when = li.querySelector('[data-pf-hours-when]');
    const name = li.querySelector('[data-pf-hours-name]');

    li.dataset.hoursState = open ? (s.state === 'soon' ? 'closing' : 'open') : (s.state === 'soon' ? 'opening' : 'closed');
    if (badge) {
      badge.textContent = open ? Drupal.t('Open') : Drupal.t('Closed');
    }
    if (when) {
      // Open: today's range ("7AM – 12AM"); closing soon: "Closes at …";
      // closed: when it opens next.
      setWhen(when, open && s.state !== 'soon' ? H.range(today) : (s.detail || s.label));
    }
    if (name && !name.hasAttribute('data-fixed')) {
      name.textContent = (data && data.name) || Drupal.t('LibCal location @lid', { '@lid': li.dataset.lid });
    }
    li.classList.remove('is-loading', 'is-failed');
  }

  // One location's row, for the Index's hours answer too (index-search.js).
  Drupal.palefireHoursRow = renderLocation;

  function initHours(panel) {
    const dateEl = panel.querySelector('[data-pf-clock-date]');
    const clockEl = panel.querySelector('[data-pf-clock]');
    const rows = Array.from(panel.querySelectorAll('[data-pf-hours-loc][data-lid]'));
    const loaded = new Map();
    let timer = null;
    let started = false;

    const tick = () => {
      const now = new Date();
      if (dateEl) {
        dateEl.textContent = dateText(now);
      }
      if (clockEl) {
        clockEl.textContent = clockText(now);
        clockEl.dateTime = now.toISOString();
      }
      rows.forEach((li) => {
        if (loaded.has(li)) {
          renderLocation(li, loaded.get(li));
        }
      });
    };

    const start = () => {
      tick();
      if (!started && Drupal.palefireHours) {
        started = true;
        rows.forEach((li) => {
          Drupal.palefireHours.load(li.dataset.lid).then((data) => {
            loaded.set(li, data);
            renderLocation(li, data);
          }).catch(() => {
            li.classList.remove('is-loading');
            li.classList.add('is-failed');
            const when = li.querySelector('[data-pf-hours-when]');
            if (when) {
              when.textContent = Drupal.t('Hours unavailable');
            }
          });
        });
      }
      // Line the updates up with the minute, then once a minute.
      window.clearTimeout(timer);
      const next = () => {
        timer = window.setTimeout(() => {
          tick();
          next();
        }, 60000 - (Date.now() % 60000) + 50);
      };
      next();
    };

    const stop = () => {
      window.clearTimeout(timer);
      timer = null;
    };

    panel.addEventListener('show.bs.offcanvas', start);
    panel.addEventListener('hidden.bs.offcanvas', stop);
  }

  /* ---------------- Ask Us ---------------- */

  function loadFrame(pane) {
    const frame = pane && pane.querySelector('iframe[data-src]');
    if (frame) {
      frame.src = frame.dataset.src;
      frame.removeAttribute('data-src');
      // Live Chat's stamp: today's date, as the slips have it (ask-form.js).
      const today = pane.querySelector('[data-pf-today]');
      if (today) {
        const now = new Date();
        today.textContent = now.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        today.setAttribute('datetime', now.toISOString().slice(0, 10));
      }
    }
  }

  // A question slip (Main Library Email, Special Collections): its form,
  // fetched once from the libanswers module (the form alone, no page) the
  // first time the slip shows. Its ids are the ones the Ask Special
  // Collections section's own form has, and that form can be on the same
  // page, so they're prefixed; each label and error line follows its
  // control. js/ask-form.js takes it from there (attachBehaviors). If it
  // can't be fetched (or the module is off), the AskUs link shows.
  function loadSlip(shown) {
    const slip = shown && shown.querySelector('[data-pf-ask-form]');
    if (!slip) {
      return;
    }
    const url = slip.dataset.pfAskForm;
    slip.removeAttribute('data-pf-ask-form');
    const ghost = slip.querySelector('.pf-ask__ghost');
    fetch(url, { credentials: 'same-origin' })
      .then((response) => {
        if (!response.ok) {
          throw new Error(`HTTP ${response.status}`);
        }
        return response.text();
      })
      .then((html) => {
        const template = document.createElement('template');
        template.innerHTML = html;
        const form = template.content.querySelector('form.pf-inquiry__form');
        if (!form) {
          throw new Error('No form');
        }
        // Per queue too: the Main Library's and Special Collections'
        // forms share Drupal's ids.
        const queue = url.split('/').pop();
        const own = (id) => `pf-drawer-${queue}-${id}`;
        form.querySelectorAll('[id]').forEach((el) => {
          el.id = own(el.id);
        });
        form.id = own(form.id);
        form.querySelectorAll('label[for]').forEach((label) => {
          label.htmlFor = own(label.htmlFor);
        });
        ghost.replaceWith(form);
        Drupal.attachBehaviors(slip);
      })
      .catch(() => {
        ghost.remove();
        slip.querySelector('.pf-ask__fallback').hidden = false;
      });
  }

  // The library switch starts on the page's section, and turns to it again
  // only when a visit lands in the other section (the drawer outlives Swup
  // visits), so a visitor's own choice holds while they stay in one.
  // Whatever side and tab are showing load their widget or form then.
  function initAsk(panel) {
    let section = null;
    const loadShown = () => {
      const library = panel.querySelector('.pf-ask__lib.active');
      const shown = library && (library.querySelector('.pf-ask__pane.active') || library);
      loadSlip(shown);
      loadFrame(shown);
    };
    panel.addEventListener('show.bs.offcanvas', () => {
      const here = window.location.pathname.startsWith('/v2/special') ? 'special' : 'main';
      const tab = panel.querySelector(`[data-pf-ask-lib="${here}"]`);
      if (here !== section && tab && window.bootstrap) {
        window.bootstrap.Tab.getOrCreateInstance(tab).show();
      }
      section = here;
      loadShown();
    });
    // Bootstrap's tab events bubble: the switch's and the inner tabs'.
    panel.addEventListener('shown.bs.tab', loadShown);
  }

  /* ---------------- Settings ---------------- */

  const STORE = 'pf-a11y';
  const SIZES = ['100', '115', '130', '150'];
  const SWITCHES = ['font', 'spacing', 'underline', 'reader', 'contrast', 'solid', 'focus', 'motion', 'pausevideo'];
  // Reading colors (_reading-themes.scss), in the drawer's order. See
  // DEFAULT_THEME and DARK_THEMES.
  const THEMES = ['twilight', 'material', 'cocoa', 'forest', 'dusk', 'night', 'midnight', 'solarized', 'cream', 'lavender', 'sepia', 'sage'];
  const DARK_THEMES = ['twilight', 'dusk', 'night', 'solarized', 'cocoa', 'forest', 'midnight', 'material'];
  // What every page opens in (html.html.twig sets it on <html>). Not saved:
  // only a different choice is.
  const DEFAULT_THEME = 'twilight';
  const FONT_ID = 'pf-font-atkinson';
  const FONT_URL = 'https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible+Next:ital,wght@0,200..800;1,200..800&display=swap';

  function readSettings() {
    let settings = {};
    try {
      settings = JSON.parse(window.localStorage.getItem(STORE)) || {};
    }
    catch (e) {
      return {};
    }
    // "Dark guides" (the old switch) becomes the Night reading colors.
    if (settings.dark) {
      if (!settings.theme) {
        settings.theme = 'night';
      }
      delete settings.dark;
    }
    // Soft cream merged into Cream (2026-11-09).
    if (settings.theme === 'soft') {
      settings.theme = 'cream';
    }
    return settings;
  }

  function themeOf(settings) {
    return THEMES.includes(settings.theme) ? settings.theme : DEFAULT_THEME;
  }

  function saveSettings(settings) {
    try {
      if (Object.keys(settings).length) {
        window.localStorage.setItem(STORE, JSON.stringify(settings));
      }
      else {
        window.localStorage.removeItem(STORE);
      }
      return true;
    }
    catch (e) {
      return false; // Private mode or storage blocked: still applied to this page.
    }
  }

  // Reading colors: <html data-pf-theme> on every page, which the whole
  // page follows (_reading-themes.scss); the default when none is saved. A
  // dark swatch also adds pf-reading-dark and Bootstrap's
  // data-bs-theme="dark". The same job as the inline script in
  // html.html.twig; modular-toc.js listens for palefire:a11ychange.
  function applyTheme(settings) {
    const theme = themeOf(settings);
    ROOT.setAttribute('data-pf-theme', theme);
    const on = DARK_THEMES.includes(theme);
    ROOT.classList.toggle('pf-reading-dark', on);
    if (on) {
      ROOT.setAttribute('data-bs-theme', 'dark');
    }
    else {
      ROOT.removeAttribute('data-bs-theme');
    }
  }

  // Swup visit: the new page may be a guide or not (palefire-swup.js syncs
  // data-pf-mode first).
  document.addEventListener('palefire:pagemode', () => applyTheme(readSettings()));

  // The same job as the inline script in html.html.twig, for live changes.
  function applySettings(settings) {
    if (SIZES.includes(settings.size) && settings.size !== '100') {
      ROOT.setAttribute('data-pf-text-size', settings.size);
    }
    else {
      ROOT.removeAttribute('data-pf-text-size');
    }
    SWITCHES.forEach((key) => ROOT.classList.toggle(`pf-a11y-${key}`, !!settings[key]));
    applyTheme(settings);
    // The font file is only requested once someone turns it on.
    if (settings.font && !document.getElementById(FONT_ID)) {
      const link = document.createElement('link');
      link.rel = 'stylesheet';
      link.id = FONT_ID;
      link.href = FONT_URL;
      document.head.appendChild(link);
    }
    document.dispatchEvent(new CustomEvent('palefire:a11ychange', { detail: { settings } }));
  }

  // "Show 9 more colors": the rows after the first three (.is-more) stay
  // hidden until the link under the list opens them. A hidden row that is
  // chosen still shows (CSS: .is-more:checked), so the choice is never out
  // of sight. Without JS the link stays hidden and every row shows.
  function initThemesMore(grid, button) {
    const more = grid ? grid.querySelectorAll('.is-more').length : 0;
    if (!button || !more) {
      return;
    }
    const label = button.querySelector('[data-pf-themes-more-label]');
    let revealTimer = null;
    const set = (open) => {
      grid.classList.toggle('is-collapsed', !open);
      // Staggered fade-in of the rest (CSS), for this opening only.
      window.clearTimeout(revealTimer);
      grid.classList.toggle('is-revealing', open);
      if (open) {
        revealTimer = window.setTimeout(() => grid.classList.remove('is-revealing'), 1500);
      }
      button.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (label) {
        label.textContent = open
          ? Drupal.t('Show fewer colors')
          : Drupal.t('Show @count more colors', { '@count': more });
      }
    };
    button.addEventListener('click', () => {
      set(button.getAttribute('aria-expanded') !== 'true');
    });
    grid.classList.add('is-collapsed');
    button.hidden = false;
  }

  function initSettings(panel) {
    const form = panel.querySelector('[data-pf-settings]');
    const status = panel.querySelector('[data-pf-settings-status]');
    const reset = panel.querySelector('[data-pf-settings-reset]');
    if (!form) {
      return;
    }
    let statusTimer = null;

    // Show the saved state each time the drawer opens (another tab may
    // have changed it).
    const fill = () => {
      const settings = readSettings();
      const size = SIZES.includes(settings.size) ? settings.size : '100';
      form.querySelectorAll('input[name="size"]').forEach((input) => {
        input.checked = input.value === size;
      });
      const theme = themeOf(settings);
      form.querySelectorAll('input[name="theme"]').forEach((input) => {
        input.checked = input.value === theme;
      });
      SWITCHES.forEach((key) => {
        const input = form.elements[key];
        if (input) {
          input.checked = !!settings[key];
        }
      });
    };

    const announce = (text) => {
      // Clear, then set on the next frame, so the same words are read again.
      window.clearTimeout(statusTimer);
      status.textContent = '';
      window.requestAnimationFrame(() => {
        status.textContent = text;
        statusTimer = window.setTimeout(() => { status.textContent = ''; }, 4000);
      });
    };

    const collect = () => {
      const settings = {};
      const size = form.querySelector('input[name="size"]:checked');
      if (size && size.value !== '100') {
        settings.size = size.value;
      }
      const theme = form.querySelector('input[name="theme"]:checked');
      if (theme && THEMES.includes(theme.value) && theme.value !== DEFAULT_THEME) {
        settings.theme = theme.value;
      }
      SWITCHES.forEach((key) => {
        const input = form.elements[key];
        if (input && input.checked) {
          settings[key] = 1;
        }
      });
      return settings;
    };

    form.addEventListener('change', () => {
      const settings = collect();
      applySettings(settings);
      announce(saveSettings(settings)
        ? Drupal.t('Saved on this device.')
        : Drupal.t('Applied to this page. This browser is not saving settings.'));
    });
    form.addEventListener('submit', (event) => event.preventDefault());

    if (reset) {
      reset.addEventListener('click', () => {
        saveSettings({});
        applySettings({});
        fill();
        announce(Drupal.t('Settings reset to default.'));
      });
    }

    initThemesMore(form.querySelector('[data-pf-themes]'), form.querySelector('[data-pf-themes-more]'));
    panel.addEventListener('show.bs.offcanvas', fill);
    fill();

    // Another tab changed the settings: follow along.
    window.addEventListener('storage', (event) => {
      if (event.key === STORE) {
        applySettings(readSettings());
        fill();
      }
    });
  }

  /* ---------------- Utility icon tooltips ---------------- */

  // The label shows on hover/focus (CSS). Escape hides it until the pointer
  // or focus leaves that icon.
  function initTooltips() {
    document.addEventListener('keydown', (event) => {
      if (event.key !== 'Escape') {
        return;
      }
      document.querySelectorAll('.pf-utility-nav__link:is(:hover, :focus-visible)').forEach((link) => {
        link.classList.add('is-tip-hidden');
      });
    });
    const clear = (event) => {
      const link = event.target.closest && event.target.closest('.pf-utility-nav__link');
      if (link && !link.contains(event.relatedTarget)) {
        link.classList.remove('is-tip-hidden');
      }
    };
    document.addEventListener('pointerout', clear);
    document.addEventListener('focusout', clear);
  }

  /* ---------------- Placement from lg up ---------------- */

  // Bootstrap's lg breakpoint, where the bar shows every icon.
  const WIDE = window.matchMedia('(min-width: 992px)');
  // Opened without a backdrop or focus trap from lg up.
  const MODELESS = ['hours', 'accounts', 'settings', 'ask'];
  // Closed by a click or focus elsewhere (Ask Us is not: a chat stays).
  const LIGHT = ['hours', 'accounts', 'settings'];
  // The gap between the bar and a panel, and around a panel.
  const GAP = 8;
  const EDGE = 16;

  // The panel's Bootstrap instance, made for the width it opens at: modal
  // below lg (and over the phone menu), modeless from lg up for MODELESS.
  // A closed panel whose kind no longer fits is made again. palefire.js
  // and dock.js open panels through this too.
  function panelInstance(panel) {
    const bs = window.bootstrap;
    const modeless = WIDE.matches && MODELESS.includes(panel.dataset.pfPanel)
      && !ROOT.classList.contains('pf-over-menu');
    let instance = bs.Offcanvas.getInstance(panel);
    if (instance && instance.pfModeless !== modeless && !panel.classList.contains('show')) {
      instance.dispose();
      instance = null;
    }
    if (!instance) {
      instance = new bs.Offcanvas(panel, modeless ? { backdrop: false, scroll: true } : {});
      instance.pfModeless = modeless;
    }
    return instance;
  }
  Drupal.palefirePanel = panelInstance;

  // Under its icon, the panel's right edge on the icon's, kept on screen
  // and clear of an open Ask Us (which docks on the right). Search too
  // (2026-12-14), though it keeps its backdrop: the hand is already there.
  function placeWide(panel, trigger) {
    const bar = trigger.closest('.pf-header') || trigger;
    const top = Math.round(bar.getBoundingClientRect().bottom) + GAP;
    panel.style.setProperty('--pf-pop-top', `${top}px`);
    if (!LIGHT.includes(panel.dataset.pfPanel) && panel.dataset.pfPanel !== 'search') {
      return;
    }
    const width = panel.offsetWidth || 384;
    const viewport = document.documentElement.clientWidth;
    let right = viewport - trigger.getBoundingClientRect().right;
    const ask = document.querySelector('[data-pf-panel="ask"].show');
    if (ask) {
      right = Math.max(right, viewport - ask.getBoundingClientRect().left + GAP);
    }
    right = Math.max(EDGE, Math.min(right, viewport - width - EDGE));
    panel.style.setProperty('--pf-pop-right', `${right}px`);
  }

  // From lg up an icon opens its panel here, not through Bootstrap's data
  // API (which closes any open drawer first, Ask Us too).
  function openWide(panel, trigger) {
    const key = panel.dataset.pfPanel;
    if (panel.classList.contains('show')) {
      panelInstance(panel).hide();
      return;
    }
    document.querySelectorAll('[data-pf-panel].show').forEach((open) => {
      if (open !== panel && (key !== 'ask' ? open.dataset.pfPanel !== 'ask' : LIGHT.includes(open.dataset.pfPanel))) {
        panelInstance(open).hide();
      }
    });
    const instance = panelInstance(panel);
    placeWide(panel, trigger);
    trigger.setAttribute('aria-expanded', 'true');
    // Focus goes back to the icon when the panel closes from inside it
    // (Escape, its ×), not when a click elsewhere closed it.
    let inside = false;
    const onHide = () => {
      inside = panel.contains(document.activeElement);
    };
    panel.addEventListener('hide.bs.offcanvas', onHide);
    panel.addEventListener('hidden.bs.offcanvas', () => {
      panel.removeEventListener('hide.bs.offcanvas', onHide);
      trigger.setAttribute('aria-expanded', 'false');
      if (inside && (document.activeElement === document.body || panel.contains(document.activeElement))) {
        trigger.focus({ preventScroll: true });
      }
    }, { once: true });
    instance.show(trigger);
    if (instance.pfModeless) {
      // Bootstrap marks every offcanvas modal; these aren't.
      panel.removeAttribute('aria-modal');
      if (!panel.querySelector('[data-pf-panel-autofocus]')) {
        panel.focus({ preventScroll: true });
      }
    }
  }

  function openSearch() {
    const trigger = document.querySelector('.pf-utility-nav [data-pf-panel-trigger="search"]');
    const panel = document.getElementById('pf-panel-search');
    if (!trigger || !panel || !window.bootstrap) {
      return;
    }
    if (WIDE.matches) {
      if (!panel.classList.contains('show')) {
        openWide(panel, trigger);
      }
      return;
    }
    panelInstance(panel).show(trigger);
  }

  // A veil over the page while Hours, Accounts, Settings or Ask Us is open
  // from lg up: a light wash and a blur (_utility-panels.scss), under the
  // panels, and never in the way (pointer-events: none), so a click on the page still
  // lands and closes the panel. Settings lifts it while one of its options
  // is pointed at or keyboard-focused, so the page shows plainly as the
  // choice is made.
  function initVeil() {
    const veil = document.createElement('div');
    veil.className = 'pf-panel-veil';
    veil.setAttribute('aria-hidden', 'true');
    document.body.append(veil);
    // A panel on its way out (.hiding) keeps .show until it is gone; it no
    // longer counts, so two closing at once clear the veil.
    const veiled = (except) => [...document.querySelectorAll('[data-pf-panel].show:not(.hiding)')]
      .some((open) => open !== except && MODELESS.includes(open.dataset.pfPanel));
    document.addEventListener('show.bs.offcanvas', (event) => {
      const instance = window.bootstrap && window.bootstrap.Offcanvas.getInstance(event.target);
      if (MODELESS.includes(event.target.dataset.pfPanel) && instance && instance.pfModeless && !event.defaultPrevented) {
        ROOT.classList.add('pf-veiled');
      }
    });
    document.addEventListener('hide.bs.offcanvas', (event) => {
      if (event.target.dataset.pfPanel === 'settings') {
        ROOT.classList.remove('pf-veil-lifted');
      }
      if (MODELESS.includes(event.target.dataset.pfPanel) && !veiled(event.target)) {
        ROOT.classList.remove('pf-veiled', 'pf-veil-lifted');
      }
    });

    const settings = document.getElementById('pf-panel-settings');
    if (!settings) {
      return;
    }
    let hovered = false;
    let focused = false;
    const lift = () => ROOT.classList.toggle('pf-veil-lifted', hovered || focused);
    settings.addEventListener('pointerover', (event) => {
      hovered = !!event.target.closest('.pf-settings__group');
      lift();
    });
    settings.addEventListener('pointerleave', () => {
      hovered = false;
      lift();
    });
    settings.addEventListener('focusin', (event) => {
      focused = !!event.target.closest('.pf-settings__group') && event.target.matches(':focus-visible');
      lift();
    });
    settings.addEventListener('focusout', (event) => {
      if (!settings.contains(event.relatedTarget)) {
        focused = false;
        lift();
      }
    });
  }

  // Ask Us from lg up: Minimize tucks the docked panel away (its chat stays
  // loaded) into a button at the foot of the screen, which opens it again.
  function initAskMinimize() {
    const panel = document.getElementById('pf-panel-ask');
    const minimize = panel && panel.querySelector('[data-pf-panel-minimize]');
    if (!minimize) {
      return;
    }
    const pill = document.createElement('button');
    pill.type = 'button';
    pill.className = 'pf-ask-pill';
    pill.hidden = true;
    const dot = document.createElement('span');
    dot.className = 'pf-ask-pill__dot';
    dot.setAttribute('aria-hidden', 'true');
    const label = document.createElement('span');
    label.textContent = Drupal.t('Ask Us');
    const more = document.createElement('span');
    more.className = 'visually-hidden';
    more.textContent = Drupal.t(', minimized. Open it again.');
    pill.append(dot, label, more);
    document.body.append(pill);

    minimize.addEventListener('click', () => {
      pill.hidden = false;
      // Focus first, so the panel's own close doesn't send it to the icon.
      pill.focus({ preventScroll: true });
      panelInstance(panel).hide();
    });
    pill.addEventListener('click', () => {
      const trigger = document.querySelector('.pf-utility-nav [data-pf-panel-trigger="ask"]');
      pill.hidden = true;
      if (trigger && WIDE.matches && window.bootstrap) {
        openWide(panel, trigger);
      }
    });
    panel.addEventListener('show.bs.offcanvas', () => {
      pill.hidden = true;
    });
    WIDE.addEventListener('change', () => {
      if (!WIDE.matches) {
        pill.hidden = true;
      }
    });
  }

  // The page's own search field, if it has one in view (a landing hero's,
  // js/search-field.js): true when it took the focus, so Search stays shut.
  const pageSearch = () => !!(Drupal.palefireSearchField && Drupal.palefireSearchField.focusInView());

  function initWide() {
    initVeil();
    initAskMinimize();

    // On window, capturing: before Bootstrap's own handler, which listens
    // on document in the capture phase.
    window.addEventListener('click', (event) => {
      const trigger = event.target.closest && event.target.closest('.pf-utility-nav [data-pf-panel-trigger]');
      const panel = trigger && document.getElementById(`pf-panel-${trigger.dataset.pfPanelTrigger}`);
      // The Search icon, drawer or window: to the page's own field instead.
      if (panel && trigger.dataset.pfPanelTrigger === 'search' && !panel.classList.contains('show')
        && event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey
        && pageSearch()) {
        event.preventDefault();
        event.stopPropagation();
        return;
      }
      if (!panel || !WIDE.matches || !window.bootstrap) {
        return;
      }
      event.preventDefault();
      event.stopPropagation();
      openWide(panel, trigger);
    }, true);

    // A click or focus outside a light panel (and its icon) closes it. Ask
    // Us closes the same way, but not for another panel or a header icon:
    // Hours or Settings can be open beside it.
    const outside = (target) => {
      if (!WIDE.matches || !window.bootstrap || !(target instanceof Element)) {
        return;
      }
      document.querySelectorAll('[data-pf-panel].show').forEach((open) => {
        const key = open.dataset.pfPanel;
        if (open.contains(target) || target.closest(`[data-pf-panel-trigger="${key}"]`)) {
          return;
        }
        if (LIGHT.includes(key)
          || (key === 'ask' && !target.closest('.offcanvas[data-pf-panel], .pf-utility-nav, .pf-ask-pill'))) {
          panelInstance(open).hide();
        }
      });
    };
    document.addEventListener('pointerdown', (event) => outside(event.target), true);
    document.addEventListener('focusin', (event) => outside(event.target));

    // Ctrl+K / ⌘K: Search, unless the page has the Index's own field
    // (index-flair.js takes the keys there) or a field of its own in view
    // (search-field.js, which may have taken them already).
    document.addEventListener('keydown', (event) => {
      if ((event.ctrlKey || event.metaKey) && !event.altKey && !event.shiftKey
        && event.key.toLowerCase() === 'k' && !document.querySelector('[data-pf-index]')) {
        if (event.defaultPrevented) {
          return;
        }
        event.preventDefault();
        if (!pageSearch()) {
          openSearch();
        }
      }
    });

    // Narrowed to below lg with a panel open: close the placed ones, which
    // would otherwise sit where only a drawer should.
    WIDE.addEventListener('change', () => {
      if (!WIDE.matches && window.bootstrap) {
        document.querySelectorAll('[data-pf-panel].show').forEach((open) => panelInstance(open).hide());
      }
    });
  }

  Drupal.behaviors.palefireUtilityPanels = {
    attach(context) {
      once('pf-utility-tips', 'html').forEach(initTooltips);
      once('pf-utility-wide', 'html').forEach(initWide);
      once('pf-utility-panels', '[data-pf-panels]', context).forEach((wrap) => {
        wrap.querySelectorAll('[data-pf-panel]').forEach((panel) => {
          const key = panel.dataset.pfPanel;

          panel.addEventListener('show.bs.offcanvas', (event) => {
            // On phones with the mobile dock, Hours opens the dock's week
            // instead (dock.js). Over the menu, palefire.js has decided.
            if (key === 'hours' && !ROOT.classList.contains('pf-over-menu')
              && Drupal.palefireDock && Drupal.palefireDock.openHours()) {
              event.preventDefault();
              return;
            }
            ROOT.dataset.pfPanel = key;
            const trigger = event.relatedTarget;
            const cta = panel.querySelector('[data-pf-panel-href]');
            const href = trigger && trigger.getAttribute ? trigger.getAttribute('href') : null;
            if (cta && href && href !== '#' && !href.startsWith('#')) {
              cta.setAttribute('href', href);
            }
          });

          if (key === 'search') {
            panel.addEventListener('show.bs.offcanvas', () => {
              const path = window.location.pathname;
              const mode = path.startsWith('/v2/search')
                ? new URLSearchParams(window.location.search).get('mode')
                : (path.startsWith('/v2/special') ? 'special' : null);
              const radios = [...panel.querySelectorAll('[data-pf-panel-mode]')];
              (radios.find((radio) => radio.value === mode) || radios[0]).checked = true;
            });
            // Go to Discovery / the Catalog: their own search for the words
            // in the field, or their start page while it's empty.
            const field = panel.querySelector('[data-pf-panel-autofocus]');
            const elsewhere = [...panel.querySelectorAll('[data-pf-panel-elsewhere]')];
            const followWords = () => {
              const words = field.value.trim();
              elsewhere.forEach((link) => {
                link.href = words
                  ? link.dataset.pfPanelElsewhere.replace('@q', encodeURIComponent(words))
                  : link.dataset.pfPanelHome;
              });
            };
            if (field && elsewhere.length) {
              field.addEventListener('input', followWords);
              panel.addEventListener('show.bs.offcanvas', followWords);
            }
            panel.querySelector('form').addEventListener('formdata', (event) => {
              if (event.formData.get('mode') === 'all') {
                event.formData.delete('mode');
              }
            });
          }

          panel.addEventListener('shown.bs.offcanvas', () => {
            const field = panel.querySelector('[data-pf-panel-autofocus]');
            if (field) {
              field.focus();
            }
          });

          panel.addEventListener('hidden.bs.offcanvas', () => {
            if (ROOT.dataset.pfPanel === key) {
              delete ROOT.dataset.pfPanel;
            }
          });

          // Close before following a link, so Swup swaps the page under a
          // closed drawer and focus isn't returned to a stale trigger.
          panel.addEventListener('click', (event) => {
            const link = event.target.closest('a[href]');
            if (link && window.bootstrap) {
              window.bootstrap.Offcanvas.getOrCreateInstance(panel).hide();
            }
          });

          if (key === 'hours') {
            initHours(panel);
          }
          else if (key === 'ask') {
            initAsk(panel);
          }
          else if (key === 'settings') {
            initSettings(panel);
          }
        });
      });
    },
  };
})(Drupal, once);

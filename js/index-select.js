/**
 * @file
 * Choosing results on Combined Search (/v2/search), to export or print.
 *
 * - Each result that can be cited (index-search.js's COinS spans) gets a
 *   checkbox, dressed as Add to list and a bookmark. With any on the list, a
 *   bar at the foot of the window says how many, with Export citations (a RIS
 *   file), Print and Clear. With none, the Export citations card takes every
 *   result shown.
 * - The list is kept for this tab (sessionStorage), so it carries from one
 *   search to the next and is gone when the tab closes: many visitors share a
 *   library computer. Nothing is sent anywhere.
 * - The count opens the list, numbered, each with a tag for the source it came
 *   from (its section's, kept with it as pf.from) and Remove, since some may
 *   be from an earlier search. With two or more, each has a handle to drag and
 *   a button that moves it up one. The printed page, the file and a shared
 *   link follow that order. Under them, two options, off until ticked. Name
 *   this list shows a field: the exported file, the printed page and a link to
 *   the list carry the name. Keep this list on this device: it then stays in
 *   this browser (localStorage) for 30 days from its last change. Clear ends
 *   that too. Copy link to list (Share list on a touch screen) puts the
 *   citations in the link itself, after its #, which browsers don't send to a
 *   server. Whoever opens it is shown the list, as shared and unchecked, and
 *   can add it to their own. Hide folds the list away again, as the count and
 *   Escape do.
 * - The first result added in a tab opens the list by itself, so its options
 *   are found. Left alone, it folds away as the page is scrolled or focus
 *   moves on. Used, or opened by the visitor, it stays. Later adds leave it
 *   closed: the bar says what was added for a moment.
 * - Print makes a plain list of the chosen records, not the page: what each
 *   is, and what its drawer holds, open or not (every copy and its shelf,
 *   box contents, status, About this item), with when that was checked. A
 *   record keeps its drawer's words with it, so one from an earlier search
 *   prints whole.
 *
 * Without this file there are no checkboxes and the page works as it did.
 */
((Drupal, once) => {
  const KEY = 'pf-index-chosen';
  const KEPT = 'pf-index-list';
  // The list has opened by itself, or been opened, in this tab.
  const MET = 'pf-index-list-met';
  // How far the page is scrolled before a list that opened by itself folds.
  const FOLD_PX = 48;
  const ADDED_MS = 3000;
  const DAYS = 30;
  // Records to a link: more would be too long for some mail and chat programs.
  const LINK_MAX = 25;

  // Chosen records by key: { cite, where, drawer, seen }. drawer: drawerOf().
  // seen: when where and the drawer were read.
  let chosen = new Map();
  // When a list kept on this device runs out; 0 when it's only this tab's.
  let until = 0;
  // What the visitor calls it, or ''.
  const NAME_MAX = 60;
  const tidy = (text) => String(text || '').replace(/\s+/g, ' ').trim().slice(0, NAME_MAX);
  let name = '';
  try {
    // { name, items }, or the items alone, as first released.
    const held = JSON.parse(window.sessionStorage.getItem(KEY)) || [];
    chosen = new Map(Array.isArray(held) ? held : held.items);
    name = tidy(held.name);
  }
  catch (error) {
    // Storage blocked or unreadable: kept for this page only.
  }

  // The kept list, from storage's words: { until, items }, or null when there
  // is none, it can't be read or its time is up.
  const keptFrom = (words) => {
    try {
      const kept = JSON.parse(words);
      return kept && kept.until > Date.now() && Array.isArray(kept.items) ? kept : null;
    }
    catch (error) {
      return null;
    }
  };
  try {
    const kept = keptFrom(window.localStorage.getItem(KEPT));
    if (kept) {
      // With anything this tab already had.
      chosen = new Map([...kept.items, ...chosen]);
      ({ until } = kept);
      name = tidy(kept.name) || name;
    }
    else {
      window.localStorage.removeItem(KEPT);
    }
  }
  catch (error) {
    // As above.
  }

  // changed: the visitor changed the list, so its 30 days start again.
  const keep = (changed = false) => {
    if (!chosen.size) {
      name = '';
    }
    if (until) {
      try {
        if (chosen.size) {
          until = changed ? Date.now() + DAYS * 864e5 : until;
          window.localStorage.setItem(KEPT, JSON.stringify({ until, name, items: [...chosen] }));
        }
        else {
          // Emptied first: another tab's list empties with it, where one only
          // removed stays in that tab.
          until = 0;
          window.localStorage.setItem(KEPT, JSON.stringify({ until: Date.now() + 6e4, items: [] }));
          window.localStorage.removeItem(KEPT);
        }
      }
      catch (error) {
        // Full or blocked: kept for the tab, below, and no older copy here.
        until = 0;
        try {
          window.localStorage.removeItem(KEPT);
        }
        catch (blocked) {
          // Nothing was kept.
        }
      }
    }
    // One copy only: a tab's own would bring back what another tab removed.
    try {
      if (chosen.size && !until) {
        window.sessionStorage.setItem(KEY, JSON.stringify({ name, items: [...chosen] }));
      }
      else {
        window.sessionStorage.removeItem(KEY);
      }
    }
    catch (error) {
      // As above.
    }
  };

  const make = (tag, className, text) => {
    const element = document.createElement(tag);
    if (className) {
      element.className = className;
    }
    if (text) {
      element.textContent = text;
    }
    return element;
  };

  // A citation's values by key, and what most of this needs of them.
  const read = (cite) => {
    const pairs = Drupal.palefireCites.pairs(cite);
    const all = (key) => pairs.filter(([name]) => name === key).map(([, value]) => value);
    const one = (...keys) => keys.map((key) => all(key)[0]).find(Boolean) || '';
    return {
      all,
      one,
      title: one('rft.atitle', 'rft.title', 'rft.btitle'),
      url: all('rft_id').find((id) => /^https?:/i.test(id)) || '',
    };
  };

  // The same for a record before and after its holdings add to its citation,
  // and for its rows in two sections or two searches.
  const keyOf = (cite) => {
    const { title, url } = read(cite);
    return `${url}|${title}`;
  };

  // An element's words as they're seen: no icons, buttons or asides for screen
  // readers.
  const words = (element) => {
    if (!element) {
      return '';
    }
    const copy = element.cloneNode(true);
    copy.querySelectorAll('svg, button, .visually-hidden').forEach((part) => part.remove());
    return copy.textContent.replace(/\s+/g, ' ').trim();
  };
  const each = (parent, selector) => [...parent.querySelectorAll(selector)];

  // What a row's drawer says, or null without one:
  // places: each library's { name, detail, note, has, label, copies, more },
  //   copies each { call, contents, copy, status };
  // about: each { label, items };
  // classes: an E-Textbook's, each a list of [name, value].
  const drawerOf = (row) => {
    const places = each(row, '.pf-index-row__place').map((place) => ({
      name: words(place.querySelector('.pf-index-row__place-name')),
      detail: words(place.querySelector('.pf-index-row__place-detail')),
      // Without its link, How requests work.
      note: (place.querySelector('.pf-index-row__copy-note > span')?.firstChild?.textContent || '').trim(),
      has: each(place, '.pf-index-row__copy-has p:not(.pf-index-row__copy-has-label)').map(words),
      label: place.querySelector('.pf-index-row__item-call')?.dataset.label || '',
      copies: each(place, '.pf-index-row__copy-item').map((copy) => ({
        call: words(copy.querySelector('.pf-index-row__item-number')),
        contents: each(copy, '.pf-index-row__item-contents > span:not(.visually-hidden)').map(words),
        copy: words(copy.querySelector('.pf-index-row__item-copy')),
        status: words(copy.querySelector('.pf-index-row__item-status')),
      })),
      more: words(place.querySelector('.pf-index-row__copy-more td')),
    }));
    // Folded values too: nothing opens on paper.
    const about = each(row, '.pf-index-row__about-group').map((group) => ({
      key: group.dataset.pfIndexDetail,
      label: words(group.querySelector('dt')),
      items: each(group, 'dd:not(.pf-index-row__about-fold), .pf-index-row__about-fold li').map(words).filter(Boolean),
    }));
    // A short summary moves from the drawer to the row (index-search.js).
    const summary = row.querySelector('[data-pf-index-summary]:not([hidden]):not([data-pf-index-holdings-for])');
    if (summary && !about.some(({ key }) => key === 'summary') && words(summary)) {
      about.unshift({ key: 'summary', label: Drupal.t('Summary'), items: [words(summary)] });
    }
    const classes = each(row, '.pf-index-row__label .pf-index-row__copies > li').map((entry) => each(entry, 'dl > div').map((pair) => [words(pair.querySelector('dt')), words(pair.querySelector('dd'))]));
    return places.length || about.length || classes.length ? { places, about, classes } : null;
  };

  // What one result from each source is called, by the source's key
  // (palefire_search's SearchSources). No prototype: a shared link's words are
  // looked up here too.
  const SOURCES = {
    __proto__: null,
    articles: 'Discovery',
    catalog: 'Catalog',
    journals: 'Journal',
    guides: 'Research Guide',
    special_guides: 'Special Collections Guide',
    databases: 'Database',
    repository: 'Scholarly Repository',
    etextbooks: 'E-Textbook',
    archive: 'PDF Finding Aid',
    oral_histories: 'Oral history',
  };
  // The key of the source a row is from: its section's. A page of one source
  // has no sections, but that source is the one ticked in the filters (as the
  // page came, not as it's being changed). In a list of several, each row's tag
  // is its source's name there.
  const sourceOf = (row) => {
    const section = row.closest('[data-pf-index-source]');
    if (section) {
      return section.dataset.pfIndexSource;
    }
    const inputs = [...(row.closest('[data-pf-index]')?.querySelectorAll('[data-pf-index-form] input[name="source[]"]') || [])];
    const ticked = inputs.filter((input) => input.defaultChecked);
    if (ticked.length === 1) {
      return ticked[0].value;
    }
    const tag = words(row.querySelector('.pf-index-row__type'));
    return tag && inputs.find((input) => words(input.closest('.pf-index__option')?.querySelector('.pf-index__option-label')) === tag)?.value;
  };
  // A citation with the source its row is under, or the one it was first
  // chosen from (held, its citation then). Only this list reads it.
  const sourced = (row, cite, held = '') => {
    const from = (held && read(held).one('pf.from')) || sourceOf(row);
    return SOURCES[from] ? `${cite}&pf.from=${from}` : cite;
  };
  // Its tag, or nothing for one kept before sources were.
  const sourceTag = (cite) => {
    const { one } = read(cite);
    const source = SOURCES[one('pf.from')] || SOURCES[`${one('pf.kind')}s`];
    return source ? [make('span', 'pf-index-source-tag', Drupal.t(source))] : [];
  };

  // A row's record as it stands: where it's held arrives after the row.
  const recordOf = (row, plain, held) => {
    const cite = sourced(row, plain, held);
    const place = row.querySelector('.pf-index-row__where, .pf-index-row__holdings .pf-index-row__status, .pf-index-row__open--online .pf-index-row__status');
    const where = place ? place.textContent.replace(/\s+/g, ' ').trim() : '';
    const drawer = drawerOf(row);
    return { cite, where, drawer, seen: where || drawer ? Date.now() : 0 };
  };

  const citable = (root) => [...root.querySelectorAll(Drupal.palefireCites.selector)]
    .map((span) => ({ cite: span.title, row: span.closest('.pf-index-row') }))
    .filter(({ row }) => row);

  // Bar. ----------------------------------------------------------------------

  const bars = new WeakMap();

  const makeBar = (root) => {
    const bar = make('div', 'pf-index-chosen');
    bar.setAttribute('role', 'region');
    bar.setAttribute('aria-label', Drupal.t('Your list'));
    bar.hidden = true;

    const panel = make('div', 'pf-index-chosen__panel');
    panel.id = 'pf-index-chosen-list';
    panel.hidden = true;
    const list = make('ol', 'pf-index-chosen__list');
    list.setAttribute('role', 'list');
    // Name this list: its field beside it once ticked.
    const naming = make('div', 'pf-index-chosen__naming');
    const namable = make('label', 'pf-index-chosen__keep');
    const namerOn = make('input');
    namerOn.type = 'checkbox';
    namerOn.setAttribute('aria-expanded', 'false');
    namable.append(namerOn, make('span', 'pf-index-chosen__keep-name', Drupal.t('Name this list')));
    const namer = make('input', 'pf-index-chosen__name');
    namer.type = 'text';
    namer.maxLength = NAME_MAX;
    namer.autocomplete = 'off';
    namer.placeholder = Drupal.t('List name');
    namer.setAttribute('aria-label', Drupal.t('List name'));
    namer.hidden = true;
    naming.append(namable, namer);
    const rename = (to) => {
      name = tidy(to);
      keep(true);
      callList(bars.get(root));
      readyLink(bars.get(root));
    };
    namer.addEventListener('input', () => rename(namer.value));
    // Unticked, the list has no name, so nothing carries one out of sight. The
    // words stay in the field, for ticking it again.
    namerOn.addEventListener('change', () => {
      nameField(bars.get(root));
      rename(namerOn.checked ? namer.value : '');
    });
    panel.append(list, naming);

    const keeping = make('label', 'pf-index-chosen__keep');
    const keeper = make('input');
    keeper.type = 'checkbox';
    keeper.setAttribute('aria-describedby', 'pf-index-chosen-keep');
    const about = make('span', 'pf-index-chosen__keep-about', Drupal.t('For @count days. Leave this off on a library or shared computer.', { '@count': DAYS }));
    about.id = 'pf-index-chosen-keep';
    const says = make('span');
    says.append(make('span', 'pf-index-chosen__keep-name', Drupal.t('Keep this list on this device')));
    keeping.append(keeper, says);
    // Beside the label, not in it, so it's read once, as a description.
    const keepRow = make('div', 'pf-index-chosen__keep-row');
    keepRow.append(keeping, about);
    panel.append(keepRow);
    keeper.addEventListener('change', () => {
      if (keeper.checked) {
        until = Date.now();
        keep(true);
        Drupal.announce(until ? Drupal.t('List kept on this device') : Drupal.t('This browser can’t keep the list'));
      }
      else {
        until = 0;
        try {
          window.localStorage.removeItem(KEPT);
        }
        catch (error) {
          // Nothing was kept.
        }
        keep();
        Drupal.announce(Drupal.t('List kept until this tab closes'));
      }
      show();
    });

    const line = make('div', 'pf-index-chosen__line');
    const count = make('button', 'pf-index-chosen__count');
    count.type = 'button';
    count.setAttribute('aria-expanded', 'false');
    count.setAttribute('aria-controls', panel.id);
    const number = make('span');
    // What was just added, for a moment, in place of the count. The button is
    // still called by its count, and the announcement says the rest.
    const added = make('span', 'pf-index-chosen__added');
    added.setAttribute('aria-hidden', 'true');
    // Fewer words on a phone, here and on Export.
    const whose = make('span', 'pf-index-chosen__long');
    count.append(number, whose, make('span', 'pf-index-chosen__short', Drupal.t('in list')), added);
    count.insertAdjacentHTML('beforeend', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 15 6-6 6 6"/></svg>');

    // Its duotone (search-icons.html.twig), or nothing where there is none.
    const withIcon = (button, name) => {
      const icon = root.querySelector('[data-pf-index-icons]')?.content.querySelector(`[data-icon="${name}"]`);
      if (icon?.firstElementChild) {
        button.prepend(icon.cloneNode(true));
      }
      return button;
    };
    const action = (text, className, run) => {
      const button = make('button', `pf-index-chosen__action ${className}`, text);
      button.type = 'button';
      button.addEventListener('click', run);
      return button;
    };
    let folding = null;
    const open = (state) => {
      folding?.cancel();
      folding = null;
      count.setAttribute('aria-expanded', String(state));
      panel.hidden = !state;
    };
    count.addEventListener('click', () => {
      meet();
      sayAdded(bars.get(root));
      open(panel.hidden);
    });
    // As open(false), but seen to go: nobody pressed anything.
    const fold = () => {
      open(false);
      if (!still() && panel.animate) {
        panel.hidden = false;
        folding = panel.animate([{ height: `${panel.offsetHeight}px`, opacity: 1 }, { height: 0, opacity: 0 }], { duration: 200, easing: 'ease-in' });
        folding.onfinish = () => open(false);
      }
    };
    // Copy link to list: beside Print where there's room, or else in the list.
    const links = ['line', 'panel'].map((place) => Drupal.palefireCites.shareButton({
      url: () => link,
      words: Drupal.t('Copy link to list'),
      shareWords: Drupal.t('Share list'),
      className: `pf-index-chosen__action pf-index-chosen__link pf-index-chosen__link--${place} pf-index-list__share`,
      // Its labels in a cell of their own, the icon before them.
      icon: () => '',
    })).filter(Boolean).map((button) => withIcon(button, 'link'));
    const full = make('span', 'pf-index-chosen__full', Drupal.t('A link to a list holds up to @count results.', { '@count': LINK_MAX }));
    full.hidden = true;
    const ways = make('div', 'pf-index-chosen__ways');
    ways.append(...links.slice(1));
    if (links.length) {
      keepRow.append(full);
    }
    keepRow.append(ways);
    // The count's arrow alone wasn't a clear enough way out.
    ways.append(action(Drupal.t('Hide'), 'pf-index-chosen__hide', () => {
      open(false);
      count.focus();
    }));
    bar.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && !panel.hidden) {
        open(false);
        count.focus();
      }
    });

    const save = action('', 'pf-index-chosen__export', () => {
      Drupal.palefireCites.save(cites(), name || 'list');
    });
    save.append(make('span', 'pf-index-chosen__long', Drupal.t('Export citations (.ris)')), make('span', 'pf-index-chosen__short', Drupal.t('Export .ris')));
    line.append(count, withIcon(save, 'export'));
    if (typeof window.print === 'function') {
      line.append(withIcon(action(Drupal.t('Print'), 'pf-index-chosen__print', print), 'print'));
    }
    line.append(...links.slice(0, 1));
    line.append(withIcon(action(Drupal.t('Clear'), 'pf-index-chosen__clear', () => {
      chosen.clear();
      open(false);
      keep(true);
      show();
      Drupal.palefireCites.changed();
      // The bar is gone, and focus with it: to the results.
      root.querySelector('[data-pf-index-main]')?.focus({ preventScroll: true });
      Drupal.announce(Drupal.t('List cleared'));
    }), 'clear'));
    bar.append(panel, line);
    root.append(bar);
    const parts = { bar, panel, fold, added, list, number, open, keeper, count, links, full, namer, namerOn, whose };
    bars.set(root, parts);
    return parts;
  };

  // Less motion, by the device's setting or the site's.
  const still = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.classList.contains('pf-a11y-motion');

  let met = false;
  try {
    met = Boolean(window.sessionStorage.getItem(MET));
  }
  catch (error) {
    // Known for this page only.
  }
  const meet = () => {
    met = true;
    try {
      window.sessionStorage.setItem(MET, '1');
    }
    catch (error) {
      // As above.
    }
  };

  // The list open by itself, until the page is scrolled or focus goes on
  // elsewhere; or for good, once anything in the bar is used. at: the control
  // that added the result, kept in sight above it.
  const introduce = ({ bar, open, fold }, at) => {
    meet();
    open(true);
    const from = window.scrollY;
    const under = at.getBoundingClientRect().bottom + 16 - (window.innerHeight - bar.offsetHeight);
    const to = from + Math.max(0, under);
    if (under > 0) {
      window.scrollBy({ top: under, behavior: still() ? 'instant' : 'smooth' });
    }
    const left = new AbortController();
    const { signal } = left;
    const leave = () => {
      left.abort();
      fold();
    };
    ['pointerdown', 'focusin', 'keydown', 'click'].forEach((type) => bar.addEventListener(type, () => left.abort(), { signal }));
    window.addEventListener('scroll', () => {
      if (window.scrollY < from - FOLD_PX || window.scrollY > to + FOLD_PX) {
        leave();
      }
    }, { signal, passive: true });
    document.addEventListener('focusin', ({ target }) => {
      if (!bar.contains(target) && !at.contains(target)) {
        leave();
      }
    }, { signal });
    document.addEventListener('keydown', ({ key, target }) => {
      if (key === 'Escape' && !bar.contains(target)) {
        leave();
      }
    }, { signal });
  };

  // "Added: Green Lantern" in the bar for a moment ("Added" on a phone).
  // Without a title, the count is back.
  let addedTimer;
  const sayAdded = ({ added, count }, title = '') => {
    window.clearTimeout(addedTimer);
    count.classList.toggle('is-adding', Boolean(title));
    if (!title) {
      added.replaceChildren();
      return;
    }
    const long = make('span', 'pf-index-chosen__long');
    const [before, after = ''] = Drupal.t('Added: [title]').split('[title]');
    long.append(before, make('span', 'pf-index-chosen__called', title), after);
    added.replaceChildren(long, make('span', 'pf-index-chosen__short', Drupal.t('Added')));
    addedTimer = window.setTimeout(() => sayAdded({ added, count }), ADDED_MS);
  };

  const nameField = ({ namer, namerOn }) => {
    namer.hidden = !namerOn.checked;
    namerOn.setAttribute('aria-expanded', String(namerOn.checked));
  };

  // "on your list", or "on your Louisiana history list" once it's named (a name
  // that ends in "list" isn't given another). A long name is cut short.
  const callList = ({ whose }) => {
    const called = name.replace(/\s+list$/i, '');
    if (!called) {
      whose.textContent = Drupal.t('on your list');
      return;
    }
    const [before, after = ''] = Drupal.t('on your [name] list').split('[name]');
    whose.replaceChildren(before, make('span', 'pf-index-chosen__called', called), after);
  };

  const cites = () => [...chosen.values()].map(({ cite }) => cite);

  // What the list shows, in order, to tell when it has to be drawn again.
  const drawn = () => JSON.stringify([...chosen].map(([key, { cite }]) => [key, read(cite).one('pf.from')]));
  // Each item's record, by its key.
  const keyFor = new WeakMap();

  // The records in the order their items now stand. The items are already
  // right, so they aren't drawn again and focus stays.
  const reordered = (list, item) => {
    const items = [...list.children];
    chosen = new Map(items.map((entry) => [keyFor.get(entry), chosen.get(keyFor.get(entry))]));
    list.dataset.keys = drawn();
    firstUp(list);
    keep(true);
    show();
    Drupal.announce(Drupal.t('@title moved to position @place of @total.', { '@title': words(item.querySelector('.pf-index-chosen__title')), '@place': items.indexOf(item) + 1, '@total': items.length }));
  };
  const firstUp = (list) => [...list.children].forEach((item, index) => {
    item.querySelector('.pf-index-chosen__up').setAttribute('aria-disabled', String(index === 0));
  });

  // How near the list's edge a drag scrolls it, and how far a frame.
  const EDGE_PX = 28;
  const EDGE_STEP = 6;
  const drag = (list, item, grip, event) => {
    event.preventDefault();
    grip.setPointerCapture(event.pointerId);
    item.classList.add('is-dragging');
    const start = [...list.children].indexOf(item);
    let y = event.clientY;
    // From the handle to the item's middle: on a phone it's above it.
    const box = item.getBoundingClientRect();
    const toMiddle = box.top + box.height / 2 - y;
    let frame = 0;
    // Moves the items around it: an element that's moved itself loses the
    // pointer, and the drag would end there.
    const place = () => {
      const all = [...list.children];
      const others = all.filter((other) => other !== item);
      const next = others.findIndex((other) => {
        // Where it rests, not where its slide has it.
        const top = list.getBoundingClientRect().top + other.offsetTop - list.offsetTop - list.scrollTop;
        return y + toMiddle < top + other.offsetHeight / 2;
      });
      const from = all.indexOf(item);
      const to = next === -1 ? others.length : next;
      if (to < from) {
        Drupal.palefireCites.slide(others, () => item.after(...all.slice(to, from)));
      }
      else if (to > from) {
        Drupal.palefireCites.slide(others, () => item.before(...all.slice(from + 1, to + 1)));
      }
    };
    const scroll = () => {
      const { top, bottom } = list.getBoundingClientRect();
      const before = list.scrollTop;
      if (y < top + EDGE_PX) {
        list.scrollTop -= EDGE_STEP;
      }
      else if (y > bottom - EDGE_PX) {
        list.scrollTop += EDGE_STEP;
      }
      if (list.scrollTop !== before) {
        place();
      }
      frame = window.requestAnimationFrame(scroll);
    };
    const move = (moved) => {
      y = moved.clientY;
      place();
    };
    const left = new AbortController();
    const end = () => {
      left.abort();
      window.cancelAnimationFrame(frame);
      item.classList.remove('is-dragging');
      // Another tab can have drawn the list anew meanwhile.
      if (item.isConnected && [...list.children].indexOf(item) !== start) {
        reordered(list, item);
      }
    };
    grip.addEventListener('pointermove', move, { signal: left.signal });
    ['pointerup', 'pointercancel', 'lostpointercapture'].forEach((type) => grip.addEventListener(type, end, { signal: left.signal }));
    frame = window.requestAnimationFrame(scroll);
  };

  // An item's handle, for a mouse or finger, and its Move up, which does the
  // same with one press or key: as the Source filters have (index-search.js).
  const movers = (list, item, title) => {
    const up = make('button', 'pf-index-chosen__up');
    up.type = 'button';
    up.setAttribute('aria-label', Drupal.t('Move @title up', { '@title': title }));
    up.innerHTML = Drupal.palefireCites.icon('M12 19V5M6 11l6-6 6 6');
    up.addEventListener('click', () => {
      if (up.getAttribute('aria-disabled') === 'true') {
        return;
      }
      Drupal.palefireCites.slide([...list.children], () => item.after(item.previousElementSibling));
      reordered(list, item);
      item.scrollIntoView({ block: 'nearest' });
    });
    const grip = make('span', 'pf-index-chosen__grip');
    grip.setAttribute('aria-hidden', 'true');
    grip.title = Drupal.t('Drag to reorder');
    grip.innerHTML = Drupal.palefireCites.icon('M9 6h.01M15 6h.01M9 12h.01M15 12h.01M9 18h.01M15 18h.01');
    grip.addEventListener('pointerdown', (event) => {
      if (event.button === 0) {
        drag(list, item, grip, event);
      }
    });
    const both = make('span', 'pf-index-chosen__movers');
    both.append(up, grip);
    return both;
  };

  const fillList = ({ list, open }) => {
    // Drawn again only when it differs, so focus in it stays.
    const keys = drawn();
    if (list.dataset.keys === keys) {
      return;
    }
    list.dataset.keys = keys;
    list.replaceChildren(...[...chosen].map(([key, { cite }]) => {
      const { title } = read(cite);
      const item = make('li');
      const remove = make('button', 'pf-index-chosen__remove', Drupal.t('Remove'));
      remove.type = 'button';
      remove.append(make('span', 'visually-hidden', `: ${title}`));
      remove.addEventListener('click', () => {
        const at = [...list.children].indexOf(item);
        chosen.delete(key);
        keep(true);
        show();
        Drupal.palefireCites.changed();
        // Focus to the next Remove, or the last, or the count.
        const rest = list.querySelectorAll('.pf-index-chosen__remove');
        if (rest.length) {
          rest[Math.min(at, rest.length - 1)].focus();
        }
        else {
          open(false);
          document.querySelector('[data-pf-index-main]')?.focus({ preventScroll: true });
        }
        Drupal.announce(Drupal.formatPlural(chosen.size, '1 result on your list', '@count results on your list'));
      });
      item.append(make('span', 'pf-index-chosen__title', title), ...sourceTag(cite), remove, movers(list, item, title));
      keyFor.set(item, key);
      return item;
    }));
    firstUp(list);
  };

  // Links to a list. ----------------------------------------------------------

  // The list's name and citations, a line each, squeezed into the address
  // after #list=1. (1 is this form of it). Made whenever the list changes, not
  // on the click: some browsers only let a click copy what's already there.
  let link = '';
  let linkFor = '';
  const readyLink = async ({ links, full }) => {
    const text = chosen.size ? [encodeURIComponent(name), ...cites()].join('\n') : '';
    const fits = chosen.size <= LINK_MAX;
    full.hidden = fits;
    if (text !== linkFor) {
      linkFor = text;
      link = '';
      if (fits && text && typeof CompressionStream === 'function') {
        try {
          const squeezed = new Blob([text]).stream().pipeThrough(new CompressionStream('deflate-raw'));
          const bytes = new Uint8Array(await new Response(squeezed).arrayBuffer());
          const packed = btoa(String.fromCharCode(...bytes)).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
          // The list may have changed meanwhile.
          if (linkFor === text) {
            link = `${window.location.origin}${window.location.pathname}#list=1.${packed}`;
          }
        }
        catch (error) {
          // No link this time: the buttons stay out.
        }
      }
    }
    links.forEach((button) => {
      button.hidden = !link;
    });
  };

  // Anyone can write a link, so nothing in one is taken on trust: only the
  // keys a citation uses, shown as text, and only addresses results here have.
  const KEYS = /^(ctx_ver|rft_val_fmt|rft_id|rfr_id|rft\.[a-z]+|pf\.(call|kind|from))$/i;
  const HOSTS = ['lsu.edu', 'lsu.ent.sirsi.net', 'doi.org', 'ebscohost.com', 'ebsco.com', 'louisianadigitallibrary.org'];
  const known = (address) => {
    try {
      const { protocol, hostname, username, pathname } = new URL(address);
      const at = (hosts) => hosts.some((host) => hostname === host || hostname.endsWith(`.${host}`));
      if (!/^https?:$/.test(protocol) || username) {
        return false;
      }
      // The library's proxy sends on to whatever address follows.
      if (hostname === 'libezp.lib.lsu.edu') {
        const [, next = ''] = address.match(/[?&]q?url=(.+)$/i) || [];
        const to = new URL(/^https?%3a/i.test(next) ? decodeURIComponent(next) : next);
        return pathname === '/login' && /^https?:$/.test(to.protocol) && !to.username
          && ['ebscohost.com', 'ebsco.com'].some((host) => to.hostname === host || to.hostname.endsWith(`.${host}`));
      }
      return hostname === window.location.hostname || at(HOSTS);
    }
    catch (error) {
      return false;
    }
  };
  const cleaned = (cite) => {
    try {
      const pairs = Drupal.palefireCites.pairs(cite)
        .filter(([key, value]) => KEYS.test(key) && value && (key !== 'rft_id' || !/^https?:/i.test(value) || known(value)))
        .filter(([key, value]) => key !== 'rft_id' || /^(https?:|info:doi\/)/i.test(value));
      const clean = pairs.map(([key, value]) => `${key}=${encodeURIComponent(value)}`).join('&');
      return cite.length < 8000 && read(clean).title ? clean : '';
    }
    catch (error) {
      return '';
    }
  };

  // What an address carries: { called, shared }, its name and citations. None
  // when they can't be read.
  const listIn = async (hash) => {
    const [, packed] = hash.match(/^#list=1\.([\w-]+)$/) || [];
    const none = { called: '', shared: [] };
    if (!packed) {
      return none;
    }
    try {
      const bytes = Uint8Array.from(atob(packed.replace(/-/g, '+').replace(/_/g, '/')), (letter) => letter.charCodeAt(0));
      const reader = new Blob([bytes]).stream().pipeThrough(new DecompressionStream('deflate-raw')).getReader();
      const decoder = new TextDecoder();
      let text = '';
      for (let part = await reader.read(); !part.done; part = await reader.read()) {
        text += decoder.decode(part.value, { stream: true });
        if (text.length > LINK_MAX * 8000) {
          reader.cancel();
          return none;
        }
      }
      const [called, ...lines] = text.split('\n');
      return { called: tidy(decodeURIComponent(called)), shared: [...new Set(lines.slice(0, LINK_MAX).map(cleaned).filter(Boolean))] };
    }
    catch (error) {
      // Cut short on its way, or never a list.
      return none;
    }
  };

  // A list someone shared, over the results: what's in it, then Add to your
  // list or Dismiss. Never added unasked.
  const showShared = async () => {
    const root = document.querySelector('[data-pf-index]');
    const main = root?.querySelector('[data-pf-index-main]');
    const { hash } = window.location;
    if (!main || root.dataset.pfIndexShared === hash || !hash.startsWith('#list=')) {
      return;
    }
    root.dataset.pfIndexShared = hash;
    const { called, shared } = await listIn(hash);
    root.querySelector('.pf-index-shared')?.remove();

    const box = make('section', 'pf-index-shared');
    box.setAttribute('aria-labelledby', 'pf-index-shared-title');
    const title = make('h2', 'pf-index-shared__title', shared.length ? Drupal.t('A list shared with you') : Drupal.t('This link’s list can’t be read'));
    title.id = 'pf-index-shared-title';
    const about = shared.length
      ? `${Drupal.formatPlural(shared.length, '1 result', '@count results')}. ${Drupal.t('Whoever sent the link made this list. The Libraries haven’t checked it.')}`
      : Drupal.t('It may have been cut short on its way. Ask for it again.');
    box.append(title, ...(called && shared.length ? [make('p', 'pf-index-shared__called', called)] : []), make('p', 'pf-index-shared__about', about));

    if (shared.length) {
      const list = make('ol', 'pf-index-shared__list');
      list.setAttribute('role', 'list');
      list.append(...shared.map((cite) => {
        const { all, one, title: work, url } = read(cite);
        const item = make('li');
        const words = make(url ? 'a' : 'span', 'pf-index-shared__name', work);
        if (url) {
          words.href = url;
        }
        const by = [[...all('rft.au'), ...all('rft.aucorp')][0], one('rft.date')].filter(Boolean).join(' · ');
        item.append(words, ...sourceTag(cite), ...(by ? [make('span', 'pf-index-shared__by', by)] : []));
        return item;
      }));
      box.append(list);
    }

    // Done with either way: out of the page and its address.
    const finish = (focus) => {
      box.remove();
      delete root.dataset.pfIndexShared;
      window.history.replaceState(window.history.state, '', window.location.pathname + window.location.search);
      focus?.focus({ preventScroll: true });
    };
    const ways = make('div', 'pf-index-shared__ways');
    if (shared.length) {
      const add = make('button', 'pf-index-shared__add', Drupal.t('Add to your list'));
      add.type = 'button';
      add.addEventListener('click', () => {
        // Its name too, unless there's a list here already.
        name = chosen.size ? name : called;
        shared.forEach((cite) => {
          const key = keyOf(cite);
          // One already there knows more: where it is, and its drawer.
          if (!chosen.has(key)) {
            chosen.set(key, { cite, where: '', drawer: null, seen: 0 });
          }
        });
        keep(true);
        show();
        Drupal.palefireCites.changed();
        finish(bars.get(root)?.count);
        Drupal.announce(Drupal.formatPlural(chosen.size, '1 result on your list', '@count results on your list'));
      });
      ways.append(add);
    }
    const dismiss = make('button', 'pf-index-shared__dismiss', Drupal.t('Dismiss'));
    dismiss.type = 'button';
    dismiss.addEventListener('click', () => finish(main));
    ways.append(dismiss);
    box.append(ways);
    main.before(box);
    Drupal.announce(title.textContent);
  };

  // The page as the choice stands: checkboxes, bar, and the Export citations
  // card's button (index-search.js).
  const show = () => {
    const root = document.querySelector('[data-pf-index]');
    document.documentElement.classList.toggle('pf-index-has-chosen', Boolean(root) && chosen.size > 0);
    if (!root) {
      return;
    }
    citable(root).forEach(({ cite, row }) => {
      const input = row.querySelector('[data-pf-index-choose]');
      if (input) {
        input.checked = chosen.has(keyOf(cite));
      }
    });
    if (!chosen.size && !bars.has(root)) {
      return;
    }
    const parts = bars.get(root) || makeBar(root);
    parts.bar.hidden = !chosen.size;
    if (!chosen.size) {
      parts.open(false);
      sayAdded(parts);
    }
    parts.number.textContent = chosen.size;
    parts.keeper.checked = until > 0;
    // A name from a shared link, another tab or an earlier page shows its
    // field; an emptied list starts again without one. Never changed under
    // the visitor's typing.
    if (document.activeElement !== parts.namer && (name || !chosen.size)) {
      parts.namer.value = name;
      parts.namerOn.checked = !!name;
      nameField(parts);
    }
    callList(parts);
    fillList(parts);
    readyLink(parts);
  };

  const addCheckbox = (row) => {
    const label = make('label', 'pf-index-row__choose');
    const input = make('input');
    input.type = 'checkbox';
    input.setAttribute('data-pf-index-choose', '');
    const name = read(row.querySelector(Drupal.palefireCites.selector).title).title;
    // Add to list, or On your list once it is: the one that shows is the one
    // read out, with the title after it.
    const says = make('span', 'pf-index-row__choose-words');
    says.append(make('span', 'pf-index-row__choose-off', Drupal.t('Add to list')), make('span', 'pf-index-row__choose-on', Drupal.t('On your list')));
    label.append(input);
    label.insertAdjacentHTML('beforeend', '<svg viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 4h10v16l-5-4-5 4z"/></svg>');
    label.append(says, make('span', 'visually-hidden', ` ${name}`));
    input.addEventListener('change', () => {
      // Read now: the holdings may have added to it since.
      const { title: cite } = row.querySelector(Drupal.palefireCites.selector);
      if (input.checked) {
        chosen.set(keyOf(cite), recordOf(row, cite));
      }
      else {
        chosen.delete(keyOf(cite));
      }
      keep(true);
      show();
      Drupal.palefireCites.changed();
      Drupal.announce(Drupal.formatPlural(chosen.size, '1 result on your list', '@count results on your list'));
      const parts = bars.get(document.querySelector('[data-pf-index]'));
      if (input.checked && !met) {
        introduce(parts, label);
      }
      else if (parts) {
        sayAdded(parts, input.checked && parts.panel.hidden ? name : '');
      }
    });
    row.querySelector('.pf-index-row__text')?.prepend(label);
  };

  // Rows came, went or learned more: new ones get a checkbox, and a chosen
  // record takes what its row now knows.
  const refresh = () => {
    const root = document.querySelector('[data-pf-index]');
    if (root) {
      citable(root).forEach(({ cite, row }) => {
        once('pf-index-choose', row).forEach(addCheckbox);
        const key = keyOf(cite);
        if (chosen.has(key)) {
          const held = chosen.get(key);
          const now = recordOf(row, cite, held.cite);
          chosen.set(key, now.seen ? now : { ...held, cite: now.cite });
          // Copy numbers usually wait for the drawer to open.
          Drupal.palefireCites.askCopies(row.querySelector('details[data-pf-index-copies]'));
        }
      });
      keep();
    }
    show();
  };

  // Print. --------------------------------------------------------------------

  const TYPES = {
    __proto__: null,
    article: 'Journal article',
    book: 'Book',
    bookitem: 'Book chapter',
    proceeding: 'Conference paper',
    report: 'Report',
    thesis: 'Thesis or dissertation',
    magazineArticle: 'Magazine article',
    newspaperArticle: 'News article',
    manuscript: 'Archive or manuscript',
    interview: 'Oral history interview',
    map: 'Map',
    artwork: 'Image',
    audioRecording: 'Audio recording',
    videoRecording: 'Video',
    // pf.kind, for web pages.
    guide: 'Research guide',
    database: 'Database',
    webpage: 'Web page',
  };

  const moment = (time) => new Date(time).toLocaleString(document.documentElement.lang || 'en-US', { dateStyle: 'long', timeStyle: 'short' });

  // A drawer on paper: each library with a table of its copies, then About
  // this item. said: the About groups the lines above already give.
  const printedDrawer = (item, { places, about, classes }, seen, said) => {
    if (places.length) {
      item.append(make('h3', '', Drupal.t('Copies, checked @time', { '@time': moment(seen) })));
    }
    places.forEach((place) => {
      const part = make('div', 'pf-index-print__place');
      const head = make('p');
      head.append(make('strong', '', place.name), place.detail ? ` · ${place.detail}` : '');
      part.append(head);
      if (place.note) {
        part.append(make('p', '', place.note));
      }
      if (place.has.length) {
        const has = make('p');
        has.append(make('strong', '', `${Drupal.t('LSU has')}: `), place.has.join('; '));
        part.append(has);
      }
      // Only the columns that say something, the widest for what varies most.
      const numbered = place.copies.some(({ copy }) => copy);
      const filled = place.copies.some(({ contents }) => contents.length);
      const table = make('table');
      const row = ([call, contents, copy, status], tag) => {
        const line = make('tr');
        const cells = [call, ...(filled ? [contents] : []), ...(numbered ? [copy] : []), status];
        cells.forEach((cell, index) => {
          const box = make(tag, index === (filled ? 1 : 0) ? 'pf-index-print__wide' : '', cell);
          if (tag === 'th') {
            box.scope = 'col';
          }
          line.append(box);
        });
        return line;
      };
      const top = make('thead');
      top.append(row([place.label, Drupal.t('Contents'), Drupal.t('Copy'), Drupal.t('Status')], 'th'));
      const body = make('tbody');
      place.copies.forEach(({ call, contents, copy, status }) => {
        body.append(row([call, contents.join('; '), copy, status], 'td'));
      });
      table.append(top, body);
      part.append(table);
      if (place.more) {
        part.append(make('p', '', place.more));
      }
      item.append(part);
    });

    if (classes.length) {
      item.append(make('h3', '', Drupal.t('Used in')));
      classes.forEach((entry) => item.append(make('p', '', entry.map(([name, value]) => `${name}: ${value}`).join(' · '))));
    }

    const rest = about.filter(({ key, items }) => items.length && !said.includes(key));
    if (rest.length) {
      item.append(make('h3', '', Drupal.t('About this item')));
      rest.forEach(({ label, items }) => {
        const line = make('p');
        line.append(make('strong', '', `${label}: `), items.join('; '));
        item.append(line);
      });
    }
  };

  const printed = ({ cite, where, drawer, seen }) => {
    const { all, one, title, url } = read(cite);
    const thesis = one('rft_val_fmt').endsWith(':dissertation');
    const type = thesis ? 'thesis' : one('rft.genre', 'rft.type');
    const item = make('li');
    const kind = TYPES[one('pf.kind')] || TYPES[type];
    if (kind) {
      item.append(make('p', 'pf-index-print__type', Drupal.t(kind)));
    }
    item.append(make('h2', '', title));

    const volume = [one('rft.volume'), one('rft.issue') && `(${one('rft.issue')})`].join('');
    const container = type === 'bookitem' || type === 'proceeding' ? one('rft.btitle') : one('rft.jtitle', 'rft.source');
    const source = [
      [container, volume].filter(Boolean).join(' '),
      one('rft.pages') && Drupal.t('p. @pages', { '@pages': one('rft.pages') }),
      one('rft.edition'),
      [one('rft.place'), one('rft.pub', 'rft.inst')].filter(Boolean).join(': '),
      one('rft.date'),
    ].filter(Boolean).join(', ');
    const facts = [
      ['', [...all('rft.au'), ...all('rft.aucorp')].join('; ')],
      ['', source],
      [Drupal.t('Interviewer'), type === 'interview' ? all('rft.contributor').join('; ') : ''],
      [Drupal.t('Series'), one('rft.series')],
      [Drupal.t('Call number'), one('pf.call')],
      // The drawer says it copy by copy.
      [Drupal.t('Location'), where && !drawer?.places.length && `${where} (${Drupal.t('checked @time', { '@time': moment(seen) })})`],
      [Drupal.t('Link'), url],
    ];
    facts.filter(([, value]) => value).forEach(([name, value]) => {
      const line = make('p');
      if (name) {
        line.append(make('strong', '', `${name}: `));
      }
      line.append(value);
      item.append(line);
    });
    if (drawer) {
      printedDrawer(item, drawer, seen, [one('rft.pub') && 'published', one('rft.edition') && 'edition'].filter(Boolean));
    }
    return item;
  };

  // A page of its own beside the site's, which the print styles hide while it
  // prints. Gone once the dialog closes.
  const print = () => {
    document.querySelector('.pf-index-print')?.remove();
    const page = make('section', 'pf-index-print');
    page.append(
      make('p', 'pf-index-print__from', Drupal.t('LSU Libraries')),
      make('h1', '', name || Drupal.t('Your list')),
      make('p', 'pf-index-print__when', `${Drupal.formatPlural(chosen.size, '1 record', '@count records')}, ${moment(Date.now())}`),
    );
    const list = make('ol');
    list.append(...[...chosen.values()].map(printed));
    page.append(list);
    document.body.append(page);
    document.documentElement.classList.add('pf-index-printing');

    // The title names the file when it's saved as a PDF.
    const title = document.title;
    document.title = `${Drupal.t('LSU Libraries')} ${name || Drupal.t('list')} ${Drupal.palefireCites.stamp()}`;
    window.addEventListener('afterprint', () => {
      document.title = title;
      // A moment later: some phones say it's over before they've read the page.
      window.setTimeout(() => {
        document.documentElement.classList.remove('pf-index-printing');
        page.remove();
      }, 1000);
    }, { once: true });
    window.print();
  };

  // What's chosen, for the Export citations card: [] for none.
  // title(): what its file is called.
  Drupal.palefireChosen = Object.assign(() => cites(), { title: () => name || 'list' });

  Drupal.behaviors.palefireIndexSelect = {
    attach() {
      once('pf-index-select', 'html').forEach(() => {
        document.addEventListener('pf-index-cites', refresh);
        window.addEventListener('hashchange', showShared);
        // The kept list as another tab left it. Emptied, it was cleared there;
        // gone, it was turned off there, and this tab keeps what it has.
        const follow = (words) => {
          const kept = keptFrom(words);
          if (!until && !kept?.items.length) {
            return;
          }
          if (kept) {
            // A tab with a list of its own adds it.
            chosen = new Map([...kept.items, ...(until ? [] : chosen)]);
            name = tidy(kept.name) || (until ? '' : name);
          }
          until = kept?.items.length ? kept.until : 0;
          keep();
          show();
          Drupal.palefireCites.changed();
        };
        window.addEventListener('storage', ({ key, newValue }) => {
          if (key === KEPT) {
            follow(newValue);
          }
        });
        // A page brought back whole by the Back button heard none of that.
        window.addEventListener('pageshow', ({ persisted }) => {
          if (persisted) {
            try {
              follow(window.localStorage.getItem(KEPT));
            }
            catch (error) {
              // Storage blocked: nothing to follow.
            }
          }
        });
      });
      showShared();
    },
    detach(context, settings, trigger) {
      // Leaving the Index (Swup): the bar goes with the page, and the room
      // kept for it.
      if (trigger === 'unload' && context === document) {
        document.documentElement.classList.remove('pf-index-has-chosen');
      }
    },
  };
})(Drupal, once);

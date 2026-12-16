/**
 * @file
 * Choosing results on Combined Search (/v2/search), to export or print.
 *
 * - Each result that can be cited (index-search.js's COinS spans) gets a
 *   checkbox, dressed as Select with the row buttons' plus. With any chosen, a bar at the foot of the window says how many,
 *   with Export (a RIS file), Print and Clear. With none, Export citations
 *   takes every result shown, as before.
 * - The choice is kept for this tab (sessionStorage), so it carries from one
 *   search to the next and is gone when the tab closes: many visitors share a
 *   library computer. Nothing is sent anywhere.
 * - The count opens the list of what's chosen, each with Remove, since some
 *   may be from an earlier search.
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

  // Chosen records by key: { cite, where, drawer, seen }. drawer: drawerOf().
  // seen: when where and the drawer were read.
  let chosen = new Map();
  try {
    chosen = new Map(JSON.parse(window.sessionStorage.getItem(KEY)) || []);
  }
  catch (error) {
    // Storage blocked or unreadable: kept for this page only.
  }
  const keep = () => {
    try {
      if (chosen.size) {
        window.sessionStorage.setItem(KEY, JSON.stringify([...chosen]));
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

  // A row's record as it stands: where it's held arrives after the row.
  const recordOf = (row, cite) => {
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
    bar.setAttribute('aria-label', Drupal.t('Selected results'));
    bar.hidden = true;

    const list = make('ul', 'pf-index-chosen__list');
    list.id = 'pf-index-chosen-list';
    list.setAttribute('role', 'list');
    list.hidden = true;

    const line = make('div', 'pf-index-chosen__line');
    const count = make('button', 'pf-index-chosen__count');
    count.type = 'button';
    count.setAttribute('aria-expanded', 'false');
    count.setAttribute('aria-controls', list.id);
    const number = make('span');
    count.append(number);
    count.insertAdjacentHTML('beforeend', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 15 6-6 6 6"/></svg>');

    const action = (text, className, run) => {
      const button = make('button', `pf-index-chosen__action ${className}`, text);
      button.type = 'button';
      button.addEventListener('click', run);
      return button;
    };
    const open = (state) => {
      count.setAttribute('aria-expanded', String(state));
      list.hidden = !state;
    };
    count.addEventListener('click', () => open(list.hidden));
    bar.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && !list.hidden) {
        open(false);
        count.focus();
      }
    });

    line.append(count, action(Drupal.t('Export'), 'pf-index-chosen__export', () => {
      Drupal.palefireCites.save(cites(), 'selected');
    }));
    if (typeof window.print === 'function') {
      line.append(action(Drupal.t('Print'), 'pf-index-chosen__print', print));
    }
    line.append(action(Drupal.t('Clear'), 'pf-index-chosen__clear', () => {
      chosen.clear();
      open(false);
      keep();
      show();
      Drupal.palefireCites.changed();
      // The bar is gone, and focus with it: to the results.
      root.querySelector('[data-pf-index-main]')?.focus({ preventScroll: true });
      Drupal.announce(Drupal.t('Selection cleared'));
    }));
    bar.append(list, line);
    root.append(bar);
    const parts = { bar, list, number, open };
    bars.set(root, parts);
    return parts;
  };

  const cites = () => [...chosen.values()].map(({ cite }) => cite);

  const fillList = ({ list, open }) => {
    // Drawn again only when it differs, so focus in it stays.
    const keys = JSON.stringify([...chosen.keys()]);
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
        keep();
        show();
        Drupal.palefireCites.changed();
        // Focus to the next Remove, or the last, or the count.
        const rest = list.querySelectorAll('button');
        if (rest.length) {
          rest[Math.min(at, rest.length - 1)].focus();
        }
        else {
          open(false);
          document.querySelector('[data-pf-index-main]')?.focus({ preventScroll: true });
        }
        Drupal.announce(Drupal.formatPlural(chosen.size, '1 result selected', '@count results selected'));
      });
      item.append(make('span', 'pf-index-chosen__title', title), remove);
      return item;
    }));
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
    parts.number.textContent = Drupal.t('@count selected', { '@count': chosen.size });
    fillList(parts);
  };

  const addCheckbox = (row) => {
    const label = make('label', 'pf-index-row__choose');
    const input = make('input');
    input.type = 'checkbox';
    input.setAttribute('data-pf-index-choose', '');
    const name = read(row.querySelector(Drupal.palefireCites.selector).title).title;
    // Select, or Selected once it is: the one that shows is the one read out,
    // with the title after it.
    const says = make('span', 'pf-index-row__choose-words');
    says.append(make('span', 'pf-index-row__choose-off', Drupal.t('Select')), make('span', 'pf-index-row__choose-on', Drupal.t('Selected')));
    label.append(input, says, make('span', 'visually-hidden', ` ${name}`));
    label.insertAdjacentHTML('beforeend', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path class="pf-index-row__choose-off" d="M12 5v14M5 12h14"/><path class="pf-index-row__choose-on" d="m5 12.5 4.5 4.5L19 7.5"/></svg>');
    input.addEventListener('change', () => {
      // Read now: the holdings may have added to it since.
      const { title: cite } = row.querySelector(Drupal.palefireCites.selector);
      if (input.checked) {
        chosen.set(keyOf(cite), recordOf(row, cite));
      }
      else {
        chosen.delete(keyOf(cite));
      }
      keep();
      show();
      Drupal.palefireCites.changed();
      Drupal.announce(Drupal.formatPlural(chosen.size, '1 result selected', '@count results selected'));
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
          const now = recordOf(row, cite);
          chosen.set(key, now.seen ? now : { ...chosen.get(key), cite });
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
    if (TYPES[type]) {
      item.append(make('p', 'pf-index-print__type', Drupal.t(TYPES[type])));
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
      make('h1', '', Drupal.t('Selected records')),
      make('p', 'pf-index-print__when', `${Drupal.formatPlural(chosen.size, '1 record', '@count records')}, ${moment(Date.now())}`),
    );
    const list = make('ol');
    list.append(...[...chosen.values()].map(printed));
    page.append(list);
    document.body.append(page);
    document.documentElement.classList.add('pf-index-printing');

    // The title names the file when it's saved as a PDF.
    const title = document.title;
    document.title = Drupal.t('LSU Libraries selected records');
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
  Drupal.palefireChosen = cites;

  Drupal.behaviors.palefireIndexSelect = {
    attach() {
      once('pf-index-select', 'html').forEach(() => {
        document.addEventListener('pf-index-cites', refresh);
      });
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

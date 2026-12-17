/**
 * @file
 * The Index (/v2/search): moving around a search, and late sections.
 *
 * All of it is an enhancement: without this file every control is a plain link
 * or form, the filters sit in the page with an Apply button, and a late section
 * offers a link to its source's list.
 *
 * - Everything that changes the search (mode tabs, chips, pager, the search
 *   box, filters, sort) replaces only the results, not the page. This isn't
 *   Swup's job: Swup fades the whole page, moves focus to the <h1>, prefetches
 *   on hover (here, a whole search each time) and only runs for logged-out
 *   visitors. Swup still handles result links into the rest of the site.
 * - From 62rem, a filter or sort applies as it's chosen, and focus stays on the
 *   control, so choosing one isn't a change of context (WCAG 3.2.2). Under
 *   62rem, filters open in a drawer and apply with Show results.
 * - The address keeps up, so a search can be shared and Back works.
 * - Late sections: each outside source loads after the page, so a slow or
 *   failing service can't hold it up. One with no results is removed.
 * - A Catalog row's holdings load after the list, on an address of their own
 *   that stays fresher than results can. A late section's mark waits up to
 *   HOLDINGS_GRACE_MS for them, so quick ones arrive with the rows; slower ones
 *   fill a placeholder of the same height. If they fail, the row has no line.
 *   When the answer says some didn't arrive in time (X-Palefire-Holdings:
 *   partial), the rows still empty ask again, up to HOLDINGS_RETRIES times,
 *   before their places are removed.
 * - Source options can be put in the visitor's own order, by dragging or with
 *   an up button, and the sections follow. It's kept in this browser, and only
 *   a preference: without storage or this file, the page's own order stands.
 * - A cover that fails, or a host's 1px "no cover" stand-in, gives its width
 *   back to the row's text.
 * - A holdings table's copy numbers load when it's first opened, from an
 *   address of their own: they come from the catalog's record page, too slow
 *   to ask for every result. If they fail, the column stays empty.
 * - Each library's table in a holdings panel sorts by Call number or Status:
 *   ascending, then descending.
 * - A paged list gets a Show more button, which adds the next page under the
 *   rows it has, over a rule that fills as more are shown. It's only ever on
 *   request: a list that grew by itself would keep the footer out of reach.
 *   The pager folds away behind Go to page, for jumping ahead. The address
 *   gains through=, so a shared link, reload or Back shows every row shown.
 *   Copy link (Share on a touch screen) beside Go to page hands that address
 *   on.
 * - On a phone the chosen filters leave the held results bar for a line of
 *   their own under it, which scrolls away with the page.
 * - record= (a Catalog title's id, as an exhibition's Catalog record link
 *   sends) marks that row as the linked item, brings it into view and opens
 *   its location, once its holdings arrive. The server ignores it, and the
 *   next search's address leaves it out.
 * - A Catalog row's location panel ends with Copy link to this item (Share
 *   this item on a touch screen): this search, narrowed to the Catalog, with
 *   record= for that row, so whoever opens it lands on the item.
 * - Each result that can be cited carries a COinS context object
 *   (palefire_search's Citation.php) in an empty span. Zotero is told to look
 *   again whenever results arrive, and Export citations (a card, its markup the
 *   module's) saves the ones on the page as a RIS file for the rest.
 *   Checkboxes, to export or print only some, are index-select.js's.
 * - Typing stirs the search box's glow (stirGlow()), as breath does a candle.
 */
(function (Drupal, drupalSettings, once) {
  'use strict';

  const TIMEOUT_MS = 20000;
  const HOLDINGS_TIMEOUT_MS = 10000;
  const HOLDINGS_RETRIES = 2;
  // How long a late section's mark waits for its Catalog copies, at most.
  const HOLDINGS_GRACE_MS = 500;
  const ORDER_KEY = 'pf-index-source-order';
  const wide = window.matchMedia('(min-width: 62rem)');
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  // Each request in flight, with the element it fills.
  const controllers = new Map();
  let visiting = null;

  // Whether the library's proxy already knows this browser. The proxy serves
  // this image only with a session, and sends its login page otherwise, which
  // an image can't load. It can't see a saved Microsoft sign-in, so someone may
  // get straight through while the tag still says LSU login: the tag only ever
  // moves to Signed in on proof. If the image goes away, it stays at LSU login.
  const SIGN_IN_IMAGE = 'https://libezp.lib.lsu.edu/login?url=https://www.jstor.org/favicon.ico';
  const checking = new WeakSet();

  const checkSignIn = (root) => {
    if (!root || checking.has(root) || root.hasAttribute('data-pf-signed-in') || !root.querySelector('.pf-index-row__login, [data-pf-index-late]')) {
      return;
    }
    checking.add(root);
    const image = new Image();
    image.referrerPolicy = 'no-referrer';
    image.onload = () => {
      checking.delete(root);
      if (image.naturalWidth > 0) {
        root.setAttribute('data-pf-signed-in', '');
      }
    };
    image.onerror = () => checking.delete(root);
    // A fresh address each time: a stored copy would outlive the session.
    image.src = `${SIGN_IN_IMAGE}?${Date.now()}`;
  };

  // One answer for a list's holdings, as a template: empty if it failed, and
  // the rows are still whole, with the record's link. owner: the element whose
  // leaving the page cancels it.
  const fetchHoldings = async (url, owner) => {
    const controller = new AbortController();
    const timer = window.setTimeout(() => controller.abort(), HOLDINGS_TIMEOUT_MS);
    controllers.set(controller, owner);
    const template = document.createElement('template');
    try {
      const response = await fetch(url, { signal: controller.signal });
      if (response.ok) {
        template.innerHTML = await response.text();
        // Some records didn't arrive in time: worth asking again.
        template.dataset.partial = response.headers.get('X-Palefire-Holdings') === 'partial' ? 'true' : '';
      }
      else {
        template.dataset.partial = 'true';
      }
    }
    catch (error) {
      // Left empty, and worth asking again while the rows are still shown.
      template.dataset.partial = 'true';
    }
    finally {
      window.clearTimeout(timer);
      controllers.delete(controller);
    }
    return template;
  };

  // An oral history's row shows its Catalog record's Summary, not its series'
  // description. Cut as the module cuts a row's summary; when it's whole, the
  // panel's About leaves it out rather than say it twice.
  const SUMMARY_LENGTH = 240;
  const fillSummary = (place, text) => {
    const summary = place.closest('.pf-index-row')?.querySelector('[data-pf-index-summary]');
    if (!summary || !text) {
      return;
    }
    if (text.length > SUMMARY_LENGTH) {
      const cut = text.slice(0, SUMMARY_LENGTH);
      summary.textContent = `${cut.slice(0, cut.lastIndexOf(' ')).replace(/[\s,;:.]+$/, '')}…`;
    }
    else {
      summary.textContent = text;
      const group = place.querySelector('[data-pf-index-detail="summary"]');
      const about = group?.closest('.pf-index-row__about');
      group?.remove();
      if (about && !about.querySelector('[data-pf-index-detail]')) {
        about.remove();
      }
    }
    summary.hidden = false;
  };

  // Citations. A span's title is a query string of pairs in order, with keys
  // such as rft.au repeated, one for each author.
  const CITE = 'span.Z3988[title]';
  const citePairs = (text) => text.split('&').map((pair) => {
    const at = pair.indexOf('=');
    return [pair.slice(0, at), decodeURIComponent(pair.slice(at + 1))];
  });

  // What a record's cataloging adds to its row's citation: only what the row
  // doesn't say. A person and an organization are both its author.
  const addToCite = (place, more) => {
    const span = more && place.closest('.pf-index-row')?.querySelector(CITE);
    if (!span) {
      return;
    }
    const kind = (pair) => pair.split('=')[0].replace('rft.aucorp', 'rft.au');
    const has = new Set(span.title.split('&').map(kind));
    const added = more.split('&').filter((pair) => !has.has(kind(pair)));
    if (added.length) {
      span.title = [span.title, ...added].join('&');
    }
  };

  // Every citation on the page, once each: a record can be in two sections.
  // Without the guides and databases, which help find sources and are seldom
  // cited themselves: they're exported when someone puts them on a list.
  const WEBPAGE = /(?:^|&)rft\.type=webpage(?:&|$)/;
  const citesIn = (root) => [...new Set([...root.querySelectorAll(CITE)].map((span) => span.title))].filter((cite) => !WEBPAGE.test(cite));

  // Results came or went: Zotero looks at the page again (its own event), and
  // Export citations shows while there are any. Once for a burst of sections.
  const CITES_SETTLE_MS = 300;
  let citesTimer;
  const citesChanged = () => {
    window.clearTimeout(citesTimer);
    citesTimer = window.setTimeout(() => {
      const root = document.querySelector('[data-pf-index]');
      const open = root?.querySelector('[data-pf-index-export-open]');
      const save = root?.querySelector('[data-pf-index-export]');
      const count = root ? citesIn(root).length : 0;
      // Results chosen with their checkboxes (index-select.js) go instead of
      // every one shown, and may be from an earlier search.
      const chosen = Drupal.palefireChosen?.().length || 0;
      if (open) {
        open.hidden = !count && !chosen;
      }
      if (save && chosen) {
        save.textContent = Drupal.formatPlural(chosen, 'Download the 1 citation on your list', 'Download the @count citations on your list');
      }
      else if (save && count) {
        save.textContent = Drupal.formatPlural(count, 'Download 1 citation', 'Download @count citations');
      }
      // Its note says the file holds what's shown.
      const note = save?.parentElement.querySelector('dl + p');
      if (note) {
        note.hidden = chosen > 0;
      }
      document.dispatchEvent(new Event('pf-index-cites'));
      document.dispatchEvent(new Event('ZoteroItemUpdated', { bubbles: true, cancelable: true }));
    }, CITES_SETTLE_MS);
  };

  const RIS_TYPES = {
    article: 'JOUR',
    book: 'BOOK',
    bookitem: 'CHAP',
    proceeding: 'CONF',
    report: 'RPRT',
    magazineArticle: 'MGZN',
    newspaperArticle: 'NEWS',
    manuscript: 'MANSCPT',
    // RIS has no interview. Zotero and EndNote write one as this.
    interview: 'PCOMM',
    map: 'MAP',
    artwork: 'ART',
    audioRecording: 'SOUND',
    videoRecording: 'VIDEO',
    webpage: 'ELEC',
  };

  // RIS takes family names first: Joseph Fedele as Fedele, Joseph. Without a
  // comma, the file would read the whole name as an organization's.
  const familyFirst = (name) => (name.includes(',') ? name : name.replace(/^(.+?)\s+(\S+?)(?:\s+(Jr\.?|Sr\.?|I{2,3}|IV))?$/, (whole, given, family, suffix) => [family, given, suffix].filter(Boolean).join(', ')));

  // One citation as a RIS record.
  const toRis = (text) => {
    const pairs = citePairs(text);
    const all = (key) => pairs.filter(([name]) => name === key).map(([, value]) => value);
    const one = (...keys) => keys.map((key) => all(key)[0]).find(Boolean) || '';
    const thesis = one('rft_val_fmt').endsWith(':dissertation');
    const type = thesis ? 'thesis' : one('rft.genre', 'rft.type');
    const ids = all('rft_id');
    const date = one('rft.date');
    const [, year, month, day] = date.match(/^(\d{4})(?:-(\d{2})(?:-(\d{2}))?)?$/) || [];
    const [start, end] = one('rft.pages').split('-');
    // A journal, or what a chapter is in: book titles use rft.btitle too.
    const container = type === 'bookitem' || type === 'proceeding' ? one('rft.btitle') : one('rft.jtitle', 'rft.source');
    const series = one('rft.series');
    const lines = [
      ['TY', thesis ? 'THES' : RIS_TYPES[type] || 'GEN'],
      ['TI', one('rft.atitle', 'rft.title', 'rft.btitle')],
      ...all('rft.au').map((name) => ['AU', familyFirst(name)]),
      // The closing comma keeps an organization whole in EndNote, and one
      // inside its name would split it.
      ...all('rft.aucorp').map((name) => ['AU', `${name.replace(/,/g, '')},`]),
      ['T2', container || (type === 'book' ? series : '')],
      ['PY', year || date],
      ['DA', month ? [year, month, day || ''].join('/') : ''],
      ['VL', one('rft.volume')],
      ['IS', one('rft.issue')],
      ['SP', start],
      ['EP', end],
      ['PB', one('rft.pub', 'rft.inst')],
      ['CY', one('rft.place')],
      ['ET', one('rft.edition')],
      ['SN', one('rft.isbn', 'rft.issn')],
      ['CN', one('pf.call')],
      ['DO', (ids.find((id) => id.startsWith('info:doi/')) || '').slice(9)],
      ['M3', type === 'interview' ? 'Oral history interview' : one('rft.degree')],
      ...all('rft.contributor').map((name) => ['N1', `${type === 'interview' ? 'Interviewer' : 'Contributor'}: ${name}`]),
      ['N1', series && type !== 'book' ? `Series: ${series}` : ''],
      ['UR', ids.find((id) => /^https?:/i.test(id))],
    ];
    return [...lines.filter(([, value]) => value).map(([tag, value]) => `${tag}  - ${value.replace(/\s+/g, ' ')}`), 'ER  - ', ''].join('\r\n');
  };

  // The day and time as a file name takes them, in the visitor's own time:
  // 2026-12-16-1504. Files in a folder then sort in order.
  const stamp = () => {
    const now = new Date();
    const two = (number) => String(number).padStart(2, '0');
    return `${now.getFullYear()}-${two(now.getMonth() + 1)}-${two(now.getDate())}-${two(now.getHours())}${two(now.getMinutes())}`;
  };

  // Citations as a RIS file, named for the search or by name, and when. Made
  // here, so nothing more is asked of the server.
  const saveCites = (cites, name = '') => {
    const root = document.querySelector('[data-pf-index]');
    if (!root || !cites.length) {
      return;
    }
    const words = (name || new URLSearchParams(window.location.search).get('q') || '').normalize('NFD').toLowerCase().replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 40);
    const link = document.createElement('a');
    link.href = URL.createObjectURL(new Blob([cites.map(toRis).join('\r\n')], { type: 'application/x-research-info-systems;charset=utf-8' }));
    link.download = `${['lsu-libraries', words, stamp()].filter(Boolean).join('-')}.ris`;
    // Not a visit for Swup or the results' own click listeners.
    link.setAttribute('data-no-swup', '');
    link.hidden = true;
    root.append(link);
    link.click();
    link.remove();
    // After the browser has taken it.
    window.setTimeout(() => URL.revokeObjectURL(link.href), 10000);
    Drupal.announce(Drupal.formatPlural(cites.length, '1 citation exported.', '@count citations exported.'));
  };

  // Export citations' Download: the results chosen, or every one on the page
  // that can be cited.
  const exportCites = (event) => {
    const button = event.target.closest('[data-pf-index-export]');
    if (!button) {
      return;
    }
    const chosen = Drupal.palefireChosen?.() || [];
    saveCites(chosen.length ? chosen : citesIn(button.closest('[data-pf-index]')), chosen.length ? Drupal.palefireChosen.title() : '');
  };

  // For index-select.js.
  Drupal.palefireCites = {
    selector: CITE, pairs: citePairs, save: saveCites, changed: () => citesChanged(), askCopies: (details) => askCopies(details), shareButton: (options) => shareButton(options), stamp, slide: (rows, change) => slide(rows, change), icon: (path) => icon(path),
  };

  // Text off the end of an element, leaving the marks before it.
  const trimEnd = (element, length) => {
    const texts = document.createTreeWalker(element, NodeFilter.SHOW_TEXT);
    const nodes = [];
    while (texts.nextNode()) {
      nodes.push(texts.currentNode);
    }
    let left = length;
    while (left > 0 && nodes.length) {
      const node = nodes.pop();
      const cut = Math.min(left, node.length);
      node.deleteData(node.length - cut, cut);
      left -= cut;
      if (!node.length) {
        (node.parentNode === element ? node : node.parentNode).remove();
      }
    }
  };

  // One row's place filled from its part of an answer. false: nothing for it.
  const fillPlace = (place, found) => {
    if (!found) {
      return false;
    }
    place.replaceChildren(...found.childNodes);
    place.classList.add('is-loaded');
    // The list only knows the first box of a run. Its call number comes last.
    const meta = place.closest('.pf-index-row')?.querySelector('.pf-index-row__meta');
    const { pfIndexCall: call, pfIndexCallFirst: first } = found.dataset;
    if (meta && call && first && meta.textContent.endsWith(first)) {
      trimEnd(meta, first.length);
      meta.append(call);
    }
    fillSummary(place, found.dataset.pfIndexSummary);
    addToCite(place, found.dataset.pfIndexCite);
    citesChanged();
    addItemLink(place);
    return true;
  };

  // The row a link asked for (record=): marked, in view, its location open.
  // Once a page: a row already marked means it's done.
  const showSought = (rows) => {
    const id = new URLSearchParams(window.location.search).get('record');
    if (!id || !/^\d+$/.test(id) || document.querySelector('.pf-index-row.is-sought')) {
      return;
    }
    const place = rows.querySelector(`[data-pf-index-holdings="${id}"]`);
    const row = (place || rows.querySelector(`a[href*="SD_LSU:${id}/"]`))?.closest('.pf-index-row');
    if (!row) {
      return;
    }
    row.classList.add('is-sought');
    const tag = document.createElement('span');
    tag.className = 'pf-index-row__sought';
    tag.textContent = Drupal.t('Linked item');
    let tags = row.querySelector('.pf-index-row__tags');
    if (!tags) {
      tags = document.createElement('p');
      tags.className = 'pf-index-row__tags';
      row.querySelector('.pf-index-row__text')?.prepend(tags);
    }
    tags.prepend(tag);
    const details = place?.querySelector('details.pf-index-row__details');
    if (details) {
      details.open = true;
    }
    row.scrollIntoView({ block: 'start', behavior: still() ? 'auto' : 'smooth' });
  };

  // Fills each row's place from one answer, and removes the places left empty.
  // pending: an answer already asked for (load() starts it early).
  const loadHoldings = async (rows, pending = null) => {
    // Now: a list that's being added to hands these rows on while this waits.
    let places = [...rows.querySelectorAll('[data-pf-index-holdings]')];
    rows.setAttribute('aria-busy', 'true');
    let template = await (pending || fetchHoldings(rows.dataset.pfIndexHoldingsUrl, rows));
    const foundFor = (place) => template.content.querySelector(`[data-pf-index-holdings-for="${CSS.escape(place.dataset.pfIndexHoldings)}"]`);
    for (let retry = 0; retry < HOLDINGS_RETRIES && template.dataset.partial === 'true' && rows.isConnected; retry++) {
      // The rows found so far are filled now; the rest wait for another answer.
      places = places.filter((place) => !fillPlace(place, foundFor(place)));
      if (!places.length) {
        break;
      }
      template = await fetchHoldings(rows.dataset.pfIndexHoldingsUrl, rows);
    }
    rows.removeAttribute('aria-busy');
    places.forEach((place) => {
      if (!fillPlace(place, foundFor(place))) {
        place.remove();
      }
    });
    showSought(rows);
  };

  // An outside source's count in the Source filter, from its section's heading
  // once that arrives ("13 results" gives 13, "300+ results" 300+). Nothing
  // known, nothing shown: never a 0 that only means it hasn't answered.
  const showSourceCount = (holder, text) => {
    const key = holder.closest('[data-pf-index-source]')?.dataset.pfIndexSource;
    const scope = holder.closest('[data-pf-index]') || document;
    const label = key && [...scope.querySelectorAll('[data-pf-index-form] input[name="source[]"]')].find((input) => input.value === key)?.closest('.pf-index__option');
    if (!label) {
      return;
    }
    const number = (text || '').match(/^[\d.,\s]*\d\+?/);
    let count = label.querySelector(':scope > .pf-index__count');
    if (!number) {
      count?.remove();
      return;
    }
    if (!count) {
      count = document.createElement('span');
      count.className = 'pf-index__count is-late';
      label.querySelector(':scope > .pf-index__option-label')?.after(count);
    }
    count.textContent = number[0].trim();
  };

  const load = async (holder) => {
    // The site's mark while this section's service answers.
    const mark = holder.closest('[data-pf-index]')?.querySelector('[data-pf-index-loading] .pf-index__mark');
    if (mark) {
      holder.prepend(mark.cloneNode(true));
      holder.classList.add('is-searching');
    }
    const controller = new AbortController();
    const timer = window.setTimeout(() => controller.abort(), TIMEOUT_MS);
    controllers.set(controller, holder);
    try {
      const response = await fetch(holder.dataset.pfIndexLate, { signal: controller.signal });
      if (!response.ok) {
        throw new Error(String(response.status));
      }
      const template = document.createElement('template');
      template.innerHTML = await response.text();
      const list = template.content.querySelector('.pf-index-list');
      if (list && list.dataset.pfIndexTotal === '0') {
        holder.closest('.pf-index-section').hidden = true;
        showSourceCount(holder, '');
        return;
      }
      const count = holder.closest('.pf-index-section')?.querySelector('[data-pf-index-section-count]');
      if (count && list && list.dataset.pfIndexCount) {
        count.textContent = list.dataset.pfIndexCount;
      }
      showSourceCount(holder, list && list.dataset.pfIndexCount);
      // Catalog rows: their copies are asked for now, and the mark stays a
      // moment for them, so a quick answer arrives with the rows instead of
      // after them. A slow one never holds the rows up: they show with the
      // line's placeholder (index-search.scss) and it fills in when it comes.
      const holdingsRows = template.content.querySelector('[data-pf-index-holdings-url]');
      const pending = holdingsRows && fetchHoldings(holdingsRows.dataset.pfIndexHoldingsUrl, holder);
      if (pending) {
        await Promise.race([pending, new Promise((resolve) => { window.setTimeout(resolve, HOLDINGS_GRACE_MS); })]);
      }
      holder.replaceChildren(template.content);
      holder.classList.add('is-loaded');
      citesChanged();
      once('pf-index-holdings', '[data-pf-index-holdings-url]', holder).forEach((rows) => loadHoldings(rows, rows === holdingsRows ? pending : null));
    }
    catch (error) {
      // The server's link is still there, so the visitor has a way on.
    }
    finally {
      window.clearTimeout(timer);
      controllers.delete(controller);
      holder.classList.remove('is-searching');
      holder.querySelector(':scope > .pf-index__mark')?.remove();
      holder.setAttribute('aria-busy', 'false');
    }
  };

  // Adds the next page of a list to the rows it has, on request. The address
  // keeps the page the list starts on and gains through=, the last page shown,
  // so a reload, Back or a shared link brings back every row, not only the
  // last batch: those pages load again on arrival, up to MORE_RESTORE_MAX of
  // them. The server ignores through=, so without this file it's the start
  // page. Anything unexpected on a click falls back to loading that page
  // normally, which always works.
  const MORE_RESTORE_MAX = 10;
  const MORE_RESTORE_AT_ONCE = 4;
  // A pager's address without through=, which the server copies into it.
  const unthrough = (link) => {
    const url = new URL(link.href, window.location.href);
    if (url.searchParams.has('through')) {
      url.searchParams.delete('through');
      link.setAttribute('href', url.search);
    }
  };
  // One page of a list, or an error: its list and rows.
  const fetchMore = async (url, owner) => {
    const controller = new AbortController();
    controllers.set(controller, owner);
    try {
      const response = await fetch(url, { signal: controller.signal });
      if (!response.ok) {
        throw new Error(String(response.status));
      }
      const page = new DOMParser().parseFromString(await response.text(), 'text/html');
      const more = page.querySelector('[data-pf-index] .pf-index-list__pager')?.closest('.pf-index-list');
      const added = more ? more.querySelector(':scope > .pf-index-list__rows') : null;
      if (!added || !added.children.length || page.querySelector('[data-big-pipe-placeholder-id]')) {
        throw new Error('Not a page that can be added.');
      }
      return { more, added };
    }
    finally {
      controllers.delete(controller);
    }
  };

  // Copy link, beside Go to page: this address, with every row shown
  // (through=). On a touch screen that can share, it opens the share sheet
  // instead, as Share. "Link copied" takes the label's place for a moment, in
  // a cell sized to the longer of the two, so nothing beside it moves. None
  // where the browser can do neither: the address bar still works.
  const COPIED_MS = 2000;
  // Options, for another link than the page's: url (a function, read on the
  // click), words and shareWords (the two labels), className, and icon: a
  // function given share, returning an SVG's markup to follow the labels,
  // which then share a cell of their own.
  const shareButton = ({
    url: urlOf = () => window.location.href,
    words: copyWords = Drupal.t('Copy link'),
    shareWords = Drupal.t('Share'),
    className = 'pf-index-list__jump pf-index-list__share',
    icon = null,
  } = {}) => {
    const share = typeof navigator.share === 'function' && window.matchMedia('(pointer: coarse)').matches;
    if (!share && !(navigator.clipboard && window.isSecureContext)) {
      return null;
    }
    const button = document.createElement('button');
    button.type = 'button';
    button.className = className;
    const label = icon ? document.createElement('span') : button;
    if (icon) {
      label.className = 'pf-index-list__share-label';
      button.append(label);
    }
    const words = document.createElement('span');
    words.className = 'pf-index-list__share-words';
    words.textContent = share ? shareWords : copyWords;
    label.append(words);
    let timer;
    if (!share) {
      const done = document.createElement('span');
      done.className = 'pf-index-list__share-done';
      done.setAttribute('aria-hidden', 'true');
      done.textContent = Drupal.t('Link copied');
      label.append(done);
    }
    if (icon) {
      button.insertAdjacentHTML('beforeend', icon(share));
    }
    button.addEventListener('click', async () => {
      const url = urlOf();
      if (share) {
        try {
          await navigator.share({ title: document.title, url });
        }
        catch (error) {
          // Closed without sharing.
        }
        return;
      }
      try {
        await navigator.clipboard.writeText(url);
      }
      catch (error) {
        Drupal.announce(Drupal.t('The link could not be copied. Copy it from the address bar.'));
        return;
      }
      button.classList.add('is-copied');
      Drupal.announce(Drupal.t('Link copied'));
      window.clearTimeout(timer);
      timer = window.setTimeout(() => button.classList.remove('is-copied'), COPIED_MS);
    });
    return button;
  };

  // The address that opens this search on one Catalog row: its filters and
  // pages kept, the Catalog its only source, and record= its id.
  const itemAddress = (id) => {
    const url = new URL(window.location.href);
    [...url.searchParams.keys()].filter((name) => name === 'source' || name.startsWith('source[')).forEach((name) => url.searchParams.delete(name));
    url.searchParams.set('source[0]', 'catalog');
    url.searchParams.set('record', id);
    url.hash = '';
    return url.href;
  };

  // Full record in the catalog's line icons, with a copy glyph (two sheets)
  // or, where it shares, a share glyph (an arrow out of a tray).
  const itemLinkIcon = (share) => `<svg class="pf-index-row__glyph" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">${share
    ? '<path d="M12 15V4M8 8l4-4 4 4M5 13v6a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-6"/>'
    : '<rect x="8.5" y="8.5" width="11.5" height="11.5" rx="1.5"/><path d="M15.5 8.5V5.5A1.5 1.5 0 0 0 14 4H5.5A1.5 1.5 0 0 0 4 5.5V14a1.5 1.5 0 0 0 1.5 1.5h3"/>'}</svg>`;

  // Copy link to this item, in a filled location panel's foot, before Hide.
  const addItemLink = (place) => {
    const id = place.dataset.pfIndexHoldings;
    const foot = place.querySelector('.pf-index-row__foot');
    if (!id || !/^\d+$/.test(id) || !foot || foot.querySelector('.pf-index-row__item-link')) {
      return;
    }
    const button = shareButton({
      url: () => itemAddress(id),
      words: Drupal.t('Copy link to this item'),
      shareWords: Drupal.t('Share this item'),
      className: 'pf-index-row__item-link pf-index-list__share',
      icon: itemLinkIcon,
    });
    if (button) {
      foot.querySelector('.pf-index-row__foot-count')?.after(button);
    }
  };

  const setUpMore = (pager) => {
    const list = pager.closest('.pf-index-list');
    const rows = list && list.querySelector(':scope > .pf-index-list__rows');
    pager.querySelectorAll('a').forEach(unthrough);
    if (!rows || !pager.querySelector('a[rel="next"]')) {
      return;
    }
    const params = new URLSearchParams(window.location.search);
    const pageNumber = Math.max(0, Math.floor(Number(params.get('page')) || 0));
    const wanted = Math.min(Math.floor(Number(params.get('through')) || 0), pageNumber + MORE_RESTORE_MAX);
    let through = pageNumber;
    let restoring = false;
    const size = rows.children.length;
    const first = pageNumber * size + 1;
    const total = Number(list.dataset.pfIndexTotal);
    const last = () => first + rows.children.length - 1;
    // This address with the pages now shown. replaceState: the shown pages
    // are part of this search, not steps of their own for Back.
    const remember = () => {
      const url = new URL(window.location.href);
      if (through > pageNumber) {
        url.searchParams.set('through', through);
      }
      else {
        url.searchParams.delete('through');
      }
      // Only the Index's own marks: Back to this entry is the Index's to
      // restore, and a reload doesn't count the search again.
      const sent = window.history.state?.pfSearchSent;
      window.history.replaceState(sent ? { pfIndex: true, pfSearchSent: true } : { pfIndex: true }, '', url.pathname + url.search + url.hash);
    };

    // A rule that fills as more are shown, then the count, Go to page and the
    // button on one line (on a phone the button takes a line of its own).
    const box = document.createElement('div');
    box.className = 'pf-index-list__grow';
    const progress = document.createElement('div');
    progress.className = 'pf-index-list__progress';
    progress.setAttribute('aria-hidden', 'true');
    const line = document.createElement('div');
    line.className = 'pf-index-list__grow-row';
    const count = document.createElement('p');
    count.className = 'pf-index-list__grow-count';
    const jump = document.createElement('button');
    jump.type = 'button';
    jump.className = 'pf-index-list__jump';
    jump.textContent = Drupal.t('Go to page');
    jump.setAttribute('aria-expanded', 'false');
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'pf-index-list__grow-button';
    const label = document.createElement('span');
    button.append(label);
    button.insertAdjacentHTML('beforeend', icon('M12 5v14M6 13l6 6 6-6'));
    line.append(count, jump);
    const copy = shareButton();
    if (copy) {
      line.append(copy);
    }
    line.append(button);
    box.append(progress, line);
    rows.after(box);

    // The pager folds away behind Go to page. Without this file it shows.
    const pagerId = 'pf-index-pager-' + Math.random().toString(36).slice(2, 8);
    const fold = (element) => {
      element.id = pagerId;
      element.hidden = jump.getAttribute('aria-expanded') !== 'true';
    };
    jump.setAttribute('aria-controls', pagerId);
    fold(pager);
    jump.addEventListener('click', () => {
      const open = jump.getAttribute('aria-expanded') !== 'true';
      jump.setAttribute('aria-expanded', String(open));
      const current = list.querySelector(':scope > .pf-index-list__pager');
      if (current) {
        fold(current);
        // Into the pager, on its first link that shows (First and Last are
        // hidden on a small phone).
        if (open) {
          [...current.querySelectorAll('a')].find((link) => link.getClientRects().length)?.focus({ preventScroll: true });
        }
      }
    });

    const shown = () => (first === 1
      ? Drupal.t('@shown of @total', { '@shown': last().toLocaleString(), '@total': total.toLocaleString() })
      : Drupal.t('@first to @last of @total', { '@first': first.toLocaleString(), '@last': last().toLocaleString(), '@total': total.toLocaleString() }));
    const rest = () => {
      const more = Math.min(size, total - last());
      label.textContent = more > 0 ? Drupal.t('Show @count more', { '@count': more.toLocaleString() }) : Drupal.t('Show more');
      const numbers = document.createElement('span');
      numbers.className = 'pf-index-list__grow-numbers';
      numbers.textContent = shown();
      const words = document.createElement('span');
      words.className = 'pf-index-list__grow-words';
      words.textContent = Drupal.t('results shown');
      count.replaceChildren(numbers, ' ', words);
      box.style.setProperty('--pf-index-shown', Math.min(100, (last() / total) * 100).toFixed(2) + '%');
      if (restoring) {
        button.setAttribute('aria-busy', 'true');
        label.textContent = Drupal.t('Loading…');
      }
      else {
        button.removeAttribute('aria-busy');
      }
    };
    rest();

    // A fetched page's rows under these, and its pager in place of this one.
    // animate: rows the visitor asked for fade in; restored ones are simply
    // there, as they were.
    const add = ({ more, added }, animate) => {
      if (added.dataset.pfIndexHoldingsUrl) {
        loadHoldings(added);
      }
      const arriving = [...added.children];
      if (animate) {
        arriving.forEach((row, index) => {
          row.classList.add('is-new');
          row.style.setProperty('--pf-row-order', Math.min(index, 5));
        });
      }
      rows.append(...arriving);
      citesChanged();
      arriving.forEach((row) => once('pf-index-thumb', '.pf-index-row__thumb img', row).forEach(checkCover));

      through += 1;
      remember();
      const nextPager = more.querySelector(':scope > .pf-index-list__pager');
      nextPager.querySelectorAll('a').forEach(unthrough);
      fold(nextPager);
      list.querySelector(':scope > .pf-index-list__pager').replaceWith(nextPager);
      // The note that this is as far as the service reads, on its last page.
      more.querySelectorAll(':scope > .pf-index-list__rows ~ .pf-index-list__status').forEach((note) => box.before(note));
      rest();
      // All of them: the rule full, the count and Go to page stay.
      if (!list.querySelector('.pf-index-list__pager a[rel="next"]')) {
        button.remove();
      }
      return arriving;
    };

    button.addEventListener('click', async () => {
      const next = list.querySelector('.pf-index-list__pager a[rel="next"]');
      if (!next || button.hasAttribute('aria-busy')) {
        return;
      }
      const url = next.href;
      button.setAttribute('aria-busy', 'true');
      label.textContent = Drupal.t('Loading…');
      Drupal.announce(Drupal.t('Loading more results'));

      let fetched;
      try {
        fetched = await fetchMore(url, button);
      }
      catch (error) {
        if (error.name !== 'AbortError') {
          window.location.assign(url);
        }
        return;
      }

      const arriving = add(fetched, true);
      // The new rows open where the button was, so this rarely needs to scroll.
      const firstLink = arriving[0].querySelector('.pf-index-row__title a');
      firstLink?.focus({ preventScroll: true });
      firstLink?.scrollIntoView({ block: 'nearest' });
      Drupal.announce(Drupal.t('@count more results added. @shown.', { '@count': arriving.length, '@shown': shown() }));
    });

    // Arriving with through=: the pages shown before come back, all asked for
    // at once and added in order. Focus and scroll stay put. A page that fails
    // ends it there, and the address says what's shown.
    if (wanted > pageNumber) {
      restoring = true;
      rest();
      const pages = [];
      // MORE_RESTORE_AT_ONCE in flight: outside services take seconds a page.
      const start = (index) => {
        const number = pageNumber + 1 + index;
        if (number <= wanted && !pages[index]) {
          const url = new URL(window.location.href);
          url.searchParams.set('page', number);
          url.searchParams.delete('through');
          pages[index] = fetchMore(url.pathname + url.search, button);
          // None left unhandled when an earlier one ends it.
          pages[index].catch(() => {});
        }
      };
      for (let index = 0; index < MORE_RESTORE_AT_ONCE; index++) {
        start(index);
      }
      (async () => {
        for (let index = 0; pages[index]; index++) {
          try {
            add(await pages[index], false);
          }
          catch (error) {
            break;
          }
          // The last page, or the search has moved on.
          if (!button.isConnected || !list.isConnected) {
            break;
          }
          start(index + MORE_RESTORE_AT_ONCE);
        }
        restoring = false;
        if (list.isConnected) {
          remember();
          rest();
          Drupal.announce(Drupal.t('@shown results shown.', { '@shown': shown() }));
        }
      })();
    }
  };

  // A form's address, leaving out the default sort (the first on offer:
  // Newest first for News and Notes, else Relevance) and empty years.
  const addressOf = (form) => {
    const params = new URLSearchParams(new FormData(form));
    // The page's Sort menu, even from the search box's form, whose hidden
    // sort field is only there when it isn't the default.
    const sort = document.getElementById('pf-index-sort');
    if (sort && sort.options.length && params.get('sort') === sort.options[0].value) {
      params.delete('sort');
    }
    ['from', 'to'].forEach((name) => {
      if (params.get(name) === '') {
        params.delete(name);
      }
    });
    // All sources is what no source means, not a filter.
    params.delete('all');
    // A round button's Any has no value, so nothing to send.
    [...params.entries()].forEach(([name, value]) => {
      if (name.startsWith('refine[') && value === '') {
        params.delete(name);
      }
    });
    return `${form.getAttribute('action')}?${params}`;
  };

  // Swaps one part of the page for the same part of the next page.
  const swap = (root, page, selector) => {
    const current = root.querySelector(selector);
    const next = page.querySelector(`[data-pf-index] ${selector}`);
    if (current && next) {
      current.replaceWith(next);
    }
    return next;
  };

  // On a phone the modes keep to one line and scroll sideways
  // (index-search.scss). The current one is scrolled into view, so a mode at
  // the line's end isn't chosen out of sight. Only the line scrolls, never
  // the page.
  const showMode = (nav) => {
    const list = nav?.querySelector('ul');
    const current = nav?.querySelector('[aria-current]');
    if (!list || !current || list.scrollWidth <= list.clientWidth) {
      return;
    }
    const box = list.getBoundingClientRect();
    const item = current.getBoundingClientRect();
    // Past the fade at the line's end (1rem).
    const room = 16;
    if (item.right > box.right - room) {
      list.scrollLeft += item.right - box.right + room;
    }
    else if (item.left < box.left + room) {
      list.scrollLeft -= box.left - item.left + room;
    }
  };

  // The search field's clear button, hidden while the field is empty.
  const syncErase = (root) => {
    const input = root.querySelector('#pf-index-q');
    const erase = root.querySelector('[data-pf-index-erase]');
    if (input && erase) {
      erase.hidden = !input.value;
    }
  };

  // From 75rem the held results bar moves up into the breadcrumb bar's row,
  // so there is one band of glass under the header, not two (styles:
  // index-search.scss, "Docked"). Classes on <html>, as the breadcrumb bar
  // is outside the Index: pf-index-dock while the window is wide enough,
  // pf-index-docked while the bar is held. Before it docks, its height is
  // kept (--pf-index-toolbar-h), so the results under it don't move when it
  // slims to the row; and the room left of its words is measured
  // (--pf-index-crumbs-room), so the breadcrumb gives way (ellipsis) before
  // it reaches them.
  // pf-index-dock-moved once the bar has docked or undocked, so the words'
  // undocking motion plays only after a move, not on arrival.
  // One watcher for the page, not one per bar: each update finds the bar,
  // its words and the breadcrumb afresh, so a bar put back in the page (its
  // data-once copied with it, so no behavior runs for it again) or a
  // breadcrumb filled in after the Index's scripts ran still docks. It stops
  // listening only once no results bar is left (the visitor left the Index).
  const DOCK_CLASSES = ['pf-index-dock', 'pf-index-docked', 'pf-index-dock-moved'];
  const still = () => reducedMotion.matches || document.documentElement.classList.contains('pf-a11y-motion');
  const undock = () => {
    document.documentElement.classList.remove(...DOCK_CLASSES);
  };

  const dock = {
    frame: 0,
    timer: 0,
    listening: false,
    measured: null,
    wide: null,
  };
  const dockUpdate = () => {
    dock.frame = 0;
    const root = document.documentElement;
    const toolbar = document.querySelector('.pf-index__toolbar');
    if (!toolbar) {
      // The next Index page adds them again (dockToolbar()).
      window.removeEventListener('scroll', dockSchedule);
      window.removeEventListener('resize', dockResize);
      dock.listening = false;
      dock.measured = null;
      undock();
      return;
    }
    const total = toolbar.querySelector('.pf-index__total');
    const crumbs = document.querySelector('.pf-page-bar .breadcrumb');
    if (!total || !crumbs || !dock.wide.matches) {
      undock();
      return;
    }
    root.classList.add('pf-index-dock');
    const docked = root.classList.contains('pf-index-docked');
    if (!docked) {
      root.style.setProperty('--pf-index-toolbar-h', `${toolbar.offsetHeight}px`);
    }
    const stick = parseFloat(window.getComputedStyle(toolbar).top) || 0;
    const held = toolbar.getBoundingClientRect().top <= stick + 0.5;
    // Measured again for a new bar, or after a resize.
    if (held && (!docked || dock.measured !== toolbar)) {
      // 1.5rem between the crumbs and the bar's words.
      const gap = 1.5 * parseFloat(window.getComputedStyle(root).fontSize);
      const room = total.getBoundingClientRect().left - crumbs.getBoundingClientRect().left - gap;
      root.style.setProperty('--pf-index-crumbs-room', `${Math.max(0, Math.floor(room))}px`);
      dock.measured = toolbar;
    }
    if (held !== docked) {
      root.classList.add('pf-index-dock-moved');
    }
    root.classList.toggle('pf-index-docked', held);
  };
  // A frame, with a timer beside it: a frame that never comes (a tab Edge
  // put to sleep, a window under another) must not leave one pending for
  // good, or no scroll would schedule the dock again.
  function dockRun() {
    window.cancelAnimationFrame(dock.frame);
    window.clearTimeout(dock.timer);
    dockUpdate();
  }
  function dockSchedule() {
    if (!dock.frame) {
      dock.frame = window.requestAnimationFrame(dockRun);
      dock.timer = window.setTimeout(dockRun, 250);
    }
  }
  function dockResize() {
    dock.measured = null;
    dockSchedule();
  }

  const dockToolbar = () => {
    if (!dock.wide) {
      dock.wide = window.matchMedia('(min-width: 75rem) and (min-height: 30rem)');
    }
    if (!dock.listening) {
      window.addEventListener('scroll', dockSchedule, { passive: true });
      window.addEventListener('resize', dockResize);
      dock.listening = true;
    }
    dockSchedule();
  };

  // The results bar names the source in view once its heading has gone under
  // the bar: on a long page of sections it's easy to lose track. Hidden from
  // screen readers, which have the headings.
  const followSections = (toolbar) => {
    const total = toolbar.querySelector('.pf-index__total');
    const scope = toolbar.closest('[data-pf-index-main]');
    if (!total || !scope || scope.querySelectorAll('.pf-index-section__head').length < 2) {
      return;
    }
    // "Results for “…”" in its own span, and "Results for" in one of its own, so
    // a phone can show the source in place of those words.
    const text = document.createElement('span');
    text.className = 'pf-index__total-text';
    text.append(...total.childNodes);
    const lead = text.firstChild;
    if (lead && lead.nodeType === Node.TEXT_NODE) {
      const words = document.createElement('span');
      words.className = 'pf-index__total-words';
      lead.replaceWith(words);
      words.append(lead);
    }
    const where = document.createElement('span');
    where.className = 'pf-index__where';
    where.setAttribute('aria-hidden', 'true');
    where.hidden = true;
    const name = document.createElement('span');
    const count = document.createElement('span');
    count.className = 'pf-index__where-count';
    where.append(name, count);
    total.replaceChildren(where, text);

    // The Source filter marks the source being read, as a table of contents
    // marks its section, at the same point the bar above names it: the first
    // source until a heading goes under the bar, and the last at the page's
    // foot. Only a look: the row's checkbox still says what's filtered, and
    // screen readers have the headings.
    const sources = [...scope.querySelectorAll('[data-pf-index-form] input[name="source[]"]')];
    let marked = null;
    const mark = (passed) => {
      const sections = [...scope.querySelectorAll('.pf-index-section[data-pf-index-source]')].filter((section) => !section.hidden);
      const doc = document.documentElement;
      const atFoot = window.innerHeight + window.scrollY >= doc.scrollHeight - 2;
      const reading = atFoot ? sections[sections.length - 1] : passed || sections[0];
      const input = sections.length > 1 && reading ? sources.find((source) => source.value === reading.dataset.pfIndexSource) : null;
      const option = input && input.closest('.pf-index__option');
      const row = option && (option.closest('.pf-index__source') || option);
      if (row !== marked) {
        marked?.classList.remove('is-in-view');
        row?.classList.add('is-in-view');
        marked = row;
      }
    };

    // A change to the name before the words moves them; they ease over from
    // where they were (index-search.scss, .is-shifting), measured either side.
    const LEAVE_MS = 200;
    let leaving = 0;
    const shift = (change) => {
      const before = text.getBoundingClientRect().left;
      change();
      const by = before - text.getBoundingClientRect().left;
      if (Math.abs(by) < 1 || still()) {
        return;
      }
      text.style.setProperty('--pf-index-shift', `${Math.round(by)}px`);
      text.classList.remove('is-shifting');
      void text.offsetWidth;
      text.classList.add('is-shifting');
    };
    text.addEventListener('animationend', (event) => {
      if (event.target === text) {
        text.classList.remove('is-shifting');
      }
    });

    let current = null;
    let frame = 0;
    const update = () => {
      frame = 0;
      if (!toolbar.isConnected) {
        window.removeEventListener('scroll', schedule);
        window.removeEventListener('resize', schedule);
        return;
      }
      const line = toolbar.getBoundingClientRect().bottom;
      let next = null;
      scope.querySelectorAll('.pf-index-section').forEach((section) => {
        const head = section.querySelector(':scope > .pf-index-section__head');
        if (head && !section.hidden && head.getBoundingClientRect().bottom <= line) {
          next = section;
        }
      });
      if (sources.length) {
        mark(next);
      }
      if (!next) {
        // Above the first heading again: the name fades, then makes way.
        if (current) {
          current = null;
          where.classList.add('is-leaving');
          window.clearTimeout(leaving);
          leaving = window.setTimeout(() => {
            shift(() => {
              where.hidden = true;
              where.classList.remove('is-leaving');
            });
          }, still() ? 0 : LEAVE_MS);
        }
        return;
      }
      window.clearTimeout(leaving);
      const head = next.querySelector(':scope > .pf-index-section__head');
      const label = head.querySelector('.pf-index-section__title').textContent.trim();
      // A late section's count arrives after its heading.
      const number = head.querySelector('[data-pf-index-section-count]');
      const counted = number ? number.textContent.trim().replace(/\s*results?$/i, '') : '';
      if (next === current && !where.hidden && name.textContent === label && count.textContent === counted) {
        return;
      }
      const fresh = next !== current;
      shift(() => {
        name.textContent = label;
        count.textContent = counted;
        where.classList.remove('is-leaving');
        where.hidden = false;
      });
      if (fresh) {
        current = next;
        // Again for each source, so the change is seen.
        where.style.animation = 'none';
        void where.offsetWidth;
        where.style.animation = '';
      }
    };
    function schedule() {
      if (!frame) {
        frame = window.requestAnimationFrame(update);
      }
    }
    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule, { passive: true });
    update();
  };

  // Today's hours in a search's hours answer, from the same LibCal requests as
  // the Hours drawer (utility-panels.js, visit-hours.js). Without them, the
  // answer keeps its link to the full hours.
  const fillAnswer = (answer) => {
    const list = answer.querySelector('.pf-index-answer__hours');
    if (!list || !Drupal.palefireHours || !Drupal.palefireHoursRow) {
      return;
    }
    const date = answer.querySelector('[data-pf-index-answer-date]');
    if (date) {
      date.textContent = Drupal.t('Today, @date', { '@date': new Date().toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' }).replace(',', '') });
    }
    list.hidden = false;
    list.querySelectorAll('[data-pf-hours-loc][data-lid]').forEach((row) => {
      Drupal.palefireHours.load(row.dataset.lid).then((data) => {
        Drupal.palefireHoursRow(row, data);
      }).catch(() => {
        row.classList.remove('is-loading');
        row.classList.add('is-failed');
        row.querySelector('[data-pf-hours-when]').textContent = Drupal.t('Hours unavailable');
      });
    });
  };

  // Analytics: a "pf_search" event in Google Tag Manager's dataLayer for each
  // new search: its words (search_term) and mode (search_mode). Only when GTM
  // is on the page. A filter, sort, page or mode tab on the same words is not
  // a new search, nor is Back, Forward or a reload: the history entry keeps
  // pfSearchSent. Email addresses are left out (Google's terms forbid personal
  // data), and the words are cut to GA4's 100-character limit.
  const EMAIL = /[^\s@]+@[^\s@]+\.[^\s@]+/g;
  const sendSearch = (url) => {
    if (!Array.isArray(window.dataLayer)) {
      return;
    }
    const params = new URL(url, window.location.href).searchParams;
    const term = (params.get('q') || '').replace(EMAIL, '[email]').trim().slice(0, 100);
    if (term) {
      window.dataLayer.push({
        event: 'pf_search',
        search_term: term,
        search_mode: params.get('mode') || 'all',
      });
      outcomeFor = { term, mode: params.get('mode') || 'all' };
    }
  };

  // Analytics: each filter added to a search sends "pf_search_filter" with
  // what was chosen (search_filter) and the mode. Values are the form's own,
  // never words typed: "source:catalog" for a source, the refine value as is
  // ("catalog:type_book", "articles:peer_reviewed"), "sort:<order>", and
  // "years" for a year range. Only filters new to this search count: not
  // ones carried over to a new search, not clearing one, not the pager, not
  // Back or Forward (those don't come through here), and nothing when the
  // words or the mode changed. GTM's data layer still holds the words from
  // pf_search, so GA4 has them with the filter.
  const filtersOf = (url) => {
    const chosen = new Set();
    new URL(url, window.location.href).searchParams.forEach((value, key) => {
      if (!value) {
        return;
      }
      if (/^source\[\d*\]$/.test(key)) {
        chosen.add(`source:${value}`);
      }
      else if (/^refine\[[^\]]*\]$/.test(key)) {
        chosen.add(value);
      }
      else if (key === 'sort') {
        chosen.add(`sort:${value}`);
      }
      else if (key === 'from' || key === 'to') {
        chosen.add('years');
      }
    });
    return chosen;
  };
  const sendFilters = (before, after) => {
    if (!Array.isArray(window.dataLayer)) {
      return;
    }
    const was = new URL(before, window.location.href).searchParams;
    const now = new URL(after, window.location.href).searchParams;
    const mode = now.get('mode') || 'all';
    if ((was.get('q') || '') !== (now.get('q') || '') || (was.get('mode') || 'all') !== mode) {
      return;
    }
    const old = filtersOf(before);
    filtersOf(after).forEach((filter) => {
      if (!old.has(filter)) {
        window.dataLayer.push({
          event: 'pf_search_filter',
          search_filter: filter.slice(0, 100),
          search_mode: mode,
        });
      }
    });
  };

  // Analytics: a search that found nothing anywhere sends "pf_search_empty"
  // (its words and mode) once every late section has answered, so the report
  // can list what people looked for and didn't find. A section that couldn't
  // reach its service isn't "nothing": then no event (as index-flair.js's
  // empty page). outcomeFor is the search just sent, checked by the next
  // behaviors pass, which starts its late sections.
  let outcomeFor = null;
  const nothingFound = (root) => {
    const empty = root.querySelector('[data-pf-index-empty]');
    if (empty && !empty.hidden) {
      return true;
    }
    const main = root.querySelector('[data-pf-index-main]');
    if (!main || main.querySelector('.pf-index-answer')) {
      return false;
    }
    const lists = [...main.querySelectorAll('.pf-index-list')].filter((list) => !list.closest('[hidden]'));
    const waiting = [...main.querySelectorAll('[data-pf-index-late]')].filter((holder) => !holder.closest('[hidden]') && !holder.querySelector('.pf-index-list'));
    return !waiting.length && lists.every((list) => list.dataset.pfIndexTotal === '0' && !list.hasAttribute('data-pf-index-failed'));
  };
  const sendOutcome = (late) => {
    const search = outcomeFor;
    outcomeFor = null;
    Promise.allSettled(late).then(() => {
      const root = document.querySelector('[data-pf-index]');
      if (root && Array.isArray(window.dataLayer) && nothingFound(root)) {
        window.dataLayer.push({
          event: 'pf_search_empty',
          search_term: search.term,
          search_mode: search.mode,
        });
      }
    });
  };

  // Analytics: which result people open, "pf_search_result" with its source
  // (catalog, articles, guides…) and place in that list as shown (1 is the
  // first). Middle clicks count too; the result's address and title never.
  // GTM's data layer still holds the search's words from pf_search, so GA4
  // has them with the click.
  const sendResult = (event) => {
    if (event.type === 'auxclick' && event.button !== 1) {
      return;
    }
    const link = event.target instanceof Element ? event.target.closest('.pf-index-row a[href]') : null;
    const row = link && link.closest('.pf-index-row');
    if (!row || !row.closest('[data-pf-index]') || !Array.isArray(window.dataLayer)) {
      return;
    }
    const rows = [...(row.parentElement?.children || [])].filter((child) => child.classList.contains('pf-index-row'));
    window.dataLayer.push({
      event: 'pf_search_result',
      result_source: row.closest('[data-pf-index-source]')?.dataset.pfIndexSource || 'results',
      result_position: String(rows.indexOf(row) + 1),
      search_mode: new URL(window.location.href).searchParams.get('mode') || 'all',
    });
  };

  // The feedback drawer: the feedback Webform's own page, fetched into a
  // <dialog> so a visitor keeps their results, and its form posted from here.
  // No Drupal Ajax, so no jQuery. Made on first use, inside the page's
  // [data-pf-index] for its colors; Swup takes it away with the page. Anything
  // unexpected opens the form's page instead, which always works.
  const feedbackDrawer = (root) => {
    let dialog = root.querySelector('[data-pf-index-feedback-drawer]');
    if (dialog) {
      return dialog;
    }
    dialog = document.createElement('dialog');
    dialog.className = 'pf-index-feedback-drawer';
    dialog.setAttribute('data-pf-index-feedback-drawer', '');
    dialog.setAttribute('aria-labelledby', 'pf-index-feedback-drawer-title');
    dialog.innerHTML = `<div class="pf-index-feedback-drawer__inner">
      <div class="pf-index-feedback-drawer__head">
        <h2 class="pf-index-feedback-drawer__title" id="pf-index-feedback-drawer-title" tabindex="-1"></h2>
        <button class="pf-index-feedback-drawer__close" type="button"></button>
      </div>
      <div class="pf-index-feedback-drawer__body" data-pf-index-feedback-body></div>
    </div>`;
    dialog.querySelector('h2').textContent = Drupal.t('Feedback on Combined Search');
    const close = dialog.querySelector('button');
    close.textContent = Drupal.t('Close');
    close.addEventListener('click', () => dialog.close());
    // A click on the backdrop lands on the dialog itself.
    dialog.addEventListener('click', (event) => {
      if (event.target === dialog) {
        dialog.close();
      }
    });
    // The search listens for these across the page, to search or filter on
    // them: the form's own stay in the drawer.
    ['submit', 'change', 'input', 'click'].forEach((type) => {
      dialog.addEventListener(type, (event) => event.stopPropagation());
    });
    root.append(dialog);
    return dialog;
  };

  // Puts a page from the feedback Webform in the drawer: its form (with any
  // errors), or its thank-you once sent. FALSE when the page has neither.
  const showFeedback = (dialog, html, address) => {
    const page = new DOMParser().parseFromString(html, 'text/html');
    page.querySelectorAll('script').forEach((script) => script.remove());
    const body = dialog.querySelector('[data-pf-index-feedback-body]');
    const thanks = page.querySelector('.webform-confirmation');
    if (thanks) {
      thanks.tabIndex = -1;
      body.replaceChildren(document.adoptNode(thanks));
      thanks.focus();
      Drupal.announce(thanks.textContent.trim());
      return true;
    }
    const form = page.querySelector('form.webform-submission-form');
    if (!form) {
      return false;
    }
    const errors = [...page.querySelectorAll('[data-drupal-messages] .messages--error')];
    body.replaceChildren(...errors.map((error) => document.adoptNode(error)), document.adoptNode(form));
    form.setAttribute('action', new URL(form.getAttribute('action') || address, address).href);
    form.addEventListener('submit', (event) => {
      event.preventDefault();
      // eslint-disable-next-line no-use-before-define
      postFeedback(dialog, form, event.submitter);
    });
    if (errors.length) {
      errors[0].tabIndex = -1;
      errors[0].focus();
    }
    return true;
  };

  const postFeedback = async (dialog, form, submitter) => {
    if (form.getAttribute('aria-busy') === 'true') {
      return;
    }
    const data = new FormData(form);
    // Drupal tells its buttons apart by name (Send, or a screenshot's Remove).
    if (submitter?.name && !data.has(submitter.name)) {
      data.append(submitter.name, submitter.value);
    }
    form.setAttribute('aria-busy', 'true');
    let response;
    try {
      response = await fetch(form.action, { method: 'POST', body: data, credentials: 'same-origin' });
    }
    catch (error) {
      // It never arrived: sent the normal way instead.
      form.removeAttribute('aria-busy');
      HTMLFormElement.prototype.submit.call(form);
      return;
    }
    // It arrived, so it's never sent twice: an answer the drawer can't show
    // opens as a page.
    const address = response.url || form.action;
    if (!response.ok || !showFeedback(dialog, await response.text(), address)) {
      window.location.href = address;
      return;
    }
    // Sent: the drawer shows the thanks. Beside pf_search_feedback (opened),
    // so the two counts show how many open the form and leave.
    if (dialog.querySelector('.webform-confirmation') && Array.isArray(window.dataLayer)) {
      window.dataLayer.push({
        event: 'pf_search_feedback_sent',
        search_feedback: data.get('found') || 'none',
        search_mode: data.get('search_mode') || 'all',
      });
    }
  };

  // The feedback form's page, fetched once per address: by openFeedback(), or
  // ahead of the click by prefetchFeedback(). Each is used once (its form is
  // built for one sending) and kept a minute at most, so it's never stale.
  const feedbackPages = new Map();
  const fetchFeedback = (href) => {
    if (!feedbackPages.has(href)) {
      const page = fetch(href, { credentials: 'same-origin' })
        .then(async (response) => ({ ok: response.ok, url: response.url || href, html: await response.text() }));
      page.catch(() => feedbackPages.delete(href));
      feedbackPages.set(href, page);
      setTimeout(() => {
        if (feedbackPages.get(href) === page) {
          feedbackPages.delete(href);
        }
      }, 60000);
    }
    return feedbackPages.get(href);
  };

  // Where the form loads: the form's shape, its lines and boxes breathing as
  // the copies' placeholder does. Unseen for its first .4s (.is-showing after
  // that), so a quick answer opens straight onto the form. Read out at once.
  const feedbackPlaceholder = () => {
    const holder = document.createElement('div');
    holder.className = 'pf-index-feedback-drawer__placeholder';
    holder.setAttribute('role', 'status');
    holder.innerHTML = `<span class="visually-hidden"></span>
      <span class="pf-index-feedback-drawer__bone" aria-hidden="true"></span>
      <span class="pf-index-feedback-drawer__bone pf-index-feedback-drawer__bone--short" aria-hidden="true"></span>
      <span class="pf-index-feedback-drawer__bone pf-index-feedback-drawer__bone--label" aria-hidden="true"></span>
      <span class="pf-index-feedback-drawer__bones" aria-hidden="true"><span></span><span></span><span></span></span>
      <span class="pf-index-feedback-drawer__bone pf-index-feedback-drawer__bone--label" aria-hidden="true"></span>
      <span class="pf-index-feedback-drawer__bone pf-index-feedback-drawer__bone--field" aria-hidden="true"></span>
      <span class="pf-index-feedback-drawer__bone pf-index-feedback-drawer__bone--label" aria-hidden="true"></span>
      <span class="pf-index-feedback-drawer__bone pf-index-feedback-drawer__bone--area" aria-hidden="true"></span>`;
    holder.firstElementChild.textContent = Drupal.t('Loading the form…');
    setTimeout(() => holder.classList.add('is-showing'), 400);
    return holder;
  };

  const openFeedback = async (link, url) => {
    const dialog = feedbackDrawer(link.closest('[data-pf-index]'));
    const body = dialog.querySelector('[data-pf-index-feedback-body]');
    body.replaceChildren(feedbackPlaceholder());
    dialog.showModal();
    dialog.querySelector('h2').focus();
    try {
      const page = await fetchFeedback(url.href);
      feedbackPages.delete(url.href);
      if (!page.ok || !showFeedback(dialog, page.html, page.url)) {
        throw new Error('Not a feedback form');
      }
    }
    catch (error) {
      window.location.href = url.href;
    }
  };

  // What a feedback response says about the visitor's setup, for reproducing
  // what they saw. Coarse on purpose, so it can't single anyone out: browser
  // and system by name and major version (never the whole user-agent string),
  // sizes, and display settings, the site's own and the device's.
  const feedbackDevice = () => {
    const ua = navigator.userAgent;
    const find = (pattern) => (ua.match(pattern) || [])[1];
    const browsers = [
      ['Edge', /Edg(?:A|iOS)?\/(\d+)/],
      ['Opera', /OPR\/(\d+)/],
      ['Samsung Internet', /SamsungBrowser\/(\d+)/],
      ['Firefox', /(?:Firefox|FxiOS)\/(\d+)/],
      ['Chrome', /(?:Chrome|CriOS)\/(\d+)/],
      ['Safari', /Version\/(\d+)[\d.]* (?:Mobile\/\S+ )?Safari/],
    ];
    let browser = 'Other';
    browsers.some(([name, pattern]) => {
      const version = find(pattern);
      if (version) {
        browser = `${name} ${version}`;
      }
      return !!version;
    });
    // An iPad asks for desktop pages as a Mac: a Mac with a touch screen.
    const iPad = /iPad/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
    let os = 'Other';
    if (iPad || /iPhone|iPod/.test(ua)) {
      os = `${iPad ? 'iPadOS' : 'iOS'} ${find(/OS (\d+)_/) || ''}`.trim();
    }
    else if (/Android/.test(ua)) {
      os = `Android ${find(/Android (\d+)/) || ''}`.trim();
    }
    else if (/CrOS/.test(ua)) {
      os = 'ChromeOS';
    }
    else if (/Windows/.test(ua)) {
      os = 'Windows';
    }
    else if (/Mac OS X/.test(ua)) {
      os = 'macOS';
    }
    else if (/Linux/.test(ua)) {
      os = 'Linux';
    }

    const root = document.documentElement;
    const media = (query) => window.matchMedia(query).matches;
    const settings = [`${root.getAttribute('data-pf-theme') || 'default'} reading colors`];
    // The site's Text size sets the root size (_a11y-settings.scss), so it's
    // taken out of the browser's own text size below.
    const siteText = parseInt(root.getAttribute('data-pf-text-size'), 10) || 100;
    if (siteText !== 100) {
      settings.push(`site text ${siteText}%`);
    }
    // The site's Accessibility switches: pf-a11y-font, -spacing, -motion…
    root.classList.forEach((name) => {
      if (name.startsWith('pf-a11y-')) {
        settings.push(`site ${name.slice(8)}`);
      }
    });
    const textZoom = Math.round(parseFloat(getComputedStyle(root).fontSize) / 16 / siteText * 10000);
    if (textZoom !== 100) {
      settings.push(`browser text ${textZoom}%`);
    }
    if (media('(prefers-color-scheme: dark)')) {
      settings.push('device dark mode');
    }
    if (media('(prefers-reduced-motion: reduce)')) {
      settings.push('device reduced motion');
    }
    if (media('(forced-colors: active)')) {
      settings.push('forced colors');
    }
    const ratio = Math.round(window.devicePixelRatio * 100) / 100;
    return {
      browser,
      os,
      viewport: `${window.innerWidth} × ${window.innerHeight}`,
      display: `${window.screen.width} × ${window.screen.height} @${ratio}x`,
      settings: settings.join(', '),
      page_address: window.location.pathname + window.location.search,
    };
  };

  // Feedback answers (palefire_search's "Did you find what you needed?", and
  // the Feedback link beside Search tips, search_feedback "open"). On
  // the way to the feedback Webform, adds what only the browser knows: the
  // screen size and setup (feedbackDevice()), and no results once every late
  // section came back empty. Notes
  // the answer in the dataLayer too, without the words: pf_search has them.
  // A plain click opens the form in the drawer; a new tab gets its page.
  // feedbackAddress() builds the form's address for a link, the same for the
  // click and for prefetchFeedback(), so a page fetched ahead is the one used.
  const feedbackAddress = (link) => {
    const url = new URL(link.href, window.location.href);
    // The Feedback link beside Search tips stays through an in-place search,
    // so its details may be an earlier search's: take the current one's from
    // the answers under the results, without an answer. No answers there (no
    // search yet): only the tab.
    if (link.hasAttribute('data-pf-index-feedback-bar')) {
      const answer = document.querySelector('[data-pf-index-feedback] [data-pf-index-feedback-answer]');
      url.search = '';
      if (answer) {
        new URL(answer.getAttribute('href'), window.location.href).searchParams.forEach((value, key) => {
          if (key !== 'found' && key !== 'screen') {
            url.searchParams.set(key, value);
          }
        });
      }
      else {
        url.searchParams.set('search_mode', new URL(window.location.href).searchParams.get('mode') || 'all');
      }
    }
    let screen = 'phone';
    if (window.matchMedia('(min-width: 62rem)').matches) {
      screen = 'desktop';
    }
    else if (window.matchMedia('(min-width: 48rem)').matches) {
      screen = 'tablet';
    }
    url.searchParams.set('screen', screen);
    Object.entries(feedbackDevice()).forEach(([key, value]) => url.searchParams.set(key, value));
    const empty = document.querySelector('[data-pf-index-empty]');
    if (empty && !empty.hidden) {
      url.searchParams.set('result_count', '0');
    }
    return url;
  };

  const sendFeedback = (event) => {
    const link = event.target.closest?.('[data-pf-index-feedback-answer]');
    if (!link) {
      return;
    }
    const url = feedbackAddress(link);
    link.href = url.href;
    if (Array.isArray(window.dataLayer)) {
      window.dataLayer.push({
        event: 'pf_search_feedback',
        search_feedback: link.dataset.pfIndexFeedbackAnswer,
        search_mode: url.searchParams.get('search_mode') || 'all',
      });
    }
    if (event.type === 'click' && event.button === 0 && !event.defaultPrevented
      && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey
      && typeof HTMLDialogElement === 'function' && link.closest('[data-pf-index]')) {
      event.preventDefault();
      openFeedback(link, url);
    }
  };

  // The form starts loading before the click: on a pointer resting on an
  // answer for 120ms (not one passing over it), on a press (touch, pen or
  // mouse, just before the click) and on keyboard focus. Not where the
  // drawer can't open, nor with Data Saver on.
  let feedbackHover = 0;
  const prefetchFeedback = (event) => {
    const link = event.target.closest?.('[data-pf-index-feedback-answer]');
    if (!link || !link.closest('[data-pf-index]') || typeof HTMLDialogElement !== 'function' || navigator.connection?.saveData) {
      return;
    }
    clearTimeout(feedbackHover);
    if (event.type === 'pointerover') {
      feedbackHover = setTimeout(() => fetchFeedback(feedbackAddress(link).href), 120);
    }
    else {
      fetchFeedback(feedbackAddress(link).href);
    }
  };
  const leaveFeedback = (event) => {
    if (event.target.closest?.('[data-pf-index-feedback-answer]')) {
      clearTimeout(feedbackHover);
    }
  };

  // A search reached by loading its address (the menu's or a landing's search
  // box, a shared link), once per history entry.
  const sendFirstSearch = () => {
    const state = window.history.state || {};
    if (!state.pfSearchSent) {
      sendSearch(window.location.href);
      window.history.replaceState({ ...state, pfSearchSent: true }, '');
    }
  };

  // Moves to another search in place. Anything unexpected falls back to loading
  // the address normally, which always works. "search" marks a new search
  // (the search box), for sendSearch().
  const visit = async (root, url, { focus = null, history = true, search = false } = {}) => {
    const main = root.querySelector('[data-pf-index-main]');
    const rail = main.querySelector('[data-pf-index-form]');
    const railScroll = rail ? rail.scrollTop : 0;

    if (visiting) {
      visiting.abort();
    }
    visiting = new AbortController();
    const { signal } = visiting;
    main.setAttribute('aria-busy', 'true');
    root.classList.add('is-searching');
    Drupal.announce(Drupal.t('Searching'));

    let page;
    try {
      const response = await fetch(url, { signal });
      if (!response.ok) {
        throw new Error(String(response.status));
      }
      // A search that moved to another mode (Special Collections without its
      // filters is a Research one) keeps the address it ended at.
      if (response.redirected) {
        url = response.url;
      }
      page = new DOMParser().parseFromString(await response.text(), 'text/html');
      if (!page.querySelector('[data-pf-index] [data-pf-index-main]') || page.querySelector('[data-big-pipe-placeholder-id]')) {
        throw new Error('Not a page that can be swapped in.');
      }
    }
    catch (error) {
      if (error.name !== 'AbortError') {
        window.location.assign(url);
      }
      return;
    }

    // Before the swap: the new pager's links are relative to this address.
    if (history) {
      const before = window.location.href;
      window.history.pushState({ pfIndex: true, pfSearchSent: true }, '', url);
      if (!search) {
        sendFilters(before, url);
      }
    }
    if (search && history) {
      sendSearch(url);
    }
    document.title = page.title;
    // The analytics section label follows the mode (Special Collections or
    // not, PalefireHooks::preprocessHtml()), so the next search carries it.
    const section = page.documentElement.getAttribute('data-pf-section');
    if (section) {
      document.documentElement.setAttribute('data-pf-section', section);
    }
    Drupal.detachBehaviors(main, drupalSettings, 'unload');
    swap(root, page, '.pf-index__form');
    syncErase(root);
    showMode(swap(root, page, '.pf-index__modes'));
    // The trail is outside the Index, and Special Collections mode adds a step.
    const crumbs = document.querySelectorAll('.pf-breadcrumb__nav');
    const nextCrumbs = page.querySelectorAll('.pf-breadcrumb__nav');
    if (crumbs.length === nextCrumbs.length) {
      crumbs.forEach((crumb, index) => crumb.replaceWith(nextCrumbs[index]));
    }
    // So does the footer: Special Collections mode has Hill's, the others
    // the Main Library's. Swapped only when it changes, so its hours aren't
    // fetched again on every search.
    const footer = document.getElementById('pf-footer');
    const nextFooter = page.getElementById('pf-footer');
    if (footer && nextFooter && footer.classList.contains('pf-footer--special') !== nextFooter.classList.contains('pf-footer--special')) {
      Drupal.detachBehaviors(footer, drupalSettings, 'unload');
      footer.replaceWith(nextFooter);
      Drupal.attachBehaviors(nextFooter, drupalSettings);
    }
    const next = swap(root, page, '[data-pf-index-main]');
    root.classList.remove('is-searching');
    checkSignIn(root);
    next.classList.add('is-arriving');
    Drupal.attachBehaviors(next, drupalSettings);

    const nextRail = next.querySelector('[data-pf-index-form]');
    if (nextRail) {
      nextRail.scrollTop = railScroll;
    }

    // Focus stays on the control where it still exists. Otherwise it goes to
    // the results, so a keyboard user doesn't drop back to the top of the page.
    const target = (focus && root.querySelector(focus)) || next;
    target.focus({ preventScroll: true });

    // Only when the top of the results has gone above the screen.
    if (next.getBoundingClientRect().top < 0) {
      next.scrollIntoView({ behavior: reducedMotion.matches ? 'auto' : 'smooth', block: 'start' });
    }

    const count = next.querySelector('[data-pf-index-count]');
    const words = count && (count.querySelector('.pf-index__total-text') || count);
    Drupal.announce(words ? words.textContent : Drupal.t('Results updated.'));
  };

  // The selector that finds a filter or sort again in the new page.
  const focusFor = (control) => (control.type === 'checkbox' || control.type === 'radio'
    ? `input[name="${CSS.escape(control.name)}"][value="${CSS.escape(control.value)}"]:not(:disabled)`
    : `#${CSS.escape(control.id)}`);

  // True for a plain click on a link to another search on this page.
  const isSearchLink = (event, link) => link
    && !event.defaultPrevented
    && event.button === 0
    && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey
    && !link.hasAttribute('download')
    && (!link.target || link.target === '_self')
    && link.origin === window.location.origin
    && link.pathname === window.location.pathname
    && !link.hash;

  // The drawer's buttons. Runs again each time the results are replaced.
  const enhance = (body) => {
    const dialog = body.querySelector('[data-pf-index-filters]');
    const open = body.querySelector('[data-pf-index-open]');
    const close = body.querySelector('[data-pf-index-close]');
    if (!dialog || !open || !close) {
      return;
    }
    open.addEventListener('click', () => dialog.showModal());
    close.addEventListener('click', () => dialog.close());
    // A click on the backdrop lands on the dialog itself.
    dialog.addEventListener('click', (event) => {
      if (event.target === dialog) {
        dialog.close();
      }
    });
  };

  // Load and error don't bubble, so these listen on the way down.
  const dropEmptyCover = (event) => {
    const image = event.target;
    if (image instanceof HTMLImageElement
      && image.parentElement.matches('.pf-index-row__thumb, .pf-index-row__label-cover')
      && (event.type === 'error' || image.naturalWidth <= 1)) {
      const row = image.closest('.pf-index-row');
      image.parentElement.remove();
      if (!row.querySelector('.pf-index-row__thumb')) {
        row.classList.remove('pf-index-row--image');
      }
    }
  };

  // One that finished before this script ran has no event left to hear. An
  // image still waiting, lazily or on the network, isn't complete.
  const checkCover = (image) => {
    if (image.complete && image.naturalWidth <= 1) {
      dropEmptyCover({ target: image, type: 'error' });
    }
  };

  const readOrder = () => {
    try {
      const order = JSON.parse(window.localStorage.getItem(ORDER_KEY));
      return Array.isArray(order) ? order : [];
    }
    catch (error) {
      return [];
    }
  };

  const writeOrder = (order) => {
    try {
      if (order) {
        window.localStorage.setItem(ORDER_KEY, JSON.stringify(order));
      }
      else {
        window.localStorage.removeItem(ORDER_KEY);
      }
    }
    catch (error) {
      // It still applies until the next page.
    }
  };

  // Slides rows from where they were to where a change puts them.
  const slide = (rows, change) => {
    if (reducedMotion.matches) {
      change();
      return;
    }
    const before = new Map(rows.map((row) => [row, row.getBoundingClientRect().top]));
    change();
    rows.forEach((row) => {
      const distance = before.get(row) - row.getBoundingClientRect().top;
      if (distance) {
        row.animate([{ transform: `translateY(${distance}px)` }, { transform: 'none' }], { duration: 200, easing: 'cubic-bezier(.2, 0, 0, 1)' });
      }
    });
  };

  const icon = (path) => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="${path}"/></svg>`;

  // Source rows the visitor can reorder. Runs again each time results are replaced.
  const setUpSources = (body) => {
    const labels = [...body.querySelectorAll('.pf-index__option input[name="source[]"]')].map((input) => input.closest('.pf-index__option'));
    if (labels.length < 2) {
      return;
    }
    const scope = body.closest('[data-pf-index-main]') || body;
    const sections = [...scope.querySelectorAll('[data-pf-index-source]')];
    const list = labels[0].parentElement;
    const rowsNow = () => [...list.querySelectorAll(':scope > .pf-index__source')];
    const keysNow = () => rowsNow().map((row) => row.dataset.source);

    const reset = document.createElement('button');
    reset.type = 'button';
    reset.className = 'pf-index__source-reset';
    reset.textContent = Drupal.t('Reset order');

    // The move button and handle sit beside the label, because a label can't hold
    // a second control.
    const rows = labels.map((label) => {
      const name = label.querySelector('.pf-index__option-label').textContent.trim();
      const row = document.createElement('div');
      row.className = 'pf-index__source';
      row.dataset.source = label.querySelector('input').value;
      // A source's line (What are these?) and its own narrower choices move
      // with it, under the controls.
      const subs = [];
      for (let next = label.nextElementSibling; next && next.matches('.pf-index__option-about, .pf-index__option--sub'); next = next.nextElementSibling) {
        subs.push(next);
      }
      label.before(row);
      row.append(label);

      const up = document.createElement('button');
      up.type = 'button';
      up.className = 'pf-index__source-up';
      up.setAttribute('aria-label', Drupal.t('Move @source up', { '@source': name }));
      up.innerHTML = icon('M12 19V5M6 11l6-6 6 6');
      row.append(up);

      // For a mouse or finger: the up button does the same with one press or key.
      const grip = document.createElement('span');
      grip.className = 'pf-index__source-grip';
      grip.setAttribute('aria-hidden', 'true');
      grip.title = Drupal.t('Drag to reorder');
      grip.innerHTML = icon('M9 6h.01M15 6h.01M9 12h.01M15 12h.01M9 18h.01M15 18h.01');
      row.append(grip, ...subs);
      return row;
    });
    const firstOrder = rows.map((row) => row.dataset.source);
    const firstSections = [...sections];

    const placeSections = (rank) => {
      if (!sections.length) {
        return;
      }
      const after = sections[sections.length - 1].nextSibling;
      const parent = sections[0].parentElement;
      [...firstSections].sort((a, b) => rank(a.dataset.pfIndexSource) - rank(b.dataset.pfIndexSource)).forEach((section) => parent.insertBefore(section, after));
      sections.sort((a, b) => rank(a.dataset.pfIndexSource) - rank(b.dataset.pfIndexSource));
    };

    const refresh = () => {
      rowsNow().forEach((row, index) => {
        row.querySelector('.pf-index__source-up').setAttribute('aria-disabled', index === 0 ? 'true' : 'false');
      });
      reset.hidden = keysNow().join() === firstOrder.join();
    };

    const rankIn = (order) => (key) => {
      const place = order.indexOf(key);
      return place === -1 ? Infinity : place;
    };

    const apply = (order) => {
      const rank = rankIn(order);
      list.append(...[...rows].sort((a, b) => rank(a.dataset.source) - rank(b.dataset.source)), reset);
      placeSections(rank);
      refresh();
    };

    // Sources this mode doesn't show keep their places for the modes that do.
    const save = () => {
      const keys = keysNow();
      const order = [...keys, ...readOrder().filter((key) => !keys.includes(key))];
      writeOrder(order);
      placeSections(rankIn(order));
      refresh();
    };

    const announce = (row) => {
      const name = row.querySelector('.pf-index__option-label').textContent.trim();
      const keys = keysNow();
      Drupal.announce(Drupal.t('@source moved to position @place of @total.', { '@source': name, '@place': keys.indexOf(row.dataset.source) + 1, '@total': keys.length }));
    };

    list.addEventListener('click', (event) => {
      const up = event.target instanceof Element ? event.target.closest('.pf-index__source-up') : null;
      if (!up || up.getAttribute('aria-disabled') === 'true') {
        return;
      }
      const row = up.closest('.pf-index__source');
      // Moves its neighbor: an element that's moved itself loses focus.
      slide(rowsNow(), () => row.after(row.previousElementSibling));
      save();
      announce(row);
    });

    list.addEventListener('pointerdown', (event) => {
      const grip = event.target instanceof Element ? event.target.closest('.pf-index__source-grip') : null;
      if (!grip || event.button !== 0) {
        return;
      }
      event.preventDefault();
      const row = grip.closest('.pf-index__source');
      grip.setPointerCapture(event.pointerId);
      row.classList.add('is-dragging');
      const start = keysNow().join();

      const move = (moved) => {
        const others = rowsNow().filter((other) => other !== row);
        const next = others.find((other) => {
          const box = other.getBoundingClientRect();
          return moved.clientY < box.top + box.height / 2;
        }) || reset;
        // Moves the rows around it: an element that's moved itself loses the
        // pointer, and the drag would end there.
        const all = rowsNow();
        const from = all.indexOf(row);
        const to = next === reset ? all.length : all.indexOf(next);
        if (to < from) {
          slide(others, () => row.after(...all.slice(to, from)));
        }
        else if (to > from + 1) {
          slide(others, () => row.before(...all.slice(from + 1, to)));
        }
      };
      const end = () => {
        grip.removeEventListener('pointermove', move);
        grip.removeEventListener('pointerup', end);
        grip.removeEventListener('pointercancel', end);
        row.classList.remove('is-dragging');
        if (keysNow().join() !== start) {
          save();
          announce(row);
        }
      };
      grip.addEventListener('pointermove', move);
      grip.addEventListener('pointerup', end);
      grip.addEventListener('pointercancel', end);
    });

    reset.addEventListener('click', () => {
      writeOrder(null);
      apply(firstOrder);
      rowsNow()[0].querySelector('.pf-index__source-up').focus();
      Drupal.announce(Drupal.t('Sources are back in their usual order.'));
    });

    apply(readOrder().length ? readOrder() : firstOrder);
  };

  const setUp = (root) => {
    // The search field's clear button (×): shown while the field has words.
    // It empties the field and puts the cursor back in it; the results stay
    // until the next search.
    syncErase(root);
    root.addEventListener('input', (event) => {
      if (event.target.matches('#pf-index-q')) {
        syncErase(root);
      }
    });
    root.addEventListener('click', (event) => {
      const erase = event.target instanceof Element ? event.target.closest('[data-pf-index-erase]') : null;
      const input = root.querySelector('#pf-index-q');
      if (erase && input) {
        input.value = '';
        syncErase(root);
        input.focus();
      }
    });

    root.addEventListener('load', dropEmptyCover, true);
    root.addEventListener('error', dropEmptyCover, true);

    root.addEventListener('click', (event) => {
      const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
      if (isSearchLink(event, link)) {
        event.preventDefault();
        visit(root, link.pathname + link.search);
      }
    });

    root.addEventListener('submit', (event) => {
      const form = event.target;
      event.preventDefault();
      const dialog = form.closest('[data-pf-index-filters]');
      if (dialog && dialog.open) {
        dialog.close();
      }
      const isFilters = form.matches('[data-pf-index-form]');
      visit(root, addressOf(form), { focus: isFilters ? '[data-pf-index-open]' : '#pf-index-q', search: !isFilters });
    });

    // All sources and the sources under it agree: choosing All clears them,
    // clearing them all chooses All. All can't be cleared by itself: choose a
    // source instead. Before the change below, which runs the search.
    root.addEventListener('click', (event) => {
      // The click has already cleared it: put it back, with no change.
      if (event.target.matches('[data-pf-index-all]') && !event.target.checked) {
        event.preventDefault();
      }
    });
    root.addEventListener('change', (event) => {
      const group = event.target.closest('.pf-index__group');
      const all = group && group.querySelector('[data-pf-index-all]');
      if (!all) {
        return;
      }
      const sources = [...group.querySelectorAll('input[type="checkbox"]:not([data-pf-index-all])')];
      if (event.target === all) {
        sources.forEach((input) => { input.checked = false; });
        all.checked = true;
      }
      else {
        all.checked = !sources.some((input) => input.checked);
      }
    }, true);

    root.addEventListener('change', (event) => {
      const control = event.target;
      const isSort = control.matches('select[form="pf-index-filter-form"]');
      const isYear = control.matches('[data-pf-index-year]');
      const isFilter = wide.matches && (control.matches('[data-pf-index-form] :is(input[type="checkbox"], input[type="radio"], select)') || isYear);
      // A wrong year stays put and says why, rather than running a search.
      if (isFilter && isYear && !control.reportValidity()) {
        return;
      }
      if ((isSort || isFilter) && control.form) {
        visit(root, addressOf(control.form), { focus: focusFor(control) });
      }
    });
  };

  // Once for the whole visit: the page may be gone when Back brings it up.
  const pageStates = () => {
    // Back from signing in, in another tab or by the Back button.
    document.addEventListener('visibilitychange', () => {
      if (document.visibilityState === 'visible') {
        checkSignIn(document.querySelector('[data-pf-index]'));
      }
    });
    window.addEventListener('pageshow', (event) => {
      if (event.persisted) {
        checkSignIn(document.querySelector('[data-pf-index]'));
      }
    });

    // A drawer left open has no place in the wider layout.
    wide.addEventListener('change', () => {
      const dialog = document.querySelector('[data-pf-index-filters]');
      if (wide.matches && dialog && dialog.open) {
        dialog.close();
      }
    });

    window.addEventListener('popstate', (event) => {
      // Swup's own history entries are Swup's to restore.
      if (event.state && event.state.source === 'swup') {
        return;
      }
      const root = document.querySelector('[data-pf-index]');
      if (root) {
        visit(root, window.location.pathname + window.location.search, { history: false });
      }
      else if (event.state && event.state.pfIndex) {
        window.location.reload();
      }
    });
  };

  // Holdings: the items under each library, in the order of the pressed
  // column. Ties keep the catalog's order.
  const collator = new Intl.Collator(document.documentElement.lang || undefined, { numeric: true, sensitivity: 'base' });
  const sortHoldings = (event) => {
    const button = event.target.closest('[data-pf-index-sort]');
    if (!button) {
      return;
    }
    const heading = button.closest('th');
    const table = heading.closest('table');
    const direction = heading.getAttribute('aria-sort') === 'ascending' ? 'descending' : 'ascending';
    table.querySelectorAll('th[aria-sort]').forEach((cell) => cell.removeAttribute('aria-sort'));
    heading.setAttribute('aria-sort', direction);
    const sign = direction === 'ascending' ? 1 : -1;
    const text = (row, selector) => row.querySelector(selector)?.textContent.trim() || '';
    const compare = button.dataset.pfIndexSort === 'status'
      ? (a, b) => (b.dataset.pfIndexAvailable - a.dataset.pfIndexAvailable) || collator.compare(text(a, '.pf-index-row__item-status'), text(b, '.pf-index-row__item-status'))
      : (a, b) => collator.compare(text(a, '.pf-index-row__item-number'), text(b, '.pf-index-row__item-number'))
        || collator.compare(text(a, '.pf-index-row__item-copy'), text(b, '.pf-index-row__item-copy'));
    table.querySelectorAll('tbody').forEach((body) => {
      let run = [];
      const flush = () => {
        if (run.length > 1) {
          const after = run[run.length - 1].nextElementSibling;
          run.sort((a, b) => sign * compare(a, b) || a.dataset.pfIndexOrder - b.dataset.pfIndexOrder)
            .forEach((row) => (after ? after.before(row) : body.append(row)));
        }
        run = [];
      };
      [...body.children].forEach((row) => {
        if (row.classList.contains('pf-index-row__copy-item')) {
          row.dataset.pfIndexOrder ??= String(run.length);
          run.push(row);
        }
        else {
          flush();
        }
      });
      flush();
    });
    Drupal.announce(Drupal.t('Sorted by @column, @direction.', {
      '@column': text(heading, '.pf-index-row__th-text'),
      '@direction': direction === 'ascending' ? Drupal.t('ascending') : Drupal.t('descending'),
    }));
  };

  // Holdings: the catalog's copy numbers, the first time a table opens.
  const askCopies = async (details) => {
    if (!details?.dataset.pfIndexCopies || details.dataset.pfIndexCopiesAsked) {
      return;
    }
    const cells = details.querySelectorAll('[data-pf-index-copy-of]');
    if (!cells.length) {
      return;
    }
    details.dataset.pfIndexCopiesAsked = 'true';
    const controller = new AbortController();
    const timer = window.setTimeout(() => controller.abort(), HOLDINGS_TIMEOUT_MS);
    try {
      const response = await fetch(details.dataset.pfIndexCopies, { signal: controller.signal });
      const copies = response.ok ? await response.json() : {};
      cells.forEach((cell) => {
        const copy = copies[cell.dataset.pfIndexCopyOf];
        if (copy) {
          cell.textContent = String(copy);
        }
      });
      citesChanged();
    }
    catch (error) {
      // The column stays empty.
    }
    finally {
      window.clearTimeout(timer);
    }
  };
  const loadCopies = (event) => {
    if (event.target instanceof HTMLDetailsElement && event.target.open) {
      askCopies(event.target);
    }
  };

  // On a phone the held bar keeps only the count and the sort, one line, so it
  // costs little of the screen. The chosen filters take a line of their own
  // under it, which scrolls away with the page; the Filters button above says
  // how many are chosen. From 36rem they go back into the bar.
  const phone = window.matchMedia('(max-width: 35.98rem)');
  const placeChips = (toolbar) => {
    const chips = toolbar.querySelector(':scope > .pf-index__chips');
    if (!chips) {
      return;
    }
    const place = () => {
      if (!toolbar.isConnected) {
        phone.removeEventListener('change', place);
        return;
      }
      if (phone.matches) {
        toolbar.after(chips);
      }
      else {
        const sort = toolbar.querySelector(':scope > .pf-index__sort');
        if (sort) {
          sort.before(chips);
        }
        else {
          toolbar.append(chips);
        }
      }
      chips.classList.toggle('is-apart', phone.matches);
    };
    place();
    phone.addEventListener('change', place);
  };

  // About this item, in a Catalog record's panel: a text longer than its
  // four lines gets Read more, measured when the panel opens, as the page's
  // width decides what is long. One already given a button keeps it.
  let clampCount = 0;
  const offerReadMore = (text) => {
    if (text.scrollHeight <= text.clientHeight + 1) {
      return;
    }
    clampCount += 1;
    text.id = `pf-index-clamp-${clampCount}`;
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'pf-index-row__about-more';
    button.setAttribute('aria-expanded', 'false');
    button.setAttribute('aria-controls', text.id);
    button.dataset.pfIndexUnclamp = '';
    button.textContent = Drupal.t('Read more');
    text.after(button);
  };

  // A browsed series' description, under its name: past its three lines,
  // Read more, as above. Without JavaScript it shows whole.
  const clampSeries = (text) => {
    text.classList.add('is-clamped');
    offerReadMore(text);
    if (!text.id) {
      text.classList.remove('is-clamped');
    }
  };

  const clampDetails = (event) => {
    const details = event.target;
    if (!(details instanceof HTMLDetailsElement) || !details.open) {
      return;
    }
    details.querySelectorAll('[data-pf-index-clamp]:not([id])').forEach(offerReadMore);
  };

  // A copies panel taller than the screen gets a second Hide at its foot.
  // Closing there brings its toggle back into view and gives it focus, so
  // the visitor stays where the row is.
  const offerClose = (event) => {
    const details = event.target;
    if (!(details instanceof HTMLDetailsElement) || !details.open || !details.dataset.pfIndexCopies) {
      return;
    }
    const close = details.querySelector('[data-pf-index-close-copies]');
    const panel = details.querySelector('.pf-index-row__copies-table');
    if (close && panel) {
      close.hidden = panel.scrollHeight <= window.innerHeight;
    }
  };

  // What are these? shows each source's line (.pf-index__option-about) under
  // its name, and hides them again: a toggle (aria-pressed), so every source is
  // read beside its own checkbox and the list never moves out of reach. The
  // choice is kept in this browser, and put back on the filters each search
  // swaps in (showAbout() from attach). Screen readers have each line as its
  // checkbox's description either way.
  const ABOUT_KEY = 'pfIndexDescribed';
  let described = false;
  try {
    described = window.localStorage.getItem(ABOUT_KEY) === '1';
  }
  catch (e) {
    // Storage blocked: start hidden.
  }
  const showAbout = (button) => {
    button.setAttribute('aria-pressed', String(described));
    button.closest('.pf-index__group')?.classList.toggle('is-described', described);
  };
  const toggleAbout = (event) => {
    const button = event.target.closest('[data-pf-index-about]');
    if (!button) {
      return;
    }
    described = button.getAttribute('aria-pressed') !== 'true';
    try {
      window.localStorage.setItem(ABOUT_KEY, described ? '1' : '0');
    }
    catch (e) {
      // Kept for this page only.
    }
    document.querySelectorAll('[data-pf-index-about]').forEach(showAbout);
  };

  const closeCopies = (event) => {
    const button = event.target.closest('[data-pf-index-close-copies]');
    const details = button && button.closest('details');
    if (!details) {
      return;
    }
    details.open = false;
    const summary = details.querySelector(':scope > summary');
    summary.focus({ preventScroll: true });
    if (summary.getBoundingClientRect().top < 0) {
      summary.scrollIntoView({ behavior: reducedMotion.matches ? 'auto' : 'smooth', block: 'center' });
    }
  };

  const unclamp = (event) => {
    const button = event.target.closest('[data-pf-index-unclamp]');
    const text = button && document.getElementById(button.getAttribute('aria-controls'));
    if (!text) {
      return;
    }
    const whole = button.getAttribute('aria-expanded') !== 'true';
    text.classList.toggle('is-whole', whole);
    button.setAttribute('aria-expanded', String(whole));
    button.textContent = whole ? Drupal.t('Show less') : Drupal.t('Read more');
  };

  // Each key in the search box makes its glow waver and settle, in a little
  // over a second. Picked up from wherever the last key left it, so fast
  // typing never jumps, and a little different each time. It only answers
  // typing, so nothing moves by itself. Emptied, the box stays calm: the
  // placeholder is fainter than typed words, and more light would cost it.
  const stirGlow = ({ target }) => {
    const field = target.closest?.('.pf-index__input')?.closest('.pf-index__field');
    if (!field || !target.value || still() || !field.animate) {
      return;
    }
    let flame = field.querySelector(':scope > .pf-index__flame');
    if (!flame) {
      flame = document.createElement('span');
      flame.className = 'pf-index__flame';
      flame.setAttribute('aria-hidden', 'true');
      field.append(flame);
    }
    const from = Number(window.getComputedStyle(flame).opacity);
    const near = (opacity) => opacity * (.75 + Math.random() * .25);
    flame.getAnimations().forEach((animation) => animation.cancel());
    flame.animate([
      { opacity: from },
      { opacity: near(.85), offset: .16 },
      { opacity: near(.42), offset: .36 },
      { opacity: near(.6), offset: .54 },
      { opacity: near(.2), offset: .76 },
      { opacity: 0 },
    ], { duration: 1300, easing: 'ease-in-out' });
  };

  Drupal.behaviors.palefireIndexSearch = {
    attach(context) {
      once('pf-index-states', 'html').forEach(pageStates);
      once('pf-index-sort', 'html').forEach(() => {
        document.addEventListener('click', sortHoldings);
        // toggle doesn't bubble, so it's caught on the way down.
        document.addEventListener('toggle', loadCopies, true);
        document.addEventListener('toggle', clampDetails, true);
        document.addEventListener('click', unclamp);
        document.addEventListener('toggle', offerClose, true);
        document.addEventListener('click', closeCopies);
        document.addEventListener('click', exportCites);
        document.addEventListener('click', toggleAbout);
        // auxclick: a middle click opens the form in a new tab.
        document.addEventListener('click', sendFeedback);
        document.addEventListener('auxclick', sendFeedback);
        document.addEventListener('input', stirGlow);
        document.addEventListener('pointerover', prefetchFeedback);
        document.addEventListener('pointerout', leaveFeedback);
        document.addEventListener('pointerdown', prefetchFeedback);
        document.addEventListener('focusin', prefetchFeedback);
      });
      once('pf-index', '[data-pf-index]', context).forEach(setUp);
      once('pf-index-modes', '.pf-index__modes', context).forEach(showMode);
      once('pf-index-sent', '[data-pf-index]', context).forEach(sendFirstSearch);
      once('pf-index-sign-in', '[data-pf-index]', context).forEach(checkSignIn);
      once('pf-index-body', '[data-pf-index-body]', context).forEach(enhance);
      once('pf-index-sources', '[data-pf-index-body]', context).forEach(setUpSources);
      once('pf-index-about', '[data-pf-index-about]', context).forEach(showAbout);
      const late = once('pf-index-late', '[data-pf-index-late]', context).map(load);
      if (outcomeFor) {
        sendOutcome(late);
      }
      once('pf-index-results', 'html').forEach(() => {
        document.addEventListener('click', sendResult, true);
        document.addEventListener('auxclick', sendResult, true);
      });
      once('pf-index-where', '.pf-index__toolbar', context).forEach(followSections);
      // Every attach, not once per bar: BigPipe, a swap or a detach of the
      // whole page can change what the dock measures or clear its classes.
      if (document.querySelector('.pf-index__toolbar')) {
        dockToolbar();
      }
      once('pf-index-answer', '[data-pf-index-answer]', context).forEach(fillAnswer);
      once('pf-index-holdings', '[data-pf-index-holdings-url]', context).forEach((rows) => loadHoldings(rows));
      once('pf-index-thumb', '.pf-index-row__thumb img', context).forEach(checkCover);
      once('pf-index-more', '.pf-index-list__pager', context).forEach(setUpMore);
      once('pf-index-chips', '.pf-index__toolbar', context).forEach(placeChips);
      once('pf-index-series-about', '[data-pf-index-series-about]', context).forEach(clampSeries);
      // A page of results, whether it opened here or was swapped in.
      once('pf-index-cites', '[data-pf-index-main]', context).forEach(citesChanged);
    },
    detach(context, settings, trigger) {
      // Only the requests for what is going away. Signed in, BigPipe detaches
      // each piece it fills in (toolbar, messages) while the sections load.
      if (trigger === 'unload') {
        // Leaving the Index (swup): the breadcrumb bar is the next page's.
        if (context === document || context.querySelector?.('.pf-index__toolbar')) {
          undock();
        }
        // The results are going: Zotero's button shouldn't still offer them.
        if (context === document) {
          citesChanged();
        }
        controllers.forEach((element, controller) => {
          if (context === document || context.contains(element)) {
            controller.abort();
          }
        });
      }
    },
  };
}(Drupal, drupalSettings, once));

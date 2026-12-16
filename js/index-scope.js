/**
 * @file
 * Combined Search: the scope menu (js/scope-menu.js) at the start of the
 * search field, in place of the row of modes under it.
 *
 * - The mode links stay in the page, out of sight (.pf-index__bar.has-scope),
 *   for no-script visits and as the menu's truth. An in-place search swaps
 *   the form and the links (index-search.js visit()), so the menu is made
 *   again whenever the form is new.
 * - Choosing a scope runs the search there as its link did: the link itself
 *   is followed, so the search moves in place. With other words typed and
 *   not yet sent, they're sent in the new scope; with none, only the form's
 *   scope changes. The empty field says what the scope searches ("Search
 *   Special Collections", Drupal.palefireScopeMenu.placeholder()).
 * - Each scope's count after a search, once the page's own sources are in:
 *   the sum of its sources' counts. Each scope's page says which sources it
 *   has, with the counts of the site's own; the outside ones are counted
 *   from their sections (/v2/search/source/...), asked for once for each
 *   source and query, without the scope, so most come from the browser's
 *   cache. "+" when a source said "300+" or didn't answer.
 */
((Drupal, once) => {
  const TIMEOUT_MS = 20000;
  const SHORT = { special: 'Special' };

  // A number from "1,203", "300+" or "18 results": [number, more?].
  const reading = (text) => {
    const match = (text || '').match(/[\d.,]+\+?/);
    return match ? [Number(match[0].replace(/[^\d]/g, '')), match[0].endsWith('+')] : null;
  };

  const page = async (url, signal) => {
    const response = await fetch(url, { signal, credentials: 'same-origin' });
    if (!response.ok) {
      throw new Error(String(response.status));
    }
    return new DOMParser().parseFromString(await response.text(), 'text/html');
  };

  // One outside source's count for one query, shared by every scope.
  const sourceCounts = new Map();
  const sourceCount = (url, signal) => {
    const address = new URL(url, window.location.origin);
    address.searchParams.delete('mode');
    const key = address.pathname + address.search;
    if (!sourceCounts.has(key)) {
      sourceCounts.set(key, (async () => {
        // Stopped by a new search, or after TIMEOUT_MS.
        const controller = new AbortController();
        const stop = () => controller.abort();
        signal.addEventListener('abort', stop);
        const timer = window.setTimeout(stop, TIMEOUT_MS);
        try {
          const response = await fetch(key, { signal: controller.signal, credentials: 'same-origin' });
          if (!response.ok) {
            return null;
          }
          const template = document.createElement('template');
          template.innerHTML = await response.text();
          const list = template.content.querySelector('.pf-index-list');
          if (!list) {
            return null;
          }
          return list.dataset.pfIndexTotal === '0' ? [0, false] : reading(list.dataset.pfIndexCount || list.dataset.pfIndexTotal);
        }
        catch (error) {
          sourceCounts.delete(key);
          return null;
        }
        finally {
          window.clearTimeout(timer);
          signal.removeEventListener('abort', stop);
        }
      })());
    }
    return sourceCounts.get(key);
  };

  // A scope's count: its page's own sources plus its outside ones.
  const scopeCount = async (url, signal) => {
    const doc = await page(url, signal);
    const main = doc.querySelector('[data-pf-index] [data-pf-index-main]');
    if (!main) {
      return null;
    }
    const late = [...main.querySelectorAll('[data-pf-index-late]')];
    const outside = new Set(late.map((holder) => holder.closest('[data-pf-index-source]')?.dataset.pfIndexSource));
    let total = 0;
    let more = false;
    let known = false;
    main.querySelectorAll('[data-pf-index-form] input[name="source[]"]:not(:disabled)').forEach((input) => {
      if (outside.has(input.value)) {
        return;
      }
      const number = reading(input.closest('.pf-index__option')?.querySelector('.pf-index__count')?.textContent);
      if (number) {
        total += number[0];
        more = more || number[1];
        known = true;
      }
    });
    const counts = await Promise.all(late.map((holder) => sourceCount(holder.dataset.pfIndexLate, signal)));
    counts.forEach((number) => {
      if (number) {
        total += number[0];
        more = more || number[1];
        known = true;
      }
      else {
        more = true;
      }
    });
    if (!known) {
      return null;
    }
    return { text: `${total.toLocaleString('en-US')}${more ? '+' : ''}` };
  };

  // Once the page's own search and its outside sources are in.
  const settled = (root, signal) => new Promise((resolve) => {
    const done = () => !root.classList.contains('is-searching') && !root.querySelector('[data-pf-index-late].is-searching');
    if (done()) {
      resolve();
      return;
    }
    const watch = new MutationObserver(() => {
      if (done()) {
        watch.disconnect();
        resolve();
      }
    });
    watch.observe(root, { attributes: true, attributeFilter: ['class'], subtree: true });
    signal.addEventListener('abort', () => watch.disconnect());
  });

  const idle = () => new Promise((resolve) => {
    (window.requestIdleCallback || ((fn) => window.setTimeout(fn, 300)))(resolve, { timeout: 2000 });
  });

  // Each page's Feedback and Search tips placement, for detach to put them
  // back before the results are swapped out.
  const shelves = new WeakMap();
  const wide = window.matchMedia('(min-width: 62rem)');

  const setup = (root) => {
    const head = root.querySelector('.pf-index__head');
    const bar = root.querySelector('.pf-index__bar');
    if (!head || !bar || !Drupal.palefireScopeMenu) {
      return;
    }

    // Feedback and Search tips: under the sources where the sources are in
    // the page (from 62rem, with results), otherwise over the field. Their
    // card (#pf-index-tips) stays where it is: it opens from its button
    // wherever that is.
    const shelved = [bar.querySelector('.pf-index__feedback-open'), bar.querySelector('.pf-index__tips-open')].filter(Boolean);
    // Export citations goes with them: first in the bar and last on the shelf,
    // so the space it keeps while there's nothing to export is at an edge.
    const cites = [bar.querySelector('.pf-index__export-open')].filter(Boolean);
    // What's new goes last, on a line of its own; its place otherwise is the
    // page's end (search-changes.html.twig).
    const newsHome = root.querySelector('[data-pf-index-news]');
    const news = newsHome ? [...newsHome.children] : [];
    let shelf = null;
    const home = () => {
      newsHome?.append(...news);
      bar.prepend(...cites, ...shelved);
      bar.querySelector('.pf-index__modes')?.after(...cites, ...shelved);
      root.classList.remove('has-shelf');
    };
    const place = () => {
      const rail = root.querySelector('[data-pf-index-main] [data-pf-index-filters]');
      if (!shelved.length || !wide.matches || !rail) {
        home();
        return;
      }
      if (!shelf || !rail.contains(shelf)) {
        shelf = document.createElement('div');
        shelf.className = 'pf-index__shelf';
        rail.append(shelf);
      }
      shelf.append(...shelved, ...cites, ...news);
      root.classList.add('has-shelf');
    };
    shelves.set(root, { home, place });
    wide.addEventListener('change', place);
    place();

    // With words searched, they are the title ("green lantern"), "Combined
    // Search" moves to the kicker, and a line under it gives the total and
    // the scope ("12 results in Special Collections") once the menu has
    // counted. The label over the results, which said the same, goes. Read
    // out: "Results for green lantern". The landing keeps its title.
    const title = head.querySelector('.pf-index__title');
    const place2 = head.querySelector('.pf-index__kicker-place');
    const was = { title: title?.textContent, kicker: place2?.textContent, page: document.title };
    let sum = null;
    let shown = null;
    const tally = (results) => {
      if (!sum || !shown) {
        return;
      }
      const count = results?.[shown.value];
      const where = shown.value === 'all' ? Drupal.t('across the Libraries') : Drupal.t('in @scope', { '@scope': shown.label });
      if (!count || !count.text) {
        sum.textContent = Drupal.t('Results @where', { '@where': where });
      }
      else {
        sum.textContent = count.text === '1' ? Drupal.t('1 result @where', { '@where': where }) : Drupal.t('@count results @where', { '@count': count.text, '@where': where });
      }
    };
    const titled = (query, scope) => {
      if (!title) {
        return;
      }
      if (!query) {
        root.classList.remove('is-titled');
        title.textContent = was.title;
        if (place2) {
          place2.textContent = was.kicker;
        }
        sum?.remove();
        sum = null;
        shown = null;
        return;
      }
      root.classList.add('is-titled');
      if (place2) {
        place2.textContent = title.dataset.pfIndexTitle || was.title;
      }
      title.dataset.pfIndexTitle = was.title;
      const lead = document.createElement('span');
      lead.className = 'visually-hidden';
      lead.textContent = Drupal.t('Results for ');
      title.replaceChildren(lead, query);
      if (!sum) {
        sum = document.createElement('p');
        sum.className = 'pf-index__sum';
      }
      title.after(sum);
      shown = scope;
      tally(job?.query === query ? job.results : null);
      document.title = `${query} | ${was.page}`;
    };
    // What each scope covers: the Combined Search drawer's lines, in the page.
    const about = (value) => document.getElementById(`pf-panel-mode-${value}-about`)?.textContent.trim() || '';
    // The counting for the words searched now: { query, results, controller }.
    // A new scope for the same words keeps it; new words start again.
    let job = null;
    let menu = null;

    const make = () => {
      const form = head.querySelector('.pf-index__form');
      const field = form && form.querySelector('.pf-index__field');
      const input = form && form.querySelector('#pf-index-q');
      const links = [...head.querySelectorAll('.pf-index__modes a')];
      if (!field || !input || !links.length || field.querySelector('.pf-scope')) {
        return;
      }
      const scopes = links.map((link) => {
        const value = new URL(link.href).searchParams.get('mode') || 'all';
        const label = link.textContent.trim();
        return { value, label, short: SHORT[value] ? Drupal.t(SHORT[value]) : label, about: about(value), link };
      });
      const currentLink = links.find((link) => link.hasAttribute('aria-current'));
      const current = currentLink ? scopes[links.indexOf(currentLink)].value : (form.querySelector('input[type="hidden"][name="mode"]')?.value || 'all');
      // The empty field names the scope. In Special Collections the field
      // types examples while it's empty (index-flair.js), and puts this back
      // when they stop.
      const named = (value) => {
        input.dataset.pfIndexPlaceholder = Drupal.palefireScopeMenu.placeholder(value);
        input.placeholder = input.dataset.pfIndexPlaceholder;
      };

      menu = Drupal.palefireScopeMenu.create({
        scopes,
        current,
        onChoose: (value) => {
          const typed = input.value.trim();
          if (!typed) {
            // Its examples are the old scope's: stopped as typing stops them.
            input.dispatchEvent(new Event('input', { bubbles: true }));
          }
          named(value);
          if (typed && typed === input.defaultValue.trim()) {
            // The search as it is, in the other scope: its link, in place.
            scopes.find((scope) => scope.value === value).link.click();
            return;
          }
          let mode = form.querySelector('input[type="hidden"][name="mode"]');
          if (value === 'all') {
            mode?.remove();
          }
          else {
            if (!mode) {
              mode = document.createElement('input');
              mode.type = 'hidden';
              mode.name = 'mode';
              input.closest('.pf-index__entry').after(mode);
            }
            mode.value = value;
          }
          if (typed) {
            form.requestSubmit();
          }
        },
      });
      menu.root.append(menu.list);
      field.prepend(menu.root);
      bar.classList.add('has-scope');
      named(current);

      // The counts, for the words this page searched.
      const query = input.defaultValue.trim();
      titled(query, scopes.find((scope) => scope.value === current));
      if (!query) {
        return;
      }
      if (job && job.query === query) {
        menu.setCounts(job.results);
        tally(job.results);
        return;
      }
      job?.controller.abort();
      const controller = new AbortController();
      const { signal } = controller;
      const results = Object.fromEntries(scopes.map((scope) => [scope.value, { busy: true }]));
      job = { query, results, controller };
      menu.setCounts(results);
      tally(results);
      (async () => {
        await settled(root, signal);
        await idle();
        if (signal.aborted) {
          return;
        }
        await Promise.all(scopes.map(async (scope) => {
          try {
            results[scope.value] = await scopeCount(scope.link.href, signal);
          }
          catch (error) {
            results[scope.value] = null;
          }
          // To the menu there is now, which an in-place search may have made.
          if (!signal.aborted) {
            menu.setCounts(results);
            tally(results);
          }
        }));
      })();
    };

    make();
    // An in-place search puts a new form in the head.
    new MutationObserver(make).observe(head, { childList: true });
  };

  Drupal.behaviors.palefireIndexScope = {
    attach(context) {
      once('pf-index-scope', '[data-pf-index]', context).forEach(setup);
      // New results: Feedback and Search tips under their sources again.
      document.querySelectorAll('[data-pf-index]').forEach((root) => {
        if (root.contains(context)) {
          shelves.get(root)?.place();
        }
      });
    },
    detach(context, settings, trigger) {
      // Results about to be swapped out: theirs first, back over the field.
      if (trigger === 'unload') {
        document.querySelectorAll('[data-pf-index]').forEach((root) => {
          if (root.contains(context) && context.querySelector?.('.pf-index__shelf')) {
            shelves.get(root)?.home();
          }
        });
      }
    },
  };
})(Drupal, once);

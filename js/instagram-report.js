/**
 * @file
 * Instagram figures by month, quarter and year
 * (includes/instagram-report.html.twig, Drupal\palefire\InstagramStats).
 *
 * - Month / Quarter / Year and the chart's figure: the switches show (they
 *   are hidden without JavaScript) and redraw the chart, the table, the
 *   period's figures and its posts from the data in data-pf-ig.
 * - By month the chart shows two years at a time, the last two first; the
 *   Years list picks others, and picking a month outside them (a row, the
 *   pinned bar's steps) moves the chart to its years.
 * - The table opens on the periods since the nightly pull began (Dec
 *   2024); a Show button under it adds the earlier ones, and picking an
 *   earlier period anywhere shows them too.
 * - The bars become buttons that pick a period. Only the picked one is in
 *   the tab order; the arrow keys, Home and End move along the bars.
 * - The table sorts by any column: its headers become buttons, and the
 *   column sorted by says so (aria-sort).
 * - The table's column for the chart's figure is washed in the accent
 *   (is-charted), so the chart and its column read together.
 * - A row picks its period too: its name is a button (pressed for the one
 *   shown), and a click anywhere else on the row does the same, unless
 *   it ends a drag to select its numbers.
 * - A quarter's or year's most viewed posts are ranked from its months'
 *   own, which the data carries.
 * - The bars grow into place when the chart comes into view, and change
 *   height when the figure changes; the period's figures count up from zero
 *   when they come into view and roll to a new period's. None of it when
 *   motion is reduced. Screen readers get each figure whole, never a
 *   number on its way.
 * - Once the report's own controls scroll away, a bar pinned under the site
 *   header carries them: the period before and after, the period shown,
 *   Month / Quarter / Year and the chart's figure. It works the report's
 *   own switches, so the two always agree, and it is out of reach (inert)
 *   while hidden.
 * - On a wide report the chart also stands on its side beside the table,
 *   pinned as the table scrolls by: a bar a period, newest at the top, the
 *   picked one in the accent, with its figure under them. It repeats the
 *   chart for the eye only (hidden from screen readers, who have the table
 *   itself); a click on a bar picks its period, as the chart's bars do.
 */
(function (Drupal, once) {
  'use strict';

  const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.classList.contains('pf-a11y-motion');
  const number = (n) => n.toLocaleString('en-US');
  const compact = (n) => {
    if (n >= 10000) {
      return Math.round(n / 1000) + 'K';
    }
    if (n >= 1000) {
      return (Math.round(n / 100) / 10) + 'K';
    }
    return String(n);
  };
  const BY = { month: 'by month', quarter: 'by quarter', year: 'by year' };
  const HEAD = { month: 'Month', quarter: 'Quarter', year: 'Year' };
  const HINT = { month: 'Pick a bar or a row to see its month', quarter: 'Pick a bar or a row to see its quarter', year: 'Pick a bar or a row to see its year' };
  const BEFORE = { month: 'Month before', quarter: 'Quarter before', year: 'Year before' };
  const AFTER = { month: 'Month after', quarter: 'Quarter after', year: 'Year after' };
  const TICKS = ['01', '04', '07', '10'];
  const ease = (t) => 1 - Math.pow(1 - t, 4);

  // Rolls a figure's number from one value to another.
  function roll(node, from, to, ms) {
    cancelAnimationFrame(node.pfIgFrame || 0);
    if (reduced() || from === to) {
      node.textContent = number(to);
      return;
    }
    const start = performance.now();
    const step = (now) => {
      const t = Math.min(1, (now - start) / ms);
      node.textContent = number(Math.round(from + (to - from) * ease(t)));
      if (t < 1) {
        node.pfIgFrame = requestAnimationFrame(step);
      }
    };
    node.pfIgFrame = requestAnimationFrame(step);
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

  function report(root) {
    let data;
    try {
      data = JSON.parse(root.dataset.pfIg || '{}');
    }
    catch (e) {
      return;
    }
    if (!data.grains || !data.grains.month || !data.grains.month.length) {
      return;
    }
    let marks = [];
    try {
      marks = JSON.parse(root.dataset.pfIgMarks || '[]');
    }
    catch (e) {
      marks = [];
    }
    const state = {
      grain: 'month',
      metric: data.metric,
      selected: data.selected,
      // The month a change of grouping keeps in view: the one picked, or
      // the last whole month inside a quarter or year picked.
      anchor: data.selected,
      sort: 'period',
      dir: -1,
      // The later of the two years the chart shows by month.
      until: 0,
      // Whether the table shows the periods before the pull too.
      all: false,
    };
    const q = (selector) => root.querySelector(selector);
    const grainSwitch = q('[data-pf-ig-grains]');
    const metricSwitch = q('[data-pf-ig-metrics]');
    const bars = q('[data-pf-ig-bars]');
    const rows = q('[data-pf-ig-rows]');
    const live = q('[data-pf-ig-live]');
    const hint = q('[data-pf-ig-hint]');
    const table = q('.pf-ig__table');
    const more = q('[data-pf-ig-more]');
    // A period wholly before the pull's first month.
    const older = (p) => !!data.recent && p.months[p.months.length - 1] < data.recent;
    const yearsBox = q('[data-pf-ig-years]');
    const yearsPick = yearsBox ? yearsBox.querySelector('select') : null;
    const months = data.grains.month;
    const lastYear = +months[months.length - 1].key.slice(0, 4);
    const firstYear = +months[0].key.slice(0, 4);
    // The two years holding a month: pairs counted back from the last year.
    const until = (key) => lastYear - 2 * Math.floor((lastYear - +key.slice(0, 4)) / 2);
    state.until = until(state.selected);
    const labels = {};
    data.metrics.forEach((m) => {
      labels[m.key] = m;
    });
    // Each figure's name in the chart ("Likes on posts").
    const title = (key) => labels[key].title || labels[key].label;

    const periods = () => data.grains[state.grain];
    // The periods with any figure kept, for the table and the side list:
    // a month with no records at all is left out, as the chart steps over it.
    const kept = () => periods().filter((p) => Object.keys(p.values).some((k) => p.values[k] !== null));
    const current = () => periods().find((p) => p.key === state.selected) || periods()[periods().length - 1];

    // The period of this grain holding a month, or the last one.
    function holding(month) {
      const list = periods();
      return (list.find((p) => p.months.indexOf(month) !== -1) || list[list.length - 1]).key;
    }

    function postsFor(period) {
      let list = [];
      period.months.forEach((m) => {
        list = list.concat(data.posts[m] || []);
      });
      list.sort((a, b) => b.score - a.score || (b.sort > a.sort ? 1 : -1));
      return list.slice(0, 5);
    }

    // The period's figures, with the change on the same period a year
    // before ("2026-09" on "2025-09", "2026-Q3" on "2025-Q3", "2026" on
    // "2025"), which leaves out the swing of the school year.
    // from: 'zero' counts every figure up from zero (the first time), else
    // each rolls from the one shown.
    function stats(from) {
      const list = periods();
      const index = list.indexOf(current());
      const period = list[index];
      const ago = (parseInt(period.key.slice(0, 4), 10) - 1) + period.key.slice(4);
      const prev = list.find((p) => p.key === ago) || null;
      q('[data-pf-ig-period]').textContent = period.label;
      root.querySelectorAll('.pf-ig__figure').forEach((fig) => {
        const key = fig.dataset.metric;
        const v = period.values[key];
        const pv = prev ? prev.values[key] : null;
        const shown = fig.querySelector('.pf-ig__number');
        const said = fig.querySelector('.pf-ig__said');
        const was = from === 'zero' ? 0 : fig.pfIgValue;
        fig.pfIgValue = v;
        said.textContent = v === null ? Drupal.t('Not kept yet') : number(v);
        if (v === null) {
          cancelAnimationFrame(shown.pfIgFrame || 0);
          shown.textContent = '–';
        }
        else {
          roll(shown, typeof was === 'number' ? was : 0, v, from === 'zero' ? 1400 : 700);
        }
        const change = fig.querySelector('.pf-ig__change');
        change.textContent = '';
        if (v === null) {
          change.textContent = Drupal.t('Kept from @since', { '@since': labels[key].since });
        }
        else if (period.partial[key]) {
          change.textContent = Drupal.t('Part of the period');
        }
        else if (pv !== null && pv > 0 && !prev.partial[key]) {
          const pct = Math.round((v - pv) / pv * 100);
          const delta = el('span', 'pf-ig__delta' + (labels[key].neutral ? '' : (pct > 0 ? ' is-up' : (pct < 0 ? ' is-down' : ''))));
          const arrow = el('span', 'pf-ig__arrow', pct > 0 ? '↑' : (pct < 0 ? '↓' : ''));
          arrow.setAttribute('aria-hidden', 'true');
          delta.append(arrow, (pct > 0 ? '+' : (pct < 0 ? '−' : '')) + Math.abs(pct) + '%');
          change.append(delta, ' ' + Drupal.t('vs. @period', { '@period': prev.label }));
        }
        else {
          change.textContent = Drupal.t('No @period to compare', { '@period': period.label.replace(period.key.slice(0, 4), ago.slice(0, 4)) });
        }
      });
    }

    // The bars for the figure shown: from its first kept period, each run of
    // periods without it as one break ({gap, from, to}), so the bars stay
    // side by side. The template draws the opening figure the same way.
    function shown() {
      const out = [];
      let gap = null;
      const from = state.until - 1;
      const inView = (p) => state.grain !== 'month' || (+p.key.slice(0, 4) >= from && +p.key.slice(0, 4) <= state.until);
      periods().filter(inView).forEach((p) => {
        if (p.values[state.metric] === null) {
          if (out.length) {
            gap = { gap: true, from: gap ? gap.from : p.label, to: p.label };
          }
          return;
        }
        if (gap) {
          out.push(gap);
          gap = null;
        }
        out.push(p);
      });
      return out;
    }

    function heights() {
      const list = shown();
      const top = Math.max(1, ...list.map((p) => (p.gap ? 0 : p.values[state.metric]) || 0));
      return list.map((p) => {
        const v = p.gap ? null : p.values[state.metric];
        return v === null ? 0 : Math.round(v / top * 10000) / 100;
      });
    }

    // A bar's words for screen readers.
    function words(p) {
      const v = p.values[state.metric];
      const label = title(state.metric);
      if (v === null) {
        return Drupal.t('@period: @figure not kept yet', { '@period': p.label, '@figure': label });
      }
      return Drupal.t('@period: @figure @n', { '@period': p.label, '@figure': label, '@n': number(v) }) + (p.partial[state.metric] ? ', ' + Drupal.t('part of the period') : '');
    }

    function drawBars(rise) {
      const list = shown();
      const h = heights();
      bars.textContent = '';
      bars.removeAttribute('aria-hidden');
      bars.setAttribute('aria-label', Drupal.t('Pick a period'));
      bars.style.setProperty('--pf-ig-n', list.length);
      root.classList.toggle('is-few', list.length < 8);
      bars.classList.toggle('is-many', list.length > 30);
      if (!list.length) {
        bars.append(el('li', 'pf-ig__none', Drupal.t('No @figure on record for these years.', { '@figure': title(state.metric).toLowerCase() })));
      }
      // A year's name at its first bar shown, which a break or a later start
      // may move off its first period.
      let group = '';
      const starts = list.map((p) => {
        if (p.gap) {
          return false;
        }
        const start = p.group !== group;
        group = p.group;
        return start;
      });
      list.forEach((p, i) => {
        if (p.gap) {
          const li = el('li', 'pf-ig__col pf-ig__col--gap');
          li.style.setProperty('--pf-ig-i', i);
          const words = p.from === p.to ? Drupal.t('No records, @month', { '@month': p.from }) : Drupal.t('No records, @from – @to', { '@from': p.from, '@to': p.to });
          li.title = words;
          const sign = el('span', 'pf-ig__gap', '//');
          sign.setAttribute('aria-hidden', 'true');
          li.append(sign, el('span', 'visually-hidden', words));
          bars.append(li);
          return;
        }
        const month = p.key.slice(5, 7);
        const li = el('li', 'pf-ig__col');
        li.style.setProperty('--pf-ig-i', i);
        li.classList.toggle('is-group-start', starts[i]);
        // Quarters over many years: on a narrow chart every other year is
        // named, counted back from the last, so the names don't run together.
        li.classList.toggle('is-alt-group', state.grain === 'quarter' && (lastYear - +p.key.slice(0, 4)) % 2 === 1);
        // A year with only a bar or two (Dec 2024) has no room for its name.
        if (starts[i]) {
          const next = starts.findIndex((o, j) => j > i && o);
          li.classList.toggle('is-short-group', (next === -1 ? list.length : next) - i < 3);
        }
        li.classList.toggle('is-tick', state.grain !== 'month' || TICKS.indexOf(month) !== -1);
        const button = el('button', 'pf-ig__pick');
        button.type = 'button';
        button.dataset.key = p.key;
        const box = el('span', 'pf-ig__bar-box');
        box.setAttribute('aria-hidden', 'true');
        box.append(el('span', 'pf-ig__value'), el('span', 'pf-ig__bar'));
        const label = el('span', 'pf-ig__label');
        label.setAttribute('aria-hidden', 'true');
        label.append(el('span', 'pf-ig__group', starts[i] ? p.group : ''), el('span', 'pf-ig__short', p.short));
        button.append(box, label, el('span', 'visually-hidden'));
        li.append(button);
        mark(li, p.key);
        bars.append(li);
        li.querySelector('.pf-ig__bar').style.setProperty('--pf-ig-h', (rise ? 0 : h[i]) + '%');
      });
      paintBars();
      if (rise) {
        // One frame at zero, then the heights, so the bars grow.
        requestAnimationFrame(() => requestAnimationFrame(() => paintBars()));
      }
    }

    // An event in the period that holds its day: a dashed line at its place
    // in the period, numbered as in the key.
    function mark(li, key) {
      marks.forEach((m, n) => {
        const y = +key.slice(0, 4);
        const q = key.indexOf('-Q') !== -1 ? +key.slice(-1) : 0;
        const mo = key.length === 7 ? +key.slice(5, 7) : 0;
        const start = Date.UTC(y, mo ? mo - 1 : (q ? (q - 1) * 3 : 0), 1);
        const end = Date.UTC(y, mo ? mo : (q ? q * 3 : 12), 1);
        const day = Date.parse(m.day + 'T00:00:00Z');
        if (day >= start && day < end) {
          const line = el('span', 'pf-ig__event');
          line.setAttribute('aria-hidden', 'true');
          line.style.setProperty('--pf-ig-at', ((day - start) / (end - start) * 100).toFixed(2) + '%');
          line.append(el('span', 'pf-igi__mark-no', String(n + 1)));
          li.append(line);
        }
      });
    }

    // Heights, values, partial and selected marks, without rebuilding.
    function paintBars() {
      const list = shown();
      const h = heights();
      bars.querySelectorAll('.pf-ig__col').forEach((li, i) => {
        const p = list[i];
        if (!p || p.gap) {
          return;
        }
        const v = p.values[state.metric];
        const picked = p.key === state.selected;
        li.classList.toggle('is-partial', !!p.partial[state.metric]);
        li.classList.toggle('is-empty', v === null);
        li.classList.toggle('is-selected', picked);
        li.querySelector('.pf-ig__bar').style.setProperty('--pf-ig-h', h[i] + '%');
        li.querySelector('.pf-ig__value').textContent = v === null ? '' : compact(v);
        const button = li.querySelector('.pf-ig__pick');
        button.setAttribute('aria-pressed', String(picked));
        button.tabIndex = picked ? 0 : -1;
        button.querySelector('.visually-hidden').textContent = words(p);
      });
    }

    function drawTable() {
      const list = kept();
      const key = state.sort;
      list.sort((a, b) => {
        if (key === 'period') {
          return (a.key > b.key ? 1 : -1) * state.dir;
        }
        const av = a.values[key];
        const bv = b.values[key];
        // Periods without the figure go last, whichever way.
        if (av === null || bv === null) {
          return av === null ? (bv === null ? 0 : 1) : -1;
        }
        return (av - bv) * state.dir || (a.key > b.key ? -1 : 1);
      });
      rows.textContent = '';
      list.forEach((p) => {
        const tr = el('tr');
        tr.dataset.key = p.key;
        tr.classList.toggle('is-older', older(p));
        tr.classList.toggle('is-selected', p.key === state.selected);
        const th = el('th');
        th.scope = 'row';
        const pick = el('button', 'pf-ig__row-pick', p.label);
        pick.type = 'button';
        pick.setAttribute('aria-pressed', String(p.key === state.selected));
        th.append(pick);
        tr.append(th);
        data.metrics.forEach((m) => {
          const v = p.values[m.key];
          const fp = v === null && p.from_posts ? p.from_posts[m.key] : undefined;
          if (fp !== undefined) {
            // Views of the month's posts, where the account's are not on
            // record: marked apart from the account's figures.
            const td = el('td', 'is-from-posts', number(fp));
            const mark = el('span', 'pf-ig__mark', '†');
            mark.setAttribute('aria-hidden', 'true');
            td.append(mark, el('span', 'visually-hidden', ' ' + Drupal.t('(views of the month’s posts)')));
            tr.append(td);
            return;
          }
          const td = el('td', p.partial[m.key] ? 'is-partial' : '', v === null ? '–' : number(v));
          if (p.partial[m.key]) {
            const mark = el('span', 'pf-ig__mark', '*');
            mark.setAttribute('aria-hidden', 'true');
            td.append(mark, el('span', 'visually-hidden', ' ' + Drupal.t('(part of the period)')));
          }
          tr.append(td);
        });
        rows.append(tr);
      });
      markColumn();
      syncMore();
      root.querySelectorAll('.pf-ig__table thead th').forEach((th) => {
        const sorted = th.dataset.sort === state.sort;
        if (sorted) {
          th.setAttribute('aria-sort', state.dir > 0 ? 'ascending' : 'descending');
        }
        else {
          th.removeAttribute('aria-sort');
        }
      });
    }

    // The Show button: how many earlier periods wait, or none.
    const NOUN = { month: ['month', 'months'], quarter: ['quarter', 'quarters'], year: ['year', 'years'] };
    function syncMore() {
      if (!more) {
        return;
      }
      const n = kept().filter(older).length;
      table.classList.toggle('is-all', state.all);
      more.hidden = !n;
      more.setAttribute('aria-expanded', String(state.all));
      more.textContent = state.all
        ? Drupal.t('Hide the earlier @periods', { '@periods': Drupal.t(NOUN[state.grain][1]) })
        : Drupal.formatPlural(n, 'Show 1 earlier @period', 'Show @count earlier @periods', { '@period': Drupal.t(NOUN[state.grain][0]), '@periods': Drupal.t(NOUN[state.grain][1]) });
    }

    function drawPosts() {
      const period = current();
      const list = postsFor(period);
      const ol = q('[data-pf-ig-posts]');
      q('[data-pf-ig-posts-when]').textContent = period.label;
      // Older posts have no views on record, so they are ranked by likes.
      q('[data-pf-ig-posts-by]').textContent = list.length && list.every((post) => post.liked) ? Drupal.t('Most liked posts') : Drupal.t('Most viewed posts');
      ol.textContent = '';
      if (!list.length) {
        // Before the pull, months have counts but no single posts.
        ol.append(el('li', 'pf-ig__post pf-ig__post--none', older(period) && data.listed ? Drupal.t('Posts are listed one by one from @month.', { '@month': data.listed }) : Drupal.t('No posts in this period.')));
        return;
      }
      // A thumbnail column only once some post in the list has one; the
      // picture repeats the caption's link, so it is out of the tab order
      // and hidden from screen readers.
      const thumbs = list.some((post) => post.thumb);
      ol.classList.toggle('has-thumbs', thumbs);
      list.forEach((post, i) => {
        const li = el('li', 'pf-ig__post');
        const rank = el('span', 'pf-ig__rank', String(i + 1));
        rank.setAttribute('aria-hidden', 'true');
        let thumb = null;
        if (thumbs) {
          thumb = el(post.thumb ? 'a' : 'span', 'pf-ig__thumb');
          thumb.setAttribute('aria-hidden', 'true');
          if (post.thumb) {
            thumb.href = post.url;
            thumb.target = '_blank';
            thumb.rel = 'noopener';
            thumb.tabIndex = -1;
            const img = el('img');
            img.src = post.thumb;
            img.alt = '';
            img.width = 64;
            img.height = 64;
            img.loading = 'lazy';
            img.decoding = 'async';
            thumb.append(img);
          }
        }
        const body = el('div', 'pf-ig__post-body');
        const caption = el('p', 'pf-ig__caption');
        const link = el('a', '', post.caption);
        link.href = post.url;
        link.target = '_blank';
        link.rel = 'noopener';
        link.append(el('span', 'visually-hidden', ' ' + Drupal.t('(on Instagram, opens in a new tab)')));
        caption.append(link);
        const figures = [];
        if (post.views) {
          figures.push(Drupal.t('@n views', { '@n': number(post.views) }));
        }
        // Older posts carry likes and comments only.
        if (!post.liked) {
          figures.push(Drupal.t('@n reached', { '@n': number(post.reach) }));
        }
        figures.push(
          Drupal.t('@n likes', { '@n': number(post.likes) }),
          Drupal.t('@n comments', { '@n': number(post.comments) }),
        );
        if (!post.liked) {
          figures.push(
            Drupal.t('@n shares', { '@n': number(post.shares) }),
            Drupal.t('@n saves', { '@n': number(post.saves) }),
          );
        }
        body.append(el('p', 'pf-ig__post-meta', post.type + ' · ' + post.date), caption, el('p', 'pf-ig__post-figures', figures.join(' · ')));
        li.append(...[rank, thumb, body].filter(Boolean));
        ol.append(li);
      });
    }

    function titles() {
      const by = Drupal.t(BY[state.grain]);
      q('[data-pf-ig-chart-title]').textContent = title(state.metric);
      q('[data-pf-ig-chart-by]').textContent = by;
      q('[data-pf-ig-table-by]').textContent = by;
      q('[data-pf-ig-period-head]').textContent = Drupal.t(HEAD[state.grain]);
      if (hint) {
        hint.textContent = Drupal.t(HINT[state.grain]);
      }
    }

    // The chart on its side beside the table (side()); drawSide() keeps it
    // on the report's state, reusing its rows while the grouping holds so
    // the bars glide to a new figure.
    let sided = null;
    function drawSide() {
      if (!sided) {
        return;
      }
      // The figure's own bars, newest first, without the breaks.
      const list = shown().filter((p) => !p.gap).reverse();
      const top = Math.max(1, ...list.map((p) => p.values[state.metric] || 0));
      sided.title.textContent = title(state.metric) + ' ';
      sided.title.append(el('span', '', Drupal.t(BY[state.grain])));
      const keys = list.map((p) => p.key).join();
      if (sided.keys !== keys) {
        sided.list.textContent = '';
        list.forEach((p) => {
          const li = el('li', 'pf-ig__side-row');
          li.dataset.key = p.key;
          const track = el('span', 'pf-ig__side-track');
          track.append(el('span', 'pf-ig__side-bar'));
          li.append(el('span', 'pf-ig__side-label', p.label), track);
          sided.list.append(li);
        });
        sided.keys = keys;
      }
      [...sided.list.children].forEach((li, i) => {
        const p = list[i];
        const v = p.values[state.metric];
        li.classList.toggle('is-selected', p.key === state.selected);
        li.classList.toggle('is-partial', !!p.partial[state.metric]);
        li.querySelector('.pf-ig__side-bar').style.transform = 'scaleX(' + (v === null ? 0 : v / top) + ')';
      });
      const v = current().values[state.metric];
      sided.when.textContent = current().label;
      sided.value.textContent = v === null || v === undefined ? '–' : number(v);
    }

    // The chart's figure's column in the table: its header and cells.
    function markColumn() {
      const index = data.metrics.findIndex((m) => m.key === state.metric) + 1;
      root.querySelectorAll('.pf-ig__table tr').forEach((tr) => {
        [...tr.children].forEach((cell, i) => cell.classList.toggle('is-charted', i === index));
      });
    }

    // The pinned bar (dock()); syncDock() keeps it on the report's state.
    let docked = null;
    function syncDock() {
      drawSide();
      markColumn();
      if (!docked) {
        return;
      }
      const list = periods();
      const index = list.indexOf(current());
      docked.period.textContent = current().label;
      docked.before.setAttribute('aria-label', Drupal.t(BEFORE[state.grain]));
      docked.after.setAttribute('aria-label', Drupal.t(AFTER[state.grain]));
      docked.before.setAttribute('aria-disabled', String(index <= 0));
      docked.after.setAttribute('aria-disabled', String(index >= list.length - 1));
      docked.grains.forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.grain === state.grain)));
      docked.pick.value = state.metric;
      const v = current().values[state.metric];
      docked.name.textContent = title(state.metric);
      docked.value.textContent = v === null || v === undefined ? '–' : number(v);
    }

    function select(key, focus) {
      state.selected = key;
      const held = current().months;
      const whole = held.filter((m) => m <= data.selected);
      state.anchor = whole.length ? whole[whole.length - 1] : held[held.length - 1];
      // An earlier period shows the table's earlier rows.
      if (!state.all && older(current())) {
        state.all = true;
        syncMore();
      }
      // A month outside the two years shown moves the chart to its own.
      if (state.grain === 'month' && until(key) !== state.until) {
        state.until = until(key);
        syncYears();
        drawBars(false);
      }
      else {
        paintBars();
      }
      stats();
      drawPosts();
      rows.querySelectorAll('tr').forEach((tr) => {
        tr.classList.toggle('is-selected', tr.dataset.key === key);
        const pick = tr.querySelector('.pf-ig__row-pick');
        if (pick) {
          pick.setAttribute('aria-pressed', String(tr.dataset.key === key));
        }
      });
      if (focus) {
        const button = bars.querySelector('[data-key="' + key + '"]');
        if (button) {
          button.focus();
        }
      }
      live.textContent = Drupal.t('Showing @period.', { '@period': current().label });
      syncDock();
    }

    // Years, by month: the pairs back from the last year, the last first.
    function syncYears() {
      if (!yearsBox) {
        return;
      }
      yearsBox.hidden = state.grain !== 'month' || !yearsPick.options.length;
      yearsPick.value = String(state.until);
    }
    if (yearsBox && lastYear > firstYear + 1) {
      for (let y = lastYear; y >= firstYear; y -= 2) {
        const option = el('option', '', y - 1 < firstYear ? String(y) : (y - 1) + '–' + y);
        option.value = String(y);
        yearsPick.append(option);
      }
      yearsPick.addEventListener('change', () => {
        state.until = +yearsPick.value;
        // The last month of those years with any figure, so a bar stays
        // picked and in the tab order.
        const from = state.until - 1;
        const inView = kept().filter((p) => +p.key.slice(0, 4) >= from && +p.key.slice(0, 4) <= state.until);
        if (inView.length) {
          select(inView[inView.length - 1].key, false);
        }
        drawBars(!reduced());
        live.textContent = Drupal.t('The chart shows @years.', { '@years': yearsPick.selectedOptions[0].textContent });
      });
      syncYears();
    }

    if (more) {
      more.addEventListener('click', () => {
        state.all = !state.all;
        syncMore();
      });
      syncMore();
    }

    // Switches.
    grainSwitch.hidden = false;
    metricSwitch.hidden = false;
    q('[data-pf-ig-sort-hint]').hidden = false;
    if (hint) {
      hint.hidden = false;
    }
    grainSwitch.querySelectorAll('[data-grain]').forEach((button) => {
      button.addEventListener('click', () => {
        if (button.dataset.grain === state.grain) {
          return;
        }
        state.grain = button.dataset.grain;
        state.selected = holding(state.anchor);
        if (state.grain === 'month') {
          state.until = until(state.selected);
        }
        syncYears();
        grainSwitch.querySelectorAll('[data-grain]').forEach((b) => b.setAttribute('aria-pressed', String(b === button)));
        titles();
        drawBars(!reduced());
        drawTable();
        stats();
        drawPosts();
        live.textContent = Drupal.t('Grouped @by. Showing @period.', { '@by': Drupal.t(BY[state.grain]), '@period': current().label });
        syncDock();
      });
    });
    metricSwitch.querySelectorAll('[data-metric]').forEach((button) => {
      button.addEventListener('click', () => {
        state.metric = button.dataset.metric;
        metricSwitch.querySelectorAll('[data-metric]').forEach((b) => b.setAttribute('aria-pressed', String(b === button)));
        titles();
        // Each figure starts and breaks where its own records do.
        drawBars(false);
        live.textContent = Drupal.t('The chart shows @figure.', { '@figure': title(state.metric) });
        syncDock();
      });
    });

    // Bars: a click picks; arrows, Home and End move.
    bars.addEventListener('click', (event) => {
      const button = event.target.closest('.pf-ig__pick');
      if (button) {
        select(button.dataset.key, false);
      }
    });
    bars.addEventListener('keydown', (event) => {
      const list = shown().filter((p) => !p.gap);
      const index = list.findIndex((p) => p.key === state.selected);
      const moves = { ArrowLeft: index - 1, ArrowRight: index + 1, Home: 0, End: list.length - 1 };
      if (!list.length || !(event.key in moves)) {
        return;
      }
      event.preventDefault();
      const next = Math.max(0, Math.min(list.length - 1, moves[event.key]));
      select(list[next].key, true);
    });

    // Rows: the name's button, or a click anywhere on the row. A click that
    // ends a drag over the numbers leaves the selection to be copied.
    rows.addEventListener('click', (event) => {
      const tr = event.target.closest('tr[data-key]');
      if (!tr) {
        return;
      }
      const chosen = window.getSelection ? String(window.getSelection()) : '';
      if (!event.target.closest('.pf-ig__row-pick') && chosen !== '') {
        return;
      }
      if (tr.dataset.key !== state.selected) {
        select(tr.dataset.key, false);
      }
    });

    // Table headers sort.
    root.querySelectorAll('.pf-ig__table thead th').forEach((th) => {
      const inner = th.querySelector('.pf-ig__th');
      const button = el('button', 'pf-ig__sort');
      button.type = 'button';
      button.append(inner);
      th.append(button);
      button.addEventListener('click', () => {
        const key = th.dataset.sort;
        state.dir = state.sort === key ? -state.dir : -1;
        state.sort = key;
        drawTable();
      });
    });

    // The pinned bar: built here, so without the script there is none.
    function dock() {
      const head = q('.pf-ig__head');
      const wrap = el('div', 'pf-ig__dock');
      const bar = el('div', 'pf-ig__dock-bar');
      bar.setAttribute('role', 'group');
      bar.setAttribute('aria-label', Drupal.t('Report controls'));
      bar.inert = true;
      const arrow = (glyph) => {
        const b = el('button', 'pf-ig__step');
        b.type = 'button';
        const g = el('span', '', glyph);
        g.setAttribute('aria-hidden', 'true');
        b.append(g);
        return b;
      };
      const before = arrow('‹');
      const after = arrow('›');
      const period = el('span', 'pf-ig__dock-period');
      const stepper = el('div', 'pf-ig__stepper');
      stepper.append(before, period, after);
      const step = (by) => {
        const list = periods();
        const next = list.indexOf(current()) + by;
        if (next >= 0 && next < list.length) {
          select(list[next].key, false);
        }
      };
      before.addEventListener('click', () => step(-1));
      after.addEventListener('click', () => step(1));

      const switches = el('div', 'pf-ig__switch pf-ig__dock-grains');
      switches.setAttribute('role', 'group');
      switches.setAttribute('aria-label', Drupal.t('Group by'));
      const grains = [...grainSwitch.querySelectorAll('[data-grain]')].map((source) => {
        const b = el('button', 'pf-ig__tab');
        b.type = 'button';
        b.dataset.grain = source.dataset.grain;
        // The whole word, or its first letter on a narrow report; the
        // button is named by the word either way.
        b.setAttribute('aria-label', source.textContent.trim());
        const long = el('span', 'pf-ig__long', source.textContent.trim());
        const brief = el('span', 'pf-ig__brief', source.textContent.trim().charAt(0));
        long.setAttribute('aria-hidden', 'true');
        brief.setAttribute('aria-hidden', 'true');
        b.append(long, brief);
        b.addEventListener('click', () => source.click());
        switches.append(b);
        return b;
      });

      const figure = el('span', 'pf-ig__dock-figure');
      figure.setAttribute('aria-hidden', 'true');
      const name = el('span', 'pf-ig__dock-name');
      const value = el('span', 'pf-ig__dock-value');
      figure.append(name, ' ', value);

      const label = el('label', 'pf-ig__dock-pick');
      const said = el('span', 'visually-hidden', Drupal.t('Figure in the chart'));
      const pick = el('select', 'form-select form-select-sm');
      data.metrics.forEach((m) => {
        const option = el('option', '', m.label);
        option.value = m.key;
        pick.append(option);
      });
      pick.addEventListener('change', () => {
        const source = metricSwitch.querySelector('[data-metric="' + pick.value + '"]');
        if (source) {
          source.click();
        }
      });
      label.append(said, pick);

      bar.append(stepper, switches, figure, label);
      wrap.append(bar);
      head.after(wrap);
      docked = { before, after, period, grains, pick, name, value };
      syncDock();

      // Shown once the report's own controls have gone up under the site
      // header, until the report itself has (the sticky box stops at its
      // end, and the bar goes with it).
      const show = (on) => {
        if (!on && bar.contains(document.activeElement)) {
          const pressed = grainSwitch.querySelector('[aria-pressed="true"]');
          if (pressed) {
            pressed.focus({ preventScroll: true });
          }
        }
        wrap.classList.toggle('is-docked', on);
        bar.inert = !on;
        document.documentElement.classList.toggle('pf-ig-docked', on);
      };
      if ('IntersectionObserver' in window) {
        const top = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--pf-header-h')) || 49;
        let gone = false;
        let inView = false;
        const observer = new IntersectionObserver((entries) => {
          entries.forEach((entry) => {
            if (entry.target === head) {
              gone = !entry.isIntersecting && entry.boundingClientRect.top < top;
            }
            else {
              inView = entry.isIntersecting;
            }
          });
          show(gone && inView);
        }, { rootMargin: '-' + Math.round(top) + 'px 0px 0px 0px' });
        observer.observe(head);
        observer.observe(root);
      }
    }

    // The chart on its side: the table, its Show button and its note move
    // into a split with it, which only puts them side by side on a wide
    // report (the styles).
    function side() {
      const wrap = q('.pf-ig__table-wrap');
      const note = q('.pf-ig__note');
      const split = el('div', 'pf-ig__split');
      const main = el('div', 'pf-ig__split-main');
      const panel = el('div', 'pf-ig__side');
      panel.setAttribute('aria-hidden', 'true');
      const title = el('p', 'pf-ig__side-title');
      const list = el('ol', 'pf-ig__side-list');
      const now = el('p', 'pf-ig__side-now');
      const when = el('span', 'pf-ig__side-when');
      const value = el('span', 'pf-ig__side-value');
      now.append(when, value);
      panel.append(title, list, now);
      wrap.before(split);
      main.append(wrap);
      if (more) {
        main.append(more);
      }
      if (note) {
        main.append(note);
      }
      split.append(main, panel);
      list.addEventListener('click', (event) => {
        const row = event.target.closest('.pf-ig__side-row');
        if (row) {
          select(row.dataset.key, false);
        }
      });
      sided = { title, list, when, value, keys: null };
    }

    titles();
    drawBars(false);
    drawTable();
    side();
    dock();
    drawSide();

    // Each figure's number is shown to the eye; screen readers read the
    // whole figure beside it.
    root.querySelectorAll('.pf-ig__number').forEach((shown) => {
      shown.setAttribute('aria-hidden', 'true');
      shown.after(el('span', 'visually-hidden pf-ig__said', shown.textContent));
    });

    // The first time each comes into view, the figures count up and the
    // bars grow. Until then the styles hold them (html.pf-js .pf-ig:not(...)),
    // so the page never shows them whole first.
    const chart = q('.pf-ig__chart');
    const figures = q('.pf-ig__figures');
    const zero = () => root.querySelectorAll('.pf-ig__number').forEach((shown) => {
      if (shown.textContent !== '–') {
        shown.textContent = '0';
      }
    });
    const reveal = (node) => {
      if (node === figures) {
        root.classList.add('is-counted');
        stats('zero');
      }
      else {
        chart.classList.add('is-shown');
      }
    };
    if (reduced() || !('IntersectionObserver' in window)) {
      stats();
      root.classList.add('is-counted');
      chart.classList.add('is-shown');
    }
    else {
      zero();
      const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            observer.unobserve(entry.target);
            reveal(entry.target);
          }
        });
      }, { threshold: 0.2 });
      observer.observe(figures);
      observer.observe(chart);
    }
  }

  // Insights and long-term reach: their figures fade in the first time
  // they come into view, where the report counts its own up.
  function fade(root) {
    const figures = root.querySelector('.pf-ig__figures');
    if (!figures || reduced() || !('IntersectionObserver' in window)) {
      root.classList.add('is-counted');
      return;
    }
    const observer = new IntersectionObserver((entries) => {
      if (entries.some((entry) => entry.isIntersecting)) {
        observer.disconnect();
        root.classList.add('is-counted');
      }
    });
    observer.observe(figures);
  }

  Drupal.behaviors.pfInstagramReport = {
    attach(context) {
      once('pf-ig', '[data-pf-ig]', context).forEach(report);
      once('pf-igi', '[data-pf-igi]', context).forEach(fade);
      once('pf-igr', '[data-pf-igr]', context).forEach(fade);
    },
  };
})(Drupal, once);

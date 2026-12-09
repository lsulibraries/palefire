/**
 * @file
 * Instagram figures by month, quarter and year
 * (includes/instagram-report.html.twig, Drupal\palefire\InstagramStats).
 *
 * - Month / Quarter / Year and the chart's figure: the switches show (they
 *   are hidden without JavaScript) and redraw the chart, the table, the
 *   period's figures and its posts from the data in data-pf-ig.
 * - The bars become buttons that pick a period. Only the picked one is in
 *   the tab order; the arrow keys, Home and End move along the bars.
 * - The table sorts by any column: its headers become buttons, and the
 *   column sorted by says so (aria-sort).
 * - A quarter's or year's most viewed posts are ranked from its months'
 *   own, which the data carries.
 * - The bars grow into place when the chart comes into view, and change
 *   height when the figure changes, unless motion is reduced.
 */
(function (Drupal, once) {
  'use strict';

  const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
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
  const TICKS = ['01', '04', '07', '10'];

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
    const state = {
      grain: 'month',
      metric: data.metric,
      selected: data.selected,
      // The month a change of grouping keeps in view: the one picked, or
      // the last whole month inside a quarter or year picked.
      anchor: data.selected,
      sort: 'period',
      dir: -1,
    };
    const q = (selector) => root.querySelector(selector);
    const grainSwitch = q('[data-pf-ig-grains]');
    const metricSwitch = q('[data-pf-ig-metrics]');
    const bars = q('[data-pf-ig-bars]');
    const rows = q('[data-pf-ig-rows]');
    const live = q('[data-pf-ig-live]');
    const labels = {};
    data.metrics.forEach((m) => {
      labels[m.key] = m;
    });

    const periods = () => data.grains[state.grain];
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

    // The period's figures, with the change since the one before.
    function stats() {
      const list = periods();
      const index = list.indexOf(current());
      const period = list[index];
      const prev = index > 0 ? list[index - 1] : null;
      q('[data-pf-ig-period]').textContent = period.label;
      root.querySelectorAll('.pf-ig__figure').forEach((fig) => {
        const key = fig.dataset.metric;
        const v = period.values[key];
        const pv = prev ? prev.values[key] : null;
        fig.querySelector('.pf-ig__number').textContent = v === null ? '–' : number(v);
        let change = '';
        if (v === null) {
          change = Drupal.t('Kept from @since', { '@since': labels[key].since });
        }
        else if (period.partial[key]) {
          change = Drupal.t('Part of the period');
        }
        else if (pv !== null && pv > 0 && !prev.partial[key]) {
          const pct = Math.round((v - pv) / pv * 100);
          change = (pct > 0 ? '+' : (pct < 0 ? '−' : '')) + Math.abs(pct) + '% ' + Drupal.t('on @period', { '@period': prev.label });
        }
        fig.querySelector('.pf-ig__change').textContent = change;
      });
    }

    function heights() {
      const list = periods();
      const top = Math.max(1, ...list.map((p) => p.values[state.metric] || 0));
      return list.map((p) => {
        const v = p.values[state.metric];
        return v === null ? 0 : Math.round(v / top * 10000) / 100;
      });
    }

    // A bar's words for screen readers.
    function words(p) {
      const v = p.values[state.metric];
      const label = labels[state.metric].label;
      if (v === null) {
        return Drupal.t('@period: @figure not kept yet', { '@period': p.label, '@figure': label });
      }
      return Drupal.t('@period: @figure @n', { '@period': p.label, '@figure': label, '@n': number(v) }) + (p.partial[state.metric] ? ', ' + Drupal.t('part of the period') : '');
    }

    function drawBars(rise) {
      const list = periods();
      const h = heights();
      bars.textContent = '';
      bars.removeAttribute('aria-hidden');
      bars.setAttribute('aria-label', Drupal.t('Pick a period'));
      bars.style.setProperty('--pf-ig-n', list.length);
      root.classList.toggle('is-few', list.length < 8);
      list.forEach((p, i) => {
        const month = p.key.slice(5, 7);
        const li = el('li', 'pf-ig__col');
        li.style.setProperty('--pf-ig-i', i);
        li.classList.toggle('is-group-start', p.group_start);
        li.classList.toggle('is-tick', state.grain !== 'month' || TICKS.indexOf(month) !== -1);
        const button = el('button', 'pf-ig__pick');
        button.type = 'button';
        button.dataset.key = p.key;
        const box = el('span', 'pf-ig__bar-box');
        box.setAttribute('aria-hidden', 'true');
        box.append(el('span', 'pf-ig__value'), el('span', 'pf-ig__bar'));
        const label = el('span', 'pf-ig__label');
        label.setAttribute('aria-hidden', 'true');
        label.append(el('span', 'pf-ig__group', p.group_start ? p.group : ''), el('span', 'pf-ig__short', p.short));
        button.append(box, label, el('span', 'visually-hidden'));
        li.append(button);
        bars.append(li);
        li.querySelector('.pf-ig__bar').style.setProperty('--pf-ig-h', (rise ? 0 : h[i]) + '%');
      });
      paintBars();
      if (rise) {
        // One frame at zero, then the heights, so the bars grow.
        requestAnimationFrame(() => requestAnimationFrame(() => paintBars()));
      }
    }

    // Heights, values, partial and selected marks, without rebuilding.
    function paintBars() {
      const list = periods();
      const h = heights();
      bars.querySelectorAll('.pf-ig__col').forEach((li, i) => {
        const p = list[i];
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
      const list = periods().slice();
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
        tr.classList.toggle('is-selected', p.key === state.selected);
        const th = el('th', '', p.label);
        th.scope = 'row';
        tr.append(th);
        data.metrics.forEach((m) => {
          const v = p.values[m.key];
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

    function drawPosts() {
      const period = current();
      const list = postsFor(period);
      const ol = q('[data-pf-ig-posts]');
      q('[data-pf-ig-posts-when]').textContent = period.label;
      ol.textContent = '';
      if (!list.length) {
        ol.append(el('li', 'pf-ig__post pf-ig__post--none', Drupal.t('No posts in this period.')));
        return;
      }
      list.forEach((post, i) => {
        const li = el('li', 'pf-ig__post');
        const rank = el('span', 'pf-ig__rank', String(i + 1));
        rank.setAttribute('aria-hidden', 'true');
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
        figures.push(
          Drupal.t('@n reached', { '@n': number(post.reach) }),
          Drupal.t('@n likes', { '@n': number(post.likes) }),
          Drupal.t('@n comments', { '@n': number(post.comments) }),
          Drupal.t('@n shares', { '@n': number(post.shares) }),
          Drupal.t('@n saves', { '@n': number(post.saves) }),
        );
        body.append(el('p', 'pf-ig__post-meta', post.type + ' · ' + post.date), caption, el('p', 'pf-ig__post-figures', figures.join(' · ')));
        li.append(rank, body);
        ol.append(li);
      });
    }

    function titles() {
      const by = Drupal.t(BY[state.grain]);
      q('[data-pf-ig-chart-title]').textContent = labels[state.metric].label;
      q('[data-pf-ig-chart-by]').textContent = by;
      q('[data-pf-ig-table-by]').textContent = by;
      q('[data-pf-ig-period-head]').textContent = Drupal.t(HEAD[state.grain]);
    }

    function select(key, focus) {
      state.selected = key;
      const months = current().months;
      const whole = months.filter((m) => m <= data.selected);
      state.anchor = whole.length ? whole[whole.length - 1] : months[months.length - 1];
      paintBars();
      stats();
      drawPosts();
      rows.querySelectorAll('tr').forEach((tr) => tr.classList.toggle('is-selected', tr.dataset.key === key));
      if (focus) {
        const button = bars.querySelector('[data-key="' + key + '"]');
        if (button) {
          button.focus();
        }
      }
      live.textContent = Drupal.t('Showing @period.', { '@period': current().label });
    }

    // Switches.
    grainSwitch.hidden = false;
    metricSwitch.hidden = false;
    q('[data-pf-ig-sort-hint]').hidden = false;
    grainSwitch.querySelectorAll('[data-grain]').forEach((button) => {
      button.addEventListener('click', () => {
        if (button.dataset.grain === state.grain) {
          return;
        }
        state.grain = button.dataset.grain;
        state.selected = holding(state.anchor);
        grainSwitch.querySelectorAll('[data-grain]').forEach((b) => b.setAttribute('aria-pressed', String(b === button)));
        titles();
        drawBars(!reduced());
        drawTable();
        stats();
        drawPosts();
        live.textContent = Drupal.t('Grouped @by. Showing @period.', { '@by': Drupal.t(BY[state.grain]), '@period': current().label });
      });
    });
    metricSwitch.querySelectorAll('[data-metric]').forEach((button) => {
      button.addEventListener('click', () => {
        state.metric = button.dataset.metric;
        metricSwitch.querySelectorAll('[data-metric]').forEach((b) => b.setAttribute('aria-pressed', String(b === button)));
        titles();
        paintBars();
        live.textContent = Drupal.t('The chart shows @figure.', { '@figure': labels[state.metric].label });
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
      const list = periods();
      const index = list.findIndex((p) => p.key === state.selected);
      const moves = { ArrowLeft: index - 1, ArrowRight: index + 1, Home: 0, End: list.length - 1 };
      if (!(event.key in moves)) {
        return;
      }
      event.preventDefault();
      const next = Math.max(0, Math.min(list.length - 1, moves[event.key]));
      select(list[next].key, true);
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

    titles();
    drawBars(false);
    drawTable();

    // The bars grow the first time the chart comes into view.
    const chart = q('.pf-ig__chart');
    if (!reduced() && 'IntersectionObserver' in window) {
      const box = chart.getBoundingClientRect();
      if (box.top > window.innerHeight || box.bottom < 0) {
        chart.classList.add('is-waiting');
        const observer = new IntersectionObserver((entries) => {
          if (entries.some((entry) => entry.isIntersecting)) {
            chart.classList.remove('is-waiting');
            observer.disconnect();
          }
        }, { threshold: 0.3 });
        observer.observe(chart);
      }
    }
  }

  Drupal.behaviors.pfInstagramReport = {
    attach(context) {
      once('pf-ig', '[data-pf-ig]', context).forEach(report);
    },
  };
})(Drupal, once);

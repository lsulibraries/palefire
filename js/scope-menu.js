/**
 * @file
 * The scope menu: where Combined Search looks (All, Research, Special
 * Collections, Website), as a boxed button at the start of the search field
 * that opens a list of the scopes, each with what it covers and, on the
 * search page, how many results it has (_scope-menu.scss).
 *
 * It's made by script over controls that work without it: the search page's
 * mode links (js/index-scope.js) and the Combined Search drawer's radios
 * (below), which stay in the page, out of sight, and stay the truth.
 *
 * A listbox: the button opens it and focus moves into it. Up and Down move
 * through the scopes, Home and End go to the first and last, a letter goes
 * to the next scope it starts, Enter or Space chooses, Escape closes and
 * goes back to the button, and Tab closes and moves on. The scope under the
 * pointer or the arrow keys has the 9% plate; the chosen one, the accent's
 * rule. All comes first, on its own; the others are parts of it, so they
 * follow a hairline as a group headed "Narrow to" (read out as the group's
 * name). The button's name is "Search in" and the scope; on a phone it shows
 * a short name ("Special"), and the full one is still the one read out.
 *
 * Drupal.palefireScopeMenu.create({ scopes, current, onChoose }) returns
 * { root, list, setCurrent(value), setCounts(counts), close() }. The caller
 * places root (the button) in the field and list where it should open:
 * inside root to float over the page, or after the field to open in place.
 */
((Drupal, once) => {
  let made = 0;
  const NS = 'http://www.w3.org/2000/svg';

  const chevron = () => {
    const svg = document.createElementNS(NS, 'svg');
    svg.setAttribute('class', 'pf-scope__chevron');
    svg.setAttribute('viewBox', '0 0 12 12');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('focusable', 'false');
    const path = document.createElementNS(NS, 'path');
    path.setAttribute('d', 'M2 4.25 6 8.25l4-4');
    svg.append(path);
    return svg;
  };

  // What the empty field says for each scope.
  const placeholder = (value) => ({
    research: Drupal.t('Search articles, books and databases'),
    special: Drupal.t('Search Special Collections'),
    website: Drupal.t('Search library pages'),
  })[value] || Drupal.t('Search everything');

  const span = (className, text = '') => {
    const element = document.createElement('span');
    element.className = className;
    element.textContent = text;
    return element;
  };

  /**
   * Makes a scope menu.
   *
   * @param {object} options
   *   scopes: [{ value, label, short, about }], in order; current: the chosen
   *   value; onChoose(value): called when another one is chosen.
   *
   * @return {object}
   *   The menu (see the file's comment).
   */
  const create = ({ scopes, current, onChoose }) => {
    made += 1;
    const id = `pf-scope-${made}`;
    let chosen = scopes.some((scope) => scope.value === current) ? current : scopes[0].value;
    let active = -1;
    // Letters typed in the list, to find a scope by its name.
    let typed = '';
    let typedTimer = 0;

    const root = document.createElement('div');
    root.className = 'pf-scope';
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'pf-scope__button';
    button.setAttribute('aria-haspopup', 'listbox');
    button.setAttribute('aria-expanded', 'false');
    button.setAttribute('aria-controls', `${id}-list`);
    const long = span('pf-scope__long');
    const short = span('pf-scope__short');
    short.setAttribute('aria-hidden', 'true');
    button.append(span('visually-hidden', `${Drupal.t('Search in')}: `), long, short, chevron());
    root.append(button);

    const list = document.createElement('ul');
    list.className = 'pf-scope__list';
    list.id = `${id}-list`;
    list.setAttribute('role', 'listbox');
    list.setAttribute('aria-label', Drupal.t('Search in'));
    list.tabIndex = -1;
    list.hidden = true;
    // All, then the rest as a group headed "Narrow to".
    let group = null;
    const options = scopes.map((scope, i) => {
      const option = document.createElement('li');
      option.className = 'pf-scope__option';
      option.id = `${id}-${scope.value}`;
      option.setAttribute('role', 'option');
      option.dataset.value = scope.value;
      const count = span('pf-scope__count');
      count.hidden = true;
      option.append(span('pf-scope__name', scope.label), count);
      if (scope.about) {
        option.append(span('pf-scope__about', scope.about));
      }
      if (i > 0 && scopes[0].value === 'all') {
        if (!group) {
          const item = document.createElement('li');
          item.className = 'pf-scope__part';
          item.setAttribute('role', 'presentation');
          const label = span('pf-scope__part-label', Drupal.t('Narrow to'));
          label.id = `${id}-part`;
          group = document.createElement('ul');
          group.className = 'pf-scope__group';
          group.setAttribute('role', 'group');
          group.setAttribute('aria-labelledby', label.id);
          item.append(label, group);
          list.append(item);
        }
        group.append(option);
      }
      else {
        list.append(option);
      }
      return option;
    });

    const index = (value) => scopes.findIndex((scope) => scope.value === value);

    const setActive = (next) => {
      active = Math.max(0, Math.min(options.length - 1, next));
      options.forEach((option, i) => option.classList.toggle('is-active', i === active));
      list.setAttribute('aria-activedescendant', options[active].id);
      options[active].scrollIntoView({ block: 'nearest' });
    };

    const setCurrent = (value) => {
      const i = index(value);
      if (i < 0) {
        return;
      }
      chosen = value;
      long.textContent = scopes[i].label;
      short.textContent = scopes[i].short || scopes[i].label;
      options.forEach((option) => option.setAttribute('aria-selected', String(option.dataset.value === value)));
    };

    const outside = (event) => {
      if (!root.contains(event.target) && !list.contains(event.target)) {
        close(false);
      }
    };

    const open = () => {
      if (!list.hidden) {
        return;
      }
      list.hidden = false;
      typed = '';
      root.classList.add('is-open');
      button.setAttribute('aria-expanded', 'true');
      setActive(index(chosen));
      list.focus({ preventScroll: true });
      document.addEventListener('pointerdown', outside, true);
    };

    // Closes it; back to the button unless focus is moving on by itself.
    function close(toButton = true) {
      if (list.hidden) {
        return;
      }
      list.hidden = true;
      root.classList.remove('is-open');
      button.setAttribute('aria-expanded', 'false');
      list.removeAttribute('aria-activedescendant');
      document.removeEventListener('pointerdown', outside, true);
      if (toButton) {
        button.focus();
      }
    }

    const choose = (i) => {
      const { value } = scopes[i];
      close();
      if (value !== chosen) {
        setCurrent(value);
        onChoose(value);
      }
    };

    button.addEventListener('click', () => (list.hidden ? open() : close()));
    button.addEventListener('keydown', (event) => {
      if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        open();
      }
    });

    list.addEventListener('keydown', (event) => {
      const keys = {
        ArrowDown: () => setActive(active + 1),
        ArrowUp: () => setActive(active - 1),
        Home: () => setActive(0),
        End: () => setActive(options.length - 1),
        Enter: () => choose(active),
        ' ': () => choose(active),
        Escape: () => close(),
      };
      if (keys[event.key]) {
        event.preventDefault();
        keys[event.key]();
        return;
      }
      if (event.key === 'Tab') {
        close(false);
        return;
      }
      // A letter: the next scope that starts with what's been typed.
      if (event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
        window.clearTimeout(typedTimer);
        typed += event.key.toLowerCase();
        typedTimer = window.setTimeout(() => { typed = ''; }, 600);
        const order = [...options.keys()].map((i) => (active + (typed.length === 1 ? 1 : 0) + i) % options.length);
        const found = order.find((i) => scopes[i].label.toLowerCase().startsWith(typed));
        if (found !== undefined) {
          setActive(found);
        }
      }
    });
    list.addEventListener('pointermove', (event) => {
      const option = event.target.closest('.pf-scope__option');
      if (option) {
        setActive(options.indexOf(option));
      }
    });
    list.addEventListener('click', (event) => {
      const option = event.target.closest('.pf-scope__option');
      if (option) {
        choose(options.indexOf(option));
      }
    });
    list.addEventListener('focusout', (event) => {
      if (!list.contains(event.relatedTarget) && event.relatedTarget !== button) {
        close(false);
      }
    });

    // counts: { value: { text } } for a number ("1,203", "300+"), { busy:
    // true } while it's being counted; nothing for no count.
    const setCounts = (counts) => {
      options.forEach((option) => {
        const count = option.querySelector('.pf-scope__count');
        const known = counts && counts[option.dataset.value];
        count.hidden = !known;
        count.classList.toggle('is-busy', !!(known && known.busy));
        if (!known) {
          count.replaceChildren();
        }
        else if (known.busy) {
          count.replaceChildren(span('visually-hidden', `, ${Drupal.t('counting')}`));
        }
        else {
          const number = span('pf-scope__number', known.text);
          count.replaceChildren(span('visually-hidden', ', '), number, span('visually-hidden', ` ${Drupal.t('results')}`));
        }
      });
    };

    setCurrent(chosen);
    return { root, list, setCurrent, setCounts, close };
  };

  Drupal.palefireScopeMenu = { create, placeholder };

  // The Combined Search drawer: its radios become the menu. The radios stay
  // the form's own (and the truth): utility-panels.js picks the section the
  // page is in each time the drawer opens, so the menu reads them then.
  // Its list opens in place under the field, pushing the drawer's links down,
  // so it never runs past the drawer's edge. The empty field names the scope.
  Drupal.behaviors.palefireScopeMenu = {
    attach(context) {
      once('pf-scope-panel', '.pf-panel--search', context).forEach((panel) => {
        const fieldset = panel.querySelector('.pf-panel__modes');
        const field = panel.querySelector('.pf-landing__field');
        const input = field && field.querySelector('input[type="search"]');
        const radios = fieldset ? [...fieldset.querySelectorAll('input[type="radio"][name="mode"]')] : [];
        if (!radios.length || !input) {
          return;
        }
        const scopes = radios.map((radio) => {
          const label = fieldset.querySelector(`label[for="${CSS.escape(radio.id)}"]`)?.textContent.trim() || radio.value;
          return {
            value: radio.value,
            label,
            short: radio.value === 'special' ? Drupal.t('Special') : label,
            about: document.getElementById(`${radio.id}-about`)?.textContent.trim() || '',
          };
        });
        const named = (value) => {
          input.placeholder = placeholder(value);
        };
        const checked = () => (radios.find((radio) => radio.checked) || radios[0]).value;
        const menu = create({
          scopes,
          current: checked(),
          onChoose: (value) => {
            radios.forEach((radio) => { radio.checked = radio.value === value; });
            named(value);
          },
        });
        field.prepend(menu.root);
        field.after(menu.list);
        fieldset.hidden = true;
        panel.classList.add('has-scope');
        named(checked());
        // After utility-panels.js has picked the page's section.
        panel.addEventListener('show.bs.offcanvas', () => {
          queueMicrotask(() => {
            menu.setCurrent(checked());
            named(checked());
          });
        });
        panel.addEventListener('hide.bs.offcanvas', () => menu.close(false));
      });

      // The Special Collections and Oral History heroes: their search opens
      // Combined Search in Special Collections (Oral History's with Oral
      // histories its one source), set by hidden fields. The menu changes
      // those fields; the page's own scope comes first-chosen and keeps the
      // page's placeholder. Oral History's adds Oral histories, a part of
      // Special Collections, after it. Its list floats over what follows.
      once('pf-scope-hero', '.pf-landing__form:not(.pf-panel__search)', context).forEach((form) => {
        const field = form.querySelector('.pf-landing__field');
        const input = field && field.querySelector('input[type="search"]');
        const mode = form.querySelector(':scope > input[type="hidden"][name="mode"]');
        const radios = [...document.querySelectorAll('.pf-panel__modes input[type="radio"][name="mode"]')];
        if (!input || !mode || !radios.length) {
          return;
        }
        const sources = [...form.querySelectorAll(':scope > input[type="hidden"][name="source[]"]')];
        const oral = sources.some((source) => source.value === 'oral_histories');
        const scopes = radios.map((radio) => {
          const label = document.querySelector(`label[for="${CSS.escape(radio.id)}"]`)?.textContent.trim() || radio.value;
          return {
            value: radio.value,
            label,
            short: radio.value === 'special' ? Drupal.t('Special') : label,
            about: document.getElementById(`${radio.id}-about`)?.textContent.trim() || '',
          };
        });
        if (oral) {
          scopes.splice(scopes.findIndex((scope) => scope.value === 'special') + 1, 0, {
            value: 'oral_histories',
            label: Drupal.t('Oral histories'),
            short: Drupal.t('Oral histories'),
            about: Drupal.t('Recorded interviews from the T. Harry Williams Center for Oral History.'),
          });
        }
        const own = oral ? 'oral_histories' : mode.value;
        const original = input.placeholder;
        const menu = create({
          scopes,
          current: own,
          onChoose: (value) => {
            // The page's typed examples are its own scope's: stopped, and
            // not started again in another (search-field.js).
            input.dataset.pfScope = value === own ? '' : value;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dataset.pfIndexPlaceholder = value === own ? original : placeholder(value);
            input.placeholder = input.dataset.pfIndexPlaceholder;
            sources.forEach((source) => (value === 'oral_histories' ? form.prepend(source) : source.remove()));
            if (value === 'all') {
              mode.remove();
            }
            else {
              mode.value = value === 'oral_histories' ? 'special' : value;
              form.prepend(mode);
            }
          },
        });
        menu.root.append(menu.list);
        field.prepend(menu.root);
        form.classList.add('has-scope');
      });
    },
  };
})(Drupal, once);

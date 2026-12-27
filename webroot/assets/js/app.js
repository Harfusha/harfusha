(() => {
  'use strict';
  document.documentElement.classList.add('js');
  /** @param {string} selector @param {ParentNode} [parent] @returns {HTMLElement|null} */
  const $ = (selector, parent = document) => /** @type {HTMLElement|null} */ (parent.querySelector(selector));
  /** @param {string} selector @param {ParentNode} [parent] @returns {HTMLElement[]} */
  const $$ = (selector, parent = document) => Array.from(parent.querySelectorAll(selector)).filter((item) => item instanceof HTMLElement);
  const language = document.body.dataset.language === 'en' ? 'en' : 'cs';
  /** @param {string} cs @param {string} en */
  const local = (cs, en) => language === 'en' ? en : cs;
  // Match Czech and English text even when visitors omit accents.
  /** @param {string} value */
  const normalizeSearch = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase();

  /** @param {HTMLElement|null} root @param {string} itemSelector @param {Array<[string, string]>} [extraFilters] */
  function initFilter(root, itemSelector, extraFilters = []) {
    if (!root) return;
    const input = /** @type {HTMLInputElement|null} */ ($('[data-search]', root));
    const count = $('[data-count]', root);
    const empty = $('[data-empty]', root);
    const items = $$(itemSelector, root);
    const groups = $$('[data-filter-group]', root);
    const groupIndexes = new Map(groups.map((group, index) => [group, index]));
    // Search text comes from immutable server-rendered cards: normalize once,
    // rather than repeating Unicode decomposition on every keystroke.
    const indexed = items.map(item => {
      /** @type {number[]} */
      const itemGroups = [];
      if (groups.length) {
        let group = item.closest('[data-filter-group]');
        while (group instanceof HTMLElement) {
          const index = groupIndexes.get(group);
          if (index !== undefined) itemGroups.push(index);
          const parentGroup = group.parentElement?.closest('[data-filter-group]');
          group = parentGroup instanceof HTMLElement ? parentGroup : null;
        }
      }
      return {item, text: normalizeSearch(item.dataset.searchText || ''), groups: itemGroups};
    });
    const filters = extraFilters.map(([selector, attr]) => ({ element: /** @type {HTMLSelectElement|null} */ ($(selector, root)), attr }));
    const reset = $('[data-filter-reset]', root);
    const run = () => {
      const query = (input?.value ?? '').trim();
      const terms = normalizeSearch(query).split(/\s+/);
      let visible = 0;
      const visibleByGroup = new Uint32Array(groups.length);
      for (const {item, text, groups: itemGroups} of indexed) {
        const matched = terms.every(term => text.includes(term)) && filters.every(({element, attr}) => !element || element.value === 'all' || item.dataset[attr] === element.value);
        item.classList.toggle('hidden', !matched);
        if (matched) {
          visible++;
          itemGroups.forEach(index => { visibleByGroup[index]++; });
        }
      }
      if (count) count.textContent = `${local('Počet záznamů:', 'Results:')} ${visible}`;
      empty?.classList.toggle('hidden', visible > 0);
      groups.forEach((group, index) => { group.hidden = visibleByGroup[index] === 0; });
      if (reset) reset.hidden = !query && filters.every(({element}) => !element || element.value === 'all');
    };
    input?.addEventListener('input', run);
    filters.forEach(({element}) => element?.addEventListener('change', run));
    const clearFilters = () => {
      if (input) input.value = '';
      filters.forEach(({element}) => { if (element) element.value = 'all'; });
      run();
    };
    if (reset) {
      reset.addEventListener('click', () => {
        clearFilters();
        (input || filters.find(({element}) => element)?.element)?.focus();
      });
    }
    run();
    $('[data-js-filter-controls]', root)?.removeAttribute('hidden');
    /** @param {HTMLElement} target */
    return target => {
      if (!items.includes(target) || !target.classList.contains('hidden')) return false;
      clearFilters();
      return !target.classList.contains('hidden');
    };
  }

  initFilter($('[data-project-browser]'), '[data-project]', [['[data-filter]', 'category'], ['[data-stage]', 'stageValue']]);
  initFilter($('[data-activity-browser]'), '[data-activity]', [['[data-year]', 'year'], ['[data-state]', 'state'], ['[data-kind]', 'kind']]);
  const revealDecision = initFilter($('[data-decision-browser]'), '[data-decision]', [['[data-decision-status]', 'status'], ['[data-decision-project]', 'project']]);

  function initProjectMap() {
    const root = $('[data-project-map-filter]');
    if (!root) return;
    const cards = $$('[data-map-project]', root).map(card => ({
      card,
      text: normalizeSearch(card.dataset.search || card.textContent || ''),
    }));
    const domains = $$('[data-map-domain]', root);
    const search = /** @type {HTMLInputElement|null} */ ($('[data-map-search]', root));
    const theme = /** @type {HTMLSelectElement|null} */ ($('[data-map-category]', root));
    const state = /** @type {HTMLSelectElement|null} */ ($('[data-map-state]', root));
    const status = $('[data-map-status]', root);
    const empty = $('[data-map-empty]', root);
    const reset = $('[data-filter-reset]', root);
    const filter = () => {
      const terms = normalizeSearch(search?.value || '').trim().split(/\s+/).filter(Boolean);
      let visible = 0;
      cards.forEach(({card, text}) => {
        const matches = terms.every(term => text.includes(term))
          && (!theme || theme.value === 'all' || card.dataset.theme === theme.value)
          && (!state || state.value === 'all' || card.dataset.state === state.value);
        card.hidden = !matches;
        if (matches) visible++;
      });
      domains.forEach(domain => { domain.hidden = !$$('[data-map-project]', domain).some(card => !card.hidden); });
      if (status) status.textContent = `${status.dataset.label || ''} ${visible}`.trim();
      if (empty) empty.hidden = visible !== 0;
      if (reset) reset.hidden = terms.length === 0 && (!theme || theme.value === 'all') && (!state || state.value === 'all');
    };
    const clearFilters = () => {
      if (search) search.value = '';
      if (theme) theme.value = 'all';
      if (state) state.value = 'all';
      filter();
    };
    if (reset) {
      reset.addEventListener('click', () => {
        clearFilters();
        (search || theme || state)?.focus();
      });
    }
    search?.addEventListener('input', filter);
    theme?.addEventListener('change', filter);
    state?.addEventListener('change', filter);
    filter();
    $('[data-js-filter-controls]', root)?.removeAttribute('hidden');
    /** @param {HTMLElement} target */
    return target => {
      if (!target.hidden || !cards.some(({card}) => card === target)) return false;
      clearFilters();
      return !target.hidden;
    };
  }
  const revealProjectMap = initProjectMap();

  function initJournalFilter() {
    const root = $('[data-journal-filter]');
    if (!root) return;
    const searchControl = $('[data-journal-search-control]', root);
    const projectControl = $('[data-journal-project-control]', root);
    if (searchControl) searchControl.hidden = false;
    if (projectControl) projectControl.hidden = false;
    const legacyId = window.location.hash.slice(1);
    if (/^entry-[a-z0-9-]+$/i.test(legacyId) && !$(`[data-journal-entry][id="${CSS.escape(legacyId)}"]`, root)) {
      window.location.replace(`${window.location.pathname}/${encodeURIComponent(legacyId)}`);
    }
  }
  initJournalFilter();

  /** Filter the evidence map without implying project dependencies. */
  function initProjectEvidence() {
    const root = $('[data-evidence-map]');
    if (!root) return;
    const cards = $$('[data-evidence-stage]', root);
    const columns = $$('[data-evidence-column]', root);
    const filters = $$('[data-evidence-filter]', root);
    const count = $('[data-evidence-count]', root);
    const empty = $('[data-evidence-empty]', root);
    /** @param {string} stage */
    const render = stage => {
      let visible = 0;
      cards.forEach(card => {
        const matches = stage === 'all' || card.dataset.evidenceStage === stage;
        card.hidden = !matches;
        if (matches) visible++;
      });
      columns.forEach(column => {
        column.hidden = !$$('[data-evidence-stage]', column).some(card => !card.hidden);
      });
      if (count) count.textContent = `${visible} ${local('projektů', 'projects')}`;
      empty?.classList.toggle('hidden', visible > 0);
    };
    filters.forEach(button => button.addEventListener('click', () => {
      filters.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
      render(button.dataset.evidenceFilter || 'all');
    }));
    render('all');
  }
  initProjectEvidence();


  // An explicit choice wins; otherwise the OS preference stays live.
  const themeToggles = $$('[data-theme-toggle]');
  const themeResets = $$('[data-theme-reset]');
  if (themeToggles.length || themeResets.length) {
    const media = window.matchMedia('(prefers-color-scheme: dark)');
    /** @type {'light'|'dark'|null} */
    let preference = null;
    try {
      const stored = localStorage.getItem('theme');
      if (stored === 'light' || stored === 'dark') preference = stored;
    } catch (_) {}
    const applyTheme = () => {
      const theme = preference || (media.matches ? 'dark' : 'light');
      const isLight = theme === 'light';
      document.documentElement.dataset.theme = theme;
      themeToggles.forEach(toggle => {
        toggle.setAttribute('aria-pressed', String(isLight));
        const icon = $('.theme-toggle-icon', toggle);
        if (icon) icon.textContent = isLight ? '☼' : '◐';
      });
      themeResets.forEach(reset => reset.setAttribute('aria-pressed', String(preference === null)));
      const meta = document.querySelector('meta[name="theme-color"]');
      if (meta) meta.setAttribute('content', isLight ? '#f4f0e6' : '#0d1019');
    };
    themeToggles.forEach(toggle => toggle.addEventListener('click', () => {
      preference = document.documentElement.dataset.theme === 'light' ? 'dark' : 'light';
      try { localStorage.setItem('theme', preference); } catch (_) {}
      applyTheme();
    }));
    themeResets.forEach(reset => {
      reset.hidden = false;
      reset.addEventListener('click', () => {
        preference = null;
        try { localStorage.removeItem('theme'); } catch (_) {}
        applyTheme();
      });
    });
    media.addEventListener('change', () => {
      if (preference === null) applyTheme();
    });
    applyTheme();
    themeToggles.forEach(toggle => { toggle.hidden = false; });
  }

  // A denied Clipboard API must never navigate away or claim success.
  const copyButtons = $$('[data-copy-anchor]');
  const copyStatus = copyButtons.length ? document.createElement('span') : null;
  if (copyStatus) {
    copyStatus.className = 'visually-hidden';
    copyStatus.setAttribute('role', 'status');
    copyStatus.setAttribute('aria-atomic', 'true');
    document.body.appendChild(copyStatus);
  }
  /** @type {ReturnType<typeof setTimeout>|undefined} */
  let resetCopyStatusTimer;
  /** @type {HTMLElement|null} */
  let activeCopyButton = null;
  let anotherCopyRequested = false;
  let latestCopyAttempt = 0;
  copyButtons.forEach(button => {
    const originalTitle = button.getAttribute('title') || '';
    const icon = $('.anchor-icon', button);
    const originalIcon = icon?.textContent || '';
    const resetButton = () => {
      button.classList.remove('is-copied');
      button.setAttribute('title', originalTitle);
      if (icon) icon.textContent = originalIcon;
    };
    /** @type {ReturnType<typeof setTimeout>|undefined} */
    let resetTimer;
    let latestButtonAttempt = 0;
    button.addEventListener('click', async (e) => {
      e.preventDefault();
      e.stopPropagation();
      const targetId = button.dataset.copyAnchor;
      if (!targetId) return;
      // Clipboard writes can settle in a different order than their clicks.
      // Keep exactly one user-initiated operation active; never claim that a
      // second link was copied while the first write is unresolved.
      if (activeCopyButton) {
        anotherCopyRequested ||= activeCopyButton !== button;
        if (copyStatus) copyStatus.textContent = anotherCopyRequested
          ? local('Kopíruje se jiný odkaz. Zkuste to znovu po dokončení.', 'Another link is being copied. Try again when it finishes.')
          : local('Odkaz se kopíruje.', 'Copying the link.');
        return;
      }
      activeCopyButton = button;
      anotherCopyRequested = false;
      const attempt = ++latestCopyAttempt;
      latestButtonAttempt = attempt;
      clearTimeout(resetTimer);
      resetButton();
      clearTimeout(resetCopyStatusTimer);
      if (copyStatus) copyStatus.textContent = local('Odkaz se kopíruje.', 'Copying the link.');
      const previousBusy = button.getAttribute('aria-busy');
      button.setAttribute('aria-busy', 'true');
      if (icon) icon.textContent = '…';
      let copied = false;
      try {
        const url = new URL(button.dataset.copyUrl || window.location.href, window.location.origin);
        if (!button.dataset.copyUrl) url.hash = targetId;
        try {
          if (!navigator.clipboard?.writeText) throw new Error('Clipboard unavailable');
          await navigator.clipboard.writeText(url.toString());
          copied = true;
        } catch (_) {
          window.prompt(local('Zkopírujte odkaz:', 'Copy this link:'), url.toString());
        }
      } catch (_) {
        // An unavailable URL or denied dialog is not a successful copy.
      } finally {
        if (previousBusy === null) button.removeAttribute('aria-busy');
        else button.setAttribute('aria-busy', previousBusy);
        activeCopyButton = null;
      }
      if (!copied) {
        resetButton();
        if (copyStatus) copyStatus.textContent = local('Automatické kopírování se nezdařilo.', 'Automatic copy was unavailable.');
      } else {
        const copiedText = local('Zkopírováno!', 'Copied!');
        button.classList.add('is-copied');
        button.setAttribute('title', copiedText);
        if (icon) icon.textContent = '✓';
        if (copyStatus) copyStatus.textContent = anotherCopyRequested
          ? local('První odkaz zkopírován. Druhý zkuste zkopírovat znovu.', 'The first link was copied. Try copying the other link again.')
          : copiedText;
        resetTimer = setTimeout(() => {
          if (attempt === latestButtonAttempt) resetButton();
        }, 1500);
      }
      anotherCopyRequested = false;
      clearTimeout(resetCopyStatusTimer);
      resetCopyStatusTimer = setTimeout(() => {
        if (copyStatus && attempt === latestCopyAttempt) copyStatus.textContent = '';
      }, 1500);
    });
    if (button.dataset.copyAnchor) button.hidden = false;
  });




  function initMobileMenu() {
    const menu = /** @type {HTMLDetailsElement|null} */ (document.querySelector('details.mobile-menu'));
    if (!menu) return;
    const summary = menu.querySelector('summary');
    menu.addEventListener('focusout', (e) => {
      if (menu.open && e.relatedTarget instanceof Node && !menu.contains(e.relatedTarget)) {
        menu.open = false;
      }
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && menu.hasAttribute('open')) {
        menu.removeAttribute('open');
        summary?.focus();
      }
    });
    document.addEventListener('click', (e) => {
      if (menu.hasAttribute('open') && e.target instanceof Node && !menu.contains(e.target)) {
        menu.removeAttribute('open');
      }
    });
    // Use the same breakpoint as CSS. When a focused mobile control
    // disappears, prefer its exact visible desktop counterpart.
    window.matchMedia('(max-width: 860px)').addEventListener('change', event => {
      const active = document.activeElement;
      if (!event.matches) {
        const restoreFocus = menu.contains(active);
        menu.open = false;
        if (restoreFocus) {
          /** @type {HTMLElement|null} */
          let counterpart = null;
          if (active instanceof HTMLElement && active.matches('[data-theme-toggle]')) {
            counterpart = $('.header-actions [data-theme-toggle]');
          } else if (active instanceof HTMLElement && active.matches('a[href]')) {
            const href = active.getAttribute('href');
            counterpart = $$('.desktop-nav a[href], .header-actions a[href]')
              .find(link => link.getAttribute('href') === href) || null;
          }
          (counterpart || $('.desktop-nav a[aria-current="page"]') || $('.desktop-nav a'))?.focus();
        }
      } else if ($('.desktop-nav')?.contains(active) || $('.header-actions')?.contains(active)) {
        summary?.focus();
      }
    });
  }
  initMobileMenu();

  function syncLangToggleHash() {
    $$('.lang-toggle').forEach(toggle => {
      const base = toggle.getAttribute('href')?.split('#')[0] || '';
      toggle.setAttribute('href', base + window.location.hash);
    });
  }

  function initLangToggle() {
    if (!$('.lang-toggle')) return;
    syncLangToggleHash();
    window.addEventListener('hashchange', syncLangToggleHash);
    window.addEventListener('portfolio:locationchange', syncLangToggleHash);
    $$('.lang-toggle').forEach(toggle => toggle.addEventListener('click', syncLangToggleHash));
  }
  initLangToggle();



  function initAnchorTargetAutoOpen() {
    const openTarget = () => {
      const hash = window.location.hash.slice(1);
      if (!hash) return;
      const target = document.getElementById(hash);
      if (!target) return;
      // A filtered-out shared decision or project-group link must reveal its real destination.
      // Do not clear filters merely because another anchor is visited.
      const revealed = revealDecision?.(target) || revealProjectMap?.(target);
      if (target instanceof HTMLDetailsElement) {
        target.open = true;
      }
      const parentDetails = target.closest('details');
      if (parentDetails instanceof HTMLDetailsElement) {
        parentDetails.open = true;
      }
      if (revealed) target.scrollIntoView({block: 'start'});
    };
    openTarget();
    window.addEventListener('hashchange', openTarget);
  }
  initAnchorTargetAutoOpen();

})();

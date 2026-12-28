'use strict';
const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

class Element {
  constructor(dataset = {}) {
    this.dataset = dataset;
    this.hidden = false;
    this.value = 'all';
    this.textContent = '';
    this.listeners = new Map();
    this.attributes = new Map();
    this.parentElement = null;
    this.closestCalls = 0;
    this.classList = {toggle: (name, force) => this.attributes.set(name, force), contains: name => this.attributes.get(name) === true};
  }
  addEventListener(type, callback) { this.listeners.set(type, callback); }
  removeAttribute(name) { this.attributes.delete(name); }
  setAttribute(name, value) { this.attributes.set(name, value); }
  getAttribute(name) { return this.attributes.get(name) || null; }
  matches() { return false; }
  focus() { this.focused = true; }
  closest(selector) {
    this.closestCalls++;
    if (selector !== '[data-filter-group]') return null;
    for (let element = this; element; element = element.parentElement) if (element.isGroup) return element;
    return null;
  }
  querySelectorAll() { throw new Error('Filtering must not rescan group descendants'); }
  fire(type) { this.listeners.get(type)?.(); }
}

class Details extends Element {
  constructor(dataset = {}) { super(dataset); this.open = false; this.scrolled = 0; }
  scrollIntoView() { this.scrolled++; }
}

// Emulate the browser's default locale in only this isolated VM.
function runSearchApp(sandbox, defaultLocale) {
  const context = vm.createContext(sandbox);
  if (defaultLocale) {
    vm.runInContext(`{
      const original = String.prototype.toLocaleLowerCase;
      String.prototype.toLocaleLowerCase = function (locales = ${JSON.stringify(defaultLocale)}) {
        return original.call(this, locales);
      };
      if ('I'.toLocaleLowerCase() !== '\u0131') throw new Error('Expected Turkish default lowercase');
    }`, context);
  }
  vm.runInContext(fs.readFileSync(path.resolve(__dirname, '../../webroot/assets/js/app.js'), 'utf8'), context);
}

function render(language, {nested = false, noGroups = false, defaultLocale} = {}) {
  const root = new Element();
  const input = new Element();
  input.value = '';
  const status = new Element();
  const project = new Element();
  const count = new Element();
  const empty = new Element();
  const reset = new Element();
  reset.hidden = true;
  const controls = new Element();
  const groups = noGroups ? [] : [new Element(), new Element()];
  groups.forEach(group => { group.isGroup = true; });
  if (nested) groups[1].parentElement = groups[0];
  const items = [
    Object.assign(new Details({searchText: 'Příliš žluťoučký kůň', status: 'documented', project: 'alpha'}), {id: 'decision-alpha', parentElement: groups[nested ? 1 : 0] || null}),
    Object.assign(new Details({searchText: 'Infrastructure notes', status: 'planned', project: 'beta'}), {id: 'decision-beta', parentElement: groups[1] || null}),
  ];
  const controlsBySelector = new Map([
    ['[data-search]', input], ['[data-decision-status]', status], ['[data-decision-project]', project],
    ['[data-count]', count], ['[data-empty]', empty], ['[data-filter-reset]', reset], ['[data-js-filter-controls]', controls],
  ]);
  root.querySelector = selector => controlsBySelector.get(selector) || null;
  root.querySelectorAll = selector => selector === '[data-filter-group]' ? groups : selector === '[data-decision]' ? items : [];
  const document = {
    body: {dataset: {language}},
    documentElement: {classList: {add() {}}},
    querySelector: selector => selector === '[data-decision-browser]' ? root : null,
    querySelectorAll: () => [],
    getElementById: id => items.find(item => item.id === id) || null,
  };
  const windowListeners = new Map();
  const window = {location: {hash: '', pathname: '/', origin: 'https://example.test'},
    addEventListener(type, callback) { windowListeners.set(type, callback); }};
  runSearchApp({
    document, window, HTMLElement: Element, Node: class {}, HTMLDetailsElement: Details, URL, localStorage: {}, navigator: {},
  }, defaultLocale);
  return {input, status, project, count, empty, reset, controls, groups, items, navigate(hash) {
    window.location.hash = hash; windowListeners.get('hashchange')?.();
  }};
}

function renderMap(language, {defaultLocale} = {}) {
  const root = new Element();
  const search = new Element(), theme = new Element(), state = new Element();
  search.value = '';
  const reset = new Element(), status = new Element(), empty = new Element(), controls = new Element();
  reset.hidden = true;
  const cards = [
    new Element({search: 'Příliš žluťoučký kůň', theme: 'local', state: 'documented'}),
    new Element({search: 'Infrastructure notes', theme: 'remote', state: 'planned'}),
  ];
  const groups = cards.map(card => {
    const domain = new Element();
    domain.querySelectorAll = selector => selector === '[data-map-project]' ? [card] : [];
    return domain;
  });
  const bySelector = new Map([
    ['[data-map-search]', search], ['[data-map-category]', theme], ['[data-map-state]', state],
    ['[data-map-status]', status], ['[data-map-empty]', empty], ['[data-filter-reset]', reset], ['[data-js-filter-controls]', controls],
  ]);
  root.querySelector = selector => bySelector.get(selector) || null;
  root.querySelectorAll = selector => selector === '[data-map-project]' ? cards : selector === '[data-map-domain]' ? groups : [];
  const document = {
    body: {dataset: {language}},
    documentElement: {classList: {add() {}}},
    querySelector: selector => selector === '[data-project-map-filter]' ? root : null,
    querySelectorAll: () => [],
  };
  runSearchApp({
    document, window: {location: {hash: '', pathname: '/', origin: 'https://example.test'}, addEventListener() {}},
    HTMLElement: Element, Node: class {}, HTMLDetailsElement: class {}, URL, localStorage: {}, navigator: {},
  }, defaultLocale);
  return {search, theme, state, reset, cards, groups, status, empty};
}

for (const language of ['cs', 'en']) {
  test(`clear filters is visible only with a real filter and restores focus (${language})`, () => {
    const ui = render(language);
    assert.equal(ui.reset.hidden, true);
    ui.input.value = '  ';
    ui.input.fire('input');
    assert.equal(ui.reset.hidden, true);
    ui.status.value = 'documented';
    ui.status.fire('change');
    assert.equal(ui.reset.hidden, false);
    ui.project.value = 'beta';
    ui.project.fire('change');
    assert.equal(ui.empty.attributes.get('hidden'), false);
    ui.reset.fire('click');
    assert.equal(ui.reset.hidden, true);
    assert.equal(ui.input.focused, true);
    assert.equal(ui.count.textContent.endsWith('2'), true);
    ui.input.value = 'Infrastructure';
    ui.input.fire('input');
    assert.equal(ui.reset.hidden, false);
    ui.input.value = '';
    ui.input.fire('input');
    assert.equal(ui.reset.hidden, true);
  });

  test(`map clear filters reflects active choices and safely returns to search (${language})`, () => {
    const ui = renderMap(language);
    assert.equal(ui.reset.hidden, true);
    ui.theme.value = 'local';
    ui.theme.fire('change');
    assert.equal(ui.reset.hidden, false);
    assert.deepEqual(ui.groups.map(group => group.hidden), [false, true]);
    ui.state.value = 'planned';
    ui.state.fire('change');
    assert.equal(ui.empty.hidden, false);
    ui.reset.fire('click');
    assert.equal(ui.reset.hidden, true);
    assert.equal(ui.search.focused, true);
    assert.deepEqual(ui.groups.map(group => group.hidden), [false, false]);
    ui.search.value = 'zlutoucky';
    ui.search.fire('input');
    assert.equal(ui.reset.hidden, false);
    ui.search.value = '';
    ui.search.fire('input');
    assert.equal(ui.reset.hidden, true);
  });
}

test('nested groups stay visible when a matching descendant is in a child group', () => {
  const ui = render('en', {nested: true});
  ui.input.value = 'zlutoucky';
  ui.input.fire('input');
  assert.deepEqual(ui.groups.map(group => group.hidden), [false, false]);
});

test('filtering works with no filter groups', () => {
  const ui = render('cs', {noGroups: true});
  assert.equal(ui.items.reduce((calls, item) => calls + item.closestCalls, 0), 0);
  ui.input.value = 'infrastructure';
  ui.input.fire('input');
  assert.equal(ui.items[0].attributes.get('hidden'), true);
  assert.equal(ui.items[1].attributes.get('hidden'), false);
  assert.equal(ui.count.textContent.endsWith('1'), true);
});

for (const language of ['cs', 'en']) {
  test(`decision filtering keeps group visibility and accent-insensitive search (${language})`, () => {
    const ui = render(language);
    assert.equal(ui.groups[0].hidden, false);
    assert.equal(ui.groups[1].hidden, false);
    assert.equal(ui.controls.attributes.has('hidden'), false);

    ui.input.value = 'ZLUTOUCKY';
    ui.input.fire('input');
    assert.equal(ui.items[0].attributes.get('hidden'), false);
    assert.equal(ui.items[1].attributes.get('hidden'), true);
    assert.deepEqual(ui.groups.map(group => group.hidden), [false, true]);
    assert.equal(ui.empty.attributes.get('hidden'), true);

    ui.input.value = '';
    ui.status.value = 'planned';
    ui.status.fire('change');
    assert.deepEqual(ui.groups.map(group => group.hidden), [true, false]);
    assert.equal(ui.count.textContent.startsWith(language === 'en' ? 'Results:' : 'Počet záznamů:'), true);
  });
}

function renderCopy(language, {reject = false} = {}) {
  const icon = new Element();
  icon.textContent = '#';
  const button = new Element({copyAnchor: 'entry-one', copyUrl: '/en/journal/entry-one'});
  button.hidden = true;
  const originalAdd = button.addEventListener.bind(button);
  button.addEventListener = (type, callback) => {
    if (type === 'click') assert.equal(button.hidden, true, 'Do not reveal before handler registration');
    originalAdd(type, callback);
  };
  button.setAttribute('title', 'Copy link');
  button.setAttribute('aria-label', 'Copy link to entry');
  button.querySelector = selector => selector === '.anchor-icon' ? icon : null;
  button.classList.add = name => button.attributes.set(name, true);
  button.classList.remove = name => button.attributes.delete(name);
  const status = new Element();
  const writes = [], prompts = [];
  const callbacks = [];
  const document = {
    body: {dataset: {language}, appendChild(element) { assert.equal(element, status); }},
    documentElement: {classList: {add() {}}},
    querySelector: () => null,
    querySelectorAll: selector => selector === '[data-copy-anchor]' ? [button] : [],
    createElement: tag => { assert.equal(tag, 'span'); return status; },
  };
  vm.runInNewContext(fs.readFileSync(path.resolve(__dirname, '../../webroot/assets/js/app.js'), 'utf8'), {
    document, window: {location: {hash: '', pathname: '/', origin: 'https://example.test', href: 'https://example.test/en/journal'},
      addEventListener() {}, prompt(...args) {prompts.push(args);}},
    HTMLElement: Element, Node: class {}, HTMLDetailsElement: class {}, URL, localStorage: {},
    navigator: {clipboard: {async writeText(value) {if (reject) throw new Error('denied'); writes.push(value);}}},
    setTimeout(fn) {callbacks.push(fn); return callbacks.length;}, clearTimeout() {},
  });
  return {button, icon, status, writes, prompts, click: () => button.listeners.get('click')({preventDefault() {}, stopPropagation() {}}), reset: () => callbacks.forEach(callback => callback())};
}

for (const language of ['cs', 'en']) {
  test(`copy confirmation is announced and not only conveyed by color (${language})`, async () => {
    const ui = renderCopy(language);
    assert.equal(ui.button.hidden, false, 'Copy control is available after its handler is ready');
    await ui.click();
    assert.deepEqual(ui.writes, ['https://example.test/en/journal/entry-one']);
    assert.equal(ui.icon.textContent, '✓');
    assert.equal(ui.status.getAttribute('role'), 'status');
    assert.equal(ui.status.textContent, language === 'en' ? 'Copied!' : 'Zkopírováno!');
    assert.equal(ui.button.getAttribute('aria-label'), 'Copy link to entry');
    ui.reset();
    assert.equal(ui.icon.textContent, '#');
    assert.equal(ui.status.textContent, '');
  });
}

test('denied clipboard offers manual copy but never announces success', async () => {
  const ui = renderCopy('en', {reject: true});
  await ui.click();
  assert.equal(ui.prompts[0][1], 'https://example.test/en/journal/entry-one');
  assert.equal(ui.icon.textContent, '#');
  assert.equal(ui.status.textContent, 'Automatic copy was unavailable.');
  assert.equal(ui.button.attributes.has('is-copied'), false);
});

for (const language of ['cs', 'en']) {
  test(`explicit deep link reveals a filtered-out decision and its chapter (${language})`, () => {
    const ui = render(language);
    ui.input.value = 'infrastructure';
    ui.input.fire('input');
    ui.status.value = 'planned';
    ui.status.fire('change');
    ui.project.value = 'beta';
    ui.project.fire('change');
    assert.equal(ui.items[0].classList.contains('hidden'), true);
    assert.equal(ui.groups[0].hidden, true);
    ui.navigate('#decision-alpha');
    assert.equal(ui.items[0].open, true);
    assert.equal(ui.items[0].classList.contains('hidden'), false, 'opening a hidden details alone does not reveal the link target');
    assert.equal(ui.groups[0].hidden, false);
    assert.equal(ui.input.value, '');
    assert.equal(ui.status.value, 'all');
    assert.equal(ui.project.value, 'all');
    assert.equal(ui.reset.hidden, true);
    assert.equal(ui.count.textContent.endsWith('2'), true);
    assert.equal(ui.items[0].scrolled, 1);
    assert.equal(ui.input.focused, undefined, 'navigation must not steal focus into the search');
  });
}

test('visible and unrelated deep links preserve active decision filters', () => {
  const ui = render('en');
  ui.status.value = 'planned';
  ui.status.fire('change');
  ui.navigate('#decision-beta');
  assert.equal(ui.items[1].open, true);
  assert.equal(ui.items[1].scrolled, 0);
  assert.equal(ui.status.value, 'planned');
  ui.navigate('#main');
  assert.equal(ui.status.value, 'planned');
  assert.equal(ui.items[0].classList.contains('hidden'), true);
});
function renderMobileMenu(language) {
  const menu = new Details();
  const summary = new Element(), mobileLink = new Element(), desktopNav = new Element();
  const desktopLink = new Element(), headerActions = new Element(), desktopAction = new Element(), content = new Element();
  menu.querySelector = selector => selector === 'summary' ? summary : null;
  menu.contains = node => [menu, summary, mobileLink].includes(node);
  desktopNav.contains = node => [desktopNav, desktopLink].includes(node);
  headerActions.contains = node => [headerActions, desktopAction].includes(node);
  const selectors = new Map([
    ['details.mobile-menu', menu], ['.desktop-nav', desktopNav], ['.header-actions', headerActions],
    ['.desktop-nav a[aria-current="page"]', desktopLink],
  ]);
  const document = {
    body: {dataset: {language}}, documentElement: {classList: {add() {}}}, activeElement: content,
    querySelector: selector => selectors.get(selector) || null, querySelectorAll: () => [], addEventListener() {},
  };
  for (const element of [summary, mobileLink, desktopLink, desktopAction, content]) {
    element.focus = () => { document.activeElement = element; };
  }
  let breakpointChanged;
  const window = {location: {hash: '', pathname: '/', origin: 'https://example.test'}, addEventListener() {},
    matchMedia(query) {
      assert.equal(query, '(max-width: 860px)');
      return {addEventListener(type, cb) { assert.equal(type, 'change'); breakpointChanged = cb; }};
    }};
  vm.runInNewContext(fs.readFileSync(path.resolve(__dirname, '../../webroot/assets/js/app.js'), 'utf8'), {
    document, window, HTMLElement: Element, Node: Element, HTMLDetailsElement: Details, URL, localStorage: {}, navigator: {},
  });
  return {menu, summary, mobileLink, desktopLink, desktopAction, content, document,
    resize(desktop) { breakpointChanged({matches: !desktop}); }};
}

for (const language of ['cs', 'en']) {
  test(`closed mobile navigation focus transfers to visible desktop navigation (${language})`, () => {
    const ui = renderMobileMenu(language);
    ui.summary.focus();
    ui.resize(true);
    assert.equal(ui.document.activeElement, ui.desktopLink);
    assert.equal(ui.menu.open, false);
  });
  test(`desktop header focus transfers to visible mobile menu when resized (${language})`, () => {
    const ui = renderMobileMenu(language);
    for (const control of [ui.desktopLink, ui.desktopAction]) {
      control.focus();
      ui.resize(false);
      assert.equal(ui.document.activeElement, ui.summary);
      assert.equal(ui.menu.open, false);
    }
  });
  test(`resize still closes open mobile navigation without stealing content focus (${language})`, () => {
    const ui = renderMobileMenu(language);
    ui.menu.open = true;
    ui.mobileLink.focus();
    ui.resize(true);
    assert.equal(ui.menu.open, false);
    assert.equal(ui.document.activeElement, ui.desktopLink);
    ui.content.focus();
    ui.resize(false);
    ui.menu.open = true;
    ui.resize(true);
    assert.equal(ui.menu.open, false);
    assert.equal(ui.document.activeElement, ui.content);
  });
}

for (const language of ['cs', 'en']) {
  test(`decision search is independent of Turkish browser locale (${language})`, () => {
    const ui = render(language, {defaultLocale: 'tr-TR'});
    for (const [query, expected] of [['infrastructure', [true, false]], ['INFRASTRUCTURE', [true, false]], ['zlutoucky', [false, true]], ['ŽLUŤOUČKÝ', [false, true]]]) {
      ui.input.value = query;
      ui.input.fire('input');
      assert.deepEqual(ui.items.map(item => item.attributes.get('hidden')), expected);
      assert.deepEqual(ui.groups.map(group => group.hidden), expected);
    }
    ui.input.value = 'infrastructure';
    ui.input.fire('input');
    ui.project.value = 'alpha';
    ui.project.fire('change');
    assert.deepEqual(ui.groups.map(group => group.hidden), [true, true]);
  });

  test(`project map search is independent of Turkish browser locale (${language})`, () => {
    const ui = renderMap(language, {defaultLocale: 'tr-TR'});
    for (const [query, expected] of [['infrastructure', [true, false]], ['INFRASTRUCTURE', [true, false]], ['zlutoucky', [false, true]], ['ŽLUŤOUČKÝ', [false, true]]]) {
      ui.search.value = query;
      ui.search.fire('input');
      assert.deepEqual(ui.cards.map(card => card.hidden), expected);
      assert.deepEqual(ui.groups.map(group => group.hidden), expected);
    }
    ui.search.value = 'infrastructure';
    ui.search.fire('input');
    ui.theme.value = 'local';
    ui.theme.fire('change');
    assert.deepEqual(ui.cards.map(card => card.hidden), [true, true]);
  });
}

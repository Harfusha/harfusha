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
    this.classList = {toggle: (name, force) => this.attributes.set(name, force)};
  }
  addEventListener(type, callback) { this.listeners.set(type, callback); }
  removeAttribute(name) { this.attributes.delete(name); }
  setAttribute(name, value) { this.attributes.set(name, value); }
  getAttribute(name) { return this.attributes.get(name) || null; }
  closest(selector) {
    this.closestCalls++;
    if (selector !== '[data-filter-group]') return null;
    for (let element = this; element; element = element.parentElement) if (element.isGroup) return element;
    return null;
  }
  querySelectorAll() { throw new Error('Filtering must not rescan group descendants'); }
  fire(type) { this.listeners.get(type)?.(); }
}

function render(language, {nested = false, noGroups = false} = {}) {
  const root = new Element();
  const input = new Element();
  input.value = '';
  const status = new Element();
  const project = new Element();
  const count = new Element();
  const empty = new Element();
  const controls = new Element();
  const groups = noGroups ? [] : [new Element(), new Element()];
  groups.forEach(group => { group.isGroup = true; });
  if (nested) groups[1].parentElement = groups[0];
  const items = [
    Object.assign(new Element({searchText: 'Příliš žluťoučký kůň', status: 'documented', project: 'alpha'}), {parentElement: groups[nested ? 1 : 0] || null}),
    Object.assign(new Element({searchText: 'Infrastructure notes', status: 'planned', project: 'beta'}), {parentElement: groups[1] || null}),
  ];
  const controlsBySelector = new Map([
    ['[data-search]', input], ['[data-decision-status]', status], ['[data-decision-project]', project],
    ['[data-count]', count], ['[data-empty]', empty], ['[data-filter-reset]', null], ['[data-js-filter-controls]', controls],
  ]);
  root.querySelector = selector => controlsBySelector.get(selector) || null;
  root.querySelectorAll = selector => selector === '[data-filter-group]' ? groups : selector === '[data-decision]' ? items : [];
  const document = {
    body: {dataset: {language}},
    documentElement: {classList: {add() {}}},
    querySelector: selector => selector === '[data-decision-browser]' ? root : null,
    querySelectorAll: () => [],
  };
  vm.runInNewContext(fs.readFileSync(path.resolve(__dirname, '../../webroot/assets/js/app.js'), 'utf8'), {
    document, window: {location: {hash: '', pathname: '/', origin: 'https://example.test'}, addEventListener() {}},
    HTMLElement: Element, Node: class {}, HTMLDetailsElement: class {}, URL, localStorage: {}, navigator: {},
  });
  return {input, status, project, count, empty, controls, groups, items};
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

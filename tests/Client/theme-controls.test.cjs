"use strict";
const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

class Element {
  constructor(hidden = false) {
    this.dataset = {};
    this.attributes = new Map();
    this.listeners = new Map();
    this._hidden = hidden;
    this.icon = null;
    this.revealedAfterInitialization = false;
  }
  get hidden() { return this._hidden; }
  set hidden(value) {
    this._hidden = value;
    if (!value) this.revealedAfterInitialization = this.attributes.has('aria-pressed') && this.listeners.has('click');
  }
  querySelector(selector) { return selector === '.theme-toggle-icon' ? this.icon : null; }
  querySelectorAll() { return []; }
  addEventListener(type, listener) { this.listeners.set(type, listener); }
  setAttribute(name, value) { this.attributes.set(name, value); }
  fire(name) { this.listeners.get(name)?.(); }
}

function render(language, dark) {
  const desktop = new Element(true), mobile = new Element(true), reset = new Element(true);
  desktop.icon = new Element(); mobile.icon = new Element();
  const meta = new Element();
  const root = {classList: {add() {}}, dataset: {}};
  const storage = new Map();
  const media = {matches: dark, listeners: new Map(), addEventListener(type, listener) { this.listeners.set(type, listener); }};
  const document = {
    body: {dataset: {language}}, documentElement: root,
    querySelector: selector => selector === 'meta[name="theme-color"]' ? meta : null,
    querySelectorAll: selector => selector === '[data-theme-toggle]' ? [desktop, mobile] : selector === '[data-theme-reset]' ? [reset] : [],
  };
  vm.runInNewContext(fs.readFileSync(path.resolve(__dirname, '../../webroot/assets/js/app.js'), 'utf8'), {
    document, window: {location: {hash: '', pathname: '/', origin: 'https://example.test'}, addEventListener() {}, matchMedia: () => media},
    HTMLElement: Element, Node: class {}, HTMLDetailsElement: class {}, URL,
    localStorage: {getItem: k => storage.get(k), setItem: (k,v) => storage.set(k,v), removeItem: k => storage.delete(k)}, navigator: {},
  });
  return {desktop,mobile,reset,root,storage,meta,media};
}
for (const language of ['cs','en']) {
  test(`theme switch is revealed only after accessible state and behavior exist (${language})`, () => {
    const ui = render(language, true);
    for (const toggle of [ui.desktop,ui.mobile]) {
      assert.equal(toggle.hidden, false);
      assert.equal(toggle.revealedAfterInitialization, true);
      assert.equal(toggle.attributes.get('aria-pressed'), 'false');
      assert.equal(toggle.icon.textContent, '◐');
    }
    ui.mobile.fire('click');
    assert.equal(ui.root.dataset.theme, 'light');
    assert.equal(ui.storage.get('theme'), 'light');
    for (const toggle of [ui.desktop,ui.mobile]) {
      assert.equal(toggle.attributes.get('aria-pressed'), 'true');
      assert.equal(toggle.icon.textContent, '☼');
    }
    ui.media.matches = false;
    ui.media.listeners.get('change')?.();
    assert.equal(ui.root.dataset.theme, 'light');
    ui.media.matches = true;
    ui.reset.fire('click');
    assert.equal(ui.root.dataset.theme, 'dark');
    assert.equal(ui.storage.has('theme'), false);
    assert.equal(ui.desktop.attributes.get('aria-pressed'), 'false');
    assert.equal(ui.mobile.attributes.get('aria-pressed'), 'false');
  });
}

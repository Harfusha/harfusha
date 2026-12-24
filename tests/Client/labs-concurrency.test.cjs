'use strict';
const assert = require('node:assert/strict');
const test = require('node:test');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

class Element {
  constructor(dataset = {}) {
    this.dataset = dataset;
    this.hidden = false;
    this.disabled = false;
    this.textContent = '';
    this.attrs = new Map();
    this.classes = new Set();
    this.listeners = new Map();
    this.classList = {
      contains: key => this.classes.has(key),
      toggle: (key, on) => on ? this.classes.add(key) : this.classes.delete(key),
    };
    this.one = new Map();
    this.many = new Map();
  }
  querySelector(key) { return this.one.get(key) || null; }
  querySelectorAll(key) { return this.many.get(key) || []; }
  addEventListener(key, callback) { this.listeners.set(key, callback); }
  setAttribute(key, value) { this.attrs.set(key, value); }
  removeAttribute(key) { this.attrs.delete(key); }
  click() { if (!this.disabled) this.listeners.get('click')?.(); }
}

const step = (step_number, actor, action) => ({step_number, actor, action});
const scenarios = [
  {id: 'first', steps: [step(1, {cs: 'Klient A', en: 'Client A'}, {cs: 'Čte', en: 'Reads'}),
    step(2, {cs: 'Klient B', en: 'Client B'}, {cs: 'Zapisuje', en: 'Writes'})]},
  {id: 'second', steps: [step(1, {cs: 'Databáze', en: 'Database'}, {cs: 'Zamyká', en: 'Locks'})]},
];

for (const language of ['cs', 'en']) {
  test(`concurrency announces selected step and marks its jump control (${language})`, () => {
    const root = new Element();
    const status = new Element();
    const prev = new Element(), next = new Element(), reset = new Element();
    const tabs = scenarios.map(s => new Element({concurrencyTab: s.id}));
    tabs[0].classes.add('active');
    const markers = [], panels = scenarios.map(s => {
      const panel = new Element({concurrencyPanel: s.id});
      const buttons = s.steps.map((_, idx) => new Element({stepJump: String(idx)}));
      const rows = buttons.map(button => { const row = new Element(); row.one.set('[data-step-jump]', button); return row; });
      markers.push(buttons);
      panel.many.set('.marker-item', rows);
      panel.many.set('[data-step-jump]', buttons);
      root.one.set(`[data-concurrency-panel="${s.id}"]`, panel);
      return panel;
    });
    root.many.set('[data-concurrency-tab]', tabs);
    root.many.set('[data-concurrency-panel]', panels);
    root.one.set('[data-concurrency-step-prev]', prev);
    root.one.set('[data-concurrency-step-next]', next);
    root.one.set('[data-concurrency-reset]', reset);
    root.one.set('[data-concurrency-announcement]', status);
    const data = new Element(); data.textContent = JSON.stringify(scenarios);
    const document = {body: {dataset: {language}}, querySelector: key => ({'[data-concurrency-lab]': root, '#concurrency-lab-data': data}[key] || null)};
    vm.runInNewContext(fs.readFileSync(path.resolve(__dirname, '../../webroot/assets/js/labs.js'), 'utf8'), {document, HTMLElement: Element});
    const expected = (n, total, actor, action) => `${language === 'cs' ? 'Krok' : 'Step'} ${n} ${language === 'cs' ? 'z' : 'of'} ${total}. ${actor[language]}: ${action[language]}`;
    const announced = (scenario, idx) => {const s = scenarios[scenario]; const x = s.steps[idx];return expected(x.step_number, s.steps.length, x.actor, x.action);};
    const current = () => markers.flat().filter(b => b.attrs.get('aria-current') === 'step');
    assert.equal(status.textContent, '', 'do not announce initial page load');
    assert.deepEqual(current(), [markers[0][0]]);
    next.click();
    assert.equal(status.textContent, announced(0, 1));
    assert.deepEqual(current(), [markers[0][1]]);
    prev.click();
    assert.equal(status.textContent, announced(0, 0));
    assert.deepEqual(current(), [markers[0][0]]);
    markers[0][1].click();
    assert.equal(status.textContent, announced(0, 1));
    reset.click();
    assert.equal(status.textContent, announced(0, 0));
    tabs[1].click();
    assert.equal(status.textContent, announced(1, 0));
    assert.deepEqual(current(), [markers[1][0]]);
    assert.equal(next.disabled, true);
  });
}

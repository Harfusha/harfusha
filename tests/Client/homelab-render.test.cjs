'use strict';
const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const core = require('../../webroot/assets/js/lab-core.js');

class Element {
  constructor(dataset = {}) {
    this.dataset = dataset;
    this.children = [];
    this.listeners = new Map();
    this.attributes = new Map();
    this.style = {};
    this.ownerDocument = null;
    this.classList = {
      add: name => this.attributes.set(`class:${name}`, true),
      toggle: (name, force) => this.attributes.set(`class:${name}`, force),
    };
  }
  addEventListener(type, callback) { this.listeners.set(type, callback); }
  setAttribute(name, value) { this.attributes.set(name, value); }
  append(...children) { this.children.push(...children); }
  contains(element) { return this === element || this.children.some(child => child.contains(element)); }
  replaceChildren(...children) {
    const doc = this.ownerDocument;
    if (doc && doc.activeElement !== this && this.contains(doc.activeElement)) doc.activeElement = doc.body;
    this.children = children;
  }
  querySelector(selector) {
    const id = selector.match(/data-lab-node-id="([^"]+)"/)?.[1];
    return this.children.find(child => child.dataset?.labNodeId === id) || null;
  }
  focus() {
    if (this.ownerDocument) {
      this.ownerDocument.activeElement = this;
      this.ownerDocument.focusLog.push(this);
    }
  }
}

function renderLab(language = 'en') {
  const nodes = [
    { id: 'internet', name: 'Internet', x: 10, y: 10, kind: 'network', depends: [], services: [], tech: [], description_cs: '', description_en: '' },
    { id: 'router', name: 'Router', x: 20, y: 20, kind: 'network', depends: ['internet'], services: [], tech: [], description_cs: '', description_en: '' },
    { id: 'pi', name: 'Pi', x: 30, y: 30, kind: 'server', depends: ['router'], services: ['DNS'], tech: [], description_cs: '', description_en: '' },
  ];
  const flow = { id: 'dns', path: ['internet', 'router', 'pi'], title_cs: 'DNS', title_en: 'DNS', description_cs: 'Popis', description_en: 'Description', steps_cs: ['Krok 1', 'Krok 2', 'Krok 3'], steps_en: ['Step 1', 'Step 2', 'Step 3'] };
  const bySelector = new Map();
  const put = (selector, element = new Element()) => (bySelector.set(selector, element), element);
  const root = put('[data-homelab]');
  const rootSelectors = new Map();
  root.querySelector = selector => rootSelectors.get(selector) || null;
  const underRoot = (selector, element = new Element()) => (rootSelectors.set(selector, element), element);
  const json = put('#topology-data'); json.textContent = JSON.stringify(nodes);
  const flows = put('#topology-flows'); flows.textContent = JSON.stringify([flow]);
  underRoot('[data-lab-devices]');
  const modes = ['services', 'dependencies', 'flows'].map(view => new Element({ labView: view }));
  root.querySelectorAll = selector => selector === '[data-lab-view]' ? modes : [];
  underRoot('[data-failure-mode]').checked = false;
  for (const selector of ['[data-lab-name]', '[data-lab-description]', '[data-lab-tech]', '[data-lab-services]', '[data-lab-note]', '[data-lab-index]', '[data-flow-toolbar]', '[data-flow-inspector]', '[data-flow-title]', '[data-flow-description]', '[data-flow-steps]', '[data-flow-result]']) underRoot(selector);
  const flowSelect = underRoot('[data-flow-select]');
  const scenarioGroup = underRoot('[data-lab-scenarios]');
  const scenario = new Element({ labScenario: 'dns', failNode: 'router' });
  scenarioGroup.querySelectorAll = selector => selector === '[data-lab-scenario]' ? [scenario] : [];

  const document = {
    body: new Element({ language }),
    documentElement: new Element(),
    querySelector: selector => bySelector.get(selector) || null,
    focusLog: [],
    createElement: () => makeElement(),
    createElementNS: () => makeElement(),
  };
  function makeElement() {
    const element = new Element();
    element.ownerDocument = document;
    return element;
  }
  for (const element of [...bySelector.values(), ...rootSelectors.values(), ...modes, scenario, document.body]) {
    element.ownerDocument = document;
  }
  document.activeElement = document.body;
  const calls = [];
  const countedCore = {
    affectedNodes: core.affectedNodes,
    traceFlow: (...args) => { calls.push(args); return core.traceFlow(...args); },
  };
  const windowListeners = new Map();
  const window = {
    HarfushaLabCore: countedCore,
    location: { hash: '', pathname: '/', search: '' },
    history: { replaceState(_state, _title, url) { window.location.hash = new URL(url, 'https://synthetic.example.test').hash; } },
    addEventListener(type, callback) { windowListeners.set(type, callback); },
    dispatchEvent() {},
  };
  vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../../webroot/assets/js/homelab.js'), 'utf8'), { document, window, HTMLElement: Element, Event });
  return { calls, modes, flowResult: rootSelectors.get('[data-flow-result]'), flowSelect,
    devices: rootSelectors.get('[data-lab-devices]'), services: rootSelectors.get('[data-lab-services]'), scenario, document, window, windowListeners };
}

test('homelab skips route tracing outside flows and renders it when selected', () => {
  const { calls, modes, flowResult } = renderLab();
  assert.equal(calls.length, 0, 'initial services view does not trace a route');

  modes[1].listeners.get('click')();
  assert.equal(calls.length, 0, 'dependency view does not trace a route');
  modes[2].listeners.get('click')();
  assert.equal(calls.length, 1, 'flows view traces once');
  assert.equal(flowResult.textContent, 'Modeled path is available.');

  modes[0].listeners.get('click')();
  assert.equal(calls.length, 1, 'returning to services does not trace again');
});

for (const language of ['cs', 'en']) {
  const node = (devices, id) => devices.querySelector(`[data-lab-node-id="${id}"]`);
  test(`${language}: hash navigation does not steal focus from an unrelated control`, () => {
    const { modes, devices, document, window, windowListeners } = renderLab(language);
    modes[0].focus();
    document.focusLog.length = 0;
    window.location.hash = '#node-router';
    windowListeners.get('hashchange')();
    assert.equal(node(devices, 'router').attributes.get('aria-pressed'), 'true');
    assert.ok(document.activeElement === modes[0], 'unrelated control retains focus');
    assert.equal(document.focusLog.length, 0, 'no scripted focus transfer');
  });

  test(`${language}: replaced device focus and explicit node choice still work`, () => {
    const { modes, devices, services, document, window, windowListeners } = renderLab(language);
    node(devices, 'pi').focus();
    window.location.hash = '#node-router';
    windowListeners.get('hashchange')();
    assert.ok(document.activeElement === node(devices, 'router'), 'replaced node transfers focus');
    modes[1].focus();
    modes[1].listeners.get('click')();
    const dependency = services.children.flatMap(item => item.children).find(item => item.listeners.has('click'));
    assert.ok(dependency, 'dependency control exists');
    dependency.focus();
    window.location.hash = '#node-pi';
    windowListeners.get('hashchange')();
    assert.ok(document.activeElement === node(devices, 'pi'), 'replaced dependency transfers focus');
    node(devices, 'internet').listeners.get('click')();
    assert.ok(document.activeElement === node(devices, 'internet'), 'explicit device choice focuses its new button');
    assert.equal(node(devices, 'internet').attributes.get('aria-pressed'), 'true');
  });

  test(`${language}: scenario focuses its result exactly once, not the intermediate device`, () => {
    const { scenario, devices, flowResult, document } = renderLab(language);
    scenario.focus();
    document.focusLog.length = 0;
    scenario.listeners.get('click')();
    assert.equal(node(devices, 'router').attributes.get('aria-pressed'), 'true');
    assert.ok(document.activeElement === flowResult, 'scenario result owns focus');
    assert.equal(document.focusLog.length, 1, 'no intermediate device focus');
    assert.ok(document.focusLog[0] === flowResult);
    assert.match(flowResult.textContent, /Router/);
  });
}
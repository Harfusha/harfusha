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
    this.classList = {
      add: name => this.attributes.set(`class:${name}`, true),
      toggle: (name, force) => this.attributes.set(`class:${name}`, force),
    };
  }
  addEventListener(type, callback) { this.listeners.set(type, callback); }
  setAttribute(name, value) { this.attributes.set(name, value); }
  append(...children) { this.children.push(...children); }
  replaceChildren(...children) { this.children = children; }
  querySelector(selector) {
    const id = selector.match(/data-lab-node-id="([^"]+)"/)?.[1];
    return this.children.find(child => child.dataset?.labNodeId === id) || null;
  }
  focus() {}
}

function renderLab() {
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

  const document = {
    body: { dataset: { language: 'en' } },
    documentElement: new Element(),
    querySelector: selector => bySelector.get(selector) || null,
    createElement: () => new Element(),
    createElementNS: () => new Element(),
  };
  const calls = [];
  const countedCore = {
    affectedNodes: core.affectedNodes,
    traceFlow: (...args) => { calls.push(args); return core.traceFlow(...args); },
  };
  const window = {
    HarfushaLabCore: countedCore,
    location: { hash: '', pathname: '/', search: '' },
    history: { replaceState() {} },
    addEventListener() {},
    dispatchEvent() {},
  };
  vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../../webroot/assets/js/homelab.js'), 'utf8'), { document, window, HTMLElement: Element, Event });
  return { calls, modes, flowResult: rootSelectors.get('[data-flow-result]'), flowSelect };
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

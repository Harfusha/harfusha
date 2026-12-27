'use strict';
const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const core = require('../../webroot/assets/js/lab-core.js');
const template = fs.readFileSync(path.join(__dirname, '../../templates/Pages/homelab.php'), 'utf8');
const rootMarkup = template.match(/<div class="lab-shell" data-homelab data-lang="[^"]*"[^>]*>/)?.[0] || '';
const fallbackMarkup = template.match(/<div class="lab-fallback"[^>]*>/)?.[0] || '';

class Element {
  constructor(dataset = {}) {
    this.dataset = dataset;
    this.children = [];
    this.listeners = new Map();
    this.attributes = new Map();
    this.style = {};
    this.hidden = false;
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

function renderLab(language = 'en', options = {}) {
  const nodes = [
    { id: 'internet', name: 'Internet', x: 10, y: 10, kind: 'network', depends: [], services: [], tech: [], description_cs: '', description_en: '' },
    { id: 'router', name: 'Router', x: 20, y: 20, kind: 'network', depends: ['internet'], services: [], tech: [], description_cs: '', description_en: '' },
    { id: 'pi', name: 'Pi', x: 30, y: 30, kind: 'server', depends: ['router'], services: ['DNS'], tech: [], description_cs: '', description_en: '' },
  ];
  const flow = { id: 'dns', path: ['internet', 'router', 'pi'], title_cs: 'DNS', title_en: 'DNS', description_cs: 'Popis', description_en: 'Description', steps_cs: ['Krok 1', 'Krok 2', 'Krok 3'], steps_en: ['Step 1', 'Step 2', 'Step 3'] };
  const bySelector = new Map();
  const put = (selector, element = new Element()) => (bySelector.set(selector, element), element);
  const root = put('[data-homelab]');
  root.hidden = /\shidden(?:\s|>)/.test(rootMarkup);
  const fallback = fallbackMarkup.includes('data-homelab-fallback') ? put('[data-homelab-fallback]') : null;
  if (fallback) fallback.hidden = /\shidden(?:\s|>)/.test(fallbackMarkup);
  const rootSelectors = new Map();
  root.querySelector = selector => rootSelectors.get(selector) || null;
  const underRoot = (selector, element = new Element()) => (rootSelectors.set(selector, element), element);
  const json = put('#topology-data');
  json.textContent = options.badJson ? '{' : JSON.stringify(options.noDefaultNode ? nodes.filter(item => item.id !== 'pi') : nodes);
  const flows = put('#topology-flows');
  flows.textContent = JSON.stringify(options.emptyFlows ? [] : [flow]);
  underRoot('[data-lab-devices]');
  const modes = ['services', 'dependencies', 'flows'].map(view => new Element({ labView: view }));
  root.querySelectorAll = selector => selector === '[data-lab-view]' && !options.noModes ? modes.filter(button => button.dataset.labView !== options.missingMode) : [];
  underRoot('[data-failure-mode]').checked = false;
  for (const selector of ['[data-lab-name]', '[data-lab-description]', '[data-lab-tech]', '[data-lab-services]', '[data-lab-note]', '[data-lab-index]', '[data-flow-toolbar]', '[data-flow-inspector]', '[data-flow-title]', '[data-flow-description]', '[data-flow-steps]', '[data-flow-result]']) underRoot(selector);
  const flowSelect = underRoot('[data-flow-select]');
  const scenarioGroup = underRoot('[data-lab-scenarios]');
  scenarioGroup.hidden = true;
  const scenario = new Element({ labScenario: 'dns', failNode: 'router' });
  scenarioGroup.querySelectorAll = selector => selector === '[data-lab-scenario]' ? [scenario] : [];
  if (options.missingSelector) rootSelectors.delete(options.missingSelector);
  if (options.listenerFailure) rootSelectors.get('[data-failure-mode]').addEventListener = () => { throw new Error('listener unavailable'); };

  const document = {
    body: new Element({ language }),
    documentElement: new Element(),
    querySelector: selector => bySelector.get(selector) || null,
    focusLog: [],
    createElement: () => { if (options.renderFailure) throw new Error('render unavailable'); return makeElement(); },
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
    affectedNodes: options.coreFailure ? () => { throw new Error('graph unavailable'); } : core.affectedNodes,
    traceFlow: (...args) => { calls.push(args); return core.traceFlow(...args); },
  };
  const windowListeners = new Map();
  const historyCalls = [], locationEvents = [];
  const historyState = { fixture: 'preserve' };
  const window = {
    HarfushaLabCore: options.missingCore ? undefined : options.partialCore ? { affectedNodes: countedCore.affectedNodes } : countedCore,
    location: { hash: options.initialHash || '', pathname: '/', search: '' },
    history: options.missingHistory ? undefined : {
      state: historyState,
      replaceState(state, _title, url) {
        historyCalls.push({state, url});
        if (options.deniedHistory) throw new DOMException('History unavailable', 'SecurityError');
        window.location.hash = new URL(url, 'https://synthetic.example.test').hash;
      },
    },
    addEventListener(type, callback) { windowListeners.set(type, callback); },
    dispatchEvent(event) { locationEvents.push(event.type); },
  };
  vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../../webroot/assets/js/homelab.js'), 'utf8'), { document, window, HTMLElement: Element, Event, DOMException });
  return { root, fallback, scenarioGroup, calls, modes, flowResult: rootSelectors.get('[data-flow-result]'), flowSelect,
    devices: rootSelectors.get('[data-lab-devices]'), services: rootSelectors.get('[data-lab-services]'), scenario, document, window, windowListeners,
    historyCalls, historyState, locationEvents };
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

for (const language of ['cs', 'en']) {
  const node = (devices, id) => devices.querySelector(`[data-lab-node-id="${id}"]`);
  for (const mode of ['deniedHistory', 'missingHistory']) {
    test(`${language}: ${mode} cannot block device or dependency selection/focus`, () => {
      const fixture = renderLab(language, {[mode]: true});
      const { devices, document, window, modes, services, locationEvents } = fixture;
      node(devices, 'router').listeners.get('click')();
      assert.equal(node(devices, 'router').attributes.get('aria-pressed'), 'true');
      assert.equal(document.activeElement, node(devices, 'router'));
      assert.equal(window.location.hash, '');
      modes[1].listeners.get('click')();
      const dependency = services.children.flatMap(item => item.children).find(item => item.listeners.has('click'));
      assert.ok(dependency);
      dependency.listeners.get('click')();
      assert.equal(node(devices, 'internet').attributes.get('aria-pressed'), 'true');
      assert.equal(document.activeElement, node(devices, 'internet'));
      assert.equal(locationEvents.length, 0, 'no claimed URL change');
    });

    test(`${language}: ${mode} still renders the chosen outage scenario and focuses result`, () => {
      const { scenario, devices, flowResult, document, window, locationEvents } = renderLab(language, {[mode]: true});
      scenario.focus(); document.focusLog.length = 0;
      scenario.listeners.get('click')();
      assert.equal(node(devices, 'router').attributes.get('aria-pressed'), 'true');
      assert.equal(node(devices, 'router').attributes.get('class:is-down'), true);
      assert.equal(node(devices, 'pi').attributes.get('class:is-down'), true);
      assert.match(flowResult.textContent, /Router/);
      assert.equal(document.activeElement, flowResult);
      assert.deepEqual(document.focusLog, [flowResult]);
      assert.equal(window.location.hash, '');
      assert.equal(locationEvents.length, 0);
    });
  }

  test(`${language}: successful node URLs preserve existing history state only on a real URL transition`, () => {
    const { devices, window, historyCalls, historyState, locationEvents, windowListeners } = renderLab(language, {initialHash:'#node-pi'});
    node(devices, 'router').listeners.get('click')();
    assert.equal(window.location.hash, '#node-router');
    assert.deepEqual(historyCalls, [{state: historyState, url: '/#node-router'}]);
    assert.deepEqual(locationEvents, ['portfolio:locationchange']);
    node(devices, 'router').listeners.get('click')();
    assert.equal(historyCalls.length, 1);
    assert.equal(locationEvents.length, 1);
    window.location.hash = '#node-pi';
    windowListeners.get('hashchange')();
    assert.equal(node(devices, 'pi').attributes.get('aria-pressed'), 'true');
    assert.equal(historyCalls.length, 1);
    assert.equal(locationEvents.length, 1);
  });
}

test('homelab text paths are a real first-use fallback, not conditional on noscript', () => {
  assert.match(rootMarkup, /\shidden(?:\s|>)/, 'interactive shell starts hidden');
  assert.match(fallbackMarkup, /data-homelab-fallback/);
  assert.doesNotMatch(fallbackMarkup, /\shidden(?:\s|>)/);
  assert.doesNotMatch(template, /<noscript>/);
  assert.match(template, /foreach \(\$flows as \$flow\)/);
  assert.match(template, /stepsCs\[\$i\]/);
  assert.match(template, /stepsEn\[\$i\]/);
  assert.match(template, /impact-matrix-table/);
  assert.doesNotMatch(template, /class="lab-toolbar requires-js"/, 'component does not depend on global app.js');
  assert.doesNotMatch(template, /class="lab-scenarios requires-js"/);
  const appCss = fs.readFileSync(path.join(__dirname, '../../webroot/assets/css/app.css'), 'utf8');
  assert.match(appCss, /\[hidden\]\{display:none!important\}/);
  const portfolioCss = fs.readFileSync(path.join(__dirname, '../../webroot/assets/css/portfolio.css'), 'utf8');
  assert.match(portfolioCss, /\.lab-toolbar, \.lab-flow-toolbar, \.lab-scenarios \{/,
    'existing print suppression remains after local readiness replaces requires-js');
});

for (const language of ['cs', 'en']) {
  test(`${language}: successful initial render switches to the interactive shell exactly once`, () => {
    const { root, fallback, scenarioGroup, devices, calls, document, windowListeners } = renderLab(language);
    assert.equal(root.hidden, false);
    assert.equal(fallback?.hidden, true);
    assert.equal(scenarioGroup.hidden, false);
    assert.equal(devices.children.filter(child => child.dataset?.labNodeId).length, 3);
    assert.equal(devices.querySelector('[data-lab-node-id="pi"]').attributes.get('aria-pressed'), 'true');
    assert.equal(document.focusLog.length, 0);
    assert.equal(calls.length, 0, 'initial services view does not trace a route');
    assert.ok(windowListeners.has('hashchange'));
  });

  test(`${language}: valid initial deep link selects its original node before reveal`, () => {
    const { root, fallback, devices, document, window } = renderLab(language, { initialHash: '#node-router' });
    assert.equal(root.hidden, false);
    assert.equal(fallback?.hidden, true);
    assert.equal(devices.querySelector('[data-lab-node-id="router"]').attributes.get('aria-pressed'), 'true');
    assert.equal(window.location.hash, '#node-router');
    assert.equal(document.focusLog.length, 0);
  });

  for (const [name, options] of [
    ['missing core', { missingCore: true }],
    ['partial core', { partialCore: true }],
    ['bad JSON', { badJson: true }],
    ['empty flows', { emptyFlows: true }],
    ['missing default node', { noDefaultNode: true, initialHash: '#missing' }],
    ['missing required control', { missingSelector: '[data-flow-result]' }],
    ['no view controls', { noModes: true }],
    ['missing flow view control', { missingMode: 'flows' }],
    ['missing services view control', { missingMode: 'services' }],
    ['graph computation failed', { coreFailure: true }],
    ['DOM render failed', { renderFailure: true }],
    ['listener setup failed', { listenerFailure: true }],
  ]) {
    test(`${language}: ${name} leaves only usable text fallback`, () => {
      const { root, fallback, scenarioGroup, document, windowListeners } = renderLab(language, options);
      assert.equal(root.hidden, true, 'incomplete interactive shell stays hidden');
      assert.equal(fallback?.hidden, false, 'text data paths remain visible');
      assert.equal(scenarioGroup.hidden, true);
      assert.equal(windowListeners.has('hashchange'), false, 'no partial global handler');
      assert.equal(document.focusLog.length, 0);
    });
  }
}

'use strict';
const assert = require('node:assert/strict');
const {test} = require('node:test');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const source = fs.readFileSync(process.env.APP_JS || path.resolve(__dirname, '../../webroot/assets/js/app.js'), 'utf8');

class Element {
  constructor() {
    this.dataset = {};
    this.hidden = false;
    this.textContent = '';
    this.attributes = new Map();
    this.listeners = new Map();
    const classes = new Set();
    this.classList = {
      add: x => classes.add(x), remove: x => classes.delete(x),
      contains: x => classes.has(x),
      toggle: (x, on) => {if (on) classes.add(x); else classes.delete(x);}
    };
  }
  setAttribute(name, value) {this.attributes.set(name, String(value));}
  getAttribute(name) {return this.attributes.get(name) ?? null;}
  removeAttribute(name) {this.attributes.delete(name);}
  addEventListener(name, fn) {this.listeners.set(name, fn);}
  querySelector(name) {return name === '.anchor-icon' ? this.icon : null;}
  querySelectorAll() {return [];}
  click() {
    const event = {preventDefault() {}, stopPropagation() {}};
    return this.listeners.get('click')(event);
  }
}
function deferred() {
  let resolve, reject;
  const promise = new Promise((ok, fail) => {resolve = ok; reject = fail;});
  return {promise, resolve, reject};
}
function fixture({language = 'en', clipboard = true, promptThrows = false} = {}) {
  const buttons = ['first', 'second'].map(id => {
    const button = new Element();
    button.dataset.copyAnchor = id;
    button.dataset.copyUrl = '/en/journal/entry-' + id;
    button.icon = new Element();
    button.icon.textContent = 'link';
    button.setAttribute('title', 'Copy link');
    button.hidden = true;
    return button;
  });
  const calls = [], prompts = [];
  let copiedValue = null, status = null;
  let time = 0, sequence = 0;
  const timers = new Map();
  const queuedCallbacks = [];
  const body = new Element();
  body.dataset.language = language;
  body.appendChild = element => {status = element;};
  const document = {documentElement: new Element(), body,
    querySelector: () => null,
    querySelectorAll: selector => selector === '[data-copy-anchor]' ? buttons : [],
    createElement: () => new Element(),
    getElementById: () => null,
  };
  const window = {
    location: {href: 'https://example.test/en/journal?q=word', origin: 'https://example.test', hash: '', pathname: '/en/journal', search: '?q=word'},
    prompt: (label, text) => {prompts.push({label, text}); if (promptThrows) throw Error('dialog denied'); return null;},
    addEventListener() {},
  };
  const navigator = {};
  if (clipboard) navigator.clipboard = {writeText: value => {
    const operation = deferred();
    calls.push({value, ...operation});
    return operation.promise.then(() => {copiedValue = value;});
  }};
  vm.runInNewContext(source, {
    document, window, navigator, HTMLElement: Element, Node: Element, HTMLDetailsElement: Element, URL,
    setTimeout: (callback, ms) => {const id = ++sequence; queuedCallbacks.push(callback); timers.set(id, {at: time + ms, callback}); return id;},
    clearTimeout: id => timers.delete(id),
  }, {filename:'app.js'});
  return {buttons, calls, prompts, navigator, queuedCallbacks, get status(){return status;}, get copiedValue(){return copiedValue;},
    advance: ms => {time += ms; for (const [id, timer] of [...timers]) if (timer.at <= time && timers.has(id)) {timers.delete(id);timer.callback();}}
  };
}
test('ordinary successful copy confirms actual settled write and clears its badge', async () => {
  const f = fixture();
  const [a] = f.buttons;
  assert.equal(a.hidden, false);
  assert.equal(f.status.getAttribute('role'), 'status');
  const pending = a.click();
  assert.equal(f.calls.length, 1);
  assert.equal(f.calls[0].value, 'https://example.test/en/journal/entry-first');
  assert.equal(a.classList.contains('is-copied'), false);
  f.calls[0].resolve(); await pending;
  assert.equal(f.copiedValue, f.calls[0].value);
  assert.equal(a.classList.contains('is-copied'), true);
  assert.equal(f.status.textContent, 'Copied!');
  f.advance(1500);
  assert.equal(a.classList.contains('is-copied'), false);
  assert.equal(f.status.textContent, '');
});
test('same button repeated while unresolved writes only once', async () => {
  const f = fixture();
  const [a] = f.buttons;
  const pending = a.click();
  const duplicate = a.click();
  assert.equal(f.calls.length, 1);
  await duplicate;
  f.calls[0].resolve(); await pending;
  assert.equal(f.status.textContent, 'Copied!');
});
test('different pending click never falsely confirms or races the clipboard', async () => {
  const f = fixture();
  const [a,b] = f.buttons;
  const first = a.click(); const second = b.click();
  assert.equal(f.calls.length, 1);
  await second;
  assert.equal(b.classList.contains('is-copied'), false);
  assert.match(f.status.textContent, /Another link/);
  f.calls[0].resolve(); await first;
  assert.equal(a.classList.contains('is-copied'), true);
  assert.equal(b.classList.contains('is-copied'), false);
  assert.match(f.status.textContent, /first link was copied.*other link again/i);
  const retry=b.click();
  assert.equal(f.calls.length, 2);
  f.calls[1].resolve(); await retry;
  assert.equal(f.copiedValue, 'https://example.test/en/journal/entry-second');
  assert.equal(b.classList.contains('is-copied'), true);
  assert.equal(f.status.textContent, 'Copied!');
});
test('failed prior copy never confirms replacement; retries stay possible', async () => {
  const f = fixture();
  const [a,b] = f.buttons;
  const first = a.click(), second = b.click();
  assert.equal(f.calls.length, 1); await second;
  f.calls[0].reject(Error('permission denied')); await first;
  assert.equal(f.prompts.length, 1);
  assert.equal(f.prompts[0].text, 'https://example.test/en/journal/entry-first');
  assert.equal(a.classList.contains('is-copied'), false);
  assert.match(f.status.textContent, /unavailable/i);
  const retry = b.click(); f.calls[1].resolve(); await retry;
  assert.equal(b.classList.contains('is-copied'), true);
});
test('clipboard unavailable keeps manual prompt without success', async () => {
  const f = fixture({clipboard:false}); const [a] = f.buttons;
  await a.click();
  assert.equal(f.prompts.length, 1);
  assert.equal(f.prompts[0].text, 'https://example.test/en/journal/entry-first');
  assert.equal(a.classList.contains('is-copied'), false);
});
test('denied fallback dialog does not leave stuck operation or an unhandled rejection', async () => {
  const f = fixture({clipboard:false,promptThrows:true}); const [a,b] = f.buttons;
  await a.click(); await b.click();
  assert.equal(f.prompts.length, 2);
  assert.equal(a.classList.contains('is-copied'), false);
  assert.equal(b.classList.contains('is-copied'), false);
});
test('busy state is accessible without altering keyboard focus or existing attributes', async () => {
  const f = fixture({language:'cs'});const [a,b] = f.buttons;
  a.setAttribute('aria-busy','false');
  const first=a.click();assert.equal(a.getAttribute('aria-busy'),'true');
  assert.equal(a.icon.textContent,'…');
  assert.equal(a.getAttribute('disabled'),null);
  const other=b.click();assert.equal(f.calls.length,1);await other;
  assert.match(f.status.textContent,/Kopíruje se jiný odkaz/);
  f.calls[0].resolve();await first;
  assert.equal(a.getAttribute('aria-busy'),'false');
  assert.match(f.status.textContent,/První odkaz zkopírován/);
});
test('a prior badge timer cannot clear newer clipboard status while pending', async () => {
  const f = fixture(); const [a,b] = f.buttons;
  const first=a.click(); f.calls[0].resolve(); await first;
  f.advance(800);
  const next=b.click();
  f.advance(800);
  assert.equal(a.classList.contains('is-copied'),false);
  assert.match(f.status.textContent,/Copying the link/);
  assert.equal(b.getAttribute('aria-busy'),'true');
  f.calls[1].resolve();await next;
  assert.equal(f.status.textContent,'Copied!');
  f.advance(1500); assert.equal(f.status.textContent,'');
});

test('already queued older timer cannot clear newer admitted same-button feedback', async () => {
  const f = fixture(); const [a] = f.buttons;
  const first=a.click(); f.calls[0].resolve(); await first;
  const older=f.queuedCallbacks.slice();
  const next=a.click();
  older.forEach(callback=>callback());
  assert.equal(a.icon.textContent,'…');
  assert.match(f.status.textContent,/Copying the link/);
  f.calls[1].resolve(); await next;
  older.forEach(callback=>callback());
  assert.equal(a.icon.textContent,'✓');
  assert.equal(f.status.textContent,'Copied!');
  f.queuedCallbacks.slice(older.length).forEach(callback=>callback());
  assert.equal(a.icon.textContent,'link');
  assert.equal(f.status.textContent,'');
});
test('older other-button timer may reset its own badge but not new feedback', async () => {
  const f = fixture(); const [a,b] = f.buttons;
  const first=a.click(); f.calls[0].resolve();await first;
  const older=f.queuedCallbacks.slice();
  const next=b.click(); f.calls[1].resolve();await next;
  older.forEach(callback=>callback());
  assert.equal(a.icon.textContent,'link');
  assert.equal(b.icon.textContent,'✓');
  assert.equal(f.status.textContent,'Copied!');
});

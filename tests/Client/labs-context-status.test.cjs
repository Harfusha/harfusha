"use strict";
const assert = require("node:assert/strict");
const test = require("node:test");
const fs = require("node:fs");
const path = require("node:path");
const vm = require("node:vm");

const template = fs.readFileSync(path.resolve(__dirname, "../../templates/element/lab_context.php"), "utf8");
const source = fs.readFileSync(path.resolve(__dirname, "../../webroot/assets/js/labs.js"), "utf8");

class Element {
  constructor(dataset = {}) {
    this.dataset = dataset;
    this.textContent = "";
    this.children = [];
    this.attrs = new Map();
    this.classes = new Set();
    this.listeners = new Map();
    this.one = new Map();
    this.many = new Map();
    this.classList = {
      contains: key => this.classes.has(key),
      toggle: (key, enabled) => enabled ? this.classes.add(key) : this.classes.delete(key),
    };
  }
  querySelector(key) { return this.one.get(key) || null; }
  querySelectorAll(key) { return this.many.get(key) || []; }
  addEventListener(key, callback) { this.listeners.set(key, callback); }
  setAttribute(key, value) { this.attrs.set(key, value); }
  replaceChildren(...children) { this.children = children; }
  append(...children) { this.children.push(...children); }
  click() { this.listeners.get("click")?.(); }
  focus() { this.ownerDocument.activeElement = this; }
}

const resultTags = [...template.matchAll(/<span\b([^>]*\bdata-context-result\b[^>]*)>/g)];
assert.equal(resultTags.length, 1, "one existing visible result node");
const attributes = new Map([...resultTags[0][1].matchAll(/([\w-]+)(?:="([^"]*)")?/g)]
  .map(match => [match[1], match[2] ?? ""]));
assert.ok(template.includes("1 přesná definice") && template.includes("1 exact definition"));

function fixture(language, { run = true, alter = () => {} } = {}) {
  const root = new Element();
  const interactive = new Element(), fallback = new Element();
  interactive.hidden = true; fallback.hidden = false;
  root.one.set("[data-context-interactive]", interactive);
  root.one.set("[data-context-fallback]", fallback);
  const result = new Element(), query = new Element(), results = new Element();
  result.attrs = new Map(attributes);
  result.textContent = language === "cs" ? "1 přesná definice" : "1 exact definition";
  const tabs = ["symbol-def", "multi-ref", "ambiguous"].map(id => new Element({contextScenario: id}));
  tabs[0].classes.add("active");
  tabs[0].setAttribute("aria-pressed", "true");
  tabs.slice(1).forEach(t => t.setAttribute("aria-pressed", "false"));
  root.many.set("[data-context-scenario]", tabs);
  root.one.set("[data-context-result]", result);
  root.one.set("[data-context-query]", query);
  root.one.set("[data-context-results]", results);
  const document = { body: { dataset: { language } }, activeElement: null,
    querySelector: key => key === "[data-context-lab]" ? root : null,
    createElement: () => new Element() };
  tabs.forEach(tab => { tab.ownerDocument = document; });
  const f = { root, interactive, fallback, result, query, results, tabs, document };
  alter(f);
  if (run) vm.runInNewContext(source, { document, HTMLElement: Element });
  return f;
}

for (const language of ["cs", "en"]) {
  const related = language === "cs" ? "3 související místa" : "3 related locations";
  const empty = language === "cs" ? "Žádná shoda" : "No matches";
  const initial = language === "cs" ? "1 přesná definice" : "1 exact definition";
  test("existing context transitions preserve the visible result and keyboard focus (" + language + ")", () => {
    const f = fixture(language);
    f.tabs[1].focus(); f.tabs[1].click();
    assert.equal(f.result.textContent, related);
    assert.equal(f.results.children.length, 3);
    assert.equal(f.document.activeElement, f.tabs[1]);
    assert.equal(f.tabs[1].attrs.get("aria-pressed"), "true");
    f.tabs[2].focus(); f.tabs[2].click();
    assert.equal(f.result.textContent, empty);
    assert.equal(f.results.children.length, 1);
    assert.match(f.results.children[0].textContent, language === "cs" ? /nebyl nalezen/ : /No matching symbol/);
    assert.equal(f.document.activeElement, f.tabs[2]);
    f.tabs[0].click();
    assert.equal(f.result.textContent, initial);
    assert.equal(f.root.querySelector("[data-context-result]"), f.result);
    assert.equal(f.results.children.length, 1);
  });

  test("the same changing visible result is an atomic polite status (" + language + ")", () => {
    const f = fixture(language);
    assert.equal(f.result.attrs.get("role"), "status");
    assert.equal(f.result.attrs.get("aria-atomic"), "true");
    assert.equal(f.result.attrs.has("aria-live"), false, "status already has implicit polite live behavior");
    for (const [index, expected] of [[1, related], [2, empty], [0, initial]]) {
      f.tabs[index].focus(); f.tabs[index].click();
      assert.equal(f.root.querySelector("[data-context-result]"), f.result);
      assert.equal(f.result.textContent, expected);
      assert.equal(f.result.attrs.get("role"), "status");
      assert.equal(f.document.activeElement, f.tabs[index]);
    }
  });
}

for (const language of ["cs", "en"]) {
  test("context without its separate lab script retains a complete honest static overview (" + language + ")", () => {
    const f = fixture(language, { run: false });
    assert.equal(f.interactive.hidden, true);
    assert.equal(f.fallback.hidden, false);
    assert.match(template, /<div[^>]*data-context-interactive\s+hidden>/);
    assert.match(template, /<div[^>]*data-context-fallback>/);
    assert.doesNotMatch(template, /<noscript\b|\brequires-js\b/);
    const fallback = template.slice(template.indexOf("data-context-fallback"));
    for (const label of (language === "cs"
      ? ["1 přesná definice", "3 související místa", "Žádná shoda", "nejde o běh Local AI Hub"]
      : ["1 exact definition", "3 related locations", "No matches", "not a Local AI Hub or live model run"])) {
      assert.ok(fallback.includes(label), label);
    }
    for (const file of ["Auth/LoginLimiter.php:6-12", "Http/RateLimitMiddleware.php:6-18", "Auth/LoginLimiterTest.php:6-15"]) {
      assert.ok(fallback.includes(file), file);
    }
    assert.ok(f.tabs.every(tab => !tab.listeners.has("click")));
  });

  test("context reveals only a complete bound interface and keeps valid focus (" + language + ")", () => {
    const valid = fixture(language);
    assert.equal(valid.interactive.hidden, false);
    assert.equal(valid.fallback.hidden, true);
    assert.equal(valid.results.children.length, 1);
    assert.equal(valid.result.textContent, language === "cs" ? "1 přesná definice" : "1 exact definition");
    assert.ok(valid.tabs.every(tab => tab.listeners.has("click")));
    for (const alter of [
      f => f.root.one.delete("[data-context-results]"),
      f => f.root.one.delete("[data-context-fallback]"),
      f => { f.tabs[1].dataset.contextScenario = f.tabs[0].dataset.contextScenario; },
      f => { f.tabs[1].dataset.contextScenario = "unknown"; },
      f => f.tabs[1].classes.add("active"),
      f => f.tabs[0].classes.delete("active"),
      f => { f.document.createElement = () => { throw Error("synthetic render failure"); }; },
    ]) {
      const f = fixture(language, { alter });
      assert.equal(f.interactive.hidden, true);
      assert.equal(f.fallback.hidden, false);
      assert.ok(f.tabs.every(tab => !tab.listeners.has("click")));
    }
  });
}

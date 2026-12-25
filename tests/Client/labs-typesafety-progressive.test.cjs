"use strict";
const assert = require("node:assert/strict");
const test = require("node:test");
const fs = require("node:fs");
const path = require("node:path");
const vm = require("node:vm");

const source = fs.readFileSync(path.resolve(__dirname, "../../webroot/assets/js/labs.js"), "utf8");
const template = fs.readFileSync(path.resolve(__dirname, "../../templates/element/lab_typesafety.php"), "utf8");

const attributes = tag => new Map([...tag.matchAll(/([\w-]+)(?:="([^"]*)")?/g)]
  .map(match => [match[1], match[2] ?? ""]));
const toolbar = attributes(template.match(/<div class="lab-tabs"[^>]*>/)[0]);
const tabTags = [...template.matchAll(/<button\b[^>]*\bdata-ts-tab="(?:before|after)"[^>]*>/g)].map(m => attributes(m[0]));
const panelTags = [...template.matchAll(/<div\b[^>]*\bdata-ts-panel="(?:before|after)"[^>]*>/g)].map(m => attributes(m[0]));

class Element {
  constructor(attrs = new Map(), dataset = {}) {
    this.attrs = new Map(attrs);
    this.dataset = dataset;
    this.id = attrs.get("id") || "";
    this.hidden = attrs.has("hidden");
    this.classes = new Set((attrs.get("class") || "").split(" "));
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
  addEventListener(key, callback) {
    if (this.failBinding) throw new Error("synthetic handler setup failure");
    this.listeners.set(key, callback);
  }
  setAttribute(key, value) { this.attrs.set(key, value); }
  getAttribute(key) { return this.attrs.get(key) ?? null; }
  click() { this.listeners.get("click")?.(); }
}

function fixture(language, fault = "") {
  const root = new Element();
  const controls = new Element(toolbar);
  const tabs = tabTags.map(attrs => new Element(attrs, {tsTab: attrs.get("data-ts-tab")}));
  const panels = panelTags.map(attrs => new Element(attrs, {tsPanel: attrs.get("data-ts-panel")}));
  assert.equal(tabs.length, 2);
  assert.equal(panels.length, 2);
  controls.many.set("[data-ts-tab]", tabs);
  root.many.set("[data-ts-tab]", tabs);
  if (toolbar.has("data-ts-controls")) root.one.set("[data-ts-controls]", controls);
  root.many.set("[data-ts-panel]", fault === "missing-panel" ? panels.slice(0, 1) : panels);
  if (fault === "mismatch") tabs[1].attrs.set("aria-controls", "wrong-id");
  if (fault === "handler-error") tabs[1].failBinding = true;
  const document = { body: { dataset: { language } },
    querySelector: key => key === "[data-type-safety-lab]" ? root : null };
  vm.runInNewContext(source, {document, HTMLElement: Element});
  return {controls, tabs, panels};
}

test("server markup contains both real panels and hides unbound controls", () => {
  assert.equal(toolbar.has("hidden"), true);
  assert.equal(toolbar.has("data-ts-controls"), true);
  assert.equal(panelTags.length, 2);
  assert.ok(panelTags.every(attrs => !attrs.has("hidden")));
});

for (const language of ["en", "cs"]) {
  test("real enhancement binds and selects both owned panels (" + language + ")", () => {
    const f = fixture(language);
    assert.equal(f.controls.hidden, false);
    assert.deepEqual(f.panels.map(p => p.hidden), [false, true]);
    assert.deepEqual(f.tabs.map(t => t.getAttribute("aria-pressed")), ["true", "false"]);
    f.tabs[1].click();
    assert.deepEqual(f.panels.map(p => p.hidden), [true, false]);
    assert.deepEqual(f.tabs.map(t => t.getAttribute("aria-pressed")), ["false", "true"]);
    f.tabs[0].click();
    assert.deepEqual(f.panels.map(p => p.hidden), [false, true]);
    assert.deepEqual(f.tabs.map(t => t.getAttribute("aria-pressed")), ["true", "false"]);
  });
  for (const fault of ["missing-panel", "mismatch", "handler-error"]) {
    test("incomplete enhancement keeps actual content and controls safe (" + language + ", " + fault + ")", () => {
      const f = fixture(language, fault);
      assert.equal(f.controls.hidden, true);
      assert.deepEqual(f.panels.map(p => p.hidden), [false, false]);
    });
  }
}

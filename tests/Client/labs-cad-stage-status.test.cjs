"use strict";
const assert = require("node:assert/strict");
const test = require("node:test");
const fs = require("node:fs");
const path = require("node:path");
const vm = require("node:vm");

const template = fs.readFileSync(path.resolve(__dirname, "../../templates/element/lab_mesh2cad.php"), "utf8");
const source = fs.readFileSync(path.resolve(__dirname, "../../webroot/assets/js/labs.js"), "utf8");

class Element {
  constructor(dataset = {}) {
    this.dataset = dataset;
    this.textContent = "";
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
  getAttribute(key) { return this.attrs.get(key) ?? null; }
  focus() { this.ownerDocument.activeElement = this; }
  click() { this.listeners.get("click")?.(); }
}

function attrs(tag) {
  return new Map([...tag.matchAll(/([\w-]+)(?:="([^"]*)")?/g)].map(m=>[m[1],m[2]??""]));
}
const ids=["raw-scan","segmented","analytical-cad"];
const markup=[...template.matchAll(/<button\b([^>]*\bdata-cad-stage="([^"]+)"[^>]*)>/g)];
assert.deepEqual(markup.map(m=>m[2]),ids);
const descriptions=[...template.matchAll(/<p\b([^>]*\bdata-cad-desc\b[^>]*)>/g)];
const figures=[...template.matchAll(/<svg\b([^>]*\bcad-schematic-svg\b[^>]*)>/g)];
assert.equal(descriptions.length,1);
assert.equal(figures.length,1);

function fixture(language) {
  const root=new Element();
  const tabs=ids.map((id,i)=>{const el=new Element({cadStage:id});el.attrs=attrs(markup[i][1]);return el;});
  tabs[0].classes.add("active");
  const layers=ids.map((id,i)=>{const el=new Element();el.setAttribute("data-layer",id);if(i)el.classes.add("hidden");return el;});
  const fields=Object.fromEntries(["format","entities","accuracy","editability","desc"].map(k=>[k,new Element()]));
  fields.desc.attrs=attrs(descriptions[0][1]);
  root.many.set("[data-cad-stage]",tabs);root.many.set("[data-layer]",layers);
  for(const [name,el] of Object.entries(fields))root.one.set("[data-cad-"+name+"]",el);
  const document={body:{dataset:{language}},activeElement:null,querySelector:key=>key==="[data-mesh2cad-lab]"?root:null};
  tabs.forEach(tab=>tab.ownerDocument=document);
  vm.runInNewContext(source,{document,HTMLElement:Element});
  return {root,tabs,layers,fields,document};
}

for (const language of ["cs","en"]) {
  const accuracy=language==="cs"?"Neměřeno":"Not measured";
  test("CAD stages preserve real existing visual state and honest illustration copy ("+language+")",()=>{
    const f=fixture(language);
    for(const i of [1,2,0]){
      f.tabs[i].focus();f.tabs[i].click();
      assert.deepEqual(f.tabs.map(t=>t.getAttribute("aria-pressed")),ids.map((_,n)=>String(n===i)));
      assert.deepEqual(f.layers.map(t=>t.classes.has("hidden")),ids.map((_,n)=>n!==i));
      assert.equal(f.fields.accuracy.textContent,accuracy);
      assert.equal(f.document.activeElement,f.tabs[i]);
      assert.equal(f.root.querySelector("[data-cad-desc]"),f.fields.desc);
      if(i===2)assert.match(f.fields.desc.textContent,language==="cs"?/Skutečný STEP export ani jeho editovatelnost nejsou doloženy/:/No real STEP export or editability has been verified/);
    }
    assert.ok(template.includes("<noscript>")&&template.includes("not a manufacturing output"));
  });
  test("CAD stage buttons target visible content and the same dynamic description is an atomic polite status ("+language+")",()=>{
    const f=fixture(language);
    const target=f.tabs.map(t=>t.getAttribute("aria-controls"));
    assert.deepEqual(target,["mesh2cad-stage-visual","mesh2cad-stage-visual","mesh2cad-stage-visual"]);
    assert.equal((template.match(/id="mesh2cad-stage-visual"/g)||[]).length,1);
    const desc=f.fields.desc;
    assert.equal(desc.getAttribute("id"),"mesh2cad-stage-description");
    assert.equal(attrs(figures[0][1]).get("aria-describedby"),"mesh2cad-stage-description");
    assert.equal(desc.getAttribute("role"),"status");
    assert.equal(desc.getAttribute("aria-atomic"),"true");
    assert.equal(desc.getAttribute("aria-live"),null,"implicit polite status, no duplicate live attributes");
    for(const i of [2,0,1]){
      f.tabs[i].focus();f.tabs[i].click();
      assert.equal(f.root.querySelector("[data-cad-desc]"),desc);
      assert.equal(f.document.activeElement,f.tabs[i]);
      assert.ok(desc.textContent.length>0);
    }
  });
}

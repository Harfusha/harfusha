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
    this.attrs = new Map();
    this.scrolls = 0;
    this.focuses = 0;
    this.classList = { add: name => this.attrs.set('class:' + name, true), toggle: (name, state) => this.attrs.set('class:' + name, state), contains: name => this.attrs.get('class:' + name) === true };
  }
  addEventListener(type, cb) { this.listeners.set(type, cb); }
  setAttribute(name, value) { this.attrs.set(name, value); }
  getAttribute(name) { return this.attrs.get(name) ?? null; }
  removeAttribute(name) { this.attrs.delete(name); }
  closest() { return null; }
  scrollIntoView(options) { this.scrolls++; this.lastScroll = options?.block; }
  focus() { this.focuses++; }
  fire(type) { this.listeners.get(type)?.(); }
}
class Details extends Element {
  constructor(...args) { super(...args); this.open = false; }
}

function renderMap(language, restored = {}, hash = '') {
  const root = new Element();
  const search = new Element(), theme = new Element(), state = new Element(), reset = new Element(),
    status = new Element({label: language === 'cs' ? 'Zobrazené projekty:' : 'Projects shown:'}),
    empty = new Element(), controls = new Element();
  search.value = restored.search ?? '';
  theme.value = restored.theme ?? 'all';
  state.value = restored.state ?? 'all';
  reset.hidden = true;
  const cards = [
    Object.assign(new Element({search:'Příliš žluťoučký kůň',theme:'local',state:'documented'}),{id:'map-project-alpha'}),
    Object.assign(new Element({search:'Infrastructure notes',theme:'remote',state:'planned'}),{id:'map-project-beta'}),
    Object.assign(new Element({search:'Local game',theme:'local',state:'planned'}),{id:'map-project-gamma'}),
  ];
  const groups = [
    Object.assign(new Element(),{querySelectorAll:s=>s==='[data-map-project]'?[cards[0],cards[2]]:[]}),
    Object.assign(new Element(),{querySelectorAll:s=>s==='[data-map-project]'?[cards[1]]:[]}),
  ];
  const unrelated = Object.assign(new Details(),{id:'unrelated',hidden:true});
  // A look-alike must never clear this owner's filters unless the actual target
  // is the indexed project article.
  const foreign = Object.assign(new Element({search:'Other',theme:'local',state:'planned'}),{id:'map-project-foreign',hidden:true});
  const bySelector = new Map([
    ['[data-map-search]',search],['[data-map-category]',theme],['[data-map-state]',state],
    ['[data-map-status]',status],['[data-map-empty]',empty],['[data-filter-reset]',reset],['[data-js-filter-controls]',controls],
  ]);
  root.querySelector = s=>bySelector.get(s)||null;
  root.querySelectorAll = s=>s==='[data-map-project]'?cards:s==='[data-map-domain]'?groups:[];
  const document = {
    body:{dataset:{language}},documentElement:{classList:{add(){}}},
    querySelector:s=>s==='[data-project-map-filter]'?root:null,querySelectorAll:()=>[],
    getElementById:id=>[...cards,unrelated,foreign].find(item=>item.id===id)||null,
  };
  const handlers=new Map();
  const window={location:{hash,pathname:'/en/connections',origin:'https://synthetic.example.test'},addEventListener:(type,cb)=>handlers.set(type,cb)};
  vm.runInNewContext(fs.readFileSync(path.resolve(__dirname,'../../webroot/assets/js/app.js'),'utf8'),
    {document,window,HTMLElement:Element,Node:class {},HTMLDetailsElement:Details,URL,localStorage:{},navigator:{}});
  return {search,theme,state,reset,status,empty,cards,groups,unrelated,foreign,
    navigate(hash){window.location.hash=hash;handlers.get('hashchange')?.();},
    filters(){return [search.value,theme.value,state.value];},
    focusCount(){return [search,theme,state,reset,...cards,unrelated,foreign].reduce((n,e)=>n+e.focuses,0);}
  };
}

test('published project case CTA has the exact article target in thematic groups', () => {
  const project=fs.readFileSync(path.join(__dirname,'../../templates/Pages/project.php'),'utf8');
  const map=fs.readFileSync(path.join(__dirname,'../../templates/Pages/connections.php'),'utf8');
  assert.match(project,/\/connections#map-project-' \. \$project->slug/);
  assert.match(map,/id="map-project-<\?= Html::escape\(\$slug\) \?>"/);
  assert.match(map,/data-map-project data-theme=/);
});

for (const language of ['cs','en']) {
  test(`${language}: actual project destination reveals itself from restored incompatible filters`, () => {
    const ui=renderMap(language,{search:'kun',theme:'local',state:'documented'},'#map-project-beta');
    assert.deepEqual(ui.filters(),['','all','all']);
    assert.deepEqual(ui.cards.map(card=>card.hidden),[false,false,false]);
    assert.deepEqual(ui.groups.map(group=>group.hidden),[false,false]);
    assert.equal(ui.reset.hidden,true);
    assert.equal(ui.empty.hidden,true);
    assert.equal(ui.status.textContent.endsWith('3'),true);
    assert.equal(ui.cards[1].scrolls,1);
    assert.equal(ui.cards[1].lastScroll,'start');
    assert.equal(ui.focusCount(),0,'no scripted focus transfer');
  });

  test(`${language}: hash navigation reveals only the exact filtered article`, () => {
    const ui=renderMap(language);
    ui.search.value='Infrastructure';ui.search.fire('input');
    assert.deepEqual(ui.cards.map(c=>c.hidden),[true,false,true]);
    assert.deepEqual(ui.groups.map(g=>g.hidden),[true,false]);
    ui.navigate('#map-project-gamma');
    assert.deepEqual(ui.filters(),['','all','all']);
    assert.equal(ui.cards[2].hidden,false);assert.equal(ui.groups[0].hidden,false);
    assert.equal(ui.cards[2].scrolls,1);assert.equal(ui.focusCount(),0);
    // Already revealed, repeated hash event does not re-clear or scroll again.
    ui.navigate('#map-project-gamma');assert.equal(ui.cards[2].scrolls,1);
  });

  test(`${language}: exact visible and unrelated fragments never clear filter choices`, () => {
    const ui=renderMap(language,{search:'kun',theme:'local',state:'documented'},'#map-project-alpha');
    assert.deepEqual(ui.filters(),['kun','local','documented']);
    assert.deepEqual(ui.cards.map(card=>card.hidden),[false,true,true]);
    assert.equal(ui.cards[0].scrolls,0);
    for(const id of ['#unrelated','#map-project-foreign','#missing','#main','']) {
      ui.navigate(id);
      assert.deepEqual(ui.filters(),['kun','local','documented'],id);
      assert.deepEqual(ui.cards.map(card=>card.hidden),[false,true,true],id);
      assert.equal(ui.focusCount(),0);
    }
    assert.equal(ui.unrelated.scrolls,0);
    assert.equal(ui.foreign.scrolls,0);
  });

  test(`${language}: explicit reset and subsequent filtering retain their normal behavior`, () => {
    const ui=renderMap(language,{theme:'local'},'#map-project-alpha');
    assert.equal(ui.reset.hidden,false);
    ui.reset.fire('click');
    assert.deepEqual(ui.filters(),['','all','all']);
    assert.equal(ui.search.focuses,1);
    ui.state.value='planned';ui.state.fire('change');
    assert.deepEqual(ui.cards.map(card=>card.hidden),[true,false,false]);
    assert.equal(ui.cards[0].scrolls,0,'filter input is not a new deep-link navigation');
    assert.equal(ui.reset.hidden,false);
  });
}

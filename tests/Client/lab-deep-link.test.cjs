'use strict';
const assert=require('node:assert/strict');
const {test}=require('node:test');
const fs=require('node:fs');
const path=require('node:path');
const vm=require('node:vm');
const labs=fs.readFileSync(process.env.LABS_JS||path.resolve(__dirname,'../../webroot/assets/js/labs.js'),'utf8');
const app=fs.readFileSync(process.env.APP_JS||path.resolve(__dirname,'../../webroot/assets/js/app.js'),'utf8');
function fixture(hash='',language='en',{historyDenied=false,invalid=false}={}){
  let document;
  class Element {
    constructor(id='',dataset={}){
      this.id=id;this.dataset=dataset;this.hidden=false;this.disabled=false;this.textContent='';this.attrs=new Map();this.children=[];this.events=new Map();this.singles=new Map();this.lists=new Map();
      const sets=new Set();
      this.classList={add:n=>sets.add(n),remove:n=>sets.delete(n),contains:n=>sets.has(n),toggle:(n,on)=>{if(on)sets.add(n);else sets.delete(n);}};
      this.scrolls=0;
    }
    getAttribute(n){return this.attrs.get(n)??null;}
    setAttribute(n,v){this.attrs.set(n,String(v));}
    removeAttribute(n){this.attrs.delete(n);}
    append(...nodes){this.children.push(...nodes);}
    replaceChildren(...nodes){this.children=[...nodes];}
    addEventListener(n,f){this.events.set(n,f);}
    querySelector(s){return this.singles.get(s)??null;}
    querySelectorAll(s){return this.lists.get(s)??[];}
    contains(e){return this===e||this.children.some(c=>c.contains(e));}
    closest(){return null;}
    focus(){document.activeElement=this;}
    click(){this.focus();this.events.get('click')?.({preventDefault(){},stopPropagation(){}});}
    scrollIntoView(){this.scrolls++;}
  }
  const register=(parent,key,node)=>{parent.singles.set(key,node);if(!parent.children.includes(node))parent.children.push(node);return node;};
  const list=(parent,key,nodes)=>{parent.lists.set(key,nodes);for(const n of nodes)if(!parent.children.includes(n))parent.children.push(n);return nodes;};
  const tab=(attribute,id,active,control)=>{const n=new Element('',{[attribute]:id});n.classList.toggle('active',active);n.setAttribute('aria-pressed',String(active));n.setAttribute('aria-controls',control);return n;};
  function simpleLab(kind){
    const root=new Element(),controls=new Element(),fallback=new Element(),ids=kind==='ts'?['before','after']:['first','second'];
    const panelId=id=>kind==='ts'?'type-safety-panel-'+id:'panel-lifecycle-'+id;
    const tabs=ids.map((id,i)=>tab(kind==='ts'?'tsTab':'lifecycleTab',id,i===0,panelId(id)));
    const panels=ids.map((id,i)=>{const p=new Element(panelId(id),{[kind==='ts'?'tsPanel':'lifecyclePanel']:id});p.classList.toggle('active',i===0);p.hidden=kind!=='ts'&&i!==0;return p;});
    if(kind==='ts'){register(root,'[data-ts-controls]',controls);list(controls,'[data-ts-tab]',tabs);list(root,'[data-ts-panel]',panels);}
    else{register(root,'[data-lifecycle-interactive]',controls);register(root,'[data-lifecycle-fallback]',fallback);list(root,'[data-lifecycle-tab]',tabs);list(root,'[data-lifecycle-panel]',panels);}
    controls.hidden=true;
    if(invalid&&kind==='ts')tabs[1].setAttribute('aria-controls','foreign-panel');
    panels.forEach(p=>{p.inner=new Element();p.children.push(p.inner);});
    return {root,controls,fallback,tabs,panels,ids};
  }
  const lifecycle=simpleLab('lifecycle'),types=simpleLab('ts');
  const concurrency={root:new Element(),controls:new Element(),fallback:new Element(),ids:['first','second'],tabs:[],panels:[],steps:[]};
  const c=concurrency;c.controls.hidden=true;
  const stepData=new Element('concurrency-lab-data');
  const scenarios=c.ids.map(id=>({id,steps:[1,2].map(n=>({step_number:n,actor:{cs:'Klient',en:'Client'},action:{cs:'Krok '+n,en:'Step '+n},client_a_state:'A',db_state:'DB',client_b_state:'B',status:'status',sql:'SELECT '+n}))}));
  stepData.textContent=JSON.stringify(scenarios);
  register(c.root,'[data-concurrency-interactive]',c.controls);register(c.root,'[data-concurrency-fallback]',c.fallback);
  c.prev=register(c.root,'[data-concurrency-step-prev]',new Element());c.prev.disabled=true;
  c.next=register(c.root,'[data-concurrency-step-next]',new Element());
  c.reset=register(c.root,'[data-concurrency-reset]',new Element());
  c.announcement=register(c.root,'[data-concurrency-announcement]',new Element());
  for(const [i,id] of c.ids.entries()){
    const panel=new Element('panel-concurrency-'+id,{concurrencyPanel:id});panel.hidden=i!==0;panel.classList.toggle('active',i===0);
    c.tabs.push(tab('concurrencyTab',id,i===0,panel.id));c.panels.push(panel);
    register(c.root,'[data-concurrency-panel="'+id+'"]',panel);
    for(const s of ['[data-current-step-num]','[data-actor-a-state]','[data-db-state]','[data-actor-b-state]','[data-sql-status]','[data-sql-code]'])register(panel,s,new Element());
    const action=register(panel,'[data-action-text]',new Element());register(action,'strong',new Element());register(action,'span',new Element());
    const markers=[0,1].map(n=>{const el=new Element(),btn=register(el,'[data-step-jump]',new Element('',{stepJump:String(n)}));return {el,btn};});
    list(panel,'.marker-item',markers.map(x=>x.el));list(panel,'[data-step-jump]',markers.map(x=>x.btn));c.steps.push(markers.map(x=>x.btn));
    panel.inner=new Element();panel.children.push(panel.inner);
  }
  list(c.root,'[data-concurrency-tab]',c.tabs);list(c.root,'[data-concurrency-panel]',c.panels);
  const contextLab={root:new Element(),ids:['symbol-def','multi-ref','ambiguous']};
  contextLab.controls=register(contextLab.root,'[data-context-interactive]',new Element());contextLab.controls.hidden=true;
  contextLab.fallback=register(contextLab.root,'[data-context-fallback]',new Element());
  contextLab.tabs=contextLab.ids.map((id,i)=>{const n=tab('contextScenario',id,i===0,'');n.id='context-lab-'+id;return n;});
  list(contextLab.root,'[data-context-scenario]',contextLab.tabs);
  contextLab.query=register(contextLab.root,'[data-context-query]',new Element());
  contextLab.result=register(contextLab.root,'[data-context-result]',new Element());
  contextLab.results=register(contextLab.root,'[data-context-results]',new Element());
  contextLab.result.textContent=language==='en'?'1 exact definition':'1 přesná definice';
  const cad={root:new Element(),ids:['raw-scan','segmented','analytical-cad']};
  cad.controls=register(cad.root,'[data-cad-interactive]',new Element());cad.controls.hidden=true;
  cad.fallback=register(cad.root,'[data-cad-fallback]',new Element());
  cad.tabs=cad.ids.map((id,i)=>{const n=tab('cadStage',id,i===0,'mesh2cad-stage-visual');n.id='mesh2cad-stage-'+id;return n;});
  list(cad.root,'[data-cad-stage]',cad.tabs);
  cad.layers=cad.ids.map((id,i)=>{const n=new Element();n.setAttribute('data-layer',id);n.classList.toggle('hidden',i!==0);return n;});
  list(cad.root,'[data-layer]',cad.layers);
  for(const name of ['format','entities','accuracy','editability','desc'])cad[name]=register(cad.root,'[data-cad-'+name+']',new Element());
  cad.format.textContent='STL / OBJ (Mesh)';
  const languageLink=new Element('language-link');languageLink.setAttribute('href',language==='en'?'/cs/projects/harfusha-lab':'/en/projects/harfusha-lab');
  const rootSingles=new Map([['[data-lifecycle-lab]',lifecycle.root],['[data-type-safety-lab]',types.root],['[data-concurrency-lab]',c.root],['#concurrency-lab-data',stepData],['.lang-toggle',languageLink],['[data-context-lab]',contextLab.root],['[data-mesh2cad-lab]',cad.root]]);
  const body=new Element('body',{language}),outside=new Element('outside');
  const allPanels=[...lifecycle.panels,...types.panels,...c.panels,...contextLab.tabs,...cad.tabs];
  document={body,documentElement:new Element(),activeElement:outside,querySelector:s=>rootSingles.get(s)??null,
    querySelectorAll:s=>s==='.lang-toggle'?[languageLink]:[],getElementById:id=>allPanels.find(p=>p.id===id)||null,createElement:()=>new Element()};
  const events=new Map(),history=[],dispatched=[];
  const loc={hash,pathname:'/en/projects/harfusha-lab',search:'?from=fixture',origin:'https://example.test',href:'https://example.test/en/projects/harfusha-lab?from=fixture'+hash};
  const state={fixture:'preserve'};
  class Event {constructor(type){this.type=type;}}
  const window={location:loc,history:{state,replaceState(nextState,_title,url){
    if(historyDenied)throw Error('history unavailable');history.push({nextState,url});loc.hash=url.includes('#')?url.slice(url.indexOf('#')):'';
  }},addEventListener(type,fn){const list=events.get(type)||[];list.push(fn);events.set(type,list);},
    dispatchEvent(e){dispatched.push(e.type);for(const fn of events.get(e.type)||[])fn(e);}};
  const context={window,document,HTMLElement:Element,Node:Element,HTMLDetailsElement:class extends Element{},Event,URL};
  vm.createContext(context);vm.runInContext(app,context,{filename:'app.js'});vm.runInContext(labs,context,{filename:'labs.js'});
  return {lifecycle,types,concurrency:c,contextLab,cad,languageLink,history,dispatched,window,document,outside,state,allPanels,
    hash(next){window.location.hash=next;window.dispatchEvent(new Event('hashchange'));}};
}
function active(lab,index){
  assert.equal(lab.panels[index].hidden,false);assert.equal(lab.tabs[index].getAttribute('aria-pressed'),'true');
  lab.panels.forEach((p,i)=>{if(i!==index){assert.equal(p.hidden,true);assert.equal(lab.tabs[i].getAttribute('aria-pressed'),'false');}});
}
for(const [key,fragment] of [['lifecycle','#panel-lifecycle-second'],['types','#type-safety-panel-after'],['concurrency','#panel-concurrency-second']]){
  test('direct existing '+key+' fragment selects correct non-first panel',()=>{
    const f=fixture(fragment);active(f[key],1);
    assert.equal(f.languageLink.getAttribute('href'),'/cs/projects/harfusha-lab'+fragment);
    assert.equal(f.history.length,0);
    assert.ok(f.allPanels.every(p=>p.scrolls===0));
  });
  test('selected '+key+' tab preserves query/state and updates existing language fragment',()=>{
    const f=fixture('#unrelated','cs');const lab=f[key];lab.tabs[1].click();active(lab,1);
    assert.equal(f.document.activeElement,lab.tabs[1]);
    assert.deepEqual(f.history,[{nextState:f.state,url:'/en/projects/harfusha-lab?from=fixture'+fragment}]);
    assert.equal(f.languageLink.getAttribute('href'),'/en/projects/harfusha-lab'+fragment);
    assert.equal(f.dispatched.filter(x=>x==='portfolio:locationchange').length,1);
    lab.tabs[1].click();assert.equal(f.history.length,1);
    assert.ok(f.allPanels.every(p=>p.scrolls===0));
  });
}
test('hash changes select only exact own panel, not unrelated anchors, preserve focus safety',()=>{
  const f=fixture('#panel-lifecycle-second');
  f.lifecycle.panels[1].inner.focus();
  f.hash('#panel-lifecycle-first');active(f.lifecycle,0);
  assert.equal(f.document.activeElement,f.lifecycle.tabs[0]);
  f.outside.focus();f.hash('#type-safety-panel-after');active(f.types,1);active(f.lifecycle,0);
  assert.equal(f.document.activeElement,f.outside);f.hash('#unrelated');active(f.types,1);active(f.lifecycle,0);
  assert.equal(f.history.length,0);
  assert.ok(f.allPanels.every(p=>p.scrolls===0));
});
test('concurrency step controls work normally without rewriting the scenario fragment',()=>{
  const f=fixture('#panel-concurrency-second');const c=f.concurrency;active(c,1);
  assert.equal(c.panels[1].querySelector('[data-current-step-num]').textContent,'1');
  c.next.click();assert.equal(c.panels[1].querySelector('[data-current-step-num]').textContent,'2');
  assert.equal(c.next.disabled,true);assert.equal(f.document.activeElement,c.prev);
  assert.equal(f.window.location.hash,'#panel-concurrency-second');assert.equal(f.history.length,0);
  assert.equal(c.steps[1][1].getAttribute('aria-current'),'step');
  f.hash('#panel-concurrency-first');active(c,0);
  assert.equal(c.panels[0].querySelector('[data-current-step-num]').textContent,'1');
});
test('history failure leaves interactive tab and native keyboard focus usable',()=>{
  const f=fixture('#unrelated','en',{historyDenied:true});f.types.tabs[1].click();active(f.types,1);
  assert.equal(f.document.activeElement,f.types.tabs[1]);assert.equal(f.window.location.hash,'#unrelated');
  assert.equal(f.dispatched.filter(x=>x==='portfolio:locationchange').length,0);
});
test('invalid type-safety association preserves server fallback instead of inventing hash target',()=>{
  const f=fixture('#type-safety-panel-after','en',{invalid:true});
  assert.equal(f.types.controls.hidden,true);assert.equal(f.types.panels[0].hidden,false);assert.equal(f.types.panels[1].hidden,false);
  assert.equal(f.history.length,0);
});

const chosen=(lab,index)=>lab.tabs.forEach((tab,i)=>assert.equal(tab.getAttribute('aria-pressed'),String(i===index)));
test('context retrieval direct fragment restores exact scenario and existing locale link',()=>{
  const f=fixture('#context-lab-multi-ref','en');
  chosen(f.contextLab,1);assert.equal(f.contextLab.result.textContent,'3 related locations');
  assert.match(f.languageLink.getAttribute('href'),/#context-lab-multi-ref$/);
  assert.equal(f.history.length,0);
});
test('CAD direct fragment restores exact stage and honest concept metadata',()=>{
  const f=fixture('#mesh2cad-stage-analytical-cad','en');
  chosen(f.cad,2);assert.equal(f.cad.format.textContent,'STEP / IGES B-Rep (CAD Solid)');
  assert.equal(f.cad.accuracy.textContent,'Not measured');
  f.cad.layers.forEach((layer,i)=>assert.equal(layer.classList.contains('hidden'),i!==2));
  assert.match(f.languageLink.getAttribute('href'),/#mesh2cad-stage-analytical-cad$/);
  assert.equal(f.history.length,0);
});
for (const [lab,fragment] of [['contextLab','#context-lab-ambiguous'],['cad','#mesh2cad-stage-analytical-cad']]) {
  test(lab+' click remembers exact stable link without adding duplicate history',()=>{
    const f=fixture('#unrelated','cs');const item=f[lab];
    item.tabs[2].click();chosen(item,2);
    assert.deepEqual(f.history,[{nextState:f.state,url:'/en/projects/harfusha-lab?from=fixture'+fragment}]);
    assert.match(f.languageLink.getAttribute('href'),new RegExp(fragment+'$'));
    assert.equal(f.document.activeElement,item.tabs[2]);
    item.tabs[2].click();assert.equal(f.history.length,1);
    assert.equal(f.dispatched.filter(x=>x==='portfolio:locationchange').length,1);
  });
}
test('cross-lab hash changes preserve other state, unknown fragment is harmless, replaced context focus is safe',()=>{
    const f=fixture('#context-lab-multi-ref');chosen(f.contextLab,1);
    f.contextLab.results.children[0].focus();
    f.hash('#context-lab-ambiguous');chosen(f.contextLab,2);
    assert.equal(f.document.activeElement,f.contextLab.tabs[2]);
    f.outside.focus();f.hash('#mesh2cad-stage-segmented');chosen(f.cad,1);
    chosen(f.contextLab,2);assert.equal(f.document.activeElement,f.outside);
    f.hash('#unrelated');chosen(f.cad,1);chosen(f.contextLab,2);
    assert.equal(f.history.length,0);
});
test('history denial preserves ordinary context and CAD interaction',()=>{
    const f=fixture('#unrelated','en',{historyDenied:true});
    f.contextLab.tabs[1].click();chosen(f.contextLab,1);assert.equal(f.contextLab.result.textContent,'3 related locations');
    f.cad.tabs[2].click();chosen(f.cad,2);
    assert.equal(f.window.location.hash,'#unrelated');assert.equal(f.history.length,0);
});
test('exact public view markup has every unique stable link target',()=>{
    for(const [file,prefix,ids] of [['lab_context.php','context-lab-',['symbol-def','multi-ref','ambiguous']],['lab_mesh2cad.php','mesh2cad-stage-',['raw-scan','segmented','analytical-cad']]]){
      const markup=fs.readFileSync(path.resolve(__dirname,'../../templates/element',file),'utf8');
      for(const id of ids)assert.equal(markup.split('id="'+prefix+id+'"').length,2,prefix+id);
    }
});

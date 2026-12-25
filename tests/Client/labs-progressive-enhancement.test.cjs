"use strict";
const assert=require("node:assert/strict"), test=require("node:test"), fs=require("node:fs"), path=require("node:path"), vm=require("node:vm");
const read=name=>fs.readFileSync(path.resolve(__dirname,"../../"+name),"utf8");
const source=read("webroot/assets/js/labs.js");
const templates={lifecycle:read("templates/element/lab_lifecycle.php"),concurrency:read("templates/element/lab_concurrency.php")};
class Element {
  constructor(dataset={}) {
    this.dataset=dataset;this.hidden=false;this.disabled=false;this.textContent="";
    this.attrs=new Map();this.classes=new Set();this.one=new Map();this.many=new Map();this.listeners=new Map();
    this.classList={contains:k=>this.classes.has(k),toggle:(k,on)=>on?this.classes.add(k):this.classes.delete(k)};
  }
  querySelector(k){return this.one.get(k)||null}
  querySelectorAll(k){return this.many.get(k)||[]}
  addEventListener(k,fn){this.listeners.set(k,fn)}
  setAttribute(k,v){this.attrs.set(k,v)}
  removeAttribute(k){this.attrs.delete(k)}
  focus(){if(!this.disabled)this.ownerDocument.activeElement=this}
  click(){if(!this.disabled)this.listeners.get("click")?.()}
}
const step=(step_number)=>({step_number,actor:{cs:"Klient",en:"Client"},action:{cs:"Čte",en:"Reads"},
  client_a_state:"A",client_b_state:"B",db_state:"DB",sql:"SELECT 1",status:"ok"});
const scenarios=[{id:"first",steps:[step(1),step(2)]},{id:"second",steps:[step(1)]}];
function markup(kind){
  const html=templates[kind];
  const interactive=html.match(new RegExp("<div\\b[^>]*\\bdata-"+kind+"-interactive\\b[^>]*>"));
  const fallback=html.match(new RegExp("<div\\b[^>]*\\bdata-"+kind+"-fallback\\b[^>]*>"));
  return {html,interactive:interactive?.[0],fallback:fallback?.[0]};
}
function fixture(kind,language,problem=null){
  const m=markup(kind),root=new Element(),interactive=new Element(),fallback=new Element();
  interactive.hidden=Boolean(m.interactive?.includes(" hidden"));
  fallback.hidden=Boolean(m.fallback?.includes(" hidden"))||!m.fallback;
  if(m.interactive)root.one.set("[data-"+kind+"-interactive]",interactive);
  if(m.fallback)root.one.set("[data-"+kind+"-fallback]",fallback);
  const tabs=scenarios.map(s=>new Element({[kind+"Tab"]:s.id}));
  tabs[0].classes.add("active");
  const panels=scenarios.map((s,i)=>{
    const panel=new Element({[kind+"Panel"]:s.id});panel.hidden=!!i;
    const action=new Element();action.one.set("strong",new Element());action.one.set("span",new Element());
    panel.one.set("[data-action-text]",action);
    for(const field of ["current-step-num","actor-a-state","db-state","actor-b-state","sql-status","sql-code"])
      panel.one.set("[data-"+field+"]",new Element());
    const buttons=s.steps.map((_,n)=>new Element({stepJump:String(n)}));
    const markers=buttons.map(b=>{const row=new Element();row.one.set("[data-step-jump]",b);return row;});
    panel.many.set(".marker-item",markers);panel.many.set("[data-step-jump]",buttons);
    root.one.set(`[data-${kind}-panel="${s.id}"]`,panel);
    return panel;
  });
  root.many.set("[data-"+kind+"-tab]",tabs);
  root.many.set("[data-"+kind+"-panel]",problem==="missing-panel"?panels.slice(0,1):panels);
  const status=new Element(),prev=new Element(),next=new Element(),reset=new Element(),data=new Element();
  root.one.set("[data-concurrency-announcement]",status);root.one.set("[data-concurrency-step-prev]",prev);
  if(problem!=="missing-control")root.one.set("[data-concurrency-step-next]",next);
  root.one.set("[data-concurrency-reset]",reset);
  data.textContent=problem==="bad-json"?"{broken":JSON.stringify(problem==="bad-step"?[{id:"first",steps:[{step_number:1}]}]:scenarios);
  const doc={body:{dataset:{language}},activeElement:null,
    querySelector:k=>k==="[data-"+kind+"-lab]"?root:k==="#concurrency-lab-data"&&kind==="concurrency"?data:null};
  [prev,next,reset,...tabs,...panels.flatMap(p=>p.querySelectorAll("[data-step-jump]"))].forEach(el=>el.ownerDocument=doc);
  return {m,root,interactive,fallback,tabs,panels,doc,status,prev,next,reset,run:()=>vm.runInNewContext(source,{document:doc,HTMLElement:Element})};
}
for(const language of ["cs","en"]){
  for(const kind of ["lifecycle","concurrency"]){
    test(kind+" has a readable static SSR fallback and no dead controls before init ("+language+")",()=>{
      const f=fixture(kind,language);
      assert.ok(f.m.interactive&&f.interactive.hidden,"interactive subtree is hidden by SSR");
      assert.ok(f.m.fallback&&!f.fallback.hidden,"fallback is visible SSR even if script fails");
      assert.equal(f.m.html.includes("<noscript>"),false,"fallback does not depend on JS-disabled browser state");
      assert.ok(f.m.html.includes(kind==="lifecycle"?"Text-only request scenarios overview":"Text-only concurrency scenarios overview"));
      if(kind==="concurrency")assert.match(f.m.html,/<div class="concurrency-table-wrap" role="region" tabindex="0"/);
    });
    test(kind+" activates only a complete bound interactive lab and preserves focus/selection ("+language+")",()=>{
      const f=fixture(kind,language);f.run();
      assert.equal(f.interactive.hidden,false);assert.equal(f.fallback.hidden,true);
      assert.equal(f.status.textContent,"");
      f.tabs[1].focus();f.tabs[1].click();
      assert.equal(f.doc.activeElement,f.tabs[1]);
      assert.equal(f.tabs[1].attrs.get("aria-pressed"),"true");
      assert.equal(f.panels[0].hidden,true);assert.equal(f.panels[1].hidden,false);
      if(kind==="concurrency")assert.match(f.status.textContent,language==="cs"?/Krok 1 z 1/:/Step 1 of 1/);
    });
    test(kind+" incomplete panel map leaves fallback visible ("+language+")",()=>{
      const f=fixture(kind,language,"missing-panel");f.run();
      assert.equal(f.interactive.hidden,true);assert.equal(f.fallback.hidden,false);
      assert.equal(f.tabs[0].listeners.has("click"),false);
    });
  }
  test("concurrency invalid data or missing required control preserves fallback ("+language+")",()=>{
    for(const issue of ["bad-json","bad-step","missing-control"]){
      const f=fixture("concurrency",language,issue);f.run();
      assert.equal(f.interactive.hidden,true,issue);assert.equal(f.fallback.hidden,false,issue);
      assert.equal(f.tabs[0].listeners.has("click"),false,issue);
    }
  });
}

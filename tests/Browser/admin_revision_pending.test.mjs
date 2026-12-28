import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {runInNewContext} from 'node:vm';
const source = readFileSync(new URL('../../webroot/assets/js/admin.js', import.meta.url), 'utf8');

class Element {
  constructor() { this.attrs=new Map(); this.textContent=''; this.parent=null; this.focused=false; }
  setAttribute(name,value) { this.attrs.set(name,String(value)); }
  getAttribute(name) { return this.attrs.get(name)??null; }
  hasAttribute(name) { return this.attrs.has(name); }
  removeAttribute(name) { this.attrs.delete(name); }
  focus() { this.focused=true; }
  remove() { if(this.parent) { this.parent.nodes=this.parent.nodes.filter(node=>node!==this);this.parent=null; } }
}
class Button extends Element { constructor(disabled=false) { super();this.disabled=disabled; } }
class Form extends Element {
  constructor(action,values,dirty=true) {
    super();this.action='https://portfolio.example'+action;this.values=new Map(Object.entries(values));this.nodes=[];this.handlers={};
    this.button=new Button();this.preDisabled=new Button(true);
    this.setAttribute(dirty?'data-dirty-guard':'data-editor-action','');
  }
  querySelectorAll(selector) { assert.equal(selector,'button[type="submit"], input[type="submit"]');return [this.button,this.preDisabled]; }
  querySelector(selector) { const attr=selector.slice(1,-1);return this.nodes.find(node=>node.hasAttribute(attr))??null; }
  prepend(node) { node.parent=this;this.nodes.unshift(node); }
  addEventListener(name,fn) { this.handlers[name]=fn; }
  edit(name,value) { this.values.set(name,value);this.handlers.input?.(); }
}
class FormData {
  constructor(form) { this.values=new Map(form.values); }
  entries() { return this.values.entries(); }
  [Symbol.iterator]() { return this.entries(); }
  get(name) { return this.values.get(name)??null; }
}
const event=()=>({prevented:false,preventDefault(){this.prevented=true;}});
function fixture(forms) {
  const calls=[],pending=[],reloads=[],listeners=new Map();
  const document={querySelectorAll:selector=>{assert.equal(selector,'form[data-dirty-guard], form[data-editor-action]');return forms;},
    createElement:()=>new Element()};
  const window={location:{origin:'https://portfolio.example',search:'?project=synthetic',assign:url=>reloads.push(url)},
    addEventListener:(name,fn)=>listeners.set(name,fn), removeEventListener:(name,fn)=>{if(listeners.get(name)===fn)listeners.delete(name);}};
  const fetch=(url,options)=>{calls.push({url,operation:options.body.get('operation'),body:options.body.toString()});
    return new Promise(resolve=>pending.push(resolve));};
  runInNewContext(source,{document,window,fetch,URL,URLSearchParams,FormData,HTMLElement:Element,
    HTMLFormElement:Form,HTMLButtonElement:Button,HTMLInputElement:Button,console});
  const submit=form=>{const e=event();const promise=form.handlers.submit(e);assert.equal(e.prevented,true);return promise;};
  const resolve=(index,form,status=204,receipt='save-v1')=>pending[index]({
    type:'basic',redirected:false,url:form.action,status,headers:{get:name=>name==='X-Harfusha-Editorial-Receipt'?receipt:null}});
  const settle=async(index,form,promise,status=204,receipt='save-v1')=>{resolve(index,form,status,receipt);await promise;};
  return {calls,pending,submit,settle,resolve,reloads,listeners};
}
const revA='a'.repeat(64), revB='b'.repeat(64), revJ='c'.repeat(64);
function project(operation='save',revision=revA,slug='synthetic',dirty=operation==='save'){
  const values={_csrfToken:'synthetic-csrf',slug,revision_token:revision};
  if(operation==='reset')Object.assign(values,{operation,confirm_reset:'yes'});
  else Object.assign(values,{status:'active',summary_cs:'Synthetic draft',summary_en:'Synthetic draft',
    problem_cs:'',problem_en:'',solution_cs:'',solution_en:''});
  return new Form('/admin/project',values,dirty);
}
function journal(operation='save',revision=revJ,id='17',dirty=operation==='save'){
  const values={_csrfToken:'synthetic-csrf',id,revision_token:revision,operation};
  if(operation==='save')Object.assign(values,{category:'Development',title_cs:'Synthetic draft',title_en:'Synthetic draft',
    body_cs:'Synthetic',body_en:'Synthetic',project_slug:'',entry_type:'note',source_url:''});
  return new Form('/admin/journal/update',values,dirty);
}
function assertPending(a,b) {
  assert.equal(a.button.disabled,true);
  assert.equal(b.button.disabled,true);
  assert.equal(b.preDisabled.disabled,true);
  assert.match(b.querySelector('[data-editor-pending-scope]')?.textContent??'',/in progress/);
}
function assertPendingCleared(...forms) {
  forms.forEach(form=>assert.equal(form.querySelector('[data-editor-pending-scope]'),null));
}

test('same project revision has one pending owner, not a global mutation lock',async()=>{
  const save=project(),reset=project('reset'),other=journal(),nextRevision=project('save',revB);
  const f=fixture([save,reset,other,nextRevision]);save.edit('summary_cs','owner draft');
  const writing=f.submit(save);
  assertPending(save,reset);assert.equal(other.button.disabled,false);assert.equal(nextRevision.button.disabled,false);
  await f.submit(reset);
  assert.equal(f.calls.length,1,'same revision request must not be sent');
  other.edit('title_cs','independent draft');
  const independent=f.submit(other);
  assert.equal(f.calls.length,2);
  assert.equal(f.calls[1].url,other.action);
  await f.settle(0,save,writing,422);
  assertPendingCleared(save,reset);
  assert.equal(save.button.disabled,false);assert.equal(reset.button.disabled,false);assert.equal(reset.preDisabled.disabled,true);
  assert.equal(other.button.disabled,true,'unrelated owner remains pending');
  await f.settle(1,other,independent,422);
  assert.equal(other.button.disabled,false);
  assert.equal(f.reloads.length,0);
  assert.equal(save.values.get('summary_cs'),'owner draft');
});

test('programmatic competing submit cannot dispatch a second write for this revision',async()=>{
  const save=project(),reset=project('reset');const f=fixture([save,reset]);
  const first=f.submit(save),second=f.submit(reset);
  const dispatched=f.calls.length;
  f.resolve(0,save,422);
  if(f.pending[1])f.resolve(1,reset,422);
  await Promise.all([first,second]);
  assert.equal(dispatched,1,'only the first exact reviewed operation may reach transport');
  assert.equal(f.calls[0].operation,null,'project save, not reset, reached transport');
  assert.equal(reset.button.disabled,false);
  assertPendingCleared(save,reset);
});

test('different reviewed revision remains a separate explicit operation',async()=>{
  const save=project(),reset=project('reset'),other=project('save',revB);
  const f=fixture([save,reset,other]);const first=f.submit(save),unrelated=f.submit(other);
  assert.equal(f.calls.length,2);
  assert.equal(other.button.disabled,true);
  await f.settle(0,save,first,422);
  assert.equal(reset.button.disabled,false);
  assert.equal(other.button.disabled,true);
  await f.settle(1,other,unrelated,422);
  assert.equal(other.button.disabled,false);
});

test('same journal revision waits, then a confirmed action retires both but preserves sibling draft',async()=>{
  const save=journal(),publish=journal('publish'),other=journal('save',revJ,'18');
  const f=fixture([save,publish,other]);const writing=f.submit(publish);
  assertPending(publish,save);
  save.edit('title_en','newer unsaved draft');assert.equal(save.values.get('title_en'),'newer unsaved draft');
  await f.submit(save);assert.equal(f.calls.length,1);
  await f.settle(0,publish,writing);
  assertPendingCleared(save,publish);
  assert.equal(save.button.disabled,true);assert.equal(publish.button.disabled,true);
  assert.equal(other.button.disabled,false);
  assert.equal(save.values.get('title_en'),'newer unsaved draft');
  assert.match(save.querySelector('[data-editor-saved]').textContent,/saved through another form/);
  assert.equal(f.reloads.length,0);
  assert.equal(f.listeners.has('beforeunload'),true);
  await f.submit(save);assert.equal(f.calls.length,1);
});

test('uncertain outcome releases only pending notice, not exact sibling retirement',async()=>{
  const save=project(),reset=project('reset'),other=project('save',revA,'different');
  const f=fixture([save,reset,other]);const writing=f.submit(save);
  assertPending(save,reset);await f.submit(reset);assert.equal(f.calls.length,1);
  await f.settle(0,save,writing,500,null);
  assertPendingCleared(save,reset);
  assert.equal(save.button.disabled,true);assert.equal(reset.button.disabled,true);
  assert.match(save.querySelector('[data-editor-error]').textContent,/may have been applied/);
  assert.match(reset.querySelector('[data-editor-saved]').textContent,/could not be confirmed/);
  assert.equal(other.button.disabled,false);
  await f.submit(reset);assert.equal(f.calls.length,1);
  const independent=f.submit(other);assert.equal(f.calls.length,2);
  await f.settle(1,other,independent,422);assert.equal(other.button.disabled,false);
  assert.equal(f.reloads.length,0);
});

test('definite rejection releases exact revision so a new explicit sibling action can proceed',async()=>{
  const save=project(),reset=project('reset');
  const f=fixture([save,reset]);const writing=f.submit(save);
  assertPending(save,reset);
  await f.settle(0,save,writing,409);
  assertPendingCleared(save,reset);
  assert.equal(save.button.disabled,false);assert.equal(reset.button.disabled,false);assert.equal(reset.preDisabled.disabled,true);
  assert.match(save.querySelector('[data-editor-error]').textContent,/changed since/);
  const retry=f.submit(reset);
  assertPending(reset,save);assert.equal(f.calls.length,2);assert.equal(f.calls[1].operation,'reset');
  await f.settle(1,reset,retry,422);
  assertPendingCleared(save,reset);assert.equal(reset.button.disabled,false);
});

test('ordinary lone confirmed receipt still reloads, no foreign pending notices',async()=>{
  const save=project(),other=journal();const f=fixture([save,other]);
  const writing=f.submit(save);
  assert.equal(save.button.disabled,true);assert.equal(other.button.disabled,false);assertPendingCleared(save,other);
  await f.settle(0,save,writing);
  assert.equal(f.reloads.length,1);assert.equal(save.button.disabled,true);assert.equal(other.button.disabled,false);
  assertPendingCleared(save,other);
  assert.equal(f.listeners.has('beforeunload'),false);
});
test('action without reviewed revision retains its own existing single-flight',async()=>{
  const a=new Form('/admin/journal',{title:'Synthetic A'}),b=new Form('/admin/journal',{title:'Synthetic B'});
  const f=fixture([a,b]);const first=f.submit(a);
  assert.equal(a.button.disabled,true);assert.equal(b.button.disabled,false);assertPendingCleared(a,b);
  await f.submit(a);assert.equal(f.calls.length,1);
  const second=f.submit(b);assert.equal(f.calls.length,2);
  await f.settle(0,a,first,422);assert.equal(a.button.disabled,false);assert.equal(b.button.disabled,true);
  await f.settle(1,b,second,422);assert.equal(b.button.disabled,false);
});

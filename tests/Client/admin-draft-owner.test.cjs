'use strict';
const assert=require('node:assert/strict');
const fs=require('node:fs');
const vm=require('node:vm');
const test=require('node:test');
const source=fs.readFileSync('webroot/assets/js/admin.js','utf8');
const deferred=()=>{let resolve,reject;const promise=new Promise((yes,no)=>{resolve=yes;reject=no;});return {promise,resolve,reject};};
function fixture({native=false,denyNav=false,extraCount=0}={}){
    let document, formDataReads=0;
    class HTMLElement{
        constructor(){this.attrs=new Map();this.children=[];this.handlers=new Map();this.textContent='';this.disabled=false;}
        setAttribute(k,v){this.attrs.set(k,String(v));}
        getAttribute(k){return this.attrs.get(k)??null;}
        hasAttribute(k){return this.attrs.has(k);}
        removeAttribute(k){this.attrs.delete(k);}
        addEventListener(k,f){this.handlers.set(k,f);}
        focus(){document.activeElement=this;}
        remove(){if(this.parent)this.parent.children=this.parent.children.filter(c=>c!==this);}
    }
    class HTMLButtonElement extends HTMLElement{}
    class HTMLInputElement extends HTMLElement{}
    class HTMLFormElement extends HTMLElement{
        constructor(path,values,dirty=true){super();this.action='https://portfolio.example'+path;this.values={...values};this.button=new HTMLButtonElement();
            this.setAttribute(dirty?'data-dirty-guard':'data-editor-action','');this.field=new HTMLInputElement();}
        querySelector(s){return this.children.find(c=>c.hasAttribute(s.slice(1,-1)))||null;}
        querySelectorAll(){return [this.button];}
        prepend(node){node.parent=this;this.children.unshift(node);}
        edit(name,value){this.values[name]=value;this.field.focus();this.handlers.get('input')?.();}
        submit(){const event={defaultPrevented:false,preventDefault(){this.defaultPrevented=true;}};return {event,promise:this.handlers.get('submit')(event)};}
    }
    class FormData{
        constructor(form){formDataReads++;this.values=Object.entries(form.values);}
        entries(){return this.values[Symbol.iterator]();}
        [Symbol.iterator](){return this.entries();}
        get(name){return this.values.find(([k])=>k===name)?.[1]??null;}
    }
    const project=new HTMLFormElement('/admin/project',{slug:'alpha',revision_token:'rev-p',summary_cs:'original'});
    const reset=new HTMLFormElement('/admin/project',{slug:'alpha',revision_token:'rev-p',operation:'reset',confirm_reset:'yes'},false);
    const journal=new HTMLFormElement('/admin/journal/update',{id:'17',revision_token:'rev-j',body_en:'original'});
    const publish=new HTMLFormElement('/admin/journal/update',{id:'17',revision_token:'rev-j',operation:'publish'},false);
    const sameTokenForeign=new HTMLFormElement('/admin/journal/update',{id:'18',revision_token:'rev-j',body_en:'foreign'});
    const create=new HTMLFormElement('/admin/journal',{title_en:'',body_en:''});
    const extras=Array.from({length:extraCount},(_,i)=>new HTMLFormElement('/admin/journal/update',{id:String(100+i),revision_token:'fixture-'+i,body_en:'original'}));
    const late=extraCount?new HTMLFormElement('/admin/journal/update',{id:'999',revision_token:'late',body_en:'original'}):null;
    const forms=[project,reset,journal,publish,sameTokenForeign,create,...extras,...(late?[late]:[])];
    const outside=new HTMLElement();
    document={activeElement:outside,querySelectorAll:()=>forms,createElement:()=>new HTMLElement()};
    const events=new Map(),destinations=[],navigationWarnings=[],requests=[],gates=[];
    const window={location:{origin:'https://portfolio.example',search:'?project=alpha&journal_page=2&journal_search=filter&extra=ignore',
        assign(target){navigationWarnings.push(events.has('beforeunload'));if(denyNav)throw Error('navigation denied');destinations.push(target);}},
        addEventListener(k,f){events.set(k,f);},removeEventListener(k,f){if(events.get(k)===f)events.delete(k);}};
    const fetch=async(url,options)=>{requests.push({url,body:Object.fromEntries(options.body),headers:options.headers,redirect:options.redirect});const gate=deferred();gates.push(gate);return gate.promise;};
    vm.runInNewContext(source,{document,window,HTMLElement,HTMLFormElement,HTMLButtonElement,HTMLInputElement,FormData,URL,URLSearchParams,...(!native&&{fetch})});
    const notice=form=>form.children.map(x=>x.textContent).join(' ');
    const reply=(index, status, overrides={})=>gates[index].resolve({
        type:'basic',status,redirected:false,url:requests[index].url,headers:{get:()=>null},...overrides,
    });
    const ok=index=>reply(index,204,{headers:{get:key=>key==='X-Harfusha-Editorial-Receipt'?'save-v1':null}});
    return {project,reset,journal,publish,sameTokenForeign,create,forms,outside,document,window,events,destinations,navigationWarnings,requests,gates,notice,ok,reply,extras,late,reads:()=>formDataReads,resetReads:()=>{formDataReads=0;}};
}
test('ordinary clean acknowledged save keeps exact existing redirect and does not permit replay',async()=>{
    const f=fixture();f.project.edit('summary_cs','submitted');assert.ok(f.events.has('beforeunload'));
    const write=f.project.submit();assert.equal(f.requests.length,1);
    assert.equal(f.requests[0].headers['X-Harfusha-Editorial-Response'],'receipt-v1');
    assert.equal(f.requests[0].redirect,'manual');
    f.ok(0);await write.promise;
    assert.deepEqual(f.destinations,['https://portfolio.example/admin?project=alpha&journal_page=2&journal_search=filter&saved=1']);
    assert.equal(f.events.has('beforeunload'),false);
    assert.ok(f.project.button.disabled);assert.ok(f.reset.button.disabled);
    await f.project.submit().promise;await f.reset.submit().promise;assert.equal(f.requests.length,1);
});
test('clean existing journal save and visibility changes return to the management section',async()=>{
    for(const operation of ['save','publish','unpublish']){
        const f=fixture();
        const form=operation==='save'?f.journal:f.publish;
        if(operation==='save')form.edit('body_en','submitted');
        else form.values.operation=operation;
        const write=form.submit();assert.equal(f.requests.length,1);
        assert.equal(f.requests[0].url,'https://portfolio.example/admin/journal/update');
        f.ok(0);await write.promise;
        assert.deepEqual(f.destinations,['https://portfolio.example/admin?project=alpha&journal_page=2&journal_search=filter&saved=1#manage-notes']);
        assert.ok(f.journal.button.disabled&&f.publish.button.disabled);
        assert.equal(f.events.has('beforeunload'),false);
        await form.submit().promise;assert.equal(f.requests.length,1);
    }
});
test('clean new journal note and project reset keep the existing redirect',async()=>{
    for(const action of ['create','reset']){
        const f=fixture();
        if(action==='create'){f.create.edit('title_en','new note');f.create.edit('body_en','content');}
        const write=f[action].submit();f.ok(0);await write.promise;
        assert.deepEqual(f.destinations,['https://portfolio.example/admin?project=alpha&journal_page=2&journal_search=filter&saved=1']);
        assert.ok(f[action].button.disabled);
    }
});
test('newer edits in saved project remain on page, focused and guarded',async()=>{
    const f=fixture();f.project.edit('summary_cs','submitted');
    const write=f.project.submit();f.project.edit('summary_cs','newer edit');
    f.ok(0);await write.promise;
    assert.deepEqual(f.destinations,[]);assert.equal(f.requests[0].body.summary_cs,'submitted');
    assert.equal(f.project.values.summary_cs,'newer edit');assert.equal(f.document.activeElement,f.project.field);
    assert.ok(f.events.has('beforeunload'));assert.match(f.notice(f.project),/Save confirmed/);
    const unload={prevented:false,preventDefault(){this.prevented=true;}};f.events.get('beforeunload')(unload);assert.equal(unload.prevented,true);
    assert.ok(f.project.button.disabled&&f.reset.button.disabled);
    await f.project.submit().promise;await f.reset.submit().promise;assert.equal(f.requests.length,1);
});
test('saving one form preserves another unsaved draft and does not disable a foreign entity',async()=>{
    const f=fixture();f.journal.edit('body_en','submitted');const write=f.journal.submit();
    f.sameTokenForeign.edit('body_en','other unsaved');f.ok(0);await write.promise;
    assert.deepEqual(f.destinations,[]);assert.equal(f.document.activeElement,f.sameTokenForeign.field);
    assert.equal(f.sameTokenForeign.values.body_en,'other unsaved');assert.ok(f.events.has('beforeunload'));
    assert.ok(f.journal.button.disabled&&f.publish.button.disabled);assert.equal(f.sameTokenForeign.button.disabled,false);
    const second=f.sameTokenForeign.submit();assert.equal(f.requests.length,2);
    f.reply(1,409);await second.promise;
    assert.equal(f.sameTokenForeign.button.disabled,false);
});
test('acknowledged save does not navigate away while a different form remains pending',async()=>{
    const f=fixture();f.project.edit('summary_cs','submitted');f.journal.edit('body_en','other');
    const project=f.project.submit(),journal=f.journal.submit();
    f.ok(0);await project.promise;
    assert.deepEqual(f.destinations,[]);assert.ok(f.project.button.disabled);assert.ok(f.journal.button.disabled);
    f.reply(1,409);await journal.promise;
    assert.deepEqual(f.destinations,[]);assert.equal(f.journal.values.body_en,'other');assert.match(f.notice(f.journal),/entry changed/);
    assert.equal(f.journal.button.disabled,false);
});
test('acknowledged journal creation with a newer local edit cannot duplicate the submitted note',async()=>{
    const f=fixture();f.create.edit('title_en','first note');f.create.edit('body_en','content');
    const write=f.create.submit();f.create.edit('body_en','next version');
    f.ok(0);await write.promise;
    assert.deepEqual(f.destinations,[]);assert.equal(f.create.values.body_en,'next version');assert.ok(f.create.button.disabled);
    await f.create.submit().promise;assert.equal(f.requests.length,1);
});
test('acknowledged reset keeps dirty sibling form whose exact revision is now terminal',async()=>{
    const f=fixture();f.project.edit('summary_cs','unsaved project');
    const write=f.reset.submit();f.ok(0);await write.promise;
    assert.equal(f.project.values.summary_cs,'unsaved project');assert.deepEqual(f.destinations,[]);
    assert.ok(f.project.button.disabled&&f.reset.button.disabled);assert.match(f.notice(f.project),/reload/i);
    assert.equal(f.document.activeElement,f.project.field);
    await f.project.submit().promise;assert.equal(f.requests.length,1);
});
test('actual rejection keeps edited values, dirty warning and retry usable',async()=>{
    const f=fixture();f.project.edit('summary_cs','edited');const write=f.project.submit();
    f.reply(0,422);await write.promise;
    assert.deepEqual(f.destinations,[]);assert.equal(f.project.values.summary_cs,'edited');
    assert.ok(f.events.has('beforeunload'));assert.equal(f.project.button.disabled,false);
    assert.match(f.notice(f.project),/server rejected/);
    const retry=f.project.submit();assert.equal(f.requests.length,2);f.gates[1].reject(Error('synthetic'));await retry.promise;
});
test('blocked navigation after confirmed save stays terminal and truthful',async()=>{
    const f=fixture({denyNav:true});f.project.edit('summary_cs','submitted');const write=f.project.submit();f.ok(0);await write.promise;
    assert.deepEqual(f.destinations,[]);assert.match(f.notice(f.project),/Save confirmed/);
    assert.ok(f.project.button.disabled);await f.project.submit().promise;assert.equal(f.requests.length,1);
});
test('native no-fetch fallback and existing dirty navigation guard unchanged',async()=>{
    const f=fixture({native:true});f.project.edit('summary_cs','edited');assert.ok(f.events.has('beforeunload'));
    const submitted=f.project.submit();await submitted.promise;
    assert.equal(submitted.event.defaultPrevented,false);assert.equal(f.events.has('beforeunload'),false);
    assert.equal(f.requests.length,0);
});

test('typing in a late editorial form reads only one dirty witness, while silent changes/reversions remain exact',()=>{
    const f=fixture({extraCount:60});f.resetReads();
    for(let i=0;i<50;i++)f.late.edit('body_en','changed-'+i);
    const reads=f.reads();assert.ok(f.events.has('beforeunload'));
    assert.equal(f.late.values.body_en,'changed-49');
    // Any other dirty form may have changed without dispatching an input event.
    f.extras[0].values.body_en='silent change';f.late.edit('body_en','original');
    assert.ok(f.events.has('beforeunload'),'silent dirty form still guards navigation');
    f.extras[0].values.body_en='original';f.extras[1].values.body_en='second silent change';
    f.late.edit('body_en','original');assert.ok(f.events.has('beforeunload'),'stale witness cannot hide a different dirty form');
    f.extras[1].values.body_en='original';f.late.edit('body_en','original');
    assert.equal(f.events.has('beforeunload'),false,'full clean recheck clears old silent witness');
    assert.equal(f.requests.length,0);
    console.log('Late editor FormData reads for 50 synthetic edits:', reads);
    assert.equal(reads,50,'one exact snapshot per edited dirty form');
});

const unverifiedResponses=[
    ['opaque redirect',f=>f.reply(0,0,{type:'opaqueredirect',url:''})],
    ['bare 303',f=>f.reply(0,303)],
    ['bare 204',f=>f.reply(0,204)],
    ['incorrect receipt',f=>f.reply(0,204,{headers:{get:()=> 'wrong'}})],
    ['redirected receipt',f=>f.reply(0,204,{redirected:true,headers:{get:()=> 'save-v1'}})],
    ['foreign response URL',f=>f.reply(0,204,{url:'https://portfolio.example/admin/login',headers:{get:()=> 'save-v1'}})],
    ['incorrect status',f=>f.reply(0,200,{headers:{get:()=> 'save-v1'}})],
    ['server error',f=>f.reply(0,503)],
    ['transport loss',f=>f.gates[0].reject(Error('response lost after possible commit'))],
];
for(const [kind,settle] of unverifiedResponses) test(kind+' cannot clear or repeat a journal creation',async()=>{
    const f=fixture();f.create.edit('title_en','possible public note');f.create.edit('body_en','submitted');
    const write=f.create.submit();f.create.edit('body_en','newer unsaved draft');
    settle(f);await write.promise;
    assert.deepEqual(f.destinations,[]);assert.ok(f.events.has('beforeunload'));
    assert.equal(f.create.values.body_en,'newer unsaved draft');assert.equal(f.create.button.disabled,true);
    assert.match(f.notice(f.create),/may have been applied/);assert.doesNotMatch(f.notice(f.create),/Save confirmed/);
    assert.equal(f.project.button.disabled,false);await f.create.submit().promise;assert.equal(f.requests.length,1);
});
test('unknown exact revision disables only its two editor forms while foreign edits remain usable',async()=>{
    const f=fixture();f.project.edit('summary_cs','pending');const write=f.project.submit();
    f.gates[0].reject(Error('lost receipt'));await write.promise;
    assert.ok(f.project.button.disabled&&f.reset.button.disabled);assert.equal(f.journal.button.disabled,false);
    assert.match(f.notice(f.reset),/could not be confirmed/);
    await f.reset.submit().promise;await f.project.submit().promise;assert.equal(f.requests.length,1);
    const foreign=f.journal.submit();assert.equal(f.requests.length,2);f.reply(1,422);await foreign.promise;
    assert.equal(f.journal.button.disabled,false);
});
test('same-revision sibling rejection after unknown outcome cannot unlock either form',async()=>{
    const f=fixture();f.project.edit('summary_cs','pending');
    const write=f.project.submit(),reset=f.reset.submit();assert.equal(f.requests.length,2);
    f.reply(0,503);await write.promise;
    f.reply(1,409);await reset.promise;
    assert.ok(f.project.button.disabled&&f.reset.button.disabled);
    await f.reset.submit().promise;assert.equal(f.requests.length,2);
});
test('authoritative success from same-revision sibling remains confirmed after other response loss',async()=>{
    const f=fixture();f.project.edit('summary_cs','pending');
    const write=f.project.submit(),reset=f.reset.submit();assert.equal(f.requests.length,2);
    f.ok(1);await reset.promise;
    f.gates[0].reject(Error('other lost'));await write.promise;
    assert.ok(f.project.button.disabled&&f.reset.button.disabled);
    assert.match(f.notice(f.project),/saved through another form/);assert.doesNotMatch(f.notice(f.project),/may have been applied/);
    assert.equal(f.project.values.summary_cs,'pending');assert.ok(f.events.has('beforeunload'));
});
test('definitive current-scope rejections remain explicitly retryable',async()=>{
    for(const status of [401,403,404,409,422,429]){
        const f=fixture();f.create.edit('title_en','draft');
        const write=f.create.submit();f.reply(0,status);await write.promise;
        assert.equal(f.create.button.disabled,false);assert.equal(f.create.values.title_en,'draft');
        const again=f.create.submit();assert.equal(f.requests.length,2);f.reply(1,422);await again.promise;
    }
});


test('clean editorial POSTs guard navigation until exact receipt without guarding their own reload',async()=>{
    for(const action of ['publish','reset','journal']){
        const f=fixture();f.resetReads();
        assert.equal(f.events.has('beforeunload'),false);
        const write=f[action].submit();
        assert.ok(f.events.has('beforeunload'),'pending clean write must guard navigation');
        assert.equal(f.reads(),1,'pending guard needs only the already required submitted FormData');
        const unload={prevented:false,preventDefault(){this.prevented=true;}};
        f.events.get('beforeunload')(unload);assert.equal(unload.prevented,true);
        f.ok(0);await write.promise;
        assert.equal(f.events.has('beforeunload'),false);
        assert.equal(f.destinations.length,1);
        assert.deepEqual(f.navigationWarnings,[false],'confirmed clean reload cannot warn itself');
    }
});

test('clean pending guard retires on a definitive rejection or uncertain result without enabling replay',async()=>{
    for(const outcome of ['rejected','uncertain']){
        const f=fixture();const write=f.publish.submit();
        assert.ok(f.events.has('beforeunload'));
        if(outcome==='rejected')f.reply(0,422);else f.gates[0].reject(Error('lost receipt'));
        await write.promise;
        assert.equal(f.events.has('beforeunload'),false);
        assert.deepEqual(f.destinations,[]);
        assert.equal(f.publish.button.disabled,outcome==='uncertain');
        if(outcome==='uncertain')assert.match(f.notice(f.publish),/may have been applied/);
    }
});

test('parallel clean writes retain guard until the last exact pending owner settles',async()=>{
    const f=fixture();
    const reset=f.reset.submit(),publish=f.publish.submit();
    assert.ok(f.events.has('beforeunload'));
    f.ok(0);await reset.promise;
    assert.ok(f.events.has('beforeunload'),'other pending write still owns guard');
    assert.deepEqual(f.destinations,[]);
    f.reply(1,422);await publish.promise;
    assert.equal(f.events.has('beforeunload'),false);
    assert.deepEqual(f.destinations,[]);
    assert.equal(f.publish.button.disabled,false);
});

test('reverting a dirty witness while another clean write is pending does not drop the warning',async()=>{
    const f=fixture();
    const write=f.publish.submit();
    f.project.edit('summary_cs','temporary draft');assert.ok(f.events.has('beforeunload'));
    f.project.edit('summary_cs','original');assert.ok(f.events.has('beforeunload'));
    f.project.edit('summary_cs','retained draft');
    f.reply(0,422);await write.promise;
    assert.ok(f.events.has('beforeunload'),'dirty witness survives last pending completion');
    f.project.edit('summary_cs','original');
    assert.equal(f.events.has('beforeunload'),false);
});

test('unrelated clean acknowledgement never reloads over an unresolved publish or reset',async()=>{
    for(const [unknown,confirmed] of [['publish','reset'],['reset','publish'],['publish','sameTokenForeign']]){
        const f=fixture();
        const first=f[unknown].submit();f.gates[0].reject(Error('lost receipt'));await first.promise;
        assert.equal(f.events.has('beforeunload'),false,'explicit navigation stays available');
        assert.ok(f[unknown].button.disabled);assert.match(f.notice(f[unknown]),/may have been applied/);
        const second=f[confirmed].submit();f.ok(1);await second.promise;
        assert.deepEqual(f.destinations,[]);
        assert.match(f.notice(f[confirmed]),/Save confirmed.*Another save is still unconfirmed/);
        assert.match(f.notice(f[unknown]),/may have been applied/);
        assert.ok(f[unknown].button.disabled&&f[confirmed].button.disabled);
        assert.equal(f.events.has('beforeunload'),false);
        await f[unknown].submit().promise;await f[confirmed].submit().promise;
        assert.equal(f.requests.length,2);
    }
});

test('unknown outcome observed while an unrelated clean save is pending blocks its later auto-reload',async()=>{
    const f=fixture();const confirmed=f.reset.submit(),unknown=f.publish.submit();
    f.reply(1,503);await unknown.promise;assert.ok(f.events.has('beforeunload'));
    f.ok(0);await confirmed.promise;
    assert.deepEqual(f.destinations,[]);assert.match(f.notice(f.reset),/Another save is still unconfirmed/);
    assert.ok(f.publish.button.disabled&&f.reset.button.disabled);
    assert.equal(f.events.has('beforeunload'),false);
});

test('confirmed exact same-revision sibling can supersede prior uncertainty when no other owner remains',async()=>{
    const f=fixture();const first=f.publish.submit(),second=f.journal.submit();
    f.gates[0].reject(Error('lost receipt'));await first.promise;
    f.ok(1);await second.promise;
    assert.deepEqual(f.destinations,['https://portfolio.example/admin?project=alpha&journal_page=2&journal_search=filter&saved=1#manage-notes']);
    assert.ok(f.publish.button.disabled&&f.journal.button.disabled);
    assert.match(f.notice(f.publish),/saved through another form/);
    assert.equal(f.events.has('beforeunload'),false);
});

test('definitive unrelated rejection does not prevent later clean auto-reload',async()=>{
    const f=fixture();const first=f.publish.submit();f.reply(0,422);await first.promise;
    assert.equal(f.publish.button.disabled,false);
    const second=f.reset.submit();f.ok(1);await second.promise;
    assert.deepEqual(f.destinations,['https://portfolio.example/admin?project=alpha&journal_page=2&journal_search=filter&saved=1']);
    assert.equal(f.events.has('beforeunload'),false);
});

test('unknown journal creation still protects its receipt after draft fields are reverted before response loss',async()=>{
    const f=fixture();f.create.edit('title_en','possible note');f.create.edit('body_en','text');
    const first=f.create.submit();f.create.edit('title_en','');f.create.edit('body_en','');
    f.gates[0].reject(Error('lost receipt'));await first.promise;
    assert.equal(f.events.has('beforeunload'),false);assert.ok(f.create.button.disabled);
    const second=f.reset.submit();f.ok(1);await second.promise;
    assert.deepEqual(f.destinations,[]);assert.match(f.notice(f.reset),/Another save is still unconfirmed/);
    assert.match(f.notice(f.create),/may have been applied/);
    await f.create.submit().promise;assert.equal(f.requests.length,2);
});

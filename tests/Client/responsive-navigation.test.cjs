'use strict';
const assert=require('node:assert/strict');
const {test}=require('node:test');
const fs=require('node:fs');
const path=require('node:path');
const vm=require('node:vm');
const source=fs.readFileSync(process.env.APP_JS||path.resolve(__dirname,'../../webroot/assets/js/app.js'),'utf8');
function fixture(width=800){
  let document;
  class Element {
    constructor(id,tag='div',href=null){
      this.id=id;this.tagName=tag.toUpperCase();this.dataset={};this.hidden=false;this.textContent='';this.children=[];this.listeners=new Map();this.attributes=new Map();
      if(href!==null)this.attributes.set('href',href);
      this.classList={add(){},remove(){},contains(){return false;},toggle(){}};
    }
    getAttribute(n){return this.attributes.get(n)??null;}
    setAttribute(n,v){this.attributes.set(n,String(v));}
    hasAttribute(n){return this.attributes.has(n);}
    removeAttribute(n){this.attributes.delete(n);if(n==='open')this.open=false;}
    matches(s){if(s==='a[href]')return this.tagName==='A'&&this.hasAttribute('href');if(s==='[data-theme-toggle]')return 'themeToggle' in this.dataset;return false;}
    contains(e){return this===e||this.children.some(c=>c.contains(e));}
    addEventListener(n,f){this.listeners.set(n,f);}
    focus(){document.activeElement=this;}
    querySelector(s){if(s==='summary')return this.children.find(c=>c.tagName==='SUMMARY')??null;return null;}
    querySelectorAll(){return [];}
  }
  class Details extends Element {
    constructor(){super('mobile-menu','details');this.open=false;}
    get open(){return this.attributes.has('open');}
    set open(v){if(v)this.attributes.set('open','');else this.attributes.delete('open');}
  }
  const link=(name,href)=>new Element(name,'a',href);
  const theme=name=>{const e=new Element(name,'button');e.dataset.themeToggle='';return e;};
  const desktopNav=new Element('desktop-nav','nav'),headerActions=new Element('header-actions'),menu=new Details();
  const summary=new Element('summary','summary'),mobileNav=new Element('mobile-nav','nav');
  const desktop={
    projects:link('desktop-projects','/en/projects'), openSource:link('desktop-open-source','/en/open-source'),
    journal:link('desktop-journal','/en/journal'), about:link('desktop-about','/en/about'),
    contact:link('desktop-contact','mailto:portfolio@example.test'), theme:theme('desktop-theme'),
    language:link('desktop-lang','/cs/projects'), github:link('desktop-github','https://example.test/profile')
  };
  desktop.projects.setAttribute('aria-current','page');
  desktopNav.children=[desktop.projects,desktop.openSource,desktop.journal,desktop.about];
  headerActions.children=[desktop.contact,desktop.theme,desktop.language,desktop.github];
  const mobile={
    projects:link('mobile-projects','/en/projects'),openSource:link('mobile-open-source','/en/open-source'),
    journal:link('mobile-journal','/en/journal'),about:link('mobile-about','/en/about'),
    github:link('mobile-github','https://example.test/profile'),contact:link('mobile-contact','mailto:portfolio@example.test'),
    now:link('mobile-now','/en/now'),theme:theme('mobile-theme'),language:link('mobile-lang','/cs/projects')
  };
  mobileNav.children=Object.values(mobile);menu.children=[summary,mobileNav];
  const outside=new Element('outside','button'),body=new Element('body','body');body.dataset.language='en';
  const single={
    'details.mobile-menu':menu, '.desktop-nav':desktopNav,'.header-actions':headerActions,
    '.desktop-nav a[aria-current="page"]':desktop.projects, '.desktop-nav a':desktop.projects,
    '.header-actions [data-theme-toggle]':desktop.theme,'.lang-toggle':desktop.language
  };
  const docEvents=new Map();
  document={
    documentElement:new Element('html','html'),body,activeElement:outside,
    querySelector:s=>single[s]??null,
    querySelectorAll:s=>s==='[data-theme-toggle]'?[desktop.theme,mobile.theme]:
      s==='.lang-toggle'?[desktop.language,mobile.language]:
      s==='.desktop-nav a[href], .header-actions a[href]'?[...desktopNav.children,...headerActions.children.filter(e=>e.tagName==='A')]:[],
    addEventListener:(n,f)=>docEvents.set(n,f),
    getElementById:()=>null
  };
  const media=new Map();
  const mediaMatch=q=>q==='(max-width: 860px)'?width<=860:q==='(min-width: 861px)'?width>=861:false;
  const window={location:{hash:'',href:'https://example.test/en/projects',origin:'https://example.test'},addEventListener(){},
    matchMedia:q=>{if(!media.has(q)){const m={get matches(){return mediaMatch(q);},addEventListener:(_n,f)=>{m.change=f;}};media.set(q,m);}return media.get(q);}};
  vm.runInNewContext(source,{document,window,HTMLElement:Element,Node:Element,HTMLDetailsElement:Details,
    localStorage:{getItem(){return null;},setItem(){},removeItem(){}},URL,setTimeout,clearTimeout},{filename:'app.js'});
  return {document,desktop,mobile,menu,summary,outside,media,docEvents,resize(next){
    const previous=new Map([...media].map(([q,m])=>[q,m.matches]));width=next;
    for(const [q,m] of media)if(previous.get(q)!==m.matches)m.change?.({matches:m.matches});
  }};
}
for(const key of ['journal','openSource','theme','language','contact','github']){
  test('mobile '+key+' restores exact desktop counterpart',()=>{
    const f=fixture();f.menu.open=true;f.mobile[key].focus();f.resize(1000);
    assert.equal(f.menu.open,false);
    assert.equal(f.document.activeElement,f.desktop[key]);
  });
}
test('mobile-only destination and summary use existing current-navigation fallback',()=>{
  for(const key of ['now','summary']){
    const f=fixture();f.menu.open=true;(key==='summary'?f.summary:f.mobile[key]).focus();f.resize(1000);
    assert.equal(f.document.activeElement,f.desktop.projects);assert.equal(f.menu.open,false);
  }
});
test('desktop controls hand focus to visible mobile summary without opening menu',()=>{
  for(const key of ['journal','theme','language','contact']){
    const f=fixture(1000);f.desktop[key].focus();f.resize(800);
    assert.equal(f.document.activeElement,f.summary);assert.equal(f.menu.open,false);
  }
});
test('outside focus is never stolen by viewport resize',()=>{
  const f=fixture();f.menu.open=true;f.outside.focus();f.resize(1000);
  assert.equal(f.document.activeElement,f.outside);assert.equal(f.menu.open,false);
  f.resize(800);assert.equal(f.document.activeElement,f.outside);
});
test('Escape and outside focus preserve native mobile-menu closing',()=>{
  const f=fixture();f.menu.open=true;f.mobile.journal.focus();
  f.docEvents.get('keydown')({key:'Escape'});
  assert.equal(f.menu.open,false);assert.equal(f.document.activeElement,f.summary);
  f.menu.open=true;f.mobile.contact.focus();
  f.menu.listeners.get('focusout')({relatedTarget:f.outside});
  assert.equal(f.menu.open,false);
});
test('media predicate uses the exact CSS breakpoint without fractional gap',()=>{
  const f=fixture(860);f.menu.open=true;f.mobile.journal.focus();f.resize(860.5);
  assert.equal(f.document.activeElement,f.desktop.journal);
  assert.equal(f.menu.open,false);
  assert.ok(f.media.has('(max-width: 860px)'));
});

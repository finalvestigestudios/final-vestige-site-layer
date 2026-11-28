// Offline browser simulation; no live WordPress requests.
const test = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const script = fs.readFileSync(__dirname+'/live.js','utf8');
const A='a'.repeat(64), B='b'.repeat(64);
function boot({revision=A, status=200, hidden=false, origin='https://finalvestige.com', url='https://finalvestige.com/wp-json/fv-news/v1/revision'}={}) {
  let calls=0, reloads=0, seq=0; const tasks=new Map(), events={}, btn={};
  const marker={hidden:true,dataset:{url,revision:A},querySelector:()=>({addEventListener:(n,f)=>btn[n]=f})};
  const document={hidden,getElementById:()=>marker,addEventListener:(n,f)=>events[n]=f};
  const fetch=async()=>{calls++;return {ok:status===200,json:async()=>({revision})};};
  const location={origin,href:origin+'/news/',reload:()=>reloads++};
  vm.runInNewContext(script,{document,window:{fetch,AbortController},fetch,AbortController,URL,location,setTimeout:(fn,delay)=>{tasks.set(++seq,{fn,delay});return seq},clearTimeout:id=>tasks.delete(id)});
  return {marker,document,events,btn,tasks,calls:()=>calls,reloads:()=>reloads,run:async()=>{const t=[...tasks].find(([,v])=>v.delay>=60000);assert.ok(t);tasks.delete(t[0]);await t[1].fn();}};
}
test('unchanged published revision leaves prompt hidden',async()=>{const x=boot();await x.run();assert.equal(x.calls(),1);assert.equal(x.marker.hidden,true);});
test('changed published revision displays refresh prompt and click reloads',async()=>{const x=boot({revision:B});await x.run();assert.equal(x.marker.hidden,false);x.btn.click();assert.equal(x.reloads(),1);assert.equal(x.tasks.size,0);});
test('failed request does not claim new reporting and backs off',async()=>{const x=boot({status:500});await x.run();assert.equal(x.marker.hidden,true);assert.equal([...x.tasks.values()][0].delay,120000);});
test('hidden tab schedules no request',()=>{const x=boot({hidden:true});assert.equal(x.tasks.size,0);assert.equal(x.calls(),0);});
test('foreign origin is rejected before polling',()=>{const x=boot({url:'https://example.com/revision'});assert.equal(x.tasks.size,0);assert.equal(x.calls(),0);});

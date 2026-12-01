// Read-only replay of Focus page 1579 script, observed 2026-12-01.
// No network, no real subscribers, no production code changes.
const vm = require('node:vm');
const assert = require('node:assert/strict');
const { createHash } = require('node:crypto');
const source = String.raw`(function(){var g=document.getElementById('fvf-gift');if(!g){return;}
var bad=['invalid_email','error','blocked_email','opted_out','blocked'];
function show(){g.hidden=false;}
var q=null;try{q=new URLSearchParams(window.location.search).get('subscribe');}catch(e){}
if(q){if(bad.indexOf(q)<0){show();}}
var c=document.querySelector('.wp-block-jetpack-subscriptions__container');
function check(){if(c){if(/\bis-subscriber\b/.test(c.className)){show();}}}
check();if(c){if(window.MutationObserver){new MutationObserver(check).observe(c,{attributes:true,attributeFilter:['class']});}}})();`;
function replay(search, className, changeTo) {
  const gift = { hidden: true }, container = className === null ? null : {className};
  let notify;
  class Observer { constructor(fn){notify=fn;} observe(){} }
  vm.runInNewContext(source, {URLSearchParams, window:{location:{search},MutationObserver:Observer}, MutationObserver:Observer, document:{getElementById:()=>gift,querySelector:()=>container}}, {timeout:1000});
  if (changeTo !== undefined && container && notify) {container.className=changeTo;notify();}
  return !gift.hidden;
}
const cases = [
  ['',null,false], ['?subscribe=',null,false], ['?subscribe=invalid_email',null,false],
  ['?subscribe=error',null,false], ['?subscribe=blocked_email',null,false],
  ['?subscribe=opted_out',null,false], ['?subscribe=blocked',null,false],
  ['?subscribe=arbitrary-review-only',null,true], ['?subscribe=false',null,true],
  ['?subscribe=0',null,true], ['?subscribe=ERROR',null,true],
  ['', 'is-subscriber',true], ['', 'not-confirmed',false],
  ['', 'not-confirmed',true,'is-subscriber'], ['?subscribe=arbitrary-review-only','not-confirmed',true]
];
for (const [query,cls,expected,change] of cases) assert.equal(replay(query,cls,change),expected,JSON.stringify([query,cls,change]));
console.log(`Observed UI behavior: ${cases.length}/${cases.length} matched; this is NOT a consent gate pass.`);
console.log('Observed script SHA256:',createHash('sha256').update(source).digest('hex'));

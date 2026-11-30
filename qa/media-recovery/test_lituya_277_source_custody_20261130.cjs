'use strict';
const assert = require('node:assert/strict');
const test = require('node:test');
const audit = require('./lituya_277_source_custody_20261130.json');
function validate(a){if(a.post.id!==277||a.slots.length!==6||a.baseline.verified!==false||a.copyReview.approvalStatus!=="PENDING_FOUNDER_EXACT_COPY_APPROVAL"||a.copyReview.implementation!=="none")throw Error("scope");for(const [i,s] of a.slots.entries()){if(s.slot!==`277:${i}`||!s.viewSrc.startsWith("https://")||s.originalProbeUrl!==(s.viewSrc.startsWith("https://i0.wp.com/")?"https://"+s.viewSrc.slice("https://i0.wp.com/".length).split("?ssl=1")[0]:s.viewSrc)||s.decision!=="HOLD"||s.sourceHttpStatus!==null||s.viewHttpStatus!==null||Object.values(s.mobile).some(v=>v!==null))throw Error("unverified evidence");const c=s.candidate;if(!c.catalog.startsWith("https://")||!c.rights)throw Error("rights");if(c.native===null){if(c.cap!==null)throw Error("invented geometry");}else{const [w,h]=c.native;const target=Math.min(960,w);if(c.cap[0]!==target||c.cap[1]!==Math.round(h*target/w))throw Error("resize");}}if(!a.slots[0].candidate.match.includes("NOT the composite"))throw Error("composite integrity");return true}
const cases = [["valid",()=>{}],
["invented origin HTTP",a=>a.slots[0].sourceHttpStatus=404],
["invented proxy HTTP",a=>a.slots[1].viewHttpStatus=200],
["invented mobile",a=>a.slots[1].mobile.decode=true],
["upscale",a=>a.slots[5].candidate.cap=[960,640]],
["invented dimensions",a=>a.slots[0].candidate.cap=[960,600]],
["auto substitution",a=>a.slots[0].decision="APPROVED"],
["copy bypass",a=>a.copyReview.implementation="staging"],
["wrong slot",a=>a.slots[1].slot="277:0"],
["false baseline",a=>a.baseline.verified=true],
["composite mistaken identity",a=>a.slots[0].candidate.match="exact"],
["wrong origin",a=>a.slots[0].originalProbeUrl="https://example.com/photo.jpg"]];
for (const [i,[name,mutate]] of cases.entries()) test(name,()=>{const a=JSON.parse(JSON.stringify(audit));mutate(a);if(i===0) assert.equal(validate(a),true);else assert.throws(()=>validate(a));});

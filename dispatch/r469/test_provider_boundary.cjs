"use strict";
const assert=require("node:assert/strict");
const {assess}=require("./provider_boundary.cjs");
const base={route:"atlas",provider:"sender",approvedProvider:true,nativeConfirmation:true,newAcrossProviders:true,crossProviderSuppression:true,consentScope:true,sourceJoin:true,welcomeReceipt:true,giftReceipt:true,footerVerified:true,exactCopyApproved:true,sequenceApproved:true,sequenceWitnessed:true,founderSendApproval:true};
const cases=[
 ["all witnessed",{}, {acquisition:"CONFIRMED_FIRST_TIME",attribution:"ELIGIBLE",fulfillment:"WITNESSED",release:"HUMAN_REVIEW_ONLY"}],
 ["wrong provider",{provider:"jetpack"},{acquisition:"UNKNOWN",release:"HOLD"}],
 ["unapproved provider",{approvedProvider:false},{acquisition:"UNKNOWN",release:"HOLD"}],
 ["submission only",{nativeConfirmation:false},{acquisition:"UNKNOWN",release:"HOLD"}],
 ["duplicate existing",{newAcrossProviders:false},{acquisition:"UNKNOWN",release:"HOLD"}],
 ["suppression unknown",{crossProviderSuppression:null},{acquisition:"UNKNOWN",release:"HOLD"}],
 ["consent absent",{consentScope:false},{acquisition:"UNKNOWN",release:"HOLD"}],
 ["no attribution",{sourceJoin:false},{attribution:"UNKNOWN",acquisition:"CONFIRMED_FIRST_TIME"}],
 ["configured only",{welcomeReceipt:false},{fulfillment:"UNKNOWN",release:"HOLD"}],
 ["gift missing",{giftReceipt:false},{fulfillment:"UNKNOWN",release:"HOLD"}],
 ["footer missing",{footerVerified:false},{release:"HOLD"}],
 ["copy pending",{exactCopyApproved:false},{release:"HOLD"}],
 ["sequence not approved",{sequenceApproved:false},{release:"HOLD"}],
 ["sequence not witnessed",{sequenceWitnessed:false},{release:"HOLD"}],
 ["founder approval absent",{founderSendApproval:false},{release:"HOLD"}],
 ["direct PDF",{route:"focus"},{acquisition:"UNKNOWN",release:"HOLD"}],
 ["old cohort",{route:"legacy_jetpack",provider:"jetpack",sequenceApproved:false,sequenceWitnessed:false},{release:"HUMAN_REVIEW_ONLY"}],
 ["dispatch no Atlas sequence gate",{route:"dispatch",sequenceApproved:false,sequenceWitnessed:false},{release:"HUMAN_REVIEW_ONLY"}],
 ["string false",{nativeConfirmation:"true"},{acquisition:"UNKNOWN",release:"HOLD"}],
 ["PII rejected",{email:"synthetic@example.invalid"},{acquisition:"UNKNOWN",release:"HOLD"}],
 ["UI flag rejected",{form_submit:true},{acquisition:"UNKNOWN",release:"HOLD"}]
];
for(const [label,patch,want] of cases){const got=assess({...base,...patch});for(const [k,v] of Object.entries(want))assert.equal(got[k],v,label+":"+k);}
console.log(cases.length+" synthetic cases passed");

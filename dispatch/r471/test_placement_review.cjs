"use strict";
const assert=require("node:assert/strict");
const {assess}=require("./placement_review.cjs");
const base={placement:"atlas",placementWitness:true,sourceJoin:true,providerConfirmed:true,firstAcrossProviders:true,consentWitness:true,suppressionClear:true,testTraffic:false,clickReported:true,qualifiedHumanSession:true,nativeWelcomeReceipt:true,resourceAccess:true};
const cases=[
 ["complete",{},["CONFIRMED_FIRST_TIME","atlas","QUALIFIED_SESSION","WITNESSED"]],
 ["homepage first",{placement:"home_atlas_band"},["CONFIRMED_FIRST_TIME","home_atlas_band","QUALIFIED_SESSION","WITNESSED"]],
 ["homepage second",{placement:"home_second"},["CONFIRMED_FIRST_TIME","home_second","QUALIFIED_SESSION","WITNESSED"]],
 ["dispatch",{placement:"dispatch"},["CONFIRMED_FIRST_TIME","dispatch","QUALIFIED_SESSION","WITNESSED"]],
 ["no placement witness",{placementWitness:false},["CONFIRMED_FIRST_TIME","UNKNOWN","QUALIFIED_SESSION","WITNESSED"]],
 ["no source join",{sourceJoin:false},["CONFIRMED_FIRST_TIME","UNKNOWN","QUALIFIED_SESSION","WITNESSED"]],
 ["shared form is not placement",{placement:"shared_form"},["CONFIRMED_FIRST_TIME","UNKNOWN","QUALIFIED_SESSION","WITNESSED"]],
 ["click only",{qualifiedHumanSession:false},["CONFIRMED_FIRST_TIME","atlas","PROVIDER_CLICK_ONLY","WITNESSED"]],
 ["no engagement",{qualifiedHumanSession:false,clickReported:false},["CONFIRMED_FIRST_TIME","atlas","UNKNOWN","WITNESSED"]],
 ["test traffic",{testTraffic:true},["UNKNOWN","UNKNOWN","UNKNOWN","UNKNOWN"]],
 ["unknown test status",{testTraffic:null},["UNKNOWN","UNKNOWN","UNKNOWN","UNKNOWN"]],
 ["no provider confirmation",{providerConfirmed:false},["UNKNOWN","UNKNOWN","QUALIFIED_SESSION","UNKNOWN"]],
 ["duplicate",{firstAcrossProviders:false},["UNKNOWN","UNKNOWN","QUALIFIED_SESSION","UNKNOWN"]],
 ["missing consent",{consentWitness:false},["UNKNOWN","UNKNOWN","QUALIFIED_SESSION","UNKNOWN"]],
 ["suppression unknown",{suppressionClear:null},["UNKNOWN","UNKNOWN","QUALIFIED_SESSION","UNKNOWN"]],
 ["preview only",{nativeWelcomeReceipt:false},["CONFIRMED_FIRST_TIME","atlas","QUALIFIED_SESSION","UNKNOWN"]],
 ["download unverified",{resourceAccess:false},["CONFIRMED_FIRST_TIME","atlas","QUALIFIED_SESSION","UNKNOWN"]],
 ["reject unexpected field",{unexpected:true},["UNKNOWN","UNKNOWN","UNKNOWN","UNKNOWN"]]
];
for(const [name,delta,expected] of cases) assert.deepEqual(Object.values(assess({...base,...delta})),expected,name);
console.log(cases.length+" synthetic cases passed");

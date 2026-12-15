"use strict";
// Review-only aggregate contract. No identifiers, network, storage or sending.
const placements = ["home_atlas_band","home_second","dispatch","atlas"];
function assess(e) {
  const allowed = ["placement","placementWitness","sourceJoin","providerConfirmed","firstAcrossProviders","consentWitness","suppressionClear","testTraffic","clickReported","qualifiedHumanSession","nativeWelcomeReceipt","resourceAccess"];
  const unknown = {lead:"UNKNOWN",placement:"UNKNOWN",engagement:"UNKNOWN",fulfillment:"UNKNOWN"};
  if (!e || Object.keys(e).some(k=>!allowed.includes(k))) return unknown;
  const yes=k=>e[k]===true;
  if (e.testTraffic!==false) return unknown;
  const lead=["providerConfirmed","firstAcrossProviders","consentWitness","suppressionClear"].every(yes);
  const placement=lead && placements.includes(e.placement) && yes("placementWitness") && yes("sourceJoin");
  return {lead:lead?"CONFIRMED_FIRST_TIME":"UNKNOWN",
    placement:placement?e.placement:"UNKNOWN",
    engagement:yes("qualifiedHumanSession")?"QUALIFIED_SESSION":yes("clickReported")?"PROVIDER_CLICK_ONLY":"UNKNOWN",
    fulfillment:lead&&yes("nativeWelcomeReceipt")&&yes("resourceAccess")?"WITNESSED":"UNKNOWN"};
}
module.exports={assess};

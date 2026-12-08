"use strict";
// Offline review model only. No I/O, identifiers, audience data, send or deployment.
function assess(e) {
  const required = ["route","provider","approvedProvider","nativeConfirmation","newAcrossProviders","crossProviderSuppression","consentScope","sourceJoin","welcomeReceipt","giftReceipt","footerVerified","exactCopyApproved","sequenceApproved","sequenceWitnessed","founderSendApproval"];
  if (!e || Object.keys(e).some(k=>!required.includes(k))) return {acquisition:"UNKNOWN",attribution:"UNKNOWN",fulfillment:"UNKNOWN",release:"HOLD"};
  const yes=k=>e[k]===true;
  const routeOK=["dispatch","atlas"].includes(e.route)&&e.provider==="sender" || e.route==="legacy_jetpack"&&e.provider==="jetpack";
  const authority=routeOK&&yes("approvedProvider");
  const acquired=authority&&yes("nativeConfirmation")&&yes("newAcrossProviders")&&yes("crossProviderSuppression")&&yes("consentScope");
  const fulfilled=authority&&yes("welcomeReceipt")&&yes("giftReceipt");
  const sequence=e.route!=="atlas"||yes("sequenceApproved")&&yes("sequenceWitnessed");
  return {acquisition:acquired?"CONFIRMED_FIRST_TIME":"UNKNOWN",attribution:acquired&&yes("sourceJoin")?"ELIGIBLE":"UNKNOWN",fulfillment:fulfilled?"WITNESSED":"UNKNOWN",release:acquired&&fulfilled&&sequence&&yes("footerVerified")&&yes("exactCopyApproved")&&yes("founderSendApproval")?"HUMAN_REVIEW_ONLY":"HOLD"};
}
module.exports={assess};

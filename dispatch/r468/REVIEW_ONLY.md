# R468 — Review only: actual next-edition mobile layout failure, corrected offline
2026-12-04 | HOLD ALL NEW SENDS | #174 / #129 / #171 / #820. Stacked on #3098. No CMS, approved manuscript, welcome, #2928 or production edits.

## Exact-source receipts
Original #175 HEAD d57ccdba3aee8f065e143e101c2945f4f3d01647 remains unchanged. Retrieved and reconstructed the six manuscripts, manifest and Python suite; independently compared each Git blob hash before execution: 8/8 matched. Native Python unittest 6/6 PASS. R465 #3094 immutable 04198928f57d3b339e7533b6c104c69408f4859a HTML blob 356ccccc0aa433238c523f164e7545135d63b771 and plaintext blob 055608a79b2171e5eeab807d2f2930c2c6dce1fc also both matched exact source before tests.

Run locally with existing Playwright and Chromium (no network, no install needed in tested environment): python audit.py /path/to/exact-r465-files /path/to/output. The script creates a review-only presentation variant in output, not in any CMS or canonical source. Native Chromium tested five widths for each of two variants. Original 320/360/390px all overflowed to scroll width 444px; primary CTA outside viewport. Original 768/1440 fit. Fixed table layout, wrap rules and CTA max-width/box sizing in offline variant only. Repaired scroll widths 320/360/390/768/1440 exactly match respective viewports; CTA fits all five and height >=44px (75.6px on narrow views; 51.8px wide). Text content equal to original; three links and keyboard order checked in each variant at each width; one CTA, heading structure, lang, presentation tables, no images/forms/scripts, legal placeholders still present. No network requests from the render. URL classifier: 2/2 valid forms and 14/14 invalid forms correctly classified, rejects social tag, duplicates, PII-like extra query keys, off-site, wrong path and missing tags. This checks syntax and channel isolation, not actual analytics transport, receipt or actual consent. Local script Git blob fb11151519e0018c03d1d2b0e58b55c194570602. No accessibility certification or real inbox/Jetpack preview claimed. Original #3094 is not replaced; founder review before any release. Native Jetpack can restyle/strip markup; its real Preview remains mandatory. No test sends.

## Exact-copy review addendum — PENDING, do not implement
Page https://finalvestige.com/dispatch/ (523), Jetpack Subscribe block successMessage attribute.
Current COMPLETE wording: Please check your email and confirm your subscription. Your welcome email will include the complete Focus Fieldbook download link.
Proposed COMPLETE wording: If WordPress sends a confirmation email, open its link to confirm your subscription. Your welcome email includes the complete Focus Fieldbook download link. Check Spam or Promotions if needed.
Reason: surrounding Dispatch intro already recognizes the verified WordPress account path, but the block message says every user must confirm by email. Official WP docs explicitly distinguish the paths. No actual rendered post-submit state observed; no form submitted. SEO target: none (transactional clarity); preserve metadata, slug, remaining copy. R466 four prior proposals remain pending; review together, no automatic substitution or approval presumed. Welcome unchanged.

## Acceptance sequence
| Offer | Funnel step | Blocker | Change/test | PASS/FAIL evidence | Owner |
|---|---|---|---|---|---|
| Free Dispatch/Fieldbook | candidate email -> evidence article | narrow layout failure | exact R465 offline style-only witness | original FAIL 3 widths; proposed style PASS 5 widths; native preview still HOLD | Dispatch / Founder |
| Fieldbook | new consent -> welcome | actual receipt and classification unverified | private provider transition for new email or verified account; no UI-based conversion | HOLD until witnessed consent + actual welcome + working PDF; no test mail without exact authorization | Focus / Claude / Founder |
| Dispatch | issue CTA -> attribution | D03 social and Dispatch email must not be conflated | keep current distinct source/medium/campaign/content; no asset_id for Dispatch; exclude QA | offline exact HTML/plaintext parity and URL isolation PASS; real click/session join HOLD | Claude / Praxxis |
| Zen12 (sole conditional candidate) | vetted guide -> buyer | no verified named partner EMAIL permission, live approved guide, checkout/refund evidence | review exact merchant sales page and approved partner creative when available | HOLD; no earning URL or purchase; Hypnosis Live second reserved position unchanged | Mind / Commerce |
| Revenue | qualified human -> independently settled order | no auditable joined cohort | existing #820 7/30 day methodology, not a new tracking system | unknown until deduped settled revenue less fees/refunds and qualified denominator | Commerce / Claude / Praxxis |

Current authenticated settings: newsletter enabled, full content, auto new-post email OFF; No.1 not resent. No additional newsletter approved; #2935 was opted out and must not be backfilled. Detailed Stats Subscribers read is disabled; no permission changes or private subscriber data published. Native preview ability search yielded no available operation. A targeted approval and welcome search did not establish named email rights or receipt; no mailbox content in public repo. Guide lookups did not locate the intended slugs; public external fetch inconclusive. No independently verified merchant payout. No net revenue metric asserted. Public source article and both source notes fetched on Dec 4:
https://finalvestige.com/2026/11/23/utsuro-bune-1803-archives-manuscripts/
https://www.city.kuki.lg.jp/miryoku/rekishi_bunkazai/rekishi_dayori/1011909.html
https://prtimes.jp/main/html/rd/p/000000041.000136832.html
https://wordpress.com/support/newsletter-settings/
https://wordpress.com/support/newsletter/email-appearance/
https://wordpress.com/support/subscribers/
https://www.ftc.gov/business-guidance/resources/can-spam-act-compliance-guide-business
https://zen12.com/about
https://zen12.com/getstarted
https://hypnosislive.com/self-growth/be-more-centered
https://hypnosislive.com/faq
Seller pages are marketing, not independent evidence of efficacy or email-channel permission; exact SKU terms and FAQ differ, no checkout tested. Legal placeholders remain blocked; business postal address and functioning opt-out required for commercial email. #175 original 4:2 plan unchanged; #49 frozen. Prior copy approval gate applies to all website environments. No sends, account creation, subscriber modifications, CMS, production, spending, social or affiliate activity. No independent three-assistant ACK proven; #3090 shared relay only.

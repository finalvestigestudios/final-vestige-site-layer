# FV Newsroom V1 — isolated review candidate

**Not installed or deployed.** The Site Layer release process and QD exact-SHA approval remain mandatory. This is a standalone plugin candidate under newsroom/v1, not a change to the production runtime. No paid APIs, external publishing, automatic image copying, newsletter sends, or tracking changes.

## Objective
Build an editorially independent news destination at /news/ with responsive image-led cards, eight topic desks, chronological articles, real publication dates, source links, original contribution, and image-level provenance. Investigations remain the evergreen archive. News is time-sensitive, not a cloned feed.

## Sprint 4 (2026-11-28)
- Added a private research response importer and explicit JSON response contract to downloadable source packets. Bounded plain text and claim/image schemas, exact lead key and primary URL binding, draft-specific permissions, nonce, protected metadata, no HTML or extra publish fields. Stores unverified proposals only; does not overwrite editorial article content, apply images, attest rights, set reviewer fields, call AI services or publish.
- WordPress UI integration: draft editor links to import screen; saved response is escaped for display. All release flags remain unchanged.
- Native PHP ran 16/16 offline cases on a reconstructed validator excerpt; source readback matched 2609 characters and FNV-1a e67c3fe0 (non-cryptographic comparison), Git blob 18c3dc8a46c89fb7a9643c514480d43fa68dd5cf. The new CLI regression runner is committed for repeatability but its full-module invocation was not witnessed. No WordPress integration, permissions, persistence or external model tests.
- WordPress staging listing returned a plan/hosting eligibility error; no staging site could be confirmed or created. Use an approved local/container WordPress fixture or isolated non-production deployment path, then exact-SHA review. No plan purchase or production modification.
- Next: verify sources through WordPress runtime; connect a controlled AI relay to the research packet interface; validate editorial review, rights clearance, article render and private metadata boundaries. Image retrieval and live publication remain pending. 

## Sprint 3 (2026-11-28)
- Eight RSS source candidates (three added: USGS National, NTSB press, NTSB reports) and five official manual watch pages (National Archives, AARO, Smithsonian), collectively representing all eight desks. Official links checked, actual feed parsing not witnessed. HTML pages are not automatically collected.
- Private source-title triage: freshness, keyword relevance, baseline and routine-content penalty. It is not demand, popularity, or credibility measurement. Downloadable evidence-first research packets and nonce-protected draft creation; no external LLM invocation, no automatic writing, and no publication.
- Added required claim ledger, original contribution, reporting type and image context fields. Old approvals cannot cover newly required fields. Image rights still need actual item-level clearance.
- Added real latest headline strip, reporting labels and desk-specific article grids; no fake breaking/trending or seed content. Existing archive hides articles whose approval is invalid; single-page, REST and feed surfaces remain mandatory privacy/invalidation tests. Portal rendering uses several bounded queries; measure query cost and cache behavior.
- Source registry PHP syntax and 10/10 offline contract checks executed in local PHP. Exact tested Git blobs: sources.php 6db59dac64bc169ba79adcda5b19061755e56435 and test_sources.php f8234d1e9fb86557b8983d543531fa89a21048b8; both matched connector readback/update. Test container direct raw.githubusercontent.com download failed DNS; copies were reconstructed from connector content and matched Git blob hashes before/after execution. No integration tests, new editorial module or portal runtime tests witnessed.
- Current blockers: live feed tests, source terms, access control and approval/invalidation testing, private draft creation/recovery tests, editorial model connection, automatic page adapters, real imagery, consent-approved conversion integrations, staging deployment and QD exact-SHA approval. No runtime activated.

## Sprint 2 (2026-11-28)
- Five RSS endpoint candidates: NASA News Releases, NOAA, MIT Research, MIT Anthropology, MIT Neuroscience. Published directories verified; actual WordPress feed parsing and rights checks pending.
- Source deduplication strips campaign parameters only; source health, backoff and atomic option-lock candidate integrated. Interrupted workers require a controlled stale-lock investigation.
- Separate saved-draft review and exact-data fingerprint; attachment binary replacement, permissions and concurrent/REST writes require staging tests. No future scheduling allowed. Publication locked by default.
- Opt-in NewsArticle JSON-LD and rolling two-day news sitemap. Existing SEO schema, canonical tags, author metadata and indexability must be validated; no search-console submission performed.
- Opt-in public revision-only endpoint and one-minute visible-tab polling. No auto-reload, no draft metadata in the endpoint, failures back off. Cache and page-change behavior require end-to-end staging tests.
- Prior sprint reported eight PHP and five simulated-browser tests passing; execution receipts were not independently available during sprint 3. Treat those historical results as unverified; the sprint 3 source check above is independently witnessed. No full WordPress runtime or browser integration test performed.

## Included in sprint 1 (historical)
- WordPress custom post type and taxonomy, native archive and pagination.
- Scoped responsive archive design, image slots and evidence section on article pages.
- First-party NASA discovery adapter, admin-only bounded lead queue, age and URL validation, source health, and five-minute WP-Cron interval. Discovery disabled unless FV_NEWS_DISCOVERY_ENABLED is explicitly true. WP-Cron is not a guaranteed clock; use an approved server scheduler and measure latency.
- Draft-first review metadata and basic publish checks for source, image, alt, reviewer and desk. The checks are NOT a substitute for editorial review, were not content-hash-bound in sprint 1, and still need REST/block-editor, scheduled-post, concurrent update and permission tests before use.
- No fake sample articles or invented dates.

## Editorial workflow
Detect source lead -> classify FV relevance -> verify primary record and independent corroboration where necessary -> author original reporting and historical context -> item-level image rights review -> actual reviewer approval -> publish -> monitor corrections -> link related investigation -> offer existing consent-verified Dispatch signup. Label news, analysis, research/preprint, developing and disputed claims. Never report a press release as independently verified fact without checking.

## Expansion sources (candidate, not configured or tested)
NASA feed directory https://www.nasa.gov/rss-feeds/
USGS https://www.usgs.gov/news/news-releases/national-news-releases
NOAA https://www.noaa.gov/rss-feeds
ESA https://www.esa.int/Applications/Observing_the_Earth/FutureEO/RSS_feeds
Smithsonian https://www.si.edu/newsdesk
National Archives https://www.archives.gov/press
Add NTSB, CSB, universities, archaeology institutes, journals, official UAP reports, Crossref and museum feeds after endpoint, usage terms and update validation. No RSS image reuse presumed licensed.

## Launch milestones
1. Verify no existing /news/ route conflicts; confirm canonical host, permalink rules, theme integration and exact standards URL. Install only in staging after exact-SHA approval.
2. PHP lint and full WordPress integration suite: editor/REST, source feed failover, timezone/age, dedupe, pagination, public privacy, no published item without human review, rollback, edit invalidation, no global effects. Verify that the chosen installation supports plugin activation.
3. Expand adapters and source health/queue triage; build exact-content reviewer approval and robust locked ingestion. Confirm feed-level terms and real timestamps. Add refresh signaling only when published content actually changes.
4. Implement validated NewsArticle markup or extend existing SEO plugin (no duplicate JSON-LD), canonical URLs, author identity, image size variants, original publication vs update dates, Open Graph, XML news sitemap with two-day window, Google Search Console checks and indexing policy. See https://developers.google.com/search/docs/appearance/structured-data/article and https://developers.google.com/search/docs/crawling-indexing/sitemaps/news-sitemap . These are requirements, not shipped functionality.
5. Real image-rights-cleared seed reports across desks; staging desktop/mobile rendering, accessibility, performance and rights audit. No fictitious news. Then release navigation link, verify signed-out destinations.
6. Coordinate Claude/Grok/Praxxis through existing relay; no competing video pipeline. Track qualified human news sessions, returning readers, confirmed subscriber conversions, attributed settled net revenue. Daily performance review.

## Reliability
Target collection 5 minutes (not a guarantee); publication as quickly as verification permits. Never claim live or breaking unless timestamps and facts support it. On feed outage retain last valid leads and show internal error; never invent content. Queue is limited to 150 recent links; no original news report is created automatically. Review concurrency and update semantics before production.

## Staging acceptance gates
1. Verify route availability, plugin deployment architecture, existing SEO plugin conflicts and public vs private behavior.
2. Exercise every configured feed using WordPress HTTP client; test slow feeds, duplicate links, seven-day limit, malformed items, lock and recovery; review terms and image rights separately.
3. Test saved-draft approval, capability boundaries, invalidation, REST and classic/block editor write order, publication transition, edit handling, scheduled posts, and single/archive/feed privacy. Keep publication disabled until passed.
4. Validate sitemap XML and original publication time, structured data uniqueness, image dimensions, indexing configuration and author identity; submit only after public release.
5. Test revision endpoint and mobile/desktop archive; verify no stale-cache loop, load impact and accessible interaction.
6. Remove or package test-only files outside the public plugin installation. No test fixture or mock is production code.
7. Seed real verified stories, clear images, connect existing conversion path and navigation, and verify rollback before release.

## Release status
Candidate only. Only the sprint 3 source registry checks are independently witnessed here. No WordPress integration tests. No public site changes, production merges, route creation, menu updates, feed activation or news publishing.

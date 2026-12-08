# NK Visual
Work package: WP-04. Frozen WP-00A design; approved product scope.
## Scope
Poster, product photography, thumbnail, free image, reference editing, 1–4 variants, aspect ratios, remove BG/upscale when supported.
## Workflow
Prompt/reference; quality/ratio/count; quote; approve; async generate; preview; refine; export PNG/JPEG/WEBP; "send to Motion" action gated behind Motion feature flag (enabled in WP-06).
## Dependencies
WP-01 Core, WP-02 Gateway, assets, capability registry.
## Implementation contract
Use canonical DATABASE, BUSINESS_RULES, SECURITY and AI_ENGINE contracts. Validate inputs and ownership server-side; expose clear empty/loading/error states; persist outputs and audit events; no duplicate service logic. Return actionable validation errors and preserve successful prior versions. Do not introduce unapproved features.
## Acceptance tests
Real image bytes, reference ownership, failed variant recovery, original preserved, "send to Motion" hidden/blocked while Motion flag is off; overlay feasibility separately deferred. Record evidence in STATUS; stop at gate G04.

# NK Motion
Work package: WP-06. Frozen WP-00A design; approved product scope.
## Scope
Text/image-to-video, camera motion, 5/10s and ratios where supported, MP4.
## Workflow
Prompt/reference; duration/ratio; quote; queue; status; preview; regenerate; export.
## Dependencies
Gateway, assets, provider video capability.
## Implementation contract
Use canonical DATABASE, BUSINESS_RULES, SECURITY and AI_ENGINE where relevant. Validate inputs and ownership server-side; expose clear empty/loading/error states; persist outputs and audit events; no duplicate service logic. Return actionable validation errors and preserve successful prior versions. Do not introduce unapproved features.
## Acceptance tests
Playable MP4, reload-safe status, ambiguous timeout reconciliation; trim/audio/merge conditional. Include negative authorization and failure cases, actual export inspection where applicable, and owner UAT. Record evidence in STATUS; stop at gate.

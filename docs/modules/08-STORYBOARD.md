# NK Story
Work package: WP-07. Frozen WP-00A design; approved product scope.
## Scope
Scene cards, dialogue/voiceover text, on-screen text, visual/camera direction, reference consistency, PDF/ZIP export.
## Workflow
Brief/duration; editable ordered scenes; generate individual keyframe; animate selected scene; export PDF/ZIP.
## Dependencies
WP-03 Copy, WP-04 Visual, WP-06 Motion, assets; owner/architect PDF export engine selection required before WP-07 implementation.
## Implementation contract
Use canonical DATABASE, BUSINESS_RULES, SECURITY and AI_ENGINE contracts. Validate scene order, duration and ownership server-side (composite workspace FKs for keyframe/video assets); expose clear empty/loading/error states; persist outputs and audit events; preserve prior versions.
## Acceptance tests
Scene order/duration validation, individual regeneration, real keyframe/video, verified PDF/ZIP export; visual consistency best effort. Record evidence in STATUS; stop at gate G07.

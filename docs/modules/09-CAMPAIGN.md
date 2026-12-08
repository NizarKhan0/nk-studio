# NK Campaign
Work package: WP-08. Frozen WP-00A design; approved product scope.
## Scope
Strategy, creative direction, deliverable quantities, 7/14/30-day calendar, controlled production.
## Workflow
Brief; strategy; editable plan; select deliverables; quote; approve; dependency jobs; review/retry; ZIP.
## Dependencies
All studio services, wallet, jobs.
## Implementation contract
Use canonical DATABASE, BUSINESS_RULES, SECURITY and AI_ENGINE where relevant. Validate inputs and ownership server-side; expose clear empty/loading/error states; persist outputs and audit events; no duplicate service logic. Return actionable validation errors and preserve successful prior versions. Do not introduce unapproved features.
## Acceptance tests
No unselected output, approved budget, partial failure retains assets, retry only failed items; no auto-posting. Include negative authorization and failure cases, actual export inspection where applicable, and owner UAT. Record evidence in STATUS; stop at gate.

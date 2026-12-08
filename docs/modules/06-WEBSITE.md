# NK Web
Work package: WP-05. Frozen WP-00A design; approved product scope.
## Scope
Frontend landing page, responsive interactive isolated preview, natural language refinement, safe-path HTML/CSS/JS ZIP export.
## Workflow
Brief business/style/colors/language/sections; quote; approve; generate files; validate; preview in opaque `srcdoc` sandbox locally (separate preview origin in production); refine; export HTML/CSS/JS ZIP.
## Dependencies
WP-01 Core, WP-02 Gateway, assets, isolated preview sandbox (see SECURITY).
## Implementation contract
Use canonical DATABASE, BUSINESS_RULES, SECURITY and AI_ENGINE contracts. Enforce `sandbox="allow-scripts"` (without `allow-same-origin`, `allow-forms`, `allow-top-navigation`, `allow-popups`) and strict CSP; reject backend/auth/database code generation; escape ZIP paths. Expose clear empty/loading/error states; persist outputs and audit events; preserve prior versions.
## Acceptance tests
Real responsive clickable page, ZIP safe paths open independently, malicious script cannot access app cookies/session/origin; no backend/auth/database generation. Record evidence in STATUS; stop at gate G05.

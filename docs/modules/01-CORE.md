# Core workspace
Work package: WP-01. Frozen WP-00A design; approved product scope.
## Scope
Login, invite-only auth (public registration & user self-deletion disabled; CLI owner bootstrap without default credentials; invited users require email verification), personal workspaces, projects, brand kits, private assets, immutable versions, Quick Create (manual notes, briefs and reference uploads only at G01), config-based feature flags (`config/features.php`, all studios off), dedicated local MySQL test profile, CI PHP 8.4/Node 24 alignment, audit events.
## Workflow
Bootstrap owner or redeem invitation and verify email; create or skip project; Quick Create manual note/brief or upload reference into My Creations; link/unlink project or brand kit; restore version freely; authorized download; reference-checked delete.
## Dependencies
Laravel 13.45 / Livewire 4 / Flux / Fortify scaffold, Policies, composite workspace FKs, private filesystem (`storage/app/private`), `AssetService` / workspace services.
## Implementation contract
Use canonical DATABASE, BUSINESS_RULES, SECURITY and ARCHITECTURE contracts. Validate MIME via `finfo` magic bytes (reject SVG/HTML/JS/executables), authorize every action/download server-side, expose clear empty/loading/error states, persist outputs and audit events, and avoid duplicate service logic. Return actionable validation errors and preserve successful prior versions. Do not introduce unapproved features.
## Acceptance tests
Two-user IDOR denial across workspaces/projects/brand kits/assets/versions/downloads/audits, public signup and self-deletion blocked, CLI owner bootstrap and verified-email invite expiry/reuse/revocation, Quick Create without project, shared asset survives unlink, invalid/SVG/executable upload rejected, restore preserves original, studios gated off via `config/features.php`. Verify schema constraints on dedicated local MySQL 8.2. Record evidence in STATUS; stop at gate G01.

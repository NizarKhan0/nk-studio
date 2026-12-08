# Release acceptance matrix
| Gate | Required observable evidence |
|---|---|
| G01 | Two synthetic users cannot access each other's workspaces, projects, brand kits, assets, versions, downloads or audit trails; public signup and self-deletion blocked; CLI owner bootstrap (no default creds) and email-verified invite redemption work; Quick Create (manual notes, briefs, reference uploads) saves to My Creations; shared asset survives unlink; invalid/SVG/executable upload rejected; version restore preserves original; studios gated off via `config/features.php` |
| G02 | Real authorized provider call (`.env` creds), valid quote & replay rejection, MySQL concurrent wallet reserve/settle (`SELECT ... FOR UPDATE`), `CHECK` constraint verified, duplicate callback settles once, short submit/reconcile jobs recover `unknown` state, micro-USD cost vs. integer credit separation, workspace isolation on `generations`/`quotes` |
| G03 | BM/English/Manglish chat and copy, bounded Copilot text allowance enforced, paid studio actions blocked until explicit quote approval, Copilot respects studio feature flags, cross-user memory isolation and deletion invalidates summaries |
| G04 | Real image bytes, reference ownership verified, failed variant recovery, immutable versions preserved, download and reuse ("send to Motion" gated until WP-06) |
| G05 | Responsive clickable isolated preview (`srcdoc` opaque sandbox + strict CSP), safe-path ZIP opens independently, malicious script cannot access app cookies/session |
| G06 | Real playable MP4, reload-safe async status, ambiguous timeout reconciliation without duplicate spend |
| G07 | Editable ordered scenes, actual keyframe and animation, individual retry, PDF/ZIP export (after PDF engine selection) |
| G08 | Approved campaign plan, selected deliverables only, DAG dependency handling, partial failure retains assets, retry failed items only, ZIP export |
| G09 | Invite-only user lifecycle, audited wallet adjustments with reason, workspace quotas, restricted admin (zero private content browsing), actual vs. estimated cost report |
| G10 | Full regression on MySQL, security/UX UAT, backup restore drill, live integration evidence and owner acceptance |
| G11 | Deployment/runbook/user docs match actual code; release candidate approved |
Every gate requires evidence, limitations and owner sign-off; mocks alone cannot satisfy real-output gates. No production activation implied.

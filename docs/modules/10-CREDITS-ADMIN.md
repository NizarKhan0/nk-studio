# Credits and admin
Work package: WP-02 foundation / WP-09 completion. Frozen WP-00A design; approved product scope.
## Scope
Wallet, integer credit ledger, micro-USD provider cost ledger, owner mode, model/pricing enablement config (server `.env` provider API keys only for V1.0 — no raw secrets in DB/UI), invitations, `workspace_limits`/quotas & Copilot text allowance, reports, feature-flag administration (extending WP-01 `config/features.php`), audit log.
## Workflow
Owner/admin configures quotas, pricing and model availability; admin credit adjustment with mandatory reason; user quote/reserve/settle; reconcile and report actual vs. estimated micro-USD spend.
## Dependencies
WP-01 Core, WP-02 Gateway/wallet/limits foundation, Policies.
## Implementation contract
Use canonical DATABASE, BUSINESS_RULES, SECURITY and AI_ENGINE contracts. Enforce strict admin boundary (zero unrestricted browsing of users' private workspaces/assets/conversations/memories); require reason/actor on every adjustment; keep user self-deletion disabled/restricted; preserve financial/audit history.
## Acceptance tests
MySQL concurrent spend, duplicate settlement, audited adjustment, restricted admin denied private user content, invite expiry/revocation, actual vs. estimated micro-USD cost report. Record evidence in STATUS; stop at gate G09.

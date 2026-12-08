# AI gateway
Work package: WP-02. Frozen WP-00A design; approved product scope.
## Scope
Provider adapters (server `.env` credentials only for V1.0), capability/price registry, bounded quotes (`input_hash`, `max_output_tokens`, unique `generations.quote_id`), `database` queue with `after_commit = true`, short submit/reconcile jobs, SSRF-safe durable output download, wallet/ledger (integer credits + MySQL `CHECK` constraints), micro-USD `cost_entries`, `workspace_limits` (including bounded Copilot text allowance foundation).
## Workflow
Validate capability; quote; approve (or check bounded text allowance); lock wallet & reserve atomically; commit & dispatch `SubmitGenerationJob`; poll/webhook via `ReconcileGenerationJob`; durably store verified output; settle actual credits & record micro-USD cost idempotently.
## Dependencies
WP-01 Core, dedicated local MySQL 8.2 for concurrency/lock tests, owner-authorized provider test credentials (`.env`) and micro-budget.
## Implementation contract
Use canonical DATABASE, BUSINESS_RULES, SECURITY, ARCHITECTURE and AI_ENGINE contracts. Never blindly retry `unknown` submissions; never silently fall back to higher-cost models; persist redacted metadata and audit events; no duplicate service logic. Do not introduce unapproved features.
## Acceptance tests
Real authorized provider call, quote replay rejection, MySQL concurrent wallet reserve/settle (`SELECT ... FOR UPDATE`), `CHECK` constraint verification, duplicate callback/submission idempotency, `unknown` timeout reconciliation, SSRF rejection on provider media fetches, budget/allowance caps, cross-user isolation on quotes/generations. Record evidence in STATUS; stop at gate G02.

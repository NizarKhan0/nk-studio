# Shared AI engine — WP-00A frozen contract
## Providers, credentials & registry
- Proposed primary providers: Gemini (text/vision) and Fal.ai (image/video); OpenRouter optional. Exact model IDs, capabilities, webhook signatures, live prices and test budget remain unverified until WP-02.
- Provider API credentials come from server `.env` only for V1.0 (never stored in DB, jobs, logs or client responses).
- Registry (`providers`, `ai_models`, `model_prices`) records modality, reference support, aspect ratios, durations, quality tier, price version (`unit_cost_micro_usd`, `currency`, `credit_rate`), availability and adapter key. Route by capability, then tier and cost; manual override allows eligible models only; reject unsupported parameters instead of silently ignoring them.

## Quotes, text allowance & credit accounting
- `Quote` binds `model_id`, `model_price_id`, immutable parameters, `input_hash`, `max_output_tokens` (mandatory for variable-token LLM calls so `max_credits` is strictly bounded), `max_credits` (integer), `estimated_cost_micro_usd` (integer micro-USD), and `expires_at`.
- **Approval model:** Conversational Copilot chat turns within a workspace's configured `text_allowance_credits` cap may auto-approve while still reserving/settling credits and enforcing backend limits. All paid generation outside that allowance (Copy, Visual, Web, Motion, Story, Campaign, or over-cap chat) requires explicit user quote approval.
- `generations.quote_id` is unique (prevents quote replay) and `(workspace_id, idempotency_key)` is unique (prevents double submission).
- Reserve `max_credits` atomically before dispatch; settle actual credits from verified provider usage on `succeeded` (releasing any unused remainder); release full reservation on `failed`/`cancelled` per `BR07`. Record actual or estimated provider spend in micro-USD in `cost_entries` separately from integer user credits (`BR06`).

## State machine, queue jobs & unknown-status recovery
- States: `quoted -> reserved -> queued -> submitting -> submitted -> running -> succeeded | failed | cancelled`; `unknown` / `reconciling` for ambiguous provider outcomes.
- Database queue runs with `after_commit = true`. Split execution into two short-lived jobs so `retry_after` never causes duplicate provider billing:
  1. `SubmitGenerationJob`: acquires row lock, verifies `queued` state, transitions to `submitting`, invokes `ProviderAdapter::submit()` once, persists `provider_request_id` (`submitted`), or marks `unknown` on timeout/ambiguous network error. **Never auto-retry `unknown` submissions blindly.**
  2. `ReconcileGenerationJob` (triggered by 1-minute scheduler, delayed poll, or signature-verified webhook): polls `ProviderAdapter::status()` for `submitted`/`running`/`unknown` records, schedules `next_reconcile_at` with bounded attempts/backoff, downloads generated media via SSRF-safe HTTP client with checksum/MIME validation to private storage **before** marking `succeeded`, then settles wallet and records `cost_entries` idempotently.
- Fallback only within approved capability and `max_credits`; otherwise re-quote. Persist redacted provider metadata; no fake progress percentages; bound retries, timeouts, concurrency and storage.

## Context & action safety
- Context builder selects authorized workspace/brand/project/memory/assets and recent chat summary (invalidated immediately when memory is edited/deleted); caps tokens; treats uploaded content and web output as untrusted data.
- Validate structured Copilot action proposals against strict schemas, respect `config/features.php` studio flags, and enforce server-side authorization and quote approval. Never allow a model to execute arbitrary code or SQL.

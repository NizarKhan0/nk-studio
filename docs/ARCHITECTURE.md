# Architecture — WP-00A frozen baseline
Stack: Laravel 13.45 / PHP 8.4 / Livewire 4 / Flux UI / Alpine / Tailwind v4 / Vite Plus / Node 24 / MySQL 8.2 (dedicated local dev/test DBs) / database queue (`after_commit = true`) / scheduler / private filesystem; Laragon local; PHPUnit 12, Pint, Larastan (level 7). Planned CI (`.github/workflows/tests.yml`) aligns to PHP 8.4 and Node 24 in WP-01. Modular monolith using normal Laravel namespaces; no modular framework, Redis, GPU, microservices or vector DB initially.

```mermaid
flowchart TD
 UI["Chat and six studios (Livewire 4 + Flux)"] --> S[Application services]
 S --> W[Workspace and assets]
 S --> G[AI gateway]
 S --> L[Wallet and cost ledger]
 G --> Q["Database queue (after_commit)"]
 Q --> P[Provider adapters]
 P --> A["Gemini / Fal / optional OpenRouter"]
 Q --> W
 Q --> L
```

## Boundaries & invariants
- Controllers and Livewire components validate input and authorize via Policies; application services own workflows and transactions; provider adapters translate typed DTOs; jobs carry record IDs only (never secrets); policies enforce workspace ownership at HTTP and job execution time.
- Campaign invokes internal studio application services directly, never HTTP requests to its own UI.
- Feature flags are config-driven (`config/features.php`), keeping all studios and unfinished cross-studio actions disabled until each gate is accepted (DB/admin controls added in WP-09).
- Store generated binaries in private storage (`storage/app/private`) and metadata in MySQL. Website previews render in an opaque `srcdoc` sandbox locally and on a dedicated preview origin in production; see [SECURITY.md](SECURITY.md). Queue reconciliation runs independently via scheduler/webhooks; no production topology assumed.

## Typed service contracts & transaction boundaries
- `AssetService` (WP-01):
  - `uploadReference(Workspace $ws, UploadedFile $file, AssetMeta $meta, User $actor): Asset` — validates magic-byte MIME/size, writes random private key + SHA-256, creates `Asset` + v1 `AssetVersion` and sets `current_version_id` in one transaction.
  - `createManualAsset(Workspace $ws, ManualAssetData $data, User $actor): Asset` — saves manual note/brief to My Creations as immutable v1.
  - `createVersion(Asset $asset, VersionPayload $payload, ?Generation $gen = null): AssetVersion` — appends monotonic `version_no` (`parent_version_id` same-asset) and updates `current_version_id` atomically.
  - `restoreVersion(Asset $asset, AssetVersion $version, User $actor): Asset` — verifies same-asset/workspace ownership and moves `current_version_id` without modifying originals or charging AI credits.
  - `linkToProject(Project $project, Asset $asset, ?string $role = null): void` / `unlinkFromProject(Project $project, Asset $asset): void` — enforces same workspace; unlinking never deletes shared assets.
  - `deleteAsset(Asset $asset, User $actor): void` — enforces reference checks (`BR12`) and preserves financial/audit history.
  - `streamDownload(AssetVersion $version, User $actor): StreamedResponse` — policy-authorized stream with `X-Content-Type-Options: nosniff` and sanitized filename.
- `WalletService` (WP-02):
  - `reserve(Workspace $ws, Quote $quote, string $eventKey): CreditEntry`
  - `settle(Generation $gen, int $actualCredits, string $eventKey): CreditEntry`
  - `release(Generation $gen, string $eventKey): CreditEntry`
  - `adjust(Workspace $ws, int $deltaCredits, string $reason, User $actor, string $eventKey): CreditEntry`
  - Every mutation locks `wallets` via `SELECT ... FOR UPDATE`, validates non-negative balances, updates balances, and inserts an idempotent `credit_entries` row (`event_key` unique) in one DB transaction.
- `GenerationService` (WP-02):
  - `quote(Workspace $ws, QuoteRequest $req): Quote` — validates capability/parameters, computes bounded `max_credits` and `estimated_cost_micro_usd`, snapshots `model_price_id` and `input_hash`.
  - `approve(Quote $quote, User $actor): Quote` — validates ownership, expiry, and `pending` state.
  - `submit(Quote $quote, string $idempotencyKey, User $actor): Generation` — in one transaction locks wallet/quote, checks quota/allowance, consumes `quote` (`generations.quote_id` unique), calls `WalletService::reserve()`, creates `Generation` (`queued`), and dispatches `SubmitGenerationJob` strictly `afterCommit`.
  - `reconcile(Generation $gen): Generation` — polls/verifies provider state, durably stores verified output before marking `succeeded`, records micro-USD `cost_entries`, and settles/releases wallet idempotently.
- `ProviderAdapter` (WP-02):
  - `submit(ProviderSubmitRequest $req): ProviderSubmissionResult`
  - `status(string $providerReference): ProviderStatusResult`
  - `cancel(string $providerReference): bool` (capability-dependent).

# Logical data model — WP-00A frozen schema contract
All private records are scoped by `workspace_id`; one personal workspace per user initially. Migrations execute per authorized WP on dedicated isolated MySQL 8.2 databases (never owner data). Use InnoDB foreign keys, UTC timestamps, and indexed ownership/status columns.
- **Money & credits:** User credits use signed/unsigned `BIGINT` smallest integer units. Provider costs use `BIGINT` micro-USD (`1 USD = 1,000,000` micro-units) plus ISO `currency` code. Never use floats.
- **Deletion policy:** Preserve financial and audit history (`ON DELETE RESTRICT` on ledger/cost FKs; user self-deletion disabled in WP-01).

| Table | Key fields & enforced constraints | WP |
|---|---|---|
| `users` | `id`, `name`, `email` unique, `email_verified_at`, `password`, `role` (`owner\|admin\|user`), `status` (`active\|suspended`) | 01 |
| `workspaces` | `id`, `owner_id` FK `users`, `type` (`personal`), `name`, `status` (`active\|suspended`), `UNIQUE(owner_id, type)` | 01 |
| `invitations` | `id`, `email`, `token_hash` unique, `role`, `invited_by` FK `users`, `expires_at`, `redeemed_at`, `redeemed_by_user_id` nullable FK, `revoked_at` | 01 |
| `brand_kits` | `id`, `workspace_id` FK `workspaces`, `name`, JSON `identity`/`voice`/`facts`, `UNIQUE(id, workspace_id)` | 01 |
| `projects` | `id`, `workspace_id` FK `workspaces`, `brand_kit_id` nullable, composite FK `(brand_kit_id, workspace_id) -> brand_kits(id, workspace_id)`, `name`, `objective`, `status`, `UNIQUE(id, workspace_id)` | 01 |
| `assets` | `id`, `workspace_id` FK `workspaces`, `type`, `source` (`manual\|upload\|generated`), `title`, `current_version_id` nullable, `status`, `UNIQUE(id, workspace_id)`, composite FK `(current_version_id, id) -> asset_versions(id, asset_id)` (`ON DELETE RESTRICT`) | 01 |
| `asset_versions` | `id`, `asset_id` FK `assets`, `workspace_id` FK `workspaces`, `parent_version_id` nullable, `version_no`, `storage_disk`, `storage_key`, `original_filename`, `mime_type`, `size_bytes`, `checksum_sha256`, `generation_id` nullable (`ON DELETE RESTRICT`), JSON `metadata`, `UNIQUE(asset_id, version_no)`, `UNIQUE(id, asset_id)`, composite FKs `(asset_id, workspace_id) -> assets(id, workspace_id)` and `(parent_version_id, asset_id) -> asset_versions(id, asset_id)` | 01 (gen FK 02) |
| `project_assets` | `workspace_id`, `project_id`, `asset_id`, `reference_role`, `UNIQUE(project_id, asset_id)`, composite FKs `(project_id, workspace_id)` and `(asset_id, workspace_id)` | 01 |
| `brand_assets` | `workspace_id`, `brand_kit_id`, `asset_id`, `reference_role`, `UNIQUE(brand_kit_id, asset_id)`, composite FKs `(brand_kit_id, workspace_id)` and `(asset_id, workspace_id)` | 01 |
| `audit_events` | `id`, `workspace_id` nullable, `actor_user_id` nullable, `action`, `target_type`, `target_id`, redacted JSON `metadata`, `ip_address`, `created_at` (append-only) | 01 |
| `providers`, `ai_models`, `model_prices` | `adapter_key` (no API secrets in DB for V1.0 — server `.env` only), capabilities JSON, `active`, versioned `unit_cost_micro_usd`, `currency`, `credit_rate`, `effective_from` | 02 |
| `workspace_limits` | `workspace_id` unique FK, daily/monthly credit caps, `text_allowance_credits`, `text_allowance_period`, max concurrency, max storage bytes | 02 / 09 |
| `quotes` | `id`, `workspace_id`, `model_id`, `model_price_id`, immutable JSON `parameters`, `input_hash`, `max_output_tokens` nullable, `estimated_credits`, `max_credits`, `estimated_cost_micro_usd`, `currency`, `status` (`pending\|approved\|consumed\|expired\|cancelled`), `approved_by`, `approved_at`, `expires_at` | 02 |
| `generations` | `id`, `workspace_id`, `studio`, `model_id`, `quote_id` **UNIQUE** FK `quotes`, `idempotency_key`, `UNIQUE(workspace_id, idempotency_key)`, `status`, JSON `input_snapshot`, `reserved_credits`, `settled_credits`, `provider_request_id`, `reconciliation_attempts`, `next_reconcile_at`, `output_asset_id` nullable, `error_code`, redacted `error_message` | 02 |
| `generation_attempts` | `id`, `generation_id` FK `generations`, `provider_id`, `attempt_no`, `UNIQUE(generation_id, attempt_no)`, `provider_reference`, `UNIQUE(provider_id, provider_reference)` (nullable), `state`, `cost_micro_usd`, `currency` | 02 |
| `wallets` | `id`, `workspace_id` unique FK `workspaces`, `available_credits` (`BIGINT`), `reserved_credits` (`BIGINT`), `CHECK (available_credits >= 0 AND reserved_credits >= 0)` | 02 |
| `credit_entries` | `id`, `wallet_id` FK `wallets` (`RESTRICT`), `generation_id` nullable FK `generations` (`RESTRICT`), `entry_type` (`topup\|reserve\|settle\|release\|adjustment\|refund`), `event_key` unique, signed `available_delta`, signed `reserved_delta`, `reason`, `actor_user_id`, `created_at` | 02 |
| `cost_entries` | `id`, `generation_id` FK `generations` (`RESTRICT`), `attempt_id` nullable FK, `amount_micro_usd` (`BIGINT`), `currency`, `is_estimated` boolean, `external_event_id` unique nullable, `created_at` | 02 |
| `conversations`, `messages` | `workspace_id`, nullable `project_id` with composite FK `(project_id, workspace_id)`, `role`, `content`, `summary_invalidated_at`, timestamps | 03 |
| `memories` | `workspace_id`, `scope` (`workspace\|brand_kit\|project`), `scope_id`, `value`, `source`, `status` (service-verified ownership; edits/deletes invalidate summaries) | 03 |
| `storyboards`, `scenes` | `workspace_id`, `order` unique per storyboard, `duration`, `script`, `keyframe_asset_id` & `video_asset_id` (nullable composite workspace FKs), references | 07 |
| `campaigns`, `campaign_tasks`, `campaign_task_dependencies` | `workspace_id`, plan version, approved `quote_id`, task output refs, status, normalized dependency links with composite workspace FKs (cycle-checked in service) | 08 |
| `jobs`, `failed_jobs` | Laravel database queue infrastructure | 01 |

Feature flags use `config/features.php` for WP-01–WP-08; optional DB override table may be added in WP-09 if owner approves runtime admin toggles.

## Invariants
- Cross-workspace links are forbidden both by Policies/services and by MySQL composite FKs `(child_id, workspace_id)`.
- `assets.current_version_id` is nullable during initial creation, populated in the same transaction as v1, and constrained to a version belonging to the same `asset_id`. `asset_versions` are immutable; restore updates `current_version_id` only.
- Lock `wallets` and `workspace_limits` with `SELECT ... FOR UPDATE` in one transaction; append `credit_entries` and update wallet balances atomically; verify ledger sums reconcile to balances.
- `generations.quote_id` unique prevents quote replay; `credit_entries.event_key` unique and `cost_entries.external_event_id` unique prevent double settlement.
- Deleting a project removes `project_assets` links only, never shared assets. Purge unreferenced assets only after reference checks (`BR12`) and approved retention rules; never cascade financial or audit history.
- Index `(workspace_id, status, created_at)`, `(status, next_reconcile_at)`, and `(provider_id, provider_reference)`. Validate schema constraints and concurrency on dedicated MySQL 8.2 before gate acceptance.

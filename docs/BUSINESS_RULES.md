# Canonical business rules
BR01 Every private object belongs to one workspace; no cross-user access (enforced by policies and composite DB FKs).
BR02 Project and brand optional; Quick Create auto-saves in My Creations (at G01: manual notes, briefs and reference uploads; AI studio creation activates progressively per gate).
BR03 Original versions immutable; restore updates `current_version_id` free of new AI charges; brand changes do not rewrite old output.
BR04 Paid generation requires an approved quote, except conversational Copilot chat within a workspace's bounded `text_allowance_credits` cap; enforce backend limits even for owner.
BR05 Reserve `max_credits` before dispatch (`after_commit = true`); settle/release exactly once; no negative available or reserved balance; reconcile `unknown` provider state before any retry.
BR06 Store actual/estimated provider cost in integer micro-USD (`cost_entries`) separately from integer user credits (`credit_entries`); never float; unknown cost marked estimated/pending, never zero by assumption.
BR07 Proposed failure policy: release unused reservation, no charge for unusable failed output unless separately approved disclosed policy; provider losses still recorded. Commercial policy pending.
BR08 Campaign approval binds plan version and max spend; changes requiring more spend need new approval; retain successful items.
BR09 No silent expensive fallback; no automatic external publication.
BR10 Admin adjustments append reason/actor ledger; user self-deletion disabled/restricted; financial and audit history survive asset deletion.
BR11 Product claims, testimonials and research must be supplied or verified; never invent facts.
BR12 Shared assets survive project unlink; deletion checks references and requires confirmation.

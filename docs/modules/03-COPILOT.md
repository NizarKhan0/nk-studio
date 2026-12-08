# NK Copilot
Work package: WP-03. Frozen WP-00A design; approved product scope.
## Scope
Chat, authorized context builder, editable creative memory (edits/deletes invalidate summaries), bounded Copilot text allowance for chat turns, flag-aware structured studio action proposals (only proposing studios enabled in `config/features.php`).
## Workflow
Select authorized context; answer within bounded text allowance or propose validated studio action; require explicit quote approval for paid generation outside allowance; invoke studio service.
## Dependencies
WP-01 Core, WP-02 Gateway/limits, conversations/memory tables.
## Implementation contract
Use canonical DATABASE, BUSINESS_RULES, SECURITY and AI_ENGINE contracts. Validate inputs, structured action schemas and ownership server-side; treat uploads/history as untrusted data; expose clear empty/loading/error states; persist outputs and audit events; no duplicate service logic. Do not introduce unapproved features.
## Acceptance tests
BM/English/Manglish modes, bounded text allowance enforced, paid studio action blocked until explicit approval, disabled studios cannot be invoked, cross-user memory isolation, memory edit/delete invalidates summaries, prompt injection cannot bypass approval or ownership. Record evidence in STATUS; stop at gate G03.

# Progressive roadmap
| WP | Deliverable | Key dependencies | Gate |
|---|---|---|---|
| 00 / 00A | Review PRD/design, verify existing Laravel 13 scaffold/runtime, freeze corrected blueprint | Approved discovery D01–D12 | Chief Architect & owner freeze acceptance |
| 01 | Core workspace, auth lockdown (no public signup/self-delete, CLI owner bootstrap, verified invites), MySQL test profile, CI PHP 8.4/Node 24 alignment, `config/features.php` | WP-00A freeze | G01 |
| 02 | AI Gateway, wallet/ledger/cost/limits foundation, `after_commit` submit/reconcile jobs, `.env` provider credentials | WP-01, owner-authorized test keys & budget | G02 |
| 03 | NK Copilot (bounded text allowance + flag-aware action proposals) and NK Copy | WP-01, WP-02 | G03 / personal alpha |
| 04 | NK Visual ("send to Motion" gated behind WP-06 flag) | WP-01, WP-02 | G04 |
| 05 | NK Web (isolated `srcdoc` sandbox locally; separate preview origin design for prod) | WP-01, WP-02 | G05 / alpha 2 |
| 06 | NK Motion | WP-01, WP-02 | G06 |
| 07 | NK Story (PDF export engine chosen before WP-07 start) | WP-03, WP-04, WP-06 | G07 |
| 08 | NK Campaign (DAG dependency runner invoking internal studio services) | WP-03–WP-07, wallet | G08 / personal edition |
| 09 | Admin operations, invite management, quotas, reports, optional DB feature-flag overrides & beta readiness | WP-01–WP-08 | G09 |
| 10 | Integration, security audit, MySQL restore drill & UAT | WP-09 | G10 |
| 11 | Documentation alignment & release candidate handover | WP-10 | G11 / release candidate |

Sequential gates; config-based feature flags (`config/features.php`) keep unfinished studios and cross-studio actions disabled until accepted. Wallet, limits and isolation foundations ship in WP-01/WP-02, not WP-09. Owner can use accepted features in an authorized environment. No timeline estimate until WP-02 provider verification. Public SaaS/payments remain a separate release.

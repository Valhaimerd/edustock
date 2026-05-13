# EduStock Next Fix Batches

## Final Submission Evidence Batch

- Pending: generate final SQL dump at `docs/database/sql-dumps/edustock.sql`.
- Pending: install PostgreSQL client tools, add `pg_dump`/`psql` to PATH, or set `PG_DUMP_PATH`; Laravel can connect through `pdo_pgsql`, but command-line PostgreSQL tools are not currently on PATH.
- Pending: capture all screenshots listed in `docs/submissions/SCREENSHOT_CHECKLIST.md` into `screenshots/` and `docs/screenshots/`.
- Pending: produce `docs/user-manual.pdf` from final screenshots and role-based instructions.
- Prepared: final 10-slide presentation outline under `presentation/`.
- Add the live demo URL or an explicit placeholder/value in README and final submission materials.
- Completed: final verification commands were run and summarized in `docs/codex/FINAL_COMMAND_OUTPUTS.md`.

## Completed Local Readiness

- Database setup works: `EduStock` exists and `php artisan migrate:fresh --seed` passed.
- Storage link is created; `php artisan storage:link` reports the `public/storage` link already exists.
- Automated checks recently passed after Combined Batch 2: `php artisan route:list` showed 134 routes, `php artisan test` passed with 126 tests and 578 assertions, and `npm run build` passed.
- Combined Batch 3 verification also passed: 13 migrations ran, 134 routes, 126 tests and 578 assertions, and Vite build passed.
- Demo accounts are seeded and documented.
- Gmail SMTP infrastructure exists: `.env` SMTP configuration, admin `/admin/test-mail`, and `php artisan edustock:mail-test`.

## Authentication/RBAC Polish Batch

- Completed in Combined Batch 1: explicit remember-me test, suspended-login denial proof, profile avatar validation proof, global MFA enforcement through `security.mfa_enforced`, and admin user CSV import/export with duplicate detection and audit logging.

## Inventory/Borrowing Polish Batch

- Completed in Combined Batch 1: reusable audit trail panel on priority detail screens, current-password re-entry for prioritized sensitive item/user actions, modal-based item/bulk/user warnings, and seeded overdue/damaged/lost demo examples.

## Audit/Notifications Evidence Batch

- Implemented in Combined Batch 2: `/admin/test-mail`, `php artisan edustock:mail-test`, notification SSE heartbeat/reconnect behavior, EventSource fallback documentation, notification bell proof, suspicious dashboard/audit indicators, and `php artisan edustock:alerts:test-email`.
- Remaining manual evidence: run single-recipient mail proofs and capture browser/inbox screenshots without exposing the Gmail App Password.

## Reports/PDF/Import/Export Polish Batch

- Completed: report center for User Activity, Transaction Summary, Audit Trail, System Usage, Inventory Summary, and Borrowing Summary.
- Completed: report CSV, Excel, and PDF downloads with generated report/export evidence.
- Completed: saved report favorites and report schedule evidence records.
- Completed: inventory CSV import template, validation preview, duplicate detection, commit counts, failed-row error report, audit log, and notification evidence.
- Remaining optional polish: custom dynamic report builder beyond fixed report types.
- Implemented in Combined Batch 2: background scheduled report execution and email delivery through `php artisan edustock:reports:send-scheduled`.
- Remaining optional polish: Excel import path; CSV is the completed demo path.
- Implemented in Combined Batch 2: direct email-PDF action from report previews.

## Dashboard/UX/Data Controls Polish Batch

- Completed in Combined Batch 1: active-now/performance/failed-action dashboard metrics, practical column-specific search and localStorage column visibility controls, client-side inline validation/loading/unsaved-change helpers, and `docs/submissions/UI_UX_EVIDENCE_GUIDE.md`.
- Remaining: capture the actual desktop, mobile, accessibility, and cross-browser screenshots/evidence for the final presentation.

## Backup/Settings/Security Polish Batch

- Implemented in Combined Batch 2: backup destination evidence statuses, backup success/failure mail evidence docs, dedicated backup schedule controls, `edustock:backup database --notify` compatibility, HTTPS/security checklist, and HSTS secure-request test.
- Remaining manual evidence: capture backup success/failure inbox screenshots after Gmail SMTP proof.
- API key management is documented as not applicable for the current web-only implementation unless a live API/token surface is added.

## Testing/Documentation Refresh Batch

- Update stale audit/readiness docs after each final run, especially route count, storage link status, SMTP status, SQL dump status, and final screenshot/manual status.
- Convert Mermaid ERD and architecture diagrams into images if required by the instructor.
- Update README with final live demo URL and SQL dump proof.
- Add manual QA sign-off notes to `docs/codex/FINAL_QA_CHECKLIST.md`.
- Record final command outputs after all remaining deliverables are complete.

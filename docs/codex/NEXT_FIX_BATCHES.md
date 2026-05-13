# EduStock Next Fix Batches

## Final Submission Evidence Batch

- Generate final SQL dump at `docs/database/sql-dumps/edustock.sql`.
- Install PostgreSQL client tools, add `pg_dump`/`psql` to PATH, or set `PG_DUMP_PATH`; Laravel can connect through `pdo_pgsql`, but command-line PostgreSQL tools are not currently on PATH.
- Capture all screenshots listed in `docs/submissions/SCREENSHOT_CHECKLIST.md` into `screenshots/`.
- Produce `docs/user-manual.pdf` from final screenshots and role-based instructions.
- Create the final 10-slide presentation under `presentation/`.
- Add the live demo URL or an explicit placeholder/value in README and final submission materials.
- Run final verification commands and record outputs after screenshots and dump generation.

## Completed Local Readiness

- Database setup works: `EduStock` exists and `php artisan migrate:fresh --seed` passed.
- Storage link is created; verify only after moving machines or rebuilding the project.
- Automated checks recently passed: `php artisan route:list` showed 128 routes, `php artisan test` passed with 108 tests and 447 assertions, and `npm run build` passed.
- Demo accounts are seeded and documented.
- Gmail SMTP infrastructure exists: `.env` SMTP configuration, admin `/admin/test-mail`, and `php artisan edustock:mail-test`.

## Authentication/RBAC Polish Batch

- Add explicit remember-me feature test.
- Add suspended-login and profile avatar validation proof if not already covered during manual QA.
- Add effective site setting behavior for global MFA enforcement if the setting is intended to control login policy.
- Add bulk user import/export routes, or explicitly document bulk user import/export as deferred.

## Inventory/Borrowing Polish Batch

- Add audit trail panels consistently on item/request/detail screens.
- Add password re-entry for sensitive destructive actions.
- Improve cascade warning modals beyond native `confirm()`.
- Prepare screenshot-ready examples for overdue, damaged, and lost flows.

## Audit/Notifications Evidence Batch

- Run `php artisan edustock:mail-test` and capture received email proof without exposing the Gmail App Password.
- Visit `/admin/test-mail` as an administrator and capture browser/inbox proof.
- Confirm live SSE behavior in browser and capture notification bell/unread badge evidence.
- Add visual suspicious-activity indicators on dashboard or log views if time permits.
- Capture email delivery proof for warning and critical alerts.

## Reports/PDF/Import/Export Polish Batch

- Completed: report center for User Activity, Transaction Summary, Audit Trail, System Usage, Inventory Summary, and Borrowing Summary.
- Completed: report CSV, Excel, and PDF downloads with generated report/export evidence.
- Completed: saved report favorites and report schedule evidence records.
- Completed: inventory CSV import template, validation preview, duplicate detection, commit counts, failed-row error report, audit log, and notification evidence.
- Remaining optional polish: custom dynamic report builder beyond fixed report types.
- Remaining optional polish: background scheduled report execution and email delivery.
- Remaining optional polish: Excel import path; CSV is the completed demo path.
- Remaining optional polish: direct email-PDF action.

## Dashboard/UX/Data Controls Polish Batch

- Add active-now/performance metrics to dashboard if time permits.
- Add column visibility and true column-specific search.
- Add client-side inline validation, loading states, skeleton screens, and unsaved-leave confirmation where practical.
- Capture accessibility, mobile, and cross-browser evidence for the final presentation.

## Backup/Settings/Security Polish Batch

- Add real or demo-configured cloud/external backup destination evidence if required.
- Capture backup success/failure email evidence after Gmail SMTP is proven.
- Add dedicated backup schedule controls only if settings fields are not enough for demonstration.
- Add production HTTPS/secure-cookie deployment checklist and verify HSTS behavior under HTTPS.
- Add API key management only if API settings are expected to be live; otherwise document as not applicable.

## Testing/Documentation Refresh Batch

- Update stale audit/readiness docs after each final run, especially route count, storage link status, SMTP status, SQL dump status, and final screenshot/manual status.
- Convert Mermaid ERD and architecture diagrams into images if required by the instructor.
- Update README with final live demo URL and SQL dump proof.
- Add manual QA sign-off notes to `docs/codex/FINAL_QA_CHECKLIST.md`.
- Record final command outputs after all remaining deliverables are complete.

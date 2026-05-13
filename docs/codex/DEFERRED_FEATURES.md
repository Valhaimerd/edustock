# Deferred Features

## Current Status

Combined Batch 1 did not defer its planned core polish items. Combined Batch 2 completed the safe email/SSE/report/backup/security evidence paths and kept optional high-risk polish deferred.

- User CSV import/export is implemented for the admin user module.
- Global MFA enforcement is connected to the `security.mfa_enforced` setting.
- Sensitive item/user destructive actions require current-password re-entry.
- Audit trail panels, overdue/damaged/lost demo data, dashboard metrics, and practical table/form UX controls are implemented.
- Warning/critical alert email proof command is implemented.
- Scheduled report email execution is implemented through `php artisan edustock:reports:send-scheduled`.
- Direct report PDF email action is implemented.
- Backup `--notify` command compatibility, backup schedule controls, destination status evidence, and security deployment checklist are implemented.

## Remaining Optional Follow-Ups

- Full dynamic report builder beyond the fixed report types.
- Excel inventory import path. CSV remains the completed demo import path.
- Real cloud backup provider integration.
- API key management is not applicable to the current web-only implementation unless a live API/token surface is added.
- Final screenshot capture, user manual PDF, SQL dump, slide deck, and live demo URL.

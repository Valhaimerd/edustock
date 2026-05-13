# Backup Email Evidence Guide

EduStock sends backup success/failure notifications to admins and can send a mail summary to the configured backup recipient.

## Safety Rules

- Do not screenshot `.env`, Gmail App Passwords, SMTP settings, or backup credentials.
- Only capture the backup page, command result, inbox email, and audit/notification evidence.
- Mask recipient addresses if required.

## Success Proof

1. Configure `backup.recipient_email` in Site Settings.
2. Run a file backup from `/admin/backups` or:

```bash
php artisan edustock:backup files --notify
```

3. Capture the backup success record, inbox email, notification center, and audit log `backup_succeeded`.

## Failure Proof

Database backup failure can be demonstrated safely when `pg_dump` is unavailable or misconfigured:

```bash
php artisan edustock:backup database --notify
```

Capture the failed backup record, safe error text, critical notification, and audit log `backup_failed`. Do not capture database passwords.

## Destination Evidence

Valid destination statuses are:

- `local`: actual protected local backup storage.
- `email`: local backup storage with email notification evidence.
- `cloud_configured_demo`: demo/configuration evidence only unless a real cloud disk is configured.
- `external_drive_demo`: demo/configuration evidence only unless a real external destination is configured.

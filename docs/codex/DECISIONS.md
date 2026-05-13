# EduStock Decisions

## DEC-001: PostgreSQL Is The Official Database

- Date: 2026-05-13
- Decision: EduStock will use PostgreSQL.
- Local database name: `EduStock`
- Local database user/owner: `postgres`
- Laravel connection: `DB_CONNECTION=pgsql`

### Rationale

The user explicitly selected PostgreSQL for this educational Laravel project. Some v2 guideline-aligned documents still mention MySQL or MariaDB as older baseline text. Those references are overridden for this implementation.

### Consequences

- All migrations must be PostgreSQL-compatible.
- Table names must be lowercase snake_case.
- Avoid MySQL-specific SQL, collations, unsigned assumptions, and dump commands.
- SQL dump deliverables should use PostgreSQL tooling such as `pg_dump`.
- Documentation must describe PostgreSQL as the official EduStock database.

## DEC-002: Tailwind CSS Is The Default Frontend Styling Choice

- Date: 2026-05-13
- Decision: Use Blade with Tailwind CSS unless a later implementation task records a strong reason to switch.

### Rationale

The fresh Laravel project already includes Vite and Tailwind CSS dependencies, making Tailwind the simplest configured frontend option.

### Consequences

- Future Blade views should use the existing Vite/Tailwind pipeline.
- Do not introduce Bootstrap unless the project later records a specific implementation reason.

## DEC-003: Server-Sent Events Are The Default Real-Time Notification Method

- Date: 2026-05-13
- Decision: Use Server-Sent Events for notification bell and warning updates by default.

### Rationale

The v2 specifications recommend SSE as the official real-time notification approach and allow AJAX polling only as fallback.

### Consequences

- Future notification design should include an SSE endpoint.
- AJAX polling must be documented if used as a fallback.

## DEC-004: Laravel Breeze Is The Authentication Foundation

- Date: 2026-05-13
- Decision: Use Laravel Breeze with Blade/Tailwind scaffolding for the first authentication foundation.
- Installed package: `laravel/breeze:^2.4`

### Rationale

The project had no authentication scaffold, and the EduStock specifications require secure login, password reset, profile management, and a Laravel-compatible path toward role-based access control.

### Consequences

- Breeze auth routes, controllers, requests, and views are present as the baseline.
- Later batches must extend this baseline with EduStock roles, permissions, account statuses, login logs, MFA/OTP, session controls, and audit behavior.

## DEC-005: PDF And Spreadsheet Packages Are Installed

- Date: 2026-05-13
- Decision: Install compatible packages for future report/PDF and Excel features.
- Installed packages:
  - `barryvdh/laravel-dompdf:^3.1`
  - `maatwebsite/excel:^3.1`

### Rationale

The v2 specifications require PDF, Excel, and CSV outputs. Both packages resolved and installed successfully on Laravel 12 in this environment.

### Consequences

- Future report batches may use dompdf for print-ready PDFs.
- Future import/export batches may use Maatwebsite Excel for `.xlsx` support and native Laravel/PHP code for CSV where simpler.

## DEC-006: Custom RBAC Is Used Instead Of Spatie Permissions

- Date: 2026-05-13
- Decision: EduStock uses the existing custom `roles`, `permissions`, `role_user`, and `permission_role` tables for RBAC.

### Rationale

The v2 database foundation already defines the required many-to-many RBAC schema and seeded role matrix. A package would duplicate that schema and add avoidable project complexity.

### Consequences

- Middleware checks use `User::hasRole()` and `User::hasPermission()`.
- Role and permission screens manage the EduStock tables directly.
- Future authorization work should continue using the custom schema unless a later decision explicitly replaces it.

## DEC-007: Educational Math CAPTCHA Placeholder

- Date: 2026-05-13
- Decision: Use a local math CAPTCHA challenge after repeated failed login attempts.

### Rationale

The specification requires a CAPTCHA trigger proof, but no production CAPTCHA provider was requested for this educational project.

### Consequences

- After repeated failed attempts, login requires a session-backed math answer.
- This proves the CAPTCHA workflow without adding external credentials or third-party service setup.
- A production CAPTCHA provider can replace this later if required.

## DEC-008: MFA Uses Hashed OTP Fields On Users

- Date: 2026-05-13
- Decision: Store MFA OTP state on `users` using `mfa_code_hash`, `mfa_expires_at`, and `mfa_attempt_count`.

### Rationale

The existing EduStock user schema already includes MFA fields. Adding one attempt counter keeps the implementation simple and PostgreSQL-compatible.

### Consequences

- OTP values are never stored in plaintext.
- Administrator MFA is mandatory by role; other users use `mfa_enabled`.
- OTP expiry is 10 minutes.

## DEC-009: Local MFA Mail Uses Laravel Mail Fallbacks

- Date: 2026-05-13
- Decision: Send MFA codes through Laravel mail so local development can use `MAIL_MAILER=log` or test mail fakes.

### Rationale

The project needs email OTP behavior without requiring production SMTP credentials during educational development.

### Consequences

- Local developers can inspect MFA codes through Laravel logs when configured with the log mailer.
- Production SMTP can be configured later without changing controller flow.

## DEC-010: Critical SMS Delivery Is Simulated

- Date: 2026-05-13
- Decision: EduStock stores simulated SMS evidence on critical notification records instead of integrating a real SMS provider.

### Rationale

The specification requires an SMS placeholder when real SMS is unavailable. No SMS provider credentials or vendor choice were supplied for this educational build.

### Consequences

- Critical notifications create in-app records, email/log delivery evidence, and `sms_simulated_at`.
- Notification metadata records `sms_simulated=true` and the simulated target.
- A production SMS integration can replace this later without changing the critical-alert workflow.

## DEC-011: SSE Primary With Polling Fallback

- Date: 2026-05-13
- Decision: The notification bell uses `/notifications/stream` as the primary real-time mechanism and falls back to periodic AJAX polling of `/notifications/unread-count`.

### Rationale

Server-Sent Events are the documented EduStock default, but local development servers and proxies may close long-lived responses.

### Consequences

- The SSE route remains the official real-time endpoint.
- If `EventSource` fails or is unavailable, the browser refreshes the unread notification payload every 30 seconds.

## DEC-012: Backup Destinations Use Protected Local Storage First

- Date: 2026-05-13
- Decision: EduStock implements protected local backup storage as the real destination and records cloud/external backup as a configurable placeholder unless a real disk/provider is configured.

### Rationale

The Batch 9 requirements mandate a working local protected destination and allow cloud/external to be simulated or represented by a configured disk when no provider is available. No cloud provider credentials or target were supplied.

### Consequences

- Backup files are written under Laravel's protected local disk and are downloadable only through authorized admin routes.
- Backup records store destination, size, checksum, trigger source, timestamps, and retention evidence.
- Cloud/external destination text can be changed in settings without changing the backup engine.

## DEC-013: PostgreSQL Dumps Depend On pg_dump Availability

- Date: 2026-05-13
- Decision: Database and full backups use PostgreSQL `pg_dump` when it is available on PATH or configured through `PG_DUMP_PATH`; otherwise the backup fails safely with a documented fallback command.

### Rationale

PostgreSQL SQL dumps should be produced by PostgreSQL client tooling for correctness. The local machine currently does not expose `pg_dump` on PATH.

### Consequences

- Failed database backups still create audit logs, admin notifications, and backup records with safe error messages.
- `docs/database/sql-dumps/README.md` documents the exact SQL dump command.
- `docs/database/sql-dumps/edustock.sql` must be generated after PostgreSQL client tools are installed or `PG_DUMP_PATH` is set.

## DEC-014: Gmail SMTP Uses A Local Google App Password

- Date: 2026-05-13
- Decision: EduStock can send real educational-demo email through Gmail SMTP when `.env` contains a Google App Password.

### Rationale

The project needs visible email proof for MFA, password reset, alerts, backup notices, and report-related mail without committing credentials to public files.

### Consequences

- Store the real Gmail address and Google App Password only in `.env`.
- Use a Google App Password, not the normal Gmail password.
- Remove spaces from the app password before saving it.
- Enable 2-Step Verification on the Gmail account before generating the app password.
- Do not commit `.env`, screenshots of `.env`, or command output that reveals credentials.
- If mail fails, run `php artisan optimize:clear` and verify `MAIL_*` settings.
- If Gmail rejects login, regenerate the app password.
- Admins can use `/admin/test-mail` or `php artisan edustock:mail-test` for SMTP verification.

## DEC-015: Global MFA Setting Extends Existing MFA Rules

- Date: 2026-05-13
- Decision: The `security.mfa_enforced` setting globally requires MFA for all users when enabled, while admin accounts and users with `mfa_enabled` remain MFA-required even when the global setting is disabled.

### Rationale

The security settings screen already exposes MFA enforcement, and the final defense needs the setting to control real login behavior.

### Consequences

- Admin MFA remains required by default.
- Borrower, staff, and auditor accounts are only globally forced through OTP when `security.mfa_enforced` is true or their user-level MFA flag is enabled.
- Tests use `Mail::fake()` and never expose OTP values or SMTP credentials.

## DEC-016: User Bulk Import/Export Uses CSV For Final Demo

- Date: 2026-05-13
- Decision: Admin user import/export is implemented as CSV with template, preview, duplicate detection, commit counts, error report, and audit/export logs.

### Rationale

CSV is sufficient for the documented minimum, avoids introducing another import surface, and matches the existing inventory import pattern.

### Consequences

- Exported user CSV excludes passwords, remember tokens, reset tokens, and mail secrets.
- Imported users receive random strong temporary passwords and password reset workflow.
- Duplicate email/username detection runs during preview and is checked again at commit time.

## DEC-017: Sensitive Destructive Actions Require Current Password

- Date: 2026-05-13
- Decision: Prioritized destructive or security-sensitive actions require current-password re-entry through a shared `SensitiveActionService`.

### Rationale

The security specification requires password re-entry for deletion/bulk warning flows, and a shared service keeps checks and warning audit logs consistent.

### Consequences

- Item soft delete, bulk item soft delete, user status/suspension, and force logout require the actor's current password.
- Wrong passwords are rejected with validation errors and warning audit logs.
- Entered passwords are never logged.

## DEC-018: Email Evidence Uses Single-Recipient Commands

- Date: 2026-05-13
- Decision: EduStock email evidence uses explicit single-recipient commands/routes for test mail, warning alerts, critical alerts, report PDFs, and backup notices.

### Rationale

The defense needs real inbox proof, but the Gmail App Password must remain private and mass mail should be avoided.

### Consequences

- `php artisan edustock:mail-test recipient@example.com` sends one test message.
- `php artisan edustock:alerts:test-email recipient@example.com --type=warning|critical` sends one alert proof message.
- Report PDF email actions validate one recipient from the UI; scheduled report delivery uses configured schedule recipients.
- Tests use `Mail::fake()` and do not expose OTPs or SMTP credentials.

## DEC-019: Fixed Reports Remain Canonical For Batch 2

- Date: 2026-05-13
- Decision: EduStock keeps the six fixed whitelisted report types as the canonical report builder for Batch 2 and adds scheduled delivery plus direct PDF email.

### Rationale

The fixed report paths are already tested and safe. A dynamic custom builder would require a larger query/field-selection UI and increases risk late in the submission cycle.

### Consequences

- `php artisan edustock:reports:send-scheduled` processes due schedules and emails generated PDFs.
- The report preview screen includes a direct Email PDF action.
- Dynamic custom report builder remains optional deferred polish.
- Excel inventory import remains deferred; CSV stays the completed demo import path.

## DEC-020: Backup Destination Status Is Evidence-Oriented Unless Real Storage Is Configured

- Date: 2026-05-13
- Decision: Backup destinations expose status values `local`, `email`, `cloud_configured_demo`, and `external_drive_demo`.

### Rationale

Local protected storage is the real implemented destination. Cloud/external credentials were not provided, so demo statuses must be honest evidence labels rather than claims of real upload.

### Consequences

- Backup records include destination status metadata.
- Backup settings show database, file, and full-system schedule controls for screenshots.
- `cloud_configured_demo` and `external_drive_demo` are documentation/demo states until a real provider is configured.
- `php artisan edustock:backup database --notify` is accepted for demo-script compatibility.

## DEC-021: API Key Management Is Not Applicable To Current Web Scope

- Date: 2026-05-13
- Decision: No new API key management UI or secret storage is added because the current application is a session-based Laravel web app without a live public API/token surface.

### Rationale

Adding API keys without a real API consumer would create unnecessary secret-management surface.

### Consequences

- Existing admin-only API rate-limit/docs settings remain.
- API key management is documented as not applicable unless a future API/token feature is added.

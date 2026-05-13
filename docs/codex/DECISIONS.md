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

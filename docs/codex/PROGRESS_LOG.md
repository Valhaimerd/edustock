# EduStock Progress Log

## 2026-05-13 - Documentation Preparation Batch

### Completed

- Inspected the fresh Laravel project structure.
- Confirmed Laravel 12, PHP 8.2 requirement, Vite, and Tailwind CSS dependencies.
- Confirmed `.env` already uses PostgreSQL with `DB_CONNECTION=pgsql`, `DB_DATABASE=EduStock`, and `DB_USERNAME=postgres`.
- Created or confirmed required documentation directories:
  - `docs/specs/docx`
  - `docs/specs/extracted`
  - `docs/codex`
  - `docs/database/erd`
  - `docs/database/sql-dumps`
  - `docs/screenshots`
  - `docs/submissions`
- Extracted the eight required v2 DOCX specifications into Markdown under `docs/specs/extracted/`.
- Created `docs/specs/CODEX_PROJECT_CONTEXT.md`.
- Created `docs/codex/PLAN_LOG.md`.
- Created `docs/codex/DECISIONS.md`.
- Updated `README.md` with the EduStock title and PostgreSQL database note.

### Extracted Documents

- `01_Project_Overview_EduStock_v2_Guideline_Aligned.docx` -> extracted successfully.
- `02_Software_Requirements_Specification_EduStock_v2_Guideline_Aligned.docx` -> extracted successfully.
- `03_Feature_Checklist_Acceptance_Criteria_EduStock_v2_Guideline_Aligned.docx` -> extracted successfully.
- `04_User_Roles_and_Permissions_Matrix_EduStock_v2_Guideline_Aligned.docx` -> extracted successfully.
- `07_Database_Design_ERD_and_Data_Dictionary_EduStock_v2_Guideline_Aligned.docx` -> extracted successfully.
- `09_Technical_Architecture_EduStock_v2_Guideline_Aligned.docx` -> extracted successfully.
- `14_Test_Plan_QA_Checklist_EduStock_v2_Guideline_Aligned.docx` -> extracted successfully.
- `18_EDUSTOCK_AI_CONTEXT_AND_SYSTEM_SPECIFICATION_v2_Guideline_Aligned.docx` -> extracted successfully.

### Not Done In This Batch

- No application features implemented.
- No migrations, models, controllers, policies, seeders, views, routes, middleware, services, packages, or auth scaffolding created.
- No database schema or SQL dump generated yet.
- No ERD image created yet.
- No screenshots or submission files created yet.

### Blockers

- None. All required DOCX source files were present and readable.

## 2026-05-13 - Laravel Foundation Batch

### Completed

- Extracted `16_README_Setup_Guide_EduStock_v2_Guideline_Aligned.docx` into `docs/specs/extracted/16_README_Setup_Guide_EduStock_v2_Guideline_Aligned.md`.
- Updated `.env` with `APP_NAME=EduStock` while preserving the existing local PostgreSQL password.
- Updated `.env.example` with PostgreSQL placeholders:
  - `DB_CONNECTION=pgsql`
  - `DB_HOST=127.0.0.1`
  - `DB_PORT=5432`
  - `DB_DATABASE=EduStock`
  - `DB_USERNAME=postgres`
  - `DB_PASSWORD=your_postgres_password`
- Confirmed `config/database.php` already supports `pgsql`; no MySQL-only assumptions were added.
- Installed Laravel Breeze with Blade/Tailwind scaffolding.
- Installed `barryvdh/laravel-dompdf` for future PDF output.
- Installed `maatwebsite/excel` for future Excel import/export support.
- Ran `npm install` and `npm run build`; the Vite production build completed successfully.
- Added EduStock foundation layout files and reusable Blade components:
  - `resources/views/layouts/app.blade.php`
  - `resources/views/layouts/auth.blade.php`
  - `resources/views/components/sidebar.blade.php`
  - `resources/views/components/topbar.blade.php`
  - `resources/views/components/status-badge.blade.php`
  - `resources/views/components/confirm-modal.blade.php`
- Added base authenticated placeholder routes for dashboard, admin, inventory, staff inventory, borrowing, reports, settings, and profile.
- Added placeholder controller folders and controllers for Admin, Inventory, Borrowing, Reports, and Settings.
- Added foundation service classes for Audit, Notification, Inventory, Borrowing, Report, and Backup services.

### Verification Results

- `php artisan about`: succeeded. It reports application name `EduStock`, Laravel `12.58.0`, PHP `8.2.12`, and database driver `pgsql`.
- `php artisan route:list`: succeeded. It shows `/`, `/dashboard`, Breeze auth/profile routes, `/admin`, `/inventory`, `/staff/inventory`, `/borrowing`, `/reports`, and `/settings`.
- `php artisan config:clear`: succeeded.
- `php artisan migrate:status`: connected far enough to report `Migration table not found`; migrations have not been run yet.

### Database Note

If the local PostgreSQL database is missing in another environment, create it with:

```powershell
psql -U postgres -c "CREATE DATABASE \"EduStock\" OWNER postgres;"
```

### Not Done In This Batch

- No EduStock RBAC schema, role seeders, inventory schema, borrowing workflow, audit log schema, report center, backup engine, or test accounts were implemented.
- The new controllers and services are placeholders only for the foundation architecture.

### Blockers

- No package installation blockers.
- `php artisan migrate:status` reports that the migrations table is not present because migrations have not been run in this batch.

## 2026-05-13 - PostgreSQL Database Foundation Batch

### Completed

- Extracted `10_Security_and_Authentication_Specification_EduStock_v2_Guideline_Aligned.docx` into `docs/specs/extracted/10_Security_and_Authentication_Specification_EduStock_v2_Guideline_Aligned.md`.
- Extended the Breeze-compatible `users` migration with EduStock security fields, including status, failed login count, lockout timestamp, MFA fields, avatar path, primary role code, and row version.
- Added PostgreSQL-compatible migrations for:
  - RBAC and session tracking: `roles`, `permissions`, `role_user`, `permission_role`, `user_sessions`.
  - Inventory: `categories`, `locations`, `items`, `item_images`, `stock_movements`.
  - Borrowing and returns: `borrow_requests`, `borrow_request_items`, `return_records`.
  - Notifications and logs: `notifications`, `notification_preferences`, `audit_logs`, `login_logs`, `access_logs`, `error_logs`.
  - Operations and settings: `import_batches`, `export_logs`, `report_configs`, `report_schedules`, `generated_reports`, `backups`, `settings`, `email_templates`.
- Used string status columns instead of database enums.
- Used PostgreSQL `jsonb` columns for audit diffs, metadata, report filters, setting values, export filters, and backup/report metadata.
- Added soft deletes to restorable business tables and row versions to `users`, `items`, and `borrow_requests`.
- Created Eloquent models and relationships for the database foundation entities.
- Updated `UserFactory` for the expanded user schema.
- Replaced the default demo seeder with structured EduStock seeders:
  - `RolePermissionSeeder`
  - `UserSeeder`
  - `InventorySeeder`
  - `BorrowingSeeder`
  - `SystemSettingsSeeder`
- Seeded four required test accounts with hashed `Password123!`:
  - `admin@edustock.local`
  - `staff@edustock.local`
  - `borrower@edustock.local`
  - `auditor@edustock.local`
- Seeded required categories, required locations, 20 inventory items, borrowing examples, notifications, audit/login/access logs, report settings, import/export records, backup record, and email template.
- Added `docs/database/sql-dumps/README.md` with the PostgreSQL `pg_dump` command.

### Verification Results

- `php artisan migrate:fresh --seed`: succeeded.
- Count check:

```json
{
    "roles": 4,
    "users": 4,
    "items": 20,
    "borrow_requests": 7
}
```

- Borrow request statuses seeded:

```text
approved, damaged_lost, overdue, pending, rejected, released, returned
```

- `php artisan migrate:status`: all EduStock migrations show `Ran`.
- `php artisan test`: passed, 25 tests and 61 assertions. The Breeze profile deletion test was aligned with EduStock's user soft-delete rule.

### PostgreSQL Dump Command

```powershell
pg_dump -U postgres -d "EduStock" > docs/database/sql-dumps/edustock.sql
```

### Not Done In This Batch

- No full RBAC middleware or policies were implemented.
- No full inventory, borrowing, dashboard, reporting, backup, or settings UI workflows were built.
- No SQL dump was generated yet; only the dump instructions were added.

### Blockers

- None. Migrations and seeders completed successfully against PostgreSQL.

## 2026-05-13 - Authentication, RBAC, Session, MFA, And Admin Users Batch

### Completed

- Customized Breeze login to accept email or username through the `login` field.
- Added strong password validation requiring at least 8 characters, uppercase, lowercase, number, and special character.
- Preserved Laravel token-based password reset and added audit records for reset requests and completions.
- Added `mfa_attempt_count` and `captcha_required_until` to `users`.
- Implemented account protection:
  - failed login logging in `login_logs`
  - CAPTCHA trigger after repeated failures
  - admin security notifications after 3 failed attempts
  - temporary account lock after 5 failed attempts
  - inactive/suspended/locked login blocking
- Implemented email OTP MFA:
  - required for Administrator role
  - optional through `mfa_enabled`
  - 6-digit OTP
  - hashed OTP storage
  - 10-minute expiry
  - max attempt counter
  - Laravel mail/log-compatible delivery
- Added custom RBAC middleware aliases:
  - `role`
  - `permission`
  - `active.user`
  - `session.timeout`
  - `track.session`
  - `mfa.verified`
- Added session tracking and force logout support using `user_sessions`.
- Added admin impersonation with visible banner and stop route.
- Added admin user management screens for listing, creating, viewing, editing, status changes, role assignment, password setup link, session viewing, force logout, and impersonation.
- Added admin role screens for listing, viewing, and updating role permissions.
- Extended profile management with username, phone, avatar upload, password change compatibility, and notification preferences.
- Expanded audit and notification services for structured security and user-management records.
- Added feature tests covering username login, admin MFA, CAPTCHA threshold, account lockout, RBAC denial audit, force logout, and profile notification preferences.

### Verification Results

- `php artisan route:list`: succeeded and listed the requested auth, MFA, admin users, admin roles, sessions, force logout, and impersonation routes.
- `php artisan migrate`: succeeded; `2026_05_13_000600_add_auth_security_fields_to_users_table` ran.
- `php artisan test`: passed, 32 tests and 88 assertions.
- Seeded account verification:

```json
{
    "admin": 1,
    "staff": 1,
    "borrower": 1,
    "auditor": 1,
    "roles": 4
}
```

- Password hash verification:

```json
{
    "admin_password_ok": true,
    "staff_password_ok": true
}
```

### Not Done In This Batch

- No full inventory, borrowing, reports, backups, or notification center UI workflows were built.
- CAPTCHA remains an educational local math challenge, not a production CAPTCHA provider.
- Real-time SSE notification delivery remains planned for a later notification batch.

### Blockers

- None. Routes, migration, tests, and seeded-account checks completed successfully.

## 2026-05-13 - Inventory Management Module Batch

### Completed

- Replaced the inventory placeholder with functional inventory routes and screens.
- Added a PostgreSQL-compatible additive migration for missing item detail fields:
  - `brand`
  - `model`
  - `serial_number`
  - `unit`
  - `purchase_date`
  - `purchase_cost`
- Added custom inventory policies for items, categories, locations, and stock movements.
- Added form requests for item CRUD, stock adjustments, bulk item actions, category CRUD, location CRUD, and item image upload.
- Implemented inventory controllers for:
  - items
  - categories
  - locations
  - stock movements
  - item images
- Expanded `InventoryService` to enforce inventory business rules:
  - quantity cannot become negative
  - availability is normalized from quantity and threshold
  - row-version optimistic locking blocks stale updates
  - stock movements are recorded
  - low-stock notifications are created for Administrator and Inventory Staff
  - audit records are created for inventory actions
- Extended `NotificationService` with role-targeted notification delivery.
- Added item list controls:
  - pagination 10/25/50/100
  - global search
  - category/location/status/condition/date filters
  - sortable columns
  - column visibility through `localStorage`
  - bulk export, soft delete, and status update
  - current-view CSV export
- Added item create/edit/detail/trash screens.
- Added category and location management screens with soft delete and restore.
- Added stock movement list and item stock adjustment screen.
- Added item image upload/delete support with validation and audit logs.
- Added form UX support:
  - required-field markers
  - server-side validation
  - browser validation attributes
  - submit loading state
  - unsaved form warning
  - localStorage draft autosave
  - accessible inline error components
- Added feature tests for role access, CRUD, validation, low-stock notifications, optimistic locking, stock movement math, image upload, restore, export, and category/location workflows.

### Verification Results

- `php artisan route:list`: succeeded and listed 75 routes, including:
  - `/inventory/items`
  - `/inventory/items/create`
  - `/inventory/items/{item}`
  - `/inventory/items/{item}/edit`
  - `/inventory/items/trash`
  - `/inventory/categories`
  - `/inventory/locations`
  - `/inventory/stock-movements`
  - `/inventory/items/{item}/stock-adjustment`
- `php artisan migrate`: succeeded; `2026_05_13_000700_add_inventory_detail_fields_to_items_table` ran, then subsequent migrate check reported nothing to migrate.
- `php artisan test`: passed, 42 tests and 137 assertions.
- Seeded inventory data check:

```json
{
    "items": 20,
    "categories": 5,
    "locations": 5,
    "stock_movements": 24
}
```

- Laravel development server started at:

```text
http://127.0.0.1:8000
```

### Notes And Limitations

- Extracted Markdown files for documents 08 and 11 were missing in this workspace. Implementation used the DOCX text read directly plus the already extracted core documents.
- The UI label `Quantity` maps to existing `items.quantity_available`; `quantity_total` remains available for later borrowing/reporting workflows.
- CSV export is implemented now. Excel/PDF inventory exports remain for the later import/export and reporting batches.
- Column visibility and draft autosave use `localStorage`, not a database draft table.
- Browser-level manual verification was not automated in this environment; seeded inventory was verified through database counts and feature tests.

### Blockers

- None. Routes, migration, tests, and seeded inventory checks completed successfully.

## 2026-05-13 - Batch 5 Borrowing And Return Workflow

### Implemented

- Added borrowing statuses `damaged`, `lost`, and `partially_returned`, with legacy `damaged_lost` normalization.
- Implemented borrower request creation, own request list/detail, and pending-request cancellation.
- Implemented staff/admin operational request list/detail plus approve, reject, release, and cancel actions.
- Implemented return processing screens and service handling for good, damaged, lost, incomplete, partial, and completed returns.
- Added admin/auditor borrowing report views for all, overdue, and damaged/lost records.
- Added `BorrowingService` transaction methods for submit, approve, reject, release, return, cancel, filtered queries, and overdue marking.
- Added borrowing policies for request ownership, operational actions, return processing, and read-only auditor access.
- Added form requests for all state-changing borrowing and return actions.
- Extended stock movement recording with reference type/id for borrowing traceability.
- Added scheduled `borrowing:mark-overdue` command and daily scheduler registration.
- Added feature tests in `tests/Feature/Borrowing/BorrowingWorkflowTest.php`.

### Verification Results

- `php artisan route:list`: succeeded and listed 93 routes, including required borrowing and returns routes.
- `php artisan test tests/Feature/Borrowing/BorrowingWorkflowTest.php`: passed, 9 tests and 58 assertions.
- `php artisan test`: passed, 51 tests and 195 assertions.
- `php artisan schedule:run`: succeeded; no scheduled commands were due at the run minute.
- `php artisan migrate`: succeeded; `2026_05_13_000800_normalize_borrowing_statuses` ran.

### Notes And Limitations

- Damaged/lost returns create accountability stock movements with unchanged available quantity because release already deducted stock.
- Borrowing release deducts available quantity immediately; no separate reservation model exists yet.
- Overdue checks are scheduled daily through Laravel's scheduler.

## 2026-05-13 - Batch 6 Audit Logs, Notifications, SSE, And Alerts

### Implemented

- Extended log and notification storage for `description`, `user_agent`, `archived_at`, error metadata/IP, email delivery evidence, and simulated SMS evidence.
- Expanded `AuditService` with:
  - `logAuthentication`
  - `logTransaction`
  - `logAccess`
  - `logError`
  - `logSecurity`
  - recursive sensitive-field redaction
- Added admin/auditor log viewers:
  - `/admin/audit-logs`
  - `/admin/login-logs`
  - `/admin/access-logs`
  - `/admin/error-logs`
  - CSV exports and audit detail view
- Added `edustock:logs:archive` command and daily schedule for 90-day archived marking.
- Expanded `NotificationService` with preference-aware in-app delivery, email evidence, critical alert delivery, unread count payloads, and simulated SMS metadata.
- Added topbar notification bell, unread badge, dropdown, notification center, mark-read, mark-all-read, delete, and filters.
- Added `/notifications/stream` SSE endpoint and `/notifications/unread-count` polling fallback.
- Replaced the static session warning with a countdown-driven warning.
- Added `WarningService` and `edustock:storage:check` for storage usage warnings.
- Added backup failure critical alert helper.
- Added feature tests for log viewers/archive/redaction, notification center/delivery, SSE, storage warning, backup critical alerts, and denied-access logging.
- Rebuilt Vite assets with `npm run build`.

### Verification Results

- `php artisan migrate`: succeeded; `2026_05_13_000900_extend_logs_and_notifications_for_batch6` ran.
- `php artisan route:list`: succeeded and listed 108 routes, including log, notification, and SSE routes.
- `php artisan edustock:logs:archive`: succeeded; archived counts were zero in the current local data set.
- `php artisan test`: passed, 64 tests and 251 assertions.
- `npm run build`: succeeded.

### Notes And Limitations

- Documents 06 and 11 are still absent from `docs/specs/extracted`; implementation used available project context plus specs 10 and 14.
- SMS delivery is simulated on critical notification records and documented in `DECISIONS.md`.
- SSE is primary; AJAX polling is documented and implemented as the browser fallback.
- Storage warning uses actual `storage_path()` size against configurable demo capacity settings because host disk capacity may vary.

## 2026-05-13 - Batch 7 Dashboard, Charts, System Health, And Admin Monitoring

### Implemented

- Replaced the placeholder dashboard with role-specific EduStock dashboards for admin, inventory staff, borrower, and auditor.
- Added `DashboardService` for role-scoped cards, Chart.js data, quick actions, recent activities, and system health payloads.
- Added `DashboardController`, `DashboardDataController`, and reused the same dashboard view for `/admin`.
- Added `/dashboard/data` JSON refresh endpoint with today, week, month, and custom date filters.
- Added Chart.js through Vite and dashboard JavaScript for chart rendering, refresh button behavior, loading state, cards, actions, health, and activity updates.
- Added dashboard cards for users, inventory, borrowing, low stock, overdue, damaged/lost, backups, storage, notifications, and open errors where role-appropriate.
- Added charts for user registrations, borrow/return trends, inventory status distribution, low stock by category, and audit module activity.
- Added system health display for database connectivity, storage usage, latest backup, failed jobs, error count, and server generation time.
- Added permission-aware quick actions and read-only auditor action filtering.
- Added reusable `x-table-controls` component for search, filters, row count, export hook, and column visibility controls.
- Added dashboard feature tests and system health tests.

### Verification Results

- `php artisan route:list`: succeeded and listed 109 routes, including `/dashboard`, `/dashboard/data`, and `/admin`.
- `php artisan test tests/Feature/Dashboard`: passed, 7 tests and 44 assertions.
- `php artisan test`: passed, 71 tests and 295 assertions.
- `npm run build`: succeeded with Chart.js bundled through Vite.

### Notes And Limitations

- Documents 08, 11, and 17 are still absent from `docs/specs/extracted`; implementation followed available project context plus existing Batch 5 and Batch 6 foundations.
- Backup Now and Import Items quick actions route to existing safe module pages until dedicated backup/import workflows are added.
- Dashboard storage usage is display-only and does not trigger alerts; warning creation remains owned by the warning command/service.

## 2026-05-13 - Batch 9 Backups, Settings, Maintenance, Security, And PostgreSQL Dump

### Implemented

- Added `/admin/backups` with manual database, files, and full backup actions, backup history, retention state display, verification action, and protected download route.
- Rebuilt `BackupService` to use protected local storage, `pg_dump`/`PG_DUMP_PATH` for PostgreSQL dumps, ZIP archives for uploads/full backups, SHA-256 checksums, size checks, audit logs, and admin/email notifications.
- Added `edustock:backup {database|files|full|verify}` and `edustock:backups:cleanup`.
- Added scheduler entries for weekly database backup at 2:00 AM, weekly Sunday file backup, monthly full backup, and daily retention cleanup.
- Extended backup records with `triggered_by` and `completed_at` while keeping compatibility with existing `finished_at`.
- Added `SettingsService`, full site settings UI, logo/favicon validation, SMTP placeholders, security/backup/notification/maintenance/API settings, and audit logging.
- Added `/admin/maintenance`, custom maintenance message/start/end settings, admin bypass, and a maintenance screen for non-admin users.
- Added security headers middleware, practical `throttle:100,1` route throttling, and `.env.example` secure cookie/backup/rate-limit/pg_dump guidance.
- Added PostgreSQL dump documentation at `docs/database/sql-dumps/README.md`.
- Added feature tests for backup UI/actions, authorization, command failure fallback, cleanup, settings sanitization, maintenance mode, and security headers.

### Verification Results

- `php artisan migrate`: succeeded; `2026_05_13_001000_extend_backups_for_batch9` ran.
- `php artisan route:list`: succeeded and listed 116 routes, including `/admin/backups`, `/admin/maintenance`, and settings update routes.
- `php artisan edustock:backup database`: ran and failed safely because `pg_dump` is unavailable on PATH; output included the fallback command.
- `php artisan edustock:backup verify`: succeeded and reported one invalid seeded demo backup record whose file is not present on disk.
- `php artisan test tests/Feature/Security/Batch9SystemControlsTest.php`: passed, 7 tests and 28 assertions.
- `php artisan test`: passed, 78 tests and 323 assertions.

### Notes And Limitations

- The extracted backup specification `13_Backup_and_Maintenance...` is absent from `docs/specs/extracted`; implementation followed the Batch 9 prompt plus available specs 10, 14, and 16.
- `docs/database/sql-dumps/edustock.sql` was not generated because `pg_dump` is unavailable locally. Use `pg_dump -U postgres -d "EduStock" > docs/database/sql-dumps/edustock.sql` after installing PostgreSQL client tools or setting `PG_DUMP_PATH`.
- Cloud/external backup destination is configurable and recorded as a simulated/configured disk placeholder unless a real disk/provider is supplied.

## 2026-05-13 - Combined Batch 1 Core System Polish

### Implemented

- Added explicit remember-me, suspended-login denial, global MFA setting, avatar validation, user import/export, password re-entry, audit panel, demo evidence, and dashboard metric tests.
- Connected `security.mfa_enforced` to `User::requiresMfa()` while preserving admin MFA by default and per-user MFA.
- Added admin-only user CSV export, import template, import preview, import commit, duplicate email/username detection, error report download, import/export audit logs, and import/export evidence records.
- Added `SensitiveActionService` and required current-password confirmation for item soft delete, bulk item soft delete, user status change/suspension, and force logout.
- Added reusable `x-audit-trail-panel` and surfaced recent audit entries on item, borrow request, return record, and user detail screens.
- Replaced priority native confirmation prompts with modal-based warnings that show affected item/user/selected-count context and current-password fields where required.
- Extended seeded borrowing evidence with explicit overdue, damaged, and lost examples and visible damaged/lost return badges.
- Added dashboard active-now, page-load estimate, server generation, failed action, and error metrics using lightweight queries.
- Added practical column-specific search and localStorage column visibility controls for inventory, users, staff borrowing, and audit logs.
- Added shared frontend helpers for inline validation, loading states, and unsaved-leave confirmation on prioritized long forms.
- Added `docs/submissions/UI_UX_EVIDENCE_GUIDE.md` and `docs/codex/DEFERRED_FEATURES.md`.

### Verification Results

- Focused tests passed for authentication, profile avatar validation, user import/export, inventory safety/audit panels, security password re-entry, and Batch 1 demo evidence.
- `php artisan optimize:clear`: succeeded.
- `php artisan migrate`: succeeded; nothing to migrate.
- `php artisan route:list`: succeeded and listed 133 routes, including admin user CSV import/export routes.
- `php artisan test`: passed, 119 tests and 533 assertions.
- `npm run build`: succeeded.

### Notes And Limitations

- No `.env` mail secrets were printed or committed; MFA tests use `Mail::fake()`.
- User import creates random strong temporary passwords and sends reset workflow; exports intentionally omit password fields.
- Accessibility, mobile, and cross-browser evidence still requires manual screenshot/check capture.

## 2026-05-13 - Combined Batch 2 Notifications, Reports, Backup, Settings, And Security Evidence

### Implemented

- Improved `/notifications/stream` with SSE retry metadata, heartbeat/reconnect behavior, and a test-safe single-response path.
- Added screenshot-ready notification bell evidence with unread badge, recent messages, severity badges, mark-all-read link, and EventSource fallback documentation.
- Added `php artisan edustock:alerts:test-email {recipient} --type=warning|critical` with validation, warning/critical audit evidence, and secret-safe output.
- Added `ReportDeliveryService`, `ReportPdfMail`, direct report Email PDF action, and `php artisan edustock:reports:send-scheduled` for due scheduled report PDF delivery.
- Added suspicious activity dashboard/audit-log evidence using warning/critical events and relevant security/backup actions.
- Added backup `--notify` command compatibility, backup destination evidence statuses, and backup schedule controls for database/files/full system schedules.
- Confirmed and tested security headers, including HSTS only on secure HTTPS requests.
- Added email, SSE, backup email, and security deployment evidence guides under `docs/submissions`.
- Updated decisions, deferred features, next batches, screenshot checklist, readiness report, and README with Batch 2 commands and limitations.

### Verification Results

- Targeted notification evidence tests passed: 10 tests and 45 assertions.
- Targeted report tests passed: 7 tests and 48 assertions.
- Targeted security/dashboard/log tests passed: 13 tests and 70 assertions.
- `php artisan optimize:clear`: succeeded.
- `php artisan route:list`: succeeded and listed 134 routes, including `reports/{type}/email/pdf`.
- `php artisan test`: passed, 126 tests and 578 assertions.
- `npm run build`: succeeded.
- `php artisan edustock:backup verify`: succeeded and reported the seeded demo database backup file is not present on disk, so the seeded record is invalid until a real backup file is generated.

### Notes And Limitations

- Real Gmail inbox proof still requires a single explicit recipient and manual screenshot capture; no SMTP secrets were printed or committed.
- Custom dynamic report builder and Excel inventory import remain optional deferred polish.
- Real cloud/external backup upload is not claimed unless a provider/disk is configured; demo statuses are clearly labeled.

## 2026-05-13 - Combined Batch 3 Final Submission Evidence And Documentation Refresh

### Implemented

- Checked PostgreSQL command-line tooling; `pg_dump` and `psql` are not on PATH.
- Confirmed `.env.example` keeps `PG_DUMP_PATH=` as a safe placeholder.
- Updated SQL dump README with PostgreSQL client install/PATH/`PG_DUMP_PATH` guidance and the exact `pg_dump` command.
- Ran `php artisan storage:link`; local `public/storage` junction already exists.
- Created final screenshot folder structure under `docs/screenshots/`.
- Refreshed `docs/submissions/SCREENSHOT_CHECKLIST.md` with the final evidence list and secret-safety warning.
- Added user manual finalization docs under `docs/user-manual/`; `docs/user-manual.pdf` remains pending actual screenshots.
- Added `presentation/EduStock_Final_Presentation_Outline.md` with the required 10-slide structure, placeholders, and notes.
- Added `docs/submissions/DIAGRAM_RENDERING_GUIDE.md` because no Mermaid renderer is available on PATH.
- Refreshed README, deliverables checklist, final QA checklist, and final command output summary.

### Verification Results

- `php artisan optimize:clear`: passed.
- `php artisan migrate:status`: passed; 13 migrations show `Ran`.
- `php artisan route:list`: passed and listed 134 routes.
- `php artisan test`: passed, 126 tests and 578 assertions.
- `npm run build`: passed.

### Notes And Limitations

- `docs/database/sql-dumps/edustock.sql` was not generated because `pg_dump` is unavailable on PATH.
- Real screenshots, inbox proof, final user manual PDF, final PPTX, rendered diagram PNGs, and live demo URL remain human/deployment actions.
- No mail app password, SMTP secret, database password, or OTP value was printed or added to documentation.

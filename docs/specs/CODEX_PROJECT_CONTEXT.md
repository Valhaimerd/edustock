# EduStock Project Context

## Source Of Truth

EduStock is defined by the v2 guideline-aligned specification documents in `docs/specs/docx/`. Extracted readable copies are stored in `docs/specs/extracted/` for planning and implementation reference.

If older text in the documents mentions MySQL or MariaDB, this project overrides that detail and uses PostgreSQL.

## System Scope

EduStock: A Web-Based School Inventory and Equipment Borrowing Management System is a Laravel web application for school inventory control, equipment borrowing, returns, reporting, audit logging, notifications, backups, settings, and administrative monitoring.

The system must support school staff and borrowers with centralized item records, searchable inventory tables, stock movement history, borrowing accountability, due dates, return conditions, low-stock warnings, and report evidence for final project submission.

Out of scope: payroll, payments, healthcare, e-commerce checkout, procurement accounting, attendance, and any module unrelated to school inventory and borrowing.

## Roles

- Administrator: full system control, including users, roles, permissions, settings, backups, audit logs, imports, exports, reports, and operational records.
- Inventory Staff: daily inventory and borrowing operations, including item management, stock movements, approvals, releases, returns, and operational reports.
- Borrower/User: self-service equipment borrower with access to available items, own requests, own history, own profile, and own notifications.
- Auditor/Viewer: read-only monitoring role for assigned dashboards, inventory records, reports, audit logs, and activity history.

## Mandatory Modules

- Authentication and session control: login, password reset, failed-login protection, account status checks, MFA/OTP where configured, login history, active sessions, force logout, and impersonation safeguards.
- RBAC and user management: seeded roles, module permissions, backend authorization, user status, profile/avatar, bulk import/export, and role assignment.
- Inventory management: categories, locations, items, item images, quantities, low-stock thresholds, item condition, item status, soft delete, restore, cascade warnings, optimistic locking, and stock movements.
- Borrowing and returns: request creation, approval, rejection, release, return processing, overdue detection, damaged/lost tagging, staff remarks, ownership rules, notifications, and logs.
- Dashboard: role-specific cards, charts, date filters, recent activity, quick actions, system health, backup status, error summaries, and AJAX refresh.
- Notifications and warnings: notification bell, unread count, mark-read/delete, preferences, in-app alerts, email alerts, simulated SMS log for critical alerts if needed, and SSE as the default real-time update method.
- Audit and logs: CRUD, auth, approval, rejection, release, return, import, export, backup, settings, access, errors, denied access, old/new values, IP/device metadata, filtering, archiving, and export.
- Import/export: CSV/Excel templates, validation preview, duplicate detection, progress, success/failure counts, failed-row error reports, and current-view exports.
- Reports and PDF: user activity, transaction summary, audit trail, system usage, inventory, low stock, borrowing, overdue, damaged/lost, stock movement, backup history, custom builder, favorite configurations, scheduled monthly reports, email reports, and professional PDF output.
- Backup and maintenance: weekly database backup, weekly file backup, monthly full backup, manual backup, destination display, integrity verification, retention display, storage warning, maintenance mode, and backup notifications.
- Settings: branding, SMTP/email, security policy, session timeout, MFA enforcement, backup schedule, notification defaults, maintenance message, API settings, and rate limits.

## PostgreSQL Database Decision

PostgreSQL is the official database for this implementation.

- `DB_CONNECTION=pgsql`
- `DB_DATABASE=EduStock`
- `DB_USERNAME=postgres`
- Table names must be lowercase snake_case.
- Migrations must be PostgreSQL-compatible.
- Avoid MySQL-specific column types, raw SQL, collations, enums, and dump commands unless converted for PostgreSQL.

The `.env` file already points to PostgreSQL for local educational development.

## Initial Data Model Direction

Use the v2 database document as the table source. Expected table groups include:

- Identity and RBAC: `users`, `roles`, `permissions`, `role_user`, `role_permission`, `user_sessions`, password reset and MFA/OTP records.
- Inventory: `categories`, `locations`, `items`, `item_images`, `stock_movements`.
- Borrowing and returns: `borrow_requests`, `borrow_request_items`, `return_records`.
- Logs: `audit_logs`, `login_logs`, `access_logs`, `error_logs`.
- Notifications: `notifications`, `notification_preferences`.
- Reports and outputs: `saved_report_configs`, `report_schedules`, `generated_reports`, `export_logs`.
- Import and backup: `import_batches`, `import_errors`, `backups`, `backup_destinations`.
- Settings and API documentation: `settings`, `api_tokens`, `api_documentation_entries`.

Prefer `return_records` over `returns` to avoid ambiguous or reserved naming.

## Package And Frontend Choices

- Framework: Laravel 12 with PHP 8.2+.
- Frontend: Blade with Tailwind CSS, because the fresh project already includes Vite and Tailwind dependencies.
- Charts: Chart.js or an equivalent lightweight chart library during dashboard/report implementation.
- PDF: choose a Laravel-compatible PDF package later, such as `barryvdh/laravel-dompdf`, when report PDFs are implemented.
- Import/export: choose `maatwebsite/excel` or a custom CSV service later, based on feature needs.
- RBAC: use policies/gates and either simple custom role/permission tables or Spatie Laravel Permission. The choice must be recorded before implementation.
- Real-time notifications: Server-Sent Events by default; AJAX polling only as documented fallback.
- Queues and scheduler: use Laravel database queue and scheduler for mail, imports, reports, backups, overdue checks, and log maintenance.

## Build Order

1. Project setup: confirm PostgreSQL connection, update environment examples, base layout, auth scaffold, role-specific navigation shell.
2. Identity and RBAC: roles, permissions, user status, profile/avatar, login history, session tracking, force logout, impersonation, and backend permission tests.
3. Inventory: categories, locations, items, images, stock movements, soft delete/restore, data table controls, low-stock rules, and optimistic locking.
4. Borrowing and returns: request, approval, rejection, release, return, overdue, damaged/lost handling, notifications, and borrowing history.
5. Audit and notifications: audit services, access/error logs, notification center, preferences, warning rules, and SSE stream.
6. Dashboard: role-specific cards, charts, recent activity, date filters, system health, backup status, and AJAX refresh.
7. Import/export: templates, validation preview, duplicate detection, progress display, error reports, filtered exports.
8. Reports/PDF: report center, custom builder, favorite configurations, generated files, scheduled reports, email delivery, PDF templates.
9. Backups/settings/security: manual and scheduled backups, retention display, integrity checks, maintenance mode, SMTP, security settings, rate limits, headers.
10. Final deliverables: ERD, SQL dump, API docs, technical documentation, user manual screenshots, presentation assets, seeded demo data, test accounts, and QA evidence.

## Testing Expectations

Tests and manual QA must prove:

- Unauthorized roles cannot access protected pages or actions through direct URLs.
- User status, lockout, OTP/MFA, session tracking, force logout, and impersonation behave as documented.
- Inventory CRUD creates stock movements, audit logs, notifications when applicable, and respects soft delete/restore and optimistic locking.
- Borrowing flows work from request through approval/rejection, release, return, overdue handling, and damaged/lost outcomes.
- Dashboards, notifications, warnings, and SSE updates work for the correct roles.
- Reports, exports, PDFs, scheduled reports, favorites, and email evidence are generated or logged.
- Backups create records, status updates, checksums/integrity evidence, notifications, and retention display.
- Final submission includes README, ERD, SQL dump, user manual screenshots, technical docs/API docs, slide deck, live demo URL, and test accounts.

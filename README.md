# EduStock

EduStock: A Web-Based School Inventory and Equipment Borrowing Management System.

## Problem And Solution

Schools that track inventory and borrowing through paper forms or spreadsheets often lose visibility into stock counts, borrower accountability, due dates, approvals, and audit history. EduStock solves this with a Laravel web application for role-based inventory control, equipment borrowing, returns, reports, notifications, audit logs, backups, settings, and final submission evidence.

## Tech Stack

- Backend: Laravel 12, PHP 8.2+
- Frontend: Blade, Tailwind CSS, Alpine.js, Vite
- Database: PostgreSQL
- Charts: Chart.js
- PDF: barryvdh/laravel-dompdf
- Import/export: maatwebsite/excel and CSV exports
- Queues/scheduler: Laravel database queue and scheduler
- Notifications: in-app notifications, mail/log delivery, Server-Sent Events route

## Requirements

- PHP 8.2 or newer with common Laravel extensions
- Composer
- Node.js 18+ and npm
- PostgreSQL 14+
- Git
- A Chromium-based browser for the demo; test one additional browser before defense

## Installation

```bash
git clone https://github.com/your-username/edustock.git
cd edustock
composer install
npm install
copy .env.example .env
php artisan key:generate
```

On macOS/Linux, use `cp .env.example .env` instead of `copy`.

## PostgreSQL Setup

Create the local database:

```bash
psql -U postgres -c "CREATE DATABASE \"EduStock\" OWNER postgres;"
```

Set these values in `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=EduStock
DB_USERNAME=postgres
DB_PASSWORD=your_postgres_password
```

Run migrations and seed demo data:

```bash
php artisan migrate:fresh --seed
```

## Running The App

Start Vite:

```bash
npm run dev
```

Start Laravel:

```bash
php artisan serve
```

Open `http://127.0.0.1:8000`.

## Live Demo URL

Live Demo URL: To be added after deployment.

## Queue And Scheduler

Use a queue worker for queued mail, reports, backups, and notifications:

```bash
php artisan queue:work
```

Run scheduled tasks manually during local demo checks:

```bash
php artisan schedule:run
php artisan edustock:reports:send-scheduled
```

In production, configure cron to run `php artisan schedule:run` every minute.

## Test Accounts

| Role | Email | Password |
| --- | --- | --- |
| Administrator | `admin@edustock.local` | `Password123!` |
| Inventory Staff | `staff@edustock.local` | `Password123!` |
| Borrower/User | `borrower@edustock.local` | `Password123!` |
| Auditor/Viewer | `auditor@edustock.local` | `Password123!` |

The admin account requires MFA in normal seeded data. Use the MFA screen and mail/log output for the demo code evidence.

## Feature List

- Secure login with username/email, password policy, MFA, failed-login warnings, lockout, session tracking, and force logout
- Role-based access for Administrator, Inventory Staff, Borrower/User, and Auditor/Viewer
- Admin user management, role assignment, status suspension, login history, impersonation, and profile preferences
- Inventory CRUD with categories, locations, item images, stock movements, soft delete/restore, low-stock warnings, and optimistic locking
- Borrow request workflow from submission to approval, release, return, overdue, damaged, and lost handling
- Dashboards with role-specific metrics, quick actions, recent activity, system health, and AJAX refresh
- Notification center, unread counts, preferences, SSE stream with polling fallback, in-app alerts, email/log delivery, warning/critical alert email proof, and simulated SMS evidence for critical alerts
- Audit, login, access, and error logs with filtering and CSV export
- Functional report center with user activity, transaction, audit trail, system usage, inventory, and borrowing reports
- CSV, Excel, professional PDF report exports, direct Email PDF action, scheduled report email command, and generated report evidence
- Inventory CSV import with template download, validation preview, duplicate detection, import counts, and failed-row report
- Backup management, integrity evidence, retention cleanup, backup email evidence, destination status proof, maintenance mode, and settings controls
- Security headers, rate limiting, CSRF protection, hashed passwords, validation, and backend authorization

## Demo Flow

1. Login as Administrator and show dashboard, user management, roles, settings, backups, audit logs, and reports.
2. Login as Inventory Staff and create an inventory item with low-stock threshold evidence.
3. Login as Borrower and submit a borrow request for an available item.
4. Return as Staff to approve, release, and process the return.
5. Show notification bell, audit trail, stock movement, report center, PDF/Excel/CSV exports, inventory import preview, and role restrictions.
6. Login as Auditor and show read-only access to inventory/log/report areas.
7. Attempt an unauthorized admin page as Borrower to demonstrate the 403 boundary.

## Testing

```bash
php artisan optimize:clear
php artisan migrate:fresh --seed
php artisan route:list
php artisan test
npm run build
```

The test suite includes a Batch 10 final traceability test file for the requested demo scenarios.

## SQL Dump Instructions

Create the submission dump after final migrations and seed data:

```bash
pg_dump -U postgres -d "EduStock" -F p -f docs/database/sql-dumps/edustock.sql
```

If PostgreSQL prompts for a password, enter the local password from `.env`. Do not write the password in docs or screenshots.

If `pg_dump` is not on PATH, install PostgreSQL client tools, add the PostgreSQL `bin` directory to PATH, or set `PG_DUMP_PATH` privately in `.env`. Keep `.env.example` as `PG_DUMP_PATH=` with no private local path. See `docs/database/sql-dumps/README.md`.

Current SQL dump status: pending until `docs/database/sql-dumps/edustock.sql` exists and is non-empty.

## Storage Link

The local storage link has been created. If you move or rebuild the project, run:

```bash
php artisan storage:link
```

If Laravel reports that `public/storage` already exists, that is OK.

## Gmail SMTP Testing

EduStock supports real outgoing mail through Gmail SMTP when `.env` is configured with a Google App Password. Use a Google App Password, not the normal Gmail password, and remove all spaces from the app password before saving it.

Required local-only values:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your_gmail_address@gmail.com
MAIL_PASSWORD=your_google_app_password_without_spaces
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=your_gmail_address@gmail.com
MAIL_FROM_NAME="EduStock"
TEST_MAIL_TO=your_test_receiver@example.com
```

After editing `.env`, run:

```bash
php artisan optimize:clear
php artisan edustock:mail-test
```

2-Step Verification must be enabled on the Gmail account. Do not commit `.env`. If mail fails, run `php artisan optimize:clear` and check the `MAIL_*` settings. If Gmail rejects login, regenerate the app password.

Additional single-recipient email evidence commands:

```bash
php artisan edustock:alerts:test-email recipient@example.com --type=warning
php artisan edustock:alerts:test-email recipient@example.com --type=critical
php artisan edustock:reports:send-scheduled
php artisan edustock:backup database --notify
php artisan edustock:backup verify
```

Do not screenshot SMTP settings, `.env`, or app passwords. Use `docs/submissions/EMAIL_EVIDENCE_GUIDE.md`, `docs/submissions/SSE_EVIDENCE.md`, and `docs/submissions/BACKUP_EMAIL_EVIDENCE_GUIDE.md` for final proof capture.

## Screenshots Folder

Use `screenshots/` for final manual evidence and `docs/screenshots/` for organized manual assets. Capture every item listed in `docs/submissions/SCREENSHOT_CHECKLIST.md`, including login, MFA/mail proof, dashboards, users, inventory, borrowing, returns, notifications, SSE, reports, imports/exports, logs, backups, settings, 403, and mobile view.

## Submission Documents

- `docs/codex/FINAL_QA_CHECKLIST.md`
- `docs/submissions/DELIVERABLES_CHECKLIST.md`
- `docs/submissions/DEMO_ACCOUNTS.md`
- `docs/submissions/API_ROUTES.md`
- `docs/submissions/ARCHITECTURE_OVERVIEW.md`
- `docs/submissions/SCREENSHOT_CHECKLIST.md`
- `docs/submissions/EMAIL_EVIDENCE_GUIDE.md`
- `docs/submissions/SSE_EVIDENCE.md`
- `docs/submissions/BACKUP_EMAIL_EVIDENCE_GUIDE.md`
- `docs/submissions/SECURITY_DEPLOYMENT_CHECKLIST.md`
- `docs/submissions/DIAGRAM_RENDERING_GUIDE.md`
- `docs/submissions/KNOWN_LIMITATIONS.md`
- `docs/database/erd/edustock_erd.mmd`
- `docs/submissions/architecture_diagram.mmd`
- `presentation/EduStock_Final_Presentation_Outline.md`

## Known Limitations

- Final screenshots and user manual PDF must be captured by a human from the running application.
- `docs/user-manual.pdf` is pending until actual screenshots are captured.
- `docs/database/sql-dumps/edustock.sql` is pending until PostgreSQL client tools are available and the dump is generated.
- Live Demo URL is pending deployment.
- Email evidence can use Gmail SMTP when `.env` contains a Google App Password; SMS remains simulated notification evidence.
- Backup destinations are local/demo-safe unless cloud or external storage credentials are added; `cloud_configured_demo` and `external_drive_demo` are evidence labels, not real uploads.
- Scheduler tasks can be demonstrated with `php artisan schedule:run`; production requires cron.
- Scheduled report email automation is available through `php artisan edustock:reports:send-scheduled`; production requires scheduler/cron configuration.
- Dynamic custom report builder and Excel inventory import remain optional polish; CSV import is the completed demo path.

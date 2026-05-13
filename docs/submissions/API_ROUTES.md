# EduStock API And Route Catalog

Generated from the current route design and verified with `php artisan route:list`. The application is primarily Blade-based, with JSON/AJAX and SSE endpoints where needed.

## Authentication

| Method | Route | Name | Purpose |
| --- | --- | --- | --- |
| GET | `/login` | `login` | Render login screen. |
| POST | `/login` | - | Authenticate by email/username, enforce lockout and MFA redirect. |
| POST | `/logout` | `logout` | End current session and audit logout. |
| GET/POST | `/mfa/verify` | `mfa.verify`, `mfa.verify.store` | MFA challenge and verification. |
| POST | `/mfa/resend` | `mfa.resend` | Resend MFA code. |
| GET/POST | `/forgot-password` | `password.request`, `password.email` | Password reset request. |
| GET/POST | `/reset-password/{token}` | `password.reset`, `password.store` | Password reset completion. |

## Dashboard And Notifications

| Method | Route | Name | Purpose |
| --- | --- | --- | --- |
| GET | `/dashboard` | `dashboard` | Role-specific dashboard. |
| GET | `/dashboard/data` | `dashboard.data` | AJAX dashboard data refresh. |
| GET | `/notifications` | `notifications.index` | Notification center. |
| GET | `/notifications/unread-count` | `notifications.unread-count` | AJAX unread count. |
| GET | `/notifications/stream` | `notifications.stream` | Server-Sent Events notification stream. |
| POST | `/notifications/mark-all-read` | `notifications.mark-all-read` | Mark all notifications read. |
| POST | `/notifications/{notification}/read` | `notifications.read` | Mark one notification read. |
| DELETE | `/notifications/{notification}` | `notifications.destroy` | Delete one notification. |

## Admin

| Method | Route | Name | Purpose |
| --- | --- | --- | --- |
| GET | `/admin` | `admin.dashboard` | Admin dashboard. |
| GET/POST | `/admin/users` | `admin.users.index`, `admin.users.store` | User list and create. |
| GET/PATCH | `/admin/users/{user}` | `admin.users.show`, `admin.users.update` | User detail and update. |
| PATCH | `/admin/users/{user}/roles` | `admin.users.roles.update` | Assign roles. |
| PATCH | `/admin/users/{user}/status` | `admin.users.status.update` | Suspend/reactivate/lock users. |
| POST | `/admin/users/{user}/force-logout` | `admin.users.force-logout` | Force logout sessions. |
| POST | `/admin/users/{user}/impersonate` | `admin.users.impersonate` | Start impersonation with audit trail. |
| GET/PATCH | `/admin/roles/{role}` | `admin.roles.show`, `admin.roles.update` | View and update role permissions. |
| GET | `/admin/audit-logs` | `admin.audit-logs.index` | Audit log viewer. |
| GET | `/admin/audit-logs/export` | `admin.audit-logs.export` | Audit log CSV export. |
| GET | `/admin/login-logs`, `/admin/access-logs`, `/admin/error-logs` | log route names | Login/access/error log viewers and exports. |
| GET/POST | `/admin/backups` | `admin.backups.index`, `admin.backups.store` | Backup page and manual backup. |
| POST | `/admin/backups/verify` | `admin.backups.verify` | Backup integrity verification. |
| GET/PATCH | `/admin/maintenance` | `admin.maintenance.edit`, `admin.maintenance.update` | Maintenance mode controls. |

## Inventory

| Method | Route | Name | Purpose |
| --- | --- | --- | --- |
| GET | `/inventory/import` | `inventory.import.index` | Inventory CSV import screen with preview and batch history. |
| GET | `/inventory/import/template` | `inventory.import.template` | Download CSV import template. |
| POST | `/inventory/import/preview` | `inventory.import.preview` | Validate uploaded CSV and prepare preview. |
| POST | `/inventory/import/commit` | `inventory.import.commit` | Commit valid preview rows and create import batch evidence. |
| GET | `/inventory/import/{batch}/errors` | `inventory.import.errors` | Download failed-row CSV error report. |
| GET/POST | `/inventory/items` | `inventory.items.index`, `inventory.items.store` | Item list and create. |
| GET/PUT/DELETE | `/inventory/items/{item}` | item resource names | Show, update, and soft-delete item. |
| POST | `/inventory/items/{item}/restore` | `inventory.items.restore` | Restore soft-deleted item. |
| GET/POST | `/inventory/items/{item}/stock-adjustment` | stock route names | Adjust stock and record movement. |
| GET | `/inventory/items/export` | `inventory.items.export` | Export current inventory view as CSV. |
| POST | `/inventory/items/bulk` | `inventory.items.bulk` | Bulk item actions. |
| GET/POST | `/inventory/categories`, `/inventory/locations` | resource route names | Category and location management. |
| GET | `/inventory/stock-movements` | `inventory.stock-movements.index` | Stock movement history. |

## Borrowing And Returns

| Method | Route | Name | Purpose |
| --- | --- | --- | --- |
| GET/POST | `/borrow-requests/create` | `borrow-requests.create`, `borrow-requests.store` | Borrower request form and submit. |
| GET | `/my-requests` | `my-requests.index` | Borrower request history. |
| GET/POST | `/staff/borrow-requests/{borrowRequest}/approve` | `staff.borrow-requests.approve` | Staff approval. |
| POST | `/staff/borrow-requests/{borrowRequest}/reject` | `staff.borrow-requests.reject` | Staff rejection. |
| POST | `/staff/borrow-requests/{borrowRequest}/release` | `staff.borrow-requests.release` | Staff release. |
| GET/POST | `/returns/{borrowRequestItem}/create` | `returns.create`, `returns.store` | Return processing. |
| GET | `/borrowing/all`, `/borrowing/overdue`, `/borrowing/damaged-lost` | borrowing report names | Operational borrowing reports. |

## Reports And Settings

| Method | Route | Name | Purpose |
| --- | --- | --- | --- |
| GET | `/reports` | `reports.index` | Functional report center. |
| GET | `/reports/{type}/preview` | `reports.preview` | Preview User Activity, Transaction Summary, Audit Trail, System Usage, Inventory Summary, or Borrowing Summary reports. |
| GET | `/reports/{type}/export/csv` | `reports.export.csv` | Download report CSV and create generated report/export evidence. |
| GET | `/reports/{type}/export/excel` | `reports.export.excel` | Download report Excel workbook and create generated report/export evidence. |
| GET | `/reports/{type}/download/pdf` | `reports.download.pdf` | Download professional PDF report and create generated report/export evidence. |
| POST | `/reports/favorites` | `reports.favorites.store` | Save favorite report configuration. |
| POST | `/reports/schedules` | `reports.schedules.store` | Save report schedule evidence. |
| GET/PATCH | `/settings` | `settings.index`, `settings.update` | Admin-only site settings. |

All protected routes use auth, active-user, session-timeout, session tracking, MFA, rate limit, role, permission, or policy middleware as appropriate.

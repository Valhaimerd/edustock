# Route And Module Coverage

`php artisan route:list` completed successfully and showed 127 routes.

## Route Coverage By Module

| Module | Routes Found | Expected Role Access | Implemented Controller/View Evidence | Status |
| --- | --- | --- | --- | --- |
| Public landing | `GET /` | Guest/all | `routes/web.php`, `resources/views/welcome.blade.php` | Complete |
| Auth login/logout | `/login`, `/logout` | Guest/authenticated | `AuthenticatedSessionController`, `auth/login.blade.php` | Complete |
| Password recovery | `/forgot-password`, `/reset-password/{token}` | Guest | Breeze controllers plus strong password rule | Complete |
| MFA | `/mfa/verify`, `/mfa/resend` | Authenticated users requiring MFA | `MfaController`, `auth/mfa-verify.blade.php` | Complete |
| Email verification | `/verify-email`, `/email/verification-notification` | Authenticated | Breeze controllers/views | Complete |
| Dashboard | `/dashboard`, `/dashboard/data` | Authenticated active MFA-verified users | `DashboardController`, `DashboardDataController`, `dashboard.blade.php` | Complete |
| Notifications | `/notifications`, unread count, stream, mark-read, delete | Users with notification permissions | `NotificationController`, `NotificationStreamController`, `notifications/index.blade.php` | Complete |
| Admin dashboard | `/admin` | Admin | `Admin\DashboardController` | Complete |
| User management | `/admin/users/*` | Admin with user permissions | `Admin\UserController`, user Blade views | Complete |
| User sessions/force logout | `/admin/users/{user}/sessions`, `/force-logout` | Admin | `UserSessionController`, sessions view | Complete |
| Impersonation | `/admin/users/{user}/impersonate`, `/impersonation/stop` | Admin | `ImpersonationController`, layout banner | Complete |
| Role/permissions | `/admin/roles/*` | Admin | `RoleController`, role views | Complete |
| Audit/login/access/error logs | `/admin/*-logs`, exports | Admin/auditor view; export permission | log controllers and log views | Complete |
| Backups | `/admin/backups`, verify, download | Admin | `BackupController`, backup view | Complete |
| Maintenance | `/admin/maintenance` | Admin | `MaintenanceController`, maintenance view | Complete |
| Settings | `/settings` | Admin | `SettingsController`, settings view | Complete |
| Inventory items | `/inventory/items/*` | Admin/staff write, borrower/auditor limited by policy | `ItemController`, item views | Complete |
| Inventory import | `/inventory/import`, template, preview, commit, errors | Admin/staff with `inventory.import` | `InventoryImportController`, `InventoryImportService`, `inventory/import/index.blade.php` | Complete |
| Inventory categories/locations | `/inventory/categories/*`, `/inventory/locations/*` | Admin/staff | controllers and index views | Complete |
| Stock movements | `/inventory/stock-movements`, item stock adjustment | Admin/staff | `StockMovementController`, views | Complete |
| Staff borrow workflow | `/staff/borrow-requests/*` | Staff/admin | `StaffBorrowRequestController`, staff views | Complete |
| Borrower requests | `/borrow-requests/create`, `/my-requests/*` | Borrower | `BorrowerBorrowRequestController`, borrower views | Complete |
| Returns | `/returns/process`, `/returns/{line}/create`, `/returns/{record}` | Staff/admin | `ReturnController`, return views | Complete |
| Borrowing reports | `/borrowing`, `/borrowing/all`, `/overdue`, `/damaged-lost` | Staff/admin/auditor as permitted | `BorrowingController`, `BorrowingReportController`, report view | Partial |
| Report center | `/reports`, `/reports/{type}/preview`, `/export/csv`, `/export/excel`, `/download/pdf`, favorites, schedules | Report permissions; auditor read-only where schedule permission is absent | `ReportController`, `ReportService`, `reports/index.blade.php`, `reports/pdf.blade.php` | Complete |
| Storage route | `/storage/{path}` | Framework local storage route | Laravel framework | Not Checked |
| Health route | `/up` | Public/monitoring | Laravel framework | Complete |

## Missing Route Warnings

| Expected Area | Missing Or Partial Route Evidence | Risk |
| --- | --- | --- |
| Import progress bar | Preview and commit flow exists; no live progress bar for small CSV uploads. | Low |
| User bulk import/export | Permissions exist, but no user import/export routes found. | Medium |
| Report email delivery | Schedules can be saved; background email execution is not complete. | Medium |
| PDF email action | PDF download exists; email PDF action is not implemented. | Medium |
| API keys/API documentation entries | Settings docs mention API; no API key management routes found. | Medium |
| Backup schedule editing | Settings has backup fields, but no dedicated schedule route beyond settings/manual backup. | Medium |
| Column visibility preferences | No route/API found. | Low |

## Middleware Coverage

Protected route groups use `auth`, `active.user`, `session.timeout`, `track.session`, `mfa.verified`, `throttle:100,1`, `role`, and `permission` middleware. Policies are used for inventory and borrowing mutations.

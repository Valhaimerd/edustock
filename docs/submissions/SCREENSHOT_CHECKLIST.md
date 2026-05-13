# EduStock Screenshot Checklist

Capture screenshots from the running application after final migration/seed verification. Store source files in `screenshots/` and organized copies under `docs/screenshots/`.

Do not fabricate screenshots. Do not capture `.env`, Gmail App Passwords, SMTP password fields, raw OTP values, database passwords, or private inbox settings.

| # | Screenshot | Folder | Suggested Account | Notes |
| --- | --- | --- | --- | --- |
| 1 | Login page | `docs/screenshots/auth/` | Guest | Show EduStock branding and login form. |
| 2 | MFA/OTP or safe mail proof | `docs/screenshots/auth/` | Administrator | Show MFA challenge or inbox subject proof without exposing OTP/app password. |
| 3 | Admin dashboard | `docs/screenshots/dashboard/` | Administrator | Cards, charts, active-now, performance, suspicious activity, and system health. |
| 4 | User management | `docs/screenshots/users/` | Administrator | Users, statuses, CSV import/export controls. |
| 5 | Roles/permissions | `docs/screenshots/users/` | Administrator | Role permission detail/edit screen. |
| 6 | Inventory list | `docs/screenshots/inventory/` | Staff/Admin | Filters, column search, column visibility, bulk controls. |
| 7 | Item form validation | `docs/screenshots/inventory/` | Staff/Admin | Required field or invalid input validation. |
| 8 | Borrow request form | `docs/screenshots/borrowing/` | Borrower | Item selection and due date fields. |
| 9 | Approval workflow | `docs/screenshots/borrowing/` | Staff/Admin | Approve/release controls and audit trail panel. |
| 10 | Return workflow | `docs/screenshots/borrowing/` | Staff/Admin | Return condition and completion evidence. |
| 11 | Overdue example | `docs/screenshots/borrowing/` | Staff/Admin | Visible overdue badge/list/detail. |
| 12 | Damaged/lost example | `docs/screenshots/borrowing/` | Staff/Admin | Visible damaged/lost badges or report. |
| 13 | Notification bell unread badge | `docs/screenshots/notifications/` | Any role | Topbar badge and dropdown. |
| 14 | Notification center | `docs/screenshots/notifications/` | Any role | Read/unread filters and mark-read actions. |
| 15 | Mail proof without app password | `docs/screenshots/notifications/` | Admin/inbox | Use `EMAIL_EVIDENCE_GUIDE.md`; show inbox result only. |
| 16 | SSE proof if available | `docs/screenshots/notifications/` | Any role | DevTools `/notifications/stream`; use `SSE_EVIDENCE.md`. |
| 17 | Report center | `docs/screenshots/reports/` | Admin/Auditor | Six report types, filters, Email PDF action. |
| 18 | PDF report | `docs/screenshots/reports/` | Admin/Auditor | Downloaded report PDF preview/file. |
| 19 | CSV/Excel export | `docs/screenshots/reports/` | Admin/Auditor | Exported report or inventory/user CSV proof. |
| 20 | Import preview | `docs/screenshots/reports/` or `docs/screenshots/inventory/` | Admin/Staff | Inventory CSV or user CSV preview with valid/failed rows. |
| 21 | Audit log viewer | `docs/screenshots/security/` | Admin/Auditor | Filters, suspicious-only filter, detail view if possible. |
| 22 | Backup page | `docs/screenshots/backups/` | Administrator | Backup history, checksum, retention, schedule/destination status. |
| 23 | Backup email proof | `docs/screenshots/backups/` | Administrator/inbox | Use `BACKUP_EMAIL_EVIDENCE_GUIDE.md`; no SMTP secrets. |
| 24 | Settings page | `docs/screenshots/settings/` | Administrator | Branding, security, backup, notification, API settings. |
| 25 | Maintenance/security settings | `docs/screenshots/settings/` or `docs/screenshots/security/` | Administrator/Borrower | Maintenance control and non-admin maintenance screen. |
| 26 | Responsive/mobile view | `docs/screenshots/responsive/` | Any role | Browser device toolbar at mobile width. |
| 27 | 403 unauthorized proof | `docs/screenshots/security/` | Borrower | Direct visit to an admin page such as `/admin/users`. |

Before final submission, add these screenshots to the user manual PDF and presentation.

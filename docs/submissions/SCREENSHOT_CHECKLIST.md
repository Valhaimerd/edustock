# EduStock Screenshot Checklist

Capture screenshots from the running application after `php artisan migrate:fresh --seed`. Store files in `screenshots/` with clear names such as `01-login.png`.

| # | Screenshot | Suggested Account | Notes |
| --- | --- | --- | --- |
| 1 | Login page | Guest | Show EduStock branding and login form. |
| 2 | MFA verification | Administrator | Show privileged MFA challenge. |
| 3 | Dashboard | Administrator | Include cards, quick actions, recent activity, system health. |
| 4 | User management | Administrator | List of users and statuses. |
| 5 | Role permissions | Administrator | Role detail/edit permissions screen. |
| 6 | Inventory list | Staff or Admin | Search/filter/table controls visible. |
| 7 | Item create/edit | Staff or Admin | Required fields and validation-ready form. |
| 8 | Borrow request | Borrower | Request creation form with item selection. |
| 9 | Approval/release | Staff | Borrow request detail with approve/release controls. |
| 10 | Return processing | Staff | Return form with condition fields. |
| 11 | Notification bell | Any role with notifications | Unread count and menu/center. |
| 12 | Audit logs | Admin or Auditor | Filtered audit log list. |
| 13 | Report center | Admin | Functional report center with report type cards. |
| 14 | PDF sample | Admin | Downloaded professional PDF report. |
| 15 | Import preview | Admin or Staff | Inventory CSV import preview with valid and failed rows. |
| 16 | Export file proof | Admin or Staff | Report CSV/Excel or inventory CSV downloaded/opened. |
| 17 | Backup page | Admin | Backup status, checksum, retention evidence. |
| 18 | Settings page | Admin | Branding/security/backup/notification settings. |
| 19 | Maintenance mode | Admin and Borrower | Admin control plus non-admin maintenance screen. |
| 20 | Unauthorized 403 page | Borrower | Direct visit to `/admin/users`. |
| 21 | Mobile responsive view | Any role | Browser device toolbar at common phone width. |

Before final submission, add these screenshots to the user manual PDF and presentation.

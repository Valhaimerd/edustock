# EduStock Demo Accounts

All seeded accounts use `Password123!`.

| Role | Email | Expected Access |
| --- | --- | --- |
| Administrator | `admin@edustock.local` | Full access to dashboard, users, roles, inventory, borrowing, reports, audit logs, backups, settings, maintenance, and security controls. |
| Inventory Staff | `staff@edustock.local` | Inventory CRUD, stock movements, borrowing approvals, releases, returns, operational reports, notifications, and own profile. |
| Borrower/User | `borrower@edustock.local` | Own profile, available inventory browsing, borrow request creation, own request history, and notifications. |
| Auditor/Viewer | `auditor@edustock.local` | Read-only dashboard, inventory, reports, audit/activity views, and no create/update/delete workflow actions. |

Admin MFA is enabled in seeded data because privileged users must demonstrate the MFA path. Use the mail/log output to retrieve or prove the generated OTP during local demo.

Before defense, verify each account after `php artisan migrate:fresh --seed`.

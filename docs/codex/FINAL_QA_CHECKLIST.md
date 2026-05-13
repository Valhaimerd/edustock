# EduStock Final QA Checklist

Use this checklist during final manual QA, screenshot capture, and defense rehearsal. Mark each item with pass/fail evidence and screenshot or file proof where applicable.

| Area | Required Criteria | Evidence |
| --- | --- | --- |
| User role management | Admin, Inventory Staff, Borrower/User, and Auditor/Viewer accounts exist; permissions are backend-enforced; inactive/suspended users are blocked; admin can create, edit, assign roles, suspend, view sessions, and force logout. | Role matrix, user management screenshots, 403 proof, test results. |
| Authentication | Login works with email/username; invalid login is generic; MFA appears for privileged accounts; lockout occurs after repeated failures; password policy rejects weak passwords; logout blocks back-button access. | Login, MFA, failed login, lockout, and password validation screenshots. |
| Audit logging | Auth, user, inventory, borrowing, return, backup, settings, denied access, and security events are recorded with actor, module, action, IP/device metadata, old/new values where applicable. | Audit log viewer and filtered detail screenshots. |
| Dashboard | Role-specific cards, quick actions, recent activity, system health, and date-filtered data load correctly. | Admin, staff, borrower, auditor dashboard screenshots. |
| Real-time notifications | Bell count, notification center, mark-read/delete, preferences, SSE route, email/log delivery, and simulated SMS evidence for critical alerts are available. | Bell, center, preferences, SSE/route evidence, delivery logs. |
| Warning system | Failed-login/CAPTCHA warning, low-stock warning, storage warning command, deletion/bulk warnings, session timeout, and maintenance warning are represented. | Warning screenshots, command output, notification rows. |
| Backup system | Admin-only backup page, manual backup, status, checksum/size, retention, cleanup, and failure handling are visible or testable. | Backup page, backup record, checksum, cleanup command proof. |
| Import/export | Export current inventory/log views; document import template/preview expectations and package support for Excel/CSV workflows. | Export file proof, route docs, limitations if full import UI is deferred. |
| Reporting | Report route loads for admin/staff/auditor as permitted; report categories, filters, exports, scheduled/favorite expectations are documented. | Report center screenshot and route docs. |
| PDF generation | PDF package is installed; final demo should include one generated PDF or clearly documented placeholder if no sample is generated. | PDF file/screenshot or known limitation note. |
| CRUD with notifications | Inventory and borrowing create/update/workflow actions produce database effects, feedback, audit logs, and notifications where required. | Item create, request approval, return processing screenshots. |
| Validation and UX | Required fields, email/password/date/number/file validation, inline errors, confirmation modals, loading states, empty states, breadcrumbs, and responsive layouts are checked. | Form validation and mobile screenshots. |
| Advanced data controls | Tables expose pagination, search, filters, sorting, bulk actions, column visibility/current-view export where implemented; deferred controls are documented. | Table screenshots and export proof. |
| Advanced user management | Admin user CRUD, role assignment, status management, login history, force logout, impersonation, and activity data are checked. | User detail, sessions, role screens, impersonation banner. |
| Site settings | Branding, email, security, backup, notifications, maintenance, and API settings are admin-only and sanitized. | Settings and maintenance screenshots. |
| Security/performance | Rate limiting, ORM use, CSRF, XSS escaping/sanitization, secure upload validation, password hashing, security headers, and page-load sanity are checked. | Tests, browser devtools/header proof, validation proof. |
| UI/UX | Desktop, tablet/mobile responsive views are professional, readable, accessible, and consistent. | Screenshot checklist completion. |
| Documentation/deployment | README, ERD, SQL dump, API routes, architecture overview, screenshots, known limitations, demo accounts, and deliverables checklist are complete. | `docs/submissions/` folder and final README. |

Final sign-off requires all high-risk access-control, migration, build, and test checks to pass before defense.

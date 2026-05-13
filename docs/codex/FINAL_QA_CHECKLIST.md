# EduStock Final QA Checklist

Use this checklist during final manual QA, screenshot capture, and defense rehearsal. Mark each item with pass/fail evidence and screenshot or file proof where applicable.

Do not include `.env`, Gmail App Passwords, SMTP secrets, OTP values, database passwords, or private inbox settings in screenshots, PDFs, slides, docs, or copied terminal output.

## Functional Testing

| Area | Required Criteria | Evidence | Result |
| --- | --- | --- | --- |
| Authentication | Login by email/username, logout, MFA for admin, password reset, lockout/CAPTCHA threshold, suspended-login denial. | Auth tests, login/MFA/lockout screenshots. | Pending manual sign-off |
| RBAC | Admin, Staff, Borrower, and Auditor permissions are enforced; borrower cannot access admin pages. | Role/user screenshots, 403 screenshot, test results. | Pending manual sign-off |
| User management | Admin can create/edit users, assign roles, suspend users, view sessions, force logout, import/export users. | User management screenshots and CSV proof. | Pending manual sign-off |
| Inventory | Item CRUD, validation, images, stock movements, low-stock warnings, import/export, delete password re-entry. | Inventory screenshots and tests. | Pending manual sign-off |
| Borrowing and returns | Request, approve, reject, release, cancel, return, overdue, damaged, and lost flows work. | Borrowing/return screenshots and seeded examples. | Pending manual sign-off |
| Notifications | Bell badge, notification center, mark-read/delete, SSE route, polling fallback, warning/critical email proof. | Notification screenshots, SSE proof, email evidence. | Pending manual sign-off |
| Reports | Report previews, CSV/Excel/PDF export, Email PDF, favorites, scheduled report email command. | Report center screenshots and generated files. | Pending manual sign-off |
| Backups | Backup page, file/database/full backup commands, verify command, retention, destination evidence, email proof. | Backup page/screenshots and command output. | Pending manual sign-off |

## Security Testing

| Area | Required Criteria | Evidence | Result |
| --- | --- | --- | --- |
| Input validation | Required fields, dates, quantities, file uploads, CSV rows, email addresses, and passwords validate server-side. | Tests and validation screenshots. | Pending manual sign-off |
| Audit logging | Auth, user, inventory, borrowing, return, backup, settings, access denial, and alerts create audit records. | Audit viewer screenshots and tests. | Pending manual sign-off |
| Headers and rate limiting | X-Frame-Options, X-Content-Type-Options, Referrer-Policy, CSP, HSTS under HTTPS, route throttling. | Tests and browser DevTools proof. | Pending manual sign-off |
| Secret safety | Passwords, OTPs, tokens, app passwords, and DB credentials are not logged, documented, screenshotted, or committed. | Manual review and redaction tests. | Pending manual sign-off |

## UI/UX Testing

| Area | Required Criteria | Evidence | Result |
| --- | --- | --- | --- |
| Desktop workflow | Admin, Staff, Borrower, and Auditor workflows are readable and complete. | Screenshot checklist. | Pending manual sign-off |
| Mobile/responsive | Common mobile width is usable without overlapping text or broken controls. | Responsive screenshots. | Pending manual sign-off |
| Data controls | Search, filters, pagination, column visibility, export, and bulk controls work where implemented. | Table screenshots. | Pending manual sign-off |
| Feedback states | Validation errors, loading states, empty states, modals, and success messages are visible. | Form and modal screenshots. | Pending manual sign-off |

## Documentation And Submission

| Area | Required Criteria | Evidence | Result |
| --- | --- | --- | --- |
| README | Setup, PostgreSQL, test accounts, mail safety, scheduler, storage link, SQL dump, live URL placeholder. | README review. | Pending manual sign-off |
| SQL dump | `docs/database/sql-dumps/edustock.sql` exists and is non-empty, or manual tooling blocker is documented. | Dump file or SQL dump README. | Pending |
| Screenshots | Final screenshots captured and stored under `screenshots/` and `docs/screenshots/`. | Screenshot folders. | Pending human capture |
| User manual | `docs/user-manual.pdf` created from actual screenshots. | PDF file. | Pending human capture |
| Presentation | 10-slide deck or outline exists with screenshot placeholders/notes. | `presentation/` artifact. | Outline ready |
| Diagrams | ERD and architecture diagram source exists; PNGs exported or rendering guide added. | Mermaid files, PNGs, or guide. | Guide ready |
| Live demo URL | Deployed URL added when available. | README/submission form. | Pending deployment |

## Final Approval

- Functional testing approved by: ______________________________
- Security testing approved by: ________________________________
- UI/UX testing approved by: ___________________________________
- Documentation checked by: ____________________________________
- Demo rehearsed by: ___________________________________________
- Final approval by: ___________________________________________
- Date: ________________________________________________________
- Signature: ___________________________________________________

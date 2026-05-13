# 03 Feature Checklist Acceptance Criteria EduStock v2 Guideline Aligned

Source: `docs/specs/docx/03_Feature_Checklist_Acceptance_Criteria_EduStock_v2_Guideline_Aligned.docx`

> Extracted from DOCX for implementation planning. The original v2 guideline-aligned DOCX remains the source of truth.

## Document 03

Feature Checklist and Acceptance Criteria

EduStock: A Web-Based School Inventory and Equipment Borrowing Management System

ITSD 82 - Web Software Tools Mini Project

System Name

EduStock

Full Title

EduStock: A Web-Based School Inventory and Equipment Borrowing Management System

Document Type

Feature Checklist and Acceptance Criteria

Version

2.0 - Guideline-Aligned Revision

Prepared For

ITSD 82 - Web Software Tools

Prepared By

Project Team

Date

May 13, 2026

Reference Basis

Mini Project Criteria Guide and EduStock documentation alignment review

Document Purpose

This document converts the mini project criteria into a practical feature checklist for EduStock. It is intended for task tracking, implementation planning, manual QA, live demo preparation, and AI-assisted development. All features directly required by the guide are marked Must. Bonus features are limited to additions beyond the guide.

1. Checklist Legend

Marker

Meaning

[ ]

Not started or not yet verified.

[~]

Partially implemented or needs revision/testing.

[x]

Implemented and verified with evidence.

Must

Required by the mini project guide or essential for grading alignment.

Should

Recommended for quality, polish, or smoother demonstration.

Bonus

Optional only after all required features are stable.

2. High-Level Coverage Map

No.

Feature Group

EduStock Evidence Target

1

User Role Management

RBAC, permissions, user statuses, profiles, avatar upload, password reset.

2

Authentication

Login, remember me, MFA/OTP, recovery, session timeout, concurrent sessions, lockout, password policy.

3

Audit Logging

Authentication, transaction, error, access logs, search/filter, export, archive, suspicious indicators.

4

Dashboard

User stats, transaction charts, system health, quick actions, recent activities, performance metrics.

5

Notifications

Bell badge, toasts, in-app/email/critical SMS, preferences, mark read/delete, SSE updates.

6

Warnings

Failed login CAPTCHA, storage 85%, delete password re-entry, bulk impact, session countdown.

7

Backup

Weekly DB, Sunday files, monthly full system, manual backup, integrity, email/cloud/external destination, retention.

8

Import/Export

Templates, validation preview, duplicates, progress bar, error report, Excel/CSV/PDF/JSON/XML outputs.

9

Reporting

User activity, transaction summary, audit trail, system usage, custom builder, schedules, email, favorites.

10

PDF/Print

Professional templates, logo, header/footer, page numbers, generation date, print, download/email.

11

CRUD Standards

Feedback, audit trail, diff, soft delete, restore, cascade warnings, optimistic locking.

12

Validation/UX

Client/server validation, inline errors, spinners, auto-save drafts, unsaved warnings, accessibility.

13

Advanced Data Controls

Pagination, search, filters, sorting, bulk actions, column visibility, current-view export.

14

Advanced User Management

Admin user CRUD, role assignment, impersonation, login history/device info, force logout, bulk import/export, analytics.

15

Settings/CMS

Branding, email, security, backup, notifications, maintenance, API settings.

16

Security/Performance

Rate limits, ORM, XSS, CSRF, HTTPS cookies, hashing, input sanitization, security headers.

17

Professional UI/UX

Responsive design, style consistency, loading/empty states, breadcrumbs, accessibility, cross-browser.

18

Documentation/Deliverables

README, ERD, SQL dump, manual PDF screenshots, technical docs, API docs, architecture diagram, slides, URL, accounts.

3. User Role Management Checklist

Status

Feature / Task

Priority

Acceptance Criteria / Proof Needed

[ ]

Create Administrator role with full access to all modules.

Must

Admin can access dashboard, users, roles, inventory, borrowing, reports, logs, backups, settings, and maintenance.

[ ]

Create Inventory Staff role for operational inventory and borrowing tasks.

Must

Staff can manage inventory, stock, approvals, releases, returns, and operational reports but cannot change admin-only settings.

[ ]

Create Borrower/User role for standard request operations.

Must

Borrower can create requests, view own status/history, update own profile, and receive notifications only.

[ ]

Create Auditor/Viewer role for read-only monitoring.

Must

Auditor can view assigned reports, logs, and inventory data without modifying records.

[ ]

Implement permission assignment per module and action.

Must

Permissions such as view, create, update, delete, approve, export, restore, backup, and settings are assignable.

[ ]

Implement Active, Inactive, and Suspended user statuses.

Must

Inactive/suspended users cannot access protected modules.

[ ]

Implement profile management with avatar upload.

Must

User can update profile and upload valid avatar; invalid files are rejected.

[ ]

Implement password reset functionality.

Must

User receives token-based reset email and can set a new compliant password.

4. Authentication System Checklist

Status

Feature / Task

Priority

Acceptance Criteria / Proof Needed

[ ]

Secure email/username and password login.

Must

Passwords are hashed; invalid login shows generic error.

[ ]

Remember Me persistent login.

Must

Trusted-device persistent session works according to configured rules.

[ ]

Email OTP/MFA for privileged or configured users.

Must

User must enter valid OTP before dashboard access.

[ ]

Secure password recovery through email token.

Must

Expired/reused reset tokens are rejected.

[ ]

Session timeout after inactivity.

Must

Countdown warning appears and user is logged out after timeout.

[ ]

Concurrent session handling.

Must

Admin can view active sessions and force logout a user from all devices.

[ ]

Account lockout after 5 failed attempts.

Must

Login is temporarily blocked and event is logged.

[ ]

Password strength policy.

Must

Minimum 8 characters with uppercase, lowercase, number, and special character.

[ ]

Optional social login.

Bonus

Google/GitHub login may be added only after core authentication is stable.

5. Audit Logging and Transaction Tracking Checklist

Status

Feature / Task

Priority

Acceptance Criteria / Proof Needed

[ ]

Authentication logs.

Must

Login/logout/failure/lockout/password reset/MFA/session events capture IP, device, user, result, timestamp.

[ ]

Transaction logs for all CRUD and workflow actions.

Must

Create, update, delete, restore, approve, reject, release, return, import, export, backup, and settings changes are logged.

[ ]

Old value to new value tracking.

Must

Important updates show readable before/after values.

[ ]

Error logs.

Must

System errors are recorded for Admin without exposing stack traces to normal users.

[ ]

Access logs.

Must

Page visits and feature usage are recorded for important modules.

[ ]

Searchable and filterable log viewer.

Must

Admin filters by date, user, role, module, action, severity, IP, and status.

[ ]

Export logs to Excel/CSV.

Must

Filtered log view exports to spreadsheet file.

[ ]

Auto-archive logs older than 90 days.

Must

Retention rule is visible and archive status is stored.

[ ]

Suspicious activity indicators.

Must

Repeated failed logins, denied access, unusual exports, backup failures, and security events display warning badges.

6. Comprehensive Dashboard Checklist

Status

Feature / Task

Priority

Acceptance Criteria / Proof Needed

[ ]

User statistics widget.

Must

Shows total users, active now, active/inactive/suspended users, and new registrations chart.

[ ]

Transaction overview graphs.

Must

Daily/weekly/monthly borrow, return, and stock activity charts are visible.

[ ]

System health widget.

Must

Shows uptime indicator, database size, storage usage, backup status, page load time, and error rate.

[ ]

Quick actions.

Must

Buttons show frequent actions based on user permission.

[ ]

Recent activities feed.

Must

Latest actions show user, module, action, and timestamp.

[ ]

Performance metrics.

Must

Page load time and error rate summaries are visible to Admin.

[ ]

Interactive charts.

Must

Chart.js or equivalent is used.

[ ]

Date range filters.

Must

Today, Week, Month, and Custom filters update dashboard data.

[ ]

Refresh without full page reload.

Must

AJAX refresh updates cards/charts without full page reload.

[ ]

Responsive dashboard grid.

Must

Layout works on desktop, tablet, and mobile.

7. Real-Time Notifications Checklist

Status

Feature / Task

Priority

Acceptance Criteria / Proof Needed

[ ]

Notification bell with unread count badge.

Must

Unread count appears and updates after read/delete actions.

[ ]

System operation notifications.

Must

Successful CRUD/workflow actions show toast/popup feedback.

[ ]

Warning alerts through in-app and email.

Must

Low stock, failed login attempts, overdue returns, and backup failures notify responsible users.

[ ]

Critical alerts through in-app, email, and SMS or simulated SMS log.

Must

Critical alert screen shows delivery evidence per channel.

[ ]

Reminder notifications.

Must

Due dates, overdue returns, pending approvals, scheduled reports, and backup notices trigger reminders.

[ ]

Mark all as read and delete notifications.

Must

User can clean notification center.

[ ]

Notification preferences per user.

Must

Users configure allowed email/in-app categories.

[ ]

Server-Sent Events for real-time updates.

Must

Notification bell updates without manual refresh.

8. Warning and Alert System Checklist

Status

Feature / Task

Priority

Acceptance Criteria / Proof Needed

[ ]

Failed login warning after 3 failed attempts.

Must

CAPTCHA or extra verification is triggered and Admin is emailed/notified.

[ ]

Storage capacity warning at 85 percent.

Must

Admin receives warning and cleanup suggestion.

[ ]

Record deletion confirmation modal.

Must

Sensitive deletion requires confirmation and password re-entry.

[ ]

Bulk operation warning modal.

Must

System shows affected count and impact summary before action proceeds.

[ ]

Session expiration warning.

Must

Five-minute countdown appears before automatic logout.

[ ]

Cascade delete warning.

Must

System warns when related borrow/history/report records may be affected.

9. Automated Backup System Checklist

Status

Feature / Task

Priority

Acceptance Criteria / Proof Needed

[ ]

Weekly database backup at 2:00 AM.

Must

Backup schedule is visible and job/record demonstrates execution.

[ ]

Weekly file upload backup every Sunday.

Must

Uploaded avatars, item images, reports, and import/export files are included or listed.

[ ]

Monthly full system backup.

Must

Compressed archive contains database dump and selected storage folders.

[ ]

Destination support for email, cloud storage, and external-drive reference.

Must

Backup screen shows destination and delivery evidence.

[ ]

Configurable backup schedule in settings.

Must

Admin can set schedule, retention, and recipients.

[ ]

Email notification on backup success/failure.

Must

Admin receives in-app/email notification.

[ ]

One-click manual backup.

Must

Admin creates backup from web interface.

[ ]

Backup integrity verification.

Must

File existence, non-zero size, checksum/status are stored.

[ ]

30-day retention policy display.

Must

Backup records show retention status.

10. Import and Export Checklist

Status

Feature / Task

Priority

Acceptance Criteria / Proof Needed

[ ]

Bulk upload through Excel/CSV templates.

Must

User and item templates are downloadable and importable.

[ ]

Data validation preview before import.

Must

Errors are shown before saving records.

[ ]

Duplicate detection and handling.

Must

Duplicate email, username, asset code, and item records are detected.

[ ]

Import progress bar with success/failure count.

Must

Import status shows total, successful, failed, skipped, and remaining counts.

[ ]

Download error report for failed rows.

Must

Failed row file is downloadable.

[ ]

Export to Excel, CSV, and PDF.

Must

Current filtered views and reports can be exported.

[ ]

Optional JSON/XML export.

Bonus

Only needed for future API integration.

11. Reporting System and PDF Checklist

Status

Feature / Task

Priority

Acceptance Criteria / Proof Needed

[ ]

User Activity Report.

Must

Filters: date range, user role, action type. Output: PDF and Excel.

[ ]

Transaction Summary Report.

Must

Filters: period, category, status. Output: PDF, Excel, and chart.

[ ]

Audit Trail Report.

Must

Filters: user, date, module, action. Output: PDF and Excel.

[ ]

System Usage Statistics.

Must

Monthly, quarterly, yearly outputs with graphs.

[ ]

Custom Report Builder.

Must

Admin selects safe fields, filters, grouping, sorting, and output format.

[ ]

Print-friendly CSS.

Must

Print view hides menus and keeps report clean.

[ ]

Monthly report scheduling.

Must

Auto-generated reports are listed in report history.

[ ]

Automatic report emails.

Must

Recipients receive scheduled report or email log evidence exists.

[ ]

Save favorite report configurations.

Must

Saved filters can be reused.

[ ]

Professional PDF templates.

Must

PDF includes logo, header/footer, page numbers, generation date, download/email options, and optional signature placeholder.

12. CRUD, Validation, and Advanced Data Controls Checklist

Status

Feature / Task

Priority

Acceptance Criteria / Proof Needed

[ ]

Create operation feedback and admin log.

Must

Success toast, redirect to list, and log entry are created.

[ ]

Read/detail view with audit trail.

Must

Record detail page includes audit trail panel.

[ ]

Update success and changed-field highlight.

Must

User sees success and audit diff.

[ ]

Delete confirmation and bulk delete warning.

Must

Delete modal, success message, log entry, and warning if bulk.

[ ]

Soft delete and restore.

Must

Admin can restore deleted records.

[ ]

Cascade delete warnings.

Must

Related records are listed before deletion.

[ ]

Optimistic locking.

Must

Concurrent edit conflict is prevented with version field.

[ ]

Validation for required fields, email, phone, dates, numbers, and files.

Must

Client and server validation both reject invalid input.

[ ]

Inline validation on blur.

Must

Fields show immediate accessible validation messages.

[ ]

Loading spinners on submit.

Must

Duplicate submit is prevented.

[ ]

Auto-save drafts for long forms.

Must

Long forms show draft saved indicator and can recover draft.

[ ]

Unsaved form confirmation.

Must

User is warned before leaving with unsaved changes.

[ ]

Advanced data table controls.

Must

Pagination 10/25/50/100, search, filters, sorting, bulk actions, column visibility, and current-view export work.

13. Advanced User Management and Settings Checklist

Status

Feature / Task

Priority

Acceptance Criteria / Proof Needed

[ ]

Create, edit, and delete user accounts.

Must

Admin can manage users and actions are logged.

[ ]

Assign and modify roles and permissions.

Must

Role changes affect access and are logged.

[ ]

Impersonate user for support.

Must

Admin can impersonate with visible banner and audit log.

[ ]

View user login history and device info.

Must

Admin user detail shows login/device records.

[ ]

Force logout user from all devices.

Must

Target sessions are invalidated and notification/log is created.

[ ]

Bulk user import/export.

Must

Admin imports/exports users using templates and validation.

[ ]

User activity analytics.

Must

Last active and most used features are shown.

[ ]

Branding settings.

Must

Admin can set site name, logo, favicon, and theme colors.

[ ]

Email settings.

Must

Admin can configure SMTP and notification templates.

[ ]

Security settings.

Must

Admin can set password policy, session timeout, and 2FA enforcement.

[ ]

Backup settings.

Must

Admin can set schedule, retention, and recipients.

[ ]

Notification defaults.

Must

Admin can configure default notification preferences.

[ ]

Maintenance mode.

Must

Admin can enable/disable maintenance and set custom message.

[ ]

API settings.

Must

Admin can manage rate limits and API keys if API routes are implemented.

14. Security, UI/UX, Documentation, and Deployment Checklist

Status

Feature / Task

Priority

Acceptance Criteria / Proof Needed

[ ]

Rate limiting: max 100 requests/minute per IP or configured equivalent.

Must

Middleware/config evidence is available.

[ ]

SQL injection prevention.

Must

ORM/parameterized queries used for database operations.

[ ]

XSS protection.

Must

Output encoding and CSP headers are applied.

[ ]

CSRF tokens on all state-changing forms.

Must

Missing/invalid token is rejected.

[ ]

HTTPS enforcement and secure cookie flags.

Must

Production config supports Secure, HttpOnly, and SameSite cookies.

[ ]

Password hashing with bcrypt/Argon2.

Must

No MD5/SHA1/plaintext passwords.

[ ]

Input sanitization.

Must

HTML is stripped where not allowed.

[ ]

Security headers.

Must

HSTS, X-Frame-Options, X-Content-Type-Options, and CSP are configured.

[ ]

Responsive professional UI/UX.

Must

Desktop, tablet, and mobile screenshots show consistent design.

[ ]

Loading states, skeleton screens, empty states, breadcrumbs, and accessible errors.

Must

UI evidence is captured.

[ ]

Cross-browser compatibility.

Must

Chrome plus one additional browser tested.

[ ]

GitHub repository with README.

Must

README explains setup, seeders, deployment, accounts, and features.

[ ]

Database schema with ERD and SQL dump.

Must

Visual ERD and SQL file are included.

[ ]

User manual PDF with screenshots.

Must

Manual contains actual system screenshots, not placeholders.

[ ]

Technical documentation with API docs and architecture diagram.

Must

Architecture diagram image and API/route catalog are included.

[ ]

Presentation with 10 slides.

Must

Slides demonstrate features and workflow.

[ ]

Live demo URL.

Must

Deployed system opens publicly or through approved demo link.

[ ]

Test accounts.

Must

Admin and standard user credentials are provided; recommended four-role accounts included.

15. Bonus Features Checklist

Status

Feature / Task

Priority

Acceptance Criteria / Proof Needed

[ ]

Swagger/OpenAPI documentation.

Bonus

Useful if API endpoints are created; route catalog remains required even without full Swagger.

[ ]

Multi-language support.

Bonus

English plus one local language such as Filipino/Cebuano.

[ ]

Chat/help desk or ticket system.

Bonus

In-app support ticket module for users.

[ ]

Advanced chart drill-down.

Bonus

Charts link to filtered records.

[ ]

PWA support.

Bonus

Installable responsive web app with offline shell if feasible.

[ ]

AI integration.

Bonus

Smart categorization or report suggestions only after required features work.

[ ]

Workflow engine.

Bonus

Configurable approval chains beyond the basic borrowing approval workflow.

16. Build Order Recommendation

Phase

Recommended Work

Phase 1

Authentication, users, roles, permissions, seed data, core layout, profile/avatar, password reset.

Phase 2

Inventory CRUD, categories, locations, stock movements, soft delete, restore, validation, advanced tables.

Phase 3

Borrow requests, approval, release, returns, overdue logic, damaged/lost handling, notifications, audit logs.

Phase 4

Dashboard, charts, SSE notification updates, warnings, reports, PDF, import/export.

Phase 5

Backups, site settings, report scheduling/emailing, favorite reports, custom builder, security headers, testing.

Phase 6

Documentation deliverables, screenshots, ERD, SQL dump, architecture diagram, API docs, presentation, live demo URL.

17. Definition of Done

A feature is considered done only when it has implementation, validation, authorization, audit logging, user feedback, test evidence, screenshot or file proof where applicable, and documentation references. For example, an inventory update is not done if it only changes the database; it must also validate input, check permission, prevent conflicts, log old/new values, show success feedback, update dashboards/notifications if needed, and appear correctly in reports.

All Must items are either implemented or documented with clear demo-safe equivalent for externally dependent services such as SMS/cloud destination.

Every required screen has screenshot evidence for the user manual and presentation.

Every required export/report/PDF/backup feature produces a downloadable or visible output.

Every user role has a test account and verified access boundaries.

Final submission contains source code, README, ERD, SQL dump, manual PDF, technical docs, API docs, architecture diagram, slides, live demo URL, and test credentials.

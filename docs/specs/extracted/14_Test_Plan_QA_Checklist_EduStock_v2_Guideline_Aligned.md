# 14 Test Plan QA Checklist EduStock v2 Guideline Aligned

Source: `docs/specs/docx/14_Test_Plan_QA_Checklist_EduStock_v2_Guideline_Aligned.docx`

> Extracted from DOCX for implementation planning. The original v2 guideline-aligned DOCX remains the source of truth.

## Edustock

A Web-Based School Inventory and Equipment Borrowing Management System

Document 14: Test Plan / QA Checklist

Requirement traceability, manual QA cases, non-functional tests, demo evidence, and final sign-off

Field

Details

Prepared For

ITSD 82 - Web Software Tools Mini Project

System Type

Role-based Laravel web application with MySQL database

Revision Version

v2 - Guideline-Aligned Full Written Document

Prepared By

Project Team

Main Purpose

Provide implementation, testing, documentation, and demonstration guidance aligned with mandatory project criteria.

Guideline alignment: This revision expands testing for every mandatory guide area, including MFA, concurrent sessions, CAPTCHA, SSE/WebSocket notifications, storage warning, scheduled backups, report scheduling, favorite reports, custom report builder, optimistic locking, advanced data controls, impersonation, API docs, architecture diagram, live demo URL, and deliverables.

1. Document Purpose

This test plan defines how EduStock will be verified before class demonstration and final submission. It converts project criteria into testable procedures, expected results, evidence requirements, and sign-off conditions. The plan supports manual QA, Laravel feature testing, demonstration rehearsal, and documentation evidence collection.

2. Testing Objectives

Objective

Expected Result

Functional correctness

All required modules perform intended actions without broken workflows or incorrect data changes.

Role-based security

Users can only access modules and actions permitted by their role and assigned permissions.

Data integrity

Inventory quantities, borrowing statuses, returns, logs, reports, and backups remain consistent after transactions.

Security validation

Login, MFA, password reset, lockout, CAPTCHA, session timeout, CSRF, rate limiting, upload validation, and headers are checked.

User experience

Forms show validation, loading states, empty states, confirmations, auto-save, breadcrumbs, and responsive layouts.

Reporting and output

Reports, PDFs, Excel/CSV exports, scheduled reports, email reports, and favorite configurations work as expected.

Submission readiness

Source code, README, ERD, SQL dump, user manual PDF with screenshots, technical docs, 10-slide presentation, live demo URL, and test accounts are complete.

3. Test Environment

Component

Recommended Setup

Application

Laravel web application with Blade/Tailwind or Bootstrap and Chart.js.

Database

MySQL or MariaDB with seeded data.

Browser

Chrome primary; Edge/Firefox/Safari compatibility check where available.

Screen sizes

Desktop 1366x768 or higher, tablet simulation, mobile simulation.

Email

Mailtrap, local mail log, Gmail SMTP, or equivalent test SMTP.

SMS evidence

Real SMS gateway if available; otherwise simulated SMS log/table for critical alerts.

File storage

Local protected storage for uploads, backups, PDFs, exports, and import error reports.

Test accounts

Admin, Inventory Staff, Borrower/User, Auditor/Viewer.

Seed data

At least 20 items, 5 categories, low-stock items, overdue records, borrowing records, notifications, logs, and backups.

4. Requirements Traceability Matrix

Requirement Area

Coverage

Test IDs

Required Evidence

User Role Management

RBAC, permissions, statuses, profile avatar, password reset, admin-only advanced controls.

TC-UR-01 to TC-UR-12

Role matrix screenshot, blocked access, status change, avatar proof.

Authentication

Secure login, remember me, MFA/OTP, reset token, timeout, concurrent sessions, lockout, CAPTCHA.

TC-AUTH-01 to TC-AUTH-14

Login/log screenshots, email proof, CAPTCHA, lockout, session table.

Audit Logging

Authentication, transaction, error, access logs; old/new values; export; archive.

TC-AUD-01 to TC-AUD-10

Log viewer screenshots, exported CSV/Excel, archive filter.

Dashboard

User stats, transaction overview, system health, quick actions, recent activities, charts, date filters, AJAX refresh.

TC-DASH-01 to TC-DASH-08

Dashboard screenshots and chart refresh proof.

Notifications

Bell, unread count, mark read/delete, preferences, SSE/WebSocket, in-app/email/SMS critical path.

TC-NOTIF-01 to TC-NOTIF-12

Notification center, SSE update, email/SMS log.

Warning System

Failed-login warning, CAPTCHA, storage 85%, delete confirmation, bulk warning, timeout countdown.

TC-WARN-01 to TC-WARN-08

Warning modal/banner screenshots.

Backup System

Manual, scheduled database/files/full, destinations, email, integrity, retention.

TC-BACK-01 to TC-BACK-12

Backup file, checksum, schedule, email, retention page.

Import/Export

Templates, validation preview, duplicate detection, progress bar, error report, exports.

TC-IMP-01 to TC-EXP-08

Template, import preview, progress, error report, export files.

Reporting/PDF

Required reports, custom builder, scheduling, email, favorites, PDF/print.

TC-REP-01 to TC-REP-14

PDF sample, email proof, favorite config, schedule history.

CRUD/Validation/Data Controls

Soft delete, restore, optimistic locking, pagination, search, filters, sorting, bulk, column visibility.

TC-CRUD-01 to TC-DATA-12

Tables, conflict modal, restore proof.

Security/Performance

Rate limit, ORM, CSRF, XSS, HTTPS cookies, hashing, input sanitization, headers.

TC-SEC-01 to TC-SEC-12

Config/code screenshots and blocked request proof.

Deliverables

README, ERD, SQL dump, user manual PDF, API docs, architecture diagram, slides, URL, accounts.

TC-DOC-01 to TC-DOC-08

Final deliverables folder.

5. Detailed Test Cases - Authentication and Sessions

Test ID

Test Case

Steps

Expected Result

## Tc-Auth-01

Valid login

Login using active Admin credentials.

Admin reaches dashboard; login log is created.

## Tc-Auth-02

Invalid login

Enter wrong password for existing account.

Generic error appears; failed login log is created.

## Tc-Auth-03

CAPTCHA after 3 failures

Fail login three times.

CAPTCHA/additional verification appears; admin warning is created.

## Tc-Auth-04

Lockout after 5 failures

Fail login five times.

Account/IP is temporarily locked; critical/security log exists.

## Tc-Auth-05

Password policy

Try weak password during create/reset/change.

System rejects password without required complexity.

## Tc-Auth-06

Password reset

Request reset link and submit valid new password.

Token works once, expires according to policy, and reset is logged.

## Tc-Auth-07

## Mfa/Otp

Login as MFA-required account and enter valid OTP.

Dashboard access occurs only after OTP verification.

## Tc-Auth-08

Invalid OTP

Enter wrong/expired OTP.

System rejects OTP, logs failure, and limits attempts.

## Tc-Auth-09

Remember me

Login with remember me enabled then reopen browser.

Session persists according to secure token rules.

## Tc-Auth-10

Session timeout warning

Stay inactive until warning period.

Five-minute countdown appears, then logout occurs if ignored.

## Tc-Auth-11

Force logout all devices

Admin force-logs out a selected user.

Target sessions are invalidated and log entry appears.

## Tc-Auth-12

Concurrent sessions view

Admin opens active sessions/login history.

Device/IP/session records are visible.

## Tc-Auth-13

Suspended user

Try logging in as suspended user.

Login is blocked and event is logged.

## Tc-Auth-14

Logout security

Logout then use browser back button.

Protected pages cannot be accessed.

6. Detailed Test Cases - User Roles and Advanced Admin Management

Test ID

Test Case

Expected Result

## Tc-Ur-01

Admin creates user account.

User is created, role assigned, status active, audit log created.

## Tc-Ur-02

Admin changes user role and permissions.

Updated permissions apply and old/new role values are logged.

## Tc-Ur-03

Admin suspends and reactivates user.

Suspended user cannot login; reactivated user can login.

## Tc-Ur-04

Borrower opens /admin/users manually.

System returns 403 or safe redirect and logs denied access.

## Tc-Ur-05

Auditor attempts create/edit/delete item.

Write action is blocked; read-only access remains.

## Tc-Ur-06

Profile avatar upload.

Valid image succeeds; invalid type/size/dimension fails.

## Tc-Ur-07

Bulk user import/export.

Admin imports/exports users with validation and log.

## Tc-Ur-08

View login history/device info.

Admin sees login records for selected user.

## Tc-Ur-09

User impersonation.

Admin enters impersonation mode with visible banner and audit log.

## Tc-Ur-10

End impersonation.

Admin exits impersonation and audit log shows start/end.

## Tc-Ur-11

Prevent deletion of last admin.

System blocks action or requires safe replacement.

## Tc-Ur-12

User activity analytics.

Admin sees last active and feature usage indicators.

7. Detailed Test Cases - Audit, Notifications, and Warnings

Test ID

Test Case

Expected Result

## Tc-Aud-01

Create item audit log.

Log records actor, module, action, new values, IP, timestamp.

## Tc-Aud-02

Update item audit diff.

Log shows old value to new value.

## Tc-Aud-03

Soft delete and restore logs.

Delete and restore create separate audit records.

## Tc-Aud-04

Search/filter logs.

Admin filters by date, user, module, action, severity.

## Tc-Aud-05

Export logs.

Filtered log viewer exports Excel/CSV file.

## Tc-Aud-06

90-day archive rule.

Archive filter/retention rule is visible; test old record can be archived.

## Tc-Notif-01

Bell unread count.

New notification increases unread count.

## Tc-Notif-02

SSE/WebSocket update.

Unread count updates without manual page reload.

## Tc-Notif-03

Mark read/delete.

Notification status changes and deleted item disappears according to rules.

## Tc-Notif-04

Notification preferences.

User can configure allowed categories.

## Tc-Warn-01

Low stock warning.

Item below threshold creates warning badge and notification.

## Tc-Warn-02

Storage 85 percent warning.

Admin sees storage warning and email evidence.

## Tc-Warn-03

Deletion password re-entry.

Sensitive delete requires password confirmation.

## Tc-Warn-04

Bulk operation impact summary.

Bulk action modal shows affected count before proceeding.

## Tc-Warn-05

Critical alert SMS/simulated SMS.

Critical alert records in-app, email, and SMS/simulated SMS proof.

8. Detailed Test Cases - Inventory, Borrowing, CRUD, and Data Controls

Test ID

Test Case

Expected Result

## Tc-Crud-01

Create inventory item.

Item appears in list; stock movement and audit log created.

## Tc-Crud-02

Required field validation.

Missing required fields show accessible errors; record not saved.

## Tc-Crud-03

Update item.

Changed values save and audit diff appears.

## Tc-Crud-04

Soft delete item.

Item moves to deleted/archive view, not permanently removed.

## Tc-Crud-05

Restore item.

Admin restores item and restore log appears.

## Tc-Crud-06

Cascade delete warning.

System warns when action affects related records.

## Tc-Crud-07

Optimistic locking conflict.

Second editor receives conflict message and cannot overwrite silently.

## Tc-Data-01

Pagination selector.

10/25/50/100 row options work.

## Tc-Data-02

Global and column search.

Search filters visible records correctly.

## Tc-Data-03

Date/status/category filters.

Filters return expected records.

## Tc-Data-04

Sorting.

Column headers sort ascending/descending.

## Tc-Data-05

Bulk delete/export/status.

Bulk action works only after warning confirmation.

## Tc-Data-06

Column visibility.

User can show/hide columns and preference is retained.

## Tc-Bor-01

Borrower submits request.

Request is pending and staff notification appears.

## Tc-Bor-02

Staff approves/rejects.

Status changes, notification sent, audit log created.

## Tc-Bor-03

Release and return item.

Stock/status updates correctly and return record is stored.

## Tc-Bor-04

Overdue detection.

Overdue record appears on dashboard/report and reminder notification is sent.

9. Detailed Test Cases - Import, Export, Reports, PDF, and Backup

Test ID

Test Case

Expected Result

## Tc-Imp-01

Download import template.

CSV/Excel template downloads for users/items.

## Tc-Imp-02

Valid import.

Valid rows import successfully; progress shows counts.

## Tc-Imp-03

Invalid import preview.

Errors are previewed before saving invalid rows.

## Tc-Imp-04

Duplicate detection.

Duplicate rows are detected and handled according to rules.

## Tc-Imp-05

Download error report.

Failed rows export to error report file.

## Tc-Exp-01

Export current view.

Filtered records export to Excel/CSV/PDF.

## Tc-Rep-01

User Activity Report.

Filters work and PDF/Excel outputs are generated.

## Tc-Rep-02

Transaction Summary Report.

Chart and summary values match sample data.

## Tc-Rep-03

Audit Trail Report.

Old/new values appear in exported report.

## Tc-Rep-04

System Usage Statistics.

Monthly/quarterly/yearly filter generates graph report.

## Tc-Rep-05

Custom report builder.

Admin selects base, fields, filters, grouping, and output.

## Tc-Rep-06

Scheduled monthly report.

Schedule record exists; manual schedule run generates file.

## Tc-Rep-07

Email report.

Generated report is sent or logged as email evidence.

## Tc-Rep-08

Favorite report config.

Saved configuration can be reused.

## Tc-Pdf-01

Professional PDF template.

PDF has logo/header/footer/page number/date/signature placeholder.

## Tc-Back-01

Manual backup.

Admin creates backup; file exists and audit log appears.

## Tc-Back-02

Scheduled backup settings.

Weekly database, Sunday files, monthly full backup schedules are visible.

## Tc-Back-03

Backup destination.

Email/cloud/external destination is recorded or demo fallback documented.

## Tc-Back-04

Integrity verification.

File existence, size, checksum, and status are recorded.

## Tc-Back-05

30-day retention.

Retention display and expired/protected state appear.

10. Security and Performance Test Checklist

Test ID

Security / Performance Check

Expected Result

## Tc-Sec-01

Rate limiting: exceed configured login/request threshold.

System blocks or slows excessive attempts.

## Tc-Sec-02

SQL injection attempt in search/filter fields.

Input is handled safely through ORM/parameterized queries.

## Tc-Sec-03

XSS attempt in text fields.

Script is escaped/sanitized and not executed.

## Tc-Sec-04

CSRF missing token.

State-changing form request is rejected.

## Tc-Sec-05

Secure password hashing.

Database stores bcrypt/Argon2 hash, not plaintext/MD5/SHA1.

## Tc-Sec-06

Secure upload validation.

Invalid type, size, or dimension is rejected.

## Tc-Sec-07

Security headers.

HSTS, X-Frame-Options, X-Content-Type-Options, CSP or equivalent policy are configured.

## Tc-Sec-08

HTTPS secure cookies.

Secure, HttpOnly, SameSite settings are configured for production.

## Tc-Sec-09

Input sanitization.

HTML is stripped where not allowed.

## Tc-Sec-10

Page load performance.

Dashboard and table pages load acceptably with seeded data.

## Tc-Sec-11

Error handling.

Normal users do not see stack traces; admin receives error log/alert.

## Tc-Sec-12

Backup file access control.

Unauthorized users cannot download backup files.

11. Documentation and Deliverables Checklist

Test ID

Deliverable

Required Evidence

## Tc-Doc-01

Source Code GitHub repository with README.

Repository URL and working setup commands.

## Tc-Doc-02

Database Schema.

ER Diagram image plus SQL dump file.

## Tc-Doc-03

User Manual PDF with screenshots.

Final PDF with actual interface screenshots, not placeholders.

## Tc-Doc-04

Technical Documentation.

Architecture diagram plus API docs/route catalog.

## Tc-Doc-05

Presentation.

10-slide deck demoing features.

## Tc-Doc-06

Live Demo URL.

Deployed application URL opens successfully.

## Tc-Doc-07

Test Accounts.

Admin and user credentials plus staff/auditor if used.

## Tc-Doc-08

Screenshot evidence folder.

Images for dashboard, roles, logs, reports, backup, import/export, security tests.

12. Defect Log Template

Defect ID

Date

Module

Description

Severity

Status

Assigned To

Resolution Notes

## Def-001

Critical/High/Medium/Low

Open/In Progress/Fixed/Deferred

## Def-002

Critical/High/Medium/Low

Open/In Progress/Fixed/Deferred

## Def-003

Critical/High/Medium/Low

Open/In Progress/Fixed/Deferred

13. Exit Criteria and Final QA Sign-Off

All critical and high-priority required features pass or have instructor-approved fallback documentation.

All user roles are tested using separate accounts.

At least one complete borrowing workflow is demonstrated from request to approval, release, return, audit log, notification, and report.

Required reports generate PDF and Excel output.

Manual backup works and scheduled backup configuration is visible.

Security controls including lockout, CAPTCHA, CSRF, password policy, session timeout, and role restrictions are tested.

Final deliverables are prepared: source code, ERD, SQL dump, user manual PDF, technical documentation, 10-slide presentation, live demo URL, and test accounts.

Sign-off Item

Name / Role

Date

Signature / Confirmation

Developer QA Completed

Presenter Demo Rehearsed

Documentation Checked

Final Submission Ready

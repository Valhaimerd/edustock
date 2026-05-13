# 02 Software Requirements Specification EduStock v2 Guideline Aligned

Source: `docs/specs/docx/02_Software_Requirements_Specification_EduStock_v2_Guideline_Aligned.docx`

> Extracted from DOCX for implementation planning. The original v2 guideline-aligned DOCX remains the source of truth.

## Document 02

Software Requirements Specification

EduStock: A Web-Based School Inventory and Equipment Borrowing Management System

ITSD 82 - Web Software Tools Mini Project

System Name

EduStock

Full Title

EduStock: A Web-Based School Inventory and Equipment Borrowing Management System

Document Type

Software Requirements Specification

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

This Software Requirements Specification defines the functional, non-functional, data, security, reporting, and user experience requirements for EduStock. This revision treats the mandatory mini project criteria as required system behavior. Optional wording is reserved only for bonus features beyond the criteria.

1. Introduction

1.1 System Name

EduStock: A Web-Based School Inventory and Equipment Borrowing Management System.

1.2 Problem Statement

Schools that use paper records or spreadsheets for equipment and supply monitoring often experience inaccurate stock counts, missing accountability, delayed borrowing approval, unclear return status, weak audit trails, and difficult report preparation. EduStock centralizes these records and workflows into a secure web application.

1.3 Product Scope

EduStock will manage users, roles, permissions, authentication, inventory items, categories, locations, stock movements, borrowing requests, returns, notifications, warnings, audit logs, dashboards, imports, exports, reports, PDFs, backups, site settings, security controls, and required project deliverables.

1.4 Definitions

Term

Definition

## Rbac

Role-Based Access Control; users receive access based on roles and permissions.

## Mfa

Multi-Factor Authentication; for EduStock, the required method is email OTP.

## Sse

Server-Sent Events; the official real-time notification method for EduStock.

## Crud

Create, Read, Update, Delete; all CRUD actions require validation, feedback, audit logs, and soft delete where appropriate.

Optimistic Locking

A conflict-prevention method using a version field to stop overwriting another user's recent edits.

Audit Log

A traceable record of who did what, when, where, and what changed.

2. Overall Description

Item

Description

Product Perspective

EduStock is a standalone Laravel-based web application for school inventory and borrowing management.

User Classes

Administrator, Inventory Staff, Borrower/User, Auditor/Viewer.

Operating Environment

Laravel, PHP 8.2+, MySQL/MariaDB, Blade, Bootstrap or Tailwind, Chart.js, SMTP, queues, scheduler, and deployed web hosting.

Major Constraints

The system must be web-based, responsive, secure, role-restricted, auditable, reportable, and deployable with a live demo URL.

Assumptions

Seed data, test accounts, SMTP or mail logs, sample import files, backup sample records, and screenshot evidence will be prepared before final submission.

3. Functional Requirements

Priority values in this SRS use Must for criteria-required features, Should for highly recommended support features, and Bonus for extensions beyond the guide. In this revision, features directly listed in the guide are marked Must.

3.1 User Role Management Requirements

## Id

Requirement

System Behavior

Acceptance Criteria

## Ur-001

## Rbac

System shall restrict modules and actions using role-based access control.

Users cannot access pages or actions outside their role; backend middleware blocks URL manipulation.

## Ur-002

Minimum Role Set

System shall include Administrator and Standard User equivalents, plus specialized Inventory Staff and Auditor/Viewer roles.

Four seeded roles exist and navigation/actions differ by role.

## Ur-003

Permission Assignment

Administrator shall assign permissions per module and action.

Permissions can be created, granted, revoked, and reflected in UI and backend checks.

## Ur-004

User Status Management

Administrator shall set accounts as Active, Inactive, or Suspended.

Inactive/suspended users cannot log in and attempts are logged.

## Ur-005

Profile and Avatar

Users shall manage profile details and upload validated avatar images.

Valid avatar is saved; invalid type/size/dimensions are rejected.

## Ur-006

Password Reset Support

Users shall recover passwords using secure token-based email reset.

Reset token expires and cannot be reused.

3.2 Authentication Requirements

## Id

Requirement

System Behavior

Acceptance Criteria

## Auth-001

Secure Login

System shall support email/username and password login with encrypted password storage.

Valid credentials log in; invalid credentials show generic error; passwords are hashed by bcrypt/Argon2.

## Auth-002

Remember Me

System shall support persistent login sessions.

Remember-me token works according to configured session rules and is invalidated on logout.

## Auth-003

MFA/Email OTP

System shall require OTP by email for Administrator and any role configured by security settings.

User cannot access dashboard until valid OTP is entered.

## Auth-004

Password Recovery

System shall send secure token-based reset links through email.

Expired, reused, or invalid token is rejected.

## Auth-005

Session Timeout

System shall time out inactive sessions and warn users before expiration.

A five-minute countdown appears and logout occurs after inactivity.

## Auth-006

Concurrent Session Handling

Administrator shall view active sessions and force logout a user from all devices.

Target user session is invalidated and audit log records the action.

## Auth-007

Account Lockout

System shall temporarily lock an account after five failed login attempts.

Lockout message appears and security alert/log is created.

## Auth-008

Password Policy

System shall enforce at least 8 characters with uppercase, lowercase, number, and special character.

Weak passwords are rejected on creation, change, and reset.

3.3 Audit Logging and Transaction Tracking Requirements

## Id

Requirement

System Behavior

Acceptance Criteria

## Aud-001

Authentication Logs

System shall log login, logout, failed login, lockout, password reset, MFA, and session events.

Log shows user if known, IP, user agent/device, result, timestamp, and reason.

## Aud-002

Transaction Logs

System shall log all CRUD, approval, rejection, release, return, import, export, backup, and settings actions.

Each log includes actor, module, action, record type, record ID, status, and timestamp.

## Aud-003

Old/New Value Diff

System shall store old and new values for updates to important records.

Audit detail page shows changed fields before and after update.

## Aud-004

Error Logs

System shall record errors with severity and stack reference while hiding details from regular users.

Admin can view error summaries; user sees safe message.

## Aud-005

Access Logs

System shall record important page visits and feature usage.

Admin/Auditor can filter visits by user, module, route, and date.

## Aud-006

Log Viewer and Export

System shall provide searchable, filterable, exportable logs for Admin and permitted Auditor.

Filtered logs export to Excel/CSV and optionally PDF.

## Aud-007

Log Retention

System shall auto-archive logs older than 90 days.

Log management shows active/archived records and retention rule.

## Aud-008

Suspicious Indicators

System shall visually indicate suspicious activities.

Repeated failed logins, unusual export, denied access, and backup failure show warning/critical badges.

3.4 Dashboard Requirements

## Id

Requirement

System Behavior

Acceptance Criteria

## Dash-001

User Statistics

Dashboard shall show total users, active users, suspended users, active now, and new registrations.

Cards and charts display correct counts.

## Dash-002

Transaction Overview

Dashboard shall show daily, weekly, and monthly borrowing/return/stock activity graphs.

Chart updates using selected date range.

## Dash-003

System Health

Dashboard shall show uptime indicator, database size, storage usage, backup status, and error rate.

System health widget is visible to Admin.

## Dash-004

Quick Actions

Dashboard shall show shortcut buttons for allowed tasks.

Buttons route only to permitted modules.

## Dash-005

Recent Activities

Dashboard shall show recent system actions in descending order.

Activity feed shows action, user, module, and timestamp.

## Dash-006

Performance Metrics

Dashboard shall show page load time and error rate summaries.

Metrics display and update after refresh.

## Dash-007

Interactive Charts and AJAX

Dashboard shall use Chart.js or equivalent and refresh data without full page reload.

Date filters and refresh button update widgets asynchronously.

## Dash-008

Responsive Grid

Dashboard shall be usable on desktop, tablet, and mobile.

Cards and charts reflow correctly at tested widths.

3.5 Notification and Warning Requirements

## Id

Requirement

System Behavior

Acceptance Criteria

## Notif-001

Notification Bell

System shall display a notification bell with unread count badge.

Unread count changes when notifications are read/deleted.

## Notif-002

System Notifications

System shall show toasts/popups for successful operations.

Create/update/delete/approve/return actions show immediate feedback.

## Notif-003

Warning Alerts

System shall send in-app and email alerts for low stock, failed login attempts, overdue returns, and backup failures.

Responsible users receive alert record and email evidence.

## Notif-004

Critical Alerts

System shall deliver critical alerts through in-app, email, and SMS or simulated SMS log if no provider is available.

Critical alert shows delivery status for each channel.

## Notif-005

Reminder Notifications

System shall send reminders for due dates, overdue returns, scheduled reports, and pending approvals.

Reminder is visible in notification center and email log.

## Notif-006

Preferences

Users shall manage notification preferences within allowed categories.

Preference changes affect future notifications and are logged.

## Notif-007

Real-Time Updates

System shall use Server-Sent Events for real-time notification updates.

Notification bell updates without manual page reload.

## Warn-001

Failed Login Warning

System shall trigger warning after at least 3 failed login attempts.

Admin receives warning and CAPTCHA is shown or required.

## Warn-002

Storage Warning

System shall warn Admin when storage usage reaches 85 percent.

Dashboard/alert page shows storage warning and cleanup suggestion.

## Warn-003

Deletion and Bulk Warnings

System shall require confirmation and password re-entry for sensitive deletion and show impact summary for bulk actions.

Modal displays affected record count and requires confirmation.

## Warn-004

Session Expiration Warning

System shall show a five-minute countdown before timeout.

User can extend session or is logged out when timer ends.

3.6 Backup Requirements

## Id

Requirement

System Behavior

Acceptance Criteria

## Back-001

Database Backup

System shall support weekly database backup at 2:00 AM.

Backup record shows database type, timestamp, status, file size, destination, and result.

## Back-002

File Upload Backup

System shall support weekly file upload backup every Sunday.

Avatar, item image, report, and upload directories are included or listed in backup scope.

## Back-003

Full System Backup

System shall support monthly compressed full system backup.

Archive includes database dump plus key storage directories.

## Back-004

Destination Rules

System shall support email attachment/summary, configured cloud storage, and external-drive destination reference according to backup type.

Backup screen shows destination status and delivery evidence.

## Back-005

Manual Backup

Administrator shall trigger one-click manual backup.

Backup Now creates downloadable backup and log record.

## Back-006

Integrity Verification

System shall check file existence, non-zero size, and checksum where possible.

Verification result is stored in backup record.

## Back-007

Retention Display

System shall display and enforce a 30-day retention policy.

Backup list shows active, expired, protected, and deleted states.

3.7 Import, Export, Report, and PDF Requirements

## Id

Requirement

System Behavior

Acceptance Criteria

## Imp-001

Import Templates

System shall provide Excel/CSV templates for users and inventory items.

Template can be downloaded and contains required columns.

## Imp-002

Validation Preview

System shall validate imported files before saving records.

Preview shows valid rows and errors.

## Imp-003

Duplicate Handling

System shall detect duplicate users, asset codes, categories, and item identifiers.

Duplicates are rejected, skipped, or marked for update based on selected rule.

## Imp-004

Progress and Error Report

System shall show import progress and success/failure count and allow error report download.

Import result includes total, successful, failed, and error file.

## Exp-001

Export Formats

System shall export Excel, CSV, PDF, and optional JSON/XML where applicable.

Current filtered view can be exported.

## Rep-001

Required Reports

System shall generate User Activity, Transaction Summary, Audit Trail, System Usage Statistics, and Custom Report Builder outputs.

Each report supports required filters and output formats.

## Rep-002

Domain Reports

System shall generate Inventory Summary, Low Stock, Borrowing, Overdue Return, Damaged/Lost, Stock Movement, and Backup History reports.

Reports show filtered data and summary cards.

## Rep-003

Report Scheduling

System shall auto-generate scheduled monthly reports.

Admin can configure schedule and view generated report history.

## Rep-004

Email Reports

System shall email reports automatically to selected recipients.

Email log or SMTP evidence shows report delivery.

## Rep-005

Favorite Report Configurations

System shall save favorite report filters and configurations.

Saved configuration can be reused and edited.

## Pdf-001

PDF Template

PDFs shall include logo, title, header/footer, page numbers, generation date, prepared-by line, and optional signature placeholder.

Downloaded PDF shows professional formatting and print preview works.

3.8 CRUD, Validation, Data Control, and Admin Requirements

## Id

Requirement

System Behavior

Acceptance Criteria

## Crud-001

CRUD Feedback

Create/read/update/delete actions shall show user feedback and generate relevant logs.

Success toast, redirect/detail page, changed-field highlight, and audit log appear.

## Crud-002

Soft Delete and Restore

Business records shall use soft delete and Admin restore where appropriate.

Deleted items appear in trash/archive and can be restored.

## Crud-003

Cascade Warning

System shall warn when action affects related records.

Delete modal shows affected borrowing/history/report references.

## Crud-004

Optimistic Locking

System shall prevent concurrent edit overwrites using row versioning on main editable records.

Conflict modal appears if another user updated the record first.

## Val-001

Validation

System shall validate required fields, email, phone, dates, numbers, files, and uniqueness on client and server.

Invalid submissions show inline accessible errors and are not saved.

## Ux-001

UX Enhancements

Forms shall support inline validation, spinners, auto-save draft, unsaved form warning, and accessible errors.

Long form shows auto-save state and warns before leaving unsaved page.

## Data-001

Advanced Controls

Tables shall support 10/25/50/100 pagination, global and column search, date/status/category filters, sorting, bulk actions, column visibility, and current-view export.

Inventory/user/log/report tables demonstrate these controls.

## Adm-001

Advanced User Management

Admin shall create/edit/delete users, assign roles, impersonate users, view login history/device info, force logout all devices, bulk import/export users, and view user analytics.

Admin user detail page contains these actions and logs them.

## Set-001

Site Settings

Admin shall configure branding, SMTP, security, backup, notifications, maintenance mode, and API settings.

Settings page stores and applies values.

3.9 Security, UI/UX, Documentation, and Deployment Requirements

## Id

Requirement

System Behavior

Acceptance Criteria

## Sec-001

Rate Limiting

System shall limit requests to a configured maximum such as 100 requests per minute per IP.

Rate limit middleware/config is visible and testable.

## Sec-002

SQL Injection Prevention

System shall use ORM or parameterized queries.

No raw unsafe SQL is used for user input.

## Sec-003

XSS/CSRF Protection

System shall use output encoding, CSP headers, and CSRF tokens for state-changing forms.

Invalid/missing CSRF token is rejected; scripts are escaped.

## Sec-004

HTTPS and Cookies

System shall support HTTPS enforcement and secure cookie flags in deployment.

Production config uses Secure, HttpOnly, and SameSite cookies.

## Sec-005

Security Headers

System shall apply HSTS, X-Frame-Options, X-Content-Type-Options, and CSP.

Response headers are visible in browser/network tools or config.

## Ui-001

Professional UI/UX

System shall be responsive, consistent, accessible, cross-browser compatible, and include loading states, empty states, breadcrumbs, and optional dark mode.

Screenshots show desktop/tablet/mobile and clean professional layout.

## Doc-001

Documentation

Project shall include code comments, README, user manual PDF with screenshots, API docs, architecture diagram, ERD, SQL dump, presentation, URL, and test accounts.

Submission folder contains all required deliverables.

4. Data Requirements

Data Area

Required Data

Identity and Access

users, roles, permissions, role_user/model_has_roles, permission mappings, user_sessions, password_reset_tokens, MFA tokens.

Inventory

categories, locations, items, item_images, stock_movements, item row_version, deleted_at for soft delete.

Borrowing

borrow_requests, borrow_request_items, return_records, overdue status, condition before/after, approver and borrower links.

Logging

audit_logs, login_logs, access_logs, error_logs, export_logs, import_batches/import_logs.

Notifications

notifications, notification_preferences, critical_alert_delivery_logs, SSE event channel records if needed.

Reports and Backups

saved_report_configs, report_schedules, generated_reports, backups, backup_destinations, settings.

5. Non-Functional Requirements

Quality Area

Requirement

Security

Authentication, authorization, hashing, CSRF, XSS protection, rate limiting, secure headers, secure file uploads, and auditability are mandatory.

Performance

Dashboard and table pages should load within acceptable demo time; long imports/exports/reports/backups should use jobs or visible loading states.

Usability

The interface must be simple enough for non-technical school staff, with breadcrumbs, status badges, clear labels, validation messages, and confirmation modals.

Reliability

The system must preserve data integrity during borrowing, returns, stock updates, import failures, and concurrent edits.

Maintainability

Use Laravel MVC, service classes, form requests, policies, reusable Blade components, migrations, seeders, and documented environment setup.

Compatibility

The system must work in Chrome, Firefox, Edge, and Safari, and be responsive for desktop, tablet, and mobile browser widths.

Accessibility

Forms, errors, navigation, buttons, and tables should follow accessible naming and readable contrast standards.

6. External Interface Requirements

User Interface: responsive web interface using Blade with Bootstrap or Tailwind, table controls, charts, modals, forms, print views, and role-specific navigation.

Database Interface: MySQL/MariaDB accessed through Laravel Eloquent ORM and migrations.

Email Interface: SMTP or mail log driver for OTP, password reset, alerts, scheduled reports, and backup notifications.

File Interface: Laravel Storage for avatars, item images, imports, exports, generated PDFs, and backups.

Real-Time Interface: Server-Sent Events endpoint for notification bell and unread count updates.

API Documentation Interface: route and endpoint catalog with request/response examples; Swagger/OpenAPI may be used for bonus polish.

7. Business Rules

1. Only Active users may access the system. Inactive, Suspended, Locked, or soft-deleted accounts are blocked.

2. Borrowers can only view and manage their own requests and profile information.

3. Inventory quantities cannot become negative through normal borrowing or stock operations.

4. Approved borrow requests must have an approver, approval timestamp, status, and audit log.

5. Returned items must record condition and returned quantity before the transaction is closed.

6. Records involved in operational history should be soft-deleted rather than permanently removed.

7. Sensitive values such as passwords, OTP codes, reset tokens, and API keys must never be stored in audit logs.

8. Bulk actions must show an impact summary before execution.

9. Main editable records must use optimistic locking to prevent overwriting another user's changes.

10. Reports and exports must respect role permissions and record export logs.

8. Acceptance Summary

EduStock is acceptable for final demonstration when all high-priority functional requirements are implemented, the seeded demo data proves the complete workflow, screenshots and exports are available, security controls can be shown, and all required deliverables are prepared.

End-to-end workflow can be shown: login -> dashboard -> item CRUD -> borrow request -> approval -> release -> return -> report -> audit log -> backup.

At least four test accounts are available: Admin, Inventory Staff, Borrower/User, Auditor/Viewer.

The GitHub repository includes source code, README, migrations, seeders, SQL dump, ERD, user manual PDF with screenshots, technical documentation, API docs, architecture diagram, 10-slide presentation, and live demo URL.

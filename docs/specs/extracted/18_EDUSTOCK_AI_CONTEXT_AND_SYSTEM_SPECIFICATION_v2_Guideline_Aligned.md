# 18 EDUSTOCK AI CONTEXT AND SYSTEM SPECIFICATION v2 Guideline Aligned

Source: `docs/specs/docx/18_EDUSTOCK_AI_CONTEXT_AND_SYSTEM_SPECIFICATION_v2_Guideline_Aligned.docx`

> Extracted from DOCX for implementation planning. The original v2 guideline-aligned DOCX remains the source of truth.

## Edustock

A Web-Based School Inventory and Equipment Borrowing Management System

Document 18: EduStock AI Context and System Specification

Canonical source-of-truth prompt and system rules for AI-assisted development

Field

Details

Prepared For

ITSD 82 - Web Software Tools Mini Project

System Type

Role-based Laravel web application with MySQL database

Revision Version

v2 - Fully Written Guideline-Aligned Document

Prepared By

Project Team

Primary Purpose

Provide final-deliverable guidance, implementation evidence, and consistent project context aligned with mandatory criteria.

Guideline alignment: This revision is intentionally strict. AI tools must not downgrade mandatory requirements into optional features. Required criteria must remain visible in generated code, UI, documentation, test cases, and demo scripts.

1. Purpose of This Document

This document is the canonical source-of-truth context for EduStock. It should be provided to AI tools, developers, UI generators, testers, documentation writers, and presenters before requesting code, diagrams, prompts, test cases, screenshots, or deployment instructions. Its purpose is to prevent inconsistent assumptions and keep all project outputs aligned with the same system scope and mini project criteria.

2. System Identity

Item

Specification

System Name

EduStock

Full Title

EduStock: A Web-Based School Inventory and Equipment Borrowing Management System

Domain

School inventory, asset tracking, equipment borrowing, returns, reports, audit logs, notifications, backups, and administrative monitoring.

System Type

Role-based administrative Laravel web application with MySQL database.

Primary Value

Improve inventory accuracy, borrowing accountability, automated reporting, security, and data integrity.

Deployment Target

A working web application with live demo URL, GitHub repository, SQL dump, ERD, technical documentation, user manual PDF with screenshots, presentation, and test accounts.

3. Non-Negotiable Project Rules for AI Tools

Do not change the project domain away from school inventory and equipment borrowing.

Use Laravel, MySQL/MariaDB, Blade, Bootstrap or Tailwind, Chart.js, Laravel Mail, Laravel Scheduler, and standard Laravel security features unless the team explicitly approves a change.

Treat RBAC, authentication, MFA/OTP, concurrent sessions, audit logs, dashboard, notifications, warnings, backups, import/export, reports, PDF, CRUD standards, validation, data controls, admin management, settings, security, UI/UX, documentation, live URL, and test accounts as required.

Use Server-Sent Events or WebSocket for real-time notification behavior. SSE is the recommended default; AJAX polling may be a fallback only.

Do not mark required criteria as optional merely because they are advanced. Use phased implementation if necessary, but keep them documented and testable.

Do not store plaintext passwords, OTPs, reset tokens, API keys, SMTP passwords, or secrets in logs, code examples, screenshots, or documentation.

Enforce permissions in backend middleware/policies, not only by hiding UI buttons.

Use soft delete and restore for operational records. Permanent deletion should be avoided for records linked to history.

Every important action must produce user feedback, database effect, audit log, and notification when applicable.

Future documents, diagrams, prompts, test cases, and code should use the same table names, route concepts, role names, and workflow status values defined here.

4. Problem and Proposed Solution

Problem Area

Operational Issue

EduStock Response

Manual inventory records

Paper or spreadsheets may be duplicated, outdated, lost, or edited without trace.

Centralized item database, searchable tables, stock movement history, and audit logs.

Unclear borrowing accountability

Borrowed items may not clearly show borrower, approver, due date, condition, or return status.

Formal borrowing workflow with request, approval, release, return, status, remarks, and audit trail.

Slow reports

Staff manually count, filter, and prepare summaries.

Report center with filters, charts, PDF, Excel, CSV, email delivery, scheduling, and favorite configurations.

Weak monitoring

Low stock, overdue returns, failed logins, storage usage, and errors may be missed.

Dashboard widgets, notification bell, warning alerts, critical escalation, and log viewer.

Data loss risk

Databases, uploads, reports, and settings may not be backed up consistently.

Manual and scheduled backup management with destinations, retention, verification, and notifications.

Unauthorized actions

Shared files and weak controls allow users to access or change records outside responsibility.

RBAC, module permissions, backend policies, authentication, session control, and audit logging.

5. User Roles

Role

Main Responsibility

Required Access Logic

Administrator

Full system owner and evaluator-facing control account.

All modules; user management; role/permission assignment; status management; impersonation; force logout; reports; audit logs; backups; settings; maintenance; imports/exports; API settings.

Inventory Staff

Operational inventory and borrowing handler.

Inventory CRUD, stock movements, item images, borrow approval/rejection, release, returns, import/export inventory, operational reports, notifications, own profile.

Borrower/User

Regular user requesting equipment.

Own profile, available item browsing, borrow request creation, own request status, own history, own notifications. No access to other users records.

Auditor/Viewer

Read-only monitoring and compliance role.

View assigned dashboards, inventory records, reports, logs, and activity history. No create/update/delete/approve/settings/backup actions unless specifically authorized as view-only.

6. Required Modules and Mandatory Behaviors

Module

Mandatory Behaviors

Authentication

Email/username login, hashed passwords, Remember Me, password recovery, email OTP/MFA, password policy, failed-login warning, CAPTCHA after threshold, lockout after five failed attempts, session timeout, concurrent session handling, force logout.

User and Role Management

Create/edit/delete users, assign roles and module permissions, active/inactive/suspended status, profile and avatar, login history, device info, impersonation, bulk import/export, user activity analytics.

Inventory Management

Categories, locations, items, item images, quantity, low-stock threshold, condition, status, soft delete, restore, cascade warning, optimistic locking, stock movement tracking.

Borrowing and Returns

Request creation, approval, rejection, release, return, overdue detection, damaged/lost marking, user history, staff remarks, status transitions, notifications, logs.

Dashboard

User statistics, transaction overview, system health, quick actions, recent activities, performance metrics, charts, date filters, AJAX refresh, responsive grid.

Notifications and Alerts

In-app toast, notification bell, unread badge, mark read/delete, user preferences, SSE/WebSocket updates, email alerts, simulated SMS log for critical alerts if real SMS is unavailable.

Audit Logs

Authentication logs, transaction logs with old/new values, error logs, access logs, searchable/filterable viewer, Excel/CSV export, 90-day archiving, suspicious indicators.

Import/Export

CSV/Excel templates, validation preview, duplicate detection, progress bar, success/failure count, failed-row error report, Excel/CSV/PDF exports, optional JSON/XML API export.

Reports and PDFs

User activity, transaction summary, audit trail, system usage, custom report builder, inventory, low-stock, overdue, damaged/lost, backup history, scheduled monthly reports, email reports, favorite configurations, professional PDF templates.

Backup and Maintenance

Weekly database backup at 2:00 AM, weekly file backup Sunday, monthly full backup, manual backup, destination display, email/cloud/external drive plan, integrity verification, 30-day retention, maintenance mode.

Site Settings

Branding, email/SMTP, security policy, session timeout, 2FA enforcement, backup schedule, notification defaults, maintenance message, API settings/rate limits.

Security and Performance

Rate limiting at 100 requests/min/IP, ORM/parameterized queries, CSRF, XSS protection, CSP/security headers, HTTPS secure cookies, bcrypt/Argon2, input sanitization, secure uploads.

7. Canonical Workflows

Login and Security Workflow

User opens login page.

System checks maintenance mode.

User enters email/username and password.

System validates input, rate limit, hashed password, account status, and failed-attempt count.

After three failed attempts, system triggers warning/CAPTCHA behavior.

After five failed attempts, system temporarily locks account and notifies admin.

If MFA is enabled, system sends email OTP and requires verification.

After success, system creates session, records login log, loads role permissions, and opens role-specific dashboard.

Before timeout, system shows countdown and logs out inactive user if not continued.

Inventory Workflow

Admin or Staff creates or edits item with category, location, asset code, quantity, threshold, condition, status, and image.

System validates required fields, uniqueness, numbers, file type/size, and permissions.

System saves item, creates audit log, and shows toast.

Stock movement changes record old quantity, changed quantity, and new quantity.

Low-stock threshold creates alert and dashboard warning.

Optimistic locking prevents overwriting another user's recent edit.

Borrowing and Return Workflow

Borrower creates request for available item.

System validates availability, quantity, purpose, dates, duplicate active requests, and ownership.

Staff reviews and approves or rejects request with remarks.

Release changes status and adjusts/reserves stock.

Return processing records quantity, condition, return date, remarks, damaged/lost status, and handler.

System updates inventory, creates notifications, dashboard activity, and audit trail.

Report Workflow

User opens Report Center based on permission.

User chooses report type or Custom Report Builder.

System applies filters and previews results.

User exports PDF/Excel/CSV, emails report, saves favorite configuration, or schedules monthly report.

System logs generated report, export, email, and schedule events.

Backup Workflow

Admin opens Backup Management or scheduler starts task.

System creates pending backup record.

System generates database dump, file archive, or full system archive.

System verifies existence, size, checksum, and expected contents.

System updates backup status, destination, size, and result.

System sends success/failure notification and applies 30-day retention display.

8. Database Naming Standard

Table Group

Canonical Tables

Identity/RBAC

users, roles, permissions, role_user, role_permission, user_sessions, password_reset_tokens, mfa_tokens

Inventory

categories, locations, items, item_images, stock_movements

Borrowing

borrow_requests, borrow_request_items, return_records

Notifications

notifications, notification_preferences, notification_delivery_logs

Logs

audit_logs, login_logs, access_logs, error_logs

Reports

saved_report_configs, report_schedules, generated_reports

Import/Export

import_batches, import_rows, export_logs

Backups/Settings

backups, backup_destinations, settings, email_templates

Use one naming scheme consistently. Prefer return_records over returns to avoid reserved or ambiguous naming. Use role_user and role_permission for simple pivot tables unless adopting a package such as Spatie Permission, in which case document the package table names clearly.

9. UI/UX Direction

Professional school admin dashboard style with green, white, and dark slate palette.

Responsive desktop, tablet, and mobile layout.

Sidebar and topbar visible after login, role-specific navigation, breadcrumbs, page titles, status badges, and quick actions.

Tables must include search, filters, sorting, pagination, bulk action toolbar, column visibility, and export current view.

Forms must include red required markers, inline validation, loading spinners, auto-save draft for long forms, unsaved-change warning, and accessible error messages.

High-risk actions must use confirmation modals with impact summary and password re-entry where required.

Report/PDF views must be print-friendly with logo, header, footer, page numbers, generation date, and prepared-by/signature area.

10. Master AI Prompt

You are helping build EduStock, a Laravel + MySQL web-based school inventory and equipment borrowing management system for ITSD 82 - Web Software Tools. Treat this specification as the source of truth. Implement a role-based system with Administrator, Inventory Staff, Borrower/User, and Auditor/Viewer. Required modules include authentication, RBAC, user management, inventory, borrowing and returns, dashboard, notifications, warnings, audit logs, import/export, reports/PDF, backups, site settings, security, UI/UX, documentation, deployment, and testing.

Do not remove or downgrade mandatory project criteria. MFA/email OTP, account lockout, CAPTCHA threshold, session timeout, concurrent session handling, force logout, impersonation, SSE/WebSocket notifications, low-stock alerts, storage warning, scheduled reports, email reports, favorite reports, custom report builder, optimistic locking, auto-save drafts, backup verification, 30-day retention, 90-day log archiving, API documentation, ERD, architecture diagram, SQL dump, user manual PDF with screenshots, live demo URL, and test accounts must remain represented.

Use Laravel best practices: migrations, seeders, models, form requests, services, policies/gates, middleware, events/listeners, jobs, scheduler, queues, Blade components, Chart.js, PDF/export packages, secure file upload, CSRF, rate limiting, output escaping, password hashing, and security headers. Always provide full code for modified files and exact file paths when generating implementation code.

11. Implementation Roadmap

Phase

Main Work

Acceptance Gate

1. Foundation

Laravel setup, database, auth, roles, permissions, seeders, dashboard layout.

Users can login by role and access only allowed pages.

2. Inventory

Categories, locations, items, stock movements, images, soft delete, restore, low-stock alerts, data controls.

Staff can manage inventory and every change creates logs.

3. Borrowing

Borrow request, approval, rejection, release, return, overdue, damaged/lost, notifications.

End-to-end request to return workflow works.

4. Monitoring

Dashboard charts, notifications, SSE/WebSocket, audit/access/error logs, suspicious indicators.

Admin can monitor activity and export logs.

5. Reports/Import/Export

Import wizard, validation preview, error reports, exports, custom report builder, PDF, email, scheduling, favorites.

Required reports and outputs can be generated.

6. Backup/Settings/Security

Backup schedule, manual backup, verification, retention, settings, security headers, CAPTCHA, concurrent sessions, maintenance.

Admin can configure, secure, and back up system.

7. Documentation/Deployment

README, ERD, SQL dump, API docs, architecture diagram, user manual PDF, slides, live URL, QA evidence.

Final submission package is complete.

12. Deliverables to Preserve

Deliverable

Must Include

GitHub Source Code

Complete Laravel project, README.md, .env.example, migrations, seeders, tests, docs, screenshots.

Database Schema

Actual ERD image and SQL dump.

User Manual PDF

Actual screenshots, role-based instructions, troubleshooting, test accounts.

Technical Documentation

Architecture diagram, API docs, module descriptions, database design, security notes, deployment notes.

Presentation

10 slides demonstrating features and project value.

Live Demo URL

Working deployed application.

Test Accounts

Admin and User minimum; recommended Admin, Staff, Borrower, Auditor.

13. Consistency Checklist for Future AI Outputs

Check

Required Answer

Does the output preserve EduStock name and scope?

Yes.

Does it use Laravel + MySQL unless explicitly changed?

Yes.

Does it include the four roles and backend permission checks?

Yes.

Does it keep required features mandatory?

Yes.

Does it avoid real secrets and sensitive data?

Yes.

Does it produce audit logs for important actions?

Yes.

Does it include user feedback and notifications?

Yes.

Does it maintain database naming consistency?

Yes.

Does it support final demo evidence and documentation?

Yes.

Does it provide full code with paths when coding?

Yes.

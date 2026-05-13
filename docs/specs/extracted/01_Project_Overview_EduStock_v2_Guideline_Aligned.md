# 01 Project Overview EduStock v2 Guideline Aligned

Source: `docs/specs/docx/01_Project_Overview_EduStock_v2_Guideline_Aligned.docx`

> Extracted from DOCX for implementation planning. The original v2 guideline-aligned DOCX remains the source of truth.

## Document 01

Project Overview Document

EduStock: A Web-Based School Inventory and Equipment Borrowing Management System

ITSD 82 - Web Software Tools Mini Project

System Name

EduStock

Full Title

EduStock: A Web-Based School Inventory and Equipment Borrowing Management System

Document Type

Project Overview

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

This document provides a complete overview of EduStock for instructors, developers, testers, presenters, and AI-assisted development tools. It explains the real-life problem, affected stakeholders, root causes, operational inefficiencies, proposed solution, objectives, scope, users, modules, success measures, and project deliverables. This revision aligns the project concept with the mini project criteria by making all mandatory features explicit and testable.

1. Project Background

Schools commonly manage projectors, laptops, laboratory tools, sports materials, books, routers, cables, tablets, classroom supplies, and other equipment through paper forms, spreadsheet files, or informal verbal records. These methods may work for a small number of items, but they become unreliable when several users borrow and return items at different times.

When records are scattered across notebooks, spreadsheet files, office computers, and staff memory, the school has difficulty knowing which items are available, who borrowed an item, when it should be returned, whether it was damaged, and whether the stock level is already low. This affects accountability, reporting, and operational efficiency.

EduStock is proposed as a secure web-based school inventory and equipment borrowing management system. It centralizes inventory data, user roles, borrowing transactions, stock movements, audit logs, reports, alerts, backups, and site settings into one system that can be demonstrated through a live web application.

2. Real-Life Problem Scenario

The selected domain is school inventory and equipment borrowing. The problem scenario is that a school office, laboratory, or department still relies on manual records to track equipment and supplies. This creates frequent delays when users request items, makes it difficult to trace missing equipment, and forces staff to manually prepare reports for administrators or auditors.

Root Cause

Operational Inefficiency

Affected Stakeholders

EduStock Response

Manual item records

Paper logs and spreadsheets are updated late or inconsistently.

Inventory Staff, Administrators

Centralized inventory records with search, filters, stock movement history, and audit trails.

Unclear borrower accountability

Borrowed items may not be tied to a clear due date, borrower, approver, or return condition.

Borrowers, Staff, Auditors

Borrow request workflow with status tracking, due dates, approval logs, return records, and damaged/lost tagging.

Delayed reporting

Staff must count, sort, and summarize records manually.

Administrators, Auditors, Instructors

Report center with PDF, Excel, CSV, charts, scheduled monthly reports, and emailed reports.

Weak monitoring

Low stock, overdue returns, failed logins, and system problems may be noticed too late.

Administrators, Staff, Borrowers

Dashboard widgets, notification bell, SSE-based updates, warnings, email alerts, and SMS or simulated SMS for critical alerts.

Data loss risk

Records stored in one file or device may be lost, overwritten, or corrupted.

All users

Manual and scheduled backups with integrity checks, backup history, retention display, and destination rules.

3. Problem Statement

The main problem addressed by EduStock is the absence of a centralized, secure, automated, and traceable system for managing school inventory and equipment borrowing. Manual or spreadsheet-based procedures cause inaccurate stock information, missing transaction history, unclear accountability, delayed reports, weak auditability, and greater risk of data loss.

4. Proposed System

EduStock is a web-based system that allows authorized users to manage school inventory items, categories, locations, stock movements, borrowing requests, returns, damaged or lost items, notifications, reports, audit logs, backups, users, roles, permissions, and site settings. The system enforces role-based access control so each user only performs actions allowed by their role.

The system is designed as a complete mini project, not a simple CRUD prototype. It includes professional-grade requirements such as secure authentication, MFA through email OTP, account lockout, concurrent session handling, audit logs with old/new values, dashboards with interactive charts, real-time notification updates through Server-Sent Events, automated backups, import/export, scheduled reports, PDF generation, form validation, advanced data controls, site settings, and security/performance controls.

5. General and Specific Objectives

5.1 General Objective

To design and develop a secure, responsive, and web-based school inventory and equipment borrowing management system that automates inventory tracking, borrowing transactions, reporting, notification delivery, audit logging, backup monitoring, and administrative control.

5.2 Specific Objectives

1. To implement secure authentication with email/username login, encrypted password storage, remember-me sessions, token-based password recovery, email OTP/MFA, session timeout, concurrent session handling, account lockout, and password policy enforcement.

2. To implement role-based access control for Administrator, Inventory Staff, Borrower/User, and Auditor/Viewer roles with module-level permissions.

3. To provide user management features including account creation, role assignment, user status control, profile management, avatar upload, login history, force logout, impersonation, and bulk user import/export.

4. To allow authorized users to manage inventory categories, locations, items, stock quantities, item conditions, images, low-stock thresholds, soft deletion, restoration, and optimistic locking.

5. To automate the borrowing cycle from request creation to approval, rejection, item release, return processing, overdue detection, damaged/lost tagging, and borrowing history.

6. To provide dashboards with user statistics, transaction graphs, system health, quick actions, recent activities, performance metrics, date filters, responsive grid layout, and AJAX refresh.

7. To deliver in-app, email, and critical alert notifications through a notification bell, unread count, mark-as-read controls, preferences, and Server-Sent Events for real-time updates.

8. To implement context-aware warnings for failed login attempts, CAPTCHA trigger, storage capacity, deletion confirmation, password re-entry, bulk operations, cascade impact, and session expiration countdown.

9. To support automated database, file upload, and full system backups with configurable schedule, email notification, destination rules, integrity verification, and 30-day retention display.

10. To support import/export through Excel, CSV, PDF, and optional JSON/XML with templates, validation preview, duplicate detection, progress indicators, and downloadable error reports.

11. To generate user activity reports, transaction summaries, audit trail reports, system usage statistics, inventory reports, custom reports, scheduled monthly reports, emailed reports, and favorite report configurations.

12. To produce professional PDFs with logo, header/footer, page numbers, generation date, prepared-by line, optional signature placeholder, print optimization, download option, and email option.

13. To implement client-side and server-side validation, inline validation, loading states, auto-save drafts, unsaved form warnings, accessible error messages, advanced search/filter/sort/pagination/bulk actions, and column visibility controls.

14. To apply security and performance controls including rate limiting, ORM or parameterized queries, CSRF tokens, output encoding, CSP, HSTS, secure cookies, password hashing, input sanitization, and security headers.

15. To prepare required deliverables: GitHub source code with README, ERD, SQL dump, user manual PDF with screenshots, technical documentation with API docs and architecture diagram, 10-slide presentation, live demo URL, and test accounts.

6. Scope of the System

6.1 Included in Scope

Authentication, password recovery, MFA/OTP, lockout, session timeout, remember-me, and concurrent session handling.

RBAC with Administrator, Inventory Staff, Borrower/User, and Auditor/Viewer roles.

User management, role/permission management, profile management, avatar upload, impersonation, force logout, login history, and bulk user import/export.

Inventory item, category, location, image, stock movement, low-stock threshold, item status, condition tracking, soft delete, restore, and optimistic locking.

Borrow request creation, approval/rejection, release, return, overdue monitoring, damaged/lost handling, cancellation, and personal borrowing history.

Dashboard analytics with cards, charts, date range filters, AJAX refresh, recent activities, quick actions, system health, and performance metrics.

Notifications, warnings, critical alerts, notification preferences, notification bell, unread count, mark read/delete, and SSE-based real-time updates.

Audit logging for authentication, CRUD transactions, old/new values, errors, access logs, suspicious activities, export, archive, and retention.

Backup, maintenance mode, site settings, email settings, security settings, report scheduling, and PDF/export features.

Documentation, deployment, testing, ERD, SQL dump, API documentation, architecture diagram, screenshots, and presentation materials.

6.2 Excluded from Scope

Payment processing, e-commerce checkout, payroll, procurement accounting, and asset depreciation accounting.

Mandatory barcode/RFID hardware integration. Barcode fields may be included later, but physical scanners are not required for the first release.

Native Android or iOS application. The required delivery is a responsive web application. PWA support may be treated as a bonus.

Enterprise-grade cloud failover or disaster recovery. The project demonstrates scheduled backups, backup records, retention, and integrity checks.

Paid SMS gateway dependency. Critical SMS alerts can be implemented with a provider if available or represented by a simulated SMS log during academic demonstration.

7. Target Users and Stakeholders

Stakeholder

Role in the System

Primary Need

Administrator

Full system control, security settings, users, roles, reports, logs, backups, and site configuration.

Needs complete visibility, administrative safeguards, and evidence of accountability.

Inventory Staff

Daily inventory and borrowing operations.

Needs fast access to item records, stock movements, pending requests, approvals, returns, and operational reports.

Borrower/User

Equipment request and self-service tracking.

Needs a simple way to request items, view request status, receive reminders, and check personal history.

Auditor/Viewer

Read-only review and monitoring.

Needs access to logs, reports, and transaction history without altering records.

Instructor/Evaluator

Academic assessment.

Needs proof that the system satisfies the mini project criteria, documentation deliverables, and live demo requirements.

8. Main System Modules

Module

Description

Authentication

Login, logout, remember me, password recovery, OTP/MFA, lockout, session timeout, concurrent sessions.

User and Role Management

Users, roles, permissions, statuses, profile avatars, login history, force logout, impersonation, bulk user import/export.

Inventory Management

Categories, locations, items, stock movement, image upload, item status, low-stock thresholds, soft delete, restore, optimistic locking.

Borrowing and Returns

Requests, approval/rejection, release, return, overdue monitoring, damaged/lost tagging, borrower history.

Dashboard

User statistics, transaction overview, system health, quick actions, recent activities, performance metrics, charts, date filters, AJAX refresh.

Notifications and Alerts

Notification bell, unread count, toasts, in-app/email/SMS-critical alerts, preferences, SSE real-time updates, warning rules.

Audit Logging

Authentication logs, transaction logs, old/new values, error logs, access logs, filterable viewer, export, 90-day archiving.

Import and Export

Excel/CSV templates, validation preview, duplicate detection, progress bar, success/failure count, error report, Excel/CSV/PDF/JSON/XML outputs.

Reports and PDF

User activity, transaction summary, audit trail, system usage, custom report builder, scheduled monthly reports, emailed reports, PDF templates.

Backup and Maintenance

Manual/scheduled backups, cloud/external destination rules, integrity verification, success/failure emails, retention display, maintenance mode.

Site Settings

Branding, email/SMTP, security policy, backup schedule, notification defaults, maintenance message, API settings and rate limits.

Security and Performance

Rate limiting, ORM, CSRF, XSS protection, CSP/HSTS/security headers, HTTPS cookies, hashing, input sanitization, page performance metrics.

9. High-Level Workflow

1. User opens the EduStock login page. The system checks maintenance mode and displays a custom message if enabled.

2. User logs in with email/username and password. The system validates credentials, status, lockout, password hash, rate limit, and optional OTP/MFA.

3. System loads role permissions and redirects the user to the correct dashboard.

4. Authorized users perform module actions such as adding inventory, submitting requests, approving returns, importing records, exporting data, or generating reports.

5. System validates inputs, applies business rules, prevents unauthorized access, records database changes, and creates audit logs.

6. System updates dashboard counts, creates notifications, sends email or critical alert messages, and refreshes visible notification status through SSE.

7. Administrators review logs, reports, backups, user activity, system settings, and security warnings.

8. Scheduled jobs run backups, report generation, reminders, overdue checks, and log archiving.

9. User logs out or session expires. The system records the authentication event.

10. Mandatory Feature Alignment Summary

Criteria Area

EduStock Coverage

User Role Management

RBAC, module permissions, user status, profile avatar, password reset, advanced admin controls.

Authentication

Encrypted login, remember me, MFA/OTP, password recovery, session timeout, concurrent sessions, lockout, password policy.

Audit and Tracking

Authentication logs, CRUD logs, old/new values, errors, access logs, filter/export, 90-day archive, suspicious indicators.

Dashboard

User stats, transaction graphs, system health, quick actions, recent activities, performance metrics, AJAX refresh.

Notifications and Alerts

SSE notifications, bell/unread count, preferences, in-app/email/SMS-critical alerts, low-stock, failed login, storage, deletion, bulk, session warnings.

Backup

Weekly database backup at 2:00 AM, Sunday file backup, monthly full backup, email/cloud/external destination plan, integrity and retention.

Import/Export/Reports/PDF

Excel/CSV templates, validation, duplicates, progress, error report, user activity, transaction summary, audit trail, system usage, custom builder, scheduled/email reports, professional PDFs.

CRUD/Validation/Data Controls

Soft delete, restore, cascade warning, optimistic locking, inline validation, auto-save drafts, unsaved warning, pagination, search, filters, sorting, bulk actions, column visibility.

Settings/Security/UI/Docs

Branding, SMTP, security, backup, notification, maintenance, API settings, rate limiting, CSRF, XSS, secure headers, responsive UI, README, ERD, SQL dump, manual, technical docs, slides, URL, test accounts.

11. Recommended Technology Stack

Layer

Recommended Tool

Purpose

Backend Framework

Laravel 11 or 12

Provides routing, controllers, middleware, validation, queues, scheduler, mail, storage, authorization, and security helpers.

Database

MySQL or MariaDB

Fits relational data such as users, roles, permissions, items, requests, logs, backups, and reports.

Frontend

Blade with Bootstrap or Tailwind CSS

Practical for responsive admin screens, forms, tables, modals, and role-based layouts.

Charts

Chart.js

Supports interactive dashboard charts and report visualizations.

Real-Time Notifications

Server-Sent Events

Simpler than WebSockets but still supports real-time notification updates required by the guide.

## Pdf

Dompdf or Snappy

Generates reports, borrowing slips, and printable summaries.

Excel/CSV

Laravel Excel or CSV service

Supports imports, exports, templates, and error reports.

Email and Jobs

Laravel Mail, Queue, Scheduler

Supports OTP, password reset, alerts, report emails, backup notices, scheduled jobs, and heavier tasks.

12. Assumptions and Constraints

The development team will provide sample users, roles, inventory items, borrowing records, overdue records, notifications, and audit logs for demo evidence.

Email features require SMTP credentials or a mail sandbox such as a log driver or Mailtrap-like tool.

SSE will be the official real-time notification approach; AJAX polling may only be used as an emergency fallback and must be documented if used.

Cloud or external backup destinations should be configured when available. If unavailable, the system must still show destination fields, backup logs, and documented demo-safe fallback evidence.

SMS for critical alerts may use a real provider or a simulated SMS log when no paid gateway is available.

The system must be deployed or made accessible through a live demo URL before final submission.

13. Success Criteria

Success Area

Measure

Functional Completion

All major modules work with seeded data and can be demonstrated end-to-end.

Security

Unauthorized access is blocked; login security, MFA, lockout, session timeout, CSRF, rate limiting, hashing, and secure headers are implemented.

Traceability

Major actions create audit logs with user, module, action, old/new values where applicable, IP/device, timestamp, and severity.

Reporting Evidence

Reports, PDFs, exports, scheduled reports, emailed reports, and favorite report configurations can be shown.

Administrative Readiness

Users, roles, settings, backups, notification preferences, maintenance mode, and logs are manageable by Admin.

Submission Readiness

GitHub repository, README, ERD, SQL dump, user manual PDF with screenshots, technical documentation with API docs and architecture diagram, 10-slide deck, live demo URL, and test accounts are prepared.

14. Final Deliverables to Prepare

Source code in a GitHub repository with complete README.md and setup instructions.

Database schema package with visual ERD and SQL dump.

User manual exported as PDF with actual system screenshots.

Technical documentation with architecture diagram, API documentation, route/endpoint catalog, and implementation notes.

Presentation with 10 slides demonstrating major features and screenshots.

Live demo URL for the deployed application.

Test accounts for Administrator, Inventory Staff, Borrower/User, and Auditor/Viewer.

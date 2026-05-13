# 09 Technical Architecture EduStock v2 Guideline Aligned

Source: `docs/specs/docx/09_Technical_Architecture_EduStock_v2_Guideline_Aligned.docx`

> Extracted from DOCX for implementation planning. The original v2 guideline-aligned DOCX remains the source of truth.

## Edustock

A Web-Based School Inventory and Equipment Borrowing Management System

09 Technical Architecture

Document Type

09 Technical Architecture

Version

2.0 - Guideline-Aligned Revision

Prepared For

ITSD 82 - Web Software Tools Mini Project

Prepared By

Project Team

System Type

Laravel-based administrative web application

Source Basis

Mini Project Criteria Guide and EduStock Documentation Pack

Revision Focus

Make mandatory features explicit, testable, and demo-ready

Document Purpose

This revised document is written as a build-ready specification for EduStock. It aligns the project documentation with the mini project guide by treating required features as mandatory implementation targets instead of optional enhancements. It is intended for developers, testers, documentation writers, presenters, and AI-assisted development tools.

Table of Contents

This document uses numbered section headings. In Microsoft Word, insert or update an automatic Table of Contents after final editing if required by the team.

1. Architecture Purpose

This technical architecture defines how EduStock should be built as a secure, deployable, and maintainable Laravel web application. The architecture supports the full mini project scope: authentication, MFA, RBAC, audit logs, dashboard charts, SSE/WebSocket notifications, warning alerts, automated backups, import/export, scheduled reports, PDF generation, CRUD standards, validation, advanced data controls, admin management, site settings, security/performance, UI/UX, API documentation, architecture diagram, live demo URL, and test accounts.

2. Architectural Decision

Option

Decision

Reason

Laravel modular monolith

Recommended and required for this plan

Best balance of feasibility and feature coverage. One deployable app can still be organized into modules and service classes.

Microservices

Not recommended

Too much overhead for a 2-unit mini project and difficult to deploy/demo.

Pure frontend SPA + API backend

Not required

Increases integration work. Blade with AJAX/SSE is sufficient.

Static prototype only

Not acceptable

The criteria require real authentication, CRUD, logs, reports, imports, exports, backups, and deployment.

3. Recommended Technology Stack

Layer

Tool

Use in EduStock

Backend framework

Laravel 11 or 12

Routing, MVC, middleware, policies, validation, mail, queues, scheduler, storage, Blade views.

Language

## Php 8.2+

Server-side implementation.

Database

MySQL or MariaDB

Relational records, SQL dump deliverable, queries for reports and dashboards.

Frontend

Blade + Bootstrap 5 or Tailwind CSS

Responsive admin dashboard, forms, tables, modals, layouts.

Charts

Chart.js

Dashboard and report charts.

Real-time notifications

Server-Sent Events as primary; WebSocket acceptable alternative

Notification bell, warning alerts, and recent activity updates without manual refresh.

PDF generation

barryvdh/laravel-dompdf or Snappy

Professional reports, borrowing slips, audit PDFs, printable documents.

Excel/CSV

maatwebsite/excel or custom CSV service

Bulk import/export, error reports, filtered data output.

Authorization

Laravel policies/gates; optional Spatie Permission

Role and permission enforcement per module.

Mail

Laravel Mail + SMTP

Password reset, MFA OTP, alerts, scheduled reports, backup notifications.

Queue

Database queue for feasibility

Email, import, report generation, backup notifications.

Scheduler

Laravel Scheduler + cron or manual demo command

Weekly backups, monthly reports, log archive, overdue checks.

Deployment

Laravel-compatible hosting, VPS, Render/Railway where feasible

Live demo URL requirement.

4. High-Level Architecture Diagram

Figure 1. EduStock technical architecture diagram.

5. Layered Architecture

Layer

Responsibility

Examples

Routes

Map URLs to controllers and apply middleware

routes/web.php, admin route group, report route group, SSE route.

Middleware

Protect requests before controller logic

auth, verified, throttle, role, permission, session_timeout, security_headers, maintenance_check.

Controllers

Receive requests and call services

ItemController, BorrowRequestController, ReportController, UserController, BackupController.

Form Requests

Validate and authorize submitted data

StoreItemRequest, UpdateUserRequest, ApproveBorrowRequest, GenerateReportRequest.

Policies/Gates

Control action-level permissions

ItemPolicy, UserPolicy, ReportPolicy, BackupPolicy.

Services

Hold reusable business logic

InventoryService, BorrowingService, AuditService, NotificationService, ReportService, BackupService.

Models/ORM

Represent tables and relationships

User, Role, Permission, Item, BorrowRequest, ReturnRecord, AuditLog.

Events/Listeners

Trigger logs and notifications after actions

BorrowRequestApproved, LowStockDetected, BackupFailed.

Jobs

Process expensive operations asynchronously

SendReportEmail, ProcessImportBatch, GeneratePdfReport, RunBackup.

Views/Components

Render UI screens

Dashboard cards, data tables, modals, forms, PDF templates.

6. Proposed Folder Structure

app/
|-- Http/
| |-- Controllers/
| | |-- Admin/
| | |-- Inventory/
| | |-- Borrowing/
| | |-- Reports/
| | |-- ImportExport/
| | |-- Backups/
| | `-- Settings/
| |-- Middleware/
| `-- Requests/
|-- Models/
|-- Policies/
|-- Services/
| |-- AuditService.php
| |-- BackupService.php
| |-- BorrowingService.php
| |-- ImportService.php
| |-- InventoryService.php
| |-- NotificationStreamService.php
| |-- ReportService.php
| `-- SecurityService.php
|-- Events/
|-- Listeners/
|-- Jobs/
|-- Imports/
|-- Exports/
`-- View/Components/

resources/views/
|-- layouts/
|-- auth/
|-- dashboard/
|-- admin/users/
|-- admin/roles/
|-- inventory/items/
|-- borrowing/
|-- returns/
|-- reports/
|-- import-export/
|-- backups/
|-- settings/
|-- audit-logs/
|-- notifications/
|-- api-docs/
`-- pdf/

7. Module Architecture

Module

Main Components

Required Data

Authentication

Login, remember me, password reset, MFA/OTP, CAPTCHA, lockout, session timeout

users, login_logs, mfa_otps, password_reset_tokens, user_sessions.

User and Role Management

User CRUD, status, roles, permissions, avatar, login history, impersonation, force logout

users, roles, permissions, role_user, role_permission, user_sessions, audit_logs.

Inventory

Categories, locations, items, images, stock movements, soft delete, restore, optimistic locking

categories, locations, items, item_images, stock_movements.

Borrowing and Returns

Request, approval, rejection, release, return, overdue, damaged/lost handling

borrow_requests, borrow_request_items, return_records, notifications, audit_logs.

Dashboard

Cards, charts, system health, recent activities, date filters, AJAX refresh

users, items, borrow_requests, audit_logs, login_logs, backups.

Notifications

Bell, unread count, preferences, email alerts, critical SMS placeholder, SSE/WebSocket stream

notifications, notification_preferences.

Audit and Logs

Auth logs, CRUD diffs, access logs, errors, suspicious activity, export/archive

audit_logs, login_logs, access_logs, error_logs.

Import/Export

Templates, validation preview, duplicate handling, progress bar, error report, current view export

import_batches, import_errors, export_logs.

Reports/PDF

Required reports, custom builder, favorite configs, monthly schedules, email delivery, print CSS

saved_report_configs, report_schedules, generated_reports.

Backups/Maintenance

Manual backup, scheduled backup, destinations, integrity, retention, storage warning, maintenance mode

backups, backup_destinations, settings.

Site Settings

Branding, SMTP, password policy, MFA enforcement, rate limits, backups, notifications, API settings

settings, api_tokens, api_documentation_entries.

8. Request and Data Flow Scenarios

Login and RBAC Flow

User submits email/username and password.

Laravel validates request and rate limits IP/account.

System checks CAPTCHA requirement, lockout status, and active account status.

Password is verified with Laravel Hash.

MFA OTP is required for configured roles.

Session is regenerated, user_sessions is recorded, and RBAC permissions are loaded.

Login event is stored in login_logs and access is redirected to role dashboard.

Inventory Update Flow

Staff opens edit item screen and receives row_version.

Form request validates required fields, file rules, numeric bounds, and permission.

Service checks row_version to prevent concurrent overwrite.

Item is updated, stock movement is created when quantity changes, audit log stores old/new values.

Low stock rule triggers notification if threshold is reached.

Dashboard cards and SSE notification stream update.

Borrowing Approval Flow

Borrower submits request; system validates ownership, availability, date range, and duplicate active request.

Request is saved as pending and staff receives notification.

Staff approves or rejects with reason.

Approved requests reserve or deduct availability and create stock movement.

Borrower receives notification and the action appears in audit trail and reports.

Report Scheduling Flow

Admin creates or loads saved report configuration.

Admin selects monthly schedule and recipient emails.

Scheduler runs report job, generates PDF/Excel file, emails recipients, records generated_reports entry, and logs export/email result.

Backup Flow

Admin or scheduler starts database/file/full backup.

BackupService creates pending record, runs dump/archive, stores file, computes SHA-256 checksum, updates status.

Success/failure notification and audit log are created.

Retention cleanup checks records older than 30 days and logs affected files.

9. API Documentation Plan

The mini project deliverables require technical documentation with API docs. EduStock may be primarily server-rendered, but it must still document its internal AJAX/SSE/API-style endpoints. The API documentation may be a Blade page, Markdown file, or Swagger/OpenAPI-style file.

Endpoint Group

Example Routes

Documentation Requirement

Dashboard API

GET /api/dashboard/summary, GET /api/dashboard/charts

Document filters, response fields, auth requirement.

Notification Stream

GET /notifications/stream or /api/notifications/unread

Document SSE/WebSocket behavior and fallback.

Inventory AJAX

GET /api/items, POST /inventory/items/{id}/restore

Document permissions, request fields, response and errors.

Import Progress

GET /api/import-batches/{id}/progress

Document progress values, success/failure counts, error report path.

Reports

POST /reports/generate, POST /reports/schedules

Document filters, output formats, email options.

Backups

POST /admin/backups/run, GET /admin/backups/{id}/status

Document admin-only access and status values.

Security/Admin

POST /admin/users/{id}/force-logout, POST /admin/users/{id}/impersonate

Document admin-only safeguards and audit behavior.

10. Security and Performance Architecture

Control

Architecture Implementation

Rate limiting

Apply throttle middleware; default maximum 100 requests/minute per IP for general routes and stricter limits for login, OTP, password reset, import, export, and backups.

SQL injection prevention

Use Eloquent ORM/query builder and parameterized queries. Do not concatenate raw SQL from user input.

XSS protection

Escape Blade output by default, sanitize rich inputs, validate upload types, use CSP header.

CSRF protection

All state-changing forms use CSRF tokens. AJAX requests include CSRF header.

HTTPS and cookies

Secure cookies, HttpOnly, SameSite, session regeneration after login, HTTPS enforcement in production.

Security headers

HSTS, X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy, and CSP where feasible.

Performance

Database indexes, pagination, queue heavy work, cache settings, avoid loading huge tables without filters, asynchronous imports/exports.

11. Deployment Architecture and Final Deliverables

Deliverable

Architecture Support

Source Code and README

Repository includes Laravel app, migrations, seeders, README, .env.example, setup commands.

Database Schema

Migrations plus ERD image and SQL dump.

User Manual PDF

Screenshots from actual UI and instructions for each role.

Technical Documentation

Architecture diagram, API documentation, database notes, deployment guide.

Presentation

10 slides aligned with demo script and feature evidence.

Live Demo URL

Deployed Laravel app with seeded data and test accounts.

Test Accounts

Admin, Staff, Borrower/User, Auditor/Viewer with known demo credentials.

12. Implementation Order

Set up Laravel, database, authentication scaffold, and base layout.

Build RBAC roles, permissions, user status, profile, avatar, session control, force logout, and impersonation.

Build inventory categories, locations, items, stock movements, soft delete/restore, data controls, optimistic locking.

Build borrowing request, approval, release, return, overdue, damaged/lost workflow.

Build audit logs, access logs, error logs, notifications, and SSE/WebSocket stream.

Build dashboard cards, charts, date filters, system health, and quick actions.

Build imports/exports with templates, validation preview, duplicate detection, progress, and error report.

Build report center, custom builder, PDF templates, saved favorite reports, monthly schedule, and email reports.

Build backup management, destinations, integrity verification, retention, storage warning, and maintenance mode.

Finalize security headers, rate limits, deployment, API docs, user manual screenshots, SQL dump, presentation, and live demo URL.

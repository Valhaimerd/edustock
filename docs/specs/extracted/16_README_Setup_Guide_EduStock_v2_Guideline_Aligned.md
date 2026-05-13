# 16 README Setup Guide EduStock v2 Guideline Aligned

Source: `docs/specs/docx/16_README_Setup_Guide_EduStock_v2_Guideline_Aligned.docx`

> Extracted from DOCX for implementation planning. The original v2 guideline-aligned DOCX remains the source of truth.

## Edustock

A Web-Based School Inventory and Equipment Borrowing Management System

Document 16: README Setup Guide

Installation, configuration, repository, deployment, API documentation, and final submission guide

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

Guideline alignment: This document is written so it can be converted directly into README.md for the GitHub repository. It also identifies the live demo URL, test accounts, SQL dump, ERD, API documentation, and required deliverables expected during checking.

1. Project Summary

Item

Details

System Name

EduStock

Full Title

EduStock: A Web-Based School Inventory and Equipment Borrowing Management System

Problem Addressed

Manual tracking of school inventory and equipment borrowing causes inaccurate stock counts, missing accountability, delayed reports, and weak transaction history.

Solution

A Laravel web application with role-based access, secure authentication, inventory CRUD, borrowing workflow, dashboard, notifications, audit logs, reports, PDF generation, imports/exports, backups, site settings, and security controls.

Target Submission

GitHub repository with README, SQL dump, ERD, technical documentation, user manual PDF with screenshots, 10-slide presentation, live demo URL, and test accounts.

2. Recommended Technology Stack

Layer

Tool

Purpose

Backend

Laravel 11 or 12

Routes, controllers, validation, authentication, middleware, authorization, mail, scheduler, queues, storage, and Blade views.

Language

## Php 8.2+

Server-side implementation.

Database

MySQL or MariaDB

Stores users, roles, inventory, borrowing, logs, notifications, reports, backups, and settings.

Frontend

Blade with Bootstrap 5 or Tailwind CSS

Responsive dashboard, forms, tables, modals, and print pages.

Charts

Chart.js

Dashboard analytics and report charts.

## Pdf

barryvdh/laravel-dompdf or equivalent

Professional PDF reports, borrowing slips, audit reports, and print output.

Excel/CSV

maatwebsite/excel and custom CSV support

Bulk import, export current view, reports, and error reports.

Real-time notifications

Server-Sent Events or WebSocket; SSE recommended

Notification bell and alert updates without full page reload.

Mail

Laravel Mail with SMTP

Password reset, OTP, alerts, report delivery, and backup notifications.

Scheduler

Laravel Scheduler + cron

Scheduled backups, scheduled reports, log archiving, overdue reminders.

3. Repository Structure

The final repository should be organized using normal Laravel conventions plus folders for documents, screenshots, SQL dump, ERD, API documentation, and presentation files.

edustock/
|-- app/
| |-- Http/Controllers/
| |-- Http/Middleware/
| |-- Http/Requests/
| |-- Models/
| |-- Policies/
| |-- Services/
| |-- Events/
| |-- Listeners/
| |-- Jobs/
| |-- Imports/
| `-- Exports/
|-- database/
| |-- migrations/
| |-- seeders/
| `-- factories/
|-- resources/
| |-- views/
| |-- css/
| `-- js/
|-- routes/
| |-- web.php
| |-- api.php
| `-- console.php
|-- public/
|-- storage/
|-- tests/
|-- docs/
| |-- user-manual.pdf
| |-- technical-documentation.pdf
| |-- api-documentation.md
| |-- architecture-diagram.png
| |-- erd.png
| `-- sql-dump/edustock.sql
|-- screenshots/
|-- presentation/
|-- .env.example
|-- README.md
|-- composer.json
`-- package.json

4. Local Development Requirements

Requirement

Recommended Version

Purpose

## Php

8.2 or higher

Required for Laravel.

Composer

Latest stable

Installs PHP dependencies.

Node.js

18 or higher

Builds frontend assets through Vite.

## Npm

Included with Node.js

Installs frontend dependencies.

MySQL / MariaDB

MySQL 8+ or MariaDB 10+

Database server.

Git

Latest stable

Version control and GitHub submission.

Browser

Chrome primary; Firefox/Edge/Safari secondary

Testing and live demo.

SMTP / Mailtrap / Mail Log

Any working test mail setup

Password reset, OTP, reports, alerts, backup notices.

5. Fresh Installation Steps

Run these commands from the project root after cloning the repository.

git clone https://github.com/your-username/edustock.git
cd edustock
composer install
npm install
copy .env.example .env # Windows
# cp .env.example .env # macOS/Linux
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve

Browser URL: Open http://127.0.0.1:8000 after php artisan serve starts successfully.

6. Environment Configuration

APP_NAME=EduStock
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=edustock
DB_USERNAME=root
DB_PASSWORD=

MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@edustock.local
MAIL_FROM_NAME="EduStock"

QUEUE_CONNECTION=database
SESSION_LIFETIME=30
FILESYSTEM_DISK=public
BROADCAST_CONNECTION=log
NOTIFICATION_REALTIME_DRIVER=sse
BACKUP_RETENTION_DAYS=30
LOG_ARCHIVE_DAYS=90
RATE_LIMIT_PER_MINUTE=100

Never commit the actual .env file. Commit only .env.example with placeholder values. Do not expose SMTP passwords, API keys, cloud backup credentials, or database credentials in screenshots.

7. Database Setup and Seed Data

Data Requirement

Minimum Demo Records

Roles

Administrator, Inventory Staff, Borrower/User, Auditor/Viewer.

Permissions

Module permissions for users, roles, inventory, borrowing, reports, audit, settings, backups, import, export, restore, approve, and manage.

Users

At least four test accounts, one per role.

Inventory

At least 20 item records across categories and locations.

Borrowing records

Pending, approved, rejected, released, returned, overdue, damaged, and lost examples.

Logs and notifications

Sample authentication logs, transaction logs, access logs, notifications, low-stock alerts, and backup records.

Reports

At least one generated PDF, Excel, and CSV sample.

Backups

At least one successful manual backup and one scheduled-backup configuration record.

CREATE DATABASE edustock CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
php artisan migrate:fresh --seed

8. Required Test Accounts

Role

Email

Sample Password

Expected Access

Administrator

admin@edustock.test

Password@123

All modules, users, roles, settings, logs, reports, backups, import/export, security controls.

Inventory Staff

staff@edustock.test

Password@123

Inventory, stock movements, borrowing approvals, release, returns, operational reports, notifications.

Borrower/User

borrower@edustock.test

Password@123

Own profile, own requests, available item browsing, own history, notifications.

Auditor/Viewer

auditor@edustock.test

Password@123

Read-only reports, logs, inventory view, activity history, exports if allowed.

9. Development Commands

Task

Command

Start local server

php artisan serve

Run frontend development server

npm run dev

Build frontend assets

npm run build

Run migrations

php artisan migrate

Reset with seed data

php artisan migrate:fresh --seed

Run queue worker

php artisan queue:work

Run scheduler manually

php artisan schedule:run

Clear caches

php artisan optimize:clear

Generate SQL dump

mysqldump -u root -p edustock > docs/sql-dump/edustock.sql

Run tests

php artisan test

10. API Documentation Requirement

The final technical documentation must include an API documentation section even if the primary system uses Blade pages. At minimum, document internal JSON endpoints used for AJAX, SSE notifications, dashboard refresh, imports, reports, and exports. If API routes are exposed, include route method, URL, middleware, request fields, response example, and error format.

Endpoint Area

Example Route

Purpose

Authentication

POST /login, POST /logout, POST /password/email

Login, logout, password reset.

Dashboard

GET /api/dashboard/summary

AJAX dashboard cards and chart data.

Notifications

GET /notifications/stream or /api/notifications

SSE/WebSocket or fallback notification feed.

Inventory

GET /api/items, POST /inventory/items

Item listing and item creation if API is enabled.

Reports

POST /reports/generate, GET /reports/{id}/download

Report generation and file download.

Import/Export

POST /imports/items, GET /exports/{id}

Import wizard and export result retrieval.

Backups

POST /admin/backups, GET /admin/backups/{id}

Manual backup and backup history.

11. Deployment Checklist

Set APP_ENV=production and APP_DEBUG=false.

Configure APP_URL with the deployed live demo URL.

Use production database credentials and secure file permissions.

Run composer install --no-dev --optimize-autoloader.

Run php artisan migrate --force after database backup.

Run npm run build.

Run php artisan config:cache, route:cache, and view:cache if compatible.

Configure cron to run php artisan schedule:run every minute.

Configure queue worker or use sync driver only for demo-safe mode.

Configure SMTP for password reset, OTP, reports, backup notifications, and alerts.

Enable HTTPS, secure cookies, security headers, rate limiting, and CSRF protection.

Verify that live demo URL, test accounts, file uploads, PDF generation, export files, and backups work after deployment.

12. Final Submission Checklist

Deliverable

Required Content

Location in Repository

Source Code

Complete Laravel project with migrations, seeders, controllers, models, views, services, tests, and README.

Repository root.

Database Schema

ERD image plus SQL dump.

docs/erd.png and docs/sql-dump/edustock.sql.

User Manual

PDF with actual screenshots and role-based instructions.

docs/user-manual.pdf.

Technical Documentation

Architecture diagram, API docs, security notes, database design, and deployment notes.

docs/technical-documentation.pdf and docs/api-documentation.md.

Presentation

10 slides demonstrating key features.

presentation/edustock-presentation.pptx or PDF.

Live Demo URL

Deployed application accessible to evaluator.

README.md and submission form.

Test Accounts

Admin and User credentials minimum; recommended four roles.

README.md and user manual.

13. Troubleshooting

Problem

Likely Fix

Composer install fails

Check PHP version, extensions, internet connection, composer cache, and package compatibility.

Database connection fails

Verify DB_DATABASE, DB_USERNAME, DB_PASSWORD, MySQL service, and port.

Storage images do not show

Run php artisan storage:link and verify file disk configuration.

Email not sending

Check SMTP credentials, MAIL_* values, queue worker, and mail logs.

PDF generation fails

Check PDF package installation, view template errors, permissions, and memory limits.

Import fails

Check file type, template columns, validation errors, duplicate records, and error report.

Scheduler not running

Configure server cron or run php artisan schedule:run manually for demo.

403 unauthorized

Verify role permissions, middleware, route group, and logged-in account.

Live demo works locally but not online

Check APP_URL, file permissions, database migration, environment variables, and hosting PHP version.

# 07 Database Design ERD and Data Dictionary EduStock v2 Guideline Aligned

Source: `docs/specs/docx/07_Database_Design_ERD_and_Data_Dictionary_EduStock_v2_Guideline_Aligned.docx`

> Extracted from DOCX for implementation planning. The original v2 guideline-aligned DOCX remains the source of truth.

## Edustock

A Web-Based School Inventory and Equipment Borrowing Management System

07 Database Design, ERD, and Data Dictionary

Document Type

07 Database Design, ERD, and Data Dictionary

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

1. Database Design Objective

The EduStock database must support all mandatory project criteria: role-based user management, secure authentication, audit logging, dashboard statistics, notifications, warning alerts, backups, import/export, reports, PDF output, CRUD with soft delete and restore, validation, advanced data controls, admin management, site settings, security controls, API documentation, and final deliverables. The design below is normalized enough to preserve integrity while remaining feasible for a Laravel mini project.

2. Canonical Database Decisions

Use MySQL or MariaDB as the final relational database and provide an SQL dump as part of the submission.

Use many-to-many RBAC through role_user and role_permission. Do not rely only on a single users.role_id column unless it is clearly named primary_role_id and treated as optional display metadata.

Use soft deletes for business records that affect history, including users, categories, locations, items, borrow requests, and saved report configurations.

Use row_version integer fields on editable business tables to implement optimistic locking and prevent concurrent edit conflicts.

Store password hashes only. Passwords, OTPs, reset tokens, remember tokens, API keys, and session secrets must never be stored in audit logs.

Use append-only logs for audit, login, access, error, import, export, backup, and report generation events.

Use status fields consistently with controlled values rather than free-form text.

Store generated PDFs, Excel files, import error reports, and backups in protected storage paths, not directly in publicly writable directories.

3. Naming Conventions

Element

Convention

Example

Table names

Plural snake_case

borrow_requests, return_records

Primary keys

BIGINT UNSIGNED id

id

Foreign keys

<singular_table>_id or role-specific name

borrower_id, approved_by, item_id

Timestamps

Use _at suffix

approved_at, released_at, deleted_at

Booleans

Use is_ or has_ prefix

is_primary, is_enabled

Status values

Lowercase controlled string/enum

pending, approved, returned

JSON columns

Use _json suffix

filters_json, old_values_json

Generated files

Store path and file type

file_path, file_type

4. Logical ERD

The diagram below is the official high-level ERD for EduStock. It shows the major data groups and relationships. The detailed table-level fields are defined after the diagram.

Figure 1. EduStock Logical ERD for the guideline-aligned data model.

5. Entity Groups

Group

Tables

Purpose

Identity and RBAC

users, roles, permissions, role_user, role_permission, user_sessions

Controls accounts, statuses, roles, permissions, active sessions, force logout, and impersonation evidence.

Authentication Security

password_reset_tokens, mfa_otps, login_logs

Supports password recovery, MFA/OTP verification, account lockout, CAPTCHA trigger evidence, and authentication audit trail.

Inventory

categories, locations, items, item_images, stock_movements

Stores inventory records, item photos, quantities, condition, location, low-stock thresholds, and stock movement history.

Borrowing and Returns

borrow_requests, borrow_request_items, return_records

Tracks request submission, approval, rejection, release, return, overdue status, damaged/lost outcomes, and borrower accountability.

Monitoring and Logs

audit_logs, access_logs, error_logs

Records CRUD diffs, page visits, denied access, system errors, suspicious events, and administrative actions.

Notifications and Alerts

notifications, notification_preferences

Stores in-app notifications, email/SMS placeholder delivery state, unread counts, preferences, and SSE event readiness.

Reports and Outputs

saved_report_configs, report_schedules, generated_reports, export_logs

Supports custom report builder, favorite reports, monthly schedules, emailed reports, PDF/Excel/CSV outputs, and print evidence.

Import and Backup

import_batches, import_errors, backups, backup_destinations

Supports bulk upload templates, validation preview, error reports, progress counts, scheduled backups, integrity checks, and destinations.

Settings and API Docs

settings, api_tokens, api_documentation_entries

Stores site branding, SMTP, security, backup, notification, maintenance settings, API keys if used, and API documentation metadata.

6. Relationship Summary

Parent

Child

Relationship Rule

users.id

role_user.user_id

A user may have one or more roles.

roles.id

role_user.role_id

A role may be assigned to many users.

roles.id

role_permission.role_id

A role may contain many permissions.

permissions.id

role_permission.permission_id

A permission may belong to many roles.

users.id

user_sessions.user_id

A user may have multiple active or historical sessions.

categories.id

items.category_id

A category may contain many inventory items.

locations.id

items.location_id

A location may store many inventory items.

items.id

item_images.item_id

An item may have multiple images and one primary image.

items.id

stock_movements.item_id

Each quantity change creates a movement record.

users.id

borrow_requests.borrower_id

A borrower may submit many requests.

borrow_requests.id

borrow_request_items.borrow_request_id

One request may contain multiple item lines.

borrow_request_items.id

return_records.borrow_request_item_id

One requested item line may have one or more return records.

users.id

audit_logs.user_id

Actions are attributed to the user or marked as system when automatic.

users.id

notifications.user_id

A user may receive many notifications.

saved_report_configs.id

report_schedules.saved_report_config_id

A saved report may be scheduled for email delivery.

7. Data Dictionary

users

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Unique user identifier.

name

## Varchar(150)

required

Full name shown in logs and reports.

email

## Varchar(191)

unique

Login and notification email.

username

## Varchar(80)

unique nullable

Optional username login.

password

## Varchar(255)

required

bcrypt or Argon2 hash only.

phone

## Varchar(30)

nullable

Contact and optional SMS placeholder reference.

avatar_path

## Varchar(255)

nullable

Validated profile avatar path.

status

## Enum

indexed

active, inactive, suspended, locked.

failed_login_count

## Tinyint

default 0

Supports warning and lockout.

captcha_required_until

## Datetime

nullable

Set after 3 failed attempts when CAPTCHA is required.

locked_until

## Datetime

nullable

Lockout expiry after 5 failed attempts.

last_login_at

## Datetime

nullable

Latest successful login.

row_version

## Int

default 1

Optimistic locking for admin edits.

deleted_at

## Timestamp

nullable

Soft delete.

roles

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Role identifier.

name

## Varchar(100)

unique

Administrator, Inventory Staff, Borrower/User, Auditor/Viewer.

code

## Varchar(60)

unique

admin, inventory_staff, borrower, auditor.

description

## Text

nullable

Role purpose.

is_system_default

## Boolean

default false

Protects required roles from deletion.

permissions

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Permission identifier.

module

## Varchar(80)

indexed

users, inventory, borrowing, reports, backups.

action

## Varchar(60)

indexed

view, create, update, delete, approve, export, restore, manage.

name

## Varchar(150)

unique

inventory.view, reports.schedule.

description

## Varchar(255)

nullable

Human-readable rule.

role_user

Column

Type

Key/Rule

Description

user_id

## Bigint Unsigned

## Pk/Fk

References users.id.

role_id

## Bigint Unsigned

## Pk/Fk

References roles.id.

assigned_by

## Bigint Unsigned

nullable FK

Admin who assigned role.

assigned_at

## Datetime

required

Assignment timestamp.

role_permission

Column

Type

Key/Rule

Description

role_id

## Bigint Unsigned

## Pk/Fk

References roles.id.

permission_id

## Bigint Unsigned

## Pk/Fk

References permissions.id.

user_sessions

Column

Type

Key/Rule

Description

id

## Varchar(191)

## Pk

Session identifier or generated token.

user_id

## Bigint Unsigned

## Fk

Owner of session.

ip_address

## Varchar(45)

nullable

Source IP.

user_agent

## Text

nullable

Browser/device data.

last_activity_at

## Datetime

indexed

Used for session timeout.

force_logged_out_at

## Datetime

nullable

Admin force logout timestamp.

impersonated_by

## Bigint Unsigned

nullable FK

Admin acting as user.

mfa_otps

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

OTP record.

user_id

## Bigint Unsigned

## Fk

Recipient.

otp_hash

## Varchar(255)

required

Hashed OTP only.

purpose

## Varchar(50)

required

login, password_change.

expires_at

## Datetime

required

5-10 minute expiration.

attempt_count

## Tinyint

default 0

Blocks repeated OTP guessing.

used_at

## Datetime

nullable

Marks consumed OTP.

login_logs

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Authentication log.

user_id

## Bigint Unsigned

nullable FK

Known user or null.

email_attempted

## Varchar(191)

nullable

Masked in UI where appropriate.

status

## Enum

indexed

success, failed, locked, captcha_required, mfa_failed.

ip_address

## Varchar(45)

indexed

Source IP.

user_agent

## Text

nullable

Browser/device.

reason

## Varchar(255)

nullable

Generic failure reason.

created_at

## Timestamp

indexed

Attempt time.

categories

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Category identifier.

name

## Varchar(120)

unique

Category name.

code

## Varchar(50)

unique

Short category code.

status

## Enum

indexed

active, inactive.

deleted_at

## Timestamp

nullable

Soft delete.

locations

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Location identifier.

name

## Varchar(120)

required

Room or storage area.

building

## Varchar(120)

nullable

Building.

room

## Varchar(80)

nullable

Room number.

custodian_id

## Bigint Unsigned

nullable FK

Responsible user.

status

## Enum

indexed

active, inactive.

deleted_at

## Timestamp

nullable

Soft delete.

items

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Item identifier.

category_id

## Bigint Unsigned

FK/index

Item category.

location_id

## Bigint Unsigned

FK/index

Storage location.

asset_code

## Varchar(80)

unique

School asset code.

name

## Varchar(180)

indexed

Item name.

description

## Text

nullable

Description.

quantity_available

## Int Unsigned

required

Available stock.

quantity_total

## Int Unsigned

required

Total stock.

low_stock_threshold

## Int Unsigned

required

Alert threshold.

condition_status

## Enum

indexed

new, good, fair, damaged, for_repair, lost, retired.

availability_status

## Enum

indexed

available, low_stock, borrowed, unavailable, archived.

row_version

## Int Unsigned

default 1

Optimistic locking.

deleted_at

## Timestamp

nullable

Soft delete.

item_images

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Image record.

item_id

## Bigint Unsigned

## Fk

Related item.

image_path

## Varchar(255)

required

Stored path.

is_primary

## Boolean

default false

Primary thumbnail.

stock_movements

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Stock movement.

item_id

## Bigint Unsigned

FK/index

Affected item.

user_id

## Bigint Unsigned

## Fk

Actor.

reference_type

## Varchar(80)

nullable

Source module.

reference_id

## Bigint Unsigned

nullable

Source record.

movement_type

## Enum

indexed

in, out, adjust, release, return, damage, lost.

quantity_before

## Int

required

Before value.

quantity_changed

## Int

required

Delta.

quantity_after

## Int

required

After value.

remarks

## Text

nullable

Reason.

borrow_requests

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Request header.

request_no

## Varchar(40)

unique

Display request number.

borrower_id

## Bigint Unsigned

FK/index

Requesting user.

approved_by

## Bigint Unsigned

nullable FK

Decision user.

purpose

## Text

required

Borrowing purpose.

status

## Enum

indexed

draft, pending, approved, rejected, released, returned, overdue, cancelled.

requested_at

## Datetime

required

Submitted date.

due_at

## Datetime

required

Expected return.

approved_at

## Datetime

nullable

Decision time.

row_version

## Int

default 1

Optimistic locking.

deleted_at

## Timestamp

nullable

Soft delete.

borrow_request_items

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Request line.

borrow_request_id

## Bigint Unsigned

FK/index

Parent request.

item_id

## Bigint Unsigned

FK/index

Requested item.

quantity_requested

## Int Unsigned

required

Requested count.

quantity_released

## Int Unsigned

default 0

Released count.

condition_before

## Varchar(80)

nullable

Condition at release.

condition_after

## Varchar(80)

nullable

Condition after return.

return_records

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Return transaction.

borrow_request_item_id

## Bigint Unsigned

FK/index

Returned line.

received_by

## Bigint Unsigned

## Fk

Staff receiver.

quantity_returned

## Int Unsigned

required

Returned count.

return_condition

## Enum

indexed

good, damaged, lost, incomplete.

returned_at

## Datetime

required

Return time.

remarks

## Text

nullable

Inspection notes.

notifications

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Notification.

user_id

## Bigint Unsigned

FK/index

Recipient.

type

## Varchar(80)

indexed

system, warning, critical, reminder.

title

## Varchar(150)

required

Short title.

message

## Text

required

Message body.

delivery_channel

## Varchar(80)

required

in_app, email, sms_placeholder.

read_at

## Datetime

nullable

Unread if null.

sent_at

## Datetime

nullable

Delivery time.

sse_event_id

## Varchar(100)

nullable

Supports SSE stream tracking.

notification_preferences

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Preference record.

user_id

## Bigint Unsigned

## Fk

Owner.

category

## Varchar(80)

required

low_stock, overdue, reports, security.

in_app_enabled

## Boolean

default true

In-app delivery.

email_enabled

## Boolean

default true

Email delivery.

sms_enabled

## Boolean

default false

SMS placeholder if configured.

audit_logs

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Audit log.

user_id

## Bigint Unsigned

nullable FK

Actor or system.

module

## Varchar(80)

indexed

Affected module.

action

## Varchar(80)

indexed

created, updated, deleted, approved, exported.

auditable_type

## Varchar(150)

nullable

Model/entity.

auditable_id

## Bigint Unsigned

nullable

Record ID.

old_values_json

## Json

nullable

Before values, no secrets.

new_values_json

## Json

nullable

After values, no secrets.

ip_address

## Varchar(45)

nullable

Source IP.

severity

## Enum

indexed

info, warning, critical.

created_at

## Timestamp

indexed

Action time.

access_logs

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Access log.

user_id

## Bigint Unsigned

nullable FK

Visitor.

route_name

## Varchar(150)

indexed

Route visited.

module

## Varchar(80)

indexed

Feature area.

ip_address

## Varchar(45)

nullable

Source IP.

status_code

## Smallint

indexed

200, 403, 404, 500.

created_at

## Timestamp

indexed

Visit time.

error_logs

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Error log.

user_id

## Bigint Unsigned

nullable FK

Affected user.

module

## Varchar(80)

indexed

Module.

severity

## Enum

indexed

info, warning, critical.

error_type

## Varchar(150)

required

Exception class or short code.

message

## Text

required

Sanitized error message.

stack_reference

## Varchar(255)

nullable

File/log reference, not full public stack.

resolved_at

## Datetime

nullable

Resolution time.

import_batches

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Import batch.

user_id

## Bigint Unsigned

## Fk

Uploader.

import_type

## Varchar(80)

indexed

items, users.

file_name

## Varchar(255)

required

Original file name.

total_rows

## Int

default 0

Rows processed.

success_count

## Int

default 0

Successful rows.

failure_count

## Int

default 0

Failed rows.

status

## Enum

indexed

pending, processing, completed, failed.

error_report_path

## Varchar(255)

nullable

Downloadable error report.

import_errors

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Import error.

import_batch_id

## Bigint Unsigned

## Fk

Batch.

row_number

## Int

required

File row.

field_name

## Varchar(120)

nullable

Field with error.

error_message

## Text

required

Validation message.

export_logs

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Export log.

user_id

## Bigint Unsigned

## Fk

Requester.

module

## Varchar(80)

indexed

Data area.

format

## Varchar(20)

required

pdf, xlsx, csv, json.

filters_json

## Json

nullable

Applied filters.

file_path

## Varchar(255)

nullable

Generated file.

created_at

## Timestamp

indexed

Export time.

saved_report_configs

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Favorite report.

user_id

## Bigint Unsigned

## Fk

Owner.

name

## Varchar(150)

required

Favorite name.

report_type

## Varchar(100)

indexed

Inventory Summary, Audit Trail.

filters_json

## Json

required

Saved filters.

columns_json

## Json

nullable

Selected fields.

deleted_at

## Timestamp

nullable

Soft delete.

report_schedules

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Schedule.

saved_report_config_id

## Bigint Unsigned

## Fk

Report config.

frequency

## Enum

required

monthly, quarterly, yearly.

recipient_emails_json

## Json

required

Email recipients.

next_run_at

## Datetime

indexed

Next scheduled run.

is_enabled

## Boolean

default true

Active schedule.

generated_reports

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Generated report.

report_type

## Varchar(100)

indexed

Type.

generated_by

## Bigint Unsigned

nullable FK

User or system.

file_type

## Varchar(20)

required

pdf, xlsx, csv.

file_path

## Varchar(255)

required

Storage path.

emailed_at

## Datetime

nullable

Email delivery.

created_at

## Timestamp

indexed

Generated time.

backups

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Backup record.

backup_type

## Enum

indexed

database, files, full.

status

## Enum

indexed

pending, running, success, failed, expired, protected.

destination_id

## Bigint Unsigned

nullable FK

Backup destination.

file_path

## Varchar(255)

nullable

Archive path.

file_size

## Bigint

nullable

Size in bytes.

checksum_sha256

## Varchar(64)

nullable

Integrity hash.

started_at

## Datetime

required

Start time.

finished_at

## Datetime

nullable

Finish time.

error_message

## Text

nullable

Failure reason.

backup_destinations

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Destination.

name

## Varchar(120)

required

Local, Email, Cloud, External Drive.

type

## Enum

required

local, email, cloud, external_drive.

config_json

## Json

nullable

Non-secret configuration reference.

is_enabled

## Boolean

default true

Enabled flag.

settings

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Setting.

group

## Varchar(80)

indexed

branding, email, security, backup, notifications.

key

## Varchar(120)

indexed

site_name, session_timeout, backup_day.

value

## Text

nullable

Stored value.

is_public

## Boolean

default false

Publicly visible setting.

api_tokens

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

Optional API token.

user_id

## Bigint Unsigned

## Fk

Owner.

name

## Varchar(120)

required

Token name.

token_hash

## Varchar(255)

required

Hashed token.

abilities_json

## Json

nullable

Allowed API scopes.

last_used_at

## Datetime

nullable

Usage tracking.

api_documentation_entries

Column

Type

Key/Rule

Description

id

## Bigint Unsigned

## Pk

API doc entry.

method

## Varchar(10)

required

## Get, Post, Put, Delete.

path

## Varchar(200)

required

Documented endpoint.

description

## Text

required

Endpoint purpose.

auth_required

## Boolean

default true

Requires authentication.

sample_response_json

## Json

nullable

Example output.

8. Indexing and Constraint Rules

Area

Required Indexes / Constraints

Login and users

Unique users.email and users.username; index users.status, locked_until, last_login_at.

## Rbac

Composite PK on role_user and role_permission; unique permissions.name.

Inventory

Unique items.asset_code; indexes on category_id, location_id, availability_status, condition_status, deleted_at.

Borrowing

Unique request_no; indexes on borrower_id, status, due_at, approved_by.

Logs

Indexes on created_at, user_id, module, action, severity, IP address where applicable.

Reports

Indexes on report_type, next_run_at, generated_by, file_type.

Backups

Indexes on backup_type, status, started_at, destination_id.

9. Status and Business Rule Standards

Record

Allowed Status Values

Rule

User

active, inactive, suspended, locked

Only active users can access protected modules. Locked is temporary after failed logins.

Item condition

new, good, fair, damaged, for_repair, lost, retired

Condition affects availability and reports.

Item availability

available, low_stock, borrowed, unavailable, archived

Quantity and borrowing status update availability.

Borrow request

draft, pending, approved, rejected, released, returned, overdue, cancelled

Only valid transitions are allowed.

Backup

pending, running, success, failed, expired, protected

Success requires file existence, non-zero size, and checksum.

Import batch

pending, processing, completed, failed

Progress bar uses total, success, and failure counts.

10. SQL Dump and Migration Deliverable Notes

The final repository must include Laravel migrations for every table in this specification or a documented simplified equivalent that still satisfies the guide.

The final submission must include an SQL dump generated after migrations and seeders are run.

Seeders must create the four roles, module permissions, test accounts, item categories, sample inventory records, sample borrowing transactions, low-stock examples, overdue examples, notifications, logs, and backup records.

The ERD image in this document must be exported or recreated in the technical documentation and presentation.

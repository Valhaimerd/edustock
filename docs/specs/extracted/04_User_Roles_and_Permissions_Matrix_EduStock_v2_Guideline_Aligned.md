# 04 User Roles and Permissions Matrix EduStock v2 Guideline Aligned

Source: `docs/specs/docx/04_User_Roles_and_Permissions_Matrix_EduStock_v2_Guideline_Aligned.docx`

> Extracted from DOCX for implementation planning. The original v2 guideline-aligned DOCX remains the source of truth.

## Edustock Documentation Pack

## Document 04

User Roles and Permissions Matrix

EduStock: A Web-Based School Inventory and Equipment Borrowing Management System

Document Type

Access Control / RBAC Planning Document

Version

2.0 - Guideline-Aligned Revision

Prepared For

ITSD 82 - Web Software Tools Mini Project

Recommended Stack

Laravel, MySQL, Blade with Bootstrap/Tailwind, Chart.js, Laravel Mail, Laravel Scheduler

Primary Purpose

Define user roles, module permissions, ownership rules, admin-only controls, and testable RBAC acceptance criteria.

1. Document Purpose

This document defines the role-based access control structure of EduStock. It explains the exact user roles, permissions, module restrictions, ownership rules, navigation visibility, backend authorization rules, and test accounts required for implementation and evaluation. It is written as a binding guide for developers, testers, presenters, and AI-assisted coding tools.

This revision strengthens alignment with the mini project guide by clearly treating role-based access control, permission assignment per module, user status management, profile management with avatar upload, password reset, advanced user management, impersonation, login history, force logout, bulk user import/export, and user activity analytics as required system behavior.

2. RBAC Design Principle

EduStock must enforce role-based access control at two levels. First, the user interface must hide links, buttons, and menu items that the current user is not allowed to use. Second, and more importantly, backend middleware, controller policies, and service-level checks must block unauthorized requests even if a user manually types a restricted URL or tampers with a form request.

A user must be authenticated before accessing protected modules.

A user must have the required role or permission before executing any protected action.

Borrowers can only manage their own records, while staff and administrators can manage operational records based on assigned permissions.

Advanced user management features are Admin-only.

Audit logs must record user management, role changes, status changes, impersonation, force logout, permission changes, import/export actions, and denied access attempts where appropriate.

3. Official User Roles

Role

Description

Default Access Level

Reason for Inclusion

Administrator

Main system owner with full authority over users, roles, permissions, settings, logs, backups, reports, and all operational records.

All modules plus user management, settings, backup, audit logs, and security controls.

Required role with full system control.

Inventory Staff

Operational user responsible for inventory records, stock movement, borrowing approval, item release, return processing, and operational reports.

Assigned operational modules only.

Represents school staff who handle daily inventory transactions.

Borrower/User

Standard user such as student, faculty, or staff member who requests school equipment and views personal transaction history.

Own records only plus permitted item browsing.

Required standard user role with limited CRUD on own data.

Auditor/Viewer

Specialized read-only role for monitoring records, reports, and audit trails without modifying data.

Read-only access to assigned monitoring modules.

Custom specialized role that demonstrates stronger access control.

4. Permission Code Legend

Code

Meaning

Implementation Meaning

-

No access

Menu hidden and backend route blocked.

## Vo

View own records only

User may only view records where ownership matches their user ID.

## Va

View all assigned records

User may view all records covered by their role.

## C

Create

User may create records in the module.

## Uo

Update own records only

User may update only self-owned records.

## Ua

Update all assigned records

User may update records covered by the assigned module.

## D

Soft delete

User may soft delete records when permitted.

## R

Restore

User may restore soft-deleted records.

## A

Administrative workflow action

Approve, reject, release, return, impersonate, force logout, schedule, verify, or configure based on module.

## I

Import

User may import data through validated CSV/Excel templates.

## E

Export

User may export filtered data to Excel, CSV, PDF, or approved format.

## Cfg

Configure

User may configure settings, rules, schedules, templates, or security options.

5. Module-Level Permissions Matrix

Module

Description

Admin

Inventory Staff

Borrower/User

Auditor/Viewer

Dashboard

Cards, charts, recent activities, alerts, quick actions

## Va/A

## Va

## Vo

## Va

Own Profile

Profile details, password, avatar, notification preferences

## Vo/Uo

## Vo/Uo

## Vo/Uo

## Vo/Uo

User Management

Create, edit, suspend, activate, delete, import, export users

## Va/C/Ua/D/I/E/A

-

-

-

Advanced User Management

Impersonate user, view login history, force logout, user analytics

## Va/Ua/A/E

-

-

-

Role and Permission Management

Create roles and assign module-level permissions

## Va/C/Ua/D/A/Cfg

-

-

-

Inventory Categories

Manage item category records

## Va/C/Ua/D/R/I/E

## Va/C/Ua/D/I/E

## Va

## Va

Inventory Items

Create, update, view, soft delete, restore, import, export items

## Va/C/Ua/D/R/I/E

## Va/C/Ua/D/I/E

## Va

## Va

Stock Movements

Stock-in, stock-out, adjustment, damaged, lost, returned

## Va/C/Ua/E/A

## Va/C/Ua/E/A

## Vo

## Va/E

Borrow Requests

Request, approve, reject, release, cancel, monitor requests

## Va/C/Ua/D/E/A

## Va/Ua/E/A

## Vo/C/Uo

## Va/E

Return Processing

Record returned quantity, condition, remarks, closure status

## Va/C/Ua/E/A

## Va/C/Ua/E/A

## Vo

## Va/E

Notifications

Bell, unread badge, mark read, delete, preferences

## Va/Ua/D/Cfg

## Vo/Uo/D

## Vo/Uo/D

## Vo/Uo

Warning and Alert Rules

Failed login, low stock, storage, deletion, bulk, timeout rules

## Va/Ua/Cfg

## Va

-

## Va

Audit Logs

Authentication, transaction, access, error, suspicious activity logs

## Va/E/A

-

-

## Va/E

Import and Export

Import users/items, validate files, export filtered views

## Va/I/E

## Va/I/E

-

## Va/E

Reports and PDF

Generate, schedule, email, save favorites, export reports

## Va/C/Ua/E/A/Cfg

## Va/C/E

## Vo/E

## Va/E

Custom Report Builder

Dynamic filters, field selection, saved configurations

## Va/C/Ua/E/A/Cfg

## Va/C/E

-

## Va/E

Backup Management

Manual backup, schedule, integrity check, retention, destinations

## Va/C/Ua/D/E/Cfg

-

-

-

Site Settings

Branding, email, security, backup, notifications, maintenance, API settings

## Va/Ua/Cfg

-

-

-

Maintenance Mode

Enable/disable maintenance and custom message

## Va/Ua/Cfg

-

-

-

API Documentation

Route list, endpoint catalog, request/response examples

## Va/E

-

-

## Va

6. Named Permission Standard for Laravel Implementation

The following permission names should be used consistently in routes, controllers, policies, Blade directives, seeders, and tests. The exact naming can be adjusted during implementation, but the meaning must remain the same.

Module

Required Permission Names

Users

users.view, users.create, users.update, users.delete, users.suspend, users.import, users.export, users.login_history, users.force_logout, users.impersonate, users.analytics

Roles

roles.view, roles.create, roles.update, roles.delete, roles.assign_permissions

Inventory

inventory.view, inventory.create, inventory.update, inventory.delete, inventory.restore, inventory.import, inventory.export

Stock

stock.view, stock.create, stock.adjust, stock.export

Borrowing

borrowing.view, borrowing.request, borrowing.update_own, borrowing.approve, borrowing.reject, borrowing.release, borrowing.return, borrowing.cancel, borrowing.export

Notifications

notifications.view, notifications.mark_read, notifications.delete, notifications.preferences

Audit

audit.view, audit.export, audit.archive

Reports

reports.view, reports.generate, reports.export, reports.schedule, reports.email, reports.favorite, reports.custom_builder

Backups

backups.view, backups.create, backups.verify, backups.schedule, backups.download, backups.delete, backups.configure

Settings

settings.branding, settings.email, settings.security, settings.backup, settings.notifications, settings.maintenance, settings.api

7. Detailed Role Descriptions

7.1 Administrator

The Administrator is the only role with full system control. This role manages accounts, roles, permissions, site settings, backup schedules, report schedules, audit logs, imports, exports, and security configuration. The Administrator may also perform operational tasks such as adding items or approving borrowing requests, but those operational tasks should still create the same audit logs as if performed by staff.

Can create, edit, suspend, activate, soft delete, import, export, impersonate, and analyze users.

Can force logout any user from all active sessions.

Can configure password policy, session timeout, MFA enforcement, notification rules, backup schedule, and maintenance mode.

Can view login history, user activity analytics, audit logs, error logs, access logs, and report history.

Must not be allowed to accidentally remove the final active administrator account.

7.2 Inventory Staff

Inventory Staff handle daily operations. They maintain inventory item records, stock quantities, conditions, locations, borrowing approvals, release records, returns, and operational reports. They must not manage system-wide security settings, user roles, backups, or sensitive audit configuration.

Can create, update, soft delete, import, and export inventory items if permitted.

Can approve, reject, release, and process returns for borrowing requests.

Can view operational dashboard widgets such as pending requests, low-stock items, and overdue items.

Cannot impersonate users, force logout users, modify roles, change security settings, or configure backups.

7.3 Borrower/User

Borrower/User is the standard self-service role. It represents users who borrow equipment or supplies. This role must have the strongest ownership restrictions because it should only create and view personal borrowing records, personal notifications, and personal profile information.

Can view available or borrowable items only.

Can submit borrowing requests and cancel pending own requests when allowed.

Can view own request status, due dates, return outcomes, and borrowing history.

Cannot approve requests, change stock, edit inventory, view other users, access reports, view audit logs, or change settings.

7.4 Auditor/Viewer

Auditor/Viewer is a specialized read-only role. It exists to prove that EduStock supports custom access beyond administrator and standard user roles. This role can inspect inventory, reports, audit trails, and activity records where allowed, but it must not change operational data.

Can view assigned dashboards, reports, inventory records, borrowing records, and audit logs.

Can export assigned reports and logs if permitted.

Cannot create, update, approve, reject, delete, restore, import, run backup, configure settings, or impersonate users.

8. Ownership and Data Visibility Rules

Rule

Required Behavior

Own Profile Rule

Every authenticated user may view and update only their own profile except administrators managing accounts through User Management.

Borrowing Ownership Rule

Borrowers can create and view only their own borrowing requests and borrowing history.

Inventory Authority Rule

Only Administrator and Inventory Staff may change inventory, stock, or item condition records.

Audit Integrity Rule

Audit logs must not be editable by normal users. Admin may archive/export according to retention policy.

Admin Protection Rule

The system must prevent deletion or suspension of the last active Administrator.

Impersonation Rule

Only Administrator may impersonate a user, and every impersonation start/end must be logged.

Force Logout Rule

Only Administrator may force logout a user from all devices. The target user must be notified where feasible.

Report Visibility Rule

Users can only generate reports allowed by their role. Borrowers may only export their own history.

Backup Rule

Only Administrator may create, configure, download, or delete backup files.

9. Navigation Visibility by Role

Role

Visible Menus

Hidden / Blocked Menus

Administrator

Dashboard, Users, Roles, Inventory, Stock, Borrowing, Returns, Reports, Custom Builder, Audit Logs, Notifications, Import/Export, Backups, Settings, API Docs, Profile.

None except developer-only routes.

Inventory Staff

Dashboard, Inventory, Stock, Borrowing, Returns, Operational Reports, Notifications, Import/Export, Profile.

Users, Roles, Backups, Site Settings, Security Settings, Full Audit Logs, API Settings.

Borrower/User

Personal Dashboard, Available Items, New Borrow Request, My Requests, Notifications, Profile.

Inventory management, approvals, returns processing, reports, audit logs, users, settings, backups.

Auditor/Viewer

Dashboard, Inventory View, Borrowing View, Reports, Audit Logs, API Docs if allowed, Profile.

Create/update/delete actions, approvals, imports, backups, settings, maintenance mode.

10. User Status Rules

Status

Meaning

Login Behavior

Visibility

Active

User may access the system based on role permissions.

Allowed.

Shown in user lists and analytics.

Inactive

Account is disabled temporarily, usually due to non-use or administrative decision.

Blocked with safe account unavailable message.

Visible to Administrator only.

Suspended

Account is blocked due to policy, security issue, or misuse.

Blocked and logged as security-relevant attempt.

Visible to Administrator; may trigger warning.

Locked

Temporary lock caused by failed login attempts.

Blocked until lockout period expires or Admin unlocks.

Visible in login history and security alerts.

11. Test Accounts for Development and Demo

The final deployed system and README must include at least an Admin and Standard User account, but EduStock should provide four test accounts to demonstrate access boundaries clearly. Passwords below are placeholders and must be changed before public deployment.

Role

Email

Sample Password

Expected Demo Access

Administrator

admin@edustock.test

Password@123

Full access to all modules including user management, settings, backups, logs, and reports.

Inventory Staff

staff@edustock.test

Password@123

Operational inventory, borrowing, return, import/export, and reports.

Borrower/User

borrower@edustock.test

Password@123

Own profile, own requests, own notifications, and available item browsing.

Auditor/Viewer

auditor@edustock.test

Password@123

Read-only monitoring of reports, logs, inventory, and transactions.

12. RBAC Acceptance Criteria

## Id

Acceptance Criterion

Proof Required

## Rbac-01

The system has at least Administrator and Standard User roles, plus EduStock Staff and Auditor roles.

Role list and seeded users.

## Rbac-02

Each module has assignable permissions such as view, create, update, delete, restore, approve, import, export, configure, and schedule.

Permission matrix screen and database records.

## Rbac-03

Inactive and suspended users cannot access protected modules.

Blocked login test and login log.

## Rbac-04

Users can manage their own profile and avatar under validation rules.

Profile page screenshot and file validation test.

## Rbac-05

Admin can view user login history and device information.

User details page with login log panel.

## Rbac-06

Admin can force logout users from all devices.

Force logout action and audit log.

## Rbac-07

Admin can impersonate a user for support and exit impersonation safely.

Impersonation banner and audit log.

## Rbac-08

Borrower cannot access Admin URLs through manual typing.

403 screenshot or safe redirect.

## Rbac-09

Auditor cannot create, update, approve, delete, import, or configure records.

Read-only test and blocked action evidence.

## Rbac-10

Every role or permission change creates an audit log with old and new values.

Audit log details screenshot/export.

13. Implementation Notes

For Laravel, the recommended approach is to seed default roles and permissions during database setup, apply middleware to route groups, and use policies or gates for model-level actions. A package such as Spatie Laravel Permission may be used, but custom roles and permissions tables are also acceptable if implemented consistently.

Use middleware such as auth, active_user, role, permission, throttle, and session.timeout.

Use Blade directives or helper functions to hide unauthorized menus and buttons.

Use policies to protect ownership-sensitive records such as borrow requests and profiles.

Use audit observers or service methods to log create, update, delete, restore, approve, reject, import, export, impersonation, and settings changes.

Use feature tests to confirm direct URL access is blocked for unauthorized roles.

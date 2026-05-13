# 10 Security and Authentication Specification EduStock v2 Guideline Aligned

Source: `docs/specs/docx/10_Security_and_Authentication_Specification_EduStock_v2_Guideline_Aligned.docx`

> Extracted from DOCX for implementation planning. The original v2 guideline-aligned DOCX remains the source of truth.

## Edustock

A Web-Based School Inventory and Equipment Borrowing Management System

10 Security and Authentication Specification

Document Type

10 Security and Authentication Specification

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

1. Security Purpose

This specification defines mandatory security and authentication behavior for EduStock. It treats the mini project security items as core system features: secure login, remember me, email OTP/MFA, password recovery, session timeout, concurrent session handling, account lockout, password policy, CAPTCHA after repeated failed attempts, RBAC, permission checks, audit logs, security headers, CSRF, rate limiting, XSS prevention, secure uploads, backup alerts, and suspicious activity indicators.

2. Security Objectives

Objective

Required Behavior

Demo Proof

Confidentiality

Only authenticated and authorized users access protected data.

Borrower attempts admin URL and receives 403/redirect.

Integrity

Inventory, borrowing, reports, settings, and user records change only through validated workflows.

Update item and show validation, row_version, audit diff.

Accountability

Every sensitive action records actor, time, IP/device, module, and old/new values where applicable.

Open audit log after CRUD, approval, export, backup, and role change.

Availability

System limits abuse, supports backups, shows storage warning, and applies maintenance mode.

Show rate limits, backup record, storage warning, maintenance toggle.

Usability with Security

Security controls give clear feedback without exposing secrets.

Show password policy, reset email notice, session countdown, generic login error.

3. User Identity and Account Model

Attribute

Rule

Name

Required and sanitized before display.

Email

Required, unique, valid format, used for login and email delivery.

Username

Optional alternate login, unique when enabled.

Password

Stored only as bcrypt or Argon2 hash through Laravel Hash. Plaintext, MD5, and SHA1 are prohibited.

Role(s)

Assigned through role_user by Administrator only.

Status

active, inactive, suspended, locked. Only active users proceed to protected modules.

Avatar

Validated image type, size, and dimensions; stored in protected or controlled public storage.

MFA status

Admin can enforce MFA for privileged accounts.

Failed login count

Used for CAPTCHA after 3 failed attempts and lockout after 5 failed attempts.

Session records

Used for concurrent session handling, device history, and force logout.

4. Authentication Requirements

Feature

Mandatory Specification

Secure login

Accept email/username and password. Reject invalid attempts using a generic error message. Log every success and failure.

Remember me

Use Laravel remember token securely. Regenerate session after login and rotate tokens where feasible.

Password recovery

Use secure token-based email reset. Reset links expire and cannot be reused. Visible response must not reveal whether the email exists.

## Mfa/Otp

Use email OTP as the required feasible method for privileged or configured accounts. OTP expires in 5-10 minutes and is stored only as a hash.

CAPTCHA after 3 failed attempts

After three failed attempts from the same account or IP within a short period, require CAPTCHA or an equivalent challenge before further attempts.

Account lockout after 5 failed attempts

Temporarily lock the account or IP for a configurable duration, default 15 minutes. Notify admin and log critical event.

Password policy

Minimum 8 characters with uppercase, lowercase, number, and special character. Apply during user creation, reset, and change password.

Session timeout

Default 30 minutes for normal users and 15-30 minutes for administrators. Show 5-minute countdown before expiration.

Concurrent sessions

Track active sessions. Admin can view login history/device information and force logout a user from all devices.

Logout

Destroy session, regenerate CSRF token, and record logout event.

5. Login Workflow

User opens login page.

System checks maintenance mode. Non-admin users are blocked when maintenance is enabled.

User enters email/username and password.

System applies rate limit and checks whether CAPTCHA is required.

System validates credentials with hashed password comparison.

System checks account status and lockout state.

After repeated failed attempts, CAPTCHA is required at 3 attempts and temporary lockout occurs at 5 attempts.

If MFA is required, system sends email OTP and waits for verification before full dashboard access.

System regenerates session ID, records user session, updates last_login_at, and logs success.

User is redirected to the correct role-based dashboard.

6. MFA/OTP Rules

Step

Required Rule

OTP generation

Generate random 6-digit or stronger OTP; store only hashed value.

OTP expiration

Expire after 5 to 10 minutes.

Delivery

Send through configured SMTP email. For demo, Mailtrap or mail log is acceptable.

Attempt limit

Reject repeated incorrect OTP attempts and restart login after threshold.

No secret leakage

Never show OTP in production UI and never store OTP in audit logs.

Logging

Log OTP sent, verified, failed, expired, and locked events without saving the OTP value.

7. Session and Concurrent Access Rules

Control

Specification

Session regeneration

Regenerate session ID after successful login and after privilege-sensitive changes.

Timeout warning

Show countdown 5 minutes before automatic logout.

Admin force logout

Admin can terminate all sessions for a selected user from User Management.

Device info

Login history shows IP address, user agent, device/browser summary, timestamp, and status.

Concurrent handling

System may allow multiple sessions but must expose active sessions and force logout controls to admin.

Secure cookies

Use HttpOnly and SameSite. Use Secure flag when HTTPS is enabled.

Back button protection

After logout, protected pages must not be usable through browser back button without re-authentication.

8. Authorization and RBAC

EduStock must enforce permissions at both UI and backend levels. Hiding links is not enough. Every route, controller action, service method, import, export, report, backup, role change, impersonation, and settings update must check authorization.

Role

Allowed Security Scope

Restricted From

Administrator

Full system control including users, roles, settings, backups, logs, reports, impersonation, force logout, and security configuration.

Unsafe direct database actions and deleting the last active admin.

Inventory Staff

Inventory, stock movements, borrowing approvals, returns, operational reports, assigned imports/exports.

Role/security settings, backups, impersonation, full audit configuration, user management.

Borrower/User

Own profile, own borrow requests, own notifications, permitted item browsing.

Approvals, inventory modifications, reports of other users, logs, backups, settings.

Auditor/Viewer

Read-only inventory, reports, logs, dashboards where granted.

Create, update, delete, approve, import, backup, settings changes, impersonation.

9. Permission Naming Standard

Permission Area

Permission Names

Users

users.view, users.create, users.update, users.delete, users.suspend, users.import, users.export, users.impersonate, users.force_logout

Roles

roles.view, roles.create, roles.update, roles.delete, roles.manage_permissions

Inventory

inventory.view, inventory.create, inventory.update, inventory.delete, inventory.restore, inventory.import, inventory.export

Borrowing

borrowing.view, borrowing.request, borrowing.approve, borrowing.reject, borrowing.release, borrowing.return, borrowing.cancel

Reports

reports.view, reports.generate, reports.export, reports.email, reports.schedule, reports.save_favorite, reports.custom_builder

Audit

audit.view, audit.export, audit.archive

Notifications

notifications.view, notifications.manage, notifications.preferences

Backups

backups.view, backups.create, backups.verify, backups.configure, backups.download

Settings

settings.view, settings.manage, settings.security, settings.maintenance, settings.api

API Docs

api_docs.view, api_tokens.manage

10. Route Protection Rules

Route Group

Middleware / Rule

Examples

Public

guest, throttle

/login, /forgot-password, /reset-password

MFA pending

auth.partial or custom MFA middleware

/mfa/verify, /mfa/resend

Authenticated

auth, active_user, session_timeout

/dashboard, /profile, /notifications

Admin

auth, permission:admin.access or specific permission

/admin/users, /admin/settings, /admin/backups

Inventory

auth, permission:inventory.view/create/update

/inventory/items, /stock-adjustments

Borrower owned records

auth, ownership policy

/borrow-requests/create, /my-requests

Auditor read-only

auth, permission:audit.view or reports.view

/audit-logs, /reports/audit-trail

SSE stream

auth, active_user, notification stream authorization

/notifications/stream

API docs

auth, permission:api_docs.view

/admin/api-docs

11. Security and Performance Controls

Control

Required Implementation

Rate limiting

General: max 100 requests/minute per IP. Login/password reset/OTP should use stricter limits.

## Csrf

All state-changing forms and AJAX requests include CSRF token.

SQL injection prevention

Use Eloquent ORM/query builder and parameter binding. Avoid raw SQL with user input.

XSS protection

Escape Blade output by default, sanitize user content, validate upload names, and use CSP.

Input sanitization

Strip HTML tags where not allowed and validate all server-side inputs.

HTTPS enforcement

Production must use HTTPS or document demo limitation. Cookies use Secure flag when HTTPS is available.

Security headers

HSTS, X-Frame-Options SAMEORIGIN, X-Content-Type-Options nosniff, Referrer-Policy, Permissions-Policy, CSP where feasible.

Password hashing

bcrypt or Argon2 only; no MD5/SHA1/plaintext.

File upload security

Allowlisted extensions/MIME types, size limit, dimension check for images, non-executable storage, randomized file names.

Optimistic locking

Use row_version or updated_at check on important editable records. Show conflict modal if stale.

Backups

Backup files stored in protected directory; downloadable only by authorized admin. Integrity uses file existence, size, and SHA-256 checksum.

Sensitive logging

Never log passwords, OTPs, reset tokens, API keys, session IDs, or full secrets.

12. Warning and Alert Security Rules

Scenario

Trigger

Required Action

Failed login warning

3 failed attempts

Require CAPTCHA or equivalent challenge and notify admin if configured.

Account lockout

5 failed attempts

Lock account/IP temporarily, log critical event, email admin/user when appropriate.

Storage warning

Storage reaches 85 percent

Show admin warning, email admin, suggest cleanup or backup retention review.

Record deletion

Delete button clicked

Show confirmation modal and require password re-entry for sensitive/bulk deletion.

Bulk operation

Multiple records selected

Show impact summary before processing.

Session expiration

5 minutes before timeout

Show countdown and option to stay signed in.

Large export

Large or unusual export request

Log warning and notify admin if non-admin or repeated.

Backup failure

Manual or scheduled backup fails

Critical in-app and email notification to admin; SMS placeholder entry if configured.

Permission denial

Restricted URL or action attempted

Block with 403/redirect and optionally log access denial.

13. Impersonation Security Rules

Only Administrator with users.impersonate permission may impersonate another user.

The UI must display a visible impersonation banner while impersonation is active.

All impersonated actions must store both the acting admin ID and target user ID in audit logs.

Impersonation must not allow privilege escalation beyond what the target user can access.

Admin must be able to stop impersonation and return to original admin session.

Impersonation should not be used for password viewing or secret extraction.

14. Audit Logging Requirements

Event Type

Required Log Data

Authentication

Login success/failure, logout, CAPTCHA required, lockout, password reset request/completion, MFA sent/verified/failed, IP, device, timestamp.

User management

Create/update/suspend/activate/delete, role changes, permission changes, avatar updates, force logout, impersonation start/stop.

Inventory and borrowing

Create/update/delete/restore items, stock movement, request creation, approval, rejection, release, return, overdue, damaged/lost.

Reports and exports

Report generated, PDF/Excel/CSV exported, emailed report sent, schedule created, favorite config saved.

Backups/settings

Manual/scheduled backup success/failure, retention cleanup, maintenance mode, security setting changes.

Errors and suspicious activity

System errors, failed jobs, backup failures, denied access, unusual export, storage warning.

15. Required Security Test Cases

Test ID

Test Case

Expected Result

## Sec-01

Attempt valid and invalid login.

Valid user enters dashboard; invalid user gets generic error and login log.

## Sec-02

Fail login three times.

CAPTCHA/challenge is required and warning log is created.

## Sec-03

Fail login five times.

Account/IP is locked temporarily and admin warning is created.

## Sec-04

Use weak password during creation/reset.

System rejects weak password with validation message.

## Sec-05

Use expired password reset token.

Reset is rejected safely.

## Sec-06

Login as MFA-required admin.

Dashboard access happens only after valid OTP.

## Sec-07

Borrower accesses /admin/users directly.

System blocks access and logs denial when configured.

## Sec-08

Admin force-logs-out active user.

Target session is invalidated and audit log is recorded.

## Sec-09

Admin impersonates user.

Impersonation banner appears and audit log stores admin and target user.

## Sec-10

Submit stale item edit with old row_version.

Optimistic lock modal appears and overwrite is prevented.

## Sec-11

Upload invalid avatar or item image.

File is rejected based on type/size/dimension rules.

## Sec-12

Submit form without CSRF token.

Request is rejected.

## Sec-13

Trigger storage 85 percent warning or demo simulated threshold.

Warning banner, notification, and email/admin alert evidence appear.

## Sec-14

Generate backup and verify checksum.

Backup marked success only if file exists, size > 0, and checksum stored.

## Sec-15

Review security headers in response/config.

Headers are present or documented for production deployment.

16. Security Acceptance Criteria

All protected routes require authentication and backend authorization checks.

All mandatory authentication features are implemented: secure login, remember me, MFA/OTP, password recovery, session timeout, concurrent session handling, lockout, password policy, CAPTCHA after repeated failures.

Every important action creates logs with enough context for accountability without storing secrets.

Admin-only functions are not accessible to Staff, Borrower/User, or Auditor unless explicitly read-only.

Critical alerts are delivered in-app and by email, with SMS represented through configured placeholder/log if a paid provider is unavailable.

Security settings, backup settings, and maintenance mode are configurable through Admin-only Site Settings.

The system can demonstrate rate limiting, CSRF, XSS-safe output, password hashing, secure uploads, secure cookies, and security headers.

Final technical documentation includes this security specification and screenshots/evidence from the test plan.

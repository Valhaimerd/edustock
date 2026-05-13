# Mini Project Criteria Guide Extract

Source: `docs/specs/docx/MINI PROJECT CRITERIA GUIDE.pdf`

Extracted with Python `pypdf` for the implementation audit. Preserve the PDF as the official visual source if formatting differs.

## EduStock Implementation Status Update

Last updated: 2026-05-13

Evidence basis: current Laravel code, migrations, seeders, routes, tests, views, and documentation. Latest local checks passed with `php artisan migrate:fresh --seed`, `php artisan route:list` showing 128 routes, `php artisan test` showing 108 passing tests / 447 assertions, and `npm run build`.

| # | Criteria Area | Status | Done In EduStock | Left To Do |
| --- | --- | --- | --- | --- |
| 1 | User Role Management | Complete | Four roles are seeded: Administrator, Inventory Staff, Borrower/User, Auditor/Viewer. RBAC, permission middleware, user status management, profile/avatar, password reset, role assignment, sessions, force logout, and impersonation exist. | Optional polish: bulk user import/export and more user activity analytics. |
| 2 | Authentication System | Complete | Email/username login, hashed passwords, password reset, remember-me support through Laravel auth flow, MFA email OTP, session timeout, concurrent session tracking, account lockout after repeated failures, CAPTCHA trigger, and password policy exist. | Optional polish: explicit remember-me feature test and production social login only if required. |
| 3 | Audit Logging and Transaction Tracking | Complete | Auth logs, access logs, error logs, CRUD/workflow audit logs, old/new value evidence, searchable/filterable viewers, CSV exports, and 90-day archive command exist. | Optional polish: stronger suspicious-activity dashboard badges. |
| 4 | Comprehensive Dashboard | Partial | Role dashboards, cards, quick actions, recent activity, system health, date filters, Chart.js assets, AJAX dashboard endpoint, and responsive layout exist. | Add richer performance metrics, active-now users, and screenshot proof of charts/filters. |
| 5 | Real-Time Notifications | Partial | Notification bell, unread count, notification center, mark-read/delete, preferences, SSE endpoint, in-app delivery, email-capable notifications, and simulated SMS evidence exist. Gmail SMTP test infrastructure is configured. | Capture live SSE proof and received-email proof; real SMS remains simulated. |
| 6 | Warning and Alert System | Partial | Failed-login warning, CAPTCHA trigger, low-stock warnings, storage warning command, backup failure alerts, session countdown, and deletion confirmations exist. | Add password re-entry for sensitive deletes and stronger bulk/cascade warning modals. |
| 7 | Automated Backup System | Partial | Manual backups, scheduled commands, backup records, checksum/size/integrity metadata, retention cleanup, PostgreSQL `pg_dump` support/fallback, and backup notifications exist. | Install PostgreSQL client tools or set `PG_DUMP_PATH`; capture backup success/failure email proof; cloud/external destination remains demo/config proof unless required. |
| 8 | Import and Export | Partial | Inventory CSV import template, validation preview, duplicate detection, commit counts, failed-row CSV report, CSV exports, report Excel exports, and export evidence records exist. | Excel import and live progress bar remain optional polish; CSV is the completed demo path. |
| 9 | Reporting System | Partial | Six report types work: User Activity, Transaction Summary, Audit Trail, System Usage, Inventory Summary, Borrowing Summary. Filters, preview, CSV/Excel/PDF export, favorites, and schedule evidence exist. | Custom dynamic report builder and automated scheduled report email execution remain optional/advanced work. |
| 10 | PDF Generation and Printing | Partial | DomPDF report template exists with report title, filters, generation date, footer, prepared-by/signature area, and PDF download evidence. | Capture final PDF sample screenshot/file; direct email-PDF action remains optional polish. |
| 11 | CRUD Operations With Notifications | Partial | Inventory and borrowing CRUD/workflow actions are implemented with success feedback, audit logs, notifications, soft delete/restore, and optimistic locking. | Add audit trail panels consistently on detail screens and password re-entry for destructive actions. |
| 12 | Form Validation and UX | Partial | Server-side validation, required fields, email/unique checks, date/numeric/file validation, Blade error messages, breadcrumbs, empty states, and some draft/status UX exist. | Add richer client-side inline validation, submit loading states, autosave persistence, and unsaved-leave confirmation. |
| 13 | Advanced Data Controls | Partial | Pagination, global search, filters, sorting, bulk actions, and current-view CSV export exist across inventory/log/borrowing screens. | Add column visibility and true column-specific search/export-to-PDF for current view if required. |
| 14 | Advanced User Management | Partial | Admin user CRUD, role assignment, status changes, impersonation, login history/session viewing, and force logout exist. | Add bulk user import/export and fuller activity analytics if time permits. |
| 15 | Site Settings and Content Management | Partial | Settings page, maintenance mode, grouped settings, SMTP/Gmail config via `.env`, backup/security/notification settings, and rate limit setting evidence exist. | Add logo/favicon upload, notification template editor, API key management only if required, and effective global MFA setting behavior. |
| 16 | Security and Performance | Partial | Throttle middleware, ORM queries, CSRF, output escaping, sanitization, hashed passwords, security headers, upload validation, and passing security tests exist. | Capture HTTPS/HSTS/secure-cookie production proof and performance evidence. |
| 17 | Professional UI/UX Design | Partial | Tailwind responsive layout, consistent styling, breadcrumbs, empty states, charts, and mobile-ready views exist. | Capture mobile/cross-browser/accessibility evidence; add skeleton/loading states if time permits. |
| 18 | Documentation and Deliverables | Partial | README, API routes, architecture overview, ERD Mermaid, screenshot checklist, known limitations, demo accounts, QA checklist, and current fix batches exist. | Generate SQL dump, capture screenshots, produce `docs/user-manual.pdf`, create 10-slide presentation, add live demo URL, and push to a Git repository if required. |
| Bonus | Additional Recommended Features | Not targeted | API route catalog exists; advanced charts exist in dashboard basics. | Swagger/OpenAPI, i18n, chat/helpdesk, PWA, AI, workflow engine are optional and lower priority than final deliverables. |

### Highest-Priority Remaining Work

1. Generate the final SQL dump at `docs/database/sql-dumps/edustock.sql`; install PostgreSQL client tools or set `PG_DUMP_PATH` first because `pg_dump`/`psql` are not on PATH.
2. Capture all screenshots listed in `docs/submissions/SCREENSHOT_CHECKLIST.md`.
3. Produce `docs/user-manual.pdf` from actual screenshots.
4. Create the final 10-slide presentation under `presentation/`.
5. Add the live demo URL or an explicit placeholder/value in README and submission materials.
6. Run `php artisan edustock:mail-test` or visit `/admin/test-mail` as admin, then capture received-email proof without exposing credentials.
7. Record final command evidence after all remaining deliverables are prepared.

### Current Grade Outlook

Based on visible code and documentation evidence only, EduStock currently appears to satisfy the critical system functionality and most high-value technical requirements. The largest remaining grading risk is not core app behavior; it is final submission evidence: SQL dump, screenshots, user manual PDF, slide deck, live URL, and email proof.

## Page 1

MINI PROJECT CRITERIA GUIDE 
ITSD 82 - Web Software Tools 
Program: BSIT 3C 
Units: 2.0 (Lecture) / 0.0 (Laboratory) 
Schedule: Thursday 1:00 PM - 3:00 PM 
Room: CISC Room 3 
 
PROJECT OVERVIEW 
Students must first identify a real-life problem scenario within their chosen domain (such as educational 
institutions struggling with manual enrollment processes, healthcare facilities losing patient records, or retail 
businesses facing inventory mismanagement, etc…), then create a problem-solution approach by analyzing the 
root causes, affected stakeholders, and operational inefficiencies, and finally design and develop a 
comprehensive web-based system that provides a scalable, automated solution to address these challenges, 
ensuring the system demonstrates professional-grade features, security standards, and user experience design 
that directly solves the identified problem while improving operational efficiency and data integrity. 
 
MANDATORY FEATURES & CRITERIA 
1. USER ROLE MANAGEMENT (15 Points) 
Requirement: Minimum 2 user types with distinct permissions 
Role Description Access Level 
Administrator Full system control All modules + User Management + Settings 
Standard User Regular operations Assigned modules only (CRUD on own data) 
Custom Role (Optional) Specialized access Auditor, Manager, Guest, etc. 
Required Features: 
• [ ] Role-based access control (RBAC) 
• [ ] Permission assignment per module 
• [ ] User status management (Active/Inactive/Suspended) 
• [ ] Profile management with avatar upload 
• [ ] Password reset functionality 
 
2. AUTHENTICATION SYSTEM (15 Points) 
Required Features: 
Feature Implementation Details 
Secure Login Email/Username + Password with encryption 
Remember Me Persistent login sessions 
Multi-Factor Authentication (MFA) OTP via Email or SMS 
Password Recovery Secure token-based reset via email 
Session Management Timeout after inactivity, concurrent session handling 
Account Lockout Temporary lock after 5 failed attempts 
Password Policy Min 8 chars, uppercase, lowercase, number, special char 
Social Login (Optional) Google/GitHub/Facebook OAuth 
 
3. AUDIT LOGGING & TRANSACTION TRACKING (10 Points) 
Required Logs: 
Log Type Data Captured 
Authentication Logs Login/logout attempts, IP address, device info, timestamp 
Transaction Logs All CRUD operations, user ID, old value → new value 
Error Logs System errors with stack traces 
Access Logs Page visits, feature usage 
Features: 
• [ ] Searchable and filterable log viewer (Admin only) 
• [ ] Export logs to Excel/CSV

## Page 2

• [ ] Auto-archive logs older than 90 days 
• [ ] Visual indicators for suspicious activities 
 
4. COMPREHENSIVE DASHBOARD (15 Points) 
Required Statistics Widgets: 
Widget Data Visualization 
User Statistics Total users, active now, new registrations (chart) 
Transaction Overview Daily/Weekly/Monthly activity graphs 
System Health Server uptime, database size, storage usage 
Quick Actions Shortcut buttons for frequent tasks 
Recent Activities Real-time feed of latest system actions 
Performance Metrics Page load times, error rates 
Technical Requirements: 
• [ ] Interactive charts (Chart.js, D3.js, or similar) 
• [ ] Date range filters (Today, Week, Month, Custom) 
• [ ] Refresh data without page reload (AJAX) 
• [ ] Responsive grid layout 
 
5. REAL-TIME NOTIFICATIONS (10 Points) 
Notification Types: 
Type Trigger Delivery Method 
System Notifications Successful operations In-app toast/popup 
Warning Alerts Low stock, failed login attempts In-app + Email 
Critical Alerts System errors, security breaches In-app + Email + SMS 
Reminder Notifications Upcoming deadlines, schedules In-app + Email 
Features: 
• [ ] Notification bell icon with unread count badge 
• [ ] Mark all as read / Delete notifications 
• [ ] Notification preferences per user 
• [ ] WebSocket or Server-Sent Events for real-time updates 
 
6. WARNING & ALERT SYSTEM (5 Points) 
Context-Aware Warnings: 
Scenario Warning Type Action 
Failed login attempts ≥ 3 Security Alert CAPTCHA trigger + Email admin 
Storage capacity ≥ 85% System Warning Email admin + suggest cleanup 
Record deletion Confirmation Modal Require password re-entry 
Bulk operations Warning Modal Show impact summary 
Session expiration Timeout Warning 5-minute countdown alert 
 
7. AUTOMATED BACKUP SYSTEM (10 Points) 
Backup Requirements: 
Component Schedule Destination 
Database Weekly at 2:00 AM Email attachment + Cloud storage 
File uploads Weekly (Sundays) Email + External drive 
Full system Monthly Compressed archive via email 
Features: 
• [ ] Configurable backup schedule in Site Settings 
• [ ] Email notification on backup success/failure 
• [ ] One-click manual backup option 
• [ ] Backup integrity verification 
• [ ] 30-day retention policy display

## Page 3

8. IMPORT & EXPORT FUNCTIONALITY (10 Points) 
Import Features: 
• [ ] Bulk upload via Excel/CSV templates 
• [ ] Data validation before import (preview errors) 
• [ ] Duplicate detection and handling 
• [ ] Import progress bar with success/failure count 
• [ ] Download error report for failed rows 
Export Features: 
Format Use Case 
Excel (.xlsx) Data analysis, editing 
CSV System migration, backups 
PDF Reports, official documents 
JSON/XML API integration (Optional) 
 
9. REPORTING SYSTEM (10 Points) 
Required Reports: 
Report Name Filters Available Output Format 
User Activity Report Date range, user role, action type PDF, Excel 
Transaction Summary Period, category, status PDF, Excel, Chart 
Audit Trail Report User, date, module, action PDF, Excel 
System Usage Statistics Monthly, quarterly, yearly PDF with graphs 
Custom Report Builder Dynamic filters PDF, Excel 
Features: 
• [ ] Print-friendly CSS styling 
• [ ] Report scheduling (auto-generate monthly) 
• [ ] Email reports automatically 
• [ ] Save favorite report configurations 
 
10. PDF GENERATION & PRINTING (5 Points) 
Requirements: 
• [ ] Professional PDF templates with logo and header/footer 
• [ ] Page numbers and generation date on all PDFs 
• [ ] Digital signature placeholder (Optional) 
• [ ] One-click print optimization 
• [ ] Download or email PDF options 
 
11. CRUD OPERATIONS WITH NOTIFICATIONS (10 Points) 
Standard for ALL CRUD operations: 
Operation User Feedback Admin Notification 
CREATE Success toast + redirect to list Log entry created 
READ Detail view with audit trail - 
UPDATE Success message + highlight changes Log entry with diff 
DELETE Confirmation modal → Success message Log entry + warning if bulk 
Requirements: 
• [ ] Soft delete (mark as deleted, don't purge) 
• [ ] Restore deleted items option (Admin) 
• [ ] Cascade delete warnings 
• [ ] Optimistic locking (prevent concurrent edit conflicts) 
 
12. FORM V ALIDATION & USER EXPERIENCE (10 Points) 
Validation Standards: 
Field Type Validation Rules 
Required fields Red asterisk, client + server validation

## Page 4

Email Format check, uniqueness check 
Phone Format mask, country code support 
Dates Range validation, future/past restrictions 
Numbers Min/max bounds, decimal precision 
Files Type, size, dimension restrictions 
UX Enhancements: 
• [ ] Inline validation (on blur) 
• [ ] Loading spinners on submit 
• [ ] Auto-save drafts for long forms 
• [ ] Confirmation before leaving unsaved forms 
• [ ] Accessible error messages (screen reader friendly) 
 
13. ADV ANCED DATA CONTROLS (10 Points) 
Required Features: 
Feature Implementation 
Pagination 10/25/50/100 items per page selector 
Search Global search + column-specific search 
Filters Date range, status, category dropdowns 
Sorting Click column headers (ASC/DESC) 
Bulk Actions Select multiple → Delete/Export/Update status 
Column Visibility Show/hide columns preference 
Data Export Current view to Excel/PDF 
 
14. ADV ANCED USER MANAGEMENT (Admin Only) (10 Points) 
Features: 
• [ ] Create/edit/delete user accounts 
• [ ] Assign/modify user roles and permissions 
• [ ] Impersonate user (login as user for support) 
• [ ] View user login history and device info 
• [ ] Force logout user from all devices 
• [ ] Bulk user import/export 
• [ ] User activity analytics (last active, most used features) 
 
15. SITE SETTINGS & CONTENT MANAGEMENT (10 Points) 
Configurable Settings: 
Category Options 
Branding Site name, logo, favicon, theme colors 
Email Settings SMTP configuration, notification templates 
Security Password policy, session timeout, 2FA enforcement 
Backup Schedule, retention period, email recipients 
Notifications Default notification preferences 
Maintenance Mode Toggle + custom message 
API Settings Rate limits, API keys (if applicable) 
 
16. SECURITY & PERFORMANCE (15 Points) 
Required Implementations: 
Feature Description 
Rate Limiting Middleware: Max 100 requests/minute per IP 
SQL Injection Prevention Parameterized queries/ORM 
XSS Protection Output encoding, CSP headers 
CSRF Tokens All state-changing forms 
HTTPS Enforcement Secure cookie flags 
Password Hashing bcrypt/Argon2 (no MD5/SHA1)

## Page 5

Input Sanitization Strip HTML tags where not allowed 
Security Headers HSTS, X-Frame-Options, X-Content-Type-Options 
 
17. PROFESSIONAL UI/UX DESIGN (10 Points) 
Design Standards: 
• [ ] Responsive design (Mobile, Tablet, Desktop) 
• [ ] Consistent color scheme and typography 
• [ ] Loading states and skeleton screens 
• [ ] Empty state illustrations/messages 
• [ ] Breadcrumb navigation 
• [ ] Dark mode toggle (Optional) 
• [ ] Accessibility compliance (WCAG 2.1 AA) 
• [ ] Cross-browser compatibility (Chrome, Firefox, Safari, Edge) 
 
18. ADDITIONAL RECOMMENDED FEATURES (Bonus: +10 Points) 
Feature Description 
API Documentation Swagger/OpenAPI for all endpoints 
Multi-language Support i18n implementation (EN + 1 local language) 
Chat/Help Desk In-app support chat or ticket system 
Data Visualization Advanced charts with drill-down capability 
Mobile App PWA or React Native companion 
AI Integration Smart suggestions, automated categorization 
Workflow Engine Approval chains, automated triggers 
 
GRADING RUBRICS 
Total Points: 200 Points Converted to 100-0 Scale 
Category Raw Points Weight % Scoring Criteria 
User Management 15 7.5% Multiple roles, permissions, profiles 
Authentication 15 7.5% Security, MFA, session handling 
Audit Logging 10 5.0% Complete transaction tracking 
Dashboard 15 7.5% Statistics, charts, interactivity 
Notifications 10 5.0% Real-time, multi-channel 
Warning System 5 2.5% Context-aware alerts 
Backup System 10 5.0% Automated, email delivery 
Import/Export 10 5.0% Multiple formats, validation 
Reporting 10 5.0% Comprehensive, scheduled 
PDF/Print 5 2.5% Professional output 
CRUD Standards 10 5.0% Notifications, soft delete 
Form Validation 10 5.0% Client & server side, UX 
Data Controls 10 5.0% Pagination, filters, sorting 
Admin User Mgmt 10 5.0% Advanced controls, impersonation 
Site Settings 10 5.0% Configurable, flexible 
Security 15 7.5% Rate limiting, headers, encryption 
UI/UX Design 10 5.0% Responsive, professional, accessible 
Documentation 10 5.0% Code comments, user manual, API docs 
Bonus Features +10 +5.0% Additional innovative features 
 
SCORING SCALE (100-0) 
Score Grade Description Status 
95-100 1.0 Excellent Exceptional quality, exceeds all requirements, production-ready with 
outstanding features and documentation

## Page 6

90-94 1.25 Superior Outstanding work, all requirements met with advanced implementations 
and professional polish 
85-89 1.5 Very Good High quality, minor gaps in bonus features or documentation, system 
fully functional 
80-84 1.75 Good Above average, core requirements complete, some advanced features 
missing or partially implemented 
75-79 2.0 Satisfactory Acceptable, all critical features present but lacking refinement or minor 
security/design issues 
70-74 2.25 Fair Passing, basic functionality works but significant gaps in features, 
security, or user experience 
65-69 2.5 Below 
Average 
Marginal pass, core features incomplete or major bugs present, requires 
revision 
60-64 2.75 Poor Inadequate, multiple critical requirements missing, system unstable or 
unusable 
55-59 3.0 Very Poor Failing level, major portions non-functional, little evidence of effort or 
understanding 
50-54 4.0 Insufficient Serious deficiencies, minimal functionality, does not meet academic 
standards 
Below 
50 
5.0 Failed Unacceptable, non-functional or plagiarized work, no demonstration of 
learning outcomes 
 
DELIVERABLES CHECKLIST 
Students must submit: 
• [ ] Source Code (GitHub repository with README) 
• [ ] Database Schema (ER Diagram + SQL dump) 
• [ ] User Manual (PDF with screenshots) 
• [ ] Technical Documentation (API docs, architecture diagram) 
• [ ] Presentation (10 slides demoing features) 
• [ ] Live Demo URL (deployed application) 
• [ ] Test Accounts (Admin + User credentials) 
 
Prepared by: RMB

# EduStock Final Presentation Outline

Status: outline ready; PPTX pending human slide assembly and screenshot insertion.

Do not include `.env`, Gmail App Passwords, SMTP passwords, OTP values, database passwords, or private inbox settings in slides.

## Slide 1 - Title And Team

- Title: EduStock: A Web-Based School Inventory and Equipment Borrowing Management System
- Include team/member names, class/section, instructor, date.
- Screenshot placeholder: Login page or dashboard hero screenshot.
- Speaking notes: Introduce the problem domain and the final system.

## Slide 2 - Problem Scenario

- Manual inventory tracking causes lost items, unclear borrower accountability, and weak audit visibility.
- Borrowing workflows need approvals, due dates, and return condition tracking.
- Screenshot placeholder: Spreadsheet/manual-process illustration or inventory list.
- Speaking notes: Explain the school workflow pain points.

## Slide 3 - Proposed Solution

- EduStock centralizes inventory, borrowing, returns, notifications, reports, audit logs, backups, and settings.
- Built with Laravel, PostgreSQL, Blade/Tailwind, Chart.js, DomPDF, and CSV/Excel exports.
- Screenshot placeholder: Admin dashboard.
- Speaking notes: Summarize the implemented application.

## Slide 4 - Users And Roles

- Administrator: full system control.
- Inventory Staff: operational inventory and borrowing workflows.
- Borrower/User: request and track borrowed items.
- Auditor/Viewer: read-only monitoring.
- Screenshot placeholder: User management and role permissions screens.
- Speaking notes: Emphasize RBAC and permission boundaries.

## Slide 5 - Inventory Module

- Item CRUD, categories, locations, images, stock movements, low-stock warnings, import/export.
- Sensitive deletes require current-password confirmation.
- Screenshot placeholder: Inventory list, item form, low-stock badge.
- Speaking notes: Walk through item lifecycle and controls.

## Slide 6 - Borrowing Workflow

- Borrow request, approval/rejection, release, return, overdue, damaged, and lost flows.
- Audit trail appears on detail screens.
- Screenshot placeholder: Borrow request detail and return workflow.
- Speaking notes: Demonstrate end-to-end accountability.

## Slide 7 - Dashboard, Alerts, Notifications

- Role dashboards, active-now metric, performance estimate, suspicious activity, notification bell, SSE with polling fallback.
- Warning/critical alert email evidence path.
- Screenshot placeholder: Dashboard cards and notification dropdown.
- Speaking notes: Show monitoring and alert proof.

## Slide 8 - Reports, PDF, Import/Export

- Six report types, CSV/Excel/PDF exports, favorites, scheduled report email command, Email PDF action.
- Inventory and user CSV import/export evidence.
- Screenshot placeholder: Report center and PDF sample.
- Speaking notes: Highlight final defense outputs.

## Slide 9 - Security, Logs, Backups

- MFA, lockout, CAPTCHA threshold, security headers, audit/access/error logs, PostgreSQL backups, integrity verification, backup email evidence.
- Screenshot placeholder: Audit log, backup page, settings security section.
- Speaking notes: Explain defense-ready security controls.

## Slide 10 - Conclusion And Future Work

- EduStock meets the core mini-project requirements and has final evidence guides.
- Future work: live deployment URL, real cloud backup provider, optional dynamic report builder, optional Excel inventory import.
- Screenshot placeholder: Final dashboard or architecture diagram.
- Speaking notes: Close with readiness status and remaining human submission tasks.


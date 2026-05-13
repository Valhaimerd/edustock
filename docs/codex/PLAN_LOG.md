# EduStock Plan Log

## 2026-05-13 - Documentation Preparation And Implementation Roadmap

### Phase 0: Project Grounding

- Inspect the Laravel project structure and existing dependencies.
- Create required documentation directories.
- Extract the v2 guideline-aligned DOCX documents into readable Markdown.
- Record the PostgreSQL decision and initial implementation context.

Status: prepared in this batch.

### Phase 1: Foundation, Auth, And RBAC

- Configure Laravel for PostgreSQL consistently in `.env`, `.env.example`, and setup docs.
- Add authentication scaffolding and role-specific application layout.
- Implement roles, permissions, user statuses, profile/avatar, password reset, login history, user sessions, force logout, and impersonation.
- Enforce authorization through middleware, policies/gates, and tests.

Acceptance gate: four seeded roles can log in and access only permitted pages/actions.

### Phase 2: Inventory Management

- Build categories, locations, items, item images, stock quantities, low-stock thresholds, condition/status tracking, soft delete/restore, and optimistic locking.
- Record stock movements for quantity and condition changes.
- Add searchable/filterable tables with pagination, sorting, bulk actions where appropriate, and current-view export planning.

Acceptance gate: Admin/Inventory Staff can manage inventory and every important change creates stock movement and audit evidence.

### Phase 3: Borrowing And Returns

- Build borrow requests, request line items, approval, rejection, release, return records, overdue status, damaged/lost tagging, cancellation, and borrower history.
- Enforce ownership rules for Borrower/User.
- Notify relevant users and log every workflow action.

Acceptance gate: a request can move from submission through staff decision, release, return, audit trail, and reportable history.

### Phase 4: Audit, Notifications, And Dashboard

- Implement audit logs, access logs, error logs, suspicious activity indicators, notification center, preferences, warning rules, and SSE notification stream.
- Build dashboard cards, charts, date filters, recent actions, quick actions, system health, backup status, storage warning, and AJAX refresh.

Acceptance gate: Admin can monitor system activity; role dashboards show relevant live or refreshable data.

### Phase 5: Import, Export, Reports, And PDF

- Add CSV/Excel templates, validation preview, duplicate detection, progress tracking, failed-row error reports, and filtered exports.
- Build report center, custom report builder, favorite report configurations, generated report history, PDF templates, scheduled monthly reports, and email delivery.

Acceptance gate: required reports and exports can be generated with filters and demo evidence.

### Phase 6: Backups, Settings, Security, And Submission

- Build backup management, backup destinations, manual/scheduled backups, integrity checks, retention display, maintenance mode, and backup notifications.
- Add branding, SMTP, security, backup, notification, API, and maintenance settings.
- Complete final deliverables: ERD, SQL dump, README, API docs, technical documentation, user manual screenshots, 10-slide presentation, live demo URL, and test accounts.

Acceptance gate: final mini project criteria can be demonstrated end to end.

## Constraints For All Phases

- PostgreSQL is the official database even where older specification text mentions MySQL/MariaDB.
- Table names must stay lowercase snake_case.
- Build only EduStock school inventory and equipment borrowing features.
- Keep backend authorization stronger than UI-only hiding.
- Preserve auditability for important actions.

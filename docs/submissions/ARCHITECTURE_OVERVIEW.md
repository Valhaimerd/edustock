# EduStock Architecture Overview

EduStock is a Laravel 12 monolith using Blade/Tailwind for server-rendered UI, PostgreSQL for persistence, Laravel policies/middleware for access control, and service classes for business workflows.

## Layers

| Layer | Responsibility |
| --- | --- |
| Routes | `routes/web.php` and `routes/auth.php` define protected module routes, auth routes, AJAX dashboard data, and SSE notification stream. |
| Middleware | Active user, MFA, role, permission, session timeout, session tracking, maintenance mode, and security headers. |
| Controllers | Thin HTTP layer for admin, inventory, borrowing, reports, notifications, profile, settings, and backups. |
| Form requests | Authorization and validation for login, users, inventory, borrowing, returns, profile, and settings. |
| Services | Audit, authentication security, inventory, borrowing, notifications, dashboard, backups, settings, session tracking, warnings, and reports. |
| Models | Eloquent models for identity/RBAC, inventory, borrowing, notifications/logs, reports, imports/exports, backups, and settings. |
| Views | Blade layouts, components, and module pages. |
| Tests | Feature tests verify role security, workflows, warnings, backups, dashboards, notifications, logs, and final demo scenarios. |

## Main Data Flow

1. User authenticates through login and optional MFA.
2. Middleware checks active status, MFA, session timeout, role, and permission.
3. Controller delegates validation to a form request.
4. Service performs workflow changes inside transactions where needed.
5. Models persist data in PostgreSQL.
6. Audit and notification services record evidence for important actions.
7. Blade pages, AJAX dashboard endpoints, exports, or SSE responses present results.

## Operational Workflows

- Inventory changes create item rows, stock movement rows, audit logs, low-stock warnings, and notifications.
- Borrowing moves through pending, approved/rejected, released, returned, overdue, damaged, or lost states.
- Backups create records with type, destination, size, checksum, status, retention metadata, and audit evidence.
- Settings updates sanitize input, store grouped configuration values, and create audit logs.

See `docs/submissions/architecture_diagram.mmd` for the diagram source.

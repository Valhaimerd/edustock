# Screenshot Insertion Guide

Capture actual application screens. Do not fabricate screenshots or use placeholder UI images in the final PDF.

## Folder Mapping

| Manual Area | Screenshot Folder |
| --- | --- |
| Login, MFA, password/reset proof | `docs/screenshots/auth/` |
| Dashboards and charts | `docs/screenshots/dashboard/` |
| User and role management | `docs/screenshots/users/` |
| Inventory and item forms | `docs/screenshots/inventory/` |
| Borrowing and returns | `docs/screenshots/borrowing/` |
| Notification bell, center, SSE, mail proof | `docs/screenshots/notifications/` |
| Reports, PDF, CSV, Excel, import/export | `docs/screenshots/reports/` |
| Backups and backup email evidence | `docs/screenshots/backups/` |
| Settings and maintenance | `docs/screenshots/settings/` |
| 403, headers, security checklist proof | `docs/screenshots/security/` |
| Mobile, tablet, cross-browser proof | `docs/screenshots/responsive/` |

## Secret-Safe Capture Rules

- Never capture `.env`.
- Never capture Gmail App Password setup pages.
- Never capture SMTP password fields.
- Never show raw OTP values unless the instructor explicitly requires OTP proof; prefer the MFA challenge screen and safe inbox subject proof.
- Mask private email addresses if needed.


# EduStock Deliverables Checklist

| Deliverable | Location | Status |
| --- | --- | --- |
| Source code | Repository root | Complete Laravel project with tests and docs. |
| Final README | `README.md` | Updated for PostgreSQL setup and demo readiness. |
| Environment example | `.env.example` | PostgreSQL defaults included. |
| Database migrations/seeders | `database/migrations`, `database/seeders` | Completed locally with `php artisan migrate:fresh --seed`; rerun for final command evidence. |
| Storage link | `public/storage` | Completed locally with `php artisan storage:link`; verify after moving machines. |
| SQL dump | `docs/database/sql-dumps/edustock.sql` | Generate with `pg_dump` after final seed. |
| ERD Mermaid source | `docs/database/erd/edustock_erd.mmd` | Added; export to PNG/PDF if required. |
| Architecture overview | `docs/submissions/ARCHITECTURE_OVERVIEW.md` | Added. |
| Architecture Mermaid source | `docs/submissions/architecture_diagram.mmd` | Added; export to PNG/PDF if required. |
| API/route catalog | `docs/submissions/API_ROUTES.md` | Added from route descriptions. |
| Report/PDF evidence | `/reports` | Generate preview plus CSV, Excel, and PDF outputs before screenshots. |
| Inventory import evidence | `/inventory/import` | Use CSV template, preview, commit, and failed-row report before screenshots. |
| Gmail SMTP proof | `/admin/test-mail`, `php artisan edustock:mail-test` | Capture received email proof without exposing credentials. |
| Demo accounts | `docs/submissions/DEMO_ACCOUNTS.md` | Added. |
| QA checklist | `docs/codex/FINAL_QA_CHECKLIST.md` | Added. |
| Screenshot checklist | `docs/submissions/SCREENSHOT_CHECKLIST.md` | Added. |
| Screenshot files | `screenshots/` | Human must capture final images. |
| Known limitations | `docs/submissions/KNOWN_LIMITATIONS.md` | Added. |
| User manual PDF | `docs/user-manual.pdf` | Human must produce final PDF from screenshots/manual. |
| Presentation | `presentation/` | Human must add final slides. |
| Live demo URL | README/submission form | Add deployed URL before final submission. |

Final command evidence to record:

```bash
php artisan optimize:clear
php artisan migrate:fresh --seed
php artisan route:list
php artisan test
npm run build
```

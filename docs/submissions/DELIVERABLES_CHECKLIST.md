# EduStock Deliverables Checklist

| Deliverable | Location | Status |
| --- | --- | --- |
| Source code | Repository root | Complete Laravel project with tests and docs. |
| Final README | `README.md` | Batch 3 refresh planned; live demo URL remains placeholder until deployed. |
| Environment example | `.env.example` | PostgreSQL defaults included; `PG_DUMP_PATH=` remains a safe placeholder. |
| Database migrations/seeders | `database/migrations`, `database/seeders` | Completed locally with `php artisan migrate:fresh --seed`; rerun for final command evidence. |
| Storage link | `public/storage` | Verified by `php artisan storage:link`; link already exists locally. |
| SQL dump | `docs/database/sql-dumps/edustock.sql` | Pending. `pg_dump` is not on PATH; see SQL dump README. |
| ERD Mermaid source | `docs/database/erd/edustock_erd.mmd` | Added; PNG pending external Mermaid rendering. |
| Architecture overview | `docs/submissions/ARCHITECTURE_OVERVIEW.md` | Added. |
| Architecture Mermaid source | `docs/submissions/architecture_diagram.mmd` | Added; PNG pending external Mermaid rendering. |
| API/route catalog | `docs/submissions/API_ROUTES.md` | Added from route descriptions. |
| Report/PDF evidence | `/reports` | Generate preview plus CSV, Excel, and PDF outputs before screenshots. |
| Inventory import evidence | `/inventory/import` | Use CSV template, preview, commit, and failed-row report before screenshots. |
| Gmail SMTP proof | `/admin/test-mail`, `php artisan edustock:mail-test` | Capture received email proof without exposing credentials. |
| Demo accounts | `docs/submissions/DEMO_ACCOUNTS.md` | Added. |
| QA checklist | `docs/codex/FINAL_QA_CHECKLIST.md` | Added; final signature fields pending human sign-off. |
| Screenshot checklist | `docs/submissions/SCREENSHOT_CHECKLIST.md` | Refreshed for final evidence set. |
| Screenshot folders | `screenshots/`, `docs/screenshots/` | Folder structure prepared; images pending human capture. |
| Known limitations | `docs/submissions/KNOWN_LIMITATIONS.md` | Added. |
| User manual PDF | `docs/user-manual.pdf` | Pending human screenshot capture; finalization guide added under `docs/user-manual/`. |
| Presentation | `presentation/EduStock_Final_Presentation_Outline.md` | Outline prepared; PPTX pending human slide assembly unless a safe PPTX tool is used. |
| Diagram rendering guide | `docs/submissions/DIAGRAM_RENDERING_GUIDE.md` | Added because no local Mermaid renderer is on PATH. |
| Live demo URL | README/submission form | `To be added after deployment`; do not invent a URL. |

Final command evidence to record:

```bash
php artisan optimize:clear
php artisan migrate:status
php artisan route:list
php artisan test
npm run build
```

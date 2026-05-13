# PostgreSQL Alignment Audit

## Summary

EduStock is currently aligned to PostgreSQL for local execution and documentation. The active Laravel database connection is `pgsql`, migrations have run, README uses PostgreSQL setup commands, and backup/dump paths use `pg_dump`.

## `.env` Status

Observed DB settings without exposing password:

- `DB_CONNECTION=pgsql`
- `DB_HOST=127.0.0.1`
- `DB_PORT=5432`
- `DB_DATABASE=EduStock`
- `DB_USERNAME=postgres`

Risk: `.env` contains a real local DB password. Do not commit or screenshot `.env`.

## `.env.example` Status

Observed expected settings:

- `DB_CONNECTION=pgsql`
- `DB_HOST=127.0.0.1`
- `DB_PORT=5432`
- `DB_DATABASE=EduStock`
- `DB_USERNAME=postgres`
- `DB_PASSWORD=your_postgres_password`

Status: Complete.

## Runtime Config Status

- `php artisan about` reported database driver `pgsql`.
- `php artisan config:show database` reported default connection `pgsql`.
- `php artisan migrate:status` showed all migrations ran.

Note: Laravel still contains default `mysql`, `mariadb`, and `sqlsrv` connection config arrays in `config/database.php`. This is normal Laravel scaffolding and not a project alignment problem because the default connection is `pgsql`.

## Migration Compatibility

Search findings:

- No project migration usage of MySQL-only `enum` column syntax was found.
- No MySQL collation/charset raw migration statements were found in app migrations.
- Table names are lowercase snake_case.
- PostgreSQL-compatible Eloquent schema builder usage is the norm.

Status: Complete, based on visible migrations.

## Model Compatibility

Models use standard Eloquent relationships, casts, soft deletes, and fillable arrays. No model-level MySQL-specific query assumptions were found.

Status: Complete.

## Raw SQL Findings

Search findings:

- `app/Services/DashboardService.php` uses `selectRaw("DATE({$column}) as bucket, COUNT(*) as total")` and `selectRaw('COALESCE(module, ?) as module_name, COUNT(*) as total', ['system'])`.
- These expressions are compatible with PostgreSQL for the current usage and are parameterized where values are dynamic.
- No dangerous unguarded MySQL-only raw SQL was found.

Status: Low risk.

## Dump And Backup Instructions

Evidence:

- README uses `pg_dump -U postgres -d EduStock -F p -f docs/database/sql-dumps/edustock.sql`.
- `docs/database/sql-dumps/README.md` uses `pg_dump -U postgres -d "EduStock"`.
- `app/Services/BackupService.php` uses `pg_dump`, supports `PG_DUMP_PATH`, and fails safely if unavailable.
- `tests/Feature/Security/Batch9SystemControlsTest.php` verifies safe failure when `pg_dump` is missing.

Status: Complete, with local tooling caveat.

## Database Name Case Warning

The database name is `EduStock` with uppercase letters. PostgreSQL folds unquoted identifiers to lowercase, but database names supplied as command arguments are literal in connection strings. Use quotes in shell SQL creation commands:

```bash
psql -U postgres -c "CREATE DATABASE \"EduStock\" OWNER postgres;"
```

Use `-d EduStock` or `-d "EduStock"` depending on shell quoting behavior.

## Owner/User Notes

Expected owner/user is `postgres`. Configuration matches this expectation. Avoid exposing the local password in documentation, screenshots, or commits.

## Remaining PostgreSQL Issues

| Issue | Risk | Fix |
| --- | --- | --- |
| Extracted source specs Doc 16 still contain MySQL/mysqldump examples. | Medium documentation confusion. | Keep final README/context override visible; optionally annotate extracted specs as superseded for database choice. |
| `pg_dump` may not be installed or on PATH on demo machine. | Medium backup/dump risk. | Install PostgreSQL client tools or set `PG_DUMP_PATH`. |
| SQL dump file not present as final artifact. | High deliverable risk. | Generate `docs/database/sql-dumps/edustock.sql` before submission. |

# EduStock PostgreSQL SQL Dumps

Generate the current PostgreSQL database dump from the project root with:

```bash
pg_dump -U postgres -d "EduStock" > docs/database/sql-dumps/edustock.sql
```

If `pg_dump` is unavailable, install the PostgreSQL client tools and add the binary directory to `PATH`, or set `PG_DUMP_PATH` in `.env` to the full executable path.


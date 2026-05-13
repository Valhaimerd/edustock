# EduStock PostgreSQL SQL Dumps

Final dump target:

```text
docs/database/sql-dumps/edustock.sql
```

Generate the current PostgreSQL database dump from the project root with:

```bash
pg_dump -U postgres -d "EduStock" -F p -f docs/database/sql-dumps/edustock.sql
```

If your shell prompts for the PostgreSQL password, enter the local password from `.env`. Do not write or screenshot the password in documentation.

## If `pg_dump` Is Not On PATH

Install PostgreSQL client tools and add the PostgreSQL `bin` directory to `PATH`, then open a new terminal and run:

```powershell
where.exe pg_dump
where.exe psql
```

On Windows, common install paths look like:

```text
C:\Program Files\PostgreSQL\<version>\bin
```

If the app needs a configured path for backups, set only the private local `.env` value:

```env
PG_DUMP_PATH=C:\Program Files\PostgreSQL\<version>\bin\pg_dump.exe
```

Keep `.env.example` as a safe placeholder:

```env
PG_DUMP_PATH=
```

Do not mark the SQL dump complete unless `docs/database/sql-dumps/edustock.sql` exists and is non-empty.

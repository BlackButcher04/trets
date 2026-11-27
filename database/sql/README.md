# Database scripts

Two ways in, depending on whether the database already exists.

## Fresh install

Import the canonical schema (drops and recreates the 15 TRETS tables, 2 views and
the seed data):

```bash
mariadb -u root -p < trets.sql
```

PowerShell:

```powershell
Get-Content .\trets.sql -Raw | & "C:\Program Files\MariaDB 11.4\bin\mariadb.exe" -u root -p
```

`trets.sql` is always the **current** schema. It is destructive by design.

## Upgrade an existing database

Do **not** re-import `trets.sql` on a database with data. Apply the pending
scripts from [`changes/`](changes/) in numeric order:

```bash
mariadb -u root -p trets < changes/001_2026-11-27_add_must_change_password/001_2026-11-27_add_must_change_password.sql
```

Check [`changes/README.md`](changes/README.md) for the order and what has been
applied where.

## Change folders

```
changes/
└─ 001_2026-11-27_add_must_change_password/
   ├─ 001_2026-11-27_add_must_change_password.sql   forward script (+ rollback header)
   └─ schema_after.sql                              full schema after this change
```

`schema_after.sql` is a copy of `trets.sql` at the moment the change was applied,
so a folder can be read on its own: what changed, and what the schema looked like
afterwards.

## Rules

- One numbered folder per change; applied changes are never edited.
- The change script and `trets.sql` are updated together in the same commit.
- Scripts are written to be re-runnable wherever the engine allows it
  (`ADD COLUMN IF NOT EXISTS`, `CREATE TABLE IF NOT EXISTS`).

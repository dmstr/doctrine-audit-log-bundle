<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:32:11 UTC -->

# Migrations

[Documentation index](README.md) · [Package README](../README.md)

The bundle owns the table `dmstr_log_entries` and ships the migrations for it. It prepends its path to the `doctrine_migrations` configuration, so nothing is registered by hand:

| | |
|---|---|
| Namespace | `Dmstr\DoctrineAuditLog\Migrations` |
| Directory | `migrations/` of the bundle |

Run them with the application's migrations:

```bash
bin/console doctrine:migrations:migrate
```

| Migration | Effect |
|---|---|
| `Version20260516000001` | creates the log table, under its former name `ext_log_entries` |
| `Version20260713120000` | renames `ext_log_entries` to `dmstr_log_entries` |
| `Version20261208130000` | PostgreSQL only: renames the id sequence and the primary-key constraint to `dmstr_log_entries_id_seq` and `dmstr_log_entries_pkey`; no SQL on other platforms |

The migrations use the portable DBAL Schema API and run on MySQL/MariaDB and PostgreSQL; the test suite also runs them on SQLite.

## Platform notes

- **Existing `ext_log_entries` table.** `ext_log_entries` is also the table name of Gedmo's default log entry class. If the database already has such a table, the first migration fails. Rename or drop it first.
- **PostgreSQL.** `ALTER TABLE ... RENAME TO` renames neither the sequence nor the primary key. Until `Version20261208130000` has run, `doctrine:schema:validate` reports `DROP SEQUENCE ext_log_entries_id_seq CASCADE`, and `doctrine:schema:update --force` would drop the default of the id column and break every insert into the log. Run the migrations before any schema update. The migration finds the sequence through the id column, leaves objects that already have the new names alone and fails with an explicit error if the new sequence name belongs to another relation.
- **Schema tools.** `LogEntry` is a regular mapped entity, so `doctrine:migrations:diff` and `doctrine:schema:validate` compare the table with its mapping like any other; do not exclude it from them.

See also: [logging.md](logging.md), [upgrading.md](upgrading.md)

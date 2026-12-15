<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:32:11 UTC -->

# Development

[Documentation index](README.md) · [Package README](../README.md)

PHPUnit runs in a CLI-only container with PHP 8.5 and `pdo_sqlite`; no host PHP, no kernel and no database server are needed:

```bash
docker compose run --rm php
```

The container runs `composer install` and then `vendor/bin/phpunit`. The same suite runs on GitHub Actions (`.github/workflows/tests.yml`) for pushes to `main`, `master` and `feature/**` and for pull requests.

What the suite covers:

- the migrations on SQLite, and on the PostgreSQL platform the sequence rename and a database-free schema comparison,
- the security expression of the `LogEntry` resource, by reflection and evaluated with `tests/Fixtures/MapPermissionVoter.php`, a dependency-free voter that follows the contract described in [permissions.md](permissions.md),
- the `za7_core.permission` tag with `audit:read` and the prepended migrations path,
- the actor provider on its own, its wiring with and without `actor_provider`, and log entries flushed through an in-memory SQLite EntityManager with the listener the container builds: with a logged-in user, without a token, without a token storage and switched off,
- the `LogEntry` entity as a plain object.

See also: [permissions.md](permissions.md), [migrations.md](migrations.md)

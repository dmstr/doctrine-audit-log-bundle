<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:32:11 UTC -->

# Upgrading

[Documentation index](README.md) · [Package README](../README.md)

Steps for the releases that need action. All other changes are listed in the [CHANGELOG](../CHANGELOG.md).

## 0.4.1 to 0.4.2

No migration. Every change of a loggable entity made by a logged-in user now stores that user's identifier in `dmstr_log_entries.username`, see [logging.md](logging.md#who-made-the-change). The identifier is personal data; set `actor_provider: false` to keep entries without a username. An application that already calls `setActorProvider()` on `gedmo.listener.loggable` sets `actor_provider: false` too, so that only its own provider is set.

## 0.4.0 to 0.4.1

Run `doctrine:migrations:migrate`. On PostgreSQL, do not run `doctrine:schema:update --force` before `Version20261208130000` has run, see [migrations.md](migrations.md#platform-notes).

## 0.3.x to 0.4.0

The resource checks the permission attribute `audit:read` instead of `ROLE_ADMIN`, and PHP >= 8.5 is required (was >= 8.4).

1. Provide a voter for the attribute `audit:read`, see [permissions.md](permissions.md).
2. Grant it to the roles that may read the audit log in that voter's configuration, e.g. under `za7_core.permissions` as shown in [permissions.md](permissions.md).
3. Deploy the voter and the bundle together. Until both are in place, every request to the resource gets 403, administrators included.

## 0.2.x to 0.3.0

The table `ext_log_entries` is renamed to `dmstr_log_entries`. Run `doctrine:migrations:migrate`; the included migration renames the table and keeps its rows.

See also: [migrations.md](migrations.md), [permissions.md](permissions.md)

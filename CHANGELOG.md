<!-- file generated with AI assistance: Claude Code - 2026-10-28 07:10:00 UTC -->

# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html). While the major version is 0, a minor release may contain breaking changes; they are marked as BREAKING.

## [Unreleased]

### Added

- `LICENSE` file (MIT, as declared in `composer.json`).

### Changed

- README restructured into Introduction, Installation, Configuration, Usage and Features; the details moved to `docs/` (logging, resources, permissions, migrations, upgrading, development). The docs now also cover the actor provider and its option (`docs/configuration.md`), the default-connection limit and DBAL 3.
- The test fixture uses a neutral entity class.

### Fixed

- `symfony/security-bundle` and `symfony/expression-language` are runtime requirements: the resource is guarded by the expression `is_granted('audit:read')`, which API Platform evaluates only with SecurityBundle registered and only with ExpressionLanguage (without it every request answered 500). Both are now declared as requirements; expression-language was only a dev dependency. Composer cannot register SecurityBundle: an application without Flex must add it to `config/bundles.php`, otherwise the expression is still ignored and the log is readable by anyone.
- `doctrine/dbal ^3.7` is a runtime requirement: the `data` column uses the DBAL type `array`, which DBAL 4 removed, and `doctrine/orm ^3.0` allows DBAL 4. It was only a dev dependency.
- `doctrine/doctrine-migrations-bundle` is a runtime requirement: the bundle prepends its migrations path to `doctrine_migrations`, and without that bundle the container build failed.

## [0.4.2] - 2026-12-15

### Added

- Log entries name the logged-in user. The bundle gives the Gedmo Loggable listener an actor provider, `Dmstr\DoctrineAuditLog\Security\TokenStorageActorProvider`, which reads the security token on every flush and writes the identifier of its user (`getUserIdentifier()`) to `username`; until now no entry carried a username unless the application wired one itself. It works without configuration as soon as the application has `symfony/security-bundle` (service `security.token_storage`); without it the container still compiles and entries stay without a username. Entries written without a logged-in user (console command, Messenger worker, public route) stay without a username as well.
- Configuration option `dmstr_doctrine_audit_log.actor_provider` (boolean, default `true`). With `false` the listener gets no actor provider and the bundle behaves as in 0.4.1.
- `symfony/security-bundle` under `suggest`.
- Tests: the provider on its own, the wiring with and without the option, and log entries flushed through an in-memory SQLite EntityManager with the listener the container builds.

### Changed

- `gedmo/doctrine-extensions` >= 3.19 is required (was `^3.0`): the actor provider interface exists since 3.19.0.

### Upgrading

No migration. After the update every change of a loggable entity made by a logged-in user stores that user's identifier in `dmstr_log_entries.username`. The identifier is personal data and the table has no retention period; set `actor_provider: false` to keep entries without a username. An application that already calls `setActorProvider()` on `gedmo.listener.loggable` sets `actor_provider: false` too, so that only its own provider is set. The resource `/api/admin/log_entries` is unchanged.

## [0.4.1] - 2026-12-08

### Fixed

- PostgreSQL: the id sequence and the primary-key constraint of the log table kept their old names `ext_log_entries_id_seq` and `ext_log_entries_pkey` when `Version20260713120000` renamed the table, because PostgreSQL does not rename them with the table. Inserts kept working, but DBAL recognizes the sequence of an autoincrement column only by the name `<table>_<column>_seq`, so `doctrine:schema:validate` reported `DROP SEQUENCE ext_log_entries_id_seq CASCADE`, and `doctrine:schema:update --force` would have dropped the sequence together with the default of the id column, breaking every audit-log insert. The new migration `Version20261208130000` renames them to `dmstr_log_entries_id_seq` and `dmstr_log_entries_pkey`. It finds the sequence through the id column, so a sequence of another table with the old name is left alone; objects that already carry the new names are left unchanged, and if the new sequence name is taken by another relation the migration fails with an explicit error. On MySQL/MariaDB and SQLite it emits no SQL and is recorded as executed.

### Added

- Tests: a database-free schema comparison on the PostgreSQL platform (the old sequence name yields `DROP SEQUENCE`, the new one no diff) and the SQL of the new migration per platform.

### Migration

Run `doctrine:migrations:migrate`. Do not run `doctrine:schema:update --force` on PostgreSQL before this migration has run.

## [0.4.0] - 2026-10-28

### Changed (BREAKING)

- PHP >= 8.5 is required (was >= 8.4).
- The API Platform resource `LogEntry` (`/api/admin/log_entries`) now requires the permission `audit:read` (`security: "is_granted('audit:read')"`) instead of a fixed role check; previously only `ROLE_ADMIN` could read the audit log. The operations `Get` and `GetCollection` carry no security of their own. Without a voter that grants `audit:read`, every request gets 403, administrators included: no voter supports the attribute, and Symfony's default access decision strategy denies when all voters abstain. An application that sets `allow_if_all_abstain` changes that outcome; the denial follows from Symfony's default strategy and is not a guarantee of the bundle.

### Added

- `Dmstr\DoctrineAuditLog\Security\AuditPermissions` with the constant `READ = 'audit:read'`.
- Registration of the permission for the za7-core permission voter via the container tag `{ name: za7_core.permission, permission: 'audit:read' }` in `config/services.yaml`. The bundle does not depend on za7-core; without it the tag is inert. The bundle has no role map and no configuration node; the application maps the permission under `za7_core.permissions`.
- `symfony/yaml ^7.4` declared as runtime dependency; `symfony/security-core ^7.4` and `symfony/expression-language ^7.4` as dev dependencies.
- Tests: reflection test of the resource security expression, evaluation of the expression with a test voter fixture and an example permission map (allowed and denied), and a test that the bundle registers exactly one `za7_core.permission` tag with `audit:read`.

### Migration

1. Deploy the za7-core release that contains the permission voter.
2. Map `audit:read` in `za7_core.permissions` to the role or roles that may read the audit log.
3. Roll out this bundle only together with that za7-core release.

Applications without za7-core need their own voter that grants `audit:read`.

## [0.3.0] - 2026-07-13

### Changed (BREAKING)

- The table `ext_log_entries` is renamed to `dmstr_log_entries`; a portable rename migration is included. Consuming applications must run `doctrine:migrations:migrate`.

### Fixed

- The Gedmo Loggable listener was silently never registered: Symfony 7 dropped support for the `doctrine.event_subscriber` tag. The listener is now tagged per event via `doctrine.event_listener` (`onFlush`, `loadClassMetadata`, `postPersist`).
- Entities declaring `#[Gedmo\Loggable]` as a PHP attribute were not recognized; Gedmo's `AttributeReader` is now wired explicitly.
- Gedmo's default log entry class is not mapped in consuming applications; the bundle's listener now defaults it to the bundle's `LogEntry` entity.

## [0.2.1] - 2026-07-01

### Fixed

- The initial migration uses the portable DBAL Schema API and runs on PostgreSQL.

## [0.2.0] - 2026-06-14

### Added

- PHPUnit unit tests.
- CLI-only Docker Compose test runner (`docker compose run --rm php`).
- GitHub Action running the test suite.

### Changed

- OpenAPI tag of the `LogEntry` resource is "System" (replaces "ZA7 Core").
- PHP >= 8.4 is required.

## [0.1.1] - 2026-06-11

### Added

- OpenAPI tag "ZA7 Core" on the `LogEntry` resource.

## [0.1.0] - 2026-06-10

### Added

- Initial release: `LogEntry` entity, Gedmo Loggable listener wiring, read-only API Platform admin resource at `/api/admin/log_entries`.

[Unreleased]: https://github.com/dmstr/doctrine-audit-log-bundle/compare/0.4.2...HEAD
[0.4.2]: https://github.com/dmstr/doctrine-audit-log-bundle/compare/0.4.1...0.4.2
[0.4.1]: https://github.com/dmstr/doctrine-audit-log-bundle/compare/0.4.0...0.4.1
[0.4.0]: https://github.com/dmstr/doctrine-audit-log-bundle/compare/0.3.0...0.4.0
[0.3.0]: https://github.com/dmstr/doctrine-audit-log-bundle/compare/0.2.1...0.3.0
[0.2.1]: https://github.com/dmstr/doctrine-audit-log-bundle/compare/0.2.0...0.2.1
[0.2.0]: https://github.com/dmstr/doctrine-audit-log-bundle/compare/0.1.1...0.2.0
[0.1.1]: https://github.com/dmstr/doctrine-audit-log-bundle/compare/0.1.0...0.1.1
[0.1.0]: https://github.com/dmstr/doctrine-audit-log-bundle/releases/tag/0.1.0

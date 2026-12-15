<!-- file generated with AI assistance: Claude Code - 2026-06-09 19:27:00 UTC -->

# dmstr/doctrine-audit-log-bundle

[![Packagist](https://img.shields.io/packagist/v/dmstr/doctrine-audit-log-bundle)](https://packagist.org/packages/dmstr/doctrine-audit-log-bundle) [![Tests](https://github.com/dmstr/doctrine-audit-log-bundle/actions/workflows/tests.yml/badge.svg)](https://github.com/dmstr/doctrine-audit-log-bundle/actions/workflows/tests.yml) [![License](https://img.shields.io/packagist/l/dmstr/doctrine-audit-log-bundle)](LICENSE)

Change history for Doctrine entities, recorded by Gedmo Loggable and readable through a read-only API Platform admin resource. Entities opt in with `#[Gedmo\Loggable]`; every insert, update and remove then writes a versioned row to the table `dmstr_log_entries`. The bundle ships the entity, the wired listener and the migrations, and guards the API with a permission attribute instead of a role.

## Installation

Requirements: PHP >= 8.5, Symfony 7.4 with SecurityBundle and ExpressionLanguage, API Platform 4, Doctrine ORM 3 with DoctrineBundle and DoctrineMigrationsBundle, Doctrine DBAL 3, `gedmo/doctrine-extensions` >= 3.19, MySQL/MariaDB or PostgreSQL.

```bash
composer require dmstr/doctrine-audit-log-bundle
```

Symfony Flex registers the bundle. Without Flex, add it and the bundles it needs to `config/bundles.php`:

```php
Symfony\Bundle\FrameworkBundle\FrameworkBundle::class => ['all' => true],
Symfony\Bundle\SecurityBundle\SecurityBundle::class => ['all' => true],
Doctrine\Bundle\DoctrineBundle\DoctrineBundle::class => ['all' => true],
Doctrine\Bundle\MigrationsBundle\DoctrineMigrationsBundle::class => ['all' => true],
ApiPlatform\Symfony\Bundle\ApiPlatformBundle::class => ['all' => true],
Dmstr\DoctrineAuditLog\DoctrineAuditLogBundle::class => ['all' => true],
```

The bundle adds its migrations path to the `doctrine_migrations` configuration itself; create the table with:

```bash
bin/console doctrine:migrations:migrate
```

## Configuration

The bundle works without configuration. Its one option switches off naming the logged-in user in each log entry, see [docs/configuration.md](docs/configuration.md):

```yaml
# config/packages/dmstr_doctrine_audit_log.yaml
dmstr_doctrine_audit_log:
    actor_provider: true # default
```

What the application decides is who may read the log: the resource checks one permission attribute.

| Permission | Grants |
|---|---|
| `audit:read` | read the log entries |

The application needs a security voter that decides this attribute. Without one, every authenticated request gets 403, administrators included. [docs/permissions.md](docs/permissions.md) describes the voter contract and shows a minimal voter.

## Usage

Opt an entity in and mark the fields to track:

```php
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;

#[ORM\Entity]
#[Gedmo\Loggable]
class Article
{
    #[ORM\Column]
    #[Gedmo\Versioned]
    private string $title;
}
```

Read the history:

```bash
curl -H "Authorization: Bearer $TOKEN" https://example.com/api/admin/log_entries
```

| Entry point | Purpose |
|---|---|
| `GET /api/admin/log_entries` | all log entries, paginated |
| `GET /api/admin/log_entries/{id}` | one log entry |
| service `gedmo.listener.loggable` | the Loggable listener |
| service `dmstr_doctrine_audit_log.actor_provider` | names the logged-in user as `username` of each entry |

## Features

- Logs inserts, updates and removes of `#[Gedmo\Loggable]` entities, only the `#[Gedmo\Versioned]` fields ([docs/logging.md](docs/logging.md))
- Listener wired for PHP attributes on Symfony 7, logging into the bundle's own entity ([docs/logging.md](docs/logging.md))
- Names the logged-in user of the security token in each log entry, switchable off ([docs/logging.md](docs/logging.md#who-made-the-change))
- Read-only admin resource `LogEntry` under the OpenAPI tag `System` ([docs/resources.md](docs/resources.md))
- Portable migrations for MySQL/MariaDB and PostgreSQL, registered automatically ([docs/migrations.md](docs/migrations.md))
- Permission attribute instead of a role, declared at a container tag ([docs/permissions.md](docs/permissions.md))

## Documentation

Detailed documentation: [docs/README.md](docs/README.md). Changes per release: [CHANGELOG.md](CHANGELOG.md).

## License

MIT, see [LICENSE](LICENSE).

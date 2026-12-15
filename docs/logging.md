<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:32:11 UTC -->

# Logging

[Documentation index](README.md) · [Package README](../README.md)

The bundle uses the Loggable extension of `gedmo/doctrine-extensions` and wires it so that it works on Symfony 7 with PHP attributes and writes into the bundle's own entity.

## Opting entities in

Only entities with `#[Gedmo\Loggable]` are logged, and of those only the fields marked `#[Gedmo\Versioned]`:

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

    #[ORM\Column]
    private int $views = 0; // not versioned, never logged
}
```

Every insert, update and remove of such an entity writes one row to `dmstr_log_entries` with the action (`create`, `update`, `remove`), the entity class and id, a version number per object and the versioned field values. The fields of a row are listed in [resources.md](resources.md).

## Services

| Service id | Class | Role |
|---|---|---|
| `gedmo.listener.loggable` | `Dmstr\DoctrineAuditLog\EventListener\LoggableListener` | the Loggable listener |
| `dmstr_doctrine_audit_log.attribute_reader` | `Gedmo\Mapping\Driver\AttributeReader` | reads `#[Gedmo\...]` attributes |
| `dmstr_doctrine_audit_log.actor_provider` | `Dmstr\DoctrineAuditLog\Security\TokenStorageActorProvider` | names the logged-in user, see [Who made the change](#who-made-the-change); not registered with `actor_provider: false` |

The listener is tagged `doctrine.event_listener` once per event: `onFlush`, `loadClassMetadata` and `postPersist`. Symfony 7 no longer supports the former `doctrine.event_subscriber` tag; a listener registered with it is silently never called. The attribute reader is set explicitly because Gedmo otherwise falls back to the `doctrine/annotations` reader when that package is installed and then ignores attributes.

## Log entry class

`Dmstr\DoctrineAuditLog\EventListener\LoggableListener` extends Gedmo's listener and makes `Dmstr\DoctrineAuditLog\Entity\LogEntry` the default log entry class. Gedmo's own default, `Gedmo\Loggable\Entity\LogEntry`, is not mapped in a typical application. An entity that names its own class with `#[Gedmo\Loggable(logEntryClass: ...)]` keeps it.

The entity is mapped through DoctrineBundle's `auto_mapping`. With `auto_mapping: false`, add a mapping for the namespace `Dmstr\DoctrineAuditLog\Entity` (directory `src/Entity` of the bundle, type `attribute`).

## Who made the change

The bundle gives the Loggable listener an actor provider, `Dmstr\DoctrineAuditLog\Security\TokenStorageActorProvider` (service `dmstr_doctrine_audit_log.actor_provider`). On every flush the listener asks it for the actor; the provider reads the current security token from the service `security.token_storage` and answers with the identifier of its user (`UserInterface::getUserIdentifier()`), which the listener writes to `username` of the log entry. Because the token is read at flush time, a long-running process never carries the user of an earlier request. The application configures nothing.

An entry has no `username` when there is no logged-in user at flush time:

- a console command,
- a Messenger worker, also for a message a logged-in user dispatched: the token is not carried into the worker,
- a public route without a token,
- an application whose container has no `security.token_storage`, e.g. because SecurityBundle is not registered in `config/bundles.php`; the provider then gets no token storage and the container still compiles.

Under Symfony's `switch_user` the identifier of the impersonated user is written, because that is the user of the token.

The identifier is personal data. It is stored with every change of every loggable entity, the bundle's table has no retention period and the bundle ships no prune; whether that fits is for the application to decide. To keep entries without a `username`, switch the provider off:

```yaml
# config/packages/dmstr_doctrine_audit_log.yaml
dmstr_doctrine_audit_log:
    actor_provider: false
```

The listener then gets no actor provider at all. An application with its own provider sets `actor_provider: false` as well and calls `setActorProvider()` (or `setUsername()`) on the service `gedmo.listener.loggable` itself, so that only its provider is set.

## Limits

- Only the Doctrine connection `default` is listened to. Entities managed through another connection are not logged.
- The `data` column uses the DBAL type `array`, which Doctrine DBAL 4 removed; Gedmo's `AbstractLogEntry` maps it that way. The bundle therefore requires DBAL 3.
- Register no second Loggable listener, for example through StofDoctrineExtensionsBundle's `loggable` option: it would log the same changes again, into Gedmo's default log entry class. An application service with the id `gedmo.listener.loggable` replaces the bundle's listener and its wiring.

See also: [configuration.md](configuration.md), [resources.md](resources.md), [migrations.md](migrations.md)

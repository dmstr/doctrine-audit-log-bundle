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

The listener is tagged `doctrine.event_listener` once per event: `onFlush`, `loadClassMetadata` and `postPersist`. Symfony 7 no longer supports the former `doctrine.event_subscriber` tag; a listener registered with it is silently never called. The attribute reader is set explicitly because Gedmo otherwise falls back to the `doctrine/annotations` reader when that package is installed and then ignores attributes.

## Log entry class

`Dmstr\DoctrineAuditLog\EventListener\LoggableListener` extends Gedmo's listener and makes `Dmstr\DoctrineAuditLog\Entity\LogEntry` the default log entry class. Gedmo's own default, `Gedmo\Loggable\Entity\LogEntry`, is not mapped in a typical application. An entity that names its own class with `#[Gedmo\Loggable(logEntryClass: ...)]` keeps it.

The entity is mapped through DoctrineBundle's `auto_mapping`. With `auto_mapping: false`, add a mapping for the namespace `Dmstr\DoctrineAuditLog\Entity` (directory `src/Entity` of the bundle, type `attribute`).

## Recording the username

The `username` column stays `null` unless the application tells the listener who acts: the bundle does not read the security token. A Gedmo actor provider asks for the user each time an entry is written, so it also works in long-running processes:

```php
<?php

declare(strict_types=1);

namespace App\Security;

use Gedmo\Tool\ActorProviderInterface;
use Symfony\Bundle\SecurityBundle\Security;

final class AuditLogActorProvider implements ActorProviderInterface
{
    public function __construct(private readonly Security $security)
    {
    }

    public function getActor(): ?object
    {
        return $this->security->getUser();
    }
}
```

The listener stores the user's `getUserIdentifier()`. Hand the provider to the listener in the application kernel, which Symfony runs as a compiler pass:

```php
// src/Kernel.php
use App\Security\AuditLogActorProvider;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

class Kernel extends BaseKernel implements CompilerPassInterface
{
    use MicroKernelTrait;

    public function process(ContainerBuilder $container): void
    {
        $container->getDefinition('gedmo.listener.loggable')
            ->addMethodCall('setActorProvider', [new Reference(AuditLogActorProvider::class)]);
    }
}
```

Gedmo releases without `ActorProviderInterface` only offer `setUsername()`, which keeps the value until it is set again.

## Limits

- Only the Doctrine connection `default` is listened to. Entities managed through another connection are not logged.
- The `data` column uses the DBAL type `array`, which Doctrine DBAL 4 removed; Gedmo's `AbstractLogEntry` maps it that way. The bundle therefore requires DBAL 3.
- Register no second Loggable listener, for example through StofDoctrineExtensionsBundle's `loggable` option: it would log the same changes again, into Gedmo's default log entry class. An application service with the id `gedmo.listener.loggable` replaces the bundle's listener and its wiring.

See also: [resources.md](resources.md), [migrations.md](migrations.md)

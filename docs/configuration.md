<!-- file generated with AI assistance: Claude Code - 2026-12-15 00:57:30 UTC -->

# Configuration

[Documentation index](README.md) · [Package README](../README.md)

The bundle works without configuration. Its tree has one option:

```yaml
# config/packages/dmstr_doctrine_audit_log.yaml
dmstr_doctrine_audit_log:
    actor_provider: true
```

| Key | Type | Default | Effect |
|---|---|---|---|
| `actor_provider` | boolean | `true` | Registers `dmstr_doctrine_audit_log.actor_provider` and hands it to the Loggable listener, which then writes the user identifier of the security token to `username` of each log entry. With `false` the listener gets no actor provider and entries stay without a username, unless the application sets one itself. See [logging.md](logging.md#who-made-the-change). |

The bundle reads no environment variables.

## Prepended configuration

The bundle prepends its migrations path to `doctrine_migrations` (namespace `Dmstr\DoctrineAuditLog\Migrations`, directory `migrations/` of the bundle), see [migrations.md](migrations.md).

See also: [logging.md](logging.md), [permissions.md](permissions.md)

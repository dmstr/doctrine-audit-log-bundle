<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:32:11 UTC -->

# Resources

[Documentation index](README.md) · [Package README](../README.md)

The resource lives under the route prefix `/admin` and appears under the OpenAPI tag `System`. With API Platform's usual `/api` prefix the routes are `/api/admin/...`. It is read-only: log entries are written only by the [Loggable listener](logging.md), never through the API.

## LogEntry

| | |
|---|---|
| Class | `Dmstr\DoctrineAuditLog\Entity\LogEntry`, extends Gedmo's `AbstractLogEntry` |
| Routes | `GET /admin/log_entries`, `GET /admin/log_entries/{id}` |
| Table | `dmstr_log_entries` |
| Permission | `audit:read`, on the resource; the operations have no security of their own |
| Pagination | API Platform default |
| Filters | none |

| Field | Column | Type |
|---|---|---|
| `id` | `id` | integer |
| `action` | `action` | string: `create`, `update` or `remove` |
| `loggedAt` | `logged_at` | datetime of the change |
| `objectId` | `object_id` | string or `null`, the id of the changed entity |
| `objectClass` | `object_class` | string, the class of the changed entity |
| `version` | `version` | integer, counts per object from 1 |
| `data` | `data` | the versioned fields and their values, DBAL type `array` |
| `username` | `username` | string or `null`, see [Recording the username](logging.md#recording-the-username) |

Indexes: `object_class`, `logged_at`, `username`, and `object_id, object_class, version`.

Example, `GET /api/admin/log_entries/42` in the default JSON-LD format:

```json
{
    "@context": "/api/contexts/LogEntry",
    "@id": "/api/admin/log_entries/42",
    "@type": "LogEntry",
    "id": 42,
    "action": "update",
    "loggedAt": "2026-12-14T10:15:00+00:00",
    "objectId": "7",
    "objectClass": "App\\Entity\\Article",
    "version": 3,
    "data": {"title": "New title"},
    "username": "alice"
}
```

The collection has no filters and no default order, so the history of one object cannot be selected through the API yet.

See also: [logging.md](logging.md), [permissions.md](permissions.md)

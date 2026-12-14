<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:32:11 UTC -->

# Permissions

[Documentation index](README.md) · [Package README](../README.md)

The resource checks a permission attribute with `is_granted()`, not a role. Which roles hold the permission is decided by the application, so the bundle ships no default.

| Permission | Constant on `Dmstr\DoctrineAuditLog\Security\AuditPermissions` | Operations |
|---|---|---|
| `audit:read` | `READ` | `GET /admin/log_entries`, `GET /admin/log_entries/{id}` |

The expression `is_granted('audit:read')` sits on the resource; both operations inherit it. The bundle requires Symfony SecurityBundle, and the application must also register it in `config/bundles.php` (Flex does that): API Platform evaluates `security` expressions only when `SecurityBundle` is in `kernel.bundles`. With the package installed but the bundle not registered, the expression is ignored and the log is open to anyone; the bundle does not check this.

## The voter contract

The bundle declares its permission string via the container tag `za7_core.permission` (attribute `permission`) on the carrier service `AuditPermissions`. A platform bundle can collect this tag and map the permission to roles in its configuration. The tag is a plain string, so the bundle depends on no such package: without a collector the tag has no effect. For example, a voter configured under `za7_core.permissions` takes:

```yaml
za7_core:
    permissions:
        audit:read: [ROLE_ADMIN]
```

Without any voter that supports the attribute, all access is denied: 403 for authenticated requests, administrators included, and 401 or a login redirect for anonymous ones. This is deliberate: a missing voter fails closed. It follows from Symfony's default access decision strategy; an application that sets `allow_if_all_abstain: true` changes the outcome.

## A minimal voter

Without such a platform bundle, the smallest voter grants the permission to one role:

```php
<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/** @extends Voter<string, mixed> */
final class AuditLogVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return str_starts_with($attribute, 'audit:');
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return \in_array('ROLE_ADMIN', $token->getRoleNames(), true);
    }
}
```

With autoconfiguration the voter is registered automatically. `getRoleNames()` does not resolve the role hierarchy; inject `RoleHierarchyInterface` if a parent role should grant the permission too.

See also: [resources.md](resources.md), [upgrading.md](upgrading.md)

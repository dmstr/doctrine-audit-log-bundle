<?php
// file generated with AI assistance: Claude Code - 2026-12-14 23:30:00 UTC

declare(strict_types=1);

namespace Dmstr\DoctrineAuditLog\Security;

use Gedmo\Tool\ActorProviderInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * Names the logged-in user as the actor of a log entry.
 *
 * Gedmo's Loggable listener asks its actor provider on every flush and writes
 * the answer to `LogEntry::$username`. This provider answers with the user
 * identifier of the current security token, read at flush time, so a
 * long-running process never carries the user of an earlier request.
 *
 * It answers `null` when there is no token storage (the application has no
 * security), no token (console, Messenger worker, a public route) or a token
 * without a user; the entry is then written without a username, as before.
 */
final class TokenStorageActorProvider implements ActorProviderInterface
{
    public function __construct(
        private readonly ?TokenStorageInterface $tokenStorage = null,
    ) {
    }

    public function getActor(): ?string
    {
        return $this->tokenStorage?->getToken()?->getUser()?->getUserIdentifier();
    }
}

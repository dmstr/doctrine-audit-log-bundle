<?php
// file generated with AI assistance: Claude Code - 2026-12-14 23:35:00 UTC

declare(strict_types=1);

namespace Dmstr\DoctrineAuditLog\Tests\Security;

use Dmstr\DoctrineAuditLog\Security\TokenStorageActorProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\NullToken;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class TokenStorageActorProviderTest extends TestCase
{
    public function testNamesNobodyWithoutATokenStorage(): void
    {
        self::assertNull((new TokenStorageActorProvider())->getActor());
    }

    public function testNamesNobodyWithoutAToken(): void
    {
        self::assertNull((new TokenStorageActorProvider(new TokenStorage()))->getActor());
    }

    public function testNamesNobodyForATokenWithoutAUser(): void
    {
        $storage = new TokenStorage();
        $storage->setToken(new NullToken());

        self::assertNull((new TokenStorageActorProvider($storage))->getActor());
    }

    public function testNamesTheUserIdentifierOfTheToken(): void
    {
        $storage = new TokenStorage();
        $storage->setToken(new UsernamePasswordToken(new InMemoryUser('alice', null), 'main'));

        self::assertSame('alice', (new TokenStorageActorProvider($storage))->getActor());
    }

    public function testReadsTheTokenOnEveryCall(): void
    {
        $storage = new TokenStorage();
        $provider = new TokenStorageActorProvider($storage);

        $storage->setToken(new UsernamePasswordToken(new InMemoryUser('alice', null), 'main'));
        self::assertSame('alice', $provider->getActor());

        $storage->setToken(new UsernamePasswordToken(new InMemoryUser('bob', null), 'main'));
        self::assertSame('bob', $provider->getActor());

        $storage->setToken(null);
        self::assertNull($provider->getActor());
    }
}

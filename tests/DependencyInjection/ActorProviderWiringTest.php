<?php
// file generated with AI assistance: Claude Code - 2026-12-14 23:35:00 UTC

declare(strict_types=1);

namespace Dmstr\DoctrineAuditLog\Tests\DependencyInjection;

use Dmstr\DoctrineAuditLog\DoctrineAuditLogBundle;
use Dmstr\DoctrineAuditLog\Entity\LogEntry;
use Dmstr\DoctrineAuditLog\EventListener\LoggableListener;
use Dmstr\DoctrineAuditLog\Security\TokenStorageActorProvider;
use Dmstr\DoctrineAuditLog\Tests\Fixtures\Note;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;

/**
 * The bundle hands the Loggable listener an actor provider that names the
 * logged-in user, without any configuration of the application, and leaves
 * the listener alone when `actor_provider` is switched off.
 *
 * The tests load the bundle extension into a bare container (no kernel) and
 * flush a loggable fixture entity through an in-memory SQLite EntityManager
 * with the listener the container built.
 */
final class ActorProviderWiringTest extends TestCase
{
    public function testTheListenerGetsTheActorProviderByDefault(): void
    {
        $builder = self::load([]);

        self::assertTrue($builder->hasDefinition(DoctrineAuditLogBundle::ACTOR_PROVIDER));
        self::assertSame(
            TokenStorageActorProvider::class,
            $builder->getDefinition(DoctrineAuditLogBundle::ACTOR_PROVIDER)->getClass(),
        );
        self::assertContains('setActorProvider', self::listenerCalls($builder));
    }

    public function testSwitchedOffTheListenerGetsNoActorProvider(): void
    {
        $builder = self::load([['actor_provider' => false]]);

        self::assertFalse($builder->hasDefinition(DoctrineAuditLogBundle::ACTOR_PROVIDER));
        self::assertNotContains('setActorProvider', self::listenerCalls($builder));
    }

    public function testALogEntryNamesTheLoggedInUser(): void
    {
        $storage = new TokenStorage();
        $em = self::entityManager(self::listener([], $storage));

        $storage->setToken(new UsernamePasswordToken(new InMemoryUser('alice', null), 'main'));
        $note = new Note();
        $note->title = 'first';
        $em->persist($note);
        $em->flush();

        $storage->setToken(new UsernamePasswordToken(new InMemoryUser('bob', null), 'main'));
        $note->title = 'second';
        $em->flush();

        self::assertSame(
            [['create', 'alice'], ['update', 'bob']],
            self::entries($em),
        );
    }

    public function testALogEntryWithoutATokenHasNoUsername(): void
    {
        $storage = new TokenStorage();
        $em = self::entityManager(self::listener([], $storage));

        $note = new Note();
        $note->title = 'console';
        $em->persist($note);
        $em->flush();

        self::assertSame([['create', null]], self::entries($em));
    }

    public function testWithoutATokenStorageTheContainerCompilesAndNamesNobody(): void
    {
        $em = self::entityManager(self::listener([], null));

        $note = new Note();
        $note->title = 'no security';
        $em->persist($note);
        $em->flush();

        self::assertSame([['create', null]], self::entries($em));
    }

    public function testSwitchedOffALoggedInUserIsNotNamed(): void
    {
        $storage = new TokenStorage();
        $storage->setToken(new UsernamePasswordToken(new InMemoryUser('alice', null), 'main'));
        $em = self::entityManager(self::listener([['actor_provider' => false]], $storage));

        $note = new Note();
        $note->title = 'switched off';
        $em->persist($note);
        $em->flush();

        self::assertSame([['create', null]], self::entries($em));
    }

    /**
     * @param list<array<string, mixed>> $configs
     */
    private static function load(array $configs): ContainerBuilder
    {
        $builder = new ContainerBuilder();
        $builder->setParameter('kernel.environment', 'test');
        $builder->setParameter('kernel.build_dir', sys_get_temp_dir());

        $extension = (new DoctrineAuditLogBundle())->getContainerExtension();
        self::assertNotNull($extension);
        $extension->load($configs, $builder);

        return $builder;
    }

    /**
     * @return list<string>
     */
    private static function listenerCalls(ContainerBuilder $builder): array
    {
        return array_column(
            $builder->getDefinition(DoctrineAuditLogBundle::LISTENER)->getMethodCalls(),
            0,
        );
    }

    /**
     * The listener as the compiled container builds it, with the given token
     * storage as `security.token_storage` (none when null).
     *
     * @param list<array<string, mixed>> $configs
     */
    private static function listener(array $configs, ?TokenStorage $storage): LoggableListener
    {
        $builder = self::load($configs);
        $builder->getDefinition(DoctrineAuditLogBundle::LISTENER)->setPublic(true);
        if (null !== $storage) {
            $builder->register('security.token_storage', TokenStorage::class)->setSynthetic(true);
        }
        $builder->compile();
        if (null !== $storage) {
            $builder->set('security.token_storage', $storage);
        }

        $listener = $builder->get(DoctrineAuditLogBundle::LISTENER);
        self::assertInstanceOf(LoggableListener::class, $listener);

        return $listener;
    }

    private static function entityManager(LoggableListener $listener): EntityManager
    {
        $config = ORMSetup::createAttributeMetadataConfig(
            [__DIR__ . '/../Fixtures', __DIR__ . '/../../src/Entity'],
            true,
        );
        $config->enableNativeLazyObjects(true);

        $em = new EntityManager(
            DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config),
            $config,
        );
        $em->getEventManager()->addEventListener(
            ['onFlush', 'loadClassMetadata', 'postPersist'],
            $listener,
        );
        (new SchemaTool($em))->createSchema([
            $em->getClassMetadata(Note::class),
            $em->getClassMetadata(LogEntry::class),
        ]);

        return $em;
    }

    /**
     * @return list<array{string, ?string}> action and username per entry, oldest first
     */
    private static function entries(EntityManager $em): array
    {
        return array_map(
            static fn (LogEntry $entry): array => [$entry->getAction(), $entry->getUsername()],
            $em->getRepository(LogEntry::class)->findBy([], ['id' => 'ASC']),
        );
    }
}

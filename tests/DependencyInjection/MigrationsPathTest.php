<?php
// file generated with AI assistance: Claude Code - 2026-12-14 22:31:25 UTC

declare(strict_types=1);

namespace Dmstr\DoctrineAuditLog\Tests\DependencyInjection;

use Dmstr\DoctrineAuditLog\DoctrineAuditLogBundle;
use Doctrine\Bundle\MigrationsBundle\DependencyInjection\DoctrineMigrationsExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * The bundle prepends its migrations path to the `doctrine_migrations`
 * configuration, so DoctrineMigrationsBundle is a runtime requirement:
 * without its extension the container build fails.
 */
final class MigrationsPathTest extends TestCase
{
    public function testMigrationsPathIsPrepended(): void
    {
        $builder = self::builder();
        $builder->registerExtension(new DoctrineMigrationsExtension());

        self::prepend($builder);

        $paths = array_merge(...array_map(
            static fn (array $config): array => $config['migrations_paths'] ?? [],
            $builder->getExtensionConfig('doctrine_migrations'),
        ));
        self::assertArrayHasKey('Dmstr\\DoctrineAuditLog\\Migrations', $paths);
        self::assertSame(
            realpath(__DIR__ . '/../../migrations'),
            realpath($paths['Dmstr\\DoctrineAuditLog\\Migrations']),
        );
    }

    public function testContainerBuildFailsWithoutDoctrineMigrationsBundle(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        self::prepend(self::builder());
    }

    private static function builder(): ContainerBuilder
    {
        $builder = new ContainerBuilder();
        $builder->setParameter('kernel.environment', 'test');
        $builder->setParameter('kernel.build_dir', sys_get_temp_dir());

        return $builder;
    }

    private static function prepend(ContainerBuilder $builder): void
    {
        $extension = (new DoctrineAuditLogBundle())->getContainerExtension();
        self::assertNotNull($extension);
        $builder->registerExtension($extension);
        $extension->prepend($builder);
    }
}

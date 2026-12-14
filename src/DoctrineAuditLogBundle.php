<?php
// file generated with AI assistance: Claude Code - 2026-06-10 11:00:00 UTC

declare(strict_types=1);

namespace Dmstr\DoctrineAuditLog;

use Dmstr\DoctrineAuditLog\Security\TokenStorageActorProvider;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class DoctrineAuditLogBundle extends AbstractBundle
{
    public const string LISTENER = 'gedmo.listener.loggable';
    public const string ACTOR_PROVIDER = 'dmstr_doctrine_audit_log.actor_provider';

    protected string $extensionAlias = 'dmstr_doctrine_audit_log';

    public function loadExtension(
        array $config,
        ContainerConfigurator $container,
        ContainerBuilder $builder,
    ): void {
        $container->import(__DIR__ . '/../config/services.yaml');

        if (!$config['actor_provider']) {
            return;
        }

        // The token storage is optional: without symfony/security-bundle the
        // provider gets null and names nobody.
        $builder->register(self::ACTOR_PROVIDER, TokenStorageActorProvider::class)
            ->addArgument(new Reference(
                'security.token_storage',
                ContainerInterface::NULL_ON_INVALID_REFERENCE,
            ));
        $builder->getDefinition(self::LISTENER)
            ->addMethodCall('setActorProvider', [new Reference(self::ACTOR_PROVIDER)]);
    }

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->booleanNode('actor_provider')
                    ->info('Write the user identifier of the security token to the username of each log entry.')
                    ->defaultTrue()
                ->end()
            ->end();
    }

    public function prependExtension(
        ContainerConfigurator $container,
        ContainerBuilder $builder,
    ): void {
        $container->extension('doctrine_migrations', [
            'migrations_paths' => [
                'Dmstr\\DoctrineAuditLog\\Migrations' => __DIR__ . '/../migrations',
            ],
        ]);
    }
}

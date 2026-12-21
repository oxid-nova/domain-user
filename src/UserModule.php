<?php

declare(strict_types=1);

namespace OxidNova\Domain\User;

use Doctrine\DBAL\Connection;
use OxidNova\Domain\User\Api\V1\GetCustomer;
use OxidNova\Domain\User\Storage\DbalAccessRightGroups;
use OxidNova\Domain\User\Storage\DbalGroups;
use OxidNova\Domain\User\Storage\UserIds;
use OxidNova\Domain\User\Storage\UserStorage;
use OxidNova\KernelContracts\Module;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * The domain module "user" (tier 2): users, addresses, groups and access right groups. The kernel creates
 * the object; the "composer.json" of this package names the class in "extra.oxid-nova.module".
 */
final class UserModule implements Module
{
    public function registerServices(ContainerBuilder $container): void
    {
        UserStorage::register($container);
        $this->registerGroups($container, new Reference(Connection::class));
        $container->register(GetCustomer::class, GetCustomer::class)->setArguments([new Reference(Users::class)]);
    }

    public function apiOperations(): array
    {
        return ['getCustomer' => GetCustomer::class];
    }

    public function migrationPaths(): array
    {
        return [__NAMESPACE__ . '\\Schema' => __DIR__ . '/Schema'];
    }

    private function registerGroups(ContainerBuilder $container, Reference $connection): void
    {
        $arguments = [$connection, new Reference(UserIds::class)];
        $container->register(DbalGroups::class, DbalGroups::class)->setArguments($arguments);
        $container->setAlias(Groups::class, DbalGroups::class);
        $container->register(DbalAccessRightGroups::class, DbalAccessRightGroups::class)->setArguments($arguments);
        $container->setAlias(AccessRightGroups::class, DbalAccessRightGroups::class);
    }
}

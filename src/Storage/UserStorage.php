<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Storage;

use Doctrine\DBAL\Connection;
use OxidNova\Domain\User\Users;
use OxidNova\KernelContracts\EventRecorder;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * The services that keep users and addresses in the runtime database. The runtime gives the connection and
 * the event recorder.
 */
final readonly class UserStorage
{
    public static function register(ContainerBuilder $container): void
    {
        $connection = new Reference(Connection::class);
        foreach ([UserIds::class, UserParts::class, AddressTable::class] as $service) {
            $container->register($service, $service)->setArguments([$connection]);
        }
        $container->register(NewUser::class, NewUser::class)
            ->setArguments([$connection, new Reference(EventRecorder::class)]);
        $container->register(DbalUsers::class, DbalUsers::class)->setArguments([
            $connection,
            new Reference(NewUser::class),
            new Reference(UserParts::class),
            new Reference(AddressTable::class),
            new Reference(UserIds::class),
        ]);
        $container->setAlias(Users::class, DbalUsers::class);
    }
}

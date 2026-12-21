<?php

// Writes the services of the module as XML to the file of the first argument. The dead-code gate reads it
// ("extra.oxid-nova.container-dump" in composer.json), so that it knows the constructors that only the
// service container of the runtime calls.

declare(strict_types=1);

use Doctrine\DBAL\Connection;
use OxidNova\Domain\User\UserModule;
use OxidNova\KernelContracts\EventRecorder;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Dumper\XmlDumper;

require dirname(__DIR__) . '/vendor/autoload.php';

$container = new ContainerBuilder();
// The runtime gives the database connection and the event recorder to the module.
$container->register(Connection::class, Connection::class)->setSynthetic(true);
$container->register(EventRecorder::class, EventRecorder::class)->setSynthetic(true);
(new UserModule())->registerServices($container);

$arguments = $_SERVER['argv'] ?? null;
$target = is_array($arguments) ? ($arguments[1] ?? null) : null;

exit(is_string($target) && file_put_contents($target, (new XmlDumper($container))->dump()) !== false ? 0 : 1);

<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Tests\Support;

use Doctrine\DBAL\Connection;
use OxidNova\Domain\User\AccessRightGroups;
use OxidNova\Domain\User\Address;
use OxidNova\Domain\User\Groups;
use OxidNova\Domain\User\Recipient;
use OxidNova\Domain\User\Registration;
use OxidNova\Domain\User\User;
use OxidNova\Domain\User\UserModule;
use OxidNova\Domain\User\Users;
use OxidNova\KernelContracts\Api\ApiOperation;
use OxidNova\KernelContracts\Api\ApiRequest;
use OxidNova\KernelContracts\Api\ApiResult;
use OxidNova\KernelContracts\EventRecorder;
use RuntimeException;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * The module, used as the kernel uses it: its services come from the container that the module filled; the
 * connection and the event recorder are the services that the runtime gives.
 */
final readonly class UserApi
{
    /** A password that the password rule accepts. The tests do not use it for a real account. */
    public const string PASSWORD = 'long enough for the rule';

    private function __construct(
        private ContainerBuilder $container,
        private UserModule $module,
        public RecordedEvents $events,
    ) {
    }

    public static function on(Connection $connection): self
    {
        $module = new UserModule();
        $container = new ContainerBuilder();
        $container->register(Connection::class, Connection::class)->setSynthetic(true);
        $container->register(EventRecorder::class, EventRecorder::class)->setSynthetic(true);
        $module->registerServices($container);
        foreach ([Users::class, Groups::class, AccessRightGroups::class] as $interface) {
            $container->getAlias($interface)->setPublic(true);
        }
        foreach ($module->apiOperations() as $service) {
            $container->getDefinition($service)->setPublic(true);
        }
        $container->compile();
        $events = new RecordedEvents();
        $container->set(Connection::class, $connection);
        $container->set(EventRecorder::class, $events);

        return new self($container, $module, $events);
    }

    public static function migrated(): self
    {
        return self::on(UserDatabase::migrated());
    }

    public function users(): Users
    {
        $users = $this->container->get(Users::class);

        return $users instanceof Users ? $users : throw new RuntimeException('The module has no service Users.');
    }

    public function groups(): Groups
    {
        $groups = $this->container->get(Groups::class);

        return $groups instanceof Groups ? $groups : throw new RuntimeException('The module has no service Groups.');
    }

    public function accessRightGroups(): AccessRightGroups
    {
        $groups = $this->container->get(AccessRightGroups::class);
        if (!$groups instanceof AccessRightGroups) {
            throw new RuntimeException('The module has no service AccessRightGroups.');
        }

        return $groups;
    }

    public function register(string $email, string $lastName = 'Miller'): User
    {
        return $this->users()->register(new Registration($email, self::PASSWORD, 'Ada', $lastName));
    }

    public static function address(string $street = 'Main Street 1', string $country = 'DE'): Address
    {
        $recipient = new Recipient('Ada', 'Miller', 'Acme GmbH', '+49 761 1234', 'DE123456789');

        return new Address($recipient, $street, 'Floor 2', '79098', 'Freiburg', 'BW', $country);
    }

    /**
     * @param array<string, string> $path
     */
    public function call(string $operation, array $path = []): ApiResult
    {
        $adapter = $this->container->get($this->module->apiOperations()[$operation]);
        if (!$adapter instanceof ApiOperation) {
            throw new RuntimeException('The module has no adapter for ' . $operation);
        }

        return $adapter->handle(new ApiRequest($path, []));
    }
}

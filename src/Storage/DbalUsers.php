<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Storage;

use Doctrine\DBAL\Connection;
use OxidNova\Domain\User\Address;
use OxidNova\Domain\User\AddressUse;
use OxidNova\Domain\User\Recipient;
use OxidNova\Domain\User\Registration;
use OxidNova\Domain\User\User;
use OxidNova\Domain\User\Users;

/**
 * The users in the tables "user_*" of the runtime database. The SQL is valid on MySQL and on PostgreSQL.
 * A user is read with three statements (user, addresses, groups).
 */
final readonly class DbalUsers implements Users
{
    public function __construct(
        private Connection $connection,
        private NewUser $newUser,
        private UserParts $parts,
        private AddressTable $addresses,
        private UserIds $ids,
    ) {
    }

    public function register(Registration $registration): User
    {
        $registration->check();

        return $this->newUser->write($registration);
    }

    public function find(string $id): ?User
    {
        return UserIds::isId($id) ? $this->oneWith('public_id', $id) : null;
    }

    public function findByEmail(string $email): ?User
    {
        return $this->oneWith('email', mb_strtolower(trim($email)));
    }

    public function changeName(string $id, ?string $firstName, string $lastName): void
    {
        Recipient::checkName($firstName, $lastName);
        $values = ['first_name' => $firstName, 'last_name' => trim($lastName), 'updated_at' => gmdate('Y-m-d H:i:s')];
        $this->connection->update('user_users', $values, ['id' => $this->ids->number($id)]);
    }

    public function saveAddress(string $id, string $key, Address $address): void
    {
        $this->addresses->save($this->ids->number($id), $key, $address);
    }

    public function removeAddress(string $id, string $key): void
    {
        $this->addresses->remove($this->ids->number($id), $key);
    }

    public function setDefaultAddress(string $id, AddressUse $use, string $key): void
    {
        $this->addresses->setDefault($this->ids->number($id), $use, $key);
    }

    private function oneWith(string $column, string $value): ?User
    {
        $rows = $this->connection->createQueryBuilder()
            ->select('u.*')
            ->from('user_users', 'u')
            ->where('u.' . $column . ' = :value')
            ->setParameter('value', $value)
            ->fetchAllAssociative();

        $rows = array_map(static fn (array $values): Row => new Row($values), $rows);
        $users = $this->parts->users(array_values($rows));

        return $users[0] ?? null;
    }
}

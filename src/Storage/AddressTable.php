<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Storage;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use OxidNova\Domain\User\Address;
use OxidNova\Domain\User\AddressUse;
use OxidNova\Domain\User\InvalidValue;
use OxidNova\Domain\User\UnknownAddress;

/**
 * The table "user_addresses": the writes. An address has a key that is unique for its user.
 */
final readonly class AddressTable
{
    private const int KEY_LENGTH = 64;

    public function __construct(private Connection $connection)
    {
    }

    /**
     * @throws InvalidValue
     */
    public function save(int $user, string $key, Address $address): void
    {
        InvalidValue::unlessFilled('address_key', $key, self::KEY_LENGTH);
        $address->check();
        $values = [
            'first_name' => $address->recipient->firstName,
            'last_name' => $address->recipient->lastName,
            'company' => $address->recipient->company,
            'street' => $address->street,
            'street_2' => $address->street2,
            'postal_code' => $address->postalCode,
            'city' => $address->city,
            'region' => $address->region,
            'country' => $address->country,
            'phone' => $address->recipient->phone,
            'vat_id' => $address->recipient->vatId,
        ];
        $place = ['user_id' => $user, 'address_key' => $key];
        if ($this->has($user, $key)) {
            $this->connection->update('user_addresses', $values, $place);

            return;
        }
        $defaults = ['default_billing' => false, 'default_shipping' => false];
        $types = ['default_billing' => ParameterType::BOOLEAN, 'default_shipping' => ParameterType::BOOLEAN];
        $this->connection->insert('user_addresses', $place + $values + $defaults, $types);
    }

    public function remove(int $user, string $key): void
    {
        $this->connection->delete('user_addresses', ['user_id' => $user, 'address_key' => $key]);
    }

    /**
     * @throws UnknownAddress
     */
    public function setDefault(int $user, AddressUse $use, string $key): void
    {
        if (!$this->has($user, $key)) {
            throw new UnknownAddress();
        }
        $column = $use->value;
        $type = [$column => ParameterType::BOOLEAN];
        $this->connection->transactional(function () use ($user, $key, $column, $type): void {
            $this->connection->update('user_addresses', [$column => false], ['user_id' => $user], $type);
            $place = ['user_id' => $user, 'address_key' => $key];
            $this->connection->update('user_addresses', [$column => true], $place, $type);
        });
    }

    private function has(int $user, string $key): bool
    {
        $statement = 'SELECT 1 FROM user_addresses WHERE user_id = ? AND address_key = ?';

        return $this->connection->fetchOne($statement, [$user, $key]) !== false;
    }
}

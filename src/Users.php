<?php

declare(strict_types=1);

namespace OxidNova\Domain\User;

/**
 * The module interface for users and their addresses. The ID of a user is the ID of the public contract
 * ("customer ID"): 32 hexadecimal characters.
 *
 * @api The callers are the API adapters of this module and, later, other domain modules.
 */
interface Users
{
    /**
     * Creates the user and records the event "customer.created@1" in the same database transaction.
     *
     * @throws InvalidValue when a value of the registration breaks a rule
     * @throws EmailTaken when a user has the e-mail address (without regard to case)
     */
    public function register(Registration $registration): User;

    /**
     * @return User|null the user with its addresses and groups; null when the platform does not have it
     */
    public function find(string $id): ?User;

    public function findByEmail(string $email): ?User;

    /**
     * @throws InvalidValue
     * @throws UnknownUser
     */
    public function changeName(string $id, ?string $firstName, string $lastName): void;

    /**
     * Adds the address, or changes the address that the user has with the key.
     *
     * @throws InvalidValue
     * @throws UnknownUser
     */
    public function saveAddress(string $id, string $key, Address $address): void;

    /**
     * @throws UnknownUser
     */
    public function removeAddress(string $id, string $key): void;

    /**
     * One address of a user is the default for a use. The address that was the default before is not any more.
     *
     * @throws UnknownUser
     * @throws UnknownAddress
     */
    public function setDefaultAddress(string $id, AddressUse $use, string $key): void;
}

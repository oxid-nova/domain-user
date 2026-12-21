<?php

declare(strict_types=1);

namespace OxidNova\Domain\User;

/**
 * The groups of users (customer groups). A user has several groups; one of them is the main group, which
 * the public contract shows as "customer_group".
 *
 * @api The callers are other domain modules and, later, the import of customers.
 */
interface Groups
{
    /**
     * @param string $key the key of the public contract: small letters, digits, ".", "_" and "-", 64 at most
     *
     * @throws InvalidValue
     * @throws GroupExists
     */
    public function create(string $key, string $name): void;

    /**
     * Puts the user into the group. A user that is in the group stays as it is.
     *
     * @throws UnknownUser
     * @throws UnknownGroup
     */
    public function assign(string $userId, string $key): void;

    /**
     * Puts the user into the group and makes it the main group of the user.
     *
     * @throws UnknownUser
     * @throws UnknownGroup
     */
    public function assignMain(string $userId, string $key): void;
}

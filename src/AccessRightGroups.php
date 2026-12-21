<?php

declare(strict_types=1);

namespace OxidNova\Domain\User;

/**
 * The access right groups. A group holds names of access rights; a user has the rights of each of its
 * groups. A right is a name of the form "<area>.<action>". No operation checks a right yet: the list of the
 * rights comes with the first operation that needs one.
 *
 * @api The callers are other domain modules and, later, the session of a user.
 */
interface AccessRightGroups
{
    /**
     * @param list<string> $rights
     *
     * @throws InvalidValue
     * @throws GroupExists
     */
    public function create(string $key, string $name, array $rights): void;

    /**
     * Puts the user into the group. A user that is in the group stays as it is.
     *
     * @throws UnknownUser
     * @throws UnknownGroup
     */
    public function assign(string $userId, string $key): void;

    /**
     * @return list<string> the rights of the user, each one time, in the order of their names; one statement
     */
    public function rightsOf(string $userId): array;
}

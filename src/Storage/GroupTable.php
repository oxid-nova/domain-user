<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Storage;

use Closure;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use OxidNova\Domain\User\GroupExists;
use OxidNova\Domain\User\InvalidValue;
use OxidNova\Domain\User\UnknownGroup;

/**
 * A table of groups with a key and a name, and the table of its members. The groups of users and the
 * access right groups have the same form.
 */
final readonly class GroupTable
{
    /** The pattern of a group key in the public contract (schema "common/customer-ref.json"). */
    private const string KEY = '/^[a-z0-9][a-z0-9_.-]{0,63}$/';

    /**
     * @param string $groups the table of the groups
     * @param string $members the table of the members
     * @param string $reference the column of the member table that names the group
     */
    public function __construct(
        private Connection $connection,
        private string $groups,
        private string $members,
        private string $reference,
    ) {
    }

    /**
     * @param Closure(int): void $content writes what belongs to the new group, in the same transaction
     *
     * @throws InvalidValue
     * @throws GroupExists
     */
    public function create(string $key, string $name, Closure $content): void
    {
        $rule = 'Use small letters, digits, ".", "_" and "-", 64 characters at most.';
        InvalidValue::unlessForm('group_key', $key, self::KEY, $rule);
        InvalidValue::unlessFilled('name', $name, 200);
        try {
            $this->connection->transactional(function () use ($key, $name, $content): void {
                $this->connection->insert($this->groups, ['group_key' => $key, 'name' => $name]);
                $content($this->number($key));
            });
        } catch (UniqueConstraintViolationException) {
            throw new GroupExists();
        }
    }

    /**
     * @throws UnknownGroup
     */
    public function number(string $key): int
    {
        $statement = 'SELECT id FROM ' . $this->groups . ' WHERE group_key = ?';
        $number = $this->connection->fetchOne($statement, [$key]);

        return is_numeric($number) ? (int) $number : throw new UnknownGroup();
    }

    /**
     * Makes the user a member of the group. A member stays as it is.
     *
     * @param array<string, bool> $values more columns of a new member row
     * @param array<string, \Doctrine\DBAL\ParameterType> $types
     */
    public function join(int $user, int $group, array $values = [], array $types = []): void
    {
        $member = ['user_id' => $user, $this->reference => $group];
        $statement = 'SELECT 1 FROM ' . $this->members . ' WHERE user_id = ? AND ' . $this->reference . ' = ?';
        if ($this->connection->fetchOne($statement, [$user, $group]) === false) {
            $this->connection->insert($this->members, $member + $values, $types);
        }
    }
}

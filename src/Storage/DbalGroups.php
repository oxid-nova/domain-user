<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Storage;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use OxidNova\Domain\User\Groups;

/**
 * The groups of users in the tables "user_groups" and "user_group_members".
 */
final readonly class DbalGroups implements Groups
{
    private const array MAIN = ['is_main' => ParameterType::BOOLEAN];

    private GroupTable $table;

    public function __construct(private Connection $connection, private UserIds $ids)
    {
        $this->table = new GroupTable($connection, 'user_groups', 'user_group_members', 'group_id');
    }

    public function create(string $key, string $name): void
    {
        $this->table->create($key, $name, static function (): void {
        });
    }

    public function assign(string $userId, string $key): void
    {
        $this->table->join($this->ids->number($userId), $this->table->number($key), ['is_main' => false], self::MAIN);
    }

    public function assignMain(string $userId, string $key): void
    {
        $user = $this->ids->number($userId);
        $group = $this->table->number($key);
        $this->connection->transactional(function () use ($user, $group): void {
            $this->connection->update('user_group_members', ['is_main' => false], ['user_id' => $user], self::MAIN);
            $this->table->join($user, $group, ['is_main' => true], self::MAIN);
            $member = ['user_id' => $user, 'group_id' => $group];
            $this->connection->update('user_group_members', ['is_main' => true], $member, self::MAIN);
        });
    }
}

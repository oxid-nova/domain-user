<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Storage;

use Doctrine\DBAL\Connection;
use OxidNova\Domain\User\AccessRightGroups;
use OxidNova\Domain\User\InvalidValue;

/**
 * The access right groups in the tables "user_access_right_groups", "user_access_rights" and
 * "user_access_right_group_members".
 */
final readonly class DbalAccessRightGroups implements AccessRightGroups
{
    private const string RIGHT = '/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)+$/';
    private const int RIGHT_LENGTH = 128;

    private GroupTable $table;

    public function __construct(private Connection $connection, private UserIds $ids)
    {
        $this->table = new GroupTable(
            $connection,
            'user_access_right_groups',
            'user_access_right_group_members',
            'access_right_group_id',
        );
    }

    public function create(string $key, string $name, array $rights): void
    {
        foreach ($rights as $right) {
            InvalidValue::unlessForm('access_right', $right, self::RIGHT, 'Use the form "<area>.<action>".');
            InvalidValue::unlessText('access_right', $right, self::RIGHT_LENGTH);
        }
        $this->table->create($key, $name, function (int $group) use ($rights): void {
            foreach (array_unique($rights) as $right) {
                $row = ['access_right_group_id' => $group, 'access_right' => $right];
                $this->connection->insert('user_access_rights', $row);
            }
        });
    }

    public function assign(string $userId, string $key): void
    {
        $this->table->join($this->ids->number($userId), $this->table->number($key));
    }

    public function rightsOf(string $userId): array
    {
        $rights = $this->connection->createQueryBuilder()
            ->select('r.access_right')
            ->distinct()
            ->from('user_users', 'u')
            ->innerJoin('u', 'user_access_right_group_members', 'm', 'm.user_id = u.id')
            ->innerJoin('m', 'user_access_rights', 'r', 'r.access_right_group_id = m.access_right_group_id')
            ->where('u.public_id = :user')
            ->setParameter('user', $userId)
            ->orderBy('r.access_right')
            ->fetchFirstColumn();

        return array_values(array_filter($rights, is_string(...)));
    }
}

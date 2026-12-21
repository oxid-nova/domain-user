<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Storage;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use OxidNova\Domain\User\Address;
use OxidNova\Domain\User\Recipient;
use OxidNova\Domain\User\User;
use OxidNova\Domain\User\UserAddress;
use OxidNova\Domain\User\UserProfile;

/**
 * Makes users from the rows of "user_users" with their addresses and groups: one statement for the
 * addresses and one for the groups, for each number of users.
 */
final readonly class UserParts
{
    public function __construct(private Connection $connection)
    {
    }

    /**
     * @param list<Row> $rows rows of "user_users"
     *
     * @return list<User>
     */
    public function users(array $rows): array
    {
        if ($rows === []) {
            return [];
        }
        $numbers = array_map(static fn (Row $row): int => $row->integer('id'), $rows);
        $addresses = $this->addresses($numbers);
        $groups = $this->groups($numbers);

        return array_map(static fn (Row $row, int $number): User => new User(
            $row->string('public_id'),
            $row->stringOrNull('external_id'),
            $row->string('email'),
            $row->flag('active'),
            new UserProfile(
                $row->stringOrNull('first_name'),
                $row->string('last_name'),
                $row->stringOrNull('company'),
                $row->stringOrNull('vat_id'),
                $row->stringOrNull('price_list'),
            ),
            $addresses[$number] ?? [],
            $groups[$number][0] ?? [],
            $groups[$number][1] ?? null,
        ), $rows, $numbers);
    }

    /**
     * @param list<int> $numbers
     *
     * @return array<int, list<UserAddress>> user number => addresses in the order of their keys
     */
    private function addresses(array $numbers): array
    {
        $rows = $this->connection->createQueryBuilder()
            ->select('a.*')
            ->from('user_addresses', 'a')
            ->where('a.user_id IN (:users)')
            ->setParameter('users', $numbers, ArrayParameterType::INTEGER)
            ->orderBy('a.address_key')
            ->fetchAllAssociative();
        $addresses = [];
        foreach ($rows as $values) {
            $row = new Row($values);
            $addresses[$row->integer('user_id')][] = new UserAddress(
                $row->string('address_key'),
                self::address($row),
                $row->flag('default_billing'),
                $row->flag('default_shipping'),
            );
        }

        return $addresses;
    }

    private static function address(Row $row): Address
    {
        $recipient = new Recipient(
            $row->stringOrNull('first_name'),
            $row->string('last_name'),
            $row->stringOrNull('company'),
            $row->stringOrNull('phone'),
            $row->stringOrNull('vat_id'),
        );

        return new Address(
            $recipient,
            $row->string('street'),
            $row->stringOrNull('street_2'),
            $row->string('postal_code'),
            $row->string('city'),
            $row->stringOrNull('region'),
            $row->string('country'),
        );
    }

    /**
     * @param list<int> $numbers
     *
     * @return array<int, array{list<string>, string|null}> user number => the keys of its groups in their
     *                                                      order, and the key of the main group. A key of
     *                                                      digits must not be an array key: PHP makes a
     *                                                      number of it.
     */
    private function groups(array $numbers): array
    {
        $rows = $this->connection->createQueryBuilder()
            ->select('m.user_id', 'g.group_key', 'm.is_main')
            ->from('user_group_members', 'm')
            ->innerJoin('m', 'user_groups', 'g', 'g.id = m.group_id')
            ->where('m.user_id IN (:users)')
            ->setParameter('users', $numbers, ArrayParameterType::INTEGER)
            ->orderBy('g.group_key')
            ->fetchAllAssociative();
        $groups = [];
        foreach ($rows as $values) {
            $row = new Row($values);
            $user = $row->integer('user_id');
            $key = $row->string('group_key');
            [$keys, $main] = $groups[$user] ?? [[], null];
            $groups[$user] = [[...$keys, $key], $row->flag('is_main') ? $key : $main];
        }

        return $groups;
    }
}

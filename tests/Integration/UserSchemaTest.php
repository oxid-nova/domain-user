<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Tests\Integration;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use OxidNova\Domain\User\Tests\Support\UserDatabase;
use OxidNova\Domain\User\UserModule;
use OxidNova\KernelContracts\Migration;
use PHPUnit\Framework\TestCase;

/**
 * The tables of the module (sprint 11, story U-2). The module owns them; each name starts with "user_".
 */
final class UserSchemaTest extends TestCase
{
    private const array TABLES = [
        'user_access_right_group_members',
        'user_access_right_groups',
        'user_access_rights',
        'user_addresses',
        'user_group_members',
        'user_groups',
        'user_users',
    ];

    public function testMigrationsCreateTheTablesOfTheModule(): void
    {
        $connection = UserDatabase::migrated();

        $tables = array_filter(
            $connection->createSchemaManager()->listTableNames(),
            static fn (string $table): bool => str_starts_with($table, 'user_'),
        );
        sort($tables);
        self::assertSame(self::TABLES, $tables);
    }

    /**
     * A migration that fails on MySQL stays half applied: one table for each migration keeps that small.
     */
    public function testEachMigrationCreatesOneTable(): void
    {
        $directory = array_values((new UserModule())->migrationPaths())[0];
        $files = glob($directory . '/Version*.php');

        self::assertCount(count(self::TABLES), $files === false ? [] : $files);
        foreach ($files === false ? [] : $files as $file) {
            self::assertSame(1, substr_count((string) file_get_contents($file), '->createTable('), $file);
            $class = 'OxidNova\\Domain\\User\\Schema\\' . basename($file, '.php');
            self::assertTrue(is_subclass_of($class, Migration::class), $class);
        }
    }

    /**
     * Two registrations with one e-mail at the same time: the database lets one row in.
     */
    public function testDatabaseHoldsOneUserForAnEmail(): void
    {
        $connection = UserDatabase::migrated();
        $user = [
            'email' => 'ada@example.com',
            'last_name' => 'Miller',
            'active' => 1,
            'created_at' => '2026-12-21 10:00:00',
            'updated_at' => '2026-12-21 10:00:00',
        ];
        $connection->insert('user_users', ['public_id' => str_repeat('a', 32)] + $user);

        $this->expectException(UniqueConstraintViolationException::class);

        $connection->insert('user_users', ['public_id' => str_repeat('b', 32)] + $user);
    }
}

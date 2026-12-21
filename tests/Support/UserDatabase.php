<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Tests\Support;

use Doctrine\DBAL\Configuration;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Logging\Middleware;
use Doctrine\DBAL\Tools\DsnParser;
use Doctrine\Migrations\Configuration\Connection\ExistingConnection;
use Doctrine\Migrations\Configuration\Migration\ConfigurationArray;
use Doctrine\Migrations\DependencyFactory;
use Doctrine\Migrations\MigratorConfiguration;
use OxidNova\Domain\User\UserModule;
use RuntimeException;

/**
 * The database of the integration tests, with the tables of the module. DATABASE_URL selects the engine,
 * as in a deployment; CI runs the tests one time for each supported engine.
 */
final class UserDatabase
{
    private const array DRIVERS = ['mysql' => 'pdo_mysql', 'postgresql' => 'pdo_pgsql'];

    private static ?StatementLog $statements = null;

    public static function connect(): Connection
    {
        $url = getenv('DATABASE_URL');
        if (!is_string($url) || $url === '') {
            throw new RuntimeException('Set DATABASE_URL for the integration tests (./bin/dev-databases.sh in docs).');
        }

        self::$statements ??= new StatementLog();
        $configuration = (new Configuration())->setMiddlewares([new Middleware(self::$statements)]);

        return DriverManager::getConnection((new DsnParser(self::DRIVERS))->parse($url), $configuration);
    }

    /**
     * @return list<string> the statements that the connections of the tests sent since the last call
     */
    public static function takeStatements(): array
    {
        return self::$statements?->take() ?? [];
    }

    /**
     * @return Connection a connection to an empty database that has the tables of the module
     */
    public static function migrated(): Connection
    {
        $connection = self::connect();
        $manager = $connection->createSchemaManager();
        $manager->dropSchemaObjects($manager->introspectSchema());
        self::migrate($connection);

        return $connection;
    }

    /**
     * Runs the migrations of the module, as the runtime does at the start of a container.
     */
    private static function migrate(Connection $connection): void
    {
        $configuration = new ConfigurationArray([
            'migrations_paths' => (new UserModule())->migrationPaths(),
            'table_storage' => ['table_name' => 'test_migrations'],
        ]);
        $factory = DependencyFactory::fromConnection($configuration, new ExistingConnection($connection));
        $factory->getMetadataStorage()->ensureInitialized();
        $latest = $factory->getVersionAliasResolver()->resolveVersionAlias('latest');
        $plan = $factory->getMigrationPlanCalculator()->getPlanUntilVersion($latest);
        $factory->getMigrator()->migrate($plan, new MigratorConfiguration());
    }
}

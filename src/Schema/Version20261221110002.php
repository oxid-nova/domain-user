<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Schema;

use Doctrine\DBAL\Schema\Schema;
use OxidNova\KernelContracts\Migration;

/**
 * The addresses of the users, with the fields of the schema "common/address.json". The key is unique for
 * a user.
 */
final class Version20261221110002 extends Migration
{
    public function getDescription(): string
    {
        return 'Table user_addresses';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('user_addresses');
        $table->addColumn('id', 'bigint', ['autoincrement' => true]);
        $table->addColumn('user_id', 'bigint');
        $table->addColumn('address_key', 'string', ['length' => 64]);
        $table->addColumn('first_name', 'string', ['length' => 100, 'notnull' => false]);
        $table->addColumn('last_name', 'string', ['length' => 100]);
        $table->addColumn('company', 'string', ['length' => 200, 'notnull' => false]);
        $table->addColumn('street', 'string', ['length' => 200]);
        $table->addColumn('street_2', 'string', ['length' => 200, 'notnull' => false]);
        $table->addColumn('postal_code', 'string', ['length' => 20]);
        $table->addColumn('city', 'string', ['length' => 100]);
        $table->addColumn('region', 'string', ['length' => 100, 'notnull' => false]);
        $table->addColumn('country', 'string', ['length' => 2]);
        $table->addColumn('phone', 'string', ['length' => 50, 'notnull' => false]);
        $table->addColumn('vat_id', 'string', ['length' => 50, 'notnull' => false]);
        $table->addColumn('default_billing', 'boolean', ['default' => false]);
        $table->addColumn('default_shipping', 'boolean', ['default' => false]);
        $table->setPrimaryKey(['id']);
        $table->addUniqueIndex(['user_id', 'address_key'], 'user_addresses_key');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('user_addresses');
    }
}

<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Schema;

use Doctrine\DBAL\Schema\Schema;
use OxidNova\KernelContracts\Migration;

/**
 * The users. "public_id" is the ID of the public contract; the e-mail address is unique in small letters.
 * "password_hash" is empty for a user that has no password yet (an imported user).
 */
final class Version20261221110001 extends Migration
{
    public function getDescription(): string
    {
        return 'Table user_users';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('user_users');
        $table->addColumn('id', 'bigint', ['autoincrement' => true]);
        $table->addColumn('public_id', 'string', ['length' => 32]);
        $table->addColumn('external_id', 'string', ['length' => 128, 'notnull' => false]);
        $table->addColumn('email', 'string', ['length' => 254]);
        $table->addColumn('password_hash', 'string', ['length' => 255, 'notnull' => false]);
        $table->addColumn('first_name', 'string', ['length' => 100, 'notnull' => false]);
        $table->addColumn('last_name', 'string', ['length' => 100]);
        $table->addColumn('company', 'string', ['length' => 200, 'notnull' => false]);
        $table->addColumn('vat_id', 'string', ['length' => 50, 'notnull' => false]);
        $table->addColumn('price_list', 'string', ['length' => 64, 'notnull' => false]);
        $table->addColumn('active', 'boolean', ['default' => true]);
        $table->addColumn('created_at', 'datetime');
        $table->addColumn('updated_at', 'datetime');
        $table->setPrimaryKey(['id']);
        $table->addUniqueIndex(['public_id'], 'user_users_public_id');
        $table->addUniqueIndex(['email'], 'user_users_email');
        $table->addUniqueIndex(['external_id'], 'user_users_external_id');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('user_users');
    }
}

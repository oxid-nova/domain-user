<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Schema;

use Doctrine\DBAL\Schema\Schema;
use OxidNova\KernelContracts\Migration;

/**
 * The groups of users (customer groups). The key is a value of the public contract.
 */
final class Version20261221110003 extends Migration
{
    public function getDescription(): string
    {
        return 'Table user_groups';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('user_groups');
        $table->addColumn('id', 'bigint', ['autoincrement' => true]);
        $table->addColumn('group_key', 'string', ['length' => 64]);
        $table->addColumn('name', 'string', ['length' => 200]);
        $table->setPrimaryKey(['id']);
        $table->addUniqueIndex(['group_key'], 'user_groups_key');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('user_groups');
    }
}

<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Schema;

use Doctrine\DBAL\Schema\Schema;
use OxidNova\KernelContracts\Migration;

/**
 * The access right groups.
 */
final class Version20261221110005 extends Migration
{
    public function getDescription(): string
    {
        return 'Table user_access_right_groups';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('user_access_right_groups');
        $table->addColumn('id', 'bigint', ['autoincrement' => true]);
        $table->addColumn('group_key', 'string', ['length' => 64]);
        $table->addColumn('name', 'string', ['length' => 200]);
        $table->setPrimaryKey(['id']);
        $table->addUniqueIndex(['group_key'], 'user_access_right_groups_key');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('user_access_right_groups');
    }
}

<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Schema;

use Doctrine\DBAL\Schema\Schema;
use OxidNova\KernelContracts\Migration;

/**
 * The groups of each user. One group of a user is the main group.
 */
final class Version20261221110004 extends Migration
{
    public function getDescription(): string
    {
        return 'Table user_group_members';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('user_group_members');
        $table->addColumn('user_id', 'bigint');
        $table->addColumn('group_id', 'bigint');
        $table->addColumn('is_main', 'boolean', ['default' => false]);
        $table->setPrimaryKey(['user_id', 'group_id']);
        $table->addIndex(['group_id'], 'user_group_members_group');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('user_group_members');
    }
}

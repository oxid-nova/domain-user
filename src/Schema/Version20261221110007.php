<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Schema;

use Doctrine\DBAL\Schema\Schema;
use OxidNova\KernelContracts\Migration;

/**
 * The access right groups of each user.
 */
final class Version20261221110007 extends Migration
{
    public function getDescription(): string
    {
        return 'Table user_access_right_group_members';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('user_access_right_group_members');
        $table->addColumn('user_id', 'bigint');
        $table->addColumn('access_right_group_id', 'bigint');
        $table->setPrimaryKey(['user_id', 'access_right_group_id']);
        $table->addIndex(['access_right_group_id'], 'user_access_right_group_members_group');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('user_access_right_group_members');
    }
}

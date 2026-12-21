<?php

declare(strict_types=1);

namespace OxidNova\Domain\User\Schema;

use Doctrine\DBAL\Schema\Schema;
use OxidNova\KernelContracts\Migration;

/**
 * The access rights of each access right group. A right is a name of the form "<area>.<action>".
 */
final class Version20261221110006 extends Migration
{
    public function getDescription(): string
    {
        return 'Table user_access_rights';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('user_access_rights');
        $table->addColumn('access_right_group_id', 'bigint');
        $table->addColumn('access_right', 'string', ['length' => 128]);
        $table->setPrimaryKey(['access_right_group_id', 'access_right']);
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('user_access_rights');
    }
}

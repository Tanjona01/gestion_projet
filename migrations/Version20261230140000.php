<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261230140000 extends AbstractMigration
{
    public function getDescription(): string { return 'Associate project activity entries with their project.'; }

    public function up(Schema $schema): void
    {
        $table = $schema->getTable('site_activity');
        $table->addColumn('project_id', Types::INTEGER, ['notnull' => false]);
        $table->addIndex(['project_id'], 'IDX_SITE_ACTIVITY_PROJECT');
        $table->addForeignKeyConstraint('project', ['project_id'], ['id'], ['onDelete' => 'SET NULL'], 'FK_SITE_ACTIVITY_PROJECT');
    }

    public function down(Schema $schema): void
    {
        $table = $schema->getTable('site_activity');
        $table->removeForeignKey('FK_SITE_ACTIVITY_PROJECT');
        $table->dropIndex('IDX_SITE_ACTIVITY_PROJECT');
        $table->dropColumn('project_id');
    }
}

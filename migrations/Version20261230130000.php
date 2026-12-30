<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261230130000 extends AbstractMigration
{
    public function getDescription(): string { return 'Associate site activity entries with the user who performed them.'; }

    public function up(Schema $schema): void
    {
        $table = $schema->getTable('site_activity');
        $table->addColumn('actor_id', Types::INTEGER, ['notnull' => false]);
        $table->addIndex(['actor_id'], 'IDX_SITE_ACTIVITY_ACTOR');
        $table->addForeignKeyConstraint('app_user', ['actor_id'], ['id'], ['onDelete' => 'SET NULL'], 'FK_SITE_ACTIVITY_ACTOR');
    }

    public function down(Schema $schema): void
    {
        $table = $schema->getTable('site_activity');
        $table->removeForeignKey('FK_SITE_ACTIVITY_ACTOR');
        $table->dropIndex('IDX_SITE_ACTIVITY_ACTOR');
        $table->dropColumn('actor_id');
    }
}
